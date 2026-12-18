<?php
/**
 * Premium badge template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$hide_badge = false;
if ( ! wtai_current_user_can( 'writeai_generate_text' ) ) {
	if ( wtai_has_user_role_access_viewer() ) {
		$hide_badge = false;
	} else {
		$hide_badge = true;
	}
}

if ( $hide_badge ) {
	return;
}

if ( ! defined( 'WTAI_CREDIT_ACCOUNT_DETAILS' ) || ! defined( 'WTAI_PREMIUM' ) ) {
	return;
}

$account_details = WTAI_CREDIT_ACCOUNT_DETAILS;
$membership_type = $account_details['membership_type'];

if ( WTAI_PREMIUM ) {
	$custom_class .= ' wtai-hide-premium-feature ';
}

if ( 'FreeTrial' === $membership_type ) {
	$custom_class .= ' wtai-force-hide-premium-feature ';
}
?>

<span class="wtai-premium-wrap <?php echo esc_attr( $custom_class ); ?>" data-type="<?php echo esc_attr( $membership_type ); ?>" >
	<span class="wtai-premium-wrap-ico"></span>
	<span class="wtai-premium-wrap-label">
		<?php echo wp_kses_post( __( 'PRO', 'writetext-ai' ) ); ?>
	</span>
</span>