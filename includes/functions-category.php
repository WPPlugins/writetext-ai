<?php
/**
 * Helper function for WTAI category
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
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
		$last_activity_date_timestamp = strtotime( $last_activity_date );
		update_term_meta( $category_id, 'wtai_transfer_date', $last_activity_date_timestamp );
	}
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
 * Get category field values.
 *
 * @param int    $category_id Category ID.
 * @param string $field_type  Field Type.
 */
function wtai_get_category_values( $category_id = 0, $field_type = '' ) {
	$source = get_option( 'wtai_installation_source', '' );

	if ( ! $category_id ) {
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

	if ( isset( $fields['category_description'] ) ) {
		$field_values['category_description'] = $term->description;
	}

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
		'post_status'    => array( 'publish', 'private' ),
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
			'post_status'    => array( 'publish', 'private' ),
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

	if ( 'category_description' === $field_key ) {
		wp_update_term(
			$category_id,
			'product_cat',
			array(
				'description' => $field_value,
			)
		);
	} elseif ( 'wordpress-seo-premium' === $source || 'wordpress-seo' === $source ) {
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
 * Get product text fields.
 */
function wtai_get_category_text_fields() {
	$fields = apply_filters( 'wtai_category_fields', array() );

	return $fields;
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
 * Get random products from a category.
 *
 * @param int $category_id Category ID.
 * @param int $limit Limit.
 * @return array
 */
function wtai_get_random_category_product_ids( $category_id = 0, $limit = 5 ) {
	$product_ids = array();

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
			$product_ids[] = $product->ID;
		}
	}

	return $product_ids;
}
