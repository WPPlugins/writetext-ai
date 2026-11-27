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

	if ( ( 'wordpress-seo-premium' === $source || 'wordpress-seo' === $source ) && ( 'page_title' === $field_key || 'page_description' === $field_key ) ) {
		return class_exists( 'WPSEO_Taxonomy_Meta' );
	}

	return true;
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
