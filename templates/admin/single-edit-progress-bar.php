<?php
/**
 * Single edit progress bar template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$current_page_type = wtai_get_current_page_type();
?>
<div class="wtai-single-edit-progress-bar-wrap"  >
	<div class="wtai-single-edit-progress-bar-inner-wrap" >
		<div class="wtai-single-edit-progress-bar-content-wrap" >
			<div class="wtai-single-edit-progress-bar-icon-wrap">
				<span class="wtai-se-progress-icon" ></span>
			</div>
			<div class="wtai-single-edit-progress-bar-text-wrap">
				<div class="wtai-single-edit-progress-bar-text">
					<?php echo wp_kses_post( __( 'Preparing assets for generation.', 'writetext-ai' ) . ' <span class="wtai-preparing-image-warning-text" >' . __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) . '</span>' ); ?>
				</div>

				<div class="wtai-loading-loader-wrapper" data-progress="0" data-max-progress="0" >
					<div class="wtai-main-loading" ></div>
				</div>				
			</div>

			<div class="wtai-single-edit-progress-bar-cta-wrap-wrap">
				<div class="wtai-single-edit-progress-bar-cta-btn-wrap">
					<input type="button" class="button wtai-restart-cancel-keyword-analysis-btn" value="<?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?>" />
					<input type="button" class="button wtai-restart-then-start-keyword-analysis-btn button-primary" value="<?php echo wp_kses_post( __( 'Restart', 'writetext-ai' ) ); ?>" />
				</div>
			</div>
		</div>

		<div class="wtai-progress-ko-sub-text-wrap">
			<div class="wtai-progress-ko-sub-text-inner-wrap">
				<div class="wtai-progress-ko-sub-text-inner-left-wrap">
					<div class="wtai-progress-ko-sub-text-content-wrap">
						<div class="wtai-progress-ko-sub-text">
							<?php echo wp_kses_post( __( 'These processes run in the background. You can safely navigate away from this page (i.e., close the tab and come back later) while these are in progress.', 'writetext-ai' ) ); ?>
						</div>
						<div class="wtai-progress-ko-sub-text">
							<?php
							if ( 'category' === $current_page_type ) {
								echo wp_kses_post( __( 'Keyword analysis can take 3-10 minutes due to the detailed processing required.', 'writetext-ai' ) );
							} else {
								echo wp_kses_post( __( 'Keyword analysis can take 3-10 minutes due to the detailed processing required. <strong>For a more efficient workflow, select multiple products in the grid view and do bulk keyword analysis.</strong> This lets you handle other tasks while the analysis runs in the background. Once complete, you can review and adjust keywords, then generate text. You can also choose full automation so text is generated and optionally transferred right after analysis.', 'writetext-ai' ) );
							}
							?>
						</div>
						<div class="wtai-progress-ko-sub-text">
							<?php echo wp_kses_post( __( 'There is a very logical reason why keyword analysis takes time. <a href="https://writetext.ai/knowledge-base/seo-geo-aeo/why-does-keyword-analysis-take-so-much-time/" target="_blank">Read to learn more.</a>', 'writetext-ai' ) ); ?>
						</div>
					</div>
				</div>
				<div class="wtai-progress-ko-sub-text-inner-right-wrap">
					<a href="#" target="_blank" class="wtai-progress-ko-sub-text-btn wtai-progress-ko-sub-text-btn-hidden" data-hide-text="<?php echo wp_kses_post( __( 'Hide', 'writetext-ai' ) ); ?>" data-show-text="<?php echo wp_kses_post( __( 'Show', 'writetext-ai' ) ); ?>" class="wtai-progress-ko-sub-text-inner-right-wrap-link" ><?php echo wp_kses_post( __( 'Hide', 'writetext-ai' ) ); ?></a>
				</div>
			</div>
		</div>		
	</div>
</div>
