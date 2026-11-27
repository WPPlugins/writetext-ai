<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated WP Term Query fixture.
 */
class WP_Term_Query {
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	private $args;
	/**
	 * Provide construct for the REST language fixture.
	 *
	 * @param mixed $args Fixture argument.
	 */
	public function __construct( $args ) {
		$this->args = $args; }
	/**
	 * Provide get terms for the REST language fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_terms() {
		return 'count' === $this->args['fields'] ? 1 : array( 12 ); }
}
