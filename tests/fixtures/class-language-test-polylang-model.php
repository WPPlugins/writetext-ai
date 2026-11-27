<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated Language Test Polylang Model fixture.
 */
class Language_Test_Polylang_Model {
	/**
	 * Provide get language for the REST language fixture.
	 *
	 * @param mixed $slug Fixture argument.
	 * @return mixed Fixture result.
	 */
	public function get_language( $slug ) {
		return isset( $GLOBALS['sources'][ $slug ] ) ? (object) array( 'slug' => $slug ) : false;
	}
}
