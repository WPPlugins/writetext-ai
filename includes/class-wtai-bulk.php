<?php
/**
 * WTA Bulk shared functionality class.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Bulk class.
 */
class WTAI_Bulk extends WTAI_Init {
	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_wtai_reload_bulk_modal', array( $this, 'reload_bulk_modal' ) );
		add_action( 'wp_ajax_wtai_save_bulk_generate_text_field_user_preference', array( $this, 'save_bulk_generate_text_field_user_preference' ) );
		add_action( 'wp_ajax_wtai_save_bulk_transfer_text_field_user_preference', array( $this, 'save_bulk_transfer_text_field_user_preference' ) );
		add_action( 'wp_ajax_wtai_reload_loader_data', array( $this, 'reload_loader_data' ) );
		add_action( 'wp_ajax_wtai_generate_bulk_cancel', array( $this, 'get_generate_bulk_cancel_callback' ) );
		add_action( 'wp_ajax_wtai_transfer_bulk_cancel', array( $this, 'get_transfer_bulk_cancel_callback' ) );

		// Save to global settings.
		add_action( 'wp_ajax_wtai_save_to_global_settings', array( $this, 'save_to_global_settings' ) );

		// Save bulk user preference.
		add_action( 'wp_ajax_wtai_save_bulk_user_preference', array( $this, 'save_bulk_user_preference' ) );
	}

	/**
	 * Reload bulk modal.
	 */
	public function reload_bulk_modal() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		$access                     = 1;
		$bulk_user_preference       = array();
		$product_description_length = array();
		$product_excerpt_length     = array();
		$default_template_ids       = array();
		$auto_transfer_time_label   = '';
		$product_research_enabled   = 'no';
		$include_featured_image     = 'no';
		if ( $is_ajax ) {
			$current_user_id = get_current_user_id();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
				$language   = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$bulk_type  = isset( $_POST['bulk_type'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$reset      = isset( $_POST['reset'] ) ? sanitize_text_field( wp_unslash( $_POST['reset'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$is_ko_only = isset( $_POST['is_ko_only'] ) ? sanitize_text_field( wp_unslash( $_POST['is_ko_only'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$reset      = intval( $reset );
				$is_ko_only = intval( $is_ko_only );

				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				if ( 1 === $reset ) {
					if ( 'product' === $record_type ) {
						$bulk_options_defaults = wtai_get_product_bulk_generate_default_settings();
					} elseif ( 'category' === $record_type ) {
						$bulk_options_defaults = wtai_get_category_bulk_generate_default_settings();
					}

					wtai_update_product_bulk_generate_user_preference( $bulk_options_defaults, $is_ko_only, $bulk_type, true, $record_type );

					if ( 'product' === $record_type ) {
						wtai_update_user_meta( $current_user_id, 'wtai_bulk_generate_text_field_user_preference', '' );
					} elseif ( 'category' === $record_type ) {
						wtai_update_user_meta( $current_user_id, 'wtai_bulk_generate_category_text_field_user_preference', '' );
					}

					// Update the product research enabled.
					$product_research_enabled = apply_filters( 'wtai_global_settings', 'wtai_enable_product_research' );
					wtai_set_product_research_user_preference( $product_research_enabled );

					if ( 'product' === $record_type ) {
						$product_attr_all_selected = $bulk_options_defaults['product_attr_all_selected'];

						$featured_image_selected = 0;
						if ( in_array( 'wtai-featured-product-image', $product_attr_all_selected, true ) ) {
							$featured_image_selected = 1;
						}

						// Update the include featured image in generation.
						wtai_update_user_meta( $current_user_id, 'wtai_include_featured_image_in_generation', $featured_image_selected );

						// Update product attribute user preference.
						$current_language_code = wtai_get_current_language_code();

						$static_product_attributes = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );

						wtai_update_user_meta( $current_user_id, 'wtai_product_attribute_preference_' . $current_language_code, '' );
						wtai_update_user_meta( $current_user_id, 'wtai_product_attribute_preference', $static_product_attributes );
					}
				}

				if ( 'product' === $record_type ) {
					$bulk_user_preference = wtai_get_product_bulk_generate_user_preference();
					$default_template_ids = wtai_get_default_template_ids( 'product' );

					$product_description_length = array(
						'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' ),
						'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' ),
					);

					$product_excerpt_length = array(
						'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' ),
						'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' ),
					);
				} elseif ( 'category' === $record_type ) {
					$bulk_user_preference = wtai_get_category_bulk_generate_user_preference();
					$default_template_ids = wtai_get_default_template_ids( 'category' );

					$product_description_length = array(
						'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_category_description_min' ),
						'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_category_description_max' ),
					);
				}

				$auto_transfer_time       = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_time' );
				$auto_transfer_time_label = $auto_transfer_time . ' ' . wtai_get_wordpress_timezone_offset();

				$product_research_enabled = wtai_get_product_research_user_preference();

				if ( 'product' === $record_type ) {
					$include_featured_image_bool = wtai_get_generation_featured_image_user_preference();
				} elseif ( 'category' === $record_type ) {
					$include_featured_image_bool = wtai_get_category_image_checked_status();
				}

				$include_featured_image = $include_featured_image_bool ? 'yes' : 'no';
			}
		}

		echo wp_json_encode(
			array(
				'bulk_user_preference'       => $bulk_user_preference,
				'product_description_length' => $product_description_length,
				'product_excerpt_length'     => $product_excerpt_length,
				'default_template_ids'       => $default_template_ids,
				'auto_transfer_time_label'   => $auto_transfer_time_label,
				'product_research_enabled'   => $product_research_enabled,
				'include_featured_image'     => $include_featured_image,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Save bulk geenrate text field user preference.
	 */
	public function save_bulk_generate_text_field_user_preference() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$success = 0;
			$message = '';
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
				$current_user_id = get_current_user_id();

				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$fields      = isset( $_POST['fields'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

				if ( 'product' === $record_type ) {
					wtai_update_user_meta( $current_user_id, 'wtai_bulk_generate_text_field_user_preference', $fields );
				} elseif ( 'category' === $record_type ) {
					wtai_update_user_meta( $current_user_id, 'wtai_bulk_generate_category_text_field_user_preference', $fields );
				}

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success' => $success,
					'fields'  => $fields,
					'message' => $message,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Save bulk transfer text field user preference.
	 */
	public function save_bulk_transfer_text_field_user_preference() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$success = 0;
			$message = '';
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
				$current_user_id = get_current_user_id();

				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$fields      = isset( $_POST['fields'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

				if ( 'product' === $record_type ) {
					wtai_update_user_meta( $current_user_id, 'wtai_bulk_transfer_text_field_user_preference', $fields );
				} elseif ( 'category' === $record_type ) {
					wtai_update_user_meta( $current_user_id, 'wtai_bulk_transfer_category_text_field_user_preference', $fields );
				}

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success' => $success,
					'message' => $message,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Reload loader ajax callback.
	 */
	public function reload_loader_data() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		$access                  = 1;
		$job_loader_data         = array();
		$html                    = '';
		$own_transfer_job        = 0;
		$own_generate_job        = 0;
		$all_running_ids         = array();
		$has_error               = 0;
		$own_transfer_data       = array();
		$ko_pending_ids          = array();
		$has_ko_analysis         = 0;
		$current_bulk_request_id = '';
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
				$show_hidden = isset( $_GET['show_hidden'] ) && ( 'yes' === $_GET['show_hidden'] ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_GET['record_type'] ) ? sanitize_text_field( wp_unslash( $_GET['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				$jobs = wtai_get_bulk_generate_jobs( $record_type );

				$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, $show_hidden );

				$html            = $output['html'];
				$job_loader_data = $output['job_loader_data'];

				$current_user_id = get_current_user_id();

				$current_bulk_request_id = '';

				foreach ( $job_loader_data as $job_loader_data_item ) {
					$job_data = $job_loader_data_item['job_data'];

					$job_type = $job_data['type'];

					if ( 'generate' === $job_type ) {
						$job_request = $job_data['request'];

						if ( $job_request ) {
							$user_email = $job_request['userName'];
							$job_status = $job_request['status'];
							$sub_type   = $job_request['subType'];

							// Get user id by email.
							$user_data = get_user_by( 'email', $user_email );
							$user_id   = $user_data->ID;

							if ( $current_user_id === $user_id ) {
								$own_generate_job        = 1;
								$current_bulk_request_id = $job_request['id'];
							}

							if ( 'Failed' === $job_status ) {
								$has_error = 1;
							}

							$running_ids = $job_request['runningIds'];

							if ( $running_ids ) {
								foreach ( $running_ids as $running_id ) {
									$all_running_ids[] = $running_id;
								}
							}

							$queued_ids = $job_request['queuedIds'];

							if ( $queued_ids ) {
								foreach ( $queued_ids as $queued_id ) {
									$all_running_ids[] = $queued_id;
								}
							}

							if ( 1 === intval( $sub_type ) || 2 === intval( $sub_type ) ) {
								$has_ko_analysis = 1;

								if ( 'Pending' === $job_status ) {
									$ko_pending_ids = array_merge( $ko_pending_ids, $queued_ids );
								}
							}
						}
					} elseif ( 'transfer' === $job_type ) {
						$job_request = $job_data['request'];

						if ( $job_request ) {
							$user_email = $job_request['userName'];
							$job_status = $job_request['status'];
							$sub_type   = $job_request['subType'];

							// Get user id by email.
							$user_data = get_user_by( 'email', $user_email );
							$user_id   = $user_data->ID;

							if ( $current_user_id === $user_id ) {
								$own_transfer_job        = 1;
								$current_bulk_request_id = $job_request['id'];
							}

							$queued_ids  = $job_request['queuedIds'];
							$running_ids = $job_request['runningIds'];

							if ( $running_ids ) {
								foreach ( $running_ids as $running_id ) {
									$all_running_ids[] = $running_id;
								}
							}

							if ( $queued_ids ) {
								foreach ( $queued_ids as $queued_id ) {
									$all_running_ids[] = $queued_id;
								}
							}
						}
					}
				}
			}
		}

		if ( $all_running_ids ) {
			$all_running_ids = array_unique( $all_running_ids );
			$all_running_ids = array_values( $all_running_ids );
		}

		if ( $ko_pending_ids ) {
			$ko_pending_ids = array_unique( $ko_pending_ids );
			$ko_pending_ids = array_values( $ko_pending_ids );
		}

		$account_credit_details = wtai_get_account_credit_details( true, 'reload_loader_data' );
		$is_premium             = $account_credit_details['is_premium'];
		$available_credit_count = $account_credit_details['available_credits'];
		$credit_error           = $account_credit_details['error'];
		$available_credit_label = wtai_get_available_credit_label( $available_credit_count );

		echo wp_json_encode(
			array(
				'html'                    => $html,
				'job_loader_data'         => $job_loader_data,
				'is_premium'              => $is_premium,
				'available_credit_label'  => $available_credit_label,
				'own_transfer_job'        => $own_transfer_job,
				'own_generate_job'        => $own_generate_job,
				'credit_error'            => $credit_error,
				'all_running_ids'         => $all_running_ids,
				'has_error'               => $has_error,
				'own_transfer_data'       => $own_transfer_data,
				'has_ko_analysis'         => $has_ko_analysis,
				'jobs'                    => $jobs,
				'current_bulk_request_id' => $current_bulk_request_id,
				'ko_pending_ids'          => $ko_pending_ids,
			)
		);

		unset( $html );
		unset( $job_loader_data );
		unset( $is_premium );
		unset( $all_running_ids );
		unset( $available_credit_label );
		unset( $own_transfer_job );
		unset( $own_generate_job );
		unset( $credit_error );

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Bulk generate cancel callback.
	 */
	public function get_generate_bulk_cancel_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax         = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$results         = array();
		$api_results     = array();
		$jobs            = array();
		$all_pending_ids = array();
		$message         = '';
		$html            = '';
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
				$request_id                = isset( $_POST['requestID'] ) ? sanitize_text_field( wp_unslash( $_POST['requestID'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$cancelling_failed_request = isset( $_POST['cancelling_failed_request'] ) ? sanitize_text_field( wp_unslash( $_POST['cancelling_failed_request'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification
				$cancelling_failed_request = intval( $cancelling_failed_request );

				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				$html = '';
				if ( $request_id ) {
					if ( 0 === $cancelling_failed_request ) {
						$api_results = apply_filters( 'wtai_generate_product_bulk_cancel', '', $request_id );

						if ( 200 === intval( $api_results['http_header'] ) ) {
							$results = json_decode( $api_results['result'], true );

							$show_hidden = isset( $_POST['show_hidden'] ) && 'yes' === $_POST['show_hidden'] ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
							$jobs        = wtai_get_bulk_generate_jobs( $record_type );

							$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, $show_hidden );

							$html = $output['html'];
						}
					} else {
						$html = '';
					}
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'api_results'     => $api_results,
					'results'         => $results,
					'html'            => $html,
					'all_pending_ids' => $all_pending_ids,
					'message'         => $message,
					'jobs'            => $jobs,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Bulk transfer callback.
	 */
	public function get_transfer_bulk_cancel_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax          = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$broadcast_result = array();
		if ( $is_ajax ) {
			$success     = 0;
			$results     = array();
			$api_results = array();
			$jobs        = array();
			$message     = '';
			$html        = '';
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
				$user_id    = get_current_user_id();
				$request_id = isset( $_POST['request_id'] ) ? sanitize_text_field( wp_unslash( $_POST['request_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				if ( $request_id ) {
					$api_results = apply_filters( 'wtai_generate_product_bulk_cancel', '', $request_id );

					if ( 200 === intval( $api_results['http_header'] ) ) {
						$results = json_decode( $api_results['result'], true );

						$show_hidden = isset( $_POST['show_hidden'] ) && 'yes' === $_POST['show_hidden'] ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
						$jobs        = wtai_get_bulk_generate_jobs( $record_type );

						$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, $show_hidden );

						$html = $output['html'];
					}
				}

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success'         => $success,
					'message'         => $message,
					'api_results'     => $api_results,
					'results'         => $results,
					'html'            => $html,
					'all_pending_ids' => $all_pending_ids,
					'jobs'            => $jobs,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Save to global settings ajax callback.
	 */
	public function save_to_global_settings() {
		define( 'WTAI_DOING_AJAX', true );

		$success = 0;
		$message = '';

		$results = array();
		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
			$bulk_type                   = isset( $_REQUEST['bulk_type'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['bulk_type'] ) ) : '';
			$tones                       = isset( $_REQUEST['tones'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['tones'] ) ) : '';
			$custom_tone                 = isset( $_REQUEST['custom_tone'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['custom_tone'] ) ) : '';
			$styles                      = isset( $_REQUEST['styles'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['styles'] ) ) : '';
			$custom_style                = isset( $_REQUEST['custom_style'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['custom_style'] ) ) : '';
			$audiences                   = isset( $_REQUEST['audiences'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['audiences'] ) ) : '';
			$product_attributes          = isset( $_REQUEST['product_attributes'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['product_attributes'] ) ) : '';
			$brand_voice                 = isset( $_REQUEST['brand_voice'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['brand_voice'] ) ) : '';
			$brand_voice_style_type      = isset( $_REQUEST['brand_voice_style_type'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['brand_voice_style_type'] ) ) : '';
			$product_desc_min_length     = isset( $_REQUEST['product_desc_min_length'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['product_desc_min_length'] ) ) : '';
			$product_desc_max_length     = isset( $_REQUEST['product_desc_max_length'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['product_desc_max_length'] ) ) : '';
			$product_excerpt_min_length  = isset( $_REQUEST['product_excerpt_min_length'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['product_excerpt_min_length'] ) ) : '';
			$product_excerpt_max_length  = isset( $_REQUEST['product_excerpt_max_length'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['product_excerpt_max_length'] ) ) : '';
			$no_of_clusters              = isset( $_REQUEST['no_of_clusters'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['no_of_clusters'] ) ) : '';
			$automatic_text_optimization = isset( $_REQUEST['automatic_text_optimization'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['automatic_text_optimization'] ) ) : '';
			$ko_product_fields           = isset( $_REQUEST['ko_product_fields'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['ko_product_fields'] ) ) : '';
			$record_type                 = isset( $_REQUEST['record_type'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['record_type'] ) ) : '';

			$current_language_code = wtai_get_current_language_code();

			$account_credit_details = wtai_get_account_credit_details( true, 'save_to_global_settings' );
			$is_premium             = $account_credit_details['is_premium'];

			do_action( 'wtai_before_save_global_settings', 'from_bulk_settings', $record_type );

			// Save voice tyle options to the global settings.
			if ( 'bulk_full_automation' === $bulk_type || 'bulk_generate_rewrite' === $bulk_type ) {
				if ( ( '0' === $brand_voice || '' === $brand_voice ) && 'general' === $brand_voice_style_type ) {
					$tones     = explode( ',', $tones );
					$audiences = explode( ',', $audiences );

					if ( '' !== $custom_tone ) {
						update_option( 'wtai_installation_tones', '' );
						update_option( 'wtai_custom_tone_cb', '1' );
						update_option( 'wtai_custom_tone_text', $custom_tone );
					} elseif ( $tones && count( $tones ) > 0 ) {
						update_option( 'wtai_custom_tone_cb', '0' );
						update_option( 'wtai_custom_tone_text', '' );
						update_option( 'wtai_installation_tones', $tones );
					}

					if ( '' !== $custom_style ) {
						update_option( 'wtai_installation_styles', '' );
						update_option( 'wtai_custom_style_cb', '1' );
						update_option( 'wtai_custom_style_text', $custom_style );
					} elseif ( $styles && '' !== $styles ) {
						update_option( 'wtai_custom_style_cb', '0' );
						update_option( 'wtai_custom_style_text', '' );
						update_option( 'wtai_installation_styles', $styles );
					}

					update_option( 'wtai_installation_audiences', $audiences );
				}

				// Save product attributes.
				$product_attributes        = explode( ',', $product_attributes );
				$static_product_attributes = array();

				if ( 'product' === $record_type ) {
					if ( in_array( 'wtai-featured-product-image', $product_attributes, true ) ) {
						$static_product_attributes[] = 'wtai-featured-product-image';

						// Remove wtai-featured-product-image from product attributes.
						$product_attributes = array_diff( $product_attributes, array( 'wtai-featured-product-image' ) );
					}

					if ( in_array( 'wtai-product-research-enabled', $product_attributes, true ) ) {
						update_option( 'wtai_enable_product_research', 'yes' );

						// Remove wtai-product-research-enabled from product attributes.
						$product_attributes = array_diff( $product_attributes, array( 'wtai-product-research-enabled' ) );
					} else {
						update_option( 'wtai_enable_product_research', 'no' );
					}
				} elseif ( 'category' === $record_type ) {
					// TODO save category attributes.
					if ( in_array( 'wtai-category-research-enabled', $product_attributes, true ) ) {
						update_option( 'wtai_enable_product_research', 'yes' );

						// Remove wtai-product-research-enabled from product attributes.
						$product_attributes = array_diff( $product_attributes, array( 'wtai-product-research-enabled' ) );
					} else {
						update_option( 'wtai_enable_product_research', 'no' );
					}
				}

				if ( 'product' === $record_type ) {
					if ( in_array( 'wtai-product-tags', $product_attributes, true ) ) {
						$static_product_attributes[] = 'wtai-product-tags';

						// Remove wtai-featured-product-image from product attributes.
						$product_attributes = array_diff( $product_attributes, array( 'wtai-product-tags' ) );
					}

					// Save static product attributes.
					update_option( 'wtai_installation_product_attr', $static_product_attributes );

					// Save language based product attributes.
					update_option( 'wtai_installation_product_attr_' . $current_language_code, $product_attributes );

					// Save target lengths.
					if ( '' !== $product_desc_min_length ) {
						update_option( 'wtai_installation_product_description_min', $product_desc_min_length );
					}

					if ( '' !== $product_desc_max_length ) {
						update_option( 'wtai_installation_product_description_max', $product_desc_max_length );
					}

					if ( '' !== $product_excerpt_min_length ) {
						update_option( 'wtai_installation_product_excerpt_min', $product_excerpt_min_length );
					}

					if ( '' !== $product_excerpt_max_length ) {
						update_option( 'wtai_installation_product_excerpt_max', $product_excerpt_max_length );
					}
				} elseif ( 'category' === $record_type ) {
					// Save target lengths.
					if ( '' !== $product_desc_min_length ) {
						update_option( 'wtai_installation_category_description_min', $product_desc_min_length );
					}

					if ( '' !== $product_desc_max_length ) {
						update_option( 'wtai_installation_category_description_max', $product_desc_max_length );
					}
				}
			}

			// Save keyword analysis options to the global settings.
			if ( ( 'bulk_full_automation' === $bulk_type || 'bulk_keyword_analysis' === $bulk_type ) && $is_premium ) {
				if ( 'product' === $record_type ) {
					if ( '' !== $no_of_clusters ) {
						update_option( 'wtai_no_of_cluster_based_pipeline', $no_of_clusters );
					}
				} elseif ( 'category' === $record_type ) {
					if ( '' !== $no_of_clusters ) {
						update_option( 'wtai_no_of_cluster_based_pipeline_category', $no_of_clusters );
					}
				}

				if ( '' !== $automatic_text_optimization ) {
					update_option( 'wtai_automatic_text_optimization', $automatic_text_optimization );
				}

				$ko_product_fields = explode( ',', $ko_product_fields );
				if ( count( $ko_product_fields ) > 0 ) {
					if ( 'product' === $record_type ) {
						update_option( 'wtai_ko_product_text_fields', $ko_product_fields );
					} elseif ( 'category' === $record_type ) {
						update_option( 'wtai_ko_category_text_fields', $ko_product_fields );
					}
				}

				// Save KO trigger actions.
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['ko_triggers'] ) && is_array( $_POST['ko_triggers'] ) ) {
					// phpcs:ignore WordPress.Security.NonceVerification
					$ko_triggers = isset( $_POST['ko_triggers'] ) ? map_deep( wp_unslash( $_POST['ko_triggers'] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

					foreach ( $ko_triggers as $ko_trigger_value ) {
						// Get the level key from the array item itself.
						$ko_level_key = isset( $ko_trigger_value['level'] ) ? sanitize_text_field( $ko_trigger_value['level'] ) : '';

						if ( empty( $ko_level_key ) ) {
							continue;
						}

						$ko_trigger_action           = 'ranking_position'; // Set defaults.
						$ko_trigger_ranking_position = WTAI_DEFAULT_RANKING_POSITION; // Set defaults.
						$ko_trigger_days             = WTAI_DEFAULT_DAYS; // Set defaults.

						if ( isset( $ko_trigger_value['option'] ) ) {
							$ko_trigger_action = sanitize_text_field( $ko_trigger_value['option'] );
						}

						if ( isset( $ko_trigger_value['ranking_position'] ) ) {
							$ko_trigger_ranking_position = absint( $ko_trigger_value['ranking_position'] );
						}

						if ( isset( $ko_trigger_value['days'] ) ) {
							$ko_trigger_days = absint( $ko_trigger_value['days'] );
						}

						update_option( 'wtai_trigger_action_' . $ko_level_key, $ko_trigger_action );

						if ( 'ranking_position' === $ko_trigger_action ) {
							update_option( 'wtai_trigger_action_ranking_position_' . $ko_level_key, $ko_trigger_ranking_position );
							update_option( 'wtai_trigger_action_days_' . $ko_level_key, WTAI_DEFAULT_DAYS ); // Reset days.
						}

						if ( 'days' === $ko_trigger_action ) {
							update_option( 'wtai_trigger_action_days_' . $ko_level_key, $ko_trigger_days );
							update_option( 'wtai_trigger_action_ranking_position_' . $ko_level_key, WTAI_DEFAULT_RANKING_POSITION ); // Reset ranking.
						}
					}
				}
			}

			do_action( 'wtai_after_save_to_global_settings', 'from_bulk_settings', $record_type );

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

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * AJAX to save bulk user preference.
	 */
	public function save_bulk_user_preference() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax      = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$bulk_options = array();
		$message      = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
			if ( $is_ajax ) {
				$tones                       = isset( $_POST['tones'] ) ? sanitize_text_field( wp_unslash( $_POST['tones'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$style                       = isset( $_POST['style'] ) ? sanitize_text_field( wp_unslash( $_POST['style'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$audiences                   = isset( $_POST['audiences'] ) ? sanitize_text_field( wp_unslash( $_POST['audiences'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$product_attributes          = isset( $_POST['product_attributes'] ) ? sanitize_text_field( wp_unslash( $_POST['product_attributes'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$special_instructions        = isset( $_POST['special_instructions'] ) ? sanitize_text_field( wp_unslash( $_POST['special_instructions'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$use_ranked_keywords         = isset( $_POST['use_ranked_keywords'] ) ? sanitize_text_field( wp_unslash( $_POST['use_ranked_keywords'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$search_intent               = isset( $_POST['search_intent'] ) ? sanitize_text_field( wp_unslash( $_POST['search_intent'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$no_of_clusters              = isset( $_POST['no_of_clusters'] ) ? sanitize_text_field( wp_unslash( $_POST['no_of_clusters'] ) ) : 4; // phpcs:ignore WordPress.Security.NonceVerification
				$automatic_text_optimization = isset( $_POST['automatic_text_optimization'] ) ? sanitize_text_field( wp_unslash( $_POST['automatic_text_optimization'] ) ) : 'queue_for_rewrite'; // phpcs:ignore WordPress.Security.NonceVerification
				$reference_product_id        = isset( $_POST['reference_product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['reference_product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$is_ko_only                  = isset( $_POST['is_ko_only'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['is_ko_only'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
				$save_ko                     = isset( $_POST['save_ko'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['save_ko'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$custom_tone_cb              = isset( $_POST['customToneCb'] ) ? sanitize_text_field( wp_unslash( $_POST['customToneCb'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$custom_tone_text            = isset( $_POST['customToneText'] ) ? sanitize_text_field( wp_unslash( $_POST['customToneText'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$custom_style_cb             = isset( $_POST['customStyleCb'] ) ? sanitize_text_field( wp_unslash( $_POST['customStyleCb'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$custom_style_text           = isset( $_POST['customStyleText'] ) ? sanitize_text_field( wp_unslash( $_POST['customStyleText'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$bulk_type                   = isset( $_POST['bulk_type'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type                 = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$tones              = explode( ',', $tones );
				$audiences          = explode( ',', $audiences );
				$product_attributes = explode( ',', $product_attributes );
				$search_intent      = explode( ',', $search_intent );

				$product_research_enabled = 'no';

				if ( 'product' === $record_type ) {
					if ( in_array( 'wtai-product-research-enabled', $product_attributes, true ) ) {
						// remove the wtai-product-research-enabled from the product_attributes array.
						$product_attributes = array_diff( $product_attributes, array( 'wtai-product-research-enabled' ) );

						$product_research_enabled = 'yes';
					}
				} elseif ( 'category' === $record_type ) {
					if ( in_array( 'wtai-category-research-enabled', $product_attributes, true ) ) {
						$product_research_enabled = 'yes';
					}
				}

				wtai_set_product_research_user_preference( $product_research_enabled );

				$bulk_options = array(
					'styles'                      => $style,
					'tones'                       => $tones,
					'audiences'                   => $audiences,
					'product_attr'                => $product_attributes,
					'use_ranked_keywords'         => $use_ranked_keywords,
					'special_instructions'        => $special_instructions,
					'search_intent'               => $search_intent,
					'no_of_clusters'              => $no_of_clusters,
					'automatic_text_optimization' => $automatic_text_optimization,
					'custom_tone_cb'              => $custom_tone_cb,
					'custom_tone_text'            => $custom_tone_text,
					'custom_style_cb'             => $custom_style_cb,
					'custom_style_text'           => $custom_style_text,
				);

				if ( 0 === $save_ko ) {
					if ( 'product' === $record_type ) {
						$bulk_options_current = wtai_get_product_bulk_generate_user_preference();
					} elseif ( 'category' === $record_type ) {
						$bulk_options_current = wtai_get_category_bulk_generate_user_preference();
					}

					$bulk_options['search_intent']               = $bulk_options_current['search_intent'];
					$bulk_options['no_of_clusters']              = $bulk_options_current['no_of_clusters'];
					$bulk_options['automatic_text_optimization'] = $bulk_options_current['automatic_text_optimization'];
				}

				wtai_update_product_bulk_generate_user_preference( $bulk_options, $is_ko_only, $bulk_type, false, $record_type );
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode(
			array(
				'success'      => 1,
				'message'      => $message,
				'bulk_options' => $bulk_options,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}
}

new WTAI_Bulk();
