<?php
/**
 * Product dashboard async/status/template actions.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

trait WTAI_Product_Dashboard_Async_Trait {
	/**
	 * Check single ko only status.
	 *
	 * @return void
	 */
	public function check_single_ko_only_status() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$output  = array();
		$message = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
			if ( $is_ajax ) {
				$record_id   = isset( $_POST['recordId'] ) ? sanitize_text_field( wp_unslash( $_POST['recordId'] ) ) : '';
				$record_type = isset( $_POST['recordType'] ) ? sanitize_text_field( wp_unslash( $_POST['recordType'] ) ) : '';

				$keyword_optimization_data = apply_filters( 'wtai_get_keyword_optimization_data', array(), $record_id, $record_type );

				$output = array(
					'success'                   => 1,
					'message'                   => $message,
					'keyword_optimization_data' => $keyword_optimization_data,
				);
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode( $output );

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Check single generate status.
	 *
	 * @return void
	 */
	public function check_single_generate_status() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax  = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$output   = array();
		$message  = '';
		$has_data = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
			if ( $is_ajax ) {
				$record_id         = isset( $_POST['recordId'] ) ? sanitize_text_field( wp_unslash( $_POST['recordId'] ) ) : '';
				$record_type       = isset( $_POST['recordType'] ) ? sanitize_text_field( wp_unslash( $_POST['recordType'] ) ) : '';
				$single_request_id = isset( $_POST['requestId'] ) ? sanitize_text_field( wp_unslash( $_POST['requestId'] ) ) : '';

				if ( $single_request_id ) {
					$request_data = apply_filters( 'wtai_generate_product_bulk', array(), $single_request_id );

					if ( isset( $request_data['status'] ) && 'Completed' === $request_data['status'] ) {
						wtai_delete_single_generate_request_id( $record_id, $record_type );
					}

					$has_data = 'yes';
				} else {
					$request_data = array();
					$message      = 'No request data found for this record';
				}

				$output = array(
					'success'           => 1,
					'message'           => $message,
					'single_request_id' => $single_request_id,
					'request_data'      => $request_data,
					'has_data'          => $has_data,
				);
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode( $output );

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Check api status ajax.
	 */
	public function check_api_status_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$is_token_expired         = '0';
		$force_updated_needed     = '0';
		$latest_version_outdated  = '0';
		$redirect_url             = '';
		$disallowed_combinations  = array();
		$credit_array             = array();
		$generation_limit_vars    = array();
		$formal_language_support  = 0;
		$formal_informal_pronouns = array();

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-check-api-status-nonce' ) ) {
			$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : '';

			$is_token_expired = wtai_is_token_expired() ? '1' : '0';
			$redirect_url     = admin_url( 'admin.php?page=write-text-ai' );

			if ( 'product' !== $record_type ) {
				$disallowed_combinations = apply_filters( 'wtai_get_disallowed_combinations', array(), false );

				$global_rule_fields    = apply_filters( 'wtai_global_rule_fields', array() );
				$credit_array          = apply_filters( 'wtai_get_credits_count', array() );
				$generation_limit_vars = wtai_get_generation_limit_vars( $global_rule_fields, $credit_array );

				if ( wtai_is_formal_informal_lang_supported() ) {
					$formal_language_support = 1;
				}

				$formal_informal_pronouns = apply_filters( 'wtai_get_formal_informal_pronouns', array(), true );
			}
		}

		wp_send_json(
			array(
				'is_token_expired'         => $is_token_expired,
				'force_updated_needed'     => $force_updated_needed,
				'latest_version_outdated'  => $latest_version_outdated,
				'redirect_url'             => $redirect_url,
				'disallowed_combinations'  => $disallowed_combinations,
				'credit_array'             => $credit_array,
				'generation_limit_vars'    => $generation_limit_vars,
				'formal_language_support'  => $formal_language_support,
				'formal_informal_pronouns' => $formal_informal_pronouns,
				'outage_notice'            => wtai_get_api_outage_notice_data(),
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Check token expire nonce.
	 */
	public function check_api_status_nonce() {
		$nonce = wp_create_nonce( 'wtai-check-api-status-nonce' );

		echo '<div class="wtai-check-api-status-nonce" style="display: none;" data-nonce="' . esc_attr( $nonce ) . '" ></div>';
	}

	/**
	 * Close first visit notice ajax callback.
	 */
	public function close_first_visit_notice() {
		define( 'WTAI_DOING_AJAX', true );

		$message = '';
		$success = 0;
		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-first-visit-notice-nonce' ) ) {
			update_option( 'wtai_is_grid_visited_for_the_first_time', 'yes' );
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

	/**
	 * Get async modals ajax callback.
	 */
	public function get_async_modals_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$message = '';
		$success = 0;
		$modals  = array(
			'bulk_generate_modal'         => '',
			'bulk_full_automation_modal'  => '',
			'bulk_keyword_analysis_modal' => '',
			'bulk_transfer_modal'         => '',
		);

		$disallowed_combinations  = array();
		$credit_array             = array();
		$generation_limit_vars    = array();
		$formal_language_support  = 0;
		$formal_informal_pronouns = array();
		$bulk_user_preference     = array();
		$default_template_ids     = array();
		$rest_ping_error_html     = '';
		$ping_results             = array();
		$installation_source      = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-async-modals-nonce' ) ) {
			$bulk_user_preference = wtai_get_product_bulk_generate_user_preference();
			$installation_source  = get_option( 'wtai_installation_source', '' );
			$default_template_ids = wtai_get_default_template_ids( 'product' );

			$template_option_list = wtai_get_template_option_list( 'product' );

			$product_attribute                   = $this->get_product_attribute( true );
			$product_fields                      = $this->get_product_fields( true, 'transfer' );
			$style_and_tones                     = $this->get_product_text_style_tone_audiences( '', '', array(), true, '' );
			$style_and_tones_full_automation     = $this->get_product_text_style_tone_audiences( '', '', array(), true, 'full_automation' );
			$product_text_fields                 = $this->get_product_fields( true, 'generate' );
			$product_text_fields_full_automation = $this->get_product_fields( true, 'generate', 'full_automation', $template_option_list );

			$product_description_length = array(
				'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' ),
				'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' ),
			);

			if ( isset( $bulk_user_preference['description_min'] ) ) {
				$product_description_length['min'] = $bulk_user_preference['description_min'];
			}

			if ( isset( $bulk_user_preference['description_max'] ) ) {
				$product_description_length['max'] = $bulk_user_preference['description_max'];
			}

			$product_excerpt_length = array(
				'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' ),
				'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' ),
			);

			if ( isset( $bulk_user_preference['excerpt_min'] ) ) {
				$product_excerpt_length['min'] = $bulk_user_preference['excerpt_min'];
			}

			if ( isset( $bulk_user_preference['excerpt_max'] ) ) {
				$product_excerpt_length['max'] = $bulk_user_preference['excerpt_max'];
			}

			$training_models_options_output = wtai_get_training_model_options( array(), true );
			$training_models_options_html   = $training_models_options_output['options_html'];
			$training_models                = $training_models_options_output['training_models'];

			$global_rule_fields       = apply_filters( 'wtai_global_rule_fields', array() );
			$max_other_details_length = isset( $global_rule_fields['maxOtherDetailsLength'] ) ? $global_rule_fields['maxOtherDetailsLength'] : 0;
			$user_text_fields         = wtai_get_bulk_generate_text_fields_user_preference();

			ob_start();
			require WTAI_ABSPATH . 'templates/admin/bulk-generate-modal.php';
			$bulk_generate_modal = ob_get_clean();

			ob_start();
			require WTAI_ABSPATH . 'templates/admin/bulk-full-automation-modal.php';
			$bulk_full_automation_modal = ob_get_clean();

			ob_start();
			require WTAI_ABSPATH . 'templates/admin/bulk-keyword-analysis-modal.php';
			$bulk_keyword_analysis_modal = ob_get_clean();

			ob_start();
			?>
			<div id="wtai-bulk-transfer-modal" style="display:none;">
				<div class="wtai-header-modal"></div>
				<?php echo wp_kses( $product_fields, wtai_kses_allowed_html() ); ?>
				<div class="wtai-footer-modal">
					<button class="button button-primary" id="wtai-transfer-bulk-btn" onClick="wtaiBulkTransfer(this, event)"> <?php echo wp_kses_post( __( 'Transfer', 'writetext-ai' ) ); ?></button>
				</div>
			</div>
			<?php
			$bulk_transfer_modal = ob_get_clean();

			$modals = array(
				'bulk_generate_modal'         => $bulk_generate_modal,
				'bulk_full_automation_modal'  => $bulk_full_automation_modal,
				'bulk_keyword_analysis_modal' => $bulk_keyword_analysis_modal,
				'bulk_transfer_modal'         => $bulk_transfer_modal,
			);

			$disallowed_combinations = apply_filters( 'wtai_get_disallowed_combinations', array(), false );
			$credit_array            = apply_filters( 'wtai_get_credits_count', array() );
			$generation_limit_vars   = wtai_get_generation_limit_vars( $global_rule_fields, $credit_array );

			if ( wtai_is_formal_informal_lang_supported() ) {
				$formal_language_support = 1;
			}

			$formal_informal_pronouns = apply_filters( 'wtai_get_formal_informal_pronouns', array(), true );

			$rest_key_id = wtai_get_rest_current_token_id();
			if ( 0 === intval( $rest_key_id ) ) {
				$rest_nonce          = wp_create_nonce( 'wtai-create-rest-token-nonce' );
				$rest_token_response = apply_filters( 'wtai_create_rest_token', array( 'nonce' => $rest_nonce ) );
			}

			$rest_ping_error_html = '';
			$success              = 1;
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		wp_send_json(
			array(
				'success'                  => $success,
				'message'                  => $message,
				'modals'                   => $modals,
				'disallowed_combinations'  => $disallowed_combinations,
				'credit_array'             => $credit_array,
				'generation_limit_vars'    => $generation_limit_vars,
				'formal_language_support'  => $formal_language_support,
				'formal_informal_pronouns' => $formal_informal_pronouns,
				'bulk_user_preference'     => $bulk_user_preference,
				'default_template_ids'     => $default_template_ids,
				'rest_ping_error_html'     => $rest_ping_error_html,
				'ping_results'             => $ping_results,
				'installation_source'      => $installation_source,
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Get bulk modal guide.
	 *
	 * @param string $type Type.
	 * @return void
	 */
	public function get_bulk_modal_guide( $type = 'generate' ) {
		if ( ! $type ) {
			$type = 'generate';
		}

		$record_type = 'product';
		require WTAI_ABSPATH . 'templates/admin/bulk-modal-guide.php';
	}

	/**
	 * Get grid transferred values ajax callback.
	 */
	public function get_grid_transferred_values_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$message    = '';
		$success    = 0;
		$record_ids = array();
		$results    = array();

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
			$record_ids = isset( $_REQUEST['record_ids'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['record_ids'] ) ) ) : array();
			$record_ids = array_map( 'intval', $record_ids );

			$fields = apply_filters( 'wtai_fields', array() );
			$fields = array_keys( $fields );

			$date_format = get_option( 'date_format' );
			$time_format = get_option( 'time_format' );

			foreach ( $record_ids as $record_id ) {
				$meta_values = wtai_get_meta_values( $record_id, $fields );

				foreach ( $meta_values as $field => $meta_value ) {
					$trimmed_meta_value              = wp_trim_words( $meta_value, 15 );
					$results[ $record_id ][ $field ] = array( 'value' => $trimmed_meta_value );
				}

				$transfer_date           = get_post_meta( $record_id, 'wtai_transfer_date', true );
				$transfer_date_formatted = sprintf(
					/* translators: %1$s: Date, %2$s: Time */
					__( '%1$s at %2$s', 'writetext-ai' ),
					date_i18n( $date_format, $transfer_date ),
					date_i18n( $time_format, $transfer_date )
				);
				$results[ $record_id ]['wtai_transfer_date'] = $transfer_date_formatted;

				$meta_keys             = apply_filters( 'wtai_fields', array() );
				$meta_keys             = array_keys( $meta_keys );
				$api_fields_args       = array(
					'fields'       => $meta_keys,
					'single_value' => 1,
				);
				$generated_text_values = apply_filters( 'wtai_generate_product_text', array(), $record_id, $api_fields_args );

				$record_dates_array = array();
				if ( $generated_text_values && isset( $generated_text_values[ $record_id ] ) ) {
					$generated_text_values_per_field = $generated_text_values[ $record_id ];

					foreach ( $meta_keys as $field_key ) {
						$generated_field_date = isset( $generated_text_values_per_field[ $field_key ][0]['dateEditedOrGenerated'] ) ? $generated_text_values_per_field[ $field_key ][0]['dateEditedOrGenerated'] : '';
						if ( $generated_field_date ) {
							$generated_field_date_timestamp = strtotime( get_date_from_gmt( $generated_field_date, 'Y-m-d H:i:s' ) );
							$record_dates_array[]           = $generated_field_date_timestamp;
						}
					}

					if ( $record_dates_array ) {
						$time                                        = max( $record_dates_array );
						$results[ $record_id ]['wtai_generate_date'] = sprintf(
							/* translators: %1$s: Date, %2$s: Time */
							__( '%1$s at %2$s', 'writetext-ai' ),
							date_i18n( $date_format, $time ),
							date_i18n( $time_format, $time )
						);
					}
				}
			}
		}

		wp_send_json(
			array(
				'success'    => $success,
				'message'    => $message,
				'record_ids' => $record_ids,
				'results'    => $results,
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Get new token ajax callback.
	 */
	public function get_new_token_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$success   = 0;
		$message   = '';
		$web_token = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-streaming-nonce' ) ) {
			$web_token = apply_filters( 'wtai_web_token', '' );
			$success   = 1;
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		wp_send_json(
			array(
				'success'   => $success,
				'message'   => $message,
				'web_token' => $web_token,
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Set do not show image invalid popup ajax callback.
	 */
	public function set_do_not_show_image_invalid_popup() {
		define( 'WTAI_DOING_AJAX', true );

		$success = 0;
		$message = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
			$do_not_show_again = isset( $_REQUEST['doNotShowAgain'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['doNotShowAgain'] ) ) : '0';
			$user_id           = get_current_user_id();

			wtai_update_user_meta( $user_id, 'wtai_do_not_show_image_invalid_popup', $do_not_show_again );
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

	/**
	 * Load templates filter ajax callback.
	 */
	public function load_templates_filter() {
		define( 'WTAI_DOING_AJAX', true );

		$success             = 0;
		$message             = '';
		$wtai_filter_options = array();

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
			$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : '';

			$wtai_selected_template          = isset( $_POST['wtai_filter_template'] ) ? sanitize_text_field( wp_unslash( $_POST['wtai_filter_template'] ) ) : 'all';
			$wtai_selected_template_dropdown = isset( $_POST['wtai_filter_templates_select'] ) ? sanitize_text_field( wp_unslash( $_POST['wtai_filter_templates_select'] ) ) : '';

			$wtai_filter_options = wtai_get_template_option_list( $record_type, false, $wtai_selected_template_dropdown, $wtai_selected_template, 'no_template' );
			$success             = 1;
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		wp_send_json(
			array(
				'success'        => $success,
				'message'        => $message,
				'filter_options' => $wtai_filter_options,
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}

	/**
	 * Check whether the selected templates contain images.
	 */
	public function check_if_template_has_image() {
		define( 'WTAI_DOING_AJAX', true );

		$success            = 0;
		$message            = '';
		$template_ids       = array();
		$template_has_image = false;

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-nonce' ) ) {
			$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : '';

			if ( isset( $_POST['templateIds'] ) ) {
				if ( is_array( $_POST['templateIds'] ) ) {
					$template_ids = map_deep( wp_unslash( $_POST['templateIds'] ), 'wp_kses_post' );
				} else {
					$template_ids = wp_kses( wp_unslash( $_POST['templateIds'] ), 'post' );
				}

				foreach ( $template_ids as $template_data ) {
					$template_id        = $template_data['id'];
					$template_has_image = wtai_does_template_have_image( $template_id );

					if ( $template_has_image ) {
						break;
					}
				}
			}

			$success = 1;
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		wp_send_json(
			array(
				'success'            => $success,
				'message'            => $message,
				'template_ids'       => $template_ids,
				'template_has_image' => $template_has_image ? '1' : '0',
			)
		);

		wtai_cleanup_memory_after_ajax();
		wp_die();
	}
}
