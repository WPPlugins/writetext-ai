<?php
/**
 * Trigger action dropdown template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$trigger_action_option_value              = apply_filters( 'wtai_global_settings', 'wtai_trigger_action' );
$automatic_text_optimization_option_value = apply_filters( 'wtai_global_settings', 'wtai_automatic_text_optimization' );

$automatic_text_options = wtai_keyword_automatic_text_options();
$trigger_action_options = wtai_keyword_trigger_actions_options();

if ( 'category' === $record_type ) {
	$rewrite_fields            = wtai_get_category_text_fields();
	$rewrite_text_fields_value = apply_filters( 'wtai_global_settings', 'wtai_ko_category_text_fields' );
} else {
	$rewrite_fields            = wtai_get_product_text_fields();
	$rewrite_text_fields_value = apply_filters( 'wtai_global_settings', 'wtai_ko_product_text_fields' );
}

$cbp_level            = $cbp_data['level'];
$cbp_level_label      = $cbp_data['level_label'];
$cluster_no           = $cbp_data['cluster_no'];
$cbp_trigger_action   = $cbp_data['trigger_action'];
$trigger_action_label = $cbp_data['trigger_action_label'];

$trigger_action_index = $cbp_level . '-' . $cluster_no;
?>

<div class="wtai-cbp-trigger-action-wrap wtai-cbp-trigger-action-wrap-<?php echo esc_attr( $cbp_level ); ?> wtai-cbp-trigger-action-wrap-<?php echo esc_attr( $keyword_index ); ?>" data-index="<?php echo esc_attr( $keyword_index ); ?>" >
	<div class="wtai-cbp-trigger-action-select" data-value="<?php echo esc_attr( $cbp_trigger_action ); ?>" >
		<div class="wtai-cbp-trigger-action-select-label" data-state='hidden' data-index="<?php echo esc_attr( $keyword_index ); ?>" >
			<?php echo wp_kses_post( $trigger_action_label ); ?>
		</div>
	</div>
</div>