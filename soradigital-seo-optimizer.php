<?php
/**
 * Plugin Name:       SoraDigital SEO Optimizer
 * Plugin URI:        https://sora.ai.in/soraseo/
 * Description:       Complete SEO toolkit — meta & templates, 18 schema types, sitemaps, smart redirects + 404 monitor, multi-project Google Indexing API, IndexNow, and Search Console stats. Every feature is free.
 * Version:           2.17.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Sora Digital
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       soradigital-seo-optimizer
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_VERSION', '2.17.1' );
define( 'SSEO_OPTION_SETTINGS', 'sseo_settings' );
define( 'SSEO_OPTION_DB_VERSION', 'sseo_db_version' );
define( 'SSEO_DIR', plugin_dir_path( __FILE__ ) );

/* Module loading. */

require_once SSEO_DIR . 'modules/meta.php';
require_once SSEO_DIR . 'modules/hreflang.php';
require_once SSEO_DIR . 'modules/score.php';
require_once SSEO_DIR . 'modules/social.php';
require_once SSEO_DIR . 'modules/sitemap.php';
require_once SSEO_DIR . 'modules/schema.php';
require_once SSEO_DIR . 'modules/breadcrumb.php';
require_once SSEO_DIR . 'modules/local.php';
require_once SSEO_DIR . 'modules/faq.php';
require_once SSEO_DIR . 'modules/howto.php';
require_once SSEO_DIR . 'modules/recipe.php';
require_once SSEO_DIR . 'modules/redirects.php';
require_once SSEO_DIR . 'modules/health.php';
require_once SSEO_DIR . 'modules/auto-alt.php';
require_once SSEO_DIR . 'modules/migration.php';
require_once SSEO_DIR . 'modules/toc.php';
require_once SSEO_DIR . 'modules/indexing.php';
require_once SSEO_DIR . 'modules/indexnow.php';
require_once SSEO_DIR . 'modules/gsc.php';
require_once SSEO_DIR . 'modules/settings-transfer.php';
require_once SSEO_DIR . 'modules/bulk-meta.php';
require_once SSEO_DIR . 'modules/llms.php';
require_once SSEO_DIR . 'modules/rss.php';
require_once SSEO_DIR . 'modules/htaccess.php';
require_once SSEO_DIR . 'modules/status-tools.php';
require_once SSEO_DIR . 'modules/wizard.php';

/* Global settings. */

function sseo_default_settings() {
	return array(
		'title_separator'   => '–',
		'templates'         => array(),
		'home_title'        => '',
		'home_description'  => '',
		'archive_title'     => '%term% — %site%',
		'archive_description' => '',
		'tax_title'         => array(),
		'tax_description'   => array(),
		'tax_robots'        => array(),
		'tax_schema_off'    => array(),
		'author_title'      => '',
		'author_description' => '',
		'author_robots'     => '',
		'disable_date_archives' => 0,
		'disable_author_archives' => 0,
		'noindex_subpages'  => 0,
		'title_404'         => '',
		'title_search'      => '',
		'noindex_search'    => 1,
		'noindex_password'  => 1,
		'noindex_paginated_single' => 0,
		'robots_max_snippet' => -1,
		'robots_max_video_preview' => -1,
		'robots_max_image_preview' => '',
		'sitemap_disable_core' => 1,
		'sitemap_images'    => 1,
		'auto_alt_on_upload' => 0,
		'sitemap_video'     => 1,
		'sitemap_news'      => 1,
		'sitemap_tax_off'   => array( 'post_tag' ),
		'hreflang_enabled'  => 1,
		'hreflang_default_lang' => 'id',
		'hreflang_xdefault' => 'default',
		'redirect_auto_slug' => 1,
		'log404_limit'      => 100,
		'log404_exclude'    => '',
		'site_type'         => '',
		'org_name'          => '',
		'org_logo'          => '',
		'org_sameas'        => '',
		'twitter_username'  => '',
		'default_og_image'  => '',
		'local_business_name' => '',
		'local_business_type' => 'LocalBusiness',
		'local_street'      => '',
		'local_locality'    => '',
		'local_region'      => '',
		'local_postal_code' => '',
		'local_country'     => '',
		'local_phone'       => '',
		'local_email'       => '',
		'local_hours'       => '',
		'local_price_range' => '',
		'local_lat'         => '',
		'local_lng'         => '',
		'local_map_url'     => '',
		'toc_enabled'       => 1,
		'toc_title'         => __( 'Table of Contents', 'soradigital-seo-optimizer' ),
		'toc_max_depth'     => 2,
		'toc_position'      => 'before_heading',
		'toc_numbering'     => 0,
		'toc_collapse'      => 0,
		'gsc_property'      => '',
		'gsc_project'       => '',
		'gsc_days'          => 28,
		'indexnow_enabled'  => 0,
		'indexnow_key'      => '',
		'schema_templates'  => array(),
		'verify_google'     => '',
		'verify_bing'       => '',
		'verify_baidu'      => '',
		'verify_yandex'     => '',
		'verify_pinterest'  => '',
		'verify_norton'     => '',
		'verify_custom'     => '',
		'breadcrumb_separator' => '›',
		'breadcrumb_home_label' => '',
		'robots_txt_custom' => '',
		'llms_enabled'      => 0,
		'llms_post_types'   => array( 'post', 'page' ),
		'llms_taxonomies'   => array(),
		'llms_max_items'    => 100,
		'llms_include_excerpt' => 1,
		'rss_before'        => '',
		'rss_after'         => '',
		'min_role'          => 'administrator',
	);
}

function sseo_settings() {
	$saved = get_option( SSEO_OPTION_SETTINGS, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( sseo_default_settings(), $saved );
}

/** Maps a minimum role setting to the capability required for plugin admin screens. */
function sseo_admin_capability_for_role( $role ) {
	$map = array(
		'administrator' => 'manage_options',
		'editor'        => 'edit_others_posts',
		'author'        => 'publish_posts',
	);
	$role = is_scalar( $role ) ? (string) $role : '';
	return isset( $map[ $role ] ) ? $map[ $role ] : 'manage_options';
}

/** Returns the capability required to access this plugin's admin screens. */
function sseo_admin_capability() {
	$settings = sseo_settings();
	return sseo_admin_capability_for_role( isset( $settings['min_role'] ) ? $settings['min_role'] : 'administrator' );
}

function sseo_default_template_title() {
	return '%title% %sep% %sitename%';
}

function sseo_default_template_desc() {
	return '%excerpt%';
}

function sseo_template_for( $settings, $post_type, $which ) {
	if ( isset( $settings['templates'][ $post_type ][ $which ] ) && '' !== trim( (string) $settings['templates'][ $post_type ][ $which ] ) ) {
		return (string) $settings['templates'][ $post_type ][ $which ];
	}
	return 'title' === $which ? sseo_default_template_title() : sseo_default_template_desc();
}

/* Conflicting plugin detection. */

function sseo_conflicting_plugins() {
	$candidates = array(
		'seo-by-rank-math/rank-math.php'                 => __( 'Another SEO plugin', 'soradigital-seo-optimizer' ),
		'wordpress-seo/wp-seo.php'                        => 'Yoast SEO',
		'wordpress-seo-premium/wp-seo-premium.php'        => 'Yoast SEO Premium',
		'all-in-one-seo-pack/all_in_one_seo_pack.php'     => 'All in One SEO',
		'all-in-one-seo-pack-pro/all_in_one_seo_pack.php' => 'All in One SEO Pro',
	);
	$found = array();
	if ( ! function_exists( 'is_plugin_active' ) ) {
		return $found;
	}
	foreach ( $candidates as $file => $name ) {
		if ( is_plugin_active( $file ) ) {
			$found[ $file ] = $name;
		}
	}
	return $found;
}

function sseo_conflict_active() {
	return ! empty( sseo_conflicting_plugins() );
}

function sseo_head_enabled() {
	return ! sseo_conflict_active();
}

/* Activation and deactivation. */

function sseo_activate() {
	$fresh_install = function_exists( 'sseo_wizard_is_fresh_install' ) && sseo_wizard_is_fresh_install( false !== get_option( SSEO_OPTION_SETTINGS, false ), false !== get_option( SSEO_OPTION_DB_VERSION, false ) );
	if ( false === get_option( SSEO_OPTION_SETTINGS, false ) ) {
		add_option( SSEO_OPTION_SETTINGS, sseo_default_settings() );
	}
	sseo_redirects_install();
	sseo_indexing_install();
	update_option( SSEO_OPTION_DB_VERSION, SSEO_VERSION );
	if ( function_exists( 'sseo_indexing_ensure_cron' ) ) {
		sseo_indexing_ensure_cron();
	}
	if ( function_exists( 'sseo_sitemap_rewrite' ) ) {
		sseo_sitemap_rewrite();
	}
	if ( function_exists( 'sseo_indexnow_rewrite' ) ) {
		sseo_indexnow_rewrite();
	}
	if ( function_exists( 'sseo_llms_rewrite' ) ) {
		sseo_llms_rewrite();
	}
	if ( $fresh_install && function_exists( 'sseo_wizard_mark_fresh_install' ) ) {
		sseo_wizard_mark_fresh_install();
	}
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'sseo_activate' );

function sseo_upgrade_needed( $stored_version, $current_version = SSEO_VERSION ) {
	return (string) $stored_version !== (string) $current_version;
}

/** When the stored version differs, re-register rewrite rules and flush so updated routes take effect without reactivation. */
add_action( 'init', 'sseo_maybe_upgrade', 20 );
add_action( 'admin_init', 'sseo_maybe_upgrade' );
function sseo_maybe_upgrade() {
	if ( ! sseo_upgrade_needed( get_option( SSEO_OPTION_DB_VERSION, '' ) ) ) {
		return;
	}
	if ( function_exists( 'sseo_redirects_install' ) ) {
		sseo_redirects_install();
	}
	if ( function_exists( 'sseo_indexing_install' ) ) {
		sseo_indexing_install();
	}
	if ( function_exists( 'sseo_sitemap_rewrite' ) ) {
		sseo_sitemap_rewrite();
	}
	if ( function_exists( 'sseo_indexnow_rewrite' ) ) {
		sseo_indexnow_rewrite();
	}
	if ( function_exists( 'sseo_llms_rewrite' ) ) {
		sseo_llms_rewrite();
	}
	flush_rewrite_rules( false );
	update_option( SSEO_OPTION_DB_VERSION, SSEO_VERSION );
}

function sseo_deactivate() {
	if ( function_exists( 'sseo_indexing_clear_cron' ) ) {
		sseo_indexing_clear_cron();
	}
	if ( function_exists( 'sseo_gsc_clear_snapshot_cron' ) ) {
		sseo_gsc_clear_snapshot_cron();
	}
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'sseo_deactivate' );

/* Admin: main menu and dashboard. */

add_action( 'admin_menu', 'sseo_admin_menu', 5 );
function sseo_admin_menu() {
	add_menu_page(
		'SoraDigital SEO Optimizer',
		'SoraDigital SEO Optimizer',
		sseo_admin_capability(),
		'soradigital-seo-optimizer',
		'sseo_render_dashboard',
		'dashicons-chart-line',
		80
	);
	add_submenu_page(
		'soradigital-seo-optimizer',
		__( 'SoraDigital SEO Optimizer Settings', 'soradigital-seo-optimizer' ),
		__( 'Settings', 'soradigital-seo-optimizer' ),
		sseo_admin_capability(),
		'soradigital-seo-optimizer',
		'sseo_render_dashboard'
	);
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'sseo_action_links' );
function sseo_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer' ) ) . '">' . esc_html__( 'Settings', 'soradigital-seo-optimizer' ) . '</a>' );
	return $links;
}

add_action( 'admin_notices', 'sseo_admin_conflict_notice' );
function sseo_admin_conflict_notice() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || false === strpos( (string) $screen->id, 'soradigital-seo-optimizer' ) ) {
		return;
	}
	$conflicts = sseo_conflicting_plugins();
	if ( $conflicts ) {
		echo '<div class="notice notice-error"><p><strong>SoraDigital SEO Optimizer:</strong> ' . wp_kses_post( sprintf( __( 'another SEO plugin is active (%s). SoraDigital SEO Optimizer head output (meta, Open Graph, schema) and the sitemap are <strong>automatically disabled</strong> to prevent duplicate meta. The Redirect, Health, and Indexing API modules keep working. Deactivate that other SEO plugin if you want to use SoraDigital SEO Optimizer in full.', 'soradigital-seo-optimizer' ), esc_html( implode( ', ', $conflicts ) ) ) ) . '</p></div>';
	}
}

/** Returns true when the given admin page slug belongs to this plugin. */
function sseo_is_own_admin_page( $page_slug ) {
	$page_slug = (string) $page_slug;
	return 'soradigital-seo-optimizer' === $page_slug || 0 === strpos( $page_slug, 'soradigital-seo-optimizer-' );
}

/** Hides other plugins' admin notices on this plugin's own screens. */
add_action( 'admin_init', 'sseo_hide_foreign_notices', 9999 );
function sseo_hide_foreign_notices() {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! sseo_is_own_admin_page( $page ) ) {
		return;
	}
	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
	add_action( 'admin_notices', 'sseo_admin_conflict_notice' );
	add_action( 'admin_notices', 'sseo_idx_admin_notices' );
}

function sseo_handle_save_settings() {
	if ( ! isset( $_POST['sseo_action'] ) || 'save_settings' !== $_POST['sseo_action'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		return null;
	}
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		return null;
	}
	check_admin_referer( 'sseo_settings' );
	$settings = sseo_settings();
	$settings['title_separator']  = isset( $_POST['title_separator'] ) ? sanitize_text_field( wp_unslash( $_POST['title_separator'] ) ) : '–'; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['org_name']         = isset( $_POST['org_name'] ) ? sanitize_text_field( wp_unslash( $_POST['org_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['org_logo']         = isset( $_POST['org_logo'] ) ? esc_url_raw( wp_unslash( $_POST['org_logo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['org_sameas']       = isset( $_POST['org_sameas'] ) ? sanitize_textarea_field( wp_unslash( $_POST['org_sameas'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['twitter_username'] = isset( $_POST['twitter_username'] ) ? sanitize_text_field( wp_unslash( $_POST['twitter_username'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['default_og_image'] = isset( $_POST['default_og_image'] ) ? esc_url_raw( wp_unslash( $_POST['default_og_image'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['home_title']       = isset( $_POST['home_title'] ) ? sanitize_text_field( wp_unslash( $_POST['home_title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['home_description'] = isset( $_POST['home_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['home_description'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['archive_title']    = isset( $_POST['archive_title'] ) ? sanitize_text_field( wp_unslash( $_POST['archive_title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['archive_description'] = isset( $_POST['archive_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['archive_description'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['title_404']        = isset( $_POST['title_404'] ) ? sanitize_text_field( wp_unslash( $_POST['title_404'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['title_search']     = isset( $_POST['title_search'] ) ? sanitize_text_field( wp_unslash( $_POST['title_search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['noindex_search']   = isset( $_POST['noindex_search'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['noindex_subpages'] = isset( $_POST['noindex_subpages'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['noindex_password'] = isset( $_POST['noindex_password'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['noindex_paginated_single'] = isset( $_POST['noindex_paginated_single'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['disable_date_archives'] = isset( $_POST['disable_date_archives'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['disable_author_archives'] = isset( $_POST['disable_author_archives'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	foreach ( array( 'robots_max_snippet', 'robots_max_video_preview' ) as $robots_num_key ) {
		$robots_num_raw = isset( $_POST[ $robots_num_key ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $robots_num_key ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$settings[ $robots_num_key ] = ( '' !== $robots_num_raw && is_numeric( $robots_num_raw ) ) ? max( -1, (int) $robots_num_raw ) : -1;
	}
	$robots_img = isset( $_POST['robots_max_image_preview'] ) ? sanitize_key( wp_unslash( $_POST['robots_max_image_preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['robots_max_image_preview'] = in_array( $robots_img, array( 'none', 'standard', 'large' ), true ) ? $robots_img : '';
	$settings['author_title']       = isset( $_POST['author_title'] ) ? sanitize_text_field( wp_unslash( $_POST['author_title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['author_description'] = isset( $_POST['author_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['author_description'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$author_robots_flags = array();
	if ( isset( $_POST['author_robots'] ) && is_array( $_POST['author_robots'] ) && function_exists( 'sseo_parse_robots' ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$author_robots_flags = sseo_parse_robots( implode( ',', array_map( 'sanitize_key', wp_unslash( $_POST['author_robots'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	}
	$settings['author_robots'] = implode( ',', $author_robots_flags );
	$tax_title = array();
	if ( isset( $_POST['tax_title'] ) && is_array( $_POST['tax_title'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		foreach ( wp_unslash( $_POST['tax_title'] ) as $tax_slug => $tax_value ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( is_scalar( $tax_value ) && '' !== trim( (string) $tax_value ) ) {
				$tax_title[ sanitize_key( $tax_slug ) ] = sanitize_text_field( (string) $tax_value );
			}
		}
	}
	$settings['tax_title'] = $tax_title;
	$tax_description = array();
	if ( isset( $_POST['tax_description'] ) && is_array( $_POST['tax_description'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		foreach ( wp_unslash( $_POST['tax_description'] ) as $tax_slug => $tax_value ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( is_scalar( $tax_value ) && '' !== trim( (string) $tax_value ) ) {
				$tax_description[ sanitize_key( $tax_slug ) ] = sanitize_textarea_field( (string) $tax_value );
			}
		}
	}
	$settings['tax_description'] = $tax_description;
	$tax_robots = array();
	if ( isset( $_POST['tax_robots'] ) && is_array( $_POST['tax_robots'] ) && function_exists( 'sseo_parse_robots' ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		foreach ( wp_unslash( $_POST['tax_robots'] ) as $tax_slug => $tax_flags ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( ! is_array( $tax_flags ) ) {
				continue;
			}
			$clean_flags = sseo_parse_robots( implode( ',', array_map( 'sanitize_key', $tax_flags ) ) );
			if ( $clean_flags ) {
				$tax_robots[ sanitize_key( $tax_slug ) ] = implode( ',', $clean_flags );
			}
		}
	}
	$settings['tax_robots'] = $tax_robots;
	$tax_schema_off = array();
	if ( isset( $_POST['tax_schema_off'] ) && is_array( $_POST['tax_schema_off'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		foreach ( wp_unslash( $_POST['tax_schema_off'] ) as $tax_slug ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( is_scalar( $tax_slug ) && '' !== sanitize_key( (string) $tax_slug ) ) {
				$tax_schema_off[] = sanitize_key( (string) $tax_slug );
			}
		}
	}
	$settings['tax_schema_off'] = array_values( array_unique( $tax_schema_off ) );
	$settings['sitemap_disable_core'] = isset( $_POST['sitemap_disable_core'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['sitemap_images']    = isset( $_POST['sitemap_images'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$sitemap_tax_on = array();
	if ( isset( $_POST['sitemap_tax_on'] ) && is_array( $_POST['sitemap_tax_on'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		foreach ( wp_unslash( $_POST['sitemap_tax_on'] ) as $tax_slug ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( is_scalar( $tax_slug ) && '' !== sanitize_key( (string) $tax_slug ) ) {
				$sitemap_tax_on[] = sanitize_key( (string) $tax_slug );
			}
		}
	}
	$sitemap_tax_all = array();
	foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $tax_slug ) {
		if ( 'post_format' !== $tax_slug ) {
			$sitemap_tax_all[] = $tax_slug;
		}
	}
	$settings['sitemap_tax_off'] = sseo_sitemap_tax_off_from_on( $sitemap_tax_all, $sitemap_tax_on );
	$settings['auto_alt_on_upload'] = isset( $_POST['auto_alt_on_upload'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['hreflang_enabled']  = isset( $_POST['hreflang_enabled'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$hf_lang                       = isset( $_POST['hreflang_default_lang'] ) ? sanitize_text_field( wp_unslash( $_POST['hreflang_default_lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['hreflang_default_lang'] = ( function_exists( 'sseo_hreflang_clean_lang' ) && '' !== sseo_hreflang_clean_lang( $hf_lang ) ) ? sseo_hreflang_clean_lang( $hf_lang ) : 'id';
	$hf_xdefault                   = isset( $_POST['hreflang_xdefault'] ) ? sanitize_key( wp_unslash( $_POST['hreflang_xdefault'] ) ) : 'default'; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['hreflang_xdefault'] = in_array( $hf_xdefault, array( 'default', 'home', 'off' ), true ) ? $hf_xdefault : 'default';
	$settings['redirect_auto_slug'] = isset( $_POST['redirect_auto_slug'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$log404_limit                  = isset( $_POST['log404_limit'] ) ? absint( $_POST['log404_limit'] ) : 100; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$settings['log404_limit']      = min( 100000, $log404_limit );
	$settings['log404_exclude']    = isset( $_POST['log404_exclude'] ) ? sanitize_textarea_field( wp_unslash( $_POST['log404_exclude'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['toc_enabled']      = isset( $_POST['toc_enabled'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['toc_title']        = isset( $_POST['toc_title'] ) ? sanitize_text_field( wp_unslash( $_POST['toc_title'] ) ) : __( 'Table of Contents', 'soradigital-seo-optimizer' ); // phpcs:ignore WordPress.Security.NonceVerification
	$toc_depth                    = isset( $_POST['toc_max_depth'] ) ? (int) $_POST['toc_max_depth'] : 2; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['toc_max_depth']    = in_array( $toc_depth, array( 2, 3 ), true ) ? $toc_depth : 2;
	$toc_pos                      = isset( $_POST['toc_position'] ) ? sanitize_key( wp_unslash( $_POST['toc_position'] ) ) : 'before_heading'; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['toc_position']     = in_array( $toc_pos, array( 'top', 'before_heading', 'after_paragraph', 'manual' ), true ) ? $toc_pos : 'before_heading';
	$settings['toc_numbering']    = isset( $_POST['toc_numbering'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['toc_collapse']     = isset( $_POST['toc_collapse'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$gsc_property_old             = isset( $settings['gsc_property'] ) ? (string) $settings['gsc_property'] : '';
	$gsc_project_old              = isset( $settings['gsc_project'] ) ? (string) $settings['gsc_project'] : '';
	$settings['gsc_property']     = isset( $_POST['gsc_property'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['gsc_property'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$gsc_project                  = isset( $_POST['gsc_project'] ) ? sanitize_text_field( wp_unslash( $_POST['gsc_project'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['gsc_project']      = ( '' !== $gsc_project && function_exists( 'sseo_idx_get_keys' ) && isset( sseo_idx_get_keys()[ $gsc_project ] ) ) ? $gsc_project : '';
	$gsc_days                     = isset( $_POST['gsc_days'] ) ? (int) $_POST['gsc_days'] : 28; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$settings['gsc_days']         = in_array( $gsc_days, array( 7, 28, 90 ), true ) ? $gsc_days : 28;
	if ( $gsc_property_old !== $settings['gsc_property'] || $gsc_project_old !== $settings['gsc_project'] ) {
		delete_option( 'sseo_gsc_cache' );
	}
	foreach ( array( 'verify_google', 'verify_bing', 'verify_baidu', 'verify_yandex', 'verify_pinterest', 'verify_norton' ) as $verify_key ) {
		$verify_raw              = isset( $_POST[ $verify_key ] ) && is_scalar( $_POST[ $verify_key ] ) ? wp_unslash( $_POST[ $verify_key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$verify_code             = function_exists( 'sseo_verify_extract_code' ) ? sseo_verify_extract_code( $verify_raw ) : (string) $verify_raw;
		$settings[ $verify_key ] = sanitize_text_field( $verify_code );
	}
	$settings['verify_custom'] = isset( $_POST['verify_custom'] ) ? sanitize_textarea_field( wp_unslash( $_POST['verify_custom'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['local_business_name'] = isset( $_POST['local_business_name'] ) ? sanitize_text_field( wp_unslash( $_POST['local_business_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$local_type_raw = isset( $_POST['local_business_type'] ) && is_scalar( $_POST['local_business_type'] ) ? (string) wp_unslash( $_POST['local_business_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$local_types    = function_exists( 'sseo_local_business_types' ) ? sseo_local_business_types() : array();
	$settings['local_business_type'] = isset( $local_types[ $local_type_raw ] ) ? $local_type_raw : 'LocalBusiness';
	foreach ( array( 'local_street', 'local_locality', 'local_region', 'local_postal_code', 'local_country', 'local_phone', 'local_price_range' ) as $local_text_key ) {
		$settings[ $local_text_key ] = isset( $_POST[ $local_text_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $local_text_key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}
	$settings['local_email'] = function_exists( 'sseo_local_sanitize_email' ) ? sseo_local_sanitize_email( isset( $_POST['local_email'] ) && is_scalar( $_POST['local_email'] ) ? wp_unslash( $_POST['local_email'] ) : '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$local_hours_raw = isset( $_POST['local_hours'] ) ? sanitize_textarea_field( wp_unslash( $_POST['local_hours'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['local_hours'] = function_exists( 'sseo_lines' ) ? implode( "\n", sseo_lines( $local_hours_raw ) ) : $local_hours_raw;
	$settings['local_lat'] = function_exists( 'sseo_local_sanitize_geo' ) ? sseo_local_sanitize_geo( isset( $_POST['local_lat'] ) && is_scalar( $_POST['local_lat'] ) ? wp_unslash( $_POST['local_lat'] ) : '', -90, 90 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$settings['local_lng'] = function_exists( 'sseo_local_sanitize_geo' ) ? sseo_local_sanitize_geo( isset( $_POST['local_lng'] ) && is_scalar( $_POST['local_lng'] ) ? wp_unslash( $_POST['local_lng'] ) : '', -180, 180 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$settings['local_map_url'] = isset( $_POST['local_map_url'] ) ? esc_url_raw( wp_unslash( $_POST['local_map_url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['breadcrumb_separator']  = isset( $_POST['breadcrumb_separator'] ) ? sanitize_text_field( wp_unslash( $_POST['breadcrumb_separator'] ) ) : '›'; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['breadcrumb_home_label'] = isset( $_POST['breadcrumb_home_label'] ) ? sanitize_text_field( wp_unslash( $_POST['breadcrumb_home_label'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['llms_enabled']         = isset( $_POST['llms_enabled'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$settings['llms_include_excerpt'] = isset( $_POST['llms_include_excerpt'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$llms_max_items                   = isset( $_POST['llms_max_items'] ) ? absint( $_POST['llms_max_items'] ) : 100; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$settings['llms_max_items']       = max( 1, min( 1000, $llms_max_items ) );
	$llms_post_types = array();
	if ( isset( $_POST['llms_post_types'] ) && is_array( $_POST['llms_post_types'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$public_post_types = get_post_types( array( 'public' => true ), 'names' );
		foreach ( wp_unslash( $_POST['llms_post_types'] ) as $llms_pt ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			$llms_pt = is_scalar( $llms_pt ) ? sanitize_key( (string) $llms_pt ) : '';
			if ( '' !== $llms_pt && 'attachment' !== $llms_pt && in_array( $llms_pt, $public_post_types, true ) ) {
				$llms_post_types[] = $llms_pt;
			}
		}
	}
	$settings['llms_post_types'] = array_values( array_unique( $llms_post_types ) );
	$llms_taxonomies = array();
	if ( isset( $_POST['llms_taxonomies'] ) && is_array( $_POST['llms_taxonomies'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$public_taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
		foreach ( wp_unslash( $_POST['llms_taxonomies'] ) as $llms_tax ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			$llms_tax = is_scalar( $llms_tax ) ? sanitize_key( (string) $llms_tax ) : '';
			if ( '' !== $llms_tax && 'post_format' !== $llms_tax && in_array( $llms_tax, $public_taxonomies, true ) ) {
				$llms_taxonomies[] = $llms_tax;
			}
		}
	}
	$settings['llms_taxonomies'] = array_values( array_unique( $llms_taxonomies ) );
	$settings['rss_before'] = isset( $_POST['rss_before'] ) ? wp_kses_post( wp_unslash( $_POST['rss_before'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$settings['rss_after']  = isset( $_POST['rss_after'] ) ? wp_kses_post( wp_unslash( $_POST['rss_after'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	if ( current_user_can( 'manage_options' ) ) {
		$min_role_raw          = isset( $_POST['min_role'] ) && is_scalar( $_POST['min_role'] ) ? sanitize_key( wp_unslash( $_POST['min_role'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$settings['min_role']  = in_array( $min_role_raw, array( 'administrator', 'editor', 'author' ), true ) ? $min_role_raw : 'administrator';
	}

	$templates = array();
	if ( isset( $_POST['tpl'] ) && is_array( $_POST['tpl'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		foreach ( wp_unslash( $_POST['tpl'] ) as $pt => $pair ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			$pt = sanitize_key( $pt );
			if ( ! is_array( $pair ) ) {
				continue;
			}
			$templates[ $pt ] = array(
				'title' => isset( $pair['title'] ) ? sanitize_text_field( $pair['title'] ) : '',
				'desc'  => isset( $pair['desc'] ) ? sanitize_text_field( $pair['desc'] ) : '',
			);
		}
	}
	$settings['templates'] = $templates;

	$schema_templates = array();
	if ( isset( $_POST['schema_tpl'] ) && is_array( $_POST['schema_tpl'] ) && function_exists( 'sseo_schema_sanitize_templates' ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$schema_templates = sseo_schema_sanitize_templates( wp_unslash( $_POST['schema_tpl'] ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	}
	$settings['schema_templates'] = $schema_templates;
	update_option( SSEO_OPTION_SETTINGS, $settings );
	return array( 'success', __( 'SoraDigital SEO Optimizer settings saved.', 'soradigital-seo-optimizer' ) );
}

function sseo_settings_tabs_css() {
	return '.sseo-header{display:flex;align-items:center;justify-content:space-between;gap:16px;background:linear-gradient(120deg,#3a5fd9,#4683dc);color:#fff;border-radius:10px;padding:18px 22px;margin:12px 0 20px;box-shadow:0 4px 14px rgba(70,131,220,.25)}'
		. '.sseo-header h1{color:#fff;font-size:22px;font-weight:600;margin:0;padding:0;line-height:1.25}'
		. '.sseo-header .sseo-tagline{margin:3px 0 0;font-size:13px;color:rgba(255,255,255,.82)}'
		. '.sseo-version{background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.35);color:#fff;font-size:12px;font-weight:600;padding:4px 10px;border-radius:999px;white-space:nowrap}'
		. '.sseo-settings-tabs{margin-top:16px}'
		. '.sseo-tabs-nav{display:none}'
		. '.sseo-tabs-js{display:flex;align-items:flex-start;gap:20px}'
		. '.sseo-tabs-js .sseo-tabs-nav{display:flex;flex-direction:column;gap:4px;flex:0 0 auto;min-width:190px;margin:0;padding:0;position:sticky;top:48px}'
		. '.sseo-tab{display:flex;align-items:center;gap:8px;width:100%;padding:10px 12px;margin:0;background:#fff;border:1px solid #e2e4e7;border-radius:8px;color:#1d2327;font-size:13px;font-weight:600;line-height:1.4;text-align:left;cursor:pointer}'
		. '.sseo-tab .dashicons{flex:0 0 auto;color:#646970}'
		. '.sseo-tab:hover{background:#eef4fd;border-color:#b9d2f2}'
		. '.sseo-tab:focus{outline:2px solid #4683dc;outline-offset:1px}'
		. '.sseo-tab.is-active{background:#2f6fd0;border-color:#2f6fd0;color:#fff}'
		. '.sseo-tab.is-active .dashicons{color:#fff}'
		. '.sseo-tabs-panels{flex:1 1 auto;min-width:0;background:#fff;border:1px solid #e2e4e7;border-radius:10px;box-shadow:0 1px 3px rgba(16,24,40,.06);padding:20px 22px}'
		. '.sseo-tabs-js .sseo-tab-panel{display:none}'
		. '.sseo-tabs-js .sseo-tab-panel.is-active{display:block}'
		. '.sseo-tab-panel>h2:first-child{margin-top:12px}'
		. '.sseo-tab-panel td>label:has(>input[type="checkbox"]){display:inline-flex;align-items:flex-start;gap:6px}'
		. '.sseo-save-bar{margin-top:14px;padding-top:14px;border-top:1px solid #e2e4e7}'
		. '.sseo-stat-cards{display:flex;flex-wrap:nowrap;gap:14px;margin:14px 0}'
		. '.sseo-stat-card{flex:1 1 0;min-width:0;background:#fff;border:1px solid #e2e4e7;border-top:3px solid #4683dc;border-radius:10px;box-shadow:0 1px 3px rgba(16,24,40,.06);padding:16px 18px}'
		. '.sseo-stat-label{color:#646970;font-size:12px;overflow-wrap:break-word}'
		. '.sseo-stat-value{font-size:24px;font-weight:700;line-height:1.15;margin-top:2px;color:#1d2327;overflow-wrap:break-word}'
		. '.sseo-stat-value.sseo-stat-ok{color:#00a32a}'
		. '.sseo-stat-value.sseo-stat-bad{color:#d63638}'
		. sseo_pagination_css()
		. '@media screen and (max-width:782px){'
		. '.sseo-header{flex-wrap:wrap}'
		. '.sseo-tabs-js{flex-direction:column}'
		. '.sseo-tabs-js .sseo-tabs-nav{flex-direction:row;flex-wrap:wrap;flex:none;width:100%;min-width:0;position:static;padding:0 0 8px}'
		. '.sseo-tab{width:auto}'
		. '.sseo-tabs-panels{width:100%;box-sizing:border-box}'
		. '.sseo-stat-cards{gap:8px}'
		. '.sseo-stat-card{padding:8px 10px}'
		. '.sseo-stat-label{font-size:11px}'
		. '.sseo-stat-value{font-size:15px}'
		. '}';
}

/** Returns the pill pagination styles shared by the 404 log and Content Health lists. */
function sseo_pagination_css() {
	return '.sseo-pagination{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin:12px 0}'
		. '.sseo-pagination .page-numbers{display:inline-block;padding:4px 10px;border:1px solid #dcdcde;border-radius:6px;background:#fff;color:#2f6fd0;text-decoration:none;font-size:13px;line-height:1.4}'
		. '.sseo-pagination a.page-numbers:hover{border-color:#4683dc;color:#4683dc}'
		. '.sseo-pagination .page-numbers.current{background:#2f6fd0;border-color:#2f6fd0;color:#fff;font-weight:600}'
		. '.sseo-pagination .page-numbers.dots{border:none;background:none;color:#646970}';
}

/** Renders the gradient header banner with title, tagline and version pill for tabbed pages. */
function sseo_page_header( $title, $tagline ) {
	echo '<div class="sseo-header"><div><h1>' . esc_html( $title ) . '</h1><p class="sseo-tagline">' . esc_html( $tagline ) . '</p></div><span class="sseo-version">v' . esc_html( SSEO_VERSION ) . '</span></div>';
}

/** Enqueues the vertical tabs style and script on the plugin tabbed admin pages. */
add_action( 'admin_enqueue_scripts', 'sseo_settings_tabs_assets' );
function sseo_settings_tabs_assets( $hook_suffix ) {
	$sseo_tabbed_pages = array(
		'toplevel_page_soradigital-seo-optimizer',
		'soradigital-seo-optimizer_page_soradigital-seo-optimizer-health',
		'soradigital-seo-optimizer_page_soradigital-seo-optimizer-migration',
		'soradigital-seo-optimizer_page_soradigital-seo-optimizer-tools',
	);
	if ( ! in_array( $hook_suffix, $sseo_tabbed_pages, true ) ) {
		return;
	}
	wp_register_style( 'sseo-settings-tabs', false, array(), SSEO_VERSION );
	wp_enqueue_style( 'sseo-settings-tabs' );
	wp_add_inline_style( 'sseo-settings-tabs', sseo_settings_tabs_css() );
	wp_register_script( 'sseo-settings-tabs', false, array(), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-settings-tabs' );
	$js = <<<'JS'
(function () {
	function initTabs(root) {
		var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
		if (!tabs.length) { return; }
		function panelFor(tab) { return document.getElementById(tab.getAttribute('aria-controls')); }
		function activate(tab, focus, updateHash) {
			tabs.forEach(function (t) {
				var on = t === tab;
				t.classList.toggle('is-active', on);
				t.setAttribute('aria-selected', on ? 'true' : 'false');
				t.tabIndex = on ? 0 : -1;
				var panel = panelFor(t);
				if (panel) { panel.classList.toggle('is-active', on); }
			});
			root.querySelectorAll('form').forEach(function (form) {
				var action = form.getAttribute('action') || window.location.pathname + window.location.search;
				form.setAttribute('action', action.split('#')[0] + '#' + tab.id);
			});
			var saveBar = root.querySelector('.sseo-save-bar');
			if (saveBar) {
				var activePanel = panelFor(tab);
				var ownForm = saveBar.closest('form');
				saveBar.style.display = (activePanel && ownForm && ownForm.contains(activePanel)) ? '' : 'none';
			}
			if (updateHash) {
				if (window.history && history.replaceState) {
					history.replaceState(null, '', '#' + tab.id);
				} else {
					window.location.hash = tab.id;
				}
			}
			if (focus) { tab.focus(); }
		}
		root.classList.add('sseo-tabs-js');
		var initial = null;
		if (window.location.hash) {
			var wanted = window.location.hash.slice(1);
			tabs.forEach(function (t) { if (t.id === wanted) { initial = t; } });
		}
		activate(initial || tabs[0], false, false);
		tabs.forEach(function (tab, index) {
			tab.addEventListener('click', function () { activate(tab, false, true); });
			tab.addEventListener('keydown', function (e) {
				var next = null;
				if (e.key === 'ArrowDown' || e.key === 'ArrowRight') { next = tabs[(index + 1) % tabs.length]; }
				else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') { next = tabs[(index - 1 + tabs.length) % tabs.length]; }
				else if (e.key === 'Home') { next = tabs[0]; }
				else if (e.key === 'End') { next = tabs[tabs.length - 1]; }
				if (next) { e.preventDefault(); activate(next, true, true); }
			});
		});
	}
	document.querySelectorAll('.sseo-settings-tabs').forEach(function (root) { initTabs(root); });
})();
JS;
	wp_add_inline_script( 'sseo-settings-tabs', $js );
}

/** Enqueues the pagination style on the Redirect & 404 and Bulk Meta Editor admin pages. */
add_action( 'admin_enqueue_scripts', 'sseo_pagination_assets' );
function sseo_pagination_assets( $hook_suffix ) {
	$sseo_pagination_pages = array(
		'soradigital-seo-optimizer_page_soradigital-seo-optimizer-redirects',
		'soradigital-seo-optimizer_page_soradigital-seo-optimizer-bulk-meta',
	);
	if ( ! in_array( $hook_suffix, $sseo_pagination_pages, true ) ) {
		return;
	}
	wp_register_style( 'sseo-pagination', false, array(), SSEO_VERSION );
	wp_enqueue_style( 'sseo-pagination' );
	wp_add_inline_style( 'sseo-pagination', sseo_pagination_css() );
}

function sseo_render_dashboard() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$notice   = sseo_handle_save_settings();
	if ( null === $notice && function_exists( 'sseo_indexnow_handle_post' ) ) {
		$indexnow_notice = sseo_indexnow_handle_post();
		if ( $indexnow_notice ) {
			$notice = $indexnow_notice;
		}
	}
	if ( null === $notice && function_exists( 'sseo_settings_transfer_handle_import' ) ) {
		$import_notice = sseo_settings_transfer_handle_import();
		if ( $import_notice ) {
			$notice = $import_notice;
		}
	}
	$settings = sseo_settings();

	echo '<div class="wrap">';
	sseo_page_header( 'SoraDigital SEO Optimizer', __( 'Meta, schema, sitemap, indexing and redirects — every feature free.', 'soradigital-seo-optimizer' ) );
	if ( $notice ) {
		$notice_class = ( isset( $notice[0] ) && 'error' === $notice[0] ) ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $notice_class ) . ' is-dismissible"><p>' . esc_html( $notice[1] ) . '</p></div>';
	}

	global $wpdb;
	$idx_tables = sseo_idx_table_names();
	$queue_count = 0;
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $idx_tables['queue'] ) ) === $idx_tables['queue'] ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$queue_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$idx_tables['queue']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	$redir_tables  = sseo_redirects_table_names();
	$redir_count   = 0;
	$log404_count  = 0;
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $redir_tables['redirects'] ) ) === $redir_tables['redirects'] ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$redir_count  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$redir_tables['redirects']} WHERE active = 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$log404_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$redir_tables['log404']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	$head_enabled = sseo_head_enabled();
	$head_state   = $head_enabled ? __( 'ACTIVE', 'soradigital-seo-optimizer' ) : __( 'INACTIVE (another SEO plugin conflict)', 'soradigital-seo-optimizer' );
	$head_class   = $head_enabled ? ' sseo-stat-ok' : ' sseo-stat-bad';

	echo '<div class="sseo-stat-cards">';
	$cards = array(
		__( 'Head Output (meta/OG/schema)', 'soradigital-seo-optimizer' ) => array( $head_state, $head_class ),
		__( 'Active Redirects', 'soradigital-seo-optimizer' )             => array( (string) $redir_count, '' ),
		__( 'Logged 404 Paths', 'soradigital-seo-optimizer' )             => array( (string) $log404_count, '' ),
		__( 'Indexing API Queue', 'soradigital-seo-optimizer' )           => array( (string) $queue_count . ' URL', '' ),
	);
	foreach ( $cards as $label => $card ) {
		echo '<div class="sseo-stat-card"><div class="sseo-stat-label">' . esc_html( $label ) . '</div><div class="sseo-stat-value' . esc_attr( $card[1] ) . '">' . esc_html( $card[0] ) . '</div></div>';
	}
	echo '</div>';

	echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer-wizard' ) ) . '">' . esc_html__( 'Run the Setup Wizard', 'soradigital-seo-optimizer' ) . '</a></p>';

	$sseo_tabs = array(
		'general'  => array( 'dashicons-admin-generic', __( 'General', 'soradigital-seo-optimizer' ) ),
		'local'    => array( 'dashicons-location', __( 'Local SEO', 'soradigital-seo-optimizer' ) ),
		'titles'   => array( 'dashicons-editor-alignleft', __( 'Titles & Templates', 'soradigital-seo-optimizer' ) ),
		'archives' => array( 'dashicons-archive', __( 'Archives & Robots', 'soradigital-seo-optimizer' ) ),
		'schema'   => array( 'dashicons-editor-code', __( 'Schema', 'soradigital-seo-optimizer' ) ),
		'toc'      => array( 'dashicons-list-view', __( 'Table of Contents', 'soradigital-seo-optimizer' ) ),
		'sitemap'  => array( 'dashicons-admin-site', __( 'Sitemap', 'soradigital-seo-optimizer' ) ),
		'feeds'    => array( 'dashicons-rss', __( 'llms.txt & RSS', 'soradigital-seo-optimizer' ) ),
		'hreflang' => array( 'dashicons-translation', __( 'Hreflang', 'soradigital-seo-optimizer' ) ),
		'gsc'      => array( 'dashicons-search', __( 'Search Console', 'soradigital-seo-optimizer' ) ),
		'webmaster' => array( 'dashicons-shield', __( 'Webmaster Tools', 'soradigital-seo-optimizer' ) ),
		'redirect' => array( 'dashicons-randomize', __( 'Redirect', 'soradigital-seo-optimizer' ) ),
		'indexnow' => array( 'dashicons-update', __( 'IndexNow', 'soradigital-seo-optimizer' ) ),
		'tools'    => array( 'dashicons-admin-tools', __( 'Tools', 'soradigital-seo-optimizer' ) ),
	);
	echo '<div class="sseo-settings-tabs" id="sseo-settings-tabs">';
	echo '<div class="sseo-tabs-nav" role="tablist" aria-label="' . esc_attr__( 'Settings', 'soradigital-seo-optimizer' ) . '">';
	$sseo_first_tab = true;
	foreach ( $sseo_tabs as $sseo_tab_slug => $sseo_tab_def ) {
		echo '<button type="button" role="tab" id="sseo-tab-' . esc_attr( $sseo_tab_slug ) . '" aria-controls="sseo-panel-' . esc_attr( $sseo_tab_slug ) . '" aria-selected="' . ( $sseo_first_tab ? 'true' : 'false' ) . '" class="sseo-tab' . ( $sseo_first_tab ? ' is-active' : '' ) . '" data-sseo-tab="' . esc_attr( $sseo_tab_slug ) . '"><span class="dashicons ' . esc_attr( $sseo_tab_def[0] ) . '" aria-hidden="true"></span>' . esc_html( $sseo_tab_def[1] ) . '</button>';
		$sseo_first_tab = false;
	}
	echo '</div>';
	echo '<div class="sseo-tabs-panels">';
	echo '<form method="post">';
	wp_nonce_field( 'sseo_settings' );
	echo '<input type="hidden" name="sseo_action" value="save_settings">';
	echo '<section role="tabpanel" id="sseo-panel-general" aria-labelledby="sseo-tab-general" class="sseo-tab-panel is-active">';
	echo '<h2>' . esc_html__( 'Global Settings', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<table class="form-table">';
	echo '<tr><th><label for="sseo_sep">' . esc_html__( 'Title Separator', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_sep" type="text" name="title_separator" size="4" value="' . esc_attr( $settings['title_separator'] ) . '"> <span style="color:#666;">' . esc_html__( 'Used by the %sep% variable.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_org">' . esc_html__( 'Organization Name', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_org" type="text" name="org_name" class="regular-text" value="' . esc_attr( $settings['org_name'] ) . '"> <span style="color:#666;">' . esc_html__( 'For the Organization schema. Empty = site name.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_logo">' . esc_html__( 'Organization Logo URL', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_logo" type="url" name="org_logo" class="large-text" value="' . esc_attr( $settings['org_logo'] ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_sameas">' . esc_html__( 'Social Media (sameAs)', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_sameas" name="org_sameas" rows="4" class="large-text" placeholder="https://facebook.com/brand&#10;https://instagram.com/brand">' . esc_textarea( $settings['org_sameas'] ) . '</textarea><p style="color:#666;">' . esc_html__( 'One URL per line.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_tw">' . esc_html__( 'Twitter/X Username', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_tw" type="text" name="twitter_username" class="regular-text" value="' . esc_attr( $settings['twitter_username'] ) . '" placeholder="@brand"></td></tr>';
	echo '<tr><th><label for="sseo_ogimg">' . esc_html__( 'Default OG Image', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_ogimg" type="url" name="default_og_image" class="large-text" value="' . esc_attr( $settings['default_og_image'] ) . '"> <span style="color:#666;">' . esc_html__( 'The final fallback of the Open Graph image chain.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th>' . esc_html__( 'Auto Alt Text', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="auto_alt_on_upload" value="1"' . checked( true, ! empty( $settings['auto_alt_on_upload'] ), false ) . '> ' . esc_html__( 'Auto-generate alt text on upload', 'soradigital-seo-optimizer' ) . '</label><p style="color:#666;">' . esc_html__( 'When a new image is uploaded without alt text, it is generated from the attachment title or file name. Existing images can be filled in bulk from Content Health → Images Without Alt Text.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<tr><th><label for="sseo_min_role">' . esc_html__( 'Minimum Role', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sseo_min_role" name="min_role">';
		foreach ( array( 'administrator' => __( 'Administrator', 'soradigital-seo-optimizer' ), 'editor' => __( 'Editor', 'soradigital-seo-optimizer' ), 'author' => __( 'Author', 'soradigital-seo-optimizer' ) ) as $role_key => $role_label ) {
			echo '<option value="' . esc_attr( $role_key ) . '"' . selected( $settings['min_role'], $role_key, false ) . '>' . esc_html( $role_label ) . '</option>';
		}
		echo '</select><p style="color:#666;">' . esc_html__( 'The lowest role that can open and save these plugin settings. Only administrators can change this option.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	}
	echo '</table>';
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-local" aria-labelledby="sseo-tab-local" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( 'Local SEO', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . esc_html__( 'Your business profile for local search. When a name and address are filled in, a LocalBusiness schema node is added to the site-wide @graph next to the Organization node.', 'soradigital-seo-optimizer' ) . '</p>';
	if ( function_exists( 'sseo_local_render_fields' ) ) {
		sseo_local_render_fields( $settings );
	}
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-titles" aria-labelledby="sseo-tab-titles" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( 'Homepage & Archives', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . esc_html__( 'Titles & descriptions for non-singular pages. Variables: %site% %sitename% %tagline% %sitedesc% %sep% %term% %taxonomy% %term_description% %author% %name% %posttype% %page% %search_query% %currentyear%. Per term, these can be overridden on the category/tag/taxonomy edit screen. Search pages are noindex by default (switch on the Archives & Robots tab); 404 pages are always noindex.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<table class="form-table">';
	echo '<tr><th><label for="sseo_home_title">' . esc_html__( 'Homepage Title', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_home_title" type="text" name="home_title" class="large-text" value="' . esc_attr( $settings['home_title'] ) . '" placeholder="' . esc_attr__( '(site name + tagline)', 'soradigital-seo-optimizer' ) . '"> <span style="color:#666;">' . esc_html__( 'Empty = site name + separator + tagline.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_home_desc">' . esc_html__( 'Homepage Description', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_home_desc" name="home_description" rows="2" class="large-text" placeholder="(tagline)">' . esc_textarea( $settings['home_description'] ) . '</textarea><p style="color:#666;">' . esc_html__( 'Empty = site tagline. Never uses a post excerpt.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_arch_title">' . esc_html__( 'Archive Title Template', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_arch_title" type="text" name="archive_title" class="large-text" value="' . esc_attr( $settings['archive_title'] ) . '" placeholder="%term% — %site%"> <span style="color:#666;">' . esc_html__( 'For category/tag/taxonomy, author, and post type archives. %term% = the archive subject name.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_arch_desc">' . esc_html__( 'Archive Description Template', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_arch_desc" name="archive_description" rows="2" class="large-text">' . esc_textarea( $settings['archive_description'] ) . '</textarea><p style="color:#666;">' . esc_html__( 'Empty = term description (term archives only).', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_title_404">' . esc_html__( '404 Title Template', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_title_404" type="text" name="title_404" class="large-text" value="' . esc_attr( $settings['title_404'] ) . '" placeholder="' . esc_attr__( '404 %sep% %sitename%', 'soradigital-seo-optimizer' ) . '"> <span style="color:#666;">' . esc_html__( 'Empty = the built-in 404 title.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_title_search">' . esc_html__( 'Search Title Template', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_title_search" type="text" name="title_search" class="large-text" value="' . esc_attr( $settings['title_search'] ) . '" placeholder="' . esc_attr__( 'Search results: %search_query%', 'soradigital-seo-optimizer' ) . '"> <span style="color:#666;">' . esc_html__( 'Empty = the built-in search title.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '</table>';

	echo '<h2>' . esc_html__( 'Templates per Post Type', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . wp_kses_post( sprintf( __( 'Variables: %%title%% %%sitename%% %%sep%% %%excerpt%% %%category%% %%tag%% %%author%% %%name%% %%date%% %%page%% %%currentyear%% %%sitedesc%%. Leave empty to use the defaults (<code>%1$s</code> / <code>%2$s</code>).', 'soradigital-seo-optimizer' ), esc_html( sseo_default_template_title() ), esc_html( sseo_default_template_desc() ) ) ) . '</p>';
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:980px;"><thead><tr><th>' . esc_html__( 'Post Type', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Title Template', 'soradigital-seo-optimizer' ) . '</th><th>' . esc_html__( 'Description Template', 'soradigital-seo-optimizer' ) . '</th></tr></thead><tbody>';
	$types = get_post_types( array( 'public' => true ), 'objects' );
	foreach ( $types as $pt ) {
		$tpl = isset( $settings['templates'][ $pt->name ] ) ? $settings['templates'][ $pt->name ] : array( 'title' => '', 'desc' => '' );
		echo '<tr><td>' . esc_html( $pt->label ) . ' (<code>' . esc_html( $pt->name ) . '</code>)</td>';
		echo '<td><input type="text" class="large-text" name="tpl[' . esc_attr( $pt->name ) . '][title]" value="' . esc_attr( $tpl['title'] ) . '" placeholder="' . esc_attr( sseo_default_template_title() ) . '"></td>';
		echo '<td><input type="text" class="large-text" name="tpl[' . esc_attr( $pt->name ) . '][desc]" value="' . esc_attr( $tpl['desc'] ) . '" placeholder="' . esc_attr( sseo_default_template_desc() ) . '"></td></tr>';
	}
	echo '</tbody></table></div>';

	echo '<h2>' . esc_html__( 'Breadcrumbs', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . wp_kses_post( __( 'Show a breadcrumb trail with the <code>[sseo_breadcrumb]</code> shortcode or the Breadcrumb block. It uses the same trail as the BreadcrumbList schema and stays hidden on the homepage.', 'soradigital-seo-optimizer' ) ) . '</p>';
	echo '<table class="form-table">';
	echo '<tr><th><label for="sseo_bc_sep">' . esc_html__( 'Breadcrumb Separator', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_bc_sep" type="text" name="breadcrumb_separator" size="4" value="' . esc_attr( $settings['breadcrumb_separator'] ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_bc_home">' . esc_html__( 'Breadcrumb Home Label', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_bc_home" type="text" name="breadcrumb_home_label" class="regular-text" value="' . esc_attr( $settings['breadcrumb_home_label'] ) . '" placeholder="' . esc_attr__( '(site name)', 'soradigital-seo-optimizer' ) . '"> <span style="color:#666;">' . esc_html__( 'Empty = the site name, as in the schema trail.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '</table>';
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-archives" aria-labelledby="sseo-tab-archives" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( 'Archives & Robots', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . esc_html__( 'Indexing switches, advanced robots directives, and per-archive controls.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<table class="form-table">';
	echo '<tr><th>' . esc_html__( 'Noindex Search Results', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="noindex_search" value="1"' . checked( true, ! empty( $settings['noindex_search'] ), false ) . '> ' . esc_html__( 'Keep search result pages out of the index', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th>' . esc_html__( 'Noindex Subpages', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="noindex_subpages" value="1"' . checked( true, ! empty( $settings['noindex_subpages'] ), false ) . '> ' . esc_html__( 'Noindex paginated archive pages (/page/2 and beyond)', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th>' . esc_html__( 'Noindex Password-Protected', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="noindex_password" value="1"' . checked( true, ! empty( $settings['noindex_password'] ), false ) . '> ' . esc_html__( 'Noindex posts and pages protected by a password', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th>' . esc_html__( 'Noindex Paginated Single Pages', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="noindex_paginated_single" value="1"' . checked( true, ! empty( $settings['noindex_paginated_single'] ), false ) . '> ' . esc_html__( 'Noindex continuation pages of paginated posts', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th>' . esc_html__( 'Disable Date Archives', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="disable_date_archives" value="1"' . checked( true, ! empty( $settings['disable_date_archives'] ), false ) . '> ' . esc_html__( 'Redirect date archives to the homepage (301)', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th>' . esc_html__( 'Disable Author Archives', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="disable_author_archives" value="1"' . checked( true, ! empty( $settings['disable_author_archives'] ), false ) . '> ' . esc_html__( 'Redirect author archives to the homepage (301)', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th><label for="sseo_rsnippet">' . esc_html__( 'Max Snippet', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_rsnippet" type="number" name="robots_max_snippet" min="-1" step="1" class="small-text" value="' . esc_attr( (string) (int) $settings['robots_max_snippet'] ) . '"><p style="color:#666;">' . esc_html__( 'Advanced robots directive max-snippet for all pages. -1 = no directive. Can be overridden per post in the meta box.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_rvideo">' . esc_html__( 'Max Video Preview', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_rvideo" type="number" name="robots_max_video_preview" min="-1" step="1" class="small-text" value="' . esc_attr( (string) (int) $settings['robots_max_video_preview'] ) . '"><p style="color:#666;">' . esc_html__( 'Advanced robots directive max-video-preview (seconds). -1 = no directive.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_rimage">' . esc_html__( 'Max Image Preview', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sseo_rimage" name="robots_max_image_preview">';
	echo '<option value=""' . selected( '', $settings['robots_max_image_preview'], false ) . '>' . esc_html__( 'No directive', 'soradigital-seo-optimizer' ) . '</option>';
	foreach ( array( 'none' => __( 'None', 'soradigital-seo-optimizer' ), 'standard' => __( 'Standard', 'soradigital-seo-optimizer' ), 'large' => __( 'Large', 'soradigital-seo-optimizer' ) ) as $img_value => $img_label ) {
		echo '<option value="' . esc_attr( $img_value ) . '"' . selected( $img_value, $settings['robots_max_image_preview'], false ) . '>' . esc_html( $img_label ) . '</option>';
	}
	echo '</select><p style="color:#666;">' . esc_html__( 'Advanced robots directive max-image-preview.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '</table>';

	echo '<h3>' . esc_html__( 'Per-Taxonomy Archives', 'soradigital-seo-optimizer' ) . '</h3>';
	echo '<p style="color:#666;">' . esc_html__( 'Title and description templates, robots flags, and the archive schema switch for each taxonomy. Empty templates fall back to the global archive templates (Titles & Templates tab); a per-term override on the term edit screen still wins.', 'soradigital-seo-optimizer' ) . '</p>';
	$sseo_taxonomies = function_exists( 'get_taxonomies' ) ? get_taxonomies( array( 'public' => true ), 'objects' ) : array();
	$sseo_flag_labels = array( 'noindex' => 'Noindex', 'nofollow' => 'Nofollow', 'noarchive' => 'Noarchive', 'nosnippet' => 'Nosnippet', 'noimageindex' => 'Noimageindex' );
	foreach ( $sseo_taxonomies as $sseo_tax ) {
		$sseo_tax_slug  = $sseo_tax->name;
		$sseo_tax_title = isset( $settings['tax_title'][ $sseo_tax_slug ] ) ? (string) $settings['tax_title'][ $sseo_tax_slug ] : '';
		$sseo_tax_desc  = isset( $settings['tax_description'][ $sseo_tax_slug ] ) ? (string) $settings['tax_description'][ $sseo_tax_slug ] : '';
		$sseo_tax_flags = function_exists( 'sseo_parse_robots' ) ? sseo_parse_robots( isset( $settings['tax_robots'][ $sseo_tax_slug ] ) ? (string) $settings['tax_robots'][ $sseo_tax_slug ] : '' ) : array();
		$sseo_tax_off   = isset( $settings['tax_schema_off'] ) && is_array( $settings['tax_schema_off'] ) && in_array( $sseo_tax_slug, $settings['tax_schema_off'], true );
		echo '<h4>' . esc_html( $sseo_tax->label ) . ' (<code>' . esc_html( $sseo_tax_slug ) . '</code>)</h4>';
		echo '<table class="form-table">';
		echo '<tr><th><label for="sseo_tax_title_' . esc_attr( $sseo_tax_slug ) . '">' . esc_html__( 'Title Template', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_tax_title_' . esc_attr( $sseo_tax_slug ) . '" type="text" name="tax_title[' . esc_attr( $sseo_tax_slug ) . ']" class="large-text" value="' . esc_attr( $sseo_tax_title ) . '" placeholder="' . esc_attr( $settings['archive_title'] ) . '"></td></tr>';
		echo '<tr><th><label for="sseo_tax_desc_' . esc_attr( $sseo_tax_slug ) . '">' . esc_html__( 'Description Template', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_tax_desc_' . esc_attr( $sseo_tax_slug ) . '" name="tax_description[' . esc_attr( $sseo_tax_slug ) . ']" rows="2" class="large-text">' . esc_textarea( $sseo_tax_desc ) . '</textarea></td></tr>';
		echo '<tr><th>' . esc_html__( 'Robots', 'soradigital-seo-optimizer' ) . '</th><td>';
		foreach ( $sseo_flag_labels as $flag => $label ) {
			echo '<label style="display:inline-flex;align-items:center;gap:6px;margin:0 16px 6px 0;"><input type="checkbox" name="tax_robots[' . esc_attr( $sseo_tax_slug ) . '][]" value="' . esc_attr( $flag ) . '"' . checked( true, in_array( $flag, $sseo_tax_flags, true ), false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</td></tr>';
		echo '<tr><th>' . esc_html__( 'Archive Schema', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="tax_schema_off[]" value="' . esc_attr( $sseo_tax_slug ) . '"' . checked( true, $sseo_tax_off, false ) . '> ' . esc_html__( 'Disable archive schema for this taxonomy', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
		echo '</table>';
	}

	echo '<h3>' . esc_html__( 'Author Archives', 'soradigital-seo-optimizer' ) . '</h3>';
	echo '<table class="form-table">';
	echo '<tr><th><label for="sseo_author_title">' . esc_html__( 'Title Template', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_author_title" type="text" name="author_title" class="large-text" value="' . esc_attr( $settings['author_title'] ) . '" placeholder="' . esc_attr( $settings['archive_title'] ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_author_desc">' . esc_html__( 'Description Template', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_author_desc" name="author_description" rows="2" class="large-text">' . esc_textarea( $settings['author_description'] ) . '</textarea></td></tr>';
	echo '<tr><th>' . esc_html__( 'Robots', 'soradigital-seo-optimizer' ) . '</th><td>';
	$sseo_author_flags = function_exists( 'sseo_parse_robots' ) ? sseo_parse_robots( (string) $settings['author_robots'] ) : array();
	foreach ( $sseo_flag_labels as $flag => $label ) {
		echo '<label style="display:inline-flex;align-items:center;gap:6px;margin:0 16px 6px 0;"><input type="checkbox" name="author_robots[]" value="' . esc_attr( $flag ) . '"' . checked( true, in_array( $flag, $sseo_author_flags, true ), false ) . '> ' . esc_html( $label ) . '</label>';
	}
	echo '</td></tr>';
	echo '</table>';
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-schema" aria-labelledby="sseo-tab-schema" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( 'Schema Templates', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . esc_html__( 'The default schema type for each post type, used when a post has no schema type of its own — its fields are then filled automatically from the post, exactly like a manual choice with empty fields. A per-post choice in the Schema meta box always wins over these templates.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<table class="form-table">';
	$schema_tpl_types = function_exists( 'sseo_schema_builder_types' ) ? sseo_schema_builder_types() : array();
	$schema_tpl_saved = isset( $settings['schema_templates'] ) && is_array( $settings['schema_templates'] ) ? $settings['schema_templates'] : array();
	foreach ( $types as $pt ) {
		$current_tpl = isset( $schema_tpl_saved[ $pt->name ] ) ? $schema_tpl_saved[ $pt->name ] : '';
		echo '<tr><th>' . esc_html( $pt->label ) . ' (<code>' . esc_html( $pt->name ) . '</code>)</th><td><select name="schema_tpl[' . esc_attr( $pt->name ) . ']">';
		echo '<option value=""' . selected( '', $current_tpl, false ) . '>' . esc_html__( 'No template', 'soradigital-seo-optimizer' ) . '</option>';
		foreach ( $schema_tpl_types as $tpl_slug => $tpl_def ) {
			$tpl_suffix = isset( $tpl_def['status'] ) && function_exists( 'sseo_schema_status_suffix' ) ? sseo_schema_status_suffix( $tpl_def['status'] ) : '';
			echo '<option value="' . esc_attr( $tpl_slug ) . '"' . selected( $tpl_slug, $current_tpl, false ) . '>' . esc_html( $tpl_def['label'] . $tpl_suffix ) . '</option>';
		}
		echo '</select></td></tr>';
	}
	echo '</table>';
	if ( function_exists( 'sseo_schema_rich_results_url' ) ) {
		echo '<p><a class="button" href="' . esc_url( sseo_schema_rich_results_url( home_url( '/' ) ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Test Homepage in Google Rich Results Test', 'soradigital-seo-optimizer' ) . '</a> <span style="color:#666;">' . esc_html__( 'Opens Google\'s Rich Results Test for your homepage in a new tab. Each post\'s Schema meta box has the same check for that post\'s own URL.', 'soradigital-seo-optimizer' ) . '</span></p>';
	}
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-toc" aria-labelledby="sseo-tab-toc" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( 'Table of Contents (TOC)', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . wp_kses_post( __( 'The TOC is built automatically from the content subheadings (only appears when there are at least 2 subheadings). It can be overridden per post in the SoraDigital SEO Optimizer meta box. Manual insertion: the <code>[sora_toc]</code> shortcode, the TOC button in the editor, or the "Table of Contents (TOC)" block — its presence disables auto-insertion for that post to avoid duplicates.', 'soradigital-seo-optimizer' ) ) . '</p>';
	if ( ! empty( $settings['toc_enabled'] ) && function_exists( 'sseo_toc_existing_sample' ) ) {
		$toc_sample = sseo_toc_existing_sample( 10 );
		if ( $toc_sample['found'] > 0 ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( 'Warning: %1$d of the %2$d most recent published posts already contain a hardcoded table of contents in their content. The automatic TOC is skipped for those posts so it never appears twice — if the whole site uses hardcoded TOCs, consider turning the automatic TOC off.', 'soradigital-seo-optimizer' ), $toc_sample['found'], $toc_sample['scanned'] ) ) . '</p></div>';
		}
	}
	echo '<table class="form-table">';
	echo '<tr><th>' . esc_html__( 'Enable TOC', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="toc_enabled" value="1"' . checked( true, ! empty( $settings['toc_enabled'] ), false ) . '> ' . esc_html__( 'Show the automatic table of contents', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th><label for="sseo_toc_title">' . esc_html__( 'TOC Title', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_toc_title" type="text" name="toc_title" class="regular-text" value="' . esc_attr( $settings['toc_title'] ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_toc_depth">' . esc_html__( 'Depth', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sseo_toc_depth" name="toc_max_depth"><option value="2"' . selected( 2, (int) $settings['toc_max_depth'], false ) . '>' . esc_html__( 'H2 only', 'soradigital-seo-optimizer' ) . '</option><option value="3"' . selected( 3, (int) $settings['toc_max_depth'], false ) . '>H2 + H3</option></select></td></tr>';
	echo '<tr><th><label for="sseo_toc_pos">' . esc_html__( 'Auto-Insert Position', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sseo_toc_pos" name="toc_position">';
	foreach ( array( 'top' => __( 'Top of content', 'soradigital-seo-optimizer' ), 'before_heading' => __( 'Before the first subheading', 'soradigital-seo-optimizer' ), 'after_paragraph' => __( 'After the first paragraph', 'soradigital-seo-optimizer' ), 'manual' => __( 'Manual only (shortcode / block)', 'soradigital-seo-optimizer' ) ) as $pos_value => $pos_label ) {
		echo '<option value="' . esc_attr( $pos_value ) . '"' . selected( $pos_value, $settings['toc_position'], false ) . '>' . esc_html( $pos_label ) . '</option>';
	}
	echo '</select></td></tr>';
	echo '<tr><th>' . esc_html__( 'Numbering', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="toc_numbering" value="1"' . checked( true, ! empty( $settings['toc_numbering'] ), false ) . '> ' . esc_html__( 'Add numbers (1., 1.1., 2., etc.)', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th>' . esc_html__( 'Collapsible', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="toc_collapse" value="1"' . checked( true, ! empty( $settings['toc_collapse'] ), false ) . '> ' . esc_html__( 'Wrap in a fold (click the title to open/close)', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '</table>';
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-sitemap" aria-labelledby="sseo-tab-sitemap" class="sseo-tab-panel">';
	echo '<h2>Sitemap</h2>';
	echo '<table class="form-table">';
	echo '<tr><th>' . esc_html__( 'WordPress Core Sitemap', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="sitemap_disable_core" value="1"' . checked( true, ! empty( $settings['sitemap_disable_core'] ), false ) . '> ' . esc_html__( 'Disable the WordPress core sitemap', 'soradigital-seo-optimizer' ) . '</label><p style="color:#666;">' . wp_kses_post( __( 'When active, the built-in WordPress <code>/wp-sitemap.xml</code> generator is disabled and requests to it (including its sub-sitemaps) are 301-redirected to SoraDigital SEO Optimizer\'s <code>/sitemap.xml</code>, so two sitemaps never compete. Applies only while there is no other SEO plugin conflict.', 'soradigital-seo-optimizer' ) ) . '</p></td></tr>';
	echo '<tr><th>' . esc_html__( 'Image Sitemap', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="sitemap_images" value="1"' . checked( true, ! empty( $settings['sitemap_images'] ), false ) . '> ' . esc_html__( 'Include images in the post sitemap', 'soradigital-seo-optimizer' ) . '</label><p style="color:#666;">' . wp_kses_post( __( 'When active, each post URL in the sitemap includes <code>&lt;image:image&gt;</code> for the featured image and the images in the article body (max 20 per post, duplicates removed), complete with the image title from the alt text when available — helping images get indexed too.', 'soradigital-seo-optimizer' ) ) . '</p></td></tr>';
	echo '<tr><th>' . esc_html__( 'Taxonomies in Sitemap', 'soradigital-seo-optimizer' ) . '</th><td>';
	$sseo_sm_tax_off = isset( $settings['sitemap_tax_off'] ) && is_array( $settings['sitemap_tax_off'] ) ? $settings['sitemap_tax_off'] : array( 'post_tag' );
	$sseo_sm_taxonomies = function_exists( 'get_taxonomies' ) ? get_taxonomies( array( 'public' => true ), 'objects' ) : array();
	foreach ( $sseo_sm_taxonomies as $sseo_sm_tax ) {
		if ( 'post_format' === $sseo_sm_tax->name ) {
			continue;
		}
		$sseo_sm_tax_on = ! in_array( $sseo_sm_tax->name, $sseo_sm_tax_off, true );
		echo '<label style="display:flex;align-items:flex-start;gap:6px;margin:2px 0;"><input type="checkbox" name="sitemap_tax_on[]" value="' . esc_attr( $sseo_sm_tax->name ) . '"' . checked( true, $sseo_sm_tax_on, false ) . '> ' . esc_html( $sseo_sm_tax->label ) . ' <code>' . esc_html( $sseo_sm_tax->name ) . '</code></label>';
	}
	echo '<p style="color:#666;">' . esc_html__( 'Choose which taxonomy archives get their own sub-sitemap. Tag archives are thin auto-generated listings, so they are excluded by default.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '</table>';
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-feeds" aria-labelledby="sseo-tab-feeds" class="sseo-tab-panel">';
	echo '<h2>llms.txt</h2>';
	echo '<p style="color:#666;">' . wp_kses_post( __( 'A Markdown site map at <code>/llms.txt</code> that helps AI crawlers and answer engines discover your most important content (the llmstxt.org format). It is generated dynamically — no physical file is created — and cached for one hour.', 'soradigital-seo-optimizer' ) ) . '</p>';
	echo '<table class="form-table">';
	echo '<tr><th>' . esc_html__( 'Enable llms.txt', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="llms_enabled" value="1"' . checked( true, ! empty( $settings['llms_enabled'] ), false ) . '> ' . esc_html__( 'Serve /llms.txt', 'soradigital-seo-optimizer' ) . '</label>';
	if ( ! empty( $settings['llms_enabled'] ) ) {
		echo ' <a href="' . esc_url( home_url( '/llms.txt' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View llms.txt', 'soradigital-seo-optimizer' ) . '</a>';
	}
	echo '</td></tr>';
	echo '<tr><th>' . esc_html__( 'Post Types', 'soradigital-seo-optimizer' ) . '</th><td>';
	foreach ( $types as $llms_pt_obj ) {
		if ( 'attachment' === $llms_pt_obj->name ) {
			continue;
		}
		echo '<label style="display:flex;align-items:flex-start;gap:6px;margin:2px 0;"><input type="checkbox" name="llms_post_types[]" value="' . esc_attr( $llms_pt_obj->name ) . '"' . checked( true, in_array( $llms_pt_obj->name, (array) $settings['llms_post_types'], true ), false ) . '> ' . esc_html( $llms_pt_obj->label ) . ' (<code>' . esc_html( $llms_pt_obj->name ) . '</code>)</label>';
	}
	echo '<p style="color:#666;">' . esc_html__( 'One section per post type, newest first. Password-protected and noindex posts are skipped.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th>' . esc_html__( 'Taxonomies', 'soradigital-seo-optimizer' ) . '</th><td>';
	foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $llms_tax_obj ) {
		if ( 'post_format' === $llms_tax_obj->name ) {
			continue;
		}
		echo '<label style="display:flex;align-items:flex-start;gap:6px;margin:2px 0;"><input type="checkbox" name="llms_taxonomies[]" value="' . esc_attr( $llms_tax_obj->name ) . '"' . checked( true, in_array( $llms_tax_obj->name, (array) $settings['llms_taxonomies'], true ), false ) . '> ' . esc_html( $llms_tax_obj->label ) . ' (<code>' . esc_html( $llms_tax_obj->name ) . '</code>)</label>';
	}
	echo '<p style="color:#666;">' . esc_html__( 'One section per taxonomy with its non-empty terms.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_llms_max">' . esc_html__( 'Max Items per Section', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_llms_max" type="number" name="llms_max_items" min="1" max="1000" step="1" class="small-text" value="' . esc_attr( (string) (int) $settings['llms_max_items'] ) . '"></td></tr>';
	echo '<tr><th>' . esc_html__( 'Excerpts', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="llms_include_excerpt" value="1"' . checked( true, ! empty( $settings['llms_include_excerpt'] ), false ) . '> ' . esc_html__( 'Include a short excerpt after each link', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '</table>';

	echo '<h2>' . esc_html__( 'RSS Feed Content', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . wp_kses_post( __( 'Optional content added before and/or after every item in your RSS feeds — for example a link back to the original article, so scraped copies still point home. Variables: <code>%title%</code> (post title), <code>%url%</code> (post URL), <code>%site%</code> (site name). Basic HTML such as links is allowed; plain text is wrapped in a paragraph automatically. Leave both empty to keep feeds unchanged.', 'soradigital-seo-optimizer' ) ) . '</p>';
	echo '<table class="form-table">';
	echo '<tr><th><label for="sseo_rss_before">' . esc_html__( 'Content Before Each Item', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_rss_before" name="rss_before" rows="3" class="large-text">' . esc_textarea( $settings['rss_before'] ) . '</textarea></td></tr>';
	echo '<tr><th><label for="sseo_rss_after">' . esc_html__( 'Content After Each Item', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_rss_after" name="rss_after" rows="3" class="large-text" placeholder="' . esc_attr( 'Read the original at %site%: %url%' ) . '">' . esc_textarea( $settings['rss_after'] ) . '</textarea></td></tr>';
	echo '</table>';
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-hreflang" aria-labelledby="sseo-tab-hreflang" class="sseo-tab-panel">';
	echo '<h2>Hreflang</h2>';
	echo '<p style="color:#666;">' . wp_kses_post( __( 'The <code>&lt;link rel="alternate" hreflang&gt;</code> tags connect the language versions of one content item. Pairs are filled in per post in the SoraDigital SEO Optimizer meta box (Hreflang section): the post\'s own language + up to 3 pairs (a post ID on this site or a raw URL, plus its language code). Tags appear only for published posts that have pairs, and only while SoraDigital SEO Optimizer head output is active.', 'soradigital-seo-optimizer' ) ) . '</p>';
	echo '<table class="form-table">';
	echo '<tr><th>' . esc_html__( 'Enable Hreflang', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="hreflang_enabled" value="1"' . checked( true, ! empty( $settings['hreflang_enabled'] ), false ) . '> ' . esc_html__( 'Output hreflang tags for paired posts', 'soradigital-seo-optimizer' ) . '</label></td></tr>';
	echo '<tr><th><label for="sseo_hf_deflang">' . esc_html__( 'Site Default Language', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_hf_deflang" type="text" name="hreflang_default_lang" size="8" value="' . esc_attr( $settings['hreflang_default_lang'] ) . '"> <span style="color:#666;">' . wp_kses_post( __( 'Language code (e.g. <code>id</code>). Used as the default post language in the meta box and as the x-default reference. Invalid values are stored as <code>id</code>.', 'soradigital-seo-optimizer' ) ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_hf_xdef">x-default</label></th><td><select id="sseo_hf_xdef" name="hreflang_xdefault">';
	foreach ( array( 'default' => __( 'Default-language version (self/pair)', 'soradigital-seo-optimizer' ), 'home' => __( 'Homepage URL', 'soradigital-seo-optimizer' ), 'off' => __( 'Off (no x-default)', 'soradigital-seo-optimizer' ) ) as $xdef_value => $xdef_label ) {
		echo '<option value="' . esc_attr( $xdef_value ) . '"' . selected( $xdef_value, $settings['hreflang_xdefault'], false ) . '>' . esc_html( $xdef_label ) . '</option>';
	}
	echo '</select><p style="color:#666;">' . esc_html__( 'A pointer for visitors whose language matches none of the versions. The default-language mode only appears when that version is included in the post\'s pairs.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '</table>';
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-gsc" aria-labelledby="sseo-tab-gsc" class="sseo-tab-panel">';
	echo '<h2>Search Console</h2>';
	echo '<p style="color:#666;">' . wp_kses_post( __( 'Search performance statistics (clicks, impressions, CTR, position) from the official Search Console API, shown in the <strong>Search Console</strong> submenu and in each article\'s editor panel. This module <strong>uses the same service account key</strong> as the Indexing API module — no new key. The selected project\'s service account must be a user/owner of this property in Search Console. Google data is delayed by about 3 days and cached for 12 hours.', 'soradigital-seo-optimizer' ) ) . '</p>';
	echo '<table class="form-table">';
	$gsc_guess = function_exists( 'sseo_gsc_property_guess' ) ? sseo_gsc_property_guess( home_url( '/' ) ) : '';
	echo '<tr><th><label for="sseo_gsc_property">' . esc_html__( 'GSC Property', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_gsc_property" type="text" name="gsc_property" class="large-text" value="' . esc_attr( $settings['gsc_property'] ) . '" placeholder="' . esc_attr( $gsc_guess ) . '"> <span style="color:#666;">' . sprintf( __( 'The URL-prefix format exactly as registered in Search Console (e.g. <code>https://www.example.com/</code>) or the domain format <code>sc-domain:example.com</code>. Empty = guessed from the site URL (<code>%s</code>).', 'soradigital-seo-optimizer' ), esc_html( $gsc_guess ) ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_gsc_project">Project (Service Account)</label></th><td><select id="sseo_gsc_project" name="gsc_project">';
	$gsc_keys = function_exists( 'sseo_idx_get_keys' ) ? sseo_idx_get_keys() : array();
	echo '<option value=""' . selected( '', $settings['gsc_project'], false ) . '>' . esc_html__( 'Automatic — first active key', 'soradigital-seo-optimizer' ) . '</option>';
	foreach ( $gsc_keys as $gsc_key ) {
		echo '<option value="' . esc_attr( $gsc_key['id'] ) . '"' . selected( $gsc_key['id'], $settings['gsc_project'], false ) . '>' . esc_html( $gsc_key['project_id'] . ' — ' . $gsc_key['client_email'] ) . '</option>';
	}
	echo '</select>';
	if ( empty( $gsc_keys ) ) {
		echo ' <span style="color:#666;">' . wp_kses_post( __( 'No project registered yet — add a service account JSON in the <strong>Indexing API</strong> submenu first.', 'soradigital-seo-optimizer' ) ) . '</span>';
	}
	echo '</td></tr>';
	echo '<tr><th><label for="sseo_gsc_days">' . esc_html__( 'Data Range', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sseo_gsc_days" name="gsc_days">';
	foreach ( array( 7 => __( '7 days', 'soradigital-seo-optimizer' ), 28 => __( '28 days', 'soradigital-seo-optimizer' ), 90 => __( '90 days', 'soradigital-seo-optimizer' ) ) as $gsc_day_value => $gsc_day_label ) {
		echo '<option value="' . esc_attr( (string) $gsc_day_value ) . '"' . selected( $gsc_day_value, (int) $settings['gsc_days'], false ) . '>' . esc_html( $gsc_day_label ) . '</option>';
	}
	echo '</select> <span style="color:#666;">' . esc_html__( 'The range always ends 3 days before today (Google\'s data delay).', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '</table>';
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-redirect" aria-labelledby="sseo-tab-redirect" class="sseo-tab-panel">';
	echo '<h2>Redirect</h2>';
	echo '<table class="form-table">';
	echo '<tr><th>' . esc_html__( 'Slug Changes', 'soradigital-seo-optimizer' ) . '</th><td><label><input type="checkbox" name="redirect_auto_slug" value="1"' . checked( true, ! empty( $settings['redirect_auto_slug'] ), false ) . '> ' . esc_html__( 'Create an automatic 301 redirect when a slug changes', 'soradigital-seo-optimizer' ) . '</label><p style="color:#666;">' . wp_kses_post( __( 'When a published post/page changes slug, SoraDigital SEO Optimizer creates a 301 rule from the old path to the new one (marked with the <em>automatic</em> origin in the Redirect list) and flattens old exact rules pointing to the old path so no chains form. Manual rules are never overwritten. Wildcard patterns &amp; suggestions from the 404 log are managed in the <strong>Redirect &amp; 404</strong> submenu.', 'soradigital-seo-optimizer' ) ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_log404_limit">' . esc_html__( '404 Log Limit', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_log404_limit" type="number" name="log404_limit" min="0" max="100000" step="1" class="small-text" value="' . esc_attr( (string) (int) $settings['log404_limit'] ) . '"><p style="color:#666;">' . esc_html__( 'Maximum number of rows kept in the 404 log. Set to 0 for no limit. When the limit is exceeded, the rows with the fewest hits and the oldest last-seen time are removed automatically (checked at most once per hour).', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_log404_exclude">' . esc_html__( 'Exclude Paths from 404 Log', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_log404_exclude" name="log404_exclude" rows="4" class="large-text code" placeholder="' . esc_attr( "/old-section/*\n/wp-json/\nxmlrpc" ) . '">' . esc_textarea( (string) $settings['log404_exclude'] ) . '</textarea><p style="color:#666;">' . wp_kses_post( __( 'One pattern per line. A pattern starting with <code>/</code> matches that exact path; a pattern ending with <code>*</code> matches every path with that prefix; any other pattern matches paths containing it (case-insensitive). Matching 404s are not recorded.', 'soradigital-seo-optimizer' ) ) . '</p></td></tr>';
	echo '</table>';

	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-webmaster" aria-labelledby="sseo-tab-webmaster" class="sseo-tab-panel">';
	echo '<h2>' . esc_html__( 'Webmaster Verification', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;">' . esc_html__( 'Site ownership verification codes for webmaster tools. Paste the code itself or the full meta tag — the code is extracted automatically and only the code is stored. Tags are printed in the head of every page while SoraDigital SEO Optimizer head output is active.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<table class="form-table">';
	$verify_fields = array(
		'verify_google'    => array( __( 'Google', 'soradigital-seo-optimizer' ), '<meta name="google-site-verification" content="your-id" />' ),
		'verify_bing'      => array( __( 'Bing', 'soradigital-seo-optimizer' ), '<meta name="msvalidate.01" content="your-id" />' ),
		'verify_baidu'     => array( __( 'Baidu', 'soradigital-seo-optimizer' ), '<meta name="baidu-site-verification" content="your-id" />' ),
		'verify_yandex'    => array( __( 'Yandex', 'soradigital-seo-optimizer' ), '<meta name="yandex-verification" content="your-id" />' ),
		'verify_pinterest' => array( __( 'Pinterest', 'soradigital-seo-optimizer' ), '<meta name="p:domain_verify" content="your-id" />' ),
		'verify_norton'    => array( __( 'Norton Safe Web', 'soradigital-seo-optimizer' ), '<meta name="norton-safeweb-site-verification" content="your-id" />' ),
	);
	foreach ( $verify_fields as $verify_key => $verify_def ) {
		echo '<tr><th><label for="sseo_' . esc_attr( $verify_key ) . '">' . esc_html( $verify_def[0] ) . '</label></th><td><input id="sseo_' . esc_attr( $verify_key ) . '" type="text" name="' . esc_attr( $verify_key ) . '" class="large-text" value="' . esc_attr( $settings[ $verify_key ] ) . '"><p style="color:#666;">' . wp_kses_post( sprintf( __( 'Example tag: <code>%s</code>', 'soradigital-seo-optimizer' ), esc_html( $verify_def[1] ) ) ) . '</p></td></tr>';
	}
	echo '<tr><th><label for="sseo_verify_custom">' . esc_html__( 'Custom Meta Tags', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_verify_custom" name="verify_custom" rows="4" class="large-text code" placeholder="' . esc_attr( '<meta name="example-verification" content="your-id" />' ) . '">' . esc_textarea( $settings['verify_custom'] ) . '</textarea><p style="color:#666;">' . esc_html__( 'One meta tag per line, for services not listed above. Only the name/property and content values are read and reprinted — raw HTML is never output.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '</table>';
	echo '</section>';
	echo '<p class="sseo-save-bar"><button class="button button-primary" type="submit">' . esc_html__( 'Save Settings', 'soradigital-seo-optimizer' ) . '</button></p></form>';

	echo '<section role="tabpanel" id="sseo-panel-indexnow" aria-labelledby="sseo-tab-indexnow" class="sseo-tab-panel">';
	if ( function_exists( 'sseo_indexnow_render_section' ) ) {
		sseo_indexnow_render_section();
	}
	echo '</section>';

	echo '<section role="tabpanel" id="sseo-panel-tools" aria-labelledby="sseo-tab-tools" class="sseo-tab-panel">';
	if ( function_exists( 'sseo_settings_transfer_render_section' ) ) {
		sseo_settings_transfer_render_section();
	}
	echo '</section>';

	echo '</div>';
	echo '</div>';
	echo '</div>';
}
