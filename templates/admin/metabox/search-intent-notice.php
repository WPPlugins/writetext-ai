<?php
/**
 * Search intent popover warning template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>

<div class="wtai-intent-popover" >
	<div class="wtai-intent-popover-inner" >
	<div class="wtai-intent-popover-message" >
		<?php
		$record_type = wtai_get_current_page_type();

		if ( 'category' === $record_type ) {
			echo '<p>' . wp_kses_post( __( 'Heads up! Category pages are generally best suited for <strong>commercial</strong> search intent—users comparing options and researching before making a purchase. Using other intent types might not align well unless your category content is specifically designed for that purpose. Be sure it supports your broader SEO and user journey strategy.', 'writetext-ai' ) ) . '</p>';
		} else {
			echo '<p>' . wp_kses_post( __( 'Heads up! Product pages are typically intended for <strong>transactional</strong> search intent—users looking to make a purchase or take action. Using other intent types may be less effective unless your content is intentionally designed to inform, guide, or compare. Make sure it fits your overall SEO and content strategy.', 'writetext-ai' ) ) . '</p>';
		}
		?>
	</div>
	<div class="wtai-intent-popover-actions" >
		<button class="wtai-intent-popover-confirm-btn button button-primary" ><?php echo wp_kses_post( __( 'Yes, I understand', 'writetext-ai' ) ); ?></button>
	</div>
	</div>
</div>