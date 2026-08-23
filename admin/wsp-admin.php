<?php

defined('ABSPATH') || exit('No Access !!!');

class WSP_Admin {

	protected $plugin_name;
	protected $version;

	const NONCE_ACTION = 'wsp_admin_nonce';

	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	// adding menu 
	public function register_admin_menu() {

		add_menu_page(
			__( 'Whisp Media Cleaner', 'whisp-auto-clean-media-library' ),
			__( 'Whisp Cleaner', 'whisp-auto-clean-media-library' ),
			'manage_options',
			'wsp-media-cleaner',
			array( $this, 'render_dashboard_page' ),
			'dashicons-trash',
			80
		);

		add_submenu_page(
			'wsp-media-cleaner',
			__( 'Settings', 'whisp-auto-clean-media-library' ),
			__( 'Settings', 'whisp-auto-clean-media-library' ),
			'manage_options',
			'wsp-media-cleaner-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * @param string $hook
	 */
	public function enqueue_styles( $hook ) {

		if ( ! $this->is_plugin_page( $hook ) ) {
			return;
		}

		wp_enqueue_style(
			'wsp-admin-style',
			WSP_PLUGIN_URL . 'admin/css/wsp-admin.css',
			array(),
			$this->version
		);
	}

	/** 
	 * @param string $hook
	 */
	public function enqueue_scripts( $hook ) {

		if ( ! $this->is_plugin_page( $hook ) ) {
			return;
		}

		wp_enqueue_script(
			'wsp-admin-script',
			WSP_PLUGIN_URL . 'admin/js/wsp-admin.js',
			array( 'jquery' ),
			$this->version,
			true
		);

		wp_localize_script(
			'wsp-admin-script',
			'wspAdminData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
			)
		);
	}

	/**
	 * @param string $hook
	 * @return bool
	 */
	private function is_plugin_page( $hook ) {
		return in_array( $hook, array( 'toplevel_page_wsp-media-cleaner', 'whisp-cleaner_page_wsp-media-cleaner-settings' ), true );
	}

	// rendering the dashboard page
	public function render_dashboard_page() {

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'whisp-auto-clean-media-library' ) );
		}

		require_once WSP_PLUGIN_DIR . 'admin/partials/wsp-admin-dashboard.php';
	}

	// rendering settings page
	public function render_settings_page() {

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'whisp-auto-clean-media-library' ) );
		}

		$this->maybe_save_settings();

		require_once WSP_PLUGIN_DIR . 'admin/partials/wsp-settings-page.php';
	}

	private function maybe_save_settings() {

		if ( ! isset( $_POST['wsp_settings_nonce'] ) ) {
			return;
		}

		// checking nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wsp_settings_nonce'] ) ), 'wsp_save_settings' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'whisp-auto-clean-media-library' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'whisp-auto-clean-media-library' ) );
		}

		$settings = new WSP_Settings();

		$new_settings = array(
			'scan_frequency'   => isset( $_POST['scan_frequency'] ) ? sanitize_text_field( wp_unslash( $_POST['scan_frequency'] ) ) : '',
			'quarantine_days'  => isset( $_POST['quarantine_days'] ) ? absint( $_POST['quarantine_days'] ) : 7,
			'auto_delete'      => isset( $_POST['auto_delete'] ),
			'excluded_folders' => isset( $_POST['excluded_folders'] )
			? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['excluded_folders'] ) )
			: array(),
		);

		$settings->update( $new_settings );

		add_settings_error( 'wsp_settings', 'wsp_settings_saved', __( 'Settings saved successfully.', 'whisp-auto-clean-media-library' ), 'success' );
	}

	// AJAX handler for scanning media library
	public function handle_scan_request() {

		// checking nonce to avoid CSRF attacks
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		// checking user accessibility
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'whisp-auto-clean-media-library' ) ), 403 );
		}

		$scanner = new WSP_Media_Scanner();
		$unused_files = $scanner->scan();

		wp_send_json_success(
			array(
				'files' => $unused_files,
				'count' => count( $unused_files ),
			)
		);
	}

	// AJAX handler for quarantine requests
	public function handle_delete_request() {

		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'whisp-auto-clean-media-library' ) ), 403 );
		}

		if ( empty( $_POST['attachment_ids'] ) || ! is_array( $_POST['attachment_ids'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No files selected.', 'whisp-auto-clean-media-library' ) ), 400 );
		}

		$attachment_ids = array_map( 'absint', wp_unslash( $_POST['attachment_ids'] ) );

		$cleaner = new WSP_Cleaner();
		$results = $cleaner->quarantine_files( $attachment_ids );

		wp_send_json_success(
			array(
				'results' => $results,
			)
		);
	}

	// AJAX handler for restoring files from quarantine
    public function handle_restore_request() {

        check_ajax_referer( self::NONCE_ACTION, 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'whisp-auto-clean-media-library' ) ), 403 );
        }

        if ( empty( $_POST['attachment_id'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No file specified.', 'whisp-auto-clean-media-library' ) ), 400 );
        }

        $attachment_id = absint( $_POST['attachment_id'] );

        $quarantine = new WSP_Quarantine();
        $restored   = $quarantine->restore_file( $attachment_id );

        if ( $restored ) {
            wp_send_json_success();
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to restore file.', 'whisp-auto-clean-media-library' ) ) );
        }
    }

    // AJAX handler for restoring several files
    public function handle_bulk_restore_request() {

        check_ajax_referer( self::NONCE_ACTION, 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'whisp-auto-clean-media-library' ) ), 403 );
        }

        if ( empty( $_POST['attachment_ids'] ) || ! is_array( $_POST['attachment_ids'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No files selected.', 'whisp-auto-clean-media-library' ) ), 400 );
        }

        $attachment_ids = array_map( 'absint', wp_unslash( $_POST['attachment_ids'] ) );

        $quarantine = new WSP_Quarantine();
        $results    = $quarantine->restore_files( $attachment_ids );

        wp_send_json_success(
            array(
                'results' => $results,
            )
        );
    }

    // AJAX handler for force delete request
    public function handle_force_delete_request() {

        check_ajax_referer( self::NONCE_ACTION, 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'whisp-auto-clean-media-library' ) ), 403 );
        }

        if ( empty( $_POST['attachment_id'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No file specified.', 'whisp-auto-clean-media-library' ) ), 400 );
        }

        $attachment_id = absint( $_POST['attachment_id'] );

        $cleaner = new WSP_Cleaner();
        $deleted = $cleaner->force_delete( $attachment_id );

        if ( $deleted ) {
            wp_send_json_success();
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to delete file.', 'whisp-auto-clean-media-library' ) ) );
        }
    }

    // AJAX handler for deleting several files
    public function handle_bulk_force_delete_request() {

        check_ajax_referer( self::NONCE_ACTION, 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'whisp-auto-clean-media-library' ) ), 403 );
        }

        if ( empty( $_POST['attachment_ids'] ) || ! is_array( $_POST['attachment_ids'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No files selected.', 'whisp-auto-clean-media-library' ) ), 400 );
        }

        $attachment_ids = array_map( 'absint', wp_unslash( $_POST['attachment_ids'] ) );

        $cleaner = new WSP_Cleaner();
        $results = $cleaner->force_delete_files( $attachment_ids );

        wp_send_json_success(
            array(
                'results' => $results,
            )
        );
    }
}