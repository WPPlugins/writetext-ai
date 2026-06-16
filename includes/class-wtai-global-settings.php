<?php
/**
 * Global settings class for WTAI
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
	 * Construct.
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
		add_action( 'admin_menu', array( $this, 'get_submenu_page' ) );

		add_filter( 'wtai_global_settings', array( $this, 'get_global_settings' ), 10 );

		add_action( 'wp_ajax_wtai_save_and_update_triggers', array( $this, 'save_and_update_triggers' ) );
	}

	/**
	 * Get settings sub menu.
	 */
	public function get_submenu_page() {
		if ( ! wtai_current_user_view_writetext_interface() ) {
			return;
		}

		if ( 5 === intval( get_option( 'wtai_installation_step', 1 ) ) && wtai_current_user_can( 'writeai_settings_page' ) && wtai_has_api_base_url() && ! wtai_token_is_flagged_as_expired() ) {
			add_submenu_page(
				'write-text-ai',
				__( 'Settings', 'writetext-ai' ),
				__( 'Settings', 'writetext-ai' ),
				'read',
				'write-text-ai-settings',
				array( $this, 'get_settings_dashboard_callback' ),
				54
			);
		}
	}

	/**
	 * Display callback for the submenu page.
	 */
	public function get_settings_dashboard_callback() {
		if ( false === wtai_is_allowed_beta_language() ) {
			return;
		}

		// Hide notices.
		do_action( 'wtai_hide_notices' );

		if ( defined( 'WTAI_CREDIT_ACCOUNT_DETAILS' ) && WTAI_CREDIT_ACCOUNT_DETAILS['not_accepted_terms'] ) {
			?>
			<div class="wtai-terms-notice-message-notice wtai-notice notice notice-error" >
				<p><?php echo wp_kses( WTAI_CREDIT_ACCOUNT_DETAILS['accepted_terms_notice'], wtai_kses_allowed_html() ); ?></p>
			</div>
			<?php

			return;
		}

		do_action( 'wtai_premium_modal' );

		$this->save_settings();

		$tones     = $this->get_product_text_tones();
		$styles    = $this->get_product_text_styles();
		$audiences = $this->get_product_text_audiences();

		$attributes = $this->get_product_settings_attribute_multilingual();

		include_once WTAI_ABSPATH . 'templates/admin/settings.php';
	}

	/**
	 * Save global settings.
	 */
	public function save_settings() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_POST['wtai_settings_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wtai_settings_wpnonce'] ) ), 'wtai_settings' ) ) {

			do_action( 'wtai_before_save_global_settings', 'from_settings_page' );

			$account_credit_details = wtai_get_account_credit_details( true, 'save_settings' );
			$is_premium             = $account_credit_details['is_premium'];

			$fields = array(
				'wtai_installation_tones',
				'wtai_installation_styles',
				'wtai_installation_audiences',
				'wtai_installation_product_attr',
				'wtai_installation_product_description_min',
				'wtai_installation_product_description_max',
				'wtai_installation_product_excerpt_min',
				'wtai_installation_product_excerpt_max',
				'wtai_installation_category_description_min',
				'wtai_installation_category_description_max',
				'wtai_no_of_cluster_based_pipeline',
				'wtai_no_of_cluster_based_pipeline_category',
				'wtai_trigger_action',
				'wtai_trigger_action_ranking_position',
				'wtai_trigger_action_days',
				'wtai_automatic_text_optimization',
				'wtai_ko_product_text_fields',
				'wtai_ko_category_text_fields',
				'wtai_auto_transfer_time',
				'wtai_auto_transfer_user',
				'wtai_custom_tone_cb',
				'wtai_custom_tone_text',
				'wtai_custom_style_cb',
				'wtai_custom_style_text',
			);

			if ( ! $is_premium ) {
				$fields = array_diff( $fields, array( 'wtai_no_of_cluster_based_pipeline', 'wtai_no_of_cluster_based_pipeline_category', 'wtai_trigger_action', 'wtai_trigger_action_ranking_position', 'wtai_trigger_action_days', 'wtai_automatic_text_optimization', 'wtai_ko_product_text_fields', 'wtai_ko_category_text_fields' ) );
			}

			// phpcs:ignore WordPress.Security.NonceVerification
			if ( $is_premium && isset( $_POST['wtai_trigger_action'] ) && 'none' === $_POST['wtai_trigger_action'] ) {
				$fields = array_diff( $fields, array( 'wtai_automatic_text_optimization', 'wtai_ko_product_text_fields', 'wtai_ko_category_text_fields' ) );
			}

			foreach ( $fields as $field ) {
				$has_new_user = false;
				if ( 'wtai_installation_product_attr' === $field ) {
					if ( isset( $_POST[ $field ] ) ) {
						if ( is_array( $_POST[ $field ] ) ) {
							$value = isset( $_POST[ $field ] ) && ! empty( $_POST[ $field ] ) ? map_deep( wp_unslash( $_POST[ $field ] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
						} else {
							$value = isset( $_POST[ $field ] ) && ! empty( $_POST[ $field ] ) ? wp_kses_post( wp_unslash( $_POST[ $field ] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
						}
					}

					// Check if product research is enabled.
					if ( is_array( $value ) && in_array( 'wtai-product-research-enabled', $value, true ) ) {
						update_option( 'wtai_enable_product_research', 'yes' );
					} else {
						update_option( 'wtai_enable_product_research', 'no' );
					}

					// Remove product research from the value.
					if ( is_array( $value ) ) {
						$value = array_diff( $value, array( 'wtai-product-research-enabled' ) );
					}
				} elseif ( 'wtai_auto_transfer_user' === $field ) {
					$previous_auto_transfer_user = get_option( 'wtai_auto_transfer_user', 0 );
					if ( $previous_auto_transfer_user !== $value ) {
						$rest_api_key_id = get_option( 'wtai_rest_api_key_id', 0 );
						if ( 0 !== intval( $rest_api_key_id ) ) {
							do_action( 'wtai_delete_rest_token', $rest_api_key_id );
						}

						$has_new_user = true;
					}

					$value = wp_kses_post( wp_unslash( $_POST[ $field ] ) );
				} elseif ( is_array( $_POST[ $field ] ) ) {
						$value = map_deep( wp_unslash( $_POST[ $field ] ), 'wp_kses_post' ); // phpcs:ignore WordPress.Security.NonceVerification
				} else {
					$value = wp_kses_post( wp_unslash( $_POST[ $field ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				// Save the value.
				update_option( $field, $value );

				if ( 'wtai_auto_transfer_user' === $field && $has_new_user ) {
					$rest_nonce = wp_create_nonce( 'wtai-create-rest-token-nonce' );

					// Create new rest token.
					apply_filters(
						'wtai_create_rest_token',
						array(
							'user_id' => $value,
							'nonce'   => $rest_nonce,
						)
					);
				}
			}

			// Save per level trigger actions.
			if ( $is_premium ) {
				$trigger_action_levels = wtai_get_trigger_action_levels();
				foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
					$trigger_action                  = 'ranking_position'; // Set defaults.
					$trigger_action_ranking_position = WTAI_DEFAULT_RANKING_POSITION; // Set defaults.
					$trigger_action_days             = WTAI_DEFAULT_DAYS; // Set defaults.

					// phpcs:ignore WordPress.Security.NonceVerification
					if ( isset( $_POST[ 'wtai_trigger_action_' . $ta_level_key ] ) ) {
						$trigger_action = wp_kses_post( wp_unslash( $_POST[ 'wtai_trigger_action_' . $ta_level_key ] ) );
					}

					// phpcs:ignore WordPress.Security.NonceVerification
					if ( isset( $_POST[ 'wtai_trigger_action_ranking_position_' . $ta_level_key ] ) ) {
						$trigger_action_ranking_position = wp_kses_post( wp_unslash( $_POST[ 'wtai_trigger_action_ranking_position_' . $ta_level_key ] ) );
					}

					// phpcs:ignore WordPress.Security.NonceVerification
					if ( isset( $_POST[ 'wtai_trigger_action_days_' . $ta_level_key ] ) ) {
						$trigger_action_days = wp_kses_post( wp_unslash( $_POST[ 'wtai_trigger_action_days_' . $ta_level_key ] ) );
					}

					update_option( 'wtai_trigger_action_' . $ta_level_key, $trigger_action );

					if ( 'ranking_position' === $trigger_action ) {
						update_option( 'wtai_trigger_action_ranking_position_' . $ta_level_key, $trigger_action_ranking_position );

						// Reset the trigger action days.
						update_option( 'wtai_trigger_action_days_' . $ta_level_key, WTAI_DEFAULT_DAYS );
					}

					if ( 'days' === $trigger_action ) {
						update_option( 'wtai_trigger_action_days_' . $ta_level_key, $trigger_action_days );

						// Reset the trigger action ranking position.
						update_option( 'wtai_trigger_action_ranking_position_' . $ta_level_key, WTAI_DEFAULT_RANKING_POSITION );
					}
				}
			}

			// Reschedule auto transfer process.
			// Get the timestamp of the next scheduled event for the hook.
			$auto_transfer_ts = wp_next_scheduled( 'wtai_daily_auto_transfer_process_sync' );

			// If the event is scheduled, unschedule it.
			if ( $auto_transfer_ts ) {
				wp_unschedule_event( $auto_transfer_ts, 'wtai_daily_auto_transfer_process_sync' );

				// Schedule the event again.
				do_action( 'wtai_daily_auto_transfer_process_schedule' );
			}

			$new_products_tagging_ts = wp_next_scheduled( 'wtai_daily_new_products_tagging_process_sync' );

			// If the event is scheduled, unschedule it.
			if ( $new_products_tagging_ts ) {
				wp_unschedule_event( $new_products_tagging_ts, 'wtai_daily_new_products_tagging_process_sync' );

				// Schedule the event for new products tagging.
				do_action( 'wtai_daily_new_products_tagging_process_schedule' );
			}

			wtai_send_cron_ping_time_to_api();

			// Save product attributes per language.
			$languages = wtai_get_available_languages();
			foreach ( $languages as $language_locale ) {
				$language_code = wtai_get_language_code_from_locale( $language_locale );

				$value = isset( $_POST[ 'wtai_installation_product_attr_' . $language_code ] ) ? map_deep( wp_unslash( $_POST[ 'wtai_installation_product_attr_' . $language_code ] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

				update_option( 'wtai_installation_product_attr_' . $language_code, $value );
			}

			do_action( 'wtai_after_save_global_settings', 'from_settings_page' );

			wp_safe_redirect( admin_url( 'admin.php?page=write-text-ai-settings' ) );
		}
	}

	/**
	 * Get global settings.
	 *
	 * @param array $key_settings Key settings.
	 */
	public function get_global_settings( $key_settings = '' ) {
		if ( ! $key_settings ) {
			return $key_settings;
		}

		$fields = array(
			'wtai_installation_tones'                    => array(),
			'wtai_installation_styles'                   => '',
			'wtai_installation_audiences'                => array(),
			'wtai_installation_product_attr'             => array( 'wtai-featured-product-image' ),
			'wtai_installation_product_description_min'  => 0,
			'wtai_installation_product_description_max'  => 0,
			'wtai_installation_product_excerpt_min'      => 0,
			'wtai_installation_product_excerpt_max'      => 0,
			'wtai_installation_category_description_min' => 0,
			'wtai_installation_category_description_max' => 0,
			'wtai_no_of_cluster_based_pipeline'          => 0,
			'wtai_no_of_cluster_based_pipeline_category' => 0,
			'wtai_trigger_action'                        => '',
			'wtai_trigger_action_ranking_position'       => '',
			'wtai_trigger_action_days'                   => '',
			'wtai_automatic_text_optimization'           => '',
			'wtai_ko_product_text_fields'                => array(),
			'wtai_ko_category_text_fields'               => array(),
			'wtai_auto_transfer_time'                    => '00:00',
			'wtai_auto_transfer_user'                    => 0,
			'wtai_enable_product_research'               => 'yes',
			'wtai_custom_tone_cb'                        => '',
			'wtai_custom_tone_text'                      => '',
			'wtai_custom_style_cb'                       => '',
			'wtai_custom_style_text'                     => '',
		);

		// Add trigger action levels in the setting options.
		$trigger_action_levels = wtai_get_trigger_action_levels();
		foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
			$fields[ 'wtai_trigger_action_' . $ta_level_key ]                  = 'ranking_position';
			$fields[ 'wtai_trigger_action_ranking_position_' . $ta_level_key ] = 10;
			$fields[ 'wtai_trigger_action_days_' . $ta_level_key ]             = 30;
		}

		// Add product attributes per language.
		$languages = wtai_get_available_languages();

		foreach ( $languages as $language_locale ) {
			$language_code = wtai_get_language_code_from_locale( $language_locale );
			$fields[ 'wtai_installation_product_attr_' . $language_code ] = array( 'wtai-featured-product-image' );
		}

		if ( ! isset( $fields[ $key_settings ] ) ) {
			return '';
		}

		$value = get_option( $key_settings, $fields[ $key_settings ] );

		if ( 'wtai_installation_tones' === $key_settings ) {
			if ( isset( $value[0] ) && '' === $value[0] ) {
				$value = '';
			}
		}

		if ( ! $value ) {
			switch ( $key_settings ) {
				case 'wtai_installation_product_description_min':
					$value = 200;
					break;
				case 'wtai_installation_product_excerpt_min':
					$value = 100;
					break;
				case 'wtai_installation_product_description_max':
					$value = 250;
					break;
				case 'wtai_installation_product_excerpt_max':
					$value = 150;
					break;
				case 'wtai_installation_category_description_min':
					$value = 250;
					break;
				case 'wtai_installation_category_description_max':
					$value = 300;
					break;
				case 'wtai_no_of_cluster_based_pipeline':
					$value = 3;
					break;
				case 'wtai_no_of_cluster_based_pipeline_category':
					$value = 4;
					break;
				case 'wtai_trigger_action':
					$value = 'ranking_position';
					break;
				case 'wtai_trigger_action_apply_all':
					$value = '';
					break;
				case 'wtai_trigger_action_ranking_position':
					$value = 10;
					break;
				case 'wtai_trigger_action_days':
					$value = 30;
					break;
				case 'wtai_automatic_text_optimization':
					$value = 'queue_for_rewrite';
					break;
				case 'wtai_ko_product_text_fields':
					$product_text_fields = wtai_get_product_text_fields( false );
					$value               = wtai_filter_text_fields_supported_by_seo_plugin( array_keys( $product_text_fields ) );
					break;
				case 'wtai_ko_category_text_fields':
					$category_text_fields = wtai_get_category_text_fields();
					$value                = wtai_filter_category_text_fields_supported_by_seo_plugin( array_keys( $category_text_fields ) );
					break;
				case 'wtai_auto_transfer_time':
					if ( '' === $value ) {
						$cron_ping_time = apply_filters( 'wtai_get_cron_ping_time', '00:00' );
						$value          = $cron_ping_time;

						update_option( 'wtai_auto_transfer_time', $value );
					}

					if ( ! $value ) {
						$value = '00:00';
					}
					break;
				case 'wtai_auto_transfer_user':
					$admin_email = get_option( 'admin_email' );

					// Get user ID by email.
					$user  = get_user_by( 'email', $admin_email );
					$value = $user ? $user->ID : get_current_user_id();
					break;
				case 'wtai_enable_product_research':
					$value = 'yes';
					break;
				case 'wtai_installation_tones':
					if ( ! defined( 'WTAI_SET_API_DEFAULTS' ) ) {
						define( 'WTAI_SET_API_DEFAULTS', true );
					}

					// Let's get the default tones from the API.
					$lists          = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( 'tones' ), true );
					$default_values = isset( $lists[ ucfirst( 'tones' ) . '_defaults' ] ) ? $lists[ ucfirst( 'tones' ) . '_defaults' ] : array();

					$value = $default_values ? $default_values : array( 'Conversational', 'Selling' );

					update_option( 'wtai_installation_tones', $value );

					break;
				case 'wtai_installation_styles':
					if ( ! defined( 'WTAI_SET_API_DEFAULTS' ) ) {
						define( 'WTAI_SET_API_DEFAULTS', true );
					}

					// Let's get the default tones from the API.
					$lists          = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( 'styles' ), true );
					$default_values = isset( $lists[ ucfirst( 'styles' ) . '_defaults' ] ) ? $lists[ ucfirst( 'styles' ) . '_defaults' ] : array();

					$value = isset( $default_values ) && isset( $default_values[0] ) ? $default_values[0] : 'Modern';

					update_option( 'wtai_installation_styles', $value );

					break;
			}

			// Set default for trigger action level.
			foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
				if ( 'wtai_trigger_action_' . $ta_level_key === $key_settings ) {
					$value = 'ranking_position';
				}

				if ( 'wtai_trigger_action_ranking_position_' . $ta_level_key === $key_settings ) {
					$value = 10;
				}

				if ( 'wtai_trigger_action_days_' . $ta_level_key === $key_settings ) {
					$value = 30;
				}
			}
		}

		return $value;
	}

	/**
	 * AJAX refresh now keyword pipeline.
	 */
	public function save_and_update_triggers() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                   = 0;
			$message                  = '';
			$error                    = 0;
			$updated                  = 0;
			$results                  = array();
			$api_results              = array();
			$api_data                 = array();
			$triggers_per_record_type = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai_settings' ) ) {
				$account_credit_details = wtai_get_account_credit_details( false, 'save_and_update_triggers' );
				$is_premium             = $account_credit_details['is_premium'];

				$is_premium = $is_premium ? '1' : '0';

				if ( 0 === intval( $is_premium ) ) {
					echo wp_json_encode(
						array(
							'results' => array(),
							'access'  => $access,
							/* translators: %s: Premium url */
							'message' => sprintf( __( '<a href="%s" target="_blank" >Premium</a> is required to do this action.', 'writetext-ai' ), WTAI_PREMIUM_SUBSCRIPTION_LINK ),
							'error'   => 1,
						)
					);

					// Clean up and properly terminate.
					wtai_cleanup_memory_after_ajax();

					wp_die(); // Better than exit.
				}

				$triggers = array();
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['triggers'] ) ) {
					// phpcs:ignore WordPress.Security.NonceVerification
					if ( is_array( $_POST['triggers'] ) ) {
						$triggers = map_deep( wp_unslash( $_POST['triggers'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification
					} else {
						// phpcs:ignore WordPress.Security.NonceVerification
						$triggers = sanitize_text_field( wp_unslash( $_POST['triggers'] ) );
					}
				}

				// Save and update triggers.
				$automatic_action = '';
				foreach ( $triggers as $trigger ) {
					$level            = $trigger['level'];
					$option_value     = $trigger['option'];
					$automatic_action = $trigger['action'];
					$ranking_position = $trigger['ranking_position'];
					$days             = $trigger['days'];

					update_option( 'wtai_trigger_action_' . $level, $option_value );
					update_option( 'wtai_trigger_action_ranking_position_' . $level, $ranking_position );
					update_option( 'wtai_trigger_action_days_' . $level, $days );
				}

				// Save triggers in the API.
				$record_types = array( 'product', 'category' );
				foreach ( $record_types as $record_type ) {
					$triggers_parsed = array();

					foreach ( $triggers as $trigger ) {
						$level             = $trigger['level'];
						$option_value      = $trigger['option'];
						$option_item_value = $trigger['value'];
						$automatic_action  = $trigger['action'];
						$product_fields    = $trigger['productFields'];
						$category_fields   = $trigger['categoryFields'];
						$ranking_position  = $trigger['ranking_position'];
						$days              = $trigger['days'];

						$product_fields_array  = explode( ',', $product_fields );
						$category_fields_array = explode( ',', $category_fields );

						$text_types = array();
						if ( 'product' === $record_type ) {
							foreach ( $product_fields_array as $ko_text_type ) {
								$text_types[] = strtolower( apply_filters( 'wtai_field_conversion', $ko_text_type, 'product' ) );
							}
						} else {
							foreach ( $category_fields_array as $ko_text_type ) {
								$text_types[] = strtolower( apply_filters( 'wtai_field_conversion', $ko_text_type, 'category' ) );
							}
						}

						$level_key_api              = apply_filters( 'wtai_get_difficulty_trigger_action_mapping', $level, 1 );
						$option_value_api           = apply_filters( 'wtai_get_trigger_action_mapping', $option_value, 1 );
						$automatic_action_value_api = apply_filters( 'wtai_get_automatic_text_optimization_mapping', $automatic_action, 1 );

						$triggers_parsed[ $level_key_api ] = array(
							'option' => $option_value_api,
							'value'  => $option_item_value,
						);
					}

					$triggers_per_record_type[ $record_type ] = $triggers_parsed;

					$record_api_results = apply_filters( 'wtai_save_optimization_pipeline_triggers', array(), 0, $record_type, $triggers_parsed );

					if ( 200 === intval( $record_api_results['http_header'] ) ) {
						$record_api_result_data = json_decode( $record_api_results['result'], true );

						$api_data[ $record_type ] = $record_api_result_data;
					}

					$api_results[ $record_type ] = $record_api_results;
				}

				$access = 1;

				$results = array(
					'api_data'                 => $api_data,
					'api_results'              => $api_results,
					'triggers'                 => $triggers,
					'triggers_per_record_type' => $triggers_per_record_type,
				);

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}
}

new WTAI_Global_Settings();
