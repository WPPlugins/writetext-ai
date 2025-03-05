<?php
/**
 * Free to freemium template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<div class="wtai-v2-popup-overlay-wrapper"></div>
<div class="wtai-v2-popup-wrapper wtai-free-to-premium-popup-wrapper" data-banner-type="free-to-freemium">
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
					<?php echo wp_kses_post( __( "You've unlocked premium!", 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p><?php echo wp_kses_post( __( "By generating text within 24 hours of signup, you've earned Premium access* and 110 free credits.", 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'Enjoy advanced features like AI-powered keyword analysis and autonomous text rewriting. Default settings are enabled but can be customized via <strong>WriteText.ai > Settings</strong> or by contacting your administrator.', 'writetext-ai' ) ); ?></p>
					<p style="font-size: 11px;" ><?php echo wp_kses_post( __( '*Premium is valid for one year or until your 110 credits are used, whichever comes first.', 'writetext-ai' ) ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>
