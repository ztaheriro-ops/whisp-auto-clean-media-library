<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Deactivator {

	public static function deactivate() {
		self::clear_cron_event();
	}

    private static function clear_cron_event() {

        $scan_timestamp = wp_next_scheduled( 'wsp_scheduled_scan_event' );
        if ( $scan_timestamp ) {
            wp_unschedule_event( $scan_timestamp, 'wsp_scheduled_scan_event' );
        }

        $cleanup_timestamp = wp_next_scheduled( 'wsp_quarantine_cleanup_event' );
        if ( $cleanup_timestamp ) {
            wp_unschedule_event( $cleanup_timestamp, 'wsp_quarantine_cleanup_event' );
        }
    }
}