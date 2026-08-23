<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Cron {

    public function run_scheduled_scan() {

        $settings = new WSP_Settings();

        $scanner = new WSP_Media_Scanner();
        $unused_files = $scanner->scan();

        if ( empty( $unused_files ) ) {
            return;
        }

        if ( ! $settings->get( 'auto_delete', false ) ) {
            return;
        }

        $cleaner = new WSP_Cleaner();

        foreach ( $unused_files as $file ) {
            $cleaner->quarantine_file( $file['id'] );
        }
    }

    // force delete quarantined files 
	public function run_quarantine_cleanup() {

		$quarantine = new WSP_Quarantine();
		$quarantine->permanently_delete_expired_files();
	}
}