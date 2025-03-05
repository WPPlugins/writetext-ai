<?php
/**
 * Delete confirmation popup template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>

<div class="wtai-cbp-delete-confirmation-wrap" >
	<div class="wtai-cbp-delete-confirmation-inner-wrap" >
		<div class="wtai-cbp-delete-confirmation-text-wrap" >
			<?php echo wp_kses_post( __( 'Are you sure you want to delete this pipeline?', 'writetext-ai' ) ); ?>
		</div>

		<div class="wtai-cbp-delete-confirmation-cta-wrap" >
			<input type="button" class="wtai-cbp-delete-confirmation-cancel-btn" value="<?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?>" />
			<input type="button" class="wtai-cbp-delete-confirmation-proceed-btn" value="<?php echo wp_kses_post( __( 'Delete', 'writetext-ai' ) ); ?>" data-cluster="" data-pipeliine-id="" />
		</div>
	</div>
</div>

<div class="wtai-cbp-delete-confirmation-overlay-wrap" ></div>