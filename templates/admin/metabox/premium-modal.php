<?php
/**
 * Premium modal template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! wtai_current_user_can( 'writeai_generate_text' ) ) {
	return;
}
?>

<div class="wtai-premium-modal-overlay-wrap" ></div>

<div class="wtai-premium-modal-wrap" >
	<div class="wtai-premium-modal-content-wrap" >
		<div class="wtai-premium-modal-header-wrap" >
			<div class="wtai-pm-header" >
				<h2>
					<span class="wtai-premium-wrap-ico"></span>
					<span><?php echo wp_kses_post( __( 'Unlock Pro Features', 'writetext-ai' ) ); ?></span>
				</h2>
				<div class="wtai-pm-description" >
					<?php echo wp_kses_post( __( 'Want to automate your workflow, optimize for search, and save hours on content? Pro gives you access to:', 'writetext-ai' ) ); ?>
				</div>
			</div>
			<span class="wtai-pm-close-ico" ></span>
		</div>

		<div class="wtai-premium-modal-body-wrap" >
			<div class="wtai-pm-features-wrap" >
				<ul>
					<li>
						<span class="wtai-pm-features-check-ico" ></span>
						<span class="wtai-pm-features-label" ><?php echo wp_kses_post( __( '<strong>Full Automation</strong> - generate, analyze, and publish in one go', 'writetext-ai' ) ); ?></span>
					</li>
					<li>
						<span class="wtai-pm-features-check-ico" ></span>
						<span class="wtai-pm-features-label" ><?php echo wp_kses_post( __( '<strong>Keyword Insights</strong> - find what your pages already rank for', 'writetext-ai' ) ); ?></span>
					</li>
					<li>
						<span class="wtai-pm-features-check-ico" ></span>
						<span class="wtai-pm-features-label" ><?php echo wp_kses_post( __( '<strong>Bulk Keyword Analysis</strong> - optimize across your entire catalog', 'writetext-ai' ) ); ?></span>
					</li>
					<li>
						<span class="wtai-pm-features-check-ico" ></span>
						<span class="wtai-pm-features-label" ><?php echo wp_kses_post( __( '<strong>API Access</strong> - for deeper integrations', 'writetext-ai' ) ); ?></span>
					</li>
					<li>
						<span class="wtai-pm-features-check-ico" ></span>
						<span class="wtai-pm-features-label" ><?php echo wp_kses_post( __( 'Discounted credit bundles', 'writetext-ai' ) ); ?></span>
					</li>
					<li>
						<span class="wtai-pm-features-check-ico" ></span>
						<span class="wtai-pm-features-label" ><?php echo wp_kses_post( __( 'Perfect for stores with growing catalogs or teams managing content at scale', 'writetext-ai' ) ); ?></span>
					</li>
					<li>
						<span class="wtai-pm-features-check-ico" ></span>
						<span class="wtai-pm-features-label" ><?php echo wp_kses_post( __( 'Custom prompts and image blocks for Templates', 'writetext-ai' ) ); ?></span>
					</li>
				</ul>
			</div>

			<div class="wtai-pm-cta-wrap" >
				<a class="button button-secondary" href="<?php echo esc_url( 'https://writetext.ai/features' ); ?>" target="_blank" ><?php echo wp_kses_post( __( 'See all Pro features', 'writetext-ai' ) ); ?></a>
				<a class="button button-primary" href="<?php echo esc_url( WTAI_PREMIUM_SUBSCRIPTION_LINK ); ?>" target="_blank" ><?php echo wp_kses_post( __( 'Upgrade now', 'writetext-ai' ) ); ?></a>
			</div>
		</div>
	</div>
</div>