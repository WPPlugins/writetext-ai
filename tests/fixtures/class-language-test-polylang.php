<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated Language Test Polylang fixture.
 */
class Language_Test_Polylang {
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $model;
	/**
	 * Provide construct for the REST language fixture.
	 */
	public function __construct() {
		$this->model = new Language_Test_Polylang_Model(); }
	/**
	 * Provide set for the REST language fixture.
	 *
	 * @param mixed $key Fixture argument.
	 * @param mixed $value Fixture argument.
	 * @return mixed Fixture result.
	 */
	public function __set( $key, $value ) {
		$GLOBALS['current'] = $value->slug; }
}
