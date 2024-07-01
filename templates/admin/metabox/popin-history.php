<?php
/**
 * Product single history template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>

<div class="wta-history single">
	<div class="d-inner-wrapper">
		<div class="wta-history-header"><?php echo wp_kses_post( __( 'History log', 'writetext-ai' ) ); ?></div>
		<div class="wta-history-filter">
			<div class="wta-history-filter-form">
			<span class="wta-history-date-from calendarfield"><input type="text" class="history-date history-date-from" data-field="from" placeholder="<?php echo wp_kses_post( __( 'Start date', 'writetext-ai' ) ); ?>" /></span>
			<span class="wta-history-date-to calendarfield"><input type="text" class="history-date history-date-to" data-field="to" placeholder="<?php echo wp_kses_post( __( 'End date', 'writetext-ai' ) ); ?>"  /></span>
			<span class="wta-history-date-author"><select class="history-author" id="history-author"><option value="" class="author-default"><?php echo wp_kses_post( __( 'Filter by user', 'writetext-ai' ) ); ?></option></select></span>
			<span class="wta-history-date-action"><a href="#" class="button history-filter"><?php echo wp_kses_post( __( 'Filter', 'writetext-ai' ) ); ?></a></span>
			</div>
		</div>
		<div class="wta-history-content"></div>
	</div>
</div>