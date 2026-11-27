<?php
/**
 * Standalone category transfer regression: php tests/category-meta-transfer-smoke.php
 *
 * @package WriteTextAI
 */

define( 'ABSPATH', __DIR__ );
define( 'WTAI_API_LOGGING', false );

require_once __DIR__ . '/fixtures/class-wtai-test-rest-response.php';
require_once __DIR__ . '/fixtures/class-category-transfer-request.php';

/**
 * Provide the wtai is development environment regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_is_development_environment() {
	return false; }

/**
 * Provide the wtai get authorized rest user email regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_authorized_rest_user_email() {
	return 'actor@example.test'; }

/**
 * Provide the wtai get authorized rest user regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_authorized_rest_user() {
	return (object) array( 'ID' => 7 ); }

/**
 * Provide the wtai get store id regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_store_id() {
	return 'example.test'; }

/**
 * Provide the wtai is multilingual plugin active regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_is_multilingual_plugin_active() {
	return false; }

/**
 * Provide the is multisite regression fixture.
 *
 * @return mixed Fixture result.
 */
function is_multisite() {
	return false; }

/**
 * Provide the get option regression fixture.
 *
 * @return mixed Fixture result.
 */
function get_option() {
	return 'wordpress-seo'; }

/**
 * Provide the get term regression fixture.
 *
 * @return mixed Fixture result.
 */
function get_term() {
	return (object) array( 'term_id' => 42 ); }

/**
 * Provide the is wp error regression fixture.
 *
 * @return mixed Fixture result.
 */
function is_wp_error() {
	return false; }

/**
 * Provide the add action regression fixture.
 *
 * @return mixed Fixture result.
 */
function add_action() {}

/**
 * Provide the add filter regression fixture.
 *
 * @return mixed Fixture result.
 */
function add_filter() {}

/**
 * Provide the do action regression fixture.
 *
 * @return mixed Fixture result.
 */
function do_action() {}

/**
 * Provide the wtai save category field value regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_save_category_field_value() {
	global $category_write_succeeds;
	return $category_write_succeeds;
}

/**
 * Provide the wtai record category last activity regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_record_category_last_activity() {}

/**
 * Provide the wtai clean up yoast term indexable regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_clean_up_yoast_term_indexable() {}

/**
 * Provide the apply filters regression fixture.
 *
 * @param mixed $name Test input for name.
 * @param mixed $value Test input for value.
 * @return mixed Fixture result.
 */
function apply_filters( $name, $value ) {
	global $text_publish_calls;
	if ( 'wtai_field_conversion' === $name ) {
		return array(
			'category page title'       => 'page_title',
			'category page description' => 'page_description',
		)[ $value ] ?? $value;
	}
	if ( 'wtai_generate_category_text' === $name ) {
		return array(
			42 => array(
				'page_title'       => array(
					array(
						'id'    => 'title-id',
						'value' => 'New category title',
					),
				),
				'page_description' => array(
					array(
						'id'    => 'description-id',
						'value' => 'New category description',
					),
				),
			),
		);
	}
	if ( 'wtai_stored_generate_category_text' === $name ) {
		++$text_publish_calls;
		return array( 'http_header' => 200 );
	}
	if ( 'wtai_web_token' === $name ) {
		return 'test-token';
	}
	return $value;
}

require_once dirname( __DIR__ ) . '/includes/class-wtai-rest.php';
require_once __DIR__ . '/fixtures/class-category-test-rest.php';

$rest                    = new Category_Test_Rest();
$request                 = new Category_Transfer_Request();
$text_publish_calls      = 0;
$category_write_succeeds = false;
$failed                  = $rest->transfer( $request )->data;
if ( array( '42' ) !== $failed['failed'] || array() !== $failed['success']
	|| 'wtai_category_field_write_failed' !== $failed['errorReasons']['42'] || 0 !== $text_publish_calls ) {
	throw new RuntimeException( 'Failed category SEO write must fail transfer before Text publish.' );
}

$category_write_succeeds = true;
$passed                  = $rest->transfer( $request )->data;
if ( array( '42' ) !== $passed['success'] || array() !== $passed['failed'] || 1 !== $text_publish_calls ) {
	throw new RuntimeException( 'Persisted category SEO fields must complete transfer.' );
}
echo "Category meta transfer smoke tests passed.\n";
