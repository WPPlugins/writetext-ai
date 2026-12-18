<?php
/**
 * Submit review metabox template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$user_id                        = get_current_user_id();
$submit_review_notice_dismissed = wtai_get_user_meta( $user_id, 'wtai_submit_review_notice_dismissed' );

if ( 1 === intval( $submit_review_notice_dismissed ) ) {
	return;
}

$submit_review_notice_class = 'wtai-custom-notice';
if ( isset( $wtai_is_single ) && $wtai_is_single ) {
	$submit_review_notice_class = '';
}

$is_free_trial = wtai_is_free_trial();

if ( $is_free_trial ) {
	$submit_review_notice_class .= ' wtai-send-review-free-trial-notice ';
} else {
	$submit_review_notice_class .= ' is-dismissible ';
}

$wtai_nonce = wp_create_nonce( 'wtai-send-review-notice-nonce' );
?>
<div class="wtai-send-review-notice wtai-notice notice-info <?php echo esc_attr( $submit_review_notice_class ); ?>" data-nonce="<?php echo esc_attr( $wtai_nonce ); ?>" >
	<?php
	if ( $is_free_trial ) {
		?>
		<p>
			<strong><?php echo wp_kses( __( 'Want to continue testing beyond the free trial?', 'writetext-ai' ), 'post' ); ?></strong><br>
			<?php echo wp_kses( __( '<a href="https://writetext.ai/discovery-call" target="_blank">Book a short call</a> with our team so we can understand your setup and help you test WriteText.ai in a way that fits your real use case. Depending on the setup, we may enable additional testing credits to support more thorough testing.', 'writetext-ai' ), 'post' ); ?>
		</p>
		<p><?php echo wp_kses( __( "If you've already had a chance to use WriteText.ai, we'd appreciate a quick review on <a href=\"https://wordpress.org/support/plugin/writetext-ai/reviews/#new-post\" target=\"_blank\">WordPress.org.</a>", 'writetext-ai' ), 'post' ); ?></p>
		<?php
	} else {
		?>
		<p><?php echo wp_kses( __( 'Your feedback helps us improve. Leave a quick review on <a href="https://wordpress.org/support/plugin/writetext-ai/reviews/#new-post" target="_blank">WordPress.org.</a>', 'writetext-ai' ), 'post' ); ?></p>

		<button type="button" class="notice-dismiss">
		<span class="screen-reader-text"><?php echo esc_html__( 'Dismiss this notice.', 'writetext-ai' ); ?></span>
		</button>
		<?php
	}
	?>
	</div>