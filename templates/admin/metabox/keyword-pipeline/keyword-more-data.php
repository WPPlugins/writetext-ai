<?php
/**
 * Cluster based more data template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$intents = wtai_get_search_intents();

$cbp_level            = $cbp_data['level'];
$cbp_level_label      = $cbp_data['level_label'];
$cluster_no           = $cbp_data['cluster_no'];
$cbp_trigger_action   = $cbp_data['trigger_action'];
$trigger_action_label = $cbp_data['trigger_action_label'];
$keyword_data         = $cbp_data['keyword_data'];
$actual_level_label   = $cbp_data['actual_level_label'];

$trigger_action_index = $cbp_level . '-' . $cluster_no;

$keyword           = $keyword_data['keyword'];
$keyword_status    = $keyword_data['status'];
$position          = $keyword_data['position'];
$position_display  = $keyword_data['position_display'];
$level             = $keyword_data['level'];
$volume            = $keyword_data['volume'];
$traffic_potential = $keyword_data['traffic_potential'];
$intent            = $keyword_data['intent'];
$intent_display    = $keyword_data['intent_display'];
$is_active         = $keyword_data['is_active'];
$cbp_plus_minus    = $keyword_data['plus_minus'];
$cbp_optimized     = $keyword_data['optimized'];
$difficulty        = $keyword_data['difficulty'];

$more_data_class = '';
if ( 1 === intval( $is_active ) ) {
	$more_data_class .= ' wtai-cbp-more-data-active ';
} elseif ( 1 === intval( $cbp_optimized ) ) {
		$more_data_class .= ' wtai-cbp-more-data-optimized ';
}

/* translators: %1$s: Date, %2$s: Time */
$date_string = __( '%1$s at %2$s', 'writetext-ai' );
$date_format = get_option( 'date_format' );
$time_format = get_option( 'time_format' );

$keyword_type = 'ranked';

$serp_data = $keyword_data['serp_items'];

$serp_date = $keyword_data['serp_date'];
?>

<div class="wtai-cbp-more-data-wrap wtai-cbp-more-data-wrap-<?php echo esc_attr( $keyword_index ); ?> <?php echo esc_attr( $more_data_class ); ?>" 
	data-index="<?php echo esc_attr( $keyword_index ); ?>"
	data-difficulty="<?php echo esc_attr( $difficulty ); ?>" >
	<div class="wtai-cbp-more-data-inner-wrap" >
		<div class="wtai-keyword-more-data-keyword-text" >
			<?php echo wp_kses_post( esc_html( $keyword ) ); ?>
		</div>
		<div class="wtai-cbp-more-data-keyword-details-wrap">
			<div class="wtai-cbp-more-data-keyword-details-row" >
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-label" >
					<?php echo wp_kses_post( __( 'Status', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-value wtai-cbp-more-data-keyword-details-cell-value-status" >
					<?php echo wp_kses_post( $keyword_status ); ?>
				</div>
			</div>
			<div class="wtai-cbp-more-data-keyword-details-row" >
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-label" >
					<?php echo wp_kses_post( __( 'Position', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-value" >
					<div class="wtai-cbp-more-data-position-wrap" >
						<span><?php echo wp_kses_post( $position_display ); ?></span>

						<div class="wtai-cbp-keyword-plus-minus" >
							<?php
							if ( $cbp_plus_minus < 0 ) {
								?>
								<span class="wtai-cbp-keyword-minus wtai-cbp-keyword-plus-minus-text" >
									<?php echo wp_kses_post( $cbp_plus_minus ); ?>
								</span>
								<?php
							} elseif ( $cbp_plus_minus > 0 ) {
								?>
								<span class="wtai-cbp-keyword-plus wtai-cbp-keyword-plus-minus-text" >
									<?php echo '+' . wp_kses_post( $cbp_plus_minus ); ?>
								</span>
								<?php
							}
							?>
						</div>
					</div>
				</div>
			</div>
			<div class="wtai-cbp-more-data-keyword-details-row" >
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-label" >
					<?php echo wp_kses_post( __( 'SERP', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-value wtai-serp-container" >
					<?php
					if ( $serp_data ) {
						?>
						<a href="#" class="wtai-cbp-more-data-serp-link" ><?php echo wp_kses_post( __( 'View', 'writetext-ai' ) ); ?></a>
						
						<?php
						echo wp_kses_post(
							wtai_get_keyword_serp_html(
								$record_id,
								$keyword,
								$keyword_type,
								$serp_data,
								$serp_date
							)
						);
					} else {
						echo wp_kses_post( __( 'Not available', 'writetext-ai' ) );
					}
					?>
				</div>
			</div>
			<div class="wtai-cbp-more-data-keyword-details-row" >
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-label" >
					<?php echo wp_kses_post( __( 'Difficulty', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-value wtai-cbp-more-data-keyword-details-cell-value-difficulty" >
					<?php echo wp_kses_post( $actual_level_label ); ?>
				</div>
			</div>
			<div class="wtai-cbp-more-data-keyword-details-row" >
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-label" >
					<?php echo wp_kses_post( __( 'Search volume', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-value wtai-cbp-more-data-keyword-details-cell-value-volume" >
					<?php echo wp_kses_post( $volume ); ?>
				</div>
			</div>
			<div class="wtai-cbp-more-data-keyword-details-row" >
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-label" >
					<?php echo wp_kses_post( __( 'Traffic potential', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-value wtai-cbp-more-data-keyword-details-cell-value-traffic_potential" >
					<?php echo wp_kses_post( $traffic_potential ); ?>
				</div>
			</div>
			<div class="wtai-cbp-more-data-keyword-details-row wtai-cbp-more-data-keyword-details-cell-label" >
				<div class="wtai-cbp-more-data-keyword-details-cell" >
					<?php echo wp_kses_post( __( 'Intent', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-cbp-more-data-keyword-details-cell wtai-cbp-more-data-keyword-details-cell-value wtai-cbp-more-data-keyword-details-cell-value-intent" >
					<?php echo wp_kses_post( $intent_display ); ?>
				</div>
			</div>
		</div>
	</div>
</div>
