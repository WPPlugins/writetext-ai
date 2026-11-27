<?php
/**
 * Isolated REST language regression. Run with PHP CLI; no database or HTTP writes.
 *
 * @package WriteTextAI
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ );
define( 'WTAI_API_LOGGING', false );

$fixture_locale  = 'af';
$mapping         = array();
$store_id        = 'example.test/shop';
$hooks           = array();
$fixture_mode    = $argv[1] ?? 'WordPress';
$sources         = array(
	'af'         => 'af',
	'english-us' => 'en_US',
	'english-gb' => 'en_GB',
);
$owner           = 'af';
$current         = 'english-us';
$fixture_blog_id = 1;
$blogs           = array();
$stack           = array();

if ( 'polylang' === $fixture_mode ) {
	define( 'POLYLANG_VERSION', 'fixture' );
	/**
	 * Provide pll the languages for the REST language fixture.
	 *
	 * @param mixed $args Fixture argument.
	 * @return mixed Fixture result.
	 */
	function pll_the_languages( $args ) {
		unset( $args );
		return array_map(
			static function ( $fixture_locale ) {
				return array( 'locale' => $fixture_locale );
			},
			$GLOBALS['sources']
		);
	}
	/**
	 * Provide pll languages list for the REST language fixture.
	 *
	 * @param mixed $args Fixture argument.
	 * @return mixed Fixture result.
	 */
	function pll_languages_list( $args ) {
		if ( 'slug' === ( $args['fields'] ?? null ) ) {
			return array_keys( $GLOBALS['sources'] );
		}
		$items = array();
		foreach ( $GLOBALS['sources'] as $slug => $fixture_locale ) {
			$items[] = (object) array(
				'slug'   => $slug,
				'locale' => $fixture_locale,
			);
		}
		return $items;
	}
	/**
	 * Provide pll get post language for the REST language fixture.
	 *
	 * @param mixed $id Fixture argument.
	 * @param mixed $field Fixture argument.
	 * @return mixed Fixture result.
	 */
	function pll_get_post_language( $id, $field ) {
		unset( $id, $field );
		return $GLOBALS['sources'][ $GLOBALS['owner'] ]; }
	/**
	 * Provide pll get term language for the REST language fixture.
	 *
	 * @param mixed $id Fixture argument.
	 * @return mixed Fixture result.
	 */
	function pll_get_term_language( $id ) {
		unset( $id );
		return $GLOBALS['owner']; }
	/**
	 * Provide pll current language for the REST language fixture.
	 *
	 * @param mixed $field Fixture argument.
	 * @return mixed Fixture result.
	 */
	function pll_current_language( $field = 'slug' ) {
		return 'locale' === $field ? $GLOBALS['sources'][ $GLOBALS['current'] ] : $GLOBALS['current'];
	}
	/**
	 * Provide pll default language for the REST language fixture.
	 *
	 * @param mixed $field Fixture argument.
	 * @return mixed Fixture result.
	 */
	function pll_default_language( $field = 'slug' ) {
		return 'locale' === $field ? 'af' : 'af'; }
	/**
	 * Provide PLL for the REST language fixture.
	 *
	 * @return mixed Fixture result.
	 */
	function PLL() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Match the Polylang public API.
		return $GLOBALS['polylang_fixture']; }
	require_once __DIR__ . '/fixtures/class-language-test-polylang-model.php';
	require_once __DIR__ . '/fixtures/class-language-test-polylang.php';
	$polylang_fixture = new Language_Test_Polylang();
} elseif ( 'wpml' === $fixture_mode ) {
	/**
	 * Provide icl get languages for the REST language fixture.
	 *
	 * @param mixed $args Fixture argument.
	 * @return mixed Fixture result.
	 */
	function icl_get_languages( $args = '' ) {
		unset( $args );
		$items = array();
		foreach ( $GLOBALS['sources'] as $code => $fixture_locale ) {
			$items[ $code ] = array(
				'language_code'  => $code,
				'default_locale' => $fixture_locale,
			);
		}
		return $items;
	}
	require_once __DIR__ . '/fixtures/class-language-test-sitepress.php';
	require_once __DIR__ . '/fixtures/class-wpml-temporary-switch-language.php';
	$sitepress = new Language_Test_Sitepress();
}

/**
 * Provide add action for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function add_action( ...$args ) {}
/**
 * Provide add filter for the REST language fixture.
 *
 * @param mixed $name Fixture argument.
 * @param mixed $callback Fixture argument.
 * @param mixed $priority Fixture argument.
 * @param mixed $accepted Fixture argument.
 * @return mixed Fixture result.
 */
function add_filter( $name, $callback, $priority = 10, $accepted = 1 ) {
	$GLOBALS['hooks'][ $name ][] = array( $callback, $accepted );
}
/**
 * Provide apply filters for the REST language fixture.
 *
 * @param mixed $name Fixture argument.
 * @param mixed $value Fixture argument.
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function apply_filters( $name, $value, ...$args ) {
	foreach ( $GLOBALS['hooks'][ $name ] ?? array() as $hook ) {
		$value = call_user_func_array( $hook[0], array_slice( array_merge( array( $value ), $args ), 0, $hook[1] ) );
	}
	return $value;
}
/**
 * Provide get option for the REST language fixture.
 *
 * @param mixed $name Fixture argument.
 * @param mixed $fallback Fixture argument.
 * @return mixed Fixture result.
 */
function get_option( $name, $fallback = false ) {
	return 'wtai_localized_countries' === $name ? $GLOBALS['mapping'] : $fallback;
}
/**
 * Provide get site option for the REST language fixture.
 *
 * @param mixed $name Fixture argument.
 * @param mixed $fallback Fixture argument.
 * @return mixed Fixture result.
 */
function get_site_option( $name, $fallback = false ) {
	return $fallback; }
/**
 * Provide wtai get site language for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_site_language() {
	return $GLOBALS['fixture_locale']; }
/**
 * Provide wtai get store id for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_store_id() {
	return $GLOBALS['store_id']; }
/**
 * Provide wtai is development environment for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_is_development_environment() {
	return false; }
/**
 * Escape a fixture diagnostic for safe display.
 *
 * @param string $value Diagnostic label.
 * @return string
 */
function esc_html( $value ) {
	return htmlspecialchars( $value, ENT_QUOTES );
}
/**
 * Provide sanitize text field for the REST language fixture.
 *
 * @param mixed $value Fixture argument.
 * @return mixed Fixture result.
 */
function sanitize_text_field( $value ) {
	return (string) $value; }
/**
 * Provide sanitize key for the REST language fixture.
 *
 * @param mixed $value Fixture argument.
 * @return mixed Fixture result.
 */
function sanitize_key( $value ) {
	return (string) $value; }
/**
 * Provide absint for the REST language fixture.
 *
 * @param mixed $value Fixture argument.
 * @return mixed Fixture result.
 */
function absint( $value ) {
	return abs( (int) $value ); }
/**
 * Provide  for the REST language fixture.
 *
 * @param mixed $value Fixture argument.
 * @param mixed $domain Fixture argument.
 * @return mixed Fixture result.
 */
function __( $value, $domain = '' ) {
	unset( $domain );
	return $value; }
/**
 * Provide is wp error for the REST language fixture.
 *
 * @param mixed $value Fixture argument.
 * @return mixed Fixture result.
 */
function is_wp_error( $value ) {
	return $value instanceof WP_Error; }
/**
 * Provide get post type for the REST language fixture.
 *
 * @param mixed $id Fixture argument.
 * @return mixed Fixture result.
 */
function get_post_type( $id ) {
	unset( $id );
	return 'product'; }
/**
 * Provide get post status for the REST language fixture.
 *
 * @param mixed $id Fixture argument.
 * @return mixed Fixture result.
 */
function get_post_status( $id ) {
	unset( $id );
	return 'publish'; }
/**
 * Provide get gmt from date for the REST language fixture.
 *
 * @param mixed $value Fixture argument.
 * @param mixed $format Fixture argument.
 * @return mixed Fixture result.
 */
function get_gmt_from_date( $value, $format ) {
	unset( $value, $format );
	return '2026-10-25T00:00:00.000Z'; }
/**
 * Provide wtai get meta values for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function wtai_get_meta_values( ...$args ) {
	unset( $args );
	return array(); }
/**
 * Provide wtai get category values for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function wtai_get_category_values( ...$args ) {
	unset( $args );
	return array(); }
/**
 * Provide wtai get product data for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function wtai_get_product_data( ...$args ) {
	unset( $args );
	return array(); }
/**
 * Provide get post thumbnail id for the REST language fixture.
 *
 * @param mixed $id Fixture argument.
 * @return mixed Fixture result.
 */
function get_post_thumbnail_id( $id ) {
	unset( $id );
	return 0; }
/**
 * Provide wtai get template image urls for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function wtai_get_template_image_urls( ...$args ) {
	unset( $args );
	return array(); }
/**
 * Provide get term meta for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function get_term_meta( ...$args ) {
	unset( $args );
	return ''; }
/**
 * Provide get post meta for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function get_post_meta( ...$args ) {
	unset( $args );
	return ''; }
/**
 * Provide get woocommerce currency for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function get_woocommerce_currency() {
	return 'ZAR'; }
/**
 * Provide wc get product terms for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function wc_get_product_terms( ...$args ) {
	unset( $args );
	return array(); }
/**
 * Provide wp list pluck for the REST language fixture.
 *
 * @param mixed $items Fixture argument.
 * @param mixed $key Fixture argument.
 * @return mixed Fixture result.
 */
function wp_list_pluck( $items, $key ) {
	return array_column( $items, $key ); }
/**
 * Provide wtai get product custom field and values by product id for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function wtai_get_product_custom_field_and_values_by_product_id( ...$args ) {
	unset( $args );
	return array(); }
/**
 * Provide get post for the REST language fixture.
 *
 * @param mixed $id Fixture argument.
 * @return mixed Fixture result.
 */
function get_post( $id ) {
	unset( $id );
	return (object) array(
		'post_password' => '',
		'post_status'   => 'publish',
	); }
/**
 * Provide get current blog id for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function get_current_blog_id() {
	return $GLOBALS['fixture_blog_id']; }
/**
 * Provide get main site id for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function get_main_site_id() {
	return 1; }
/**
 * Provide get current network id for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function get_current_network_id() {
	return 1; }
/**
 * Provide is multisite for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function is_multisite() {
	return true; }
/**
 * Provide wtai get site uid for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_site_uid() {
	return 'connected-url'; }
/**
 * Provide wtai has supported active seo plugin for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_seo_store_info() {
	return array(
		'seo-plugin'         => 'none',
		'seo-plugin-edition' => 'none',
	);
}
/**
 * Report absent SEO support in this store-info fixture.
 *
 * @return bool Fixture support.
 */
function wtai_has_supported_active_seo_plugin() {
	return false; }
/**
 * Provide get theme mod for the REST language fixture.
 *
 * @param mixed $key Fixture argument.
 * @return mixed Fixture result.
 */
function get_theme_mod( $key ) {
	unset( $key );
	return 0; }
/**
 * Provide get bloginfo for the REST language fixture.
 *
 * @param mixed $key Fixture argument.
 * @return mixed Fixture result.
 */
function get_bloginfo( $key ) {
	unset( $key );
	return 'Store fixture'; }
/**
 * Provide get sites for the REST language fixture.
 *
 * @param mixed $args Fixture argument.
 * @return mixed Fixture result.
 */
function get_sites( $args ) {
	unset( $args );
	return array( (object) array( 'blog_id' => 1 ), (object) array( 'blog_id' => 2 ) ); }
/**
 * Provide switch to blog for the REST language fixture.
 *
 * @param mixed $id Fixture argument.
 * @return mixed Fixture result.
 */
function switch_to_blog( $id ) {
	$GLOBALS['stack'][] = array( $GLOBALS['fixture_blog_id'], $GLOBALS['fixture_locale'], $GLOBALS['mapping'], $GLOBALS['store_id'] );
	list( $GLOBALS['fixture_locale'], $GLOBALS['mapping'], $GLOBALS['store_id'] ) = $GLOBALS['blogs'][ $id ];
	$GLOBALS['fixture_blog_id'] = $id;
}
/**
 * Provide restore current blog for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function restore_current_blog() {
	list( $GLOBALS['fixture_blog_id'], $GLOBALS['fixture_locale'], $GLOBALS['mapping'], $GLOBALS['store_id'] ) = array_pop( $GLOBALS['stack'] );
}
require_once __DIR__ . '/fixtures/class-language-test-countries.php';
/**
 * Provide WC for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function WC() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- Match the WooCommerce public API.
	return (object) array( 'countries' => new Language_Test_Countries() ); }
/**
 * Provide wc get base location for the REST language fixture.
 *
 * @return mixed Fixture result.
 */
function wc_get_base_location() {
	return array( 'country' => 'ZA' ); }
/**
 * Provide get term link for the REST language fixture.
 *
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function get_term_link( ...$args ) {
	unset( $args );
	return 'https://example.test/shop/category'; }
/**
 * Provide get term for the REST language fixture.
 *
 * @param mixed $id Fixture argument.
 * @param mixed $taxonomy Fixture argument.
 * @return mixed Fixture result.
 */
function get_term( $id, $taxonomy ) {
	unset( $taxonomy );
	return (object) array(
		'term_id' => $id,
		'name'    => 'Hoodies',
		'parent'  => 0,
	);
}

require_once __DIR__ . '/fixtures/class-wp-error.php';
require_once __DIR__ . '/fixtures/class-wp-rest-response.php';
require_once __DIR__ . '/fixtures/class-language-test-request.php';
require_once __DIR__ . '/fixtures/class-language-test-product.php';
/**
 * Provide wc get product for the REST language fixture.
 *
 * @param mixed $id Fixture argument.
 * @return mixed Fixture result.
 */
function wc_get_product( $id ) {
	unset( $id );
	return new Language_Test_Product(); }
require_once __DIR__ . '/fixtures/class-wp-query.php';
require_once __DIR__ . '/fixtures/class-wp-term-query.php';

// Load the real init class without its unrelated plugin bootstrap includes.
$includes = dirname( __DIR__ ) . '/includes/';
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read only the local plugin source for this standalone fixture.
$source = file_get_contents( $includes . 'class-wtai-init.php' );
// phpcs:ignore Squiz.PHP.Eval.Discouraged -- Evaluate only the local class definition, excluding WordPress bootstrap side effects.
eval( '?>' . substr( $source, 0, strpos( $source, 'new WTAI_Init();' ) ) );
$init = new WTAI_Init();
require $includes . 'functions-language.php';
require $includes . 'class-wtai-rest.php';
$rest = $GLOBALS['wtai_rest'];

/**
 * Assert a REST language contract.
 *
 * @throws RuntimeException When the contract fails.
 *
 * @param mixed $expected Fixture argument.
 * @param mixed $actual Fixture argument.
 * @param mixed $label Fixture argument.
 * @return mixed Fixture result.
 */
function language_expect( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		throw new RuntimeException( esc_html( $label ) );
	}
}
/**
 * Provide language private for the REST language fixture.
 *
 * @param mixed $name Fixture argument.
 * @param mixed ...$args Fixture argument.
 * @return mixed Fixture result.
 */
function language_private( $name, ...$args ) {
	return ( new ReflectionMethod( WTAI_Rest::class, $name ) )->invoke( $GLOBALS['rest'], ...$args );
}

if ( defined( 'WTAI_LANGUAGE_FIXTURE_ONLY' ) ) {
	return;
}

if ( 'WordPress' !== $fixture_mode ) {
	if ( 'wpml' === $fixture_mode ) {
		add_filter(
			'wpml_post_language_details',
			static function () {
				return array( 'locale' => $GLOBALS['sources'][ $GLOBALS['owner'] ] );
			}
		);
		add_filter(
			'wpml_element_language_code',
			static function () {
				return $GLOBALS['owner'];
			}
		);
		add_filter(
			'wpml_current_language',
			static function () {
				return $GLOBALS['current'];
			}
		);
		add_filter(
			'wpml_active_languages',
			static function () {
				return icl_get_languages();
			}
		);
	}
	$expected = array( 'af-ZA', 'en-GB', 'en-US' );
	if ( 'wpml' === $fixture_mode ) {
		$expected[] = 'sq-AL';
	}
	language_expect( $expected, $rest->get_stores_languages( null )->data['languages'], 'Multilingual discovery' );
	foreach ( array(
		'af'         => 'af-ZA',
		'english-us' => 'en-US',
		'english-gb' => 'en-GB',
	) as $owner => $canonical ) {
		$current = 'english-us';
		language_expect( $owner, language_private( 'get_rest_language_source_code', $canonical ), 'Regional source ownership' );
		language_expect( $canonical, $rest->get_products( new Language_Test_Request( $canonical, 62 ) )->data['data'][0]['language'], 'Owned product locale' );
		language_expect( 'english-us', $current, 'Restore product language context' );
		language_expect( $canonical, $rest->get_categories( new Language_Test_Request( $canonical, 12 ) )->data['data'][0]['language'], 'Owned category locale' );
		language_expect( 'english-us', $current, 'Restore category language context' );
		language_expect( $canonical, language_private( 'get_content_post_language', 62, 'af' ), 'Owned post/page locale' );
	}
	$owner = 'english-gb';
	language_expect( array(), $rest->get_products( new Language_Test_Request( 'en-US', 62 ) )->data['data'], 'Never relabel a foreign product' );
	language_expect( array(), $rest->get_categories( new Language_Test_Request( 'en-US', 12 ) )->data['data'], 'Never relabel a foreign category' );
	$mapping = array(
		array(
			'lang'    => 'en-US',
			'country' => 'CA',
		),
	);
	$owner   = 'english-us';
	language_expect( 'english-us', language_private( 'get_rest_language_source_code', 'en-CA' ), 'Mapped regional source' );
	language_expect( 'en-CA', $rest->get_products( new Language_Test_Request( 'en-CA', 62 ) )->data['data'][0]['language'], 'Mapped owned product' );
	language_expect( 'wtai_language_not_found', $rest->get_products( new Language_Test_Request( 'en-AU', 62 ) )->code, 'Unsupported region' );
	$sources['duplicate'] = 'en_US';
	language_expect( '', language_private( 'get_rest_language_source_code', 'en-CA' ), 'Reject ambiguous ownership' );
	if ( 'wpml' === $fixture_mode ) {
		language_expect( 'hidden-af', language_private( 'get_rest_language_source_code', 'sq-AL' ), 'Hidden WPML locale' );
	}
	$mapping = array(
		array(
			'lang'    => 'af',
			'country' => 'NA',
		),
		array(
			'lang'    => 'af-NA',
			'country' => 'ZA',
		),
	);
	$owner   = 'af';
	language_expect( 'af', language_private( 'get_rest_language_source_code', 'af-NA' ), 'Mapping applied once to source ownership' );
	language_expect( 'af-NA', $rest->get_products( new Language_Test_Request( 'af-NA', 62 ) )->data['data'][0]['language'], 'Mapping applied once to product export' );
	echo "REST language integration smoke tests passed.\n";
	exit;
}

$response = $rest->get_products( new Language_Test_Request( 'af-ZA' ) );
language_expect( 200, $response->status, 'Product HTTP status' );
language_expect( 1159, $response->data['totalCount'], 'Product pagination count' );
language_expect( '62', $response->data['data'][0]['recordId'], 'Original record identity' );
language_expect( 'af-ZA', $response->data['data'][0]['language'], 'Neutral product locale' );
language_expect( 'af-ZA', $rest->get_categories( new Language_Test_Request( 'af-ZA' ) )->data['data'][0]['language'], 'Neutral category locale' );
language_expect( 'af-ZA', $rest->get_products( new Language_Test_Request( 'af-ZA', 62 ) )->data['data'][0]['language'], 'Direct product read' );
language_expect( 'wtai_language_not_found', $rest->get_products( new Language_Test_Request( 'af' ) )->code, 'Reject neutral alias' );
language_expect( 'wtai_language_not_found', $rest->get_categories( new Language_Test_Request( 'de-DE' ) )->code, 'Reject unsupported category language' );
language_expect( 'wtai_invalid_store_id', $rest->get_products( new Language_Test_Request( 'af-ZA', 62, 'example.test/other' ) )->code, 'Subdirectory store isolation' );
language_expect( array( 'af-ZA' ), $rest->get_stores_languages( null )->data['languages'], 'Discovery locale' );
language_expect( 'af-ZA', language_private( 'get_rest_language_with_country_mapping', wtai_get_language_code( false ) ), 'Default locale' );
language_expect( 'af-ZA', language_private( 'get_content_post_language', 62, 'af' ), 'Post/page export locale' );
language_expect( array( 'af' ), wtai_get_available_languages( false ), 'Raw helper honors false' );

foreach ( array(
	'af_ZA' => 'af-ZA',
	'en_GB' => 'en-GB',
	'pt_BR' => 'pt-BR',
) as $fixture_locale => $expected ) {
	language_expect( array( $expected ), $rest->get_stores_languages( null )->data['languages'], 'Regional discovery' );
	language_expect( $expected, $rest->get_products( new Language_Test_Request( $expected ) )->data['data'][0]['language'], 'Regional product' );
}

$fixture_locale = 'af';
$mapping        = array(
	array(
		'lang'    => 'af',
		'country' => 'NA',
	),
);
language_expect( array( 'af-NA' ), $rest->get_stores_languages( null )->data['languages'], 'Configured neutral mapping' );
language_expect( 'af-NA', $rest->get_products( new Language_Test_Request( 'af-NA' ) )->data['data'][0]['language'], 'Mapped product' );
language_expect( 'af-NA', $rest->get_categories( new Language_Test_Request( 'af-NA' ) )->data['data'][0]['language'], 'Mapped category' );
$fixture_locale = 'af_ZA';
language_expect( array( 'af-ZA' ), $rest->get_stores_languages( null )->data['languages'], 'Base mapping preserves explicit region' );
$mapping = array(
	array(
		'lang'    => 'af-ZA',
		'country' => 'NA',
	),
);
language_expect( array( 'af-NA' ), $rest->get_stores_languages( null )->data['languages'], 'Exact regional mapping' );
language_expect( 'af-NA', $rest->get_products( new Language_Test_Request( 'af-NA' ) )->data['data'][0]['language'], 'Exact mapping product' );

$fixture_locale = 'af';
$mapping        = array(
	array(
		'lang'    => 'af',
		'country' => 'NA',
	),
	array(
		'lang'    => 'af-NA',
		'country' => 'ZA',
	),
);
language_expect( array( 'af-NA' ), $rest->get_stores_languages( null )->data['languages'], 'Mapping applied once to discovery' );
language_expect( 'af-NA', $rest->get_products( new Language_Test_Request( 'af-NA' ) )->data['data'][0]['language'], 'Mapping applied once to product' );
language_expect( 'af-NA', $rest->get_categories( new Language_Test_Request( 'af-NA' ) )->data['data'][0]['language'], 'Mapping applied once to category' );

$fixture_locale = 'af';
$mapping        = array();
$blogs          = array(
	1 => array( 'af', array(), 'example.test/shop' ),
	2 => array(
		'en_GB',
		array(
			array(
				'lang'    => 'en-GB',
				'country' => 'NZ',
			),
		),
		'example.test/other',
	),
);
$info           = $rest->get_store_info( new Language_Test_Request( 'af-ZA' ) )->data;
if ( 'none' !== $info[0]['metadata']['seo-plugin'] || 'none' !== $info[0]['metadata']['seo-plugin-edition'] ) {
	throw new RuntimeException( 'SEO identity must be preserved in store info.' );
}

language_expect( array( 'af-ZA' ), $info[0]['properties']['languages'], 'First subsite discovery' );
language_expect( 'af-ZA', $info[0]['properties']['defaultLanguage'], 'First subsite default' );
language_expect(
	array(
		array(
			'language' => 'af-ZA',
			'locale'   => 'af-ZA',
			'country'  => 'ZA',
		),
	),
	$info[0]['properties']['languageCountry'],
	'Language-country agreement'
);
language_expect( array( 'en-NZ' ), $info[1]['properties']['languages'], 'Second subsite mapping' );
language_expect( 'example.test/other', $info[1]['storeId'], 'Subdirectory store identity' );
language_expect( array(), $mapping, 'Mapping context restored' );
language_expect( 'af', $fixture_locale, 'Locale context restored' );
language_expect( 'example.test/shop', $store_id, 'Store context restored' );
language_expect( array( 'af-ZA' ), $rest->get_stores_languages( null )->data['languages'], 'No cross-blog mapping cache' );

echo "REST language smoke tests passed.\n";
