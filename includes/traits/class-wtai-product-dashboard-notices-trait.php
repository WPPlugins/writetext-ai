<?php
/**
 * Product dashboard notice and banner actions.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

trait WTAI_Product_Dashboard_Notices_Trait {
	/**
	 * Show v2 popup banner ajax.
	 */
	public function show_v2_popup_banner_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$v2_popup_banner_html   = '';
		$banner_type            = '';
		$account_credit_details = array();

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-banner-popup-nonce' ) ) {
			$v2_popup_banner_html = '';

			if ( wtai_should_welcome_v2_be_displayed() ) {
				ob_start();
				require WTAI_ABSPATH . 'templates/admin/v2-banners/welcome-v2.php';
				$v2_popup_banner_html = ob_get_clean();

				$banner_type = 'welcome-v2';
			} else {
				$free_to_premium_flag = apply_filters( 'wtai_get_free_to_premium_flag', false );
				$v2_new_install_flag  = get_option( 'wtai_v2_new_install_flag', '0' );

				if ( $free_to_premium_flag ) {
					ob_start();
					require WTAI_ABSPATH . 'templates/admin/v2-banners/free-to-premium.php';
					$v2_popup_banner_html = ob_get_clean();

					$banner_type = 'free-to-premium';
				} else {
					$free_premium_credits = isset( $account_credit_details['free_premium_credits'] ) ? $account_credit_details['free_premium_credits'] : false;

					if ( $free_premium_credits || '1' === $v2_new_install_flag ) {
						ob_start();
						require WTAI_ABSPATH . 'templates/admin/v2-banners/free-to-freemium.php';
						$v2_popup_banner_html = ob_get_clean();

						$banner_type = 'free-to-freemium';
					}
				}
			}
		}

		wp_send_json(
			array(
				'v2_popup_banner_html'   => $v2_popup_banner_html,
				'banner_type'            => $banner_type,
				'account_credit_details' => $account_credit_details,
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Show WTAI popup banners ajax.
	 */
	public function show_popup_banners_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$free_premium_popup_html = '';
		$v2_popup_banner_html    = '';
		$banner_type             = '';
		$account_credit_details  = array();
		$is_premium              = '0';
		$is_token_expired        = '0';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-banner-popup-nonce' ) ) {
			$account_credit_details = wtai_get_account_credit_details( true, 'show_popup_banners_ajax' );
			$is_premium             = $account_credit_details['is_premium'];
			$is_premium             = $is_premium ? '1' : '0';

			$banner_data = wtai_get_tier_banner_html( $account_credit_details );

			$banner_type          = $banner_data['banner_type'];
			$v2_popup_banner_html = $banner_data['banner_html'];

			$is_token_expired = wtai_is_token_expired() ? '1' : '0';

			if ( '' === $v2_popup_banner_html && wtai_should_welcome_v2_be_displayed() ) {
				ob_start();
				require WTAI_ABSPATH . 'templates/admin/v2-banners/welcome-v2.php';
				$v2_popup_banner_html = ob_get_clean();

				$banner_type = 'welcome-v2';
			}
		}

		wp_send_json(
			array(
				'free_premium_popup_html'    => $free_premium_popup_html,
				'v2_popup_banner_html'       => $v2_popup_banner_html,
				'banner_type'                => $banner_type,
				'account_credit_details'     => $account_credit_details,
				'is_premium'                 => $is_premium,
				'is_token_expired'           => $is_token_expired,
				'redirect_url_expired_token' => admin_url( 'admin.php?page=write-text-ai' ),
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Close v2 popup banner ajax.
	 */
	public function close_v2_popup_banner_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$api_results = array();
		$success     = 0;

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-banner-popup-nonce' ) ) {
			$banner_type = isset( $_REQUEST['banner_type'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['banner_type'] ) ) : '';

			$set_welcome_banner = false;
			if ( 'welcome-v2' === $banner_type ) {
				$set_welcome_banner = true;
				$success            = 1;
			} elseif ( 'free-to-premium' === $banner_type ) {
				$api_results = apply_filters( 'wtai_set_free_to_premium_flag', array() );
			} elseif ( 'free-to-freemium' === $banner_type ) {
				$api_results = apply_filters( 'wtai_record_freemium_seen_api', array() );
			} else {
				$api_results = apply_filters( 'wtai_set_tier_flag', array(), $banner_type );
			}

			if ( $api_results && 200 === intval( $api_results['http_header'] ) ) {
				$set_welcome_banner = true;
				$success            = 1;
			}

			if ( $set_welcome_banner ) {
				$current_version = wtai_get_version( true );

				$current_version_array = explode( '.', $current_version );
				$current_version       = $current_version_array[0] . '.' . $current_version_array[1];
				$current_version_slug  = str_replace( '.', '_', $current_version );

				update_option( 'wtai_welcome_v2_seen', '1' );
				update_option( 'wtai_plugin_updated_flag_' . $current_version_slug, '1' );
				update_option( 'wtai_plugin_updated_flag', '1' );
			}
		}

		wp_send_json(
			array(
				'success'     => $success,
				'api_results' => $api_results,
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * V2 popup placeholder.
	 */
	public function v2_popup_placeholder() {
		$nonce = wp_create_nonce( 'wtai-banner-popup-nonce' );

		echo '<div class="wtai-v2-popup-placeholder" style="display: none;" data-nonce="' . esc_attr( $nonce ) . '" ></div>';
	}

	/**
	 * Close submit review notice ajax callback.
	 */
	public function close_submit_review_notice() {
		define( 'WTAI_DOING_AJAX', true );

		$message = '';
		$success = 0;
		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-send-review-notice-nonce' ) ) {
			$user_id = get_current_user_id();

			if ( $user_id ) {
				wtai_update_user_meta( $user_id, 'wtai_submit_review_notice_dismissed', '1' );
			}

			$success = 1;
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		wp_send_json(
			array(
				'success' => $success,
				'message' => $message,
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}
}
