<?php
/**
 * Bulk modal guide template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! isset( $type ) ) {
	return;
}

if ( 'transfer' === $type ) {
	?>
	<p><?php echo wp_kses_post( __( 'Select the text types you want to transfer to WooCommerce.', 'writetext-ai' ) ); ?></p>
	<p><?php echo wp_kses_post( __( 'Transferring your text to WooCommerce will either save it as a draft or publish it on the website, depending on the current status of your product.', 'writetext-ai' ) ); ?></p>
	<p><?php echo wp_kses_post( __( '<strong>Important:</strong> Once you click Transfer, the process cannot be canceled or undone.', 'writetext-ai' ) ); ?></p>
	<p><?php echo wp_kses_post( __( "Please make sure you've reviewed all generated texts before proceeding. Any changes will overwrite existing content in WooCommerce.", 'writetext-ai' ) ); ?></p>
	<?php
}

?>