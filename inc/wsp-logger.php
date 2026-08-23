<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Logger {
	public function get_logs( $limit = 50 ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'wsp_logs';
		$limit      = absint( $limit );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table_name is built from $wpdb->prefix, not user input.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table_name} ORDER BY created_at DESC LIMIT %d",
				$limit
			)
		);

		return $results ? $results : array();
	}

	public function clear_logs() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'wsp_logs';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table_name is built from $wpdb->prefix, not user input.
		$result = $wpdb->query( "TRUNCATE TABLE {$table_name}" );

		return false !== $result;
	}
}