<?php
/**
 * Product dashboard hooks and filter class for WTA
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product dashboard class.
 */
class WTAI_Product_Dashboard extends WTAI_Init {
	/**
	 * Main data fields.
	 *
	 * @var array
	 */
	private $main_data_fields = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->define_vars();
		$this->init_hooks();
	}

	/**
	 * Define vars.
	 */
	public function define_vars() {
	}

	/**
	 * Initialize hooks.
	 */
	public function init_hooks() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_script' ) );

		add_action( 'wtai_bulk_generate_loader', array( $this, 'get_bulk_generate_loader' ), 10 );
		add_action( 'wtai_bulk_transfer_loader', array( $this, 'get_bulk_transfer_loader' ), 10 );
		add_action( 'wtai_bulk_edit_cancel_and_exit', array( $this, 'get_product_edit_cancel_and_exit' ), 10 );
		add_action( 'wtai_bulk_edit_generate_cancel', array( $this, 'get_product_generate_cancel_all' ), 10 );

		add_action( 'wtai_product_generate_cancel_popup', array( $this, 'get_product_generate_cancel' ) ); // All html.

		add_action( 'wtai_edit_product_form', array( $this, 'get_edit_product_form' ), 10, 1 );
		add_action( 'wp_ajax_wtai_get_generated_tooltip_text', array( $this, 'get_generated_tooltip_text_callback' ) );

		add_action( 'wp_ajax_wtai_product_data', array( $this, 'get_product_data_callback' ) );
		add_action( 'wp_ajax_wtai_single_product_data_text', array( $this, 'get_product_field_data_callback' ) );

		add_action( 'wp_ajax_wtai_generate_bulk_success', array( $this, 'get_generate_bulk_success_callback' ) );
		add_action( 'wp_ajax_wtai_generate_bulk_cancel', array( $this, 'get_generate_bulk_cancel_callback' ) );
		add_action( 'wp_ajax_wtai_single_product_history', array( $this, 'get_product_history_callback' ) );
		add_action( 'wp_ajax_wtai_global_product_history', array( $this, 'get_global_history_callback' ) );

		add_action( 'wp_ajax_wtai_otherproductdetails_text', array( $this, 'process_otherproductdetails_callback' ) );
		add_action( 'wp_ajax_wtai_product_review_check', array( $this, 'process_product_review_callback' ) );

		add_action( 'admin_menu', array( $this, 'get_menu_page' ) );

		add_action( 'wp_ajax_wtai_record_generate_preselected_types', array( $this, 'record_generate_preselected_types_callback' ) );
		add_action( 'wp_ajax_wtai_user_highlight_check', array( $this, 'process_user_highlight_callback' ) );

		// wtai_comparision saving.
		add_action( 'wp_ajax_wtai_comparison_user_check', array( $this, 'process_user_comparison_callback' ) );
		add_action( 'wp_ajax_wtai_poll_background_jobs', array( $this, 'poll_background_jobs_callback' ) );

		// Bulk generate popup modal.
		add_action( 'wp_ajax_wtai_user_bulk_generate_popup_check', array( $this, 'process_user_bulk_generate_popup_callback' ) );

		add_action( 'wp_ajax_wtai_transfer_bulk_success', array( $this, 'get_transfer_bulk_success_callback' ) );
		add_action( 'wp_ajax_wtai_transfer_bulk_cancel', array( $this, 'get_transfer_bulk_cancel_callback' ) );

		add_action( 'wp_ajax_wtai_bulk_dismiss_all', array( $this, 'bulk_dismiss_all' ) );
		add_action( 'wp_ajax_wtai_save_bulk_generate_text_field_user_preference', array( $this, 'save_bulk_generate_text_field_user_preference' ) );
		add_action( 'wp_ajax_wtai_save_bulk_transfer_text_field_user_preference', array( $this, 'save_bulk_transfer_text_field_user_preference' ) );

		add_action( 'wp_ajax_wtai_save_tones_styles_option_user_preference', array( $this, 'save_tones_styles_option_user_preference' ) );

		add_action( 'wp_ajax_wtai_save_product_keyword_location_code', array( $this, 'save_product_keyword_location_code' ) );

		add_action( 'admin_init', array( $this, 'resave_last_activity_temp' ) );

		add_action( 'admin_footer', array( $this, 'render_wtai_admin_footer' ), 10 );

		add_action( 'wp_ajax_wtai_search_reference_product', array( $this, 'search_reference_product' ) );

		add_filter( 'wtai_get_disallowed_combinations', array( $this, 'get_disallowed_combinations' ), 10, 2 );
		add_filter( 'wtai_get_formal_informal_pronouns', array( $this, 'get_formal_informal_pronouns' ), 10, 2 );

		add_action( 'wp_ajax_wtai_user_highlight_pronouns_check', array( $this, 'process_user_highlight_pronouns_callback' ) );

		add_action( 'wp_ajax_wtai_record_single_product_attribute_preference', array( $this, 'record_single_product_attribute_preference_callback' ) );

		add_action( 'wp_ajax_wtai_user_hide_guidelines', array( $this, 'process_wtai_user_hide_guidelines_callback' ) );

		add_action( 'wtai_country_selection_popup', array( $this, 'get_wtai_country_selection_popup' ), 10, 1 );

		add_action( 'wp_ajax_wtai_save_localized_countries', array( $this, 'save_localized_countries' ) );
		add_action( 'wp_ajax_wtai_reset_user_preferences', array( $this, 'wtai_reset_user_preferences' ) );

		add_action( 'wtai_restore_global_setting_completed', array( $this, 'get_restore_global_setting_completed_popup' ), 10 );

		add_action( 'wtai_premium_modal', array( $this, 'get_premium_modal' ), 10 );
		add_action( 'wp_ajax_wtai_tag_extension_review_as_done', array( $this, 'tag_extension_review_as_done' ), 10 );
		add_action( 'wp_ajax_wtai_preprocess_images', array( $this, 'preprocess_images' ), 10 );
		add_action( 'wtai_preprocess_image_loader', array( $this, 'preprocess_image_loader' ), 10 );
		add_action( 'wtai_image_confirmation_proceed_loader', array( $this, 'image_confirmation_proceed_loader' ), 10 );
		add_action( 'wtai_image_confirmation_proceed_bulk_loader', array( $this, 'image_confirmation_proceed_bulk_loader' ), 10 );
		add_action( 'wp_ajax_wtai_get_alt_text', array( $this, 'wtai_get_alt_text' ), 10 );

		add_action( 'wp_head', array( $this, 'add_product_custom_body_class' ) );
		add_action( 'wtai_admin_mobile_footer', array( $this, 'render_wtai_admin_mobile_footer' ), 10, 1 );
		add_action( 'wtai_render_intent_tooltip', array( $this, 'render_intent_tooltip' ), 10, 1 );
		add_action( 'wtai_freemium_badge', array( $this, 'render_wtai_freemium_badge' ), 10 );
		add_action( 'wtai_freemium_popup', array( $this, 'render_wtai_freemium_popup' ), 10, 1 );
		add_action( 'wp_ajax_wtai_freemium_popup_closed', array( $this, 'freemium_popup_close' ), 10 );
		add_action( 'wp_ajax_wtai_get_global_settings', array( $this, 'get_global_settings_ajax' ), 10 );

		add_action( 'current_screen', array( $this, 'display_product_list_screen_options' ) );

		add_filter( 'set-screen-option', array( $this, 'save_product_screen_options' ), 1000, 3 );

		add_action( 'wp_ajax_wtai_save_bulk_user_preference', array( $this, 'save_bulk_user_preference' ) );
		add_action( 'wp_ajax_wtai_restore_bulk_user_global_settings', array( $this, 'restore_bulk_user_global_settings' ) );

		add_action( 'wtai_single_edit_progress_bar', array( $this, 'single_edit_progress_bar' ) );

		add_action( 'admin_init', array( $this, 'maybe_save_site_uid' ) );

		add_action( 'wp_ajax_wtai_generate_bulk_progress', array( $this, 'get_generate_bulk_progress' ) );
		add_action( 'wp_ajax_wtai_generate_text', array( $this, 'get_generate_text' ) );
		add_action( 'wp_ajax_wtai_transfer_grid_text', array( $this, 'add_store_grid_text' ) );

		add_action( 'wp_ajax_wtai_transfer_grid_text_v2', array( $this, 'add_store_grid_text_v2' ) );

		add_action( 'wp_ajax_wtai_store_bulk_text', array( $this, 'add_store_bulk_text' ) );
		add_action( 'wp_ajax_wtai_generate_suggested_audience', array( $this, 'get_suggested_audience' ) );

		add_action( 'wp_ajax_wtai_set_custom_audience_callback', array( $this, 'set_custom_audience_callback' ) );

		add_action( 'wp_ajax_wtai_generate_queue_progress', array( $this, 'get_generate_queue_progress' ) );

		add_action( 'wp_ajax_wtai_reload_loader_data', array( $this, 'reload_loader_data' ) );
		add_action( 'wp_ajax_wtai_retry_bulk_generate', array( $this, 'retry_bulk_generate' ) );

		add_action( 'wp_ajax_wtai_generate_alt_text', array( $this, 'get_generate_alt_text' ) );

		add_action( 'wp_ajax_wtai_transfer_image_alt_text', array( $this, 'transfer_image_alt_text' ) );

		add_action( 'wp_ajax_wtai_feedback_submit', array( $this, 'feedback_submit' ) );

		add_action( 'wp_ajax_wtai_get_grid_api_text_values', array( $this, 'get_grid_api_text_values' ) );
		add_action( 'wp_ajax_wtai_show_freemium_popup', array( $this, 'show_freemium_popup_ajax' ) );
		add_action( 'wp_ajax_wtai_show_v2_popup_banner', array( $this, 'show_v2_popup_banner_ajax' ) );
		add_action( 'wp_ajax_wtai_close_v2_popup_banner', array( $this, 'close_v2_popup_banner_ajax' ) );
		add_action( 'wp_ajax_wtai_show_popup_banners', array( $this, 'show_popup_banners_ajax' ) );

		add_action( 'wtai_v2_popup_placeholder', array( $this, 'v2_popup_placeholder' ) );
		add_action( 'wtai_check_api_status_nonce', array( $this, 'check_api_status_nonce' ) );

		add_action( 'wp_ajax_wtai_save_additional_prompt', array( $this, 'save_additional_prompt' ) );

		add_action( 'admin_init', array( $this, 'sync_product_attribute_user_preference' ) );

		// Attach bulk generate in heartbeat for performance.
		add_filter( 'aioseo_get_post', array( $this, 'handling_for_aioseo_get_post' ), 10, 1 );

		add_action( 'wp_ajax_wtai_reload_bulk_modal', array( $this, 'reload_bulk_modal' ) );

		// Ajax processing of keyword cannibalization.
		add_action( 'wp_ajax_wtai_check_keyword_cannibalization_urls', array( $this, 'check_keyword_cannibalization_urls' ) );

		// Ajax processing of submit review notice.
		add_action( 'wp_ajax_wtai_close_submit_review_notice', array( $this, 'close_submit_review_notice' ) );

		// Ajax processing of product research enabled.
		add_action( 'wp_ajax_wtai_update_product_research_enabled', array( $this, 'update_product_research_enabled' ) );

		add_action( 'woocommerce_product_duplicate', array( $this, 'exclude_meta_keys_from_product_duplication' ), 10, 2 );

		// Check single ko only status.
		add_action( 'wp_ajax_wtai_check_single_ko_only_status', array( $this, 'check_single_ko_only_status' ) );
		add_action( 'wp_ajax_wtai_check_single_generate_status', array( $this, 'check_single_generate_status' ) );

		add_action( 'wtai_no_template_warning', array( $this, 'no_template_warning' ), 10, 1 );
		// Check token expired status.
		add_action( 'wp_ajax_wtai_check_api_status', array( $this, 'check_api_status_ajax' ) );

		// Ajax processing of first visit notice.
		add_action( 'wp_ajax_wtai_close_first_visit_notice', array( $this, 'close_first_visit_notice' ) );

		add_action( 'wp_ajax_wtai_get_async_modals', array( $this, 'get_async_modals_ajax' ) );

		add_action( 'wp_ajax_wtai_get_grid_transferred_values', array( $this, 'get_grid_transferred_values_ajax' ) );

		add_action( 'wp_ajax_wtai_get_new_token', array( $this, 'get_new_token_ajax' ) );

		add_action( 'wp_ajax_wtai_set_do_not_show_image_invalid_popup', array( $this, 'set_do_not_show_image_invalid_popup' ) );
	}

	/**
	 * Enqueue admin scripts.
	 */
	public function enqueue_admin_script() {
		$cache_buster_version = WTAI_VERSION . '-' . wp_rand();

		$version_outdated         = '';
		$version_outdated_message = '';
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) {
			$version_outdated         = get_option( 'wtai_latest_version_outdated' );
			$version_outdated_message = get_option( 'wtai_latest_version_message' );

			// Re-check the version outdated status.
			if ( 1 === intval( $version_outdated ) ) {
				do_action( 'wtai_validate_etag_token', '', true );

				$version_outdated         = get_option( 'wtai_latest_version_outdated' );
				$version_outdated_message = get_option( 'wtai_latest_version_message' );
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && 'write-text-ai' === $_GET['page'] ) {
			wp_enqueue_style( 'wtai-admin', WTAI_DIR_URL . 'assets/css/admin.css', array(), $cache_buster_version );

			$is_doing_install = false;
			if ( 5 !== intval( get_option( 'wtai_installation_step', 1 ) ) || ! wtai_has_api_base_url() || wtai_token_is_flagged_as_expired() ) {
				$disallowed_combinations = apply_filters( 'wtai_get_disallowed_combinations', array(), false );

				wp_register_style( 'wtai-toolstipster', WTAI_DIR_URL . 'assets/css/tooltipster.bundle.min.css', array(), 'v4.2.8' );
				wp_enqueue_style( 'wtai-admin-installation', WTAI_DIR_URL . 'assets/css/admin-installation.css', array( 'wtai-toolstipster' ), $cache_buster_version );

				wp_register_script( 'wtai-toolstipster', WTAI_DIR_URL . 'assets/js/tooltipster.bundle.min.js', array( 'jquery' ), 'v4.2.8' ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_enqueue_script( 'wtai-toolstipster' );
				wp_enqueue_script( 'wtai-admin-installation', WTAI_DIR_URL . 'assets/js/admin-installation.js', array( 'jquery', 'wtai-toolstipster' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_localize_script(
					'wtai-admin-installation',
					'WTAI_OBJ',
					array(
						'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
						'adminPageSettings'      => admin_url( 'admin.php?page=write-text-ai' ),
						'disallowedCombinations' => $disallowed_combinations,
						'isPremium'              => WTAI_PREMIUM ? '1' : '0',
						'disabledSEOFieldLabel'  => __( 'Field not supported by SEO plugin', 'writetext-ai' ),
					)
				);

				$is_doing_install = true;
			} else {
				$web_token = apply_filters( 'wtai_web_token', '' );

				$disallowed_combinations = array();

				$cancelling_text_label                 = wtai_get_cancelling_text();
				$preparing_for_cancellation_text_label = wtai_get_preparing_for_cancellation_text();

				$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

				$max_keyword_count        = isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD;
				$max_manual_keyword_count = isset( $global_rule_fields['maxSuggestedKeywords'] ) ? $global_rule_fields['maxSuggestedKeywords'] : WTAI_MAX_MANUAL_KEYWORD;
				$max_feedback_length      = isset( $global_rule_fields['maxFeedbackCharacters'] ) ? $global_rule_fields['maxFeedbackCharacters'] : WTAI_MAX_FEEDBACK_LENGTH;

				wp_deregister_script( 'autosave' );
				wp_enqueue_editor();
				wp_enqueue_script( 'jquery-ui-datepicker' );

				wp_register_script( 'wtai-toolstipster', WTAI_DIR_URL . 'assets/js/tooltipster.bundle.min.js', array( 'jquery' ), 'v4.2.8' ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_enqueue_script( 'wtai-toolstipster' );

				wp_register_style( 'wtai-jquery-ui', WTAI_DIR_URL . 'assets/lib/jquery-ui.css', array(), 'v1.12.1' );
				wp_enqueue_style( 'wtai-jquery-ui' );

				$enable_streaming_debug = '0';
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['WTAEnableStreamingDebug'] ) && '1' === $_GET['WTAEnableStreamingDebug'] ) {
					$enable_streaming_debug = '1';
				}

				$stream_debug_field = '';
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['streamDebugField'] ) && '' !== $_GET['streamDebugField'] ) {
					$stream_debug_field = sanitize_text_field( wp_unslash( $_GET['streamDebugField'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				$current_user_id = get_current_user_id();
				$user            = get_user_by( 'id', $current_user_id );

				$api_base_url = wtai_get_api_base_url();

				wp_enqueue_script( 'wtai-admin-signalr', WTAI_DIR_URL . 'assets/js/signalr.min.js', array(), '3.1.31' ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_enqueue_script( 'wtai-admin-streaming', WTAI_DIR_URL . 'assets/js/admin-streaming.js', array( 'jquery', 'wtai-admin-signalr' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_localize_script(
					'wtai-admin-streaming',
					'WTAI_STREAMING_OBJ',
					array(
						'ajax_url'                         => admin_url( 'admin-ajax.php' ),
						'accessToken'                      => $web_token,
						'ajaxNonce'                        => wp_create_nonce( 'wtai-streaming-nonce' ),
						'connectionBaseURL'                => 'https://' . $api_base_url . '/',
						'storeID'                          => str_replace( array( 'http://', 'https://' ), '', get_site_url() ),
						'connectedText'                    => 'Connected', // Internal label not used, no need to translate.
						'disconnectedText'                 => 'Disconnected', // Internal label not used, no need to translate.
						'enableStreamingDebug'             => $enable_streaming_debug,
						'streamDebugField'                 => $stream_debug_field,
						'userEmail'                        => $user->user_email,
						'userID'                           => $current_user_id,
						/* translators: %s: Failed text */
						'failedText'                       => __( ' and <span class="wtai-bulk-ko-failed-count wtai-bulk-ko-failed-count-stat4">%s failed</span>', 'writetext-ai' ),
						/* translators: %1$d: Processed text, %2$d: Total text */
						'processedText'                    => __( '<span class="wtai-bulk-ko-processed-count">%1$d</span> / <span class="wtai-bulk-ko-total-count">%2$d</span> processed, ', 'writetext-ai' ),
						/* translators: %s: Completed text */
						'completedText'                    => __( '<span class="wtai-bulk-ko-completed-count">%s</span> successful', 'writetext-ai' ),
						'generatingTextLabel'              => __( 'Generating text...', 'writetext-ai' ),
						'generatingFullAutoTextLabel'      => __( 'Running full automation...', 'writetext-ai' ),
						'keywordAnalysisInProgressLabel'   => __( 'Keyword analysis currently in progress...', 'writetext-ai' ),
						'keywordAnalysisPendingLabel'      => wtai_get_queued_bulk_action_text( 'keyword_analysis' ),
						'generatingTextPendingLabel'       => wtai_get_queued_bulk_action_text( 'generate' ),
						'generatingTextPendingSingleLabel' => __( 'Queued for text generation', 'writetext-ai' ),
						'generatingFullAutoTextPendingLabel' => wtai_get_queued_bulk_action_text( 'full_automation' ),
						'okText'                           => __( 'OK', 'writetext-ai' ),
						'completedGenerateText'            => __( 'WriteText.ai is done generating text for your selected products.', 'writetext-ai' ),
						'completedFullAutomationText'      => __( 'WriteText.ai has completed full automation for your selected products.', 'writetext-ai' ),
						'completedKeywordAnalysisText'     => __( 'Keyword analysis completed.', 'writetext-ai' ),
						'failedTextLabel'                  => __( 'Error encountered.', 'writetext-ai' ),
						'cancelledTextLabel'               => __( 'Cancelled', 'writetext-ai' ),
						/* translators: %s: failed count */
						'allErrorLabel'                    => '<span class="wtai-bulk-ko-failed-count">' . __( '%s failed', 'writetext-ai' ) . '</span>',
						/* translators: %s: successful count */
						'allCompletedLabel'                => __( '%s successful', 'writetext-ai' ),
						'estimatedText'                    => __( 'Estimated time remaining', 'writetext-ai' ),
						'estimatedTextMinutes'             => __( 'minute/s', 'writetext-ai' ),
						'estimatedTextSeconds'             => __( 'second/s', 'writetext-ai' ),
						'bulkCancellingText'               => $cancelling_text_label,
						'bulkPreparingForCancellationText' => $preparing_for_cancellation_text_label,
						'bulkGeneratempOngoingText'        => __( 'Bulk actions ongoing', 'writetext-ai' ),
						'bulkGeneratempDoneText'           => __( 'Bulk actions completed', 'writetext-ai' ),
						'bulktransferOngoingText'          => __( 'Transferring text...', 'writetext-ai' ),
						'bulktransferPendingText'          => wtai_get_queued_bulk_action_text( 'transfer' ),
						'bulktransferDoneText'             => __( 'Done transferring text for your selected products.', 'writetext-ai' ),
						'failedText1'                      => __( 'failed', 'writetext-ai' ),
						'successfulText1'                  => __( 'successful', 'writetext-ai' ),
						'andText1'                         => __( 'and', 'writetext-ai' ),
						'processedText1'                   => __( 'processed', 'writetext-ai' ),
						'gridKOOngoingLabel'               => __( 'Keyword analysis currently in progress', 'writetext-ai' ),
						'gridKOOngoingPendingLabel'        => __( 'Queued for keyword analysis', 'writetext-ai' ),
						'gridKOFailedLabel'                => __( 'Keyword analysis processing failed', 'writetext-ai' ),
					),
				);

				wp_enqueue_style( 'wtai-selectize', WTAI_DIR_URL . 'assets/lib/selectize.default.css', array(), $cache_buster_version );
				wp_enqueue_script( 'wtai-selectize', WTAI_DIR_URL . 'assets/lib/selectize.min.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter

				$current_user_id = get_current_user_id();

				$loader_html_temp_markup = $this->get_loader_html_temp_markup();

				$user_can_transfer = '1';
				if ( false === wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
					$user_can_transfer = '0';
				}

				$user_generate_text_fields = wtai_get_bulk_generate_text_fields_user_preference();

				// Credit computation vars.
				$credit_array          = array();
				$generation_limit_vars = array();

				$reference_char_count_html = '<div class="wtai-reference-count-main-wrap" >
						<div class="wt-reference-count-flex-wrap" >
							<span class="wt-reference-count-label">' . __( 'Reference: ', 'writetext-ai' ) . '</span>
							<span class="wt-reference-count-prod-name" ></span>
							<span class="wt-reference-count-wrap" >
								(<span class="wtai-char-count">0</span> ' . __( ' Char', 'writetext-ai' ) . ' | 
								<span class="word-count">0</span> ' . __( ' word/s', 'writetext-ai' ) . ')
							</span>
						</div>
					</div>';

				$field_type_labels = wtai_get_field_type_labels();

				$formal_informal_pronouns = array();

				$formal_language_support = 0;

				$current_user_can_generate = wtai_current_user_can( 'writeai_generate_text' ) ? '1' : '0';

				/* translators: %s: Max keyword length */
				$add_disabled_tooltip = sprintf( __( 'You can only add up to %s. Remove a keyword to add a new one to the "Keywords to be included in your text".', 'writetext-ai' ), $max_keyword_count );

				/* translators: %s: Max keyword length */
				$max_keyword_tooltip_message = wp_kses_post( sprintf( __( 'You can only add up to %s. Remove a keyword to add a new one.', 'writetext-ai' ), $max_manual_keyword_count ) );

				$cbp_levels = wtai_get_cluster_based_pipeline_levels();

				wp_enqueue_script( 'jquery-ui-draggable' );
				wp_enqueue_script( 'jquery-ui-droppable' );

				$use_sortable_js = WTAI_USE_SORTABLE_JS;

				if ( ! $use_sortable_js ) {
					wp_enqueue_script( 'jquery-ui-sortable' );
				} else {
					// Custom SortableJS script for a much better pipeline sorting experience.
					wp_enqueue_script( 'wtai-admin-sortablejs', WTAI_DIR_URL . 'assets/js/sortable.min.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				}

				// Handling touch events on jQuery UI for ipad and mobile devices.
				wp_enqueue_script( 'jquery-touch-punch' );

				// Common functions script.
				wp_enqueue_script( 'wtai-admin-common-functions', WTAI_DIR_URL . 'assets/js/admin-common-functions.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter

				// Filter script.
				wp_enqueue_script( 'wtai-admin-filter', WTAI_DIR_URL . 'assets/js/admin-filter.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_localize_script(
					'wtai-admin-filter',
					'WTAI_FILTER_OBJ',
					array(
						'ajax_url'                        => admin_url( 'admin-ajax.php' ),
						'tooltipDisableToneStyleMessage1' => __( 'Tones and styles are unavailable when reference product is selected.', 'writetext-ai' ),
						'tooltipDisableAudienceMessage1'  => __( 'Audience is unavailable when reference product is selected.', 'writetext-ai' ),
						'tooltipDisableReferenceMessage2' => __( 'Reference product is unavailable when doing rewrite.', 'writetext-ai' ),
						'generateCTAText'                 => __( 'Generate selected', 'writetext-ai' ),
						'rewriteCTAText'                  => __( 'Rewrite selected', 'writetext-ai' ),
						'disallowedCombinations'          => $disallowed_combinations,
						'referenceCharCountHTML'          => $reference_char_count_html,
						'tooltipDisableRewriteMessage1'   => __( 'Rewrite is unavailable when reference product is selected.', 'writetext-ai' ),
						'tooltipDisableRewriteMessage2'   => __( 'Rewrite is unavailable when no WooCommerce text is found.', 'writetext-ai' ),
						'tooltipDisabledHighlightIncorrectPronouns' => __( '"Highlight potentially incorrect pronouns" is only available when "Formal" tone is selected.', 'writetext-ai' ),
					)
				);

				ob_start();
				do_action( 'wtai_search_intent_popover_warning' );
				$search_intent_warning_popup = ob_get_clean();

				// Keywords script.
				wp_enqueue_script( 'wtai-admin-keywords', WTAI_DIR_URL . 'assets/js/admin-keywords.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_localize_script(
					'wtai-admin-keywords',
					'WTAI_KEYWORD_OBJ',
					array(
						'ajax_url'                         => admin_url( 'admin-ajax.php' ),
						'access_denied'                    => __( 'Access denied', 'writetext-ai' ),
						'keyword_max'                      => isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD,
						'keyword_exist_msg'                => __( 'The entered keyword already exists.', 'writetext-ai' ),
						'keyword_ideas_msg'                => __( 'No keyword data received from the API. Check for misspellings in your keyword, check your country selection, or use a different keyword and try again.', 'writetext-ai' ),
						'keyword_ideas_stale_msg'          => __( 'Keyword data are refreshed at the start of every month. The data you’re seeing might have changed since you last requested it. Click the “Start AI-powered keyword analysis” button to refresh data.', 'writetext-ai' ),
						'finalKeywordAnalysisMessage'      => __( 'Getting results ready...', 'writetext-ai' ),
						'maxSemanticKeywordMessage'        => __( 'You have selected the maximum number of semantic keywords.', 'writetext-ai' ),
						'keywordTooManyRequestError'       => WTAI_KEYWORD_TIMEOUT_ERROR_MESSAGE,
						'generalErrorMessage'              => WTAI_GENERAL_ERROR_MESSAGE,
						'startKeywordAnalysisErrorMessage' => WTAI_KEYWORD_GENERAL_ERROR_MESSAGE,
						'startKeywordAnalysisMessage'      => __( 'Starting AI-powered keyword analysis...', 'writetext-ai' ),
						'refreshingKeywordAnalysisMessage' => __( 'Refreshing data...', 'writetext-ai' ),
						'finalRefreshKeywordAnalysisMessage' => __( 'Getting results ready...', 'writetext-ai' ),
						'ongoingKeywordAnalysisMessage'    => __( 'Keyword analysis is already in progress...', 'writetext-ai' ),
						'productNameNotAllowedMsg'         => __( 'The product name is considered by default in generating text. Please add a different keyword.', 'writetext-ai' ),
						'productNameNotAllowedMsgFromPlus' => __( 'This keyword is the same as the product name and is already considered by default when generating text. Please add a different keyword.', 'writetext-ai' ),
						'keywordTrashDisabledTooltip'      => __( 'Remove this keyword from the "Keywords to be included in your text" before deleting it.', 'writetext-ai' ),
						'keywordPlusDisabledTooltip'       => $add_disabled_tooltip,
						'keywordPlusTooltip'               => __( 'Add as target keyword', 'writetext-ai' ),
						'keywordMinusTooltip'              => __( 'Remove as target keyword', 'writetext-ai' ),
						'keywordTrashTooltip'              => __( 'Delete keyword', 'writetext-ai' ),
						'emptyRankMessage'                 => __( 'Click the "Start AI-powered keyword analysis" button to get started.', 'writetext-ai' ),
						/* translators: %s: formatted date and time */
						'emptyRankMessageWithAnalysis'     => __( 'This page is not ranking for any keywords as of %s. <br><br>You may click the "Start AI-powered keyword analysis" button to refresh ranking data for the whole domain. We recommend doing this after a month has passed since your last request — any less than that may not return any significant results.', 'writetext-ai' ),
						'emptyCompetitorMessage'           => __( 'Click the “Start AI-powered keyword analysis” button to get started. If there are no keywords you are currently ranking for or selected keywords to be included in your text, WriteText.ai will search for possible competitors you may have based on your product name.', 'writetext-ai' ),
						/* translators: %s: formatted date and time */
						'emptyCompetitorMessageWithAnalysis' => __( 'No competitor keywords found as of %s. <br><br>Select or manually type other keywords and try again.', 'writetext-ai' ),
						'emptySuggestedMessage'            => __( 'Click the “Start AI-powered keyword analysis” button to get data for your manually typed keywords (keyword ideas, search volume, and difficulty).', 'writetext-ai' ),
						'manualKeywordTooltipMessage'      => __( 'Add your own keyword here...', 'writetext-ai' ),
						'maxManualKeywordTooltipMessage'   => $max_keyword_tooltip_message,
						'customKeywordLabel'               => __( 'Custom', 'writetext-ai' ),
						'keywordAlreadyExistsPipeline'     => __( "You can't add a keyword that exists in another pipeline.", 'writetext-ai' ),
						'keywordAlreadyExistsPipeline2'    => __( 'Keyword already exists.', 'writetext-ai' ),
						'difficultyKeywordLabel'           => __( 'Difficulty', 'writetext-ai' ),
						'volumeKeywordLabel'               => __( 'Search Volume', 'writetext-ai' ),
						'trafficPotentailKeywordLabel'     => __( 'Traffic Potential', 'writetext-ai' ),
						'intentKeywordLabel'               => __( 'Intent', 'writetext-ai' ),
						/* translators: %s: Invalid character for the keyword */
						'invalidKeywordInputCharaterMessage' => __( '"%s" is an invalid character.', 'writetext-ai' ),
						'noKeywordsLabel'                  => __( 'No keywords', 'writetext-ai' ),
						'preparingImagesLabel'             => __( 'Preparing assets for generation.', 'writetext-ai' ) . ' <span class="wtai-preparing-image-warning-text" >' . __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) . '</span>',
						'preparingImagesKOOnlyLabel'       => __( 'Preparing assets for keyword ideas generation.', 'writetext-ai' ) . ' <span class="wtai-preparing-image-warning-text" >' . __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) . '</span>',
						'keywordAnalysisInProgressLabel'   => __( 'Keyword analysis currently in progress...', 'writetext-ai' ),
						'keywordAnalysisPendingLabel'      => wtai_get_queued_bulk_action_text( 'keyword_analysis' ),
						'keywordAnalysisFailedLabel'       => __( 'The previous keyword analysis processing failed, you can restart to try again.', 'writetext-ai' ),
						'generatingTextLabel'              => __( 'Generating text...', 'writetext-ai' ),
						'generatingFullAutoTextLabel'      => __( 'Running full automation...', 'writetext-ai' ),
						'keywordAnalysisMaxProgress'       => 9,
						'keywordAnalysisMaxProgress2'      => 10,
						'keywordAnalysisMaxProgress3'      => 11,
						'cbpLevels'                        => $cbp_levels,
						'gridKOOngoingLabel'               => __( 'Keyword analysis currently in progress', 'writetext-ai' ),
						'gridKOOngoingPendingLabel'        => __( 'Queued for keyword analysis', 'writetext-ai' ),
						'gridKOFailedLabel'                => __( 'Keyword analysis processing failed', 'writetext-ai' ),
						'no_data'                          => __( 'Pending analysis', 'writetext-ai' ),
						'searchIntentUnselectTooltip'      => __( 'You need at least one search intent.', 'writetext-ai' ),
						'optimizedKeywordEditModeTooltip'  => __( 'This keyword has already been used for optimization.', 'writetext-ai' ),
						'lockPipelineTooltip'              => __( 'This pipeline is currently locked. Click to unlock the keyword pipeline to allow updates and adjustments based on the latest search data trends.', 'writetext-ai' ),
						'unlockPipelineTooltip'            => __( 'This pipeline is currently unlocked. Click to lock the entire pipeline to preserve its current structure  and prevent changes, regardless of monthly search data updates.', 'writetext-ai' ),
						'volumeLabel'                      => __( 'Volume', 'writetext-ai' ),
						'primaryKeywordLabel'              => __( 'PRIMARY', 'writetext-ai' ),
						'informationalTooltipText'         => __( 'Users seek information on a specific topic, intending to learn something.', 'writetext-ai' ),
						'navigationalTooltipText'          => __( 'Users have a specific website or web page in mind and are using search engines to navigate there directly.', 'writetext-ai' ),
						'commercialTooltipText'            => __( 'Users are researching products or services with the intention of making a purchase decision soon.', 'writetext-ai' ),
						'transactionalTooltipText'         => __( 'Users aim to complete a transaction, such as making a purchase or signing up for a service.', 'writetext-ai' ),
						'dragBtnPlaceholderText'           => __( 'Type or drag from pool', 'writetext-ai' ),
						'appliedInText'                    => __( 'Applied in text', 'writetext-ai' ),
						'notAppliedInText'                 => __( 'Not applied in text', 'writetext-ai' ),
						'defaultSearchIntent'              => WTAI_DEFAULT_SEARCH_INTENT,
						'defaultSearchIntentCategory'      => WTAI_DEFAULT_SEARCH_INTENT_CATEGORY,
						'searchIntentWarningPopup'         => $search_intent_warning_popup,
						'useSortableJs'                    => $use_sortable_js,
						'current_user_id'                  => $current_user_id,
						'primaryKeywordText'               => __( 'Primary keyword', 'writetext-ai' ),
						'rankingInSERPText'                => __( 'Ranking in the SERP', 'writetext-ai' ),
						'preparingKOText'                  => __( 'Preparing for keyword analysis...', 'writetext-ai' ),
					)
				);

				// Brand voice script.
				wp_enqueue_script( 'wtai-admin-brand-voice', WTAI_DIR_URL . 'assets/js/admin-brand-voice.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_localize_script(
					'wtai-admin-brand-voice',
					'WTAI_BRAND_VOICE_OBJ',
					array(
						'ajax_url'                => admin_url( 'admin-ajax.php' ),
						'selectPlaceholderText'   => __( 'Select...', 'writetext-ai' ),
						/* translators: %s: Selected count */
						'selectedPlaceholderText' => __( '%s selected', 'writetext-ai' ),
					)
				);

				$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
				$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
				$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

				// Lets attempt to enqueue heartbeat.
				if ( ! wp_script_is( 'heartbeat', 'registered' ) ) {
					global $wp_version;

					wp_register_script( 'heartbeat', includes_url( 'js/heartbeat.min.js' ), array( 'jquery' ), $wp_version, true );
				}

				if ( ! wp_script_is( 'heartbeat', 'enqueued' ) ) {
					wp_enqueue_script( 'heartbeat' );
				}

				// Get html for the cannibalization notice.
				$cannibalization_notice_html = wtai_get_cannibalization_notice_html();

				// Get html for the submit review notice.
				$submit_review_notice_html = wtai_get_submit_review_notice_html();

				// Get html for the first visit notice.
				$first_visit_notice_html = wtai_get_first_visit_notice_html();

				// Enqueue the media library.
				wp_enqueue_media();

				wp_enqueue_script( 'wtai-admin-installed', WTAI_DIR_URL . 'assets/js/admin-installed.js', array( 'jquery', 'wtai-toolstipster', 'jquery-ui-datepicker', 'wtai-selectize', 'wp-tinymce', 'select2', 'wtai-admin-common-functions', 'wtai-admin-filter', 'wtai-admin-keywords', 'wtai-admin-brand-voice' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter

				ob_start();
				$this->get_bulk_modal_guide( 'transfer' );
				$attribute_guide_transfer = ob_get_clean();

				wp_localize_script(
					'wtai-admin-installed',
					'WTAI_OBJ',
					array(
						'ajax_url'                         => admin_url( 'admin-ajax.php' ),
						'access_denied'                    => __( 'Access denied', 'writetext-ai' ),
						/* translators: %s: Login url */
						'expire_token'                     => sprintf( __( 'API token has expired. Please <a href=\"%s\" target=\"_blank\">log in again</a>', 'writetext-ai' ), 'https://' . WTAI_AUTH_HOST . '/Account/Login?callback_url=' . rawurlencode( admin_url( 'admin.php?page=write-text-ai' ) ) ),
						'transfer_btn_label'               => __( 'Transfer to WooCommerce', 'writetext-ai' ),
						'loading'                          => __( 'Loading', 'writetext-ai' ),
						'bulk_generate'                    => __( 'Bulk generate', 'writetext-ai' ),
						'bulk_transfer'                    => __( 'Bulk transfer', 'writetext-ai' ),
						'bulk_keyword_analysis'            => __( 'Bulk keyword analysis', 'writetext-ai' ),
						'bulk_full_automation'             => __( 'Full automation', 'writetext-ai' ),
						'bulkRestoreGlobalSettingsLabel'   => __( 'Restore global settings', 'writetext-ai' ),
						'attribute_guide'                  => $attribute_guide_transfer,
						'attribute_guide_generate'         => __( 'Configure how you want your text to be generated. For Attributes, note that selecting a product attribute does not guarantee that it will appear in the text itself, but it will help guide WriteText.ai in generating more relevant text. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
						'full_automation_desc'             => __( 'Configure how you want full automation to run for your selected products. Once set, WriteText.ai will handle everything from keyword research to content creation and transfer—no manual steps required. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
						'keyword_analysis_guide'           => __( 'AI-powered keyword analysis may take a while to complete with how extensive the process is, so doing bulk keyword analysis is encouraged. <a href="https://writetext.ai/why-keyword-analysis-takes-time/" target="_blank" >Understand why it takes time</a>. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
						'option_choices'                   => WTAI_MAX_CHOICE,
						'keyword_max'                      => isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD,
						/* translators: %char%: Character count placeholder */
						'char'                             => __( '%char% Char', 'writetext-ai' ),
						/* translators: %words%: Words count placeholder */
						'words'                            => __( '%words% word/s', 'writetext-ai' ),
						'LoadMoreHistory'                  => __( 'Load more', 'writetext-ai' ),
						'pageSize'                         => WTAI_MAX_HISTORY_PAGESIZE,
						'ok'                               => __( 'OK', 'writetext-ai' ),
						'cancel'                           => __( 'Cancel', 'writetext-ai' ),
						'confirm_leave'                    => __( 'You have unsaved changes. Are you sure you want to leave this page?', 'writetext-ai' ),
						'text_limit'                       => array(
							'page_title'       => WTAI_PAGE_TITLE_TEXT_LIMIT,
							'page_description' => WTAI_MAX_PAGE_DESCRIPTION_LIMIT,
							'open_graph'       => WTAI_MAX_OPEN_GRAPH_LIMIT,
							'image_alt_text'   => WTAI_MAX_IMAGE_ALT_TEXT_LIMIT,
						),
						'no_data'                          => __( 'Pending analysis', 'writetext-ai' ),
						'bulkGenerateDoneHeader'           => __( '<a href="https://writetext.ai/" target="_blank" >WriteText.ai</a> is done generating text for your selected products.', 'writetext-ai' ),
						'keyword_exist_msg'                => __( 'The entered keyword already exists.', 'writetext-ai' ),
						'keyword_ideas_msg'                => __( 'No keyword data received from the API. Check for misspellings in your keyword, check your country selection, or use a different keyword and try again.', 'writetext-ai' ),
						'tinymcelinktext1'                 => __( 'Insert/Edit link', 'writetext-ai' ),
						'tinymcelinktext2'                 => __( 'Insert', 'writetext-ai' ),
						'tinymcelinktext3'                 => __( 'Cancel', 'writetext-ai' ),
						'tinymcelinktext4'                 => __( 'Link text', 'writetext-ai' ),
						'tinymcelinktext5'                 => __( 'Link URL', 'writetext-ai' ),
						'tinymcelinktext6'                 => __( 'Open link in new window', 'writetext-ai' ),
						'keyword_ideas_stale_msg'          => __( 'Keyword data are refreshed at the start of every month. The data you’re seeing might have changed since you last requested it. Click the “Start AI-powered keyword analysis” button to refresh data.', 'writetext-ai' ),
						'current_user_id'                  => $current_user_id,
						'generate_temp_html'               => $loader_html_temp_markup['generate_temp_html'],
						'transfer_temp_html'               => $loader_html_temp_markup['transfer_temp_html'],
						'single_generate_temp_html'        => $loader_html_temp_markup['single_generate_temp_html'],
						'single_transfer_temp_html'        => $loader_html_temp_markup['single_transfer_temp_html'],
						'see_more_hide_html'               => $loader_html_temp_markup['see_more_hide_html'],
						'loadBackgroundJobs'               => '1',
						'bulkGeneratempOngoingText'        => __( 'Bulk actions ongoing', 'writetext-ai' ),
						'bulkGeneratempDoneText'           => __( 'Bulk actions completed', 'writetext-ai' ),
						'userCanTransfer'                  => $user_can_transfer,
						'creditCounts'                     => $credit_array,
						'userGenerateTextFields'           => $user_generate_text_fields,
						'creditLabelSingular'              => __( 'credit', 'writetext-ai' ),
						'creditLabelPlural'                => __( 'credits', 'writetext-ai' ),
						'bulkDirectTonesError'             => __( 'Default tone is not selected in the settings.', 'writetext-ai' ),
						'generateCompleteTextPopup'        => __( 'Text generation completed.', 'writetext-ai' ),
						'rewriteCompleteTextPopup'         => __( 'Text rewrite completed.', 'writetext-ai' ),
						'searchNoResult'                   => __( 'No result found.', 'writetext-ai' ),
						'high'                             => __( 'HIGH', 'writetext-ai' ),
						'low'                              => __( 'LOW', 'writetext-ai' ),
						'medium'                           => __( 'MEDIUM', 'writetext-ai' ),
						'generationLimitVars'              => $generation_limit_vars,
						'referenceCharCountHTML'           => $reference_char_count_html,
						'fieldTypeLabels'                  => $field_type_labels,
						/* translators: %fields%: wta text fields */
						'generateErrorTextPopup'           => __( 'Error encountered while generating the following text: %fields%.', 'writetext-ai' ),
						'disallowedCombinations'           => $disallowed_combinations,
						'formalInformalPronouns'           => $formal_informal_pronouns,
						'versionOutdated'                  => $version_outdated,
						'versionOutdatedMessage'           => $version_outdated_message,
						'formalLanguageSupport'            => $formal_language_support,
						'attentionTextString'              => __( 'Attention', 'writetext-ai' ),
						'generateCTAText'                  => __( 'Generate selected', 'writetext-ai' ),
						'rewriteCTAText'                   => __( 'Rewrite selected', 'writetext-ai' ),
						'generatedStatusText'              => '(' . __( 'generated', 'writetext-ai' ) . ')',
						'notGeneratedStatusText'           => '(' . __( 'not generated', 'writetext-ai' ) . ')',
						'tooltipDisableToneStyleMessage1'  => __( 'Tones and styles are unavailable when reference product is selected.', 'writetext-ai' ),
						'tooltipDisableAudienceMessage1'   => __( 'Audience is unavailable when reference product is selected.', 'writetext-ai' ),
						'tooltipDisableReferenceMessage2'  => __( 'Reference product is unavailable when doing rewrite.', 'writetext-ai' ),
						'tooltipDisableRewriteMessage1'    => __( 'Rewrite is unavailable when reference product is selected.', 'writetext-ai' ),
						'tooltipDisableRewriteMessage2'    => __( 'Rewrite is unavailable when no WooCommerce text is found.', 'writetext-ai' ),
						'tooltipActiveTransferSingle'      => __( 'Transfer', 'writetext-ai' ),
						'tooltipInactiveTransferSingle'    => __( 'Nothing to transfer / Already transferred', 'writetext-ai' ),
						'is_premium'                       => WTAI_PREMIUM ? '1' : '0',
						'current_user_can_generate'        => $current_user_can_generate,
						'translation_ongoing'              => WTAI_TRANSLATION_ONGOING ? '1' : '0',
						'translationOngoingMessage'        => 'Notice: Translation of plugin help text and labels is ongoing. Please stay tuned.', // This text is intentionally not translated as it is a notice for translators.
						'isCurrentLocaleEN'                => wtai_is_current_locale_en() ? '1' : '0',
						'WTAI_DIR_URL'                     => WTAI_DIR_URL,
						'extReviewlabel1'                  => __( 'For rewrite', 'writetext-ai' ),
						'extReviewlabel2'                  => __( 'For fact checking', 'writetext-ai' ),
						'noAltTextImageToGenerate'         => __( 'Image alt text generation failed because there are no images uploaded to the products selected. Upload images first before generating.', 'writetext-ai' ),
						'maxSemanticKeywordMessage'        => __( 'You have selected the maximum number of semantic keywords.', 'writetext-ai' ),
						'keywordTooManyRequestError'       => WTAI_KEYWORD_TIMEOUT_ERROR_MESSAGE,
						'generalErrorMessage'              => WTAI_GENERAL_ERROR_MESSAGE,
						'startKeywordAnalysisErrorMessage' => WTAI_KEYWORD_GENERAL_ERROR_MESSAGE,
						'startKeywordAnalysisMessage'      => __( 'Starting AI-powered keyword analysis...', 'writetext-ai' ),
						'finalKeywordAnalysisMessage'      => __( 'Getting results ready...', 'writetext-ai' ),
						'refreshingKeywordAnalysisMessage' => __( 'Refreshing data...', 'writetext-ai' ),
						'finalRefreshKeywordAnalysisMessage' => __( 'Getting results ready...', 'writetext-ai' ),
						'ongoingKeywordAnalysisMessage'    => __( 'Keyword analysis is already in progress...', 'writetext-ai' ),
						'productNameNotAllowedMsg'         => __( 'The product name is considered by default in generating text. Please add a different keyword.', 'writetext-ai' ),
						'productNameNotAllowedMsgFromPlus' => __( 'This keyword is the same as the product name and is already considered by default when generating text. Please add a different keyword.', 'writetext-ai' ),
						'keywordTrashDisabledTooltip'      => __( 'Remove this keyword from the "Keywords to be included in your text" before deleting it.', 'writetext-ai' ),
						'keywordPlusDisabledTooltip'       => $add_disabled_tooltip,
						'keywordPlusTooltip'               => __( 'Add as target keyword', 'writetext-ai' ),
						'keywordMinusTooltip'              => __( 'Remove as target keyword', 'writetext-ai' ),
						'keywordTrashTooltip'              => __( 'Delete keyword', 'writetext-ai' ),
						'emptyRankMessage'                 => __( 'Click the "Start AI-powered keyword analysis" button to get started.', 'writetext-ai' ),
						/* translators: %s: formatted date and time */
						'emptyRankMessageWithAnalysis'     => __( 'This page is not ranking for any keywords as of %s. <br><br>You may click the "Start AI-powered keyword analysis" button to refresh ranking data for the whole domain. We recommend doing this after a month has passed since your last request — any less than that may not return any significant results.', 'writetext-ai' ),
						'emptyCompetitorMessage'           => __( 'Click the “Start AI-powered keyword analysis” button to get started. If there are no keywords you are currently ranking for or selected keywords to be included in your text, WriteText.ai will search for possible competitors you may have based on your product name.', 'writetext-ai' ),
						/* translators: %s: formatted date and time */
						'emptyCompetitorMessageWithAnalysis' => __( 'No competitor keywords found as of %s. <br><br>Select or manually type other keywords and try again.', 'writetext-ai' ),
						'emptySuggestedMessage'            => __( 'Click the “Start AI-powered keyword analysis” button to get data for your manually typed keywords (keyword ideas, search volume, and difficulty).', 'writetext-ai' ),
						'noHistoryMessage'                 => __( 'No log found.', 'writetext-ai' ),
						'bulkCancellingText'               => $cancelling_text_label,
						'bulkPreparingForCancellationText' => $preparing_for_cancellation_text_label,
						'bulkCancellingFailedText'         => __( 'Error encountered.', 'writetext-ai' ),
						'searchIntentUnselectTooltip'      => __( 'You need at least one search intent.', 'writetext-ai' ),
						'noKeywordsLabel'                  => __( 'No keywords', 'writetext-ai' ),
						'preparingImagesLabel'             => __( 'Preparing assets for generation.', 'writetext-ai' ) . ' <span class="wtai-preparing-image-warning-text" >' . __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) . '</span>',
						'preparingImagesKOOnlyLabel'       => __( 'Preparing assets for keyword ideas generation.', 'writetext-ai' ) . ' <span class="wtai-preparing-image-warning-text" >' . __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) . '</span>',
						'generatingTextLabel'              => __( 'Generating text...', 'writetext-ai' ),
						'generatingFullAutoTextLabel'      => __( 'Running full automation...', 'writetext-ai' ),
						'transferringTextLabel'            => __( 'Transferring text...', 'writetext-ai' ),
						'savingTextLabel'                  => __( 'Saving text...', 'writetext-ai' ),
						'displayKOResultLabel'             => __( 'Displaying keyword optimization results...', 'writetext-ai' ),
						'keywordAnalysisInProgressLabel'   => __( 'Keyword analysis currently in progress...', 'writetext-ai' ),
						'keywordAnalysisPendingLabel'      => wtai_get_queued_bulk_action_text( 'keyword_analysis' ),
						'defaultSearchIntents'             => WTAI_DEFAULT_SEARCH_INTENT,
						'gridKOOngoingLabel'               => __( 'Keyword analysis currently in progress', 'writetext-ai' ),
						'gridKOOngoingPendingLabel'        => __( 'Queued for keyword analysis', 'writetext-ai' ),
						'gridKOFailedLabel'                => __( 'Keyword analysis processing failed', 'writetext-ai' ),
						'bulkKODisabledTooltip'            => __( 'These settings are linked to the checkbox above. Enable the checkbox to configure these options.', 'writetext-ai' ),
						'premiumOnlyLabel'                 => __( 'Data available in Pro', 'writetext-ai' ),
						'pendingAnalysisLabel'             => __( 'Pending analysis', 'writetext-ai' ),
						'maxBulkProductsPerQueue'          => WTAI_MAX_BULK_PRODUCTS_PER_QUEUE,
						/* translators: %s: Maximum number of products. */
						'maxBulkProductsMessage'           => sprintf( __( 'The maximum limit for bulk processing is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
						/* translators: %s: Maximum number of products. */
						'maxBulkProductsMessage2'          => sprintf( __( 'The maximum limit for bulk processing is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
						/* translators: %s: Maximum number of products. */
						'maxBulkProductsMessage3'          => sprintf( __( 'The maximum limit for bulk processing is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
						/* translators: %s: Maximum number of products. */
						'maxBulkProductsMessage4'          => sprintf( __( 'The maximum limit for bulk processing is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
						'currentLanguage'                  => $current_language,
						'bulkKOFullAutomationDisabled'     => __( 'Keyword optimization is enabled by default for Full Automation.', 'writetext-ai' ),
						'cannibalizationNoticeHtml'        => $cannibalization_notice_html,
						'submitReviewNoticeHtml'           => $submit_review_notice_html,
						'insertImageText'                  => __( 'Insert media', 'writetext-ai' ),
						'invalidImageNotice'               => __( 'The following image/s are invalid:', 'writetext-ai' ),
						'templateFieldWithImage'           => wtai_get_template_fields_with_image(),
						'bulkFullaLtomationLabelPro'       => __( 'Full automation', 'writetext-ai' ),
						'bulkFullaLtomationLabelStarter'   => __( 'Full automation (PRO)', 'writetext-ai' ),
						'bulkKOLabelPro'                   => __( 'Bulk keyword analysis', 'writetext-ai' ),
						'bulkKOLabelStarter'               => __( 'Bulk keyword analysis (PRO)', 'writetext-ai' ),
						'firstVisitNoticeHtml'             => $first_visit_notice_html,
						'userEmail'                        => $user->user_email,
						'selectProductFirstText'           => __( 'Please select some products first.', 'writetext-ai' ),
						'preparingGenerationText'          => __( 'Preparing for text generation...', 'writetext-ai' ),
						'preparingFullAutomationText'      => __( 'Preparing for full automation...', 'writetext-ai' ),
						'preparingKOText'                  => __( 'Preparing for keyword analysis...', 'writetext-ai' ),
						'preparingTransferText'            => __( 'Preparing for transfer...', 'writetext-ai' ),
						'bulkOneItemOnlyError'             => __( 'Select at least two items to perform a bulk action.', 'writetext-ai' ),
						'altTextOnlyDisabledTooltip'       => __( "Image alt text can't run alone due to a technical limit. Please include another text type.", 'writetext-ai' ),
						'maxPageLimitGrid'                 => wtai_get_max_page_limit(),
						'emptyModelTooltip'                => wtai_get_empty_brand_voice_tooltip_text(),
						'userIsViewer'                     => wtai_has_user_role_access_viewer() ? '1' : '0',
					)
				);
				wp_enqueue_script( 'wtai-admin-feedback', WTAI_DIR_URL . 'assets/js/admin-feedback.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
				wp_localize_script(
					'wtai-admin-feedback',
					'WTAI_FEEDBACK_OBJ',
					array(
						'ajax_url'            => admin_url( 'admin-ajax.php' ),
						'admin_page_settings' => admin_url( 'admin.php?page=write-text-ai' ),
						'loading'             => __( 'Loading', 'writetext-ai' ),
						'feedback_text_limit' => $max_feedback_length, // Temp value, will be updated from API.
						/* translators: %char%: Character count placeholder */
						'char'                => __( '%char% Char', 'writetext-ai' ),
						'title'               => __( 'Feedback on generated text (optional)', 'writetext-ai' ),
						'placeholder'         => __( 'Tell us what we can improve', 'writetext-ai' ),
						'buttonLabel'         => __( 'Send feedback', 'writetext-ai' ),
					)
				);

				if ( wtai_get_hide_guidelines_user_preference() ) {
					wp_add_inline_script(
						'wtai-admin-installed',
						'
							jQuery(document).ready(function($){
								$(".wtai-step-guideline").addClass("wtai-hide");
							});
					',
						'before'
					);
				}

				wp_register_style( 'wtai-toolstipster', WTAI_DIR_URL . 'assets/css/tooltipster.bundle.min.css', array(), 'v4.2.8' );
				wp_enqueue_style( 'wtai-admin-installed', WTAI_DIR_URL . 'assets/css/admin-installed.css', array( 'wtai-toolstipster' ), $cache_buster_version );
			}
		} elseif ( isset( $_GET['page'] ) && 'write-text-ai-settings' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$disallowed_combinations = apply_filters( 'wtai_get_disallowed_combinations', array(), false );

			wp_enqueue_style( 'wtai-selectize', WTAI_DIR_URL . 'assets/lib/selectize.default.css', array(), $cache_buster_version );
			wp_enqueue_script( 'wtai-selectize', WTAI_DIR_URL . 'assets/lib/selectize.min.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter

			wp_register_style( 'wtai-toolstipster', WTAI_DIR_URL . 'assets/css/tooltipster.bundle.min.css', array(), 'v4.2.8' );
			wp_enqueue_style( 'wtai-admin-installation', WTAI_DIR_URL . 'assets/css/admin-installation.css', array( 'wtai-toolstipster' ), $cache_buster_version );

			wp_register_script( 'wtai-toolstipster', WTAI_DIR_URL . 'assets/js/tooltipster.bundle.min.js', array( 'jquery' ), 'v4.2.8' ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
			wp_enqueue_script( 'wtai-admin-installation', WTAI_DIR_URL . 'assets/js/admin-setting.js', array( 'jquery', 'wtai-toolstipster' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
			wp_localize_script(
				'wtai-admin-installation',
				'WTAI_OBJ',
				array(
					'ajax_url'               => admin_url( 'admin-ajax.php' ),
					'disallowedCombinations' => $disallowed_combinations,
					'is_premium'             => WTAI_PREMIUM ? '1' : '0',
					'disabledSEOFieldLabel'  => __( 'Field not supported by SEO plugin', 'writetext-ai' ),
				)
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) {
			$disallowed_combinations = array();

			// phpcs:ignore WordPress.Security.NonceVerification
			if ( 'write-text-ai-settings' === $_GET['page'] ) {
				$disallowed_combinations = apply_filters( 'wtai_get_disallowed_combinations', array(), false );
			}

			$free_premium_nonce = wp_create_nonce( 'wtai-banner-popup-nonce' );

			wp_enqueue_style( 'wtai-admin-common', WTAI_DIR_URL . 'assets/css/admin-common.css', array(), $cache_buster_version );
			wp_enqueue_script( 'wtai-admin-common', WTAI_DIR_URL . 'assets/js/admin-common.js', array( 'jquery' ), $cache_buster_version ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
			wp_localize_script(
				'wtai-admin-common',
				'WTAI_COMMON_OBJ',
				array(
					'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
					'disallowedCombinations' => $disallowed_combinations,
					'isPremium'              => WTAI_PREMIUM ? '1' : '0',
					'creditAccountDetails'   => WTAI_CREDIT_ACCOUNT_DETAILS ? WTAI_CREDIT_ACCOUNT_DETAILS : array(),
					'freePremiumPopupHtml'   => '',
					'freePremiumPopupNonce'  => $free_premium_nonce,
					'koEnv'                  => defined( 'WTAI_KEYWORD_OPTIMIZATION_ENV' ) ? WTAI_KEYWORD_OPTIMIZATION_ENV : 'development',
					'koEnvForceFailed'       => defined( 'WTAI_KEYWORD_OPTIMIZATION_DEBUG' ) ? WTAI_KEYWORD_OPTIMIZATION_DEBUG : false,
					'versionOutdated'        => $version_outdated,
					'versionOutdatedMessage' => $version_outdated_message,
				)
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) && ! $is_doing_install ) {
			$product_country_lists            = $this->get_wtai_country_variables();
			$product_country_options          = $product_country_lists['product_country_options'];
			$product_country_options_selected = $product_country_lists['product_country_options_selected'];

			wp_add_inline_script( 'wtai-admin-common', 'window.WTAI_COUNTRY_OPTIONS = ' . wp_json_encode( $product_country_options ) . '; window.WTAI_COUNTRY_SELECTED = ' . wp_json_encode( $product_country_options_selected ) . ';', 'before' );
		}
	}

	/**
	 * Menu page.
	 */
	public function get_menu_page() {
		do_action( 'installation_checker' );

		$logo_file = 'ic-wt-platform-menu.svg';

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) &&
			( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
			$logo_file = 'ic-wt-platform-menu-active.svg';
		}

		$hook = add_menu_page(
			__( 'WriteText.ai', 'writetext-ai' ),
			__( 'WriteText.ai', 'writetext-ai' ),
			'read',
			'write-text-ai',
			array( $this, 'get_main_dashboard_callback' ),
			WTAI_DIR_URL . 'assets/images/' . $logo_file,
			51
		);

		if ( 5 === intval( get_option( 'wtai_installation_step', 1 ) ) && ( wtai_current_user_can( 'writeai_generate_text' ) || wtai_has_user_role_access_viewer() ) && wtai_has_api_base_url() ) {
			add_submenu_page(
				'write-text-ai',
				__( 'WriteText.ai - Products', 'writetext-ai' ),
				__( 'Products', 'writetext-ai' ),
				'read',
				'write-text-ai',
				array( $this, 'get_main_dashboard_callback' ),
				52
			);
		}
	}

	/**
	 * Dashboard.
	 */
	public function get_main_dashboard_callback() {
		// Hide notices.
		do_action( 'wtai_hide_notices' );

		if ( false === wtai_is_allowed_beta_language() ) {
			return;
		}

		// TODO: check api base url is valid or not.
		if ( ! wtai_has_api_base_url() ) {
			do_action( 'wtai_installation_render' );
			return;
		}

		if ( '1' === get_option( 'wtai_latest_version_outdated' ) && '1' === get_option( 'wtai_force_version_update' ) ) {
			do_action( 'wtai_validate_etag_token', '', true );

			if ( '1' === get_option( 'wtai_latest_version_outdated' ) && '1' === get_option( 'wtai_force_version_update' ) ) {
				$latest_version_message = get_option( 'wtai_latest_version_message' );
				?>
				<style type="text/css">
					#screen-meta-links{
						display: none!important;
					}
				</style>
				<?php do_action( 'wtai_check_api_status_nonce' ); ?>
				<div class="wtai-update-notice notice wtai-notice notice-error" >
					<p><?php echo wp_kses( $latest_version_message, wtai_kses_allowed_html() ); ?></p>
				</div>
				<?php

				return;
			}
		}

		if ( defined( 'WTAI_CREDIT_ACCOUNT_DETAILS' ) && isset( WTAI_CREDIT_ACCOUNT_DETAILS['not_accepted_terms'] ) && WTAI_CREDIT_ACCOUNT_DETAILS['not_accepted_terms'] ) {
			?>
			<style type="text/css">
				#screen-meta-links{
					display: none!important;
				}
			</style>
			<div class="wtai-terms-notice-message-notice notice wtai-notice notice-error" >
				<p><?php echo wp_kses( WTAI_CREDIT_ACCOUNT_DETAILS['accepted_terms_notice'], wtai_kses_allowed_html() ); ?></p>
			</div>
			<?php

			return;
		}

		if ( 5 === intval( get_option( 'wtai_installation_step', 1 ) ) && ! wtai_token_is_flagged_as_expired() ) {
			$current_user_id = get_current_user_id();
			$wtai_slugs      = isset( $_GET['wtai_slugs'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_GET['wtai_slugs'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

			if ( $current_user_id && ! empty( $wtai_slugs ) ) {
				// Display a splash screen with a message.
				include_once WTAI_ABSPATH . 'templates/admin/keyword-cannibalization-splash.php';
			} else {
				if ( ! class_exists( 'WTAI_Product_List_Table' ) ) {
					require_once WTAI_ABSPATH . 'includes/class-wtai-product-list-table.php';
				}

				$wtai_product_list_table = new WTAI_Product_List_Table();
				$wtai_product_list_table->prepare_items();

				include_once WTAI_ABSPATH . 'templates/admin/dashboard.php';
			}
		} else {
			do_action( 'wtai_installation_render' );
		}
	}

	/**
	 * Tooltip text.
	 */
	public function get_generated_tooltip_text_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$text = '';
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$product_id   = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$obj_name_key = isset( $_POST['colgrp'] ) ? sanitize_text_field( wp_unslash( $_POST['colgrp'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				switch ( $obj_name_key ) {
					case 'page_title':
						$column_name = wtai_get_meta_key_source( 'title' );
						break;
					case 'page_description':
						$column_name = wtai_get_meta_key_source( 'desc' );
						break;
					case 'open_graph':
						$column_name = wtai_get_meta_key_source( 'opengraph' );
						break;
					default:
						$column_name = $obj_name_key;
						break;
				}
				$text = '';
				if ( 'page_title' === $obj_name_key ) {
					$text = wtai_yoast_seo_format_value( $product_id, $column_name );
					$text = wpautop( nl2br( $text ) );
				} elseif ( in_array( $obj_name_key, array( 'product_description', 'product_excerpt' ), true ) ) {
					$text = ( 'product_description' === $obj_name_key ) ? get_the_content( null, false, $product_id ) : get_the_excerpt( $product_id );
					$text = wtai_render_template_text( $text, $obj_name_key );
				} else {
					$text = wtai_yoast_seo_format_value( $product_id, $column_name );
					$text = wpautop( nl2br( $text ) );
				}

				$text = wtai_remove_trailing_new_lines( $text );
			} else {
				$text = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode( array( 'text' => $text ) );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Process other product details callback.
	 */
	public function process_otherproductdetails_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$access  = 0;
		$success = 0;
		$message = '';
		if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$value      = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				// Only apply wp_slash if the value is a string containing backslashes.
				if ( is_string( $value ) && false !== strpos( $value, '\\' ) ) {
					$value = wp_slash( $value );
				}

				update_post_meta( $product_id, 'wtai_otherproductdetails', $value );

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$access = 1;
		}

		echo wp_json_encode(
			array(
				'access'  => $access,
				'success' => $success,
				'message' => $message,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Process product review callback.
	 */
	public function process_product_review_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$access          = 0;
		$api_updated     = 0;
		$error_message   = '';
		$alt_api_results = array();
		if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$browsertime = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$alt_image_data = array();
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['alt_image_data'] ) ) {
					// phpcs:ignore WordPress.Security.NonceVerification
					if ( is_array( $_POST['alt_image_data'] ) ) {
						$alt_image_data = map_deep( wp_unslash( $_POST['alt_image_data'] ), 'wp_kses_post' ); // phpcs:ignore WordPress.Security.NonceVerification
					} else {
						// phpcs:ignore WordPress.Security.NonceVerification
						$alt_image_data = wp_kses( wp_unslash( $_POST['alt_image_data'] ), 'post' );
					}
				}

				$product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				// Check if has generated text.
				$fields = apply_filters( 'wtai_fields', array() );
				$fields = array_keys( $fields );
				// Call api.
				$api_fields = array(
					'fields'               => $fields,
					'includeUpdateHistory' => true,
					'historyCount'         => 1,
				);

				$api_results = apply_filters( 'wtai_generate_product_text', array(), $product_id, $api_fields );

				$has_generated_text = false;
				foreach ( $fields as $field ) {
					if ( isset( $api_results[ $product_id ][ $field ][0]['value'] ) || isset( $api_results[ $product_id ][ $field ][0]['history'][0] ) ) {
						$has_generated_text = true;
					}
				}

				$product_images = wtai_get_product_image( $product_id );
				// Get current api alt values.
				$api_alt_results = apply_filters( 'wtai_get_alt_text_for_images', array(), $product_id, $product_images, true );

				if ( $api_alt_results && $product_images ) {
					foreach ( $product_images as $alt_image_id ) {
						if ( isset( $api_alt_results[ $alt_image_id ] ) ) {
							if ( isset( $api_alt_results[ $alt_image_id ]['altText']['value'] ) || isset( $api_alt_results[ $alt_image_id ]['altText']['history'][0] ) ) {
								$has_generated_text = true;
							}
						}
					}
				}

				if ( $has_generated_text ) {
					$reviewed = false;
					// phpcs:ignore WordPress.Security.NonceVerification
					if ( isset( $_POST['value'] ) && '0' !== $_POST['value'] ) {
						$reviewed = true;
					}

					// Mark normal text fields as reviewed.
					$api_results    = apply_filters( 'wtai_record_product_reviewed_api', array(), $product_id, $reviewed, $browsertime );
					$review_success = false;
					if ( 200 === intval( $api_results['http_header'] ) && 1 === intval( $api_results['status'] ) ) {
						$review_success = true;
					}

					if ( $alt_image_data ) {
						$product_images = array();
						foreach ( $alt_image_data as $a_data ) {
							$product_images[] = $a_data['image_id'];
						}

						$api_alt_results = apply_filters( 'wtai_get_alt_text_for_images', array(), $product_id, $product_images, true );

						if ( $api_alt_results ) {
							$payload_alt_image = array();
							foreach ( $api_alt_results as $alt_api_data ) {
								if ( $alt_api_data['imageId'] && $alt_api_data['altText'] ) {
									$alt_text    = $alt_api_data['altText'];
									$alt_publish = false;
									if ( isset( $alt_text['history'] ) && isset( $alt_text['history'][0] ) && 1 === intval( $alt_text['history'][0]['publish'] ) ) {
										$alt_publish = true;
									}

									$payload_alt_image[] = array(
										'image_id' => $alt_api_data['imageId'],
										'text_id'  => $alt_text['id'],
										'value'    => $alt_text['value'],
										'publish'  => $alt_publish,
									);
								}
							}

							$alt_api_results = apply_filters( 'wtai_record_alt_image_id_reviewed_api', array(), $product_id, $payload_alt_image, $reviewed );

							if ( $alt_api_results ) {
								$review_success = true;
							}
						}
					}

					if ( $review_success ) {
						if ( $reviewed ) {
							update_post_meta( $product_id, 'wtai_review', 1 );
						} else {
							delete_post_meta( $product_id, 'wtai_review' );
						}

						$api_updated = 1;
					} else {
						$error_message = __( 'There is an error encountered while saving review status to the API. Please try again later.', 'writetext-ai' );

						delete_post_meta( $product_id, 'wtai_review' );
					}
				} else {
					$error_message = __( "You haven't generated any text yet.", 'writetext-ai' );
				}
			} else {
				$error_message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$access = 1;
		}

		echo wp_json_encode(
			array(
				'access'            => $access,
				'api_updated'       => $api_updated,
				'error_message'     => $error_message,
				'api_results'       => $api_results,
				'reviewed'          => $reviewed,
				'alt_image_data'    => $alt_image_data,
				'alt_api_results'   => $alt_api_results,
				'payload_alt_image' => $payload_alt_image,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Get edit product html.
	 *
	 * @param string $width Width.
	 */
	public function get_edit_product_form( $width = '' ) {
		?>
		<div class="wtai-slide-right-text-wrapper wtai-main-wrapper" wrapperwidth="">
			<div class="wtai-top-header header-slider">
				<div class="wtai-inner-flex">
					<span class="wtai-ai-logo"><img class="wtai-logo" src="<?php echo esc_url( WTAI_DIR_URL . 'assets/images/logo_writetext.svg' ); ?>" alt="logo"></span>
					<span class="wtai-global-loader" style="display:none;"></span>

					<span class="wtai-top-loader-current-status-txt" ></span>

					<span class="wtai-link-preview" onclick="wtaiGetLinkPreview(this)"  >
						<span class="dashicons wtai-dashicons-backup"></span>
						<span class="wtai-hist-text-log"><?php echo wp_kses_post( __( 'Link preview', 'writetext-ai' ) ); ?></span>
					</span>
					<span class="wtai-history-single-btn" onclick="wtaiGetHistoryPopin(this)"  >
						<span class="dashicons wtai-dashicons-backup"></span>
						<span class="wtai-hist-text-log"><?php echo wp_kses_post( __( 'History log', 'writetext-ai' ) ); ?></span>
					</span>
					<span class="wtai-close wtai-pending dashicons dashicons-no-alt"></span>
					<button class="wtai-btn-close-history"><span class="dashicons dashicons-no-alt"></span></button>
					<button class="wtai-btn-close-keyword"><span class="dashicons dashicons-no-alt"></span></button>
				</div>
			</div>				
			
			<div class="wtai-content">
				<?php
					$columns                = $this->get_fields_list();
					$global_rule_fields     = apply_filters( 'wtai_global_rule_fields', array() );
					$attributes             = array();
					$wtai_preselected_types = array();

					include_once WTAI_ABSPATH . 'templates/admin/post.php';

					do_action( 'wtai_product_single_main_footer' );
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Get bulk generate loader html.
	 */
	public function get_bulk_generate_loader() {
		$jobs = array();

		$html                      = '';
		$loader_estimate_container = '';
		$has_ongoing               = false;
		$has_error                 = false;
		$ok_ctr                    = 0;
		$job_completed_data        = array();
		if ( $jobs ) {
			$loader_estimate_container = 'style="display:block;"';

			$output                      = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, false );
			$html                        = $output['html'];
			$job_completed_data          = $output['job_completed_data'];
			$has_error                   = $output['has_error'];
			$has_ongoing_generation_jobs = intval( $output['has_ongoing_generation_jobs'] );
			$has_ongoing_transfer_jobs   = intval( $output['has_ongoing_transfer_jobs'] );
			$ok_ctr                      = intval( $output['ok_ctr'] );

			if ( $has_ongoing_generation_jobs || $has_ongoing_transfer_jobs ) {
				$has_ongoing = true;
			}
		}

		$loading_ico_class = 'wtai-done';
		if ( $has_ongoing ) {
			$loading_ico_class = 'wtai-ongoing';
		}
		if ( $has_error ) {
			$loading_ico_class = 'wtai-bulk-error';
		}

		$display_ok_all_button_class = 'hidden';
		if ( count( $job_completed_data ) > 1 ) {
			$display_ok_all_button_class = '';
		}

		if ( $ok_ctr > 1 ) {
			$display_ok_all_button_class = '';
		}

		?>
		<div id="wtai-loader-estimated-time" 
			<?php echo esc_attr( $loader_estimate_container ); ?> 
			class="wtai-loader-generate" >
			<div class="wtai-bulk-minimized-wrapper" >
				<div class="wtai-bulk-minimized-left-wrap" >
					<div class="wtai-bulk-minimized-label wtai-d-flex <?php echo esc_attr( $loading_ico_class ); ?>">
						<?php
						if ( $has_ongoing ) {
							?>
							<div class="wtai-bulk-generate-check-ico-wrap">
								<span class="wtai-bulkgenerate-check-ico" ></span>
							</div>
							<div class="wtai-bulk-generate-check-label-wrap">
								<?php echo wp_kses_post( __( 'Bulk actions ongoing', 'writetext-ai' ) ); ?>
							</div>
							<?php
						} else {
							?>
							<div class="wtai-bulk-generate-check-ico-wrap">
								<span class="wtai-bulkgenerate-check-ico" ></span>
							</div>
							<div class="wtai-bulk-generate-check-label-wrap">
								<?php echo wp_kses_post( __( 'Bulk actions completed', 'writetext-ai' ) ); ?>
							</div>
						<?php } ?>
					</div>
				</div>
				<div class="wtai-bulk-minimized-right-wrap" >
					<div class="wtai-loading-actions-show-wrap" >
						<a href="#" class="wtai-loading-actions-show-hide-cta wtai-show" data-type="show" ><?php echo wp_kses_post( __( 'View', 'writetext-ai' ) ); ?></a>
					</div>
				</div>
			</div>

			<div class="wtai-bulk-popup-wrapper hidden">

				<div class="wtai-job-list-wrapper">
					<?php echo wp_kses( $html, wtai_kses_allowed_html() ); ?>
				</div>

				<div class="wtai-bulk-bottom-info-wrap" >
					<div class="wtai-loading-loader-message" >
						<div class="wtai-bulk-generate-note-description-txt" >
							<p>
								<?php
								echo wp_kses_post( __( '<strong>Important:</strong> Depending on the type of bulk action, some processes can continue in the background, while others require you to keep this tab open until completion. If instructed to keep the tab open, please do so; otherwise, you can safely navigate away.', 'writetext-ai' ) );
								?>
							</p>
							<p>
								<?php
								echo wp_kses_post( __( 'While process(es) are running, product editing for affected items is temporarily disabled. Cancellation may be limited during initial processing or once an item is already in progress.', 'writetext-ai' ) );
								?>
							</p>
						</div>
						<div class="wtai-bulk-ko-note-description-txt" >
							<p>
								<?php
								echo wp_kses_post( __( '<strong>Important:</strong> Depending on the type of bulk action, some processes can continue in the background, while others require you to keep this tab open until completion. If instructed to keep the tab open, please do so; otherwise, you can safely navigate away.', 'writetext-ai' ) );
								?>
							</p>
							<p>
								<?php
								echo wp_kses_post( __( 'While process(es) are running, product editing for affected items is temporarily disabled. Cancellation may be limited during initial processing or once an item is already in progress. Keyword analysis may take 3-10 minutes per product — <a href="https://writetext.ai/why-keyword-analysis-takes-time" target="_blank" >learn why it takes time →</a>', 'writetext-ai' ) );
								?>
							</p>
						</div>
					</div>
					<div class="wtai-see-more-less-wrapper">
						<div class="wtai-loading-actions-hide-wrap" >
							<a href="#" class="wtai-loading-actions-show-hide-cta wtai-less" data-type="hide" ><?php echo wp_kses_post( __( 'Hide', 'writetext-ai' ) ); ?></a>
						</div>
					</div>
				</div>
			</div>
			
			<div id="wtai-product-generate-completed-bulk" class="wtai-loader-generate-bulk wtai-product-generate-completed-popup">
				<div class="wtai-loading-completed-container wtai-d-flex">
					<div class="wtai-loading-details-container">
						<div class="wtai-loading-wtai-header-wrapper">
							<div class="wtai-loading-header-details">
								<span class="wtai-notif-label" >
									<?php echo wp_kses_post( __( 'Text generation completed.', 'writetext-ai' ) ); ?>
								</span>

								<div class="wtai-notif-error-wrap wtai-error-message-container" >
									<div class="wtai-notif-error-headline" >
										<?php echo wp_kses_post( __( 'Error encountered while generating the following text:', 'writetext-ai' ) ); ?>
									</div>
									<div class="wtai-notif-error-text-fields" >
										<ul>
										<?php
										$field_type_labels = wtai_get_field_type_labels();
										foreach ( $field_type_labels as $field_type => $field_label ) {
											?>
											<li class="wtai-notif-error-text-field wtai-notif-error-text-field-<?php echo esc_attr( $field_type ); ?>" ><?php echo wp_kses_post( $field_label ); ?></li>
											<?php
										}
										?>
										</ul>
									</div>
									<div class="wtai-notif-error-altimage-fields" >
										
									</div>
								</div>

								<div class="wtai-generate-text-complete-sub" >
									<?php echo wp_kses_post( __( 'Please remember to check the output for any factual mistakes or inaccuracies before you publish the text to your live site.', 'writetext-ai' ) ); ?>
								</div>
							</div>
						</div>

						<div class="wtai-loading-action-wrapper">
							<div class="wtai-loading-button-action">
								<span><?php echo wp_kses_post( __( 'OK', 'writetext-ai' ) ); ?></span>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get bulk transfer loader.
	 */
	public function get_bulk_transfer_loader() {
		?>
		<div id="wtai-transfer-estimated-time" class="wtai-loader-generate">
			<div class="wtai-loading-estimate-time-container">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-loading-header-details"><span><?php echo wp_kses_post( __( 'Transferring text', 'writetext-ai' ) ); ?>...</span>&nbsp;<span class="wtai-estimated-time"></span></div>
						<div class="wtai-loading-header-number">
							<span>
								<span class="wtai-loading-header-number-start">
									<?php echo wp_kses_post( __( '<span class="wtai-bulk-ko-processed-count">0</span> / <span class="wtai-bulk-ko-total-count" >{{endProductCount}}</span> processed ', 'writetext-ai' ) ); ?>
								</span>
								<span class="wtai-loading-header-number-end">
									<?php echo wp_kses_post( __( 'and <span class="wtai-bulk-ko-completed-count">0</span> successful', 'writetext-ai' ) ); ?>
								</span>
							</span>
						</div>
					</div>
					<div class="wtai-loading-loader-wrapper">
						<div class="wtai-main-loading"></div>
					</div>
				</div>
				<div class="wtai-loading-actions-container" >
					<a href="#" class="button wtai-action-bulk-transfer disabled" ><?php echo wp_kses_post( __( 'OK', 'writetext-ai' ) ); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get product edit cancel and exit.
	 */
	public function get_product_edit_cancel_and_exit() {
		?>
		<div id="wtai-product-edit-cancel" class="wtai-loader-generate">
			<div class="wtai-loading-edit-cancel-container wtai-d-flex">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-loading-header-details"><span><?php echo wp_kses_post( __( 'You have unsaved changes. Are you sure you want to leave this page?', 'writetext-ai' ) ); ?></div>
					</div>
				</div>
				<div class="wtai-loading-actions-container wtai-d-flex">
					<span class="button exit-edit-cancel"><?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?></span>&nbsp;
					<span class="button wtai-exit-edit-leave button-primary"><?php echo wp_kses_post( __( 'Leave', 'writetext-ai' ) ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get product generate cancel.
	 */
	public function get_product_generate_cancel() {
		?>
		<div class="wtai-product-generate-forced wtai-loader-generate">
			<div class="wtai-loading-edit-cancel-container wtai-d-flex">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-loading-header-details"><span><?php echo wp_kses_post( __( 'You have unsaved changes. Are you sure you want to regenerate and replace text?', 'writetext-ai' ) ); ?></div>
					</div>
				</div>
				<div class="wtai-loading-actions-container wtai-d-flex">
					<span class="button wtai-product-generate-proceed button-primary"><?php echo wp_kses_post( __( 'Generate', 'writetext-ai' ) ); ?></span>&nbsp;<span class="button wtai-product-generate-cancel"><?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get product generate cancel all.
	 */
	public function get_product_generate_cancel_all() {
		$record_type = wtai_get_current_page_type();
		?>
		<div id="wtai-product-generate-forced" class="wtai-loader-generate">
			<div class="wtai-loading-edit-cancel-container wtai-d-flex">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-loading-header-details"><span><?php echo wp_kses_post( __( 'You have unsaved changes. Are you sure you want to regenerate and replace text?', 'writetext-ai' ) ); ?></div>
					</div>
				</div>
				<div class="wtai-loading-actions-container wtai-d-flex">
					<span class="button wtai-product-generate-proceed button-primary"><?php echo wp_kses_post( __( 'Generate', 'writetext-ai' ) ); ?></span>&nbsp;<span class="button wtai-product-generate-cancel"><?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?></span>
				</div>
			</div>
		</div>

		<div id="wtai-product-generate-completed" class="wtai-loader-generate wtai-product-generate-completed-popup">
			<div class="wtai-loading-completed-container wtai-d-flex">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-loading-header-details">
							<span class="wtai-notif-label" >
								<?php echo wp_kses_post( __( 'Text generation completed.', 'writetext-ai' ) ); ?>
							</span>

							<div class="wtai-notif-error-wrap wtai-error-message-container" >
								<div class="wtai-notif-error-headline" >
									<?php
									echo wp_kses_post( __( 'Error encountered while generating the following text:', 'writetext-ai' ) );
									?>
								</div>
								<div class="wtai-notif-error-text-fields" >
									<ul>
									<?php
									$field_type_labels = wtai_get_field_type_labels( $record_type );

									if ( 'product' === $record_type ) {
										$field_type_labels['invalid_image'] = __( 'Error encountered while uploading some product images.', 'writetext-ai' );
									}

									foreach ( $field_type_labels as $field_type => $field_label ) {
										$suffix_text = '';
										if ( 'invalid_image' === $field_type ) {
											$suffix_text = '<div class="wtai-error-notice-subtext" >' . __( 'Image analysis and alt text will be skipped for products with invalid images, and image descriptions may be missing.', 'writetext-ai' ) . '</div>';
										}

										if ( 'category' === $record_type && 'alt_text' === $field_type ) {
											$suffix_text = '<div class="wtai-error-notice-subtext" >' . __( 'Image analysis will be skipped for categories or representative products with invalid images, and image descriptions may be missing.', 'writetext-ai' ) . '</div>';
										}
										?>
										<li class="wtai-notif-error-text-field wtai-notif-error-text-field-<?php echo esc_attr( $field_type ); ?>" ><?php echo wp_kses_post( $field_label ); ?><?php echo wp_kses_post( $suffix_text ); ?></li>
										<?php
									}
									?>
									</ul>
								</div>
								<div class="wtai-notif-error-altimage-fields" >
									
								</div>
							</div>

							<div class="wtai-generate-text-complete-sub" >
								<?php echo wp_kses_post( __( 'Please remember to check the output for any factual mistakes or inaccuracies before you publish the text to your live site.', 'writetext-ai' ) ); ?>
							</div>
						</div>
					</div>

					<div class="wtai-loading-action-wrapper">
						<div class="wtai-loading-button-action">
							<span><?php echo wp_kses_post( __( 'OK', 'writetext-ai' ) ); ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get product data callback.
	 */
	public function get_product_data_callback() {
		define( 'WTAI_DOING_AJAX', true );

		// Prevent caching.
		nocache_headers();

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$success     = 0;
			$message     = '';
			$post_return = array();
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				// Clear custom product fields transient.
				$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
				$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
				$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

				$product_language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
				$product_language = str_replace( '_', '-', str_replace( '_formal', '', $product_language ) );
				$product_language = str_replace( '_', '-', str_replace( '_informal', '', $product_language ) );

				$do_switch_back = false;
				if ( wtai_is_multilingual_plugin_active() ) {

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

				$product_name = get_the_title( $product_id );

				// Get keyword optimization data.
				$keyword_optimization_data = apply_filters( 'wtai_get_keyword_optimization_data', array(), $product_id, 'product' );

				$selected_keywords  = $keyword_optimization_data['selected_keywords'];
				$optimized_keywords = $keyword_optimization_data['optimized_keywords'];

				$wtai_review                = get_post_meta( $product_id, 'wtai_review', true );
				$post_return['wtai_review'] = $wtai_review ? 1 : 0;

				$post_return['wtai_highlight'] = 1; // Always highlighted in Version 2.0.

				$post_return['post_permalink'] = get_permalink( $product_id );
				$post_return['post_title']     = $product_name;

				$product_sku                = get_post_meta( $product_id, '_sku', true );
				$post_return['product_sku'] = $product_sku;

				$sa_keywords = array();
				if ( $optimized_keywords ) {
					$sa_keywords = $optimized_keywords;
				} else {
					$sa_keywords = $selected_keywords;
				}

				$sa_values = array(
					'keywords' => $sa_keywords,
					'type'     => 'Product',
				);

				$suggested_audiences               = apply_filters( 'wtai_get_suggested_audiences_text', array(), $product_id, $sa_values, 0 );
				$post_return['suggested_audience'] = $suggested_audiences;

				$account_credit_details = wtai_get_account_credit_details( false, 'get_product_data_callback' );
				$is_premium             = $account_credit_details['is_premium'];

				$post_return['is_premium'] = $is_premium ? '1' : '0';

				$post_return['preselected_keywords'] = $selected_keywords;

				$post_return['keyword_search_intents'] = $keyword_optimization_data['search_intents'];

				$post_return['keyword_analysis_started'] = $keyword_optimization_data['keyword_analysis_started'];

				$post_return['optimized_keywords'] = $optimized_keywords;

				$post_return['language'] = $keyword_optimization_data['language'];

				$post_return['country'] = $keyword_optimization_data['country_code'];

				$post_return['ko_api_results'] = $keyword_optimization_data['api_results'];

				$post_return['keyword_optimization_data'] = $keyword_optimization_data;
				$post_return['record_id']                 = $product_id;
				$post_return['record_type']               = 'product';

				$post_return['automatically_generate_after_ko'] = wtai_get_automatically_generate_after_ko_user_preference() ? 1 : 0;

				$post_return = apply_filters( 'wtai_post_return_ajax_data', $post_return );

				$post_return['current_language'] = $current_language;
				$post_return['product_language'] = $product_language;
				$post_return['do_switch_back']   = $do_switch_back;

				$success = 1;

				if ( $do_switch_back ) {
					$current_language_code = wtai_get_language_code_from_locale( $current_language );
					if ( function_exists( 'pll_the_languages' ) ) {
						wtai_switch_polylang_language( $current_language_code );
					} elseif ( function_exists( 'icl_get_languages' ) ) {
						global $sitepress;
						$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $current_language_code );
					}
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'result'  => $post_return,
					'success' => $success,
					'message' => $message,
				)
			);

			unset( $post_return );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Bulk generate success callback.
	 */
	public function get_generate_bulk_success_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax              = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$is_own_request       = 0;
		$success              = 0;
		$message              = '';
		$html                 = '';
		$all_pending_ids      = array();
		$finished_product_ids = array();
		$jobs                 = array();
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$request_id = isset( $_POST['requestID'] ) ? sanitize_text_field( wp_unslash( $_POST['requestID'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$clear_response = wtai_clear_user_bulk_generation( $request_id );
				$is_own_request = $clear_response['is_own_request'];
				$is_own_request = $is_own_request ? 1 : 0;

				$show_hidden = isset( $_POST['show_hidden'] ) && 'yes' === $_POST['show_hidden'] ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$jobs        = wtai_get_bulk_generate_jobs();

				$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, $show_hidden );

				$html = $output['html'];

				if ( $html ) {
					$all_pending_ids = wtai_get_all_pending_bulk_ids( array(), true );
				}

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success'              => 1,
					'html'                 => $html,
					'all_pending_ids'      => $all_pending_ids,
					'is_own_request'       => $is_own_request,
					'finished_product_ids' => $finished_product_ids,
					'jobs'                 => $jobs,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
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
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$request_id                = isset( $_POST['requestID'] ) ? sanitize_text_field( wp_unslash( $_POST['requestID'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$cancelling_failed_request = isset( $_POST['cancelling_failed_request'] ) ? sanitize_text_field( wp_unslash( $_POST['cancelling_failed_request'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification
				$cancelling_failed_request = intval( $cancelling_failed_request );

				$html = '';
				if ( $request_id ) {
					if ( 0 === $cancelling_failed_request ) {
						$api_results = apply_filters( 'wtai_generate_product_bulk_cancel', '', $request_id );

						if ( 200 === intval( $api_results['http_header'] ) ) {
							$results = json_decode( $api_results['result'], true );

							$show_hidden = isset( $_POST['show_hidden'] ) && 'yes' === $_POST['show_hidden'] ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
							$jobs        = wtai_get_bulk_generate_jobs();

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
	 * Bulk transfer success callback.
	 */
	public function get_transfer_bulk_success_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$is_own_request  = 0;
			$success         = 0;
			$message         = '';
			$html            = '';
			$all_pending_ids = array();
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$clear_response = wtai_clear_user_bulk_transfer();
				$is_own_request = $clear_response['is_own_request'];
				$is_own_request = $is_own_request ? 1 : 0;

				$show_hidden = isset( $_POST['show_hidden'] ) && 'yes' === $_POST['show_hidden'] ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$jobs        = wtai_get_bulk_generate_jobs();

				$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, $show_hidden );

				$html = $output['html'];

				if ( $html ) {
					$all_pending_ids = wtai_get_all_pending_bulk_ids( array(), true );
				}

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success'         => $success,
					'message'         => $message,
					'html'            => $html,
					'all_pending_ids' => $all_pending_ids,
					'is_own_request'  => $is_own_request,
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
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$user_id    = get_current_user_id();
				$request_id = isset( $_POST['request_id'] ) ? sanitize_text_field( wp_unslash( $_POST['request_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				if ( $request_id ) {
					$api_results = apply_filters( 'wtai_generate_product_bulk_cancel', '', $request_id );

					if ( 200 === intval( $api_results['http_header'] ) ) {
						$results = json_decode( $api_results['result'], true );

						$show_hidden = isset( $_POST['show_hidden'] ) && 'yes' === $_POST['show_hidden'] ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
						$jobs        = wtai_get_bulk_generate_jobs();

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
	 * Get product field data
	 */
	public function get_product_field_data_callback() {
		define( 'WTAI_DOING_AJAX', true );

		// Prevent caching.
		nocache_headers();

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$result      = array();
			$api_results = array();
			$message     = '';
			$success     = 0;
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

				$refresh_credits = isset( $_POST['refresh_credits'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['refresh_credits'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$refresh_credits_bool = false;
				if ( 1 === $refresh_credits ) {
					$refresh_credits_bool = true;
				}

				$account_credit_details = wtai_get_account_credit_details( $refresh_credits_bool, 'get_product_field_data_callback' );
				$is_premium             = $account_credit_details['is_premium'];
				$available_credit_count = $account_credit_details['available_credits'];
				$available_credit_label = wtai_get_available_credit_label( $available_credit_count );

				$product_id = isset( $_POST['product_id'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$field      = isset( $_POST['field'] ) ? sanitize_text_field( wp_unslash( $_POST['field'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				// Clear custom product fields transient.
				$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
				$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
				$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

				$product_language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
				$product_language = str_replace( '_', '-', str_replace( '_formal', '', $product_language ) );
				$product_language = str_replace( '_', '-', str_replace( '_informal', '', $product_language ) );

				$do_switch_back = false;
				if ( wtai_is_multilingual_plugin_active() ) {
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

				if ( $field ) {
					$fields = array( $field );
				} else {
					$fields = apply_filters( 'wtai_fields', array() );
					$fields = array_keys( $fields );
				}

				$fields = apply_filters( 'wtai_fields', array() );
				$fields = array_keys( $fields );

				$field_force = isset( $_POST['fieldForce'] ) ? sanitize_text_field( wp_unslash( $_POST['fieldForce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				if ( $field_force ) {
					$fields = array( $field_force );
				}

				// Call api.
				$api_fields = array(
					'fields'               => $fields,
					'includeUpdateHistory' => true,
					'historyCount'         => 1,
				);

				$api_results = apply_filters( 'wtai_generate_product_text', array(), $product_id, $api_fields );

				$post = get_post( $product_id );

				$has_generated_text              = 0;
				$has_platform_text               = 0;
				$has_reviewed_text               = 0;
				$has_generated_not_reviewed_text = 0;
				$has_transferred_text            = 0;
				$generated_ctr                   = 0;
				$transferred_ctr                 = 0;
				$reviewed_ctr                    = 0;
				$has_missing_extension_review    = 0;

				$date_format = get_option( 'date_format' );
				$time_format = get_option( 'time_format' );

				$training_model_id              = '';
				$selected_field_training_models = array();

				foreach ( $fields as $field ) {
					$product = wtai_get_meta_values( $product_id, array( $field ) );
					if ( 'private' === $post->post_status ) {
						$post->post_password = '';
						$visibility          = 'private';
						$visibility_trans    = __( 'Private', 'writetext-ai' );
					} elseif ( ! empty( $post->post_password ) ) {
						$visibility       = 'password';
						$visibility_trans = __( 'Password protected', 'writetext-ai' );
					} elseif ( 'post' === $post->post_type && is_sticky( $post_id ) ) {
						$visibility       = 'public';
						$visibility_trans = __( 'Public, Sticky', 'writetext-ai' );
					} else {
						$visibility       = 'public';
						$visibility_trans = __( 'Public', 'writetext-ai' );
					}
					$result['post_visibility'] = esc_html( $visibility_trans );

					$prod = wc_get_product( $product_id );
					if ( 'password' === $visibility && 'product_description' === $field ) {
						$product_content             = $prod->get_description();
						$result[ $field . '_value' ] = isset( $product[ $field ] ) ? $product_content : '';
					} elseif ( 'password' === $visibility && 'product_excerpt' === $field ) {
						$product_excerpt             = $prod->get_short_description();
						$result[ $field . '_value' ] = isset( $product[ $field ] ) ? $product_excerpt : '';
					} else {
						$result[ $field . '_value' ] = isset( $product[ $field ] ) ? $product[ $field ] : '';
					}

					$result[ $field . '_value_string_count' ] = $result[ $field . '_value' ] ? count_chars( $result[ $field . '_value' ] ) : 0;
					$result[ $field . '_value_words_count' ]  = $result[ $field . '_value' ] ? str_word_count( $result[ $field . '_value' ] ) : 0;

					$result[ $field . '_options' ] = ( $api_results[ $product_id ][ $field ][0]['outputs'] ) ? array_map(
						function ( $option ) {
							return str_replace( '\\', '', $option );
						},
						$api_results[ $product_id ][ $field ][0]['outputs']
					) : array();

					$result[ $field . '_options_string_count' ] = ( $api_results[ $product_id ][ $field ][0]['outputs'] ) ? array_map(
						function ( $option ) {
							return strlen( $option );
						},
						$api_results[ $product_id ][ $field ][0]['outputs']
					) : array();
					$result[ $field . '_options_words_count' ]  = ( $api_results[ $product_id ][ $field ][0]['outputs'] ) ? array_map(
						function ( $option ) {
							return str_word_count( $option );
						},
						$api_results[ $product_id ][ $field ][0]['outputs']
					) : array();

					$result[ $field . '_id' ] = ( $api_results[ $product_id ][ $field ][0]['id'] ) ? $api_results[ $product_id ][ $field ][0]['id'] : '';

					$result_api_field_value = ( $api_results[ $product_id ][ $field ][0]['value'] ) ? $api_results[ $product_id ][ $field ][0]['value'] : '';

					$template_id = ( $api_results[ $product_id ][ $field ][0]['templateId'] ) ? $api_results[ $product_id ][ $field ][0]['templateId'] : 0;

					// Current template id for the field.
					$result[ $field . '_template_id' ] = $template_id;

					// Get training model id.
					$temp_training_model_id = ( $api_results[ $product_id ][ $field ][0]['brandVoiceId'] ) ? $api_results[ $product_id ][ $field ][0]['brandVoiceId'] : 0;
					$field_date_updated     = ( $api_results[ $product_id ][ $field ][0]['date'] ) ? $api_results[ $product_id ][ $field ][0]['date'] : '';

					if ( '' !== $field_date_updated ) {
						$field_date_updated = wtai_convert_api_date_to_mysql_datetime( $field_date_updated, true );

						$selected_field_training_models[] = array(
							'model_id'     => $temp_training_model_id,
							'field'        => $field,
							'date_updated' => $field_date_updated,
						);
					}

					// Trim newlines, spaces, and non-breaking spaces from the end.
					$result_api_field_value = wtai_render_template_text( $result_api_field_value, $field, $template_id );
					$result[ $field ]       = $result_api_field_value;

					// Current keywords used.
					$result[ $field . '_keywords' ] = ( $api_results[ $product_id ][ $field ][0]['keywords'] ) ? $api_results[ $product_id ][ $field ][0]['keywords'] : array();

					$platform_field_value = $result[ $field . '_value' ];
					$platform_field_value = preg_replace( '/<([^>]*(<|$))/', '&lt;$1', $platform_field_value );
					$platform_field_value = html_entity_decode( wp_strip_all_tags( $platform_field_value ), ENT_COMPAT | ENT_HTML5, 'UTF-8' );

					$generated_field_value = $result[ $field ];
					$generated_field_value = preg_replace( '/<([^>]*(<|$))/', '&lt;$1', $generated_field_value );
					$generated_field_value = html_entity_decode( wp_strip_all_tags( $generated_field_value ), ENT_COMPAT | ENT_HTML5, 'UTF-8' );

					// Platform value word and string count.
					$result[ $field . '_platform_words_count' ]             = wtai_word_count( wp_strip_all_tags( $platform_field_value ) );
					$result[ $field . '_platform_string_count' ]            = mb_strlen( wp_strip_all_tags( $platform_field_value ), 'UTF-8' );
					$result[ $field . '_platform_string_count_for_credit' ] = mb_strlen( $result[ $field . '_value' ], 'UTF-8' );

					$current_wp_value = $result[ $field . '_value' ];

					// Trim newlines, spaces, and non-breaking spaces from the end.
					$current_wp_value            = wtai_render_template_text( $current_wp_value, $field, $template_id );
					$result[ $field . '_value' ] = $current_wp_value;

					$result[ $field . '_trimmed' ] = wp_trim_words( $result[ $field ], 15 );

					$result[ $field . '_string_count' ] = ( $api_results[ $product_id ][ $field ][0]['value'] ) ? mb_strlen( $api_results[ $product_id ][ $field ][0]['value'], 'UTF-8' ) : 0;

					$result[ $field . '_words_count' ]         = 0;
					$result[ $field . '_keyword_input' ]       = 0;
					$result[ $field . '_keyword_match_found' ] = 0;
					$result[ $field . '_keyword_total_word' ]  = 0;

					$result[ $field . '_semantic_keyword_input' ] = 0;
					$option_key_value                             = -1;
					foreach ( $result[ $field . '_options' ] as $option_key => $option_value ) {
						if ( $option_value === $result[ $field ] ) {
							$option_key_value = $option_key;
							break;
						}
					}
					$result[ $field . '_option_key' ] = $option_key_value;

					$raw_field_value = trim( wp_strip_all_tags( $result[ $field ] ) );

					$has_field_generated_text = false;
					if ( '' !== $raw_field_value ) {
						$has_generated_text       = 1;
						$has_field_generated_text = true;
						++$generated_ctr;
					}

					$raw_platform_value = trim( wp_strip_all_tags( $result[ $field . '_value' ] ) );
					if ( '' !== $raw_platform_value ) {
						$has_platform_text = 1;
					}

					$field_published = 0;
					$field_reviewed  = 0;
					if ( isset( $api_results[ $product_id ][ $field ][0]['history'][0] ) ) {
						$field_published = $api_results[ $product_id ][ $field ][0]['history'][0]['publish'];
						$field_reviewed  = $api_results[ $product_id ][ $field ][0]['history'][0]['reviewed'];
					}

					if ( $has_field_generated_text && $field_reviewed ) {
						$has_reviewed_text = 1;
						++$reviewed_ctr;
					}

					if ( $has_field_generated_text && ! $field_reviewed ) {
						$has_generated_not_reviewed_text = 1;
					}

					if ( $field_published ) {
						$has_transferred_text = 1;
						++$transferred_ctr;
					}

					$result[ $field . '_published' ] = $field_published;
					$result[ $field . '_reviewed' ]  = $field_reviewed;

					$last_activity = '';
					if ( $field_published ) {
						$last_activity = 'transfer';
					} elseif ( $field_reviewed ) {
							$last_activity = 'review';
					} elseif ( $has_field_generated_text && wp_strip_all_tags( $raw_field_value ) !== wp_strip_all_tags( $raw_platform_value ) ) {
						$last_activity = 'generate';
					}

					$result[ $field . '_last_activity' ] = $last_activity;

					$extension_reviews = $api_results[ $product_id ][ $field ]['reviews'];

					$extension_reviews_output = array();
					if ( $extension_reviews ) {
						$extension_reviews_output = wtai_get_extension_review_popup_html( $product_id, $field, $extension_reviews );
					} else {
						$has_missing_extension_review = 1;
					}

					$result[ $field . '_extension_reviews_html' ] = $extension_reviews_output;
				}

				if ( $has_missing_extension_review ) {
					$extension_reviews_response = apply_filters( 'wtai_get_product_extension_review', array(), $product_id );

					if ( $extension_reviews_response && isset( $extension_reviews_response['reviews'] ) ) {
						$extension_reviews = $extension_reviews_response['reviews'];

						if ( $extension_reviews ) {
							foreach ( $fields as $field ) {
								$extension_reviews_output = wtai_get_extension_review_popup_html( $product_id, $field, $extension_reviews );

								$result[ $field . '_extension_reviews_html' ] = $extension_reviews_output;
							}
						}
					}
				}

				$result['product_last_activity'] = wtai_get_product_last_activity( $product_id );

				// Other product details.
				$result['wp_product_title']    = get_the_title( $product_id );
				$result['otherproductdetails'] = get_post_meta( $product_id, 'wtai_otherproductdetails', true );

				$product_attr = wtai_get_product_attr( $product_id );

				$product_custom_attr = $product_attr['attributes'];
				foreach ( $product_custom_attr as $key => $value ) {
					$product_attr[ $key ] = $value;
				}

				unset( $product_attr['attributes'] );

				// Sort product attr by key.
				uksort( $product_attr, 'strcasecmp' );

				$attributes = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );

				ob_start();
				foreach ( $product_attr as $product_attr_key => $product_attr_value ) {
					$key_input = strtolower( str_replace( ' ', '-', $product_attr_key ) );
					if ( 'attributes' === $product_attr_key ) {
						foreach ( $product_attr_value as $custom_attr ) {
							$key_input = 'attr-' . strtolower( str_replace( ' ', '-', $custom_attr['name'] ) );
							?>
								<li><input type="checkbox" class="wtai-attr-checkboxes" name="attribute[]" data-apiname="<?php echo esc_attr( $key_input ); ?>" <?php echo ( is_array( $attributes ) && in_array( $key_input, $attributes, true ) ) ? 'checked' : ''; ?> value="<?php echo esc_attr( wp_unslash( $key_input ) ); ?>" /><label class="wtai-details"><strong><?php echo is_array( $custom_attr['name'] ) ? wp_kses_post( implode( ', ', $custom_attr['name'] ) ) : wp_kses_post( $custom_attr['name'] ); ?></strong><br /><span class="other-details"><?php echo is_array( $custom_attr['options'] ) ? wp_kses_post( implode( ', ', $custom_attr['options'] ) ) : wp_kses_post( $custom_attr['options'] ); ?></span></label></li>
							<?php } ?>
						<?php
					} elseif ( ( is_array( $product_attr_value ) && ! empty( $product_attr_value['name'] ) ) ) {
						$key_input = 'attr-' . strtolower( str_replace( ' ', '-', $product_attr_value['name'] ) );
						?>
						<li><input type="checkbox" class="wtai-attr-checkboxes" name="attribute[]" data-apiname="<?php echo esc_attr( $key_input ); ?>" <?php echo ( is_array( $attributes ) && in_array( $key_input, $attributes, true ) ) ? 'checked' : ''; ?> value="<?php echo esc_attr( wp_unslash( $key_input ) ); ?>" /><label class="wtai-details"><strong><?php echo is_array( $product_attr_value['name'] ) ? wp_kses_post( implode( ', ', $product_attr_value['name'] ) ) : wp_kses_post( $product_attr_value['name'] ); ?></strong><br /><span class="other-details"><?php echo is_array( $product_attr_value['options'] ) ? wp_kses_post( implode( ', ', $product_attr_value['options'] ) ) : wp_kses_post( wp_strip_all_tags( $product_attr_value['options'] ) ); ?></span></label></li>
						<?php
					} else {
							$prod_attr_label = $product_attr_key;
						if ( 'stock status' === strtolower( $product_attr_key ) ) {
							$prod_attr_label = __( 'Stock status', 'writetext-ai' );
						} elseif ( 'weight' === strtolower( $product_attr_key ) ) {
							$prod_attr_label = __( 'Weight', 'writetext-ai' );
						} elseif ( 'price' === strtolower( $product_attr_key ) ) {
							$prod_attr_label = __( 'Price', 'writetext-ai' );
						}
						?>
							<li><input type="checkbox" class="wtai-attr-checkboxes" name="attribute[]" value="<?php echo esc_attr( wp_unslash( $key_input ) ); ?>" data-apiname="<?php echo esc_attr( $key_input ); ?>" <?php echo ( is_array( $attributes ) && in_array( $key_input, $attributes, true ) ) ? 'checked' : ''; ?>  /><label class="wtai-details"><strong><?php echo wp_kses_post( $prod_attr_label ); ?></strong><br /><span class="wtai-details"><?php echo wp_kses_post( wp_strip_all_tags( $product_attr_value ) ); ?></span></label></li>
					<?php } ?>
					<?php
				}

				// Get custom product fields.
				$product_custom_fields = wtai_get_product_custom_field_and_values_by_product_id( $product_id );
				if ( ! empty( $product_custom_fields ) ) {
					// Loop through custom fields.
					foreach ( $product_custom_fields as $custom_field => $custom_field_value ) {
						?>
							<li><input type="checkbox" class="wtai-attr-checkboxes" name="attribute[]" value="<?php echo esc_attr( wp_unslash( $custom_field ) ); ?>" data-apiname="<?php echo esc_attr( $custom_field ); ?>" <?php echo ( is_array( $attributes ) && in_array( $custom_field, $attributes, true ) ) ? 'checked' : ''; ?>  /><label class="wtai-details"><strong><?php echo wp_kses_post( $custom_field ); ?></strong><br /><span class="wtai-details"><?php echo wp_kses_post( wp_strip_all_tags( $custom_field_value ) ); ?></span></label></li>
						<?php
					}
				}

				$result['product_attr']   = ob_get_clean();
				$result['post_permalink'] = get_permalink( $product_id );

				/* translators: %1$s: date  %2$s time */
				$date_string = __( '%1$s at %2$s', 'writetext-ai' );

				if ( 'future' === $post->post_status ) { // Scheduled for publishing at a future date.
					/* translators: %s: datetime */
					$stamp = __( 'Scheduled for: %s', 'writetext-ai' );
				} elseif ( 'publish' === $post->post_status || 'private' === $post->post_status ) { // Already published.
					/* translators: %s: datetime */
					$stamp = __( 'Published on: %s', 'writetext-ai' );
				} elseif ( '0000-00-00 00:00:00' === $post->post_date_gmt ) { // Draft, 1 or more saves, no date specified.
					$stamp = __( 'Publish <b>immediately</b>', 'writetext-ai' );
				} elseif ( time() < strtotime( $post->post_date_gmt . ' +0000' ) ) { // Draft, 1 or more saves, future date specified.
					/* translators: %s: datetime */
					$stamp = __( 'Schedule for: %s', 'writetext-ai' );
				} else { // Draft, 1 or more saves, date specified.
					/* translators: %s: datetime */
					$stamp = __( 'Publish on: %s', 'writetext-ai' );
				}

				$date = sprintf(
					$date_string,
					date_i18n( $date_format, strtotime( $post->post_date ) ),
					date_i18n( $time_format, strtotime( $post->post_date ) )
				);

				$result['post_publish_date'] = sprintf( $stamp, '<b>' . $date . '</b>' );

				$result['post_publish_date2'] = sprintf(
					/* translators: %1$s: date, %2$s: time */
					__( '%1$s at %2$s', 'writetext-ai' ),
					get_the_date( $date_format, $product_id ),
					get_the_date( $time_format, $product_id )
				);

				// Added for autogrid update from edit.
				$time                    = get_post_meta( $product_id, 'wtai_generate_date', true );
				$result['generate_date'] = sprintf(
					/* translators: %1$s: date, %2$s: time */
					__( '%1$s at %2$s', 'writetext-ai' ),
					date_i18n( $date_format, $time ),
					date_i18n( $time_format, $time )
				);
				switch ( $post->post_status ) {
					case 'private':
						$result['post_status'] = __( 'Privately Published', 'writetext-ai' );
						break;
					case 'publish':
						$result['post_status'] = __( 'Published', 'writetext-ai' );
						break;
					case 'future':
						$result['post_status'] = __( 'Scheduled', 'writetext-ai' );
						break;
					case 'pending':
						$result['post_status'] = __( 'Pending Review', 'writetext-ai' );
						break;
					case 'draft':
					case 'auto-draft':
						$result['post_status'] = __( 'Draft', 'writetext-ai' );
						break;
				}

				$product_images = wtai_get_product_image( $product_id, true, true );

				// Get current api alt values.
				$api_alt_results = apply_filters( 'wtai_get_alt_text_for_images', array(), $product_id, $product_images, true );

				if ( $api_alt_results && $product_images ) {
					foreach ( $product_images as $alt_image_id ) {
						if ( isset( $api_alt_results[ $alt_image_id ] ) ) {
							$alt_field_published = 0;
							$alt_field_reviewed  = 0;
							if ( isset( $api_alt_results[ $alt_image_id ]['altText']['history'][0] ) ) {
								$alt_field_published = $api_alt_results[ $alt_image_id ]['altText']['history'][0]['publish'];
								$alt_field_reviewed  = $api_alt_results[ $alt_image_id ]['altText']['history'][0]['reviewed'];
							}

							++$generated_ctr;
							$has_generated_text       = 1;
							$has_field_generated_text = true;

							if ( $alt_field_reviewed ) {
								$has_reviewed_text = 1;
								++$reviewed_ctr;
							}

							if ( ! $alt_field_reviewed ) {
								$has_generated_not_reviewed_text = 1;
							}

							if ( $alt_field_published ) {
								$has_transferred_text = 1;
								++$transferred_ctr;
							}
						}
					}
				}

				$total_fields_to_compare = count( $fields ) + count( $product_images );

				$is_all_transferred = 0;
				if ( $total_fields_to_compare === $transferred_ctr ) {
					$is_all_transferred = 1;
				}

				$is_all_reviewed = 0;
				if ( $total_fields_to_compare === $reviewed_ctr ) {
					$is_all_reviewed = 1;
				}

				$is_all_generated_reviewed = 0;
				if ( $generated_ctr === $reviewed_ctr ) {
					$is_all_generated_reviewed = 1;
				}

				// Get preselected types.
				$wtai_preselected_types           = wtai_get_user_preselected_types();
				$result['wtai_preselected_types'] = $wtai_preselected_types;

				$result['has_generated_text']              = $has_generated_text;
				$result['has_reviewed_text']               = $has_reviewed_text;
				$result['is_all_reviewed']                 = $is_all_reviewed;
				$result['is_all_generated_reviewed']       = $is_all_generated_reviewed;
				$result['has_generated_not_reviewed_text'] = $has_generated_not_reviewed_text;
				$result['has_transferred_text']            = $has_transferred_text;
				$result['has_platform_text']               = $has_platform_text;
				$result['is_all_transferred']              = $is_all_transferred;

				$result['reference_product_list']        = array();
				$reference_product_list_parsed           = array();
				$result['reference_product_list_parsed'] = $reference_product_list_parsed;

				$reference_product_id = wtai_get_product_reference_id( $product_id );
				if ( $reference_product_id ) {
					$rp_value = get_the_title( $reference_product_id );
					$rp_value = html_entity_decode( $rp_value, ENT_COMPAT | ENT_HTML5, 'UTF-8' );

					$product_reference_id_data[] = array(
						'value' => $reference_product_id,
						'text'  => $rp_value . ' (#' . $reference_product_id . ')',
					);
				}

				$result['product_reference_id']      = $reference_product_id;
				$result['product_reference_id_data'] = $product_reference_id_data;

				$result['product_default_style'] = wtai_get_user_default_product_style();

				// Get user preference tones.
				$result['preference_tones']              = wtai_get_user_preference_tones();
				$result['preference_styles']             = wtai_get_user_preference_styles();
				$result['preference_audiences']          = wtai_get_user_preference_audiences();
				$result['preference_product_attributes'] = wtai_get_product_attribute_user_preference();

				$product_sku           = get_post_meta( $product_id, '_sku', true );
				$result['product_sku'] = $product_sku ? $product_sku : '';

				$max_keyword_char_length       = $global_rule_fields['maxKeywordLength'];
				$product_title                 = get_the_title( $product_id );
				$result['product_short_title'] = trim( substr( $product_title, 0, $max_keyword_char_length ) );

				$wtai_highlight_pronouns           = wtai_get_user_meta( get_current_user_id(), 'wtai_highlight_pronouns', true );
				$result['wtai_highlight_pronouns'] = $wtai_highlight_pronouns ? 1 : 0;

				$result['field_product_status'] = '(' . strtolower( wtai_get_product_wp_status( $product_id ) ) . ')';

				$hide_step_guide = 0;
				if ( wtai_get_hide_guidelines_user_preference() ) {
					$hide_step_guide = 1;
				}

				$result['hide_step_guide'] = $hide_step_guide;
				$result['api_results']     = $api_results;

				$result['is_premium'] = $is_premium ? '1' : '0';

				// Product image main attribute html.
				$main_image_product_html           = wtai_get_main_image( $product_id, $is_premium );
				$result['main_image_product_html'] = $main_image_product_html;

				// Product research attribute html.
				$product_research_attribute_html           = wtai_get_product_research_html();
				$result['product_research_attribute_html'] = $product_research_attribute_html;

				$result['product_images']    = $product_images;
				$result['product_has_image'] = $product_images ? '1' : '0';

				$alt_images_html           = wtai_product_alt_image_html( $product_id, $product_images, $api_alt_results );
				$result['alt_images_html'] = $alt_images_html;

				$result['available_credit_label'] = $available_credit_label;

				$product_edit_nonce           = wp_create_nonce( 'wtai-product-nonce' );
				$result['product_edit_nonce'] = $product_edit_nonce;

				$free_premium_popup_html           = wtai_get_fremium_popup_html();
				$result['free_premium_popup_html'] = $free_premium_popup_html;

				// GET product keyword info.
				$featured_image_id  = get_post_thumbnail_id( $product_id );
				$featured_image_url = '';
				if ( $featured_image_id ) {
					$featured_image_data = wp_get_attachment_image_src( $featured_image_id, array( 60, 60 ) );
					$featured_image_url  = $featured_image_data[0];
				} else {
					$featured_image_url = wc_placeholder_img_src();
				}

				$result['featured_image_url'] = $featured_image_url;
				$result['featured_image_id']  = $featured_image_id;

				$result['ad_banner_html'] = wtai_get_ad_banner_html();

				// Get additional prompt.
				$result['additional_prompt'] = wtai_get_additional_prompt( $product_id, 'product' );

				$product_description_length = array(
					'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' ),
					'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' ),
				);

				$product_excerpt_length = array(
					'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' ),
					'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' ),
				);

				$result['product_description_global_length'] = $product_description_length;
				$result['product_excerpt_global_length']     = $product_excerpt_length;

				$template_image_urls           = wtai_get_template_image_urls( $product_id, 'product', true, true );
				$result['template_image_urls'] = $template_image_urls;

				$banner_data                    = wtai_get_tier_banner_html( $account_credit_details );
				$result['v2_popup_banner_html'] = $banner_data['banner_html'];

				$template_option_list           = wtai_get_template_option_list( 'product' );
				$result['template_option_list'] = $template_option_list;

				$result['current_language'] = $current_language;
				$result['product_language'] = $product_language;
				$result['do_switch_back']   = $do_switch_back;

				// Training model options html.
				$training_models_options_output = wtai_get_training_model_options( array(), false, true );
				$training_model_options_html    = $training_models_options_output['options_html'];
				$training_models                = $training_models_options_output['training_models'];

				$has_training_model = 0;
				if ( $training_models && ! empty( $training_models ) ) {
					$has_training_model = 1;
					if ( $selected_field_training_models && ! empty( $selected_field_training_models ) ) {
						// Sort by date_updated descending.
						usort(
							$selected_field_training_models,
							function ( $a, $b ) {
								return $b['date_updated'] - $a['date_updated'];
							}
						);

						// Get the most recent training model id.
						$training_model_id = $selected_field_training_models[0]['model_id'];

						// Check if the training model id is in the list of training models.
						if ( ! in_array( $training_model_id, array_column( $training_models, 'id' ), true ) ) {
							$training_model_id = 0;
						}
					}
				} else {
					$training_model_id = 0;
				}

				$result['training_model_options_html']    = $training_model_options_html;
				$result['has_training_model']             = $has_training_model;
				$result['selected_field_training_models'] = $selected_field_training_models;
				$result['training_models']                = $training_models;

				// Training model id.
				$result['training_model_id'] = $training_model_id;

				$do_not_show_image_invalid_popup           = wtai_do_not_show_image_invalid_popup();
				$result['do_not_show_image_invalid_popup'] = $do_not_show_image_invalid_popup ? 1 : 0;

				$success = 1;

				if ( $do_switch_back ) {
					$current_language_code = wtai_get_language_code_from_locale( $current_language );
					if ( function_exists( 'pll_the_languages' ) ) {
						wtai_switch_polylang_language( $current_language_code );
					} elseif ( function_exists( 'icl_get_languages' ) ) {
						global $sitepress;
						$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $current_language_code );
					}
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'result'  => $result,
					'success' => $success,
					'message' => $message,
				)
			);

			unset( $result );
			unset( $api_results );
			unset( $success );
			unset( $message );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Product history callback.
	 */
	public function get_product_history_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$product_id     = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
				$page_size      = isset( $_POST['pageSize'] ) && is_numeric( $_POST['pageSize'] ) ? sanitize_text_field( wp_unslash( $_POST['pageSize'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$date_from      = isset( $_POST['date_from'] ) ? gmdate( 'Y-m-d', strtotime( sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) ) ) . 'T00:00:00Z' : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$date_to        = isset( $_POST['date_to'] ) ? gmdate( 'Y-m-d', strtotime( sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) ) ) . 'T23:59:59Z' : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$author         = isset( $_POST['author'] ) ? sanitize_text_field( wp_unslash( $_POST['author'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$continue_token = isset( $_POST['continue_token'] ) ? sanitize_text_field( wp_unslash( $_POST['continue_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$browser_offset = isset( $_POST['browsertime'] ) ? ( sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) * -1 ) * 60 : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$results    = array();
				$message    = '';
				$cont_token = '';
				$user_list  = array();
				$fields     = array();
				$filters    = array(
					'startDate' => '',
					'endDate'   => '',
					'userName'  => '',
				);
				if ( $page_size ) {
					$filters['pageSize'] = $page_size;
				}

				if ( $date_from ) {
					$filters['startDate'] = $date_from;
				}

				if ( $date_to ) {
					$filters['endDate'] = $date_to;
				}

				if ( $author ) {
					$filters['userName'] = $author;
				}

				if ( $continue_token ) {
					$filters['continuationToken'] = $continue_token;
				}

				$api_results = apply_filters( 'wtai_generate_history', '', $product_id, $filters, 'product' );
				if ( is_array( $api_results ) && ! empty( $api_results ) ) {
					$meta_keys_original = apply_filters( 'wtai_fields', array() );

					$meta_keys = apply_filters( 'wtai_fields', array() );
					$meta_keys = array_keys( $meta_keys );
					$meta_keys = array_map(
						function ( $meta_key ) {
							return apply_filters( 'wtai_field_conversion', trim( $meta_key ), 'product' );
						},
						$meta_keys
					);

					if ( isset( $api_results['continuationToken'] ) && $api_results['continuationToken'] ) {
						$cont_token = $api_results['continuationToken'];
					}

					if ( isset( $api_results['histories'] ) && ( is_array( $api_results['histories'] ) && ! empty( $api_results['histories'] ) ) ) {
						$date_format = get_option( 'date_format' );
						$time_format = get_option( 'time_format' );

						foreach ( $api_results['histories'] as $history ) {
							if ( ! in_array( $history['editor'], $user_list, true ) ) {
								$user_list[] = $history['editor'];
							}

							$is_automatic = $history['isAutomatic'];
							$is_automatic = boolval( $is_automatic );

							$field_type_raw       = $history['textType'];
							$field_type_converted = apply_filters( 'wtai_field_conversion', trim( $field_type_raw ), 'product' );
							$text_display         = $history['textTypeDisplay'];
							if ( $field_type_converted ) {
								$text_display = $meta_keys_original[ $field_type_converted ];
							}

							$api_content_value = html_entity_decode( $history['value'], ENT_QUOTES | ENT_HTML5 );

							// Trim newlines, spaces, and non-breaking spaces from the end.
							$api_content_value = wtai_render_template_text( $api_content_value, $field_type_converted );

							// Timezone convertion utc to browser time.
							$timezone_converted_timestamp = strtotime( get_date_from_gmt( $history['timestamp'], 'Y-m-d H:i:s' ) );
							$timekey                      = gmdate( 'Ymdhi', $timezone_converted_timestamp ) . '-' . md5( $history['actionDisplay'] );
							$result                       = array(
								'timestamp' => $history['timestamp'],
								'field'     => $text_display,
								'field_key' => $history['textType'],
								'value'     => $api_content_value,
							);
							if ( ! isset( $results[ $timekey ]['date'] ) ) {
								$results[ $timekey ]['date'] = sprintf(
									/* translators: %1$s: date, %2$s: time */
									__( '%1$s at %2$s', 'writetext-ai' ),
									date_i18n( $date_format, $timezone_converted_timestamp ),
									gmdate( $time_format, $timezone_converted_timestamp )
								);
							}

							if ( ! isset( $results[ $timekey ]['action_desc'] ) ) {
								$user_action_name = $history['name'];
								if ( ! $user_action_name ) {
									$user_action_name = $history['editor'];
								}

								$action_display = '';
								if ( 'Transferred,WordPress' === $history['action'] ) {
									if ( $is_automatic ) {
										$action_display = __( 'Auto-transferred to WooCommerce by', 'writetext-ai' ) . ' ' . $user_action_name;
									} else {
										$action_display = __( 'Transferred to WooCommerce by', 'writetext-ai' ) . ' ' . $user_action_name;
									}
								} elseif ( 'Reviewed' === $history['action'] ) {
									$action_display = __( 'Reviewed by', 'writetext-ai' ) . ' ' . $user_action_name;
								} elseif ( 'Update' === $history['action'] ) {
									$action_display = __( 'Saved by', 'writetext-ai' ) . ' ' . $user_action_name;
								} elseif ( 'Generate' === $history['action'] ) {
									if ( $is_automatic ) {
										$action_display = __( 'Auto-generated by', 'writetext-ai' ) . ' ' . $user_action_name;
									} else {
										$action_display = __( 'Generated by', 'writetext-ai' ) . ' ' . $user_action_name;
									}
								} elseif ( 'ForTransferring' === $history['action'] ) {
									$action_display = __( 'Queued for transfer to WooCommerce by', 'writetext-ai' ) . ' ' . $user_action_name;
								}

								$results[ $timekey ]['action_desc']    = $action_display;
								$results[ $timekey ]['history_action'] = $history['action'];
							}

							$results[ $timekey ]['values'][] = $result;

						}

						foreach ( $results as $timekey => $values ) {
							if ( count( $values['values'] ) > 1 ) {
								$new_list_values = array();
								$old_values      = $values['values'];
								foreach ( $meta_keys as $meta_key ) {
									foreach ( $old_values as $index_old => $old_value ) {
										if ( $old_value['field_key'] === $meta_key ) {
											$new_list_values[] = $old_values[ $index_old ];
											unset( $old_values[ $index_old ] );
										}
									}
								}

								if ( ! empty( $new_list_values ) ) {
									$results[ $timekey ]['values'] = $new_list_values;
								}
							}
						}
					}
				} else {
					$message = 'no_history';
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$has_results = $results ? 'yes' : 'no';

			echo wp_json_encode(
				array(
					'results'     => $results,
					'has_results' => $has_results,
					'user_list'   => $user_list,
					'message'     => $message,
					'cont_token'  => $cont_token,
					'filters'     => $filters,
				)
			);

			unset( $results );
			unset( $has_results );
			unset( $user_list );
			unset( $message );
			unset( $cont_token );
			unset( $filters );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Global history callback.
	 */
	public function get_global_history_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$page_size      = isset( $_POST['pageSize'] ) && is_numeric( $_POST['pageSize'] ) ? sanitize_text_field( wp_unslash( $_POST['pageSize'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$date_from      = isset( $_POST['date_from'] ) ? gmdate( 'Y-m-d', strtotime( sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) ) ) . 'T00:00:00Z' : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$date_to        = isset( $_POST['date_to'] ) ? gmdate( 'Y-m-d', strtotime( sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) ) ) . 'T23:59:59Z' : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$author         = isset( $_POST['author'] ) ? sanitize_text_field( wp_unslash( $_POST['author'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$continue_token = isset( $_POST['continue_token'] ) ? sanitize_text_field( wp_unslash( $_POST['continue_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$browser_offset = isset( $_POST['browsertime'] ) ? ( sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) * -1 ) * 60 : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$locale_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

				$language = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : $locale_language; // phpcs:ignore WordPress.Security.NonceVerification

				$results    = array();
				$message    = '';
				$cont_token = '';
				$user_list  = array();
				$fields     = array();
				$filters    = array(
					'startDate'      => '',
					'endDate'        => '',
					'userName'       => '',
					'force_language' => $language,
				);
				if ( $page_size ) {
					$filters['pageSize'] = $page_size;
				}

				if ( $date_from ) {
					$filters['startDate'] = $date_from;
				}

				if ( $date_to ) {
					$filters['endDate'] = $date_to;
				}

				if ( $author ) {
					$filters['userName'] = $author;
				}

				if ( $continue_token ) {
					$filters['continuationToken'] = $continue_token;
				}

				$api_results = apply_filters( 'wtai_generate_history', '', '', $filters, 'product' );

				if ( is_array( $api_results ) && ! empty( $api_results ) ) {
					$meta_keys_original = apply_filters( 'wtai_fields', array() );

					$meta_keys = apply_filters( 'wtai_fields', array() );
					$meta_keys = array_keys( $meta_keys );
					$meta_keys = array_map(
						function ( $meta_key ) {
							return apply_filters( 'wtai_field_conversion', trim( $meta_key ), 'product' );
						},
						$meta_keys
					);

					if ( isset( $api_results['continuationToken'] ) && $api_results['continuationToken'] ) {
						$cont_token = $api_results['continuationToken'];
					}

					if ( isset( $api_results['histories'] ) && ( is_array( $api_results['histories'] ) && ! empty( $api_results['histories'] ) ) ) {
						$date_format = get_option( 'date_format' );
						$time_format = get_option( 'time_format' );

						foreach ( $api_results['histories'] as $history ) {

							if ( ! in_array( $history['editor'], $user_list, true ) ) {
								$user_list[] = $history['editor'];
							}

							$is_automatic = $history['isAutomatic'];
							$is_automatic = boolval( $is_automatic );

							$field_type_raw       = $history['textType'];
							$field_type_converted = apply_filters( 'wtai_field_conversion', trim( $field_type_raw ), 'product' );
							$text_display         = $history['textTypeDisplay'];
							if ( $field_type_converted ) {
								$text_display = $meta_keys_original[ $field_type_converted ];
							}

							// Timezone convertion utc to browser time.
							$timezone_converted_timestamp = strtotime( get_date_from_gmt( $history['timestamp'], 'Y-m-d H:i:s' ) );
							$timekey                      = gmdate( 'Ymdhi', $timezone_converted_timestamp ) . '-' . md5( $history['actionDisplay'] ) . '-' . $history['recordId'];

							$api_content_value = html_entity_decode( $history['value'], ENT_QUOTES | ENT_HTML5 );

							// Trim newlines, spaces, and non-breaking spaces from the end.
							$api_content_value = wtai_render_template_text( $api_content_value, $field_type_converted );

							$result = array(
								'timestamp'            => $history['timestamp'],
								'timestamp_o'          => $history['timestamp'],
								'field'                => $text_display,
								'field_key'            => $history['textType'],
								'value'                => $api_content_value,
								'field_type_converted' => $field_type_converted,
							);
							if ( ! isset( $results[ $timekey ]['date'] ) ) {
								$results[ $timekey ]['date'] = sprintf(
									/* translators: %1$s: date, %2$s: time */
									__( '%1$s at %2$s', 'writetext-ai' ),
									date_i18n( $date_format, $timezone_converted_timestamp ),
									date_i18n( $time_format, $timezone_converted_timestamp )
								);
							}
							if ( ! isset( $results[ $timekey ]['recordId'] ) ) {
								$record_name = get_the_title( $history['recordId'] );
								if ( ! $record_name ) {
									$record_name = __( '-', 'writetext-ai' );
								}
								$results[ $timekey ]['product_id']          = $history['recordId'];
								$results[ $timekey ]['product_link']        = get_permalink( $history['recordId'] );
								$results[ $timekey ]['product_name']        = $record_name;
								$results[ $timekey ]['product_data_values'] = esc_attr( wtai_get_product_data_values( $history['recordId'] ) );
								$results[ $timekey ]['timestamp']           = get_date_from_gmt( $history['timestamp'], 'Y-m-d H:i:s' );
								$results[ $timekey ]['timestamp_o']         = $history['timestamp'];
							}

							$record_status = '';
							if ( $history['recordId'] ) {
								$record_status = get_post_status( $history['recordId'] );
								if ( ! $record_status ) {
									$record_status = 'trash';
								}
								$results[ $timekey ]['record_status'] = $record_status;
							}

							if ( ! isset( $results[ $timekey ]['action_desc'] ) ) {
								$user_action_name = $history['name'];
								if ( ! $user_action_name ) {
									$user_action_name = $history['editor'];
								}

								$action_display = '';
								if ( 'Transferred,WordPress' === $history['action'] ) {
									if ( $is_automatic ) {
										$action_display = __( 'Auto-transferred to WooCommerce by', 'writetext-ai' ) . ' ' . $user_action_name;
									} else {
										$action_display = __( 'Transferred to WooCommerce by', 'writetext-ai' ) . ' ' . $user_action_name;
									}
								} elseif ( 'Reviewed' === $history['action'] ) {
									$action_display = __( 'Reviewed by', 'writetext-ai' ) . ' ' . $user_action_name;
								} elseif ( 'Update' === $history['action'] ) {
									$action_display = __( 'Saved by', 'writetext-ai' ) . ' ' . $user_action_name;
								} elseif ( 'Generate' === $history['action'] ) {
									if ( $is_automatic ) {
										$action_display = __( 'Auto-generated by', 'writetext-ai' ) . ' ' . $user_action_name;
									} else {
										$action_display = __( 'Generated by', 'writetext-ai' ) . ' ' . $user_action_name;
									}
								} elseif ( 'ForTransferring' === $history['action'] ) {
									$action_display = __( 'Queued for transfer to WooCommerce by', 'writetext-ai' ) . ' ' . $user_action_name;
								}

								$results[ $timekey ]['action_desc']    = $action_display;
								$results[ $timekey ]['history_action'] = $history['action'];
							}

							$results[ $timekey ]['values'][] = $result;
						}

						foreach ( $results as $timekey => $values ) {
							if ( count( $values['values'] ) > 1 ) {
								$new_list_values = array();
								$old_values      = $values['values'];
								foreach ( $meta_keys as $meta_key ) {
									foreach ( $old_values as $index_old => $old_value ) {
										if ( $old_value['field_key'] === $meta_key ) {
											$new_list_values[] = $old_values[ $index_old ];
											unset( $old_values[ $index_old ] );
										}
									}
								}

								if ( ! empty( $new_list_values ) ) {
									$results[ $timekey ]['values'] = $new_list_values;
								}
							}
						}
					}
				} else {
					$message = 'no_history';
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$has_results = $results ? 'yes' : 'no';

			echo wp_json_encode(
				array(
					'results'     => $results,
					'has_results' => $has_results,
					'user_list'   => $user_list,
					'message'     => $message,
					'cont_token'  => $cont_token,
					'filters'     => $filters,
					'api_results' => $api_results,
				)
			);

			unset( $results );
			unset( $has_results );
			unset( $user_list );
			unset( $message );
			unset( $cont_token );
			unset( $filters );
			unset( $api_results );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get product attribute.
	 *
	 * @param bool $is_bulk_popup Is bulk popup.
	 */
	public function get_product_attribute( $is_bulk_popup = false ) {
		// Check if product attributes were updated only once.
		if ( 1 !== intval( get_option( 'wtai_product_attributes_initial_check_completed' ) ) ) {
			// Refresh product attributes once.
			wtai_get_distinct_product_attributes( true );

			update_option( 'wtai_product_attributes_initial_check_completed', 1 );
		}

		$product_attr          = wtai_get_product_attr();
		$product_attr_settings = get_option( 'wtai_installation_product_attr', array() );
		$i                     = 0;
		$product_info          = $product_attr;
		unset( $product_info['attributes'] );
		$product_attr = array_merge( $product_info, $product_attr['attributes'] );

		// Sort product attr by value but keep the key.
		asort( $product_attr );

		$featured_image_attr = array(
			'wtai-featured-product-image' => __( 'Product image', 'writetext-ai' ) . ' <span class="wtai-featured-image-sub" >' . __( '(Analyze image to generate more relevant text)', 'writetext-ai' ) . '</span>',
		);

		$product_research_attr = array(
			'wtai-product-research-enabled' => __( 'Product research', 'writetext-ai' ) . ' <span class="wtai-product-attribute-sub-text" >' . __( '(AI-powered research to improve writing accuracy)', 'writetext-ai' ) . '</span>',
		);

		$product_attr = $featured_image_attr + $product_research_attr + $product_attr;
		$product_attr = array_filter( $product_attr );
		$total        = count( $product_attr );
		$col          = round( $total / 2 );

		if ( $is_bulk_popup ) {
			$bulk_user_preference  = wtai_get_product_bulk_generate_user_preference();
			$product_attr_settings = $bulk_user_preference['product_attr'];
		}

		$product_research_enabled = wtai_get_product_research_user_preference();
		$product_research_checked = 'yes' === $product_research_enabled ? 'checked' : '';

		$include_featured_image_bool = wtai_get_generation_featured_image_user_preference();

		$html  = ' <div class="wtai-product-attr-container"> ';
		$html .= '<div class="wtai-product-attr-wrap">';

		foreach ( $product_attr as $id => $attr ) {
			$attr_item_class = '';

			$id       = sanitize_title( $id );
			$selected = ( is_array( $product_attr_settings ) && ! empty( $product_attr_settings ) && in_array( $id, $product_attr_settings, true ) ) ? 'checked' : '';

			if ( 'wtai-product-research-enabled' === $id ) {
				$selected = $product_research_checked;
			}

			if ( 'wtai-featured-product-image' === $id ) {
				$selected        = $include_featured_image_bool ? 'checked' : '';
				$attr_item_class = ' wtai-product-attr-wrap-product-image ';
			}

			$label_title = '';
			$label_class = '';
			if ( 'wtai-featured-product-image' === $id ) {
				$label_title = '<div class="wtai-featured-image-tooltip" >' . __( 'Note: Selecting the product image to be considered in generating text might result in a significantly longer time to complete your bulk generation, This is because we have to download and resize the image and then send it to the AI for analysis. The time it takes for this processing on a single product generation may be negligible, but it can add up when doing bulk generation for multiple products.', 'writetext-ai' ) . '</div>';
				$label_class = 'wtai-featured-product-image-label';
			}

			$custom_cb_class = '';
			if ( $is_bulk_popup && 'wtai-product-research-enabled' === $id ) {
				$custom_cb_class = 'wtai-product-research-enabled-bulk';
			}

			$html .= '<div class="wtai-product-attr-item wtai-product-attr-item-wc-product-attribute ' . esc_attr( $attr_item_class ) . '" ' . $selected . '>';
			$html .= '<label class="' . $label_class . '" title="' . esc_attr( $label_title ) . '" ><input type="checkbox" class="wtai-product-attr-cb ' . esc_attr( $custom_cb_class ) . '" value="' . esc_attr( $id ) . '" ' . $selected . ' />' . wp_unslash( $attr ) . '</label>';
			$html .= '</div>';

			++$i;
		}

		// Get custom product fields.
		$custom_fields = wtai_get_product_custom_fields();
		if ( ! empty( $custom_fields ) ) {
			// Loop through custom fields.
			foreach ( $custom_fields as $custom_field ) {
				$attr_item_class = '';

				$id          = $custom_field;
				$attr        = $custom_field;
				$selected    = ( is_array( $product_attr_settings ) && ! empty( $product_attr_settings ) && in_array( $id, $product_attr_settings, true ) ) ? 'checked' : '';
				$label_title = '';
				$label_class = '';

				$custom_cb_class = '';

				$html .= '<div class="wtai-product-attr-item wtai-product-attr-item-meta-keys ' . esc_attr( $attr_item_class ) . '" ' . $selected . '>';
				$html .= '<label class="' . $label_class . '" title="' . esc_attr( $label_title ) . '" ><input type="checkbox" class="wtai-product-attr-cb ' . esc_attr( $custom_cb_class ) . '" value="' . esc_attr( $id ) . '" ' . $selected . ' />' . wp_unslash( $attr ) . '</label>';
				$html .= '</div>';

				++$i;
			}
		}

		$html .= '</div>';
		$html .= '</div>';
		return $html;
	}

	/**
	 * Get product fields.
	 *
	 * @param bool   $consider_bulk_preference Consider bulk preference.
	 * @param string $user_preference_type User preference type.
	 * @param string $view_type View type.
	 * @param array  $template_option_list Template option list.
	 */
	public function get_product_fields( $consider_bulk_preference = false, $user_preference_type = '', $view_type = '', $template_option_list = array() ) {
		$fields = apply_filters( 'wtai_fields', array() );

		// Lets add alt text in the field list.
		$fields['alt_text'] = __( 'Image alt text', 'writetext-ai' );

		$user_text_fields = array();
		if ( 'generate' === $user_preference_type ) {
			$user_text_fields = wtai_get_bulk_generate_text_fields_user_preference();
		}
		$class_trigger = '';
		if ( 'transfer' === $user_preference_type ) {
			$user_text_fields = wtai_get_bulk_transfer_text_fields_user_preference();
			$class_trigger    = 'wtai-product-all-trigger transfer';
		}

		$custom_container_class     = '';
		$field_types_with_templates = array();
		if ( 'full_automation' === $view_type ) {
			$custom_container_class = 'wtai-product-textfields-with-template-container';

			$field_types_with_templates = wtai_get_all_field_types_with_templates();
		}

		if ( 'full_automation' === $view_type || 'generate' === $user_preference_type ) {
			$custom_container_class .= ' wtai-fields-with-template-container ';
		}

		$html = ' <div class="wtai-product-attr-container ' . $custom_container_class . '"> ';

		$i     = 0;
		$total = count( $fields );
		foreach ( $fields as $id => $attr ) {
			$id         = sanitize_title( $id );
			$column_key = $id;

			$checked = 'checked';
			if ( $consider_bulk_preference && $user_preference_type && ! in_array( $id, $user_text_fields, true ) ) {
				$checked = '';
			}

			if ( 0 === $i % 7 ) {
				$html .= '<div class="wtai-product-attr-wrap ' . $class_trigger . '">';
				if ( 'transfer' === $user_preference_type ) {
					$selected_all = count( $user_text_fields ) === count( $fields ) ? 'checked' : '';
					$html        .= '<div class="wtai-label-select-all-wrap"><label for="wtai-select-all-transfer"><input type="checkbox" name="wtai_select_all_transfer" id="wtai-select-all-transfer" class="wtai-product-cb-all" ' . esc_attr( $selected_all ) . ' />' . __( 'Select all', 'writetext-ai' ) . '</label></div>';
				}
			}

			$html_template_selection = '';
			if ( in_array( $column_key, $field_types_with_templates, true ) ) {
				$disabled = '';
				if ( $consider_bulk_preference && $user_preference_type && ! in_array( $column_key, $user_text_fields, true ) ) {
					$disabled = 'disabled';
				}

				ob_start();
				?>
				<div class="wtai-field-template-selection-bulk-wrapper wtai-field-template-selection-bulk-wrapper-full-automation" >
					<select id="wtai-field-template-selection-bulk-full-automation-<?php echo esc_attr( $column_key ); ?>" 
						<?php echo esc_attr( $disabled ); ?> 
						data-type="<?php echo esc_attr( $column_key ); ?>" 
						class="wtai-field-template-selection-bulk wtai-field-template-selection-bulk-<?php echo esc_attr( $column_key ); ?> wtai-field-template-selection-bulk-full-automation-<?php echo esc_attr( $column_key ); ?>" >

						<?php
						if ( isset( $template_option_list[ $column_key ] ) ) {
							echo wp_kses( $template_option_list[ $column_key ], wtai_kses_allowed_html() );
						}
						?>
					</select>
				</div>
				<?php
				$html_template_selection = ob_get_clean();
			}

			$html     .= '<div class="wtai-product-attr-item">';
				$html .= '<label><input type="checkbox" ' . $checked . ' class="wtai-product-attr-cb wtai-product-attr-cb-' . esc_attr( $id ) . '" value="' . esc_attr( $id ) . '" />' . wc_clean( wp_unslash( $attr ) ) . '</label>';
				$html .= $html_template_selection;
			$html     .= '</div>';

			if ( ( 7 - 1 === $i % 7 ) || ( 7 - 1 === $i ) || ( $total - 1 === $i ) ) {
				$html .= '</div>';
			}
			++$i;
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Add options.
	 */
	public function add_options() {
		// No options to add.
	}

	/**
	 * Record generate preselected types callback.
	 */
	public function record_generate_preselected_types_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$current_user_id = get_current_user_id();
		$is_ajax         = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$selected_types  = array();
		$success         = 0;
		$message         = '';
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$selected_types     = isset( $_POST['selectedTypes'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['selectedTypes'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$selected_image_ids = isset( $_POST['selectedImageIds'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['selectedImageIds'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$product_id         = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				if ( $selected_types ) {
					$selected_types = wtai_filter_empty_values( $selected_types );
				}

				$selected_image_ids = wtai_filter_empty_values( $selected_image_ids );

				if ( $selected_image_ids ) {
					$selected_types[] = 'image_alt_text';
				} else {
					// Search for the key of the value.
					$image_alt_text_key = array_search( 'image_alt_text', $selected_types, true );

					// Check if the value exists in the array.
					if ( false !== $image_alt_text_key ) {
						// Remove the element.
						unset( $selected_types[ $image_alt_text_key ] );
					}

					// Reset array keys if needed.
					$selected_types = array_values( $selected_types );
				}

				wtai_delete_user_meta( $current_user_id, 'wtai_preselected_types' );
				wtai_update_user_meta( $current_user_id, 'wtai_preselected_types', $selected_types );

				// Update selected image ids per user and product.
				wtai_update_image_alt_user_preference( $product_id, $selected_image_ids );

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}
		}

		echo wp_json_encode(
			array(
				'result'                 => '1',
				'wtai_preselected_types' => $selected_types,
				'current_user_id'        => $current_user_id,
				'success'                => $success,
				'message'                => $message,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Process user highlight callback.
	 */
	public function process_user_highlight_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$access  = 0;
		$success = 0;
		$message = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
				$current_user_id = get_current_user_id();
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['value'] ) ) {
					wtai_update_user_meta( $current_user_id, 'wtai_highlight', sanitize_text_field( wp_unslash( $_POST['value'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				} else {
					wtai_delete_user_meta( $current_user_id, 'wtai_highlight' );
				}
				$access = 1;
			}

			$success = 1;
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode(
			array(
				'access'  => $access,
				'success' => $success,
				'message' => $message,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Process user comparison callback.
	 */
	public function process_user_comparison_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$success = 0;
		$message = '';
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$current_user_id = get_current_user_id();
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['value'] ) ) {
					$cb_value = sanitize_text_field( wp_unslash( $_POST['value'] ) );  // phpcs:ignore WordPress.Security.NonceVerification

					wtai_update_user_meta( $current_user_id, 'wtai_comparison_cb', $cb_value );

					if ( 0 === intval( $cb_value ) ) {
						wtai_delete_user_meta( $current_user_id, 'wtai_comparison_category_cb' );
					}
				} else {
					wtai_delete_user_meta( $current_user_id, 'wtai_comparison_cb' );
					wtai_delete_user_meta( $current_user_id, 'wtai_comparison_category_cb' );
				}

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}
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

	/**
	 * Poll background jobs callback.
	 */
	public function poll_background_jobs_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		$current_user_id = get_current_user_id();

		$jobs = wtai_get_bulk_generate_jobs();

		$has_generate           = 0;
		$has_ongoing_generate   = 0;
		$has_transfer           = 0;
		$transfer_product_ids   = array();
		$transfer_completed_ids = array();
		$transfer_pending_ids   = array();
		$finished_product_ids   = array();

		$own_transfer_job = 0;
		foreach ( $jobs as $job ) {
			$user_id            = $job['user_id'];
			$request            = $job['request'];
			$product_ids        = $job['product_ids'];
			$request_job_status = $request['status'];

			$is_finished = false;
			if ( 'generate' === $job['type'] ) {
				$has_generate = 1;

				$bulk_completed = isset( $request['completedIds'] ) ? count( $request['completedIds'] ) : 0;
				$bulk_total     = (int) $request['total'];
				if ( 'Completed' === $request_job_status ) {
					$is_finished = true;
				} elseif ( $bulk_completed < $bulk_total ) {
						$has_ongoing_generate = 1;
				} else {
					$is_finished = true;
				}
			} elseif ( 'transfer' === $job['type'] ) {
				$has_transfer = 1;

				if ( $user_id === $current_user_id ) {
					$own_transfer_job = 1;
				}

				$product_ids   = $job['product_ids'];
				$completed_ids = $job['completed_ids'];
				if ( $completed_ids ) {
					$completed_ids = array_unique( $completed_ids );
				}

				$bulk_completed = count( $completed_ids );
				$bulk_total     = count( $product_ids );
				if ( $bulk_completed >= $bulk_total ) {
					$is_finished = true;
				}

				if ( $current_user_id === $user_id ) {
					if ( $product_ids ) {
						$transfer_product_ids = array_merge( $transfer_product_ids, $product_ids );
					}

					if ( $completed_ids ) {
						$transfer_completed_ids = array_merge( $transfer_completed_ids, $completed_ids );
					}
				}
			}

			if ( $is_finished ) {
				$finished_product_ids = array_merge( $finished_product_ids, $product_ids );
			}
		}

		if ( $transfer_product_ids ) {
			if ( $transfer_completed_ids ) {
				foreach ( $transfer_product_ids as $product_id ) {
					if ( ! in_array( $product_id, $transfer_completed_ids, true ) ) {
						$transfer_pending_ids[] = $product_id;
					}
				}
			} else {
				$transfer_pending_ids = $transfer_product_ids;
			}
		}

		$transfer_pending_ids = array_filter( $transfer_pending_ids );

		if ( $finished_product_ids ) {
			$pending_bulk_ids = wtai_get_all_pending_bulk_ids( $finished_product_ids );
		} else {
			$pending_bulk_ids = wtai_get_all_pending_bulk_ids( array(), true );
		}

		echo wp_json_encode(
			array(
				'bulk_jobs'              => $jobs,
				'has_generate'           => $has_generate,
				'has_ongoing_generate'   => $has_ongoing_generate,
				'has_transfer'           => $has_transfer,
				'own_transfer_job'       => $own_transfer_job,
				'transfer_product_ids'   => $transfer_product_ids,
				'transfer_completed_ids' => $transfer_completed_ids,
				'transfer_pending_ids'   => $transfer_pending_ids,
				'pending_bulk_ids'       => $pending_bulk_ids,
				'finished_product_ids'   => $finished_product_ids,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Process user bulk generate callback.
	 */
	public function process_user_bulk_generate_popup_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$access  = 0;
		$success = 0;
		$message = '';
		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
				$current_user_id = get_current_user_id();
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['value'] ) ) {
					wtai_update_user_meta( $current_user_id, 'wtai_bulk_generate_popup', sanitize_text_field( wp_unslash( $_POST['value'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				} else {
					wtai_delete_user_meta( $current_user_id, 'wtai_bulk_generate_popup' );
				}
				$access = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$success = 1;
		}

		echo wp_json_encode(
			array(
				'access'  => $access,
				'success' => $success,
				'message' => $message,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Get loader html markup.
	 */
	public function get_loader_html_temp_markup() {
		$user_id    = get_current_user_id();
		$user       = get_user_by( 'id', $user_id );
		$user_email = $user->user_email;

		ob_start();

		$button_class    = 'bulk-generate-cancel';
		$button          = __( 'Cancel', 'writetext-ai' );
		$request_id      = '';
		$show_more_class = '';
		?>
		<div class="wtai-loading-estimate-time-container wtai-loading-estimate-time-container-temp 
			wtai-loading-estimate-time-container-user-<?php echo esc_attr( $user_id ); ?> 
			wtai-loading-estimate-time-container-internal-{{WTAI_INTERNAL_ID}} 
			wtai-loading-estimate-time-container-generate wtai-ongoing " 
			data-product-ids="{{dataProductIDs}}" 
			data-is-own="yes" 
			data-user-id="<?php echo esc_attr( $user_id ); ?>" 
			data-request-id="<?php echo esc_attr( $request_id ); ?>"
		>
			<div class="wtai-loading-details-container wtai-d-flex wtai-ongoing">
				<div class="wtai-bulk-generate-check-ico-wrap">
					<span class="wtai-bulkgenerate-check-ico" ></span>
				</div>
				<div class="wtai-loading-header-details wtai-d-flex">
					<div class="wtai-bulk-generate-headline-txt-wrapper wtai-d-flex">
						<div class="wtai-loading-header-text">
							<span class="wtai-bulk-generate-headline-txt" >
								<span class="wtai-generate-headline-progress-txt"><?php echo wp_kses_post( __( 'Preparing for text generation...', 'writetext-ai' ) ); ?></span>
								<span class="wtai-estimated-time"></span>
							</span>							
						</div>
						<div class="wtai-loading-header-number">
							<span>
								<span class="wtai-loading-header-number-start">
									<?php echo wp_kses_post( __( '<span class="wtai-bulk-ko-processed-count">0</span> / <span class="wtai-bulk-ko-total-count" >{{endProductCount}}</span> processed ', 'writetext-ai' ) ); ?>
								</span>
								<span class="wtai-loading-header-number-end">
									<?php echo wp_kses_post( __( 'and <span class="wtai-bulk-ko-completed-count">0</span> successful', 'writetext-ai' ) ); ?>
								</span>
							</span>
							<span class="wtai-loading-header-number-failed">
							</span>
						</div>
					</div>

					<div class="wtai-bulk-generate-warning-text" >
						<span class="wtai-preparing-process-warning-text" >
							<span class="wtai-dark-text" ><?php echo wp_kses_post( __( 'The process is starting and may take a few minutes before you see activity.', 'writetext-ai' ) ); ?></span>
							<span><?php echo wp_kses_post( __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) ); ?></span>
						</span>
					</div>

					<span class="wtai-generate-username" ><?php echo wp_kses_post( $user_email ); ?></span>

					<div class="wtai-loading-loader-msg-wrapper">
						<div class="wtai-loading-loader-wrapper">
							<div class="wtai-main-loading" ></div>
						</div>
					</div>
				</div>
			</div>
			<div class="wtai-loading-actions-container" >
				<a href="#" data-request-id="<?php echo esc_attr( $request_id ); ?>" class="button action-bulk-generate <?php echo esc_attr( $button_class ); ?> disabled"><?php echo wp_kses_post( $button ); ?></a>
			</div>
		</div>

		<?php
		$generate_temp_html = ob_get_clean();

		// Get template for transfer.
		ob_start();
		$button_class = '';
		?>
		<div class="wtai-loading-estimate-time-container wtai-loading-estimate-time-container-temp 
			wtai-loading-estimate-time-container-user-<?php echo esc_attr( $user_id ); ?> wtai-loading-estimate-time-container-transfer wtai-ongoing" 
			data-product-ids="{{dataProductIDs}}" 
			data-is-own="yes" 
			data-user-id="<?php echo esc_attr( $user_id ); ?>" 
			data-user-email="{{userEmail}}" 
		>
			<div class="wtai-loading-details-container wtai-d-flex wtai-ongoing">
				<div class="wtai-bulk-generate-check-ico-wrap">
					<span class="wtai-bulkgenerate-check-ico" ></span>
				</div>
				<div class="wtai-loading-header-details wtai-d-flex">
					<div class="wtai-bulk-generate-headline-txt-wrapper wtai-d-flex">
						<div class="wtai-loading-header-text">
							<span class="wtai-bulk-generate-headline-txt" >
								<span class="wtai-generate-headline-progress-txt">{{progressText}}</span>
							</span>							
						</div>
						<div class="wtai-loading-header-number">
							<span>
								<span class="wtai-loading-header-number-start">
									<?php echo wp_kses_post( __( '<span class="wtai-bulk-ko-processed-count">{{startProductCount}}</span> / <span class="wtai-bulk-ko-total-count" >{{endProductCount}}</span> processed ', 'writetext-ai' ) ); ?>
								</span>
								<span class="wtai-loading-header-number-end">
									<?php echo wp_kses_post( __( 'and <span class="wtai-bulk-ko-completed-count">0</span> successful', 'writetext-ai' ) ); ?>
								</span>
							</span>
						</div>
					</div>

					<div class="wtai-bulk-transfer-warning-text wtai-bulk-transfer-warning-text-1" >
						<span class="wtai-preparing-process-warning-text" >
							<span class="wtai-dark-text" ><?php echo wp_kses_post( __( 'The process is starting and may take a few minutes before you see activity.', 'writetext-ai' ) ); ?></span>
							<span><?php echo wp_kses_post( __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) ); ?></span>
						</span>
					</div>

					<div class="wtai-bulk-transfer-warning-text wtai-bulk-transfer-warning-text-2" >
						<span class="wtai-preparing-process-warning-text" >
							<span><?php echo wp_kses_post( __( 'Keep this tab open and active to ensure uninterrupted transfer.', 'writetext-ai' ) ); ?></span>
							<span class="wtai-dark-text" ><?php echo wp_kses_post( __( 'The process will pause if the tab is closed or goes idle, and resume automatically when reopened or reactivated.', 'writetext-ai' ) ); ?></span>
						</span>
					</div>

					<span class="wtai-generate-username" ><?php echo wp_kses_post( $user_email ); ?></span>

					<div class="wtai-loading-loader-msg-wrapper">
						<div class="wtai-loading-loader-wrapper">
							<div class="wtai-main-loading " ></div>
						</div>
					</div>
				</div>
			</div>
			<div class="wtai-loading-actions-container" >
				<a href="#" class="button wtai-action-bulk-transfer-cancel" ><?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?></a>
				<a href="#" class="button wtai-action-bulk-transfer button-primary disabled" style="display: none;" ><?php echo wp_kses_post( __( 'OK', 'writetext-ai' ) ); ?></a>
			</div>
		</div>

		<?php
		$transfer_temp_html = ob_get_clean();

		ob_start();
		?>
		<div class="wtai-single-loading-header-details wtai-d-flex hidden">
			<div class="wtai-single-loading-header">
				<div class="wtai-single-wtai-loading-header-text"><?php echo wp_kses_post( __( 'Generating text... 8', 'writetext-ai' ) ); ?></div>
			
				<div class="wtai-loading-loader-wrapper">
					<div class="wtai-main-loading"></div>
				</div>
				<div class="wtai-single-wtai-loading-header-number">
					<span>{{startProductCount}} / {{endProductCount}}</span> <?php echo wp_kses_post( __( 'product/s', 'writetext-ai' ) ); ?>
				</div>
			</div>	
			<div class="wtai-single-loading-actions-show-wrap ">
				<a href="#" class="wtai-loading-actions-show-hide-cta wtai-show" data-type="show"><?php echo wp_kses_post( __( 'See more', 'writetext-ai' ) ); ?></a>
			</div>
		</div>
		<?php
		$single_generate_temp_html = ob_get_clean();

		ob_start();
		?>
		<div class="wtai-single-loading-header-details wtai-d-flex hidden">
			<div class="wtai-single-loading-header">
				<div class="wtai-single-wtai-loading-header-text"><?php echo wp_kses_post( __( 'Transferring text...', 'writetext-ai' ) ); ?></div>
			
				<div class="wtai-loading-loader-wrapper">
					<div class="wtai-main-loading"></div>
				</div>
				<div class="wtai-single-wtai-loading-header-number"><span>{{startProductCount}} / {{endProductCount}}</span> <?php echo wp_kses_post( __( 'product/s', 'writetext-ai' ) ); ?></div>
			</div>	
			<div class="wtai-single-loading-actions-show-wrap ">
				<a href="#" class="wtai-loading-actions-show-hide-cta wtai-show" data-type="show"><?php echo wp_kses_post( __( 'See more', 'writetext-ai' ) ); ?></a>
			</div>
		</div>
		<?php
		$single_transfer_temp_html = ob_get_clean();

		$show_less_class = '';

		ob_start();
		?>
		<div class="wtai-see-more-less-wrapper">
			<div class="wtai-loading-actions-show-wrap <?php echo esc_attr( $show_more_class ); ?>" >
				<a href="#" class="wtai-loading-actions-show-hide-cta wtai-show" data-type="show" ><?php echo wp_kses_post( __( 'See more', 'writetext-ai' ) ); ?></a>
			</div>
			<div class="wtai-loading-actions-hide-wrap <?php echo esc_attr( $show_less_class ); ?>" >
				<a href="#" class="wtai-loading-actions-show-hide-cta wtai-less" data-type="hide" ><?php echo wp_kses_post( __( 'See less', 'writetext-ai' ) ); ?></a>
			</div>
		</div>
		<?php
		$see_more_hide_html = ob_get_clean();

		$output = array(
			'generate_temp_html'        => $generate_temp_html,
			'transfer_temp_html'        => $transfer_temp_html,
			'single_generate_temp_html' => $single_generate_temp_html,
			'single_transfer_temp_html' => $single_transfer_temp_html,
			'see_more_hide_html'        => $see_more_hide_html,
		);

		return $output;
	}

	/**
	 * Bulk dismiss all.
	 */
	public function bulk_dismiss_all() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$success = 0;
			$message = '';
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$request_id  = isset( $_POST['requestID'] ) ? sanitize_text_field( wp_unslash( $_POST['requestID'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$request_ids = isset( $_POST['requestIDs'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['requestIDs'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

				// Clear all generations.
				if ( $request_ids ) {
					foreach ( $request_ids as $req_id ) {
						if ( $req_id ) {
							wtai_clear_user_bulk_generation( $req_id );
						}
					}
				}

				// Clear all transfers.
				wtai_clear_user_bulk_transfer();

				$disable_bulk_generate = 0;

				// Get updated list of jobs.
				$show_hidden = isset( $_POST['show_hidden'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['show_hidden'] ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$jobs        = wtai_get_bulk_generate_jobs();

				$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, $show_hidden );

				$all_pending_ids = array();
				if ( $html ) {
					$all_pending_ids = wtai_get_all_pending_bulk_ids( array(), true );
				}

				$html = $output['html'];

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success'               => $success,
					'html'                  => $html,
					'all_pending_ids'       => $all_pending_ids,
					'disable_bulk_generate' => $disable_bulk_generate,
					'message'               => $message,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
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
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$current_user_id = get_current_user_id();

				$fields = isset( $_POST['fields'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

				wtai_update_user_meta( $current_user_id, 'wtai_bulk_generate_text_field_user_preference', $fields );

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
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$current_user_id = get_current_user_id();

				$fields = isset( $_POST['fields'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

				wtai_update_user_meta( $current_user_id, 'wtai_bulk_transfer_text_field_user_preference', $fields );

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
	 * Save tones and styles user preference.
	 */
	public function save_tones_styles_option_user_preference() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$success                 = 0;
			$message                 = '';
			$tones                   = array();
			$styles                  = array();
			$custom_tone_cb          = '';
			$custom_tone_text        = '';
			$custom_style_cb         = '';
			$custom_style_text       = '';
			$custom_style_refprod    = '';
			$custom_style_refprodsel = '';
			$is_premium              = '';

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$current_user_id        = get_current_user_id();
				$account_credit_details = wtai_get_account_credit_details( false, 'save_tones_styles_option_user_preference' );
				$is_premium             = $account_credit_details['is_premium'];

				$tones = isset( $_POST['wtai_installation_tones'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['wtai_installation_tones'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$tones = wtai_filter_empty_values( $tones );

				wtai_update_user_meta( $current_user_id, 'wtai_tones_options_user_preference', $tones );

				$custom_tone_cb = isset( $_POST['customToneCb'] ) ? sanitize_text_field( wp_unslash( $_POST['customToneCb'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				wtai_update_user_meta( $current_user_id, 'wtai_tones_custom_user_preference', $custom_tone_cb );

				$custom_tone_text = isset( $_POST['customToneText'] ) ? sanitize_text_field( wp_unslash( $_POST['customToneText'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				if ( $is_premium ) {
					wtai_update_user_meta( $current_user_id, 'wtai_tones_custom_text_user_preference', $custom_tone_text );
				} elseif ( $tones ) {
					wtai_update_user_meta( $current_user_id, 'wtai_tones_custom_text_user_preference', '' );
				}

				$styles = isset( $_POST['wtai_installation_styles'] ) ? sanitize_text_field( wp_unslash( $_POST['wtai_installation_styles'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				wtai_update_user_meta( $current_user_id, 'wtai_styles_options_user_preference', $styles );

				$custom_style_cb = isset( $_POST['customStyleCb'] ) ? sanitize_text_field( wp_unslash( $_POST['customStyleCb'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				wtai_update_user_meta( $current_user_id, 'wtai_styles_custom_user_preference', $custom_style_cb );

				$custom_style_text = isset( $_POST['customStyleText'] ) ? sanitize_text_field( wp_unslash( $_POST['customStyleText'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				if ( $is_premium ) {
					wtai_update_user_meta( $current_user_id, 'wtai_styles_custom_text_user_preference', $custom_style_text );
				} elseif ( $styles ) {
					wtai_update_user_meta( $current_user_id, 'wtai_styles_custom_text_user_preference', '' );
				}

				// Save custom user defined audience.
				$audiences = isset( $_POST['audiences'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['audiences'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				wtai_update_user_meta( $current_user_id, 'wtai_audiences_options_user_preference', $audiences );

				$is_premium = $is_premium ? '1' : '0';

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success'               => $success,
					'tones'                 => $tones,
					'styles'                => $styles,
					'customToneCb'          => $custom_tone_cb,
					'customToneText'        => $custom_tone_text,
					'customStyleCb'         => $custom_style_cb,
					'customStyleText'       => $custom_style_text,
					'customStyleRefprod'    => $custom_style_refprod,
					'customStyleRefprodsel' => $custom_style_refprodsel,
					'is_premium'            => $is_premium,
					'message'               => $message,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Save product keyword location code.
	 */
	public function save_product_keyword_location_code() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$success = 0;
			$message = '';
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$product_id    = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$location_code = isset( $_POST['location_code'] ) ? sanitize_text_field( wp_unslash( $_POST['location_code'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				if ( $product_id && $location_code ) {
					update_post_meta( $product_id, 'wtai_keyword_location_code', $location_code );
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
	 * Resave last activity temp.
	 */
	public function resave_last_activity_temp() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_resave_last_activity_temp'] ) && 1 === $_GET['wtai_resave_last_activity_temp'] ) {
			$args             = array(
				'fields'         => 'ids',
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => -1,
			);
			$query_result     = new WP_Query( $args );
			$query_result_ids = $query_result->posts;
			if ( $query_result_ids ) {
				foreach ( $query_result_ids as $product_id ) {
					$generate_date      = get_post_meta( $product_id, 'wtai_generate_date', true );
					$transfer_date      = get_post_meta( $product_id, 'wtai_transfer_date', true );
					$last_activity_date = get_post_meta( $product_id, 'wtai_last_activity_date', true );
					$last_activity      = '';
					if ( '' === $last_activity_date ) {
						if ( $generate_date ) {
							$last_activity_date = gmdate( 'Y-m-d H:i:s', $generate_date );
							$last_activity      = 'generate';
						}

						if ( $transfer_date && $transfer_date > $generate_date ) {
							$last_activity_date = gmdate( 'Y-m-d H:i:s', $transfer_date );
							$last_activity      = 'transfer';
						}

						if ( $last_activity_date ) {
							update_post_meta( $product_id, 'wtai_last_activity_date', $last_activity_date );
							update_post_meta( $product_id, 'wtai_last_activity', $last_activity );
						}
					}
				}
			}

			die();
		}
	}

	/**
	 * Render admin footer.
	 */
	public function render_wtai_admin_footer() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) &&
			( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
			?>
			<style type="text/css" >
				#wpfooter {
					position: relative !important;
					display: none !important;
				}
			</style>
			<?php
			include_once WTAI_ABSPATH . 'templates/admin/footer.php';
		}
	}

	/**
	 * Search reference product.
	 */
	public function search_reference_product() {
		define( 'WTAI_DOING_AJAX', true );

		$reference_product_list_parsed = array();
		$total_count                   = 0;
		$max_page                      = 0;
		$excluded_in_search            = array();
		$user_reference_product_id     = 0;

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			$term                 = isset( $_POST['term'] ) ? (string) sanitize_text_field( wp_unslash( $_POST['term'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$product_id           = isset( $_POST['product_id'] ) ? (string) sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$per_page             = isset( $_POST['per_page'] ) ? (string) sanitize_text_field( wp_unslash( $_POST['per_page'] ) ) : 50; // phpcs:ignore WordPress.Security.NonceVerification
			$page                 = isset( $_POST['page'] ) ? (string) sanitize_text_field( wp_unslash( $_POST['page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
			$reference_product_id = isset( $_POST['reference_product_id'] ) ? (string) sanitize_text_field( wp_unslash( $_POST['reference_product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$bulk_generate        = isset( $_POST['bulk_generate'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['bulk_generate'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

			$excluded_in_search = array();
			if ( $product_id ) {
				$excluded_in_search[] = $product_id;
			}

			$products_output = wtai_get_reference_product_list( $excluded_in_search, $term, $per_page, $page );
			$products        = $products_output['products'];
			$total_count     = $products_output['total_count'];

			if ( 1 === intval( $bulk_generate ) ) {
				$bulk_user_preference = wtai_get_product_bulk_generate_user_preference();
				$reference_product_id = $bulk_user_preference['reference_product_id'];

				++$total_count;
			}

			// Parse results.
			$reference_product_list_parsed = array();

			$reference_product_index_key = '';

			if ( $reference_product_id ) {
				$rp_key = $reference_product_id;

				$rp_value = get_the_title( $rp_key );
				$rp_value = html_entity_decode( $rp_value, ENT_COMPAT | ENT_HTML5, 'UTF-8' );

				$rp_desc    = wtai_clean_up_html_string( get_the_content( $rp_key ) );
				$rp_excerpt = wtai_clean_up_html_string( get_the_excerpt( $rp_key ) );

				$rp_value_orig   = $rp_value;
				$rp_desc_orig    = $rp_desc;
				$rp_excerpt_orig = $rp_excerpt;

				$rp_desc = preg_replace( '/<([^>]*(<|$))/', '&lt;$1', $rp_desc );

				$rp_value   = html_entity_decode( $rp_value, ENT_COMPAT | ENT_HTML5, 'UTF-8' );
				$rp_desc    = html_entity_decode( wp_strip_all_tags( $rp_desc ), ENT_COMPAT | ENT_HTML5, 'UTF-8' );
				$rp_excerpt = html_entity_decode( wp_strip_all_tags( $rp_excerpt ), ENT_COMPAT | ENT_HTML5, 'UTF-8' );

				$description_char_length = mb_strlen( wp_strip_all_tags( $rp_desc ), 'UTF-8' );
				$excerpt_char_length     = mb_strlen( wp_strip_all_tags( $rp_excerpt ), 'UTF-8' );

				$description_word_count = wtai_word_count( wp_strip_all_tags( $rp_desc ) );
				$excerpt_word_count     = wtai_word_count( wp_strip_all_tags( $rp_excerpt ) );

				$description_char_length_for_credit = mb_strlen( $rp_desc_orig, 'UTF-8' );
				$excerpt_char_length_for_credit     = mb_strlen( $rp_excerpt_orig, 'UTF-8' );

				$rp_index = $rp_key . '-'
					. $description_char_length . '-'
					. $excerpt_char_length . '-'
					. $description_word_count . '-'
					. $excerpt_word_count . '-'
					. $description_char_length_for_credit . '-'
					. $excerpt_char_length_for_credit;

				$reference_product_index_key = $rp_index;

				$reference_product_list_parsed[] = array(
					'id'                                 => $rp_key,
					'value'                              => $rp_index,
					'text'                               => $rp_value . ' (#' . $rp_key . ')',
					'description'                        => $rp_desc,
					'rp_desc_orig'                       => $rp_desc_orig,
					'rp_excerpt_orig'                    => $rp_excerpt_orig,
					'excerpt'                            => $rp_excerpt,
					'description_char_length'            => $description_char_length,
					'excerpt_char_length'                => $excerpt_char_length,
					'description_word_count'             => $description_word_count,
					'excerpt_word_count'                 => $excerpt_word_count,
					'description_char_length_for_credit' => $description_char_length_for_credit,
					'excerpt_char_length_for_credit'     => $excerpt_char_length_for_credit,
				);
			}

			foreach ( $products as $rp_key => $rp_data ) {
				if ( $reference_product_id && $reference_product_id === $rp_key ) {
					--$total_count;
					continue;
				}

				$rp_value   = $rp_data['name'];
				$rp_desc    = $rp_data['description'];
				$rp_excerpt = $rp_data['excerpt'];

				$rp_value_orig   = $rp_value;
				$rp_desc_orig    = $rp_desc;
				$rp_excerpt_orig = $rp_excerpt;

				$rp_desc = preg_replace( '/<([^>]*(<|$))/', '&lt;$1', $rp_desc );

				$rp_value   = html_entity_decode( $rp_value, ENT_COMPAT | ENT_HTML5, 'UTF-8' );
				$rp_desc    = html_entity_decode( wp_strip_all_tags( $rp_desc ), ENT_COMPAT | ENT_HTML5, 'UTF-8' );
				$rp_excerpt = html_entity_decode( wp_strip_all_tags( $rp_excerpt ), ENT_COMPAT | ENT_HTML5, 'UTF-8' );

				$description_char_length = mb_strlen( wp_strip_all_tags( $rp_desc ), 'UTF-8' );
				$excerpt_char_length     = mb_strlen( wp_strip_all_tags( $rp_excerpt ), 'UTF-8' );

				$description_word_count = wtai_word_count( wp_strip_all_tags( $rp_desc ) );
				$excerpt_word_count     = wtai_word_count( wp_strip_all_tags( $rp_excerpt ) );

				$description_char_length_for_credit = mb_strlen( $rp_desc_orig, 'UTF-8' );
				$excerpt_char_length_for_credit     = mb_strlen( $rp_excerpt_orig, 'UTF-8' );

				$rp_index = $rp_key . '-'
					. $description_char_length . '-'
					. $excerpt_char_length . '-'
					. $description_word_count . '-'
					. $excerpt_word_count . '-'
					. $description_char_length_for_credit . '-'
					. $excerpt_char_length_for_credit;

				$reference_product_list_parsed[] = array(
					'id'                                 => $rp_key,
					'value'                              => $rp_index,
					'text'                               => $rp_value . ' (#' . $rp_key . ')',
					'description'                        => $rp_desc,
					'rp_desc_orig'                       => $rp_desc_orig,
					'rp_excerpt_orig'                    => $rp_excerpt_orig,
					'excerpt'                            => $rp_excerpt,
					'description_char_length'            => $description_char_length,
					'excerpt_char_length'                => $excerpt_char_length,
					'description_word_count'             => $description_word_count,
					'excerpt_word_count'                 => $excerpt_word_count,
					'description_char_length_for_credit' => $description_char_length_for_credit,
					'excerpt_char_length_for_credit'     => $excerpt_char_length_for_credit,
				);
			}

			$max_page = ceil( $total_count / $per_page );
		}

		wp_send_json(
			array(
				'products'                    => $reference_product_list_parsed,
				'total_count'                 => $total_count,
				'max_page'                    => $max_page,
				'excluded_in_search'          => $excluded_in_search,
				'reference_product_id'        => $reference_product_id,
				'reference_product_index_key' => $reference_product_index_key,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Get disallowed combinations.
	 *
	 * @param array $disallowed_combinations Disallowed combinations.
	 * @param bool  $force                     Force to get the data.
	 */
	public function get_disallowed_combinations( $disallowed_combinations = array(), $force = false ) {
		$disallowed_combinations = apply_filters( 'wtai_generate_text_filters', array(), 'disallowedCombinations', $force );

		return $disallowed_combinations;
	}

	/**
	 * Get formal and informal pronouns.
	 *
	 * @param array $formal_informal_pronouns Formal and informal pronouns.
	 * @param bool  $force                     Force to get the data.
	 */
	public function get_formal_informal_pronouns( $formal_informal_pronouns = array(), $force = false ) {
		$formal_informal_pronouns = apply_filters( 'wtai_generate_text_filters', array(), 'FormalLanguages', $force );

		return $formal_informal_pronouns;
	}

	/**
	 * Process user highlight pronouns callback.
	 */
	public function process_user_highlight_pronouns_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$access  = 0;
		$message = '';
		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
				$current_user_id = get_current_user_id();
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['value'] ) ) {
					wtai_update_user_meta( $current_user_id, 'wtai_highlight_pronouns', sanitize_text_field( wp_unslash( $_POST['value'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				} else {
					wtai_delete_user_meta( $current_user_id, 'wtai_highlight_pronouns' );
				}
				$access = 1;
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode(
			array(
				'access'  => $access,
				'message' => $message,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Record single product attribute preference callback.
	 */
	public function record_single_product_attribute_preference_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		$success = 0;
		$message = '';
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$product_attributes     = isset( $_POST['product_attributes'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['product_attributes'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$all_product_attributes = isset( $_POST['all_product_attributes'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['all_product_attributes'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$product_id             = isset( $_POST['product_id'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$current_user_id = get_current_user_id();

				if ( $product_id ) {
					$has_product_image = false;
					foreach ( $product_attributes as $key => $attr ) {
						if ( 'product-main-image' === $attr ) {
							unset( $product_attributes[ $key ] );

							$has_product_image = true;
						}
					}

					if ( $has_product_image ) {
						wtai_update_user_meta( $current_user_id, 'wtai_include_featured_image_in_generation', '1' );
					} else {
						$featured_image_id = get_post_thumbnail_id( $product_id );
						if ( $featured_image_id ) {
							wtai_update_user_meta( $current_user_id, 'wtai_include_featured_image_in_generation', '0' );
						}
					}

					if ( $product_attributes ) {
						$product_attributes = wtai_filter_empty_values( $product_attributes );
						$product_attributes = array_values( $product_attributes );
					}

					// Get the difference between all_product_attributes and product_attributes.
					$deleted_product_attributes = array_diff( $all_product_attributes, $product_attributes );

					// Remove "product-main-image" from the deleted_product_attributes array if it exists.
					$key_product_image_deleted = array_search( 'product-main-image', $deleted_product_attributes, true );
					if ( false !== $key_product_image_deleted ) {
						unset( $deleted_product_attributes[ $key_product_image_deleted ] );
					}

					wtai_update_product_attribute_user_preference( $product_attributes, $deleted_product_attributes );

					$success = 1;
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}
		}

		echo wp_json_encode(
			array(
				'success'                    => $success,
				'message'                    => $product_attributes,
				'deleted_product_attributes' => $deleted_product_attributes,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Process hide guide per user settings callback.
	 */
	public function process_wtai_user_hide_guidelines_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		$success = 0;
		$message = '';
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$current_user_id = get_current_user_id();

				$value = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				if ( $current_user_id ) {
					wtai_update_user_meta( $current_user_id, 'wtai_hide_guidelines', $value );

					$success = 1;
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}
		}

		echo wp_json_encode(
			array(
				'message'         => $message,
				'success'         => $success,
				'current_user_id' => $current_user_id,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Get country list.
	 */
	public function get_wtai_country_variables() {
		$site_localized_countries = wtai_get_site_localized_countries();

		$product_countries = apply_filters( 'wtai_keywordanalysis_location', array() );

		// Sort by value alphabetically.
		uasort(
			$product_countries,
			function ( $a, $b ) {
				return strnatcmp( $a['name'], $b['name'] );
			}
		);

		$product_countries_sorted = array();
		$product_country_options  = array();
		foreach ( $product_countries as $product_country_id => $product_country ) {
			$product_country['product_country_id'] = $product_country_id;

			$product_countries_sorted[] = $product_country;

			$product_country_options[] = array(
				'value' => $product_country['code'],
				'text'  => $product_country['name'],
			);
		}

		$default_locale = apply_filters( 'wtai_language_code', wtai_get_current_language_locale(), false );

		$default_locale_array = explode( '_', $default_locale );
		$default_country      = isset( $default_locale_array[1] ) ? $default_locale_array[1] : '';
		$lang                 = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.

		$is_multilingual_plugin_active = wtai_is_multilingual_plugin_active();

		// Autosave default country for non multilingual plugin.
		if ( $default_country && ! wtai_is_site_localized_countries_set() ) {
			wtai_set_country_per_language( $lang, $default_country );
			wtai_set_localized_country_enabled();

			$site_localized_countries = wtai_get_site_localized_countries();
		}

		$selected_count = 0;
		foreach ( $product_countries_sorted as $product_country ) {
			if ( $site_localized_countries ) {
				$selected = in_array( $product_country['code'], $site_localized_countries, true ) ? 'selected' : '';
			} else {
				$selected = strtolower( $product_country['code'] ) === strtolower( $default_country ) ? 'selected' : '';
			}

			if ( 'selected' === $selected ) {
				++$selected_count;

				$product_country_options_selected[] = array(
					'value' => $product_country['code'],
					'text'  => $product_country['name'],
				);
			}
		}

		$output = array(
			'product_country_options'          => $product_country_options,
			'product_country_options_selected' => $product_country_options_selected,
		);

		return $output;
	}

	/**
	 * Get country popup.
	 */
	public function get_wtai_country_selection_popup() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) ) {

			$site_localized_countries = wtai_get_site_localized_countries();

			$product_countries = apply_filters( 'wtai_keywordanalysis_location', array() );

			// Sort by value alphabetically.
			uasort(
				$product_countries,
				function ( $a, $b ) {
					return strnatcmp( $a['name'], $b['name'] );
				}
			);

			$product_countries_sorted = array();
			$product_country_options  = array();
			foreach ( $product_countries as $product_country_id => $product_country ) {
				$product_country['product_country_id'] = $product_country_id;

				$product_countries_sorted[] = $product_country;

				$product_country_options[] = array(
					'value' => $product_country['code'],
					'text'  => $product_country['name'],
				);
			}

			$site_locale       = wtai_get_current_language_locale();
			$site_locale_array = explode( '_', $site_locale );

			$default_locale = apply_filters( 'wtai_language_code', $site_locale, false );

			$default_locale_array = explode( '_', $default_locale );

			$default_lang    = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.
			$default_country = isset( $default_locale_array[1] ) ? $default_locale_array[1] : '';

			$current_language_locale = wtai_get_current_language_locale();

			$is_localized_country_set = wtai_is_site_localized_countries_set( $default_lang );

			$shown_class  = '';
			$allow_close  = true;
			$do_auto_save = true;
			if ( ( count( $site_locale_array ) <= 1 || count( $default_locale_array ) <= 1 ) && ! $is_localized_country_set && 'all' !== $default_lang ) {
				$shown_class  = ' wtai-shown ';
				$allow_close  = false;
				$do_auto_save = false;
			}

			if ( ! wtai_current_user_can( 'writeai_select_localized_country' ) || ! wtai_current_user_can( 'writeai_generate_text' ) ) {
				$shown_class = '';
				$allow_close = true;
			}

			if ( ! $is_localized_country_set ) {
				$shown_class  = ' wtai-shown ';
				$allow_close  = false;
				$do_auto_save = false;
			}

			// Autosave default country.
			$suggested_default_country = '';
			if ( $default_country && $do_auto_save ) {
				wtai_set_country_per_language( $default_lang, $default_country );
				wtai_set_localized_country_enabled(); // Set localized country custom selection.

				$site_localized_countries = wtai_get_site_localized_countries();
			} else {
				$suggested_default_locale       = wtai_match_language_locale( $default_lang );
				$suggested_default_locale_array = explode( '_', $suggested_default_locale );
				$suggested_default_country      = isset( $suggested_default_locale_array[1] ) ? $suggested_default_locale_array[1] : '';
			}

			$wtai_nonce = wp_create_nonce( 'wtai-country-nonce' );
			?>
			<div class="wtai-country-selection-popup-overlay <?php echo esc_attr( $shown_class ); ?> <?php echo $allow_close ? esc_attr( 'wtai-close-on-click' ) : ''; ?>" ></div>
			<div class="wtai-country-selection-popup-wrap wtai-loader-generate <?php echo esc_attr( $shown_class ); ?>" >
				<div class="wtai-country-selection-content-popup-wrap">
					<div class="wtai-country-selection-header" >
						<h2>
							<?php echo wp_kses_post( __( 'Select your target country', 'writetext-ai' ) ); ?>
						</h2>

						<div class="wtai-country-selection-description">
							<?php echo wp_kses_post( __( 'WriteText.ai will attempt to localize the generated text for your selected country.', 'writetext-ai' ) ); ?>

							<?php if ( $allow_close ) { ?>
								<div class="wtai-notice wtai-notice-warning wtai-country-selection-warning-notice-wrapper" >
									<div class="wtai-country-selection-warning-wrapper" >
										<?php echo wp_kses_post( __( 'If you change the country, the existing generated text, history, and saved keywords linked to this language will no longer be visible. This data is specific to each language–country combination.', 'writetext-ai' ) ); ?>
									</div>
								</div>
							<?php } ?>	
						</div>

						<?php if ( $allow_close ) { ?>
							<div class="wtai-country-selection-close" >
								<span class="dashicons dashicons-no-alt"></span>
							</div>
						<?php } ?>
					</div>

					<div class="wtai-country-selection-dropdown-container-wrap" >
						<div class="wtai-country-selection-dropdown-inner-wrap" >
							<label class="wtai-country-selection-dropdown-label" >
								<?php echo wp_kses_post( __( 'Country', 'writetext-ai' ) ); ?>
							</label>

							<div class="wtai-country-selection-single-dropdown-wrap" >
								<select id="wtai-country-single-dropdown" class="wtai-country-single-dropdown" >
									<?php
									$selected_count = 0;
									foreach ( $product_countries_sorted as $product_country ) {
										if ( $site_localized_countries ) {
											$selected = in_array( $product_country['code'], $site_localized_countries, true ) ? 'selected' : '';
										} elseif ( $suggested_default_country ) {
											$selected = strtolower( $product_country['code'] ) === strtolower( $suggested_default_country ) ? 'selected' : '';
										} else {
											$selected = strtolower( $product_country['code'] ) === strtolower( $default_country ) ? 'selected' : '';
										}

										if ( 'selected' === $selected ) {
											++$selected_count;

											$product_country_options_selected[] = array(
												'value' => $product_country['code'],
												'text'  => $product_country['name'],
											);
										}
										?>
										<option value="<?php echo esc_attr( $product_country['code'] ); ?>" <?php echo esc_attr( $selected ); ?> >
											<?php echo wp_kses_post( $product_country['name'] ); ?>
										</option>
										<?php
									}
									?>
								</select>
							</div>
						</div>
					</div>
					<div class="wtai-country-selection-cta-wrap" >
						<?php
						$disabled_save_state = '';
						if ( ! wtai_current_user_can( 'writeai_select_localized_country' ) || ! wtai_current_user_can( 'writeai_generate_text' ) ) {
							$disabled_save_state = ' disabled ';
						}
						?>
						<input type="button" class="wtai-country-selection-cta button-primary" <?php echo esc_attr( $disabled_save_state ); ?> value="<?php echo wp_kses_post( __( 'Save', 'writetext-ai' ) ); ?>" />
					</div>
				</div>

				<input type="hidden" id="wtai-country-nonce" value="<?php echo esc_attr( $wtai_nonce ); ?>" />
			</div>
			<?php
		}
	}

	/**
	 * Save localized countries AJAX
	 */
	public function save_localized_countries() {
		define( 'WTAI_DOING_AJAX', true );

		$message = '';
		$success = 0;

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-country-nonce' ) ) {
			$country = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

			$default_locale       = apply_filters( 'wtai_language_code', get_locale() );
			$default_locale_array = explode( '_', $default_locale );
			$lang                 = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.

			wtai_set_country_per_language( $lang, $country );

			wtai_set_localized_country_enabled(); // Set localized country custom selection.

			$web_token = apply_filters( 'wtai_web_token', '' );

			apply_filters( 'wtai_register_site_domains', array(), array(), $web_token );

			$success = 1;
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode(
			array(
				'success' => $success,
				'message' => $message,
				'country' => $country,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Reset user preference
	 */
	public function wtai_reset_user_preferences() {
		define( 'WTAI_DOING_AJAX', true );

		$current_user_id = get_current_user_id();

		$success                    = 0;
		$message                    = '';
		$default_style              = '';
		$default_tones              = '';
		$default_audiences          = '';
		$default_product_attributes = '';
		$description_min_default    = '';
		$description_max_default    = '';
		$excerpt_min_default        = '';
		$excerpt_max_default        = '';
		$check_featured_image       = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

			$default_style            = apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
			$tones_array              = apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
			$audiences_array          = apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );
			$product_attributes_array = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );
			$description_min_default  = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' );
			$description_max_default  = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' );
			$excerpt_min_default      = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' );
			$excerpt_max_default      = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' );

			$default_tones = '';
			if ( ! empty( $tones_array ) ) {
				$default_tones = implode( ',', $tones_array );
			}

			$default_audiences = '';
			if ( ! empty( $audiences_array ) ) {
				$default_audiences = implode( ',', $audiences_array );
			}

			$default_product_attributes = '';
			$check_featured_image       = '0';
			if ( ! empty( $product_attributes_array ) ) {
				$default_product_attributes = implode( ',', $product_attributes_array );

				$featured_image_key = array_search( 'wtai-featured-product-image', $product_attributes_array ); // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
				if ( false !== $featured_image_key ) {
					$check_featured_image = '1';
				}
			}

			// Update the product research enabled.
			$product_research_enabled = apply_filters( 'wtai_global_settings', 'wtai_enable_product_research' );
			wtai_set_product_research_user_preference( $product_research_enabled );

			if ( $current_user_id ) {
				wtai_update_user_meta( $current_user_id, 'wtai_tones_options_user_preference', $tones_array );
				wtai_update_user_meta( $current_user_id, 'wtai_tones_custom_user_preference', '' );
				wtai_update_user_meta( $current_user_id, 'wtai_tones_custom_text_user_preference', '' );
				wtai_update_user_meta( $current_user_id, 'wtai_styles_options_user_preference', $default_style );
				wtai_update_user_meta( $current_user_id, 'wtai_styles_custom_user_preference', '' );
				wtai_update_user_meta( $current_user_id, 'wtai_styles_custom_text_user_preference', '' );
				wtai_update_user_meta( $current_user_id, 'wtai_audiences_options_user_preference', $audiences_array );

				if ( 'category' === $record_type ) {
					wtai_update_user_meta( $current_user_id, 'wtai_keyword_search_intents_category', '' );
					wtai_update_user_meta( $current_user_id, 'wtai_category_image_checked_status', '0' );
				} else {
					wtai_update_user_meta( $current_user_id, 'wtai_include_featured_image_in_generation', $check_featured_image );
					wtai_update_user_meta( $current_user_id, 'wtai_keyword_search_intents', '' );
				}
			}

			$success = 1;
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
			$success = 0;
		}

		echo wp_json_encode(
			array(
				'success'                    => $success,
				'message'                    => $message,
				'default_style'              => $default_style,
				'default_tones'              => $default_tones,
				'default_audiences'          => $default_audiences,
				'default_product_attributes' => $default_product_attributes,
				'default_desc_min'           => $description_min_default,
				'default_desc_max'           => $description_max_default,
				'default_excerpt_min'        => $excerpt_min_default,
				'default_excerpt_max'        => $excerpt_max_default,
				'check_featured_image'       => $check_featured_image,
				'product_research_enabled'   => $product_research_enabled,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Get the restore global settings completed popup modal
	 */
	public function get_restore_global_setting_completed_popup() {
		?>
		<div id="wtai-restore-global-setting-completed" class="wtai-loader-generate" >
			<div class="wtai-loading-restore-global-setting-container wtai-d-flex">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-loading-header-details"><span><?php echo wp_kses_post( __( 'Global settings restored', 'writetext-ai' ) ); ?></span></div>
						<div class="wtai-loading-button-action"><span><?php echo wp_kses_post( __( 'OK', 'writetext-ai' ) ); ?></span></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get premium popup modal
	 */
	public function get_premium_modal() {
		include_once WTAI_ABSPATH . 'templates/admin/metabox/premium-modal.php';
	}

	/**
	 * Save product reference by user.
	 */
	public function tag_extension_review_as_done() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$success = 0;
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$review_ids = isset( $_POST['review_ids'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['review_ids'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$field_type = isset( $_POST['field_type'] ) ? sanitize_text_field( wp_unslash( $_POST['field_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$product_id = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$results = array();
				if ( $review_ids && $field_type && $product_id ) {
					$results = apply_filters( 'wtai_save_product_extension_review', array(), $review_ids, $product_id, array( $field_type ) );
				}

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'message' => $message,
					'success' => $success,
					'results' => $results,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Preprocess ajax image before using them ini generation.
	 */
	public function preprocess_images() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$success       = 0;
		$total_batches = 0;
		$message       = '';
		if ( $is_ajax ) {
			$current_user_id = get_current_user_id();

			$alt_image_ids = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$batch_no = isset( $_POST['batch_no'] ) ? sanitize_text_field( wp_unslash( $_POST['batch_no'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
				$batch_no = intval( $batch_no );

				$max_batch_items = 10;

				$upload_type = isset( $_POST['upload_type'] ) ? sanitize_text_field( wp_unslash( $_POST['upload_type'] ) ) : 'bulk'; // phpcs:ignore WordPress.Security.NonceVerification				

				$product_ids            = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$include_featured_image = isset( $_POST['includeFeaturedImage'] ) ? sanitize_text_field( wp_unslash( $_POST['includeFeaturedImage'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$browsertime            = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$has_normal_field_type  = isset( $_POST['has_normal_field_type'] ) ? sanitize_text_field( wp_unslash( $_POST['has_normal_field_type'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$is_doing_ko_analysis   = isset( $_POST['isDoingKOAnalysis'] ) ? sanitize_text_field( wp_unslash( $_POST['isDoingKOAnalysis'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$is_doing_ko_analysis   = intval( $is_doing_ko_analysis );
				$is_images_checked      = isset( $_POST['isImagesChecked'] ) ? sanitize_text_field( wp_unslash( $_POST['isImagesChecked'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$is_images_checked      = intval( $is_images_checked );

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['altimages'] ) && 1 === intval( $batch_no ) ) {
					$alt_image_ids = ( false !== strpos( sanitize_text_field( wp_unslash( $_POST['altimages'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['altimages'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['altimages'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				$product_ids_array    = array();
				$image_ids_to_process = array();
				if ( 1 === intval( $include_featured_image ) ) {
					$product_ids_array = ( false !== strpos( $product_ids, ',' ) ) ? explode( ',', $product_ids ) : array( $product_ids );

					foreach ( $product_ids_array as $product_id ) {
						$featured_image_id = get_post_thumbnail_id( $product_id );
						if ( $featured_image_id ) {
							$image_ids_to_process[] = $featured_image_id;
						}
					}
				}

				$product_ids_array = ( false !== strpos( $product_ids, ',' ) ) ? explode( ',', $product_ids ) : array( $product_ids );

				foreach ( $product_ids_array as $product_id ) {
					$current_alt_image_ids = wtai_get_product_image( $product_id );
					foreach ( $current_alt_image_ids as $image_id ) {
						foreach ( $alt_image_ids as $ai_inner_alt_id ) {
							if ( intval( $ai_inner_alt_id ) === intval( $image_id ) ) {
								// Lets check if the image is deleted.
								$attachment_metadata = wp_get_attachment_metadata( $image_id );

								if ( $attachment_metadata ) {
									$image_ids_to_process[] = $image_id;
								}

								break;
							}
						}
					}
				}

				if ( 1 === $batch_no ) {
					wtai_delete_user_meta( $current_user_id, 'wtai_upload_alt_image_ids_' . $upload_type );
					wtai_delete_user_meta( $current_user_id, 'wtai_upload_error_alt_image_ids_' . $upload_type );
					wtai_delete_user_meta( $current_user_id, 'wtai_processed_alt_image_ids_' . $upload_type );
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( 1 === intval( $batch_no ) ) {
					$image_ids_to_process = array_unique( $image_ids_to_process );
					$image_ids_to_process = array_values( $image_ids_to_process );

					wtai_update_user_meta( $current_user_id, 'wtai_upload_alt_image_ids_' . $upload_type, $image_ids_to_process );
				} else {
					$image_ids_to_process = wtai_get_user_meta( $current_user_id, 'wtai_upload_alt_image_ids_' . $upload_type );

					$image_ids_to_process = array_unique( $image_ids_to_process );
					$image_ids_to_process = array_values( $image_ids_to_process );
				}

				$all_alt_image_ids = $image_ids_to_process;

				// Get total batches.
				$total_batches = ceil( count( $image_ids_to_process ) / $max_batch_items );

				// Get alt image error ids.
				$alt_image_error_ids = wtai_get_user_meta( $current_user_id, 'wtai_upload_error_alt_image_ids_' . $upload_type );
				if ( ! $alt_image_error_ids ) {
					$alt_image_error_ids = array();
				}

				// Get alt image ids from the batch no.
				$image_ids_to_process = array_slice( $image_ids_to_process, ( $batch_no - 1 ) * $max_batch_items, $max_batch_items );

				if ( defined( 'WTAI_MAX_BULK_PRODUCTS_PER_QUEUE' ) && count( $product_ids_array ) > WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ) {
					echo wp_json_encode(
						array(
							/* translators: %s: Maximum number of products. */
							'message'              => sprintf( __( 'The maximum limit for bulk generation is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
							'success'              => 0,
							'results'              => array(),
							'success_ids'          => array(),
							'error_process'        => array(),
							'error_alt_images'     => array(),
							'error_message'        => '',
							'image_ids_to_process' => array(),
							'alt_image_error_ids'  => $alt_image_error_ids,
							'total_batches'        => $total_batches,
						)
					);

					// Clean up and properly terminate.
					wtai_cleanup_memory_after_ajax();

					wp_die(); // Better than exit.
				}

				$results                = array();
				$error_process          = array();
				$error_images           = array();
				$error_alt_images       = array();
				$error_message          = '';
				$image_api_result_array = array();
				$image_error_data_array = array();
				if ( $image_ids_to_process ) {
					foreach ( $image_ids_to_process as $image_id ) {
						$image_url = wp_get_attachment_url( $image_id );

						// Make sure the image is uploaded in the API.
						$image_api_data = wtai_get_image_for_api_generation( $product_ids, $image_id, $browser_time, false );

						$image_api_result_array[] = $image_api_data;

						if ( isset( $image_api_data['error'] ) ) {
							$image_error_id = sanitize_title( $image_api_data['error'] );

							$image_error_data_array[ $image_error_id ] = $image_api_data['error'];

							$image_url      = wp_get_attachment_url( $image_id );
							$image_filename = basename( $image_url );

							$error_process[ $image_error_id ][ $image_id ] = array(
								'image_id'       => $image_id,
								'image_url'      => $image_url,
								'image_filename' => $image_filename,
							);

							$alt_image_error_ids[] = $image_id;
						} else {
							$results[ $image_id ] = $image_api_data;
						}
					}

					// Refetch error images.
					if ( $alt_image_error_ids ) {
						foreach ( $alt_image_error_ids as $alt_image_id ) {
							$image_api_data = wtai_get_image_for_api_generation( $product_ids, $alt_image_id, $browser_time, false );

							if ( isset( $image_api_data['error'] ) ) {
								$image_error_id = sanitize_title( $image_api_data['error'] );

								$image_error_data_array[ $image_error_id ] = $image_api_data['error'];

								$image_url      = wp_get_attachment_url( $alt_image_id );
								$image_filename = basename( $image_url );

								$error_process[ $image_error_id ][ $alt_image_id ] = array(
									'image_id'       => $alt_image_id,
									'image_url'      => $image_url,
									'image_filename' => $image_filename,
								);
							}
						}
					}

					if ( $image_error_data_array ) {

						ob_start();
						?>
						<div class="wtai-error-header-wrap" >
							<div class="wtai-error-header" >
								<?php echo wp_kses_post( __( 'Some images could not be processed:', 'writetext-ai' ) ); ?>
							</div>
							<div class="wtai-error-description">
								<?php
								if ( ! $results && ! $has_normal_field_type ) {
									echo wp_kses_post( __( 'Please upload a different image and try again.', 'writetext-ai' ) );
								} elseif ( $is_doing_ko_analysis ) {
										echo wp_kses_post( __( 'You can proceed with Keyword analysis without the invalid product image being taken into consideration, or cancel and upload a different image to try again.', 'writetext-ai' ) );
								} else {
									echo wp_kses_post( __( 'You can proceed with text generation without the invalid image(s) being taken into consideration, or cancel and upload a different image to try again.', 'writetext-ai' ) );
								}
								?>
							</div>
						</div>

						<?php
						foreach ( $image_error_data_array as $image_error_id => $image_error_data ) {
							?>
							<div class="wtai-error-thumbnail-header-wrap" >
								<?php echo wp_kses_post( $image_error_data ); ?>
							</div>

							<div class="wtai-error-thumbnail-wrap" >
								<div class="wtai-error-thumbnail-item" >
								<?php
									$img_error_ctr = 0;
								foreach ( $error_process[ $image_error_id ] as $alt_image_data ) {
									if ( $img_error_ctr >= 10 ) {
										break;
									}

									$alt_image_id       = $alt_image_data['image_id'];
									$gallery_image_data = wp_get_attachment_image_src( $alt_image_id, 'thumbnail' );
									$product_thumbnail  = $gallery_image_data[0];
									$image_url          = $alt_image_data['image_url'];
									$image_filename     = $alt_image_data['image_filename'];
									?>
										<div class="wtai-error-thumbnail" data-image-id="<?php echo esc_attr( $alt_image_id ); ?>" >
											<a href="<?php echo esc_url( $image_url ); ?>" target="_blank" ><img src="<?php echo esc_attr( $product_thumbnail ); ?>" title="<?php echo esc_attr( $image_filename ); ?>" /></a>
										</div>
										<?php

										++$img_error_ctr;
								}
								?>
								</div>
							</div>
							<?php
						}
						?>
						
						<?php
						$error_message = ob_get_clean();

						// Save alt image error ids.
						wtai_update_user_meta( $current_user_id, 'wtai_upload_error_alt_image_ids_' . $upload_type, $alt_image_error_ids );
					}
				}

				// Get success alt image ids.
				$success_alt_image_ids = array_diff( $all_alt_image_ids, $alt_image_error_ids );
				$success_alt_image_ids = array_values( array_unique( array_filter( $success_alt_image_ids ) ) );

				$success = 1;
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$success_ids = is_array( $results ) ? array_keys( $results ) : array();

			if ( $alt_image_error_ids && is_array( $alt_image_error_ids ) ) {
				$alt_image_error_ids = array_values( array_unique( array_filter( $alt_image_error_ids ) ) );
			}

			// Set processed image ids.
			$processed_alt_image_ids = wtai_get_user_meta( $current_user_id, 'wtai_processed_alt_image_ids_' . $upload_type );
			if ( $processed_alt_image_ids ) {
				$processed_alt_image_ids = array_merge( $processed_alt_image_ids, $image_ids_to_process );
			} else {
				$processed_alt_image_ids = $image_ids_to_process;
			}

			$processed_alt_image_ids = array_values( array_unique( array_filter( $processed_alt_image_ids ) ) );

			wtai_update_user_meta( $current_user_id, 'wtai_processed_alt_image_ids_' . $upload_type, $processed_alt_image_ids );

			$do_not_show_image_invalid_popup = wtai_do_not_show_image_invalid_popup();

			echo wp_json_encode(
				array(
					'message'                         => $message,
					'success'                         => $success,
					'results'                         => $results,
					'success_ids'                     => $success_alt_image_ids,
					'all_alt_image_ids'               => $all_alt_image_ids,
					'error_process'                   => $error_process,
					'error_alt_images'                => $error_alt_images,
					'error_message'                   => $error_message,
					'image_ids_to_process'            => $image_ids_to_process,
					'alt_image_error_ids'             => $alt_image_error_ids,
					'total_batches'                   => $total_batches,
					'batch_no'                        => $batch_no,
					'processed_alt_image_ids'         => $processed_alt_image_ids,
					'has_normal_field_type'           => $has_normal_field_type,
					'image_error_data_array'          => $image_error_data_array,
					'image_api_result_array'          => $image_api_result_array,
					'do_not_show_image_invalid_popup' => $do_not_show_image_invalid_popup ? 1 : 0,
				)
			);

			unset( $results );
			unset( $success_alt_image_ids );
			unset( $all_alt_image_ids );
			unset( $error_process );
			unset( $error_alt_images );
			unset( $error_message );
			unset( $image_ids_to_process );
			unset( $alt_image_error_ids );
			unset( $processed_alt_image_ids );
			unset( $has_normal_field_type );
			unset( $image_api_result_array );
			unset( $image_error_data_array );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Loader for image generation.
	 */
	public function preprocess_image_loader() {
		$current_user_id = get_current_user_id();
		$user            = get_user_by( 'ID', $current_user_id );
		$user_email      = $user->user_email;
		?>
		<div id="wtai-preprocess-image-loader" class="wtai-loader-generate wtai-preprocess-image-loader" >
			<div class="wtai-loading-preprocess-image-container wtai-d-flex">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-bulk-generate-check-ico-wrap">
							<span class="wtai-bulkgenerate-check-ico wtai-image-uploading-top-ico" ></span>							
						</div>
						<div class="wtai-loading-header-details">
							<div class="wtai-loading-header-text">
								<span class="wtai-bulk-generate-headline-txt" >
									<span class="wtai-bulk-generate-headline-txt-main" >
										<?php echo wp_kses_post( __( 'Preparing assets for generation.', 'writetext-ai' ) . ' <span class="wtai-preparing-image-warning-text" >' . __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) . '</span>' ); ?>
									</span>

									<span class="wtai-image-counter-wrapper" >
										<span class="wtai-image-counter-start" >0</span> / <span class="wtai-image-counter-end" >0</span> <span class="wtai-image-counter-text-lbl" ><?php echo wp_kses_post( __( 'asset/s', 'writetext-ai' ) ); ?></span>
									</span>
								</span>
								<span class="wtai-generate-username"><?php echo esc_html( $user_email ); ?></span>
							</div>
							<div class="wtai-loading-loader-wrapper">
								<span class="wtai-bulkgenerate-check-ico wtai-image-uploading-bottom-ico" ></span>
								<div class="wtai-main-loading" style="width:0"></div>
							</div>
						</div>
						<div class="wtai-loading-header-cta">
							<input type="button" class="button wtai-action-image-process-cancel" value="<?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?>" />
						</div>
					</div>					
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Confirmation proceed loader.
	 */
	public function image_confirmation_proceed_loader() {
		?>
		<div id="wtai-confirmation-proceed-image-loader" class="wtai-loader-generate" >
			<div class="wtai-loading-preprocess-image-container wtai-d-flex">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-bulk-generate-error-ico-wrap">
							<span class="wtai-bulk-generate-error-ico" ></span>
						</div>
						<div class="wtai-loading-header-details">
							<span class="wtai-error-message-container" ></span>
						</div>
					</div>

					<div class="wtai-loading-action-wrapper" >
						<div class="wtai-loading-actions-container" >
							<div class="wtai-loading-actions-container-inner wtai-image-invalid-popup-cta-wrapper">
								<div class="wtai-image-invalid-popup-text-wrapper" >
									<label class="wtai-do-not-show-image-invalid-popup-label" for="wtai-do-not-show-image-invalid-popup-checkbox" >
										<input type="checkbox" class="wtai-do-not-show-image-invalid-popup-checkbox" id="wtai-do-not-show-image-invalid-popup-checkbox" />
										<?php echo wp_kses( __( 'Do not show this message again.', 'writetext-ai' ), 'post' ); ?>
									</label>
								</div>
								<div class="wtai-image-invalid-popup-cta-button-wrapper" >
									<a href="#" class="button wtai-action-bulk-image-process button-primary" ><?php echo wp_kses( __( 'Proceed', 'writetext-ai' ), 'post' ); ?></a>
									<a href="#" class="button wtai-action-bulk-image-process-cancel"  ><?php echo wp_kses( __( 'Cancel', 'writetext-ai' ), 'post' ); ?></a>
									<a href="#" class="button wtai-action-bulk-image-process-ok-cancel button-primary" style="display: none;" ><?php echo wp_kses( __( 'OK', 'writetext-ai' ), 'post' ); ?></a>

									<a href="#" class="button wtai-action-bulk-image-process-ko button-primary" style="display: none;" ><?php echo wp_kses( __( 'Proceed', 'writetext-ai' ), 'post' ); ?></a>
									<a href="#" class="button wtai-action-bulk-image-process-ko-cancel" style="display: none;"  ><?php echo wp_kses( __( 'Cancel', 'writetext-ai' ), 'post' ); ?></a>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Confirmation proceed loader.
	 */
	public function image_confirmation_proceed_bulk_loader() {
		?>
		<div id="wtai-confirmation-proceed-image-bulk-loader" class="wtai-loader-generate" >
			<div class="wtai-loading-preprocess-image-container wtai-d-flex">
				<div class="wtai-loading-details-container">
					<div class="wtai-loading-wtai-header-wrapper">
						<div class="wtai-bulk-generate-error-ico-wrap">
							<span class="wtai-bulk-generate-error-ico" ></span>
						</div>
						<div class="wtai-loading-header-details">
							<span class="wtai-error-message-container" ></span>
						</div>
					</div>

					<div class="wtai-loading-action-wrapper" >
						<div class="wtai-loading-actions-container" >
							<a href="#" class="button wtai-action-bulk-image-process-bulk button-primary" ><?php echo wp_kses( __( 'Proceed', 'writetext-ai' ), 'post' ); ?></a>
							<a href="#" class="button wtai-action-bulk-image-process-bulk-cancel"  ><?php echo wp_kses( __( 'Cancel', 'writetext-ai' ), 'post' ); ?></a>
							<a href="#" class="button wtai-action-bulk-image-process-bulk-ok-cancel button-primary" style="display: none;" ><?php echo wp_kses( __( 'OK', 'writetext-ai' ), 'post' ); ?></a>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Custom head meta in frontend product page.
	 */
	public function add_product_custom_body_class() {
		// Display custom verification.
		$domain_id = preg_replace( '(^https?://)', '', site_url() );

		if ( is_multisite() ) {
			// Remove subdir url and just use the base url, for example: writetext.ai/subdir -> writetext.ai.
			// Capture domain+protocol, then remove protocol.
			$domain_id = preg_replace( '(^https?://([^/]+)/.*)', '$1', site_url() );
		}

		$domain_id = str_replace( array( 'http://', 'https://' ), '', $domain_id );
		?>
		<meta name="wtai-verification" content="<?php echo esc_attr( sha1( $domain_id ) ); ?>" />
		<?php
		if ( wtai_is_development_environment() ) {
			?>
			<meta name="wtai-verification-domain" content="<?php echo esc_attr( $domain_id ); ?>" />
			<?php
		}
		?>
		<?php
		if ( function_exists( 'is_product' ) && is_product() ) {
			global $post;
			$post_id = $post->ID;
			?>
			<meta name="wtai-pid" data-platform="WordPress" content="<?php echo esc_attr( $post_id ); ?>" />
			<meta name="wtai-sid" content="<?php echo esc_attr( wtai_get_store_id() ); ?>" />
			<meta name="wtai-uid" content="<?php echo esc_attr( wtai_get_site_uid() ); ?>" />
			<meta name="wtai-fid" content="page title,page description,product description,excerpt,open graph text" />
			<?php
		}
	}

	/**
	 * Get alt image generated values.
	 */
	public function wtai_get_alt_text() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax         = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$results         = array();
		$message         = '';
		$refresh_credits = 0;

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			if ( $is_ajax ) {
				$product_id      = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$refresh_credits = isset( $_POST['refresh_credits'] ) ? sanitize_text_field( wp_unslash( $_POST['refresh_credits'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$alt_image_ids = array();

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_POST['altimages'] ) ) {
					$alt_image_ids = ( false !== strpos( sanitize_text_field( wp_unslash( $_POST['altimages'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['altimages'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['altimages'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				if ( $alt_image_ids ) {
					$results = apply_filters( 'wtai_get_alt_text_for_images', array(), $product_id, $alt_image_ids, false );
				}
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		$refresh_credits_bool = false;
		if ( 1 === intval( $refresh_credits ) ) {
			$refresh_credits_bool = true;
		}

		$account_credit_details = wtai_get_account_credit_details( $refresh_credits_bool, 'get_alt_text' );
		$is_premium             = $account_credit_details['is_premium'];
		$available_credit_count = $credit_account_details['available_credits'];

		$is_premium             = $is_premium ? '1' : '0';
		$available_credit_label = wtai_get_available_credit_label( $available_credit_count );

		echo wp_json_encode(
			array(
				'success'                => 1,
				'results'                => $results,
				'available_credit_label' => $available_credit_label,
				'message'                => $message,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Render admin mobile footer.
	 */
	public function render_wtai_admin_mobile_footer() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) &&
			( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
			include WTAI_ABSPATH . 'templates/admin/footer-mobile.php';
		}
	}

	/**
	 * Render intent tooltip.
	 */
	public function render_intent_tooltip() {
		include WTAI_ABSPATH . 'templates/admin/intent-tooltip.php';
	}

	/**
	 * Render freemium badge.
	 */
	public function render_wtai_freemium_badge() {
		include WTAI_ABSPATH . 'templates/admin/freemium-badge.php';
	}

	/**
	 * Render freemium popup.
	 *
	 * @param array $account_credit_details Account credit details.
	 */
	public function render_wtai_freemium_popup( $account_credit_details = array() ) {
		if ( ! $account_credit_details ) {
			$account_credit_details = array();
		}

		include WTAI_ABSPATH . 'templates/admin/freemium-popup.php';
	}

	/**
	 * AJAX function when closing the freemium popup.
	 */
	public function freemium_popup_close() {
		define( 'WTAI_DOING_AJAX', true );

		$message                      = '';
		$success                      = 0;
		$success_2                    = 0;
		$api_results                  = array();
		$unlocked_premium_api_results = array();

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-banner-popup-nonce' ) ) {
			// Do API call to close the popup.
			$api_results = apply_filters( 'wtai_record_freemium_seen_api', array() );

			if ( 200 === intval( $api_results['http_header'] ) ) {
				$unlocked_premium_api_results = apply_filters( 'wtai_set_free_to_premium_flag', array() );

				$success = 1;

				if ( 200 === intval( $unlocked_premium_api_results['http_header'] ) ) {
					$success_2 = 1;
				}

				// Refresh the credit account details transient.
				if ( defined( 'WTAI_CREDIT_ACCOUNT_DETAILS' ) ) {
					define( 'WTAI_CREDIT_ACCOUNT_DETAILS', wtai_get_account_credit_details( true, 'freemium_popup_close' ) );
				}
			} else {
				$message = WTAI_GENERAL_ERROR_MESSAGE;
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode(
			array(
				'success'                      => $success,
				'message'                      => $message,
				'api_results'                  => $api_results,
				'success_2'                    => $success_2,
				'unlocked_premium_api_results' => $unlocked_premium_api_results,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * AJAX to get global settings for tone, style and audiences.
	 */
	public function get_global_settings_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$message = '';
		$success = 0;

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			$success = 1;

			$style_default   = apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
			$tones_array     = apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
			$audiences_array = apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );

			$tones = '';
			if ( ! empty( $tones_array ) ) {
				$tones = implode( ',', $tones_array );
			}

			$audiences = '';
			if ( ! empty( $audiences_array ) ) {
				$audiences = implode( ',', $audiences_array );
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode(
			array(
				'success'   => $success,
				'message'   => $message,
				'styles'    => $style_default,
				'tones'     => $tones,
				'audiences' => $audiences,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Display screen options.
	 *
	 * @param WP_Screen $screen Screen object.
	 */
	public function display_product_list_screen_options( $screen ) {
		// Check if this is the screen we want to target.
		if ( 'toplevel_page_write-text-ai' === $screen->id ) {
			$this->add_screen_options();
		}
	}

	/**
	 * Add screen options.
	 */
	public function add_screen_options() {
		// Add a screen option for items per page.
		$per_page = wtai_get_product_list_per_page();

		$max_page_limit = wtai_get_max_page_limit();

		// Add screen option.
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Number of items per page:', 'writetext-ai' ),
				'default' => $per_page,
				'option'  => 'wtai_product_list_per_page',
				'max'     => $max_page_limit,
			)
		);
	}

	/**
	 * Save screen options.
	 *
	 * @param string $screen_option Screen option.
	 * @param string $option Option.
	 * @param int    $value Value.
	 */
	public function save_product_screen_options( $screen_option, $option, $value ) {
		if ( 'wtai_product_list_per_page' === $option ) {
			$max_page_limit = wtai_get_max_page_limit();

			update_user_option( get_current_user_id(), 'wtai_product_list_per_page', $value );

			// Enforce the maximum limit.
			return min( $value, $max_page_limit );
		}

		return $screen_option;
	}

	/**
	 * AJAX to save bulk user preference.
	 */
	public function save_bulk_user_preference() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax      = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$bulk_options = array();
		$message      = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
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

				$tones              = explode( ',', $tones );
				$audiences          = explode( ',', $audiences );
				$product_attributes = explode( ',', $product_attributes );
				$search_intent      = explode( ',', $search_intent );

				$product_research_enabled = 'no';
				if ( in_array( 'wtai-product-research-enabled', $product_attributes, true ) ) {
					// remove the wtai-product-research-enabled from the product_attributes array.
					$product_attributes = array_diff( $product_attributes, array( 'wtai-product-research-enabled' ) );

					$product_research_enabled = 'yes';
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
					$bulk_options_current = wtai_get_product_bulk_generate_user_preference();

					$bulk_options['search_intent']               = $bulk_options_current['search_intent'];
					$bulk_options['no_of_clusters']              = $bulk_options_current['no_of_clusters'];
					$bulk_options['automatic_text_optimization'] = $bulk_options_current['automatic_text_optimization'];
				}

				wtai_update_product_bulk_generate_user_preference( $bulk_options, $is_ko_only, $bulk_type );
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

	/**
	 * Restore bulk user global settings.
	 */
	public function restore_bulk_user_global_settings() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax                  = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$bulk_options             = array();
		$message                  = '';
		$product_research_enabled = 'yes';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			if ( $is_ajax ) {
				$bulk_options = wtai_get_product_bulk_generate_default_settings();

				$is_ko_only = isset( $_POST['is_ko_only'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['is_ko_only'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification

				wtai_update_product_bulk_generate_user_preference( $bulk_options, $is_ko_only );

				if ( 1 === $is_ko_only ) {
					$bulk_options = wtai_get_product_bulk_generate_user_preference();
				}

				$bulk_options['tones']        = $bulk_options['tones'] && is_array( $bulk_options['tones'] ) ? implode( ',', $bulk_options['tones'] ) : '';
				$bulk_options['audiences']    = $bulk_options['audiences'] && is_array( $bulk_options['audiences'] ) ? implode( ',', $bulk_options['audiences'] ) : '';
				$bulk_options['product_attr'] = $bulk_options['product_attr'] && is_array( $bulk_options['product_attr'] ) ? implode( ',', $bulk_options['product_attr'] ) : '';

				// Update the product research enabled.

				if ( 1 !== intval( $is_ko_only ) ) {
					$product_research_enabled = apply_filters( 'wtai_global_settings', 'wtai_enable_product_research' );

					wtai_set_product_research_user_preference( $product_research_enabled );
				} else {
					$product_research_enabled = wtai_get_product_research_user_preference();
				}
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode(
			array(
				'success'                  => 1,
				'message'                  => $message,
				'bulk_options'             => $bulk_options,
				'product_research_enabled' => $product_research_enabled,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Single edit progress bar.
	 */
	public function single_edit_progress_bar() {
		include WTAI_ABSPATH . 'templates/admin/single-edit-progress-bar.php';
	}

	/**
	 * Maybe save site uid.
	 */
	public function maybe_save_site_uid() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) ) {
			wtai_update_site_uid();
		}
	}

	/**
	 * Get generate bulk progress.
	 */
	public function get_generate_bulk_progress() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$show_hidden          = isset( $_GET['show_hidden'] ) && ( 'yes' === $_GET['show_hidden'] ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$refresh_credits      = isset( $_GET['refresh_credits'] ) && ( 1 === intval( $_GET['refresh_credits'] ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$refresh_ko_grid_data = isset( $_GET['refresh_ko_grid_data'] ) && ( 1 === intval( $_GET['refresh_ko_grid_data'] ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$completed_ids        = isset( $_GET['completedIds'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_GET['completedIds'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$failed_displayed     = isset( $_GET['failedDisplayed'] ) && ( '' !== $_GET['failedDisplayed'] ) ? sanitize_text_field( wp_unslash( $_GET['failedDisplayed'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$jobs = wtai_get_bulk_generate_jobs();

				$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, true, $show_hidden, $failed_displayed );

				$finished_product_ids = $output['finished_product_ids'];

				$has_error = 0;
				if ( $output['has_error'] ) {
					$has_error = 1;
				}

				$all_pending_ids = wtai_get_all_pending_bulk_ids( $finished_product_ids );

				// Get default tones/styles/audiences/product attributes to reset the bulk popup.
				$bulk_user_preference = wtai_get_product_bulk_generate_user_preference();

				$default_style            = $bulk_user_preference['styles'];
				$tones_array              = $bulk_user_preference['tones'];
				$audiences_array          = $bulk_user_preference['audiences'];
				$product_attributes_array = $bulk_user_preference['product_attr'];
				$description_min_default  = $bulk_user_preference['description_min'];
				$description_max_default  = $bulk_user_preference['description_max'];
				$excerpt_min_default      = $bulk_user_preference['excerpt_min'];
				$excerpt_max_default      = $bulk_user_preference['excerpt_max'];

				$default_tones = '';
				if ( ! empty( $tones_array ) ) {
					$default_tones = implode( ',', $tones_array );
				}

				$default_audiences = '';
				if ( ! empty( $audiences_array ) ) {
					$default_audiences = implode( ',', $audiences_array );
				}

				$default_product_attributes = '';
				if ( ! empty( $product_attributes_array ) ) {
					$default_product_attributes = implode( ',', $product_attributes_array );
				}

				$account_credit_details = wtai_get_account_credit_details( $refresh_credits, 'get_generate_bulk_progress' );
				$is_premium             = $account_credit_details['is_premium'];
				$available_credit_count = $credit_account_details['available_credits'];

				$is_premium             = $is_premium ? '1' : '0';
				$available_credit_label = wtai_get_available_credit_label( $available_credit_count );

				$ko_grid_data_array       = array();
				$ko_grid_data_api_results = array();
				if ( $refresh_ko_grid_data && ! empty( $completed_ids ) ) {
					// Get traffic potential and target keywords.
					$ko_grid_data_output = wtai_get_ko_grid_data( 'product', $completed_ids, array() );

					$ko_grid_data_api_results = $ko_grid_data_output['ko_grid_data_api_results'];
					$ko_grid_data_array       = $ko_grid_data_output['ko_grid_data_array'];
				}

				echo wp_json_encode(
					array(
						'html'                        => $output['html'],
						'generated_texts'             => $output['generated_texts'],
						'product_ids'                 => $output['product_ids'],
						'jobs_user_ids'               => $output['jobs_user_ids'],
						'job_loader_data'             => $output['job_loader_data'],
						'has_ongoing_generation_jobs' => $output['has_ongoing_generation_jobs'],
						'has_ongoing_transfer_jobs'   => $output['has_ongoing_transfer_jobs'],
						'has_error'                   => $has_error,
						'all_pending_ids'             => $all_pending_ids,
						'default_style'               => $default_style,
						'default_tones'               => $default_tones,
						'default_audiences'           => $default_audiences,
						'default_product_attributes'  => $default_product_attributes,
						'default_desc_min'            => $description_min_default,
						'default_desc_max'            => $description_max_default,
						'default_excerpt_min'         => $excerpt_min_default,
						'default_excerpt_max'         => $excerpt_max_default,
						'is_premium'                  => $is_premium,
						'available_credit_label'      => $available_credit_label,
						'message'                     => '',
						'ko_grid_data_api_results'    => $ko_grid_data_api_results,
						'ko_grid_data_array'          => $ko_grid_data_array,
					)
				);
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;

				echo wp_json_encode(
					array(
						'html'                        => '',
						'generated_texts'             => array(),
						'product_ids'                 => array(),
						'jobs_user_ids'               => array(),
						'job_loader_data'             => '',
						'has_ongoing_generation_jobs' => array(),
						'has_ongoing_transfer_jobs'   => array(),
						'has_error'                   => 1,
						'all_pending_ids'             => array(),
						'default_style'               => array(),
						'default_tones'               => array(),
						'default_audiences'           => array(),
						'default_product_attributes'  => array(),
						'default_desc_min'            => '',
						'default_desc_max'            => '',
						'default_excerpt_min'         => '',
						'default_excerpt_max'         => '',
						'is_premium'                  => 0,
						'available_credit_label'      => '',
						'message'                     => $message,
					)
				);
			}

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get generate text.
	 */
	public function get_generate_text() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax                 = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$result                  = array();
		$message_token           = '';
		$access                  = 1;
		$error                   = 0;
		$error_alt_image_message = '';
		$is_template_enabled     = 0;

		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$account_credit_details = wtai_get_account_credit_details( true, 'get_generate_text' );
				$is_premium             = $account_credit_details['is_premium'];
				$available_credit_count = $account_credit_details['available_credits'];
				$credit_error           = $account_credit_details['error'];

				$is_premium             = $is_premium ? '1' : '0';
				$available_credit_label = wtai_get_available_credit_label( $available_credit_count );
				$is_doing_bulk_ko_only  = false;

				$current_user_id = get_current_user_id();

				if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
					$web_token = apply_filters( 'wtai_web_token', '' );

					if ( $web_token ) {

						$credit_count_needed = isset( $_POST['creditCountNeeded'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['creditCountNeeded'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

						// Maybe clear current user transfer data.
						$clear_response = wtai_clear_user_bulk_transfer();

						$doing_bulk_generation = isset( $_POST['doingBulkGeneration'] ) ? sanitize_text_field( wp_unslash( $_POST['doingBulkGeneration'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification

						if ( '' !== $credit_error ) { // phpcs:ignore WordPress.Security.NonceVerification
							echo wp_json_encode(
								array(
									'results'     => null,
									'access'      => $access,
									/* translators: %s: Premium url */
									'message'     => $credit_error,
									'is_premium'  => $is_premium,
									'api_results' => array(),
								)
							);

							// Clean up and properly terminate.
							wtai_cleanup_memory_after_ajax();

							wp_die(); // Better than exit.

							return;
						}

						$product_ids             = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						$generated               = isset( $_POST['save_generated'] ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
						$single_result           = isset( $_POST['single_result'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$browsertime             = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$include_ranked_keywords = isset( $_POST['includeRankedKeywords'] ) ? sanitize_text_field( wp_unslash( $_POST['includeRankedKeywords'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$special_instructions    = isset( $_POST['specialInstructions'] ) ? sanitize_text_field( wp_unslash( $_POST['specialInstructions'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						$is_single_product       = isset( $_POST['isSingleProduct'] ) && 1 === intval( $_POST['isSingleProduct'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$need_image_processing   = isset( $_POST['needImageProcessing'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['needImageProcessing'] ) ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification

						$additional_prompt = isset( $_POST['additional_prompt'] ) ? sanitize_text_field( wp_unslash( $_POST['additional_prompt'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

						$product_ids_array = ( false !== strpos( $product_ids, ',' ) ) ? explode( ',', $product_ids ) : array( $product_ids );

						if ( defined( 'WTAI_MAX_BULK_PRODUCTS_PER_QUEUE' ) && count( $product_ids_array ) > WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ) {
							echo wp_json_encode(
								array(
									'results'     => null,
									'access'      => $access,
									/* translators: %s: Premium url */
									'message'     => sprintf( __( 'The maximum limit for bulk generation is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
									'is_premium'  => $is_premium,
									'api_results' => array(),
								)
							);

							// Clean up and properly terminate.
							wtai_cleanup_memory_after_ajax();

							wp_die(); // Better than exit.

							return;
						}

						$has_alt_text_selected = isset( $_POST['hasAltTextSelected'] ) ? sanitize_text_field( wp_unslash( $_POST['hasAltTextSelected'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification
						$alt_text_only         = isset( $_POST['altTextFieldOnly'] ) ? sanitize_text_field( wp_unslash( $_POST['altTextFieldOnly'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification
						$has_alt_text_selected = intval( $has_alt_text_selected );
						$alt_text_only         = intval( $alt_text_only );

						$values = array(
							'browsertime' => $browsertime,
							'token'       => $web_token,
						);

						$values['has_alt_text_selected'] = $has_alt_text_selected;
						$values['alt_text_only']         = $alt_text_only;

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['fields'] ) ) {
							$values['fields'] = ( false !== strpos( sanitize_text_field( wp_unslash( $_POST['fields'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
						} else {
							$fields           = apply_filters( 'wtai_fields', array() );
							$values['fields'] = array_keys( $fields );
						}

						$attr_fields_array = array();
						if ( wtai_is_template_enabled( $values['fields'] ) ) {
							$is_template_enabled = 1;
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						$attr_fields_array = array();
						if ( isset( $_POST['attr_fields'] ) ) {
							$values['attr_fields'] = isset( $_POST['attr_fields'] ) ? sanitize_text_field( wp_unslash( $_POST['attr_fields'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

							$attr_fields_array = ( false !== strpos( $values['attr_fields'], ',' ) ) ? explode( ',', $values['attr_fields'] ) : array( $values['attr_fields'] );
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['options'] ) && is_numeric( $_POST['options'] ) ) {
							$values['options'] = isset( $_POST['options'] ) ? sanitize_text_field( wp_unslash( $_POST['options'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['otherproductdetails'] ) ) {
							$values['otherproductdetails'] = isset( $_POST['otherproductdetails'] ) ? sanitize_text_field( wp_unslash( $_POST['otherproductdetails'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						if ( $generated ) {
							$values['autoselectFirst'] = true;
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['tones'] ) ) {
							$values['tones'] = ( false !== strpos( sanitize_text_field( wp_unslash( $_POST['tones'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['tones'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['tones'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
							$values['tones'] = wtai_filter_empty_values( $values['tones'] );
						} else {
							$values['tones'] = apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['audiences'] ) ) {
							$values['audiences'] = ( false !== strpos( sanitize_text_field( wp_unslash( $_POST['audiences'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['audiences'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['audiences'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
						} else {
							$values['audiences'] = apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['customAudience'] ) ) {
							$values['customAudience'] = isset( $_POST['customAudience'] ) ? sanitize_text_field( wp_unslash( $_POST['customAudience'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['semanticKeywords'] ) ) {
							$values['semanticKeywords'] = isset( $_POST['semanticKeywords'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['semanticKeywords'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['keywords'] ) ) {
							$values['keywords'] = isset( $_POST['keywords'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['keywords'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['styles'] ) ) {
							$values['styles'] = isset( $_POST['styles'] ) ? sanitize_text_field( wp_unslash( $_POST['styles'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						} else {
							$values['styles'] = apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['formalLanguage'] ) ) {
							$values['formalLanguage'] = isset( $_POST['formalLanguage'] ) ? sanitize_text_field( wp_unslash( $_POST['formalLanguage'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['customTone'] ) ) {
							$values['customTone'] = isset( $_POST['customTone'] ) ? sanitize_text_field( wp_unslash( $_POST['customTone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['customStyle'] ) ) {
							$values['customStyle'] = isset( $_POST['customStyle'] ) ? sanitize_text_field( wp_unslash( $_POST['customStyle'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['rewriteText'] ) && 1 === intval( $_POST['rewriteText'] ) ) {
							$values['rewriteText'] = 1;
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['referenceProductID'] ) && '' !== $_POST['referenceProductID'] ) {
							$values['referenceProductID'] = isset( $_POST['referenceProductID'] ) ? sanitize_text_field( wp_unslash( $_POST['referenceProductID'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['keywordAnalysisViewsCount'] ) && '' !== sanitize_text_field( wp_unslash( $_POST['keywordAnalysisViewsCount'] ) ) ) {
							$values['keywordAnalysisViews'] = isset( $_POST['keywordAnalysisViewsCount'] ) ? sanitize_text_field( wp_unslash( $_POST['keywordAnalysisViewsCount'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						}

						foreach ( $values['fields']  as $field_key ) {
							// phpcs:ignore WordPress.Security.NonceVerification
							if ( isset( $_POST[ $field_key . '_length_max' ] ) ) {
								$values[ $field_key . '_length_max' ] = isset( $_POST[ $field_key . '_length_max' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field_key . '_length_max' ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
							} else {
								$values[ $field_key . '_length_max' ] = apply_filters( 'wtai_global_settings', 'wtai_installation_' . $field_key . '_max' );
							}

							// phpcs:ignore WordPress.Security.NonceVerification
							if ( isset( $_POST[ $field_key . '_length_min' ] ) ) {
								$values[ $field_key . '_length_min' ] = isset( $_POST[ $field_key . '_length_min' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field_key . '_length_min' ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
							} else {
								$values[ $field_key . '_length_min' ] = apply_filters( 'wtai_global_settings', 'wtai_installation_' . $field_key . '_min' );
							}
						}

						$queue_generate = false;
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['queueAPI'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['queueAPI'] ) ) ) {
							$values['queue'] = 1;
							$queue_generate  = true;
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['includeFeaturedImage'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['includeFeaturedImage'] ) ) ) {
							$values['includeFeaturedImage'] = 1;
						}

						$bulk_one_only = false;
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['bulkOneOnly'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['bulkOneOnly'] ) ) ) {
							$bulk_one_only = true;
						}

						$single_list_generate = false;
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['bulkOneOnly'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['bulkOneOnly'] ) ) ) {
							$bulk_one_only = true;
						}

						$product_ids_array = ( false !== strpos( $product_ids, ',' ) ) ? explode( ',', $product_ids ) : array( $product_ids );

						$is_doing_bulk_generate = false;
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['doingBulkGeneration'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['doingBulkGeneration'] ) ) ) {
							$is_doing_bulk_generate = true;
						}

						// Alt image text generation.
						// phpcs:ignore WordPress.Security.NonceVerification
						$alt_image_ids = array();

						$image_upload_type = $is_doing_bulk_generate ? 'bulk' : 'single';

						// Lets get the saved alt image ids and error alt image ids for single generation ONLY.
						if ( ! $is_doing_bulk_generate ) {
							$saved_alt_image_ids = wtai_get_user_meta( $current_user_id, 'wtai_upload_alt_image_ids_' . $image_upload_type );
							$alt_image_error_ids = wtai_get_user_meta( $current_user_id, 'wtai_upload_error_alt_image_ids_' . $image_upload_type );
						} else {
							$saved_alt_image_ids = array();
							$alt_image_error_ids = array();
						}

						if ( ! $alt_image_error_ids ) {
							$alt_image_error_ids = array();
						}

						if ( ! $saved_alt_image_ids ) {
							$saved_alt_image_ids = array();
						}

						// Get success alt image ids.
						$success_alt_image_ids = array_diff( $saved_alt_image_ids, $alt_image_error_ids );
						$success_alt_image_ids = array_values( array_unique( array_filter( $success_alt_image_ids ) ) );

						$has_alt_text_image = false;
						if ( is_array( $attr_fields_array ) && in_array( 'alt_text', $attr_fields_array, true ) && $is_doing_bulk_generate ) {
							$has_alt_text_image = true;
						} elseif ( ! $is_doing_bulk_generate && isset( $_POST['altimages'] ) && '' !== $_POST['altimages'] ) {
							$has_alt_text_image = true;
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( $success_alt_image_ids && $has_alt_text_image ) {
							$alt_image_ids = $success_alt_image_ids;
						}

						$values['imageAltTexts'] = $alt_image_ids;

						$error_alt_images = array();
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( $alt_image_error_ids && 1 === $need_image_processing ) {
							$error_alt_images = $alt_image_error_ids;

							if ( $error_alt_images ) {
								$error_alt_images = array_unique( $error_alt_images );

								ob_start();
								?>
								<div class="wtai-error-thumbnail-wrap" >
									<div class="wtai-error-thumbnail-item" >
										<?php
										$error_img_ctr = 0;
										foreach ( $error_alt_images as $alt_image_id ) {
											if ( $error_img_ctr >= 10 ) {
												break;
											}

											$gallery_image_data = wp_get_attachment_image_src( $alt_image_id, 'thumbnail' );
											$product_thumbnail  = $gallery_image_data[0];
											$image_url          = wp_get_attachment_url( $alt_image_id );
											$image_filename     = basename( $image_url );
											?>
											<div class="wtai-error-thumbnail" data-image-id="<?php echo esc_attr( $alt_image_id ); ?>" >
												<a href="<?php echo esc_url( $image_url ); ?>" target="_blank" ><img src="<?php echo esc_attr( $product_thumbnail ); ?>" title="<?php echo esc_attr( $image_filename ); ?>" /></a>
											</div>
											<?php
											++$error_img_ctr;
										}
										?>
									</div>
								</div>
								<?php
								$error_alt_image_message = ob_get_clean();

								$values['error_alt_images'] = $error_alt_images;
							}

							$values['error_images'] = $error_alt_images;
						}

						// Set product research enabled.
						if ( $is_doing_bulk_generate && in_array( 'wtai-product-research-enabled', $attr_fields_array, true ) ) {
							$values['enableResearch'] = true;
						} elseif ( ! $is_doing_bulk_generate && in_array( 'wtai-product-research-enabled-single', $attr_fields_array, true ) ) {
							$values['enableResearch'] = true; // Set for single product generation.
						} else {
							$values['enableResearch'] = false;
						}

						if ( 1 === intval( $include_ranked_keywords ) ) {
							$values['includeRankedKeywords'] = true;
						}

						if ( isset( $special_instructions ) ) {
							$values['specialInstructions'] = $special_instructions;
						}

						// Additional prompt passed in the same field: specialInstructions.
						if ( isset( $additional_prompt ) ) {
							$values['additionalInstructions'] = $additional_prompt;
						}

						$use_ko_in_generation = false;
						if ( isset( $_POST['use_ko_in_generation'] ) && 1 === intval( $_POST['use_ko_in_generation'] ) ) {
							$use_ko_in_generation = true;
						}

						if ( ( isset( $_POST['is_doing_keyword_analysis'] ) && 1 === intval( $_POST['is_doing_keyword_analysis'] ) ) && ( ( isset( $_POST['auto_generate_after_ko'] ) && 1 === intval( $_POST['auto_generate_after_ko'] ) ) ) ) {
							$use_ko_in_generation = true;
						}

						$values['generate_only'] = 0;
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['generate_only'] ) && 1 === intval( sanitize_text_field( wp_unslash( $_POST['generate_only'] ) ) ) ) {
							$values['generate_only'] = 1;
						}

						$values['auto_transfer'] = 0;
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['auto_transfer'] ) && 1 === intval( sanitize_text_field( wp_unslash( $_POST['auto_transfer'] ) ) ) ) {
							$values['auto_transfer'] = 1;
						}

						// Set keyword optimization data for single edit.
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( $use_ko_in_generation ) {
							// Revisit for user preference.
							$no_of_clusters = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline' );

							$country_codes = wtai_get_site_localized_countries();
							$country_code  = $country_codes[0];

							// Set keyword optimization data.
							$ko_data = array(
								'countryCode' => $country_code,
								'clusters'    => $no_of_clusters,
							);

							// phpcs:ignore WordPress.Security.NonceVerification
							if ( isset( $_POST['ko_intents'] ) ) {
								$ko_data_intents = isset( $_POST['ko_intents'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['ko_intents'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
								$ko_data_intents = wtai_filter_empty_values( $ko_data_intents );
								if ( ! $ko_data_intents ) {
									$ko_data_intents = WTAI_DEFAULT_SEARCH_INTENT;
								}

								$ko_data['intents'] = $ko_data_intents;
							} else {
								$ko_data['intents'] = WTAI_DEFAULT_SEARCH_INTENT;
							}

							$values['keywordOptimization'] = $ko_data;

							if ( ( isset( $_POST['use_ko_in_generation'] ) && 1 === intval( $_POST['use_ko_in_generation'] ) ) ) {
								$values['useKeywordOptimization'] = true;
							}

							if ( ( isset( $_POST['auto_generate_after_ko'] ) && 1 === intval( $_POST['auto_generate_after_ko'] ) ) ) {
								$values['autoGenerateAfterKeywordOptimization'] = true;
							}
						}

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['ko_keywords'] ) ) {
							$values['seedKeywords'] = isset( $_POST['ko_keywords'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['ko_keywords'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
						}

						// Set keyword optimization data for bulk generation.
						// phpcs:ignore WordPress.Security.NonceVerification
						$is_doing_bulk_ko_only = false;
						if ( isset( $_POST['bulk_automatically_optimize_keywords'] ) && 1 === intval( $_POST['bulk_automatically_optimize_keywords'] ) ) {

							// phpcs:ignore WordPress.Security.NonceVerification
							if ( isset( $_POST['bulk_no_of_clusters'] ) ) {
								$no_of_clusters = isset( $_POST['bulk_no_of_clusters'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_no_of_clusters'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
							} else {
								$no_of_clusters = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline' );
							}

							$country_codes = wtai_get_site_localized_countries();
							$country_code  = $country_codes[0];

							// Set keyword optimization data.
							$ko_data = array(
								'countryCode' => $country_code,
								'clusters'    => $no_of_clusters,
							);

							if ( isset( $_POST['doKeywordOptimizationOnly'] ) && '1' === $_POST['doKeywordOptimizationOnly'] ) {
								$ko_data['doKeywordOptimizationOnly'] = true; // phpcs:ignore WordPress.Security.NonceVerification
								$is_doing_bulk_ko_only                = true;
							}

							// phpcs:ignore WordPress.Security.NonceVerification
							if ( isset( $_POST['bulk_search_intent'] ) ) {
								$ko_data_intents = isset( $_POST['bulk_search_intent'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['bulk_search_intent'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
								$ko_data_intents = wtai_filter_empty_values( $ko_data_intents );
								if ( ! $ko_data_intents ) {
									$ko_data_intents = WTAI_DEFAULT_SEARCH_INTENT;
								}

								$ko_data['intents'] = $ko_data_intents;
							}

							$values['useKeywordOptimization'] = true;

							$values['keywordOptimization'] = $ko_data;
						}

						// Set bulk automatic text optimization.
						if ( ( isset( $_POST['bulk_automatic_text_optimization'] ) && '' !== $_POST['bulk_automatic_text_optimization'] ) ) {
							$values['customAutomaticTextOptimization'] = sanitize_text_field( wp_unslash( $_POST['bulk_automatic_text_optimization'] ) );
						}

						// Custom trigger actions.
						$custom_ko_triggers = array();
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['ko_triggers'] ) ) {
							// phpcs:ignore WordPress.Security.NonceVerification
							if ( is_array( $_POST['ko_triggers'] ) ) {
								$custom_ko_triggers = map_deep( wp_unslash( $_POST['ko_triggers'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification
							} else {
								// phpcs:ignore WordPress.Security.NonceVerification
								$custom_ko_triggers = sanitize_text_field( wp_unslash( $_POST['ko_triggers'] ) );
							}

							if ( $custom_ko_triggers ) {
								$custom_ko_triggers_parsed = array();

								foreach ( $custom_ko_triggers as $trigger ) {
									$level             = $trigger['level'];
									$option_value      = $trigger['option'];
									$option_item_value = $trigger['value'];
									$automatic_action  = $trigger['action'];
									$product_fields    = $trigger['productFields'];
									$category_fields   = $trigger['categoryFields'];
									$ranking_position  = $trigger['ranking_position'];
									$days              = $trigger['days'];

									$product_fields_array = explode( ',', $product_fields );

									$text_types = array();
									foreach ( $product_fields_array as $ko_text_type ) {
										$text_types[] = strtolower( apply_filters( 'wtai_field_conversion', $ko_text_type, 'product' ) );
									}

									$level_key_api              = apply_filters( 'wtai_get_difficulty_trigger_action_mapping', $level, 1 );
									$option_value_api           = apply_filters( 'wtai_get_trigger_action_mapping', $option_value, 1 );
									$automatic_action_value_api = apply_filters( 'wtai_get_automatic_text_optimization_mapping', $automatic_action, 1 );

									$custom_ko_triggers_parsed[ $level_key_api ] = array(
										'option'    => $option_value_api,
										'value'     => $option_item_value,
										'action'    => $automatic_action_value_api,
										'textTypes' => $text_types,
									);
								}

								$values['customKeywordOptimizationTriggers'] = $custom_ko_triggers_parsed;
							}
						}

						$values['isDoingBulkGenerate'] = $is_doing_bulk_generate;

						// Set template ids.
						$template_ids     = array();
						$has_template_ids = false;
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['templateIds'] ) ) {
							// phpcs:ignore WordPress.Security.NonceVerification
							if ( is_array( $_POST['templateIds'] ) ) {
								$template_ids = map_deep( wp_unslash( $_POST['templateIds'] ), 'wp_kses_post' ); // phpcs:ignore WordPress.Security.NonceVerification
							} else {
								// phpcs:ignore WordPress.Security.NonceVerification
								$template_ids = wp_kses( wp_unslash( $_POST['templateIds'] ), 'post' );
							}

							foreach ( $template_ids as $template_id ) {
								$template_ids[ $template_id['type'] ] = $template_id['id'];

								if ( $template_id['id'] ) {
									$has_template_ids = true;
								}
							}
						}

						$values['templateIds'] = $template_ids;

						if ( isset( $_POST['training_model_id'] ) && '' !== $_POST['training_model_id'] ) {
							$values['trainingModelId'] = sanitize_text_field( wp_unslash( $_POST['training_model_id'] ) );
						} else {
							$values['trainingModelId'] = 0;
						}

						// Check if we should check ping status.
						// We will check ping if doing full automation, generation with featured images, generation with alt text and generation with template ids.
						$check_ping_status = false;
						if ( $is_doing_bulk_generate ) {
							$check_ping_status = true;
						}

						if ( $check_ping_status ) {
							$ping_results = wtai_rest_ping_status();
							$ping_status  = false === boolval( $ping_results['success'] ) ? false : true;
							$ip_whitelist = $ping_results['ip_whitelist'] ? $ping_results['ip_whitelist'] : array();

							if ( ! $ping_status ) {
								$message_token = wtai_get_rest_ping_error_message( $ip_whitelist );

								echo wp_json_encode(
									array(
										'results'     => null,
										'access'      => $access,
										/* translators: %s: Premium url */
										'message'     => $message_token,
										'is_premium'  => $is_premium,
										'api_results' => array(),
									)
								);

								// Clean up and properly terminate.
								wtai_cleanup_memory_after_ajax();

								wp_die(); // Better than exit.

								return;
							}
						}

						// Fetch image flag from REST API.
						$values['fetchImages'] = false;
						if ( $is_doing_bulk_generate && ( 1 === $need_image_processing || $has_template_ids || $has_alt_text_image ) ) {
							$values['fetchImages'] = true;
						}

						$values['withAltTextGeneration'] = false;
						if ( $is_doing_bulk_generate && $has_alt_text_image ) {
							$values['withAltTextGeneration'] = true;
						}

						// Check if items are trash or deleted.
						$filtered_product_ids = array();
						$deleted_product_ids  = array();

						// Fetch all post statuses in a single query.
						if ( ! empty( $product_ids_array ) ) {
							global $wpdb;

							// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							$query = $wpdb->prepare(
								"SELECT ID, post_status FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_fill( 0, count( $product_ids_array ), '%d' ) ) . ')',
								$product_ids_array
							);

							// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
							$post_statuses = $wpdb->get_results( $query, OBJECT_K );

							foreach ( $product_ids_array as $product_id ) {
								$post_status = isset( $post_statuses[ $product_id ] ) ? $post_statuses[ $product_id ]->post_status : '';
								if ( 'trash' === $post_status || '' === $post_status ) {
									$deleted_product_ids[] = $product_id;
								} else {
									$filtered_product_ids[] = $product_id;
								}
							}
						}

						if ( empty( $filtered_product_ids ) ) {
							$message_token = __( 'No valid product/s found.', 'writetext-ai' );
						} else {
							$api_results = apply_filters( 'wtai_generate_options_text', array(), $product_ids, $values );

							$date_format = get_option( 'date_format' );
							$time_format = get_option( 'time_format' );

							$user_id = get_current_user_id();

							if ( ! is_array( $api_results ) && ! empty( $api_results ) ) {
								$message_token = $api_results;
							} elseif ( is_array( $api_results ) && ! empty( $api_results ) ) {
								$product_ids = ( strpos( $product_ids, ',' ) !== false ) ? explode( ',', $product_ids ) : array( $product_ids );
								if ( isset( $api_results['requestId'] ) && $api_results['requestId'] ) {
									$results['requestId'] = $api_results['requestId'];
								} else {
									foreach ( $product_ids as $product_id ) {
										// phpcs:ignore WordPress.Security.NonceVerification
										if ( ! isset( $_POST['no_settings_save'] ) ) {
											// phpcs:ignore WordPress.Security.NonceVerification
											if ( isset( $_POST['otherproductdetails'] ) ) {
												update_post_meta( $product_id, 'wtai_otherproductdetails', sanitize_text_field( wp_unslash( $_POST['otherproductdetails'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
											}
										}

										foreach ( $api_results[ $product_id ]  as $result_key => $result_value ) {
											if ( $single_result ) {
												$text_result_value = is_array( $result_value['output'] ) ? reset( $result_value['output'] ) : $result_value['output'];
											} else {
												$text_result_value = $result_value['output'];
											}

											if ( is_array( $text_result_value ) ) {
												$trim = array_map(
													function ( $result_value ) {
														return wp_trim_words( $result_value, 15, null );
													},
													$text_result_value
												);
											} else {
												$trim = wp_trim_words( $text_result_value, 15, null );
											}

											$results[ $product_id ][ $result_key ] = array(
												'text_id' => $result_value['textId'],
												'trim'    => $trim,
												'text'    => $text_result_value,
												'count'   => is_array( $text_result_value ) ? array_map(
													function ( $result_value ) {
														return strlen( $result_value ); },
													$text_result_value
												) : strlen( $text_result_value ),
												'words'   => is_array( $text_result_value ) ? array_map(
													function ( $result_value ) {
														return str_word_count( $result_value ); },
													$text_result_value
												) : str_word_count( $text_result_value ),
												'keyword' => 0,
												'semantic_keyword' => 0,
											);

											if ( $generated ) {
												$browser_offset = isset( $_POST['browsertime'] ) ? ( sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) * -1 ) * 60 : 0; // phpcs:ignore WordPress.Security.NonceVerification
												$time           = strtotime( current_time( 'mysql' ) );
												update_post_meta( $product_id, 'wtai_generate_date', $time );

												$results[ $product_id ]['generate_date'] = sprintf(
													/* translators: %1$s: date  %2$s time */
													__( '%1$s at %2$s', 'writetext-ai' ),
													date_i18n( $date_format, $time ),
													date_i18n( $time_format, $time )
												);
											}
										}
									}

									if ( $single_result ) {
										$results = reset( $results );
									}
								}
							}
						}
					} else {
						$message_token = 'expire_token';
					}
				} else {
					$access = 0;
				}
			} else {
				$message_token = WTAI_INVALID_NONCE_MESSAGE;
			}

			if ( ! $results && ! $message_token ) {
				$message_token = WTAI_GENERAL_ERROR_MESSAGE;

				if ( $is_doing_bulk_ko_only ) {
					// Reset the bulk ko flag.
					$message_token = __( 'The selected product/s already have completed keyword analysis.', 'writetext-ai' );
				}
			} else {
				// Refresh the credit count after generating text.
				$account_credit_details = wtai_get_account_credit_details( true, 'get_generate_text' );
				$is_premium             = $account_credit_details['is_premium'];
				$available_credit_count = $account_credit_details['available_credits'];

				$is_premium             = $is_premium ? '1' : '0';
				$available_credit_label = wtai_get_available_credit_label( $available_credit_count );
			}

			echo wp_json_encode(
				array(
					'results'                 => $results,
					'access'                  => $access,
					'message'                 => $message_token,
					'is_premium'              => $is_premium,
					'api_results'             => $api_results,
					'error_alt_image_message' => $error_alt_image_message,
					'available_credit_label'  => $available_credit_label,
					'is_template_enabled'     => $is_template_enabled,
					'success_alt_image_ids'   => $success_alt_image_ids,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Add store grid text.
	 */
	public function add_store_grid_text() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax                       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$results                       = array();
		$results_alt                   = array();
		$message_token                 = '';
		$access                        = 1;
		$no_data_to_transfer           = 0;
		$to_transfer_array             = array();
		$to_transfer_last_action_array = array();
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
					$account_credit_details = wtai_get_account_credit_details( false, 'add_store_grid_text' );
					$is_premium             = $account_credit_details['is_premium'];

					$is_premium = $is_premium ? '1' : '0';

					$doing_bulk_transfer = isset( $_POST['isDoingBulkTransfer'] ) ? sanitize_text_field( wp_unslash( $_POST['isDoingBulkTransfer'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification

					$product_ids = ( isset( $_POST['product_id'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_POST['product_id'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
					$fields      = ( isset( $_POST['fields'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_POST['fields'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
					$browsertime = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

					if ( ! $fields ) {
						$fields = array( 'page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph', 'alt_text' );
					}

					$do_alt_text_transfer = in_array( 'alt_text', $fields, true );

					$alt_text_index = array_search( 'alt_text', $fields, true );

					if ( false !== $alt_text_index ) {
						unset( $fields[ $key ] );
					}

					// Record transfer data.
					$bulk = isset( $_POST['bulk'] ) && ( '1' === sanitize_text_field( wp_unslash( $_POST['bulk'] ) ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification

					$do_transfer                   = false;
					$to_transfer_array             = array();
					$to_transfer_last_action_array = array();
					$data_alt_values               = array();
					if ( $bulk ) {
						$initial_check = isset( $_POST['initial_check'] ) ? sanitize_text_field( wp_unslash( $_POST['initial_check'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification
						if ( '1' === $initial_check ) {
							$product_ids_for_checking = isset( $_POST['all_product_ids'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['all_product_ids'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

							foreach ( $product_ids_for_checking as $product_id ) {
								$api_settings = array(
									'fields'               => $fields,
									'includeUpdateHistory' => true,
									'historyCount'         => 1,
								);

								$api_result_values = apply_filters( 'wtai_generate_product_text', array(), $product_id, $api_settings );
								foreach ( $fields as $field_key ) {
									$textid = isset( $api_result_values[ $product_id ][ $field_key ][0]['id'] ) ? $api_result_values[ $product_id ][ $field_key ][0]['id'] : '';

									if ( $textid ) {
										$field_published = 0;
										$field_reviewed  = 0;
										if ( isset( $api_result_values[ $product_id ][ $field_key ][0]['history'][0] ) ) {
											$field_published = $api_result_values[ $product_id ][ $field_key ][0]['history'][0]['publish'];
											$field_reviewed  = $api_result_values[ $product_id ][ $field_key ][0]['history'][0]['reviewed'];
										}

										$to_transfer_array[] = $product_id . '|' . $field_key . '|' . $textid . '|' . $field_published . '|' . $field_reviewed;

										break; // Lets bypass early on initial checking since we already found at least one data to transfer.
									}
								}

								// Check if alt image ids can be transferred.
								if ( $do_alt_text_transfer ) {
									$alt_image_ids = wtai_get_product_image( $product_id );
									if ( $alt_image_ids ) {
										$api_alt_results = apply_filters( 'wtai_get_alt_text_for_images', array(), $product_id, $alt_image_ids, false );

										foreach ( $api_alt_results as $api_alt_data ) {
											$alt_text_data = $api_alt_data['altText'];
											if ( $alt_text_data && isset( $alt_text_data['id'] ) ) {
												$data_alt_values[] = array(
													'attachment_id' => $api_alt_data['imageId'],
													'alt_text' => $alt_text_data['value'],
													'text_id'  => $alt_text_data['id'],
												);

												break; // Lets bypass early on initial checking since we already found at least one data to transfer.
											}
										}
									}
								}

								if ( $to_transfer_array || $data_alt_values ) {
									break; // Lets bypass early on initial checking since we already found at least one data to transfer.
								}
							}

							if ( $to_transfer_array || $data_alt_values ) {
								$do_transfer = true;
							}
						} else {
							$do_transfer = true;
						}
					} else {
						$do_transfer = true;
					}

					$browsertime = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

					$api_results = array();
					$api_fields  = array(
						'browsertime' => $browsertime,
						'publish'     => true,
					);

					if ( $do_transfer ) {
						foreach ( $product_ids as $product_id ) {
							$api_result_values = apply_filters( 'wtai_generate_product_text', array(), $product_id, array( 'fields' => $fields ) );

							foreach ( $fields as $field_key ) {
								$textid = isset( $api_result_values[ $product_id ][ $field_key ][0]['id'] ) ? $api_result_values[ $product_id ][ $field_key ][0]['id'] : '';

								if ( $textid ) {
									$field_value = $api_result_values[ $product_id ][ $field_key ][0]['value'];

									if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
										/* Add alt attribute and srcset if it is available in the content */
										$field_value = wtai_normalize_paragraph_spacing( $field_value );
										$field_value = wtai_attach_image_data_to_content( $field_value, 'product', $product_id );
									} else {
										$field_value = $field_value;
									}

									$api_results[ $product_id ][ $field_key ] = array(
										'textId' => esc_attr( $textid ),
										'output' => $field_value,
									);
								}
							}
						}

						// Save values.
						$pre_values            = $api_fields;
						$pre_values['publish'] = false;
						apply_filters( 'wtai_stored_generate_text', $api_results, $pre_values );

						// Tag as reviewed.
						$pre_values['reviewed'] = true;
						apply_filters( 'wtai_stored_generate_text', $api_results, $pre_values );

						// Do transfer.
						$stored_api_results = apply_filters( 'wtai_stored_generate_text', $api_results, $api_fields );

						$wtai_date_format = get_option( 'date_format' );
						$wtai_time_format = get_option( 'time_format' );

						if ( 200 === intval( $stored_api_results['http_header'] ) ) {
							foreach ( $product_ids as $product_id ) {
								$combined_fields_for_saving = array();
								foreach ( $fields as $field_key ) {
									$field_value = $api_results[ $product_id ][ $field_key ]['output'];

									if ( $field_value ) {
										$results[ $product_id ][ $field_key ] = array(
											'trim'  => wp_trim_words( $field_value, 15, null ),
											'text'  => $field_value,
											'count' => strlen( $field_value ),
											'words' => str_word_count( $field_value ),
										);
										$time                                 = get_post_meta( $product_id, 'wtai_transfer_date', true );
										$results[ $product_id ]['wtai_transfer_date'] = sprintf(
											/* translators: %1$s: date  %2$s time */
											__( '%1$s at %2$s', 'writetext-ai' ),
											date_i18n( $wtai_date_format, $time ),
											date_i18n( $wtai_time_format, $time )
										);

										if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
											$combined_fields_for_saving[ $field_key ] = array(
												'field_value' => $field_value,
												'last_activity' => 'transfer',
											);
										} else {
											wtai_save_on_the_field( $product_id, $field_key, $field_value );
										}

										$results[ $product_id ]['wtai_publish_date'] = wtai_get_grid_last_modified_date( $product_id, $wtai_date_format, $wtai_time_format );
									}
								}

								// Save product description and excerpt together to prevent issue with table locking.
								if ( $combined_fields_for_saving ) {
									wtai_save_product_description_and_excerpt( $product_id, $combined_fields_for_saving );
								}

								// Record last date activity.
								wtai_record_product_last_activity( $product_id, 'transfer' );
							}
						}

						$data_alt_values_current = array();
						$results_alt             = array();
						if ( $do_alt_text_transfer ) {
							foreach ( $product_ids as $product_id ) {
								$data_alt_values_current_init = array();

								$alt_image_ids = wtai_get_product_image( $product_id );
								if ( $alt_image_ids ) {
									$api_alt_results = apply_filters( 'wtai_get_alt_text_for_images', array(), $product_id, $alt_image_ids, false );

									foreach ( $api_alt_results as $api_alt_data ) {
										$alt_text_data = $api_alt_data['altText'];
										if ( $alt_text_data && isset( $alt_text_data['id'] ) ) {
											$data_alt_values_current_init[] = array(
												'attachment_id' => $api_alt_data['imageId'],
												'alt_text' => $alt_text_data['value'],
												'text_id'  => $alt_text_data['id'],
											);
										}
									}
								}

								if ( $data_alt_values_current_init ) {
									$alt_payload = array(
										'browsertime' => $browsertime,
										'publish'     => 1,
										'product_id'  => $product_id,
										'data_values' => $data_alt_values_current_init,
									);

									$results_alt_init = apply_filters( 'wtai_save_alt_text_for_image_api', array(), $alt_payload );

									if ( $results_alt_init ) {
										$results_alt = array_merge( $results_alt, array_keys( $results_alt_init ) );

										$results[ $product_id ]['alt_text'] = array_keys( $results_alt_init );

										// Record last date activity.
										wtai_record_product_last_activity( $product_id, 'transfer' );

										// Record last date activity.
										$time = get_post_meta( $product_id, 'wtai_transfer_date', true );
										$results[ $product_id ]['wtai_transfer_date'] = sprintf(
											/* translators: %1$s: date  %2$s time */
											__( '%1$s at %2$s', 'writetext-ai' ),
											date_i18n( $wtai_date_format, $time ),
											date_i18n( $wtai_time_format, $time )
										);
									}
								}
							}
						}

						$has_transferred_data = false;
						if ( $results ) {
							$has_transferred_data = true;
						}

						if ( $results_alt ) {
							$has_transferred_data = true;
						}

						if ( ! $has_transferred_data ) {
							$message_token = __( 'Transfer failed because there are no generated texts yet for some of the products selected. Generate text first before transferring.', 'writetext-ai' );
						}
					} else {
						$no_data_to_transfer = 1;
						$message_token       = __( 'Transfer failed because there are no generated texts yet for some of the products selected. Generate text first before transferring.', 'writetext-ai' );
					}

					$html            = '';
					$jobs_user_ids   = array();
					$job_loader_data = array();
					if ( $bulk ) {
						$all_product_ids = ( false !== strpos( sanitize_text_field( wp_unslash( $_POST['all_product_ids'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['all_product_ids'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['all_product_ids'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification

						foreach ( $product_ids as $pid ) {
							wtai_record_bulk_transfer( $all_product_ids, $pid );
						}

						$show_hidden = isset( $_POST['show_hidden'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['show_hidden'] ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
						$jobs        = wtai_get_bulk_generate_jobs();

						$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, $show_hidden );

						$html            = $output['html'];
						$jobs_user_ids   = $output['jobs_user_ids'];
						$job_loader_data = $output['job_loader_data'];

						$has_error = 0;
						if ( $output['has_error'] ) {
							$has_error = 1;
						}
					}
				} else {
					$access          = 0;
					$html            = '';
					$jobs_user_ids   = array();
					$job_loader_data = array();
					$has_error       = 0;
				}
			} else {
				$access          = 1;
				$html            = '';
				$jobs_user_ids   = array();
				$job_loader_data = array();
				$has_error       = 1;
				$message_token   = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'results'                       => $results,
					'results_alt'                   => $results_alt,
					'access'                        => $access,
					'message'                       => $message_token,
					'api_request'                   => $stored_api_results,
					'html'                          => $html,
					'jobs_user_ids'                 => $jobs_user_ids,
					'job_loader_data'               => $job_loader_data,
					'has_error'                     => $has_error,
					'no_data_to_transfer'           => $no_data_to_transfer,
					'to_transfer_array'             => $to_transfer_array,
					'to_transfer_last_action_array' => $to_transfer_last_action_array,
					'data_alt_values'               => $data_alt_values,
					'data_alt_values_current'       => $data_alt_values_current,
					'product_ids'                   => $product_ids,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Add store grid text v2.
	 */
	public function add_store_grid_text_v2() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax               = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$results               = array();
		$results_alt           = array();
		$message_token         = '';
		$access                = 1;
		$no_data_to_transfer   = 0;
		$to_transfer_array     = array();
		$record_ids            = array();
		$batch_record_ids      = array();
		$bulk_transfer_results = array();
		$batch_no              = 0;
		$bulk_transfer_type    = '';
		$ip_whitelist          = array();
		$ping_api_results      = array();
		$api_results           = array();
		$request_id            = '';
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
					$current_user       = wp_get_current_user();
					$current_user_email = $current_user->user_email;
					$current_user_id    = $current_user->ID;

					$account_credit_details = wtai_get_account_credit_details( false, 'add_store_grid_text_v2' );
					$is_premium             = $account_credit_details['is_premium'];

					$is_premium = $is_premium ? '1' : '0';

					$doing_bulk_transfer = isset( $_POST['isDoingBulkTransfer'] ) ? sanitize_text_field( wp_unslash( $_POST['isDoingBulkTransfer'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification

					$record_ids       = ( isset( $_POST['record_ids'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_POST['record_ids'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['record_ids'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['record_ids'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
					$batch_record_ids = ( isset( $_POST['batch_record_ids'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_POST['batch_record_ids'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['batch_record_ids'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['batch_record_ids'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
					$fields           = ( isset( $_POST['fields'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_POST['fields'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['fields'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
					$batch_no         = isset( $_POST['batch_no'] ) ? sanitize_text_field( wp_unslash( $_POST['batch_no'] ) ) : '0'; // phpcs:ignore WordPress.Security.NonceVerification
					$action_type      = isset( $_POST['action_type'] ) ? sanitize_text_field( wp_unslash( $_POST['action_type'] ) ) : 'new'; // phpcs:ignore WordPress.Security.NonceVerification
					$batch_no         = intval( $batch_no );

					if ( ! $fields ) {
						$fields = array( 'page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph', 'alt_text' );
					}

					// Check if items are trash or deleted.
					$filtered_product_ids = array();
					$deleted_product_ids  = array();

					// Fetch all post statuses in a single query.
					if ( ! empty( $record_ids ) ) {
						global $wpdb;

						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$query = $wpdb->prepare(
							"SELECT ID, post_status FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_fill( 0, count( $record_ids ), '%d' ) ) . ')',
							$record_ids
						);

						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
						$post_statuses = $wpdb->get_results( $query, OBJECT_K );

						foreach ( $record_ids as $product_id ) {
							$post_status = isset( $post_statuses[ $product_id ] ) ? $post_statuses[ $product_id ]->post_status : '';
							if ( 'trash' === $post_status || '' === $post_status ) {
								$deleted_product_ids[] = $product_id;
							} else {
								$filtered_product_ids[] = $product_id;
							}
						}
					}

					if ( empty( $filtered_product_ids ) ) {
						$no_data_to_transfer = 1;
						$message_token       = __( 'No valid product/s found.', 'writetext-ai' );
					} else {
						$bulk_transfer_type = 'api_request';
						if ( 1 === count( $record_ids ) ) {
							$bulk_transfer_type = 'manual';
						}

						$ping_status = true;
						if ( 'api_request' === $bulk_transfer_type ) {
							$ping_results = wtai_rest_ping_status();
							$ping_status  = false === boolval( $ping_results['success'] ) ? false : true;
							$ip_whitelist = $ping_results['ip_whitelist'] ? $ping_results['ip_whitelist'] : array();
						}

						if ( ! $ping_status ) {
							$message_token = wtai_get_rest_ping_error_message( $ip_whitelist );

							$no_data_to_transfer = 1;
						} else {
							if ( 'manual' === $bulk_transfer_type && 'resume' === $action_type ) {
								// Resume if current user has active request.
								// Get current bulk transfer request of current user.
								$current_bulk_transfer_request = wtai_get_bulk_transfer_request_per_user( $current_user_id );
								if ( $current_bulk_transfer_request ) {
									// Get the remaining record ids.
									$completed_ids        = isset( $current_bulk_transfer_request['completed_ids'] ) ? $current_bulk_transfer_request['completed_ids'] : array();
									$remaining_record_ids = array_diff( $record_ids, $completed_ids );

									$batch_record_ids_array = array_chunk( $remaining_record_ids, 10 );
									$batch_record_ids       = $batch_record_ids_array[0];

									// I need to get the batch no where the request is paused.
									$batch_no = $current_bulk_transfer_request['batch_no'];
								}
							}

							$bulk_transfer_results = apply_filters( 'wtai_process_bulk_transfer', array(), $record_ids, $batch_record_ids, $fields, $batch_no, $bulk_transfer_type, $action_type );
							if ( $bulk_transfer_results ) {
								$has_data_to_transfer = $bulk_transfer_results['has_data_to_transfer'];
								$api_results          = $bulk_transfer_results['api_results'];

								if ( $api_results ) {
									if ( 200 !== intval( $api_results['http_header'] ) ) {
										$api_results = json_decode( $api_results['result'], true );
										if ( isset( $api_results['Error'] ) ) {
											$message_token       = $api_results['Error'];
											$no_data_to_transfer = 1;
										}
										if ( isset( $api_results['error'] ) ) {
											$message_token       = $api_results['error'];
											$no_data_to_transfer = 1;
										}
									} else {
										$api_results = json_decode( $api_results['result'], true );

										$request_id = $api_results['requestId'];

										if ( isset( $api_results['Error'] ) ) {
											$message_token       = $api_results['Error'];
											$no_data_to_transfer = 1;
										}
										if ( isset( $api_results['error'] ) ) {
											$message_token       = $api_results['error'];
											$no_data_to_transfer = 1;
										}
									}
								}
							} else {
								$has_data_to_transfer = false;
							}

							if ( ! $has_data_to_transfer ) {
								$no_data_to_transfer = 1;
								$message_token       = __( 'Transfer failed because there are no generated texts yet for the products selected. Generate text first before transferring.', 'writetext-ai' );
							}
						}
					}
				} else {
					$access    = 0;
					$has_error = 1;
				}
			} else {
				$access        = 1;
				$has_error     = 1;
				$message_token = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'results'               => $results,
					'results_alt'           => $results_alt,
					'access'                => $access,
					'message'               => $message_token,
					'has_error'             => $has_error,
					'no_data_to_transfer'   => $no_data_to_transfer,
					'record_ids'            => $record_ids,
					'batch_record_ids'      => $batch_record_ids,
					'batch_no'              => $batch_no,
					'bulk_transfer_results' => $bulk_transfer_results,
					'bulk_transfer_type'    => $bulk_transfer_type,
					'ping_api_results'      => $ping_api_results,
					'ping_api_result_data'  => $ping_api_result_data,
					'api_results'           => $api_results,
					'request_id'            => $request_id,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Save transfer or Save bulk text to API.
	 */
	public function add_store_bulk_text() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$results       = array();
		$message_token = '';
		$access        = 1;
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
					$web_token = apply_filters( 'wtai_web_token', '' );

					if ( $web_token ) {
						$product_id = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

						$fields = array();
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['data_fields'] ) ) {
							// phpcs:ignore WordPress.Security.NonceVerification
							if ( is_array( $_POST['data_fields'] ) ) {
								$fields = map_deep( wp_unslash( $_POST['data_fields'] ), 'wp_kses_post' ); // phpcs:ignore WordPress.Security.NonceVerification
							} else {
								// phpcs:ignore WordPress.Security.NonceVerification
								$fields = wp_kses( wp_unslash( $_POST['data_fields'] ), 'post' );
							}
						}

						$ids = array();
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['data_ids'] ) ) {
							// phpcs:ignore WordPress.Security.NonceVerification
							if ( is_array( $_POST['data_fields'] ) ) {
								$ids = map_deep( wp_unslash( $_POST['data_ids'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification
							} else {
								// phpcs:ignore WordPress.Security.NonceVerification
								$ids = sanitize_text_field( wp_unslash( $_POST['data_ids'] ) );
							}
						}

						$submittype  = isset( $_POST['submittype'] ) ? sanitize_text_field( wp_unslash( $_POST['submittype'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						$publish     = isset( $_POST['publish'] ) && sanitize_text_field( wp_unslash( $_POST['publish'] ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
						$browsertime = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

						$values = array(
							'browsertime' => $browsertime,
							'token'       => $web_token,
							'publish'     => $publish,
						);

						$has_text_id = 0;
						$api_payload = array();
						foreach ( $fields as $field_key => $field_value ) {
							if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
								/* Add alt attribute and srcset if it is available in the content */
								$field_value = wtai_normalize_paragraph_spacing( $field_value );
								$field_value = wtai_attach_image_data_to_content( $field_value, 'product', $product_id );

								$field_value = wtai_ensure_centered_images_display_block( $field_value );
							} else {
								$field_value = $field_value;
							}

							$api_payload[ $product_id ][ $field_key ] = array(
								'textId' => esc_attr( $ids[ $field_key ] ),
								'output' => $field_value,
							);

							if ( $ids[ $field_key ] ) {
								$has_text_id = 1;
							}
						}

						if ( $publish ) {
							// Tag as saved.
							$pre_values            = $values;
							$pre_values['publish'] = false;
							apply_filters( 'wtai_stored_generate_text', $api_payload, $pre_values );

							// Tag as reviewed.
							$pre_values['reviewed'] = true;
							apply_filters( 'wtai_stored_generate_text', $api_payload, $pre_values );
						}

						$api_results = apply_filters( 'wtai_stored_generate_text', $api_payload, $values );

						$wtai_date_format = get_option( 'date_format' );
						$wtai_time_format = get_option( 'time_format' );

						if ( 200 === intval( $api_results['http_header'] ) ) {
							$meta_post_date = ( $publish ) ? 'transfer' : 'generate';

							if ( $publish ) {
								$time                                    = get_post_meta( $product_id, 'wtai_generate_date', true );
								$results[ $product_id ]['generate_date'] = sprintf(
									/* translators: %1$s: date  %2$s time */
									__( '%1$s at %2$s', 'writetext-ai' ),
									date_i18n( $wtai_date_format, $time ),
									date_i18n( $wtai_time_format, $time )
								);
							}
							$time = get_post_meta( $product_id, 'wtai_' . $meta_post_date . '_date', true );
							$results[ $product_id ][ $meta_post_date . '_date' ] = sprintf(
								/* translators: %1$s: date  %2$s time */
								__( '%1$s at %2$s', 'writetext-ai' ),
								date_i18n( $wtai_date_format, $time ),
								date_i18n( $wtai_time_format, $time )
							);

							$combined_fields_for_saving = array();
							foreach ( $fields as $field_key => $field_value ) {
								$field = ( $publish ) ? $field_key : 'wtai_' . $field_key;

								// Get saved field value.
								$field_value = $api_payload[ $product_id ][ $field_key ]['output'];

								$results[ $product_id ][ $field ] = array(
									'trim'                => wp_trim_words( $field_value, 15, null ),
									'text'                => $field_value,
									'count'               => strlen( $field_value ),
									'words'               => str_word_count( $field_value ),
									'words_count'         => wtai_word_count( wp_strip_all_tags( $field_value ) ),
									'string_count'        => mb_strlen( wp_strip_all_tags( $field_value ), 'UTF-8' ),
									'string_count_credit' => mb_strlen( $field_value, 'UTF-8' ),
								);

								if ( $publish ) {
									$results[ $product_id ][ 'wtai_' . $field ] = array(
										'trim'  => wp_trim_words( $field_value, 15, null ),
										'text'  => $field_value,
										'count' => strlen( $field_value ),
										'words' => str_word_count( $field_value ),
									);

									$last_activity = ( 'bulk_transfer' === $submittype ) ? 'transfer' : 'edit';

									if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
										$combined_fields_for_saving[ $field_key ] = array(
											'field_value' => $field_value,
											'last_activity' => $last_activity,
										);
									} else {
										wtai_save_on_the_field( $product_id, $field_key, $field_value );
									}
								}

								$meta_values       = wtai_get_meta_values( $product_id, array( $field_key ) );
								$saved_field_value = $meta_values[ $field_key ];

								$results[ $product_id ][ $field ]['words_count']         = wtai_word_count( wp_strip_all_tags( $saved_field_value ) );
								$results[ $product_id ][ $field ]['string_count']        = mb_strlen( wp_strip_all_tags( $saved_field_value ), 'UTF-8' );
								$results[ $product_id ][ $field ]['string_count_credit'] = mb_strlen( $saved_field_value, 'UTF-8' );
								$results[ $product_id ][ $field ]['saved_field_value']   = $saved_field_value;
							}

							// Save product description and excerpt together to prevent issue with table locking.
							if ( $combined_fields_for_saving ) {
								wtai_save_product_description_and_excerpt( $product_id, $combined_fields_for_saving );

								foreach ( $combined_fields_for_saving as $field_key => $field_value ) {
									$meta_values       = wtai_get_meta_values( $product_id, array( $field_key ) );
									$saved_field_value = $meta_values[ $field_key ];

									$results[ $product_id ][ $field ]['words_count']         = wtai_word_count( wp_strip_all_tags( $saved_field_value ) );
									$results[ $product_id ][ $field ]['string_count']        = mb_strlen( wp_strip_all_tags( $saved_field_value ), 'UTF-8' );
									$results[ $product_id ][ $field ]['string_count_credit'] = mb_strlen( $saved_field_value, 'UTF-8' );
									$results[ $product_id ][ $field ]['saved_field_value']   = $saved_field_value;
								}
							}

							// Record last activity.
							$last_activity = ( 'bulk_transfer' === $submittype ) ? 'transfer' : 'edit';

							wtai_record_product_last_activity( $product_id, $last_activity );

							if ( $publish ) {
								$template_fields_keys = array_keys( $fields );

								// Lets save the template meta data.
								do_action( 'wtai_transfer_save_product_template_meta_data', $product_id, $template_fields_keys, $api_payload[ $product_id ] );
							}

							// Sync to all in one seo pack meta fields if it exists.
							$source = get_option( 'wtai_installation_source', '' );
							if ( $publish && ( 'all-in-one-seo-pack' === $source || 'all-in-one-seo-pack-pro' === $source ) ) {
								// Get all in one seo pack meta fields.
								wtai_sync_meta_to_all_in_one_seo_pack( $product_id );
							}
						} elseif ( ! $api_results ) {
							$publish_type_message = __( 'No record found yet for the text fields. Please generate text first before saving.', 'writetext-ai' );
							if ( $publish ) {
								$publish_type_message = __( 'No record found yet for the text fields. Please generate text first before transferring.', 'writetext-ai' );
							}

							$message_token = $publish_type_message;
						} elseif ( 200 !== intval( $api_results['http_header'] ) ) {
							$result_error = json_decode( $api_results['result'] );

							$message_token = $result_error->error;

							if ( ! $message_token ) {
								$message_token = $result_error->Error; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
							} else {
								$message_token = WTAI_GENERAL_ERROR_MESSAGE;
							}
						}
					} else {
						$message_token = 'expire_token';
					}
				} else {
					$access = 0;
				}
			} else {
				$message_token = WTAI_INVALID_NONCE_MESSAGE;
			}

			$account_credit_details = wtai_get_account_credit_details( false, 'add_store_bulk_text' );
			$is_premium             = $account_credit_details['is_premium'];

			$is_premium = $is_premium ? '1' : '0';

			echo wp_json_encode(
				array(
					'results'            => $results,
					'access'             => $access,
					'message'            => $message_token,
					'api_status_results' => $api_results,
					'has_text_id'        => $has_text_id,
					'is_premium'         => $is_premium,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get suggested audiences ajax callback.
	 */
	public function get_suggested_audience() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$result        = array();
		$message_token = '';
		$access        = 1;
		$success       = 0;
		$error         = 0;
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
					$web_token = apply_filters( 'wtai_web_token', '' );

					if ( $web_token ) {
						$product_id     = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$data_type      = isset( $_POST['data_type'] ) ? sanitize_text_field( wp_unslash( $_POST['data_type'] ) ) : 'Product'; // phpcs:ignore WordPress.Security.NonceVerification
						$clear_all_text = isset( $_POST['clearAllText'] ) ? sanitize_text_field( wp_unslash( $_POST['clearAllText'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$browsertime    = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$keywords       = isset( $_POST['keywords'] ) ? explode( '|', sanitize_text_field( wp_unslash( $_POST['keywords'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

						$values = array(
							'browsertime' => $browsertime,
							'token'       => $web_token,
							'keywords'    => $keywords,
							'type'        => $data_type,
						);

						$results = apply_filters( 'wtai_get_suggested_audiences_text', array(), $product_id, $values, $clear_all_text );
					} else {
						$message_token = 'expire_token';
					}
				} else {
					$access = 0;
				}

				$success = 1;
			} else {
				$message_token = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'results' => $results,
					'access'  => $access,
					'message' => $message_token,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Set custom audience ajax callback
	 */
	public function set_custom_audience_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$result        = array();
		$message_token = '';
		$access        = 1;
		$error         = 0;
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
					$web_token = apply_filters( 'wtai_web_token', '' );
					if ( $web_token ) {
						$product_id      = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$custom_audience = isset( $_POST['customAudience'] ) ? sanitize_text_field( wp_unslash( $_POST['customAudience'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$browsertime     = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$data_type       = isset( $_POST['data_type'] ) ? sanitize_text_field( wp_unslash( $_POST['data_type'] ) ) : 'Product'; // phpcs:ignore WordPress.Security.NonceVerification

						$values = array(
							'browsertime'    => $browsertime,
							'token'          => $web_token,
							'customAudience' => $custom_audience,
							'type'           => $data_type,
						);

						$results = apply_filters( 'wtai_set_custom_audience_text', array(), $product_id, $values );
					} else {
						$message_token = 'expire_token';
					}
				} else {
					$access = 0;
				}
			} else {
				$message_token = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'results' => $results,
					'access'  => $access,
					'message' => $message_token,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get generate queue progress.
	 */
	public function get_generate_queue_progress() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			$request_id = isset( $_POST['requestID'] ) ? sanitize_text_field( wp_unslash( $_POST['requestID'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( $request_id ) {
				$api_results = apply_filters( 'wtai_generate_product_bulk', array(), $request_id );

				if ( ! $api_results['queuedIds'] ) {
					$api_results['queuedIds'] = array();
				}

				if ( '1' === $api_results['completed'] ) {
					update_post_meta( $product_id, 'wtai_bulk_queue_id', '' );
				} else {
					$estimated_end_time = $api_results['estimatedEndTime'];
					$time_now           = strtotime( current_time( 'mysql' ) );
					$start_time         = $api_results['startTime'];

					// Get number of hours difference between startTime and estimatedEndTime.
					$diff  = abs( $time_now - strtotime( $estimated_end_time ) );
					$hours = floor( $diff / ( 60 * 60 ) );
					if ( $hours > 24 ) {
						update_post_meta( $product_id, 'wtai_bulk_queue_id', '' );

						$api_results_orig = $api_results;

						// Force stop queue if it takes more than 24 hours.
						$api_results = array(
							'error'            => 1,
							'hours'            => $hours,
							'estimated'        => strtotime( $estimated_end_time ),
							'start'            => strtotime( $start_time ),
							'diff'             => $diff,
							'time_now'         => $time_now,
							'queuedIds'        => $api_results['queuedIds'],
							'api_results_orig' => $api_results_orig,
						);
					} else {
						$api_results['hours']     = $hours;
						$api_results['estimated'] = strtotime( $estimated_end_time );
						$api_results['start']     = strtotime( $start_time );
						$api_results['diff']      = $diff;
						$api_results['time_now']  = $time_now;
					}
				}
			} else {
				$api_results = array(
					'error'     => 1,
					'queuedIds' => array(),
				);
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;

			$api_results = array(
				'error'     => 1,
				'queuedIds' => array(),
				'message'   => $message,
			);
		}

		echo wp_json_encode( $api_results );

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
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
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$show_hidden = isset( $_GET['show_hidden'] ) && ( 'yes' === $_GET['show_hidden'] ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$jobs        = wtai_get_bulk_generate_jobs();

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
	 * Retry bulk generate ajax callback.
	 */
	public function retry_bulk_generate() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		$access               = 1;
		$jobs_user_ids        = array();
		$job_loader_data      = array();
		$finished_product_ids = array();
		$all_pending_ids      = array();
		$has_error            = 0;
		$html                 = '';
		$message              = '';
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$request_id = isset( $_POST['requestID'] ) ? sanitize_text_field( wp_unslash( $_POST['requestID'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				if ( '' !== $request_id ) {
					$api_results = apply_filters( 'wtai_generate_product_bulk_retry', '', $request_id );

					$jobs = wtai_get_bulk_generate_jobs();

					$output = apply_filters( 'wtai_get_generate_bulk_data', array(), $jobs, false, $show_hidden );

					$html                 = $output['html'];
					$jobs_user_ids        = $output['jobs_user_ids'];
					$job_loader_data      = $output['job_loader_data'];
					$finished_product_ids = $output['finished_product_ids'];

					if ( $output['has_error'] ) {
						$has_error = 1;
					}
				}

				$all_pending_ids = wtai_get_all_pending_bulk_ids( $finished_product_ids );
			} else {
				$message   = WTAI_INVALID_NONCE_MESSAGE;
				$has_error = 1;
			}
		}

		echo wp_json_encode(
			array(
				'html'            => $html,
				'jobs_user_ids'   => $jobs_user_ids,
				'job_loader_data' => $job_loader_data,
				'all_pending_ids' => $all_pending_ids,
				'has_error'       => $has_error,
				'message'         => $message,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Generate alt text for images.
	 */
	public function get_generate_alt_text() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax        = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$results        = array();
		$api_results    = array();
		$access         = 1;
		$message_token  = '';
		$message_notice = '';

		if ( $is_ajax ) {
			if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
				if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
					$web_token = apply_filters( 'wtai_web_token', '' );

					if ( $web_token ) {
						$alt_image_ids = array();

						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['altimages'] ) ) {
							$alt_image_ids = ( false !== strpos( sanitize_text_field( wp_unslash( $_POST['altimages'] ) ), ',' ) ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['altimages'] ) ) ) : array( sanitize_text_field( wp_unslash( $_POST['altimages'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
						}

						$product_id  = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						$browsertime = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

						$keywords = array();
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['keywords'] ) ) {
							$keywords = isset( $_POST['keywords'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['keywords'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
						}

						// Handle alt images prompt.
						if ( $alt_image_ids ) {
							$api_results = apply_filters( 'wtai_generate_alt_text_for_images', array(), $product_id, $alt_image_ids, $keywords, $browsertime );

							if ( $api_results ) {
								$alt_images_generated_texts = array();
								foreach ( $api_results as $api_result ) {
									if ( isset( $api_result['texts'] ) ) {
										$alt_images_generated_texts = array_merge( $alt_images_generated_texts, $api_result['texts'] );
									}
								}

								$alt_images_parsed = array();
								foreach ( $alt_images_generated_texts as $alt_images_generated_text ) {
									$api_image_id = $alt_images_generated_text['imageId'];

									$alt_images_parsed[ $api_image_id ] = $alt_images_generated_text;
								}

								$processed_image_ids = array_keys( $alt_images_parsed );
								$failed_image_ids    = array_diff( $alt_image_ids, $processed_image_ids );

								/* translators: %1$s: Processed image ids, %2$s: total alt text images passed */
								$message_notice = sprintf( __( '%1$s out of %2$s image alt text/s were generated.', 'writetext-ai' ), count( $processed_image_ids ), count( $alt_image_ids ) );

								if ( count( $failed_image_ids ) > 0 ) {
									$failed_image_filenames = array();
									foreach ( $failed_image_ids as $failed_image_id ) {
										$image_url      = wp_get_attachment_url( $failed_image_id );
										$image_filename = basename( $image_url );

										$failed_image_filenames[] = $image_filename;
									}

									/* translators: %s: Failed image filenames */
									$message_notice .= ' <div class="alt-image-error-message" >' . sprintf( __( 'The following image/s are invalid: "%s". Please upload a different image and try again.', 'writetext-ai' ), implode( ', ', $failed_image_filenames ) ) . '</div>';
								}

								$results['altImages']      = $alt_images_parsed;
								$results['message_notice'] = $message_notice;
							}
						}
					} else {
						$message_token = 'expire_token';
					}
				} else {
					$message_token = WTAI_INVALID_NONCE_MESSAGE;
				}
			}
		}

		echo wp_json_encode(
			array(
				'results'     => $results,
				'access'      => $access,
				'message'     => $message_token,
				'is_premium'  => $is_premium,
				'api_results' => $api_results,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Transfer alt image text to WP platform
	 */
	public function transfer_image_alt_text() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$results       = array();
		$message_token = '';
		$access        = 1;
		$transfer_date = '';
		if ( $is_ajax ) {
			if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
				if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
					$web_token = apply_filters( 'wtai_web_token', '' );

					if ( $web_token ) {
						$product_id  = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						$submittype  = isset( $_POST['submittype'] ) ? sanitize_text_field( wp_unslash( $_POST['submittype'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
						$publish     = isset( $_POST['publish'] ) && sanitize_text_field( wp_unslash( $_POST['publish'] ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
						$browsertime = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
						$data_values = array();
						// phpcs:ignore WordPress.Security.NonceVerification
						if ( isset( $_POST['data_values'] ) ) {
							// phpcs:ignore WordPress.Security.NonceVerification
							if ( is_array( $_POST['data_values'] ) ) {
								$data_values = map_deep( wp_unslash( $_POST['data_values'] ), 'sanitize_textarea_field' ); // phpcs:ignore WordPress.Security.NonceVerification
							} else {
								// phpcs:ignore WordPress.Security.NonceVerification
								$data_values = sanitize_textarea_field( wp_unslash( $_POST['data_values'] ) );
							}
						}

						$payload = array(
							'browsertime' => $browsertime,
							'token'       => $web_token,
							'publish'     => $publish,
							'product_id'  => $product_id,
							'data_values' => $data_values,
						);

						$api_results = apply_filters( 'wtai_save_alt_text_for_image_api', array(), $payload );

						if ( $api_results ) {
							$meta_post_date = ( $publish ) ? 'transfer' : 'generate';

							$time          = get_post_meta( $product_id, 'wtai_' . $meta_post_date . '_date', true );
							$transfer_date = sprintf(
								/* translators: %1$s: date  %2$s time */
								__( '%1$s at %2$s', 'writetext-ai' ),
								date_i18n( get_option( 'date_format' ), $time ),
								date_i18n( get_option( 'time_format' ), $time )
							);
						}
					} else {
						$message_token = 'expire_token';
					}
				} else {
					$message_token = WTAI_INVALID_NONCE_MESSAGE;
				}
			} else {
				$access = 0;
			}
		}

		echo wp_json_encode(
			array(
				'results'       => $results,
				'access'        => $access,
				'message'       => $message_token,
				'data_values'   => $data_values,
				'api_results'   => $api_results,
				'transfer_date' => $transfer_date,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Submit feedback
	 */
	public function feedback_submit() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax                 = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$result                  = array();
		$message_token           = '';
		$access                  = 1;
		$error                   = 0;
		$error_alt_image_message = '';
		$api_results             = array();
		$api_results_parsed      = array();
		if ( $is_ajax ) {
			$field_type = isset( $_POST['fieldType'] ) ? sanitize_text_field( wp_unslash( $_POST['fieldType'] ) ) : '';
			$type       = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : '';

			$language = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : '';
			$language = str_replace( '_', '-', str_replace( '_formal', '', $language ) );

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai_feedback_nonce' ) ) {
				$api_field_key = apply_filters( 'wtai_field_conversion', trim( $field_type ), $type );

				$curl_params = array(
					'fieldType' => $api_field_key,
					'value'     => isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '',
					'textId'    => isset( $_POST['textId'] ) ? sanitize_text_field( wp_unslash( $_POST['textId'] ) ) : '',
					'language'  => $language,
					'rating'    => isset( $_POST['rating'] ) ? sanitize_text_field( wp_unslash( $_POST['rating'] ) ) : '',
					'comment'   => isset( $_POST['comment'] ) ? sanitize_text_field( wp_unslash( $_POST['comment'] ) ) : '',
					'type'      => ucfirst( $type ),
					'recordId'  => isset( $_POST['recordId'] ) ? sanitize_text_field( wp_unslash( $_POST['recordId'] ) ) : '',
				);

				$curl_params['storeId'] = wtai_get_store_id();

				$web_token = apply_filters( 'wtai_web_token', '' );

				$headers = array(
					'Cache-Control'   => 'no-cache',
					'Host'            => wtai_get_api_base_url(),
					'Authorization'   => 'Bearer ' . $web_token,
					'Content-Type'    => 'application/json',
					'Accept-Language' => $language,
				);

				if ( '' === $curl_params['rating'] ) {
					$settings = array(
						'remote_url' => 'https://' . wtai_get_api_base_url() . '/text/Feedback?' . http_build_query( $curl_params ),
					);

					$api_results = apply_filters( 'wtai_get_data_via_api', array(), array(), $settings, $headers, 'DELETE' );

				} else {

					$settings = array(
						'remote_url' => 'https://' . wtai_get_api_base_url() . '/text/Feedback/Submit',
					);

					$api_results = apply_filters( 'wtai_get_data_via_api', array(), wp_json_encode( $curl_params ), $settings, $headers, 'POST' );
				}

				$results = 0;
				if ( 200 === intval( $api_results['http_header'] ) ) {
					$results = 1;

					$api_results_parsed = json_decode( $api_results['result'] );
				}
			} else {
				$message_token = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success'            => 1,
					'results'            => $results,
					'access'             => $access,
					'message'            => $message_token,
					'api_results'        => $api_results,
					'api_results_parsed' => $api_results_parsed,
				)
			);
			exit();
		}
	}

	/**
	 * Load delayed grid list API values.
	 */
	public function get_grid_api_text_values() {
		define( 'WTAI_DOING_AJAX', true );

		$reference_product_list_parsed = array();
		$total_count                   = 0;
		$max_page                      = 0;
		$excluded_in_search            = array();
		$ko_in_progress_ids            = array();
		$ko_failed_ids                 = array();
		$api_results                   = array();
		$api_values                    = array();
		$ko_grid_data_api_results      = array();
		$ko_grid_data_array            = array();
		$available_credit_label        = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			$record_type          = isset( $_REQUEST['record_type'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
			$record_ids           = isset( $_REQUEST['record_ids'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['record_ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$check_ko_in_progress = isset( $_REQUEST['check_ko_in_progress'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['check_ko_in_progress'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$sync_dates           = isset( $_REQUEST['sync_dates'] ) ? intval( sanitize_text_field( wp_unslash( $_REQUEST['sync_dates'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$load_transfer_data   = isset( $_REQUEST['load_transfer_data'] ) ? intval( sanitize_text_field( wp_unslash( $_REQUEST['load_transfer_data'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			$refresh_credits      = isset( $_REQUEST['refresh_credits'] ) ? intval( sanitize_text_field( wp_unslash( $_REQUEST['refresh_credits'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

			$record_ids_array = explode( ',', $record_ids );

			$check_ko_in_progress = intval( $check_ko_in_progress );

			$locale_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

			$language = isset( $_REQUEST['wtai_language'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['wtai_language'] ) ) : $locale_language; // phpcs:ignore WordPress.Security.NonceVerification

			$date_format = get_option( 'date_format' );
			$time_format = get_option( 'time_format' );

			if ( 'product' === $record_type ) {
				$meta_keys = apply_filters( 'wtai_fields', array() );
				$meta_keys = array_keys( $meta_keys );

				$fields = array(
					'fields'         => $meta_keys,
					'single_value'   => 1,
					'force_language' => $language,
				);

				$api_record_per_page = 10;
				$api_total_records   = count( $record_ids_array );
				$api_max_page        = ceil( $api_total_records / $api_record_per_page );

				for ( $api_page_no = 1; $api_page_no <= $api_max_page; $api_page_no++ ) {
					$batch_record_ids = array_slice( $record_ids_array, ( ( $api_page_no - 1 ) * $api_record_per_page ), $api_record_per_page );

					$batch_api_results = apply_filters( 'wtai_generate_product_text', array(), implode( ',', $batch_record_ids ), $fields );

					if ( $batch_api_results ) {
						foreach ( $batch_api_results as $api_record_id => $api_record ) {
							$api_results[ $api_record_id ] = $api_record;
						}
					}
				}

				// Parse results.
				$column_objs      = $this->get_fields_list();
				$column_objs_keys = array_keys( $column_objs );

				$meta_source_title     = wtai_get_meta_key_source( 'title' );
				$meta_source_desc      = wtai_get_meta_key_source( 'desc' );
				$meta_source_opengraph = wtai_get_meta_key_source( 'opengraph' );

				foreach ( $record_ids_array as $record_id ) {
					$row = array();

					foreach ( $column_objs as $column_obj_key => $column_obj_value ) {

						switch ( $column_obj_key ) {
							case 'page_title':
								$column_name = $meta_source_title;
								break;
							case 'page_description':
								$column_name = $meta_source_desc;
								break;
							case 'open_graph':
								$column_name = $meta_source_opengraph;
								break;
							default:
								$column_name = $column_obj_key;
								break;
						}

						$api_date                     = '';
						$generated_date_formatted     = '';
						$api_date_timestamp_formatted = '';
						if ( isset( $api_results[ $record_id ][ $column_obj_key ][0]['date'] ) ) {
							$api_date = $api_results[ $record_id ][ $column_obj_key ][0]['date'];
						}

						$current_generated_date = get_post_meta( $record_id, 'wtai_generate_date', true );

						if ( ( 1 === $sync_dates && $api_date ) || ( '' === $current_generated_date && $api_date ) ) {
							$api_date_timestamp               = strtotime( get_date_from_gmt( $api_date, 'Y-m-d H:i:s' ) );
							$api_date_timestamp_formatted     = get_date_from_gmt( $api_date, 'Y-m-d H:i:s' );
							$api_date_timestamp_formatted_gmt = get_date_from_gmt( $api_date, 'Y-m-d H:i:s', true );

							update_post_meta( $record_id, 'wtai_generate_date', $api_date_timestamp );

							$generated_date_formatted = sprintf(
								/* translators: %1$s: date, %2$s: time */
								__( '%1$s at %2$s', 'writetext-ai' ),
								date_i18n( $date_format, $api_date_timestamp ),
								date_i18n( $time_format, $api_date_timestamp )
							);
						}

						$row[ 'wtai_' . $column_obj_key . '_generated_date' ] = $generated_date_formatted;

						if ( 'page_title' === $column_obj_key ) {
							$api_content = '';
							if ( isset( $api_results[ $record_id ][ $column_obj_key ][0]['value'] ) ) {
								$api_content = str_replace( "\\'", "'", $api_results[ $record_id ][ $column_obj_key ][0]['value'] );
								$api_content = str_replace( '\\"', '"', $api_content );
							}

							$row[ 'wtai_' . $column_obj_key ]           = $api_content;
							$row[ 'wtai_' . $column_obj_key . '_full' ] = $api_content;
							if ( $row[ 'wtai_' . $column_obj_key ] ) {
								$row[ 'wtai_' . $column_obj_key ] = wp_trim_words( $row[ 'wtai_' . $column_obj_key ], 15, null );
							}

							$api_content = wpautop( nl2br( $api_content ) );
						} else {
							$api_content = '';
							if ( isset( $api_results[ $record_id ][ $column_obj_key ][0]['value'] ) ) {
								$api_content = str_replace( "\\'", "'", $api_results[ $record_id ][ $column_obj_key ][0]['value'] );
								$api_content = str_replace( '\\"', '"', $api_content );
							}

							$api_content = wtai_render_template_text( $api_content, $column_obj_key );

							$row[ 'wtai_' . $column_obj_key ]           = $api_content;
							$row[ 'wtai_' . $column_obj_key . '_full' ] = $api_content;
							$row[ 'wtai_' . $column_obj_key ]           = ( $row[ 'wtai_' . $column_obj_key ] ) ? wp_trim_words( $row[ 'wtai_' . $column_obj_key ], 15, null ) : '';
						}
					}

					if ( 1 === $load_transfer_data ) {

						$meta_values = wtai_get_meta_values( $record_id, $column_objs_keys );

						foreach ( $meta_values as $field => $meta_value ) {
							$trimmed_meta_value = wp_trim_words( $meta_value, 15 );

							$row[ 'transfer_' . $field ] = $trimmed_meta_value;
						}

						$transfer_date = get_post_meta( $record_id, 'wtai_transfer_date', true );

						$transfer_date_formatted = sprintf(
							/* translators: %1$s: date  %2$s time */
							__( '%1$s at %2$s', 'writetext-ai' ),
							date_i18n( $date_format, $transfer_date ),
							date_i18n( $time_format, $transfer_date )
						);

						$row['transfer_date'] = $transfer_date_formatted;
					}

					$api_values[ $record_id ] = $row;
				}
			} elseif ( 'category' === $record_type ) {
				global $wtai_product_category;
				$column_objs = $wtai_product_category->get_category_fields_list();

				$api_results         = array();
				$api_record_per_page = 10;
				$api_total_records   = count( $record_ids_array );
				$api_max_page        = ceil( $api_total_records / $api_record_per_page );

				$api_results = array();

				for ( $api_page_no = 1; $api_page_no <= $api_max_page; $api_page_no++ ) {
					$batch_ids = array_slice( $record_ids_array, ( ( $api_page_no - 1 ) * $api_record_per_page ), $api_record_per_page );

					$batch_api_results = apply_filters( 'wtai_generate_category_text', array(), implode( ',', $batch_ids ), $fields );

					if ( $batch_api_results ) {
						foreach ( $batch_api_results as $api_record_id => $api_record ) {
							$api_results[ $api_record_id ] = $api_record;
						}
					}
				}

				foreach ( $record_ids_array as $record_id ) {
					$row = array();

					foreach ( $column_objs as $column_obj_key => $column_obj_value ) {
						$column_name = $column_obj_key;

						$api_content = ''; // To be fetched from the API.
						if ( isset( $api_results[ $record_id ] ) ) {
							$api_content = $api_results[ $record_id ][ $column_obj_key ][0]['value'];
						}

						$api_content = wtai_render_template_text( $api_content, $column_obj_key );

						$row[ 'wtai_' . $column_obj_key . '_full' ] = $api_content;
						$row[ 'wtai_' . $column_obj_key ]           = ( $api_content ) ? wp_trim_words( $api_content, 15, '...' ) : '';

						$api_date                     = '';
						$generated_date_formatted     = '';
						$api_date_timestamp_formatted = '';
						if ( isset( $api_results[ $record_id ][ $column_obj_key ][0]['date'] ) ) {
							$api_date = $api_results[ $record_id ][ $column_obj_key ][0]['date'];
						}

						$current_generated_date = get_term_meta( $record_id, 'wtai_generate_date', true );

						if ( ( 1 === $sync_dates && $api_date ) || ( '' === $current_generated_date && $api_date ) ) {
							$api_date_timestamp               = strtotime( get_date_from_gmt( $api_date, 'Y-m-d H:i:s' ) );
							$api_date_timestamp_formatted     = get_date_from_gmt( $api_date, 'Y-m-d H:i:s' );
							$api_date_timestamp_formatted_gmt = get_date_from_gmt( $api_date, 'Y-m-d H:i:s', true );

							update_term_meta( $record_id, 'wtai_generate_date', $api_date_timestamp );

							$generated_date_formatted = sprintf(
								/* translators: %1$s: date, %2$s: time */
								__( '%1$s at %2$s', 'writetext-ai' ),
								date_i18n( $date_format, $api_date_timestamp ),
								date_i18n( $time_format, $api_date_timestamp )
							);
						}

						$row[ 'wtai_' . $column_obj_key . '_generated_date' ] = $generated_date_formatted;
					}

					$api_values[ $record_id ] = $row;
				}
			}

			// Get traffic potential and target keywords.
			$ko_grid_data_output = wtai_get_ko_grid_data( $record_type, $record_ids_array, array() );

			$ko_grid_data_api_results = $ko_grid_data_output['ko_grid_data_api_results'];
			$ko_grid_data_array       = $ko_grid_data_output['ko_grid_data_array'];

			$ko_in_progress_ids = array();
			$ko_failed_ids      = array();
			$ko_pending_ids     = array();

			foreach ( $ko_grid_data_api_results as $ko_api_result_data ) {
				$ko_record_id = intval( $ko_api_result_data['recordId'] );

				if ( 'Failed' === $ko_api_result_data['status'] ) {
					$ko_failed_ids[] = $ko_record_id;
				} elseif ( 'Pending' === $ko_api_result_data['status'] ) {
					$ko_pending_ids[] = $ko_record_id;
				} elseif ( 'Running' === $ko_api_result_data['status'] || 'InProgress' === $ko_api_result_data['status'] ) {
					$ko_in_progress_ids[] = $ko_record_id;
				}
			}

			if ( $refresh_credits ) {
				$account_credit_details = wtai_get_account_credit_details( true, 'get_grid_api_text_values' );
				$available_credit_count = $account_credit_details['available_credits'];
				$available_credit_label = wtai_get_available_credit_label( $available_credit_count );
			}
		}

		wp_send_json(
			array(
				'api_results'              => $api_results,
				'api_values'               => $api_values,
				'ko_in_progress_ids'       => $ko_in_progress_ids,
				'ko_failed_ids'            => $ko_failed_ids,
				'ko_pending_ids'           => $ko_pending_ids,
				'ko_grid_data_api_results' => $ko_grid_data_api_results,
				'ko_grid_data_array'       => $ko_grid_data_array,
				'available_credit_label'   => $available_credit_label,
			)
		);

		unset( $api_results );
		unset( $api_values );
		unset( $ko_in_progress_ids );
		unset( $ko_failed_ids );
		unset( $ko_grid_data_api_results );
		unset( $ko_grid_data_array );

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Show freemium popup ajax.
	 */
	public function show_freemium_popup_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$free_premium_popup_html = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-banner-popup-nonce' ) ) {
			$free_premium_popup_html = wtai_get_fremium_popup_html();
		}

		wp_send_json(
			array(
				'free_premium_popup_html' => $free_premium_popup_html,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Show v2 popup banner ajax.
	 */
	public function show_v2_popup_banner_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$v2_popup_banner_html = '';
		$banner_type          = '';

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
					$free_premium_credits = $account_credit_details['free_premium_credits'];

					if ( $free_premium_credits ) {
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

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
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

			// Get tier banners.
			$banner_data = wtai_get_tier_banner_html( $account_credit_details );

			$banner_type          = $banner_data['banner_type'];
			$v2_popup_banner_html = $banner_data['banner_html'];

			$is_token_expired = wtai_is_token_expired() ? '1' : '0'; // Maybe move this to its own AJAX action.

			// V2 popup banner.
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

		unset( $free_premium_popup_html );
		unset( $v2_popup_banner_html );
		unset( $banner_type );
		unset( $account_credit_details );
		unset( $is_premium );

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Close v2 popup banner ajax.
	 */
	public function close_v2_popup_banner_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$api_results = array();

		$success = 0;

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-banner-popup-nonce' ) ) {
			$banner_type = isset( $_REQUEST['banner_type'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['banner_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

			$set_welcome_banner = false;
			if ( 'welcome-v2' === $banner_type ) {
				$set_welcome_banner = true;
				$success            = 1;
			} elseif ( 'free-to-premium' === $banner_type ) {
				$api_results = apply_filters( 'wtai_set_free_to_premium_flag', array() );
			} elseif ( 'free-to-freemium' === $banner_type ) {
				// Do API call to close the popup.
				$api_results = apply_filters( 'wtai_record_freemium_seen_api', array() );
			} else {
				// Close tier popup flag if applicable.
				$api_results = apply_filters( 'wtai_set_tier_flag', array(), $banner_type );
			}

			if ( $api_results && 200 === intval( $api_results['http_header'] ) ) {
				$set_welcome_banner = true;
				$success            = 1;

				// Refresh the credit account details transient.
				if ( defined( 'WTAI_CREDIT_ACCOUNT_DETAILS' ) ) {
					define( 'WTAI_CREDIT_ACCOUNT_DETAILS', wtai_get_account_credit_details( true, 'close_v2_popup_banner_ajax' ) );
				}
			}

			// Set welcome banner flag.
			if ( $set_welcome_banner ) {
				$current_version = wtai_get_version( true );

				$current_version_array = explode( '.', $current_version );
				$current_version       = $current_version_array[0] . '.' . $current_version_array[1];

				$current_version_slug = str_replace( '.', '_', $current_version );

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

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * V2 popup placeholder.
	 */
	public function v2_popup_placeholder() {
		$nonce = wp_create_nonce( 'wtai-banner-popup-nonce' );

		echo '<div class="wtai-v2-popup-placeholder" style="display: none;" data-nonce="' . esc_attr( $nonce ) . '" ></div>';
	}

	/**
	 * Save additional prompt AJAX.
	 */
	public function save_additional_prompt() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$message_token = '';
		$access        = 1;
		$error         = 0;
		if ( $is_ajax ) {
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$value       = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				// Only apply wp_slash if the value is a string containing backslashes.
				if ( is_string( $value ) && false !== strpos( $value, '\\' ) ) {
					$value = wp_slash( $value );
				}

				if ( 'product' === $record_type ) {
					update_post_meta( $record_id, 'wtai_additional_prompt', $value );
				} elseif ( 'category' === $record_type ) {
					update_term_meta( $record_id, 'wtai_additional_prompt', $value );
				}
			} else {
				$message_token = WTAI_INVALID_NONCE_MESSAGE;
			}

			echo wp_json_encode(
				array(
					'success' => 1,
					'access'  => $access,
					'message' => $message_token,
				)
			);
			exit();
		}
	}

	/**
	 * Sync product attribute preferences to user meta with one-time execution flag.
	 */
	public function sync_product_attribute_user_preference() {
		// Only run on write-text-ai page.
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && 'write-text-ai' === $_GET['page'] ) {
			// Check if version constant is defined and version requirement is met.
			if ( ! defined( 'WTAI_VERSION' ) || version_compare( WTAI_VERSION, '2.1', '<' ) ) {
				return;
			}

			$user_id = get_current_user_id();

			if ( $user_id ) {
				// Check if we've already run this sync.
				$has_synced = wtai_get_user_meta( $user_id, 'wtai_product_attribute_sync_done', true );

				// Only proceed if sync hasn't been done.
				if ( 0 === intval( $has_synced ) ) {
					// Setup WP_Query arguments.
					$args = array(
						'post_type'      => 'product',
						'posts_per_page' => -1,
						'fields'         => 'ids',
						'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
							array(
								'key'     => 'wtai_product_attribute_preference',
								'compare' => 'EXISTS',
							),
							array(
								'key'     => 'wtai_product_attribute_preference',
								'compare' => '!=',
								'value'   => '',
							),
						),
					);

					// Get all products with the meta key.
					$query = new WP_Query( $args );

					// Initialize array to store consolidated preferences.
					$consolidated_preferences = array();

					// Process each product.
					if ( $query->have_posts() ) {
						foreach ( $query->posts as $post_id ) {
							$preferences = get_post_meta( $post_id, 'wtai_product_attribute_preference', true );

							// If we have valid array of preferences.
							if ( is_array( $preferences ) ) {
								foreach ( $preferences as $preference ) {
									if ( ! empty( $preference ) && is_string( $preference ) ) {
										$consolidated_preferences[] = trim( $preference );
									}
								}
							}
						}
					}

					// Clean up the array.
					$consolidated_preferences = array_unique( $consolidated_preferences );
					$consolidated_preferences = array_filter( $consolidated_preferences );
					sort( $consolidated_preferences );
					$consolidated_preferences = array_values( $consolidated_preferences );

					// Save preferences and set sync flag.
					wtai_update_user_meta( $user_id, 'wtai_product_attribute_preference', $consolidated_preferences );
					wtai_update_user_meta( $user_id, 'wtai_product_attribute_sync_done', '1' );
				}
			}
		}
	}

	/**
	 * Handling for aioseo_get_post.
	 *
	 * @param object $post Post object.
	 * @return object Post object.
	 */
	public function handling_for_aioseo_get_post( $post ) {
		if ( ! $post ) {
			return $post;
		}

		$source = get_option( 'wtai_installation_source', '' );

		// Return if the source is not set.
		if ( '' === $source ) {
			return $post;
		}

		$post_id = $post->post_id;

		// Check if the post is a product.
		$post_type = get_post_type( $post_id );
		if ( 'product' !== $post_type ) {
			return $post;
		} else {
			$key_title       = wtai_get_meta_key_source( 'title' );
			$key_description = wtai_get_meta_key_source( 'desc' );
			$key_open_graph  = wtai_get_meta_key_source( 'opengraph' );

			$page_title       = get_post_meta( $post_id, $key_title, true );
			$page_description = get_post_meta( $post_id, $key_description, true );
			$open_graph       = get_post_meta( $post_id, $key_open_graph, true );

			if ( $page_title && ! is_array( $page_title ) ) {
				$post->title         = $page_title;
				$post->og_title      = $page_title;
				$post->twitter_title = $page_title;
			}

			if ( $page_description && ! is_array( $page_description ) ) {
				$post->description         = $page_description;
				$post->og_description      = $page_description;
				$post->twitter_description = $page_description;
			}

			if ( $open_graph && ! is_array( $open_graph ) ) {
				$post->og_description      = $open_graph;
				$post->twitter_description = $open_graph;
			}
		}

		return $post;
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
		$auto_transfer_time_label   = '';
		$product_research_enabled   = 'no';
		$include_featured_image     = 'no';
		if ( $is_ajax ) {
			$current_user_id = get_current_user_id();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$language   = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$bulk_type  = isset( $_POST['bulk_type'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$reset      = isset( $_POST['reset'] ) ? sanitize_text_field( wp_unslash( $_POST['reset'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$is_ko_only = isset( $_POST['is_ko_only'] ) ? sanitize_text_field( wp_unslash( $_POST['is_ko_only'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$reset      = intval( $reset );
				$is_ko_only = intval( $is_ko_only );

				if ( 1 === $reset ) {
					$bulk_options_defaults = wtai_get_product_bulk_generate_default_settings();

					wtai_update_product_bulk_generate_user_preference( $bulk_options_defaults, $is_ko_only, $bulk_type, true );

					wtai_update_user_meta( $current_user_id, 'wtai_bulk_generate_text_field_user_preference', '' );

					// Update the product research enabled.
					$product_research_enabled = apply_filters( 'wtai_global_settings', 'wtai_enable_product_research' );
					wtai_set_product_research_user_preference( $product_research_enabled );

					// Update the include featured image in generation.
					wtai_update_user_meta( $current_user_id, 'wtai_include_featured_image_in_generation', '1' );
				}

				$bulk_user_preference = wtai_get_product_bulk_generate_user_preference();

				$product_description_length = array(
					'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' ),
					'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' ),
				);

				$product_excerpt_length = array(
					'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' ),
					'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' ),
				);

				$auto_transfer_time       = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_time' );
				$auto_transfer_time_label = $auto_transfer_time . ' ' . wtai_get_wordpress_timezone_offset();

				$product_research_enabled = wtai_get_product_research_user_preference();

				$include_featured_image_bool = wtai_get_generation_featured_image_user_preference();
				$include_featured_image      = $include_featured_image_bool ? 'yes' : 'no';
			}
		}

		echo wp_json_encode(
			array(
				'bulk_user_preference'       => $bulk_user_preference,
				'product_description_length' => $product_description_length,
				'product_excerpt_length'     => $product_excerpt_length,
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
	 * Check keyword cannibalization urls.
	 */
	public function check_keyword_cannibalization_urls() {
		define( 'WTAI_DOING_AJAX', true );

		$wtai_slugs   = array();
		$redirect_url = '';

		$success = 0;

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-check-keyword-cannibalization-urls' ) ) {
			$urls       = isset( $_REQUEST['urls'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['urls'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$wtai_slugs = explode( ',', $urls );

			$site_url = site_url();
			$site_url = trailingslashit( $site_url );

			$all_network_domains = wtai_get_all_network_domains();

			$products_ids        = array();
			$categories_ids      = array();
			$cms_links           = array();
			$matched_slugs_array = array();
			foreach ( $wtai_slugs as $wtai_original_slug ) {
				// Check if the slug is a complete url.
				if ( filter_var( $wtai_original_slug, FILTER_VALIDATE_URL ) ) {
					$wtai_slug_url = $wtai_original_slug;
					$wtai_slug_url = trailingslashit( $wtai_slug_url );
				} else {
					// remove leading and trailing slashes from wtai_slug.
					$wtai_slug = trim( $wtai_original_slug, '/' );

					$wtai_slug_url = $site_url . $wtai_slug;
					$wtai_slug_url = trailingslashit( $wtai_slug_url );
				}

				foreach ( $all_network_domains as $network_domain ) {
					$network_domain_url = $network_domain['url'];

					// Skip if the site url is not in the network domain url.
					if ( strpos( $network_domain_url, $site_url ) === false ) {
						continue;
					}

					// Match the url with the network domains.
					$matched_domain          = false;
					$is_sub_domain           = false;
					$sub_domain_id           = 0;
					$matched_domain_type     = '';
					$matched_domain_language = '';
					if ( strpos( $wtai_slug_url, $network_domain_url ) !== false ) {
						$matched_domain          = $network_domain_url;
						$matched_domain_type     = $network_domain['type'];
						$matched_domain_language = $network_domain['lang'];

						if ( get_current_blog_id() !== $network_domain['site_id'] ) {
							$is_sub_domain = true;
							$sub_domain_id = $network_domain['site_id'];
						}
					}

					if ( $matched_domain ) {
						if ( $is_sub_domain ) {
							switch_to_blog( $sub_domain_id );
						}

						// Get post id from url.
						$post_id = url_to_postid( $wtai_slug_url );

						if ( ! $post_id ) {
							if ( 'wpml' === $matched_domain_type ) {
								global $sitepress;

								$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $matched_domain_language );

								$post_id = url_to_postid( $wtai_slug_url );

								$switch_lang->restore_lang();

								// Check if `url_to_postid` returned a valid post ID.
								if ( 0 === $post_id ) {
									// Extract slug from the URL similar to WPML.
									$url_path = wp_parse_url( $wtai_slug_url, PHP_URL_PATH );
									$slug     = basename( $url_path );

									// Query based on slug and language.
									$args = array(
										'name'        => $slug,
										'post_type'   => 'product', // Or appropriate post type.
										'numberposts' => -1,
									);
									$post = get_posts( $args );

									if ( $post ) {
										foreach ( $post as $post_item ) {
											$post_id_found = $post_item->ID;

											// Get the language of the post in wpml.
											$post_found_language_code = apply_filters(
												'wpml_element_language_code',
												null,
												array(
													'element_id'   => $post_id_found,
													'element_type' => 'post',
												)
											);

											if ( $post_found_language_code === $matched_domain_language ) {
												$post_id = $post_id_found;
												break;
											}
										}
									} else {
										$post_id = 0;
									}
								}
							} elseif ( 'polylang' === $matched_domain_type ) {
								// Extract slug from the URL similar to WPML.
								$url_path = wp_parse_url( $wtai_slug_url, PHP_URL_PATH );
								$slug     = basename( $url_path );

								// Query based on slug and language.
								$args = array(
									'name'        => $slug,
									'post_type'   => 'product', // Or appropriate post type.
									'numberposts' => 1,
									'lang'        => $matched_domain_language, // Polylang function for language.
								);
								$post = get_posts( $args );

								if ( $post ) {
									$post_id = $post[0]->ID;

									// Translate to the current language.
									$post_id = pll_get_post( $post_id, $matched_domain_language );
								} else {
									$post_id = 0;
								}
							} elseif ( $is_sub_domain ) {
								// Extract slug from the URL similar to WPML.
								$url_path = wp_parse_url( $wtai_slug_url, PHP_URL_PATH );
								$slug     = basename( $url_path );

								// Query based on slug and language.
								$args = array(
									'name'        => $slug,
									'post_type'   => 'product', // Or appropriate post type.
									'numberposts' => 1,
								);
								$post = get_posts( $args );

								if ( $post ) {
									$post_id = $post[0]->ID;
								} else {
									$post_id = 0;
								}
							}
						}

						// Check if post id is type of product.
						$post = null;
						if ( $post_id ) {
							if ( 'wpml' === $matched_domain_type ) {
								global $sitepress;

								$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $matched_domain_language );

								$post = get_post( $post_id );

								$switch_lang->restore_lang();
							} else {
								$post = get_post( $post_id );
							}
						}

						if ( $post && 'product' === $post->post_type ) {
							if ( 'wpml' === $matched_domain_type ) {
								global $sitepress;

								$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $matched_domain_language );

								$product_found_url = get_permalink( $post_id );

								$switch_lang->restore_lang();
							} else {
								$product_found_url = get_permalink( $post_id );
							}

							// Parse the URL into its components.
							$url_parts = wp_parse_url( $product_found_url );

							// Rebuild the URL without any query parameters.
							$product_found_url = $url_parts['scheme'] . '://' . $url_parts['host'] . $url_parts['path'];

							if ( $product_found_url === $wtai_slug_url ) {
								$products_ids[ $matched_domain ][] = $post_id;

								if ( ! in_array( $wtai_original_slug, $matched_slugs_array, true ) ) {
									$matched_slugs_array[] = $wtai_original_slug;
								}
							} elseif ( $is_sub_domain ) {
								$products_ids[ $matched_domain ][] = $post_id;

								if ( ! in_array( $wtai_original_slug, $matched_slugs_array, true ) ) {
									$matched_slugs_array[] = $wtai_original_slug;
								}
							}
						} else {
							// Extract slug from the URL similar to WPML.
							$url_path = wp_parse_url( $wtai_slug_url, PHP_URL_PATH );
							$slug     = basename( $url_path );

							$slug_base_url = '';

							// Parse the URL to extract components.
							$url_parts = wp_parse_url( $wtai_slug_url );

							// Initialize base URL with scheme and host.
							$slug_base_url = $url_parts['scheme'] . '://' . $url_parts['host'] . '/';

							// Check if there is an additional path component.
							if ( ! empty( $url_parts['path'] ) ) {
								$path_parts = explode( '/', trim( $url_parts['path'], '/' ) );

								// Append first path component if it exists.
								if ( ! empty( $path_parts[0] ) ) {
									$slug_base_url .= $path_parts[0] . '/';
								}
							}

							// Get category id from url slug.
							$category = get_term_by( 'slug', $slug, 'product_cat' );

							// Switch to the matched language in polylang to get the category id.
							if ( 'polylang' === $matched_domain_type ) {
								$original_language = pll_current_language();

								wtai_switch_polylang_language( $matched_domain_language );

								$category = get_term_by( 'slug', $slug, 'product_cat' );

								wtai_switch_polylang_language( $original_language );
							}

							$category_found = false;
							if ( $category && ! is_wp_error( $category ) ) {
								$category_id = $category->term_id;

								if ( 'wpml' === $matched_domain_type ) {
									$category_id = apply_filters( 'wpml_object_id', $category_id, 'product_cat', true, $matched_domain_language );

									global $sitepress;

									$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $matched_domain_language );

									$category_url = get_term_link( $category_id, 'product_cat' );

									$switch_lang->restore_lang();

									if ( strpos( $category_url, $slug_base_url ) === false ) {
										$category_url = '';
									}
								} elseif ( 'polylang' === $matched_domain_type ) {
									$category_id = pll_get_term( $category_id, $matched_domain_language );

									$original_language = pll_current_language();

									wtai_switch_polylang_language( $matched_domain_language );

									$category_url = get_term_link( $category_id, 'product_cat' );

									wtai_switch_polylang_language( $original_language );

									if ( strpos( $category_url, $slug_base_url ) === false ) {
										$category_url = '';
									}
								} else {
									$category_url = get_term_link( $category_id, 'product_cat' );

									// Parse the URL into its components.
									$url_parts = wp_parse_url( $category_url );

									// Rebuild the URL without any query parameters.
									$category_url = $url_parts['scheme'] . '://' . $url_parts['host'] . $url_parts['path'];

									$category_found_url = $category_url;
									if ( $category_url !== $wtai_slug_url ) {
										$category_url = '';
									}

									if ( $is_sub_domain ) {
										// Check if the $slug is found in the category url.
										if ( strpos( $category_found_url, $slug ) !== false ) {
											$category_url = $wtai_slug_url;
										}
									}
								}

								if ( '' !== $category_url && $category_id ) {
									// Add trailing slash to the category url if not present.
									if ( ! is_wp_error( $category_url ) ) {
										$category_url = trailingslashit( $category_url );
									}

									if ( $category_url ) {
										$categories_ids[ $matched_domain ][] = $category_id;
										$category_found                      = true;

										if ( ! in_array( $wtai_original_slug, $matched_slugs_array, true ) ) {
											$matched_slugs_array[] = $wtai_original_slug;
										}
									}
								}
							}

							if ( ! $category_found ) {
								if ( ! in_array( $wtai_original_slug, $cms_links, true ) ) {
									$cms_links[] = $wtai_original_slug;
								}
							}
						}

						if ( $is_sub_domain ) {
							restore_current_blog();
						}
					}
				}
			}

			// Remove the matched slugs from the cms links.
			if ( $cms_links && $matched_slugs_array ) {
				$cms_links = array_diff( $cms_links, $matched_slugs_array );
			}

			// Determine the appropriate redirect URL.
			$main_redirect_url_found = false;

			$other_domain_products_ids = array();
			if ( $products_ids ) {
				foreach ( $products_ids as $matched_domain => $product_ids_per_domain_array ) {
					$product_ids_per_domain_array = array_unique( $product_ids_per_domain_array );

					if ( $matched_domain === $site_url ) {
						$redirect_url            = admin_url( 'admin.php?page=write-text-ai&wtai_bulk_product_ids=' . implode( ',', $product_ids_per_domain_array ) );
						$main_redirect_url_found = true;
					}

					$other_domain_products_ids[] = $matched_domain . ',' . implode( ',', $product_ids_per_domain_array );
				}
			}

			$other_domain_categories_ids = array();
			if ( $categories_ids ) {
				foreach ( $categories_ids as $matched_domain => $category_ids_per_domain_array ) {
					$category_ids_per_domain_array = array_unique( $category_ids_per_domain_array );

					if ( $matched_domain === $site_url ) {
						if ( '' === $redirect_url ) {
							$redirect_url            = admin_url( 'admin.php?page=write-text-ai-category&wtai_bulk_category_ids=' . implode( ',', $category_ids_per_domain_array ) );
							$main_redirect_url_found = true;
						} else {
							$redirect_url .= '&wtai_bulk_category_ids=' . implode( ',', $category_ids_per_domain_array );
						}
					}

					$other_domain_categories_ids[] = $matched_domain . ',' . implode( ',', $category_ids_per_domain_array );
				}
			}

			// Lets default to the product grid if no redirect url is found.
			if ( ! $main_redirect_url_found ) {
				$redirect_url            = admin_url( 'admin.php?page=write-text-ai&wtai_kc_empty=1' );
				$main_redirect_url_found = true;

				if ( $cms_links ) {
					$redirect_url .= '&wtai_bulk_cms_links=' . implode( ',', $cms_links );
				}
			}

			if ( $main_redirect_url_found ) {
				if ( $other_domain_products_ids ) {
					$redirect_url .= '&wtai_other_domain_product_ids=' . implode( '|', $other_domain_products_ids );
				}

				if ( $other_domain_categories_ids ) {
					$redirect_url .= '&wtai_other_domain_category_ids=' . implode( '|', $other_domain_categories_ids );
				}

				if ( $cms_links ) {
					$redirect_url .= '&wtai_bulk_cms_links=' . implode( ',', $cms_links );
				}
			}
		}

		// Add the language to the redirect url if the function exists.
		if ( function_exists( 'pll_the_languages' ) ) {
			$default_language       = pll_default_language();
			$default_language_array = explode( '-', $default_language );
			$default_language_code  = $default_language_array[0];
			$redirect_url          .= '&lang=' . $default_language_code;
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$default_language = apply_filters( 'wpml_default_language', null );
			$redirect_url    .= '&lang=' . $default_language;
		}

		wp_send_json(
			array(
				'success'            => 1,
				'redirect_url'       => $redirect_url,
				'wtai_slugs'         => $wtai_slugs,
				'categories_ids'     => $categories_ids,
				'products_ids'       => $products_ids,
				'all_categories_ids' => $other_domain_categories_ids,
				'all_products_ids'   => $other_domain_products_ids,
				'cms_links'          => $cms_links,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Close submit review notice ajax callback.
	 */
	public function close_submit_review_notice() {
		define( 'WTAI_DOING_AJAX', true );

		$api_results = array();
		$message     = '';
		$success     = 0;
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

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Update product research enabled.
	 *
	 * @return void
	 */
	public function update_product_research_enabled() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax      = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$bulk_options = array();
		$message      = '';

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			if ( $is_ajax ) {
				$product_research_enabled = isset( $_POST['product_research_enabled'] ) ? sanitize_text_field( wp_unslash( $_POST['product_research_enabled'] ) ) : 'yes';

				wtai_set_product_research_user_preference( $product_research_enabled );

				wp_send_json( array( 'success' => 1 ) );
			}
		} else {
			$message = WTAI_INVALID_NONCE_MESSAGE;
		}

		echo wp_json_encode(
			array(
				'success' => 1,
				'message' => $message,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Exclude meta keys from duplication.
	 *
	 * @param object $duplicate Duplicate product obj.
	 * @param object $product Product obj.
	 */
	public function exclude_meta_keys_from_product_duplication( $duplicate, $product ) {
		$new_product_id = $duplicate->get_id();

		// List the meta keys you want to exclude here.
		$exclude_meta_keys = array(
			'wtai_new_products_api_tagged',
			'wtai_bulk_queue_id_page_title',
			'wtai_bulk_queue_id_page_description',
			'wtai_bulk_queue_id_product_description',
			'wtai_bulk_queue_id_product_excerpt',
			'wtai_bulk_queue_id_open_graph',
			'wtai_last_activity_date',
			'wtai_last_activity',
			'wtai_last_activity_date_page_title',
			'wtai_last_activity_page_title',
			'wtai_last_activity_date_page_description',
			'wtai_last_activity_page_description',
			'wtai_last_activity_date_product_description',
			'wtai_last_activity_product_description',
			'wtai_last_activity_date_product_excerpt',
			'wtai_last_activity_product_excerpt',
			'wtai_last_activity_date_open_graph',
			'wtai_last_activity_open_graph',
			'wtai_generate_date',
			'wtai_transfer_date',
			'wtai_last_activity_date_alt_text',
			'wtai_last_activity_alt_text',
		);

		foreach ( $exclude_meta_keys as $key ) {
			// Delete the specific meta key from the duplicated product.
			delete_post_meta( $new_product_id, $key );
		}
	}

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

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			if ( $is_ajax ) {
				$record_id   = isset( $_POST['recordId'] ) ? sanitize_text_field( wp_unslash( $_POST['recordId'] ) ) : '';
				$record_type = isset( $_POST['recordType'] ) ? sanitize_text_field( wp_unslash( $_POST['recordType'] ) ) : '';

				// Get keyword optimization data.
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

		echo wp_json_encode(
			$output
		);

		unset( $output );

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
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

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			if ( $is_ajax ) {
				$record_id         = isset( $_POST['recordId'] ) ? sanitize_text_field( wp_unslash( $_POST['recordId'] ) ) : '';
				$record_type       = isset( $_POST['recordType'] ) ? sanitize_text_field( wp_unslash( $_POST['recordType'] ) ) : '';
				$single_request_id = isset( $_POST['requestId'] ) ? sanitize_text_field( wp_unslash( $_POST['requestId'] ) ) : '';

				if ( $single_request_id ) {
					$request_data = apply_filters( 'wtai_generate_product_bulk', array(), $single_request_id );

					if ( isset( $request_data['status'] ) && 'Completed' === $request_data['status'] ) {
						// Delete the request data.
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

		echo wp_json_encode(
			$output
		);

		unset( $output );

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * No template warning.
	 *
	 * @param string $custom_class Custom class.
	 * @return void
	 */
	public function no_template_warning( $custom_class = '' ) {
		$custom_class = ! empty( $custom_class ) ? $custom_class : '';

		require WTAI_ABSPATH . 'templates/admin/metabox/no-template-warning.php';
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
			$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

			$is_token_expired = wtai_is_token_expired() ? '1' : '0';
			$redirect_url     = admin_url( 'admin.php?page=write-text-ai' );

			// We wont be checking product because it is already called in async modal calls to lessen the number of API checking calls.
			if ( 'product' !== $record_type ) {
				$disallowed_combinations = apply_filters( 'wtai_get_disallowed_combinations', array(), false );

				$global_rule_fields    = apply_filters( 'wtai_global_rule_fields', array() );
				$credit_array          = apply_filters( 'wtai_get_credits_count', array() );
				$generation_limit_vars = wtai_get_generation_limit_vars( $global_rule_fields, $credit_array );

				$formal_language_support = 0;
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
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Check token expire nonce.
	 */
	public function check_api_status_nonce() {
		$nonce = wp_create_nonce( 'wtai-check-api-status-nonce' );

		echo '<div class="wtai-check-api-status-nonce" style="display: none;" data-nonce="' . esc_attr( $nonce ) . '" ></div>';
	}

	/**
	 * Close submit review notice ajax callback.
	 */
	public function close_first_visit_notice() {
		define( 'WTAI_DOING_AJAX', true );

		$api_results = array();
		$message     = '';
		$success     = 0;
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

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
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
		$rest_ping_error_html     = '';
		$ping_results             = array();

		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-async-modals-nonce' ) ) {
			$bulk_user_preference = wtai_get_product_bulk_generate_user_preference();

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

			// Get training models options html.
			$training_models_options_output = wtai_get_training_model_options( array(), true );
			$training_models_options_html   = $training_models_options_output['options_html'];
			$training_models                = $training_models_options_output['training_models'];

			$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

			$max_other_details_length = isset( $global_rule_fields['maxOtherDetailsLength'] ) ? $global_rule_fields['maxOtherDetailsLength'] : 0;

			$user_text_fields = wtai_get_bulk_generate_text_fields_user_preference();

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
					<button class="button button-primary" id="wtai-transfer-bulk-btn"  onClick="wtaiBulkTransfer(this, event)"> <?php echo wp_kses_post( __( 'Transfer', 'writetext-ai' ) ); ?></button>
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

			$formal_language_support = 0;
			if ( wtai_is_formal_informal_lang_supported() ) {
				$formal_language_support = 1;
			}

			$formal_informal_pronouns = apply_filters( 'wtai_get_formal_informal_pronouns', array(), true );

			// Check rest token if created or not.
			$rest_key_id = wtai_get_rest_current_token_id();

			// Attempt to create a new rest token if one is not found on page load.
			if ( 0 === intval( $rest_key_id ) ) {
				$rest_nonce = wp_create_nonce( 'wtai-create-rest-token-nonce' );

				// Create WTAI rest token.
				$rest_token_response = apply_filters( 'wtai_create_rest_token', array( 'nonce' => $rest_nonce ) );
			}

			$rest_ping_error_html = '';

			$success = 1;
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
				'rest_ping_error_html'     => $rest_ping_error_html,
				'ping_results'             => $ping_results,
			)
		);

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Get bulk modal guide.
	 *
	 * @param string $type Type.
	 * @return void
	 */
	public function get_bulk_modal_guide( $type = 'generate' ) {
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

		$results = array();
		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			$record_ids = isset( $_REQUEST['record_ids'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['record_ids'] ) ) ) : array();
			$record_ids = array_map( 'intval', $record_ids );

			// Get product field types.
			$fields = apply_filters( 'wtai_fields', array() );
			$fields = array_keys( $fields );

			$date_format = get_option( 'date_format' );
			$time_format = get_option( 'time_format' );

			foreach ( $record_ids as $record_id ) {
				$meta_values = wtai_get_meta_values( $record_id, $fields );

				foreach ( $meta_values as $field => $meta_value ) {
					$trimmed_meta_value = wp_trim_words( $meta_value, 15 );

					$results[ $record_id ][ $field ] = array(
						'value' => $trimmed_meta_value,
					);
				}

				$transfer_date = get_post_meta( $record_id, 'wtai_transfer_date', true );

				$transfer_date_formatted = sprintf(
					/* translators: %1$s: date  %2$s time */
					__( '%1$s at %2$s', 'writetext-ai' ),
					date_i18n( $date_format, $transfer_date ),
					date_i18n( $time_format, $transfer_date )
				);

				$results[ $record_id ]['wtai_transfer_date'] = $transfer_date_formatted;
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

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Get new token ajax callback.
	 */
	public function get_new_token_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$success   = 0;
		$message   = '';
		$web_token = '';

		$results = array();
		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-streaming-nonce' ) ) {
			$web_token = apply_filters( 'wtai_web_token', '' );

			$success = 1;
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

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}

	/**
	 * Set do not show image invalid popup ajax callback.
	 */
	public function set_do_not_show_image_invalid_popup() {
		define( 'WTAI_DOING_AJAX', true );

		$success = 0;
		$message = '';

		$results = array();
		if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
			$do_not_show_again = isset( $_REQUEST['doNotShowAgain'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['doNotShowAgain'] ) ) : '0';

			$user_id = get_current_user_id();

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

		// Clean up and properly terminate.
		wtai_cleanup_memory_after_ajax();

		wp_die(); // Better than exit.
	}
}

global $wtai_product_dashboard;
$wtai_product_dashboard = new WTAI_Product_Dashboard();
