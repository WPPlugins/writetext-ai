<?php
/**
 * Helper function for WTAI products
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Function to get product attribute.
 *
 * @param int $product_id Product ID.
 */
function wtai_get_product_attr( $product_id = null ) {

	if ( null !== $product_id ) {
		$product = wc_get_product( $product_id );

		if ( $product ) {
			// Check if product bundle plugin is active and get the price from the bundle.
			if ( class_exists( 'WC_Product_Bundle' ) && $product->is_type( 'bundle' ) ) {
				$min_price = $product->get_bundle_price( 'min' );
				$max_price = $product->get_bundle_price( 'max' );
				if ( '' !== $min_price && '' !== $max_price && $min_price !== $max_price ) {
					$price = wc_price( $min_price ) . ' &ndash; ' . wc_price( $max_price );
				} else {
					$price = wc_price( $min_price );
				}
			} elseif ( $product->is_type( 'grouped' ) ) {
				$children     = array_filter( array_map( 'wc_get_product', $product->get_children() ), 'wc_products_array_filter_visible_grouped' );
				$child_prices = array();
				foreach ( $children as $child ) {
					if ( '' !== $child->get_price() ) {
						$child_prices[] = (float) wc_get_price_to_display( $child );
					}
				}
				if ( ! empty( $child_prices ) ) {
					$min_price = min( $child_prices );
					$max_price = max( $child_prices );
					if ( $min_price !== $max_price ) {
						$price = wc_price( $min_price ) . ' &ndash; ' . wc_price( $max_price );
					} else {
						$price = wc_price( $min_price );
					}
				} else {
					$price = '';
				}
			} elseif ( $product->is_type( 'variable' ) ) {
				$variation_ids    = $product->get_children();
				$variation_prices = array();
				foreach ( $variation_ids as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( $variation && '' !== $variation->get_price() ) {
						$variation_prices[] = (float) wc_get_price_to_display( $variation );
					}
				}
				if ( ! empty( $variation_prices ) ) {
					$min_price = min( $variation_prices );
					$max_price = max( $variation_prices );
					if ( $min_price !== $max_price ) {
						$price = wc_price( $min_price ) . ' &ndash; ' . wc_price( $max_price );
					} else {
						$price = wc_price( $min_price );
					}
				} else {
					$price = '';
				}
			} else {
				$price = wc_price( $product->get_price() );
			}

			$price = wp_strip_all_tags( $price );

			$product_attr = array(
				'Price'        => $price,
				'Stock Status' => $product->get_stock_status(),
				'Weight'       => $product->get_weight(),
				'attributes'   => array(),
			);

			foreach ( $product->get_attributes() as $key => $atrribute ) {
				$attr_name  = $atrribute->get_name();
				$attr_value = str_replace( ', ', '|', $product->get_attribute( $key ) );
				if ( 0 !== $atrribute->get_id() ) {
					$attr_name  = wc_attribute_label( $key );
					$attr_value = $product->get_attribute( $key );
					$attr_value = str_replace( ', ', '|', $attr_value );
				}

				if ( strpos( $attr_value, '|' ) !== false ) {
					$attr_value = explode( '|', $attr_value );
					$attr_value = array_map( 'trim', $attr_value );
				}

				if ( is_array( $attr_value ) ) {
					$attr_value = implode( ', ', array_map( 'trim', $attr_value ) );
				}

				$product_attr['attributes'][ $key ] = array(
					'id'      => $atrribute->get_id(),
					'name'    => $attr_name,
					'options' => $attr_value,
				);
			}
		}
	} else {
		$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
		$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
		$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

		$product_attr = array(
			'Price'        => __( 'Price', 'writetext-ai' ),
			'Stock Status' => __( 'Stock status', 'writetext-ai' ),
			'Weight'       => __( 'Weight', 'writetext-ai' ),
			'attributes'   => array(),
		);

		$wc_attr = wc_get_attribute_taxonomies();

		$wc_prod_attr = array();
		if ( ! empty( $wc_attr ) ) {
			foreach ( $wc_attr as $key => $value ) {
				$wc_prod_attr[ 'attr-' . $value->attribute_name ] = $value->attribute_label;
			}
		}

		$attr_list = array();
		$attr      = get_option( 'wtai_transient_wc_custom_pa', array() );

		if ( ! empty( $attr ) ) {
			$wc_prod_attr_keys = array_keys( $wc_prod_attr );

			// Return only attributes for the current site language.
			foreach ( $attr as $product_id => $attr_value ) {
				$use_attr = false;
				if ( wtai_is_multilingual_plugin_active() ) {
					// Check if current product language is the same as the language locale.
					$product_language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
					$product_language = str_replace( '_', '-', $product_language );

					if ( $product_language === $current_language ) {
						$use_attr = true;
					}
				} else {
					$use_attr = true;
				}

				if ( $use_attr ) {
					foreach ( $attr_value as $attr_id => $attr_name ) {
						$attr_key_id = sanitize_title( $attr_name );
						$key_attr    = strtolower( $attr_key_id );

						// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
						if ( ! in_array( $key_attr, $wc_prod_attr_keys ) ) {
							$attr_list[ 'attr-' . $key_attr ] = $attr_name;
						}
					}
				}
			}
		}

		if ( ! empty( $attr_list ) ) {
			$wc_prod_attr = array_merge( $wc_prod_attr, $attr_list );
		}

		// Remove empty values.
		$wc_prod_attr = array_filter(
			$wc_prod_attr,
			function ( $value ) {
				return ! empty( $value );
			}
		);

		$product_attr['attributes'] = $wc_prod_attr;
	}

	return $product_attr;
}


/**
 * Get meta values.
 *
 * @param int   $post_id The post ID.
 * @param array $fields  The fields.
 */
function wtai_get_meta_values( $post_id, $fields = array() ) {
	$results = array();
	if ( is_array( $fields ) && ! empty( $fields ) ) {
		foreach ( $fields as $meta_key ) {
			$meta_key = trim( $meta_key );
			switch ( $meta_key ) {
				case 'page_title':
					$key                  = wtai_get_meta_key_source( 'title' );
					$text                 = wtai_yoast_seo_format_value( $post_id, $key );
					$results[ $meta_key ] = wtai_clean_up_html_string( $text );
					break;
				case 'page_description':
					$key                  = wtai_get_meta_key_source( 'desc' );
					$text                 = wtai_yoast_seo_format_value( $post_id, $key );
					$results[ $meta_key ] = wtai_clean_up_html_string( $text );
					break;
				case 'open_graph':
						$key                  = wtai_get_meta_key_source( 'opengraph' );
						$text                 = wtai_yoast_seo_format_value( $post_id, $key );
						$results[ $meta_key ] = wtai_clean_up_html_string( $text );
					break;
				case 'product_excerpt':
					$product = wc_get_product( $post_id );
					if ( $product ) {
						$results[ $meta_key ] = wtai_clean_up_html_string( $product->get_short_description() );
					} else {
						$results[ $meta_key ] = '';
					}
					break;
				case 'product_description':
					$product = wc_get_product( $post_id );
					if ( $product ) {
						$results[ $meta_key ] = wtai_clean_up_html_string( $product->get_description() );
					} else {
						$results[ $meta_key ] = '';
					}
					break;
				default:
					$results[ $meta_key ] = get_post_meta( $post_id, $meta_key, true );
					break;
			}
		}
	}

	return $results;
}

/**
 * Get yoast SEO format value.
 *
 * @param int    $post_id  The post ID.
 * @param string $meta_key The meta key.
 */
function wtai_yoast_seo_format_value( $post_id, $meta_key ) {
	switch ( $meta_key ) {
		case 'product_description':
			$text = get_the_content( null, false, $post_id );
			break;
		case 'product_excerpt':
			$text = get_the_excerpt( $post_id );
			break;
		default:
			$text = get_post_meta( $post_id, $meta_key, true );
			break;
	}

	if ( function_exists( 'wpseo_replace_vars' ) ) {
		$args = get_post( $post_id, ARRAY_A );
		$text = wpseo_replace_vars( $text, $args );
	}
	return $text;
}

/**
 * Save field value.
 *
 * @param int    $product_id  The product ID.
 * @param string $field_key   The field key.
 * @param string $field_value The field value.
 */
function wtai_save_on_the_field( $product_id, $field_key, $field_value ) {
	$log_file = 'save-product-logs.log';

	// Only apply wp_slash if the value is a string containing backslashes.
	if ( is_string( $field_value ) && false !== strpos( $field_value, '\\' ) ) {
		$field_value = wp_slash( $field_value );
	}

	do_action( 'wtai_before_product_field_transfer', $product_id, $field_key, $field_value );

	$success = false;
	switch ( $field_key ) {
		case 'page_title':
			$key = wtai_get_meta_key_source( 'title' );
			update_post_meta( $product_id, $key, $field_value );
			$key = wtai_get_meta_key_source( 'opengraphtitle' );
			update_post_meta( $product_id, $key, $field_value );
			$source       = get_option( 'wtai_installation_source', '' );
			$save_twitter = true;
			if ( 'seo-by-rank-math' === $source ) {
				$mrtuf = get_post_meta( $product_id, 'rank_math_twitter_use_facebook', true );
				if ( $mrtuf && 'off' === $mrtuf ) {
					$save_twitter = false;
				}
			}
			if ( $save_twitter ) {
				$key = wtai_get_meta_key_source( 'twittertitle' );
				update_post_meta( $product_id, $key, $field_value );
			}

			$success = true;

			break;
		case 'page_description':
			$key = wtai_get_meta_key_source( 'desc' );
			update_post_meta( $product_id, $key, $field_value );

			$success = true;
			break;
		case 'open_graph':
			$key = wtai_get_meta_key_source( 'opengraph' );
			update_post_meta( $product_id, $key, $field_value );
			$source       = get_option( 'wtai_installation_source', '' );
			$save_twitter = true;
			if ( 'seo-by-rank-math' === $source ) {
				$mrtuf = get_post_meta( $product_id, 'rank_math_twitter_use_facebook', true );
				if ( $mrtuf && 'off' === $mrtuf ) {
					$save_twitter = false;
				}
			}
			if ( $save_twitter ) {
				$key = wtai_get_meta_key_source( 'opengraphtwitter' );
				update_post_meta( $product_id, $key, $field_value );
			}

			$success = true;
			break;
		case 'product_description':
			// Clear caches BEFORE saving to prevent stale data issues.
			clean_post_cache( $product_id );
			wp_cache_delete( $product_id, 'posts' );
			wp_cache_delete( $product_id, 'post_meta' );
			wc_delete_product_transients( $product_id );

			// WordPress method - reliable and straightforward.
			$wp_result = wp_update_post(
				array(
					'ID'           => $product_id,
					'post_content' => $field_value,
				),
				true,
				true
			);

			$success = ! is_wp_error( $wp_result ) && $wp_result > 0;

			if ( ! $success ) {
				do_action( 'wtai_record_logging', "WTAI: WordPress save failed for product description on product ID: {$product_id}", $log_file, true );
				$success = wtai_direct_database_save( $product_id, $field_key, $field_value );
			} else {
				global $wpdb;

				// Verify immediately.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$actual_content = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT post_content FROM {$wpdb->posts} WHERE ID = %d",
						$product_id
					)
				);

				if ( $actual_content === $field_value ) {
					do_action( 'wtai_record_logging', "WTAI: WordPress save successful and VERIFIED for product description on product ID: {$product_id}", $log_file, true );
				} else {
					do_action( 'wtai_record_logging', "WTAI: WordPress save failed verification for product description on product ID: {$product_id} - trying direct database", $log_file, true );
					$success = wtai_direct_database_save( $product_id, $field_key, $field_value );
				}
			}
			break;

		case 'product_excerpt':
			// Clear caches BEFORE saving to prevent stale data issues.
			clean_post_cache( $product_id );
			wp_cache_delete( $product_id, 'posts' );
			wp_cache_delete( $product_id, 'post_meta' );
			wc_delete_product_transients( $product_id );

			// WordPress method - reliable and straightforward.
			$wp_result = wp_update_post(
				array(
					'ID'           => $product_id,
					'post_excerpt' => $field_value,
				),
				true,
				true
			);

			$success = ! is_wp_error( $wp_result ) && $wp_result > 0;

			if ( ! $success ) {
				do_action( 'wtai_record_logging', "WTAI: WordPress save failed for product excerpt on product ID: {$product_id}", $log_file, true );
				$success = wtai_direct_database_save( $product_id, $field_key, $field_value );
			} else {
				// Verify the save actually worked by re-fetching.
				global $wpdb;

				// Verify immediately.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$actual_excerpt = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT post_excerpt FROM {$wpdb->posts} WHERE ID = %d",
						$product_id
					)
				);

				if ( $actual_excerpt === $field_value ) {
					do_action( 'wtai_record_logging', "WTAI: WordPress save successful and VERIFIED for product excerpt on product ID: {$product_id}", $log_file, true );
				} else {
					do_action( 'wtai_record_logging', "WTAI: WordPress save failed verification for product excerpt on product ID: {$product_id} - trying direct database", $log_file, true );
					$success = wtai_direct_database_save( $product_id, $field_key, $field_value );
				}
			}
			break;
	}

	// Optional: Force WooCommerce cache refresh if needed.
	if ( $success ) {
		clean_post_cache( $product_id );
		wp_cache_delete( $product_id, 'posts' );
		wp_cache_delete( $product_id, 'post_meta' );
		wc_delete_product_transients( $product_id );

		do_action( 'wtai_after_product_field_transfer', $product_id, $field_key, $field_value );
	}

	return $success;
}

/**
 * Save product description and excerpt together.
 *
 * @param int   $product_id  The product ID.
 * @param array $field_data  The field data.
 */
function wtai_save_product_description_and_excerpt( $product_id, $field_data = array() ) {
	if ( empty( $field_data ) ) {
		return false;
	}

	$log_file = 'save-product-logs.log';

	$post_data = array(
		'ID' => $product_id,
	);

	$updated_fields = array();

	if ( isset( $field_data['product_description'] ) && isset( $field_data['product_description']['field_value'] ) ) {
		// Only apply wp_slash if the value is a string containing backslashes.
		if ( is_string( $field_data['product_description']['field_value'] ) && false !== strpos( $field_data['product_description']['field_value'], '\\' ) ) {
			$field_data['product_description']['field_value'] = wp_slash( $field_data['product_description']['field_value'] );
		}

		$post_data['post_content'] = $field_data['product_description']['field_value'];

		$updated_fields[] = array(
			'field_key'   => 'product_description',
			'field_value' => $field_data['product_description']['field_value'],
		);
	}

	if ( isset( $field_data['product_excerpt'] ) && isset( $field_data['product_excerpt']['field_value'] ) ) {
		// Only apply wp_slash if the value is a string containing backslashes.
		if ( is_string( $field_data['product_excerpt']['field_value'] ) && false !== strpos( $field_data['product_excerpt']['field_value'], '\\' ) ) {
			$field_data['product_excerpt']['field_value'] = wp_slash( $field_data['product_excerpt']['field_value'] );
		}

		$post_data['post_excerpt'] = $field_data['product_excerpt']['field_value'];

		$updated_fields[] = array(
			'field_key'   => 'product_excerpt',
			'field_value' => $field_data['product_excerpt']['field_value'],
		);
	}

	foreach ( $updated_fields as $field ) {
		do_action( 'wtai_before_product_field_transfer', $product_id, $field['field_key'], $field['field_value'] );
	}

	$wp_result = wp_update_post( $post_data, true, true );

	$success = ! is_wp_error( $wp_result ) && $wp_result > 0;

	if ( ! $success ) {
		do_action( 'wtai_record_logging', "WTAI: WordPress save failed for product description and excerpt on product ID: {$product_id}", $log_file, true );
		$success = wtai_direct_database_save( $product_id, $field_key, $field_value );
	}

	if ( $success ) {
		// Clear all relevant caches.
		clean_post_cache( $product_id );
		wp_cache_delete( $product_id, 'posts' );
		wp_cache_delete( $product_id, 'post_meta' );
		wc_delete_product_transients( $product_id );

		// Call the after action for each field.
		foreach ( $updated_fields as $field ) {
			do_action( 'wtai_after_product_field_transfer', $product_id, $field['field_key'], $field['field_value'] );
		}
	} else {
		do_action( 'wtai_record_logging', "WTAI: WordPress save failed for product description and excerpt on product ID: {$product_id}", $log_file, true );
	}

	return $success;
}

/**
 * Direct database save with date modification
 *
 * @param int    $product_id  The product ID.
 * @param string $field_key   The field key.
 * @param string $field_value The field value.
 * @return bool Success status.
 */
function wtai_direct_database_save( $product_id, $field_key, $field_value ) {
	$log_file = 'save-product-logs.log';

	global $wpdb;

	// Input validation.
	if ( ! is_numeric( $product_id ) || $product_id <= 0 ) {
		do_action( 'wtai_record_logging', "WTAI: Invalid product ID: {$product_id}", $log_file, true );
		return false;
	}

	$field_map = array(
		'product_description' => 'post_content',
		'product_excerpt'     => 'post_excerpt',
	);

	if ( ! isset( $field_map[ $field_key ] ) ) {
		do_action( 'wtai_record_logging', "WTAI: Invalid field key: {$field_key}", $log_file, true );
		return false;
	}

	$db_field = $field_map[ $field_key ];

	// Verify product exists and is correct type.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$post_exists = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE ID = %d AND post_type = 'product'",
			$product_id
		)
	);

	if ( ! $post_exists ) {
		do_action( 'wtai_record_logging', "WTAI: Product {$product_id} does not exist or is not a product", $log_file, true );
		return false;
	}

	// Get current time for modification dates.
	$current_time     = current_time( 'mysql' );
	$current_time_gmt = current_time( 'mysql', 1 );

	// Update both content and modified dates in one query for efficiency.
	$update_data = array(
		$db_field           => $field_value,
		'post_modified'     => $current_time,
		'post_modified_gmt' => $current_time_gmt,
	);

	$update_format = array( '%s', '%s', '%s' );

	// Perform the database update.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$result = $wpdb->update(
		$wpdb->posts,
		$update_data,
		array( 'ID' => $product_id ),
		$update_format,
		array( '%d' )
	);

	// Check for database errors.
	if ( false === $result ) {
		do_action( 'wtai_record_logging', "WTAI: Database update failed for product {$product_id}: " . $wpdb->last_error, $log_file, true );
		return false;
	}

	// Log the result.
	if ( 0 === $result ) {
		do_action( 'wtai_record_logging', "WTAI: No rows updated for product {$product_id} - content was already the same", $log_file, true );
	} else {
		do_action( 'wtai_record_logging', "WTAI: Successfully updated {$field_key} for product {$product_id} via direct database", $log_file, true );
	}

	// Clear all relevant caches.
	clean_post_cache( $product_id );
	wp_cache_delete( $product_id, 'posts' );
	wp_cache_delete( $product_id, 'post_meta' );
	wc_delete_product_transients( $product_id );

	return true;
}

/**
 * Get product various meta values.
 *
 * @param int $post_id Post ID.
 */
function wtai_get_product_data_values( $post_id ) {
	$post                               = get_post( $post_id );
	$post_return['post_status_ucfirst'] = ucfirst( get_post_status( $post_id ) );

	switch ( $post->post_status ) {
		case 'private':
			$post_return['status'] = __( 'Privately Published', 'writetext-ai' );
			break;
		case 'publish':
			$post_return['status'] = __( 'Published', 'writetext-ai' );
			break;
		case 'future':
			$post_return['status'] = __( 'Scheduled', 'writetext-ai' );
			break;
		case 'pending':
			$post_return['status'] = __( 'Pending Review', 'writetext-ai' );
			break;
		case 'draft':
		case 'auto-draft':
			$post_return['status'] = __( 'Draft', 'writetext-ai' );
			break;
	}

	if ( 'private' === $post->post_status ) {
		$post->post_password = '';
		$visibility          = 'private';
		$visibility_trans    = __( 'Private', 'writetext-ai' );
	} elseif ( ! empty( $post->post_password ) ) {
		$visibility       = 'password';
		$visibility_trans = __( 'Password protected', 'writetext-ai' );
	} elseif ( 'post' === $post->post_type && is_sticky( $post_id ) ) {
		$visibility       = 'public';
		$visibility_trans = __( 'Public, Sticky', 'writetext-ai' );
	} else {
		$visibility       = 'public';
		$visibility_trans = __( 'Public', 'writetext-ai' );
	}

	$post_return['post_visibility'] = esc_html( $visibility_trans );

	/* translators: Publish box date string. 1: Date, 2: Time. See https://www.php.net/manual/datetime.format.php */
	$date_string = __( '%1$s at %2$s', 'writetext-ai' );

	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );
	if ( 'future' === $post->post_status ) { // Scheduled for publishing at a future date.
		/* translators: Post date information. %s: Date on which the post is currently scheduled to be published. */
		$stamp = __( 'Scheduled for: %s', 'writetext-ai' );
	} elseif ( 'publish' === $post->post_status || 'private' === $post->post_status ) { // Already published.
		/* translators: Post date information. %s: Date on which the post was published. */
		$stamp = __( 'Published on: %s', 'writetext-ai' );
	} elseif ( '0000-00-00 00:00:00' === $post->post_date_gmt ) { // Draft, 1 or more saves, no date specified.
		$stamp = __( 'Publish <b>immediately</b>', 'writetext-ai' );
	} elseif ( time() < strtotime( $post->post_date_gmt . ' +0000' ) ) { // Draft, 1 or more saves, future date specified.
		/* translators: Post date information. %s: Date on which the post is to be published. */
		$stamp = __( 'Schedule for: %s', 'writetext-ai' );
	} else { // Draft, 1 or more saves, date specified.
		/* translators: Post date information. %s: Date on which the post is to be published. */
		$stamp = __( 'Publish on: %s', 'writetext-ai' );
	}

	$date = sprintf(
		$date_string,
		date_i18n( $date_format, strtotime( $post->post_date ) ),
		date_i18n( $time_format, strtotime( $post->post_date ) )
	);

	$post_return[''] = sprintf( $stamp, '<b>' . $date . '</b>' );

	$row = array(
		'wtai_id'            => $post_id,
		'wtai_title'         => '<a href="' . get_permalink( $post_id ) . '" target="_blank" class="wtai-cwe-action-title">' . get_the_title( $post_id ) . '</a>',
		'wtai_generate_date' => '',
		'wtai_transfer_date' => get_post_meta( $post_id, 'wtai_transfer_date', true ),
		'wtai_data'          => wp_json_encode( $post_return ),
	);

	return wp_json_encode( $post_return );
}

/**
 * Get product reference id.
 *
 * @param int $product_id Product id.
 */
function wtai_get_product_reference_id( $product_id = 0 ) {
	$product_reference_id = 0;
	if ( $product_id ) {
		$product_reference_id = get_post_meta( $product_id, 'wtai_product_reference_id', true );
	}

	return $product_reference_id;
}

/**
 * Get product reference list.
 *
 * @param array  $excluded_product_ids Excluded product ids.
 * @param string $search_term          Search term.
 * @param int    $per_page             Per page.
 * @param int    $page                 Page number.
 */
function wtai_get_reference_product_list( $excluded_product_ids = array(), $search_term = '', $per_page = 50, $page = 1 ) {
	$fields = apply_filters( 'wtai_fields', array() );
	$fields = array_keys( $fields );

	global $wpdb;

	// list woocomerce products.
	$query_args = array(
		'post_type'      => 'product',
		'posts_per_page' => $per_page,
		'paged'          => $page,
		'post_status'    => 'any',
		'orderby'        => 'title',
		'order'          => 'ASC',
	);

	if ( $search_term ) {
		$data_store = WC_Data_Store::load( 'product' );
		$post__in   = $data_store->search_products( wc_clean( wp_unslash( $search_term ) ), '', true, true, null, null, $excluded_product_ids );

		if ( $post__in ) {
			$query_args['post__in'] = $post__in;
		} else {
			$query_args['post__in'] = array( 0 );
		}
	}
	$products       = new WP_Query( $query_args );
	$products_posts = $products->posts;

	$products_list = array();
	if ( $products_posts ) {
		foreach ( $products_posts as $product ) {

			$product_id   = $product->ID;
			$product_name = $product->post_title;

			$post_content = wtai_clean_up_html_string( $product->post_content );
			$post_excerpt = wtai_clean_up_html_string( $product->post_excerpt );

			$products_list[ $product_id ] = array(
				'name'        => $product_name,
				'description' => $post_content,
				'excerpt'     => $post_excerpt,
			);
		}

		wp_reset_postdata();
	}

	$output = array(
		'products'    => $products_list,
		'total_count' => $products->found_posts,
	);

	return $output;
}

/**
 * Record product last activity.
 *
 * @param int    $product_id (default: 0).
 * @param string $type       (generate|transfer|edited).
 */
function wtai_record_product_last_activity( $product_id = 0, $type = 'generate' ) {
	if ( ! $product_id ) {
		return;
	}

	$last_activity_date = current_time( 'mysql' );

	update_post_meta( $product_id, 'wtai_last_activity_date', $last_activity_date );
	update_post_meta( $product_id, 'wtai_last_activity', $type );

	if ( 'transfer' === $type ) {
		$last_activity_date_timestamp = strtotime( $last_activity_date );
		update_post_meta( $product_id, 'wtai_transfer_date', $last_activity_date_timestamp );
	}
}

/**
 * Record product field last activity.
 *
 * @param int    $product_id (default: 0).
 * @param string $type       (generate|transfer|edited).
 * @param string $field      (title|description|excerpt).
 */
function wtai_record_product_field_last_activity( $product_id = 0, $type = 'generate', $field = '' ) {
	if ( ! $product_id ) {
		return;
	}

	$last_activity_date = current_time( 'mysql' );

	update_post_meta( $product_id, 'wtai_last_activity_date_' . $field, $last_activity_date );
	update_post_meta( $product_id, 'wtai_last_activity_' . $field, $type );
}

/**
 * Get product preference attributes.
 *
 * @param int $product_id Product ID.
 */
function wtai_get_product_attribute_preference( $product_id = 0 ) {
	if ( ! $product_id ) {
		return array();
	}

	$product_attributes = get_post_meta( $product_id, 'wtai_product_attribute_preference', true );

	if ( $product_attributes && is_array( $product_attributes ) ) {
		$product_attributes = array_filter( $product_attributes );
		$product_attributes = array_values( $product_attributes );
	}

	return $product_attributes;
}

/**
 * Get product last activity
 *
 * @param  int $product_id Product ID.
 * @return string $last_activity last activity.
 */
function wtai_get_product_last_activity( $product_id = 0 ) {
	if ( ! $product_id ) {
		return;
	}

	$last_activity = get_post_meta( $product_id, 'wtai_last_activity', true );

	return $last_activity;
}

/**
 * Get the localized country code for the current site
 *
 * @param int    $product_id Product ID.
 * @param string $field      Field type.
 */
function wtai_get_product_field_last_activity( $product_id = 0, $field = '' ) {
	if ( ! $product_id || '' === $field ) {
		return;
	}

	$last_activity = get_post_meta( $product_id, 'wtai_last_activity_' . $field, true );

	return $last_activity;
}

/**
 * Get the product status.
 *
 * @param  int $post_id The post ID.
 * @return string Status display
 */
function wtai_get_product_wp_status( $post_id = 0 ) {
	if ( ! $post_id ) {
		return;
	}

	$product_status = get_post_status( $post_id );

	$status_display = '';
	switch ( $product_status ) {
		case 'private':
			$status_display = __( 'Privately Published', 'writetext-ai' );
			break;
		case 'publish':
			$status_display = __( 'Published', 'writetext-ai' );
			break;
		case 'future':
			$status_display = __( 'Scheduled', 'writetext-ai' );
			break;
		case 'pending':
			$status_display = __( 'Pending Review', 'writetext-ai' );
			break;
		case 'draft':
		case 'auto-draft':
			$status_display = __( 'Draft', 'writetext-ai' );
			break;
	}

	return $status_display;
}

/**
 * Get product image /product galleries.
 *
 * @param int  $product_id Product ID.
 * @param bool $include_featured_image Include featured image.
 * @param bool $check_missing Check if image is missing.
 */
function wtai_get_product_image( $product_id = 0, $include_featured_image = true, $check_missing = false ) {
	if ( ! $product_id ) {
		return;
	}

	$product_images = array();
	$image_ctr      = 0;

	// Get the featured image ID.
	$featured_image_id = get_post_thumbnail_id( $product_id );
	if ( $featured_image_id ) {
		if ( $include_featured_image ) {
			$product_images[] = $featured_image_id;
		}

		++$image_ctr;
	}

	// Get the product gallery attachment IDs.
	$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
	$gallery_max_limit  = isset( $global_rule_fields['maxImageAltTextPerRequest'] ) ? $global_rule_fields['maxImageAltTextPerRequest'] : 11;

	$gallery_attachment_ids = get_post_meta( $product_id, '_product_image_gallery', true );

	if ( $gallery_attachment_ids ) {
		foreach ( explode( ',', $gallery_attachment_ids ) as $attachment_id ) {
			if ( ! in_array( $attachment_id, $product_images, true ) ) {
				if ( $image_ctr >= $gallery_max_limit ) {
					break;
				}

				if ( $check_missing ) {
					$gallery_image_data = wp_get_attachment_image_src( $attachment_id, 'full' );
					if ( ! $gallery_image_data ) {
						continue;
					}
				}

				// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
				if ( ! in_array( $attachment_id, $product_images ) ) {
					$product_images[] = $attachment_id;

					++$image_ctr;
				}
			}
		}
	}

	$product_images = array_unique( $product_images );
	$product_images = array_values( $product_images );

	return $product_images;
}

/**
 * Get main image.
 *
 * @param int $product_id Product ID.
 */
function wtai_get_product_thumbnail( $product_id ) {
	$html              = '';
	$alt_text          = '';
	$featured_image_id = get_post_thumbnail_id( $product_id );
	if ( $featured_image_id ) {
		$attachment_id      = $featured_image_id;
		$gallery_image_data = wp_get_attachment_image_src( $attachment_id, 'thumbnail' );
		$product_thumbnail  = $gallery_image_data[0];
		$alt_text           = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
	} else {
		$product_thumbnail = wc_placeholder_img_src();
		$attachment_id     = 0;
	}

	$html .= '<img src="' . esc_url( $product_thumbnail ) . '" alt="' . esc_attr( $alt_text ) . '" data-image-id="' . esc_attr( $attachment_id ) . '" />';
	return $html;
}

/**
 * Get alt product image html.
 *
 * @param int   $product_id      Product ID.
 * @param array $product_images  Product images.
 * @param array $api_alt_results API results.
 */
function wtai_product_alt_image_html( $product_id = 0, $product_images = array(), $api_alt_results = array() ) {
	if ( ! $product_id ) {
		return;
	}

	if ( ! $product_images ) {
		$product_images = wtai_get_product_image( $product_id, true, true );
	}

	$featured_image_id = get_post_thumbnail_id( $product_id );
	$column_key        = 'image_alt_text';

	ob_start();
	if ( $product_images ) {
		$alt_user_preference = wtai_is_image_alt_text_selected();
		$img_ctr             = 1;

		foreach ( $product_images as $attachment_id ) {
			$is_featured_image = false;

			/* translators: %s: Image ctr */
			$suffix_text = '';
			if ( $featured_image_id === $attachment_id ) {
				$is_featured_image = true;
				$suffix_text       = ' - ' . __( 'Product image', 'writetext-ai' );
			} else {
				++$img_ctr;
			}

			$api_alt_text         = '';
			$api_alt_text_id      = '';
			$api_alt_text_history = array();
			if ( $api_alt_results && isset( $api_alt_results[ $attachment_id ]['altText'] ) ) {
				$api_alt_text         = $api_alt_results[ $attachment_id ]['altText']['value'];
				$api_alt_text_id      = $api_alt_results[ $attachment_id ]['altText']['id'];
				$api_alt_text_history = $api_alt_results[ $attachment_id ]['altText']['history'];
			}

			$product_alt_user_preference = array();
			$checked                     = false;
			if ( $alt_user_preference ) {
				$checked = true;
			}

			$current_alt_text      = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
			$is_transferred        = false;
			$transfer_button_class = '';
			if ( $current_alt_text && $api_alt_text_id && $api_alt_text_history && 1 === intval( $api_alt_text_history[0]['publish'] ) ) {
				$is_transferred        = true;
				$transfer_button_class = ' wtai-disabled-button ';
			}

			if ( '' === $api_alt_text_id || '' === $api_alt_text ) {
				$transfer_button_class = ' wtai-disabled-button ';
			}

			if ( $current_alt_text === $api_alt_text && '' !== $api_alt_text ) {
				// lets check if current value is same as api value, then lets disable.
				$transfer_button_class = ' wtai-disabled-button ';
				$is_transferred        = true;
			}
			?>
			<div class="wtai-col-row-wrapper wtai-image-alt-metabox wtai-image-alt-metabox-<?php echo esc_attr( $attachment_id ); ?>" data-id="<?php echo esc_attr( $attachment_id ); ?>" >
				
			<?php
			echo wp_kses( wtai_get_image_template( $attachment_id, $product_id, $is_featured_image, $suffix_text, $api_alt_text, $api_alt_text_id, $api_alt_text_history, $checked, $is_transferred ), wtai_kses_allowed_html() );
			?>
				
					<div class="wtai-col-row wtai-single-transfer-btn-wrapper">
			<?php if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) : ?>
						<button type="button" class="button wtai-single-transfer-btn wtai-single-transfer-alt-btn <?php echo esc_attr( $transfer_button_class ); ?>" 
							data-type="<?php echo esc_attr( $column_key ); ?>" 
							data-image-id="<?php echo esc_attr( $attachment_id ); ?>" 
							data-product-id="<?php echo esc_attr( $product_id ); ?>" 
							data-id="<?php echo esc_attr( $api_alt_text_id ); ?>" 
						><span class="dashicons dashicons-arrow-right-alt2"></span></button>
			<?php endif; ?>
					</div>
					<div class="wtai-col-row wtai-current-value-wrapper">
			<?php echo wp_kses( wtai_get_image_template_current( $attachment_id, $product_id ), wtai_kses_allowed_html() ); ?>
					</div>
				</div>
			</div>
		<?php } ?>

	<?php } else { ?>
		<div class="no-image-found"><?php echo wp_kses_post( __( 'No image found.', 'writetext-ai' ) ); ?></div>
		<?php
	}

	$html = ob_get_clean();

	return $html;
}


/**
 * Get post status label.
 *
 * @param string $post_status The post status.
 */
function wtai_get_post_status_label( $post_status = '' ) {
	$post_status_label = '';
	switch ( $post_status ) {
		case 'private':
			$post_status_label = __( 'Privately Published', 'writetext-ai' );
			break;
		case 'publish':
			$post_status_label = __( 'Published', 'writetext-ai' );
			break;
		case 'future':
			$post_status_label = __( 'Scheduled', 'writetext-ai' );
			break;
		case 'pending':
			$post_status_label = __( 'Pending Review', 'writetext-ai' );
			break;
		case 'draft':
		case 'auto-draft':
			$post_status_label = __( 'Draft', 'writetext-ai' );
			break;
		default:
			$post_status_label = $post_status;
			break;
	}

	return $post_status_label;
}

/**
 * Get product list per page screen options.
 */
function wtai_get_product_list_per_page() {
	// Add a screen option for items per page.
	$option = 'wtai_product_list_per_page';

	$post_per_page = get_option( 'posts_per_page', 10 );
	$default_value = get_user_option( 'edit_product_per_page' );

	if ( ! $default_value ) {
		$default_value = $post_per_page;
	}

	$per_page = (int) get_user_option( $option );

	if ( empty( $per_page ) || $per_page < 1 ) {
		$per_page = $default_value;
	}

	$max_page_limit = wtai_get_max_page_limit();
	if ( $per_page > $max_page_limit ) {
		$per_page = $max_page_limit;
		update_user_option( get_current_user_id(), $option, $max_page_limit );
	}

	return $per_page;
}

/**
 * Get product text fields.
 *
 * @param bool $include_alt_text Include alt text field or not.
 */
function wtai_get_product_text_fields( $include_alt_text = true ) {
	$fields = apply_filters( 'wtai_fields', array() );

	// Lets add alt text in the field list.
	if ( $include_alt_text ) {
		$fields['alt_text'] = __( 'Image alt text', 'writetext-ai' );
	}

	return $fields;
}

/**
 * Get product IDs that have specific images either as thumbnail or in gallery
 *
 * @param array $image_ids Array of image IDs to search for.
 * @return array Array of product IDs.
 */
function wtai_get_products_by_image_ids( $image_ids = array() ) {
	global $wpdb;

	if ( empty( $image_ids ) || ! is_array( $image_ids ) ) {
		return array();
	}

	// Sanitize and deduplicate image IDs.
	$image_ids = array_unique( array_map( 'intval', $image_ids ) );
	$image_ids = array_filter( $image_ids );

	if ( empty( $image_ids ) ) {
		return array();
	}

	$product_ids = array();

	// Process in batches to avoid query size limits and improve performance.
	$batch_size    = 500;
	$image_batches = array_chunk( $image_ids, $batch_size );

	foreach ( $image_batches as $batch ) {
		// Query for products with matching thumbnail IDs.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$thumbnail_query = $wpdb->prepare(
			"SELECT post_id 
			FROM {$wpdb->postmeta} 
			WHERE meta_key = '_thumbnail_id' 
			AND meta_value IN ( " . implode( ',', array_fill( 0, count( $batch ), '%d' ) ) . ' ) GROUP BY post_id',
			$batch
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$thumbnail_product_ids = $wpdb->get_col( $thumbnail_query );

		if ( $thumbnail_product_ids ) {
			$product_ids = array_merge( $product_ids, $thumbnail_product_ids );
		}

		// Query for products with matching gallery image IDs.
		// Build FIND_IN_SET conditions for this batch.
		$gallery_conditions = array();
		foreach ( $batch as $image_id ) {
			$gallery_conditions[] = $wpdb->prepare( 'FIND_IN_SET( %d, meta_value )', $image_id );
		}
		$gallery_condition = implode( ' OR ', $gallery_conditions );

		$gallery_query = "SELECT post_id 
			FROM {$wpdb->postmeta} 
			WHERE meta_key = '_product_image_gallery' 
			AND ($gallery_condition) GROUP BY post_id";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$gallery_product_ids = $wpdb->get_col( $gallery_query );

		if ( $gallery_product_ids ) {
			$product_ids = array_merge( $product_ids, $gallery_product_ids );
		}
	}

	// Remove duplicates.
	$product_ids = array_unique( array_map( 'intval', $product_ids ) );

	if ( empty( $product_ids ) ) {
		return array();
	}

	// Process product validation in batches too.
	$filtered_product_ids = array();
	$product_batches      = array_chunk( $product_ids, $batch_size );

	foreach ( $product_batches as $batch ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$product_ids_query = $wpdb->prepare(
			"SELECT ID 
			FROM {$wpdb->posts} 
			WHERE post_type = 'product' 
			AND post_status != 'trash' 
			AND ID IN ( " . implode( ',', array_fill( 0, count( $batch ), '%d' ) ) . ' )',
			$batch
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$batch_filtered = $wpdb->get_col( $product_ids_query );

		if ( $batch_filtered ) {
			$filtered_product_ids = array_merge( $filtered_product_ids, $batch_filtered );
		}
	}

	return array_map( 'intval', $filtered_product_ids );
}

/**
 * Get product custom fields.
 *
 * @param bool $force_refresh Force refresh.
 *
 * @return array
 */
function wtai_get_product_custom_fields( $force_refresh = false ) {
	global $wpdb;

	$custom_fields = array();

	$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
	$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

	$current_language_code = wtai_get_language_code_from_locale( $current_language );

	$transient_key = 'wtai_custom_product_fields_' . $current_language_code;

	$custom_fields = get_option( $transient_key, array() );

	$skip_meta_fields = array(
		'_product_attributes',
		'_product_image_gallery',
		'_thumbnail_id',
		'_edit_last',
		'_edit_lock',
		'wta_keyword_location_code',
		'wta_review',
		'_downloadable', // Skip since this is already passed in the api in a custom param isDownloadable.
		'_virtual', // Skip since this is already passed in the api in a custom param isVirtual.
		'_stock_status',
		'_weight',
		'_wc_pb_virtual_bundle',
		'_price',
	);

	$skip_meta_fields = apply_filters( 'wtai_custom_product_fields_skip_meta_fields', $skip_meta_fields );

	$custom_field_params = array_merge(
		array( '%_wp%', '%wtai%', '%wta_' ),
		$skip_meta_fields,  // Safely merge the array.
		array(
			// All PHP serialization types.
			'a:%',           // Serialized arrays.
			'O:%',           // Serialized objects.
			's:%',           // Serialized strings.
			'i:%',           // Serialized integers.
			'd:%',           // Serialized doubles/floats.
			'b:%',           // Serialized booleans.
			'N;',            // Serialized NULL.
			'r:%',           // Serialized references.
			'R:%',           // Serialized pointer references.

			// JSON data.
			'[%',            // JSON arrays (start with [).
			'{%',            // JSON objects (start with {).

			// PHP array syntax.
			'array(%',       // PHP array syntax.
			'ARRAY(%',       // PHP array syntax (uppercase).
		)
	);

	if ( $force_refresh ) {
		$custom_fields = array();
	}

	if ( ! $custom_fields ) {
		if ( wtai_is_multilingual_plugin_active() ) {
			$custom_field_params[] = $current_language_code;

			if ( function_exists( 'pll_the_languages' ) ) {
				// Query all distinct meta keys from current language for Polylang.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$custom_fields = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT DISTINCT b.meta_key 
						FROM {$wpdb->posts} a 
						JOIN {$wpdb->postmeta} b ON a.ID = b.post_id 
						JOIN {$wpdb->prefix}term_relationships tr ON a.ID = tr.object_id
						JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
						JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
						WHERE a.post_type = 'product' 
						AND b.meta_key NOT LIKE %s 
						AND b.meta_key NOT LIKE %s 
						AND b.meta_key NOT LIKE %s 
						AND b.meta_key NOT IN (" . implode( ',', array_fill( 0, count( $skip_meta_fields ), '%s' ) ) . ") 
						AND b.meta_value NOT LIKE %s
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value != '' 
						AND b.meta_value IS NOT NULL 
						AND tt.taxonomy = 'language' 
						AND t.slug = %s ",
						$custom_field_params
					)
				);

			} elseif ( function_exists( 'icl_get_languages' ) ) {
				// Query all distinct meta keys from current language for WPML.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$custom_fields = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT DISTINCT b.meta_key 
						FROM {$wpdb->posts} a 
						JOIN {$wpdb->postmeta} b ON a.ID = b.post_id 
						JOIN {$wpdb->prefix}icl_translations t ON a.ID = t.element_id 
						WHERE a.post_type = 'product' 
						AND b.meta_key NOT LIKE %s 
						AND b.meta_key NOT LIKE %s 
						AND b.meta_key NOT LIKE %s 
						AND b.meta_key NOT IN (" . implode( ',', array_fill( 0, count( $skip_meta_fields ), '%s' ) ) . ") 
						AND b.meta_value NOT LIKE %s
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value NOT LIKE %s 
						AND b.meta_value != '' 
						AND b.meta_value IS NOT NULL 
						AND t.language_code = %s 
						AND t.element_type = 'post_product' ",
						$custom_field_params
					)
				);
			}
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$custom_fields = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT b.meta_key 
					FROM {$wpdb->posts} a 
					JOIN {$wpdb->postmeta} b ON a.ID = b.post_id
					WHERE a.post_type = 'product' 
					AND b.meta_key NOT LIKE %s 
					AND b.meta_key NOT LIKE %s 
					AND b.meta_key NOT LIKE %s 
					AND b.meta_key NOT IN (" . implode( ',', array_fill( 0, count( $skip_meta_fields ), '%s' ) ) . ") 
					AND b.meta_value NOT LIKE %s
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value NOT LIKE %s 
					AND b.meta_value != '' 
					AND b.meta_value IS NOT NULL",
					$custom_field_params
				)
			);
		}

		// Sort alphabetically.
		natcasesort( $custom_fields );

		$custom_fields_final = array();
		foreach ( $custom_fields as $custom_field ) {
			$custom_fields_final[ $custom_field ] = $custom_field;
		}

		$custom_fields = $custom_fields_final;

		// Remove empty values.
		$custom_fields = array_filter(
			$custom_fields,
			function ( $value ) {
				return ! empty( $value );
			}
		);

		update_option( $transient_key, $custom_fields );
	}

	// Remove skip meta fields from the custom fields if it exists for current saved cached custom fields.
	foreach ( $skip_meta_fields as $skip_meta_field ) {
		if ( isset( $custom_fields[ $skip_meta_field ] ) ) {
			unset( $custom_fields[ $skip_meta_field ] );
		}
	}

	return $custom_fields;
}

/**
 * Get product custom fields and values by product id.
 *
 * @param int $product_id Product ID.
 *
 * @return array
 */
function wtai_get_product_custom_field_and_values_by_product_id( $product_id = 0 ) {
	if ( ! $product_id ) {
		return array();
	}

	$product_custom_fields_data = array();

	$custom_fields = wtai_get_product_custom_fields();

	foreach ( $custom_fields as $custom_field ) {
		$custom_field_value = get_post_meta( $product_id, $custom_field, true );

		if ( is_array( $custom_field_value ) ) {
			// Remove empty values.
			$custom_field_value = array_filter(
				$custom_field_value,
				function ( $value ) {
					return ! empty( $value );
				}
			);

			$custom_field_value = implode( ', ', $custom_field_value );
		}

		if ( '' !== trim( $custom_field_value ) ) {
			$product_custom_fields_data[ $custom_field ] = $custom_field_value;
		}
	}

	return $product_custom_fields_data;
}

/**
 * Get distinct product attributes.
 *
 * @param bool $refresh Refresh.
 *
 * @return array
 */
function wtai_get_distinct_product_attributes( $refresh = false ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$product_attributes_values = $wpdb->get_results(
		"SELECT DISTINCT post_id, meta_value 
			FROM {$wpdb->postmeta} 
			WHERE meta_key = '_product_attributes' AND meta_value != '' AND meta_value != 'a:0:{}' 
			",
	);

	$custom_pa = get_option( 'wtai_transient_wc_custom_pa', array() );

	foreach ( $product_attributes_values as $product_attributes_value ) {
		$product_id   = $product_attributes_value->post_id;
		$product_attr = maybe_unserialize( $product_attributes_value->meta_value );

		unset( $custom_pa[ $product_id ] );

		if ( $product_attr ) {
			foreach ( $product_attr as $attribute_id => $attr_data ) {
				$name = $attr_data['name'];
				$id   = sanitize_title( $name );
				if ( ! str_contains( $name, 'pa_' ) ) {
					$custom_pa[ $product_id ][ $id ] = $name;
				}
			}
		}
	}

	if ( $refresh ) {
		update_option( 'wtai_transient_wc_custom_pa', $custom_pa );
	}

	return $custom_pa;
}

/**
 * Function to get a list of all available product tags.
 *
 * @return bool
 */
function wtai_get_product_tags() {
	$product_tags = get_terms(
		array(
			'taxonomy'   => 'product_tag',
			'hide_empty' => false,
		)
	);

	$product_tags_array = array();
	if ( $product_tags ) {
		foreach ( $product_tags as $product_tag ) {
			$product_tags_array[ $product_tag->slug ] = $product_tag->name;
		}
	}

	return $product_tags_array;
}

/**
 * Get product tags by product id.
 *
 * @param int $product_id Product id.
 * @return array Product tags.
 */
function wtai_get_product_tags_by_product_id( $product_id = 0 ) {
	$product_tags = get_the_terms( $product_id, 'product_tag' );

	$product_tags_array = array();
	if ( $product_tags ) {
		foreach ( $product_tags as $product_tag ) {
			$product_tags_array[ $product_tag->slug ] = $product_tag->name;
		}
	}

	return $product_tags_array;
}


/**
 * Get product attributes global settings.
 *
 * @return array
 */
function wtai_get_product_attributes_global_settings() {
	$product_attributes_settings = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );

	if ( ! $product_attributes_settings ) {
		$product_attributes_settings = array();
	}

	$current_language_code                        = wtai_get_current_language_code();
	$product_attributes_settings_current_language = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr_' . $current_language_code );

	if ( ! $product_attributes_settings_current_language ) {
		$product_attributes_settings_current_language = array();
	}

	$product_attributes_settings = array_merge( $product_attributes_settings, $product_attributes_settings_current_language );

	return $product_attributes_settings;
}

/**
 * Get product data.
 *
 * @param int $product_id Product id.
 * @return array Product data.
 */
function wtai_get_product_data( $product_id = 0 ) {
	if ( ! $product_id ) {
		return array();
	}

	$product = wc_get_product( $product_id );

	if ( ! $product ) {
		return array();
	}

	$product_type = $product->get_type();

	// Get product type label from WooCommerce registered types.
	$product_types      = wc_get_product_types();
	$product_type_label = isset( $product_types[ $product_type ] ) ? $product_types[ $product_type ] : ucfirst( $product_type );

	// Is virtual product?
	// For bundles, consider both virtual and virtual_bundle.
	if ( 'bundle' === $product_type && $product instanceof WC_Product_Bundle ) {
		$is_virtual = $product->is_virtual() && $product->is_virtual_bundle();
	} else {
		$is_virtual = $product->is_virtual();
	}

	$is_downloadable = $product->is_downloadable();

	$is_simple_bundle = false;

	$children_products = array();
	if ( 'variable' === $product_type ) {
		$children_products = wtai_get_product_variations_array( $product_id );
	} elseif ( 'grouped' === $product_type ) {
		$children_products = wtai_get_grouped_product_children_array( $product_id );
	} elseif ( 'bundle' === $product_type ) {
		$children_products = wtai_get_bundle_product_children_array( $product_id );
	}

	$product_data = array(
		'type'              => $product_type,
		'type_label'        => $product_type_label,
		'is_virtual'        => $is_virtual,
		'is_downloadable'   => $is_downloadable,
		'children_products' => $children_products,
		'is_simple_bundle'  => $is_simple_bundle,
	);

	return $product_data;
}

/**
 * Get all variations of a product in array format (including unavailable ones).
 *
 * @param int $product_id Product ID.
 * @return array Array of variations with Name, Value, and Price.
 */
function wtai_get_product_variations_array( $product_id = 0 ) {
	if ( ! $product_id ) {
		return array();
	}

	$product = wc_get_product( $product_id );

	if ( ! $product || 'variable' !== $product->get_type() ) {
		return array();
	}

	$variations_array = array();

	// Get all variation IDs (including unpublished/unavailable ones).
	$variation_ids = $product->get_children();

	if ( empty( $variation_ids ) ) {
		return array();
	}

	foreach ( $variation_ids as $variation_id ) {
		$variation = wc_get_product( $variation_id );

		if ( ! $variation ) {
			continue;
		}

		$variant_name = $variation->get_name();

		// Get variation attributes.
		$attributes = $variation->get_attributes();

		$attributes_array = array();
		if ( ! empty( $attributes ) ) {
			// Get parent product for attribute labels.
			$parent_product = wc_get_product( $variation->get_parent_id() );

			// Loop through attributes and get the name and value.
			foreach ( $attributes as $attribute_key => $attribute_value ) {
				// Get the attribute label (Name).
				$attr_name = wc_attribute_label( $attribute_key, $parent_product );

				// Get the attribute value (Value).
				$attr_value = '';

				// Check if it's a taxonomy attribute (starts with 'pa_').
				$taxonomy = wc_attribute_taxonomy_name( str_replace( 'pa_', '', $attribute_key ) );

				if ( taxonomy_exists( $taxonomy ) ) {
					// It's a taxonomy attribute, get the term name.
					$term       = get_term_by( 'slug', $attribute_value, $taxonomy );
					$attr_value = $term ? $term->name : $attribute_value;
				} else {
					// It's a custom attribute, use the value as-is.
					$attr_value = $attribute_value;
				}

				$attributes_array[] = array(
					'name'  => $attr_name,
					'value' => $attr_value,
				);
			}
		}

		// Get the SKU.
		$sku = $variation->get_sku();

		$variations_array[] = array(
			'ID'         => $variation_id,
			'name'       => $variant_name,
			'attributes' => $attributes_array,
			'sku'        => $sku,
		);
	}

	return $variations_array;
}

/**
 * Get all children products of a grouped product in array format.
 *
 * @param int $product_id Product ID.
 * @return array Array of children products with Name, Value, and Price.
 */
function wtai_get_grouped_product_children_array( $product_id = 0 ) {
	if ( ! $product_id ) {
		return array();
	}

	$product = wc_get_product( $product_id );

	if ( ! $product || 'grouped' !== $product->get_type() ) {
		return array();
	}

	$children_array = array();

	// Get all child product IDs (including unpublished/unavailable ones).
	$children_ids = $product->get_children();

	if ( empty( $children_ids ) ) {
		return array();
	}

	$accepted_statuses = array( 'publish', 'private' );

	foreach ( $children_ids as $child_id ) {
		$child_product = wc_get_product( $child_id );

		if ( ! $child_product ) {
			continue;
		}

		// Check if the child product is published or private.
		if ( ! in_array( $child_product->get_status(), $accepted_statuses, true ) ) {
			continue;
		}

		// Get product name (Name).
		$name = $child_product->get_name();

		// Get the SKU.
		$sku = $child_product->get_sku();

		$children_array[] = array(
			'ID'   => $child_id,
			'name' => $name,
			'sku'  => $sku,
		);
	}

	return $children_array;
}

/**
 * Get all children products of a bundle product in array format.
 *
 * @param int $product_id Product ID.
 * @return array Array of children products with Name, Value, and Price.
 */
function wtai_get_bundle_product_children_array( $product_id = 0 ) {
	if ( ! $product_id ) {
		return array();
	}

	$product = wc_get_product( $product_id );

	if ( ! $product || 'bundle' !== $product->get_type() ) {
		return array();
	}

	// Check if the get_bundled_items method exists (WooCommerce Product Bundles plugin must be active).
	if ( ! method_exists( $product, 'get_bundled_items' ) ) {
		return array();
	}

	$children_array = array();

	// Get all bundled items.
	$bundled_items = $product->get_bundled_items();

	if ( empty( $bundled_items ) ) {
		return array();
	}

	$accepted_statuses = array( 'publish', 'private' );

	foreach ( $bundled_items as $bundled_item ) {
		// Get the bundled product.
		$bundled_product = $bundled_item->get_product();

		if ( ! $bundled_product ) {
			continue;
		}

		// Check if the bundled product is published or private.
		if ( ! in_array( $bundled_product->get_status(), $accepted_statuses, true ) ) {
			continue;
		}

		$bundled_product_id = $bundled_product->get_id();

		// Get product name (Name) - use bundled item title if overridden, otherwise product name.
		$name = $bundled_item->get_title();
		if ( empty( $name ) ) {
			$name = $bundled_product->get_name();
		}

		// Get the SKU.
		$sku = $bundled_product->get_sku();

		$children_array[] = array(
			'ID'   => $bundled_product_id,
			'name' => $name,
			'sku'  => $sku,
		);
	}

	return $children_array;
}

/**
 * Get bundle-sell products for a simple product in array format.
 *
 * @param int   $product_id       Product ID.
 * @param array $bundle_sell_ids   Array of bundle-sell product IDs.
 * @return array Array of products with ID, name, and sku.
 */
function wtai_get_bundle_sell_products_array( $product_id, $bundle_sell_ids = array() ) {
	if ( empty( $bundle_sell_ids ) ) {
		return array();
	}

	$children_array    = array();
	$accepted_statuses = array( 'publish', 'private' );

	foreach ( $bundle_sell_ids as $child_id ) {
		$child_product = wc_get_product( $child_id );

		if ( ! $child_product ) {
			continue;
		}

		if ( ! in_array( $child_product->get_status(), $accepted_statuses, true ) ) {
			continue;
		}

		$children_array[] = array(
			'ID'   => $child_id,
			'name' => $child_product->get_name(),
			'sku'  => $child_product->get_sku(),
		);
	}

	return $children_array;
}

/**
 * Get products type filter HTML.
 *
 * @return string Products type filter HTML.
 */
function wtai_get_products_type_filter_html() {
	$current_product_type = isset( $_REQUEST['wtai_product_type'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['wtai_product_type'] ) ) : false; // phpcs:ignore WordPress.Security.NonceVerification
	$output               = '<select name="wtai_product_type" id="wtai-product-type" class="wtai-product-type" ><option value="">' . esc_html__( 'Filter by product type', 'writetext-ai' ) . '</option>';

	foreach ( wc_get_product_types() as $value => $label ) {
		$output .= '<option value="' . esc_attr( $value ) . '" ';
		$output .= selected( $value, $current_product_type, false );
		$output .= '>' . esc_html( $label ) . '</option>';

		if ( 'simple' === $value ) {
			$suffix = '';
			// Add suffix if product bundle plugin is active.
			if ( class_exists( 'WC_PB_BS_Product' ) ) {
				$suffix = __( ' (Simple)', 'writetext-ai' );
			}

			$output .= '<option value="downloadable" ';
			$output .= selected( 'downloadable', $current_product_type, false );
			$output .= '> ' . ( is_rtl() ? '&larr;' : '&rarr;' ) . ' ' . esc_html__( 'Downloadable', 'writetext-ai' ) . $suffix . '</option>';

			$output .= '<option value="virtual" ';
			$output .= selected( 'virtual', $current_product_type, false );
			$output .= '> ' . ( is_rtl() ? '&larr;' : '&rarr;' ) . ' ' . esc_html__( 'Virtual', 'writetext-ai' ) . $suffix . '</option>';
		} elseif ( 'bundle' === $value ) {
			$suffix = '';
			// Add suffix if product bundle plugin is active.
			if ( class_exists( 'WC_PB_BS_Product' ) ) {
				$suffix = __( ' (Bundle)', 'writetext-ai' );
			}

			$output .= '<option value="downloadable_bundle" ';
			$output .= selected( 'downloadable_bundle', $current_product_type, false );
			$output .= '> ' . ( is_rtl() ? '&larr;' : '&rarr;' ) . ' ' . esc_html__( 'Downloadable', 'writetext-ai' ) . $suffix . '</option>';

			$output .= '<option value="virtual_bundle" ';
			$output .= selected( 'virtual_bundle', $current_product_type, false );
			$output .= '> ' . ( is_rtl() ? '&larr;' : '&rarr;' ) . ' ' . esc_html__( 'Virtual', 'writetext-ai' ) . $suffix . '</option>';
		}
	}

	$output .= '</select>';

	return $output;
}

/**
 * Get children products HTML.
 *
 * @param int    $product_id Product ID.
 * @param array  $children_products Children products.
 * @param string $product_type Product type.
 * @param bool   $is_simple_bundle Is simple bundle product.
 *
 * @return string Children products HTML.
 */
function wtai_get_children_products_metabox( $product_id = 0, $children_products = array(), $product_type = '', $is_simple_bundle = false ) {
	if ( ! $product_id || ! $product_type ) {
		return '';
	}

	if ( ! $children_products ) {
		$children_products = array();
	}

	$is_allowed                  = false;
	$product_types_with_children = array( 'variable', 'grouped', 'bundle' );
	if ( in_array( $product_type, $product_types_with_children, true ) || $is_simple_bundle ) {
		$is_allowed = true;
	}

	if ( ! $is_allowed ) {
		return '';
	}

	$empty_message = '';
	if ( ! $children_products ) {
		switch ( $product_type ) {
			case 'variable':
				$empty_message = __( 'No variations found.', 'writetext-ai' );
				break;
			case 'grouped':
				$empty_message = __( 'No products found in this group.', 'writetext-ai' );
				break;
			case 'bundle':
				$empty_message = __( 'No products found in this bundle.', 'writetext-ai' );
				break;
		}
	}

	$tooltip_txt_content = '';
	$headline_txt        = '';
	switch ( $product_type ) {
		case 'variable':
			$tooltip_txt_content = __( 'All variations attached to this product are shown in this list. If a variation you expect to see is missing, check that it has been added to the product in your product settings before returning to this screen.', 'writetext-ai' );
			$headline_txt        = __( 'Variations', 'writetext-ai' );
			break;
		case 'grouped':
			$tooltip_txt_content = __( 'Only published or private products in the group are shown in this list. If a product you expect to see is missing, check that its status is set to published or private in your product catalog before returning to this screen.', 'writetext-ai' );
			$headline_txt        = __( 'Grouped products', 'writetext-ai' );
			break;
		case 'bundle':
			$tooltip_txt_content = __( 'Only published or private products in the bundle are shown in this list. If a product you expect to see is missing, check that its status is set to published or private in your product catalog before returning to this screen.', 'writetext-ai' );
			$headline_txt        = __( 'Bundled products', 'writetext-ai' );
			break;
	}

	ob_start();
	include WTAI_ABSPATH . 'templates/admin/metabox/product-children.php';
	$children_products_html = ob_get_clean();

	return $children_products_html;
}

/**
 * Get product types with children.
 *
 * @return array Product types with children.
 */
function wtai_get_product_types_with_children() {
	return array( 'grouped', 'variable', 'bundle' );
}

/**
 * Get product categories for API: leaf assignments only; ancestor chain in `path`.
 *
 * When a product is assigned to both a parent and child category, only the most
 * specific (leaf) term is returned; parent names appear in `path` (root to parent).
 *
 * @param int $product_id Product ID.
 *
 * @return array Product categories.
 */
function wtai_get_categories_for_product( $product_id = 0 ) {
	if ( ! $product_id ) {
		return array();
	}

	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return array();
	}

	// Drop parent terms if a descendant is also assigned (direct category + ancestry in path).
	$leaf_terms = array();
	foreach ( $terms as $term ) {
		$term_id = (int) $term->term_id;
		$skip    = false;
		foreach ( $terms as $other ) {
			if ( (int) $other->term_id === $term_id ) {
				continue;
			}
			$other_ancestors = get_ancestors( (int) $other->term_id, 'product_cat' );
			if ( in_array( $term_id, $other_ancestors, true ) ) {
				$skip = true;
				break;
			}
		}
		if ( ! $skip ) {
			$leaf_terms[] = $term;
		}
	}

	if ( empty( $leaf_terms ) ) {
		return array();
	}

	$terms      = $leaf_terms;
	$primary_id = 0;
	// Yoast primary term (if Yoast is active).
	if ( class_exists( 'WPSEO_Primary_Term' ) ) {
		$primary    = new WPSEO_Primary_Term( 'product_cat', $product_id );
		$primary_id = (int) $primary->get_primary_term();
	}

	// Move primary to front if it exists among leaf terms.
	if ( $primary_id ) {
		usort(
			$terms,
			static function ( $a, $b ) use ( $primary_id ) {
				if ( (int) $a->term_id === $primary_id ) {
					return -1;
				}
				if ( (int) $b->term_id === $primary_id ) {
					return 1;
				}
				return 0;
			}
		);
	}

	$categories = array();
	foreach ( $terms as $term ) {
		$term_id      = (int) $term->term_id;
		$ancestor_ids = get_ancestors( $term_id, 'product_cat' );

		$path = '';
		if ( ! empty( $ancestor_ids ) ) {
			$ancestor_ids = array_reverse( $ancestor_ids );
			$path_parts   = array();
			foreach ( $ancestor_ids as $ancestor_id ) {
				$ancestor = get_term( (int) $ancestor_id, 'product_cat' );
				if ( $ancestor && ! is_wp_error( $ancestor ) ) {
					$path_parts[] = (string) $ancestor->name;
				}
			}
			if ( ! empty( $path_parts ) ) {
				$path = implode( ' / ', $path_parts );
			}
		}

		$categories[] = array(
			'id'   => (string) $term_id,
			'name' => (string) $term->name,
			'path' => $path,
		);
	}

	return $categories;
}