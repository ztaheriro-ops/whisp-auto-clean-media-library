<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Plugin {

	private static $instance;
	protected $loader;
	protected $plugin_name = 'whisp-auto-clean-media-library';
	protected $version = WSP_VERSION;

	private function __construct() {
		$this->loader = new WSP_Loader();

		$this->define_admin_hooks();
		$this->define_core_hooks();
	}

	/** singleton
	 * @return WSP_Plugin
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function define_admin_hooks() {
		if ( ! is_admin() ) {
			return;
		}

		$plugin_admin = new WSP_Admin( $this->plugin_name, $this->version );

		$this->loader->add_action('admin_menu', $plugin_admin, 'register_admin_menu');
		$this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
		$this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');

		$this->loader->add_action('wp_ajax_wsp_scan_media', $plugin_admin, 'handle_scan_request');
		$this->loader->add_action('wp_ajax_wsp_delete_files', $plugin_admin, 'handle_delete_request');
        $this->loader->add_action('wp_ajax_wsp_restore_file', $plugin_admin, 'handle_restore_request');
        $this->loader->add_action('wp_ajax_wsp_restore_files', $plugin_admin, 'handle_bulk_restore_request');
        $this->loader->add_action( 'wp_ajax_wsp_force_delete_file', $plugin_admin, 'handle_force_delete_request' );
        $this->loader->add_action( 'wp_ajax_wsp_force_delete_files', $plugin_admin, 'handle_bulk_force_delete_request' );
	}

    private function define_core_hooks() {
        $plugin_cron = new WSP_Cron();

        $this->loader->add_action( 'wsp_scheduled_scan_event', $plugin_cron, 'run_scheduled_scan' );
        $this->loader->add_action( 'wsp_quarantine_cleanup_event', $plugin_cron, 'run_quarantine_cleanup' );
    }

	// running plugin
	public function run() {
		$this->loader->run();
	}

	public function get_plugin_name() {
		return $this->plugin_name;
	}

	public function get_loader() {
		return $this->loader;
	}

	public function get_version() {
		return $this->version;
	}
}