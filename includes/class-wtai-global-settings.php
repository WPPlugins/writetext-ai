<?php
/**
 * Minimal global settings class for WTAI.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Global settings class.
 */
class WTAI_Global_Settings extends WTAI_Init {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->define_vars();
		$this->init_hooks();
	}

	/**
	 * Define variables.
	 */
	public function define_vars() {
	}

	/**
	 * Initialize hooks.
	 */
	public function init_hooks() {
		add_filter( 'wtai_global_settings', array( $this, 'get_global_settings' ), 10 );
		add_action( 'wp_ajax_wtai_save_minimal_settings', array( $this, 'save_minimal_settings_ajax' ) );
	}

	/**
	 * Save the minimal settings.
	 */
	public function save_settings() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST['wtai_settings_wpnonce'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$nonce = sanitize_text_field( wp_unslash( $_POST['wtai_settings_wpnonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'wtai_settings' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$new_auto_transfer_user = isset( $_POST['wtai_auto_transfer_user'] ) ? absint( wp_unslash( $_POST['wtai_auto_transfer_user'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$redirect_page = isset( $_POST['wtai_redirect_page'] ) ? sanitize_key( wp_unslash( $_POST['wtai_redirect_page'] ) ) : 'write-text-ai-settings';

		if ( ! in_array( $redirect_page, array( 'write-text-ai', 'write-text-ai-settings' ), true ) ) {
			$redirect_page = 'write-text-ai-settings';
		}

		$this->save_authorized_rest_user( $new_auto_transfer_user );

		wp_safe_redirect( admin_url( 'admin.php?page=' . $redirect_page ) );
		exit;
	}

	/**
	 * Save the authorized REST user and regenerate the API key if needed.
	 *
	 * @param int $new_auto_transfer_user User ID to authorize.
	 * @return bool|WP_Error True when the user and REST API key were saved, or an error on failure.
	 */
	private function save_authorized_rest_user( $new_auto_transfer_user ) {
		$new_auto_transfer_user = absint( $new_auto_transfer_user );
		if ( $new_auto_transfer_user <= 0 ) {
			return new WP_Error( 'wtai_invalid_user', __( 'Please select a valid user account.', 'writetext-ai' ) );
		}

		$previous_user = intval( get_option( 'wtai_auto_transfer_user', 0 ) );
		$rest_key_id   = wtai_get_rest_current_token_id();

		// Regenerate when the authorized user changes or the current key was revoked or removed.
		if ( $previous_user !== $new_auto_transfer_user || $rest_key_id <= 0 ) {
			$rest_nonce  = wp_create_nonce( 'wtai-create-rest-token-nonce' );
			$rest_result = apply_filters(
				'wtai_create_rest_token',
				array(
					'user_id'      => $new_auto_transfer_user,
					'nonce'        => $rest_nonce,
					'force_create' => true,
				)
			);

			if ( is_wp_error( $rest_result ) ) {
				return $rest_result;
			}

			if ( empty( $rest_result['success'] ) || intval( $rest_result['user_id'] ) !== $new_auto_transfer_user ) {
				return new WP_Error( 'wtai_rest_api_key_creation_failed', __( 'Unable to create a WooCommerce REST API key for the selected user. Please try again.', 'writetext-ai' ) );
			}
		}

		// Only change the endpoint's authorized user after its REST API key is ready.
		update_option( 'wtai_auto_transfer_user', $new_auto_transfer_user );

		return true;
	}

	/**
	 * Save minimal settings over AJAX.
	 */
	public function save_minimal_settings_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		if ( ! wtai_current_user_view_writetext_interface() ) {
			wp_send_json_error(
				array(
					'message' => __( 'You are not allowed to perform this action.', 'writetext-ai' ),
				),
				403
			);
		}

		check_ajax_referer( 'wtai_settings', 'wtai_settings_wpnonce' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$new_auto_transfer_user = isset( $_POST['wtai_auto_transfer_user'] ) ? absint( wp_unslash( $_POST['wtai_auto_transfer_user'] ) ) : 0;

		$save_result = $this->save_authorized_rest_user( $new_auto_transfer_user );
		if ( is_wp_error( $save_result ) ) {
			wp_send_json_error(
				array(
					'message' => $save_result->get_error_message(),
				),
				400
			);
		}

		$rest_key_id = wtai_get_rest_current_token_id();

		wp_send_json_success(
			array(
				'message'         => __( 'Settings saved.', 'writetext-ai' ),
				'rest_key_status' => $rest_key_id > 0 ? __( 'Active', 'writetext-ai' ) : __( 'Pending regeneration', 'writetext-ai' ),
			)
		);
	}

	/**
	 * Get global settings value for minimal settings consumers.
	 *
	 * @param string $key_settings Setting key.
	 * @return mixed
	 */
	public function get_global_settings( $key_settings = '' ) {
		if ( ! $key_settings ) {
			return $key_settings;
		}

		if ( 'wtai_auto_transfer_user' === $key_settings ) {
			$value = intval( get_option( 'wtai_auto_transfer_user', 0 ) );
			if ( $value > 0 ) {
				return $value;
			}

			$admin_email = get_option( 'admin_email' );
			$user        = get_user_by( 'email', $admin_email );

			return $user ? intval( $user->ID ) : get_current_user_id();
		}

		return get_option( $key_settings, '' );
	}
}

new WTAI_Global_Settings();
