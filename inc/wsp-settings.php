<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Settings {

	const OPTION_KEY = 'wsp_settings';

	/**
	 * @return array
	 */
	public function get_all() {

		$settings = get_option( self::OPTION_KEY, array() );

		return wp_parse_args( $settings, $this->get_defaults() );
	}

	/**
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public function get( $key, $default = null ) {

		$settings = $this->get_all();

		if ( isset( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}

		return $default;
	}

	/**
	 * @param array $new_settings
	 * @return bool
	 */
	public function update( $new_settings ) {

		if ( ! is_array( $new_settings ) ) {
			return false;
		}

		$sanitized = $this->sanitize( $new_settings );

		return update_option( self::OPTION_KEY, $sanitized );
	}

	/**
	 * @param array $settings
	 * @return array
	 */
	private function sanitize( $settings ) {

		$defaults  = $this->get_defaults();
		$sanitized = array();

		$sanitized['scan_frequency'] = in_array( $settings['scan_frequency'] ?? '', array( 'daily', 'weekly' ), true )
			? $settings['scan_frequency']
			: $defaults['scan_frequency'];

		$sanitized['quarantine_days'] = isset( $settings['quarantine_days'] )
			? max( 1, absint( $settings['quarantine_days'] ) )
			: $defaults['quarantine_days'];

		$sanitized['auto_delete'] = ! empty( $settings['auto_delete'] );

		$sanitized['excluded_folders'] = array();
		if ( ! empty( $settings['excluded_folders'] ) && is_array( $settings['excluded_folders'] ) ) {
			foreach ( $settings['excluded_folders'] as $folder ) {
				$sanitized['excluded_folders'][] = sanitize_text_field( $folder );
			}
		}

		return $sanitized;
	}

	/**
	 * @return array
	 */
	public function get_defaults() {

		return array(
			'scan_frequency'   => 'weekly',
			'quarantine_days'  => 7,
			'auto_delete'      => false,
			'excluded_folders' => array(),
		);
	}
}