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
<div class="wtai-v2-popup-wrapper wtai-v2-popup-wide-wrapper wtai-welcome-v2-popup-wrapper wtai-main-welcome-v2-popup-wrapper" data-banner-type="welcome-v2">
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
					<div class="wtai-v2-popup-content-main-header-text"><?php echo wp_kses_post( __( 'Welcome to WriteText.ai 4.4', 'writetext-ai' ) ); ?></div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p>
						<?php echo wp_kses_post( __( 'This release brings two major updates:', 'writetext-ai' ) ); ?>
					</p>
					<p>
						<ul class="wtai-checked-list wtai-checked-list-top" >
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( '<strong>Bulk actions for categories</strong> — Run keyword analysis, generate content, and transfer for multiple categories at once, fully automated, using the same workflow available for products.', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( '<strong>Improved keyword analysis</strong> — Enriched product context helps the AI identify what each product actually is, producing more accurate seed keywords and competitor extraction.', 'writetext-ai' ) ); ?></span></li>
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