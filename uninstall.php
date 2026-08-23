<?php 

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$table_name = $wpdb->prefix . 'wsp_logs';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table_name is built from $wpdb->prefix, not user input.
$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );

delete_option( 'wsp_settings' );
delete_option( 'wsp_version' );


$timestamp = wp_next_scheduled( 'wsp_scheduled_scan_event' );
if ( $timestamp ) {
	wp_unschedule_event( $timestamp, 'wsp_scheduled_scan_event' );
}

