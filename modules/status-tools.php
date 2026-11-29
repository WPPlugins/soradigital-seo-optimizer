<?php
/** Status & Tools module: system status report, database tools, settings transfer. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Posts processed per SEO score recalculation batch. */
define( 'SSEO_TOOLS_SCORE_BATCH', 100 );

/* Pure helpers. */

/** Returns a translated Yes/No label for a boolean value. */
function sseo_tools_yes_no( $value ) {
	return $value ? __( 'Yes', 'soradigital-seo-optimizer' ) : __( 'No', 'soradigital-seo-optimizer' );
}

/** Builds the system status sections from a raw data array. */
function sseo_tools_system_info_sections( $data ) {
	$get = function ( $key, $fallback = '' ) use ( $data ) {
		return isset( $data[ $key ] ) ? $data[ $key ] : $fallback;
	};
	$display = function ( $value ) {
		$value = trim( (string) $value );
		return '' === $value ? '—' : $value;
	};

	$sections = array();

	$sections[] = array(
		'title' => 'SoraDigital SEO Optimizer',
		'rows'  => array(
			array( 'label' => __( 'Plugin Version', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'plugin_version' ) ) ),
			array( 'label' => __( 'Database Version', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'db_version' ) ) ),
		),
	);

	$permalink = trim( (string) $get( 'permalink_structure' ) );
	$sections[] = array(
		'title' => 'WordPress',
		'rows'  => array(
			array( 'label' => __( 'WordPress Version', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'wp_version' ) ) ),
			array( 'label' => __( 'Multisite', 'soradigital-seo-optimizer' ), 'value' => sseo_tools_yes_no( ! empty( $get( 'multisite' ) ) ) ),
			array( 'label' => __( 'Locale', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'locale' ) ) ),
			array( 'label' => __( 'Permalink Structure', 'soradigital-seo-optimizer' ), 'value' => '' === $permalink ? __( 'Plain (default)', 'soradigital-seo-optimizer' ) : $permalink ),
			array( 'label' => __( 'Memory Limit', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'memory_limit' ) ) ),
		),
	);

	$sections[] = array(
		'title' => __( 'Active Theme', 'soradigital-seo-optimizer' ),
		'rows'  => array(
			array( 'label' => __( 'Theme', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'theme_name' ) ) ),
			array( 'label' => __( 'Version', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'theme_version' ) ) ),
		),
	);

	$plugin_rows = array();
	foreach ( (array) $get( 'plugins', array() ) as $plugin ) {
		$name    = isset( $plugin['name'] ) ? (string) $plugin['name'] : '';
		$version = isset( $plugin['version'] ) ? (string) $plugin['version'] : '';
		if ( '' === $name ) {
			continue;
		}
		$plugin_rows[] = array( 'label' => $name, 'value' => $display( $version ) );
	}
	if ( ! $plugin_rows ) {
		$plugin_rows[] = array( 'label' => __( 'Active Plugins', 'soradigital-seo-optimizer' ), 'value' => '—' );
	}
	$sections[] = array(
		'title' => __( 'Active Plugins', 'soradigital-seo-optimizer' ),
		'rows'  => $plugin_rows,
	);

	$server_rows = array(
		array( 'label' => __( 'Server Software', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'server_software' ) ) ),
		array( 'label' => __( 'PHP Version', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'php_version' ) ) ),
	);
	foreach ( (array) $get( 'php_extensions', array() ) as $ext => $loaded ) {
		$server_rows[] = array(
			'label' => sprintf( __( 'PHP Extension: %s', 'soradigital-seo-optimizer' ), (string) $ext ),
			'value' => sseo_tools_yes_no( ! empty( $loaded ) ),
		);
	}
	$sections[] = array(
		'title' => __( 'Server', 'soradigital-seo-optimizer' ),
		'rows'  => $server_rows,
	);

	$sections[] = array(
		'title' => __( 'Database', 'soradigital-seo-optimizer' ),
		'rows'  => array(
			array( 'label' => __( 'MySQL Version', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'mysql_version' ) ) ),
			array( 'label' => __( 'Table Prefix', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'db_prefix' ) ) ),
			array( 'label' => __( 'Charset', 'soradigital-seo-optimizer' ), 'value' => $display( $get( 'db_charset' ) ) ),
		),
	);

	$constant_rows = array();
	foreach ( (array) $get( 'constants', array() ) as $name => $value ) {
		$constant_rows[] = array( 'label' => (string) $name, 'value' => $display( $value ) );
	}
	$sections[] = array(
		'title' => __( 'WordPress Constants', 'soradigital-seo-optimizer' ),
		'rows'  => $constant_rows,
	);

	$writable_rows = array();
	foreach ( (array) $get( 'writable', array() ) as $label => $writable ) {
		$writable_rows[] = array( 'label' => (string) $label, 'value' => sseo_tools_yes_no( ! empty( $writable ) ) );
	}
	$sections[] = array(
		'title' => __( 'Filesystem Permissions', 'soradigital-seo-optimizer' ),
		'rows'  => $writable_rows,
	);

	return $sections;
}

/** Renders the system status sections as plain text for copying. */
function sseo_tools_system_info_text( $sections ) {
	$lines = array();
	foreach ( (array) $sections as $section ) {
		$lines[] = '=== ' . (string) $section['title'] . ' ===';
		foreach ( (array) $section['rows'] as $row ) {
			$lines[] = (string) $row['label'] . ': ' . (string) $row['value'];
		}
		$lines[] = '';
	}
	return rtrim( implode( "\n", $lines ) ) . "\n";
}

/** Returns the last lines of a log text, newest first. */
function sseo_tools_log_tail_lines( $content, $max_lines = 100 ) {
	$content = str_replace( array( "\r\n", "\r" ), "\n", (string) $content );
	$lines   = explode( "\n", rtrim( $content, "\n" ) );
	if ( 1 === count( $lines ) && '' === $lines[0] ) {
		return array();
	}
	$max_lines = max( 1, (int) $max_lines );
	if ( count( $lines ) > $max_lines ) {
		$lines = array_slice( $lines, -$max_lines );
	}
	return array_reverse( $lines );
}

/** Extracts unique sseo_ transient keys from a list of option names. */
function sseo_tools_transient_keys_from_options( $option_names ) {
	$keys = array();
	foreach ( (array) $option_names as $name ) {
		$name = (string) $name;
		foreach ( array( '_transient_timeout_', '_transient_' ) as $prefix ) {
			if ( 0 === strpos( $name, $prefix ) ) {
				$key = substr( $name, strlen( $prefix ) );
				if ( 0 === strpos( $key, 'sseo_' ) ) {
					$keys[ $key ] = true;
				}
				break;
			}
		}
	}
	$keys = array_keys( $keys );
	sort( $keys );
	return $keys;
}

/** Computes the next window for a batched score recalculation run. */
function sseo_tools_score_batch_window( $total, $offset, $per_page ) {
	$total    = max( 0, (int) $total );
	$per_page = max( 1, (int) $per_page );
	$offset   = min( max( 0, (int) $offset ), $total );
	$done     = min( $total, $offset + $per_page );
	return array(
		'offset'          => $offset,
		'limit'           => $per_page,
		'processed_after' => $done,
		'done'            => $done >= $total,
		'percent'         => $total > 0 ? (int) floor( $done * 100 / $total ) : 100,
	);
}

/* WordPress layer: data gathering. */

/** Gathers the raw values behind the system status report. */
function sseo_tools_system_info_data() {
	global $wpdb;
	$theme        = function_exists( 'wp_get_theme' ) ? wp_get_theme() : null;
	$all_plugins  = function_exists( 'get_plugins' ) ? get_plugins() : array();
	$active_files = (array) get_option( 'active_plugins', array() );
	$plugins      = array();
	foreach ( $active_files as $file ) {
		if ( isset( $all_plugins[ $file ] ) ) {
			$plugins[] = array(
				'name'    => isset( $all_plugins[ $file ]['Name'] ) ? (string) $all_plugins[ $file ]['Name'] : (string) $file,
				'version' => isset( $all_plugins[ $file ]['Version'] ) ? (string) $all_plugins[ $file ]['Version'] : '',
			);
		} else {
			$plugins[] = array( 'name' => (string) $file, 'version' => '' );
		}
	}

	$extensions = array();
	foreach ( array( 'curl', 'mbstring', 'intl', 'openssl', 'dom', 'json' ) as $ext ) {
		$extensions[ $ext ] = extension_loaded( $ext );
	}

	$constants = array();
	foreach ( array( 'WP_DEBUG', 'WP_DEBUG_LOG', 'WP_MEMORY_LIMIT', 'ABSPATH', 'WP_CONTENT_DIR' ) as $const ) {
		if ( ! defined( $const ) ) {
			$constants[ $const ] = __( 'not defined', 'soradigital-seo-optimizer' );
		} else {
			$value               = constant( $const );
			$constants[ $const ] = is_bool( $value ) ? ( $value ? 'true' : 'false' ) : (string) $value;
		}
	}

	$uploads = function_exists( 'wp_upload_dir' ) ? wp_upload_dir() : array();
	$content_dir = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : ABSPATH . 'wp-content';
	$writable = array(
		__( 'wp-content directory', 'soradigital-seo-optimizer' ) => is_writable( $content_dir ),
		__( 'Uploads directory', 'soradigital-seo-optimizer' )    => isset( $uploads['basedir'] ) && is_writable( $uploads['basedir'] ),
		__( 'Plugin directory', 'soradigital-seo-optimizer' )     => is_writable( SSEO_DIR ),
	);
	if ( file_exists( ABSPATH . '.htaccess' ) ) {
		$writable[ __( '.htaccess file', 'soradigital-seo-optimizer' ) ] = is_writable( ABSPATH . '.htaccess' );
	}

	return array(
		'plugin_version'      => SSEO_VERSION,
		'db_version'          => (string) get_option( SSEO_OPTION_DB_VERSION, '' ),
		'wp_version'          => (string) get_bloginfo( 'version' ),
		'multisite'           => function_exists( 'is_multisite' ) ? is_multisite() : false,
		'locale'              => function_exists( 'get_locale' ) ? (string) get_locale() : '',
		'permalink_structure' => (string) get_option( 'permalink_structure', '' ),
		'memory_limit'        => (string) ini_get( 'memory_limit' ),
		'theme_name'          => $theme ? (string) $theme->get( 'Name' ) : '',
		'theme_version'       => $theme ? (string) $theme->get( 'Version' ) : '',
		'plugins'             => $plugins,
		'server_software'     => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		'php_version'         => PHP_VERSION,
		'php_extensions'      => $extensions,
		'mysql_version'       => $wpdb && method_exists( $wpdb, 'db_version' ) ? (string) $wpdb->db_version() : '',
		'db_prefix'           => $wpdb ? (string) $wpdb->prefix : '',
		'db_charset'          => defined( 'DB_CHARSET' ) ? (string) DB_CHARSET : ( $wpdb && isset( $wpdb->charset ) ? (string) $wpdb->charset : '' ),
		'constants'           => $constants,
		'writable'            => $writable,
	);
}

/** Resolves the debug log path when WP_DEBUG_LOG is enabled. */
function sseo_tools_error_log_path() {
	if ( ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG ) {
		return '';
	}
	if ( is_string( WP_DEBUG_LOG ) ) {
		return WP_DEBUG_LOG;
	}
	$content_dir = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : ABSPATH . 'wp-content';
	return $content_dir . '/debug.log';
}

/** Reads the tail of a log file without loading it whole. */
function sseo_tools_read_log_tail( $path, $max_bytes = 65536, $max_lines = 100 ) {
	if ( '' === (string) $path || ! is_readable( $path ) ) {
		return array();
	}
	$handle = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $handle ) {
		return array();
	}
	$size  = (int) filesize( $path );
	$start = max( 0, $size - max( 1, (int) $max_bytes ) );
	if ( $start > 0 ) {
		fseek( $handle, $start );
	}
	$content = (string) fread( $handle, max( 1, (int) $max_bytes ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $start > 0 ) {
		$newline = strpos( $content, "\n" );
		$content = false === $newline ? '' : substr( $content, $newline + 1 );
	}
	return sseo_tools_log_tail_lines( $content, $max_lines );
}

/** Deletes every plugin transient and returns how many were removed. */
function sseo_tools_clear_transients() {
	global $wpdb;
	if ( defined( 'SSEO_HEALTH_CACHE_KEY' ) ) {
		delete_transient( SSEO_HEALTH_CACHE_KEY );
	}
	$like_value   = $wpdb->esc_like( '_transient_sseo_' ) . '%';
	$like_timeout = $wpdb->esc_like( '_transient_timeout_sseo_' ) . '%';
	$names        = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like_value, $like_timeout ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$keys         = sseo_tools_transient_keys_from_options( is_array( $names ) ? $names : array() );
	foreach ( $keys as $key ) {
		delete_transient( $key );
	}
	return count( $keys );
}

/** Checks whether a table exists in the current database. */
function sseo_tools_table_exists( $table ) {
	global $wpdb;
	if ( ! $table ) {
		return false;
	}
	return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
}

/** Returns the current row count of the 404 log table. */
function sseo_tools_log404_count() {
	global $wpdb;
	$tables = sseo_redirects_table_names();
	if ( ! sseo_tools_table_exists( $tables['log404'] ) ) {
		return 0;
	}
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['log404']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/** Empties the 404 log table and returns how many rows it held. */
function sseo_tools_clear_log404() {
	global $wpdb;
	$tables = sseo_redirects_table_names();
	if ( ! sseo_tools_table_exists( $tables['log404'] ) ) {
		return 0;
	}
	$count = sseo_tools_log404_count();
	$wpdb->query( "DELETE FROM {$tables['log404']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return $count;
}

/** Re-runs the table installers and reports the status of each plugin table. */
function sseo_tools_recreate_tables() {
	$idx_tables   = sseo_idx_table_names();
	$redir_tables = sseo_redirects_table_names();
	$tables       = array(
		$idx_tables['log']        => __( 'Indexing API log', 'soradigital-seo-optimizer' ),
		$idx_tables['queue']      => __( 'Indexing API queue', 'soradigital-seo-optimizer' ),
		$redir_tables['redirects'] => __( 'Redirects', 'soradigital-seo-optimizer' ),
		$redir_tables['log404']   => __( '404 log', 'soradigital-seo-optimizer' ),
	);
	$before = array();
	foreach ( array_keys( $tables ) as $table ) {
		$before[ $table ] = sseo_tools_table_exists( $table );
	}
	if ( function_exists( 'sseo_indexing_install' ) ) {
		sseo_indexing_install();
	}
	if ( function_exists( 'sseo_redirects_install' ) ) {
		sseo_redirects_install();
	}
	$result = array();
	foreach ( $tables as $table => $label ) {
		$after = sseo_tools_table_exists( $table );
		if ( $before[ $table ] && $after ) {
			$status = 'existed';
		} elseif ( $after ) {
			$status = 'created';
		} else {
			$status = 'missing';
		}
		$result[] = array( 'table' => $table, 'label' => $label, 'status' => $status );
	}
	return $result;
}

/** Returns the public post types eligible for score recalculation. */
function sseo_tools_score_post_types() {
	$types = array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) );
	return array_values( $types );
}

/** Counts published and draft posts eligible for score recalculation. */
function sseo_tools_score_total() {
	global $wpdb;
	$types = sseo_tools_score_post_types();
	if ( ! $types ) {
		return 0;
	}
	$type_ph = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$sql     = "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status IN ('publish','draft') AND post_type IN ($type_ph)"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$types ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/** Returns one batch of post IDs eligible for score recalculation. */
function sseo_tools_score_batch_ids( $offset, $limit ) {
	global $wpdb;
	$types = sseo_tools_score_post_types();
	if ( ! $types ) {
		return array();
	}
	$type_ph = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$sql     = "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('publish','draft') AND post_type IN ($type_ph) ORDER BY ID ASC LIMIT %d OFFSET %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$args    = array_merge( $types, array( (int) $limit, (int) $offset ) );
	$ids     = $wpdb->get_col( $wpdb->prepare( $sql, ...$args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return array_map( 'intval', is_array( $ids ) ? $ids : array() );
}

/** Recalculates SEO scores for one batch and returns progress data. */
function sseo_tools_score_recalculate_batch( $offset ) {
	$total  = sseo_tools_score_total();
	$window = sseo_tools_score_batch_window( $total, $offset, SSEO_TOOLS_SCORE_BATCH );
	$ids    = sseo_tools_score_batch_ids( $window['offset'], $window['limit'] );
	$done   = 0;
	foreach ( $ids as $post_id ) {
		if ( function_exists( 'sseo_score_recalculate' ) ) {
			sseo_score_recalculate( $post_id );
		}
		$done++;
	}
	$processed = min( $total, $window['offset'] + $done );
	return array(
		'total'     => $total,
		'processed' => $processed,
		'done'      => $processed >= $total,
		'percent'   => $total > 0 ? (int) floor( $processed * 100 / $total ) : 100,
	);
}

/* robots.txt editor. */

/** Sanitizes custom robots.txt content: plain text with normalized line endings. */
function sseo_robots_txt_sanitize( $text ) {
	$text = is_scalar( $text ) ? (string) $text : '';
	$text = wp_strip_all_tags( $text );
	$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
	return trim( $text );
}

/** Returns the default virtual robots.txt output for the given visibility. */
function sseo_robots_txt_default_output( $public ) {
	if ( $public ) {
		return "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n";
	}
	return "User-agent: *\nDisallow: /\n";
}

add_filter( 'robots_txt', 'sseo_robots_txt_custom_filter', 20, 2 );
/** Replaces the virtual robots.txt with the custom content when one is saved. */
function sseo_robots_txt_custom_filter( $output, $public ) {
	$settings = sseo_settings();
	$custom   = isset( $settings['robots_txt_custom'] ) ? (string) $settings['robots_txt_custom'] : '';
	if ( '' === trim( $custom ) ) {
		return $output;
	}
	return rtrim( $custom, "\n" ) . "\n";
}

/** Returns the effective virtual robots.txt after all filters. */
function sseo_robots_txt_effective_output() {
	$public = (bool) get_option( 'blog_public', 1 );
	$output = sseo_robots_txt_default_output( $public );
	if ( function_exists( 'apply_filters' ) ) {
		$output = apply_filters( 'robots_txt', $output, $public );
	}
	return (string) $output;
}

/** Returns true when a physical robots.txt file exists in the site root. */
function sseo_robots_txt_physical_exists() {
	return defined( 'ABSPATH' ) && file_exists( ABSPATH . 'robots.txt' );
}

/** Renders the robots.txt editor section on the Status & Tools page. */
function sseo_robots_txt_render_section() {
	$settings = sseo_settings();
	echo '<h2>' . esc_html__( 'robots.txt Editor', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . esc_html__( 'Custom content replaces the virtual robots.txt WordPress generates. Leave it empty to keep the default output (including the sitemap line this plugin adds).', 'soradigital-seo-optimizer' ) . '</p>';
	if ( sseo_robots_txt_physical_exists() ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'A physical robots.txt file exists in the site root, so the server serves that file and this virtual editor has no effect. Remove the physical file to use the editor.', 'soradigital-seo-optimizer' ) . '</p></div>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'sseo_tools' );
	echo '<input type="hidden" name="sseo_tools_action" value="save_robots_txt">';
	echo '<p><label for="sseo_robots_txt_custom"><strong>' . esc_html__( 'Custom robots.txt content', 'soradigital-seo-optimizer' ) . '</strong></label></p>';
	echo '<textarea id="sseo_robots_txt_custom" name="robots_txt_custom" rows="12" class="large-text code">' . esc_textarea( isset( $settings['robots_txt_custom'] ) ? $settings['robots_txt_custom'] : '' ) . '</textarea>';
	echo '<p><button class="button button-primary" type="submit">' . esc_html__( 'Save robots.txt', 'soradigital-seo-optimizer' ) . '</button></p>';
	echo '</form>';
	echo '<p><label for="sseo_robots_txt_preview"><strong>' . esc_html__( 'Current effective robots.txt (read-only)', 'soradigital-seo-optimizer' ) . '</strong></label></p>';
	echo '<textarea id="sseo_robots_txt_preview" rows="10" class="large-text code" readonly>' . esc_textarea( sseo_robots_txt_effective_output() ) . '</textarea>';
}

/* Admin. */

add_action( 'admin_menu', 'sseo_tools_menu', 20 );
function sseo_tools_menu() {
	add_submenu_page(
		'soradigital-seo-optimizer',
		__( 'Status & Tools — SoraDigital SEO Optimizer', 'soradigital-seo-optimizer' ),
		__( 'Status & Tools', 'soradigital-seo-optimizer' ),
		sseo_admin_capability(),
		'soradigital-seo-optimizer-tools',
		'sseo_render_tools_page'
	);
}

/** Enqueues the copy and confirm helpers on the Status & Tools page. */
add_action( 'admin_enqueue_scripts', 'sseo_tools_assets' );
function sseo_tools_assets( $hook_suffix ) {
	if ( 'soradigital-seo-optimizer_page_soradigital-seo-optimizer-tools' !== $hook_suffix ) {
		return;
	}
	wp_register_script( 'sseo-tools', false, array(), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-tools' );
	$js = <<<'JS'
(function () {
	var area = document.getElementById('sseo-system-info-text');
	var button = document.getElementById('sseo-copy-system-info');
	if (area && button) {
		area.style.display = 'none';
		var original = button.textContent;
		button.addEventListener('click', function () {
			function done() {
				button.textContent = button.getAttribute('data-copied') || original;
				window.setTimeout(function () { button.textContent = original; }, 2000);
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(area.value).then(done, function () {
					area.style.display = '';
					area.select();
					document.execCommand('copy');
					area.style.display = 'none';
					done();
				});
			} else {
				area.style.display = '';
				area.select();
				document.execCommand('copy');
				area.style.display = 'none';
				done();
			}
		});
	}
	document.querySelectorAll('form.sseo-tools-confirm').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			var message = form.getAttribute('data-confirm') || '';
			if (message && !window.confirm(message)) { e.preventDefault(); }
		});
	});
})();
JS;
	wp_add_inline_script( 'sseo-tools', $js );
}

/** Handles the Database Tools form submissions on the Status & Tools page. */
function sseo_tools_handle_post() {
	if ( ! isset( $_POST['sseo_tools_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		return null;
	}
	check_admin_referer( 'sseo_tools' );
	$action = sanitize_text_field( wp_unslash( $_POST['sseo_tools_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$result = array( 'notice' => null, 'tables' => null, 'score' => null );
	if ( 'clear_transients' === $action ) {
		$removed = sseo_tools_clear_transients();
		$result['notice'] = array( 'success', sprintf( __( 'Plugin cache cleared: %d transients removed.', 'soradigital-seo-optimizer' ), $removed ) );
	} elseif ( 'clear_log404' === $action ) {
		$removed = sseo_tools_clear_log404();
		$result['notice'] = array( 'success', sprintf( __( '404 log cleared: %d rows removed.', 'soradigital-seo-optimizer' ), $removed ) );
	} elseif ( 'recreate_tables' === $action ) {
		$result['tables'] = sseo_tools_recreate_tables();
		$result['notice'] = array( 'success', __( 'Database tables checked — see the per-table status below.', 'soradigital-seo-optimizer' ) );
	} elseif ( 'recalc_scores' === $action ) {
		$offset = isset( $_POST['sseo_score_offset'] ) ? absint( $_POST['sseo_score_offset'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$result['score'] = sseo_tools_score_recalculate_batch( $offset );
		$result['notice'] = array( 'success', sprintf( __( 'SEO scores recalculated for %1$d of %2$d posts.', 'soradigital-seo-optimizer' ), $result['score']['processed'], $result['score']['total'] ) );
	} elseif ( 'save_robots_txt' === $action ) {
		$settings                        = sseo_settings();
		$settings['robots_txt_custom']   = sseo_robots_txt_sanitize( isset( $_POST['robots_txt_custom'] ) && is_scalar( $_POST['robots_txt_custom'] ) ? wp_unslash( $_POST['robots_txt_custom'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		update_option( SSEO_OPTION_SETTINGS, $settings );
		$result['notice'] = array( 'success', __( 'robots.txt saved.', 'soradigital-seo-optimizer' ) );
	} elseif ( 'save_htaccess' === $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			$result['notice'] = array( 'error', __( 'Only administrators can edit the .htaccess file.', 'soradigital-seo-optimizer' ) );
		} elseif ( function_exists( 'sseo_htaccess_write' ) ) {
			$htaccess_result = sseo_htaccess_write( isset( $_POST['htaccess_content'] ) && is_scalar( $_POST['htaccess_content'] ) ? wp_unslash( $_POST['htaccess_content'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			$result['notice'] = ! empty( $htaccess_result['ok'] ) ? array( 'success', __( '.htaccess saved. The previous content is kept as a backup below.', 'soradigital-seo-optimizer' ) ) : array( 'error', (string) $htaccess_result['error'] );
		}
	} elseif ( 'restore_htaccess' === $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			$result['notice'] = array( 'error', __( 'Only administrators can restore the .htaccess file.', 'soradigital-seo-optimizer' ) );
		} elseif ( function_exists( 'sseo_htaccess_restore' ) ) {
			$htaccess_result = sseo_htaccess_restore();
			$result['notice'] = ! empty( $htaccess_result['ok'] ) ? array( 'success', __( '.htaccess backup restored. The content you replaced is now the backup.', 'soradigital-seo-optimizer' ) ) : array( 'error', (string) $htaccess_result['error'] );
		}
	}
	return $result;
}

function sseo_render_tools_page() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$notice       = null;
	$tools_result = sseo_tools_handle_post();
	if ( $tools_result && ! empty( $tools_result['notice'] ) ) {
		$notice = $tools_result['notice'];
	}
	if ( null === $notice && function_exists( 'sseo_settings_transfer_handle_import' ) ) {
		$import_notice = sseo_settings_transfer_handle_import();
		if ( $import_notice ) {
			$notice = $import_notice;
		}
	}

	echo '<div class="wrap">';
	sseo_page_header( __( 'Status & Tools', 'soradigital-seo-optimizer' ), __( 'System status, database maintenance and settings transfer.', 'soradigital-seo-optimizer' ) );
	if ( $notice ) {
		$notice_class = ( isset( $notice[0] ) && 'error' === $notice[0] ) ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $notice_class ) . ' is-dismissible"><p>' . esc_html( $notice[1] ) . '</p></div>';
	}

	$sseo_tools_tabs = array(
		'system'   => array( 'dashicons-admin-site', __( 'System Status', 'soradigital-seo-optimizer' ) ),
		'database' => array( 'dashicons-database', __( 'Database Tools', 'soradigital-seo-optimizer' ) ),
		'transfer' => array( 'dashicons-migrate', __( 'Import & Export', 'soradigital-seo-optimizer' ) ),
		'robots'   => array( 'dashicons-editor-code', __( 'robots.txt', 'soradigital-seo-optimizer' ) ),
		'htaccess' => array( 'dashicons-admin-generic', __( '.htaccess', 'soradigital-seo-optimizer' ) ),
	);
	echo '<div class="sseo-settings-tabs" id="sseo-tools-tabs">';
	echo '<div class="sseo-tabs-nav" role="tablist" aria-label="' . esc_attr__( 'Status & Tools', 'soradigital-seo-optimizer' ) . '">';
	$sseo_first_tab = true;
	foreach ( $sseo_tools_tabs as $sseo_tab_slug => $sseo_tab_def ) {
		echo '<button type="button" role="tab" id="sseo-tab-' . esc_attr( $sseo_tab_slug ) . '" aria-controls="sseo-panel-' . esc_attr( $sseo_tab_slug ) . '" aria-selected="' . ( $sseo_first_tab ? 'true' : 'false' ) . '" class="sseo-tab' . ( $sseo_first_tab ? ' is-active' : '' ) . '" data-sseo-tab="' . esc_attr( $sseo_tab_slug ) . '"><span class="dashicons ' . esc_attr( $sseo_tab_def[0] ) . '" aria-hidden="true"></span>' . esc_html( $sseo_tab_def[1] ) . '</button>';
		$sseo_first_tab = false;
	}
	echo '</div>';
	echo '<div class="sseo-tabs-panels">';

	/* System Status section. */
	echo '<section role="tabpanel" id="sseo-panel-system" aria-labelledby="sseo-tab-system" class="sseo-tab-panel is-active">';
	echo '<h2>' . esc_html__( 'System Status', 'soradigital-seo-optimizer' ) . '</h2>';
	$sections = sseo_tools_system_info_sections( sseo_tools_system_info_data() );
	echo '<p><button type="button" class="button" id="sseo-copy-system-info" data-copied="' . esc_attr__( 'Copied!', 'soradigital-seo-optimizer' ) . '">' . esc_html__( 'Copy System Info to Clipboard', 'soradigital-seo-optimizer' ) . '</button></p>';
	echo '<textarea id="sseo-system-info-text" class="large-text code" rows="12" readonly>' . esc_textarea( sseo_tools_system_info_text( $sections ) ) . '</textarea>';
	$sseo_first_section = true;
	foreach ( $sections as $section ) {
		echo '<details' . ( $sseo_first_section ? ' open' : '' ) . ' style="margin:10px 0;">';
		echo '<summary style="font-weight:600;cursor:pointer;">' . esc_html( $section['title'] ) . '</summary>';
		echo '<div class="sseo-table-wrap"><table class="widefat striped" style="margin-top:8px;"><tbody>';
		foreach ( $section['rows'] as $row ) {
			echo '<tr><td style="width:38%;">' . esc_html( $row['label'] ) . '</td><td>' . esc_html( $row['value'] ) . '</td></tr>';
		}
		echo '</tbody></table></div></details>';
		$sseo_first_section = false;
	}

	echo '<h3>' . esc_html__( 'Error Log', 'soradigital-seo-optimizer' ) . '</h3>';
	$log_path = sseo_tools_error_log_path();
	if ( '' === $log_path ) {
		echo '<p style="color:#666;">' . esc_html__( 'Error logging is not enabled (WP_DEBUG_LOG is off), so there is no log to show.', 'soradigital-seo-optimizer' ) . '</p>';
	} elseif ( ! is_readable( $log_path ) ) {
		echo '<p style="color:#666;">' . esc_html__( 'The debug log file was not found or is not readable.', 'soradigital-seo-optimizer' ) . '</p>';
	} else {
		$log_lines = sseo_tools_read_log_tail( $log_path );
		if ( ! $log_lines ) {
			echo '<p style="color:#666;">' . esc_html__( 'The debug log is empty.', 'soradigital-seo-optimizer' ) . '</p>';
		} else {
			echo '<p style="color:#666;">' . sprintf( esc_html__( 'Last %d lines, newest first. Read-only — the log cannot be edited or deleted from this page.', 'soradigital-seo-optimizer' ), count( $log_lines ) ) . '</p>';
			echo '<pre style="max-height:420px;overflow:auto;background:#f6f7f7;border:1px solid #dcdcde;padding:12px;font-size:12px;line-height:1.5;white-space:pre-wrap;">' . esc_html( implode( "\n", $log_lines ) ) . '</pre>';
		}
	}
	echo '</section>';

	/* Database Tools section. */
	echo '<section role="tabpanel" id="sseo-panel-database" aria-labelledby="sseo-tab-database" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( 'Database Tools', 'soradigital-seo-optimizer' ) . '</h2>';

	echo '<div style="border:1px solid #e2e4e7;border-radius:10px;padding:16px 18px;margin:14px 0;">';
	echo '<h3 style="margin-top:0;">' . esc_html__( 'Clear Plugin Cache & Transients', 'soradigital-seo-optimizer' ) . '</h3>';
	echo '<p style="color:#666;">' . esc_html__( 'Deletes the Content Health scan cache and every temporary value stored by this plugin (access tokens, dedupe markers, wizard state). Settings and content are never touched.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<form method="post">';
	wp_nonce_field( 'sseo_tools' );
	echo '<input type="hidden" name="sseo_tools_action" value="clear_transients">';
	echo '<button class="button" type="submit">' . esc_html__( 'Clear Cache & Transients', 'soradigital-seo-optimizer' ) . '</button></form>';
	echo '</div>';

	$log404_rows = sseo_tools_log404_count();
	echo '<div style="border:1px solid #e2e4e7;border-radius:10px;padding:16px 18px;margin:14px 0;">';
	echo '<h3 style="margin-top:0;">' . esc_html__( 'Clear 404 Log', 'soradigital-seo-optimizer' ) . '</h3>';
	echo '<p style="color:#666;">' . sprintf( esc_html__( 'Empties the 404 monitor log. Current rows: %d. Redirect rules are not affected.', 'soradigital-seo-optimizer' ), $log404_rows ) . '</p>';
	echo '<form method="post" class="sseo-tools-confirm" data-confirm="' . esc_attr__( 'Delete every row in the 404 log? This cannot be undone.', 'soradigital-seo-optimizer' ) . '">';
	wp_nonce_field( 'sseo_tools' );
	echo '<input type="hidden" name="sseo_tools_action" value="clear_log404">';
	echo '<button class="button" type="submit">' . esc_html__( 'Clear 404 Log', 'soradigital-seo-optimizer' ) . '</button></form>';
	echo '</div>';

	echo '<div style="border:1px solid #e2e4e7;border-radius:10px;padding:16px 18px;margin:14px 0;">';
	echo '<h3 style="margin-top:0;">' . esc_html__( 'Re-create Missing Database Tables', 'soradigital-seo-optimizer' ) . '</h3>';
	echo '<p style="color:#666;">' . esc_html__( 'Checks the four tables this plugin uses (indexing log, indexing queue, redirects, 404 log) and creates any that are missing. Existing tables and their data are left untouched, so this is always safe to run.', 'soradigital-seo-optimizer' ) . '</p>';
	if ( $tools_result && ! empty( $tools_result['tables'] ) ) {
		echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:640px;"><thead><tr><th>' . esc_html__( 'Table', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Status', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
		foreach ( $tools_result['tables'] as $table_status ) {
			$status_label = __( 'Still missing', 'soradigital-seo-optimizer' );
			if ( 'existed' === $table_status['status'] ) {
				$status_label = __( 'Already existed', 'soradigital-seo-optimizer' );
			} elseif ( 'created' === $table_status['status'] ) {
				$status_label = __( 'Created', 'soradigital-seo-optimizer' );
			}
			echo '<tr><td>' . esc_html( $table_status['label'] ) . ' (<code>' . esc_html( $table_status['table'] ) . '</code>)</td><td>' . esc_html( $status_label ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
	echo '<form method="post" style="margin-top:10px;">';
	wp_nonce_field( 'sseo_tools' );
	echo '<input type="hidden" name="sseo_tools_action" value="recreate_tables">';
	echo '<button class="button" type="submit">' . esc_html__( 'Check & Re-create Tables', 'soradigital-seo-optimizer' ) . '</button></form>';
	echo '</div>';

	$score_total = sseo_tools_score_total();
	echo '<div style="border:1px solid #e2e4e7;border-radius:10px;padding:16px 18px;margin:14px 0;">';
	echo '<h3 style="margin-top:0;">' . esc_html__( 'Recalculate SEO Scores', 'soradigital-seo-optimizer' ) . '</h3>';
	echo '<p style="color:#666;">' . sprintf( esc_html__( 'Recomputes the on-page SEO score of every published and draft post of a public content type (%d posts). Runs in batches of %d — keep clicking Continue until it finishes.', 'soradigital-seo-optimizer' ), $score_total, SSEO_TOOLS_SCORE_BATCH ) . '</p>';
	if ( $tools_result && ! empty( $tools_result['score'] ) ) {
		$score = $tools_result['score'];
		echo '<p><strong>' . sprintf( esc_html__( 'Processed %1$d of %2$d posts (%3$d%%).', 'soradigital-seo-optimizer' ), $score['processed'], $score['total'], $score['percent'] ) . '</strong></p>';
		echo '<div style="background:#f0f0f1;border-radius:6px;height:12px;max-width:640px;"><div style="background:#2f6fd0;border-radius:6px;height:12px;width:' . esc_attr( (string) $score['percent'] ) . '%;"></div></div>';
		if ( ! $score['done'] ) {
			echo '<form method="post" style="margin-top:10px;">';
			wp_nonce_field( 'sseo_tools' );
			echo '<input type="hidden" name="sseo_tools_action" value="recalc_scores">';
			echo '<input type="hidden" name="sseo_score_offset" value="' . esc_attr( (string) $score['processed'] ) . '">';
			echo '<button class="button button-primary" type="submit">' . esc_html__( 'Continue', 'soradigital-seo-optimizer' ) . '</button></form>';
		}
	} else {
		echo '<form method="post">';
		wp_nonce_field( 'sseo_tools' );
		echo '<input type="hidden" name="sseo_tools_action" value="recalc_scores">';
		echo '<input type="hidden" name="sseo_score_offset" value="0">';
		echo '<button class="button" type="submit">' . esc_html__( 'Recalculate SEO Scores', 'soradigital-seo-optimizer' ) . '</button></form>';
	}
	echo '</div>';
	echo '</section>';

	/* Import & Export section. */
	echo '<section role="tabpanel" id="sseo-panel-transfer" aria-labelledby="sseo-tab-transfer" class="sseo-tab-panel">';
	if ( function_exists( 'sseo_settings_transfer_render_section' ) ) {
		sseo_settings_transfer_render_section();
	}
	echo '</section>';

	/* robots.txt section. */
	echo '<section role="tabpanel" id="sseo-panel-robots" aria-labelledby="sseo-tab-robots" class="sseo-tab-panel">';
	sseo_robots_txt_render_section();
	echo '</section>';

	/* .htaccess section. */
	echo '<section role="tabpanel" id="sseo-panel-htaccess" aria-labelledby="sseo-tab-htaccess" class="sseo-tab-panel">';
	if ( function_exists( 'sseo_htaccess_render_section' ) ) {
		sseo_htaccess_render_section();
	}
	echo '</section>';

	echo '</div>';
	echo '</div>';
	echo '</div>';
}
