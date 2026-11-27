<?php
/**
 * Standalone regression smoke test: php tests/transfer-read-result-smoke.php
 *
 * @package WriteTextAI
 */

define( 'ABSPATH', __DIR__ );
define( 'WTAI_API_LOGGING', false );

require_once __DIR__ . '/fixtures/class-wtai-test-error.php';
require_once __DIR__ . '/fixtures/class-wtai-test-rest-response.php';
require_once __DIR__ . '/fixtures/class-transfer-request.php';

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
	return ''; }

/**
 * Provide the get post status regression fixture.
 *
 * @return mixed Fixture result.
 */
function get_post_status() {
	return $GLOBALS['fixture_post_status'] ?? 'publish'; }

/**
 * Provide the is wp error regression fixture.
 *
 * @param mixed $value Test input for value.
 * @return mixed Fixture result.
 */
function is_wp_error( $value ) {
	return $value instanceof WP_Error; }

/**
 * Provide the sanitize key regression fixture.
 *
 * @param mixed $value Test input for value.
 * @return mixed Fixture result.
 */
function sanitize_key( $value ) {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', $value ) ); }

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
 * Provide the apply filters regression fixture.
 *
 * @param mixed $name Test input for name.
 * @param mixed $value Test input for value.
 * @return mixed Fixture result.
 */
function apply_filters( $name, $value ) {
	global $read_result, $image_result;
	if ( isset( $GLOBALS['fixture_filters'][ $name ] ) ) {
		return ( $GLOBALS['fixture_filters'][ $name ] )( $value );
	}
	if ( 'wtai_generate_product_text' === $name ) {
		return $read_result;
	}
	if ( 'wtai_get_alt_text_for_images' === $name ) {
		return $image_result;
	}
	if ( 'wtai_web_token' === $name ) {
		return 'test-token';
	}
	return $value;
}

require_once dirname( __DIR__ ) . '/includes/class-wtai-rest.php';
require_once __DIR__ . '/fixtures/class-test-rest.php';
$rest    = new Test_Rest();
$request = new Transfer_Request();

$image_ids    = array( '1903' );
$image_result = array();
$read_result  = new WP_Error(
	'wtai_authorization_denied',
	array(
		'resource' => 'generated_text',
		'status'   => 403,
	)
);
$failed       = $rest->transfer( $request )->data;
if ( array( '243936' ) !== $failed['failed'] || array() !== $failed['skipped']
	|| 'wtai_authorization_denied' !== $failed['errorReasons']['243936']
	|| array(
		'resource' => 'generated_text',
		'status'   => 403,
	) !== $failed['errorDetails']['243936'] ) {
	throw new RuntimeException( 'Forbidden generated-text read must fail the transfer.' );
}

$image_result = new WP_Error(
	'wtai_authorization_denied',
	array(
		'resource' => 'image_alt_text',
		'status'   => 401,
	)
);
$read_result  = array();
$failed_image = $rest->transfer( $request )->data;
if ( array( '243936' ) !== $failed_image['failed'] || array() !== $failed_image['skipped']
	|| array(
		'resource' => 'image_alt_text',
		'status'   => 401,
	) !== $failed_image['errorDetails']['243936'] ) {
	throw new RuntimeException( 'Forbidden image-alt read must fail the transfer.' );
}

$image_result = array();
$read_result  = array();
$empty        = $rest->transfer( $request )->data;
if ( array( '243936' ) !== $empty['skipped'] || array() !== $empty['failed'] ) {
	throw new RuntimeException( 'Successful empty generated-text read must skip the transfer.' );
}
echo "Transfer read result smoke tests passed.\n";
