<?php
/**
 * Helper function for WTAI preview
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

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
