<?php
/**
 * Free trial ended template.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?>
<div class="wtai-v2-popup-overlay-wrapper"></div>
<div class="wtai-v2-popup-wrapper wtai-welcome-v2-popup-wrapper wtai-new-tier-banner-wrapper" data-banner-type="<?php echo esc_attr( $banner_type ); ?>">
	<div class="wtai-v2-popup-content-wrapper">
		<div class="wtai-v2-popup-content-inner-wrapper">
			<div class="wtai-v2-popup-content-inner-wrapper-left">
				<div class="wtai-v2-popup-image-banner"></div>
				<div class="wtai-v2-popup-background-image wtai-feature-lock-image-bg"></div>
			</div>
			<div class="wtai-v2-popup-content-inner-wrapper-right">
				<div class="wtai-v2-popup-content-header-wrapper">
					<div class="wtai-v2-popup-content-main-header-text"><?php echo wp_kses_post( __( 'Your free trial has ended.', 'writetext-ai' ) ); ?></div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p>
					<?php
					/* translators: %s: free_trial_days */
					echo wp_kses_post( sprintf( __( 'Your %1$s-day free trial has ended.', 'writetext-ai' ), $free_trial_days ) );
					?>
					</p>
					<p><?php echo wp_kses_post( __( 'To continue using WriteText.ai features, please subscribe to Pro or purchase prepaid credits to get on Starter.', 'writetext-ai' ) ); ?></p>
				</div>
				<div class="wtai-v2-popup-content-button-wrapper">
					<a href="<?php echo esc_url( WTAI_PREMIUM_SUBSCRIPTION_LINK ); ?>" target="_blank" class="button button-primary wtai-v2-popup-content-button"  ><?php echo wp_kses_post( __( 'Check plans', 'writetext-ai' ) ); ?></a>
				</div>
			</div>
		</div>
	</div>
</div>