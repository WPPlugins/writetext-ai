<?php
/**
 * Exercise product export pagination with tied timestamps using the shared REST fixtures.
 * Run in WordPress, polylang, and wpml modes; no database or HTTP writes.
 *
 * @package WriteTextAI
 */

define( 'WTAI_LANGUAGE_FIXTURE_ONLY', true );
require __DIR__ . '/rest-language-smoke.php';
require __DIR__ . '/fixtures/class-pagination-test-request.php';
require __DIR__ . '/fixtures/class-pagination-test-database.php';

if ( 'wpml' === $fixture_mode ) {
	add_filter(
		'wpml_post_language_details',
		static function () {
			return array( 'locale' => 'af' );
		}
	);
	add_filter(
		'wpml_element_language_code',
		static function () {
			return 'af';
		}
	);
	add_filter(
		'wpml_current_language',
		static function () {
			return 'af';
		}
	);
	add_filter(
		'wpml_active_languages',
		static function () {
			return icl_get_languages();
		}
	);
}

/**
 * Emulate a catalog with 257 products sharing modification timestamps in groups of 50.
 * Unspecified tie order is deliberately different between neighboring pages.
 *
 * @param int  $page Page number.
 * @param int  $size Page size.
 * @param bool $stable Whether the query specifies a unique tie-breaker.
 * @return array
 */
function pagination_fixture_ids( $page, $size, $stable ) {
	$ids = range( 1, 257 );
	usort(
		$ids,
		static function ( $left, $right ) use ( $page, $stable ) {
			$modified_order = intdiv( $left - 1, 50 ) <=> intdiv( $right - 1, 50 );
			return 0 !== $modified_order ? $modified_order : ( ( $stable || 1 === $page % 2 ) ? $left <=> $right : $right <=> $left );
		}
	);
	return array_slice( $ids, ( $page - 1 ) * $size, $size );
}

$GLOBALS['fixture_product_query'] = static function ( $args ) {
	language_expect( array( 'publish', 'draft', 'private', 'future', 'pending' ), $args['post_status'], 'Preserve product statuses' );
	if ( 'polylang' === $GLOBALS['fixture_mode'] ) {
		language_expect( 'af', $args['lang'], 'Preserve Polylang scope' );
	}
	return array(
		'ids'   => pagination_fixture_ids(
			$args['paged'],
			$args['posts_per_page'],
			array(
				'modified' => 'ASC',
				'ID'       => 'ASC',
			) === $args['orderby']
		),
		'total' => 257,
	);
};

/**
 * Preserve a fixture SQL literal.
 *
 * @param string $value SQL fixture literal.
 * @return string
 */
function esc_sql( $value ) {
	return $value;
}

// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The isolated WPML fixture supplies its database; WordPress is not loaded.
$wpdb = new Pagination_Test_Database();
foreach ( array( 1, 17, 100, 113 ) as $page_size ) {
	$actual     = array();
	$page_count = (int) ceil( 257 / $page_size );
	for ( $page_number = 1; $page_number <= $page_count; ++$page_number ) {
		$response = $rest->get_products( new Pagination_Test_Request( $page_number, $page_size ) )->data;
		language_expect( 257, $response['totalCount'], 'Preserve catalog total' );
		$actual = array_merge( $actual, array_column( $response['data'], 'recordId' ) );
	}
	language_expect( array_map( 'strval', range( 1, 257 ) ), $actual, 'Every product must appear once in stable order' );
}
echo 'Product pagination smoke tests passed (' . esc_html( $fixture_mode ) . ").\n";
