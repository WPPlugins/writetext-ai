<?php
/**
 * Product identity for custom-field export regression.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match WordPress fixture signatures.

/** Product identity fixture. */
class System_Meta_Product {
	/** Return the fixture product ID. */
	public function get_id() {
		return 42; }
	/** Supply native product behavior for the tested read paths.
	 *
	 * @param string $name Method name.
	 * @param array  $args Method arguments.
	 * @return mixed
	 */
	public function __call( $name, $args ) {
		$values = array(
			'get_type'               => 'simple',
			'get_price'              => '90',
			'get_sku'                => 'BUNDLE-42',
			'get_stock_status'       => 'instock',
			'get_stock_quantity'     => 7,
			'get_attributes'         => array(),
			'get_category_ids'       => array(),
			'get_tag_ids'            => array(),
			'get_catalog_visibility' => 'visible',
			'is_type'                => false,
			'is_virtual'             => false,
			'is_downloadable'        => false,
		);
		return $values[ $name ] ?? '';
	}
}
