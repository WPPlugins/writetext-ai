<?php
/**
 * Keyword pool more data single item template.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$intents = wtai_get_search_intents();

$keyword           = $keyword_data['keyword'];
$level             = $keyword_data['level'];
$level_label       = $keyword_data['level_label'];
$volume            = $keyword_data['volume'];
$intent            = $keyword_data['intent'];
$intent_display    = $keyword_data['intent_display']; // Get from API.
$traffic_potential = $keyword_data['traffic_potential'];
$difficulty        = $keyword_data['difficulty'];
?>
<div class="wtai-keyword-pool-more-data-keyword-text" >
	<?php echo wp_kses_post( esc_html( $keyword ) ); ?>
</div>
<div class="wtai-keyword-pool-more-data-keyword-details-wrap">            
	<div class="wtai-keyword-pool-more-data-keyword-details-row" >
		<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-label" >
			<?php echo wp_kses_post( __( 'Difficulty', 'writetext-ai' ) ); ?>
		</div>
		<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-value wtai-keyword-pool-more-data-difficulty" data-difficulty="<?php echo esc_attr( $difficulty ); ?>" >
			<?php echo wp_kses_post( $level_label ); ?>
		</div>
	</div>
	<div class="wtai-keyword-pool-more-data-keyword-details-row" >
		<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-label" >
			<?php echo wp_kses_post( __( 'Search volume', 'writetext-ai' ) ); ?>
		</div>
		<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-value wtai-keyword-pool-more-data-volume" >
			<?php echo wp_kses_post( $volume ); ?>
		</div>
	</div>
	<div class="wtai-keyword-pool-more-data-keyword-details-row" >
		<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-label" >
			<?php echo wp_kses_post( __( 'Traffic potential', 'writetext-ai' ) ); ?>
		</div>
		<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-value" >
			<?php echo wp_kses_post( $traffic_potential ); ?>
		</div>
	</div>
	<div class="wtai-keyword-pool-more-data-keyword-details-row wtai-keyword-pool-more-data-keyword-details-cell-label" >
		<div class="wtai-keyword-pool-more-data-keyword-details-cell" >
			<?php echo wp_kses_post( __( 'Intent', 'writetext-ai' ) ); ?>
		</div>
		<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-value" >
			<?php echo wp_kses_post( $intent_display ); ?>
		</div>
	</div>
</div>