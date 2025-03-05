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
$cbp_lock_btn_class  = $template_data['cbp_lock_btn_class'];
$cbp_lock_icon_class = $template_data['cbp_lock_icon_class'];
$pipeline_id         = $template_data['pipeline_id'];
?>
<div class="wtai-cbp-flex-cell wtai-cbp-flex-cell-cluster wtai-cbp-has-data wtai-cbp-footer-cell wtai-cbp-flex-cell-cluster-<?php echo esc_attr( $cluster_index_id ); ?>" 
	data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" >
	<div class="wtai-cbp-bottom-actions-wrap" >
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-lock-btn <?php echo esc_attr( $cbp_lock_btn_class ); ?>"
		data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="cbp" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" ><span class="wtai-cbp-lock-ico <?php echo esc_attr( $cbp_lock_icon_class ); ?>" ></span></button>
	</div>

	<div class="wtai-cbp-bottom-edit-actions-wrap wtai-ko-pipeline-edit-actions-wrap" >
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-close-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
			data-type="cbp" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-close-ico" ></span>
		</button>
		
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-check-btn wtai-disabled-btn" 
			data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="cbp" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-check-ico" ></span>
		</button>
	</div>
</div>
