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

$submit_review_notice_class = 'notice';
if ( isset( $wtai_is_single ) && $wtai_is_single ) {
	$submit_review_notice_class = '';
}

$wtai_nonce = wp_create_nonce( 'wtai-send-review-notice-nonce' );
?>
<div class="wtai-send-review-notice wtai-notice notice-info is-dismissible <?php echo esc_attr( $submit_review_notice_class ); ?>" data-nonce="<?php echo esc_attr( $wtai_nonce ); ?>" >
	<p><?php echo wp_kses( __( 'Your feedback helps us improve. Leave a quick review on <a href="https://wordpress.org/support/plugin/writetext-ai/reviews/#new-post" target="_blank">WordPress.org.</a>', 'writetext-ai' ), 'post' ); ?></p>
	
	<button type="button" class="notice-dismiss">
		<span class="screen-reader-text"><?php echo esc_html__( 'Dismiss this notice.', 'writetext-ai' ); ?></span>
	</button>
</div>