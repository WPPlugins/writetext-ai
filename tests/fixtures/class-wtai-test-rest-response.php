<?php
/**
 * Standalone regression fixture for WP_REST_Response.
 *
 * @package WriteTextAI
 */

/**
 * Lightweight WP_REST_Response regression fixture.
 */
class WTAI_Test_REST_Response {
	/**
	 * Regression fixture state.
	 *
	 * @var mixed
	 */
	public $data;

	/**
	 * Provide the construct regression fixture.
	 *
	 * @param mixed $data Test input for data.
	 */
	public function __construct( $data ) {
		$this->data = $data; }
}

class_alias( 'WTAI_Test_REST_Response', 'WP_REST_Response' );
