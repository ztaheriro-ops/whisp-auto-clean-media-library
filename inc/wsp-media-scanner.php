<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Media_Scanner {

	protected $usage_detector;

	public function __construct() {
		$this->usage_detector = new WSP_Usage_Detector();
	}

	/**
	 * @return array 
	 */
	public function get_all_attachments() {

		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		);

		$query = new WP_Query( $args );

		return $query->posts;
	}

	/**
	 * @return array
	 */
	public function scan() {

		$attachments    = $this->get_all_attachments();
		$unused_files   = array();

		foreach ( $attachments as $attachment ) {

			$is_used = $this->usage_detector->is_file_used( $attachment->ID );

			if ( ! $is_used ) {
				$unused_files[] = array(
					'id'         => $attachment->ID,
					'title'      => $attachment->post_title,
					'file_path'  => get_attached_file( $attachment->ID ),
					'file_url'   => wp_get_attachment_url( $attachment->ID ),
					'mime_type'  => $attachment->post_mime_type,
					'file_size'  => $this->get_file_size( $attachment->ID ),
					'uploaded_at' => $attachment->post_date,
				);
			}
		}

		return $unused_files;
	}
	
	/**
	 * @param int $attachment_id
	 * @return int
	 */
	private function get_file_size( $attachment_id ) {

		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		$file_path = get_attached_file( $attachment_id );

		if ( ! $wp_filesystem || ! $file_path || ! $wp_filesystem->exists( $file_path ) ) {
			return 0;
		}

		return (int) $wp_filesystem->size( $file_path );
	}
}