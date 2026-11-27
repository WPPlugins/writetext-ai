<?php
/**
 * Standalone regression for the EAN-only builtin attribute transfer policy.
 *
 * @package WriteTextAI
 */

// Reuse the isolated REST boundary; no WordPress bootstrap, database, or HTTP.
require __DIR__ . '/system-meta-exclusion-smoke.php';

$transfer_keys   = array_keys( $invoke( 'get_product_rest_builtin_attribute_definitions' ) );
$transfer_keys[] = 'currency';
foreach ( $transfer_keys as $transfer_key ) {
	foreach ( array( 'builtin', 'attribute', 'field', '' ) as $transfer_type ) {
		$expected_type = 'ean' === $transfer_key ? 'builtin' : 'skipped';
		check_system_meta(
			$expected_type === $invoke( 'determine_product_attribute_upsert_type', $transfer_key, $transfer_type ),
			'Unexpected transfer routing for ' . $transfer_key . ' with type ' . $transfer_type
		);
	}
}

check_system_meta( 'skipped' === $invoke( 'determine_product_attribute_upsert_type', 'future_builtin', 'builtin' ), 'Unknown builtin must be skipped' );
check_system_meta( 'attribute' === $invoke( 'determine_product_attribute_upsert_type', 'material', 'attribute' ), 'Custom attribute transfer changed' );
check_system_meta( 'field' === $invoke( 'determine_product_attribute_upsert_type', 'care_instructions', 'field' ), 'Custom field transfer changed' );
check_system_meta( 'field' === $invoke( 'determine_product_attribute_upsert_type', 'wtai_id', '' ), 'Product identity transfer changed' );

// The transfer restriction must not hide native data from catalog reads.
$transfer_export_keys = array_column( $invoke( 'get_product_rest_consolidated_attributes', $product ), 'key' );
foreach ( array( 'ean', 'sku', 'price', 'stock_quantity', 'currency' ) as $transfer_key ) {
	check_system_meta( in_array( $transfer_key, $transfer_export_keys, true ), 'Catalog export lost ' . $transfer_key );
}

echo "Builtin attribute transfer smoke tests passed.\n";
