<?php
/**
 * Isolated EAN translation writes; no WordPress bootstrap, database, or HTTP.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match integration signatures.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'ABSPATH', __DIR__ );
$ean_hooks = array();
$ean_mode  = $argv[1] ?? 'single';

/**
 * Ignore runtime hook registration.
 *
 * @param mixed ...$args Hook arguments.
 */
function add_action( ...$args ) {}
/**
 * Register an in-memory callback.
 *
 * @param string   $name Hook name.
 * @param callable $callback Callback.
 * @param int      $priority Priority.
 * @param int      $accepted_args Accepted arguments.
 */
function add_filter( $name, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['ean_hooks'][ $name ][ $priority ][] = $callback;
}
/**
 * Remove a registered callback.
 *
 * @param string   $name Hook name.
 * @param callable $callback Callback.
 * @param int      $priority Priority.
 */
function remove_filter( $name, $callback, $priority = 10 ) {
	foreach ( $GLOBALS['ean_hooks'][ $name ][ $priority ] ?? array() as $index => $registered ) {
		if ( $registered === $callback ) {
			unset( $GLOBALS['ean_hooks'][ $name ][ $priority ][ $index ] );
		}
	}
}
/**
 * Apply ordered in-memory callbacks.
 *
 * @param string $name Hook name.
 * @param mixed  $value Filter value.
 * @param mixed  ...$args Additional arguments.
 * @return mixed
 */
function apply_filters( $name, $value, ...$args ) {
	$priorities = $GLOBALS['ean_hooks'][ $name ] ?? array();
	ksort( $priorities );
	foreach ( $priorities as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$value = $callback( $value, ...$args );
		}
	}
	return $value;
}
/** Escape CLI assertion text without an HTML runtime.
 *
 * @param string $value Assertion text.
 * @return string
 */
function esc_html( $value ) {
	return htmlspecialchars( $value, ENT_QUOTES );
}
/**
 * Normalize an integer ID.
 *
 * @param mixed $value Input ID.
 * @return int
 */
function absint( $value ) {
	return abs( (int) $value );
}
/**
 * Return untranslated fixture text.
 *
 * @param string $value Text.
 * @param string $domain Text domain.
 * @return string
 */
function __( $value, $domain = '' ) {
	return $value;
}
/**
 * Read the fixture post type.
 *
 * @param int $id Product ID.
 * @return string
 */
function get_post_type( $id ) {
	return $GLOBALS['ean_post_type'] ?? 'product';
}
/**
 * Read an in-memory product.
 *
 * @param int $id Product ID.
 * @return object|false
 */
function wc_get_product( $id ) {
	return $GLOBALS['ean_products'][ $id ] ?? false;
}
/**
 * Read the fixture timestamps.
 *
 * @param int $id Product ID.
 * @return object
 */
function get_post( $id ) {
	return (object) $GLOBALS['ean_dates'][ $id ];
}
/**
 * Skip runtime cache invalidation.
 *
 * @param int $id Product ID.
 */
function clean_post_cache( $id ) {}
/**
 * Skip runtime cache invalidation.
 *
 * @param int    $id Product ID.
 * @param string $group Cache group.
 */
function wp_cache_delete( $id, $group ) {}
/**
 * Skip runtime transient invalidation.
 *
 * @param int $id Product ID.
 */
function wc_delete_product_transients( $id ) {}

if ( 'polylang' === $ean_mode ) {
	/**
	 * Read the fixture translation group.
	 *
	 * @param int $id Product ID.
	 * @return array
	 */
	function pll_get_post_translations( $id ) {
		return $GLOBALS['ean_group'];
	}
}
if ( 'wpml' === $ean_mode ) {
	add_filter(
		'wpml_element_trid',
		static function ( $value, $id, $type ) {
			ean_check( 'post_' . get_post_type( $id ) === $type, 'Wrong WPML element type' );
			return 7;
		}
	);
	add_filter(
		'wpml_get_element_translations',
		static function ( $value, $trid, $type ) {
			ean_check( 7 === $trid, 'Wrong WPML translation group' );
			return array_map(
				static function ( $id ) {
					return (object) array( 'element_id' => $id );
				},
				$GLOBALS['ean_group']
			);
		}
	);
}

require_once __DIR__ . '/fixtures/class-ean-test-product.php';

require_once __DIR__ . '/fixtures/class-ean-test-database.php';
/**
 * Assert observable behavior.
 *
 * @param bool   $condition Expected outcome.
 * @param string $message Failure message.
 * @throws RuntimeException When an assertion fails.
 */
function ean_check( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) );
	}
}
/**
 * Reset isolated products and timestamps.
 */
function ean_reset() {
	$GLOBALS['ean_group']    = array(
		'en'        => 42,
		'fr'        => 43,
		'de'        => 44,
		'duplicate' => 43,
		'empty'     => 0,
	);
	$GLOBALS['ean_products'] = array();
	$GLOBALS['ean_dates']    = array();
	foreach ( array( 42, 43, 44, 99 ) as $id ) {
		$GLOBALS['ean_products'][ $id ] = new EAN_Test_Product( $id, (string) $id );
		$GLOBALS['ean_dates'][ $id ]    = array(
			'post_modified'     => 'original-' . $id,
			'post_modified_gmt' => 'gmt-' . $id,
		);
	}
}

require dirname( __DIR__ ) . '/includes/class-wtai-rest.php';
$ean_rest   = ( new ReflectionClass( WTAI_Rest::class ) )->newInstanceWithoutConstructor();
$ean_method = new ReflectionMethod( WTAI_Rest::class, 'apply_product_translated_builtin_attribute_update' );
$ean_method->setAccessible( true );
$wpdb      = new EAN_Test_Database(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
$ean_write = static function ( $id, $value, $preserve = false ) use ( $ean_method, $ean_rest ) {
	return $ean_method->invoke(
		$ean_rest,
		$id,
		array(
			'key'   => 'ean',
			'label' => 'EAN',
			'type'  => 'builtin',
			'value' => $value,
		),
		$preserve
	);
};

ean_reset();
$original_dates = $ean_dates;
ean_check( 'updated' === $ean_write( 43, '0012345', true )['operation'], 'Translated source write failed' );
$ean_targets = 'single' === $ean_mode ? array( 43 ) : array( 42, 43, 44 );
foreach ( $ean_products as $ean_id => $product ) {
	ean_check( ( in_array( $ean_id, $ean_targets, true ) ? '0012345' : (string) $ean_id ) === $product->value, 'Wrong target or lost leading zeros' );
}
ean_check( $original_dates === $ean_dates, 'Modified timestamps were not preserved' );
ean_check( 'unchanged' === $ean_write( 43, '0012345' )['operation'], 'Repeat request must be unchanged' );
ean_check( null === apply_filters( 'wc_product_pre_has_global_unique_id', null, 43, '0012345' ), 'Uniqueness override leaked' );

if ( 'single' !== $ean_mode ) {
	$ean_products[44]->value = 'stale';
	ean_check( 'updated' === $ean_write( 43, '0012345' )['operation'] && '0012345' === $ean_products[44]->value, 'Unchanged source failed to repair translation' );
	ean_check( 'changed' === $ean_dates[44]['post_modified'], 'Normal update must advance modified date' );
	ean_check( 'error' === $ean_write( 43, '99' )['operation'], 'Unrelated duplicate must fail' );
	ean_check( '0012345' === $ean_products[43]->value, 'Conflict changed the source' );
	$wpdb->last_error = 'lookup unavailable';
	ean_check( 'error' === $ean_write( 43, '123' )['operation'], 'Failed uniqueness query must prevent writes' );
	ean_check( 'updated' === $ean_write( 43, '' )['operation'], 'EAN clearing failed' );
	$wpdb->last_error = '';
	foreach ( $ean_targets as $ean_id ) {
		ean_check( '' === $ean_products[ $ean_id ]->value, 'Clearing did not reach translation' );
	}
	ean_reset();
	$ean_products[44] = false;
	ean_check( 'error' === $ean_write( 42, '123' )['operation'] && 0 === $ean_products[42]->saves, 'Missing translation must fail before saves' );
	ean_reset();
	$ean_products[43]->fail = true;
	$original_dates         = $ean_dates;
	ean_check( 'error' === $ean_write( 42, '123', true )['operation'], 'Save failure must be reported' );
	ean_check( $original_dates === $ean_dates, 'Failure did not restore modified dates' );
	ean_check( null === apply_filters( 'wc_product_pre_has_global_unique_id', null, 42, '123' ), 'Failure leaked uniqueness override' );
	ean_reset();
	$ean_post_type = 'product_variation';
	ean_check( 'updated' === $ean_write( 42, '123' )['operation'] && '123' === $ean_products[44]->value, 'Variation translations failed' );
}
echo 'EAN translation upsert smoke tests passed: ' . esc_html( $ean_mode ) . ".\n";
