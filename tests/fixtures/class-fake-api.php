<?php
/**
 * Standalone regression fixture for Fake_Api.
 *
 * @package WriteTextAI
 */

/**
 * Lightweight Fake_Api regression fixture.
 */
class Fake_Api extends WTAI_API_Services {
	/**
	 * Regression fixture state.
	 *
	 * @var mixed
	 */
	public $responses = array();
	/**
	 * Regression fixture state.
	 *
	 * @var mixed
	 */
	public $calls = 0;
	/**
	 * Regression fixture state.
	 *
	 * @var mixed
	 */
	public $refreshes = 0;
	/**
	 * Regression fixture state.
	 *
	 * @var mixed
	 */
	public $issue_token = true;

	/**
	 * Provide the get admin web token regression fixture.
	 *
	 * @param mixed $force_refresh Test input for force refresh.
	 * @return mixed Fixture result.
	 */
	public function get_admin_web_token( $force_refresh = false ) {
		if ( $force_refresh ) {
			++$this->refreshes;
		}
		return $this->issue_token ? 'scoped-token' : '';
	}

	/**
	 * Provide the dispatch transport request regression fixture.
	 *
	 * @param mixed $url Test input for url.
	 * @param mixed $args Test input for args.
	 * @param mixed $method Test input for method.
	 * @return mixed Fixture result.
	 */
	protected function dispatch_transport_request( $url, $args, $method ) {
		++$this->calls;
		$next = array_shift( $this->responses );
		if ( is_wp_error( $next ) ) {
			return $next;
		}
		return array(
			'headers'  => array(),
			'body'     => $next[1],
			'response' => array( 'code' => $next[0] ),
		);
	}
}
