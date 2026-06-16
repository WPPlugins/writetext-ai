<?php
/**
 * Plugin Name: WriteText.ai
 * Plugin URI: https://writetext.ai/woocommerce
 * Description: Let AI automatically generate product descriptions and other content from your product data.
 * Version: 4.5.1
 * Author:  1902 Software
 * Author URI: https://writetext.ai/
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.en.html
 * Text Domain: writetext-ai
 * Domain Path: /languages/
 * WC requires at least: 8.2
 * WC tested up to: 10.8.1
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
	// ENABLE LOGGING.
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
		define( 'WTAI_VERSION', '4.5.1' );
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

	// Premium subscription link.
	if ( ! defined( 'WTAI_PREMIUM_SUBSCRIPTION_LINK' ) ) {
		define( 'WTAI_PREMIUM_SUBSCRIPTION_LINK', 'https://platform.writetext.ai/premium' );
	}

	// Auth host.
	if ( ! defined( 'WTAI_AUTH_HOST' ) ) {
		define( 'WTAI_AUTH_HOST', 'login.writetext.ai' );
	}

	// Backend link.
	if ( ! defined( 'WTAI_BACKEND_LINK' ) ) {
		define( 'WTAI_BACKEND_LINK', 'https://platform.writetext.ai/webshops' );
	}

	if ( ! defined( 'WTAI_GENERATE_TEXT_PLATFORM' ) ) {
		define( 'WTAI_GENERATE_TEXT_PLATFORM', 'WordPress' );
	}

	if ( ! defined( 'WTAI_MAX_CHOICE' ) ) {
		define( 'WTAI_MAX_CHOICE', 1 );
	}

	if ( ! defined( 'WTAI_MAX_KEYWORD' ) ) {
		define( 'WTAI_MAX_KEYWORD', 6 );
	}

	if ( ! defined( 'WTAI_MAX_MANUAL_KEYWORD' ) ) {
		define( 'WTAI_MAX_MANUAL_KEYWORD', 15 );
	}

	if ( ! defined( 'WTAI_PAGE_TITLE_TEXT_LIMIT' ) ) {
		define( 'WTAI_PAGE_TITLE_TEXT_LIMIT', 60 );
	}

	if ( ! defined( 'WTAI_MAX_PAGE_DESCRIPTION_LIMIT' ) ) {
		define( 'WTAI_MAX_PAGE_DESCRIPTION_LIMIT', 160 );
	}

	if ( ! defined( 'WTAI_MAX_OPEN_GRAPH_LIMIT' ) ) {
		define( 'WTAI_MAX_OPEN_GRAPH_LIMIT', 180 );
	}

	if ( ! defined( 'WTAI_MAX_HISTORY_PAGESIZE' ) ) {
		define( 'WTAI_MAX_HISTORY_PAGESIZE', 150 );
	}

	if ( ! defined( 'WTAI_MAX_IMAGE_ALT_TEXT_LIMIT' ) ) {
		define( 'WTAI_MAX_IMAGE_ALT_TEXT_LIMIT', 125 );
	}

	if ( ! defined( 'WTAI_MAX_PRODUCT_IMAGES_FOR_ALT_TEXT' ) ) {
		define( 'WTAI_MAX_PRODUCT_IMAGES_FOR_ALT_TEXT', 22 );
	}

	if ( ! defined( 'WTAI_MAX_REPRESENTATIVE_PRODUCT' ) ) {
		define( 'WTAI_MAX_REPRESENTATIVE_PRODUCT', 5 );
	}

	if ( ! defined( 'WTAI_REPRESENTATIVE_PRODUCT_LIMIT_PER_PAGE' ) ) {
		define( 'WTAI_REPRESENTATIVE_PRODUCT_LIMIT_PER_PAGE', 10 );
	}

	if ( ! defined( 'WTAI_FREEMIUM_CREDITS' ) ) {
		define( 'WTAI_FREEMIUM_CREDITS', 110 );
	}

	if ( ! defined( 'WTAI_KEYWORDS_MAX_ITEMS_PER_PAGE' ) ) {
		define( 'WTAI_KEYWORDS_MAX_ITEMS_PER_PAGE', 5 );
	}

	if ( ! defined( 'WTAI_KEYWORDS_MAX_ITEM_PER_LOAD' ) ) {
		define( 'WTAI_KEYWORDS_MAX_ITEM_PER_LOAD', 10 );
	}

	if ( ! defined( 'WTAI_MAX_CBP_COUNT' ) ) {
		define( 'WTAI_MAX_CBP_COUNT', 5 );
	}

	if ( ! defined( 'WTAI_MAX_CBP_OVERALL_COUNT' ) ) {
		define( 'WTAI_MAX_CBP_OVERALL_COUNT', 6 );
	}

	if ( ! defined( 'WTAI_MAX_RANK_POSITION_COUNT' ) ) {
		define( 'WTAI_MAX_RANK_POSITION_COUNT', 100 );
	}

	if ( ! defined( 'WTAI_KEYWORD_POOL_PER_PAGE' ) ) {
		define( 'WTAI_KEYWORD_POOL_PER_PAGE', 20 );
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

	if ( ! defined( 'WTAI_MAX_BULK_PRODUCTS_PER_QUEUE' ) ) {
		define( 'WTAI_MAX_BULK_PRODUCTS_PER_QUEUE', 5000 );
	}

	if ( ! defined( 'WTAI_USE_SORTABLE_JS' ) ) {
		define( 'WTAI_USE_SORTABLE_JS', true );
	}

	if ( ! defined( 'WTAI_BULK_TRANSFER_MAX_QUEUE_COUNT' ) ) {
		define( 'WTAI_BULK_TRANSFER_MAX_QUEUE_COUNT', 10 );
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
	 * Create product schema and checking if current site language is supported.
	 */
	function wtai_plugin_activation_hook() {
		// Check if language is supported upon plugin installation.
		if ( false === wtai_is_allowed_beta_language() ) {

			if ( WTAI_TRANSLATIONS_ENABLED ) {
				/* translators: %s: settings admin url */
				$message = sprintf( "Your default language is currently unsupported. At this stage, we only support English, Danish, German, Norwegian, Swedish, French, Spanish, Portuguese, Dutch, Catalan, and Italian. <a href='%s' target='_blank' >Please switch to a supported language in your settings</a> if you want to use WriteText.ai.", admin_url( 'options-general.php' ) ); // No need to translate this text cause this will only appear on NON EN language that is NOT supported and no translation is available.
			} else {
				/* translators: %s: settings admin url */
				$message = sprintf( "Your default language is currently unsupported. At this stage, we only support English. <a href='%s' target='_blank' >Please switch to a supported language in your settings</a> if you want to use WriteText.ai.", admin_url( 'options-general.php' ) ); // No need to translate this text cause this will only appear on NON EN language that is NOT supported and no translation is available.
			}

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

		$current_wp_version        = wtai_get_wp_version();
		$minimum_wp_version        = '6.0';
		$wp_version_compare_result = version_compare( $current_wp_version, $minimum_wp_version );
		if ( -1 === $wp_version_compare_result ) {
			$message = __( 'You need WordPress version 6.0 or higher to install and use Writetext.ai.', 'writetext-ai' );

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
	 * Displays notice error if current language is not allowed.
	 */
	function wtai_check_beta_locale_language() {
		if ( false === wtai_is_allowed_beta_language() ) {
			if ( WTAI_TRANSLATIONS_ENABLED ) {
				/* translators: %s: settings admin url */
				$message = sprintf( "Your default language is currently unsupported. At this stage, we only support English, Danish, German, Norwegian, Swedish, French, Spanish, Portuguese, Dutch, Catalan, and Italian. <a href='%s' target='_blank' >Please switch to a supported language in your settings</a> if you want to use WriteText.ai.", admin_url( 'options-general.php' ) ); // No need to translate this text cause this will only appear on NON EN language that is NOT supported and no translation is available.
			} else {
				/* translators: %s: settings admin url */
				$message = sprintf( "Your default language is currently unsupported. At this stage, we only support English. <a href='%s' target='_blank' >Please switch to a supported language in your settings</a> if you want to use WriteText.ai.", admin_url( 'options-general.php' ) ); // No need to translate this text cause this will only appear on NON EN language that is NOT supported and no translation is available.
			}

			// phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) {
				echo '<style>
                    .notice{
                        display: none;
                    }
                    .wtai-lang-error-notice,
                    .wtai-update-notice{
                        display: block;
                    }
                </style>';
			}

			echo '<div class="notice notice-error is-dismissible wtai-lang-error-notice wtai-notice">
                <p>' . wp_kses( $message, 'post' ) . '</p>
            </div>';
		}
	}
	add_action( 'admin_notices', 'wtai_check_beta_locale_language' );

	/**
	 * Displays notice error if current plugin version is outdated and needs an update.
	 */
	function wtai_display_plugin_update_notice() {
		if ( '1' === get_option( 'wtai_latest_version_outdated' ) || '1' === get_option( 'wtai_force_version_update' ) ) {
			do_action( 'wtai_validate_etag_token', '', true );

			if ( '1' === get_option( 'wtai_latest_version_outdated' ) || '1' === get_option( 'wtai_force_version_update' ) ) {
				$latest_version_message = get_option( 'wtai_latest_version_message' );
				?>
				<div class="wtai-update-notice notice wtai-notice notice-error is-dismissible">
					<p><?php echo wp_kses( $latest_version_message, 'post' ); ?></p>
				</div>
				<?php
			}
		}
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
