<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated WP REST Response fixture.
 */
class WP_REST_Response {
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $data;
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $status;
	/**
	 * Provide construct for the REST language fixture.
	 *
	 * @param mixed $data Fixture argument.
	 * @param mixed $status Fixture argument.
	 */
	public function __construct( $data, $status ) {
		$this->data   = $data;
		$this->status = $status;
	}
}
