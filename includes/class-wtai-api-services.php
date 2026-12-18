<?php
/**
 * API Services class for WTAI
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

require_once WTAI_ABSPATH . 'includes/traits/class-wtai-api-services-transport-trait.php';

/**
 * API services class.
 */
class WTAI_API_Services extends WTAI_Init {
	use WTAI_API_Services_Transport_Trait;

	/**
	 * API base url.
	 *
	 * @var string
	 */
	public $api_base_url = '';

	/**
	 * Whether this request has already attempted an SEO refresh.
	 *
	 * @var bool
	 */
	protected $seo_store_info_attempted = false;

	/**
	 * Whether a supported SEO plugin changed during this request.
	 *
	 * @var bool
	 */
	private $seo_store_info_changed = false;

	/**
	 * Construct class.
	 */
	public function __construct() {
		$this->define_vars();
		$this->init_hooks();
	}

	/**
	 * Define variables.
	 */
	public function define_vars() {
		$this->set_base_api_url();
	}

	/**
	 * Initialize hooks.
	 */
	public function init_hooks() {
		add_action( 'init', array( $this, 'get_token_process' ) );
		add_action( 'shutdown', array( $this, 'refresh_seo_store_info' ) );
		add_action( 'activated_plugin', array( $this, 'mark_seo_store_info_changed' ), 10, 2 );
		add_action( 'deactivated_plugin', array( $this, 'mark_seo_store_info_changed' ), 10, 2 );

		// Updated to check on ajax call asynchronously. This was originally checked on admin_init hook.
		add_action( 'admin_init', array( $this, 'validate_etag_token' ), 10, 2 );

		// Filters.
		add_filter( 'wtai_generate_product_text', array( $this, 'get_generate_product_text' ), 10, 3 );

		// Store.
		add_filter( 'wtai_stored_generate_text', array( $this, 'add_generate_product_text' ), 10, 2 );

		// Settings.
		add_filter( 'wtai_field_conversion', array( $this, 'get_metakey_to_apikey' ), 10, 2 );

		// Filters.
		add_filter( 'wtai_filter_endpoint', array( $this, 'get_filter_endpoint' ), 10 );
		add_filter( 'wtai_generate_text_filters', array( $this, 'get_generate_text_filters' ), 10, 3 );
		add_filter( 'wtai_global_rule_fields', array( $this, 'get_global_rule_fields' ), 10 );

		add_filter( 'wtai_web_token', array( $this, 'get_web_token_callback' ), 10 );
		add_filter( 'wtai_force_refresh_user_token', array( $this, 'force_refresh_user_token' ), 10, 1 );

		add_action( 'wtai_default_generate_text_filters', array( $this, 'process_default_generate_text_filters' ), 10 );

		add_filter( 'wtai_get_credits_count', array( $this, 'get_credits_count' ), 10, 1 );
		add_filter( 'wtai_get_service_alert', array( $this, 'get_service_alert' ) );

		add_filter( 'wtai_check_connect_token_api', array( $this, 'check_connect_token_api' ), 10, 2 );

		add_filter( 'wtai_get_api_region', array( $this, 'get_api_region' ), 10, 2 );

		add_filter( 'wtai_validate_etag_token_expired', array( $this, 'validate_etag_token_expired' ), 10, 1 );
		add_filter( 'wtai_get_data_via_api', array( $this, 'get_data_via_api_filter' ), 10, 6 );
		add_filter( 'wtai_get_deactivation_questions', array( $this, 'get_deactivation_questions' ), 10, 1 );
		add_filter( 'wtai_submit_deactivation_survey', array( $this, 'submit_deactivation_survey' ), 10, 2 );

		add_action( 'admin_init', array( $this, 'check_premium_account' ) );

		add_filter( 'wtai_get_product_image_from_api', array( $this, 'get_product_image_from_api' ), 10, 5 );
		add_filter( 'wtai_save_product_image_to_api', array( $this, 'save_product_image_to_api' ), 10, 6 );
		add_filter( 'wtai_get_alt_text_for_images', array( $this, 'get_alt_text_for_images' ), 10, 5 );

		add_filter( 'wtai_save_alt_text_for_image_batch_api', array( $this, 'save_alt_text_for_image_batch_api' ), 10, 2 );
		add_filter( 'wtai_get_available_credits', array( $this, 'get_available_credits' ), 10, 1 );

		add_action( 'wtai_record_installation_statistics', array( $this, 'record_installation_statistics' ), 10, 2 );

		// Category generate.
		add_filter( 'wtai_generate_category_text', array( $this, 'get_generate_category_text' ), 10, 3 );
		add_filter( 'wtai_stored_generate_category_text', array( $this, 'add_generate_category_text' ), 10, 2 );
		add_filter( 'wtai_check_freemium_badge_display', array( $this, 'check_freemium_badge_display' ), 10, 1 );

		// CRON actions.
		add_filter( 'wtai_set_cron_ping_time', array( $this, 'set_cron_ping_time' ), 10, 1 );

		add_filter( 'wtai_register_site_domains', array( $this, 'register_site_domains' ), 10, 3 );
		add_filter( 'wtai_get_current_template_settings', array( $this, 'get_current_template_settings' ), 10, 2 );

		add_filter( 'wtai_generate_archive_record', array( $this, 'generate_archive_record' ), 10, 3 );
		add_filter( 'wtai_generate_archive_record_image', array( $this, 'generate_archive_record_image' ), 10, 2 );

		add_action( 'wtai_record_logging', array( $this, 'record_logging' ), 10, 3 );

		// Get eTag API call.
		add_filter( 'wtai_get_etag', array( $this, 'get_etag' ), 10, 4 );

		// Send rest API auth data to the API.
		add_filter( 'wtai_send_rest_api_auth_data_to_api', array( $this, 'send_rest_api_auth_data_to_api' ), 10, 3 );
		add_action( 'wtai_complete_rest_connection', array( $this, 'complete_pending_rest_connection' ) );

		add_filter( 'wtai_check_api_rest_ping', array( $this, 'check_api_rest_ping' ), 10, 1 );
		add_filter( 'wtai_get_platform_settings', array( $this, 'get_platform_settings' ), 10, 1 );

		add_filter( 'wtai_get_template_data', array( $this, 'get_template_data' ), 10, 2 );
	}

	/**
	 * Get the API base URL.
	 */
	public function set_base_api_url() {
		$api_base_url = wtai_get_api_base_url();

		$this->api_base_url = $api_base_url;
	}

	/**
	 * Mark SEO changes for one real-time refresh after activation state is saved.
	 *
	 * @param string $plugin       Changed plugin path.
	 * @param bool   $network_wide Whether the change affects the network.
	 */
	public function mark_seo_store_info_changed( $plugin, $network_wide = false ) {
		$plugins = wp_list_pluck( wtai_get_list_of_seoplugin(), 'plugin_uri' );
		if ( ! $plugin || ! in_array( $plugin, $plugins, true ) || $this->seo_store_info_changed ) {
			return;
		}
		$this->seo_store_info_changed = true;
		update_option( 'wtai_seo_store_info_pending', true, false );
		delete_option( 'wtai_seo_store_info_retry_at' );
		if ( $network_wide && is_multisite() ) {
			// Each site's next authorized admin request reconciles its own connection.
			// Never fan out HTTP calls or enumerate the network in the activation request.
			update_site_option( 'wtai_seo_store_info_revision', (int) get_site_option( 'wtai_seo_store_info_revision', 0 ) + 1 );
		}
	}

	/**
	 * Refresh Web's snapshot only after a connected site's SEO identity changes.
	 *
	 * @param int $site_id Optional site to reconcile.
	 */
	public function refresh_seo_store_info( $site_id = 0 ) {
		if ( ! is_admin() || $this->seo_store_info_attempted || ( defined( 'WTAI_DOING_REST_API' ) && WTAI_DOING_REST_API ) ) {
			return; // Web refresh calls the connector; never notify recursively.
		}
		$previous_base = $this->api_base_url;
		$switched      = $site_id && get_current_blog_id() !== (int) $site_id;
		if ( $switched ) {
			switch_to_blog( $site_id );
			$this->set_base_api_url();
		}
		try {
			if ( ! wtai_current_user_can( 'manage_options' ) || ! get_current_user_id() ||
				! get_option( 'wtai_site_uid', '' ) || ! get_option( 'wtai_api_token', '' ) ) {
				return;
			}
			$seo_info = wtai_get_seo_store_info();
			$identity = wp_json_encode( $seo_info );
			$revision = is_multisite() ? (int) get_site_option( 'wtai_seo_store_info_revision', 0 ) : 0;
			$pending  = get_option( 'wtai_seo_store_info_pending', false ) || (int) get_option( 'wtai_seo_store_info_revision', 0 ) !== $revision;
			if ( ( ! $pending && get_option( 'wtai_seo_store_info_sent', '' ) === $identity ) || (int) get_option( 'wtai_seo_store_info_retry_at', 0 ) > time() ) {
				return;
			}
			$lock = (int) get_option( 'wtai_seo_store_info_lock', 0 );
			if ( $lock && $lock + 120 < time() ) {
				delete_option( 'wtai_seo_store_info_lock' );
			}
			if ( ! add_option( 'wtai_seo_store_info_lock', time(), '', false ) ) {
				return;
			}
			try {
				$this->seo_store_info_attempted = true;
				$this->api_request_deadline     = microtime( true ) + 5;
				update_option( 'wtai_seo_store_info_retry_at', time() + 60, false );
				$token     = $this->get_web_token_callback();
				$remaining = $this->api_request_deadline - microtime( true );
				if ( ! $token || 0 >= $remaining ) {
					return;
				}
				$previous = json_decode( get_option( 'wtai_seo_store_info_sent', '' ), true );
				$reason   = 'seo changed from ' . ( $previous['seo-plugin'] ?? 'unknown' ) . ' to ' . $seo_info['seo-plugin'];
				$response = $this->request_store_info_refresh( $token, $remaining, $reason );
				if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
					update_option( 'wtai_seo_store_info_sent', $identity, false );
					update_option( 'wtai_seo_store_info_revision', $revision, false );
					delete_option( 'wtai_seo_store_info_pending' );
					delete_option( 'wtai_seo_store_info_retry_at' );
				}
			} finally {
				$this->api_request_deadline = 0;
				delete_option( 'wtai_seo_store_info_lock' );
			}
		} finally {
			if ( $switched ) {
				restore_current_blog();
			}
			$this->api_base_url = $previous_base;
		}
	}

	/**
	 * Get token process.
	 */
	public function get_token_process() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( is_admin() && is_user_logged_in() && ( isset( $_GET['page'] ) && 'write-text-ai' === $_GET['page'] ) &&
			isset( $_GET['token'] ) && ! empty( $_GET['token'] ) && // phpcs:ignore WordPress.Security.NonceVerification
			isset( $_GET['region'] ) && ! empty( $_GET['region'] ) // phpcs:ignore WordPress.Security.NonceVerification
			) {

			$get_token_value = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

			$previous_token = get_option( 'wtai_api_token', '' );
			if ( $get_token_value ) {
				// Lets make sure it is fresh.
				update_option( 'wtai_api_token', '' );
				update_option( 'wtai_api_token_time', '' );
				update_option( 'wtai_api_token_last_checked', '' );

				// Reset user tokens for current site only.
				wtai_reset_user_tokens( true ); // Lets reset all current user tokens so they can generate a new one once installation is done.

				$is_token_expired = wtai_is_token_expired( true );

				if ( $is_token_expired ) {
					// A replacement connection token requires the domains to be registered again with the fresh user API token.
					wtai_delete_user_meta( get_current_user_id(), 'wtai_domains_registered' );
				} else {
					wtai_reset_user_preferences( 'setup' ); // Lets reset all user preferences so they can start fresh.
				}

				$region = isset( $_GET['region'] ) ? sanitize_text_field( wp_unslash( $_GET['region'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				if ( $region ) {
					update_option( 'wtai_api_base_url', $region );

					$this->api_base_url = $region;
				}

				// Lets get a new token.
				$token = $this->get_connect_token_api( $get_token_value );
			} else {
				$token = '';
			}

			if ( $token ) {
				define( 'WTAI_DOING_INSTALLATION', true );

				// Record deactivation statistics.
				if ( ! $is_token_expired ) {
					do_action( 'wtai_record_installation_statistics', 'Linked webshop', 0 );
				}

				$previous_url_id = wtai_get_site_uid();
				update_option( 'wtai_site_uid', '' );
				wtai_update_site_uid( $token );
				$url_id = wtai_get_site_uid();
				if ( $url_id && ( $previous_url_id !== $url_id || $previous_token !== $get_token_value ) ) {
					// First-time setup authorizes the WordPress administrator who linked the webshop.
					if ( ! $previous_url_id && ! get_option( 'wtai_auto_transfer_user' ) && wtai_current_user_can( 'manage_options' ) ) {
						update_option( 'wtai_auto_transfer_user', get_current_user_id() );
					}

					update_option(
						'wtai_pending_rest_connection',
						array(
							'url_id'    => $url_id,
							'key_id'    => 0,
							'attempted' => false,
						),
						false
					);
					if ( $previous_url_id !== $url_id ) {
						delete_option( 'wtai_sync_initiated' );
					}
				}
				$this->copy_missing_language_country_mappings_from_connected_subsites();

				$token_old = get_option( 'wtai_api_token_old', '' );

				if ( $token_old !== $get_token_value && ! $is_token_expired ) {
					// Reset last activity records for product and category.
					wtai_reset_product_activity_meta();
					wtai_reset_category_activity_meta();
				}

				update_option( 'wtai_api_token_old', '' );
				update_option( 'wtai_api_token', $get_token_value );
				update_option( 'wtai_api_token_time', strtotime( '+364 Days' ) );
				update_option( 'wtai_api_token_last_checked', strtotime( current_time( 'mysql' ) ) );
				update_option( 'wtai_api_token_expired', '0' );

				$retry_attempted = get_option( 'wtai_api_token_retry_attempted', '0' );

				update_option( 'wtai_api_token_retry_attempted_old', $retry_attempted );
				update_option( 'wtai_api_token_retry_attempted', '0' );

				do_action( 'wtai_default_generate_text_filters' );

				$installation_step = intval( get_option( 'wtai_installation_step', 1 ) );

				if ( 1 === $installation_step ) {
					$seo_lists        = apply_filters( 'wtai_seo_plugin_list_filters', $seo_lists );
					$seo_status       = isset( $seo_lists['status'] ) ? $seo_lists['status'] : '';
					$seo_list_results = isset( $seo_lists['results'] ) ? $seo_lists['results'] : array();

					if ( 'one_active' === $seo_status && $seo_list_results ) {
						// Get active SEO plugin.
						$active_seo_plugin = '';
						foreach ( $seo_list_results as $seo_id => $seo_data ) {
							if ( 'active' === $seo_data['status'] ) {
								$active_seo_plugin = $seo_id;
								break;
							}
						}

						if ( $active_seo_plugin ) {
							update_option( 'wtai_installation_step', 5 );
							update_option( 'wtai_installation_source', $active_seo_plugin );

							// Lets update the cron ping time.
							wtai_send_cron_ping_time_to_api();
						} else {
							update_option( 'wtai_installation_step', 2 );
						}
					} else {
						update_option( 'wtai_installation_step', 2 );
					}
				}
			}

			// Redirect back to wta.
			wp_safe_redirect( admin_url( 'admin.php?page=write-text-ai' ) );
			exit;
		}
	}

	/**
	 * Copy missing country mappings from connected subdirectory multisite stores.
	 *
	 * The main site is considered first, followed by connected sibling sites.
	 * Existing mappings on the newly connected site are never overwritten.
	 *
	 * @return void
	 */
	private function copy_missing_language_country_mappings_from_connected_subsites() {
		if ( ! is_multisite() || ( defined( 'SUBDOMAIN_INSTALL' ) && SUBDOMAIN_INSTALL ) || get_current_blog_id() === (int) get_main_site_id() || '' === (string) wtai_get_site_uid() ) {
			return;
		}

		$target_languages = $this->get_current_site_language_country_keys();
		if ( empty( $target_languages ) ) {
			return;
		}

		$missing_languages = array_diff_key( $target_languages, $this->get_current_site_language_country_mappings() );
		if ( empty( $missing_languages ) ) {
			return;
		}

		$main_site_id = (int) get_main_site_id();
		$sites        = get_sites(
			array(
				'network_id' => get_current_network_id(),
			)
		);

		usort(
			$sites,
			static function ( $left, $right ) use ( $main_site_id ) {
				if ( $main_site_id === (int) $left->blog_id ) {
					return -1;
				}

				if ( $main_site_id === (int) $right->blog_id ) {
					return 1;
				}

				return (int) $left->blog_id - (int) $right->blog_id;
			}
		);

		$source_mappings = array();
		foreach ( $sites as $site ) {
			if ( get_current_blog_id() === (int) $site->blog_id ) {
				continue;
			}

			switch_to_blog( $site->blog_id );

			try {
				if ( '' === (string) wtai_get_site_uid() ) {
					continue;
				}

				foreach ( $this->get_current_site_language_country_mappings() as $language => $country ) {
					if ( isset( $missing_languages[ $language ] ) && ! isset( $source_mappings[ $language ] ) ) {
						$source_mappings[ $language ] = $country;
					}
				}
			} finally {
				restore_current_blog();
			}
		}

		foreach ( $source_mappings as $language => $country ) {
			wtai_set_country_per_language( $target_languages[ $language ], $country );
		}
	}

	/**
	 * Get active languages on the current site keyed by normalized locale.
	 *
	 * @return array
	 */
	private function get_current_site_language_country_keys() {
		$languages = array();

		foreach ( wtai_get_available_languages( false ) as $language ) {
			$normalized_language = $this->normalize_language_country_locale( $language );
			if ( '' !== $normalized_language ) {
				$languages[ $normalized_language ] = $language;
			}
		}

		return $languages;
	}

	/**
	 * Get saved language-country mappings on the current site by normalized locale.
	 *
	 * @return array
	 */
	private function get_current_site_language_country_mappings() {
		$mappings = array();

		foreach ( wtai_get_country_per_language() as $mapping ) {
			if ( ! is_array( $mapping ) || empty( $mapping['lang'] ) || empty( $mapping['country'] ) ) {
				continue;
			}

			$language = $this->normalize_language_country_locale( $mapping['lang'] );
			$country  = strtoupper( sanitize_text_field( $mapping['country'] ) );

			if ( '' !== $language && preg_match( '/^[A-Z]{2}$/', $country ) ) {
				$mappings[ $language ] = $country;
			}
		}

		return $mappings;
	}

	/**
	 * Normalize a language locale for cross-site country mapping comparisons.
	 *
	 * @param string $language Language locale.
	 * @return string
	 */
	private function normalize_language_country_locale( $language ) {
		$language = str_replace( '_', '-', sanitize_text_field( $language ) );
		$parts    = array_values( array_filter( explode( '-', $language ), 'strlen' ) );

		if ( empty( $parts ) ) {
			return '';
		}

		$parts[0] = strtolower( $parts[0] );
		if ( isset( $parts[1] ) ) {
			$parts[1] = strtoupper( $parts[1] );
		}

		return implode( '-', $parts );
	}

	/**
	 * Get the filter endpoint.
	 *
	 * @param string $endpoints Endpoint types.
	 */
	public function get_filter_endpoint( $endpoints ) {
		$endpoints = array( 'Tones', 'Styles', 'Audiences', 'FormalLanguages', 'FormalLanguageSupport', 'disallowedCombinations' );
		return $endpoints;
	}

	/**
	 * Get the metakey to apikey mapping.
	 *
	 * @param string $meta_key Meta key to check.
	 * @param string $record_type Record type.
	 */
	public function get_metakey_to_apikey( $meta_key, $record_type = 'product' ) {
		if ( 'category' === strtolower( $record_type ) ) {
			if ( 'page_title' === $meta_key ) {
				$meta_key = 'category_page_title';
			}
			if ( 'page_description' === $meta_key ) {
				$meta_key = 'category_page_description';
			}
			if ( 'open_graph' === $meta_key ) {
				$meta_key = 'category_open_graph';
			}
		}

		$parsed_key = '';
		switch ( $meta_key ) {
			case 'page_title':
				$parsed_key = 'page title';
				break;
			case 'category_page_title':
				$parsed_key = 'category page title';
				break;
			case 'page_description':
				$parsed_key = 'page description';
				break;
			case 'category_page_description':
				$parsed_key = 'category page description';
				break;
			case 'product_excerpt':
				$parsed_key = 'excerpt';
				break;
			case 'product_description':
				$parsed_key = 'product description';
				break;
			case 'category_description':
				$parsed_key = 'category description';
				break;
			case 'long_product_description':
				$parsed_key = 'long description';
				break;
			case 'long':
				$parsed_key = 'long description';
				break;
			case 'short':
				$parsed_key = 'short description';
				break;
			case 'open_graph':
				$parsed_key = 'open graph text';
				break;
			case 'category_open_graph':
				$parsed_key = 'category open graph text';
				break;
			case 'page title':
				$parsed_key = 'page_title';
				break;
			case 'category page title':
				$parsed_key = 'page_title';
				break;
			case 'page description':
				$parsed_key = 'page_description';
				break;
			case 'category page description':
				$parsed_key = 'page_description';
				break;
			case 'excerpt':
				$parsed_key = 'product_excerpt';
				break;
			case 'product description':
				$parsed_key = 'product_description';
				break;
			case 'long description':
				$parsed_key = 'long_product_description';
				break;
			case 'open graph text':
				$parsed_key = 'open_graph';
				break;
			case 'category open graph text':
				$parsed_key = 'open_graph';
				break;
			case 'category description':
				$parsed_key = 'category_description';
				break;
			case 'not_generated':
				$parsed_key = '';
				break;
			case 'generated':
				$parsed_key = 'Generated';
				break;
			case 'transfered':
			case 'transferred':
				$parsed_key = 'Transferred';
				break;
			case 'edited':
				$parsed_key = 'Edited';
				break;
			case 'reviewed':
				$parsed_key = 'Reviewed';
				break;
			case 'for_transferring':
				$parsed_key = 'ForTransferring';
				break;
			default:
				$parsed_key = $meta_key;
				break;
		}

		return $parsed_key;
	}

	/**
	 * Validate etag token.
	 *
	 * @param string $force_reset Force reset.
	 * @param bool   $force_check Force check.
	 */
	public function validate_etag_token( $force_reset = '', $force_check = false ) {
		global $pagenow;

		$check_etag = false;
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( is_user_logged_in() &&
			( ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) // phpcs:ignore WordPress.Security.NonceVerification
			|| ( isset( $pagenow ) && 'plugins.php' === $pagenow ) ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
			$check_etag = true;
		}

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( $is_ajax && isset( $_REQUEST['action'] ) && 'wtai_check_api_status' === $_REQUEST['action'] ) {
			$check_etag = true;
		}

		if ( $force_check ) {
			$check_etag = true;
		}

		if ( ! $check_etag ) {
			return;
		}

		$token = $this->get_web_token();

		if ( ! $token ) {
			update_option( 'wtai_force_version_update', '' );
			update_option( 'wtai_latest_version_outdated', '' );
			update_option( 'wtai_latest_version_available', '' );
			update_option( 'wtai_latest_version_message', '' );

			return;
		}

		$content = apply_filters( 'wtai_get_etag', array(), true, '', 'function: validate_etag_token' );

		if ( 200 === intval( $content['http_header'] ) ) {
			$content['result'] = json_decode( $content['result'], true );

			// Check if plugin version is outdated.
			$response_headers = $content['headers'];

			$wtai_version = wtai_get_version();
			$wtai_version = str_replace( '-dev', '', $wtai_version );

			if ( isset( $response_headers['writetextai-latestversion'] ) ) {
				if ( isset( $response_headers['writetextai-latestversion'][0] )
					&& version_compare( $response_headers['writetextai-latestversion'][0], $wtai_version, '>' ) ) {
					$latest_plugin_version = isset( $response_headers['writetextai-pluginversionmessage'] ) ? $response_headers['writetextai-pluginversionmessage'][0] : '';

					update_option( 'wtai_force_version_update', '' );
					update_option( 'wtai_latest_version_outdated', '1' );
					update_option( 'wtai_latest_version_available', $response_headers['writetextai-latestversion'][0] );
					update_option( 'wtai_latest_version_message', $latest_plugin_version );
				} else {
					update_option( 'wtai_force_version_update', '' );
					update_option( 'wtai_latest_version_outdated', '' );
					update_option( 'wtai_latest_version_available', '' );
					update_option( 'wtai_latest_version_message', '' );
				}
			} else {
				update_option( 'wtai_force_version_update', '' );
				update_option( 'wtai_latest_version_outdated', '' );
				update_option( 'wtai_latest_version_available', '' );
				update_option( 'wtai_latest_version_message', '' );
			}
		} elseif ( 400 === intval( $content['http_header'] ) ) {
			$result = json_decode( $content['result'], true );

			update_option( 'wtai_force_version_update', '1' );
			update_option( 'wtai_latest_version_outdated', '1' );
			update_option( 'wtai_latest_version_available', '' );
			update_option( 'wtai_latest_version_message', $result['error'] ?? '' );
		} else {
			update_option( 'wtai_force_version_update', '' );
			update_option( 'wtai_latest_version_outdated', '' );
			update_option( 'wtai_latest_version_available', '' );
			update_option( 'wtai_latest_version_message', '' );
		}
	}

	/**
	 * Get generate text filters
	 *
	 * @param array  $results Results.
	 * @param string $type    Type.
	 * @param string $force   Force.
	 */
	public function get_generate_text_filters( $results = array(), $type = 'Tones', $force = false ) {
		$allow_filters          = apply_filters( 'wtai_filter_endpoint', array() );
		$api_type               = ( $type && in_array( $type, $allow_filters, true ) ) ? $type : 'Tones';
		$get_var_type           = strtolower( $api_type );
		$processed_text_filters = false;

		global $global_style_and_tones;

		$token = $this->get_web_token();

		if ( ! $token ) {
			return ( $global_style_and_tones && isset( $global_style_and_tones[ $api_type ] ) ) ? $global_style_and_tones[ $api_type ] : array();
		}

		if ( ! isset( $global_style_and_tones[ $api_type ] ) || $force ) {
			if ( ! is_array( $global_style_and_tones ) ) {
				$global_style_and_tones = array();
			}

			$language = apply_filters( 'wtai_language_code', wtai_get_site_language() );

			$get_tsa_type               = $get_var_type . '_' . $language;
			$option_ref_value           = get_option( 'wtai_filters_' . $get_tsa_type . '_etag', '' );
			$option_ref_value_last_date = get_option( 'wtai_filters_' . $get_tsa_type . '_global_settings_last_date_checked', '' );
			$current_time               = strtotime( current_time( 'mysql' ) );

			$refresh = false;
			if ( ! $option_ref_value_last_date ) {
				$refresh = true;
			} else {
				$refresh_time_diff = $current_time - $option_ref_value_last_date;
				$diff_minutes      = $refresh_time_diff / 60;

				if ( $diff_minutes >= 30 ) {
					$refresh = true; // Recheck this every 30 minutes.
				}
			}

			// phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( $_GET['wtaForceEtagRefresh'] ) && '1' === $_GET['wtaForceEtagRefresh'] ) {
				$refresh = true;
			}

			$fetch_fresh_values = false; // If match, status is 304, if not status is 200.

			if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
				$fetch_fresh_values = true;
				$refresh            = true;
			}

			if ( ! $option_ref_value || $force || $refresh ) {

				if ( $force || $refresh ) {
					$fetch_fresh_values = true;
				}

				$etag_content = apply_filters( 'wtai_get_etag', array(), false, '"' . $option_ref_value . '"', 'function: get_generate_text_filters > ' . $api_type );

				$etag_result                 = json_decode( $etag_content['result'], true );
				$etag_credit_key_with_quotes = '"' . $option_ref_value . '"';
				$etag_key                    = strtolower( $api_type );

				if ( 'disallowedcombinations' === $etag_key ) {
					$etag_key = 'disallowedCombinations';
				}

				if ( 'formallanguages' === $etag_key ) {
					$etag_key = 'formalLanguages';
				}

				if ( 'formallanguagesupport' === $etag_key ) {
					$etag_key = 'formalLanguageSupport';
				}

				// Check if etag is changed.
				if ( isset( $etag_result[ $etag_key ] ) && $etag_result[ $etag_key ] !== $etag_credit_key_with_quotes ) {
					$fetch_fresh_values = true;
				} else {
					$fetch_fresh_values = false;
				}

				if ( 304 === intval( $etag_content['http_header'] ) ) {
					$fetch_fresh_values = false;
				}

				if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
					$fetch_fresh_values = true;
				}

				if ( defined( 'WTAI_SET_API_DEFAULTS' ) && WTAI_SET_API_DEFAULTS ) {
					$fetch_fresh_values = true;
				}

				if ( ! $fetch_fresh_values ) {
					// Lets do nothing since nothing has changed since our last api fetch.
					$processed_text_filters = false;

					$results = get_option( 'wtai_filters_' . $get_tsa_type . '_value', array() );
				} else {
					$additional_url_params = '';

					if ( 'FormalLanguages' === $api_type ) {
						$formal_language = wtai_get_language_code();
						$formal_language = str_replace( '_', '-', $formal_language );

						$formal_language_array = explode( '-', $formal_language );
						$formal_language_only  = $formal_language_array[0];

						$additional_url_params = '?language=' . $formal_language_only;
					}

					$settings = array(
						'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/' . $api_type . $additional_url_params,
					);

					$headers = array(
						'Cache-Control'   => 'no-cache',
						'Authorization'   => 'Bearer ' . $token,
						'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
					);

					$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

					$is_doing_installation = ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) || ( defined( 'WTAI_SET_API_DEFAULTS' ) && WTAI_SET_API_DEFAULTS );

					if ( 200 === intval( $content['http_header'] ) ) {
						$content['result']   = json_decode( $content['result'], true );
						$api_content_results = $content['result'];

						if ( 'disallowedCombinations' === $api_type ) {
							$results[] = $api_content_results[0];
						} else {
							$default_values = array();
							foreach ( $api_content_results as $api_content_result ) {
								switch ( $api_type ) {
									case 'FormalLanguages':
										$value_name = $api_content_result;
										unset( $value_name['id'] );
										$results[ $api_content_result['id'] ] = $value_name;
										break;
									case 'FormalLanguageSupport':
										$value_name = $api_content_result;
										$results[]  = $value_name;
										break;
									default:
										$results[ $api_content_result['id'] ] = $api_content_result['name'];

										if ( 'Tones' === $api_type || 'Styles' === $api_type || 'Audiences' === $api_type ) {
											if ( $api_content_result['default'] ) {
												$default_values[] = $api_content_result['id'];
											}
										}

										break;
								}
							}

							if ( $default_values && ( ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) || ( defined( 'WTAI_SET_API_DEFAULTS' ) && WTAI_SET_API_DEFAULTS ) ) ) {
								$results[ $api_type . '_defaults' ] = $default_values;
							}
						}
					}

					if ( isset( $content['headers']['etag'][0] ) ) {
						if ( ! $is_doing_installation ) {
							unset( $results[ $api_type . '_defaults' ] ); // Unset the temp default values.
						}

						$content['headers']['etag'][0] = str_replace( '"', '', $content['headers']['etag'][0] );
						update_option( 'wtai_filters_' . $get_tsa_type . '_value', $results );
						update_option( 'wtai_filters_' . $get_tsa_type . '_etag', $content['headers']['etag'][0] );
					}
				}

				update_option( 'wtai_filters_' . $get_tsa_type . '_global_settings_last_date_checked', strtotime( current_time( 'mysql' ) ) );
			} else {
				$results = get_option( 'wtai_filters_' . $get_tsa_type . '_value', array() );
			}

			$global_style_and_tones[ $api_type ] = $results;
		}

		return $global_style_and_tones[ $api_type ];
	}

	/**
	 * Get global rule fields.
	 *
	 * @param array $results Results.
	 */
	public function get_global_rule_fields( $results = array() ) {
		global $global_rule_fields;

		$token = $this->get_web_token();
		if ( ! $token ) {
			return $global_rule_fields;
		}

		$check_etag_initial = false;
		if ( ! is_array( $global_rule_fields ) ) {
			$check_etag_initial = true;
		}

		$current_time = strtotime( current_time( 'mysql' ) );

		$refresh_rules_checking = false;

		if ( $check_etag_initial ) {
			$check_etag = false;

			$etag_value = get_option( 'wtai_filters_rules_etag', '' );

			if ( '' !== $etag_value ) {
				$etag_last_checked = get_option( 'wtai_filters_rules_last_date_checked', 0 );
				$etag_last_checked = intval( $etag_last_checked );

				$etag_key_with_quotes = '"' . $etag_value . '"';
				$etag_key             = 'rules';

				$diff_minutes = $current_time - $etag_last_checked;
				$diff_minutes = $diff_minutes / 60;

				if ( $diff_minutes >= 30 ) {
					$check_etag = true; // Recheck this every 30 minutes.
				}

				// Check etag every 30 minutes.
				if ( $check_etag ) {
					$etag_content = apply_filters( 'wtai_get_etag', array(), false, '"' . $etag_value . '"', 'function: get_global_rule_fields' );

					$etag_result = json_decode( $etag_content['result'], true );

					// Check if etag is changed.
					if ( 304 === intval( $etag_content['http_header'] ) ) {
						$refresh_rules_checking = false;
					} elseif ( isset( $etag_result[ $etag_key ] ) && $etag_result[ $etag_key ] !== $etag_key_with_quotes ) {
							$refresh_rules_checking = true;
					} else {
						$refresh_rules_checking = false;
					}
				}
			} else {
				$refresh_rules_checking = true;
			}
		}

		if ( $refresh_rules_checking ) {
			$global_rule_fields = array();
			$language           = apply_filters( 'wtai_language_code', wtai_get_site_language() );
			$get_tsa_type       = 'rules_' . $language;
			$option_ref_value   = get_option( 'wtai_filters_' . $get_tsa_type . '_etag', '' );

			if ( ! $option_ref_value ) {
				$settings = array(
					'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Rules',
				);

				$headers = array(
					'Cache-Control' => 'no-cache',
					'Authorization' => 'Bearer ' . $token,
				);

				$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

				if ( 200 === intval( $content['http_header'] ) ) {
					$content['result'] = json_decode( $content['result'], true );
					$results           = $content['result'];
				}

				if ( isset( $content['headers']['etag'][0] ) ) {
					$content['headers']['etag'][0] = str_replace( '"', '', $content['headers']['etag'][0] );

					update_option( 'wtai_filters_rules_value', $results );
					update_option( 'wtai_filters_rules_etag', $content['headers']['etag'][0] );
					update_option( 'wtai_filters_rules_last_date_checked', $current_time );
				}
			} else {
				$results = get_option( 'wtai_filters_rules_value', array() );
			}

			$global_rule_fields = $results;
		} else {
			$global_rule_fields = get_option( 'wtai_filters_rules_value', array() );
		}

		// Force to 7 for now while waiting for the API in version 2.0.
		if ( isset( $global_rule_fields['maxKeywords'] ) ) {
			$global_rule_fields['maxKeywords'] = WTAI_MAX_KEYWORD;
		}

		return $global_rule_fields;
	}

	/**
	 * Process default generate text filters.
	 */
	public function process_default_generate_text_filters() {
		$resave_opt = get_option( 'wtai_installation_style_and_tone_reset', '' );
		$token      = $this->get_web_token();
		if ( ! $resave_opt && $token ) {
			foreach ( array( 'Tones', 'Styles', 'Audiences' ) as $type ) {

				$settings = array(
					'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/' . $type,
				);
				$headers  = array(
					'Cache-Control'   => 'no-cache',
					'Authorization'   => 'Bearer ' . $token,
					'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
				);
				$content  = $this->get_data_via_api( array(), $settings, $headers, 'GET' );
				if ( 200 === intval( $content['http_header'] ) ) {
					$default_values      = ( 'Styles' === $type ) ? '' : array();
					$content['result']   = json_decode( $content['result'], true );
					$api_content_results = $content['result'];
					foreach ( $api_content_results as $api_content_result ) {
						if ( ! $api_content_result['default'] ) {
							continue;
						}
						if ( 'Styles' === $type ) {
							$default_values = $api_content_result['id'];
							break;
						} else {
							$default_values[] = $api_content_result['id'];
						}
					}
					update_option( 'wtai_installation_' . strtolower( $type ), $default_values );
				}
			}
			update_option( 'wtai_installation_style_and_tone_reset', '1' );
		}
	}

	/**
	 * Get product generated text from the API.
	 *
	 * @param array  $results    Results from the API.
	 * @param string $product_ids   Product IDs.
	 * @param array  $fields Fields to get from the API.
	 */
	public function get_generate_product_text( $results, $product_ids = null, $fields = array() ) {
		$locale_lang = apply_filters( 'wtai_language_code', wtai_get_site_language() );

		$language = apply_filters( 'wtai_language_code_by_product', $locale_lang, $product_ids );
		$language = str_replace( '_', '-', $language );

		if ( isset( $fields['force_language'] ) && $fields['force_language'] ) {
			$language = $fields['force_language'];
		}

		$curl_params        = array();
		$params['Type']     = 'Product';
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['recordId'] = $product_ids;

		if ( isset( $fields['historyCount'] ) && is_numeric( $fields['historyCount'] ) ) {
			$params['historyCount'] = $fields['historyCount'];
		}

		if ( isset( $fields['includeUpdateHistory'] ) && $fields['includeUpdateHistory'] ) {
			$params['includeUpdateHistory'] = 'true';
		}

		if ( isset( $fields['fields'] ) && ! empty( $fields['fields'] ) ) {
			$params['field'] = array_map(
				function ( $meta_key ) {
					return apply_filters( 'wtai_field_conversion', trim( $meta_key ), 'product' );
				},
				$fields['fields']
			);
			$params['field'] = implode( ',', $params['field'] );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate?' . http_build_query( $params ),
		);

		$web_token = $this->get_web_token();
		if ( ! $web_token && ! empty( $fields['return_error'] ) ) {
			return $this->text_token_error( 'generated_text' );
		}
		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $web_token,
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );
		if ( ! empty( $fields['return_error'] ) ) {
			$api_results = $this->retry_text_read_after_unauthorized( $api_results, $settings, $headers );
		}
		if ( 200 !== intval( $api_results['http_header'] ) && ! empty( $fields['return_error'] ) ) {
			return $this->text_read_error( $api_results, 'generated_text' );
		}

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );
			if ( ! empty( $fields['return_error'] ) && ( ! is_array( $api_results ) || ! isset( $api_results['records'] ) ) ) {
				return $this->text_read_error( array( 'http_header' => 502 ), 'generated_text' );
			}

			$reviews = array();

			if ( isset( $api_results['records'] ) && ! empty( $api_results['records'] ) ) {

				foreach ( $api_results['records'] as $stores ) {
					foreach ( $stores['stores'] as $store ) {

						$field                                    = apply_filters( 'wtai_field_conversion', $store['field'], 'product' );
						$store_text                               = ( isset( $fields['single_value'] ) && isset( $store['texts'] ) && isset( $store['texts'][0] ) ) ? array( $store['texts'][0] ) : $store['texts'];
						$results[ $stores['recordId'] ][ $field ] = $store_text;

						$reviews = array();
						if ( isset( $fields['single_value'] ) && isset( $store['reviews'][0] ) ) {
							$reviews = array( $store['reviews'][0] );

						} elseif ( $store['reviews'] ) {
							$reviews = $store['reviews'];
						}

						$results[ $stores['recordId'] ][ $field ]['reviews'] = $reviews;
					}
				}
			}
		}

		return $results;
	}

	/**
	 * Add generated text to the product.
	 *
	 * @param array $results    Results from the API.
	 * @param array $fields     Fields from the product.
	 */
	public function add_generate_product_text( $results = array(), $fields = array() ) {
		if ( ! empty( $results ) ) {
			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/text',
			);
			$headers  = array(
				'Cache-Control' => 'no-cache',
				'Host'          => $this->api_base_url,
				'Authorization' => 'Bearer ' . $this->get_web_token(),
				'Content-Type'  => 'application/json',
			);

			$publish  = isset( $fields['publish'] ) ? $fields['publish'] : false;
			$reviewed = isset( $fields['reviewed'] ) ? $fields['reviewed'] : false;

			$is_automatic = isset( $fields['is_automatic'] ) ? $fields['is_automatic'] : false;

			if ( isset( $fields['reviewed'] ) ) {
				unset( $fields['reviewed'] );
			}

			$review_extension_lang = wtai_get_review_extension_language();

			$extension_reviews_for_tagging = array();
			foreach ( $results as $product_id => $result ) {
				// Check if product has status of 'trash' or is deleted permanently. if so, just skip.
				if ( 'trash' === get_post_status( $product_id ) || false === get_post_status( $product_id ) ) {
					continue;
				}

				$language = isset( $fields['language'] ) ? str_replace( '_', '-', str_replace( '_formal', '', $fields['language'] ) ) : str_replace( '_', '-', apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) ) );

				$curl_params                = array();
				$curl_params['Type']        = 'Product';
				$curl_params['storeId']     = wtai_get_store_id();
				$curl_params['language']    = $language;
				$curl_params['recordId']    = (string) $product_id;
				$curl_params['browsertime'] = $fields['browsertime'];

				$curl_fields = array();
				foreach ( $result as $field => $result_value ) {
					$values = is_array( $result_value['output'] ) ? reset( $result_value['output'] ) : $result_value['output'];

					$field_publish = $publish;
					if ( isset( $result_value['publish'] ) ) {
						$field_publish = $result_value['publish'];
					}

					$pre_curl_values = array(
						'textId'   => $result_value['textId'],
						'field'    => apply_filters( 'wtai_field_conversion', $field, 'product' ),
						'value'    => $values,
						'publish'  => $field_publish,
						'platform' => WTAI_GENERATE_TEXT_PLATFORM,
						'reviewed' => $reviewed,
					);

					if ( $publish ) {
						unset( $pre_curl_values['reviewed'] );
					}

					if ( $is_automatic ) {
						$pre_curl_values['isAutomatic'] = $is_automatic;
					}

					$curl_fields[] = $pre_curl_values;
				}

				if ( $publish ) {
					$extension_reviews_for_tagging[] = array(
						'product_id' => $product_id,
						'fields'     => array_keys( $result ),
					);
				}

				$curl_params['fields'] = $curl_fields;

				$meta_post_date = ( $publish ) ? 'transfer' : 'generate';

				if ( isset( $fields['reviewed'] ) && $fields['reviewed'] ) {
					$meta_post_date = 'reviewed';
				}

				// Added browser.
				$browser_offset = isset( $fields['browsertime'] ) ? ( sanitize_text_field( wp_unslash( $fields['browsertime'] ) ) * -1 ) * 60 : 0;
				$time           = strtotime( current_time( 'mysql' ) );

				if ( 'generate' !== $meta_post_date ) {
					update_post_meta( $product_id, 'wtai_' . $meta_post_date . '_date', $time );
				}

				$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );
			}
		}
		return $results;
	}

	/**
	 * Get web token callback.
	 *
	 * @param string $web_token Web token.
	 */
	public function get_web_token_callback( $web_token = '' ) {
		if ( wtai_current_user_can( 'manage_options' ) ) {
			$web_token = $this->get_web_token();
		} elseif ( defined( 'WTAI_DOING_WP_CRON' ) && WTAI_DOING_WP_CRON ) {
			$web_token = $this->get_admin_web_token();
		} elseif ( defined( 'WTAI_DOING_REST_API' ) && WTAI_DOING_REST_API ) {
			$web_token = $this->get_admin_web_token();
		}

		return $web_token;
	}

	/**
	 * Force refresh user token.
	 *
	 * @param string $web_token Web token.
	 */
	public function force_refresh_user_token( $web_token = '' ) {
		$current_user_id = get_current_user_id();

		if ( ! $current_user_id ) {
			return $web_token;
		}

		$token_meta_key_name = $this->get_user_token_meta_name();

		update_user_meta( $current_user_id, $token_meta_key_name, '' );
		update_user_meta( $current_user_id, $token_meta_key_name . '_time', '' );

		// Clear caches related to the token.
		wp_cache_flush_group( 'wtai_api_token' );
		wp_cache_flush_group( 'wtai_api_etag' );
		wp_cache_flush_group( 'wtai_account_credit_details' );

		$web_token = $this->get_web_token( '' );

		return $web_token;
	}

	/**
	 * Get user token meta name.
	 */
	public function get_user_token_meta_name() {
		$meta_key = wtai_get_user_token_meta_name();

		return $meta_key;
	}

	/**
	 * Check cached delegated token scopes. Claims are used only to invalidate cache;
	 * the API remains responsible for validating the token and current access.
	 *
	 * @param string $token Cached delegated token.
	 * @return bool Whether all required content scopes are present.
	 */
	private function has_required_text_scopes( $token ) {
		$payload = $this->get_access_token_claims( $token );
		if ( ! isset( $payload['scope'] ) ) {
			return false;
		}
		$scopes = is_array( $payload['scope'] ) ? $payload['scope'] : preg_split( '/\s+/', $payload['scope'] );
		// CreditRead is needed by credit lookups, but a token with the two content
		// read scopes can still transfer saved text during a staged rollout.
		return ! array_diff( array( 'Text', 'Web', 'GenerateRead', 'ImageRead' ), $scopes );
	}

	/**
	 * Read JWT claims for local scope checks. The API authenticates the token.
	 *
	 * @param string $token Access token.
	 * @return array Public claims.
	 */
	private function get_access_token_claims( $token ) {
		$parts = explode( '.', (string) $token );
		if ( ! isset( $parts[1] ) ) {
			return array();
		}

		$payload = json_decode( base64_decode( strtr( $parts[1], '-_', '+/' ), true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- JWT payloads use base64url.
		return is_array( $payload ) ? $payload : array();
	}

	/**
	 * Clear both token caches for the selected WordPress user.
	 *
	 * @param int $user_id WordPress user ID.
	 */
	private function clear_cached_web_token( $user_id ) {
		$meta_key = $this->get_user_token_meta_name();
		delete_user_meta( $user_id, $meta_key );
		delete_user_meta( $user_id, $meta_key . '_time' );
		foreach ( array( 'wtai_api_token_', 'wtai_api_admin_token_' ) as $prefix ) {
			wp_cache_delete( $prefix . $user_id, 'wtai_api_token' );
			wp_cache_delete( $prefix . $user_id . '_time', 'wtai_api_token' );
		}
	}

	/**
	 * Return a safe error without forwarding upstream response bodies or credentials.
	 *
	 * @param array  $response Upstream response metadata.
	 * @param string $content_resource Content resource identifier.
	 * @return WP_Error Safe content-read error.
	 */
	private function text_read_error( $response, $content_resource ) {
		$status = isset( $response['http_header'] ) ? intval( $response['http_header'] ) : 0;
		$code   = in_array( $status, array( 401, 403 ), true ) ? 'authorization_denied' : 'upstream_unavailable';
		return new WP_Error(
			'wtai_' . $code,
			__( 'Unable to read generated content from WriteText.ai.', 'writetext-ai' ),
			array(
				'status'   => $status,
				'resource' => $content_resource,
			)
		);
	}

	/**
	 * Report failed delegated token issuance before calling a Text read endpoint.
	 *
	 * @param string $content_resource Content resource identifier.
	 * @return WP_Error Safe token error.
	 */
	private function text_token_error( $content_resource ) {
		return new WP_Error(
			'wtai_token_unavailable',
			__( 'Unable to obtain a WriteText.ai token for generated content.', 'writetext-ai' ),
			array(
				'status'   => 401,
				'resource' => $content_resource,
			)
		);
	}

	/**
	 * Retry one idempotent read after an expired delegated token.
	 *
	 * @param array $response Upstream response.
	 * @param array $settings Request settings.
	 * @param array $headers Request headers.
	 * @return array Read response.
	 */
	private function retry_text_read_after_unauthorized( $response, $settings, $headers ) {
		if ( 401 !== intval( $response['http_header'] ) ) {
			return $response;
		}
		$token = $this->get_web_token( true );
		if ( ! $token ) {
			return $response;
		}
		$headers['Authorization'] = 'Bearer ' . $token;
		return $this->get_data_via_api( array(), $settings, $headers, 'GET' );
	}

	/**
	 * Get web token.
	 *
	 * @param bool $force_refresh Whether cached tokens must be invalidated.
	 * @return string|void Delegated token, or no token when unavailable.
	 */
	private function get_web_token( $force_refresh = false ) {
		if ( ( defined( 'WTAI_DOING_WP_CRON' ) && WTAI_DOING_WP_CRON ) || ( defined( 'WTAI_DOING_REST_API' ) && WTAI_DOING_REST_API ) ) {
			return $this->get_admin_web_token( $force_refresh );
		}

		global $current_user;

		$current_user_id = get_current_user_id();

		if ( ! $current_user_id ) {
			return;
		}

		$token_meta_key_name = $this->get_user_token_meta_name();
		if ( $force_refresh ) {
			$this->clear_cached_web_token( $current_user_id );
		}

		// Expire in 59 minutes.
		$cache_expires_in = 59 * 60;

		// Serve from cache if available.
		$token_to_use = wp_cache_get( 'wtai_api_token_' . $current_user_id, 'wtai_api_token' );
		if ( $token_to_use ) {
			// Lets double check if the token is expired.
			$api_token_expires_in = wp_cache_get( 'wtai_api_token_' . $current_user_id . '_time', 'wtai_api_token' );
			$api_token_expires_in = intval( $api_token_expires_in );

			if ( 0 === $api_token_expires_in ) {
				$api_token_expires_in = get_user_meta( $current_user_id, $token_meta_key_name . '_time', true );

				// Set time to refresh token in the cache as well.
				wp_cache_set( 'wtai_api_token_' . $current_user_id . '_time', $api_token_expires_in, 'wtai_api_token', $cache_expires_in );
			}

			// Lets check if the token is expired by checking if the expires in time is less than the current time, if yes then set the token to empty so we can get a fresh token.
			if ( ( $api_token_expires_in && $api_token_expires_in < strtotime( current_time( 'mysql' ) ) ) || ! $this->has_required_text_scopes( $token_to_use ) ) {
				$token_to_use = '';
				$this->clear_cached_web_token( $current_user_id );
			}

			if ( '' === $token_to_use ) {
				wp_cache_delete( 'wtai_api_token_' . $current_user_id, 'wtai_api_token' );
				wp_cache_delete( 'wtai_api_token_' . $current_user_id . '_time', 'wtai_api_token' );
			} else {
				return $token_to_use;
			}
		}

		// Check if domains are registered.
		$is_domains_registered = wtai_get_user_meta( $current_user_id, 'wtai_domains_registered', true );
		$is_domains_registered = intval( $is_domains_registered );

		$wtai_api_token = get_user_meta( $current_user_id, $token_meta_key_name, true );

		$token_to_use = '';

		if ( $wtai_api_token && 0 !== $is_domains_registered ) {
			$time = get_user_meta( $current_user_id, $token_meta_key_name . '_time', true );

			if ( $time && $time > strtotime( current_time( 'mysql' ) ) && $this->has_required_text_scopes( $wtai_api_token ) ) {
				$token_to_use = $wtai_api_token;
			} elseif ( $wtai_api_token ) {
				$this->clear_cached_web_token( $current_user_id );
			}
		}

		if ( '' === $token_to_use ) {
			$wtai_connect_token = $this->get_connect_token();

			if ( $wtai_connect_token ) {
				$settings = array();
				if ( isset( $current_user->data->user_email ) ) {
					// Add first name and last name in web token request.
					$first_name = get_user_meta( $current_user_id, 'first_name', true );
					$last_name  = get_user_meta( $current_user_id, 'last_name', true );

					$addtl_token_params = '';
					if ( $first_name ) {
						$addtl_token_params .= '&firstName=' . rawurlencode( $first_name );
					}
					if ( $last_name ) {
						$addtl_token_params .= '&lastName=' . rawurlencode( $last_name );
					}

					$addtl_token_params .= '&adminUrl=' . rawurlencode( admin_url() );
					$addtl_token_params .= '&storeId=' . rawurlencode( wtai_get_store_id() );

					$settings = array(
						'remote_url' => 'https://' . $this->api_base_url . '/web/token?email=' . rawurlencode( sanitize_email( $current_user->data->user_email ) ) . $addtl_token_params,
					);
				}
				$headers = array(
					'Cache-Control' => 'no-cache',
					'Authorization' => 'Bearer ' . $wtai_connect_token,
				);

				if ( $settings ) {
					$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

					if ( 200 === intval( $content['http_header'] ) ) {
						$token_meta_key_name = $this->get_user_token_meta_name();

						$content['result'] = json_decode( $content['result'], true );
						if ( empty( $content['result']['access_token'] ) || ! $this->has_required_text_scopes( $content['result']['access_token'] ) ) {
							return '';
						}

						$api_token_expires_in = strtotime( current_time( 'mysql' ) ) + $content['result']['expires_in'];

						update_user_meta( $current_user_id, $token_meta_key_name, $content['result']['access_token'] );
						update_user_meta( $current_user_id, $token_meta_key_name . '_time', $api_token_expires_in );

						// Register site domains.
						apply_filters( 'wtai_register_site_domains', array(), array(), $content['result']['access_token'] );

						$token_to_use = $content['result']['access_token'];

						// Set time to refresh token in the cache as well.
						wp_cache_set( 'wtai_api_token_' . $current_user_id . '_time', $api_token_expires_in, 'wtai_api_token', $cache_expires_in );
					}
				}
			}
		}

		if ( '' !== $token_to_use ) {
			wp_cache_set( 'wtai_api_token_' . $current_user_id, $token_to_use, 'wtai_api_token', $cache_expires_in );
		}

		return $token_to_use;
	}

	/**
	 * Get connect token.
	 */
	private function get_connect_token() {
		if ( $this->verify_site_token() ) {
			$wtai_api_token = get_option( 'wtai_api_token', '' );

			return $this->get_connect_token_api( $wtai_api_token );
		}
		return '';
	}

	/**
	 * Get connect token API.
	 *
	 * @param bool $user_api_token  User API Token.
	 */
	private function get_connect_token_api( $user_api_token ) {
		$curl_params = array(
			'grant_type'    => 'refresh_token',
			'client_id'     => 'WriteTextAI.Plugin',
			'refresh_token' => $user_api_token,
		);
		$curl_params = http_build_query( $curl_params );
		$settings    = array(
			'remote_url' => 'https://' . WTAI_AUTH_HOST . '/connect/token',
			'host_url'   => WTAI_AUTH_HOST,
		);
		$headers     = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $settings['host_url'],
			'Content-Type'  => 'application/x-www-form-urlencoded',
		);

		$content = $this->get_data_via_api( $curl_params, $settings, $headers );

		if ( 200 === intval( $content['http_header'] ) ) {
			$content['result'] = json_decode( $content['result'], true );

			return $content['result']['access_token'];
		}
		return '';
	}

	/**
	 * Check connect token API.
	 *
	 * @param string $access_token Access token.
	 * @param string $user_api_token User API token.
	 */
	public function check_connect_token_api( $access_token, $user_api_token ) {
		$current_time = strtotime( current_time( 'mysql' ) );

		$do_delay_check    = false;
		$time_last_checked = get_option( 'wtai_api_token_last_checked', '' );
		if ( $time_last_checked && $do_delay_check ) {
			$refresh_time_diff = $current_time - $time_last_checked;
			$diff_minutes      = $refresh_time_diff / 60;

			if ( $diff_minutes <= 60 ) {
				return true;
			}
		}

		$curl_params = array(
			'grant_type'    => 'refresh_token',
			'client_id'     => 'WriteTextAI.Plugin',
			'refresh_token' => $user_api_token,
		);
		$curl_params = http_build_query( $curl_params );

		$settings = array(
			'remote_url' => 'https://' . WTAI_AUTH_HOST . '/connect/token',
			'host_url'   => WTAI_AUTH_HOST,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $settings['host_url'],
			'Content-Type'  => 'application/x-www-form-urlencoded',
		);

		$content = $this->get_data_via_api( $curl_params, $settings, $headers );

		update_option( 'wtai_api_token_last_checked', strtotime( current_time( 'mysql' ) ) );

		if ( 200 === intval( $content['http_header'] ) ) {
			$content['result'] = json_decode( $content['result'], true );
			if ( ! is_array( $content['result'] ) || empty( $content['result']['access_token'] ) ) {
				return '';
			}

			if ( ! empty( $content['result']['refresh_token'] ) ) {
				update_option( 'wtai_api_token', $content['result']['refresh_token'] );
			}

			return $content['result']['access_token'];
		}

		return '';
	}

	/**
	 * Validate if etag token expired.
	 *
	 * @param bool $is_expired  Is expired.
	 */
	public function validate_etag_token_expired( $is_expired = false ) {
		if ( '' === $this->get_web_token() ) {
			return $is_expired;
		}

		$content = apply_filters( 'wtai_get_etag', array(), true, '', 'function: validate_etag_token_expired' );

		$is_expired = false;
		if ( 401 === intval( $content['http_header'] ) ) {
			$is_expired = true;

			remove_filter( 'wtai_validate_etag_token_expired', array( $this, 'validate_etag_token_expired' ) );
		}

		return $is_expired;
	}

	/**
	 * Verify site token.
	 */
	private function verify_site_token() {
		$wtai_api_token = get_option( 'wtai_api_token', '' );

		if ( $wtai_api_token ) {
			$time = get_option( 'wtai_api_token_time', '' );

			if ( ! $time ) {
				return true; // Lets return true if time not set so we can get a new refresh token.
			}

			if ( $time && $time > strtotime( 'now' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Call API data filter.
	 *
	 * @param array  $results       API Results.
	 * @param array  $curl_params   Parameters to pass to the API.
	 * @param array  $settings      Settings for the API.
	 * @param array  $headers       Headers for the API.
	 * @param string $method        Method for the API.
	 * @param string $notes         Notes for the API.
	 */
	public function get_data_via_api_filter( $results = array(), $curl_params = '', $settings = array(), $headers = array(), $method = 'POST', $notes = '' ) {
		$results = $this->get_data_via_api( $curl_params, $settings, $headers, $method, $notes );

		return $results;
	}

	/**
	 * Fetch generation settings, including the current platform service alert.
	 *
	 * @return array
	 */
	private function request_generation_credits() {
		$token = $this->get_web_token();
		if ( ! $token ) {
			return array();
		}

		$settings = array( 'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Credits' );
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $token,
		);
		$response = $this->get_data_via_api( array(), $settings, $headers, 'GET' );
		if ( 200 !== intval( $response['http_header'] ) ) {
			return array();
		}

		$credits = json_decode( $response['result'], true );
		return is_array( $credits ) ? $credits : array();
	}

	/**
	 * Reuse the account alert loaded on admin_init. Product managers without
	 * account access can still read the service alert in generation settings.
	 *
	 * @return array Active message and Unix expiry (zero for no expiry), or an empty array.
	 */
	public function get_service_alert() {
		$credits = defined( 'WTAI_CREDIT_ACCOUNT_DETAILS' ) ? WTAI_CREDIT_ACCOUNT_DETAILS : array();
		if ( empty( $credits['api_response'] ) ) {
			// The pricing cache can outlive an outage. Bound this fallback to one short request.
			$previous_deadline = $this->api_request_deadline;
			try {
				$deadline                   = microtime( true ) + 2;
				$this->api_request_deadline = $previous_deadline ? min( $previous_deadline, $deadline ) : $deadline;
				$credits                    = $this->request_generation_credits();
			} finally {
				$this->api_request_deadline = $previous_deadline;
			}
		}

		$alert = $credits['alert'] ?? null;
		if ( ! is_array( $alert ) || ! is_string( $alert['text'] ?? null ) || '' === trim( wp_strip_all_tags( $alert['text'] ) ) ) {
			return array();
		}

		$end     = $alert['dateEnd'] ?? '';
		$expires = 0;
		if ( '' !== $end ) {
			$expires = is_string( $end ) ? strtotime( $end ) : false;
			if ( false === $expires || $expires <= time() ) {
				return array();
			}
		}

		return array(
			'text'    => $alert['text'],
			'expires' => $expires,
		);
	}

	/**
	 * Get credits count.
	 *
	 * @param array $credits Credits.
	 * @return array $credits Credits.
	 */
	public function get_credits_count( $credits = array() ) {
		$current_time = strtotime( current_time( 'mysql' ) );

		$etag_credit_key          = get_option( 'wtai_etag_credit_key', '' );
		$etag_credit_key_lasttime = get_option( 'wtai_etag_credit_key_lasttime', '' );
		$credits_count_array      = get_option( 'wtai_credits_count', array() );

		// Lets check if etag has refreshed.
		$do_etag_refresh = false;
		if ( $etag_credit_key ) {
			if ( ! $etag_credit_key_lasttime ) {
				$do_etag_refresh = true;
			} else {
				$refresh_time_diff = $current_time - $etag_credit_key_lasttime;
				$diff_minutes      = $refresh_time_diff / 60;

				if ( $diff_minutes >= 30 ) {
					$etag_content = apply_filters( 'wtai_get_etag', array(), false, '"' . $etag_credit_key . '"', 'function: get_credits_count 1' );

					if ( 304 === intval( $etag_content['http_header'] ) ) {
						$do_etag_refresh = false;
					} else {
						$etag_result                 = json_decode( $etag_content['result'], true );
						$etag_credit_key_with_quotes = '"' . $etag_credit_key . '"';

						// Check if etag is changed.
						if ( isset( $etag_result['credits'] ) && $etag_result['credits'] !== $etag_credit_key_with_quotes ) {
							$do_etag_refresh = true;
						} else {
							$do_etag_refresh = false;
						}
					}
				}
			}
		} else {
			$do_etag_refresh = true;
		}

		if ( ! $credits_count_array ) {
			$do_etag_refresh = true;
		}

		if ( $do_etag_refresh ) {
			$content = apply_filters( 'wtai_get_etag', array(), false, '', 'function: get_credits_count 2' );

			$credits = array();
			if ( 200 === intval( $content['http_header'] ) ) {
				$result = json_decode( $content['result'], true );

				$credits_key = $result['credits'];

				if ( $credits_key ) {
					$credits_key = str_replace( '"', '', $credits_key );

					update_option( 'wtai_etag_credit_key', $credits_key );
					update_option( 'wtai_etag_credit_key_lasttime', strtotime( current_time( 'mysql' ) ) );

					$credits = $this->request_generation_credits();
					if ( $credits ) {
						update_option( 'wtai_credits_count', $credits );
					}
				}
			}
		} else {
			$credits = $credits_count_array;
		}

		if ( $credits && isset( $credits['generation'] ) ) {
			$generation_parsed = array();
			foreach ( $credits['generation'] as $key => $val ) {
				$internal_key = '';
				if ( 'page title' === $key ) {
					$internal_key = 'page_title';
				} elseif ( 'page description' === $key ) {
					$internal_key = 'page_description';
				} elseif ( 'product description' === $key ) {
					$internal_key = 'product_description';
				} elseif ( 'excerpt' === $key ) {
					$internal_key = 'product_excerpt';
				} elseif ( 'open graph text' === $key ) {
					$internal_key = 'open_graph';
				}

				if ( $internal_key ) {
					$generation_parsed[ $internal_key ] = $val;
				}
			}

			$generation_tier_parsed = array();
			foreach ( $credits['generationTier'] as $key => $val ) {
				$internal_key = '';
				if ( 'page title' === $key ) {
					$internal_key = 'page_title';
				} elseif ( 'page description' === $key ) {
					$internal_key = 'page_description';
				} elseif ( 'product description' === $key ) {
					$internal_key = 'product_description';
				} elseif ( 'excerpt' === $key ) {
					$internal_key = 'product_excerpt';
				} elseif ( 'open graph text' === $key ) {
					$internal_key = 'open_graph';
				}

				if ( $internal_key ) {
					$generation_tier_parsed[ $internal_key ] = $val;
				}
			}

			$credits['generationParsed']     = $generation_parsed;
			$credits['generationTierParsed'] = $generation_tier_parsed;
		}

		return $credits;
	}

	/**
	 * Get closest api region.
	 *
	 * @return string $fastest_region Faster region.
	 */
	public function get_api_region() {
		$settings = array(
			'remote_url' => 'https://' . WTAI_API_HOST . '/web/Regions',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
		);

		$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		$fastest_region          = '';
		$region_ping_times_array = array();
		if ( 200 === intval( $content['http_header'] ) ) {
			$regions = json_decode( $content['result'], true );

			if ( $regions ) {
				foreach ( $regions as $region ) {
					$settings_ping = array(
						'remote_url' => 'https://' . $region . '/text/Ping',
					);

					$headers_ping = array(
						'Cache-Control' => 'no-cache',
					);

					$content_ping = $this->get_data_via_api( array(), $settings_ping, $headers_ping, 'GET' );

					if ( 200 === intval( $content_ping['http_header'] ) ) {
						$region_ping_time = $content_ping['execution_time'];

						$region_ping_times_array[ $region ] = $region_ping_time;
					}
				}

				asort( $region_ping_times_array );

				$region_ping_times_keys_array = array_keys( $region_ping_times_array );

				$fastest_region = $region_ping_times_keys_array[0];
			}
		}

		return $fastest_region;
	}

	/**
	 * Get available credits from API
	 *
	 * @param array $result Result.
	 */
	public function get_available_credits( $result = array() ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Credit',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
		);
		$content  = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		if ( 200 === intval( $content['http_header'] ) ) {
			$content = json_decode( $content['result'], true );

			return $content;
		}

		return array();
	}

	/**
	 * Check if there is enough credit to use
	 *
	 * @param int $credit_to_use Credit to use.
	 *
	 * @return array $output Output.
	 */
	public function is_available_credit( $credit_to_use = 0 ) {
		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Credit/isAvailable/' . $credit_to_use,
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $this->get_web_token(),
		);
		$content  = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		$is_available = 0;
		$message      = 'Insufficient credits.'; // Internal message for insufficient credits.
		if ( 200 === intval( $content['http_header'] ) ) {
			$is_available = 1;
			$message      = '';
		} else {
			$content = json_decode( $content['result'], true );
			$message = $content['error'];
		}

		$output = array(
			'is_available' => $is_available,
			'message'      => $message,
		);

		return $output;
	}

	/**
	 * Check premium account.
	 */
	public function check_premium_account() {
		global $pagenow;

		$referrer = wp_get_referer();

		$check_account_details = false;
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( is_user_logged_in() &&
			( ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) ) || // phpcs:ignore WordPress.Security.NonceVerification
			( $referrer && ( ( false !== strpos( $referrer, 'write-text-ai' ) || false !== strpos( $referrer, 'write-text-ai-settings' ) ) ) ) ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
			$check_account_details = true;
		}

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		$allowed_ajax_actions = array(
			'wtai_product_data',
			'wtai_single_product_data_text',
			'wtai_show_popup_banners',
			'wtai_generate_text',
			'wtai_category_data',
			'wtai_single_category_data_text',
			'generate_category_text',
			'wtai_get_async_modals',
			'wtai_get_async_modals_category',
			'show_v2_popup_banner',
			'wtai_close_v2_popup_banner',
		);

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( $is_ajax && isset( $_REQUEST['action'] ) && ! in_array( $_REQUEST['action'], $allowed_ajax_actions, true ) ) {
			$check_account_details = false;
		}

		if ( ! $check_account_details ) {
			return;
		}

		$api_request_data = '';
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) ) {
			$api_request_data .= ' Page: ' . sanitize_text_field( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_REQUEST['action'] ) ) {
			$api_request_data .= ' Action: ' . sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}

		$account_credit_details = wtai_get_account_credit_details( false, 'check_premium_account > ' . $api_request_data );

		$is_premium = isset( $account_credit_details['is_premium'] ) ? $account_credit_details['is_premium'] : false;

		define( 'WTAI_PREMIUM', $is_premium );
		define( 'WTAI_CREDIT_ACCOUNT_DETAILS', $account_credit_details );
	}

	/**
	 * Send main image to API.
	 *
	 * @param array  $results  Results from the API.
	 * @param int    $record_id Product ID.
	 * @param int    $attachment_id Attachment ID.
	 * @param int    $browsertime   Browser Time.
	 * @param bool   $overwrite   Overwrite parameter.
	 * @param string $type   Type of the product.
	 */
	public function save_product_image_to_api( $results = array(), $record_id = 0, $attachment_id = 0, $browsertime = 0, $overwrite = false, $type = 'product' ) {
		if ( ! $record_id || ! $attachment_id ) {
			return array();
		}

		$image_url = wp_get_attachment_url( $attachment_id );

		if ( 'category' === $type ) {
			$language = apply_filters( 'wtai_language_code', get_locale() );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $record_id ) );
		}

		$language = str_replace( '_', '-', $language );

		$curl_params                = array();
		$curl_params['storeId']     = wtai_get_store_id();
		$curl_params['ipAddress']   = $this->get_client_ip();
		$curl_params['browsertime'] = intval( $browsertime );
		$curl_params['imageId']     = strval( $attachment_id );

		$skip_url_param = false;
		if ( false !== strpos( $curl_params['storeId'], '.test' ) ) {
			$skip_url_param = true;
		}

		if ( wtai_is_image_publicly_available( $image_url ) === true && ! $skip_url_param ) {
			$curl_params['url'] = $image_url;
		} else {
			$attachment_file = get_attached_file( $attachment_id );

			if ( ! $attachment_file ) {
				return array();
			}

			// Read the file content.
			$image_data = file_get_contents( $attachment_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

			// Convert to base64.
			$image_data_formatted = '';
			if ( $image_data ) {
				$image_base64 = base64_encode( $image_data ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

				// Get file extension. If it is an avif file, then set the mime type to image/avif.
				$image_extension = pathinfo( $attachment_file, PATHINFO_EXTENSION );
				if ( 'avif' === $image_extension ) {
					$image_mime_type = 'image/avif';
				} else {
					$image_mime_type = mime_content_type( $attachment_file );
				}

				$image_data_formatted = 'data:' . $image_mime_type . ';base64,' . $image_base64;
			}

			if ( $image_data_formatted ) {
				$curl_params['imageData'] = $image_data_formatted;
			}
		}

		if ( $overwrite ) {
			$curl_params['overwrite'] = true;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image',
		);

		$headers = array(
			'Cache-Control'   => 'no-cache',
			'Host'            => $this->api_base_url,
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Content-Type'    => 'application/json',
			'Accept-Language' => str_replace( '_', '-', str_replace( '_formal', '', $language ) ),
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );

			$results = $api_results;
		} else {
			$api_results = json_decode( $api_results['result'], true );
			if ( isset( $api_results['error'] ) ) {
				$results['error'] = $api_results['error'];
			}
		}

		return $results;
	}

	/**
	 * Get image data from API.
	 *
	 * @param array  $results  Results from the API.
	 * @param int    $record_ids Record IDS.
	 * @param int    $attachment_id Attachment ID.
	 * @param bool   $include_history   Include history.
	 * @param string $type   Type.
	 */
	public function get_product_image_from_api( $results = array(), $record_ids = array(), $attachment_id = 0, $include_history = false, $type = 'product' ) {
		if ( ! $attachment_id ) {
			return array();
		}

		if ( 'category' === $type ) {
			$language = apply_filters( 'wtai_language_code', get_locale() );
		} else {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $record_ids );
		}

		$language = str_replace( '_', '-', $language );

		$params             = array();
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['imageId']  = $attachment_id;

		if ( $include_history ) {
			$params['includeUpdateHistory'] = $include_history;
		}

		$settings    = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image?' . http_build_query( $params ),
		);
		$headers     = array(
			'Cache-Control'   => 'no-cache',
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Accept-Language' => $language,
		);
		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );
		}

		return $results;
	}

	/**
	 * Get alt texts for product images.
	 *
	 * @param array $results  Results from the API.
	 * @param int   $product_id Product ID.
	 * @param int   $image_id Image id.
	 * @param bool  $include_history Include history.
	 */
	public function get_alt_text_for_image( $results = array(), $product_id = 0, $image_id = 0, $include_history = false ) {
		if ( ! $product_id || ! $image_id ) {
			return array();
		}

		$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
		$language = str_replace( '_', '-', $language );

		$image_id = strval( $image_id );

		$params             = array();
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['imageId']  = $image_id;

		if ( $include_history ) {
			$params['includeUpdateHistory'] = 'true';
		}

		$settings    = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image?' . http_build_query( $params ),
		);
		$headers     = array(
			'Cache-Control'   => 'no-cache',
			'Authorization'   => 'Bearer ' . $this->get_web_token(),
			'Accept-Language' => $language,
		);
		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );
		}

		return $results;
	}

	/**
	 * Get alt texts for product images.
	 *
	 * @param array $results  Results from the API.
	 * @param int   $product_id Product ID.
	 * @param array $image_ids Array of image attachment ids.
	 * @param bool  $include_history Include history.
	 * @param bool  $return_error Whether read failures should return WP_Error.
	 */
	public function get_alt_text_for_images( $results = array(), $product_id = 0, $image_ids = array(), $include_history = false, $return_error = false ) {
		if ( ! $image_ids ) {
			$image_ids = wtai_get_product_image( $product_id );
		}

		if ( ! $image_ids ) {
			return array();
		}

		$image_ids = array_map( 'strval', $image_ids );

		$language = '';
		if ( $product_id ) {
			$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ) );
		} else {
			$language = apply_filters( 'get_language_locale', wtai_get_site_language() );
		}

		$language = str_replace( '_', '-', $language );

		$params             = array();
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['images']   = $image_ids;

		if ( $include_history ) {
			$params['includeUpdateHistory'] = 'true';
		}

		$settings  = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/List?' . http_build_query( $params ),
		);
		$web_token = $this->get_web_token();
		if ( ! $web_token && $return_error ) {
			return $this->text_token_error( 'image_alt_text' );
		}
		$headers     = array(
			'Cache-Control'   => 'no-cache',
			'Authorization'   => 'Bearer ' . $web_token,
			'Accept-Language' => $language,
		);
		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'GET' );
		if ( $return_error ) {
			$api_results = $this->retry_text_read_after_unauthorized( $api_results, $settings, $headers );
		}
		if ( 200 !== intval( $api_results['http_header'] ) && $return_error ) {
			return $this->text_read_error( $api_results, 'image_alt_text' );
		}

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );
			if ( $return_error && ( ! is_array( $results ) || ! isset( $results['images'] ) ) ) {
				return $this->text_read_error( array( 'http_header' => 502 ), 'image_alt_text' );
			}

			if ( is_array( $results ) && isset( $results['images'] ) ) {
				$results_image = $results['images'];

				$results = array();
				foreach ( $results_image as $key => $result ) {
					$image_id = $result['imageId'];

					$results[ $image_id ] = $result;
				}
			}
		}

		return $results;
	}

	/**
	 * Save alt data to API.
	 *
	 * @param array $results  Results from the API.
	 * @param array $payload  Payload.
	 */
	public function save_alt_text_for_image_batch_api( $results = array(), $payload = array() ) {
		if ( ! $payload ) {
			return $results;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/altText/batch',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'images' => $payload,
		);

		$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );

		return $results;
	}

	/**
	 * Record statistics.
	 *
	 * @param string $action  Action.
	 * @param int    $count  Count.
	 */
	public function record_installation_statistics( $action = '', $count = 0 ) {
		$settings = array(
			'remote_url' => 'https://' . WTAI_API_HOST . '/web/Statistics',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Content-Type'  => 'application/json',
		);

		$curl_params             = array();
		$curl_params['action']   = $action;
		$curl_params['domain']   = str_replace( array( 'http://', 'https://' ), '', get_site_url() );
		$curl_params['platform'] = 'WordPress';
		$curl_params['count']    = $count;

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers );

		return $api_results;
	}

	/**
	 * Get deactivation survey questions from the platform.
	 *
	 * @param array $results Results.
	 * @return array
	 */
	public function get_deactivation_questions( $results = array() ) {
		if ( empty( $this->api_base_url ) ) {
			return array(
				'success' => false,
				'message' => __( 'The API base URL is not configured.', 'writetext-ai' ),
			);
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/Plugins/Deactivate/questions',
		);

		$headers     = $this->get_deactivation_survey_headers();
		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET', 'function: get_deactivation_questions' );

		if ( 200 !== intval( $api_results['http_header'] ) ) {
			return array(
				'success' => false,
				'message' => $this->get_deactivation_survey_error_message( $api_results, __( 'We could not load the deactivation survey.', 'writetext-ai' ) ),
			);
		}

		$question_items = json_decode( $api_results['result'], true );
		if ( ! is_array( $question_items ) ) {
			return array(
				'success' => false,
				'message' => __( 'The deactivation survey response was invalid.', 'writetext-ai' ),
			);
		}

		$results = array();
		foreach ( $question_items as $question_item ) {
			$normalized_question = $this->normalize_deactivation_question( $question_item );

			if ( ! empty( $normalized_question['key'] ) ) {
				$results[] = $normalized_question;
			}
		}

		return array(
			'success'   => true,
			'questions' => $results,
		);
	}

	/**
	 * Submit deactivation survey answers to the platform.
	 *
	 * @param array $results Results.
	 * @param array $choices Submitted choices.
	 * @return array
	 */
	public function submit_deactivation_survey( $results = array(), $choices = array() ) {
		if ( empty( $this->api_base_url ) ) {
			return array(
				'success' => false,
				'message' => __( 'The API base URL is not configured.', 'writetext-ai' ),
			);
		}

		$current_user = wp_get_current_user();
		$email        = isset( $current_user->user_email ) ? sanitize_email( $current_user->user_email ) : '';

		if ( '' === $email ) {
			return array(
				'success' => false,
				'message' => __( 'The current user email is unavailable.', 'writetext-ai' ),
			);
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/Plugins/Deactivate',
		);

		$headers     = $this->get_deactivation_survey_headers();
		$curl_params = array(
			'email'   => $email,
			'choices' => $this->normalize_deactivation_choices( $choices ),
		);
		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST', 'function: submit_deactivation_survey' );

		if ( in_array( intval( $api_results['http_header'] ), array( 200, 204 ), true ) ) {
			return array(
				'success' => true,
			);
		}

		return array(
			'success' => false,
			'message' => $this->get_deactivation_survey_error_message( $api_results, __( 'We could not submit the deactivation survey.', 'writetext-ai' ) ),
		);
	}

	/**
	 * Build deactivation survey request headers.
	 *
	 * @return array
	 */
	private function get_deactivation_survey_headers() {
		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json',
		);

		$web_token = $this->get_web_token();
		if ( '' !== $web_token ) {
			$headers['Authorization'] = 'Bearer ' . $web_token;
		}

		return $headers;
	}

	/**
	 * Normalize a deactivation survey question from the API.
	 *
	 * @param mixed $question_item Raw question item.
	 * @return array
	 */
	private function normalize_deactivation_question( $question_item ) {
		if ( ! is_array( $question_item ) ) {
			return array();
		}

		$question = array(
			'key'      => isset( $question_item['key'] ) ? sanitize_text_field( $question_item['key'] ) : '',
			'text'     => isset( $question_item['text'] ) ? sanitize_text_field( $question_item['text'] ) : '',
			'type'     => isset( $question_item['type'] ) ? sanitize_text_field( $question_item['type'] ) : '',
			'hidden'   => ! empty( $question_item['hidden'] ),
			'required' => ! empty( $question_item['required'] ),
			'options'  => array(),
		);

		if ( isset( $question_item['visibleWhen'] ) && is_array( $question_item['visibleWhen'] ) ) {
			$question['visibleWhen'] = array(
				'questionKey' => isset( $question_item['visibleWhen']['questionKey'] ) ? sanitize_text_field( $question_item['visibleWhen']['questionKey'] ) : '',
				'choices'     => array(),
			);

			if ( ! empty( $question_item['visibleWhen']['choices'] ) && is_array( $question_item['visibleWhen']['choices'] ) ) {
				foreach ( $question_item['visibleWhen']['choices'] as $choice_key ) {
					$choice_key = sanitize_text_field( $choice_key );

					if ( '' !== $choice_key ) {
						$question['visibleWhen']['choices'][] = $choice_key;
					}
				}
			}
		}

		if ( ! empty( $question_item['options'] ) && is_array( $question_item['options'] ) ) {
			foreach ( $question_item['options'] as $option_item ) {
				if ( ! is_array( $option_item ) ) {
					continue;
				}

				$option_key  = isset( $option_item['key'] ) ? sanitize_text_field( $option_item['key'] ) : '';
				$option_text = isset( $option_item['text'] ) ? sanitize_text_field( $option_item['text'] ) : '';

				if ( '' === $option_key ) {
					continue;
				}

				$question['options'][] = array(
					'key'  => $option_key,
					'text' => $option_text,
				);
			}
		}

		return $question;
	}

	/**
	 * Normalize deactivation survey choices from AJAX input.
	 *
	 * @param mixed $choices Submitted choices.
	 * @return array
	 */
	private function normalize_deactivation_choices( $choices ) {
		if ( ! is_array( $choices ) ) {
			return array();
		}

		$normalized_choices = array();

		foreach ( $choices as $choice_item ) {
			if ( ! is_array( $choice_item ) ) {
				continue;
			}

			$choice_key = isset( $choice_item['key'] ) ? sanitize_text_field( $choice_item['key'] ) : '';
			if ( '' === $choice_key ) {
				continue;
			}

			$choice_values = array();
			if ( ! empty( $choice_item['choices'] ) && is_array( $choice_item['choices'] ) ) {
				foreach ( $choice_item['choices'] as $choice_value ) {
					$choice_value = sanitize_text_field( $choice_value );

					if ( '' !== $choice_value ) {
						$choice_values[] = $choice_value;
					}
				}
			}

			if ( empty( $choice_values ) ) {
				continue;
			}

			$normalized_choices[] = array(
				'key'     => $choice_key,
				'choices' => array_values( array_unique( $choice_values ) ),
			);
		}

		return $normalized_choices;
	}

	/**
	 * Extract a readable error message from a deactivation survey API response.
	 *
	 * @param array  $api_results API response wrapper.
	 * @param string $default_message Default message.
	 * @return string
	 */
	private function get_deactivation_survey_error_message( $api_results, $default_message ) {
		$result_body = isset( $api_results['result'] ) ? $api_results['result'] : '';
		$parsed_body = json_decode( $result_body, true );

		if ( is_array( $parsed_body ) ) {
			$message_keys = array( 'message', 'error', 'Error', 'title', 'detail' );

			foreach ( $message_keys as $message_key ) {
				if ( ! empty( $parsed_body[ $message_key ] ) && is_string( $parsed_body[ $message_key ] ) ) {
					return sanitize_text_field( $parsed_body[ $message_key ] );
				}
			}
		}

		if ( is_string( $result_body ) && '' !== trim( $result_body ) ) {
			return sanitize_text_field( $result_body );
		}

		return $default_message;
	}

	/**
	 * Whether bulk keyword analysis or full automation should always fetch images.
	 *
	 * @param string $bulk_generate_type       Bulk generate type identifier.
	 * @param bool   $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool   $has_keyword_optimization Keyword optimization is enabled.
	 * @return bool
	 */
	private static function should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) {
		if ( in_array( $bulk_generate_type, array( 'bulk_keyword_analysis', 'bulk_full_automation' ), true ) ) {
			return true;
		}

		if ( $is_bulk_ko_only ) {
			return true;
		}

		if ( $has_keyword_optimization && ! $is_bulk_ko_only ) {
			return true;
		}

		return false;
	}

	/**
	 * Whether a selected field has a non-empty template assigned.
	 *
	 * @param array  $template_ids      Template IDs keyed by field type.
	 * @param array  $fields_to_process Selected fields to generate.
	 * @param string $field_key         Field key to check.
	 * @return bool
	 */
	private static function bulk_field_has_assigned_template( $template_ids, $fields_to_process, $field_key ) {
		if ( ! is_array( $fields_to_process ) || ! in_array( $field_key, $fields_to_process, true ) ) {
			return false;
		}

		if ( ! isset( $template_ids[ $field_key ] ) ) {
			return false;
		}

		$template_id = $template_ids[ $field_key ];

		return '' !== (string) $template_id && '0' !== (string) $template_id;
	}

	/**
	 * Whether category bulk generation should request images from the API.
	 *
	 * @param array $fields                   Generation field values.
	 * @param array $template_ids             Template IDs keyed by field type.
	 * @param array $fields_to_process        Selected fields to generate.
	 * @param bool  $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool  $has_keyword_optimization Keyword optimization is enabled.
	 * @return bool
	 */
	private function should_fetch_images_for_category_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization ) {
		$bulk_generate_type = isset( $fields['bulkGenerateType'] ) ? $fields['bulkGenerateType'] : '';

		if ( self::should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) ) {
			return true;
		}

		if ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
			return true;
		}

		return self::bulk_field_has_assigned_template( $template_ids, $fields_to_process, 'category_description' );
	}

	/**
	 * Whether product bulk generation should request images from the API.
	 *
	 * @param array  $fields                   Generation field values.
	 * @param array  $template_ids             Template IDs keyed by field type.
	 * @param array  $fields_to_process        Selected fields to generate.
	 * @param bool   $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool   $has_keyword_optimization Keyword optimization is enabled.
	 * @param string $bulk_generate_type       Bulk generate type identifier.
	 * @return bool
	 */
	public static function should_fetch_images_for_product_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization, $bulk_generate_type = '' ) {
		if ( self::should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) ) {
			return true;
		}

		if ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
			return true;
		}

		if ( ! empty( $fields['has_alt_text_selected'] ) ) {
			return true;
		}

		if ( isset( $fields['attr_fields'] ) && '' !== $fields['attr_fields'] ) {
			$attr_fields = explode( ',', $fields['attr_fields'] );
			if ( in_array( 'alt_text', $attr_fields, true ) ) {
				return true;
			}
		}

		if ( self::bulk_field_has_assigned_template( $template_ids, $fields_to_process, 'product_description' ) ) {
			return true;
		}

		return self::bulk_field_has_assigned_template( $template_ids, $fields_to_process, 'product_excerpt' );
	}

	/**
	 * Whether any of the given fields has a template with image analysis enabled.
	 *
	 * @param array $template_ids      Template IDs keyed by field type.
	 * @param array $fields_to_process Selected fields to generate.
	 * @param array $field_keys        Field keys to check.
	 * @return bool
	 */
	private static function bulk_field_has_template_with_image_analysis( $template_ids, $fields_to_process, $field_keys ) {
		foreach ( $field_keys as $field_key ) {
			if ( ! self::bulk_field_has_assigned_template( $template_ids, $fields_to_process, $field_key ) ) {
				continue;
			}

			$template_id = $template_ids[ $field_key ];

			if ( wtai_does_template_have_image( $template_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether product bulk generation has alt text selected.
	 *
	 * @param array $fields Generation field values.
	 * @return bool
	 */
	private static function product_bulk_has_alt_text_selected( $fields ) {
		if ( ! empty( $fields['has_alt_text_selected'] ) ) {
			return true;
		}

		if ( isset( $fields['attr_fields'] ) && '' !== $fields['attr_fields'] ) {
			$attr_fields = explode( ',', $fields['attr_fields'] );

			if ( in_array( 'alt_text', $attr_fields, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether product bulk generation should enable image analysis on the API.
	 *
	 * @param array  $fields                   Generation field values.
	 * @param array  $template_ids             Template IDs keyed by field type.
	 * @param array  $fields_to_process        Selected fields to generate.
	 * @param bool   $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool   $has_keyword_optimization Keyword optimization is enabled.
	 * @param string $bulk_generate_type       Bulk generate type identifier.
	 * @return bool
	 */
	public static function should_with_image_analysis_for_product_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization, $bulk_generate_type = '' ) {
		if ( '' === $bulk_generate_type && isset( $fields['bulkGenerateType'] ) ) {
			$bulk_generate_type = $fields['bulkGenerateType'];
		}

		if ( self::should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) ) {
			return true;
		}

		if ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
			return true;
		}

		if ( self::product_bulk_has_alt_text_selected( $fields ) ) {
			return true;
		}

		return self::bulk_field_has_template_with_image_analysis(
			$template_ids,
			$fields_to_process,
			array( 'product_description', 'product_excerpt' )
		);
	}

	/**
	 * Whether category bulk generation should enable image analysis on the API.
	 *
	 * @param array $fields                   Generation field values.
	 * @param array $template_ids             Template IDs keyed by field type.
	 * @param array $fields_to_process        Selected fields to generate.
	 * @param bool  $is_bulk_ko_only          Keyword-analysis-only bulk run.
	 * @param bool  $has_keyword_optimization Keyword optimization is enabled.
	 * @return bool
	 */
	private function should_with_image_analysis_for_category_bulk( $fields, $template_ids, $fields_to_process, $is_bulk_ko_only, $has_keyword_optimization ) {
		$bulk_generate_type = isset( $fields['bulkGenerateType'] ) ? $fields['bulkGenerateType'] : '';

		if ( self::should_always_fetch_images_for_bulk_flow( $bulk_generate_type, $is_bulk_ko_only, $has_keyword_optimization ) ) {
			return true;
		}

		if ( isset( $fields['includeFeaturedImage'] ) && $fields['includeFeaturedImage'] ) {
			return true;
		}

		return self::bulk_field_has_template_with_image_analysis(
			$template_ids,
			$fields_to_process,
			array( 'category_description' )
		);
	}

	/**
	 * Get category generated text from the API.
	 *
	 * @param array  $results    Results from the API.
	 * @param string $category_ids   Category IDs.
	 * @param array  $fields Fields to get from the API.
	 */
	public function get_generate_category_text( $results, $category_ids = null, $fields = array() ) {
		$locale_lang = apply_filters( 'wtai_language_code', wtai_get_site_language() );

		if ( is_array( $category_ids ) ) {
			$first_category_id = reset( $category_ids );
		} else {
			$first_category_id = $category_ids;
		}

		$language = apply_filters( 'wtai_language_code_by_category', $locale_lang, $first_category_id );
		$language = str_replace( '_', '-', $language );

		$curl_params        = array();
		$params['Type']     = 'Category';
		$params['storeID']  = wtai_get_store_id();
		$params['language'] = $language;
		$params['recordId'] = $category_ids;

		if ( isset( $fields['historyCount'] ) && is_numeric( $fields['historyCount'] ) ) {
			$params['historyCount'] = $fields['historyCount'];
		}

		if ( isset( $fields['includeUpdateHistory'] ) && $fields['includeUpdateHistory'] ) {
			$params['includeUpdateHistory'] = 'true';
		}

		if ( isset( $fields['fields'] ) && ! empty( $fields['fields'] ) ) {
			$params['field'] = array_map(
				function ( $meta_key ) {
					return apply_filters( 'wtai_field_conversion', trim( $meta_key ), 'category' );
				},
				$fields['fields']
			);
			$params['field'] = implode( ',', $params['field'] );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate?' . http_build_query( $params ),
		);

		$web_token = $this->get_web_token();
		if ( ! $web_token && ! empty( $fields['return_error'] ) ) {
			return $this->text_token_error( 'generated_text' );
		}
		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $web_token,
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( '', $settings, $headers, 'GET' );
		if ( ! empty( $fields['return_error'] ) ) {
			$api_results = $this->retry_text_read_after_unauthorized( $api_results, $settings, $headers );
		}
		if ( 200 !== intval( $api_results['http_header'] ) && ! empty( $fields['return_error'] ) ) {
			return $this->text_read_error( $api_results, 'generated_text' );
		}

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results = json_decode( $api_results['result'], true );
			if ( ! empty( $fields['return_error'] ) && ( ! is_array( $api_results ) || ! isset( $api_results['records'] ) ) ) {
				return $this->text_read_error( array( 'http_header' => 502 ), 'generated_text' );
			}

			$reviews = array();

			if ( isset( $api_results['records'] ) && ! empty( $api_results['records'] ) ) {

				foreach ( $api_results['records'] as $stores ) {
					foreach ( $stores['stores'] as $store ) {

						$field                                    = apply_filters( 'wtai_field_conversion', $store['field'], 'category' );
						$store_text                               = ( isset( $fields['single_value'] ) ) ? array( $store['texts'][0] ) : $store['texts'];
						$results[ $stores['recordId'] ][ $field ] = $store_text;

						$reviews = array();
						if ( isset( $fields['single_value'] ) && isset( $store['reviews'][0] ) ) {
							$reviews = array( $store['reviews'][0] );

						} elseif ( $store['reviews'] ) {
							$reviews = $store['reviews'];
						}

						$results[ $stores['recordId'] ][ $field ]['reviews'] = $reviews;
					}
				}
			}
		}

		return $results;
	}

	/**
	 * Save or transfer generated text to the API.
	 *
	 * @param array $results    Results from the API.
	 * @param array $fields     Fields from the category.
	 */
	public function add_generate_category_text( $results = array(), $fields = array() ) {
		if ( ! empty( $results ) ) {
			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/text',
			);
			$headers  = array(
				'Cache-Control' => 'no-cache',
				'Host'          => $this->api_base_url,
				'Authorization' => 'Bearer ' . $this->get_web_token(),
				'Content-Type'  => 'application/json',
			);

			$publish      = isset( $fields['publish'] ) ? $fields['publish'] : false;
			$reviewed     = isset( $fields['reviewed'] ) ? $fields['reviewed'] : false;
			$is_automatic = isset( $fields['is_automatic'] ) ? $fields['is_automatic'] : false;

			if ( isset( $fields['reviewed'] ) ) {
				unset( $fields['reviewed'] );
			}

			$language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
			$language = str_replace( '_', '-', $language );

			foreach ( $results as $category_id => $result ) {
				$language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $category_id );
				$language = str_replace( '_', '-', $language );

				$curl_params                = array();
				$curl_params['Type']        = 'Category';
				$curl_params['storeId']     = wtai_get_store_id();
				$curl_params['language']    = $language;
				$curl_params['recordId']    = (string) $category_id;
				$curl_params['browsertime'] = $fields['browsertime'];
				$curl_fields                = array();
				foreach ( $result as $field => $result_value ) {
					$values = is_array( $result_value['output'] ) ? reset( $result_value['output'] ) : $result_value['output'];

					$field_publish = $publish;
					if ( isset( $result_value['publish'] ) ) {
						$field_publish = $result_value['publish'];
					}

					$pre_curl_values = array(
						'textId'   => $result_value['textId'],
						'field'    => apply_filters( 'wtai_field_conversion', $field, 'category' ),
						'value'    => $values,
						'publish'  => $field_publish,
						'platform' => WTAI_GENERATE_TEXT_PLATFORM,
						'reviewed' => $reviewed,
					);

					if ( $publish ) {
						unset( $pre_curl_values['reviewed'] );
					}

					if ( $is_automatic ) {
						$pre_curl_values['isAutomatic'] = $is_automatic;
					}

					$curl_fields[] = $pre_curl_values;
				}

				$curl_params['fields'] = $curl_fields;

				$meta_post_date = ( $publish ) ? 'transfer' : 'generate';

				if ( isset( $fields['reviewed'] ) && $fields['reviewed'] ) {
					$meta_post_date = 'reviewed';
				}

				if ( 'generate' !== $meta_post_date ) {
					$time = strtotime( current_time( 'mysql' ) );
					update_term_meta( $category_id, 'wtai_' . $meta_post_date . '_date', $time );
				}

				$results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST' );
			}
		}

		return $results;
	}

	/**
	 * Check from the API if we should display the Free Premium badge or not.
	 *
	 * @param bool $display_freemium_badge Whether to display the Free Premium badge or not.
	 */
	public function check_freemium_badge_display( $display_freemium_badge = false ) {
		$display_freemium_badge = false;
		$free_premium_credits   = 0;

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/account/all?GetAccount=true',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'GET' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			$results = json_decode( $api_results['result'], true );

			if ( isset( $results['account'] ) && isset( $results['account']['company'] ) && isset( $results['account']['company']['eligibleForFreePremiumCredits'] ) && ( 'true' === $results['account']['company']['eligibleForFreePremiumCredits'] || 1 === intval( $results['account']['company']['eligibleForFreePremiumCredits'] ) ) ) {
				$display_freemium_badge = true;
			}

			if ( isset( $results['account'] ) && isset( $results['account']['company'] ) && isset( $results['account']['company']['eligibleForFreePremiumCredits'] ) && ( 'true' === $results['account']['company']['freePremiumCredits'] || intval( $results['account']['company']['freePremiumCredits'] ) > 0 ) ) {
				$free_premium_credits = $results['account']['company']['freePremiumCredits'];
			}
		}

		$freemium_data = array(
			'display_freemium_badge' => $display_freemium_badge,
			'free_premium_credits'   => $free_premium_credits,
		);

		return $freemium_data;
	}

	/**
	 * Get web token.
	 *
	 * @param bool $force_refresh Whether cached tokens must be invalidated.
	 * @return string|void Delegated token, or no token when unavailable.
	 */
	public function get_admin_web_token( $force_refresh = false ) {
		$current_user_id = 0;
		if ( defined( 'WTAI_DOING_WP_CRON' ) && WTAI_DOING_WP_CRON ) {
			if ( defined( 'WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID' ) && WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID ) {
				$current_user_id = WTAI_DOING_WP_CRON_BULK_TRANSFER_USER_ID;

				$admin_user  = get_user_by( 'ID', $current_user_id );
				$admin_email = $admin_user->user_email;
			} else {
				$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

				if ( $auto_transfer_user ) {
					$admin_user  = get_user_by( 'ID', $auto_transfer_user );
					$admin_email = $admin_user->user_email;
				} else {
					// Get WordPress admin email.
					$admin_email = get_option( 'admin_email' );

					$admin_user = get_user_by( 'email', $admin_email );
				}

				$current_user_id = $admin_user->ID;
			}
		} elseif ( defined( 'WTAI_DOING_REST_API' ) && WTAI_DOING_REST_API ) {
			if ( defined( 'WTAI_DOING_REST_API_USER_ID' ) && WTAI_DOING_REST_API_USER_ID ) {
				$current_user_id = WTAI_DOING_REST_API_USER_ID;

				$admin_user  = get_user_by( 'ID', $current_user_id );
				$admin_email = $admin_user->user_email;
			} else {
				$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

				if ( $auto_transfer_user ) {
					$admin_user  = get_user_by( 'ID', $auto_transfer_user );
					$admin_email = $admin_user->user_email;
				} else {
					// Get WordPress admin email.
					$admin_email = get_option( 'admin_email' );

					$admin_user = get_user_by( 'email', $admin_email );
				}

				$current_user_id = $admin_user->ID;
			}
		}

		if ( ! $current_user_id ) {
			return '';
		}
		if ( $force_refresh ) {
			$this->clear_cached_web_token( $current_user_id );
		}

		$token_meta_key_name = $this->get_user_token_meta_name();

		// Expire in 59 minutes.
		$cache_expires_in = 59 * 60;

		// Serve from cache if available.
		$token_to_use = wp_cache_get( 'wtai_api_admin_token_' . $current_user_id, 'wtai_api_token' );

		if ( $token_to_use ) {
			// Lets double check if the token is expired.
			$api_token_expires_in = wp_cache_get( 'wtai_api_admin_token_' . $current_user_id . '_time', 'wtai_api_token' );
			$api_token_expires_in = intval( $api_token_expires_in );

			if ( 0 === $api_token_expires_in ) {
				$api_token_expires_in = get_user_meta( $current_user_id, $token_meta_key_name . '_time', true );

				// Set time to refresh token in the cache as well.
				wp_cache_set( 'wtai_api_admin_token_' . $current_user_id . '_time', $api_token_expires_in, 'wtai_api_token', $cache_expires_in );
			}

			// Lets check if the token is expired by checking if the expires in time is less than the current time, if yes then set the token to empty so we can get a fresh token.
			if ( ( $api_token_expires_in && $api_token_expires_in < strtotime( current_time( 'mysql' ) ) ) || ! $this->has_required_text_scopes( $token_to_use ) ) {
				$token_to_use = '';
				$this->clear_cached_web_token( $current_user_id );
			}

			if ( '' === $token_to_use ) {
				wp_cache_delete( 'wtai_api_admin_token_' . $current_user_id, 'wtai_api_token' );
				wp_cache_delete( 'wtai_api_admin_token_' . $current_user_id . '_time', 'wtai_api_token' );
			} else {
				return $token_to_use;
			}
		}

		$wtai_api_token = get_user_meta( $current_user_id, $token_meta_key_name, true );

		if ( $wtai_api_token ) {
			$time = get_user_meta( $current_user_id, $token_meta_key_name . '_time', true );

			if ( $time && $time > strtotime( current_time( 'mysql' ) ) && $this->has_required_text_scopes( $wtai_api_token ) ) {
				wp_cache_set( 'wtai_api_admin_token_' . $current_user_id, $wtai_api_token, 'wtai_api_token', $cache_expires_in );

				return $wtai_api_token;
			} elseif ( $wtai_api_token ) {
				$this->clear_cached_web_token( $current_user_id );
			}
		}

		$wtai_connect_token = $this->get_connect_token();

		if ( $wtai_connect_token ) {
			$settings = array();
			if ( isset( $admin_email ) ) {
				$addtl_token_params  = '&adminUrl=' . rawurlencode( admin_url() );
				$addtl_token_params .= '&storeId=' . rawurlencode( wtai_get_store_id() );

				if ( $admin_user ) {
					// Add first name and last name in web token request.
					$first_name = get_user_meta( $admin_user->ID, 'first_name', true );
					$last_name  = get_user_meta( $admin_user->ID, 'last_name', true );

					if ( $first_name ) {
						$addtl_token_params .= '&firstName=' . rawurlencode( $first_name );
					}
					if ( $last_name ) {
						$addtl_token_params .= '&lastName=' . rawurlencode( $last_name );
					}
				}

				$settings = array(
					'remote_url' => 'https://' . $this->api_base_url . '/web/token?email=' . rawurlencode( sanitize_email( $admin_email ) ) . $addtl_token_params,
				);
			}

			$headers = array(
				'Cache-Control' => 'no-cache',
				'Authorization' => 'Bearer ' . $wtai_connect_token,
			);

			if ( $settings ) {
				$content = $this->get_data_via_api( array(), $settings, $headers, 'GET' );

				if ( 200 === intval( $content['http_header'] ) ) {
					$token_meta_key_name = $this->get_user_token_meta_name();

					$content['result'] = json_decode( $content['result'], true );
					if ( empty( $content['result']['access_token'] ) || ! $this->has_required_text_scopes( $content['result']['access_token'] ) ) {
						return '';
					}

					$api_token_expires_in = strtotime( current_time( 'mysql' ) ) + $content['result']['expires_in'];

					update_user_meta( $current_user_id, $token_meta_key_name, $content['result']['access_token'] );
					update_user_meta( $current_user_id, $token_meta_key_name . '_time', $api_token_expires_in );

					// Set time to refresh token in the cache as well.
					wp_cache_set( 'wtai_api_admin_token_' . $current_user_id . '_time', $api_token_expires_in, 'wtai_api_token', $cache_expires_in );

					$wtai_api_token = $content['result']['access_token'];

					wp_cache_set( 'wtai_api_admin_token_' . $current_user_id, $wtai_api_token, 'wtai_api_token', $cache_expires_in );

					return $wtai_api_token;
				}
			}
		}

		return '';
	}

	/**
	 * Set ping time.
	 *
	 * @param int $ping_time Ping time.
	 * @return int Ping time.
	 */
	public function set_cron_ping_time( $ping_time = '00:00' ) {
		$wtai_connect_token = $this->get_connect_token();

		if ( $wtai_connect_token ) {
			$settings = array(
				'remote_url' => 'https://' . $this->api_base_url . '/web/token/time?time=' . $ping_time,
			);

			$headers = array(
				'Cache-Control' => 'no-cache',
				'Authorization' => 'Bearer ' . $wtai_connect_token,
			);

			$api_results = $this->get_data_via_api( array(), $settings, $headers, 'POST' );

			if ( 200 === intval( $api_results['http_header'] ) ) {
				$api_results = json_decode( $api_results['result'], true );
			}
		}

		return $ping_time;
	}

	/**
	 * Register site domains.
	 *
	 * @param array  $api_results API results.
	 * @param array  $domains Domains.
	 * @param string $wtai_connect_token WTAI connect token.
	 */
	public function register_site_domains( $api_results = array(), $domains = array(), $wtai_connect_token = '' ) {
		if ( '' === $wtai_connect_token ) {
			return array();
		}

		$current_user_id = get_current_user_id();

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/Domains/register',
		);

		if ( empty( $domains ) ) {
			$domains = wtai_get_site_domains();
		}

		if ( empty( $domains ) ) {
			// No domains to register.
			wtai_update_user_meta( $current_user_id, 'wtai_domains_registered', 3 );
			return array();
		}

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $wtai_connect_token,
		);

		$curl_params = array(
			'domains' => $domains,
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST', 'function: register_site_domains' );

		if ( 200 === intval( $api_results['http_header'] ) ) {
			wtai_update_user_meta( $current_user_id, 'wtai_domains_registered', 1 );
		} else {
			wtai_update_user_meta( $current_user_id, 'wtai_domains_registered', 2 );
		}

		return $api_results;
	}

	/**
	 * Get current template settings.
	 *
	 * @param array $api_results API results.
	 * @param bool  $return_raw Return raw API results.
	 */
	public function get_current_template_settings( $api_results = array(), $return_raw = false ) {
		$wtai_connect_token = $this->get_web_token();

		if ( '' === $wtai_connect_token ) {
			return array();
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/web/TemplateSettings/current',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $wtai_connect_token,
			'Content-Type'  => 'application/json',
			'Accept'        => 'text/plain',
		);

		$curl_params = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'GET' );

		$results = array();
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$api_results_initial = json_decode( $api_results['result'], true );

			if ( $return_raw ) {
				$results = $api_results_initial;
			} else {
				foreach ( $api_results_initial as $field_key => $field_value ) {
					if ( 'category page title' === $field_key ) {
						$field_key_platform = 'category_page_title';
					} elseif ( 'category page title' === $field_key || 'category description' === $field_key ) {
						$field_key_platform = apply_filters( 'wtai_field_conversion', $field_key, 'category' );
					} else {
						$field_key_platform = apply_filters( 'wtai_field_conversion', $field_key, 'product' );
					}

					$results[ $field_key_platform ] = $field_value;
				}
			}
		}

		return $results;
	}

	/**
	 * Archive generate text.
	 *
	 * @param array  $api_results API results.
	 * @param int    $record_id Record id.
	 * @param string $record_type Record type.
	 */
	public function generate_archive_record( $api_results = array(), $record_id = 0, $record_type = 'product' ) {
		if ( ! $record_id || ! $record_type ) {
			return;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/archive',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId'  => wtai_get_store_id(),
			'type'     => ucfirst( $record_type ),
			'recordId' => strval( $record_id ),
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST', 'function: generate_archive_record' );

		return $api_results;
	}

	/**
	 * Archive generate alt text.
	 *
	 * @param array $api_results API results.
	 * @param int   $image_id Image id.
	 */
	public function generate_archive_record_image( $api_results = array(), $image_id = 0 ) {
		if ( ! $image_id ) {
			return;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Image/archive',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$curl_params = array(
			'storeId' => wtai_get_store_id(),
			'imageId' => strval( $image_id ),
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $curl_params ), $settings, $headers, 'POST', 'function: generate_archive_record_image' );

		return $api_results;
	}

	/**
	 * Record logging.
	 *
	 * @param string $error_msg Error message.
	 * @param string $log_file Log file.
	 * @param bool   $seperate_log_by_date Seperate log by date.
	 */
	public function record_logging( $error_msg = '', $log_file = 'writextai-api-logs.log', $seperate_log_by_date = true ) {
		if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
			$this->log( $error_msg, $log_file, $seperate_log_by_date );
		}
	}

	/**
	 * Get eTag.
	 *
	 * @param array  $results Results.
	 * @param bool   $force_refresh Force refresh.
	 * @param string $if_none_match If none match.
	 * @param string $called_in Called in.
	 */
	public function get_etag( $results = array(), $force_refresh = false, $if_none_match = '', $called_in = '' ) {
		$token = $this->get_web_token();

		if ( ! $token ) {
			return $results;
		}

		// Check if the results are already cached.
		$cached_results = wp_cache_get( 'wtai_etag', 'wtai_api_etag' );
		if ( $cached_results && ! $force_refresh ) {
			return $cached_results;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Etags',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $token,
		);

		if ( $if_none_match ) {
			$headers['If-None-Match'] = $if_none_match;
		}

		$results = $this->get_data_via_api( array(), $settings, $headers, 'GET', 'function: ' . $called_in );

		$results = $this->sanitize_api_results_for_cache( $results );

		// Cache the results for 15 minutes since etag value checking is done every 30 minutes.
		wp_cache_set( 'wtai_etag', $results, 'wtai_api_etag', MINUTE_IN_SECONDS * 15 );

		return $results;
	}

	/**
	 * Sanitize API results before caching to remove sensitive data.
	 *
	 * @param array $results Results.
	 */
	private function sanitize_api_results_for_cache( $results ) {
		if ( ! is_array( $results ) ) {
			return $results;
		}

		$sanitized = $results;

		// Remove sensitive headers.
		if ( isset( $sanitized['headers'] ) && is_array( $sanitized['headers'] ) ) {
			// Remove authorization-related headers.
			unset( $sanitized['headers']['authorization'] );
			unset( $sanitized['headers']['Authorization'] );
			unset( $sanitized['headers']['www-authenticate'] );
			unset( $sanitized['headers']['WWW-Authenticate'] );

			// Remove other potentially sensitive headers.
			unset( $sanitized['headers']['cookie'] );
			unset( $sanitized['headers']['Cookie'] );
			unset( $sanitized['headers']['set-cookie'] );
			unset( $sanitized['headers']['Set-Cookie'] );
		}

		return $sanitized;
	}

	/**
	 * Register the WooCommerce key and confirm the platform can read this webshop.
	 *
	 * @param bool $retry Whether the site administrator requested another attempt.
	 */
	public function complete_pending_rest_connection( $retry = false ) {
		$connection = wtai_get_pending_rest_connection();
		if ( ! $connection || ! wtai_current_user_can( 'manage_options' ) || ( $connection['attempted'] && ! $retry ) ) {
			return;
		}

		$lock = (int) get_option( 'wtai_rest_connection_lock', 0 );
		if ( $lock && $lock + 60 < time() ) {
			delete_option( 'wtai_rest_connection_lock' );
		}
		if ( ! add_option( 'wtai_rest_connection_lock', time(), '', false ) ) {
			return;
		}

		$previous_deadline = $this->api_request_deadline;
		try {
			if ( wtai_get_pending_rest_connection() !== $connection ) {
				return;
			}

			$connection['attempted'] = true;
			update_option( 'wtai_pending_rest_connection', $connection, false );

			$this->api_request_deadline = microtime( true ) + 15;
			$url_id                     = $connection['url_id'];
			$token                      = $this->get_webshop_connection_token( $url_id );
			if ( ! $token || wtai_get_pending_rest_connection() !== $connection ) {
				return;
			}

			if ( ! $connection['key_id'] || (int) wtai_get_rest_current_token_id() !== $connection['key_id'] ) {
				$key = apply_filters(
					'wtai_create_rest_token',
					array(
						'nonce'             => wp_create_nonce( 'wtai-create-rest-token-nonce' ),
						'force_create'      => true,
						'connection_url_id' => $url_id,
					)
				);
				if ( ! is_array( $key ) || empty( $key['success'] ) || empty( $key['key_id'] ) || wtai_get_pending_rest_connection() !== $connection ) {
					return;
				}

				$connection['key_id'] = (int) $key['key_id'];
				update_option( 'wtai_pending_rest_connection', $connection, false );
			}

			$remaining = $this->api_request_deadline - microtime( true );
			if ( $remaining <= 0 ) {
				return;
			}

			$response = $this->request_store_info_refresh( $token, $remaining );
			if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
				return;
			}

			$receipt = json_decode( wp_remote_retrieve_body( $response ), true );
			$stores  = $receipt['storeInfo'] ?? null;
			if ( true === ( $receipt['success'] ?? false ) &&
				( $receipt['urlId'] ?? '' ) === $url_id &&
				is_array( $stores ) && $stores &&
				wtai_get_pending_rest_connection() === $connection &&
				(int) get_option( 'wtai_rest_api_key_id', 0 ) === $connection['key_id'] ) {
				delete_option( 'wtai_pending_rest_connection' );
			}
		} finally {
			$this->api_request_deadline = $previous_deadline;
			delete_option( 'wtai_rest_connection_lock' );
		}
	}

	/**
	 * Use a delegated token for the target webshop, refreshing stale claims once.
	 *
	 * @param string $url_id Target webshop URL ID.
	 * @return string Matching access token, or an empty string.
	 */
	private function get_webshop_connection_token( $url_id ) {
		if ( wtai_get_site_uid() !== $url_id ) {
			return '';
		}

		$token = $this->get_web_token();
		if ( $token && ( $this->get_access_token_claims( $token )['url_id'] ?? '' ) !== $url_id ) {
			$token = $this->get_web_token( true );
		}

		return ( $this->get_access_token_claims( $token )['url_id'] ?? '' ) === $url_id ? $token : '';
	}

	/**
	 * Ask the platform to read the registered connector's store information.
	 *
	 * @param string      $token Access token.
	 * @param float       $timeout Remaining request budget in seconds.
	 * @param string|null $reason Optional reason for the refresh.
	 * @return array|WP_Error HTTP response.
	 */
	private function request_store_info_refresh( $token, $timeout, $reason = null ) {
		return wp_remote_post(
			'https://' . wtai_get_api_base_url() . '/web/refresh-storeinfo',
			array(
				'timeout'     => $timeout,
				'redirection' => 0,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'        => wp_json_encode(
					array(
						'storeId' => wtai_get_store_id(),
						'reason'  => $reason,
					)
				),
			)
		);
	}

	/**
	 * Send rest API auth data to the API.
	 *
	 * @param array  $results Results.
	 * @param array  $payload Payload.
	 * @param string $connection_url_id Expected webshop URL ID during reconnect.
	 */
	public function send_rest_api_auth_data_to_api( $results = array(), $payload = array(), $connection_url_id = '' ) {
		if ( ! $payload ) {
			return $results;
		}

		$connection_url_id = $connection_url_id ? $connection_url_id : ( wtai_get_pending_rest_connection()['url_id'] ?? '' );
		$token             = $connection_url_id ? $this->get_webshop_connection_token( $connection_url_id ) : $this->get_web_token();
		if ( ! $token ) {
			return array( 'http_header' => 401 );
		}

		if ( is_multisite() ) {
			$payload['storeId'] = wtai_get_store_id();
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/PlatformSettings',
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $token,
			'Content-Type'  => 'application/json',
		);

		$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'POST', 'function: send_rest_api_auth_data_to_api' );

		return $api_results;
	}

	/**
	 * Get platform settings.
	 *
	 * @param array $results Results.
	 */
	public function get_platform_settings( $results = array() ) {
		$addtl_query_string = '';
		$query_params       = array();
		if ( is_multisite() ) {
			$query_params['storeId'] = wtai_get_store_id();

			$addtl_query_string = '?' . http_build_query( $query_params );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/PlatformSettings' . $addtl_query_string,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$payload = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'GET', 'function: get_platform_settings' );

		return $api_results;
	}

	/**
	 * Check API REST ping.
	 *
	 * @param array $results Results.
	 */
	public function check_api_rest_ping( $results = array() ) {
		$addtl_query_string = '';
		$query_params       = array();
		if ( is_multisite() ) {
			$query_params['storeId'] = wtai_get_store_id();

			$addtl_query_string = '?' . http_build_query( $query_params );
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/PlatformSettings/ping' . $addtl_query_string,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		if ( is_multisite() ) {
			$payload = array(
				'storeId' => wtai_get_store_id(),
			);
		} else {
			$payload = array();
		}

		$api_results = $this->get_data_via_api( array(), $settings, $headers, 'POST', 'function: check_api_rest_ping' );

		// Check if the API result fails.
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$ping_api_result_data = json_decode( $api_results['result'], true );

			if ( false === boolval( $ping_api_result_data['success'] ) ) {
				// Try to check if the API already has our platform settings.
				$current_platform_settings = $this->get_platform_settings();

				if ( 404 === intval( $current_platform_settings['http_header'] ) ) {
					$rest_nonce = wp_create_nonce( 'wtai-create-rest-token-nonce' );

					// Create WTAI rest token.
					apply_filters(
						'wtai_create_rest_token',
						array(
							'nonce'        => $rest_nonce,
							'force_create' => true,
						)
					);

					// Recheck the API REST ping.
					$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'POST', 'function: check_api_rest_ping > RECHECK API REST PING' );
				}
			}
		}

		return $api_results;
	}

	/**
	 * Get template data.
	 *
	 * @param array  $results Results.
	 * @param string $template_id Template ID.
	 */
	public function get_template_data( $results = array(), $template_id = '' ) {
		if ( '' === $template_id ) {
			return $results;
		}

		$settings = array(
			'remote_url' => 'https://' . $this->api_base_url . '/text/Generate/Templates/' . $template_id,
		);

		$headers = array(
			'Cache-Control' => 'no-cache',
			'Host'          => $this->api_base_url,
			'Authorization' => 'Bearer ' . $this->get_web_token(),
			'Content-Type'  => 'application/json',
		);

		$payload = array();

		$api_results = $this->get_data_via_api( wp_json_encode( $payload ), $settings, $headers, 'GET', 'function: get_template_data' );

		$template_api_result_data = array();
		if ( 200 === intval( $api_results['http_header'] ) ) {
			$template_api_result_data = json_decode( $api_results['result'], true );
		}

		return $template_api_result_data;
	}
}

new WTAI_API_Services();
