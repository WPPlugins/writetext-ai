<?php
/**
 * REST language fixture.
 *
 * @package WriteTextAI
 */

/**
 * Isolated WP Query fixture.
 */
class WP_Query {
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $max_num_pages = 1159;
	/**
	 * Fixture state.
	 *
	 * @var mixed
	 */
	public $found_posts = 1159;
	/**
	 * Provide construct for the REST language fixture.
	 *
	 * @param mixed $args Fixture argument.
	 */
	public function __construct( $args ) {
		if ( isset( $GLOBALS['fixture_product_query'] ) ) {
			$result              = ( $GLOBALS['fixture_product_query'] )( $args );
			$this->posts         = $result['ids'];
			$this->found_posts   = $result['total'];
			$this->max_num_pages = (int) ceil( $result['total'] / $args['posts_per_page'] );
		}
	}
	/**
	 * In-memory pagination results.
	 *
	 * @var array|null
	 */
	public $posts = null;
	/**
	 * Provide get posts for the REST language fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_posts() {
		return $this->posts ?? array( 62 ); }
}
