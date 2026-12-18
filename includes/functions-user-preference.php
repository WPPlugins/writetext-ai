<?php
/**
 * Helper function for WTAI user preference
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Get generate text fields user preference.
 */
function wtai_get_bulk_generate_text_fields_user_preference() {
	$current_user_id = get_current_user_id();

	$fields = wtai_get_user_meta( $current_user_id, 'wtai_bulk_generate_text_field_user_preference', true );

	// handled if no selected and disabled bulkpopup is enabled.
	if ( ! $fields ) {
		$fields_array = apply_filters( 'wtai_fields', array() );
		$fields       = array_keys( $fields_array );

		// Add alt text field.
		$fields[] = 'alt_text';
	}

	return $fields;
}

/**
 * Get generate text fields user preference.
 */
function wtai_get_bulk_generate_category_text_fields_user_preference() {
	$current_user_id = get_current_user_id();

	$fields = wtai_get_user_meta( $current_user_id, 'wtai_bulk_generate_category_text_field_user_preference', true );

	// handled if no selected and disabled bulkpopup is enabled.
	if ( ! $fields ) {
		$fields_array = apply_filters( 'wtai_category_fields', array() );
		$fields       = array_keys( $fields_array );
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
 * Get transfer text fields user preference.
 */
function wtai_get_bulk_transfer_category_text_fields_user_preference() {
	$current_user_id = get_current_user_id();

	$fields = wtai_get_user_meta( $current_user_id, 'wtai_bulk_transfer_category_text_field_user_preference', true );

	if ( ! $fields ) {
		$fields_array = apply_filters( 'wtai_category_fields', array() );
		$fields       = array_keys( $fields_array );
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
		$wtai_custom_tone_text = apply_filters( 'wtai_global_settings', 'wtai_custom_tone_text' );

		if ( '' === $wtai_custom_tone_text ) {
			$tones = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( 'tones' ) );
		} else {
			$tones   = array();
			$tones[] = 'wtaCustom::' . $wtai_custom_tone_text;
		}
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
		$wtai_custom_style_text = apply_filters( 'wtai_global_settings', 'wtai_custom_style_text' );

		if ( '' === $wtai_custom_style_text ) {
			$styles = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( 'styles' ) );
		} else {
			$styles = 'wtaCustom::' . $wtai_custom_style_text;
		}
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
 * Get user preference for product attributes.
 */
function wtai_get_product_attribute_user_preference() {
	$current_user_id = get_current_user_id();

	$product_attributes = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference', true );

	if ( ! $product_attributes ) {
		$product_attributes = array();
	}

	$current_language_code = wtai_get_current_language_code();

	if ( wtai_has_product_attribute_user_preference() ) {
		$product_attributes_current_language = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference_' . $current_language_code, true );
	} else {
		// Get global product attributes settings.
		$product_attributes_current_language = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr_' . $current_language_code );

		if ( ! wtai_get_generation_featured_image_user_preference() ) {
			// Remove wtai-featured-product-image from the product attributes if it is found in the array.
			$product_attributes_current_language = array_diff( $product_attributes_current_language, array( 'wtai-featured-product-image' ) );
		}
	}

	if ( ! $product_attributes_current_language ) {
		$product_attributes_current_language = array();
	}

	$product_attributes = array_merge( $product_attributes, $product_attributes_current_language );

	if ( ! $product_attributes ) {
		$product_attributes = array();
	} else {
		$product_attributes = array_unique( $product_attributes );
		$product_attributes = array_filter( $product_attributes );
		$product_attributes = array_values( $product_attributes );
	}

	return $product_attributes;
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
 * Get product bulk user preference.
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

			if ( ! $custom_style_text ) {
				$custom_style_text = $default_settings['custom_style_text'];
			}

			$wtai_product_bulk_generate_user_preference['styles']            = $styles_user_pref;
			$wtai_product_bulk_generate_user_preference['custom_style_text'] = $custom_style_text;
		} elseif ( 'tones' === $key ) {
			// TODO.
			$tones_user_pref = wtai_get_user_preference_tones();

			$custom_tone_text = wtai_get_user_meta( $user_id, 'wtai_tones_custom_text_user_preference', true );

			if ( ! $custom_tone_text ) {
				$custom_tone_text = $default_settings['custom_tone_text'];
			}

			if ( ! $tones_user_pref && '' === $custom_tone_text && '' === $default_settings['custom_tone_text'] ) {
				$tones_user_pref = $default_settings['tones'];
			}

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
				$include_featured_image_bool = wtai_get_generation_featured_image_user_preference();

				$product_attributes_user_pref = $default_settings['product_attr'];

				if ( ! $include_featured_image_bool ) {
					$product_attributes_user_pref = array_diff( $product_attributes_user_pref, array( 'wtai-featured-product-image' ) );
				}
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
 * Get bulk user preference.
 */
function wtai_get_category_bulk_generate_user_preference() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return false;
	}

	$default_settings = wtai_get_category_bulk_generate_default_settings();

	$wtai_category_bulk_generate_user_preference = $default_settings;

	// Set defaults if not exist.
	foreach ( $default_settings as $key => $value ) {
		if ( 'styles' === $key ) {
			// TODO.
			$styles_user_pref = wtai_get_user_preference_styles();
			if ( ! $styles_user_pref ) {
				$styles_user_pref = $default_settings['styles'];
			}

			$custom_style_text = wtai_get_user_meta( $user_id, 'wtai_styles_custom_text_user_preference', true );

			if ( ! $custom_style_text ) {
				$custom_style_text = $default_settings['custom_style_text'];
			}

			$wtai_category_bulk_generate_user_preference['styles']            = $styles_user_pref;
			$wtai_category_bulk_generate_user_preference['custom_style_text'] = $custom_style_text;
		} elseif ( 'tones' === $key ) {
			// TODO.
			$tones_user_pref = wtai_get_user_preference_tones();

			$custom_tone_text = wtai_get_user_meta( $user_id, 'wtai_tones_custom_text_user_preference', true );

			if ( ! $custom_tone_text ) {
				$custom_tone_text = $default_settings['custom_tone_text'];
			}

			if ( ! $tones_user_pref && '' === $custom_tone_text && '' === $default_settings['custom_tone_text'] ) {
				$tones_user_pref = $default_settings['tones'];
			}

			$wtai_category_bulk_generate_user_preference['tones']            = $tones_user_pref;
			$wtai_category_bulk_generate_user_preference['custom_tone_text'] = $custom_tone_text;
		} elseif ( 'audiences' === $key ) {
			// TODO.
			$audiences_user_pref = wtai_get_user_meta( $user_id, 'wtai_audiences_options_user_preference', true );
			if ( ! $audiences_user_pref ) {
				$audiences_user_pref = $default_settings['audiences'];
			}

			$wtai_category_bulk_generate_user_preference['audiences'] = $audiences_user_pref;
		} elseif ( 'search_intent' === $key ) {
			$search_intents = wtai_get_user_meta( $user_id, 'wtai_keyword_search_intents_category', true );

			$search_intents = is_array( $search_intents ) ? array_filter( $search_intents ) : array();
			$search_intents = array_unique( $search_intents );
			$search_intents = array_values( $search_intents ); // Reset indexes.

			if ( ! $search_intents ) {
				$search_intents = $default_settings['search_intent'];
			}

			$wtai_category_bulk_generate_user_preference[ $key ] = $search_intents;
		} elseif ( 'special_instructions' === $key ) {
			$special_instructions = wtai_get_user_meta( $user_id, 'wtai_special_instructions', true );

			$wtai_category_bulk_generate_user_preference[ $key ] = $special_instructions;
		}
	}

	return $wtai_category_bulk_generate_user_preference;
}

/**
 * Update product bulk user preference.
 *
 * @param array  $bulk_options Bulk options.
 * @param int    $is_ko_only Is keyword optimization only or not.
 * @param string $bulk_type Bulk type.
 * @param bool   $is_doing_restore_global Is doing restore global or not.
 * @param string $record_type Record type.
 */
function wtai_update_product_bulk_generate_user_preference( $bulk_options = array(), $is_ko_only = 0, $bulk_type = 'bulk_generate_rewrite', $is_doing_restore_global = false, $record_type = 'product' ) {
	$user_id = get_current_user_id();

	if ( ! $user_id ) {
		return array();
	}

	if ( 1 === $is_ko_only ) {
		if ( 'product' === $record_type ) {
			$bulk_options_current = wtai_get_product_bulk_generate_user_preference();
		} elseif ( 'category' === $record_type ) {
			$bulk_options_current = wtai_get_category_bulk_generate_user_preference();
		}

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

		if ( 'product' === $record_type ) {
			wtai_update_user_meta( $user_id, 'wtai_keyword_search_intents', $search_intents_array );
		} elseif ( 'category' === $record_type ) {
			wtai_update_user_meta( $user_id, 'wtai_keyword_search_intents_category', $search_intents_array );
		}
	}

	// Update special instructions.
	wtai_update_user_meta( $user_id, 'wtai_special_instructions', $bulk_options['special_instructions'] );

	// Update product attributes and featured image.
	if ( 'product' === $record_type ) {
		if ( ! $is_doing_restore_global ) {
			$static_product_attributes = array( 'wtai-featured-product-image', 'wtai-product-research-enabled', 'wtai-product-tags' );

			$product_attributes            = $bulk_options['product_attr'];
			$non_static_product_attributes = array();
			foreach ( $product_attributes as $attribute_key => $product_attribute ) {
				if ( ! in_array( $product_attribute, $static_product_attributes, true ) ) {
					$non_static_product_attributes[] = $product_attribute;

					unset( $product_attributes[ $attribute_key ] );
				}
			}

			// Update product attributes.
			wtai_update_user_meta( $user_id, 'wtai_product_attribute_preference', $product_attributes );

			$current_language_code = wtai_get_current_language_code();

			wtai_update_user_meta( $user_id, 'wtai_product_attribute_preference_' . $current_language_code, $non_static_product_attributes );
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
	} elseif ( 'category' === $record_type ) {
		if ( ! $is_doing_restore_global ) {
			$product_attributes = isset( $bulk_options['product_attr'] ) ? $bulk_options['product_attr'] : array();
			if ( in_array( 'wtai-featured-category-image', $product_attributes, true ) ) {
				wtai_update_user_meta( $user_id, 'wtai_category_image_checked_status', '1' );
			} else {
				wtai_update_user_meta( $user_id, 'wtai_category_image_checked_status', '0' );
			}
		} else {
			// Always set to checked when restoring global.
			wtai_update_user_meta( $user_id, 'wtai_category_image_checked_status', '1' );
		}
	}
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
 * Remove users bulk transfer requests.
 *
 * @param int    $user_id The user id.
 * @param string $record_type Record type.
 * @return array The current requests.
 */
function wtai_remove_bulk_transfer_request_per_user( $user_id = 0, $record_type = 'product' ) {
	if ( ! $user_id ) {
		$current_user_id = get_current_user_id();
	} else {
		$current_user_id = $user_id;
	}

	$request_key = 'wtai_bulk_generate_transfers_v2_' . $current_user_id;

	if ( 'category' === $record_type ) {
		$request_key .= '_' . $record_type;
	}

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
 * @param int    $user_id The user id.
 * @param string $record_type The record type.
 * @return array The current requests.
 */
function wtai_get_bulk_transfer_request_per_user( $user_id = 0, $record_type = 'product' ) {
	if ( ! $user_id ) {
		$current_user_id = get_current_user_id();
	} else {
		$current_user_id = $user_id;
	}

	$request_key = 'wtai_bulk_generate_transfers_v2_' . $current_user_id;

	if ( 'category' === $record_type ) {
		$request_key .= '_' . $record_type;
	}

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
 * Check if user has do not show image invalid popup.
 *
 * @return bool
 */
function wtai_do_not_show_image_invalid_popup() {
	$user_id           = get_current_user_id();
	$do_not_show_again = get_user_meta( $user_id, 'wtai_do_not_show_image_invalid_popup', true );

	$return_value = false;
	if ( 1 === intval( $do_not_show_again ) ) {
		$return_value = true;
	}

	return $return_value;
}

/**
 * Check if user has product attribute user preference.
 *
 * @return bool
 */
function wtai_has_product_attribute_user_preference() {
	$current_user_id = get_current_user_id();

	$current_language_code               = wtai_get_current_language_code();
	$product_attributes_current_language = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference_' . $current_language_code, true );

	if ( ! $product_attributes_current_language || ! is_array( $product_attributes_current_language ) ) {
		$product_attributes_current_language = array();
	}

	$has_user_preference = false;
	if ( $product_attributes_current_language && ! empty( $product_attributes_current_language ) ) {
		$has_user_preference = true;
	}

	return $has_user_preference;
}

/**
 * Update user preference for product attributes.
 *
 * @param array $custom_product_attributes Array of custom product attributes to merge.
 * @param array $deleted_product_attributes Array of deleted product attributes to remove.
 */
function wtai_update_product_attribute_user_preference( $custom_product_attributes = array(), $deleted_product_attributes = array() ) {
	$current_user_id = get_current_user_id();

	$current_language_code = wtai_get_current_language_code();

	// Get existing preferences.
	$product_attributes = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference', true );

	if ( ! $product_attributes || ! is_array( $product_attributes ) ) {
		$product_attributes = array();
	}

	// Get existing preferences for current language.
	if ( wtai_has_product_attribute_user_preference() ) {
		$product_attributes_current_language = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference_' . $current_language_code, true );
	} else {
		$product_attributes_current_language = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr_' . $current_language_code );
	}

	if ( ! $product_attributes_current_language || ! is_array( $product_attributes_current_language ) ) {
		$product_attributes_current_language = array();
	}

	$product_attributes = array_merge( $product_attributes, $product_attributes_current_language );

	// If we have custom attributes to merge.
	if ( ! empty( $custom_product_attributes ) && is_array( $custom_product_attributes ) ) {
		// Merge arrays and ensure values are strings.
		foreach ( $custom_product_attributes as $attribute ) {
			if ( ! empty( $attribute ) && is_string( $attribute ) ) {
				$product_attributes[] = trim( $attribute );
			}
		}

		$static_product_attributes = array( 'wtai-featured-product-image', 'wtai-product-research-enabled', 'wtai-product-tags' );

		$non_static_product_attributes = array();
		foreach ( $product_attributes as $attribute_key => $product_attribute ) {
			if ( ! in_array( $product_attribute, $static_product_attributes, true ) ) {
				$non_static_product_attributes[] = $product_attribute;
				unset( $product_attributes[ $attribute_key ] );
			}
		}

		$product_attributes = array_unique( $product_attributes );
		$product_attributes = array_filter( $product_attributes );
		$product_attributes = array_values( $product_attributes );

		$non_static_product_attributes = array_unique( $non_static_product_attributes );
		$non_static_product_attributes = array_filter( $non_static_product_attributes );
		$non_static_product_attributes = array_values( $non_static_product_attributes );

		// Save the updated preferences.
		wtai_update_user_meta( $current_user_id, 'wtai_product_attribute_preference', $product_attributes );

		// Save the non static product attributes for current language.
		wtai_update_user_meta( $current_user_id, 'wtai_product_attribute_preference_' . $current_language_code, $non_static_product_attributes );
	}

	// If we have deleted attributes to remove.
	if ( ! empty( $deleted_product_attributes ) && is_array( $deleted_product_attributes ) ) {
		// Get the existing preferences.
		$product_attributes = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference', true );

		if ( ! $product_attributes || ! is_array( $product_attributes ) ) {
			$product_attributes = array();
		}

		// Remove the deleted attributes from the array.
		$product_attributes = array_diff( $product_attributes, $deleted_product_attributes );

		// Save the updated preferences.
		wtai_update_user_meta( $current_user_id, 'wtai_product_attribute_preference', $product_attributes );

		// Get existing preferences for current language.
		$product_attributes_current_language = wtai_get_user_meta( $current_user_id, 'wtai_product_attribute_preference_' . $current_language_code, true );

		if ( ! $product_attributes_current_language || ! is_array( $product_attributes_current_language ) ) {
			$product_attributes_current_language = array();
		}

		$product_attributes_current_language = array_diff( $product_attributes_current_language, $deleted_product_attributes );

		// Save the updated preferences for current language.
		wtai_update_user_meta( $current_user_id, 'wtai_product_attribute_preference_' . $current_language_code, $product_attributes_current_language );
	}
}
