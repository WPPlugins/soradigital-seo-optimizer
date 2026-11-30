<?php
/** Search Console module: Google search performance statistics in wp-admin (read-only API). */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_GSC_OPTION_CACHE', 'sseo_gsc_cache' );
define( 'SSEO_GSC_OPTION_HISTORY', 'sseo_gsc_history' );
define( 'SSEO_GSC_META_INSPECT', '_sseo_gsc_inspect' );
define( 'SSEO_GSC_SCOPE', 'https://www.googleapis.com/auth/webmasters.readonly' );
define( 'SSEO_GSC_API_BASE', 'https://searchconsole.googleapis.com/webmasters/v3' );
define( 'SSEO_GSC_INSPECT_URL', 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect' );
define( 'SSEO_GSC_CACHE_TTL', 43200 );
define( 'SSEO_GSC_INSPECT_TTL', 86400 );
define( 'SSEO_GSC_DATA_LAG_DAYS', 3 );
define( 'SSEO_GSC_HISTORY_MAX_SNAPSHOTS', 26 );
define( 'SSEO_GSC_HISTORY_MAX_QUERIES', 100 );
define( 'SSEO_GSC_SNAPSHOT_CRON', 'sseo_gsc_snapshot_event' );

/* Pure helpers. */

function sseo_gsc_property_guess( $home_url ) {
	$url = trim( (string) $home_url );
	if ( '' === $url ) {
		return '';
	}
	if ( false === strpos( $url, '://' ) ) {
		$url = 'https://' . $url;
	}
	return rtrim( $url, '/' ) . '/';
}

function sseo_gsc_date_range( $days, $today ) {
	$days = max( 1, (int) $days );
	try {
		$base = DateTimeImmutable::createFromFormat( 'Y-m-d', (string) $today, new DateTimeZone( 'UTC' ) );
	} catch ( Exception $e ) {
		$base = false;
	}
	if ( false === $base ) {
		return array( 'start' => '', 'end' => '' );
	}
	$end   = $base->modify( '-' . SSEO_GSC_DATA_LAG_DAYS . ' days' );
	$start = $end->modify( '-' . ( $days - 1 ) . ' days' );
	return array(
		'start' => $start->format( 'Y-m-d' ),
		'end'   => $end->format( 'Y-m-d' ),
	);
}

function sseo_gsc_build_query( $start, $end, $dimensions, $filters, $limit ) {
	$body = array(
		'startDate'  => (string) $start,
		'endDate'    => (string) $end,
		'dimensions' => array_values( array_map( 'strval', (array) $dimensions ) ),
		'rowLimit'   => max( 1, (int) $limit ),
	);
	$groups = array();
	foreach ( (array) $filters as $filter ) {
		if ( ! is_array( $filter ) || empty( $filter['dimension'] ) || ! isset( $filter['expression'] ) || '' === (string) $filter['expression'] ) {
			continue;
		}
		$groups[] = array(
			'filters' => array(
				array(
					'dimension'  => (string) $filter['dimension'],
					'operator'   => ( isset( $filter['operator'] ) && '' !== (string) $filter['operator'] ) ? (string) $filter['operator'] : 'equals',
					'expression' => (string) $filter['expression'],
				),
			),
		);
	}
	if ( $groups ) {
		$body['dimensionFilterGroups'] = $groups;
	}
	return $body;
}

/** Aggregate Search Analytics rows: clicks and impressions are summed, CTR is derived, position is weighted by impressions. */
function sseo_gsc_aggregate( $rows ) {
	$clicks      = 0.0;
	$impressions = 0.0;
	$weighted    = 0.0;
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$c = isset( $row['clicks'] ) ? (float) $row['clicks'] : 0.0;
		$i = isset( $row['impressions'] ) ? (float) $row['impressions'] : 0.0;
		$p = isset( $row['position'] ) ? (float) $row['position'] : 0.0;
		$clicks      += $c;
		$impressions += $i;
		$weighted    += $p * $i;
	}
	return array(
		'clicks'      => (int) round( $clicks ),
		'impressions' => (int) round( $impressions ),
		'ctr'         => $impressions > 0 ? $clicks / $impressions : 0.0,
		'position'    => $impressions > 0 ? $weighted / $impressions : 0.0,
	);
}

function sseo_gsc_cache_fresh( $ts, $now, $ttl ) {
	$ts  = (int) $ts;
	$now = (int) $now;
	$ttl = (int) $ttl;
	if ( $ts <= 0 || $ttl <= 0 || $ts > $now ) {
		return false;
	}
	return ( $now - $ts ) < $ttl;
}

function sseo_gsc_error_message( $http_code ) {
	$code = (int) $http_code;
	if ( 403 === $code ) {
		return __( 'Access denied (403): the selected project\'s service account is not yet a user of this Search Console property. Add that service account email under Search Console → Settings → Users and permissions (the Owner role is safest), then Refresh the data.', 'soradigital-seo-optimizer' );
	}
	if ( 404 === $code ) {
		return __( 'Property not found (404): check the GSC Property field in Settings. The URL-prefix format must exactly match what is registered in Search Console, including the protocol and www (e.g. https://www.example.com/), or use the domain format sc-domain:example.com.', 'soradigital-seo-optimizer' );
	}
	if ( 401 === $code ) {
		return __( 'Authentication failed (401): the Google token was rejected. Try Refreshing the data; if it persists, check this project\'s service account key in the Indexing API submenu.', 'soradigital-seo-optimizer' );
	}
	if ( 429 === $code ) {
		return __( 'Search Console API quota exhausted (429): wait a few minutes, then Refresh the data again.', 'soradigital-seo-optimizer' );
	}
	if ( 0 === $code ) {
		return __( 'No response from Google: check the server\'s internet connection, then try again.', 'soradigital-seo-optimizer' );
	}
	return sprintf( __( 'Google replied HTTP %d: Search Console data could not be fetched yet. Wait a moment, then Refresh the data.', 'soradigital-seo-optimizer' ), $code );
}

/* Per-URL index status (URL Inspection API). */

function sseo_gsc_inspect_status_label( $status ) {
	$labels = array(
		'indexed'  => __( 'Indexed', 'soradigital-seo-optimizer' ),
		'excluded' => __( 'Not indexed', 'soradigital-seo-optimizer' ),
		'error'    => __( 'Error', 'soradigital-seo-optimizer' ),
		'unknown'  => __( 'Unknown', 'soradigital-seo-optimizer' ),
	);
	return isset( $labels[ $status ] ) ? $labels[ $status ] : $labels['unknown'];
}

/** Parse a URL Inspection API response into a simple index status summary. */
function sseo_gsc_parse_inspection( $decoded ) {
	$result = array(
		'verdict'     => '',
		'coverage'    => '',
		'last_crawl'  => '',
		'robots'      => '',
		'fetch_state' => '',
		'status'      => 'unknown',
		'label'       => sseo_gsc_inspect_status_label( 'unknown' ),
	);
	if ( ! is_array( $decoded ) ) {
		return $result;
	}
	$node = null;
	if ( isset( $decoded['inspectionResult']['indexStatusResult'] ) && is_array( $decoded['inspectionResult']['indexStatusResult'] ) ) {
		$node = $decoded['inspectionResult']['indexStatusResult'];
	} elseif ( isset( $decoded['indexStatusResult'] ) && is_array( $decoded['indexStatusResult'] ) ) {
		$node = $decoded['indexStatusResult'];
	}
	if ( null === $node ) {
		return $result;
	}
	$result['verdict']     = isset( $node['verdict'] ) ? (string) $node['verdict'] : '';
	$result['coverage']    = isset( $node['coverageState'] ) ? (string) $node['coverageState'] : '';
	$result['last_crawl']  = isset( $node['lastCrawlTime'] ) ? (string) $node['lastCrawlTime'] : '';
	$result['robots']      = isset( $node['robotsTxtState'] ) ? (string) $node['robotsTxtState'] : '';
	$result['fetch_state'] = isset( $node['pageFetchState'] ) ? (string) $node['pageFetchState'] : '';

	$coverage_lc = strtolower( $result['coverage'] );
	if ( 'PASS' === $result['verdict'] ) {
		$result['status'] = 'indexed';
	} elseif ( 'FAIL' === $result['verdict'] ) {
		$result['status'] = 'error';
	} elseif ( false !== strpos( $coverage_lc, 'not indexed' ) || false !== strpos( $coverage_lc, 'excluded' ) || 'NEUTRAL' === $result['verdict'] ) {
		$result['status'] = 'excluded';
	}
	$result['label'] = sseo_gsc_inspect_status_label( $result['status'] );
	return $result;
}

function sseo_gsc_inspect_fresh( $entry, $now ) {
	if ( ! is_array( $entry ) || ! isset( $entry['ts'] ) ) {
		return false;
	}
	return sseo_gsc_cache_fresh( (int) $entry['ts'], (int) $now, SSEO_GSC_INSPECT_TTL );
}

/* Keyword position history. */

function sseo_gsc_snapshot_from_rows( $rows, $taken ) {
	$queries = array();
	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) || ! isset( $row['keys'][0] ) || '' === (string) $row['keys'][0] ) {
			continue;
		}
		$queries[ (string) $row['keys'][0] ] = array(
			'clicks'      => isset( $row['clicks'] ) ? (int) round( (float) $row['clicks'] ) : 0,
			'impressions' => isset( $row['impressions'] ) ? (int) round( (float) $row['impressions'] ) : 0,
			'position'    => isset( $row['position'] ) ? (float) $row['position'] : 0.0,
		);
	}
	uasort(
		$queries,
		function ( $a, $b ) {
			if ( $a['impressions'] === $b['impressions'] ) {
				return 0;
			}
			return $a['impressions'] > $b['impressions'] ? -1 : 1;
		}
	);
	if ( count( $queries ) > SSEO_GSC_HISTORY_MAX_QUERIES ) {
		$queries = array_slice( $queries, 0, SSEO_GSC_HISTORY_MAX_QUERIES, true );
	}
	return array(
		'taken'   => (int) $taken,
		'queries' => $queries,
	);
}

/** Position delta per keyword between two snapshots (previous minus current; positive means improved). */
function sseo_gsc_position_deltas( $current_queries, $previous_queries ) {
	$deltas = array();
	foreach ( (array) $current_queries as $query => $cur ) {
		if ( ! isset( $previous_queries[ $query ] ) || ! is_array( $cur ) || ! is_array( $previous_queries[ $query ] ) ) {
			continue;
		}
		$current_pos  = isset( $cur['position'] ) ? (float) $cur['position'] : 0.0;
		$previous_pos = isset( $previous_queries[ $query ]['position'] ) ? (float) $previous_queries[ $query ]['position'] : 0.0;
		$deltas[ $query ] = array(
			'current'  => $current_pos,
			'previous' => $previous_pos,
			'delta'    => $previous_pos - $current_pos,
		);
	}
	return $deltas;
}

/** Add a snapshot to the history: a same-day (UTC) snapshot replaces the existing one; the list stays sorted and capped. */
function sseo_gsc_history_add( $history, $snapshot ) {
	if ( ! is_array( $snapshot ) || ! isset( $snapshot['taken'] ) || (int) $snapshot['taken'] <= 0 ) {
		return is_array( $history ) ? array_values( $history ) : array();
	}
	$day  = gmdate( 'Y-m-d', (int) $snapshot['taken'] );
	$list = array();
	foreach ( (array) $history as $item ) {
		if ( ! is_array( $item ) || ! isset( $item['taken'] ) || (int) $item['taken'] <= 0 ) {
			continue;
		}
		if ( gmdate( 'Y-m-d', (int) $item['taken'] ) === $day ) {
			continue;
		}
		$list[] = $item;
	}
	$list[] = $snapshot;
	usort(
		$list,
		function ( $a, $b ) {
			return (int) $a['taken'] <=> (int) $b['taken'];
		}
	);
	if ( count( $list ) > SSEO_GSC_HISTORY_MAX_SNAPSHOTS ) {
		$list = array_slice( $list, -SSEO_GSC_HISTORY_MAX_SNAPSHOTS );
	}
	return array_values( $list );
}

function sseo_gsc_top_movers( $deltas, $limit = 5 ) {
	$limit    = max( 1, (int) $limit );
	$improved = array();
	$dropped  = array();
	foreach ( (array) $deltas as $query => $d ) {
		if ( ! is_array( $d ) || ! isset( $d['delta'] ) ) {
			continue;
		}
		if ( (float) $d['delta'] > 0 ) {
			$improved[ $query ] = $d;
		} elseif ( (float) $d['delta'] < 0 ) {
			$dropped[ $query ] = $d;
		}
	}
	uasort(
		$improved,
		function ( $a, $b ) {
			return (float) $b['delta'] <=> (float) $a['delta'];
		}
	);
	uasort(
		$dropped,
		function ( $a, $b ) {
			return (float) $a['delta'] <=> (float) $b['delta'];
		}
	);
	return array(
		'improved' => array_slice( $improved, 0, $limit, true ),
		'dropped'  => array_slice( $dropped, 0, $limit, true ),
	);
}

function sseo_gsc_change_text( $current, $previous ) {
	if ( null === $previous ) {
		return '–';
	}
	$delta = (float) $previous - (float) $current;
	if ( $delta > 0 ) {
		return '+' . sseo_gsc_fmt_position( $delta ) . ' ' . __( 'Improved', 'soradigital-seo-optimizer' );
	}
	if ( $delta < 0 ) {
		return '-' . sseo_gsc_fmt_position( abs( $delta ) ) . ' ' . __( 'Dropped', 'soradigital-seo-optimizer' );
	}
	return '0';
}

/* Settings and key selection. */

function sseo_gsc_property( $settings ) {
	$prop = isset( $settings['gsc_property'] ) ? trim( (string) $settings['gsc_property'] ) : '';
	if ( '' !== $prop ) {
		return $prop;
	}
	return sseo_gsc_property_guess( home_url( '/' ) );
}

function sseo_gsc_days( $settings ) {
	$days = isset( $settings['gsc_days'] ) ? (int) $settings['gsc_days'] : 28;
	return in_array( $days, array( 7, 28, 90 ), true ) ? $days : 28;
}

function sseo_gsc_pick_key( $settings ) {
	if ( ! function_exists( 'sseo_idx_get_keys' ) ) {
		return null;
	}
	$keys = sseo_idx_get_keys();
	if ( empty( $keys ) ) {
		return null;
	}
	$wanted = isset( $settings['gsc_project'] ) ? (string) $settings['gsc_project'] : '';
	if ( '' !== $wanted && isset( $keys[ $wanted ] ) ) {
		return $keys[ $wanted ];
	}
	foreach ( $keys as $key ) {
		if ( ! empty( $key['active'] ) ) {
			return $key;
		}
	}
	foreach ( $keys as $key ) {
		return $key;
	}
	return null;
}

/* Access token client (webmasters.readonly scope). */

function sseo_gsc_get_access_token( $key ) {
	$transient_key = 'sseo_gsc_tok_' . md5( $key['client_email'] );
	$cached        = get_transient( $transient_key );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}
	if ( ! function_exists( 'sseo_idx_decrypt_secret' ) || ! function_exists( 'sseo_idx_base64url_encode' ) ) {
		return new WP_Error( 'sseo_gsc_no_indexing', __( 'The Indexing API module is not available to read the service account key.', 'soradigital-seo-optimizer' ) );
	}
	$private_key = sseo_idx_decrypt_secret( $key['private_key'] );
	if ( '' === $private_key ) {
		return new WP_Error( 'sseo_gsc_no_key', sprintf( __( 'The private_key cannot be read for %s', 'soradigital-seo-optimizer' ), $key['client_email'] ) );
	}
	$now    = time();
	$header = sseo_idx_base64url_encode( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
	$claim  = sseo_idx_base64url_encode(
		wp_json_encode(
			array(
				'iss'   => $key['client_email'],
				'scope' => SSEO_GSC_SCOPE,
				'aud'   => 'https://oauth2.googleapis.com/token',
				'exp'   => $now + 3600,
				'iat'   => $now,
			)
		)
	);
	$signing_input = $header . '.' . $claim;
	$pkey          = openssl_pkey_get_private( $private_key );
	if ( false === $pkey ) {
		return new WP_Error( 'sseo_gsc_bad_pkey', sprintf( __( 'OpenSSL failed to load the private_key for %s', 'soradigital-seo-optimizer' ), $key['client_email'] ) );
	}
	$signature = '';
	$ok        = openssl_sign( $signing_input, $signature, $pkey, OPENSSL_ALGO_SHA256 );
	if ( ! $ok ) {
		return new WP_Error( 'sseo_gsc_sign_fail', sprintf( __( 'JWT signing failed for %s', 'soradigital-seo-optimizer' ), $key['client_email'] ) );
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
		return new WP_Error( 'sseo_gsc_token_fail', sprintf( __( 'Requesting an access token failed (%1$s): %2$s', 'soradigital-seo-optimizer' ), $key['client_email'], $msg ) );
	}
	$expires = isset( $body['expires_in'] ) ? max( 60, (int) $body['expires_in'] - 120 ) : 3000;
	set_transient( $transient_key, $body['access_token'], $expires );
	return $body['access_token'];
}

function sseo_gsc_api_query( $key, $property, $body ) {
	$token = sseo_gsc_get_access_token( $key );
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$url      = SSEO_GSC_API_BASE . '/sites/' . urlencode( $property ) . '/searchAnalytics/query';
	$response = wp_remote_post(
		$url,
		array(
			'timeout' => 25,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'sseo_gsc_network', sseo_gsc_error_message( 0 ) . ' (' . $response->get_error_message() . ')', array( 'http_code' => 0 ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code ) {
		return new WP_Error( 'sseo_gsc_http_' . $code, sseo_gsc_error_message( $code ), array( 'http_code' => $code ) );
	}
	return ( isset( $data['rows'] ) && is_array( $data['rows'] ) ) ? $data['rows'] : array();
}

/* Cache and data fetching. */

function sseo_gsc_cache_all() {
	$cache = get_option( SSEO_GSC_OPTION_CACHE, array() );
	return is_array( $cache ) ? $cache : array();
}

function sseo_gsc_cache_key( $kind, $page_url ) {
	if ( '' !== (string) $page_url ) {
		return $kind . '_' . md5( (string) $page_url );
	}
	return $kind;
}

function sseo_gsc_fetch( $kind, $page_url = '', $force = false ) {
	$settings = sseo_settings();
	$property = sseo_gsc_property( $settings );
	$days     = sseo_gsc_days( $settings );
	$range    = sseo_gsc_date_range( $days, current_time( 'Y-m-d' ) );
	$cache    = sseo_gsc_cache_all();
	$ckey     = sseo_gsc_cache_key( $kind, $page_url );
	$entry    = ( isset( $cache[ $ckey ] ) && is_array( $cache[ $ckey ] ) ) ? $cache[ $ckey ] : null;
	$entry_ok = null !== $entry
		&& isset( $entry['property'] ) && $entry['property'] === $property
		&& isset( $entry['start'] ) && $entry['start'] === $range['start']
		&& isset( $entry['end'] ) && $entry['end'] === $range['end'];

	$result = array(
		'ok'         => false,
		'rows'       => array(),
		'fetched_at' => 0,
		'error'      => '',
		'stale'      => false,
		'start'      => $range['start'],
		'end'        => $range['end'],
		'property'   => $property,
	);

	if ( ! $force && $entry_ok && sseo_gsc_cache_fresh( (int) $entry['fetched_at'], time(), SSEO_GSC_CACHE_TTL ) ) {
		$result['ok']         = true;
		$result['rows']       = $entry['rows'];
		$result['fetched_at'] = (int) $entry['fetched_at'];
		return $result;
	}

	if ( '' === $property ) {
		$result['error'] = __( 'The Search Console property could not be determined: fill in the GSC Property field in the SoraDigital SEO Optimizer Settings (or check the site URL in General Settings).', 'soradigital-seo-optimizer' );
		return $result;
	}
	$key = sseo_gsc_pick_key( $settings );
	if ( null === $key ) {
		$result['error'] = __( 'No service account key yet: add a service account JSON first in the Indexing API submenu — this module uses the same key.', 'soradigital-seo-optimizer' );
		return $result;
	}

	$filters = array();
	if ( '' !== (string) $page_url ) {
		$filters[] = array( 'dimension' => 'page', 'operator' => 'equals', 'expression' => (string) $page_url );
	}
	switch ( $kind ) {
		case 'pages':
			$body = sseo_gsc_build_query( $range['start'], $range['end'], array( 'page' ), array(), 25 );
			break;
		case 'queries':
			$body = sseo_gsc_build_query( $range['start'], $range['end'], array( 'query' ), array(), 25 );
			break;
		case 'queries_history':
			$body = sseo_gsc_build_query( $range['start'], $range['end'], array( 'query' ), array(), SSEO_GSC_HISTORY_MAX_QUERIES );
			break;
		case 'post_queries':
			$body = sseo_gsc_build_query( $range['start'], $range['end'], array( 'query' ), $filters, 10 );
			break;
		case 'post_stats':
			$body = sseo_gsc_build_query( $range['start'], $range['end'], array(), $filters, 1 );
			break;
		case 'totals':
		default:
			$body = sseo_gsc_build_query( $range['start'], $range['end'], array(), array(), 1 );
			break;
	}

	$rows = sseo_gsc_api_query( $key, $property, $body );
	if ( is_wp_error( $rows ) ) {
		$result['error'] = $rows->get_error_message();
		if ( $entry_ok ) {
			$result['rows']       = $entry['rows'];
			$result['fetched_at'] = (int) $entry['fetched_at'];
			$result['stale']      = true;
		}
		return $result;
	}

	$entry = array(
		'rows'       => $rows,
		'fetched_at' => time(),
		'property'   => $property,
		'start'      => $range['start'],
		'end'        => $range['end'],
	);
	$cache[ $ckey ] = $entry;
	update_option( SSEO_GSC_OPTION_CACHE, $cache, false );

	$result['ok']         = true;
	$result['rows']       = $rows;
	$result['fetched_at'] = $entry['fetched_at'];
	return $result;
}

/* Index status: API calls, per-post cache, content list. */

function sseo_gsc_configured() {
	$settings = sseo_settings();
	if ( '' === sseo_gsc_property( $settings ) ) {
		return false;
	}
	return null !== sseo_gsc_pick_key( $settings );
}

function sseo_gsc_inspect_url( $url ) {
	$settings = sseo_settings();
	$property = sseo_gsc_property( $settings );
	if ( '' === $property ) {
		return new WP_Error( 'sseo_gsc_no_property', __( 'The Search Console property could not be determined: fill in the GSC Property field in the SoraDigital SEO Optimizer Settings (or check the site URL in General Settings).', 'soradigital-seo-optimizer' ) );
	}
	$key = sseo_gsc_pick_key( $settings );
	if ( null === $key ) {
		return new WP_Error( 'sseo_gsc_no_key', __( 'No service account key yet: add a service account JSON first in the Indexing API submenu — this module uses the same key.', 'soradigital-seo-optimizer' ) );
	}
	$token = sseo_gsc_get_access_token( $key );
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$response = wp_remote_post(
		SSEO_GSC_INSPECT_URL,
		array(
			'timeout' => 25,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode(
				array(
					'inspectionUrl' => (string) $url,
					'siteUrl'       => $property,
				)
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'sseo_gsc_network', sseo_gsc_error_message( 0 ) . ' (' . $response->get_error_message() . ')', array( 'http_code' => 0 ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code ) {
		return new WP_Error( 'sseo_gsc_http_' . $code, sseo_gsc_error_message( $code ), array( 'http_code' => $code ) );
	}
	return sseo_gsc_parse_inspection( is_array( $data ) ? $data : array() );
}

function sseo_gsc_get_inspect_cache( $post_id ) {
	$entry = get_post_meta( (int) $post_id, SSEO_GSC_META_INSPECT, true );
	return ( is_array( $entry ) && isset( $entry['ts'] ) ) ? $entry : null;
}

function sseo_gsc_inspect_post( $post_id, $force = false ) {
	$post_id = (int) $post_id;
	$cached  = sseo_gsc_get_inspect_cache( $post_id );
	if ( ! $force && null !== $cached && sseo_gsc_inspect_fresh( $cached, time() ) ) {
		return $cached;
	}
	$permalink = get_permalink( $post_id );
	if ( ! $permalink ) {
		return new WP_Error( 'sseo_gsc_no_permalink', __( 'No Search Console data for this URL yet.', 'soradigital-seo-optimizer' ) );
	}
	$parsed = sseo_gsc_inspect_url( $permalink );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}
	$entry = array(
		'ts'         => time(),
		'status'     => $parsed['status'],
		'coverage'   => $parsed['coverage'],
		'last_crawl' => $parsed['last_crawl'],
		'verdict'    => $parsed['verdict'],
		'label'      => $parsed['label'],
	);
	update_post_meta( $post_id, SSEO_GSC_META_INSPECT, $entry );
	return $entry;
}

function sseo_gsc_recent_published( $limit = 50 ) {
	return get_posts(
		array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, (int) $limit ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
}

/* Keyword position history: storage, snapshots, weekly cron. */

function sseo_gsc_history_all() {
	$history = get_option( SSEO_GSC_OPTION_HISTORY, array() );
	return is_array( $history ) ? array_values( $history ) : array();
}

function sseo_gsc_take_snapshot() {
	$result = sseo_gsc_fetch( 'queries_history', '', true );
	if ( '' !== $result['error'] ) {
		return new WP_Error( 'sseo_gsc_snapshot_fail', $result['error'] );
	}
	$snapshot = sseo_gsc_snapshot_from_rows( $result['rows'], time() );
	$history  = sseo_gsc_history_add( sseo_gsc_history_all(), $snapshot );
	update_option( SSEO_GSC_OPTION_HISTORY, $history, false );
	return $snapshot;
}

add_action( 'init', 'sseo_gsc_ensure_snapshot_cron' );
function sseo_gsc_ensure_snapshot_cron() {
	if ( ! wp_next_scheduled( SSEO_GSC_SNAPSHOT_CRON ) ) {
		wp_schedule_event( time() + 86400, 'weekly', SSEO_GSC_SNAPSHOT_CRON );
	}
}

function sseo_gsc_clear_snapshot_cron() {
	wp_clear_scheduled_hook( SSEO_GSC_SNAPSHOT_CRON );
}

add_action( SSEO_GSC_SNAPSHOT_CRON, 'sseo_gsc_snapshot_cron_run' );
function sseo_gsc_snapshot_cron_run() {
	if ( ! sseo_gsc_configured() ) {
		return;
	}
	sseo_gsc_take_snapshot();
}

/* Display formatting. */

function sseo_gsc_fmt_int( $n ) {
	return number_format_i18n( (float) $n, 0 );
}

function sseo_gsc_fmt_ctr( $ctr ) {
	return number_format_i18n( (float) $ctr * 100, 2 ) . '%';
}

function sseo_gsc_fmt_position( $position ) {
	return number_format_i18n( (float) $position, 1 );
}

function sseo_gsc_fmt_fetched( $ts ) {
	if ( (int) $ts <= 0 ) {
		return __( 'never', 'soradigital-seo-optimizer' );
	}
	return date_i18n( 'd M Y H:i', (int) $ts );
}

function sseo_gsc_render_rows_table( $rows, $first_label, $prev_positions = null ) {
	if ( empty( $rows ) ) {
		echo '<p style="color:#666;">' . esc_html__( 'No data rows in this range.', 'soradigital-seo-optimizer' ) . '</p>';
		return;
	}
	$with_history = is_array( $prev_positions );
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:980px;"><thead><tr><th>' . esc_html( $first_label ) . '</th><th style="width:90px;">' . esc_html__( 'Clicks', 'soradigital-seo-optimizer' ) . '</th><th style="width:90px;">' . esc_html__( 'Impressions', 'soradigital-seo-optimizer' ) . '</th><th style="width:80px;">CTR</th><th style="width:80px;">' . esc_html__( 'Position', 'soradigital-seo-optimizer' ) . '</th>';
	if ( $with_history ) {
		echo '<th style="width:80px;">' . esc_html__( 'Prev.', 'soradigital-seo-optimizer' ) . '</th><th style="width:130px;">' . esc_html__( 'Change', 'soradigital-seo-optimizer' ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$label = isset( $row['keys'][0] ) ? (string) $row['keys'][0] : '';
		echo '<tr><td style="word-break:break-word;">' . esc_html( $label ) . '</td>';
		echo '<td>' . esc_html( sseo_gsc_fmt_int( isset( $row['clicks'] ) ? $row['clicks'] : 0 ) ) . '</td>';
		echo '<td>' . esc_html( sseo_gsc_fmt_int( isset( $row['impressions'] ) ? $row['impressions'] : 0 ) ) . '</td>';
		echo '<td>' . esc_html( sseo_gsc_fmt_ctr( isset( $row['ctr'] ) ? $row['ctr'] : 0 ) ) . '</td>';
		echo '<td>' . esc_html( sseo_gsc_fmt_position( isset( $row['position'] ) ? $row['position'] : 0 ) ) . '</td>';
		if ( $with_history ) {
			$prev = isset( $prev_positions[ $label ] ) ? (float) $prev_positions[ $label ] : null;
			echo '<td>' . esc_html( null === $prev ? '–' : sseo_gsc_fmt_position( $prev ) ) . '</td>';
			echo '<td>' . esc_html( sseo_gsc_change_text( isset( $row['position'] ) ? (float) $row['position'] : 0.0, $prev ) ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}

/* Admin: Search Console page. */

add_action( 'admin_menu', 'sseo_gsc_admin_menu', 20 );
function sseo_gsc_admin_menu() {
	add_submenu_page(
		'soradigital-seo-optimizer',
		'Search Console — SoraDigital SEO Optimizer',
		'Search Console',
		sseo_admin_capability(),
		'soradigital-seo-optimizer-gsc',
		'sseo_render_gsc_page'
	);
}

function sseo_gsc_handle_post() {
	if ( ! isset( $_POST['sseo_gsc_action'] ) || ! current_user_can( sseo_admin_capability() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	check_admin_referer( 'sseo_gsc_admin' );
	$action = sanitize_text_field( wp_unslash( $_POST['sseo_gsc_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'refresh' === $action ) {
		$errors = array();
		foreach ( array( 'totals', 'pages', 'queries' ) as $kind ) {
			$r = sseo_gsc_fetch( $kind, '', true );
			if ( '' !== $r['error'] ) {
				$errors[] = $r['error'];
			}
		}
		if ( $errors ) {
			return array( 'error', $errors[0] );
		}
		return array( 'success', __( 'Search Console data refreshed.', 'soradigital-seo-optimizer' ) );
	}
	if ( 'snapshot_now' === $action ) {
		$snapshot = sseo_gsc_take_snapshot();
		$code     = is_wp_error( $snapshot ) ? 'snapshot_error' : 'snapshot_ok';
		wp_safe_redirect( add_query_arg( 'sseo_gsc_notice', $code, admin_url( 'admin.php?page=soradigital-seo-optimizer-gsc' ) ) );
		exit;
	}
	if ( 'inspect_one' === $action ) {
		$post_id = isset( $_POST['sseo_gsc_post_id'] ) ? (int) $_POST['sseo_gsc_post_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$entry   = $post_id > 0 ? sseo_gsc_inspect_post( $post_id, true ) : null;
		$args    = array(
			'sseo_gsc_notice' => is_wp_error( $entry ) || null === $entry ? 'inspect_error' : 'inspect_ok',
			'sseo_gsc_n'      => is_wp_error( $entry ) || null === $entry ? 0 : 1,
		);
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=soradigital-seo-optimizer-gsc' ) ) );
		exit;
	}
	if ( 'inspect_batch' === $action ) {
		$checked = 0;
		$failed  = 0;
		foreach ( sseo_gsc_recent_published( 50 ) as $recent ) {
			if ( $checked + $failed >= 20 ) {
				break;
			}
			$entry = sseo_gsc_get_inspect_cache( $recent->ID );
			if ( null !== $entry && sseo_gsc_inspect_fresh( $entry, time() ) ) {
				continue;
			}
			$result = sseo_gsc_inspect_post( $recent->ID, true );
			if ( is_wp_error( $result ) ) {
				$failed++;
			} else {
				$checked++;
			}
		}
		$args = array(
			'sseo_gsc_notice' => $checked > 0 ? 'inspect_ok' : 'inspect_error',
			'sseo_gsc_n'      => $checked,
		);
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=soradigital-seo-optimizer-gsc' ) ) );
		exit;
	}
	return null;
}

function sseo_gsc_redirect_notice() {
	if ( ! isset( $_GET['sseo_gsc_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	$code = sanitize_key( wp_unslash( $_GET['sseo_gsc_notice'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$n    = isset( $_GET['sseo_gsc_n'] ) ? (int) $_GET['sseo_gsc_n'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	switch ( $code ) {
		case 'snapshot_ok':
			return array( 'success', __( 'Keyword position snapshot saved.', 'soradigital-seo-optimizer' ) );
		case 'snapshot_error':
			return array( 'error', __( 'The snapshot could not be taken — check the Search Console configuration above.', 'soradigital-seo-optimizer' ) );
		case 'inspect_ok':
			return array( 'success', sprintf( __( 'Index status checked for %d URL(s).', 'soradigital-seo-optimizer' ), $n ) );
		case 'inspect_error':
			return array( 'error', __( 'The index status check failed — check the Search Console configuration above.', 'soradigital-seo-optimizer' ) );
	}
	return null;
}

function sseo_gsc_latest_snapshot_positions() {
	$history = sseo_gsc_history_all();
	if ( empty( $history ) ) {
		return null;
	}
	$latest    = end( $history );
	$positions = array();
	foreach ( ( isset( $latest['queries'] ) && is_array( $latest['queries'] ) ) ? $latest['queries'] : array() as $query => $data ) {
		$positions[ $query ] = isset( $data['position'] ) ? (float) $data['position'] : 0.0;
	}
	return $positions;
}

function sseo_gsc_render_history_section() {
	$history = sseo_gsc_history_all();
	echo '<h2 style="margin-top:24px;">' . esc_html__( 'Keyword Position History', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<form method="post" style="margin:10px 0 14px;">';
	wp_nonce_field( 'sseo_gsc_admin' );
	echo '<input type="hidden" name="sseo_gsc_action" value="snapshot_now"><button class="button" type="submit">' . esc_html__( 'Take snapshot now', 'soradigital-seo-optimizer' ) . '</button> <span style="color:#666;">' . esc_html__( 'A snapshot stores the current top keywords and their average positions (same data range as above). Snapshots are also taken automatically every week; at most 26 are kept.', 'soradigital-seo-optimizer' ) . '</span></form>';
	if ( empty( $history ) ) {
		echo '<p style="color:#666;">' . esc_html__( 'No snapshots yet. Take the first snapshot to start tracking keyword position changes.', 'soradigital-seo-optimizer' ) . '</p>';
		return;
	}
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:980px;"><thead><tr><th>' . esc_html__( 'Snapshot', 'soradigital-seo-optimizer' ) . '</th><th style="width:140px;">' . esc_html__( 'Keywords', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
	foreach ( array_reverse( $history ) as $snapshot ) {
		$count = isset( $snapshot['queries'] ) && is_array( $snapshot['queries'] ) ? count( $snapshot['queries'] ) : 0;
		echo '<tr><td>' . esc_html( date_i18n( 'd M Y H:i', (int) $snapshot['taken'] ) ) . '</td><td>' . esc_html( (string) $count ) . '</td></tr>';
	}
	echo '</tbody></table></div>';

	if ( count( $history ) < 2 ) {
		return;
	}
	$latest   = $history[ count( $history ) - 1 ];
	$previous = $history[ count( $history ) - 2 ];
	$deltas   = sseo_gsc_position_deltas(
		isset( $latest['queries'] ) && is_array( $latest['queries'] ) ? $latest['queries'] : array(),
		isset( $previous['queries'] ) && is_array( $previous['queries'] ) ? $previous['queries'] : array()
	);
	$movers = sseo_gsc_top_movers( $deltas, 5 );
	echo '<p style="margin:14px 0 6px;"><strong>' . sprintf( esc_html__( 'Biggest changes between the last two snapshots (%1$s → %2$s):', 'soradigital-seo-optimizer' ), esc_html( date_i18n( 'd M Y', (int) $previous['taken'] ) ), esc_html( date_i18n( 'd M Y', (int) $latest['taken'] ) ) ) . '</strong></p>';
	if ( empty( $movers['improved'] ) && empty( $movers['dropped'] ) ) {
		echo '<p style="color:#666;">' . esc_html__( 'No position changes between the last two snapshots.', 'soradigital-seo-optimizer' ) . '</p>';
		return;
	}
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:980px;"><thead><tr><th>' . esc_html__( 'Keyword', 'soradigital-seo-optimizer' ) . '</th><th style="width:90px;">' . esc_html__( 'Prev.', 'soradigital-seo-optimizer' ) . '</th><th style="width:90px;">' . esc_html__( 'Position', 'soradigital-seo-optimizer' ) . '</th><th style="width:130px;">' . esc_html__( 'Change', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
	foreach ( array( 'improved', 'dropped' ) as $group ) {
		foreach ( $movers[ $group ] as $query => $d ) {
			echo '<tr><td style="word-break:break-word;">' . esc_html( $query ) . '</td>';
			echo '<td>' . esc_html( sseo_gsc_fmt_position( $d['previous'] ) ) . '</td>';
			echo '<td>' . esc_html( sseo_gsc_fmt_position( $d['current'] ) ) . '</td>';
			echo '<td>' . esc_html( sseo_gsc_change_text( $d['current'], $d['previous'] ) ) . '</td></tr>';
		}
	}
	echo '</tbody></table></div>';
}

function sseo_gsc_render_index_status_section() {
	echo '<h2 style="margin-top:24px;">' . esc_html__( 'Index Status', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;max-width:980px;">' . esc_html__( 'Index status comes from the URL Inspection API and is cached per post for 24 hours. Checking sends only that post\'s URL to Google.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<form method="post" style="margin:10px 0 14px;">';
	wp_nonce_field( 'sseo_gsc_admin' );
	echo '<input type="hidden" name="sseo_gsc_action" value="inspect_batch"><button class="button" type="submit">' . esc_html__( 'Check first 20 unchecked', 'soradigital-seo-optimizer' ) . '</button> <span style="color:#666;">' . esc_html__( 'Checks up to 20 published posts/pages below whose cached status is missing or older than 24 hours.', 'soradigital-seo-optimizer' ) . '</span></form>';

	$posts = sseo_gsc_recent_published( 50 );
	if ( empty( $posts ) ) {
		echo '<p style="color:#666;">' . esc_html__( 'No published posts or pages yet.', 'soradigital-seo-optimizer' ) . '</p>';
		return;
	}
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:980px;"><thead><tr><th>' . esc_html__( 'Title', 'soradigital-seo-optimizer' ) . '</th><th style="width:170px;">' . esc_html__( 'Index Status', 'soradigital-seo-optimizer' ) . '</th><th style="width:150px;">' . esc_html__( 'Last crawled', 'soradigital-seo-optimizer' ) . '</th><th style="width:110px;"></th></tr></thead><tbody>';
	foreach ( $posts as $recent ) {
		$entry = sseo_gsc_get_inspect_cache( $recent->ID );
		echo '<tr><td><a href="' . esc_url( get_edit_post_link( $recent->ID, 'raw' ) ) . '">' . esc_html( get_the_title( $recent ) ) . '</a><br><span style="color:#666;word-break:break-word;">' . esc_html( (string) get_permalink( $recent ) ) . '</span></td>';
		if ( null === $entry ) {
			echo '<td>' . esc_html__( 'Not checked yet', 'soradigital-seo-optimizer' ) . '</td><td>–</td>';
		} else {
			$detail = isset( $entry['coverage'] ) && '' !== (string) $entry['coverage'] ? ' — ' . (string) $entry['coverage'] : '';
			echo '<td>' . esc_html( sseo_gsc_inspect_status_label( isset( $entry['status'] ) ? $entry['status'] : 'unknown' ) . $detail ) . '<br><span style="color:#666;">' . esc_html( sprintf( __( 'Checked: %s', 'soradigital-seo-optimizer' ), sseo_gsc_fmt_fetched( (int) $entry['ts'] ) ) ) . '</span></td>';
			$crawl = isset( $entry['last_crawl'] ) && '' !== (string) $entry['last_crawl'] ? date_i18n( 'd M Y H:i', strtotime( (string) $entry['last_crawl'] ) ) : '–';
			echo '<td>' . esc_html( $crawl ) . '</td>';
		}
		echo '<td><form method="post">';
		wp_nonce_field( 'sseo_gsc_admin' );
		echo '<input type="hidden" name="sseo_gsc_action" value="inspect_one"><input type="hidden" name="sseo_gsc_post_id" value="' . esc_attr( (string) $recent->ID ) . '"><button class="button" type="submit">' . esc_html__( 'Check', 'soradigital-seo-optimizer' ) . '</button></form></td></tr>';
	}
	echo '</tbody></table></div>';
}

function sseo_render_gsc_page() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$notice   = sseo_gsc_handle_post();
	if ( null === $notice ) {
		$notice = sseo_gsc_redirect_notice();
	}
	$settings = sseo_settings();
	$property = sseo_gsc_property( $settings );
	$days     = sseo_gsc_days( $settings );

	$totals  = sseo_gsc_fetch( 'totals' );
	$pages   = sseo_gsc_fetch( 'pages' );
	$queries = sseo_gsc_fetch( 'queries' );
	$agg     = sseo_gsc_aggregate( $totals['rows'] );

	echo '<div class="wrap"><h1>SoraDigital SEO Optimizer — Search Console <span style="font-size:12px;color:#666;">v' . esc_html( SSEO_VERSION ) . '</span></h1>';
	if ( $notice ) {
		$cls = 'success' === $notice[0] ? 'notice-success' : 'notice-error';
		echo '<div class="notice ' . esc_attr( $cls ) . ' is-dismissible"><p>' . esc_html( $notice[1] ) . '</p></div>';
	}
	echo '<p>' . wp_kses_post( sprintf( __( 'Property: <strong>%1$s</strong> · Range: <strong>%2$s days</strong> (%3$s to %4$s) · Data last updated: <strong>%5$s</strong>. Google data is delayed by about 3 days; change the property/project/range in <a href="%6$s">Settings</a>.', 'soradigital-seo-optimizer' ), esc_html( $property ), esc_html( (string) $days ), esc_html( $totals['start'] ), esc_html( $totals['end'] ), esc_html( sseo_gsc_fmt_fetched( $totals['fetched_at'] ) ), esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer#sseo-tab-gsc' ) ) ) ) . '</p>';
	echo '<form method="post" style="margin:10px 0 16px;">';
	wp_nonce_field( 'sseo_gsc_admin' );
	echo '<input type="hidden" name="sseo_gsc_action" value="refresh"><button class="button button-primary" type="submit">' . esc_html__( 'Refresh data', 'soradigital-seo-optimizer' ) . '</button> <span style="color:#666;">' . esc_html__( 'Fetches fresh data from Google now (bypasses the 12-hour cache).', 'soradigital-seo-optimizer' ) . '</span></form>';

	if ( '' !== $totals['error'] && empty( $totals['rows'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $totals['error'] ) . '</p></div></div>';
		return;
	}
	if ( '' !== $totals['error'] && $totals['stale'] ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'The latest fetch failed — the numbers below are the last stored data.', 'soradigital-seo-optimizer' ) . ' ' . esc_html( $totals['error'] ) . '</p></div>';
	}

	echo '<div style="display:flex;gap:12px;flex-wrap:wrap;margin:14px 0;">';
	$cards = array(
		__( 'Total Clicks', 'soradigital-seo-optimizer' )       => sseo_gsc_fmt_int( $agg['clicks'] ),
		__( 'Total Impressions', 'soradigital-seo-optimizer' )  => sseo_gsc_fmt_int( $agg['impressions'] ),
		__( 'Average CTR', 'soradigital-seo-optimizer' )        => sseo_gsc_fmt_ctr( $agg['ctr'] ),
		__( 'Average Position', 'soradigital-seo-optimizer' )   => sseo_gsc_fmt_position( $agg['position'] ),
	);
	foreach ( $cards as $label => $value ) {
		echo '<div style="background:#fff;border:1px solid #dcdcde;padding:12px 16px;min-width:180px;"><div style="color:#666;font-size:12px;">' . esc_html( $label ) . '</div><div style="font-size:18px;font-weight:600;margin-top:4px;">' . esc_html( $value ) . '</div></div>';
	}
	echo '</div>';
	echo '<p style="color:#666;">' . esc_html__( 'The average position is an impression-weighted average. CTR is calculated from total clicks ÷ total impressions for this range.', 'soradigital-seo-optimizer' ) . '</p>';

	echo '<h2 style="margin-top:24px;">' . esc_html__( 'Top Pages', 'soradigital-seo-optimizer' ) . '</h2>';
	if ( '' !== $pages['error'] && empty( $pages['rows'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $pages['error'] ) . '</p></div>';
	} else {
		sseo_gsc_render_rows_table( $pages['rows'], __( 'Page', 'soradigital-seo-optimizer' ) );
	}

	echo '<h2 style="margin-top:24px;">' . esc_html__( 'Top Keywords', 'soradigital-seo-optimizer' ) . '</h2>';
	if ( '' !== $queries['error'] && empty( $queries['rows'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $queries['error'] ) . '</p></div>';
	} else {
		sseo_gsc_render_rows_table( $queries['rows'], __( 'Keyword', 'soradigital-seo-optimizer' ), sseo_gsc_latest_snapshot_positions() );
	}

	sseo_gsc_render_history_section();
	sseo_gsc_render_index_status_section();
	echo '</div>';
}

/* Per-post editor panel. */

add_action( 'add_meta_boxes', 'sseo_gsc_add_meta_box' );
function sseo_gsc_add_meta_box() {
	foreach ( get_post_types( array( 'public' => true ) ) as $pt ) {
		add_meta_box(
			'sseo_gsc_box',
			'SoraDigital SEO Optimizer — Search Console',
			'sseo_gsc_render_post_panel',
			$pt,
			'normal',
			'low'
		);
	}
}

/* Per-post panel: index status actions. */

/** Enqueues the responsive table style on all plugin admin pages and the post editor. */
add_action( 'admin_enqueue_scripts', 'sseo_gsc_table_assets' );
function sseo_gsc_table_assets( $hook_suffix ) {
	if ( false === strpos( $hook_suffix, 'soradigital-seo-optimizer' ) && ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_register_style( 'sseo-gsc-tables', false, array(), SSEO_VERSION );
	wp_enqueue_style( 'sseo-gsc-tables' );
	wp_add_inline_style( 'sseo-gsc-tables', '.sseo-table-wrap{width:100%;box-sizing:border-box;overflow-x:auto;max-width:980px}.sseo-table-wrap table{min-width:640px}.sseo-table-wrap td:first-child,.sseo-table-wrap th:first-child{min-width:220px}.sseo-bulk-meta-table{min-width:980px}.sseo-bulk-meta-table th:nth-child(1),.sseo-bulk-meta-table td:nth-child(1){min-width:220px}.sseo-bulk-meta-table th:nth-child(2),.sseo-bulk-meta-table td:nth-child(2){min-width:220px}.sseo-bulk-meta-table th:nth-child(3),.sseo-bulk-meta-table td:nth-child(3){min-width:280px}.sseo-bulk-meta-table th:nth-child(4),.sseo-bulk-meta-table td:nth-child(4){min-width:180px}.sseo-bulk-meta-table input[type="text"],.sseo-bulk-meta-table textarea{width:100%;box-sizing:border-box}' );
}

add_action( 'admin_enqueue_scripts', 'sseo_gsc_post_panel_js' );
function sseo_gsc_post_panel_js( $hook_suffix ) {
	if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
		return;
	}
	wp_register_script( 'sseo-admin', false, array(), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-admin' );
	$js = <<<'JS'
(function () {
	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.sseo-gsc-post-action') : null;
		if (!btn) { return; }
		var form = document.createElement('form');
		form.method = 'post';
		form.action = btn.getAttribute('data-post-url');
		function addField(name, value) {
			var input = document.createElement('input');
			input.type = 'hidden';
			input.name = name;
			input.value = value;
			form.appendChild(input);
		}
		addField('action', btn.getAttribute('data-action'));
		addField('sseo_gsc_post_id', btn.getAttribute('data-post-id'));
		addField('_wpnonce', btn.getAttribute('data-nonce'));
		document.body.appendChild(form);
		form.submit();
	});
})();
JS;
	wp_add_inline_script( 'sseo-admin', $js );
}

add_action( 'admin_post_sseo_gsc_inspect', 'sseo_gsc_handle_inspect_post' );
function sseo_gsc_handle_inspect_post() {
	$post_id = isset( $_POST['sseo_gsc_post_id'] ) ? (int) $_POST['sseo_gsc_post_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	check_admin_referer( 'sseo_gsc_inspect_' . $post_id );
	$entry = sseo_gsc_inspect_post( $post_id, true );
	wp_safe_redirect( add_query_arg( 'sseo_gsc_checked', is_wp_error( $entry ) ? 'error' : 'ok', get_edit_post_link( $post_id, 'raw' ) ) );
	exit;
}

add_action( 'admin_post_sseo_gsc_submit_indexing', 'sseo_gsc_handle_submit_indexing' );
function sseo_gsc_handle_submit_indexing() {
	$post_id = isset( $_POST['sseo_gsc_post_id'] ) ? (int) $_POST['sseo_gsc_post_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	check_admin_referer( 'sseo_gsc_idx_' . $post_id );
	$status    = 'error';
	$permalink = get_permalink( $post_id );
	if ( $permalink && function_exists( 'sseo_idx_submit_url' ) ) {
		$result = sseo_idx_submit_url( $permalink, 'URL_UPDATED', 'manual' );
		$status = ( is_array( $result ) && isset( $result['status'] ) ) ? (string) $result['status'] : 'error';
	}
	wp_safe_redirect( add_query_arg( 'sseo_gsc_idx', $status, get_edit_post_link( $post_id, 'raw' ) ) );
	exit;
}

function sseo_gsc_render_inspect_block( $post, $permalink ) {
	echo '<div style="margin-top:12px;border-top:1px solid #eee;padding-top:10px;">';
	if ( isset( $_GET['sseo_gsc_checked'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$checked = sanitize_key( wp_unslash( $_GET['sseo_gsc_checked'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'ok' === $checked ) {
			echo '<p style="margin:4px 0;"><strong>' . esc_html__( 'Index status checked.', 'soradigital-seo-optimizer' ) . '</strong></p>';
		} else {
			echo '<p style="margin:4px 0;color:#b32d2e;"><strong>' . esc_html__( 'The index status check failed — check the Search Console configuration above.', 'soradigital-seo-optimizer' ) . '</strong></p>';
		}
	}
	if ( isset( $_GET['sseo_gsc_idx'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$idx_status = sanitize_key( wp_unslash( $_GET['sseo_gsc_idx'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'error' === $idx_status ) {
			echo '<p style="margin:4px 0;color:#b32d2e;"><strong>' . esc_html__( 'Indexing API submission failed.', 'soradigital-seo-optimizer' ) . '</strong></p>';
		} elseif ( 'skipped' === $idx_status ) {
			echo '<p style="margin:4px 0;"><strong>' . esc_html__( 'Already submitted recently (anti-duplicate window) — not sent again.', 'soradigital-seo-optimizer' ) . '</strong></p>';
		} else {
			echo '<p style="margin:4px 0;"><strong>' . esc_html__( 'The URL was submitted via the Indexing API.', 'soradigital-seo-optimizer' ) . '</strong></p>';
		}
	}
	$entry = sseo_gsc_get_inspect_cache( $post->ID );
	echo '<p style="margin:4px 0;">' . esc_html__( 'Index Status', 'soradigital-seo-optimizer' ) . ': ';
	if ( null === $entry ) {
		echo '<strong>' . esc_html__( 'Not checked yet', 'soradigital-seo-optimizer' ) . '</strong>';
	} else {
		echo '<strong>' . esc_html( sseo_gsc_inspect_status_label( isset( $entry['status'] ) ? $entry['status'] : 'unknown' ) ) . '</strong>';
		if ( isset( $entry['coverage'] ) && '' !== (string) $entry['coverage'] ) {
			echo ' — ' . esc_html( (string) $entry['coverage'] );
		}
		if ( isset( $entry['last_crawl'] ) && '' !== (string) $entry['last_crawl'] ) {
			echo '<br><span style="color:#666;">' . esc_html__( 'Last crawled', 'soradigital-seo-optimizer' ) . ': ' . esc_html( date_i18n( 'd M Y H:i', strtotime( (string) $entry['last_crawl'] ) ) ) . '</span>';
		}
		echo '<br><span style="color:#666;">' . esc_html( sprintf( __( 'Checked: %s', 'soradigital-seo-optimizer' ), sseo_gsc_fmt_fetched( (int) $entry['ts'] ) ) ) . '</span>';
	}
	echo '</p>';
	echo '<button type="button" class="button sseo-gsc-post-action" data-action="sseo_gsc_inspect" data-post-id="' . esc_attr( (string) $post->ID ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'sseo_gsc_inspect_' . $post->ID ) ) . '" data-post-url="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:2px 6px 2px 0;">' . esc_html__( 'Check index status', 'soradigital-seo-optimizer' ) . '</button>';
	if ( null !== $entry && 'indexed' !== $entry['status'] && function_exists( 'sseo_idx_submit_url' ) ) {
		echo '<button type="button" class="button sseo-gsc-post-action" data-action="sseo_gsc_submit_indexing" data-post-id="' . esc_attr( (string) $post->ID ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'sseo_gsc_idx_' . $post->ID ) ) . '" data-post-url="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:2px 0;">' . esc_html__( 'Submit via Indexing API', 'soradigital-seo-optimizer' ) . '</button>';
	}
	echo '</div>';
}

function sseo_gsc_render_post_panel( $post ) {
	$settings = sseo_settings();
	$days     = sseo_gsc_days( $settings );
	echo '<div style="padding:2px 0;">';
	if ( ! $post || 'publish' !== $post->post_status ) {
		echo '<p style="color:#666;margin:4px 0;">' . esc_html__( 'Search Console statistics will appear here after this content is published and starts appearing in Google search results.', 'soradigital-seo-optimizer' ) . '</p></div>';
		return;
	}
	$permalink = get_permalink( $post );
	if ( ! $permalink ) {
		echo '<p style="color:#666;margin:4px 0;">' . esc_html__( 'No Search Console data for this URL yet.', 'soradigital-seo-optimizer' ) . '</p></div>';
		return;
	}
	$stats = sseo_gsc_fetch( 'post_stats', $permalink );
	if ( '' !== $stats['error'] && empty( $stats['rows'] ) ) {
		echo '<p style="color:#666;margin:4px 0;">' . esc_html( $stats['error'] ) . '</p>';
	} elseif ( empty( $stats['rows'] ) ) {
		echo '<p style="color:#666;margin:4px 0;">' . esc_html__( 'No Search Console data for this URL yet.', 'soradigital-seo-optimizer' ) . '</p>';
	} else {
		$agg = sseo_gsc_aggregate( $stats['rows'] );
		echo '<p style="margin:4px 0 8px;">' . wp_kses_post( sprintf( __( 'This URL\'s performance, <strong>%1$s days</strong> (%2$s to %3$s): ', 'soradigital-seo-optimizer' ), esc_html( (string) $days ), esc_html( $stats['start'] ), esc_html( $stats['end'] ) ) );
		echo esc_html__( 'Clicks', 'soradigital-seo-optimizer' ) . ' <strong>' . esc_html( sseo_gsc_fmt_int( $agg['clicks'] ) ) . '</strong> · ';
		echo esc_html__( 'Impressions', 'soradigital-seo-optimizer' ) . ' <strong>' . esc_html( sseo_gsc_fmt_int( $agg['impressions'] ) ) . '</strong> · ';
		echo 'CTR <strong>' . esc_html( sseo_gsc_fmt_ctr( $agg['ctr'] ) ) . '</strong> · ';
		echo esc_html__( 'Position', 'soradigital-seo-optimizer' ) . ' <strong>' . esc_html( sseo_gsc_fmt_position( $agg['position'] ) ) . '</strong></p>';

		$queries = sseo_gsc_fetch( 'post_queries', $permalink );
		if ( ! empty( $queries['rows'] ) ) {
			echo '<p style="margin:10px 0 6px;"><strong>' . esc_html__( 'Top keywords for this URL:', 'soradigital-seo-optimizer' ) . '</strong></p>';
			sseo_gsc_render_rows_table( $queries['rows'], __( 'Keyword', 'soradigital-seo-optimizer' ) );
		}
		echo '<p style="color:#666;font-size:12px;margin:8px 0 2px;">' . wp_kses_post( sprintf( __( 'Data updated: %s · The site summary &amp; the Refresh button are in the <strong>Search Console</strong> submenu.', 'soradigital-seo-optimizer' ), esc_html( sseo_gsc_fmt_fetched( $stats['fetched_at'] ) ) ) ) . '</p>';
	}
	sseo_gsc_render_inspect_block( $post, $permalink );
	echo '</div>';
}
