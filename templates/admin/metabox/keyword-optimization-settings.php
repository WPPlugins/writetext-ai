<?php
/**
 * Keyword optimizations settings template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/* Trigger action options */
$trigger_action_options = wtai_keyword_trigger_actions_options( true );

/* Automatic text options options */
$automatic_text_options = wtai_keyword_automatic_text_options();

/* Product Fields */
$product_text_fields = wtai_get_product_text_fields( false );

/* Category Fields */
$category_text_fields = wtai_get_category_text_fields();

// Keyword optimization setting values.
$no_of_cluster_based_pipeline_value          = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline' );
$no_of_cluster_based_pipeline_category_value = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline_category' );
$trigger_action_option_value                 = apply_filters( 'wtai_global_settings', 'wtai_trigger_action' );
$automatic_text_optimization_option_value    = apply_filters( 'wtai_global_settings', 'wtai_automatic_text_optimization' );
$ko_product_text_fields_value                = apply_filters( 'wtai_global_settings', 'wtai_ko_product_text_fields' );
$ko_category_text_fields_value               = apply_filters( 'wtai_global_settings', 'wtai_ko_category_text_fields' );

$card_class_wrapper     = 'wtai-setting';
$card_sub_class_wrapper = 'wtai-card wtai-card-details-wrapper';
$is_setup_page          = false;
if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
	$card_class_wrapper     = '';
	$card_sub_class_wrapper = 'wtai-sub-card-wrapper';
	$is_setup_page          = true;
}

$trigger_action_levels              = wtai_get_trigger_action_levels();
$trigger_action_options_mini_labels = wtai_keyword_trigger_actions_mini_labels();

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
$max_cbp_count      = isset( $global_rule_fields['maxKeywords'] ) ? intval( $global_rule_fields['maxKeywords'] ) - 1 : WTAI_MAX_CBP_COUNT;

$source = get_option( 'wtai_installation_source', '' );

$eligible_product_text_fields = wtai_filter_text_fields_supported_by_seo_plugin( array_keys( $product_text_fields ) );

$eligible_category_text_fields = array_keys( $category_text_fields );
$eligible_category_text_fields = wtai_filter_category_text_fields_supported_by_seo_plugin( $eligible_category_text_fields, $source );

$tooltip_ko_content_text = '';
if ( ! WTAI_PREMIUM ) {
	$tooltip_ko_content_text = esc_attr( __( 'These settings are enabled for Professional and Enterprise accounts only.', 'writetext-ai' ) );
}

$cron_status                        = wtai_get_wp_cron_status();
$auto_transfer_publish_option_class = '';
if ( ! $cron_status ) {
	$auto_transfer_publish_option_class = 'wtai-show-warning';
}
?>
<!-- Start: Keyword optimization -->
<div class="wtai-card-container-wrapper <?php echo esc_attr( $card_class_wrapper ); ?> wtai-tbc-content wtai-tbc-keyword-optimization-content wtai-keyword-optimization-main-wrap" 
	data-nav-link="wtai-tbc-keyword-optimization" >
	<div class="<?php echo esc_attr( $card_sub_class_wrapper ); ?> wtai-target-length">
		<div class="wtai-step-title">
			<?php echo wp_kses_post( __( 'Keyword optimization', 'writetext-ai' ) ); ?>

			<?php do_action( 'wtai_product_single_premium_badge', 'wtai-premium-keyword-settings' ); ?>
		</div>
		<div class="wtai-content wtai-ko-optimization-content <?php echo WTAI_PREMIUM ? '' : 'wtai-disable-premium-feature'; ?>" 
			title="<?php echo esc_attr( $tooltip_ko_content_text ); ?>" >
			<?php if ( ! $is_setup_page ) { ?>
				<p>
					<?php echo wp_kses_post( __( 'Customize how WriteText.ai optimizes your pages by setting the number of target keywords per page, choosing between automatic regeneration or flagging for review, and defining triggers based on ranking or time. You can also specify which text types to optimize. These settings apply globally unless customized for specific pages.', 'writetext-ai' ) ); ?>
				</p>
			<?php } ?>

			<!-- Start: No of CBP -->
			<div class="wtai-keyword-optimization-section wtai-button-text-length wtai-no-keywords-clusters">
				<div class="wtai-cbp-counter-item-wrap" >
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
				<div class="wtai-cbp-counter-item-wrap" >
					<label>
						<div class="wtai-keyword-optimization-label">
							<?php echo wp_kses_post( __( 'No. of target keywords per category <i>(cluster-based pipelines)</i>', 'writetext-ai' ) ); ?>
						</div>
					</label>
					<div class="wtai-target-length-input-field-wrap" >
						<span>
							<span class="wtai-input-group">
								<input type="number" id="wtai-no-cluster-based-pipeline-category-input" 
									name="wtai_no_of_cluster_based_pipeline_category" 
									class="wtai-specs-input wtai-max-text" 
									value="<?php echo wp_kses_post( $no_of_cluster_based_pipeline_category_value ); ?>" 
									data-original-value="<?php echo esc_attr( $no_of_cluster_based_pipeline_category_value ); ?>" 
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
			<!-- End: No of CBP -->

			<div class="wtai-keyword-optimization-section wtai-trigger-action-main">
				
				<div class="wtai-keyword-optimization-main-content wtai-trigger-action" >
					<?php
					// Add disable states when trigger action "none" is selected.
					$trigger_disabled_class        = '';
					$trigger_option_disabled_state = '';
					if ( $is_setup_page && 'none' === $trigger_action_option_value ) {
						$trigger_disabled_class        = 'wtai-disabled-trigger-action';
						$trigger_option_disabled_state = ' disabled ';
					}
					?>
										

					<!-- Start: Trigger action -->
					<?php if ( $is_setup_page ) { ?>
						<div class="wtai-keyword-optimization-main-sub-content">
							<div class="wtai-keyword-optimization-label wtai-keyword-optimization-label-flex" >
								<div class="wtai-keyword-optimization-label-left" >
									<?php echo wp_kses_post( __( 'Trigger', 'writetext-ai' ) ); ?>

									<div class="wtai-keyword-optimization-subtext-label" >
										<?php echo wp_kses_post( __( 'Monitoring for this trigger will only start once you transfer the text optimized with the keyword.', 'writetext-ai' ) ); ?>
									</div>
								</div>
							</div>

							<div class="wtai-keyword-options-wrap wtai-trigger-action-options-wrap" >											
								<?php
								foreach ( $trigger_action_options as $option_key => $option_text ) {
									?>
									<div class="wtai-keyword-option-item-wrap wtai-button-text-length" >
										<label for="wtai-trigger-action-option-cb-<?php echo esc_attr( $option_key ); ?>" >
											<input type="radio" id="wtai-trigger-action-option-cb-<?php echo esc_attr( $option_key ); ?>" 
												name="wtai_trigger_action" 
												class="wtai-product-cb wtai-trigger-action-option-cb" 
												<?php checked( $option_key, $trigger_action_option_value ); ?> 
												value="<?php echo esc_attr( $option_key ); ?>" > <?php echo wp_kses( $option_text, wtai_kses_allowed_html() ); ?>
										</label>
									</div>
									<?php
								}
								?>
							</div>
						</div>
						<?php
					} else {
						?>
						<div class="wtai-keyword-optimization-main-sub-content wtai-ko-trigger-action-level-wrap">
							<div class="wtai-tab-main-wrapper" >
								<div class="wtai-tab-link-wrapper" >
									<div class="wtai-tab-link-list-wrapper" >
										<?php
										// Display tab trigger actions per level difficulty.
										$tab_ctr = 0;
										foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
											$tab_active_class = ( 0 === $tab_ctr ) ? 'wtai-active-tab' : '';
											?>
											<div class="wtai-tab-link-item wtai-tab-link-item-<?php echo esc_attr( $ta_level_key ); ?> <?php echo esc_attr( $tab_active_class ); ?>" data-id="<?php echo esc_attr( $ta_level_key ); ?>" >
												<span class="wtai-tab-link-item-label-txt" ><?php echo wp_kses_post( $ta_level ); ?></span>
												<span class="wtai-tab-link-item-sub-txt">-</span>
											</div>
											<?php
											++$tab_ctr;
										}
										?>
									</div>
								</div>

								<div class="wtai-tab-content-mobile-header" >
									<?php echo wp_kses_post( __( 'Trigger', 'writetext-ai' ) ); ?>

									<div class="wtai-keyword-optimization-subtext-label" >
										<?php echo wp_kses_post( __( 'Monitoring for this trigger will only start once you transfer the text optimized with the keyword.', 'writetext-ai' ) ); ?>
									</div>
								</div>

								<div class="wtai-tab-content-wrapper" >
									<div class="wtai-tab-content-loader" ></div>

									<?php
									// Display tab trigger actions per level difficulty.
									$tab_ctr = 0;
									foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
										$tab_active_class = ( 0 === $tab_ctr ) ? 'wtai-active-tab' : '';
										?>
										<div class="wtai-tab-content wtai-tab-content-<?php echo esc_attr( $ta_level_key ); ?> <?php echo esc_attr( $tab_active_class ); ?>" data-id="<?php echo esc_attr( $ta_level_key ); ?>" >
											<div class="wtai-tab-content-inner" >
												

												<div class="wtai-keyword-optimization-label wtai-keyword-optimization-label-flex" >
													<div class="wtai-keyword-optimization-label-left" >
														<?php echo wp_kses_post( __( 'Trigger', 'writetext-ai' ) ); ?>

														<div class="wtai-keyword-optimization-subtext-label" >
															<?php echo wp_kses_post( __( 'Monitoring for this trigger will only start once you transfer the text optimized with the keyword.', 'writetext-ai' ) ); ?>
														</div>
													</div>
												</div>

												<div class="wtai-tab-link-item-mobile-headline wtai-tab-link-item wtai-tab-link-item-<?php echo esc_attr( $ta_level_key ); ?> <?php echo esc_attr( $tab_active_class ); ?>" data-id="<?php echo esc_attr( $ta_level_key ); ?>" >
													<span class="wtai-tab-link-item-label-txt" ><?php echo wp_kses_post( $ta_level ); ?></span>
													<span class="wtai-tab-link-item-sub-txt">-</span>
												</div>

												<div class="wtai-keyword-options-wrap wtai-trigger-action-options-wrap" >											
													<?php
													$trigger_action_options_per_level = wtai_keyword_trigger_actions_options( true, $ta_level_key );
													$trigger_action_option_value      = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_' . $ta_level_key );

													foreach ( $trigger_action_options_per_level as $option_key => $option_text ) {
														$mini_label = $trigger_action_options_mini_labels[ $option_key ];
														?>
														<div class="wtai-keyword-option-item-wrap wtai-button-text-length" >
															<label for="wtai-trigger-action-option-cb-<?php echo esc_attr( $ta_level_key ); ?>-<?php echo esc_attr( $option_key ); ?>" >
																<input type="radio" id="wtai-trigger-action-option-cb-<?php echo esc_attr( $ta_level_key ); ?>-<?php echo esc_attr( $option_key ); ?>" 
																	name="wtai_trigger_action_<?php echo esc_attr( $ta_level_key ); ?>" 
																	class="wtai-product-cb wtai-trigger-action-option-cb wtai-trigger-action-option-cb-<?php echo esc_attr( $ta_level_key ); ?>" 
																	data-mini-label="<?php echo esc_attr( $mini_label ); ?>" 
																	<?php checked( $option_key, $trigger_action_option_value ); ?> 
																	value="<?php echo esc_attr( $option_key ); ?>" > <?php echo wp_kses( $option_text, wtai_kses_allowed_html() ); ?>
															</label>
														</div>
														<?php
													}
													?>
												</div>
											</div>	
										</div>
										<?php
										++$tab_ctr;
									}
									?>
								</div>

								<div class="wtai-tab-footer-wrapper" >
									<div class="wtai-tab-footer-inner-wrapper" >
										<input type="button" class="button wtai-save-update-level-trigger-btn" value="<?php echo wp_kses_post( __( 'Save & update triggers for processed items', 'writetext-ai' ) ); ?>" />
									</div>
								</div>
							</div>
						</div>
						<?php
					}
					?>
					<!-- End: Trigger action -->

					<!-- Start: Automatic text optimization -->
					<div class="wtai-keyword-optimization-main-sub-content">
						<div class="wtai-keyword-optimization-label">
							<?php echo wp_kses_post( __( 'Automatic text optimization in the pipeline', 'writetext-ai' ) ); ?>

							<div class="wtai-keyword-optimization-subtext-label" >
								<?php echo wp_kses_post( __( 'When trigger is met in the pipeline...', 'writetext-ai' ) ); ?>
							</div>
						</div>

						<div class="wtai-keyword-options-wrap wtai-automatic-text-optimization-options-wrap <?php echo esc_attr( $trigger_disabled_class ); ?>" >
							<?php
							foreach ( $automatic_text_options as $option_key => $option_text ) {
								?>
								<div class="wtai-keyword-option-item-wrap" >
									<label class="wtai-automatic-text-optimization-option-cb-label wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>-label" for="wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>" >
										<input type="radio" id="wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>" 
											name="wtai_automatic_text_optimization" 
											class="wtai-product-cb wtai-automatic-text-optimization-option-cb" 
											<?php checked( $option_key, $automatic_text_optimization_option_value ); ?> 
											<?php echo esc_attr( $trigger_option_disabled_state ); ?> 
											value="<?php echo esc_attr( $option_key ); ?>" > <?php echo wp_kses_post( $option_text ); ?>
									</label>
								</div>
								<?php
							}
							?>
						</div>										
					</div>
					<!-- End: Automatic text optimization -->

					<!-- Start: Product Fields -->
					<div class="wtai-keyword-optimization-main-sub-content wtai-ko-product-fields-wrap">
						<div class="wtai-keyword-optimization-label">
							<?php echo wp_kses_post( __( 'Apply to product text types:', 'writetext-ai' ) ); ?>

							<?php if ( ! $is_setup_page ) { ?>
								<div class="wtai-ko-fields-label-subtext">
									<p><?php echo wp_kses_post( __( 'Select the text types that you want to be automatically optimized, based on your selection above.', 'writetext-ai' ) ); ?></p>
									<p><?php echo wp_kses_post( __( 'Only text types previously generated in WriteText.ai will be updated; otherwise it will be skipped.', 'writetext-ai' ) ); ?></p>
								</div>						
							<?php } ?>
						</div>

						<?php
						$check_all_product_fields = ( $ko_product_text_fields_value && count( $eligible_product_text_fields ) === count( array_intersect( $eligible_product_text_fields, $ko_product_text_fields_value ) ) ) ? 'checked' : '';
						?>
						<div class="wtai-keyword-options-wrap wtai-product-text-field-options-wrap wtai-flex-column-options <?php echo esc_attr( $trigger_disabled_class ); ?>" >
							<div class="wtai-keyword-option-item-wrap wtai-select-all-wrap" >
								<label for="wtai-product-text-field-option-cb-all" >
									<input type="checkbox" id="wtai-product-text-field-option-cb-all" 
										class="wtai-product-cb wtai-product-text-field-option-cb-all" 
										<?php echo esc_attr( $check_all_product_fields ); ?> 
										<?php echo esc_attr( $trigger_option_disabled_state ); ?> 
										value="all" /> <?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?> 
								</label>
							</div>

							<?php
							foreach ( $product_text_fields as $option_key => $option_text ) {
								$is_supported_by_seo_plugin = wtai_is_text_field_supported_by_seo_plugin( $option_key );
								$selected_product           = ( $is_supported_by_seo_plugin && $ko_product_text_fields_value && in_array( $option_key, $ko_product_text_fields_value, true ) ) ? 'checked' : '';
								$field_disabled_class       = $is_supported_by_seo_plugin ? '' : 'wtai-disabled-seo-field wtai-no-supported-seo-field';
								$field_disabled_state       = $is_supported_by_seo_plugin ? $trigger_option_disabled_state : 'disabled';
								$tooltip_text               = $is_supported_by_seo_plugin ? '' : __( 'No supported SEO plugin found', 'writetext-ai' );
								?>
								<div class="wtai-keyword-option-item-wrap <?php echo esc_attr( $field_disabled_class ); ?>" >
									<label for="wtai-product-text-field-option-cb-<?php echo esc_attr( $option_key ); ?>" title="<?php echo esc_attr( $tooltip_text ); ?>" >
										<input type="checkbox" id="wtai-product-text-field-option-cb-<?php echo esc_attr( $option_key ); ?>" 
											name="wtai_ko_product_text_fields[]" 
											<?php echo esc_attr( $selected_product ); ?> 
											<?php echo esc_attr( $field_disabled_state ); ?>
											class="wtai-product-cb wtai-product-text-field-option-cb" 
											value="<?php echo esc_attr( $option_key ); ?>" > <?php echo wp_kses_post( $option_text ); ?>
									</label>
								</div>
								<?php
							}
							?>
						</div>
					</div>
					<!-- End: Product Fields -->

					<!-- Start: Category Fields -->
					<div class="wtai-keyword-optimization-main-sub-content wtai-keyword-optimization-main-sub-content-category wtai-ko-category-fields-wrap">
						<div class="wtai-keyword-optimization-label">
							<?php echo wp_kses_post( __( 'Apply to category text types:', 'writetext-ai' ) ); ?>

							<?php if ( ! $is_setup_page ) { ?>
								<div class="wtai-ko-fields-label-subtext">
									<p><?php echo wp_kses_post( __( 'Select the text types that you want to be automatically optimized, based on your selection above.', 'writetext-ai' ) ); ?></p>
									<p><?php echo wp_kses_post( __( 'Only text types previously generated in WriteText.ai will be updated; otherwise it will be skipped.', 'writetext-ai' ) ); ?></p>
								</div>
							<?php } ?>
						</div>

						<?php
						$check_all_category_fields = ( $ko_category_text_fields_value && count( $eligible_category_text_fields ) === count( array_intersect( $eligible_category_text_fields, $ko_category_text_fields_value ) ) ) ? 'checked' : '';
						?>
						<div class="wtai-keyword-options-wrap wtai-category-text-field-options-wrap wtai-flex-column-options <?php echo esc_attr( $trigger_disabled_class ); ?>" >
							<div class="wtai-keyword-option-item-wrap wtai-select-all-wrap" >
								<label for="wtai-category-text-field-option-cb-all" >
									<input type="checkbox" id="wtai-category-text-field-option-cb-all" 
										class="wtai-product-cb wtai-category-text-field-option-cb-all" 
										<?php echo esc_attr( $check_all_category_fields ); ?> 
										<?php echo esc_attr( $trigger_option_disabled_state ); ?> 
										value="all" /> <?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?>
								</label>
							</div>
							<?php
							foreach ( $category_text_fields as $option_key => $option_text ) {
								$disabled_by_all_in_one_free = wtai_seo_plugin_supports_only_category_description( $source ) && 'category_description' !== $option_key;
								$disabled_by_no_seo_plugin   = ! wtai_is_text_field_supported_by_seo_plugin( $option_key );
								$is_disabled_by_seo          = $disabled_by_all_in_one_free || $disabled_by_no_seo_plugin;
								$selected_category           = ( ! $is_disabled_by_seo && $ko_category_text_fields_value && in_array( $option_key, $ko_category_text_fields_value, true ) ) ? 'checked' : '';
								$force_disable_class         = $is_disabled_by_seo ? 'wtai-disabled-seo-field' : '';
								$forced_disable_cb           = $is_disabled_by_seo ? 'disabled' : $trigger_option_disabled_state;
								$tooltip_text                = '';

								if ( $disabled_by_no_seo_plugin ) {
									$force_disable_class .= ' wtai-no-supported-seo-field';
									$tooltip_text         = __( 'No supported SEO plugin found', 'writetext-ai' );
								} elseif ( $disabled_by_all_in_one_free ) {
									$tooltip_text = __( 'Field not supported by SEO plugin', 'writetext-ai' );
								}
								?>
								<div class="wtai-keyword-option-item-wrap <?php echo esc_attr( $force_disable_class ); ?>" >
									<label for="wtai-category-text-field-option-cb-<?php echo esc_attr( $option_key ); ?>" title="<?php echo esc_attr( $tooltip_text ); ?>" >
										<input type="checkbox" id="wtai-category-text-field-option-cb-<?php echo esc_attr( $option_key ); ?>" 
											name="wtai_ko_category_text_fields[]" 
											<?php echo esc_attr( $selected_category ); ?> 
											<?php echo esc_attr( $forced_disable_cb ); ?> 
											class="wtai-category-cb wtai-category-text-field-option-cb" 
											value="<?php echo esc_attr( $option_key ); ?>" > <?php echo wp_kses_post( $option_text ); ?>
									</label>
								</div>
								<?php
							}
							?>
						</div>
					</div>
					<!-- End: Category Fields -->
				</div>
			</div>
		</div>
	</div>
</div>
<!-- End: Keyword optimization -->
