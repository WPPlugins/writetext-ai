<?php
/**
 * Standalone adapter regression: php tests/text-read-error-smoke.php
 *
 * @package WriteTextAI
 */

define( 'ABSPATH', __DIR__ );
define( 'WTAI_ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WTAI_DOING_REST_API', true );
require_once __DIR__ . '/fixtures/class-wtai-test-init.php';
require_once __DIR__ . '/fixtures/class-wtai-test-error.php';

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
	return $value; }

/**
 * Provide the wtai get api base url regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_api_base_url() {
	return 'example.test'; }

/**
 * Provide the wtai get site language regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_site_language() {
	return 'en_US'; }

/**
 * Provide the wtai get store id regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_store_id() {
	return 'example.test'; }

/**
 * Provide the wtai get version regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_version() {
	return '5.0.1'; }

/**
 * Provide the wtai get active seo data regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_active_seo_data() {
	return array(
		'source'  => '',
		'version' => '',
	); }

/**
 * Provide the wtai get wp version regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_wp_version() {
	return '6.0'; }

/**
 * Provide the wtai get woocommerce version regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_woocommerce_version() {
	return '10.0'; }

/**
 * Provide the wtai get multilingual plugin used regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_multilingual_plugin_used() {
	return array(
		'plugin'  => '',
		'version' => '',
	); }

/**
 * Provide the get current user id regression fixture.
 *
 * @return mixed Fixture result.
 */
function get_current_user_id() {
	return 7; }

/**
 * Provide the is multisite regression fixture.
 *
 * @return mixed Fixture result.
 */
function is_multisite() {
	return false; }

/**
 * Provide the is wp error regression fixture.
 *
 * @param mixed $value Test input for value.
 * @return mixed Fixture result.
 */
function is_wp_error( $value ) {
	return $value instanceof WP_Error; }

/**
 * Provide the  regression fixture.
 *
 * @param mixed $value Test input for value.
 * @return mixed Fixture result.
 */
function __( $value ) {
	return $value; }

require_once dirname( __DIR__ ) . '/includes/class-wtai-api-services.php';
require_once __DIR__ . '/fixtures/class-fake-api.php';

/**
 * Provide the response regression fixture.
 *
 * @param mixed $code Test input for code.
 * @param mixed $body Test input for body.
 * @return mixed Fixture result.
 */
function response( $code, $body = '' ) {
	return array( $code, $body ); }

$api              = new Fake_Api();
$api->issue_token = false;
$missing_token    = $api->get_generate_product_text( array(), '243936', array( 'return_error' => true ) );
if ( ! is_wp_error( $missing_token ) || 'wtai_token_unavailable' !== $missing_token->get_error_code() || 0 !== $api->calls ) {
	throw new RuntimeException( 'A missing delegated token must fail before the upstream read.' );
}
$api->issue_token = true;
$api->responses   = array( response( 403 ) );
$denied           = $api->get_generate_product_text( array(), '243936', array( 'return_error' => true ) );
if ( ! is_wp_error( $denied ) || 'wtai_authorization_denied' !== $denied->get_error_code() || 1 !== $api->calls || 0 !== $api->refreshes ) {
	throw new RuntimeException( '403 generated-text read must fail without retry.' );
}

$api->responses = array( response( 200, '{"records":[]}' ) );
if ( array() !== $api->get_generate_product_text( array(), '243936', array( 'return_error' => true ) ) ) {
	throw new RuntimeException( 'Successful empty generated-text read must remain empty.' );
}

$api->responses = array( response( 401 ), response( 200, '{"records":[]}' ) );
if ( array() !== $api->get_generate_product_text( array(), '243936', array( 'return_error' => true ) ) || 1 !== $api->refreshes ) {
	throw new RuntimeException( '401 read must refresh and retry once.' );
}

$api->responses = array( response( 403 ) );
$denied_image   = $api->get_alt_text_for_images( array(), 0, array( '1903' ), false, true );
if ( ! is_wp_error( $denied_image ) || 'wtai_authorization_denied' !== $denied_image->get_error_code() || 1 !== $api->refreshes ) {
	throw new RuntimeException( '403 image-alt read must fail without retry.' );
}
$api->responses = array( new WP_Error( 'connection_failed' ) );
$unavailable    = $api->get_alt_text_for_images( array(), 0, array( '1903' ), false, true );
if ( ! is_wp_error( $unavailable ) || 'wtai_upstream_unavailable' !== $unavailable->get_error_code() ) {
	throw new RuntimeException( 'Transport failure must be distinct from empty image alt text.' );
}
echo "Text read error smoke tests passed.\n";
