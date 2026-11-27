<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated Language Test Request fixture.
 */
class Language_Test_Request {
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	private $params;
	/**
	 * Provide construct for the REST language fixture.
	 *
	 * @param mixed $language Fixture argument.
	 * @param mixed $record_id Fixture argument.
	 * @param mixed $store Fixture argument.
	 */
	public function __construct( $language, $record_id = 0, $store = 'example.test/shop' ) {
		$this->params = array(
			'language' => $language,
			'recordId' => $record_id,
			'storeId'  => $store,
			'page'     => 1,
			'pageSize' => 1,
		);
	}
	/**
	 * Provide get param for the REST language fixture.
	 *
	 * @param mixed $key Fixture argument.
	 * @return mixed Fixture result.
	 */
	public function get_param( $key ) {
		return $this->params[ $key ] ?? ''; }
}
