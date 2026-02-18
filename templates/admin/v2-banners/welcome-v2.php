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
					<div class="wtai-v2-popup-content-main-header-text"><?php echo wp_kses_post( __( 'Welcome to WriteText.ai 4.0', 'writetext-ai' ) ); ?></div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p>
						<?php echo wp_kses_post( __( 'Introducing <strong>Brand Voice</strong>, a new way to keep your content consistent with how your brand actually writes. <a href="https://platform.writetext.ai/brand-voices/" target="_blank">Build your own custom brand voice</a> from your existing style guide or product content, and let WriteText.ai follow it when generating text.', 'writetext-ai' ) ); ?>
					</p>
					<p>
						<?php echo wp_kses_post( __( "Brand voice works alongside your templates, giving you more control over tone and style without changing your structure. It's a smarter, more consistent way to scale your content.", 'writetext-ai' ) ); ?>
					</p>
				</div>
				<div class="wtai-v2-popup-content-button-wrapper">
					<input type="button" class="button button-primary wtai-v2-popup-content-button wtai-v2-popup-content-dismiss-btn" value="<?php echo wp_kses_post( __( 'Got it', 'writetext-ai' ) ); ?>" >
				</div>
			</div>
		</div>
	</div>
</div>