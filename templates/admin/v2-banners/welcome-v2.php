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
					<?php echo wp_kses_post( __( 'Welcome to <br>WriteText.ai Version 2.0!', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p><?php echo wp_kses_post( __( 'With version 2.0, you can now automate your SEO on-page optimization — from AI-powered keyword analysis to autonomous text rewriting as your products start to rank.', 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'You are currently using our recommended default settings. To configure your own, go to <strong>WriteText.ai > Settings</strong> or ask an administrator to do so.', 'writetext-ai' ) ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>
