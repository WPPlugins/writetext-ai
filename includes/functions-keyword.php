<?php
/**
 * Helper function for WTAI keywords
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Get not allowed keywords
 */
function wtai_get_not_allowed_keywords() {
	$array = array(
		'-',
		'*',
		'#',
		'$',
		'@',
		'.',
		'>',
		'<',
		'|',
		'%',
		'"',
		'"',
	);

	return $array;
}

/**
 * Get serp info html.
 *
 * @param int    $product_id         Product ID.
 * @param string $keyword            Keyword.
 * @param string $keyword_type       Keyword type.
 * @param array  $serp_infos         SERP info.
 * @param string $serp_date          SERP date.
 * @param array  $featured_serp_info Featured SERP info.
 */
function wtai_get_keyword_serp_html( $product_id = 0, $keyword = '', $keyword_type = '', $serp_infos = array(), $serp_date = '', $featured_serp_info = array() ) {
	if ( ! $product_id || ! $keyword || ! $keyword_type || ! $serp_infos ) {
		return;
	}

	if ( ! $serp_date ) {
		$serp_date = '';
	}

	if ( ! $featured_serp_info ) {
		$featured_serp_info = array();
	}

	ob_start();
	include WTAI_ABSPATH . 'templates/admin/metabox/keywords-serp.php';
	$html = ob_get_clean();

	return $html;
}

/**
 * Get serp featured snippet.
 *
 * @param array $serp_infos SERP Infos.
 */
function wtai_get_serp_featured_snippet( $serp_infos = array() ) {
	if ( ! $serp_infos ) {
		return;
	}

	$featured_serp = array();
	foreach ( $serp_infos as $serp_info ) {
		$type = $serp_info['type'];

		if ( 'featured_snippet' === $type ) {
			$featured_serp = $serp_info;

			break;
		}
	}

	return $featured_serp;
}

/**
 * Get top serp info.
 *
 * @param array $serp_infos SERP Infos.
 */
function wtai_get_top_serp_data( $serp_infos = array() ) {
	if ( ! $serp_infos ) {
		return;
	}

	$site_url = site_url();
	$site_url = preg_replace( '(^https?://)', '', $site_url );

	// For debugging and testing purposes.
	if ( defined( 'WTAI_TEST_SERP_SITE_URL' ) && WTAI_TEST_SERP_SITE_URL ) {
		$site_url = WTAI_TEST_SERP_SITE_URL;
	}

	$own_serp_data  = array();
	$top_serp_data  = array();
	$max_serp_count = 100; // Maximum number of SERP data to display.
	$has_serp_top   = false;

	foreach ( $serp_infos as $serp_info ) {
		$serp_domain = $serp_info['domain'];
		$type        = $serp_info['type'];

		if ( 'organic' !== $type ) {
			continue;
		}

		if ( $site_url === $serp_domain ) {
			$serp_info['is_own'] = true;
		}

		if ( count( $top_serp_data ) < $max_serp_count ) {
			$top_serp_data[] = $serp_info;

			if ( $site_url === $serp_domain ) {
				$has_serp_top = true;
			}
		}

		if ( $site_url === $serp_domain ) {
			$own_serp_data[] = $serp_info;
		}
	}

	if ( ! $has_serp_top && $own_serp_data ) {
		// Remove the last element from $top_serp_data.
		array_pop( $top_serp_data );

		// Get the first element from $own_serp_data.
		$first_element = array_shift( $own_serp_data );

		// Add the first element of $own_serp_data to the end of $top_serp_data.
		$top_serp_data[] = $first_element;
	}

	return $top_serp_data;
}

/**
 * Get keyword field key.
 *
 * @param string $field_type Field type.
 */
function wtai_get_keyword_field_key( $field_type = '' ) {
	if ( ! $field_type ) {
		return;
	}

	$api_key = '';
	if ( 'rank' === $field_type ) {
		$api_key = 'rank_group';
	} elseif ( 'volume' === $field_type ) {
		$api_key = 'search_volume';
	} elseif ( 'difficulty' === $field_type ) {
		$api_key = 'competition';
	} elseif ( 'intent' === $field_type ) {
		$api_key = 'intent';
	}

	return $api_key;
}


/**
 * Save keyword analysis sort and filter.
 *
 * @param int    $record_id         Record ID.
 * @param string $keyword_type      Keyword type.
 * @param string $sort_type         Sort type.
 * @param string $sort_direction    Sort direction.
 * @param string $volume_filter     Volume filter.
 * @param string $difficulty_filter Difficulty filter.
 * @param string $record_type       Record type.
 */
function wtai_save_keyword_analysis_sort_filter( $record_id = 0, $keyword_type = '', $sort_type = 'relevance', $sort_direction = 'asc', $volume_filter = 'all', $difficulty_filter = '', $record_type = 'product' ) {
	if ( ! $record_id || ! $keyword_type ) {
		return;
	}

	$sort_filter_data = array(
		'sort_type'         => $sort_type,
		'sort_direction'    => $sort_direction,
		'volume_filter'     => $volume_filter,
		'difficulty_filter' => $difficulty_filter,
	);

	if ( 'category' === $record_type ) {
		update_term_meta( $record_id, 'wtai_keyword_analysis_sort_filter_' . $keyword_type, $sort_filter_data );

	} else {
		update_post_meta( $record_id, 'wtai_keyword_analysis_sort_filter_' . $keyword_type, $sort_filter_data );
	}
}

/**
 * Get keyword analysis sort and filter.
 *
 * @param int    $record_id    Product ID.
 * @param string $keyword_type Keyword type.
 * @param string $record_type  Record type.
 */
function wtai_get_keyword_analysis_sort_filter( $record_id = 0, $keyword_type = '', $record_type = 'product' ) {
	if ( ! $record_id || ! $keyword_type ) {
		return;
	}

	if ( 'category' === $record_type ) {
		$sort_filter_data = get_term_meta( $record_id, 'wtai_keyword_analysis_sort_filter_' . $keyword_type, true );

	} elseif ( 'product' === $record_type ) {
		$sort_filter_data = get_post_meta( $record_id, 'wtai_keyword_analysis_sort_filter_' . $keyword_type, true );
	}

	if ( ! $sort_filter_data ) {
		$difficulty_defaults = array( 'LOW', 'MEDIUM', 'HIGH' );

		$sort_filter_data = array(
			'sort_type'         => 'relevance',
			'sort_direction'    => 'asc',
			'volume_filter'     => 'all',
			'difficulty_filter' => $difficulty_defaults,
		);
	}

	return $sort_filter_data;
}


/**
 * Get trigger action options.
 */
function wtai_keyword_trigger_actions_short_options() {
	$wtai_trigger_action_days_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_days' );

	$day_html = '<span class="wtai-ko-trigger-day" >' . $wtai_trigger_action_days_value . '</span>';

	$options = array(
		'ranking_position' => __( 'When page is ranking', 'writetext-ai' ),
		/* translators: %s: no of days */
		'days'             => sprintf( __( 'After %s day/s', 'writetext-ai' ), $day_html ),
		'none'             => __( 'None', 'writetext-ai' ),
	);

	return $options;
}

/**
 * Get trigger action mini labels.
 */
function wtai_keyword_trigger_actions_mini_labels() {
	$options = array(
		/* translators: %s: ranking position */
		'ranking_position' => __( 'Ranking 1 - %s', 'writetext-ai' ),
		/* translators: %s: no of days */
		'days'             => __( 'After %s day/s', 'writetext-ai' ),
		'none'             => __( 'None', 'writetext-ai' ),
	);

	return $options;
}

/**
 * Get trigger action options.
 *
 * @param bool   $replace_placeholders Replace placeholders or not.
 * @param string $custom_level Custom level.
 * @param int    $ranking_position Ranking position.
 * @param int    $days Days.
 */
function wtai_keyword_trigger_actions_options( $replace_placeholders = true, $custom_level = '', $ranking_position = 0, $days = 0 ) {
	$options = array(
		'ranking_position' => __( 'When page is ranking within position 1 - [WTAI_RANK_POSITION_INPUT] in the SERP', 'writetext-ai' ),
		'days'             => __( 'After [WTAI_NO_DAYS_INPUT] day/s', 'writetext-ai' ),
		'none'             => __( 'None', 'writetext-ai' ),
	);

	$id_name_suffix = '';
	if ( $custom_level ) {
		$id_name_suffix .= '_' . $custom_level;
	}

	if ( $replace_placeholders ) {
		foreach ( $options as $key => $option ) {
			if ( 'ranking_position' === $key ) {
				if ( $custom_level ) {
					$wtai_trigger_action_ranking_position_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_ranking_position_' . $custom_level );
				} else {
					$wtai_trigger_action_ranking_position_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_ranking_position' );
				}

				if ( $ranking_position > 0 ) {
					$wtai_trigger_action_ranking_position_value = $ranking_position;
				}

				ob_start();
				?>
				<div class="wtai-target-length-input-field-wrap" >
					<span>
						<span class="wtai-input-group">
							<input type="number" id="wtai-trigger-action-rank-position-input<?php echo esc_attr( $id_name_suffix ); ?>" 
								name="wtai_trigger_action_ranking_position<?php echo esc_attr( $id_name_suffix ); ?>" 
								class="wtai-trigger-action-rank-position-input wtai-specs-input wtai-max-text" value="<?php echo wp_kses_post( $wtai_trigger_action_ranking_position_value ); ?>" 
								data-original-value="<?php echo esc_attr( $wtai_trigger_action_ranking_position_value ); ?>" data-mintext="2" data-maxtext="<?php echo esc_attr( WTAI_MAX_RANK_POSITION_COUNT ); ?>">
							<span class="wtai-plus-minus-wrapper">
								<span class="dashicons dashicons-plus wtai-txt-plus"></span>
								<span class="dashicons dashicons-minus wtai-txt-minus"></span>
							</span>
						</span>
					</span>
				</div>
				<?php
				$html_output     = ob_get_clean();
				$option          = str_replace( '[WTAI_RANK_POSITION_INPUT]', $html_output, $option );
				$options[ $key ] = $option;
			} elseif ( 'days' === $key ) {
				if ( $custom_level ) {
					$wtai_trigger_action_days_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_days_' . $custom_level );
				} else {
					$wtai_trigger_action_days_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_days' );
				}

				if ( $days > 0 ) {
					$wtai_trigger_action_days_value = $days;
				}

				ob_start();
				?>
				<div class="wtai-target-length-input-field-wrap" >
					<span>
						<span class="wtai-input-group">
							<input type="number" id="wtai-trigger-action-days-input<?php echo esc_attr( $id_name_suffix ); ?>" 
								name="wtai_trigger_action_days<?php echo esc_attr( $id_name_suffix ); ?>" 
								class="wtai-trigger-action-days-input wtai-specs-input wtai-max-text" value="<?php echo wp_kses_post( $wtai_trigger_action_days_value ); ?>"
								data-original-value="<?php echo esc_attr( $wtai_trigger_action_days_value ); ?>" data-mintext="1" data-maxtext="365" >
							<span class="wtai-plus-minus-wrapper">
								<span class="dashicons dashicons-plus wtai-txt-plus"></span>
								<span class="dashicons dashicons-minus wtai-txt-minus"></span>
							</span>
						</span>
					</span>
				</div>
				<?php
				$html_output     = ob_get_clean();
				$option          = str_replace( '[WTAI_NO_DAYS_INPUT]', $html_output, $option );
				$options[ $key ] = $option;
			}
		}
	}

	return $options;
}

/**
 * Get automatic automation texts options.
 */
function wtai_keyword_automatic_text_options() {
	$options = array(
		'for_checking'      => __( 'Flag for manual review', 'writetext-ai' ),
		'queue_for_rewrite' => __( 'Auto regenerate with updated keywords', 'writetext-ai' ),
		'for_transfer'      => __( 'Auto regenerate and transfer', 'writetext-ai' ),
	);

	return $options;
}

/**
 * Get search intents.
 */
function wtai_get_search_intents() {
	$options = array(
		'transactional' => __( 'transactional', 'writetext-ai' ),
		'commercial'    => __( 'commercial', 'writetext-ai' ),
		'navigational'  => __( 'navigational', 'writetext-ai' ),
		'informational' => __( 'informational', 'writetext-ai' ),
	);

	return $options;
}

/**
 * Get cluster based pipelines levels.
 */
function wtai_get_cluster_based_pipeline_levels() {
	$levels = array(
		'high'     => __( 'HIGH', 'writetext-ai' ),
		'mid_high' => __( 'MID HIGH', 'writetext-ai' ),
		'mid'      => __( 'MID', 'writetext-ai' ),
		'low_mid'  => __( 'LOW MID', 'writetext-ai' ),
		'low'      => __( 'LOW', 'writetext-ai' ),
	);

	return $levels;
}

/**
 * Get trigger action levels.
 */
function wtai_get_trigger_action_levels() {
	$levels = array(
		'low-low_mid'   => __( 'LOW - LOW MID', 'writetext-ai' ),
		'low_mid-mid'   => __( 'LOW MID - MID', 'writetext-ai' ),
		'mid-mid_high'  => __( 'MID - MID HIGH', 'writetext-ai' ),
		'mid_high-high' => __( 'MID HIGH - HIGH', 'writetext-ai' ),
	);

	return $levels;
}

/**
 * Get cluster based pipelines levels API mapping.
 */
function wtai_get_cluster_based_pipeline_level_api_mapping() {
	$levels = array(
		'high'     => 'High',
		'mid_high' => 'MidHigh',
		'mid'      => 'Mid',
		'low_mid'  => 'LowMid',
		'low'      => 'Low',
	);

	return $levels;
}

/**
 * Get cluster based pipelines levels API mapping.
 */
function wtai_get_trigger_action_level_api_mapping() {
	$levels = array(
		'low-low_mid'   => 'Low',
		'low_mid-mid'   => 'LowMid',
		'mid-mid_high'  => 'Mid',
		'mid_high-high' => 'MidHigh',
	);

	return $levels;
}

/**
 * Get trigger action API mapping.
 */
function wtai_get_trigger_action_api_mapping() {
	$trigger_actions = array(
		'ranking_position' => 'WhenRanking',
		'days'             => 'AfterSetDays',
		'none'             => 'None',
	);

	return $trigger_actions;
}

/**
 * Get automatic text optimization API mapping.
 */
function wtai_get_automatic_text_optimization_api_mapping() {
	$automatic_text_optimizations = array(
		'queue_for_rewrite' => 'AutomaticRewrite',
		'for_checking'      => 'FlagForRewrite',
		'for_transfer'      => 'FullAutomation',
	);

	return $automatic_text_optimizations;
}

/**
 * Get optimization statuses.
 */
function wtai_get_keyword_optimization_actions() {
	$actions = array(
		'not_optimized'     => __( 'Not optimized', 'writetext-ai' ),
		'rewritten'         => __( 'Rewritten', 'writetext-ai' ),
		'queued_for_review' => __( 'Queued for review', 'writetext-ai' ),
		'generated'         => __( 'Generated', 'writetext-ai' ),
		'optimized'         => __( 'Optimized', 'writetext-ai' ),
	);

	return $actions;
}

/**
 * Get keyword optimization product details.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 * @param array  $keyword_optimization_data Keyword optimization data.
 */
function wtai_get_keyword_optimization_details( $record_id = 0, $record_type = 'product', $keyword_optimization_data = array() ) {
	$return_empty = false;
	if ( ! $record_id ) {
		$return_empty = true;
	}

	if ( ! $keyword_optimization_data ) {
		$keyword_optimization_data = apply_filters( 'wtai_get_keyword_optimization_data', array(), $record_id, $record_type );
	}

	if ( ! $keyword_optimization_data ) {
		$return_empty = true;
	}

	$api_results     = $keyword_optimization_data['api_results'];
	$api_results_raw = $keyword_optimization_data['api_results_raw'];

	if ( ! $api_results || 200 !== intval( $api_results_raw['http_header'] ) ) {
		$return_empty = true;
	}

	if ( $return_empty ) {
		$traffic_potential_display = __( 'Pending analysis', 'writetext-ai' );
		$target_keywords_display   = __( 'Pending analysis', 'writetext-ai' );
		if ( defined( 'WTAI_PREMIUM' ) && ! WTAI_PREMIUM ) {
			$traffic_potential_display = __( 'Data available in Pro', 'writetext-ai' );
		}

		$output = array(
			'record_id'                                => $record_id,
			'record_type'                              => $record_type,
			'no_of_clusters'                           => 0,
			'cluster_based_pipelines'                  => array(),
			'custom_pipelines'                         => array(),
			'keyword_pool'                             => array(),
			'manual_keywords'                          => array(),
			'ranking_keywords'                         => array(),
			'optimizing_keywords'                      => array(),
			'keyword_analysis_date_modified'           => '',
			'keyword_analysis_date_modified_formatted' => '',
			'api_results'                              => $api_results,
			'snapshots'                                => array(),
			'snapshots_array'                          => array(),
			'snapshot_dates'                           => array(),
			'snapshot_date_times'                      => array(),
			'snapshots_times'                          => array(),
			'ko_image_id'                              => 0,
			'ranges'                                   => array(),
			'traffic_potential'                        => '-',
			'traffic_potential_display'                => $traffic_potential_display,
			'target_keywords_display'                  => $target_keywords_display,
			'ko_status'                                => '',
			'refresh_status'                           => '',
		);

		return $output;
	}

	$ko_unique_id                  = $api_results['id'];
	$available_clusters_to_restore = $api_results['availableClustersToRestore'];
	$pipelines                     = $api_results['pipelines'];
	$ranges                        = $api_results['ranges'];
	$keyword_pool_data             = $api_results['keywords']; // Keyword pool.
	$manual_keywords               = $api_results['manualKeywords']; // manual keywords.
	$optimizing_keywords           = $api_results['optimizingKeywords']; // Keyword pool.
	$ko_image_id                   = $api_results['imageId']; // Current keyword optimization image.
	$ko_traffic_potential          = $api_results['trafficPotential']; // Current keyword optimization traffic potential.
	$ko_status                     = $api_results['status'];
	$ko_intents                    = $api_results['intents'];
	$ko_refresh_status             = $api_results['refreshStatus'];
	$ko_ranking_keywords           = $api_results['rankingKeywords'];

	// Get number of cluster based pipelines.

	$optimization_actions      = wtai_get_keyword_optimization_actions();
	$optimization_actions_rand = $optimization_actions;
	unset( $optimization_actions_rand['optimized'] );

	$trigger_short_actions = wtai_keyword_trigger_actions_short_options();
	$trigger_mini_labels   = wtai_keyword_trigger_actions_mini_labels();
	$intents               = wtai_get_search_intents();
	$state_labels          = wtai_keyword_pipeline_state_api_mapping();

	$no_of_clusters = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline' );

	$cbp_levels              = wtai_get_cluster_based_pipeline_levels();
	$cbp_levels_reversed     = array_reverse( $cbp_levels, true );
	$cbp_level_keys          = array_keys( $cbp_levels );
	$cbp_level_reversed_keys = array_keys( $cbp_levels_reversed );

	$cbp_data                     = array();
	$custom_pipeline_data         = array();
	$all_pipeline_keywords        = array();
	$all_pipeline_keyword_details = array();

	$volume_label = __( 'Volume', 'writetext-ai' );

	if ( $pipelines ) {
		$cluster_no = 1;
		foreach ( $pipelines as $cluster_key => $pipeline_data ) {
			$topic         = $pipeline_data['name'];
			$current_level = $pipeline_data['currentLevel'];
			$current_state = $pipeline_data['currentState'];

			$current_level_key = apply_filters( 'wtai_get_difficulty_mapping', $current_level, 2 );
			$autogenerated     = $pipeline_data['autogenerated'];
			$pipeline_id       = $pipeline_data['id'];
			$locked            = $pipeline_data['locked'];

			$cluster_index_id = uniqid();

			if ( 1 !== intval( $autogenerated ) ) {
				$topic = __( 'Custom', 'writetext-ai' );
			}

			$cbp_keywords         = array();
			$optimized            = 0;
			$last_optimized_state = 0;

			$pipeline_keywords = $pipeline_data['keywords'];
			$pipeline_triggers = $pipeline_data['triggers'];

			$has_active = false;

			foreach ( $pipeline_keywords as $pk_key => $pk_data ) {
				$level_key = apply_filters( 'wtai_get_difficulty_mapping', $pk_key, 2 );
				$level     = $cbp_levels[ $level_key ];

				$keyword           = $pk_data['keyword'];
				$position          = $pk_data['position'];
				$position_delta    = $pk_data['positionDelta'];
				$intent            = $pk_data['intent'];
				$difficulty        = $pk_data['difficulty'];
				$search_volume     = $pk_data['searchVolume'];
				$intent_display    = $pk_data['intentDisplay'];
				$serp_items        = $pk_data['serpItems'];
				$serp_date         = $pk_data['serpDate'];
				$traffic_potential = $pk_data['trafficPotential'];

				if ( ! $search_volume ) {
					$search_volume = 0;
				}

				if ( ! $traffic_potential ) {
					$traffic_potential = 0;
				}

				$all_pipeline_keywords[] = $keyword;

				$position_display = $position;
				if ( ! $position ) {
					$position_display = __( 'Not available', 'writetext-ai' );
				}

				$is_skipped_keyword = 0;
				$optimized          = wtai_is_keyword_level_optimized( $level_key, $current_level_key );

				$optimization_state = 'not_optimized';
				if ( $optimized ) {
					$optimization_state = 'optimized';
				}

				$is_active = $current_level_key === $level_key ? 1 : 0;

				if ( $is_active ) {
					$has_active = true;
				}

				$keyword_status_label = $is_active ? __( 'Published', 'writetext-ai' ) : __( 'Not optimized', 'writetext-ai' );
				if ( 'optimized' === $optimization_state ) {
					$keyword_status_label = __( 'Optimized', 'writetext-ai' );
				}

				// Parse trigger action data.
				$triggers_parsed_data = wtai_parse_pipeline_trigger_actions( $pipeline_triggers, $pk_key );

				$trigger_action_data                   = $triggers_parsed_data['trigger_action_data'];
				$trigger_action                        = $triggers_parsed_data['trigger_action'];
				$trigger_action_api_option             = $triggers_parsed_data['trigger_action_api_option'];
				$trigger_action_api_value              = $triggers_parsed_data['trigger_action_api_value'];
				$trigger_action_label                  = $triggers_parsed_data['trigger_action_label'];
				$trigger_action_ranking_position_value = $triggers_parsed_data['trigger_action_ranking_position_value'];
				$trigger_action_days_value             = $triggers_parsed_data['trigger_action_days_value'];
				$trigger_action_text_types             = $triggers_parsed_data['trigger_action_text_types'];
				$trigger_automatic_text_action         = $triggers_parsed_data['trigger_automatic_text_action'];

				// Get keyword actual level per range.
				$actual_level_api_key = wtai_get_keyword_actual_level( $difficulty, $ranges );
				$actual_level_key     = apply_filters( 'wtai_get_difficulty_mapping', $actual_level_api_key, 2 );
				$actual_level_label   = $cbp_levels[ $actual_level_key ];

				$keyword_id                                  = wtai_sanitize_title( $keyword );
				$all_pipeline_keyword_details[ $keyword_id ] = array(
					'keyword'           => $keyword,
					'keyword_id'        => $keyword_id,
					'level'             => $actual_level_key,
					'level_label'       => $actual_level_label,
					'difficulty'        => $difficulty,
					'volume'            => $search_volume,
					'volume_label'      => $volume_label . ' ' . $search_volume,
					'intent'            => $intent,
					'intent_display'    => $intent_display,
					'traffic_potential' => $traffic_potential,
					'position'          => $position,
				);

				$current_state_label = '';
				if ( $is_active ) {
					$current_state_label = $state_labels[ $current_state ];
				}

				$cbp_keywords[ $level_key ] = array(
					'pipeline_id'                   => $pipeline_id,
					'cluster_index_id'              => $cluster_index_id,
					'level'                         => $level_key,
					'level_label'                   => $level,
					'actual_level'                  => $actual_level_api_key,
					'actual_level_label'            => $actual_level_label,
					'cluster_no'                    => $cluster_no,
					'keyword'                       => $keyword,
					'trigger_action'                => $trigger_action,
					'trigger_action_label'          => $trigger_action_label,
					'trigger_action_value'          => $trigger_action_api_value,
					'trigger_action_ranking_position_value' => $trigger_action_ranking_position_value,
					'trigger_action_days_value'     => $trigger_action_days_value,
					'trigger_action_text_types'     => $trigger_action_text_types,
					'trigger_automatic_text_action' => $trigger_automatic_text_action,
					'trigger_action_data'           => $trigger_action_data,
					'has_next_level'                => true,
					'current_state'                 => $current_state,
					'current_state_label'           => $current_state_label,
					'current_level_key'             => $current_level_key,
					'keyword_data'                  => array(
						'keyword'            => $keyword,
						'level'              => $level_key,
						'volume'             => $search_volume,
						'difficulty'         => $difficulty,
						'is_skipped_keyword' => $is_skipped_keyword,
						'skipped_levels'     => 0,
						'is_active'          => $is_active,
						'optimized'          => $optimized,
						'optimization_state' => $optimization_state,
						'status'             => $current_state_label,
						'position'           => $position,
						'position_display'   => $position_display,
						'plus_minus'         => $position_delta,
						'intent'             => $intent,
						'intent_display'     => $intent_display,
						'traffic_potential'  => $traffic_potential,
						'serp_items'         => $serp_items,
						'serp_date'          => $serp_date,
					),
				);

				$last_optimized_state = $optimized;
			}

			// Assign has next level sequence.
			// Iterate over each level.
			foreach ( $cbp_level_reversed_keys as $h_level_index => $h_level ) {
				// Check if the current level exists in the data.
				if ( isset( $cbp_keywords[ $h_level ]['keyword'] ) ) {
					// Check if there are any subsequent levels with data.
					$has_next_level_found = false;

					// Iterate through all levels after the current level.
					$level_reversed_count = count( $cbp_level_reversed_keys );
					for ( $next_level_index = $h_level_index + 1; $next_level_index < $level_reversed_count; $next_level_index++ ) {
						$next_level = $cbp_level_reversed_keys[ $next_level_index ];

						// Check if the next level has non-empty keyword data.
						if ( isset( $cbp_keywords[ $next_level ] ) && isset( $cbp_keywords[ $next_level ]['keyword'] ) && '' !== $cbp_keywords[ $next_level ]['keyword'] ) {
							$has_next_level_found = true;
							break; // No need to check further if we found data.
						}
					}

					// Update the has_next_level parameter based on the presence of data in any subsequent level.
					$cbp_keywords[ $h_level ]['has_next_level'] = $has_next_level_found;
				}
			}

			// Check if a level is skipped.
			$skipped_levels_array = array();
			foreach ( $cbp_levels as $level_key => $level ) {
				if ( ! isset( $cbp_keywords[ $level_key ] ) ) {
					$skipped_levels_array[] = $level_key;

					// Create empty skipped data.
					$cbp_keywords[ $level_key ] = array(
						'level'                => $level_key,
						'level_label'          => $cbp_levels[ $level_key ],
						'cluster_no'           => $cluster_no,
						'keyword'              => '',
						'trigger_action'       => 'ranking_position',
						'has_next_level'       => false,
						'trigger_action_label' => $trigger_short_actions['ranking_position'],
						'current_level_key'    => $current_level_key,
						'keyword_data'         => array(
							'keyword'            => '',
							'level'              => $level_key,
							'volume'             => 0,
							'is_skipped_keyword' => 1,
							'skipped_levels'     => 0,
							'is_active'          => 0,
							'optimized'          => 0,
							'optimization_state' => '',
							'status'             => '',
							'position'           => 0,
							'position_display'   => '',
							'plus_minus'         => 0,
							'intent'             => '',
							'intent_display'     => '',
							'traffic_potential'  => 0,
							'serp_items'         => array(),
							'serp_date'          => '',
						),
					);
				}
			}

			$cbp_keywords_reversed = array_reverse( $cbp_levels, true );

			// Get skipped levels above the pipeline.
			if ( $skipped_levels_array ) {
				$passed_levels = array();
				foreach ( $cbp_levels_reversed as $level_r_key => $level_r_val ) {
					$skipped_levels = 0;

					foreach ( $cbp_keywords_reversed as $cbp_keyword_level_key => $cbp_keyword_level ) {
						if ( $cbp_keyword_level_key !== $level_r_key && ! in_array( $cbp_keyword_level_key, $passed_levels, true ) ) {
							if ( in_array( $cbp_keyword_level_key, $skipped_levels_array, true ) ) {

								++$skipped_levels;
							} else {
								break;
							}
						}
					}

					// Assign skipped level count for the cluster level.
					if ( isset( $cbp_keywords[ $level_r_key ] ) ) {
						$cbp_keywords[ $level_r_key ]['keyword_data']['skipped_levels'] = $skipped_levels;
					}

					$passed_levels[] = $level_r_key;
				}
			}

			// Default to low if no active state is set.
			if ( ! $has_active ) {
				$cbp_keywords['low']['keyword_data']['is_active'] = 1;
			}

			if ( 1 !== intval( $autogenerated ) ) {
				$custom_cluster_index = $cluster_no - 1;

				$custom_pipeline_data[ $custom_cluster_index ] = array(
					'topic'               => $topic,
					'locked'              => $locked,
					'keywords'            => $cbp_keywords,
					'cluster_index_id'    => $cluster_index_id,
					'autogenerated'       => $autogenerated,
					'current_level_key'   => $current_level_key,
					'pipeline_id'         => $pipeline_id,
					'current_state'       => $current_state,
					'current_state_label' => $current_state_label,
				);
			} else {
				$cbp_data[] = array(
					'topic'               => $topic,
					'locked'              => $locked,
					'keywords'            => $cbp_keywords,
					'cluster_index_id'    => $cluster_index_id,
					'autogenerated'       => $autogenerated,
					'current_level_key'   => $current_level_key,
					'pipeline_id'         => $pipeline_id,
					'current_state'       => $current_state,
					'current_state_label' => $current_state_label,
				);
			}

			++$cluster_no;
		}
	}

	// Parse keyword pool from the API.
	$keyword_pool = array();
	if ( $keyword_pool_data ) {
		foreach ( $keyword_pool_data as $kp_data ) {
			$keyword           = $kp_data['keyword'];
			$search_volume     = $kp_data['searchVolume'];
			$intent            = $kp_data['intent'];
			$intent_display    = $kp_data['intentDisplay'];
			$difficulty_int    = $kp_data['difficulty'];
			$traffic_potential = $kp_data['trafficPotential'];
			$position          = $kp_data['position'];

			$difficulty       = wtai_get_difficulty_by_range( $difficulty_int, $ranges );
			$difficulty_label = $cbp_levels[ $difficulty ];

			if ( ! $search_volume ) {
				$search_volume = 0;
			}

			if ( ! $traffic_potential ) {
				$traffic_potential = 0;
			}

			$keyword_character_count = strlen( $keyword );

			$keyword_pool[] = array(
				'keyword'       => $keyword,
				'search_volume' => $search_volume,
				'keyword_data'  => array(
					'keyword'                 => $keyword,
					'level'                   => $difficulty,
					'level_label'             => $difficulty_label,
					'difficulty'              => $difficulty_int,
					'volume'                  => $search_volume,
					'intent'                  => $intent,
					'intent_display'          => $intent_display,
					'traffic_potential'       => $traffic_potential,
					'keyword_character_count' => $keyword_character_count,
					'position'                => $position,
				),
			);

			$keyword_id                                  = wtai_sanitize_title( $keyword );
			$all_pipeline_keyword_details[ $keyword_id ] = array(
				'keyword'           => $keyword,
				'keyword_id'        => $keyword_id,
				'level'             => $difficulty,
				'level_label'       => $difficulty_label,
				'difficulty'        => $difficulty_int,
				'volume'            => $search_volume,
				'volume_label'      => $volume_label . ' ' . $search_volume,
				'intent'            => $intent,
				'intent_display'    => $intent_display,
				'traffic_potential' => $traffic_potential,
				'position'          => $position,
			);
		}

		// Sort keyword pool by search volume in descending order.
		usort(
			$keyword_pool,
			function ( $keyword_a, $keyword_b ) {
				$volume_comparison = $keyword_b['keyword_data']['volume'] <=> $keyword_a['keyword_data']['volume'];
				if ( 0 === $volume_comparison ) {
					$difficulty_comparison = $keyword_b['keyword_data']['difficulty'] <=> $keyword_a['keyword_data']['difficulty'];
					if ( 0 === $difficulty_comparison ) {
						$character_count_comparison = $keyword_a['keyword_data']['keyword_character_count'] <=> $keyword_b['keyword_data']['keyword_character_count'];
						if ( 0 === $character_count_comparison ) {
							return strcmp( $keyword_a['keyword_data']['keyword'], $keyword_b['keyword_data']['keyword'] );
						}
						return $character_count_comparison;
					}
					return $difficulty_comparison;
				}
				return $volume_comparison;
			}
		);
	}

	// Get the ranking keywords.
	$ranking_keywords = array();
	if ( $ko_ranking_keywords ) {
		foreach ( $ko_ranking_keywords as $ranking_keyword ) {
			$keyword           = $ranking_keyword['keyword'];
			$search_volume     = $ranking_keyword['searchVolume'];
			$intent            = $ranking_keyword['intent'];
			$intent_display    = $ranking_keyword['intentDisplay'];
			$difficulty_int    = $ranking_keyword['difficulty'];
			$traffic_potential = $ranking_keyword['trafficPotential'];
			$position          = $ranking_keyword['position'];

			$difficulty       = wtai_get_difficulty_by_range( $difficulty_int, $ranges );
			$difficulty_label = $cbp_levels[ $difficulty ];

			if ( ! $search_volume ) {
				$search_volume = 0;
			}

			if ( ! $traffic_potential ) {
				$traffic_potential = 0;
			}

			$position_display = $position;
			if ( ! $position ) {
				$position_display = __( 'Not available', 'writetext-ai' );
			}

			$keyword_character_count = strlen( $keyword );

			$ranking_keywords[] = array(
				'keyword'            => $keyword,
				'search_volume'      => $search_volume,
				'actual_level_label' => $difficulty_label,
				'actual_level'       => $difficulty,
				'keyword_data'       => array(
					'keyword'                 => $keyword,
					'level'                   => $difficulty,
					'level_label'             => $difficulty_label,
					'difficulty'              => $difficulty_int,
					'volume'                  => $search_volume,
					'intent'                  => $intent,
					'intent_display'          => $intent_display,
					'traffic_potential'       => $traffic_potential,
					'keyword_character_count' => $keyword_character_count,
					'position'                => $position,
					'position_display'        => $position_display,
				),
			);

			$keyword_id                                  = wtai_sanitize_title( $keyword );
			$all_pipeline_keyword_details[ $keyword_id ] = array(
				'keyword'           => $keyword,
				'keyword_id'        => $keyword_id,
				'level'             => $difficulty,
				'level_label'       => $difficulty_label,
				'difficulty'        => $difficulty_int,
				'volume'            => $search_volume,
				'volume_label'      => $volume_label . ' ' . $search_volume,
				'intent'            => $intent,
				'intent_display'    => $intent_display,
				'traffic_potential' => $traffic_potential,
				'position'          => $position,
			);
		}
	}

	// Get last modified date.
	$keyword_analysis_date_modified = $api_results['date'];

	/* translators: %1$s: date, %2$s: time */
	$date_string = __( '%1$s at %2$s', 'writetext-ai' );
	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );

	$keyword_analysis_date_modified_formatted = sprintf(
		$date_string,
		date_i18n( $date_format, strtotime( $keyword_analysis_date_modified ) ),
		date_i18n( $time_format, strtotime( $keyword_analysis_date_modified ) )
	);

	$snapshots = $api_results['snapshots'];

	$timezone = wtai_get_wordpress_timezone_offset();

	$snapshots_array     = array();
	$snapshot_dates      = array();
	$snapshot_date_times = array();
	foreach ( $snapshots as $snapshot ) {
		$snapshot_date = $snapshot['date'];
		$snapshot_id   = $snapshot['id'];

		$date_formatted = sprintf(
			$date_string,
			date_i18n( $date_format, strtotime( $snapshot_date ) ),
			date_i18n( $time_format, strtotime( $snapshot_date ) )
		);

		$date_only = date_i18n( 'Y-m-d', strtotime( $snapshot_date ) );
		$time_only = date_i18n( 'H:i', strtotime( $snapshot_date ) );

		$time_formatted = date_i18n( $time_format, strtotime( $snapshot_date ) );

		$full_time_formatted = $date_formatted;

		$snapshots_array[ $snapshot_id ] = array(
			'date_raw'            => $snapshot_date,
			'date_formatted'      => $date_formatted,
			'date_only'           => $date_only,
			'time_only'           => $time_only,
			'time_with_tz'        => $time_formatted,
			'id'                  => $snapshot_id,
			'tz'                  => $timezone,
			'full_time_formatted' => $full_time_formatted,
		);

		if ( ! in_array( $date_only, $snapshot_dates, true ) ) {
			$snapshot_dates[] = $date_only;
		}

		$snapshot_date_times[ $date_only ][] = $date_only . ' ' . $time_only . '|' . $snapshot_id;
	}

	$snapshots_times = array();
	foreach ( $snapshot_dates as $snapshot_date ) {
		$times = $snapshot_date_times[ $snapshot_date ];

		$date_formatted = date_i18n( $date_format, strtotime( $snapshot_date ) );

		$snapshots_times[] = array(
			'date'          => $snapshot_date,
			'dateFormatted' => $date_formatted,
			'times'         => $times,
			'isOpen'        => false,
		);
	}

	// Set ko grid display data.
	$traffic_potential_display = $api_results['trafficPotentialDisplay'];
	if ( 'Completed' !== $ko_status ) {
		$ko_traffic_potential = '-';
	}

	if ( defined( 'WTAI_PREMIUM' ) && ! WTAI_PREMIUM ) {
		$traffic_potential_display = __( 'Data available in Pro', 'writetext-ai' );
		$ko_traffic_potential      = '-';
	}

	$target_keywords_display             = $api_results['optimizingKeywords'];
	$target_keywords_display_api_display = $api_results['optimizingKeywordsDisplay'];
	if ( is_array( $target_keywords_display ) ) {
		$target_keywords_display = array_filter( $target_keywords_display );
		$target_keywords_display = array_values( $target_keywords_display );

		if ( count( $target_keywords_display ) > 0 ) {
			$target_keywords_display = implode( ', ', $target_keywords_display );
		} else {
			$target_keywords_display = $target_keywords_display_api_display;
		}
	} else {
		$target_keywords_display = $target_keywords_display_api_display;
	}

	$manual_keywords = is_array( $manual_keywords ) ? array_filter( $manual_keywords ) : array();

	// Get primary keyword.
	$primary_keyword = '';
	if ( $optimizing_keywords ) {
		$primary_keyword = $optimizing_keywords[0];
	}

	$has_site_ranking_keywords_found = false;
	if ( $all_pipeline_keyword_details ) {
		foreach ( $all_pipeline_keyword_details as $keyword_id => $keyword_data ) {
			if ( intval( $keyword_data['position'] ) > 0 ) {
				$has_site_ranking_keywords_found = true;
				break;
			}
		}
	}

	$output = array(
		'record_id'                                => $record_id,
		'record_type'                              => $record_type,
		'no_of_clusters'                           => $no_of_clusters,
		'cluster_based_pipelines'                  => $cbp_data,
		'custom_pipelines'                         => $custom_pipeline_data,
		'keyword_pool'                             => $keyword_pool,
		'manual_keywords'                          => $manual_keywords,
		'ranking_keywords'                         => $ranking_keywords,
		'optimizing_keywords'                      => $optimizing_keywords,
		'all_pipeline_keywords'                    => $all_pipeline_keywords,
		'all_pipeline_keyword_details'             => $all_pipeline_keyword_details,
		'available_clusters_to_restore'            => $available_clusters_to_restore,
		'keyword_analysis_date_modified'           => $keyword_analysis_date_modified,
		'keyword_analysis_date_modified_formatted' => $keyword_analysis_date_modified_formatted,
		'api_results'                              => $api_results,
		'snapshots'                                => $snapshots,
		'snapshots_array'                          => $snapshots_array,
		'snapshot_dates'                           => $snapshot_dates,
		'snapshot_date_times'                      => $snapshot_date_times,
		'snapshots_times'                          => $snapshots_times,
		'ko_image_id'                              => $ko_image_id,
		'ranges'                                   => $ranges,
		'traffic_potential'                        => $ko_traffic_potential,
		'traffic_potential_display'                => $traffic_potential_display,
		'target_keywords_display'                  => $target_keywords_display,
		'ko_unique_id'                             => $ko_unique_id,
		'ko_status'                                => $ko_status,
		'ko_intents'                               => $ko_intents,
		'refresh_status'                           => $ko_refresh_status,
		'primary_keyword'                          => $primary_keyword,
		'has_site_ranking_keywords_found'          => $has_site_ranking_keywords_found,
	);

	$output = apply_filters( 'wtai_get_keyword_optimization_details', $output, $record_id, $record_type );

	return $output;
}

/**
 * Get keyword optimization clusters html.
 *
 * @param array  $ko_details Keyword optimization details.
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 */
function wtai_get_keyword_cbp_html( $ko_details = array(), $record_id = 0, $record_type = 'product' ) {
	if ( ! $record_id || ! $ko_details ) {
		return;
	}

	if ( ! $record_type ) {
		$record_type = 'product';
	}

	$layout_type = 'sortable';

	ob_start();

	if ( 'swappable' === $layout_type ) {
		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/clusters-swappable.php';
	} else {
		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/clusters.php';
	}

	$html = ob_get_clean();

	return $html;
}


/**
 * Get keyword optimization clusters html.
 *
 * @param array  $ko_details Keyword optimization details.
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 */
function wtai_get_keyword_pool_html( $ko_details = array(), $record_id = 0, $record_type = 'product' ) {
	if ( ! $record_id || ! $ko_details ) {
		return;
	}

	if ( ! $record_type ) {
		$record_type = 'product';
	}

	ob_start();
	include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/pool.php';
	$html = ob_get_clean();

	return $html;
}

/**
 * Get volume options.
 */
function wtai_keyword_volume_options() {
	$volume_filters = array(
		'all'         => __( 'All', 'writetext-ai' ),
		'50001'       => __( '50,001 and over', 'writetext-ai' ),
		'10001-50000' => __( '10,001 - 50,000', 'writetext-ai' ),
		'0-10000'     => __( '0 - 10,000', 'writetext-ai' ),
	);

	return $volume_filters;
}

/**
 * Get custom cluster arragment options.
 */
function wtai_keyword_custom_cluster_arrangement_options() {
	$arrangement = array(
		'auto-arrange-difficulty' => __( 'Auto-arrange by difficulty', 'writetext-ai' ),
		'auto-arrange-volume'     => __( 'Auto-arrange by volume', 'writetext-ai' ),
	);

	return $arrangement;
}


/**
 * Get difficulty by range.
 *
 * @param int   $difficulty_int Difficulty integer.
 * @param array $ranges Ranges.
 *
 * @return string
 */
function wtai_get_difficulty_by_range( $difficulty_int = 0, $ranges = array() ) {
	if ( ! $ranges ) {
		return 'low'; // Return low by default?.
	}

	$difficulty = 'low';

	foreach ( $ranges as $range_index => $range ) {
		if ( $difficulty_int >= $range['min'] && $difficulty_int <= $range['max'] ) {
			$range_level     = $range['type'];
			$range_level_key = apply_filters( 'wtai_get_difficulty_mapping', $range_level, 2 );

			$difficulty = $range_level_key;
			break;
		}
	}

	return $difficulty;
}

/**
 * Check if keyword level is optimized or not.
 *
 * @param string $target_level Level.
 * @param string $active_level Active level.
 */
function wtai_is_keyword_level_optimized( $target_level = '', $active_level = '' ) {
	$cbp_levels          = wtai_get_cluster_based_pipeline_levels();
	$cbp_levels_reversed = array_reverse( $cbp_levels, true );

	$is_optimized = false;

	// Get the keys of the levels array.
	$level_keys = array_keys( $cbp_levels_reversed );

	// Find the indices of the current and target levels.
	$active_index = array_search( $active_level, $level_keys, true );
	$target_index = array_search( $target_level, $level_keys, true );

	// Check if the target level has been passed.
	if ( false !== $target_index && false !== $active_index && $target_index < $active_index ) {
		$is_optimized = true;
	}

	return $is_optimized;
}

/**
 * Get keyword pool more data single html.
 *
 * @param array $keyword_data Keyword data.
 */
function wtai_get_keyword_pool_more_data_single_html( $keyword_data = array() ) {
	if ( ! $keyword_data ) {
		return;
	}

	ob_start();
	include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/keyword-pool-more-data-single.php';
	$html = ob_get_clean();

	return $html;
}

/**
 * Get the trigger action global value.
 *
 * @param string $trigger_action Trigger action.
 * @param string $level Level.
 */
function wtai_get_trigger_action_global_value( $trigger_action = '', $level = '' ) {
	if ( ! $trigger_action || ! $level ) {
		return;
	}

	$specific_value = 0;
	if ( 'none' === $trigger_action ) {
		$specific_value = 0;
	} elseif ( 'ranking_position' === $trigger_action ) {
		$specific_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_ranking_position_' . $level );
	} elseif ( 'days' === $trigger_action ) {
		$specific_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_days_' . $level );
	}

	return $specific_value;
}

/**
 * Get parsed keyword optimization data.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 * @param array  $api_results_data API results data.
 * @param array  $api_results API results raw.
 */
function wtai_get_parsed_keyword_optimization_data( $record_id = 0, $record_type = 'product', $api_results_data = array(), $api_results = array() ) {
	if ( ! $record_id || ! $record_type || ! $api_results_data ) {
		return array();
	}

	$global_rule_fields      = apply_filters( 'wtai_global_rule_fields', array() );
	$max_keyword_char_length = $global_rule_fields['maxKeywordLength'];

	$selected_keywords  = array();
	$manual_keywords    = array();
	$optimized_keywords = array();

	// Get language code.
	$language = wtai_get_language_code();

	// Get country code.
	$country_codes = wtai_get_site_localized_countries();
	$country_code  = $country_codes[0];

	$analysis_status = $api_results_data['status'];

	// Get manual keywords.
	if ( isset( $api_results_data['manualKeywords'] ) ) {
		$manual_keywords = $api_results_data['manualKeywords'];
	}

	// Get optimized keywords.
	if ( isset( $api_results_data['optimizingKeywords'] ) ) {
		$optimized_keywords = $api_results_data['optimizingKeywords'];
	}

	// Get manual keywords.
	if ( 'category' === $record_type ) {
		$record_term = get_term( $record_id, 'product_cat' );
		$record_name = $record_term->name;
	} else {
		$record_name = get_the_title( $record_id );
	}

	$record_name_shortened = trim( substr( $record_name, 0, $max_keyword_char_length ) );

	// Get selected manual keywords.
	if ( $manual_keywords ) {
		$selected_keywords = $manual_keywords;
	} else {
		$selected_keywords = array( strtolower( $record_name_shortened ) );
	}

	$keyword_analysis_started = 0;
	if ( 'completed' === strtolower( $analysis_status ) ) {
		$keyword_analysis_started = 1;
	}

	$results = array(
		'language'                 => $language,
		'country_code'             => $country_code,
		'search_intents'           => $search_intents,
		'manual_keywords'          => $manual_keywords,
		'optimized_keywords'       => $optimized_keywords,
		'selected_keywords'        => $selected_keywords,
		'keyword_analysis_started' => $keyword_analysis_started,
		'api_results_raw'          => $api_results,
		'api_results'              => $api_results_data,
		'analysis_status'          => $analysis_status,
		'manual_api_results'       => $manual_api_results,
	);

	return $results;
}

/**
 * Get the global trigger actions.
 *
 * @param string $record_type Record type.
 * @param string $custom_automatic_text_optimization Custom automatic text optimization.
 */
function wtai_get_global_trigger_actions( $record_type = 'product', $custom_automatic_text_optimization = '' ) {
	if ( ! $record_type ) {
		return array();
	}

	$automatic_text_optimization_option_value = apply_filters( 'wtai_global_settings', 'wtai_automatic_text_optimization' );

	// Use automatic rewrite option if it is set.
	if ( '' !== $custom_automatic_text_optimization ) {
		$automatic_text_optimization_option_value = $custom_automatic_text_optimization;
	}

	$automatic_text_optimization_option_value_api = apply_filters( 'wtai_get_automatic_text_optimization_mapping', $automatic_text_optimization_option_value, 1 );

	$ko_text_types = array();

	if ( 'product' === $record_type ) {
		$ko_product_text_fields_value = apply_filters( 'wtai_global_settings', 'wtai_ko_product_text_fields' );

		foreach ( $ko_product_text_fields_value as $ko_text_type ) {
			$ko_text_types[] = strtolower( apply_filters( 'wtai_field_conversion', $ko_text_type, 'product' ) );
		}
	} elseif ( 'category' === $record_type ) {
		$ko_category_text_fields_value = apply_filters( 'wtai_global_settings', 'wtai_ko_category_text_fields' );

		foreach ( $ko_category_text_fields_value as $ko_text_type ) {
			$ko_text_types[] = strtolower( apply_filters( 'wtai_field_conversion', $ko_text_type, 'category' ) );
		}
	}

	// Get default trigger actions.
	$trigger_action_levels = wtai_get_trigger_action_levels();
	$triggers              = array();
	foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
		$ta_level_key_api = apply_filters( 'wtai_get_difficulty_trigger_action_mapping', $ta_level_key, 1 );

		$trigger_action_option_value     = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_' . $ta_level_key );
		$trigger_action_option_value_api = apply_filters( 'wtai_get_trigger_action_mapping', $trigger_action_option_value, 1 );

		$triggers[ $ta_level_key_api ] = array(
			'option'    => $trigger_action_option_value_api,
			'value'     => wtai_get_trigger_action_global_value( $trigger_action_option_value, $ta_level_key ),
			'action'    => $automatic_text_optimization_option_value_api,
			'textTypes' => $ko_text_types,
		);
	}

	return $triggers;
}

/**
 * Get the trigger action level code.
 *
 * @param string $level Level.
 */
function wtai_get_trigger_action_level_code( $level = '' ) {
	if ( ! $level ) {
		return '';
	}

	$level_code = '';
	switch ( $level ) {
		case 'low':
			$level_code = 'low-low_mid';
			break;
		case 'low_mid':
			$level_code = 'low_mid-mid';
			break;
		case 'mid':
			$level_code = 'mid-mid_high';
			break;
		case 'mid_high':
			$level_code = 'mid_high-high';
			break;
	}

	return $level_code;
}

/**
 * Get automatic text optimization API mapping.
 */
function wtai_keyword_state_api_mapping() {
	$state_mapping = array(
		'for_generation' => 'ForGeneration',
		'generated'      => 'Generated',
		'published'      => 'Published',
	);

	return $state_mapping;
}

/**
 * Get automatic text optimization API mapping.
 */
function wtai_keyword_pipeline_state_api_mapping() {
	$state_mapping = array(
		'ForGeneration' => __( 'Not applied in text', 'writetext-ai' ),
		'Generated'     => __( 'Applied in text', 'writetext-ai' ),
		'Published'     => __( 'Transferred to WooCommerce', 'writetext-ai' ),
		'Optimized'     => __( 'Optimized', 'writetext-ai' ),
	);

	return $state_mapping;
}

/**
 * Get automatic text optimization API mapping.
 */
function wtai_keyword_list_status_api_mapping() {
	$state_mapping = array(
		'pending'     => 'Pending',
		'in_progress' => 'InProgress',
		'completed'   => 'Completed',
		'failed'      => 'Failed',
		'manual'      => 'Manual',
	);

	return $state_mapping;
}

/**
 * Get in progress keyword optimization ids.
 *
 * @param string $record_type Record type.
 */
function wtai_get_in_progress_keyword_optimization_ids( $record_type = 'product' ) {
	if ( ! $record_type ) {
		return array();
	}

	// Get keyword optimization list.
	$ko_processing_product_ids = apply_filters( 'wtai_get_record_keyword_optimization_list', array(), $record_type, array( 'in_progress', 'pending' ), '' );

	return $ko_processing_product_ids;
}

/**
 * Get failed keyword optimization ids.
 *
 * @param string $record_type Record type.
 */
function wtai_get_failed_keyword_optimization_ids( $record_type = 'product' ) {
	if ( ! $record_type ) {
		return array();
	}

	// Get keyword optimization list.
	$ko_failed_product_ids = apply_filters( 'wtai_get_record_keyword_optimization_list', array(), $record_type, array( 'failed' ), '' );

	return $ko_failed_product_ids;
}


/**
 * Get keyword actual level per range.
 *
 * @param int   $difficulty Difficulty.
 * @param array $ranges Ranges.
 */
function wtai_get_keyword_actual_level( $difficulty = 0, $ranges = array() ) {
	if ( ! $ranges ) {
		return '';
	}

	if ( ! $difficulty ) {
		$difficulty = 0;
	}

	$keyword_actual_level = '';

	foreach ( $ranges as $range ) {
		if ( $difficulty >= intval( $range['min'] ) && $difficulty <= intval( $range['max'] ) ) {
			$keyword_actual_level = $range['type'];
			break;
		}
	}

	return $keyword_actual_level;
}

/**
 * Parse pipeline trigger actions.
 *
 * @param array  $pipeline_triggers Pipeline triggers.
 * @param string $level_api_key Level API key.
 */
function wtai_parse_pipeline_trigger_actions( $pipeline_triggers = array(), $level_api_key = '' ) {
	if ( ! $pipeline_triggers || ! $level_api_key ) {
		return array();
	}

	$trigger_mini_labels = wtai_keyword_trigger_actions_mini_labels();

	$trigger_action_data = $pipeline_triggers[ $level_api_key ];

	$trigger_action                = 'none';
	$trigger_automatic_text_action = 'queue_for_rewrite';
	$trigger_action_api_value      = 0;
	if ( $trigger_action_data ) {
		$trigger_action_api_option = $trigger_action_data['option'];
		$trigger_action_api_value  = $trigger_action_data['value'];
		$trigger_action            = apply_filters( 'wtai_get_trigger_action_mapping', $trigger_action_api_option, 2 );

		$trigger_automatic_text_action_api = $trigger_action_data['action'];
		$trigger_automatic_text_action     = apply_filters( 'wtai_get_automatic_text_optimization_mapping', $trigger_automatic_text_action_api, 2 );
	}

	$trigger_action_label = $trigger_mini_labels[ $trigger_action ];

	$trigger_action_ranking_position_value = 0;
	$trigger_action_days_value             = 0;
	if ( 'days' === $trigger_action ) {
		$trigger_action_label      = sprintf( $trigger_action_label, $trigger_action_api_value );
		$trigger_action_days_value = $trigger_action_api_value;
	} elseif ( 'ranking_position' === $trigger_action ) {
		$trigger_action_label                  = __( 'When page is ranking', 'writetext-ai' );
		$trigger_action_ranking_position_value = $trigger_action_api_value;
	}

	// Get text field types.
	$api_text_field_types = $trigger_action_data['textTypes'];

	$text_types = array();
	foreach ( $api_text_field_types as $text_field_type ) {

		$text_types[] = strtolower( apply_filters( 'wtai_field_conversion', $text_field_type, $record_type ) );
	}

	$output = array(
		'trigger_action'                        => $trigger_action,
		'trigger_action_label'                  => $trigger_action_label,
		'trigger_action_value'                  => $trigger_action_api_value,
		'trigger_action_ranking_position_value' => $trigger_action_ranking_position_value,
		'trigger_action_days_value'             => $trigger_action_days_value,
		'trigger_action_text_types'             => $text_types,
		'trigger_action_data'                   => $trigger_action_data,
		'trigger_automatic_text_action'         => $trigger_automatic_text_action,
	);

	return $output;
}

/**
 * Get keyword optimization grid data.
 *
 * @param string $record_type Record type.
 * @param array  $record_ids Record IDs.
 * @param array  $keyword_states Keyword states.
 */
function wtai_get_ko_grid_data( $record_type = 'product', $record_ids = array(), $keyword_states = array() ) {
	// Get traffic potential and target keywords.
	$ko_grid_data_api_results = apply_filters( 'wtai_get_record_keyword_optimization_list', array(), $record_type, $keyword_states, '', $record_ids );

	$ko_grid_data_array = array();
	foreach ( $ko_grid_data_api_results as $ko_grid_data ) {
		$kog_record_id                   = $ko_grid_data['recordId'];
		$kog_traffic_potential           = $ko_grid_data['trafficPotential'];
		$kog_target_keywords             = $ko_grid_data['optimizingKeywords'];
		$kog_target_keywords_api_display = $ko_grid_data['optimizingKeywordsDisplay'];
		$kog_status                      = $ko_grid_data['status'];

		$kog_traffic_potential_display = $ko_grid_data['trafficPotentialDisplay'];
		if ( 'Completed' !== $kog_status ) {
			$kog_traffic_potential = '-';
		}

		$kog_target_keywords_display = $ko_grid_data['optimizingKeywords'];

		if ( is_array( $kog_target_keywords_display ) ) {
			$kog_target_keywords_display = array_filter( $kog_target_keywords_display );
			$kog_target_keywords_display = array_values( $kog_target_keywords_display );

			if ( count( $kog_target_keywords_display ) > 0 ) {
				$kog_target_keywords_display = implode( ', ', $kog_target_keywords_display );
			} else {
				$kog_target_keywords_display = $kog_target_keywords_api_display;
			}
		} else {
			$kog_target_keywords_display = $kog_target_keywords_api_display;
		}

		if ( defined( 'WTAI_PREMIUM' ) && ! WTAI_PREMIUM ) {
			$kog_traffic_potential_display = __( 'Data available in Pro', 'writetext-ai' );
			$kog_traffic_potential         = '-';
		}

		$ko_grid_data_array[ $kog_record_id ] = array(
			'record_id'                 => $kog_record_id,
			'traffic_potential'         => $kog_traffic_potential,
			'target_keywords'           => $kog_target_keywords,
			'target_keywords_display'   => $kog_target_keywords_display,
			'traffic_potential_display' => $kog_traffic_potential_display,
		);
	}

	// Loop through the current record ids and fill up the ko_grid_data_array.
	foreach ( $record_ids as $record_id ) {
		if ( empty( $ko_grid_data_array[ $record_id ] ) ) {
			$ko_grid_data_array[ $record_id ] = array(
				'record_id'                 => $record_id,
				'traffic_potential'         => '-',
				'target_keywords'           => '',
				'traffic_potential_display' => __( 'Pending analysis', 'writetext-ai' ),
				'target_keywords_display'   => __( 'Pending analysis', 'writetext-ai' ),
			);
		}
	}

	$output = array(
		'ko_grid_data_array'       => $ko_grid_data_array,
		'ko_grid_data_api_results' => $ko_grid_data_api_results,
	);

	return $output;
}


/**
 * Get keyword drawer display status.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 */
function wtai_get_keyword_drawer_display_status( $record_id = 0, $record_type = 'product' ) {
	if ( ! $record_id || ! $record_type ) {
		return false;
	}

	$keyword_drawer_display_status = '0';
	if ( 'product' === $record_type ) {
		$keyword_drawer_display_status = get_post_meta( $record_id, 'wtai_keyword_drawer_display_status', true );
	} elseif ( 'category' === $record_type ) {
		$keyword_drawer_display_status = get_term_meta( $record_id, 'wtai_keyword_drawer_display_status', true );
	}

	return 1 === intval( $keyword_drawer_display_status ) ? true : false;
}

/**
 * Set keyword drawer display status.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 * @param int    $display_status Display status: 0 = hide, 1 = to show.
 */
function wtai_set_keyword_drawer_display_status( $record_id = 0, $record_type = 'product', $display_status = 0 ) {
	if ( ! $record_id || ! $record_type ) {
		return;
	}

	if ( 'product' === $record_type ) {
		update_post_meta( $record_id, 'wtai_keyword_drawer_display_status', $display_status );
	} elseif ( 'category' === $record_type ) {
		update_term_meta( $record_id, 'wtai_keyword_drawer_display_status', $display_status );
	}
}

/**
 * Sanitize seed keywords.
 *
 * @param int $seed_keywords Seed keywords.
 */
function wtai_sanitize_seed_keywords( $seed_keywords = array() ) {
	if ( ! $seed_keywords ) {
		return array();
	}

	$sanitized_seed_keywords = array();
	foreach ( $seed_keywords as $seed_keyword ) {
		$seed_keyword              = wtai_remove_invalid_characters( $seed_keyword );
		$sanitized_seed_keywords[] = $seed_keyword;
	}

	return $sanitized_seed_keywords;
}
