<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated Language Test Sitepress fixture.
 */
class Language_Test_Sitepress {
	/**
	 * Provide get setting for the REST language fixture.
	 *
	 * @param mixed $key Fixture argument.
	 * @param mixed $fallback Fixture argument.
	 * @return mixed Fixture result.
	 */
	public function get_setting( $key, $fallback ) {
		return 'hidden_languages' === $key ? array( 'hidden-af' ) : $fallback; }
	/**
	 * Provide get locale for the REST language fixture.
	 *
	 * @param mixed $code Fixture argument.
	 * @return mixed Fixture result.
	 */
	public function get_locale( $code ) {
		return 'hidden-af' === $code ? 'sq' : $GLOBALS['sources'][ $code ]; }
	/**
	 * Provide init settings for the REST language fixture.
	 *
	 * @param mixed $fixture_blog_id Fixture argument.
	 * @return mixed Fixture result.
	 */
	public function init_settings( $fixture_blog_id ) {}
}
