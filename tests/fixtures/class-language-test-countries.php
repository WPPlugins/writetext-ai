<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated Language Test Countries fixture.
 */
class Language_Test_Countries {
	/**
	 * Provide get allowed countries for the REST language fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_allowed_countries() {
		return array( 'ZA' => 'South Africa' ); }
	/**
	 * Provide get shipping countries for the REST language fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_shipping_countries() {
		return $this->get_allowed_countries(); }
}
