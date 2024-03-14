<?php
/**
 * Product single keyword ideas template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$product_id = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
$max_keyword_count  = isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD;

$credit_array         = apply_filters( 'wtai_get_credits_count', array() );
$credit_keyword_count = isset( $credit_array['keywordAnalysis'] ) ? intval( $credit_array['keywordAnalysis'] ) : 0;
?>
<div class="wta-keyword single">
	<div class="d-inner-wrapper">	<!-- inner wrapper -->
	<div class="wta-keyword-header">
		<div class="wta-keyword-title"><?php echo wp_kses_post( __( 'Keyword analysis', 'writetextai' ) ); ?></div>
		<div class="wta-keyword-filter-header">
			<div class="language-locale">
				<div class="label"><?php echo wp_kses_post( __( 'Language', 'writetextai' ) ); ?></div>
				<div class="value post-data" data-postfield="locale"></div>
			</div>
		</div>

		<div class="wta-keyword-filter-header">
			<div class="language-locale">
				<div class="label"><?php echo wp_kses_post( __( 'Country', 'writetextai' ) ); ?></div>
				<div class="value"><select class="post-data keyword_location_code" data-postfield="keyword_country"></select></div>
			</div>
		</div>

	</div>
	<div class="wta-keyword-content">
		<div class="wta-keyword-filter-wrapper">
			<div class="wta-keyword-input-filter-wrap wta-char-count-parent-wrap" >
				<input type="hidden" value="<?php echo esc_attr( wp_unslash( $global_rule_fields['maxKeywords'] ) ); ?>" name="max_keywords" id="maxnum_keywords" />
				<input type="type" class="wta-keyword-input keyword_input wta-max-length-field" data-postfield="keyword_input" 
					data-maxtext="<?php echo esc_attr( $global_rule_fields['maxKeywordLength'] ); ?>" 
					maxlength="<?php echo esc_attr( $global_rule_fields['maxKeywordLength'] ); ?>"
					placeholder="<?php echo wp_kses_post( __( 'Add your keyword here', 'writetextai' ) ); ?>..." />
				<div class="wta-char-count-wrap"><span class="char-count">0</span>/<span class="max-count"><?php echo wp_kses_post( $global_rule_fields['maxKeywordLength'] ); ?></span><?php echo wp_kses_post( __( ' Char', 'writetextai' ) ); ?></div>
			</div>
		</div>
		<div class="wta-keyword-selection">
			<div class="target-keywords-list-wrapper post-data" data-postfield="keywords">
			</div>
		</div>
		<div class="wta-keyword-button">
			<a href="#" class="button button-primary wta-keyword-getdata-button disabled" onclick="KeywordIdeas(this, event);">
				<?php
				if ( $credit_keyword_count > 0 ) {
					if ( $credit_keyword_count > 1 ) {
						/* translators: %s: credit keyword count */
						echo wp_kses_post( sprintf( __( 'Get data<span class="wta-credit-cost-wrap" style="display: none;" > (<span class="credvalue">%s</span> credits)</span>', 'writetextai' ), $credit_keyword_count ) );
					} else {
						/* translators: %s: credit keyword count */
						echo wp_kses_post( sprintf( __( 'Get data<span class="wta-credit-cost-wrap" style="display: none;" > (<span class="credvalue">%s</span> credit)</span>', 'writetextai' ), $credit_keyword_count ) );
					}
				} else {
					echo wp_kses_post( __( 'Get data', 'writetextai' ) );
				}
				?>
			</a>
		</div>
		<div class="wta-your-keyword">
			<table class="your-keyword-table" >
				<thead>
					<tr class="border-bottom">
						<th class="col-1"><?php echo wp_kses_post( __( 'Your keywords', 'writetextai' ) ); ?></th>
						<th class="col-2"><?php echo wp_kses_post( __( 'Search volume', 'writetextai' ) ); ?></th>
						<th class="col-3"><?php echo wp_kses_post( __( 'Difficulty', 'writetextai' ) ); ?></th>
						<th class="col-4"><span class="keyword-max-count-wrap keyword-max-count-wrap-popin">(<span class="keyword-count">0</span>/<span class="keyword-max-count"><?php echo wp_kses_post( $max_keyword_count ); ?></span>)</span></th>
					</tr>
				</thead>
				<tbody class="post-data" data-postfield="keyword_input_table">
					<tr class="bg-default">
						<td class="col-1">-</td>
						<td class="col-2">-</td>
						<td class="col-3">-</td>
						<td class="col-4">-</td>
					</tr>
				</tbody>
			</table>
		</div>

		<?php
		$difficulty_filters = array(
			'LOW'    => __( 'LOW', 'writetextai' ),
			'MEDIUM' => __( 'MEDIUM', 'writetextai' ),
			'HIGH'   => __( 'HIGH', 'writetextai' ),
		);
		$difficulty_sorting = array(
			'low'  => 'low', // Internal label not used, no need to translate.
			'high' => 'high', // Internal label not used, no need to translate.
		);

		$volume_filters = array(
			'all'         => __( 'All', 'writetextai' ),
			'50001'       => __( '50,001 and over', 'writetextai' ),
			'10001-50000' => __( '10,001 - 50,000', 'writetextai' ),
			'0-10000'     => __( '0 - 10,000', 'writetextai' ),
		);

		$volume_sorting = array(
			'desc' => 'desc', // Internal label not used, no need to translate.
			'asc'  => 'asc', // Internal label not used, no need to translate.
		);

		$volume_filter_selected      = 'all';
		$volume_sort_selected        = 'desc';
		$difficulty_sort_selected    = 'low';
		$difficulty_filter_selected  = array_keys( $difficulty_filters );
		$keyword_ideas_sort_selected = 'asc';
		$keyword_ideas_sorting       = array();

		$sort_field    = '';
		$sort_asc_desc = '';
		if ( $keyword_ideas_sorting ) {
			$sort_field    = $keyword_ideas_sorting[0];
			$sort_asc_desc = $keyword_ideas_sorting[1];

			if ( 'keyword' === $sort_field ) {
				$keyword_ideas_sort_selected = $sort_asc_desc;
			}
			if ( 'search_volume' === $sort_field ) {
				$volume_sort_selected = $sort_asc_desc;
			}
			if ( 'competition_index' === $sort_field ) {
				if ( 'asc' === $sort_asc_desc ) {
					$difficulty_sort_selected = 'low';
				}
				if ( 'desc' === $sort_asc_desc ) {
					$difficulty_sort_selected = 'high';
				}
			}
		}
		?>
		<div class="wta-your-keyword-ideas" 
			data-default-volume-filter='all'
			data-default-difficulty-filter="<?php echo esc_attr( implode( ',', array_keys( $difficulty_filters ) ) ); ?>" 
			data-default-volume-sort="desc" 
			data-default-difficulty-sort="low" 
		>
			<table class="keyword-ideas-table" >
				<thead>
					<tr class="border-bottom">
						<th class="col-1">
							<div class="sort-ideas-btn" >
								<div class="sort-ideas-select sort-ideas-select-keyword" 
									data-sort="relevance" >
									<span><?php echo wp_kses_post( __( 'Keyword ideas', 'writetextai' ) ); ?></span>
									<span class="wta-keyword-by-relevance-label" style="display: none;" ><?php echo wp_kses_post( __( '(by relevance)', 'writetextai' ) ); ?></span>
								</div>
							</div>
						</th>
						<th class="col-2">
							<div class="sort-ideas-btn sort-style2" >
								<div class="sort-ideas-select sort-ideas-select-volume hover-sorting" data-type="volume" >
									<span class="lbl"><?php echo wp_kses_post( __( 'Search volume', 'writetextai' ) ); ?></span>
						
								</div>
							</div>
						</th>
						<th class="col-3">
							<div class="sort-ideas-btn sort-style2" >
								<div class="sort-ideas-select sort-ideas-select-difficulty hover-sorting" data-type="difficulty" >
									<span class="lbl"><?php echo wp_kses_post( __( 'Difficulty', 'writetextai' ) ); ?></span>
					
								</div>
							</div>
						</th>
						<th class="col-4">
							<div class="sort-volume_difficulty-select sort-ideas-select-volume_difficulty" data-type="volume_difficulty" >
								<span class="volume_difficulty-ico ico-style3" ></span>
								<div class="volume-difficulty_dropdown">
									<div class="sort-idea-filter-wrap sort-idea-filter-difficulty-wrap" data-type="difficulty" >
										<div class="difficulty-filter-wrap" >
											<label class="sort-idea-option-label" ><?php echo wp_kses_post( __( 'Difficulty', 'writetextai' ) ); ?></label>
											<div class="difficulty-filter-options sort-idea-options" >
												
												<?php
												foreach ( $difficulty_filters as $filter_id => $filter_label ) {
													$cb_checked = ( in_array( $filter_id, $difficulty_filter_selected, true ) ) ? 'checked' : '';
													echo '<div>
															<label>
																<input type="checkbox" ' . esc_attr( $cb_checked ) . ' id="difficulty-filter-' . esc_attr( $filter_id ) . '" name="difficulty_filter[]" class="sort-idea-filter-input difficulty-filter difficulty-filter-' . esc_attr( $filter_id ) . '" value="' . esc_attr( wp_unslash( $filter_id ) ) . '" /> ' . wp_kses_post( $filter_label ) . '
															</label>
															</div>';
												}
												?>
											</div>
										</div>
									</div>
									<div class="sort-idea-filter-wrap sort-idea-filter-volume-wrap" data-type="volume" >
										<div class="volume-filter-wrap" >
											<label class="sort-idea-option-label" ><?php echo wp_kses_post( __( 'Search volumne', 'writetextai' ) ); ?></label>
											<div class="volume-filter-options sort-idea-options" >
												<?php
												foreach ( $volume_filters as $filter_id => $filter_label ) {
													$cb_checked = ( $filter_id === $volume_filter_selected ) ? 'checked' : '';
													echo '<div>
																<label>
																	<input type="radio" ' . esc_attr( $cb_checked ) . ' id="volume-filter-' . esc_attr( $filter_id ) . '" name="volume_filter" class="sort-idea-filter-input volume-filter volume-filter-' . esc_attr( $filter_id ) . '" value="' . esc_attr( wp_unslash( $filter_id ) ) . '" /> ' . wp_kses_post( $filter_label ) . '
																</label>
															</div>';
												}
												?>
											</div>
										</div>
									</div>			
									<div style="display:none">
										<?php
										foreach ( $volume_sorting as $sort_id => $sort_label ) {
											$cb_checked = ( $sort_id === $volume_sort_selected ) ? 'checked' : '';
											echo '<input type="radio" ' . esc_attr( $cb_checked ) . ' id="volume-sort-' . esc_attr( $sort_id ) . '" name="volume_sort" class="sort-idea-filter-input volume-sort volume-sort-' . esc_attr( $sort_id ) . '" value="' . esc_attr( wp_unslash( $sort_id ) ) . '" style="display:none;"/>';
										}
										foreach ( $difficulty_sorting as $sort_id => $sort_label ) {
											$cb_checked = ( $sort_id === $difficulty_sort_selected ) ? 'checked' : '';
											echo '<input type="radio" ' . esc_attr( $cb_checked ) . ' id="difficulty-sort-' . esc_attr( $sort_id ) . '" name="difficulty_sort"  class="sort-idea-filter-input difficulty-sort difficulty-sort-' . esc_attr( $sort_id ) . '" value="' . esc_attr( wp_unslash( $sort_id ) ) . '" style="display:none;"/>';
										}
										?>
									</div>
								</div>
							</div>
						</th>
					</tr>
					
				</thead>
				<tbody class="post-data keyword-ideas-tbody-data" data-postfield="keyword_ideas_table">
					<tr class="bg-default">
						<td class="col-1">-</td>
						<td class="col-2">-</td>
						<td class="col-3">-</td>
						<td class="col-4">-</td>
					</tr>
				</tbody>
			</table>

			<div class="keyword-ideas-no-more-data-wrap" >
				<?php echo wp_kses_post( __( 'No more to show.', 'writetextai' ) ); ?>

				<div class="keyword-ideas-no-more-data-custom-filter-wrap" >
					<?php echo wp_kses_post( __( 'You have custom filters set up which might limit the keyword ideas you see in this list.', 'writetextai' ) ); ?>
				</div>
			</div>

			<div class="keyword-ideas-show-more-wrap" >
				<a href="#" class="keyword-ideas-show-more-btn button button-primary" data-page-no="1" ><?php echo wp_kses_post( __( 'Show more', 'writetextai' ) ); ?></a>
			</div>

			<input type="hidden" id="keyword-ideas-filter-sort-triggered" value="0" />
			<input type="hidden" id="keyword-ideas-last-sort-selected" value="<?php echo $keyword_ideas_sorting ? implode( ':', wp_kses_post( $keyword_ideas_sorting ) ) : ''; ?>" />
		</div>
	</div>	
	</div>	<!-- inner wrapper -->
</div>

