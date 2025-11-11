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

		add_action( 'wtai_process_background_bulk_transfer', array( $this, 'process_background_bulk_transfer' ), 10, 2 );
		add_action( 'wtai_check_if_bulk_transfer_is_stucked', array( $this, 'check_if_bulk_transfer_is_stucked' ), 10 );

		// Lets create up to 20 action hooks to handle bulk transfer simutalneously in case of a multi user setup.
		$max_cron_job_count = $this->get_max_cron_job_count();
		for ( $i = 1; $i <= $max_cron_job_count; $i++ ) {
			add_action( 'wtai_process_background_bulk_transfer_' . $i, array( $this, 'process_background_bulk_transfer' ), 10, 2 );
		}

		add_action( 'wtai_reschedule_missed_bulk_transfer', array( $this, 'reschedule_missed_bulk_transfer' ), 10, 1 );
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
	 * Process manual bulk transfer.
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
			if ( 'cron' === $bulk_transfer_type ) {
				// Let us schedule a one time cron event to process the bulk transfer.
				$this->schedule_bulk_transfer( $record_ids, $fields, $current_user_id, $queue_number );
			} elseif ( 'api_request' === $bulk_transfer_type ) {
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
			$this->log( 'Do actual record transfer process > Bulk Transfer Type: ' . $bulk_transfer_type . ' > Batch No: ' . $batch_no, $log_file );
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
			$current_requests = wtai_bulk_transfer_completed_products( array( $product_id ), $current_user_id, $batch_no, $skipped_ids, $queue_number, 'running' );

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

					$email_sent = $this->send_bulk_transfer_email_to_api( $completed_ids, array(), $current_user_id, $language, $start_time, $updated_skipped_ids );
				} elseif ( $do_logging ) {
						$this->log( 'Skipped sending bulk transfer email for one item only > Current User ID: ' . $current_user_id, $log_file );
				}

				wtai_remove_bulk_transfer_request_per_user( $current_user_id );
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
	 * Schedule bulk transfer.
	 *
	 * @param array $record_ids Record IDs.
	 * @param array $fields Fields.
	 * @param int   $current_user_id Current user id.
	 * @param int   $queue_number Queue number.
	 */
	public function schedule_bulk_transfer( $record_ids = array(), $fields = array(), $current_user_id = 0, $queue_number = 1 ) {
		if ( ! $record_ids || ! $fields || ! $current_user_id ) {
			return array();
		}

		$log_file = 'writextai-bulk-transfer-logs.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Schedule bulk transfer > Record IDs: ' . implode( ', ', $record_ids ) . ' > Fields: ' . implode( ', ', $fields ) . ' > Current User ID: ' . $current_user_id, $log_file );
		}

		// Force WordPress to reload cron.
		wp_cache_delete( 'cron', 'options' );

		$current_time = strtotime( current_time( 'mysql' ) );

		$schedule_time = time();

		// Schedule a one time cron event to process the bulk transfer.
		$scheduled = wp_schedule_single_event( $schedule_time, 'wtai_process_background_bulk_transfer_' . $queue_number, array( $current_user_id, $queue_number ) );

		if ( $do_logging ) {
			$this->log( 'Scheduled result ' . print_r( $scheduled, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( false === $scheduled ) {
			if ( $do_logging ) {
				$this->log( 'Failed to schedule bulk transfer > Record IDs: ' . implode( ', ', $record_ids ) . ' > Fields: ' . implode( ', ', $fields ) . ' > Current User ID: ' . $current_user_id, $log_file );
			}
		} else {
			$disable_cron_is_defined = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
			// Check if WP-Cron is disabled.
			if ( $disable_cron_is_defined ) {
				// Fallback: trigger via wp-cron.php.
				$cron_url = add_query_arg( 'doing_wp_cron', '', admin_url( 'admin-ajax.php' ) );

				wp_remote_get(
					$cron_url,
					array(
						'timeout'    => 0.01,
						'blocking'   => false,
						'sslverify'  => false,
						'user-agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url(),
					)
				);
			} elseif ( function_exists( 'spawn_cron' ) ) {
					spawn_cron(); // Spawn cron event.
			}
		}

		if ( $do_logging ) {
			$this->log( 'End Schedule bulk transfer > Record IDs: ' . implode( ', ', $record_ids ) . ' > Fields: ' . implode( ', ', $fields ) . ' > Current User ID: ' . $current_user_id, $log_file );
		}
	}


	/**
	 * Process background bulk transfer.
	 *
	 * @param int $current_user_id Current user id.
	 * @param int $queue_number Queue number.
	 */
	public function process_background_bulk_transfer( $current_user_id = 0, $queue_number = 1 ) {
		if ( ! $current_user_id ) {
			return false;
		}

		// Set DOING CRON flag.
		define( 'WTAI_DOING_WP_CRON', true );
		define( 'WTAI_DOING_WP_CRON_BULK_TRANSFER', true );
		define( 'WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID', $current_user_id );

		$log_file = 'writextai-bulk-transfer-logs.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Process background bulk transfer > Current User ID: ' . $current_user_id . ' > Queue Number: ' . $queue_number, $log_file );
		}

		// Create a unique lock key for this specific transfer.
		$lock_key = 'wtai_bulk_transfer_' . $current_user_id . '_' . $queue_number;

		// Check if this specific transfer is already running.
		if ( get_transient( $lock_key ) ) {
			return; // Already running, skip.
		}

		// Set lock for this specific transfer (15 minutes).
		set_transient( $lock_key, time(), 10 * MINUTE_IN_SECONDS );

		// Lets try to reschedule missed bulk transfer for other users.
		do_action( 'wtai_reschedule_missed_bulk_transfer', $current_user_id );

		$request_data = wtai_get_bulk_transfer_request_per_user( $current_user_id );
		$record_ids   = isset( $request_data['record_ids'] ) ? $request_data['record_ids'] : array();
		$fields       = isset( $request_data['fields'] ) ? $request_data['fields'] : array();

		// Maybe create our own cron batching per 10?
		$batch_record_ids = array_chunk( $record_ids, 10 );

		$batch_no = 0;
		foreach ( $batch_record_ids as $batch_record_ids ) {
			$this->do_bulk_transfer( $record_ids, $batch_record_ids, $fields, $batch_no, 'cron', $current_user_id, $queue_number );
			++$batch_no;
		}

		// Release lock after processing.
		delete_transient( $lock_key );

		if ( $do_logging ) {
			$this->log( 'End Process background bulk transfer > Record IDs: ' . implode( ', ', $record_ids ) . ' > Fields: ' . implode( ', ', $fields ) . ' > Current User ID: ' . $current_user_id, $log_file );
		}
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
	 * Check if the user has an active request.
	 *
	 * @param int   $current_user_id Current user id.
	 * @param array $record_ids Record IDs.
	 * @return bool Broadcast message sent.
	 */
	public function send_cancelled_broadcast_message( $current_user_id = 0, $record_ids = array() ) {
		if ( ! $current_user_id ) {
			return false;
		}

		$log_file   = 'writextai-bulk-transfer-logs.log';
		$do_logging = $this->is_logging_enabled();

		$user               = get_user_by( 'ID', $current_user_id );
		$current_user_email = $user->user_email;

		$is_cancelled = $this->is_bulk_transfer_cancelled( $current_user_id );

		$broadcast_message_sent = false;

		if ( $is_cancelled ) {
			// If the bulk transfer job is not found, then we break the loop and send a broadcast that the bulk transfer has been cancelled.
			// Send broadcast that transfer has been cancelled.
			// Broadcast the message to otehr users.
			$broadcast_payload = array(
				'type'                    => 8,
				'subType'                 => 'transfer',
				'id'                      => 'bulk_transfer_' . $current_user_id,
				'userName'                => $current_user_email,
				'recordType'              => 'Product',
				'storeId'                 => wtai_get_store_id(),
				'status'                  => 'Cancelled',
				'startTime'               => '',
				'recordIds'               => $record_ids,
				'queuedIds'               => array(),
				'runningIds'              => array(),
				'completedIds'            => array(),
				'failedIds'               => array(),
				'completed'               => 0,
				'failed'                  => 0,
				'total'                   => 0,
				'language'                => '',
				'batch_no'                => 0,
				'statusDisplay'           => __( 'Cancelled', 'writetext-ai' ),
				'statusDisplaySub'        => '',
				'completedCounterDisplay' => '',
				'metaData'                => array(),
				'queue_number'            => 0,
			);

			$broadcast_result = apply_filters( 'wtai_send_custom_notification', array(), $broadcast_payload );

			if ( $do_logging ) {
				$this->log( 'Bulk transfer job not found, maybe it was cancelled > Current User ID: ' . $current_user_id, $log_file );
			}

			$broadcast_message_sent = true;
		}

		return $broadcast_message_sent;
	}

	/**
	 * Check if the user has an active request.
	 *
	 * @param int   $current_user_id Current user id.
	 * @param array $record_ids Record IDs.
	 * @param array $completed_ids Completed IDs.
	 * @param array $failed_ids Failed IDs.
	 */
	public function send_failed_broadcast_message( $current_user_id = 0, $record_ids = array(), $completed_ids = array(), $failed_ids = array() ) {
		if ( ! $current_user_id ) {
			return false;
		}

		$log_file   = 'writextai-bulk-transfer-logs.log';
		$do_logging = $this->is_logging_enabled();

		$user               = get_user_by( 'ID', $current_user_id );
		$current_user_email = $user->user_email;

		$broadcast_message_sent = false;

		$total_count     = count( $record_ids );
		$completed_count = count( $completed_ids );
		$failed_count    = count( $failed_ids );

		$status_display = '';
		if ( $total_count === $failed_count ) {
			/* translators: %s: Failed text */
			$status_display = wp_kses( '<span class="wtai-bulk-ko-failed-count">' . sprintf( __( '%s failed', 'writetext-ai' ), $failed_count ) . '</span>', 'post' );
		} elseif ( $completed_count > 0 && $failed_count > 0 ) {
			/* translators: %s: Completed text */
			$status_display = wp_kses( '<span class="wtai-bulk-ko-completed-count">' . sprintf( __( '%s successful and ', 'writetext-ai' ), $completed_count ) . '</span>', 'post' );
			/* translators: %s: Failed text */
			$status_display .= wp_kses( '<span class="wtai-bulk-ko-failed-count">' . sprintf( __( '%s failed', 'writetext-ai' ), $failed_count ) . '</span>', 'post' );
		} elseif ( $completed_count === $total_count ) {
			/* translators: %s: Completed text */
			$status_display = wp_kses( '<span class="wtai-bulk-ko-completed-count">' . sprintf( __( '%s successful', 'writetext-ai' ), $completed_count ) . '</span>', 'post' );
		}

		$status_display_sub = '';

		// If the bulk transfer job is not found, then we break the loop and send a broadcast that the bulk transfer has been cancelled.
		// Send broadcast that transfer has been cancelled.
		// Broadcast the message to otehr users.
		$broadcast_payload = array(
			'type'                    => 8,
			'subType'                 => 'transfer',
			'id'                      => 'bulk_transfer_' . $current_user_id,
			'userName'                => $current_user_email,
			'recordType'              => 'Product',
			'storeId'                 => wtai_get_store_id(),
			'status'                  => 'Failed',
			'startTime'               => '',
			'recordIds'               => $record_ids,
			'queuedIds'               => array(),
			'runningIds'              => array(),
			'completedIds'            => $completed_ids,
			'failedIds'               => $failed_ids,
			'completed'               => $completed_count,
			'failed'                  => $failed_count,
			'total'                   => 0,
			'language'                => '',
			'batch_no'                => 0,
			'statusDisplay'           => __( 'Error encountered.', 'writetext-ai' ),
			'statusDisplaySub'        => $status_display_sub,
			'completedCounterDisplay' => $status_display,
			'metaData'                => array(),
			'queue_number'            => 0,
		);

		$broadcast_result = apply_filters( 'wtai_send_custom_notification', array(), $broadcast_payload );

		if ( $do_logging ) {
			$this->log( 'Bulk transfer job not found, maybe it was cancelled > Current User ID: ' . $current_user_id, $log_file );
		}

		return $broadcast_result;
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
	 */
	public function send_bulk_transfer_email_to_api( $success_ids = array(), $failed_ids = array(), $current_user_id = 0, $language = '', $started_date = '', $skipped_ids = array() ) {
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

		// Send bulk transfer email to API.
		$types = array();
		if ( $this->is_multilingual() ) {
			$types[]                     = array(
				'type'      => 'Product',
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
				'type' => 'Product',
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
	 * Check if the bulk transfer is stucked.
	 *
	 * @param int $current_user_id Current user id.
	 * @param int $queue_number Queue number.
	 */
	public function check_if_bulk_transfer_is_stucked_per_user( $current_user_id = 0, $queue_number = 1 ) {
		if ( ! $current_user_id ) {
			return false;
		}

		// Set DOING CRON flag.
		define( 'WTAI_DOING_WP_CRON', true );
		define( 'WTAI_DOING_WP_CRON_BULK_TRANSFER', true );
		define( 'WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID', $current_user_id );

		$log_file   = 'writextai-bulk-transfer-check-logs.log';
		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Check if bulk transfer is stucked > Current User ID: ' . $current_user_id . ' > Queue Number: ' . $queue_number, $log_file );
		}

		$current_bulk_transfer_job = wtai_get_bulk_transfer_request_per_user( $current_user_id );

		if ( ! $current_bulk_transfer_job ) {
			if ( $do_logging ) {
				$this->log( 'Bulk transfer job not found, maybe it is already completed or cancelled > Current User ID: ' . $current_user_id, $log_file );
			}
			return;
		}

		// Lets check the last activity date. If the last activity date is more than 15 minutes ago, then we consider the bulk transfer as completed.
		$last_activity_date = $current_bulk_transfer_job['last_activity_date'];

		$current_time = current_time( 'mysql' );

		if ( $do_logging ) {
			$this->log( 'Last activity date: ' . $last_activity_date, $log_file );
		}

		// Lets assume that if more than 15 minutes has passed since the last activity date, then we consider the bulk transfer as stucked and we need to cancel it.
		$time_difference = strtotime( $current_time ) - strtotime( $last_activity_date );
		$stucked_time    = 15 * 60;

		if ( $time_difference > $stucked_time ) {
			if ( $do_logging ) {
				$this->log( 'Bulk transfer is stucked and we need to cancel it > Current User ID: ' . $current_user_id, $log_file );
			}

			$start_time = isset( $current_bulk_transfer_job['date_bulk_generated'] ) ? $current_bulk_transfer_job['date_bulk_generated'] : '';

			// Convert the started date to UTC. Sample format: 2025-10-06T06:20:17.401Z.
			$start_time = get_gmt_from_date( $start_time, 'Y-m-d\TH:i:s.v\Z' );

			$record_ids    = isset( $current_bulk_transfer_job['record_ids'] ) ? $current_bulk_transfer_job['record_ids'] : array();
			$completed_ids = isset( $current_bulk_transfer_job['completed_ids'] ) ? $current_bulk_transfer_job['completed_ids'] : array();
			$skipped_ids   = isset( $current_bulk_transfer_job['skipped_ids'] ) ? $current_bulk_transfer_job['skipped_ids'] : array();
			$failed_ids    = array_diff( $record_ids, $completed_ids );
			$failed_ids    = array_values( $failed_ids );

			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $record_ids );
			$language = str_replace( '_', '-', $language );

			if ( count( $record_ids ) > 1 ) {
				// Let us send the email to the user.
				$email_sent = $this->send_bulk_transfer_email_to_api( $completed_ids, $failed_ids, $current_user_id, $language, $start_time, $skipped_ids );
			} elseif ( $do_logging ) {
					$this->log( 'Skipped sending bulk transfer email for one item only > Current User ID: ' . $current_user_id, $log_file );
			}

			// Broadcast cancelled message to other users.
			$broadcast_result = $this->send_failed_broadcast_message( $current_user_id, $record_ids, $completed_ids, $failed_ids );

			if ( $do_logging ) {
				$this->log( 'Broadcast cancelled message to other users > Current User ID: ' . $current_user_id . ' > Broadcast Result: ' . print_r( $broadcast_result, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			// Let us cancel the bulk transfer.
			wtai_remove_bulk_transfer_request_per_user( $current_user_id );

			if ( $do_logging ) {
				$this->log( 'Bulk transfer is cancelled > Current User ID: ' . $current_user_id, $log_file );
			}
		} elseif ( $do_logging ) {
			$this->log( 'Bulk transfer is not stucked > Time difference: ' . $time_difference . ' out of ' . $stucked_time, $log_file );
		}

		if ( $do_logging ) {
			$this->log( 'End Check if bulk transfer is completed > Current User ID: ' . $current_user_id, $log_file );
		}
	}

	/**
	 * Check if the bulk transfer is stucked.
	 */
	public function check_if_bulk_transfer_is_stucked() {
		// Set DOING CRON flag.
		define( 'WTAI_DOING_WP_CRON', true );
		define( 'WTAI_DOING_WP_CRON_BULK_TRANSFER', true );

		$log_file   = 'writextai-bulk-transfer-check-logs.log';
		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'START Checking if bulk transfer is stucked', $log_file );
		}

		// Get all bulk transfer requests.
		$bulk_transfer_requests = wtai_get_all_bulk_transfer_products();

		if ( $bulk_transfer_requests ) {
			// Lets also try to resume stuck bulk transfer requests.
			do_action( 'wtai_reschedule_missed_bulk_transfer' );

			foreach ( $bulk_transfer_requests as $bulk_transfer_request ) {
				$this->check_if_bulk_transfer_is_stucked_per_user( $bulk_transfer_request['user_id'], $bulk_transfer_request['queue_number'] );
			}
		} elseif ( $do_logging ) {
				$this->log( 'No bulk transfer requests found', $log_file );
		}

		if ( $do_logging ) {
			$this->log( 'End Checking if bulk transfer is stucked', $log_file );
		}
	}

	/**
	 * Remove the existing stuck cron event.
	 *
	 * @param int $current_user_id Current user id.
	 * @param int $queue_number Queue number.
	 */
	public function remove_existing_stuck_cron_event( $current_user_id = 0, $queue_number = 1 ) {
		if ( ! $current_user_id ) {
			return false;
		}

		if ( $do_logging ) {
			$this->log( 'START REMOVE EXISTING CRON EVENT > Current User ID: ' . $current_user_id . ' > Queue Number: ' . $queue_number, $log_file );
		}

		$is_removed = false;

		$timestamp = wp_next_scheduled( 'wtai_check_if_bulk_transfer_is_stucked', array( $current_user_id, $queue_number ) );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'wtai_check_if_bulk_transfer_is_stucked', array( $current_user_id, $queue_number ) );
			$is_removed = true;
		}

		// Check if the cron event has been created for this queue number.
		$timestamp = wp_next_scheduled( 'wtai_check_if_bulk_transfer_is_stucked_' . $queue_number, array( $current_user_id, $queue_number ) );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'wtai_check_if_bulk_transfer_is_stucked_' . $queue_number, array( $current_user_id, $queue_number ) );
			$is_removed = true;
		}

		if ( $is_removed ) {
			if ( $do_logging ) {
				$this->log( 'Successfully unscheduled event for user: ' . $current_user_id . ' at timestamp: ' . $timestamp, $log_file );
			}
		} elseif ( $do_logging ) {
				$this->log( 'No scheduled event found for user: ' . $current_user_id, $log_file );
		}

		if ( $do_logging ) {
			$this->log( 'END REMOVE EXISTING CRON EVENT > Current User ID: ' . $current_user_id . ' > Queue Number: ' . $queue_number, $log_file );
		}

		return $is_removed;
	}

	/**
	 * Reschedule missed bulk transfer.
	 *
	 * @param int $skip_user_id Skip user id.
	 */
	public function reschedule_missed_bulk_transfer( $skip_user_id = 0 ) {
		$log_file = 'writextai-bulk-transfer-logs-reschedule.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Start Reschedule missed bulk transfer', $log_file );
		}

		// Get all transfer requests.
		$bulk_transfer_jobs = wtai_get_all_bulk_transfer_products();

		if ( $bulk_transfer_jobs ) {
			$current_time        = strtotime( current_time( 'mysql' ) );
			$last_activity_check = 5 * 60;
			foreach ( $bulk_transfer_jobs as $transfer_id => $transfer_data ) {
				$transfer_user_id   = $transfer_data['user_id'];
				$last_activity_date = strtotime( $transfer_data['last_activity_date'] );
				$bulk_transfer_type = $transfer_data['bulk_transfer_type'];
				$queue_number       = $transfer_data['queue_number'];
				$completed_ids      = $transfer_data['completed_ids'];
				$transfer_status    = $transfer_data['status'];
				$force_scheduled    = $transfer_data['force_scheduled'];
				$diff_time          = $current_time - $last_activity_date;

				if ( $skip_user_id && $skip_user_id === $transfer_user_id ) {
					if ( $do_logging ) {
						$this->log( 'Skip user id: ' . $transfer_user_id, $log_file );
					}
					continue;
				}

				if ( 1 === intval( $force_scheduled ) ) {
					if ( $do_logging ) {
						$this->log( 'Already force scheduled, so we do not reschedule it > Current User ID: ' . $transfer_user_id, $log_file );
					}
					continue;
				}

				if ( 'cron' === $bulk_transfer_type ) {
					if ( ! $queue_number ) {
						$queue_number = $this->get_current_queue_number() ? $this->get_current_queue_number() : 1;
					}

					$do_reschedule = false;
					if ( 'pending' === $transfer_status && $diff_time >= $last_activity_check ) {
						// Lets check if there are no scheduled event for this queue number and status is pending.
						// Check if there is no scheduled event for this queue number.
						$timestamp = wp_next_scheduled( 'wtai_process_background_bulk_transfer_' . $queue_number, array( $transfer_user_id, $queue_number ) );
						if ( ! $timestamp ) {
							$do_reschedule = true;
						}
					}

					if ( $do_reschedule ) {
						if ( $do_logging ) {
							$this->log( 'Reschedule bulk transfer > Current User ID: ' . $transfer_user_id . ' > Queue Number: ' . $queue_number, $log_file );
						}

						// Update the force_scheduled flag to 1.
						$transfer_data['force_scheduled'] = 1;

						update_option( 'wtai_bulk_generate_transfers_v2_' . $transfer_user_id, $transfer_data );

						$this->schedule_bulk_transfer( $transfer_data['record_ids'], $transfer_data['fields'], $transfer_user_id, $queue_number );
					}
				} elseif ( $do_logging ) {
						$this->log( 'Bulk transfer is not cron, so we do not reschedule it > Current User ID: ' . $transfer_user_id . ' > Last Activity Date: ' . $last_activity_date . ' > Bulk Transfer Type: ' . $bulk_transfer_type . ' > Diff Time: ' . $diff_time . ' > Queue Number: ' . $queue_number, $log_file );
				}
			}
		}

		if ( $do_logging ) {
			$this->log( 'End Reschedule missed bulk transfer', $log_file );
		}
	}

	/**
	 * Get the max cron job count.
	 *
	 * @return int The max cron job count.
	 */
	public function get_max_cron_job_count() {
		$max_cron_job_count = apply_filters( 'wtai_max_cron_job_count', 20 );
		return $max_cron_job_count;
	}

	/**
	 * Get the next queue number.
	 *
	 * @return int The next queue number.
	 */
	public function get_next_queue_number() {
		// We need to save in an option the current queue number and then increment it by 1 and then rotate it to the first number if it is greater than the max cron job count.
		$current_queue_number = $this->get_current_queue_number();
		$current_queue_number = intval( $current_queue_number );

		if ( ! $current_queue_number ) {
			$current_queue_number = 1;
		} else {
			++$current_queue_number;
		}

		if ( $current_queue_number > $this->get_max_cron_job_count() ) {
			$current_queue_number = 1;
		}

		update_option( 'wtai_current_queue_number_for_bulk_transfer', $current_queue_number );

		return $current_queue_number;
	}

	/**
	 * Get the current queue number.
	 *
	 * @return int The current queue number.
	 */
	public function get_current_queue_number() {
		global $wpdb;

		//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$current_queue_number = $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'wtai_current_queue_number_for_bulk_transfer' LIMIT 1" );
		$current_queue_number = intval( $current_queue_number );

		return $current_queue_number;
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
			$this->log( 'Send API request to transfer data > Current User ID: ' . $current_user_id, $log_file );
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
}

new WTAI_Bulk_Transfer();
