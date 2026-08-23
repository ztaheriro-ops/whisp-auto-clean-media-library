<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Cleaner {

	protected $logger;
	protected $quarantine;

	public function __construct() {
		$this->logger     = new WSP_Logger();
		$this->quarantine = new WSP_Quarantine();
	}

	/**
	 * @return WP_Filesystem_Base|false
	 */
	private function get_filesystem() {
		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		return $wp_filesystem;
	}

	/**
	 * @param int $attachment_id
	 * @return bool
	 */
	public function quarantine_file( $attachment_id ) {

		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
			return false;
		}

		$usage_detector = new WSP_Usage_Detector();
		if ( $usage_detector->is_file_used( $attachment_id ) ) {
			return false;
		}

		$quarantined = $this->quarantine->quarantine_file( $attachment_id );

		if ( $quarantined ) {
			$file_size = $this->get_file_size( $attachment_id );
			$file_path = get_attached_file( $attachment_id );

			$this->logger->log( $file_path, $file_size, 'quarantined' );
		}

		return $quarantined;
	}

	/**
	 * @param array $attachment_ids
	 * @return array
	 */
	public function quarantine_files( $attachment_ids ) {

		$results = array();

		if ( ! is_array( $attachment_ids ) ) {
			return $results;
		}

		foreach ( $attachment_ids as $attachment_id ) {
			$attachment_id = absint( $attachment_id );
			$results[ $attachment_id ] = $this->quarantine_file( $attachment_id );
		}

		return $results;
	}

	/**
	 * @param int $attachment_id
	 * @return bool
	 */
	public function force_delete( $attachment_id ) {

		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
			return false;
		}

		$file_path = get_attached_file( $attachment_id );
		$file_size = $this->get_file_size( $attachment_id );

		$deleted = wp_delete_attachment( $attachment_id, true );

		if ( $deleted ) {
			$this->logger->log( $file_path, $file_size, 'deleted' );
			return true;
		}

		return false;
	}

	/**
	 * @param array $attachment_ids
	 * @return array
	 */
	public function force_delete_files( $attachment_ids ) {

		$results = array();

		if ( ! is_array( $attachment_ids ) ) {
			return $results;
		}

		foreach ( $attachment_ids as $attachment_id ) {
			$attachment_id             = absint( $attachment_id );
			$results[ $attachment_id ] = $this->force_delete( $attachment_id );
		}

		return $results;
	}

	/**
	 * @param int $attachment_id
	 * @return int
	 */
	private function get_file_size( $attachment_id ) {

		$file_path  = get_attached_file( $attachment_id );
		$filesystem = $this->get_filesystem();

		if ( ! $filesystem || ! $file_path ) {
			return 0;
		}

		if ( ! $filesystem->exists( $file_path ) ) {
			return 0;
		}

		return (int) $filesystem->size( $file_path );
	}
}