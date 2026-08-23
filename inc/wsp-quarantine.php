<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Quarantine {

	const META_KEY = '_wsp_quarantined_at';

	/**
	 * @param int $attachment_id
	 * @return bool
	 */
	public function quarantine_file( $attachment_id ) {

		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
			return false;
		}

		if ( $this->is_quarantined( $attachment_id ) ) {
			return true;
		}

		update_post_meta( $attachment_id, self::META_KEY, current_time( 'timestamp' ) );

		return true;
	}
	/**
	 * @param int $attachment_id
	 * @return bool
	 */
	public function restore_file( $attachment_id ) {

		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id ) {
			return false;
		}

		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		$file_path = get_attached_file( $attachment_id );
		$file_size = 0;

		if ( $wp_filesystem && $file_path && $wp_filesystem->exists( $file_path ) ) {
			$file_size = (int) $wp_filesystem->size( $file_path );
		}

		$removed = (bool) delete_post_meta( $attachment_id, self::META_KEY );

		if ( $removed ) {
			$logger = new WSP_Logger();
			$logger->log( $file_path, $file_size, 'restored' );
		}

		return $removed;
	}

    /**
     * @param array $attachment_ids
     * @return array 
     */
    public function restore_files( $attachment_ids ) {

        $results = array();

        if ( ! is_array( $attachment_ids ) ) {
            return $results;
        }

        foreach ( $attachment_ids as $attachment_id ) {
            $attachment_id             = absint( $attachment_id );
            $results[ $attachment_id ] = $this->restore_file( $attachment_id );
        }

        return $results;
    }
	/**
	 * @param int $attachment_id
	 * @return bool
	 */
	public function is_quarantined( $attachment_id ) {
		$value = get_post_meta( $attachment_id, self::META_KEY, true );
		return ! empty( $value );
	}

	/**
	 * @return array 
	 */
	public function get_quarantined_files() {

		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => -1,
			'meta_key'       => self::META_KEY,
			'meta_compare'   => 'EXISTS',
		);

		$query = new WP_Query( $args );

		return $query->posts;
	}

	/**
	 * @return array
	 */
	public function get_expired_files() {

		$quarantine_days = $this->get_quarantine_days();
		$quarantined      = $this->get_quarantined_files();
		$expired          = array();

		foreach ( $quarantined as $attachment ) {

			$quarantined_at = (int) get_post_meta( $attachment->ID, self::META_KEY, true );
			$days_passed    = ( current_time( 'timestamp' ) - $quarantined_at ) / DAY_IN_SECONDS;

			if ( $days_passed >= $quarantine_days ) {
				$expired[] = $attachment;
			}
		}

		return $expired;
	}

	/**
	 * @return int
	 */
	private function get_quarantine_days() {

		$settings = get_option( 'wsp_settings' );

		if ( isset( $settings['quarantine_days'] ) ) {
			return absint( $settings['quarantine_days'] );
		}

		return 7;
	}

	/**
	 * @return array 
	 */
	public function permanently_delete_expired_files() {

		$expired = $this->get_expired_files();
		$cleaner = new WSP_Cleaner();
		$results = array();

		foreach ( $expired as $attachment ) {
			$results[ $attachment->ID ] = $cleaner->force_delete( $attachment->ID );
		}

		return $results;
	}
}