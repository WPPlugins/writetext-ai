<?php
/**
 * Exercise the WooCommerce product attribute inventory language parameter.
 *
 * @package WriteTextAI
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

require __DIR__ . '/system-meta-exclusion-smoke.php';
require_once __DIR__ . '/fixtures/class-wp-error.php';

$fixture_checks = 0;

/**
 * Provide the advertised catalog locales for inventory checks.
 *
 * @return string[]
 */
function wtai_get_available_languages() {
	return wtai_is_multilingual_plugin_active() ? array( 'en-US', 'en-GB' ) : array( 'en-US' );
}

/**
 * Return the fixture country mapping.
 *
 * @return array
 */
function wtai_get_country_per_language() {
	return get_option( 'wtai_localized_countries', array() );
}

/**
 * Return empty network options for the current fixture.
 *
 * @param string $name Option name.
 * @param mixed  $fallback Default value.
 * @return mixed
 */
function get_site_option( $name, $fallback ) {
	return $fallback;
}

/**
 * Capture inventory invalidation.
 *
 * @param string $name Option name.
 */
function delete_option( $name ) {
	unset( $GLOBALS['fixture_options'][ $name ] );
}

/**
 * Store the field written by the upsert handler.
 *
 * @param int    $id Product ID.
 * @param string $key Field key.
 * @param string $value Field value.
 * @return bool
 */
function update_post_meta( $id, $key, $value ) {
	$GLOBALS['fixture_meta'][ $key ] = $value;
	return true;
}

/**
 * Pass through the plain field key used by this test.
 *
 * @param string $key Field key.
 * @return string
 */
function wp_slash( $key ) {
	return $key;
}

check_system_meta( $inventory === $rest->get_product_attributes( new System_Meta_Request( 'en-US' ) )->data['data'], 'Explicit language on a single-language store changed the list' );
check_system_meta( 'wtai_invalid_language' === $rest->get_product_attributes( new System_Meta_Request( '' ) )->code, 'Empty explicit language must fail' );
check_system_meta( 'wtai_language_not_found' === $rest->get_product_attributes( new System_Meta_Request( 'en-AU' ) )->code, 'Unsupported locale must fail' );

$fixture_mode = $argv[1] ?? '';
if ( 'polylang' === $fixture_mode ) {
	/**
	 * Mark Polylang as active in the fixture.
	 *
	 * @return array
	 */
	function pll_the_languages() {
		return array();
	}

	/**
	 * Return the registered Polylang locale owners.
	 *
	 * @return object[]
	 */
	function pll_languages_list() {
		return array(
			(object) array(
				'slug'   => 'en',
				'locale' => 'en_US',
			),
			(object) array(
				'slug'   => 'en-uk',
				'locale' => 'en_GB',
			),
		);
	}

	/**
	 * Return the fixture product language slug.
	 *
	 * @param int    $id Product ID.
	 * @param string $field Language property being requested.
	 * @return string|false
	 */
	function pll_get_post_language( $id, $field ) {
		return 'slug' === $field ? ( $GLOBALS['fixture_product_languages'][ $id ] ?? false ) : false;
	}
} elseif ( 'wpml' === $fixture_mode ) {
	/**
	 * Return the registered WPML locale owners.
	 *
	 * @return array
	 */
	function icl_get_languages() {
		return array(
			'en'    => array( 'default_locale' => 'en_US' ),
			'en-uk' => array( 'default_locale' => 'en_GB' ),
		);
	}

	$fixture_hooks['wpml_post_language_details'] = static function ( $details, $id ) {
		return array( 'language_code' => $GLOBALS['fixture_product_languages'][ $id ] ?? '' );
	};
}

if ( wtai_is_multilingual_plugin_active() ) {
	$fixture_product_languages = array(
		42 => 'en',
		43 => 'en-uk',
	);
	$fixture_global_attributes = array(
		(object) array(
			'attribute_name'  => 'global',
			'attribute_label' => 'Global attribute',
		),
	);

	$fixture_hooks['wtai_language_code_by_product'] = static function ( $locale, $ids ) {
		return 43 === $ids[0] ? 'en-GB' : $locale;
	};

	$fixture_options['wtai_transient_wc_custom_pa']      = array(
		42 => array( 'local-us' => 'Local US' ),
		43 => array( 'local-uk' => 'Local UK' ),
		44 => array( 'unassigned' => 'Unassigned' ),
	);
	$fixture_options['wtai_custom_product_fields_en']    = array( 'field_us' => 'field_us' );
	$fixture_options['wtai_custom_product_fields_en-uk'] = array( 'field_uk' => 'field_uk' );
	$fixture_options['wtai_localized_countries']         = array(
		array(
			'lang'    => 'en-GB',
			'country' => 'IE',
		),
	);

	$us_inventory = array_column( $rest->get_product_attributes( new System_Meta_Request( 'en-US' ) )->data['data'], 'key' );
	$uk_inventory = array_column( $rest->get_product_attributes( new System_Meta_Request( 'en-IE' ) )->data['data'], 'key' );
	check_system_meta( array() === array_diff( array( 'sku', 'global', 'local-us', 'field_us' ), $us_inventory ), 'US inventory omitted eligible keys' );
	check_system_meta( array() === array_intersect( array( 'local-uk', 'field_uk', 'unassigned' ), $us_inventory ), 'US inventory leaked foreign or unassigned keys' );
	check_system_meta( array() === array_diff( array( 'sku', 'global', 'local-uk', 'field_uk' ), $uk_inventory ), 'Mapped UK inventory omitted eligible keys' );
	check_system_meta( array() === array_intersect( array( 'local-us', 'field_us', 'unassigned' ), $uk_inventory ), 'Mapped UK inventory leaked foreign or unassigned keys' );
	check_system_meta( 'wtai_language_not_found' === $rest->get_product_attributes( new System_Meta_Request( 'en-GB' ) )->code, 'Unadvertised source locale must fail' );

	$wpdb->keys    = array( 'field_us', 'field_uk', 'field_unassigned' );
	$all_inventory = array_column( $rest->get_product_attributes( new System_Meta_Request() )->data['data'], 'key' );
	$combined_keys = array( 'sku', 'global', 'local-us', 'local-uk', 'unassigned', 'field_us', 'field_uk', 'field_unassigned' );
	check_system_meta( array() === array_diff( $combined_keys, $all_inventory ), 'Omitting language did not return the combined inventory' );
	check_system_meta( ! array_intersect( array( 'en', 'en-uk' ), $wpdb->last_params ), 'Combined discovery query restricted the language' );
	check_system_meta( isset( $fixture_options['wtai_all_product_custom_fields']['field_uk'] ), 'Discovery did not cache the combined inventory' );
	check_system_meta( ! isset( $fixture_options['wtai_custom_product_fields_en']['field_uk'] ), 'Combined discovery polluted a language-specific cache' );

	$write = $invoke(
		'apply_product_custom_field_update',
		43,
		array(
			'key'   => 'new_field_uk',
			'label' => 'New field UK',
			'value' => 'Description',
		),
		true
	);
	check_system_meta( 'created' === $write['operation'], 'Custom field upsert did not write the new key' );
	check_system_meta( ! isset( $fixture_options['wtai_custom_product_fields_en-uk'] ), 'Upsert left the product language inventory cached' );
	check_system_meta( ! isset( $fixture_options['wtai_all_product_custom_fields'] ), 'Upsert left the combined inventory cached' );

	$wpdb->keys = array( 'field_uk', 'new_field_uk' );
	$refreshed  = array_column( $rest->get_product_attributes( new System_Meta_Request( 'en-IE' ) )->data['data'], 'key' );
	check_system_meta( 'en-uk' === end( $wpdb->last_params ), 'Discovery query used the wrong source language' );
	check_system_meta( in_array( 'new_field_uk', $refreshed, true ), 'Next GET did not discover the new field' );
	check_system_meta( isset( $fixture_options['wtai_custom_product_fields_en-uk']['new_field_uk'] ), 'Discovery did not refill the product language cache' );

	$wpdb->keys    = array_merge( $wpdb->keys, array( 'field_us', 'field_unassigned' ) );
	$all_refreshed = array_column( $rest->get_product_attributes( new System_Meta_Request() )->data['data'], 'key' );
	check_system_meta( in_array( 'new_field_uk', $all_refreshed, true ), 'Next unfiltered GET did not discover the new field' );
}

echo 'PASS: ' . esc_html( (string) $fixture_checks ) . " attribute inventory language checks\n";
