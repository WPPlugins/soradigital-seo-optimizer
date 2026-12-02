<?php
/** Indexing API module: submit URLs to Google with multi-project service account key rotation. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_IDX_OPTION_KEYS', 'sseo_idx_keys' );
define( 'SSEO_IDX_OPTION_SETTINGS', 'sseo_idx_settings' );
define( 'SSEO_IDX_DEFAULT_DAILY_LIMIT', 200 );
define( 'SSEO_IDX_CRON_HOOK', 'sseo_idx_process_queue_event' );

/* Activation and deactivation. */

function sseo_idx_table_names() {
	global $wpdb;
	return array(
		'log'   => $wpdb->prefix . 'sseo_idx_log',
		'queue' => $wpdb->prefix . 'sseo_idx_queue',
	);
}

function sseo_indexing_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$tables        = sseo_idx_table_names();
	$charset_collate = $wpdb->get_charset_collate();

	$sql_log = "CREATE TABLE {$tables['log']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		url text NOT NULL,
		notif_type varchar(20) NOT NULL DEFAULT 'URL_UPDATED',
		project_id varchar(190) NOT NULL DEFAULT '',
		client_email varchar(190) NOT NULL DEFAULT '',
		status varchar(20) NOT NULL DEFAULT '',
		http_code int(11) NOT NULL DEFAULT 0,
		message text,
		source varchar(20) NOT NULL DEFAULT 'auto',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY status (status),
		KEY created_at (created_at)
	) $charset_collate;";
	dbDelta( $sql_log );

	$sql_queue = "CREATE TABLE {$tables['queue']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		url text NOT NULL,
		url_hash char(32) NOT NULL,
		notif_type varchar(20) NOT NULL DEFAULT 'URL_UPDATED',
		attempts int(11) NOT NULL DEFAULT 0,
		last_error text,
		available_at datetime NOT NULL,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY url_type (url_hash, notif_type),
		KEY available_at (available_at)
	) $charset_collate;";
	dbDelta( $sql_queue );

	if ( false === get_option( SSEO_IDX_OPTION_SETTINGS, false ) ) {
		add_option( SSEO_IDX_OPTION_SETTINGS, sseo_idx_default_settings() );
	}
	if ( false === get_option( SSEO_IDX_OPTION_KEYS, false ) ) {
		add_option( SSEO_IDX_OPTION_KEYS, array() );
	}
	if ( ! wp_next_scheduled( SSEO_IDX_CRON_HOOK ) ) {
		wp_schedule_event( time() + 300, 'sseo_idx_5min', SSEO_IDX_CRON_HOOK );
	}
}


function sseo_indexing_clear_cron() {
	wp_clear_scheduled_hook( SSEO_IDX_CRON_HOOK );
}

function sseo_indexing_ensure_cron() {
	if ( ! wp_next_scheduled( SSEO_IDX_CRON_HOOK ) ) {
		wp_schedule_event( time() + 300, 'sseo_idx_5min', SSEO_IDX_CRON_HOOK );
	}
}


add_filter( 'cron_schedules', 'sseo_idx_cron_schedules' );
function sseo_idx_cron_schedules( $schedules ) {
	if ( ! isset( $schedules['sseo_idx_5min'] ) ) {
		$schedules['sseo_idx_5min'] = array(
			'interval' => 300,
			'display'  => __( 'Every 5 minutes (SoraDigital SEO Optimizer — Indexing API)', 'soradigital-seo-optimizer' ),
		);
	}
	return $schedules;
}

/* Settings and key storage. */

function sseo_idx_default_settings() {
	return array(
		'auto_publish'   => 1,
		'auto_update'    => 0,
		'auto_delete'    => 1,
		'post_types'     => array( 'post', 'page' ),
		'limit_per_key'  => SSEO_IDX_DEFAULT_DAILY_LIMIT,
		'dedupe_hours'   => 6,
		'queue_batch'    => 20,
	);
}

function sseo_idx_settings() {
	$saved = get_option( SSEO_IDX_OPTION_SETTINGS, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( sseo_idx_default_settings(), $saved );
}

function sseo_idx_pacific_today() {
	try {
		$dt = new DateTime( 'now', new DateTimeZone( 'America/Los_Angeles' ) );
		return $dt->format( 'Y-m-d' );
	} catch ( Exception $e ) {
		return gmdate( 'Y-m-d' );
	}
}

function sseo_idx_get_keys() {
	$keys = get_option( SSEO_IDX_OPTION_KEYS, array() );
	if ( ! is_array( $keys ) ) {
		return array();
	}
	return $keys;
}

function sseo_idx_save_keys( $keys ) {
	update_option( SSEO_IDX_OPTION_KEYS, $keys, false );
}

function sseo_idx_refresh_quotas( $keys ) {
	$today   = sseo_idx_pacific_today();
	$changed = false;
	foreach ( $keys as $id => $key ) {
		if ( ! isset( $key['quota_date'] ) || $key['quota_date'] !== $today ) {
			$keys[ $id ]['quota_date'] = $today;
			$keys[ $id ]['used']       = 0;
			$keys[ $id ]['exhausted']  = false;
			$changed                   = true;
		}
	}
	if ( $changed ) {
		sseo_idx_save_keys( $keys );
	}
	return $keys;
}

/* Encrypt a secret for storage (AES-256-CBC, key derived from wp_salt). */
function sseo_idx_encrypt_secret( $plain ) {
	if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'wp_salt' ) ) {
		return 'plain:' . $plain;
	}
	$key = hash( 'sha256', wp_salt( 'auth' ), true );
	$iv  = openssl_random_pseudo_bytes( 16 );
	if ( false === $iv ) {
		return 'plain:' . $plain;
	}
	$cipher = openssl_encrypt( $plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
	if ( false === $cipher ) {
		return 'plain:' . $plain;
	}
	return 'enc:v1:' . base64_encode( $iv . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

function sseo_idx_decrypt_secret( $stored ) {
	if ( ! is_string( $stored ) || '' === $stored ) {
		return '';
	}
	if ( 0 === strpos( $stored, 'plain:' ) ) {
		return substr( $stored, 6 );
	}
	if ( 0 === strpos( $stored, 'enc:v1:' ) && function_exists( 'openssl_decrypt' ) && function_exists( 'wp_salt' ) ) {
		$raw = base64_decode( substr( $stored, 7 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) < 17 ) {
			return '';
		}
		$key   = hash( 'sha256', wp_salt( 'auth' ), true );
		$iv    = substr( $raw, 0, 16 );
		$data  = substr( $raw, 16 );
		$plain = openssl_decrypt( $data, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		return false === $plain ? '' : $plain;
	}
	return $stored;
}

function sseo_idx_parse_service_account_json( $json_text ) {
	$data = json_decode( trim( (string) $json_text ), true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'sseo_idx_bad_json', __( 'The JSON content is invalid.', 'soradigital-seo-optimizer' ) );
	}
	if ( empty( $data['type'] ) || 'service_account' !== $data['type'] ) {
		return new WP_Error( 'sseo_idx_bad_json', __( 'This JSON is not a service account (the type field is not "service_account").', 'soradigital-seo-optimizer' ) );
	}
	foreach ( array( 'project_id', 'client_email', 'private_key' ) as $field ) {
		if ( empty( $data[ $field ] ) ) {
			return new WP_Error( 'sseo_idx_bad_json', sprintf( __( 'A required field is missing from the JSON: %s', 'soradigital-seo-optimizer' ), $field ) );
		}
	}
	if ( false === strpos( $data['client_email'], '@' ) || false === strpos( $data['client_email'], '.iam.gserviceaccount.com' ) ) {
		return new WP_Error( 'sseo_idx_bad_json', __( 'The client_email does not look like a Google service account email.', 'soradigital-seo-optimizer' ) );
	}
	if ( false === strpos( $data['private_key'], 'BEGIN PRIVATE KEY' ) ) {
		return new WP_Error( 'sseo_idx_bad_json', __( 'The private_key inside the JSON is invalid.', 'soradigital-seo-optimizer' ) );
	}
	return $data;
}

function sseo_idx_add_key_from_json( $json_text ) {
	$data = sseo_idx_parse_service_account_json( $json_text );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	$keys = sseo_idx_get_keys();
	foreach ( $keys as $existing ) {
		if ( $existing['client_email'] === $data['client_email'] ) {
			return new WP_Error( 'sseo_idx_duplicate', sprintf( __( 'This service account is already registered: %s', 'soradigital-seo-optimizer' ), $data['client_email'] ) );
		}
	}
	$id                = 'k' . wp_generate_password( 10, false, false );
	$keys[ $id ] = array(
		'id'           => $id,
		'project_id'   => sanitize_text_field( $data['project_id'] ),
		'client_email' => sanitize_email( $data['client_email'] ),
		'private_key'  => sseo_idx_encrypt_secret( $data['private_key'] ),
		'active'       => true,
		'used'         => 0,
		'exhausted'    => false,
		'quota_date'   => sseo_idx_pacific_today(),
		'added_at'     => current_time( 'mysql' ),
	);
	sseo_idx_save_keys( $keys );
	return $id;
}

function sseo_idx_pick_key( $keys, $settings, $exclude = array() ) {
	$best       = null;
	$best_left  = -1;
	$limit      = max( 1, (int) $settings['limit_per_key'] );
	foreach ( $keys as $id => $key ) {
		if ( ! empty( $key['exhausted'] ) || empty( $key['active'] ) ) {
			continue;
		}
		if ( in_array( $id, $exclude, true ) ) {
			continue;
		}
		$left = $limit - (int) $key['used'];
		if ( $left <= 0 ) {
			continue;
		}
		if ( $left > $best_left ) {
			$best_left = $left;
			$best      = $key;
		}
	}
	return $best;
}

/* Google Indexing API client. */

function sseo_idx_base64url_encode( $data ) {
	return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

function sseo_idx_get_access_token( $key ) {
	$transient_key = 'sseo_idx_tok_' . md5( $key['client_email'] );
	$cached        = get_transient( $transient_key );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}
	$private_key = sseo_idx_decrypt_secret( $key['private_key'] );
	if ( '' === $private_key ) {
		return new WP_Error( 'sseo_idx_no_key', sprintf( __( 'The private_key cannot be read for %s', 'soradigital-seo-optimizer' ), $key['client_email'] ) );
	}
	$now    = time();
	$header = sseo_idx_base64url_encode( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
	$claim  = sseo_idx_base64url_encode(
		wp_json_encode(
			array(
				'iss'   => $key['client_email'],
				'scope' => 'https://www.googleapis.com/auth/indexing',
				'aud'   => 'https://oauth2.googleapis.com/token',
				'exp'   => $now + 3600,
				'iat'   => $now,
			)
		)
	);
	$signing_input = $header . '.' . $claim;
	$pkey          = openssl_pkey_get_private( $private_key );
	if ( false === $pkey ) {
		return new WP_Error( 'sseo_idx_bad_pkey', sprintf( __( 'OpenSSL failed to load the private_key for %s', 'soradigital-seo-optimizer' ), $key['client_email'] ) );
	}
	$signature = '';
	$ok        = openssl_sign( $signing_input, $signature, $pkey, OPENSSL_ALGO_SHA256 );
	if ( ! $ok ) {
		return new WP_Error( 'sseo_idx_sign_fail', sprintf( __( 'JWT signing failed for %s', 'soradigital-seo-optimizer' ), $key['client_email'] ) );
	}
	$jwt      = $signing_input . '.' . sseo_idx_base64url_encode( $signature );
	$response = wp_remote_post(
		'https://oauth2.googleapis.com/token',
		array(
			'timeout' => 20,
			'body'    => array(
				'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
				'assertion'  => $jwt,
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code || empty( $body['access_token'] ) ) {
		$msg = isset( $body['error_description'] ) ? $body['error_description'] : ( isset( $body['error'] ) ? $body['error'] : 'HTTP ' . $code );
		return new WP_Error( 'sseo_idx_token_fail', sprintf( __( 'Requesting an access token failed (%1$s): %2$s', 'soradigital-seo-optimizer' ), $key['client_email'], $msg ) );
	}
	$expires = isset( $body['expires_in'] ) ? max( 60, (int) $body['expires_in'] - 120 ) : 3000;
	set_transient( $transient_key, $body['access_token'], $expires );
	return $body['access_token'];
}

function sseo_idx_google_publish( $key, $access_token, $url, $notif_type ) {
	$response = wp_remote_post(
		'https://indexing.googleapis.com/v3/urlNotifications:publish',
		array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $access_token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode(
				array(
					'url'  => $url,
					'type' => $notif_type,
				)
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return array(
			'http_code' => 0,
			'message'   => $response->get_error_message(),
		);
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	$msg  = '';
	if ( isset( $body['error']['message'] ) ) {
		$msg = $body['error']['message'];
	} elseif ( 200 === $code ) {
		$msg = __( 'Accepted by Google (notification sent, not a guarantee of indexing).', 'soradigital-seo-optimizer' );
	} else {
		$msg = 'HTTP ' . $code;
	}
	return array(
		'http_code' => $code,
		'message'   => $msg,
	);
}

/* Log and queue. */

function sseo_idx_log( $url, $notif_type, $key, $status, $http_code, $message, $source ) {
	global $wpdb;
	$tables = sseo_idx_table_names();
	$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$tables['log'],
		array(
			'url'          => $url,
			'notif_type'   => $notif_type,
			'project_id'   => $key ? $key['project_id'] : '',
			'client_email' => $key ? $key['client_email'] : '',
			'status'       => $status,
			'http_code'    => (int) $http_code,
			'message'      => $message,
			'source'       => $source,
			'created_at'   => current_time( 'mysql' ),
		),
		array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
	);
}

function sseo_idx_enqueue( $url, $notif_type, $error = '' ) {
	global $wpdb;
	$tables = sseo_idx_table_names();
	$hash   = md5( $url );
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"INSERT INTO {$tables['queue']} (url, url_hash, notif_type, attempts, last_error, available_at, created_at)
			 VALUES (%s, %s, %s, 0, %s, %s, %s)
			 ON DUPLICATE KEY UPDATE last_error = VALUES(last_error)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$url,
			$hash,
			$notif_type,
			$error,
			current_time( 'mysql' ),
			current_time( 'mysql' )
		)
	);
}

/* Submission engine with key rotation. */

function sseo_idx_submit_url( $url, $notif_type = 'URL_UPDATED', $source = 'auto', $opts = array() ) {
	$force      = ! empty( $opts['force'] );
	$from_queue = ! empty( $opts['from_queue'] );
	$url        = esc_url_raw( $url );
	if ( '' === $url ) {
		return array( 'status' => 'error', 'message' => __( 'The URL is empty/invalid.', 'soradigital-seo-optimizer' ) );
	}
	if ( ! in_array( $notif_type, array( 'URL_UPDATED', 'URL_DELETED' ), true ) ) {
		$notif_type = 'URL_UPDATED';
	}

	$settings = sseo_idx_settings();

	if ( ! $force && (int) $settings['dedupe_hours'] > 0 ) {
		$dedupe_key = 'sseo_idx_sent_' . md5( $url . '|' . $notif_type );
		if ( get_transient( $dedupe_key ) ) {
			return array( 'status' => 'deduped', 'message' => __( 'Already sent within the anti-duplicate window.', 'soradigital-seo-optimizer' ) );
		}
	}

	$keys = sseo_idx_refresh_quotas( sseo_idx_get_keys() );
	if ( empty( $keys ) ) {
		if ( ! $from_queue ) {
			sseo_idx_enqueue( $url, $notif_type, __( 'No JSON registered yet.', 'soradigital-seo-optimizer' ) );
		}
		sseo_idx_log( $url, $notif_type, null, 'no_keys', 0, __( 'No service account JSON registered yet.', 'soradigital-seo-optimizer' ), $source );
		return array( 'status' => 'no_keys', 'message' => __( 'No JSON registered yet.', 'soradigital-seo-optimizer' ) );
	}

	$tried      = array();
	$last_error = '';
	while ( true ) {
		$key = sseo_idx_pick_key( $keys, $settings, $tried );
		if ( null === $key ) {
			if ( ! $from_queue ) {
				sseo_idx_enqueue( $url, $notif_type, $last_error ? $last_error : __( 'All project quotas are used up today.', 'soradigital-seo-optimizer' ) );
			}
			sseo_idx_log( $url, $notif_type, null, 'queued', 0, $last_error ? $last_error : __( 'All project quotas are used up; queued.', 'soradigital-seo-optimizer' ), $source );
			return array( 'status' => 'queued', 'message' => __( 'Quota exhausted; the URL was queued.', 'soradigital-seo-optimizer' ) );
		}
		$tried[] = $key['id'];

		$token = sseo_idx_get_access_token( $key );
		if ( is_wp_error( $token ) ) {
			$last_error = $token->get_error_message();
			sseo_idx_log( $url, $notif_type, $key, 'error', 0, $last_error, $source );
			continue;
		}

		$result = sseo_idx_google_publish( $key, $token, $url, $notif_type );

		if ( 200 === $result['http_code'] ) {
			$keys[ $key['id'] ]['used'] = (int) $keys[ $key['id'] ]['used'] + 1;
			if ( (int) $keys[ $key['id'] ]['used'] >= (int) $settings['limit_per_key'] ) {
				$keys[ $key['id'] ]['exhausted'] = true;
			}
			sseo_idx_save_keys( $keys );
			if ( (int) $settings['dedupe_hours'] > 0 ) {
				set_transient( 'sseo_idx_sent_' . md5( $url . '|' . $notif_type ), 1, (int) $settings['dedupe_hours'] * HOUR_IN_SECONDS );
			}
			sseo_idx_log( $url, $notif_type, $key, 'success', 200, $result['message'], $source );
			return array(
				'status'       => 'success',
				'message'      => $result['message'],
				'client_email' => $key['client_email'],
				'project_id'   => $key['project_id'],
			);
		}

		if ( 429 === $result['http_code'] ) {
			$keys[ $key['id'] ]['exhausted'] = true;
			$keys[ $key['id'] ]['used']      = (int) $settings['limit_per_key'];
			sseo_idx_save_keys( $keys );
			delete_transient( 'sseo_idx_tok_' . md5( $key['client_email'] ) );
			$last_error = sprintf( __( '429 quota exhausted for project %s', 'soradigital-seo-optimizer' ), $key['project_id'] );
			sseo_idx_log( $url, $notif_type, $key, 'quota', 429, $result['message'], $source );
			continue;
		}

		$last_error = 'HTTP ' . $result['http_code'] . ': ' . $result['message'];
		sseo_idx_log( $url, $notif_type, $key, 'error', $result['http_code'], $result['message'], $source );
		if ( 0 === $result['http_code'] || $result['http_code'] >= 500 ) {
			if ( ! $from_queue ) {
				sseo_idx_enqueue( $url, $notif_type, $last_error );
			}
			return array( 'status' => 'queued', 'message' => $last_error );
		}
		if ( count( $tried ) >= count( $keys ) ) {
			return array( 'status' => 'error', 'message' => $last_error );
		}
	}
}

/* Queue processor (WP-Cron). */

add_action( SSEO_IDX_CRON_HOOK, 'sseo_idx_process_queue' );
function sseo_idx_process_queue( $batch_override = null ) {
	global $wpdb;
	$tables   = sseo_idx_table_names();
	$settings = sseo_idx_settings();
	$batch    = null !== $batch_override ? (int) $batch_override : (int) $settings['queue_batch'];
	if ( $batch < 1 ) {
		$batch = 20;
	}
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT * FROM {$tables['queue']} WHERE available_at <= %s ORDER BY id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			current_time( 'mysql' ),
			$batch
		)
	);
	$summary = array( 'success' => 0, 'still_queued' => 0, 'dropped' => 0 );
	if ( ! $rows ) {
		return $summary;
	}
	foreach ( $rows as $row ) {
		$result = sseo_idx_submit_url( $row->url, $row->notif_type, 'queue', array( 'force' => true, 'from_queue' => true ) );
		if ( 'success' === $result['status'] || 'deduped' === $result['status'] ) {
			$wpdb->delete( $tables['queue'], array( 'id' => $row->id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$summary['success']++;
		} elseif ( 'error' === $result['status'] || 'no_keys' === $result['status'] ) {
			$attempts = (int) $row->attempts + 1;
			if ( $attempts >= 5 ) {
				$wpdb->delete( $tables['queue'], array( 'id' => $row->id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$summary['dropped']++;
			} else {
				$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$tables['queue'],
					array(
						'attempts'     => $attempts,
						'last_error'   => $result['message'],
						'available_at' => gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) + HOUR_IN_SECONDS ),
					),
					array( 'id' => $row->id ),
					array( '%d', '%s', '%s' ),
					array( '%d' )
				);
				$summary['still_queued']++;
			}
		} else {
			$summary['still_queued']++;
		}
	}
	return $summary;
}

/* Automatic post triggers. */

add_action( 'transition_post_status', 'sseo_idx_on_transition', 20, 3 );
function sseo_idx_on_transition( $new_status, $old_status, $post ) {
	if ( ! $post || ! isset( $post->post_type ) ) {
		return;
	}
	if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) {
		return;
	}
	$settings = sseo_idx_settings();
	if ( ! in_array( $post->post_type, (array) $settings['post_types'], true ) ) {
		return;
	}
	if ( ! empty( $post->post_password ) ) {
		return;
	}
	if ( 'publish' === $new_status && 'publish' !== $old_status && ! empty( $settings['auto_publish'] ) ) {
		$url = get_permalink( $post->ID );
		if ( $url ) {
			sseo_idx_submit_url( $url, 'URL_UPDATED', 'auto' );
		}
	} elseif ( 'publish' === $new_status && 'publish' === $old_status && ! empty( $settings['auto_update'] ) ) {
		$url = get_permalink( $post->ID );
		if ( $url ) {
			sseo_idx_submit_url( $url, 'URL_UPDATED', 'auto' );
		}
	} elseif ( 'trash' === $new_status && 'trash' !== $old_status && ! empty( $settings['auto_delete'] ) ) {
		$url = get_permalink( $post->ID );
		if ( $url ) {
			sseo_idx_submit_url( $url, 'URL_DELETED', 'auto', array( 'force' => true ) );
		}
	}
}

/* Admin. */

add_action( 'admin_menu', 'sseo_idx_admin_menu', 20 );
function sseo_idx_admin_menu() {
	add_submenu_page(
		'soradigital-seo-optimizer',
		'Indexing API — SoraDigital SEO Optimizer',
		'Indexing API',
		sseo_admin_capability(),
		'soradigital-seo-optimizer-indexing',
		'sseo_idx_render_admin'
	);
}


add_action( 'admin_notices', 'sseo_idx_admin_notices' );
function sseo_idx_admin_notices() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || false === strpos( (string) $screen->id, 'soradigital-seo-optimizer-indexing' ) ) {
		return;
	}
	if ( is_plugin_active( 'instant-indexing-for-google/instant-indexing-for-google.php' ) ) {
		echo '<div class="notice notice-warning"><p>' . wp_kses_post( __( '<strong>SoraDigital SEO Optimizer — Indexing API:</strong> another provider\'s Instant Indexing for Google plugin is detected active. Running both at once sends the same URL twice and wastes quota. Disable Google submission in that plugin, or deactivate the plugin.', 'soradigital-seo-optimizer' ) ) . '</p></div>';
	}
}

function sseo_idx_admin_handle_post() {
	if ( ! isset( $_POST['sseo_idx_action'] ) || ! current_user_can( sseo_admin_capability() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	check_admin_referer( 'sseo_idx_admin' );
	$action = sanitize_text_field( wp_unslash( $_POST['sseo_idx_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$notice = null;

	if ( 'add_key' === $action ) {
		$json_text = '';
		if ( isset( $_FILES['sseo_idx_json_file'] ) && isset( $_FILES['sseo_idx_json_file']['tmp_name'] ) && is_uploaded_file( sanitize_text_field( wp_unslash( $_FILES['sseo_idx_json_file']['tmp_name'] ) ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$json_text = file_get_contents( sanitize_text_field( wp_unslash( $_FILES['sseo_idx_json_file']['tmp_name'] ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.Security.ValidatedSanitizedInput
		}
		if ( '' === (string) $json_text && isset( $_POST['sseo_idx_json_text'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$json_text = wp_unslash( $_POST['sseo_idx_json_text'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification
		}
		if ( '' === trim( (string) $json_text ) ) {
			$notice = array( 'error', __( 'No JSON was provided. Upload a .json file or paste its contents.', 'soradigital-seo-optimizer' ) );
		} else {
			$added = sseo_idx_add_key_from_json( $json_text );
			if ( is_wp_error( $added ) ) {
				$notice = array( 'error', $added->get_error_message() );
			} else {
				$keys   = sseo_idx_get_keys();
				$notice = array( 'success', sprintf( __( 'Service account added: %1$s (project %2$s). Do not forget to add this email as an Owner in GSC for every domain that will use this project.', 'soradigital-seo-optimizer' ), $keys[ $added ]['client_email'], $keys[ $added ]['project_id'] ) );
			}
		}
	} elseif ( 'key_toggle' === $action || 'key_delete' === $action || 'key_reset' === $action ) {
		$key_id = isset( $_POST['key_id'] ) ? sanitize_text_field( wp_unslash( $_POST['key_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$keys   = sseo_idx_get_keys();
		if ( isset( $keys[ $key_id ] ) ) {
			if ( 'key_toggle' === $action ) {
				$keys[ $key_id ]['active'] = empty( $keys[ $key_id ]['active'] );
				sseo_idx_save_keys( $keys );
				$notice = array( 'success', __( 'Key status updated.', 'soradigital-seo-optimizer' ) );
			} elseif ( 'key_delete' === $action ) {
				$email = $keys[ $key_id ]['client_email'];
				unset( $keys[ $key_id ] );
				sseo_idx_save_keys( $keys );
				$notice = array( 'success', sprintf( __( 'Key deleted: %s', 'soradigital-seo-optimizer' ), $email ) );
			} else {
				$keys[ $key_id ]['used']      = 0;
				$keys[ $key_id ]['exhausted'] = false;
				$keys[ $key_id ]['quota_date'] = sseo_idx_pacific_today();
				sseo_idx_save_keys( $keys );
				$notice = array( 'success', __( 'The key quota counter was reset. Use this only when you are sure the quota at Google has actually reset.', 'soradigital-seo-optimizer' ) );
			}
		}
	} elseif ( 'save_settings' === $action ) {
		$settings                    = sseo_idx_settings();
		$settings['auto_publish']    = isset( $_POST['auto_publish'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$settings['auto_update']     = isset( $_POST['auto_update'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$settings['auto_delete']     = isset( $_POST['auto_delete'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$settings['limit_per_key']   = isset( $_POST['limit_per_key'] ) ? max( 1, min( 10000, (int) $_POST['limit_per_key'] ) ) : 200; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$settings['dedupe_hours']    = isset( $_POST['dedupe_hours'] ) ? max( 0, min( 168, (int) $_POST['dedupe_hours'] ) ) : 6; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$settings['queue_batch']     = isset( $_POST['queue_batch'] ) ? max( 1, min( 200, (int) $_POST['queue_batch'] ) ) : 20; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$posted_types                = isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['post_types'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$settings['post_types']      = array_values( array_intersect( $posted_types, get_post_types( array( 'public' => true ) ) ) );
		update_option( SSEO_IDX_OPTION_SETTINGS, $settings );
		$notice = array( 'success', __( 'Settings saved.', 'soradigital-seo-optimizer' ) );
	} elseif ( 'manual_submit' === $action ) {
		$raw   = isset( $_POST['urls'] ) ? wp_unslash( $_POST['urls'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$type  = isset( $_POST['notif_type'] ) ? sanitize_text_field( wp_unslash( $_POST['notif_type'] ) ) : 'URL_UPDATED'; // phpcs:ignore WordPress.Security.NonceVerification
		$force = isset( $_POST['force'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$urls  = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $raw ) ) );
		$counts = array();
		foreach ( $urls as $u ) {
			$r            = sseo_idx_submit_url( $u, $type, 'manual', array( 'force' => $force ) );
			$counts[ $r['status'] ] = isset( $counts[ $r['status'] ] ) ? $counts[ $r['status'] ] + 1 : 1;
		}
		$parts = array();
		foreach ( $counts as $k => $v ) {
			$parts[] = $k . ': ' . $v;
		}
		$notice = array( 'success', sprintf( __( 'Finished processing %1$d URLs. %2$s', 'soradigital-seo-optimizer' ), count( $urls ), implode( ' | ', $parts ) ) );
	} elseif ( 'import_sitemap' === $action ) {
		$urls   = sseo_idx_fetch_sitemap_urls( 500 );
		if ( is_wp_error( $urls ) ) {
			$notice = array( 'error', $urls->get_error_message() );
		} else {
			$counts = array();
			foreach ( $urls as $u ) {
				$r              = sseo_idx_submit_url( $u, 'URL_UPDATED', 'sitemap' );
				$counts[ $r['status'] ] = isset( $counts[ $r['status'] ] ) ? $counts[ $r['status'] ] + 1 : 1;
			}
			$parts = array();
			foreach ( $counts as $k => $v ) {
				$parts[] = $k . ': ' . $v;
			}
			$notice = array( 'success', sprintf( __( 'Sitemap read: %1$d URLs. %2$s', 'soradigital-seo-optimizer' ), count( $urls ), implode( ' | ', $parts ) ) );
		}
	} elseif ( 'process_queue' === $action ) {
		$summary = sseo_idx_process_queue( 100 );
		$notice  = array( 'success', sprintf( __( 'Queue processed. Succeeded: %1$d, still queued: %2$d, dropped (failed 5 times): %3$d', 'soradigital-seo-optimizer' ), $summary['success'], $summary['still_queued'], $summary['dropped'] ) );
	} elseif ( 'clear_log' === $action ) {
		global $wpdb;
		$tables = sseo_idx_table_names();
		$wpdb->query( "TRUNCATE TABLE {$tables['log']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$notice = array( 'success', __( 'Log cleared.', 'soradigital-seo-optimizer' ) );
	} elseif ( 'queue_delete' === $action ) {
		global $wpdb;
		$tables  = sseo_idx_table_names();
		$qid     = isset( $_POST['queue_id'] ) ? (int) $_POST['queue_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$wpdb->delete( $tables['queue'], array( 'id' => $qid ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$notice = array( 'success', __( 'Queue item deleted.', 'soradigital-seo-optimizer' ) );
	}
	return $notice;
}

function sseo_idx_fetch_sitemap_urls( $max = 500 ) {
	$candidates = array( home_url( '/sitemap_index.xml' ), home_url( '/wp-sitemap.xml' ), home_url( '/sitemap.xml' ) );
	$start      = null;
	foreach ( $candidates as $cand ) {
		$resp = wp_remote_get( $cand, array( 'timeout' => 15 ) );
		if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
			$start = $cand;
			break;
		}
	}
	if ( null === $start ) {
		return new WP_Error( 'sseo_idx_no_sitemap', __( 'No sitemap found at /sitemap_index.xml, /wp-sitemap.xml, or /sitemap.xml.', 'soradigital-seo-optimizer' ) );
	}
	$urls  = array();
	$seen  = array();
	$stack = array( $start );
	$depth = 0;
	while ( $stack && $depth < 3 && count( $urls ) < $max ) {
		$next  = array();
		foreach ( $stack as $sm_url ) {
			if ( isset( $seen[ $sm_url ] ) ) {
				continue;
			}
			$seen[ $sm_url ] = true;
			$resp = wp_remote_get( $sm_url, array( 'timeout' => 15 ) );
			if ( is_wp_error( $resp ) ) {
				continue;
			}
			$xml = simplexml_load_string( wp_remote_retrieve_body( $resp ) );
			if ( false === $xml ) {
				continue;
			}
			foreach ( $xml->children() as $child ) {
				$loc = '';
				foreach ( $child->children() as $node ) {
					if ( 'loc' === $node->getName() ) {
						$loc = trim( (string) $node );
						break;
					}
				}
				if ( '' === $loc ) {
					continue;
				}
				if ( '.xml' === substr( $loc, -4 ) ) {
					$next[] = $loc;
				} else {
					$urls[] = $loc;
					if ( count( $urls ) >= $max ) {
						break 3;
					}
				}
			}
		}
		$stack = $next;
		$depth++;
	}
	return array_values( array_unique( $urls ) );
}

function sseo_idx_render_admin() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$notice   = sseo_idx_admin_handle_post();
	$tab      = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'keys'; // phpcs:ignore WordPress.Security.NonceVerification
	$settings = sseo_idx_settings();
	$keys     = sseo_idx_refresh_quotas( sseo_idx_get_keys() );
	global $wpdb;
	$tables = sseo_idx_table_names();

	$total_left = 0;
	$used_today = 0;
	foreach ( $keys as $k ) {
		$used_today += (int) $k['used'];
		if ( ! empty( $k['active'] ) && empty( $k['exhausted'] ) ) {
			$total_left += max( 0, (int) $settings['limit_per_key'] - (int) $k['used'] );
		}
	}
	$queued_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['queue']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	echo '<div class="wrap"><h1>SoraDigital SEO Optimizer — Indexing API <span style="font-size:12px;color:#666;">v' . esc_html( SSEO_VERSION ) . '</span></h1>';
	if ( $notice ) {
		$cls = 'success' === $notice[0] ? 'notice-success' : 'notice-error';
		echo '<div class="notice ' . esc_attr( $cls ) . ' is-dismissible"><p>' . esc_html( $notice[1] ) . '</p></div>';
	}
	echo '<p>' . wp_kses_post( sprintf( __( 'Google Indexing API quota = <strong>200 publishes/day per Google Cloud Project</strong>, resetting at midnight Pacific time. Rotation here moves <em>between projects</em> — many JSONs from the same project do not add quota. Today\'s status (Pacific: %1$s): used <strong>%2$s</strong>, active remaining <strong>%3$s</strong>, queue <strong>%4$s</strong> URLs.', 'soradigital-seo-optimizer' ), esc_html( sseo_idx_pacific_today() ), esc_html( (string) $used_today ), esc_html( (string) $total_left ), esc_html( (string) $queued_count ) ) ) . '</p>';

	$tabs = array(
		'keys'     => 'JSON / Project',
		'submit'   => __( 'Submit URLs', 'soradigital-seo-optimizer' ),
		'queue'    => sprintf( __( 'Queue (%d)', 'soradigital-seo-optimizer' ), $queued_count ),
		'log'      => 'Log',
		'settings' => __( 'Settings', 'soradigital-seo-optimizer' ),
	);
	echo '<nav class="nav-tab-wrapper">';
	foreach ( $tabs as $slug => $label ) {
		$active = $tab === $slug ? ' nav-tab-active' : '';
		echo '<a class="nav-tab' . esc_attr( $active ) . '" href="' . esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer-indexing&tab=' . $slug ) ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</nav><div style="margin-top:16px;">';

	if ( 'keys' === $tab ) {
		sseo_idx_render_tab_keys( $keys, $settings );
	} elseif ( 'submit' === $tab ) {
		sseo_idx_render_tab_submit();
	} elseif ( 'queue' === $tab ) {
		sseo_idx_render_tab_queue( $tables );
	} elseif ( 'log' === $tab ) {
		sseo_idx_render_tab_log( $tables );
	} elseif ( 'settings' === $tab ) {
		sseo_idx_render_tab_settings( $settings );
	}
	echo '</div></div>';
}

function sseo_idx_render_tab_keys( $keys, $settings ) {
	echo '<h2>' . esc_html__( 'Add a Service Account JSON', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p>' . wp_kses_post( __( 'Create a project in Google Cloud Console, enable the Indexing API, create a Service Account, download its JSON, then add that service account email as an <strong>Owner</strong> in Google Search Console for this domain. Repeat with a <strong>different project</strong> to add quota.', 'soradigital-seo-optimizer' ) ) . '</p>';
	echo '<form method="post" enctype="multipart/form-data">';
	wp_nonce_field( 'sseo_idx_admin' );
	echo '<input type="hidden" name="sseo_idx_action" value="add_key">';
	echo '<p><label>' . esc_html__( 'Upload a .json file:', 'soradigital-seo-optimizer' ) . ' <input type="file" name="sseo_idx_json_file" accept=".json,application/json"></label></p>';
	echo '<p>' . esc_html__( 'or paste the JSON contents:', 'soradigital-seo-optimizer' ) . '<br><textarea name="sseo_idx_json_text" rows="6" style="width:100%;max-width:720px;font-family:monospace;" placeholder=\'{"type":"service_account", ...}\'></textarea></p>';
	echo '<p><button class="button button-primary" type="submit">' . esc_html__( 'Add JSON', 'soradigital-seo-optimizer' ) . '</button></p></form>';

	echo '<h2 style="margin-top:28px;">' . esc_html( sprintf( __( 'Registered Projects (%d)', 'soradigital-seo-optimizer' ), count( $keys ) ) ) . '</h2>';
	if ( empty( $keys ) ) {
		echo '<p>' . esc_html__( 'No JSON yet. Add the first one above.', 'soradigital-seo-optimizer' ) . '</p>';
		return;
	}
	echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>Service Account</th><th>Project</th><th>' . esc_html__( 'Used Today', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Remaining', 'soradigital-seo-optimizer' ) . '</th><th>Status</th><th>' . esc_html__( 'Actions', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
	foreach ( $keys as $k ) {
		$left   = max( 0, (int) $settings['limit_per_key'] - (int) $k['used'] );
		$status = empty( $k['active'] ) ? __( 'Inactive', 'soradigital-seo-optimizer' ) : ( ! empty( $k['exhausted'] ) ? __( 'Exhausted (429/limit)', 'soradigital-seo-optimizer' ) : __( 'Active', 'soradigital-seo-optimizer' ) );
		echo '<tr><td>' . esc_html( $k['client_email'] ) . '</td><td>' . esc_html( $k['project_id'] ) . '</td><td>' . esc_html( (string) (int) $k['used'] ) . ' / ' . esc_html( (string) (int) $settings['limit_per_key'] ) . '</td><td>' . esc_html( (string) $left ) . '</td><td>' . esc_html( $status ) . '</td><td style="white-space:nowrap;">';
		foreach ( array( 'key_toggle' => ( empty( $k['active'] ) ? __( 'Activate', 'soradigital-seo-optimizer' ) : __( 'Deactivate', 'soradigital-seo-optimizer' ) ), 'key_reset' => __( 'Reset Quota', 'soradigital-seo-optimizer' ), 'key_delete' => __( 'Delete', 'soradigital-seo-optimizer' ) ) as $act => $label ) {
			echo '<form method="post" style="display:inline;margin-right:4px;">';
			wp_nonce_field( 'sseo_idx_admin' );
			echo '<input type="hidden" name="sseo_idx_action" value="' . esc_attr( $act ) . '"><input type="hidden" name="key_id" value="' . esc_attr( $k['id'] ) . '"><button class="button button-small" type="submit"' . ( 'key_delete' === $act ? ' onclick="return confirm(\'' . esc_js( __( 'Delete this key?', 'soradigital-seo-optimizer' ) ) . '\');"' : '' ) . '>' . esc_html( $label ) . '</button></form>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
	echo '<p style="color:#666;">' . esc_html__( 'The private key is stored encrypted in the database (key derived from this site\'s WordPress salts) and is never shown again.', 'soradigital-seo-optimizer' ) . '</p>';
}

function sseo_idx_render_tab_submit() {
	echo '<h2>' . esc_html__( 'Submit URLs Manually', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<form method="post">';
	wp_nonce_field( 'sseo_idx_admin' );
	echo '<input type="hidden" name="sseo_idx_action" value="manual_submit">';
	echo '<p><textarea name="urls" rows="10" style="width:100%;max-width:720px;" placeholder="https://example.com/article-1/&#10;https://example.com/article-2/"></textarea></p>';
	echo '<p><label>' . esc_html__( 'Kind:', 'soradigital-seo-optimizer' ) . ' <select name="notif_type"><option value="URL_UPDATED">' . esc_html__( 'URL_UPDATED (new/update)', 'soradigital-seo-optimizer' ) . '</option><option value="URL_DELETED">' . esc_html__( 'URL_DELETED (deleted)', 'soradigital-seo-optimizer' ) . '</option></select></label> ';
	echo '<label style="margin-left:12px;"><input type="checkbox" name="force" value="1"> ' . esc_html__( 'Force (skip anti-duplicate)', 'soradigital-seo-optimizer' ) . '</label></p>';
	echo '<p><button class="button button-primary" type="submit">' . esc_html__( 'Submit Now', 'soradigital-seo-optimizer' ) . '</button></p></form>';
	echo '<h2 style="margin-top:28px;">' . esc_html__( 'Import from Sitemap', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p>' . esc_html__( 'Reads this site\'s sitemap (max 500 URLs) and submits them all. Anything over quota goes to the queue automatically.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<form method="post">';
	wp_nonce_field( 'sseo_idx_admin' );
	echo '<input type="hidden" name="sseo_idx_action" value="import_sitemap">';
	echo '<p><button class="button" type="submit">' . esc_html__( 'Import & Submit from Sitemap', 'soradigital-seo-optimizer' ) . '</button></p></form>';
}

function sseo_idx_render_tab_queue( $tables ) {
	global $wpdb;
	echo '<h2>' . esc_html__( 'Queue', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<form method="post" style="margin-bottom:12px;">';
	wp_nonce_field( 'sseo_idx_admin' );
	echo '<input type="hidden" name="sseo_idx_action" value="process_queue"><button class="button button-primary" type="submit">' . esc_html__( 'Process the Queue Now (max 100)', 'soradigital-seo-optimizer' ) . '</button></form>';
	echo '<p>' . esc_html__( 'The queue is also processed automatically every 5 minutes via WP-Cron (max per batch as set in Settings). Items that fail 5 times are dropped and recorded in the Log.', 'soradigital-seo-optimizer' ) . '</p>';
	$rows = $wpdb->get_results( "SELECT * FROM {$tables['queue']} ORDER BY id ASC LIMIT 200" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'The queue is empty.', 'soradigital-seo-optimizer' ) . '</p>';
		return;
	}
	echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>URL</th><th>' . esc_html__( 'Kind', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Attempts', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Last Error', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Since', 'soradigital-seo-optimizer' ) . '</th><th></th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><td>' . esc_html( $r->url ) . '</td><td>' . esc_html( $r->notif_type ) . '</td><td>' . esc_html( (string) (int) $r->attempts ) . '</td><td>' . esc_html( (string) $r->last_error ) . '</td><td>' . esc_html( $r->created_at ) . '</td><td>';
		echo '<form method="post">';
		wp_nonce_field( 'sseo_idx_admin' );
		echo '<input type="hidden" name="sseo_idx_action" value="queue_delete"><input type="hidden" name="queue_id" value="' . esc_attr( (string) (int) $r->id ) . '"><button class="button button-small" type="submit">' . esc_html__( 'Delete', 'soradigital-seo-optimizer' ) . '</button></form>';
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
}

function sseo_idx_render_tab_log( $tables ) {
	global $wpdb;
	echo '<h2>' . esc_html__( 'Latest Submission Log', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<form method="post" style="margin-bottom:12px;">';
	wp_nonce_field( 'sseo_idx_admin' );
	echo '<input type="hidden" name="sseo_idx_action" value="clear_log"><button class="button" type="submit" onclick="return confirm(\'' . esc_js( __( 'Clear the log?', 'soradigital-seo-optimizer' ) ) . '\');">' . esc_html__( 'Clear Log', 'soradigital-seo-optimizer' ) . '</button></form>';
	echo '<p>' . wp_kses_post( __( 'A <code>success</code> status means Google accepted the notification — <strong>not</strong> a guarantee the URL is indexed.', 'soradigital-seo-optimizer' ) ) . '</p>';
	$rows = $wpdb->get_results( "SELECT * FROM {$tables['log']} ORDER BY id DESC LIMIT 100" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'The log is empty.', 'soradigital-seo-optimizer' ) . '</p>';
		return;
	}
	echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Time', 'soradigital-seo-optimizer' ) . '</th><th>URL</th><th>' . esc_html__( 'Kind', 'soradigital-seo-optimizer' ) . '</th><th>Project</th><th>Status</th><th>HTTP</th><th>' . esc_html__( 'Message', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Source', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr><td style="white-space:nowrap;">' . esc_html( $r->created_at ) . '</td><td>' . esc_html( $r->url ) . '</td><td>' . esc_html( $r->notif_type ) . '</td><td>' . esc_html( $r->project_id ) . '</td><td>' . esc_html( $r->status ) . '</td><td>' . esc_html( (string) (int) $r->http_code ) . '</td><td>' . esc_html( (string) $r->message ) . '</td><td>' . esc_html( $r->source ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}

function sseo_idx_render_tab_settings( $settings ) {
	$public_types = get_post_types( array( 'public' => true ), 'objects' );
	echo '<h2>' . esc_html__( 'Settings', 'soradigital-seo-optimizer' ) . '</h2><form method="post">';
	wp_nonce_field( 'sseo_idx_admin' );
	echo '<input type="hidden" name="sseo_idx_action" value="save_settings">';
	echo '<table class="form-table">';
	echo '<tr><th>' . esc_html__( 'Automatic', 'soradigital-seo-optimizer' ) . '</th><td>';
	echo '<label><input type="checkbox" name="auto_publish" value="1"' . checked( 1, (int) $settings['auto_publish'], false ) . '> ' . esc_html__( 'Submit when a post is published', 'soradigital-seo-optimizer' ) . '</label><br>';
	echo '<label><input type="checkbox" name="auto_update" value="1"' . checked( 1, (int) $settings['auto_update'], false ) . '> ' . esc_html__( 'Submit when a published post is updated (careful: wastes quota if you edit often)', 'soradigital-seo-optimizer' ) . '</label><br>';
	echo '<label><input type="checkbox" name="auto_delete" value="1"' . checked( 1, (int) $settings['auto_delete'], false ) . '> ' . esc_html__( 'Submit URL_DELETED when a post is moved to trash', 'soradigital-seo-optimizer' ) . '</label>';
	echo '</td></tr>';
	echo '<tr><th>' . esc_html__( 'Post Types', 'soradigital-seo-optimizer' ) . '</th><td>';
	foreach ( $public_types as $pt ) {
		$is = in_array( $pt->name, (array) $settings['post_types'], true );
		echo '<label style="display:inline-flex;align-items:center;gap:6px;margin:0 16px 6px 0;"><input type="checkbox" name="post_types[]" value="' . esc_attr( $pt->name ) . '"' . checked( true, $is, false ) . '> ' . esc_html( $pt->label ) . ' (' . esc_html( $pt->name ) . ')</label>';
	}
	echo '</td></tr>';
	echo '<tr><th><label for="sseo_idx_limit">' . esc_html__( 'Daily Limit per Project', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_idx_limit" type="number" name="limit_per_key" min="1" max="10000" value="' . esc_attr( (string) (int) $settings['limit_per_key'] ) . '"> <span style="color:#666;">' . esc_html__( 'Google\'s default: 200. Lower it if you want a reserve.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_idx_dedupe">' . esc_html__( 'Anti-Duplicate (hours)', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_idx_dedupe" type="number" name="dedupe_hours" min="0" max="168" value="' . esc_attr( (string) (int) $settings['dedupe_hours'] ) . '"> <span style="color:#666;">' . esc_html__( 'The same URL+type is not resent within this window. 0 = off.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_idx_batch">' . esc_html__( 'Queue Batch per Cron Cycle', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_idx_batch" type="number" name="queue_batch" min="1" max="200" value="' . esc_attr( (string) (int) $settings['queue_batch'] ) . '"></td></tr>';
	echo '</table><p><button class="button button-primary" type="submit">' . esc_html__( 'Save Settings', 'soradigital-seo-optimizer' ) . '</button></p></form>';
}
