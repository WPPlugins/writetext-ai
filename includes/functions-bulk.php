<?php
/**
 * Helper function for WTAI bulk
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Get bulk generate jobs.
 *
 * @param string $fetch_record_type Record type.
 * @return array Bulk generate jobs.
 */
function wtai_get_bulk_generate_jobs( $fetch_record_type = 'product' ) {
	$active_jobs = apply_filters( 'wtai_generate_product_bulk_queue_all', array() );

	$site_store_id = wtai_get_store_id();

	$jobs = array();
	foreach ( $active_jobs as $job ) {
		$is_doing_ko           = false;
		$is_doing_bulk_ko_only = false;
		$sub_type_id           = $job['subType'];
		$record_type           = $job['recordType'];
		$store_id              = $job['storeId'];
		$total_count           = intval( $job['total'] );

		if ( strtolower( $record_type ) !== strtolower( $fetch_record_type ) ) {
			// Skip category jobs.
			continue;
		}

		if ( $total_count <= 1 ) {
			// Skip jobs with total count less than or equal to 1.
			continue;
		}

		if ( $site_store_id !== $store_id ) {
			// Skip jobs with store id mismatch.
			continue;
		}

		if ( 1 === intval( $sub_type_id ) || 2 === intval( $sub_type_id ) ) {
			$is_doing_ko = true;
		}
		if ( 2 === intval( $sub_type_id ) ) {
			$is_doing_bulk_ko_only = true;
		}

		$job_type = 'generate';
		if ( 3 === intval( $sub_type_id ) ) {
			$job_type = 'transfer';
		}

		$jobs[] = array(
			'request'               => $job,
			'request_id'            => $job['id'],
			'type'                  => $job_type,
			'is_doing_ko'           => $is_doing_ko,
			'is_doing_bulk_ko_only' => $is_doing_bulk_ko_only,
		);
	}

	return $jobs;
}

/**
 * Get all bulk transfer products.
 */
function wtai_get_all_bulk_transfer_products() {
	global $wpdb;

	$request_key = 'wtai_bulk_generate_transfers_v2_';

	// Get all options like '$request_key' + wildcard.
	//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$current_requests_results = $wpdb->get_results( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE %s", $request_key . '%' ) );

	$current_requests = array();
	foreach ( $current_requests_results as $result ) {
		$current_request = maybe_unserialize( $result->option_value );

		$transfer_user_id = isset( $current_request['user_id'] ) ? $current_request['user_id'] : '';

		if ( '' !== $transfer_user_id ) {
			$current_requests[] = $current_request;
		}
	}

	return $current_requests;
}

/**
 * Get default tones/styles/audiences/product attributes to reset the bulk popup.
 */
function wtai_get_product_bulk_generate_default_settings() {
	$default_style                            = apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
	$tones_array                              = apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
	$audiences_array                          = apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );
	$product_attributes_array                 = wtai_get_product_attributes_global_settings();
	$description_min_default                  = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' );
	$description_max_default                  = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' );
	$excerpt_min_default                      = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' );
	$excerpt_max_default                      = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' );
	$no_of_cluster_based_pipeline_value       = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline' );
	$automatic_text_optimization_option_value = apply_filters( 'wtai_global_settings', 'wtai_automatic_text_optimization' );
	$product_rewrite_fields                   = apply_filters( 'wtai_global_settings', 'wtai_ko_product_text_fields' );
	$product_attr_settings                    = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );
	$custom_tone_text                         = apply_filters( 'wtai_global_settings', 'wtai_custom_tone_text' );
	$custom_style_text                        = apply_filters( 'wtai_global_settings', 'wtai_custom_style_text' );

	$trigger_action_levels = wtai_get_trigger_action_levels();
	$trigger_action_values = array();
	foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
		$tirgger_action_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_' . $ta_level_key );

		if ( 'ranking_position' === $tirgger_action_value ) {
			$ranking_position_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_ranking_position_' . $ta_level_key );
			$tirgger_action_value  .= ':' . $ranking_position_value;
		}
		if ( 'days' === $tirgger_action_value ) {
			$days_value            = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_days_' . $ta_level_key );
			$tirgger_action_value .= ':' . $days_value;
		}

		$trigger_action_values[ $ta_level_key ] = $tirgger_action_value;
	}

	$default_settings = array(
		'styles'                          => $default_style,
		'tones'                           => $tones_array,
		'audiences'                       => $audiences_array,
		'product_attr'                    => $product_attributes_array,
		'description_min'                 => $description_min_default,
		'description_max'                 => $description_max_default,
		'excerpt_min'                     => $excerpt_min_default,
		'excerpt_max'                     => $excerpt_max_default,
		'use_ranked_keywords'             => 0,
		'special_instructions'            => '',
		'automatically_optimize_keywords' => 1,
		'search_intent'                   => WTAI_DEFAULT_SEARCH_INTENT,
		'no_of_clusters'                  => $no_of_cluster_based_pipeline_value,
		'automatic_text_optimization'     => $automatic_text_optimization_option_value,
		'reference_product_id'            => 0,
		'product_rewrite_fields'          => $product_rewrite_fields,
		'trigger_actions'                 => $trigger_action_values,
		'product_attr_all_selected'       => $product_attr_settings,
		'custom_tone_text'                => $custom_tone_text,
		'custom_style_text'               => $custom_style_text,
	);

	return $default_settings;
}

/**
 * Get default tones/styles/audiences/product attributes to reset the bulk popup.
 */
function wtai_get_category_bulk_generate_default_settings() {
	$default_style                            = apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
	$tones_array                              = apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
	$audiences_array                          = apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );
	$description_min_default                  = apply_filters( 'wtai_global_settings', 'wtai_installation_category_description_min' );
	$description_max_default                  = apply_filters( 'wtai_global_settings', 'wtai_installation_category_description_max' );
	$no_of_cluster_based_pipeline_value       = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline_category' );
	$automatic_text_optimization_option_value = apply_filters( 'wtai_global_settings', 'wtai_automatic_text_optimization' );
	$product_rewrite_fields                   = apply_filters( 'wtai_global_settings', 'wtai_ko_category_text_fields' );
	$custom_tone_text                         = apply_filters( 'wtai_global_settings', 'wtai_custom_tone_text' );
	$custom_style_text                        = apply_filters( 'wtai_global_settings', 'wtai_custom_style_text' );

	$trigger_action_levels = wtai_get_trigger_action_levels();
	$trigger_action_values = array();
	foreach ( $trigger_action_levels as $ta_level_key => $ta_level ) {
		$tirgger_action_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_' . $ta_level_key );

		if ( 'ranking_position' === $tirgger_action_value ) {
			$ranking_position_value = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_ranking_position_' . $ta_level_key );
			$tirgger_action_value  .= ':' . $ranking_position_value;
		}
		if ( 'days' === $tirgger_action_value ) {
			$days_value            = apply_filters( 'wtai_global_settings', 'wtai_trigger_action_days_' . $ta_level_key );
			$tirgger_action_value .= ':' . $days_value;
		}

		$trigger_action_values[ $ta_level_key ] = $tirgger_action_value;
	}

	$default_settings = array(
		'styles'                          => $default_style,
		'tones'                           => $tones_array,
		'audiences'                       => $audiences_array,
		'description_min'                 => $description_min_default,
		'description_max'                 => $description_max_default,
		'use_ranked_keywords'             => 0,
		'special_instructions'            => '',
		'automatically_optimize_keywords' => 1,
		'search_intent'                   => WTAI_DEFAULT_SEARCH_INTENT_CATEGORY,
		'no_of_clusters'                  => $no_of_cluster_based_pipeline_value,
		'automatic_text_optimization'     => $automatic_text_optimization_option_value,
		'product_rewrite_fields'          => $product_rewrite_fields,
		'trigger_actions'                 => $trigger_action_values,
		'custom_tone_text'                => $custom_tone_text,
		'custom_style_text'               => $custom_style_text,
	);

	return $default_settings;
}

/**
 * Queue bulk transfer records.
 *
 * @param array  $record_ids          Array of record ids.
 * @param array  $fields              Array of fields.
 * @param string $bulk_transfer_type Bulk transfer type.
 * @param int    $user_id    User id.
 * @return array The current requests.
 * @param int    $queue_number Queue number.
 * @param string $transfer_status Transfer status.
 */
function wtai_queue_bulk_transfer_records( $record_ids = array(), $fields = array(), $bulk_transfer_type = 'manual', $user_id = 0, $queue_number = 1, $transfer_status = 'pending' ) {
	if ( ! $user_id ) {
		$current_user_id = get_current_user_id();
	} else {
		$current_user_id = $user_id;
	}

	if ( ! $current_user_id || ! $record_ids ) {
		return;
	}

	$request_key = 'wtai_bulk_generate_transfers_v2_' . $current_user_id;

	// Delete from cache first to force fresh retrieval.
	wp_cache_delete( $request_key, 'options' );

	$current_requests = get_option( $request_key, array() );

	if ( ! $current_requests ) {
		$current_requests = array();
	}

	$date_bulk_generated = current_time( 'mysql' );

	$completed_ids = array();
	$skipped_ids   = array();

	$current_requests = array(
		'record_ids'          => $record_ids,
		'user_id'             => $current_user_id,
		'date_bulk_generated' => $date_bulk_generated,
		'last_activity_date'  => $date_bulk_generated,
		'completed_ids'       => $completed_ids,
		'skipped_ids'         => $skipped_ids,
		'fields'              => $fields,
		'bulk_transfer_type'  => $bulk_transfer_type,
		'batch_no'            => 0,
		'queue_number'        => $queue_number,
		'status'              => $transfer_status,
		'force_scheduled'     => 0,
	);

	update_option( $request_key, $current_requests );

	// Delete from cache first to force fresh retrieval.
	wp_cache_delete( $request_key, 'options' );

	return $current_requests;
}

/**
 * Bulk transfer completed products.
 *
 * @param array  $record_ids Array of record ids.
 * @param int    $user_id    User id.
 * @param int    $batch_no   Batch no.
 * @param array  $skipped_ids Array of skipped ids.
 * @param int    $queue_number Queue number.
 * @param string $transfer_status Transfer status.
 * @param string $record_type Record type.
 * @return array The current requests.
 */
function wtai_bulk_transfer_completed_records( $record_ids = array(), $user_id = 0, $batch_no = 0, $skipped_ids = array(), $queue_number = 0, $transfer_status = 'running', $record_type = 'product' ) {
	if ( ! $user_id ) {
		$current_user_id = get_current_user_id();
	} else {
		$current_user_id = $user_id;
	}

	if ( ! $current_user_id || ! $record_ids ) {
		return;
	}

	$request_key = 'wtai_bulk_generate_transfers_v2_' . $current_user_id;

	if ( 'category' === $record_type ) {
		$request_key .= '_' . $record_type;
	}

	// Delete from cache first to force fresh retrieval.
	wp_cache_delete( $request_key, 'options' );

	$current_requests = get_option( $request_key, array() );

	if ( ! $current_requests ) {
		$current_requests = array();
	}

	$current_completed_ids = isset( $current_requests['completed_ids'] ) ? $current_requests['completed_ids'] : array();

	$completed_ids = array_merge( $current_completed_ids, $record_ids );

	$current_requests['completed_ids'] = array_values( array_unique( $completed_ids ) );

	// Current skipped ids.
	$current_skipped_ids = isset( $current_requests['skipped_ids'] ) ? $current_requests['skipped_ids'] : array();
	$skipped_ids         = array_merge( $current_skipped_ids, $skipped_ids );

	$current_requests['skipped_ids'] = array_values( array_unique( $skipped_ids ) );

	$current_requests['batch_no'] = $batch_no;

	$current_requests['last_activity_date'] = current_time( 'mysql' );

	$current_requests['queue_number'] = $queue_number;

	$current_requests['status'] = $transfer_status;

	update_option( $request_key, $current_requests );

	// Delete from cache first to force fresh retrieval.
	wp_cache_delete( $request_key, 'options' );

	return $current_requests;
}
