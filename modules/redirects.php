<?php
/** Redirects module: redirect manager and 404 monitor. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sseo_redirects_table_names() {
	global $wpdb;
	return array(
		'redirects' => $wpdb->prefix . 'sseo_redirects',
		'log404'    => $wpdb->prefix . 'sseo_404_log',
	);
}

/** Maximum length for redirect source and 404 path key columns. */
define( 'SSEO_REDIRECT_KEY_MAX', 191 );

/** CREATE TABLE statements for the redirects and 404 log tables. */
function sseo_redirects_schema_sql() {
	global $wpdb;
	$tables          = sseo_redirects_table_names();
	$charset_collate = $wpdb->get_charset_collate();

	return array(
		'redirects' => "CREATE TABLE IF NOT EXISTS {$tables['redirects']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		source varchar(191) NOT NULL,
		target text NOT NULL,
		type smallint(4) NOT NULL DEFAULT 301,
		hits bigint(20) unsigned NOT NULL DEFAULT 0,
		active tinyint(1) NOT NULL DEFAULT 1,
		is_wildcard tinyint(1) NOT NULL DEFAULT 0,
		origin varchar(20) NOT NULL DEFAULT 'manual',
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY source (source)
	) $charset_collate;",
		'log404'    => "CREATE TABLE IF NOT EXISTS {$tables['log404']} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		path varchar(191) NOT NULL,
		referrer text,
		user_agent varchar(255) NOT NULL DEFAULT '',
		hits bigint(20) unsigned NOT NULL DEFAULT 1,
		first_seen datetime NOT NULL,
		last_seen datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY path (path)
	) $charset_collate;",
	);
}

function sseo_redirects_install() {
	global $wpdb;
	foreach ( sseo_redirects_schema_sql() as $sql ) {
		$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	}
}

/* Redirect matching. */

function sseo_normalize_path( $url_or_path ) {
	$path = (string) $url_or_path;
	if ( preg_match( '#^[a-z][a-z0-9+.-]*://#i', $path ) ) {
		$parsed = parse_url( $path );
		$path   = isset( $parsed['path'] ) ? $parsed['path'] : '/';
	} else {
		$qpos = strpos( $path, '?' );
		if ( false !== $qpos ) {
			$path = substr( $path, 0, $qpos );
		}
	}
	$path = '/' . ltrim( $path, '/' );
	if ( strlen( $path ) > 1 ) {
		$path = rtrim( $path, '/' );
	}
	return '' === $path ? '/' : $path;
}

function sseo_match_redirect( $request_path, $rows ) {
	$want = sseo_normalize_path( $request_path );
	foreach ( $rows as $row ) {
		if ( empty( $row['active'] ) ) {
			continue;
		}
		if ( sseo_normalize_path( $row['source'] ) === $want ) {
			return $row;
		}
	}
	return null;
}

/* Smart redirects: wildcards, validation, auto-slug, 404 suggestions. */

function sseo_redirect_is_wildcard( $source ) {
	$src = sseo_normalize_path( $source );
	return strlen( $src ) > 2 && '/*' === substr( $src, -2 );
}

function sseo_redirect_validate( $source, $target, $type = 301 ) {
	$src = sseo_normalize_path( $source );
	$tgt = (string) $target;
	if ( '/' === $src ) {
		return __( 'The source cannot be the root (/).', 'soradigital-seo-optimizer' );
	}
	if ( strlen( $src ) > SSEO_REDIRECT_KEY_MAX ) {
		return sprintf( __( 'The source is too long: %1$d characters, maximum %2$d characters (database column limit). Shorten the source path.', 'soradigital-seo-optimizer' ), strlen( $src ), SSEO_REDIRECT_KEY_MAX );
	}
	$star = strpos( $src, '*' );
	if ( false !== $star && ( ! sseo_redirect_is_wildcard( $src ) || $star !== strlen( $src ) - 1 ) ) {
		return __( 'A wildcard (*) is allowed only once, at the end of the source, in the form /* — e.g. /blog/*.', 'soradigital-seo-optimizer' );
	}
	if ( false !== strpos( $tgt, '*' ) ) {
		return __( 'The target cannot contain *. Use $1 to insert the remaining path from a wildcard source.', 'soradigital-seo-optimizer' );
	}
	if ( false !== strpos( $tgt, '$1' ) && ! sseo_redirect_is_wildcard( $src ) ) {
		return __( '$1 in the target can only be used when the source is a wildcard (ends with /*).', 'soradigital-seo-optimizer' );
	}
	if ( '' === $tgt && ! in_array( (int) $type, array( 410, 451 ), true ) ) {
		return sprintf( __( 'A target is required for a %d redirect.', 'soradigital-seo-optimizer' ), (int) $type );
	}
	return null;
}

function sseo_redirect_resolve_wildcard( $source, $target, $request_path ) {
	if ( ! sseo_redirect_is_wildcard( $source ) ) {
		return null;
	}
	$src    = sseo_normalize_path( $source );
	$prefix = substr( $src, 0, -1 );
	$base   = rtrim( $prefix, '/' );
	$path   = sseo_normalize_path( $request_path );
	if ( $path === $base ) {
		$rest = '';
	} elseif ( 0 === strpos( $path, $prefix ) ) {
		$rest = substr( $path, strlen( $prefix ) );
	} else {
		return null;
	}
	$tgt = (string) $target;
	if ( false !== strpos( $tgt, '$1' ) ) {
		$resolved = str_replace( '$1', $rest, $tgt );
	} elseif ( '' !== $rest && '' !== $tgt && '/' === substr( $tgt, -1 ) ) {
		$resolved = $tgt . $rest;
	} else {
		$resolved = $tgt;
	}
	if ( '' === $resolved ) {
		return null;
	}
	if ( false === strpos( $resolved, '://' ) && sseo_normalize_path( $resolved ) === $path ) {
		return null;
	}
	return $resolved;
}

function sseo_redirect_match( $request_path, $rows ) {
	$exact = sseo_match_redirect( $request_path, $rows );
	if ( null !== $exact ) {
		$exact['resolved_target'] = (string) $exact['target'];
		return $exact;
	}
	$path     = sseo_normalize_path( $request_path );
	$best     = null;
	$best_len = -1;
	foreach ( $rows as $row ) {
		if ( empty( $row['active'] ) ) {
			continue;
		}
		$src = isset( $row['source'] ) ? (string) $row['source'] : '';
		if ( ! sseo_redirect_is_wildcard( $src ) ) {
			continue;
		}
		$resolved = sseo_redirect_resolve_wildcard( $src, isset( $row['target'] ) ? $row['target'] : '', $path );
		if ( null === $resolved ) {
			continue;
		}
		$prefix_len = strlen( sseo_normalize_path( $src ) ) - 1;
		if ( $prefix_len > $best_len ) {
			$best                      = $row;
			$best['resolved_target']   = $resolved;
			$best_len                  = $prefix_len;
		}
	}
	return $best;
}

function sseo_slug_change_redirect( $old, $new, $existing = null ) {
	$old_path = sseo_normalize_path( isset( $old['path'] ) ? $old['path'] : '' );
	$new_path = sseo_normalize_path( isset( $new['path'] ) ? $new['path'] : '' );
	if ( $old_path === $new_path || '/' === $old_path ) {
		return null;
	}
	if ( 'publish' !== ( isset( $old['status'] ) ? $old['status'] : '' ) || 'publish' !== ( isset( $new['status'] ) ? $new['status'] : '' ) ) {
		return null;
	}
	if ( null !== $existing ) {
		$origin = isset( $existing['origin'] ) ? (string) $existing['origin'] : 'manual';
		if ( 'auto' !== $origin ) {
			return null;
		}
		if ( sseo_normalize_path( isset( $existing['target'] ) ? $existing['target'] : '' ) === $new_path ) {
			return null;
		}
		return array(
			'source'    => $old_path,
			'target'    => $new_path,
			'type'      => 301,
			'origin'    => 'auto',
			'update_id' => isset( $existing['id'] ) ? (int) $existing['id'] : 0,
		);
	}
	return array(
		'source' => $old_path,
		'target' => $new_path,
		'type'   => 301,
		'origin' => 'auto',
	);
}

function sseo_flatten_redirect_targets( $rows, $old_path, $new_path ) {
	$old     = sseo_normalize_path( $old_path );
	$new     = sseo_normalize_path( $new_path );
	$updates = array();
	if ( $old === $new ) {
		return $updates;
	}
	foreach ( $rows as $row ) {
		if ( ! isset( $row['id'] ) ) {
			continue;
		}
		$src = isset( $row['source'] ) ? (string) $row['source'] : '';
		if ( sseo_redirect_is_wildcard( $src ) ) {
			continue;
		}
		if ( sseo_normalize_path( $src ) === $old ) {
			continue;
		}
		$tgt = isset( $row['target'] ) ? (string) $row['target'] : '';
		if ( false !== strpos( $tgt, '://' ) || false !== strpos( $tgt, '$1' ) ) {
			continue;
		}
		if ( sseo_normalize_path( $tgt ) === $old ) {
			$updates[] = array(
				'id'     => (int) $row['id'],
				'target' => $new,
			);
		}
	}
	return $updates;
}

function sseo_slug_similarity( $a, $b ) {
	$a = (string) $a;
	$b = (string) $b;
	if ( '' === $a || '' === $b ) {
		return 0.0;
	}
	if ( $a === $b ) {
		return 1.0;
	}
	similar_text( $a, $b, $pct );
	$score = $pct / 100;
	$lev   = levenshtein( $a, $b );
	if ( $lev >= 0 ) {
		$lev_score = 1 - ( $lev / max( strlen( $a ), strlen( $b ) ) );
		$score     = max( $score, $lev_score );
	}
	if ( false !== strpos( $a, $b ) || false !== strpos( $b, $a ) ) {
		$score = min( 1.0, $score + 0.15 );
	}
	return $score;
}

function sseo_404_suggest( $path, $candidates ) {
	$segments = explode( '/', trim( sseo_normalize_path( $path ), '/' ) );
	$slug     = (string) end( $segments );
	if ( '' === $slug ) {
		return null;
	}
	$best       = null;
	$best_score = 0.0;
	foreach ( (array) $candidates as $cand ) {
		$cpath = isset( $cand['path'] ) ? sseo_normalize_path( $cand['path'] ) : '';
		$csegs = explode( '/', trim( $cpath, '/' ) );
		$cslug = (string) end( $csegs );
		if ( '' === $cslug ) {
			continue;
		}
		$score = sseo_slug_similarity( $slug, $cslug );
		if ( $score > $best_score ) {
			$best_score = $score;
			$best       = $cand;
		}
	}
	if ( null === $best || $best_score < 0.6 ) {
		return null;
	}
	$best['score'] = round( $best_score, 3 );
	return $best;
}

/* Request handling (frontend). */

add_action( 'template_redirect', 'sseo_redirects_handle', 1 );
function sseo_redirects_handle() {
	if ( is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
		return;
	}
	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	global $wpdb;
	$tables = sseo_redirects_table_names();
	$path   = sseo_normalize_path( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$row    = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( "SELECT * FROM {$tables['redirects']} WHERE source = %s AND active = 1", $path ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		ARRAY_A
	);
	if ( $row ) {
		sseo_redirects_perform( $row, (string) $row['target'] );
	}
	$wild_rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( "SELECT * FROM {$tables['redirects']} WHERE active = 1 AND source LIKE %s", '%/*' ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		ARRAY_A
	);
	if ( $wild_rows ) {
		$match = sseo_redirect_match( $path, $wild_rows );
		if ( $match ) {
			sseo_redirects_perform( $match, (string) $match['resolved_target'] );
		}
	}
}

/** Returns the redirect target for a disabled archive request, or an empty string. */
function sseo_archive_disable_redirect( $ctx, $settings ) {
	$ctx      = is_array( $ctx ) ? $ctx : array();
	$settings = is_array( $settings ) ? $settings : array();
	$home     = isset( $ctx['home_url'] ) ? (string) $ctx['home_url'] : '';
	if ( '' === $home ) {
		return '';
	}
	if ( ! empty( $ctx['is_date'] ) && ! empty( $settings['disable_date_archives'] ) ) {
		return $home;
	}
	if ( ! empty( $ctx['is_author'] ) && ! empty( $settings['disable_author_archives'] ) ) {
		return $home;
	}
	return '';
}

add_action( 'template_redirect', 'sseo_archive_disable_handle', 2 );
function sseo_archive_disable_handle() {
	if ( is_admin() || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
		return;
	}
	if ( ! is_date() && ! is_author() ) {
		return;
	}
	$target = sseo_archive_disable_redirect(
		array(
			'is_date'   => is_date(),
			'is_author' => is_author(),
			'home_url'  => home_url( '/' ),
		),
		sseo_settings()
	);
	if ( '' !== $target ) {
		wp_redirect( $target, 301 ); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}
}

function sseo_redirects_perform( $row, $target ) {
	global $wpdb;
	$tables = sseo_redirects_table_names();
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( "UPDATE {$tables['redirects']} SET hits = hits + 1 WHERE id = %d", (int) $row['id'] ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	);
	$type = (int) $row['type'];
	if ( 410 === $type || 451 === $type ) {
		status_header( $type );
		nocache_headers();
		echo '<!DOCTYPE html><html><head><title>' . esc_html( (string) $type ) . '</title></head><body><h1>' . esc_html( (string) $type ) . '</h1><p>' . esc_html__( 'This page is no longer available.', 'soradigital-seo-optimizer' ) . '</p></body></html>';
		exit;
	}
	if ( ! preg_match( '#^https?://#i', $target ) ) {
		$target = home_url( $target );
	}
	wp_redirect( $target, $type ); // phpcs:ignore WordPress.Security.SafeRedirect
	exit;
}

function sseo_redirects_post_path( $post ) {
	$url = get_permalink( $post );
	if ( ! $url ) {
		return sseo_normalize_path( '/' . $post->post_name );
	}
	$path = parse_url( $url, PHP_URL_PATH );
	return sseo_normalize_path( $path ? $path : '/' );
}

add_action( 'post_updated', 'sseo_redirects_auto_slug', 10, 3 );
function sseo_redirects_auto_slug( $post_id, $post_after, $post_before ) {
	if ( ! function_exists( 'sseo_settings' ) ) {
		return;
	}
	$settings = sseo_settings();
	if ( empty( $settings['redirect_auto_slug'] ) ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! $post_after || ! $post_before || $post_after->post_name === $post_before->post_name ) {
		return;
	}
	$type_obj = get_post_type_object( $post_after->post_type );
	if ( ! $type_obj || empty( $type_obj->public ) ) {
		return;
	}
	$old = array(
		'path'   => sseo_redirects_post_path( $post_before ),
		'status' => $post_before->post_status,
	);
	$new = array(
		'path'   => sseo_redirects_post_path( $post_after ),
		'status' => $post_after->post_status,
	);
	global $wpdb;
	$tables   = sseo_redirects_table_names();
	$existing = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( "SELECT * FROM {$tables['redirects']} WHERE source = %s", $old['path'] ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		ARRAY_A
	);
	$rule = sseo_slug_change_redirect( $old, $new, $existing ? $existing : null );
	if ( ! $rule ) {
		return;
	}
	$now = current_time( 'mysql' );
	if ( ! empty( $rule['update_id'] ) ) {
		$wpdb->update( $tables['redirects'], array( 'target' => $rule['target'], 'type' => 301, 'active' => 1, 'updated_at' => $now ), array( 'id' => (int) $rule['update_id'] ), array( '%s', '%d', '%d', '%s' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	} else {
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$tables['redirects'],
			array(
				'source'      => $rule['source'],
				'target'      => $rule['target'],
				'type'        => 301,
				'hits'        => 0,
				'active'      => 1,
				'is_wildcard' => 0,
				'origin'      => 'auto',
				'created_at'  => $now,
				'updated_at'  => $now,
			),
			array( '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s' )
		);
	}
	$rows = $wpdb->get_results( "SELECT id, source, target FROM {$tables['redirects']} WHERE is_wildcard = 0 LIMIT 1000", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( $rows ) {
		foreach ( sseo_flatten_redirect_targets( $rows, $old['path'], $new['path'] ) as $upd ) {
			$wpdb->update( $tables['redirects'], array( 'target' => $upd['target'], 'updated_at' => $now ), array( 'id' => $upd['id'] ), array( '%s', '%s' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}
}

function sseo_redirect_truncate_path( $path ) {
	$path = (string) $path;
	if ( strlen( $path ) > SSEO_REDIRECT_KEY_MAX ) {
		return substr( $path, 0, SSEO_REDIRECT_KEY_MAX );
	}
	return $path;
}

function sseo_404_should_skip( $path, $user_agent ) {
	$ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	$skip_ext = array( 'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'avif', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'map', 'mp4', 'mp3', 'zip', 'gz' );
	if ( in_array( $ext, $skip_ext, true ) ) {
		return true;
	}
	foreach ( array( '/wp-admin', '/wp-login.php', '/.well-known/', '/wp-includes/', '/wp-content/' ) as $prefix ) {
		if ( 0 === strpos( $path, $prefix ) ) {
			return true;
		}
	}
	$ua = strtolower( (string) $user_agent );
	if ( '' === $ua ) {
		return true;
	}
	foreach ( array( 'curl', 'wget', 'python-requests', 'python-urllib', 'scrapy', 'go-http-client', 'okhttp', 'java/', 'libwww-perl', 'httpclient', 'headlesschrome' ) as $bot ) {
		if ( false !== strpos( $ua, $bot ) ) {
			return true;
		}
	}
	return false;
}

/** Check a normalized path against the user exclusion patterns (one per line). */
function sseo_404_excluded_by_patterns( $path, $patterns_text ) {
	$path = (string) $path;
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $patterns_text ) as $line ) {
		$pattern = trim( $line );
		if ( '' === $pattern ) {
			continue;
		}
		if ( '*' === substr( $pattern, -1 ) ) {
			$prefix = substr( $pattern, 0, -1 );
			if ( '' !== $prefix && 0 === strpos( $path, $prefix ) ) {
				return true;
			}
			continue;
		}
		if ( '/' === $pattern[0] ) {
			if ( sseo_normalize_path( $pattern ) === $path ) {
				return true;
			}
			continue;
		}
		if ( false !== stripos( $path, $pattern ) ) {
			return true;
		}
	}
	return false;
}

/** Rows to remove so the log holds at most $limit rows (0 = unlimited). */
function sseo_404_prune_excess( $count, $limit ) {
	$limit = (int) $limit;
	if ( $limit <= 0 ) {
		return 0;
	}
	$excess = (int) $count - $limit;
	return $excess > 0 ? $excess : 0;
}

/** Trim the 404 log to the limit, keeping the most-hit and most-recent rows. */
function sseo_404_prune( $limit ) {
	$limit = (int) $limit;
	if ( $limit <= 0 ) {
		return 0;
	}
	if ( get_transient( 'sseo_log404_prune_gate' ) ) {
		return 0;
	}
	set_transient( 'sseo_log404_prune_gate', 1, HOUR_IN_SECONDS );
	global $wpdb;
	$tables = sseo_redirects_table_names();
	$count  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['log404']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$excess = sseo_404_prune_excess( $count, $limit );
	if ( $excess <= 0 ) {
		return 0;
	}
	$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$tables['log404']} WHERE id IN (SELECT id FROM (SELECT id FROM {$tables['log404']} ORDER BY hits ASC, last_seen ASC LIMIT %d) AS sseo_prune_ids)", $excess ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return false === $deleted ? 0 : (int) $deleted;
}

add_action( 'template_redirect', 'sseo_404_log_handle', 99 );
function sseo_404_log_handle() {
	if ( ! is_404() ) {
		return;
	}
	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$path = sseo_redirect_truncate_path( sseo_normalize_path( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	if ( sseo_404_should_skip( $path, $ua ) ) {
		return;
	}
	$settings = function_exists( 'sseo_settings' ) ? sseo_settings() : array();
	if ( ! empty( $settings['log404_exclude'] ) && sseo_404_excluded_by_patterns( $path, (string) $settings['log404_exclude'] ) ) {
		return;
	}
	$ref = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	global $wpdb;
	$tables = sseo_redirects_table_names();
	$now    = current_time( 'mysql' );
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"INSERT INTO {$tables['log404']} (path, referrer, user_agent, hits, first_seen, last_seen)
			 VALUES (%s, %s, %s, 1, %s, %s)
			 ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen), referrer = VALUES(referrer), user_agent = VALUES(user_agent)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$path,
			$ref,
			substr( $ua, 0, 250 ),
			$now,
			$now
		)
	);
	sseo_404_prune( isset( $settings['log404_limit'] ) ? (int) $settings['log404_limit'] : 100 );
}

/* Admin. */

add_action( 'admin_menu', 'sseo_redirects_menu', 20 );
function sseo_redirects_menu() {
	add_submenu_page(
		'soradigital-seo-optimizer',
		'Redirect & 404 — SoraDigital SEO Optimizer',
		'Redirect & 404',
		sseo_admin_capability(),
		'soradigital-seo-optimizer-redirects',
		'sseo_render_redirects_page'
	);
}

function sseo_redirects_handle_post() {
	if ( ! isset( $_POST['sseo_redir_action'] ) || ! current_user_can( sseo_admin_capability() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	check_admin_referer( 'sseo_redirects' );
	global $wpdb;
	$tables = sseo_redirects_table_names();
	$action = sanitize_text_field( wp_unslash( $_POST['sseo_redir_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$types  = array( 301, 302, 307, 410, 451 );

	if ( 'save' === $action ) {
		$id     = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$source = sseo_normalize_path( isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$target = isset( $_POST['target'] ) ? sanitize_text_field( wp_unslash( $_POST['target'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$type   = isset( $_POST['type'] ) ? (int) $_POST['type'] : 301; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( ! in_array( $type, $types, true ) ) {
			$type = 301;
		}
		$validation = sseo_redirect_validate( $source, $target, $type );
		if ( null !== $validation ) {
			return array( 'error', $validation );
		}
		$data = array(
			'source'      => $source,
			'target'      => $target,
			'type'        => $type,
			'active'      => isset( $_POST['active'] ) ? 1 : 0, // phpcs:ignore WordPress.Security.NonceVerification
			'is_wildcard' => sseo_redirect_is_wildcard( $source ) ? 1 : 0,
			'updated_at'  => current_time( 'mysql' ),
		);
		if ( $id > 0 ) {
			$wpdb->update( $tables['redirects'], $data, array( 'id' => $id ), array( '%s', '%s', '%d', '%d', '%d', '%s' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return array( 'success', sprintf( __( 'Redirect updated: %s', 'soradigital-seo-optimizer' ), $source ) );
		}
		$data['origin']     = 'manual';
		$data['created_at'] = current_time( 'mysql' );
		$ok = $wpdb->insert( $tables['redirects'], $data, array( '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( false === $ok ) {
			return array( 'error', __( 'Failed to save — the source probably already exists.', 'soradigital-seo-optimizer' ) );
		}
		return array( 'success', sprintf( __( 'Redirect added: %s', 'soradigital-seo-optimizer' ), $source ) );
	}

	if ( 'delete' === $action || 'toggle' === $action ) {
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( 'delete' === $action ) {
			$wpdb->delete( $tables['redirects'], array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return array( 'success', __( 'Redirect deleted.', 'soradigital-seo-optimizer' ) );
		}
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT active FROM {$tables['redirects']} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $row ) {
			$wpdb->update( $tables['redirects'], array( 'active' => $row['active'] ? 0 : 1 ), array( 'id' => $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		return array( 'success', __( 'Redirect status updated.', 'soradigital-seo-optimizer' ) );
	}

	if ( 'from_404' === $action ) {
		$log_id = isset( $_POST['log_id'] ) ? (int) $_POST['log_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$target = isset( $_POST['target'] ) ? sanitize_text_field( wp_unslash( $_POST['target'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$type   = isset( $_POST['type'] ) ? (int) $_POST['type'] : 301; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( ! in_array( $type, $types, true ) ) {
			$type = 301;
		}
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tables['log404']} WHERE id = %d", $log_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $row ) {
			return array( 'error', __( 'The 404 row was not found.', 'soradigital-seo-optimizer' ) );
		}
		if ( '' === $target && ! in_array( $type, array( 410, 451 ), true ) ) {
			return array( 'error', __( 'A target is required.', 'soradigital-seo-optimizer' ) );
		}
		$now = current_time( 'mysql' );
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"INSERT INTO {$tables['redirects']} (source, target, type, hits, active, created_at, updated_at)
				 VALUES (%s, %s, %d, 0, 1, %s, %s)
				 ON DUPLICATE KEY UPDATE target = VALUES(target), type = VALUES(type), active = 1, updated_at = VALUES(updated_at)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$row['path'],
				$target,
				$type,
				$now,
				$now
			)
		);
		$wpdb->delete( $tables['log404'], array( 'id' => $log_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array( 'success', sprintf( __( 'Redirect created from a 404: %s', 'soradigital-seo-optimizer' ), $row['path'] ) );
	}

	if ( 'delete_404' === $action ) {
		$log_id = isset( $_POST['log_id'] ) ? (int) $_POST['log_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$wpdb->delete( $tables['log404'], array( 'id' => $log_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array( 'success', __( '404 row deleted.', 'soradigital-seo-optimizer' ) );
	}

	if ( 'clear_404' === $action ) {
		$wpdb->query( "TRUNCATE TABLE {$tables['log404']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array( 'success', __( 'The 404 log was cleared.', 'soradigital-seo-optimizer' ) );
	}
	return null;
}

function sseo_render_redirects_page() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$notice = sseo_redirects_handle_post();
	$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'redirects'; // phpcs:ignore WordPress.Security.NonceVerification
	global $wpdb;
	$tables = sseo_redirects_table_names();

	echo '<div class="wrap"><h1>' . esc_html__( 'Redirects & 404 Monitor', 'soradigital-seo-optimizer' ) . '</h1>';
	if ( $notice ) {
		$cls = 'success' === $notice[0] ? 'notice-success' : 'notice-error';
		echo '<div class="notice ' . esc_attr( $cls ) . ' is-dismissible"><p>' . esc_html( $notice[1] ) . '</p></div>';
	}
	echo '<nav class="nav-tab-wrapper">';
	foreach ( array( 'redirects' => 'Redirect', 'log404' => 'Log 404' ) as $slug => $label ) {
		echo '<a class="nav-tab' . ( $tab === $slug ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer-redirects&tab=' . $slug ) ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</nav><div style="margin-top:16px;">';

	if ( 'redirects' === $tab ) {
		$edit = null;
		if ( isset( $_GET['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$edit = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tables['redirects']} WHERE id = %d", (int) $_GET['edit'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		}
		echo '<h2>' . ( $edit ? esc_html__( 'Edit Redirect', 'soradigital-seo-optimizer' ) : esc_html__( 'Add Redirect', 'soradigital-seo-optimizer' ) ) . '</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'sseo_redirects' );
		echo '<input type="hidden" name="sseo_redir_action" value="save">';
		echo '<input type="hidden" name="id" value="' . esc_attr( $edit ? (string) (int) $edit['id'] : '0' ) . '">';
		echo '<table class="form-table"><tbody>';
		echo '<tr><th><label for="sr_source">' . esc_html__( 'From (path)', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sr_source" type="text" name="source" class="regular-text" value="' . esc_attr( $edit ? $edit['source'] : '' ) . '" placeholder="/old-article/"> <span style="color:#666;">' . wp_kses_post( __( 'Exact match; the trailing slash is normalized. Wildcard: end with <code>/*</code> (e.g. <code>/blog/*</code>) to match every path under that prefix; an exact match always wins, and the longest prefix wins among wildcards.', 'soradigital-seo-optimizer' ) ) . '</span></td></tr>';
		echo '<tr><th><label for="sr_target">' . esc_html__( 'To (URL/path)', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sr_target" type="text" name="target" class="large-text" value="' . esc_attr( $edit ? $edit['target'] : '' ) . '" placeholder="' . esc_attr__( '/new-article/ or https://...', 'soradigital-seo-optimizer' ) . '"> <span style="color:#666;">' . wp_kses_post( __( 'For a wildcard source, use <code>$1</code> as the captured remaining path (e.g. <code>/article/$1</code>); if the target ends with <code>/</code> without <code>$1</code>, the remainder is appended as-is.', 'soradigital-seo-optimizer' ) ) . '</span></td></tr>';
		echo '<tr><th><label for="sr_type">' . esc_html__( 'Type', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sr_type" name="type">';
		foreach ( array( 301 => __( '301 Permanent', 'soradigital-seo-optimizer' ), 302 => __( '302 Temporary', 'soradigital-seo-optimizer' ), 307 => __( '307 Temporary (strict)', 'soradigital-seo-optimizer' ), 410 => __( '410 Gone (deleted)', 'soradigital-seo-optimizer' ), 451 => __( '451 Unavailable (legal)', 'soradigital-seo-optimizer' ) ) as $code => $label ) {
			echo '<option value="' . esc_attr( (string) $code ) . '"' . selected( $edit ? (int) $edit['type'] : 301, $code, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th>' . esc_html__( 'Active', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="active" value="1"' . checked( true, $edit ? (bool) $edit['active'] : true, false ) . '> ' . esc_html__( 'Active', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
		echo '</tbody></table><p><button class="button button-primary" type="submit">' . esc_html__( 'Save Redirect', 'soradigital-seo-optimizer' ) . '</button>';
		if ( $edit ) {
			echo ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer-redirects&tab=redirects' ) ) . '">' . esc_html__( 'Cancel', 'soradigital-seo-optimizer' ) . '</a>';
		}
		echo '</p></form>';

		$rows = $wpdb->get_results( "SELECT * FROM {$tables['redirects']} ORDER BY id DESC LIMIT 300", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		echo '<h2 style="margin-top:26px;">' . esc_html( sprintf( __( 'Registered Redirects (%d)', 'soradigital-seo-optimizer' ), count( $rows ) ) ) . '</h2>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No redirects yet.', 'soradigital-seo-optimizer' ) . '</p>';
		} else {
			echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>' . esc_html__( 'From', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'To', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Type', 'soradigital-seo-optimizer' ) . '</th><th>Hits</th><th>' . esc_html__( 'Active', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Actions', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				echo '<tr><td>' . esc_html( $r['source'] ) . ( isset( $r['origin'] ) && 'auto' === $r['origin'] ? ' <span style="color:#666;">' . esc_html__( '(automatic)', 'soradigital-seo-optimizer' ) . '</span>' : '' ) . '</td><td>' . esc_html( $r['target'] ) . '</td><td>' . esc_html( (string) (int) $r['type'] ) . '</td><td>' . esc_html( (string) (int) $r['hits'] ) . '</td><td>' . ( $r['active'] ? esc_html__( 'Yes', 'soradigital-seo-optimizer' ) : esc_html__( 'No', 'soradigital-seo-optimizer' ) ) . '</td><td style="white-space:nowrap;">';
				echo '<a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer-redirects&tab=redirects&edit=' . (int) $r['id'] ) ) . '">' . esc_html__( 'Edit', 'soradigital-seo-optimizer' ) . '</a> ';
				foreach ( array( 'toggle' => __( 'Activate/Deactivate', 'soradigital-seo-optimizer' ), 'delete' => __( 'Delete', 'soradigital-seo-optimizer' ) ) as $act => $label ) {
					echo '<form method="post" style="display:inline;">';
					wp_nonce_field( 'sseo_redirects' );
					echo '<input type="hidden" name="sseo_redir_action" value="' . esc_attr( $act ) . '"><input type="hidden" name="id" value="' . esc_attr( (string) (int) $r['id'] ) . '"><button class="button button-small" type="submit"' . ( 'delete' === $act ? ' onclick="return confirm(\'' . esc_js( __( 'Delete this redirect?', 'soradigital-seo-optimizer' ) ) . '\');"' : '' ) . '>' . esc_html( $label ) . '</button></form> ';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
	} else {
		echo '<h2>Log 404</h2>';
		echo '<form method="post" style="margin-bottom:12px;">';
		wp_nonce_field( 'sseo_redirects' );
		echo '<input type="hidden" name="sseo_redir_action" value="clear_404"><button class="button" type="submit" onclick="return confirm(\'' . esc_js( __( 'Clear the 404 log?', 'soradigital-seo-optimizer' ) ) . '\');">' . esc_html__( 'Clear Log', 'soradigital-seo-optimizer' ) . '</button></form>';
		$per_page    = 25;
		$total_404   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['log404']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_pages = max( 1, (int) ceil( $total_404 / $per_page ) );
		$log404_settings  = function_exists( 'sseo_settings' ) ? sseo_settings() : array();
		$log404_limit_ui  = isset( $log404_settings['log404_limit'] ) ? (int) $log404_settings['log404_limit'] : 100;
		echo '<p style="color:#666;">' . esc_html( sprintf( __( 'Rows in log: %1$d · Limit: %2$s', 'soradigital-seo-optimizer' ), $total_404, 0 === $log404_limit_ui ? __( 'unlimited', 'soradigital-seo-optimizer' ) : (string) $log404_limit_ui ) ) . '</p>';
		$paged       = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$paged       = min( max( 1, $paged ), $total_pages );
		$rows        = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$tables['log404']} ORDER BY hits DESC, last_seen DESC LIMIT %d OFFSET %d", $per_page, ( $paged - 1 ) * $per_page ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$pagination  = '';
		if ( $total_pages > 1 ) {
			$pagination = paginate_links( array(
				'base'      => admin_url( 'admin.php?page=soradigital-seo-optimizer-redirects&tab=log404&paged=%#%' ),
				'format'    => '',
				'current'   => $paged,
				'total'     => $total_pages,
				'prev_text' => __( '« Previous', 'soradigital-seo-optimizer' ),
				'next_text' => __( 'Next »', 'soradigital-seo-optimizer' ),
				'type'      => 'plain',
			) );
		}
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No 404s recorded yet.', 'soradigital-seo-optimizer' ) . '</p>';
		} else {
			$candidates = array();
			$cand_posts = get_posts( array(
				'post_type'   => get_post_types( array( 'public' => true ), 'names' ),
				'post_status' => 'publish',
				'numberposts' => 500,
				'orderby'     => 'date',
				'order'       => 'DESC',
			) );
			foreach ( (array) $cand_posts as $cp ) {
				$cp_url = get_permalink( $cp );
				if ( ! $cp_url ) {
					continue;
				}
				$cp_path      = parse_url( $cp_url, PHP_URL_PATH );
				$candidates[] = array(
					'path'  => sseo_normalize_path( $cp_path ? $cp_path : '/' ),
					'title' => get_the_title( $cp ),
				);
			}
			if ( $pagination ) {
				echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $pagination ) . '</div></div>';
			}
			echo '<div class="sseo-table-wrap"><table class="widefat striped"><thead><tr><th>Path</th><th>Hits</th><th>' . esc_html__( 'Last seen', 'soradigital-seo-optimizer' ) . '</th><th>Referrer</th><th>' . esc_html__( 'Suggestion', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Create Redirect', 'soradigital-seo-optimizer' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				$suggestion = sseo_404_suggest( $r['path'], $candidates );
				echo '<tr><td>' . esc_html( $r['path'] ) . '</td><td>' . esc_html( (string) (int) $r['hits'] ) . '</td><td style="white-space:nowrap;">' . esc_html( $r['last_seen'] ) . '</td><td>' . esc_html( (string) $r['referrer'] ) . '</td>';
				echo '<td>' . ( $suggestion ? esc_html( $suggestion['path'] ) . ' <span style="color:#666;">(' . esc_html( (string) (int) round( $suggestion['score'] * 100 ) ) . '%)</span>' : '<span style="color:#999;">—</span>' ) . '</td><td>';
				echo '<form method="post" style="display:flex;gap:4px;">';
				wp_nonce_field( 'sseo_redirects' );
				echo '<input type="hidden" name="sseo_redir_action" value="from_404"><input type="hidden" name="log_id" value="' . esc_attr( (string) (int) $r['id'] ) . '">';
				echo '<input type="text" name="target" value="' . esc_attr( $suggestion ? $suggestion['path'] : '' ) . '" placeholder="' . esc_attr__( '/destination/', 'soradigital-seo-optimizer' ) . '" style="min-width:160px;">';
				echo '<select name="type"><option value="301">301</option><option value="302">302</option><option value="410">410</option></select>';
				echo '<button class="button button-small" type="submit">' . esc_html__( 'Create', 'soradigital-seo-optimizer' ) . '</button></form>';
				echo '</td><td><form method="post">';
				wp_nonce_field( 'sseo_redirects' );
				echo '<input type="hidden" name="sseo_redir_action" value="delete_404"><input type="hidden" name="log_id" value="' . esc_attr( (string) (int) $r['id'] ) . '"><button class="button button-small" type="submit">' . esc_html__( 'Delete', 'soradigital-seo-optimizer' ) . '</button></form></td></tr>';
			}
			echo '</tbody></table></div>';
			if ( $pagination ) {
				echo '<div class="tablenav"><div class="tablenav-pages sseo-pagination">' . wp_kses_post( $pagination ) . '</div></div>';
			}
		}
	}
	echo '</div></div>';
}
