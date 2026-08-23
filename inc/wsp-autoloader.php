<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Autoloader {

	private $directories;

	public function __construct() {
		$this->directories = array(
			WSP_PLUGIN_DIR . 'inc/',
			WSP_PLUGIN_DIR . 'admin/',
		);
	}

	// registering autoloader in SPL
	public function register() {
		spl_autoload_register( array( $this, 'autoload' ) );
	}

	/**
	 * @param string $class_name
	 */
	public function autoload( $class_name ) {

		// checking class prefixes
		if ( strpos( $class_name, 'WSP_' ) !== 0 ) {
			return;
		}

		// converting WSP_Media_Scanner -> wsp-media-scanner.php
		$file_name = strtolower( str_replace( '_', '-', $class_name ) ) . '.php';

		foreach ( $this->directories as $directory ) {
			$file_path = $directory . $file_name;

			if ( file_exists( $file_path ) ) {
				require_once $file_path;
				return;
			}
		}
	}
}