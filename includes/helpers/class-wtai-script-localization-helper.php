<?php
/**
 * Script localization payload builders.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI script localization helper.
 */
class WTAI_Script_Localization_Helper {
	/**
	 * Get streaming script localization data.
	 *
	 * @param array $context Runtime context values.
	 * @return array
	 */
	public static function get_streaming_localize_data( $context ) {
		$is_category    = 'category' === self::ctx( $context, 'entity_type', 'product' );
		$selected_label = $is_category ? 'categories' : 'products';

		return array(
			'ajax_url'                           => self::ctx( $context, 'ajax_url', self::admin_url( 'admin-ajax.php' ) ),
			'accessToken'                        => self::ctx( $context, 'access_token' ),
			'ajaxNonce'                          => self::ctx( $context, 'ajax_nonce' ),
			'connectionBaseURL'                  => self::ctx( $context, 'connection_base_url' ),
			'storeID'                            => self::ctx( $context, 'store_id' ),
			'connectedText'                      => 'Connected',
			'disconnectedText'                   => 'Disconnected',
			'enableStreamingDebug'               => self::ctx( $context, 'enable_streaming_debug', '0' ),
			'streamDebugField'                   => self::ctx( $context, 'stream_debug_field', '' ),
			'userEmail'                          => self::ctx( $context, 'user_email' ),
			'userID'                             => self::ctx( $context, 'user_id' ),
			/* translators: %s: Failed text */
			'failedText'                         => __( ' and <span class="wtai-bulk-ko-failed-count wtai-bulk-ko-failed-count-stat4">%s failed</span>', 'writetext-ai' ),
			/* translators: %1$d: Processed text, %2$d: Total text */
			'processedText'                      => __( '<span class="wtai-bulk-ko-processed-count">%1$d</span> / <span class="wtai-bulk-ko-total-count">%2$d</span> processed, ', 'writetext-ai' ),
			/* translators: %s: Completed text */
			'completedText'                      => __( '<span class="wtai-bulk-ko-completed-count">%s</span> successful', 'writetext-ai' ),
			'generatingTextLabel'                => __( 'Generating text...', 'writetext-ai' ),
			'generatingFullAutoTextLabel'        => __( 'Running full automation...', 'writetext-ai' ),
			'keywordAnalysisInProgressLabel'     => __( 'Keyword analysis currently in progress...', 'writetext-ai' ),
			'keywordAnalysisPendingLabel'        => self::ctx( $context, 'keyword_analysis_pending_label' ),
			'generatingTextPendingLabel'         => self::ctx( $context, 'generating_text_pending_label' ),
			'generatingTextPendingSingleLabel'   => __( 'Queued for text generation', 'writetext-ai' ),
			'generatingFullAutoTextPendingLabel' => self::ctx( $context, 'generating_full_automation_pending_label' ),
			'okText'                             => __( 'OK', 'writetext-ai' ),
			/* translators: %s: Selected label */
			'completedGenerateText'              => sprintf( __( 'WriteText.ai is done generating text for your selected %s.', 'writetext-ai' ), $selected_label ),
			/* translators: %s: Selected label */
			'completedFullAutomationText'        => sprintf( __( 'WriteText.ai has completed full automation for your selected %s.', 'writetext-ai' ), $selected_label ),
			'completedKeywordAnalysisText'       => __( 'Keyword analysis completed.', 'writetext-ai' ),
			'failedTextLabel'                    => __( 'Error encountered.', 'writetext-ai' ),
			'allSkippedTextLabel'                => $is_category ? __( 'Transfer failed because there are no generated texts yet for the categories selected. <br/>Generate text first before transferring.', 'writetext-ai' ) : __( 'Transfer failed because there are no generated texts yet for the products selected. <br/>Generate text first before transferring.', 'writetext-ai' ),
			'cancelledTextLabel'                 => __( 'Cancelled', 'writetext-ai' ),
			/* translators: %s: failed count */
			'allErrorLabel'                      => '<span class="wtai-bulk-ko-failed-count">' . __( '%s failed', 'writetext-ai' ) . '</span>',
			/* translators: %s: successful count */
			'allCompletedLabel'                  => __( '%s successful', 'writetext-ai' ),
			'estimatedText'                      => __( 'Estimated time remaining', 'writetext-ai' ),
			'estimatedTextMinutes'               => __( 'minute/s', 'writetext-ai' ),
			'estimatedTextSeconds'               => __( 'second/s', 'writetext-ai' ),
			'bulkCancellingText'                 => self::ctx( $context, 'bulk_cancelling_text' ),
			'bulkPreparingForCancellationText'   => self::ctx( $context, 'bulk_preparing_for_cancellation_text', null ),
			'bulkGeneratempOngoingText'          => __( 'Bulk actions ongoing', 'writetext-ai' ),
			'bulkGeneratempDoneText'             => __( 'Bulk actions completed', 'writetext-ai' ),
			'bulktransferOngoingText'            => __( 'Transferring text...', 'writetext-ai' ),
			'bulktransferPendingText'            => self::ctx( $context, 'bulk_transfer_pending_text' ),
			/* translators: %s: Selected label */
			'bulktransferDoneText'               => sprintf( __( 'Done transferring text for your selected %s.', 'writetext-ai' ), $selected_label ),
			'failedText1'                        => __( 'failed', 'writetext-ai' ),
			'skippedText1'                       => __( 'skipped', 'writetext-ai' ),
			'successfulText1'                    => __( 'successful', 'writetext-ai' ),
			'andText1'                           => __( 'and', 'writetext-ai' ),
			'processedText1'                     => __( 'processed', 'writetext-ai' ),
			'gridKOOngoingLabel'                 => __( 'Keyword analysis currently in progress', 'writetext-ai' ),
			'gridKOOngoingPendingLabel'          => __( 'Queued for keyword analysis', 'writetext-ai' ),
			'gridKOFailedLabel'                  => __( 'Keyword analysis processing failed', 'writetext-ai' ),
		);
	}

	/**
	 * Get filter script localization data.
	 *
	 * @param array $context Runtime context values.
	 * @return array
	 */
	public static function get_filter_localize_data( $context ) {
		return array(
			'ajax_url'                                  => self::ctx( $context, 'ajax_url', self::admin_url( 'admin-ajax.php' ) ),
			'tooltipDisableToneStyleMessage1'           => __( 'Tones and styles are unavailable when reference product is selected.', 'writetext-ai' ),
			'tooltipDisableAudienceMessage1'            => __( 'Audience is unavailable when reference product is selected.', 'writetext-ai' ),
			'tooltipDisableReferenceMessage2'           => __( 'Reference product is unavailable when doing rewrite.', 'writetext-ai' ),
			'generateCTAText'                           => __( 'Generate selected', 'writetext-ai' ),
			'rewriteCTAText'                            => __( 'Rewrite selected', 'writetext-ai' ),
			/* translators: %s: Selected count */
			'selectedPlaceholderText'                   => __( '%s selected', 'writetext-ai' ),
			'targetMarketDefinedText'                   => __( 'Market set', 'writetext-ai' ),
			/* translators: %s: Selected count */
			'selectedAndTargetMarketDefinedText'        => __( '%s selected + market set', 'writetext-ai' ),
			'disallowedCombinations'                    => self::ctx( $context, 'disallowed_combinations', array() ),
			'referenceCharCountHTML'                    => self::ctx( $context, 'reference_char_count_html' ),
			'tooltipDisableRewriteMessage1'             => __( 'Rewrite is unavailable when reference product is selected.', 'writetext-ai' ),
			'tooltipDisableRewriteMessage2'             => __( 'Rewrite is unavailable when no WooCommerce text is found.', 'writetext-ai' ),
			'tooltipDisabledHighlightIncorrectPronouns' => __( '"Highlight potentially incorrect pronouns" is only available when "Formal" tone is selected.', 'writetext-ai' ),
		);
	}

	/**
	 * Get common script localization data.
	 *
	 * @param array $context Runtime context values.
	 * @return array
	 */
	public static function get_common_localize_data( $context ) {
		return array(
			'ajaxUrl'                  => self::ctx( $context, 'ajax_url', self::admin_url( 'admin-ajax.php' ) ),
			'disallowedCombinations'   => self::ctx( $context, 'disallowed_combinations', array() ),
			'formalInformalPronouns'   => self::ctx( $context, 'formal_informal_pronouns', array() ),
			'formalLanguageSupport'    => self::ctx( $context, 'formal_language_support', 0 ),
			'isPremium'                => WTAI_PREMIUM ? '1' : '0',
			'creditAccountDetails'     => self::ctx( $context, 'credit_account_details', array() ),
			'freePremiumPopupHtml'     => '',
			'freePremiumPopupNonce'    => self::ctx( $context, 'free_premium_popup_nonce' ),
			'koEnv'                    => self::ctx( $context, 'ko_env', 'development' ),
			'koEnvForceFailed'         => self::ctx( $context, 'ko_env_force_failed', false ),
			'notAllowedTooltipMessage' => __( "This feature isn't available for your role. Contact an administrator for access.", 'writetext-ai' ),
			'versionOutdated'          => self::ctx( $context, 'version_outdated' ),
			'versionOutdatedMessage'   => self::ctx( $context, 'version_outdated_message' ),
			'outageNotice'             => self::ctx( $context, 'outage_notice', array() ),
		);
	}

	/**
	 * Get dashboard main script localization data.
	 *
	 * @param array $context Runtime context values.
	 * @return array
	 */
	public static function get_dashboard_main_localize_data( $context ) {
		return array(
			'ajax_url'                           => self::ctx( $context, 'ajax_url', self::admin_url( 'admin-ajax.php' ) ),
			'access_denied'                      => __( 'Access denied', 'writetext-ai' ),
			/* translators: %s: Login url */
			'expire_token'                       => self::get_expire_token_text(),
			'transfer_btn_label'                 => __( 'Transfer to WooCommerce', 'writetext-ai' ),
			'loading'                            => __( 'Loading', 'writetext-ai' ),
			'bulk_generate'                      => __( 'Bulk generate', 'writetext-ai' ),
			'bulk_transfer'                      => __( 'Bulk transfer', 'writetext-ai' ),
			'bulk_keyword_analysis'              => __( 'Bulk keyword analysis', 'writetext-ai' ),
			'bulk_full_automation'               => __( 'Full automation', 'writetext-ai' ),
			'bulkRestoreGlobalSettingsLabel'     => __( 'Restore global settings', 'writetext-ai' ),
			'bulkSaveToGlobalSettingsLabel'      => __( 'Save to global settings', 'writetext-ai' ),
			'attribute_guide'                    => self::ctx( $context, 'attribute_guide' ),
			'attribute_guide_generate'           => __( 'Configure how you want your text to be generated. For Attributes, note that selecting a product attribute does not guarantee that it will appear in the text itself, but it will help guide WriteText.ai in generating more relevant text. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
			'full_automation_desc'               => __( 'Configure how you want full automation to run for your selected products. Once set, WriteText.ai will handle everything from keyword research to content creation and transfer—no manual steps required. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
			'keyword_analysis_guide'             => __( 'AI-powered keyword analysis may take a while to complete with how extensive the process is, so doing bulk keyword analysis is encouraged. <a href="https://writetext.ai/knowledge-base/seo-geo-aeo/why-does-keyword-analysis-take-so-much-time/" target="_blank" >Understand why it takes time</a>. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
			'option_choices'                     => WTAI_MAX_CHOICE,
			'keyword_max'                        => self::ctx( $context, 'keyword_max', WTAI_MAX_KEYWORD ),
			/* translators: %char%: Character count placeholder */
			'char'                               => __( '%char% Char', 'writetext-ai' ),
			/* translators: %words%: Words count placeholder */
			'words'                              => __( '%words% word/s', 'writetext-ai' ),
			'LoadMoreHistory'                    => __( 'Load more', 'writetext-ai' ),
			'pageSize'                           => WTAI_MAX_HISTORY_PAGESIZE,
			'ok'                                 => __( 'OK', 'writetext-ai' ),
			'cancel'                             => __( 'Cancel', 'writetext-ai' ),
			'confirm_leave'                      => __( 'You have unsaved changes. Are you sure you want to leave this page?', 'writetext-ai' ),
			'text_limit'                         => array(
				'page_title'       => WTAI_PAGE_TITLE_TEXT_LIMIT,
				'page_description' => WTAI_MAX_PAGE_DESCRIPTION_LIMIT,
				'open_graph'       => WTAI_MAX_OPEN_GRAPH_LIMIT,
				'image_alt_text'   => WTAI_MAX_IMAGE_ALT_TEXT_LIMIT,
			),
			'no_data'                            => __( 'Pending analysis', 'writetext-ai' ),
			'bulkGenerateDoneHeader'             => __( '<a href="https://writetext.ai/" target="_blank" >WriteText.ai</a> is done generating text for your selected products.', 'writetext-ai' ),
			'keyword_exist_msg'                  => __( 'The entered keyword already exists.', 'writetext-ai' ),
			'keyword_ideas_msg'                  => __( 'No keyword data received from the API. Check for misspellings in your keyword, check your country selection, or use a different keyword and try again.', 'writetext-ai' ),
			'tinymcelinktext1'                   => __( 'Insert/Edit link', 'writetext-ai' ),
			'tinymcelinktext2'                   => __( 'Insert', 'writetext-ai' ),
			'tinymcelinktext3'                   => __( 'Cancel', 'writetext-ai' ),
			'tinymcelinktext4'                   => __( 'Link text', 'writetext-ai' ),
			'tinymcelinktext5'                   => __( 'Link URL', 'writetext-ai' ),
			'tinymcelinktext6'                   => __( 'Open link in new window', 'writetext-ai' ),
			'keyword_ideas_stale_msg'            => __( 'Keyword data are refreshed at the start of every month. The data you’re seeing might have changed since you last requested it. Click the “Start AI-powered keyword analysis” button to refresh data.', 'writetext-ai' ),
			'current_user_id'                    => self::ctx( $context, 'current_user_id' ),
			'generate_temp_html'                 => self::ctx( $context, 'generate_temp_html' ),
			'transfer_temp_html'                 => self::ctx( $context, 'transfer_temp_html' ),
			'single_generate_temp_html'          => self::ctx( $context, 'single_generate_temp_html' ),
			'single_transfer_temp_html'          => self::ctx( $context, 'single_transfer_temp_html' ),
			'see_more_hide_html'                 => self::ctx( $context, 'see_more_hide_html' ),
			'loadBackgroundJobs'                 => '1',
			'bulkGeneratempOngoingText'          => __( 'Bulk actions ongoing', 'writetext-ai' ),
			'bulkGeneratempDoneText'             => __( 'Bulk actions completed', 'writetext-ai' ),
			'userCanTransfer'                    => self::ctx( $context, 'user_can_transfer' ),
			'creditCounts'                       => self::ctx( $context, 'credit_counts', array() ),
			'userGenerateTextFields'             => self::ctx( $context, 'user_generate_text_fields', array() ),
			'creditLabelSingular'                => __( 'credit', 'writetext-ai' ),
			'creditLabelPlural'                  => __( 'credits', 'writetext-ai' ),
			'bulkDirectTonesError'               => __( 'Default tone is not selected in the settings.', 'writetext-ai' ),
			'generateCompleteTextPopup'          => __( 'Text generation completed.', 'writetext-ai' ),
			'rewriteCompleteTextPopup'           => __( 'Text rewrite completed.', 'writetext-ai' ),
			'searchNoResult'                     => __( 'No result found.', 'writetext-ai' ),
			'high'                               => __( 'HIGH', 'writetext-ai' ),
			'low'                                => __( 'LOW', 'writetext-ai' ),
			'medium'                             => __( 'MEDIUM', 'writetext-ai' ),
			'generationLimitVars'                => self::ctx( $context, 'generation_limit_vars', array() ),
			'referenceCharCountHTML'             => self::ctx( $context, 'reference_char_count_html' ),
			'fieldTypeLabels'                    => self::ctx( $context, 'field_type_labels', array() ),
			/* translators: %fields%: wta text fields */
			'generateErrorTextPopup'             => __( 'Error encountered while generating the following text: %fields%.', 'writetext-ai' ),
			'disallowedCombinations'             => self::ctx( $context, 'disallowed_combinations', array() ),
			'formalInformalPronouns'             => self::ctx( $context, 'formal_informal_pronouns', array() ),
			'versionOutdated'                    => self::ctx( $context, 'version_outdated' ),
			'versionOutdatedMessage'             => self::ctx( $context, 'version_outdated_message' ),
			'formalLanguageSupport'              => self::ctx( $context, 'formal_language_support' ),
			'attentionTextString'                => __( 'Attention', 'writetext-ai' ),
			'generateCTAText'                    => __( 'Generate selected', 'writetext-ai' ),
			'rewriteCTAText'                     => __( 'Rewrite selected', 'writetext-ai' ),
			'generatedStatusText'                => '(' . __( 'generated', 'writetext-ai' ) . ')',
			'notGeneratedStatusText'             => '(' . __( 'not generated', 'writetext-ai' ) . ')',
			'tooltipDisableToneStyleMessage1'    => __( 'Tones and styles are unavailable when reference product is selected.', 'writetext-ai' ),
			'tooltipDisableAudienceMessage1'     => __( 'Audience is unavailable when reference product is selected.', 'writetext-ai' ),
			'tooltipDisableReferenceMessage2'    => __( 'Reference product is unavailable when doing rewrite.', 'writetext-ai' ),
			'tooltipDisableRewriteMessage1'      => __( 'Rewrite is unavailable when reference product is selected.', 'writetext-ai' ),
			'tooltipDisableRewriteMessage2'      => __( 'Rewrite is unavailable when no WooCommerce text is found.', 'writetext-ai' ),
			'tooltipActiveTransferSingle'        => __( 'Transfer', 'writetext-ai' ),
			'tooltipInactiveTransferSingle'      => __( 'Nothing to transfer / Already transferred', 'writetext-ai' ),
			'is_premium'                         => WTAI_PREMIUM ? '1' : '0',
			'current_user_can_generate'          => self::ctx( $context, 'current_user_can_generate' ),
			'translation_ongoing'                => WTAI_TRANSLATION_ONGOING ? '1' : '0',
			'translationOngoingMessage'          => 'Notice: Translation of plugin help text and labels is ongoing. Please stay tuned.',
			'isCurrentLocaleEN'                  => self::ctx( $context, 'is_current_locale_en' ),
			'WTAI_DIR_URL'                       => WTAI_DIR_URL,
			'extReviewlabel1'                    => __( 'For rewrite', 'writetext-ai' ),
			'extReviewlabel2'                    => __( 'For fact checking', 'writetext-ai' ),
			'noAltTextImageToGenerate'           => __( 'Image alt text generation failed because there are no images uploaded to the products selected. Upload images first before generating.', 'writetext-ai' ),
			'maxSemanticKeywordMessage'          => __( 'You have selected the maximum number of semantic keywords.', 'writetext-ai' ),
			'keywordTooManyRequestError'         => WTAI_KEYWORD_TIMEOUT_ERROR_MESSAGE,
			'generalErrorMessage'                => WTAI_GENERAL_ERROR_MESSAGE,
			'startKeywordAnalysisErrorMessage'   => WTAI_KEYWORD_GENERAL_ERROR_MESSAGE,
			'startKeywordAnalysisMessage'        => __( 'Starting AI-powered keyword analysis...', 'writetext-ai' ),
			'finalKeywordAnalysisMessage'        => __( 'Getting results ready...', 'writetext-ai' ),
			'refreshingKeywordAnalysisMessage'   => __( 'Refreshing data...', 'writetext-ai' ),
			'finalRefreshKeywordAnalysisMessage' => __( 'Getting results ready...', 'writetext-ai' ),
			'ongoingKeywordAnalysisMessage'      => __( 'Keyword analysis is already in progress...', 'writetext-ai' ),
			'productNameNotAllowedMsg'           => __( 'The product name is considered by default in generating text. Please add a different keyword.', 'writetext-ai' ),
			'productNameNotAllowedMsgFromPlus'   => __( 'This keyword is the same as the product name and is already considered by default when generating text. Please add a different keyword.', 'writetext-ai' ),
			'keywordTrashDisabledTooltip'        => __( 'Remove this keyword from the "Keywords to be included in your text" before deleting it.', 'writetext-ai' ),
			'keywordPlusDisabledTooltip'         => self::ctx( $context, 'keyword_plus_disabled_tooltip' ),
			'keywordPlusTooltip'                 => __( 'Add as target keyword', 'writetext-ai' ),
			'keywordMinusTooltip'                => __( 'Remove as target keyword', 'writetext-ai' ),
			'keywordTrashTooltip'                => __( 'Delete keyword', 'writetext-ai' ),
			'emptyRankMessage'                   => __( 'Click the "Start AI-powered keyword analysis" button to get started.', 'writetext-ai' ),
			/* translators: %s: formatted date and time */
			'emptyRankMessageWithAnalysis'       => __( 'This page is not ranking for any keywords as of %s. <br><br>You may click the "Start AI-powered keyword analysis" button to refresh ranking data for the whole domain. We recommend doing this after a month has passed since your last request — any less than that may not return any significant results.', 'writetext-ai' ),
			'emptyCompetitorMessage'             => __( 'Click the “Start AI-powered keyword analysis” button to get started. If there are no keywords you are currently ranking for or selected keywords to be included in your text, WriteText.ai will search for possible competitors you may have based on your product name.', 'writetext-ai' ),
			/* translators: %s: formatted date and time */
			'emptyCompetitorMessageWithAnalysis' => __( 'No competitor keywords found as of %s. <br><br>Select or manually type other keywords and try again.', 'writetext-ai' ),
			'emptySuggestedMessage'              => __( 'Click the “Start AI-powered keyword analysis” button to get data for your manually typed keywords (keyword ideas, search volume, and difficulty).', 'writetext-ai' ),
			'noHistoryMessage'                   => __( 'No log found.', 'writetext-ai' ),
			'bulkCancellingText'                 => self::ctx( $context, 'bulk_cancelling_text' ),
			'bulkPreparingForCancellationText'   => self::ctx( $context, 'bulk_preparing_for_cancellation_text' ),
			'bulkCancellingFailedText'           => __( 'Error encountered.', 'writetext-ai' ),
			'searchIntentUnselectTooltip'        => __( 'You need at least one search intent.', 'writetext-ai' ),
			'noKeywordsLabel'                    => __( 'No keywords', 'writetext-ai' ),
			'preparingImagesLabel'               => self::get_preparing_images_label(),
			'preparingImagesKOOnlyLabel'         => self::get_preparing_images_ko_only_label(),
			'generatingTextLabel'                => __( 'Generating text...', 'writetext-ai' ),
			'generatingFullAutoTextLabel'        => __( 'Running full automation...', 'writetext-ai' ),
			'transferringTextLabel'              => __( 'Transferring text...', 'writetext-ai' ),
			'savingTextLabel'                    => __( 'Saving text...', 'writetext-ai' ),
			'displayKOResultLabel'               => __( 'Displaying keyword optimization results...', 'writetext-ai' ),
			'keywordAnalysisInProgressLabel'     => __( 'Keyword analysis currently in progress...', 'writetext-ai' ),
			'keywordAnalysisPendingLabel'        => self::ctx( $context, 'keyword_analysis_pending_label' ),
			'defaultSearchIntents'               => WTAI_DEFAULT_SEARCH_INTENT,
			'gridKOOngoingLabel'                 => __( 'Keyword analysis currently in progress', 'writetext-ai' ),
			'gridKOOngoingPendingLabel'          => __( 'Queued for keyword analysis', 'writetext-ai' ),
			'gridKOFailedLabel'                  => __( 'Keyword analysis processing failed', 'writetext-ai' ),
			'bulkKODisabledTooltip'              => __( 'These settings are linked to the checkbox above. Enable the checkbox to configure these options.', 'writetext-ai' ),
			'premiumOnlyLabel'                   => __( 'Data available in Pro', 'writetext-ai' ),
			'pendingAnalysisLabel'               => __( 'Pending analysis', 'writetext-ai' ),
			'maxBulkProductsPerQueue'            => WTAI_MAX_BULK_PRODUCTS_PER_QUEUE,
			/* translators: %s: Maximum number of products. */
			'maxBulkProductsMessage'             => sprintf( __( 'The maximum limit for bulk processing is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
			/* translators: %s: Maximum number of products. */
			'maxBulkProductsMessage2'            => sprintf( __( 'The maximum limit for bulk processing is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
			/* translators: %s: Maximum number of products. */
			'maxBulkProductsMessage3'            => sprintf( __( 'The maximum limit for bulk processing is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
			/* translators: %s: Maximum number of products. */
			'maxBulkProductsMessage4'            => sprintf( __( 'The maximum limit for bulk processing is %s products.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
			'currentLanguage'                    => self::ctx( $context, 'current_language' ),
			'bulkKOFullAutomationDisabled'       => __( 'Keyword optimization is enabled by default for Full Automation.', 'writetext-ai' ),
			'cannibalizationNoticeHtml'          => self::ctx( $context, 'cannibalization_notice_html' ),
			'submitReviewNoticeHtml'             => self::ctx( $context, 'submit_review_notice_html' ),
			'insertImageText'                    => __( 'Insert media', 'writetext-ai' ),
			'invalidImageNotice'                 => __( 'The following image/s are invalid:', 'writetext-ai' ),
			'templateFieldWithImage'             => self::ctx( $context, 'template_field_with_image', array() ),
			'bulkFullaLtomationLabelPro'         => __( 'Full automation', 'writetext-ai' ),
			'bulkFullaLtomationLabelStarter'     => __( 'Full automation (PRO)', 'writetext-ai' ),
			'bulkKOLabelPro'                     => __( 'Bulk keyword analysis', 'writetext-ai' ),
			'bulkKOLabelStarter'                 => __( 'Bulk keyword analysis (PRO)', 'writetext-ai' ),
			'firstVisitNoticeHtml'               => self::ctx( $context, 'first_visit_notice_html' ),
			'userEmail'                          => self::ctx( $context, 'user_email' ),
			'selectProductFirstText'             => __( 'Please select some products first.', 'writetext-ai' ),
			'preparingGenerationText'            => __( 'Preparing for text generation...', 'writetext-ai' ),
			'preparingFullAutomationText'        => __( 'Preparing for full automation...', 'writetext-ai' ),
			'preparingKOText'                    => __( 'Preparing for keyword analysis...', 'writetext-ai' ),
			'preparingTransferText'              => __( 'Preparing for transfer...', 'writetext-ai' ),
			'bulkOneItemOnlyError'               => __( 'Select at least two items to perform a bulk action.', 'writetext-ai' ),
			'altTextOnlyDisabledTooltip'         => __( "Image alt text can't run alone due to a technical limit. Please include another text type.", 'writetext-ai' ),
			'maxPageLimitGrid'                   => self::ctx( $context, 'max_page_limit_grid' ),
			'emptyModelTooltip'                  => self::ctx( $context, 'empty_model_tooltip' ),
			'userIsViewer'                       => self::ctx( $context, 'user_is_viewer' ),
			'userCanAccessSettings'              => self::ctx( $context, 'user_can_access_settings' ),
			'loadMoreText'                       => __( 'Load more...', 'writetext-ai' ),
			'disableGenerateButtonTooltip'       => __( 'Select at least one text field to generate text.', 'writetext-ai' ),
			'disableTransferButtonTooltip'       => __( 'Select at least one text field with generated content to enable transfer.', 'writetext-ai' ),
			'fieldNotSupportedBySEOTooltip'      => __( 'No supported SEO plugin found', 'writetext-ai' ),
			'defaultRankingPosition'             => WTAI_DEFAULT_RANKING_POSITION,
			'defaultDays'                        => WTAI_DEFAULT_DAYS,
			/* translators: %s: Selection count. */
			'bulkSelectionSingleCounterText'     => sprintf( __( '%s product selected across pages.', 'writetext-ai' ), '<strong>{WTAI_SELECTION_COUNT}</strong>' ),
			/* translators: %s: Selection count. */
			'bulkSelectionMultipleCounterText'   => sprintf( __( '%s products selected across pages.', 'writetext-ai' ), '<strong>{WTAI_SELECTION_COUNT}</strong>' ),
			'bulkSelectionRequiredText'          => __( 'Please select at least one bulk action to perform this action on.', 'writetext-ai' ),
			'generalNetworkErrorMessage'         => WTAI_GENERAL_NETWORK_ERROR_MESSAGE,
		);
	}

	/**
	 * Get category main script localization data.
	 *
	 * @param array $context Runtime context values.
	 * @return array
	 */
	public static function get_category_main_localize_data( $context ) {
		return array(
			'ajax_url'                       => self::ctx( $context, 'ajax_url', self::admin_url( 'admin-ajax.php' ) ),
			'admin_page_settings'            => self::admin_url( 'admin.php?page=write-text-ai' ),
			'disallowedCombinations'         => self::ctx( $context, 'disallowed_combinations', array() ),
			'is_premium'                     => WTAI_PREMIUM ? '1' : '0',
			'loading'                        => __( 'Loading', 'writetext-ai' ),
			'text_limit'                     => array(
				'page_title'       => WTAI_PAGE_TITLE_TEXT_LIMIT,
				'page_description' => WTAI_MAX_PAGE_DESCRIPTION_LIMIT,
				'open_graph'       => WTAI_MAX_OPEN_GRAPH_LIMIT,
			),
			/* translators: %char%: Character count placeholder */
			'char'                           => __( '%char% Char', 'writetext-ai' ),
			/* translators: %words%: Words count placeholder */
			'words'                          => __( '%words% word/s', 'writetext-ai' ),
			'current_user_can_generate'      => self::ctx( $context, 'current_user_can_generate' ),
			'generatedStatusText'            => '(' . __( 'generated', 'writetext-ai' ) . ')',
			'notGeneratedStatusText'         => '(' . __( 'not generated', 'writetext-ai' ) . ')',
			'tinymcelinktext1'               => __( 'Insert/Edit link', 'writetext-ai' ),
			'tinymcelinktext2'               => __( 'Insert', 'writetext-ai' ),
			'tinymcelinktext3'               => __( 'Cancel', 'writetext-ai' ),
			'tinymcelinktext4'               => __( 'Link text', 'writetext-ai' ),
			'tinymcelinktext5'               => __( 'Link URL', 'writetext-ai' ),
			'tinymcelinktext6'               => __( 'Open link in new window', 'writetext-ai' ),
			'WTAI_DIR_URL'                   => WTAI_DIR_URL,
			'maxSemanticKeywordMessage'      => __( 'You have selected the maximum number of semantic keywords.', 'writetext-ai' ),
			'keyword_max'                    => self::ctx( $context, 'keyword_max', WTAI_MAX_KEYWORD ),
			'formalLanguageSupport'          => self::ctx( $context, 'formal_language_support' ),
			'tooltipActiveTransferSingle'    => __( 'Transfer', 'writetext-ai' ),
			'tooltipInactiveTransferSingle'  => __( 'Nothing to transfer / Already transferred', 'writetext-ai' ),
			'transfer_btn_label'             => __( 'Transfer to WooCommerce', 'writetext-ai' ),
			'option_choices'                 => WTAI_MAX_CHOICE,
			'max_representative_products'    => self::ctx( $context, 'max_representative_products' ),
			'empty_category_image'           => '<p class="wtai-cat-no-image-wrap" >' . __( 'No image found.', 'writetext-ai' ) . '</p>',
			'confirm_leave'                  => __( 'You have unsaved changes. Are you sure you want to leave this page?', 'writetext-ai' ),
			'LoadMoreHistory'                => __( 'Load more', 'writetext-ai' ),
			'pageSize'                       => WTAI_MAX_HISTORY_PAGESIZE,
			'tooltipDisableRewriteMessage2'  => __( 'Rewrite is unavailable when no WooCommerce text is found.', 'writetext-ai' ),
			'formalInformalPronouns'         => self::ctx( $context, 'formal_informal_pronouns', array() ),
			'versionOutdated'                => self::ctx( $context, 'version_outdated' ),
			'versionOutdatedMessage'         => self::ctx( $context, 'version_outdated_message' ),
			'translation_ongoing'            => WTAI_TRANSLATION_ONGOING ? '1' : '0',
			'translationOngoingMessage'      => 'Notice: Translation of plugin help text and labels is ongoing. Please stay tuned.',
			'isCurrentLocaleEN'              => self::ctx( $context, 'is_current_locale_en' ),
			'noHistoryMessage'               => __( 'No log found.', 'writetext-ai' ),
			'maxRepDisabledTooltip'          => self::ctx( $context, 'max_rep_disabled_tooltip' ),
			'searchIntentUnselectTooltip'    => __( 'You need at least one search intent.', 'writetext-ai' ),
			'noKeywordsLabel'                => __( 'No keywords', 'writetext-ai' ),
			'preparingImagesLabel'           => self::get_preparing_images_label(),
			'preparingImagesKOOnlyLabel'     => self::get_preparing_images_ko_only_label(),
			'generatingTextLabel'            => __( 'Generating text...', 'writetext-ai' ),
			'transferringTextLabel'          => __( 'Transferring text...', 'writetext-ai' ),
			'savingTextLabel'                => __( 'Saving text...', 'writetext-ai' ),
			'displayKOResultLabel'           => __( 'Displaying keyword optimization results...', 'writetext-ai' ),
			'keywordAnalysisInProgressLabel' => __( 'Keyword analysis currently in progress...', 'writetext-ai' ),
			'keywordAnalysisPendingLabel'    => self::ctx( $context, 'keyword_analysis_pending_label' ),
			'defaultSearchIntents'           => WTAI_DEFAULT_SEARCH_INTENT_CATEGORY,
			'gridKOOngoingLabel'             => __( 'Keyword analysis currently in progress', 'writetext-ai' ),
			'gridKOOngoingPendingLabel'      => __( 'Queued for keyword analysis', 'writetext-ai' ),
			'gridKOFailedLabel'              => __( 'Keyword analysis processing failed', 'writetext-ai' ),
			'premiumOnlyLabel'               => __( 'Premium only', 'writetext-ai' ),
			'pendingAnalysisLabel'           => __( 'Pending analysis', 'writetext-ai' ),
			'currentLanguage'                => self::ctx( $context, 'current_language' ),
			'cannibalizationNoticeHtml'      => self::ctx( $context, 'cannibalization_notice_html' ),
			'submitReviewNoticeHtml'         => self::ctx( $context, 'submit_review_notice_html' ),
			'insertImageText'                => __( 'Insert media', 'writetext-ai' ),
			'templateFieldWithImage'         => self::ctx( $context, 'template_field_with_image', array() ),
			'maxPageLimitGrid'               => self::ctx( $context, 'max_page_limit_grid' ),
			'preparingGenerationText'        => __( 'Preparing for text generation...', 'writetext-ai' ),
			'preparingKOText'                => __( 'Preparing for keyword analysis...', 'writetext-ai' ),
			'emptyModelTooltip'              => self::ctx( $context, 'empty_model_tooltip' ),
			'userIsViewer'                   => self::ctx( $context, 'user_is_viewer' ),
			'productResearchDisabledTooltip' => __( 'Select at least one representative product to enable product research.', 'writetext-ai' ),
			'disableGenerateButtonTooltip'   => __( 'Select at least one text field to generate text.', 'writetext-ai' ),
			'disableTransferButtonTooltip'   => __( 'Select at least one text field with generated content to enable transfer.', 'writetext-ai' ),
			'generalNetworkErrorMessage'     => WTAI_GENERAL_NETWORK_ERROR_MESSAGE,
		);
	}

	/**
	 * Get category bulk script localization data.
	 *
	 * @param array $context Runtime context values.
	 * @return array
	 */
	public static function get_category_bulk_localize_data( $context ) {
		return array(
			'ajax_url'                         => self::ctx( $context, 'ajax_url', self::admin_url( 'admin-ajax.php' ) ),
			'disallowedCombinations'           => self::ctx( $context, 'disallowed_combinations', array() ),
			'formalInformalPronouns'           => self::ctx( $context, 'formal_informal_pronouns', array() ),
			'creditCounts'                     => self::ctx( $context, 'credit_counts', array() ),
			'formalLanguageSupport'            => self::ctx( $context, 'formal_language_support' ),
			'bulk_generate'                    => __( 'Bulk generate', 'writetext-ai' ),
			'bulk_transfer'                    => __( 'Bulk transfer', 'writetext-ai' ),
			'bulk_keyword_analysis'            => __( 'Bulk keyword analysis', 'writetext-ai' ),
			'bulk_full_automation'             => __( 'Full automation', 'writetext-ai' ),
			'attentionTextString'              => __( 'Attention', 'writetext-ai' ),
			'maxBulkProductsPerQueue'          => WTAI_MAX_BULK_PRODUCTS_PER_QUEUE,
			'attribute_guide'                  => self::ctx( $context, 'attribute_guide' ),
			'attribute_guide_generate'         => __( 'Configure how you want your text to be generated. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
			'full_automation_desc'             => __( 'Configure how you want full automation to run for your selected categories. Once set, WriteText.ai will handle everything from keyword research to content creation and transfer—no manual steps required. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
			'keyword_analysis_guide'           => __( 'AI-powered keyword analysis may take a while to complete with how extensive the process is, so doing bulk keyword analysis is encouraged. <a href="https://writetext.ai/why-keyword-analysis-takes-time/" target="_blank" >Understand why it takes time</a>. You will receive an email once bulk processing is done. Email notification settings can be configured in your account at <a href="https://platform.writetext.ai/email-notifications/" target="_blank" >platform.writetext.ai</a>.', 'writetext-ai' ),
			'userCanAccessSettings'            => self::ctx( $context, 'user_can_access_settings' ),
			'bulkSaveToGlobalSettingsLabel'    => __( 'Save to global settings', 'writetext-ai' ),
			'bulkRestoreGlobalSettingsLabel'   => __( 'Restore global settings', 'writetext-ai' ),
			'currentLanguage'                  => self::ctx( $context, 'current_language' ),
			'bulkKODisabledTooltip'            => __( 'These settings are linked to the checkbox above. Enable the checkbox to configure these options.', 'writetext-ai' ),
			'defaultRankingPosition'           => WTAI_DEFAULT_RANKING_POSITION,
			'defaultDays'                      => WTAI_DEFAULT_DAYS,
			'generateCTAText'                  => __( 'Generate selected', 'writetext-ai' ),
			'userGenerateTextFields'           => self::ctx( $context, 'user_generate_text_fields', array() ),
			/* translators: %s: Maximum number of products. */
			'maxBulkProductsMessage'           => sprintf( __( 'The maximum limit for bulk processing is %s categories.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
			/* translators: %s: Maximum number of products. */
			'maxBulkProductsMessage2'          => sprintf( __( 'The maximum limit for bulk processing is %s categories.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
			/* translators: %s: Maximum number of products. */
			'maxBulkProductsMessage3'          => sprintf( __( 'The maximum limit for bulk processing is %s categories.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
			/* translators: %s: Maximum number of categories. */
			'maxBulkProductsMessage4'          => sprintf( __( 'The maximum limit for bulk processing is %s categories.', 'writetext-ai' ), WTAI_MAX_BULK_PRODUCTS_PER_QUEUE ),
			'bulkOneItemOnlyError'             => __( 'Select at least two items to perform a bulk action.', 'writetext-ai' ),
			'selectProductFirstText'           => __( 'Please select some categories first.', 'writetext-ai' ),
			'userEmail'                        => self::ctx( $context, 'user_email' ),
			'current_user_id'                  => self::ctx( $context, 'current_user_id' ),
			'generate_temp_html'               => self::ctx( $context, 'generate_temp_html' ),
			'transfer_temp_html'               => self::ctx( $context, 'transfer_temp_html' ),
			'single_generate_temp_html'        => self::ctx( $context, 'single_generate_temp_html' ),
			'single_transfer_temp_html'        => self::ctx( $context, 'single_transfer_temp_html' ),
			'see_more_hide_html'               => self::ctx( $context, 'see_more_hide_html' ),
			'preparingKOText'                  => __( 'Preparing for keyword analysis...', 'writetext-ai' ),
			'preparingTransferText'            => __( 'Preparing for transfer...', 'writetext-ai' ),
			'preparingGenerationText'          => __( 'Preparing for text generation...', 'writetext-ai' ),
			'preparingFullAutomationText'      => __( 'Preparing for full automation...', 'writetext-ai' ),
			'bulkGeneratempOngoingText'        => __( 'Bulk actions ongoing', 'writetext-ai' ),
			'bulkGeneratempDoneText'           => __( 'Bulk actions completed', 'writetext-ai' ),
			'transferringTextLabel'            => __( 'Transferring text...', 'writetext-ai' ),
			/* translators: %s: API link url. */
			'expire_token'                     => self::get_expire_token_text(),
			'access_denied'                    => __( 'Access denied', 'writetext-ai' ),
			'templateFieldWithImage'           => self::ctx( $context, 'template_field_with_image', array() ),
			'loadBackgroundJobs'               => '1',
			'gridKOOngoingLabel'               => __( 'Keyword analysis currently in progress', 'writetext-ai' ),
			'gridKOOngoingPendingLabel'        => __( 'Queued for keyword analysis', 'writetext-ai' ),
			'gridKOFailedLabel'                => __( 'Keyword analysis processing failed', 'writetext-ai' ),
			'bulkPreparingForCancellationText' => self::ctx( $context, 'bulk_preparing_for_cancellation_text' ),
			'bulkKOFullAutomationDisabled'     => __( 'Keyword optimization is enabled by default for Full Automation.', 'writetext-ai' ),
			/* translators: %s: Selection count. */
			'bulkSelectionSingleCounterText'   => sprintf( __( '%s category selected across pages.', 'writetext-ai' ), '<strong>{WTAI_SELECTION_COUNT}</strong>' ),
			/* translators: %s: Selection count. */
			'bulkSelectionMultipleCounterText' => sprintf( __( '%s categories selected across pages.', 'writetext-ai' ), '<strong>{WTAI_SELECTION_COUNT}</strong>' ),
			'fieldNotSupportedBySEOTooltip'    => __( 'Field not supported by SEO plugin', 'writetext-ai' ),
			'noSupportedSEOTooltip'            => __( 'A supported SEO plugin is not found', 'writetext-ai' ),
			'bulkFullaLtomationLabelPro'       => __( 'Full automation', 'writetext-ai' ),
			'bulkFullaLtomationLabelStarter'   => __( 'Full automation (PRO)', 'writetext-ai' ),
			'bulkKOLabelPro'                   => __( 'Bulk keyword analysis', 'writetext-ai' ),
			'bulkKOLabelStarter'               => __( 'Bulk keyword analysis (PRO)', 'writetext-ai' ),
			'bulkSelectionRequiredText'        => __( 'Please select at least one bulk action to perform this action on.', 'writetext-ai' ),
			'emptyModelTooltip'                => self::ctx( $context, 'empty_model_tooltip' ),
		);
	}

	/**
	 * Get keyword script localization data.
	 *
	 * @param array $context Runtime context values.
	 * @return array
	 */
	public static function get_keyword_localize_data( $context ) {
		$is_category = 'category' === self::ctx( $context, 'entity_type', 'product' );

		return array(
			'ajax_url'                           => self::ctx( $context, 'ajax_url', self::admin_url( 'admin-ajax.php' ) ),
			'access_denied'                      => __( 'Access denied', 'writetext-ai' ),
			'keyword_max'                        => self::ctx( $context, 'keyword_max', WTAI_MAX_KEYWORD ),
			'keyword_exist_msg'                  => __( 'The entered keyword already exists.', 'writetext-ai' ),
			'keyword_ideas_msg'                  => __( 'No keyword data received from the API. Check for misspellings in your keyword, check your country selection, or use a different keyword and try again.', 'writetext-ai' ),
			'keyword_ideas_stale_msg'            => __( 'Keyword data are refreshed at the start of every month. The data you’re seeing might have changed since you last requested it. Click the “Start AI-powered keyword analysis” button to refresh data.', 'writetext-ai' ),
			'finalKeywordAnalysisMessage'        => __( 'Getting results ready...', 'writetext-ai' ),
			'maxSemanticKeywordMessage'          => __( 'You have selected the maximum number of semantic keywords.', 'writetext-ai' ),
			'keywordTooManyRequestError'         => WTAI_KEYWORD_TIMEOUT_ERROR_MESSAGE,
			'generalErrorMessage'                => WTAI_GENERAL_ERROR_MESSAGE,
			'startKeywordAnalysisErrorMessage'   => WTAI_KEYWORD_GENERAL_ERROR_MESSAGE,
			'startKeywordAnalysisMessage'        => __( 'Starting AI-powered keyword analysis...', 'writetext-ai' ),
			'refreshingKeywordAnalysisMessage'   => __( 'Refreshing data...', 'writetext-ai' ),
			'finalRefreshKeywordAnalysisMessage' => __( 'Getting results ready...', 'writetext-ai' ),
			'ongoingKeywordAnalysisMessage'      => __( 'Keyword analysis is already in progress...', 'writetext-ai' ),
			'productNameNotAllowedMsg'           => $is_category ? __( 'The category name is considered by default in generating text. Please add a different keyword.', 'writetext-ai' ) : __( 'The product name is considered by default in generating text. Please add a different keyword.', 'writetext-ai' ),
			'productNameNotAllowedMsgFromPlus'   => $is_category ? __( 'This keyword is the same as the category name and is already considered by default when generating text. Please add a different keyword.', 'writetext-ai' ) : __( 'This keyword is the same as the product name and is already considered by default when generating text. Please add a different keyword.', 'writetext-ai' ),
			'keywordTrashDisabledTooltip'        => __( 'Remove this keyword from the "Keywords to be included in your text" before deleting it.', 'writetext-ai' ),
			'keywordPlusDisabledTooltip'         => self::ctx( $context, 'keyword_plus_disabled_tooltip' ),
			'keywordPlusTooltip'                 => __( 'Add as target keyword', 'writetext-ai' ),
			'keywordMinusTooltip'                => __( 'Remove as target keyword', 'writetext-ai' ),
			'keywordTrashTooltip'                => __( 'Delete keyword', 'writetext-ai' ),
			'emptyRankMessage'                   => __( 'Click the "Start AI-powered keyword analysis" button to get started.', 'writetext-ai' ),
			/* translators: %s: formatted date and time */
			'emptyRankMessageWithAnalysis'       => __( 'This page is not ranking for any keywords as of %s. <br><br>You may click the "Start AI-powered keyword analysis" button to refresh ranking data for the whole domain. We recommend doing this after a month has passed since your last request — any less than that may not return any significant results.', 'writetext-ai' ),
			'emptyCompetitorMessage'             => $is_category ? __( 'Click the “Start AI-powered keyword analysis” button to get started. If there are no keywords you are currently ranking for or selected keywords to be included in your text, WriteText.ai will search for possible competitors you may have based on your category name.', 'writetext-ai' ) : __( 'Click the “Start AI-powered keyword analysis” button to get started. If there are no keywords you are currently ranking for or selected keywords to be included in your text, WriteText.ai will search for possible competitors you may have based on your product name.', 'writetext-ai' ),
			/* translators: %s: formatted date and time */
			'emptyCompetitorMessageWithAnalysis' => __( 'No competitor keywords found as of %s. <br><br>Select or manually type other keywords and try again.', 'writetext-ai' ),
			'emptySuggestedMessage'              => __( 'Click the “Start AI-powered keyword analysis” button to get data for your manually typed keywords (keyword ideas, search volume, and difficulty).', 'writetext-ai' ),
			'manualKeywordTooltipMessage'        => self::ctx( $context, 'manual_keyword_tooltip_message' ),
			'maxManualKeywordTooltipMessage'     => self::ctx( $context, 'max_manual_keyword_tooltip_message' ),
			'customKeywordLabel'                 => __( 'Custom', 'writetext-ai' ),
			'keywordAlreadyExistsPipeline'       => __( "You can't add a keyword that exists in another pipeline.", 'writetext-ai' ),
			'keywordAlreadyExistsPipeline2'      => __( 'Keyword already exists.', 'writetext-ai' ),
			'difficultyKeywordLabel'             => __( 'Difficulty', 'writetext-ai' ),
			'volumeKeywordLabel'                 => __( 'Search Volume', 'writetext-ai' ),
			'trafficPotentailKeywordLabel'       => __( 'Traffic Potential', 'writetext-ai' ),
			'intentKeywordLabel'                 => __( 'Intent', 'writetext-ai' ),
			/* translators: %s: Invalid character */
			'invalidKeywordInputCharaterMessage' => __( '"%s" is an invalid character.', 'writetext-ai' ),
			'noKeywordsLabel'                    => __( 'No keywords', 'writetext-ai' ),
			'preparingImagesLabel'               => self::get_preparing_images_label(),
			'preparingImagesKOOnlyLabel'         => self::get_preparing_images_ko_only_label(),
			'keywordAnalysisInProgressLabel'     => __( 'Keyword analysis currently in progress...', 'writetext-ai' ),
			'keywordAnalysisPendingLabel'        => self::ctx( $context, 'keyword_analysis_pending_label' ),
			'keywordAnalysisFailedLabel'         => self::ctx( $context, 'keyword_analysis_failed_label', __( 'The previous keyword analysis processing failed, you can restart to try again.', 'writetext-ai' ) ),
			'generatingTextLabel'                => __( 'Generating text...', 'writetext-ai' ),
			'keywordAnalysisMaxProgress'         => self::ctx( $context, 'keyword_analysis_max_progress' ),
			'keywordAnalysisMaxProgress2'        => self::ctx( $context, 'keyword_analysis_max_progress_2' ),
			'keywordAnalysisMaxProgress3'        => self::ctx( $context, 'keyword_analysis_max_progress_3' ),
			'cbpLevels'                          => self::ctx( $context, 'cbp_levels', array() ),
			'gridKOOngoingLabel'                 => __( 'Keyword analysis currently in progress', 'writetext-ai' ),
			'gridKOOngoingPendingLabel'          => __( 'Queued for keyword analysis', 'writetext-ai' ),
			'gridKOFailedLabel'                  => __( 'Keyword analysis processing failed', 'writetext-ai' ),
			'no_data'                            => __( 'Pending analysis', 'writetext-ai' ),
			'searchIntentUnselectTooltip'        => __( 'You need at least one search intent.', 'writetext-ai' ),
			'optimizedKeywordEditModeTooltip'    => __( 'This keyword has already been used for optimization.', 'writetext-ai' ),
			'lockPipelineTooltip'                => __( 'This pipeline is currently locked. Click to unlock the keyword pipeline to allow updates and adjustments based on the latest search data trends.', 'writetext-ai' ),
			'unlockPipelineTooltip'              => __( 'This pipeline is currently unlocked. Click to lock the entire pipeline to preserve its current structure  and prevent changes, regardless of monthly search data updates.', 'writetext-ai' ),
			'volumeLabel'                        => __( 'Volume', 'writetext-ai' ),
			'primaryKeywordLabel'                => __( 'PRIMARY', 'writetext-ai' ),
			'informationalTooltipText'           => __( 'Users seek information on a specific topic, intending to learn something.', 'writetext-ai' ),
			'navigationalTooltipText'            => __( 'Users have a specific website or web page in mind and are using search engines to navigate there directly.', 'writetext-ai' ),
			'commercialTooltipText'              => __( 'Users are researching products or services with the intention of making a purchase decision soon.', 'writetext-ai' ),
			'transactionalTooltipText'           => __( 'Users aim to complete a transaction, such as making a purchase or signing up for a service.', 'writetext-ai' ),
			'dragBtnPlaceholderText'             => __( 'Type or drag from pool', 'writetext-ai' ),
			'appliedInText'                      => __( 'Applied in text', 'writetext-ai' ),
			'notAppliedInText'                   => __( 'Not applied in text', 'writetext-ai' ),
			'defaultSearchIntent'                => WTAI_DEFAULT_SEARCH_INTENT,
			'defaultSearchIntentCategory'        => WTAI_DEFAULT_SEARCH_INTENT_CATEGORY,
			'searchIntentWarningPopup'           => self::ctx( $context, 'search_intent_warning_popup' ),
			'useSortableJs'                      => self::ctx( $context, 'use_sortable_js' ),
			'current_user_id'                    => self::ctx( $context, 'current_user_id' ),
			'primaryKeywordText'                 => __( 'Primary keyword', 'writetext-ai' ),
			'rankingInSERPText'                  => __( 'Ranking in the SERP', 'writetext-ai' ),
			'preparingKOText'                    => __( 'Preparing for keyword analysis...', 'writetext-ai' ),
			'generalNetworkErrorMessage'         => WTAI_GENERAL_NETWORK_ERROR_MESSAGE,
		);
	}

	/**
	 * Get brand voice script localization data.
	 *
	 * @return array
	 */
	public static function get_brand_voice_localize_data() {
		return array(
			'ajax_url'                => self::admin_url( 'admin-ajax.php' ),
			'selectPlaceholderText'   => __( 'Select...', 'writetext-ai' ),
			/* translators: %s: Selected count */
			'selectedPlaceholderText' => __( '%s selected', 'writetext-ai' ),
		);
	}

	/**
	 * Get context value.
	 *
	 * @param array  $context Context values.
	 * @param string $key Context key.
	 * @param mixed  $default_value Default value.
	 * @return mixed
	 */
	private static function ctx( $context, $key, $default_value = null ) {
		return isset( $context[ $key ] ) ? $context[ $key ] : $default_value;
	}

	/**
	 * Get admin URL with fallback for tests.
	 *
	 * @param string $path Admin path.
	 * @return string
	 */
	private static function admin_url( $path ) {
		return function_exists( 'admin_url' ) ? admin_url( $path ) : $path;
	}

	/**
	 * Get expire token text.
	 *
	 * @return string
	 */
	private static function get_expire_token_text() {
		$login_url = 'https://' . WTAI_AUTH_HOST . '/Account/Login?callback_url=' . rawurlencode( self::admin_url( 'admin.php?page=write-text-ai' ) );
		/* translators: %s: Login URL */
		return sprintf( __( 'API token has expired. Please <a href=\"%s\" target=\"_blank\">log in again</a>', 'writetext-ai' ), $login_url );
	}

	/**
	 * Get preparing images label.
	 *
	 * @return string
	 */
	private static function get_preparing_images_label() {
		return __( 'Preparing assets for generation.', 'writetext-ai' ) . ' <span class="wtai-preparing-image-warning-text" >' . __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) . '</span>';
	}

	/**
	 * Get preparing images KO-only label.
	 *
	 * @return string
	 */
	private static function get_preparing_images_ko_only_label() {
		return __( 'Preparing assets for keyword ideas generation.', 'writetext-ai' ) . ' <span class="wtai-preparing-image-warning-text" >' . __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) . '</span>';
	}
}
