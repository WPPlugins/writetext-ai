<?php
/**
 * Keyword pipeline template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wtai_is_keyword_pipeline = true;

?>
<div class="wtai-keyword-pipeline-main-wrap" >
	<div class="wtai-keyword-pipeline-inner-wrap" >
		<div class="wtai-keyword-pipeline-info-header-wrap" >
			<div class="wtai-keyword-pipeline-info-date-cta-wrap" >
				<div class="wtai-keyword-pipeline-info-date-wrap" >
					<?php
					/* translators: %s: Last updated date */
					echo wp_kses( sprintf( __( 'Last updated %s', 'writetext-ai' ), '<span class="wtai-keyword-pipeline-last-updated-date" >-</span>' ), wtai_kses_allowed_html() );
					?>
				</div>
				<div class="wtai-keyword-pipeline-info-refresh-wrap" >
					<a href="#" class="wtai-keyword-pipeline-info-refresh-cta" data-action="refresh" 
						data-label1="<?php echo wp_kses_post( __( 'Refresh now', 'writetext-ai' ) ); ?>"
						data-label2="<?php echo wp_kses_post( __( 'Refreshing data', 'writetext-ai' ) ); ?>" >
						<span class="wtai-refresh-ico"></span>
						<span class="wtai-refresh-text"><?php echo wp_kses_post( __( 'Refresh now', 'writetext-ai' ) ); ?></span>
					</a>
				</div>
			</div>

			<div class="wtai-keyword-pipeline-info-locale-wrap" >
				<?php
				require WTAI_ABSPATH . 'templates/admin/metabox/keyword-locale.php';
				?>
			</div>

			<div class="wtai-keyword-pipeline-info-header-tooltip wtai-tooltip">
				<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
				<div class="wtai-tooltiptext">
					<div class="wtai-tooltip-arrow"></div>
					<p><?php echo wp_kses_post( __( '<a href="https://writetext.ai/guide-keyword-optimization" target="_blank">Read the complete guide here.</a>', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'This pipeline visually maps out the journey of keywords through different stages, helping you track progress and plan your next steps.', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'Stars indicate that your page is currently ranking for a keyword. The "PRIMARY" badge marks the main keyword being targeted and prioritized for optimization.', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'Arrows show the progression path for each keyword. As your page meets the trigger criteria, it automatically moves up to the next keyword. You can set different triggers based on your SEO strategy:', 'writetext-ai' ) ); ?></p>
					<div>
						<ul>
							<li><?php echo wp_kses_post( __( 'When your page is ranking within a specific position range in the SERP (recommended); or', 'writetext-ai' ) ); ?></li>
							<li><?php echo wp_kses_post( __( 'After a certain number of days', 'writetext-ai' ) ); ?></li>
						</ul>
						<br>
					</div>
					<p><?php echo wp_kses_post( __( 'Use the Ranking History section to track progress over time.', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'Select a specific date or refresh the view to get the most up-to-date ranking information.', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'Click on a specific keyword to view status, position in the SERP, overview of the SERP, difficulty, search volume, traffic potential, and intent.', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'Cluster-based pipelines are automatically organized based on the best possible keywords for each difficulty stage according to their search volume. Other keyword ideas that were not selected for the cluster-based pipelines are in the keyword pool below. If you want to use these keywords, you can build a custom pipeline by dragging keywords from the pool into an empty pipeline. You can also manually add target keywords here and WriteText.ai will automatically retrieve search volume and difficulty data if available.', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'Important: SERP data is not automatically retrieved when a keyword is added or changed. Run Refresh Data to get the latest results -- PAA blocks in your template will use this data.', 'writetext-ai' ) ); ?></p>
				</div>
			</div>

			<div class="wtai-keyword-drawer-close-wrap" >
				<a href="#" class="wtai-keyword-drawer-close-cta" >
					<span class="wtai-close-ico dashicons dashicons-no-alt"></span>
				</a>
			</div>
		</div>

		<div class="wtai-keyword-pipeline-content-main-wrap" >		

			<div class="wtai-keyword-pipeline-content-wrap" >
				<!-- Start: Pipeline header -->
				<div class="wtai-keyword-pipeline-content-header-wrap" >
					<div class="wtai-keyword-pipeline-content-header-inner-wrap" >
						<div class="wtai-keyword-pipeline-content-header-left-wrap" >
							<div class="wtai-has-snapshot-header">
									<span class="wtai-snapshot-current-label">
										<?php echo wp_kses_post( __( 'Currently viewing', 'writetext-ai' ) ); ?>
										<span class="wtai-snapshot-current-date"></span>
									</span>
								<a href="#" class="wtai-exit-snapshot" >
									<span><?php echo wp_kses_post( __( 'Exit', 'writetext-ai' ) ); ?></span>
								</a>
							</div>
						</div>
						<div class="wtai-keyword-pipeline-content-header-right-wrap" >
							<div class="wtai-keyword-pipeline-ranking-history-wrap" >
								<label><?php echo wp_kses_post( __( 'Ranking history', 'writetext-ai' ) ); ?></label>
								<div class="wtai-keyword-pipeline-snapshot-datepicker-wrap" >
									<input readonly type="text" class="wtai-keyword-pipeline-snapshot-datepicker" placeholder="<?php echo wp_kses_post( __( 'Select date', 'writetext-ai' ) ); ?>" />
									<span class="wtai-calendar-ico"></span>
								</div>
							</div>
						</div>
					</div>
				</div>
				<!-- End: Pipeline header -->

				<div class="wtai-keyword-pipeline-content-inner-scrolled-wrap" >

					<!-- Start: Cluster based pipeline content -->
					<div class="wtai-keyword-pipeline-cluster-based-pipelines-wrap" >
						
					</div>
					<!-- End: Cluster based pipeline content -->

					<!-- Start: keyword pool content -->
					<div class="wtai-keyword-pipeline-pool-wrap" >
						
					</div>
					<!-- End: keyword pool content -->
				</div>
			</div>
		</div>
	</div>
</div>

<div class="wtai-keyword-pipeline-general-loader-wrap" ></div>

<?php
// Popin history.
require WTAI_ABSPATH . 'templates/admin/metabox/popin-history.php';

// Error message.
require WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/error-message.php';
?>
