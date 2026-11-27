<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated WP Error fixture.
 */
class WP_Error {
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $code;
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $data;
	/**
	 * Provide construct for the REST language fixture.
	 *
	 * @param mixed $code Fixture argument.
	 * @param mixed $message Fixture argument.
	 * @param mixed $data Fixture argument.
	 */
	public function __construct( $code, $message, $data ) {
		$this->code = $code;
		$this->data = $data;
	}
}
