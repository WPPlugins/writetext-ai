<?php
/**
 * API outage notice template.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! isset( $wtai_api_outage_notice ) || ! is_array( $wtai_api_outage_notice ) ) {
	$wtai_api_outage_notice = wtai_get_api_outage_notice_data();
}

?>
<div class="wtai-api-outage-notice wtai-api-outage-notice-pending" aria-live="polite" data-active="0">
	<div class="wtai-api-outage-notice-expanded">
		<div class="wtai-api-outage-notice-icon-wrap" aria-hidden="true">
			<span class="wtai-api-outage-notice-icon">!</span>
		</div>
		<div class="wtai-api-outage-notice-content">
			<div class="wtai-api-outage-notice-body"><?php echo wp_kses( $wtai_api_outage_notice['messageHtml'], wtai_get_api_outage_notice_allowed_html() ); ?></div>
			<div class="wtai-api-outage-notice-footer">
				<button type="button" class="wtai-api-outage-notice-hide-btn">
					<?php echo esc_html( $wtai_api_outage_notice['hideLabel'] ); ?>
					<span class="wtai-api-outage-notice-hide-chevron" aria-hidden="true">&rsaquo;</span>
				</button>
			</div>
		</div>
	</div>

	<button type="button" class="wtai-api-outage-notice-collapsed" aria-label="<?php echo esc_attr( $wtai_api_outage_notice['expandLabel'] ); ?>">
		<span class="wtai-api-outage-notice-icon-wrap" aria-hidden="true">
			<span class="wtai-api-outage-notice-icon">!</span>
		</span>
	</button>
</div>
