<?php
/**
 * Plugin Name: WriteText.ai
 * Plugin URI: https://writetext.ai/woocommerce
 * Description: Enrich product data, generate product content, and publish to your store and other sales channels.
 * Version: 5.2.1
 * Author:  1902 Software
 * Author URI: https://writetext.ai/
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.en.html
 * Text Domain: writetext-ai
 * Domain Path: /languages/
 * Requires at least: 6.7
 * Requires PHP: 7.4
 * WC requires at least: 8.2
 * WC tested up to: 11.3.1
 * Requires Plugins: woocommerce
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'is_plugin_active' ) ) {
	include_once ABSPATH . 'wp-admin/includes/plugin.php';
}

if ( is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
	// API logging.
	if ( ! defined( 'WTAI_API_LOGGING' ) ) {
		define( 'WTAI_API_LOGGING', false );
	}

	// Define WTAI_PLUGIN_FILE.
	if ( ! defined( 'WTAI_PLUGIN_FILE' ) ) {
		define( 'WTAI_PLUGIN_FILE', __FILE__ );
	}

	if ( ! defined( 'WTAI_ABSPATH' ) ) {
		define( 'WTAI_ABSPATH', dirname( WTAI_PLUGIN_FILE ) . '/' );
	}

	if ( ! defined( 'WTAI_PLUGIN_BASENAME' ) ) {
		define( 'WTAI_PLUGIN_BASENAME', plugin_basename( dirname( WTAI_PLUGIN_FILE ) . '/' ) );
	}

	if ( ! defined( 'WTAI_DIR_URL' ) ) {
		define( 'WTAI_DIR_URL', untrailingslashit( plugins_url( '/', WTAI_PLUGIN_FILE ) ) . '/' );
	}

	if ( ! defined( 'WTAI_FOLDER_NAME' ) ) {
		define( 'WTAI_FOLDER_NAME', 'writetext-ai' );
	}

	if ( ! defined( 'WTAI_VERSION' ) ) {
		define( 'WTAI_VERSION', '5.2.1' );
	}

	if ( ! defined( 'WTAI_POST_TYPE' ) ) {
		define( 'WTAI_POST_TYPE', 'product' );
	}

	if ( ! defined( 'WTAI_TRANSLATIONS_ENABLED' ) ) {
		define( 'WTAI_TRANSLATIONS_ENABLED', false );
	}

	if ( ! defined( 'WTAI_ALLOWED_ALL_LANGUAGES' ) ) {
		define( 'WTAI_ALLOWED_ALL_LANGUAGES', true );
	}

	if ( ! defined( 'WTAI_TRANSLATION_ONGOING' ) ) {
		define( 'WTAI_TRANSLATION_ONGOING', false );
	}

	// API host.
	if ( ! defined( 'WTAI_API_HOST' ) ) {
		define( 'WTAI_API_HOST', 'api.writetext.ai' );
	}

	// Auth host.
	if ( ! defined( 'WTAI_AUTH_HOST' ) ) {
		define( 'WTAI_AUTH_HOST', 'login.writetext.ai' );
	}

	// Backend link.
	if ( ! defined( 'WTAI_BACKEND_LINK' ) ) {
		define( 'WTAI_BACKEND_LINK', 'https://platform.writetext.ai/webshops' );
	}

	// Premium subscription link.
	if ( ! defined( 'WTAI_PREMIUM_SUBSCRIPTION_LINK' ) ) {
		define( 'WTAI_PREMIUM_SUBSCRIPTION_LINK', 'https://platform.writetext.ai/premium' );
	}

	if ( ! defined( 'WTAI_GENERATE_TEXT_PLATFORM' ) ) {
		define( 'WTAI_GENERATE_TEXT_PLATFORM', 'WordPress' );
	}

	if ( ! defined( 'WTAI_MAX_KEYWORD' ) ) {
		define( 'WTAI_MAX_KEYWORD', 6 );
	}

	if ( ! defined( 'WTAI_MAX_IMAGE_ALT_TEXT_LIMIT' ) ) {
		define( 'WTAI_MAX_IMAGE_ALT_TEXT_LIMIT', 125 );
	}

	if ( ! defined( 'WTAI_REPRESENTATIVE_PRODUCT_LIMIT_PER_PAGE' ) ) {
		define( 'WTAI_REPRESENTATIVE_PRODUCT_LIMIT_PER_PAGE', 10 );
	}

	if ( ! defined( 'WTAI_MAX_RANK_POSITION_COUNT' ) ) {
		define( 'WTAI_MAX_RANK_POSITION_COUNT', 100 );
	}

	if ( ! defined( 'WTAI_MAX_FEEDBACK_LENGTH' ) ) {
		define( 'WTAI_MAX_FEEDBACK_LENGTH', 180 );
	}

	if ( ! defined( 'WTAI_DEFAULT_SEARCH_INTENT' ) ) {
		define( 'WTAI_DEFAULT_SEARCH_INTENT', array( 'transactional' ) );
	}

	if ( ! defined( 'WTAI_DEFAULT_SEARCH_INTENT_CATEGORY' ) ) {
		define( 'WTAI_DEFAULT_SEARCH_INTENT_CATEGORY', array( 'commercial' ) );
	}

	// Keyword Optimization ENV: development or live.
	if ( ! defined( 'WTAI_KEYWORD_OPTIMIZATION_ENV' ) ) {
		define( 'WTAI_KEYWORD_OPTIMIZATION_ENV', 'live' );
	}

	// Keyword Optimization ENV: development or live.
	if ( ! defined( 'WTAI_KEYWORD_OPTIMIZATION_DEBUG' ) ) {
		define( 'WTAI_KEYWORD_OPTIMIZATION_DEBUG', false );
	}

	if ( ! defined( 'WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS' ) ) {
		define( 'WTAI_DEVELOPMENT_QUEUE_WAIT_TIME_IN_SECONDS', 0 );
	}

	if ( ! defined( 'WTAI_DEFAULT_RANKING_POSITION' ) ) {
		define( 'WTAI_DEFAULT_RANKING_POSITION', 10 );
	}

	if ( ! defined( 'WTAI_DEFAULT_DAYS' ) ) {
		define( 'WTAI_DEFAULT_DAYS', 30 );
	}

	/**
	 * Initialize plugin constants.
	 */
	function wtai_initialize_plugin_constants() {
		if ( ! defined( 'WTAI_INVALID_NONCE_MESSAGE' ) ) {
			define( 'WTAI_INVALID_NONCE_MESSAGE', __( 'Security nonce verification failed. Reload this page to try again.', 'writetext-ai' ) );
		}

		if ( ! defined( 'WTAI_GENERAL_ERROR_MESSAGE' ) ) {
			define( 'WTAI_GENERAL_ERROR_MESSAGE', __( 'A system error has occurred. Please try again. If the issue persists, please contact our support team at support@writetext.ai.', 'writetext-ai' ) );
		}

		if ( ! defined( 'WTAI_KEYWORD_TIMEOUT_ERROR_MESSAGE' ) ) {
			define( 'WTAI_KEYWORD_TIMEOUT_ERROR_MESSAGE', __( 'The server is currently handling a lot of requests. Please retry after a few minutes.', 'writetext-ai' ) );
		}

		if ( ! defined( 'WTAI_KEYWORD_GENERAL_ERROR_MESSAGE' ) ) {
			define( 'WTAI_KEYWORD_GENERAL_ERROR_MESSAGE', __( 'A system error has occurred. Please click the "Start AI-powered analysis" button again. If the issue persists, please contact our support team at support@writetext.ai.', 'writetext-ai' ) );
		}

		if ( ! defined( 'WTAI_GENERAL_NETWORK_ERROR_MESSAGE' ) ) {
			define( 'WTAI_GENERAL_NETWORK_ERROR_MESSAGE', __( 'Please check your internet connection and try again after reloading the page. If the issue persists, please contact our support team at support@writetext.ai.', 'writetext-ai' ) );
		}
	}
	add_action( 'init', 'wtai_initialize_plugin_constants' );

	/**
	 * Redirects to the plugin page after activation.
	 *
	 * @param string $plugin Plugin.
	 */
	function wtai_activation_redirect( $plugin ) {
		$current_wp_version = wtai_get_wp_version();

		// Redirect to the plugin setup page for older versions of WordPress.
		if ( version_compare( $current_wp_version, '6.5.2', '<' ) && plugin_basename( __FILE__ ) === $plugin ) {
			wp_safe_redirect( esc_url( admin_url( '?page=write-text-ai' ) ) );
			exit;
		}
	}
	add_action( 'activated_plugin', 'wtai_activation_redirect' );

	/**
	 * Check WordPress compatibility and initialize activation state.
	 */
	function wtai_plugin_activation_hook() {
		$current_wp_version        = wtai_get_wp_version();
		$minimum_wp_version        = '6.7';
		$wp_version_compare_result = version_compare( $current_wp_version, $minimum_wp_version );
		if ( -1 === $wp_version_compare_result ) {
			$message = __( 'You need WordPress version 6.7 or higher to install and use WriteText.ai.', 'writetext-ai' );

			echo '<style>
                body{    
                    font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;
                    font-size: 13px;
                    line-height: 1.5;
                    color: #3c434a;
                    margin: 0
                }
                </style>';
			echo '<p style="margin-bottom: 0;" >' . wp_kses_post( $message ) . '</p>';

			wp_die();
		}

		// Show the sync prompt again whenever the plugin is activated.
		delete_option( 'wtai_sync_initiated' );

		// Record activation statistics.
		do_action( 'wtai_record_installation_statistics', 'Activate', 0 );
	}
	register_activation_hook( __FILE__, 'wtai_plugin_activation_hook' );

	/**
	 * Deactivation hook.
	 */
	function wtai_plugin_deactivate() {
		// Check if we're in a multisite environment.
		if ( is_multisite() ) {
			// Get the plugin basename (e.g., 'my-plugin/my-plugin.php').
			$plugin = plugin_basename( __FILE__ );

			// Check if the plugin is active for the entire network.
			if ( is_plugin_active_for_network( $plugin ) ) {
				// This is a network-wide deactivation.

				// Retrieve all subsites in the network.
				$sites = get_sites();

				// Loop through each site and run the reset function.
				foreach ( $sites as $site ) {
					$site_id = $site->blog_id;

					// Switch to each subsite.
					switch_to_blog( $site_id );

					// Call the reset function for each subsite.
					wtai_reset_all_settings();

					// Restore the main site after each switch.
					restore_current_blog();
				}
			} else {
				// This is a single-site deactivation.
				wtai_reset_all_settings();
			}
		} else {
			// This is a regular (non-multisite) deactivation.
			wtai_reset_all_settings();
		}

		// Record deactivation statistics.
		do_action( 'wtai_record_installation_statistics', 'Deactivate', 0 );

		wtai_remove_old_cron_events();
	}
	register_deactivation_hook( __FILE__, 'wtai_plugin_deactivate' );

	/**
	 * Show one update notice, even when a required update sets both flags.
	 *
	 * @param bool $landing_page Whether the connected welcome page is rendering the notice directly.
	 */
	function wtai_display_plugin_update_notice( $landing_page = false ) {
		$required = '1' === get_option( 'wtai_force_version_update' );
		if ( ! $required && '1' !== get_option( 'wtai_latest_version_outdated' ) ) {
			return;
		}

		$message = get_option( 'wtai_latest_version_message', '' );
		if ( ! is_string( $message ) || '' === trim( wp_strip_all_tags( $message ) ) ) {
			$message = $required
				? __( 'Please update WriteText.ai to the latest version to continue.', 'writetext-ai' )
				: __( 'A new version of WriteText.ai is available.', 'writetext-ai' );
		}
		$classes = 'notice-error is-dismissible';
		if ( $landing_page ) {
			$classes = $required ? 'notice-error' : 'notice-warning is-dismissible';
		}
		?>
		<div class="wtai-update-notice notice wtai-notice <?php echo esc_attr( $classes ); ?>" role="alert">
			<p><?php echo wp_kses_post( $message ); ?></p>
		</div>
		<?php
	}
	add_action( 'admin_notices', 'wtai_display_plugin_update_notice' );

	// Add compatibility with HPOS.
	// Note: WriteText AI does not use custom order tables.
	add_action(
		'before_woocommerce_init',
		function () {
			if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			}
		}
	);

	include_once WTAI_ABSPATH . 'includes/functions-wtai.php';
	include_once WTAI_ABSPATH . 'includes/functions-reset.php';
	include_once WTAI_ABSPATH . 'includes/class-wtai-deactivation-feedback.php';
	include_once WTAI_ABSPATH . 'includes/class-wtai-init.php';
}
