<?php
/**
 * Init class for WTAI
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI initial class.
 */
class WTAI_Init {
	/**
	 * Cached product field definitions for the current request.
	 *
	 * @var array|null
	 */
	protected $cached_fields_list = null;

	/**
	 * Cached category field definitions for the current request.
	 *
	 * @var array|null
	 */
	protected $cached_category_fields_list = null;

	/**
	 * Construct class.
	 */
	public function __construct() {
		$this->define_vars();
		$this->init_hooks();
	}

	/**
	 * Define vars.
	 */
	public function define_vars() {
	}

	/**
	 * Initialize hooks.
	 */
	public function init_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		add_action( 'admin_head', array( $this, 'inline_style_menu_icon' ) );
		add_filter( 'wtai_fields', array( $this, 'get_fields_list' ) );
		add_filter( 'wtai_category_fields', array( $this, 'get_category_fields_list' ) );

		// WPML functions.
		add_filter( 'wtai_language_code_by_product', array( $this, 'get_language_locale_by_product' ), 10, 3 );
		add_filter( 'wtai_language_code', array( $this, 'get_language_locale' ), 10, 2 );
		add_filter( 'wtai_language_active', array( $this, 'get_language_actives' ), 10 );

		add_action( 'woocommerce_new_product', array( $this, 'save_new_product_attributes' ), 10, 2 );
		add_action( 'woocommerce_update_product', array( $this, 'save_new_product_attributes' ), 10, 2 );

		add_action( 'init', array( $this, 'admin_maybe_redirect' ), 20 );

		add_action( 'wtai_hide_notices', array( $this, 'hide_notices' ) );
		add_action( 'admin_init', array( $this, 'hide_all_admin_notices' ) );

		add_filter( 'wtai_language_code_by_category', array( $this, 'get_product_cat_term_locale' ), 10, 3 );

		// Archive generation for record.
		add_action( 'wp_trash_post', array( $this, 'archive_generate_record_product' ), 10, 1 );
		add_action( 'before_delete_post', array( $this, 'archive_generate_record_product' ), 10, 1 );
		add_action( 'delete_term', array( $this, 'archive_generate_record_category' ), 10, 3 );

		// When attachment is deleted.
		add_action( 'delete_attachment', array( $this, 'archive_generate_record_image' ), 10, 1 );
	}

	/**
	 * Get active languages.
	 *
	 * @param  array $language_actives Language Actives.
	 * @return array Language Actives.
	 */
	public function get_language_actives( $language_actives = array() ) {
		$language_actives = array(
			wtai_get_site_language(),
		);
		if ( function_exists( 'pll_the_languages' ) ) {
			$languages = pll_the_languages(
				array(
					'hide_if_empty' => 0,
					'raw'           => 1,
				)
			);
			foreach ( $languages as $language_key => $language_value ) {
				if ( ! in_array( str_replace( '-', '_', $language_value['locale'] ), $language_actives, true ) ) {
					$language_actives[] = str_replace( '-', '_', $language_value['locale'] );
				}
			}
		} else {
			$wpml_active_languages = apply_filters( 'wpml_active_languages', null );
			if ( is_array( $wpml_active_languages ) && ! empty( $wpml_active_languages ) ) {
				foreach ( $wpml_active_languages as $wpml_active_language_key => $wpml_active_language_values ) {
					if ( ! in_array( $wpml_active_language_values['default_locale'], $language_actives, true ) ) {
						$language_actives[] = $wpml_active_language_values['default_locale'];
					}
				}
			}
		}
		return $language_actives;
	}

	/**
	 * Get language locale for the site.
	 *
	 * @param  string $language_code Language Code.
	 * @param  bool   $do_language_mapping Do Language Mapping.
	 */
	public function get_language_locale( $language_code, $do_language_mapping = true ) {

		if ( function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language( 'locale' );
			if ( ! $lang ) {
				$lang = pll_default_language( 'locale' );
			}

			$lang = wtai_handling_for_special_language_code( $lang );
			$lang = $do_language_mapping ? wtai_maybe_map_country_code( $lang ) : $lang;
			return trim( $lang );
		} else {
			$my_current_lang = apply_filters( 'wpml_current_language', null );
			if ( $my_current_lang ) {
				$wpml_active_languages = apply_filters( 'wpml_active_languages', null );
				if ( isset( $wpml_active_languages[ $my_current_lang ]['default_locale'] ) ) {
					$lang = trim( $wpml_active_languages[ $my_current_lang ]['default_locale'] );

					$lang = wtai_handling_for_special_language_code( $lang );
					$lang = $do_language_mapping ? wtai_maybe_map_country_code( $lang ) : $lang;
					return $lang;
				}
			}
		}

		if ( $do_language_mapping ) {
			$language_code = wtai_match_language_locale( $language_code );
		}

		$language_code = wtai_handling_for_special_language_code( $language_code );
		$language_code = $do_language_mapping ? wtai_maybe_map_country_code( $language_code ) : $language_code;

		return $language_code;
	}

	/**
	 * Get language locale per product.
	 *
	 * @param  string $language_code Language Code.
	 * @param  array  $product_ids   Product IDs.
	 * @param  bool   $do_language_mapping Do Language Mapping.
	 */
	public function get_language_locale_by_product( $language_code, $product_ids = array(), $do_language_mapping = true ) {
		if ( ! is_array( $product_ids ) && ! empty( $product_ids ) ) {
			$product_ids = ( strpos( $product_ids, ',' ) !== false ) ? explode( ',', $product_ids ) : array( $product_ids );
		}

		if ( is_array( $product_ids ) ) {
			$product_ids = array_filter( $product_ids );
		}

		if ( is_array( $product_ids ) && ! empty( $product_ids ) ) {

			foreach ( $product_ids as $product_id ) {
				if ( function_exists( 'pll_get_post_language' ) ) {
					$language = pll_get_post_language( $product_id, 'locale' );
					if ( ! $language ) {
						$language = pll_current_language( 'locale' );
					}
					if ( ! $language ) {
						$language = pll_default_language( 'locale' );
					}
					if ( ! $language ) {
						$language = wtai_get_site_language();
					}

					$language = str_replace( '_', '-', str_replace( '_formal', '', $language ) );
					$language = str_replace( '_', '-', str_replace( '_informal', '', $language ) );

					if ( $do_language_mapping ) {
						$language = wtai_match_language_locale( $language );
					}

					$language = wtai_handling_for_special_language_code( $language );
					$language = $do_language_mapping ? wtai_maybe_map_country_code( $language ) : $language;

					return $language;
				} else {
					$wpml_language_code = apply_filters( 'wpml_post_language_details', null, $product_id );

					if ( ! is_wp_error( $wpml_language_code ) && isset( $wpml_language_code['locale'] ) && $wpml_language_code['locale'] ) {

						$language = str_replace( '_', '-', str_replace( '_formal', '', $wpml_language_code['locale'] ) );
						$language = str_replace( '_', '-', str_replace( '_informal', '', $language ) );

						if ( $do_language_mapping ) {
							$language = wtai_match_language_locale( $language );
						}

						$language = wtai_handling_for_special_language_code( $language );
						$language = $do_language_mapping ? wtai_maybe_map_country_code( $language ) : $language;

						return $language;
					}
				}
			}
		} else {
			// Fallback to default lang if no products where set.
			// Polylang.
			$current_language = '';
			if ( function_exists( 'pll_current_language' ) ) {
				$current_language = pll_current_language( 'locale' );

				if ( ! $current_language ) {
					$current_language = pll_default_language( 'locale' );
				}

				if ( ! $current_language ) {
					$current_language = wtai_get_site_language();
				}
			} else {
				$current_language = apply_filters( 'wpml_current_language', null );
			}

			if ( $current_language ) {
				$language_code = $current_language;
			}
		}

		$language_code = str_replace( '_', '-', str_replace( '_formal', '', $language_code ) );
		$language_code = str_replace( '_', '-', str_replace( '_informal', '', $language_code ) );

		if ( $do_language_mapping ) {
			$language_code = wtai_match_language_locale( $language_code );
		}

		$language_code = wtai_handling_for_special_language_code( $language_code );
		$language_code = $do_language_mapping ? wtai_maybe_map_country_code( $language_code ) : $language_code;

		return $language_code;
	}

	/**
	 * Load text domain.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'writetext-ai', false, WTAI_FOLDER_NAME . '/languages' );
	}

	/**
	 * Get WTA text fields.
	 *
	 * @param array $fields Fields.
	 */
	public function get_fields_list( $fields = array() ) {
		if ( null !== $this->cached_fields_list ) {
			return $this->cached_fields_list;
		}

		$fields = array(
			'page_title'          => __( 'Meta title', 'writetext-ai' ),
			'page_description'    => __( 'Meta description', 'writetext-ai' ),
			'product_description' => __( 'Product description', 'writetext-ai' ),
			'product_excerpt'     => __( 'Product short description', 'writetext-ai' ),
			'open_graph'          => __( 'Open Graph text', 'writetext-ai' ),
		);

		$this->cached_fields_list = $fields;

		return $this->cached_fields_list;
	}

	/**
	 * Get WTA category text fields.
	 *
	 * @param array $fields Fields.
	 */
	public function get_category_fields_list( $fields = array() ) {
		if ( null !== $this->cached_category_fields_list ) {
			return $this->cached_category_fields_list;
		}

		$fields = array(
			'page_title'           => __( 'Meta title', 'writetext-ai' ),
			'page_description'     => __( 'Meta description', 'writetext-ai' ),
			'category_description' => __( 'Category description', 'writetext-ai' ),
			'open_graph'           => __( 'Open Graph text', 'writetext-ai' ),
		);

		$this->cached_category_fields_list = $fields;

		return $this->cached_category_fields_list;
	}

	/**
	 * Save new product attributes to WTA attribute transient.
	 *
	 * @param int    $product_id Post ID.
	 * @param object $product    Product object.
	 */
	public function save_new_product_attributes( $product_id, $product ) {

		if ( $product ) {
			$product_attr = $product->get_attributes();

			$custom_pa = get_option( 'wtai_transient_wc_custom_pa' );
			unset( $custom_pa[ $product_id ] );

			if ( $product_attr ) {
				foreach ( $product_attr as $attribute_id => $attr ) {
					if ( is_object( $attr ) && method_exists( $attr, 'get_name' ) ) {
						$name = $attr->get_name();
						$id   = sanitize_title( $name );
						if ( ! str_contains( $name, 'pa_' ) ) {
							$custom_pa[ $product_id ][ $id ] = $name;
						}
					}
				}
			}

			update_option( 'wtai_transient_wc_custom_pa', $custom_pa );

			// Clear custom product fields transient.
			$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
			$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
			$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

			$current_language_code = wtai_get_language_code_from_locale( $current_language );

			$transient_key = 'wtai_custom_product_fields_' . $current_language_code;

			delete_option( $transient_key );
			if ( wtai_is_multilingual_plugin_active() ) {
				delete_option( 'wtai_all_product_custom_fields' );
			}
		}
	}

	/**
	 * Inline style for WTA menu icon.
	 */
	public function inline_style_menu_icon() {
		?>
		<style>
			.toplevel_page_write-text-ai .wp-menu-image.dashicons-before img {
				height: 22px;
				width: 22px;
				padding: 0 !important;
				opacity: 1 !important;
				position: relative;
				top: 5px;
			}

			<?php if ( wtai_is_wp_admin_modern() ) : ?>
			/* WP 7+: white menu icon only — registered in get_menu_page(), no hover swap. */
			#adminmenu #toplevel_page_write-text-ai .wp-menu-image.dashicons-before {
				background-image: none !important;
			}
			<?php endif; ?>
		</style>
		<?php
	}

	/**
	 * Product settings attribute.
	 */
	public function get_product_settings_attribute() {
		$product_attr          = wtai_get_product_attr();
		$product_attr_settings = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );

		$product_info = $product_attr;
		unset( $product_info['attributes'] );
		$product_attr = array_merge( $product_info, $product_attr['attributes'] );

		// Sort product attr by value but keep the key.
		asort( $product_attr );

		$html  = '<div class="wtai-product-attr-container"><div class="wtai-product-attr-wrap wtai-product-all-trigger">';
		$html .= '<div class="wtai-label-select-all-wrap">
					<label for="wtai-select-all-attr"><input type="checkbox" name="wtai-select-all-attr" id="wtai-select-all-attr" class="wtai-product-cb-all" />' . __( 'Select all', 'writetext-ai' ) . '</label>
				  </div>';

		$feature_image_id    = 'wtai-featured-product-image';
		$product_research_id = 'wtai-product-research-enabled';
		$product_tags_id     = 'wtai-product-tags';

		$selected = '';

		$selected_featured_image = '';

		if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
			$selected_featured_image = 'checked'; // Featured image is selected by default in the settings page.
		} else {
			$selected_featured_image = ( is_array( $product_attr_settings ) && ! empty( $product_attr_settings ) && in_array( $feature_image_id, $product_attr_settings, true ) ) ? 'checked' : '';
		}

		$fi_extra_class = '';
		$premium_badge  = '';

		$html .= '<div class="wtai-product-attr-item wtai-product-attr-item-featured-image ' . $fi_extra_class . ' ">';
		$html .= '<label for="' . esc_attr( $feature_image_id ) . '"><input type="checkbox" name="wtai_installation_product_attr[]" id="' . esc_attr( $feature_image_id ) . '" class="wtai-product-attr-cb" value="' . esc_attr( $feature_image_id ) . '" ' . esc_attr( $selected_featured_image ) . ' />' . wc_clean( wp_unslash( __( 'Product image', 'writetext-ai' ) ) ) . ' <span class="wtai-featured-image-sub" >' . __( '(Analyze image to generate more relevant text)', 'writetext-ai' ) . '</span></label>' . $premium_badge;
		$html .= '</div>';

		// Product research.
		$product_research_enabled = apply_filters( 'wtai_global_settings', 'wtai_enable_product_research' );
		$product_research_checked = 'yes' === $product_research_enabled ? 'checked' : '';

		$html .= '<div class="wtai-product-attr-item wtai-product-attr-item-product-research-enabled ' . $fi_extra_class . ' ">';
		$html .= '<label for="' . esc_attr( $product_research_id ) . '"><input type="checkbox" name="wtai_installation_product_attr[]" id="' . esc_attr( $product_research_id ) . '" class="wtai-product-attr-cb wtai-product-research-enabled-bulk" value="' . esc_attr( $product_research_id ) . '" ' . $product_research_checked . ' />' . wc_clean( wp_unslash( __( 'Product research', 'writetext-ai' ) ) ) . ' <span class="wtai-product-attribute-sub-text" >' . __( '(AI-powered research to improve writing accuracy)', 'writetext-ai' ) . '</span></label>';
		$html .= '</div>';

		$product_tags_checked = ( is_array( $product_attr_settings ) && ! empty( $product_attr_settings ) && in_array( $product_tags_id, $product_attr_settings, true ) ) ? 'checked' : '';

		// Product tags section.
		$html .= '<div class="wtai-product-attr-item wtai-product-attr-item-product-tags ' . $fi_extra_class . ' ">';
		$html .= '<label for="' . esc_attr( $product_tags_id ) . '"><input type="checkbox" name="wtai_installation_product_attr[]" id="' . esc_attr( $product_tags_id ) . '" class="wtai-product-attr-cb wtai-product-tags-bulk" value="' . esc_attr( $product_tags_id ) . '" ' . $product_tags_checked . ' />' . wc_clean( wp_unslash( __( 'Product tags', 'writetext-ai' ) ) ) . '</label>';
		$html .= '</div>';

		$total = count( $product_attr );
		foreach ( $product_attr as $id => $attr ) {
			$id       = sanitize_title( $id );
			$selected = ( is_array( $product_attr_settings ) && ! empty( $product_attr_settings ) && in_array( $id, $product_attr_settings, true ) ) ? 'checked' : '';

			// Empty is not included.
			if ( '' !== $attr ) {
				$html .= '<div class="wtai-product-attr-item">';
				$html .= '<label for="wtai-product-attr-cb-' . esc_attr( $id ) . '"><input type="checkbox" name="wtai_installation_product_attr[]" id="wtai-product-attr-cb-' . esc_attr( $id ) . '" class="wtai-product-attr-cb" value="' . esc_attr( $id ) . '" ' . esc_attr( $selected ) . ' />' . wc_clean( wp_unslash( $attr ) ) . '</label>';
				$html .= '</div>';
			}
		}

		// Get custom product fields.
		$custom_fields = wtai_get_product_custom_fields();
		if ( ! empty( $custom_fields ) ) {
			// Loop through custom fields.
			foreach ( $custom_fields as $custom_field ) {
				$selected = ( is_array( $product_attr_settings ) && ! empty( $product_attr_settings ) && in_array( $custom_field, $product_attr_settings, true ) ) ? 'checked' : '';

				$html .= '<div class="wtai-product-attr-item">';
				$html .= '<label for="wtai-product-attr-cb-custom-fields-' . esc_attr( $custom_field ) . '"><input type="checkbox" name="wtai_installation_product_attr[]" id="wtai-product-attr-cb-custom-fields-' . esc_attr( $custom_field ) . '" class="wtai-product-attr-cb" value="' . esc_attr( $custom_field ) . '" ' . esc_attr( $selected ) . ' />' . wc_clean( wp_unslash( $custom_field ) ) . '</label>';
				$html .= '</div>';
			}
		}

		$html .= '</div></div>';

		return $html;
	}

	/**
	 * Product settings attribute for multilingual sites.
	 */
	public function get_product_settings_attribute_multilingual() {
		$html = '';

		// Get current language to restore later.
		$current_language       = apply_filters( 'wtai_language_code', wtai_get_site_language() );
		$current_language       = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
		$current_language       = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );
		$original_language_code = wtai_get_language_code_from_locale( $current_language );

		// Featured image and product research (display once at the top).
		$feature_image_id    = 'wtai-featured-product-image';
		$product_research_id = 'wtai-product-research-enabled';
		$product_tags_id     = 'wtai-product-tags';

		$product_attr_settings    = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );
		$product_research_enabled = apply_filters( 'wtai_global_settings', 'wtai_enable_product_research' );
		$product_research_checked = 'yes' === $product_research_enabled ? 'checked' : '';

		$product_tags_checked = ( is_array( $product_attr_settings ) && ! empty( $product_attr_settings ) && in_array( $product_tags_id, $product_attr_settings, true ) ) ? 'checked' : '';

		$selected_featured_image = '';
		if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
			$selected_featured_image = 'checked'; // Featured image is selected by default in the settings page.
		} else {
			$selected_featured_image = ( is_array( $product_attr_settings ) && ! empty( $product_attr_settings ) && in_array( $feature_image_id, $product_attr_settings, true ) ) ? 'checked' : '';
		}

		$fi_extra_class = '';
		$premium_badge  = '';

		$html .= '<div class="wtai-product-attr-container wtai-product-attr-container-multilingual">';

		$html .= '<div class="wtai-product-attr-container-multilingual-static-options-wrap">';

			// Featured image section.
			$html .= '<div class="wtai-product-attr-item wtai-product-attr-item-featured-image ' . $fi_extra_class . ' ">';
			$html .= '<label for="' . esc_attr( $feature_image_id ) . '"><input type="checkbox" name="wtai_installation_product_attr[]" id="' . esc_attr( $feature_image_id ) . '" class="wtai-product-attr-cb" value="' . esc_attr( $feature_image_id ) . '" ' . esc_attr( $selected_featured_image ) . ' />' . wc_clean( wp_unslash( __( 'Product image', 'writetext-ai' ) ) ) . ' <span class="wtai-featured-image-sub" >' . __( '(Analyze image to generate more relevant text)', 'writetext-ai' ) . '</span></label>' . $premium_badge;
			$html .= '</div>';

			// Product research section.
			$html .= '<div class="wtai-product-attr-item wtai-product-attr-item-product-research-enabled ' . $fi_extra_class . ' ">';
			$html .= '<label for="' . esc_attr( $product_research_id ) . '"><input type="checkbox" name="wtai_installation_product_attr[]" id="' . esc_attr( $product_research_id ) . '" class="wtai-product-attr-cb wtai-product-research-enabled-bulk" value="' . esc_attr( $product_research_id ) . '" ' . $product_research_checked . ' />' . wc_clean( wp_unslash( __( 'Product research', 'writetext-ai' ) ) ) . ' <span class="wtai-product-attribute-sub-text" >' . __( '(AI-powered research to improve writing accuracy)', 'writetext-ai' ) . '</span></label>';
			$html .= '</div>';

			// Product tags section.
			$html .= '<div class="wtai-product-attr-item wtai-product-attr-item-product-tags ' . $fi_extra_class . ' ">';
			$html .= '<label for="' . esc_attr( $product_tags_id ) . '"><input type="checkbox" name="wtai_installation_product_attr[]" id="' . esc_attr( $product_tags_id ) . '" class="wtai-product-attr-cb wtai-product-tags-bulk" value="' . esc_attr( $product_tags_id ) . '" ' . $product_tags_checked . ' />' . wc_clean( wp_unslash( __( 'Product tags', 'writetext-ai' ) ) ) . '</label>';
			$html .= '</div>';

		$html .= '</div>';

		// Check if using wpml or polylang, if yes get all available languages.
		$languages = wtai_get_available_languages_sorted();

		if ( ! empty( $languages ) ) {
			$html .= '<div class="wtai-product-attr-container-multilingual-languages-wrap">';

			$product_attr_settings = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );

			foreach ( $languages as $language_locale ) {
				$language_code = wtai_get_language_code_from_locale( $language_locale );

				// Get language display name (e.g., EN, DA, DE).
				$language_display_name = strtoupper( $language_code );

				// Switch to language.
				$switch_lang = null;
				if ( function_exists( 'pll_the_languages' ) ) {
					wtai_switch_polylang_language( $language_code );
				} elseif ( function_exists( 'icl_get_languages' ) ) {
					global $sitepress;
					$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );
				}

				// Get product attributes for this language.
				$product_attr               = wtai_get_product_attr();
				$product_attr_settings_lang = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr_' . $language_code );

				$product_custom_attr = $product_attr['attributes'];
				foreach ( $product_custom_attr as $key => $value ) {
					$product_attr[ $key ] = $value;
				}

				unset( $product_attr['attributes'] );

				// Sort product attr by key.
				uksort( $product_attr, 'strcasecmp' );

				// Start language section.
				$html .= '<div class="wtai-product-attr-wrap wtai-product-all-trigger wtai-product-attr-lang-section" data-lang="' . esc_attr( $language_code ) . '">';
				$html .= '<div class="wtai-label-select-all-wrap">';
				$html .= '<h3 class="wtai-language-header">' . esc_html( $language_display_name ) . '</h3>';
				$html .= '<label for="wtai-select-all-attr-' . esc_attr( $language_code ) . '"><input type="checkbox" name="wtai-select-all-attr-' . esc_attr( $language_code ) . '" id="wtai-select-all-attr-' . esc_attr( $language_code ) . '" class="wtai-product-cb-all" data-lang="' . esc_attr( $language_code ) . '" />' . __( 'Select all', 'writetext-ai' ) . '</label>';
				$html .= '</div>';

				// Display attributes for this language.
				foreach ( $product_attr as $id => $attr ) {
					$id       = sanitize_title( $id );
					$selected = ( is_array( $product_attr_settings_lang ) && ! empty( $product_attr_settings_lang ) && in_array( $id, $product_attr_settings_lang, true ) ) ? 'checked' : '';

					// Empty is not included.
					if ( '' !== $attr ) {
						$html .= '<div class="wtai-product-attr-item">';
						$html .= '<label for="wtai-product-attr-cb-' . esc_attr( $language_code ) . '-' . esc_attr( $id ) . '"><input type="checkbox" name="wtai_installation_product_attr_' . esc_attr( $language_code ) . '[]" id="wtai-product-attr-cb-' . esc_attr( $language_code ) . '-' . esc_attr( $id ) . '" class="wtai-product-attr-cb" data-lang="' . esc_attr( $language_code ) . '" value="' . esc_attr( $id ) . '" ' . esc_attr( $selected ) . ' />' . wc_clean( wp_unslash( $attr ) ) . '</label>';
						$html .= '</div>';
					}
				}

				// Get custom product fields for this language.
				$custom_fields = wtai_get_product_custom_fields();
				if ( ! empty( $custom_fields ) ) {
					foreach ( $custom_fields as $custom_field ) {
						$selected = ( is_array( $product_attr_settings_lang ) && ! empty( $product_attr_settings_lang ) && in_array( $custom_field, $product_attr_settings_lang, true ) ) ? 'checked' : '';

						$html .= '<div class="wtai-product-attr-item">';
						$html .= '<label for="wtai-product-attr-cb-custom-fields-' . esc_attr( $language_code ) . '-' . esc_attr( $custom_field ) . '"><input type="checkbox" name="wtai_installation_product_attr_' . esc_attr( $language_code ) . '[]" id="wtai-product-attr-cb-custom-fields-' . esc_attr( $language_code ) . '-' . esc_attr( $custom_field ) . '" class="wtai-product-attr-cb" data-lang="' . esc_attr( $language_code ) . '" value="' . esc_attr( $custom_field ) . '" ' . esc_attr( $selected ) . ' />' . wc_clean( wp_unslash( $custom_field ) ) . '</label>';
						$html .= '</div>';
					}
				}

				$html .= '</div>'; // End language section.

				// Switch back to the original language.
				if ( function_exists( 'pll_the_languages' ) ) {
					wtai_switch_polylang_language( $original_language_code );
				} elseif ( function_exists( 'icl_get_languages' ) && $switch_lang ) {
					$switch_lang->restore_lang();
				}
			}

			$html .= '</div>'; // End languages wrap.
		}

		$html .= '</div>'; // End container.

		return $html;
	}

	/**
	 * Redirect to admin setup if accesing category and settings page directly.
	 */
	public function admin_maybe_redirect() {
		if ( is_admin() && is_user_logged_in() ) {
			$do_wtai_setup_redirect = false;
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $_GET['page'] ) && 'write-text-ai-settings' === $_GET['page'] ) {
				if ( 5 === intval( get_option( 'wtai_installation_step', 1 ) ) && wtai_current_user_can( 'manage_options' ) && wtai_has_api_base_url() ) {
					$do_wtai_setup_redirect = false;
				} else {
					$do_wtai_setup_redirect = true;
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( $do_wtai_setup_redirect ) {
					wp_safe_redirect( admin_url( 'admin.php?page=write-text-ai' ) );
					exit;
				}
			}
		}
	}

	/**
	 * Hide notices in writetext pages.
	 */
	public function hide_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) {
			// Show only the notices that are related to writetext.
			echo '<style type="text/css" >
				.notice{
					display: none;
				}
				.wtai-notice,
				.wtai-lang-error-notice,
				.wtai-update-notice{
					display: block;
				}
			</style>';
		}
	}

	/**
	 * Hide notices in writetext pages.
	 */
	public function hide_all_admin_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) {
			remove_all_actions( 'admin_notices' );
		}
	}

	/**
	 * Get product cat term locale.
	 *
	 * @param string $language_code Language code.
	 * @param int    $term_id Term ID.
	 * @param bool   $do_language_mapping Do language mapping.
	 *
	 * @return string
	 */
	public function get_product_cat_term_locale( $language_code = '', $term_id = 0, $do_language_mapping = true ) {
		$taxonomy = 'product_cat';

		// Polylang.
		if ( function_exists( 'pll_get_term_language' ) && function_exists( 'pll_languages_list' ) ) {
			$lang_code = pll_get_term_language( $term_id );
			if ( $lang_code ) {
				$languages = pll_languages_list( array( 'fields' => array() ) );
				foreach ( $languages as $lang ) {
					if ( $lang->slug === $lang_code && ! empty( $lang->locale ) ) {
						$lang_locale_found = $lang->locale;
						if ( $do_language_mapping ) {
							$lang_locale_found = wtai_match_language_locale( $lang_locale_found );
						}

						$lang_locale_found = wtai_handling_for_special_language_code( $lang_locale_found );
						$lang_locale_found = $do_language_mapping ? wtai_maybe_map_country_code( $lang_locale_found ) : $lang_locale_found;

						return $lang_locale_found;
					}
				}
			}
		}

		// WPML fallback.
		global $sitepress;
		if ( isset( $sitepress ) && method_exists( $sitepress, 'get_locale' ) ) {
			$language_code = apply_filters(
				'wpml_element_language_code',
				null,
				array(
					'element_id'   => $term_id,
					'element_type' => 'tax_' . $taxonomy,
				)
			);
			if ( $language_code ) {
				$lang_locale_found = $sitepress->get_locale( $language_code );
				if ( $do_language_mapping ) {
					$lang_locale_found = wtai_match_language_locale( $lang_locale_found );
				}

				$lang_locale_found = wtai_handling_for_special_language_code( $lang_locale_found );
				$lang_locale_found = $do_language_mapping ? wtai_maybe_map_country_code( $lang_locale_found ) : $lang_locale_found;

				return $lang_locale_found;
			}
		}

		$default_language = wtai_get_language_code( $do_language_mapping );
		$default_language = str_replace( '-', '_', $default_language );

		if ( $do_language_mapping ) {
			$default_language = wtai_match_language_locale( $default_language );
		}

		$default_language = wtai_handling_for_special_language_code( $default_language );
		$default_language = $do_language_mapping ? wtai_maybe_map_country_code( $default_language ) : $default_language;

		return $default_language;
	}

	/**
	 * Archive generate record on product trash or delete.
	 *
	 * @param int $post_id Post ID.
	 */
	public function archive_generate_record_product( $post_id ) {
		if ( 'product' === get_post_type( $post_id ) ) {
			$this->archive_generate_record( $post_id, 'product' );
		}
	}

	/**
	 * Archive generate record on category delete.
	 *
	 * @param int    $term_id Term ID.
	 * @param int    $tt_id Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 */
	public function archive_generate_record_category( $term_id, $tt_id, $taxonomy ) {
		if ( 'product_cat' === $taxonomy ) {
			$this->archive_generate_record( $term_id, 'category' );
		}
	}

	/**
	 * Archive generate record on product trash or delete.
	 *
	 * @param int $post_id Post ID.
	 */
	public function archive_generate_record_image( $post_id ) {
		$delete_api_results = apply_filters( 'wtai_generate_archive_record_image', array(), $post_id );
	}

	/**
	 * Archive generate record.
	 *
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @return bool
	 */
	public function archive_generate_record( $record_id, $record_type ) {
		$delete_api_results = apply_filters( 'wtai_generate_archive_record', array(), $record_id, $record_type );

		if ( 200 === intval( $delete_api_results['http_header'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if current admin page is a writetext page.
	 *
	 * @return bool True if writetext admin page, false otherwise.
	 */
	private function is_writetext_admin_page() {
		if ( ! is_admin() ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		$writetext_pages = array(
			'write-text-ai',
			'write-text-ai-settings',
		);

		return in_array( $page, $writetext_pages, true );
	}
}

new WTAI_Init();
require_once WTAI_ABSPATH . 'includes/functions.php';
require_once WTAI_ABSPATH . 'includes/functions-product.php';
require_once WTAI_ABSPATH . 'includes/functions-category.php';
require_once WTAI_ABSPATH . 'includes/functions-image.php';
require_once WTAI_ABSPATH . 'includes/functions-api.php';
require_once WTAI_ABSPATH . 'includes/functions-extension.php';
require_once WTAI_ABSPATH . 'includes/functions-language.php';
require_once WTAI_ABSPATH . 'includes/functions-templates.php';
require_once WTAI_ABSPATH . 'includes/functions-rest.php';
require_once WTAI_ABSPATH . 'includes/functions-preview.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-api-services.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-transfer.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-installation.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-product-dashboard.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-global-settings.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-rest.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-frontend.php';
