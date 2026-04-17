<?php
/**
 * Helper function for WTAI reset
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Reset all settings, user defined preferences and product preferences.
 */
function wtai_reset_all_settings() {
	$old_token = get_option( 'wtai_api_token' );

	update_option( 'wtai_userrole', '' );
	update_option( 'wtai_userrole_multisite', '' );
	update_option( 'wtai_installation_tone', '' );
	update_option( 'wtai_installation_tones', array() );
	update_option( 'wtai_installation_etag_tones', '' );
	update_option( 'wtai_installation_styles', array() );
	update_option( 'wtai_installation_etag_styles', '' );
	update_option( 'wtai_installation_style_and_tone_reset', '' );
	update_option( 'wtai_installation_options', '' );
	update_option( 'wtai_installation_source', '' );
	update_option( 'wtai_installation_etag_global_rules', '' );
	update_option( 'wtai_installation_global_rules', '' );
	update_option( 'wtai_installation_step', 1 );
	update_option( 'wtai_api_token', '' );
	update_option( 'wtai_api_token_time', '' );
	update_option( 'wtai_api_token_expired', '' );
	update_option( 'wtai_api_token_last_checked', '' );
	update_option( 'wtai_api_token_retry_attempted', '0' );
	update_option( 'wtai_installation_source_updated', '' );
	update_option( 'wtai_installation_step_1_loaded', '' );
	update_option( 'wtai_api_base_url', '' );

	update_option( 'wtai_api_token_old', $old_token );

	update_option( 'wtai_installation_product_description_min', '' );
	update_option( 'wtai_installation_product_description_max', '' );
	update_option( 'wtai_installation_product_excerpt_min', '' );
	update_option( 'wtai_installation_product_excerpt_max', '' );
	update_option( 'wtai_installation_category_description_min', '' );
	update_option( 'wtai_installation_category_description_max', '' );
	update_option( 'wtai_keywordanalysis_location', array() );
	update_option( 'wtai_keywordanalysis_location_time', '' );

	// Options for keyword optimizations.
	update_option( 'wtai_no_of_cluster_based_pipeline', '' );
	update_option( 'wtai_no_of_cluster_based_pipeline_category', '' );
	update_option( 'wtai_trigger_action', '' );
	update_option( 'wtai_trigger_action_ranking_position', '' );
	update_option( 'wtai_trigger_action_days', '' );
	update_option( 'wtai_automatic_text_optimization', '' );
	update_option( 'wtai_ko_product_text_fields', '' );
	update_option( 'wtai_ko_category_text_fields', '' );

	// Reset v2 new install flag.
	update_option( 'wtai_v2_new_install_flag', '' );
	update_option( 'wtai_welcome_v2_seen', '' );
	update_option( 'wtai_plugin_updated_flag', '' );

	// Reset succeeding plugin flags.
	$current_version = wtai_get_version( true );

	$current_version_array = explode( '.', $current_version );
	$current_version       = $current_version_array[0] . '.' . $current_version_array[1];

	$current_version_slug = str_replace( '.', '_', $current_version );

	// Update succeeding versions new install flag.
	update_option( 'wtai_plugin_new_install_flag_' . $current_version_slug, '' );

	// Reset plugin updated flag since this is a new install.
	update_option( 'wtai_plugin_updated_flag_' . $current_version_slug, '' );

	// Reset auto transfer time and user.
	update_option( 'wtai_auto_transfer_time', '' );
	update_option( 'wtai_auto_transfer_user', '' );

	// Reset new product start date.
	update_option( 'wtai_new_product_start_date', '' );

	// Reset product research enabled.
	update_option( 'wtai_enable_product_research', '' );

	// Clear template block ids.
	update_option( 'wtai_template_block_ids', array() );

	// Reset site uid.
	update_option( 'wtai_site_uid', '' );

	// Reset auto transfer data.
	update_option( 'wtai_email_sent_for_daily_cron', '' );
	update_option( 'wtai_auto_transfer_queue_details', '' );
	update_option( 'wtai_daily_auto_cron_triggered', '' );
	update_option( 'wtai_last_email_sent_time', '' );
	update_option( 'wtai_daily_auto_transfer_last_activity', '' );
	update_option( 'wtai_daily_auto_transfer_last_activity_time', '' );

	// Reset rules flag.
	update_option( 'wtai_filters_rules_last_date_checked', '' );

	// Reset product attributes initial check status.
	update_option( 'wtai_product_attributes_initial_check_completed', '' );

	wtai_reset_user_preferences( 'deactivate' );

	wtai_reset_user_tokens( false );

	wtai_reset_bulk_options_values();

	wtai_reset_product_review();

	wtai_reset_bulk_generate_text_field_user_preference();

	wtai_reset_product_location();

	wtai_reset_product_meta();

	wtai_reset_category_meta();

	// Delete transients.
	delete_transient( 'wtai_auto_transfer_email_sending_lock' );

	wp_cache_flush_group( 'wtai_api_token' );
	wp_cache_flush_group( 'wtai_api_etag' );
	wp_cache_flush_group( 'wtai_account_credit_details' );

	// Reset grid visited for the first time.
	update_option( 'wtai_is_grid_visited_for_the_first_time', '' );
	update_option( 'wtai_seo_activated_from_wtai_setup', '' );
	update_option( 'wtai_seo_activated_from_wtai_setup_status', '' );

	// Reset current queue number for bulk transfer.
	update_option( 'wtai_current_queue_number_for_bulk_transfer', '' );

	global $wpdb;
	// Delete all transients with option name like 'wtai_custom_product_fields'.
	//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$deleted_count = $wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			'%wtai_custom_product_fields%'
		)
	);

	// Delete all user meta like 'wtai_installation_product_attr'.
	//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			'wtai_installation_product_attr%'
		)
	);
	// Remove custom REST api keys.
	wtai_remove_rest_api_keys();

	update_option( 'wtai_rest_api_key_id', '' );
	update_option( 'wtai_rest_api_key', '' );
	update_option( 'wtai_rest_api_secret', '' );
}

/**
 * Reset saved user tokens in the DB.
 *
 * @param bool $reset_current_site_only Reset current site only.
 */
function wtai_reset_user_tokens( $reset_current_site_only = false ) {
	$meta_key_token_field      = 'wtai_api_web_token';
	$meta_key_token_time_field = 'wtai_api_web_token_time';
	if ( $reset_current_site_only ) {
		$token_meta_key_name       = wtai_get_user_token_meta_name();
		$meta_key_token_field      = $token_meta_key_name;
		$meta_key_token_time_field = $token_meta_key_name . '_time';
	}

	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$result_users = $wpdb->get_results(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder
			'SELECT user_id, meta_key FROM %1s 
			WHERE meta_key LIKE %s OR meta_key LIKE %s GROUP BY user_id, meta_key',
			$wpdb->usermeta,
			$meta_key_token_field . '%',
			$meta_key_token_time_field . '%'
		)
	); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared.

	foreach ( $result_users as $user ) {
		$meta_key = $user->meta_key;

		if ( false !== strpos( $meta_key, 'wtai_api_web_token' ) ) {
			update_user_meta( $user->user_id, $meta_key, '' );
		}
	}

	wp_cache_flush_group( 'wtai_api_token' );
	wp_cache_flush_group( 'wtai_api_etag' );
	wp_cache_flush_group( 'wtai_account_credit_details' );
}

/**
 * Reset saved user preferences in the DB.
 *
 * @param string $reset_type Reset type.
 */
function wtai_reset_user_preferences( $reset_type = 'deactivate' ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$result_users = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT user_id FROM ' . $wpdb->usermeta . ' 
				WHERE meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				OR meta_key LIKE %s 
				GROUP BY user_id',
			'wtai_comparison_cb%',
			'wtai_preselected_types%',
			'wtai_preselected_types_default_flag%',
			'wtai_tones_options_user_preference%',
			'wtai_tones_custom_user_preference%',
			'wtai_tones_custom_text_user_preference%',
			'wtai_styles_options_user_preference%',
			'wtai_styles_custom_user_preference%',
			'wtai_styles_custom_text_user_preference%',
			'wtai_audiences_options_user_preference%',
			'wtai_hide_guidelines%',
			'wtai_highlight%',
			'wtai_highlight_default_flag%',
			'wtai_highlight_pronouns%',
			'wtai_bulk_generate_text_field_user_preference%',
			'wtai_bulk_transfer_text_field_user_preference%',
			'wtai_selected_product_alt_image_ids%',
			'wtai_hide_category_guidelines%',
			'wtai_comparison_category_cb%',
			'wtai_highlight_default_category_flag%',
			'wtai_highlight_category%',
			'wtai_preselected_types_default_category_flag%',
			'wtai_preselected_category_types%',
			'wtai_highlight_pronouns_category%',
			'wtai_popup_blocker_notice_dismissed%',
			'wtai_category_image_checked_status_set%',
			'wtai_category_image_checked_status%',
			'wtai_product_image_checked_status_set%',
			'wtai_category_list_per_page%',
			'wtai_product_list_per_page%',
			'wtai_product_bulk_generate_user_preference%',
			'wtai_upload_alt_image_ids%',
			'wtai_upload_error_alt_image_ids%',
			'wtai_keyword_search_intents%',
			'wtai_domains_registered%',
			'wtai_submit_review_notice_dismissed%',
			'wtai_enable_product_research%',
			'wtai_do_not_show_image_invalid_popup%',
		)
	);

	foreach ( $result_users as $user ) {
		wtai_delete_user_meta( $user->user_id, 'wtai_comparison_cb', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_preselected_types', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_preselected_types_default_flag', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_tones_options_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_tones_custom_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_tones_custom_text_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_styles_options_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_styles_custom_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_styles_custom_text_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_audiences_options_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_hide_guidelines', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_highlight', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_highlight_default_flag', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_highlight_pronouns', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_bulk_generate_text_field_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_bulk_transfer_text_field_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_selected_product_alt_image_ids', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_hide_category_guidelines', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_comparison_category_cb', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_highlight_default_category_flag', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_highlight_category', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_preselected_types_default_category_flag', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_preselected_category_types', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_highlight_pronouns_category', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_category_image_checked_status_set', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_category_image_checked_status', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_product_image_checked_status_set', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_category_list_per_page', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_product_list_per_page', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_product_bulk_generate_user_preference', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_upload_alt_image_ids', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_upload_error_alt_image_ids', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_keyword_search_intents', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_domains_registered', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_submit_review_notice_dismissed', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_enable_product_research', '' );
		wtai_delete_user_meta( $user->user_id, 'wtai_do_not_show_image_invalid_popup', '' );

		// Reset popup blocker dismiss option.
		if ( 'deactivate' === $reset_type ) {
			wtai_delete_user_meta( $user->user_id, 'wtai_popup_blocker_notice_dismissed', '' );
			wtai_delete_user_meta( $user->user_id, 'wtai_popup_blocker_notice_dismissed_list', '' ); // Backward compat for previous versions.
			wtai_delete_user_meta( $user->user_id, 'wtai_popup_blocker_notice_dismissed_install', '' ); // Backward compat for previous versions.
			wtai_delete_user_meta( $user->user_id, 'wtai_popup_blocker_notice_dismissed_settings', '' ); // Backward compat for previous versions.
			wtai_delete_user_meta( $user->user_id, 'wtai_popup_blocker_notice_dismissed_list_category', '' ); // Backward compat for previous versions.
		}
	}

	// Delete all user meta like 'wtai_product_attribute_preference'.
	//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
			'wtai_product_attribute_preference%'
		)
	);
}

/**
 * Reset bulk generation db flags.
 */
function wtai_reset_bulk_options_values() {
	global $wpdb;

	update_option( 'wtai_bulk_generate_request', '' );
	update_option( 'wtai_bulk_generate_request_done', '' );
	update_option( 'wtai_bulk_product_ids', '' );
	update_option( 'wtai_bulk_generate_transfers', '' );
	update_option( 'wtai_bulk_generate_transfers_v2', '' ); // Version 2 of bulk transfer.

	// Delete all options like 'wtai_bulk_generate_transfers_v2_'.
	//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			'wtai_bulk_generate_transfers_v2_%'
		)
	);

	update_option( 'wtai_bulk_transfer_users_done', '' );
	update_option( 'wtai_localized_countries', '' ); // Reset localized countries.
	update_option( 'wtai_localized_countries_enabled', array() ); // Reset localized countries.

	if ( is_multisite() ) {
		$current_blog_id = get_current_blog_id();

		$sites = get_sites();
		foreach ( $sites as $site ) {
			$blog_id = $site->blog_id;

			if ( 1 === intval( $site->archived ) || 1 === intval( $site->deleted ) ) {
				continue;
			}

			if ( $current_blog_id === $blog_id ) {
				continue;
			}

			switch_to_blog( $blog_id );

			update_option( 'wtai_bulk_generate_request', '' );
			update_option( 'wtai_bulk_generate_request_done', '' );
			update_option( 'wtai_bulk_product_ids', '' );
			update_option( 'wtai_bulk_generate_transfers', '' );
			update_option( 'wtai_bulk_transfer_users_done', '' );
			update_option( 'wtai_localized_countries', '' ); // Reset localized countries.
			update_option( 'wtai_localized_countries_enabled', array() ); // Reset localized countries.

			restore_current_blog();
		}
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$user_data = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM ' . $wpdb->usermeta . ' WHERE meta_key IN (%s, %s, %s)',
			'wtai_bulk_generated_ids',
			'wtai_bulk_request_id',
			'wtai_bulk_transfer_ids'
		),
		ARRAY_A
	);

	if ( $user_data ) {
		foreach ( $user_data as $user_meta ) {
			update_user_meta( $user_meta['user_id'], $user_meta['meta_key'], '' );
		}
	}
}

/**
 * Reset product review db flags.
 */
function wtai_reset_product_review() {
	$args = array(
		'post_type'      => 'product', // Replace with the actual post type of your products.
		'posts_per_page' => -1,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => 'wtai_review',
				'compare' => 'EXISTS',
			),
		),
	);

	$products = new WP_Query( $args );

	if ( $products->have_posts() ) {
		while ( $products->have_posts() ) {
			$products->the_post();
			$product_id = get_the_ID();

			update_post_meta( $product_id, 'wtai_review', '' );
		}
	}

	wp_reset_postdata();
}

/**
 * Reset product location db flags.
 */
function wtai_reset_product_location() {
	$args = array(
		'post_type'      => 'product', // Replace with the actual post type of your products.
		'posts_per_page' => -1,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => 'wtai_keyword_location_code',
				'compare' => 'EXISTS',
			),
		),
	);

	$products = new WP_Query( $args );

	if ( $products->have_posts() ) {
		while ( $products->have_posts() ) {
			$products->the_post();
			$product_id = get_the_ID();

			update_post_meta( $product_id, 'wtai_keyword_location_code', '' );
		}
	}

	wp_reset_postdata();
}

/**
 * Reset product wta meta db flags.
 */
function wtai_reset_product_meta() {
	global $wpdb;

	$meta_keys = array(
		'wtai_product_reference_id',
		'wtai_keyword_ideas_volume_filter',
		'wtai_keyword_ideas_difficulty_filter',
		'wtai_keyword_ideas_sorting',
		'wtai_keyword_analysis_sort_filter_suggested',
		'wtai_keyword_analysis_sort_filter_competitor',
		'wtai_keyword_analysis_sort_filter_ranked',
		'wtai_bulk_queue_id_product_description',
		'wtai_bulk_queue_id_product_excerpt',
		'wtai_bulk_queue_id_page_title',
		'wtai_bulk_queue_id_page_description',
		'wtai_bulk_queue_id_open_graph',
		'wtai_product_attribute_preference',
		'wtai_refresh_suggested_idea',
		'wtai_keyword_drawer_display_status',
		'wtai_new_products_api_tagged',
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$post_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT post_id FROM $wpdb->postmeta WHERE meta_key IN (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s) AND meta_value != '' ",
			'wtai_product_reference_id',
			'wtai_keyword_ideas_volume_filter',
			'wtai_keyword_ideas_difficulty_filter',
			'wtai_keyword_ideas_sorting',
			'wtai_keyword_analysis_sort_filter_suggested',
			'wtai_keyword_analysis_sort_filter_competitor',
			'wtai_keyword_analysis_sort_filter_ranked',
			'wtai_bulk_queue_id_product_description',
			'wtai_bulk_queue_id_product_excerpt',
			'wtai_bulk_queue_id_page_title',
			'wtai_bulk_queue_id_page_description',
			'wtai_bulk_queue_id_open_graph',
			'wtai_product_attribute_preference',
			'wtai_refresh_suggested_idea',
			'wtai_keyword_drawer_display_status',
			'wtai_new_products_api_tagged',
		)
	);

	foreach ( $post_ids as $product_id ) {
		foreach ( $meta_keys as $key ) {
			delete_post_meta( $product_id, $key, '' );
		}
	}
}

/**
 * Reset category wta meta db flags.
 */
function wtai_reset_category_meta() {
	global $wpdb;

	$meta_keys = array(
		'wtai_keyword_analysis_sort_filter_suggested',
		'wtai_keyword_analysis_sort_filter_competitor',
		'wtai_keyword_analysis_sort_filter_ranked',
		'wtai_refresh_suggested_idea',
		'wtai_review',
		'wtai_keyword_drawer_display_status',
		'wtai_new_products_api_tagged',
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$term_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT term_id FROM $wpdb->termmeta WHERE meta_key IN (%s,%s,%s,%s,%s,%s,%s) AND meta_value != '' ",
			'wtai_keyword_analysis_sort_filter_suggested',
			'wtai_keyword_analysis_sort_filter_competitor',
			'wtai_keyword_analysis_sort_filter_ranked',
			'wtai_refresh_suggested_idea',
			'wtai_review',
			'wtai_keyword_drawer_display_status',
			'wtai_new_products_api_tagged',
		)
	);

	foreach ( $term_ids as $category_id ) {
		foreach ( $meta_keys as $key ) {
			delete_term_meta( $category_id, $key, '' );
		}
	}
}

/**
 * Reset product wta meta db flags.
 */
function wtai_reset_product_activity_meta() {
	global $wpdb;

	$meta_keys = array(
		'wtai_last_activity_date',
		'wtai_generate_date',
		'wtai_transfer_date',
		'wtai_last_activity',
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$post_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT post_id FROM $wpdb->postmeta WHERE meta_key IN (%s,%s,%s,%s) AND meta_value != '' ",
			'wtai_last_activity_date',
			'wtai_generate_date',
			'wtai_transfer_date',
			'wtai_last_activity',
		)
	);

	foreach ( $post_ids as $product_id ) {
		foreach ( $meta_keys as $key ) {
			delete_post_meta( $product_id, $key, '' );
		}
	}
}

/**
 * Reset category wta meta db flags.
 */
function wtai_reset_category_activity_meta() {
	global $wpdb;

	$meta_keys = array(
		'wtai_last_activity_date',
		'wtai_generate_date',
		'wtai_transfer_date',
		'wtai_last_activity',
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$term_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT term_id FROM $wpdb->termmeta WHERE meta_key IN (%s,%s,%s,%s) AND meta_value != '' ",
			'wtai_last_activity_date',
			'wtai_generate_date',
			'wtai_transfer_date',
			'wtai_last_activity',
		)
	);

	foreach ( $term_ids as $category_id ) {
		foreach ( $meta_keys as $key ) {
			delete_term_meta( $category_id, $key, '' );
		}
	}
}

/**
 * Reset bulk generate text field user preference.
 */
function wtai_reset_bulk_generate_text_field_user_preference() {
	global $wpdb;
	$query_user_meta = "SELECT * FROM {$wpdb->usermeta} 
		WHERE meta_key IN ('wtai_bulk_generate_text_field_user_preference')
		ORDER BY user_id, meta_key";

	$product_fields_all = apply_filters( 'wtai_fields', array() );
	$product_field_key  = array_keys( $product_fields_all );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$user_data = $wpdb->get_results(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder
			'SELECT * FROM %1s 
			WHERE meta_key IN (%s) ORDER BY user_id, meta_key ',
			$wpdb->usermeta,
			'wtai_bulk_generate_text_field_user_preference'
		),
		ARRAY_A
	);

	if ( $user_data ) {
		foreach ( $user_data as $user_meta ) {
			update_user_meta( $user_meta['user_id'], $user_meta['meta_key'], $product_field_key );
		}
	}
}

/**
 * Remove rest api keys.
 */
function wtai_remove_rest_api_keys() {
	global $wpdb;

	// Delete all WriteText AI API keys.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->prefix}woocommerce_api_keys 
		WHERE description = %s",
			'WriteText AI Rest API'
		)
	);
}

/**
 * Remove old CRON events.
 */
function wtai_remove_old_cron_events() {
	// Deactivate CRON job.
	$cron_jobs = array(
		'wtai_daily_keyword_optimization_image_sync',
		'wtai_daily_auto_transfer_process_sync',
		'wtai_daily_new_products_tagging_process_sync',
		'wtai_daily_auto_transfer_process_retry_sync',
		'wtai_check_if_bulk_transfer_is_stucked',
	);

	foreach ( $cron_jobs as $cron_job ) {
		$cron_timestamp = wp_next_scheduled( $cron_job );

		// If the event is scheduled, unschedule it.
		if ( $cron_timestamp ) {
			wp_unschedule_event( $cron_timestamp, $cron_job );
		}
	}

	// Clear all instances of this cron event.
	wp_clear_scheduled_hook( 'wtai_check_if_bulk_transfer_is_stucked' );
}
