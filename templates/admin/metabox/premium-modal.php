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

<div class="wta-premium-modal-overlay-wrap" ></div>

<div class="wta-premium-modal-wrap" >
	<div class="wta-premium-modal-content-wrap" >
		<div class="wta-premium-modal-header-wrap" >
			<div class="wta-pm-header" >
				<h2>
					<span class="wta-premium-wrap-ico"></span>
					<span><?php echo wp_kses_post( __( 'Unlock Premium', 'writetextai' ) ); ?></span>
				</h2>
				<div class="wta-pm-description" >
					<?php echo wp_kses_post( __( 'Unlock Premium features by purchasing credits with our pay-as-you-go solution, or by subscribing to a monthly or annual plan. With Premium, you\'ll be able to:', 'writetextai' ) ); ?>
				</div>
			</div>
			<span class="wta-pm-close-ico" ></span>
		</div>

		<div class="wta-premium-modal-body-wrap" >
			<div class="wta-pm-features-wrap" >
				<ul>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Bulk generate and bulk transfer text', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Generate image alt texts', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( "Analyze your product's featured image to generate more relevant text", 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Add target keywords', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Get keyword search volume and competition data as well as related keyword ideas (Keyword Analysis)', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Get semantic keyword suggestions', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Set a reference product for generating text', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Rewrite existing text', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Write your own custom tone and style', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Get specific target market suggestions', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Write your own target market', 'writetextai' ) ); ?></span>
					</li>
					<li>
						<span class="wta-pm-features-check-ico" ></span>
						<span class="wta-pm-features-label" ><?php echo wp_kses_post( __( 'Add other product details on top of existing product attributes to improve the quality and relevance of the text', 'writetextai' ) ); ?></span>
					</li>
				</ul>
			</div>

			<div class="wta-pm-cta-wrap" >
				<a class="wta-pm-cta-link" href="<?php echo esc_url( WTAI_PREMIUM_SUBSCRIPTION_LINK ); ?>" target="_blank" >
					<span class="wta-pm-cta-label" ><?php echo wp_kses_post( __( 'Unlock Premium', 'writetextai' ) ); ?></span>
					<span class="wta-pm-cta-ico"></span>
				</a>
			</div>
		</div>
	</div>
</div>