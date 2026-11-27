<?php
/**
 * Shared system metadata exclusion for inventories and exported context.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Check a raw metadata key, preserving exact and terminal-prefix filter rules.
 *
 * @param string $meta_key Metadata key.
 * @return bool
 */
function wtai_is_excluded_system_meta_key( $meta_key ) {
	$meta_key = trim( (string) $meta_key );
	if ( '' === $meta_key ) {
		return false;
	}

	if ( '_' === substr( $meta_key, 0, 1 ) ) {
		return true;
	}

	$excluded_system_keys = apply_filters(
		'wtai_excluded_system_keys',
		array(
			'_edit_last',
			'_edit_lock',
			'_wp_attachment_image_alt',
			'_wp_old_slug',
			'_wp_page_template',
			'_wp_*',
			'_thumbnail_id',
			'_sku',
			'_global_unique_id',
			'_regular_price',
			'_sale_price',
			'_sale_price_dates_from',
			'_sale_price_dates_to',
			'_price',
			'_tax_status',
			'_tax_class',
			'_manage_stock',
			'_backorders',
			'_stock',
			'_stock_status',
			'_stock_quantity',
			'total_sales',
			'_sold_individually',
			'_virtual',
			'_downloadable',
			'_download_limit',
			'_download_expiry',
			'_weight',
			'_length',
			'_width',
			'_height',
			'_purchase_note',
			'_product_attributes',
			'_default_attributes',
			'_product_image_gallery',
			'_product_version',
			'_upsell_ids',
			'_crosssell_ids',
			'_children',
			'_variation_description',
			'_wc_average_rating',
			'_wc_rating_count',
			'_wc_review_count',
			'_wc_*',
			'_wcml_*',
			'_yoast_wpseo_*',
			'_aioseo_*',
			'_aioseop_*',
			'rank_math_*',
			'_rank_math_*',
			'_icl_*',
			'icl_*',
			'_wpml_*',
			'_pll_*',
			'_polylang_*',
			'_bundled_*',
			'_wc_pb_*',
			'woosb_disable_auto_price',
			'woosb_exclude_unpurchasable',
			'woosb_layout',
			'woosb_manage_stock',
			'woosb_shipping_fee',
			'woosb_limit_whole_min',
			'woosb_limit_whole_max',
			'woosb_total_limits',
			'woosb_discount',
			'wtai_*',
			'_wtai_*',
		)
	);

	if ( ! is_array( $excluded_system_keys ) ) {
		return false;
	}

	foreach ( $excluded_system_keys as $excluded_key ) {
		$excluded_key = trim( (string) $excluded_key );
		if ( '' === $excluded_key ) {
			continue;
		}

		if ( '*' === substr( $excluded_key, -1 ) ) {
			$excluded_prefix = substr( $excluded_key, 0, -1 );
			if ( '' !== $excluded_prefix && 0 === strpos( $meta_key, $excluded_prefix ) ) {
				return true;
			}

			continue;
		}

		if ( $meta_key === $excluded_key ) {
			return true;
		}
	}

	return false;
}
