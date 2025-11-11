<?php
/**
 * WTA Auto transfer functions.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product dashboard class.
 */
class WTAI_Auto_Transfer extends WTAI_Init {
	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wtai_daily_auto_transfer_process', array( $this, 'daily_auto_transfer_process_v1' ), 10, 1 );
		add_action( 'wtai_daily_auto_transfer_process_retry', array( $this, 'daily_auto_transfer_process_v1' ), 10, 1 );
	}

	/**
	 * Log message
	 *
	 * @param string $message Message to log.
	 * @param string $log_file Log file name.
	 * @param bool   $seperate_log_by_date Whether to separate by date.
	 */
	public function log( $message, $log_file = 'writextai-auto-transfer-logs.log', $seperate_log_by_date = true ) {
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
	 * Process auto transfer process.
	 *
	 * @param string $source Source of the auto transfer process.
	 */
	public function daily_auto_transfer_process_v1( $source = 'daily' ) {
		// Increase limits for long-running process.
		wp_raise_memory_limit( 'cron' );
		ignore_user_abort( true );

		$start = microtime( true );

		$log_file = 'writextai-auto-transfer-logs-' . $source . '.log';

		$do_logging = $this->is_logging_enabled();
		if ( $do_logging ) {
			$this->log( 'START AUTO TRANSFER CRON. Source: ' . $source . ' > Start Time: ' . gmdate( 'Y-m-d H:i:s' ), $log_file );
		}

		if ( $do_logging ) {
			$this->log( '=== MEMORY DEBUG ===', $log_file );
			$this->log( 'WP_MEMORY_LIMIT: ' . ( defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : 'undefined' ), $log_file );
			$this->log( 'WP_MAX_MEMORY_LIMIT: ' . ( defined( 'WP_MAX_MEMORY_LIMIT' ) ? WP_MAX_MEMORY_LIMIT : 'undefined' ), $log_file );
			$this->log( '=== END DEBUG ===', $log_file );
		}

		$admin_web_token = apply_filters( 'wtai_web_token', '' );

		if ( $do_logging ) {
			$this->log( 'Admin Web Token: ' . $admin_web_token, $log_file );
		}

		if ( $admin_web_token ) {
			if ( 'daily' === $source ) {
				$this->record_daily_auto_transfer_last_activity( 'initialize' );

				// Lets clear the sent email flag when ever a daily cron is triggered.
				update_option( 'wtai_email_sent_for_daily_cron', '' );
				update_option( 'wtai_daily_auto_cron_triggered', '1' );
				update_option( 'wtai_auto_transfer_queue_details', '' );

				// Purposefully not deleting the lock to allow the email to be sent multiple times.
				// This is to ensure that the email is sent even if the cron is triggered multiple times.
			}

			// Process retry cron.
			if ( 'retry' === $source ) {
				$this->process_retry_cron();
				return;
			}

			$batch_chunk_size = 10;

			$wtai_enable_auto_transfer = apply_filters( 'wtai_global_settings', 'wtai_enable_auto_transfer' );
			$auto_transfer_user        = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

			$admin_user = get_user_by( 'ID', $auto_transfer_user );

			wp_set_current_user( $admin_user->ID );

			// Check if the user is premium.
			$account_credit_details = wtai_get_account_credit_details( false, 'daily_auto_transfer_process_v1' );
			$is_premium             = $account_credit_details['is_premium'];

			if ( ! $is_premium ) {
				if ( $do_logging ) {
					$this->log( 'END AUTO TRANSFER CRON > User is not premium, skipping auto transfer > ' . print_r( $account_credit_details, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}
				return;
			}

			$wtai_status     = 'for_transferring';
			$include_history = 'true';

			$record_types = array( 'product', 'category' );

			// Check if using wpml, if yes get all available languages.
			$languages = wtai_get_available_languages();

			$is_wpml         = false;
			$is_polylang     = false;
			$is_multilingual = false;
			// Switch to the desired language.
			if ( function_exists( 'pll_the_languages' ) ) {
				$is_polylang     = true;
				$is_multilingual = true;
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$is_wpml         = true;
				$is_multilingual = true;
			}

			$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
			$current_language = str_replace( '_', '-', $current_language );

			$current_language_code = wtai_get_language_code_from_locale( $current_language );

			if ( $do_logging ) {
				$this->log( 'Available Languages: ' . print_r( $languages, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}

			$installation_source = get_option( 'wtai_installation_source', '' );

			foreach ( $record_types as $record_type ) {
				$this->record_daily_auto_transfer_last_activity( 'start_transfer_per_record_type_' . $record_type );

				if ( $do_logging ) {
					$this->log( 'Start Transferring Record type: ' . $record_type, $log_file );
				}

				if ( 'category' === $record_type ) {
					$wtai_fields           = apply_filters( 'wtai_category_fields', array() );
					$wtai_fields           = array_keys( $wtai_fields );
					$wtai_fields_converted = array();
					foreach ( $wtai_fields as $key => $field ) {
						$wtai_fields_converted[ $field ] = apply_filters( 'wtai_field_conversion', $field, $record_type );
					}

					$auto_transfer_records_tagged = false;
					foreach ( $languages as $language_locale ) {
						$language_array = explode( '-', $language_locale );
						$language_code  = $language_array[0];

						$locale_language_code = wtai_get_language_code_from_locale( $language_locale );

						$this->record_daily_auto_transfer_last_activity( 'start_transfer_per_record_type_per_language_' . $record_type . '_' . $language_locale );

						if ( $is_multilingual ) {
							if ( $is_polylang ) {
								// Switch to the desired language.
								wtai_switch_polylang_language( $locale_language_code );
							} elseif ( $is_wpml ) {
								global $sitepress;

								$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $locale_language_code );
							}
						}

						if ( $do_logging ) {
							$this->log( 'Start Transferring Category Language: ' . $language_locale, $log_file );
						}

						$record_api_data = array();

						if ( $do_logging ) {
							$this->log( 'START FETCHING TEXT FIELDS TRANSFER DATA', $log_file );
						}

						foreach ( $wtai_fields_converted as $field_key => $field ) {
							$api_params = array(
								'status'   => $wtai_status,
								'fields'   => array( $field ),
								'language' => $language_locale,
							);

							$initial_api_ids = apply_filters( 'wtai_generate_category_status', array(), $api_params );

							$this->record_daily_auto_transfer_last_activity( 'start_transferring_record_type_' . $record_type );

							if ( $initial_api_ids ) {
								foreach ( $initial_api_ids as $api_record_id ) {
									$this->record_daily_auto_transfer_last_activity( 'start_fetching_record_type_' . $record_type . '_' . $api_record_id );

									$term_record        = get_term( intval( $api_record_id ), 'product_cat' );
									$term_record_status = '';
									if ( ! is_wp_error( $term_record ) && $term_record ) {
										$term_record_status = 'published';
									} else {
										$term_record_status = 'trash';
									}

									if ( 'trash' !== $term_record_status ) {
										// Check status current post per field.
										$api_status_fields = array(
											'fields'       => array( $field_key ),
											'includeUpdateHistory' => $include_history,
											'historyCount' => 1,
										);

										$api_status_results = apply_filters( 'wtai_generate_category_text', array(), $api_record_id, $api_status_fields );

										if ( isset( $api_status_results[ $api_record_id ][ $field_key ][0]['id'] ) ) {
											$text_id    = $api_status_results[ $api_record_id ][ $field_key ][0]['id'];
											$text_value = $api_status_results[ $api_record_id ][ $field_key ][0]['value'];

											if ( 'category_description' === $field_key ) {
												// Normalize paragraph spacing and attach image data to content.
												$text_value = wtai_normalize_paragraph_spacing( $text_value );
												$text_value = wtai_attach_image_data_to_content( $text_value, 'category', $api_record_id );
											} else {
												$text_value = $text_value;
											}

											$record_api_data[ $api_record_id ][ $field_key ] = array(
												'textId' => $text_id,
												'output' => $text_value,
											);

											// Record text data to queue.
											$queue_text_data = $api_record_id . '|' . $field_key . '|' . $language_locale . '|' . $record_type;
											$this->record_auto_transfer_queue_details( 'category', $queue_text_data, 'queued', false );
										}

										unset( $api_status_results );
									} else {
										// Record text data to queue.
										$queue_text_data = $api_record_id . '|' . $field_key . '|' . $language_locale . '|' . $record_type;
										$this->record_auto_transfer_queue_details( 'category', $queue_text_data, 'queued', true );
									}

									$this->record_daily_auto_transfer_last_activity( 'end_fetching_record_type_' . $record_type . '_' . $api_record_id );
								}
							}

							$this->record_daily_auto_transfer_last_activity( 'end_transferring_record_type_' . $record_type );

							unset( $initial_api_ids );
						}

						if ( $do_logging ) {
							$this->log( 'END FETCHING TEXT FIELDS TRANSFER DATA', $log_file );
						}

						// Do transfer of text fields.
						if ( $record_api_data ) {
							$this->record_daily_auto_transfer_last_activity( 'start_transferring_record_type_' . $record_type );

							$api_transfer_settings = array(
								'browsertime' => 0,
								'token'       => $admin_web_token,
								'publish'     => true,
							);

							$api_transfer_results = apply_filters( 'wtai_stored_generate_category_text', $record_api_data, $api_transfer_settings );

							if ( 200 === intval( $api_transfer_results['http_header'] ) ) {
								foreach ( $record_api_data as $api_record_id => $api_record_data ) {
									foreach ( $api_record_data as $api_record_field_key => $api_record_field_data ) {
										$record_field_value = $api_record_field_data['output'];

										wtai_save_category_field_value( $api_record_id, $api_record_field_key, $record_field_value );

										// Record text data to completed.
										$completed_text_data = $api_record_id . '|' . $api_record_field_key . '|' . $language_locale . '|' . $record_type;
										$this->record_auto_transfer_queue_details( 'category', $completed_text_data, 'completed', false );
									}

									// Record category last activity.
									wtai_record_category_last_activity( $api_record_id, 'transfer' );

									// Lets save the template meta data.
									$template_fields_keys = array_keys( $api_record_data );
									do_action( 'wtai_transfer_save_category_template_meta_data', $api_record_id, $template_fields_keys, $api_record_data );

									// Cleanup Yoast term indexable.
									if ( 'wordpress-seo-premium' === $installation_source || 'wordpress-seo' === $installation_source ) {
										wtai_clean_up_yoast_term_indexable( $api_record_id );
									}
								}

								if ( $do_logging ) {
									$this->log( 'Transferred data ' . print_r( $record_api_data, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
								}

								$auto_transfer_records_tagged = true;
							} else {
								foreach ( $record_api_data as $api_record_id => $api_record_data ) {
									foreach ( $api_record_data as $api_record_field_key => $api_record_field_data ) {
										// Record text data to failed.
										$completed_text_data = $api_record_id . '|' . $api_record_field_key . '|' . $language_locale . '|' . $record_type;
										$this->record_auto_transfer_queue_details( 'category', $completed_text_data, 'completed', true );
									}
								}

								if ( $do_logging ) {
									$this->log( 'Failed to transfer data ' . print_r( $record_api_data, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
								}
							}

							unset( $api_transfer_results );

							$this->record_daily_auto_transfer_last_activity( 'end_transferring_record_type_' . $record_type );
						} elseif ( $do_logging ) {
								$this->log( 'No data to transfer for category', $log_file );
						}

						unset( $record_api_data );

						if ( $is_multilingual ) {
							if ( $is_polylang ) {
								// Switch to the desired language.
								wtai_switch_polylang_language( $current_language_code );
							} elseif ( $is_wpml ) {
								$switch_lang->restore_lang();
							}
						}

						$this->record_daily_auto_transfer_last_activity( 'end_transfer_per_record_type_per_language_' . $record_type . '_' . $language_locale );
					} // End language loop.
				} elseif ( 'product' === $record_type ) {
					$image_ids         = array();
					$image_product_ids = array();

					$wtai_fields = apply_filters( 'wtai_fields', array() );
					$wtai_fields = array_keys( $wtai_fields );

					$wtai_fields[] = 'alt_text';

					$wtai_fields_converted = array();
					foreach ( $wtai_fields as $key => $field ) {
						$wtai_fields_converted[ $field ] = apply_filters( 'wtai_field_conversion', $field, $record_type );
					}

					$email_api_data               = array();
					$auto_transfer_records_tagged = false;
					foreach ( $languages as $language_locale ) {
						$this->record_daily_auto_transfer_last_activity( 'start_transfer_per_record_type_per_language_' . $record_type . '_' . $language_locale );

						$email_api_success_ids = array();
						$email_api_failed_ids  = array();
						$record_api_data       = array();

						$language_array = explode( '-', $language_locale );
						$language_code  = $language_array[0];

						$locale_language_code = wtai_get_language_code_from_locale( $language_locale );

						if ( $is_multilingual ) {
							if ( $is_polylang ) {
								// Switch to the desired language.
								wtai_switch_polylang_language( $locale_language_code );
							} elseif ( $is_wpml ) {
								global $sitepress;

								$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $locale_language_code );
							}
						}

						if ( $do_logging ) {
							$this->log( 'Start Transferring Product Language: ' . $language_locale, $log_file );
						}

						$this->record_daily_auto_transfer_last_activity( 'start_fetching_alt_text_for_record_type_' . $record_type );

						// Get alt image ids.
						foreach ( $wtai_fields_converted as $field_key => $field ) {
							if ( 'alt_text' === $field ) {
								$this->record_daily_auto_transfer_last_activity( 'start_fetching_alt_text_for_record_type_' . $record_type . '_' . $field_key );

								$api_params = array(
									'status'   => $wtai_status,
									'language' => $language_locale,
								);

								$image_ids = apply_filters( 'wtai_get_alt_text_image_status', array(), $api_params );

								$image_product_ids = wtai_get_products_by_image_ids( $image_ids );

								$this->record_daily_auto_transfer_last_activity( 'end_fetching_alt_text_for_record_type_' . $record_type . '_' . $field_key );

								break;
							}
						}

						$this->record_daily_auto_transfer_last_activity( 'end_fetching_alt_text_for_record_type_' . $record_type );

						// Do transfer of alt text fields.
						if ( $image_product_ids ) {
							$store_id = wtai_get_store_id();

							if ( $do_logging ) {
								$this->log( 'Start fetching alt text for product ', $log_file );
							}

							$batch_image_ids    = array();
							$product_image_data = array();
							foreach ( $image_product_ids as $image_product_id ) {
								$this->record_daily_auto_transfer_last_activity( 'start_transferring_alt_text_for_record_type_' . $record_type . '_' . $image_product_id );

								if ( $is_multilingual ) {
									// Check if current product language is the same as the language locale.
									$product_language = apply_filters( 'wtai_language_code_by_product', null, array( $image_product_id ) );
									$product_language = str_replace( '_', '-', $product_language );

									if ( $do_logging ) {
										$this->log( 'Image Product ID: ' . $image_product_id . ' > Product language: ' . $product_language . ' > Language Locale: ' . $language_locale, $log_file );
									}

									if ( $product_language !== $language_locale ) {
										if ( $do_logging ) {
											$this->log( 'Product language is not the same as the language locale, skipping product: ' . $image_product_id . ' > Product Language: ' . $product_language . ' > Language Locale: ' . $language_locale, $log_file );
										}
										continue;
									}
								}

								$data_alt_values_current_init = array();

								$alt_image_ids = wtai_get_product_image( $image_product_id );
								if ( $alt_image_ids ) {
									$this->record_daily_auto_transfer_last_activity( 'start_fetching_alt_text_for_record_type_' . $record_type . '_' . $image_product_id );

									$api_alt_results = apply_filters( 'wtai_get_alt_text_for_images', array(), $image_product_id, $alt_image_ids, false );

									foreach ( $api_alt_results as $api_alt_data ) {
										$alt_text_data = $api_alt_data['altText'];
										if ( $alt_text_data && isset( $alt_text_data['id'] ) ) {
											$api_image_id = $api_alt_data['imageId'];

											if ( in_array( $api_image_id, $image_ids, true ) ) {
												$data_alt_values_current_init[] = array(
													'attachment_id' => $api_image_id,
													'alt_text'      => $alt_text_data['value'],
													'text_id'       => $alt_text_data['id'],
												);

												$batch_image_ids[ $api_image_id ] = array(
													'storeId'  => $store_id,
													'language' => $language_locale,
													'imageId'  => $api_image_id,
													'value'    => $alt_text_data['value'],
													'textId'   => $alt_text_data['id'],
													'publish'  => true,
													'reviewed' => true,
												);

												if ( $do_logging ) {
													$this->log( 'Fetch Image ID: ' . $api_image_id . ' - Alt Text: ' . $alt_text_data['value'], $log_file );
												}
											}
										}
									}

									$this->record_daily_auto_transfer_last_activity( 'end_fetching_alt_text_for_record_type_' . $record_type . '_' . $image_product_id );
								}

								if ( $data_alt_values_current_init ) {
									$product_image_data[ $image_product_id ] = $data_alt_values_current_init;

									// Record image data to queue.
									$queue_image_data = $image_product_id . '|alt_text|' . $language_locale . '|' . $record_type;
									$this->record_auto_transfer_queue_details( 'product', $queue_image_data, 'queued', false );
								}
							} // End foreach.

							if ( $batch_image_ids ) {
								// Split batch_image_ids into chunks of $batch_chunk_size.
								$batch_chunks = array_chunk( $batch_image_ids, $batch_chunk_size );
								$total_chunks = count( $batch_chunks );

								if ( $do_logging ) {
									$this->log( "Processing {$total_chunks} chunks of alt text data (max {$batch_chunk_size} images per chunk) " . print_r( $batch_chunks, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
								}

								$this->record_daily_auto_transfer_last_activity( 'start_image_batch_processing_for_record_type_' . $record_type );

								$successful_chunks = 0;
								$failed_chunks     = 0;

								foreach ( $batch_chunks as $chunk_index => $image_batch_chunk ) {
									if ( $do_logging ) {
										$chunk_size = count( $image_batch_chunk );
										$this->log( 'Processing chunk ' . ( $chunk_index + 1 ) . "/{$total_chunks} with {$chunk_size} images", $log_file );
									}

									// Process this chunk.
									$results_alt_init = apply_filters( 'wtai_save_alt_text_for_image_batch_api', array(), $image_batch_chunk );

									if ( 200 === intval( $results_alt_init['http_header'] ) ) {
										++$successful_chunks;

										// Only process product_image_data for images in this chunk.
										if ( $product_image_data ) {
											$chunk_image_ids = array_column( $image_batch_chunk, 'imageId' );

											$alt_text_data_to_save = array();
											foreach ( $product_image_data as $image_product_id => $data_alt_values ) {
												foreach ( $data_alt_values as $data_alt_value ) {
													$attachment_id = $data_alt_value['attachment_id'];
													$alt_text      = $data_alt_value['alt_text'];
													$text_id       = $data_alt_value['text_id'];

													// Only update if this image was in the current chunk.
													if ( in_array( $attachment_id, $chunk_image_ids, true ) ) {
														// Update alt text value in platform.
														$alt_text_data_to_save[] = array(
															'attachment_id' => $attachment_id,
															'alt_text' => $alt_text,
														);

														// Record image data to completed.
														$completed_image_data = $image_product_id . '|alt_text|' . $language_locale . '|' . $record_type;
														$this->record_auto_transfer_queue_details( 'product', $completed_image_data, 'completed', false );

														if ( $do_logging ) {
															$this->log( 'Transferred alt text image: ' . $attachment_id . ' > ' . print_r( $data_alt_value, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
														}
													}
												}

												if ( $alt_text_data_to_save ) {
													do_action( 'wtai_transfer_save_alt_texts', $alt_text_data_to_save, $image_product_id );
												}
											}
										}

										if ( $do_logging ) {
											$this->log( 'Successfully transferred chunk ' . ( $chunk_index + 1 ) . ' with ' . count( $image_batch_chunk ) . ' images ' . print_r( $image_batch_chunk, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
										}
									} else {
										++$failed_chunks;

										// Mark products in this chunk as failed.
										if ( $product_image_data ) {
											$chunk_image_ids = array_column( $image_batch_chunk, 'imageId' );

											foreach ( $product_image_data as $image_product_id => $data_alt_values ) {
												$product_has_failed_images = false;

												foreach ( $data_alt_values as $data_alt_value ) {
													$attachment_id = $data_alt_value['attachment_id'];

													if ( in_array( $attachment_id, $chunk_image_ids, true ) ) {
														$product_has_failed_images = true;
														break;
													}
												}

												// Record image data to failed.
												$completed_image_data = $image_product_id . '|alt_text|' . $language_locale . '|' . $record_type;
												$this->record_auto_transfer_queue_details( 'product', $completed_image_data, 'completed', true );
											}
										}

										if ( $do_logging ) {
											$this->log( 'Failed to transfer chunk ' . ( $chunk_index + 1 ) . ' with ' . count( $image_batch_chunk ) . ' images. Response: ' . print_r( $results_alt_init, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
										}
									}

									unset( $results_alt_init );

									// Optional: Add a small delay between chunks to avoid overwhelming the API.
									if ( $chunk_index < $total_chunks - 1 ) {
										usleep( 50000 ); // 0.05 second delay.
									}
								} // End foreach.

								unset( $batch_chunks );

								if ( $do_logging ) {
									$this->log( "Completed alt text batch processing. Successful chunks: {$successful_chunks}/{$total_chunks}, Failed chunks: {$failed_chunks}/{$total_chunks}", $log_file );
								}

								// Set auto_transfer_records_tagged if any chunk was successful.
								if ( $successful_chunks > 0 ) {
									$auto_transfer_records_tagged = true;
								}

								// Cleanup after each chunk.
								unset( $batch_image_ids );
								unset( $batch_chunks );

								if ( function_exists( 'gc_collect_cycles' ) ) {
									gc_collect_cycles();
								}

								$this->record_daily_auto_transfer_last_activity( 'end_image_batch_processing_for_record_type_' . $record_type );
							}

							unset( $batch_image_ids );
							unset( $product_image_data );
						}

						unset( $image_product_ids );

						$this->record_daily_auto_transfer_last_activity( 'start_fetching_and_transferring_text_fields_for_record_type_' . $record_type );

						if ( $do_logging ) {
							$this->log( 'STARTING FETCHING AND TRANSFERING TEXT FIELDS', $log_file );
						}

						$t_ctr        = 0;
						$record_count = 0;

						$api_params = array(
							'status'   => $wtai_status,
							'language' => $language_locale,
							'pageSize' => 9999,
						);

						$initial_api_ids = apply_filters( 'wtai_generate_product_status', array(), $api_params, '', true );

						if ( $initial_api_ids ) {
							$record_api_data = array();

							// Save the QUEUE DETAILS for the initial API IDs.
							foreach ( $initial_api_ids as $api_record_data ) {
								$api_record_id = $api_record_data['recordId'];
								$api_field_key = $api_record_data['field'];

								$field_key = apply_filters( 'wtai_field_conversion', $api_field_key, $record_type );

								$record_status = get_post_status( $api_record_id );

								if ( 'trash' !== $record_status && '' !== $record_status ) {
									// Check status current post per field.
									$api_status_fields = array(
										'fields'       => array( $field_key ),
										'includeUpdateHistory' => $include_history,
										'historyCount' => 1,
									);

									$api_status_results = apply_filters( 'wtai_generate_product_text', array(), $api_record_id, $api_status_fields );

									if ( isset( $api_status_results[ $api_record_id ][ $field_key ][0]['id'] ) ) {
										$text_id    = $api_status_results[ $api_record_id ][ $field_key ][0]['id'];
										$text_value = $api_status_results[ $api_record_id ][ $field_key ][0]['value'];

										$text_value = wtai_remove_trailing_new_lines( $text_value );

										if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
											// Normalize paragraph spacing and attach image data to content.
											$text_value = wtai_normalize_paragraph_spacing( $text_value );
											$text_value = wtai_attach_image_data_to_content( $text_value, 'product', $api_record_id );
										} else {
											$text_value = $text_value;
										}

										$record_api_data[ $api_record_id ][ $field_key ] = array(
											'textId' => $text_id,
											'output' => $text_value,
										);

										// Record text data to queue.
										$queue_text_data = $api_record_id . '|' . $field_key . '|' . $language_locale . '|' . $record_type;
										$this->record_auto_transfer_queue_details( 'product', $queue_text_data, 'queued', false );

										$this->log( 'Record ID: ' . $api_record_id . ' > Field Key: ' . $field_key . ' > Text ID: ' . $text_id . ' > Text Value: ' . $text_value, $log_file );
									} else {
										$this->log( 'Record ID: ' . $api_record_id . ' > Field Key: ' . $field_key . ' > No text ID found', $log_file );
									}

									unset( $api_status_results );
								} else {
									// Record text data to failed.
									$completed_text_data = $api_record_id . '|' . $field_key . '|' . $language_locale . '|' . $record_type;
									$this->record_auto_transfer_queue_details( 'product', $completed_text_data, 'queued', true );
								}

								// Optional: Add a small delay between chunks to avoid overwhelming the API.
								if ( 0 === ( $t_ctr % 100 ) ) {
									usleep( 50000 ); // 0.05 second delay.
								}

								++$t_ctr;
							}

							if ( $do_logging ) {
								$this->log( 'Start Transferring data to API and WP', $log_file );
							}

							// Start transferring data to WP first.
							foreach ( $record_api_data as $record_id => $record_data ) {
								$combined_fields_for_saving = array();

								if ( $do_logging ) {
									$this->log( 'Transferring record ID: ' . $record_id . ' > ' . print_r( $record_data, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
								}

								foreach ( $record_data as $record_field_key => $record_field_data ) {
									$record_field_value = $record_field_data['output'];

									if ( 'product_description' === $record_field_key || 'product_excerpt' === $record_field_key ) {
										$combined_fields_for_saving[ $record_field_key ] = array(
											'field_value' => $record_field_value,
											'last_activity' => 'transfer',
										);
									} else {
										wtai_save_on_the_field( $record_id, $record_field_key, $record_field_value );
									}

									// Record text data to completed.
									$completed_text_data = $record_id . '|' . $record_field_key . '|' . $language_locale . '|' . $record_type;
									$this->record_auto_transfer_queue_details( 'product', $completed_text_data, 'completed', false );
								}

								// Save product description and excerpt together to prevent issue with table locking.
								if ( $combined_fields_for_saving ) {
									wtai_save_product_description_and_excerpt( $record_id, $combined_fields_for_saving );
								}

								// Record last date activity.
								wtai_record_product_last_activity( $record_id, 'transfer' );

								// Lets save the template meta data.
								do_action( 'wtai_transfer_save_product_template_meta_data', $record_id, $wtai_fields, $record_data );

								if ( $do_logging ) {
									$this->log( 'Transferred text for record ID: ' . $record_id . ' > ' . print_r( $record_data, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
								}

								// Start transferring data to API.
								$api_transfer_settings = array(
									'browsertime' => 0,
									'token'       => $admin_web_token,
									'publish'     => true,
								);

								$api_record_data = array(
									$record_id => $record_data,
								);

								$api_transfer_results = apply_filters( 'wtai_stored_generate_text', $api_record_data, $api_transfer_settings );

								if ( 200 === intval( $api_transfer_results['http_header'] ) ) {
									if ( $do_logging ) {
										$this->log( 'Successfully transferred data to API: ' . print_r( $api_record_data, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
									}
								} elseif ( $do_logging ) {
										$this->log( 'Failed to transfer data to API: ' . print_r( $api_record_data, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions

								}

								// End transferring data to API.

								++$record_count;
							}

							if ( $do_logging ) {
								$this->log( 'End Transferring data to API', $log_file );
							}

							// End transferring data to WP first.

							$record_api_data = array();
							$record_count    = 0;

							unset( $record_api_data );
							unset( $api_transfer_results );

							if ( function_exists( 'gc_collect_cycles' ) ) {
								gc_collect_cycles();
							}

							// Optional: Add a small delay between chunks to avoid overwhelming the API.
							usleep( 50000 ); // 0.05 second delay.
						}

						unset( $initial_api_ids );

						$this->record_daily_auto_transfer_last_activity( 'end_fetching_and_transferring_text_fields_for_record_type_' . $record_type );

						if ( $do_logging ) {
							$this->log( 'END FETCHING AND TRANSFERING TEXT FIELDS', $log_file );
						}

						// Log no data to transfer.
						if ( $do_logging && ! $image_product_ids && ! $record_api_data ) {
							$this->log( 'No data to transfer for product', $log_file );
						}

						$this->record_daily_auto_transfer_last_activity( 'end_transfer_per_record_type_per_language_' . $record_type . '_' . $language_locale );

						if ( $is_multilingual ) {
							if ( $is_polylang ) {
								// Switch to the desired language.
								wtai_switch_polylang_language( $current_language_code );
							} elseif ( $is_wpml ) {
								$switch_lang->restore_lang();
							}
						}
					} // End language loop.

					unset( $record_api_data );
				} // End product loop.

				$this->record_daily_auto_transfer_last_activity( 'end_transfer_' . $record_type );

				if ( $do_logging ) {
					$this->log( 'End Transferring Record type: ' . $record_type, $log_file );
				}
			} // End record type loop.

			// Trigger completed email if all records are completed.
			if ( $this->is_all_records_completed( $source ) ) {
				if ( $do_logging ) {
					$this->log( 'Trigger completed email via daily cron.', $log_file );
				}

				$this->trigger_completed_email( $source );

				$this->record_daily_auto_transfer_last_activity( 'completed email via daily cron is triggered.' );
			}
		} elseif ( $do_logging ) {
			$this->log( 'Failed to get admin web token', $log_file );
		}

		$this->record_daily_auto_transfer_last_activity( 'end_auto_transfer_cron_process_' . $source );

		$time_elapsed_secs = microtime( true ) - $start;

		if ( $do_logging ) {
			$this->log( 'END AUTO TRANSFER CRON. Source: ' . $source . ' > End Time: ' . gmdate( 'Y-m-d H:i:s' ) . ' > Time taken: ' . $time_elapsed_secs . ' seconds', $log_file );
		}
	}

	/**
	 * Get auto transfer details.
	 *
	 * @return array Auto transfer details.
	 */
	public function get_auto_transfer_details() {
		$wtai_auto_transfer_queue_details = get_option( 'wtai_auto_transfer_queue_details' );

		if ( ! $wtai_auto_transfer_queue_details ) {
			$wtai_auto_transfer_queue_details = array();
		}

		// Ensure values are unique.
		if ( isset( $wtai_auto_transfer_queue_details['product_ids'] ) ) {
			$wtai_auto_transfer_queue_details['product_ids'] = array_unique( $wtai_auto_transfer_queue_details['product_ids'] );
			$wtai_auto_transfer_queue_details['product_ids'] = array_values( $wtai_auto_transfer_queue_details['product_ids'] );
		}

		if ( isset( $wtai_auto_transfer_queue_details['category_ids'] ) ) {
			$wtai_auto_transfer_queue_details['category_ids'] = array_unique( $wtai_auto_transfer_queue_details['category_ids'] );
			$wtai_auto_transfer_queue_details['category_ids'] = array_values( $wtai_auto_transfer_queue_details['category_ids'] );
		}

		if ( isset( $wtai_auto_transfer_queue_details['failed_product_ids'] ) ) {
			$wtai_auto_transfer_queue_details['failed_product_ids'] = array_unique( $wtai_auto_transfer_queue_details['failed_product_ids'] );
			$wtai_auto_transfer_queue_details['failed_product_ids'] = array_values( $wtai_auto_transfer_queue_details['failed_product_ids'] );
		}

		if ( isset( $wtai_auto_transfer_queue_details['failed_category_ids'] ) ) {
			$wtai_auto_transfer_queue_details['failed_category_ids'] = array_unique( $wtai_auto_transfer_queue_details['failed_category_ids'] );
			$wtai_auto_transfer_queue_details['failed_category_ids'] = array_values( $wtai_auto_transfer_queue_details['failed_category_ids'] );
		}

		if ( isset( $wtai_auto_transfer_queue_details['queued_ids'] ) ) {
			$wtai_auto_transfer_queue_details['queued_ids'] = array_unique( $wtai_auto_transfer_queue_details['queued_ids'] );
			$wtai_auto_transfer_queue_details['queued_ids'] = array_values( $wtai_auto_transfer_queue_details['queued_ids'] );
		}

		if ( isset( $wtai_auto_transfer_queue_details['completed_ids'] ) ) {
			$wtai_auto_transfer_queue_details['completed_ids'] = array_unique( $wtai_auto_transfer_queue_details['completed_ids'] );
			$wtai_auto_transfer_queue_details['completed_ids'] = array_values( $wtai_auto_transfer_queue_details['completed_ids'] );
		}

		return $wtai_auto_transfer_queue_details;
	}

	/**
	 * Record auto transfer queue details.
	 *
	 * @param string $record_type Record type.
	 * @param string $record_value Record value.
	 * @param string $record_status Record status.
	 * @param bool   $is_failed Is failed.
	 */
	public function record_auto_transfer_queue_details( $record_type = 'product', $record_value = '', $record_status = 'queued', $is_failed = false ) {
		if ( ! $record_value ) {
			return;
		}

		$wtai_auto_transfer_queue_details = $this->get_auto_transfer_details();

		if ( ! $wtai_auto_transfer_queue_details ) {
			$wtai_auto_transfer_queue_details = array();

			$wtai_auto_transfer_queue_details['product_ids']         = array();
			$wtai_auto_transfer_queue_details['failed_product_ids']  = array();
			$wtai_auto_transfer_queue_details['category_ids']        = array();
			$wtai_auto_transfer_queue_details['failed_category_ids'] = array();
			$wtai_auto_transfer_queue_details['queued_ids']          = array();
			$wtai_auto_transfer_queue_details['completed_ids']       = array();
			$wtai_auto_transfer_queue_details['start_date']          = current_time( 'Y-m-d H:i:s' );
			$wtai_auto_transfer_queue_details['modified_date']       = current_time( 'Y-m-d H:i:s' );
		}

		$product_list         = $wtai_auto_transfer_queue_details['product_ids'];
		$category_list        = $wtai_auto_transfer_queue_details['category_ids'];
		$failed_product_list  = $wtai_auto_transfer_queue_details['failed_product_ids'];
		$failed_category_list = $wtai_auto_transfer_queue_details['failed_category_ids'];

		if ( ! $product_list ) {
			$product_list = array();
		}

		if ( ! $category_list ) {
			$category_list = array();
		}

		if ( ! $failed_product_list ) {
			$failed_product_list = array();
		}

		if ( ! $failed_category_list ) {
			$failed_category_list = array();
		}

		if ( 'product' === $record_type ) {
			if ( $is_failed ) {
				if ( ! in_array( $record_value, $failed_product_list, true ) ) {
					$failed_product_list[] = $record_value;
				}
			} elseif ( ! in_array( $record_value, $product_list, true ) ) {
					$product_list[] = $record_value;
			}
		} elseif ( 'category' === $record_type ) {
			if ( $is_failed ) {
				if ( ! in_array( $record_value, $failed_category_list, true ) ) {
					$failed_category_list[] = $record_value;
				}
			} elseif ( ! in_array( $record_value, $category_list, true ) ) {
					$category_list[] = $record_value;
			}
		}

		$queued_list    = $wtai_auto_transfer_queue_details['queued_ids'];
		$completed_list = $wtai_auto_transfer_queue_details['completed_ids'];

		if ( ! $queued_list ) {
			$queued_list = array();
		}

		if ( ! $completed_list ) {
			$completed_list = array();
		}

		if ( 'queued' === $record_status ) {
			if ( ! in_array( $record_value, $queued_list, true ) ) {
				$queued_list[] = $record_value;
			}
		} elseif ( 'completed' === $record_status ) {
			if ( ! in_array( $record_value, $completed_list, true ) ) {
				$completed_list[] = $record_value;
			}
		}

		$wtai_auto_transfer_queue_details['modified_date'] = current_time( 'Y-m-d H:i:s' );

		$wtai_auto_transfer_queue_details['product_ids']         = $product_list;
		$wtai_auto_transfer_queue_details['category_ids']        = $category_list;
		$wtai_auto_transfer_queue_details['failed_product_ids']  = $failed_product_list;
		$wtai_auto_transfer_queue_details['failed_category_ids'] = $failed_category_list;
		$wtai_auto_transfer_queue_details['queued_ids']          = $queued_list;
		$wtai_auto_transfer_queue_details['completed_ids']       = $completed_list;

		update_option( 'wtai_auto_transfer_queue_details', $wtai_auto_transfer_queue_details );

		$this->record_daily_auto_transfer_last_activity( 'record_auto_transfer_queue_details_' . $record_type . '_' . $record_value . '_' . $record_status . '_' . $is_failed );
	}

	/**
	 * Check if all records are completed.
	 *
	 * @param string $source Source of the check.
	 *
	 * @return bool True if all records are completed, false otherwise.
	 */
	public function is_all_records_completed( $source = 'daily' ) {
		$log_file = 'writextai-auto-transfer-logs-' . $source . '.log';

		$do_logging = $this->is_logging_enabled();

		$wtai_auto_transfer_queue_details = $this->get_auto_transfer_details();

		$queued_ids    = $wtai_auto_transfer_queue_details['queued_ids'];
		$completed_ids = $wtai_auto_transfer_queue_details['completed_ids'];

		// Get unique queued and completed ids.
		$unique_queued_ids    = array();
		$unique_completed_ids = array();

		foreach ( $queued_ids as $queued_data ) {
			$data_array = explode( '|', $queued_data );
			$data_id    = $data_array[0] . '|' . $data_array[3];

			if ( ! in_array( $data_id, $unique_queued_ids, true ) ) {
				$unique_queued_ids[] = $data_id;
			}
		}

		foreach ( $completed_ids as $completed_data ) {
			$data_array = explode( '|', $completed_data );
			$data_id    = $data_array[0] . '|' . $data_array[3];

			if ( ! in_array( $data_id, $unique_completed_ids, true ) ) {
				$unique_completed_ids[] = $data_id;
			}
		}

		// Check if there are still queued for transfer items in the API.
		$wtai_status     = 'for_transferring';
		$include_history = 'true';

		$record_types            = array( 'product', 'category' );
		$has_queued_for_transfer = false;
		foreach ( $record_types as $record_type ) {
			$api_params = array(
				'status'   => $wtai_status,
				'pageSize' => 1,
			);

			$image_ids = array();
			if ( 'category' === $record_type ) {
				$initial_api_ids = apply_filters( 'wtai_generate_category_status', array(), $api_params, '', false );
			} elseif ( 'product' === $record_type ) {
				$initial_api_ids = apply_filters( 'wtai_generate_product_status', array(), $api_params, '', false, false );

				$api_params = array(
					'status'   => $wtai_status,
					'pageSize' => 1,
				);

				$image_ids = apply_filters( 'wtai_get_alt_text_image_status', array(), $api_params, '', false );
			}

			if ( $initial_api_ids ) {
				if ( $do_logging ) {
					$this->log( 'image_ids: ' . print_r( $image_ids, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
					$this->log( 'initial_api_ids: ' . print_r( $initial_api_ids, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}

				$has_queued_for_transfer = true;
				break;
			}
		}

		$is_all_records_completed = false;
		if ( $unique_queued_ids && count( $unique_queued_ids ) === count( $unique_completed_ids ) && ! $has_queued_for_transfer ) {
			$is_all_records_completed = true;
		}

		if ( $do_logging ) {
			$this->log( 'Is all records completed: ' . $is_all_records_completed, $log_file );
			$this->log( 'Unique queued ids: ' . print_r( $unique_queued_ids, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			$this->log( 'Unique completed ids: ' . print_r( $unique_completed_ids, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			$this->log( 'Has queued for transfer: ' . $has_queued_for_transfer, $log_file );
		}

		return $is_all_records_completed;
	}

	/**
	 * Get queued IDs.
	 *
	 * @return array Queued IDs.
	 */
	public function get_queued_ids() {
		$wtai_auto_transfer_queue_details = $this->get_auto_transfer_details();
		$queued_ids                       = $wtai_auto_transfer_queue_details['queued_ids'];
		return $queued_ids;
	}

	/**
	 * Get completed IDs.
	 *
	 * @return array Completed IDs.
	 */
	public function get_completed_ids() {
		$wtai_auto_transfer_queue_details = $this->get_auto_transfer_details();
		$completed_ids                    = $wtai_auto_transfer_queue_details['completed_ids'];
		return $completed_ids;
	}

	/**
	 * Trigger completed email.
	 *
	 * @param string $source Source of the email.
	 */
	public function trigger_completed_email( $source = 'daily' ) {
		$log_file = 'writextai-auto-transfer-logs-' . $source . '.log';

		$do_logging = $this->is_logging_enabled();

		// Use a transient as a lock mechanism.
		$lock_key      = 'wtai_auto_transfer_email_sending_lock';
		$lock_duration = 1800; // 30 minutes.

		// Try to acquire the lock.
		if ( false === get_transient( $lock_key ) ) {
			// Set the lock.
			set_transient( $lock_key, $source, $lock_duration );
		} else {
			// Lock exists, check if it's from a different source.
			$lock_source = get_transient( $lock_key );
			if ( $lock_source !== $source ) {
				if ( $do_logging ) {
					$this->log( "Email sending locked by {$lock_source}, skipping {$source}", $log_file );
				}
				return;
			}
		}

		// Check if any email was sent recently (regardless of source).
		$last_email_time = get_option( 'wtai_last_email_sent_time', '' );
		if ( ! $last_email_time ) {
			$last_email_time = 0;
		} else {
			$last_email_time = intval( $last_email_time );
		}

		$current_time    = strtotime( current_time( 'mysql' ) );
		$throttle_period = 300; // 5 minutes

		if ( ( $current_time - $last_email_time ) < $throttle_period ) {
			if ( $do_logging ) {
				$this->log( "Email throttled - sent within last {$throttle_period} seconds (source: {$source})", $log_file );
			}
			return;
		}

		$is_daily_email_sent = get_option( 'wtai_email_sent_for_daily_cron' );
		if ( 'yes' === $is_daily_email_sent ) {
			if ( $do_logging ) {
				$this->log( 'Daily email already sent!', $log_file );
			}

			return;
		}

		if ( ! $this->is_all_records_completed( $source ) ) {
			return;
		}

		$email_consolidated_payload = $this->build_email_consolidated_payload( $source );

		if ( $email_consolidated_payload ) {
			// Send email to API.
			$send_email_results = apply_filters( 'wtai_send_auto_transfer_email_to_api', array(), $email_consolidated_payload );

			if ( 200 === intval( $send_email_results['http_header'] ) ) {
				if ( $do_logging ) {
					$this->log( 'Email sent via ' . $source . ' > ' . print_r( $email_consolidated_payload, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}
			} elseif ( $do_logging ) {
					$this->log( 'Failed to send email via ' . $source . ' > ' . print_r( $email_consolidated_payload, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
		} elseif ( $do_logging ) {
			$this->log( 'No email consolidated payload via ' . $source, $log_file );
		}

		$start_time = $wtai_auto_transfer_queue_details['start_date'];
		$start_time = strtotime( $start_time );

		$duration = microtime( true ) - $start_time;
		$duration = round( $duration, 2 );

		// Delete the auto transfer queue details.
		$this->delete_auto_transfer_queue_details();

		// Set email sent for daily cron flag to prevent duplicate email.
		$this->set_email_sent_for_daily_cron_flag( $source );

		// After successful email send OR at the end of the method.
		delete_transient( $lock_key );

		update_option( 'wtai_daily_auto_cron_triggered', '' );
		update_option( 'wtai_last_email_sent_time', $current_time );

		if ( $do_logging ) {
			$this->log( 'Auto transfer completed in via ' . $source . ' in ' . $duration . ' seconds', $log_file );
		}
	}

	/**
	 * Build email consolidated payload.
	 *
	 * @param string $source Source of the email.
	 * @return array Email consolidated payload.
	 */
	public function build_email_consolidated_payload( $source = 'daily' ) {
		$email_consolidated_payload = array();

		$auto_transfer_details = $this->get_auto_transfer_details();

		$completed_ids = isset( $auto_transfer_details['completed_ids'] ) ? $auto_transfer_details['completed_ids'] : array();
		$queued_ids    = isset( $auto_transfer_details['queued_ids'] ) ? $auto_transfer_details['queued_ids'] : array();

		$product_ids         = isset( $auto_transfer_details['product_ids'] ) ? $auto_transfer_details['product_ids'] : array();
		$category_ids        = isset( $auto_transfer_details['category_ids'] ) ? $auto_transfer_details['category_ids'] : array();
		$failed_product_ids  = isset( $auto_transfer_details['failed_product_ids'] ) ? $auto_transfer_details['failed_product_ids'] : array();
		$failed_category_ids = isset( $auto_transfer_details['failed_category_ids'] ) ? $auto_transfer_details['failed_category_ids'] : array();

		$success_product_ids = array();
		foreach ( $product_ids as $product_data ) {
			$product_data_array    = explode( '|', $product_data );
			$success_product_ids[] = $product_data_array[0];
		}

		$success_category_ids = array();
		foreach ( $category_ids as $category_data ) {
			$category_data_array    = explode( '|', $category_data );
			$success_category_ids[] = $category_data_array[0];
		}

		$failed_product_ids = array();
		foreach ( $failed_product_ids as $failed_product_data ) {
			$failed_product_data_array = explode( '|', $failed_product_data );
			$failed_product_ids[]      = $failed_product_data_array[0];
		}

		$failed_category_ids = array();
		foreach ( $failed_category_ids as $failed_category_data ) {
			$failed_category_data_array = explode( '|', $failed_category_data );
			$failed_category_ids[]      = $failed_category_data_array[0];
		}

		if ( 'retry' === $source ) {
			// Get all queued ids that are not in the completed ids and add them to the failed ids.
			$failed_queued_details = array_diff( $queued_ids, $completed_ids );

			foreach ( $failed_queued_details as $failed_queued_detail ) {
				$failed_queued_detail_array = explode( '|', $failed_queued_detail );

				if ( 'product' === $failed_queued_detail_array[1] ) {
					$failed_product_ids[] = $failed_queued_detail_array[0];
				} elseif ( 'category' === $failed_queued_detail_array[1] ) {
					$failed_category_ids[] = $failed_queued_detail_array[0];
				}
			}
		}

		$is_multilingual = false;
		// Switch to the desired language.
		if ( function_exists( 'pll_the_languages' ) ) {
			$is_multilingual = true;
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$is_multilingual = true;
		}

		// Parse email payload.
		$completed_product_array  = array();
		$completed_category_array = array();
		$has_product_data         = false;
		$has_category_data        = false;
		foreach ( $completed_ids as $completed_value ) {
			$completed_data = explode( '|', $completed_value );

			$record_id   = $completed_data[0];
			$field_key   = $completed_data[1];
			$locale      = $completed_data[2];
			$record_type = isset( $completed_data[3] ) ? $completed_data[3] : 'product';

			if ( $is_multilingual ) {
				if ( ! isset( $completed_product_array[ $locale ] ) ) {
					$completed_product_array[ $locale ]['success'] = array();
					$completed_product_array[ $locale ]['failed']  = array();
				}

				if ( ! isset( $completed_category_array[ $locale ] ) ) {
					$completed_category_array[ $locale ]['success'] = array();
					$completed_category_array[ $locale ]['failed']  = array();
				}
			} else {
				if ( ! isset( $completed_product_array['success'] ) ) {
					$completed_product_array['success'] = array();
				}
				if ( ! isset( $completed_product_array['failed'] ) ) {
					$completed_product_array['failed'] = array();
				}
				if ( ! isset( $completed_category_array['success'] ) ) {
					$completed_category_array['success'] = array();
				}
				if ( ! isset( $completed_category_array['failed'] ) ) {
					$completed_category_array['failed'] = array();
				}
			}

			if ( 'product' === $record_type ) {
				if ( in_array( $record_id, $success_product_ids, true ) ) {
					// Make sure the locale array is unique.
					if ( $is_multilingual ) {
						if ( ! in_array( $record_id, $completed_product_array[ $locale ]['success'], true ) ) {
							$completed_product_array[ $locale ]['success'][] = $record_id;

							$has_product_data = true;
						}
					} elseif ( ! in_array( $record_id, $completed_product_array['success'], true ) ) {
							$completed_product_array['success'][] = $record_id;

							$has_product_data = true;
					}
				} elseif ( in_array( $record_id, $failed_product_ids, true ) ) {
					if ( $is_multilingual ) {
						if ( ! in_array( $record_id, $completed_product_array[ $locale ]['failed'], true ) ) {
							$completed_product_array[ $locale ]['failed'][] = $record_id;

							$has_product_data = true;
						}
					} elseif ( ! in_array( $record_id, $completed_product_array['failed'], true ) ) {
							$completed_product_array['failed'][] = $record_id;

							$has_product_data = true;
					}
				}
			} elseif ( 'category' === $record_type ) {
				if ( in_array( $record_id, $success_category_ids, true ) ) {
					if ( $is_multilingual ) {
						if ( ! in_array( $record_id, $completed_category_array[ $locale ]['success'], true ) ) {
							$completed_category_array[ $locale ]['success'][] = $record_id;

							$has_category_data = true;
						}
					} elseif ( ! in_array( $record_id, $completed_category_array['success'], true ) ) {
							$completed_category_array['success'][] = $record_id;

							$has_category_data = true;
					}
				} elseif ( in_array( $record_id, $failed_category_ids, true ) ) {
					if ( $is_multilingual ) {
						if ( ! in_array( $record_id, $completed_category_array[ $locale ]['failed'], true ) ) {
							$completed_category_array[ $locale ]['failed'][] = $record_id;

							$has_category_data = true;
						}
					} elseif ( ! in_array( $record_id, $completed_category_array['failed'], true ) ) {
							$completed_category_array['failed'][] = $record_id;

							$has_category_data = true;
					}
				}
			}
		}

		if ( 'retry' === $source ) {
			// Get all queued ids that are not in the completed ids and add them to the failed ids.
			$failed_ids = array_diff( $queued_ids, $completed_ids );
			foreach ( $failed_ids as $failed_id ) {
				$failed_product_ids[] = $failed_id;
			}

			$wtai_status     = 'for_transferring';
			$include_history = 'true';

			// Get all queued ids that are not in the completed ids.
			$languages    = wtai_get_available_languages();
			$record_types = array( 'product', 'category' );
			foreach ( $record_types as $record_type ) {
				foreach ( $languages as $language_locale ) {
					$api_params = array(
						'status'   => $wtai_status,
						'pageSize' => 9999,
						'language' => $language_locale,
					);

					$image_ids = array();
					if ( 'category' === $record_type ) {
						$initial_api_ids = apply_filters( 'wtai_generate_category_status', array(), $api_params, '', false );
					} elseif ( 'product' === $record_type ) {
						$initial_api_ids = apply_filters( 'wtai_generate_product_status', array(), $api_params, '', false, false );

						$api_params = array(
							'status'   => $wtai_status,
							'pageSize' => 1,
						);

						$image_ids = apply_filters( 'wtai_get_alt_text_image_status', array(), $api_params, '', false );
					}

					if ( $initial_api_ids ) {
						if ( $is_multilingual ) {
							if ( ! isset( $completed_product_array[ $language_locale ] ) ) {
								$completed_product_array[ $language_locale ]['failed'] = array();
							}

							if ( ! isset( $completed_category_array[ $language_locale ] ) ) {
								$completed_category_array[ $language_locale ]['failed'] = array();
							}
						} else {
							if ( ! isset( $completed_product_array['failed'] ) ) {
								$completed_product_array['failed'] = array();
							}
							if ( ! isset( $completed_category_array['failed'] ) ) {
								$completed_category_array['failed'] = array();
							}
						}

						if ( 'product' === $record_type ) {
							foreach ( $initial_api_ids as $initial_api_id ) {
								if ( $is_multilingual ) {
									if ( ! in_array( $initial_api_id, $completed_product_array[ $language_locale ]['failed'], true ) ) {
										$completed_product_array[ $language_locale ]['failed'][] = $initial_api_id;

										$has_product_data = true;
									}
								} elseif ( ! in_array( $initial_api_id, $completed_product_array['failed'], true ) ) {
										$completed_product_array['failed'][] = $initial_api_id;

										$has_product_data = true;
								}
							}
						} elseif ( 'category' === $record_type ) {
							foreach ( $initial_api_ids as $initial_api_id ) {
								if ( $is_multilingual ) {
									if ( ! in_array( $initial_api_id, $completed_category_array[ $language_locale ]['failed'], true ) ) {
										$completed_category_array[ $language_locale ]['failed'][] = $initial_api_id;

										$has_category_data = true;
									}
								} elseif ( ! in_array( $record_id, $completed_category_array['failed'], true ) ) {
										$completed_category_array['failed'][] = $initial_api_id;

										$has_category_data = true;
								}
							}
						}
					}
				}
			}
		}

		$email_consolidated_payload = array();
		if ( $completed_product_array && $has_product_data ) {
			if ( $is_multilingual ) {
				if ( 'retry' === $source ) {
					// Remove the failed ids from the success product array.
					foreach ( $completed_product_array as $language_locale => $language_product_array ) {
						if ( isset( $completed_product_array[ $language_locale ]['success'] ) && isset( $completed_product_array[ $language_locale ]['failed'] ) ) {
							$completed_product_array[ $language_locale ]['success'] = array_diff( $completed_product_array[ $language_locale ]['success'], $completed_product_array[ $language_locale ]['failed'] );
						}
					}
				}

				// Ensure that indexes for the success and failed arrays are reindexed.
				foreach ( $completed_product_array as $language_locale => $language_product_array ) {
					if ( isset( $completed_product_array[ $language_locale ]['success'] ) ) {
						$completed_product_array[ $language_locale ]['success'] = array_values( $completed_product_array[ $language_locale ]['success'] );
					} else {
						$completed_product_array[ $language_locale ]['success'] = array();
					}
					if ( isset( $completed_product_array[ $language_locale ]['failed'] ) ) {
						$completed_product_array[ $language_locale ]['failed'] = array_values( $completed_product_array[ $language_locale ]['failed'] );
					} else {
						$completed_product_array[ $language_locale ]['failed'] = array();
					}
				}

				$email_consolidated_payload['types'][] = array(
					'type'      => 'Product',
					'languages' => $completed_product_array,
				);
			} else {
				if ( 'retry' === $source ) {
					// Remove the failed ids from the success product array.
					if ( isset( $completed_product_array['success'] ) && isset( $completed_product_array['failed'] ) ) {
						$completed_product_array['success'] = array_diff( $completed_product_array['success'], $completed_product_array['failed'] );
					}
				}

				// Ensure that indexes for the success and failed arrays are reindexed.
				if ( isset( $completed_product_array['success'] ) ) {
					$completed_product_array['success'] = array_values( $completed_product_array['success'] );
				} else {
					$completed_product_array['success'] = array();
				}
				if ( isset( $completed_product_array['failed'] ) ) {
					$completed_product_array['failed'] = array_values( $completed_product_array['failed'] );
				} else {
					$completed_product_array['failed'] = array();
				}

				$email_consolidated_payload['types'][] = array(
					'type' => 'Product',
					'all'  => $completed_product_array,
				);
			}
		}

		if ( $completed_category_array && $has_category_data ) {
			if ( $is_multilingual ) {
				if ( 'retry' === $source ) {
					// Remove the failed ids from the success category array.
					foreach ( $completed_category_array as $language_locale => $language_category_array ) {
						if ( isset( $completed_category_array[ $language_locale ]['success'] ) && isset( $completed_category_array[ $language_locale ]['failed'] ) ) {
							$completed_category_array[ $language_locale ]['success'] = array_diff( $completed_category_array[ $language_locale ]['success'], $completed_category_array[ $language_locale ]['failed'] );
						}
					}
				}

				// Ensure that indexes for the success and failed arrays are reindexed.
				foreach ( $completed_category_array as $language_locale => $language_category_array ) {
					if ( isset( $completed_category_array[ $language_locale ]['success'] ) ) {
						$completed_category_array[ $language_locale ]['success'] = array_values( $completed_category_array[ $language_locale ]['success'] );
					} else {
						$completed_category_array[ $language_locale ]['success'] = array();
					}
				}
				foreach ( $completed_category_array as $language_locale => $language_category_array ) {
					if ( isset( $completed_category_array[ $language_locale ]['failed'] ) ) {
						$completed_category_array[ $language_locale ]['failed'] = array_values( $completed_category_array[ $language_locale ]['failed'] );
					} else {
						$completed_category_array[ $language_locale ]['failed'] = array();
					}
				}

				$email_consolidated_payload['types'][] = array(
					'type'      => 'Category',
					'languages' => $completed_category_array,
				);
			} else {
				if ( 'retry' === $source ) {
					// Remove the failed ids from the success category array.
					if ( isset( $completed_category_array['success'] ) && isset( $completed_category_array['failed'] ) ) {
						$completed_category_array['success'] = array_diff( $completed_category_array['success'], $completed_category_array['failed'] );
					}
				}

				// Ensure that indexes for the success and failed arrays are reindexed.
				if ( isset( $completed_category_array['success'] ) ) {
					$completed_category_array['success'] = array_values( $completed_category_array['success'] );
				} else {
					$completed_category_array['success'] = array();
				}
				if ( isset( $completed_category_array['failed'] ) ) {
					$completed_category_array['failed'] = array_values( $completed_category_array['failed'] );
				} else {
					$completed_category_array['failed'] = array();
				}

				$email_consolidated_payload['types'][] = array(
					'type' => 'Category',
					'all'  => $completed_category_array,
				);
			}
		}

		return $email_consolidated_payload;
	}

	/**
	 * Delete the auto transfer queue details.
	 */
	public function delete_auto_transfer_queue_details() {
		delete_option( 'wtai_auto_transfer_queue_details' );
	}

	/**
	 * Set email sent for daily cron flag to prevent duplicate email.
	 *
	 * @param string $source Source of the email.
	 */
	public function set_email_sent_for_daily_cron_flag( $source = 'daily' ) {
		$log_file = 'writextai-auto-transfer-logs-' . $source . '.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Email sent for cron flag set via ' . $source . '.', $log_file );
		}

		update_option( 'wtai_email_sent_for_daily_cron', 'yes' );
	}

	/**
	 * Record daily auto transfer last activity.
	 *
	 * @param string $process_action Process action.
	 */
	public function record_daily_auto_transfer_last_activity( $process_action = 'initialize' ) {
		$current_time = strtotime( current_time( 'mysql' ) );

		update_option( 'wtai_daily_auto_transfer_last_activity_time', $current_time );
		update_option( 'wtai_daily_auto_transfer_last_activity', $process_action );
	}

	/**
	 * Process retry cron.
	 */
	public function process_retry_cron() {
		$source = 'retry';

		$current_time = strtotime( current_time( 'mysql' ) );

		$log_file = 'writextai-auto-transfer-logs-retry.log';

		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Process retry cron started.', $log_file );
		}

		$is_daily_auto_cron_triggered = get_option( 'wtai_daily_auto_cron_triggered' );

		if ( 1 !== intval( $is_daily_auto_cron_triggered ) ) {
			if ( $do_logging ) {
				$this->log( 'Daily auto cron not triggered, skipping retry cron.', $log_file );
			}

			return;
		}

		$auto_transfer_details = $this->get_auto_transfer_details();

		$queued_ids = isset( $auto_transfer_details['queued_ids'] ) ? $auto_transfer_details['queued_ids'] : array();
		if ( ! $queued_ids || ! $auto_transfer_details ) {
			if ( $do_logging ) {
				$this->log( 'No queued IDs found, skipping auto transfer', $log_file );
			}
			return;
		}

		// Lets check the last activity time if it is older than 15 minutes.
		$last_activity_time = get_option( 'wtai_daily_auto_transfer_last_activity_time' );
		$last_activity_diff = $current_time - $last_activity_time;
		if ( $last_activity_diff <= 900 ) {
			if ( $do_logging ) {
				$this->log( 'Last activity time of ' . $last_activity_diff . ' seconds is less than 900 seconds, skipping retry cron process because the daily cron might still be running.', $log_file );
			}
			return;
		}

		$is_daily_email_sent = get_option( 'wtai_email_sent_for_daily_cron' );
		if ( 'yes' === $is_daily_email_sent ) {
			if ( $do_logging ) {
				$this->log( 'Email already sent for daily cron, skipping auto transfer email for retry cron', $log_file );
			}
			return;
		}

		$email_consolidated_payload = $this->build_email_consolidated_payload( $source );

		if ( $email_consolidated_payload ) {
			// Send email to API.
			$send_email_results = apply_filters( 'wtai_send_auto_transfer_email_to_api', array(), $email_consolidated_payload );

			if ( 200 === intval( $send_email_results['http_header'] ) ) {
				if ( $do_logging ) {
					$this->log( 'Email sent via ' . $source . ' > ' . print_r( $email_consolidated_payload, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}
			} elseif ( $do_logging ) {
					$this->log( 'Failed to send email via ' . $source . ' > ' . print_r( $email_consolidated_payload, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
		} elseif ( $do_logging ) {
			$this->log( 'No email consolidated payload via ' . $source, $log_file );
		}

		$start_time = $wtai_auto_transfer_queue_details['start_date'];
		$start_time = strtotime( $start_time );

		$duration = microtime( true ) - $start_time;
		$duration = round( $duration, 2 );

		// Delete the auto transfer queue details.
		$this->delete_auto_transfer_queue_details();

		// Set email sent for daily cron flag to prevent duplicate email.
		$this->set_email_sent_for_daily_cron_flag( $source );

		// After successful email send OR at the end of the method.
		delete_transient( $lock_key );

		update_option( 'wtai_daily_auto_cron_triggered', '' );
		update_option( 'wtai_last_email_sent_time', $current_time );

		if ( $do_logging ) {
			$this->log( 'Auto transfer completed in via ' . $source . ' in ' . $duration . ' seconds', $log_file );
		}

		if ( $do_logging ) {
			$this->log( 'Process retry cron completed.', $log_file );
		}
	}
}

new WTAI_Auto_Transfer();
