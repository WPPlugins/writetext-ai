<?php
/**
 * Standalone regression fixture for WP_Error.
 *
 * @package WriteTextAI
 */

/**
 * Lightweight WP_Error regression fixture.
 */
class WTAI_Test_Error {
	/**
	 * Regression fixture state.
	 *
	 * @var mixed
	 */
	private $code;
	/**
	 * Regression fixture state.
	 *
	 * @var mixed
	 */
	private $data;

	/**
	 * Provide the construct regression fixture.
	 *
	 * @param mixed $code Test input for code.
	 * @param mixed $data Test input for data.
	 */
	public function __construct( $code, $data = null ) {
		$this->code = $code;
		$this->data = $data; }

	/**
	 * Provide the get error code regression fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_error_code() {
		return $this->code; }

	/**
	 * Provide the get error data regression fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_error_data() {
		return $this->data;
	}

	/**
	 * Provide the get error message regression fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_error_message() {
		return 'transport failed';
	}
}

class_alias( 'WTAI_Test_Error', 'WP_Error' );
