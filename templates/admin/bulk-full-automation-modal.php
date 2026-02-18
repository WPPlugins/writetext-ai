<?php
/**
 * Bulk generate modal template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$bulk_tabs_array = array(
	'text-type'            => __( 'Text type & Templates', 'writetext-ai' ),
	'keyword-optimization' => __( 'Keyword analysis', 'writetext-ai' ),
	'tone-style-audience'  => __( 'Voice & Style', 'writetext-ai' ),
	'attributes'           => __( 'Product data', 'writetext-ai' ),
	'text-length'          => __( 'Text length', 'writetext-ai' ),
);

$bulk_search_intents = wtai_get_search_intents();

$no_of_cluster_based_pipeline_value = $bulk_user_preference['no_of_clusters'];

$bulk_search_intent_selected = $bulk_user_preference['search_intent'];

$bulk_automatic_text_optimization_option_value = $bulk_user_preference['automatic_text_optimization'];

/* Automatic text options options */
$automatic_text_options = wtai_keyword_automatic_text_options();

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
$max_cbp_count      = isset( $global_rule_fields['maxKeywords'] ) ? intval( $global_rule_fields['maxKeywords'] ) - 1 : WTAI_MAX_CBP_COUNT;

$bulk_reference_product_id = 0;

$bulk_popup_type = 'bulk_full_automation';

$transfer_cb_disabled_state_class   = 'wtai-action-active';
$transfer_cb_disabled               = '';
$transfer_cb_checked                = 'checked';
$auto_transfer_publish_option_class = '';

$transfer_no_access_state_class = '';
if ( wtai_has_user_role_access_contributor() ) {
	$transfer_cb_disabled_state_class = '';
	$transfer_cb_disabled             = 'disabled';
	$transfer_cb_checked              = '';
	$transfer_no_access_state_class   = 'wtai-not-allowed-element';
}

$trigger_disabled_class        = '';
$trigger_option_disabled_state = '';

$all_field_types = apply_filters( 'wtai_fields', array() );

// Lets add alt text in the field list.
$all_field_types['alt_text'] = __( 'Image alt text', 'writetext-ai' );

$text_types_is_checked = count( $all_field_types ) === count( $user_text_fields ) ? 'checked' : '';
?>

<div id="wtai-bulk-full-automation-modal" class="wtai-bulk-generate-modal wtai-bulk-generate-modal-full-automation" style="display:none;">
	<div class="wtai-header-modal"></div>
	<div class="wtai-product-fields-wrapper wtai-bulk-generate-main-contents wtai-bulk-generate-main-contents-full-automation">
		<div class="wtai-product-container wtai-product-textfields-container">
			<div class="wtai-product-wrap wtai-product-all-trigger wtai-product-textfield-wrap">
				<span class="wtai-product-label-text"><?php echo wp_kses_post( __( 'Actions', 'writetext-ai' ) ); ?></span>
				
				<div class="wtai-full-automation-actions-wrapper" >
					<div class="wtai-full-automation-actions-item wtai-full-automation-actions-item-optimize wtai-action-active" >
						<div class="wtai-full-automation-actions-item-label">
							<?php echo wp_kses_post( __( 'Optimize', 'writetext-ai' ) ); ?>
						</div>
						<div class="wtai-full-automation-actions-item-option" >
							<div class="wtai-full-automation-action-input-wrap wtai-full-automation-action-input-optimize-keyword-wrap wtai-full-automation-action-disabled-wrap" >
								<div class="wtai-full-automation-action-input-option" >
									<input type="checkbox" id="wtai-bulk-keyword-auto-optimize-cb" value="1" class="wtai-bulk-keyword-auto-optimize-cb wtai-full-automation-input" 
									checked />

									<input type="checkbox" id="wtai-bulk-keyword-auto-optimize-cb-placeholder" value="1" class="wtai-bulk-keyword-auto-optimize-cb-placeholder wtai-full-automation-input" 
										checked disabled />
								</div>
								<div class="wtai-full-automation-action-input-label" >
									<label for="wtai-bulk-keyword-auto-optimize-cb-placeholder" ><?php echo wp_kses_post( __( 'Keyword analysis', 'writetext-ai' ) ); ?></label>
								</div>
							</div>
						</div>
					</div>

					<div class="wtai-full-automation-actions-item wtai-full-automation-actions-item-generate wtai-action-active" >
						<div class="wtai-full-automation-actions-item-label">
							<?php echo wp_kses_post( __( 'Generate', 'writetext-ai' ) ); ?>
						</div>
						<div class="wtai-full-automation-actions-item-option" >
							<div class="wtai-full-automation-action-input-wrap wtai-full-automation-action-input-bulk-generate-wrap wtai-full-automation-action-disabled-wrap" >
								<div class="wtai-full-automation-action-input-option" >
									<input type="checkbox" id="wtai-bulk-bulk-generate-cb-placeholder" value="1" class="wtai-bulk-bulk-generate-cb-placeholder wtai-full-automation-input" 
										checked disabled />
								</div>
								<div class="wtai-full-automation-action-input-label" >
									<label for="wtai-bulk-bulk-generate-cb-placeholder" ><?php echo wp_kses_post( __( 'Generate new text', 'writetext-ai' ) ); ?></label>
								</div>
							</div>

							<div class="wtai-bulk-generate-type-wrap" >
								<div class="wtai-cta-radio-container-wrap" >
									<div class="wtai-cta-radio-option-wrap" >
										<label class="wtai-cta-radio-label" >
											<input type="radio" id="wtai-cta-bulk-generate-type-generate" 
												name="wtai_cta_bulk_generate_type_full_automation" value="generate" checked 
												class="wtai-cta-radio wtai-cta-bulk-generate-type wtai-cta-bulk-generate-type-generate wtai-full-automation-input" /> <?php echo wp_kses_post( __( 'Generate new text', 'writetext-ai' ) ); ?>
										</label>
									</div>
									<div class="wtai-cta-radio-option-wrap" >
										<label class="wtai-cta-radio-label-rewrite wtai-cta-radio-label wtai-cta-radio-option-label <?php echo WTAI_PREMIUM ? '' : 'wtai-disable-premium-feature wtai-disable-premium-feature-beige'; ?>" 
											title="<?php echo wp_kses_post( __( 'Rewrite is unavailable when reference product is selected.', 'writetext-ai' ) ) . ' '; ?>" >
											<input type="radio" id="wtai-cta-generate-type-rewrite" 
												name="wtai_cta_bulk_generate_type_full_automation" value="rewrite" 
												class="wtai-cta-radio wtai-cta-bulk-generate-type wtai-cta-bulk-generate-type-rewrite wtai-full-automation-input" /> <?php echo wp_kses_post( __( 'Rewrite existing', 'writetext-ai' ) ); ?>
										</label>
									</div>				
								</div>
							</div>
						</div>
					</div>

					<div class="wtai-full-automation-actions-item wtai-full-automation-actions-item-transfer <?php echo esc_attr( $transfer_cb_disabled_state_class ); ?> <?php echo esc_attr( $transfer_no_access_state_class ); ?>" >
						<div class="wtai-full-automation-actions-item-label">
							<?php echo wp_kses_post( __( 'Transfer', 'writetext-ai' ) ); ?>

							<span class="wtai-full-automation-transfer-icon-wrap" title="<?php echo esc_attr( '<span class="wtai-full-automation-transfer-icon-wrap-tooltip" >' . __( 'Website cron jobs have been disabled. This setting requires a cron job to function properly. Please enable it to ensure proper operation. You may need to contact your hosting provider or developer regarding this', 'writetext-ai' ) . '</span>' ); ?>" ></span>
						</div>
						<div class="wtai-full-automation-actions-item-option" >
							<div class="wtai-full-automation-action-input-wrap " >
								<div class="wtai-full-automation-action-input-option" >
								<input type="checkbox" <?php echo esc_attr( $transfer_cb_checked ); ?> <?php echo esc_attr( $transfer_cb_disabled ); ?> id="wtai-full-automation-transfer-checkbox" class="wtai-full-automation-transfer-checkbox wtai-full-automation-input" />
								</div>
								<div class="wtai-full-automation-action-input-label" >
									<label for="wtai-full-automation-transfer-checkbox" ><?php echo wp_kses_post( __( 'Transfer to WooCommerce', 'writetext-ai' ) ); ?></label>
								</div>
							</div>							
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="wtai-bulk-generate-tab-main-wrapper" >
			<div class="wtai-bulk-generate-tab-link-wrapper" >
				<div class="wtai-bulk-generate-tab-link-list-wrapper" >
					<?php
					$bulk_tab_ctr = 0;
					foreach ( $bulk_tabs_array as $tab_id => $tab_name ) {
						$bulk_tab_active_class = ( 0 === $bulk_tab_ctr ) ? 'wtai-active-tab' : '';
						?>
						<div class="wtai-bulk-generate-tab-link-item <?php echo esc_attr( $bulk_tab_active_class ); ?>" data-id="<?php echo esc_attr( $tab_id ); ?>" ><?php echo wp_kses_post( $tab_name ); ?></div>
						<?php
						++$bulk_tab_ctr;
					}
					?>
				</div>
			</div>
			<div class="wtai-bulk-generate-tab-content-wrapper" >
				<!-- Start: Text type -->
				<div class="wtai-bulk-generate-tab-content wtai-bulk-generate-tab-content-text-type wtai-active-tab" >
					<div class="wtai-bulk-generate-tab-content-inner" >
						<div class="wtai-tab-content-mobile-header" >
							<?php echo wp_kses_post( $bulk_tabs_array['text-type'] ); ?>
						</div>

						<div class="wtai-bulk-template-description-wrap" >
							<?php
							/* translators: %s: link to the backend */
							echo wp_kses_post( sprintf( __( "Don't see any templates? You can create and assign them in <a href='https://platform.writetext.ai/webshops' target='_blank' >platform.writetext.ai.</a> Assigned templates will appear here.", 'writetext-ai' ), WTAI_BACKEND_LINK . 'templates' ) );
							?>
						</div>

						<div class="wtai-product-container wtai-product-textfields-container">
							<div class="wtai-product-wrap wtai-product-all-trigger wtai-product-textfield-wrap">
								<div class="wtai-label-select-all-wrap">
									<label for="wtai-select-all-generate">
										<input type="checkbox" name="wtai_select_all_generate" id="wtai-select-all-generate" class="wtai-product-cb-all" <?php echo esc_attr( $text_types_is_checked ); ?> />
										<?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?>
									</label>
								</div>
								<?php echo wp_kses( $product_text_fields_full_automation, wtai_kses_allowed_html() ); ?>
							</div>
						</div>
					</div>
				</div>
				<!-- End: Text type -->

				<!-- Start: Keyword optimization -->				
				<div class="wtai-bulk-generate-tab-content wtai-bulk-generate-tab-content-keyword-optimization"  >
					<div class="wtai-bulk-generate-tab-content-inner" >
						<div class="wtai-tab-content-mobile-header" >
							<?php echo wp_kses_post( $bulk_tabs_array['keyword-optimization'] ); ?>
						</div>

						<div class="wtai-bulk-keyword-item-wrap wtai-bulk-keyword-sub-item-wrap" >							
							<div class="wtai-bulk-keyword-item-search-intent-wrap" >
								<label class="wtai-bulk-keyword-search-intent-label" >
									<div class="wtai-bulk-keyword-search-intent-label-text" >
										<span><?php echo wp_kses_post( __( 'Search intent', 'writetext-ai' ) ); ?></span>

										<div class="wtai-bulk-search-intent-tooltip wtai-tooltip">
											<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
											<div class="wtai-tooltiptext">
												<div class="wtai-tooltip-arrow"></div>
												<?php
												require WTAI_ABSPATH . 'templates/admin/intent-tooltip.php';
												?>
											</div>	
										</div>
									</div>

									<div class="wtai-negative-keywod-link-wrap" >
										<?php do_action( 'wtai_product_single_premium_badge', 'wtai-premium-negative-keywords-bulk' ); ?>

										<a class="<?php echo WTAI_PREMIUM ? '' : 'wtai-disabled'; ?>" href="<?php echo esc_url( 'https://platform.writetext.ai/keyword/negative-keywords' ); ?>" target="_blank" ><?php echo wp_kses_post( __( 'Review negative keywords', 'writetext-ai' ) ); ?></a>
									</div>
								</label>

								<div class="wtai-bulk-keyword-search-intent-option-list wtai-keyword-search-intent-option-list" >
									<?php
									foreach ( $bulk_search_intents as $bulk_search_intent_key => $bulk_search_intent_value ) {
										$bulk_selected_search_intent       = '';
										$bulk_selected_search_intent_class = '';
										if ( $bulk_search_intent_selected && in_array( $bulk_search_intent_key, $bulk_search_intent_selected, true ) ) {
											$bulk_selected_search_intent       = 'checked';
											$bulk_selected_search_intent_class = 'wtai-active';
										}
										?>
										<div class="wtai-bulk-keyword-search-intent-option-item wtai-keyword-search-intent-option-item wtai-keyword-search-intent-option-item-<?php echo esc_attr( $bulk_search_intent_key ); ?> <?php echo esc_attr( $bulk_selected_search_intent_class ); ?>" 
											data-id="<?php echo esc_attr( $bulk_search_intent_key ); ?>" >
											<input type="checkbox" id="wtai-keyword-search-intent-<?php echo esc_attr( $bulk_search_intent_key ); ?>" 
												class="wtai-bulk-keyword-search-intent-cb wtai-keyword-search-intent-cb" 
												value="<?php echo esc_attr( $bulk_search_intent_key ); ?>" 
												<?php echo esc_attr( $bulk_selected_search_intent ); ?> />
											<span class="wtai-keyword-search-intent-item-label" ><?php echo esc_html( $bulk_search_intent_value ); ?></span>
										</div>
										<?php
									}
									?>
								</div>
							</div>

							<div class="wtai-bulk-keyword-item-no-keywords-clusters-wrap wtai-button-text-length">
								<label>
									<div class="wtai-keyword-optimization-label">
										<?php echo wp_kses_post( __( 'No. of target keywords per product <i>(cluster-based pipelines)</i>', 'writetext-ai' ) ); ?>
									</div>
								</label>
								<div class="wtai-target-length-input-field-wrap" >
									<span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-no-cluster-based-pipeline-input" 
												name="wtai_no_of_cluster_based_pipeline" 
												class="wtai-specs-input wtai-max-text" 
												value="<?php echo wp_kses_post( $no_of_cluster_based_pipeline_value ); ?>" 
												data-original-value="<?php echo esc_attr( $no_of_cluster_based_pipeline_value ); ?>" 
												data-mintext="1" 
												data-maxtext="<?php echo esc_attr( $max_cbp_count ); ?>" >
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
								</div>
							</div>
						</div>

						<!-- Start: Bulk trigger actions -->
						<?php
						require WTAI_ABSPATH . 'templates/admin/metabox/bulk-trigger-actions.php';
						?>
						<!-- End: Bulk trigger actions -->
						
						<!-- Start: Automatic text optimization -->
						<div class="wtai-bulk-keyword-sub-item-wrap wtai-bulk-keyword-item-automatic-text-optimization-wrap">
							<div class="wtai-keyword-optimization-label">
								<?php echo wp_kses_post( __( 'Automatic text optimization in the pipeline', 'writetext-ai' ) ); ?>

								<div class="wtai-keyword-optimization-subtext-label" ><?php echo wp_kses_post( __( 'When trigger is met in the pipeline...', 'writetext-ai' ) ); ?></div>
							</div>

							<div class="wtai-keyword-options-wrap wtai-automatic-text-optimization-options-wrap <?php echo esc_attr( $trigger_disabled_class ); ?>" 
								title="<?php echo esc_attr( __( 'This option is disabled when trigger action selected is "None".', 'writetext-ai' ) ); ?>" >
								<?php
								foreach ( $automatic_text_options as $option_key => $option_text ) {
									?>
									<div class="wtai-keyword-option-item-wrap" >
										<label class="wtai-automatic-text-optimization-option-cb-label wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>-label" for="wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>" >
											<input type="radio" id="wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>" 
												name="wtai_automatic_text_optimization_bulk" 
												class="wtai-product-cb wtai-automatic-text-optimization-option-cb" 
												<?php checked( $option_key, $bulk_automatic_text_optimization_option_value ); ?> 
												<?php echo esc_attr( $trigger_option_disabled_state ); ?> 
												value="<?php echo esc_attr( $option_key ); ?>" > <span class="wtai-automatic-text-optimization-option-cb-text" ><?php echo wp_kses_post( $option_text ); ?></span>
										</label>
									</div>
									<?php
								}
								?>
							</div>										
						</div>
						<!-- End: Automatic text optimization -->

						<!-- Start: Bulk rewrite fields -->
						<?php
						require WTAI_ABSPATH . 'templates/admin/metabox/bulk-trigger-rewrite-fields.php';
						?>
						<!-- End: Bulk rewrite fields -->
					</div>
				</div>
				<!-- End: Keyword optimization -->

				<!-- Start: Tones, styles and audiences -->
				<div class="wtai-bulk-generate-tab-content wtai-bulk-generate-tab-content-tone-style-audience" >
					<div class="wtai-bulk-generate-tab-content-inner" >
						<div class="wtai-tab-content-mobile-header" >
							<?php echo wp_kses_post( $bulk_tabs_array['tone-style-audience'] ); ?>
						</div>

						<div class="wtai-bulk-voice-style-wrap">
							<div class="wtai-bulk-voice-style-inner-wrap">
								<div class="wtai-bulk-voice-style-instruction-wrap">
									<?php echo wp_kses_post( __( 'Choose one method.', 'writetext-ai' ) ); ?>
								</div>

								<div class="wtai-bulk-voice-style-trained-ai-model-wrap">
									<!-- Start: Trained model -->
									<div class="wtai-bulk-trained-ai-model-wrap wtai-bulk-voice-style-type-wrap" >
										
										<div class="wtai-bulk-voice-type-radio-wrap wtai-trained-model-tooltip-event-wrap">
											<input type="radio" class="wtai-bulk-voice-type-radio" name="wtai_bulk_voice_type_full_auto" id="wtai-bulk-voice-type-radio-trained-ai-model-full-automation" value="trained-ai-model" />
											<label class="wtai-bulk-trained-ai-model-cb-label" for="wtai-bulk-voice-type-radio-trained-ai-model-full-automation">
												<span class="wtai-bulk-trained-ai-model-cb-text"><?php echo wp_kses_post( __( 'Brand voice', 'writetext-ai' ) ); ?></span>
											</label>
										</div>
										
										<div class="wtai-bulk-trained-ai-model-select-wrap wtai-trained-model-tooltip-event-wrap" >
											<select name="wtai_bulk_trained_ai_model_select_full_automation" id="wtai-bulk-trained-ai-model-select-full-automation" class="wtai-bulk-trained-ai-model-select" >
												<option value="0" ><?php echo wp_kses_post( __( 'Select...', 'writetext-ai' ) ); ?></option>
												<?php echo wp_kses( $training_models_options_html, wtai_kses_allowed_html() ); ?>
											</select>
										</div>	
										
										<div class="wtai-trained-ai-model-tooltip wtai-trained-ai-model-tooltip-bulk wtai-tooltip">
											<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
											<div class="wtai-tooltiptext">
												<div class="wtai-tooltip-arrow"></div>

												<?php echo wp_kses_post( wtai_get_brand_voice_tooltip_text() ); ?>
											</div>	
										</div>
									</div>
									<!-- End: Trained model -->
								</div>
								<div class="wtai-bulk-voice-style-general-wrap wtai-bulk-voice-style-type-wrap wtai-bulk-voice-style-active">
									<div class="wtai-bulk-voice-style-general-text-wrap">
										<div class="wtai-bulk-voice-type-radio-wrap">
											<input type="radio" class="wtai-bulk-voice-type-radio" name="wtai_bulk_voice_type_full_auto" id="wtai-bulk-voice-type-radio-general-full-automation" value="general" checked />
											<label for="wtai-bulk-voice-type-radio-general-full-automation"><?php echo wp_kses_post( __( 'Configure tones, style, audiences', 'writetext-ai' ) ); ?></label>
										</div>
									</div>

									<div class="wtai-bulk-voice-style-general-options-wrap">
										<?php echo wp_kses( $style_and_tones_full_automation, wtai_kses_allowed_html() ); ?>
									</div>

									<div class="wtai-bulk-voice-style-type-clicker-wrap" data-type="general" ></div>
								</div>
							</div>							
						</div>
					</div>
					<?php
						$check          = '';
						$classref       = 'disabled';
						$bulk_ref_title = __( 'Reference product is unavailable when doing rewrite.', 'writetext-ai' );

					if ( 0 !== $bulk_reference_product_id ) {
						$check          = 'checked';
						$classref       = '';
						$bulk_ref_title = '';
					}
					?>
						<?php
								$html      = '<div class="wtai-reference-product-wrapper wtai-bulk-reference-product-wrapper" title="' . $bulk_ref_title . '" >
                                            <label for="wtai-bulk-custom-style-ref-prod-full-automation">
                                            <input type="checkbox" name="wtai_bulk_custom_style_ref_prod_full_automation" class="wtai-bulk-custom-style-ref-prod" data-type="custom-style-refprod" id="wtai-bulk-custom-style-ref-prod-full-automation" value="1" ' . $check . '/><span class="wtai-ref-product-span-wrap" ><span>' . __( 'Reference product', 'writetext-ai' ) . '</span></span></label>
                                            <select data-product-id="' . $bulk_reference_product_id . '" class="wtai-bulk-custom-style-ref-product-select wtai-bulk-custom-style-ref-product-select-full-automation ' . $classref . '" name="wtai_custom_style_ref_prod_sel_full_automation" data-type="style" placeholder="' . __( 'Select or enter product name', 'writetext-ai' ) . '">';
									$html .= '</select>
                                                <div class="wtai-tooltip"><span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
                                                    <div class="wtai-tooltiptext"><div class="wtai-tooltip-arrow"></div>'
													. '<p>' . __( 'If you have already edited a certain product’s texts to fit the specific style and structure that you want, you can set it as a “Reference product” which WriteText.ai will use as the basis for generating text.', 'writetext-ai' ) . '</p>
                                                    <p>' . __( 'When using a reference product, the individual settings for tone, style, and audience will be ignored, unless the specific text type you’re generating does not have a counterpart in your reference product, in which case WriteText.ai will revert to the individual settings for tone, style, and audience.', 'writetext-ai' ) . '</p>
                                                    <p>' . __( 'Note that image alt text generation will not be affected by the reference product.', 'writetext-ai' ) . '</p>
                                                    <p>' . __( 'The credit cost for generating text using a reference product will depend on the length of the reference text and any formatting (e.g., bold, italics, numbered or bulleted lists) applied to it. For a more detailed explanation, you may read our FAQ section on <a href="https://writetext.ai/frequently-asked-questions#credit-cost" target="_blank" >how credit cost is calculated.</a>.', 'writetext-ai' ) . '</p>
                                                    </div>
                                                </div>
                                        </div>';
										echo wp_kses( $html, wtai_kses_allowed_html() );
						?>
				</div>
				<!-- END: Tones, styles and audiences -->

				<!-- Start: Attributes -->
				<div class="wtai-bulk-generate-tab-content wtai-bulk-generate-tab-content-attributes" >
					<div class="wtai-bulk-generate-tab-content-inner" >
						<div class="wtai-tab-content-mobile-header" >
							<?php echo wp_kses_post( $bulk_tabs_array['attributes'] ); ?>
						</div>

						<div class="wtai-product-container wtai-product-attributes-container wtai-product-all-trigger wtai-bulk-prod-attribute-wrapper">
							<span class="wtai-product-attr-title wtai-tab-content-mobile-header-hidden-on-mobile"><?php echo wp_kses_post( __( 'Product data', 'writetext-ai' ) ); ?></span>

							<div class="wtai-product-attr-description" >
								<?php echo wp_kses_post( __( 'Product data includes Attributes, Custom Fields, your product image, and optional Product Research (up to 50 data fields per product at no extra cost).', 'writetext-ai' ) ); ?>
							</div>

							<div class="wtai-label-select-all-wrap">
								<label for="wtai-select-all-attr">
									<input type="checkbox" name="wtai_select_all_attr" id="wtai-select-all-attr" class="wtai-product-cb-all" />
									<?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?>
								</label>
							</div>
						
							<?php echo wp_kses( $product_attribute, wtai_kses_allowed_html() ); ?>
						</div>
					</div>

					<div class="wtai-bulk-other-details-wrap wtai-char-count-bulk-parent-wrap" >
						<label for="wtai-bulk-other-details" >
							<span><?php echo wp_kses_post( __( 'Special instructions', 'writetext-ai' ) ); ?></span>
							<div class="wtai-special-sintruction-tooltip wtai-tooltip wtai-tooltip-bottom">
								<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
								<div class="wtai-tooltiptext">
									<div class="wtai-tooltip-arrow"></div>
									<?php
									echo wp_kses_post( __( 'Enter other details or instructions that you would like WriteText.ai to consider in generating text for the products you selected (e.g., add information on discounts, special sales, etc). This will not replace any details you may have added in the “Other product details” section in the individual product pages. Special instructions will be cleared at the end of a user session.', 'writetext-ai' ) );
									?>
								</div>	
							</div>
						</label>
						
						<textarea id="wtai-bulk-other-details" class="wtai-max-length-field wtai-bulk-other-details" maxlength="<?php echo esc_attr( $max_other_details_length ); ?>" ><?php echo wp_kses_post( $bulk_user_preference['special_instructions'] ); ?></textarea>
						
						<div class="wtai-bulk-other-details-bottom-wrap" >
							<p class="wtai-sub-desc" ><?php echo wp_kses_post( __( 'Use a comma to separate details.', 'writetext-ai' ) ); ?></p>
							<div class="wtai-char-count-wrap">
								<span class="wtai-char-count-bulk"><?php echo esc_attr( strlen( $bulk_user_preference['special_instructions'] ) ); ?></span>/<span class="wtai-max-count"><?php echo esc_attr( $max_other_details_length ); ?></span> <?php echo wp_kses_post( __( ' Char', 'writetext-ai' ) ); ?>
							</div>
						</div>
					</div>
				</div>
				<!-- END: Attributes -->

				<!-- Start: Text lengths -->
				<div class="wtai-bulk-generate-tab-content wtai-bulk-generate-tab-content-text-length" >
					<div class="wtai-bulk-generate-tab-content-inner" >
						<div class="wtai-tab-content-mobile-header" >
							<?php echo wp_kses_post( $bulk_tabs_array['text-length'] ); ?>
						</div>
						<div id="wtai-template-target-length-notice" class="wtai-template-target-length-notice wtai-custom-notice notice-warning wtai-notice" style="margin-bottom: 20px;text-align: left;" >
							<p>
							<?php
							/* translators: %s: backend login link */
							echo wp_kses_post( sprintf( __( 'Target length is not considered when you use a template. To set up and assign templates to this webshop, go to your <a href="%s" target="_blank" >platform.writetext.ai</a> account.', 'writetext-ai' ), WTAI_BACKEND_LINK ) );
							?>
							</p>
						</div>
						<?php
						$min_output_words = $global_rule_fields['minOutputWords'];
						$max_output_words = $global_rule_fields['maxOutputWords'];
						?>
						<div class="wtai-product-container wtai-product-textlength-container">
							<div class="wtai-bulk-product-textlength-item-wrap" >
								<div class="wtai-product-textlength-title">
									<div class="wtai-product-textlength-title-header-wrap" >
										<?php echo wp_kses_post( __( 'Product description', 'writetext-ai' ) ); ?>
									</div>
									<div class="wtai-product-textlength-title-sub-header-wrap" >
										<?php echo wp_kses_post( __( 'Target length (in words)', 'writetext-ai' ) ); ?>
									</div>
								</div>
								
								<div class="wtai-product-textlength-field-container wtai-product-textlength-field-container-desc wtai-button-text-length wtai-tooltip-bulk-length-set" >
									<span class="wtai-product-textlength-field-wrapper wtai-min">
										<span class="wtai-text-label"><?php echo wp_kses_post( __( 'Min', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-product-description-length-min" class="wtai-specs-input wtai-min-text" value="<?php echo esc_attr( wp_unslash( $product_description_length['min'] ) ); ?>" data-original-value="<?php echo esc_attr( $product_description_length['min'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>"/>
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
									<span class="wtai-product-textlength-field-wrapper">
										<span class="wtai-text-label"><?php echo wp_kses_post( __( 'Max', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-product-description-length-max" class="wtai-bulk-product-max-length wtai-specs-input wtai-max-text" value="<?php echo esc_attr( wp_unslash( $product_description_length['max'] ) ); ?>" data-original-value="<?php echo esc_attr( $product_description_length['max'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>"/>
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
								</div>
							</div>
							
							<div class="wtai-bulk-product-textlength-item-wrap" >
								<div class="wtai-product-textlength-title">
									<div class="wtai-product-textlength-title-header-wrap" >
										<?php echo wp_kses_post( __( 'Product short description', 'writetext-ai' ) ); ?>
									</div>
									<div class="wtai-product-textlength-title-sub-header-wrap" >
										<?php echo wp_kses_post( __( 'Target length (in words)', 'writetext-ai' ) ); ?>
									</div>
								</div>
								
								<div class="wtai-product-textlength-field-container wtai-button-text-length wtai-tooltip-bulk-length-set" >
									<span class="wtai-product-textlength-field-wrapper wtai-min">
										<span class="wtai-text-label"><?php echo wp_kses_post( __( 'Min', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-product-excerpt-length-min" class="wtai-specs-input wtai-min-text" value="<?php echo esc_attr( wp_unslash( $product_excerpt_length['min'] ) ); ?>" data-original-value="<?php echo esc_attr( $product_excerpt_length['min'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" />
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
									<span class="wtai-product-textlength-field-wrapper">
										<span class="wtai-text-label"><?php echo wp_kses_post( __( 'Max', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-product-excerpt-length-max" class="wtai-bulk-product-max-length wtai-specs-input wtai-max-text" value="<?php echo esc_attr( wp_unslash( $product_excerpt_length['max'] ) ); ?>" data-original-value="<?php echo esc_attr( $product_excerpt_length['max'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" />
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
								</div>
							</div>                            
						</div>
					</div>
				</div>
				<!-- END: Text lengths -->				
			</div>
		</div>
	</div>
	
	<div class="wtai-footer-modal wtai-footer-modal-full-automation wtai-d-flex" >
		<div class="wtai-bulk-footer-left-wrap" >
			<a href="https://writetext.ai/knowledge-base/plans-pricing/how-is-credit-cost-calculated" target="_blank" ><?php echo wp_kses_post( __( 'How is credit cost calculated?', 'writetext-ai' ) ); ?></a>
		</div>

		<div class="wtai-bulk-footer-right-wrap" >		
			<?php do_action( 'wtai_no_template_warning', 'wtai-bulk-no-template-warning-wrap-full-automation' ); ?>
			
			<a class="button button-primary wtai-generate-bulk-btn wtai-generate-full-automation-bulk-btn" id="wtai-generate-bulk-btn" data-rewrite-proceed="0" 
				onClick="wtaiBulkGenerate(this, event)" >
				<span class="wtai-generate-bulk-txt-btn" >
					<?php echo wp_kses_post( __( 'Run full automation', 'writetext-ai' ) ) . ' '; ?>
				</span>
			</a>

			<input type="hidden" class="wtai-generate-bulk-type-identifier" value="<?php echo esc_attr( $bulk_popup_type ); ?>" />
		</div>
	</div>
</div>