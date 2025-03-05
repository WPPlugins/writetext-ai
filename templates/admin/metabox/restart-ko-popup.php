<?php
/**
 * Premium badge template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>

<div id="wtai-restart-ko-confirmation-modal" class="wtai-restart-ko-confirmation-modal" >
	<div class="wtai-restart-ko-confirmation-modal-content">
		<div class="wtai-restart-ko-confirmation-modal-text">
			<p><?php echo wp_kses_post( __( 'This will take you back to the screen where you can add seed keywords and will reset your keyword optimization pipeline, including deleting any custom pipelines you may have created. Do you want to continue?', 'writetext-ai' ) ); ?></p>
		</div>
		<div class="wtai-restart-ko-confirmation-modal-actions-wrap wtai-d-flex">
			<button type="button" class="button wtai-restart-ko-cancel-confirmation-btn"><?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?></button>
			<button type="button" class="button wtai-restart-ko-proceed-confirmation-btn button-primary"><?php echo wp_kses_post( __( 'Proceed', 'writetext-ai' ) ); ?></button>
		</div>
	</div>
</div>