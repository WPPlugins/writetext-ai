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
	'tone-style-audience'  => __( 'Tones, Style, Audiences', 'writetext-ai' ),
	'attributes'           => __( 'Product data', 'writetext-ai' ),
	'text-length'          => __( 'Text length', 'writetext-ai' ),
	'keyword-optimization' => __( 'Keyword optimization', 'writetext-ai' ),
);

$bulk_search_intents = wtai_get_search_intents();

$no_of_cluster_based_pipeline_value = $bulk_user_preference['no_of_clusters'];

$bulk_search_intent_selected = $bulk_user_preference['search_intent'];

$bulk_automatic_keyword_optimization = $bulk_user_preference['automatically_optimize_keywords'];

$bulk_automatic_text_optimization_option_value = $bulk_user_preference['automatic_text_optimization'];

/* Automatic text options options */
$automatic_text_options = wtai_keyword_automatic_text_options();

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
$max_cbp_count      = isset( $global_rule_fields['maxKeywords'] ) ? intval( $global_rule_fields['maxKeywords'] ) - 1 : WTAI_MAX_CBP_COUNT;

$bulk_reference_product_id = isset( $bulk_user_preference['reference_product_id'] ) ? $bulk_user_preference['reference_product_id'] : 0;

$bulk_popup_type = 'bulk_keyword_analysis';

$cron_status                        = wtai_get_wp_cron_status();
$auto_transfer_publish_option_class = '';
if ( ! $cron_status ) {
	$auto_transfer_publish_option_class = 'wtai-show-warning';
}
?>

<div id="wtai-bulk-keyword-analysis-modal" class="wtai-bulk-generate-modal wtai-bulk-generate-modal-ko" style="display:none;">
	<div class="wtai-header-modal"></div>
	<div class="wtai-product-fields-wrapper wtai-bulk-generate-main-contents">
					<!-- Start: Keyword optimization -->
					<?php
					$bulk_keyword_optimization_class             = ' wtai-bulk-keyword-analysis-tab-content-keyword-optimization-disabled ';
					$bulk_automatic_keyword_optimization_checked = '';
					if ( $bulk_automatic_keyword_optimization ) {
						$bulk_keyword_optimization_class             = '';
						$bulk_automatic_keyword_optimization_checked = ' checked ';
					}
					?>
					
				<div class="wtai-bulk-generate-tab-content wtai-bulk-generate-tab-content-keyword-optimization <?php echo esc_attr( $bulk_keyword_optimization_class ); ?>" >
					<div class="wtai-bulk-keyword-analysis-tab-content-inner" >				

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

							<div class="wtai-keyword-options-wrap wtai-automatic-text-optimization-ko-only-options-wrap <?php echo esc_attr( $trigger_disabled_class ); ?>" >
								<?php
								foreach ( $automatic_text_options as $option_key => $option_text ) {
									?>
									<div class="wtai-keyword-option-item-wrap" >
										<label class="wtai-automatic-text-optimization-option-cb-label wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>-label" for="wtai-automatic-text-optimization-ko-only-option-cb-<?php echo esc_attr( $option_key ); ?>" >
											<input type="radio" id="wtai-automatic-text-optimization-ko-only-option-cb-<?php echo esc_attr( $option_key ); ?>" 
												name="wtai_automatic_text_optimization_bulk_ko_only" 
												class="wtai-product-cb wtai-automatic-text-optimization-option-cb" 
												<?php checked( $option_key, $bulk_automatic_text_optimization_option_value ); ?> 
												<?php echo esc_attr( $trigger_option_disabled_state ); ?> 
												data-value="<?php echo esc_attr( $option_key ); ?>" value="<?php echo esc_attr( $option_key ); ?>" > <span class="wtai-automatic-text-optimization-option-cb-text" ><?php echo wp_kses_post( $option_text ); ?></span>

											<?php
											if ( 'for_transfer' === $option_key ) {
												?>
												<div class="wtai-auto-text-optimization-warning <?php echo esc_attr( $auto_transfer_publish_option_class ); ?>" title="<?php echo esc_attr( '<span class="wtai-auto-text-optimization-warning-tooltip" >' . __( 'Website cron jobs are currently disabled. The auto-transfer option requires a cron job to function properly. You can still view pages with re-generated text and queued for transfer by filtering them in the grid. Please enable cron jobs to ensure proper operation. You may need to contact your hosting provider or developer for assistance.', 'writetext-ai' ) . '</span>' ); ?>" ></div>
												<?php
											}
											?>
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
		
	</div>
	
	<div class="wtai-footer-modal wtai-d-flex" >
		<div class="wtai-bulk-footer-left-wrap" >
			<a href="https://writetext.ai/credits" target="_blank" ><?php echo wp_kses_post( __( 'How is credit cost calculated?', 'writetext-ai' ) ); ?></a>
		</div>

		<div class="wtai-bulk-footer-right-wrap" >
			<a class="button button-primary wtai-generate-bulk-ko-only-btn" id="wtai-generate-bulk-btn" data-rewrite-proceed="0" 
				onClick="wtaiBulkKeywordAnalysis(this, event)" >
				<span class="wtai-generate-bulk-txt-btn" >
					<?php echo wp_kses_post( __( 'Start AI-powered keyword analysis', 'writetext-ai' ) ) . ' '; ?>
				</span>
			</a>

			<input type="hidden" class="wtai-generate-bulk-type-identifier" value="<?php echo esc_attr( $bulk_popup_type ); ?>" />
		</div>
	</div>
</div>