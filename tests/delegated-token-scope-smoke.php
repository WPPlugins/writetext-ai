<?php
/**
 * Standalone cache regression: php tests/delegated-token-scope-smoke.php rest|cron
 *
 * @package WriteTextAI
 */

define( 'ABSPATH', __DIR__ );
define( 'WTAI_ABSPATH', dirname( __DIR__ ) . '/' );
if ( 'cron' === ( $argv[1] ?? 'rest' ) ) {
	define( 'WTAI_DOING_WP_CRON', true );
	define( 'WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID', 7 );
} else {
	define( 'WTAI_DOING_REST_API', true );
	define( 'WTAI_DOING_REST_API_USER_ID', 7 );
}
require_once __DIR__ . '/fixtures/class-wtai-test-init.php';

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
 * Provide the wtai get api base url regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_api_base_url() {
	return 'example.test'; }

/**
 * Provide the wtai get user token meta name regression fixture.
 *
 * @return mixed Fixture result.
 */
function wtai_get_user_token_meta_name() {
	return 'wtai_web_token'; }

/**
 * Provide the get user by regression fixture.
 *
 * @return mixed Fixture result.
 */
function get_user_by() {
	return (object) array(
		'ID'         => 7,
		'user_email' => 'actor@example.test',
	); }

/**
 * Provide the current time regression fixture.
 *
 * @return mixed Fixture result.
 */
function current_time() {
	return gmdate( 'Y-m-d H:i:s' ); }

/**
 * Provide the get option regression fixture.
 *
 * @return mixed Fixture result.
 */
function get_option() {
	return ''; }

$cache = array();
$meta  = array();

/**
 * Provide the wp cache get regression fixture.
 *
 * @param mixed $key Test input for key.
 * @return mixed Fixture result.
 */
function wp_cache_get( $key ) {
	global $cache;
	return $cache[ $key ] ?? false; }

/**
 * Provide the wp cache set regression fixture.
 *
 * @param mixed $key Test input for key.
 * @param mixed $value Test input for value.
 * @return mixed Fixture result.
 */
function wp_cache_set( $key, $value ) {
	global $cache;
	$cache[ $key ] = $value; }

/**
 * Provide the wp cache delete regression fixture.
 *
 * @param mixed $key Test input for key.
 * @return mixed Fixture result.
 */
function wp_cache_delete( $key ) {
	global $cache;
	unset( $cache[ $key ] ); }

/**
 * Provide the get user meta regression fixture.
 *
 * @param mixed $id Test input for id.
 * @param mixed $key Test input for key.
 * @return mixed Fixture result.
 */
function get_user_meta( $id, $key ) {
	global $meta;
	return $meta[ $key ] ?? ''; }

/**
 * Provide the delete user meta regression fixture.
 *
 * @param mixed $id Test input for id.
 * @param mixed $key Test input for key.
 * @return mixed Fixture result.
 */
function delete_user_meta( $id, $key ) {
	global $meta;
	unset( $meta[ $key ] ); }

/**
 * Encode JSON in the standalone fixture.
 *
 * @param mixed $value Test payload.
 * @return string|false JSON payload.
 */
function wp_json_encode( $value ) {
	return json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Standalone implementation of the WordPress wrapper.
}

require_once dirname( __DIR__ ) . '/includes/class-wtai-api-services.php';
$service                              = new WTAI_API_Services();
$jwt                                  = static function ( $scopes ) {
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Construct a non-executable JWT fixture.
	return 'header.' . rtrim( strtr( base64_encode( wp_json_encode( array( 'scope' => $scopes ) ) ), '+/', '-_' ), '=' ) . '.signature';
};
$old                                  = $jwt( array( 'Text', 'Web' ) );
$cache['wtai_api_admin_token_7']      = $old;
$cache['wtai_api_admin_token_7_time'] = time() + 3600;
$meta['wtai_web_token']               = $old;
$meta['wtai_web_token_time']          = time() + 3600;
if ( '' !== $service->get_admin_web_token() || isset( $cache['wtai_api_admin_token_7'] ) || isset( $meta['wtai_web_token'] ) ) {
	throw new RuntimeException( 'A cached token missing read scopes must be discarded.' );
}

$valid                                = $jwt( array( 'Text', 'Web', 'GenerateRead', 'ImageRead' ) );
$cache['wtai_api_admin_token_7']      = $valid;
$cache['wtai_api_admin_token_7_time'] = time() + 3600;
if ( $valid !== $service->get_admin_web_token() ) {
	throw new RuntimeException( 'A token with both content read scopes must remain cached.' );
}
echo "Delegated token cache smoke test passed.\n";
