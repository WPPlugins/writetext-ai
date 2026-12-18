<?php
/**
 * Keyword pipeline CBP cluster header template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$custom_cluster_arrangements = wtai_keyword_custom_cluster_arrangement_options();

$cluster_index_id      = $template_data['cluster_index_id'];
$cbp_top_actions_class = $template_data['cbp_top_actions_class'];
$cbp_lock_btn_class    = $template_data['cbp_lock_btn_class'];
$cbp_lock_icon_class   = $template_data['cbp_lock_icon_class'];
$pipeline_id           = $template_data['pipeline_id'];
$topic_name            = $template_data['topic_name'];
?>
<div class="wtai-cbp-flex-cell wtai-cbp-header-cell wtai-cbp-topic-keyword-cell wtai-cbp-has-data wtai-cbp-flex-cell-cluster wtai-cbp-flex-cell-cluster-<?php echo esc_attr( $cluster_index_id ); ?>" 
	data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" >

	<div class="wtai-cbp-loader" ></div>

	<div class="wtai-cbp-edit-overlay" ></div>

	<div class="wtai-cbp-top-actions-wrap wtai-cbp-cluster-main-actions-wrap <?php echo esc_attr( $cbp_top_actions_class ); ?>" >
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-trash-btn wtai-cbp-action-group-1-btn" 
			data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
			data-type="cbp" 
			data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" 
			data-state="initial"  ><span class="wtai-cbp-trash-ico" ></span></button>

		<button type="button" class="wtai-cbp-action-btn wtai-cbp-lock-btn <?php echo esc_attr( $cbp_lock_btn_class ); ?>"
			data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
			data-type="cbp" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-lock-ico <?php echo esc_attr( $cbp_lock_icon_class ); ?>" ></span>
		</button>

		<button type="button" class="wtai-cbp-action-btn wtai-cbp-edit-btn wtai-cbp-edit-btn-tooltip wtai-cbp-action-group-1-btn" 
			data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
			data-type="cbp" 
			data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>"
			title="<?php echo esc_attr( __( 'Any edits you make are automatically saved as a custom pipeline.', 'writetext-ai' ) ); ?>" >
			<span class="wtai-cbp-edit-ico" ></span>
		</button>
	</div>

	<div class="wtai-cbp-top-edit-actions-wrap wtai-ko-pipeline-edit-actions-wrap" >
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-close-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="cbp" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-close-ico" ></span>
		</button>
		
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-check-btn wtai-disabled-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="cbp" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-check-ico" ></span>
		</button>
	</div>

	<span class="wtai-cbp-topic-keyword-text" data-original-text="<?php echo esc_attr( $topic_name ); ?>" ><?php echo wp_kses_post( $topic_name ); ?></span>

	<div class="wtai-cbp-top-edit-description-wrap" >
		<div>
			<?php echo wp_kses_post( __( 'Difficulty levels do not apply to custom keywords', 'writetext-ai' ) ); ?>
		</div>
	</div>

	<input type="hidden" class="wtai-cbp-cluster-index-id" value="<?php echo esc_attr( $cluster_index_id ); ?>" >
</div>
