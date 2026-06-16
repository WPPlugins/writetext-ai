<?php
/**
 * API Services class for WTAI
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

require_once WTAI_ABSPATH . 'includes/traits/class-wtai-api-services-transport-trait.php';

/**
 * API services class.
 */
class WTAI_API_Services extends WTAI_Init {
	use WTAI_API_Services_Transport_Trait;

	/**
	 * API base url.
	 *
	 * @var string
	 */
	public $api_base_url = '';

	/**
	 * Construct class.
	 */
	public function __construct() {
		$this->define_vars();
		$this->init_hooks();
	}

	/**
	 * Define variables.
	 */
	public function define_vars() {
		$this->set_base_api_url();
	}

	/**
	 * Initialize hooks.
	 */
	public function init_hooks() {
		add_action( 'init', array( $this, 'get_token_process' ) );

		// Updated to check on ajax call asynchronously. This was originally checked on admin_init hook.
		add_action( 'admin_init', array( $this, 'validate_etag_token' ), 10, 2 );

		// Filters.
		add_filter( 'wtai_generate_options_text', array( $this, 'get_generate_options_text' ), 10, 3 );
		add_filter( 'wtai_generate_product_text', array( $this, 'get_generate_product_text' ), 10, 3 );
		add_filter( 'wtai_generate_history', array( $this, 'get_generate_history' ), 10, 4 );
		add_filter( 'wtai_generate_product_status', array( $this, 'get_generate_product_status' ), 10, 5 );
		add_filter( 'wtai_generate_product_bulk', array( $this, 'get_generate_product_bulk' ), 10, 2 );
		add_filter( 'wtai_generate_product_bulk_cancel', array( $this, 'get_generate_product_bulk_cancel' ), 10, 2 );
		add_filter( 'wtai_generate_product_bulk_queue_all', array( $this, 'get_generate_product_bulk_queue_all' ), 10, 1 );

		// Store.
		add_filter( 'wtai_stored_generate_text', array( $this, 'add_generate_product_text' ), 10, 2 );

		// Settings.
		add_filter( 'wtai_field_conversion', array( $this, 'get_metakey_to_apikey' ), 10, 2 );

		// Filters.
		add_filter( 'wtai_filter_endpoint', array( $this, 'get_filter_endpoint' ), 10 );
		add_filter( 'wtai_generate_text_filters', array( $this, 'get_generate_text_filters' ), 10, 3 );
		add_filter( 'wtai_global_rule_fields', array( $this, 'get_global_rule_fields' ), 10 );

		add_filter( 'wtai_web_token', array( $this, 'get_web_token_callback' ), 10 );
		add_filter( 'wtai_force_refresh_user_token', array( $this, 'force_refresh_user_token' ), 10, 1 );

		add_action( 'wtai_default_generate_text_filters', array( $this, 'process_default_generate_text_filters' ), 10 );

		add_filter( 'wtai_get_suggested_audiences_text', array( $this, 'get_suggested_audiences_text' ), 10, 4 );

		add_filter( 'wtai_set_custom_audience_text', array( $this, 'set_custom_audience_text' ), 10, 3 );

		add_filter( 'wtai_generate_keywordanalysis_location', array( $this, 'get_keywordanalysis_location' ), 10 );

		add_filter( 'wtai_get_generate_bulk_data', array( $this, 'get_generate_bulk_data' ), 10, 5 );

		add_filter( 'wtai_generate_product_bulk_retry', array( $this, 'writetextai_generate_product_bulk_retry' ), 10, 2 );

		add_filter( 'wtai_get_credits_count', array( $this, 'get_credits_count' ), 10, 1 );

		add_filter( 'wtai_check_connect_token_api', array( $this, 'check_connect_token_api' ), 10, 2 );

		add_filter( 'wtai_get_api_region', array( $this, 'get_api_region' ), 10, 2 );

		add_filter( 'wtai_record_product_reviewed_api', array( $this, 'record_product_reviewed' ), 10, 4 );
		add_filter( 'wtai_validate_etag_token_expired', array( $this, 'validate_etag_token_expired' ), 10, 1 );
		add_filter( 'wtai_get_data_via_api', array( $this, 'get_data_via_api_filter' ), 10, 6 );
		add_filter( 'wtai_get_deactivation_questions', array( $this, 'get_deactivation_questions' ), 10, 1 );
		add_filter( 'wtai_submit_deactivation_survey', array( $this, 'submit_deactivation_survey' ), 10, 2 );

		add_action( 'admin_init', array( $this, 'check_premium_account' ) );

		add_filter( 'wtai_get_product_extension_review', array( $this, 'get_product_extension_review' ), 10, 2 );
		add_filter( 'wtai_save_product_extension_review', array( $this, 'save_product_extension_review' ), 10, 4 );
		add_filter( 'wtai_get_review_product_extension_status', array( $this, 'get_review_product_extension_status' ), 10, 3 );
		add_filter( 'wtai_get_product_image_from_api', array( $this, 'get_product_image_from_api' ), 10, 5 );
		add_filter( 'wtai_save_product_image_to_api', array( $this, 'save_product_image_to_api' ), 10, 6 );
		add_filter( 'wtai_generate_alt_text_for_images', array( $this, 'generate_alt_text_for_images' ), 10, 5 );
		add_filter( 'wtai_get_alt_text_for_images', array( $this, 'get_alt_text_for_images' ), 10, 4 );
		add_filter( 'wtai_get_alt_text_for_image', array( $this, 'get_alt_text_for_image' ), 10, 4 );

		add_filter( 'wtai_save_alt_text_for_image_api', array( $this, 'save_alt_text_for_image_api' ), 10, 2 );
		add_filter( 'wtai_save_alt_text_for_image_batch_api', array( $this, 'save_alt_text_for_image_batch_api' ), 10, 2 );
		add_filter( 'wtai_get_available_credits', array( $this, 'get_available_credits' ), 10, 1 );

		add_action( 'wtai_record_installation_statistics', array( $this, 'record_installation_statistics' ), 10, 2 );

		add_filter( 'wtai_record_alt_image_id_reviewed_api', array( $this, 'record_alt_image_id_reviewed_api' ), 10, 4 );

		add_filter( 'wtai_get_ranked_keywords', array( $this, 'get_ranked_keywords' ), 10, 4 );

		// Category generate.
		add_filter( 'wtai_generate_category_options_text', array( $this, 'generate_category_options_text' ), 10, 3 );
		add_filter( 'wtai_generate_category_text', array( $this, 'get_generate_category_text' ), 10, 3 );
		add_filter( 'wtai_stored_generate_category_text', array( $this, 'add_generate_category_text' ), 10, 2 );
		add_filter( 'wtai_record_category_reviewed_api', array( $this, 'record_category_reviewed_api' ), 10, 4 );
		add_filter( 'wtai_generate_category_status', array( $this, 'get_generate_category_status' ), 10, 4 );
		add_filter( 'wtai_record_freemium_seen_api', array( $this, 'record_freemium_seen_api' ), 10, 1 );
		add_filter( 'wtai_check_freemium_badge_display', array( $this, 'check_freemium_badge_display' ), 10, 1 );

		// Keywords api calls.
		add_filter( 'wtai_save_manual_keywords', array( $this, 'save_manual_keywords' ), 10, 4 );
		add_filter( 'wtai_get_manual_keywords', array( $this, 'get_manual_keywords' ), 10, 3 );
		add_filter( 'wtai_get_optimized_keywords', array( $this, 'get_optimized_keywords' ), 10, 3 );
		add_filter( 'wtai_do_keyword_optimization', array( $this, 'do_keyword_optimization' ), 10, 5 );
		add_filter( 'wtai_delete_keyword_optimization', array( $this, 'delete_keyword_optimization' ), 10, 3 );
		add_filter( 'wtai_save_pipeline_keyword', array( $this, 'save_pipeline_keyword' ), 10, 4 );
		add_filter( 'wtai_create_new_keyword_pipeline', array( $this, 'create_new_keyword_pipeline' ), 10, 4 );
		add_filter( 'wtai_save_existing_keyword_pipeline', array( $this, 'save_existing_keyword_pipeline' ), 10, 5 );
		add_filter( 'wtai_delete_keyword_pipeline', array( $this, 'delete_keyword_pipeline' ), 10, 4 );
		add_filter( 'wtai_restore_keyword_pipeline', array( $this, 'restore_keyword_pipeline' ), 10, 3 );
		add_filter( 'wtai_lock_keyword_pipeline', array( $this, 'lock_keyword_pipeline' ), 10, 4 );
		add_filter( 'wtai_unlock_keyword_pipeline', array( $this, 'unlock_keyword_pipeline' ), 10, 4 );
		add_filter( 'wtai_get_keyword_snapshot', array( $this, 'get_keyword_snapshot' ), 10, 5 );
		add_filter( 'wtai_create_new_keyword_snapshot', array( $this, 'create_new_keyword_snapshot' ), 10, 3 );
		add_filter( 'wtai_save_optimization_pipeline_triggers', array( $this, 'save_optimization_pipeline_triggers' ), 10, 4 );
		add_filter( 'wtai_save_optimization_pipeline_cbp_triggers', array( $this, 'save_optimization_pipeline_cbp_triggers' ), 10, 5 );

		add_filter( 'wtai_get_record_keyword_optimization_states', array( $this, 'get_record_keyword_optimization_states' ), 10, 4 );
		add_filter( 'wtai_get_record_keyword_optimization_list', array( $this, 'get_record_keyword_optimization_list' ), 10, 5 );

		add_filter( 'wtai_update_keyword_optimization', array( $this, 'update_keyword_optimization' ), 10, 4 );

		add_filter( 'wtai_get_free_to_premium_flag', array( $this, 'get_free_to_premium_flag' ), 10, 1 );
		add_filter( 'wtai_set_free_to_premium_flag', array( $this, 'set_free_to_premium_flag' ), 10, 1 );

		add_filter( 'wtai_delete_ranking_keywords', array( $this, 'delete_ranking_keywords' ), 10, 4 );

		add_filter( 'wtai_get_alt_text_image_status', array( $this, 'get_alt_text_image_status' ), 10, 4 );

		// CRON actions.
		add_action( 'wtai_process_keyword_analysis_image_sync', array( $this, 'process_keyword_analysis_image_sync' ), 10 );
		add_action( 'wtai_daily_new_products_tagging_process', array( $this, 'daily_new_products_tagging_process' ), 10 );

		add_filter( 'wtai_get_cron_ping_time', array( $this, 'get_cron_ping_time' ), 10, 1 );
		add_filter( 'wtai_set_cron_ping_time', array( $this, 'set_cron_ping_time' ), 10, 1 );

		add_filter( 'wtai_send_new_products_to_api', array( $this, 'send_new_products_to_api' ), 10, 4 );
		add_filter( 'wtai_send_new_products_email_to_api', array( $this, 'send_new_products_email_to_api' ), 10, 1 );
		add_filter( 'wtai_send_auto_transfer_email_to_api', array( $this, 'send_auto_transfer_email_to_api' ), 10, 2 );
		add_filter( 'wtai_send_bulk_transfer_email_to_api', array( $this, 'send_bulk_transfer_email_to_api' ), 10, 2 );

		add_filter( 'wtai_register_site_domains', array( $this, 'register_site_domains' ), 10, 3 );
		add_filter( 'wtai_get_current_template_settings', array( $this, 'get_current_template_settings' ), 10, 2 );

		add_filter( 'wtai_set_tier_flag', array( $this, 'set_tier_flag' ), 10, 2 );

		add_filter( 'wtai_generate_archive_record', array( $this, 'generate_archive_record' ), 10, 3 );
		add_filter( 'wtai_generate_archive_record_image', array( $this, 'generate_archive_record_image' ), 10, 2 );

		add_action( 'wtai_record_logging', array( $this, 'record_logging' ), 10, 3 );

		add_filter( 'wtai_generate_request_data_by_id', array( $this, 'get_generate_request_data_by_id' ), 10, 2 );

		// Custom notification.
		add_filter( 'wtai_send_custom_notification', array( $this, 'send_custom_notification' ), 10, 2 );

		// Set default tone, style and audience on setup.
		add_filter( 'wtai_set_default_tone_style_audience', array( $this, 'set_default_tone_style_audience' ), 10, 1 );

		add_filter( 'wtai_get_training_models', array( $this, 'get_training_models' ), 10, 2 );

		// Get eTag API call.
		add_filter( 'wtai_get_etag', array( $this, 'get_etag' ), 10, 4 );

		// Send bulk transfer request to API.
		add_filter( 'wtai_send_bulk_transfer_request_to_api', array( $this, 'send_bulk_transfer_request_to_api' ), 10, 2 );

		// Send rest API auth data to the API.
		add_filter( 'wtai_send_rest_api_auth_data_to_api', array( $this, 'send_rest_api_auth_data_to_api' ), 10, 2 );

		add_filter( 'wtai_check_api_rest_ping', array( $this, 'check_api_rest_ping' ), 10, 1 );
		add_filter( 'wtai_get_platform_settings', array( $this, 'get_platform_settings' ), 10, 1 );

		add_filter( 'wtai_get_template_data', array( $this, 'get_template_data' ), 10, 2 );
	}

	/**
	 * Get the API base URL.
	 */
	public function set_base_api_url() {
		$api_base_url = wtai_get_api_base_url();

		$this->api_base_url = $api_base_url;
	}

	/**
	 * Get token process.
	 */
	public function get_token_process() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( is_admin() && is_user_logged_in() && ( isset( $_GET['page'] ) && 'write-text-ai' === $_GET['page'] ) &&
			isset( $_GET['token'] ) && ! empty( $_GET['token'] ) && // phpcs:ignore WordPress.Security.NonceVerification
			isset( $_GET['region'] ) && ! empty( $_GET['region'] ) // phpcs:ignore WordPress.Security.NonceVerification
			) {

			$get_token_value = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

			if ( $get_token_value ) {
				// Lets make sure it is fresh.
				update_option( 'wtai_api_token', '' );
				update_option( 'wtai_api_token_time', '' );
				update_option( 'wtai_api_token_last_checked', '' );

				// Reset user tokens for current site only.
				wtai_reset_user_tokens( true ); // Lets reset all current user tokens so they can generate a new one once installation is done.

				$is_token_expired = wtai_is_token_expired( true );

				if ( ! $is_token_expired ) {
					wtai_reset_user_preferences( 'setup' ); // Lets reset all user preferences so they can start fresh.
				}

				$region = isset( $_GET['region'] ) ? sanitize_text_field( wp_unslash( $_GET['region'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				if ( $region ) {
					update_option( 'wtai_api_base_url', $region );

					$this->api_base_url = $region;
				}

				// Lets get a new token.
				$token = $this->get_connect_token_api( $get_token_value );
			} else {
				$token = '';
			}

			if ( $token ) {
				define( 'WTAI_DOING_INSTALLATION', true );

				// Record deactivation statistics.
				if ( ! $is_token_expired ) {
					do_action( 'wtai_record_installation_statistics', 'Linked webshop', 0 );
				}

				// Reset site UID.
				update_option( 'wtai_site_uid', '' );
				wtai_update_site_uid();

				$token_old = get_option( 'wtai_api_token_old', '' );

				if ( $token_old !== $get_token_value && ! $is_token_expired ) {
					// Reset last activity records for product and category.
					wtai_reset_product_activity_meta();
					wtai_reset_category_activity_meta();
				}

				update_option( 'wtai_api_token_old', '' );
				update_option( 'wtai_api_token', $get_token_value );
				update_option( 'wtai_api_token_time', strtotime( '+364 Days' ) );
				update_option( 'wtai_api_token_last_checked', strtotime( current_time( 'mysql' ) ) );
				update_option( 'wtai_api_token_expired', '0' );

				$retry_attempted = get_option( 'wtai_api_token_retry_attempted', '0' );

				update_option( 'wtai_api_token_retry_attempted_old', $retry_attempted );
				update_option( 'wtai_api_token_retry_attempted', '0' );

				do_action( 'wtai_default_generate_text_filters' );

				$installation_step = intval( get_option( 'wtai_installation_step', 1 ) );

				if ( 1 === $installation_step ) {
					$seo_lists        = apply_filters( 'wtai_seo_plugin_list_filters', $seo_lists );
					$seo_status       = isset( $seo_lists['status'] ) ? $seo_lists['status'] : '';
					$seo_list_results = isset( $seo_lists['results'] ) ? $seo_lists['results'] : array();

					if ( 'one_active' === $seo_status && $seo_list_results ) {
						// Get active SEO plugin.
						$active_seo_plugin = '';
						foreach ( $seo_list_results as $seo_id => $seo_data ) {
							if ( 'active' === $seo_data['status'] ) {
								$active_seo_plugin = $seo_id;
								break;
							}
						}

						if ( $active_seo_plugin ) {
							update_option( 'wtai_installation_step', 5 );
							update_option( 'wtai_installation_source', $active_seo_plugin );

							// Set default tone, style and audience on setup.
							apply_filters( 'wtai_set_default_tone_style_audience', array() );

							// Lets update the cron ping time.
							wtai_send_cron_ping_time_to_api();

							// Remove existing rest api keys so we can create a new one..
							wtai_remove_rest_api_keys();

							$rest_nonce = wp_create_nonce( 'wtai-create-rest-token-nonce' );

							// Create WTAI rest token.
							apply_filters( 'wtai_create_rest_token', array( 'nonce' => $rest_nonce ) );
						} else {
							update_option( 'wtai_installation_step', 2 );
						}
					} else {
						update_option( 'wtai_installation_step', 2 );
					}
				} elseif ( $is_token_expired || 5 === $installation_step ) {
					// Remove existing rest api keys so we can create a new one..
					wtai_remove_rest_api_keys();

					// Create a new rest token.
					$rest_nonce = wp_create_nonce( 'wtai-create-rest-token-nonce' );

					// Create WTAI rest token.
					apply_filters( 'wtai_create_rest_token', array( 'nonce' => $rest_nonce ) );
				}
			}

			// Redirect back to wta.
			wp_safe_redirect( admin_url( 'admin.php?page=write-text-ai' ) );
			exit;
		}
	}

	/**
	 * Get the filter endpoint.
	 *
	 * @param string $endpoints Endpoint types.
	 */
	public function get_filter_endpoint( $endpoints ) {
		$endpoints = array( 'Tones', 'Styles', 'Audiences', 'FormalLanguages', 'FormalLanguageSupport', 'disallowedCombinations' );
		return $endpoints;
	}

	/**
	 * Get the metakey to apikey mapping.
	 *
	 * @param string $meta_key Meta key to check.
	 * @param string $record_type Record type.
	 */
	public function get_metakey_to_apikey( $meta_key, $record_type = 'product' ) {
		if ( 'category' === strtolower( $record_type ) ) {
			if ( 'page_title' === $meta_key ) {
				$meta_key = 'category_page_title';
			}
			if ( 'page_description' === $meta_key ) {
				$meta_key = 'category_page_description';
			}
			if ( 'open_graph' === $meta_key ) {
				$meta_key = 'category_open_graph';
			}
		}

		$parsed_key = '';
		switch ( $meta_key ) {
			case 'page_title':
				$parsed_key = 'page title';
				break;
			case 'category_page_title':
				$parsed_key = 'category page title';
				break;
			case 'page_description':
				$parsed_key = 'page description';
				break;
			case 'category_page_description':
				$parsed_key = 'category page description';
				break;
			case 'product_excerpt':
				$parsed_key = 'excerpt';
				break;
			case 'product_description':
				$parsed_key = 'product description';
				break;
			case 'category_description':
				$parsed_key = 'category description';
				break;
			case 'long_product_description':
				$parsed_key = 'long description';
				break;
			case 'long':
				$parsed_key = 'long description';
				break;
			case 'short':
				$parsed_key = 'short description';
				break;
			case 'open_graph':
				$parsed_key = 'open graph text';
				break;
			case 'category_open_graph':
				$parsed_key = 'category open graph text';
				break;
			case 'page title':
				$parsed_key = 'page_title';
				break;
			case 'category page title':
				$parsed_key = 'page_title';
				break;
			case 'page description':
				$parsed_key = 'page_description';
				break;
			case 'category page description':
				$parsed_key = 'page_description';
				break;
			case 'excerpt':
				$parsed_key = 'product_excerpt';
				break;
			case 'product description':
				$parsed_key = 'product_description';
				break;
			case 'long description':
				$parsed_key = 'long_product_description';
				break;
			case 'open graph text':
				$parsed_key = 'open_graph';
				break;
			case 'category open graph text':
				$parsed_key = 'open_graph';
				break;
			case 'category description':
				$parsed_key = 'category_description';
				break;
			case 'not_generated':
				$parsed_key = '';
				break;
			case 'generated':
				$parsed_key = 'Generated';
				break;
			case 'transfered':
			case 'transferred':
				$parsed_key = 'Transferred';
				break;
			case 'edited':
				$parsed_key = 'Edited';
				break;
			case 'reviewed':
				$parsed_key = 'Reviewed';
				break;
			case 'for_transferring':
				$parsed_key = 'ForTransferring';
				break;
			default:
				$parsed_key = $meta_key;
				break;
		}

		return $parsed_key;
	}

	/**
	 * Validate etag token.
	 *
	 * @param string $force_reset Force reset.
	 * @param bool   $force_check Force check.
	 */
	public function validate_etag_token( $force_reset = '', $force_check = false ) {
		global $pagenow;

		$check_etag = false;
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( is_user_logged_in() &&
			( ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) // phpcs:ignore WordPress.Security.NonceVerification
			|| ( isset( $pagenow ) && 'plugins.php' === $pagenow ) ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
			$check_etag = true;
		}

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( $is_ajax && isset( $_REQUEST['action'] ) && 'wtai_check_api_status' === $_REQUEST['action'] ) {
			$check_etag = true;
		}

		if ( $force_check ) {
			$check_etag = true;
		}

		if ( ! $check_etag ) {
			return;
		}

		$token = $this->get_web_token();

		if ( ! $token ) {
			update_option( 'wtai_force_version_update', '' );
			update_option( 'wtai_latest_version_outdated', '' );
			update_option( 'wtai_latest_version_available', '' );
			update_option( 'wtai_latest_version_message', '' );

			return;
		}

		$content = apply_filters( 'wtai_get_etag', array(), true, '', 'function: validate_etag_token' );

		if ( 200 === intval( $content['http_header'] ) ) {
			$content['result'] = json_decode( $content['result'], true );

			// Check if plugin version is outdated.
			$response_headers = $content['headers'];

			$wtai_version = wtai_get_version();
			$wtai_version = str_replace( '-dev', '', $wtai_version );

			if ( isset( $response_headers['writetextai-latestversion'] ) ) {
				if ( isset( $response_headers['writetextai-latestversion'][0] )
					&& version_compare( $response_headers['writetextai-latestversion'][0], $wtai_version, '>' ) ) {
					$latest_plugin_version = isset( $response_headers['writetextai-pluginversionmessage'] ) ? $response_headers['writetextai-pluginversionmessage'][0] : '';

					if ( ! $latest_plugin_version ) {
						$latest_plugin_version = __( 'This WriteText.ai plugin version is outdated. Please update to the latest version.', 'writetext-ai' );
					}

					update_option( 'wtai_force_version_update', '' );
					update_option( 'wtai_latest_version_outdated', '1' );
					update_option( 'wtai_latest_version_available', $response_headers['writetextai-latestversion'][0] );
					update_option( 'wtai_latest_version_message', $latest_plugin_version );
				} else {
					update_option( 'wtai_force_version_update', '' );
					update_option( 'wtai_latest_version_outdated', '' );
					update_option( 'wtai_latest_version_available', '' );
					update_option( 'wtai_latest_version_message', '' );
				}
			} else {
				update_option( 'wtai_force_version_update', '' );
				update_option( 'wtai_latest_version_outdated', '' );
				update_option( 'wtai_latest_version_available', '' );
				update_option( 'wtai_latest_version_message', '' );
			}
		} elseif ( 400 === intval( $content['http_header'] ) ) {
				$result = json_decode( $content['result'], true );

				$latest_plugin_version = __( 'This WriteText.ai plugin version is outdated. Please update to the latest version.', 'writetext-ai' );
			if ( isset( $result['error'] ) ) {
				$latest_plugin_version = $result['error'];
			}

				update_option( 'wtai_force_version_update', '1' );
				update_option( 'wtai_latest_version_outdated', '1' );
				update_option( 'wtai_latest_version_available', '' );
				update_option( 'wtai_latest_version_message', $latest_plugin_version );
		} else {
			update_option( 'wtai_force_version_update', '' );
			update_option( 'wtai_latest_version_outdated', '' );
			update_option( 'wtai_latest_version_available', '' );
			update_option( 'wtai_latest_version_message', '' );
		}
	}

	/**
	 * Get generate bulk data.
	 *
	 * @param array  $output Output.
	 * @param array  $jobs Jobs.
	 * @param bool   $get_generated_texts Get generated texts.
	 * @param bool   $show_hidden Show hidden.
	 * @param string $failed_displayed Failed displayed.
	 */
	public function get_generate_bulk_data( $output = array(), $jobs = array(), $get_generated_texts = true, $show_hidden = false, $failed_displayed = '' ) {
		if ( ! $jobs ) {
			return;
		}

		$display_estimate = false;

		$estimated_text        = __( 'Estimated time remaining', 'writetext-ai' );
		$cancelling_text_label = wtai_get_cancelling_text();

		$meta_keys = apply_filters( 'wtai_fields', array() );
		$meta_keys = array_keys( $meta_keys );

		$current_user       = wp_get_current_user();
		$current_user_id    = $current_user->ID;
		$current_user_email = $current_user->user_email;

		$is_doing_ko = 0;

		$generated_texts = array();

		$shown_show = false;

		ob_start();

		$job_ctr                     = 0;
		$total_jobs                  = count( $jobs );
		$jobs_user_ids               = array();
		$job_loader_data             = array();
		$job_completed_data          = array();
		$has_ongoing_generation_jobs = 0;
		$has_ongoing_transfer_jobs   = 0;
		$has_error                   = false;
		$own_generate_job            = 0;
		$own_transfer_job            = 0;

		$finished_product_ids = array();

		if ( $jobs ) {
			$ok_ctr = 0;
			foreach ( $jobs as $job ) {
				$request_id            = $job['request_id'];
				$request               = $job['request'];
				$type                  = $job['type'];
				$is_doing_ko           = $job['is_doing_ko'];
				$is_doing_bulk_ko_only = $job['is_doing_bulk_ko_only'];

				$job_status        = '';
				$job_is_cancelled  = false;
				$job_is_cancelling = false;
				$job_is_failed     = false;

				$generation_timed_out          = false;
				$generation_timed_out_nonowner = false;
				$is_ok_enabled                 = false;
				$generation_text_label         = '';
				$failed_count_label            = '';
				$has_ko_analysis               = false;
				if ( 'generate' === $type ) {
					$request_job_status = $request['status'];

					// Get bulk percentage.
					$completed_ids       = $request['completedIds'] ? $request['completedIds'] : array();
					$failed_ids          = $request['failedIds'] ? $request['failedIds'] : array();
					$queued_ids          = $request['queuedIds'] ? $request['queuedIds'] : array();
					$running_ids         = $request['runningIds'] ? $request['runningIds'] : array();
					$failed_transfer_ids = $request['failedTransferIds'] ? $request['failedTransferIds'] : array();
					$user_email          = $request['userName'];

					// Get user id by email.
					$user_data = get_user_by( 'email', $user_email );
					$user_id   = $user_data->ID;

					if ( $current_user_email === $user_email ) {
						$own_generate_job = 1;
					}

					$bulk_total    = (int) $request['total'];
					$bulk_failed   = (int) $request['failed'];
					$bulk_sub_type = (int) $request['subType'];
					$bulk_is_done  = (int) $request['is_done'];

					if ( $failed_transfer_ids ) {
						$bulk_failed = $bulk_failed + count( $failed_transfer_ids );
					}

					if ( 1 === $bulk_sub_type || 2 === $bulk_sub_type ) {
						$is_doing_ko = 1;
					}

					$original_completed_ids_count = count( $completed_ids );

					// Remove failed ids from completed ids.
					if ( $failed_ids ) {
						$completed_ids = array_diff( $completed_ids, $failed_ids );
					}

					$bulk_completed = count( $completed_ids );

					if ( 'Completed' === $request_job_status ) {
						$bulk_perc  = 100;
						$job_status = 'done';

						$job_completed_data[] = $job;
					} elseif ( $bulk_completed < $bulk_total ) {
						$bulk_perc  = $bulk_completed / $bulk_total;
						$bulk_perc *= 100;
						$bulk_perc  = number_format( $bulk_perc, 0, '', '' );

						$has_ongoing_generation_jobs = 1;

						if ( 'Failed' === $request_job_status ) {
							$job_status = 'failed';
						} else {
							$job_status = 'ongoing';
						}
					} else {
						$bulk_perc  = 100;
						$job_status = 'done';

						$job_completed_data[] = $job;
					}

					if ( 2 === $bulk_sub_type || $is_doing_bulk_ko_only ) {
						if ( 'Pending' === $request_job_status ) {
							$generation_text_label = wtai_get_queued_bulk_action_text( 'keyword_analysis' );
						} else {
							$generation_text_label = __( 'Keyword analysis currently in progress...', 'writetext-ai' );
						}
					} elseif ( 1 === $bulk_sub_type || $is_doing_ko ) {
						if ( 'Pending' === $request_job_status ) {
							$generation_text_label = wtai_get_queued_bulk_action_text( 'full_automation' );
						} else {
							$generation_text_label = __( 'Running full automation...', 'writetext-ai' );
						}
					} elseif ( 'Pending' === $request_job_status ) {
							$generation_text_label = wtai_get_queued_bulk_action_text( 'generate' );
					} else {
						$generation_text_label = __( 'Generating text...', 'writetext-ai' );
					}

					// Failed count label.
					if ( $bulk_failed > 0 && ( 1 === $bulk_sub_type || 2 === $bulk_sub_type || $is_doing_ko ) ) {
						$has_ko_analysis = true;
					}

					$bulk_remaining = $bulk_total - $bulk_completed;

					// Get bulk estimate count.
					$start = $request['startTime'] ? strtotime( $request['startTime'] ) : '';
					$end   = $request['estimatedEndTime'] ? strtotime( $request['estimatedEndTime'] ) : '';

					if ( isset( $request['estimatedEndTime'] ) && $request['estimatedEndTime'] ) {
						$display_estimate = true;
					}

					$bulk_estimate = '';
					if ( $start && $end && $display_estimate ) {
						if ( $end > $start ) {
							$secs = ( $end - $start );

							// Maybe calculate the estimated time based on the number of products.
							if ( $bulk_total > 0 ) {
								$secs = $secs / $bulk_total;
							}

							// Get the remaining time.
							$remaining_secs = $secs * $bulk_remaining;

							if ( $remaining_secs < 60 ) {
								$remaining_secs = number_format( $remaining_secs, 0, '', '' );
								$secs           = $remaining_secs . ' ' . __( 'second/s', 'writetext-ai' );

								$bulk_estimate = '(' . $estimated_text . ' ' . $secs . ')';
							} else {
								$secs = $remaining_secs / 60;
								$secs = number_format( $secs, 0, '', '' );

								$secs          = $secs . ' ' . __( 'minute/s', 'writetext-ai' );
								$bulk_estimate = '(' . $estimated_text . ' ' . $secs . ')';
							}
						}
					}

					$button_class = 'wtai-bulk-generate-cancel';
					$button       = __( 'Cancel', 'writetext-ai' );
					if ( $bulk_completed === $bulk_total || 'Completed' === $request_job_status || 'Failed' === $request_job_status ) {
						$button_class  = 'wtai-bulk-generate-submit button-primary';
						$button        = __( 'OK', 'writetext-ai' );
						$is_ok_enabled = true;
					}

					if ( 'TimedOut' === $request_job_status ) {
						$generation_timed_out = true;
						$has_error            = true;

						if ( $current_user_email !== $user_email ) {
							$button       = __( 'OK', 'writetext-ai' );
							$button_class = 'wtai-bulk-generate-submit button-primary';

							$generation_timed_out_nonowner = true;
							$is_ok_enabled                 = true;
						}
					}

					if ( 'Cancelled' === $request_job_status ) {
						$job_is_cancelled = true;
						continue; // Lets not display this and clear it from the db.
					}
					if ( 'Cancelling' === $request_job_status ) {
						$job_is_cancelling = true;
					}

					if ( 'Failed' === $request_job_status ) {
						$has_error = true;
						$bulk_perc = 100;

						$job_is_failed = true;
						$button        = __( 'OK', 'writetext-ai' );
						$button_class  = 'wtai-bulk-generate-cancel wtai-bulk-generate-cancel-failed button-primary';

						$bulk_failed_count = count( $failed_ids ) + count( $queued_ids ) + count( $running_ids ) + count( $failed_transfer_ids );
						$bulk_failed       = $bulk_failed_count;

						/* translators: %s: failed count */
						$failed_count_label = '<span class="wtai-bulk-ko-failed-count wtai-bulk-ko-failed-count-stat1">' . sprintf( __( '%s failed', 'writetext-ai' ), $bulk_failed_count ) . '</span>';

						if ( $current_user_email !== $user_email ) {
							$button       = __( 'OK', 'writetext-ai' );
							$button_class = 'wtai-bulk-generate-submit button-primary';

							$generation_timed_out_nonowner = true;
							$is_ok_enabled                 = true;
						}
					}
				} elseif ( 'transfer' === $type ) {
					$request = $job['request'];

					$user_email         = $request['userName'];
					$request_id         = $job['request_id'];
					$request_job_status = $request['status'];

					if ( 'Cancelling' === $request_job_status ) {
						$job_is_cancelling = true;
					}

					// Get user id by email.
					$user_data = get_user_by( 'email', $user_email );
					$user_id   = $user_data->ID;

					$button_class = '';

					$completed_ids = $request['completedIds'] ? $request['completedIds'] : array();
					$failed_ids    = $request['failedIds'] ? $request['failedIds'] : array();
					$queued_ids    = $request['queuedIds'] ? $request['queuedIds'] : array();
					$running_ids   = $request['runningIds'] ? $request['runningIds'] : array();

					if ( $completed_ids ) {
						$completed_ids = array_unique( $completed_ids );
					}

					$original_completed_ids_count = count( $completed_ids );

					$bulk_completed = count( $completed_ids );
					$bulk_total     = (int) $request['total'];
					$bulk_failed    = (int) $request['failed'];

					$bulk_success_ids = array_diff( $completed_ids, $failed_ids );

					$bulk_success_count = count( $bulk_success_ids );

					if ( $bulk_completed < $bulk_total ) {
						$bulk_perc  = $bulk_completed / $bulk_total;
						$bulk_perc *= 100;
						$bulk_perc  = number_format( $bulk_perc, 0, '', '' );

						$has_ongoing_transfer_jobs = 1;
						$job_status                = 'ongoing';
					} else {
						$bulk_perc            = 100;
						$job_status           = 'done';
						$job_completed_data[] = $job;
						$is_ok_enabled        = true;
					}

					$bulk_remaining = $bulk_total - $bulk_completed;

					if ( $current_user_email === $user_email ) {
						$own_transfer_job = 1;
					}

					$bulk_estimate = '';
					$bulk_sub_type = (int) $request['subType'];
				}

				if ( $is_ok_enabled ) {
					$finished_product_ids = array_merge( $finished_product_ids, $completed_ids );
				}

				$is_own_generation = 'yes';
				if ( $current_user_email !== $user_email ) {
					if ( 100 !== $bulk_perc ) {
						if ( ! $generation_timed_out_nonowner ) {
							$button_class .= ' disabled ';
						}
					}

					$is_own_generation = 'no';
				}

				if ( $job_is_cancelling ) {
					$button_class .= ' disabled ';
				}

				// Disable cancel button for generation <= 2 products.
				if ( is_array( $queued_ids ) && count( $queued_ids ) <= 0 && 'generate' === $type && 'done' !== $job_status && 'failed' !== $job_status ) {
					$button_class .= ' disabled ';
				}

				$loader_container_class = '';
				if ( $job_ctr > 0 ) {
					$loader_container_class = 'wtai-loading-estimate-time-container-others';
				}

				if ( $is_ok_enabled ) {
					++$ok_ctr;
				}

				$loader_container_class .= ' wtai-loading-estimate-time-container-user-' . $user_id;
				$loader_container_class .= ' wtai-loading-estimate-time-container-' . $type;

				if ( $job_is_failed ) {
					$loader_container_class .= ' wtai-failed';
				}

				if ( $bulk_failed > 0 ) {
					$loader_container_class .= ' wtai-bulk-has-failed ';
				}

				if ( 100 === $bulk_perc ) {
					$loader_container_class .= ' wtai-done ';
				}

				if ( 'generate' === $type ) {
					if ( ( 1 === intval( $is_doing_ko ) || 1 === intval( $is_doing_bulk_ko_only ) ) ) {
						$loader_container_class .= ' wtai-bulk-has-ko ';

						if ( 1 !== intval( $is_doing_bulk_ko_only ) ) {
							$loader_container_class .= ' wtai-bulk-has-generate ';
						}
					} else {
						$loader_container_class .= ' wtai-bulk-has-generate ';
					}
				}
				?>
				<div class="wtai-loading-estimate-time-container wtai-loading-estimate-time-container-<?php echo esc_attr( $job_ctr ); ?> <?php echo esc_attr( $loader_container_class ); ?> <?php echo esc_attr( 'wtai-' . $job_status ); ?>" 
					data-completed-ids="<?php echo is_array( $completed_ids ) ? esc_attr( implode( ',', $completed_ids ) ) : ''; ?>" 
					data-is-own="<?php echo esc_attr( $is_own_generation ); ?>" 
					data-user-id="<?php echo esc_attr( $user_id ); ?>" 
					data-user-email="<?php echo esc_attr( $user_email ); ?>" 
					data-job-status="<?php echo esc_attr( $job_status ); ?>"	
					data-request-id="<?php echo esc_attr( $request_id ); ?>"
				>
				<?php
				$class = '';
				if ( 100 === $bulk_perc ) {
					$class = 'wtai-done';
				} else {
					$class = 'wtai-ongoing';
				}

				if ( $generation_timed_out || $job_is_failed ) {
					$class = 'wtai-bulk-error';
				}
				if ( $job_is_cancelling ) {
					$class = 'wtai-bulk-cancelling';
				}
				if ( $job_is_cancelled ) {
					$class = 'wtai-bulk-cancelled';
				}

				if ( $bulk_total === $bulk_failed && ( 1 === intval( $is_doing_ko ) || 1 === intval( $is_doing_bulk_ko_only ) ) ) {
					$class = 'wtai-bulk-error wtai-bulk-error-ko';
				}
				?>
					<?php
					ob_start();
					if ( 'generate' === $type ) {
						?>
					<div class="wtai-loading-details-container wtai-d-flex <?php echo esc_attr( $class ); ?>">
						<div class="wtai-bulk-generate-check-ico-wrap">
							<span class="wtai-bulkgenerate-check-ico" ></span>
						</div>
						<div class="wtai-loading-header-details wtai-d-flex">
							<div class="wtai-bulk-generate-headline-txt-wrapper wtai-d-flex">
								<div class="wtai-loading-header-text">
									<span class="wtai-bulk-generate-headline-txt" data-initial-text="<?php echo wp_kses( __( 'Generating text', 'writetext-ai' ), 'post' ); ?>..." >
										<?php
										if ( $job_is_cancelling ) {
											echo '<span class="wtai-generate-headline-progress-txt">' . wp_kses( $cancelling_text_label, 'post' ) . '</span>';
										} elseif ( $job_is_cancelled ) {
											echo wp_kses( __( 'Cancelled', 'writetext-ai' ), 'post' );
										} elseif ( $job_is_failed ) {
											echo wp_kses( __( 'Error encountered.', 'writetext-ai' ), 'post' );
										} elseif ( 100 === $bulk_perc ) {
											if ( 1 === intval( $is_doing_bulk_ko_only ) ) {
												if ( $bulk_total === $bulk_failed ) {
													echo wp_kses( __( 'Error encountered.', 'writetext-ai' ), 'post' );
												} else {
													echo wp_kses( __( 'Keyword analysis completed.', 'writetext-ai' ), 'post' );
												}
											} elseif ( 1 === intval( $is_doing_ko ) && $bulk_total === $bulk_failed ) {
													echo wp_kses( __( 'Error encountered.', 'writetext-ai' ), 'post' );
											} elseif ( 0 === $bulk_sub_type ) {
													echo wp_kses( __( 'WriteText.ai is done generating text for your selected products.', 'writetext-ai' ), 'post' );
											} elseif ( 1 === $bulk_sub_type ) {
												echo wp_kses( __( 'WriteText.ai has completed full automation for your selected products.', 'writetext-ai' ), 'post' );
											}
										} else {
											echo '<span class="wtai-generate-headline-progress-txt">' . wp_kses( $generation_text_label, 'post' ) . '</span>';
											echo '<span class="wtai-estimated-time">' . wp_kses( $bulk_estimate, 'post' ) . '</span>';
										}
										?>
									</span>									
								</div>							
								
								<?php
								if ( ! $generation_timed_out ) {
									if ( 0 === $bulk_completed && 0 === $bulk_total ) {
										$bulk_completed = 1;
										$bulk_total     = 1;
									}

									$bulk_success_count = $bulk_completed;

									if ( $failed_transfer_ids ) {
										$bulk_success_count = $bulk_success_count - count( $failed_transfer_ids );
									}
									?>
									<div class="wtai-loading-header-number">
										<span>
											<?php
											if ( 'Completed' === $request_job_status || 'Failed' === $request_job_status ) {
												if ( $bulk_success_count > 0 ) {
													?>
													<span class="wtai-loading-header-number-start wtai-bulk-completed-count" >
														<?php
														/* translators: %s: Processed text */
														echo wp_kses( sprintf( __( '%s successful', 'writetext-ai' ), $bulk_success_count ), 'post' );
														?>
													</span>
													<?php
												}
											} elseif ( $bulk_total === $bulk_success_count ) {
												if ( $bulk_failed === $bulk_total ) {
													?>
														<span class="wtai-loading-header-number-start" >
														<?php
														/* translators: %s: Processed text */
														echo wp_kses( sprintf( __( '%s processed', 'writetext-ai' ), $bulk_total ), 'post' );
														?>
														</span>
														<?php
												} else {
													?>
														<span class="wtai-loading-header-number-start" >
														<?php
														/* translators: %s: Processed text */
														echo wp_kses( sprintf( __( '%s processed and successful', 'writetext-ai' ), $bulk_total ), 'post' );
														?>
														</span>
														<?php
												}
											} elseif ( $has_ko_analysis ) {
												?>
														<span class="wtai-loading-header-number-start" >
														<?php
														if ( $bulk_completed !== $bulk_total ) {
															/* translators: %1$d: Processed text, %2$d: Total text */
															echo wp_kses( sprintf( __( '<span class="wtai-bulk-ko-processed-count">%1$d</span> / <span class="wtai-bulk-ko-total-count">%2$d</span> processed, ', 'writetext-ai' ), $original_completed_ids_count, $bulk_total ), 'post' );
														} else {
															/* translators: %1$d: Processed text */
															echo wp_kses( sprintf( __( '<span class="wtai-bulk-ko-processed-count">%1$d</span> processed, ', 'writetext-ai' ), $original_completed_ids_count ), 'post' );
														}
														?>
														</span>
														<span class="wtai-loading-header-number-end" >
														<?php
														/* translators: %s: Completed text */
														echo wp_kses( sprintf( __( '<span class="wtai-bulk-ko-completed-count">%s</span> successful', 'writetext-ai' ), $bulk_success_count ), 'post' );
														?>
														</span>
													<?php } else { ?>
														<span class="wtai-loading-header-number-start" >
															<?php
															/* translators: %1$d: Processed text, %2$d: Total text */
															echo wp_kses( sprintf( __( '<span class="wtai-bulk-ko-processed-count">%1$d</span> / <span class="wtai-bulk-ko-total-count">%2$d</span> processed ', 'writetext-ai' ), $original_completed_ids_count, $bulk_total ), 'post' );
															?>
														</span>
														<span class="wtai-loading-header-number-end" >
															<?php
															/* translators: %s: Completed text */
															echo wp_kses( sprintf( __( 'and <span class="wtai-bulk-ko-completed-count">%s</span> successful', 'writetext-ai' ), $bulk_success_count ), 'post' );
															?>
														</span>
														<?php

													}
													?>
										</span>
										<span class="wtai-loading-header-number-failed">
											<?php
											if ( $has_ko_analysis || ( 'Completed' === $request_job_status || 'Failed' === $request_job_status ) ) {
												if ( $bulk_success_count <= 0 ) {
													/* translators: %s: Failed text */
													echo wp_kses( '<span class="wtai-bulk-ko-failed-count">' . sprintf( __( '%s failed', 'writetext-ai' ), $bulk_failed ) . '</span>', 'post' );
												} elseif ( $bulk_failed > 0 && 100 === $bulk_perc ) {
														/* translators: %s: Failed text */
														echo wp_kses( sprintf( __( ' <span class="wtai-bulk-and-txt">and</span> <span class="wtai-bulk-ko-failed-count">%s failed</span>', 'writetext-ai' ), $bulk_failed ), 'post' );
												} elseif ( 100 !== $bulk_perc ) {
													/* translators: %s: Failed text */
													echo wp_kses( sprintf( __( ' <span class="wtai-bulk-and-txt">and</span> <span class="wtai-bulk-ko-failed-count">%s failed</span>', 'writetext-ai' ), $bulk_failed ), 'post' );
												}
											}
											?>
										</span>
									</div>		
									<?php
								}
								?>
							</div>

							<span class="wtai-generate-username aa" ><?php echo wp_kses( $user_email, 'post' ); ?></span>

							<div class="wtai-loading-loader-msg-wrapper">	
								<div class="wtai-loading-loader-wrapper">
									<div class="wtai-main-loading" <?php echo esc_attr( $bulk_perc ) ? 'style="width:' . esc_attr( $bulk_perc ) . '%"' : ''; ?>></div>
								</div>
							</div>
						</div>
					</div>
					<div class="wtai-loading-actions-container" >
						<a href="#" data-request-id="<?php echo esc_attr( $request_id ); ?>" class="button wtai-action-bulk-generate <?php echo esc_attr( $button_class ); ?>"><?php echo wp_kses( $button, 'post' ); ?></a>
					</div>

						<?php
					} elseif ( 'transfer' === $type ) {
						if ( 100 === $bulk_perc ) {
							$class          = 'wtai-done';
							$bulk_completed = $bulk_total;
						} else {
							$class = 'wtai-ongoing';
						}

						if ( 'Cancelling' === $request_job_status ) {
							$class .= ' wtai-bulk-cancelling';
						}
						?>
						<div class="wtai-loading-details-container wtai-d-flex <?php echo esc_attr( $class ); ?>">
							<div class="wtai-bulk-generate-check-ico-wrap">
								<span class="wtai-bulkgenerate-check-ico" ></span>
							</div>
							<div class="wtai-loading-header-details wtai-d-flex">
								<div class="wtai-bulk-generate-headline-txt-wrapper wtai-d-flex">
									<div class="wtai-loading-header-text">
										<span class="wtai-bulk-generate-headline-txt" >
											<span class="wtai-generate-headline-progress-txt" >
												<?php
												if ( 100 === $bulk_perc ) {
													if ( $bulk_failed > 0 ) {
														echo wp_kses( __( 'Error encountered.', 'writetext-ai' ), 'post' );
													} else {
														echo wp_kses( __( 'Done transferring text for your selected products.', 'writetext-ai' ), 'post' );
													}
												} elseif ( 'Cancelling' === $request_job_status ) {
													echo wp_kses( $cancelling_text_label, 'post' );
												} elseif ( 'Pending' === $request_job_status ) {
													echo wp_kses( wtai_get_queued_bulk_action_text( 'transfer' ), 'post' );
												} else {
													echo wp_kses( __( 'Transferring text...', 'writetext-ai' ), 'post' );
													echo '<span class="wtai-estimated-time"></span>';
												}
												?>
											</span>
										</span>										
									</div>
									<div class="wtai-loading-header-number wtai-loading-header-number-transfer">
										<?php if ( $bulk_failed === $bulk_total ) { ?>
											<span class="wtai-loading-header-number-start" >
												<?php
												/* translators: %s: Processed text */
												echo wp_kses( '<span class="wtai-bulk-ko-failed-count">' . sprintf( __( '%s failed', 'writetext-ai' ), $bulk_failed ) . '</span>', wtai_kses_allowed_html() );
												?>
											</span>
										<?php } elseif ( $bulk_failed > 0 && $bulk_success_count > 0 && $bulk_completed === $bulk_total ) { ?>
											<span class="wtai-loading-header-number-start" >
												<?php
												/* translators: %s: Processed text */
												echo wp_kses( '<span class="wtai-bulk-ko-completed-count">' . sprintf( __( '%s successful', 'writetext-ai' ), $bulk_success_count ) . '</span> <span class="wtai-bulk-ko-failed-count">' . sprintf( __( '%s failed', 'writetext-ai' ), $bulk_failed ) . '</span>', wtai_kses_allowed_html() );
												?>
											</span>
										<?php } elseif ( $bulk_completed < $bulk_total && $bulk_failed > 0 ) { ?>
											<span>
												<span class="wtai-loading-header-number-start">
													<span class="wtai-bulk-ko-processed-count"><?php echo wp_kses_post( $bulk_completed ); ?></span> / <span class="wtai-bulk-ko-total-count"><?php echo wp_kses_post( $bulk_total ); ?> <?php echo wp_kses_post( __( 'processed', 'writetext-ai' ) ); ?>, </span> 
												</span>
												<span class="wtai-loading-header-number-end">
													<?php echo wp_kses_post( __( 'and', 'writetext-ai' ) ); ?>
													<span class="wtai-bulk-ko-failed-count"><?php echo wp_kses_post( $bulk_failed ); ?> <?php echo wp_kses_post( __( 'failed', 'writetext-ai' ) ); ?></span>
												</span>
											</span>
										<?php } elseif ( $bulk_total === $bulk_completed && $bulk_completed === $bulk_total ) { ?>
											<span class="wtai-loading-header-number-start" >
												<?php
												/* translators: %s: Processed text */
												echo wp_kses( sprintf( __( '%s successful', 'writetext-ai' ), $bulk_total ), 'post' );
												?>
											</span>
										<?php } elseif ( $bulk_completed < $bulk_total && $bulk_failed <= 0 ) { ?>
											<span>
												<span class="wtai-loading-header-number-start">
													<span class="wtai-bulk-ko-processed-count"><?php echo wp_kses_post( $bulk_completed ); ?></span> / <span class="wtai-bulk-ko-total-count"><?php echo wp_kses_post( $bulk_total ); ?></span> <?php echo wp_kses_post( __( 'processed', 'writetext-ai' ) ); ?> </span>
													<span class="wtai-loading-header-number-end">
													</span>
											</span>
										<?php } ?>
									</div>
								</div>

								<span class="wtai-generate-username" ><?php echo wp_kses( $user_email, 'post' ); ?></span>
								
								<div class="wtai-loading-loader-msg-wrapper">
									<div class="wtai-loading-loader-wrapper">
										<div class="wtai-main-loading " <?php echo $bulk_perc ? 'style="width:' . esc_attr( $bulk_perc ) . '%"' : ''; ?> ></div>
									</div>
								</div>
							</div>
						</div>
						<div class="wtai-loading-actions-container" >
							<?php
							$remaining_items = $bulk_total - $bulk_completed;

							$button_class = '';
							if ( is_array( $queued_ids ) && count( $queued_ids ) <= 0 ) {
								$button_class .= ' disabled ';
							} elseif ( 'Cancelling' === $request_job_status || 'Cancelled' === $request_job_status ) {
								$button_class .= ' disabled ';
							}

							$button_ok_class     = '';
							$button_cancel_class = '';
							if ( 100 === $bulk_perc ) {
								$button_ok_class     = '';
								$button_cancel_class = 'wtai-bulk-transfer-cancel-btn-hidden';
							} else {
								$button_ok_class     = 'bulk-transfer-ok-btn-hidden';
								$button_cancel_class = '';
							}
							?>
							<a href="#" class="button wtai-action-bulk-transfer-cancel <?php echo esc_attr( $button_class ); ?>" ><?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?></a>
							<a href="#" class="button wtai-action-bulk-transfer button-primary <?php echo esc_attr( $button_class ); ?> <?php echo esc_attr( $button_ok_class ); ?>" ><?php echo wp_kses_post( __( 'OK', 'writetext-ai' ) ); ?></a>
						</div>
						<?php
					}

					$inner_html = ob_get_clean();
					echo wp_kses( $inner_html, wtai_kses_allowed_html() );
					?>
				</div>
				<?php

				$job_loader_data[ $user_email ] = array(
					'job_data' => $job,
					'html'     => $inner_html,
				);

				++$job_ctr;

				// Clear job data after processing.
				unset( $job );
			}
		}

		$html = ob_get_clean();

		$output = array(
			'html'                 => $html,
			'job_loader_data'      => $job_loader_data,
			'job_completed_data'   => $job_completed_data,
			'has_error'            => $has_error,
			'own_generate_job'     => $own_generate_job,
			'own_transfer_job'     => $own_transfer_job,
			'ok_ctr'               => $ok_ctr,
			'finished_product_ids' => $finished_product_ids,
			'is_doing_ko'          => $is_doing_ko,
		);

		// Clean up large variables before returning.
		unset( $job_loader_data, $job_completed_data );

		return $output;
	}

	/**
	 * Get generate text filters
	 *
	 * @param array  $results Results.
	 * @param string $type    Type.
	 * @param string $force   Force.
	 */
	public function get_generate_text_filters( $results = array(), $type = 'Tones', $force = false ) {
		$allow_filters          = apply_filters( 'wtai_filter_endpoint', array() );
		$api_type               = ( $type && in_array( $type, $allow_filters, true ) ) ? $type : 'Tones';
		$get_var_type           = strtolower( $api_type );
		$processed_text_filters = false;

		global $global_style_and_tones;

		$token = $this->get_web_token();

		if ( ! $token ) {
			return ( $global_style_and_tones && isset( $global_style_and_tones[ $api_type ] ) ) ? $global_style_and_tones[ $api_type ] : array();
		}

		if ( ! isset( $global_style_and_tones[ $api_type ] ) || $force ) {
			if ( ! is_array( $global_style_and_tones ) ) {
				$global_style_and_tones = array();
			}

			$language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

			$get_tsa_type               = $get_var_type . '_' . $language;
			$option_ref_value           = get_option( 'wtai_filters_' . $get_tsa_type . '_etag', '' );
			$option_ref_value_last_date = get_option( 'wtai_filters_' . $get_tsa_type . '_global_settings_last_date_checked', '' );
			$current_time               = strtotime( current_time( 'mysql' ) );

			$refresh = false;
			if ( ! $option_ref_value_last_date ) {
				$refresh = true;
			} else {
				$refresh_time_diff = $current_time - $option_ref_value_last_date;
				$diff_minutes      = $refresh_time_diff / 60;

				if ( $diff_minutes >= 30 ) {
					$refresh = true; // Recheck this every 30 minutes.
				}
			}

			// phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $_GET['wtaForceEtagRefresh'] ) && '1' === $_GET['wtaForceEtagRefresh'] ) {
				$refresh = true;
			}

			$fetch_fresh_values = false; // If match, status is 304, if not status is 200.

			if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
				$fetch_fresh_values = true;
				$refresh            = true;
			}

			if ( ! $option_ref_value || $force || $refresh ) {

				if ( $force || $refresh ) {
					$fetch_fresh_values = true;
				}

				$etag_content = apply_filters( 'wtai_get_etag', array(), false, '"' . $option_ref_value . '"', 'function: get_generate_text_filters > ' . $api_type );

				$etag_result                 = json_decode( $etag_content['result'], true );
				$etag_credit_key_with_quotes = '"' . $option_ref_value . '"';
				$etag_key                    = strtolower( $api_type );

				if ( 'disallowedcombinations' === $etag_key ) {
					$etag_key = 'disallowedCombinations';
				}

				if ( 'formallanguages' === $etag_key ) {
					$etag_key = 'formalLanguages';
				}

				if ( 'formallanguagesupport' === $etag_key ) {
					$etag_key = 'formalLanguageSupport';
				}

				// Check if etag is changed.
				if ( isset( $etag_result[ $etag_key ] ) && $etag_result[ $etag_key ] !== $etag_credit_key_with_quotes ) {
					$fetch_fresh_values = true;
				} else {
					$fetch_fresh_values = false;
				}

				if ( 304 === intval( $etag_content['http_header'] ) ) {
					$fetch_fresh_values = false;
				}

				if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
					$fetch_fresh_values = true;
				}

				if ( defined( 'WTAI_SET_API_DEFAULTS' ) && WTAI_SET_API_DEFAULTS ) {
					$fetch_fresh_values = true;
				}

				if ( ! $fetch_fresh_values ) {
					// Lets do nothing since nothing has changed since our last api fetch.
					$processed_text_filters = false;

					$results = get_option( 'wtai_filters_' . $get_tsa_type . '_value', array() );
				} else {
					$additional_url_params = '';

					if ( 'FormalLanguages' === $api_type ) {
						$formal_language = wtai_get_language_code();
						$formal_language = str_replace( '_', '-', $formal_language );

						$formal_language_array = explode( '-', $formal_language );
						$formal_language_only  = $formal_language_array[0];

						$additional_url_params = '?language=' . $formal_language_only;
					}

					$settings = array(
						'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/' . $api_type . $additional_url_params,
					);

					$headers = array(
						'Cache-Control'   => 'no-cache',
						'Authorization'   => 'Bearer ' . $token,
						'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
					);

					$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

					$is_doing_installation = ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) || ( defined( 'WTAI_SET_API_DEFAULTS' ) && WTAI_SET_API_DEFAULTS );

					if ( 200 === intval( $content['http_header'] ) ) {
						$content['result']   = json_decode( $content['result'], true );
						$api_content_results = $content['result'];

						if ( 'disallowedCombinations' === $api_type ) {
							$results[] = $api_content_results[0];
						} else {
							$default_values = array();
							foreach ( $api_content_results as $api_content_result ) {
								switch ( $api_type ) {
									case 'FormalLanguages':
										$value_name = $api_content_result;
										unset( $value_name['id'] );
										$results[ $api_content_result['id'] ] = $value_name;
										break;
									case 'FormalLanguageSupport':
										$value_name = $api_content_result;
										$results[]  = $value_name;
										break;
									default:
										$results[ $api_content_result['id'] ] = $api_content_result['name'];

										if ( 'Tones' === $api_type || 'Styles' === $api_type || 'Audiences' === $api_type ) {
											if ( $api_content_result['default'] ) {
												$default_values[] = $api_content_result['id'];
											}
										}

										break;
								}
							}

							if ( $default_values && ( ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) || ( defined( 'WTAI_SET_API_DEFAULTS' ) && WTAI_SET_API_DEFAULTS ) ) ) {
								$results[ $api_type . '_defaults' ] = $default_values;
							}
						}
					}

					if ( isset( $content['headers']['etag'][0] ) ) {
						if ( ! $is_doing_installation ) {
							unset( $results[ $api_type . '_defaults' ] ); // Unset the temp default values.
						}

						$content['headers']['etag'][0] = str_replace( '"', '', $content['headers']['etag'][0] );
						update_option( 'wtai_filters_' . $get_tsa_type . '_value', $results );
						update_option( 'wtai_filters_' . $get_tsa_type . '_etag', $content['headers']['etag'][0] );
					}
				}

				update_option( 'wtai_filters_' . $get_tsa_type . '_global_settings_last_date_checked', strtotime( current_time( 'mysql' ) ) );
			} else {
				$results = get_option( 'wtai_filters_' . $get_tsa_type . '_value', array() );
			}

			$global_style_and_tones[ $api_type ] = $results;
		}

		return $global_style_and_tones[ $api_type ];
	}

	/**
	 * Get global rule fields.
	 *
	 * @param array $results Results.
	 */
	public function get_global_rule_fields( $results = array() ) {
		global $global_rule_fields;

		$token = $this->get_web_token();
		if ( ! $token ) {
			return $global_rule_fields;
		}

		$check_etag_initial = false;
		if ( ! is_array( $global_rule_fields ) ) {
			$check_etag_initial = true;
		}

		$current_time = strtotime( current_time( 'mysql' ) );

		$refresh_rules_checking = false;

		if ( $check_etag_initial ) {
			$check_etag = false;

			$etag_value = get_option( 'wtai_filters_rules_etag', '' );

			if ( '' !== $etag_value ) {
				$etag_last_checked = get_option( 'wtai_filters_rules_last_date_checked', 0 );
				$etag_last_checked = intval( $etag_last_checked );

				$etag_key_with_quotes = '"' . $etag_value . '"';
				$etag_key             = 'rules';

				$diff_minutes = $current_time - $etag_last_checked;
				$diff_minutes = $diff_minutes / 60;

				if ( $diff_minutes >= 30 ) {
					$check_etag = true; // Recheck this every 30 minutes.
				}

				// Check etag every 30 minutes.
				if ( $check_etag ) {
					$etag_content = apply_filters( 'wtai_get_etag', array(), false, '"' . $etag_value . '"', 'function: get_global_rule_fields' );

					$etag_result = json_decode( $etag_content['result'], true );

					// Check if etag is changed.
					if ( 304 === intval( $etag_content['http_header'] ) ) {
						$refresh_rules_checking = false;
					} elseif ( isset( $etag_result[ $etag_key ] ) && $etag_result[ $etag_key ] !== $etag_key_with_quotes ) {
							$refresh_rules_checking = true;
					} else {
						$refresh_rules_checking = false;
					}
				}
			} else {
				$refresh_rules_checking = true;
			}
		}

		if ( $refresh_rules_checking ) {
			$global_rule_fields = array();
			$language           = apply_filters( 'wtai_language_code', wtai_get_site_language() );
			$get_tsa_type       = 'rules_' . $language;
			$option_ref_value   = get_option( 'wtai_filters_' . $get_tsa_type . '_etag', '' );

			if ( ! $option_ref_value ) {
				$settings = array(
					'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Rules',
				);

				$headers = array(
					'Cache-Control' => 'no-cache',
					'Authorization' => 'Bearer ' . $token,
				);

				$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

				if ( 200 === intval( $content['http_header'] ) ) {
					$content['result'] = json_decode( $content['result'], true );
					$results           = $content['result'];
				}

				if ( isset( $content['headers']['etag'][0] ) ) {
					$content['headers']['etag'][0] = str_replace( '"', '', $content['headers']['etag'][0] );

					update_option( 'wtai_filters_rules_value', $results );
					update_option( 'wtai_filters_rules_etag', $content['headers']['etag'][0] );
					update_option( 'wtai_filters_rules_last_date_checked', $current_time );
				}
			} else {
				$results = get_option( 'wtai_filters_rules_value', array() );
			}

			$global_rule_fields = $results;
		} else {
			$global_rule_fields = get_option( 'wtai_filters_rules_value', array() );
		}

		// Force to 7 for now while waiting for the API in version 2.0.
		if ( isset( $global_rule_fields['maxKeywords'] ) ) {
			$global_rule_fields['maxKeywords'] = WTAI_MAX_KEYWORD;
		}

		return $global_rule_fields;
	}

	/**
	 * Process default generate text filters.
	 */
	public function process_default_generate_text_filters() {
		$resave_opt = get_option( 'wtai_installation_style_and_tone_reset', '' );
		$token      = $this->get_web_token();
		if ( ! $resave_opt && $token ) {
			foreach ( array( 'Tones', 'Styles', 'Audiences' ) as $type ) {

				$settings = array(
					'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/' . $type,
				);
				$headers  = array(
					'Cache-Control'   => 'no-cache',
					'Authorization'   => 'Bearer ' . $token,
					'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
				);
				$content  = $this->get_data_via_api( array(), $settings, $headers, 'GET' );
				if ( 200 === intval( $content['http_header'] ) ) {
					$default_values      = ( 'Styles' === $type ) ? '' : array();
					$content['result']   = json_decode( $content['result'], true );
					$api_content_results = $content['result'];
					foreach ( $api_content_results as $api_content_result ) {
						if ( ! $api_content_result['default'] ) {
							continue;
						}
						if ( 'Styles' === $type ) {
							$default_values = $api_content_result['id'];
							break;
						} else {
							$default_values[] = $api_content_result['id'];
						}
					}
					update_option( 'wtai_installation_' . strtolower( $type ), $default_values );
				}
			}
			update_option( 'wtai_installation_style_and_tone_reset', '1' );
		}
	}

	/**
	 * Get generate options text.
	 *
	 * @param array  $results     Results.
	 * @param string $product_ids Product IDs.
	 * @param array  $fields      Fields.
	 */
	public function get_generate_options_text( $results, $product_ids = null, $fields = array() ) {
		if ( ! empty( $fields ) ) {
			if ( false !== strpos( $product_ids, ',' ) ) {
				$product_ids = explode( ',', $product_ids );
			} else {
				$product_ids = array( $product_ids );
			}

			$is_doing_bulk_generate = $fields['isDoingBulkGenerate'];

			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $product_ids );
			$language = str_replace( '_', '-', $language );

			$language_array = explode( '-', $language );
			$language_code  = $language_array[0];

			// Clear custom product fields transient.
			$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
			$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
			$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

			$do_switch_back = false;
			if ( wtai_is_multilingual_plugin_active() ) {
				$product_language = $language;

				if ( $product_language !== $current_language ) {
					$product_language_code = wtai_get_language_code_from_locale( $product_language );

					if ( function_exists( 'pll_the_languages' ) ) {
						wtai_switch_polylang_language( $product_language_code );
					} elseif ( function_exists( 'icl_get_languages' ) ) {
						global $sitepress;

						$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $product_language_code );
					}

					$do_switch_back = true;
				}
			}

			$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

			$max_keyword_count          = isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD;
			$max_semantic_keyword_count = isset( $global_rule_fields['maxSemanticKeywords'] ) ? $global_rule_fields['maxSemanticKeywords'] : 0;

			$curl_params              = array();
			$curl_params['Type']      = 'Product';
			$curl_params['storeId']   = wtai_get_store_id();
			$curl_params['language']  = $language;
			$curl_params['ipAddress'] = $this->get_client_ip();

			if ( isset( $fields['queue'] ) && 1 === intval( $fields['queue'] ) ) {
				$curl_params['queue'] = true;
			}

			// Force queue true if only one product id.
			if ( 1 === count( $product_ids ) ) {
				$curl_params['queue'] = true;
			}

			$site_localized_countries = wtai_get_site_localized_countries( $language_code );
			if ( $site_localized_countries ) {
				$curl_params['countries'] = $site_localized_countries;
			}

			if ( isset( $fields['includeRankedKeywords'] ) && $fields['includeRankedKeywords'] ) {
				$curl_params['includeRankedKeywords'] = true;
			}

			$generate_only = $fields['generate_only'];

			// Override the other details with special instructions during bulk generation.
			$special_instructions = '';
			if ( isset( $fields['specialInstructions'] ) && $fields['specialInstructions'] ) {
				$special_instructions               = wp_strip_all_tags( $fields['specialInstructions'] );
				$curl_params['specialInstructions'] = ( $special_instructions && isset( $global_rule_fields['maxOtherDetailsLength'] ) ) ? substr( $special_instructions, 0, $global_rule_fields['maxOtherDetailsLength'] ) : $special_instructions;
			}

			$additional_instructions = '';
			if ( isset( $fields['additionalInstructions'] ) && $fields['additionalInstructions'] ) {
				$additional_instructions            = wp_strip_all_tags( $fields['additionalInstructions'] );
				$curl_params['specialInstructions'] = ( $additional_instructions && isset( $global_rule_fields['maxOtherDetailsLength'] ) ) ? substr( $additional_instructions, 0, $global_rule_fields['maxOtherDetailsLength'] ) : $additional_instructions;
			}

			if ( isset( $fields['auto_transfer'] ) && 1 === intval( $fields['auto_transfer'] ) ) {
				$curl_params['forPublishing'] = true;
			}

			$error_images = array();
			if ( isset( $fields['error_images'] ) && $fields['error_images'] ) {
				$error_images = $fields['error_images'];

				// Convert elements to int values.
				$error_images = array_map( 'intval', $error_images );

				unset( $fields['error_images'] );
			}

			$has_keyword_optimization = false;
			$is_bulk_ko_only          = false;
			if ( isset( $fields['keywordOptimization'] ) && $fields['keywordOptimization'] ) {
				$keyword_optimization_settings = $fields['keywordOptimization'];

				$triggers = array();
				if ( isset( $fields['customKeywordOptimizationTriggers'] ) && $fields['customKeywordOptimizationTriggers'] ) {
					$triggers = $fields['customKeywordOptimizationTriggers'];
				} else {
					$custom_automatic_text_optimization = '';
					if ( isset( $fields['customAutomaticTextOptimization'] ) && $fields['customAutomaticTextOptimization'] ) {
						$custom_automatic_text_optimization = $fields['customAutomaticTextOptimization'];
					}

					$triggers = wtai_get_global_trigger_actions( 'product', $custom_automatic_text_optimization );
				}

				$keyword_optimization_settings['triggers'] = $triggers;

				if ( isset( $keyword_optimization_settings['doKeywordOptimizationOnly'] ) && $keyword_optimization_settings['doKeywordOptimizationOnly'] ) {
					$keyword_optimization_settings['doKeywordOptimizationOnly'] = true;
					$curl_params['queue']                                       = true;
					$is_bulk_ko_only = true;
				} else {
					$keyword_optimization_settings['doKeywordOptimizationOnly'] = false;
				}

				// Force debug error.
				if ( 'development' === WTAI_KEYWORD_OPTIMIZATION_ENV ) {
					$simulate_failed = false;
					if ( defined( 'WTAI_KEYWORD_OPTIMIZATION_DEBUG' ) && WTAI_KEYWORD_OPTIMIZATION_DEBUG ) {
						$simulate_failed = true;
					}

					$keyword_optimization_settings['developmentSettings'] = array(
						'waitTimePerStep'    => 1000,
						'maxSteps'           => 9,
						'failAfterFirstStep' => $simulate_failed,
					);
				}

				$curl_params['keywordOptimization'] = $keyword_optimization_settings;

				$has_keyword_optimization = true;
			}

			if ( 'development' === WTAI_KEYWORD_OPTIMIZATION_ENV ) {
				$curl_params['development'] = true;
			}

			if ( defined( 'WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS' ) && WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS > 0 ) {
				$curl_params['developmentQueueWaitTimeInSeconds'] = WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS;
			}

			$template_ids = array();
			if ( isset( $fields['templateIds'] ) && ! empty( $fields['templateIds'] ) ) {
				$template_ids = $fields['templateIds'];
			}

			$training_model_id = 0;
			if ( isset( $fields['trainingModelId'] ) && ! empty( $fields['trainingModelId'] ) ) {
				$training_model_id = $fields['trainingModelId'];
			}

			$included_template_image_ids = array();
			if ( isset( $fields['template_image_ids'] ) && ! empty( $fields['template_image_ids'] ) ) {
				$included_template_image_ids = $fields['template_image_ids'];
				$included_template_image_ids = array_map( 'intval', $included_template_image_ids );
			}

			$fetch_image = false;
			if ( isset( $fields['fetchImages'] ) && $fields['fetchImages'] ) {
				$curl_params['fetchImages'] = true;
				$fetch_image                = true;
			}

			if ( $is_doing_bulk_generate ) {
				$bulk_generate_type = isset( $fields['bulkGenerateType'] ) ? $fields['bulkGenerateType'] : '';
				$fields_to_process  = isset( $fields['fields'] ) && is_array( $fields['fields'] ) ? $fields['fields'] : array();

				if ( ! self::should_with_image_analysis_for_product_bulk(
					$fields,
					$template_ids,
					$fields_to_process,
					$is_bulk_ko_only,
					$has_keyword_optimization,
					$bulk_generate_type
				) ) {
					$curl_params['noImageAnalysis'] = true;
				}
			}

			$with_alt_text_generation = false;
			if ( isset( $fields['withAltTextGeneration'] ) && $fields['withAltTextGeneration'] ) {
				$curl_params['withAltTextGeneration'] = true;
				$with_alt_text_generation             = true;
			}

			if ( $is_doing_bulk_generate ) {
				$curl_params['fetchRecordData'] = array( 'attributes' => array() );
			}

			$fields_value = $fields['fields'];

			$curl_params['Texts'] = array();
			$product_attrs        = array();
			$input_attrs          = array();
			$raw_input_attrs      = array();
			$alt_text_index       = false;
			if ( isset( $fields['attr_fields'] ) ) {
				$input_attrs = ( false !== strpos( $fields['attr_fields'], ',' ) ) ? explode( ',', $fields['attr_fields'] ) : array( $fields['attr_fields'] );

				$input_attrs = array_diff( $input_attrs, $fields_value );

				$alt_text_index = array_search( 'alt_text', $input_attrs, true );

				if ( false !== $alt_text_index ) {
					unset( $input_attrs[ $alt_text_index ] );
				}

				$attr_research_index = array_search( 'wtai-product-research-enabled', $input_attrs, true );
				if ( false !== $attr_research_index ) {
					unset( $input_attrs[ $attr_research_index ] );
				}

				$input_attrs = array_values( $input_attrs );

				$raw_input_attrs = $input_attrs;

				if ( $is_doing_bulk_generate ) {
					if ( isset( $fields['includeProductTags'] ) && 1 === intval( $fields['includeProductTags'] ) ) {
						$raw_input_attrs[] = 'product_tag';
					}

					if ( $raw_input_attrs ) {
						$curl_params['fetchRecordData'] = array( 'attributes' => $raw_input_attrs );
					}
				} else {
					// Sanitize input attrs.
					foreach ( $input_attrs as $input_attr_index => $input_attr ) {
						$input_attrs[ $input_attr_index ] = sanitize_title( $input_attr );
					}

					$product_attrs = wtai_get_product_attr();

					$product_info = $product_attrs;
					unset( $product_info['attributes'] );
					$product_attrs = array_merge( $product_info, $product_attrs['attributes'] );
					foreach ( $product_attrs as $id => $attr ) {
						if ( false === strpos( 'attr-', $id ) ) {
							$old_value = $product_attrs[ $id ];
							unset( $product_attrs[ $id ] );
							$id                   = strtolower( str_replace( ' ', '-', $id ) );
							$product_attrs[ $id ] = $old_value;
						}

						if ( ! in_array( $id, $input_attrs, true ) ) {
							unset( $product_attrs[ $id ] );
						}
					}

					// Lets get attributes per product.
					foreach ( $product_ids as $pid ) {
						$product_attr_info  = wtai_get_product_attr( $pid );
						$product_attributes = $product_attr_info['attributes'];

						foreach ( $product_attributes as $id => $attr ) {
							if ( false === strpos( 'attr-', $id ) ) {
								$id                   = 'attr-' . $id;
								$product_attrs[ $id ] = is_array( $attr ) ? $attr['name'] : $attr;
							}

							if ( ! in_array( $id, $input_attrs, true ) ) {
								unset( $product_attrs[ $id ] );
							}
						}
					}
				}
			}

			$keyword_field = wtai_get_meta_key_source( 'keyword' );

			$style     = isset( $fields['styles'] ) ? $fields['styles'] : apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
			$tones     = ( isset( $fields['tones'] ) ) ? $fields['tones'] : apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
			$audiences = ( isset( $fields['audiences'] ) ) ? $fields['audiences'] : apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );

			if ( ! $audiences ) {
				$audiences = array();
			}

			$custom_audience = ( isset( $fields['customAudience'] ) ) ? $fields['customAudience'] : apply_filters( 'wtai_global_settings', 'wtai_installation_custom_audience' );
			$custom_tone     = ( isset( $fields['customTone'] ) ) ? $fields['customTone'] : apply_filters( 'wtai_global_settings', 'wtai_installation_custom_tone' );
			$custom_style    = ( isset( $fields['customStyle'] ) ) ? $fields['customStyle'] : apply_filters( 'wtai_global_settings', 'wtai_installation_custom_style' );

			if ( $is_doing_bulk_generate ) {
				$generation_parameters = array();

				if ( ! $training_model_id ) {
					$generation_parameters['style'] = $style;

					if ( is_array( $tones ) ) {
						if ( 1 === count( $tones ) ) {
							$generation_parameters['tone'] = reset( $tones );
						} else {
							$generation_parameters['tones'] = $tones;
						}
					}

					// Audiences.
					if ( is_array( $audiences ) ) {
						$audiences = array_filter( $audiences );

						if ( 1 === count( $audiences ) ) {
							$generation_parameters['audience'] = reset( $audiences );
						} elseif ( count( $audiences ) > 1 ) {
							$generation_parameters['audiences'] = $audiences;
						}
					}

					// Custom audience.
					if ( $custom_audience ) {
						$generation_parameters['customAudience'] = $custom_audience;
					}

					// Custom tone.
					if ( $custom_tone ) {
						$generation_parameters['customTone'] = stripslashes( $custom_tone );
					}

					// Custom style.
					if ( $custom_style ) {
						$generation_parameters['customStyle'] = stripslashes( $custom_style );
					}
				}

				if ( isset( $fields['enableResearch'] ) ) {
					$generation_parameters['enableResearch'] = $fields['enableResearch'];
				}

				if ( $training_model_id ) {
					$generation_parameters['brandVoiceId'] = $training_model_id;
				}

				if ( $generation_parameters ) {
					$curl_params['generationParameters'] = $generation_parameters;
				}
			}

			// Fetch all post statuses in a single query.
			$post_statuses = array();
			if ( ! empty( $product_ids ) ) {
				global $wpdb;

				$query = $wpdb->prepare( "SELECT ID, post_status FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_fill( 0, count( $product_ids ), '%d' ) ) . ')', $product_ids ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
				$post_statuses = $wpdb->get_results( $query, OBJECT_K );
			}

			// Get an array of total image count for all products when doing bulk generate.
			$total_image_counts = array();
			if ( $is_doing_bulk_generate ) {
				$total_image_counts = wtai_get_product_image_total_count( $product_ids );
			}

			foreach ( $product_ids as $product_id ) {
				$post_status = isset( $post_statuses[ $product_id ] ) ? $post_statuses[ $product_id ]->post_status : '';

				// Check if product has status of 'trash' or is deleted permanently. if so, just skip.
				if ( 'trash' === $post_status || '' === $post_status ) {
					continue;
				}

				$sku          = get_post_meta( $product_id, '_sku', true );
				$product_name = get_the_title( $product_id );

				$product_type_api_mapping      = '';
				$product_children_products_api = array();
				$is_virtual                    = false;
				$is_downloadable               = false;
				if ( ! $is_doing_bulk_generate ) {
					$product_data      = wtai_get_product_data( $product_id );
					$product_type      = $product_data && isset( $product_data['type'] ) ? $product_data['type'] : '';
					$is_virtual        = $product_data && isset( $product_data['is_virtual'] ) ? $product_data['is_virtual'] : false;
					$is_downloadable   = $product_data && isset( $product_data['is_downloadable'] ) ? $product_data['is_downloadable'] : false;
					$children_products = $product_data && isset( $product_data['children_products'] ) ? $product_data['children_products'] : array();
					$is_simple_bundle  = $product_data && isset( $product_data['is_simple_bundle'] ) ? $product_data['is_simple_bundle'] : false;

					$product_type_api_mapping = ( $product_type ) ? wtai_get_product_type_api_mapping( $product_type, $is_simple_bundle ) : '';

					$product_children_products_api = array();
					if ( ! empty( $children_products ) ) {
						foreach ( $children_products as $child_product ) {
							$product_children_products_api[] = array(
								'id'   => strval( $child_product['ID'] ),
								'name' => $child_product['name'],
							);
						}
					}
				}

				// If no product name, just skip.
				if ( '' === $product_name || ! $product_name ) {
					continue;
				}

				$product_attributes = array();

				if ( ! $is_doing_bulk_generate ) {
					$attributes = wtai_get_product_attr( $product_id );

					foreach ( $attributes as $attribute_key => $attribute_value ) {
						if ( 'attributes' === $attribute_key ) {
							foreach ( $attribute_value as $attribute_child_key => $attribute_child_value ) {
								if ( false !== strpos( $attribute_child_key, 'pa_' ) ) {
									$attribute_child_key = str_replace( 'pa_', 'attr-', $attribute_child_key );
								} else {
									$attribute_child_key = 'attr-' . $attribute_child_key;
								}

								// Changed in_array to array_key_exists.
								if ( ( ! empty( $product_attrs ) && array_key_exists( $attribute_child_key, $product_attrs ) ) ) {
									if ( ( is_array( $attribute_child_value['options'] ) && ! empty( $attribute_child_value['options'] ) ) ||
									( ! is_array( $attribute_child_value['options'] ) && $attribute_child_value['options'] )
									) {
										$array_values = array(
											'Name'     => $attribute_child_value['name'],
											'IsCustom' => 'true',
										);
										if ( is_array( $attribute_child_value['options'] ) ) {
											$array_values['Values'] = $attribute_child_value['options'];
										} else {
											$array_values['Value'] = $attribute_child_value['options'];
										}
										if ( 'Price' !== $attribute_child_value['name'] ) {
											if ( isset( $array_values['Values'] ) ) {
												$array_values['Values'] = array_map(
													function ( $values ) {
														return $values;
													},
													$array_values['Values']
												);
											} else {
												$array_values['Value'] = esc_html( $array_values['Value'] );
											}
										}
										$product_attributes[] = $array_values;
									}
								}
							}
						} else {
							// Check case insensitive attribute key.
							$is_attr_found = false;
							foreach ( $product_attrs as $attr_key_c => $attr_value_c ) {
								if ( strtolower( $attr_value_c ) === strtolower( $attribute_key ) ) {
									$is_attr_found = true;
								}
							}

							if ( ( ! empty( $product_attrs ) && in_array( $attribute_key, $product_attrs, true ) ) || $is_attr_found ) {
								if ( ( is_array( $attribute_value ) && ! empty( $attribute_value ) ) ||
									( ! is_array( $attribute_value ) && $attribute_value )
								) {
									$product_attributes[] = array(
										'Name'     => $attribute_key,
										'Value'    => esc_html( $attribute_value ),
										'IsCustom' => 'false',
									);
								}
							}
						}
					}

					// Sort product attributes by "Name" key.
					usort(
						$product_attributes,
						function ( $a, $b ) {
							return strcasecmp( $a['Name'], $b['Name'] );
						}
					);

					$product_custom_fields = wtai_get_product_custom_field_and_values_by_product_id( $product_id );
					if ( ! empty( $product_custom_fields ) ) {
						// Loop through custom fields.
						foreach ( $product_custom_fields as $custom_field => $custom_field_value ) {
							if ( $raw_input_attrs ) {
								if ( in_array( $custom_field, $raw_input_attrs, true ) ) {
									// Lets pass the custom field to the API.
									$product_attributes[] = array(
										'Name'     => $custom_field,
										'Value'    => esc_html( $custom_field_value ),
										'IsCustom' => 'true',
									);
								}
							}
						}
					}

					if ( isset( $fields['includeProductTags'] ) && 1 === intval( $fields['includeProductTags'] ) ) {
						$product_tags = wtai_get_product_tags_by_product_id( $product_id );
						if ( ! empty( $product_tags ) ) {
							$product_attributes[] = array(
								'Name'     => 'Tags',
								'Value'    => implode( ', ', $product_tags ),
								'IsCustom' => 'true',
							);
						}
					}
				}

				$curl_field_texts = array();

				$generation_limit_vars                = wtai_get_generation_limit_vars();
				$max_reference_input_character_length = intval( $generation_limit_vars['maxReferenceInputCharacterLength'] );

				$reference_product_id = 0;

				if ( ! $is_bulk_ko_only ) {
					foreach ( $fields_value as $meta_key ) {
						if ( ! $meta_key ) {
							continue;
						}

						$meta_field_value = array(
							'field' => strtolower( apply_filters( 'wtai_field_conversion', $meta_key, 'product' ) ),
						);

						if ( isset( $fields[ $meta_key . '_length_min' ] ) && $fields[ $meta_key . '_length_min' ] ) {
							$meta_field_value['minWords'] = $fields[ $meta_key . '_length_min' ];
						}

						if ( isset( $fields[ $meta_key . '_length_max' ] ) && $fields[ $meta_key . '_length_max' ] ) {
							$meta_field_value['maxWords'] = $fields[ $meta_key . '_length_max' ];
						}

						// Template id.
						if ( isset( $template_ids[ $meta_key ] ) && ! empty( $template_ids[ $meta_key ] ) ) {
							$meta_field_value['templateId'] = $template_ids[ $meta_key ];
						}

						// Simulate error.
						$simulate_error = false;
						if ( $simulate_error ) {
							if ( 'page_title' === $meta_key ||
								'page_description' === $meta_key ||
								'product_description' === $meta_key ||
								'product_excerpt' === $meta_key ||
								'open_graph' === $meta_key
							) {
								$meta_field_value['developmentThrowErrorInSeconds'] = 1;
							}
						}

						$curl_field_texts[] = $meta_field_value;
					}
				}

				$product_url = get_permalink( $product_id );
				// For debugging ranked keywords data only.
				if ( defined( 'WTAI_TEST_PRODUCT_URL' ) && $has_keyword_optimization ) {
					$product_url = WTAI_TEST_PRODUCT_URL;
				}

				$text_results = array(
					'RecordId'   => $product_id,
					'sku'        => $sku,
					'url'        => $product_url,
					'name'       => ( isset( $global_rule_fields['maxNameLength'] ) ) ? substr( $product_name, 0, $global_rule_fields['maxNameLength'] ) : $product_name,
					'Attributes' => $product_attributes,
					'fields'     => $curl_field_texts,
				);

				$otherdetails = '';
				if ( ! $is_doing_bulk_generate ) {
					if ( isset( $fields['otherproductdetails'] ) && $fields['otherproductdetails'] ) {
						$otherdetails = $fields['otherproductdetails'];
					} else {
						$wtai_product_attribute_preference = get_post_meta( $product_id, 'wtai_product_attribute_preference', true );
						if ( is_array( $wtai_product_attribute_preference ) && in_array( 'otherproductdetails', $wtai_product_attribute_preference, true ) ) {
							$otherdetails = get_post_meta( $product_id, 'wtai_otherproductdetails', true );
							if ( is_array( $otherdetails ) ) {
								$otherdetails = reset( $otherdetails );
							}
						}
					}
				}

				if ( $otherdetails ) {
					$otherdetails = wp_strip_all_tags( $otherdetails );

					$text_results['otherDetails'] = ( $otherdetails && isset( $global_rule_fields['maxOtherDetailsLength'] ) ) ? substr( $otherdetails, 0, $global_rule_fields['maxOtherDetailsLength'] ) : $otherdetails;
				}

				if ( isset( $special_instructions ) && '' !== $special_instructions ) {
					// Remove other details because the special instruction should be the priority.
					unset( $text_results['otherDetails'] );
				}

				if ( isset( $fields['formalLanguage'] ) && $fields['formalLanguage'] ) {
					$text_results['formalLanguage'] = $fields['formalLanguage'];
				}

				// Pass style, tone, audience, custom audience, custom tone, custom style per product when doing single product generation.
				if ( ! $is_doing_bulk_generate ) {
					if ( ! $training_model_id ) {
						$text_results['style'] = $style;

						// Temporary only one for now.
						if ( is_array( $tones ) ) {
							if ( 1 === count( $tones ) ) {
								$text_results['tone'] = reset( $tones );
							} else {
								$text_results['tones'] = $tones;
							}
						}

						// Audiences.
						if ( is_array( $audiences ) ) {
							$audiences = array_filter( $audiences );

							if ( 1 === count( $audiences ) ) {
								$text_results['audience'] = reset( $audiences );
							} elseif ( count( $audiences ) > 1 ) {
								$text_results['audiences'] = $audiences;
							}
						}

						// Custom audience.
						if ( $custom_audience ) {
							$text_results['customAudience'] = $custom_audience;
						}

						// Custom tone.
						if ( $custom_tone ) {
							$text_results['customTone'] = stripslashes( $custom_tone );
						}

						// Custom style.
						if ( $custom_style ) {
							$text_results['customStyle'] = stripslashes( $custom_style );
						}
					}

					if ( isset( $fields['enableResearch'] ) ) {
						$text_results['enableResearch'] = $fields['enableResearch'];
					}

					if ( '' !== $product_type_api_mapping ) {
						$text_results['productType'] = $product_type_api_mapping;
					}

					if ( $is_downloadable ) {
						$text_results['isDownloadable'] = true;
						$text_results['isVirtual']      = true;
					} elseif ( $is_virtual ) {
						$text_results['isVirtual']      = true;
						$text_results['isDownloadable'] = false;
					} else {
						$text_results['isDownloadable'] = false;
						$text_results['isVirtual']      = false;
					}

					if ( $product_children_products_api && ! empty( $product_children_products_api ) ) {
						$text_results['childProducts'] = $product_children_products_api;
					} else {
						$text_results['childProducts'] = array();
					}

					// Categories.
					$categories = wtai_get_categories_for_product( $product_id );
					if ( ! empty( $categories ) ) {
						$text_results['categories'] = $categories;
					}
				}

				if ( $is_doing_bulk_generate ) {
					$total_image_count = 0;
					if ( isset( $total_image_counts[ $product_id ] ) && isset( $total_image_counts[ $product_id ]['total_image_count'] ) ) {
						$total_image_count = intval( $total_image_counts[ $product_id ]['total_image_count'] );
					}

					// If total image count is greater than WTAI_MAX_PRODUCT_IMAGES_FOR_ALT_TEXT, set to WTAI_MAX_PRODUCT_IMAGES_FOR_ALT_TEXT.
					if ( $total_image_count > WTAI_MAX_PRODUCT_IMAGES_FOR_ALT_TEXT ) {
						$total_image_count = WTAI_MAX_PRODUCT_IMAGES_FOR_ALT_TEXT;
					}

					$text_results['imageCountForAltTextGeneration'] = $total_image_count;
				}

				// Remove if empty attributes.
				if ( ! $text_results['Attributes'] ) {
					unset( $text_results['Attributes'] );
				}

				if ( ! $fetch_image ) {
					// Handle featured image prompt or if doing keyword optimization.
					if ( ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) || ( $has_keyword_optimization && 1 !== intval( $generate_only ) ) ) {
						// Get main featured image attachment id.
						$featured_image_id  = get_post_thumbnail_id( $product_id );
						$featured_image_url = wp_get_attachment_url( $featured_image_id );

						if ( $featured_image_id && ! in_array( intval( $featured_image_id ), $error_images, true ) ) {
							$text_results['images'] = array( strval( $featured_image_id ) );
						}
					}

					$has_image_alt_texts = false;
					if ( isset( $fields['imageAltTexts'] ) ) {
						// Get current product alt image ids.
						$product_alt_image_ids = wtai_get_product_image( $product_id );

						$alt_image_data     = array();
						$alt_image_data_ids = array();
						foreach ( $fields['imageAltTexts'] as $alt_image_id ) {
							$alt_image_url = wp_get_attachment_url( $alt_image_id );

							// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
							if ( $alt_image_id && in_array( $alt_image_id, $product_alt_image_ids ) && ! in_array( $alt_image_id, $alt_image_data_ids ) && ! in_array( intval( $alt_image_id ), $error_images, true ) ) {
								$alt_image_data[] = array(
									'imageId' => strval( $alt_image_id ),
								);

								$alt_image_data_ids[] = $alt_image_id;

								$has_image_alt_texts = true;
							}
						}

						if ( $alt_image_data ) {
							$text_results['imageAltTexts'] = $alt_image_data;
						}
					}

					$template_fields_with_image = wtai_get_template_fields_with_image();

					$send_template_images = true;
					if ( $is_bulk_ko_only ) {
						$send_template_images = false;
					}
					if ( 1 === intval( $fields['alt_text_only'] ) ) {
						$send_template_images = false;
					}
					if ( count( $curl_field_texts ) === 0 ) {
						$send_template_images = false;
					}
					// Check if any of the fields in the curl_field_texts array are in the template_fields_with_image array.
					$has_template_field_with_image = array_intersect( $fields['fields'], $template_fields_with_image );

					if ( ! $has_template_field_with_image ) {
						$send_template_images = false;
					}

					if ( $send_template_images ) {
						// Send images to the api used for templates.
						$template_image_urls = wtai_get_template_image_urls( $product_id, 'product', true, false );

						if ( $template_image_urls ) {
							if ( isset( $template_image_urls['featured_image'] ) && isset( $template_image_urls['featured_image']['imageId'] ) ) {
								$include_template_image_id = false;
								if ( in_array( intval( $template_image_urls['featured_image']['imageId'] ), $included_template_image_ids, true ) && ! in_array( intval( $template_image_urls['featured_image']['imageId'] ), $error_images, true ) ) {
									$include_template_image_id = true;
								}

								if ( $include_template_image_id ) {
									$text_results['featuredImage'] = $template_image_urls['featured_image'];
								} else {
									// Remove the imageID from the featured image array.
									$template_image_urls['featured_image']['imageId'] = '';
									$text_results['featuredImage']                    = $template_image_urls['featured_image'];
								}
							}

							if ( isset( $template_image_urls['gallery_images'] ) && is_array( $template_image_urls['gallery_images'] ) && ! empty( $template_image_urls['gallery_images'] ) && count( $template_image_urls['gallery_images'] ) > 0 ) {
								$parsed_gallery_images = array();
								foreach ( $template_image_urls['gallery_images'] as $gallery_image ) {
									$include_template_image_id = false;
									if ( in_array( intval( $gallery_image['imageId'] ), $included_template_image_ids, true ) && ! in_array( intval( $gallery_image['imageId'] ), $error_images, true ) ) {
										$include_template_image_id = true;
									}

									if ( $include_template_image_id ) {
										$parsed_gallery_images[] = $gallery_image;
									} else {
										// Remove the imageID from the gallery images array.
										$gallery_image['imageId'] = '';
										$parsed_gallery_images[]  = $gallery_image;
									}
								}
								$text_results['galleryImages'] = $parsed_gallery_images;
							}
						}
					}
				}

				if ( $training_model_id && ! $is_doing_bulk_generate ) {
					$text_results['brandVoiceId'] = $training_model_id;
				}

				if ( $curl_field_texts || $has_image_alt_texts || $is_bulk_ko_only || false !== $alt_text_index ) {
					$curl_params['Texts'][] = $text_results;
				}
			}

			// If only one text, set queue to true.
			if ( isset( $curl_params['Texts'] ) && is_array( $curl_params['Texts'] ) && 1 === count( $curl_params['Texts'] ) ) {
				$curl_params['queue'] = true;
			}

			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/v2',
			);
			$token    = isset( $fields['token'] ) && $fields['token'] ? $fields['token'] : $this->get_web_token();
			$headers  = array(
				'Cache-Control'   => 'no-cache',
				'Host'            => $this->api_base_url,
				'Authorization'   => 'Bearer ' . $token,
				'Content-Type'    => 'application/json',
				'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', wtai_get_site_language() ) ),
			);

			if ( empty( $curl_params['Texts'] ) && ! $fetch_image ) {
				return array();
			}

			// Allow filtering of the curl params before the API call.
			$curl_params = apply_filters( 'wtai_api_product_generate_curl_params', $curl_params, $is_doing_bulk_generate );

			// Allow actions to be performed before the API call.
			do_action( 'wtai_before_product_generate_api_call', $curl_params, $settings, $headers, $is_doing_bulk_generate );

			$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

			// Allow actions to be performed after the API call.
			do_action( 'wtai_after_product_generate_api_call', $api_results, $curl_params, $settings, $headers, $is_doing_bulk_generate );

			$raw_api_results = $api_results;

			if ( $api_results['status'] ) {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['requestId'] ) && ! is_null( $api_results['requestId'] ) ) {
					$results['requestId'] = $api_results['requestId'];
				} else {
					$api_results = isset( $api_results['value'] ) ? $api_results['value'] : $api_results;
					if ( isset( $api_results['texts'] ) && ! empty( $api_results['texts'] ) ) {
						foreach ( $api_results['texts'] as $textvalue ) {
							$field = apply_filters( 'wtai_field_conversion', $textvalue['field'], 'product' );
							if ( ! is_array( $textvalue['outputs'] ) ) {
								continue;
							}
							$results[ $textvalue['recordId'] ][ $field ] = array(
								'textId' => $textvalue['id'],
								'output' => ( 1 === count( $textvalue['outputs'] ) ) ? $textvalue['outputs'][0] : $textvalue['outputs'],
							);
						}
					}
				}

				if ( wtai_is_development_environment() ) {
					$results['detailed_result'] = array(
						'api_result'  => $raw_api_results,
						'headers'     => $headers,
						'curl_params' => $curl_params,
						'http_header' => $http_header,
					);
				}
			} elseif ( ! $api_results['result'] ) {
				$results = 'Error Header Code : ' . $api_results['http_header'];
			} elseif ( 200 !== intval( $api_results['http_header'] ) ) {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['Error'] ) ) {
					$results = $api_results['Error'];
				}
				if ( isset( $api_results['error'] ) ) {
					$results = $api_results['error'];
				}
			} else {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['Error'] ) ) {
					$results = $api_results['Error'];
				}
				if ( isset( $api_results['error'] ) ) {
					$results = $api_results['error'];
				}
			}
		}

		if ( $do_switch_back ) {
			$current_language_code = wtai_get_language_code_from_locale( $current_language );
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $current_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;
				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $current_language_code );
			}
		}

		return $results;
	}

	/**
	 * Get product generated text from the API.
	 *
	 * @param array  $results    Results from the API.
	 * @param string $product_ids   Product IDs.
	 * @param array  $fields Fields to get from the API.
	 */
	public function get_generate_product_text( $results, $product_ids = null, $fields = array() ) {
		$locale_lang = apply_filters( 'wtai_language_code', wtai_get_site_language() );

		$language = apply_filters( 'wtai_language_code_by_product', $locale_lang, $product_ids );
		$language = str_replace( '_', '-', $language );

		if ( isset( $fields['force_language'] ) && $fields['force_language'] ) {
			$language = $fields['force_language'];
		}

		$curl_params        = array();
		$params['Type']     = 'Product';
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['recordId'] = $product_ids;

		if ( isset( $fields['historyCount'] ) && is_numeric( $fields['historyCount'] ) ) {
			$params['historyCount'] = $fields['historyCount'];
		}

		if ( isset( $fields['includeUpdateHistory'] ) && $fields['includeUpdateHistory'] ) {
			$params['includeUpdateHistory'] = 'true';
		}

		if ( isset( $fields['fields'] ) && ! empty( $fields['fields'] ) ) {
			$params['field'] = array_map(
				function ( $meta_key ) {
					return apply_filters( 'wtai_field_conversion', trim( $meta_key ), 'product' );
				},
				$fields['fields']
			);
			$params['field'] = implode( ',', $params['field'] );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate?' . http_build_query( $params ),
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			$reviews = array();

			if ( isset( $api_results['records'] ) && ! empty( $api_results['records'] ) ) {

				foreach ( $api_results['records'] as $stores ) {
					foreach ( $stores['stores'] as $store ) {

						$field                                    = apply_filters( 'wtai_field_conversion', $store['field'], 'product' );
						$store_text                               = ( isset( $fields['single_value'] ) && isset( $store['texts'] ) && isset( $store['texts'][0] ) ) ? array( $store['texts'][0] ) : $store['texts'];
						$results[ $stores['recordId'] ][ $field ] = $store_text;

						$reviews = array();
						if ( isset( $fields['single_value'] ) && isset( $store['reviews'][0] ) ) {
							$reviews = array( $store['reviews'][0] );

						} elseif ( $store['reviews'] ) {
							$reviews = $store['reviews'];
						}

						$results[ $stores['recordId'] ][ $field ]['reviews'] = $reviews;
					}
				}
			}
		}

		return $results;
	}

	/**
	 * Get product history data from the API.
	 *
	 * @param array  $results    Results from the API.
	 * @param string $record_ids   Record IDs.
	 * @param array  $fields Fields to get from the API.
	 * @param string $type Type of data to get.
	 */
	public function get_generate_history( $results, $record_ids = null, $fields = array(), $type = 'product' ) {
		$accept_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

		if ( 'product' === $type ) {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $record_ids );
			$language = str_replace( '_', '-', $language );
		} elseif ( 'category' === $type ) {
			$language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $record_ids );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = $accept_language;
		}

		if ( ! $record_ids ) {
			$language = $accept_language;
			$language = wtai_match_language_locale( $language );

			if ( isset( $fields['force_language'] ) && $fields['force_language'] ) {
				$language = $fields['force_language'];
				$language = str_replace( '_', '-', $language );

				unset( $fields['force_language'] );
			}
		}

		$params             = $fields;
		$params['type']     = ucfirst( $type );
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = str_replace( '_', '-', $language );
		if ( ! is_null( $record_ids ) ) {
			$params['recordId'] = $record_ids;
		}

		if ( ! $params['startDate'] ) {
			unset( $params['startDate'] );
		}

		if ( ! $params['endDate'] ) {
			unset( $params['endDate'] );
		}

		if ( ! $params['userName'] ) {
			unset( $params['userName'] );
		}

		if ( ! $params['continuationToken'] ) {
			unset( $params['continuationToken'] );
		}

		if ( ! $params['recordId'] ) {
			unset( $params['recordId'] );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/History?' . http_build_query( $params ),
		);

		$headers = array(
			'Cache-Control'   => 'no-cache',
			'Host'            => $this->api_base_url,
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Content-Type'    => 'application/json',
			'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $accept_language ) ),
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			if ( isset( $api_results['histories'] ) ) {
				return $api_results;
			}
		}

		return $results;
	}

	/**
	 * Get bulk generate request ID data.
	 *
	 * @param array  $results    Results from the API.
	 * @param string $request_id    Request ID.
	 */
	public function get_generate_product_bulk( $results, $request_id = null ) {

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Bulk/' . $request_id,
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );
		} else {
			$results['error']       = 1;
			$results['http_header'] = $api_results['http_header'];
		}

		$results['header_date'] = $api_results['headers']['date'][0];
		return $results;
	}

	/**
	 * Cancel bulk generate.
	 *
	 * @param array  $results    Results from the API.
	 * @param string $request_id    Request ID.
	 */
	public function get_generate_product_bulk_cancel( $results, $request_id = null ) {

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Bulk/' . $request_id . '/cancel',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'POST' );

		return $api_results;
	}

	/**
	 * Get generate product status from the API.
	 *
	 * @param array  $results    Results from the API.
	 * @param array  $fields     Fields from the product.
	 * @param string $continuation_token Continuation token from the API.
	 * @param bool   $return_full_results Return full results.
	 * @param bool   $check_next_page Check next page.
	 */
	public function get_generate_product_status( $results, $fields = array(), $continuation_token = '', $return_full_results = false, $check_next_page = true ) {
		$params            = $fields;
		$params['type']    = 'Product';
		$params['storeId'] = wtai_get_store_id();
		if ( isset( $fields['language'] ) && $fields['language'] ) {
			$params['language'] = str_replace( '_', '-', str_replace( '_formal', '', $fields['language'] ) );
		} else {
			$params['language'] = str_replace( '_', '-', apply_filters( 'wtai_language_code_by_product', wtai_get_language_code() ) );
		}

		if ( isset( $params['status'] ) ) {
			if ( ! is_array( $params['status'] ) ) {
				$params['status'] = rawurlencode( apply_filters( 'wtai_field_conversion', $params['status'], 'product' ) );
			} else {
				$wtai_statuses = array();
				foreach ( $params['status'] as $status_value ) {
					$wtai_statuses[] = rawurlencode( apply_filters( 'wtai_field_conversion', $status_value, 'product' ) );
				}

				if ( $wtai_statuses ) {
					$params['status'] = $wtai_statuses;
				}
			}
		}

		$add_params = '';
		if ( isset( $params['wtai_fields'] ) ) {
			if ( is_array( $params['wtai_fields'] ) ) {
				$wtai_fields = array();
				foreach ( $params['wtai_fields'] as $value ) {
					$wtai_fields[] = 'fields=' . rawurlencode( apply_filters( 'wtai_field_conversion', $value, 'product' ) );
				}
				$add_params .= implode( '&', $wtai_fields );
			}

			unset( $params['wtai_fields'] );
		}

		if ( isset( $params['startDate'] ) ) {
			$params['startDate'] = gmdate( 'Y-m-d\TH:i:s.s\Z', strtotime( $params['startDate'] ) );
		}

		if ( isset( $params['endDate'] ) ) {
			$params['endDate'] = gmdate( 'Y-m-d\TH:i:s.s\Z', strtotime( $params['endDate'] ) );
		}

		if ( isset( $params['templateId'] ) ) {
			$params['templateId'] = $params['templateId'];
		}

		if ( $add_params ) {
			$add_params = '&' . $add_params;
		}

		$url = 'https://' . $this->api_base_url . '/text/Generate/Status?' . http_build_query( $params ) . $add_params;

		$settings = array(
			'remote_url' => $url,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		$continuation_token = '';
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			if ( isset( $api_results['records'] ) && ( is_array( $api_results['records'] ) && count( $api_results['records'] ) > 0 ) ) {
				$results = array();

				if ( $return_full_results ) {
					$results = $api_results['records'];
				} else {
					foreach ( $api_results['records'] as $records ) {
						if ( ! in_array( $records['recordId'], $results, true ) ) {
							$results[] = $records['recordId'];
						}
					}
				}

				$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
				if ( $continuation_token && $check_next_page ) {
					$orig_params = $params;
					while ( $continuation_token ) {
						$orig_params['continuationToken'] = $continuation_token;

						$url = 'https://' . $this->api_base_url . '/text/Generate/Status?' . http_build_query( $orig_params ) . $add_params;

						$settings = array(
							'remote_url' => $url,
						);

						$headers = array(
							'Cache-Control' => 'no-cache',
							'Authorization' => 'Bearer ' . $this->get_web_token(),
							'Content-Type'  => 'application/json',
						);

						$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );
						if ( 200 === intval( $api_results['http_header'] ) ) {
							$api_results = json_decode( $api_results['result'], true );

							if ( isset( $api_results['records'] ) && ( is_array( $api_results['records'] ) && count( $api_results['records'] ) > 0 ) ) {
								if ( $return_full_results ) {
									$results = array_merge( $results, $api_results['records'] );
								} else {
									foreach ( $api_results['records'] as $records ) {
										if ( ! in_array( $records['recordId'], $results, true ) ) {
											$results[] = $records['recordId'];
										}
									}
								}

								$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
							} else {
								$continuation_token = '';
								break;
							}
						} else {
							$continuation_token = '';
							break;
						}
					}
				}
			}
		}

		return $results;
	}

	/**
	 * Add generated text to the product.
	 *
	 * @param array $results    Results from the API.
	 * @param array $fields     Fields from the product.
	 */
	public function add_generate_product_text( $results = array(), $fields = array() ) {
		if ( ! empty( $results ) ) {
			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/text',
			);
			$headers  = array(
				'Cache-Control' => 'no-cache',
				'Host'          => $this->api_base_url,
				'Authorization' => 'Bearer ' . $this->get_web_token(),
				'Content-Type'  => 'application/json',
			);

			$publish  = isset( $fields['publish'] ) ? $fields['publish'] : false;
			$reviewed = isset( $fields['reviewed'] ) ? $fields['reviewed'] : false;

			$is_automatic = isset( $fields['is_automatic'] ) ? $fields['is_automatic'] : false;

			if ( isset( $fields['reviewed'] ) ) {
				unset( $fields['reviewed'] );
			}

			$review_extension_lang = wtai_get_review_extension_language();

			$extension_reviews_for_tagging = array();
			foreach ( $results as $product_id => $result ) {
				// Check if product has status of 'trash' or is deleted permanently. if so, just skip.
				if ( 'trash' === get_post_status( $product_id ) || false === get_post_status( $product_id ) ) {
					continue;
				}

				$language = isset( $fields['language'] ) ? str_replace( '_', '-', str_replace( '_formal', '', $fields['language'] ) ) : str_replace( '_', '-', apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) ) );

				$curl_params                = array();
				$curl_params['Type']        = 'Product';
				$curl_params['storeId']     = wtai_get_store_id();
				$curl_params['language']    = $language;
				$curl_params['recordId']    = (string) $product_id;
				$curl_params['browsertime'] = $fields['browsertime'];

				$curl_fields = array();
				foreach ( $result as $field => $result_value ) {
					$values = is_array( $result_value['output'] ) ? reset( $result_value['output'] ) : $result_value['output'];

					$field_publish = $publish;
					if ( isset( $result_value['publish'] ) ) {
						$field_publish = $result_value['publish'];
					}

					$pre_curl_values = array(
						'textId'   => $result_value['textId'],
						'field'    => apply_filters( 'wtai_field_conversion', $field, 'product' ),
						'value'    => $values,
						'publish'  => $field_publish,
						'platform' => WTAI_GENERATE_TEXT_PLATFORM,
						'reviewed' => $reviewed,
					);

					if ( $publish ) {
						unset( $pre_curl_values['reviewed'] );
					}

					if ( $is_automatic ) {
						$pre_curl_values['isAutomatic'] = $is_automatic;
					}

					$curl_fields[] = $pre_curl_values;
				}

				if ( $publish ) {
					$extension_reviews_for_tagging[] = array(
						'product_id' => $product_id,
						'fields'     => array_keys( $result ),
					);
				}

				$curl_params['fields'] = $curl_fields;

				$meta_post_date = ( $publish ) ? 'transfer' : 'generate';

				if ( isset( $fields['reviewed'] ) && $fields['reviewed'] ) {
					$meta_post_date = 'reviewed';
				}

				// Added browser.
				$browser_offset = isset( $fields['browsertime'] ) ? ( sanitize_text_field( wp_unslash( $fields['browsertime'] ) ) * -1 ) * 60 : 0;
				$time           = strtotime( current_time( 'mysql' ) );

				if ( 'generate' !== $meta_post_date ) {
					update_post_meta( $product_id, 'wtai_' . $meta_post_date . '_date', $time );
				}

				$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

				if ( $extension_reviews_for_tagging && $review_extension_lang !== $language ) {
					$allowed_statuses = array( 1, 2, 3 );
					foreach ( $extension_reviews_for_tagging as $extension_review_t ) {
						$e_product_id      = $extension_review_t['product_id'];
						$extension_reviews = $this->get_product_extension_review( array(), $e_product_id );

						if ( $extension_reviews && isset( $extension_reviews['reviews'] ) ) {
							$e_reviews       = $extension_reviews['reviews'];
							$e_review_fields = $extension_review_t['fields'];

							$save_review_ids    = array();
							$save_review_fields = array();
							foreach ( $e_reviews as $e_review ) {
								$e_review_id         = $e_review['id'];
								$e_api_review_fields = $e_review['fields'];

								foreach ( $e_api_review_fields as $e_api_review_field ) {
									$field_type = $e_api_review_field['field'];
									$status     = intval( $e_api_review_field['status'] );

									foreach ( $e_review_fields as $et_field ) {
										$current_field_to_api_key = apply_filters( 'wtai_field_conversion', trim( $et_field ), 'product' );

										if ( $current_field_to_api_key === $field_type && in_array( $status, $allowed_statuses, true ) ) {
											$save_review_ids[]    = $e_review_id;
											$save_review_fields[] = $et_field;
										}
									}
								}
							}

							if ( $save_review_ids && $save_review_fields ) {
								$this->save_product_extension_review( array(), $save_review_ids, $e_product_id, $save_review_fields );
							}
						}
					}
				}
			}
		}
		return $results;
	}

	/**
	 * Get web token callback.
	 *
	 * @param string $web_token Web token.
	 */
	public function get_web_token_callback( $web_token = '' ) {
		if ( wtai_current_user_can( 'writeai_generate_text' ) || wtai_has_user_role_access_viewer() ) {
			$web_token = $this->get_web_token();
		} elseif ( defined( 'WTAI_DOING_WP_CRON' ) && WTAI_DOING_WP_CRON ) {
			$web_token = $this->get_admin_web_token();
		} elseif ( defined( 'WTAI_DOING_REST_API' ) && WTAI_DOING_REST_API ) {
			$web_token = $this->get_admin_web_token();
		}

		return $web_token;
	}

	/**
	 * Force refresh user token.
	 *
	 * @param string $web_token Web token.
	 */
	public function force_refresh_user_token( $web_token = '' ) {
		$current_user_id = get_current_user_id();

		if ( ! $current_user_id ) {
			return $web_token;
		}

		$token_meta_key_name = $this->get_user_token_meta_name();

		update_user_meta( $current_user_id, $token_meta_key_name, '' );
		update_user_meta( $current_user_id, $token_meta_key_name . '_time', '' );

		// Clear caches related to the token.
		wp_cache_flush_group( 'wtai_api_token' );
		wp_cache_flush_group( 'wtai_api_etag' );
		wp_cache_flush_group( 'wtai_account_credit_details' );

		$web_token = $this->get_web_token( '' );

		return $web_token;
	}

	/**
	 * Get user token meta name.
	 */
	public function get_user_token_meta_name() {
		$meta_key = wtai_get_user_token_meta_name();

		return $meta_key;
	}

	/**
	 * Get web token.
	 */
	private function get_web_token() {
		if ( ( defined( 'WTAI_DOING_WP_CRON' ) && WTAI_DOING_WP_CRON ) || ( defined( 'WTAI_DOING_REST_API' ) && WTAI_DOING_REST_API ) ) {
			return $this->get_admin_web_token();
		}

		global $current_user;

		$current_user_id = get_current_user_id();

		if ( ! $current_user_id ) {
			return;
		}

		$token_meta_key_name = $this->get_user_token_meta_name();

		// Expire in 59 minutes.
		$cache_expires_in = 59 * 60;

		// Serve from cache if available.
		$token_to_use = wp_cache_get( 'wtai_api_token_' . $current_user_id, 'wtai_api_token' );
		if ( $token_to_use ) {
			// Lets double check if the token is expired.
			$api_token_expires_in = wp_cache_get( 'wtai_api_token_' . $current_user_id . '_time', 'wtai_api_token' );
			$api_token_expires_in = intval( $api_token_expires_in );

			if ( 0 === $api_token_expires_in ) {
				$api_token_expires_in = get_user_meta( $current_user_id, $token_meta_key_name . '_time', true );

				// Set time to refresh token in the cache as well.
				wp_cache_set( 'wtai_api_token_' . $current_user_id . '_time', $api_token_expires_in, 'wtai_api_token', $cache_expires_in );
			}

			// Lets check if the token is expired by checking if the expires in time is less than the current time, if yes then set the token to empty so we can get a fresh token.
			if ( $api_token_expires_in && $api_token_expires_in < strtotime( current_time( 'mysql' ) ) ) {
				$token_to_use = '';
			}

			if ( '' === $token_to_use ) {
				wp_cache_delete( 'wtai_api_token_' . $current_user_id, 'wtai_api_token' );
				wp_cache_delete( 'wtai_api_token_' . $current_user_id . '_time', 'wtai_api_token' );
			} else {
				return $token_to_use;
			}
		}

		// Check if domains are registered.
		$is_domains_registered = wtai_get_user_meta( $current_user_id, 'wtai_domains_registered', true );
		$is_domains_registered = intval( $is_domains_registered );

		$wtai_api_token = get_user_meta( $current_user_id, $token_meta_key_name, true );

		$token_to_use = '';

		if ( $wtai_api_token && 0 !== $is_domains_registered ) {
			$time = get_user_meta( $current_user_id, $token_meta_key_name . '_time', true );

			if ( $time && $time > strtotime( current_time( 'mysql' ) ) ) {
				$token_to_use = $wtai_api_token;
			}
		}

		if ( '' === $token_to_use ) {
			$wtai_connect_token = $this->get_connect_token();

			if ( $wtai_connect_token ) {
				$settings = array();
				if ( isset( $current_user->data->user_email ) ) {
					// Add first name and last name in web token request.
					$first_name = get_user_meta( $current_user_id, 'first_name', true );
					$last_name  = get_user_meta( $current_user_id, 'last_name', true );

					$addtl_token_params = '';
					if ( $first_name ) {
						$addtl_token_params .= '&firstName=' . rawurlencode( $first_name );
					}
					if ( $last_name ) {
						$addtl_token_params .= '&lastName=' . rawurlencode( $last_name );
					}

					$addtl_token_params .= '&adminUrl=' . rawurlencode( admin_url() );
					$addtl_token_params .= '&storeId=' . rawurlencode( wtai_get_store_id() );

					$settings = array(
						'remote_url' => 'https://' . $this->api_base_url . '/web/token?email=' . rawurlencode( sanitize_email( $current_user->data->user_email ) ) . $addtl_token_params,
					);
				}
				$headers = array(
					'Cache-Control' => 'no-cache',
					'Authorization' => 'Bearer ' . $wtai_connect_token,
				);

				if ( $settings ) {
					$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

					if ( 200 === intval( $content['http_header'] ) ) {
						$token_meta_key_name = $this->get_user_token_meta_name();

						$content['result'] = json_decode( $content['result'], true );

						$api_token_expires_in = strtotime( current_time( 'mysql' ) ) + $content['result']['expires_in'];

						update_user_meta( $current_user_id, $token_meta_key_name, $content['result']['access_token'] );
						update_user_meta( $current_user_id, $token_meta_key_name . '_time', $api_token_expires_in );

						// Register site domains.
						apply_filters( 'wtai_register_site_domains', array(), array(), $content['result']['access_token'] );

						$token_to_use = $content['result']['access_token'];

						// Set time to refresh token in the cache as well.
						wp_cache_set( 'wtai_api_token_' . $current_user_id . '_time', $api_token_expires_in, 'wtai_api_token', $cache_expires_in );
					}
				}
			}
		}

		if ( '' !== $token_to_use ) {
			wp_cache_set( 'wtai_api_token_' . $current_user_id, $token_to_use, 'wtai_api_token', $cache_expires_in );
		}

		return $token_to_use;
	}

	/**
	 * Get connect token.
	 */
	private function get_connect_token() {
		if ( $this->verify_site_token() ) {
			$wtai_api_token = get_option( 'wtai_api_token', '' );

			return $this->get_connect_token_api( $wtai_api_token );
		}
		return '';
	}

	/**
	 * Get connect token API.
	 *
	 * @param bool $user_api_token  User API Token.
	 */
	private function get_connect_token_api( $user_api_token ) {
		$curl_params = array(
			'grant_type'    => 'refresh_token',
			'client_id'     => 'WriteTextAI.Plugin',
			'refresh_token' => $user_api_token,
		);
		$curl_params = http_build_query( $curl_params );
		$settings    = array(
			'remote_url' => 'https://' . WTAI_AUTH_HOST . '/connect/token',
			'host_url'   => WTAI_AUTH_HOST,
		);
		$headers     = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $settings['host_url'],
			'Content-Type'  => 'application/x-www-form-urlencoded',
		);

		$content = $this->get_data_via_api( $curl_params, $settings, $headers );

		if ( 200 === intval( $content['http_header'] ) ) {
			$content['result'] = json_decode( $content['result'], true );

			return $content['result']['access_token'];
		}
		return '';
	}

	/**
	 * Check connect token API.
	 *
	 * @param string $access_token Access token.
	 * @param string $user_api_token User API token.
	 */
	public function check_connect_token_api( $access_token, $user_api_token ) {
		$current_user_id = get_current_user_id();

		if ( ! $current_user_id ) {
			return;
		}

		$current_time = strtotime( current_time( 'mysql' ) );

		$do_delay_check    = false;
		$time_last_checked = get_option( 'wtai_api_token_last_checked', '' );
		if ( $time_last_checked && $do_delay_check ) {
			$refresh_time_diff = $current_time - $time_last_checked;
			$diff_minutes      = $refresh_time_diff / 60;

			if ( $diff_minutes <= 60 ) {
				return true;
			}
		}

		$curl_params = array(
			'grant_type'    => 'refresh_token',
			'client_id'     => 'WriteTextAI.Plugin',
			'refresh_token' => $user_api_token,
		);
		$curl_params = http_build_query( $curl_params );

		$settings = array(
			'remote_url' => 'https://' . WTAI_AUTH_HOST . '/connect/token',
			'host_url'   => WTAI_AUTH_HOST,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $settings['host_url'],
			'Content-Type'  => 'application/x-www-form-urlencoded',
		);

		$content = $this->get_data_via_api( $curl_params, $settings, $headers );

		update_option( 'wtai_api_token_last_checked', strtotime( current_time( 'mysql' ) ) );

		if ( 200 === intval( $content['http_header'] ) ) {
			$content['result'] = json_decode( $content['result'], true );

			return $content['result']['access_token'];
		}

		return '';
	}

	/**
	 * Validate if etag token expired.
	 *
	 * @param bool $is_expired  Is expired.
	 */
	public function validate_etag_token_expired( $is_expired = false ) {
		if ( '' === $this->get_web_token() ) {
			return $is_expired;
		}

		$content = apply_filters( 'wtai_get_etag', array(), true, '', 'function: validate_etag_token_expired' );

		$is_expired = false;
		if ( 401 === intval( $content['http_header'] ) ) {
			$is_expired = true;

			remove_filter( 'wtai_validate_etag_token_expired', array( $this, 'validate_etag_token_expired' ) );
		}

		return $is_expired;
	}

	/**
	 * Verify site token.
	 */
	private function verify_site_token() {
		$wtai_api_token = get_option( 'wtai_api_token', '' );

		if ( $wtai_api_token ) {
			$time = get_option( 'wtai_api_token_time', '' );

			if ( ! $time ) {
				return true; // Lets return true if time not set so we can get a new refresh token.
			}

			if ( $time && $time > strtotime( 'now' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Call API data filter.
	 *
	 * @param array  $results       API Results.
	 * @param array  $curl_params   Parameters to pass to the API.
	 * @param array  $settings      Settings for the API.
	 * @param array  $headers       Headers for the API.
	 * @param string $method        Method for the API.
	 * @param string $notes         Notes for the API.
	 */
	public function get_data_via_api_filter( $results = array(), $curl_params = '', $settings = array(), $headers = array(), $method = 'POST', $notes = '' ) {
		$results = $this->get_data_via_api( $curl_params, $settings, $headers, $method, $notes );

		return $results;
	}

	/**
	 * Get suggested audiences text.
	 *
	 * @param  array $results   Results.
	 * @param  int   $product_id   Product ID.
	 * @param  array $values     Values.
	 * @param  int   $clear_all_text Clear all text.
	 */
	public function get_suggested_audiences_text( $results, $product_id = null, $values = array(), $clear_all_text = 0 ) {
		$results = array();
		if ( ! empty( $product_id ) ) {
			$language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

			$generate_language = wtai_get_language_code();
			$generate_language = str_replace( '_', '-', $generate_language );

			$global_rule_fields      = apply_filters( 'wtai_global_rule_fields', array() );
			$max_keyword_char_length = $global_rule_fields['maxKeywordLength'];

			$product_name = '';
			if ( $values['type'] ) {
				if ( 'product' === strtolower( $values['type'] ) ) {
					$product_name = get_the_title( $product_id );
					$product_name = trim( substr( $product_name, 0, $max_keyword_char_length ) );
				} elseif ( 'category' === strtolower( $values['type'] ) ) {
					$generate_language = apply_filters( 'wtai_language_code_by_category', '', $product_id );
					$generate_language = str_replace( '_', '-', $generate_language );

					$product_id = intval( $product_id );
					$term       = get_term( $product_id );

					$product_name = $term->name;
					$product_name = trim( substr( $product_name, 0, $max_keyword_char_length ) );
				}
			}

			$keywords   = array();
			$keywords[] = $product_name;

			if ( $values['keywords'] ) {
				foreach ( $values['keywords'] as $keyword ) {
					if ( $keyword ) {
						$keywords[] = trim( substr( $keyword, 0, $max_keyword_char_length ) );
					}
				}
			}

			$curl_params             = array();
			$curl_params['storeId']  = wtai_get_store_id();
			$curl_params['recordId'] = strval( $product_id );
			$curl_params['language'] = $generate_language;
			$curl_params['Text']     = $keywords;

			if ( $values['type'] ) {
				$curl_params['type'] = ucfirst( $values['type'] );
			}

			$clear_all_text = intval( $clear_all_text );
			if ( 1 === $clear_all_text ) {
				$curl_params['clearAllText'] = 'true';
			}

			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/text/Suggestion/Audience?' . http_build_query( $curl_params ),
			);

			$token = isset( $fields['token'] ) && $fields['token'] ? $fields['token'] : $this->get_web_token();

			$headers = array(
				'Cache-Control'   => 'no-cache',
				'Host'            => $this->api_base_url,
				'Authorization'   => 'Bearer ' . $token,
				'Content-Type'    => 'application/json',
				'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
			);

			$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

			if ( $api_results['status'] ) {
				$api_results = json_decode( $api_results['result'], true );

				if ( isset( $api_results['values'] ) ) {
					$results['suggested_audiences'] = $api_results['values'];
					$results['selected_audience']   = $api_results['selected'][0];
				} else {
					$results['error'] = __( 'No suggestions found', 'writetext-ai' );
				}
			} elseif ( ! $api_results['result'] ) {
					$results['error'] = 'Error Header Code : ' . $api_results['http_header'];
			} else {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['error'] ) ) {
					$results['error'] = $api_results['error'];
				}
			}
		}

		return $results;
	}

	/**
	 * Get keywordanalysis location.
	 *
	 * @param  array $results   Results.
	 */
	public function get_keywordanalysis_location( $results ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/KeywordAnalysis/Locations',
		);

		$language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

		$headers = array(
			'Cache-Control'   => 'no-cache',
			'Host'            => $this->api_base_url,
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Content-Type'    => 'application/json',
			'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
		);

		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		if ( $api_results['status'] && 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			if ( isset( $api_results['result'] ) ) {
				$results = $api_results['result'];
			} else {
				$results['error'] = WTAI_GENERAL_ERROR_MESSAGE;
			}
		} elseif ( ! $api_results['result'] ) {
				$results['error'] = 'Error Header Code : ' . $api_results['http_header'];
		} else {
			$api_results = json_decode( $api_results['result'], true );
			if ( isset( $api_results['error'] ) ) {
				$results['error'] = $api_results['error'];
			}
		}

		return $results;
	}

	/**
	 * Set custom audience text
	 *
	 * @param array $results    The results.
	 * @param int   $product_id The product id.
	 * @param array $values    The values.
	 *
	 * @return array $results The results.
	 */
	public function set_custom_audience_text( $results, $product_id = null, $values = array() ) {
		$results = array();
		if ( ! empty( $product_id ) ) {
			$language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

			$global_rule_fields      = apply_filters( 'wtai_global_rule_fields', array() );
			$max_keyword_char_length = $global_rule_fields['maxKeywordLength'];

			$generate_language = wtai_get_language_code();
			$generate_language = str_replace( '_', '-', $generate_language );

			$product_name = '';
			if ( $values['type'] ) {
				if ( 'product' === strtolower( $values['type'] ) ) {
					$product_name = get_the_title( $product_id );
					$product_name = trim( substr( $product_name, 0, $max_keyword_char_length ) );
				} elseif ( 'category' === strtolower( $values['type'] ) ) {
					$generate_language = apply_filters( 'wtai_language_code_by_category', '', $product_id );
					$generate_language = str_replace( '_', '-', $generate_language );

					$product_id   = intval( $product_id );
					$term         = get_term( $product_id );
					$product_name = $term->name;
					$product_name = trim( substr( $product_name, 0, $max_keyword_char_length ) );
				}
			}

			// Fallback to custom audience.
			if ( ! $product_name ) {
				$product_name = $values['customAudience'];
				$product_name = trim( substr( $product_name, 0, $max_keyword_char_length ) );
			}

			$curl_params             = array();
			$curl_params['storeId']  = wtai_get_store_id();
			$curl_params['recordId'] = strval( $product_id );
			$curl_params['language'] = $generate_language;
			$curl_params['text']     = $product_name;
			$curl_params['selected'] = $values['customAudience'];

			if ( $values['type'] ) {
				$curl_params['type'] = ucfirst( $values['type'] );
			}

			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/text/Suggestion/Audience',
			);

			$token = isset( $fields['token'] ) && $fields['token'] ? $fields['token'] : $this->get_web_token();

			$headers = array(
				'Cache-Control'   => 'no-cache',
				'Host'            => $this->api_base_url,
				'Authorization'   => 'Bearer ' . $token,
				'Content-Type'    => 'application/json',
				'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
			);

			$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

			if ( $api_results['status'] ) {
				$api_results = json_decode( $api_results['result'], true );

				$results = $api_results;
			} elseif ( ! $api_results['result'] ) {
					$results['error'] = 'Error Header Code : ' . $api_results['http_header'];
			} else {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['error'] ) ) {
					$results['error'] = $api_results['error'];
				}
			}
		}

		return $results;
	}

	/**
	 * Bulk generate queue all products.
	 *
	 * @param array $results Results.
	 */
	public function get_generate_product_bulk_queue_all( $results ) {

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Bulk/',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );
		}

		return $results;
	}

	/**
	 * Retry product bulk generate.
	 *
	 * @param array  $results Results initial array.
	 * @param string $request_id Request ID.
	 * @return array $results Results from API.
	 */
	public function writetextai_generate_product_bulk_retry( $results, $request_id = null ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Bulk/' . $request_id . '/retry',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'POST' );

		$results = 0;
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = 1;
		}

		return $results;
	}

	/**
	 * Get credits count.
	 *
	 * @param array $credits Credits.
	 * @return array $credits Credits.
	 */
	public function get_credits_count( $credits = array() ) {
		$current_time = strtotime( current_time( 'mysql' ) );

		$etag_credit_key          = get_option( 'wtai_etag_credit_key', '' );
		$etag_credit_key_lasttime = get_option( 'wtai_etag_credit_key_lasttime', '' );
		$credits_count_array      = get_option( 'wtai_credits_count', array() );

		// Lets check if etag has refreshed.
		$do_etag_refresh = false;
		if ( $etag_credit_key ) {
			if ( ! $etag_credit_key_lasttime ) {
				$do_etag_refresh = true;
			} else {
				$refresh_time_diff = $current_time - $etag_credit_key_lasttime;
				$diff_minutes      = $refresh_time_diff / 60;

				if ( $diff_minutes >= 30 ) {
					$etag_content = apply_filters( 'wtai_get_etag', array(), false, '"' . $etag_credit_key . '"', 'function: get_credits_count 1' );

					if ( 304 === intval( $etag_content['http_header'] ) ) {
						$do_etag_refresh = false;
					} else {
						$etag_result                 = json_decode( $etag_content['result'], true );
						$etag_credit_key_with_quotes = '"' . $etag_credit_key . '"';

						// Check if etag is changed.
						if ( isset( $etag_result['credits'] ) && $etag_result['credits'] !== $etag_credit_key_with_quotes ) {
							$do_etag_refresh = true;
						} else {
							$do_etag_refresh = false;
						}
					}
				}
			}
		} else {
			$do_etag_refresh = true;
		}

		if ( ! $credits_count_array ) {
			$do_etag_refresh = true;
		}

		if ( $do_etag_refresh ) {
			$content = apply_filters( 'wtai_get_etag', array(), false, '', 'function: get_credits_count 2' );

			$credits = array();
			if ( 200 === intval( $content['http_header'] ) ) {
				$result = json_decode( $content['result'], true );

				$credits_key = $result['credits'];

				if ( $credits_key ) {
					$credits_key = str_replace( '"', '', $credits_key );

					update_option( 'wtai_etag_credit_key', $credits_key );
					update_option( 'wtai_etag_credit_key_lasttime', strtotime( current_time( 'mysql' ) ) );

					$settings_credits = array(
						'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Credits',
					);
					$headers_key      = array(
						'Cache-Control' => 'no-cache',
						'Authorization' => 'Bearer ' . $this->get_web_token(),
					);

					$response_credit = $this->get_data_via_api( array(), $settings_credits, $headers_key, 'GET' );
					if ( 200 === intval( $response_credit['http_header'] ) ) {
						$credits = json_decode( $response_credit['result'], true );

						if ( $credits ) {
							update_option( 'wtai_credits_count', $credits );
						}
					}
				}
			}
		} else {
			$credits = $credits_count_array;
		}

		if ( $credits && isset( $credits['generation'] ) ) {
			$generation_parsed = array();
			foreach ( $credits['generation'] as $key => $val ) {
				$internal_key = '';
				if ( 'page title' === $key ) {
					$internal_key = 'page_title';
				} elseif ( 'page description' === $key ) {
					$internal_key = 'page_description';
				} elseif ( 'product description' === $key ) {
					$internal_key = 'product_description';
				} elseif ( 'excerpt' === $key ) {
					$internal_key = 'product_excerpt';
				} elseif ( 'open graph text' === $key ) {
					$internal_key = 'open_graph';
				}

				if ( $internal_key ) {
					$generation_parsed[ $internal_key ] = $val;
				}
			}

			$generation_tier_parsed = array();
			foreach ( $credits['generationTier'] as $key => $val ) {
				$internal_key = '';
				if ( 'page title' === $key ) {
					$internal_key = 'page_title';
				} elseif ( 'page description' === $key ) {
					$internal_key = 'page_description';
				} elseif ( 'product description' === $key ) {
					$internal_key = 'product_description';
				} elseif ( 'excerpt' === $key ) {
					$internal_key = 'product_excerpt';
				} elseif ( 'open graph text' === $key ) {
					$internal_key = 'open_graph';
				}

				if ( $internal_key ) {
					$generation_tier_parsed[ $internal_key ] = $val;
				}
			}

			$credits['generationParsed']     = $generation_parsed;
			$credits['generationTierParsed'] = $generation_tier_parsed;
		}

		return $credits;
	}

	/**
	 * Get closest api region.
	 *
	 * @return string $fastest_region Faster region.
	 */
	public function get_api_region() {
		$settings = array(
			'remote_url' => 'https://' . WTAI_API_HOST . '/web/Regions',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
		);

		$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		$fastest_region          = '';
		$region_ping_times_array = array();
		if ( 200 === intval( $content['http_header'] ) ) {
			$regions = json_decode( $content['result'], true );

			if ( $regions ) {
				foreach ( $regions as $region ) {
					$settings_ping = array(
						'remote_url' => 'https://' . $region . '/text/Ping',
					);

					$headers_ping = array(
						'Cache-Control' => 'no-cache',
					);

					$content_ping = $this->get_data_via_api( array(), $settings_ping, $headers_ping, 'GET' );

					if ( 200 === intval( $content_ping['http_header'] ) ) {
						$region_ping_time = $content_ping['execution_time'];

						$region_ping_times_array[ $region ] = $region_ping_time;
					}
				}

				asort( $region_ping_times_array );

				$region_ping_times_keys_array = array_keys( $region_ping_times_array );

				$fastest_region = $region_ping_times_keys_array[0];
			}
		}

		return $fastest_region;
	}

	/**
	 * Record product reviewed status.
	 *
	 * @param array $api_results API results.
	 * @param int   $product_id Product ID.
	 * @param bool  $reviewed Reviewed status.
	 * @param int   $browsertime Browser time.
	 *
	 * @return array $api_results Filtered api results.
	 */
	public function record_product_reviewed( $api_results = array(), $product_id = 0, $reviewed = true, $browsertime = 0 ) {
		// Pass to api.
		$fields = apply_filters( 'wtai_fields', array() );
		$fields = array_keys( $fields );

		$api_results = array();
		$api_fields  = array(
			'browsertime' => $browsertime,
			'publish'     => false,
			'reviewed'    => $reviewed,
		);

		$api_result_values = apply_filters(
			'wtai_generate_product_text',
			array(),
			$product_id,
			array(
				'fields'               => $fields,
				'includeUpdateHistory' => true,
			)
		);

		foreach ( $fields as $field_key ) {
			$text_id = $api_result_values[ $product_id ][ $field_key ][0]['id'];

			if ( $text_id ) {
				$field_published = false;
				$field_reviewed  = 0;
				if ( $reviewed ) {
					if ( isset( $api_result_values[ $product_id ][ $field_key ][0]['history'][0] ) ) {
						$field_published = $api_result_values[ $product_id ][ $field_key ][0]['history'][0]['publish'];
						if ( '1' === $field_published ) {
							$field_published = true;
						} else {
							$field_published = false;
						}

						$field_reviewed = $api_results[ $product_id ][ $field ][0]['history'][0]['reviewed'];
					}

					if ( true === $field_published ) {
						$api_fields['publish'] = true;
					}
				}

				$proceed_with_update = true;
				if ( $reviewed && true === $field_published ) {
					$proceed_with_update = false;
				}

				if ( $proceed_with_update ) {
					$api_results[ $product_id ][ $field_key ] = array(
						'textId'  => esc_attr( $api_result_values[ $product_id ][ $field_key ][0]['id'] ),
						'output'  => $api_result_values[ $product_id ][ $field_key ][0]['value'],
						'publish' => $field_published,
					);
				}
			}
		}

		if ( $api_results ) {
			$api_results = apply_filters( 'wtai_stored_generate_text', $api_results, $api_fields );
		}

		return $api_results;
	}

	/**
	 * Get available credits from API
	 *
	 * @param array $result Result.
	 */
	public function get_available_credits( $result = array() ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Credit',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
		);
		$content  = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		if ( 200 === intval( $content['http_header'] ) ) {
			$content = json_decode( $content['result'], true );

			return $content;
		}

		return array();
	}

	/**
	 * Check if there is enough credit to use
	 *
	 * @param int $credit_to_use Credit to use.
	 *
	 * @return array $output Output.
	 */
	public function is_available_credit( $credit_to_use = 0 ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Credit/isAvailable/' . $credit_to_use,
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
		);
		$content  = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		$is_available = 0;
		$message      = 'Insufficient credits.'; // Internal message for insufficient credits.
		if ( 200 === intval( $content['http_header'] ) ) {
			$is_available = 1;
			$message      = '';
		} else {
			$content = json_decode( $content['result'], true );
			$message = $content['error'];
		}

		$output = array(
			'is_available' => $is_available,
			'message'      => $message,
		);

		return $output;
	}

	/**
	 * Check premium account.
	 */
	public function check_premium_account() {
		global $pagenow;

		$referrer = wp_get_referer();

		$check_account_details = false;
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( is_user_logged_in() &&
			( ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) ) || // phpcs:ignore WordPress.Security.NonceVerification
			( $referrer && ( ( false !== strpos( $referrer, 'write-text-ai' ) || false !== strpos( $referrer, 'write-text-ai-settings' ) || false !== strpos( $referrer, 'write-text-ai-category' ) ) ) ) ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
			$check_account_details = true;
		}

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		$allowed_ajax_actions = array(
			'wtai_product_data',
			'wtai_single_product_data_text',
			'wtai_show_popup_banners',
			'wtai_generate_text',
			'wtai_category_data',
			'wtai_single_category_data_text',
			'generate_category_text',
			'wtai_get_async_modals',
			'wtai_get_async_modals_category',
			'show_v2_popup_banner',
			'wtai_close_v2_popup_banner',
		);

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( $is_ajax && isset( $_REQUEST['action'] ) && ! in_array( $_REQUEST['action'], $allowed_ajax_actions, true ) ) {
			$check_account_details = false;
		}

		if ( ! $check_account_details ) {
			return;
		}

		$api_request_data = '';
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) ) {
			$api_request_data .= ' Page: ' . sanitize_text_field( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_REQUEST['action'] ) ) {
			$api_request_data .= ' Action: ' . sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}

		$account_credit_details = wtai_get_account_credit_details( false, 'check_premium_account > ' . $api_request_data );

		$is_premium = isset( $account_credit_details['is_premium'] ) ? $account_credit_details['is_premium'] : false;

		define( 'WTAI_PREMIUM', $is_premium );
		define( 'WTAI_CREDIT_ACCOUNT_DETAILS', $account_credit_details );
	}

	/**
	 * Get product extension reviews.
	 *
	 * @param array $reviews Review data.
	 * @param int   $product_id Product ID.
	 */
	public function get_product_extension_review( $reviews = array(), $product_id = 0 ) {
		if ( $product_id ) {
			$languages = array();

			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ), false );
			$language = str_replace( '_', '-', $language );

			if ( $language ) {
				$languages[] = $language;
			}

			$review_extension_lang = wtai_get_review_extension_language();
			if ( $review_extension_lang ) {
				$languages[] = $review_extension_lang;
			}

			$params = array(
				'type'     => 'Product',
				'recordId' => $product_id,
				'all'      => 'true',
			);

			$reviews = array();
			foreach ( $languages as $lang ) {
				$params['language'] = $lang;

				$settings = array(
					'remote_url' => 'https://' . $this->api_base_url . '/text/Review?' . http_build_query( $params ),
				);

				$headers = array(
					'Cache-Control' => 'no-cache',
					'Host'          => $this->api_base_url,
					'Authorization' => 'Bearer ' . $this->get_web_token(),
					'Content-Type'  => 'application/json',
				);

				$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

				if ( 200 === intval( $api_results['http_header'] ) ) {
					$reviews_init = json_decode( $api_results['result'], true );

					if ( $reviews_init && is_array( $reviews_init['reviews'] ) && isset( $reviews_init['reviews'][0] ) ) {
						$reviews = $reviews_init;
					}
				} else {
					$reviews = array();
				}

				if ( $reviews ) {
					break;
				}
			}
		}

		return $reviews;
	}

	/**
	 * Save product extension review.
	 *
	 * @param array $results Results data.
	 * @param array $review_ids Reviews id list.
	 * @param int   $product_id Product ID.
	 * @param int   $field_types Field types.
	 */
	public function save_product_extension_review( $results, $review_ids = array(), $product_id = null, $field_types = array() ) {
		$results = array();
		if ( $review_ids ) {
			foreach ( $review_ids as $review_id ) {
				$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ), false );
				$language = str_replace( '_', '-', $language );

				$review_extension_lang = wtai_get_review_extension_language();
				if ( $review_extension_lang ) {
					$language = $review_extension_lang;
				}

				$curl_params             = array();
				$curl_params['id']       = $review_id;
				$curl_params['type']     = 'Product';
				$curl_params['recordId'] = (string) $product_id;
				$curl_params['url']      = get_permalink( $product_id );

				$fields = array();
				foreach ( $field_types as $type ) {
					$type_api_key = apply_filters( 'wtai_field_conversion', trim( $type ), 'product' );

					$fields[] = array(
						'field'  => $type_api_key,
						'status' => -1,
					);
				}

				$curl_params['fields'] = $fields;

				$settings = array(
					'remote_url' => 'https://' . $this->api_base_url . '/text/Review',
				);

				$headers = array(
					'Cache-Control'   => 'no-cache',
					'Host'            => $this->api_base_url,
					'Authorization'   => 'Bearer ' . $this->get_web_token(),
					'Content-Type'    => 'application/json',
					'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
				);

				$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

				if ( 200 === intval( $api_results['http_header'] ) ) {
					$api_results = json_decode( $api_results['result'], true );

					$results[ $review_id ] = $api_results;
				}
			}
		}

		return $results;
	}

	/**
	 * Get generate product status from the API.
	 *
	 * @param array  $results    Results from the API.
	 * @param array  $fields     Fields from the product.
	 * @param string $continuation_token Continuation token from the API.
	 */
	public function get_review_product_extension_status( $results, $fields = array(), $continuation_token = '' ) {
		$params             = $fields;
		$params['type']     = 'Product';
		$params['storeId']  = wtai_get_store_id();
		$params['pageSize'] = 100;

		$languages = array();

		$language = apply_filters( 'wtai_language_code', wtai_get_site_language(), false );
		$language = str_replace( '_', '-', $language );

		if ( $language ) {
			$languages[] = $language;
		}

		$review_extension_lang = wtai_get_review_extension_language();
		if ( $review_extension_lang ) {
			$languages[] = $review_extension_lang;
		}

		if ( isset( $params['status'] ) ) {
			if ( ! is_array( $params['status'] ) ) {
				$params['status'] = rawurlencode( apply_filters( 'wtai_field_conversion', $params['status'], 'product' ) );
			} else {
				$wtai_statuses = array();
				foreach ( $params['status'] as $status_value ) {
					$wtai_statuses[] = rawurlencode( apply_filters( 'wtai_field_conversion', $status_value, 'product' ) );
				}

				if ( $wtai_statuses ) {
					$params['status'] = $wtai_statuses;
				}
			}
		}

		$add_params = '';
		if ( isset( $params['wtai_fields'] ) ) {
			if ( is_array( $params['wtai_fields'] ) ) {
				$wtai_fields = array();
				foreach ( $params['wtai_fields'] as $value ) {
					$wtai_fields[] = 'fields=' . rawurlencode( apply_filters( 'wtai_field_conversion', $value, 'product' ) );
				}
				$add_params .= implode( '&', $wtai_fields );
			}

			unset( $params['wtai_fields'] );
		}

		if ( isset( $params['startDate'] ) ) {
			$params['startDate'] = gmdate( 'Y-m-d\TH:i:s.s\Z', strtotime( $params['startDate'] ) );
		}

		if ( isset( $params['endDate'] ) ) {
			$params['endDate'] = gmdate( 'Y-m-d\TH:i:s.s\Z', strtotime( $params['endDate'] ) );
		}

		if ( $add_params ) {
			$add_params = '&' . $add_params;
		}

		foreach ( $languages as $lang ) {
			$params['language'] = $lang;

			$url = 'https://' . $this->api_base_url . '/text/Review/Status?' . http_build_query( $params ) . $add_params;

			$settings = array(
				'remote_url' => $url,
			);

			$headers = array(
				'Cache-Control' => 'no-cache',
				'Host'          => $this->api_base_url,
				'Authorization' => 'Bearer ' . $this->get_web_token(),
				'Content-Type'  => 'application/json',
			);

			$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

			$continuation_token = '';
			if ( 200 === intval( $api_results['http_header'] ) ) {
				$api_results = json_decode( $api_results['result'], true );

				if ( isset( $api_results['records'] ) && ( is_array( $api_results['records'] ) && count( $api_results['records'] ) > 0 ) ) {
					$results = array();
					foreach ( $api_results['records'] as $records ) {
						if ( ! in_array( $records['recordId'], $results, true ) ) {
							$results[] = $records['recordId'];
						}
					}

					$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
					if ( $continuation_token ) {
						$orig_params = $params;
						while ( $continuation_token ) {
							$orig_params['continuationToken'] = $continuation_token;

							$url = 'https://' . $this->api_base_url . '/text/Review/Status?' . http_build_query( $orig_params ) . $add_params;

							$settings = array(
								'remote_url' => $url,
							);

							$headers = array(
								'Cache-Control' => 'no-cache',
								'Authorization' => 'Bearer ' . $this->get_web_token(),
								'Content-Type'  => 'application/json',
							);

							$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );
							if ( 200 === intval( $api_results['http_header'] ) ) {
								$api_results = json_decode( $api_results['result'], true );

								if ( isset( $api_results['records'] ) && ( is_array( $api_results['records'] ) && count( $api_results['records'] ) > 0 ) ) {
									foreach ( $api_results['records'] as $records ) {
										if ( ! in_array( $records['recordId'], $results, true ) ) {
											$results[] = $records['recordId'];
										}
									}

									$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
								} else {
									$continuation_token = '';
									break;
								}
							} else {
								$continuation_token = '';
								break;
							}
						}
					}

					break;
				}
			}
		}

		return $results;
	}

	/**
	 * Send main image to API.
	 *
	 * @param array  $results  Results from the API.
	 * @param int    $record_id Product ID.
	 * @param int    $attachment_id Attachment ID.
	 * @param int    $browsertime   Browser Time.
	 * @param bool   $overwrite   Overwrite parameter.
	 * @param string $type   Type of the product.
	 */
	public function save_product_image_to_api( $results = array(), $record_id = 0, $attachment_id = 0, $browsertime = 0, $overwrite = false, $type = 'product' ) {
		if ( ! $record_id || ! $attachment_id ) {
			return array();
		}

		$image_url = wp_get_attachment_url( $attachment_id );

		if ( 'category' === $type ) {
			$language = apply_filters( 'wtai_language_code', get_locale() );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
		}

		$language = str_replace( '_', '-', $language );

		$curl_params                = array();
		$curl_params['storeId']     = wtai_get_store_id();
		$curl_params['ipAddress']   = $this->get_client_ip();
		$curl_params['browsertime'] = intval( $browsertime );
		$curl_params['imageId']     = strval( $attachment_id );

		$skip_url_param = false;
		if ( false !== strpos( $curl_params['storeId'], '.test' ) ) {
			$skip_url_param = true;
		}

		if ( wtai_is_image_publicly_available( $image_url ) === true && ! $skip_url_param ) {
			$curl_params['url'] = $image_url;
		} else {
			$attachment_file = get_attached_file( $attachment_id );

			if ( ! $attachment_file ) {
				return array();
			}

			// Read the file content.
			$image_data = file_get_contents( $attachment_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

			// Convert to base64.
			$image_data_formatted = '';
			if ( $image_data ) {
				$image_base64 = base64_encode( $image_data ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

				// Get file extension. If it is an avif file, then set the mime type to image/avif.
				$image_extension = pathinfo( $attachment_file, PATHINFO_EXTENSION );
				if ( 'avif' === $image_extension ) {
					$image_mime_type = 'image/avif';
				} else {
					$image_mime_type = mime_content_type( $attachment_file );
				}

				$image_data_formatted = 'data:' . $image_mime_type . ';base64,' . $image_base64;
			}

			if ( $image_data_formatted ) {
				$curl_params['imageData'] = $image_data_formatted;
			}
		}

		if ( $overwrite ) {
			$curl_params['overwrite'] = true;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image',
		);

		$headers = array(
			'Cache-Control'   => 'no-cache',
			'Host'            => $this->api_base_url,
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Content-Type'    => 'application/json',
			'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			$results = $api_results;
		} else {
			$api_results = json_decode( $api_results['result'], true );
			if ( isset( $api_results['error'] ) ) {
				$results['error'] = $api_results['error'];
			}
		}

		return $results;
	}

	/**
	 * Get image data from API.
	 *
	 * @param array  $results  Results from the API.
	 * @param int    $record_ids Record IDS.
	 * @param int    $attachment_id Attachment ID.
	 * @param bool   $include_history   Include history.
	 * @param string $type   Type.
	 */
	public function get_product_image_from_api( $results = array(), $record_ids = array(), $attachment_id = 0, $include_history = false, $type = 'product' ) {
		if ( ! $attachment_id ) {
			return array();
		}

		if ( 'category' === $type ) {
			$language = apply_filters( 'wtai_language_code', get_locale() );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $record_ids );
		}

		$language = str_replace( '_', '-', $language );

		$params             = array();
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['imageId']  = $attachment_id;

		if ( $include_history ) {
			$params['includeUpdateHistory'] = $include_history;
		}

		$settings    = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image?' . http_build_query( $params ),
		);
		$headers     = array(
			'Cache-Control'   => 'no-cache',
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Accept-Language' => $language,
		);
		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );
		}

		return $results;
	}

	/**
	 * Get alt texts for product images.
	 *
	 * @param array $results  Results from the API.
	 * @param int   $product_id Product ID.
	 * @param int   $image_id Image id.
	 * @param bool  $include_history Include history.
	 */
	public function get_alt_text_for_image( $results = array(), $product_id = 0, $image_id = 0, $include_history = false ) {
		if ( ! $product_id || ! $image_id ) {
			return array();
		}

		$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
		$language = str_replace( '_', '-', $language );

		$image_id = strval( $image_id );

		$params             = array();
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['imageId']  = $image_id;

		if ( $include_history ) {
			$params['includeUpdateHistory'] = 'true';
		}

		$settings    = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image?' . http_build_query( $params ),
		);
		$headers     = array(
			'Cache-Control'   => 'no-cache',
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Accept-Language' => $language,
		);
		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );
		}

		return $results;
	}

	/**
	 * Get alt texts for product images.
	 *
	 * @param array $results  Results from the API.
	 * @param int   $product_id Product ID.
	 * @param array $image_ids Array of image attachment ids.
	 * @param bool  $include_history Include history.
	 */
	public function get_alt_text_for_images( $results = array(), $product_id = 0, $image_ids = array(), $include_history = false ) {
		if ( ! $image_ids ) {
			$image_ids = wtai_get_product_image( $product_id );
		}

		if ( ! $image_ids ) {
			return array();
		}

		$image_ids = array_map( 'strval', $image_ids );

		$language = '';
		if ( $product_id ) {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
		} else {
			$language = apply_filters( 'get_language_locale', wtai_get_site_language() );
		}

		$language = str_replace( '_', '-', $language );

		$params             = array();
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['images']   = $image_ids;

		if ( $include_history ) {
			$params['includeUpdateHistory'] = 'true';
		}

		$settings    = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/List?' . http_build_query( $params ),
		);
		$headers     = array(
			'Cache-Control'   => 'no-cache',
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Accept-Language' => $language,
		);
		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );

			if ( ! empty( $results ) && isset( $results['images'] ) ) {
				$results_image = $results['images'];

				$results = array();
				foreach ( $results_image as $key => $result ) {
					$image_id = $result['imageId'];

					$results[ $image_id ] = $result;
				}
			}
		}

		return $results;
	}

	/**
	 * Generate alt texts for product images.
	 *
	 * @param array $results  Results from the API.
	 * @param int   $product_id Product ID.
	 * @param array $image_ids Array of image attachment ids.
	 * @param array $keywords Array of keywords.
	 * @param int   $browsertime Browser time.
	 */
	public function generate_alt_text_for_images( $results = array(), $product_id = 0, $image_ids = array(), $keywords = array(), $browsertime = 0 ) {
		if ( ! $image_ids || ! $product_id ) {
			return array();
		}

		$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
		$language = str_replace( '_', '-', $language );

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/GenerateAltText',
		);

		$headers = array(
			'Cache-Control'   => 'no-cache',
			'Host'            => $this->api_base_url,
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Content-Type'    => 'application/json',
			'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
		);

		// Split the request into multiple requests if the number of images is more than the max image per request.
		$global_rule_fields             = apply_filters( 'wtai_global_rule_fields', array() );
		$max_image_alt_text_per_request = $global_rule_fields['maxImageAltTextPerRequest'];

		$image_ctr       = 0;
		$split_index     = 0;
		$split_image_ids = array();
		foreach ( $image_ids as $image_id ) {
			if ( $image_ctr < $max_image_alt_text_per_request ) {
				$split_image_ids[ $split_index ][] = $image_id;
			} else {
				++$split_index;
				$split_image_ids[ $split_index ][] = $image_id;
				$image_ctr                         = -1;
			}

			++$image_ctr;
		}

		foreach ( $split_image_ids as $image_ids_to_process ) {
			$curl_params                = array();
			$curl_params['storeId']     = wtai_get_store_id();
			$curl_params['ipAddress']   = $this->get_client_ip();
			$curl_params['browsertime'] = intval( $browsertime );
			$curl_params['productName'] = get_the_title( $product_id );
			$curl_params['language']    = $language;

			if ( $keywords ) {
				$curl_params['keywords'] = $keywords;
			}

			$images_data = array();
			foreach ( $image_ids_to_process as $image_id ) {
				// Make sure the image is uploaded in the API.
				$image_api_data = wtai_get_image_for_api_generation( $product_id, $image_id, $browser_time, false );

				$alt_text = get_post_meta( $image_id, '_wp_attachment_image_alt', true );

				if ( $image_api_data && isset( $image_api_data['url'] ) ) {
					$images_data[] = array(
						'imageId'      => strval( $image_id ),
						'currentValue' => strval( $alt_text ),
					);
				}
			}

			$curl_params['images'] = $images_data;

			$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

			if ( 200 === intval( $api_results['http_header'] ) ) {
				$api_results = json_decode( $api_results['result'], true );

				$results[] = $api_results;
			} else {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['error'] ) ) {
					$results['error'] = $api_results['error'];
				}
			}
		}

		return $results;
	}

	/**
	 * Save alt data to API.
	 *
	 * @param array $results  Results from the API.
	 * @param array $payload  Payload.
	 */
	public function save_alt_text_for_image_api( $results = array(), $payload = array() ) {
		$product_id  = isset( $payload['product_id'] ) ? $payload['product_id'] : 0;
		$browsertime = isset( $payload['browsertime'] ) ? $payload['browsertime'] : 0;
		$data_values = isset( $payload['data_values'] ) ? $payload['data_values'] : array();
		$publish     = isset( $payload['publish'] ) ? $payload['publish'] : 0;

		if ( $publish ) {
			$publish = true;
		} else {
			$publish = false;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/altText',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
		$language = str_replace( '_', '-', $language );

		$alt_text_data = array();
		foreach ( $data_values as $value ) {
			$attachment_id = $value['attachment_id'];
			$alt_text      = $value['alt_text'];
			$text_id       = $value['text_id'];

			$curl_params                = array();
			$curl_params['storeId']     = wtai_get_store_id();
			$curl_params['ipAddress']   = $this->get_client_ip();
			$curl_params['browsertime'] = intval( $browsertime );
			$curl_params['publish']     = $publish;
			$curl_params['language']    = $language;
			$curl_params['imageId']     = strval( $attachment_id );
			$curl_params['textId']      = $text_id;
			$curl_params['value']       = wp_strip_all_tags( $alt_text );

			if ( $publish ) {
				// Tag as Reviewed = true automatically if published.
				$curl_params['reviewed'] = true;

				// Only apply wp_slash if the value is a string containing backslashes.
				if ( is_string( $alt_text ) && false !== strpos( $alt_text, '\\' ) ) {
					$alt_text = wp_slash( $alt_text );
				}

				$alt_text_data[] = array(
					'attachment_id' => $attachment_id,
					'alt_text'      => $alt_text,
				);
			}

			$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

			if ( 200 === intval( $api_results['http_header'] ) ) {
				$api_results = json_decode( $api_results['result'], true );

				$results[ $attachment_id ] = $api_results;
			} else {
				$results[ $attachment_id ] = $api_results;
			}
		}

		if ( $publish ) {
			do_action( 'wtai_transfer_save_alt_texts', $alt_text_data, $product_id );
		}

		return $results;
	}

	/**
	 * Save alt data to API.
	 *
	 * @param array $results  Results from the API.
	 * @param array $payload  Payload.
	 */
	public function save_alt_text_for_image_batch_api( $results = array(), $payload = array() ) {
		if ( ! $payload ) {
			return $results;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/altText/batch',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'images' => $payload,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Record statistics.
	 *
	 * @param string $action  Action.
	 * @param int    $count  Count.
	 */
	public function record_installation_statistics( $action = '', $count = 0 ) {
		$settings = array(
			'remote_url' => 'https://' . WTAI_API_HOST . '/web/Statistics',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Content-Type'  => 'application/json',
		);

		$curl_params             = array();
		$curl_params['action']   = $action;
		$curl_params['domain']   = str_replace( array( 'http://', 'https://' ), '', get_site_url() );
		$curl_params['platform'] = 'WordPress';
		$curl_params['count']    = $count;

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

		return $api_results;
	}

	/**
	 * Get deactivation survey questions from the platform.
	 *
	 * @param array $results Results.
	 * @return array
	 */
	public function get_deactivation_questions( $results = array() ) {
		if ( empty( $this->api_base_url ) ) {
			return array(
				'success' => false,
				'message' => __( 'The API base URL is not configured.', 'writetext-ai' ),
			);
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/Plugins/Deactivate/questions',
		);

		$headers     = $this->get_deactivation_survey_headers();
		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET', 'function: get_deactivation_questions' );

		if ( 200 !== intval( $api_results['http_header'] ) ) {
			return array(
				'success' => false,
				'message' => $this->get_deactivation_survey_error_message( $api_results, __( 'We could not load the deactivation survey.', 'writetext-ai' ) ),
			);
		}

		$question_items = json_decode( $api_results['result'], true );
		if ( ! is_array( $question_items ) ) {
			return array(
				'success' => false,
				'message' => __( 'The deactivation survey response was invalid.', 'writetext-ai' ),
			);
		}

		$results = array();
		foreach ( $question_items as $question_item ) {
			$normalized_question = $this->normalize_deactivation_question( $question_item );

			if ( ! empty( $normalized_question['key'] ) ) {
				$results[] = $normalized_question;
			}
		}

		return array(
			'success'   => true,
			'questions' => $results,
		);
	}

	/**
	 * Submit deactivation survey answers to the platform.
	 *
	 * @param array $results Results.
	 * @param array $choices Submitted choices.
	 * @return array
	 */
	public function submit_deactivation_survey( $results = array(), $choices = array() ) {
		if ( empty( $this->api_base_url ) ) {
			return array(
				'success' => false,
				'message' => __( 'The API base URL is not configured.', 'writetext-ai' ),
			);
		}

		$current_user = wp_get_current_user();
		$email        = isset( $current_user->user_email ) ? sanitize_email( $current_user->user_email ) : '';

		if ( '' === $email ) {
			return array(
				'success' => false,
				'message' => __( 'The current user email is unavailable.', 'writetext-ai' ),
			);
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/Plugins/Deactivate',
		);

		$headers     = $this->get_deactivation_survey_headers();
		$curl_params = array(
			'email'   => $email,
			'choices' => $this->normalize_deactivation_choices( $choices ),
		);
		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST', 'function: submit_deactivation_survey' );

		if ( in_array( intval( $api_results['http_header'] ), array( 200, 204 ), true ) ) {
			return array(
				'success' => true,
			);
		}

		return array(
			'success' => false,
			'message' => $this->get_deactivation_survey_error_message( $api_results, __( 'We could not submit the deactivation survey.', 'writetext-ai' ) ),
		);
	}

	/**
	 * Build deactivation survey request headers.
	 *
	 * @return array
	 */
	private function get_deactivation_survey_headers() {
		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json',
		);

		$web_token = $this->get_web_token();
		if ( '' !== $web_token ) {
			$headers['Authorization'] = 'Bearer ' . $web_token;
		}

		return $headers;
	}

	/**
	 * Normalize a deactivation survey question from the API.
	 *
	 * @param mixed $question_item Raw question item.
	 * @return array
	 */
	private function normalize_deactivation_question( $question_item ) {
		if ( ! is_array( $question_item ) ) {
			return array();
		}

		$question = array(
			'key'      => isset( $question_item['key'] ) ? sanitize_text_field( $question_item['key'] ) : '',
			'text'     => isset( $question_item['text'] ) ? sanitize_text_field( $question_item['text'] ) : '',
			'type'     => isset( $question_item['type'] ) ? sanitize_text_field( $question_item['type'] ) : '',
			'hidden'   => ! empty( $question_item['hidden'] ),
			'required' => ! empty( $question_item['required'] ),
			'options'  => array(),
		);

		if ( isset( $question_item['visibleWhen'] ) && is_array( $question_item['visibleWhen'] ) ) {
			$question['visibleWhen'] = array(
				'questionKey' => isset( $question_item['visibleWhen']['questionKey'] ) ? sanitize_text_field( $question_item['visibleWhen']['questionKey'] ) : '',
				'choices'     => array(),
			);

			if ( ! empty( $question_item['visibleWhen']['choices'] ) && is_array( $question_item['visibleWhen']['choices'] ) ) {
				foreach ( $question_item['visibleWhen']['choices'] as $choice_key ) {
					$choice_key = sanitize_text_field( $choice_key );

					if ( '' !== $choice_key ) {
						$question['visibleWhen']['choices'][] = $choice_key;
					}
				}
			}
		}

		if ( ! empty( $question_item['options'] ) && is_array( $question_item['options'] ) ) {
			foreach ( $question_item['options'] as $option_item ) {
				if ( ! is_array( $option_item ) ) {
					continue;
				}

				$option_key  = isset( $option_item['key'] ) ? sanitize_text_field( $option_item['key'] ) : '';
				$option_text = isset( $option_item['text'] ) ? sanitize_text_field( $option_item['text'] ) : '';

				if ( '' === $option_key ) {
					continue;
				}

				$question['options'][] = array(
					'key'  => $option_key,
					'text' => $option_text,
				);
			}
		}

		return $question;
	}

	/**
	 * Normalize deactivation survey choices from AJAX input.
	 *
	 * @param mixed $choices Submitted choices.
	 * @return array
	 */
	private function normalize_deactivation_choices( $choices ) {
		if ( ! is_array( $choices ) ) {
			return array();
		}

		$normalized_choices = array();

		foreach ( $choices as $choice_item ) {
			if ( ! is_array( $choice_item ) ) {
				continue;
			}

			$choice_key = isset( $choice_item['key'] ) ? sanitize_text_field( $choice_item['key'] ) : '';
			if ( '' === $choice_key ) {
				continue;
			}

			$choice_values = array();
			if ( ! empty( $choice_item['choices'] ) && is_array( $choice_item['choices'] ) ) {
				foreach ( $choice_item['choices'] as $choice_value ) {
					$choice_value = sanitize_text_field( $choice_value );

					if ( '' !== $choice_value ) {
						$choice_values[] = $choice_value;
					}
				}
			}

			if ( empty( $choice_values ) ) {
				continue;
			}

			$normalized_choices[] = array(
				'key'     => $choice_key,
				'choices' => array_values( array_unique( $choice_values ) ),
			);
		}

		return $normalized_choices;
	}

	/**
	 * Extract a readable error message from a deactivation survey API response.
	 *
	 * @param array  $api_results API response wrapper.
	 * @param string $default_message Default message.
	 * @return string
	 */
	private function get_deactivation_survey_error_message( $api_results, $default_message ) {
		$result_body = isset( $api_results['result'] ) ? $api_results['result'] : '';
		$parsed_body = json_decode( $result_body, true );

		if ( is_array( $parsed_body ) ) {
			$message_keys = array( 'message', 'error', 'Error', 'title', 'detail' );

			foreach ( $message_keys as $message_key ) {
				if ( ! empty( $parsed_body[ $message_key ] ) && is_string( $parsed_body[ $message_key ] ) ) {
					return sanitize_text_field( $parsed_body[ $message_key ] );
				}
			}
		}

		if ( is_string( $result_body ) && '' !== trim( $result_body ) ) {
			return sanitize_text_field( $result_body );
		}

		return $default_message;
	}

	/**
	 * Mark image alt text as reviewed.
	 *
	 * @param array $results  Results.
	 * @param int   $product_id  Product ID.
	 * @param array $data_values  Data payload values.
	 * @param bool  $reviewed  Reviewed status.
	 */
	public function record_alt_image_id_reviewed_api( $results = array(), $product_id = 0, $data_values = array(), $reviewed = false ) {
		if ( ! $product_id || ! $data_values ) {
			return $results;
		}

		$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
		$language = str_replace( '_', '-', $language );

		$api_results = array();
		$results     = array();

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/altText',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		foreach ( $data_values as $value ) {
			$attachment_id = $value['image_id'];
			$text_id       = $value['text_id'];
			$publish       = $value['publish'];
			$value         = $value['value'];

			$curl_params              = array();
			$curl_params['storeId']   = wtai_get_store_id();
			$curl_params['ipAddress'] = $this->get_client_ip();
			$curl_params['language']  = $language;
			$curl_params['imageId']   = strval( $attachment_id );
			$curl_params['textId']    = $text_id;
			$curl_params['reviewed']  = $reviewed;
			$curl_params['publish']   = $publish;
			$curl_params['value']     = $value;

			$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

			if ( 200 === intval( $api_results['http_header'] ) ) {
				$results[ $attachment_id ] = $api_results;
			} else {
				$results[ $attachment_id ] = $api_results;
			}
		}

		return $results;
	}

	/**
	 * Keywords AI analysis API call.
	 *
	 * @param  array  $results   Results.
	 * @param  int    $record_id Record ID.
	 * @param  array  $fields    Fields.
	 * @param  string $record_type Record type.
	 */
	public function get_ranked_keywords( $results, $record_id = 0, $fields = array(), $record_type = 'product' ) {
		if ( ! $record_id ) {
			return;
		}

		$language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/KeywordAnalysis/Ranked',
		);

		$headers = array(
			'Cache-Control'   => 'no-cache',
			'Host'            => $this->api_base_url,
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Content-Type'    => 'application/json',
			'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
		);

		$record_id = intval( $record_id );

		if ( 'category' === $record_type ) {
			$record_url = get_term_link( $record_id, 'product_cat' );

		} else {
			$record_url = get_permalink( $record_id );
		}

		$curl_params              = array();
		$curl_params['storeId']   = wtai_get_store_id();
		$curl_params['recordId']  = (string) $record_id;
		$curl_params['ipAddress'] = wtai_get_ip_address();
		$curl_params['url']       = $record_url;

		// For debugging ranked keywords data only.
		if ( defined( 'WTAI_TEST_PRODUCT_URL' ) ) {
			$curl_params['url'] = WTAI_TEST_PRODUCT_URL;
		}

		if ( isset( $fields['location_code'] ) ) {
			$curl_params['location_code'] = $fields['location_code'];
		}

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			if ( is_array( $api_results ) ) {
				$results['results'] = $api_results;
			} else {
				$results['error'] = __( 'No keyword ideas', 'writetext-ai' );
			}
		} elseif ( 404 === intval( $api_results['http_header'] ) ) {
			$results = array(); // Response if no ranked keywords were found for the url provided.
		} else {
			$results['error'] = WTAI_GENERAL_ERROR_MESSAGE;
		}

		if ( wtai_is_development_environment() ) {
			$results['detailed_result'] = array(
				'api_result'  => $api_results,
				'headers'     => $headers,
				'curl_params' => $curl_params,
			);
		}

		return $results;
	}

	/**
	 * Whether bulk keyword analysis or full automation should always fetch images.
	 *
	 * @param string $bulk_generate_type       Bulk generate type identifier.
	 * @param bool   $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool   $has_keyword_optimization Keyword optimization is enabled.
	 * @return bool
	 */
	private static function should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) {
		if ( in_array( $bulk_generate_type, array( 'bulk_keyword_analysis', 'bulk_full_automation' ), true ) ) {
			return true;
		}

		if ( $is_bulk_ko_only ) {
			return true;
		}

		if ( $has_keyword_optimization && ! $is_bulk_ko_only ) {
			return true;
		}

		return false;
	}

	/**
	 * Whether a selected field has a non-empty template assigned.
	 *
	 * @param array  $template_ids      Template IDs keyed by field type.
	 * @param array  $fields_to_process Selected fields to generate.
	 * @param string $field_key         Field key to check.
	 * @return bool
	 */
	private static function bulk_field_has_assigned_template( $template_ids, $fields_to_process, $field_key ) {
		if ( ! is_array( $fields_to_process ) || ! in_array( $field_key, $fields_to_process, true ) ) {
			return false;
		}

		if ( ! isset( $template_ids[ $field_key ] ) ) {
			return false;
		}

		$template_id = $template_ids[ $field_key ];

		return '' !== (string) $template_id && '0' !== (string) $template_id;
	}

	/**
	 * Whether category bulk generation should request images from the API.
	 *
	 * @param array $fields                   Generation field values.
	 * @param array $template_ids             Template IDs keyed by field type.
	 * @param array $fields_to_process        Selected fields to generate.
	 * @param bool  $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool  $has_keyword_optimization Keyword optimization is enabled.
	 * @return bool
	 */
	private function should_fetch_images_for_category_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization ) {
		$bulk_generate_type = isset( $fields['bulkGenerateType'] ) ? $fields['bulkGenerateType'] : '';

		if ( self::should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) ) {
			return true;
		}

		if ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
			return true;
		}

		return self::bulk_field_has_assigned_template( $template_ids, $fields_to_process, 'category_description' );
	}

	/**
	 * Whether product bulk generation should request images from the API.
	 *
	 * @param array  $fields                   Generation field values.
	 * @param array  $template_ids             Template IDs keyed by field type.
	 * @param array  $fields_to_process        Selected fields to generate.
	 * @param bool   $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool   $has_keyword_optimization Keyword optimization is enabled.
	 * @param string $bulk_generate_type       Bulk generate type identifier.
	 * @return bool
	 */
	public static function should_fetch_images_for_product_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization, $bulk_generate_type = '' ) {
		if ( self::should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) ) {
			return true;
		}

		if ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
			return true;
		}

		if ( ! empty( $fields['has_alt_text_selected'] ) ) {
			return true;
		}

		if ( isset( $fields['attr_fields'] ) && '' !== $fields['attr_fields'] ) {
			$attr_fields = explode( ',', $fields['attr_fields'] );
			if ( in_array( 'alt_text', $attr_fields, true ) ) {
				return true;
			}
		}

		if ( self::bulk_field_has_assigned_template( $template_ids, $fields_to_process, 'product_description' ) ) {
			return true;
		}

		return self::bulk_field_has_assigned_template( $template_ids, $fields_to_process, 'product_excerpt' );
	}

	/**
	 * Whether any of the given fields has a template with image analysis enabled.
	 *
	 * @param array $template_ids      Template IDs keyed by field type.
	 * @param array $fields_to_process Selected fields to generate.
	 * @param array $field_keys        Field keys to check.
	 * @return bool
	 */
	private static function bulk_field_has_template_with_image_analysis( $template_ids, $fields_to_process, $field_keys ) {
		foreach ( $field_keys as $field_key ) {
			if ( ! self::bulk_field_has_assigned_template( $template_ids, $fields_to_process, $field_key ) ) {
				continue;
			}

			$template_id = $template_ids[ $field_key ];

			if ( wtai_does_template_have_image( $template_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether product bulk generation has alt text selected.
	 *
	 * @param array $fields Generation field values.
	 * @return bool
	 */
	private static function product_bulk_has_alt_text_selected( $fields ) {
		if ( ! empty( $fields['has_alt_text_selected'] ) ) {
			return true;
		}

		if ( isset( $fields['attr_fields'] ) && '' !== $fields['attr_fields'] ) {
			$attr_fields = explode( ',', $fields['attr_fields'] );

			if ( in_array( 'alt_text', $attr_fields, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether product bulk generation should enable image analysis on the API.
	 *
	 * @param array  $fields                   Generation field values.
	 * @param array  $template_ids             Template IDs keyed by field type.
	 * @param array  $fields_to_process        Selected fields to generate.
	 * @param bool   $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool   $has_keyword_optimization Keyword optimization is enabled.
	 * @param string $bulk_generate_type       Bulk generate type identifier.
	 * @return bool
	 */
	public static function should_with_image_analysis_for_product_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization, $bulk_generate_type = '' ) {
		if ( '' === $bulk_generate_type && isset( $fields['bulkGenerateType'] ) ) {
			$bulk_generate_type = $fields['bulkGenerateType'];
		}

		if ( self::should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) ) {
			return true;
		}

		if ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
			return true;
		}

		if ( self::product_bulk_has_alt_text_selected( $fields ) ) {
			return true;
		}

		return self::bulk_field_has_template_with_image_analysis(
			$template_ids,
			$fields_to_process,
			array( 'product_description', 'product_excerpt' )
		);
	}

	/**
	 * Whether category bulk generation should enable image analysis on the API.
	 *
	 * @param array $fields                   Generation field values.
	 * @param array $template_ids             Template IDs keyed by field type.
	 * @param array $fields_to_process        Selected fields to generate.
	 * @param bool  $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool  $has_keyword_optimization Keyword optimization is enabled.
	 * @return bool
	 */
	private function should_with_image_analysis_for_category_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization ) {
		$bulk_generate_type = isset( $fields['bulkGenerateType'] ) ? $fields['bulkGenerateType'] : '';

		if ( self::should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) ) {
			return true;
		}

		if ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
			return true;
		}

		return self::bulk_field_has_template_with_image_analysis(
			$template_ids,
			$fields_to_process,
			array( 'category_description' )
		);
	}

	/**
	 * Get generate options text for the category.
	 *
	 * @param array  $results     Results.
	 * @param string $category_ids Category IDs.
	 * @param array  $fields      Fields.
	 */
	public function generate_category_options_text( $results, $category_ids = null, $fields = array() ) {
		if ( ! empty( $fields ) ) {
			if ( false !== strpos( $category_ids, ',' ) ) {
				$category_ids = explode( ',', $category_ids );
			} else {
				$category_ids = array( $category_ids );
			}

			$is_doing_bulk_generate = $fields['isDoingBulkGenerate'];

			$first_category_id = reset( $category_ids );

			$language = apply_filters( 'wtai_language_code_by_category', '', $first_category_id );
			$language = str_replace( '_', '-', $language );

			$language_array = explode( '-', $language );
			$language_code  = $language_array[0];

			$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
			$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
			$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

			$do_switch_back = false;
			if ( wtai_is_multilingual_plugin_active() ) {
				$category_language = $language;

				if ( $category_language !== $current_language ) {
					$category_language_code = wtai_get_language_code_from_locale( $category_language );

					if ( function_exists( 'pll_the_languages' ) ) {
						wtai_switch_polylang_language( $category_language_code );
					} elseif ( function_exists( 'icl_get_languages' ) ) {
						global $sitepress;

						$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $category_language_code );
					}

					$do_switch_back = true;
				}
			}

			$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

			$max_keyword_count          = isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD;
			$max_semantic_keyword_count = isset( $global_rule_fields['maxSemanticKeywords'] ) ? $global_rule_fields['maxSemanticKeywords'] : 0;

			$curl_params              = array();
			$curl_params['Type']      = 'Category';
			$curl_params['storeId']   = wtai_get_store_id();
			$curl_params['language']  = $language;
			$curl_params['ipAddress'] = $this->get_client_ip();

			if ( isset( $fields['queue'] ) && 1 === intval( $fields['queue'] ) ) {
				$curl_params['queue'] = true;
			}

			$site_localized_countries = wtai_get_site_localized_countries( $language_code );
			if ( $site_localized_countries ) {
				$curl_params['countries'] = $site_localized_countries;
			}

			if ( isset( $fields['includeRankedKeywords'] ) && $fields['includeRankedKeywords'] ) {
				$curl_params['includeRankedKeywords'] = true;
			}

			$generate_only = $fields['generate_only'];

			// Override the other details with special instructions during bulk generation.
			$special_instructions = '';
			if ( isset( $fields['specialInstructions'] ) && $fields['specialInstructions'] ) {
				$special_instructions               = wp_strip_all_tags( $fields['specialInstructions'] );
				$curl_params['specialInstructions'] = ( $special_instructions && isset( $global_rule_fields['maxOtherDetailsLength'] ) ) ? substr( $special_instructions, 0, $global_rule_fields['maxOtherDetailsLength'] ) : $special_instructions;
			}

			if ( isset( $fields['auto_transfer'] ) && 1 === intval( $fields['auto_transfer'] ) ) {
				$curl_params['forPublishing'] = true;
			}

			$error_images = array();
			if ( isset( $fields['error_images'] ) && $fields['error_images'] ) {
				$error_images = $fields['error_images'];

				// Convert elements to int values.
				$error_images = array_map( 'intval', $error_images );

				unset( $fields['error_images'] );
			}

			$fetch_record_data = array();

			if ( $is_doing_bulk_generate ) {
				$fetch_record_data['hasProductNames'] = false;
			}

			$has_keyword_optimization = false;
			$is_bulk_ko_only          = false;

			if ( isset( $fields['keywordOptimization'] ) && $fields['keywordOptimization'] ) {
				$max_name_length = isset( $global_rule_fields['maxNameLength'] ) ? $global_rule_fields['maxNameLength'] : 0;

				$keyword_optimization_settings = $fields['keywordOptimization'];

				$triggers = array();
				if ( isset( $fields['customKeywordOptimizationTriggers'] ) && $fields['customKeywordOptimizationTriggers'] ) {
					$triggers = $fields['customKeywordOptimizationTriggers'];
				} else {
					$custom_automatic_text_optimization = '';
					if ( isset( $fields['customAutomaticTextOptimization'] ) && $fields['customAutomaticTextOptimization'] ) {
						$custom_automatic_text_optimization = $fields['customAutomaticTextOptimization'];
					}

					$triggers = wtai_get_global_trigger_actions( 'category', $custom_automatic_text_optimization );
				}

				$keyword_optimization_settings['triggers'] = $triggers;

				if ( isset( $keyword_optimization_settings['doKeywordOptimizationOnly'] ) && $keyword_optimization_settings['doKeywordOptimizationOnly'] ) {
					$keyword_optimization_settings['doKeywordOptimizationOnly'] = true;
					$curl_params['queue']                                       = true;
					$is_bulk_ko_only = true;
				} else {
					$keyword_optimization_settings['doKeywordOptimizationOnly'] = false;
				}

				// Get random products from the category.
				if ( ! $is_doing_bulk_generate ) {
					$random_products                           = wtai_get_random_category_product_names( $first_category_id, 100, $max_name_length );
					$keyword_optimization_settings['products'] = $random_products;
				} else {
					$fetch_record_data['hasProductNames'] = true;
				}

				// Force debug error.
				if ( 'development' === WTAI_KEYWORD_OPTIMIZATION_ENV ) {
					$simulate_failed = false;
					if ( defined( 'WTAI_KEYWORD_OPTIMIZATION_DEBUG' ) && WTAI_KEYWORD_OPTIMIZATION_DEBUG ) {
						$simulate_failed = true;
					}

					$keyword_optimization_settings['developmentSettings'] = array(
						'waitTimePerStep'    => 1000,
						'maxSteps'           => 9,
						'failAfterFirstStep' => $simulate_failed,
					);
				}

				$curl_params['keywordOptimization'] = $keyword_optimization_settings;

				$has_keyword_optimization = true;
			}

			if ( 'development' === WTAI_KEYWORD_OPTIMIZATION_ENV ) {
				$curl_params['development'] = true;
			}

			if ( defined( 'WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS' ) && WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS > 0 ) {
				$curl_params['developmentQueueWaitTimeInSeconds'] = WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS;
			}

			$fields_to_process = $fields['fields'];

			$template_ids = array();
			if ( isset( $fields['templateIds'] ) && ! empty( $fields['templateIds'] ) ) {
				$template_ids = $fields['templateIds'];
			}

			$training_model_id = 0;
			if ( isset( $fields['trainingModelId'] ) && ! empty( $fields['trainingModelId'] ) ) {
				$training_model_id = $fields['trainingModelId'];
			}

			$included_template_image_ids = array();
			if ( isset( $fields['template_image_ids'] ) && ! empty( $fields['template_image_ids'] ) ) {
				$included_template_image_ids = $fields['template_image_ids'];
				$included_template_image_ids = array_map( 'intval', $included_template_image_ids );
			}

			if ( $fetch_record_data ) {
				$curl_params['fetchRecordData'] = $fetch_record_data;
			}

			if ( $is_doing_bulk_generate && $this->should_fetch_images_for_category_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization ) ) {
				$curl_params['fetchImages'] = true;
			}

			if ( $is_doing_bulk_generate && ! $this->should_with_image_analysis_for_category_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization ) ) {
				$curl_params['noImageAnalysis'] = true;
			}

			$style     = isset( $fields['styles'] ) ? $fields['styles'] : apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
			$tones     = ( isset( $fields['tones'] ) ) ? $fields['tones'] : apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
			$audiences = ( isset( $fields['audiences'] ) ) ? $fields['audiences'] : apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );
			if ( ! $audiences ) {
				$audiences = array();
			}

			if ( is_array( $audiences ) ) {
				$audiences = array_filter( $audiences );
			}

			$custom_audience = ( isset( $fields['customAudience'] ) ) ? $fields['customAudience'] : apply_filters( 'wtai_global_settings', 'wtai_installation_custom_audience' );
			$custom_tone     = ( isset( $fields['customTone'] ) ) ? $fields['customTone'] : apply_filters( 'wtai_global_settings', 'wtai_installation_custom_tone' );
			$custom_style    = ( isset( $fields['customStyle'] ) ) ? $fields['customStyle'] : apply_filters( 'wtai_global_settings', 'wtai_installation_custom_style' );

			if ( $is_doing_bulk_generate ) {
				$generation_parameters = array();

				if ( ! $training_model_id ) {
					$generation_parameters['style'] = $style;

					if ( is_array( $tones ) ) {
						if ( 1 === count( $tones ) ) {
							$generation_parameters['tone'] = reset( $tones );
						} else {
							$generation_parameters['tones'] = $tones;
						}
					}

					// Audiences.
					if ( is_array( $audiences ) ) {
						$audiences = array_filter( $audiences );

						if ( 1 === count( $audiences ) ) {
							$generation_parameters['audience'] = reset( $audiences );
						} elseif ( count( $audiences ) > 1 ) {
							$generation_parameters['audiences'] = $audiences;
						}
					}

					// Custom audience.
					if ( $custom_audience ) {
						$generation_parameters['customAudience'] = $custom_audience;
					}

					// Custom tone.
					if ( $custom_tone ) {
						$generation_parameters['customTone'] = stripslashes( $custom_tone );
					}

					// Custom style.
					if ( $custom_style ) {
						$generation_parameters['customStyle'] = stripslashes( $custom_style );
					}
				}

				if ( isset( $fields['enableResearch'] ) ) {
					$generation_parameters['enableResearch'] = $fields['enableResearch'];
				}

				if ( $training_model_id ) {
					$generation_parameters['brandVoiceId'] = $training_model_id;
				}

				if ( $generation_parameters ) {
					$curl_params['generationParameters'] = $generation_parameters;
				}
			}

			$curl_params['Texts'] = array();

			foreach ( $category_ids as $category_id ) {
				$category_id = intval( $category_id );

				$category = get_term( $category_id, 'product_cat' );

				$curl_field_texts = array();
				$fields_value     = $fields_to_process;

				$generation_limit_vars                = wtai_get_generation_limit_vars();
				$max_reference_input_character_length = intval( $generation_limit_vars['maxReferenceInputCharacterLength'] );

				foreach ( $fields_value as $meta_key ) {
					if ( ! $meta_key ) {
						continue;
					}

					$meta_field_value = array(
						'field' => strtolower( apply_filters( 'wtai_field_conversion', $meta_key, 'category' ) ),
					);

					if ( isset( $fields[ $meta_key . '_length_min' ] ) && $fields[ $meta_key . '_length_min' ] ) {
						$meta_field_value['minWords'] = $fields[ $meta_key . '_length_min' ];
					}

					if ( isset( $fields[ $meta_key . '_length_max' ] ) && $fields[ $meta_key . '_length_max' ] ) {
						$meta_field_value['maxWords'] = $fields[ $meta_key . '_length_max' ];
					}

					// Template id.
					if ( isset( $template_ids[ $meta_key ] ) && ! empty( $template_ids[ $meta_key ] ) ) {
						$meta_field_value['templateId'] = $template_ids[ $meta_key ];
					}

					// Simulate error.
					$simulate_error = false;
					if ( $simulate_error ) {
						if ( 'page_title' === $meta_key ||
							'page_description' === $meta_key ||
							'product_description' === $meta_key ||
							'product_excerpt' === $meta_key ||
							'open_graph' === $meta_key ||
							'category_description' === $meta_key
						) {
							$meta_field_value['developmentThrowErrorInSeconds'] = 1;
						}
					}

					$curl_field_texts[] = $meta_field_value;
				}

				$category_url = get_term_link( $category_id );

				// For debugging ranked keywords data only.
				if ( defined( 'WTAI_TEST_PRODUCT_URL' ) && $has_keyword_optimization ) {
					$category_url = WTAI_TEST_PRODUCT_URL;
				}

				$text_results = array(
					'RecordId'   => (string) $category_id,
					'sku'        => '',
					'url'        => $category_url,
					'name'       => ( isset( $global_rule_fields['maxNameLength'] ) ) ? substr( $category->name, 0, $global_rule_fields['maxNameLength'] ) : $category->name,
					'Attributes' => array(),
					'fields'     => $curl_field_texts,
				);

				$otherdetails = '';
				if ( ! $is_doing_bulk_generate ) {
					if ( isset( $fields['otherproductdetails'] ) && $fields['otherproductdetails'] ) {
						$otherdetails = $fields['otherproductdetails'];
					} else {
						$other_category_details = wtai_get_category_other_details( $category_id );

						if ( $other_category_details && 1 === intval( $other_category_details['enabled'] ) && '' !== $other_category_details['value'] ) {
							$otherdetails = $other_category_details['value'];
						}
					}
				}

				if ( $otherdetails ) {
					$otherdetails = wp_strip_all_tags( $otherdetails );

					$text_results['otherDetails'] = ( $otherdetails && isset( $global_rule_fields['maxOtherDetailsLength'] ) ) ? substr( $otherdetails, 0, $global_rule_fields['maxOtherDetailsLength'] ) : $otherdetails;
				}

				if ( isset( $fields['formalLanguage'] ) && $fields['formalLanguage'] ) {
					$text_results['formalLanguage'] = $fields['formalLanguage'];
				}

				if ( ! $is_doing_bulk_generate ) {
					if ( ! $training_model_id ) {
						$text_results['style'] = $style;

						// Temporary only one for now.
						if ( is_array( $tones ) ) {
							if ( 1 === count( $tones ) ) {
								$text_results['tone'] = reset( $tones );
							} else {
								$text_results['tones'] = $tones;
							}
						}

						if ( is_array( $audiences ) ) {
							if ( 1 === count( $audiences ) ) {
								$text_results['audience'] = reset( $audiences );
							} elseif ( count( $audiences ) > 1 ) {
								$text_results['audiences'] = $audiences;
							}
						}

						if ( $custom_audience ) {
							$text_results['customAudience'] = $custom_audience;
						}

						if ( $custom_tone ) {
							$text_results['customTone'] = stripslashes( $custom_tone );
						}

						if ( $custom_style ) {
							$text_results['customStyle'] = stripslashes( $custom_style );
						}
					}

					if ( isset( $fields['enableResearch'] ) ) {
						$text_results['enableResearch'] = $fields['enableResearch'];
					}

					if ( $training_model_id ) {
						$text_results['brandVoiceId'] = $training_model_id;
					}
				}

				// Remove if empty attributes.
				if ( ! $text_results['Attributes'] ) {
					unset( $text_results['Attributes'] );
				}

				// Handle featured image prompt for single category generation.
				if ( ! $is_doing_bulk_generate && isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
					// Get main featured image attachment id.
					$featured_image_id  = get_term_meta( $category_id, 'thumbnail_id', true );
					$featured_image_url = wp_get_attachment_url( $featured_image_id );

					if ( $featured_image_id && ! in_array( intval( $featured_image_id ), $error_images, true ) ) {
						$text_results['images'] = array( strval( $featured_image_id ) );
					}
				}

				// Handling for representative products here.
				$representative_product_data = array();
				if ( ! $is_doing_bulk_generate && $fields['representative_product_ids'] ) {
					$template_image_size = apply_filters( 'wtai_template_image_size', 'large' );

					foreach ( $fields['representative_product_ids'] as $rep_prod_id ) {
						if ( $rep_prod_id ) {
							$use_rep_product = false;
							if ( wtai_is_multilingual_plugin_active() ) {
								$product_language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $rep_prod_id ) );
								$product_language = str_replace( '_', '-', $product_language );

								if ( $product_language === $language ) {
									$use_rep_product = true;
								}
							} else {
								$use_rep_product = true;
							}

							if ( $use_rep_product ) {
								$rep_prod_featured_image_id  = get_post_thumbnail_id( $rep_prod_id );
								$rep_prod_featured_image_url = wp_get_attachment_url( $rep_prod_featured_image_id );

								$rep_product_title      = ( isset( $global_rule_fields['maxNameLength'] ) ) ? substr( get_the_title( $rep_prod_id ), 0, $global_rule_fields['maxNameLength'] ) : get_the_title( $rep_prod_id );
								$rep_product_meta_value = wtai_get_meta_values( $rep_prod_id, array( 'product_description' ) );
								$rep_product_desc       = $rep_product_meta_value['product_description'];

								$rep_product_data = array(
									'id'          => (string) $rep_prod_id,
									'name'        => $rep_product_title,
									'description' => $rep_product_desc,
								);

								if ( $rep_prod_featured_image_id ) {
									$rep_image_api_data = wtai_get_image_for_api_generation( $rep_prod_id, $rep_prod_featured_image_id, $fields['browsertime'], false );

									if ( $rep_image_api_data && isset( $rep_image_api_data['url'] ) && ! in_array( intval( $rep_prod_featured_image_id ), $error_images, true ) ) {
										$rep_product_image_data   = wp_get_attachment_image_src( $rep_prod_featured_image_id, $template_image_size );
										$rep_product_image_url    = $rep_product_image_data[0];
										$rep_product_image_width  = $rep_product_image_data[1];
										$rep_product_image_height = $rep_product_image_data[2];

										$rep_product_data['image']       = (string) $rep_prod_featured_image_id;
										$rep_product_data['imageUrl']    = $rep_product_image_url;
										$rep_product_data['imageSize']   = $template_image_size;
										$rep_product_data['imageWidth']  = $rep_product_image_width;
										$rep_product_data['imageHeight'] = $rep_product_image_height;
									} else {
										// Remove the imageID from the representative product data array.
										$rep_product_image_data   = wp_get_attachment_image_src( $rep_prod_featured_image_id, $template_image_size );
										$rep_product_image_url    = $rep_product_image_data[0];
										$rep_product_image_width  = $rep_product_image_data[1];
										$rep_product_image_height = $rep_product_image_data[2];

										$rep_product_data['image']       = '';
										$rep_product_data['imageUrl']    = $rep_product_image_url;
										$rep_product_data['imageSize']   = $template_image_size;
										$rep_product_data['imageWidth']  = $rep_product_image_width;
										$rep_product_data['imageHeight'] = $rep_product_image_height;
									}
								}

								$representative_product_data[] = $rep_product_data;
							}
						}
					}
				}

				if ( $representative_product_data ) {
					$text_results['products'] = $representative_product_data;
				}

				if ( ! $is_doing_bulk_generate ) {
					$template_fields_with_image = wtai_get_template_fields_with_image();

					$send_template_images = true;
					if ( count( $curl_field_texts ) === 0 ) {
						$send_template_images = false;
					}

					// Check if any of the fields in the curl_field_texts array are in the template_fields_with_image array.
					$has_template_field_with_image = array_intersect( $fields['fields'], $template_fields_with_image );

					if ( ! $has_template_field_with_image ) {
						$send_template_images = false;
					}

					if ( $send_template_images ) {
						// Send images to the api used for templates.
						$template_image_urls = wtai_get_template_image_urls( $category_id, 'category', true, false );

						if ( $template_image_urls ) {
							if ( isset( $template_image_urls['featured_image'] ) ) {
								$featured_image_url = $template_image_urls['featured_image']['url'];

								if ( isset( $template_image_urls['featured_image']['imageId'] ) ) {
									$featured_image_id = $template_image_urls['featured_image']['imageId'];

									$image_api_data = wtai_get_image_for_api_generation( $category_id, $featured_image_id, $fields['browsertime'], false );

									$include_template_image_id = false;
									if ( in_array( intval( $featured_image_id ), $included_template_image_ids, true ) && ! in_array( intval( $featured_image_id ), $error_images, true ) ) {
										$include_template_image_id = true;
									}

									if ( $image_api_data && isset( $image_api_data['url'] ) && $include_template_image_id ) {
										$text_results['featuredImage'] = $template_image_urls['featured_image'];
									} else {
										$template_image_urls['featured_image']['imageId'] = '';
										$text_results['featuredImage']                    = $template_image_urls['featured_image'];
									}
								}
							}
						}
					}
				}

				$curl_params['Texts'][] = $text_results;
			}

			// If only one text, set queue to true.
			if ( isset( $curl_params['Texts'] ) && is_array( $curl_params['Texts'] ) && 1 === count( $curl_params['Texts'] ) ) {
				$curl_params['queue'] = true;
			}

			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/v2',
			);
			$token    = isset( $fields['token'] ) && $fields['token'] ? $fields['token'] : $this->get_web_token();
			$headers  = array(
				'Cache-Control'   => 'no-cache',
				'Host'            => $this->api_base_url,
				'Authorization'   => 'Bearer ' . $token,
				'Content-Type'    => 'application/json',
				'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', wtai_get_site_language() ) ),
			);

			// Allow filtering of the curl params before the API call.
			$curl_params = apply_filters( 'wtai_api_category_generate_curl_params', $curl_params, $settings, $headers );

			// Allow actions to be performed before the API call.
			do_action( 'wtai_before_category_generate_api_call', $curl_params, $settings, $headers );

			$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

			// Allow actions to be performed after the API call.
			do_action( 'wtai_after_category_generate_api_call', $api_results, $curl_params, $settings, $headers );

			$raw_api_results = $api_results;

			if ( $api_results['status'] ) {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['requestId'] ) && ! is_null( $api_results['requestId'] ) ) {
					$results['requestId'] = $api_results['requestId'];
				} else {
					$api_results = isset( $api_results['value'] ) ? $api_results['value'] : $api_results;
					if ( isset( $api_results['texts'] ) && ! empty( $api_results['texts'] ) ) {
						foreach ( $api_results['texts'] as $textvalue ) {
							$field = apply_filters( 'wtai_field_conversion', $textvalue['field'], 'category' );
							if ( ! is_array( $textvalue['outputs'] ) ) {
								continue;
							}
							$results[ $textvalue['recordId'] ][ $field ] = array(
								'textId' => $textvalue['id'],
								'output' => ( 1 === count( $textvalue['outputs'] ) ) ? $textvalue['outputs'][0] : $textvalue['outputs'],
							);
						}
					}
				}

				if ( wtai_is_development_environment() ) {
					$results['detailed_result'] = array(
						'api_result'  => $raw_api_results,
						'headers'     => $headers,
						'curl_params' => $curl_params,
						'http_header' => $http_header,
					);
				}
			} elseif ( ! $api_results['result'] ) {
				$results = 'Error Header Code : ' . $api_results['http_header'];
			} elseif ( 200 !== intval( $api_results['http_header'] ) ) {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['Error'] ) ) {
					$results = $api_results['Error'];
				}
				if ( isset( $api_results['error'] ) ) {
					$results = $api_results['error'];
				}
			} else {
				$api_results = json_decode( $api_results['result'], true );
				if ( isset( $api_results['Error'] ) ) {
					$results = $api_results['Error'];
				}
				if ( isset( $api_results['error'] ) ) {
					$results = $api_results['error'];
				}
			}
		}

		if ( $do_switch_back ) {
			$current_language_code = wtai_get_language_code_from_locale( $current_language );
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $current_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;
				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $current_language_code );
			}
		}

		return $results;
	}

	/**
	 * Get category generated text from the API.
	 *
	 * @param array  $results    Results from the API.
	 * @param string $category_ids   Category IDs.
	 * @param array  $fields Fields to get from the API.
	 */
	public function get_generate_category_text( $results, $category_ids = null, $fields = array() ) {
		$locale_lang = apply_filters( 'wtai_language_code', wtai_get_site_language() );

		if ( is_array( $category_ids ) ) {
			$first_category_id = reset( $category_ids );
		} else {
			$first_category_id = $category_ids;
		}

		$language = apply_filters( 'wtai_language_code_by_category', $locale_lang, $first_category_id );
		$language = str_replace( '_', '-', $language );

		$curl_params        = array();
		$params['Type']     = 'Category';
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['recordId'] = $category_ids;

		if ( isset( $fields['historyCount'] ) && is_numeric( $fields['historyCount'] ) ) {
			$params['historyCount'] = $fields['historyCount'];
		}

		if ( isset( $fields['includeUpdateHistory'] ) && $fields['includeUpdateHistory'] ) {
			$params['includeUpdateHistory'] = 'true';
		}

		if ( isset( $fields['fields'] ) && ! empty( $fields['fields'] ) ) {
			$params['field'] = array_map(
				function ( $meta_key ) {
					return apply_filters( 'wtai_field_conversion', trim( $meta_key ), 'category' );
				},
				$fields['fields']
			);
			$params['field'] = implode( ',', $params['field'] );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate?' . http_build_query( $params ),
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			$reviews = array();

			if ( isset( $api_results['records'] ) && ! empty( $api_results['records'] ) ) {

				foreach ( $api_results['records'] as $stores ) {
					foreach ( $stores['stores'] as $store ) {

						$field                                    = apply_filters( 'wtai_field_conversion', $store['field'], 'category' );
						$store_text                               = ( isset( $fields['single_value'] ) ) ? array( $store['texts'][0] ) : $store['texts'];
						$results[ $stores['recordId'] ][ $field ] = $store_text;

						$reviews = array();
						if ( isset( $fields['single_value'] ) && isset( $store['reviews'][0] ) ) {
							$reviews = array( $store['reviews'][0] );

						} elseif ( $store['reviews'] ) {
							$reviews = $store['reviews'];
						}

						$results[ $stores['recordId'] ][ $field ]['reviews'] = $reviews;
					}
				}
			}
		}

		return $results;
	}

	/**
	 * Save or transfer generated text to the API.
	 *
	 * @param array $results    Results from the API.
	 * @param array $fields     Fields from the category.
	 */
	public function add_generate_category_text( $results = array(), $fields = array() ) {
		if ( ! empty( $results ) ) {
			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/text',
			);
			$headers  = array(
				'Cache-Control' => 'no-cache',
				'Host'          => $this->api_base_url,
				'Authorization' => 'Bearer ' . $this->get_web_token(),
				'Content-Type'  => 'application/json',
			);

			$publish      = isset( $fields['publish'] ) ? $fields['publish'] : false;
			$reviewed     = isset( $fields['reviewed'] ) ? $fields['reviewed'] : false;
			$is_automatic = isset( $fields['is_automatic'] ) ? $fields['is_automatic'] : false;

			if ( isset( $fields['reviewed'] ) ) {
				unset( $fields['reviewed'] );
			}

			$language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
			$language = str_replace( '_', '-', $language );

			foreach ( $results as $category_id => $result ) {
				$language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $category_id );
				$language = str_replace( '_', '-', $language );

				$curl_params                = array();
				$curl_params['Type']        = 'Category';
				$curl_params['storeId']     = wtai_get_store_id();
				$curl_params['language']    = $language;
				$curl_params['recordId']    = (string) $category_id;
				$curl_params['browsertime'] = $fields['browsertime'];
				$curl_fields                = array();
				foreach ( $result as $field => $result_value ) {
					$values = is_array( $result_value['output'] ) ? reset( $result_value['output'] ) : $result_value['output'];

					$field_publish = $publish;
					if ( isset( $result_value['publish'] ) ) {
						$field_publish = $result_value['publish'];
					}

					$pre_curl_values = array(
						'textId'   => $result_value['textId'],
						'field'    => apply_filters( 'wtai_field_conversion', $field, 'category' ),
						'value'    => $values,
						'publish'  => $field_publish,
						'platform' => WTAI_GENERATE_TEXT_PLATFORM,
						'reviewed' => $reviewed,
					);

					if ( $publish ) {
						unset( $pre_curl_values['reviewed'] );
					}

					if ( $is_automatic ) {
						$pre_curl_values['isAutomatic'] = $is_automatic;
					}

					$curl_fields[] = $pre_curl_values;
				}

				$curl_params['fields'] = $curl_fields;

				$meta_post_date = ( $publish ) ? 'transfer' : 'generate';

				if ( isset( $fields['reviewed'] ) && $fields['reviewed'] ) {
					$meta_post_date = 'reviewed';
				}

				if ( 'generate' !== $meta_post_date ) {
					$time = strtotime( current_time( 'mysql' ) );
					update_term_meta( $category_id, 'wtai_' . $meta_post_date . '_date', $time );
				}

				$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );
			}
		}

		return $results;
	}

	/**
	 * Record product reviewed status.
	 *
	 * @param array $api_results API results.
	 * @param int   $category_id Category ID.
	 * @param bool  $reviewed Reviewed status.
	 * @param int   $browsertime Browser time.
	 *
	 * @return array $api_results Filtered api results.
	 */
	public function record_category_reviewed_api( $api_results = array(), $category_id = 0, $reviewed = true, $browsertime = 0 ) {
		// Pass to api.
		$fields = apply_filters( 'wtai_category_fields', array() );
		$fields = array_keys( $fields );

		$api_results = array();
		$api_fields  = array(
			'browsertime' => $browsertime,
			'publish'     => false,
			'reviewed'    => $reviewed,
		);

		$api_result_values = apply_filters(
			'wtai_generate_category_text',
			array(),
			$category_id,
			array(
				'fields'               => $fields,
				'includeUpdateHistory' => true,
			)
		);

		foreach ( $fields as $field_key ) {
			$text_id = $api_result_values[ $category_id ][ $field_key ][0]['id'];

			if ( $text_id ) {
				$field_published = false;
				$field_reviewed  = 0;
				if ( $reviewed ) {
					if ( isset( $api_result_values[ $category_id ][ $field_key ][0]['history'][0] ) ) {
						$field_published = $api_result_values[ $category_id ][ $field_key ][0]['history'][0]['publish'];

						if ( '1' === $field_published ) {
							$field_published = true;
						} else {
							$field_published = false;
						}

						$field_reviewed = $api_results[ $category_id ][ $field ][0]['history'][0]['reviewed'];
					}

					if ( true === $field_published ) {
						$api_fields['publish'] = true;
					}
				}

				$proceed_with_update = true;
				if ( $reviewed && true === $field_published ) {
					$proceed_with_update = false;
				}

				if ( $proceed_with_update ) {
					$api_results[ $category_id ][ $field_key ] = array(
						'textId'  => esc_attr( $api_result_values[ $category_id ][ $field_key ][0]['id'] ),
						'output'  => $api_result_values[ $category_id ][ $field_key ][0]['value'],
						'publish' => $field_published,
					);
				}
			}
		}

		if ( $api_results ) {
			$api_results = apply_filters( 'wtai_stored_generate_category_text', $api_results, $api_fields );
		}

		return $api_results;
	}

	/**
	 * Get generate category status from the API.
	 *
	 * @param array  $results    Results from the API.
	 * @param array  $fields     Fields from the product.
	 * @param string $continuation_token Continuation token from the API.
	 * @param bool   $check_next_page Check next page.
	 */
	public function get_generate_category_status( $results, $fields = array(), $continuation_token = '', $check_next_page = true ) {
		if ( isset( $fields['language'] ) && '' !== $fields['language'] ) {
			$language = $fields['language'];
		} else {
			$language = apply_filters( 'wtai_language_code', wtai_get_language_code() );
			$language = str_replace( '_', '-', $language );

			if ( false === strpos( $language, '-' ) ) {
				$countries = wtai_get_country_per_language( $language );
				if ( $countries ) {
					foreach ( $countries as $country ) {
						$language = $language . '-' . $country['country'];
						break;
					}
				}
			}
		}

		$params             = $fields;
		$params['type']     = 'Category';
		$params['storeId']  = wtai_get_store_id();
		$params['language'] = $language;

		if ( isset( $params['status'] ) ) {
			if ( ! is_array( $params['status'] ) ) {
				$params['status'] = rawurlencode( apply_filters( 'wtai_field_conversion', $params['status'], 'category' ) );
			} else {
				$wtai_statuses = array();
				foreach ( $params['status'] as $status_value ) {
					$wtai_statuses[] = rawurlencode( apply_filters( 'wtai_field_conversion', $status_value, 'category' ) );
				}

				if ( $wtai_statuses ) {
					$params['status'] = $wtai_statuses;
				}
			}
		}

		$add_params = '';
		if ( isset( $params['wtai_fields'] ) ) {
			if ( is_array( $params['wtai_fields'] ) ) {
				$wtai_fields = array();
				foreach ( $params['wtai_fields'] as $value ) {
					$wtai_fields[] = 'fields=' . rawurlencode( apply_filters( 'wtai_field_conversion', $value, 'category' ) );
				}
				$add_params .= implode( '&', $wtai_fields );
			}

			unset( $params['wtai_fields'] );
		}

		if ( isset( $params['startDate'] ) ) {
			$params['startDate'] = gmdate( 'Y-m-d\TH:i:s.s\Z', strtotime( $params['startDate'] ) );
		}

		if ( isset( $params['endDate'] ) ) {
			$params['endDate'] = gmdate( 'Y-m-d\TH:i:s.s\Z', strtotime( $params['endDate'] ) );
		}

		if ( $add_params ) {
			$add_params = '&' . $add_params;
		}

		$url = 'https://' . $this->api_base_url . '/text/Generate/Status?' . http_build_query( $params ) . $add_params;

		$settings = array(
			'remote_url' => $url,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		$continuation_token = '';
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			if ( isset( $api_results['records'] ) && ( is_array( $api_results['records'] ) && count( $api_results['records'] ) > 0 ) ) {
				$results = array();
				foreach ( $api_results['records'] as $records ) {
					if ( ! in_array( $records['recordId'], $results, true ) ) {
						$results[] = $records['recordId'];
					}
				}

				$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
				if ( $continuation_token && $check_next_page ) {
					$orig_params = $params;
					while ( $continuation_token ) {
						$orig_params['continuationToken'] = $continuation_token;

						$url = 'https://' . $this->api_base_url . '/text/Generate/Status?' . http_build_query( $orig_params ) . $add_params;

						$settings = array(
							'remote_url' => $url,
						);

						$headers = array(
							'Cache-Control' => 'no-cache',
							'Authorization' => 'Bearer ' . $this->get_web_token(),
							'Content-Type'  => 'application/json',
						);

						$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );
						if ( 200 === intval( $api_results['http_header'] ) ) {
							$api_results = json_decode( $api_results['result'], true );

							if ( isset( $api_results['records'] ) && ( is_array( $api_results['records'] ) && count( $api_results['records'] ) > 0 ) ) {
								foreach ( $api_results['records'] as $records ) {
									if ( ! in_array( $records['recordId'], $results, true ) ) {
										$results[] = $records['recordId'];
									}
								}

								$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
							} else {
								$continuation_token = '';
								break;
							}
						} else {
							$continuation_token = '';
							break;
						}
					}
				}
			}
		}

		return $results;
	}

	/**
	 * Check from the API if we should display the Free Premium badge or not.
	 *
	 * @param bool $display_freemium_badge Whether to display the Free Premium badge or not.
	 */
	public function check_freemium_badge_display( $display_freemium_badge = false ) {
		$display_freemium_badge = false;
		$free_premium_credits   = 0;

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/account/all?GetAccount=true',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );

			if ( isset( $results['account'] ) && isset( $results['account']['company'] ) && isset( $results['account']['company']['eligibleForFreePremiumCredits'] ) && ( 'true' === $results['account']['company']['eligibleForFreePremiumCredits'] || 1 === intval( $results['account']['company']['eligibleForFreePremiumCredits'] ) ) ) {
				$display_freemium_badge = true;
			}

			if ( isset( $results['account'] ) && isset( $results['account']['company'] ) && isset( $results['account']['company']['eligibleForFreePremiumCredits'] ) && ( 'true' === $results['account']['company']['freePremiumCredits'] || intval( $results['account']['company']['freePremiumCredits'] ) > 0 ) ) {
				$free_premium_credits = $results['account']['company']['freePremiumCredits'];
			}
		}

		$freemium_data = array(
			'display_freemium_badge' => $display_freemium_badge,
			'free_premium_credits'   => $free_premium_credits,
		);

		return $freemium_data;
	}

	/**
	 * Record product reviewed status.
	 *
	 * @param array $results Results.
	 *
	 * @return array $results Filtered results.
	 */
	public function record_freemium_seen_api( $results = array() ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Credit/setFreePremiumCreditsToFalse',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array();

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Save manual keywords
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $keywords Keywords.
	 */
	public function save_manual_keywords( $results = array(), $record_id = 0, $record_type = 'product', $keywords = array() ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'        => wtai_get_store_id(),
			'type'           => ucfirst( $record_type ),
			'recordId'       => $record_id,
			'languageCode'   => $language,
			'manualKeywords' => $keywords,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Get manual keywords.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 */
	public function get_manual_keywords( $results = array(), $record_id = 0, $record_type = 'product' ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => $record_id,
			'languageCode' => $language,
		);

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords?' . http_build_query( $params ),
		);

		$results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		return $results;
	}

	/**
	 * Get optimized keywords.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 */
	public function get_optimized_keywords( $results = array(), $record_id = 0, $record_type = 'product' ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => $record_id,
			'languageCode' => $language,
		);

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization?' . http_build_query( $params ),
		);

		$results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		return $results;
	}

	/**
	 * Do keyword optimization.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $keywords Keywords.
	 * @param array  $other_params Other params.
	 */
	public function do_keyword_optimization( $results = array(), $record_id = 0, $record_type = 'product', $keywords = array(), $other_params = array() ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$record_id = intval( $record_id );

		$record_url  = '';
		$record_name = '';
		$language    = '';
		$image_id    = 0;
		if ( 'category' === $record_type ) {
			$record_url  = get_term_link( $record_id );
			$record_term = get_term( $record_id, 'product_cat' );
			$record_name = $record_term->name;

			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );

			$image_id = get_term_meta( $record_id, 'thumbnail_id', true );
		} else {
			$record_url  = get_permalink( $record_id );
			$record_name = get_the_title( $record_id );

			$image_id = get_post_thumbnail_id( $record_id );

			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		if ( defined( 'WTAI_TEST_PRODUCT_URL' ) && WTAI_TEST_PRODUCT_URL ) {
			$record_url = WTAI_TEST_PRODUCT_URL;
		}

		$language_array = explode( '-', $language );
		$language_code  = $language_array[0];

		$country_codes = wtai_get_site_localized_countries( $language_code );
		$country_code  = $country_codes[0];

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$keywords = is_array( $keywords ) ? array_filter( $keywords ) : array();

		$keywords = wtai_sanitize_seed_keywords( $keywords );

		$curl_params = array(
			'storeId'       => wtai_get_store_id(),
			'type'          => ucfirst( $record_type ),
			'recordId'      => strval( $record_id ),
			'languageCode'  => $language,
			'ipAddress'     => $this->get_client_ip(),
			'url'           => $record_url,
			'name'          => $record_name,
			'countryCode'   => $country_code,
			'restartFailed' => 'true',
		);

		if ( 'development' === WTAI_KEYWORD_OPTIMIZATION_ENV ) {
			$curl_params['development'] = true;

			$simulate_failed = false;
			if ( defined( 'WTAI_KEYWORD_OPTIMIZATION_DEBUG' ) && WTAI_KEYWORD_OPTIMIZATION_DEBUG ) {
				$simulate_failed = true;
			}

			// Force debug error.
			$curl_params['developmentSettings'] = array(
				'waitTimePerStep'    => 1000,
				'maxSteps'           => 9,
				'failAfterFirstStep' => $simulate_failed,
			);
		}

		if ( isset( $other_params['intents'] ) ) {
			$curl_params['intents'] = $other_params['intents'];
		} else {
			$curl_params['intents'] = WTAI_DEFAULT_SEARCH_INTENT;
		}

		if ( isset( $other_params['clusters'] ) ) {
			$curl_params['clusters'] = $other_params['clusters'];
		}

		// Triggers from global settings.
		$triggers = wtai_get_global_trigger_actions( $record_type );
		if ( $triggers ) {
			$curl_params['triggers'] = $triggers;
		}

		if ( intval( $image_id ) > 0 ) {
			// Process and upload image before sending to keyword optimization.
			$image_api_data = wtai_get_image_for_api_generation( $record_id, $image_id, 0, false, $record_type );

			if ( $image_api_data && isset( $image_api_data['url'] ) ) {
				$curl_params['imageId'] = strval( $image_id );
			}
		}

		if ( 'category' === $record_type ) {
			$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
			$max_name_length    = isset( $global_rule_fields['maxNameLength'] ) ? $global_rule_fields['maxNameLength'] : 0;

			$random_products         = wtai_get_random_category_product_names( $record_id, 100, $max_name_length );
			$curl_params['products'] = $random_products;
		} elseif ( 'product' === $record_type ) {
			$categories = wtai_get_categories_for_product( $record_id );
			if ( ! empty( $categories ) ) {
				$curl_params['categories'] = $categories;
			}

			// Product type.
			$product_data = wtai_get_product_data( $record_id );

			$product_type    = $product_data && isset( $product_data['type'] ) ? $product_data['type'] : '';
			$is_virtual      = $product_data && isset( $product_data['is_virtual'] ) ? $product_data['is_virtual'] : false;
			$is_downloadable = $product_data && isset( $product_data['is_downloadable'] ) ? $product_data['is_downloadable'] : false;

			$product_type_api_mapping = ( $product_type ) ? wtai_get_product_type_api_mapping( $product_type, $is_simple_bundle ) : '';

			if ( '' !== $product_type_api_mapping ) {
				$curl_params['productType'] = $product_type_api_mapping;
			}

			if ( $is_downloadable ) {
				$curl_params['isDownloadable'] = true;
				$curl_params['isVirtual']      = true;
			} elseif ( $is_virtual ) {
				$curl_params['isVirtual']      = true;
				$curl_params['isDownloadable'] = false;
			} else {
				$curl_params['isDownloadable'] = false;
				$curl_params['isVirtual']      = false;
			}
		}

		if ( defined( 'WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS' ) && WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS > 0 ) {
			$curl_params['developmentQueueWaitTimeInSeconds'] = WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS;
		}

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'PUT' );

		return $results;
	}

	/**
	 * Delete keyword optimization.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 */
	public function delete_keyword_optimization( $results = array(), $record_id = 0, $record_type = 'product' ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => $record_id,
			'languageCode' => $language,
		);

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization?' . http_build_query( $params ),
		);

		$results = $this->get_data_via_api( '', $settings, $headers, 'DELETE' );

		return $results;
	}

	/**
	 * Save keyword in pool.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param string $keyword Keyword.
	 */
	public function save_pipeline_keyword( $results = array(), $record_id = 0, $record_type = 'product', $keyword = '' ) {
		if ( ! $record_id || ! $record_type || ! $keyword ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Keywords',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
			'keyword'      => $keyword,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'PUT' );

		return $results;
	}

	/**
	 * Create new keyword pipeline.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $keywords Keywords.
	 */
	public function create_new_keyword_pipeline( $results = array(), $record_id = 0, $record_type = 'product', $keywords = array() ) {
		if ( ! $record_id || ! $record_type || ! $keywords ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$triggers = wtai_get_global_trigger_actions( $record_type );

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
			'keywords'     => $keywords,
			'triggers'     => $triggers,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'PUT' );

		return $results;
	}

	/**
	 * Save existing keyword pipeline.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $keywords Keywords.
	 * @param string $pipeline_id Pipeline ID.
	 */
	public function save_existing_keyword_pipeline( $results = array(), $record_id = 0, $record_type = 'product', $keywords = array(), $pipeline_id = '' ) {
		if ( ! $record_id || ! $record_type || ! $keywords || ! $pipeline_id ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/' . $pipeline_id,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$triggers = wtai_get_global_trigger_actions( $record_type );

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
			'keywords'     => $keywords,
			'triggers'     => $triggers,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Delete keyword optimization.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param string $pipeline_id Pipeline id.
	 */
	public function delete_keyword_pipeline( $results = array(), $record_id = 0, $record_type = 'product', $pipeline_id = '' ) {
		if ( ! $record_id || ! $record_type || ! $pipeline_id ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => $record_id,
			'languageCode' => $language,
		);

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/' . $pipeline_id . '?' . http_build_query( $params ),
		);

		$results = $this->get_data_via_api( '', $settings, $headers, 'DELETE' );

		return $results;
	}

	/**
	 * Restore deleted keyword pipeline.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $keywords Keywords.
	 */
	public function restore_keyword_pipeline( $results = array(), $record_id = 0, $record_type = 'product', $keywords = array() ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/Restore',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$triggers = wtai_get_global_trigger_actions( $record_type );

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
			'triggers'     => $triggers,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Lock a cluster-based pipeline.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param string $pipeline_id Pipeline ID.
	 */
	public function lock_keyword_pipeline( $results = array(), $record_id = 0, $record_type = 'product', $pipeline_id = '' ) {
		if ( ! $record_id || ! $record_type || ! $pipeline_id ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/' . $pipeline_id . '/Lock',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Unlock a cluster-based pipeline.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param string $pipeline_id Pipeline ID.
	 */
	public function unlock_keyword_pipeline( $results = array(), $record_id = 0, $record_type = 'product', $pipeline_id = '' ) {
		if ( ! $record_id || ! $record_type || ! $pipeline_id ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/' . $pipeline_id . '/Unlock',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Get keyword snapshot.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param string $snapshot_id Snapshot ID.
	 * @param string $ko_unique_id KO unique ID.
	 */
	public function get_keyword_snapshot( $results = array(), $record_id = 0, $record_type = 'product', $snapshot_id = '', $ko_unique_id = '' ) {
		if ( ! $record_id || ! $record_type || ! $snapshot_id || ! $ko_unique_id ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
		);

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Snapshots/' . $snapshot_id . '?' . http_build_query( $params ),
		);

		$results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		return $results;
	}

	/**
	 * Create new keyword snapshot.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 */
	public function create_new_keyword_snapshot( $results = array(), $record_id = 0, $record_type = 'product' ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Snapshots',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'PUT' );

		return $results;
	}

	/**
	 * Save and update keyword pipeline triggers.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $triggers Triggers.
	 */
	public function save_optimization_pipeline_triggers( $results = array(), $record_id = 0, $record_type = 'product', $triggers = array() ) {
		if ( ! $record_type || ! $triggers ) {
			return;
		}

		$language = '';
		if ( 0 !== intval( $record_id ) ) {
			if ( 'category' === $record_type ) {
				$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
				$language = str_replace( '_', '-', $language );
			} else {
				$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
				$language = str_replace( '_', '-', $language );
			}
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/Triggers',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'  => wtai_get_store_id(),
			'type'     => ucfirst( $record_type ),
			'triggers' => $triggers,
		);

		if ( '' !== $language ) {
			$curl_params['languageCode'] = $language;
		}

		if ( $record_id ) {
			$curl_params['recordId'] = strval( $record_id );
		}

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Save and update CBP pipeline triggers.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param string $pipeline_id Pipeline ID.
	 * @param array  $triggers Triggers.
	 */
	public function save_optimization_pipeline_cbp_triggers( $results = array(), $record_id = 0, $record_type = 'product', $pipeline_id = '', $triggers = array() ) {
		if ( ! $record_id || ! $record_type || ! $triggers ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/' . $pipeline_id . '/Triggers',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'recordId'     => strval( $record_id ),
			'type'         => ucfirst( $record_type ),
			'languageCode' => $language,
			'triggers'     => $triggers,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Get record keyword optimization states.
	 *
	 * @param array  $results Results.
	 * @param string $record_type Record type.
	 * @param array  $keyword_states Keyword states.
	 * @param string $continuation_token Continuation token.
	 */
	public function get_record_keyword_optimization_states( $results = array(), $record_type = 'product', $keyword_states = array(), $continuation_token = '' ) {
		if ( ! $record_type || ! $keyword_states ) {
			return;
		}

		$keyword_api_states = array();
		foreach ( $keyword_states as $keyword_state ) {
			$keyword_api_states[] = apply_filters( 'wtai_get_keyword_state_mapping', $keyword_state, 1 );
		}

		$language = wtai_get_language_code();

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'languageCode' => $language,
			'PageSize'     => 100,
			'States'       => $keyword_api_states,
		);

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/KeywordState?' . http_build_query( $params ),
		);

		$results = array();

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		$continuation_token = '';
		if ( 200 === intval( $api_results['http_header'] ) ) {

			$api_results = json_decode( $api_results['result'], true );

			if ( isset( $api_results['keywords'] ) && ( is_array( $api_results['keywords'] ) && count( $api_results['keywords'] ) > 0 ) ) {
				$results = array();
				foreach ( $api_results['keywords'] as $records ) {
					if ( ! in_array( $records['recordId'], $results, true ) ) {
						$results[] = $records['recordId'];
					}
				}

				$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
				if ( $continuation_token ) {
					$orig_params = $params;
					while ( $continuation_token ) {
						$orig_params['continuationToken'] = $continuation_token;

						$url = 'https://' . $this->api_base_url . '/text/Keywords/Optimization/Pipelines/KeywordState?' . http_build_query( $orig_params );

						$settings = array(
							'remote_url' => $url,
						);

						$headers = array(
							'Cache-Control' => 'no-cache',
							'Authorization' => 'Bearer ' . $this->get_web_token(),
							'Content-Type'  => 'application/json',
						);

						$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );
						if ( 200 === intval( $api_results['http_header'] ) ) {
							$api_results = json_decode( $api_results['result'], true );

							if ( isset( $api_results['keywords'] ) && ( is_array( $api_results['keywords'] ) && count( $api_results['keywords'] ) > 0 ) ) {
								foreach ( $api_results['keywords'] as $records ) {
									if ( ! in_array( $records['recordId'], $results, true ) ) {
										$results[] = $records['recordId'];
									}
								}

								$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
							} else {
								$continuation_token = '';
								break;
							}
						} else {
							$continuation_token = '';
							break;
						}
					}
				}
			}
		}

		$results = array_unique( $results );

		return $results;
	}

	/**
	 * Get record keyword optimization list.
	 *
	 * @param array  $results Results.
	 * @param string $record_type Record type.
	 * @param array  $keyword_states Keyword states.
	 * @param string $continuation_token Continuation token.
	 * @param array  $record_ids Record IDs.
	 * @param bool   $return_full_data Return full data.
	 */
	public function get_record_keyword_optimization_list( $results = array(), $record_type = 'product', $keyword_states = array(), $continuation_token = '', $record_ids = array(), $return_full_data = false ) {
		if ( ! $record_type ) {
			return;
		}

		$keyword_api_states = array();
		foreach ( $keyword_states as $keyword_state ) {
			$keyword_api_states[] = apply_filters( 'wtai_get_keyword_list_mapping', $keyword_state, 1 );
		}

		$language = wtai_get_language_code();
		if ( $record_ids && is_array( $record_ids ) ) {
			if ( 'category' === $record_type ) {
				$first_record_id = reset( $record_ids );
				$language        = apply_filters( 'wtai_language_code_by_category', '', $first_record_id );
				$language        = str_replace( '_', '-', $language );
			} else {
				$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $record_ids );
				$language = str_replace( '_', '-', $language );
			}
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'languageCode' => $language,
			'PageSize'     => 100,
		);

		if ( $keyword_api_states ) {
			$params['Status'] = $keyword_api_states;
		}

		if ( $record_ids ) {
			// Make record id inside the array as string.
			$params['RecordIds'] = array_map( 'strval', $record_ids );
			$return_full_data    = true;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/List?' . http_build_query( $params ),
		);

		$results = array();

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		$continuation_token = '';
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			if ( isset( $api_results['result'] ) && ( is_array( $api_results['result'] ) && count( $api_results['result'] ) > 0 ) ) {
				$results = array();
				foreach ( $api_results['result'] as $records ) {
					if ( $return_full_data ) {
						$results[] = $records;
					} elseif ( ! in_array( intval( $records['recordId'] ), $results, true ) ) {
							$results[] = intval( $records['recordId'] );
					}
				}

				$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
				if ( $continuation_token ) {
					$orig_params = $params;
					while ( $continuation_token ) {
						$orig_params['continuationToken'] = $continuation_token;

						$url = 'https://' . $this->api_base_url . '/text/Keywords/Optimization/List?' . http_build_query( $orig_params );

						$settings = array(
							'remote_url' => $url,
						);

						$headers = array(
							'Cache-Control' => 'no-cache',
							'Authorization' => 'Bearer ' . $this->get_web_token(),
							'Content-Type'  => 'application/json',
						);

						$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );
						if ( 200 === intval( $api_results['http_header'] ) ) {
							$api_results = json_decode( $api_results['result'], true );

							if ( isset( $api_results['result'] ) && ( is_array( $api_results['result'] ) && count( $api_results['result'] ) > 0 ) ) {
								foreach ( $api_results['result'] as $records ) {
									if ( $return_full_data ) {
										$results[] = $records;
									} elseif ( ! in_array( intval( $records['recordId'] ), $results, true ) ) {
											$results[] = intval( $records['recordId'] );
									}
								}

								$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
							} else {
								$continuation_token = '';
								break;
							}
						} else {
							$continuation_token = '';
							break;
						}
					}
				}
			}
		}

		if ( ! $return_full_data ) {
			$results = array_unique( $results );
		}

		return $results;
	}

	/**
	 * Get web token.
	 */
	public function get_admin_web_token() {
		$current_user_id = 0;
		if ( defined( 'WTAI_DOING_WP_CRON' ) && WTAI_DOING_WP_CRON ) {
			if ( defined( 'WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID' ) && WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID ) {
				$current_user_id = WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID;

				$admin_user  = get_user_by( 'ID', $current_user_id );
				$admin_email = $admin_user->user_email;
			} else {
				$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

				if ( $auto_transfer_user ) {
					$admin_user  = get_user_by( 'ID', $auto_transfer_user );
					$admin_email = $admin_user->user_email;
				} else {
					// Get WordPress admin email.
					$admin_email = get_option( 'admin_email' );

					$admin_user = get_user_by( 'email', $admin_email );
				}

				$current_user_id = $admin_user->ID;
			}
		} elseif ( defined( 'WTAI_DOING_REST_API' ) && WTAI_DOING_REST_API ) {
			if ( defined( 'WTAI_DOING_REST_API_USER_ID' ) && WTAI_DOING_REST_API_USER_ID ) {
				$current_user_id = WTAI_DOING_REST_API_USER_ID;

				$admin_user  = get_user_by( 'ID', $current_user_id );
				$admin_email = $admin_user->user_email;
			} else {
				$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

				if ( $auto_transfer_user ) {
					$admin_user  = get_user_by( 'ID', $auto_transfer_user );
					$admin_email = $admin_user->user_email;
				} else {
					// Get WordPress admin email.
					$admin_email = get_option( 'admin_email' );

					$admin_user = get_user_by( 'email', $admin_email );
				}

				$current_user_id = $admin_user->ID;
			}
		}

		if ( ! $current_user_id ) {
			return '';
		}

		$token_meta_key_name = $this->get_user_token_meta_name();

		// Expire in 59 minutes.
		$cache_expires_in = 59 * 60;

		// Serve from cache if available.
		$token_to_use = wp_cache_get( 'wtai_api_admin_token_' . $current_user_id, 'wtai_api_token' );

		if ( $token_to_use ) {
			// Lets double check if the token is expired.
			$api_token_expires_in = wp_cache_get( 'wtai_api_admin_token_' . $current_user_id . '_time', 'wtai_api_token' );
			$api_token_expires_in = intval( $api_token_expires_in );

			if ( 0 === $api_token_expires_in ) {
				$api_token_expires_in = get_user_meta( $current_user_id, $token_meta_key_name . '_time', true );

				// Set time to refresh token in the cache as well.
				wp_cache_set( 'wtai_api_admin_token_' . $current_user_id . '_time', $api_token_expires_in, 'wtai_api_token', $cache_expires_in );
			}

			// Lets check if the token is expired by checking if the expires in time is less than the current time, if yes then set the token to empty so we can get a fresh token.
			if ( $api_token_expires_in && $api_token_expires_in < strtotime( current_time( 'mysql' ) ) ) {
				$token_to_use = '';
			}

			if ( '' === $token_to_use ) {
				wp_cache_delete( 'wtai_api_admin_token_' . $current_user_id, 'wtai_api_token' );
				wp_cache_delete( 'wtai_api_admin_token_' . $current_user_id . '_time', 'wtai_api_token' );
			} else {
				return $token_to_use;
			}
		}

		$wtai_api_token = get_user_meta( $current_user_id, $token_meta_key_name, true );

		if ( $wtai_api_token ) {
			$time = get_user_meta( $current_user_id, $token_meta_key_name . '_time', true );

			if ( $time && $time > strtotime( current_time( 'mysql' ) ) ) {
				wp_cache_set( 'wtai_api_admin_token_' . $current_user_id, $wtai_api_token, 'wtai_api_token', $cache_expires_in );

				return $wtai_api_token;
			}
		}

		$wtai_connect_token = $this->get_connect_token();

		if ( $wtai_connect_token ) {
			$settings = array();
			if ( isset( $admin_email ) ) {
				$addtl_token_params  = '&adminUrl=' . rawurlencode( admin_url() );
				$addtl_token_params .= '&storeId=' . rawurlencode( wtai_get_store_id() );

				if ( $admin_user ) {
					// Add first name and last name in web token request.
					$first_name = get_user_meta( $admin_user->ID, 'first_name', true );
					$last_name  = get_user_meta( $admin_user->ID, 'last_name', true );

					if ( $first_name ) {
						$addtl_token_params .= '&firstName=' . rawurlencode( $first_name );
					}
					if ( $last_name ) {
						$addtl_token_params .= '&lastName=' . rawurlencode( $last_name );
					}
				}

				$settings = array(
					'remote_url' => 'https://' . $this->api_base_url . '/web/token?email=' . rawurlencode( sanitize_email( $admin_email ) ) . $addtl_token_params,
				);
			}

			$headers = array(
				'Cache-Control' => 'no-cache',
				'Authorization' => 'Bearer ' . $wtai_connect_token,
			);

			if ( $settings ) {
				$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

				if ( 200 === intval( $content['http_header'] ) ) {
					$token_meta_key_name = $this->get_user_token_meta_name();

					$content['result'] = json_decode( $content['result'], true );

					$api_token_expires_in = strtotime( current_time( 'mysql' ) ) + $content['result']['expires_in'];

					update_user_meta( $current_user_id, $token_meta_key_name, $content['result']['access_token'] );
					update_user_meta( $current_user_id, $token_meta_key_name . '_time', $api_token_expires_in );

					// Set time to refresh token in the cache as well.
					wp_cache_set( 'wtai_api_admin_token_' . $current_user_id . '_time', $api_token_expires_in, 'wtai_api_token', $cache_expires_in );

					$wtai_api_token = $content['result']['access_token'];

					wp_cache_set( 'wtai_api_admin_token_' . $current_user_id, $wtai_api_token, 'wtai_api_token', $cache_expires_in );

					return $wtai_api_token;
				}
			}
		}

		return '';
	}

	/**
	 * Process keyword analysis image sync.
	 */
	public function process_keyword_analysis_image_sync() {
		$log_file = 'writextai-ko-image-sync-logs.log';

		if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
			$this->log( 'START IMAGE UPLOAD CRON. ', $log_file );
		}

		$admin_web_token = $this->get_admin_web_token();

		if ( $admin_web_token ) {
			$include_history = 'true';

			$record_types = array( 'product', 'category' );

			foreach ( $record_types as $record_type ) {
				// Get completed keyword analysis image sync records.
				$ko_item_ids = apply_filters( 'wtai_get_record_keyword_optimization_list', array(), $record_type, array( 'completed' ), '' );

				if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
					$this->log( 'Record type: ' . $record_type, $log_file );
					$this->log( 'Keyword analysis item ids: ' . print_r( $ko_item_ids, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}

				if ( $ko_item_ids ) {
					foreach ( $ko_item_ids as $record_id ) {
						if ( 'product' === $record_type ) {
							$attachment_id = get_post_thumbnail_id( $record_id );
						} elseif ( 'category' === $record_type ) {
							$attachment_id = get_term_meta( $record_id, 'thumbnail_id', true );
						}

						if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
							$this->log( 'record ID > ' . $record_id, $log_file );
							$this->log( 'attachment id > ' . $attachment_id, $log_file );
						}

						if ( $attachment_id ) {
							$attachment_file          = get_attached_file( $attachment_id );
							$last_image_modified_date = filemtime( $attachment_file );

							$last_modified = get_post_meta( $attachment_id, 'wtai_image_last_modified', true );

							$image_api_data = apply_filters( 'wtai_get_product_image_from_api', array(), $record_id, $attachment_id, $include_history );

							$expiration_date = '';
							$reupload_image  = false;
							if ( $image_api_data && isset( $image_api_data['url'] ) ) {
								if ( isset( $image_api_data['imageDataExpires'] ) && strtotime( $image_api_data['imageDataExpires'] ) < strtotime( current_time( 'mysql' ) ) ) {
									$reupload_image = true;
								} elseif ( isset( $image_api_data['imageDataExpires'] ) ) {
									$expiration_date           = $image_api_data['imageDataExpires'];
									$expiration_date_timestamp = strtotime( $expiration_date );

									// Check if the expiration date timestamp is less than or equal to 10 months ago.
									if ( $expiration_date_timestamp <= strtotime( '-10 months' ) ) {
										$reupload_image = true;
									}
								}
							} else {
								$reupload_image = true; // Upload the image if the image data is not available.
							}

							// Check if the image needs to be reuploaded when it changes.
							if ( intval( $last_modified ) < intval( $last_image_modified_date ) ) {
								$reupload_image = true; // Upload the image if the image data is not available.
							}

							if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
								$this->log( 'Last modified > ' . $last_modified . ' Last image modified date > ' . $last_image_modified_date . ' imageExpiresDate > ' . $expiration_date . ' reupload image > ' . $reupload_image, $log_file );
							}

							if ( $reupload_image ) {
								// Upload the image to the server.
								$image_api_data = apply_filters( 'wtai_save_product_image_to_api', array(), $record_id, $attachment_id, 0, true, $record_type );

								if ( $image_api_data && isset( $image_api_data['url'] ) ) {
									// Lets update the image last modified date.
									update_post_meta( $attachment_id, 'wtai_image_last_modified', $last_image_modified_date );

									if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
										$this->log( 'Image uploaded for record ID > ' . $record_id, $log_file );
									}
								} elseif ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
										$this->log( 'Failed image upload for attachment_id > ' . $attachment_id, $log_file );
										$this->log( 'Error > ' . print_r( $image_api_data, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
								}
							} elseif ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
									$this->log( 'Skipped image upload for record ID > ' . $record_id, $log_file );
							}
						}
					}
				}
			}
		} elseif ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
				$this->log( 'Failed to get admin web token', $log_file );
		}

		if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
			$this->log( 'END IMAGE UPLOAD CRON. ', $log_file );
		}
	}

	/**
	 * Do keyword optimization.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $update_params Other params.
	 */
	public function update_keyword_optimization( $results = array(), $record_id = 0, $record_type = 'product', $update_params = array() ) {
		if ( ! $record_id || ! $record_type || ! $update_params ) {
			return;
		}

		$language = '';
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$language_array = explode( '-', $language );
		$language_code  = $language_array[0];

		$country_codes = wtai_get_site_localized_countries( $language_code );
		$country_code  = $country_codes[0];

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => strval( $record_id ),
			'languageCode' => $language,
		);

		if ( $update_params['image_id'] ) {
			$image_id = $update_params['image_id'];

			// Process and upload image before sending to keyword optimization.
			$image_api_data = wtai_get_image_for_api_generation( $record_id, $image_id, 0, false, $record_type );

			if ( $image_api_data && isset( $image_api_data['url'] ) ) {
				$curl_params['imageId'] = strval( $image_id );
			}
		}

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Get free to premium flag.
	 *
	 * @param bool $display_free_to_premium_banner Display free to premium banner.
	 */
	public function get_free_to_premium_flag( $display_free_to_premium_banner = false ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Credit',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
		);

		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET', 'function: get_free_to_premium_flag' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			if ( isset( $api_results['unlockedPremium'] ) && 1 === intval( $api_results['unlockedPremium'] ) && 1 !== intval( $api_results['freeCreditsAlreadyPremium'] ) ) {
				$display_free_to_premium_banner = true;
			}
		}

		return $display_free_to_premium_banner;
	}

	/**
	 * Set free to premium flag.
	 *
	 * @param array $api_results API results.
	 */
	public function set_free_to_premium_flag( $api_results = array() ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Credit/setWelcomePremium20ToFalse',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
		);

		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'POST', 'function: set_free_to_premium_flag' );

		return $api_results;
	}

	/**
	 * Delete ranking keywords.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param string $deleted_keywords Deleted keywords.
	 */
	public function delete_ranking_keywords( $results = array(), $record_id = 0, $record_type = 'product', $deleted_keywords = array() ) {
		if ( ! $record_id || ! $record_type || ! $deleted_keywords ) {
			return;
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$params = array(
			'storeId'      => wtai_get_store_id(),
			'type'         => ucfirst( $record_type ),
			'recordId'     => $record_id,
			'languageCode' => wtai_get_language_code(),
			'keywords'     => $deleted_keywords,
		);

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Keywords/Optimization/RankingKeywords/?' . http_build_query( $params ),
		);

		$results = $this->get_data_via_api( '', $settings, $headers, 'DELETE' );

		return $results;
	}

	/**
	 * Get list of alt text image statuses.
	 *
	 * @param array  $results    Results from the API.
	 * @param array  $fields     Fields from the product.
	 * @param string $continuation_token Continuation token from the API.
	 * @param bool   $check_next_page Check next page.
	 */
	public function get_alt_text_image_status( $results, $fields = array(), $continuation_token = '', $check_next_page = true ) {
		$params            = $fields;
		$params['storeId'] = wtai_get_store_id();

		if ( isset( $fields['language'] ) && '' !== $fields['language'] ) {
			$params['language'] = $fields['language'];
		} else {
			$params['language'] = wtai_get_language_code();
		}

		if ( isset( $params['status'] ) ) {
			if ( ! is_array( $params['status'] ) ) {
				$params['status'] = rawurlencode( apply_filters( 'wtai_field_conversion', $params['status'], 'product' ) );
			} else {
				$wtai_statuses = array();
				foreach ( $params['status'] as $status_value ) {
					$wtai_statuses[] = rawurlencode( apply_filters( 'wtai_field_conversion', $status_value, 'product' ) );
				}

				if ( $wtai_statuses ) {
					$params['status'] = $wtai_statuses;
				}
			}
		}

		if ( isset( $params['startDate'] ) ) {
			$params['startDate'] = gmdate( 'Y-m-d\TH:i:s.s\Z', strtotime( $params['startDate'] ) );
		}

		if ( isset( $params['endDate'] ) ) {
			$params['endDate'] = gmdate( 'Y-m-d\TH:i:s.s\Z', strtotime( $params['endDate'] ) );
		}

		$add_params = '';
		if ( $add_params ) {
			$add_params = '&' . $add_params;
		}

		$url = 'https://' . $this->api_base_url . '/text/Image/Status?' . http_build_query( $params ) . $add_params;

		$settings = array(
			'remote_url' => $url,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		$continuation_token = '';
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			if ( isset( $api_results['images'] ) && ( is_array( $api_results['images'] ) && count( $api_results['images'] ) > 0 ) ) {
				$results = array();
				foreach ( $api_results['images'] as $records ) {
					if ( ! in_array( $records['imageId'], $results, true ) ) {
						$results[] = $records['imageId'];
					}
				}

				$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
				if ( $continuation_token && $check_next_page ) {
					$orig_params = $params;
					while ( $continuation_token ) {
						$orig_params['continuationToken'] = $continuation_token;

						$url = 'https://' . $this->api_base_url . '/text/Image/Status?' . http_build_query( $orig_params ) . $add_params;

						$settings = array(
							'remote_url' => $url,
						);

						$headers = array(
							'Cache-Control' => 'no-cache',
							'Authorization' => 'Bearer ' . $this->get_web_token(),
							'Content-Type'  => 'application/json',
						);

						$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );
						if ( 200 === intval( $api_results['http_header'] ) ) {
							$api_results = json_decode( $api_results['result'], true );

							if ( isset( $api_results['images'] ) && ( is_array( $api_results['images'] ) && count( $api_results['images'] ) > 0 ) ) {
								foreach ( $api_results['images'] as $records ) {
									if ( ! in_array( $records['imageId'], $results, true ) ) {
										$results[] = $records['imageId'];
									}
								}

								$continuation_token = isset( $api_results['continuationToken'] ) ? $api_results['continuationToken'] : null;
							} else {
								$continuation_token = '';
								break;
							}
						} else {
							$continuation_token = '';
							break;
						}
					}
				}
			}
		}

		return $results;
	}

	/**
	 * Get ping time.
	 *
	 * @param int $ping_time Ping time.
	 * @return int Ping time.
	 */
	public function get_cron_ping_time( $ping_time = '00:00' ) {
		$wtai_connect_token = $this->get_connect_token();

		if ( $wtai_connect_token ) {
			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/web/token/time',
			);

			$headers = array(
				'Cache-Control' => 'no-cache',
				'Authorization' => 'Bearer ' . $wtai_connect_token,
			);

			$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

			if ( 200 === intval( $api_results['http_header'] ) ) {
				$api_results = json_decode( $api_results['result'], true );

				if ( isset( $api_results['scheduledVisitTime'] ) && '' !== $api_results['scheduledVisitTime'] ) {
					$ping_time_utc = $api_results['scheduledVisitTime'];

					// Get the WordPress timezone setting.
					$timezone_string = wtai_get_timezone_string();

					// Create a DateTime object in UTC.
					$date = new DateTime( $ping_time_utc, new DateTimeZone( 'UTC' ) );

					// Change the timezone to the WordPress timezone.
					$date->setTimezone( new DateTimeZone( $timezone_string ) );

					// Output the time in the new timezone.
					$ping_time = $date->format( 'H:i' );
				}
			}
		}

		return $ping_time;
	}

	/**
	 * Set ping time.
	 *
	 * @param int $ping_time Ping time.
	 * @return int Ping time.
	 */
	public function set_cron_ping_time( $ping_time = '00:00' ) {
		$wtai_connect_token = $this->get_connect_token();

		if ( $wtai_connect_token ) {
			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/web/token/time?time=' . $ping_time,
			);

			$headers = array(
				'Cache-Control' => 'no-cache',
				'Authorization' => 'Bearer ' . $wtai_connect_token,
			);

			$api_results = $this->get_data_via_api( array(), $settings, $headers, 'POST' );

			if ( 200 === intval( $api_results['http_header'] ) ) {
				$api_results = json_decode( $api_results['result'], true );
			}
		}

		return $ping_time;
	}

	/**
	 * Process new products tagging.
	 */
	public function daily_new_products_tagging_process() {
		$start = microtime( true );

		$log_file = 'writextai-new-products-tagging-logs.log';

		$do_logging = false;
		if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
			$do_logging = true;
			$this->log( 'START NEW PRODUCTS TAGGING CRON. Start Time: ' . gmdate( 'Y-m-d H:i:s' ), $log_file );
		}

		$admin_web_token = $this->get_admin_web_token();

		$meta_key_name = 'wtai_new_products_api_tagged';

		if ( $admin_web_token ) {
			$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

			$admin_user = get_user_by( 'ID', $auto_transfer_user );

			wp_set_current_user( $admin_user->ID );

			// Check if the user is premium.
			$account_credit_details = wtai_get_account_credit_details( false, 'daily_new_products_tagging_process' );
			$is_premium             = $account_credit_details['is_premium'];

			if ( ! $is_premium ) {
				if ( $do_logging ) {
					$this->log( 'END NEW PRODUCTS TAGGING CRON. > User is not premium, skipping new product tagging > ' . print_r( $account_credit_details, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}
				return;
			}

			$default_language = apply_filters( 'wpml_default_language', null );

			$record_types = array( 'product', 'category' );

			// Check if using wpml, if yes get all available languages.
			$languages = wtai_get_available_languages();

			if ( $do_logging ) {
				$this->log( 'Available Languages: ' . print_r( $languages, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}

			$new_records_tagged = false;

			foreach ( $record_types as $record_type ) {
				if ( $do_logging ) {
					$this->log( 'Start New Products Tagging for Record type: ' . $record_type, $log_file );
				}

				if ( 'category' === $record_type ) {
					$wtai_fields           = apply_filters( 'wtai_category_fields', array() );
					$wtai_fields           = array_keys( $wtai_fields );
					$wtai_fields_converted = array();
					foreach ( $wtai_fields as $key => $field ) {
						$wtai_fields_converted[ $field ] = apply_filters( 'wtai_field_conversion', $field, $record_type );
					}

					foreach ( $languages as $language_locale ) {
						$language_array = explode( '-', $language_locale );
						$language_code  = $language_array[0];

						if ( $do_logging ) {
							$this->log( 'Language: ' . $language_locale, $log_file );
						}

						$term_ids = array();

						// Get all product categories.
						// WP_Term_Query arguments.
						$args = array(
							'taxonomy'         => array( 'product_cat' ),
							'hide_empty'       => false,
							'suppress_filters' => true, // Bypass ALL filters.
							'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
								'relation' => 'OR',
								array(
									'key'     => $meta_key_name,
									'value'   => '',
									'compare' => '=',
								),
								array(
									'key'     => $meta_key_name,
									'value'   => '0',
									'compare' => '=',
								),
								array(
									'key'     => $meta_key_name,
									'compare' => 'NOT EXISTS',
								),
							),
						);

						$is_wpml     = false;
						$is_polylang = false;
						// Switch to the desired language.
						if ( function_exists( 'pll_the_languages' ) ) {
							$args['lang'] = $language_code;

							$is_polylang = true;
						} elseif ( function_exists( 'icl_get_languages' ) ) {
							// Switch to the desired language.
							global $sitepress;
							$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );

							$is_wpml = true;
						}

						if ( $is_wpml ) {
							global $wpdb;

							// Query that joins terms, taxonomy, meta, AND WPML translations.
							//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
							$query = $wpdb->prepare(
								"SELECT DISTINCT t.term_id FROM {$wpdb->terms} t 
								INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id 
								INNER JOIN " . $wpdb->prefix . "icl_translations AS icl_t ON t.term_id = icl_t.element_id 
									AND icl_t.element_type = 'tax_product_cat'
									AND icl_t.language_code = %s
								LEFT JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id AND tm.meta_key = %s
								WHERE tt.taxonomy = 'product_cat'
								AND (tm.meta_value IS NULL OR tm.meta_value = '' OR tm.meta_value = '0')",
								$language_code,
								$meta_key_name
							);

							//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
							$term_ids = $wpdb->get_col( $query );
						} else {
							$term_query = new WP_Term_Query( $args );
							$terms      = $term_query->get_terms();

							if ( $terms ) {
								foreach ( $terms as $term ) {
									$term_ids[] = $term->term_id;
								}
							}
						}

						$api_payload = array();
						if ( $term_ids ) {
							foreach ( $term_ids as $category_id ) {
								$api_payload[] = array(
									'id'  => strval( $category_id ),
									'sku' => '',
								);
							}
						}

						if ( $api_payload ) {
							$api_send_results = apply_filters( 'wtai_send_new_products_to_api', array(), $record_type, $api_payload, $language_locale );

							if ( 200 === intval( $api_send_results['http_header'] ) ) {
								// Tag the product meta with the new products api tagged meta key.
								foreach ( $api_payload as $payload ) {
									$record_id = $payload['id'];
									update_term_meta( $record_id, $meta_key_name, '1' );
								}

								$new_records_tagged = true;
							}

							if ( $do_logging ) {
								$this->log( 'Payload for ' . $record_type . ' > ' . $language_locale . ': ' . print_r( $api_payload, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
								$this->log( 'Results for ' . $record_type . ' > ' . $language_locale . ': ' . print_r( $api_send_results, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
							}
						} elseif ( $do_logging ) {
								$this->log( 'No data to send for ' . $record_type, $log_file );
						}

						if ( $is_wpml && isset( $switch_lang ) ) {
							// Switch to the desired language.
							$switch_lang->restore_lang();
						}
					} // End language loop.
				} elseif ( 'product' === $record_type ) {
					$date_check_start = get_option( 'wtai_new_product_start_date', '' );
					if ( '' === $date_check_start ) {
						// Set today as the start date.
						$date_check_start = gmdate( 'Y-m-d' );

						update_option( 'wtai_new_product_start_date', $date_check_start );

						if ( $do_logging ) {
							$this->log( 'Cut off date set to: ' . $date_check_start, $log_file );
						}
					}

					if ( $do_logging ) {
						$this->log( 'Date check start: ' . $date_check_start, $log_file );
					}

					$wtai_fields = apply_filters( 'wtai_fields', array() );
					$wtai_fields = array_keys( $wtai_fields );

					$wtai_fields_converted = array();
					foreach ( $wtai_fields as $key => $field ) {
						$wtai_fields_converted[ $field ] = apply_filters( 'wtai_field_conversion', $field, $record_type );
					}

					$switch_lang = null;

					foreach ( $languages as $language_locale ) {
						$language_array = explode( '-', $language_locale );
						$language_code  = $language_array[0];

						if ( $do_logging ) {
							$this->log( 'Start New Products Tagging for Language: ' . $language_locale, $log_file );
						}

						// Set up the query arguments.
						$args = array(
							'post_type'      => 'product',
							'post_status'    => array( 'publish', 'private', 'future' ),
							'posts_per_page' => -1, // Adjust as needed.
							'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
								'relation' => 'OR',
								array(
									'key'     => $meta_key_name,
									'compare' => 'NOT EXISTS',
								),
								array(
									'key'     => $meta_key_name,
									'value'   => '',
									'compare' => '=',
								),
								array(
									'key'     => $meta_key_name,
									'value'   => '0',
									'compare' => '=',
								),
							),
							'date_query'     => array(
								array(
									'after'     => $date_check_start,
									'inclusive' => true,
								),
							),
							'orderby'        => 'date',
							'order'          => 'ASC',
						);

						$is_wpml     = false;
						$is_polylang = false;
						// Switch to the desired language.
						if ( function_exists( 'pll_the_languages' ) ) {
							$args['lang'] = $language_code;

							$is_polylang = true;
						} elseif ( function_exists( 'icl_get_languages' ) ) {
							// Switch to the desired language.
							global $sitepress;
							$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );

							$is_wpml = true;
						}

						// Execute the query.
						$query = new WP_Query( $args );

						// Get the products.
						$products = $query->posts;

						$api_payload = array();
						if ( $products ) {
							foreach ( $products as $product ) {
								$product_id = $product->ID;
								$sku        = get_post_meta( $product_id, '_sku', true );

								$add_product_in_payload = true;
								if ( $is_wpml ) {
									// Get the language information.
									$language_info = apply_filters( 'wpml_post_language_details', null, $product_id );

									if ( $language_info ) {
										$product_language_code = $language_info['language_code'];

										if ( $product_language_code !== $language_code ) {
											$add_product_in_payload = false;
										}
									}
								}

								if ( $add_product_in_payload ) {
									$api_payload[] = array(
										'id'  => strval( $product_id ),
										'sku' => $sku,
									);
								}
							}
						}

						if ( $api_payload ) {
							$api_send_results = apply_filters( 'wtai_send_new_products_to_api', array(), $record_type, $api_payload, $language_locale );

							if ( 200 === intval( $api_send_results['http_header'] ) ) {
								// Tag the product meta with the new products api tagged meta key.
								foreach ( $api_payload as $payload ) {
									$record_id = $payload['id'];
									update_post_meta( $record_id, $meta_key_name, '1' );
								}

								$new_records_tagged = true;
							}

							if ( $do_logging ) {
								$this->log( 'Payload for ' . $record_type . ': ' . $language_locale . ' > ' . print_r( $api_payload, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
								$this->log( 'Results for ' . $record_type . ': ' . $language_locale . ' > ' . print_r( $api_send_results, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
							}
						} elseif ( $do_logging ) {
								$this->log( 'No data to send for ' . $record_type, $log_file );
						}

						// Reset the post data.
						wp_reset_postdata();

						if ( $is_wpml && isset( $switch_lang ) ) {
							// Switch to the desired language.
							$switch_lang->restore_lang();
						}
					} // End language loop.
				} // End product condition.

				if ( $do_logging ) {
					$this->log( 'End New Products Tagging for Record type: ' . $record_type, $log_file );
				}
			} // End record type loop.

			// Trigger send email if new records were tagged.
			if ( $new_records_tagged ) {
				if ( function_exists( 'icl_get_languages' ) ) {
					// Switch to the original language.
					do_action( 'wpml_switch_language', $default_language );
				}

				// Send email to API.
				$send_email_results = apply_filters( 'wtai_send_new_products_email_to_api', array() );

				if ( 200 === intval( $api_send_results['http_header'] ) ) {
					if ( $do_logging ) {
						$this->log( 'Email sent for ' . $record_type, $log_file );
					}
				} elseif ( $do_logging ) {
						$this->log( 'Failed to send email for ' . $record_type, $log_file );
				}
			}
		} elseif ( $do_logging ) {
			$this->log( 'Failed to get admin web token', $log_file );
		}

		$time_elapsed_secs = microtime( true ) - $start;

		if ( $do_logging ) {
			$this->log( 'END NEW PRODUCTS TAGGING CRON. End Time: ' . gmdate( 'Y-m-d H:i:s' ) . ' > Time taken: ' . $time_elapsed_secs . ' seconds', $log_file );
		}
	}


	/**
	 * Send new products to API.
	 *
	 * @param array  $results Results.
	 * @param string $record_type Record type.
	 * @param array  $records Records.
	 * @param string $language_code Language code.
	 */
	public function send_new_products_to_api( $results = array(), $record_type = 'product', $records = array(), $language_code = '' ) {
		if ( ! $record_type || ! $records ) {
			return;
		}

		if ( 'product' === $record_type ) {
			$wtai_fields = apply_filters( 'wtai_fields', array() );
			$wtai_fields = array_keys( $wtai_fields );

			$wtai_fields_converted = array();
			foreach ( $wtai_fields as $key => $field ) {
				$wtai_fields_converted[] = apply_filters( 'wtai_field_conversion', $field, $record_type );
			}
		} elseif ( 'category' === $record_type ) {
			$wtai_fields           = apply_filters( 'wtai_category_fields', array() );
			$wtai_fields           = array_keys( $wtai_fields );
			$wtai_fields_converted = array();
			foreach ( $wtai_fields as $key => $field ) {
				$wtai_fields_converted[] = apply_filters( 'wtai_field_conversion', $field, $record_type );
			}
		}

		if ( ! $language_code ) {
			$language_code = wtai_get_language_code();
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/new',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'  => wtai_get_store_id(),
			'type'     => ucfirst( $record_type ),
			'language' => $language_code,
			'records'  => $records,
			'fields'   => $wtai_fields_converted,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Send new products email to API.
	 *
	 * @param array $results Results.
	 */
	public function send_new_products_email_to_api( $results = array() ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Email/NewProducts',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array();
		if ( is_multisite() ) {
			$curl_params['storeId'] = wtai_get_store_id();
		}

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Send new products email to API.
	 *
	 * @param array $results Results.
	 * @param array $payload Payload.
	 */
	public function send_auto_transfer_email_to_api( $results = array(), $payload = array() ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Email/AutomaticTransfer',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Send new products email to API.
	 *
	 * @param array $results Results.
	 * @param array $payload Payload.
	 */
	public function send_bulk_transfer_email_to_api( $results = array(), $payload = array() ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Email/BulkTransfer',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Register site domains.
	 *
	 * @param array  $api_results API results.
	 * @param array  $domains Domains.
	 * @param string $wtai_connect_token WTAI connect token.
	 */
	public function register_site_domains( $api_results = array(), $domains = array(), $wtai_connect_token = '' ) {
		if ( '' === $wtai_connect_token ) {
			return array();
		}

		$current_user_id = get_current_user_id();

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/Domains/register',
		);

		if ( empty( $domains ) ) {
			$domains = wtai_get_site_domains();
		}

		if ( empty( $domains ) ) {
			// No domains to register.
			wtai_update_user_meta( $current_user_id, 'wtai_domains_registered', 3 );
			return array();
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $wtai_connect_token,
		);

		$curl_params = array(
			'domains' => $domains,
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST', 'function: register_site_domains' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			wtai_update_user_meta( $current_user_id, 'wtai_domains_registered', 1 );
		} else {
			wtai_update_user_meta( $current_user_id, 'wtai_domains_registered', 2 );
		}

		return $api_results;
	}

	/**
	 * Get current template settings.
	 *
	 * @param array $api_results API results.
	 * @param bool  $return_raw Return raw API results.
	 */
	public function get_current_template_settings( $api_results = array(), $return_raw = false ) {
		$wtai_connect_token = $this->get_web_token();

		if ( '' === $wtai_connect_token ) {
			return array();
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/TemplateSettings/current',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $wtai_connect_token,
			'Content-Type'  => 'application/json',
			'Accept'        => 'text/plain',
		);

		$curl_params = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'GET' );

		$results = array();
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results_initial = json_decode( $api_results['result'], true );

			if ( $return_raw ) {
				$results = $api_results_initial;
			} else {
				foreach ( $api_results_initial as $field_key => $field_value ) {
					if ( 'category page title' === $field_key ) {
						$field_key_platform = 'category_page_title';
					} elseif ( 'category page title' === $field_key || 'category description' === $field_key ) {
						$field_key_platform = apply_filters( 'wtai_field_conversion', $field_key, 'category' );
					} else {
						$field_key_platform = apply_filters( 'wtai_field_conversion', $field_key, 'product' );
					}

					$results[ $field_key_platform ] = $field_value;
				}
			}
		}

		return $results;
	}

	/**
	 * Set tier flag.
	 *
	 * @param array  $api_results API results.
	 * @param string $flag_type Flag type.
	 */
	public function set_tier_flag( $api_results = array(), $flag_type = '' ) {
		$action = '';
		if ( 'free-trial-no-credits' === $flag_type ) {
			$action = 'setNoCreditsFreeTrialToFalse';
		} elseif ( 'free-trial-pro-access' === $flag_type ) {
			$action = 'setUnlockedFreeTrialToFalse';
		} elseif ( 'starter-unlocked' === $flag_type ) {
			$action = 'setWelcomePremium20ToFalse';
		} elseif ( 'professional-unlocked' === $flag_type ) {
			$action = 'setUnlockedProfessionalToFalse';
		} elseif ( 'enterprise-unlocked' === $flag_type ) {
			$action = 'setUnlockedEnterpriseToFalse';
		}

		if ( '' === $action ) {
			return array();
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Credit/' . $action,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
		);

		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'POST', 'function: set_tier_flag' );

		return $api_results;
	}

	/**
	 * Archive generate text.
	 *
	 * @param array  $api_results API results.
	 * @param int    $record_id Record id.
	 * @param string $record_type Record type.
	 */
	public function generate_archive_record( $api_results = array(), $record_id = 0, $record_type = 'product' ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/archive',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'  => wtai_get_store_id(),
			'type'     => ucfirst( $record_type ),
			'recordId' => strval( $record_id ),
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST', 'function: generate_archive_record' );

		return $api_results;
	}

	/**
	 * Archive generate alt text.
	 *
	 * @param array $api_results API results.
	 * @param int   $image_id Image id.
	 */
	public function generate_archive_record_image( $api_results = array(), $image_id = 0 ) {
		if ( ! $image_id ) {
			return;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/archive',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId' => wtai_get_store_id(),
			'imageId' => strval( $image_id ),
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST', 'function: generate_archive_record_image' );

		return $api_results;
	}

	/**
	 * Record logging.
	 *
	 * @param string $error_msg Error message.
	 * @param string $log_file Log file.
	 * @param bool   $seperate_log_by_date Seperate log by date.
	 */
	public function record_logging( $error_msg = '', $log_file = 'writextai-api-logs.log', $seperate_log_by_date = true ) {
		if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
			$this->log( $error_msg, $log_file, $seperate_log_by_date );
		}
	}

	/**
	 * Get bulk generate request ID data.
	 *
	 * @param array  $results    Results from the API.
	 * @param string $request_id    Request ID.
	 */
	public function get_generate_request_data_by_id( $results = array(), $request_id = null ) {

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Request/' . $request_id,
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$results = $this->get_data_via_api( '', $settings, $headers, 'GET' );

		return $results;
	}

	/**
	 * Send custom notification.
	 *
	 * @param array $results Results.
	 * @param array $payload Payload.
	 */
	public function send_custom_notification( $results = array(), $payload = array() ) {
		if ( ! $payload ) {
			return $results;
		}

		// Force the payload type to always be 8.
		$payload['type'] = 8;

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Notification/custom',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'POST', 'function: send_custom_notification' );

		return $api_results;
	}

	/**
	 * Set default tone, style and audience on setup.
	 *
	 * @param array $results Results.
	 */
	public function set_default_tone_style_audience( $results = array() ) {
		define( 'WTAI_SET_API_DEFAULTS', true );

		// Lets clear the token cache so we are sure to get a new token.
		wp_cache_flush_group( 'wtai_api_token' );
		wp_cache_flush_group( 'wtai_api_etag' );
		wp_cache_flush_group( 'wtai_account_credit_details' );

		$token_meta_key_name = $this->get_user_token_meta_name();

		$current_user_id = get_current_user_id();

		update_user_meta( $current_user_id, $token_meta_key_name, '' );
		update_user_meta( $current_user_id, $token_meta_key_name . '_time', '' );

		$token = $this->get_web_token();

		if ( ! $token ) {
			// Attempt to get a new token up to 3 times.
			for ( $i = 0; $i < 3; $i++ ) {
				$token = $this->get_web_token();
				if ( $token ) {
					break;
				}
			}
		}

		if ( ! $token ) {
			return $results;
		}

		// Reset the etags.

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Etags',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $token,
		);
		$content  = $this->get_data_via_api( array(), $settings, $headers, 'GET', 'function: set_default_tone_style_audience' );

		if ( 200 === intval( $content['http_header'] ) ) {
			// Lets reset the etags.
			$etags = $content['result'];

			foreach ( $etags as $etag_key => $etag_value ) {
				$active_languages = apply_filters( 'wtai_language_active', array() );
				foreach ( $active_languages as $active_language ) {
					$language_suffix = str_replace( '_', '-', str_replace( '_formal', '', $active_language ) );
					$etag_key_opt    = $etag_key . '_' . $language_suffix;
					$option_key      = 'wtai_filters_' . $etag_key_opt . '_etag';

					update_option( $option_key, '' );
				}
			}
		}

		// Get the default tone, style and audience.

		$data_type_array = array(
			'tones',
			'styles',
			'audiences',
		);

		$force_check_type = true;

		$results = array();

		foreach ( $data_type_array as $type ) {
			$lists = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( $type ), $force_check_type );

			$defaults = isset( $lists[ ucfirst( $type ) . '_defaults' ] ) ? $lists[ ucfirst( $type ) . '_defaults' ] : array();

			$product_values = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( $type ) );

			if ( $defaults ) {
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( 'tones' === $type ) {
					update_option( 'wtai_installation_tones', explode( ',', sanitize_text_field( wp_unslash( $defaults ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( 'audiences' === $type ) {
					update_option( 'wtai_installation_audiences', explode( ',', sanitize_text_field( wp_unslash( $defaults ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( 'styles' === $type ) {
					update_option( 'wtai_installation_styles', sanitize_text_field( wp_unslash( $defaults ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}
			}

			$results[ $type ] = $defaults;
		}

		// Set other default settings.
		$fields = array(
			'wtai_installation_product_attr'             => array(),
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
			'wtai_auto_transfer_user'                    => 0,
			'wtai_enable_product_research'               => 'yes',
		);

		// Add product attributes per language.
		$languages = wtai_get_available_languages();

		foreach ( $languages as $language_locale ) {
			$language_code = wtai_get_language_code_from_locale( $language_locale );
			$fields[ 'wtai_installation_product_attr_' . $language_code ] = array( 'wtai-featured-product-image' );
		}

		// Add trigger action levels in the setting options.
		$trigger_action_levels = wtai_get_trigger_action_levels();
		foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
			$fields[ 'wtai_trigger_action_' . $ta_level_key ]                  = 'ranking_position';
			$fields[ 'wtai_trigger_action_ranking_position_' . $ta_level_key ] = 10;
			$fields[ 'wtai_trigger_action_days_' . $ta_level_key ]             = 30;
		}

		foreach ( $fields as $field_key => $field_value ) {
			$default_field_value = apply_filters( 'wtai_global_settings', $field_key );

			update_option( $field_key, $default_field_value );
		}

		return $results;
	}

	/**
	 * Get training models.
	 *
	 * @param array $results Results.
	 * @param array $params Params.
	 */
	public function get_training_models( $results = array(), $params = array() ) {
		$wtai_connect_token = $this->get_web_token();

		if ( '' === $wtai_connect_token ) {
			return array();
		}

		$get_request_params = '';
		if ( $params ) {
			$get_request_params = '?' . http_build_query( $params );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/BrandVoiceSettings/current' . $get_request_params,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $wtai_connect_token,
			'Content-Type'  => 'application/json',
			'Accept'        => 'text/plain',
		);

		$curl_params = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'GET' );

		$results = array();
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );
		}

		return $results;
	}

	/**
	 * Get eTag.
	 *
	 * @param array  $results Results.
	 * @param bool   $force_refresh Force refresh.
	 * @param string $if_none_match If none match.
	 * @param string $called_in Called in.
	 */
	public function get_etag( $results = array(), $force_refresh = false, $if_none_match = '', $called_in = '' ) {
		$token = $this->get_web_token();

		if ( ! $token ) {
			return $results;
		}

		// Check if the results are already cached.
		$cached_results = wp_cache_get( 'wtai_etag', 'wtai_api_etag' );
		if ( $cached_results && ! $force_refresh ) {
			return $cached_results;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Etags',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $token,
		);

		if ( $if_none_match ) {
			$headers['If-None-Match'] = $if_none_match;
		}

		$results = $this->get_data_via_api( array(), $settings, $headers, 'GET', 'function: ' . $called_in );

		$results = $this->sanitize_api_results_for_cache( $results );

		// Cache the results for 15 minutes since etag value checking is done every 30 minutes.
		wp_cache_set( 'wtai_etag', $results, 'wtai_api_etag', MINUTE_IN_SECONDS * 15 );

		return $results;
	}

	/**
	 * Sanitize API results before caching to remove sensitive data.
	 *
	 * @param array $results Results.
	 */
	private function sanitize_api_results_for_cache( $results ) {
		if ( ! is_array( $results ) ) {
			return $results;
		}

		$sanitized = $results;

		// Remove sensitive headers.
		if ( isset( $sanitized['headers'] ) && is_array( $sanitized['headers'] ) ) {
			// Remove authorization-related headers.
			unset( $sanitized['headers']['authorization'] );
			unset( $sanitized['headers']['Authorization'] );
			unset( $sanitized['headers']['www-authenticate'] );
			unset( $sanitized['headers']['WWW-Authenticate'] );

			// Remove other potentially sensitive headers.
			unset( $sanitized['headers']['cookie'] );
			unset( $sanitized['headers']['Cookie'] );
			unset( $sanitized['headers']['set-cookie'] );
			unset( $sanitized['headers']['Set-Cookie'] );
		}

		return $sanitized;
	}

	/**
	 * Send bulk transfer request to API.
	 *
	 * @param array $results Results.
	 * @param array $payload Payload.
	 */
	public function send_bulk_transfer_request_to_api( $results = array(), $payload = array() ) {
		if ( ! $payload ) {
			return $results;
		}

		$payload['ipAddress'] = $this->get_client_ip();

		if ( defined( 'WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS' ) && WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS > 0 ) {
			$payload['developmentQueueWaitTimeInSeconds'] = WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/transfer',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'POST', 'function: send_bulk_transfer_request_to_api' );

		return $api_results;
	}

	/**
	 * Send rest API auth data to the API.
	 *
	 * @param array $results Results.
	 * @param array $payload Payload.
	 */
	public function send_rest_api_auth_data_to_api( $results = array(), $payload = array() ) {
		if ( ! $payload ) {
			return $results;
		}

		if ( is_multisite() ) {
			$payload['storeId'] = wtai_get_store_id();
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/PlatformSettings',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'POST', 'function: send_rest_api_auth_data_to_api' );

		return $api_results;
	}

	/**
	 * Get platform settings.
	 *
	 * @param array $results Results.
	 */
	public function get_platform_settings( $results = array() ) {
		$addtl_query_string = '';
		$query_params       = array();
		if ( is_multisite() ) {
			$query_params['storeId'] = wtai_get_store_id();

			$addtl_query_string = '?' . http_build_query( $query_params );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/PlatformSettings' . $addtl_query_string,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$payload = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'GET', 'function: get_platform_settings' );

		return $api_results;
	}

	/**
	 * Check API REST ping.
	 *
	 * @param array $results Results.
	 */
	public function check_api_rest_ping( $results = array() ) {
		$addtl_query_string = '';
		$query_params       = array();
		if ( is_multisite() ) {
			$query_params['storeId'] = wtai_get_store_id();

			$addtl_query_string = '?' . http_build_query( $query_params );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/PlatformSettings/ping' . $addtl_query_string,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		if ( is_multisite() ) {
			$payload = array(
				'storeId' => wtai_get_store_id(),
			);
		} else {
			$payload = array();
		}

		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'POST', 'function: check_api_rest_ping' );

		// Check if the API result fails.
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$ping_api_result_data = json_decode( $api_results['result'], true );

			if ( false === boolval( $ping_api_result_data['success'] ) ) {
				// Try to check if the API already has our platform settings.
				$current_platform_settings = $this->get_platform_settings();

				if ( 404 === intval( $current_platform_settings['http_header'] ) ) {
					$rest_nonce = wp_create_nonce( 'wtai-create-rest-token-nonce' );

					// Create WTAI rest token.
					apply_filters(
						'wtai_create_rest_token',
						array(
							'nonce'        => $rest_nonce,
							'force_create' => true,
						)
					);

					// Recheck the API REST ping.
					$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'POST', 'function: check_api_rest_ping > RECHECK API REST PING' );
				}
			}
		}

		return $api_results;
	}

	/**
	 * Get template data.
	 *
	 * @param array  $results Results.
	 * @param string $template_id Template ID.
	 */
	public function get_template_data( $results = array(), $template_id = '' ) {
		if ( '' === $template_id ) {
			return $results;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Templates/' . $template_id,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$payload = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'GET', 'function: get_template_data' );

		$template_api_result_data = array();
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$template_api_result_data = json_decode( $api_results['result'], true );
		}

		return $template_api_result_data;
	}
}

new WTAI_API_Services();
