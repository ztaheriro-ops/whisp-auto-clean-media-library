<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Usage_Detector {

	/**
	 * @param int $attachment_id
	 * @return bool
	 */
	public function is_file_used( $attachment_id ) {

		if ( $this->is_featured_image( $attachment_id ) ) {
			return true;
		}

		if ( $this->is_used_in_post_content( $attachment_id ) ) {
			return true;
		}

		if ( $this->has_attached_parent( $attachment_id ) ) {
			return true;
		}

		if ( $this->is_used_in_postmeta( $attachment_id ) ) {
			return true;
		}

		if ( $this->is_used_in_site_options( $attachment_id ) ) {
			return true;
		}

		return apply_filters( 'wsp_is_file_used', false, $attachment_id );
	}

	private function is_featured_image( $attachment_id ) {
		global $wpdb;

		$post_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta}
				WHERE meta_key = '_thumbnail_id' AND meta_value = %d
				LIMIT 1",
				$attachment_id
			)
		);

		return ! empty( $post_id );
	}

	private function is_used_in_post_content( $attachment_id ) {
		global $wpdb;

		$file_url = wp_get_attachment_url( $attachment_id );

		if ( ! $file_url ) {
			return false;
		}

		$file_name = basename( $file_url );

		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				WHERE post_status != 'trash'
				AND post_content LIKE %s
				LIMIT 1",
				'%' . $wpdb->esc_like( $file_name ) . '%'
			)
		);

		return ! empty( $found );
	}

	private function has_attached_parent( $attachment_id ) {

		$attachment = get_post( $attachment_id );

		if ( ! $attachment ) {
			return false;
		}

		return $attachment->post_parent > 0;
	}


	private function is_used_in_postmeta( $attachment_id ) {
		global $wpdb;

		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_id FROM {$wpdb->postmeta}
				WHERE meta_value = %d
				OR meta_value LIKE %s
				LIMIT 1",
				$attachment_id,
				'%' . $wpdb->esc_like( 'i:' . $attachment_id . ';' ) . '%'
			)
		);

		return ! empty( $found );
	}


	private function is_used_in_site_options( $attachment_id ) {

		$custom_logo = get_theme_mod( 'custom_logo' );
		if ( $custom_logo && (int) $custom_logo === (int) $attachment_id ) {
			return true;
		}

		$site_icon = get_option( 'site_icon' );
		if ( $site_icon && (int) $site_icon === (int) $attachment_id ) {
			return true;
		}

		$header_image_data = get_theme_mod( 'header_image_data' );
		if ( is_object( $header_image_data ) && isset( $header_image_data->attachment_id ) ) {
			if ( (int) $header_image_data->attachment_id === (int) $attachment_id ) {
				return true;
			}
		}

		return false;
	}
}