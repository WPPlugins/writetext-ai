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
		add_action( 'wp_ajax_wtai_record_start_generating_text_click', array( $this, 'record_start_generating_text_click' ) );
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
		wp_enqueue_script( 'wtai-admin-layout', WTAI_DIR_URL . 'assets/js/admin-layout' . $serve_minified_file_prefix . '.js', array(), $cache_buster_version, true );

		$console_localize = wtai_get_admin_console_localize_data();

		if ( $is_installation_page ) {
			wp_enqueue_script( 'wtai-admin-installation', WTAI_DIR_URL . 'assets/js/admin-installation' . $serve_minified_file_prefix . '.js', array(), $cache_buster_version, true );
			wp_localize_script(
				'wtai-admin-installation',
				'WTAI_OBJ',
				array_merge(
					$console_localize,
					array(
						'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
						'adminPageSettings' => admin_url( 'admin.php?page=write-text-ai' ),
						'seoSetupError'     => __( 'Unable to finish SEO setup. Please try again.', 'writetext-ai' ),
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
						'ajaxUrl'                  => admin_url( 'admin-ajax.php' ),
						'startGeneratingTextNonce' => wp_create_nonce( 'wtai_record_start_generating_text_click' ),
						'savingText'               => __( 'Saving...', 'writetext-ai' ),
						'settingsSavedText'        => __( 'Settings saved.', 'writetext-ai' ),
						'unableToSaveText'         => __( 'Unable to save settings.', 'writetext-ai' ),
					)
				)
			);
		}
	}

	/**
	 * Record activation of the welcome page link to the platform.
	 */
	public function record_start_generating_text_click() {
		if ( ! wtai_current_user_view_writetext_interface() ) {
			wp_send_json_error( null, 403 );
		}

		check_ajax_referer( 'wtai_record_start_generating_text_click', 'nonce' );
		do_action( 'wtai_record_installation_statistics', 'Clicked Start generating text', 0 );
		wp_send_json_success();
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

		$site_uid                = wtai_get_site_uid();
		$can_manage_api_access   = wtai_current_user_can( 'manage_options' );
		$pending_rest_connection = wtai_get_pending_rest_connection();
		$rest_connection_ready   = $site_uid && ! $pending_rest_connection;
		$rest_connection_updated = false;
		// Reuse the existing acknowledgement so previously connected shops open the returning screen.
		$first_connected_visit = '1' !== get_option( 'wtai_sync_initiated', '0' );

		if ( $site_uid && $can_manage_api_access ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified before retry.
			$retry_nonce = isset( $_POST['wtai_retry_rest_connection'] ) ? sanitize_text_field( wp_unslash( $_POST['wtai_retry_rest_connection'] ) ) : null;
			$retry       = $retry_nonce && wp_verify_nonce( $retry_nonce, 'wtai-retry-rest-connection-' . $site_uid );

			if ( $pending_rest_connection ) {
				$is_recovery = $retry || ! $first_connected_visit || ! empty( $pending_rest_connection['attempted'] );
				do_action( 'wtai_complete_rest_connection', $retry );
				$pending_rest_connection = wtai_get_pending_rest_connection();
				$rest_connection_ready   = wtai_get_site_uid() === $site_uid && ! $pending_rest_connection;
				$rest_connection_updated = $rest_connection_ready && $is_recovery;
			} elseif ( ! wtai_get_rest_current_token_id() ) {
				$rest_connection_ready = false;
				if ( null === $retry_nonce || $retry ) {
					$rest_nonce              = wp_create_nonce( 'wtai-create-rest-token-nonce' );
					$result                  = apply_filters( 'wtai_create_rest_token', array( 'nonce' => $rest_nonce ) );
					$rest_connection_ready   = is_array( $result ) && ! empty( $result['success'] );
					$rest_connection_updated = $rest_connection_ready && empty( $result['already_exists'] );
				}
			}
		}

		// These query arguments only select the screen and its back link.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$from_setup = isset( $_GET['from'] ) && 'setup-complete' === $_GET['from'];

		$dashboard_url             = admin_url( 'admin.php?page=write-text-ai' );
		$show_api_access           = 'api-access' === $view && $can_manage_api_access;
		$can_retry_rest_connection = $site_uid && $can_manage_api_access && ! $rest_connection_ready;
		$show_setup_complete       = $rest_connection_ready && ( $first_connected_visit || 'setup-complete' === $view );

		if ( $rest_connection_ready && $first_connected_visit && ! $show_api_access ) {
			update_option( 'wtai_sync_initiated', '1' );
		}

		$authorized_user = wtai_get_authorized_rest_user();
		$settings_url    = add_query_arg( 'view', 'api-access', $dashboard_url );
		$back_url        = $from_setup ? add_query_arg( 'view', 'setup-complete', $dashboard_url ) : $dashboard_url;
		if ( $show_setup_complete ) {
			$settings_url = add_query_arg( 'from', 'setup-complete', $settings_url );
		}
		if ( $show_api_access ) {
			$auto_transfer_user = $authorized_user ? $authorized_user->ID : 0;
			$product_managers   = wtai_get_product_managers();
			if ( $authorized_user && ! in_array( $auto_transfer_user, wp_list_pluck( $product_managers, 'ID' ), true ) ) {
				array_unshift( $product_managers, $authorized_user );
			}
		}

		include WTAI_ABSPATH . 'templates/admin/landing.php';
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
