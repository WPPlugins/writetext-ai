<?php
/**
 * No template warning template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>

<div class="wtai-bulk-no-template-warning-wrap <?php echo esc_attr( $custom_class ); ?>" data-proceed="0" >
	<div class="wtai-bulk-no-template-warning-inner-wrap" >
		<div class="wtai-bulk-no-template-warning-text-wrap" >
			<?php echo wp_kses_post( __( 'You have not selected a template, if you continue without selecting a template the output may not be formatted according to your expectations.', 'writetext-ai' ) ); ?>
		</div>
		<div class="wtai-bulk-no-template-warning-cta-wrap" >
			<input type="button" class="wtai-bulk-no-template-warning-cta-back button button-secondary" value="<?php echo wp_kses_post( __( 'Go back', 'writetext-ai' ) ); ?>" />
			<input type="button" class="wtai-bulk-no-template-warning-cta-continue button button-primary" value="<?php echo wp_kses_post( __( 'Continue', 'writetext-ai' ) ); ?>" />
		</div>
	</div>
</div>