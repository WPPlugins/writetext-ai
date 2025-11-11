<?php
/**
 * WTA Transfer class.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product dashboard class.
 */
class WTAI_Transfer extends WTAI_Init {
	/**
	 * Log file name.
	 *
	 * @var string
	 */
	public $log_file = 'writextai-transfer-logs.log';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wtai_transfer_save_product_template_meta_data', array( $this, 'transfer_save_product_template_meta_data' ), 10, 3 );
		add_action( 'wtai_transfer_save_category_template_meta_data', array( $this, 'transfer_save_category_template_meta_data' ), 10, 3 );
		add_action( 'wtai_transfer_save_alt_texts', array( $this, 'transfer_save_alt_texts' ), 10, 2 );
	}

	/**
	 * Save product template meta data for product.
	 *
	 * @param int   $record_id The record ID.
	 * @param array $fields The fields.
	 * @param array $data_source The data source.
	 */
	public function transfer_save_product_template_meta_data( $record_id = 0, $fields = array(), $data_source = array() ) {
		if ( ! $record_id || ! $fields ) {
			return array();
		}

		// Lets check if fields includes product_description or product_excerpt.
		if ( ! in_array( 'product_description', $fields, true ) && ! in_array( 'product_excerpt', $fields, true ) ) {
			return array();
		}

		$do_logging = $this->is_logging_enabled();

		global $wpdb;

		$field_values = $data_source;

		$block_ids = wtai_get_template_block_ids();

		$current_block_ids_for_field = array();
		$new_block_ids_for_field     = array();

		// Record existing block ids used for this product.
		if ( $block_ids ) {
			foreach ( $fields as $field_key ) {
				if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
					$affected_field_block_key = $field_key;
					if ( 'product_excerpt' === $field_key ) {
						$affected_field_block_key = 'excerpt';
					}

					foreach ( $block_ids as $block_id ) {
						// Add checking if block id has the affected field block key.
						if ( false !== strpos( $block_id, $affected_field_block_key ) ) {
							$current_block_ids_for_field[] = $block_id;
						}
					}
				}
			}
		}

		$meta_values_to_insert = array();
		$meta_values_to_update = array();

		foreach ( $fields as $field_key ) {
			if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
				$field_value = $field_values[ $field_key ]['output'];

				$meta_fields_array = wtai_extract_meta_data_blocks( $field_value, $field_key );

				if ( $meta_fields_array ) {
					foreach ( $meta_fields_array as $meta_field_key => $meta_field_value ) {
						// Lets check if the meta_key already exists in the database.
						$current_value = get_post_meta( $record_id, $meta_field_key, true );

						if ( '' !== $current_value ) {
							$meta_values_to_update[] = array(
								'meta_key'   => $meta_field_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
								'meta_value' => $meta_field_value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
							);
						} else {
							$meta_values_to_insert[] = array(
								'meta_key'   => $meta_field_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
								'meta_value' => $meta_field_value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
							);
						}

						// Add the block id to the meta field key.
						wtai_save_template_block_ids( $meta_field_key );

						$new_block_ids_for_field[] = $meta_field_key;
					}
				}
			}
		}

		if ( $do_logging ) {
			$this->log( 'Product Record ID: ' . $record_id );
			$this->log( 'Meta values to insert: ' . print_r( $meta_values_to_insert, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			$this->log( 'Meta values to update: ' . print_r( $meta_values_to_update, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( $meta_values_to_insert || $meta_values_to_update || $current_block_ids_for_field ) {
			// Start transaction.
			$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			try {
				// Bulk insert for new meta values.
				if ( $meta_values_to_insert ) {
					$insert_values       = array();
					$insert_placeholders = array();

					foreach ( $meta_values_to_insert as $meta_data ) {
						$insert_values[]       = $record_id;
						$insert_values[]       = $meta_data['meta_key'];
						$insert_values[]       = $meta_data['meta_value'];
						$insert_placeholders[] = '(%d, %s, %s)';
					}

					$insert_initial_query = "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES " . implode( ', ', $insert_placeholders );
					$insert_query         = $wpdb->prepare( $insert_initial_query, $insert_values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

					$wpdb->query( $insert_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
				}

				// Bulk update for existing meta values.
				if ( $meta_values_to_update ) {
					$case_statements = array();
					$meta_keys       = array();
					$values          = array();

					foreach ( $meta_values_to_update as $meta_data ) {
						$case_statements[] = $wpdb->prepare( 'WHEN %s THEN %s', $meta_data['meta_key'], $meta_data['meta_value'] );
						$meta_keys[]       = $meta_data['meta_key'];
					}

					if ( ! empty( $case_statements ) ) {
						$case_sql              = implode( ' ', $case_statements );
						$meta_keys_placeholder = implode( ',', array_fill( 0, count( $meta_keys ), '%s' ) );

						$update_query = $wpdb->prepare(
							"UPDATE {$wpdb->postmeta} SET meta_value = CASE meta_key {$case_sql} END WHERE post_id = %d AND meta_key IN ({$meta_keys_placeholder})", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							array_merge( array( $record_id ), $meta_keys )
						);

						$wpdb->query( $update_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
					}
				}

				if ( $current_block_ids_for_field ) {
					// Only delete block IDs that are no longer used.
					$unused_block_ids = array_diff( $current_block_ids_for_field, $new_block_ids_for_field );

					// Single bulk delete query instead of multiple delete_post_meta calls.
					if ( $unused_block_ids ) {
						$unused_block_ids = array_unique( $unused_block_ids );
						$unused_block_ids = array_filter( $unused_block_ids );
						$unused_block_ids = array_values( $unused_block_ids );

						if ( $do_logging ) {
							$this->log( 'Unused block IDs: ' . print_r( $unused_block_ids, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
						}

						// Create placeholders for the IN clause.
						$placeholders = implode( ',', array_fill( 0, count( $unused_block_ids ), '%s' ) );

						// Prepare and execute the bulk delete query.
						$delete_query = $wpdb->prepare(
							"DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key IN ($placeholders)", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							array_merge( array( $record_id ), $unused_block_ids )
						);

						$wpdb->query( $delete_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
					}
				}

				// Commit transaction.
				$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				// Log success.
				if ( $do_logging ) {
					$this->log( 'Product meta data saved successfully.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				}
			} catch ( Exception $e ) {
				$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				// Log error.
				if ( $do_logging ) {
					$this->log( 'Error: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				}
			}
		}
	}

	/**
	 * Save category template meta data.
	 *
	 * @param int   $record_id The record ID.
	 * @param array $fields The fields.
	 * @param array $data_source The data source.
	 */
	public function transfer_save_category_template_meta_data( $record_id = 0, $fields = array(), $data_source = array() ) {
		if ( ! $record_id || ! $fields ) {
			return array();
		}

		// Lets check if fields includes product_description or product_excerpt.
		if ( ! in_array( 'category_description', $fields, true ) ) {
			return array();
		}

		$do_logging = $this->is_logging_enabled();

		global $wpdb;

		$field_values = $data_source;

		$block_ids = wtai_get_template_block_ids();

		$current_block_ids_for_field = array();
		$new_block_ids_for_field     = array();

		if ( $block_ids ) {
			foreach ( $fields as $field_key ) {
				if ( 'category_description' === $field_key ) {
					$affected_field_block_key = $field_key;
					foreach ( $block_ids as $block_id ) {
						if ( false !== strpos( $block_id, $affected_field_block_key ) ) {
							$current_block_ids_for_field[] = $block_id;
						}
					}
				}
			}
		}

		$meta_values_to_insert = array();
		$meta_values_to_update = array();

		foreach ( $fields as $field_key ) {
			if ( 'category_description' === $field_key ) {
				$field_value = $field_values[ $field_key ]['output'];

				$meta_fields_array = wtai_extract_meta_data_blocks( $field_value, $field_key );

				if ( $meta_fields_array ) {
					foreach ( $meta_fields_array as $meta_field_key => $meta_field_value ) {
						$current_value = get_term_meta( $record_id, $meta_field_key, true );

						if ( '' !== $current_value ) {
							$meta_values_to_update[] = array(
								'meta_key'   => $meta_field_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
								'meta_value' => $meta_field_value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
							);
						} else {
							$meta_values_to_insert[] = array(
								'meta_key'   => $meta_field_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
								'meta_value' => $meta_field_value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
							);
						}

						// Add the block id to the meta field key.
						wtai_save_template_block_ids( $meta_field_key );

						$new_block_ids_for_field[] = $meta_field_key;
					}
				}
			}
		}

		if ( $do_logging ) {
			$this->log( 'Category Record ID: ' . $record_id );
			$this->log( 'Meta values to insert: ' . print_r( $meta_values_to_insert, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			$this->log( 'Meta values to update: ' . print_r( $meta_values_to_update, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( $meta_values_to_insert || $meta_values_to_update || $current_block_ids_for_field ) {
			// Start transaction.
			$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			try {
				// Bulk insert for new meta values.
				if ( $meta_values_to_insert ) {
					$insert_values       = array();
					$insert_placeholders = array();

					foreach ( $meta_values_to_insert as $meta_data ) {
						$insert_values[]       = $record_id;
						$insert_values[]       = $meta_data['meta_key'];
						$insert_values[]       = $meta_data['meta_value'];
						$insert_placeholders[] = '(%d, %s, %s)';
					}

					$insert_initial_query = "INSERT INTO {$wpdb->termmeta} (term_id, meta_key, meta_value) VALUES " . implode( ', ', $insert_placeholders );
					$insert_query         = $wpdb->prepare( $insert_initial_query, $insert_values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

					$wpdb->query( $insert_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
				}

				// Bulk update for existing meta values.
				if ( $meta_values_to_update ) {
					$case_statements = array();
					$meta_keys       = array();

					foreach ( $meta_values_to_update as $meta_data ) {
						$case_statements[] = $wpdb->prepare( 'WHEN %s THEN %s', $meta_data['meta_key'], $meta_data['meta_value'] );
						$meta_keys[]       = $meta_data['meta_key'];
					}

					if ( ! empty( $case_statements ) ) {
						$case_sql              = implode( ' ', $case_statements );
						$meta_keys_placeholder = implode( ',', array_fill( 0, count( $meta_keys ), '%s' ) );

						$update_query = $wpdb->prepare(
							"UPDATE {$wpdb->termmeta} SET meta_value = CASE meta_key {$case_sql} END WHERE term_id = %d AND meta_key IN ({$meta_keys_placeholder})", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							array_merge( array( $record_id ), $meta_keys )
						);

						$wpdb->query( $update_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
					}
				}

				if ( $current_block_ids_for_field ) {
					// Only delete block IDs that are no longer used.
					$unused_block_ids = array_diff( $current_block_ids_for_field, $new_block_ids_for_field );

					// Single bulk delete query instead of multiple delete_post_meta calls.
					if ( $unused_block_ids ) {
						$unused_block_ids = array_unique( $unused_block_ids );
						$unused_block_ids = array_filter( $unused_block_ids );
						$unused_block_ids = array_values( $unused_block_ids );

						if ( $do_logging ) {
							$this->log( 'Unused block IDs: ' . print_r( $unused_block_ids, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
						}

						// Create placeholders for the IN clause.
						$placeholders = implode( ',', array_fill( 0, count( $unused_block_ids ), '%s' ) );

						// Prepare and execute the bulk delete query.
						$delete_query = $wpdb->prepare(
							"DELETE FROM {$wpdb->termmeta} WHERE term_id = %d AND meta_key IN ($placeholders)", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
							array_merge( array( $record_id ), $unused_block_ids )
						);

						$wpdb->query( $delete_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
					}
				}

				// Commit transaction.
				$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				// Log success.
				if ( $do_logging ) {
					$this->log( 'Category meta data saved successfully.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				}
			} catch ( Exception $e ) {
				$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				// Log error.
				if ( $do_logging ) {
					$this->log( 'Error: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
				}
			}
		}
	}

	/**
	 * Save alt texts.
	 *
	 * @param array $alt_text_data The alt text data.
	 * @param int   $record_id The record ID.
	 */
	public function transfer_save_alt_texts( $alt_text_data = array(), $record_id = 0 ) {
		if ( ! $alt_text_data ) {
			return array();
		}

		global $wpdb;

		$alt_text_data_to_insert = array();
		$alt_text_data_to_update = array();

		foreach ( $alt_text_data as $alt_text_data_item ) {
			$attachment_id = $alt_text_data_item['attachment_id'];
			$alt_text      = $alt_text_data_item['alt_text'];

			$current_value = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

			if ( '' !== $current_value ) {
				$alt_text_data_to_update[] = array(
					'attachment_id' => $attachment_id,
					'alt_text'      => $alt_text,
				);
			} else {
				$alt_text_data_to_insert[] = array(
					'attachment_id' => $attachment_id,
					'alt_text'      => $alt_text,
				);
			}
		}

		if ( $alt_text_data_to_insert ) {
			$insert_values       = array();
			$insert_placeholders = array();

			foreach ( $alt_text_data_to_insert as $alt_text_data ) {
				$insert_values[]       = $alt_text_data['attachment_id'];
				$insert_values[]       = '_wp_attachment_image_alt';
				$insert_values[]       = $alt_text_data['alt_text'];
				$insert_placeholders[] = '(%d, %s, %s)';
			}

			if ( ! empty( $insert_values ) ) {
				$insert_initial_query = "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES " . implode( ', ', $insert_placeholders );
				$insert_query         = $wpdb->prepare( $insert_initial_query, $insert_values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

				$wpdb->query( $insert_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			}
		}

		if ( $alt_text_data_to_update ) {
			$case_statements = array();
			$post_ids        = array();
			$values          = array();

			foreach ( $alt_text_data_to_update as $alt_text_data ) {
				$case_statements[] = $wpdb->prepare( 'WHEN %d THEN %s', $alt_text_data['attachment_id'], $alt_text_data['alt_text'] );
				$post_ids[]        = $alt_text_data['attachment_id'];
			}

			if ( ! empty( $case_statements ) ) {
				$case_sql             = implode( ' ', $case_statements );
				$post_ids_placeholder = implode( ',', array_fill( 0, count( $post_ids ), '%d' ) );

				$update_query = $wpdb->prepare(
					"UPDATE {$wpdb->postmeta} SET meta_value = CASE post_id {$case_sql} END WHERE post_id IN ({$post_ids_placeholder}) AND meta_key = %s", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared 
					array_merge( $post_ids, array( '_wp_attachment_image_alt' ) )
				);

				$wpdb->query( $update_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			}
		}

		if ( ( $alt_text_data_to_insert || $alt_text_data_to_update ) && $record_id ) {
			$time = strtotime( current_time( 'mysql' ) );
			update_post_meta( $record_id, 'wtai_transfer_date', $time );
		}
	}

	/**
	 * Log message
	 *
	 * @param string $message Message to log.
	 * @param string $log_file Log file name.
	 * @param bool   $seperate_log_by_date Whether to separate by date.
	 */
	public function log( $message, $log_file = 'writextai-transfer-logs.log', $seperate_log_by_date = true ) {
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
}

global $wtai_transfer;
$wtai_transfer = new WTAI_Transfer();
