<?php
/**
 * FR-0552: export regular and sale prices without changing current prices.
 *
 * @package WriteTextAI
 */

// Reuse the existing isolated REST/WordPress boundary and its safety checks.
require __DIR__ . '/system-meta-exclusion-smoke.php';
require __DIR__ . '/fixtures/class-price-test-product.php';

/**
 * Supply the integer boundary used by attachment reads in variation export.
 *
 * @param mixed $value Fixture image ID.
 * @return int
 */
function absint( $value ) {
	return abs( (int) $value );
}

$pricing_cases = array(
	'blue-large'  => array( 'variation', '45.00', '50.00', '45.00' ),
	'red-small'   => array( 'variation', '70.00', '80.00', '70.00' ),
	'no-sale'     => array( 'variation', '50.00', '50.00', '' ),
	'zero-sale'   => array( 'variation', '0', '50.00', '0' ),
	'scheduled'   => array( 'simple', '50.00', '50.00', '45.00' ),
	'expired'     => array( 'simple', '50.00', '50.00', '40.00' ),
	'simple-sale' => array( 'simple', '45.00', '50.00', '45.00' ),
	'parent'      => array( 'variable', '45.00', '', '' ),
);
$pricing_id    = 100;
foreach ( $pricing_cases as $pricing_name => $pricing_case ) {
	$pricing_start                              = 'scheduled' === $pricing_name ? new DateTime( '2030-12-01T00:00:00+00:00' ) : null;
	$pricing_end                                = 'expired' === $pricing_name ? new DateTime( '2020-12-31T23:59:59+00:00' ) : null;
	$pricing_product                            = new Price_Test_Product(
		array(
			'get_id'                => $pricing_id,
			'get_type'              => $pricing_case[0],
			'get_price'             => $pricing_case[1],
			'get_regular_price'     => $pricing_case[2],
			'get_sale_price'        => $pricing_case[3],
			'get_sku'               => 'woo-vneck-tee-' . $pricing_name,
			'get_name'              => $pricing_name,
			'get_date_on_sale_from' => $pricing_start,
			'get_date_on_sale_to'   => $pricing_end,
			'get_children'          => 'parent' === $pricing_name ? array( 100, 101, 102, 103 ) : array(),
		)
	);
	$GLOBALS['fixture_products'][ $pricing_id ] = $pricing_product;
	foreach ( array( 'get_product_rest_consolidated_attributes', 'get_product_rest_attribute_payload' ) as $pricing_method ) {
		$pricing_attributes = $invoke( $pricing_method, $pricing_product );
		$pricing_values     = array_column( $pricing_attributes, 'value', 'key' );
		foreach ( array(
			'price'         => 1,
			'regular_price' => 2,
			'sale_price'    => 3,
		) as $pricing_key => $pricing_index ) {
			check_system_meta( ( $pricing_values[ $pricing_key ] ?? '' ) === $pricing_case[ $pricing_index ], $pricing_name . ' ' . $pricing_method . ' wrong ' . $pricing_key );
		}
		check_system_meta( ( $pricing_start ? '2030-12-01T00:00:00.000Z' : '' ) === ( $pricing_values['sale_price_date_from'] ?? '' ), 'Sale start date changed' );
		check_system_meta( ( $pricing_end ? '2020-12-31T23:59:59.000Z' : '' ) === ( $pricing_values['sale_price_date_to'] ?? '' ), 'Sale end date changed' );
		check_system_meta( count( array_column( $pricing_attributes, 'key' ) ) === count( array_unique( array_column( $pricing_attributes, 'key' ) ) ), 'Duplicate pricing attributes' );
	}
	$pricing_filtered = $invoke( 'get_product_rest_consolidated_attributes', $pricing_product, 'regular_price' );
	check_system_meta( 1 === count( $pricing_filtered ) && $pricing_case[2] === $pricing_filtered[0]['value'], 'Regular-price filter lost native value' );
	++$pricing_id;
}

$pricing_variants = $invoke( 'get_product_rest_variants', $pricing_product );
check_system_meta( 4 === count( $pricing_variants ), 'Variation count changed' );
foreach ( $pricing_variants as $pricing_variant_index => $pricing_variant ) {
	$pricing_case   = array_values( $pricing_cases )[ $pricing_variant_index ];
	$pricing_values = array_column( $pricing_variant['attributes'], 'value', 'key' );
	check_system_meta( (string) ( 100 + $pricing_variant_index ) === $pricing_variant['id'], 'Variation identity changed' );
	check_system_meta( 'woo-vneck-tee-' . array_keys( $pricing_cases )[ $pricing_variant_index ] === $pricing_variant['sku'], 'Variation SKU changed' );
	check_system_meta( $pricing_case[2] === $pricing_values['regular_price'], 'Variation regular price crossed siblings' );
	check_system_meta( ( $pricing_values['sale_price'] ?? '' ) === $pricing_case[3], 'Variation sale price crossed siblings' );
}
$pricing_inventory = $rest->get_product_attributes( new System_Meta_Request() )->data['data'];
check_system_meta( in_array( 'regular_price', array_column( $pricing_inventory, 'key' ), true ), 'Regular price missing from public inventory' );
check_system_meta( ! $invoke( 'is_writable_product_builtin_attribute_key', 'regular_price' ), 'Read-only regular-price addition changed write contract' );
echo "REST price smoke tests passed.\n";
