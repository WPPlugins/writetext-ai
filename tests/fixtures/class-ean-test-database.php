<?php
/**
 * EAN translation persistence fixture.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match integration signatures.

/** In-memory lookup query and timestamp restoration boundary. */
class EAN_Test_Database {
	/**
	 * Fixture posts.
	 *
	 * @var mixed
	 */
	public $posts = 'posts';
	/**
	 * Fixture wc product meta lookup.
	 *
	 * @var mixed
	 */
	public $wc_product_meta_lookup = 'lookup';
	/**
	 * Fixture last error.
	 *
	 * @var mixed
	 */
	public $last_error = '';
	/**
	 * Fixture params.
	 *
	 * @var mixed
	 */
	public $params = array();
	/**
	 * Capture prepared lookup parameters.
	 *
	 * @param string $query SQL template.
	 * @param array  $params Query arguments.
	 * @return string
	 */
	public function prepare( $query, $params ) {
		$this->params = $params;
		ean_check( false !== strpos( $query, 'NOT IN (' ), 'Translation group must be excluded from duplicate query' );
		return $query;
	}
	/**
	 * Find an unrelated barcode owner.
	 *
	 * @param string $query Prepared query.
	 * @return int|null
	 */
	public function get_var( $query ) {
		$value = $this->params[0];
		foreach ( $GLOBALS['ean_products'] as $id => $product ) {
			if ( $product && ! in_array( $id, array_slice( $this->params, 1 ), true ) && $product->value === $value ) {
				return $id;
			}
		}
		return null;
	}
	/**
	 * Restore in-memory timestamps.
	 *
	 * @param string $table Table name.
	 * @param array  $values Timestamp values.
	 * @param array  $where Product selector.
	 * @param mixed  ...$formats SQL formats.
	 */
	public function update( $table, $values, $where, ...$formats ) {
		$GLOBALS['ean_dates'][ $where['ID'] ] = $values;
	}
}
