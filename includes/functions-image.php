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
			$thumbnail_id = $product->get_image_id();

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
			}

			// Get gallery image IDs.
			$gallery_image_ids = $product->get_gallery_image_ids();

			if ( ! empty( $gallery_image_ids ) ) {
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
