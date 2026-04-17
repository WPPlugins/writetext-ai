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
					<div class="wtai-v2-popup-content-main-header-text"><?php echo wp_kses_post( __( 'Welcome to WriteText.ai 4.3', 'writetext-ai' ) ); ?></div>
				</div>
				<div class="wtai-v2-popup-content-text-wrapper">
					<p>
						<?php echo wp_kses_post( __( 'Version 4.3 brings full support for different product types, integrated People Also Ask data, and a set of configuration and workflow improvements.', 'writetext-ai' ) ); ?>
					</p>
					<p>
						<ul class="wtai-checked-list wtai-checked-list-top" >
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( '<strong>Get content suited to each product type:</strong> simple, bundled, grouped, variable, virtual, and downloadable.', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( '<strong>Add People Also Ask (PAA) questions</strong> as individual content blocks or FAQ basis, each with a focused answer structured for direct answer formats and AI-generated results for AEO and GEO visibility.', 'writetext-ai' ) ); ?></span></li>
							<li><span class="wtai-checked-list-icon"></span><span class="wtai-checked-list-text"><?php echo wp_kses_post( __( '<strong>And more:</strong> save global settings in one click, edit brand voices and include product tags as a data source.', 'writetext-ai' ) ); ?></span></li>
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