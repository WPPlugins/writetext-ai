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
 * Generate placeholders for prepared statements.
 *
 * @param array $values Values array.
 */
function wtai_generate_wpdb_prepare_placeholders_from_array( $values ) {
	$placeholders = array_map(
		function ( $item ) {
			return is_string( $item ) ? '%s' : ( is_float( $item ) ? '%f' : ( is_int( $item ) ? '%d' : '' ) );
		},
		$values
	);

	return '(' . join( ',', $placeholders ) . ')';
}

/**
 * Get current site language used in WP Settings.
 */
function wtai_get_site_language() {
	$locale = '';

	// If multisite, check options.
	if ( is_multisite() ) {
		// Don't check blog option when installing.
		if ( wp_installing() ) {
			$ms_locale = get_site_option( 'WPLANG' );
		} else {
			$ms_locale = get_option( 'WPLANG' );
			if ( false === $ms_locale ) {
				$ms_locale = get_site_option( 'WPLANG' );
			}
		}

		if ( false !== $ms_locale ) {
			$locale = $ms_locale;
		}
	} else {
		$db_locale = get_option( 'WPLANG' );
		if ( false !== $db_locale ) {
			$locale = $db_locale;
		}
	}

	if ( empty( $locale ) ) {
		$locale = 'en_US';
	}

	return $locale;
}

/**
 * Check if current beta language is allowed.
 */
function wtai_is_allowed_beta_language() {
	if ( WTAI_ALLOWED_ALL_LANGUAGES ) {
		return true;
	}

	$excluded_domains = array(
		// 'writetextai.test',
		'writetextaim.1902dev3.com',
		'writetextaim.1902dev3.com/dk',
		'writetextdawp.1902dev3.com',
		'scanlux3.1902dev3.com',
	);
	// tested bulk generate, bulk transfer, single generate text, rewrite,transfer text, save, prev/next, unsaved popup.
	// bulk generate from grid pull the correct language, but in single generate, it pulls always the EN language. Informed Tel and she's currently working on it.
	if ( WTAI_TRANSLATIONS_ENABLED ) {
		$included_languages = array(
			'en', // English (United States).
			'da', // Dansk.
			'de', // Deutsch (Schweiz), tested.
			'no', // added nn_NO, same for nb because no lang='no'.
			'nb', // added Norsk bokmål, tested.
			'nn', // added Norsk nynorsk, tested.
			'sv', // Svenska.
			'fr', // Français.
			'es', // Español.
			'pt', // added pt_BR.
			'is', // Íslenska.
			'nl', // Nederlands.
			'it', // italian.
			'ca', // Catalan.
		);
	} else {
		$included_languages = array(
			'en', // English (United States).
		);
	}

	$site_url = site_url();
	$site_url = preg_replace( '(^https?://)', '', $site_url );

	if ( in_array( $site_url, $excluded_domains, true ) ) {
		return true;
	}

	// lets check if WPML is active.
	$locale_lang = '';
	if ( function_exists( 'pll_current_language' ) ) {
		$locale_lang = pll_current_language( 'slug' );
		if ( ! $locale_lang ) {
			$locale_lang = pll_default_language( 'slug' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['lang'] ) && '' !== $_GET['lang'] ) {
			$locale_lang = wp_kses( wp_unslash( $_GET['lang'] ), 'post' ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	} else {
		$current_language = apply_filters( 'wpml_current_language', null );
		$default_lang     = apply_filters( 'wpml_default_language', null );
		if ( $default_lang && $current_language ) {
			$locale_lang = $current_language;
		}
	}

	if ( '' === $locale_lang ) {
		$locale       = wtai_get_site_language();
		$locale_array = explode( '_', $locale );
		$locale_lang  = $locale_array[0];
	}

	if ( ! in_array( $locale_lang, $included_languages, true ) ) {
		return false;
	}

	return true;
}

/**
 * Get current writetext plugin version.
 *
 * @param bool $clean_dev_suffix If true, removes '-dev' suffix from version.
 */
function wtai_get_version( $clean_dev_suffix = true ) {
	$plugin_data    = get_plugin_data( WTAI_PLUGIN_FILE, false, false );
	$plugin_version = $plugin_data['Version'];

	if ( $clean_dev_suffix ) {
		$plugin_version = str_replace( '-dev', '', $plugin_version );
		$plugin_version = str_replace( '-staging', '', $plugin_version );
	}

	return $plugin_version;
}

/**
 * Get current WP core version.
 */
function wtai_get_wp_version() {
	if ( function_exists( 'get_bloginfo' ) ) {
		return get_bloginfo( 'version' );
	} else {
		global $wp_version;
		return $wp_version;
	}
}

/**
 * Check if current WP core version is not supported by the plugin.
 */
function wtai_is_wp_version_outdated() {
	$current_wp_version        = wtai_get_wp_version();
	$minimum_wp_version        = '6.0';
	$wp_version_compare_result = version_compare( $current_wp_version, $minimum_wp_version );

	return -1 === $wp_version_compare_result;
}

/**
 * Get the user meta key for WTAI user preference.
 *
 * @param string $meta_key Meta key.
 */
function wtai_get_meta_key_user( $meta_key = '' ) {
	if ( ! $meta_key ) {
		return;
	}

	if ( is_multisite() ) {
		$site_id = get_current_blog_id();
		if ( $site_id ) {
			$meta_key = $meta_key . '_' . $site_id;
		}
	}

	return $meta_key;
}

/**
 * Get user meta value to support multisite installations should have differece user preference per subsite.
 *
 * @param int    $user_id User ID.
 * @param string $meta_key Meta key.
 * @param bool   $single Single value.
 */
function wtai_get_user_meta( $user_id = 0, $meta_key = '', $single = true ) {
	if ( ! $user_id || ! $meta_key ) {
		return;
	}

	$meta_key = wtai_get_meta_key_user( $meta_key );

	return get_user_meta( $user_id, $meta_key, $single );
}

/**
 * Update user meta value to support multisite installations should have differece user preference per subsite.
 *
 * @param int    $user_id User ID.
 * @param string $meta_key Meta key.
 * @param string $meta_value Meta value.
 */
function wtai_update_user_meta( $user_id = 0, $meta_key = '', $meta_value = '' ) {
	if ( ! $user_id || ! $meta_key ) {
		return;
	}

	$meta_key = wtai_get_meta_key_user( $meta_key );

	return update_user_meta( $user_id, $meta_key, $meta_value );
}

/**
 * Delete user meta value to support multisite installations should have differece user preference per subsite.
 *
 * @param int    $user_id User ID.
 * @param string $meta_key Meta key.
 */
function wtai_delete_user_meta( $user_id = 0, $meta_key = '' ) {
	if ( ! $user_id || ! $meta_key ) {
		return;
	}

	$meta_key = wtai_get_meta_key_user( $meta_key );

	return delete_user_meta( $user_id, $meta_key );
}

/**
 * Get current woocommerce version.
 */
function wtai_get_woocommerce_version() {
	if ( defined( 'WC_VERSION' ) ) {
		return WC_VERSION;
	} elseif ( class_exists( 'WooCommerce' ) ) {
		$woocommerce = new WooCommerce();
		return $woocommerce->version;
	} else {
		return null;
	}
}

/**
 * Get list of supported seo plugins.
 */
function wtai_get_list_of_seoplugin() {
	return array(
		'wordpress-seo-premium'   => array(
			'name'       => 'Yoast SEO Premium Plugin',
			'short_name' => 'Yoast',
			'plugin_uri' => 'wordpress-seo-premium/wp-seo-premium.php',
			'type'       => 'paid',
		),
		'wordpress-seo'           => array(
			'name'       => 'Yoast SEO',
			'short_name' => 'Yoast',
			'plugin_uri' => 'wordpress-seo/wp-seo.php',
			'type'       => 'free',
		),
		'seo-by-rank-math-pro'    => array(
			'name'       => 'Rank Math SEO PRO',
			'short_name' => 'Rank Math',
			'plugin_uri' => 'seo-by-rank-math-pro/rank-math-pro.php',
			'type'       => 'paid',
		),
		'seo-by-rank-math'        => array(
			'name'       => 'Rank Math SEO',
			'short_name' => 'Rank Math',
			'plugin_uri' => 'seo-by-rank-math/rank-math.php',
			'type'       => 'free',
		),
		'all-in-one-seo-pack'     => array(
			'name'       => 'All in One SEO',
			'short_name' => 'All in One SEO',
			'plugin_uri' => 'all-in-one-seo-pack/all_in_one_seo_pack.php',
			'type'       => 'free',
		),
		'all-in-one-seo-pack-pro' => array(
			'name'       => 'All in One SEO Pro',
			'short_name' => 'All in One SEO',
			'plugin_uri' => 'all-in-one-seo-pack-pro/all_in_one_seo_pack.php',
			'type'       => 'paid',
		),
	);
}

/**
 * Get current woocommerce version.
 */
function wtai_get_active_seo_data() {
	$seo = get_option( 'wtai_installation_source', '' );

	if ( '' === $seo ) {
		return array(
			'source'  => '',
			'version' => '',
		);
	}

	$plugin_lists    = wtai_get_list_of_seoplugin();
	$seo_plugin_data = isset( $plugin_lists[ $seo ] ) ? $plugin_lists[ $seo ] : '';
	$plugin_uri      = isset( $seo_plugin_data['plugin_uri'] ) ? $seo_plugin_data['plugin_uri'] : '';

	if ( '' === $plugin_uri ) {
		return array(
			'source'  => '',
			'version' => '',
		);
	}

	if ( ! function_exists( 'get_plugin_data' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugin_data = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin_uri, false, false );

	$seo_version = $plugin_data['Version'] ? $plugin_data['Version'] : '';

	$seo_data = array(
		'source'  => $seo,
		'version' => $seo_version,
	);

	return $seo_data;
}

/**
 * Get multilingual plugin used and version.
 */
function wtai_get_multilingual_plugin_used() {
	$multilingual_plugin_used         = '';
	$multilingual_plugin_used_version = '';

	if ( ! function_exists( 'get_plugin_data' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$wpml_current_lang = apply_filters( 'wpml_current_language', null );
	if ( $wpml_current_lang ) {
		$multilingual_plugin_used         = 'wpml';
		$plugin_uri                       = 'sitepress-multilingual-cms/sitepress.php';
		$plugin_data                      = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin_uri, false, false );
		$multilingual_plugin_used_version = $plugin_data['Version'] ? $plugin_data['Version'] : '';
	} elseif ( function_exists( 'pll_current_language' ) ) {
		$multilingual_plugin_used         = 'polylang';
		$plugin_uri                       = 'polylang/polylang.php';
		$plugin_data                      = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin_uri, false, false );
		$multilingual_plugin_used_version = $plugin_data['Version'] ? $plugin_data['Version'] : '';
	}

	$multilingual_plugin_data = array(
		'plugin'  => $multilingual_plugin_used,
		'version' => $multilingual_plugin_used_version,
	);

	return $multilingual_plugin_data;
}
