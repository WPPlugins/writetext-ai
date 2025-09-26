<?php
/**
 * Bulk trigger actions template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$trigger_action_levels              = wtai_get_trigger_action_levels();
$trigger_action_options_mini_labels = wtai_keyword_trigger_actions_mini_labels();

$name_suffix = '_' . $bulk_popup_type;
$id_suffix   = '-' . $bulk_popup_type;

?>
<!-- Start: Bulk trigger actions -->
<div class="wtai-bulk-trigger-actions-wrapper">
	<div class="wtai-bulk-trigger-actions-content-wrapper">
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
										<label for="wtai-trigger-action-option-cb-<?php echo esc_attr( $ta_level_key ); ?>-<?php echo esc_attr( $option_key ); ?><?php echo esc_attr( $id_suffix ); ?>" >
											<input type="radio" id="wtai-trigger-action-option-cb-<?php echo esc_attr( $ta_level_key ); ?>-<?php echo esc_attr( $option_key ); ?><?php echo esc_attr( $id_suffix ); ?>" 
												name="wtai_trigger_action_<?php echo esc_attr( $ta_level_key ) . esc_attr( $name_suffix ); ?>" 
												class="wtai-product-cb wtai-trigger-action-option-cb wtai-trigger-action-option-cb-<?php echo esc_attr( $ta_level_key ); ?>" 
												data-mini-label="<?php echo esc_attr( $mini_label ); ?>" 
												<?php checked( $option_key, $trigger_action_option_value ); ?> 
												value="<?php echo esc_attr( $option_key ); ?>" > <div class="wtai-trigger-action-option-cb-text" ><?php echo wp_kses( $option_text, wtai_kses_allowed_html() ); ?></div>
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
		</div>
	</div>
</div>
<!-- End: Bulk trigger actions -->