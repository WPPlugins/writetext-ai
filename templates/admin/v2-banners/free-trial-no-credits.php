<?php
/**
 * Free trial no credits template.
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
				<div class="wtai-v2-popup-background-image wtai-box-image-bg"></div>
			</div>
			<div class="wtai-v2-popup-content-inner-wrapper-right">
				<div class="wtai-v2-popup-content-close-btn">
					<span class="wtai-v2-popup-content-close-btn-icon"></span>
				</div>

				<div class="wtai-v2-popup-content-header-wrapper">
					<div class="wtai-v2-popup-content-main-header-text">
					<?php
					/* translators: %s: complimentary credits */
					echo wp_kses_post( sprintf( __( "You've used up your <br>%s complimentary credits.", 'writetext-ai' ), $complimentary_credits ) );
					?>
					</div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p><?php echo wp_kses_post( __( "You can still explore WriteText.ai, but you won't be able to generate text without credits.", 'writetext-ai' ) ); ?></p>
					<p><?php echo wp_kses_post( __( 'To unlock full access and continue generating product content, consider upgrading your plan.', 'writetext-ai' ) ); ?></p>
				</div>
				<div class="wtai-v2-popup-content-button-wrapper">
					<input type="button" class="button wtai-v2-popup-content-button wtai-v2-popup-content-dismiss-btn" value="<?php echo wp_kses_post( __( "I'll do it later", 'writetext-ai' ) ); ?>" >&nbsp;
					<a href="<?php echo esc_url( WTAI_PREMIUM_SUBSCRIPTION_LINK ); ?>" target="_blank" class="button button-primary wtai-v2-popup-content-button"  ><?php echo wp_kses_post( __( 'Check plans', 'writetext-ai' ) ); ?></a>
				</div>
			</div>
		</div>
	</div>
</div>