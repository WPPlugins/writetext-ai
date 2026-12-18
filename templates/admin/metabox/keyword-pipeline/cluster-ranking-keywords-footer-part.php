<?php
/**
 * Keyword pipeline custom cluster header template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$cluster_index_id    = $template_data['cluster_index_id'];
$pipeline_id         = $template_data['pipeline_id'];
$wrapper_class       = $template_data['wrapper_class'];
$top_actions_class   = $template_data['top_actions_class'];
$has_custom_pipeline = $template_data['has_custom_pipeline'];

if ( 'custom_new' === $cluster_index_id ) {
	// Check if class wtai-cbp-empty-data is not present in wrapper class. If not, then add it.
	if ( false === strpos( $wrapper_class, 'wtai-cbp-empty-data' ) ) {
		$wrapper_class .= ' wtai-cbp-empty-data ';
	}
}
?>
<div class="wtai-cbp-flex-cell wtai-cbp-flex-cell-cluster wtai-cbp-has-data wtai-cbp-footer-cell wtai-cbp-flex-cell-cluster-<?php echo esc_attr( $cluster_index_id ); ?> <?php echo esc_attr( $wrapper_class ); ?>" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" >
	<?php
	if ( $has_custom_pipeline ) {
		?>
	<div class="wtai-cbp-bottom-actions-wrap wtai-cbp-cluster-main-actions-wrap <?php echo esc_attr( $top_actions_class ); ?>" >
		<div class="wtai-cbp-action-btn-spacer" >&nbsp;</div>

		<button type="button" class="wtai-cbp-action-btn wtai-cbp-edit-btn wtai-cbp-action-group-1-btn" 
			data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
			data-type="custom" 
			data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-edit-ico" ></span>
		</button>
	</div>

	<div class="wtai-cbp-bottom-edit-actions-wrap wtai-ko-pipeline-edit-actions-wrap" >
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-close-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
			data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-close-ico" ></span>
		</button>
		
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-check-btn wtai-disabled-btn" 
			data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-check-ico" ></span>
		</button>
	</div>
		<?php
	}
	?>
</div>
