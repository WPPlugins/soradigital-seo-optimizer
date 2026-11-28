<?php
/** Uninstall cleanup: removes plugin options, transients, cron hooks, custom tables and post meta. */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$options = array(
	'sseo_settings',
	'sseo_idx_keys',
	'sseo_idx_settings',
	'sseo_migration_log',
	'sseo_gsc_cache',
	'sseo_gsc_history',
	'sseo_indexnow_log',
	'sseo_htaccess_backup',
);
foreach ( $options as $opt ) {
	delete_option( $opt );
}

$transients = array( 'sseo_health_scan', 'sseo_llms_cache' );
foreach ( $transients as $t ) {
	delete_transient( $t );
}
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_sseo\\_idx\\_%' OR option_name LIKE '\\_transient\\_timeout\\_sseo\\_idx\\_%' OR option_name LIKE '\\_transient\\_sseo\\_sent\\_%' OR option_name LIKE '\\_transient\\_timeout\\_sseo\\_sent\\_%' OR option_name LIKE '\\_transient\\_sseo\\_gsc\\_%' OR option_name LIKE '\\_transient\\_timeout\\_sseo\\_gsc\\_%'" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
);

wp_clear_scheduled_hook( 'sseo_idx_process_queue_event' );

wp_clear_scheduled_hook( 'sseo_gsc_snapshot_event' );

$tables = array(
	$wpdb->prefix . 'sseo_redirects',
	$wpdb->prefix . 'sseo_404_log',
	$wpdb->prefix . 'sseo_idx_log',
	$wpdb->prefix . 'sseo_idx_queue',
);
foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_sseo\\_%'" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
);
