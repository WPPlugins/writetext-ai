<?php
/**
 * Keyword pipeline custom cluster header template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$cluster_index_id  = $template_data['cluster_index_id'];
$pipeline_id       = $template_data['pipeline_id'];
$wrapper_class     = $template_data['wrapper_class'];
$top_actions_class = $template_data['top_actions_class'];

if ( 'custom_new' === $cluster_index_id ) {
	// Check if class wtai-cbp-empty-data is not present in wrapper class. If not, then add it.
	if ( false === strpos( $wrapper_class, 'wtai-cbp-empty-data' ) ) {
		$wrapper_class .= ' wtai-cbp-empty-data ';
	}
}

$custom_cluster_arrangements = wtai_keyword_custom_cluster_arrangement_options();

?>
<div class="wtai-cbp-flex-cell wtai-cbp-flex-cell-cluster wtai-cbp-has-data wtai-cbp-footer-cell wtai-cbp-flex-cell-cluster-<?php echo esc_attr( $cluster_index_id ); ?> <?php echo esc_attr( $wrapper_class ); ?>" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" >
	<div class="wtai-cbp-bottom-actions-wrap wtai-cbp-cluster-main-actions-wrap <?php echo esc_attr( $top_actions_class ); ?>" >
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-trash-btn wtai-cbp-action-group-1-btn" 
			data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
			data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" 
			data-state="initial" >
			<span class="wtai-cbp-trash-ico" ></span>
		</button>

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
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-filter-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" 
			data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-filter-ico" ></span>
		</button>
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-check-btn wtai-disabled-btn" 
			data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-check-ico" ></span>
		</button>

		<div class="wtai-cbp-arrangement-dropdown-wrap" >
			<div class="wtai-cbp-arrangement-dropdown-list-wrap" >
				<?php
				foreach ( $custom_cluster_arrangements as $arrangement_key => $arrangement_value ) {
					?>
					<div class="wtai-cbp-arrangement-dropdown-item-wrap" data-id="<?php echo esc_attr( $arrangement_key ); ?>" 
						data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
						<?php echo esc_html( $arrangement_value ); ?>
					</div>
					<?php
				}
				?>
			</div>
		</div>
	</div>
</div>
