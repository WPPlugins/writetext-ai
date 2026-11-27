<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated WPML Temporary Switch Language fixture.
 */
class WPML_Temporary_Switch_Language {
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	private $previous;
	/**
	 * Provide construct for the REST language fixture.
	 *
	 * @param mixed $sitepress Fixture argument.
	 * @param mixed $code Fixture argument.
	 */
	public function __construct( $sitepress, $code ) {
		$this->previous     = $GLOBALS['current'];
		$GLOBALS['current'] = $code;
	}
	/**
	 * Provide restore lang for the REST language fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function restore_lang() {
		$GLOBALS['current'] = $this->previous; }
}
