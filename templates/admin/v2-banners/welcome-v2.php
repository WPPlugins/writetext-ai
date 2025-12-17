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
					<div class="wtai-v2-popup-content-main-header-text"><?php echo wp_kses_post( __( 'Welcome to version 3.7', 'writetext-ai' ) ); ?></div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p>
						<?php echo wp_kses_post( __( "You'll notice improvements to how bulk workflows and queues behave, along with small but meaningful usability updates such as:", 'writetext-ai' ) ); ?>
					</p>
					<p>
						<ul class="wtai-checked-list" >
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( 'Clearer statuses and progress feedback', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( 'Improved bulk action handling', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( 'Refined help text and general bug fixes', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( 'UI and performance improvements', 'writetext-ai' ) ); ?></span></li>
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