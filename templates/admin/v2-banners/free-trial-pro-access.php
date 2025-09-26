<?php
/**
 * Free trial pro access template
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
					<div class="wtai-v2-popup-content-main-header-text"><?php echo wp_kses_post( __( "You're on a free trial of WriteText.ai!", 'writetext-ai' ) ); ?></div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p>
					<?php
					/* translators: %s: complimentary credits */
					echo wp_kses_post( sprintf( __( 'Enjoy <strong>%s complimentary credits</strong> and <strong>full access to all features</strong>.', 'writetext-ai' ), $complimentary_credits ) );
					?>
					</p>
					<p>
					<?php
					/* translators: %s: free trial days */
					echo wp_kses_post( sprintf( __( "Your free trial lasts for <strong>%s days</strong> and ends automatically—no action needed. We'll send you a reminder via email before it expires.", 'writetext-ai' ), $free_trial_days ) );
					?>
					</p>
				</div>
				<div class="wtai-v2-popup-content-button-wrapper">
					<input type="button" class="button button-primary wtai-v2-popup-content-button wtai-v2-popup-content-dismiss-btn" value="<?php echo wp_kses_post( __( 'Got it', 'writetext-ai' ) ); ?>" >
				</div>
			</div>
		</div>
	</div>
</div>