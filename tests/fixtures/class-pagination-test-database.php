<?php
/**
 * Isolated product pagination fixture.
 *
 * @package WriteTextAI
 */

/** SQL boundary for the WPML product query. */
class Pagination_Test_Database {
	/**
	 * Posts table.
	 *
	 * @var string
	 */
	public $posts = 'fixture_posts';
	/**
	 * Table prefix.
	 *
	 * @var string
	 */
	public $prefix = 'fixture_';
	/**
	 * Parameters for the current query.
	 *
	 * @var array
	 */
	private $params;
	/**
	 * Capture the query parameters without executing SQL.
	 *
	 * @param string $query SQL template.
	 * @param mixed  ...$params Values for the template.
	 * @return string
	 */
	public function prepare( $query, ...$params ) {
		$this->params = $params;
		return $query;
	}
	/**
	 * Return the selected in-memory product page.
	 *
	 * @param string $query Product query.
	 * @return array
	 */
	public function get_col( $query ) {
		language_expect( 'af', $this->params[0], 'Preserve WPML scope' );
		$size         = $this->params[1];
		$page         = (int) ( $this->params[2] / $size ) + 1;
		$stable_order = ( false !== strpos( $query, 'ORDER BY p.post_modified ASC, p.ID ASC' ) );
		return pagination_fixture_ids( $page, $size, $stable_order );
	}
	/**
	 * Return the fixture catalog size.
	 *
	 * @param string $query Count query.
	 * @return int
	 */
	public function get_var( $query ) {
		unset( $query );
		return 257;
	}
}
