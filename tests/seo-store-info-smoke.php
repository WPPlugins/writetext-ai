<?php
/**
 * Standalone SEO identity and refresh regression fixtures.
 *
 * @package WriteText
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'WTAI_ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WTAI_VERSION', '5.0.1' );
define( 'WTAI_PLUGIN_FILE', WTAI_ABSPATH . 'writetext-ai.php' );
define( 'WP_PLUGIN_DIR', __DIR__ );
require_once __DIR__ . '/fixtures/class-wtai-test-init.php';
$GLOBALS['site']            = 1;
$GLOBALS['options']         = array();
$GLOBALS['active']          = array();
$GLOBALS['network_active']  = array();
$GLOBALS['requests']        = array();
$GLOBALS['response_code']   = 200;
$GLOBALS['admin_request']   = true;
$GLOBALS['admin_allowed']   = true;
$GLOBALS['network_options'] = array();
$GLOBALS['delegated_token'] = 'fixture.' . base64_encode( '{"scope":"Text Web GenerateRead ImageRead"}' ) . '.signature'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Public fixture JWT claims.
/**
 * Report whether the fixture request is an admin request.
 *
 * @return bool Admin status.
 */
function is_admin() {
	return $GLOBALS['admin_request'];
}
/**
 * Check the fixture user's permission.
 *
 * @param string $capability Capability name.
 * @return bool Permission status.
 */
function wtai_current_user_can( $capability ) {
	unset( $capability );
	return $GLOBALS['admin_allowed'];
}
/**
 * Return the logged-in fixture user.
 *
 * @return int User ID.
 */
function get_current_user_id() {
	return 7;
}
/**
 * Return the fixture token's metadata key.
 *
 * @return string Metadata key.
 */
function wtai_get_user_token_meta_name() {
	return 'fixture-token-key';
}
/**
 * Read a cached delegated token through the production token-selection code.
 *
 * @param string $key Cache key.
 * @param string $group Cache group.
 * @return mixed Cached value.
 */
function wp_cache_get( $key, $group ) {
	unset( $group );
	if ( ! empty( $GLOBALS['expire_token_budget'] ) ) {
		$GLOBALS['budget_service']->set_refresh_deadline( microtime( true ) - 1 );
	}
	return 'wtai_api_token_7' === $key ? $GLOBALS['delegated_token'] : time() + 3600;
}
/**
 * Return fixture plugin metadata without loading WordPress core.
 *
 * @param string $path Plugin file.
 * @param bool   $markup Whether markup is enabled.
 * @param bool   $translate Whether translation is enabled.
 * @return array Plugin metadata.
 */
function get_plugin_data( $path, $markup = true, $translate = true ) {
	unset( $path, $markup, $translate );
	return array( 'Version' => '1.0' );
}
/**
 * Return the fixture WordPress version.
 *
 * @param string $field Requested field.
 * @return string Field value.
 */
function get_bloginfo( $field ) {
	unset( $field );
	return '6.8';
}
/**
 * Return the existing value for unrelated fixture filters.
 *
 * @param string $hook Filter name.
 * @param mixed  $value Filter value.
 * @throws RuntimeException When reconnect selects the wrong registration scope.
 * @return mixed Filter value.
 */
function apply_filters( $hook, $value ) {
	if ( 'wtai_create_rest_token' === $hook && isset( $GLOBALS['reconnect_key_creations'] ) ) {
		if ( empty( $value['force_create'] ) || wtai_get_site_uid() !== ( $value['connection_url_id'] ?? '' ) ) {
			throw new RuntimeException( 'Reconnect must register a new key for the current webshop.' );
		}
		++$GLOBALS['reconnect_key_creations'];
		$registration = $GLOBALS['reconnect_service']->send_rest_api_auth_data_to_api(
			array(),
			array(
				'restBaseUrl'              => 'https://shop.example/wp-json/writetextai/v1/',
				'authenticationType'       => 'Basic',
				'authenticationParameters' => array(
					'username' => 'ck_fixture',
					'password' => 'cs_fixture',
				),
			),
			$value['connection_url_id']
		);
		if ( 200 !== $registration['http_header'] ) {
			return array( 'success' => false );
		}
		update_option( 'wtai_rest_api_key_id', 42 );
		return array(
			'success' => true,
			'key_id'  => 42,
		);
	}
	if ( 'wtai_seo_plugin_list_filters' === $hook ) {
		return $GLOBALS['installation']->get_seo_plugin_status_filters( $value );
	}
	if ( 'wtai_global_rule_fields' === $hook ) {
		return array(
			'minOutputWords' => 20,
			'maxOutputWords' => 100,
		);
	}
	return $value;
}
/**
 * Grant the fixture administrator access to SEO setup.
 *
 * @return bool Whether the user is a super admin.
 */
function is_super_admin() {
	return true;
}
/**
 * Stop setup rendering before the template touches presentation APIs.
 *
 * @param string $hook Action name.
 * @throws LogicException At the template boundary.
 */
function do_action( $hook ) {
	if ( 'wtai_hide_notices' === $hook ) {
		throw new LogicException( 'SEO setup template reached.' );
	}
}
/**
 * Accept the known fixture nonce for the SEO setup request.
 *
 * @param string $nonce Nonce value.
 * @param string $action Nonce action.
 * @return bool Whether the nonce matches.
 */
function wp_verify_nonce( $nonce, $action ) {
	return 'fixture-seo-nonce' === $nonce && 'wtai-install-nonce' === $action;
}
/**
 * Unslash the fixture's request data.
 *
 * @param string $value Request data.
 * @return string Unslashed data.
 */
function wp_unslash( $value ) {
	return stripslashes( $value );
}
/**
 * Sanitize the fixture's request data.
 *
 * @param string $value Request data.
 * @return string Plain text.
 */
function sanitize_text_field( $value ) {
	return trim( $value );
}
/**
 * Escape the setup response.
 *
 * @param string $value Plain text.
 * @return string Escaped text.
 */
function esc_html( $value ) {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}
/**
 * Skip cleanup of WordPress state absent from the fixture.
 */
function wtai_cleanup_memory_after_ajax() {}
/**
 * Stop the fixture AJAX request after the response is written.
 *
 * @throws LogicException To return control to the fixture.
 */
function wp_die() {
	throw new LogicException( 'SEO setup AJAX completed.' );
}

/**
 * Return the fixture clock.
 *
 * @param string $type Requested format.
 * @return string Timestamp.
 */
function current_time( $type ) {
	unset( $type );
	return gmdate( 'Y-m-d H:i:s' );
}
/**
 * Read a fixture network option.
 *
 * @param string $key Option name.
 * @param mixed  $fallback Default value.
 * @return mixed Option value.
 */
function get_site_option( $key, $fallback = false ) {
	return $GLOBALS['network_options'][ $key ] ?? $fallback;
}
/**
 * Save a fixture network option.
 *
 * @param string $key Option name.
 * @param mixed  $value Option value.
 */
function update_site_option( $key, $value ) {
	$GLOBALS['network_options'][ $key ] = $value;
}
/**
 * Fixture implementation of add_action.
 *
 * @param mixed ...$args Fixture arguments.
 * @return mixed Fixture result.
 */
function add_action( ...$args ) {
	$GLOBALS['registered_hooks'][ $args[0] ] = $args[1];
}
/**
 * Fixture implementation of add_filter.
 *
 * @param mixed ...$args Fixture arguments.
 * @return mixed Fixture result.
 */
function add_filter( ...$args ) {}
/**
 * Fixture implementation of __.
 *
 * @param mixed $text Fixture argument.
 * @param mixed $domain Fixture argument.
 * @return mixed Fixture result.
 */
function __( $text, $domain = '' ) {
	unset( $domain );
	return $text; }
/**
 * Fixture implementation of get_current_blog_id.
 *
 * @return mixed Fixture result.
 */
function get_current_blog_id() {
	return $GLOBALS['site']; }
/**
 * Fixture implementation of get_option.
 *
 * @param mixed $key Fixture argument.
 * @param mixed $fallback Fixture argument.
 * @return mixed Fixture result.
 */
function get_option( $key, $fallback = false ) {
	return $GLOBALS['options'][ get_current_blog_id() ][ $key ] ?? $fallback; }
/**
 * Fixture implementation of update_option.
 *
 * @param mixed $key Fixture argument.
 * @param mixed $value Fixture argument.
 * @param mixed $autoload Fixture argument.
 * @return mixed Fixture result.
 */
function update_option( $key, $value, $autoload = null ) {
	unset( $autoload );
	$GLOBALS['options'][ get_current_blog_id() ][ $key ] = $value; }
/**
 * Fixture implementation of delete_option.
 *
 * @param mixed $key Fixture argument.
 * @return mixed Fixture result.
 */
function delete_option( $key ) {
	unset( $GLOBALS['options'][ get_current_blog_id() ][ $key ] ); }
/**
 * Fixture implementation of add_option.
 *
 * @param mixed $key Fixture argument.
 * @param mixed $value Fixture argument.
 * @param mixed $deprecated Fixture argument.
 * @param mixed $autoload Fixture argument.
 * @return mixed Fixture result.
 */
function add_option( $key, $value, $deprecated = '', $autoload = null ) {
	unset( $deprecated, $autoload );
	if ( false !== get_option( $key, false ) ) {
		return false; }
	update_option( $key, $value );
	return true;
}
/**
 * Fixture implementation of is_plugin_active.
 *
 * @param mixed $path Fixture argument.
 * @return mixed Fixture result.
 */
function is_plugin_active( $path ) {
	return in_array( $path, array_merge( $GLOBALS['active'][ get_current_blog_id() ] ?? array(), $GLOBALS['network_active'] ), true ); }
/**
 * Fixture implementation of wtai_get_api_base_url.
 *
 * @return mixed Fixture result.
 */
function wtai_get_api_base_url() {
	return get_option( 'wtai_api_base_url', 'api.example.test' ); }
/**
 * Read the fixture's current webshop ID.
 *
 * @return string Fixture webshop ID.
 */
function wtai_get_site_uid() {
	return get_option( 'wtai_site_uid', '' );
}

/**
 * Read the fixture's current WooCommerce key ID.
 *
 * @return int Fixture key ID.
 */
function wtai_get_rest_current_token_id() {
	return get_option( 'wtai_rest_api_key_id', 0 );
}

/**
 * Read pending registration for the fixture's current webshop.
 *
 * @return array Pending connection state.
 */
function wtai_get_pending_rest_connection() {
	$pending = get_option( 'wtai_pending_rest_connection', array() );
	return ( $pending['url_id'] ?? '' ) === wtai_get_site_uid() ? $pending : array();
}

/**
 * Return the requested fixture nonce action.
 *
 * @param string $action Nonce action.
 * @return string Fixture nonce.
 */
function wp_create_nonce( $action ) {
	return $action;
}

/**
 * Read the fixture's current WordPress store ID.
 *
 * @return string Fixture store ID.
 */
function wtai_get_store_id() {
	return 'shop.example/site-' . get_current_blog_id(); }
/**
 * Fixture implementation of wp_json_encode.
 *
 * @param mixed $value Fixture argument.
 * @return mixed Fixture result.
 */
function wp_json_encode( $value ) {
	return json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Implements the WordPress stub.
}
/**
 * Fixture implementation of wp_remote_post.
 *
 * @param mixed $url Fixture argument.
 * @param mixed $args Fixture arguments.
 * @return mixed Fixture result.
 */
function wp_remote_post( $url, $args ) {
	$GLOBALS['requests'][] = array( $url, $args );
	$code                  = str_ends_with( $url, '/text/PlatformSettings' ) && isset( $GLOBALS['reconnect_registration_ok'] )
		? ( $GLOBALS['reconnect_registration_ok'] ? 200 : 503 )
		: $GLOBALS['response_code'];
	return array(
		'response' => array( 'code' => $code ),
		'headers'  => $GLOBALS['response_headers'] ?? array(),
		'body'     => $GLOBALS['response_body'] ?? '',
	);
}
/**
 * Read the fixture's HTTP response body.
 *
 * @param array $response Fixture response.
 * @return string Response body.
 */
function wp_remote_retrieve_body( $response ) {
	return $response['body'];
}

/**
 * Read the fixture's HTTP response status.
 *
 * @param array $response Fixture response.
 * @return int HTTP status.
 */
function wp_remote_retrieve_response_code( $response ) {
	return $response['response']['code']; }
/**
 * Fixture implementation of is_wp_error.
 *
 * @param mixed $response Fixture argument.
 * @return mixed Fixture result.
 */
function is_wp_error( $response ) {
	unset( $response );
	return false; }
/**
 * Fixture implementation of switch_to_blog.
 *
 * @param mixed $id Fixture argument.
 * @return mixed Fixture result.
 */
function switch_to_blog( $id ) {
	$GLOBALS['site_stack'][] = $GLOBALS['site'];
	$GLOBALS['site']         = (int) $id; }
/**
 * Fixture implementation of restore_current_blog.
 *
 * @return mixed Fixture result.
 */
function restore_current_blog() {
	$GLOBALS['site'] = array_pop( $GLOBALS['site_stack'] ); }

/**
 * Provide a registry column for scheduling fixtures.
 *
 * @param array  $items Registry entries.
 * @param string $key Column key.
 * @return array Column values.
 */
function wp_list_pluck( $items, $key ) {
	return array_column( $items, $key ); }
/**
 * Report the fixture network.
 *
 * @return bool Network status.
 */
function is_multisite() {
	return true; }
/**
 * Reject network enumeration by SEO lifecycle hooks.
 *
 * @param array $args Paging arguments.
 * @throws RuntimeException If a hook enumerates sites.
 */
function get_sites( $args ) {
	unset( $args );
	throw new RuntimeException( 'SEO changes must not enumerate the network.' );
}
/**
 * Inspect an existing fixture event.
 *
 * @param string $hook Hook name.
 * @param array  $args Event arguments.
 * @throws RuntimeException If a hook inspects cron.
 */
function wp_next_scheduled( $hook, $args ) {
	unset( $hook, $args );
	throw new RuntimeException( 'SEO refresh must not depend on cron.' );
}
/**
 * Save a coalesced fixture event.
 *
 * @param int    $time Scheduled timestamp.
 * @param string $hook Hook name.
 * @param array  $args Event arguments.
 * @throws RuntimeException If a hook schedules cron.
 */
function wp_schedule_single_event( $time, $hook, $args ) {
	unset( $time, $hook, $args );
	throw new RuntimeException( 'SEO refresh must not schedule cron.' );
}

require WTAI_ABSPATH . 'includes/functions-wtai.php';
require WTAI_ABSPATH . 'includes/class-wtai-api-services.php';
require WTAI_ABSPATH . 'includes/class-wtai-installation.php';
require_once __DIR__ . '/fixtures/class-wtai-seo-store-info-service.php';

/**
 * Fixture implementation of expect_seo.
 *
 * @throws RuntimeException When metadata differs.
 *
 * @param mixed $family Fixture argument.
 * @param mixed $edition Fixture argument.
 * @return mixed Fixture result.
 */
function expect_seo( $family, $edition ) {
	$actual = wtai_get_seo_store_info();
	if ( array(
		'seo-plugin'         => $family,
		'seo-plugin-edition' => $edition,
	) !== $actual ) {
		throw new RuntimeException( wp_json_encode( $actual ) ); }
}
$seo_plugins = wtai_get_list_of_seoplugin();
// Use existing fixture files for the setup validator's installed-file checks.
$installation      = new class() extends WTAI_Installation {
	/**
	 * Map supported plugins to existing fixture files without changing core files.
	 *
	 * @return array Installed fixture registry.
	 */
	public function get_list_of_seoplugin() {
		$plugins = wtai_get_list_of_seoplugin();
		$files   = array(
			'wordpress-seo'           => 'class-wtai-test-init.php',
			'wordpress-seo-premium'   => 'class-wtai-test-error.php',
			'seo-by-rank-math'        => 'class-wtai-seo-store-info-service.php',
			'seo-by-rank-math-pro'    => 'class-wtai-test-rest-response.php',
			'all-in-one-seo-pack'     => 'class-wp-error.php',
			'all-in-one-seo-pack-pro' => 'class-wp-query.php',
		);
		foreach ( $files as $source => $file ) {
			$plugins[ $source ]['plugin_uri'] = 'fixtures/' . $file;
		}
		return $plugins;
	}
};
$installed_plugins = $installation->get_list_of_seoplugin();
foreach ( array(
	array( 'wordpress-seo', array( 'wordpress-seo', 'wordpress-seo-premium' ), 'yoast', 'pro', 'one_active' ),
	array( 'wordpress-seo-premium', array( 'wordpress-seo', 'wordpress-seo-premium' ), 'yoast', 'pro', 'one_active' ),
	array( 'seo-by-rank-math', array( 'seo-by-rank-math', 'seo-by-rank-math-pro' ), 'rank-math', 'pro', 'one_active' ),
	array( 'all-in-one-seo-pack', array( 'all-in-one-seo-pack', 'all-in-one-seo-pack-pro' ), 'aioseo', 'pro', 'one_active' ),
	array( 'wordpress-seo', array( 'wordpress-seo', 'seo-by-rank-math' ), 'unknown', 'unknown', 'multi_active' ),
	array( 'wordpress-seo-premium', array( 'wordpress-seo', 'wordpress-seo-premium', 'seo-by-rank-math' ), 'unknown', 'unknown', 'multi_active' ),
) as $scenario ) {
	list( $selected_source, $active_sources, $family, $edition, $setup_status ) = $scenario;
	$GLOBALS['active'][1] = array();
	foreach ( $active_sources as $active_source ) {
		$GLOBALS['active'][1][] = $seo_plugins[ $active_source ]['plugin_uri'];
		$GLOBALS['active'][1][] = $installed_plugins[ $active_source ]['plugin_uri'];
	}
	update_option( 'wtai_installation_source', $selected_source );
	expect_seo( $family, $edition );
	if ( $setup_status !== $installation->get_seo_plugin_status_filters()['status'] ||
		( 'one_active' === $setup_status ? $selected_source : false ) !== $installation->get_seo_plugin_installed( $selected_source ) ) {
		throw new RuntimeException( 'Setup validation disagrees with active SEO family detection.' );
	}
	$_GET['page'] = 'write-text-ai';
	$installation->verify_seo_plugin_if_still_install();
	unset( $_GET['page'] );
	expect_seo( $family, $edition );
	if ( ( 'one_active' === $setup_status ? $selected_source : '' ) !== get_option( 'wtai_installation_source' ) ) {
		throw new RuntimeException( 'The WriteText admin visit changed an unambiguous active selection or retained an ambiguous selection.' );
	}
}
// An administrator who previously opted out must see Step 2 when Yoast is active.
update_option( 'wtai_installation_source', 'not-supported' );
update_option( 'wtai_installation_step', 5 );
update_option( 'wtai_installation_source_updated', '' );
$GLOBALS['active'][1] = array();
$_GET['page']         = 'write-text-ai';
$installation->verify_seo_plugin_if_still_install();
if ( 5 !== get_option( 'wtai_installation_step' ) ) {
	throw new RuntimeException( 'SEO setup reopened before a supported plugin was active.' );
}
$GLOBALS['active'][1] = array( $seo_plugins['wordpress-seo']['plugin_uri'], $installed_plugins['wordpress-seo']['plugin_uri'] );
$installation->verify_seo_plugin_if_still_install();
unset( $_GET['page'] );

try {
	$installation->get_installation_template_callback();
	throw new RuntimeException( 'The SEO setup template was not reached.' );
} catch ( LogicException $exception ) {
	if ( 'SEO setup template reached.' !== $exception->getMessage() ) {
		throw $exception;
	}
}

if ( 2 !== get_option( 'wtai_installation_step' ) || '1' !== get_option( 'wtai_installation_source_updated' ) ) {
	throw new RuntimeException( 'Existing setup skipped the SEO review step after Yoast activation.' );
}
expect_seo( 'unknown', 'unknown' );
if ( 'not-supported' !== get_option( 'wtai_installation_source' ) ) {
	throw new RuntimeException( 'The opt-out was overwritten before the administrator confirmed Yoast.' );
}
// Multiple families are ambiguous even while the saved selection is active.
foreach ( array( 'wordpress-seo', 'seo-by-rank-math' ) as $selected_source ) {
	update_option( 'wtai_installation_source', $selected_source );
	$GLOBALS['active'][1] = array( $seo_plugins['wordpress-seo']['plugin_uri'], $seo_plugins['seo-by-rank-math']['plugin_uri'] );
	expect_seo( 'unknown', 'unknown' );
}
// A switch outside setup must replace an inactive saved integration.
update_option( 'wtai_installation_source', 'wordpress-seo' );
$GLOBALS['active'][1] = array( $seo_plugins['seo-by-rank-math']['plugin_uri'] );
expect_seo( 'rank-math', 'free' );
if ( 'seo-by-rank-math' !== get_option( 'wtai_installation_source' ) ) {
	throw new RuntimeException( 'Inactive selection was not reconciled.' );
}
// Free and paid plugins from the same family are one integration.
update_option( 'wtai_installation_source', 'wordpress-seo' );
$GLOBALS['network_active'] = array( $seo_plugins['seo-by-rank-math-pro']['plugin_uri'] );
expect_seo( 'rank-math', 'pro' );
$GLOBALS['network_active'] = array();
// An explicit opt-out and ambiguous active families must retain their choices.
update_option( 'wtai_installation_source', 'not-supported' );
expect_seo( 'unknown', 'unknown' );
if ( 'not-supported' !== get_option( 'wtai_installation_source' ) ) {
	throw new RuntimeException( 'Explicit opt-out was changed.' );
}
update_option( 'wtai_installation_source', 'all-in-one-seo-pack' );
$GLOBALS['active'][1] = array( $seo_plugins['wordpress-seo']['plugin_uri'], $seo_plugins['seo-by-rank-math']['plugin_uri'] );
expect_seo( 'unknown', 'unknown' );
if ( 'all-in-one-seo-pack' !== get_option( 'wtai_installation_source' ) ) {
	throw new RuntimeException( 'Ambiguous integrations changed the saved choice.' );
}
// Setup can already have cleared an inactive selection before the next request.
update_option( 'wtai_installation_source', '' );
$GLOBALS['active'][1] = array( $seo_plugins['seo-by-rank-math']['plugin_uri'] );
expect_seo( 'rank-math', 'free' );
foreach ( array(
	'all-in-one-seo-pack'     => array( 'aioseo', 'free' ),
	'all-in-one-seo-pack-pro' => array( 'aioseo', 'pro' ),
	'wordpress-seo'           => array( 'yoast', 'free' ),
	'wordpress-seo-premium'   => array( 'yoast', 'pro' ),
	'seo-by-rank-math'        => array( 'rank-math', 'free' ),
	'seo-by-rank-math-pro'    => array( 'rank-math', 'pro' ),
) as $source => $expected ) {
	update_option( 'wtai_installation_source', $source );
	$GLOBALS['active'][1] = array( $seo_plugins[ $source ]['plugin_uri'] );
	expect_seo( $expected[0], $expected[1] );
}
update_option( 'wtai_installation_source', 'all-in-one-seo-pack' );
$GLOBALS['active'][1] = array( $seo_plugins['all-in-one-seo-pack']['plugin_uri'], $seo_plugins['wordpress-seo-premium']['plugin_uri'] );
expect_seo( 'unknown', 'unknown' );
$GLOBALS['active'][1]      = array( $seo_plugins['all-in-one-seo-pack']['plugin_uri'] );
$GLOBALS['network_active'] = array( $seo_plugins['all-in-one-seo-pack-pro']['plugin_uri'] );
expect_seo( 'aioseo', 'pro' );
$GLOBALS['network_active'] = array();
$GLOBALS['active'][1]      = array( $seo_plugins['wordpress-seo']['plugin_uri'], $seo_plugins['seo-by-rank-math']['plugin_uri'] );
expect_seo( 'unknown', 'unknown' );
$GLOBALS['active'][1] = array();
expect_seo( 'none', 'none' );
if ( 'all-in-one-seo-pack' !== get_option( 'wtai_installation_source' ) ) {
	throw new RuntimeException( 'No active integration changed the saved choice.' );
}
$GLOBALS['active'][1] = array( $seo_plugins['all-in-one-seo-pack']['plugin_uri'] );
$GLOBALS['active'][2] = array( $seo_plugins['wordpress-seo']['plugin_uri'] );
switch_to_blog( 2 );
update_option( 'wtai_installation_source', 'seo-by-rank-math' );
expect_seo( 'yoast', 'free' );
if ( 'wordpress-seo' !== get_option( 'wtai_installation_source' ) ) {
	throw new RuntimeException( 'Subsite selection was not reconciled.' );
}
restore_current_blog();
expect_seo( 'aioseo', 'free' );
if ( 'all-in-one-seo-pack' !== get_option( 'wtai_installation_source' ) ) {
	throw new RuntimeException( 'Reconciliation leaked between sites.' );
}
update_option( 'wtai_site_uid', 'connected' );
update_option( 'wtai_api_token', 'connection' );
$service = new WTAI_Seo_Store_Info_Service();
$service->refresh_seo_store_info();
$service->refresh_seo_store_info();
if ( 1 !== count( $GLOBALS['requests'] ) ) {
	throw new RuntimeException( 'Duplicate refresh' ); }
$request = $GLOBALS['requests'][0];
if ( 'https://api.example.test/web/refresh-storeinfo' !== $request[0] || 'shop.example/site-1' !== json_decode( $request[1]['body'], true )['storeId'] ) {
	throw new RuntimeException( 'Wrong refresh scope' ); }
$body = json_decode( $request[1]['body'], true );
if ( 'seo changed from unknown to aioseo' !== ( $body['reason'] ?? '' ) ||
	'Bearer ' . $GLOBALS['delegated_token'] !== $request[1]['headers']['Authorization'] ||
	'application/json' !== $request[1]['headers']['Content-Type'] ) {
	throw new RuntimeException( 'Missing initial SEO change reason' );
}
if ( 0 >= $request[1]['timeout'] || 5 < $request[1]['timeout'] || 0 !== $request[1]['redirection'] ) {
	throw new RuntimeException( 'Real-time refresh must have a bounded timeout and no redirects.' );
}
$GLOBALS['active'][1] = array( $seo_plugins['all-in-one-seo-pack-pro']['plugin_uri'] );
update_option( 'wtai_installation_source', 'all-in-one-seo-pack-pro' );
$GLOBALS['response_code'] = 502;
$service->next_request();
$service->refresh_seo_store_info();
$service->refresh_seo_store_info();
if ( 2 !== count( $GLOBALS['requests'] ) || 'free' !== json_decode( get_option( 'wtai_seo_store_info_sent' ), true )['seo-plugin-edition'] ) {
	throw new RuntimeException( 'Failed refresh must retain confirmed identity and back off' ); }
update_option( 'wtai_seo_store_info_retry_at', 0 );
$GLOBALS['response_code'] = 200;
$service->next_request();
$service->refresh_seo_store_info();
if ( 'pro' !== json_decode( get_option( 'wtai_seo_store_info_sent' ), true )['seo-plugin-edition'] ) {
	throw new RuntimeException( 'Retry did not converge' ); }
switch_to_blog( 2 );
update_option( 'wtai_api_base_url', 'other-api.example.test' );
restore_current_blog();
$service->refresh_seo_store_info( 2 );
if ( 'api.example.test' !== $service->api_base_url ) {
	throw new RuntimeException( 'API region leaked between sites.' );
}
if ( 1 !== get_current_blog_id() || 3 !== count( $GLOBALS['requests'] ) ) {
	throw new RuntimeException( 'Site context leaked or unconnected site notified' ); }
$service               = new WTAI_Seo_Store_Info_Service();
$GLOBALS['seo_events'] = array();
$service->mark_seo_store_info_changed( $seo_plugins['all-in-one-seo-pack']['plugin_uri'], true );
$service->mark_seo_store_info_changed( $seo_plugins['all-in-one-seo-pack']['plugin_uri'], true );
if ( $GLOBALS['seo_events'] || 1 !== get_site_option( 'wtai_seo_store_info_revision', 0 ) || 3 !== count( $GLOBALS['requests'] ) ) {
	throw new RuntimeException( 'Network hooks must coalesce without cron, HTTP fan-out or early requests.' ); }
$GLOBALS['active'][1] = array( $seo_plugins['wordpress-seo']['plugin_uri'] );
update_option( 'wtai_installation_source', 'wordpress-seo' );
$service->refresh_seo_store_info();
$service = new WTAI_Seo_Store_Info_Service();
$service->mark_seo_store_info_changed( $seo_plugins['wordpress-seo']['plugin_uri'] );
$service->mark_seo_store_info_changed( $seo_plugins['seo-by-rank-math']['plugin_uri'] );
if ( 4 !== count( $GLOBALS['requests'] ) ) {
	throw new RuntimeException( 'Hooks must wait for the activation state to be saved.' );
}
$GLOBALS['active'][1] = array( $seo_plugins['seo-by-rank-math']['plugin_uri'] );
$service->refresh_seo_store_info();
$service->refresh_seo_store_info();
$changed = json_decode( $GLOBALS['requests'][4][1]['body'], true );
if ( 5 !== count( $GLOBALS['requests'] ) || 'seo changed from yoast to rank-math' !== $changed['reason'] ) {
	throw new RuntimeException( 'SEO switch must notify once with the previous and current plugin' );
}
if ( isset( $GLOBALS['registered_hooks']['wtai_refresh_seo_store_info'] ) ||
	'mark_seo_store_info_changed' !== $GLOBALS['registered_hooks']['activated_plugin'][1] ||
	'mark_seo_store_info_changed' !== $GLOBALS['registered_hooks']['deactivated_plugin'][1] ) {
	throw new RuntimeException( 'Both plugin lifecycle hooks must use the real-time path without cron.' );
}
$service = new WTAI_Seo_Store_Info_Service();
$service->mark_seo_store_info_changed( 'unrelated/plugin.php' );
if ( get_option( 'wtai_seo_store_info_pending', false ) ) {
	throw new RuntimeException( 'Unrelated plugins must not request a refresh.' );
}
$service->mark_seo_store_info_changed( $seo_plugins['seo-by-rank-math']['plugin_uri'] );
$GLOBALS['admin_request'] = false;
$service->refresh_seo_store_info();
$GLOBALS['admin_request'] = true;
$GLOBALS['admin_allowed'] = false;
$service->refresh_seo_store_info();
$GLOBALS['admin_allowed'] = true;
if ( 5 !== count( $GLOBALS['requests'] ) || ! get_option( 'wtai_seo_store_info_pending', false ) ) {
	throw new RuntimeException( 'Storefront and unauthorized requests must not call the API or consume pending changes.' );
}
$service->refresh_seo_store_info();
if ( 6 !== count( $GLOBALS['requests'] ) || get_option( 'wtai_seo_store_info_pending', false ) ) {
	throw new RuntimeException( 'A supported lifecycle change must refresh even when the local identity matches the previous delivery.' );
}
// Shared token/refresh budget must prevent another call after token work expires.
$service = new WTAI_Seo_Store_Info_Service();
$service->mark_seo_store_info_changed( $seo_plugins['seo-by-rank-math']['plugin_uri'] );
$GLOBALS['expire_token_budget'] = true;
$GLOBALS['budget_service']      = $service;
$service->refresh_seo_store_info();
$GLOBALS['expire_token_budget'] = false;
if ( 6 !== count( $GLOBALS['requests'] ) || ! get_option( 'wtai_seo_store_info_pending', false ) || get_option( 'wtai_seo_store_info_lock', 0 ) ) {
	throw new RuntimeException( 'An exhausted token budget must retain pending work, release its lock and skip the refresh call.' );
}
// Exercise the production transport with a retryable token-service response.
$service->set_refresh_deadline( microtime( true ) + 5 );
$GLOBALS['response_code']    = 503;
$GLOBALS['response_headers'] = array( 'retry-after' => 60 );
$service->get_data_via_api_filter( array(), array(), array( 'remote_url' => 'https://api.example.test/token-probe' ) );
if ( 7 !== count( $GLOBALS['requests'] ) || 5 < $GLOBALS['requests'][6][1]['timeout'] || 0 !== $GLOBALS['requests'][6][1]['redirection'] ) {
	throw new RuntimeException( 'Token transport must respect the shared budget without sleeping or retrying.' );
}
$service->set_refresh_deadline( microtime( true ) - 1 );
$service->get_data_via_api_filter( array(), array(), array( 'remote_url' => 'https://api.example.test/token-probe' ) );
if ( 7 !== count( $GLOBALS['requests'] ) ) {
	throw new RuntimeException( 'Expired budget dispatched another token request.' );
}
$service->set_refresh_deadline( 0 );
$GLOBALS['response_code']    = 200;
$GLOBALS['response_headers'] = array();
$service->get_data_via_api_filter( array(), array(), array( 'remote_url' => 'https://api.example.test/unrelated-probe' ) );
if ( 300 !== $GLOBALS['requests'][7][1]['timeout'] || 10 !== $GLOBALS['requests'][7][1]['redirection'] ) {
	throw new RuntimeException( 'SEO budget leaked into unrelated API operations.' );
}
// Network changes refresh each connected site on its own next admin request.
switch_to_blog( 2 );
update_option( 'wtai_site_uid', 'connected-2' );
update_option( 'wtai_api_token', 'connection-2' );
update_option( 'wtai_seo_store_info_sent', wp_json_encode( wtai_get_seo_store_info() ) );
$site_service = new WTAI_Seo_Store_Info_Service();
$site_service->refresh_seo_store_info();
$site_service->refresh_seo_store_info();
if ( 9 !== count( $GLOBALS['requests'] ) || 1 !== get_option( 'wtai_seo_store_info_revision', 0 ) ||
	'https://other-api.example.test/web/refresh-storeinfo' !== $GLOBALS['requests'][8][0] ||
	'shop.example/site-2' !== json_decode( $GLOBALS['requests'][8][1]['body'], true )['storeId'] ) {
	throw new RuntimeException( 'Network revision did not refresh exactly the visited site and its region.' );
}
restore_current_blog();
// Storefront requests return before checking identity, tokens or remote services.
$GLOBALS['admin_request'] = false;
$guard_started            = microtime( true );
$storefront_service       = new WTAI_Seo_Store_Info_Service();
for ( $request_number = 0; $request_number < 10000; ++$request_number ) {
	$storefront_service->refresh_seo_store_info();
}
$guard_elapsed            = ( microtime( true ) - $guard_started ) * 1000;
$GLOBALS['admin_request'] = true;
if ( 9 !== count( $GLOBALS['requests'] ) ) {
	throw new RuntimeException( 'Storefront guard dispatched an API request.' );
}
echo '10,000 storefront guard checks: ' . (float) round( $guard_elapsed, 2 ) . " ms (isolated fixture, not hosted performance).\n";
// Activating another family must refresh unknown before visiting setup.
$multi_service = new WTAI_Seo_Store_Info_Service();
$multi_service->mark_seo_store_info_changed( $seo_plugins['wordpress-seo']['plugin_uri'] );
$GLOBALS['active'][1][] = $seo_plugins['wordpress-seo']['plugin_uri'];
$multi_service->refresh_seo_store_info();
if ( 10 !== count( $GLOBALS['requests'] ) ||
	'seo changed from rank-math to unknown' !== json_decode( $GLOBALS['requests'][9][1]['body'], true )['reason'] ||
	'unknown' !== json_decode( get_option( 'wtai_seo_store_info_sent' ), true )['seo-plugin'] ) {
	throw new RuntimeException( 'Multiple active families must notify unknown without visiting the WriteText admin page.' );
}
// The existing Step 2 button confirms Yoast without installing it again.
update_option( 'wtai_installation_source', 'not-supported' );
update_option( 'wtai_installation_step', 2 );
update_option( 'wtai_installation_source_updated', '1' );
$GLOBALS['active'][1] = array( $seo_plugins['wordpress-seo']['plugin_uri'], $installed_plugins['wordpress-seo']['plugin_uri'] );
define( 'DOING_AJAX', true );
$_POST    = array(
	'step'                => '2',
	'is_new_installation' => 'no',
);
$_REQUEST = array( 'wtai_nonce' => 'fixture-seo-nonce' );
ob_start();
try {
	$installation->get_process_seo_step();
	throw new RuntimeException( 'The SEO setup AJAX response was not returned.' );
} catch ( LogicException $exception ) {
	if ( 'SEO setup AJAX completed.' !== $exception->getMessage() ) {
		throw $exception;
	}
} finally {
	$setup_response = json_decode( ob_get_clean(), true );
	unset( $_POST['step'], $_POST['is_new_installation'], $_REQUEST['wtai_nonce'] );
}
if ( 1 !== $setup_response['status'] || 5 !== $setup_response['step'] ||
	'wordpress-seo' !== get_option( 'wtai_installation_source' ) || '' !== get_option( 'wtai_installation_source_updated' ) ) {
	throw new RuntimeException( 'Confirming Yoast did not complete the SEO setup step.' );
}
expect_seo( 'yoast', 'free' );
$confirmed_service = new WTAI_Seo_Store_Info_Service();
$confirmed_service->refresh_seo_store_info();
if ( 11 !== count( $GLOBALS['requests'] ) ||
	'seo changed from unknown to yoast' !== json_decode( $GLOBALS['requests'][10][1]['body'], true )['reason'] ) {
	throw new RuntimeException( 'Confirming Yoast did not send the updated identity to WriteText.ai.' );
}
// A supported activation selects the sole active family for an already linked store.
$installation->init_hooks();
$activation_hook = $GLOBALS['registered_hooks']['activated_plugin'];
foreach ( $installed_plugins as $seo_key => $fixture_plugin ) {
	if ( '' === $fixture_plugin['plugin_uri'] ) {
		continue;
	}
	update_option( 'wtai_installation_source', 'not-supported' );
	update_option( 'wtai_installation_step', 5 );
	$GLOBALS['active'][1] = array( $fixture_plugin['plugin_uri'], $seo_plugins[ $seo_key ]['plugin_uri'] );
	$activation_hook( $fixture_plugin['plugin_uri'] );
	if ( 'not-supported' !== get_option( 'wtai_installation_source' ) ) {
		throw new RuntimeException( 'SEO selection ran before activation finished.' );
	}
	$GLOBALS['registered_hooks']['shutdown']();
	if ( get_option( 'wtai_installation_source' ) !== $seo_key || 5 !== get_option( 'wtai_installation_step' ) ) {
		throw new RuntimeException( 'Automatic selection failed for ' . esc_html( $seo_key ) );
	}
}

$yoast_path    = $installed_plugins['wordpress-seo']['plugin_uri'];
$rankmath_path = $installed_plugins['seo-by-rank-math']['plugin_uri'];
update_option( 'wtai_installation_source', 'missing' );
update_option( 'wtai_installation_step', 2 );
update_option( 'wtai_installation_source_updated', '1' );
$GLOBALS['active'][1] = array( $yoast_path, $rankmath_path );
$activation_hook( $yoast_path );
$activation_hook( $rankmath_path );
$GLOBALS['registered_hooks']['shutdown']();
if ( 'missing' !== get_option( 'wtai_installation_source' ) || 2 !== get_option( 'wtai_installation_step' ) ) {
	throw new RuntimeException( 'Automatic selection changed setup with multiple active families.' );
}

$GLOBALS['active'][1] = array( $rankmath_path, $seo_plugins['seo-by-rank-math']['plugin_uri'] );
$activation_service   = new WTAI_Seo_Store_Info_Service();
$activation_service->mark_seo_store_info_changed( $seo_plugins['seo-by-rank-math']['plugin_uri'] );
$activation_hook( $rankmath_path );
$GLOBALS['registered_hooks']['shutdown']();
$activation_service->refresh_seo_store_info();
if ( 12 !== count( $GLOBALS['requests'] ) ||
	'seo changed from yoast to rank-math' !== json_decode( $GLOBALS['requests'][11][1]['body'], true )['reason'] ) {
	throw new RuntimeException( 'Automatic selection did not refresh the SEO integration in WriteText.ai.' );
}
if ( 'seo-by-rank-math' !== get_option( 'wtai_installation_source' ) || 5 !== get_option( 'wtai_installation_step' ) ||
	'' !== get_option( 'wtai_installation_source_updated' ) ) {
	throw new RuntimeException( 'Automatic selection did not complete reopened SEO setup.' );
}

update_option( 'wtai_installation_source', 'not-supported' );
update_option( 'wtai_installation_step', 1 );
$activation_hook( $rankmath_path );
$GLOBALS['registered_hooks']['shutdown']();
if ( 'not-supported' !== get_option( 'wtai_installation_source' ) || 1 !== get_option( 'wtai_installation_step' ) ) {
	throw new RuntimeException( 'Automatic selection bypassed account linking.' );
}
$reconnect                    = new WTAI_Seo_Store_Info_Service();
$GLOBALS['reconnect_service'] = $reconnect;
$webshop_id                   = 'fixture-new-webshop';
// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Public fixture claims.
$GLOBALS['delegated_token']           = 'fixture.' . base64_encode(
	wp_json_encode(
		array(
			'scope'  => 'Text Web GenerateRead ImageRead',
			'url_id' => $webshop_id,
		)
	)
) . '.signature';
$GLOBALS['reconnect_key_creations']   = 0;
$GLOBALS['reconnect_registration_ok'] = false;
update_option( 'wtai_site_uid', $webshop_id );
update_option(
	'wtai_pending_rest_connection',
	array(
		'url_id'    => $webshop_id,
		'key_id'    => 0,
		'attempted' => false,
	)
);
update_option( 'wtai_rest_api_key_id', 31 );
$requests_before_reconnect = count( $GLOBALS['requests'] );

$reconnect->complete_pending_rest_connection();
$registration = end( $GLOBALS['requests'] );
if ( 1 !== $GLOBALS['reconnect_key_creations'] || count( $GLOBALS['requests'] ) !== $requests_before_reconnect + 1 ||
	! get_option( 'wtai_pending_rest_connection' ) ||
	'https://api.example.test/text/PlatformSettings' !== $registration[0] ||
	'Bearer ' . $GLOBALS['delegated_token'] !== $registration[1]['headers']['Authorization'] ||
	0 !== $registration[1]['redirection'] ||
	wtai_get_store_id() !== json_decode( $registration[1]['body'], true )['storeId'] ) {
	throw new RuntimeException( 'A failed upload with the new webshop token must skip store-info verification.' );
}
$reconnect->complete_pending_rest_connection();
if ( 1 !== $GLOBALS['reconnect_key_creations'] ) {
	throw new RuntimeException( 'An ordinary reload must not repeat the failed registration.' );
}

$GLOBALS['reconnect_registration_ok'] = true;
$GLOBALS['response_code']             = 502;
$reconnect->complete_pending_rest_connection( true );
if ( 2 !== $GLOBALS['reconnect_key_creations'] || 42 !== get_option( 'wtai_pending_rest_connection' )['key_id'] ) {
	throw new RuntimeException( 'A failed store-info check must retain the registered key for retry.' );
}

$GLOBALS['response_code'] = 200;
$GLOBALS['response_body'] = wp_json_encode(
	array(
		'success'   => true,
		'urlId'     => 'old-webshop',
		'storeInfo' => array( array( 'storeId' => wtai_get_store_id() ) ),
	)
);
$reconnect->complete_pending_rest_connection( true );
if ( ! get_option( 'wtai_pending_rest_connection' ) ) {
	throw new RuntimeException( 'A receipt for a different webshop must not unblock sync.' );
}

$GLOBALS['response_body'] = wp_json_encode(
	array(
		'success'   => true,
		'urlId'     => $webshop_id,
		'storeInfo' => array(),
	)
);
$reconnect->complete_pending_rest_connection( true );
if ( ! get_option( 'wtai_pending_rest_connection' ) ) {
	throw new RuntimeException( 'An empty store-info receipt must not unblock sync.' );
}

$GLOBALS['response_body'] = wp_json_encode(
	array(
		'success'   => true,
		'urlId'     => $webshop_id,
		'storeInfo' => array( array( 'storeId' => wtai_get_store_id() ) ),
	)
);
$reconnect->complete_pending_rest_connection( true );
$verification = end( $GLOBALS['requests'] );
if ( get_option( 'wtai_pending_rest_connection' ) || 2 !== $GLOBALS['reconnect_key_creations'] ||
	'https://api.example.test/web/refresh-storeinfo' !== $verification[0] ||
	'Bearer ' . $GLOBALS['delegated_token'] !== $verification[1]['headers']['Authorization'] ||
	wtai_get_store_id() !== json_decode( $verification[1]['body'], true )['storeId'] ) {
	throw new RuntimeException( 'Reconnect must unblock only after a successful authenticated store-info receipt for the new webshop.' );
}
$requests_after_reconnect = count( $GLOBALS['requests'] );
$stale_registration       = $reconnect->send_rest_api_auth_data_to_api( array(), array( 'authenticationType' => 'Basic' ), 'old-webshop' );
if ( 401 !== $stale_registration['http_header'] || count( $GLOBALS['requests'] ) !== $requests_after_reconnect ) {
	throw new RuntimeException( 'Registration for a replaced webshop must stop before sending an HTTP request.' );
}
unset( $GLOBALS['reconnect_service'], $GLOBALS['reconnect_key_creations'], $GLOBALS['reconnect_registration_ok'], $GLOBALS['response_body'] );
echo "Webshop reconnect smoke tests passed.\n";

define( 'WTAI_DOING_REST_API', true );
delete_option( 'wtai_seo_store_info_sent' );
$service->refresh_seo_store_info();
if ( count( $GLOBALS['requests'] ) !== $requests_after_reconnect ) {
	throw new RuntimeException( 'Recursive refresh' ); }
echo "SEO store-info smoke tests passed.\n";
