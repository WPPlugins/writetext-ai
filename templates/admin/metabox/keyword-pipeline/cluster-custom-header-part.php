<?php
/**
 * Keyword pipeline custom cluster header template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$cluster_index_id              = $template_data['cluster_index_id'];
$wrapper_class                 = $template_data['wrapper_class'];
$top_actions_class             = $template_data['top_actions_class'];
$top_desc_class                = $template_data['top_desc_class'];
$custom_info_class             = $template_data['custom_info_class'];
$topic_name                    = $template_data['topic_name'];
$has_custom_pipeline           = $template_data['has_custom_pipeline'];
$pipeline_id                   = $template_data['pipeline_id'];
$available_clusters_to_restore = $template_data['available_clusters_to_restore'];

$custom_cluster_arrangements = wtai_keyword_custom_cluster_arrangement_options();

if ( ! $has_custom_pipeline ) {
	$wrapper_class .= ' wtai-cbp-flex-cell-cluster-empty-wrap ';
}

if ( 'custom_new' === $cluster_index_id ) {
	// Check if class wtai-cbp-empty-data is not present in wrapper class. If not, then add it.
	if ( false === strpos( $wrapper_class, 'wtai-cbp-empty-data' ) ) {
		$wrapper_class .= ' wtai-cbp-empty-data ';
	}
}
?>
<div class="wtai-cbp-flex-cell wtai-cbp-header-cell wtai-cbp-topic-keyword-cell wtai-cbp-flex-cell-cluster wtai-cbp-flex-cell-cluster-<?php echo esc_attr( $cluster_index_id ); ?> <?php echo esc_attr( $wrapper_class ); ?>" 
	data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" >

	<div class="wtai-cbp-loader" ></div>

	<div class="wtai-cbp-edit-overlay" ></div>

	<div class="wtai-cbp-top-actions-wrap wtai-cbp-cluster-main-actions-wrap <?php echo esc_attr( $top_actions_class ); ?>" >	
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

	<div class="wtai-cbp-top-edit-actions-wrap wtai-ko-pipeline-edit-actions-wrap" >
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-close-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-close-ico" ></span>
		</button>
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-filter-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-filter-ico" ></span>
		</button>
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-check-btn wtai-disabled-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-check-ico" ></span>
		</button>

		<div class="wtai-cbp-arrangement-dropdown-wrap" >
			<div class="wtai-cbp-arrangement-dropdown-list-wrap" >
				<?php
				foreach ( $custom_cluster_arrangements as $arrangement_key => $arrangement_value ) {
					?>
					<div class="wtai-cbp-arrangement-dropdown-item-wrap" data-id="<?php echo esc_attr( $arrangement_key ); ?>" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
						<?php echo esc_html( $arrangement_value ); ?>
					</div>
					<?php
				}
				?>
			</div>
		</div>
	</div>

	<span class="wtai-cbp-topic-keyword-text" 
		data-original-text="<?php echo esc_attr( $topic_name ); ?>" ><?php echo wp_kses_post( $topic_name ); ?></span>

	<div class="wtai-cbp-top-edit-description-wrap <?php echo esc_attr( $top_desc_class ); ?>" >
		<div>
			<?php echo wp_kses_post( __( 'Difficulty levels do not apply to custom keywords', 'writetext-ai' ) ); ?>
		</div>
	</div>

	<div class="wtai-cbp-custom-cluster-info-wrap <?php echo esc_attr( $custom_info_class ); ?>" >
		<div class="wtai-cbp-custom-cluster-item-initial-label" >
			<div class="wtai-create-new-custom-pipeline-cta" >
				<span class="wtai-cbp-keyword-add-new-ico" ></span>
				<?php echo wp_kses_post( __( 'Type or drag from pool', 'writetext-ai' ) ); ?>
			</div>

			<div class="wtai-cbp-custom-cluster-item-initial-label-txt" >
				<?php echo wp_kses_post( __( 'Type your own keyword or drag one from the pool to create your own pipeline.', 'writetext-ai' ) ); ?>
			</div>
		</div>

		<div class="wtai-cbp-custom-cluster-item-restore-label" >
			<div class="wtai-cbp-custom-cluster-item-restore-label-txt" >
				<div class="wtai-create-new-custom-pipeline-cta" >
					<span class="wtai-cbp-keyword-add-new-ico" ></span>
					<?php echo wp_kses_post( __( 'Type or drag from pool', 'writetext-ai' ) ); ?>
				</div>

				<?php echo wp_kses_post( __( 'or', 'writetext-ai' ) ); ?>
			</div>
			<button type="button" class="wtai-cbp-restore-pipeline-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" >
				<?php echo wp_kses_post( __( 'Build cluster-based pipeline', 'writetext-ai' ) ); ?>
			</button>
		</div>
	</div>

	<input type="hidden" class="wtai-cbp-cluster-index-id" value="<?php echo esc_attr( $cluster_index_id ); ?>" >
</div>
