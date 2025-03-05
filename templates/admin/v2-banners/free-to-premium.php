<?php
/**
 * Free to premium template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<div class="wtai-v2-popup-overlay-wrapper"></div>
<div class="wtai-v2-popup-wrapper wtai-free-to-premium-popup-wrapper" data-banner-type="free-to-premium">
	<div class="wtai-v2-popup-content-wrapper">
		<div class="wtai-v2-popup-content-inner-wrapper">
			<div class="wtai-v2-popup-content-inner-wrapper-left">
				<div class="wtai-v2-popup-image-banner"></div>
			</div>
			<div class="wtai-v2-popup-content-inner-wrapper-right">
				<div class="wtai-v2-popup-content-close-btn">
					<span class="wtai-v2-popup-content-close-btn-icon"></span>
				</div>

				<div class="wtai-v2-popup-content-header-wrapper">
					<?php echo wp_kses_post( __( "You've unlocked premium features!", 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p><?php echo wp_kses_post( __( 'Enjoy enhanced features and more powerful tools. Among others, Premium enables you to do fully automated AI-powered keyword analysis and autonomous text rewriting.', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'The settings for this are currently set to our recommended defaults. To configure your own, go to <strong>WriteText.ai > Settings</strong> or ask an administrator to do so.', 'writetext-ai' ) ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>