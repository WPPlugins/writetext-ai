<?php
/**
 * Standalone regression for content-based plugin image cache busting.
 *
 * @package WriteTextAI
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ );
define( 'WTAI_ABSPATH', sys_get_temp_dir() . '/' );
define( 'WTAI_DIR_URL', 'https://example.test/wp-content/plugins/writetext-ai/' );
if ( ! in_array( '--without-version', $argv, true ) ) {
	define( 'WTAI_VERSION', '5.0.1' );
}

/**
 * Supply the unchanged WordPress URL boundary without bootstrapping WordPress.
 *
 * @param string $key Query key.
 * @param string $value Query value.
 * @param string $url Asset URL.
 * @return string
 */
function add_query_arg( $key, $value, $url ) {
	return $url . '?' . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

/**
 * Escape fixture assertion messages without loading WordPress.
 *
 * @param string $value Message.
 * @return string
 */
function esc_html( $value ) {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}

/**
 * Assert cache behavior independently of the particular content hash format.
 *
 * @param bool   $condition Expected result.
 * @param string $message Failure explanation.
 * @throws RuntimeException When a check fails.
 */
function check_asset_cache( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( esc_html( $message ) );
	}
}

require dirname( __DIR__ ) . '/includes/functions.php';

$asset_fixture = tempnam( sys_get_temp_dir(), 'wtai-logo-' );
$asset_name    = basename( $asset_fixture );
$asset_base    = defined( 'WTAI_VERSION' ) ? WTAI_VERSION : '1';
try {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Isolated temporary fixture without WordPress filesystem bootstrap.
	file_put_contents( $asset_fixture, '<svg>old</svg>' );
	$asset_mtime = filemtime( $asset_fixture );
	$asset_first = wtai_versioned_plugin_asset_url( $asset_name );
	check_asset_cache( WTAI_DIR_URL . $asset_name . '?ver=' . $asset_base !== $asset_first, 'Existing images must not reuse the old version-only URL' );
	check_asset_cache( wtai_versioned_plugin_asset_url( $asset_name ) === $asset_first, 'Unchanged images should remain cacheable' );
	check_asset_cache( wtai_versioned_plugin_asset_url( '\\' . $asset_name ) === $asset_first, 'Leading Windows separators should normalize' );

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Isolated temporary fixture without WordPress filesystem bootstrap.
	file_put_contents( $asset_fixture, '<svg>new</svg>' );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch -- Preserve or vary fixture timestamps to test cache behavior.
	touch( $asset_fixture, $asset_mtime );
	clearstatcache( true, $asset_fixture );
	$asset_second = wtai_versioned_plugin_asset_url( $asset_name );
	check_asset_cache( $asset_first !== $asset_second, 'Changed image bytes must change the URL even with the same file size and timestamp' );

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch -- Preserve or vary fixture timestamps to test cache behavior.
	touch( $asset_fixture, $asset_mtime + 60 );
	clearstatcache( true, $asset_fixture );
	check_asset_cache( wtai_versioned_plugin_asset_url( $asset_name ) === $asset_second, 'Changing only the timestamp should not invalidate identical content' );
	check_asset_cache( wtai_versioned_plugin_asset_url( $asset_name . '-missing' ) === WTAI_DIR_URL . $asset_name . '-missing?ver=' . $asset_base, 'Missing files should retain the plugin-version fallback' );
} finally {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only the temporary file created by this standalone test.
	unlink( $asset_fixture );
}

echo "Asset cache-busting smoke tests passed.\n";
