<?php
/**
 * Keyword pipeline pool template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
$max_cluster_count  = isset( $global_rule_fields['maxKeywords'] ) ? intval( $global_rule_fields['maxKeywords'] ) : WTAI_MAX_CBP_OVERALL_COUNT;


$cbp_levels         = wtai_get_cluster_based_pipeline_levels();
$difficulty_filters = array_reverse( $cbp_levels, true );

$volume_filters = wtai_keyword_volume_options();

$manual_keywords_array       = $ko_details['manual_keywords'];
$keyword_pool_array          = $ko_details['keyword_pool'];
$all_pipeline_keywords_array = $ko_details['all_pipeline_keywords'];
?>
<div class="wtai-keyword-pipeline-pool-container-wrap" >
	<div class="wtai-keyword-pipeline-cbp-pool-inner-wrap" >
		<div class="wtai-keyword-pipeline-cbp-pool-header-wrap" >
			<div class="wtai-keyword-pipeline-cbp-pool-header-left-wrap" >
				<div class="wtai-keyword-pipeline-cbp-pool-headline" >
					<?php echo wp_kses_post( __( 'Keyword Pool', 'writetext-ai' ) ); ?>
				</div>
				<div class="wtai-keyword-pipeline-cbp-pool-subheadline" >
					<?php echo wp_kses_post( __( 'Drag and drop keywords in your desired pipeline. Keywords are sorted by search volume, with seed keywords listed first.', 'writetext-ai' ) ); ?>
				</div>
			</div>
			<div class="wtai-keyword-pipeline-cbp-pool-header-right-wrap" >
				<div class="wtai-keyword-pipeline-cbp-pool-filter-wrap" >
					<div class="wtai-keyword-pipeline-cbp-pool-filter-label" >
						<?php echo wp_kses_post( __( 'Show', 'writetext-ai' ) ); ?>
					</div>

					<div class="wtai-keyword-pipeline-cbp-pool-filter-select-wrap wtai-keyword-pipeline-cbp-pool-filter-difficulty" >
						<div class="wtai-keyword-pipeline-cbp-pool-filter-difficulty-select wtai-keyword-pipeline-cbp-pool-select" >
							<div class="wtai-keyword-pool-selected-filter" 
								data-original-text="<?php echo esc_attr( __( 'All difficulty', 'writetext-ai' ) ); ?>" 
								data-selected-text="<?php /* translators: %s: selected item count */ echo esc_attr( __( '%s selected', 'writetext-ai' ) ); ?>" 
							>
								<?php echo wp_kses_post( __( 'All difficulty', 'writetext-ai' ) ); ?>
							</div>
							<div class="wtai-keyword-pool-filter-options-wrap" >
								<div class="wtai-keyword-pool-filter-options-list" >
									
									<?php
									foreach ( $difficulty_filters as $filter_level_key => $filter_level_value ) {
										?>
										<div class="wtai-keyword-pool-filter-options-item" >
											<label for="wtai-keyword-pool-filter-difficulty-cb-<?php echo esc_attr( $filter_level_key ); ?>" >
												<input type="checkbox" checked id="wtai-keyword-pool-filter-difficulty-cb-<?php echo esc_attr( $filter_level_key ); ?>" class="wtai-keyword-pool-filter-difficulty-cb" value="<?php echo esc_attr( $filter_level_key ); ?>" /> <?php echo esc_attr( $filter_level_value ); ?>
											</label>
										</div>
										<?php
									}
									?>
								</div>
							</div>
						</div>
					</div>

					<div class="wtai-keyword-pipeline-cbp-pool-filter-select-wrap wtai-keyword-pipeline-cbp-pool-filter-volume" >
						<div class="wtai-keyword-pipeline-cbp-pool-filter-volume-select wtai-keyword-pipeline-cbp-pool-select" >
							<div class="wtai-keyword-pool-selected-filter" 
								data-original-text="<?php echo esc_attr( __( 'All search volume', 'writetext-ai' ) ); ?>" 
								data-selected-text="<?php /* translators: %s: selected item count */ echo esc_attr( __( '%s selected', 'writetext-ai' ) ); ?>" >
								<?php echo wp_kses_post( __( 'All search volume', 'writetext-ai' ) ); ?>
							</div>
							<div class="wtai-keyword-pool-filter-options-wrap" >
								<div class="wtai-keyword-pool-filter-options-list" >
									<?php
									foreach ( $volume_filters as $volume_key => $volume_label ) {
										$checked = ( 'all' === $volume_key ) ? 'checked' : '';
										?>
										<div class="wtai-keyword-pool-filter-options-item" >
											<label for="wtai-keyword-pool-filter-volume-rd-<?php echo esc_attr( $volume_key ); ?>" >
												<input type="radio" <?php echo esc_attr( $checked ); ?> name="wtai_keyword_pool_filter_volume_rd" id="wtai-keyword-pool-filter-volume-rd-<?php echo esc_attr( $volume_key ); ?>" class="wtai-keyword-pool-filter-volume-rd" value="<?php echo esc_attr( $volume_key ); ?>" /> <?php echo esc_attr( $volume_label ); ?>
											</label>
										</div>
										<?php
									}
									?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="wtai-keyword-pipeline-cbp-pool-list-placeholder-wrap" >
			<div class="wtai-keyword-pool-full-tooltip-wrap" >
				<?php
				/* translators: %s: maximum number of pipelines */
				echo wp_kses_post( sprintf( __( 'You have reached the maximum limit of %s pipelines. To drag a keyword from the pool, set an existing pipeline to edit mode.', 'writetext-ai' ), $max_cluster_count ) );
				?>
			</div>

			<div class="wtai-keyword-pipeline-cbp-pool-list-main-wrap" >
				<div class="wtai-keyword-pipeline-cbp-pool-list-wrap" >
					<?php
					$has_keyword_pool      = false;
					$kp_index_ctr          = 0;
					$kp_ctr                = 0;
					$hover_pool_html_array = array();
					if ( $manual_keywords_array ) {
						$has_keyword_pool = true;

						foreach ( $manual_keywords_array as $keyword ) {
							// Remove the keyword already used in the pipelines.
							if ( $all_pipeline_keywords_array && in_array( $keyword, $all_pipeline_keywords_array, true ) ) {
								continue;
							}

							if ( '' === trim( $keyword ) ) {
								continue;
							}

							$keyword_index = wtai_sanitize_title( $keyword );

							// Check in pool if manual keyword has data.
							$keyword_data = array();
							foreach ( $keyword_pool_array as $keyword_data_array ) {
								if ( $keyword_data_array['keyword'] === $keyword ) {
									$keyword_data = $keyword_data_array['keyword_data'];

									$keyword_data['is_manual'] = true;

									break;
								}
							}

							$pool_difficulty     = '';
							$pool_difficulty_int = 0;
							$pool_position       = 0;
							$pool_volume         = '';
							$addtl_class         = ' wtai-kp-no-data ';
							if ( $keyword_data ) {
								$hover_pool_html_array[ $kp_index_ctr ] = array(
									'record_id'    => $record_id,
									'record_type'  => $record_type,
									'keyword_data' => $keyword_data,
									'kp_index_ctr' => $keyword_index,
								);

								$pool_difficulty     = $keyword_data['level'];
								$pool_difficulty_int = $keyword_data['difficulty'];
								$pool_volume         = $keyword_data['volume'];
								$pool_position       = $keyword_data['position'];

								$addtl_class = ' wtai-kp-has-data ';
							}

							$pool_item_text_class = '';
							if ( $pool_position > 0 ) {
								$pool_item_text_class = ' wtai-cbp-keyword-has-star-badge ';
							}

							?>
							<div class="wtai-keyword-pipeline-cbp-pool-list-item wtai-keyword-pipeline-cbp-pool-list-manual-item wtai-keyword-pipeline-cbp-pool-list-item-<?php echo esc_attr( $keyword_index ); ?> <?php echo esc_attr( $addtl_class ); ?>"
								data-index="<?php echo esc_attr( $keyword_index ); ?>"
								data-volume="<?php echo esc_attr( $pool_volume ); ?>" 
								data-difficulty="<?php echo esc_attr( $pool_difficulty ); ?>"
								data-difficulty-int="<?php echo esc_attr( $pool_difficulty_int ); ?>" >
								<div class="wtai-keyword-pipeline-cbp-pool-list-item-text <?php echo esc_attr( $pool_item_text_class ); ?>" >
									<?php
									echo wp_kses_post( esc_html( $keyword ) );
									?>
								</div>
							</div>
							<?php
							++$kp_index_ctr;
							++$kp_ctr;
						}
					}

					if ( $keyword_pool_array ) {
						$has_keyword_pool = true;
						foreach ( $keyword_pool_array as $keyword_data_array ) {
							$keyword      = $keyword_data_array['keyword'];
							$keyword_data = $keyword_data_array['keyword_data'];

							if ( $manual_keywords_array && in_array( $keyword, $manual_keywords_array, true ) ) {
								continue;
							}

							$keyword_index = wtai_sanitize_title( $keyword );

							$keyword_data['is_manual'] = false;

							$hover_pool_html_array[ $kp_index_ctr ] = array(
								'record_id'    => $record_id,
								'record_type'  => $record_type,
								'keyword_data' => $keyword_data,
								'kp_index_ctr' => $keyword_index,
							);

							$pool_difficulty     = $keyword_data['level'];
							$pool_difficulty_int = $keyword_data['difficulty'];
							$pool_volume         = $keyword_data['volume'];
							$pool_position       = $keyword_data['position'];

							$pool_item_class = ( $kp_ctr >= WTAI_KEYWORD_POOL_PER_PAGE ) ? 'wtai-keyword-pipeline-cbp-pool-list-item-hidden' : '';

							$pool_item_text_class = '';
							if ( $pool_position > 0 ) {
								$pool_item_text_class = ' wtai-cbp-keyword-has-star-badge ';
							}
							?>
							<div class="wtai-keyword-pipeline-cbp-pool-list-item wtai-kp-has-data <?php echo esc_attr( $pool_item_class ); ?> wtai-keyword-pipeline-cbp-pool-list-item-<?php echo esc_attr( $keyword_index ); ?>"
								data-index="<?php echo esc_attr( $keyword_index ); ?>" 
								data-volume="<?php echo esc_attr( $pool_volume ); ?>" 
								data-difficulty="<?php echo esc_attr( $pool_difficulty ); ?>"
								data-difficulty-int="<?php echo esc_attr( $pool_difficulty_int ); ?>" >
								<div class="wtai-keyword-pipeline-cbp-pool-list-item-text <?php echo esc_attr( $pool_item_text_class ); ?>" >
									<?php
									echo wp_kses_post( esc_html( $keyword ) );
									?>
								</div>
							</div>
							<?php
							++$kp_index_ctr;
							++$kp_ctr;
						}

						if ( count( $keyword_pool_array ) > WTAI_KEYWORD_POOL_PER_PAGE ) {
							?>
							<div class="wtai-keyword-pipeline-cbp-pool-list-load-more" >
								<div class="wtai-keyword-pipeline-cbp-pool-list-load-more-button" >
									<?php echo wp_kses_post( __( 'Load more...', 'writetext-ai' ) ); ?>
								</div>
							</div>
							<?php
						}
					}
					?>
				</div>

				<?php
				$display_no_data_item_css = '';
				if ( $has_keyword_pool ) {
					$display_no_data_item_css = 'display: none;';
				}
				?>

				<div class="wtai-keyword-pipeline-cbp-pool-no-data-item" style="<?php echo esc_attr( $display_no_data_item_css ); ?>" >
					<?php echo wp_kses_post( __( 'No keywords found', 'writetext-ai' ) ); ?>
				</div>
			</div>
		</div>

		<div class="wtai-keyword-pipeline-cbp-pool-info-hover-wrap" >
			<?php
			foreach ( $hover_pool_html_array as $hover_html ) {
				do_action( 'wtai_keyword_pool_more_data', $hover_html['record_id'], $hover_html['record_type'], $hover_html['keyword_data'], $hover_html['kp_index_ctr'] );
			}
			?>
		</div>
	</div>
</div>