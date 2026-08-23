<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Activator {

	public static function activate() {

		self::create_log_table();
		self::set_default_options();
		self::schedule_cron_event();

		flush_rewrite_rules();
	}

	private static function create_log_table() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'wsp_logs';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			file_path VARCHAR(500) NOT NULL,
			file_size BIGINT(20) UNSIGNED DEFAULT 0,
			action VARCHAR(20) NOT NULL,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	private static function set_default_options() {

		$default_settings = array(
			'scan_frequency'   => 'weekly',
			'quarantine_days'  => 7,
			'auto_delete'      => false,
			'excluded_folders' => array(),
		);

		add_option( 'wsp_settings', $default_settings );
		add_option( 'wsp_version', WSP_VERSION );
	}

	// cron schedule for scan events
    private static function schedule_cron_event() {
        if ( ! wp_next_scheduled( 'wsp_scheduled_scan_event' ) ) {
            wp_schedule_event( time(), 'weekly', 'wsp_scheduled_scan_event' );
        }

        if ( ! wp_next_scheduled( 'wsp_quarantine_cleanup_event' ) ) {
            wp_schedule_event( time(), 'daily', 'wsp_quarantine_cleanup_event' );
        }
    }
}