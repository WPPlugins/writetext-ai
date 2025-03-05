<?php
/**
 * Ads metabox template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( WTAI_PREMIUM ) {
	$custom_class .= ' wtai-hide-premium-feature ';
}
?>

<div class="postbox wtai-ads-placeholder-wrap <?php echo esc_attr( $custom_class ); ?>">
	<div class="wtai-ad-banner-wrap" >
		<span class="wtai-ad-cta" ><?php echo wp_kses_post( __( 'Stop seeing ads', 'writetext-ai' ) ); ?></span>
		
		<div class="wtai-ad-banner-wrap-inner"></div>
	</div>
</div>