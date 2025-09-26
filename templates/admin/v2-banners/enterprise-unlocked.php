<?php
/**
 * Enterprise unlocked template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?>
<div class="wtai-v2-popup-overlay-wrapper"></div>
<div class="wtai-v2-popup-wrapper wtai-welcome-v2-popup-wrapper wtai-new-tier-banner-wrapper wtai-new-tier-unlocked-banner-wrapper" data-banner-type="<?php echo esc_attr( $banner_type ); ?>">
	<div class="wtai-v2-popup-content-wrapper">
		<div class="wtai-v2-popup-content-inner-wrapper">
			<div class="wtai-v2-popup-content-inner-wrapper-left">
				<div class="wtai-v2-popup-image-banner"></div>
				<div class="wtai-v2-popup-background-image wtai-popper-image-bg"></div>
			</div>
			<div class="wtai-v2-popup-content-inner-wrapper-right">
				<div class="wtai-v2-popup-content-close-btn">
					<span class="wtai-v2-popup-content-close-btn-icon"></span>
				</div>

				<div class="wtai-v2-popup-content-header-wrapper">
					<div class="wtai-v2-popup-content-main-header-text"><?php echo wp_kses_post( __( "You're now on Enterprise!", 'writetext-ai' ) ); ?></div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p><?php echo wp_kses_post( __( 'Unlock the highest level of WriteText.ai with advanced tools and dedicated support to power your content at scale.', 'writetext-ai' ) ); ?></p>
					<p>
						<ul class="wtai-checked-list" >
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( 'Dedicated onboarding and priority support', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( 'Advanced template and workflow customization', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( 'Deploy WriteText.ai to your own private cloud (optional)', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( 'Get a licensed copy of the source code (optional)', 'writetext-ai' ) ); ?></span></li>
						</ul>
					</p>
				</div>
				<div class="wtai-v2-popup-content-button-wrapper">
					<input type="button" class="button button-primary wtai-v2-popup-content-button wtai-v2-popup-content-dismiss-btn" value="<?php echo wp_kses_post( __( 'Got it', 'writetext-ai' ) ); ?>" >
				</div>
			</div>
		</div>
	</div>
</div>