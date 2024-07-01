<?php
/**
 * Selected keywords template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$difficulty_filters = array(
	'LOW'    => __( 'LOW', 'writetext-ai' ),
	'MEDIUM' => __( 'MEDIUM', 'writetext-ai' ),
	'HIGH'   => __( 'HIGH', 'writetext-ai' ),
);
?>
<div class="wtai-keyword-table-parent-wrap" >
	<table class="wtai-keyword-table wtai-keyword-table-selected-keywords has-rank-intent-data">
		<thead>
			<tr class="border-bottom">
				<th class="col-keyword col-sticky-mobile"><?php echo wp_kses_post( __( 'Keywords', 'writetext-ai' ) ); ?></th>
				<th class="col-rank col-normal-mobile"><?php echo wp_kses_post( __( 'Rank', 'writetext-ai' ) ); ?></th>
				<th class="col-intent col-normal-mobile"><?php echo wp_kses_post( __( 'Intent', 'writetext-ai' ) ); ?></th>
				<th class="col-volume col-normal-mobile"><?php echo wp_kses_post( __( 'Search vol.', 'writetext-ai' ) ); ?></th>
				<th class="col-difficulty col-normal-mobile"><?php echo wp_kses_post( __( 'Difficulty', 'writetext-ai' ) ); ?></th>
				<th class="col-action col-normal-mobile">
					&nbsp;
				</th>
			</tr>
		</thead>
		<tbody class="post-data wtai-keyword-tbody" data-postfield="keyword_selected_table" >
			<?php
			foreach ( $keywords as $keyword ) {
				$rank       = '-';
				$intent     = '-';
				$search_vol = '-';
				$difficulty = '-';

				$keyword_data_found = false;
				$serp_type          = '';
				$featured_serp_info = array();
				// Get data from .keywords.
				if ( $keywords_statistics ) {
					foreach ( $keywords_statistics as $stats ) {
						if ( strtolower( $stats['keyword'] ) === strtolower( $keyword ) ) {
							$rank       = $stats['rank_group'];
							$intent     = $stats['intent'];
							$search_vol = $stats['search_volume'];
							$difficulty = $stats['competition'];
							$serp_infos = $stats['serp_infos'];
							$serp_type  = 'ranked';

							$keyword_data_found = true;

							if ( $serp_infos ) {
								$featured_serp_info = wtai_get_serp_featured_snippet( $serp_infos );
							}
							break;
						}
					}
				}

				if ( ! $keyword_data_found ) {
					// Get data from .keywords.
					if ( $ranked_keywords ) {
						foreach ( $ranked_keywords as $stats ) {
							if ( strtolower( $stats['keyword'] ) === strtolower( $keyword ) ) {
								$rank       = $stats['rank_group'];
								$intent     = $stats['intent'];
								$search_vol = $stats['search_volume'];
								$difficulty = $stats['competition'];
								$serp_infos = $stats['serp_infos'];
								$serp_type  = 'ranked';

								$keyword_data_found = true;

								if ( $serp_infos ) {
									$featured_serp_info = wtai_get_serp_featured_snippet( $serp_infos );
								}
								break;
							}
						}
					}
				}

				if ( ! $keyword_data_found ) {
					// Get data from .keywords.
					if ( $competitor_keywords ) {
						foreach ( $competitor_keywords as $stats ) {
							if ( strtolower( $stats['keyword'] ) === strtolower( $keyword ) ) {
								$search_vol = $stats['search_volume'];
								$difficulty = $stats['competition'];
								$serp_infos = array();

								$keyword_data_found = true;
								break;
							}
						}
					}
				}

				if ( '' === trim( $rank ) ) {
					$rank = '-';
				}

				if ( '' === trim( $intent ) ) {
					$intent = '-';
				}

				if ( '' === trim( $search_vol ) ) {
					$search_vol = '-';
				}

				if ( '' === trim( $difficulty ) ) {
					$difficulty = '-';
				}

				$difficulty_text = isset( $difficulty_filters[ $difficulty ] ) ? $difficulty_filters[ $difficulty ] : $difficulty;

				$top_serp_infos = wtai_get_top_serp_data( $serp_infos );

				// Get serp info popup.
				$serp_info_html     = '';
				$serp_tooltip_class = '';
				if ( $top_serp_infos ) {
					$serp_date = $rank_serp_date;
					if ( 'competitor' === $serp_type ) {
						$serp_date = $competitor_serp_date;
					}

					$serp_info_html = wtai_get_keyword_serp_html( $product_id, $keyword, $serp_type, $top_serp_infos, $serp_date, $featured_serp_info );

					if ( $serp_info_html ) {
						$serp_tooltip_class = ' wta-column-keyword-name-tooltip tooltip ';
					}
				}

				?>
				<tr class="wta-has-data wtai-keyword-tr">
					<td class="col-keyword col-sticky-mobile">
						<div class="wta-column-keyword-name <?php echo esc_attr( $serp_tooltip_class ); ?>">
							<span class="wta-column-keyword-name-text" ><?php echo wp_kses_post( $keyword ); ?></span>
							<?php
							if ( $serp_info_html ) {
								echo wp_kses_post( $serp_info_html );
							}
							?>
						</div>
					</td>
					<td class="col-rank col-normal-mobile"><?php echo wp_kses_post( $rank ); ?></td>
					<td class="col-intent col-normal-mobile"><?php echo wp_kses_post( $intent ); ?></td>
					<td class="col-volume col-normal-mobile"><?php echo wp_kses_post( $search_vol ); ?></td>
					<td class="col-difficulty col-normal-mobile"><?php echo wp_kses_post( $difficulty_text ); ?></td>
					<td class="col-action col-normal-mobile">
						<span class="dashicons dashicons-minus keyword-action-button-v2" 
							data-keyword-type="selected" data-type="remove" data-keyword="<?php echo wp_kses_post( $keyword ); ?>"
							data-tooltip="<?php echo wp_kses_post( __( 'Remove as target keyword', 'writetext-ai' ) ); ?>" 
							></span>
					</td>
				</tr>
				<?php
			}
			?>
		</tbody>
	</table>
</div>