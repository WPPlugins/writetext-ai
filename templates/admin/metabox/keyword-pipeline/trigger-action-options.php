<?php
/**
 * Trigger action dropdown template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$source = get_option( 'wtai_installation_source', '' );

$cbp_level                             = $cbp_data['level'];
$cbp_level_label                       = $cbp_data['level_label'];
$cluster_no                            = $cbp_data['cluster_no'];
$cbp_trigger_action                    = $cbp_data['trigger_action'];
$trigger_action_label                  = $cbp_data['trigger_action_label'];
$trigger_action_value                  = $cbp_data['trigger_action_value'];
$trigger_action_ranking_position_value = $cbp_data['trigger_action_ranking_position_value'];
$trigger_automatic_text_action         = $cbp_data['trigger_automatic_text_action'];
$trigger_action_days_value             = $cbp_data['trigger_action_days_value'];
$trigger_action_text_types             = $cbp_data['trigger_action_text_types'];
$pipeline_id                           = $cbp_data['pipeline_id'];
$cluster_index_id                      = $cbp_data['cluster_index_id'];

$trigger_action_index = $cbp_level . '-' . $cluster_no;

$trigger_action_level_code = wtai_get_trigger_action_level_code( $cbp_level );

$trigger_action_option_value              = apply_filters( 'wtai_global_settings', 'wtai_trigger_action' );
$automatic_text_optimization_option_value = apply_filters( 'wtai_global_settings', 'wtai_automatic_text_optimization' );

$automatic_text_options = wtai_keyword_automatic_text_options();
$trigger_action_options = wtai_keyword_trigger_actions_options( true, $trigger_action_level_code, $trigger_action_ranking_position_value, $trigger_action_days_value );

if ( 'category' === $record_type ) {
	$rewrite_fields            = wtai_get_category_text_fields();
	$rewrite_text_fields_value = apply_filters( 'wtai_global_settings', 'wtai_ko_category_text_fields' );
} else {
	$rewrite_fields            = wtai_get_product_text_fields( false );
	$rewrite_text_fields_value = apply_filters( 'wtai_global_settings', 'wtai_ko_product_text_fields' );
}

if ( $trigger_action_text_types ) {
	$rewrite_text_fields_value = $trigger_action_text_types;
}

if ( $trigger_automatic_text_action ) {
	$automatic_text_optimization_option_value = $trigger_automatic_text_action;
}

$cron_status                        = wtai_get_wp_cron_status();
$auto_transfer_publish_option_class = '';
if ( ! $cron_status ) {
	$auto_transfer_publish_option_class = 'wtai-show-warning';
}
?>

<div class="wtai-cbp-trigger-action-select-options wtai-cbp-trigger-action-select-options-<?php echo esc_attr( $cbp_level ); ?> wtai-cbp-trigger-action-select-options-<?php echo esc_attr( $keyword_index ); ?>" 
	data-index="<?php echo esc_attr( $keyword_index ); ?>" >

	<div class="wtai-cbp-trigger-action-select-options-inner">
		<div class="wtai-cbp-trigger-action-select-option-item wtai-cbp-trigger-action-select-option-item-trigger-action" >
			<!-- Start: Trigger action -->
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
							<label for="wtai-trigger-action-option-cb-<?php echo esc_attr( $trigger_action_index ); ?>-<?php echo esc_attr( $option_key ); ?>" >
								<input type="radio" id="wtai-trigger-action-option-cb-<?php echo esc_attr( $trigger_action_index ); ?>-<?php echo esc_attr( $option_key ); ?>" 
									name="wtai_trigger_action_<?php echo esc_attr( $trigger_action_index ); ?>" 
									class="wtai-product-cb wtai-trigger-action-option-cb wtai-trigger-action-option-cb-<?php echo esc_attr( $option_key ); ?>" 
									<?php checked( $option_key, $cbp_trigger_action ); ?> 
									value="<?php echo esc_attr( $option_key ); ?>" > <?php echo wp_kses( $option_text, wtai_kses_allowed_html() ); ?>
							</label>
						</div>
						<?php
					}
					?>
				</div>
			</div>
			<!-- End: Trigger action -->
		</div>

		<?php
		// Add disable states when trigger action "none" is selected.
		$trigger_disabled_class        = '';
		$trigger_option_disabled_state = '';

		$trigger_disabled_rewrite_class        = '';
		$trigger_option_disabled_rewrite_state = '';
		if ( 'none' === $cbp_trigger_action ) {
			$trigger_disabled_class        = 'wtai-disabled-trigger-action';
			$trigger_option_disabled_state = ' disabled ';

			$trigger_disabled_rewrite_class        = 'wtai-disabled-trigger-action';
			$trigger_option_disabled_rewrite_state = ' disabled ';
		} elseif ( 'for_checking' === $cbp_trigger_action || 'for_checking' === $automatic_text_optimization_option_value ) {
			$trigger_disabled_rewrite_class        = 'wtai-disabled-trigger-action';
			$trigger_option_disabled_rewrite_state = ' disabled ';
		}
		?>

		<div class="wtai-cbp-trigger-action-select-option-item" >
			<!-- Start: Automatic text optimization -->
			<div class="wtai-keyword-optimization-main-sub-content">
				<div class="wtai-keyword-optimization-label">
					<?php echo wp_kses_post( __( 'Automatic text optimization in the pipeline', 'writetext-ai' ) ); ?>

					<div class="wtai-keyword-optimization-subtext-label" >
						<?php echo wp_kses_post( __( 'When trigger is met in the pipeline...', 'writetext-ai' ) ); ?>
					</div>
				</div>

				<div class="wtai-keyword-options-wrap wtai-automatic-text-optimization-options-wrap <?php echo esc_attr( $trigger_disabled_class ); ?>" 
					title="<?php echo esc_attr( __( 'This section is only enabled if a trigger action is set.', 'writetext-ai' ) ); ?>" >
					<?php
					foreach ( $automatic_text_options as $option_key => $option_text ) {
						?>
						<div class="wtai-keyword-option-item-wrap" >
							<label class="wtai-automatic-text-optimization-option-cb-label wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>-label" for="wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $trigger_action_index ); ?>-<?php echo esc_attr( $option_key ); ?>" >
								<input type="radio" id="wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $trigger_action_index ); ?>-<?php echo esc_attr( $option_key ); ?>" 
									name="wtai_automatic_text_optimization_<?php echo esc_attr( $trigger_action_index ); ?>" 
									class="wtai-product-cb wtai-automatic-text-optimization-option-cb wtai-automatic-text-optimization-option-cb-<?php echo esc_attr( $option_key ); ?>" 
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
		</div>

		<div class="wtai-cbp-trigger-action-select-option-item" >
			<!-- Start: Rewrite Fields -->
			<div class="wtai-keyword-optimization-main-sub-content">
				<div class="wtai-keyword-optimization-label">
					<?php echo wp_kses_post( __( 'Automatically generate with updated keywords', 'writetext-ai' ) ); ?>

					<div class="wtai-keyword-optimization-subtext-label" >
						<?php echo wp_kses_post( __( 'Only text types previously generated in WriteText.ai will be updated; otherwise it will be skipped.', 'writetext-ai' ) ); ?>
					</div>
				</div>

				<?php
				$eligible_rewrite_fields = array_keys( $rewrite_fields );
				if ( 'category' === $record_type ) {
					$eligible_rewrite_fields = wtai_filter_category_text_fields_supported_by_seo_plugin( $eligible_rewrite_fields, $source );
				} else {
					$eligible_rewrite_fields = wtai_filter_text_fields_supported_by_seo_plugin( $eligible_rewrite_fields );
				}

				$check_all_rewrite_fields = ( $rewrite_text_fields_value && count( $eligible_rewrite_fields ) === count( array_intersect( $eligible_rewrite_fields, $rewrite_text_fields_value ) ) ) ? 'checked' : '';
				?>
				<div class="wtai-keyword-options-wrap wtai-rewrite-text-field-options-wrap wtai-flex-column-options <?php echo esc_attr( $trigger_disabled_rewrite_class ); ?>" 
					title="<?php echo esc_attr( __( 'This section is only enabled if any of the auto regenerate options is selected.', 'writetext-ai' ) ); ?>" >
					<div class="wtai-keyword-option-item-wrap wtai-select-all-wrap" >
						<label for="wtai-rewrite-text-field-option-cb-all-<?php echo esc_attr( $trigger_action_index ); ?>" >
							<input type="checkbox" id="wtai-rewrite-text-field-option-cb-all-<?php echo esc_attr( $trigger_action_index ); ?>" 
								class="wtai-rewrite-cb wtai-rewrite-text-field-option-cb-all" 
								<?php echo esc_attr( $check_all_rewrite_fields ); ?> 
								<?php echo esc_attr( $trigger_option_disabled_rewrite_state ); ?> 
								value="all" /> <?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?> 
						</label>
					</div>

					<?php
					foreach ( $rewrite_fields as $option_key => $option_text ) {
						$selected_rewrite_field = ( $rewrite_text_fields_value && in_array( $option_key, $rewrite_text_fields_value, true ) ) ? 'checked' : '';

						$force_disable_class = '';
						$forced_disable_cb   = '';
						$tooltip_text        = '';

						if ( 'category' === $record_type ) {
							$is_supported_by_seo_plugin = wtai_is_category_text_field_supported_by_seo_plugin( $option_key, $source );
						} else {
							$is_supported_by_seo_plugin = wtai_is_text_field_supported_by_seo_plugin( $option_key );
						}

						if ( ! $is_supported_by_seo_plugin ) {
							$force_disable_class    = 'wtai-disabled-seo-field';
							$forced_disable_cb      = 'disabled';
							$selected_rewrite_field = '';
							$tooltip_text           = ( 'category' === $record_type && wtai_seo_plugin_supports_only_category_description( $source ) ) ? __( 'Field not supported by SEO plugin', 'writetext-ai' ) : __( 'No supported SEO plugin found', 'writetext-ai' );
						}
						?>
						<div class="wtai-keyword-option-item-wrap <?php echo esc_attr( $force_disable_class ); ?>" >
							<label for="wtai-rewrite-text-field-option-cb-<?php echo esc_attr( $trigger_action_index ); ?>-<?php echo esc_attr( $option_key ); ?>" title="<?php echo esc_attr( $tooltip_text ); ?>" >
								<input type="checkbox" id="wtai-rewrite-text-field-option-cb-<?php echo esc_attr( $trigger_action_index ); ?>-<?php echo esc_attr( $option_key ); ?>" 
									name="wtai_ko_rewrite_text_fields_<?php echo esc_attr( $trigger_action_index ); ?>[]" 
									<?php echo esc_attr( $selected_rewrite_field ); ?> 
									<?php echo esc_attr( $trigger_option_disabled_rewrite_state ); ?> 
									<?php echo esc_attr( $forced_disable_cb ); ?> 
									class="wtai-product-cb wtai-rewrite-text-field-option-cb" 
									value="<?php echo esc_attr( $option_key ); ?>" > <?php echo wp_kses_post( $option_text ); ?>
							</label>
						</div>
						<?php
					}
					?>
				</div>
			</div>
			<!-- End: Rewrite Fields -->
		</div>
	</div>	

	<div class="wtai-cbp-trigger-action-select-option-item" >
		<div class="wtai-apply-all-trigger-action-wrap" >
			<div class="wtai-apply-all-trigger-action-btn-main-wrap" >
				<div class="wtai-apply-all-trigger-action-btn-wrap" >
					<input type="button" class="button-primary wtai-apply-all-trigger-action-btn" 
						value="<?php echo wp_kses_post( __( 'Apply', 'writetext-ai' ) ); ?>" 
						data-type="keyword" 
						data-level="<?php echo esc_attr( $cbp_level ); ?>" 
						data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
						data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>"
					/>
					<button type="button" class="button-primary wtai-apply-all-trigger-action-option-btn" data-state="hidden" ><span class="wtai-btn-arrow-down-ico" ></span></button>
				</div>

				<div class="wtai-apply-all-trigger-action-btn-options-wrap" >
					<div class="wtai-apply-all-trigger-action-btn-options-item" 
						data-type="all" 
						data-level="<?php echo esc_attr( $cbp_level ); ?>" 
						data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
						data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
						<?php echo wp_kses_post( __( 'Apply to all', 'writetext-ai' ) ); ?>
					</div>

					<div class="wtai-apply-all-trigger-action-btn-options-item" 
						data-type="pipeline" 
						data-level="<?php echo esc_attr( $cbp_level ); ?>" 
						data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
						data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
						<?php echo wp_kses_post( __( 'Apply to pipeline', 'writetext-ai' ) ); ?>
					</div>

					<div class="wtai-apply-all-trigger-action-btn-options-item" 
						data-type="difficulty" 
						data-level="<?php echo esc_attr( $cbp_level ); ?>" 
						data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
						data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
						<?php
						/* translators: %s: difficulty */
						echo wp_kses_post( __( 'Apply to row', 'writetext-ai' ) );
						?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
