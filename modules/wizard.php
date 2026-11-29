<?php
/** Setup wizard module: a four-step first-run guide (site, features, import, finish). */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSEO_WIZARD_OPTION_DONE', 'sseo_wizard_done' );
define( 'SSEO_WIZARD_TRANSIENT_REDIRECT', 'sseo_wizard_activation_redirect' );
define( 'SSEO_WIZARD_TRANSIENT_IMPORT', 'sseo_wizard_import_result' );

/* Pure helpers. */

/** Returns the selectable site types for step 1. */
function sseo_wizard_site_types() {
	return array(
		'blog'      => __( 'Blog', 'soradigital-seo-optimizer' ),
		'business'  => __( 'Business / Company', 'soradigital-seo-optimizer' ),
		'shop'      => __( 'Online Store', 'soradigital-seo-optimizer' ),
		'publisher' => __( 'Publisher / News', 'soradigital-seo-optimizer' ),
	);
}

/** Returns a one-line hint per site type for step 1. */
function sseo_wizard_site_type_hints() {
	return array(
		'blog'      => __( 'A personal or niche blog with regular articles.', 'soradigital-seo-optimizer' ),
		'business'  => __( 'A company, service or portfolio website.', 'soradigital-seo-optimizer' ),
		'shop'      => __( 'A store selling products online.', 'soradigital-seo-optimizer' ),
		'publisher' => __( 'A news or magazine site that publishes frequently.', 'soradigital-seo-optimizer' ),
	);
}

/** Returns a valid site type, falling back to blog. */
function sseo_wizard_clean_site_type( $raw ) {
	$types = array( 'blog', 'business', 'shop', 'publisher' );
	$type  = is_scalar( $raw ) ? sanitize_key( (string) $raw ) : '';
	return in_array( $type, $types, true ) ? $type : 'blog';
}

/** Returns the wizard feature keys in display order. */
function sseo_wizard_feature_keys() {
	return array( 'sitemap_core', 'sitemap_images', 'sitemap_video', 'sitemap_news', 'toc', 'redirects', 'indexnow', 'hreflang' );
}

/** Returns a label and description per wizard feature for steps 2 and 4. */
function sseo_wizard_feature_labels() {
	return array(
		'sitemap_core'   => array( __( 'Core sitemap', 'soradigital-seo-optimizer' ), __( 'Replace the WordPress core sitemap with the SoraDigital SEO Optimizer sitemap at /sitemap.xml.', 'soradigital-seo-optimizer' ) ),
		'sitemap_images' => array( __( 'Image sitemap', 'soradigital-seo-optimizer' ), __( 'Include featured and in-content images in the post sitemap.', 'soradigital-seo-optimizer' ) ),
		'sitemap_video'  => array( __( 'Video sitemap', 'soradigital-seo-optimizer' ), __( 'List a video sitemap in the sitemap index when posts contain videos.', 'soradigital-seo-optimizer' ) ),
		'sitemap_news'   => array( __( 'News sitemap', 'soradigital-seo-optimizer' ), __( 'List a Google News sitemap (posts from the last 48 hours) in the sitemap index.', 'soradigital-seo-optimizer' ) ),
		'toc'            => array( __( 'Table of contents', 'soradigital-seo-optimizer' ), __( 'Show an automatic table of contents built from post subheadings.', 'soradigital-seo-optimizer' ) ),
		'redirects'      => array( __( 'Smart redirects', 'soradigital-seo-optimizer' ), __( 'Create an automatic 301 redirect when a published slug changes. The redirect manager and 404 log are always available.', 'soradigital-seo-optimizer' ) ),
		'indexnow'       => array( __( 'IndexNow', 'soradigital-seo-optimizer' ), __( 'Notify participating search engines (Bing, Yandex, and others) when a post is published or its slug changes. A key is generated for you.', 'soradigital-seo-optimizer' ) ),
		'hreflang'       => array( __( 'Hreflang', 'soradigital-seo-optimizer' ), __( 'Output hreflang tags for posts that have language pairs set in the meta box.', 'soradigital-seo-optimizer' ) ),
	);
}

/** Returns the sensible feature defaults for a site type. */
function sseo_wizard_feature_defaults( $site_type ) {
	$defaults = array(
		'blog'      => array( 'sitemap_core' => 1, 'sitemap_images' => 1, 'sitemap_video' => 1, 'sitemap_news' => 0, 'toc' => 1, 'redirects' => 1, 'indexnow' => 0, 'hreflang' => 0 ),
		'business'  => array( 'sitemap_core' => 1, 'sitemap_images' => 1, 'sitemap_video' => 1, 'sitemap_news' => 0, 'toc' => 1, 'redirects' => 1, 'indexnow' => 1, 'hreflang' => 0 ),
		'shop'      => array( 'sitemap_core' => 1, 'sitemap_images' => 1, 'sitemap_video' => 1, 'sitemap_news' => 0, 'toc' => 0, 'redirects' => 1, 'indexnow' => 1, 'hreflang' => 0 ),
		'publisher' => array( 'sitemap_core' => 1, 'sitemap_images' => 1, 'sitemap_video' => 1, 'sitemap_news' => 1, 'toc' => 1, 'redirects' => 1, 'indexnow' => 1, 'hreflang' => 0 ),
	);
	return $defaults[ sseo_wizard_clean_site_type( $site_type ) ];
}

/** Maps global settings to wizard feature states. */
function sseo_wizard_features_from_settings( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	return array(
		'sitemap_core'   => ! empty( $settings['sitemap_disable_core'] ) ? 1 : 0,
		'sitemap_images' => ! empty( $settings['sitemap_images'] ) ? 1 : 0,
		'sitemap_video'  => ( ! isset( $settings['sitemap_video'] ) || ! empty( $settings['sitemap_video'] ) ) ? 1 : 0,
		'sitemap_news'   => ( ! isset( $settings['sitemap_news'] ) || ! empty( $settings['sitemap_news'] ) ) ? 1 : 0,
		'toc'            => ! empty( $settings['toc_enabled'] ) ? 1 : 0,
		'redirects'      => ! empty( $settings['redirect_auto_slug'] ) ? 1 : 0,
		'indexnow'       => ! empty( $settings['indexnow_enabled'] ) ? 1 : 0,
		'hreflang'       => ! empty( $settings['hreflang_enabled'] ) ? 1 : 0,
	);
}

/** Chooses step 2 prefill values: current settings on a re-run, site type defaults on a first run. */
function sseo_wizard_features_prefill( $settings, $site_type, $wizard_done ) {
	if ( $wizard_done ) {
		return sseo_wizard_features_from_settings( $settings );
	}
	return sseo_wizard_feature_defaults( $site_type );
}

/** Writes wizard feature states back into a settings array. */
function sseo_wizard_apply_features( $settings, $features ) {
	$settings = is_array( $settings ) ? $settings : array();
	$features = is_array( $features ) ? $features : array();
	$map      = array(
		'sitemap_core'   => 'sitemap_disable_core',
		'sitemap_images' => 'sitemap_images',
		'sitemap_video'  => 'sitemap_video',
		'sitemap_news'   => 'sitemap_news',
		'toc'            => 'toc_enabled',
		'redirects'      => 'redirect_auto_slug',
		'indexnow'       => 'indexnow_enabled',
		'hreflang'       => 'hreflang_enabled',
	);
	foreach ( $map as $feature => $key ) {
		$settings[ $key ] = ! empty( $features[ $feature ] ) ? 1 : 0;
	}
	return $settings;
}

/** Decides whether an activation is a fresh install (no prior settings or version record). */
function sseo_wizard_is_fresh_install( $settings_existed, $db_version_existed ) {
	return ! $settings_existed && ! $db_version_existed;
}

/** Decides whether the one-time post-activation redirect to the wizard should happen. */
function sseo_wizard_redirect_decision( $pending, $done ) {
	return ! empty( $pending ) && empty( $done );
}

/** Summarises step 3 detection into an import state. */
function sseo_wizard_import_state( $conflict_count, $meta_total, $redirect_found ) {
	return ( (int) $conflict_count > 0 || (int) $meta_total > 0 || ! empty( $redirect_found ) ) ? 'available' : 'none';
}

/** Picks step 1 display values: legacy identity fills only fields that are still empty. */
function sseo_wizard_identity_prefill( $settings, $legacy ) {
	$settings = is_array( $settings ) ? $settings : array();
	$legacy   = is_array( $legacy ) ? $legacy : array();
	$values   = array();
	$imported = array();
	foreach ( array( 'org_name', 'org_logo', 'org_sameas' ) as $key ) {
		$current = isset( $settings[ $key ] ) && is_scalar( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
		$old     = isset( $legacy[ $key ] ) && is_scalar( $legacy[ $key ] ) ? (string) $legacy[ $key ] : '';
		if ( '' === trim( $current ) && '' !== trim( $old ) ) {
			$values[ $key ] = $old;
			$imported[]     = $key;
		} else {
			$values[ $key ] = $current;
		}
	}
	return array(
		'values'   => $values,
		'imported' => $imported,
	);
}

/** Clamps a requested wizard step to the valid 1-4 range. */
function sseo_wizard_current_step( $raw ) {
	$step = is_scalar( $raw ) ? (int) $raw : 1;
	return ( $step >= 1 && $step <= 4 ) ? $step : 1;
}

/* WordPress layer: first-run flag and one-time redirect. */

/** Flags a fresh install so the next admin load can offer the wizard once. */
function sseo_wizard_mark_fresh_install() {
	set_transient( SSEO_WIZARD_TRANSIENT_REDIRECT, 1, 300 );
}

add_action( 'admin_init', 'sseo_wizard_maybe_redirect' );
/** Redirects once to the wizard after a fresh-install activation. */
function sseo_wizard_maybe_redirect() {
	if ( ! sseo_wizard_redirect_decision( get_transient( SSEO_WIZARD_TRANSIENT_REDIRECT ), get_option( SSEO_WIZARD_OPTION_DONE, 0 ) ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return;
	}
	if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( isset( $_GET['page'] ) && 'soradigital-seo-optimizer-wizard' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	delete_transient( SSEO_WIZARD_TRANSIENT_REDIRECT );
	wp_safe_redirect( admin_url( 'admin.php?page=soradigital-seo-optimizer-wizard' ) );
	exit;
}

/* WordPress layer: hidden admin page. */

add_action( 'admin_menu', 'sseo_wizard_admin_menu', 30 );
/** Registers the wizard as a hidden page: openable by admins, absent from the menu. */
function sseo_wizard_admin_menu() {
	add_submenu_page(
		null,
		__( 'Setup Wizard — SoraDigital SEO Optimizer', 'soradigital-seo-optimizer' ),
		__( 'Setup Wizard', 'soradigital-seo-optimizer' ),
		sseo_admin_capability(),
		'soradigital-seo-optimizer-wizard',
		'sseo_wizard_render'
	);
}

/** Builds the admin URL for a wizard step. */
function sseo_wizard_url( $step ) {
	return admin_url( 'admin.php?page=soradigital-seo-optimizer-wizard&step=' . sseo_wizard_current_step( $step ) );
}

/** Detects importable data from a previous SEO plugin for step 3. */
function sseo_wizard_import_detection() {
	$conflicts      = function_exists( 'sseo_conflicting_plugins' ) ? sseo_conflicting_plugins() : array();
	$meta_total     = 0;
	$redirect_found = false;
	if ( function_exists( 'sseo_migration_preview' ) ) {
		$preview    = sseo_migration_preview();
		$meta_total = isset( $preview['total'] ) ? (int) $preview['total'] : 0;
	}
	if ( function_exists( 'sseo_migrate_redirect_source_table' ) && function_exists( 'sseo_migration_table_exists' ) ) {
		$redirect_found = sseo_migration_table_exists( sseo_migrate_redirect_source_table() );
	}
	return array(
		'conflicts'      => $conflicts,
		'meta_total'     => $meta_total,
		'redirect_found' => $redirect_found,
		'state'          => sseo_wizard_import_state( count( $conflicts ), $meta_total, $redirect_found ),
	);
}

/** Runs the existing meta, redirect and schema migrations once for step 3. */
function sseo_wizard_run_import() {
	$summary = array(
		'meta_migrated'      => 0,
		'meta_scanned'       => 0,
		'redirects_found'    => false,
		'redirects_inserted' => 0,
		'schema_faq'         => 0,
		'schema_howto'       => 0,
		'schema_types'       => 0,
		'schema_posts'       => 0,
		'robots_removed'     => 0,
		'robots_physical'    => false,
	);
	if ( function_exists( 'sseo_migration_run' ) ) {
		$run                      = sseo_migration_run();
		$summary['meta_migrated'] = (int) $run['migrated'];
		$summary['meta_scanned']  = (int) $run['scanned'];
	}
	if ( function_exists( 'sseo_migration_redirect_run' ) ) {
		$run                         = sseo_migration_redirect_run( false );
		$summary['redirects_found']  = ! empty( $run['found'] );
		$summary['redirects_inserted'] = ! empty( $run['found'] ) ? (int) $run['inserted'] : 0;
	}
	if ( function_exists( 'sseo_migration_schema_run' ) ) {
		$run                   = sseo_migration_schema_run();
		$summary['schema_faq']   = (int) $run['faq_appended'];
		$summary['schema_howto'] = (int) $run['howto_appended'];
		$summary['schema_types'] = (int) $run['type_set'];
		$summary['schema_posts'] = (int) $run['posts'];
	}
	if ( function_exists( 'sseo_migration_robots_run' ) ) {
		$run                       = sseo_migration_robots_run();
		$summary['robots_removed']  = isset( $run['removed'] ) && is_array( $run['removed'] ) ? count( $run['removed'] ) : 0;
		$summary['robots_physical'] = ! empty( $run['physical'] );
	}
	return $summary;
}

add_action( 'admin_init', 'sseo_wizard_handle_post' );
/** Handles wizard form submissions on admin_init, before any output, so redirects work. */
function sseo_wizard_handle_post() {
	if ( ! isset( $_POST['sseo_wizard_action'] ) || ! isset( $_GET['page'] ) || 'soradigital-seo-optimizer-wizard' !== $_GET['page'] || ! current_user_can( sseo_admin_capability() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	check_admin_referer( 'sseo_wizard' );
	$action   = sanitize_text_field( wp_unslash( $_POST['sseo_wizard_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$settings = sseo_settings();

	if ( 'save_site' === $action ) {
		$settings['org_name']   = isset( $_POST['org_name'] ) ? sanitize_text_field( wp_unslash( $_POST['org_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$settings['org_logo']   = isset( $_POST['org_logo'] ) ? esc_url_raw( wp_unslash( $_POST['org_logo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$settings['org_sameas'] = isset( $_POST['org_sameas'] ) ? sanitize_textarea_field( wp_unslash( $_POST['org_sameas'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$settings['site_type']  = sseo_wizard_clean_site_type( isset( $_POST['site_type'] ) ? wp_unslash( $_POST['site_type'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification
		update_option( SSEO_OPTION_SETTINGS, $settings );
		wp_safe_redirect( sseo_wizard_url( 2 ) );
		exit;
	}

	if ( 'save_features' === $action ) {
		$posted   = isset( $_POST['feat'] ) && is_array( $_POST['feat'] ) ? wp_unslash( $_POST['feat'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$features = array();
		foreach ( sseo_wizard_feature_keys() as $key ) {
			$features[ $key ] = isset( $posted[ $key ] ) ? 1 : 0;
		}
		$settings = sseo_wizard_apply_features( $settings, $features );
		if ( ! empty( $settings['indexnow_enabled'] ) && function_exists( 'sseo_indexnow_key_valid' ) && function_exists( 'sseo_indexnow_generate_key' ) && ! sseo_indexnow_key_valid( isset( $settings['indexnow_key'] ) ? $settings['indexnow_key'] : '' ) ) {
			$settings['indexnow_key'] = sseo_indexnow_generate_key();
		}
		update_option( SSEO_OPTION_SETTINGS, $settings );
		wp_safe_redirect( sseo_wizard_url( 3 ) );
		exit;
	}

	if ( 'run_import' === $action ) {
		set_transient( SSEO_WIZARD_TRANSIENT_IMPORT, sseo_wizard_run_import(), 300 );
		wp_safe_redirect( sseo_wizard_url( 3 ) . '&ran=1' );
		exit;
	}

	if ( 'finish' === $action || 'skip' === $action ) {
		update_option( SSEO_WIZARD_OPTION_DONE, 1 );
		delete_transient( SSEO_WIZARD_TRANSIENT_REDIRECT );
		wp_safe_redirect( admin_url( 'admin.php?page=soradigital-seo-optimizer' ) );
		exit;
	}
}

/** Renders the wizard page for the requested step. */
function sseo_wizard_render() {
	if ( ! current_user_can( sseo_admin_capability() ) ) {
		wp_die( esc_html__( 'You do not have access.', 'soradigital-seo-optimizer' ) );
	}
	$step     = sseo_wizard_current_step( isset( $_GET['step'] ) ? sanitize_text_field( wp_unslash( $_GET['step'] ) ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification
	$settings = sseo_settings();
	$done     = (bool) get_option( SSEO_WIZARD_OPTION_DONE, 0 );
	$labels   = array(
		1 => __( 'Site', 'soradigital-seo-optimizer' ),
		2 => __( 'Features', 'soradigital-seo-optimizer' ),
		3 => __( 'Import', 'soradigital-seo-optimizer' ),
		4 => __( 'Finish', 'soradigital-seo-optimizer' ),
	);

	echo '<div class="wrap sseo-wizard-wrap">';
	sseo_page_header( __( 'SoraDigital SEO Optimizer Setup Wizard', 'soradigital-seo-optimizer' ), __( 'Four quick steps to get your site ready.', 'soradigital-seo-optimizer' ) );
	echo '<ol class="sseo-wizard-steps">';
	foreach ( $labels as $n => $label ) {
		$cls = ( $n === $step ) ? ' is-active' : ( $n < $step ? ' is-done' : '' );
		echo '<li class="sseo-wizard-step' . esc_attr( $cls ) . '">' . esc_html( (string) $n . '. ' . $label ) . '</li>';
	}
	echo '</ol>';

	echo '<div class="sseo-wizard-panel">';
	if ( 1 === $step ) {
		sseo_wizard_render_step_site( $settings );
	} elseif ( 2 === $step ) {
		sseo_wizard_render_step_features( $settings, $done );
	} elseif ( 3 === $step ) {
		sseo_wizard_render_step_import();
	} else {
		sseo_wizard_render_step_finish( $settings );
	}
	echo '</div>';

	if ( $step < 4 ) {
		echo '<form method="post" class="sseo-wizard-skip">';
		wp_nonce_field( 'sseo_wizard' );
		echo '<input type="hidden" name="sseo_wizard_action" value="skip">';
		echo '<button class="button-link" type="submit">' . esc_html__( 'Skip the wizard', 'soradigital-seo-optimizer' ) . '</button></form>';
	}
	echo '</div>';
}

/** Renders step 1: organization details and site type. */
function sseo_wizard_render_step_site( $settings ) {
	$types   = sseo_wizard_site_types();
	$hints   = sseo_wizard_site_type_hints();
	$current = sseo_wizard_clean_site_type( isset( $settings['site_type'] ) ? $settings['site_type'] : '' );
	if ( ! isset( $settings['site_type'] ) || '' === (string) $settings['site_type'] ) {
		$current = 'blog';
	}
	$legacy_identity = function_exists( 'sseo_migration_legacy_identity' ) ? sseo_migration_legacy_identity() : array();
	$prefill         = sseo_wizard_identity_prefill( $settings, $legacy_identity );
	echo '<h2>' . esc_html__( 'Your Site', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;max-width:760px;">' . esc_html__( 'Tell SoraDigital SEO Optimizer who publishes this site. The organization name and logo are used in the Organization schema; the site type only chooses sensible defaults for the next step.', 'soradigital-seo-optimizer' ) . '</p>';
	if ( $prefill['imported'] ) {
		echo '<div class="notice notice-info inline" style="max-width:760px;"><p>' . esc_html__( 'Imported from your previous SEO plugin — review and save.', 'soradigital-seo-optimizer' ) . '</p></div>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'sseo_wizard' );
	echo '<input type="hidden" name="sseo_wizard_action" value="save_site">';
	echo '<table class="form-table">';
	echo '<tr><th><label for="sseo_wizard_org">' . esc_html__( 'Organization Name', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_wizard_org" type="text" name="org_name" class="regular-text" value="' . esc_attr( $prefill['values']['org_name'] ) . '"> <span style="color:#666;">' . esc_html__( 'Empty = site name.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_wizard_logo">' . esc_html__( 'Organization Logo URL', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_wizard_logo" type="url" name="org_logo" class="large-text" value="' . esc_attr( $prefill['values']['org_logo'] ) . '"> <button class="button" type="button" id="sseo_wizard_logo_select">' . esc_html__( 'Select from Media Library', 'soradigital-seo-optimizer' ) . '</button></td></tr>';
	echo '<tr><th><label for="sseo_wizard_sameas">' . esc_html__( 'Social Media (sameAs)', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_wizard_sameas" name="org_sameas" rows="3" class="large-text" placeholder="https://facebook.com/brand&#10;https://instagram.com/brand">' . esc_textarea( $prefill['values']['org_sameas'] ) . '</textarea><p style="color:#666;">' . esc_html__( 'One URL per line.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th>' . esc_html__( 'Site Type', 'soradigital-seo-optimizer' ) . '</th><td><div class="sseo-wizard-types">';
	foreach ( $types as $slug => $label ) {
		echo '<label class="sseo-wizard-type-card' . ( $slug === $current ? ' is-selected' : '' ) . '"><input type="radio" name="site_type" value="' . esc_attr( $slug ) . '"' . checked( $slug, $current, false ) . '> <span class="sseo-wizard-type-name">' . esc_html( $label ) . '</span><span class="sseo-wizard-type-hint">' . esc_html( $hints[ $slug ] ) . '</span></label>';
	}
	echo '</div></td></tr>';
	echo '</table>';
	echo '<p><button class="button button-primary" type="submit">' . esc_html__( 'Save & Continue', 'soradigital-seo-optimizer' ) . '</button></p></form>';
}

/** Returns the wizard page styles: header banner, step pills, card panel and type cards. */
function sseo_wizard_css() {
	return '.sseo-wizard-wrap{max-width:880px;box-sizing:border-box}'
		. '.sseo-header{display:flex;align-items:center;justify-content:space-between;gap:16px;background:linear-gradient(120deg,#3a5fd9,#4683dc);color:#fff;border-radius:10px;padding:18px 22px;margin:12px 0 20px;box-shadow:0 4px 14px rgba(70,131,220,.25)}'
		. '.sseo-header h1{color:#fff;font-size:22px;font-weight:600;margin:0;padding:0;line-height:1.25}'
		. '.sseo-header .sseo-tagline{margin:3px 0 0;font-size:13px;color:rgba(255,255,255,.82)}'
		. '.sseo-version{background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.35);color:#fff;font-size:12px;font-weight:600;padding:4px 10px;border-radius:999px;white-space:nowrap}'
		. '.sseo-wizard-steps{display:flex;flex-wrap:wrap;gap:8px;list-style:none;margin:0 0 16px;padding:0}'
		. '.sseo-wizard-step{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border:1px solid #dcdcde;border-radius:999px;background:#fff;color:#646970;font-size:13px;font-weight:600;line-height:1.4}'
		. '.sseo-wizard-step.is-active{background:#2f6fd0;border-color:#2f6fd0;color:#fff}'
		. '.sseo-wizard-step.is-done{border-color:#00a32a;color:#00a32a}'
		. '.sseo-wizard-step.is-done::before{content:"\2713";font-weight:700}'
		. '.sseo-wizard-panel{background:#fff;border:1px solid #e2e4e7;border-radius:10px;box-shadow:0 1px 3px rgba(16,24,40,.06);padding:20px 22px;box-sizing:border-box}'
		. '.sseo-wizard-panel>h2:first-child{margin-top:4px}'
		. '.sseo-wizard-panel .notice{border-radius:8px}'
		. '.sseo-wizard-panel .button{border-radius:999px}'
		. '.sseo-wizard-panel .button{margin-top:8px}'
		. '.sseo-wizard-panel .button-primary{background:#2f6fd0;border-color:#2f6fd0}'
		. '.sseo-wizard-panel .button-primary:hover,.sseo-wizard-panel .button-primary:focus{background:#4683dc;border-color:#4683dc}'
		. '.sseo-wizard-types{display:flex;flex-wrap:wrap;gap:10px}'
		. '.sseo-wizard-type-card{flex:1 1 160px;max-width:100%;border:1px solid #dcdcde;border-radius:10px;padding:12px 14px;background:#fff;cursor:pointer;box-sizing:border-box}'
		. '.sseo-wizard-type-card:hover{border-color:#4683dc;background:#eef4fd}'
		. '.sseo-wizard-type-card.is-selected,.sseo-wizard-type-card:has(>input:checked){border-color:#2f6fd0;background:#eef4fd;box-shadow:inset 0 0 0 1px #2f6fd0}'
		. '.sseo-wizard-type-card input{accent-color:#2f6fd0;margin:0 6px 0 0}'
		. '.sseo-wizard-type-name{font-weight:600;color:#1d2327}'
		. '.sseo-wizard-type-hint{display:block;margin-top:4px;color:#646970;font-size:12px;line-height:1.45}'
		. '.sseo-wizard-skip{margin-top:16px}'
		. 'body.admin_page_soradigital-seo-optimizer-wizard .notice-error{border-radius:10px;box-shadow:0 1px 3px rgba(16,24,40,.06)}'
		. '@media screen and (max-width:782px){.sseo-header{flex-wrap:wrap}.sseo-wizard-panel{padding:16px}.sseo-wizard-type-card{flex-basis:100%}}';
}

/** Enqueues the wizard style, media library and logo picker script on the wizard page. */
add_action( 'admin_enqueue_scripts', 'sseo_wizard_admin_js' );
function sseo_wizard_admin_js( $hook_suffix ) {
	if ( false === strpos( (string) $hook_suffix, 'soradigital-seo-optimizer-wizard' ) ) {
		return;
	}
	wp_register_style( 'sseo-wizard', false, array(), SSEO_VERSION );
	wp_enqueue_style( 'sseo-wizard' );
	wp_add_inline_style( 'sseo-wizard', sseo_wizard_css() );
	if ( function_exists( 'wp_enqueue_media' ) ) {
		wp_enqueue_media();
	}
	wp_register_script( 'sseo-wizard', false, array(), SSEO_VERSION, true );
	wp_enqueue_script( 'sseo-wizard' );
	$js = <<<'JS'
(function () {
	var btn = document.getElementById('sseo_wizard_logo_select');
	if (!btn) { return; }
	btn.addEventListener('click', function (e) {
		e.preventDefault();
		if (!window.wp || !wp.media) { return; }
		var frame = wp.media({ title: __SSEO_WIZARD_MEDIA_TITLE__, multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			document.getElementById('sseo_wizard_logo').value = att.url;
		});
		frame.open();
	});
})();
JS;
	$js = str_replace( '__SSEO_WIZARD_MEDIA_TITLE__', wp_json_encode( __( 'Select a logo', 'soradigital-seo-optimizer' ) ), $js );
	wp_add_inline_script( 'sseo-wizard', $js );
}

/** Renders step 2: feature toggles prefilled from the site type or current settings. */
function sseo_wizard_render_step_features( $settings, $done ) {
	$site_type = sseo_wizard_clean_site_type( isset( $settings['site_type'] ) ? $settings['site_type'] : '' );
	$prefill   = sseo_wizard_features_prefill( $settings, $site_type, $done );
	$labels    = sseo_wizard_feature_labels();
	echo '<h2>' . esc_html__( 'Features', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<p style="color:#666;max-width:760px;">' . esc_html__( 'These defaults follow your site type. Turn anything on or off — every feature can be changed later in Settings.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<form method="post">';
	wp_nonce_field( 'sseo_wizard' );
	echo '<input type="hidden" name="sseo_wizard_action" value="save_features">';
	echo '<table class="form-table">';
	foreach ( sseo_wizard_feature_keys() as $key ) {
		echo '<tr><th>' . esc_html( $labels[ $key ][0] ) . '</th><td><label><input type="checkbox" name="feat[' . esc_attr( $key ) . ']" value="1"' . checked( 1, (int) $prefill[ $key ], false ) . '> ' . esc_html( $labels[ $key ][1] ) . '</label></td></tr>';
	}
	echo '</table>';
	echo '<p><a class="button" href="' . esc_url( sseo_wizard_url( 1 ) ) . '">' . esc_html__( 'Back', 'soradigital-seo-optimizer' ) . '</a> <button class="button button-primary" type="submit">' . esc_html__( 'Save & Continue', 'soradigital-seo-optimizer' ) . '</button></p></form>';
}

/** Renders step 3: one-click import from a previous SEO plugin, when data is detected. */
function sseo_wizard_render_step_import() {
	echo '<h2>' . esc_html__( 'Import from a Previous SEO Plugin', 'soradigital-seo-optimizer' ) . '</h2>';
	$ran = isset( $_GET['ran'] ) && '1' === $_GET['ran']; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $ran ) {
		$summary = get_transient( SSEO_WIZARD_TRANSIENT_IMPORT );
		if ( is_array( $summary ) ) {
			delete_transient( SSEO_WIZARD_TRANSIENT_IMPORT );
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( __( 'Import finished: %1$d posts migrated (of %2$d scanned), %3$d redirects inserted, schema — FAQ appended to %4$d posts, HowTo appended to %5$d posts, primary type set on %6$d posts; robots.txt — %7$d stale sitemap line(s) removed.', 'soradigital-seo-optimizer' ), (int) $summary['meta_migrated'], (int) $summary['meta_scanned'], (int) $summary['redirects_inserted'], (int) $summary['schema_faq'], (int) $summary['schema_howto'], (int) $summary['schema_types'], isset( $summary['robots_removed'] ) ? (int) $summary['robots_removed'] : 0 ) ) . '</p></div>';
		}
	}
	$detection = sseo_wizard_import_detection();
	if ( 'none' === $detection['state'] && ! $ran ) {
		echo '<p style="color:#666;max-width:760px;">' . esc_html__( 'No data from a previous SEO plugin was found — there is nothing to import.', 'soradigital-seo-optimizer' ) . '</p>';
	} elseif ( 'available' === $detection['state'] ) {
		if ( $detection['conflicts'] ) {
			echo '<p style="max-width:760px;">' . esc_html( sprintf( __( 'Another SEO plugin is currently active (%s). Its data can be imported now; deactivate it afterwards so SoraDigital SEO Optimizer head output can take over.', 'soradigital-seo-optimizer' ), implode( ', ', $detection['conflicts'] ) ) ) . '</p>';
		}
		echo '<p style="color:#666;max-width:760px;">' . wp_kses_post( __( 'One click imports post <strong>meta</strong> (SEO title, description, focus keyword, canonical, robots, Open Graph), <strong>redirects</strong> and a subset of <strong>schema</strong> into SoraDigital SEO Optimizer, and cleans stale <code>Sitemap:</code> lines out of robots.txt. Existing SoraDigital SEO Optimizer data is <strong>never overwritten</strong> and the source data is left untouched. Large sites are processed in batches — run it again from the Migration page if counts remain.', 'soradigital-seo-optimizer' ) ) . '</p>';
		echo '<form method="post">';
		wp_nonce_field( 'sseo_wizard' );
		echo '<input type="hidden" name="sseo_wizard_action" value="run_import">';
		echo '<p><button class="button button-primary" type="submit">' . esc_html__( 'Import Now', 'soradigital-seo-optimizer' ) . '</button></p></form>';
		echo '<p style="color:#666;">' . wp_kses_post( sprintf( __( 'Prefer counts and separate controls per section? Open the full <a href="%s">Migration page</a>.', 'soradigital-seo-optimizer' ), esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer-migration' ) ) ) ) . '</p>';
	}
	echo '<p><a class="button" href="' . esc_url( sseo_wizard_url( 2 ) ) . '">' . esc_html__( 'Back', 'soradigital-seo-optimizer' ) . '</a> <a class="button button-primary" href="' . esc_url( sseo_wizard_url( 4 ) ) . '">' . esc_html__( 'Continue', 'soradigital-seo-optimizer' ) . '</a></p>';
}

/** Renders step 4: a summary of the saved choices and optional next steps. */
function sseo_wizard_render_step_finish( $settings ) {
	$types    = sseo_wizard_site_types();
	$type     = sseo_wizard_clean_site_type( isset( $settings['site_type'] ) ? $settings['site_type'] : '' );
	$features = sseo_wizard_features_from_settings( $settings );
	$labels   = sseo_wizard_feature_labels();
	$enabled  = array();
	foreach ( sseo_wizard_feature_keys() as $key ) {
		if ( ! empty( $features[ $key ] ) ) {
			$enabled[] = $labels[ $key ][0];
		}
	}
	echo '<h2>' . esc_html__( 'All Set', 'soradigital-seo-optimizer' ) . '</h2>';
	echo '<div class="sseo-table-wrap"><table class="widefat striped" style="max-width:560px;"><tbody>';
	echo '<tr><td>' . esc_html__( 'Organization Name', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( '' !== (string) $settings['org_name'] ? (string) $settings['org_name'] : get_bloginfo( 'name' ) ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'Site Type', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( $types[ $type ] ) . '</strong></td></tr>';
	echo '<tr><td>' . esc_html__( 'Enabled Features', 'soradigital-seo-optimizer' ) . '</td><td><strong>' . esc_html( $enabled ? implode( ', ', $enabled ) : __( 'None', 'soradigital-seo-optimizer' ) ) . '</strong></td></tr>';
	echo '</tbody></table></div>';
	echo '<p style="color:#666;max-width:760px;">' . esc_html__( 'Everything above can be changed later under SoraDigital SEO Optimizer → Settings. Optional next steps: connect Search Console statistics and the Indexing API — both use your own Google service account keys and can be set up at any time.', 'soradigital-seo-optimizer' ) . '</p>';
	echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer-gsc' ) ) . '">' . esc_html__( 'Open Search Console', 'soradigital-seo-optimizer' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=soradigital-seo-optimizer-indexing' ) ) . '">' . esc_html__( 'Open Indexing API', 'soradigital-seo-optimizer' ) . '</a></p>';
	echo '<form method="post" style="margin-top:14px;">';
	wp_nonce_field( 'sseo_wizard' );
	echo '<input type="hidden" name="sseo_wizard_action" value="finish">';
	echo '<p><a class="button" href="' . esc_url( sseo_wizard_url( 3 ) ) . '">' . esc_html__( 'Back', 'soradigital-seo-optimizer' ) . '</a> <button class="button button-primary" type="submit">' . esc_html__( 'Go to Settings', 'soradigital-seo-optimizer' ) . '</button></p></form>';
}
