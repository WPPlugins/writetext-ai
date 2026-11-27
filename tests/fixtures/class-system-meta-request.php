<?php
/**
 * Request scope and stale selection fixture.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match WordPress fixture signatures.

/** Request for attribute inventory and generation record reads. */
class System_Meta_Request {
	/**
	 * Requested inventory language.
	 *
	 * @var string|null
	 */
	private $language;

	/**
	 * Create a request with an optional inventory language.
	 *
	 * @param string|null $language Requested inventory language.
	 */
	public function __construct( $language = null ) {
		$this->language = $language;
	}

	/** Get the validated fixture store or the requested language.
	 *
	 * @param string $key Parameter key.
	 * @return string|null
	 */
	public function get_param( $key ) {
		return 'language' === $key ? $this->language : 'fixture.test';
	}
	/** Select every cached key, including excluded system controls.
	 *
	 * @return array
	 */
	public function get_json_params() {
		return array(
			'storeId'    => 'fixture.test',
			'language'   => 'en',
			'recordId'   => 42,
			'type'       => 'Product',
			'parameters' => array( 'attributes' => array_merge( array_keys( $GLOBALS['fixture_meta'] ), array( 'price' ) ) ),
		);
	}
}
