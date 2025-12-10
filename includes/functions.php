<?php
/**
 * Helper function for WTAI
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Sort data by index.
 *
 * @param array  $data_array    Array to sort.
 * @param string $field         Field to sort.
 * @param string $direction     Direction to sort.
 * @param string $numeric_value Numeric value.
 */
function wtai_sort_by_index( $data_array, $field, $direction = 'asc', $numeric_value = '' ) {

	usort(
		$data_array,
		function ( $a, $b ) use ( $field, $direction, $numeric_value ) {
			if ( $numeric_value ) {
				$a = is_numeric( $a[ $field ] ) ? $a[ $field ] : 0;
				$a = is_numeric( $b[ $field ] ) ? $b[ $field ] : 0;
			} else {
				$a = $a[ $field ];
				$b = $b[ $field ];
			}

			if ( $a === $b ) {
				return 0;
			}
			if ( 'desc' === $direction ) {
				return ( $a > $b ) ? -1 : 1;
			} else {
				return ( $a < $b ) ? -1 : 1;
			}
		}
	);

	return $data_array;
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
			$product_attr = array(
				'Price'        => wc_price( $product->get_price() ),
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
 * Get post meta data.
 *
 * @param int    $post_id      Post ID.
 * @param string $column_label Column label.
 * @param bool   $single       Single.
 */
function wtai_get_post_meta( $post_id, $column_label, $single = true ) {
	$result = '';
	if ( $single && $column_label ) {
		$result = get_post_meta( $post_id, $column_label, $single );
	}
	return $result;
}


/**
 * Get feedback template.
 *
 * @param string $column_key Custom class.
 * @param array  $generate_feedback_data Feedback data.
 */
function render_generate_feedback( $column_key = '', $generate_feedback_data = array() ) {

	$type                               = wtai_get_current_page_type();
	$generate_feedback_class            = $type . '-' . $column_key;
	$generate_feedback_data['language'] = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$generate_feedback_data['type']     = $type;

	$global_rule_fields  = apply_filters( 'wtai_global_rule_fields', array() );
	$max_feedback_length = isset( $global_rule_fields['maxFeedbackCharacters'] ) ? $global_rule_fields['maxFeedbackCharacters'] : WTAI_MAX_FEEDBACK_LENGTH;

	ob_start();
	include WTAI_ABSPATH . 'templates/admin/generate-feedback.php';
	$template = ob_get_clean();
	return $template;
}

/**
 * Get field template for the product edit page.
 *
 * @param int    $post_id      Post ID.
 * @param string $column_key   Column key.
 * @param string $column_label Column label.
 * @param string $field_value  Field value.
 * @param string $field_id     Field ID.
 * @param int    $max_length   Max length.
 */
function wtai_get_field_template( $post_id, $column_key, $column_label = '', $field_value = '', $field_id = '', $max_length = 0 ) {
	$html             = '';
	$max_length_count = $max_length;
	$max_length       = ( $max_length ) ? 'maxlength="' . $max_length . '"' : '';
	$field_value      = str_replace( '\\', '', $field_value );
	switch ( $column_key ) {
		case 'page_title':
		case 'page_description':
		case 'open_graph':
			$html .= '<div class="wtai-generate-field-name-wrap">';
			if ( $column_label ) {
				/* translators: %s: column label */
				$html .= '<label for="' . $column_key . '"><span class="wtai-field-name wtai-has-popup">' . __( 'WriteText.ai', 'writetext-ai' ) . ' ' . $column_label . '</span> <span class="wtai-generated-status-label" ></span><span class="wtai-transferred-status-label">' . __( 'Not transferred', 'writetext-ai' ) . '</span></label>';
			}
			$html .= render_generate_feedback(
				$column_key,
				array(
					'field_type' => $column_key,
				)
			);
			$html .= '</div>';
			$html .= '<input type="hidden" class="wtai-api-data-text-id wtai-api-data-' . $column_key . '_id" data-postfield="' . $column_key . '_id" name="' . $column_key . '_id" id="wtai-wp-field-input-' . $column_key . '_id" />';
			$html .= '<div class="wtai-generate-textarea-wrap" >
						<textarea name="' . $column_key . '" id="wtai-wp-field-input-' . $column_key . '" class="wtai-wp-editor-setup-others wtai-api-data-' . $column_key . ' string-count-input wp_editor_trigger" data-postfield="' . $column_key . '"  style="resize:none;" ' . $max_length . ' disabled ></textarea>
						<div class="wtai-generate-textarea-highlight-wrap-2"><textarea name="' . $column_key . '_cloned" id="wtai-wp-field-input-' . $column_key . '_cloned" class="wtai-wp-editor-setup-others-cloned wtai-wp-editor-cloned wtai-api-data-cloned' . $column_key . ' string-count-input wp_editor_trigger_cloned" data-postfield="' . $column_key . '"  style="resize:none;" ' . $max_length . ' disabled ></textarea></div>
						<div class="wtai-generate-textarea-highlight-wrap" ></div>
						<div class="wtai-generate-disable-overlay-wrap" title="' . __( 'No text generated yet.', 'writetext-ai' ) . '" ></div>
					</div>';
			break;
		case 'product_description':
		case 'product_excerpt':
		case 'category_description':
			$html .= '<div class="wtai-generate-field-name-wrap">';
			if ( $column_label ) {
				/* translators: %s: column label */
				$html .= '<label for="' . $column_key . '">' . __( 'WriteText.ai', 'writetext-ai' ) . ' ' . $column_label . ' <span class="wtai-generated-status-label" ></span> <span class="wtai-transferred-status-label" >' . __( 'Not transferred', 'writetext-ai' ) . '</span></label>';
			}

			$html .= wp_kses(
				render_generate_feedback(
					$column_key,
					array(
						'field_type' => $column_key,
					)
				),
				wtai_kses_allowed_html()
			);

			$html .= '</div>';
			$html .= '<input type="hidden" value="' . esc_attr( $field_id ) . '" name="' . esc_attr( $column_key ) . '_id" id="wtai-wp-field-input-' . esc_attr( $column_key ) . '_id" class="wtai-api-data-text-id wtai-api-data-' . esc_attr( $column_key ) . '_id" />';
			$html .= '<div class="wtai-generate-textarea-wrap" >
						<textarea name="' . $column_key . '" id="wtai-wp-field-input-' . esc_attr( $column_key ) . '" style="resize:none;" ' . esc_attr( $max_length ) . ' class="wtai-wp-editor-setup wtai-api-data-' . esc_attr( $column_key ) . ' wp_editor_trigger" data-postfield="' . esc_attr( $column_key ) . '"  ></textarea>
						
						<div class="wtai-generate-textarea-highlight-wrap-2"><textarea name="' . esc_attr( $column_key ) . '_cloned" id="wtai-wp-field-input-' . esc_attr( $column_key ) . '_cloned" style="resize:none;" ' . esc_attr( $max_length ) . ' class="wtai-wp-editor-setup-cloned wtai-wp-editor-cloned wtai-api-data-cloned-' . esc_attr( $column_key ) . ' wp_editor_trigger_cloned" data-postfield="' . esc_attr( $column_key ) . '"  ></textarea></div>
						<div class="wtai-generate-textarea-highlight-wrap wtai-has-tinymce-formatter" ></div>
						<div class="wtai-generate-disable-overlay-wrap wtai-has-tinymce-formatter" title="' . __( 'No text generated yet.', 'writetext-ai' ) . '" ></div>
					</div>';
			break;
		case 'otherproductdetails':
			if ( $column_label ) {
				$html .= '<label class="wtai-char-count-parent-wrap" for="' . esc_attr( $column_key ) . '">' . $column_label . '</label>';
			}
			$html .= '<textarea disabled name="' . esc_attr( $column_key ) . '" id="wtai-wp-field-input-' . esc_attr( $column_key ) . '" class="wtai-post-data wtai-max-length-field" 
				data-postfield="otherproductdetails" style="resize:none;" ' . esc_attr( $max_length ) . ' ></textarea>
				<div class="wtai-char-count-wrap"><span class="wtai-char-count">0</span>/<span class="wtai-max-count">' . esc_attr( $max_length_count ) . '</span> ' . __( ' Char', 'writetext-ai' ) . '</div>
				';
			break;
		default:
			// Nothing goes here.
			break;
	}

	return apply_filters( 'render_template_offline_field', $html, $post_id, $column_key, $column_label );
}

/**
 * Get field template for the current WTA value.
 *
 * @param int    $post_id      The post ID.
 * @param string $column_key   The column key.
 * @param string $column_label The column label.
 * @param string $field_value  The field value.
 * @param string $field_id     The field ID.
 * @param int    $max_length   The max length.
 */
function wtai_get_field_template_current( $post_id, $column_key, $column_label = '', $field_value = '', $field_id = '', $max_length = 0 ) {
	$html        = '';
	$max_length  = ( $max_length ) ? 'maxlength="' . $max_length . '"' : '';
	$field_value = str_replace( '\\', '', $field_value );

	$product_status = wtai_get_product_wp_status( $post_id );
	if ( isset( $product_status ) && '' !== $product_status ) {
		$product_status = strtolower( $product_status );
	}

	$product_status_display = '';
	if ( isset( $product_status ) && '' !== $product_status ) {
		$product_status_display = '(' . $product_status . ')';
	}

	/* translators: %s: column label */
	$html = '<label>' . __( 'WooCommerce', 'writetext-ai' ) . ' ' . $column_label . ' <em class="wtai-field-product-status" >' . $product_status_display . '</em></label>
			<div class="wtai-current-text">
				<div class="wtai-current-value">
					<p class="wtai-api-data-' . $column_key . '_value wtai-text-message" ></p>
				</div>
			</div>
			<div class="wtai-static-count-display" >
				<span class="wtai-char-count">0</span>' . __( ' Char', 'writetext-ai' ) . ' | <span class="word-count" >0</span>' . __( ' word/s', 'writetext-ai' ) . '
			</div>
			';

	return apply_filters( 'render_template_offline_field', $html, $post_id, $column_key, $column_label );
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
 * Get meta key source.
 *
 * @param string $size The size.
 */
function wtai_get_meta_key_source( $size = '' ) {
	$source = get_option( 'wtai_installation_source', '' );

	$seos = array(
		'wordpress-seo-premium'   => array(
			'desc'             => '_yoast_wpseo_metadesc',
			'opengraph'        => '_yoast_wpseo_opengraph-description',
			'opengraphtwitter' => '_yoast_wpseo_twitter-description',
			'opengraphtitle'   => '_yoast_wpseo_opengraph-title',
			'twittertitle'     => '_yoast_wpseo_twitter-title',
			'keyword'          => '_yoast_wpseo_focuskw',
			'title'            => '_yoast_wpseo_title',
		),
		'wordpress-seo'           => array(
			'desc'             => '_yoast_wpseo_metadesc',
			'opengraph'        => '_yoast_wpseo_opengraph-description',
			'opengraphtwitter' => '_yoast_wpseo_twitter-description',
			'opengraphtitle'   => '_yoast_wpseo_opengraph-title',
			'twittertitle'     => '_yoast_wpseo_twitter-title',
			'keyword'          => '_yoast_wpseo_focuskw',
			'title'            => '_yoast_wpseo_title',
		),
		'all-in-one-seo-pack'     => array(
			'desc'             => '_aioseo_description',
			'opengraph'        => '_aioseo_og_description',
			'opengraphtwitter' => '_aioseo_twitter_description',
			'opengraphtitle'   => '_aioseo_og_title',
			'twittertitle'     => '_aioseo_twitter_title',
			'keyword'          => '_aioseo_keywords',
			'title'            => '_aioseo_title',
		),
		'all-in-one-seo-pack-pro' => array(
			'desc'             => '_aioseo_description',
			'opengraph'        => '_aioseo_og_description',
			'opengraphtwitter' => '_aioseo_twitter_description',
			'opengraphtitle'   => '_aioseo_og_title',
			'twittertitle'     => '_aioseo_twitter_title',
			'keyword'          => '_aioseo_keywords',
			'title'            => '_aioseo_title',
		),
		'seo-by-rank-math'        => array(
			'desc'             => 'rank_math_description',
			'opengraph'        => 'rank_math_facebook_description',
			'opengraphtwitter' => 'rank_math_twitter_description',
			'opengraphtitle'   => 'rank_math_facebook_title',
			'twittertitle'     => 'rank_math_twitter_title',
			'keyword'          => 'rank_math_focus_keyword',
			'title'            => 'rank_math_title',
		),
		'seo-by-rank-math-pro'    => array(
			'desc'             => 'rank_math_description',
			'opengraph'        => 'rank_math_facebook_description',
			'opengraphtwitter' => 'rank_math_twitter_description',
			'opengraphtitle'   => 'rank_math_facebook_title',
			'twittertitle'     => 'rank_math_twitter_title',
			'keyword'          => 'rank_math_focus_keyword',
			'title'            => 'rank_math_title',
		),
	);
	return isset( $seos[ $source ][ $size ] ) ? $seos[ $source ][ $size ] : '';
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

	// Sanitize data based on field type.
	$field_value = wp_kses_post( $field_value );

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
 * Get country by code.
 *
 * @param string $code The country code.
 */
function wtai_get_country_by_code( $code = '' ) {
	$site_languages = array(
		'bs'          => 'Bosnian',
		'ee_TG'       => 'Ewe (Togo)',
		'ms'          => 'Malay',
		'kam_KE'      => 'Kamba (Kenya)',
		'mt'          => 'Maltese',
		'ha'          => 'Hausa',
		'es_HN'       => 'Spanish (Honduras)',
		'ml_IN'       => 'Malayalam (India)',
		'ro_MD'       => 'Romanian (Moldova)',
		'kab_DZ'      => 'Kabyle (Algeria)',
		'he'          => 'Hebrew',
		'es_CO'       => 'Spanish (Colombia)',
		'my'          => 'Burmese',
		'es_PA'       => 'Spanish (Panama)',
		'az_Latn'     => 'Azerbaijani (Latin)',
		'mer'         => 'Meru',
		'en_NZ'       => 'English (New Zealand)',
		'xog_UG'      => 'Soga (Uganda)',
		'sg'          => 'Sango',
		'fr_GP'       => 'French (Guadeloupe)',
		'sr_Cyrl_BA'  => 'Serbian (Cyrillic, Bosnia and Herzegovina)',
		'hi'          => 'Hindi',
		'fil_PH'      => 'Filipino (Philippines)',
		'lt_LT'       => 'Lithuanian (Lithuania)',
		'si'          => 'Sinhala',
		'en_MT'       => 'English (Malta)',
		'si_LK'       => 'Sinhala (Sri Lanka)',
		'luo_KE'      => 'Luo (Kenya)',
		'it_CH'       => 'Italian (Switzerland)',
		'teo'         => 'Teso',
		'mfe'         => 'Morisyen',
		'sk'          => 'Slovak',
		'uz_Cyrl_UZ'  => 'Uzbek (Cyrillic, Uzbekistan)',
		'sl'          => 'Slovenian',
		'rm_CH'       => 'Romansh (Switzerland)',
		'az_Cyrl_AZ'  => 'Azerbaijani (Cyrillic, Azerbaijan)',
		'fr_GQ'       => 'French (Equatorial Guinea)',
		'kde'         => 'Makonde',
		'sn'          => 'Shona',
		'cgg_UG'      => 'Chiga (Uganda)',
		'so'          => 'Somali',
		'fr_RW'       => 'French (Rwanda)',
		'es_SV'       => 'Spanish (El Salvador)',
		'mas_TZ'      => 'Masai (Tanzania)',
		'en_MU'       => 'English (Mauritius)',
		'sq'          => 'Albanian',
		'hr'          => 'Croatian',
		'sr'          => 'Serbian',
		'en_PH'       => 'English (Philippines)',
		'ca'          => 'Catalan',
		'hu'          => 'Hungarian',
		'mk_MK'       => 'Macedonian (Macedonia)',
		'fr_TD'       => 'French (Chad)',
		'nb'          => 'Norwegian Bokmål',
		'sv'          => 'Swedish',
		'kln_KE'      => 'Kalenjin (Kenya)',
		'sw'          => 'Swahili',
		'nd'          => 'North Ndebele',
		'sr_Latn'     => 'Serbian (Latin)',
		'el_GR'       => 'Greek (Greece)',
		'hy'          => 'Armenian',
		'ne'          => 'Nepali',
		'el_CY'       => 'Greek (Cyprus)',
		'es_CR'       => 'Spanish (Costa Rica)',
		'fo_FO'       => 'Faroese (Faroe Islands)',
		'pa_Arab_PK'  => 'Punjabi (Arabic, Pakistan)',
		'seh'         => 'Sena',
		'ar_YE'       => 'Arabic (Yemen)',
		'ja_JP'       => 'Japanese (Japan)',
		'ur_PK'       => 'Urdu (Pakistan)',
		'pa_Guru'     => 'Punjabi (Gurmukhi)',
		'gl_ES'       => 'Galician (Spain)',
		'zh_Hant_HK'  => 'Chinese (Traditional Han, Hong Kong SAR China)',
		'ar_EG'       => 'Arabic (Egypt)',
		'nl'          => 'Dutch',
		'th_TH'       => 'Thai (Thailand)',
		'es_PE'       => 'Spanish (Peru)',
		'fr_KM'       => 'French (Comoros)',
		'nn'          => 'Norwegian Nynorsk',
		'kk_Cyrl_KZ'  => 'Kazakh (Cyrillic, Kazakhstan)',
		'kea'         => 'Kabuverdianu',
		'lv_LV'       => 'Latvian (Latvia)',
		'kln'         => 'Kalenjin',
		'tzm_Latn'    => 'Central Morocco Tamazight (Latin)',
		'yo'          => 'Yoruba',
		'gsw_CH'      => 'Swiss German (Switzerland)',
		'ha_Latn_GH'  => 'Hausa (Latin, Ghana)',
		'is_IS'       => 'Icelandic (Iceland)',
		'pt_BR'       => 'Portuguese (Brazil)',
		'cs'          => 'Czech',
		'en_PK'       => 'English (Pakistan)',
		'fa_IR'       => 'Persian (Iran)',
		'zh_Hans_SG'  => 'Chinese (Simplified Han, Singapore)',
		'luo'         => 'Luo',
		'ta'          => 'Tamil',
		'fr_TG'       => 'French (Togo)',
		'kde_TZ'      => 'Makonde (Tanzania)',
		'mr_IN'       => 'Marathi (India)',
		'ar_SA'       => 'Arabic (Saudi Arabia)',
		'ka_GE'       => 'Georgian (Georgia)',
		'mfe_MU'      => 'Morisyen (Mauritius)',
		'id'          => 'Indonesian',
		'fr_LU'       => 'French (Luxembourg)',
		'de_LU'       => 'German (Luxembourg)',
		'ru_MD'       => 'Russian (Moldova)',
		'cy'          => 'Welsh',
		'zh_Hans_HK'  => 'Chinese (Simplified Han, Hong Kong SAR China)',
		'te'          => 'Telugu',
		'bg_BG'       => 'Bulgarian (Bulgaria)',
		'shi_Latn'    => 'Tachelhit (Latin)',
		'ig'          => 'Igbo',
		'ses'         => 'Koyraboro Senni',
		'ii'          => 'Sichuan Yi',
		'es_BO'       => 'Spanish (Bolivia)',
		'th'          => 'Thai',
		'ko_KR'       => 'Korean (South Korea)',
		'ti'          => 'Tigrinya',
		'it_IT'       => 'Italian (Italy)',
		'shi_Latn_MA' => 'Tachelhit (Latin, Morocco)',
		'pt_MZ'       => 'Portuguese (Mozambique)',
		'ff_SN'       => 'Fulah (Senegal)',
		'haw'         => 'Hawaiian',
		'zh_Hans'     => 'Chinese (Simplified Han)',
		'so_KE'       => 'Somali (Kenya)',
		'bn_IN'       => 'Bengali (India)',
		'en_UM'       => 'English (U.S. Minor Outlying Islands)',
		'to'          => 'Tonga',
		'id_ID'       => 'Indonesian (Indonesia)',
		'uz_Cyrl'     => 'Uzbek (Cyrillic)',
		'en_GU'       => 'English (Guam)',
		'es_EC'       => 'Spanish (Ecuador)',
		'en_US_POSIX' => 'English (United States, Computer)',
		'sr_Latn_BA'  => 'Serbian (Latin, Bosnia and Herzegovina)',
		'is'          => 'Icelandic',
		'luy'         => 'Luyia',
		'tr'          => 'Turkish',
		'en_NA'       => 'English (Namibia)',
		'it'          => 'Italian',
		'da'          => 'Danish',
		'bo_IN'       => 'Tibetan (India)',
		'vun_TZ'      => 'Vunjo (Tanzania)',
		'ar_SD'       => 'Arabic (Sudan)',
		'uz_Latn_UZ'  => 'Uzbek (Latin, Uzbekistan)',
		'az_Latn_AZ'  => 'Azerbaijani (Latin, Azerbaijan)',
		'de'          => 'German',
		'es_GQ'       => 'Spanish (Equatorial Guinea)',
		'ta_IN'       => 'Tamil (India)',
		'de_DE'       => 'German (Germany)',
		'fr_FR'       => 'French (France)',
		'rof_TZ'      => 'Rombo (Tanzania)',
		'ar_LY'       => 'Arabic (Libya)',
		'en_BW'       => 'English (Botswana)',
		'asa'         => 'Asu',
		'zh'          => 'Chinese',
		'ha_Latn'     => 'Hausa (Latin)',
		'fr_NE'       => 'French (Niger)',
		'es_MX'       => 'Spanish (Mexico)',
		'bem_ZM'      => 'Bemba (Zambia)',
		'zh_Hans_CN'  => 'Chinese (Simplified Han, China)',
		'bn_BD'       => 'Bengali (Bangladesh)',
		'pt_GW'       => 'Portuguese (Guinea-Bissau)',
		'om'          => 'Oromo',
		'jmc'         => 'Machame',
		'de_AT'       => 'German (Austria)',
		'kk_Cyrl'     => 'Kazakh (Cyrillic)',
		'sw_TZ'       => 'Swahili (Tanzania)',
		'ar_OM'       => 'Arabic (Oman)',
		'et_EE'       => 'Estonian (Estonia)',
		'or'          => 'Oriya',
		'da_DK'       => 'Danish (Denmark)',
		'ro_RO'       => 'Romanian (Romania)',
		'zh_Hant'     => 'Chinese (Traditional Han)',
		'bm_ML'       => 'Bambara (Mali)',
		'ja'          => 'Japanese',
		'fr_CA'       => 'French (Canada)',
		'naq'         => 'Nama',
		'zu'          => 'Zulu',
		'en_IE'       => 'English (Ireland)',
		'ar_MA'       => 'Arabic (Morocco)',
		'es_GT'       => 'Spanish (Guatemala)',
		'uz_Arab_AF'  => 'Uzbek (Arabic, Afghanistan)',
		'en_AS'       => 'English (American Samoa)',
		'bs_BA'       => 'Bosnian (Bosnia and Herzegovina)',
		'am_ET'       => 'Amharic (Ethiopia)',
		'ar_TN'       => 'Arabic (Tunisia)',
		'haw_US'      => 'Hawaiian (United States)',
		'ar_JO'       => 'Arabic (Jordan)',
		'fa_AF'       => 'Persian (Afghanistan)',
		'uz_Latn'     => 'Uzbek (Latin)',
		'en_BZ'       => 'English (Belize)',
		'nyn_UG'      => 'Nyankole (Uganda)',
		'ebu_KE'      => 'Embu (Kenya)',
		'te_IN'       => 'Telugu (India)',
		'cy_GB'       => 'Welsh (United Kingdom)',
		'uk'          => 'Ukrainian',
		'nyn'         => 'Nyankole',
		'en_JM'       => 'English (Jamaica)',
		'en_US'       => 'English (United States)',
		'fil'         => 'Filipino',
		'ar_KW'       => 'Arabic (Kuwait)',
		'af_ZA'       => 'Afrikaans (South Africa)',
		'en_CA'       => 'English (Canada)',
		'fr_DJ'       => 'French (Djibouti)',
		'ti_ER'       => 'Tigrinya (Eritrea)',
		'ig_NG'       => 'Igbo (Nigeria)',
		'en_AU'       => 'English (Australia)',
		'ur'          => 'Urdu',
		'fr_MC'       => 'French (Monaco)',
		'pt_PT'       => 'Portuguese (Portugal)',
		'pa'          => 'Punjabi',
		'es_419'      => 'Spanish (Latin America)',
		'fr_CD'       => 'French (Congo - Kinshasa)',
		'en_SG'       => 'English (Singapore)',
		'bo_CN'       => 'Tibetan (China)',
		'kn_IN'       => 'Kannada (India)',
		'sr_Cyrl_RS'  => 'Serbian (Cyrillic, Serbia)',
		'lg_UG'       => 'Ganda (Uganda)',
		'gu_IN'       => 'Gujarati (India)',
		'ee'          => 'Ewe',
		'nd_ZW'       => 'North Ndebele (Zimbabwe)',
		'bem'         => 'Bemba',
		'uz'          => 'Uzbek',
		'sw_KE'       => 'Swahili (Kenya)',
		'sq_AL'       => 'Albanian (Albania)',
		'hr_HR'       => 'Croatian (Croatia)',
		'mas_KE'      => 'Masai (Kenya)',
		'el'          => 'Greek',
		'ti_ET'       => 'Tigrinya (Ethiopia)',
		'es_AR'       => 'Spanish (Argentina)',
		'pl'          => 'Polish',
		'en'          => 'English',
		'eo'          => 'Esperanto',
		'shi'         => 'Tachelhit',
		'kok'         => 'Konkani',
		'fr_CF'       => 'French (Central African Republic)',
		'fr_RE'       => 'French (Réunion)',
		'mas'         => 'Masai',
		'rof'         => 'Rombo',
		'ru_UA'       => 'Russian (Ukraine)',
		'yo_NG'       => 'Yoruba (Nigeria)',
		'dav_KE'      => 'Taita (Kenya)',
		'gv_GB'       => 'Manx (United Kingdom)',
		'pa_Arab'     => 'Punjabi (Arabic)',
		'es'          => 'Spanish',
		'teo_UG'      => 'Teso (Uganda)',
		'ps'          => 'Pashto',
		'es_PR'       => 'Spanish (Puerto Rico)',
		'fr_MF'       => 'French (Saint Martin)',
		'et'          => 'Estonian',
		'pt'          => 'Portuguese',
		'eu'          => 'Basque',
		'ka'          => 'Georgian',
		'rwk_TZ'      => 'Rwa (Tanzania)',
		'nb_NO'       => 'Norwegian Bokmål (Norway)',
		'fr_CG'       => 'French (Congo - Brazzaville)',
		'cgg'         => 'Chiga',
		'zh_Hant_TW'  => 'Chinese (Traditional Han, Taiwan)',
		'sr_Cyrl_ME'  => 'Serbian (Cyrillic, Montenegro)',
		'lag'         => 'Langi',
		'ses_ML'      => 'Koyraboro Senni (Mali)',
		'en_ZW'       => 'English (Zimbabwe)',
		'ak_GH'       => 'Akan (Ghana)',
		'vi_VN'       => 'Vietnamese (Vietnam)',
		'sv_FI'       => 'Swedish (Finland)',
		'to_TO'       => 'Tonga (Tonga)',
		'fr_MG'       => 'French (Madagascar)',
		'fr_GA'       => 'French (Gabon)',
		'fr_CH'       => 'French (Switzerland)',
		'de_CH'       => 'German (Switzerland)',
		'es_US'       => 'Spanish (United States)',
		'ki'          => 'Kikuyu',
		'my_MM'       => 'Burmese (Myanmar [Burma])',
		'vi'          => 'Vietnamese',
		'ar_QA'       => 'Arabic (Qatar)',
		'ga_IE'       => 'Irish (Ireland)',
		'rwk'         => 'Rwa',
		'bez'         => 'Bena',
		'ee_GH'       => 'Ewe (Ghana)',
		'kk'          => 'Kazakh',
		'as_IN'       => 'Assamese (India)',
		'ca_ES'       => 'Catalan (Spain)',
		'kl'          => 'Kalaallisut',
		'fr_SN'       => 'French (Senegal)',
		'ne_IN'       => 'Nepali (India)',
		'km'          => 'Khmer',
		'ms_BN'       => 'Malay (Brunei)',
		'ar_LB'       => 'Arabic (Lebanon)',
		'ta_LK'       => 'Tamil (Sri Lanka)',
		'kn'          => 'Kannada',
		'ur_IN'       => 'Urdu (India)',
		'fr_CI'       => 'French (Côte d’Ivoire)',
		'ko'          => 'Korean',
		'ha_Latn_NG'  => 'Hausa (Latin, Nigeria)',
		'sg_CF'       => 'Sango (Central African Republic)',
		'om_ET'       => 'Oromo (Ethiopia)',
		'zh_Hant_MO'  => 'Chinese (Traditional Han, Macau SAR China)',
		'uk_UA'       => 'Ukrainian (Ukraine)',
		'fa'          => 'Persian',
		'mt_MT'       => 'Maltese (Malta)',
		'ki_KE'       => 'Kikuyu (Kenya)',
		'luy_KE'      => 'Luyia (Kenya)',
		'kw'          => 'Cornish',
		'pa_Guru_IN'  => 'Punjabi (Gurmukhi, India)',
		'en_IN'       => 'English (India)',
		'kab'         => 'Kabyle',
		'ar_IQ'       => 'Arabic (Iraq)',
		'ff'          => 'Fulah',
		'en_TT'       => 'English (Trinidad and Tobago)',
		'bez_TZ'      => 'Bena (Tanzania)',
		'es_NI'       => 'Spanish (Nicaragua)',
		'uz_Arab'     => 'Uzbek (Arabic)',
		'ne_NP'       => 'Nepali (Nepal)',
		'fi'          => 'Finnish',
		'khq'         => 'Koyra Chiini',
		'gsw'         => 'Swiss German',
		'zh_Hans_MO'  => 'Chinese (Simplified Han, Macau SAR China)',
		'en_MH'       => 'English (Marshall Islands)',
		'hu_HU'       => 'Hungarian (Hungary)',
		'en_GB'       => 'English (United Kingdom)',
		'fr_BE'       => 'French (Belgium)',
		'de_BE'       => 'German (Belgium)',
		'saq'         => 'Samburu',
		'be_BY'       => 'Belarusian (Belarus)',
		'sl_SI'       => 'Slovenian (Slovenia)',
		'sr_Latn_RS'  => 'Serbian (Latin, Serbia)',
		'fo'          => 'Faroese',
		'fr'          => 'French',
		'xog'         => 'Soga',
		'fr_BF'       => 'French (Burkina Faso)',
		'tzm'         => 'Central Morocco Tamazight',
		'sk_SK'       => 'Slovak (Slovakia)',
		'fr_ML'       => 'French (Mali)',
		'he_IL'       => 'Hebrew (Israel)',
		'ha_Latn_NE'  => 'Hausa (Latin, Niger)',
		'ru_RU'       => 'Russian (Russia)',
		'fr_CM'       => 'French (Cameroon)',
		'teo_KE'      => 'Teso (Kenya)',
		'seh_MZ'      => 'Sena (Mozambique)',
		'kl_GL'       => 'Kalaallisut (Greenland)',
		'fi_FI'       => 'Finnish (Finland)',
		'kam'         => 'Kamba',
		'es_ES'       => 'Spanish (Spain)',
		'af'          => 'Afrikaans',
		'asa_TZ'      => 'Asu (Tanzania)',
		'cs_CZ'       => 'Czech (Czech Republic)',
		'tr_TR'       => 'Turkish (Turkey)',
		'es_PY'       => 'Spanish (Paraguay)',
		'tzm_Latn_MA' => 'Central Morocco Tamazight (Latin, Morocco)',
		'lg'          => 'Ganda',
		'ebu'         => 'Embu',
		'en_HK'       => 'English (Hong Kong SAR China)',
		'nl_NL'       => 'Dutch (Netherlands)',
		'en_BE'       => 'English (Belgium)',
		'ms_MY'       => 'Malay (Malaysia)',
		'es_UY'       => 'Spanish (Uruguay)',
		'ar_BH'       => 'Arabic (Bahrain)',
		'kw_GB'       => 'Cornish (United Kingdom)',
		'ak'          => 'Akan',
		'chr'         => 'Cherokee',
		'dav'         => 'Taita',
		'lag_TZ'      => 'Langi (Tanzania)',
		'am'          => 'Amharic',
		'so_DJ'       => 'Somali (Djibouti)',
		'shi_Tfng_MA' => 'Tachelhit (Tifinagh, Morocco)',
		'sr_Latn_ME'  => 'Serbian (Latin, Montenegro)',
		'sn_ZW'       => 'Shona (Zimbabwe)',
		'or_IN'       => 'Oriya (India)',
		'ar'          => 'Arabic',
		'as'          => 'Assamese',
		'fr_BI'       => 'French (Burundi)',
		'jmc_TZ'      => 'Machame (Tanzania)',
		'chr_US'      => 'Cherokee (United States)',
		'eu_ES'       => 'Basque (Spain)',
		'saq_KE'      => 'Samburu (Kenya)',
		'vun'         => 'Vunjo',
		'lt'          => 'Lithuanian',
		'naq_NA'      => 'Nama (Namibia)',
		'ga'          => 'Irish',
		'af_NA'       => 'Afrikaans (Namibia)',
		'kea_CV'      => 'Kabuverdianu (Cape Verde)',
		'es_DO'       => 'Spanish (Dominican Republic)',
		'lv'          => 'Latvian',
		'kok_IN'      => 'Konkani (India)',
		'de_LI'       => 'German (Liechtenstein)',
		'fr_BJ'       => 'French (Benin)',
		'az'          => 'Azerbaijani',
		'guz_KE'      => 'Gusii (Kenya)',
		'rw_RW'       => 'Kinyarwanda (Rwanda)',
		'mg_MG'       => 'Malagasy (Madagascar)',
		'km_KH'       => 'Khmer (Cambodia)',
		'gl'          => 'Galician',
		'shi_Tfng'    => 'Tachelhit (Tifinagh)',
		'ar_AE'       => 'Arabic (United Arab Emirates)',
		'fr_MQ'       => 'French (Martinique)',
		'rm'          => 'Romansh',
		'sv_SE'       => 'Swedish (Sweden)',
		'az_Cyrl'     => 'Azerbaijani (Cyrillic)',
		'ro'          => 'Romanian',
		'so_ET'       => 'Somali (Ethiopia)',
		'en_ZA'       => 'English (South Africa)',
		'ii_CN'       => 'Sichuan Yi (China)',
		'fr_BL'       => 'French (Saint Barthélemy)',
		'hi_IN'       => 'Hindi (India)',
		'gu'          => 'Gujarati',
		'mer_KE'      => 'Meru (Kenya)',
		'nn_NO'       => 'Norwegian Nynorsk (Norway)',
		'gv'          => 'Manx',
		'ru'          => 'Russian',
		'ar_DZ'       => 'Arabic (Algeria)',
		'ar_SY'       => 'Arabic (Syria)',
		'en_MP'       => 'English (Northern Mariana Islands)',
		'nl_BE'       => 'Dutch (Belgium)',
		'rw'          => 'Kinyarwanda',
		'be'          => 'Belarusian',
		'en_VI'       => 'English (U.S. Virgin Islands)',
		'es_CL'       => 'Spanish (Chile)',
		'bg'          => 'Bulgarian',
		'mg'          => 'Malagasy',
		'hy_AM'       => 'Armenian (Armenia)',
		'zu_ZA'       => 'Zulu (South Africa)',
		'guz'         => 'Gusii',
		'mk'          => 'Macedonian',
		'es_VE'       => 'Spanish (Venezuela)',
		'ml'          => 'Malayalam',
		'bm'          => 'Bambara',
		'khq_ML'      => 'Koyra Chiini (Mali)',
		'bn'          => 'Bengali',
		'ps_AF'       => 'Pashto (Afghanistan)',
		'so_SO'       => 'Somali (Somalia)',
		'sr_Cyrl'     => 'Serbian (Cyrillic)',
		'pl_PL'       => 'Polish (Poland)',
		'fr_GN'       => 'French (Guinea)',
		'bo'          => 'Tibetan',
		'om_KE'       => 'Oromo (Kenya)',
	);

	return $code && isset( $site_languages[ $code ] ) ? $site_languages[ $code ] : $code;
}

/**
 * Get current user capability.
 *
 * @param string $type Capability type.
 */
function wtai_current_user_can( $type = '' ) {
	if ( is_super_admin() ) {
		return true;
	} else {
		return current_user_can( $type );
	}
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
		'wtai_language'      => apply_filters( 'wtai_column_language', get_locale(), $post ),
		'wtai_generate_date' => get_post_meta( $post_id, 'wtai_generate_date', true ),
		'wtai_transfer_date' => get_post_meta( $post_id, 'wtai_transfer_date', true ),
		'wtai_data'          => wp_json_encode( $post_return ),
	);

	return wp_json_encode( $post_return );
}

/*
Preview Change Hooks in
name="description" = page description
property="og:title" = page title
property="og:description" = page description
name="twitter:title" = page title
name="twitter:description" = page description
*/
/* WordPress SEO PLUGIN (YOAST) */

/**
 * Preview changes data fetch.
 */
function wtai_preview_changes() {
	if ( ! is_product() ) {
		return array();
	}

	global $post;
	$product_id = $post->ID;

	if ( ! $product_id ) {
		return array();
	}

	$results = apply_filters( 'wtai_generate_product_text', array(), $product_id, array( 'historyCount' => 1 ) );

	$preview_fields = array();

	foreach ( $results as $key => $value ) {
		if ( isset( $value['page_title'] ) ) {
			$preview_fields['page_title'] = stripslashes_deep( $value['page_title'][0]['value'] );
		}
		if ( isset( $value['page_description'] ) ) {
			$preview_fields['page_description'] = stripslashes_deep( $value['page_description'][0]['value'] );
		}
		if ( isset( $value['product_description'] ) ) {
			$product_description = stripslashes_deep( $value['product_description'][0]['value'] );
			$product_description = wtai_normalize_paragraph_spacing( $product_description );
			$product_description = wtai_attach_image_data_to_content( $product_description, 'product', $product_id );

			$preview_fields['product_description'] = $product_description;
		}
		if ( isset( $value['product_excerpt'] ) ) {
			$product_excerpt = stripslashes_deep( $value['product_excerpt'][0]['value'] );
			$product_excerpt = wtai_normalize_paragraph_spacing( $product_excerpt );
			$product_excerpt = wtai_attach_image_data_to_content( $product_excerpt, 'product', $product_id );

			$preview_fields['product_excerpt'] = $product_excerpt;
		}
		if ( isset( $value['open_graph'] ) ) {
			$preview_fields['open_graph'] = stripslashes_deep( $value['open_graph'][0]['value'] );
		}
		break;
	}

	return $preview_fields;
}

/**
 * Preview changes data fetch.
 */
function wtai_preview_category_changes() {
	if ( ! is_product_category() ) {
		return array();
	}

	$term        = get_queried_object();
	$category_id = $term->term_id;

	if ( ! $category_id ) {
		return array();
	}

	$results = apply_filters( 'wtai_generate_category_text', array(), $category_id, array( 'historyCount' => 1 ) );

	$preview_fields = array();

	foreach ( $results as $key => $value ) {
		if ( isset( $value['page_title'] ) ) {
			$preview_fields['page_title'] = stripslashes_deep( $value['page_title'][0]['value'] );
		}
		if ( isset( $value['page_description'] ) ) {
			$preview_fields['page_description'] = stripslashes_deep( $value['page_description'][0]['value'] );
		}
		if ( isset( $value['category_description'] ) ) {
			$category_description = stripslashes_deep( $value['category_description'][0]['value'] );
			$category_description = wtai_normalize_paragraph_spacing( $category_description );
			$category_description = wtai_attach_image_data_to_content( $category_description, 'category', $category_id );

			$preview_fields['category_description'] = $category_description;
		}
		if ( isset( $value['open_graph'] ) ) {
			$preview_fields['open_graph'] = stripslashes_deep( $value['open_graph'][0]['value'] );
		}
		break;
	}

	return $preview_fields;
}

/**
 * Preview product title.
 *
 * @param string $title Product title.
 */
function wtai_preview_product_title( $title ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['page_title'] ) ) {
			$title = nl2br( $fields['page_title'] );
		}
	}
	return $title;
}
add_filter( 'aioseo_title', 'wtai_preview_product_title', PHP_INT_MAX ); // all in one seo.

/**
 * Preview product content.
 *
 * @param string $content Product content.
 */
function wtai_preview_product_description( $content ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		$fields = wtai_preview_changes();

		if ( isset( $fields['product_description'] ) ) {
			$content = nl2br( $fields['product_description'] );
		}
	}
	return $content;
}
add_filter( 'the_content', 'wtai_preview_product_description' );

/**
 * Preview product description.
 *
 * @param string $content Product description.
 */
function wtai_preview_product_description_tab( $content ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		$fields = wtai_preview_changes();

		if ( isset( $fields['product_description'] ) ) {
			$content = wpautop( $fields['product_description'] );
		}
	}
	echo do_shortcode( $content );
}

/**
 * Filter woocommerce_product_tabs for preview display.
 *
 * @param array $tabs Product tabs.
 */
function wtai_display_empty_description_tab( $tabs ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] && isset( $fields['product_description'] ) ) {
		$fields = wtai_preview_changes();

		$tabs['description'] = array(
			'title'    => __( 'Description', 'writetext-ai' ),
			'priority' => 10,
			'callback' => 'wtai_preview_product_description_tab',
		);
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'wtai_display_empty_description_tab' );

/**
 * Preview Product short description.
 *
 * @param string $excerpt Product short description.
 */
function wtai_preview_product_excerpt( $excerpt ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		$fields = wtai_preview_changes();
		if ( isset( $fields['product_excerpt'] ) ) {
			$excerpt = wpautop( $fields['product_excerpt'] );
		}
	}
	return $excerpt;
}
add_filter( 'woocommerce_short_description', 'wtai_preview_product_excerpt' );

/**
 * Preview Category description.
 *
 * @param string $description Category description.
 * @param object $term        Category term.
 */
function wtai_preview_product_category_desc( $description, $term ) {
	if ( ! $term ) {
		$term = get_queried_object();
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		$fields = wtai_preview_category_changes();
		if ( isset( $fields['category_description'] ) ) {
			$description = wpautop( $fields['category_description'] );
		}
	}
	return $description;
}
add_filter( 'woocommerce_taxonomy_archive_description_raw', 'wtai_preview_product_category_desc', 10, 2 );

/**
 * Preview wpseo meta title.
 *
 * @param string $title Product title.
 */
function wtai_preview_wpseo_metatitle( $title ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['page_title'] ) ) {
			$title = wp_strip_all_tags( $fields['page_title'] );
		}
	}
	return $title;
}
add_filter( 'wpseo_title', 'wtai_preview_wpseo_metatitle' );
add_filter( 'wpseo_opengraph_title', 'wtai_preview_wpseo_metatitle' );
add_filter( 'wpseo_twitter_title', 'wtai_preview_wpseo_metatitle' );

/**
 * Preview wpseo meta desc.
 *
 * @param string $description Product description.
 */
function wtai_preview_wpseo_metadesc( $description ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['page_description'] ) ) {
			$description = wp_strip_all_tags( $fields['page_description'] );
		}
	}
	return $description;
}
add_filter( 'wpseo_metadesc', 'wtai_preview_wpseo_metadesc' );
add_filter( 'rank_math/frontend/description', 'wtai_preview_wpseo_metadesc', PHP_INT_MAX, 2 );

/**
 * Preview wpseo og desc.
 *
 * @param string $description Product description.
 */
function wtai_preview_wpseo_og_description( $description ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['open_graph'] ) ) {
			$description = wp_strip_all_tags( $fields['open_graph'] );
		}
	}
	return $description;
}
add_filter( 'wpseo_opengraph_desc', 'wtai_preview_wpseo_og_description' );
add_filter( 'wpseo_twitter_description', 'wtai_preview_wpseo_og_description' );

/* RANK MATH PLUGIN */

/**
 * Preview rank math OG title.
 *
 * @param string $title Product title.
 */
function wtai_preview_rankmath_og_title( $title ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['page_title'] ) ) {
			$title = wp_strip_all_tags( $fields['page_title'] );
		}
	}
	return $title;
}
add_filter( 'rank_math/frontend/title', 'wtai_preview_rankmath_og_title', 10, 2 );

/**
 * Preview rank math OG desc.
 *
 * @param string $description Product description.
 */
function wtai_preview_rankmath_og_desc( $description ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['page_description'] ) ) {
			$description = wp_strip_all_tags( $fields['page_description'] );
		}
	}
	return $description;
}
add_filter( 'rank_math/frontend/description', 'wtai_preview_rankmath_og_desc', 10, 2 );

/**
 * Preview rank math header data.
 */
add_action(
	'rank_math/head',
	function () {
     // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			remove_all_actions( 'rank_math/opengraph/facebook' );
			remove_all_actions( 'rank_math/opengraph/twitter' );

			if ( is_product() ) {
				$fields = wtai_preview_changes();
			} elseif ( is_product_category() ) {
				$fields = wtai_preview_category_changes();
			}

			$new_meta = '';
			if ( isset( $fields['page_title'] ) ) {
				$title     = wp_strip_all_tags( $fields['page_title'] );
				$new_meta  = '<meta property="og:title" content="' . $title . '">';
				$new_meta .= '<meta property="twitter:title" content="' . $title . '">';
			}
			if ( isset( $fields['page_description'] ) ) {
				$description = wp_strip_all_tags( $fields['page_description'] );
			}
			if ( isset( $fields['open_graph'] ) ) {
				$opengraph_desc = wp_strip_all_tags( $fields['open_graph'] );
				$new_meta      .= '<meta property="og:description" content="' . $opengraph_desc . '">';
				$new_meta      .= '<meta property="twitter:description" content="' . $opengraph_desc . '">';
			}

			echo wp_kses( $new_meta, wtai_kses_allowed_html() ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
);

/**
 * Preview AIOSEO filters.
 */
function wtai_aioseo_filters() {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
		add_filter( 'aioseo_description', 'wtai_preview_aioseo_meta_description' );
		add_filter( 'aioseo_facebook_tags', 'wtai_preview_aioseo_facebook_tags' );
		add_filter( 'aioseo_twitter_tags', 'wtai_preview_aioseo_twitter_tags' );
	}
}
add_action( 'wp', 'wtai_aioseo_filters', 9999 );

/**
 * Preview AIOSEO meta desc.
 *
 * @param string $description Product description.
 */
function wtai_preview_aioseo_meta_description( $description ) {
	if ( is_product() ) {
		$fields = wtai_preview_changes();
	} elseif ( is_product_category() ) {
		$fields = wtai_preview_category_changes();
	}

	if ( isset( $fields['page_description'] ) ) {
		$description = wp_strip_all_tags( $fields['page_description'] );
	}
	return $description;
}

/**
 * Preview AIOSEO facebook desc.
 *
 * @param string $facebook_meta Product description.
 */
function wtai_preview_aioseo_facebook_tags( $facebook_meta ) {
	if ( is_product() ) {
		$fields = wtai_preview_changes();
	} elseif ( is_product_category() ) {
		$fields = wtai_preview_category_changes();
	}

	if ( isset( $fields['page_title'] ) ) {
		$title                     = wp_strip_all_tags( $fields['page_title'] );
		$facebook_meta['og:title'] = $title;
	}
	if ( isset( $fields['open_graph'] ) ) {
		$opengraph_desc                  = wp_strip_all_tags( $fields['open_graph'] );
		$facebook_meta['og:description'] = $opengraph_desc;
	}
	return $facebook_meta;
}

/**
 * Preview AIOSEO twitter desc.
 *
 * @param string $twitter_meta Product description.
 */
function wtai_preview_aioseo_twitter_tags( $twitter_meta ) {
	if ( is_product() ) {
		$fields = wtai_preview_changes();
	} elseif ( is_product_category() ) {
		$fields = wtai_preview_category_changes();
	}

	if ( isset( $fields['page_title'] ) ) {
		$title                         = wp_strip_all_tags( $fields['page_title'] );
		$twitter_meta['twitter:title'] = $title;
	}

	if ( isset( $fields['page_description'] ) ) {
		$description = wp_strip_all_tags( $fields['page_description'] );
	}

	if ( isset( $fields['open_graph'] ) ) {
		$opengraph_desc = wp_strip_all_tags( $fields['open_graph'] );
		if ( $opengraph_desc ) {
			$description = $opengraph_desc;
		}

		$twitter_meta['twitter:description'] = $description;
	}

	return $twitter_meta;
}

/**
 * Hide update notice in writextai page.
 */
function wtai_hide_update_messages() {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) ) {
		if ( wtai_is_allowed_beta_language() ) {
			remove_all_actions( 'admin_notices' );
		}
	}
}
add_action( 'admin_head', 'wtai_hide_update_messages' );

/**
 * Get bulk generate jobs.
 *
 * @param bool $fetch_api                  Fetch API.
 * @param bool $consider_user_done_request Consider user done request.
 */
function wtai_get_bulk_generate_jobs_v1( $fetch_api = true, $consider_user_done_request = true ) {
	// Get generate jobs.

	$all_bulk_requests = wtai_get_all_bulk_requests();

	$all_bulk_current_user_done_requests = wtai_get_done_requests_for_current_user(); // done request for the current user.

	$current_user_id = get_current_user_id();
	$jobs            = array();
	$own_job         = array();
	foreach ( $all_bulk_requests as $user_id => $bulk_request ) {
		$request_id            = $bulk_request['request_id'];
		$product_ids           = $bulk_request['product_ids'];
		$date_bulk_generated   = $bulk_request['date_bulk_generated'];
		$is_doing_ko           = $bulk_request['is_doing_ko'];
		$is_doing_bulk_ko_only = $bulk_request['is_doing_bulk_ko_only'];

		$is_completed_by_user = false;
		if ( $consider_user_done_request && $all_bulk_current_user_done_requests
			&& in_array( $request_id, $all_bulk_current_user_done_requests, true )
		) {
			$is_completed_by_user = true;
		}

		if ( $is_completed_by_user ) {
			continue; // Lets move on to the next record.
		}

		$request = array();
		if ( $fetch_api ) {
			$request = apply_filters( 'wtai_generate_product_bulk', array(), $request_id );

			if ( 1 === count( $product_ids ) && 1 === intval( $request['error'] ) && 404 === intval( $request['http_header'] ) ) {
				$request = array(
					'id'           => $request_id,
					'status'       => 'Completed',
					'completedIds' => $product_ids,
					'completed'    => count( $product_ids ),
					'total'        => count( $product_ids ),
					'api_results'  => $request,
				);

				// GET KO status.
				if ( 1 === intval( $is_doing_ko ) || 1 === intval( $is_doing_bulk_ko_only ) ) {
					// Lets check if item failed.
					$ko_failed_product_ids = apply_filters( 'wtai_get_record_keyword_optimization_list', array(), 'product', array( 'failed' ), '', $product_ids );

					$failed_total = 0;
					$failed_ids   = array();
					foreach ( $ko_failed_product_ids as $ko_failed_data ) {
						++$failed_total;
						$failed_ids[] = $ko_failed_data['recordId'];
					}

					$request['failed']    = $failed_total;
					$request['failedIds'] = $failed_ids;
				}
			}

			if ( 'Failed' === $request['status'] || 'Completed' === $request['status'] ) {
				$finished_bulk_requests[] = $request_id;
			}
		}

		if ( $current_user_id === $user_id ) {
			$own_job = array(
				'request_id'            => $request_id,
				'user_id'               => $user_id,
				'product_ids'           => $product_ids,
				'request'               => $request,
				'date_bulk_generated'   => $date_bulk_generated,
				'type'                  => 'generate',
				'is_doing_ko'           => $is_doing_ko,
				'is_doing_bulk_ko_only' => $is_doing_bulk_ko_only,
			);
		} else {
			$jobs[] = array(
				'request_id'            => $request_id,
				'user_id'               => $user_id,
				'product_ids'           => $product_ids,
				'request'               => $request,
				'date_bulk_generated'   => $date_bulk_generated,
				'type'                  => 'generate',
				'is_doing_ko'           => $is_doing_ko,
				'is_doing_bulk_ko_only' => $is_doing_bulk_ko_only,
			);
		}
	}

	// Get transfer jobs.
	$transfer_product_jobs                = wtai_get_all_bulk_transfer_products();
	$all_bulk_current_user_done_transfers = wtai_get_done_transfers_for_current_user(); // done request for the current user.

	if ( $transfer_product_jobs ) {
		foreach ( $transfer_product_jobs as $user_id => $data ) {
			$product_ids = $data['product_ids'];
			$product_ids = array_unique( $product_ids );
			$product_ids = array_values( $product_ids );

			$date_bulk_generated = $data['date_bulk_generated'];
			$completed_ids       = $data['completed_ids'];

			$is_completed_by_user = false;
			if ( $consider_user_done_request && $all_bulk_current_user_done_transfers ) {
				if ( in_array( $user_id, $all_bulk_current_user_done_transfers, true ) ) {
					$is_completed_by_user = true;
				}
			}

			if ( $is_completed_by_user ) {
				continue; // lets move on to the next record.
			}

			if ( $current_user_id === $user_id ) {
				$own_job = array(
					'user_id'             => $user_id,
					'product_ids'         => $product_ids,
					'completed_ids'       => $completed_ids,
					'date_bulk_generated' => $date_bulk_generated,
					'type'                => 'transfer',
				);
			} else {
				$jobs[] = array(
					'user_id'             => $user_id,
					'product_ids'         => $product_ids,
					'completed_ids'       => $completed_ids,
					'date_bulk_generated' => $date_bulk_generated,
					'type'                => 'transfer',
				);
			}
		}
	}

	if ( $jobs ) {
		$columns = array_column( $jobs, 'date_bulk_generated' );
		array_multisort( $columns, SORT_DESC, $jobs );

		if ( $own_job ) {
			array_unshift( $jobs, $own_job );
		}
	} elseif ( $own_job ) {
		$jobs[] = $own_job;
	}

	return $jobs;
}

/**
 * Get bulk generate jobs.
 *
 * @return array Bulk generate jobs.
 */
function wtai_get_bulk_generate_jobs() {
	$active_jobs = apply_filters( 'wtai_generate_product_bulk_queue_all', array() );

	$jobs = array();
	foreach ( $active_jobs as $job ) {
		$is_doing_ko           = false;
		$is_doing_bulk_ko_only = false;
		$sub_type_id           = $job['subType'];
		$record_type           = $job['recordType'];
		$total_count           = intval( $job['total'] );

		if ( 'category' === strtolower( $record_type ) ) {
			// Skip category jobs.
			continue;
		}

		if ( $total_count <= 1 ) {
			// Skip jobs with total count less than or equal to 1.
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
 * Get bulk generate products.
 */
function wtai_get_current_user_bulk_generation_products() {
	$user_id       = get_current_user_id();
	$generated_ids = wtai_get_user_meta( $user_id, 'wtai_bulk_generated_ids', true );

	if ( ! $generated_ids ) {
		$generated_ids = array();
	}

	return $generated_ids;
}

/**
 * Record current user bulk generated products.
 *
 * @param array $product_ids Product IDs.
 */
function wtai_record_current_user_bulk_generation_products( $product_ids = array() ) {
	$user_id = get_current_user_id();
	wtai_update_user_meta( $user_id, 'wtai_bulk_generated_ids', $product_ids );
}

/**
 * Get current user bulk request ID.
 */
function wtai_get_current_user_bulk_request_id() {
	$user_id    = get_current_user_id();
	$request_id = wtai_get_user_meta( $user_id, 'wtai_bulk_request_id', true );

	if ( ! $request_id ) {
		$request_id = array();
	}

	return $request_id;
}

/**
 * Record current user bulk record id.
 *
 * @param string $request_id Request ID.
 */
function wtai_record_current_user_bulk_request_id( $request_id = '' ) {
	$user_id = get_current_user_id();

	wtai_update_user_meta( $user_id, 'wtai_bulk_request_id', $request_id );
}

/**
 * Get all bulk requests.
 */
function wtai_get_all_bulk_requests() {
	$user_id = get_current_user_id();

	$current_requests = get_option( 'wtai_bulk_generate_request', array() );

	if ( ! $current_requests ) {
		$current_requests = array();
	}

	// get current user requests.
	$current_user_request_id = wtai_get_current_user_bulk_request_id();
	$current_user_products   = wtai_get_current_user_bulk_generation_products();
	if ( $current_user_request_id && ! isset( $current_requests[ $user_id ] ) ) {
		wtai_record_all_bulk_requests( $current_user_request_id, $current_user_products );
	}

	return $current_requests;
}

/**
 * Record all bulk requests.
 *
 * @param string $request_id  Request ID.
 * @param array  $product_ids Product IDs.
 * @param bool   $is_doing_ko Is doing keyword optimization.
 * @param bool   $is_doing_bulk_ko_only Is doing bulk keyword optimization.
 */
function wtai_record_all_bulk_requests( $request_id = '', $product_ids = array(), $is_doing_ko = false, $is_doing_bulk_ko_only = false ) {
	$current_user_id = get_current_user_id();

	$current_requests = get_option( 'wtai_bulk_generate_request', array() );

	if ( ! $current_requests ) {
		$current_requests = array();
	}

	$current_requests[ $current_user_id ] = array(
		'request_id'            => $request_id,
		'product_ids'           => $product_ids,
		'date_bulk_generated'   => current_time( 'mysql' ),
		'is_doing_ko'           => $is_doing_ko,
		'is_doing_bulk_ko_only' => $is_doing_bulk_ko_only,
	);

	update_option( 'wtai_bulk_generate_request', $current_requests );

	return $current_requests;
}

/**
 * Record bulk request and product ids.
 *
 * @param string $request_id  Request ID.
 * @param array  $product_ids Product IDs.
 * @param bool   $is_doing_ko Is doing keyword optimization.
 * @param bool   $is_doing_bulk_ko_only Is doing bulk keyword optimization.
 */
function wtai_record_bulk_generation( $request_id, $product_ids, $is_doing_ko = false, $is_doing_bulk_ko_only = false ) {
	wtai_record_all_bulk_requests( $request_id, $product_ids, $is_doing_ko, $is_doing_bulk_ko_only );
	wtai_record_current_user_bulk_request_id( $request_id );
	wtai_record_current_user_bulk_generation_products( $product_ids );
	wtai_record_all_bulk_product_ids();
}

/**
 * Get done bulk requests.
 */
function wtai_get_done_requests() {
	$done_requests = get_option( 'wtai_bulk_generate_request_done', array() );

	if ( ! $done_requests ) {
		$done_requests = array();
	}

	return $done_requests;
}

/**
 * Get done product requests.
 */
function wtai_get_done_products() {
	$done_requests = get_option( 'wtai_bulk_generate_products_done', array() );

	if ( ! $done_requests ) {
		$done_requests = array();
	}

	return $done_requests;
}

/**
 * Get done requests for current user.
 */
function wtai_get_done_requests_for_current_user() {
	$done_requests = wtai_get_done_requests();

	if ( ! $done_requests ) {
		$done_requests = array();
	}

	$current_user_id                = get_current_user_id();
	$done_requests_for_current_user = array();
	foreach ( $done_requests as $user_id => $request_ids ) {
		if ( $current_user_id === $user_id ) {
			if ( is_array( $request_ids ) ) {
				foreach ( $request_ids as $request_id ) {
					$done_requests_for_current_user[] = $request_id;
				}
			}
		}
	}

	return $done_requests_for_current_user;
}

/**
 * Get done products for current user.
 */
function wtai_get_done_products_for_current_user() {
	$done_products = wtai_get_done_products();

	if ( ! $done_products ) {
		$done_products = array();
	}

	$current_user_id                = get_current_user_id();
	$done_products_for_current_user = array();
	foreach ( $done_products as $user_id => $products_ids ) {
		if ( $current_user_id === $user_id ) {
			if ( is_array( $products_ids ) ) {
				foreach ( $products_ids as $product_id ) {
					$done_products_for_current_user[] = $product_id;
				}
			}
		}
	}

	return $done_products_for_current_user;
}

/**
 * Get done transfer users.
 */
function wtai_get_done_transfer_users() {
	$done_requests = get_option( 'wtai_bulk_transfer_users_done', array() );

	if ( ! $done_requests ) {
		$done_requests = array();
	}

	return $done_requests;
}

/**
 * Get done transfer users for current user.
 */
function wtai_get_done_transfers_for_current_user() {
	$done_products = wtai_get_done_transfer_users();

	if ( ! $done_products ) {
		$done_products = array();
	}

	$current_user_id                 = get_current_user_id();
	$done_transfers_for_current_user = array();
	foreach ( $done_products as $user_id => $user_ids ) {
		if ( $current_user_id === $user_id ) {
			if ( is_array( $user_ids ) ) {
				foreach ( $user_ids as $done_user_id ) {
					$done_transfers_for_current_user[] = $done_user_id;
				}
			}
		}
	}

	return $done_transfers_for_current_user;
}

/**
 * Clear user bulk generation.
 *
 * @param string $request_specific_id Request specific ID.
 */
function wtai_clear_user_bulk_generation( $request_specific_id = '' ) {
	$current_user_id = get_current_user_id();

	$all_requests                    = get_option( 'wtai_bulk_generate_request', array() );
	$hide_for_current_users          = get_option( 'wtai_bulk_generate_request_done', array() );
	$hide_products_for_current_users = get_option( 'wtai_bulk_generate_products_done', array() );

	if ( ! is_array( $hide_for_current_users ) ) {
		$hide_for_current_users = array();
	}

	if ( ! is_array( $hide_products_for_current_users ) ) {
		$hide_products_for_current_users = array();
	}

	$user_done_request    = array();
	$user_done_productids = array();

	if ( isset( $hide_for_current_users[ $current_user_id ] ) && is_array( $hide_for_current_users[ $current_user_id ] ) ) {
		$user_done_request = $hide_for_current_users[ $current_user_id ];
	}

	$is_own_request = false;
	if ( $all_requests ) {
		foreach ( $all_requests as $user_id => $request_data ) {
			$request_id  = $request_data['request_id'];
			$product_ids = $request_data['product_ids'];

			$do_clear = false;
			if ( '' !== $request_specific_id ) {
				if ( $request_specific_id === $request_id ) {
					$do_clear = true;
				}
			} else {
				$do_clear = true;
			}

			if ( $do_clear ) {
				if ( $current_user_id === $user_id ) {
					unset( $all_requests[ $user_id ] );

					$is_own_request = true;
				} else {
					$user_done_request[] = $request_id;

					foreach ( $product_ids as $prod_id ) {
						$user_done_productids[] = $prod_id;
					}
				}
			}
		}

		if ( $user_done_request ) {
			$user_done_request = array_unique( $user_done_request );
		}

		$hide_for_current_users[ $current_user_id ]          = $user_done_request;
		$hide_products_for_current_users[ $current_user_id ] = $user_done_productids;
	}

	if ( ! $all_requests ) {
		$hide_for_current_users          = array();
		$hide_products_for_current_users = array();
	}

	update_option( 'wtai_bulk_generate_request', $all_requests );
	update_option( 'wtai_bulk_generate_request_done', $hide_for_current_users );
	update_option( 'wtai_bulk_generate_products_done', $hide_products_for_current_users );

	if ( $is_own_request ) {
		wtai_record_current_user_bulk_request_id( '' );
		wtai_record_current_user_bulk_generation_products( '' );
	}

	// Record flag for bulk generation OK click.
	update_option( 'wtai_bulk_generate_done_initiated', '1' );

	// refresh the product ids.
	wtai_record_all_bulk_product_ids();

	$output = array(
		'is_own_request' => $is_own_request,
	);

	return $output;
}

/**
 * Record ALL bulk product ids.
 */
function wtai_record_all_bulk_product_ids() {
	$current_product_ids = array();

	$all_requests = get_option( 'wtai_bulk_generate_request', array() );
	foreach ( $all_requests as $request_data ) {
		$product_ids = $request_data['product_ids'];
		foreach ( $product_ids as $product_id ) {
			$current_product_ids[] = $product_id;
		}
	}

	update_option( 'wtai_bulk_product_ids', $current_product_ids );

	return $current_product_ids;
}

/**
 * Record current user bulk transfer products.
 *
 * @param array $product_ids Array of product ids.
 */
function wtai_record_current_user_bulk_transfer_products( $product_ids = array() ) {
	$user_id = get_current_user_id();

	wtai_update_user_meta( $user_id, 'wtai_bulk_transfer_ids', $product_ids );
}

/**
 * Get current user bulk transfer products.
 */
function wtai_get_current_user_bulk_transfer_products() {
	$user_id       = get_current_user_id();
	$generated_ids = wtai_get_user_meta( $user_id, 'wtai_bulk_transfer_ids', true );

	if ( ! $generated_ids ) {
		$generated_ids = array();
	}

	return $generated_ids;
}

/**
 * Record all bulk transfer products.
 *
 * @param array $product_ids          Array of product ids.
 * @param int   $completed_product_id Completed product id.
 */
function wtai_record_all_bulk_transfer_products( $product_ids = array(), $completed_product_id = 0 ) {
	$current_user_id = get_current_user_id();

	$current_requests = get_option( 'wtai_bulk_generate_transfers', array() );

	if ( ! $current_requests ) {
		$current_requests = array();
	}

	if ( $current_requests && isset( $current_requests[ $current_user_id ] ) ) {
		$completed_ids = $current_requests[ $current_user_id ]['completed_ids'];
	} else {
		$completed_ids = array();
	}

	if ( $completed_product_id ) {
		$completed_ids[] = $completed_product_id;
	}

	$current_requests[ $current_user_id ] = array(
		'product_ids'         => $product_ids,
		'date_bulk_generated' => current_time( 'mysql' ),
		'completed_ids'       => $completed_ids,
	);

	update_option( 'wtai_bulk_generate_transfers', $current_requests );

	return $current_requests;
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
 * Record bulk transfer products.
 *
 * @param array $product_ids          Array of product ids.
 * @param int   $completed_product_id Completed product id.
 */
function wtai_record_bulk_transfer( $product_ids, $completed_product_id = 0 ) {
	wtai_record_all_bulk_transfer_products( $product_ids, $completed_product_id );
	wtai_record_current_user_bulk_transfer_products( $product_ids );
}

/**
 * Clear user bulk transfer.
 */
function wtai_clear_user_bulk_transfer() {
	$current_user_id = get_current_user_id();

	$all_requests                    = wtai_get_all_bulk_transfer_products();
	$hide_products_for_current_users = get_option( 'wtai_bulk_transfer_users_done', array() );

	if ( ! is_array( $hide_products_for_current_users ) ) {
		$hide_products_for_current_users = array();
	}

	$user_done_ids = array();

	if ( isset( $hide_products_for_current_users[ $current_user_id ] ) && is_array( $hide_products_for_current_users[ $current_user_id ] ) ) {
		$user_done_ids = $hide_products_for_current_users[ $current_user_id ];
	}

	$is_own_request = false;
	if ( $all_requests ) {
		foreach ( $all_requests as $user_id => $request_data ) {

			$product_ids = $request_data['product_ids'];

			if ( $current_user_id === $user_id ) {
				unset( $all_requests[ $user_id ] );

				if ( $hide_products_for_current_users && is_array( $hide_products_for_current_users ) ) {
					foreach ( $hide_products_for_current_users as $uid => $uids ) {
						if ( in_array( $user_id, $uids, true ) ) {
							unset( $hide_products_for_current_users[ $uid ] );
						}
					}
				}

				$is_own_request = true;
			} else {
				$user_done_ids[] = $user_id;
			}
		}

		$hide_products_for_current_users[ $current_user_id ] = $user_done_ids;
	}

	if ( ! $all_requests ) {
		$hide_products_for_current_users = array();
	}

	update_option( 'wtai_bulk_generate_transfers', $all_requests );
	update_option( 'wtai_bulk_transfer_users_done', $hide_products_for_current_users );

	if ( $is_own_request ) {
		wtai_record_current_user_bulk_transfer_products( '' );
	}

	$output = array(
		'is_own_request' => $is_own_request,
	);

	return $output;
}

/**
 * Get finished product ids.
 *
 * @param array $jobs Jobs.
 */
function wtai_get_finished_products_ids( $jobs ) {
	$finished_product_ids = array();
	foreach ( $jobs as $job ) {
		$user_id            = $job['user_id'];
		$request            = $job['request'];
		$product_ids        = $job['product_ids'];
		$request_job_status = isset( $request['status'] ) ? $request['status'] : '';

		$is_finished = false;
		if ( 'generate' === $job['type'] ) {
			$has_generate = 1;

			if ( ! empty( $request['completedIds'] ) && is_array( $request['completedIds'] ) ) {
				$bulk_completed = count( $request['completedIds'] );
			} else {
				$bulk_completed = 0;
			}
			$bulk_total = isset( $request['total'] ) ? (int) $request['total'] : 0;
			if ( 'Completed' === $request_job_status ) {
				$is_finished = true;
			} elseif ( $bulk_completed >= $bulk_total ) {
				$is_finished = true;
			}
		}
		if ( 'transfer' === $job['type'] ) {
			$has_transfer = 1;

			$product_ids   = $job['product_ids'];
			$completed_ids = $job['completed_ids'];
			if ( $completed_ids ) {
				$completed_ids = array_unique( $completed_ids );
			}

			$bulk_completed = count( $completed_ids );
			$bulk_total     = count( $product_ids );
			if ( $bulk_completed >= $bulk_total ) {
				$is_finished = true;
			}
		}

		if ( $is_finished ) {
			$finished_product_ids = array_merge( $finished_product_ids, $product_ids );
		}
	}

	return $finished_product_ids;
}

/**
 * Get all pending bulk ids.
 *
 * @param array $finished_product_ids  Finished product ids.
 * @param bool  $check_finished_in_api Check finished in api.
 */
function wtai_get_all_pending_bulk_ids( $finished_product_ids = array(), $check_finished_in_api = false ) {
	$check_api = false;
	if ( $check_finished_in_api ) {
		$check_api = true;
	}

	$jobs = wtai_get_bulk_generate_jobs();

	if ( $check_finished_in_api ) {
		$finished_product_ids = wtai_get_finished_products_ids( $jobs );
	}

	$all_product_ids = array();
	foreach ( $jobs as $job ) {
		$product_ids = $job['product_ids'];
		if ( $product_ids ) {
			if ( $finished_product_ids ) {
				foreach ( $product_ids as $product_id ) {
					if ( ! in_array( $product_id, $finished_product_ids, true ) ) {
						$all_product_ids[] = $product_id;
					}
				}
			} else {
				$all_product_ids = array_merge( $all_product_ids, $product_ids );
			}
		}
	}

	return $all_product_ids;
}

/**
 * Get pending generation bulk ids.
 */
function wtai_get_all_pending_generation_bulk_ids() {
	$jobs = wtai_get_bulk_generate_jobs();

	$all_product_ids = array();
	foreach ( $jobs as $job ) {
		$type        = $job['type'];
		$product_ids = $job['product_ids'];
		if ( $product_ids && 'generate' === $type ) {
			$all_product_ids = array_merge( $all_product_ids, $product_ids );
		}
	}

	return $all_product_ids;
}

/**
 * Get bulk products ids.
 */
function wtai_get_bulk_products_ids() {
	$wtai_bulk_product_ids = get_option( 'wtai_bulk_product_ids', array() );

	$final_product_ids = $wtai_bulk_product_ids;

	return $final_product_ids;
}

/**
 * Get generate text fields user preference.
 */
function wtai_get_bulk_generate_text_fields_user_preference() {
	$current_user_id = get_current_user_id();

	$fields                   = wtai_get_user_meta( $current_user_id, 'wtai_bulk_generate_text_field_user_preference', true );
	$wtai_bulk_generate_popup = wtai_get_user_meta( $current_user_id, 'wtai_bulk_generate_popup', true );

	// handled if no selected and disabled bulkpopup is enabled.
	if ( ! $fields || $wtai_bulk_generate_popup ) {
		$fields_array = apply_filters( 'wtai_fields', array() );
		$fields       = array_keys( $fields_array );

		// Add alt text field.
		$fields[] = 'alt_text';
	}

	return $fields;
}

/**
 * Get transfer text fields user preference.
 */
function wtai_get_bulk_transfer_text_fields_user_preference() {
	$current_user_id = get_current_user_id();

	$fields = wtai_get_user_meta( $current_user_id, 'wtai_bulk_transfer_text_field_user_preference', true );

	if ( ! $fields ) {
		$fields_array = apply_filters( 'wtai_fields', array() );
		$fields       = array_keys( $fields_array );

		// Add alt text field.
		$fields[] = 'alt_text';
	}

	return $fields;
}

/**
 * Get user highlight cb.
 *
 * @param string $type Type.
 */
function wtai_get_user_highlight_cb( $type = 'product' ) {
	$current_user_id = get_current_user_id();

	if ( 'category' === $type ) {
		$highlight_default_flag = wtai_get_user_meta( $current_user_id, 'wtai_highlight_default_category_flag', true );
	} else {
		$highlight_default_flag = wtai_get_user_meta( $current_user_id, 'wtai_highlight_default_flag', true );
	}

	if ( ! $highlight_default_flag ) {
		// Set default value for first time user.
		if ( 'category' === $type ) {
			wtai_update_user_meta( $current_user_id, 'wtai_highlight_default_category_flag', '1' );
			wtai_update_user_meta( $current_user_id, 'wtai_highlight_category', '1' );
		} else {
			wtai_update_user_meta( $current_user_id, 'wtai_highlight_default_flag', '1' );
			wtai_update_user_meta( $current_user_id, 'wtai_highlight', '1' );
		}

		$cb = 1;
	} else {
		if ( 'category' === $type ) {
			$cb = wtai_get_user_meta( $current_user_id, 'wtai_highlight_category', true );
		} else {
			$cb = wtai_get_user_meta( $current_user_id, 'wtai_highlight', true );
		}

		if ( ! $cb ) {
			$cb = 0;
		}
	}

	return $cb;
}

/**
 * Get user comparison cb.
 *
 * @param string $type Type of comparison.
 */
function wtai_get_user_comparison_cb( $type = 'product' ) {
	if ( ! $type ) {
		$type = 'product';
	}

	$current_user_id = get_current_user_id();

	$cb = wtai_get_user_meta( $current_user_id, 'wtai_comparison_cb', true );

	// Backward compatibility.
	if ( ! $cb ) {
		$cb_product  = wtai_get_user_meta( $current_user_id, 'wtai_comparison_cb', true );
		$cb_category = wtai_get_user_meta( $current_user_id, 'wtai_comparison_category_cb', true );

		if ( $cb_product || $cb_category ) {
			$cb = 1;
		}
	}

	if ( ! $cb ) {
		$cb = 0;
	}

	return $cb;
}

/**
 * Get user preselcted types.
 *
 * @param string $type Type.
 */
function wtai_get_user_preselected_types( $type = 'product' ) {
	$current_user_id = get_current_user_id();

	$preselected_types = array();

	if ( 'category' === $type ) {
		$wtai_preselected_types_default_flag = wtai_get_user_meta( $current_user_id, 'wtai_preselected_types_default_category_flag', true );
	} else {
		$wtai_preselected_types_default_flag = wtai_get_user_meta( $current_user_id, 'wtai_preselected_types_default_flag', true );
	}

	if ( ! $wtai_preselected_types_default_flag ) {
		if ( 'category' === $type ) {
			$preselected_types = array_keys( apply_filters( 'wtai_category_fields', array() ) );
		} else {
			$preselected_types = array_keys( apply_filters( 'wtai_fields', array() ) );

			$preselected_types[] = 'image_alt_text';
		}

		// Set default values for first time user.
		if ( 'category' === $type ) {
			wtai_update_user_meta( $current_user_id, 'wtai_preselected_types_default_category_flag', '1' );
			wtai_update_user_meta( $current_user_id, 'wtai_preselected_category_types', $preselected_types );
		} else {
			wtai_update_user_meta( $current_user_id, 'wtai_preselected_types_default_flag', '1' );
			wtai_update_user_meta( $current_user_id, 'wtai_preselected_types', $preselected_types );
		}
	} elseif ( 'category' === $type ) {
		$preselected_types = wtai_get_user_meta( $current_user_id, 'wtai_preselected_category_types', true );
	} else {
		$preselected_types = wtai_get_user_meta( $current_user_id, 'wtai_preselected_types', true );
	}

	if ( ! $preselected_types ) {
		$preselected_types = array();
	}

	return $preselected_types;
}

/**
 * Set seo title for all in one seo.
 *
 * @param string $title Title.
 */
function wtai_aioseo_filter_title( $title ) {
	global $post;

	if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
		$post_id     = $post->ID;
		$title_check = get_post_meta( $post_id, '_aioseo_title', true );
		if ( $title_check ) {
			$title = wp_strip_all_tags( $title_check );
		}
	}

	return $title;
}
add_filter( 'aioseo_title', 'wtai_aioseo_filter_title' );

/**
 * Set seo description and og description for all in one seo.
 *
 * @param string $description Description.
 */
function wtai_aioseo_filter_description( $description ) {
	global $post;

	if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
		$post_id           = $post->ID;
		$description_check = get_post_meta( $post_id, '_aioseo_description', true );

		if ( $description_check ) {
			$description = wp_strip_all_tags( $description_check );
		}
	}

	return $description;
}
add_filter( 'aioseo_description', 'wtai_aioseo_filter_description' );

/**
 * Set seo fb meta for all in one seo.
 *
 * @param string $facebook_meta Facebook meta.
 */
function wtai_aioseo_filter_facebook_meta( $facebook_meta ) {
	global $post;

	if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
		$post_id           = $post->ID;
		$description_check = get_post_meta( $post_id, '_aioseo_og_description', true );
		if ( $description_check ) {
			$facebook_meta['og:description'] = wp_strip_all_tags( $description_check );
		}
	}

	return $facebook_meta;
}
add_filter( 'aioseo_facebook_tags', 'wtai_aioseo_filter_facebook_meta' );

/**
 * Set seo twitter meta for all in one seo.
 *
 * @param string $twitter_meta Twitter meta.
 */
function wtai_aioseo_filter_twitter_tags( $twitter_meta ) {
	global $post;

	if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
		$post_id           = $post->ID;
		$description_check = get_post_meta( $post_id, '_aioseo_og_description', true );
		if ( $description_check ) {
			$twitter_meta['twitter:description'] = wp_strip_all_tags( $description_check );
		}
	}

	return $twitter_meta;
}
add_filter( 'aioseo_twitter_tags', 'wtai_aioseo_filter_twitter_tags' );


/**
 * Set rank math seo title.
 *
 * @param string $title Title.
 */
function wtai_rankmath_filter_title( $title ) {
	global $post;

	if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
		$post_id     = $post->ID;
		$title_check = get_post_meta( $post_id, 'rank_math_title', true );
		if ( $title_check ) {
			$title = wp_strip_all_tags( $title_check );
		}
	}

	return $title;
}
add_filter( 'rank_math/frontend/title', 'wtai_rankmath_filter_title' );

/**
 * Set rank math seo description.
 *
 * @param string $description Description.
 */
function wtai_rankmath_filter_description( $description ) {
	global $post;

	if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
		$post_id           = $post->ID;
		$description_check = get_post_meta( $post_id, 'rank_math_description', true );
		if ( $description_check ) {
			$description = wp_strip_all_tags( $description_check );
		}
	}

	return $description;
}
add_filter( 'rank_math/frontend/description', 'wtai_rankmath_filter_description' );

/**
 * Set rank math OG description.
 *
 * @param string $description Description.
 */
function wtai_rankmath_filter_facebook_desc( $description ) {
	global $post;

	if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
		$post_id           = $post->ID;
		$description_check = get_post_meta( $post_id, 'rank_math_facebook_description', true );
		if ( $description_check ) {
			$description = wp_strip_all_tags( $description_check );
		}
	}

	return $description;
}
add_filter( 'rank_math/opengraph/facebook/og:description', 'wtai_rankmath_filter_facebook_desc' );

/**
 * Get product location code.
 *
 * @param int $product_id Product id.
 */
function wtai_get_product_location_code( $product_id = 0 ) {
	$location_code = 0;
	if ( $product_id ) {
		$location_code = get_post_meta( $product_id, 'wtai_keyword_location_code', true );
	}

	return $location_code;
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
		update_post_meta( $product_id, 'wtai_transfer_date', $last_activity_date );
	}
}

/**
 * Record category last activity.
 *
 * @param int    $category_id (default: 0).
 * @param string $type        (generate|transfer|edited).
 */
function wtai_record_category_last_activity( $category_id = 0, $type = 'generate' ) {
	if ( ! $category_id ) {
		return;
	}

	$last_activity_date = current_time( 'mysql' );

	update_term_meta( $category_id, 'wtai_last_activity_date', $last_activity_date );
	update_term_meta( $category_id, 'wtai_last_activity', $type );

	if ( 'transfer' === $type ) {
		update_term_meta( $category_id, 'wtai_transfer_date', $last_activity_date );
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
 * Record category field last activity.
 *
 * @param int    $category_id (default: 0).
 * @param string $type        (generate|transfer|edited).
 * @param string $field       (title|description|excerpt).
 */
function wtai_record_category_field_last_activity( $category_id = 0, $type = 'generate', $field = '' ) {
	if ( ! $category_id ) {
		return;
	}

	$last_activity_date = current_time( 'mysql' );

	update_term_meta( $category_id, 'wtai_last_activity_date_' . $field, $last_activity_date );
	update_term_meta( $category_id, 'wtai_last_activity_' . $field, $type );
}

/**
 * Prevent preview URL redirect.
 */
function wtai_prevent_preview_url_redirects() {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( is_preview() && isset( $_GET['wtai-preview'] ) ) {
		add_filter( 'redirect_canonical', '__return_false' );
	}
}
add_action( 'template_redirect', 'wtai_prevent_preview_url_redirects' );

/**
 * Redirect preview if not logged in.
 */
function wtai_redirect_previewlink_if_not_logged_in() {
	// Check if user is not logged in.
	if ( ! is_user_logged_in() ) {
		// Get the current URL.
		$host = '';
		if ( isset( $_SERVER['HTTP_HOST'] ) ) {
			$host = sanitize_url( wp_unslash( $_SERVER['HTTP_HOST'] ) );
		}

		$request_uri = '';
		if ( isset( $_SERVER['REQUEST_URI'] ) ) {
			$request_uri = sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		}

		$current_url = $host . $request_uri;

		// Check if the current URL contains the directory and the parameter.
     // phpcs:ignore WordPress.Security.NonceVerification
		if ( false !== strpos( $current_url, '?wtai-preview' ) && isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			// Remove the 'wtai-preview' parameter from the URL.
			$redirect_url = remove_query_arg( 'wtai-preview', $current_url );

			// Redirect to the modified URL.
			wp_safe_redirect( $redirect_url );
			exit();
		}
	}
}
add_action( 'template_redirect', 'wtai_redirect_previewlink_if_not_logged_in' );

/**
 * Get current user style preference.
 */
function wtai_get_user_default_product_style() {
	$current_user_id = get_current_user_id();
	$style           = wtai_get_user_meta( $current_user_id, 'wtai_styles_options_user_preference', true );
	if ( ! $style ) {
		$style = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( 'styles' ) );
	}

	return $style;
}

/**
 * Check if user token is active.
 */
function wtai_is_token_active() {
	$wtai_api_token = get_option( 'wtai_api_token', '' );
	if ( $wtai_api_token ) {
		$time = get_option( 'wtai_api_token_time', '' );
		if ( $time && $time > strtotime( 'now' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Check if a plugin is network active in a WordPress Multisite
 *
 * @param string $plugin Plugin path relative to the plugins directory.
 * @return bool True if the plugin is network active, false otherwise
 */
function wtai_is_plugin_network_active( $plugin ) {
	if ( ! is_multisite() ) {
		// If it's not a multisite installation, return false.
		return false;
	}

	// Include WordPress function to check the plugin status.
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	// Use the is_plugin_active_for_network function.
	return is_plugin_active_for_network( $plugin );
}

/**
 * Check if user token is expired.
 */
function wtai_is_token_expired() {
	if ( ! is_user_logged_in() ) {
		return;
	}

	$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

	$check_is_expired = false;
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( $is_ajax && isset( $_REQUEST['action'] ) && 'wtai_check_api_status' === $_REQUEST['action'] ) {
		$check_is_expired = true;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['page'] ) &&
			( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
		$check_is_expired = true;
	}

	// Only do checking if the conditions above is met.
	if ( $check_is_expired ) {
		$wtai_api_token = get_option( 'wtai_api_token', '' );

		$is_expired = false;
		if ( false === wtai_is_token_active() && $wtai_api_token ) {
			$is_expired = true;
		} elseif ( $wtai_api_token ) {
			$is_text_call_expired = apply_filters( 'wtai_validate_etag_token_expired', false );

			if ( ! $is_text_call_expired ) {
				$access_token = apply_filters( 'wtai_check_connect_token_api', '', $wtai_api_token );

				if ( ! $access_token ) {
					$is_expired = true;
				}
			} else {
				$max_retry_attempts = 3;
				$retry_attempted    = get_option( 'wtai_api_token_retry_attempted', '0' );
				if ( intval( $retry_attempted ) < $max_retry_attempts ) {
					$access_token = apply_filters( 'wtai_check_connect_token_api', '', $wtai_api_token );

					if ( ! $access_token ) {
						$is_expired = true;
					} else {
						// Force refresh user token.
						$access_token = apply_filters( 'wtai_force_refresh_user_token', $access_token );
					}

					$retry_attempted = intval( $retry_attempted ) + 1;

					update_option( 'wtai_api_token_retry_attempted', $retry_attempted );
				} else {
					$is_expired = true;
				}
			}
		}

		if ( $is_expired ) {
			// reset token time.
			update_option( 'wtai_api_token_last_checked', '' );
			update_option( 'wtai_api_token_time', '' );

			update_option( 'wtai_api_token_expired', '1' );

			// Clear caches related to the token.
			wp_cache_flush_group( 'wtai_api_token' );
			wp_cache_flush_group( 'wtai_api_etag' );
			wp_cache_flush_group( 'wtai_account_credit_details' );
		}

		return $is_expired;
	} else {
		return false;
	}
}

/**
 * Check if user token is flagged as expired.
 */
function wtai_token_is_flagged_as_expired() {
	$is_token_expired = get_option( 'wtai_api_token_expired', '0' );
	$is_token_expired = intval( $is_token_expired );

	if ( 1 === $is_token_expired ) {
		return true;
	}

	return false;
}

/**
 * Get API base URL.
 *
 * @param bool $check_fallback Whether to check fallback.
 */
function wtai_get_api_base_url( $check_fallback = true ) {
	$api_base_url = get_option( 'wtai_api_base_url', '' );

	if ( ! $api_base_url && $check_fallback ) {
		$api_base_url = WTAI_API_HOST;
	}

	return $api_base_url;
}

/**
 * Check if base url is set.
 */
function wtai_has_api_base_url() {
	$api_base_url = wtai_get_api_base_url( false );
	if ( $api_base_url ) {
		return true;
	}

	return false;
}

/**
 * Get login callback url.
 */
function wtai_get_login_callback_url() {
	$region = apply_filters( 'wtai_get_api_region', '' );

	$login_callback_url  = 'https://' . WTAI_AUTH_HOST . '/?redirect=true&callback_url=' . rawurlencode( admin_url( 'admin.php?page=write-text-ai' ) );
	$login_callback_url .= '&region=' . rawurlencode( $region );
	$login_callback_url .= '&platform=WordPress';
	$login_callback_url .= '&verification_url=' . rawurlencode( site_url() );

	return $login_callback_url;
}

/**
 * Get IP Addres.
 */
function wtai_get_ip_address() {
	// function to get ip address.
	$ip_address = '';

	if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
		$ip_address = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
	} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
		$ip_address = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
	} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip_address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}

	return $ip_address;
}

/**
 * Get user preference tones.
 */
function wtai_get_user_preference_tones() {
	$current_user_id = get_current_user_id();

	$tones            = wtai_get_user_meta( $current_user_id, 'wtai_tones_options_user_preference', true );
	$custom_tone      = wtai_get_user_meta( $current_user_id, 'wtai_tones_custom_user_preference', true );
	$custom_tone_text = wtai_get_user_meta( $current_user_id, 'wtai_tones_custom_text_user_preference', true );

	if ( $custom_tone_text ) {
		$tones   = array();
		$tones[] = 'wtaCustom::' . $custom_tone_text;
	} elseif ( ! $tones || ( isset( $tones[0] ) && '' === $tones[0] ) ) {
		$tones = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( 'tones' ) );
	}

	return $tones;
}

/**
 * Get user preference styles.
 */
function wtai_get_user_preference_styles() {
	$current_user_id = get_current_user_id();

	$styles            = wtai_get_user_meta( $current_user_id, 'wtai_styles_options_user_preference', true );
	$custom_style      = wtai_get_user_meta( $current_user_id, 'wtai_styles_custom_user_preference', true );
	$custom_style_text = wtai_get_user_meta( $current_user_id, 'wtai_styles_custom_text_user_preference', true );

	if ( $custom_style_text ) {
		$styles = 'wtaCustom::' . $custom_style_text;
	} elseif ( ! $styles || '' === $styles ) {
		$styles = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( 'styles' ) );
	}

	return $styles;
}

/**
 * Get user preference audiences.
 */
function wtai_get_user_preference_audiences() {
	$current_user_id = get_current_user_id();

	$audiences = wtai_get_user_meta( $current_user_id, 'wtai_audiences_options_user_preference', true );

	if ( ! $audiences ) {
		$audiences = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( 'audiences' ) );
	}

	return $audiences;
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
 * Get user preference for product attributes.
 */
function wtai_get_product_attribute_user_preference() {
	$current_user_id = get_current_user_id();

	$product_attributes = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference', true );

	if ( ! $product_attributes ) {
		$product_attributes = array();
	} else {
		$product_attributes = array_filter( $product_attributes );
		$product_attributes = array_values( $product_attributes );
	}

	return $product_attributes;
}

/**
 * Update user preference for product attributes.
 *
 * @param array $custom_product_attributes Array of custom product attributes to merge.
 * @param array $deleted_product_attributes Array of deleted product attributes to remove.
 */
function wtai_update_product_attribute_user_preference( $custom_product_attributes = array(), $deleted_product_attributes = array() ) {
	$current_user_id = get_current_user_id();

	// Get existing preferences.
	$product_attributes = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference', true );

	if ( ! $product_attributes || ! is_array( $product_attributes ) ) {
		$product_attributes = array();
	}

	// If we have custom attributes to merge.
	if ( ! empty( $custom_product_attributes ) && is_array( $custom_product_attributes ) ) {
		// Merge arrays and ensure values are strings.
		foreach ( $custom_product_attributes as $attribute ) {
			if ( ! empty( $attribute ) && is_string( $attribute ) ) {
				$product_attributes[] = trim( $attribute );
			}
		}

		// Clean up the array.
		$product_attributes = array_unique( $product_attributes );
		$product_attributes = array_filter( $product_attributes );
		$product_attributes = array_values( $product_attributes );

		// Save the updated preferences.
		wtai_update_user_meta( $current_user_id, 'wtai_product_attribute_preference', $product_attributes );
	}

	// If we have deleted attributes to remove.
	if ( ! empty( $deleted_product_attributes ) && is_array( $deleted_product_attributes ) ) {
		// Get the existing preferences.
		$product_attributes = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference', true );

		// Remove the deleted attributes from the array.
		$product_attributes = array_diff( $product_attributes, $deleted_product_attributes );

		// Save the updated preferences.
		wtai_update_user_meta( $current_user_id, 'wtai_product_attribute_preference', $product_attributes );
	}
}

/**
 * Get generation API rules/varialbles.
 *
 * @param array $global_rule_fields Global rule fields.
 * @param array $credit_vars        Credit vars.
 */
function wtai_get_generation_limit_vars( $global_rule_fields = array(), $credit_vars = array() ) {
	if ( ! $global_rule_fields ) {
		$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
	}

	if ( ! $credit_vars ) {
		$credit_vars = apply_filters( 'wtai_get_credits_count', array() );
	}

	// set default values.
	$generation_limit_vars = array(
		'wordsPerCredit'                        => 200,
		'maxReferenceTextPageTitleLength'       => 250,
		'maxReferenceTextPageDescriptionLength' => 400, // applied to page desc and og desc.
		'maxReferenceTextLength'                => 1200, // for reference and rewrite generation.
		'additionalReferenceTextLength'         => 1600, // next tier of reference and rewrite generation.
		'maxSemanticKeywords'                   => 10,
		'maxCustomToneLength'                   => 50,
		'maxCustomStyleLength'                  => 50,
		'maxCustomAudienceLength'               => 150,
		'maxKeywordLength'                      => 35,
		'maxOtherDetailsLength'                 => 250,
		'minOutputWords'                        => 5,
		'maxOutputWords'                        => 2000,
		'altText'                               => 1,
		'maxImageAltTextPerRequest'             => 10,
		'freeTrialCredits'                      => 35,
		'freeTrialDays'                         => 14,
	);

	// fetch from api dynamic values.
	// TODO: ensure that values are populated from api.
	if ( isset( $credit_vars['wordsPerCredit'] ) ) {
		$generation_limit_vars['wordsPerCredit'] = $credit_vars['wordsPerCredit'];
	}
	if ( isset( $credit_vars['altText'] ) ) {
		$generation_limit_vars['altText'] = $credit_vars['altText'];
	}
	if ( isset( $credit_vars['freeTrialCredits'] ) ) {
		$generation_limit_vars['freeTrialCredits'] = $credit_vars['freeTrialCredits'];
	}
	if ( isset( $credit_vars['freeTrialDays'] ) ) {
		$generation_limit_vars['freeTrialDays'] = $credit_vars['freeTrialDays'];
	}

	foreach ( $generation_limit_vars as $key => $value ) {
		if ( 'wordsPerCredit' !== $key ) {
			if ( isset( $global_rule_fields[ $key ] ) ) {
				$generation_limit_vars[ $key ] = $global_rule_fields[ $key ];
			}
		}
	}

	// limit vars from settings.
	$generation_limit_vars['prodDescMaxWordLength']    = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' );
	$generation_limit_vars['prodExcerptMaxWordLength'] = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' );

	// get max input character length for product short description and product description.
	$max_loop                = ceil( $generation_limit_vars['maxOutputWords'] / $generation_limit_vars['wordsPerCredit'] );
	$reference_credit_matrix = array();
	$input_char_length       = 0;
	$word_length             = 0;
	for ( $c = 1; $c <= $max_loop; $c++ ) {
		if ( 1 === $c ) {
			$input_char_length = $input_char_length + $generation_limit_vars['maxReferenceTextLength'];
		} else {
			$input_char_length = $input_char_length + $generation_limit_vars['additionalReferenceTextLength'];
		}

		$word_length += $generation_limit_vars['wordsPerCredit'];

		$reference_credit_matrix[] = array(
			'creditCount'     => $c,
			'inputCharLength' => $input_char_length,
			'wordLength'      => $word_length,
		);
	}

	krsort( $reference_credit_matrix );

	$generation_limit_vars['referenceCreditMatrix']            = $reference_credit_matrix;
	$generation_limit_vars['maxReferenceInputCharacterLength'] = $reference_credit_matrix[ count( $reference_credit_matrix ) - 1 ]['inputCharLength'];

	return $generation_limit_vars;
}

/**
 * Get words array text.
 *
 * @param string $text Text to get words array.
 */
function wtai_get_words_array( $text ) {
	$text = preg_replace( "/'/", '', $text ); // Remove all single quotes.

	$words = preg_match_all( "/\b(?:\w+(?:[.-]\w+)*|\w+)\b/", strtolower( $text ), $matches );

	if ( false === $words || false === $matches ) {
		return array();
	}

	$words = $matches[0];

	return $words;
}

/**
 * Get word count/length.
 *
 * @param string $text String to get word count.
 */
function wtai_word_count( $text = '' ) {
	$words = wtai_get_words_array( $text );

	return count( $words );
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
 * Check if formal/informal language is supported.
 */
function wtai_is_formal_informal_lang_supported() {
	$languages           = apply_filters( 'wtai_generate_text_filters', array(), 'FormalLanguageSupport', false );
	$current_lang_locale = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$current_lang_arr    = explode( '_', $current_lang_locale );
	$current_lang        = $current_lang_arr[0];

	$is_supported = false;
	if ( in_array( $current_lang, $languages, true ) ) {
		$is_supported = true;
	}

	return $is_supported;
}

/**
 * Get disallowed combination tooltip messahe.
 *
 * @param string $option_id   Option ID.
 * @param string $option_type Option Type.
 */
function wtai_get_disallowed_combination_tooltip_message( $option_id = '', $option_type = '' ) {
	if ( '' === $option_id || '' === $option_type ) {
		return '';
	}

	$parse_option_type = $option_type;
	if ( 'styles' === $option_type ) {
		$parse_option_type = 'style';
	} elseif ( 'tones' === $option_type ) {
		$parse_option_type = 'tone';
	} elseif ( 'audiences' === $option_type ) {
		$parse_option_type = 'audience';
	}

	$disallowed_combinations_api = apply_filters( 'wtai_get_disallowed_combinations', array(), false );

	$tooltip_messages        = array();
	$selected_combinations   = array();
	$disallowed_combinations = array();

	if ( $disallowed_combinations_api ) {
		$filter_types = array(
			'tones',
			'styles',
			'audiences',
		);

		$filter_type_values = array();
		foreach ( $filter_types as $filter_type ) {
			$lists = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( $filter_type ), '' );
			foreach ( $lists as $list_key => $list_label ) {
				$filter_type_values[ $filter_type ][ $list_key ] = $list_label;
			}
		}

		foreach ( $disallowed_combinations_api as $combination_index => $combination_data ) {
			if ( isset( $combination_data['combination'] ) ) {
				$combination_array = $combination_data['combination'];

				foreach ( $combination_array as $combination ) {
					if ( strtolower( $combination['type'] ) === $parse_option_type && $combination['id'] === $option_id ) {
						$selected_combinations[] = $combination;
					}

					if ( strtolower( $combination['type'] ) !== $parse_option_type && $combination['id'] !== $option_id ) {
						$disallowed_combinations[] = $combination;
					}
				}

				if ( $selected_combinations && $disallowed_combinations ) {
					foreach ( $disallowed_combinations as $combination ) {
						$type_key = '-';
						if ( 'style' === strtolower( $combination['type'] ) ) {
							$type_key = 'styles';
						} elseif ( 'tone' === strtolower( $combination['type'] ) ) {
							$type_key = 'tones';
						} elseif ( 'audience' === strtolower( $combination['type'] ) ) {
							$type_key = 'audiences';
						}

						$combination_label = isset( $filter_type_values[ $type_key ][ $combination['id'] ] ) ? $filter_type_values[ $type_key ][ $combination['id'] ] : $combination['id'];

						if ( 'style' === strtolower( $combination['type'] ) ) {
									/* translators: %s: combination label */
									$tooltip_messages[] = sprintf( __( 'Unavailable when the "%s" style is selected.', 'writetext-ai' ), $combination_label );
						} elseif ( 'tone' === strtolower( $combination['type'] ) ) {
							/* translators: %s: combination label */
							$tooltip_messages[] = sprintf( __( 'Unavailable when the "%s" tone is selected.', 'writetext-ai' ), $combination_label );
						} elseif ( 'audience' === strtolower( $combination['type'] ) ) {
									/* translators: %s: combination label */
									$tooltip_messages[] = sprintf( __( 'Unavailable when the "%s" audience is selected.', 'writetext-ai' ), $combination_label );
						}
					}
				}
			}
		}
	}

	return $tooltip_messages;
}

/**
 * Get hide guidelines user preference
 *
 * @param string $type Type.
 */
function wtai_get_hide_guidelines_user_preference( $type = 'product' ) {
	if ( ! $type ) {
		$type = 'product';
	}

	$current_user_id = get_current_user_id();

	$is_hidden = false;

	$wtai_hide_guidelines = wtai_get_user_meta( $current_user_id, 'wtai_hide_guidelines', true );

	if ( '1' === $wtai_hide_guidelines ) {
		$is_hidden = true;
	}

	return $is_hidden;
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
 * Get category last activity
 *
 * @param  int $category_id Category ID.
 * @return string $last_activity last activity.
 */
function wtai_get_category_last_activity( $category_id = 0 ) {
	if ( ! $category_id ) {
		return;
	}

	$last_activity = get_term_meta( $category_id, 'wtai_last_activity', true );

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
 * Get the localized countries for the current site
 *
 * @param string $custom_language Custom language code.
 */
function wtai_get_site_localized_countries( $custom_language = '' ) {
	$default_locale       = apply_filters( 'wtai_language_code', get_locale() );
	$default_locale_array = explode( '_', $default_locale );
	$lang                 = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.

	if ( $custom_language ) {
		$lang = $custom_language;
	}

	$country_init = wtai_get_country_per_language( $lang );

	$countries = array();
	if ( $country_init ) {
		foreach ( $country_init as $country_lang ) {
			$countries[] = $country_lang['country'];
		}
	}

	return $countries;
}

/**
 * Check if the localized country has been set before in the DB
 *
 * @param string $lang Language code.
 */
function wtai_is_site_localized_countries_set( $lang = '' ) {
	if ( ! $lang ) {
		$default_locale       = apply_filters( 'wtai_language_code', get_locale() );
		$default_locale_array = explode( '_', $default_locale );
		$lang                 = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.
	}

	$is_set = get_option( 'wtai_localized_countries_enabled', array() );

	if ( $is_set && is_array( $is_set ) && in_array( $lang, $is_set, true ) ) {
		$is_set = true;
	} else {
		$is_set = false;
	}

	return $is_set;
}

/**
 * Get country mapping per language
 *
 * @param string $lang Language code.
 */
function wtai_get_country_per_language( $lang = '' ) {
	$wtai_localized_countries = get_option( 'wtai_localized_countries', array() );

	$language_country_mapping = array();
	if ( $wtai_localized_countries ) {
		foreach ( $wtai_localized_countries as $data ) {
			if ( is_array( $data ) && isset( $data['lang'] ) && isset( $data['country'] ) ) {
				if ( $lang ) {
					if ( $data['lang'] === $lang ) {
						$language_country_mapping[] = $data;
					}
				} else {
					$language_country_mapping[] = $data;
				}
			}
		}
	}

	return $language_country_mapping;
}

/**
 * Set languages were country has been set
 */
function wtai_set_localized_country_enabled() {
	$default_locale       = apply_filters( 'wtai_language_code', get_locale() );
	$default_locale_array = explode( '_', $default_locale );
	$lang                 = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.

	$set_countries_per_language = get_option( 'wtai_localized_countries_enabled', array() );

	// Lets force this option to be an array.
	if ( ! is_array( $set_countries_per_language ) ) {
		$set_countries_per_language = array();
	}

	$set_countries_per_language[] = $lang;
	$set_countries_per_language   = array_unique( $set_countries_per_language );
	$set_countries_per_language   = array_values( $set_countries_per_language );

	update_option( 'wtai_localized_countries_enabled', $set_countries_per_language );
}

/**
 * Set country mapping per language
 *
 * @param string $lang    Language code.
 * @param string $country Country code.
 */
function wtai_set_country_per_language( $lang = '', $country = '' ) {
	if ( ! $lang || ! $country ) {
		return;
	}

	$language_country_mapping_current = wtai_get_country_per_language();

	$language_country_mapping = array();
	if ( $language_country_mapping_current ) {
		if ( ! is_array( $language_country_mapping_current ) ) {
			$language_country_mapping_current = array();
		}

		$data_updated = false;
		foreach ( $language_country_mapping_current as $data ) {
			if ( is_array( $data ) && isset( $data['lang'] ) ) {
				if ( $lang && $data['lang'] === $lang ) {
					$language_country_mapping[ $lang ] = array(
						'lang'    => $lang,
						'country' => $country,
					);

					$data_updated = true;
				} else {
					$language_country_mapping[ $data['lang'] ] = $data;
				}
			}
		}

		if ( ! $data_updated ) {
			$language_country_mapping[ $lang ] = array(
				'lang'    => $lang,
				'country' => $country,
			);
		}
	} else {
		$language_country_mapping          = array();
		$language_country_mapping[ $lang ] = array(
			'lang'    => $lang,
			'country' => $country,
		);
	}

	$language_country_mapping = array_values( $language_country_mapping );

	update_option( 'wtai_localized_countries', $language_country_mapping );

	return $language_country_mapping;
}

/**
 * Get the localized country code for the current site
 *
 * @param string $language_code Language Code.
 */
function wtai_match_language_locale( $language_code ) {
	$parsed_language_locale = $language_code;

	$country_init = wtai_get_country_per_language( $language_code );

	if ( $country_init ) {
		$found_country = false;
		foreach ( $country_init as $country_lang ) {
			if ( $country_lang['lang'] === $language_code ) {
				$parsed_language_locale = $country_lang['lang'] . '_' . $country_lang['country'];
				$found_country          = true;
			}
		}

		if ( $found_country ) {
			return $parsed_language_locale;
		}
	}

	$parsed_language_locale = $language_code;
	switch ( $language_code ) {
		case 'ca':
			$parsed_language_locale = 'ca_ES';
			break;
		case 'af':
			$parsed_language_locale = 'af_ZA';
			break;
		case 'sq':
			$parsed_language_locale = 'sq_AL';
			break;
		case 'arq':
			$parsed_language_locale = 'arq_DZ';
			break;
		case 'ak':
			$parsed_language_locale = 'ak_GH';
			break;
		case 'am':
			$parsed_language_locale = 'am_ET';
			break;
		case 'ar':
			$parsed_language_locale = 'ar_SA';
			break;
		case 'hy':
			$parsed_language_locale = 'hy_AM';
			break;
		case 'frp':
			$parsed_language_locale = 'frp_FR';
			break;
		case 'as':
			$parsed_language_locale = 'as_IN';
			break;
		case 'ast':
			$parsed_language_locale = 'ast_ES';
			break;
		case 'az':
			$parsed_language_locale = 'az_AZ';
			break;
		case 'bcc':
			$parsed_language_locale = 'bcc_PK';
			break;
		case 'ba':
			$parsed_language_locale = 'ba_RU';
			break;
		case 'eu':
			$parsed_language_locale = 'eu_ES';
			break;
		case 'bel':
			$parsed_language_locale = 'bel_BY';
			break;
		case 'bho':
			$parsed_language_locale = 'bho_IN';
			break;
		case 'brx':
			$parsed_language_locale = 'brx_IN';
			break;
		case 'gax':
			$parsed_language_locale = 'gax_ET';
			break;
		case 'br':
			$parsed_language_locale = 'br_FR';
			break;
		case 'bal':
			$parsed_language_locale = 'bal_ES';
			break;
		case 'ceb':
			$parsed_language_locale = 'ceb_PH';
			break;
		case 'cor':
			$parsed_language_locale = 'cor_GB';
			break;
		case 'co':
			$parsed_language_locale = 'co_FR';
			break;
		case 'hr':
			$parsed_language_locale = 'hr_HR';
			break;
		case 'dv':
			$parsed_language_locale = 'dv_MV';
			break;
		case 'dzo':
			$parsed_language_locale = 'dzo_BT';
			break;
		case 'en-sa':
			$parsed_language_locale = 'en-sa_ZA';
			break;
		case 'et':
			$parsed_language_locale = 'et_EE';
			break;
		case 'ewe':
			$parsed_language_locale = 'ewe_GH';
			break;
		case 'fo':
			$parsed_language_locale = 'fo_FO';
			break;
		case 'fi':
			$parsed_language_locale = 'fi_FI';
			break;
		case 'fon':
			$parsed_language_locale = 'fon_BJ';
			break;
		case 'fy':
			$parsed_language_locale = 'fy_NL';
			break;
		case 'fur':
			$parsed_language_locale = 'fur_IT';
			break;
		case 'fuc':
			$parsed_language_locale = 'fuc_NG';
			break;
		case 'el':
			$parsed_language_locale = 'el_GR';
			break;
		case 'kal':
			$parsed_language_locale = 'kal_GL';
			break;
		case 'gn':
			$parsed_language_locale = 'gn_PY';
			break;
		case 'hat':
			$parsed_language_locale = 'hat_HT';
			break;
		case 'hau':
			$parsed_language_locale = 'hau_NG';
			break;
		case 'haz':
			$parsed_language_locale = 'haz_AF';
			break;
		case 'ibo':
			$parsed_language_locale = 'ibo_NG';
			break;
		case 'ga':
			$parsed_language_locale = 'ga_IE';
			break;
		case 'ja':
			$parsed_language_locale = 'ja_JP';
			break;
		case 'kab':
			$parsed_language_locale = 'kab_DZ';
			break;
		case 'kn':
			$parsed_language_locale = 'kn_IN';
			break;
		case 'kaa':
			$parsed_language_locale = 'kaa_UZ';
			break;
		case 'kk':
			$parsed_language_locale = 'kk_KZ';
			break;
		case 'km':
			$parsed_language_locale = 'km_KH';
			break;
		case 'kin':
			$parsed_language_locale = 'kin_RW';
			break;
		case 'ckb':
			$parsed_language_locale = 'ckb_IQ';
			break;
		case 'kmr':
			$parsed_language_locale = 'kmr_TR';
			break;
		case 'kir':
			$parsed_language_locale = 'kir_KG';
			break;
		case 'lo':
			$parsed_language_locale = 'lo_LA';
			break;
		case 'lv':
			$parsed_language_locale = 'lv_LV';
			break;
		case 'lij':
			$parsed_language_locale = 'lij_IT';
			break;
		case 'li':
			$parsed_language_locale = 'li_NL';
			break;
		case 'lin':
			$parsed_language_locale = 'lin_CG';
			break;
		case 'lmo':
			$parsed_language_locale = 'lmo_IT';
			break;
		case 'dsb':
			$parsed_language_locale = 'dsb_DE';
			break;
		case 'lug':
			$parsed_language_locale = 'lug_UG';
			break;
		case 'mai':
			$parsed_language_locale = 'mai_IN';
			break;
		case 'mlt':
			$parsed_language_locale = 'mlt_MT';
			break;
		case 'mri':
			$parsed_language_locale = 'mri_NZ';
			break;
		case 'mfe':
			$parsed_language_locale = 'mfe_MU';
			break;
		case 'mr':
			$parsed_language_locale = 'mr_IN';
			break;
		case 'xmf':
			$parsed_language_locale = 'xmf_GE';
			break;
		case 'mn':
			$parsed_language_locale = 'mn_MN';
			break;
		case 'ary':
			$parsed_language_locale = 'ary_MA';
			break;
		case 'pcm':
			$parsed_language_locale = 'pcm_NG';
			break;
		case 'oci':
			$parsed_language_locale = 'oci_FR';
			break;
		case 'ory':
			$parsed_language_locale = 'ory_IN';
			break;
		case 'os':
			$parsed_language_locale = 'os_RU';
			break;
		case 'ps':
			$parsed_language_locale = 'ps_AF';
			break;
		case 'rhg':
			$parsed_language_locale = 'rhg_MM';
			break;
		case 'roh':
			$parsed_language_locale = 'roh_CH';
			break;
		case 'rue':
			$parsed_language_locale = 'rue_UA';
			break;
		case 'sah':
			$parsed_language_locale = 'sah_RU';
			break;
		case 'skr':
			$parsed_language_locale = 'skr_PK';
			break;
		case 'srd':
			$parsed_language_locale = 'srd_IT';
			break;
		case 'gd':
			$parsed_language_locale = 'gd_GB';
			break;
		case 'sna':
			$parsed_language_locale = 'sna_ZW';
			break;
		case 'scn':
			$parsed_language_locale = 'scn_IT';
			break;
		case 'szl':
			$parsed_language_locale = 'szl_PL';
			break;
		case 'azb':
			$parsed_language_locale = 'azb_IR';
			break;
		case 'ssw':
			$parsed_language_locale = 'ssw_SZ';
			break;
		case 'sw':
			$parsed_language_locale = 'sw_TZ';
			break;
		case 'gsw':
			$parsed_language_locale = 'gsw_CH';
			break;
		case 'syr':
			$parsed_language_locale = 'syr_SY';
			break;
		case 'tl':
			$parsed_language_locale = 'tl_PH';
			break;
		case 'fil':
			$parsed_language_locale = 'fil_PH';
			break;
		case 'tah':
			$parsed_language_locale = 'tah_PF';
			break;
		case 'tg':
			$parsed_language_locale = 'tg_TJ';
			break;
		case 'tzm':
			$parsed_language_locale = 'tzm_MA';
			break;
		case 'zgh':
			$parsed_language_locale = 'zgh_MA';
			break;
		case 'te':
			$parsed_language_locale = 'te_IN';
			break;
		case 'th':
			$parsed_language_locale = 'th_TH';
			break;
		case 'bo':
			$parsed_language_locale = 'bo_CN';
			break;
		case 'tir':
			$parsed_language_locale = 'tir_ET';
			break;
		case 'tuk':
			$parsed_language_locale = 'tuk_TM';
			break;
		case 'twd':
			$parsed_language_locale = 'twd_NL';
			break;
		case 'uk':
			$parsed_language_locale = 'uk_UA';
			break;
		case 'hsb':
			$parsed_language_locale = 'hsb_DE';
			break;
		case 'ur':
			$parsed_language_locale = 'ur_PK';
			break;
		case 'vec':
			$parsed_language_locale = 'vec_IT';
			break;
		case 'vi':
			$parsed_language_locale = 'vi_VN';
			break;
		case 'wa':
			$parsed_language_locale = 'wa_BE';
			break;
		case 'cy':
			$parsed_language_locale = 'cy_GB';
			break;
		case 'wol':
			$parsed_language_locale = 'wol_SN';
			break;
		case 'xho':
			$parsed_language_locale = 'xho_ZA';
			break;
		case 'yor':
			$parsed_language_locale = 'yor_NG';
			break;
		case 'zul':
			$parsed_language_locale = 'zul_ZA';
			break;
		case 'en':
			$parsed_language_locale = 'en_US';
			break;
	}

	return $parsed_language_locale;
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
 * Remove and sanitize current value rewrite and reference text strings.
 *
 * @param int  $html             HTML String.
 * @param bool $strip_shortcodes Whether to strip shortcodes or not.
 *
 * @return string Clean and sanitized string for AI.
 */
function wtai_clean_up_html_string( $html = '', $strip_shortcodes = false ) {
	if ( ! $html ) {
		return;
	}

	if ( $strip_shortcodes ) {
		$html = strip_shortcodes( $html );
		$html = preg_replace( '#\[[^\]]+\]#', '', $html );
	}

	$html = str_replace( '<!--more-->', '<p><a href="#"><span>(' . __( 'more...', 'writetext-ai' ) . ')</span></a></p>', $html );

	// Strip <script> tags.
	$html = preg_replace( '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/i', '', $html );

	$html = wtai_render_content_shortcodes( $html );

	return $html;
}

/**
 * Check if user has premium account.
 */
function wtai_is_premium_account() {
	$web_token = apply_filters( 'wtai_web_token', '' );

	if ( ! $web_token ) {
		return false;
	}

	$settings = array(
		'remote_url' => 'https://' . wtai_get_api_base_url() . '/text/Credit',
	);
	$headers  = array(
		'Cache-Control' => 'no-cache',
		'Authorization' => 'Bearer ' . $web_token,
	);
	$content  = apply_filters( 'wtai_get_data_via_api', array(), array(), $settings, $headers, 'GET' );

	$is_premium = false;
	if ( 200 === intval( $content['http_header'] ) ) {
		$content = json_decode( $content['result'], true );

		if ( isset( $content['isPremium'] ) && ( 'true' === $content['isPremium'] || 1 === intval( $content['isPremium'] ) ) ) {
			$is_premium = true;
		}
	}

	return $is_premium;
}

/**
 * Get ad banner.
 */
function wtai_get_ad_banner() {
	$web_token = apply_filters( 'wtai_web_token', '' );

	if ( ! $web_token ) {
		return array();
	}

	$settings = array(
		'remote_url' => 'https://' . wtai_get_api_base_url() . '/web/ad/SquareWordPress',
	);
	$headers  = array(
		'Cache-Control' => 'no-cache',
		'Authorization' => 'Bearer ' . $web_token,
	);
	$content  = apply_filters( 'wtai_get_data_via_api', array(), array(), $settings, $headers, 'GET' );

	$banner_data = array();
	if ( 200 === intval( $content['http_header'] ) ) {
		$content = json_decode( $content['result'], true );

		if ( isset( $content['imageUrl'] ) ) {
			$banner_data = array(
				'imageUrl' => $content['imageUrl'],
				'link'     => $content['link'],
			);
		}
	}

	return $banner_data;
}

/**
 * Get ad banner.
 */
function wtai_get_ad_banner_html() {
	if ( ! wtai_is_free_trial() ) {
		return; // Do not display ad banner for non-free trial users.
	}

	$banner_data = wtai_get_ad_banner();

	if ( ! $banner_data ) {
		return;
	}

	ob_start();
	?>
	<div class="wtai-ad-banner-wrap" >
		<span class="wtai-ad-cta" ><?php echo wp_kses_post( __( 'Stop seeing ads', 'writetext-ai' ) ); ?></span>
		
		<div class="wtai-ad-banner-wrap-inner">
			<a href="<?php echo esc_url( $banner_data['link'] ); ?>" target="_blank" >
				<img src="<?php echo esc_url( $banner_data['imageUrl'] ); ?>" alt="ads-placeholder" />
			</a>
		</div>
	</div>
	<?php
	$html_ad = ob_get_clean();

	return $html_ad;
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
 * Check if attachment is not trashed.
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function wtai_is_attachment_not_trashed( $attachment_id ) {
	if ( ! $attachment_id ) {
		return false;
	}

	$post_status = get_post_field( 'post_status', $attachment_id );
	return $post_status && 'trash' !== $post_status;
}

/**
 * Get image template.
 *
 * @param int    $attachment_id        Attahcment ID.
 * @param int    $product_id           Product ID.
 * @param bool   $is_featured_image    Is featured image.
 * @param string $suffix_text          Suffix text.
 * @param string $api_alt_text         API Alt text.
 * @param string $api_alt_text_id      API Alt text id.
 * @param array  $api_alt_text_history API Alt text history.
 * @param bool   $checked              Checked state.
 * @param bool   $is_transferred       Transferred state.
 */
function wtai_get_image_template( $attachment_id, $product_id, $is_featured_image = false, $suffix_text = '', $api_alt_text = '', $api_alt_text_id = '', $api_alt_text_history = array(), $checked = false, $is_transferred = false ) {
	$html                    = '';
	$gallery_image_data      = wp_get_attachment_image_src( $attachment_id, array( 89, 89 ) );
	$gallery_image_popup     = wp_get_attachment_image_src( $attachment_id, 'full' );
	$gallery_image_popup_url = $gallery_image_popup[0];

	if ( $gallery_image_data ) {
		$gallery_image_url = $gallery_image_data[0];
		$alt_text          = ''; // This should be from writetext.ai.
		$column_key        = 'image_alt_text';

		$checked_flag = '';
		if ( $checked ) {
			$checked_flag = ' checked ';
		}

		$generated_label = '(' . __( 'not generated', 'writetext-ai' ) . ')';
		if ( '' !== $api_alt_text_id ) {
			$generated_label = '(' . __( 'generated', 'writetext-ai' ) . ')';
		}

		$hide_transfer_label_class = '';
		if ( $is_transferred || '' === $api_alt_text_id ) {
			$hide_transfer_label_class = ' wtai-hide-not-transferred-label ';
		}

		$no_generated_overlay_class = '';
		if ( '' === $api_alt_text_id ) {
			$no_generated_overlay_class = 'tooltipstered wtai-shown';
		}

		$html .= '<div class="cb_and_image wtai-d-flex align-self-end" data-product-id="' . esc_attr( $product_id ) . '" >';
		$html .= '<input type="checkbox" value="' . esc_attr( $attachment_id ) . '" class="wtai-checkboxes-alt wtai-init-fields" ' . esc_attr( $checked_flag ) . ' />';
		$html .= '<div class="wtai-alt-image" data-popimage="' . esc_url( $gallery_image_popup_url ) . '"><img src="' . esc_attr( $gallery_image_data[0] ) . '" alt="' . esc_attr( $alt_text ) . '" /><span>' . __( 'View image', 'writetext-ai' ) . '</span></div>';
		$html .= '</div>';

		$html .= '<div class="generated_transfer_current_box wtai-d-flex">';
		$html .= '<div class="wtai-col-row wtai-generate-value-wrapper"><div class="wtai-d-flex wtai-image-alt-text flex-dir-col">';
		$html .= '<div class="wtai-generate-field-name-wrap">';
		$html .= '<label for="' . esc_attr( $attachment_id ) . '"><span class="wtai-field-name">' . __( 'WriteText.ai image alt text', 'writetext-ai' ) . $suffix_text . '</span> <span class="wtai-generated-status-label" >' . $generated_label . '</span><span class="wtai-alt-transferred-status-label wtai-status-label ' . esc_attr( $hide_transfer_label_class ) . ' " >' . __( 'Not transferred', 'writetext-ai' ) . '</span></label>';
		$html .= render_generate_feedback(
			$column_key,
			array(
				'field_type' => 'ImageAltText',
			)
		);
		$html .= '</div>';
		$html .= '<input type="hidden" class="wtai-api-data-' . esc_attr( $column_key ) . '_id" data-postfield="' . esc_attr( $column_key ) . '_id" name="' . esc_attr( $column_key ) . '_id" id="wtai-wp-field-input-' . esc_attr( $column_key ) . '_id" value="' . esc_attr( $api_alt_text_id ) . '" />';

		$html .= '<div class="wtai-generate-textarea-wrap" >
							<textarea name="' . esc_attr( $column_key ) . '_' . esc_attr( $attachment_id ) . '" id="wtai-wp-field-input-' . esc_attr( $column_key ) . '_' . esc_attr( $attachment_id ) . '" class="wtai-wp-editor-setup-alt wtai-api-data-' . esc_attr( $column_key ) . ' string-count-input wp_editor_alt_trigger" data-postfield="' . esc_attr( $column_key ) . '"  style="resize:none;" disabled >' . esc_attr( $api_alt_text ) . '</textarea>
							
							<div class="wtai-generate-disable-overlay-wrap ' . esc_attr( $no_generated_overlay_class ) . '" title="' . __( 'No text generated yet.', 'writetext-ai' ) . '" ></div>

							<div class="wtai-typing-cursor-alt-wrap" ><span class="typing-cursor">&nbsp;</span></div>
							
							<div class="wtai-highlight-alt-wrap" ></div>
						</div>';
		$html .= '<span class="wtai-text-count-details"><span class="wtai-char-counting"><span class="wtai-char-count" data-count="0">0/' . WTAI_MAX_IMAGE_ALT_TEXT_LIMIT . ' ' . __( 'char', 'writetext-ai' ) . '</span> | <span class="word-count" data-count="0">0 ' . __( 'word/s', 'writetext-ai' ) . '</span></span></span>';
		$html .= '</div></div>';
	}
	return $html;
}

/**
 * Get image template current.
 *
 * @param int $attachment_id Attahcment ID.
 * @param int $product_id    Product ID.
 */
function wtai_get_image_template_current( $attachment_id, $product_id ) {
	$html     = '';
	$alt_text = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
	$html    .= '<div class="wtai-d-flex wtai-image-alt-text flex-dir-col" data-product-id="' . $product_id . '" >';
	$html    .= '<label for="' . $attachment_id . '">' . __( 'WooCommerce image alt text', 'writetext-ai' ) . '</label>';
	$html    .= '<div class="wtai-current-text"><div class="wtai-current-value"><p class="wtai-api-data-product_image_alt_text_value wtai-text-message">' . wp_kses_post( $alt_text ) . '</p></div></div>';
	$html    .= '<div class="wtai-static-count-display">
						<span class="wtai-char-count" wtai-char-count-credit="0">0</span> Char | <span class="word-count">0</span> word/s
					</div>';
	$html    .= '</div>';

	return $html;
}

/**
 * Get main image.
 *
 * @param int  $product_id Product ID.
 * @param bool $is_premium Is premium.
 */
function wtai_get_main_image( $product_id, $is_premium = false ) {
	if ( ! $is_premium ) {
		$is_premium = false;
	}

	$is_checked = wtai_get_generation_featured_image_user_preference();

	$checked = '';
	if ( $is_checked ) {
		$checked = ' checked ';
	}

	$featured_image_id = get_post_thumbnail_id( $product_id );
	$html              = '';

	if ( $featured_image_id ) {
		$attachment_id           = $featured_image_id;
		$gallery_image_data      = wp_get_attachment_image_src( $attachment_id, array( 60, 60 ) );
		$gallery_image_popup     = wp_get_attachment_image_src( $attachment_id, 'full' );
		$gallery_image_popup_url = $gallery_image_popup[0];
		$html                   .= '<ul class="wtai-post-main-image" data-is-checked="' . $is_checked . '" >
										<li>
											<input type="checkbox"  id="wtai-product-main-image" class="wtai-attr-checkboxes wtai-post-data" data-postfield="product-main-image_checked" data-apiname="product-main-image" value="1" ' . esc_attr( $checked ) . ' />
											<div class="wtai-alt-image" data-popimage="' . esc_url( $gallery_image_popup_url ) . '"><img src="' . esc_url( $gallery_image_data[0] ) . '" alt="' . esc_attr( $alt_text ) . '" /><span>' . __( 'View', 'writetext-ai' ) . '</span></div>
											<div class="wtai-alt-text rel wtai-details">' . __( 'Product image', 'writetext-ai' ) . ' <span class="wtai-featured-image-sub" >' . __( '(Analyze image to generate more relevant text)', 'writetext-ai' ) . '</span>
											</div>
										</li>
									</ul>';
	}

	return $html;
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
 * Get custom allowed kses html elements.
 */
function wtai_kses_allowed_html() {
	$allowed_tags = array(
		'a'        => array(
			'class'                => array(),
			'href'                 => array(),
			'rel'                  => array(),
			'title'                => array(),
			'data-request-id'      => array(),
			'data-action'          => array(),
			'data-sku'             => array(),
			'data-postfield'       => array(),
			'style'                => array(),
			'target'               => array(),
			'type'                 => array(),
			'data-product-id'      => array(),
			'data-image-id'        => array(),
			'data-image-ids'       => array(),
			'data-category-name'   => array(),
			'data-rewrite-proceed' => array(),
		),
		'div'      => array(
			'id'                       => array(),
			'class'                    => array(),
			'data-product-ids'         => array(),
			'data-completed-ids'       => array(),
			'data-is-own'              => array(),
			'data-user-id'             => array(),
			'data-job-status'          => array(),
			'title'                    => array(),
			'data-postfield'           => array(),
			'style'                    => array(),
			'data-popimage'            => array(),
			'data-product-id'          => array(),
			'data-image-id'            => array(),
			'data-image-ids'           => array(),
			'data-nav-link'            => array(),
			'data-state'               => array(),
			'data-index'               => array(),
			'data-cluster'             => array(),
			'data-original-text'       => array(),
			'data-type'                => array(),
			'data-progress'            => array(),
			'data-max-progress'        => array(),
			'data-initial-label'       => array(),
			'data-level'               => array(),
			'data-pipeline-id'         => array(),
			'data-image-loading-label' => array(),
			'data-volume'              => array(),
			'data-difficulty'          => array(),
			'data-value'               => array(),
			'data-current-step'        => array(),
			'data-step'                => array(),
			'data-nonce'               => array(),
		),
		'form'     => array(
			'method'             => array(),
			'novalidate'         => array(),
			'id'                 => array(),
			'style'              => array(),
			'data-product-id'    => array(),
			'data-image-id'      => array(),
			'data-image-ids'     => array(),
			'data-product-nonce' => array(),
		),
		'img'      => array(
			'class'            => array(),
			'width'            => array(),
			'src'              => array(),
			'srcset'           => array(),
			'alt'              => array(),
			'title'            => array(),
			'style'            => array(),
			'data-product-id'  => array(),
			'data-image-id'    => array(),
			'data-image-ids'   => array(),
			'data-placeholder' => array(),
			'data-id'          => array(),
		),
		'label'    => array(
			'for'             => array(),
			'class'           => array(),
			'id'              => array(),
			'name'            => array(),
			'title'           => array(),
			'data-postfield'  => array(),
			'style'           => array(),
			'data-product-id' => array(),
			'data-image-id'   => array(),
			'data-image-ids'  => array(),
			'data-label1'     => array(),
			'data-label2'     => array(),
		),
		'span'     => array(
			'class'           => array(),
			'title'           => array(),
			'data-postfield'  => array(),
			'style'           => array(),
			'data-product-id' => array(),
			'data-image-id'   => array(),
			'data-image-ids'  => array(),
		),
		'p'        => array(
			'class'           => array(),
			'id'              => array(),
			'name'            => array(),
			'title'           => array(),
			'data-postfield'  => array(),
			'style'           => array(),
			'data-product-id' => array(),
			'data-image-id'   => array(),
			'data-image-ids'  => array(),
		),
		'input'    => array(
			'type'                => array(),
			'id'                  => array(),
			'name'                => array(),
			'class'               => array(),
			'value'               => array(),
			'data-original-value' => array(),
			'data-mintext'        => array(),
			'data-maxtext'        => array(),
			'min'                 => array(),
			'checked'             => array(),
			'disabled'            => array(),
			'readonly'            => array(),
			'data-post-id'        => array(),
			'data-type'           => array(),
			'maxlength'           => array(),
			'placeholder'         => array(),
			'data-postfield'      => array(),
			'data-value'          => array(),
			'title'               => array(),
			'style'               => array(),
			'data-product-id'     => array(),
			'data-image-id'       => array(),
			'data-image-ids'      => array(),
			'data-date_from'      => array(),
			'data-date_to'        => array(),
			'data-action'         => array(),
			'data-original-text'  => array(),
			'data-mini-label'     => array(),
			'data-cluster'        => array(),
		),
		'button'   => array(
			'type'                => array(),
			'id'                  => array(),
			'name'                => array(),
			'class'               => array(),
			'value'               => array(),
			'data-original-value' => array(),
			'data-mintext'        => array(),
			'data-maxtext'        => array(),
			'min'                 => array(),
			'checked'             => array(),
			'disabled'            => array(),
			'readonly'            => array(),
			'data-post-id'        => array(),
			'data-type'           => array(),
			'maxlength'           => array(),
			'placeholder'         => array(),
			'data-postfield'      => array(),
			'data-value'          => array(),
			'title'               => array(),
			'style'               => array(),
			'data-product-id'     => array(),
			'data-image-id'       => array(),
			'data-image-ids'      => array(),
			'data-action'         => array(),
			'data-state'          => array(),
			'data-pipeline-id'    => array(),
		),
		'textarea' => array(
			'type'                => array(),
			'id'                  => array(),
			'name'                => array(),
			'class'               => array(),
			'value'               => array(),
			'data-original-value' => array(),
			'data-mintext'        => array(),
			'data-maxtext'        => array(),
			'min'                 => array(),
			'checked'             => array(),
			'disabled'            => array(),
			'readonly'            => array(),
			'data-post-id'        => array(),
			'data-type'           => array(),
			'maxlength'           => array(),
			'placeholder'         => array(),
			'data-postfield'      => array(),
			'data-value'          => array(),
			'title'               => array(),
			'style'               => array(),
			'data-product-id'     => array(),
			'data-image-id'       => array(),
			'data-image-ids'      => array(),
		),
		'select'   => array(
			'type'                => array(),
			'id'                  => array(),
			'name'                => array(),
			'class'               => array(),
			'value'               => array(),
			'data-original-value' => array(),
			'data-mintext'        => array(),
			'data-maxtext'        => array(),
			'min'                 => array(),
			'checked'             => array(),
			'disabled'            => array(),
			'readonly'            => array(),
			'data-post-id'        => array(),
			'data-type'           => array(),
			'maxlength'           => array(),
			'placeholder'         => array(),
			'data-postfield'      => array(),
			'data-value'          => array(),
			'title'               => array(),
			'style'               => array(),
			'data-product-id'     => array(),
			'data-image-id'       => array(),
			'data-image-ids'      => array(),
		),
		'option'   => array(
			'id'              => array(),
			'name'            => array(),
			'class'           => array(),
			'value'           => array(),
			'style'           => array(),
			'data-product-id' => array(),
			'data-image-id'   => array(),
			'data-image-ids'  => array(),
			'title'           => array(),
		),
		'tr'       => array(
			'id'              => array(),
			'name'            => array(),
			'class'           => array(),
			'data-colname'    => array(),
			'data-text'       => array(),
			'data-colgrp'     => array(),
			'title'           => array(),
			'style'           => array(),
			'data-product-id' => array(),
			'data-image-id'   => array(),
			'data-image-ids'  => array(),
			'data-id'         => array(),
			'data-values'     => array(),
		),
		'td'       => array(
			'id'              => array(),
			'name'            => array(),
			'class'           => array(),
			'data-colname'    => array(),
			'data-text'       => array(),
			'data-colgrp'     => array(),
			'title'           => array(),
			'style'           => array(),
			'data-product-id' => array(),
			'data-image-id'   => array(),
			'data-image-ids'  => array(),
			'colspan'         => array(),
			'rowspan'         => array(),
		),
		'ul'       => array(
			'id'               => array(),
			'name'             => array(),
			'class'            => array(),
			'data-loader-text' => array(),
			'data-postfield'   => array(),
			'data-value'       => array(),
			'title'            => array(),
			'style'            => array(),
			'data-product-id'  => array(),
			'data-image-id'    => array(),
			'data-image-ids'   => array(),
		),
		'li'       => array(
			'id'               => array(),
			'name'             => array(),
			'class'            => array(),
			'data-loader-text' => array(),
			'data-postfield'   => array(),
			'data-value'       => array(),
			'title'            => array(),
			'style'            => array(),
			'data-product-id'  => array(),
			'data-image-id'    => array(),
			'data-image-ids'   => array(),
		),
		'em'       => array(
			'id'               => array(),
			'name'             => array(),
			'class'            => array(),
			'data-loader-text' => array(),
			'data-postfield'   => array(),
			'data-value'       => array(),
			'title'            => array(),
			'style'            => array(),
			'data-product-id'  => array(),
			'data-image-id'    => array(),
			'data-image-ids'   => array(),
		),
		'br'       => array(
			'id'               => array(),
			'name'             => array(),
			'class'            => array(),
			'data-loader-text' => array(),
			'data-postfield'   => array(),
			'data-value'       => array(),
			'title'            => array(),
			'style'            => array(),
			'data-product-id'  => array(),
			'data-image-id'    => array(),
			'data-image-ids'   => array(),
		),
		'meta'     => array(
			'property'      => array(),
			'content'       => array(),
			'data-platform' => array(),
			'name'          => array(),
		),
		'ENTER'    => array(),
		'enter'    => array(),
	);

	$allowed_tags = apply_filters( 'wtai_kses_allowed_tags', $allowed_tags );

	return $allowed_tags;
}

/**
 * Get extension review popup html
 *
 * @param int    $product_id             Product ID.
 * @param string $current_field_type     Current field.
 * @param array  $extension_reviews_data Extension reviews data.
 *
 * @return string
 */
function wtai_get_extension_review_popup_html( $product_id = 0, $current_field_type = '', $extension_reviews_data = array() ) {
	if ( ! $product_id || ! $current_field_type || ! $extension_reviews_data ) {
		return;
	}

	$allowed_statuses = array( 1, 2, 3 );

	$current_field_to_api_key = apply_filters( 'wtai_field_conversion', trim( $current_field_type ), 'product' );

	// Lets check if the current field is in the extension reviews data.
	$popupinfo_html       = '';
	$popupinfo_items_html = '';

	$wtai_date_format = get_option( 'date_format' );
	$wtai_time_format = get_option( 'time_format' );

	$statuses_found = array();
	foreach ( $extension_reviews_data as $extension_review_data ) {
		$created_by = $extension_review_data['createdByUserName'];
		if ( isset( $extension_review_data['createdByName'] ) && '' !== $extension_review_data['createdByName'] ) {
			$created_by = $extension_review_data['createdByName'];
		}

		$created_date = $extension_review_data['date'];
		$comment      = $extension_review_data['comment'];
		$id           = $extension_review_data['id'];

		$created_date_timestamp = strtotime( get_date_from_gmt( $created_date, 'Y-m-d H:i:s' ) );
		$created_date_formatted = sprintf(
		/* translators: %1$s: date, %2$s: time */
			__( '%1$s at %2$s', 'writetext-ai' ),
			date_i18n( $wtai_date_format, $created_date_timestamp ),
			date_i18n( $wtai_time_format, $created_date_timestamp )
		);

		$fields = $extension_review_data['fields'];
		$fields = $extension_review_data['fields'];
		foreach ( $fields as $field_data ) {
			$field_type = $field_data['field'];
			$status     = intval( $field_data['status'] );

			if ( $current_field_to_api_key === $field_type && in_array( $status, $allowed_statuses, true ) ) {
				$statuses_found[] = $status;

				$status_label = '';
				if ( 1 === $status ) {
					$status_label = __( 'For rewrite', 'writetext-ai' );
				}

				if ( 2 === $status ) {
					$status_label = __( 'For fact checking', 'writetext-ai' );
				}

				if ( 3 === $status ) {
					$status_label = __( 'For rewrite', 'writetext-ai' ) . ' / ' . __( 'For fact checking', 'writetext-ai' );
				}

				$form_html = '<div class="wtai-status-popup-info-content">
							<div class="wtai-d-flex flex-nowrap">
								<label>' . __( 'Reviewed by', 'writetext-ai' ) . '</label>
								<span class="reviewedby">' . $created_by . '</span>
							</div>
							<div class="wtai-d-flex flex-nowrap">
								<label>' . __( 'Date', 'writetext-ai' ) . '</label>
								<span class="date">' . $created_date_formatted . '</span>
							</div>
							<div class="wtai-d-flex flex-nowrap">
								<label>' . __( 'Status', 'writetext-ai' ) . '</label>
								<span class="date">' . $status_label . '</span>
							</div>
							<div class="wtai-d-flex flex-dir-col">
								<label>' . __( 'Comments', 'writetext-ai' ) . '</label>
								<span class="comments">' . wp_kses_post( nl2br( $comment ) ) . '</span>

								<input type="hidden" class="wtai-ext-review-id" value="' . esc_attr( $id ) . '" />
								<input type="hidden" class="wtai-ext-review-status" value="' . esc_attr( $status ) . '" />
							</div>
						</div>';

				$popupinfo_items_html .= $form_html;
			}
		}
	}

	if ( $popupinfo_items_html ) {
		$popupinfo_html  = '<div class="wtai-status-popup-info"><div class="wtai-status-popup-info-main" ><div class="wtai-status-popup-info-items-wrap" >';
		$popupinfo_html .= $popupinfo_items_html;
		$popupinfo_html .= '</div><div class="wtai-extension-review-btn-wrap wtai-btn-wrap">
								<button type="button" class="wtai-btn-done button button-primary wtai-submit-extension-review-btn" data-type="' . $current_field_type . '" data-product-id="' . $product_id . '" >' . __( 'Done', 'writetext-ai' ) . '</button>
							</div>';
		$popupinfo_html .= '</div></div>';
	}

	$statuses_found = array_unique( $statuses_found );

	$status_label_global = '';
	if ( in_array( 3, $statuses_found, true ) || ( in_array( 1, $statuses_found, true ) && in_array( 2, $statuses_found, true ) ) ) {
		$status_label_global = __( 'For rewrite', 'writetext-ai' ) . ' / ' . __( 'For fact checking', 'writetext-ai' );
	} elseif ( in_array( 1, $statuses_found, true ) ) {
		$status_label_global = __( 'For rewrite', 'writetext-ai' );
	} elseif ( in_array( 2, $statuses_found, true ) ) {
		$status_label_global = __( 'For fact checking', 'writetext-ai' );
	}

	$output = array(
		'popupinfo_html'      => $popupinfo_html,
		'status_label_global' => $status_label_global,
		'statuses_found'      => $statuses_found,
	);

	return $output;
}

/**
 * Migrate wtai_ post meta to wtai_ post meta.
 */
function wtai_maybe_migrate_wta_metas() {
	global $wpdb;

	$meta_keys = array(
		'wta_product_reference_id',
		'wta_keyword_ideas_volume_filter',
		'wta_keyword_ideas_difficulty_filter',
		'wta_keyword_ideas_sorting',
		'wta_last_activity_date',
		'wta_last_activity',
		'wta_generate_date',
		'wta_transfer_date',
		'wta_last_activity_date_page_title',
		'wta_last_activity_page_title',
		'wta_last_activity_date_page_description',
		'wta_last_activity_page_description',
		'wta_last_activity_date_product_description',
		'wta_last_activity_product_description',
		'wta_last_activity_date_product_excerpt',
		'wta_last_activity_product_excerpt',
		'wta_last_activity_date_open_graph',
		'wta_last_activity_open_graph',
		'wta_bulk_queue_id_product_description',
		'wta_bulk_queue_id_product_excerpt',
		'wta_bulk_queue_id_page_title',
		'wta_bulk_queue_id_page_description',
		'wta_bulk_queue_id_open_graph',
		'wta_product_attribute_preference',
	);

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$post_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT post_id FROM $wpdb->postmeta WHERE meta_key IN (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s) AND meta_value != '' ",
			'wta_product_reference_id',
			'wta_keyword_ideas_volume_filter',
			'wta_keyword_ideas_difficulty_filter',
			'wta_keyword_ideas_sorting',
			'wta_last_activity_date',
			'wta_last_activity',
			'wta_generate_date',
			'wta_transfer_date',
			'wta_last_activity_date_page_title',
			'wta_last_activity_page_title',
			'wta_last_activity_date_page_description',
			'wta_last_activity_page_description',
			'wta_last_activity_date_product_description',
			'wta_last_activity_product_description',
			'wta_last_activity_date_product_excerpt',
			'wta_last_activity_product_excerpt',
			'wta_last_activity_date_open_graph',
			'wta_last_activity_open_graph',
			'wta_bulk_queue_id_product_description',
			'wta_bulk_queue_id_product_excerpt',
			'wta_bulk_queue_id_page_title',
			'wta_bulk_queue_id_page_description',
			'wta_bulk_queue_id_open_graph',
			'wta_product_attribute_preference'
		)
	);

	foreach ( $post_ids as $product_id ) {
		foreach ( $meta_keys as $key ) {
			$old_meta_value = get_post_meta( $product_id, $key, true );

			$new_meta_key   = str_replace( 'wta_', 'wtai_', $key );
			$new_meta_value = get_post_meta( $product_id, $new_meta_key, true );

			if ( ! $new_meta_value && $old_meta_value ) {
				update_post_meta( $product_id, $new_meta_key, $old_meta_value );
			}

			// Remove the old meta key.
			delete_post_meta( $product_id, $key );
		}
	}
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
 * Get product image user preference if checked.
 */
function wtai_get_generation_featured_image_user_preference() {
	$checked = false;

	$current_user_id = get_current_user_id();

	$wtai_product_image_checked_status_set = wtai_get_user_meta( $current_user_id, 'wtai_product_image_checked_status_set', true );

	if ( ! $wtai_product_image_checked_status_set ) {
		$selected_featured_image = '1'; // Featured image is set to true by default.

		wtai_update_user_meta( $current_user_id, 'wtai_product_image_checked_status_set', '1' );
		wtai_update_user_meta( $current_user_id, 'wtai_include_featured_image_in_generation', $selected_featured_image );

		if ( $selected_featured_image ) {
			$checked = true;
		}
	} else {
		$wtai_include_featured_image_in_generation = wtai_get_user_meta( $current_user_id, 'wtai_include_featured_image_in_generation', true );
		$wtai_include_featured_image_in_generation = intval( $wtai_include_featured_image_in_generation );

		if ( 1 === $wtai_include_featured_image_in_generation ) {
			$checked = true;
		} else {
			$checked = false;
		}
	}

	return $checked;
}

/**
 * Check if an image is publicly visible.
 *
 * @param string $image_url Image URL.
 */
function wtai_is_image_publicly_available( $image_url ) {
	// Check if the URL is not a local file.
	if ( filter_var( $image_url, FILTER_VALIDATE_URL ) === false ) {
		return false;
	}

	$headers = get_headers( $image_url, 1 );

	// Check if the Content-Type header indicates an image.
	if ( isset( $headers['Content-Type'] ) && strpos( $headers['Content-Type'], 'image' ) !== false ) {
		// Check if the HTTP response code is in the 200 range.
		if ( isset( $headers[0] ) && strpos( $headers[0], '200' ) !== false ) {
			return true; // Image is publicly accessible on the web.
		}
	}

	return false; // Image is not publicly accessible or the URL is invalid.
}

/**
 * Handle image API generation.
 *
 * @param int    $record_id       Record ID.
 * @param int    $attachment_id   Attachment ID.
 * @param int    $browser_time    Browser time.
 * @param bool   $include_history include history.
 * @param string $type            Type.
 */
function wtai_get_image_for_api_generation( $record_id = 0, $attachment_id = 0, $browser_time = 0, $include_history = false, $type = 'product' ) {
	if ( ! $record_id || ! $attachment_id ) {
		return array();
	}

	$last_modified = get_post_meta( $attachment_id, 'wtai_image_last_modified', true );

	$attachment_file          = get_attached_file( $attachment_id );
	$last_image_modified_date = filemtime( $attachment_file );

	$image_api_data = apply_filters( 'wtai_get_product_image_from_api', array(), $record_id, $attachment_id, $include_history );

	$save_fresh = true;
	if ( $image_api_data && isset( $image_api_data['url'] ) ) {
		if ( isset( $image_api_data['imageDataExpires'] ) && strtotime( $image_api_data['imageDataExpires'] ) < strtotime( current_time( 'mysql' ) ) ) {
			$save_fresh = true;
		} else {
			$save_fresh = false;
		}
	}

	// Save if image is modified.
	if ( intval( $last_modified ) < intval( $last_image_modified_date ) ) {
		$save_fresh = true;
	}

	if ( $save_fresh ) {
		$image_api_data = apply_filters( 'wtai_save_product_image_to_api', array(), $record_id, $attachment_id, $browser_time, true, $type );

		// Lets update the image last modified date.
		update_post_meta( $attachment_id, 'wtai_image_last_modified', $last_image_modified_date );
	}

	return $image_api_data;
}

/**
 * Handle image API generation.
 *
 * @param int   $product_id Product ID.
 * @param array $image_ids  Attachment Image IDs.
 */
function wtai_update_image_alt_user_preference( $product_id = 0, $image_ids = array() ) {
	$current_user_id = get_current_user_id();

	if ( ! $current_user_id || ! $product_id ) {
		return;
	}

	$selected_product_alt_image_ids = wtai_get_user_meta( $current_user_id, 'wtai_selected_product_alt_image_ids', true );

	if ( ! is_array( $selected_product_alt_image_ids ) ) {
		$selected_product_alt_image_ids = array();
	}

	$selected_product_alt_image_ids[ $product_id ] = $image_ids;

	wtai_update_user_meta( $current_user_id, 'wtai_selected_product_alt_image_ids', $selected_product_alt_image_ids );
}

/**
 * Get image alt user preference.
 */
function wtai_get_image_alt_user_preference() {
	$current_user_id = get_current_user_id();

	if ( ! $current_user_id ) {
		return array();
	}

	$selected_product_alt_image_ids = wtai_get_user_meta( $current_user_id, 'wtai_selected_product_alt_image_ids', true );

	if ( ! is_array( $selected_product_alt_image_ids ) ) {
		$selected_product_alt_image_ids = array();
	}

	return $selected_product_alt_image_ids;
}

/**
 * Check if image alt text should be selected per user preference.
 */
function wtai_is_image_alt_text_selected() {
	$current_user_id = get_current_user_id();

	if ( ! $current_user_id ) {
		return false;
	}

	$is_checked = false;

	$wtai_preselected_types = wtai_get_user_meta( $current_user_id, 'wtai_preselected_types', true );

	if ( is_array( $wtai_preselected_types ) && in_array( 'image_alt_text', $wtai_preselected_types, true ) ) {
		$is_checked = true;
	}

	return $is_checked;
}

/**
 * Get field type labels.
 *
 * @param string $record_type Record type.
 */
function wtai_get_field_type_labels( $record_type = 'product' ) {
	if ( 'product' === $record_type ) {
		$field_type_labels = array(
			'page_title'          => __( 'Meta title', 'writetext-ai' ),
			'page_description'    => __( 'Meta description', 'writetext-ai' ),
			'product_description' => __( 'Product description', 'writetext-ai' ),
			'product_excerpt'     => __( 'Product short description', 'writetext-ai' ),
			'open_graph'          => __( 'Open Graph text', 'writetext-ai' ),
			'alt_text'            => __( 'Image alt text', 'writetext-ai' ),
		);
	} elseif ( 'category' === $record_type ) {
		$field_type_labels = array(
			'page_title'           => __( 'Meta title', 'writetext-ai' ),
			'page_description'     => __( 'Meta description', 'writetext-ai' ),
			'category_description' => __( 'Category description', 'writetext-ai' ),
			'open_graph'           => __( 'Open Graph text', 'writetext-ai' ),
			'alt_text'             => __( 'Error encountered while uploading some category images.', 'writetext-ai' ),
		);
	}

	return $field_type_labels;
}

/**
 * Get available credit count.
 */
function wtai_get_available_credit_count() {
	$available_credits = '--';
	$api_credits       = apply_filters( 'wtai_get_available_credits', array() );

	if ( $api_credits && isset( $api_credits['availableCredits'] ) ) {
		$available_credits = intval( $api_credits['availableCredits'] );
	}

	return $available_credits;
}

/**
 * Get available credit label.
 *
 * @param int $credit_count Credit count.
 */
function wtai_get_available_credit_label( $credit_count = '--' ) {
	if ( ! $credit_count || '--' === $credit_count ) {
		$account_credit_details = wtai_get_account_credit_details( false, 'get_available_credit_label' );
		$credit_count           = $account_credit_details['available_credits'];
	}

	if ( '--' === $credit_count ) {
		/* translators: %s: Credit count */
		$available_credits_label = sprintf( __( '%s credits available', 'writetext-ai' ), $credit_count );
	} elseif ( $credit_count <= 1 ) {
		/* translators: %s: Credit count */
		$available_credits_label = sprintf( __( '%s credit available', 'writetext-ai' ), $credit_count );
	} else {
		/* translators: %s: Credit count */
		$available_credits_label = sprintf( __( '%s credits available', 'writetext-ai' ), $credit_count );
	}

	return $available_credits_label;
}

/**
 * Check if the current site language is EN.
 */
function wtai_is_current_locale_en() {
	$current_language = apply_filters( 'wtai_language_code', get_locale() );

	$is_en = false;
	if ( $current_language ) {
		$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
		$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

		$locale_array = explode( '-', $current_language );
		$locale_lang  = $locale_array[0];

		if ( 'en' === $locale_lang ) {
			$is_en = true;
		}
	}

	return $is_en;
}

/**
 * Get account credit details.
 *
 * @param bool   $refresh Refresh the data.
 * @param string $called_in Called in.
 */
function wtai_get_account_credit_details( $refresh = false, $called_in = '' ) {
	$web_token = apply_filters( 'wtai_web_token', '' );

	if ( ! $web_token ) {
		return array();
	}

	$credit_transient = wp_cache_get( 'wtai_account_credit_details', 'wtai_account_credit_details' );

	if ( ! $credit_transient || $refresh ) {
		$settings = array(
			'remote_url' => 'https://' . wtai_get_api_base_url() . '/text/Credit',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $web_token,
		);
		$content  = apply_filters( 'wtai_get_data_via_api', array(), array(), $settings, $headers, 'GET', $called_in );

		$result = array(
			'is_premium'                   => false,
			'available_credits'            => '--',
			'total_credits'                => '--',
			'free_premium_credits'         => false,
			'free_credits_already_premium' => false,
			'not_accepted_terms'           => false,
			'accepted_terms_notice'        => '',
			'error'                        => '',
			'membership_type'              => '',
			'has_pro_access'               => false,
			'unlocked_free_trial'          => false,
			'no_credits_free_trial'        => false,
			'unlocked_premium'             => false,
			'unlocked_professional'        => false,
			'unlocked_enterprise'          => false,
			'api_response'                 => array(),
		);
		if ( 200 === intval( $content['http_header'] ) ) {
			$content = json_decode( $content['result'], true );

			$result['api_response'] = $content;

			if ( isset( $content['isPremium'] ) && ( 'true' === $content['isPremium'] || 1 === intval( $content['isPremium'] ) ) ) {
				$result['is_premium'] = true;
			}

			if ( isset( $content['availableCredits'] ) ) {
				$result['available_credits'] = $content['availableCredits'];
			}

			if ( isset( $content['totalCredits'] ) ) {
				$result['total_credits'] = $content['totalCredits'];
			}

			if ( isset( $content['freePremiumCredits'] ) && ( 'true' === $content['freePremiumCredits'] || 1 === intval( $content['freePremiumCredits'] ) ) ) {
				$result['free_premium_credits'] = true;
			}

			if ( isset( $content['freeCreditsAlreadyPremium'] ) && ( 'true' === $content['freeCreditsAlreadyPremium'] || 1 === intval( $content['freeCreditsAlreadyPremium'] ) ) ) {
				$result['free_credits_already_premium'] = true;
			}

			/* New flags for pro access checking */
			if ( isset( $content['membershipType'] ) ) {
				$result['membership_type'] = $content['membershipType'];
			}

			if ( isset( $content['hasProAccess'] ) && ( 'true' === $content['hasProAccess'] || 1 === intval( $content['hasProAccess'] ) ) ) {
				$result['has_pro_access'] = true;
			}

			if ( isset( $content['unlockedFreeTrial'] ) && ( 'true' === $content['unlockedFreeTrial'] || 1 === intval( $content['unlockedFreeTrial'] ) ) ) {
				$result['unlocked_free_trial'] = true;
			}

			if ( isset( $content['noCreditsFreeTrial'] ) && ( 'true' === $content['noCreditsFreeTrial'] || 1 === intval( $content['noCreditsFreeTrial'] ) ) ) {
				$result['no_credits_free_trial'] = true;
			}

			if ( isset( $content['unlockedPremium'] ) && ( 'true' === $content['unlockedPremium'] || 1 === intval( $content['unlockedPremium'] ) ) ) {
				$result['unlocked_premium'] = true;
			}

			if ( isset( $content['unlockedProfessional'] ) && ( 'true' === $content['unlockedProfessional'] || 1 === intval( $content['unlockedProfessional'] ) ) ) {
				$result['unlocked_professional'] = true;
			}

			if ( isset( $content['unlockedEnterprise'] ) && ( 'true' === $content['unlockedEnterprise'] || 1 === intval( $content['unlockedEnterprise'] ) ) ) {
				$result['unlocked_enterprise'] = true;
			}
		} elseif ( 400 === intval( $content['http_header'] ) ) {
			$content = json_decode( $content['result'], true );

			if ( intval( $content['code'] ) === 21 ) {
				$result['not_accepted_terms']    = true;
				$result['accepted_terms_notice'] = $content['error'];
			}

			$result['error'] = $content['error'];
		}

		wp_cache_set( 'wtai_account_credit_details', $result, 'wtai_account_credit_details', MINUTE_IN_SECONDS * 15 ); // 15 minutes.
	} else {
		$result = $credit_transient;
	}

	// Set new condition for premium now called PRO users.
	$is_premium = false;
	if ( isset( $result['has_pro_access'] ) && $result['has_pro_access'] ) {
		$is_premium = true;
	}

	$result['is_premium'] = $is_premium;

	return $result;
}

/**
 * Get review extension language.
 */
function wtai_get_review_extension_language() {
	$lang_attributes = get_language_attributes();

	$pattern = '/lang="([^"]*)"/'; // Regular expression pattern to match any string inside lang="".
	preg_match( $pattern, $lang_attributes, $matches ); // Perform the regex match.

	$language_code = '';
	if ( isset( $matches[1] ) ) {
		$language_code = $matches[1];
	}

	return $language_code;
}

/**
 * Check if the country CTA popup should be hidden or not.
 */
function wtai_is_country_selection_hidden() {
	$default_locale = apply_filters( 'wtai_language_code', get_locale() );

	$default_locale_array     = explode( '_', $default_locale );
	$default_lang             = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.
	$default_country          = isset( $default_locale_array[1] ) ? $default_locale_array[1] : '';
	$is_localized_country_set = wtai_is_site_localized_countries_set( $default_lang );

	$is_hidden = false;
	if ( ! $default_country ) {
		$is_hidden = true;

		if ( $is_localized_country_set ) {
			$is_hidden = false;
		}
	}

	$is_hidden = false;

	return $is_hidden;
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
 * Get location code.
 */
function wtai_get_location_code() {
	$product_countries = apply_filters( 'wtai_keywordanalysis_location', array() );

	$localized_country = wtai_get_site_localized_countries();

	$location_code = '';
	foreach ( $product_countries as $product_country_id => $product_country ) {
		$product_country['product_country_id'] = $product_country_id;

		if ( $localized_country && strtolower( $product_country['code'] ) === strtolower( $localized_country[0] ) ) {
			$location_code = $product_country['product_country_id'];
		}
	}

	return $location_code;
}


/**
 * Filter empty array content.
 *
 * @param array $array_to_check Array to check.
 */
function wtai_filter_empty_array( $array_to_check = array() ) {
	if ( ! $array_to_check ) {
		return $array_to_check;
	}

	$filtered_array = array();
	foreach ( $array_to_check as $value ) {
		if ( '' !== trim( $value ) ) {
			$filtered_array[] = stripslashes( $value );
		}
	}

	return $filtered_array;
}

/**
 * Get corresponding page number of an item number.
 *
 * @param int $item_number           Item number.
 * @param int $first_page_item_count First page item count.
 * @param int $per_page              Per page.
 */
function wtai_get_item_page_number( $item_number = 0, $first_page_item_count = 5, $per_page = 10 ) {
	// If the item is on the first page.
	if ( $item_number <= $first_page_item_count ) {
		return 1; // First page.
	}

	// For succeeding pages.
	$item_number -= $first_page_item_count; // Adjust item number.
	$page         = ceil( $item_number / $per_page ) + 1; // Calculate page number.

	return $page;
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
 * Get category field values.
 *
 * @param int    $category_id Category ID.
 * @param string $field_type  Field Type.
 */
function wtai_get_category_values( $category_id = 0, $field_type = '' ) {
	$source = get_option( 'wtai_installation_source', '' );

	if ( ! $source || ! $category_id ) {
		return;
	}

	$category_id = intval( $category_id );

	$locale_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$locale_language = str_replace( '_', '-', $locale_language );

	$locale_language_code = wtai_get_language_code_from_locale( $locale_language );

	$do_switch_back = false;
	if ( wtai_is_multilingual_plugin_active() ) {
		$category_language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $category_id );
		$category_language = str_replace( '_', '-', str_replace( '_formal', '', $category_language ) );
		$category_language = str_replace( '_', '-', str_replace( '_informal', '', $category_language ) );

		if ( $category_language !== $locale_language ) {
			$category_language_code = wtai_get_language_code_from_locale( $category_language );

			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $category_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;

				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $category_language_code );
			}

			$do_switch_back = true;
		}
	}

	$term = get_term( $category_id );

	if ( is_wp_error( $term ) || ! $term ) {
		return;
	}

	$taxonomy = 'product_cat';

	if ( $field_type ) {
		$fields = apply_filters( 'wtai_category_fields', array() );

		if ( isset( $fields[ $field_type ] ) ) {
			$fields = array( $field_type => $fields[ $field_type ] );
		}
	} else {
		$fields = apply_filters( 'wtai_category_fields', array() );
	}

	$field_values = array();

	if ( 'wordpress-seo-premium' === $source || 'wordpress-seo' === $source ) {
		if ( class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
			foreach ( $fields as $field_key => $field_title ) {
				if ( 'page_title' === $field_key ) {
					$value = WPSEO_Taxonomy_Meta::get_term_meta( $category_id, $taxonomy, 'title' );

					$field_values[ $field_key ] = $value;
				} elseif ( 'page_description' === $field_key ) {
					$value = WPSEO_Taxonomy_Meta::get_term_meta( $category_id, $taxonomy, 'desc' );

					$field_values[ $field_key ] = $value;

				} elseif ( 'category_description' === $field_key ) {
					$value = $term->description;

					$field_values[ $field_key ] = $value;

				} elseif ( 'open_graph' === $field_key ) {
					$value = WPSEO_Taxonomy_Meta::get_term_meta( $category_id, $taxonomy, 'opengraph-description' );

					$field_values[ $field_key ] = $value;
				}
			}
		}
	} elseif ( 'seo-by-rank-math' === $source || 'seo-by-rank-math-pro' === $source ) {
		foreach ( $fields as $field_key => $field_title ) {
			if ( 'page_title' === $field_key ) {
				$value = get_term_meta( $category_id, 'rank_math_title', true );

				$field_values[ $field_key ] = $value;
			} elseif ( 'page_description' === $field_key ) {
				$value = get_term_meta( $category_id, 'rank_math_description', true );

				$field_values[ $field_key ] = $value;

			} elseif ( 'category_description' === $field_key ) {
				$value = $term->description;

				$field_values[ $field_key ] = $value;

			} elseif ( 'open_graph' === $field_key ) {
				$value = get_term_meta( $category_id, 'rank_math_facebook_description', true );

				$field_values[ $field_key ] = $value;
			}
		}
	} elseif ( 'all-in-one-seo-pack' === $source ) {
		foreach ( $fields as $field_key => $field_title ) {
			if ( 'page_title' === $field_key ) {
				$value = get_term_meta( $category_id, '_aioseo_title', true );

				$field_values[ $field_key ] = $value;
			} elseif ( 'page_description' === $field_key ) {
				$value = get_term_meta( $category_id, '_aioseo_description', true );

				$field_values[ $field_key ] = $value;

			} elseif ( 'category_description' === $field_key ) {
				$value = $term->description;

				$field_values[ $field_key ] = $value;

			} elseif ( 'open_graph' === $field_key ) {
				$value = get_term_meta( $category_id, '_aioseo_og_description', true );

				$field_values[ $field_key ] = $value;
			}
		}
	} elseif ( 'all-in-one-seo-pack-pro' === $source ) {
		$meta_data = aioseo()->meta->metaData->getMetaData( $term );

		foreach ( $fields as $field_key => $field_title ) {
			if ( 'page_title' === $field_key ) {
				$value = $meta_data->title;
				$value = aioseo()->tags->replaceTags( $value, $category_id );

				$field_values[ $field_key ] = $value;
			} elseif ( 'page_description' === $field_key ) {
				$value = $meta_data->description;
				$value = aioseo()->tags->replaceTags( $value );

				$field_values[ $field_key ] = $value;

			} elseif ( 'category_description' === $field_key ) {
				$value = $term->description;

				$field_values[ $field_key ] = $value;

			} elseif ( 'open_graph' === $field_key ) {
				$value                      = $meta_data->og_description;
				$value                      = aioseo()->tags->replaceTags( $value );
				$field_values[ $field_key ] = $value;
			}
		}
	}

	if ( $do_switch_back ) {
		if ( function_exists( 'pll_the_languages' ) ) {
			wtai_switch_polylang_language( $locale_language_code );
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$switch_lang->restore_lang();
		}
	}

	return $field_values;
}

/**
 * Get current page type.
 */
function wtai_get_current_page_type() {
	$screen = get_current_screen();

	$type = '';
	if ( $screen && isset( $screen->id ) ) {
		if ( 'toplevel_page_write-text-ai' === $screen->id ) {
			$type = 'product';

		} elseif ( 'writetext-ai_page_write-text-ai-category' === $screen->id ) {
			$type = 'category';
		}
	}

	if ( ! $type ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		$referrer = isset( $_SERVER['HTTP_REFERER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';

		if ( strpos( $referrer, 'write-text-ai-category' ) !== false ) {
			$type = 'category';
		} elseif ( strpos( $referrer, 'write-text-ai' ) !== false ) {
			$type = 'product';
		}
	}

	return $type;
}

/**
 * Get category image html.
 *
 * @param int $category_id Category ID.
 */
function wtai_get_category_image_html( $category_id = 0 ) {
	if ( ! $category_id ) {
		return;
	}

	$category_id  = intval( $category_id );
	$thumbnail_id = get_term_meta( $category_id, 'thumbnail_id', true );

	ob_start();
	include WTAI_ABSPATH . 'templates/admin/metabox/category-image.php';
	$html = ob_get_clean();

	return $html;
}

/**
 * Get category image html.
 *
 * @param int    $category_id Category ID.
 * @param int    $page        Page.
 * @param array  $excluded    Excluded.
 * @param string $search      Search.
 * @param bool   $do_search   Do search.
 */
function wtai_get_category_products( $category_id = 0, $page = 1, $excluded = array(), $search = '', $do_search = false ) {
	if ( ! $category_id ) {
		return;
	}

	$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
	$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

	$current_language_code_array = explode( '-', $current_language );
	$current_language_code       = $current_language_code_array[0];

	$locale_lang = apply_filters( 'wtai_language_code', wtai_get_site_language() );

	$category_language = apply_filters( 'wtai_language_code_by_category', $locale_lang, $category_id );
	$category_language = str_replace( '_', '-', $category_language );

	$category_language_code_array = explode( '-', $category_language );
	$category_language_code       = $category_language_code_array[0];

	if ( $current_language !== $category_language ) {
		// Switch to the desired language.
		if ( function_exists( 'pll_the_languages' ) ) {
			wtai_switch_polylang_language( $category_language_code );
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			global $sitepress;

			$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $category_language_code );
		}
	}

	$limit = WTAI_REPRESENTATIVE_PRODUCT_LIMIT_PER_PAGE;

	$terms = array();

	$category_id = intval( $category_id );

	$terms[] = $category_id;

	$sub_categories = wtai_get_all_subcategories( $category_id );
	if ( ! empty( $sub_categories ) ) {
		foreach ( $sub_categories as $sub_category ) {
			$terms[] = $sub_category['id'];
		}
	}

	$args = array(
		'post_type'      => 'product',
		'posts_per_page' => $limit,
		'paged'          => $page,
		'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $terms,
		),
		),
		'orderby'        => 'post_title',
		'order'          => 'ASC',
	);

	if ( $search && $do_search ) {
		global $wpdb;

     // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$search_results = $wpdb->get_col(
			$wpdb->prepare(
       // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder
				"SELECT ID FROM %1s 
				WHERE post_type = 'product' AND ( post_title LIKE %s OR ID LIKE %s ) GROUP BY ID",
				$wpdb->posts,
				'%' . $search . '%',
				'%' . $search . '%'
			)
		); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared.

		if ( $excluded && $search_results ) {
			$search_results = array_diff( $search_results, $excluded );
		}

		if ( ! $search_results ) {
			$search_results = array( 0 ); // Lets force no result.
		}

		$args['post__in'] = $search_results;
	}

	if ( $excluded && ! $search ) {
		$args['post__not_in'] = $excluded;
	}

	$products = new WP_Query( $args );

	$total_products = $products->found_posts;
	$total_pages    = $products->max_num_pages;

	$product_list = array();
	while ( $products->have_posts() ) {
		$products->the_post();

		$product_id   = get_the_ID();
		$product_name = get_the_title();

		$post_status_key = get_post_status( $product_id );
		$post_status     = wtai_get_post_status_label( $post_status_key );

		$product_image_id = get_post_thumbnail_id( $product_id );
		if ( $product_image_id ) {
			$product_image     = wp_get_attachment_image_src( $product_image_id, 'thumbnail' );
			$product_image_url = $product_image[0];

			$product_image_full     = wp_get_attachment_image_src( $product_image_id, 'large' );
			$product_image_full_url = $product_image_full[0];
		} else {
			$product_image_url      = wc_placeholder_img_src();
			$product_image_full_url = $product_image_url;
		}

		$product_list[] = array(
			'id'                     => $product_id,
			'name'                   => $product_name,
			'product_image_id'       => $product_image_id,
			'product_image_url'      => $product_image_url,
			'product_image_full_url' => $product_image_full_url,
			'post_status'            => $post_status,
			'post_status_key'        => $post_status_key,
		);
	}

	wp_reset_postdata();

	$output = array(
		'products'       => $product_list,
		'total_products' => $total_products,
		'total_pages'    => $total_pages,
	);

	// Switch back to the original language.
	if ( $current_language !== $category_language ) {
		// Switch to the desired language.
		if ( function_exists( 'pll_the_languages' ) ) {
			wtai_switch_polylang_language( $current_language_code );
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$switch_lang->restore_lang();
		}
	}

	return $output;
}

/**
 * Get all subcategories of a given category.
 *
 * @param  int $parent_category_id The ID of the parent category.
 * @param  int $depth              The depth of the subcategories.
 * @return array An array of all subcategories.
 */
function wtai_get_all_subcategories( $parent_category_id, $depth = 0 ) {
	$taxonomy = 'product_cat';

	// Retrieve the subcategories.
	$subcategories = get_terms(
		array(
			'parent'     => $parent_category_id,
			'hide_empty' => false,
			'taxonomy'   => $taxonomy,
		)
	);

	// Initialize an empty array to hold all subcategories.
	$all_subcategories = array();

	// Loop through each subcategory.
	foreach ( $subcategories as $subcategory ) {
		// Add the subcategory to the array.
		$all_subcategories[] = array(
			'id'     => $subcategory->term_id,
			'name'   => $subcategory->name,
			'slug'   => $subcategory->slug,
			'parent' => $subcategory->parent,
			'depth'  => $depth,
		);

		// Recursively get the subcategories of this subcategory.
		$child_subcategories = wtai_get_all_subcategories( $subcategory->term_id, $depth + 1 );

		// Merge the child subcategories with the main array.
		$all_subcategories = array_merge( $all_subcategories, $child_subcategories );
	}

	return $all_subcategories;
}

/**
 * Get category product list html dropdown.
 *
 * @param int    $category_id     Category ID.
 * @param int    $page            Page.
 * @param bool   $force_hide_wrap Force hide wrap.
 * @param string $search          Search.
 * @param bool   $do_search       Do search.
 */
function wtai_get_category_product_list_dropdown_html( $category_id = 0, $page = 1, $force_hide_wrap = false, $search = '', $do_search = false ) {
	if ( ! $category_id ) {
		return;
	}

	$limit = WTAI_REPRESENTATIVE_PRODUCT_LIMIT_PER_PAGE;

	$category_id = intval( $category_id );

	$representative_products = wtai_get_representative_products( $category_id );
	$product_data            = wtai_get_category_products( $category_id, $page, $representative_products, $search, $do_search );

	ob_start();
	include WTAI_ABSPATH . 'templates/admin/metabox/category-product-list-dropdown.php';
	$html = ob_get_clean();

	return $html;
}

/**
 * Get representative products.
 *
 * @param int $category_id Category ID.
 */
function wtai_get_representative_products( $category_id = 0 ) {
	$category_id = intval( $category_id );

	$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
	$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

	$current_language_code_array = explode( '-', $current_language );
	$current_language_code       = $current_language_code_array[0];

	$locale_lang = apply_filters( 'wtai_language_code', wtai_get_site_language() );

	$category_language = apply_filters( 'wtai_language_code_by_category', $locale_lang, $category_id );
	$category_language = str_replace( '_', '-', $category_language );

	$category_language_code_array = explode( '-', $category_language );
	$category_language_code       = $category_language_code_array[0];

	if ( $current_language !== $category_language ) {
		// Switch to the desired language.
		if ( function_exists( 'pll_the_languages' ) ) {
			wtai_switch_polylang_language( $category_language_code );
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			global $sitepress;

			$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $category_language_code );
		}
	}

	$product_ids = get_term_meta( $category_id, 'wtai_category_representative_products', true );

	if ( ! $product_ids ) {
		$product_ids = array();
	} else {
		// Set up the query arguments.
		$args = array(
			'post_type'      => 'product',
			'posts_per_page' => -1, // Retrieve all products.
			'fields'         => 'ids', // Return only IDs.
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id', // Could also use 'slug'.
					'terms'    => $category_id,
				),
			),
		);

		// Execute the query.
		$query = new WP_Query( $args );

		// Get the product IDs.
		$category_product_ids = $query->posts;

		// Verify if all product id is still under the category.
		$product_final_ids = array();
		foreach ( $product_ids as $product_id ) {
			$product_id = intval( $product_id );

			// Check if the product belongs to the specified category.
			if ( $category_product_ids && in_array( $product_id, $category_product_ids, true ) ) {
				// Add the product ID to the final list if it belongs to the category.
				$product_final_ids[] = $product_id;
			}
		}

		// Check if the initial product IDs differ from the verified list of product IDs.
		if ( $product_ids !== $product_final_ids ) {
			// Update the term meta with the verified list of product IDs.
			update_term_meta( $category_id, 'wtai_category_representative_products', $product_final_ids );
			$product_ids = $product_final_ids;
		}
	}

	// Switch back to the original language.
	if ( $current_language !== $category_language ) {
		// Switch to the desired language.
		if ( function_exists( 'pll_the_languages' ) ) {
			wtai_switch_polylang_language( $current_language_code );
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$switch_lang->restore_lang();
		}
	}

	return $product_ids;
}

/**
 * Get category product list html dropdown.
 *
 * @param int $category_id Category ID.
 */
function wtai_get_category_representative_products_html( $category_id = 0 ) {
	if ( ! $category_id ) {
		return;
	}

	$category_id = intval( $category_id );

	$representative_products = wtai_get_representative_products( $category_id );

	ob_start();
	include WTAI_ABSPATH . 'templates/admin/metabox/category-representative-products.php';
	$html = ob_get_clean();

	return $html;
}

/**
 * Get category other details.
 *
 * @param int $category_id Category ID.
 */
function wtai_get_category_other_details( $category_id = 0 ) {
	if ( ! $category_id ) {
		return;
	}

	$detail  = get_term_meta( $category_id, 'wtai_othercategorydetails', true );
	$enabled = get_term_meta( $category_id, 'wtai_othercategorydetails_enabled', true );

	$other_details = array(
		'enabled' => $enabled,
		'value'   => $detail,
		'length'  => mb_strlen( $detail, 'UTF-8' ),
	);

	return $other_details;
}

/**
 * Save category field value.
 *
 * @param int    $category_id The category ID.
 * @param string $field_key   The field key.
 * @param string $field_value The field value.
 */
function wtai_save_category_field_value( $category_id, $field_key, $field_value ) {
	$source = get_option( 'wtai_installation_source', '' );

	if ( 'wordpress-seo-premium' !== $source && 'wordpress-seo' !== $source ) {
		// Only apply wp_slash if the value is a string containing backslashes.
		if ( is_string( $field_value ) && false !== strpos( $field_value, '\\' ) ) {
			$field_value = wp_slash( $field_value );
		}
	}

	$locale_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$locale_language = str_replace( '_', '-', str_replace( '_formal', '', $locale_language ) );
	$locale_language = str_replace( '_', '-', str_replace( '_informal', '', $locale_language ) );

	$locale_language_code = wtai_get_language_code_from_locale( $locale_language );

	$do_switch_back = false;
	if ( wtai_is_multilingual_plugin_active() ) {
		$category_language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $category_id );
		$category_language = str_replace( '_', '-', str_replace( '_formal', '', $category_language ) );
		$category_language = str_replace( '_', '-', str_replace( '_informal', '', $category_language ) );

		if ( $category_language !== $locale_language ) {
			$category_language_code = wtai_get_language_code_from_locale( $category_language );

			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $category_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;

				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $category_language_code );
			}

			$do_switch_back = true;
		}
	}

	do_action( 'wtai_before_category_field_transfer', $category_id, $field_key, $field_value );

	$taxonomy    = 'product_cat';
	$category_id = intval( $category_id );

	// Prevents html from being stripped from term descriptions.
	foreach ( array( 'pre_term_description' ) as $filter ) {
		remove_filter( $filter, 'wp_filter_kses' );
	}

	if ( 'wordpress-seo-premium' === $source || 'wordpress-seo' === $source ) {
		if ( class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
			$values = WPSEO_Taxonomy_Meta::get_term_meta( $category_id, $taxonomy );

			if ( 'page_title' === $field_key ) {
				$values['wpseo_title'] = $field_value;

				WPSEO_Taxonomy_Meta::set_values( $category_id, $taxonomy, $values );
			} elseif ( 'page_description' === $field_key ) {
				$values['wpseo_desc'] = $field_value;

				WPSEO_Taxonomy_Meta::set_values( $category_id, $taxonomy, $values );
			} elseif ( 'category_description' === $field_key ) {
				wp_update_term(
					$category_id,
					'product_cat',
					array(
						'description' => $field_value,
					)
				);
			} elseif ( 'open_graph' === $field_key ) {
				$values['wpseo_opengraph-description'] = $field_value;

				WPSEO_Taxonomy_Meta::set_values( $category_id, $taxonomy, $values );
			}
		}
	} elseif ( 'seo-by-rank-math' === $source || 'seo-by-rank-math-pro' === $source ) {
		if ( 'page_title' === $field_key ) {
			update_term_meta( $category_id, 'rank_math_title', $field_value );
		} elseif ( 'page_description' === $field_key ) {
			update_term_meta( $category_id, 'rank_math_description', $field_value );
		} elseif ( 'category_description' === $field_key ) {
			wp_update_term(
				$category_id,
				'product_cat',
				array(
					'description' => $field_value,
				)
			);
		} elseif ( 'open_graph' === $field_key ) {
			update_term_meta( $category_id, 'rank_math_facebook_description', $field_value );
		}
	} elseif ( 'all-in-one-seo-pack' === $source ) {
		if ( 'page_title' === $field_key ) {
			update_term_meta( $category_id, '_aioseo_title', $field_value );
		} elseif ( 'page_description' === $field_key ) {
			update_term_meta( $category_id, '_aioseo_description', $field_value );
		} elseif ( 'category_description' === $field_key ) {
			wp_update_term(
				$category_id,
				'product_cat',
				array(
					'description' => $field_value,
				)
			);
		} elseif ( 'open_graph' === $field_key ) {
			update_term_meta( $category_id, '_aioseo_og_description', $field_value );
		}
	} elseif ( 'all-in-one-seo-pack-pro' === $source ) {
		global $wpdb;
		$aoiseo_table = esc_sql( $wpdb->prefix . 'aioseo_terms' );

		// Do insert to table here if not yet exist.
		$exist = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$aoiseo_table} WHERE term_id = %d ORDER BY id DESC LIMIT 1", $category_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! $exist ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$aoiseo_table,
				array(
					'term_id' => $category_id,
					'created' => current_time( 'mysql' ),
					'updated' => current_time( 'mysql' ),
				)
			);
		}

		if ( 'page_title' === $field_key ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$aoiseo_table,
				array(
					'title' => $field_value,
				),
				array(
					'term_id' => $category_id,
				)
			);
		} elseif ( 'page_description' === $field_key ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$aoiseo_table,
				array(
					'description' => $field_value,
				),
				array(
					'term_id' => $category_id,
				)
			);
		} elseif ( 'category_description' === $field_key ) {
			wp_update_term(
				$category_id,
				'product_cat',
				array(
					'description' => $field_value,
				)
			);
		} elseif ( 'open_graph' === $field_key ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$aoiseo_table,
				array(
					'og_description' => $field_value,
				),
				array(
					'term_id' => $category_id,
				)
			);
		}
	}

	do_action( 'wtai_after_category_field_transfer', $category_id, $field_key, $field_value );

	if ( $do_switch_back ) {
		if ( function_exists( 'pll_the_languages' ) ) {
			wtai_switch_polylang_language( $locale_language_code );
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$switch_lang->restore_lang();
		}
	}

	return true;
}

/**
 * Should the freemium setup badge be displayed.
 */
function wtai_display_freemium_setup_badge() {
	$display = false;

	$freemium_data = apply_filters( 'wtai_check_freemium_badge_display', false );
	if ( $freemium_data && $freemium_data['display_freemium_badge'] ) {
		$display = true;
	}

	return $display;
}

/**
 * Should the freemium setup badge be displayed.
 */
function wtai_get_freemium_credit_count() {
	$free_premium_credits = 0;

	$freemium_data = apply_filters( 'wtai_check_freemium_badge_display', false );
	if ( $freemium_data && $freemium_data['free_premium_credits'] ) {
		$free_premium_credits = $freemium_data['free_premium_credits'];
	}

	return $free_premium_credits;
}

/**
 * Get the freemium popup html.
 */
function wtai_get_fremium_popup_html() {
	$account_credit_details = wtai_get_account_credit_details( false, 'get_fremium_popup_html' );

	ob_start();
	do_action( 'wtai_freemium_popup', $account_credit_details );
	$free_premium_popup_html = ob_get_clean();

	return $free_premium_popup_html;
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
 * Remove ending new lines and spaces at the end of a string.
 *
 * @param string $string_value String to clean.
 */
function wtai_remove_trailing_new_lines( $string_value ) {
	$string_value = rtrim( $string_value, " \t\n\r\0\x0B\xC2\xA0" );

	return $string_value;
}

/**
 * Get the category image checked status per user preference.
 */
function wtai_get_category_image_checked_status() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}

	$category_is_checked = true;

	$wtai_category_image_checked_status_set = wtai_get_user_meta( $user_id, 'wtai_category_image_checked_status_set', true );
	if ( ! $wtai_category_image_checked_status_set ) {
		wtai_update_user_meta( $user_id, 'wtai_category_image_checked_status_set', '1' );
		wtai_update_user_meta( $user_id, 'wtai_category_image_checked_status', '1' );
	} else {
		$category_is_checked_status = wtai_get_user_meta( $user_id, 'wtai_category_image_checked_status', true );

		if ( 1 === intval( $category_is_checked_status ) ) {
			$category_is_checked = true;
		} else {
			$category_is_checked = false;
		}
	}

	return $category_is_checked;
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
 * Get the max page limit.
 */
function wtai_get_max_page_limit() {
	$page_limit = 250;

	// Dev environment.
	if ( wtai_is_development_environment() ) {
		$page_limit = 999;
	}

	return $page_limit;
}

/**
 * Get category list per page screen options.
 */
function wtai_get_category_list_per_page() {
	// Add a screen option for items per page.
	$option = 'wtai_category_list_per_page';

	$post_per_page = get_option( 'posts_per_page', 10 );
	$default_value = get_user_option( 'edit_product_cat_per_page' );

	if ( ! $default_value ) {
		$default_value = $post_per_page;
	}

	$per_page = (int) get_user_option( $option );
	if ( empty( $per_page ) || $per_page < 1 ) {
		$per_page = $default_value;
	}

	return $per_page;
}

/**
 * Get bulk user preference.
 */
function wtai_get_product_bulk_generate_user_preference() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}

	$default_settings = wtai_get_product_bulk_generate_default_settings();

	$wtai_product_bulk_generate_user_preference = $default_settings;

	// Set defaults if not exist.
	foreach ( $default_settings as $key => $value ) {
		if ( 'styles' === $key ) {
			// TODO.
			$styles_user_pref = wtai_get_user_preference_styles();
			if ( ! $styles_user_pref ) {
				$styles_user_pref = $default_settings['styles'];
			}

			$custom_style_text = wtai_get_user_meta( $user_id, 'wtai_styles_custom_text_user_preference', true );

			$wtai_product_bulk_generate_user_preference['styles']            = $styles_user_pref;
			$wtai_product_bulk_generate_user_preference['custom_style_text'] = $custom_style_text;
		} elseif ( 'tones' === $key ) {
			// TODO.
			$tones_user_pref = wtai_get_user_preference_tones();
			if ( ! $tones_user_pref ) {
				$tones_user_pref = $default_settings['tones'];
			}

			$custom_tone_text = wtai_get_user_meta( $user_id, 'wtai_tones_custom_text_user_preference', true );

			$wtai_product_bulk_generate_user_preference['tones']            = $tones_user_pref;
			$wtai_product_bulk_generate_user_preference['custom_tone_text'] = $custom_tone_text;
		} elseif ( 'audiences' === $key ) {
			// TODO.
			$audiences_user_pref = wtai_get_user_meta( $user_id, 'wtai_audiences_options_user_preference', true );
			if ( ! $audiences_user_pref ) {
				$audiences_user_pref = $default_settings['audiences'];
			}

			$wtai_product_bulk_generate_user_preference['audiences'] = $audiences_user_pref;
		} elseif ( 'product_attr' === $key ) {
			// TODO.
			$product_attributes_user_pref = wtai_get_product_attribute_user_preference();
			if ( ! $product_attributes_user_pref ) {
				$product_attributes_user_pref = $default_settings['product_attr'];
			}

			if ( ! $product_attributes_user_pref ) {
				$product_attributes_user_pref = array();
			}

			$product_attributes_user_pref = array_values( $product_attributes_user_pref );

			$wtai_product_bulk_generate_user_preference[ $key ] = $product_attributes_user_pref;
		} elseif ( 'search_intent' === $key ) {
			$search_intents = wtai_get_user_meta( $user_id, 'wtai_keyword_search_intents', true );

			$search_intents = is_array( $search_intents ) ? array_filter( $search_intents ) : array();
			$search_intents = array_unique( $search_intents );
			$search_intents = array_values( $search_intents ); // Reset indexes.

			if ( ! $search_intents ) {
				$search_intents = $default_settings['search_intent'];
			}

			$wtai_product_bulk_generate_user_preference[ $key ] = $search_intents;
		} elseif ( 'special_instructions' === $key ) {
			$special_instructions = wtai_get_user_meta( $user_id, 'wtai_special_instructions', true );

			$wtai_product_bulk_generate_user_preference[ $key ] = $special_instructions;
		}
	}

	return $wtai_product_bulk_generate_user_preference;
}

/**
 * Get default tones/styles/audiences/product attributes to reset the bulk popup.
 */
function wtai_get_product_bulk_generate_default_settings() {
	$default_style                            = apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
	$tones_array                              = apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
	$audiences_array                          = apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );
	$product_attributes_array                 = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );
	$description_min_default                  = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' );
	$description_max_default                  = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' );
	$excerpt_min_default                      = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' );
	$excerpt_max_default                      = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' );
	$no_of_cluster_based_pipeline_value       = apply_filters( 'wtai_global_settings', 'wtai_no_of_cluster_based_pipeline' );
	$automatic_text_optimization_option_value = apply_filters( 'wtai_global_settings', 'wtai_automatic_text_optimization' );
	$product_rewrite_fields                   = apply_filters( 'wtai_global_settings', 'wtai_ko_product_text_fields' );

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
	);

	return $default_settings;
}

/**
 * Update product bulk user preference.
 *
 * @param array  $bulk_options Bulk options.
 * @param int    $is_ko_only Is keyword optimization only or not.
 * @param string $bulk_type Bulk type.
 * @param bool   $is_doing_restore_global Is doing restore global or not.
 */
function wtai_update_product_bulk_generate_user_preference( $bulk_options = array(), $is_ko_only = 0, $bulk_type = 'bulk_generate_rewrite', $is_doing_restore_global = false ) {
	$user_id = get_current_user_id();

	if ( ! $user_id ) {
		return array();
	}

	if ( 1 === $is_ko_only ) {
		$bulk_options_current = wtai_get_product_bulk_generate_user_preference();

		$bulk_options['styles']                          = $bulk_options_current['styles'];
		$bulk_options['tones']                           = $bulk_options_current['tones'];
		$bulk_options['audiences']                       = $bulk_options_current['audiences'];
		$bulk_options['product_attr']                    = $bulk_options_current['product_attr'];
		$bulk_options['use_ranked_keywords']             = $bulk_options_current['use_ranked_keywords'];
		$bulk_options['special_instructions']            = $bulk_options_current['special_instructions'];
		$bulk_options['automatically_optimize_keywords'] = $bulk_options_current['automatically_optimize_keywords'];
	}

	// Update styles.
	wtai_update_user_meta( $user_id, 'wtai_styles_options_user_preference', $bulk_options['styles'] );

	$custom_style_cb   = $bulk_options['custom_style_cb'];
	$custom_style_text = $bulk_options['custom_style_text'];

	wtai_update_user_meta( $user_id, 'wtai_styles_custom_user_preference', $custom_style_cb );
	wtai_update_user_meta( $user_id, 'wtai_styles_custom_text_user_preference', $custom_style_text );

	// Update tones.
	wtai_update_user_meta( $user_id, 'wtai_tones_options_user_preference', $bulk_options['tones'] );

	$custom_tone_cb   = $bulk_options['custom_tone_cb'];
	$custom_tone_text = $bulk_options['custom_tone_text'];

	wtai_update_user_meta( $user_id, 'wtai_tones_custom_user_preference', $custom_tone_cb );
	wtai_update_user_meta( $user_id, 'wtai_tones_custom_text_user_preference', $custom_tone_text );

	// Update audiences.
	wtai_update_user_meta( $user_id, 'wtai_audiences_options_user_preference', $bulk_options['audiences'] );

	// Reset search intents for bulk keyword analysis and bulk full automation.
	if ( 'bulk_keyword_analysis' === $bulk_type || 'bulk_full_automation' === $bulk_type ) {
		// Update search intents.
		$search_intents_array = $bulk_options['search_intent'];

		if ( is_array( $search_intents_array ) ) {
			$search_intents_array = array_filter( $search_intents_array );
			$search_intents_array = array_unique( $search_intents_array );
			$search_intents_array = array_values( $search_intents_array ); // Reset indexes.
		}

		wtai_update_user_meta( $user_id, 'wtai_keyword_search_intents', $search_intents_array );
	}

	if ( ! $is_doing_restore_global ) {
		// Update product attributes.
		wtai_update_user_meta( $user_id, 'wtai_product_attribute_preference', $bulk_options['product_attr'] );
	} else {
		$bulk_options_current = wtai_get_product_bulk_generate_user_preference();

		$current_product_attr = $bulk_options_current['product_attr'];

		// Look for wtai-featured-product-image in the current product attributes, if not found, add it.
		if ( ! in_array( 'wtai-featured-product-image', $current_product_attr, true ) ) {
			$current_product_attr[] = 'wtai-featured-product-image';
		}

		// Look for wtai-product-research-enabled in the current product attributes, if not found, add it.
		if ( ! in_array( 'wtai-product-research-enabled', $current_product_attr, true ) ) {
			$current_product_attr[] = 'wtai-product-research-enabled';
		}

		wtai_update_user_meta( $user_id, 'wtai_product_attribute_preference', $current_product_attr );
	}

	// Update all other bulk options.
	// Update special instructions.
	wtai_update_user_meta( $user_id, 'wtai_special_instructions', $bulk_options['special_instructions'] );

	// Update product attributes.
	$product_attributes = $bulk_options['product_attr'];
	$image_found        = false;
	foreach ( $product_attributes as $key => $attr ) {
		if ( 'wtai-featured-product-image' === $attr ) {
			wtai_update_user_meta( $user_id, 'wtai_include_featured_image_in_generation', '1' );
			$image_found = true;
		}
	}

	if ( ! $image_found ) {
		wtai_update_user_meta( $user_id, 'wtai_include_featured_image_in_generation', '0' );
	}

	// Remove reference product and text lengths in the user preference.
	unset( $bulk_options['reference_product_id'] );
	unset( $bulk_options['description_min'] );
	unset( $bulk_options['description_max'] );
	unset( $bulk_options['excerpt_min'] );
	unset( $bulk_options['excerpt_max'] );
	unset( $bulk_options['styles'] );
	unset( $bulk_options['tones'] );
	unset( $bulk_options['audiences'] );
	unset( $bulk_options['product_attr'] );
	unset( $bulk_options['search_intent'] );

	wtai_update_user_meta( $user_id, 'wtai_product_bulk_generate_user_preference', $bulk_options );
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
 * Get product text fields.
 */
function wtai_get_category_text_fields() {
	$fields = apply_filters( 'wtai_category_fields', array() );

	return $fields;
}

/**
 * Get monitor my keyword options.
 */
function wtai_monitor_my_keyword_options() {
	$options = array(
		'all'           => __( 'Apply to all products or categories', 'writetext-ai' ),
		'not_optimized' => __( 'Products or categories not yet optimized', 'writetext-ai' ),
	);

	return $options;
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
 * Get the site language code (without the country code).
 *
 * @param bool $do_language_mapping Do language mapping.
 * @return string
 */
function wtai_get_language_code( $do_language_mapping = true ) {
	$language_code = apply_filters( 'wtai_language_code', wtai_get_site_language(), $do_language_mapping );
	$language_code = str_replace( '_', '-', $language_code );

	$language_code_array = explode( '-', $language_code );

	// Get the country code if it is not available in locale.
	if ( ! isset( $language_code_array[1] ) && $do_language_mapping ) {
		$language_code = wtai_match_language_locale( $language_code );
		$language_code = str_replace( '_', '-', $language_code );
	}

	$language_code = wtai_handling_for_special_language_code( $language_code );

	return $language_code;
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
 * Get autoimatically generate when keyword optimization is done.
 */
function wtai_get_automatically_generate_after_ko_user_preference() {
	$current_user_id = get_current_user_id();

	$automatically_generate_after_ko = wtai_get_user_meta( $current_user_id, 'wtai_automatically_generate_after_ko', true );

	$enabled = false;
	if ( 1 === intval( $automatically_generate_after_ko ) ) {
		$enabled = true;
	}

	return $enabled;
}

/**
 * Get autoimatically generate when keyword optimization is done.
 *
 * @param int $is_checked Is checked.
 */
function wtai_update_automatically_generate_after_ko_user_preference( $is_checked = 0 ) {
	$current_user_id = get_current_user_id();

	$updated = wtai_update_user_meta( $current_user_id, 'wtai_automatically_generate_after_ko', $is_checked );

	return $updated;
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
 * Get the WordPress timezone.
 */
function wtai_get_wordpress_timezone() {
	// Get the timezone string option from settings.
	$timezone_string = get_option( 'timezone_string' );

	$tz = '';
	if ( $timezone_string ) {
		// If a timezone string is set, return it.
		$tz = $timezone_string;
	} else {
		// Otherwise, calculate the timezone offset.
		$gmt_offset = get_option( 'gmt_offset' );
		$hours      = (int) $gmt_offset;
		$minutes    = abs( $gmt_offset - (int) $gmt_offset ) * 60;
		$offset     = sprintf( '%+03d:%02d', $hours, $minutes );

		// Return the UTC offset.
		$tz = 'UTC' . $offset;
	}

	return $tz;
}

/**
 * Get the WordPress timezone offset.
 */
function wtai_get_wordpress_timezone_offset() {
	$gmt_offset = get_option( 'gmt_offset' );
	$hours      = (int) $gmt_offset;
	$minutes    = abs( $gmt_offset - $hours ) * 60;

	// If there are no minutes, omit them in the offset.
	if ( 0 === $minutes ) {
		$offset = sprintf( '%+03d', $hours );
	} else {
		$offset = sprintf( '%+03d:%02d', $hours, $minutes );
	}

	// Return the UTC offset.
	return 'UTC' . $offset;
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
 * Get the store ID.
 */
function wtai_get_store_id() {
	$store_id = str_replace( array( 'http://', 'https://' ), '', get_site_url() );

	return $store_id;
}

/**
 * Get the store ID.
 */
function wtai_get_site_uid() {
	$uid = get_option( 'wtai_site_uid' );

	return $uid;
}

/**
 * Update the site UID.
 */
function wtai_update_site_uid() {
	$uid = wtai_get_site_uid();

	if ( ! $uid ) {
		$web_token = apply_filters( 'wtai_web_token', '' );

		if ( $web_token ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			$jwt_token_data = json_decode( base64_decode( str_replace( '_', '/', str_replace( '-', '+', explode( '.', $web_token )[1] ) ) ) );

			if ( $jwt_token_data && is_object( $jwt_token_data ) && isset( $jwt_token_data->url_id ) ) {
				update_option( 'wtai_site_uid', $jwt_token_data->url_id );
			}
		}
	}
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
	$ko_processing_product_ids = apply_filters( 'wtai_get_record_keyword_optimization_list', array(), $record_type, array( 'in_progress' ), '' );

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
 * Should wta text values be loaded in Grid.
 */
function wtai_should_load_api_values_in_grid() {
	return apply_filters( 'wtai_load_api_values_in_grid', false );
}

/**
 * Sanitize keyword string.
 *
 * @param string $keyword_string Keyword string.
 */
function wtai_sanitize_keyword_string( $keyword_string = '' ) {
	// Define the forbidden characters.
	$forbidden_chars = array( '.', '-', ',', '!', '@', '%', '^', '*', '(', ')', '=', '{', '}', ';', '~', '`', '<', '>', '?', '\\', '|' );

	// Function to remove forbidden characters.
	$sanitized_value = str_replace( $forbidden_chars, '', $keyword_string );

	// Convert to lowercase.
	$sanitized_value = mb_strtolower( $sanitized_value );

	return $sanitized_value;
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
 * Check if v2 welcome popup should be displayed.
 */
function wtai_should_welcome_v2_be_displayed() {
	$display_welcome_v2 = false;

	$current_version = wtai_get_version( true );

	// Check if version is greater than or equal to 2.0.0.
	$is_version_2 = false;
	if ( version_compare( $current_version, '2.0.0', '>=' ) ) {
		$is_version_2 = true;
	}

	// Check if user has already seen the welcome popup.
	$welcome_v2_seen     = get_option( 'wtai_welcome_v2_seen', '0' );
	$v2_new_install_flag = get_option( 'wtai_v2_new_install_flag', '0' );

	if ( $is_version_2 && 0 === intval( $welcome_v2_seen ) && 0 === intval( $v2_new_install_flag ) && defined( 'WTAI_PREMIUM' ) && WTAI_PREMIUM ) {
		$display_welcome_v2 = true;
	}

	$is_version_latest = false;
	if ( version_compare( $current_version, '3.0.1', '>=' ) ) {
		$is_version_latest = true;
	}

	$current_version_array = explode( '.', $current_version );
	$current_version       = $current_version_array[0] . '.' . $current_version_array[1];

	$current_version_slug = str_replace( '.', '_', $current_version );

	// New flag for general updates moving forward.
	$plugin_updated_flag     = get_option( 'wtai_plugin_updated_flag_' . $current_version_slug, '0' );
	$plugin_new_install_flag = get_option( 'wtai_plugin_new_install_flag_' . $current_version_slug, '0' );

	if ( $is_version_latest && 0 === intval( $plugin_updated_flag ) && 0 === intval( $plugin_new_install_flag ) ) {
		$display_welcome_v2 = true;
	}

	return $display_welcome_v2;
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
 * Remove invalid characters from a string.
 *
 * @param int $input_value Input value.
 */
function wtai_remove_invalid_characters( $input_value ) {
	// Array of characters to be removed.
	$invalid_characters = array( '.', ',', '!', '@', '%', '^', '*', '(', ')', '=', '{', '}', ';', '~', '`', '<', '>', '?', '\\', '|' );

	// Replace each invalid character with an empty string.
	$sanitized_string = str_replace( $invalid_characters, '', $input_value );
	$sanitized_string = trim( $sanitized_string );

	return $sanitized_string;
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

/**
 * Get last modified date.
 *
 * @param int    $record_id Record ID.
 * @param string $wtai_date_format Date format.
 * @param string $wtai_time_format Time format.
 */
function wtai_get_grid_last_modified_date( $record_id = 0, $wtai_date_format = '', $wtai_time_format = '' ) {
	if ( ! $wtai_date_format ) {
		$wtai_date_format = get_option( 'date_format' );
	}

	if ( ! $wtai_time_format ) {
		$wtai_time_format = get_option( 'time_format' );
	}

	global $mode;

	$post = get_post( $record_id );

	if ( ! $post ) {
		return '';
	}

	if ( '0000-00-00 00:00:00' === $post->post_date ) {
		$t_time    = __( 'Unpublished', 'writetext-ai' );
		$time_diff = 0;
	} else {
		$t_time = sprintf(
			/* translators: 1: Post date, 2: Post time. */
			__( '%1$s at %2$s', 'writetext-ai' ),
			/* translators: Post date format. See https://www.php.net/manual/datetime.format.php */
			get_the_time( $wtai_date_format, $post ),
			/* translators: Post time format. See https://www.php.net/manual/datetime.format.php */
			get_the_time( $wtai_time_format, $post )
		);

		$time      = get_post_timestamp( $post );
		$time_diff = time() - $time;
	}

	if ( 'publish' === $post->post_status ) {
		$status = __( 'Published', 'writetext-ai' );
	} elseif ( 'future' === $post->post_status ) {
		if ( $time_diff > 0 ) {
			$status = '<strong class="error-message">' . __( 'Missed schedule', 'writetext-ai' ) . '</strong>';
		} else {
			$status = __( 'Scheduled', 'writetext-ai' );
		}
	} else {
		$status = __( 'Last Modified', 'writetext-ai' );
	}

	/**
	 * Filters the status text of the post.
	 *
	 * @since 4.8.0
	 *
	 * @param string  $status      The status text.
	 * @param WP_Post $post        Post object.
	 * @param string  $column_name The column name.
	 * @param string  $mode        The list display mode ('excerpt' or 'list').
	 */
	$status = apply_filters( 'post_date_column_status', $status, $post, 'date', $mode );

	$date_formatted = wp_kses_post( $status ) . '<br />' . apply_filters( 'post_date_column_time', $t_time, $post, 'date', $mode );

	return $date_formatted;
}

/**
 * Get user token meta name.
 */
function wtai_get_user_token_meta_name() {
	$site_id = 1;
	if ( is_multisite() ) {
		$site_id = get_current_blog_id();

		$meta_key = 'wtai_api_web_token_' . $site_id;
	} else {
		$meta_key = 'wtai_api_web_token';
	}

	return $meta_key;
}

/**
 * Get additional prompt.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 */
function wtai_get_additional_prompt( $record_id = 0, $record_type = 'product' ) {
	if ( ! $record_id || ! $record_type ) {
		return '';
	}

	$additional_prompt = '';

	if ( 'product' === $record_type ) {
		$additional_prompt = get_post_meta( $record_id, 'wtai_additional_prompt', true );
	} elseif ( 'category' === $record_type ) {
		$additional_prompt = get_term_meta( $record_id, 'wtai_additional_prompt', true );
	}

	return $additional_prompt;
}

/**
 * Sync meta to All in One SEO Pack.
 *
 * @param int $product_id Product ID.
 */
function wtai_sync_meta_to_all_in_one_seo_pack( $product_id = 0 ) {
	if ( ! $product_id ) {
		return;
	}

	if ( ! function_exists( 'aioseo' ) ) {
		return;
	}

	$product_post = AIOSEO\Plugin\Common\Models\Post::getPost( $product_id );

	if ( ! $product_post ) {
		return;
	}

	$fields      = array( 'page_title', 'page_description', 'open_graph' );
	$meta_values = wtai_get_meta_values( $product_id, $fields );

	foreach ( $meta_values as $field_name => $field_value ) {
		if ( 'page_title' === $field_name ) {
			$product_post->title         = $field_value;
			$product_post->og_title      = $field_value;
			$product_post->twitter_title = $field_value;
		}

		if ( 'page_description' === $field_name ) {
			$product_post->description = $field_value;
		}

		if ( 'open_graph' === $field_name ) {
			$product_post->og_description      = $field_value;
			$product_post->twitter_description = $field_value;
		}
	}

	$product_post = apply_filters( 'aioseo_save_post', $product_post );

	$product_post->save();
	$product_post->reset();
}

/**
 * Get 24-hour time options.
 */
function wtai_get_24_hour_time_options() {
	$times = array();
	for ( $hour = 0; $hour < 24; $hour++ ) {
		$times[ $hour ] = sprintf( '%02d:00', $hour );
	}
	return $times;
}

/**
 * Get users who can publish or edit products
 *
 * @param array $args Optional. Additional arguments for filtering users.
 * @return array Array of WP_User objects.
 */
function wtai_get_product_managers( $args = array() ) {
	// Default arguments.
	$defaults = array(
		'orderby' => 'display_name',
		'order'   => 'ASC',
		'number'  => -1,
		'fields'  => 'all_with_meta',
	);

	// Merge defaults with provided arguments.
	$args = wp_parse_args( $args, $defaults );

	// Set roles that typically have product capabilities.
	$args['role__in'] = array( 'administrator', 'shop_manager', 'writetext_ai_administrator' );

	// Get initial users.
	$users = get_users( $args );

	// Re-index array.
	return array_values( $users );
}

/**
 * Check if WP Cron is functioning properly
 *
 * @return array Status array with 'is_enabled', 'message', and 'last_run'
 */
function wtai_check_wp_cron_status() {
	$is_active    = false;
	$current_time = time();

	// Check next scheduled cron.
	$cron_array = _get_cron_array();
	if ( ! empty( $cron_array ) ) {
		// Loop through cron array and get the oldest timestamp.
		$oldest_timestamp = PHP_INT_MAX;
		foreach ( $cron_array as $timestamp => $cron_jobs ) {
			if ( $timestamp < $oldest_timestamp ) {
				$oldest_timestamp = $timestamp;
			}
		}

		$hour_to_check = apply_filters( 'wtai_cron_hour_to_check', 24 );

		// Calculate the time difference in hours.
		$time_difference  = $current_time - $oldest_timestamp;
		$hours_difference = $time_difference / 3600;

		// Check if the time difference is more than 24 hours.
		if ( $hours_difference > $hour_to_check ) {
			$is_active = false;
		} else {
			$is_active = true;
		}
	}

	// Convert the oldest timestamp to a human readable format using the WordPress timezone.
	$oldest_timestamp_formatted = gmdate( 'Y-m-d H:i:s', $oldest_timestamp );

	$is_active = apply_filters( 'wtai_cron_is_active', $is_active );

	$status = array(
		'is_active'                  => $is_active,
		'hour_to_check'              => $hour_to_check,
		'hours_difference'           => round( $hours_difference, 2 ),
		'oldest_timestamp'           => $oldest_timestamp,
		'oldest_timestamp_formatted' => $oldest_timestamp_formatted,
	);

	return $status;
}

/**
 * Get the WP Cron status
 *
 * @return bool True if WP Cron is active, false otherwise
 */
function wtai_get_wp_cron_status() {
	$status = wtai_check_wp_cron_status();

	return $status['is_active'];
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
 * Filter empty values from an array.
 *
 * @param array $filtered_array Filtered array.
 */
function wtai_filter_empty_values( $filtered_array ) {
	return array_filter(
		$filtered_array,
		function ( $array_value ) {
			return ! empty( $array_value );
		}
	);
}

/**
 * Clean up Yoast SEO meta for a category
 *
 * @param int $category_id Category ID.
 */
function wtai_clean_up_yoast_term_indexable( $category_id = 0 ) {
	if ( ! $category_id ) {
		return;
	}

	global $wpdb;

	// Add checking if the table exists.
	if ( ! $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}yoast_indexable'" ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return;
	}

	// Get the indexable ID.
	$indexable_id = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->prepare(
			'SELECT id FROM ' . $wpdb->prefix . 'yoast_indexable WHERE object_type = %s AND object_sub_type = %s AND object_id = %d LIMIT 1',
			'term',
			'product_cat',
			$category_id
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	if ( $indexable_id ) {
		// Prepare the statement.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . $wpdb->prefix . 'yoast_indexable WHERE id = %d', $indexable_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}

/**
 * Get cannibalization notice HTML.
 */
function wtai_get_cannibalization_notice_html() {
	$html        = '';
	$render_html = false;

	$other_domain_product_ids  = array();
	$other_domain_category_ids = array();

	$cms_links          = array();
	$other_domain_links = array();

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai_bulk_cms_links'] ) || isset( $_GET['wtai_bulk_category_ids'] ) ) {
		$cms_links    = explode( ',', sanitize_text_field( wp_unslash( $_GET['wtai_bulk_cms_links'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$category_ids = explode( ',', sanitize_text_field( wp_unslash( $_GET['wtai_bulk_category_ids'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification

		// Remove empty values.
		$cms_links    = wtai_filter_empty_values( $cms_links );
		$category_ids = wtai_filter_empty_values( $category_ids );

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( $cms_links || ( $category_ids && isset( $_GET['page'] ) && 'write-text-ai-category' !== $_GET['page'] ) ) {
			$render_html = true;
		}
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai_other_domain_product_ids'] ) ) {
		$other_domain_product_ids = explode( '|', sanitize_text_field( wp_unslash( $_GET['wtai_other_domain_product_ids'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification

		$render_html = true;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['wtai_other_domain_category_ids'] ) ) {
		$other_domain_category_ids = explode( '|', sanitize_text_field( wp_unslash( $_GET['wtai_other_domain_category_ids'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification

		$render_html = true;
	}

	if ( $render_html ) {
		$site_url = home_url();
		$site_url = trailingslashit( $site_url );

		if ( function_exists( 'pll_home_url' ) ) {
			$language = pll_current_language();
			$site_url = pll_home_url( $language );
			$site_url = trailingslashit( $site_url );
		}

		$html = '<div id="wtai-cannibalization-notice" class="wtai-cannibalization-notice wtai-notice notice-warning notice is-dismissible">';

		$all_network_domains = wtai_get_all_network_domains();

		$product_links = array();
		if ( $other_domain_product_ids ) {
			foreach ( $other_domain_product_ids as $other_domain_product_id ) {
				$other_domain_product_id_array = explode( ',', $other_domain_product_id );
				$other_domain_product_url      = $other_domain_product_id_array[0];
				$other_domain_product_ids      = array_slice( $other_domain_product_id_array, 1 );

				foreach ( $all_network_domains as $all_network_domain ) {
					if ( $other_domain_product_url === $all_network_domain['url'] ) {
						$other_domain_product_link = $all_network_domain['admin_url'];
					}
				}

				$other_domain_product_link .= '&wtai_bulk_product_ids=' . implode( ',', $other_domain_product_ids );

				if ( $cms_links ) {
					$other_domain_product_link .= '&wtai_bulk_cms_links=' . implode( ',', $cms_links );
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['wtai_other_domain_product_ids'] ) ) {
					$other_domain_product_link .= '&wtai_other_domain_product_ids=' . sanitize_text_field( wp_unslash( $_GET['wtai_other_domain_product_ids'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['wtai_other_domain_category_ids'] ) ) {
					$other_domain_product_link .= '&wtai_other_domain_category_ids=' . sanitize_text_field( wp_unslash( $_GET['wtai_other_domain_category_ids'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( $other_domain_product_url !== $site_url || 'write-text-ai-category' === $_GET['page'] ) {
					$product_links[] = array(
						'url'    => $other_domain_product_link,
						'domain' => $other_domain_product_url,
					);
				}
			}
		}

		$category_links = array();
		if ( $other_domain_category_ids ) {
			foreach ( $other_domain_category_ids as $other_domain_category_id ) {
				$other_domain_category_id_array = explode( ',', $other_domain_category_id );
				$other_domain_category_url      = $other_domain_category_id_array[0];
				$other_domain_category_ids      = array_slice( $other_domain_category_id_array, 1 );

				foreach ( $all_network_domains as $all_network_domain ) {
					if ( $other_domain_category_url === $all_network_domain['url'] ) {
						$other_domain_category_link = $all_network_domain['category_admin_url'];
					}
				}

				$other_domain_category_link .= '&wtai_bulk_category_ids=' . implode( ',', $other_domain_category_ids );

				if ( $cms_links ) {
					$other_domain_category_link .= '&wtai_bulk_cms_links=' . implode( ',', $cms_links );
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['wtai_other_domain_product_ids'] ) ) {
					$other_domain_category_link .= '&wtai_other_domain_product_ids=' . sanitize_text_field( wp_unslash( $_GET['wtai_other_domain_product_ids'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['wtai_other_domain_category_ids'] ) ) {
					$other_domain_category_link .= '&wtai_other_domain_category_ids=' . sanitize_text_field( wp_unslash( $_GET['wtai_other_domain_category_ids'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( $other_domain_category_url !== $site_url || 'write-text-ai' === $_GET['page'] ) {
					$category_links[] = array(
						'url'    => $other_domain_category_link,
						'domain' => $other_domain_category_url,
					);
				}
			}
		}

		// Lets group the domain urls together.
		$other_domain_links = array();
		if ( $product_links ) {
			foreach ( $product_links as $product_link ) {
				$tld_domain = $product_link['domain'];

				// Remove protocol.
				$tld_domain_host = preg_replace( '#^https?://#', '', $tld_domain );

				// Remove trailing slash.
				$tld_domain_host = rtrim( $tld_domain_host, '/' );

				$other_domain_links[ $tld_domain ][] = array(
					'url'    => $product_link['url'],
					'type'   => 'product',
					'label'  => __( 'Products', 'writetext-ai' ),
					'domain' => $tld_domain_host,
				);
			}
		}

		if ( $category_links ) {
			foreach ( $category_links as $category_link ) {
				$tld_domain = $category_link['domain'];

				// Remove protocol.
				$tld_domain_host = preg_replace( '#^https?://#', '', $tld_domain );

				// Remove trailing slash.
				$tld_domain_host = rtrim( $tld_domain_host, '/' );

				$other_domain_links[ $tld_domain ][] = array(
					'url'    => $category_link['url'],
					'type'   => 'category',
					'label'  => __( 'Categories', 'writetext-ai' ),
					'domain' => $tld_domain_host,
				);
			}
		}

		$has_other_domain_links = false;
		if ( $other_domain_links ) {
			$has_other_domain_links = true;
			$html                  .= '<p>' . __( 'Click the following links to view products or categories that are ranking for the same keyword:', 'writetext-ai' ) . '</p>';

			$html .= '<div class="wtai-other-domain-links">';
			foreach ( $other_domain_links as $other_domain_link ) {
				foreach ( $other_domain_link as $other_domain_link_item ) {
					$html .= '<div class="wtai-other-domain-link"><a href="' . esc_url( $other_domain_link_item['url'] ) . '" target="_blank">' . $other_domain_link_item['label'] . '</a> - ' . $other_domain_link_item['domain'] . '</div>';
				}
			}

			$html .= '</div>';
		}

		if ( $cms_links ) {
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( $has_other_domain_links ) {
				$html .= '<p>' . __( 'Meanwhile, the following URLs <strong>have not been identified as product or category pages</strong>. Please review them manually:', 'writetext-ai' ) . '</p>';
			} else {
				$html .= '<p>' . __( 'The following URLs <strong>have not been identified as product or category pages</strong>. Please review them manually:', 'writetext-ai' ) . '</p>';
			}

			$html .= '<ul>';
			foreach ( $cms_links as $cms_link ) {
				if ( false === filter_var( $cms_link, FILTER_VALIDATE_URL ) ) {
					$cms_link = site_url() . '/' . trim( $cms_link, '/' ) . '/';
				}

				$html .= '<li><a href="' . esc_url( $cms_link ) . '" target="_blank">' . $cms_link . '</a></li>';
			}
			$html .= '</ul>';
		}

		$html .= '<button type="button" class="notice-dismiss" >&nbsp;</button>';
		$html .= '</div>';
	}

	if ( ! $other_domain_links && ! $cms_links ) {
		$html = '';
	}

	return $html;
}

/**
 * Get all available languages.
 *
 * @return array Array of language codes.
 */
function wtai_get_available_languages() {
	$languages = array();

	$languages = array();
	if ( function_exists( 'pll_the_languages' ) ) {
		// Check if using polylang, if yes get all available languages.
		$language_list = pll_the_languages(
			array(
				'raw'           => 1,
				'hide_if_empty' => 0,
			)
		);

		foreach ( $language_list as $lang_code => $lang_data ) {
			$locale = $lang_data['locale'];

			// Check if locale has no country code.
			if ( false === strpos( $locale, '-' ) ) {
				$countries = wtai_get_country_per_language( $locale );
				if ( $countries ) {
					foreach ( $countries as $country ) {
						$languages[] = $locale . '-' . $country['country'];
					}
				} else {
					$language_code = wtai_match_language_locale( $locale );
					$language_code = str_replace( '_', '-', $language_code );
					$languages[]   = $language_code;
				}
			} else {
				$languages[] = $locale;
			}
		}
	} elseif ( function_exists( 'icl_get_languages' ) ) {
		$language_list = icl_get_languages( 'skip_missing=0' );

		foreach ( $language_list as $language_code => $language_data ) {
			if ( $language_data['default_locale'] ) {
				$locale = $language_data['default_locale'];
				$locale = str_replace( '_', '-', $locale );

				if ( false === strpos( $locale, '-' ) ) {
					$countries = wtai_get_country_per_language( $locale );
					if ( $countries ) {
						foreach ( $countries as $country ) {
							$languages[] = $locale . '-' . $country['country'];
						}
					} else {
						$language_code = wtai_match_language_locale( $locale );
						$language_code = str_replace( '_', '-', $language_code );
						$languages[]   = $language_code;
					}
				} else {
					$languages[] = $locale;
				}
			}
		}

		// Check for hidden languages.
		global $sitepress;

		// Get hidden language codes from WPML settings.
		$hidden_lang_codes = $sitepress->get_setting( 'hidden_languages', array() );

		if ( $hidden_lang_codes ) {
			foreach ( $hidden_lang_codes as $hidden_lang_code ) {
				// Get locale for the language code.
				$locale = $sitepress->get_locale( $hidden_lang_code );
				$locale = str_replace( '_', '-', $locale );

				if ( false === strpos( $locale, '-' ) ) {
					$countries = wtai_get_country_per_language( $locale );
					if ( $countries ) {
						foreach ( $countries as $country ) {
							$country_locale = $locale . '-' . $country['country'];
							if ( ! in_array( $country_locale, $languages, true ) ) {
								$languages[] = $country_locale;
							}
						}
					} else {
						$language_code = wtai_match_language_locale( $locale );
						$language_code = str_replace( '_', '-', $language_code );

						if ( ! in_array( $language_code, $languages, true ) ) {
							$languages[] = $language_code;
						}
					}
				} elseif ( ! in_array( $locale, $languages, true ) ) {
						$languages[] = $locale;
				}
			}
		}
	} else {
		$language_code = wtai_get_language_code();
		if ( $language_code ) {
			$languages[] = $language_code;
		}
	}

	return $languages;
}

/**
 * Get all available languages.
 *
 * @param bool $map_lang_info Map language info.
 * @return array Array of language codes.
 */
function wtai_get_available_language_data( $map_lang_info = true ) {
	$languages = array();

	$languages = array();
	if ( function_exists( 'pll_the_languages' ) ) {
		// Check if using polylang, if yes get all available languages.
		$language_list = pll_the_languages(
			array(
				'raw'           => 1,
				'hide_if_empty' => 0,
			)
		);

		foreach ( $language_list as $lang_code => $lang_data ) {
			$locale = $lang_data['locale'];
			$url    = $lang_data['url'];
			$url    = trailingslashit( $url );

			// Check if locale has no country code.
			if ( false === strpos( $locale, '-' ) ) {
				$countries = wtai_get_country_per_language( $locale );
				if ( $countries ) {
					foreach ( $countries as $country ) {
						$language_code = $locale . '-' . $country['country'];
						$languages[]   = array(
							'language_code'        => $language_code,
							'language_code_source' => $language_code,
							'url'                  => $url,
							'type'                 => 'polylang',
						);
					}
				} elseif ( $map_lang_info ) {
					$language_code = wtai_match_language_locale( $locale );
					$language_code = str_replace( '_', '-', $language_code );

					$languages[] = array(
						'language_code'        => $language_code,
						'language_code_source' => $language_code,
						'url'                  => $url,
						'type'                 => 'polylang',
					);
				}
			} else {
				$languages[] = array(
					'language_code'        => $locale,
					'language_code_source' => $locale,
					'url'                  => $url,
					'type'                 => 'polylang',
				);
			}
		}
	} elseif ( function_exists( 'icl_get_languages' ) ) {
		$language_list = icl_get_languages();

		foreach ( $language_list as $language_code => $language_data ) {
			$language_url = $language_data['url'];
			$language_url = trailingslashit( $language_url );

			if ( $language_data['default_locale'] ) {
				$locale = $language_data['default_locale'];
				$locale = str_replace( '_', '-', $locale );

				$language_code_wpml = $language_data['language_code'];

				if ( false === strpos( $locale, '-' ) ) {
					$countries = wtai_get_country_per_language( $locale );
					if ( $countries ) {
						foreach ( $countries as $country ) {
							$language_code = $locale . '-' . $country['country'];

							$languages[] = array(
								'language_code'        => $language_code,
								'language_code_source' => $language_code_wpml,
								'url'                  => $language_url,
								'type'                 => 'wpml',
							);
						}
					} elseif ( $map_lang_info ) {
						$language_code = wtai_match_language_locale( $locale );
						$language_code = str_replace( '_', '-', $language_code );

						$languages[] = array(
							'language_code'        => $language_code,
							'language_code_source' => $language_code_wpml,
							'url'                  => $language_url,
							'type'                 => 'wpml',
						);
					}
				} else {
					$languages[] = array(
						'language_code'        => $locale,
						'language_code_source' => $language_code_wpml,
						'url'                  => $language_url,
						'type'                 => 'wpml',
					);
				}
			}
		}
	} else {
		$url = site_url();
		// Always add ending slash.
		$url = trailingslashit( $url );

		$language_code = wtai_get_language_code( $map_lang_info );
		if ( $language_code ) {
			$languages[] = array(
				'language_code'        => $language_code,
				'language_code_source' => $language_code,
				'url'                  => $url,
				'type'                 => 'default',
			);
		}
	}

	// Set language and country.
	foreach ( $languages as $language_index => $language ) {
		$language_code = $language['language_code'];

		$language_code = explode( '-', $language_code );

		$lang_init = $language_code[0];
		$country   = $language_code[1];

		if ( function_exists( 'pll_the_languages' ) ) {
			$lang = $lang_init;
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$lang = $language['language_code_source'];
		} else {
			$lang = $lang_init;
		}

		$languages[ $language_index ]['country'] = $country;
		$languages[ $language_index ]['lang']    = $lang;
	}

	return $languages;
}

/**
 * Get the timezone string from WordPress settings.
 *
 * @return string Timezone string
 */
function wtai_get_timezone_string() {
	// Get the timezone string from WordPress settings.
	$timezone_string = get_option( 'timezone_string' );

	if ( $timezone_string ) {
		// If a timezone string is available, return it.
		return $timezone_string;
	} else {
		// If no timezone string, calculate the timezone offset.
		$offset = (float) get_option( 'gmt_offset' );
		if ( 0 !== $offset ) {
			// Use the Etc/GMT format for offset handling.
			$tz_name = sprintf( 'Etc/GMT%+d', -$offset );
		} else {
			// Default to UTC if the offset is 0.
			$tz_name = 'UTC';
		}
	}

	return $tz_name;
}

/**
 * Sanitize the title using WordPress's function.
 *
 * @param string $text Text to sanitize.
 * @return string Sanitized title.
 */
function wtai_sanitize_title( $text ) {
	// Sanitize the title using WordPress's function.
	$slug = sanitize_title( $text );

	// Replace percent-encoded characters with safe equivalents.
	// This ensures any URL-encoded characters are removed.
	$slug = preg_replace( '/%[0-9a-f]{2}/i', '', $slug );

	// Remove any remaining unsafe characters.
	// Only allow alphanumeric and hyphens.
	$slug = preg_replace( '/[^A-Za-z0-9-]+/', '-', $slug );

	// Trim multiple hyphens and trim hyphens from the start and end.
	$slug = preg_replace( '/-+/', '-', $slug );
	$slug = trim( $slug, '-' );

	if ( '' === $slug ) {
		if ( function_exists( 'transliterator_transliterate' ) ) {
			$slug = transliterator_transliterate( 'Any-Latin; Latin-ASCII; [^A-Za-z0-9_] remove; Lower()', $text );
		} else {
			$slug = $text;
			$slug = str_replace( ' ', '-', $slug );
		}
	}

	return $slug;
}

/**
 * Get site domains.
 */
function wtai_get_site_domains() {
	$domains = array();

	$site_url = site_url();

	$available_languages = wtai_get_available_language_data( false );
	$host_unique_domains = array();
	if ( $available_languages ) {
		foreach ( $available_languages as $language_index => $language_data ) {
			$url     = isset( $language_data['url'] ) ? $language_data['url'] : '';
			$country = isset( $language_data['country'] ) ? $language_data['country'] : '';

			if ( '' !== $country && ! empty( $country ) ) {
				// Get main domain: example writetext.ai.
				// Parse the URL and extract the host.
				$parsed_url = wp_parse_url( $url );
				$host       = $parsed_url['host'];

				$host_unique = $host . '-' . $country;

				if ( ! in_array( $host_unique, $host_unique_domains, true ) ) {
					$host_unique_domains[] = $host_unique;

					$domains[] = array(
						'domain'      => $host,
						'countryCode' => $country,
					);
				}
			}
		}
	}

	return $domains;
}

/**
 * Get all site domains in the network.
 */
function wtai_get_all_network_domains() {
	$domains = array();

	$site_id = get_current_blog_id();

	$available_languages = wtai_get_available_language_data( true );
	$domain_url_array    = array();
	if ( $available_languages ) {
		foreach ( $available_languages as $language_index => $language_data ) {
			$url  = $language_data['url'];
			$lang = $language_data['lang'];
			$type = $language_data['type'];
			if ( ! in_array( $url, $domains, true ) ) {
				$domains[] = $url;

				// Get the admin url of the site.
				$admin_url          = admin_url( 'admin.php?page=write-text-ai&lang=' . $lang );
				$category_admin_url = admin_url( 'admin.php?page=write-text-ai-category&lang=' . $lang );

				$domain_url_array[] = array(
					'url'                => $url,
					'admin_url'          => $admin_url,
					'category_admin_url' => $category_admin_url,
					'site_id'            => $site_id,
					'type'               => $type,
					'lang'               => $lang,
				);
			}
		}
	}

	if ( is_multisite() ) {
		$sites = get_sites();
		foreach ( $sites as $site ) {
			$site_url = get_site_url( $site->blog_id );
			$site_url = trailingslashit( $site_url );
			$site_id  = $site->blog_id;

			if ( ! in_array( $site_url, $domains, true ) ) {
				$domains[] = $site_url;

				// Switch to the specific site.
				switch_to_blog( $site_id );

				// Get the admin url of the site.
				$admin_url          = admin_url( 'admin.php?page=write-text-ai' );
				$category_admin_url = admin_url( 'admin.php?page=write-text-ai-category' );

				// Restore the original site.
				restore_current_blog();

				$domain_url_array[] = array(
					'url'                => $site_url,
					'admin_url'          => $admin_url,
					'category_admin_url' => $category_admin_url,
					'site_id'            => $site_id,
					'type'               => 'subsite',
				);
			}
		}
	}

	return $domain_url_array;
}

/**
 * Switch Polylang language.
 *
 * @param string $language Language code.
 * @return bool True if language switched, false otherwise.
 */
function wtai_switch_polylang_language( $language ) {
	// First check if Polylang is active.
	if ( ! defined( 'POLYLANG_VERSION' ) ) {
		return false;
	}

	// Remove the country code from the language code.
	$language       = str_replace( '_', '-', $language );
	$language_array = explode( '-', $language );
	$language       = $language_array[0];

	try {
		// Method 1: Using PLL() function.
		if ( function_exists( 'PLL' ) ) {
			$pll      = PLL();
			$new_lang = $pll->model->get_language( $language );
			if ( $new_lang ) {
				$pll->curlang = $new_lang;
				// Consider additional steps here for user session handling.
				return true;
			}
		}

		// Method 2: Using global instance.
		global $polylang;
		if ( isset( $polylang ) && method_exists( $polylang->model, 'get_language' ) ) {
			$new_lang = $polylang->model->get_language( $language );
			if ( $new_lang ) {
				$polylang->curlang = $new_lang;
				// Similarly here, ensure proper session handling.
				return true;
			}
		}

		// Method 3: Using filter (however, likely not the correct way to switch dynamically).
		if ( function_exists( 'pll_current_language' ) ) {
			add_filter(
				'pll_current_language',
				function () use ( $language ) {
					return $language;
				}
			);
			// This may not have the intended effect of switching language immediately.
			return true;
		}

		return false;
	} catch ( Exception $e ) {
		// Consider logging the exception for better debugging.
		return false;
	}
}

/**
 * Handling for special language code.
 *
 * @param string $language_code Language code.
 */
function wtai_handling_for_special_language_code( $language_code ) {
	$language_code = str_replace( '_', '-', $language_code );

	$language_code = apply_filters( 'wtai_special_handling_for_language_code', $language_code );

	return $language_code;
}

/**
 * Maybe map country code.
 *
 * @param string $language_code Language code.
 */
function wtai_maybe_map_country_code( $language_code ) {

	$language_code       = str_replace( '_', '-', $language_code );
	$language_code_array = explode( '-', $language_code );

	$lang = $language_code_array[0];

	if ( ! isset( $language_code_array[1] ) ) {
		$countries = wtai_get_country_per_language( $lang );
		if ( $countries ) {
			foreach ( $countries as $country ) {
				$language_code = $lang . '-' . $country['country'];
				break;
			}
		}
	}

	$language_code = str_replace( '-', '_', $language_code );

	return $language_code;
}

/**
 * Get submit review notice HTML.
 */
function wtai_get_submit_review_notice_html() {
	ob_start();
	require WTAI_ABSPATH . 'templates/admin/submit-review.php';
	return ob_get_clean();
}

/**
 * Extract image URLs from content by parsing img tags.
 *
 * @param string $content The content to parse.
 * @return array Array of image URLs found in the content.
 */
function wtai_get_image_urls_from_content( $content = '' ) {
	$image_urls = array();

	if ( empty( $content ) ) {
		return $image_urls;
	}

	// Use WordPress's HTML parser.
	$content = wp_kses_post( $content );

	$content = wtai_render_content_shortcodes( $content );

	// Use WordPress's regex pattern matching.
	if ( preg_match_all( '/<img[^>]+src=[\'"]([^\'"]+)[\'"][^>]*>/i', $content, $matches ) ) {
		foreach ( $matches[1] as $src ) {
			if ( ! empty( $src ) ) {
				// Convert relative URLs to absolute if needed.
				if ( strpos( $src, '//' ) === 0 ) {
					$src = 'https:' . $src;
				} elseif ( strpos( $src, '/' ) === 0 ) {
					$src = site_url( $src );
				}
				$image_urls[] = $src;
			}
		}
	}

	// Check for data-src (lazy loading).
	if ( preg_match_all( '/<img[^>]+data-src=[\'"]([^\'"]+)[\'"][^>]*>/i', $content, $matches ) ) {
		foreach ( $matches[1] as $src ) {
			if ( ! empty( $src ) && ! in_array( $src, $image_urls, true ) ) {
				// Convert relative URLs to absolute if needed.
				if ( strpos( $src, '//' ) === 0 ) {
					$src = 'https:' . $src;
				} elseif ( strpos( $src, '/' ) === 0 ) {
					$src = site_url( $src );
				}
				$image_urls[] = $src;
			}
		}
	}

	// Remove duplicates and empty values. Reset array keys. make sure this will not cause any issue.
	return array_values( array_unique( array_filter( $image_urls ) ) );
}

/**
 * Get template image urls.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 * @param bool   $for_api For API call flag.
 * @param bool   $return_ids_only Return only image IDs.
 *
 * @return array
 */
function wtai_get_template_image_urls( $record_id = 0, $record_type = 'product', $for_api = false, $return_ids_only = false ) {
	$result = array();

	$featured_image_url  = '';
	$gallery_image_urls  = array();
	$featured_image_urls = array();

	$template_image_size = apply_filters( 'wtai_template_image_size', 'woocommerce_single' );
	if ( 'category' === $record_type ) {
		$template_image_size = apply_filters( 'wtai_template_image_size', 'large' );
	}

	$global_rule_fields             = apply_filters( 'wtai_global_rule_fields', array() );
	$max_image_alt_text_per_request = $global_rule_fields['maxImageAltTextPerRequest'];

	$max_gallery_images = intval( $max_image_alt_text_per_request ) - 1;

	if ( 'product' === $record_type ) {
		$product = wc_get_product( $record_id );
		if ( $product ) {
			// Get featured image ID.
			$thumbnail_id = $product->get_image_id();

			if ( $thumbnail_id ) {
				// Get full size image URL.
				$featured_image_data   = wp_get_attachment_image_src( $thumbnail_id, $template_image_size );
				$featured_image_url    = $featured_image_data[0];
				$featured_image_width  = $featured_image_data[1];
				$featured_image_height = $featured_image_data[2];

				$full_image_url = wp_get_attachment_url( $thumbnail_id );

				if ( $for_api ) {
					$thumbnail_id = strval( $thumbnail_id );
				}

				// Temp handling for AVIF images.
				if ( wtai_should_image_be_skipped( $full_image_url ) ) {
					$thumbnail_id = '';
				}

				// Get image width and height.

				$featured_image_urls = array(
					'imageId'   => $thumbnail_id,
					'url'       => $featured_image_url,
					'imageSize' => $template_image_size,
					'width'     => $featured_image_width,
					'height'    => $featured_image_height,
				);
			}

			// Get gallery image IDs.
			$gallery_image_ids = $product->get_gallery_image_ids();

			if ( ! empty( $gallery_image_ids ) ) {
				// Limit the gallery image ids to the max gallery images.
				$gallery_image_ids = array_slice( $gallery_image_ids, 0, $max_gallery_images );

				if ( $gallery_image_ids ) {
					foreach ( $gallery_image_ids as $gallery_image_id ) {
						$gallery_image_data = wp_get_attachment_image_src( $gallery_image_id, $template_image_size );

						if ( $gallery_image_data ) {
							$gallery_image_url    = $gallery_image_data[0];
							$gallery_image_width  = $gallery_image_data[1];
							$gallery_image_height = $gallery_image_data[2];

							if ( $for_api ) {
								$gallery_image_id = strval( $gallery_image_id );
							}

							$full_image_url = wp_get_attachment_url( $gallery_image_id );

							// Temp handling for AVIF images.
							if ( wtai_should_image_be_skipped( $full_image_url ) ) {
								$gallery_image_id = '';
							}

							$gallery_image_urls[] = array(
								'imageId'   => $gallery_image_id,
								'url'       => $gallery_image_url,
								'imageSize' => $template_image_size,
								'width'     => $gallery_image_width,
								'height'    => $gallery_image_height,
							);
						}
					}
				}
			}
		}
	} elseif ( 'category' === $record_type ) {
		$category = get_term( $record_id, 'product_cat' );
		if ( $category ) {
			// Get category image URL.
			$category_image_id = get_term_meta( $record_id, 'thumbnail_id', true );
			if ( $category_image_id ) {
				$category_image_data = wp_get_attachment_image_src( $category_image_id, $template_image_size );
				if ( $category_image_data ) {
					$category_image_url    = $category_image_data[0];
					$category_image_width  = $category_image_data[1];
					$category_image_height = $category_image_data[2];

					if ( $for_api ) {
						$category_image_id = strval( $category_image_id );
					}

					$full_image_url = wp_get_attachment_url( $category_image_id );

					// Temp handling for AVIF images.
					if ( wtai_should_image_be_skipped( $full_image_url ) ) {
						$category_image_id = '';
					}

					$featured_image_urls = array(
						'imageId'   => $category_image_id,
						'url'       => $category_image_url,
						'imageSize' => $template_image_size,
						'width'     => $category_image_width,
						'height'    => $category_image_height,
					);
				}
			}
		}
	}

	if ( $return_ids_only ) {
		$featured_image_urls = $featured_image_urls['imageId'];
		$gallery_image_urls  = array_column( $gallery_image_urls, 'imageId' );
	}

	$result = array(
		'featured_image' => $featured_image_urls,
		'gallery_images' => $gallery_image_urls,
	);

	return $result;
}

/**
 * Render gallery shortcode.
 *
 * @param string $content The content to render.
 * @return string The rendered content.
 */
function wtai_render_content_shortcodes( $content = '' ) {
	if ( empty( $content ) ) {
		return $content;
	}

	global $shortcode_tags;

	// Backup the [gallery] shortcode handler if it exists.
	$gallery_shortcode = isset( $shortcode_tags['gallery'] ) ? $shortcode_tags['gallery'] : null;

	// Remove all shortcodes except [gallery].
	$original_shortcodes = $shortcode_tags;
	foreach ( $shortcode_tags as $tag => $handler ) {
		if ( 'gallery' !== $tag ) {
			remove_shortcode( $tag );
		}
	}

	// Process the content.
	$content = do_shortcode( $content );

	// Restore all shortcodes.
	foreach ( $original_shortcodes as $tag => $handler ) {
		if ( ! isset( $shortcode_tags[ $tag ] ) ) {
			add_shortcode( $tag, $handler );
		}
	}

	return $content;
}

/**
 * Replace specific <p> tags with <p>&nbsp;</p> using original classes.
 *
 * @param string $content The HTML content to process.
 * @return string The processed HTML content.
 */
function wtai_normalize_paragraph_spacing( $content ) {
	// Replace <p><br></p> with <p>&nbsp;</p> using the original <p> tag structure.
	$content = preg_replace(
		'/<p(\s*class="[^"]*")?>\s*<br\s*\/?\s*>\s*<\/p>/i',
		'<p$1>&nbsp;</p>',
		$content
	);

	// Normalize newlines to prevent double <br>.
	$content = preg_replace( '/\s*\n\s*/', ' ', $content );
	$content = preg_replace( '/\s{2,}/', ' ', $content );
	$content = trim( $content );

	return $content;
}

/**
 * Get a list of all field types with templates.
 *
 * @return array Templates.
 */
function wtai_get_all_field_types_with_templates() {
	$templates_fields = array(
		'page_title',
		'product_description',
		'product_excerpt',
		'category_page_title',
		'category_description',
	);

	return $templates_fields;
}

/**
 * Get field templates.
 *
 * @param string $field_key Field key.
 * @return array Templates.
 */
function wtai_get_field_api_templates( $field_key = '' ) {
	$templates = apply_filters( 'wtai_get_current_template_settings', array() );

	if ( $field_key ) {
		$templates = $templates[ $field_key ];
	}

	return $templates;
}

/**
 * Check if template is enabled for a field.
 *
 * @param array $field_keys Array of field keys.
 * @return bool True if template is enabled, false otherwise.
 */
function wtai_is_template_enabled( $field_keys = array() ) {
	$template_enabled_fields = wtai_get_field_api_templates();

	$is_enabled = false;
	if ( $field_keys ) {
		foreach ( $field_keys as $field_key ) {
			if ( is_array( $template_enabled_fields ) && ! empty( $template_enabled_fields[ $field_key ]['selections'] ) && ! empty( $template_enabled_fields[ $field_key ]['selections'][0]['id'] ) ) {
				$is_enabled = true;
				break;
			}
		}
	}

	return $is_enabled;
}

/**
 * Get image attachment ID, alt text, and srcset from any image URL (including resized).
 *
 * @param string       $image_url The image URL (can be full, large, medium, thumbnail, etc.).
 * @param string|int[] $size The image size for srcset (default 'full').
 * @param int[]        $relevant_image_ids The relevant image IDs.
 * @return array|null Array with 'id', 'alt', 'srcset' or null if not found.
 */
function wtai_get_image_data_from_url( $image_url = '', $size = 'woocommerce_single', $relevant_image_ids = array() ) {
	global $wpdb;

	$image_url = esc_url( $image_url );

	// Remove the size part of the file name.
	$image_basename = wp_basename( $image_url );

	$attachment_id = 0;

	// Maybe check the image url matches the url of the relevant image ids.
	if ( $relevant_image_ids ) {
		foreach ( $relevant_image_ids as $relevant_image_id ) {
			// Maybe i need to check for all sizes of the image.
			$relevant_image_urls         = wp_get_attachment_image_src( $relevant_image_id, 'woocommerce_single' );
			$relevant_image_src          = $relevant_image_urls[0];
			$relevant_image_src_basename = wp_basename( $relevant_image_src );

			if ( $relevant_image_src_basename === $image_basename ) {
				$attachment_id = $relevant_image_id;
				break;
			} else {
				// Lets try woocommerce large image size.
				$relevant_image_urls         = wp_get_attachment_image_src( $relevant_image_id, 'large' );
				$relevant_image_src          = $relevant_image_urls[0];
				$relevant_image_src_basename = wp_basename( $relevant_image_src );

				if ( $relevant_image_src_basename === $image_basename ) {
					$attachment_id = $relevant_image_id;
					break;
				}
			}
		}
	}

	// Lets do final checking based on image url.
	if ( ! $attachment_id ) {
		// Try to get the attachment ID from the URL (works for any size).
		$attachment_id = attachment_url_to_postid( $image_url );

		if ( ! $attachment_id ) {
			// Try to resolve from resized image URL (fallback).
			$uploads_dir = wp_get_upload_dir();
			if ( 0 === strpos( $image_url, $uploads_dir['baseurl'] ) ) {
				// Remove the size part of the file name.
				$image_basename = wp_basename( $image_url );
				$parts          = explode( '-', $image_basename );

				// Remove the size suffix (e.g., -600x600) if present.
				array_pop( $parts );
				$original_basename_orig = implode( '-', $parts );

				// Add the file extension back to the original basename.
				$original_basename = $original_basename_orig . '.' . pathinfo( $image_url, PATHINFO_EXTENSION );

				// Replace the original basename to the original image url.
				$image_url = str_replace( $image_basename, $original_basename, $image_url );

				// Try to get the attachment ID from the URL (works for any size).
				$attachment_id = attachment_url_to_postid( $image_url );

				if ( ! $attachment_id ) {
					// Try to get "scaled" image url.
					$original_basename = $original_basename_orig . '-scaled';

					// Replace the original basename to the original image url.
					$image_url = str_replace( $original_basename_orig, $original_basename, $image_url );

					// Try to get the attachment ID from the URL (works for any size).
					$attachment_id = attachment_url_to_postid( $image_url );
				}
			}
		}
	}

	if ( ! $attachment_id ) {
		return array();
	}

	// Get alt text.
	$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

	// Get srcset.
	$srcset = wp_get_attachment_image_srcset( $attachment_id, $size );

	return array(
		'id'     => $attachment_id,
		'alt'    => $alt,
		'srcset' => $srcset,
	);
}

/**
 * Attach image data to content.
 *
 * @param string $content The content to process.
 * @param string $record_type The type of record (product or category).
 * @param int    $record_id The ID of the record.
 * @return string The content with image data attached.
 */
function wtai_attach_image_data_to_content( $content = '', $record_type = 'product', $record_id = 0 ) {
	if ( empty( $content ) ) {
		return $content;
	}

	// Get image ids from record id.
	if ( 'product' === $record_type ) {
		$image_ids = wtai_get_product_image( $record_id );
	} elseif ( 'category' === $record_type ) {
		$featured_image_id = get_term_meta( $record_id, 'thumbnail_id', true );

		if ( $featured_image_id ) {
			$image_ids = array( $featured_image_id );
		}
	}

	$relevant_image_ids = $image_ids ? $image_ids : array();

	$image_urls = wtai_get_image_urls_from_content( $content );

	foreach ( $image_urls as $image_url ) {
		$image_data = wtai_get_image_data_from_url( $image_url, 'full', $relevant_image_ids );

		if ( $image_data ) {
			// Prepare the new attributes.
			$alt    = ! empty( $image_data['alt'] ) ? esc_attr( $image_data['alt'] ) : '';
			$srcset = ! empty( $image_data['srcset'] ) ? esc_attr( $image_data['srcset'] ) : '';

			// Simple pattern to match the entire img tag with the specific src.
			$pattern = '/<img[^>]+src=["\']' . preg_quote( $image_url, '/' ) . '["\'][^>]*>/i';

			// Build replacement with only src, alt, and srcset.
			if ( 'category' === $record_type ) {
				$replacement = '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $alt ) . '">';
			} else {
				$replacement = '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $alt ) . '" srcset="' . esc_attr( $srcset ) . '">';
			}

			$content = preg_replace( $pattern, $replacement, $content );
		}
	}

	// Remove data-mce-src attribute from the content.
	$content = preg_replace( '/data-mce-src=["\'][^"\']*["\']/i', '', $content );

	return $content;
}

/**
 * Check if text ends with any type of ellipsis.
 *
 * @param string $text The text to check.
 * @return bool True if text ends with ellipsis, false otherwise.
 */
function wtai_ends_with_ellipsis( $text ) {
	$patterns = array(
		'/\.{3,}$/',          // Three or more dots at end.
		'/&hellip;$/',        // HTML entity at end.
		'/\x{2026}$/u',       // Unicode ellipsis at end.
		'/\x{22EF}$/u',       // Unicode horizontal ellipsis at end.
		'/\x{FE19}$/u',       // Unicode presentation form for vertical ellipsis at end.
	);

	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, $text ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Get bulk user preference.
 */
function wtai_get_product_research_user_preference() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}

	$default_setting = apply_filters( 'wtai_global_settings', 'wtai_enable_product_research' );

	$wtai_enable_product_research = wtai_get_user_meta( $user_id, 'wtai_enable_product_research', true );
	if ( ! $wtai_enable_product_research ) {
		$wtai_enable_product_research = $default_setting;

		wtai_update_user_meta( $user_id, 'wtai_enable_product_research', $wtai_enable_product_research );
	}

	return $wtai_enable_product_research;
}

/**
 * Set bulk user preference.
 *
 * @param string $product_research_value The product research value.
 * @return bool True if the product research value is set, false otherwise.
 */
function wtai_set_product_research_user_preference( $product_research_value = 'yes' ) {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}

	if ( '' === $product_research_value ) {
		$product_research_value = 'yes';
	}

	wtai_update_user_meta( $user_id, 'wtai_enable_product_research', $product_research_value );
}

/**
 * Get product research html.
 */
function wtai_get_product_research_html() {
	$product_research_value = wtai_get_product_research_user_preference();

	$checked = '';
	if ( 'yes' === $product_research_value ) {
		$checked = ' checked ';
	}

	$img_src = WTAI_DIR_URL . 'assets/images/product-research.png';

	$html  = '';
	$html .= '<ul class="wtai-product-research-enabled-ul" data-is-checked="' . $is_checked . '" >
				<li>
					<input type="checkbox"  id="wtai-product-research-enabled-single" class="wtai-attr-checkboxes wtai-post-data wtai-product-research-enabled-single" data-postfield="wtai-product-research-enabled-single" data-apiname="wtai-product-research-enabled-single" value="1" ' . esc_attr( $checked ) . ' />
					<div class="wtai-info-icon-image" ><img src="' . $img_src . '" alt="" /></div>
					<div class="wtai-alt-text rel wtai-details">' . __( 'Product research', 'writetext-ai' ) . ' <span class="wtai-product-attribute-sub-text" >' . __( '(AI-powered research to improve writing accuracy)', 'writetext-ai' ) . '</span></div>
				</li>
			</ul>';

	return $html;
}

/**
 * Get template fields with image.
 *
 * @return array
 */
function wtai_get_template_fields_with_image() {
	$template_fields = array(
		'product_description',
		'product_excerpt',
		'category_description',
	);

	return $template_fields;
}

/**
 * Check if user is on free trial.
 *
 * @return bool True if user is on free trial, false otherwise.
 */
function wtai_is_free_trial() {
	$is_free_trial = false;

	$account_details = wtai_get_account_credit_details( false, 'wtai_is_free_trial' );
	$membership_type = $account_details['membership_type'];

	if ( 'FreeTrial' === $membership_type ) {
		$is_free_trial = true;
	}

	return $is_free_trial;
}

/**
 * Get tier banner html.
 *
 * @param string $account_credit_details Account credit details.
 */
function wtai_get_tier_banner_html( $account_credit_details = array() ) {
	if ( ! $account_credit_details ) {
		$account_credit_details = wtai_get_account_credit_details( false, 'wtai_get_tier_banner_html' );
	}

	$output = array();

	$membership_type = $account_credit_details['membership_type'];
	$banner_type     = '';
	if ( 'FreeTrial' === $membership_type ) {
		$has_pro_access        = $account_credit_details['has_pro_access'];
		$unlocked_free_trial   = $account_credit_details['unlocked_free_trial'];
		$no_credits_free_trial = $account_credit_details['no_credits_free_trial'];

		// Credit counts vars.
		$generation_limit_vars = wtai_get_generation_limit_vars( array(), array() );
		$complimentary_credits = $generation_limit_vars['freeTrialCredits'];
		$free_trial_days       = $generation_limit_vars['freeTrialDays'];

		if ( $no_credits_free_trial ) {
			$banner_type = 'free-trial-no-credits';
		} elseif ( $has_pro_access && $unlocked_free_trial ) {
			$banner_type = 'free-trial-pro-access';
		} elseif ( ! $has_pro_access ) {
			$banner_type = 'free-trial-no-pro-access';
		}
	} elseif ( 'Starter' === $membership_type ) {
		$unlocked_premium = $account_credit_details['unlocked_premium'];
		if ( $unlocked_premium ) {
			$banner_type = 'starter-unlocked';
		}
	} elseif ( 'Professional' === $membership_type ) {
		$unlocked_professional = $account_credit_details['unlocked_professional'];
		if ( $unlocked_professional ) {
			$banner_type = 'professional-unlocked';
		}
	} elseif ( 'Enterprise' === $membership_type ) {
		$unlocked_enterprise = $account_credit_details['unlocked_enterprise'];
		if ( $unlocked_enterprise ) {
			$banner_type = 'enterprise-unlocked';
		}
	}

	$banner_html = '';
	if ( '' !== $banner_type ) {
		ob_start();
		require WTAI_ABSPATH . 'templates/admin/v2-banners/' . $banner_type . '.php';
		$banner_html = ob_get_clean();
	}

	$output = array(
		'banner_type' => $banner_type,
		'banner_html' => $banner_html,
	);

	return $output;
}

/**
 * Get template option list.
 *
 * @param string $record_type Record Type.
 */
function wtai_get_template_option_list( $record_type = 'product' ) {
	$field_templates            = wtai_get_field_api_templates();
	$field_types_with_templates = wtai_get_all_field_types_with_templates();
	if ( 'category' === $record_type ) {
		$fields_text_types = apply_filters( 'wtai_category_fields', array() );
	} else {
		$fields_text_types = apply_filters( 'wtai_fields', array() );
	}

	$option_list_array = array();

	foreach ( $fields_text_types as $field_text_type_id => $field_text_type_name ) {
		$template_key = $field_text_type_id;
		if ( 'page_title' === $field_text_type_id && 'category' === $record_type ) {
			$template_key = 'category_page_title';
		}

		if ( in_array( $template_key, $field_types_with_templates, true ) ) {
			$field_template_options = $field_templates[ $template_key ];

			if ( $field_template_options && is_array( $field_template_options ) ) {
				$option_list = '<option value="0" >' . wp_kses_post( __( 'No template', 'writetext-ai' ) ) . '</option>';

				$field_template_option_selections = $field_template_options['selections'];
				foreach ( $field_template_option_selections as $field_template_option ) {
					$field_template_option_id           = $field_template_option['id'];
					$field_template_option_name         = $field_template_option['name'];
					$field_template_option_name_trimmed = wp_html_excerpt( $field_template_option_name, 50, '...' );

					$field_title = $field_template_option_name !== $field_template_option_name_trimmed ? esc_attr( $field_template_option_name ) : '';

					$option_list .= '<option value="' . esc_attr( $field_template_option_id ) . '" ';
					$option_list .= ' title="' . $field_title . '" >' . wp_kses_post( $field_template_option_name_trimmed ) . '&nbsp;</option>';
				}

				$option_list_array[ $template_key ] = $option_list;
			} else {
				$option_list_array[ $template_key ] = '<option value="0" >' . wp_kses_post( __( 'No template', 'writetext-ai' ) ) . '</option>';
			}
		}
	}

	return $option_list_array;
}

/**
 * Check if a string contains Markdown or newlines,
 * but return false if HTML tags are present.
 *
 * @param string $string_content String Content.
 * @return bool
 */
function wtai_has_markdown_or_newline_without_html( $string_content = '' ) {
	if ( ! $string_content ) {
		return false;
	}

	$has_html = preg_match( '/<[^>]+>/', $string_content );
	$patterns = array(
		'/\r|\n/', // <-- THIS catches any \n, \r, \n\n, etc.
		'/^\s{0,3}#{1,6}\s/m',
		'/(\*\*|__)(?=.*?\1).+?\1/s',
		'/(\*|_)(?=.*?\1).+?\1/s',
		'/`{1,3}.+?`{1,3}/s',
		'/!\[[^\]]*\]\([^)]+\)/',
		'/\[[^\]]+\]\([^)]+\)/',
		'/^-{3,}$/m',
		'/^>\s?/m',
		'/^(\*|-|\+)\s/m',
		'/^[0-9]+\.\s/m',
	);
	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, $string_content ) ) {
			if ( $has_html ) {
				return false;
			}
			return true;
		}
	}
	return false;
}

/**
 * Process rendered text.
 *
 * @param string $string_content String Content.
 * @param string $field_type Field Type.
 * @param int    $template_id Template ID.
 * @return bool
 */
function wtai_render_template_text( $string_content = '', $field_type = '', $template_id = 0 ) {
	// Trim newlines, spaces, and non-breaking spaces from the end.
	$string_content = wtai_remove_trailing_new_lines( $string_content );

	// Check if there are markdowns or newlines etc.
	if ( 'category_description' === $field_type || 'product_description' === $field_type || 'product_excerpt' === $field_type ) {
		if ( wtai_has_markdown_or_newline_without_html( $string_content ) || ! $template_id ) {
			$string_content = wpautop( nl2br( $string_content ) );
		} else {
			$string_content = wtai_render_content_shortcodes( $string_content );
			$string_content = wp_kses_post( $string_content );
		}
	} else {
		$string_content = nl2br( $string_content );
	}

	$string_content = wtai_remove_trailing_new_lines( $string_content );

	return $string_content;
}

/**
 * Get template block ids.
 *
 * @return array
 */
function wtai_get_template_block_ids() {
	$block_ids = get_option( 'wtai_template_block_ids', array() );

	return $block_ids;
}

/**
 * Save template block ids.
 *
 * @param string $block_id Block ID.
 */
function wtai_save_template_block_ids( $block_id = '' ) {
	if ( ! $block_id ) {
		return;
	}

	$block_ids = wtai_get_template_block_ids();

	if ( ! $block_ids ) {
		$block_ids = array();
	}

	if ( ! in_array( $block_id, $block_ids, true ) ) {
		$block_ids[] = $block_id;

		$block_ids = array_unique( $block_ids );
		$block_ids = array_values( $block_ids );

		update_option( 'wtai_template_block_ids', $block_ids );
	}
}


/**
 * Extract meta data from content sections.
 *
 * @param string $content_html String Content.
 * @param string $field_type Field Type.
 * @return array
 */
function wtai_extract_meta_data_blocks( $content_html = '', $field_type = '' ) {
	if ( ! $content_html ) {
		return array();
	}

	$meta_data_array = array();

	// Suppress warnings from malformatted HTML.
	libxml_use_internal_errors( true );

	$document = new DOMDocument();

	// Ensure UTF-8 encoding.
	$content_html = mb_convert_encoding( $content_html, 'HTML-ENTITIES', 'UTF-8' );

	$document->loadHTML( '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $content_html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );

	$xpath = new DOMXPath( $document );

	// Query for <div> or <section> with data-wtai-block-id.
	$nodes = $xpath->query( '//*[self::div or self::section][@data-wtai-block-id]' );

	if ( $nodes instanceof DOMNodeList ) {
		foreach ( $nodes as $node ) {
			$block_id_raw = $node->getAttribute( 'data-wtai-block-id' );
			$block_id     = sanitize_key( $block_id_raw );

			// Prefix only if not containing "wtai_" and $field_type is not empty to follow WP coding standard for meta keys.
			if ( stripos( $block_id, 'wtai_' ) === false ) {
				if ( ! empty( $field_type ) ) {
					$field_type_sanitized = sanitize_key( $field_type );

					if ( 'product_excerpt' === $field_type_sanitized ) {
						$field_type_sanitized = 'excerpt';
					}

					$block_id = 'wtai_' . $field_type_sanitized . '_' . $block_id;
				} else {
					$block_id = 'wtai_' . $block_id;
				}
			}

			// Get inner HTML.
			$inner_html = '';

			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			foreach ( $node->childNodes as $child ) {
				$inner_html .= $document->saveHTML( $child );
			}

			$meta_data_array[ $block_id ] = trim( $inner_html );

			// --- If block_id contains "image", extract <img> and <figcaption> ---
			if ( stripos( $block_id, 'image' ) !== false ) {
				// Create a DOM fragment from inner HTML for isolated parsing.
				$fragment = new DOMDocument();
				libxml_use_internal_errors( true );
				$fragment->loadHTML(
					'<meta http-equiv="Content-Type" content="text/html; charset=utf-8"><div>' . $inner_html . '</div>',
					LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
				);

				$fragment_xpath = new DOMXPath( $fragment );

				// Extract <img> src.
				$img = $fragment_xpath->query( './/img' );
				if ( $img instanceof DOMNodeList && $img->length > 0 ) {
					$img_src = $img->item( 0 )->getAttribute( 'src' );
					// Save under consistent key.
					$meta_data_array[ $block_id . '_url' ] = esc_url_raw( $img_src );
				}

				// Extract element with class "wtai-img-caption" for the caption.
				$caption_node = $fragment_xpath->query( '//*[contains(concat(" ", normalize-space(@class), " "), " wtai-img-caption ")]' );
				if ( $caption_node instanceof DOMNodeList && $caption_node->length > 0 ) {
					$caption_html = '';

					// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
					foreach ( $caption_node->item( 0 )->childNodes as $child ) {
						$caption_html .= $fragment->saveHTML( $child );
					}
					// Save under consistent key.
					$meta_data_array[ $block_id . '_caption' ] = trim( $caption_html );
				}

				libxml_clear_errors();
			}
		}
	}

	libxml_clear_errors();

	return $meta_data_array;
}

/**
 * Check if a multilingual plugin is active.
 *
 * @return bool
 */
function wtai_is_multilingual_plugin_active() {
	$is_multilingual_plugin_active = false;
	if ( function_exists( 'pll_the_languages' ) || function_exists( 'icl_get_languages' ) ) {
		$is_multilingual_plugin_active = true;
	}

	return $is_multilingual_plugin_active;
}

/**
 * Get random products from a category.
 *
 * @param int $category_id Category ID.
 * @param int $limit Limit.
 * @param int $max_name_length Max name length.
 * @return array
 */
function wtai_get_random_category_product_names( $category_id = 0, $limit = 100, $max_name_length = 0 ) {
	$product_names = array();

	if ( $category_id ) {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'orderby'        => 'rand',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $category_id,
				),
			),
		);

		$products = new WP_Query( $args );

		foreach ( $products->posts as $product ) {
			$product_title = $product->post_title;

			if ( $max_name_length > 0 ) {
				$product_title = substr( $product_title, 0, $max_name_length );
			}

			$product_names[] = $product_title;
		}
	}

	return $product_names;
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
		if ( '' !== trim( $custom_field_value ) ) {
			$product_custom_fields_data[ $custom_field ] = $custom_field_value;
		}
	}

	return $product_custom_fields_data;
}

/**
 * Cleanup memory after ajax.
 */
function wtai_cleanup_memory_after_ajax() {
	// Clear any large variables.
	if ( function_exists( 'gc_collect_cycles' ) ) {
		gc_collect_cycles();
	}

	do_action( 'wtai_cleanup_memory_after_ajax' );
}

/**
 * Record single generate request id.
 *
 * @param string $request_id Request ID.
 * @param int    $record_id Record ID.
 * @param string $record_type Record Type.
 */
function wtai_record_single_generate_request_id( $request_id = '', $record_id = 0, $record_type = 'product' ) {
	if ( ! $request_id || ! $record_id || ! $record_type ) {
		return;
	}

	update_option( 'wtai_single_generate_request_id_' . $record_type . '_' . $record_id, $request_id );
}

/**
 * Get single generate request id.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record Type.
 *
 * @return string
 */
function wtai_get_single_generate_request_id( $record_id = 0, $record_type = 'product' ) {
	if ( ! $record_id ) {
		return '';
	}

	return get_option( 'wtai_single_generate_request_id_' . $record_type . '_' . $record_id );
}

/**
 * Delete single generate request id.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record Type.
 */
function wtai_delete_single_generate_request_id( $record_id = 0, $record_type = 'product' ) {
	delete_option( 'wtai_single_generate_request_id_' . $record_type . '_' . $record_id );
}

/**
 * Send cron ping time to API.
 *
 * @param bool $force_default_time Force default time.
 *
 * @return string
 */
function wtai_send_cron_ping_time_to_api( $force_default_time = false ) {
	if ( $force_default_time ) {
		$auto_transfer_time = '00:00';

		update_option( 'wtai_auto_transfer_time', $auto_transfer_time );
	} else {
		$auto_transfer_time = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_time' );
	}

	$auto_transfer_time .= ':00';

	// Convert the time string to a timestamp in the site's local timezone.
	$site_timestamp = strtotime( $auto_transfer_time );

	// Get the site's timezone offset in seconds.
	$timezone_offset = get_option( 'gmt_offset' ) * 3600;

	// Adjust the timestamp to UTC by subtracting the timezone offset.
	$utc_timestamp = $site_timestamp - $timezone_offset;

	// Format the UTC timestamp to a readable date/time (in UTC).
	$utc_time = gmdate( 'H:i', $utc_timestamp );

	$auto_transfer_time = apply_filters( 'wtai_set_cron_ping_time', $utc_time );

	return $auto_transfer_time;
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
 * Get language code from locale in WPML.
 *
 * @param string $locale The locale (e.g., 'en_US', 'fr_FR', 'de_DE').
 * @return string|false Language code (e.g., 'en', 'fr', 'de') or false if not found.
 */
function wtai_get_wpml_language_code_from_locale( $locale ) {
	if ( ! function_exists( 'icl_get_languages' ) ) {
		return false;
	}

	$locale = str_replace( '-', '_', $locale );

	// Get all active languages.
	$languages = apply_filters( 'wpml_active_languages', null );

	if ( ! is_array( $languages ) ) {
		return false;
	}

	$language_code = '';

	// Search through languages to find matching locale.
	foreach ( $languages as $lang_code => $language_data ) {
		if ( isset( $language_data['default_locale'] ) && $language_data['default_locale'] === $locale ) {
			$language_code = $language_data['language_code'];
			break;
		}
	}

	if ( ! $language_code ) {
		// Lets try to check locale without country code.
		$locale       = str_replace( '-', '_', $locale );
		$locale_array = explode( '_', $locale );
		$locale       = $locale_array[0];
		foreach ( $languages as $lang_code => $language_data ) {
			if ( isset( $language_data['default_locale'] ) && $language_data['default_locale'] === $locale ) {
				$language_code = $language_data['language_code'];
				break;
			}
		}
	}

	return $language_code;
}

/**
 * Get Polylang language code from locale.
 *
 * @param string $locale The locale (e.g., 'nb_NO', 'en_US', 'fr_FR').
 * @return string|false Language code (e.g., 'nb', 'en', 'fr') or false if not found.
 */
function wtai_get_polylang_language_code_from_locale( $locale ) {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return false;
	}

	$locale = str_replace( '-', '_', $locale );

	// Get all languages with full details.
	$languages = pll_languages_list( array( 'fields' => array() ) );

	if ( ! is_array( $languages ) ) {
		return false;
	}

	$language_code = '';

	// Search through languages to find matching locale.
	foreach ( $languages as $language ) {
		if ( isset( $language->locale ) && $language->locale === $locale ) {
			$language_code = $language->slug;
			break;
		}
	}

	if ( ! $language_code ) {
		// Lets try to check locale without country code.
		$locale       = str_replace( '-', '_', $locale );
		$locale_array = explode( '_', $locale );
		$locale       = $locale_array[0];
		foreach ( $languages as $language ) {
			if ( isset( $language->locale ) && $language->locale === $locale ) {
				$language_code = $language->slug;
				break;
			}
		}
	}

	return $language_code;
}


/**
 * Get language code from locale.
 *
 * @param string $locale The locale (e.g., 'nb_NO', 'en_US', 'fr_FR').
 * @return string|false Language code (e.g., 'nb', 'en', 'fr') or false if not found.
 */
function wtai_get_language_code_from_locale( $locale = '' ) {
	if ( ! $locale ) {
		return '';
	}

	$lang_code = '';
	if ( wtai_is_multilingual_plugin_active() ) {
		if ( function_exists( 'pll_the_languages' ) ) {
			$lang_code = wtai_get_polylang_language_code_from_locale( $locale );
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$lang_code = wtai_get_wpml_language_code_from_locale( $locale );
		}
	} else {
		$locale = str_replace( '_', '-', $locale );

		$locale_array = explode( '-', $locale );

		$lang_code = $locale_array[0];
	}

	return $lang_code;
}

/**
 * Check if grid visited for the first time.
 *
 * @return bool
 */
function wtai_is_grid_visited_for_the_first_time() {
	$is_grid_visited = get_option( 'wtai_is_grid_visited_for_the_first_time', '' );
	if ( 'yes' !== $is_grid_visited ) {
		return true;
	}
	return false;
}

/**
 * Get first visit notice HTML.
 */
function wtai_get_first_visit_notice_html() {
	ob_start();
	require WTAI_ABSPATH . 'templates/admin/first-visit-notice.php';
	return ob_get_clean();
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
 */
function wtai_bulk_transfer_completed_products( $record_ids = array(), $user_id = 0, $batch_no = 0, $skipped_ids = array(), $queue_number = 0, $transfer_status = 'running' ) {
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

/**
 * Remove users bulk transfer requests.
 *
 * @param int $user_id The user id.
 * @return array The current requests.
 */
function wtai_remove_bulk_transfer_request_per_user( $user_id = 0 ) {
	if ( ! $user_id ) {
		$current_user_id = get_current_user_id();
	} else {
		$current_user_id = $user_id;
	}

	$request_key = 'wtai_bulk_generate_transfers_v2_' . $current_user_id;

	// Delete from cache first to force fresh retrieval.
	wp_cache_delete( $request_key, 'options' );

	delete_option( $request_key );

	// Delete from cache first to force fresh retrieval.
	wp_cache_delete( $request_key, 'options' );

	return $current_requests;
}

/**
 * Get users bulk transfer requests.
 *
 * @param int $user_id The user id.
 * @return array The current requests.
 */
function wtai_get_bulk_transfer_request_per_user( $user_id = 0 ) {
	if ( ! $user_id ) {
		$current_user_id = get_current_user_id();
	} else {
		$current_user_id = $user_id;
	}

	$request_key = 'wtai_bulk_generate_transfers_v2_' . $current_user_id;

	// Check if Redis is available.
	if ( class_exists( 'Redis' ) && isset( $wp_object_cache->redis ) ) {
		// Method 1: Use WordPress cache delete.
		wp_cache_delete( $request_key, 'options' );

		// Method 2: Direct Redis key deletion (if needed).
		$cache_key = $wp_object_cache->build_key( $request_key, 'options' );
		$wp_object_cache->redis->del( $cache_key );
	} else {
		// Fallback to standard WordPress cache.
		wp_cache_delete( $request_key, 'options' );
	}

	// We want to get the request data from the database to bypass the cache.

	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$request_data = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $request_key ) );

	// Maybe unserialize the request data.
	$request_data = $request_data ? maybe_unserialize( $request_data ) : array();

	return $request_data;
}

/**
 * Check if development environment.
 *
 * @return bool
 */
function wtai_is_development_environment() {
	$is_development_environment = false;

	// Check if API host has -dev or -staging in it.
	if ( strpos( WTAI_API_HOST, '-dev' ) !== false || strpos( WTAI_API_HOST, '-staging' ) !== false ) {
		$is_development_environment = true;
	}

	return $is_development_environment;
}

/**
 * Get REST ping status.
 *
 * @return string
 */
function wtai_rest_ping_status() {
	$ping_api_results = apply_filters( 'wtai_check_api_rest_ping', array() );

	$ping_success = false;
	$ip_whitelist = array();
	if ( 200 === intval( $ping_api_results['http_header'] ) ) {
		$ping_api_result_data = json_decode( $ping_api_results['result'], true );

		if ( false === boolval( $ping_api_result_data['success'] ) ) {
			$ip_whitelist = $ping_api_result_data['ipWhiteList'];

			$ping_success = false;
		} else {
			$ping_success = true;
		}
	} else {
		$ping_success = false;
	}

	$store_id = wtai_get_store_id();
	// Check if store id contains .test in it.
	if ( strpos( $store_id, '.test' ) !== false ) {
		$ping_success = true;
	}

	$ping_results = array(
		'success'      => $ping_success,
		'ip_whitelist' => $ip_whitelist,
	);

	return $ping_results;
}

/**
 * Get REST ping error message.
 *
 * @param array $ip_whitelist IP whitelist.
 * @return string
 */
function wtai_get_rest_ping_error_message( $ip_whitelist = array() ) {
	$message_token  = '<div class="wtai-rest-ping-error-notice">';
	$message_token .= '<p>' . __( "We're having trouble connecting to your webshop right now.", 'writetext-ai' ) . '</p>';
	$message_token .= '<p>';
	$message_token .= __( 'Check if a plugin, firewall, or security tool has disabled the WordPress REST API.', 'writetext-ai' ) . '<br>';
	$message_token .= __( 'Contact your hosting provider, and verify if IP restrictions are enabled. If needed, whitelist the following:', 'writetext-ai' );
	$message_token .= '</p>';
	$message_token .= '<ul>';

	if ( $ip_whitelist ) {
		/* translators: %s: IP whitelist */
		$message_token .= '<li>' . sprintf( __( 'WriteText.ai IPs: %s', 'writetext-ai' ), implode( ', ', $ip_whitelist ) ) . '</li>';
	}

	$message_token .= '<li>' . __( 'User agent containing the word "WriteTextAI"', 'writetext-ai' ) . '</li>';
	$message_token .= '</ul>';

	$message_token .= '</div>';

	return $message_token;
}

/**
 * Get current REST token.
 *
 * @return int
 */
function wtai_get_rest_current_token_id() {
	$rest_api_key_id = get_option( 'wtai_rest_api_key_id', 0 );

	if ( 0 === intval( $rest_api_key_id ) ) {
		return 0;
	}

	// Verify if the key id is valid and exists in the database.
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rest_api_key_found = $wpdb->get_var( $wpdb->prepare( "SELECT key_id FROM {$wpdb->prefix}woocommerce_api_keys WHERE key_id = %s", $rest_api_key_id ) );

	if ( 0 === intval( $rest_api_key_found ) ) {
		return 0;
	}

	return $rest_api_key_id;
}

/**
 * Get current language locale.
 *
 * @return string
 */
function wtai_get_current_language_locale() {
	$locale = '';

	// Check Polylang first.
	if ( function_exists( 'pll_current_language' ) ) {
		$locale = pll_current_language( 'locale' );
		if ( ! $locale ) {
			$locale = pll_default_language( 'locale' );
		}
	} elseif ( function_exists( 'icl_get_languages' ) ) {
		$current_lang = apply_filters( 'wpml_current_language', null );
		if ( $current_lang ) {
			$active_languages = apply_filters( 'wpml_active_languages', null );
			if ( isset( $active_languages[ $current_lang ]['default_locale'] ) ) {
				$locale = $active_languages[ $current_lang ]['default_locale'];
			}
		}
	}

	// Fallback to WordPress default locale.
	if ( ! $locale ) {
		$locale = get_locale();
	}

	return $locale;
}

/**
 * Check if image should be skipped.
 *
 * @param string $image_url Image URL.
 * @return bool
 */
function wtai_should_image_be_skipped( $image_url = '' ) {
	$image_extension = '';

	if ( $image_url ) {
		$image_extension = pathinfo( $image_url, PATHINFO_EXTENSION );
		$image_extension = strtolower( $image_extension );
	}

	$skipped_image_extensions = array( 'avif' );

	$skip_image = false;

	if ( in_array( $image_extension, $skipped_image_extensions, true ) ) {
		$skip_image = true;
	}

	return $skip_image;
}