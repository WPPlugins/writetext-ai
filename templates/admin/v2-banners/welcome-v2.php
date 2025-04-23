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
<div class="wtai-v2-popup-wrapper wtai-welcome-v2-popup-wrapper" data-banner-type="welcome-v2">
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
					<?php echo wp_kses_post( __( 'Welcome to <br>WriteText.ai Version 2.1!', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p><?php echo wp_kses_post( __( "We're excited to introduce <strong>Keyword Cannibalization Reports</strong>—a powerful new tool to help you identify when multiple pages on your site are competing for the same keywords.", 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'Head over to your <a href="https://platform.writetext.ai/keyword/" target="_blank">platform.writetext.ai</a> account to configure tracking settings, view keyword cannibalization reports, and make the most of your keyword strategy.', 'writetext-ai' ) ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>
