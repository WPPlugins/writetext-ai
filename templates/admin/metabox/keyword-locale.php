<?php
/**
 * Keyword locale info template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?>
<div class="wtai-keyword-optimization-info-wrap" >
	<div class="wtai-keyword-optimization-info-item wtai-keyword-optimization-info-item-language" >
		<span class="wtai-keyword-optimization-info-item-label" >
			<?php echo wp_kses_post( __( 'Language', 'writetext-ai' ) ); ?>
		</span>
		<span class="wtai-keyword-optimization-info-item-value" >-</span>
	</div>
	<div class="wtai-keyword-optimization-info-item wtai-keyword-optimization-info-item-country" >
		<span class="wtai-keyword-optimization-info-item-label" >
			<?php echo wp_kses_post( __( 'Country', 'writetext-ai' ) ); ?>
		</span>
		<span class="wtai-keyword-optimization-info-item-value" >-</span>
	</div>
</div>