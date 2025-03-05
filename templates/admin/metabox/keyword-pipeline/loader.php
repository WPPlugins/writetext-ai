<?php
/**
 * Keyword pipeline loader template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$initial_label       = __( 'Starting keyword AI-powered analysis...', 'writetext-ai' );
$loading_image_label = __( 'Uploading image for keyword analysis...', 'writetext-ai' );
?>

<div class="wtai-keyword-pipeline-content-loader-back-wrap" >
	<div class="wtai-keyword-pipeline-content-loader-back-inner-wrap" >
		<a href="#" class="wtai-keyword-pipeline-back-cta" >
			<span class="wtai-chev-down-ico" ></span>
			<span><?php echo wp_kses_post( __( 'Back', 'writetext-ai' ) ); ?></span>
		</a>
	</div>
</div>

<!-- Start: Loader -->
<div class="wtai-keyword-pipeline-content-loader-wrap" >
	<div class="wtai-keyword-pipeline-content-loader-inner-wrap" >
		<div class="wtai-keyword-pipeline-content-loader-content-wrap" >
			<div class="wtai-keyword-pipeline-content-loader-ico-wrap" >
				<div class="wtai-keyword-pipeline-content-loader-ico" >
				</div>
			</div>
			<div class="wtai-keyword-pipeline-content-loader-text-wrap" >
				<label data-initial-label="<?php echo wp_kses_post( $initial_label ); ?>" data-image-loading-label="<?php echo wp_kses_post( $loading_image_label ); ?>"
					><?php echo wp_kses_post( $initial_label ); ?></label>
				
				<div class="wtai-keyword-pipeline-content-loader-progress-wrap">
					<div class="wtai-keyword-pipeline-content-loader-progress" data-progress="1" data-max-progress="7" ></div>
				</div>
			</div>
		</div>        
	</div>
</div>
<!-- End: Loader -->

<!-- Start: Loader Image Processing Failed Error -->
<div class="wtai-keyword-pipeline-content-loader-failed-wrap wtai-keyword-pipeline-content-loader-image-failed-wrap" >
	<div class="wtai-keyword-pipeline-content-loader-failed-inner-wrap" >
		<div class="wtai-keyword-pipeline-content-loader-failed-message-wrap" >
			<div class="wtai-keyword-pipeline-content-loader-failed-ico-wrap" >
				<span class="wtai-failed-notice-ico" ></span>
			</div>
			<div class="wtai-keyword-pipeline-content-loader-failed-text-wrap" >
				<?php echo wp_kses_post( __( 'Failed uploading image for keyword optimization.', 'writetext-ai' ) ); ?>
			</div>
			<div class="wtai-keyword-pipeline-content-loader-failed-cta-wrap" >
				<input type="button" class="wtai-keyword-back-blue-btn wtai-cancel-keyword-failed-image-cta" value="<?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?>" />
				<input type="button" class="button-primary wtai-proceed-keyword-failed-image-cta" value="<?php echo wp_kses_post( __( 'Proceed', 'writetext-ai' ) ); ?>" />
			</div>
		</div>
	</div>
</div>
<!-- End: Loader Image Processing Failed Error -->

<!-- Start: Loader Keyword Analysis Failed Error -->
<div class="wtai-keyword-pipeline-content-loader-failed-wrap wtai-keyword-pipeline-content-loader-optimization-failed-wrap" >
	<div class="wtai-keyword-pipeline-content-loader-failed-inner-wrap" >
		<div class="wtai-keyword-pipeline-content-loader-failed-message-wrap" >
			<div class="wtai-keyword-pipeline-content-loader-failed-ico-wrap" >
				<span class="wtai-failed-notice-ico" ></span>
			</div>
			<div class="wtai-keyword-pipeline-content-loader-failed-text-wrap" >
				<?php echo wp_kses_post( __( 'Keyword optimization processing failed, you can restart analysis to try again.', 'writetext-ai' ) ); ?>
			</div>
			<div class="wtai-keyword-pipeline-content-loader-failed-cta-wrap" >
				<input type="button" class="wtai-keyword-back-blue-btn wtai-back-keyword-failed-cta" value="<?php echo wp_kses_post( __( 'Back', 'writetext-ai' ) ); ?>" />
				<input type="button" class="button-primary wtai-try-again-keyword-failed-cta" value="<?php echo wp_kses_post( __( 'Try again', 'writetext-ai' ) ); ?>" />
			</div>
		</div>
	</div>
</div>
<!-- End: Loader Image Processing Failed Error -->