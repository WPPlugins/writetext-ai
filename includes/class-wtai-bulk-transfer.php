<?php
/**
 * WTA Bulk transfer functions.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product dashboard class.
 */
class WTAI_Bulk_Transfer extends WTAI_Init {
	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'wtai_process_bulk_transfer', array( $this, 'process_bulk_transfer' ), 10, 7 );
		add_filter( 'wtai_process_bulk_transfer_category', array( $this, 'process_bulk_transfer_category' ), 10, 7 );
	}

	/**
	 * Log message
	 *
	 * @param string $message Message to log.
	 * @param string $log_file Log file name.
	 * @param bool   $seperate_log_by_date Whether to separate by date.
	 */
	public function log( $message, $log_file = 'writextai-bulk-transfer-logs.log', $seperate_log_by_date = true ) {
		do_action( 'wtai_record_logging', $message, $log_file, $seperate_log_by_date );
	}

	/**
	 * Check if logging is enabled.
	 *
	 * @return bool Whether logging is enabled.
	 */
	public function is_logging_enabled() {
		return defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING;
	}

	/**
	 * Process bulk transfer for product.
	 *
	 * @param array  $results Results.
	 * @param array  $record_ids Record IDs.
	 * @param array  $batch_record_ids Batch Record IDs.
	 * @param array  $fields Fields.
	 * @param int    $batch_no Batch number.
	 * @param string $bulk_transfer_type Bulk transfer type.
	 * @param string $action_type Action type.
	 */
	public function process_bulk_transfer( $results = array(), $record_ids = array(), $batch_record_ids = array(), $fields = array(), $batch_no = 0, $bulk_transfer_type = 'manual', $action_type = 'new' ) {
		if ( ! $record_ids || ! $batch_record_ids || ! $fields ) {
			return array();
		}

		if ( ! $batch_no ) {
			$batch_no = 0;
		}

		$log_file = 'writextai-bulk-transfer-logs.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Start Bulk Transfer > Type: ' . $bulk_transfer_type, $log_file );
		}

		if ( ! $fields ) {
			$fields = array( 'page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph', 'alt_text' );
		}

		$current_user       = wp_get_current_user();
		$current_user_email = $current_user->user_email;
		$current_user_id    = $current_user->ID;

		$has_data_to_transfer = false;
		if ( $batch_no <= 0 && 'new' === $action_type && 1 === count( $record_ids ) ) {
			$has_data_to_transfer = $this->has_data_to_transfer( $record_ids, $fields );
		} else {
			// If we were able to move on to the next batch, then we have data to transfer.
			$has_data_to_transfer = true;
		}

		$total_records = count( $record_ids );

		$api_results = array();
		if ( $has_data_to_transfer ) {
			if ( 'api_request' === $bulk_transfer_type ) {
				// Let us send the API request to transfer the data.
				$api_results = $this->send_api_request_to_transfer_data( $record_ids, $fields, $current_user_id );
			} else {
				// Process the bulk transfer.
				$this->do_bulk_transfer( $record_ids, $batch_record_ids, $fields, $batch_no, $bulk_transfer_type, $current_user_id, $queue_number );
			}
		}

		if ( $do_logging ) {
			$this->log( 'End Bulk Transfer > Type: ' . $bulk_transfer_type, $log_file );
		}

		$results = array(
			'has_data_to_transfer' => $has_data_to_transfer,
			'api_results'          => $api_results,
		);

		return $results;
	}

	/**
	 * Process bulk transfer for category.
	 *
	 * @param array  $results Results.
	 * @param array  $record_ids Record IDs.
	 * @param array  $batch_record_ids Batch Record IDs.
	 * @param array  $fields Fields.
	 * @param int    $batch_no Batch number.
	 * @param string $bulk_transfer_type Bulk transfer type.
	 * @param string $action_type Action type.
	 */
	public function process_bulk_transfer_category( $results = array(), $record_ids = array(), $batch_record_ids = array(), $fields = array(), $batch_no = 0, $bulk_transfer_type = 'manual', $action_type = 'new' ) {
		if ( ! $record_ids || ! $batch_record_ids || ! $fields ) {
			return array();
		}

		if ( ! $batch_no ) {
			$batch_no = 0;
		}

		$log_file = 'writextai-bulk-transfer-logs.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Start Bulk Transfer > Type: ' . $bulk_transfer_type, $log_file );
		}

		if ( ! $fields ) {
			$fields = array( 'page_title', 'page_description', 'category_description', 'open_graph' );
		}

		$current_user       = wp_get_current_user();
		$current_user_email = $current_user->user_email;
		$current_user_id    = $current_user->ID;

		$has_data_to_transfer = false;
		if ( $batch_no <= 0 && 'new' === $action_type && 1 === count( $record_ids ) ) {
			$has_data_to_transfer = $this->has_data_to_transfer_category( $record_ids, $fields );
		} else {
			// If we were able to move on to the next batch, then we have data to transfer.
			$has_data_to_transfer = true;
		}

		$total_records = count( $record_ids );

		$api_results = array();
		if ( $has_data_to_transfer ) {
			if ( 'api_request' === $bulk_transfer_type ) {
				// Let us send the API request to transfer the data.
				$api_results = $this->send_api_request_to_transfer_category_data( $record_ids, $fields, $current_user_id );
			} else {
				// Process the bulk transfer. TODO: Implement this for category single count.
				$this->do_bulk_transfer_category( $record_ids, $batch_record_ids, $fields, $batch_no, $bulk_transfer_type, $current_user_id, $queue_number );
			}
		}

		if ( $do_logging ) {
			$this->log( 'End Bulk Transfer > Type: ' . $bulk_transfer_type, $log_file );
		}

		$results = array(
			'has_data_to_transfer' => $has_data_to_transfer,
			'api_results'          => $api_results,
		);

		return $results;
	}

	/**
	 * Do bulk transfer.
	 *
	 * @param array  $record_ids Record IDs.
	 * @param array  $batch_record_ids Batch Record IDs.
	 * @param array  $fields Fields.
	 * @param int    $batch_no Batch number.
	 * @param string $bulk_transfer_type Bulk transfer type.
	 * @param int    $current_user_id Current user id.
	 * @param int    $queue_number Queue number.
	 */
	public function do_bulk_transfer( $record_ids = array(), $batch_record_ids = array(), $fields = array(), $batch_no = 0, $bulk_transfer_type = 'manual', $current_user_id = 0, $queue_number = 1 ) {
		if ( ! $record_ids || ! $batch_record_ids || ! $fields || ! $current_user_id ) {
			return array();
		}

		$log_file = 'writextai-bulk-transfer-logs.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Do actual record transfer process for product > Bulk Transfer Type: ' . $bulk_transfer_type . ' > Batch No: ' . $batch_no, $log_file );
		}

		$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $record_ids );
		$language = str_replace( '_', '-', $language );

		$total_records = count( $record_ids );

		$do_alt_text_transfer = in_array( 'alt_text', $fields, true );

		$alt_text_index = array_search( 'alt_text', $fields, true );

		if ( false !== $alt_text_index ) {
			unset( $fields[ $alt_text_index ] );
		}

		$wtai_date_format = get_option( 'date_format' );
		$wtai_time_format = get_option( 'time_format' );

		// Get user email by id.
		$current_user       = get_user_by( 'ID', $current_user_id );
		$current_user_email = $current_user->user_email;

		$api_results = array();

		foreach ( $batch_record_ids as $product_id ) {
			$api_result_values = apply_filters( 'wtai_generate_product_text', array(), $product_id, array( 'fields' => $fields ) );

			foreach ( $fields as $field_key ) {
				$textid = isset( $api_result_values[ $product_id ][ $field_key ][0]['id'] ) ? $api_result_values[ $product_id ][ $field_key ][0]['id'] : '';

				if ( $textid ) {
					$field_value = $api_result_values[ $product_id ][ $field_key ][0]['value'];

					if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
						/* Add alt attribute and srcset if it is available in the content */
						$field_value = wtai_normalize_paragraph_spacing( $field_value );
						$field_value = wtai_attach_image_data_to_content( $field_value, 'product', $product_id );
						$field_value = wtai_ensure_centered_images_display_block( $field_value );
						$field_value = wtai_restore_literal_enclosure( $field_value );
					} else {
						$field_value = $field_value;
					}

					$api_results[ $product_id ][ $field_key ] = array(
						'textId' => esc_attr( $textid ),
						'output' => $field_value,
					);
				}
			}
		}

		// Loop through the batch record ids and do actual transfer.
		foreach ( $batch_record_ids as $product_id ) {
			$has_data_to_transfer = false;

			// Transfer alt text.
			if ( $do_alt_text_transfer ) {
				$data_alt_values_current_init = array();

				$alt_image_ids = wtai_get_product_image( $product_id );
				if ( $alt_image_ids ) {
					$api_alt_results = apply_filters( 'wtai_get_alt_text_for_images', array(), $product_id, $alt_image_ids, false );

					foreach ( $api_alt_results as $api_alt_data ) {
						$alt_text_data = $api_alt_data['altText'];
						if ( $alt_text_data && isset( $alt_text_data['id'] ) ) {
							$data_alt_values_current_init[] = array(
								'attachment_id' => $api_alt_data['imageId'],
								'alt_text'      => $alt_text_data['value'],
								'text_id'       => $alt_text_data['id'],
							);
						}
					}
				}

				if ( $data_alt_values_current_init ) {
					// Tag in the API the transfer of alt text.
					$alt_payload = array(
						'browsertime' => 0,
						'publish'     => 1,
						'product_id'  => $product_id,
						'data_values' => $data_alt_values_current_init,
					);

					$results_alt_init = apply_filters( 'wtai_save_alt_text_for_image_api', array(), $alt_payload );

					if ( $results_alt_init ) {
						// Maybe record some logs here?
						if ( $do_logging ) {
							$this->log( 'Saving alt text for image API > Product ID: ' . $product_id . ' > Results Alt Init: ' . print_r( $results_alt_init, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
						}
					} elseif ( $do_logging ) {
							$this->log( 'Saving alt text for image API failed > Product ID: ' . $product_id . ' > Results Alt Init: ' . print_r( $results_alt_init, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
					}

					$has_data_to_transfer = true;
				}
			}

			// Saving of text fields.
			$combined_fields_for_saving = array();
			$broadcast_product_data     = array();
			foreach ( $fields as $field_key ) {
				$field_value = $api_results[ $product_id ][ $field_key ]['output'];

				if ( $field_value ) {
					if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
						$combined_fields_for_saving[ $field_key ] = array(
							'field_value'   => $field_value,
							'last_activity' => 'transfer',
						);
					} else {
						wtai_save_on_the_field( $product_id, $field_key, $field_value );
					}

					$broadcast_product_data[ $product_id ][ $field_key ] = array(
						'trimmedText' => wp_trim_words( $field_value, 15, null ),
					);

					$has_data_to_transfer = true;
				}
			}

			// Save product description and excerpt together to prevent issue with table locking.
			if ( $combined_fields_for_saving ) {
				wtai_save_product_description_and_excerpt( $product_id, $combined_fields_for_saving );
			}

			if ( $has_data_to_transfer ) {
				// Record last date activity.
				wtai_record_product_last_activity( $product_id, 'transfer' );

				// Lets save the template meta data.
				do_action( 'wtai_transfer_save_product_template_meta_data', $product_id, $fields, $api_results[ $product_id ] );
			}

			// Tag in the API the transfer of text fields.
			$api_transfer_settings = array(
				'browsertime' => 0,
				'publish'     => true,
			);

			$record_data = isset( $api_results[ $product_id ] ) ? $api_results[ $product_id ] : array();
			if ( $record_data ) {
				$api_record_data = array(
					$product_id => $record_data,
				);

				$api_transfer_results = apply_filters( 'wtai_stored_generate_text', $api_record_data, $api_transfer_settings );
				if ( 200 === intval( $api_transfer_results['http_header'] ) ) {
					// Maybe record some logs here?
					if ( $do_logging ) {
						$this->log( 'API transfer results > Product ID: ' . $product_id . ' > API Transfer Results: ' . print_r( $api_transfer_results, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
					}
				} elseif ( $do_logging ) {
						$this->log( 'API transfer results failed > Product ID: ' . $product_id . ' > API Transfer Results: ' . print_r( $api_transfer_results, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				}
			}

			$skipped_ids = array();
			if ( ! $has_data_to_transfer ) {
				$skipped_ids[] = $product_id;
			}

			if ( $do_logging ) {
				$this->log( 'Skipped IDs > Product ID: ' . $product_id . ' > Skipped IDs: ' . print_r( $skipped_ids, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			$transfer_date = get_post_meta( $product_id, 'wtai_transfer_date', true );

			// Format the transfer date.
			if ( '' !== $transfer_date ) {
				$t_time = sprintf(
					/* translators: %1$s: date  %2$s time */
					__( '%1$s at %2$s', 'writetext-ai' ),
					date_i18n( $wtai_date_format, $transfer_date ),
					date_i18n( $wtai_time_format, $transfer_date )
				);

				$broadcast_product_data[ $product_id ]['wtai_transfer_date'] = $t_time;
			}

			// Record completed product in our bulk transfer queue.
			$current_requests = wtai_bulk_transfer_completed_records( array( $product_id ), $current_user_id, $batch_no, $skipped_ids, $queue_number, 'running', 'product' );

			$completed_ids = isset( $current_requests['completed_ids'] ) ? $current_requests['completed_ids'] : array();
			$queued_ids    = array_diff( $record_ids, $completed_ids );
			$queued_ids    = array_values( $queued_ids );

			// Get updated skipped ids.
			$updated_skipped_ids = isset( $current_requests['skipped_ids'] ) ? $current_requests['skipped_ids'] : array();

			$start_time = $current_requests['date_bulk_generated'];

			$completed_count = count( $completed_ids );

			$bulk_success_count = $completed_count; // Maybe subtract failed here?

			$status_display            = __( 'Transferring text...', 'writetext-ai' );
			$status_display_sub        = '';
			$completed_counter_display = '';
			$transfer_date             = '';
			if ( $completed_count === $total_records ) {
				$status         = 'Completed';
				$status_display = __( 'Done transferring text for your selected products.', 'writetext-ai' );

				/* translators: %s: successful count */
				$completed_counter_display = sprintf( __( '%s successful', 'writetext-ai' ), $bulk_success_count );
			} else {
				$status = 'Running';

				if ( 'manual' === $bulk_transfer_type ) {
					$status_display_sub .= ' <span class="wtai-preparing-process-warning-text" >' . __( 'Keep this tab open and active to ensure uninterrupted transfer.', 'writetext-ai' ) . '</span>';
					$status_display_sub .= ' <span class="wtai-transfer-manual-process-warning-text" >' . __( 'The process will pause if the tab is closed or goes idle, and resume automatically when reopened or reactivated.', 'writetext-ai' ) . '</span>';
				}
			}

			// Broadcast the message to otehr users.
			$broadcast_payload = array(
				'type'                    => 8,
				'subType'                 => 'transfer',
				'id'                      => 'bulk_transfer_' . $current_user_id,
				'userName'                => $current_user_email,
				'recordType'              => 'Product',
				'storeId'                 => wtai_get_store_id(),
				'status'                  => $status,
				'startTime'               => $start_time,
				'recordIds'               => $record_ids,
				'queuedIds'               => $queued_ids,
				'runningIds'              => array(),
				'completedIds'            => $completed_ids,
				'failedIds'               => array(),
				'completed'               => $completed_count,
				'failed'                  => 0,
				'total'                   => $total_records,
				'language'                => $language,
				'batch_no'                => $batch_no,
				'statusDisplay'           => $status_display,
				'statusDisplaySub'        => $status_display_sub,
				'completedCounterDisplay' => $completed_counter_display,
				'metaData'                => $broadcast_product_data,
				'queue_number'            => $queue_number,
			);

			$broadcast_result = apply_filters( 'wtai_send_custom_notification', array(), $broadcast_payload );

			// Auto delete the bulk transfer queue if it is completed.
			if ( 'Completed' === $status ) {
				if ( $total_records > 1 ) {
					// Convert the started date to UTC. Sample format: 2025-10-06T06:20:17.401Z.
					$start_time = get_gmt_from_date( $start_time, 'Y-m-d\TH:i:s.v\Z' );

					$email_sent = $this->send_bulk_transfer_email_to_api( $completed_ids, array(), $current_user_id, $language, $start_time, $updated_skipped_ids, 'product' );
				} elseif ( $do_logging ) {
						$this->log( 'Skipped sending bulk transfer email for one item only > Current User ID: ' . $current_user_id, $log_file );
				}

				wtai_remove_bulk_transfer_request_per_user( $current_user_id, 'product' );
			}
		}

		if ( $do_logging ) {
			$this->log( 'End Do actual record transfer process > Bulk Transfer Type: ' . $bulk_transfer_type . ' > Batch No: ' . $batch_no, $log_file );
		}
	}

	/**
	 * Do bulk transfer.
	 *
	 * @param array  $record_ids Record IDs.
	 * @param array  $batch_record_ids Batch Record IDs.
	 * @param array  $fields Fields.
	 * @param int    $batch_no Batch number.
	 * @param string $bulk_transfer_type Bulk transfer type.
	 * @param int    $current_user_id Current user id.
	 * @param int    $queue_number Queue number.
	 */
	public function do_bulk_transfer_category( $record_ids = array(), $batch_record_ids = array(), $fields = array(), $batch_no = 0, $bulk_transfer_type = 'manual', $current_user_id = 0, $queue_number = 1 ) {
		if ( ! $record_ids || ! $batch_record_ids || ! $fields || ! $current_user_id ) {
			return array();
		}

		$log_file = 'writextai-bulk-transfer-logs.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Do actual record transfer process for category > Bulk Transfer Type: ' . $bulk_transfer_type . ' > Batch No: ' . $batch_no, $log_file );
		}

		$first_category_id = reset( $record_ids );

		$language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $first_category_id );
		$language = str_replace( '_', '-', $language );

		$total_records = count( $record_ids );

		$wtai_date_format = get_option( 'date_format' );
		$wtai_time_format = get_option( 'time_format' );

		// Get user email by id.
		$current_user       = get_user_by( 'ID', $current_user_id );
		$current_user_email = $current_user->user_email;

		$api_results = array();

		foreach ( $batch_record_ids as $record_id ) {
			$api_result_values = apply_filters( 'wtai_generate_category_text', array(), $record_id, array( 'fields' => $fields ) );

			foreach ( $fields as $field_key ) {
				$textid = isset( $api_result_values[ $record_id ][ $field_key ][0]['id'] ) ? $api_result_values[ $record_id ][ $field_key ][0]['id'] : '';

				if ( $textid ) {
					$field_value = $api_result_values[ $record_id ][ $field_key ][0]['value'];

					if ( 'category_description' === $field_key ) {
						/* Add alt attribute and srcset if it is available in the content */
						$field_value = wtai_normalize_paragraph_spacing( $field_value );
						$field_value = wtai_attach_image_data_to_content( $field_value, 'category', $record_id );
						$field_value = wtai_ensure_centered_images_display_block( $field_value );
						$field_value = wtai_restore_literal_enclosure( $field_value );
					} else {
						$field_value = $field_value;
					}

					$api_results[ $record_id ][ $field_key ] = array(
						'textId' => esc_attr( $textid ),
						'output' => $field_value,
					);
				}
			}
		}

		$installation_source = get_option( 'wtai_installation_source', '' );

		// Loop through the batch record ids and do actual transfer.
		foreach ( $batch_record_ids as $record_id ) {
			$has_data_to_transfer = false;

			// Saving of text fields.
			$broadcast_product_data = array();
			foreach ( $fields as $field_key ) {
				$field_value = $api_results[ $record_id ][ $field_key ]['output'];

				if ( $field_value ) {
					wtai_save_category_field_value( $record_id, $field_key, $field_value );

					$broadcast_product_data[ $record_id ][ $field_key ] = array(
						'trimmedText' => wp_trim_words( $field_value, 15, null ),
					);

					$has_data_to_transfer = true;
				}

				if ( 'wordpress-seo-premium' === $installation_source || 'wordpress-seo' === $installation_source ) {
					wtai_clean_up_yoast_term_indexable( $record_id );
				}
			}

			if ( $has_data_to_transfer ) {
				// Record last date activity.
				wtai_record_category_last_activity( $record_id, 'transfer' );

				// Lets save the template meta data.
				do_action( 'wtai_transfer_save_category_template_meta_data', $record_id, $fields, $api_results[ $record_id ] );
			}

			// Tag in the API the transfer of text fields.
			$api_transfer_settings = array(
				'browsertime' => 0,
				'publish'     => true,
			);

			$record_data = isset( $api_results[ $record_id ] ) ? $api_results[ $record_id ] : array();
			if ( $record_data ) {
				$api_record_data = array(
					$record_id => $record_data,
				);

				$api_transfer_results = apply_filters( 'wtai_stored_generate_category_text', $api_record_data, $api_transfer_settings );
				if ( 200 === intval( $api_transfer_results['http_header'] ) ) {
					// Maybe record some logs here?
					if ( $do_logging ) {
						$this->log( 'API transfer results > Category ID: ' . $record_id . ' > API Transfer Results: ' . print_r( $api_transfer_results, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
					}
				} elseif ( $do_logging ) {
						$this->log( 'API transfer results failed > Category ID: ' . $record_id . ' > API Transfer Results: ' . print_r( $api_transfer_results, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				}
			}

			$skipped_ids = array();
			if ( ! $has_data_to_transfer ) {
				$skipped_ids[] = $record_id;
			}

			if ( $do_logging ) {
				$this->log( 'Skipped IDs > Record ID: ' . $record_id . ' > Skipped IDs: ' . print_r( $skipped_ids, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			$transfer_date = get_term_meta( $record_id, 'wtai_transfer_date', true );

			// Format the transfer date.
			if ( '' !== $transfer_date ) {
				$t_time = sprintf(
					/* translators: %1$s: date  %2$s time */
					__( '%1$s at %2$s', 'writetext-ai' ),
					date_i18n( $wtai_date_format, $transfer_date ),
					date_i18n( $wtai_time_format, $transfer_date )
				);

				$broadcast_product_data[ $record_id ]['wtai_transfer_date'] = $t_time;
			}

			// Record completed product in our bulk transfer queue.
			$current_requests = wtai_bulk_transfer_completed_records( array( $record_id ), $current_user_id, $batch_no, $skipped_ids, $queue_number, 'running', 'category' );

			$completed_ids = isset( $current_requests['completed_ids'] ) ? $current_requests['completed_ids'] : array();
			$queued_ids    = array_diff( $record_ids, $completed_ids );
			$queued_ids    = array_values( $queued_ids );

			// Get updated skipped ids.
			$updated_skipped_ids = isset( $current_requests['skipped_ids'] ) ? $current_requests['skipped_ids'] : array();

			$start_time = $current_requests['date_bulk_generated'];

			$completed_count = count( $completed_ids );

			$bulk_success_count = $completed_count; // Maybe subtract failed here?

			$status_display            = __( 'Transferring text...', 'writetext-ai' );
			$status_display_sub        = '';
			$completed_counter_display = '';
			$transfer_date             = '';
			if ( $completed_count === $total_records ) {
				$status         = 'Completed';
				$status_display = __( 'Done transferring text for your selected categories.', 'writetext-ai' );

				/* translators: %s: successful count */
				$completed_counter_display = sprintf( __( '%s successful', 'writetext-ai' ), $bulk_success_count );
			} else {
				$status = 'Running';

				if ( 'manual' === $bulk_transfer_type ) {
					$status_display_sub .= ' <span class="wtai-preparing-process-warning-text" >' . __( 'Keep this tab open and active to ensure uninterrupted transfer.', 'writetext-ai' ) . '</span>';
					$status_display_sub .= ' <span class="wtai-transfer-manual-process-warning-text" >' . __( 'The process will pause if the tab is closed or goes idle, and resume automatically when reopened or reactivated.', 'writetext-ai' ) . '</span>';
				}
			}

			// Broadcast the message to otehr users.
			$broadcast_payload = array(
				'type'                    => 8,
				'subType'                 => 'transfer',
				'id'                      => 'bulk_transfer_' . $current_user_id,
				'userName'                => $current_user_email,
				'recordType'              => 'Category',
				'storeId'                 => wtai_get_store_id(),
				'status'                  => $status,
				'startTime'               => $start_time,
				'recordIds'               => $record_ids,
				'queuedIds'               => $queued_ids,
				'runningIds'              => array(),
				'completedIds'            => $completed_ids,
				'failedIds'               => array(),
				'completed'               => $completed_count,
				'failed'                  => 0,
				'total'                   => $total_records,
				'language'                => $language,
				'batch_no'                => $batch_no,
				'statusDisplay'           => $status_display,
				'statusDisplaySub'        => $status_display_sub,
				'completedCounterDisplay' => $completed_counter_display,
				'metaData'                => $broadcast_product_data,
				'queue_number'            => $queue_number,
			);

			$broadcast_result = apply_filters( 'wtai_send_custom_notification', array(), $broadcast_payload );

			// Auto delete the bulk transfer queue if it is completed.
			if ( 'Completed' === $status ) {
				if ( $total_records > 1 ) {
					// Convert the started date to UTC. Sample format: 2025-10-06T06:20:17.401Z.
					$start_time = get_gmt_from_date( $start_time, 'Y-m-d\TH:i:s.v\Z' );

					$email_sent = $this->send_bulk_transfer_email_to_api( $completed_ids, array(), $current_user_id, $language, $start_time, $updated_skipped_ids, 'category' );
				} elseif ( $do_logging ) {
						$this->log( 'Skipped sending bulk transfer email for one item only > Current User ID: ' . $current_user_id, $log_file );
				}

				wtai_remove_bulk_transfer_request_per_user( $current_user_id, 'category' );
			}
		}

		if ( $do_logging ) {
			$this->log( 'End Do actual record transfer process > Bulk Transfer Type: ' . $bulk_transfer_type . ' > Batch No: ' . $batch_no, $log_file );
		}
	}

	/**
	 * Check if there is data to transfer.
	 *
	 * @param array $record_ids Record IDs.
	 * @param array $fields Fields.
	 * @return bool Whether there is data to transfer.
	 */
	public function has_data_to_transfer( $record_ids = array(), $fields = array() ) {
		if ( ! $record_ids || ! $fields ) {
			return false;
		}

		$has_data_to_transfer = false;

		$do_alt_text_transfer = in_array( 'alt_text', $fields, true );

		// Define API settings.
		$api_settings = array(
			'fields'               => $fields,
			'includeUpdateHistory' => true,
			'historyCount'         => 1,
		);

		// Process records in batches of 100.
		$batch_size     = 100;
		$record_batches = array_chunk( $record_ids, $batch_size );

		foreach ( $record_batches as $batch ) {
			$record_ids_string = implode( ',', $batch );

			$api_result_values_init = apply_filters( 'wtai_generate_product_text', array(), $record_ids_string, $api_settings );

			if ( $api_result_values_init ) {
				// Loop through the api result values init.
				foreach ( $api_result_values_init as $product_id => $api_result_values ) {
					foreach ( $fields as $field_key ) {
						$textid = isset( $api_result_values[ $field_key ][0]['id'] ) ? $api_result_values[ $field_key ][0]['id'] : '';

						if ( $textid ) {
							$has_data_to_transfer = true;
							break 3; // Break out of all loops since we found data.
						}
					}
				}
			}

			// If we found data in this batch, no need to check remaining batches.
			if ( $has_data_to_transfer ) {
				break;
			}
		}

		// Check if alt image ids can be transferred.
		if ( $do_alt_text_transfer && ! $has_data_to_transfer ) {
			$first_product_id = $record_ids[0]; // We use this for getting the language only.

			$alt_image_ids = array();
			foreach ( $record_ids as $product_id ) {
				$product_alt_image_ids = wtai_get_product_image( $product_id );
				if ( $product_alt_image_ids ) {
					$alt_image_ids = array_merge( $alt_image_ids, $product_alt_image_ids );
				}
			}

			if ( $alt_image_ids ) {
				$alt_image_ids = array_unique( $alt_image_ids );
				$alt_image_ids = array_values( $alt_image_ids );
			}

			if ( $alt_image_ids ) {
				$api_alt_results = apply_filters( 'wtai_get_alt_text_for_images', array(), $first_product_id, $alt_image_ids, false );

				if ( $api_alt_results ) {
					foreach ( $api_alt_results as $api_alt_data ) {
						$alt_text_data = $api_alt_data['altText'];
						if ( $alt_text_data && isset( $alt_text_data['id'] ) && '' !== $alt_text_data['id'] ) {
							$has_data_to_transfer = true;
						}
					}
				}
			}
		}

		return $has_data_to_transfer;
	}

	/**
	 * Check if there is data to transfer.
	 *
	 * @param array $record_ids Record IDs.
	 * @param array $fields Fields.
	 * @return bool Whether there is data to transfer.
	 */
	public function has_data_to_transfer_category( $record_ids = array(), $fields = array() ) {
		if ( ! $record_ids || ! $fields ) {
			return false;
		}

		$has_data_to_transfer = false;

		// Define API settings.
		$api_settings = array(
			'fields'               => $fields,
			'includeUpdateHistory' => true,
			'historyCount'         => 1,
		);

		// Process records in batches of 100.
		$batch_size     = 100;
		$record_batches = array_chunk( $record_ids, $batch_size );

		foreach ( $record_batches as $batch ) {
			$record_ids_string = implode( ',', $batch );

			$api_result_values_init = apply_filters( 'wtai_generate_category_text', array(), $record_ids_string, $api_settings );

			if ( $api_result_values_init ) {
				// Loop through the api result values init.
				foreach ( $api_result_values_init as $category_id => $api_result_values ) {
					foreach ( $fields as $field_key ) {
						$textid = isset( $api_result_values[ $field_key ][0]['id'] ) ? $api_result_values[ $field_key ][0]['id'] : '';

						if ( $textid ) {
							$has_data_to_transfer = true;
							break 3; // Break out of all loops since we found data.
						}
					}
				}
			}

			// If we found data in this batch, no need to check remaining batches.
			if ( $has_data_to_transfer ) {
				break;
			}
		}

		return $has_data_to_transfer;
	}

	/**
	 * Check if the bulk transfer is cancelled.
	 *
	 * @param int $current_user_id Current user id.
	 * @return bool Is cancelled.
	 */
	public function is_bulk_transfer_cancelled( $current_user_id = 0 ) {
		if ( ! $current_user_id ) {
			return false;
		}

		$log_file   = 'writextai-bulk-transfer-logs.log';
		$do_logging = $this->is_logging_enabled();

		$current_bulk_transfer_job = $this->get_user_current_request( $current_user_id );

		$is_cancelled = false;
		if ( ! $current_bulk_transfer_job ) {
			$is_cancelled = true;
		}

		return $is_cancelled;
	}

	/**
	 * Get the user current request.
	 *
	 * @param int $current_user_id Current user id.
	 * @return array The user current request.
	 */
	public function get_user_current_request( $current_user_id = 0 ) {
		if ( ! $current_user_id ) {
			return array();
		}

		$request_data = wtai_get_bulk_transfer_request_per_user( $current_user_id );

		return $request_data;
	}

	/**
	 * Check if the site is multilingual.
	 *
	 * @return bool Whether the site is multilingual.
	 */
	public function is_multilingual() {
		$is_multilingual = false;
		// Switch to the desired language.
		if ( function_exists( 'pll_the_languages' ) ) {
			$is_multilingual = true;
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$is_multilingual = true;
		}

		return $is_multilingual;
	}

	/**
	 * Send bulk transfer email to API.
	 *
	 * @param array  $success_ids Success IDs.
	 * @param array  $failed_ids Failed IDs.
	 * @param int    $current_user_id Current user id.
	 * @param string $language Language.
	 * @param string $started_date Started date.
	 * @param array  $skipped_ids Skipped IDs.
	 * @param string $record_type Record type.
	 */
	public function send_bulk_transfer_email_to_api( $success_ids = array(), $failed_ids = array(), $current_user_id = 0, $language = '', $started_date = '', $skipped_ids = array(), $record_type = 'product' ) {
		if ( ! $current_user_id ) {
			return false;
		}

		$user               = get_user_by( 'ID', $current_user_id );
		$current_user_email = $user->user_email;

		$log_file   = 'writextai-bulk-transfer-logs.log';
		$do_logging = $this->is_logging_enabled();

		$email_sent = false;

		if ( $skipped_ids && $success_ids ) {
			// Remove the skipped ids from the success ids.
			$success_ids = array_diff( $success_ids, $skipped_ids );
			$success_ids = array_values( $success_ids );
		}

		$api_record_type = ucfirst( $record_type );

		// Send bulk transfer email to API.
		$types = array();
		if ( $this->is_multilingual() ) {
			$types[]                     = array(
				'type'      => $api_record_type,
				'languages' => array(
					$language => array(
						'success' => $success_ids,
						'failed'  => $failed_ids,
						'skipped' => $skipped_ids,
					),
				),
			);
			$bulk_transfer_email_payload = $types;
		} else {
			$types[]                     = array(
				'type' => $api_record_type,
				'all'  => array(
					'success' => $success_ids,
					'failed'  => $failed_ids,
					'skipped' => $skipped_ids,
				),
			);
			$bulk_transfer_email_payload = $types;
		}

		$bulk_transfer_email_payload = array(
			'actorEmail'  => $current_user_email,
			'startedDate' => $started_date,
			'types'       => $types,
		);

		$bulk_transfer_result = apply_filters( 'wtai_send_bulk_transfer_email_to_api', array(), $bulk_transfer_email_payload );

		if ( 200 === intval( $bulk_transfer_result['http_header'] ) ) {
			$email_sent = true;
			if ( $do_logging ) {
				$this->log( 'Bulk transfer email sent to API > Current User ID: ' . $current_user_id, $log_file );
			}
		} elseif ( $do_logging ) {
				$this->log( 'Bulk transfer email failed sending to API > Current User ID: ' . $current_user_id, $log_file );
		}

		return $email_sent;
	}

	/**
	 * Send the API request to transfer the data.
	 *
	 * @param array $record_ids Record ids.
	 * @param array $fields Fields.
	 * @param int   $current_user_id Current user id.
	 */
	public function send_api_request_to_transfer_data( $record_ids = array(), $fields = array(), $current_user_id = 0 ) {
		if ( ! $current_user_id ) {
			return false;
		}

		if ( ! $record_ids ) {
			return false;
		}

		$log_file = 'writextai-bulk-transfer-logs.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Send API request to transfer data for product > Current User ID: ' . $current_user_id, $log_file );
		}

		$do_alt_text_transfer = in_array( 'alt_text', $fields, true );

		$alt_text_index = array_search( 'alt_text', $fields, true );

		if ( false !== $alt_text_index ) {
			unset( $fields[ $alt_text_index ] );
		}

		$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $record_ids );
		$language = str_replace( '_', '-', $language );

		// Build the API records data.
		$api_records = array();
		foreach ( $record_ids as $record_id ) {
			// Get product image ids.
			$image_ids = array();
			if ( $do_alt_text_transfer ) {
				$image_ids = array( 'all' );
			}

			// Convert the fields to API format.
			$api_fields = array();
			foreach ( $fields as $field_key ) {
				$api_field_key = apply_filters( 'wtai_field_conversion', $field_key, 'product' );
				$api_fields[]  = $api_field_key;
			}

			$api_records[] = array(
				'id'       => $record_id,
				'fields'   => $api_fields,
				'imageIds' => $image_ids,
			);
		}

		$api_payload = array(
			'type'        => 'Product',
			'storeId'     => wtai_get_store_id(),
			'language'    => $language,
			'browserTime' => 0,
			'records'     => $api_records,
		);

		$api_results = apply_filters( 'wtai_send_bulk_transfer_request_to_api', array(), $api_payload );

		return $api_results;
	}

	/**
	 * Send the API request to transfer the data.
	 *
	 * @param array $record_ids Record ids.
	 * @param array $fields Fields.
	 * @param int   $current_user_id Current user id.
	 */
	public function send_api_request_to_transfer_category_data( $record_ids = array(), $fields = array(), $current_user_id = 0 ) {
		if ( ! $current_user_id ) {
			return false;
		}

		if ( ! $record_ids ) {
			return false;
		}

		$log_file = 'writextai-bulk-transfer-logs.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Send API request to transfer data for category > Current User ID: ' . $current_user_id, $log_file );
		}

		$first_category_id = reset( $record_ids );

		$language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $first_category_id );
		$language = str_replace( '_', '-', $language );

		// Build the API records data.
		$api_records = array();
		foreach ( $record_ids as $record_id ) {
			// Convert the fields to API format.
			$api_fields = array();
			foreach ( $fields as $field_key ) {
				$api_field_key = apply_filters( 'wtai_field_conversion', $field_key, 'category' );
				$api_fields[]  = $api_field_key;
			}

			$api_records[] = array(
				'id'     => $record_id,
				'fields' => $api_fields,
			);
		}

		$api_payload = array(
			'type'        => 'Category',
			'storeId'     => wtai_get_store_id(),
			'language'    => $language,
			'browserTime' => 0,
			'records'     => $api_records,
		);

		$api_results = apply_filters( 'wtai_send_bulk_transfer_request_to_api', array(), $api_payload );

		return $api_results;
	}
}

new WTAI_Bulk_Transfer();
