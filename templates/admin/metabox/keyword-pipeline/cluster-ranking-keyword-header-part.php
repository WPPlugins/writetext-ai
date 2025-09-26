<?php
/**
 * Keyword pipeline custom cluster header template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$cluster_index_id                = $template_data['cluster_index_id'];
$wrapper_class                   = $template_data['wrapper_class'];
$top_actions_class               = $template_data['top_actions_class'];
$top_desc_class                  = $template_data['top_desc_class'];
$custom_info_class               = $template_data['custom_info_class'];
$topic_name                      = $template_data['topic_name'];
$has_custom_pipeline             = $template_data['has_custom_pipeline'];
$pipeline_id                     = $template_data['pipeline_id'];
$available_clusters_to_restore   = $template_data['available_clusters_to_restore'];
$record_type                     = $template_data['record_type'];
$has_site_ranking_keywords_found = $template_data['has_site_ranking_keywords_found'];
$custom_cluster_arrangements     = wtai_keyword_custom_cluster_arrangement_options();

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

	<?php
	if ( $has_custom_pipeline ) {
		?>
	<div class="wtai-cbp-top-actions-wrap wtai-cbp-cluster-main-actions-wrap <?php echo esc_attr( $top_actions_class ); ?>" >
		<div class="wtai-cbp-action-btn-spacer" >&nbsp;</div>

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
		
		<button type="button" class="wtai-cbp-action-btn wtai-cbp-check-btn wtai-disabled-btn" data-cluster="<?php echo esc_attr( $cluster_index_id ); ?>" data-type="custom" data-pipeline-id="<?php echo esc_attr( $pipeline_id ); ?>" >
			<span class="wtai-cbp-check-ico" ></span>
		</button>
	</div>
		<?php
	}
	?>

	<span class="wtai-cbp-topic-keyword-text" 
		data-original-text="<?php echo esc_attr( $topic_name ); ?>" ><?php echo wp_kses_post( $topic_name ); ?></span>

	<input type="hidden" class="wtai-cbp-cluster-index-id" value="<?php echo esc_attr( $cluster_index_id ); ?>" >

	<?php
	if ( ! $has_custom_pipeline ) {
		?>
		<div class="wtai-cbp-no-ranking-keyword-text-wrap" >
			<div class="wtai-cbp-no-ranking-keyword-text" >
				<?php
				echo wp_kses_post( __( 'No keywords found. Either this page is not ranking for any keywords yet, or keywords have been removed from this pipeline.', 'writetext-ai' ) );
				?>
			</div>
		</div>
		<?php
	}
	?>
</div>
