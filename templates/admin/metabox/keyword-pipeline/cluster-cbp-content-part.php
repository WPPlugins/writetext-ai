<?php
/**
 * Keyword pipeline CBP cluster content template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$optimization_actions = wtai_get_keyword_optimization_actions();

$cbp_level_key                = $template_data['cbp_level_key'];
$cluster_index_id             = $template_data['cluster_index_id'];
$wrapper_cluster_class        = $template_data['wrapper_cluster_class'];
$cbp_optimization_state       = $template_data['cbp_optimization_state'];
$cbp_pipeline_id              = $template_data['cbp_pipeline_id'];
$cbp_keyword_class            = $template_data['cbp_keyword_class'];
$cbp_item_index               = $template_data['cbp_item_index'];
$cbp_level_keyword            = $template_data['cbp_level_keyword'];
$cbp_plus_minus               = $template_data['cbp_plus_minus'];
$cbp_level_value              = $template_data['cbp_level_value'];
$cbp_keyword_volume           = $template_data['cbp_keyword_volume'];
$max_keyword_character_length = $template_data['max_keyword_character_length'];
$cbp_keywords                 = $template_data['cbp_keywords'];
$global_rule_fields           = $template_data['global_rule_fields'];
$primary_keyword              = $template_data['primary_keyword'];

$cbp_keyword_data   = $cbp_keywords[ $cbp_level_key ];
$actual_level_label = $cbp_keyword_data['actual_level_label'];
$actual_level       = $cbp_keyword_data['actual_level'];
$current_level_key  = $cbp_keyword_data['current_level_key'];

$keyword_data = $cbp_keyword_data['keyword_data'];
$difficulty   = $keyword_data['difficulty'];
$is_active    = $keyword_data['is_active'];
$position     = intval( $keyword_data['position'] );

$current_state       = $cbp_keyword_data['current_state'];
$current_state_label = $cbp_keyword_data['current_state_label'];

if ( '' === $cbp_level_keyword ) {
	$cbp_keyword_volume = '';
	$difficulty         = '';
}

$is_keyword_disabled = wtai_is_keyword_level_optimized( $cbp_level_key, $current_level_key );

$keyword_edit_class = '';
if ( $is_keyword_disabled && '' === $cbp_level_keyword && 'custom_new' !== $cluster_index_id ) {
	$keyword_edit_class = ' wtai-cbp-keyword-edit-disabled ';
}

?>
<div class="wtai-cbp-flex-cell wtai-cbp-keyword-cell wtai-cbp-keyword-cell-<?php echo esc_attr( $cbp_level_key ); ?> wtai-cbp-has-data wtai-cbp-flex-cell-cluster wtai-cbp-flex-cell-cluster-<?php echo esc_attr( $cluster_index_id ); ?> <?php echo esc_attr( $wrapper_cluster_class ); ?>" 
	data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
	data-state="<?php echo esc_attr( $cbp_optimization_state ); ?>"
	data-pipeline-id="<?php echo esc_attr( $cbp_pipeline_id ); ?>" >
	<div class="wtai-cbp-keyword-box-wrap <?php echo esc_attr( $cbp_keyword_class ); ?> wtai-cbp-keyword-box-wrap-<?php echo esc_attr( $cbp_level_key ); ?>" >
		<?php
		if ( 'high' !== $cbp_level_key ) {
			do_action( 'wtai_keyword_pipeline_cbp_trigger_action', $record_id, $record_type, $cbp_keywords[ $cbp_level_key ], $cbp_item_index, true );
		}
		?>
		<div class="wtai-cbp-keyword-info-wrap" data-index="<?php echo esc_attr( $cbp_item_index ); ?>" data-state="hidden" >
			<div class="wtai-cbp-keyword" >
				<?php
				if ( $primary_keyword === $cbp_level_keyword ) {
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
					data-original-text="<?php echo esc_attr( $cbp_level_keyword ); ?>" 
					data-current-level="<?php echo esc_attr( $cbp_level_key ); ?>"
					data-current-active-level="<?php echo esc_attr( $current_level_key ); ?>"
					data-volume="<?php echo esc_attr( $cbp_keyword_volume ); ?>" 
					data-difficulty="<?php echo esc_attr( $difficulty ); ?>" >
					<?php echo wp_kses_post( esc_html( $cbp_level_keyword ) ); ?>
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
	</div>

	<?php
	$edit_header_title = array();
	if ( $primary_keyword === $cbp_level_keyword ) {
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
	<div class="wtai-cbp-keyword-edit-wrap wtai-cbp-keyword-edit-wrap-<?php echo esc_attr( $cbp_level_key ); ?> <?php echo esc_attr( $edit_tooltip_class ); ?>" 
		data-state="initial" 
		data-tooltip-text="<?php echo esc_attr( $edit_tooltip_text ); ?>" >
		<div class="wtai-cbp-keyword-edit-item-wrap wtai-cbp-keyword-edit-item-initial-wrap <?php echo esc_attr( $keyword_edit_class ); ?>" >
			<div class="wtai-cbp-keyword-edit-item-keyword-wrap" >
				<div  class="wtai-cbp-keyword-edit-item-header-wrap" >
					<div class="wtai-cbp-keyword-edit-item-cta-wrap" >
						<button type="button" class="wtai-cbp-action-btn wtai-cbp-keyword-edit-btn" ><span class="wtai-cbp-edit-ico wtai-cbp-edit-ico-dark" ></span></button>
					</div>
					<div class="wtai-cbp-keyword-edit-text" ><?php echo wp_kses_post( esc_html( $cbp_level_keyword ) ); ?></div>
				</div>
				<div class="wtai-cbp-keyword-subtext" >
					<div class="wtai-cbp-keyword-subtext-left" >
						<div class="wtai-cbp-keyword-subtext-level" 
							data-difficulty="<?php echo esc_attr( $difficulty ); ?>" 
							data-level="<?php echo esc_attr( $actual_level_label ); ?>"  >
							<?php echo wp_kses_post( $actual_level_label ); ?>
						</div>
						<div class="wtai-cbp-keyword-subtext-volume" 
							data-volume="<?php echo esc_attr( $cbp_keyword_volume ); ?>" >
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

			<div class="wtai-cbp-keyword-edit-input-wrap wtai-ko-input-form-field-wrap" >
				<input type="text" class="wtai-cbp-keyword-edit-input-txt" data-original-text="<?php echo esc_attr( $cbp_level_keyword ); ?>" value="" placeholder="<?php echo esc_attr( __( 'Write your own keyword...', 'writetext-ai' ) ); ?>" maxlength="<?php echo esc_attr( $max_keyword_character_length ); ?>" />
				<span class="wtai-cbp-keyword-edit-input-close" ></span>

				<div class="wtai-error-input-notice-msg" ></div>

				<div class="wtai-ko-drawer-char-count-wrap" >
					<div class="wtai-char-count-wrap wtai-ko-char-count-wrap">
						<span class="wtai-char-count">0</span>/<span class="wtai-max-count"><?php echo wp_kses_post( $global_rule_fields['maxKeywordLength'] ); ?></span><?php echo wp_kses_post( __( ' Char', 'writetext-ai' ) ); ?>
					</div>
				</div>
			</div>

			<div class="wtai-cbp-keyword-pool-drag-area-wrap" >
				<div class="wtai-cbp-keyword-pool-drag-area-content" >
					<button type="button" class="wtai-cbp-keyword-add-new-btn" ><span class="wtai-cbp-keyword-add-new-ico" ></span></button>

					<?php echo wp_kses_post( __( 'Type or drag from pool', 'writetext-ai' ) ); ?>
				</div>
			</div>
		</div>
	</div>
</div>
