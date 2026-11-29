<?php
/** IndexNow module: notify participating search engines when content is published or a slug changes. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow' );
define( 'SSEO_INDEXNOW_OPTION_LOG', 'sseo_indexnow_log' );
define( 'SSEO_INDEXNOW_MAX_URLS', 10000 );
define( 'SSEO_INDEXNOW_LOG_MAX', 20 );

/* Pure helpers. */

function sseo_indexnow_key_valid( $key ) {
	return is_string( $key ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $key );
}

function sseo_indexnow_payload( $host, $key, $urls, $limit = SSEO_INDEXNOW_MAX_URLS ) {
	$host  = strtolower( trim( (string) $host ) );
	$limit = max( 1, (int) $limit );
	$list  = array();
	$seen  = array();
	if ( is_array( $urls ) ) {
		foreach ( $urls as $u ) {
			if ( ! is_scalar( $u ) ) {
				continue;
			}
			$u = trim( (string) $u );
			if ( '' === $u || isset( $seen[ $u ] ) ) {
				continue;
			}
			$parts = parse_url( $u );
			if ( ! $parts || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
				continue;
			}
			if ( ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
				continue;
			}
			if ( strtolower( (string) $parts['host'] ) !== $host ) {
				continue;
			}
			$seen[ $u ] = true;
			$list[]     = $u;
			if ( count( $list ) >= $limit ) {
				break;
			}
		}
	}
	return array(
		'host'        => $host,
		'key'         => (string) $key,
		'keyLocation' => 'https://' . $host . '/' . (string) $key . '.txt',
		'urlList'     => $list,
	);
}

function sseo_indexnow_active( $settings ) {
	if ( ! is_array( $settings ) || empty( $settings['indexnow_enabled'] ) ) {
		return false;
	}
	return sseo_indexnow_key_valid( isset( $settings['indexnow_key'] ) ? $settings['indexnow_key'] : '' );
}

function sseo_indexnow_log_append( $log, $entry ) {
	$out = is_array( $log ) ? $log : array();
	array_unshift( $out, $entry );
	return array_slice( $out, 0, SSEO_INDEXNOW_LOG_MAX );
}

/* WordPress layer: key, key file, submission. */

function sseo_indexnow_generate_key() {
	return bin2hex( random_bytes( 16 ) );
}

function sseo_indexnow_rewrite() {
	add_rewrite_rule( '^([a-z0-9]{32})\.txt$', 'index.php?sseo_indexnow_key=$matches[1]', 'top' );
}
add_action( 'init', 'sseo_indexnow_rewrite' );

add_filter( 'query_vars', 'sseo_indexnow_query_vars' );
function sseo_indexnow_query_vars( $vars ) {
	$vars[] = 'sseo_indexnow_key';
	return $vars;
}

add_action( 'template_redirect', 'sseo_indexnow_serve_key_file', 0 );
function sseo_indexnow_serve_key_file() {
	$requested = (string) get_query_var( 'sseo_indexnow_key' );
	if ( '' === $requested ) {
		return;
	}
	$settings = sseo_settings();
	if ( ! sseo_indexnow_active( $settings ) ) {
		return;
	}
	$key = (string) $settings['indexnow_key'];
	if ( ! hash_equals( $key, $requested ) ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo $key; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}

function sseo_indexnow_submit( $urls ) {
	$settings = sseo_settings();
	if ( empty( $settings['indexnow_enabled'] ) ) {
		return array( 'ok' => false, 'status' => 0, 'count' => 0, 'message' => __( 'IndexNow is disabled.', 'soradigital-seo-optimizer' ) );
	}
	$key = isset( $settings['indexnow_key'] ) ? (string) $settings['indexnow_key'] : '';
	if ( ! sseo_indexnow_key_valid( $key ) ) {
		return array( 'ok' => false, 'status' => 0, 'count' => 0, 'message' => __( 'The IndexNow API key is missing or invalid — save the IndexNow settings to generate one.', 'soradigital-seo-optimizer' ) );
	}
	$host    = (string) parse_url( home_url( '/' ), PHP_URL_HOST );
	$payload = sseo_indexnow_payload( $host, $key, $urls );
	if ( ! $payload['urlList'] ) {
		return array( 'ok' => false, 'status' => 0, 'count' => 0, 'message' => __( 'No URLs were eligible for IndexNow submission.', 'soradigital-seo-optimizer' ) );
	}
	$response = wp_remote_post(
		SSEO_INDEXNOW_ENDPOINT,
		array(
			'timeout' => 20,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( $payload ),
		)
	);
	if ( is_wp_error( $response ) ) {
		$result = array( 'ok' => false, 'status' => 0, 'count' => count( $payload['urlList'] ), 'message' => $response->get_error_message() );
	} else {
		$code   = (int) wp_remote_retrieve_response_code( $response );
		$ok     = in_array( $code, array( 200, 202 ), true );
		$result = array(
			'ok'      => $ok,
			'status'  => $code,
			'count'   => count( $payload['urlList'] ),
			'message' => $ok ? '' : sprintf( __( 'IndexNow answered HTTP %d.', 'soradigital-seo-optimizer' ), $code ),
		);
	}
	$log = get_option( SSEO_INDEXNOW_OPTION_LOG, array() );
	update_option(
		SSEO_INDEXNOW_OPTION_LOG,
		sseo_indexnow_log_append(
			$log,
			array(
				'time'   => current_time( 'mysql' ),
				'count'  => $result['count'],
				'status' => $result['status'],
			)
		)
	);
	return $result;
}

/* Automatic triggers. */

function sseo_indexnow_post_eligible( $post ) {
	if ( ! $post || ! isset( $post->ID ) || ! isset( $post->post_type ) ) {
		return false;
	}
	if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) {
		return false;
	}
	if ( ! empty( $post->post_password ) ) {
		return false;
	}
	$type = get_post_type_object( $post->post_type );
	return $type && ! empty( $type->public );
}

add_action( 'transition_post_status', 'sseo_indexnow_on_transition', 30, 3 );
function sseo_indexnow_on_transition( $new_status, $old_status, $post ) {
	if ( 'publish' !== $new_status || 'publish' === $old_status ) {
		return;
	}
	if ( ! sseo_indexnow_active( sseo_settings() ) || ! sseo_indexnow_post_eligible( $post ) ) {
		return;
	}
	$url = get_permalink( $post->ID );
	if ( $url ) {
		sseo_indexnow_submit( array( $url ) );
	}
}

add_action( 'post_updated', 'sseo_indexnow_on_slug_change', 30, 3 );
function sseo_indexnow_on_slug_change( $post_id, $post_after, $post_before ) {
	if ( ! $post_after || ! $post_before ) {
		return;
	}
	if ( 'publish' !== $post_after->post_status || 'publish' !== $post_before->post_status ) {
		return;
	}
	if ( ! isset( $post_after->post_name, $post_before->post_name ) || $post_after->post_name === $post_before->post_name ) {
		return;
	}
	if ( ! sseo_indexnow_active( sseo_settings() ) || ! sseo_indexnow_post_eligible( $post_after ) ) {
		return;
	}
	$urls = array();
	$old  = get_permalink( $post_before );
	if ( $old ) {
		$urls[] = $old;
	}
	$new = get_permalink( $post_after );
	if ( $new ) {
		$urls[] = $new;
	}
	if ( $urls ) {
		sseo_indexnow_submit( $urls );
	}
}

/* Admin: settings section. */

function sseo_indexnow_handle_post() {
	if ( ! isset( $_POST['sseo_action'] ) || 0 !== strpos( (string) $_POST['sseo_action'], 'indexnow_' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		return null;
	}
	check_admin_referer( 'sseo_indexnow' );
	$action   = sanitize_text_field( wp_unslash( $_POST['sseo_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$settings = sseo_settings();

	if ( 'indexnow_save' === $action ) {
		$settings['indexnow_enabled'] = isset( $_POST['indexnow_enabled'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $settings['indexnow_enabled'] && ! sseo_indexnow_key_valid( isset( $settings['indexnow_key'] ) ? $settings['indexnow_key'] : '' ) ) {
			$settings['indexnow_key'] = sseo_indexnow_generate_key();
		}
		update_option( SSEO_OPTION_SETTINGS, $settings );
		return array( 'success', __( 'IndexNow settings saved.', 'soradigital-seo-optimizer' ) );
	}

	if ( 'indexnow_regenerate' === $action ) {
		$settings['indexnow_key'] = sseo_indexnow_generate_key();
		update_option( SSEO_OPTION_SETTINGS, $settings );
		return array( 'success', __( 'A new IndexNow API key was generated. Search engines will verify the new key file on their next visit.', 'soradigital-seo-optimizer' ) );
	}

	if ( 'indexnow_submit' === $action ) {
		if ( empty( $settings['indexnow_enabled'] ) ) {
			return array( 'error', __( 'IndexNow is disabled — enable it above before submitting URLs.', 'soradigital-seo-optimizer' ) );
		}
		$urls  = array( home_url( '/' ) );
		$types = array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) );
		$ids   = get_posts(
			array(
				'post_type'      => array_values( $types ),
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $ids as $id ) {
			$url = get_permalink( $id );
			if ( $url ) {
				$urls[] = $url;
			}
		}
		$result = sseo_indexnow_submit( $urls );
		if ( $result['ok'] ) {
			return array( 'success', sprintf( __( 'Submitted %1$d URL(s) to IndexNow — HTTP %2$d.', 'soradigital-seo-optimizer' ), $result['count'], $result['status'] ) );
		}
		return array( 'error', sprintf( __( 'IndexNow submission failed (HTTP %1$d): %2$s', 'soradigital-seo-optimizer' ), $result['status'], $result['message'] ) );
	}

	return null;
}

function sseo_indexnow_render_section() {
	$settings = sseo_settings();
	$enabled  = ! empty( $settings['indexnow_enabled'] );
	$key      = isset( $settings['indexnow_key'] ) ? (string) $settings['indexnow_key'] : '';
	$key_ok   = sseo_indexnow_key_valid( $key );

	echo '<h2>IndexNow</h2>';
	echo '<p style="color:#666;max-width:860px;">' . esc_html__( 'IndexNow notifies participating search engines (Bing, Yandex, and others) whenever a post is published or its slug changes, so new and updated pages can be discovered faster. It is off by default; drafts and trashed posts are never sent.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<form method="post">';
	wp_nonce_field( 'sseo_indexnow' );
	echo '<table class="form-table">';
	echo '<tr><th>' . esc_html__( 'Enable IndexNow', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="indexnow_enabled" value="1"' . checked( true, $enabled, false ) . '> ' . esc_html__( 'Send URLs to IndexNow automatically', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th><label for="sseo_indexnow_key">' . esc_html__( 'API Key', 'soradigital-seo-optimizer' ) . '</label></th><td>';
	if ( $key_ok ) {
		echo '<input id="sseo_indexnow_key" type="text" class="regular-text code" readonly value="' . esc_attr( $key ) . '">';
		echo '<p style="color:#666;">' . wp_kses_post( sprintf( __( 'The key file is served by the plugin at %s — no physical file is created. Regenerating the key replaces the old key file immediately.', 'soradigital-seo-optimizer' ), '<code>' . esc_html( home_url( '/' . $key . '.txt' ) ) . '</code>' ) ) . '</p>';
	} else {
		echo '<span style="color:#666;">' . esc_html__( 'No key yet — one is generated automatically the first time IndexNow is enabled.', 'soradigital-seo-optimizer' ) . '</span>';
	}
	echo '</td></tr>';
	echo '</table>';
	echo '<p><button class="button button-primary" type="submit" name="sseo_action" value="indexnow_save">' . esc_html__( 'Save Settings', 'soradigital-seo-optimizer' ) . '</button> ';
	echo '<button class="button" type="submit" name="sseo_action" value="indexnow_regenerate">' . esc_html__( 'Regenerate key', 'soradigital-seo-optimizer' ) . '</button> ';
	echo '<button class="button" type="submit" name="sseo_action" value="indexnow_submit">' . esc_html__( 'Submit homepage & latest posts', 'soradigital-seo-optimizer' ) . '</button></p>';
	echo '</form>';

	$log = get_option( SSEO_INDEXNOW_OPTION_LOG, array() );
	echo '<h3>' . esc_html__( 'Recent submissions', 'soradigital-seo-optimizer' ) . '</h3>';
	if ( ! is_array( $log ) || ! $log ) {
		echo '<p style="color:#666;">' . esc_html__( 'No submissions yet.', 'soradigital-seo-optimizer' ) . '</p>';
		return;
	}
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:640px;"><thead><tr><th>' . esc_html__( 'Time', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'URLs', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'HTTP status', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
	foreach ( array_slice( $log, 0, 5 ) as $entry ) {
		if ( ! is_array( $entry ) ) {
			continue;
		}
		echo '<tr><td>' . esc_html( isset( $entry['time'] ) ? (string) $entry['time'] : '' ) . '</td><td>' . esc_html( isset( $entry['count'] ) ? (string) (int) $entry['count'] : '0' ) . '</td><td>' . esc_html( isset( $entry['status'] ) && (int) $entry['status'] > 0 ? (string) (int) $entry['status'] : '—' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}
