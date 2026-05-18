<?php
/**
 * Helper function for WTAI templates
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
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
 * Get template option list.
 *
 * @param string $record_type Record Type.
 * @param bool   $display_all_option Display all option.
 * @param string $selected_option Selected option.
 * @param string $selected_field_type Selected field type.
 * @param string $no_template_option_value No template option value.
 */
function wtai_get_template_option_list( $record_type = 'product', $display_all_option = false, $selected_option = '', $selected_field_type = '', $no_template_option_value = '0' ) {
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
				$selected_no_template_flag = '';
				if ( $selected_option && $no_template_option_value === $selected_option && $selected_field_type === $template_key ) {
					$selected_no_template_flag = 'selected';
				}

				$option_list = '<option value="' . esc_attr( $no_template_option_value ) . '" ' . esc_attr( $selected_no_template_flag ) . ' >' . wp_kses_post( __( 'No template', 'writetext-ai' ) ) . '</option>';

				if ( $display_all_option ) {

					$selected_all_flag = '';
					if ( $selected_option && 'all' === $selected_option ) {
						$selected_all_flag = 'selected';
					}

					$option_list .= '<option value="all" ' . esc_attr( $selected_all_flag ) . ' >' . wp_kses_post( __( 'All', 'writetext-ai' ) ) . '</option>';
				}

				$field_template_option_selections = $field_template_options['selections'];
				foreach ( $field_template_option_selections as $field_template_option ) {
					$field_template_option_id           = $field_template_option['id'];
					$field_template_option_name         = $field_template_option['name'];
					$field_template_option_name_trimmed = wp_html_excerpt( $field_template_option_name, 50, '...' );

					$selected_flag = '';
					if ( $selected_option && $field_template_option_id === $selected_option ) {
						$selected_flag = 'selected';
					}

					$template_has_image = false;

					$field_title = $field_template_option_name !== $field_template_option_name_trimmed ? esc_attr( $field_template_option_name ) : '';

					$option_list .= '<option value="' . esc_attr( $field_template_option_id ) . '" ' . esc_attr( $selected_flag ) . ' ';
					$option_list .= ' title="' . $field_title . '" >' . wp_kses_post( $field_template_option_name_trimmed ) . '&nbsp;</option>';
				}

				$option_list_array[ $template_key ] = $option_list;
			} else {
				$option_list_array[ $template_key ] = '<option value="' . esc_attr( $no_template_option_value ) . '" >' . wp_kses_post( __( 'No template', 'writetext-ai' ) ) . '</option>';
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
 * Add display: block to img elements that have margin-left: auto and margin-right: auto
 * so that horizontal centering works (margin auto only works on block-level elements).
 *
 * @param string $content HTML content.
 * @return string
 */
function wtai_ensure_centered_images_display_block( $content ) {
	if ( empty( $content ) || strpos( $content, '<img' ) === false ) {
		return $content;
	}
	return preg_replace_callback(
		'/<img\s([^>]*?)>/is',
		function ( $matches ) {
			$attrs = $matches[1];
			if ( ! preg_match( '/style\s*=\s*["\']([^"\']*)["\']/i', $attrs, $style_m ) ) {
				return $matches[0];
			}
			$style             = $style_m[1];
			$has_ml            = preg_match( '/margin-left\s*:\s*auto/i', $style );
			$has_mr            = preg_match( '/margin-right\s*:\s*auto/i', $style );
			$has_display_block = preg_match( '/display\s*:\s*block/i', $style );
			if ( $has_ml && $has_mr && ! $has_display_block ) {
				$new_style = trim( $style ) . '; display: block';
				$attrs     = preg_replace( '/style\s*=\s*["\'][^"\']*["\']/i', 'style="' . esc_attr( $new_style ) . '"', $attrs );
				return '<img ' . $attrs . '>';
			}
			return $matches[0];
		},
		$content
	);
}

/**
 * Function to preserve script and style tags in wpautop.
 *
 * @param string $html HTML.
 * @return string
 */
function wtai_wpautop_preserve_script_style( $html ) {
	if ( '' === trim( (string) $html ) ) {
		return $html;
	}

	$preserved = array();
	$html      = preg_replace_callback(
		'#<(script|style)\b[^>]*>[\s\S]*?</\1>#i',
		function ( $m ) use ( &$preserved ) {
			$key               = '%%WTAI_PRESERVE_' . count( $preserved ) . '%%';
			$preserved[ $key ] = $m[0];
			return $key;
		},
		$html
	);

	// No nl2br here.
	$html = wpautop( $html );
	if ( ! empty( $preserved ) ) {
		$html = strtr( $html, $preserved );
	}

	return $html;
}

/**
 * Preserve and escape literal tags.
 *
 * @param string $html HTML.
 * @return string
 */
function wtai_preserve_and_escape_literal_tags( $html ) {
	if ( '' === trim( (string) $html ) ) {
		return $html;
	}

	$preserved     = array();
	$store_literal = function ( $raw ) use ( &$preserved ) {
		$key               = '%%WTAI_LITERAL_' . count( $preserved ) . '%%';
		$preserved[ $key ] = $raw;
		return $key;
	};

	// 1) Preserve block tags.
	$html = preg_replace_callback(
		'#<(script|style)\b[^>]*>[\s\S]*?</\1>#i',
		function ( $m ) use ( $store_literal ) {
			return $store_literal( $m[0] );
		},
		$html
	);

	// 2) Preserve self/void tags (single tags).
	$html = preg_replace_callback(
		'#<(meta|link|base)\b[^>]*?/?>#i',
		function ( $m ) use ( $store_literal ) {
			return $store_literal( $m[0] );
		},
		$html
	);

	// 3) Run your normal formatter.
	$html = wpautop( $html ); // avoid pre-nl2br if possible
	// 4) Restore as literal text (escaped, non-executable).
	foreach ( $preserved as $key => $raw ) {
		$literal = '<pre class="wtai-literal-tag"><code>' . esc_html( $raw ) . '</code></pre>';
		$html    = str_replace( $key, $literal, $html );
	}

	return $html;
}

/**
 * Restore raw HTML tags from WriteText literal wrapper.
 *
 * Converts:
 * <pre class="wtai-literal-tag"><code>&lt;script&gt;...&lt;/script&gt;</code></pre>
 * back to:
 * <script>...</script>
 *
 * @param string $html Input HTML.
 * @return string
 */
function wtai_restore_literal_enclosure( $html ) {
	if ( ! is_string( $html ) || '' === trim( $html ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#<pre\b[^>]*class=(["\'])(?=[^"\']*\bwtai-literal-tag\b)[^"\']*\1[^>]*>\s*<code\b[^>]*>([\s\S]*?)</code>\s*</pre>#i',
		function ( $m ) {
			$encoded = $m[2];
			// Decode entities that were added for safe literal display.
			$decoded = html_entity_decode( $encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			return $decoded;
		},
		$html
	);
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
			$string_content = wtai_wpautop_preserve_script_style( $string_content );
		} else {
			$string_content = wtai_render_content_shortcodes( $string_content );
		}

		// Ensure images with margin auto get display: block so centering works.
		$string_content = wtai_ensure_centered_images_display_block( $string_content );

		$string_content = wtai_preserve_and_escape_literal_tags( $string_content );
	} else {
		// Remove all script and style tags for meta tags.
		$string_content = preg_replace( '/<script[^>]*>.*?<\/script>/si', '', $string_content );
		$string_content = preg_replace( '/<style[^>]*>.*?<\/style>/si', '', $string_content );

		$string_content = wp_kses_post( $string_content );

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
 * Check if a template has an image.
 *
 * @param string $template_id Template ID.
 * @return bool
 */
function wtai_does_template_have_image( $template_id = 0 ) {
	if ( ! $template_id ) {
		return false;
	}

	$has_image     = false; // Temp script only while waiting for API to support this.
	$template_data = apply_filters( 'wtai_get_template_data', array(), $template_id );
	if ( is_array( $template_data ) && isset( $template_data['hasGeneratedImageBlocks'] ) && true === boolval( $template_data['hasGeneratedImageBlocks'] ) ) {
		$has_image = true;
	}

	return $has_image;
}
