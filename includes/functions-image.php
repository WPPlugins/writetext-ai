<?php
/**
 * Helper function for WTAI image
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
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
		$html .= wtai_render_generate_feedback(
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
											<input type="checkbox"  id="wtai-product-main-image" class="wtai-attr-checkboxes wtai-p-attr-checkboxes wtai-post-data" data-postfield="product-main-image_checked" data-apiname="product-main-image" value="1" ' . esc_attr( $checked ) . ' />
											<div class="wtai-alt-image" data-popimage="' . esc_url( $gallery_image_popup_url ) . '"><img src="' . esc_url( $gallery_image_data[0] ) . '" alt="' . esc_attr( $alt_text ) . '" /><span>' . __( 'View', 'writetext-ai' ) . '</span></div>
											<div class="wtai-alt-text rel wtai-details">' . __( 'Product image', 'writetext-ai' ) . ' <span class="wtai-featured-image-sub" >' . __( '(Analyze image to generate more relevant text)', 'writetext-ai' ) . '</span>
											</div>
										</li>
									</ul>';
	}

	return $html;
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

	if ( 'product' === $record_type ) {
		$product = wc_get_product( $record_id );
		if ( $product ) {
			// Get featured image ID.
			$thumbnail_id       = $product->get_image_id();
			$max_gallery_images = WTAI_MAX_PRODUCT_IMAGES_FOR_ALT_TEXT;

			if ( $thumbnail_id ) {
				// Get full size image URL.
				$featured_image_data   = wp_get_attachment_image_src( $thumbnail_id, $template_image_size );
				$featured_image_url    = $featured_image_data[0];
				$featured_image_width  = $featured_image_data[1];
				$featured_image_height = $featured_image_data[2];

				if ( $for_api ) {
					$thumbnail_id = strval( $thumbnail_id );
				}

				// Get image width and height.

				$featured_image_urls = array(
					'imageId'   => $thumbnail_id,
					'url'       => $featured_image_url,
					'imageSize' => $template_image_size,
					'width'     => $featured_image_width,
					'height'    => $featured_image_height,
				);

				$max_gallery_images = WTAI_MAX_PRODUCT_IMAGES_FOR_ALT_TEXT - 1;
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

/**
 * Get total image count (featured + gallery) for given product IDs.
 *
 * @param array $product_ids Array of product IDs.
 * @return array
 */
function wtai_get_product_image_total_count( $product_ids = array() ) {
	global $wpdb;

	$result = array();

	// Validate input.
	if ( empty( $product_ids ) || ! is_array( $product_ids ) ) {
		return $result;
	}

	// Sanitize product IDs (integers only).
	$product_ids = array_filter( array_map( 'absint', $product_ids ) );

	if ( empty( $product_ids ) ) {
		return $result;
	}

	// Prepare placeholders for IN clause.
	$placeholders = implode( ',', array_fill( 0, count( $product_ids ), '%d' ) );

	// Build SQL query.
	$sql = "
        SELECT
            p.ID AS product_id,
            (
                MAX(
                    CASE
                        WHEN pm.meta_key = '_thumbnail_id'
                            AND pm.meta_value IS NOT NULL
                            AND TRIM(pm.meta_value) <> ''
                            AND pm.meta_value <> '0'
                        THEN 1
                        ELSE 0
                    END
                )
                +
                MAX(
                    CASE
                        WHEN pm.meta_key = '_product_image_gallery'
                            AND pm.meta_value IS NOT NULL
                            AND TRIM(pm.meta_value) <> ''
                        THEN (CHAR_LENGTH(pm.meta_value) - CHAR_LENGTH(REPLACE(pm.meta_value, ',', '')) + 1)
                        ELSE 0
                    END
                )
            ) AS total_image_count
        FROM {$wpdb->posts} AS p
        LEFT JOIN {$wpdb->postmeta} AS pm
            ON pm.post_id = p.ID
            AND pm.meta_key IN ('_thumbnail_id', '_product_image_gallery')
        WHERE p.post_type = 'product'
            AND p.post_status NOT IN ('trash', 'auto-draft')
            AND p.ID IN ($placeholders)
        GROUP BY p.ID
        ORDER BY p.ID
    ";

	// Prepare query securely.
	$query = $wpdb->prepare( $sql, $product_ids ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

	$rows = $wpdb->get_results( $query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

	if ( empty( $rows ) ) {
		return $result;
	}

	// Format output.
	foreach ( $rows as $row ) {
		$product_id = (int) $row->product_id;

		$result[ $product_id ] = array(
			'total_image_count' => (int) $row->total_image_count,
		);
	}

	return $result;
}
