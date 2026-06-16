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
		add_action( 'plugins_loaded', array( $this, 'get_userrole_and_capabilities' ) );
		add_filter( 'body_class', array( $this, 'add_class_based_on_os' ) );

		add_action( 'admin_head', array( $this, 'inline_style_menu_icon' ) );
		add_filter( 'wtai_fields', array( $this, 'get_fields_list' ) );
		add_filter( 'wtai_category_fields', array( $this, 'get_category_fields_list' ) );

		add_action( 'admin_init', array( $this, 'add_userrole_plus_caps' ) );

		// WPML functions.
		add_filter( 'wtai_language_code_by_product', array( $this, 'get_language_locale_by_product' ), 10, 3 );
		add_filter( 'wtai_language_code', array( $this, 'get_language_locale' ), 10, 2 );
		add_filter( 'wtai_language_active', array( $this, 'get_language_actives' ), 10 );

		// Translate user role names.
		add_filter( 'gettext_with_context', array( $this, 'translate_user_role_names' ), 10, 4 );

		add_action( 'woocommerce_new_product', array( $this, 'save_new_product_attributes' ), 10, 2 );
		add_action( 'woocommerce_update_product', array( $this, 'save_new_product_attributes' ), 10, 2 );

		add_filter( 'plugin_action_links', array( $this, 'plugin_action_links' ), 10, 2 );

		add_action( 'init', array( $this, 'admin_maybe_redirect' ), 20 );

		add_action( 'wtai_hide_notices', array( $this, 'hide_notices' ) );

		add_filter( 'wtai_language_code_by_category', array( $this, 'get_product_cat_term_locale' ), 10, 3 );

		// Archive generation for record.
		add_action( 'wp_trash_post', array( $this, 'archive_generate_record_product' ), 10, 1 );
		add_action( 'before_delete_post', array( $this, 'archive_generate_record_product' ), 10, 1 );
		add_action( 'delete_term', array( $this, 'archive_generate_record_category' ), 10, 3 );

		// When attachment is deleted.
		add_action( 'delete_attachment', array( $this, 'archive_generate_record_image' ), 10, 1 );

		// Redirect to default language if "all" is selected in the language dropdown for WPML and polylang.
		add_action( 'admin_init', array( $this, 'maybe_redirect_to_default_language' ) );
		add_action( 'admin_head', array( $this, 'maybe_hide_all_in_language_dropdown' ) );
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
			$lang = wtai_maybe_map_country_code( $lang );
			return trim( $lang );
		} else {
			$my_current_lang = apply_filters( 'wpml_current_language', null );
			if ( $my_current_lang ) {
				$wpml_active_languages = apply_filters( 'wpml_active_languages', null );
				if ( isset( $wpml_active_languages[ $my_current_lang ]['default_locale'] ) ) {
					$lang = trim( $wpml_active_languages[ $my_current_lang ]['default_locale'] );

					$lang = wtai_handling_for_special_language_code( $lang );
					$lang = wtai_maybe_map_country_code( $lang );
					return $lang;
				}
			}
		}

		if ( $do_language_mapping ) {
			$language_code = wtai_match_language_locale( $language_code );
		}

		$language_code = wtai_handling_for_special_language_code( $language_code );
		$language_code = wtai_maybe_map_country_code( $language_code );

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
					$language = wtai_maybe_map_country_code( $language );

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
						$language = wtai_maybe_map_country_code( $language );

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
		$language_code = wtai_maybe_map_country_code( $language_code );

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
	 * Add capability to user role.
	 */
	public function add_userrole_plus_caps() {
		// Get role editor reference capabilties.
		$editor_capabilities = array(
			'moderate_comments'             => true,
			'manage_categories'             => true,
			'manage_links'                  => true,
			'upload_files'                  => true,
			'unfiltered_html'               => true,
			'edit_posts'                    => true,
			'edit_others_posts'             => true,
			'edit_published_posts'          => true,
			'publish_posts'                 => true,
			'edit_pages'                    => true,
			'read'                          => true,
			'level_7'                       => true,
			'level_6'                       => true,
			'level_5'                       => true,
			'level_4'                       => true,
			'level_3'                       => true,
			'level_2'                       => true,
			'level_true'                    => true,
			'level_0'                       => true,
			'edit_others_pages'             => true,
			'edit_published_pages'          => true,
			'publish_pages'                 => true,
			'delete_pages'                  => true,
			'delete_others_pages'           => true,
			'delete_published_pages'        => true,
			'delete_posts'                  => true,
			'delete_others_posts'           => true,
			'delete_published_posts'        => true,
			'delete_private_posts'          => true,
			'edit_private_posts'            => true,
			'read_private_posts'            => true,
			'delete_private_pages'          => true,
			'edit_private_pages'            => true,
			'read_private_pages'            => true,
			'aioseo_page_analysis'          => true,
			'aioseo_page_general_settings'  => true,
			'aioseo_page_advanced_settings' => true,
			'aioseo_page_schema_settings'   => true,
			'aioseo_page_social_settings'   => true,
			'rank_math_site_analysis'       => true,
			'rank_math_onpage_analysis'     => true,
			'rank_math_onpage_general'      => true,
			'rank_math_onpage_snippet'      => true,
			'rank_math_onpage_social'       => true,
			'wpseo_bulk_edit'               => true,
			'wpseo_edit_advanced_metadata'  => true,
			'edit_others_product'           => true,
			'edit_others_products'          => true,
		);

		// Check wta role incase new capabilities change.
		$wtai_roles = array( 'writetext_ai_administrator', 'writetext_ai_editor', 'writetext_ai_contributor', 'writetext_ai_viewer', 'writetext_ai_reviewer' );
		foreach ( $wtai_roles as $wtai_role ) {
			$wtai_role_cap = get_role( $wtai_role );

			if ( $wtai_role_cap && ! is_wp_error( $wtai_role_cap ) ) {
				foreach ( $editor_capabilities as $editor_capability_key => $editor_capabilities_access ) {
					if ( ! $wtai_role_cap->has_cap( $editor_capability_key ) && $editor_capabilities_access ) {
						$wtai_role_cap->add_cap( $editor_capability_key );
					}
				}
			}
		}
	}

	/**
	 * Custom user role and capabilities for WTA.
	 */
	public function get_userrole_and_capabilities() {
		$refresh_roles = false;
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['WTARefreshRoles'] ) && '1' === $_GET['WTARefreshRoles'] ) {
			$refresh_roles = true;
		}

		// Check if custom user capability is set.
		$caps = array(
			'writeai_settings_page',
			'writeai_change_product_attr',
			'writeai_change_tone_style_audience',
			'writeai_change_number_of_words',
			'writeai_generate_text',
			'writeai_keywords',
			'writeai_orderproduct_details',
			'writeai_product_edit_text',
			'writeai_mark_reviewed',
			'writeai_transfer_generated_text',
			'writeai_select_localized_country',
			'writeai_view',
		);

		$roles = wtai_get_supported_user_roles();

		$has_missing_cap = false;
		foreach ( $roles as $role ) {
			$role_object = get_role( $role );
			if ( $role_object && ! is_wp_error( $role_object ) ) {
				foreach ( $caps as $cap ) {
					if ( ! $role_object->has_cap( $cap ) ) {
						if ( ( 'writetext_ai_editor' === $role || 'writetext_ai_contributor' === $role ) && 'writeai_settings_page' === $cap ) {
							// Skip missing cap for editor and contributor roles.
							continue;
						} elseif ( 'writetext_ai_contributor' === $role && ( 'writeai_mark_reviewed' === $cap || 'writeai_transfer_generated_text' === $cap ) ) {
							// Skip missing cap for contributor roles.
							continue;
						} else {
							$has_missing_cap = true;
						}
					}
				}
			} else {
				$has_missing_cap = true;
			}
		}

		// Force refresh cap if there is missing cap.
		if ( $has_missing_cap ) {
			$refresh_roles = true;
		}

		$roles_set = get_option( 'wtai_userrole', '' );
		if ( ! $roles_set || $refresh_roles ) {
			$editor_capabilities = array(
				'moderate_comments'             => true,
				'manage_categories'             => true,
				'manage_links'                  => true,
				'upload_files'                  => true,
				'unfiltered_html'               => true,
				'edit_posts'                    => true,
				'edit_others_posts'             => true,
				'edit_published_posts'          => true,
				'publish_posts'                 => true,
				'edit_pages'                    => true,
				'read'                          => true,
				'level_7'                       => true,
				'level_6'                       => true,
				'level_5'                       => true,
				'level_4'                       => true,
				'level_3'                       => true,
				'level_2'                       => true,
				'level_true'                    => true,
				'level_0'                       => true,
				'edit_others_pages'             => true,
				'edit_published_pages'          => true,
				'publish_pages'                 => true,
				'delete_pages'                  => true,
				'delete_others_pages'           => true,
				'delete_published_pages'        => true,
				'delete_posts'                  => true,
				'delete_others_posts'           => true,
				'delete_published_posts'        => true,
				'delete_private_posts'          => true,
				'edit_private_posts'            => true,
				'read_private_posts'            => true,
				'delete_private_pages'          => true,
				'edit_private_pages'            => true,
				'read_private_pages'            => true,
				'aioseo_page_analysis'          => true,
				'aioseo_page_general_settings'  => true,
				'aioseo_page_advanced_settings' => true,
				'aioseo_page_schema_settings'   => true,
				'aioseo_page_social_settings'   => true,
				'rank_math_site_analysis'       => true,
				'rank_math_onpage_analysis'     => true,
				'rank_math_onpage_general'      => true,
				'rank_math_onpage_snippet'      => true,
				'rank_math_onpage_social'       => true,
				'wpseo_bulk_edit'               => true,
				'wpseo_edit_advanced_metadata'  => true,
			);

			add_role(
				'writetext_ai_administrator',
				__( 'WriteText.ai Administrator', 'writetext-ai' ),
				array_merge(
					$editor_capabilities,
					array(
						'writeai_settings_page'            => true,
						'writeai_change_product_attr'      => true,
						'writeai_change_tone_style_audience' => true,
						'writeai_change_number_of_words'   => true,
						'writeai_generate_text'            => true,
						'writeai_keywords'                 => true,
						'writeai_orderproduct_details'     => true,
						'writeai_product_edit_text'        => true,
						'writeai_mark_reviewed'            => true,
						'writeai_transfer_generated_text'  => true,
						'writeai_select_localized_country' => true,
						'writeai_view'                     => true,
					)
				)
			);

			add_role(
				'writetext_ai_editor',
				__( 'WriteText.ai Editor', 'writetext-ai' ),
				array_merge(
					$editor_capabilities,
					array(
						'writeai_change_product_attr'      => true,
						'writeai_change_tone_style_audience' => true,
						'writeai_change_number_of_words'   => true,
						'writeai_generate_text'            => true,
						'writeai_keywords'                 => true,
						'writeai_orderproduct_details'     => true,
						'writeai_product_edit_text'        => true,
						'writeai_mark_reviewed'            => true,
						'writeai_transfer_generated_text'  => true,
						'writeai_select_localized_country' => true,
						'writeai_view'                     => true,
					)
				)
			);

			add_role(
				'writetext_ai_contributor',
				__( 'WriteText.ai Contributor', 'writetext-ai' ),
				array_merge(
					$editor_capabilities,
					array(
						'writeai_change_product_attr'      => true,
						'writeai_change_tone_style_audience' => true,
						'writeai_change_number_of_words'   => true,
						'writeai_generate_text'            => true,
						'writeai_keywords'                 => true,
						'writeai_orderproduct_details'     => true,
						'writeai_product_edit_text'        => true,
						'writeai_select_localized_country' => true,
						'writeai_view'                     => true,
					)
				)
			);

			add_role(
				'writetext_ai_reviewer',
				__( 'WriteText.ai Reviewer', 'writetext-ai' ),
				array_merge(
					$editor_capabilities,
					array(
						'writeai_mark_reviewed' => true,
						'writeai_view'          => true,
					)
				)
			);

			add_role(
				'writetext_ai_viewer',
				__( 'WriteText.ai Viewer', 'writetext-ai' ),
				array_merge(
					$editor_capabilities,
					array(
						'writeai_view' => true,
					)
				)
			);

			// Add new roles for backward compatibility.
			$wtai_roles = array( 'writetext_ai_administrator', 'writetext_ai_editor', 'writetext_ai_contributor' );
			foreach ( $wtai_roles as $wtai_role ) {
				$role = get_role( $wtai_role );
				$role->add_cap( 'writeai_select_localized_country' );
			}

			update_option( 'wtai_userrole', true );
		}

		// Additional capability for admin user role in multisite.
		$roles_set_multisite = get_option( 'wtai_userrole_multisite', '' );
		if ( ( is_multisite() && ! $roles_set_multisite ) || $refresh_roles ) {
			$role = get_role( 'administrator' );

			if ( $role ) {
				foreach ( $caps as $cap ) {
					$role->add_cap( $cap );
				}
			}

			update_option( 'wtai_userrole_multisite', true );
		}

		// Add writetext_ai_administrator role capabilities to shop_manager role.
		$role = get_role( 'shop_manager' );
		if ( $role ) {
			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}

		// For all other roles that is not supported by the plugin, add the capabilities to the viewer role.
		global $wp_roles;
		$current_roles = $wp_roles->get_names();

		foreach ( $current_roles as $role_name => $role_data ) {
			if ( ! in_array( $role_name, $roles, true ) ) {
				$role = get_role( $role_name );
				if ( $role && $role->has_cap( 'read' ) && $role->has_cap( 'read_product' ) ) {
					$role->add_cap( 'writeai_view' );
				}
			}
		}
	}

	/**
	 * Add body class based on OS.
	 *
	 * @param array $classes Array of body classes.
	 */
	public function add_class_based_on_os( $classes ) {
		$agent           = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$server_software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '';

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( strpos( $agent, 'Trident/7.0;' ) !== false || strpos( $agent, 'Edge' ) !== false ) {
			$classes[] = 'wp_browser_ie';
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( strpos( $server_software, 'Ubuntu' ) || strpos( $agent, 'Linux' ) ) {
			$classes[] = 'wp_os_ubuntu_linux';
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( strpos( $agent, 'Mac OS' ) !== false ) {
			$classes[] = 'wp_os_mac';
		}

		return $classes;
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
	 * Product text style, tones and audiences.
	 *
	 * @param string $product_id Product ID.
	 * @param string $form Form.
	 * @param array  $fields Text fields.
	 * @param bool   $is_bulk_popup Is for bulk popup div.
	 * @param string $form_suffix Form suffix.
	 */
	public function get_product_text_style_tone_audiences( $product_id = '', $form = '', $fields = array(), $is_bulk_popup = false, $form_suffix = '' ) {
		$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

		$texts = array(
			'tones'     => __( 'Select tones', 'writetext-ai' ),
			'styles'    => __( 'Select style', 'writetext-ai' ),
			'audiences' => __( 'Select audiences', 'writetext-ai' ),
		);

		if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
			$texts = array(
				'tones'     => __( 'Set default tones', 'writetext-ai' ),
				'styles'    => __( 'Set default style', 'writetext-ai' ),
				'audiences' => __( 'Set default audiences', 'writetext-ai' ),
			);
		}

		$current_user_id = get_current_user_id();

		if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
			$tones_user_pref    = array();
			$style_user_pref    = array();
			$audience_user_pref = array();
			$custom_tones_cb    = '';
			$custom_tones_text  = '';
			$custom_styles_cb   = '';
			$custom_styles_text = '';
		} else {
			$tones_user_pref    = wtai_get_user_meta( $current_user_id, 'wtai_tones_options_user_preference', true );
			$style_user_pref    = wtai_get_user_meta( $current_user_id, 'wtai_styles_options_user_preference', true );
			$audience_user_pref = wtai_get_user_meta( $current_user_id, 'wtai_audiences_options_user_preference', true );

			$custom_tones_cb    = wtai_get_user_meta( $current_user_id, 'wtai_tones_custom_user_preference', true );
			$custom_tones_text  = wtai_get_user_meta( $current_user_id, 'wtai_tones_custom_text_user_preference', true );
			$custom_styles_cb   = wtai_get_user_meta( $current_user_id, 'wtai_styles_custom_user_preference', true );
			$custom_styles_text = wtai_get_user_meta( $current_user_id, 'wtai_styles_custom_text_user_preference', true );
		}

		$extra_wrap_class = '';
		$bulk_wrap_title  = '';
		if ( $is_bulk_popup ) {
			$extra_wrap_class = ' wtai-product-tonestyles-container-bulk ';
		}

		if ( ! wtai_current_user_can( 'writeai_change_tone_style_audience' ) ) {
			$extra_wrap_class .= ' wtai-not-allowed-element ';
		}

		$html = '<div class="wtai-product-container wtai-product-tonestyles-container ' . $extra_wrap_class . '" ' . $bulk_wrap_title . ' >';
		if ( $form ) {
			$html .= '<div class="wtai-product-form-container">';
		}

		$force_check_type      = false;
		$is_doing_installation = false;
		if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
			$force_check_type      = true;
			$is_doing_installation = true;
		}

		$bulk_user_preference = array();
		if ( $is_bulk_popup ) {
			$bulk_user_preference = wtai_get_product_bulk_generate_user_preference();

			if ( ! $custom_tones_text ) {
				$custom_tones_text = $bulk_user_preference['custom_tone_text'];
			}

			if ( '' !== $custom_tones_text ) {
				$custom_tones_cb = 1;
			}

			if ( ! $custom_styles_text ) {
				$custom_styles_text = $bulk_user_preference['custom_style_text'];
			}

			if ( '' !== $custom_styles_text ) {
				$custom_styles_cb = 1;
			}
		}

		$trigger_class = 'wtai-product-all-trigger';
		foreach ( $texts as $type => $label ) {
			if ( ! empty( $fields ) && ! in_array( $type, $fields, true ) ) {
				continue;
			}

			$lists = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( $type ), $force_check_type );

			$product_values = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( $type ) );

			if ( $form && 'tones' === $type ) {
				if ( '' !== $custom_tones_cb && '' !== $custom_tones_text ) {
					$product_values = array();
				} elseif ( ! empty( $tones_user_pref[0] ) ) {
					$product_values = $tones_user_pref;
				}

				$trigger_class = 'product_not_all_trigger';
			}

			if ( $is_bulk_popup ) {
				$product_values = $bulk_user_preference[ $type ];
			}

			$api_default_values = array();
			if ( $is_doing_installation ) {
				if ( isset( $lists[ ucfirst( $type ) . '_defaults' ] ) ) {
					$api_default_values = $lists[ ucfirst( $type ) . '_defaults' ];

					unset( $lists[ ucfirst( $type ) . '_defaults' ] );
				}
			} elseif ( isset( $lists[ ucfirst( $type ) . '_defaults' ] ) ) {
					unset( $lists[ ucfirst( $type ) . '_defaults' ] );
			}

			if ( $form && 'styles' === $type ) {
				if ( '' !== $custom_styles_cb && '' !== $custom_styles_text ) {
					$product_values = '';
				} elseif ( $style_user_pref ) {
					$product_values = $style_user_pref;
				}
			}

			if ( $form && 'audiences' === $type ) {
				$trigger_class = 'product_not_all_trigger';

				if ( $audience_user_pref ) {
					$product_values = $audience_user_pref;
				}
			}

			$html .= '<div class="wtai-product-wrap ' . $trigger_class . ' wtai-product-' . $type . '-wrap">';
			$html .= '<span class="wtai-product-label-text">' . $label . '</span>';

			if ( ! $form && 'styles' !== $type ) {
				$select_all_suffix_name = '';
				$select_all_suffix_id   = '';
				if ( '' !== $form_suffix ) {
					$select_all_suffix_name = '_' . $form_suffix;
					$select_all_suffix_id   = '-' . $form_suffix;
				} elseif ( $is_bulk_popup ) {
					$select_all_suffix_name = '_bulk';
					$select_all_suffix_id   = '-bulk';
				}

				$html .= '<div class="wtai-label-select-all-wrap"><label for="wtai-select-all-' . $type . $select_all_suffix_id . '"><input type="checkbox" name="wtai_select_all_' . $type . $select_all_suffix_name . '" id="wtai-select-all-' . $type . $select_all_suffix_id . '" class="wtai-product-cb-all" data-type="' . $type . '" />' . __( 'Select all', 'writetext-ai' ) . '</label></div>';
			}

			if ( 'form_audience' === $form ) {
				$html .= '<span class="wtai-reset-wrapper"><a class="wtai-reset" href="#">' . __( 'Reset', 'writetext-ai' ) . '</a></span>';
			}

			if ( $lists ) {
				foreach ( $lists as $list_key => $list_label ) {

					$selected = '';
					if ( in_array( strtolower( $type ), array( 'tones', 'audiences' ), true ) ) {
						if ( is_array( $product_values ) &&
							! empty( $product_values ) &&
							in_array( $list_key, $product_values, true ) ) {
							$selected = 'checked';
						}
					} else {
						$selected = ( $product_values && $list_key === $product_values ) ? 'checked' : '';
					}

					// Set defaults from api if doing installation.
					if ( $is_doing_installation && $api_default_values ) {
						$selected = in_array( $list_key, $api_default_values, true ) ? 'checked' : '';
					}

					if ( 'styles' === $type ) {
						$input_type = 'radio';
						$name       = 'wtai_installation_styles';

						if ( '' !== $form_suffix ) {
							$name .= '_' . $form_suffix;
						}
					} elseif ( 'tones' === $type ) {
						$input_type = 'checkbox';
						$name       = 'wtai_installation_tones[]';

						if ( '' !== $form_suffix ) {
							$name .= 'wtai_installation_tones_' . $form_suffix . '[]';
						}
					} elseif ( 'audiences' === $type ) {
						$input_type = 'checkbox';
						$name       = 'wtai_installation_audiences[]';

						if ( '' !== $form_suffix ) {
							$name .= 'wtai_installation_audiences_' . $form_suffix . '[]';
						}
					}

					$html .= '<div class="wtai-product-item wtai-product-' . $type . '-item">';

					$disallowed_combination_tooltip     = wtai_get_disallowed_combination_tooltip_message( $list_key, $type );
					$disallowed_combination_tooltip_msg = '';
					$has_tooltip_class                  = '';
					if ( $disallowed_combination_tooltip ) {
						$tooltip_class_name = 'tooltip-generate-filter';
						if ( $is_bulk_popup ) {
							$tooltip_class_name = 'bulk-tooltip-generate-filter';
						}
						$has_tooltip_class                  = $tooltip_class_name . ' has-tooltip';
						$disallowed_combination_tooltip_msg = '<span class="wtai-disallowed-comb-tooltip" >' . implode( '<br>', $disallowed_combination_tooltip ) . '</span>';
					}

					if ( 'radio' === $input_type ) {
						$html .= '<label class="' . $has_tooltip_class . '" title="' . esc_attr( $disallowed_combination_tooltip_msg ) . '" ><span><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $name ) . '" class="wtai-product-cb wtai-product-' . esc_attr( $type ) . '-cb" value="' . esc_attr( $list_key ) . '" ' . esc_attr( $selected ) . ' data-type="' . esc_attr( $type ) . '" /></span><span>' . $list_label . '</span></label>';
					} else {
						$html .= '<label class="' . $has_tooltip_class . '" title="' . esc_attr( $disallowed_combination_tooltip_msg ) . '" ><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $name ) . '" class="wtai-product-cb wtai-product-' . esc_attr( $type ) . '-cb" value="' . esc_attr( $list_key ) . '" ' . esc_attr( $selected ) . ' data-type="' . esc_attr( $type ) . '" />' . $list_label . '</label>';
					}

					$html .= '</div>';
				}
			}

			if ( ( $form || $is_bulk_popup ) && 'tones' === $type ) {
				if ( isset( $custom_tones_cb ) && '' !== $custom_tones_cb && '' !== $custom_tones_text ) {
					$selected          = 'checked';
					$custom_tones_text = $custom_tones_text;
				} else {
					$selected          = '';
					$custom_tones_text = '';
				}

				$custom_tones_text_length = mb_strlen( $custom_tones_text, 'UTF-8' );

				$premium_badge_tone   = '';
				$disable_custom_tone  = '';
				$readonly_custom_tone = '';

				$custom_tone_name             = 'wtai_custom_tone_cb';
				$custom_tone_id               = 'wtai-custom-tone-cb';
				$custom_tone_placeholder_text = __( 'Write your specific tone...', 'writetext-ai' );
				if ( '' !== $form_suffix ) {
					$custom_tone_name            .= '_' . $form_suffix;
					$custom_tone_id              .= '-' . $form_suffix;
					$custom_tone_placeholder_text = '';
				} elseif ( $is_bulk_popup ) {
					$custom_tone_name            .= '-bulk';
					$custom_tone_id              .= '-bulk';
					$custom_tone_placeholder_text = '';
				}

				$input_type = 'checkbox';
				$html      .= '<div class="wtai-product-item wtai-product-tones-item">
					<label for="' . esc_attr( $custom_tone_id ) . '" class="wtai-char-count-parent-wrap wtai-custom-tone-wrap" ><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $custom_tone_name ) . '" 
						class="wtai-custom-tone-cb" data-type="custom-tone" id="' . $custom_tone_id . '" value="wtaCustom" ' . esc_attr( $selected ) . ' ' . esc_attr( $disable_custom_tone ) . ' /><span class="wtai-custom-headline-span-title" >' . __( 'Custom', 'writetext-ai' ) . '</span>' . $premium_badge_tone . '<br />
						<input class="wtai-custom-tone-text wtai-max-length-field" id="wtai-custom-tone-text" name="wtai_custom_tone_text" value="' . esc_attr( $custom_tones_text ) . '" type="text" data-type="tone" 
						data-maxtext="' . $global_rule_fields['maxCustomToneLength'] . '" 
						maxlength="' . $global_rule_fields['maxCustomToneLength'] . '" 
						placeholder="' . $custom_tone_placeholder_text . '" ' . esc_attr( $readonly_custom_tone ) . ' />
						<div class="wtai-char-count-wrap"><span class="wtai-char-count">' . $custom_tones_text_length . '</span>/<span class="wtai-max-count">' . $global_rule_fields['maxCustomToneLength'] . '</span> ' . __( ' Char', 'writetext-ai' ) . '</div>
					</label>
					</div>';
			}

			if ( ( $form || $is_bulk_popup ) && 'styles' === $type ) {
				$input_type = 'radio';

				if ( isset( $custom_styles_cb ) && '' !== $custom_styles_cb && ! empty( $custom_styles_text ) ) {
					$selected           = 'checked';
					$custom_styles_text = $custom_styles_text;

				} else {
					$selected           = '';
					$custom_styles_text = '';
				}

				$custom_styles_text_length = mb_strlen( $custom_styles_text, 'UTF-8' );

				$premium_badge_style   = '';
				$disable_custom_style  = '';
				$readonly_custom_style = '';

				$custom_style_name             = 'wtai_custom_style_cb';
				$custom_style_id               = 'wtai-custom-style-cb';
				$custom_style_placeholder_text = __( 'Write your specific style...', 'writetext-ai' );
				if ( '' !== $form_suffix ) {
					$custom_style_name            .= '_' . $form_suffix;
					$custom_style_id              .= '-' . $form_suffix;
					$custom_style_placeholder_text = '';
				} elseif ( $is_bulk_popup ) {
					$custom_style_name            .= '-bulk';
					$custom_style_id              .= '-bulk';
					$custom_style_placeholder_text = '';
				}

				$html .= '<div class="wtai-product-item wtai-product-styles-item">
							<label for="' . esc_attr( $custom_style_id ) . '" class="wtai-char-count-parent-wrap wtai-custom-style-wrap" ><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $custom_style_name ) . '" 
								class="wtai-custom-style-cb" data-type="custom-style" id="' . esc_attr( $custom_style_id ) . '" value="wtaCustom" ' . esc_attr( $selected ) . ' ' . esc_attr( $disable_custom_style ) . ' /><span class="wtai-custom-headline-span-title" >' . __( 'Custom', 'writetext-ai' ) . '</span>' . $premium_badge_style . '<br />
								<input class="wtai-custom-style-text wtai-max-length-field" id="wtai-custom-style-text" type="text" name="wtai_custom_style_text" value="' . esc_attr( $custom_styles_text ) . '" data-type="style" 
								data-maxtext="' . $global_rule_fields['maxCustomStyleLength'] . '" 
								maxlength="' . $global_rule_fields['maxCustomStyleLength'] . '" 
								placeholder="' . $custom_style_placeholder_text . '" ' . esc_attr( $readonly_custom_style ) . ' />
								<div class="wtai-char-count-wrap"><span class="wtai-char-count">' . $custom_styles_text_length . '</span>/<span class="wtai-max-count">' . $global_rule_fields['maxCustomStyleLength'] . '</span> ' . __( ' Char', 'writetext-ai' ) . '</div>
							</label>
						</div>';
			}

			$html .= '</div>';
		}

		if ( $form ) {
			if ( 'form_audience' === $form ) {
				$premium_badge_audience      = '';
				$premium_badge_audience_text = '';

				$html     .= '<div class="wtai-suggested-audience-container">';
					$html .= '<div class="wtai-suggested-audience-input-container wtai-char-count-parent-wrap">
						<input class="wtai-input-text-suggested-audiance wtai-max-length-field" type="text" 
						data-maxtext="' . $global_rule_fields['maxCustomAudienceLength'] . '" 
						maxlength="' . $global_rule_fields['maxCustomAudienceLength'] . '" 
						data-type="' . wtai_get_current_page_type() . '" 
						placeholder="' . __( 'Write your specific target market here', 'writetext-ai' ) . '..."  /> ' . $premium_badge_audience_text .
						'<div class="wtai-char-count-wrap"><span class="wtai-char-count">0</span>/<span class="wtai-max-count">' . $global_rule_fields['maxCustomAudienceLength'] . '</span> ' . __( ' Char', 'writetext-ai' ) . '</div>
						</div>';
					$html .= '<span class="wtai-product-label-text"><span class="wtai-product-label-text-display" >' . __( 'Target market (optional)', 'writetext-ai' ) . '</span>' . $premium_badge_audience . '</span>';
					$html .= '<span class="wtai-regenerate-audience-wrapper"><a class="wtai-regenerate-audience" href="#">' . __( 'Regenerate', 'writetext-ai' ) . '</a></span>';
					$html .= '<div class="wtai-suggested-audience-list-wrap" ><ul class="wtai-post-data suggested_audience-list" data-postfield="suggested_audience">';
					$html .= '<li><span class="typing-cursor">&nbsp;</span></li>';
					$html .= '</ul></div>';
				$html     .= '</div>';
			}
			$html .= '</div>';
			if ( 'form_style_tone' === $form ) {
				$highlight_pronoun_html = '';
				if ( wtai_is_formal_informal_lang_supported() ) {
					ob_start();
					?>
					<div class="wtai-highlight-incorrect-pronouns-wrap" >
						<label class="wtai-highlight-incorrect-pronouns-label" >
							<input type="checkbox" id="wtai-highlight-incorrect-pronouns-cb" name="wtai-highlight-incorrect-pronouns-cb" class="wtai-highlight-incorrect-pronouns-cb" value="1" />
							<span><?php echo wp_kses( __( 'Highlight potentially incorrect pronouns', 'writetext-ai' ), 'post' ); ?></span>
						</label>
					</div>
					<?php
					$highlight_pronoun_html = ob_get_clean();
				}

				$html .= '<div class="wtai-product-cta-item">';
				$html .= '<div class="wtai-reset-wrapper"><a class="wtai-reset" href="#">' . __( 'Reset', 'writetext-ai' ) . '</a></div>';
				$html .= '<div class="wtai-language-formal-field wtai-post-data" data-postfield="language_formal_field">' . $highlight_pronoun_html . '</div>';

				$html .= '</div>';
			}
		}

		$html .= '</div>';
		return $html;
	}

	/**
	 * Product text tones.
	 *
	 * @param string $product_id Product ID.
	 * @param string $form Form.
	 * @param array  $fields Text fields.
	 */
	public function get_product_text_tones( $product_id = '', $form = '', $fields = array() ) {
		$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

		$texts = array(
			'tones' => __( 'Tones', 'writetext-ai' ),
		);
		$html  = '<div class="wtai-product-container wtai-product-tonestyles-container">';
		if ( $form ) {
			$html .= '<div class="wtai-product-form-container">';
		}

		$custom_tones_cb   = apply_filters( 'wtai_global_settings', 'wtai_custom_tone_cb' );
		$custom_tones_text = apply_filters( 'wtai_global_settings', 'wtai_custom_tone_text' );

		foreach ( $texts as $type => $label ) {
			if ( ! empty( $fields ) && ! in_array( $type, $fields, true ) ) {
				continue;
			}
			$lists = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( $type ), '' );

			if ( isset( $lists[ ucfirst( $type ) . '_defaults' ] ) ) {
				unset( $lists[ ucfirst( $type ) . '_defaults' ] );
			}

			$product_values = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( $type ) );

			$html .= '<div class="wtai-product-wrap wtai-product-all-trigger wtai-product-' . $type . '-wrap">';

			$html .= '<div class="wtai-label-select-all-wrap">
						<label for="wtai-select-all-' . $type . '"><input type="checkbox" name="wtai_select_all_' . $type . '" id="wtai-select-all-' . $type . '" class="wtai-product-cb-all" />' . __( 'Select all', 'writetext-ai' ) . '</label>
					</div>';
			if ( 'form_audience' === $form ) {
				$html .= '<span class="wtai-reset-wrapper"><a class="wtai-reset" href="#">' . __( 'Reset', 'writetext-ai' ) . '</a></span>';
			}
			foreach ( $lists as $list_key => $list_label ) {
				$selected = '';
				if ( in_array( strtolower( $type ), array( 'tones', 'audiences' ), true ) ) {
					if ( is_array( $product_values ) &&
						! empty( $product_values ) &&
						in_array( $list_key, $product_values, true ) ) {
						$selected = 'checked';
					}
				} else {
					$selected = ( $product_values && $list_key === $product_values ) ? 'checked' : '';
				}

				if ( 1 === intval( $custom_tones_cb ) && '' !== $custom_tones_text ) {
					$selected = '';
				}

				if ( 'styles' === $type ) {
					$input_type = 'radio';
					$name       = 'wtai_installation_styles';
				} elseif ( 'tones' === $type ) {
					$input_type = 'checkbox';
					$name       = 'wtai_installation_tones[]';
				} elseif ( 'audiences' === $type ) {
					$input_type = 'checkbox';
					$name       = 'wtai_installation_audiences[]';
				}
				$html .= '<div class="wtai-product-item wtai-product-' . $type . '-item">';

				$disallowed_combination_tooltip     = wtai_get_disallowed_combination_tooltip_message( $list_key, $type );
				$disallowed_combination_tooltip_msg = '';
				$has_tooltip_class                  = '';
				if ( $disallowed_combination_tooltip ) {
					$has_tooltip_class                  = 'tooltip-generate-filter has-tooltip';
					$disallowed_combination_tooltip_msg = '<span class="wtai-disallowed-comb-tooltip" >' . implode( '<br>', $disallowed_combination_tooltip ) . '</span>';
				}

				if ( 'radio' === $input_type ) {
					$html .= '<label class="' . esc_attr( $has_tooltip_class ) . '" title="' . esc_attr( $disallowed_combination_tooltip_msg ) . '" ><span><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $name ) . '" class="wtai-product-cb wtai-product-' . esc_attr( $type ) . '-cb" value="' . esc_attr( $list_key ) . '" ' . esc_attr( $selected ) . ' /></span><span>' . $list_label . '</span></label>';
				} else {
					$html .= '<label class="' . esc_attr( $has_tooltip_class ) . '" title="' . esc_attr( $disallowed_combination_tooltip_msg ) . '" ><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $name ) . '" class="wtai-product-cb wtai-product-' . esc_attr( $type ) . '-cb" value="' . esc_attr( $list_key ) . '" ' . esc_attr( $selected ) . ' />' . $list_label . '</label>';
				}
				$html .= '</div>';
			}

			// Custom tone.
			$disable_custom_tone          = '';
			$readonly_custom_tone         = '';
			$premium_badge_tone           = '';
			$custom_tone_name             = 'wtai_custom_tone_cb';
			$custom_tone_id               = 'wtai-custom-tone-cb';
			$custom_tone_placeholder_text = __( 'Write your specific tone...', 'writetext-ai' );
			$input_type                   = 'checkbox';
			$custom_tones_text_length     = mb_strlen( $custom_tones_text, 'UTF-8' );

			$custom_tone_selected = '';
			if ( 1 === intval( $custom_tones_cb ) ) {
				$custom_tone_selected = 'checked';
			}

			$html .= '<div class="wtai-product-item wtai-product-tones-item wtai-product-tones-item-custom wtai-product-item-custom-wrap">
				<label for="' . esc_attr( $custom_tone_id ) . '" class="wtai-char-count-parent-wrap wtai-custom-tone-wrap" ><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $custom_tone_name ) . '" 
					class="wtai-custom-tone-cb" data-type="custom-tone" id="' . $custom_tone_id . '" value="1" ' . esc_attr( $custom_tone_selected ) . ' ' . esc_attr( $disable_custom_tone ) . ' /><span class="wtai-custom-headline-span-title" >' . __( 'Custom', 'writetext-ai' ) . '</span>' . $premium_badge_tone . '
					<input class="wtai-custom-tone-text wtai-max-length-field" id="wtai-custom-tone-text" name="wtai_custom_tone_text" value="' . esc_attr( $custom_tones_text ) . '" type="text" data-type="tone" 
					data-maxtext="' . $global_rule_fields['maxCustomToneLength'] . '" 
					maxlength="' . $global_rule_fields['maxCustomToneLength'] . '" 
					placeholder="' . $custom_tone_placeholder_text . '" ' . esc_attr( $readonly_custom_tone ) . ' />
					<div class="wtai-char-count-wrap"><span class="wtai-char-count">' . $custom_tones_text_length . '</span>/<span class="wtai-max-count">' . $global_rule_fields['maxCustomToneLength'] . '</span> ' . __( ' Char', 'writetext-ai' ) . '</div>
				</label>
				</div>';

			$html .= '</div>';
		}

		if ( $form ) {
			if ( 'form_style_tone' === $form ) {
				$highlight_pronoun_html = '';
				if ( wtai_is_formal_informal_lang_supported() ) {
					ob_start();
					?>
					<div class="wtai-highlight-incorrect-pronouns-wrap" >
						<label class="wtai-highlight-incorrect-pronouns-label" >
							<input type="checkbox" id="wtai-highlight-incorrect-pronouns-cb" name="wtai-highlight-incorrect-pronouns-cb" class="wtai-highlight-incorrect-pronouns-cb" value="1" />
							<span><?php echo wp_kses( __( 'Highlight potentially incorrect pronouns', 'writetext-ai' ), 'post' ); ?></span>
						</label>
					</div>
					<?php
					$highlight_pronoun_html = ob_get_clean();
				}

				$html .= '<div class="wtai-product-cta-item">';
				$html .= '<div class="wtai-reset-wrapper"><a class="wtai-reset" href="#">' . __( 'Reset', 'writetext-ai' ) . '</a></div>';
				$html .= '<div class="wtai-language-formal-field wtai-post-data" data-postfield="language_formal_field">' . $highlight_pronoun_html . '</div>';

				$html .= '</div>';
			}
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Product text styles.
	 *
	 * @param string $product_id Product ID.
	 * @param string $form Form.
	 * @param array  $fields Text fields.
	 */
	public function get_product_text_styles( $product_id = '', $form = '', $fields = array() ) {
		$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

		$texts = array(
			'styles' => 'Styles', // Internal label not used, no need to translate.
		);
		$html  = '<div class="wtai-product-container wtai-product-tonestyles-container">';
		if ( $form ) {
			$html .= '<div class="wtai-product-form-container">';
		}

		$custom_styles_text = apply_filters( 'wtai_global_settings', 'wtai_custom_style_text' );
		$custom_styles_cb   = apply_filters( 'wtai_global_settings', 'wtai_custom_style_cb' );

		foreach ( $texts as $type => $label ) {
			if ( ! empty( $fields ) && ! in_array( $type, $fields, true ) ) {
				continue;
			}
			$lists = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( $type ), '' );

			if ( isset( $lists[ ucfirst( $type ) . '_defaults' ] ) ) {
				unset( $lists[ ucfirst( $type ) . '_defaults' ] );
			}

			$product_values = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( $type ) );
			$html          .= '<div class="wtai-product-wrap wtai-product-' . $type . '-wrap">';

			if ( 'form_audience' === $form ) {
				$html .= '<span class="wtai-reset-wrapper"><a class="wtai-reset" href="#">' . __( 'Reset', 'writetext-ai' ) . '</a></span>';
			}
			foreach ( $lists as $list_key => $list_label ) {
				$selected = '';
				if ( in_array( strtolower( $type ), array( 'tones', 'audiences' ), true ) ) {
					if ( is_array( $product_values ) &&
						! empty( $product_values ) &&
						in_array( $list_key, $product_values, true ) ) {
						$selected = 'checked';
					}
				} else {
					$selected = ( $product_values && $list_key === $product_values ) ? 'checked' : '';
				}

				if ( 1 === intval( $custom_styles_cb ) && '' !== $custom_styles_text ) {
					$selected = '';
				}

				if ( 'styles' === $type ) {
					$input_type = 'radio';
					$name       = 'wtai_installation_styles';
				} elseif ( 'tones' === $type ) {
					$input_type = 'checkbox';
					$name       = 'wtai_installation_tones[]';
				} elseif ( 'audiences' === $type ) {
					$input_type = 'checkbox';
					$name       = 'wtai_installation_audiences[]';
				}

				$disallowed_combination_tooltip     = wtai_get_disallowed_combination_tooltip_message( $list_key, $type );
				$disallowed_combination_tooltip_msg = '';
				$has_tooltip_class                  = '';
				if ( $disallowed_combination_tooltip ) {
					$has_tooltip_class                  = 'tooltip-generate-filter has-tooltip';
					$disallowed_combination_tooltip_msg = '<span class="wtai-disallowed-comb-tooltip" >' . implode( '<br>', $disallowed_combination_tooltip ) . '</span>';
				}

				$html     .= '<div class="wtai-product-item wtai-product-' . esc_attr( $type ) . '-item">';
					$html .= '<label class="' . esc_attr( $has_tooltip_class ) . '" title="' . esc_attr( $disallowed_combination_tooltip_msg ) . '" ><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $name ) . '" class="wtai-product-cb wtai-product-' . esc_attr( $type ) . '-cb" value="' . esc_attr( $list_key ) . '" ' . esc_attr( $selected ) . ' />' . $list_label . '</label>';
				$html     .= '</div>';
			}

			// Custom style.
			$input_type                = 'radio';
			$custom_styles_text_length = mb_strlen( $custom_styles_text, 'UTF-8' );

			$custom_style_selected = '';
			if ( 1 === intval( $custom_styles_cb ) ) {
				$custom_style_selected = 'checked';
			}

			$premium_badge_style           = '';
			$disable_custom_style          = '';
			$readonly_custom_style         = '';
			$custom_style_name             = 'wtai_custom_style_cb';
			$custom_style_id               = 'wtai-custom-style-cb';
			$custom_style_placeholder_text = __( 'Write your specific style...', 'writetext-ai' );

			$html .= '<div class="wtai-product-item wtai-product-styles-item wtai-product-styles-item-custom wtai-product-item-custom-wrap">
							<label for="' . esc_attr( $custom_style_id ) . '" class="wtai-char-count-parent-wrap wtai-custom-style-wrap" ><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $custom_style_name ) . '" 
								class="wtai-custom-style-cb" data-type="custom-style" id="' . esc_attr( $custom_style_id ) . '" value="1" ' . esc_attr( $custom_style_selected ) . ' ' . esc_attr( $disable_custom_style ) . ' /><span class="wtai-custom-headline-span-title" >' . __( 'Custom', 'writetext-ai' ) . '</span>' . $premium_badge_style . '
								<input class="wtai-custom-style-text wtai-max-length-field" id="wtai-custom-style-text" type="text" name="wtai_custom_style_text" value="' . esc_attr( $custom_styles_text ) . '" data-type="style" 
								data-maxtext="' . $global_rule_fields['maxCustomStyleLength'] . '" 
								maxlength="' . $global_rule_fields['maxCustomStyleLength'] . '" 
								placeholder="' . $custom_style_placeholder_text . '" ' . esc_attr( $readonly_custom_style ) . ' />
								<div class="wtai-char-count-wrap"><span class="wtai-char-count">' . $custom_styles_text_length . '</span>/<span class="wtai-max-count">' . $global_rule_fields['maxCustomStyleLength'] . '</span> ' . __( ' Char', 'writetext-ai' ) . '</div>
							</label>
						</div>';

			$html .= '</div>';
		}
		if ( $form ) {
			if ( 'form_style_tone' === $form ) {
				$highlight_pronoun_html = '';
				if ( wtai_is_formal_informal_lang_supported() ) {
					ob_start();
					?>
					<div class="wtai-highlight-incorrect-pronouns-wrap" >
						<label class="wtai-highlight-incorrect-pronouns-label" >
							<input type="checkbox" id="wtai-highlight-incorrect-pronouns-cb" name="wtai-highlight-incorrect-pronouns-cb" class="wtai-highlight-incorrect-pronouns-cb" value="1" />
							<span><?php echo wp_kses( __( 'Highlight potentially incorrect pronouns', 'writetext-ai' ), 'post' ); ?></span>
						</label>
					</div>
					<?php
					$highlight_pronoun_html = ob_get_clean();
				}

				$html .= '<div class="wtai-product-cta-item">';
				$html .= '<div class="wtai-reset-wrapper"><a class="wtai-reset" href="#">' . __( 'Reset', 'writetext-ai' ) . '</a></div>';
				$html .= '<div class="wtai-language-formal-field wtai-post-data" data-postfield="language_formal_field">' . $highlight_pronoun_html . '</div>';
				$html .= '</div>';
			}
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Translate custom user role names.
	 *
	 * @param string $product_id Product ID.
	 * @param string $form Form.
	 * @param array  $fields Text fields.
	 */
	public function get_product_text_audiences( $product_id = '', $form = '', $fields = array() ) {
		$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

		$texts = array(
			'audiences' => __( 'Audience', 'writetext-ai' ),
		);
		$html  = '<div class="wtai-product-container wtai-product-tonestyles-container">';
		if ( $form ) {
			$html .= '<div class="wtai-product-form-container">';
		}
		$trigger_class = 'wtai-product-all-trigger';
		foreach ( $texts as $type => $label ) {
			if ( ! empty( $fields ) && ! in_array( $type, $fields, true ) ) {
				continue;
			}
			$lists = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( $type ), '' );

			if ( isset( $lists[ ucfirst( $type ) . '_defaults' ] ) ) {
				unset( $lists[ ucfirst( $type ) . '_defaults' ] );
			}

			$product_values = apply_filters( 'wtai_global_settings', 'wtai_installation_' . strtolower( $type ) );
			if ( 'form_audience' === $form ) {
				$trigger_class = 'product_not_all_trigger';
			}
			$html .= '<div class="wtai-product-wrap ' . $trigger_class . ' wtai-product-' . $type . '-wrap">';

			$html .= '<div class="wtai-label-select-all-wrap">
						<label for="wtai-select-all-' . $type . '"><input type="checkbox" name="wtai_select_all_' . $type . '" id="wtai-select-all-' . $type . '" class="wtai-product-cb-all" />' . __( 'Select all', 'writetext-ai' ) . '</label>
					  </div>';
			if ( 'form_audience' === $form ) {
				$html .= '<span class="wtai-reset-wrapper"><a class="wtai-reset" href="#">' . __( 'Reset', 'writetext-ai' ) . '</a></span>';
			}
			foreach ( $lists as $list_key => $list_label ) {
				$selected = '';
				if ( in_array( strtolower( $type ), array( 'tones', 'audiences' ), true ) ) {
					if ( is_array( $product_values ) &&
						! empty( $product_values ) &&
						in_array( $list_key, $product_values, true ) ) {
						$selected = 'checked';
					}
				} else {
					$selected = ( $product_values && $list_key === $product_values ) ? 'checked' : '';
				}

				if ( 'styles' === $type ) {
					$input_type = 'radio';
					$name       = 'wtai_installation_styles';
				} elseif ( 'tones' === $type ) {
					$input_type = 'checkbox';
					$name       = 'wtai_installation_tones[]';
				} elseif ( 'audiences' === $type ) {
					$input_type = 'checkbox';
					$name       = 'wtai_installation_audiences[]';
				}

				$disallowed_combination_tooltip     = wtai_get_disallowed_combination_tooltip_message( $list_key, $type );
				$disallowed_combination_tooltip_msg = '';
				$has_tooltip_class                  = '';
				if ( $disallowed_combination_tooltip ) {
					$has_tooltip_class                  = 'tooltip-generate-filter has-tooltip';
					$disallowed_combination_tooltip_msg = '<span class="wtai-disallowed-comb-tooltip" >' . implode( '<br>', $disallowed_combination_tooltip ) . '</span>';
				}

				$html     .= '<div class="wtai-product-item wtai-product-' . $type . '-item">';
					$html .= '<label class="' . esc_attr( $has_tooltip_class ) . '" title="' . esc_attr( $disallowed_combination_tooltip_msg ) . '" ><input type="' . esc_attr( $input_type ) . '" name="' . esc_attr( $name ) . '" class="wtai-product-cb wtai-product-' . esc_attr( $type ) . '-cb" value="' . esc_attr( $list_key ) . '" ' . esc_attr( $selected ) . ' />' . $list_label . '</label>';
				$html     .= '</div>';
			}
			$html .= '</div>';
		}
		if ( $form ) {
			if ( 'form_audience' === $form ) {
				$html     .= '<div class="wtai-suggested-audience-container">';
					$html .= '<input class="wtai-input-text-suggested-audiance wtai-max-length-field" type="text" 
								data-maxtext="' . $global_rule_fields['maxCustomAudienceLength'] . '" 
								maxlength="' . $global_rule_fields['maxCustomAudienceLength'] . '" 
								data-type="' . wtai_get_current_page_type() . '" 
								placeholder="' . __( 'Write your specific target market here', 'writetext-ai' ) . '..."  />';
					$html .= '<span class="wtai-product-label-text">' . __( 'Target market (optional)', 'writetext-ai' ) . '</span>';
					$html .= '<span class="wtai-regenerate-audience-wrapper"><a class="wtai-regenerate-audience" href="#">' . __( 'Regenerate', 'writetext-ai' ) . '</a></span>';
					$html .= '<div class="wtai-suggested-audience-list-wrap" ><ul class="wtai-post-data suggested_audience-list" data-postfield="suggested_audience">';
					$html .= '<li><span class="typing-cursor">&nbsp;</span></li>';
					$html .= '</ul></div>';
				$html     .= '</div>';
			}
			$html .= '</div>';

		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Translate custom user role names.
	 *
	 * @param string $translation Translation text.
	 * @param string $text Original text.
	 * @param int    $context Text context.
	 * @param int    $domain Text domain.
	 */
	public function translate_user_role_names( $translation, $text, $context, $domain ) {
		if ( ( 'writetext-ai' === $domain || 'default' === $domain ) && 'User role' === $context ) {
			// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction
			$translation_of_role = translate(
				// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
				$text,
				'writetext-ai'
			);
			if ( $translation_of_role ) {
				$translation = $translation_of_role;
			}
		}

		return $translation;
	}

	/**
	 * Show action links on the plugin screen.
	 *
	 * @param mixed  $actions Plugin Action links.
	 * @param string $plugin_file Plugin file.
	 *
	 * @return array
	 */
	public function plugin_action_links( $actions, $plugin_file ) {
		$new_actions = array();

		if ( WTAI_PLUGIN_BASENAME . '/writetext-ai.php' === $plugin_file ) {
			$settings_url = admin_url( 'admin.php?page=write-text-ai' );
			if ( 5 === intval( get_option( 'wtai_installation_step', 1 ) ) && wtai_current_user_can( 'writeai_settings_page' ) && wtai_has_api_base_url() ) {
				$settings_url = admin_url( 'admin.php?page=write-text-ai-settings' );
			}

			/* translators: %s: settings url */
			$new_actions['wtai_settings'] = sprintf( __( '<a href="%s">Settings</a>', 'writetext-ai' ), esc_url( $settings_url ) );
		}

		return array_merge( $new_actions, $actions );
	}

	/**
	 * Redirect to admin setup if accesing category and settings page directly.
	 */
	public function admin_maybe_redirect() {
		if ( is_admin() && is_user_logged_in() ) {
			$do_wtai_setup_redirect = false;
			// phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $_GET['page'] ) && ( 'write-text-ai-category' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) {
				if ( 5 === intval( get_option( 'wtai_installation_step', 1 ) ) && wtai_current_user_can( 'writeai_generate_text' ) && wtai_has_api_base_url() ) {
					$do_wtai_setup_redirect = false;
				} else {
					$do_wtai_setup_redirect = true;
				}

				// phpcs:ignore WordPress.Security.NonceVerification
				if ( wtai_has_user_role_access_viewer() && isset( $_GET['page'] ) && 'write-text-ai-category' === $_GET['page'] ) {
					$do_wtai_setup_redirect = false;
				}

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
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) {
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
						$lang_locale_found = wtai_maybe_map_country_code( $lang_locale_found );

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
				$lang_locale_found = wtai_maybe_map_country_code( $lang_locale_found );

				return $lang_locale_found;
			}
		}

		$default_language = wtai_get_language_code();
		$default_language = str_replace( '-', '_', $default_language );

		if ( $do_language_mapping ) {
			$default_language = wtai_match_language_locale( $default_language );
		}

		$default_language = wtai_handling_for_special_language_code( $default_language );
		$default_language = wtai_maybe_map_country_code( $default_language );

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
	 * Redirect to default language if "all" is selected in the language dropdown for WPML and polylang.
	 */
	public function maybe_redirect_to_default_language() {
		if ( $this->is_writetext_admin_page() ) {
			$current_language_code = '';
			if ( function_exists( 'pll_current_language' ) ) {
				$current_language_code = pll_current_language();
			} elseif ( function_exists( 'icl_get_current_language' ) ) {
				$current_language_code = icl_get_current_language();
			}

			// phpcs:ignore WordPress.Security.NonceVerification
			if ( wtai_is_multilingual_plugin_active() && ( ( isset( $_GET['lang'] ) && 'all' === $_GET['lang'] ) || ! $current_language_code ) ) {
				// Do redirect here.
				// Get default language.
				$default_language = wtai_get_language_code();
				$default_language = str_replace( '-', '_', $default_language );

				// Get the code only.
				$default_language_code = wtai_get_language_code_from_locale( $default_language );

				// phpcs:ignore WordPress.Security.NonceVerification
				$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

				$current_url = add_query_arg( array( 'page' => $current_page ), admin_url( 'admin.php' ) );
				$current_url = add_query_arg( array( 'lang' => $default_language_code ), $current_url );

				// Redirect to default language.
				wp_safe_redirect( $current_url );
				exit;
			}
		}
	}

	/**
	 * Hide "all" option in the language dropdown for WPML and polylang.
	 */
	public function maybe_hide_all_in_language_dropdown() {
		if ( $this->is_writetext_admin_page() && wtai_is_multilingual_plugin_active() ) {
			echo '<style type="text/css" >
				#wp-admin-bar-WPML_ALS #wp-admin-bar-WPML_ALS_all,
				#wp-admin-bar-languages #wp-admin-bar-all {
					display: none;	
				}
				</style>';
		}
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
			'write-text-ai-category',
		);

		return in_array( $page, $writetext_pages, true );
	}

	/**
	 * Get loader html markup.
	 */
	public function get_loader_html_temp_markup() {
		$user_id    = get_current_user_id();
		$user       = get_user_by( 'id', $user_id );
		$user_email = $user->user_email;

		ob_start();

		$button_class    = 'wtai-bulk-generate-cancel';
		$button          = __( 'Cancel', 'writetext-ai' );
		$request_id      = '';
		$show_more_class = '';
		?>
		<div class="wtai-loading-estimate-time-container wtai-loading-estimate-time-container-temp 
			wtai-loading-estimate-time-container-user-<?php echo esc_attr( $user_id ); ?> 
			wtai-loading-estimate-time-container-internal-{{WTAI_INTERNAL_ID}} 
			wtai-loading-estimate-time-container-generate wtai-ongoing " 
			data-product-ids="{{dataProductIDs}}" 
			data-is-own="yes" 
			data-user-id="<?php echo esc_attr( $user_id ); ?>" 
			data-request-id="<?php echo esc_attr( $request_id ); ?>"
		>
			<div class="wtai-loading-details-container wtai-d-flex wtai-ongoing">
				<div class="wtai-bulk-generate-check-ico-wrap">
					<span class="wtai-bulkgenerate-check-ico" ></span>
				</div>
				<div class="wtai-loading-header-details wtai-d-flex">
					<div class="wtai-bulk-generate-headline-txt-wrapper wtai-d-flex">
						<div class="wtai-loading-header-text">
							<span class="wtai-bulk-generate-headline-txt" >
								<span class="wtai-generate-headline-progress-txt"><?php echo wp_kses_post( __( 'Preparing for text generation...', 'writetext-ai' ) ); ?></span>
								<span class="wtai-estimated-time"></span>
							</span>							
						</div>
						<div class="wtai-loading-header-number">
							<span>
								<span class="wtai-loading-header-number-start">
									<?php echo wp_kses_post( __( '<span class="wtai-bulk-ko-processed-count">0</span> / <span class="wtai-bulk-ko-total-count" >{{endProductCount}}</span> processed ', 'writetext-ai' ) ); ?>
								</span>
								<span class="wtai-loading-header-number-end">
									<?php echo wp_kses_post( __( 'and <span class="wtai-bulk-ko-completed-count">0</span> successful', 'writetext-ai' ) ); ?>
								</span>
							</span>
							<span class="wtai-loading-header-number-failed">
							</span>
						</div>
					</div>

					<div class="wtai-bulk-generate-warning-text" >
						<span class="wtai-preparing-process-warning-text" >
							<span class="wtai-dark-text" ><?php echo wp_kses_post( __( 'The process is starting and may take a few minutes before you see activity.', 'writetext-ai' ) ); ?></span>
							<span><?php echo wp_kses_post( __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) ); ?></span>
						</span>
					</div>

					<span class="wtai-generate-username" ><?php echo wp_kses_post( $user_email ); ?></span>

					<div class="wtai-loading-loader-msg-wrapper">
						<div class="wtai-loading-loader-wrapper">
							<div class="wtai-main-loading" ></div>
						</div>
					</div>
				</div>
			</div>
			<div class="wtai-loading-actions-container" >
				<a href="#" data-request-id="<?php echo esc_attr( $request_id ); ?>" class="button wtai-action-bulk-generate <?php echo esc_attr( $button_class ); ?> disabled"><?php echo wp_kses_post( $button ); ?></a>
			</div>
		</div>

		<?php
		$generate_temp_html = ob_get_clean();

		// Get template for transfer.
		ob_start();
		$button_class = '';
		?>
		<div class="wtai-loading-estimate-time-container wtai-loading-estimate-time-container-temp 
			wtai-loading-estimate-time-container-user-<?php echo esc_attr( $user_id ); ?> wtai-loading-estimate-time-container-transfer wtai-ongoing" 
			data-product-ids="{{dataProductIDs}}" 
			data-is-own="yes" 
			data-user-id="<?php echo esc_attr( $user_id ); ?>" 
			data-user-email="{{userEmail}}" 
		>
			<div class="wtai-loading-details-container wtai-d-flex wtai-ongoing">
				<div class="wtai-bulk-generate-check-ico-wrap">
					<span class="wtai-bulkgenerate-check-ico" ></span>
				</div>
				<div class="wtai-loading-header-details wtai-d-flex">
					<div class="wtai-bulk-generate-headline-txt-wrapper wtai-d-flex">
						<div class="wtai-loading-header-text">
							<span class="wtai-bulk-generate-headline-txt" >
								<span class="wtai-generate-headline-progress-txt">{{progressText}}</span>
							</span>							
						</div>
						<div class="wtai-loading-header-number" style="display:none;" >
							<span>
								<span class="wtai-loading-header-number-start">
									<?php echo wp_kses_post( __( '<span class="wtai-bulk-ko-processed-count">{{startProductCount}}</span> / <span class="wtai-bulk-ko-total-count" >{{endProductCount}}</span> processed ', 'writetext-ai' ) ); ?>
								</span>
								<span class="wtai-loading-header-number-end">
								</span>
							</span>
						</div>
					</div>

					<div class="wtai-bulk-transfer-warning-text wtai-bulk-transfer-warning-text-1" >
						<span class="wtai-preparing-process-warning-text" >
							<span class="wtai-dark-text" ><?php echo wp_kses_post( __( 'The process is starting and may take a few minutes before you see activity.', 'writetext-ai' ) ); ?></span>
							<span><?php echo wp_kses_post( __( 'Please keep this page open and avoid reloading, closing, switching tabs, or minimizing until preparation is finished.', 'writetext-ai' ) ); ?></span>
						</span>
					</div>

					<div class="wtai-bulk-transfer-warning-text wtai-bulk-transfer-warning-text-2" >
						<span class="wtai-preparing-process-warning-text" >
							<span><?php echo wp_kses_post( __( 'Keep this tab open and active to ensure uninterrupted transfer.', 'writetext-ai' ) ); ?></span>
							<span class="wtai-dark-text" ><?php echo wp_kses_post( __( 'The process will pause if the tab is closed or goes idle, and resume automatically when reopened or reactivated.', 'writetext-ai' ) ); ?></span>
						</span>
					</div>

					<span class="wtai-generate-username" ><?php echo wp_kses_post( $user_email ); ?></span>

					<div class="wtai-loading-loader-msg-wrapper">
						<div class="wtai-loading-loader-wrapper">
							<div class="wtai-main-loading " ></div>
						</div>
					</div>
				</div>
			</div>
			<div class="wtai-loading-actions-container" >
				<a href="#" class="button wtai-action-bulk-transfer-cancel" ><?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?></a>
				<a href="#" class="button wtai-action-bulk-transfer button-primary disabled" style="display: none;" ><?php echo wp_kses_post( __( 'OK', 'writetext-ai' ) ); ?></a>
			</div>
		</div>

		<?php
		$transfer_temp_html = ob_get_clean();

		ob_start();
		?>
		<div class="wtai-single-loading-header-details wtai-d-flex hidden">
			<div class="wtai-single-loading-header">
				<div class="wtai-single-wtai-loading-header-text"><?php echo wp_kses_post( __( 'Generating text... 8', 'writetext-ai' ) ); ?></div>
			
				<div class="wtai-loading-loader-wrapper">
					<div class="wtai-main-loading"></div>
				</div>
				<div class="wtai-single-wtai-loading-header-number">
					<span>{{startProductCount}} / {{endProductCount}}</span> <?php echo wp_kses_post( __( 'product/s', 'writetext-ai' ) ); ?>
				</div>
			</div>	
			<div class="wtai-single-loading-actions-show-wrap ">
				<a href="#" class="wtai-loading-actions-show-hide-cta wtai-show" data-type="show"><?php echo wp_kses_post( __( 'See more', 'writetext-ai' ) ); ?></a>
			</div>
		</div>
		<?php
		$single_generate_temp_html = ob_get_clean();

		ob_start();
		?>
		<div class="wtai-single-loading-header-details wtai-d-flex hidden">
			<div class="wtai-single-loading-header">
				<div class="wtai-single-wtai-loading-header-text"><?php echo wp_kses_post( __( 'Transferring text...', 'writetext-ai' ) ); ?></div>
			
				<div class="wtai-loading-loader-wrapper">
					<div class="wtai-main-loading"></div>
				</div>
				<div class="wtai-single-wtai-loading-header-number"><span>{{startProductCount}} / {{endProductCount}}</span> <?php echo wp_kses_post( __( 'product/s', 'writetext-ai' ) ); ?></div>
			</div>	
			<div class="wtai-single-loading-actions-show-wrap ">
				<a href="#" class="wtai-loading-actions-show-hide-cta wtai-show" data-type="show"><?php echo wp_kses_post( __( 'See more', 'writetext-ai' ) ); ?></a>
			</div>
		</div>
		<?php
		$single_transfer_temp_html = ob_get_clean();

		$show_less_class = '';

		ob_start();
		?>
		<div class="wtai-see-more-less-wrapper">
			<div class="wtai-loading-actions-show-wrap <?php echo esc_attr( $show_more_class ); ?>" >
				<a href="#" class="wtai-loading-actions-show-hide-cta wtai-show" data-type="show" ><?php echo wp_kses_post( __( 'See more', 'writetext-ai' ) ); ?></a>
			</div>
			<div class="wtai-loading-actions-hide-wrap <?php echo esc_attr( $show_less_class ); ?>" >
				<a href="#" class="wtai-loading-actions-show-hide-cta wtai-less" data-type="hide" ><?php echo wp_kses_post( __( 'See less', 'writetext-ai' ) ); ?></a>
			</div>
		</div>
		<?php
		$see_more_hide_html = ob_get_clean();

		$output = array(
			'generate_temp_html'        => $generate_temp_html,
			'transfer_temp_html'        => $transfer_temp_html,
			'single_generate_temp_html' => $single_generate_temp_html,
			'single_transfer_temp_html' => $single_transfer_temp_html,
			'see_more_hide_html'        => $see_more_hide_html,
		);

		return $output;
	}
}

new WTAI_Init();
require_once WTAI_ABSPATH . 'includes/functions.php';
require_once WTAI_ABSPATH . 'includes/functions-product.php';
require_once WTAI_ABSPATH . 'includes/functions-bulk.php';
require_once WTAI_ABSPATH . 'includes/functions-category.php';
require_once WTAI_ABSPATH . 'includes/functions-user-preference.php';
require_once WTAI_ABSPATH . 'includes/functions-keyword.php';
require_once WTAI_ABSPATH . 'includes/functions-image.php';
require_once WTAI_ABSPATH . 'includes/functions-api.php';
require_once WTAI_ABSPATH . 'includes/functions-extension.php';
require_once WTAI_ABSPATH . 'includes/functions-language.php';
require_once WTAI_ABSPATH . 'includes/functions-templates.php';
require_once WTAI_ABSPATH . 'includes/functions-rest.php';
require_once WTAI_ABSPATH . 'includes/functions-preview.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-api-services.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-transfer.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-bulk-transfer.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-installation.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-product-keyword.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-product-single.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-bulk.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-product-dashboard.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-product-category.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-global-settings.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-cron.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-rest.php';
require_once WTAI_ABSPATH . 'includes/class-wtai-frontend.php';
