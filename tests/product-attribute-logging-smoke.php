<?php
/**
 * Standalone attribute-transfer logging and redaction regressions.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match WordPress fixture signatures.

// Reuse the existing isolated WordPress boundary and its regression checks.
require __DIR__ . '/system-meta-exclusion-smoke.php';
require __DIR__ . '/fixtures/class-wtai-test-error.php';
require __DIR__ . '/fixtures/class-transfer-logging-test-rest.php';

/**
 * Keep this fixture on one site.
 *
 * @return bool
 */
function is_multisite() {
	return false; }
/**
 * Read the fixture blog ID.
 *
 * @return int
 */
function get_current_blog_id() {
	return 1; }
/**
 * Normalize an integer fixture ID.
 *
 * @param mixed $value Input ID.
 * @return int
 */
function absint( $value ) {
	return abs( (int) $value ); }
/**
 * Identify the fixture product.
 *
 * @param int $id Product ID.
 * @return string
 */
function get_post_type( $id ) {
	return 'product'; }
/**
 * Preserve fixture values, optionally simulating an unexpected server exception.
 *
 * @param mixed $value Input.
 * @return mixed
 * @throws RuntimeException For the unexpected-failure case.
 */
function wc_clean( $value ) {
	if ( ! empty( $GLOBALS['fixture_throw'] ) ) {
		throw new RuntimeException( 'private-value-must-not-be-logged' );
	}
	return $value;
}
/**
 * Preserve fixture request values.
 *
 * @param mixed $value Input.
 * @return mixed
 */
function wp_unslash( $value ) {
	return stripslashes( $value ); }
/**
 * Use the fixture attribute slug.
 *
 * @param string $value Slug.
 * @return string
 */
function wc_sanitize_taxonomy_name( $value ) {
	return $value; }
/**
 * Treat the fixture attribute as new.
 *
 * @param string $value Slug.
 * @return int
 */
function wc_attribute_taxonomy_id_by_name( $value ) {
	return 0; }
/**
 * Simulate a WooCommerce attribute-definition failure.
 *
 * @param array $data Definition.
 * @return WP_Error
 */
function wc_create_attribute( $data ) {
	return new WP_Error( 'year' === $data['slug'] ? 'invalid_product_attribute_slug_reserved_name' : 'attribute_slug_too_long' ); }

/**
 * Write fixture metadata without a database.
 *
 * @param int    $id Product ID.
 * @param string $key Metadata key.
 * @param mixed  $value New value.
 */
function update_post_meta( $id, $key, $value ) {
	$GLOBALS['fixture_meta'][ wp_unslash( $key ) ] = $value;
}
/**
 * Escape metadata keys as WordPress does before writing.
 *
 * @param string $value Metadata key.
 * @return string
 */
function wp_slash( $value ) {
	return addslashes( $value );
}
/**
 * Match existing metadata by its exact key.
 *
 * @param string $type Meta type.
 * @param int    $id Product ID.
 * @param string $key Meta key.
 * @return bool
 */
function metadata_exists( $type, $id, $key ) {
	return array_key_exists( $key, $GLOBALS['fixture_meta'] );
}
/**
 * Clear fixture discovery caches without WordPress.
 *
 * @param string $key Cache key.
 */
function delete_option( $key ) {
	unset( $GLOBALS['fixture_options'][ $key ] );
}

$logging_rest      = new Transfer_Logging_Test_Rest();
$attribute_request = new class() {
	/**
	 * Request JSON.
	 *
	 * @var array
	 */
	public $data;
	/**
	 * Read request JSON.
	 *
	 * @return array
	 */
	public function get_json_params() {
		return $this->data; }
};
$send_attributes   = static function ( $items, $extra = array() ) use ( $logging_rest, $attribute_request ) {
	$logging_rest->entries   = array();
	$attribute_request->data = array_merge(
		array(
			'storeId'  => 'fixture.test',
			'products' => array(
				array(
					'recordId'   => 42,
					'attributes' => $items,
				),
			),
		),
		$extra
	);
	return $logging_rest->upsert_product_attribute( $attribute_request );
};
$blocked           = array(
	'key'   => 'sku',
	'type'  => 'field',
	'value' => 'private-value-must-not-be-logged',
);
$response          = $send_attributes( array( $blocked ) )->data;
$outcome           = $logging_rest->outcomes()[0];
check_system_meta( array( '42' ) === $response['skipped'] && 'builtin_transfer_not_allowed' === $outcome['reason'], 'Blocked builtin skip reason missing' );
check_system_meta( 'sku' === $outcome['attributeKey'] && '42' === $outcome['recordId'] && 'writextai-rest-product-attributes.log' === $outcome['file'], 'Attribute diagnostic context missing' );
check_system_meta( false === strpos( wp_json_encode( $outcome ), $blocked['value'] ), 'Transferred value leaked to logs' );

$unchanged = array(
	'key'   => 'care_instructions',
	'type'  => 'field',
	'value' => get_post_meta( 42, 'care_instructions', true ),
);
$response  = $send_attributes( array( $unchanged ) )->data;
check_system_meta( array( '42' ) === $response['skipped'] && 'value_unchanged' === $logging_rest->outcomes()[0]['reason'], 'Unchanged field skip reason missing' );

$failed_product                  = new class() extends System_Meta_Product {
	/**
	 * Reject a barcode while echoing its value to test error redaction.
	 *
	 * @param string $value Barcode.
	 * @throws RuntimeException Invalid fixture barcode.
	 */
	public function set_global_unique_id( $value ) {
		throw new RuntimeException( esc_html( 'Invalid barcode ' . $value ) ); }
	/**
	 * Expose the variation-generator failure boundary.
	 *
	 * @param string $type Product type.
	 * @return bool
	 */
	public function is_type( $type ) {
		return 'variable' === $type; }
};
$GLOBALS['fixture_products'][42] = $failed_product;
$year_attribute                  = array(
	'key'   => 'attr-year',
	'type'  => 'attribute',
	'value' => '2026',
);
$response                        = $send_attributes( array( $year_attribute ), array( 'createVariants' => true ) )->data;
$outcome                         = $logging_rest->outcomes()[0];
check_system_meta( array( '42' ) === $response['skipped'] && array() === $response['failed'], 'Reserved slug should skip without attempting variation creation' );
check_system_meta( 'skipped' === $outcome['operation'] && 'invalid_product_attribute_slug_reserved_name' === $outcome['reason'] && 'year' === $outcome['attributeKey'], 'Reserved skip must preserve the WooCommerce reason in its log' );
$response = $send_attributes( array( $year_attribute, $unchanged ) )->data;
check_system_meta( array( '42' ) === $response['skipped'] && array() === $response['failed'], 'Reserved plus unchanged attributes should remain skipped' );
$response = $send_attributes(
	array(
		$year_attribute,
		array(
			'key'   => 'material',
			'type'  => 'attribute',
			'value' => 'Cotton',
		),
	)
)->data;
check_system_meta( array( '42' ) === $response['failed'], 'Reserved skip must not hide another attribute failure' );
$response = $send_attributes(
	array(
		$year_attribute,
		array(
			'key'   => 'material_note',
			'type'  => 'field',
			'value' => 'Valid custom field',
		),
	),
	array( 'noUpdateOnModifiedDate' => true )
)->data;
check_system_meta( array( '42' ) === $response['success'] && array() === $response['failed'] && 'Valid custom field' === get_post_meta( 42, 'material_note', true ), 'Reserved skip must allow another valid field to transfer' );

$response = $send_attributes(
	array(
		array(
			'key'   => 'ean',
			'type'  => 'builtin',
			'value' => 'private-value-must-not-be-logged',
		),
	)
)->data;
$outcome  = $logging_rest->outcomes()[0];
check_system_meta( array( '42' ) === $response['failed'] && 'builtin_attribute_update_failed' === $outcome['reason'], 'Barcode failure reason missing' );
check_system_meta( false === strpos( $outcome['message'], 'private-value-must-not-be-logged' ) && false !== strpos( $outcome['message'], '[redacted]' ), 'Barcode error value not redacted' );

$response = $send_attributes(
	array(
		array(
			'key'   => 'material',
			'type'  => 'attribute',
			'value' => 'private-value-must-not-be-logged',
		),
	)
)->data;
check_system_meta( array( '42' ) === $response['failed'] && 'attribute_slug_too_long' === $logging_rest->outcomes()[0]['reason'], 'Taxonomy error code missing' );
$response = $send_attributes( array( $unchanged ), array( 'createVariants' => true ) )->data;
check_system_meta( array( '42' ) === $response['failed'] && 'wtai_variation_generation_unavailable' === $logging_rest->outcomes()[1]['reason'], 'Variation error not logged' );

$response = $send_attributes( array( $blocked ), array( 'recordId' => 42 ) );
check_system_meta( is_wp_error( $response ) && 'wtai_invalid_payload' === $logging_rest->outcomes()[0]['reason'], 'Request validation reason missing' );
$response = $send_attributes(
	array(
		array(
			'key'  => 'material',
			'type' => 'attribute',
		),
	)
);
check_system_meta( is_wp_error( $response ) && 'wtai_invalid_attribute_value' === $logging_rest->outcomes()[0]['reason'], 'Attribute validation reason missing' );

$GLOBALS['fixture_throw'] = true;
try {
	$send_attributes( array( $blocked ) );
	throw new LogicException( 'Unexpected server failure was swallowed.' );
} catch ( RuntimeException $expected_exception ) {
	check_system_meta( 'uncaught_attribute_transfer_error' === $logging_rest->outcomes()[0]['reason'], 'Unexpected server failure not logged' );
	check_system_meta( false === strpos( wp_json_encode( $logging_rest->outcomes() ), 'private-value-must-not-be-logged' ), 'Unexpected exception leaked a value' );
}
$GLOBALS['fixture_throw']      = false;
$logging_rest->logging_enabled = false;
$send_attributes( array( $blocked ) );
check_system_meta( array() === $logging_rest->entries, 'Disabled attribute logging wrote entries' );
echo "Product attribute outcome logging smoke tests passed.\n";

require __DIR__ . '/fixtures/class-casing-test-attribute.php';
$local_attribute = new Casing_Test_Attribute();
$local_attribute->set_id( 0 );
$local_attribute->set_name( 'Test custom field' );
$local_attribute->set_options( array( 'Test 123' ) );
$local_attribute->set_position( 4 );
$local_attribute->set_visible( false );
$local_attribute->set_variation( true );
$local_product        = new class( $local_attribute ) extends System_Meta_Product {
	/** Saved product-local attributes.
	 *
	 * @var array
	 */
	private $attributes;
	/** Number of product saves.
	 *
	 * @var int
	 */
	public $saves = 0;
	/** Start with the existing product-local attribute.
	 *
	 * @param WC_Product_Attribute $attribute Existing attribute.
	 */
	public function __construct( $attribute ) {
		$this->attributes = array( 'test-custom-field' => $attribute );
	}
	/** Read current product attributes.
	 *
	 * @return array
	 */
	public function get_attributes() {
		return $this->attributes;
	}
	/** Assign the product attributes.
	 *
	 * @param array $attributes Product attributes to save.
	 */
	public function set_attributes( $attributes ) {
		$this->attributes = $attributes;
	}
	/** Read the current value by attribute name or slug.
	 *
	 * @param string $key Attribute name or slug.
	 */
	public function get_attribute( $key ) {
		return implode( ' | ', $this->attributes[ sanitize_title( $key ) ]->get_options() );
	}
	/** Record a product save. */
	public function save() {
		++$this->saves;
	}
};
$fixture_products[42] = $local_product;
$local_update         = array(
	'key'         => 'Test custom field',
	'label'       => 'Test custom field',
	'type'        => 'attribute',
	'contentType' => 'text',
	'value'       => 'Test 123341',
);
$response             = $send_attributes( array( $local_update ) )->data;
check_system_meta( array( '42' ) === $response['success'], 'Local attribute transfer went through global taxonomy creation' );
$local_export = new ReflectionMethod( WTAI_Rest::class, 'get_product_rest_custom_attributes' );
$local_rows   = $local_export->invoke( $logging_rest, $local_product );
check_system_meta( 1 === count( $local_rows ) && 'test-custom-field' === $local_rows[0]['key'] && 'Test 123341' === $local_rows[0]['value'], 'Catalog readback must contain one updated row with its original slug' );
$stored = $local_product->get_attributes()['test-custom-field'];
check_system_meta( 0 === $stored->get_id() && 'Test custom field' === $stored->get_name() && 4 === $stored->get_position() && ! $stored->get_visible() && $stored->get_variation(), 'Updating options changed local attribute settings' );

$local_update['key'] = 'test-custom-field';
$response            = $send_attributes( array( $local_update ) )->data;
check_system_meta( array( '42' ) === $response['skipped'] && 1 === $local_product->saves, 'Repeat transfer using the exported slug must be unchanged' );

$local_update['key']         = 'attr-test-custom-field';
$local_update['contentType'] = 'array';
$local_update['value']       = array( 'Sound, light', 'Two values' );
$response                    = $send_attributes( array( $local_update ) )->data;
$stored                      = $local_product->get_attributes()['test-custom-field'];
check_system_meta( array( '42' ) === $response['success'] && $local_update['value'] === $stored->get_options(), 'Legacy attr- key failed to update the local attribute without splitting its option' );

$local_update['key'] = 'another-attribute';
$response            = $send_attributes( array( $local_update ) )->data;
check_system_meta( array( '42' ) === $response['failed'] && 2 === $local_product->saves, 'A different key with the same label must follow the existing global attribute path' );
$prefixed_attribute = clone $local_attribute;
$prefixed_attribute->set_name( 'Attr-test-custom-field' );
$local_product->set_attributes( $local_product->get_attributes() + array( 'attr-test-custom-field' => $prefixed_attribute ) );
foreach ( array( 'attr-test-custom-field', 'attr-attr-test-custom-field' ) as $key ) {
	$local_update['key']   = $key;
	$local_update['value'] = array( $key );
	$response              = $send_attributes( array( $local_update ) )->data;
	$stored                = $local_product->get_attributes();
	check_system_meta( array( '42' ) === $response['success'] && $local_update['value'] === $stored['attr-test-custom-field']->get_options(), 'A literal attr- slug or its legacy alias was routed to the wrong attribute' );
}
$fixture_options['wtai_custom_product_fields_en'] = array( 'Attr-Ingredient_Note' => 'Attr-Ingredient_Note' );
$inventory                                        = $logging_rest->get_product_attributes( new System_Meta_Request() )->data['data'];
$inventory_keys                                   = array_column( $inventory, 'type', 'key' );
check_system_meta( 'attribute' === ( $inventory_keys['test-custom-field'] ?? '' ), 'Inventory did not export the unprefixed product slug' );
check_system_meta( 'attribute' === ( $inventory_keys['attr-test-custom-field'] ?? '' ), 'Inventory stripped a literal attribute prefix' );
check_system_meta( 'field' === ( $inventory_keys['Attr-Ingredient_Note'] ?? '' ), 'Inventory changed the exact custom field key' );
echo "Product-local attribute transfer smoke tests passed.\n";

foreach ( array( 'New custom field', 'Mixed_Case', 'Field;note', 'Supplier\\Code' ) as $field_key ) {
	$fixture_meta[ $field_key ] = '123456';
	$field                      = array(
		'key'   => $field_key,
		'type'  => 'Field',
		'value' => '123456123',
	);
	$meta_keys                  = array_keys( $fixture_meta );
	$response                   = $send_attributes( array( $field ), array( 'noUpdateOnModifiedDate' => true ) )->data;
	check_system_meta( array( '42' ) === $response['success'], 'Custom field did not transfer' );
	check_system_meta( '123456123' === $fixture_meta[ $field_key ] && array_keys( $fixture_meta ) === $meta_keys, 'Transfer changed the exact metadata key or created a normalized alias' );
	$response = $send_attributes( array( $field ), array( 'noUpdateOnModifiedDate' => true ) )->data;
	check_system_meta( array( '42' ) === $response['skipped'], 'Sending the same custom field value should be unchanged' );
}
$fixture_meta['_Private Field'] = 'protected';
foreach ( array( 'Missing Custom Field', '_Private Field' ) as $field_key ) {
	$field    = array(
		'key'   => $field_key,
		'type'  => 'Field',
		'value' => '123456123',
	);
	$before   = $fixture_meta;
	$response = $send_attributes( array( $field ), array( 'noUpdateOnModifiedDate' => true ) );
	check_system_meta( is_wp_error( $response ) && $before === $fixture_meta, 'A missing or protected noncanonical field must not write metadata' );
}
echo "Exact custom field key transfer checks passed.\n";
