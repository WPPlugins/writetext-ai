<?php
/**
 * Minimal admin shell for WriteText.ai.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product dashboard class.
 */
class WTAI_Product_Dashboard extends WTAI_Init {
	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->define_vars();
		$this->init_hooks();
	}

	/**
	 * Define vars.
	 */
	public function define_vars() {
	}

	/**
	 * Initialize hooks.
	 */
	public function init_hooks() {
		add_action( 'admin_menu', array( $this, 'get_menu_page' ) );
		add_action( 'admin_menu', array( $this, 'remove_duplicate_submenu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_script' ) );
		add_action( 'wp_ajax_wtai_mark_sync_initiated', array( $this, 'mark_sync_initiated' ) );
		add_action( 'wp_head', array( $this, 'add_product_custom_body_class' ) );
		add_filter( 'admin_body_class', array( $this, 'add_wp70_admin_body_class' ) );
	}

	/**
	 * Register the main plugin menu.
	 */
	public function get_menu_page() {
		if ( ! wtai_current_user_view_writetext_interface() ) {
			return;
		}

		add_menu_page(
			__( 'WriteText.ai', 'writetext-ai' ),
			__( 'WriteText.ai', 'writetext-ai' ),
			'read',
			'write-text-ai',
			array( $this, 'get_main_dashboard_callback' ),
			wtai_versioned_plugin_asset_url( 'assets/images/ic-wt-platform-menu-active.svg' ),
			51
		);
	}

	/**
	 * Remove submenu items that should not be shown in the admin menu.
	 */
	public function remove_duplicate_submenu() {
		remove_submenu_page( 'write-text-ai', 'write-text-ai' );
		remove_submenu_page( 'write-text-ai', 'write-text-ai-settings' );
	}

	/**
	 * Enqueue minimal admin assets.
	 */
	public function enqueue_admin_script() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! in_array( $page, array( 'write-text-ai', 'write-text-ai-settings' ), true ) ) {
			return;
		}

		$cache_buster_version = WTAI_VERSION;
		if ( wtai_is_development_environment() ) {
			$cache_buster_version = WTAI_VERSION . '-' . wp_rand();
		}

		$serve_minified_file_prefix = wtai_serve_minified_asset_file() ? '.min' : '';
		$is_installation_page       = 'write-text-ai' === $page && $this->should_render_installation_page();

		wp_enqueue_style( 'wtai-admin-installation', WTAI_DIR_URL . 'assets/css/admin-installation' . $serve_minified_file_prefix . '.css', array(), $cache_buster_version );

		$console_localize = wtai_get_admin_console_localize_data();

		if ( $is_installation_page ) {
			wp_enqueue_script( 'wtai-admin-installation', WTAI_DIR_URL . 'assets/js/admin-installation' . $serve_minified_file_prefix . '.js', array( 'jquery' ), $cache_buster_version, false );
			wp_localize_script(
				'wtai-admin-installation',
				'WTAI_OBJ',
				array_merge(
					$console_localize,
					array(
						'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
						'adminPageSettings' => admin_url( 'admin.php?page=write-text-ai' ),
						'isPremium'         => WTAI_PREMIUM ? '1' : '0',
					)
				)
			);
		} elseif ( 'write-text-ai' === $page ) {
			wp_enqueue_script(
				'wtai-admin-landing',
				WTAI_DIR_URL . 'assets/js/admin-landing' . $serve_minified_file_prefix . '.js',
				array(),
				$cache_buster_version,
				true
			);
			wp_localize_script(
				'wtai-admin-landing',
				'WTAI_LANDING',
				array_merge(
					$console_localize,
					array(
						'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
						'syncInitiatedAction'    => 'wtai_mark_sync_initiated',
						'syncInitiatedNonce'     => wp_create_nonce( 'wtai-sync-products' ),
						/* translators: %d: seconds remaining before returning to WriteText.ai. */
						'returnCountdownFormat'  => __( 'Return to WriteText.ai (%ds)', 'writetext-ai' ),
						'savingText'             => __( 'Saving...', 'writetext-ai' ),
						'unexpectedResponseText' => __( 'Unexpected server response.', 'writetext-ai' ),
						'settingsSavedText'      => __( 'Settings saved.', 'writetext-ai' ),
						'unableToSaveText'       => __( 'Unable to save settings.', 'writetext-ai' ),
					)
				)
			);
		}
	}

	/**
	 * Render the top-level page.
	 */
	public function get_main_dashboard_callback() {
		do_action( 'wtai_hide_notices' );

		if ( $this->should_render_installation_page() ) {
			do_action( 'wtai_installation_render' );
			return;
		}

		if ( '1' !== get_option( 'wtai_landing_page_loaded', '0' ) ) {
			do_action( 'wtai_record_installation_statistics', 'Visited landing page', 0 );
			update_option( 'wtai_landing_page_loaded', '1' );
		}

		$pending_rest_connection = wtai_get_pending_rest_connection();
		if ( $pending_rest_connection ) {
			if ( wtai_current_user_can( 'manage_options' ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified before retry.
				$retry_nonce = isset( $_POST['wtai_retry_rest_connection'] ) ? sanitize_text_field( wp_unslash( $_POST['wtai_retry_rest_connection'] ) ) : '';
				$retry       = $retry_nonce && wp_verify_nonce( $retry_nonce, 'wtai-retry-rest-connection-' . $pending_rest_connection['url_id'] );
				do_action( 'wtai_complete_rest_connection', $retry );
				$pending_rest_connection = wtai_get_pending_rest_connection();
			}

			$rest_key_id = (int) ( $pending_rest_connection['key_id'] ?? get_option( 'wtai_rest_api_key_id', 0 ) );
		} else {
			$rest_key_id = wtai_get_rest_current_token_id();
			if ( wtai_get_site_uid() && 0 === intval( $rest_key_id ) ) {
				$rest_nonce = wp_create_nonce( 'wtai-create-rest-token-nonce' );
				apply_filters( 'wtai_create_rest_token', array( 'nonce' => $rest_nonce ) );
				$rest_key_id = wtai_get_rest_current_token_id();
			}
		}

		$rest_connection_ready    = wtai_get_site_uid() && ! $pending_rest_connection;
		$show_sync_products_popup = $rest_connection_ready && '1' !== get_option( 'wtai_sync_initiated', '0' );

		$auto_transfer_user = intval( apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' ) );
		$product_managers   = wtai_get_product_managers();

		include WTAI_ABSPATH . 'templates/admin/landing.php';
	}

	/**
	 * Record that the user dismissed or opened the sync-products popup.
	 */
	public function mark_sync_initiated() {
		if ( ! wtai_current_user_view_writetext_interface() ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to perform this action.', 'writetext-ai' ) ), 403 );
		}

		check_ajax_referer( 'wtai-sync-products', 'nonce' );
		if ( ! wtai_get_site_uid() || wtai_get_pending_rest_connection() ) {
			wp_send_json_error( array( 'message' => __( 'Verify the webshop API connection before syncing.', 'writetext-ai' ) ), 409 );
		}

		update_option( 'wtai_sync_initiated', '1' );
		wp_send_json_success();
	}

	/**
	 * Determine whether the setup page should be rendered.
	 *
	 * The live token check updates the persisted expired flag when a webshop is
	 * no longer synced. Cache the result so asset enqueueing and page rendering
	 * use the same decision without making the remote check twice per request.
	 *
	 * @return bool True when the setup page should be rendered.
	 */
	private function should_render_installation_page() {
		static $should_render_installation_page = null;

		if ( null === $should_render_installation_page ) {
			wtai_is_token_expired();
			$should_render_installation_page = 5 !== intval( get_option( 'wtai_installation_step', 1 ) )
				|| ! wtai_has_api_base_url()
				|| wtai_token_is_flagged_as_expired();
		}

		return $should_render_installation_page;
	}

	/**
	 * Custom head meta in frontend product page.
	 */
	public function add_product_custom_body_class() {
		// Display custom verification.
		$domain_id = preg_replace( '(^https?://)', '', site_url() );

		if ( is_multisite() ) {
			// Remove subdir url and just use the base url, for example: writetext.ai/subdir -> writetext.ai.
			// Capture domain+protocol, then remove protocol.
			$domain_id = preg_replace( '(^https?://([^/]+)/.*)', '$1', site_url() );
		}

		$domain_id = str_replace( array( 'http://', 'https://' ), '', $domain_id );
		?>
		<meta name="wtai-verification" content="<?php echo esc_attr( sha1( $domain_id ) ); ?>" />
		<?php
		if ( wtai_is_development_environment() ) {
			?>
			<meta name="wtai-verification-domain" content="<?php echo esc_attr( $domain_id ); ?>" />
			<?php
		}
		?>
		<?php
		if ( function_exists( 'is_product' ) && is_product() ) {
			global $post;
			$post_id = $post->ID;
			?>
			<meta name="wtai-pid" data-platform="WordPress" content="<?php echo esc_attr( $post_id ); ?>" />
			<meta name="wtai-sid" content="<?php echo esc_attr( wtai_get_store_id() ); ?>" />
			<meta name="wtai-uid" content="<?php echo esc_attr( wtai_get_site_uid() ); ?>" />
			<meta name="wtai-fid" content="page title,page description,product description,excerpt,open graph text" />
			<?php
		}
	}

	/**
	 * Check if the current screen should receive the WP 7 compatibility body class.
	 *
	 * @return bool
	 */
	private function is_wp70_admin_page() {
		if ( ! wtai_is_wp_admin_modern() ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		return isset( $_GET['page'] ) && in_array( $_GET['page'], array( 'write-text-ai', 'write-text-ai-settings' ), true );
	}

	/**
	 * Add WP 7 compatibility body class on WriteText product admin pages.
	 *
	 * @param string $classes Existing body classes.
	 * @return string
	 */
	public function add_wp70_admin_body_class( $classes ) {
		if ( $this->is_wp70_admin_page() && false === strpos( $classes, 'wtai-wp70' ) ) {
			$classes .= ' wtai-wp70 ';
		}

		return $classes;
	}
}

new WTAI_Product_Dashboard();
