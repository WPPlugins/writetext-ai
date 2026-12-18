<?php
/**
 * Keyword pipeline custom cluster content template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$optimization_actions = wtai_get_keyword_optimization_actions();

$level_key              = $template_data['level_key'];
$level_keyword          = $template_data['level_keyword'];
$level_value            = $template_data['level_value'];
$cluster_index_id       = $template_data['cluster_index_id'];
$wrapper_class          = $template_data['wrapper_class'];
$has_custom_pipeline    = $template_data['has_custom_pipeline'];
$cbp_keywords           = $template_data['cbp_keywords'];
$cbp_item_index         = $template_data['cbp_item_index'];
$cbp_keyword_class      = $template_data['cbp_keyword_class'];
$cbp_plus_minus         = $template_data['cbp_plus_minus'];
$record_id              = $template_data['record_id'];
$record_type            = $template_data['record_type'];
$cbp_keyword_volume     = $template_data['cbp_keyword_volume'];
$has_next_level         = $template_data['has_next_level'];
$pipeline_id            = $template_data['pipeline_id'];
$cbp_optimization_state = $template_data['optimization_state'];
$global_rule_fields     = $template_data['global_rule_fields'];
$primary_keyword        = $template_data['primary_keyword'];

$cbp_keyword_data = $cbp_keywords;

$keyword_data       = $cbp_keyword_data['keyword_data'];
$actual_level_label = $keyword_data['level_label'];
$actual_level       = $keyword_data['level'];
$current_level_key  = $actual_level;
$difficulty         = $keyword_data['difficulty'];

$is_active = $keyword_data['is_active'];
$position  = intval( $keyword_data['position'] );

$current_state       = $cbp_keyword_data['current_state'];
$current_state_label = $cbp_keyword_data['current_state_label'];

$max_keyword_character_length = $global_rule_fields['maxKeywordLength'];

if ( ! $has_next_level ) {
	$wrapper_class .= ' wtai-cbp-flex-cell-cluster-no-next-level ';
}

if ( ! $level_keyword ) {
	$cbp_keyword_class .= ' wtai-cbp-keyword-box-empty ';
}

$is_keyword_disabled = wtai_is_keyword_level_optimized( $level_key, $current_level_key );

$keyword_edit_class = '';
if ( $is_keyword_disabled && '' === $level_keyword && 'custom_new' !== $cluster_index_id ) {
	$keyword_edit_class = ' wtai-cbp-keyword-edit-disabled ';
}

if ( 'custom_new' === $cluster_index_id ) {
	// Check if class wtai-cbp-empty-data is not present in wrapper class. If not, then add it.
	if ( false === strpos( $wrapper_class, 'wtai-cbp-empty-data' ) ) {
		$wrapper_class .= ' wtai-cbp-empty-data ';
	}
}

if ( '' === $level_keyword ) {
	$cbp_keyword_volume = '';
	$difficulty         = '';
}
?>
<div class="wtai-cbp-flex-cell wtai-cbp-custom-keyword-cell wtai-cbp-custom-keyword-cell-<?php echo esc_attr( $level_key ); ?> wtai-cbp-flex-cell-cluster wtai-cbp-flex-cell-cluster-<?php echo esc_attr( $cluster_index_id ); ?> <?php echo esc_attr( $wrapper_class ); ?>" 
	data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
	data-state="<?php echo esc_attr( $cbp_optimization_state ); ?>" 
	data-pipeline-id="<?php echo esc_attr( $cbp_pipeline_id ); ?>" 
	data-is-keyword-disabled="<?php echo esc_attr( $is_keyword_disabled ); ?>" 
	>
	<div class="wtai-cbp-keyword-box-wrap <?php echo esc_attr( $cbp_keyword_class ); ?> wtai-cbp-keyword-box-wrap-<?php echo esc_attr( $level_key ); ?>" >
		<?php
		if ( $has_custom_pipeline ) {

			?>
			<div class="wtai-cbp-keyword-info-wrap" data-index="<?php echo esc_attr( $cbp_item_index ); ?>" data-state="hidden" >
				<div class="wtai-cbp-keyword" >
					<?php
					if ( $primary_keyword === $level_keyword ) {
						?>
						<div class="wtai-cbp-keyword-primary-badge" >
							<?php echo wp_kses_post( __( 'PRIMARY', 'writetext-ai' ) ); ?>
						</div>
						<?php
					}

					if ( $position > 0 ) {
						?>
						<div class="wtai-cbp-keyword-star-badge" ></div>
						<?php
					}
					?>
					<div class="wtai-cbp-keyword-text" 
						data-original-text="<?php echo esc_attr( $level_keyword ); ?>"
						data-current-level="<?php echo esc_attr( $level_key ); ?>"
						data-current-active-level="<?php echo esc_attr( $current_level_key ); ?>"
						data-volume="<?php echo esc_attr( $cbp_keyword_volume ); ?>" 
						data-difficulty="<?php echo esc_attr( $difficulty ); ?>" >
						<?php echo wp_kses_post( esc_html( $level_keyword ) ); ?>
					</div>
					<div class="wtai-cbp-keyword-plus-minus" >
						<?php
						if ( $cbp_plus_minus < 0 ) {
							?>
							<span class="wtai-cbp-keyword-minus wtai-cbp-keyword-plus-minus-text" >
								<?php echo wp_kses_post( $cbp_plus_minus ); ?>
							</span>
							<?php
						} elseif ( $cbp_plus_minus > 0 ) {
							?>
							<span class="wtai-cbp-keyword-plus wtai-cbp-keyword-plus-minus-text" >
								<?php echo '+' . wp_kses_post( $cbp_plus_minus ); ?>
							</span>
							<?php
						}
						?>
					</div>
				</div>
				<div class="wtai-cbp-keyword-subtext" >
					<div class="wtai-cbp-keyword-subtext-left" >
						<?php
						$display_difficulty_volume = false;
						if ( 'not_optimized' !== $cbp_optimization_state || ( $is_active && '' !== $current_state_label ) ) {
							$displayed_state_label = '';
							if ( $is_active && '' !== $current_state_label ) {
								$displayed_state_label = $current_state_label;
							} elseif ( 'not_optimized' !== $cbp_optimization_state ) {
								$displayed_state_label = $optimization_actions[ $cbp_optimization_state ];
							}

							if ( '' !== trim( $displayed_state_label ) ) {
								?>
								<div class="wtai-cbp-keyword-subtext-level wtai-cbp-keyword-subtext-level-has-state" data-original-state="<?php echo esc_attr( $displayed_state_label ); ?>" >
									<?php echo wp_kses_post( $displayed_state_label ); ?>
								</div>
								<?php
							} else {
								$display_difficulty_volume = true;
							}
						} else {
							$display_difficulty_volume = true;
						}

						if ( $display_difficulty_volume ) {
							?>
							<div class="wtai-cbp-keyword-subtext-level" >
								<?php echo wp_kses_post( $actual_level_label ); ?>
							</div>
							<div class="wtai-cbp-keyword-subtext-volume" >
								<?php
								/* translators: %s: Volume */
								echo wp_kses_post( sprintf( __( 'Volume %s', 'writetext-ai' ), $cbp_keyword_volume ) );
								?>
							</div>
							<?php
						}
						?>
					</div>
					<div class="wtai-cbp-keyword-subtext-right" >
						<div class="wtai-cbp-keyword-subtext-details-main-wrap" >
							<div class="wtai-cbp-keyword-more-ico" ></div>
						</div>
					</div>
				</div>
			</div>
		<?php } ?>
	</div>

	<?php
	if ( ! $has_custom_pipeline ) {
		$level_keyword = '';
	}

	$edit_header_title = array();
	if ( $primary_keyword === $level_keyword ) {
		$edit_header_title[] = __( 'Primary keyword', 'writetext-ai' );
	}

	if ( $position > 0 ) {
		$edit_header_title[] = __( 'Ranking in the SERP', 'writetext-ai' );
	}

	$edit_tooltip_class = '';
	$edit_tooltip_text  = '';
	if ( $edit_header_title ) {
		$edit_tooltip_class = ' wtai-cbp-keyword-edit-wrap-has-tooltip ';
		$edit_tooltip_text  = implode( '<br>', $edit_header_title );
	}
	?>
	<div class="wtai-cbp-keyword-edit-wrap wtai-cbp-keyword-edit-wrap-<?php echo esc_attr( $level_key ); ?> <?php echo esc_attr( $edit_tooltip_class ); ?>" 
		data-state="initial"
		data-tooltip-text="<?php echo esc_attr( $edit_tooltip_text ); ?>" >		

		<div class="wtai-cbp-keyword-edit-item-wrap wtai-cbp-keyword-edit-item-initial-wrap <?php echo esc_attr( $keyword_edit_class ); ?>" >
			<div class="wtai-cbp-keyword-edit-item-keyword-wrap" >
				<div  class="wtai-cbp-keyword-edit-item-header-wrap" >					
					<div class="wtai-cbp-keyword-edit-text" ><?php echo wp_kses_post( esc_html( $level_keyword ) ); ?></div>
				</div>
				<div class="wtai-cbp-keyword-subtext" >
					<div class="wtai-cbp-keyword-subtext-left" >
						<div class="wtai-cbp-keyword-subtext-level" 
							data-difficulty="<?php echo esc_attr( $difficulty ); ?>"
							data-level="<?php echo esc_attr( $actual_level_label ); ?>" >
							<?php echo wp_kses_post( $actual_level_label ); ?>
						</div>
						<div class="wtai-cbp-keyword-subtext-volume" data-volume="<?php echo esc_attr( $cbp_keyword_volume ); ?>" >
							<?php
							/* translators: %s: Volume */
							echo wp_kses_post( sprintf( __( 'Volume %s', 'writetext-ai' ), $cbp_keyword_volume ) );
							?>
						</div>
					</div>
					<div class="wtai-cbp-keyword-subtext-right" >
					</div>
				</div>
				<div class="wtai-cbp-keyword-delete-cta-wrap" >
					<button type="button" class="wtai-cbp-action-btn wtai-cbp-keyword-delete-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" ><span class="wtai-cbp-close-ico" ></span></button>
				</div>
			</div>			
		</div>      
	</div>
</div>
