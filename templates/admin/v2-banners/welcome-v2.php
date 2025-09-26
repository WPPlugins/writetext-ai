<?php
/**
 * Welcome to v2 template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! wtai_should_welcome_v2_be_displayed() ) {
	return;
}
?>
<div class="wtai-v2-popup-overlay-wrapper"></div>
<div class="wtai-v2-popup-wrapper wtai-welcome-v2-popup-wrapper wtai-main-welcome-v2-popup-wrapper" data-banner-type="welcome-v2">
	<div class="wtai-v2-popup-content-wrapper">
		<div class="wtai-v2-popup-content-inner-wrapper">
			<div class="wtai-v2-popup-content-inner-wrapper-left">
				<div class="wtai-v2-popup-image-banner"></div>
				<div class="wtai-v2-popup-background-image"></div>
			</div>
			<div class="wtai-v2-popup-content-inner-wrapper-right">
				<div class="wtai-v2-popup-content-close-btn">
					<span class="wtai-v2-popup-content-close-btn-icon"></span>
				</div>

				<div class="wtai-v2-popup-content-header-wrapper">
					<div class="wtai-v2-popup-content-main-header-text"><?php echo wp_kses_post( __( 'Welcome to Version 3.5!', 'writetext-ai' ) ); ?></div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p>
						<?php echo wp_kses_post( __( 'WriteText.ai 3.5.8 brings a complete set of tools to help you scale and optimize content like never before. Build structured layouts with <strong>Templates</strong> and <strong>Custom Prompts</strong>, enrich product pages with <strong>Product Research</strong>, and streamline workflows end-to-end with <strong>Full Automation</strong>.', 'writetext-ai' ) ); ?>
					</p>
					<p>
						<?php echo wp_kses_post( __( "You'll also get <strong>advanced keyword analysis with negative keywords</strong> plus <strong>flexible layout and styling options</strong> to adapt content perfectly to your store design. All features work together to deliver richer, search-friendly, and fully customizable ecommerce content.", 'writetext-ai' ) ); ?>
					</p>
				</div>
				<div class="wtai-v2-popup-content-button-wrapper">
					<input type="button" class="button button-primary wtai-v2-popup-content-button wtai-v2-popup-content-dismiss-btn" value="<?php echo wp_kses_post( __( 'Got it', 'writetext-ai' ) ); ?>" >
				</div>
			</div>
		</div>
	</div>
</div>