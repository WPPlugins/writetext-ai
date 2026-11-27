<?php
/**
 * Taxonomy casing regression without database or HTTP writes.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match WordPress boundary signatures.
require __DIR__ . '/system-meta-exclusion-smoke.php';
require __DIR__ . '/fixtures/class-wtai-test-error.php';
require __DIR__ . '/fixtures/class-casing-test-attribute.php';

/** Look up a term in the requested taxonomy.
 *
 * @param string $name Name.
 * @param string $taxonomy Taxonomy.
 * @return array|null
 */
function term_exists( $name, $taxonomy ) {
	foreach ( $GLOBALS['casing_terms'][ $taxonomy ] ?? array() as $id => $term ) {
		if ( sanitize_title( $name ) === $term->slug ) {
			return array( 'term_id' => $id );
		}
	}
	return null;
}
/** Read an existing term.
 *
 * @param int    $id ID.
 * @param string $taxonomy Taxonomy.
 * @return object|WP_Error
 */
function get_term( $id, $taxonomy ) {
	return $GLOBALS['casing_terms'][ $taxonomy ][ $id ] ?? new WP_Error( 'missing_term' );
}
/** Insert a new term.
 *
 * @param string $name Name.
 * @param string $taxonomy Taxonomy.
 * @return array
 */
function wp_insert_term( $name, $taxonomy ) {
	$id = 100 + count( $GLOBALS['casing_terms'][ $taxonomy ] ?? array() );
	$GLOBALS['casing_terms'][ $taxonomy ][ $id ] = (object) array(
		'name' => $name,
		'slug' => sanitize_title( $name ),
	);
	return array( 'term_id' => $id );
}
/** Rename only the requested term, optionally failing.
 *
 * @param int    $id ID.
 * @param string $taxonomy Taxonomy.
 * @param array  $args Changes.
 * @return array|WP_Error
 */
function wp_update_term( $id, $taxonomy, $args ) {
	$GLOBALS['casing_updates'][] = array( $id, $taxonomy, $args );
	if ( ! empty( $GLOBALS['casing_failure'] ) ) {
		return new WP_Error( 'term_update_failed' );
	}
	$GLOBALS['casing_terms'][ $taxonomy ][ $id ]->name = $GLOBALS['casing_filtered_name'] ?? $args['name'];
	return array( 'term_id' => $id );
}

/** Normalize a fixture ID.
 *
 * @param mixed $value ID.
 * @return int
 */
function absint( $value ) {
	return abs( (int) $value );
}
/** Resolve an existing attribute.
 *
 * @param string $name Slug.
 * @return int
 */
function wc_attribute_taxonomy_id_by_name( $name ) {
	return 1;
}
/** Preserve the attribute definition.
 *
 * @param int   $id ID.
 * @param array $args Definition.
 * @return int
 */
function wc_update_attribute( $id, $args ) {
	return $id;
}
/** Preserve fixture slugs.
 *
 * @param string $name Name.
 * @return string
 */
function wc_sanitize_taxonomy_name( $name ) {
	return $name;
}
/** Resolve the taxonomy.
 *
 * @param string $name Slug.
 * @return string
 */
function wc_attribute_taxonomy_name( $name ) {
	return 'pa_' . $name;
}
/** Fixture taxonomies are registered.
 *
 * @param string $name Taxonomy.
 * @return bool
 */
function taxonomy_exists( $name ) {
	return true;
}

$casing_terms          = array(
	'pa_color'  => array(
		72 => (object) array(
			'name' => 'orange',
			'slug' => 'orange',
		),
	),
	'pa_finish' => array(
		73 => (object) array(
			'name' => 'orange',
			'slug' => 'orange',
		),
	),
);
$casing_updates        = array();
$casing_upsert         = new ReflectionMethod( WTAI_Rest::class, 'upsert_product_attribute_terms' );
$casing_rest           = new WTAI_Rest();
$fixture_meta['color'] = 'orange';
$ids                   = $casing_upsert->invoke( $casing_rest, 'pa_color', array( 'Orange' ) );
check_system_meta( array( 72 ) === $ids, 'Casing change must retain the term ID' );
check_system_meta( 'Orange' === $casing_terms['pa_color'][72]->name, 'Existing term casing was not updated' );
check_system_meta( 'orange' === $casing_terms['pa_color'][72]->slug, 'Casing change altered the slug' );
check_system_meta( 'orange' === $casing_terms['pa_finish'][73]->name, 'Another taxonomy was renamed' );
check_system_meta( 'orange' === $fixture_meta['color'], 'Product metadata was changed' );
check_system_meta( array( 'name' => 'Orange' ) === $casing_updates[0][2], 'Only the display name may change' );
$casing_upsert->invoke( $casing_rest, 'pa_color', array( 'Orange' ) );
check_system_meta( 1 === count( $casing_updates ), 'Repeat transfer unnecessarily renamed the term' );
$casing_terms['pa_color'][72]->name = 'Different name';
$casing_upsert->invoke( $casing_rest, 'pa_color', array( 'Orange' ) );
check_system_meta( 'Different name' === $casing_terms['pa_color'][72]->name, 'Slug collision renamed a non-case-equivalent term' );
$casing_terms['pa_color'][72]->name = 'orange';
$casing_failure                     = true;
$result                             = $casing_upsert->invoke( $casing_rest, 'pa_color', array( 'Orange' ) );
check_system_meta( is_wp_error( $result ) && 'term_update_failed' === $result->get_error_code(), 'Term update failure was swallowed' );
check_system_meta( 'orange' === $casing_terms['pa_color'][72]->name, 'Failed update changed the term' );
$casing_failure = false;
$ids            = $casing_upsert->invoke( $casing_rest, 'pa_color', array( 'Deep Blue', 'Orange' ) );
check_system_meta( 'Deep Blue' === $casing_terms['pa_color'][ $ids[0] ]->name && 72 === $ids[1], 'Mixed new and existing terms lost casing or identity' );
echo "Taxonomy casing checks passed.\n";

$casing_apply                       = new ReflectionMethod( WTAI_Rest::class, 'apply_product_custom_attribute_update' );
$casing_attribute                   = new Casing_Test_Attribute();
$casing_product                     = new class( $casing_attribute ) extends System_Meta_Product {
	/**
	 * Existing taxonomy attribute.
	 *
	 * @var object
	 */
	private $attribute;
	/**
	 * Keep an existing product assignment.
	 *
	 * @param object $attribute Existing attribute.
	 */
	public function __construct( $attribute ) {
		$this->attribute = $attribute;
	}
	/**
	 * Read saved product attributes.
	 *
	 * @return array
	 */
	public function get_attributes() {
		return array( 'pa_color' => $this->attribute );
	}
	/** Read the stored term name.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return string
	 */
	public function get_attribute( $taxonomy ) {
		return $GLOBALS['casing_terms'][ $taxonomy ][72]->name;
	}
};
$fixture_products[42]               = $casing_product;
$casing_input                       = array(
	'key'         => 'color',
	'label'       => 'Color',
	'value'       => 'Orange',
	'term_values' => array( 'Orange' ),
);
$casing_terms['pa_color'][72]->name = 'Different name';
$result                             = $casing_apply->invoke( $casing_rest, 42, $casing_input, true );
check_system_meta( 'Different name' === $result['value'], 'Response echoed input instead of stored name' );
$casing_terms['pa_color'][72]->name = 'orange';
$casing_filtered_name               = 'ORANGE';
$result                             = $casing_apply->invoke( $casing_rest, 42, $casing_input, true );
check_system_meta( 'ORANGE' === $result['value'] && 'updated' === $result['operation'], 'Response missed the saved filtered name or casing update' );
unset( $casing_filtered_name );
$casing_failure = true;
$result         = $casing_apply->invoke( $casing_rest, 42, $casing_input, true );
check_system_meta( 'error' === $result['operation'] && 'term_update_failed' === $result['error_code'], 'Response reported a failed term update as success' );
echo "Saved taxonomy value response checks passed.\n";
