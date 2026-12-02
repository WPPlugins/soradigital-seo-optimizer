<?php
/** Settings transfer module: export and import the global configuration as JSON. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

function sseo_settings_known_keys() {
	return array_keys( sseo_default_settings() );
}

function sseo_settings_export_build( $raw_settings, $version, $exported_at ) {
	$settings = array();
	if ( is_array( $raw_settings ) ) {
		foreach ( sseo_settings_known_keys() as $key ) {
			if ( array_key_exists( $key, $raw_settings ) ) {
				$settings[ $key ] = $raw_settings[ $key ];
			}
		}
	}
	return array(
		'plugin'      => 'soradigital-seo-optimizer',
		'version'     => (string) $version,
		'exported_at' => (string) $exported_at,
		'settings'    => $settings,
	);
}

function sseo_settings_sanitize_value( $key, $value ) {
	$invalid = array( 'valid' => false, 'value' => null );
	if ( 'templates' === $key ) {
		if ( ! is_array( $value ) ) {
			return $invalid;
		}
		$templates = array();
		foreach ( $value as $pt => $pair ) {
			if ( ! is_array( $pair ) ) {
				continue;
			}
			$templates[ sanitize_key( $pt ) ] = array(
				'title' => isset( $pair['title'] ) && is_scalar( $pair['title'] ) ? sanitize_text_field( (string) $pair['title'] ) : '',
				'desc'  => isset( $pair['desc'] ) && is_scalar( $pair['desc'] ) ? sanitize_text_field( (string) $pair['desc'] ) : '',
			);
		}
		return array( 'valid' => true, 'value' => $templates );
	}
	if ( 'schema_templates' === $key ) {
		if ( ! is_array( $value ) ) {
			return $invalid;
		}
		$clean = function_exists( 'sseo_schema_sanitize_templates' ) ? sseo_schema_sanitize_templates( $value ) : array();
		return array( 'valid' => true, 'value' => $clean );
	}
	if ( 'tax_robots' === $key ) {
		if ( ! is_array( $value ) ) {
			return $invalid;
		}
		$map = array();
		foreach ( $value as $slug => $flags ) {
			if ( ! is_scalar( $flags ) ) {
				continue;
			}
			$clean = function_exists( 'sseo_parse_robots' ) ? sseo_parse_robots( (string) $flags ) : array();
			if ( $clean ) {
				$map[ sanitize_key( $slug ) ] = implode( ',', $clean );
			}
		}
		return array( 'valid' => true, 'value' => $map );
	}
	if ( 'tax_title' === $key || 'tax_description' === $key ) {
		if ( ! is_array( $value ) ) {
			return $invalid;
		}
		$map = array();
		foreach ( $value as $slug => $template ) {
			if ( ! is_scalar( $template ) || '' === trim( (string) $template ) ) {
				continue;
			}
			$map[ sanitize_key( $slug ) ] = 'tax_title' === $key ? sanitize_text_field( (string) $template ) : sanitize_textarea_field( (string) $template );
		}
		return array( 'valid' => true, 'value' => $map );
	}
	if ( 'tax_schema_off' === $key || 'sitemap_tax_off' === $key ) {
		if ( ! is_array( $value ) ) {
			return $invalid;
		}
		$list = array();
		foreach ( $value as $slug ) {
			if ( is_scalar( $slug ) && '' !== sanitize_key( (string) $slug ) ) {
				$list[] = sanitize_key( (string) $slug );
			}
		}
		return array( 'valid' => true, 'value' => array_values( array_unique( $list ) ) );
	}
	if ( 'llms_post_types' === $key || 'llms_taxonomies' === $key ) {
		if ( ! is_array( $value ) ) {
			return $invalid;
		}
		$list = array();
		foreach ( $value as $slug ) {
			if ( is_scalar( $slug ) && '' !== sanitize_key( (string) $slug ) ) {
				$list[] = sanitize_key( (string) $slug );
			}
		}
		return array( 'valid' => true, 'value' => array_values( array_unique( $list ) ) );
	}
	if ( 'indexnow_key' === $key ) {
		$v = is_scalar( $value ) ? (string) $value : '';
		$ok = function_exists( 'sseo_indexnow_key_valid' ) ? sseo_indexnow_key_valid( $v ) : 1 === preg_match( '/^[a-f0-9]{32}$/', $v );
		return array( 'valid' => true, 'value' => $ok ? $v : '' );
	}
	if ( is_array( $value ) || is_object( $value ) ) {
		return $invalid;
	}
	switch ( $key ) {
		case 'sitemap_disable_core':
		case 'sitemap_images':
		case 'hreflang_enabled':
		case 'redirect_auto_slug':
		case 'auto_alt_on_upload':
		case 'toc_enabled':
		case 'toc_numbering':
		case 'toc_collapse':
		case 'llms_enabled':
		case 'llms_include_excerpt':
		case 'indexnow_enabled':
		case 'disable_date_archives':
		case 'disable_author_archives':
		case 'noindex_subpages':
		case 'noindex_search':
		case 'noindex_password':
		case 'noindex_paginated_single':
			return array( 'valid' => true, 'value' => ! empty( $value ) ? 1 : 0 );
		case 'org_logo':
		case 'default_og_image':
		case 'local_map_url':
			return array( 'valid' => true, 'value' => esc_url_raw( (string) $value ) );
		case 'local_business_type':
			$types = function_exists( 'sseo_local_business_types' ) ? sseo_local_business_types() : array();
			return array( 'valid' => true, 'value' => isset( $types[ (string) $value ] ) ? (string) $value : 'LocalBusiness' );
		case 'local_email':
			return array( 'valid' => true, 'value' => function_exists( 'sseo_local_sanitize_email' ) ? sseo_local_sanitize_email( (string) $value ) : sanitize_email( (string) $value ) );
		case 'local_hours':
			$v = sanitize_textarea_field( (string) $value );
			return array( 'valid' => true, 'value' => function_exists( 'sseo_lines' ) ? implode( "\n", sseo_lines( $v ) ) : $v );
		case 'local_lat':
			return array( 'valid' => true, 'value' => function_exists( 'sseo_local_sanitize_geo' ) ? sseo_local_sanitize_geo( $value, -90, 90 ) : '' );
		case 'local_lng':
			return array( 'valid' => true, 'value' => function_exists( 'sseo_local_sanitize_geo' ) ? sseo_local_sanitize_geo( $value, -180, 180 ) : '' );
		case 'home_description':
		case 'archive_description':
		case 'author_description':
		case 'org_sameas':
		case 'verify_custom':
		case 'log404_exclude':
			return array( 'valid' => true, 'value' => sanitize_textarea_field( (string) $value ) );
		case 'author_robots':
			$flags = function_exists( 'sseo_parse_robots' ) ? sseo_parse_robots( (string) $value ) : array();
			return array( 'valid' => true, 'value' => implode( ',', $flags ) );
		case 'robots_max_snippet':
		case 'robots_max_video_preview':
			return array( 'valid' => true, 'value' => is_numeric( $value ) ? max( -1, (int) $value ) : -1 );
		case 'robots_max_image_preview':
			$v = sanitize_key( (string) $value );
			return array( 'valid' => true, 'value' => in_array( $v, array( 'none', 'standard', 'large' ), true ) ? $v : '' );
		case 'robots_txt_custom':
			return array( 'valid' => true, 'value' => function_exists( 'sseo_robots_txt_sanitize' ) ? sseo_robots_txt_sanitize( (string) $value ) : sanitize_textarea_field( (string) $value ) );
		case 'min_role':
			if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
				return $invalid;
			}
			$v = sanitize_key( (string) $value );
			return array( 'valid' => true, 'value' => in_array( $v, array( 'administrator', 'editor', 'author' ), true ) ? $v : 'administrator' );
		case 'log404_limit':
			return array( 'valid' => true, 'value' => max( 0, min( 100000, (int) $value ) ) );
		case 'verify_google':
		case 'verify_bing':
		case 'verify_baidu':
		case 'verify_yandex':
		case 'verify_pinterest':
		case 'verify_norton':
			$code = function_exists( 'sseo_verify_extract_code' ) ? sseo_verify_extract_code( (string) $value ) : (string) $value;
			return array( 'valid' => true, 'value' => sanitize_text_field( $code ) );
		case 'hreflang_default_lang':
			$clean = function_exists( 'sseo_hreflang_clean_lang' ) ? sseo_hreflang_clean_lang( (string) $value ) : sanitize_text_field( (string) $value );
			return array( 'valid' => true, 'value' => '' !== $clean ? $clean : 'id' );
		case 'hreflang_xdefault':
			$v = sanitize_key( (string) $value );
			return array( 'valid' => true, 'value' => in_array( $v, array( 'default', 'home', 'off' ), true ) ? $v : 'default' );
		case 'toc_max_depth':
			$v = (int) $value;
			return array( 'valid' => true, 'value' => in_array( $v, array( 2, 3 ), true ) ? $v : 2 );
		case 'toc_position':
			$v = sanitize_key( (string) $value );
			return array( 'valid' => true, 'value' => in_array( $v, array( 'top', 'before_heading', 'after_paragraph', 'manual' ), true ) ? $v : 'before_heading' );
		case 'gsc_days':
			$v = (int) $value;
			return array( 'valid' => true, 'value' => in_array( $v, array( 7, 28, 90 ), true ) ? $v : 28 );
		case 'llms_max_items':
			return array( 'valid' => true, 'value' => max( 1, min( 1000, (int) $value ) ) );
		case 'rss_before':
		case 'rss_after':
			return array( 'valid' => true, 'value' => wp_kses_post( (string) $value ) );
		default:
			return array( 'valid' => true, 'value' => sanitize_text_field( (string) $value ) );
	}
}

function sseo_settings_import_filter( $decoded ) {
	if ( ! is_array( $decoded ) ) {
		return false;
	}
	if ( ! isset( $decoded['plugin'] ) || ! in_array( $decoded['plugin'], array( 'soradigital-seo-optimizer', 'sora-seo' ), true ) ) {
		return false;
	}
	if ( ! isset( $decoded['settings'] ) || ! is_array( $decoded['settings'] ) ) {
		return false;
	}
	$schema   = sseo_default_settings();
	$settings = array();
	$applied  = array();
	$dropped  = array();
	foreach ( $decoded['settings'] as $key => $value ) {
		if ( ! array_key_exists( $key, $schema ) ) {
			$dropped[] = (string) $key;
			continue;
		}
		$result = sseo_settings_sanitize_value( $key, $value );
		if ( ! $result['valid'] ) {
			$dropped[] = (string) $key;
			continue;
		}
		$settings[ $key ] = $result['value'];
		$applied[]         = (string) $key;
	}
	return array(
		'settings' => $settings,
		'applied'  => $applied,
		'dropped'  => $dropped,
	);
}

/* WordPress layer: export download and import. */

add_action( 'admin_post_sseo_export_settings', 'sseo_settings_export_download' );
function sseo_settings_export_download() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	check_admin_referer( 'sseo_settings_export' );
	$data = sseo_settings_export_build( sseo_settings(), SSEO_VERSION, gmdate( 'c' ) );
	$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$name = 'soradigital-seo-optimizer-settings' . ( '' !== $host ? '-' . sanitize_file_name( $host ) : '' ) . '-' . gmdate( 'Ymd-His' ) . '.json';
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}

function sseo_settings_transfer_handle_import() {
	if ( ! isset( $_POST['sseo_action'] ) || 'import_settings' !== $_POST['sseo_action'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		return null;
	}
	check_admin_referer( 'sseo_settings_import' );
	$raw = '';
	if ( isset( $_FILES['sseo_import_file'] ) && isset( $_FILES['sseo_import_file']['tmp_name'] ) && is_uploaded_file( $_FILES['sseo_import_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$raw = (string) file_get_contents( $_FILES['sseo_import_file']['tmp_name'] ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions
	} elseif ( isset( $_POST['sseo_import_json'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$raw = (string) wp_unslash( $_POST['sseo_import_json'] ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	}
	if ( '' === trim( $raw ) ) {
		return array( 'error', __( 'No settings JSON was provided — choose an export file or paste its contents first.', 'soradigital-seo-optimizer' ) );
	}
	$filtered = sseo_settings_import_filter( json_decode( $raw, true ) );
	if ( false === $filtered ) {
		return array( 'error', __( 'That is not a valid SoraDigital SEO Optimizer settings file (the plugin marker or the settings object is missing). Nothing was imported.', 'soradigital-seo-optimizer' ) );
	}
	$settings = sseo_settings();
	foreach ( $filtered['settings'] as $key => $value ) {
		$settings[ $key ] = $value;
	}
	if ( isset( $filtered['settings']['gsc_project'] ) && '' !== $settings['gsc_project'] ) {
		if ( ! function_exists( 'sseo_idx_get_keys' ) || ! isset( sseo_idx_get_keys()[ $settings['gsc_project'] ] ) ) {
			$settings['gsc_project'] = '';
		}
	}
	$gsc_changed = ( (string) $settings['gsc_property'] !== (string) sseo_settings()['gsc_property'] ) || ( (string) $settings['gsc_project'] !== (string) sseo_settings()['gsc_project'] );
	update_option( SSEO_OPTION_SETTINGS, $settings );
	if ( $gsc_changed ) {
		delete_option( 'sseo_gsc_cache' );
	}
	$message = sprintf( __( 'Settings imported. Applied keys: %s.', 'soradigital-seo-optimizer' ), $filtered['applied'] ? implode( ', ', $filtered['applied'] ) : '—' );
	if ( $filtered['dropped'] ) {
		$message .= ' ' . sprintf( __( 'Ignored keys: %s.', 'soradigital-seo-optimizer' ), implode( ', ', $filtered['dropped'] ) );
	}
	return array( 'success', $message );
}

function sseo_settings_transfer_render_section() {
	echo '<h2>' . esc_html__( 'Export / Import Settings', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;max-width:860px;">' . esc_html__( 'Move this site\'s SoraDigital SEO Optimizer configuration (global settings only) to another site as one JSON file. Service account keys, Search Console caches & history, the migration log, redirects, the 404 log, scores, and post meta are never included.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sseo_export_settings' ), 'sseo_settings_export' ) ) . '">' . esc_html__( 'Download Settings JSON', 'soradigital-seo-optimizer' ) . '</a></p>';
	echo '<form method="post" enctype="multipart/form-data">';
	wp_nonce_field( 'sseo_settings_import' );
	echo '<input type="hidden" name="sseo_action" value="import_settings">';
	echo '<table class="form-table">';
	echo '<tr><th><label for="sseo_import_file">' . esc_html__( 'Settings JSON File', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_import_file" type="file" name="sseo_import_file" accept=".json,application/json"></td></tr>';
	echo '<tr><th><label for="sseo_import_json">' . esc_html__( 'Or Paste the JSON', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_import_json" name="sseo_import_json" rows="6" class="large-text code" placeholder=\'{"plugin":"soradigital-seo-optimizer", ...}\'></textarea><p style="color:#666;">' . esc_html__( 'Only known setting keys are applied — unknown keys are ignored and reported, and values are sanitized exactly like the settings form. An uploaded file takes precedence over pasted text.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '</table>';
	echo '<p><button class="button" type="submit">' . esc_html__( 'Import Settings', 'soradigital-seo-optimizer' ) . '</button></p></form>';
}
