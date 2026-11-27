<?php
/**
 * Isolated product pagination fixture.
 *
 * @package WriteTextAI
 */

/** Preserve the original request contract while varying pagination. */
class Pagination_Test_Request extends Language_Test_Request {
	/**
	 * Current page.
	 *
	 * @var int
	 */
	private $page;
	/**
	 * Page size.
	 *
	 * @var int
	 */
	private $size;
	/**
	 * Initialize a paginated request.
	 *
	 * @param int $page Page number.
	 * @param int $size Page size.
	 */
	public function __construct( $page, $size ) {
		parent::__construct( 'af-ZA' );
		$this->page = $page;
		$this->size = $size;
	}
	/**
	 * Read the selected request parameter.
	 *
	 * @param string $key Request key.
	 * @return mixed
	 */
	public function get_param( $key ) {
		if ( 'page' === $key ) {
			return $this->page;
		}
		if ( 'pageSize' === $key ) {
			return $this->size;
		}
		return parent::get_param( $key );
	}
}
