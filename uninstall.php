<?php
/**
 * Uninstall cleanup.
 *
 * @package Oli_Ajax_Search
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$tables = array(
	$wpdb->prefix . 'oli_as_docs',
	$wpdb->prefix . 'oli_as_inv',
	$wpdb->prefix . 'oli_as_terms',
	$wpdb->prefix . 'oli_as_stats',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

delete_option( 'oli_as_settings' );
delete_option( 'oli_as_db_version' );
delete_option( 'oli_as_index_status' );
delete_option( 'oli_as_cache_ver' );
delete_option( 'oli_as_last_scheduled_rebuild' );
delete_option( 'oli_as_data_version' );
delete_option( 'oli_as_plugin_version' );
delete_transient( 'oli_as_wpml_icl_table' );
delete_transient( 'oli_as_wpml_keep_ids' );

wp_clear_scheduled_hook( 'oli_as_cron_maintenance' );
wp_clear_scheduled_hook( 'oli_as_index_batch' );
