<?php
/**
 * Product keywords class for WTAI
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product keyword class.
 */
class WTAI_Product_Keyword extends WTAI_Init {

	/**
	 * Construct.
	 */
	public function __construct() {
		$this->define_vars();
		$this->init_hooks();
	}

	/**
	 * Define vars.
	 */
	public function define_vars() {
	}

	/**
	 * Init hooks.
	 */
	public function init_hooks() {
		// Keyword metas.
		add_filter( 'wtai_keywordanalysis_location', array( $this, 'get_keywordanalysis_location' ), 10 );

		// V2 updates.
		add_action( 'wp_ajax_wtai_process_keyword', array( $this, 'process_keyword' ) );
		add_action( 'wp_ajax_wtai_save_keyword_search_intents', array( $this, 'save_keyword_search_intents' ) );
		add_action( 'wp_ajax_wtai_start_keyword_analysis', array( $this, 'start_keyword_analysis' ) );
		add_action( 'wp_ajax_wtai_get_available_snapshot', array( $this, 'get_available_snapshot' ) );
		add_action( 'wp_ajax_wtai_get_snapshot_data', array( $this, 'get_snapshot_data' ) );
		add_action( 'wp_ajax_wtai_get_keyword_optimization_analysis', array( $this, 'get_keyword_optimization_analysis' ) );
		add_action( 'wp_ajax_wtai_restart_keyword_analysis', array( $this, 'restart_keyword_analysis' ) );

		add_action( 'wtai_keyword_pipeline_template', array( $this, 'keyword_pipeline_template' ), 10 );
		add_action( 'wtai_keyword_pipeline_cbp_trigger_action', array( $this, 'keyword_pipeline_cbp_trigger_action' ), 10, 5 );
		add_action( 'wtai_keyword_pipeline_cbp_trigger_action_options', array( $this, 'keyword_pipeline_cbp_trigger_action_options' ), 10, 4 );
		add_action( 'wtai_keyword_pipeline_cbp_more_data', array( $this, 'keyword_pipeline_cbp_more_data' ), 10, 4 );
		add_action( 'wtai_keyword_pool_more_data', array( $this, 'keyword_pool_more_data' ), 10, 4 );

		add_action( 'wtai_keyword_custom_cluster_header_template', array( $this, 'keyword_custom_cluster_header_template' ), 10, 1 );
		add_action( 'wtai_keyword_custom_cluster_content_template', array( $this, 'keyword_custom_cluster_content_template' ), 10, 1 );
		add_action( 'wtai_keyword_custom_cluster_footer_template', array( $this, 'keyword_custom_cluster_footer_template' ), 10, 1 );

		add_action( 'wtai_keyword_cbp_cluster_header_template', array( $this, 'keyword_cbp_cluster_header_template' ), 10, 1 );
		add_action( 'wtai_keyword_cbp_cluster_content_template', array( $this, 'keyword_cbp_cluster_content_template' ), 10, 1 );
		add_action( 'wtai_keyword_cbp_cluster_footer_template', array( $this, 'keyword_cbp_cluster_footer_template' ), 10, 1 );

		add_action( 'wtai_keyword_ranking_keywords_cluster_header_template', array( $this, 'keyword_ranking_keywords_cluster_header_template' ), 10, 1 );
		add_action( 'wtai_keyword_ranking_keywords_cluster_content_template', array( $this, 'keyword_ranking_keywords_cluster_content_template' ), 10, 1 );
		add_action( 'wtai_keyword_ranking_keywords_cluster_footer_template', array( $this, 'keyword_ranking_keywords_cluster_footer_template' ), 10, 1 );

		add_action( 'wp_ajax_wtai_save_keyword_cluster_data', array( $this, 'save_keyword_cluster_data' ) );
		add_action( 'wp_ajax_wtai_save_ranking_keyword_cluster_data', array( $this, 'save_ranking_keyword_cluster_data' ) );

		add_filter( 'wtai_get_keyword_optimization_data', array( $this, 'get_keyword_optimization_data' ), 10, 3 );

		add_filter( 'wtai_get_difficulty_mapping', array( $this, 'get_difficulty_mapping' ), 10, 2 );
		add_filter( 'wtai_get_difficulty_trigger_action_mapping', array( $this, 'get_difficulty_trigger_action_mapping' ), 10, 2 );
		add_filter( 'wtai_post_return_ajax_data', array( $this, 'add_ko_pipeline_return_ajax_data' ), 10, 1 );

		add_action( 'wp_ajax_wtai_save_pipeline_keyword', array( $this, 'save_pipeline_keyword' ) );
		add_action( 'wp_ajax_wtai_upload_keyword_image', array( $this, 'upload_keyword_image' ) );
		add_action( 'wp_ajax_wtai_delete_keyword_pipeline', array( $this, 'delete_keyword_pipeline' ) );

		add_action( 'wtai_keyword_delete_confirmation_template', array( $this, 'delete_confirmation_popup_template' ), 10 );
		add_action( 'wp_ajax_wtai_restore_keyword_pipeline', array( $this, 'restore_keyword_pipeline' ) );
		add_action( 'wp_ajax_wtai_lock_or_unlock_keyword_pipeline', array( $this, 'lock_or_unlock_keyword_pipeline' ) );
		add_action( 'wp_ajax_wtai_save_automatically_generate_after_ko_user_preference', array( $this, 'save_automatically_generate_after_ko_user_preference' ) );

		add_filter( 'wtai_get_trigger_action_mapping', array( $this, 'get_trigger_action_mapping' ), 10, 2 );
		add_filter( 'wtai_get_automatic_text_optimization_mapping', array( $this, 'get_automatic_text_optimization_mapping' ), 10, 2 );
		add_filter( 'wtai_get_keyword_state_mapping', array( $this, 'get_keyword_state_mapping' ), 10, 2 );
		add_filter( 'wtai_get_keyword_list_mapping', array( $this, 'get_keyword_list_mapping' ), 10, 2 );

		add_action( 'wp_ajax_wtai_refresh_now_keyword_pipeline', array( $this, 'refresh_now_keyword_pipeline' ) );
		add_action( 'wp_ajax_wtai_apply_keyword_trigger_actions', array( $this, 'apply_keyword_trigger_actions' ) );

		add_filter( 'wtai_build_empty_custom_pipeline_cluster', array( $this, 'build_empty_custom_pipeline_cluster' ), 10, 5 );

		add_action( 'wp_ajax_wtai_set_keyword_drawer_display_status', array( $this, 'set_keyword_drawer_display_status' ) );
		add_action( 'wp_ajax_wtai_get_grid_keyword_optimization_values', array( $this, 'get_grid_keyword_optimization_values' ) );
		add_action( 'wp_ajax_wtai_get_currently_optimizing_keywords', array( $this, 'get_currently_optimizing_keywords_ajax' ) );

		add_action( 'wtai_restart_ko_confirmation_modal', array( $this, 'restart_ko_confirmation_modal' ), 10 );

		// Remove keyword optimization on product trash.
		add_action( 'wp_trash_post', array( $this, 'delete_ko_on_product_trash' ), 10, 1 );
		add_action( 'before_delete_post', array( $this, 'delete_ko_on_product_trash' ), 10, 1 );
		add_action( 'delete_term', array( $this, 'delete_ko_on_category_trash' ), 10, 3 );

		add_filter( 'wtai_get_currently_optimizing_keywords_from_api', array( $this, 'get_currently_optimizing_keywords_from_api_filter' ), 10, 3 );

		add_action( 'wtai_search_intent_popover_warning', array( $this, 'search_intent_popover_warning_html' ), 10 );
	}

	/**
	 * Get keyword analysis location
	 *
	 * @param array $locations locations.
	 *
	 * @return array
	 */
	public function get_keywordanalysis_location( $locations ) {
		$locations            = get_option( 'wtai_keywordanalysis_location', array() );
		$locations_last_saved = get_option( 'wtai_keywordanalysis_location_time', '' );

		$current_time = strtotime( current_time( 'mysql' ) );

		$refresh_location = false;
		if ( empty( $locations ) ) {
			$refresh_location = true;
		}

		if ( $locations_last_saved ) {
			$locations_last_saved = intval( $locations_last_saved );
			$diff                 = abs( $current_time - $locations_last_saved );
			$hours                = floor( $diff / ( 60 * 60 ) );
			if ( $hours > 24 ) {
				$refresh_location = true;
			}
		} else {
			$refresh_location = true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_refresh_locations'] ) && '1' === $_GET['wtai_refresh_locations'] ) {
			$refresh_location = true;
		}

		if ( $refresh_location ) {
			$api_locations = apply_filters( 'wtai_generate_keywordanalysis_location', array() );

			if ( ! isset( $api_locations['error'] ) ) {
				$locations = array();
				foreach ( $api_locations as $api_location ) {
					$locations[ $api_location['location_code'] ] = array(
						'name' => $api_location['location_name'],
						'code' => $api_location['country_iso_code'],
					);
				}

				update_option( 'wtai_keywordanalysis_location', $locations );
				update_option( 'wtai_keywordanalysis_location_time', strtotime( current_time( 'mysql' ) ) );
			}
		}

		return $locations;
	}

	/**
	 * AJAX to process keyword.
	 */
	public function process_keyword() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access      = 0;
			$message     = '';
			$error       = '';
			$api_results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$keywords    = isset( $_POST['keywords'] ) ? sanitize_text_field( wp_unslash( $_POST['keywords'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$keywords_array = explode( '|', $keywords );

				$api_results = apply_filters( 'wtai_save_manual_keywords', array(), $record_id, $record_type, $keywords_array );
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => array(
					'api_results' => $api_results,
				),
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX to save keyword search intent.
	 */
	public function save_keyword_search_intents() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = '';

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id      = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type    = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$search_intents = isset( $_POST['searchIntents'] ) ? sanitize_text_field( wp_unslash( $_POST['searchIntents'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$search_intents_array = explode( ',', $search_intents );

				if ( is_array( $search_intents_array ) ) {
					$search_intents_array = array_filter( $search_intents_array );
					$search_intents_array = array_unique( $search_intents_array );
					$search_intents_array = array_values( $search_intents_array ); // Reset indexes.
				}

				$user_id = get_current_user_id();

				if ( 'category' === $record_type ) {
					wtai_update_user_meta( $user_id, 'wtai_keyword_search_intents_category', $search_intents_array );
				} else {
					wtai_update_user_meta( $user_id, 'wtai_keyword_search_intents', $search_intents_array );
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message'              => $message,
				'access'               => $access,
				'error'                => $error,
				'user_id'              => $user_id,
				'search_intents_array' => $search_intents_array,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Action to get pipeline template.
	 */
	public function keyword_pipeline_template() {
		include_once WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline.php';
	}

	/**
	 * AJAX to snart keyword analysis.
	 */
	public function start_keyword_analysis() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access     = 0;
			$message    = '';
			$error      = 0;
			$error_code = 0;
			$results    = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id     = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type   = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$doing_restart = isset( $_POST['doing_restart'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['doing_restart'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$action_cta    = isset( $_POST['action_cta'] ) ? sanitize_text_field( wp_unslash( $_POST['action_cta'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$keywords      = isset( $_POST['keywords'] ) ? sanitize_text_field( wp_unslash( $_POST['keywords'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$intents       = isset( $_POST['intents'] ) ? sanitize_text_field( wp_unslash( $_POST['intents'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$keywords_array = explode( '|', $keywords );
				$intents_array  = explode( '|', $intents );

				$proceed_analysis       = true;
				$delete_api_result_data = array();
				$delete_api_results     = array();

				if ( 1 === intval( $doing_restart ) ) {
					$delete_api_results = apply_filters( 'wtai_delete_keyword_optimization', array(), $record_id, $record_type );

					if ( 200 === intval( $delete_api_results['http_header'] ) ) {
						$delete_api_result_data = json_decode( $delete_api_results['result'], true );
					} else {
						$proceed_analysis = false;
						$message          = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
						$error            = 1;
					}
				}

				if ( $proceed_analysis ) {
					// Revisit for user preference.
					$no_of_clusters = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline' );

					if ( 'category' === $record_type ) {
						$no_of_clusters = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline_category' );
					}

					$other_params = array(
						'intents'  => $intents_array,
						'clusters' => $no_of_clusters,
					);

					$api_results     = apply_filters( 'wtai_do_keyword_optimization', array(), $record_id, $record_type, $keywords_array, $other_params );
					$api_result_data = array();
					if ( 200 === intval( $api_results['http_header'] ) ) {
						$api_result_data = json_decode( $api_results['result'], true );
					} else {
						$api_result_data = json_decode( $api_results['result'], true );

						if ( isset( $api_result_data['code'] ) ) {
							$error_code = $api_result_data['code'];
							$error      = $api_result_data['error'];

							if ( $error_code && $error ) {
								$message = $error;
								$error   = 1;
							} else {
								$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
								$error   = 1;
							}
						} else {
							$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
							$error   = 1;
						}
					}
				}

				$results = array(
					'api_raw_results'        => $api_results,
					'api_results'            => $api_result_data,
					'delete_api_results'     => $delete_api_results,
					'delete_api_result_data' => $delete_api_result_data,
					'proceed_analysis'       => $proceed_analysis,
				);
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message'    => $message,
				'access'     => $access,
				'error'      => $error,
				'results'    => $results,
				'error_code' => $error_code,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX to get available snapshot data.
	 */
	public function get_available_snapshot() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = '';
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$action_cta  = isset( $_POST['action_cta'] ) ? sanitize_text_field( wp_unslash( $_POST['action_cta'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				// TODO: Replace this with call API to get available snapshot dates.

				/* Dummy data */
				$snapshot_dates = array(
					array(
						'date'   => '2024-09-01',
						'times'  => array(
							'2024-09-01 19:00',
							'2024-09-01 20:00',
							'2024-09-01 14:00',
							'2024-09-01 21:00',
							'2024-09-01 08:00',
							'2024-09-01 05:00',
							'2024-09-01 13:00',
							'2024-09-01 03:00',
						),
						'isOpen' => false,
					),
					array(
						'date'   => '2024-10-01',
						'times'  => array(
							'2024-10-01 19:00',
						),
						'isOpen' => false,
					),
					array(
						'date'   => '2024-10-04',
						'times'  => array(
							'2024-10-04 19:30',
							'2024-10-04 02:00',
							'2024-10-04 20:01',
						),
						'isOpen' => false,
					),
					array(
						'date'   => '2024-10-11',
						'times'  => array(
							'2024-10-11 19:00',
							'2024-10-11 15:00',
						),
						'isOpen' => false,
					),
					array(
						'date'   => '2024-10-26',
						'times'  => array(
							'2024-10-26 19:00',
							'2024-10-26 15:00',
						),
						'isOpen' => false,
					),
				);
				/* /Dummy data */

				$results = array(
					'snapshot_dates' => $snapshot_dates,
				);
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX to get snapshot data.
	 */
	public function get_snapshot_data() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = 0;
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id    = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type  = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$snapshot_id  = isset( $_POST['snapshot_id'] ) ? sanitize_text_field( wp_unslash( $_POST['snapshot_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$ko_unique_id = isset( $_POST['ko_unique_id'] ) ? sanitize_text_field( wp_unslash( $_POST['ko_unique_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				// TODO: Replace this with call API to get available snapshot dates.
				$api_results               = apply_filters( 'wtai_get_keyword_snapshot', array(), $record_id, $record_type, $snapshot_id, $ko_unique_id );
				$api_result_data           = array();
				$ko_details                = array();
				$keyword_optimization_data = array();
				$cluster_html              = '';
				$keyword_pool_html         = '';
				if ( 200 === intval( $api_results['http_header'] ) ) {
					$api_result_data = json_decode( $api_results['result'], true );

					if ( isset( $api_result_data['data'] ) ) {
						$keyword_optimization_data = wtai_get_parsed_keyword_optimization_data( $record_id, $record_type, $api_result_data['data'], $api_results );

						$ko_details = wtai_get_keyword_optimization_details( $record_id, $record_type, $keyword_optimization_data );

						$cluster_html      = wtai_get_keyword_cbp_html( $ko_details, $record_id, $record_type );
						$keyword_pool_html = wtai_get_keyword_pool_html( $ko_details, $record_id, $record_type );
					}
				} else {
					$error = 1;

					if ( isset( $api_results['result'] ) ) {
						$api_result_data = json_decode( $api_results['result'], true );
						$message         = $api_result_data['Error'];

						if ( ! $message ) {
							$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
						}
					} else {
						$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
					}
				}

				$results = array(
					'api_results'               => $api_results,
					'api_result_data'           => $api_result_data,
					'ko_details'                => $ko_details,
					'keyword_optimization_data' => $keyword_optimization_data,
					'cluster_html'              => $cluster_html,
					'keyword_pool_html'         => $keyword_pool_html,
				);
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get keyword trigger action template.
	 *
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $cbp_data CBP data.
	 * @param int    $keyword_index Keyword index.
	 * @param string $has_next_level Has next level.
	 */
	public function keyword_pipeline_cbp_trigger_action( $record_id, $record_type, $cbp_data = array(), $keyword_index = 0, $has_next_level = false ) {
		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/trigger-action.php';
	}

	/**
	 * Get keyword trigger action template.
	 *
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $cbp_data CBP data.
	 * @param int    $keyword_index Keyword index.
	 */
	public function keyword_pipeline_cbp_trigger_action_options( $record_id, $record_type, $cbp_data = array(), $keyword_index = 0 ) {
		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/trigger-action-options.php';
	}

	/**
	 * Get keyword pipeline cluster more data template.
	 *
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $cbp_data CBP data.
	 * @param int    $keyword_index Keyword index.
	 */
	public function keyword_pipeline_cbp_more_data( $record_id, $record_type, $cbp_data = array(), $keyword_index = 0 ) {
		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/keyword-more-data.php';
	}

	/**
	 * Get keyword pool more data template.
	 *
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param array  $keyword_data CBP data.
	 * @param int    $keyword_index Keyword index.
	 */
	public function keyword_pool_more_data( $record_id, $record_type, $keyword_data = array(), $keyword_index = 0 ) {
		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/keyword-pool-more-data.php';
	}

	/**
	 * Get keyword cluster header template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_custom_cluster_header_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-custom-header-part.php';
	}

	/**
	 * Get keyword cluster content template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_custom_cluster_content_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-custom-content-part.php';
	}

	/**
	 * Get keyword cluster footer template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_custom_cluster_footer_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-custom-footer-part.php';
	}

	/**
	 * Get keyword ranking keywords header template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_ranking_keywords_cluster_header_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-ranking-keyword-header-part.php';
	}

	/**
	 * Get keyword ranking keywords content template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_ranking_keywords_cluster_content_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-ranking-keywords-content-part.php';
	}

	/**
	 * Get keyword ranking keywords footer template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_ranking_keywords_cluster_footer_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-ranking-keywords-footer-part.php';
	}

	/**
	 * Get CBP keyword cluster header template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_cbp_cluster_header_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-cbp-header-part.php';
	}

	/**
	 * Get CBP keyword cluster content template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_cbp_cluster_content_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-cbp-content-part.php';
	}

	/**
	 * Get CBP keyword cluster footer template.
	 *
	 * @param array $template_data Template data.
	 */
	public function keyword_cbp_cluster_footer_template( $template_data = array() ) {
		if ( ! $template_data ) {
			return;
		}

		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/cluster-cbp-footer-part.php';
	}

	/**
	 * AJAX for saving new or existing keyword pipeline cluster.
	 */
	public function save_keyword_cluster_data() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                   = 0;
			$message                  = '';
			$error                    = 0;
			$results                  = array();
			$ko_grid_data_output      = array();
			$ko_grid_data_api_results = array();
			$ko_grid_data_array       = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id           = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type         = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$cluster_index_id    = isset( $_POST['cluster_index_id'] ) ? sanitize_text_field( wp_unslash( $_POST['cluster_index_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$cbp_last_item_index = isset( $_POST['cbp_last_item_index'] ) ? sanitize_text_field( wp_unslash( $_POST['cbp_last_item_index'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$pipeline_id         = isset( $_POST['pipeline_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pipeline_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$pipeline_keywords   = isset( $_POST['pipeline_keywords'] ) ? map_deep( wp_unslash( $_POST['pipeline_keywords'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$pipeline_ranges     = isset( $_POST['ranges'] ) ? sanitize_text_field( wp_unslash( $_POST['ranges'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$pipeline_ranges_array = array();
				if ( $pipeline_ranges ) {
					if ( function_exists( 'wp_json_decode' ) ) {
						$pipeline_ranges_array = wp_json_decode( $pipeline_ranges, true );
					} else {
						$pipeline_ranges_array = json_decode( $pipeline_ranges, true );
					}
				}

				$is_new_cluster = false;
				if ( 'custom_new' === $cluster_index_id ) {
					$cluster_index_id = uniqid();
					$is_new_cluster   = true;
				}

				$record_id           = intval( $record_id );
				$cbp_last_item_index = intval( $cbp_last_item_index );

				$cbp_levels              = wtai_get_cluster_based_pipeline_levels();
				$cbp_levels_reversed     = array_reverse( $cbp_levels, true );
				$cbp_level_keys          = array_keys( $cbp_levels );
				$cbp_level_reversed_keys = array_keys( $cbp_levels_reversed );

				$intents               = wtai_get_search_intents();
				$trigger_short_actions = wtai_keyword_trigger_actions_short_options();

				$state_labels = wtai_keyword_pipeline_state_api_mapping();

				// Start: Generate dummy data.
				$added_levels_flag_array = array();
				$cbp_keywords            = array();
				$api_results             = array();
				$api_result_data         = array();

				$available_clusters_to_restore = 0;

				if ( $pipeline_keywords ) {
					$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

					// Save keywords in the API.
					$pipeline_keywords = array_reverse( $pipeline_keywords, true );

					$saved_keywords = array();
					foreach ( $pipeline_keywords as $keyword_pipeline_edited ) {
						$keyword       = $keyword_pipeline_edited['keyword'];
						$keyword_state = $keyword_pipeline_edited['state'];
						$keyword_level = $keyword_pipeline_edited['level'];

						if ( 'deleted' !== $keyword_state ) {
							$api_level_key = apply_filters( 'wtai_get_difficulty_mapping', $keyword_level, 1 );

							$saved_keywords[ $api_level_key ] = $keyword;
						}
					}

					if ( $saved_keywords ) {
						if ( $is_new_cluster && ! $pipeline_id ) {
							$api_results = apply_filters( 'wtai_create_new_keyword_pipeline', array(), $record_id, $record_type, $saved_keywords );
						} else {
							$api_results = apply_filters( 'wtai_save_existing_keyword_pipeline', array(), $record_id, $record_type, $saved_keywords, $pipeline_id );
						}

						if ( 200 === intval( $api_results['http_header'] ) ) {
							$api_result_data = json_decode( $api_results['result'], true );

							if ( intval( $api_result_data['availableClustersToRestore'] ) > 0 ) {
								$available_clusters_to_restore = $api_result_data['availableClustersToRestore'];
							}
						} elseif ( 400 === intval( $api_results['http_header'] ) ) {
							$api_result_data = json_decode( $api_results['result'], true );

							if ( isset( $api_result_data['error'] ) ) {
								$message = $api_result_data['error'];
							} else {
								$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
							}

							$error = 1;
						} elseif ( 500 === intval( $api_results['http_header'] ) ) {
							$api_result_data = json_decode( $api_results['result'], true );

							if ( isset( $api_result_data['Error'] ) ) {
								$message = $api_result_data['Error'];
							} else {
								$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
							}

							$error = 1;
						} else {
							$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
							$error   = 1;
						}
					}

					$api_saved_pipeline_id = '';
					if ( $api_result_data && isset( $api_result_data['pipeline'] ) ) {
						$api_pipeline = $api_result_data['pipeline'];

						$api_pipeline_keywords = isset( $api_pipeline['keywords'] ) ? $api_pipeline['keywords'] : array();
						$api_current_level     = isset( $api_pipeline['currentLevel'] ) ? $api_pipeline['currentLevel'] : 'low';
						$api_current_state     = isset( $api_pipeline['currentState'] ) ? $api_pipeline['currentState'] : '';
						$current_level_key     = apply_filters( 'wtai_get_difficulty_mapping', $api_current_level, 2 );
						$current_state_label   = $state_labels[ $api_current_state ];

						$api_saved_pipeline_id = isset( $api_pipeline['id'] ) ? $api_pipeline['id'] : '';
						$pipeline_triggers     = $api_pipeline['triggers'];

						foreach ( $api_pipeline_keywords as $api_level_key => $pk_data ) {
							$level_key = apply_filters( 'wtai_get_difficulty_mapping', $api_level_key, 2 );

							$has_keyword = 1;

							$level = $cbp_levels_reversed[ $level_key ];

							$is_active = 0;
							if ( $api_current_level === $api_level_key ) {
								$is_active = 1;
							}

							$keyword           = $pk_data['keyword'];
							$position          = $pk_data['position'];
							$position_delta    = $pk_data['positionDelta'];
							$intent            = $pk_data['intent'];
							$difficulty        = $pk_data['difficulty'];
							$search_volume     = $pk_data['searchVolume'];
							$intent_display    = $pk_data['intentDisplay'];
							$serp_items        = $pk_data['serpItems'];
							$traffic_potential = $pk_data['trafficPotential'];

							$position_display = $position;
							if ( ! $position ) {
								$position_display = __( 'Not available', 'writetext-ai' );
							}

							if ( ! $search_volume ) {
								$search_volume = 0;
							}

							if ( ! $traffic_potential ) {
								$traffic_potential = 0;
							}

							$optimized = wtai_is_keyword_level_optimized( $level_key, $current_level_key );

							$optimization_state = 'not_optimized';
							if ( $optimized ) {
								$optimization_state = 'optimized';
							}

							// Parse trigger action data.
							$triggers_parsed_data = wtai_parse_pipeline_trigger_actions( $pipeline_triggers, $api_level_key );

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
							$actual_level_api_key = wtai_get_keyword_actual_level( $difficulty, $pipeline_ranges_array );
							$actual_level_key     = apply_filters( 'wtai_get_difficulty_mapping', $actual_level_api_key, 2 );
							$actual_level_label   = $cbp_levels[ $actual_level_key ];

							$cbp_keywords[ $level_key ] = array(
								'pipeline_id'          => $api_saved_pipeline_id,
								'level'                => $level_key,
								'level_label'          => $level,
								'cluster_no'           => $cluster_index_id,
								'cluster_index_id'     => $cluster_index_id,
								'keyword'              => $keyword,
								'trigger_action'       => $trigger_action,
								'trigger_action_label' => $trigger_action_label,
								'trigger_action_value' => $trigger_action_api_value,
								'trigger_action_ranking_position_value' => $trigger_action_ranking_position_value,
								'trigger_action_days_value' => $trigger_action_days_value,
								'trigger_action_text_types' => $trigger_action_text_types,
								'trigger_automatic_text_action' => $trigger_automatic_text_action,
								'trigger_action_data'  => $trigger_action_data,
								'has_next_level'       => true,
								'actual_level'         => $actual_level_api_key,
								'actual_level_label'   => $actual_level_label,
								'current_state'        => $api_current_state,
								'current_state_label'  => $current_state_label,
								'current_level_key'    => $current_level_key,
								'keyword_data'         => array(
									'keyword'            => $keyword,
									'level'              => $level_key,
									'volume'             => $search_volume,
									'is_skipped_keyword' => 0,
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
								),
							);
						}
					}

					if ( $cbp_keywords ) {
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
										'keyword'          => '',
										'level'            => $level_key,
										'volume'           => 0,
										'is_skipped_keyword' => 1,
										'skipped_levels'   => 0,
										'is_active'        => 0,
										'optimized'        => 0,
										'optimization_state' => '',
										'status'           => '',
										'position'         => 0,
										'position_display' => '',
										'plus_minus'       => 0,
										'intent'           => '',
										'intent_display'   => '',
										'traffic_potential' => 0,
										'serp_items'       => array(),
										'serp_date'        => '',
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
					}
				}

				// Build custom cluster html.

				$custom_cluster_header_html             = '';
				$custom_cluster_footer_html             = '';
				$custom_cluster_trigger_action_html     = '';
				$custom_cluster_more_data_html          = '';
				$custom_cluster_content_html_array      = array();
				$custom_cluster_content_html_init_array = array();
				$has_result                             = 0;
				if ( $cbp_keywords ) {
					$topic  = __( 'Custom', 'writetext-ai' );
					$locked = 0;

					$custom_pipeline_data = array(
						'topic'    => $topic,
						'locked'   => $locked,
						'keywords' => $cbp_keywords,
					);

					// Display custom header cluster template.
					$custom_header_template_data = array(
						'cluster_index_id'    => $cluster_index_id,
						'pipeline_id'         => $api_saved_pipeline_id,
						'wrapper_class'       => 'wtai-cbp-has-data',
						'top_actions_class'   => '',
						'top_desc_class'      => 'wtai-has-custom-pipeline-data',
						'custom_info_class'   => '',
						'topic_name'          => $topic,
						'has_custom_pipeline' => true,
					);

					ob_start();
					echo '<div class="wtai-cbp-flex-row wtai-cbp-flex-row-header wtai-keyword-pipeline-cbp-custom-list-header-wrap" >';
					do_action( 'wtai_keyword_custom_cluster_header_template', $custom_header_template_data );
					echo '</div>';
					$custom_cluster_header_html = ob_get_clean();

					// Display custom content cluster template.
					$cbp_trigger_action_array = array();
					$cbp_more_info_array      = array();
					foreach ( $cbp_keywords as $cbp_level_key => $cbp_level_data ) {
						$cbp_item_index = uniqid();

						$cbp_is_active          = $cbp_level_data['keyword_data']['is_active'];
						$cbp_plus_minus         = $cbp_level_data['keyword_data']['plus_minus'];
						$cbp_keyword_volume     = $cbp_level_data['keyword_data']['volume'];
						$has_next_level         = $cbp_level_data['has_next_level'];
						$cbp_pipeline_id        = $cbp_level_data['pipeline_id'];
						$cbp_optimization_state = $cbp_level_data['keyword_data']['optimization_state'];
						$cbp_optimized          = $cbp_level_data['keyword_data']['optimized'];
						$cbp_is_skipped_keyword = $cbp_level_data['keyword_data']['is_skipped_keyword'];
						$skipped_levels         = $cbp_level_data['keyword_data']['skipped_levels'];
						$has_next_level         = $cbp_keywords[ $cbp_level_key ]['has_next_level'];

						$cbp_keyword_class = '';
						$cbp_wrapper_class = ' wtai-cbp-has-data ';
						if ( 1 === intval( $cbp_is_active ) ) {
							$cbp_keyword_class .= ' wtai-cbp-keyword-active ';
						} elseif ( 1 === intval( $cbp_optimized ) ) {
								$cbp_keyword_class .= ' wtai-cbp-keyword-optimized ';
								$cbp_wrapper_class .= ' wtai-cbp-flex-cell-cluster-optimized ';
						}

						if ( 'high' !== $cbp_level_key ) {
							$cbp_keyword_class .= ' wtai-cbp-has-arrow ';
						}

						if ( ! $has_next_level ) {
							$cbp_wrapper_class .= ' wtai-cbp-flex-cell-cluster-no-next-level ';
						}

						if ( 1 === intval( $cbp_is_skipped_keyword ) ) {
							$cbp_keyword_class .= ' wtai-cbp-keyword-skipped ';
						}

						$cbp_keyword_class .= ' wtai-cbp-keyword-skipped-levels-' . $skipped_levels . ' ';

						$custom_content_template_data = array(
							'level_key'           => $cbp_level_key,
							'level_keyword'       => $cbp_level_data['keyword'],
							'level_value'         => $cbp_level_data['level_label'],
							'cluster_index_id'    => $cluster_index_id,
							'wrapper_class'       => $cbp_wrapper_class,
							'has_custom_pipeline' => true,
							'cbp_keywords'        => $cbp_keywords,
							'cbp_item_index'      => $cbp_item_index, // Get last index.
							'cbp_keyword_class'   => $cbp_keyword_class,
							'cbp_plus_minus'      => $cbp_plus_minus,
							'record_id'           => $record_id,
							'record_type'         => $record_type,
							'cbp_keyword_volume'  => $cbp_keyword_volume,
							'has_next_level'      => $has_next_level,
							'pipeline_id'         => $cbp_pipeline_id,
							'optimization_state'  => $cbp_optimization_state,
							'cbp_level_data'      => $cbp_level_data,
							'global_rule_fields'  => $global_rule_fields,
						);

						$flex_row_class = ' wtai-cbp-flex-row-non-sortable ';
						if ( '' !== $cbp_level_data['keyword'] && 1 !== intval( $cbp_optimized ) ) {
							$flex_row_class = ' wtai-cbp-flex-row-sortable ';
						}

						ob_start();
						echo '<div class="wtai-cbp-flex-row ' . esc_attr( $flex_row_class ) . ' wtai-cbp-flex-row-' . esc_attr( $cbp_level_key ) . '" data-level="' . esc_attr( $cbp_level_key ) . '" >';
						do_action( 'wtai_keyword_custom_cluster_content_template', $custom_content_template_data );
						echo '</div>';
						$custom_cluster_content_html_init_array[ $cbp_level_key ] = ob_get_clean();

						if ( 'high' !== $cbp_level_key ) {
							$cbp_trigger_action_array[] = array(
								'record_id'   => $record_id,
								'record_type' => $record_type,
								'cbp_data'    => $cbp_keywords[ $cbp_level_key ],
								'index'       => $cbp_item_index,
							);
						}

						$cbp_more_info_array[] = array(
							'record_id'   => $record_id,
							'record_type' => $record_type,
							'cbp_data'    => $cbp_keywords[ $cbp_level_key ],
							'index'       => $cbp_item_index,
						);
					}

					// Sort by level key.
					$custom_cluster_content_html_array = array();
					$cbp_levels                        = wtai_get_cluster_based_pipeline_levels();
					foreach ( $cbp_levels as $cbp_level_key => $cbp_level_label ) {
						if ( isset( $custom_cluster_content_html_init_array[ $cbp_level_key ] ) ) {
							$custom_cluster_content_html_array[ $cbp_level_key ] = $custom_cluster_content_html_init_array[ $cbp_level_key ];
						}
					}

					// Display custom footer cluster template.
					$custom_footer_template_data = array(
						'cluster_index_id' => $cluster_index_id,
						'wrapper_class'    => 'wtai-cbp-has-data',
						'pipeline_id'      => $api_saved_pipeline_id,
					);

					ob_start();
					echo '<div class="wtai-cbp-flex-row wtai-cbp-flex-row-footer" >';
					do_action( 'wtai_keyword_custom_cluster_footer_template', $custom_footer_template_data );
					echo '</div>';
					$custom_cluster_footer_html = ob_get_clean();

					ob_start();
					foreach ( $cbp_more_info_array as $cbp_hover_data ) {
						do_action( 'wtai_keyword_pipeline_cbp_more_data', $cbp_hover_data['record_id'], $cbp_hover_data['record_type'], $cbp_hover_data['cbp_data'], $cbp_hover_data['index'] );
					}
					$custom_cluster_more_data_html = ob_get_clean();

					ob_start();
					foreach ( $cbp_trigger_action_array as $cbp_hover_data ) {
						do_action( 'wtai_keyword_pipeline_cbp_trigger_action_options', $cbp_hover_data['record_id'], $cbp_hover_data['record_type'], $cbp_hover_data['cbp_data'], $cbp_hover_data['index'] );
					}
					$custom_cluster_trigger_action_html = ob_get_clean();

					$has_result = 1;
				}

				// Get currently optimizing keywords.
				$keyword_optimization_data     = wtai_get_keyword_optimization_details( $record_id, $record_type, array() );
				$currently_optimizing_keywords = $keyword_optimization_data['optimizing_keywords'];
				$keyword_pool                  = $keyword_optimization_data['keyword_pool'];
				$keyword_pool_html             = wtai_get_keyword_pool_html( $keyword_optimization_data, $record_id, $record_type );

				$results = array(
					'header_html'                   => $custom_cluster_header_html,
					'footer_html'                   => $custom_cluster_footer_html,
					'more_data_html'                => $custom_cluster_more_data_html,
					'trigger_action_html'           => $custom_cluster_trigger_action_html,
					'content_html_array'            => $custom_cluster_content_html_array,
					'has_result'                    => $has_result,
					'cbp_item_index'                => $cbp_item_index,
					'cbp_keywords'                  => $cbp_keywords,
					'cluster_index_id'              => $cluster_index_id,
					'api_results'                   => $api_results,
					'api_result_data'               => $api_result_data,
					'saved_keywords'                => $saved_keywords,
					'pipeline_ranges_array'         => $pipeline_ranges_array,
					'available_clusters_to_restore' => $available_clusters_to_restore,
					'currently_optimizing_keywords' => $currently_optimizing_keywords,
					'keyword_optimization_data'     => $keyword_optimization_data,
					'keyword_pool'                  => $keyword_pool,
					'keyword_pool_html'             => $keyword_pool_html,
				);

				$record_ids_array = array( $record_id );
				// Get traffic potential and target keywords.
				$ko_grid_data_output = wtai_get_ko_grid_data( $record_type, $record_ids_array, array() );

				$ko_grid_data_api_results = $ko_grid_data_output['ko_grid_data_api_results'];
				$ko_grid_data_array       = $ko_grid_data_output['ko_grid_data_array'];

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
				$error   = 1;
			}

			$output = array(
				'message'                  => $message,
				'access'                   => $access,
				'error'                    => $error,
				'results'                  => $results,
				'pipeline_keywords'        => $pipeline_keywords,
				'ko_grid_data_api_results' => $ko_grid_data_api_results,
				'ko_grid_data_array'       => $ko_grid_data_array,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get keyword optimizatioon data filter.
	 *
	 * @param array  $results Results.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 */
	public function get_keyword_optimization_data( $results = array(), $record_id = 0, $record_type = 'product' ) {
		if ( ! $record_id ) {
			return $results;
		}

		$user_id = get_current_user_id();

		$global_rule_fields      = apply_filters( 'wtai_global_rule_fields', array() );
		$max_keyword_char_length = $global_rule_fields['maxKeywordLength'];

		$selected_keywords  = array();
		$manual_keywords    = array();
		$optimized_keywords = array();

		// Get language code.
		if ( 'category' === $record_type ) {
			$language = apply_filters( 'wtai_language_code_by_category', '', $record_id );
			$language = str_replace( '_', '-', $language );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
			$language = str_replace( '_', '-', $language );
		}

		$language_array = explode( '-', $language );
		$language_code  = $language_array[0];

		// Get country code.
		$country_codes = wtai_get_site_localized_countries( $language_code );
		$country_code  = $country_codes[0];

		// Get preselected search intents.
		if ( 'category' === $record_type ) {
			$search_intents = wtai_get_user_meta( $user_id, 'wtai_keyword_search_intents_category', true );
		} else {
			$search_intents = wtai_get_user_meta( $user_id, 'wtai_keyword_search_intents', true );
		}

		if ( 'product' === $record_type ) {
			$record_image_id = get_post_thumbnail_id( $record_id );
		} elseif ( 'category' === $record_type ) {
			$record_image_id = get_term_meta( $record_id, 'thumbnail_id', true );
		}

		// Get Keyword optimization API results.
		$analysis_status = '';

		$ko_image_id = 0;

		$manual_api_results = array();
		$api_results_data   = array();
		$api_results        = apply_filters( 'wtai_get_optimized_keywords', array(), $record_id, $record_type );
		if ( 200 === $api_results['http_header'] ) {
			// Get manual and optimized keywords.
			$api_results_data = json_decode( $api_results['result'], true );

			if ( $api_results_data ) {
				$analysis_status = $api_results_data['status'];

				// Get manual keywords.
				if ( isset( $api_results_data['manualKeywords'] ) ) {
					$manual_keywords = $api_results_data['manualKeywords'];
				}

				// Get optimized keywords.
				if ( isset( $api_results_data['optimizingKeywords'] ) ) {
					$optimized_keywords = $api_results_data['optimizingKeywords'];
				}

				// Lets check if the featured image has changed.
				if ( isset( $api_results_data['optimizingKeywords'] ) ) {
					$ko_image_id = $api_results_data['imageId'];
				}

				// Lets use the intents from the API.
				if ( isset( $api_results_data['intents'] ) && ( 'completed' === strtolower( $analysis_status ) || 'failed' === strtolower( $analysis_status ) ) ) {
					$search_intents = $api_results_data['intents'];
				}
			}
		} else {
			$manual_api_results = apply_filters( 'wtai_get_manual_keywords', array(), $record_id, $record_type );

			if ( 200 === $manual_api_results['http_header'] ) {
				// Get manual and optimized keywords.
				$manual_api_results_data = json_decode( $manual_api_results['result'], true );

				if ( $manual_api_results_data ) {
					// Get manual keywords.
					if ( isset( $manual_api_results_data['manualKeywords'] ) ) {
						$manual_keywords = $manual_api_results_data['manualKeywords'];
					}
				}
			}
		}

		$search_intents = is_array( $search_intents ) ? array_filter( $search_intents ) : array();
		$search_intents = array_unique( $search_intents );
		$search_intents = array_values( $search_intents ); // Reset indexes.

		// Set default search intents.
		if ( ! $search_intents ) {
			if ( 'category' === $record_type ) {
				$search_intents = WTAI_DEFAULT_SEARCH_INTENT_CATEGORY;
			} else {
				$search_intents = WTAI_DEFAULT_SEARCH_INTENT;
			}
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
			$selected_keywords = array( wtai_sanitize_keyword_string( $record_name_shortened ) );
		}

		// Remove empty values.
		$selected_keywords = array_filter( $selected_keywords );

		$keyword_analysis_started = 0;
		$drawer_display_status    = 0;
		if ( 'completed' === strtolower( $analysis_status ) ) {
			$keyword_analysis_started = 1;
		}

		// Lets check if the featured image has changed.
		$ko_update_api_results = array();
		if ( $optimized_keywords && $ko_image_id !== $record_image_id ) {
			$ko_update_api_results = apply_filters( 'wtai_update_keyword_optimization', array(), $record_id, $record_type, array( 'image_id' => $record_image_id ) );
		}

		$language_array = explode( '-', $language );
		$language_code  = $language_array[0];

		$results = array(
			'language'                 => $language_code,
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
			'ko_update_api_results'    => $ko_update_api_results,
			'ko_image_id'              => $ko_image_id,
			'record_image_id'          => $record_image_id,
			'drawer_display_status'    => $drawer_display_status,
		);

		return $results;
	}

	/**
	 * AJAX to get keyword analysis data.
	 */
	public function get_keyword_optimization_analysis() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = '';
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id       = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type     = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$refresh_credits = isset( $_POST['refresh_credits'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['refresh_credits'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				// Get keyword optimization data.
				$keyword_optimization_data = apply_filters( 'wtai_get_keyword_optimization_data', array(), $record_id, $record_type );

				$post_return = array(
					'record_id'                 => $record_id,
					'record_type'               => $record_type,
					'keyword_optimization_data' => $keyword_optimization_data,
				);

				$post_return = apply_filters( 'wtai_post_return_ajax_data', $post_return );

				$results = $post_return['keyword_drawer_data'];

				if ( 1 === $refresh_credits ) {
					$account_credit_details = wtai_get_account_credit_details( true );
					$is_premium             = $account_credit_details['is_premium'];
					$available_credit_count = $credit_account_details['available_credits'];
					$available_credit_label = wtai_get_available_credit_label( $available_credit_count );

					$results['available_credit_label'] = $available_credit_label;
					$results['is_premium']             = $is_premium;
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX to restart keyword analysis.
	 */
	public function restart_keyword_analysis() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = 0;
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				$api_results     = apply_filters( 'wtai_delete_keyword_optimization', array(), $record_id, $record_type );
				$api_result_data = array();
				if ( 200 === intval( $api_results['http_header'] ) ) {
					$api_result_data = json_decode( $api_results['result'], true );
				} else {
					$api_result_data = json_decode( $api_results['result'], true );

					if ( isset( $api_result_data['code'] ) ) {
						$error_code = $api_result_data['code'];
						$error      = $api_result_data['error'];

						if ( $error_code && $error ) {
							$message = $error;
							$error   = 1;
						} else {
							$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
							$error   = 1;
						}
					} else {
						$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
						$error   = 1;
					}
				}

				$user_id = get_current_user_id();

				// Get preselected search intents.
				$search_intents = wtai_get_user_meta( $user_id, 'wtai_keyword_search_intents', true );
				$search_intents = is_array( $search_intents ) ? array_filter( $search_intents ) : array();
				$search_intents = array_unique( $search_intents );
				$search_intents = array_values( $search_intents ); // Reset indexes.

				if ( ! $search_intents ) {
					$search_intents = WTAI_DEFAULT_SEARCH_INTENT;
				}

				$results = array(
					'api_raw_results' => $api_results,
					'api_results'     => $api_result_data,
					'search_intents'  => $search_intents,
				);
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get difficulty mapping.
	 *
	 * @param string $difficulty Difficulty level.
	 * @param int    $map_type Map type: 1 = WP to API field, 2 - API field to WP.
	 * @return string
	 */
	public function get_difficulty_mapping( $difficulty = '', $map_type = 1 ) {
		$mapping_array = wtai_get_cluster_based_pipeline_level_api_mapping();

		if ( 1 === $map_type ) {
			$difficulty = $mapping_array[ $difficulty ];
		} elseif ( 2 === $map_type ) {
			$difficulty = array_search( $difficulty, $mapping_array, true );
		}

		return $difficulty;
	}

	/**
	 * Get difficulty mapping.
	 *
	 * @param string $difficulty Difficulty level.
	 * @param int    $map_type Map type: 1 = WP to API field, 2 - API field to WP.
	 * @return string
	 */
	public function get_difficulty_trigger_action_mapping( $difficulty = '', $map_type = 1 ) {
		$mapping_array = wtai_get_trigger_action_level_api_mapping();

		if ( 1 === $map_type ) {
			$difficulty = $mapping_array[ $difficulty ];
		} elseif ( 2 === $map_type ) {
			$difficulty = array_search( $difficulty, $mapping_array, true );
		}

		return $difficulty;
	}

	/**
	 * Add ko pipeline to ajax data.
	 *
	 * @param array $post_return post return array.
	 * @return array
	 */
	public function add_ko_pipeline_return_ajax_data( $post_return = array() ) {
		if ( isset( $post_return['keyword_optimization_data'] ) ) {
			// Get keyword optimization data.
			$keyword_optimization_data = $post_return['keyword_optimization_data'];
			$record_id                 = $post_return['record_id'];
			$record_type               = $post_return['record_type'];

			// Get keyword optimization details. FROM API!.
			$ko_details = wtai_get_keyword_optimization_details( $record_id, $record_type, $keyword_optimization_data );

			$keyword_analysis_date_modified_formatted = $ko_details['keyword_analysis_date_modified_formatted'];

			$cluster_html      = wtai_get_keyword_cbp_html( $ko_details, $record_id, $record_type );
			$keyword_pool_html = wtai_get_keyword_pool_html( $ko_details, $record_id, $record_type );

			$keyword_drawer_data = array(
				'cluster_html'                             => $cluster_html,
				'keyword_pool_html'                        => $keyword_pool_html,
				'keyword_analysis_date_modified_formatted' => $keyword_analysis_date_modified_formatted,
				'ko_details'                               => $ko_details,
			);

			$post_return['keyword_drawer_data'] = $keyword_drawer_data;
		} else {
			$post_return['keyword_drawer_data'] = array();
		}

		return $post_return;
	}

	/**
	 * AJAX saving a keyword in the pool.
	 */
	public function save_pipeline_keyword() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                             = 0;
			$message                            = '';
			$error                              = 0;
			$results                            = array();
			$keyword_pool_more_data_single_html = '';

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id       = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type     = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$keyword         = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$level           = isset( $_POST['level'] ) ? sanitize_text_field( wp_unslash( $_POST['level'] ) ) : '-'; // phpcs:ignore WordPress.Security.NonceVerification
				$exist_in_pool   = isset( $_POST['existsInPool'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['existsInPool'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$pipeline_ranges = isset( $_POST['ranges'] ) ? sanitize_text_field( wp_unslash( $_POST['ranges'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$pipeline_ranges_array = array();
				if ( $pipeline_ranges ) {
					if ( function_exists( 'wp_json_decode' ) ) {
						$pipeline_ranges_array = wp_json_decode( $pipeline_ranges, true );
					} else {
						$pipeline_ranges_array = json_decode( $pipeline_ranges, true );
					}
				}

				$volume_label = __( 'Volume', 'writetext-ai' );

				$check_api = false;
				if ( $exist_in_pool ) {
					$keyword_optimization_data = wtai_get_keyword_optimization_details( $record_id, $record_type, array() );
					$keyword_pool              = $keyword_optimization_data['keyword_pool'];
					foreach ( $keyword_pool as $keyword_pool_item ) {
						if ( $keyword_pool_item['keyword'] === $keyword ) {
							$keyword_data_pool = $keyword_pool_item['keyword_data'];

							$search_volume     = $keyword_data_pool['volume'];
							$traffic_potential = $keyword_data_pool['traffic_potential'];

							if ( ! $search_volume ) {
								$search_volume = 0;
							}

							if ( ! $traffic_potential ) {
								$traffic_potential = 0;
							}

							$keyword_id = wtai_sanitize_title( $keyword );

							$keyword_data = array(
								'keyword'           => $keyword,
								'keyword_id'        => $keyword_id,
								'level'             => $keyword_data_pool['level'],
								'level_label'       => $keyword_data_pool['level_label'],
								'difficulty'        => $keyword_data_pool['difficulty'],
								'volume'            => $search_volume,
								'volume_label'      => $volume_label . ' ' . $search_volume,
								'intent'            => $keyword_data_pool['intent'],
								'intent_display'    => $keyword_data_pool['intent_display'],
								'traffic_potential' => $traffic_potential,
							);

							$keyword_pool_more_data_single_html = wtai_get_keyword_pool_more_data_single_html( $keyword_data );

							break;
						}
					}

					if ( '' === $keyword_pool_more_data_single_html ) {
						$check_api = true;
					}
				} else {
					$check_api = true;
				}

				if ( $check_api ) {
					$api_results = apply_filters( 'wtai_save_pipeline_keyword', array(), $record_id, $record_type, $keyword );

					$keyword_pool_more_data_single_html = '';
					$api_result_data                    = array();
					if ( 200 === intval( $api_results['http_header'] ) ) {
						$api_result_data = json_decode( $api_results['result'], true );

						$keyword_api_data = $api_result_data['keyword'];

						$cbp_levels = wtai_get_cluster_based_pipeline_levels();

						$difficulty        = $keyword_api_data['difficulty'];
						$keyword           = $keyword_api_data['keyword'];
						$search_volume     = $keyword_api_data['searchVolume'];
						$traffic_potential = $keyword_api_data['trafficPotential'];

						if ( ! $search_volume ) {
							$search_volume = 0;
						}

						if ( ! $traffic_potential ) {
							$traffic_potential = 0;
						}

						$level_label = $cbp_levels[ $level ];

						$level_api_key = wtai_get_keyword_actual_level( $difficulty, $pipeline_ranges_array );
						$level_key     = apply_filters( 'wtai_get_difficulty_mapping', $level_api_key, 2 );
						$level_label   = $cbp_levels[ $level_key ];

						$keyword_id = wtai_sanitize_title( $keyword );

						$keyword_data = array(
							'keyword'           => $keyword,
							'keyword_id'        => $keyword_id,
							'level'             => $level_key,
							'level_label'       => $level_label,
							'difficulty'        => $difficulty,
							'volume'            => $search_volume,
							'volume_label'      => $volume_label . ' ' . $search_volume,
							'intent'            => $keyword_api_data['intent'],
							'intent_display'    => $keyword_api_data['intentDisplay'],
							'traffic_potential' => $traffic_potential,
						);

						$keyword_pool_more_data_single_html = wtai_get_keyword_pool_more_data_single_html( $keyword_data );
					} elseif ( isset( $api_results['result'] ) ) {
						$api_result_data = json_decode( $api_results['result'], true );

						$message = $api_result_data['error'];

						if ( ! $message ) {
							$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
						}

						$error = 1;
					} else {
						$message         = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
						$api_result_data = array();

						$error = 1;
					}
				}

				$keyword_pool_html = '';
				$ko_details        = array();
				if ( ! $error ) {
					// Get latest keyword optimization data.
					$ko_details = wtai_get_keyword_optimization_details( $record_id, $record_type, array() );

					$keyword_pool_html = wtai_get_keyword_pool_html( $ko_details, $record_id, $record_type );
				}

				$access = 1;

				$results = array(
					'api_results'                        => $api_results,
					'api_result_data'                    => $api_result_data,
					'keyword_pool_more_data_single_html' => $keyword_pool_more_data_single_html,
					'keyword_data'                       => $keyword_data,
					'keyword_pool_html'                  => $keyword_pool_html,
					'ko_details'                         => $ko_details,
					'check_api'                          => $check_api,
				);

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX uploading of keyword featured image for analysis.
	 */
	public function upload_keyword_image() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = 0;
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$image_id    = isset( $_POST['image_id'] ) ? sanitize_text_field( wp_unslash( $_POST['image_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$image_api_data = array();
				$image_uploaded = 0;
				$error_process  = array();
				$error_images   = array();
				$error_message  = '';
				if ( $image_id ) {
					// Process and upload image before sending to keyword optimization.
					$image_api_data = wtai_get_image_for_api_generation( $record_id, $image_id, 0, false, $record_type );

					if ( $image_api_data && isset( $image_api_data['url'] ) ) {
						$image_uploaded = 1;
					} else {
						$message = __( 'Failed uploading image.', 'writetext-ai' ); // Placeholder text.
						$error   = 1;

						$image_error_message = '';
						if ( isset( $image_api_data['error'] ) ) {
							$image_url      = wp_get_attachment_url( $image_id );
							$image_filename = basename( $image_url );

							$error_process[] = array(
								'image_id'       => $image_id,
								'image_url'      => $image_url,
								'image_filename' => $image_filename,
							);

							$error_images[] = $image_filename;

							$image_error_message = $image_api_data['error'];
						}

						if ( $error_images ) {
							ob_start();
							?>
							<div class="wtai-error-header-wrap" >
								<div class="wtai-error-header" >
									<?php echo wp_kses_post( __( 'Some images could not be processed:', 'writetext-ai' ) ); ?>
								</div>
								<div class="wtai-error-description">
									<?php
									echo wp_kses_post( __( 'You can proceed with Keyword analysis without the invalid product image being taken into consideration, or cancel and upload a different image to try again.', 'writetext-ai' ) );
									?>
								</div>
							</div>

							<?php if ( $image_error_message ) { ?>
								<div class="wtai-error-thumbnail-header-wrap" >
									<?php echo wp_kses_post( $image_error_message ); ?>
								</div>
							<?php } ?>

							<div class="wtai-error-thumbnail-wrap" >
								<div class="wtai-error-thumbnail-item" >
									<?php
									foreach ( $error_process as $alt_image_data ) {
										$alt_image_id       = $alt_image_data['image_id'];
										$gallery_image_data = wp_get_attachment_image_src( $alt_image_id, 'thumbnail' );
										$product_thumbnail  = $gallery_image_data[0];
										$image_url          = $alt_image_data['image_url'];
										$image_filename     = $alt_image_data['image_filename'];
										?>
										<div class="wtai-error-thumbnail" data-image-id="<?php echo esc_attr( $alt_image_id ); ?>" >
											<a href="<?php echo esc_url( $image_url ); ?>" target="_blank" ><img src="<?php echo esc_attr( $product_thumbnail ); ?>" title="<?php echo esc_attr( $image_filename ); ?>" /></a>
										</div>
										<?php
									}
									?>
								</div>
							</div>
							<?php
							$error_message = ob_get_clean();
						}
					}
				} else {
					$message = __( 'No image id.', 'writetext-ai' ); // Placeholder text.
					$error   = 1;
				}

				$access = 1;

				$results = array(
					'image_api_data' => $image_api_data,
					'image_uploaded' => $image_uploaded,
				);

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message'       => $message,
				'access'        => $access,
				'error'         => $error,
				'error_message' => $error_message,
				'results'       => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX for deleting keyword in the pipeline.
	 */
	public function delete_keyword_pipeline() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                        = 0;
			$message                       = '';
			$error                         = 0;
			$results                       = array();
			$empty_custom_pipeline_cluster = array();
			$ko_grid_data_output           = array();
			$ko_grid_data_api_results      = array();
			$ko_grid_data_array            = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id           = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type         = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$pipeline_id         = isset( $_POST['pipeline_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pipeline_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$cbp_last_item_index = isset( $_POST['cbp_last_item_index'] ) ? sanitize_text_field( wp_unslash( $_POST['cbp_last_item_index'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$delete_api_data               = array();
				$pipeline_deleted              = 0;
				$available_clusters_to_restore = 0;
				if ( $pipeline_id ) {
					// Process and upload image before sending to keyword optimization.
					$delete_api_results = apply_filters( 'wtai_delete_keyword_pipeline', array(), $record_id, $record_type, $pipeline_id );

					if ( 200 === intval( $delete_api_results['http_header'] ) ) {
						$delete_api_data = json_decode( $delete_api_results['result'], true );

						if ( intval( $delete_api_data['availableClustersToRestore'] ) > 0 ) {
							$available_clusters_to_restore = $delete_api_data['availableClustersToRestore'];
						}

						++$cbp_last_item_index;

						$empty_custom_pipeline_cluster = apply_filters( 'wtai_build_empty_custom_pipeline_cluster', array(), $record_id, $record_type, $cbp_last_item_index, $available_clusters_to_restore );
					}
				} else {
					$message = __( 'No pipeline id provided.', 'writetext-ai' ); // Placeholder text.
					$error   = 1;
				}

				$record_ids_array = array( $record_id );
				// Get traffic potential and target keywords.
				$ko_grid_data_output = wtai_get_ko_grid_data( $record_type, $record_ids_array, array() );

				$ko_grid_data_api_results = $ko_grid_data_output['ko_grid_data_api_results'];
				$ko_grid_data_array       = $ko_grid_data_output['ko_grid_data_array'];

				// Get currently optimizing keywords.
				$currently_optimizing_keywords = $this->get_currently_optimizing_keywords_from_api( $record_id, $record_type );

				$access = 1;

				$results = array(
					'delete_api_data'               => $delete_api_data,
					'available_clusters_to_restore' => $available_clusters_to_restore,
					'empty_custom_pipeline_cluster' => $empty_custom_pipeline_cluster,
					'currently_optimizing_keywords' => $currently_optimizing_keywords,
				);

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message'                  => $message,
				'access'                   => $access,
				'error'                    => $error,
				'results'                  => $results,
				'ko_grid_data_api_results' => $ko_grid_data_api_results,
				'ko_grid_data_array'       => $ko_grid_data_array,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX for restoring keyword pipeline.
	 */
	public function restore_keyword_pipeline() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                   = 0;
			$message                  = '';
			$error                    = 0;
			$results                  = array();
			$ko_grid_data_output      = array();
			$ko_grid_data_api_results = array();
			$ko_grid_data_array       = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id           = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type         = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$cbp_last_item_index = isset( $_POST['cbp_last_item_index'] ) ? sanitize_text_field( wp_unslash( $_POST['cbp_last_item_index'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$pipeline_ranges     = isset( $_POST['ranges'] ) ? sanitize_text_field( wp_unslash( $_POST['ranges'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$pipeline_ranges_array = array();
				if ( $pipeline_ranges ) {
					if ( function_exists( 'wp_json_decode' ) ) {
						$pipeline_ranges_array = wp_json_decode( $pipeline_ranges, true );
					} else {
						$pipeline_ranges_array = json_decode( $pipeline_ranges, true );
					}
				}

				$record_id           = intval( $record_id );
				$cbp_last_item_index = intval( $cbp_last_item_index );

				$restore_api_data                = array();
				$restored_pipeline               = 0;
				$available_clusters_to_restore   = 0;
				$cbp_cluster_header_html         = '';
				$cbp_cluster_footer_html         = '';
				$cbp_cluster_trigger_action_html = '';
				$cbp_cluster_more_data_html      = '';
				$cbp_cluster_content_html_array  = array();
				$all_pipeline_keywords           = array();
				$empty_custom_pipeline_cluster   = array();

				$state_labels = wtai_keyword_pipeline_state_api_mapping();

				// Process and upload image before sending to keyword optimization.
				$restore_api_results = apply_filters( 'wtai_restore_keyword_pipeline', array(), $record_id, $record_type );

				$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

				if ( 200 === intval( $restore_api_results['http_header'] ) ) {
					$restore_api_data = json_decode( $restore_api_results['result'], true );

					if ( intval( $restore_api_data['availableClustersToRestore'] ) > 0 ) {
						$available_clusters_to_restore = $restore_api_data['availableClustersToRestore'];
					}

					$pipeline_data = $restore_api_data['pipeline'];
					if ( $pipeline_data ) {
						$cluster_index_id = uniqid();

						$cbp_levels              = wtai_get_cluster_based_pipeline_levels();
						$cbp_levels_reversed     = array_reverse( $cbp_levels, true );
						$cbp_level_keys          = array_keys( $cbp_levels );
						$cbp_level_reversed_keys = array_keys( $cbp_levels_reversed );

						$intents               = wtai_get_search_intents();
						$trigger_short_actions = wtai_keyword_trigger_actions_short_options();

						$topic_name        = $pipeline_data['name'];
						$is_locked         = 0; // No data for this yet.
						$pipeline_id       = $pipeline_data['id'];
						$autogenerated     = $pipeline_data['autogenerated'];
						$pipeline_keywords = $pipeline_data['keywords'];
						$pipeline_triggers = $pipeline_data['triggers'];

						$api_current_level = isset( $pipeline_data['currentLevel'] ) ? $pipeline_data['currentLevel'] : 'low';
						$api_current_state = isset( $pipeline_data['currentState'] ) ? $pipeline_data['currentState'] : '';
						$current_level_key = apply_filters( 'wtai_get_difficulty_mapping', $api_current_level, 2 );

						$cbp_top_actions_class = '';
						if ( 1 === intval( $is_locked ) ) {
							$cbp_top_actions_class = ' wtai-cbp-cluster-main-actions-wrap-locked ';
						}

						$cbp_keywords         = array();
						$optimized            = 0;
						$last_optimized_state = 0;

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
							$traffic_potential = $pk_data['trafficPotential'];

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
							$actual_level_api_key = wtai_get_keyword_actual_level( $difficulty, $pipeline_ranges_array );
							$actual_level_key     = apply_filters( 'wtai_get_difficulty_mapping', $actual_level_api_key, 2 );
							$actual_level_label   = $cbp_levels[ $actual_level_key ];

							$current_state_label = '';
							if ( $is_active ) {
								$current_state_label = $state_labels[ $api_current_state ];
							}

							$cbp_keywords[ $level_key ] = array(
								'pipeline_id'          => $pipeline_id,
								'level'                => $level_key,
								'level_label'          => $level,
								'cluster_no'           => $cluster_index_id,
								'cluster_index_id'     => $cluster_index_id,
								'keyword'              => $keyword,
								'trigger_action'       => $trigger_action,
								'trigger_action_label' => $trigger_action_label,
								'trigger_action_value' => $trigger_action_api_value,
								'trigger_action_ranking_position_value' => $trigger_action_ranking_position_value,
								'trigger_action_days_value' => $trigger_action_days_value,
								'trigger_action_text_types' => $trigger_action_text_types,
								'trigger_automatic_text_action' => $trigger_automatic_text_action,
								'trigger_action_data'  => $trigger_action_data,
								'has_next_level'       => true,
								'actual_level'         => $actual_level_api_key,
								'actual_level_label'   => $actual_level_label,
								'current_state'        => $api_current_state,
								'current_state_label'  => $current_state_label,
								'current_level_key'    => $current_level_key,
								'keyword_data'         => array(
									'keyword'            => $keyword,
									'level'              => $level_key,
									'volume'             => $search_volume,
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
										'keyword'          => '',
										'level'            => $level_key,
										'volume'           => 0,
										'is_skipped_keyword' => 1,
										'skipped_levels'   => 0,
										'is_active'        => 0,
										'optimized'        => 0,
										'optimization_state' => '',
										'status'           => '',
										'position'         => 0,
										'position_display' => '',
										'plus_minus'       => 0,
										'intent'           => '',
										'intent_display'   => '',
										'traffic_potential' => 0,
										'serp_items'       => array(),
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

						$cbp_data = array(
							'topic'             => $topic_name,
							'locked'            => $is_locked,
							'keywords'          => $cbp_keywords,
							'cluster_index_id'  => $cluster_index_id,
							'autogenerated'     => $autogenerated,
							'current_level_key' => $current_level_key,
							'pipeline_id'       => $pipeline_id,
						);

						// Build footer HTML.
						if ( 1 === intval( $is_locked ) ) {
							$cbp_lock_icon_class = ' wtai-cbp-lock-ico-locked ';
							$cbp_lock_btn_class  = ' wtai-cbp-lock-btn-locked ';
						} else {
							$cbp_lock_icon_class = ' wtai-cbp-lock-ico-unlocked ';
							$cbp_lock_btn_class  = ' wtai-cbp-lock-btn-unlocked ';
						}

						// Build header HTML.
						// Display custom header cluster template.
						$cbp_header_template_data = array(
							'cluster_index_id'      => $cluster_index_id,
							'topic_name'            => $topic_name,
							'pipeline_id'           => $pipeline_id,
							'cbp_top_actions_class' => $cbp_top_actions_class,
							'cbp_lock_btn_class'    => $cbp_lock_btn_class,
							'cbp_lock_icon_class'   => $cbp_lock_icon_class,
							'cbp_data'              => $cbp_data,
						);

						ob_start();
						echo '<div class="wtai-cbp-flex-row wtai-cbp-flex-row-header wtai-keyword-pipeline-cbp-custom-list-header-wrap" >';
						do_action( 'wtai_keyword_cbp_cluster_header_template', $cbp_header_template_data );
						echo '</div>';
						$cbp_cluster_header_html = ob_get_clean();

						// Display custom footer cluster template.
						$cbp_footer_template_data = array(
							'cluster_index_id'      => $cluster_index_id,
							'pipeline_id'           => $pipeline_id,
							'cbp_top_actions_class' => $cbp_top_actions_class,
							'cbp_lock_btn_class'    => $cbp_lock_btn_class,
							'cbp_lock_icon_class'   => $cbp_lock_icon_class,
						);

						ob_start();
						echo '<div class="wtai-cbp-flex-row wtai-cbp-flex-row-footer" >';
						do_action( 'wtai_keyword_cbp_cluster_footer_template', $cbp_footer_template_data );
						echo '</div>';
						$cbp_cluster_footer_html = ob_get_clean();

						// Build Content HTML.
						$cbp_more_info_array      = array();
						$cbp_trigger_action_array = array();
						foreach ( $cbp_levels as $cbp_level_key => $cbp_level_value ) {
							$cbp_item_index = uniqid();

							$cbp_level_keyword = isset( $cbp_keywords[ $cbp_level_key ]['keyword'] ) ? $cbp_keywords[ $cbp_level_key ]['keyword'] : '';

							$cbp_keyword_class     = '';
							$wrapper_cluster_class = '';

							$cbp_pipeline_id          = $cbp_keywords[ $cbp_level_key ]['pipeline_id'];
							$cbp_trigger_action       = $cbp_keywords[ $cbp_level_key ]['trigger_action'];
							$cbp_trigger_action_label = $cbp_keywords[ $cbp_level_key ]['trigger_action_label'];
							$cbp_keyword_data         = $cbp_keywords[ $cbp_level_key ]['keyword_data'];

							$cbp_keyword_volume     = $cbp_keyword_data['volume'];
							$cbp_is_active          = $cbp_keyword_data['is_active'];
							$cbp_plus_minus         = $cbp_keyword_data['plus_minus'];
							$cbp_optimization_state = $cbp_keyword_data['optimization_state'];
							$cbp_optimized          = $cbp_keyword_data['optimized'];
							$cbp_is_skipped_keyword = $cbp_keyword_data['is_skipped_keyword'];
							$skipped_levels         = $cbp_keyword_data['skipped_levels'];
							$has_next_level         = $cbp_keywords[ $cbp_level_key ]['has_next_level'];

							if ( ! $has_next_level ) {
								$wrapper_cluster_class .= ' wtai-cbp-flex-cell-cluster-no-next-level ';
							}

							if ( 1 === intval( $cbp_is_active ) ) {
								$cbp_keyword_class .= ' wtai-cbp-keyword-active ';
							} elseif ( 1 === intval( $cbp_optimized ) ) {
								$cbp_keyword_class     .= ' wtai-cbp-keyword-optimized ';
								$wrapper_cluster_class .= ' wtai-cbp-flex-cell-cluster-optimized ';
							}

							if ( 'high' !== $cbp_level_key ) {
								$cbp_keyword_class .= ' wtai-cbp-has-arrow ';
							}

							if ( 1 === intval( $cbp_is_skipped_keyword ) ) {
								$cbp_keyword_class .= ' wtai-cbp-keyword-skipped ';
							}

							$cbp_keyword_class .= ' wtai-cbp-keyword-skipped-levels-' . $skipped_levels . ' ';

							// Add trigger actions in the trigger action array.
							if ( 'high' !== $cbp_level_key ) {
								$cbp_trigger_action_array[] = array(
									'record_id'   => $record_id,
									'record_type' => $record_type,
									'cbp_data'    => $cbp_keywords[ $cbp_level_key ],
									'index'       => $cbp_item_index,
								);
							}

							// Add CBP see more data.
							$cbp_more_info_array[] = array(
								'record_id'   => $record_id,
								'record_type' => $record_type,
								'cbp_data'    => $cbp_keywords[ $cbp_level_key ],
								'index'       => $cbp_item_index,
							);

							// Display custom content cluster template.
							$cbp_content_template_data = array(
								'record_id'              => $record_id,
								'record_type'            => $record_type,
								'cbp_level_key'          => $cbp_level_key,
								'cluster_index_id'       => $cluster_index_id,
								'wrapper_cluster_class'  => $wrapper_cluster_class,
								'cbp_optimization_state' => $cbp_optimization_state,
								'cbp_pipeline_id'        => $cbp_pipeline_id,
								'cbp_keyword_class'      => $cbp_keyword_class,
								'cbp_item_index'         => $cbp_item_index,
								'cbp_level_keyword'      => $cbp_level_keyword,
								'cbp_plus_minus'         => $cbp_plus_minus,
								'cbp_level_value'        => $cbp_level_value,
								'cbp_keyword_volume'     => $cbp_keyword_volume,
								'max_keyword_character_length' => $max_keyword_character_length,
								'global_rule_fields'     => $global_rule_fields,
								'cbp_keywords'           => $cbp_keywords,
								'all_pipeline_keywords'  => $all_pipeline_keywords,
							);

							$flex_row_class = ' wtai-cbp-flex-row-non-sortable ';
							if ( '' !== $cbp_level_keyword && 1 !== intval( $cbp_optimized ) ) {
								$flex_row_class = ' wtai-cbp-flex-row-sortable ';
							}

							ob_start();
							echo '<div class="wtai-cbp-flex-row ' . esc_attr( $flex_row_class ) . ' wtai-cbp-flex-row-' . esc_attr( $cbp_level_key ) . '" data-level="' . esc_attr( $cbp_level_key ) . '" >';
							do_action( 'wtai_keyword_cbp_cluster_content_template', $cbp_content_template_data );
							echo '</div>';
							$cbp_cluster_content_html_array[ $cbp_level_key ] = ob_get_clean();
						}

						ob_start();
						foreach ( $cbp_more_info_array as $cbp_hover_data ) {
							do_action( 'wtai_keyword_pipeline_cbp_more_data', $cbp_hover_data['record_id'], $cbp_hover_data['record_type'], $cbp_hover_data['cbp_data'], $cbp_hover_data['index'] );
						}
						$cbp_cluster_more_data_html = ob_get_clean();

						ob_start();
						foreach ( $cbp_trigger_action_array as $cbp_hover_data ) {
							do_action( 'wtai_keyword_pipeline_cbp_trigger_action_options', $cbp_hover_data['record_id'], $cbp_hover_data['record_type'], $cbp_hover_data['cbp_data'], $cbp_hover_data['index'] );
						}
						$cbp_cluster_trigger_action_html = ob_get_clean();

						++$cbp_last_item_index;
						$empty_custom_pipeline_cluster = apply_filters( 'wtai_build_empty_custom_pipeline_cluster', array(), $record_id, $record_type, $cbp_last_item_index, $available_clusters_to_restore );

						$has_result = 1;

					}
				} elseif ( 400 === intval( $restore_api_results['http_header'] ) ) {
					$error            = 1;
					$restore_api_data = json_decode( $restore_api_results['result'], true );

					if ( isset( $restore_api_data['error'] ) ) {
						$message = $restore_api_data['error'];
					}
				} else {
					$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
				}

				$record_ids_array = array( $record_id );
				// Get traffic potential and target keywords.
				$ko_grid_data_output = wtai_get_ko_grid_data( $record_type, $record_ids_array, array() );

				$ko_grid_data_api_results = $ko_grid_data_output['ko_grid_data_api_results'];
				$ko_grid_data_array       = $ko_grid_data_output['ko_grid_data_array'];

				// Get currently optimizing keywords.
				$currently_optimizing_keywords = $this->get_currently_optimizing_keywords_from_api( $record_id, $record_type );

				$access = 1;

				$results = array(
					'restore_api_results'           => $restore_api_results,
					'restore_api_data'              => $restore_api_data,
					'available_clusters_to_restore' => $available_clusters_to_restore,
					'header_html'                   => $cbp_cluster_header_html,
					'footer_html'                   => $cbp_cluster_footer_html,
					'more_data_html'                => $cbp_cluster_more_data_html,
					'trigger_action_html'           => $cbp_cluster_trigger_action_html,
					'content_html_array'            => $cbp_cluster_content_html_array,
					'has_result'                    => $has_result,
					'cbp_item_index'                => $cbp_item_index,
					'cbp_keywords'                  => $cbp_keywords,
					'cluster_index_id'              => $cluster_index_id,
					'currently_optimizing_keywords' => $currently_optimizing_keywords,
					'empty_custom_pipeline_cluster' => $empty_custom_pipeline_cluster,
				);

			} else {
				$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
			}

			$output = array(
				'message'                  => $message,
				'access'                   => $access,
				'error'                    => $error,
				'results'                  => $results,
				'ko_grid_data_api_results' => $ko_grid_data_api_results,
				'ko_grid_data_array'       => $ko_grid_data_array,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Delete confirmation popup template.
	 */
	public function delete_confirmation_popup_template() {
		include WTAI_ABSPATH . 'templates/admin/metabox/keyword-pipeline/delete-confirmation.php';
	}

	/**
	 * AJAX lock and unlock keyword in the pipeline.
	 */
	public function lock_or_unlock_keyword_pipeline() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = 0;
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$pipeline_id = isset( $_POST['pipeline_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pipeline_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$lock_action = isset( $_POST['lock_action'] ) ? sanitize_text_field( wp_unslash( $_POST['lock_action'] ) ) : 'unlock'; // phpcs:ignore WordPress.Security.NonceVerification

				$api_data = array();

				// Lock or unlock pipeline.
				if ( 'lock' === $lock_action ) {
					$api_results = apply_filters( 'wtai_lock_keyword_pipeline', array(), $record_id, $record_type, $pipeline_id );
				} else {
					$api_results = apply_filters( 'wtai_unlock_keyword_pipeline', array(), $record_id, $record_type, $pipeline_id );
				}

				if ( 200 === intval( $api_results['http_header'] ) ) {
					$api_data = json_decode( $api_results['result'], true );
				} else {
					$error   = 1;
					$message = WTAI_GENERAL_ERROR_MESSAGE;
				}

				$access = 1;

				$results = array(
					'api_data'    => $api_data,
					'api_results' => $api_results,
				);

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX save automatically generate after keyword optimization user preference.
	 */
	public function save_automatically_generate_after_ko_user_preference() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = 0;
			$updated = 0;
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$is_checked  = isset( $_POST['is_checked'] ) ? sanitize_text_field( wp_unslash( $_POST['is_checked'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				$updated = wtai_update_automatically_generate_after_ko_user_preference( $is_checked );

				$access = 1;

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'updated' => $updated,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get trigger_action mapping.
	 *
	 * @param string $trigger_action Trigger action level.
	 * @param int    $map_type Map type: 1 = WP to API field, 2 - API field to WP.
	 * @return string
	 */
	public function get_trigger_action_mapping( $trigger_action = '', $map_type = 1 ) {
		$mapping_array = wtai_get_trigger_action_api_mapping();

		if ( 1 === $map_type ) {
			$trigger_action = $mapping_array[ $trigger_action ];
		} elseif ( 2 === $map_type ) {
			$trigger_action = array_search( $trigger_action, $mapping_array, true );
		}

		return $trigger_action;
	}

	/**
	 * Get automatic text optimization mapping.
	 *
	 * @param string $automatic_text_optimization Automatic text optimization level.
	 * @param int    $map_type Map type: 1 = WP to API field, 2 - API field to WP.
	 * @return string
	 */
	public function get_automatic_text_optimization_mapping( $automatic_text_optimization = '', $map_type = 1 ) {
		$mapping_array = wtai_get_automatic_text_optimization_api_mapping();

		if ( 1 === $map_type ) {
			$automatic_text_optimization = $mapping_array[ $automatic_text_optimization ];
		} elseif ( 2 === $map_type ) {
			$automatic_text_optimization = array_search( $automatic_text_optimization, $mapping_array, true );
		}

		return $automatic_text_optimization;
	}

	/**
	 * AJAX refresh now keyword pipeline.
	 */
	public function refresh_now_keyword_pipeline() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                 = 0;
			$message                = '';
			$error                  = 0;
			$updated                = 0;
			$results                = array();
			$is_premium             = '';
			$available_credit_count = '';
			$available_credit_label = '';

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				$api_results               = apply_filters( 'wtai_create_new_keyword_snapshot', array(), $record_id, $record_type );
				$api_data                  = array();
				$ko_details                = array();
				$keyword_optimization_data = array();
				$snapshot_api_result_data  = array();
				$snapshot_time_data        = array();
				$cluster_html              = '';
				$keyword_pool_html         = '';
				$snapshot_id               = '';
				$snapshots_times           = array();
				$reload_data               = 0;
				if ( 200 === intval( $api_results['http_header'] ) ) {
					$api_data = json_decode( $api_results['result'], true );

					// Get snapshot data.
					$snapshot_id   = $api_data['snapshot']['id'];
					$snapshot_date = $api_data['snapshot']['date'];

					$snapshot_api_results = apply_filters( 'wtai_get_keyword_snapshot', array(), $record_id, $record_type, $snapshot_id );
					if ( 200 === intval( $snapshot_api_results['http_header'] ) ) {
						$snapshot_api_result_data = json_decode( $snapshot_api_results['result'], true );

						if ( isset( $snapshot_api_result_data['data'] ) ) {
							$keyword_optimization_data = wtai_get_parsed_keyword_optimization_data( $record_id, $record_type, $snapshot_api_result_data['data'], $snapshot_api_results );

							$ko_details = wtai_get_keyword_optimization_details( $record_id, $record_type, $keyword_optimization_data );

							$cluster_html      = wtai_get_keyword_cbp_html( $ko_details, $record_id, $record_type );
							$keyword_pool_html = wtai_get_keyword_pool_html( $ko_details, $record_id, $record_type );

							// Create snapshot time data.
							$timezone = wtai_get_wordpress_timezone_offset();

							/* translators: %1$s date %2$s time */
							$date_string = __( '%1$s at %2$s', 'writetext-ai' );
							$date_format = get_option( 'date_format' );
							$time_format = get_option( 'time_format' );

							$snapshot_date_formatted = sprintf(
								$date_string,
								date_i18n( $date_format, strtotime( $snapshot_date ) ),
								date_i18n( $time_format, strtotime( $snapshot_date ) )
							);

							$snapshot_date_only = date_i18n( 'Y-m-d', strtotime( $snapshot_date ) );
							$snapshot_time_only = date_i18n( 'H:i', strtotime( $snapshot_date ) );

							$snapshot_time_formatted = date_i18n( $time_format, strtotime( $snapshot_date ) );

							$snapshot_full_time_formatted = $snapshot_date_formatted;

							$snapshot_time_data = array(
								'date_raw'            => $snapshot_date,
								'date_formatted'      => $snapshot_date_formatted,
								'date_only'           => $snapshot_date_only,
								'time_only'           => $snapshot_time_only,
								'time_with_tz'        => $snapshot_time_formatted,
								'id'                  => $snapshot_id,
								'tz'                  => $timezone,
								'full_time_formatted' => $snapshot_full_time_formatted,
							);

							$snapshots_times = $ko_details['snapshots_times'];
							if ( $snapshots_times ) {
								foreach ( $snapshots_times as &$snapshot_time ) {
									if ( $snapshot_time['date'] === $snapshot_date_only ) {
										array_unshift( $snapshot_time['times'], $snapshot_date_only . ' ' . $snapshot_time_only . '|' . $snapshot_id );
									}
								}
							} else {
								$snapshots_times[] = array(
									'date'          => $snapshot_date_only,
									'dateFormatted' => $snapshot_date_formatted,
									'times'         => array( $snapshot_date_only . ' ' . $snapshot_time_only . '|' . $snapshot_id ),
									'isOpen'        => false,
								);
							}
						}
					}

					$reload_data = 1;
				} elseif ( 400 === intval( $api_results['http_header'] ) ) {
					$api_result_data = json_decode( $api_results['result'], true );

					if ( isset( $api_result_data['error'] ) ) {
						$message = $api_result_data['error'];
					} else {
						$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
					}

					$error = 1;
				} else {
					$error   = 1;
					$message = WTAI_GENERAL_ERROR_MESSAGE;
				}

				$access = 1;

				$results = array(
					'api_data'                  => $api_data,
					'api_results'               => $api_results,
					'snapshot_api_results'      => $snapshot_api_results,
					'snapshot_api_result_data'  => $snapshot_api_result_data,
					'keyword_optimization_data' => $keyword_optimization_data,
					'ko_details'                => $ko_details,
					'cluster_html'              => $cluster_html,
					'keyword_pool_html'         => $keyword_pool_html,
					'snapshot_time_data'        => $snapshot_time_data,
					'snapshot_id'               => $snapshot_id,
					'snapshots_times'           => $snapshots_times,
					'reload_data'               => $reload_data,
				);

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$account_credit_details = wtai_get_account_credit_details( true );
			$is_premium             = $account_credit_details['is_premium'];
			$available_credit_count = $credit_account_details['available_credits'];
			$available_credit_label = wtai_get_available_credit_label( $available_credit_count );

			$output = array(
				'message'                => $message,
				'access'                 => $access,
				'error'                  => $error,
				'results'                => $results,
				'available_credit_label' => $available_credit_label,
				'is_premium'             => $is_premium,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * AJAX keyword trigger actions.
	 */
	public function apply_keyword_trigger_actions() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = 0;
			$updated = 0;
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id        = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type      = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$pipeline_id      = isset( $_POST['pipeline_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pipeline_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$level            = isset( $_POST['level'] ) ? sanitize_text_field( wp_unslash( $_POST['level'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$type             = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$cluster          = isset( $_POST['cluster'] ) ? sanitize_text_field( wp_unslash( $_POST['cluster'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$trigger_action   = isset( $_POST['trigger_action'] ) ? sanitize_text_field( wp_unslash( $_POST['trigger_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$automatic_action = isset( $_POST['automatic_action'] ) ? sanitize_text_field( wp_unslash( $_POST['automatic_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$ranking_position = isset( $_POST['ranking_position'] ) ? sanitize_text_field( wp_unslash( $_POST['ranking_position'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$days             = isset( $_POST['days'] ) ? sanitize_text_field( wp_unslash( $_POST['days'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				$rewrite_fields   = isset( $_POST['rewrite_fields'] ) ? sanitize_text_field( wp_unslash( $_POST['rewrite_fields'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$rewrite_fields_array = explode( ',', $rewrite_fields );

				// Get trigger action api value.
				$trigger_action_value_api = apply_filters( 'wtai_get_trigger_action_mapping', $trigger_action, 1 );

				// Get automatic action api value.
				$automatic_action_value_api = apply_filters( 'wtai_get_automatic_text_optimization_mapping', $automatic_action, 1 );

				// Get text types.
				$text_types = array();
				foreach ( $rewrite_fields_array as $ko_text_type ) {
					$text_types[] = strtolower( apply_filters( 'wtai_field_conversion', $ko_text_type, $record_type ) );
				}

				$text_types = array_filter( $text_types );

				// Get trigger action label.
				$trigger_mini_labels = wtai_keyword_trigger_actions_mini_labels();

				$trigger_action_label = $trigger_mini_labels[ $trigger_action ];

				if ( 'days' === $trigger_action ) {
					$trigger_action_label = sprintf( $trigger_action_label, $days );
				} elseif ( 'ranking_position' === $trigger_action ) {
					$trigger_action_label = __( 'When page is ranking', 'writetext-ai' );
				}

				// Get all trigger action levels.
				$all_trigger_action_levels = wtai_get_trigger_action_levels();

				// Save trigger action options.
				if ( 'all' === $type ) {
					$triggers_parsed = array();

					// Set trigger action data.
					foreach ( $all_trigger_action_levels as $trigger_action_level_key => $trigger_action_level_value ) {
						$level_key_api    = apply_filters( 'wtai_get_difficulty_trigger_action_mapping', $trigger_action_level_key, 1 );
						$option_value_api = $trigger_action_value_api;

						$option_item_value = 0;
						if ( 'days' === $trigger_action ) {
							$option_item_value = $days;
						} elseif ( 'ranking_position' === $trigger_action ) {
							$option_item_value = $ranking_position;
						}

						$triggers_parsed[ $level_key_api ] = array(
							'option'    => $option_value_api,
							'value'     => $option_item_value,
							'action'    => $automatic_action_value_api,
							'textTypes' => $text_types,
						);
					}

					// Apply trigger action for all the clussters for this record.
					$api_results = apply_filters( 'wtai_save_optimization_pipeline_triggers', array(), $record_id, $record_type, $triggers_parsed );
					if ( 200 === intval( $api_results['http_header'] ) ) {
						$api_data = json_decode( $api_results['result'], true );
					} else {
						$error   = 1;
						$message = WTAI_GENERAL_ERROR_MESSAGE;
					}
				} elseif ( 'pipeline' === $type ) {
					$triggers_parsed = array();

					// Set trigger action data.
					foreach ( $all_trigger_action_levels as $trigger_action_level_key => $trigger_action_level_value ) {
						$level_key_api    = apply_filters( 'wtai_get_difficulty_trigger_action_mapping', $trigger_action_level_key, 1 );
						$option_value_api = $trigger_action_value_api;

						$option_item_value = 0;
						if ( 'days' === $trigger_action ) {
							$option_item_value = $days;
						} elseif ( 'ranking_position' === $trigger_action ) {
							$option_item_value = $ranking_position;
						}

						$triggers_parsed[ $level_key_api ] = array(
							'option'    => $option_value_api,
							'value'     => $option_item_value,
							'action'    => $automatic_action_value_api,
							'textTypes' => $text_types,
						);
					}

					// Apply trigger action for all the clussters for this record.
					$api_results = apply_filters( 'wtai_save_optimization_pipeline_cbp_triggers', array(), $record_id, $record_type, $pipeline_id, $triggers_parsed );
					if ( 200 === intval( $api_results['http_header'] ) ) {
						$api_data = json_decode( $api_results['result'], true );
					} else {
						$error   = 1;
						$message = WTAI_GENERAL_ERROR_MESSAGE;
					}
				} elseif ( 'keyword' === $type ) {
					$trigger_action_level_code = wtai_get_trigger_action_level_code( $level );

					$triggers_parsed = array();

					// Set trigger action data.
					foreach ( $all_trigger_action_levels as $trigger_action_level_key => $trigger_action_level_value ) {
						if ( $trigger_action_level_code === $trigger_action_level_key ) {
							$level_key_api    = apply_filters( 'wtai_get_difficulty_trigger_action_mapping', $trigger_action_level_key, 1 );
							$option_value_api = $trigger_action_value_api;

							$option_item_value = 0;
							if ( 'days' === $trigger_action ) {
								$option_item_value = $days;
							} elseif ( 'ranking_position' === $trigger_action ) {
								$option_item_value = $ranking_position;
							}

							$triggers_parsed[ $level_key_api ] = array(
								'option'    => $option_value_api,
								'value'     => $option_item_value,
								'action'    => $automatic_action_value_api,
								'textTypes' => $text_types,
							);
						}
					}

					// Save trigger action for the keyword.
					if ( $triggers_parsed ) {
						// Apply trigger action for all the clussters for this record.
						$api_results = apply_filters( 'wtai_save_optimization_pipeline_cbp_triggers', array(), $record_id, $record_type, $pipeline_id, $triggers_parsed );
						if ( 200 === intval( $api_results['http_header'] ) ) {
							$api_data = json_decode( $api_results['result'], true );
						} else {
							$error   = 1;
							$message = WTAI_GENERAL_ERROR_MESSAGE;
						}
					}
				} elseif ( 'difficulty' === $type ) {
					$trigger_action_level_code = wtai_get_trigger_action_level_code( $level );

					$triggers_parsed = array();

					// Set trigger action data.
					foreach ( $all_trigger_action_levels as $trigger_action_level_key => $trigger_action_level_value ) {
						if ( $trigger_action_level_code === $trigger_action_level_key ) {
							$level_key_api    = apply_filters( 'wtai_get_difficulty_trigger_action_mapping', $trigger_action_level_key, 1 );
							$option_value_api = $trigger_action_value_api;

							$option_item_value = 0;
							if ( 'days' === $trigger_action ) {
								$option_item_value = $days;
							} elseif ( 'ranking_position' === $trigger_action ) {
								$option_item_value = $ranking_position;
							}

							$triggers_parsed[ $level_key_api ] = array(
								'option'    => $option_value_api,
								'value'     => $option_item_value,
								'action'    => $automatic_action_value_api,
								'textTypes' => $text_types,
							);
						}
					}

					// Save trigger action for the keyword.
					if ( $triggers_parsed ) {
						// Apply trigger action for all the clussters for this record.
						$api_results = apply_filters( 'wtai_save_optimization_pipeline_triggers', array(), $record_id, $record_type, $triggers_parsed );
						if ( 200 === intval( $api_results['http_header'] ) ) {
							$api_data = json_decode( $api_results['result'], true );
						} else {
							$error   = 1;
							$message = WTAI_GENERAL_ERROR_MESSAGE;
						}
					}
				}

				$ko_details   = array();
				$cluster_html = '';
				if ( 1 !== intval( $error ) ) {
					$ko_details = wtai_get_keyword_optimization_details( $record_id, $record_type, array() );

					$cluster_html = wtai_get_keyword_cbp_html( $ko_details, $record_id, $record_type );
				}

				$access = 1;

				$results = array(
					'api_data'             => $api_data,
					'api_results'          => $api_results,
					'trigger_action_label' => $trigger_action_label,
					'cluster_html'         => $cluster_html,
					'ko_details'           => $ko_details,
				);

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get keyword state mapping.
	 *
	 * @param string $keyword_state Keyword state.
	 * @param int    $map_type Map type: 1 = WP to API field, 2 - API field to WP.
	 * @return string
	 */
	public function get_keyword_state_mapping( $keyword_state = '', $map_type = 1 ) {
		$mapping_array = wtai_keyword_state_api_mapping();

		if ( 1 === $map_type ) {
			$keyword_state = $mapping_array[ $keyword_state ];
		} elseif ( 2 === $map_type ) {
			$keyword_state = array_search( $keyword_state, $mapping_array, true );
		}

		return $keyword_state;
	}

	/**
	 * Get keyword list status mapping.
	 *
	 * @param string $keyword_list_status Keyword list status.
	 * @param int    $map_type Map type: 1 = WP to API field, 2 - API field to WP.
	 * @return string
	 */
	public function get_keyword_list_mapping( $keyword_list_status = '', $map_type = 1 ) {
		$mapping_array = wtai_keyword_list_status_api_mapping();

		if ( 1 === $map_type ) {
			$keyword_list_status = $mapping_array[ $keyword_list_status ];
		} elseif ( 2 === $map_type ) {
			$keyword_list_status = array_search( $keyword_list_status, $mapping_array, true );
		}

		return $keyword_list_status;
	}

	/**
	 * Build empty custom pipeline cluster.
	 *
	 * @param array  $output Output array.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @param int    $cbp_last_item_index CBP last item index.
	 * @param int    $available_clusters_to_restore Available clusters to restore.
	 * @return array
	 */
	public function build_empty_custom_pipeline_cluster( $output = array(), $record_id = 0, $record_type = 'product', $cbp_last_item_index = 0, $available_clusters_to_restore = 0 ) {
		if ( ! $record_id || ! $record_type ) {
			return $output;
		}

		$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

		$topic  = '';
		$locked = 0;

		// Build empty pipeline cluster.
		$cluster_index_id = 'custom_new';

		$custom_pipeline_data = array(
			'topic'    => $topic,
			'locked'   => $locked,
			'keywords' => array(),
		);

		$cluster_custom_info_class = ' wtai-cbp-custom-cluster-info-active ';

		// Display custom header cluster template.
		$custom_header_template_data = array(
			'cluster_index_id'              => $cluster_index_id,
			'pipeline_id'                   => '',
			'wrapper_class'                 => '',
			'top_actions_class'             => '',
			'top_desc_class'                => '',
			'custom_info_class'             => $cluster_custom_info_class,
			'topic_name'                    => $topic,
			'has_custom_pipeline'           => false,
			'available_clusters_to_restore' => $available_clusters_to_restore,
		);

		ob_start();
		echo '<div class="wtai-cbp-flex-row wtai-cbp-flex-row-header wtai-keyword-pipeline-cbp-custom-list-header-wrap" >';
		do_action( 'wtai_keyword_custom_cluster_header_template', $custom_header_template_data );
		echo '</div>';
		$custom_cluster_header_html = ob_get_clean();

		// Custom footer cluster template.
		$custom_footer_template_data = array(
			'cluster_index_id' => $cluster_index_id,
			'wrapper_class'    => '',
			'pipeline_id'      => '',
		);

		ob_start();
		echo '<div class="wtai-cbp-flex-row wtai-cbp-flex-row-footer" >';
		do_action( 'wtai_keyword_custom_cluster_footer_template', $custom_footer_template_data );
		echo '</div>';
		$custom_cluster_footer_html = ob_get_clean();

		// Build custom cluster content array $custom_cluster_content_html_array.
		$custom_cluster_content_html_array = array();

		$cbp_levels = wtai_get_cluster_based_pipeline_levels();

		// Display custom content cluster template.
		foreach ( $cbp_levels as $cbp_level_key => $cbp_level_label ) {
			$cbp_item_index = uniqid();

			$cbp_is_active          = 0;
			$cbp_plus_minus         = 0;
			$cbp_keyword_volume     = 0;
			$has_next_level         = false;
			$cbp_pipeline_id        = '';
			$cbp_optimization_state = 'not_optimized';
			$cbp_optimized          = 0;

			$cbp_keyword_class = '';
			$cbp_wrapper_class = '';

			if ( 'high' !== $cbp_level_key ) {
				$cbp_keyword_class .= ' wtai-cbp-has-arrow ';
			}

			$custom_content_template_data = array(
				'level_key'           => $cbp_level_key,
				'level_keyword'       => '',
				'level_value'         => $cbp_level_label,
				'cluster_index_id'    => $cluster_index_id,
				'wrapper_class'       => $cbp_wrapper_class,
				'has_custom_pipeline' => true,
				'cbp_keywords'        => array(),
				'cbp_item_index'      => $cbp_item_index, // Get last index.
				'cbp_keyword_class'   => $cbp_keyword_class,
				'cbp_plus_minus'      => $cbp_plus_minus,
				'record_id'           => $record_id,
				'record_type'         => $record_type,
				'cbp_keyword_volume'  => $cbp_keyword_volume,
				'has_next_level'      => $has_next_level,
				'pipeline_id'         => $cbp_pipeline_id,
				'optimization_state'  => $cbp_optimization_state,
				'cbp_level_data'      => array(),
				'global_rule_fields'  => $global_rule_fields,
			);

			$flex_row_class = ' wtai-cbp-flex-row-non-sortable ';

			ob_start();
			echo '<div class="wtai-cbp-flex-row ' . esc_attr( $flex_row_class ) . ' wtai-cbp-flex-row-' . esc_attr( $cbp_level_key ) . '" data-level="' . esc_attr( $cbp_level_key ) . '" >';
			do_action( 'wtai_keyword_custom_cluster_content_template', $custom_content_template_data );
			echo '</div>';
			$custom_cluster_content_html_array[ $cbp_level_key ] = ob_get_clean();
		}

		$output = array(
			'header_html'        => $custom_cluster_header_html,
			'footer_html'        => $custom_cluster_footer_html,
			'content_html_array' => $custom_cluster_content_html_array,
		);

		return $output;
	}

	/**
	 * Set keyword drawer display status AJAX.
	 *
	 * @return void
	 */
	public function set_keyword_drawer_display_status() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access  = 0;
			$message = '';
			$error   = 0;
			$updated = 0;
			$results = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				wtai_set_keyword_drawer_display_status( $record_id, $record_type, 0 );
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			$output = array(
				'message' => $message,
				'access'  => $access,
				'error'   => $error,
				'results' => $results,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get keyword optimization grid values AJAX.
	 *
	 * @return void
	 */
	public function get_grid_keyword_optimization_values() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                   = 0;
			$message                  = '';
			$error                    = 0;
			$updated                  = 0;
			$ko_grid_data_output      = array();
			$ko_grid_data_api_results = array();
			$ko_grid_data_array       = array();

			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				$record_ids_array = array( $record_id );
				// Get traffic potential and target keywords.
				$ko_grid_data_output = wtai_get_ko_grid_data( $record_type, $record_ids_array, array() );

				$ko_grid_data_api_results = $ko_grid_data_output['ko_grid_data_api_results'];
				$ko_grid_data_array       = $ko_grid_data_output['ko_grid_data_array'];
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			wp_send_json(
				array(
					'ko_grid_data_api_results' => $ko_grid_data_api_results,
					'ko_grid_data_array'       => $ko_grid_data_array,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get currently optimizing keywords AJAX.
	 *
	 * @return void
	 */
	public function get_currently_optimizing_keywords_ajax() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                        = 0;
			$message                       = '';
			$error                         = 0;
			$updated                       = 0;
			$currently_optimizing_keywords = array();
			$api_results                   = array();
			$api_data                      = array();
			$primary_keyword               = '';
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id   = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification

				$record_ids  = array( $record_id );
				$api_results = apply_filters( 'wtai_get_record_keyword_optimization_list', array(), $record_type, array( 'completed' ), '', $record_ids );

				if ( $api_results ) {
					foreach ( $api_results as $api_data ) {
						$ko_record_id = $api_data['recordId'];

						if ( intval( $ko_record_id ) === intval( $record_id ) ) {
							$currently_optimizing_keywords = $api_data['optimizingKeywords'];

							// Get primary keyword.
							$primary_keyword = '';
							if ( $currently_optimizing_keywords ) {
								// Get first element in the array.
								$primary_keyword = $currently_optimizing_keywords[0];
							}
						}
					}
				} else {
					$error   = 1;
					$message = WTAI_GENERAL_ERROR_MESSAGE;
				}
			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
			}

			wp_send_json(
				array(
					'message'                       => $message,
					'error'                         => $error,
					'api_results'                   => $api_results,
					'api_data'                      => $api_data,
					'currently_optimizing_keywords' => $currently_optimizing_keywords,
					'primary_keyword'               => $primary_keyword,
				)
			);

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Get product generate cancel all.
	 */
	public function restart_ko_confirmation_modal() {
		include_once WTAI_ABSPATH . 'templates/admin/metabox/restart-ko-popup.php';
	}

	/**
	 * Get currently optimizing keywords from API filter.
	 *
	 * @param array  $currently_optimizing_keywords Currently optimizing keywords.
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @return array
	 */
	public function get_currently_optimizing_keywords_from_api_filter( $currently_optimizing_keywords = array(), $record_id = 0, $record_type = 'product' ) {
		$currently_optimizing_keywords = $this->get_currently_optimizing_keywords_from_api( $record_id, $record_type );

		return $currently_optimizing_keywords;
	}

	/**
	 * Get currently optimizing keywords from API.
	 *
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @return array
	 */
	public function get_currently_optimizing_keywords_from_api( $record_id = 0, $record_type = 'product' ) {
		if ( ! $record_id || ! $record_type ) {
			return array();
		}

		$currently_optimizing_keywords = array();

		if ( ! is_array( $record_id ) ) {
			$record_ids = array( $record_id );
		} else {
			$record_ids = $record_id;
		}

		$api_results = apply_filters( 'wtai_get_record_keyword_optimization_list', array(), $record_type, array( 'completed' ), '', $record_ids );

		if ( $api_results ) {
			foreach ( $api_results as $api_data ) {
				$ko_record_id = $api_data['recordId'];

				if ( intval( $ko_record_id ) === intval( $record_id ) ) {
					$currently_optimizing_keywords = $api_data['optimizingKeywords'];
				}
			}
		}

		return $currently_optimizing_keywords;
	}

	/**
	 * AJAX for saving ranking keyword pipeline cluster.
	 */
	public function save_ranking_keyword_cluster_data() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$has_result               = 0;
			$access                   = 0;
			$message                  = '';
			$error                    = 0;
			$results                  = array();
			$ko_grid_data_output      = array();
			$ko_grid_data_api_results = array();
			$ko_grid_data_array       = array();
			$active_ranking_keywords  = array();
			$ranking_keywords         = array();
			$primary_keyword          = '';
			if ( isset( $_REQUEST['wtai_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['wtai_nonce'] ) ), 'wtai-product-nonce' ) ) {
				$record_id                = isset( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$record_type              = isset( $_POST['record_type'] ) ? sanitize_text_field( wp_unslash( $_POST['record_type'] ) ) : 'product'; // phpcs:ignore WordPress.Security.NonceVerification
				$active_ranking_keywords  = isset( $_POST['active_ranking_keywords'] ) ? map_deep( wp_unslash( $_POST['active_ranking_keywords'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$removed_ranking_keywords = isset( $_POST['removed_ranking_keywords'] ) ? map_deep( wp_unslash( $_POST['removed_ranking_keywords'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

				$active_ranking_keywords  = array_filter( $active_ranking_keywords );
				$removed_ranking_keywords = array_filter( $removed_ranking_keywords );

				$api_results = apply_filters( 'wtai_delete_ranking_keywords', array(), $record_id, $record_type, $removed_ranking_keywords );

				$custom_cluster_more_data_html     = '';
				$custom_cluster_content_html_array = array();

				$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

				$cbp_levels = wtai_get_cluster_based_pipeline_levels();

				if ( 200 === intval( $api_results['http_header'] ) ) {
					$api_result_data = json_decode( $api_results['result'], true );

					$keyword_optimization_data = wtai_get_keyword_optimization_details( $record_id, $record_type, array() );

					$ranking_keywords                = $keyword_optimization_data['ranking_keywords'];
					$primary_keyword                 = $keyword_optimization_data['primary_keyword'];
					$has_site_ranking_keywords_found = $keyword_optimization_data['has_site_ranking_keywords_found'];

					// Header template.
					$is_draggable_area = false;

					$topic_name            = __( 'Keywords you are currently ranking for', 'writetext-ai' );
					$cbp_top_actions_class = '';
					$has_custom_pipeline   = false;
					$cluster_index_id      = 'ranking_keywords';
					$cluster_pipeline_id   = 'ranking_keywords';
					if ( $ranking_keywords ) {
						$has_custom_pipeline = true;
					}

					$cluster_custom_class = $has_custom_pipeline ? 'wtai-cbp-has-data' : 'wtai-cbp-empty-data';

					// Display custom header cluster template.
					$custom_header_template_data = array(
						'cluster_index_id'                => $cluster_index_id,
						'pipeline_id'                     => $cluster_pipeline_id,
						'wrapper_class'                   => $cluster_custom_class,
						'top_actions_class'               => $cbp_top_actions_class,
						'top_desc_class'                  => '',
						'custom_info_class'               => '',
						'topic_name'                      => $topic_name,
						'has_custom_pipeline'             => $has_custom_pipeline,
						'available_clusters_to_restore'   => 0,
						'ranking_keywords'                => $ranking_keywords,
						'record_id'                       => $record_id,
						'record_type'                     => $record_type,
						'has_site_ranking_keywords_found' => $has_site_ranking_keywords_found,
					);

					ob_start();
					do_action( 'wtai_keyword_ranking_keywords_cluster_header_template', $custom_header_template_data );
					$custom_cluster_header_html = ob_get_clean();
					// END: Header template.

					// Footer template.
					$is_draggable_area = false;

					$has_custom_pipeline = false;
					$cluster_index_id    = 'ranking_keywords';
					$cluster_pipeline_id = 'ranking_keywords';
					if ( $ranking_keywords ) {
						$has_custom_pipeline = true;
					}

					$cluster_custom_class = $has_custom_pipeline ? 'wtai-cbp-has-data' : 'wtai-cbp-empty-data';

					$cbp_top_actions_class = '';

					// Display custom footer cluster template.
					$custom_footer_template_data = array(
						'cluster_index_id'    => $cluster_index_id,
						'wrapper_class'       => $cluster_custom_class,
						'pipeline_id'         => $cluster_pipeline_id,
						'top_actions_class'   => $cbp_top_actions_class,
						'has_custom_pipeline' => $has_custom_pipeline,
					);

					ob_start();
					do_action( 'wtai_keyword_ranking_keywords_cluster_footer_template', $custom_footer_template_data );
					$custom_cluster_footer_html = ob_get_clean();
					// END: Footer template.

					$rank_index_counter = 0;
					foreach ( $cbp_levels as $cbp_level_key => $cbp_level_value ) {
						$is_draggable_area = false;

						$cbp_item_index = uniqid();

						$has_custom_pipeline  = false;
						$has_next_level       = false;
						$cbp_keyword_class    = '';
						$cluster_index_id     = 'ranking_keywords';
						$cluster_custom_class = '';
						$ranking_keyword_data = array();

						if ( isset( $ranking_keywords[ $rank_index_counter ] ) ) {
							$ranking_keyword_data = $ranking_keywords[ $rank_index_counter ];

							$cbp_level_keyword = $ranking_keyword_data['keyword'];

							$cbp_trigger_action       = '';
							$cbp_trigger_action_label = '';
							$cbp_keyword_data         = $ranking_keyword_data['keyword_data'];
							$has_next_level           = false;
							$cbp_pipeline_id          = 'ranking_keywords';

							$cbp_keyword_volume     = $ranking_keyword_data['search_volume'];
							$cbp_is_active          = false;
							$cbp_plus_minus         = 0;
							$cbp_optimization_state = '';
							$cbp_optimized          = false;
							$cbp_is_skipped_keyword = false;
							$skipped_levels         = 0;
							$has_next_level         = true;

							if ( ! $has_next_level ) {
								$cluster_custom_class .= ' wtai-cbp-flex-cell-cluster-no-next-level ';
							}

							$cbp_keyword_class = '';
							if ( 1 === intval( $cbp_is_active ) ) {
								$cbp_keyword_class .= ' wtai-cbp-keyword-active ';
							} elseif ( 1 === intval( $cbp_optimized ) ) {
								$cbp_keyword_class    .= ' wtai-cbp-keyword-optimized ';
								$cluster_custom_class .= ' wtai-cbp-flex-cell-cluster-optimized ';
							}

							if ( 1 === intval( $cbp_is_skipped_keyword ) ) {
								$cbp_keyword_class .= ' wtai-cbp-keyword-skipped ';
							}

							$cbp_keyword_class .= ' wtai-cbp-keyword-skipped-levels-' . $skipped_levels . ' ';

							$has_custom_pipeline = true;
						}

						$cluster_custom_class .= $has_custom_pipeline ? ' wtai-cbp-has-data ' : ' wtai-cbp-empty-data ';

						if ( $has_custom_pipeline ) {
							$cbp_more_info_array[] = array(
								'record_id'   => $record_id,
								'record_type' => $record_type,
								'cbp_data'    => $ranking_keyword_data,
								'index'       => $cbp_item_index,
							);
						}

						ob_start();

						// Display custom content cluster template.
						$custom_content_template_data = array(
							'level_key'           => $cbp_level_key,
							'level_keyword'       => $cbp_level_keyword,
							'level_value'         => $cbp_level_value,
							'cluster_index_id'    => $cluster_index_id,
							'wrapper_class'       => $cluster_custom_class,
							'has_custom_pipeline' => $has_custom_pipeline,
							'cbp_keywords'        => $ranking_keyword_data,
							'cbp_item_index'      => $cbp_item_index,
							'cbp_keyword_class'   => $cbp_keyword_class,
							'cbp_plus_minus'      => $cbp_plus_minus,
							'record_id'           => $record_id,
							'record_type'         => $record_type,
							'cbp_keyword_volume'  => $cbp_keyword_volume,
							'has_next_level'      => $has_next_level,
							'pipeline_id'         => $cbp_pipeline_id,
							'optimization_state'  => $cbp_optimization_state,
							'global_rule_fields'  => $global_rule_fields,
							'primary_keyword'     => $primary_keyword,
							'rank_index_counter'  => $rank_index_counter,
							'ranking_keywords'    => wp_json_encode( $ranking_keywords ),
						);

						do_action( 'wtai_keyword_ranking_keywords_cluster_content_template', $custom_content_template_data );

						$custom_cluster_content_html_array[ $cbp_level_key ] = ob_get_clean();
						++$rank_index_counter;
					}

					ob_start();
					foreach ( $cbp_more_info_array as $cbp_hover_data ) {
						do_action( 'wtai_keyword_pipeline_cbp_more_data', $cbp_hover_data['record_id'], $cbp_hover_data['record_type'], $cbp_hover_data['cbp_data'], $cbp_hover_data['index'] );
					}
					$custom_cluster_more_data_html = ob_get_clean();

					$has_result = 1;
				} elseif ( 400 === intval( $api_results['http_header'] ) ) {
					$api_result_data = json_decode( $api_results['result'], true );

					if ( isset( $api_result_data['error'] ) ) {
						$message = $api_result_data['error'];
					} else {
						$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
					}

					$error = 1;
				} elseif ( 500 === intval( $api_results['http_header'] ) ) {
					$api_result_data = json_decode( $api_results['result'], true );

					if ( isset( $api_result_data['Error'] ) ) {
						$message = $api_result_data['Error'];
					} else {
						$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
					}

					$error = 1;
				} else {
					$message = WTAI_KEYWORD_GENERAL_ERROR_MESSAGE;
					$error   = 1;
				}

				// Get currently optimizing keywords.
				$currently_optimizing_keywords = $this->get_currently_optimizing_keywords_from_api( $record_id, $record_type );

				$results = array(
					'more_data_html'                => $custom_cluster_more_data_html,
					'content_html_array'            => $custom_cluster_content_html_array,
					'header_html'                   => $custom_cluster_header_html,
					'footer_html'                   => $custom_cluster_footer_html,
					'has_result'                    => $has_result,
					'currently_optimizing_keywords' => $currently_optimizing_keywords,
					'api_results'                   => $api_results,
				);

				$record_ids_array = array( $record_id );
				// Get traffic potential and target keywords.
				$ko_grid_data_output = wtai_get_ko_grid_data( $record_type, $record_ids_array, array() );

				$ko_grid_data_api_results = $ko_grid_data_output['ko_grid_data_api_results'];
				$ko_grid_data_array       = $ko_grid_data_output['ko_grid_data_array'];

			} else {
				$message = WTAI_INVALID_NONCE_MESSAGE;
				$error   = 1;
			}

			$output = array(
				'message'                  => $message,
				'access'                   => $access,
				'error'                    => $error,
				'results'                  => $results,
				'active_ranking_keywords'  => $active_ranking_keywords,
				'ko_grid_data_api_results' => $ko_grid_data_api_results,
				'ko_grid_data_array'       => $ko_grid_data_array,
				'primary_keyword'          => $primary_keyword,
			);

			echo wp_json_encode( $output );

			// Clean up and properly terminate.
			wtai_cleanup_memory_after_ajax();

			wp_die(); // Better than exit.
		}
	}

	/**
	 * Delete keyword optimization on product trash.
	 *
	 * @param int $post_id Post ID.
	 */
	public function delete_ko_on_product_trash( $post_id ) {
		if ( 'product' === get_post_type( $post_id ) ) {
			$this->delete_keyword_optimization( $post_id, 'product' );
		}
	}

	/**
	 * Delete keyword optimization on category trash.
	 *
	 * @param int    $term_id Term ID.
	 * @param int    $tt_id Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 */
	public function delete_ko_on_category_trash( $term_id, $tt_id, $taxonomy ) {
		if ( 'product_cat' === $taxonomy ) {
			$this->delete_keyword_optimization( $term_id, 'category' );
		}
	}

	/**
	 * Delete keyword optimization.
	 *
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @return bool
	 */
	public function delete_keyword_optimization( $record_id, $record_type ) {
		$delete_api_results = apply_filters( 'wtai_delete_keyword_optimization', array(), $record_id, $record_type );

		if ( 200 === intval( $delete_api_results['http_header'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Search intent popover warning HTML.
	 */
	public function search_intent_popover_warning_html() {
		require WTAI_ABSPATH . 'templates/admin/metabox/search-intent-notice.php';
	}
}

new WTAI_Product_Keyword();
