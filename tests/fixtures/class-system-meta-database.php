<?php
/**
 * In-memory custom-field discovery fixture.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match WordPress fixture signatures.

/** In-memory discovery query boundary. */
class System_Meta_Database {
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $posts = 'fixture_posts';
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $postmeta = 'fixture_postmeta';
	/**
	 * Fixture table prefix.
	 *
	 * @var string
	 */
	public $prefix = 'fixture_';
	/**
	 * Parameters from the most recent discovery query.
	 *
	 * @var array
	 */
	public $last_params = array();
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $keys = array();
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $reads = 0;
	/** Preserve the query for this fixture without executing SQL.
	 *
	 * @param string $query SQL template.
	 * @param array  $params Query parameters.
	 * @return string
	 */
	public function prepare( $query, $params ) {
		$this->last_params = $params;
		return $query;
	}
	/** Return only fixture keys, applying the legacy exact skip contract.
	 *
	 * @param string $query SQL template.
	 * @return array
	 */
	public function get_col( $query ) {
		++$this->reads;
		return array_values( array_diff( $this->keys, array( 'legacy_skip' ) ) );
	}
}
