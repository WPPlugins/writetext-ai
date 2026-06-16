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
 * Get feedback template.
 *
 * @param string $column_key Custom class.
 * @param array  $generate_feedback_data Feedback data.
 */
function wtai_render_generate_feedback( $column_key = '', $generate_feedback_data = array() ) {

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
			$html .= wtai_render_generate_feedback(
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
				wtai_render_generate_feedback(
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
 * Get current user capability.
 *
 * @param string $type Capability type.
 */
function wtai_current_user_can( $type = '' ) {
	if ( is_super_admin() ) {
		return true; // Super admin has all capabilities.
	} else {
		return current_user_can( $type );
	}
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
 * Remove and sanitize current value rewrite and reference text strings.
 *
 * @param int  $html             HTML String.
 * @param bool $strip_shortcodes Whether to strip shortcodes or not.
 *
 * @return string Clean and sanitized string for AI.
 */
function wtai_clean_up_html_string( $html = '', $strip_shortcodes = false ) {
	if ( is_array( $html ) ) {
		return '';
	}

	if ( ! $html ) {
		return;
	}

	if ( $strip_shortcodes ) {
		$html = strip_shortcodes( $html );
		$html = preg_replace( '#\[[^\]]+\]#', '', $html );
	}

	$html = str_replace( '<!--more-->', '<p><a href="#"><span>(' . __( 'more...', 'writetext-ai' ) . ')</span></a></p>', $html );

	$html = wtai_render_content_shortcodes( $html );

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
			'data-proceed'             => array(),
		),
		'form'     => array(
			'method'          => array(),
			'novalidate'      => array(),
			'id'              => array(),
			'style'           => array(),
			'data-product-id' => array(),
			'data-image-id'   => array(),
			'data-image-ids'  => array(),
			'data-nonce'      => array(),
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
			'data-placeholder'    => array(),
			'data-allow_clear'    => array(),
			'data-return_id'      => array(),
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
			'selected'        => array(),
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
			'scope'           => array(),
		),
		'th'       => array(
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
			'scope'           => array(),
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
			'alt_text'             => __( 'Error encountered while uploading some images.', 'writetext-ai' ),
		);
	}

	return $field_type_labels;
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
 * Remove ending new lines and spaces at the end of a string.
 *
 * @param string $string_value String to clean.
 */
function wtai_remove_trailing_new_lines( $string_value ) {
	$string_value = rtrim( $string_value, " \t\n\r\0\x0B\xC2\xA0" );

	return $string_value;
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
 * Get submit review notice HTML.
 */
function wtai_get_submit_review_notice_html() {
	ob_start();
	require WTAI_ABSPATH . 'templates/admin/submit-review.php';
	return ob_get_clean();
}

/**
 * Render gallery shortcode.
 *
 * @param string $content The content to render.
 * @return string The rendered content.
 */
function wtai_render_content_shortcodes( $content = '' ) {
	if ( is_array( $content ) ) {
		return '';
	}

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
 * Get a list of all field types with templates.
 *
 * @param string $record_type Record type.
 *
 * @return array Templates.
 */
function wtai_get_field_types_with_templates_by_record_type( $record_type = 'product' ) {
	$templates_fields = array();
	if ( 'product' === $record_type ) {
		$templates_fields = array(
			'page_title'          => __( 'Meta title', 'writetext-ai' ),
			'product_description' => __( 'Product description', 'writetext-ai' ),
			'product_excerpt'     => __( 'Product short description', 'writetext-ai' ),
		);
	} elseif ( 'category' === $record_type ) {
		$templates_fields = array(
			'category_page_title'  => __( 'Meta title', 'writetext-ai' ),
			'category_description' => __( 'Category description', 'writetext-ai' ),
		);
	}

	return $templates_fields;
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
 * Get product research html.
 */
function wtai_get_product_research_html() {
	$product_research_value = wtai_get_product_research_user_preference();

	$checked = '';
	if ( 'yes' === $product_research_value ) {
		$checked = ' checked ';
	}

	$img_src = WTAI_DIR_URL . 'assets/images/product-research.png';
	if ( function_exists( 'wtai_is_wp_admin_modern' ) && wtai_is_wp_admin_modern() ) {
		$img_src = WTAI_DIR_URL . 'assets/images/wp_7_0/img_product research_7_0.svg';
	}

	$html  = '';
	$html .= '<ul class="wtai-product-research-enabled-ul" data-is-checked="' . $is_checked . '" >
				<li>
					<input type="checkbox"  id="wtai-product-research-enabled-single" class="wtai-attr-checkboxes wtai-p-attr-checkboxes wtai-post-data wtai-product-research-enabled-single" data-postfield="wtai-product-research-enabled-single" data-apiname="wtai-product-research-enabled-single" value="1" ' . esc_attr( $checked ) . ' />
					<div class="wtai-info-icon-image" ><img src="' . $img_src . '" alt="" /></div>
					<div class="wtai-alt-text rel wtai-details">' . __( 'Product research', 'writetext-ai' ) . ' <span class="wtai-product-attribute-sub-text" >' . __( '(AI-powered research to improve writing accuracy)', 'writetext-ai' ) . '</span></div>
				</li>
			</ul>';

	return $html;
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
 * Check if the current user has the given role.
 *
 * @param string $user_role_to_check The role to check.
 *
 * @return bool
 */
function wtai_has_user_role_access( $user_role_to_check = 'administrator' ) {
	if ( ! $user_role_to_check ) {
		return false;
	}

	// Check if current user is logged in.
	if ( ! is_user_logged_in() ) {
		return false;
	}

	// Check if current user has the given role.
	if ( in_array( $user_role_to_check, wp_get_current_user()->roles, true ) ) {
		return true;
	}

	return false;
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
 * Check if current user has viewer role access.
 *
 * @return bool
 */
function wtai_has_user_role_access_viewer() {
	if ( is_super_admin() ) {
		return false;
	}

	$has_viewer_access = false;
	if ( wtai_has_user_role_access( 'writetext_ai_viewer' ) || wtai_has_user_role_access( 'writetext_ai_reviewer' ) ) {
		$has_viewer_access = true;
	} else {
		// Check current user role if part of our supported roles.
		$supported_user_roles = wtai_get_supported_user_roles();

		// If current user role is not part of our supported roles, check if current user has view capability.
		if ( ! in_array( wp_get_current_user()->roles[0], $supported_user_roles, true ) ) {
			if ( wtai_current_user_can( 'writeai_view' ) ) {
				$has_viewer_access = true;
			}
		}
	}

	return $has_viewer_access;
}

/**
 * Check if current user has contributor role access.
 *
 * @return bool
 */
function wtai_has_user_role_access_contributor() {
	return wtai_has_user_role_access( 'writetext_ai_contributor' );
}

/**
 * Get cancelling text.
 *
 * @return string
 */
function wtai_get_cancelling_text() {
	$cancelling_text      = '<div class="wtai-cancelling-text-container">';
		$cancelling_text .= '<span class="wtai-cancelling-text">' . __( 'Cancelling pending items only...', 'writetext-ai' ) . '</span>';
		$cancelling_text .= '<span class="wtai-cancelling-sub-text">' . __( 'Items already in progress will continue.', 'writetext-ai' ) . '</span>';
	$cancelling_text     .= '</div>';

	return $cancelling_text;
}

/**
 * Get preparing for cancellation text.
 *
 * @return string
 */
function wtai_get_preparing_for_cancellation_text() {
	$cancelling_text      = '<div class="wtai-cancelling-text-container">';
		$cancelling_text .= '<span class="wtai-cancelling-text">' . __( 'Attempting to cancel bulk action…', 'writetext-ai' ) . '</span>';
		$cancelling_text .= '<span class="wtai-cancelling-sub-text">' . __( 'Pending items will be cancelled. Items already in progress will continue.', 'writetext-ai' ) . '</span>';
	$cancelling_text     .= '</div>';

	return $cancelling_text;
}

/**
 * Get queued bulk action text.
 *
 * @param string $bulk_action_type Bulk action type.
 *
 * @return string
 */
function wtai_get_queued_bulk_action_text( $bulk_action_type = '' ) {
	$queued_bulk_action_text = '';
	if ( 'generate' === $bulk_action_type ) {
		$queued_bulk_action_text = __( 'Queued for text generation', 'writetext-ai' );
	} elseif ( 'full_automation' === $bulk_action_type ) {
		$queued_bulk_action_text = __( 'Queued for full automation', 'writetext-ai' );
	} elseif ( 'keyword_analysis' === $bulk_action_type ) {
		$queued_bulk_action_text = __( 'Queued for keyword analysis', 'writetext-ai' );
	} elseif ( 'transfer' === $bulk_action_type ) {
		$queued_bulk_action_text = __( 'Queued for transfer', 'writetext-ai' );
	}

	$queued_bulk_action_text_html = '';
	if ( $queued_bulk_action_text ) {
		$queued_bulk_action_text_html      = '<div class="wtai-queued-bulk-action-text-container">';
			$queued_bulk_action_text_html .= '<span class="wtai-queued-bulk-action-text">' . $queued_bulk_action_text . '</span>';
			$queued_bulk_action_text_html .= '<span class="wtai-queued-bulk-action-sub-text">' . __( 'Waiting for other processes to finish before starting.', 'writetext-ai' ) . '</span>';
		$queued_bulk_action_text_html     .= '</div>';
	}

	return $queued_bulk_action_text_html;
}

/**
 * Get empty trained AI model tooltip text.
 *
 * @return string
 */
function wtai_get_empty_brand_voice_tooltip_text() {
	$empty_brand_voice_tooltip_text      = '';
	$empty_brand_voice_tooltip_text     .= '<div class="wtai-empty-trained-ai-model-tooltip-content">';
		$empty_brand_voice_tooltip_text .= '<div class="wtai-empty-brand-voice-tooltip-text">';
		$empty_brand_voice_tooltip_text .= '<p><strong>' . __( 'No brand voice is assigned to this webshop.', 'writetext-ai' ) . '</strong></p>';
		$empty_brand_voice_tooltip_text .= '<p>' . __( 'You can assign an existing brand voice or build a new one in the backend, then link it to this webshop to use it here.', 'writetext-ai' ) . '</p>';
		$empty_brand_voice_tooltip_text .= '</div>';
		$empty_brand_voice_tooltip_text .= '<div class="wtai-empty-brand-voice-tooltip-cta-wrapper"><a href="https://platform.writetext.ai/webshops" target="_blank" rel="noopener" class="wtai-empty-brand-voice-btn button button-primary">' . __( 'Assign brand voice in backend', 'writetext-ai' ) . '</a></div>';
	$empty_brand_voice_tooltip_text     .= '</div>';

	return $empty_brand_voice_tooltip_text;
}

/**
 * Get brand voice tooltip text.
 *
 * @return string
 */
function wtai_get_brand_voice_tooltip_text() {
	ob_start();
	?>
		<p><?php echo wp_kses_post( __( '<a href="https://platform.writetext.ai/brand-voices/" target="_blank" >Build your own custom brand voice</a> in the backend and link it to your webshop to make it available here.', 'writetext-ai' ) ); ?></p>
		<p><?php echo wp_kses_post( __( "Upload PDFs or CSV files with brand guidelines or sample product text, or sync existing product content from your shop. WriteText.ai uses these samples to understand your brand's tone and writing style.", 'writetext-ai' ) ); ?></p>
		<p><?php echo wp_kses_post( __( 'Brand voice guides how text is written. Structure, sections, headings, and formatting are still controlled by your templates.', 'writetext-ai' ) ); ?></p>
		<p><?php echo wp_kses_post( __( 'Tone, Style, and Audience use general writing presets, while brand voice follows your own content. You can only use one or the other.', 'writetext-ai' ) ); ?></p>
	<?php
	$brand_voice_tooltip_text = ob_get_clean();

	return $brand_voice_tooltip_text;
}

/**
 * Convert API date to MySQL datetime.
 *
 * @param string $api_date API date.
 * @param bool   $return_timestamp Return timestamp.
 * @return string|int MySQL datetime or timestamp.
 */
function wtai_convert_api_date_to_mysql_datetime( $api_date = '', $return_timestamp = false ) {
	if ( ! $api_date ) {
		return '';
	}

	$api_date_timestamp = strtotime( get_date_from_gmt( $api_date, 'Y-m-d H:i:s' ) );

	$date_return = $api_date_timestamp;
	if ( ! $return_timestamp ) {
		$date_return = gmdate( 'Y-m-d H:i:s', $api_date_timestamp );
	}

	return $api_date_timestamp;
}

/**
 * Serve minified asset file.
 */
function wtai_serve_minified_asset_file() {
	$serve_minified_file = false;

	if ( ( ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ) ) {
		$serve_minified_file = false;
	} else {
		$serve_minified_file = true;
	}

	return $serve_minified_file;
}

/**
 * Check if current user has view capability.
 *
 * @return bool
 */
function wtai_current_user_view_writetext_interface() {
	$current_user = wp_get_current_user();
	if ( ! $current_user ) {
		return false;
	}

	$can_access_product = false;

	// Check if the current user role is in the supported user roles.
	if ( is_super_admin() || in_array( $current_user->roles[0], wtai_get_supported_user_roles(), true ) ) {
		$can_access_product = true;
	} else {
		$product_caps = array(
			'read_private_products',
			'edit_products',
		);

		foreach ( $product_caps as $product_cap ) {
			if ( current_user_can( $product_cap ) ) {
				$can_access_product = true;
				break;
			}
		}
	}

	return $can_access_product;
}

/**
 * Get supported user roles.
 *
 * @return array
 */
function wtai_get_supported_user_roles() {
	$roles = array(
		'administrator',
		'writetext_ai_administrator',
		'writetext_ai_editor',
		'writetext_ai_contributor',
		'writetext_ai_viewer',
		'writetext_ai_reviewer',
		'shop_manager',
	);

	$roles = apply_filters( 'wtai_supported_user_roles', $roles );

	return $roles;
}

/**
 * Plugin image/asset URL with cache-busting version query arg.
 *
 * Uses file modification time when the file exists; otherwise WTAI_VERSION.
 *
 * @param string $relative_path Path relative to the plugin root (e.g. 'assets/images/logo.svg').
 * @return string Full URL with `ver` query parameter.
 */
function wtai_versioned_plugin_asset_url( $relative_path ) {
	$relative_path = ltrim( str_replace( '\\', '/', (string) $relative_path ), '/' );
	$url           = WTAI_DIR_URL . $relative_path;
	$ver           = defined( 'WTAI_VERSION' ) ? WTAI_VERSION : '1';

	return add_query_arg( 'ver', $ver, $url );
}

/**
 * Transfer allowed tags.
 *
 * @return array Allowed tags.
 */
function wtai_allowed_transfer_tags() {
	$allowed_tags = wp_kses_allowed_html( 'post' );

	$allowed_tags['script'] = array(
		'src'         => true,
		'type'        => true,
		'async'       => true,
		'defer'       => true,
		'id'          => true,
		'class'       => true,
		'crossorigin' => true,
		'integrity'   => true,
		'nonce'       => true,
	);

	$allowed_tags['style'] = array(
		'type'  => true,
		'media' => true,
		'id'    => true,
		'class' => true,
		'rel'   => true,
		'href'  => true,
	);

	return $allowed_tags;
}

if ( ! function_exists( 'wtai_deactivation_reasons' ) ) {
	/**
	 * Get available plugin deactivation reasons.
	 *
	 * @return array<string, string>
	 */
	function wtai_deactivation_reasons() {
		return array(
			'just_deactivating_temporarily' => __( 'Just deactivating temporarily', 'writetext-ai' ),
			'found_a_better_alternative'    => __( 'Found a better alternative', 'writetext-ai' ),
			'didnt_meet_my_content_needs'   => __( "Didn't meet my content needs", 'writetext-ai' ),
			'too_expensive'                 => __( 'Too expensive', 'writetext-ai' ),
			'ran_into_a_technical_issue'    => __( 'Ran into a technical issue', 'writetext-ai' ),
			'other'                         => __( 'Other (please tell us more)', 'writetext-ai' ),
		);
	}
}
