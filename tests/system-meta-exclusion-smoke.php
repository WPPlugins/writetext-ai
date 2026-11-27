<?php
/**
 * Standalone system metadata regression; no WordPress bootstrap, database, or HTTP.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match WordPress fixture signatures.

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ );
define( 'WTAI_API_LOGGING', false );

$fixture_hooks   = array();
$fixture_options = array();
$fixture_meta    = array();
$fixture_reads   = array();
$fixture_checks  = 0;

/**
 * Apply fixture hook customization.
 *
 * @param string $name Hook name.
 * @param mixed  $value Default value.
 * @param mixed  ...$args Additional hook arguments.
 * @return mixed
 */
function apply_filters( $name, $value, ...$args ) {
	return isset( $GLOBALS['fixture_hooks'][ $name ] ) ? ( $GLOBALS['fixture_hooks'][ $name ] )( $value, ...$args ) : $value;
}
/**
 * Register no WordPress hooks in this isolated fixture.
 *
 * @param mixed ...$args Hook arguments.
 */
function add_action( ...$args ) {}
/**
 * Register no WordPress filters in this isolated fixture.
 *
 * @param mixed ...$args Hook arguments.
 */
function add_filter( ...$args ) {}
/**
 * Read the fixture language.
 *
 * @return string
 */
function wtai_get_site_language() {
	return 'en'; }
/**
 * Resolve the fixture language code.
 *
 * @param string $locale Locale.
 * @return string
 */
function wtai_get_language_code_from_locale( $locale ) {
	return $locale; }
/**
 * Detect the optional multilingual fixtures.
 *
 * @return bool
 */
function wtai_is_multilingual_plugin_active() {
	return function_exists( 'icl_get_languages' ) || function_exists( 'pll_the_languages' );
}
/**
 * Read fixture options without touching a database.
 *
 * @param string $key Option key.
 * @param mixed  $fallback Default value.
 * @return mixed
 */
function get_option( $key, $fallback = false ) {
	return $GLOBALS['fixture_options'][ $key ] ?? $fallback; }
/**
 * Capture only in-memory cache writes.
 *
 * @param string $key Option key.
 * @param mixed  $value Option value.
 */
function update_option( $key, $value ) {
	$GLOBALS['fixture_options'][ $key ] = $value; }
/**
 * Read fixture metadata and capture requested keys.
 *
 * @param int    $id Product ID.
 * @param string $key Metadata key.
 * @param bool   $single Whether to return one value.
 * @return mixed
 */
function get_post_meta( $id, $key = '', $single = false ) {
	$GLOBALS['fixture_reads'][] = $key;
	if ( '' === $key ) {
		return array_map(
			static function ( $value ) {
				return array( $value );
			},
			$GLOBALS['fixture_meta']
		);
	}
	return $GLOBALS['fixture_meta'][ $key ] ?? '';
}
/**
 * Identify private fixture metadata.
 *
 * @param string $key Key.
 * @param string $type Metadata type.
 * @return bool
 */
function is_protected_meta( $key, $type ) {
	return str_starts_with( $key, '_' ); }
/**
 * Preserve ordinary scalar fixture data.
 *
 * @param mixed $value Value.
 * @return mixed
 */
function maybe_unserialize( $value ) {
	return $value; }
/**
 * Encode content metadata fixture values.
 *
 * @param mixed $value Value.
 * @return string
 */
function wp_json_encode( $value ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Implements the JSON wrapper in an isolated fixture.
	return json_encode( $value ); }
/**
 * Assert an externally observed fixture result.
 *
 * @param bool   $condition Expected result.
 * @param string $message Failure explanation.
 * @throws RuntimeException When an assertion fails.
 */
function check_system_meta( $condition, $message ) {
	++$GLOBALS['fixture_checks'];
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) );
	}
}

/**
 * Return a fixture string without translation.
 *
 * @param string $value Text.
 * @param string $domain Domain.
 * @return string
 */
function __( $value, $domain = '' ) {
	return $value; }
/**
 * Return no global native attributes.
 *
 * @return array
 */
function wc_get_attribute_taxonomies() {
	return $GLOBALS['fixture_global_attributes'] ?? array();
}
/**
 * Read fixture store scope.
 *
 * @return string
 */
function wtai_get_store_id() {
	return 'fixture.test'; }
/**
 * Return the fixture product.
 *
 * @param int $id Product ID.
 * @return object
 */
function wc_get_product( $id ) {
	return $GLOBALS['fixture_products'][ $id ] ?? new System_Meta_Product(); }
/**
 * Return registered fixture types.
 *
 * @return array
 */
function wc_get_product_types() {
	return array( 'simple' => 'Simple' ); }
/**
 * Supply the fixture currency.
 *
 * @return string
 */
function get_woocommerce_currency() {
	return 'USD'; }
/**
 * Map the fixture native type.
 *
 * @param string $type Type.
 * @param bool   $bundle Bundle flag.
 * @return string
 */
function wtai_get_product_type_api_mapping( $type, $bundle = false ) {
	return ucfirst( $type ); }
/**
 * Keep fixture prices plain.
 *
 * @param mixed $price Price.
 * @return string
 */
function wc_price( $price ) {
	return (string) $price; }
/**
 * Strip fixture tags.
 *
 * @param string $value Value.
 * @return string
 */
function wp_strip_all_tags( $value ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Implements the WordPress wrapper in this fixture.
	return strip_tags( $value ); }
/**
 * Normalize fixture keys.
 *
 * @param string $value Value.
 * @return string
 */
function sanitize_title( $value ) {
	return strtolower( str_replace( ' ', '-', $value ) ); }
/**
 * Normalize fixture request text.
 *
 * @param string $value Value.
 * @return string
 */
function sanitize_text_field( $value ) {
	return $value; }
/**
 * Sanitize a fixture machine key.
 *
 * @param string $value Value.
 * @return string
 */
function sanitize_key( $value ) {
	return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ) ); }
/**
 * Escape fixture output.
 *
 * @param string $value Value.
 * @return string
 */
function esc_html( $value ) {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
/**
 * Determine whether a validation result failed.
 *
 * @param mixed $value Value.
 * @return bool
 */
function is_wp_error( $value ) {
	return $value instanceof WP_Error; }
/**
 * Supply ordinary product post visibility.
 *
 * @param int $id Product ID.
 * @return object
 */
function get_post( $id ) {
	return (object) array(
		'post_status'       => 'publish',
		'post_password'     => '',
		'post_modified'     => '2026-11-01 00:00:00',
		'post_modified_gmt' => '2026-10-31 16:00:00',
	); }
/**
 * Read fixture array columns.
 *
 * @param array  $values Values.
 * @param string $key Key.
 * @return array
 */
function wp_list_pluck( $values, $key ) {
	return array_column( $values, $key ); }
/**
 * Supply no category terms for the fixture.
 *
 * @param int    $id Product ID.
 * @param string $taxonomy Taxonomy.
 * @return array
 */
function get_the_terms( $id, $taxonomy ) {
	return array(); }

/** Keep development logging disabled in the fixture.
 *
 * @return bool
 */
function wtai_is_development_environment() {
	return false; }

require_once __DIR__ . '/fixtures/class-system-meta-database.php';
require_once __DIR__ . '/fixtures/class-system-meta-product.php';
require_once __DIR__ . '/fixtures/class-wp-rest-response.php';
require_once __DIR__ . '/fixtures/class-system-meta-request.php';
require_once dirname( __DIR__ ) . '/includes/functions-product.php';
require_once dirname( __DIR__ ) . '/includes/class-wtai-rest.php';

// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Replace the database boundary with an in-memory fixture.
$wpdb = new System_Meta_Database();
$keys = array(
	'woosb_disable_auto_price',
	'woosb_exclude_unpurchasable',
	'woosb_layout',
	'woosb_manage_stock',
	'woosb_shipping_fee',
	'woosb_limit_whole_min',
	'woosb_limit_whole_max',
	'woosb_total_limits',
	'woosb_discount',
);
$good = array( 'material', 'care_instructions', 'compatibility', 'bundle_contents', 'capacity', 'enabled_for_outdoor_use', 'woosb_before_text', 'woosb_discount_description' );
foreach ( $keys as $key ) {
	check_system_meta( wtai_is_excluded_system_meta_key( $key ), 'Missing exclusion: ' . $key );
}
foreach ( $good as $key ) {
	check_system_meta( ! wtai_is_excluded_system_meta_key( $key ), 'Descriptive field excluded: ' . $key );
}
foreach ( array( '_sku', '_bundled_ids', '_wc_pb_virtual_bundle', 'rank_math_title', 'icl_language', 'wtai_internal', 'total_sales' ) as $key ) {
	check_system_meta( wtai_is_excluded_system_meta_key( $key ), 'Existing rule lost: ' . $key );
}
check_system_meta( ! wtai_is_excluded_system_meta_key( '' ), 'Empty-key compatibility changed' );

$fixture_hooks['wtai_excluded_system_keys'] = static function ( $fallbacks ) {
	return array_merge( $fallbacks, array( 'other_plugin_mode', 'other_config_*' ) );
};
check_system_meta( wtai_is_excluded_system_meta_key( 'other_plugin_mode' ), 'Exact extension ignored' );
check_system_meta( wtai_is_excluded_system_meta_key( 'other_config_layout' ), 'Prefix extension ignored' );
check_system_meta( ! wtai_is_excluded_system_meta_key( 'other_configuration' ), 'Prefix overmatched' );
$fixture_hooks['wtai_excluded_system_keys'] = static function () {
	return null;
};
check_system_meta( ! wtai_is_excluded_system_meta_key( 'material' ), 'Invalid-hook compatibility changed' );
check_system_meta( wtai_is_excluded_system_meta_key( '_secret' ), 'Hook bypassed private metadata' );
$fixture_hooks['wtai_excluded_system_keys'] = static function () {
	return array();
};
check_system_meta( ! wtai_is_excluded_system_meta_key( 'woosb_layout' ), 'Existing override contract changed' );
$fixture_hooks = array();

$all                             = array_merge( $keys, $good, array( '_sku', 'rank_math_title', 'legacy_skip' ) );
$fixture_meta                    = array_fill_keys( $all, 'on' );
$fixture_meta['capacity']        = '0';
$fixture_meta['bundle_contents'] = 'Two mugs and one tray';
$fixture_meta['material']        = 'Cotton';
$fixture_hooks['wtai_custom_product_fields_skip_meta_fields'] = static function ( $fallbacks ) {
	return array_merge( $fallbacks, array( 'legacy_skip' ) );
};
$fixture_options['wtai_custom_product_fields_en']             = array_combine( $all, $all );
check_system_meta( array_values( wtai_get_product_custom_fields() ) === $good, 'Cached inventory leaked configuration or lost content' );
check_system_meta( 0 === $wpdb->reads, 'Cached inventory unexpectedly scanned metadata' );
$values = wtai_get_product_custom_field_and_values_by_product_id( 42 );
check_system_meta( '0' === $values['capacity'], 'Meaningful numeric zero lost' );
check_system_meta( ! array_intersect( $keys, array_keys( $values ) ), 'Product values leaked system fields' );
check_system_meta( ! array_intersect( $keys, $fixture_reads ), 'Excluded metadata was unnecessarily read' );
$wpdb->keys = $all;
$fresh      = wtai_get_product_custom_fields( true );
check_system_meta( ! array_intersect( $keys, array_keys( $fresh ) ), 'Fresh inventory leaked configuration' );
check_system_meta( ! isset( $fresh['legacy_skip'] ), 'Legacy skip hook ignored' );
check_system_meta( 1 === $wpdb->reads, 'Fresh discovery did not remain a single scan' );

$rest    = $GLOBALS['wtai_rest'];
$product = new System_Meta_Product();
$invoke  = static function ( $name, ...$args ) use ( $rest ) {
	return ( new ReflectionMethod( $rest, $name ) )->invoke( $rest, ...$args );
};
$export  = $invoke( 'get_product_rest_custom_fields_attributes', $product );
check_system_meta( ! array_intersect( $keys, array_column( $export, 'key' ) ), 'REST product export leaked configuration' );
check_system_meta( in_array( 'material', array_column( $export, 'key' ), true ), 'REST export lost content' );
$content = $invoke( 'get_content_rest_attributes', 42 );
check_system_meta( ! array_intersect( $keys, array_column( $content, 'key' ) ), 'Generic content export leaked configuration' );
check_system_meta( in_array( 'capacity', array_column( $content, 'key' ), true ), 'Generic content export lost numeric field' );
$inventory = $rest->get_product_attributes( new System_Meta_Request() )->data['data'];
check_system_meta( ! array_intersect( $keys, array_column( $inventory, 'key' ) ), 'Public attribute inventory leaked configuration' );
foreach ( array( 'sku', 'price', 'stock_quantity' ) as $key ) {
	check_system_meta( in_array( $key, array_column( $inventory, 'key' ), true ), 'Built-in inventory lost ' . $key );
}
$builtins       = $invoke( 'get_product_rest_builtin_attributes', $product );
$builtin_values = array_column( $builtins, 'value', 'key' );
check_system_meta( '90' === $builtin_values['price'], 'Final price changed' );
check_system_meta( 'BUNDLE-42' === $builtin_values['sku'], 'SKU changed' );
check_system_meta( 7 === $builtin_values['stock_quantity'], 'Stock quantity changed' );
check_system_meta( array() === $invoke( 'get_product_rest_consolidated_attributes', $product, 'woosb_discount' ), 'Explicit export key bypassed exclusion' );

// Capture existing record-path warnings separately; never suppress new warnings.
$baseline_warnings = array();
// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Capture only known baseline warnings in an isolated test.
set_error_handler(
	static function ( $severity, $message ) use ( &$baseline_warnings ) {
		if ( in_array( $message, array( 'Undefined variable $product_ids', 'Undefined variable $is_doing_bulk_generate', 'foreach() argument must be of type array|object, null given' ), true ) ) {
			$baseline_warnings[] = $message;
			return true;
		}
		throw new RuntimeException( esc_html( $message ) );
	}
);
try {
	$context = $rest->record( new System_Meta_Request() )->data;
} finally {
	restore_error_handler();
}
check_system_meta( ! array_intersect( $keys, array_column( $context['attributes'], 'Name' ) ), 'Stale selected generation context leaked configuration' );
check_system_meta( in_array( 'material', array_column( $context['attributes'], 'Name' ), true ), 'Selected context lost descriptive field' );
check_system_meta( in_array( 'Price', array_column( $context['attributes'], 'Name' ), true ), 'Selected context lost final price' );
check_system_meta( count( $keys ) === count( array_intersect( $keys, array_keys( $fixture_meta ) ) ), 'Generation read changed merchant configuration' );

$fixture_hooks['wtai_excluded_system_keys'] = static function ( $fallbacks ) {
	return array_merge( $fallbacks, array( 'material', 'woosb_before_*' ) );
};
check_system_meta( ! isset( wtai_get_product_custom_field_and_values_by_product_id( 42 )['material'] ), 'Cached value read ignored added exact rule' );
check_system_meta( ! isset( wtai_get_product_custom_fields()['woosb_before_text'] ), 'Cached inventory ignored added prefix rule' );
$fixture_hooks = array();
check_system_meta( 'on' === $fixture_meta['woosb_discount'], 'Merchant metadata was mutated' );
echo 'PASS: ' . esc_html( (string) $fixture_checks ) . " system metadata checks\n";
echo 'Existing record-path warnings captured: ' . esc_html( (string) count( $baseline_warnings ) ) . "\n";
