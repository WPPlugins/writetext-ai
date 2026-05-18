<?php
/**
 * WTAI REST API class.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product dashboard class.
 */
class WTAI_Rest {
	/**
	 * Namespace.
	 *
	 * @var string
	 */
	public $namespace = 'writetextai/v1';

	/**
	 * API key description.
	 *
	 * @var string
	 */
	public $api_key_description = 'WriteText AI Rest API';

	/**
	 * Log file.
	 *
	 * @var string
	 */
	public $log_file = 'writextai-rest.log';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_rest_endpoints' ) );

		add_filter( 'wtai_create_rest_token', array( $this, 'create_rest_token' ) );

		add_action( 'admin_init', array( $this, 'revoke_rest_token' ) );

		add_action( 'wtai_delete_rest_token', array( $this, 'delete_rest_token' ) );

		// Allow WTAI to use WooCommerce authentication.
		add_filter( 'woocommerce_rest_is_request_to_rest_api', array( $this, 'include_wtai_from_wc_auth' ), 10, 1 );

		// Prevent WordPress core from interfering with authentication.
		add_filter( 'rest_authentication_errors', array( $this, 'prevent_wp_core_auth_interference' ), 5 );

		add_filter( 'rest_post_dispatch', array( $this, 'format_rest_error_response' ), 10, 3 );
	}

	/**
	 * Register REST endpoints.
	 */
	public function register_rest_endpoints() {
		$namespace = $this->namespace;

		// Ping endpoint.
		register_rest_route(
			$namespace,
			'/ping',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'connection_check' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Transfer record endpoint.
		register_rest_route(
			$namespace,
			'/transfer',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'transfer' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Get image endpoint.
		register_rest_route(
			$namespace,
			'/image',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_image' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Get image base64 endpoint.
		register_rest_route(
			$namespace,
			'/image/base64',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_image_base64' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Get record data endpoint.
		register_rest_route(
			$namespace,
			'/record',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'record' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Store ids and languages list endpoint.
		register_rest_route(
			$namespace,
			'/stores-languages',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_stores_languages' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Product endpoint for training model.
		register_rest_route(
			$namespace,
			'/product',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_products' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Category endpoint for training model.
		register_rest_route(
			$namespace,
			'/category',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_categories' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);
	}

	/**
	 * Define REST API constants.
	 *
	 * @param int $user_id User ID.
	 */
	public function define_rest_api_constants( $user_id = 0 ) {
		if ( ! $user_id ) {
			return;
		}

		define( 'WTAI_DOING_REST_API', true );
		define( 'WTAI_DOING_REST_API_USER_ID', $user_id );
	}

	/**
	 * Include WTAI from WooCommerce authentication
	 *
	 * @param bool $is_request_to_rest_api Whether the request is to the REST API.
	 * @return bool True if the request is to the WTAI REST API, false otherwise.
	 */
	public function include_wtai_from_wc_auth( $is_request_to_rest_api ) {
		if ( $is_request_to_rest_api ) {
			return $is_request_to_rest_api;
		}

		$rest_prefix = trailingslashit( rest_get_url_prefix() );
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		// Check if the request is to the WC API endpoints.
		$is_wtai = ( false !== strpos( $request_uri, $rest_prefix . 'writetextai/' ) );

		return $is_wtai;
	}

	/**
	 * Prevent WordPress core from interfering with WooCommerce/WTAI authentication
	 * This prevents the "invalid_username" error from WordPress core Basic Auth
	 *
	 * @param WP_Error $error Error object.
	 * @return WP_Error|null Null to prevent WordPress core Basic Auth, WP_Error otherwise.
	 */
	public function prevent_wp_core_auth_interference( $error ) {
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return $error;
		}

		$request_uri = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$rest_prefix = trailingslashit( rest_get_url_prefix() );

		// If it's our endpoint, prevent WordPress core from trying Basic Auth.
		if ( false !== strpos( $request_uri, $rest_prefix . $this->namespace . '/' ) ) {
			// Return null to prevent WordPress core Basic Auth.
			// Let WooCommerce and our validation handle authentication.
			return null;
		}

		return $error;
	}

	/**
	 * Connection check endpoint - validates API access and returns connection status
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function connection_check( $request ) {
		$log_file   = $this->log_file;
		$do_logging = $this->is_logging_enabled();

		if ( $do_logging ) {
			$this->log( 'Connection check request data ' . print_r( $request->get_json_params(), true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		// Return simple success response.
		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * Validate API access
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool|WP_Error True if access is valid, WP_Error otherwise.
	 */
	public function validate_api_access( $request ) {
		$log_file   = $this->log_file;
		$do_logging = $this->is_logging_enabled();

		// Check rate limit.
		$rate_limit_check = $this->check_rate_limit();
		if ( is_wp_error( $rate_limit_check ) ) {
			return $rate_limit_check;
		}

		// Get Authorization header.
		$auth_header = $request->get_header( 'Authorization' );

		if ( ! $auth_header || strpos( $auth_header, 'Basic ' ) !== 0 ) {
			if ( $do_logging ) {
				$this->log( 'Missing Authorization header', $log_file );
			}

			return new WP_Error(
				'wtai_missing_authorization_header',
				__( 'Authorization header is required.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		// Decode the base64 credentials.
		$credentials = base64_decode( substr( $auth_header, 6 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( ! $credentials ) {
			if ( $do_logging ) {
				$this->log( 'Invalid credentials', $log_file );
			}

			return new WP_Error(
				'wtai_invalid_credentials',
				__( 'Invalid authentication credentials.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		// Split consumer key and secret.
		$credentials_parts = explode( ':', $credentials, 2 );

		if ( count( $credentials_parts ) !== 2 ) {
			if ( $do_logging ) {
				$this->log( 'Invalid credentials', $log_file );
			}

			return new WP_Error(
				'wtai_invalid_credentials',
				__( 'Invalid authentication credentials.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		list( $consumer_key, $consumer_secret ) = $credentials_parts;

		// Check if consumer key and secret are provided.
		if ( empty( $consumer_key ) || empty( $consumer_secret ) ) {
			if ( $do_logging ) {
				$this->log( 'Invalid credentials', $log_file );
			}

			return new WP_Error(
				'wtai_invalid_credentials',
				__( 'Invalid authentication credentials.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		// Validate WooCommerce API credentials.
		$validation_result = $this->validate_woocommerce_credentials( $consumer_key, $consumer_secret );

		if ( is_wp_error( $validation_result ) ) {
			if ( $do_logging ) {
				$this->log( 'Invalid WooCommerce credentials ' . print_r( $validation_result, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
			}

			return $validation_result;
		}

		// Add security headers after successful authentication.
		$this->add_security_headers();

		return true;
	}

	/**
	 * Add security headers to API responses
	 */
	private function add_security_headers() {
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: DENY' );
		header( 'X-XSS-Protection: 1; mode=block' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'X-Permitted-Cross-Domain-Policies: none' );
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );
	}

	/**
	 * Validate WooCommerce consumer key and secret using WooCommerce's built-in authentication
	 *
	 * @param string $consumer_key Consumer key.
	 * @param string $consumer_secret Consumer secret.
	 * @return int Key ID or WP_Error.
	 */
	private function validate_woocommerce_credentials( $consumer_key, $consumer_secret ) {
		// Check if WooCommerce REST API authentication class exists.
		if ( ! class_exists( 'WC_REST_Authentication' ) ) {
			return new WP_Error(
				'wtai_woocommerce_rest_api_not_available',
				__( 'WooCommerce REST API not available.', 'writetext-ai' ),
				array( 'status' => 500 )
			);
		}

		// Add HTTPS check.
		if ( ! is_ssl() && ! wtai_is_development_environment() ) {
			return new WP_Error( 'wtai_https_required', 'HTTPS required for API access.', array( 'status' => 403 ) );
		}

		$hash = wc_api_hash( $consumer_key );

		// Get additional API key info if needed.
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$api_key = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT permissions, `description`, permissions, key_id, user_id FROM {$wpdb->prefix}woocommerce_api_keys 
			WHERE consumer_key = %s AND consumer_secret = %s LIMIT 1",
				$hash,
				$consumer_secret,
			)
		);

		// Add null check before accessing properties.
		if ( ! $api_key ) {
			return new WP_Error(
				'wtai_invalid_credentials',
				__( 'Invalid authentication credentials.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		$key_id      = $api_key->key_id ? $api_key->key_id : 0;
		$user_id     = $api_key->user_id ? $api_key->user_id : 0;
		$permissions = $api_key->permissions ? $api_key->permissions : '';
		$description = $api_key->description ? $api_key->description : '';

		if ( ! $key_id || ! $user_id ) {
			return new WP_Error(
				'wtai_invalid_credentials',
				__( 'Invalid authentication credentials.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		if ( $this->api_key_description !== $description ) {
			return new WP_Error(
				'wtai_invalid_permissions',
				__( 'Invalid permissions for API key.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		if ( 'read_write' !== $permissions ) {
			return new WP_Error(
				'wtai_invalid_permissions',
				__( 'Invalid permissions for API key.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		$stored_key_id = get_option( 'wtai_rest_api_key_id', '' );
		if ( intval( $stored_key_id ) !== intval( $key_id ) ) {
			return new WP_Error(
				'wtai_unauthorized_key',
				__( 'API key not authorized for this plugin.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );
		if ( intval( $user_id ) !== intval( $auto_transfer_user ) ) {
			return new WP_Error(
				'wtai_invalid_permissions',
				__( 'Invalid permissions for API key.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		// Update WooCommerce API key last access timestamp.
		$this->update_wc_key_last_access( $key_id );

		// Create instance of WooCommerce's authentication class.
		$auth = new WC_REST_Authentication();

		// Use WooCommerce's built-in authentication (non-static method).
		$authenticated_user_id = $auth->authenticate( $user_id );

		if ( is_wp_error( $authenticated_user_id ) ) {
			return $authenticated_user_id;
		}

		if ( ! $authenticated_user_id ) {
			new WP_Error(
				'wtai_invalid_credentials',
				__( 'Invalid authentication credentials.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		return $key_id;
	}

	/**
	 * Check rate limit
	 */
	private function check_rate_limit() {
		$rate_limit_per_hour = apply_filters( 'wtai_rest_api_rate_limit_per_hour', 10000 ); // 10000 requests per hour by default.

		// Validate the rate limit value - ensure it's a positive integer.
		$rate_limit_per_hour = absint( $rate_limit_per_hour );
		if ( $rate_limit_per_hour <= 0 ) {
			// Fallback to default if filter returns invalid value.
			$rate_limit_per_hour = 10000;
		}

		// Get client IP address.
		$client_ip = $this->get_client_ip();

		$transient_key = 'wtai_rest_api_rate_limit_' . md5( $client_ip );

		// Calculate fixed expiration for current hour (prevents sliding window issue).
		$current_time          = time();
		$current_hour          = floor( $current_time / 3600 ); // Which hour are we in?
		$expiration_time       = ( $current_hour + 1 ) * 3600; // Expires at start of next hour.
		$time_until_expiration = $expiration_time - $current_time;

		// Get current count.
		$requests = get_transient( $transient_key );

		// Check if we're in a new time bucket (transient expired or different bucket).
		$transient_timeout_key = '_transient_timeout_' . $transient_key;
		$existing_expiration   = get_option( $transient_timeout_key, 0 );
		$existing_expiration   = intval( $existing_expiration );

		// If expired or in a new bucket, reset counter and clear old transient.
		if ( false === $requests || $existing_expiration < $current_time || $existing_expiration > $expiration_time ) {
			// Clear the expired transient value and timeout.
			if ( false !== $requests || $existing_expiration > 0 ) {
				delete_transient( $transient_key );
			}
			$requests = 0;
		} else {
			$requests = intval( $requests );
		}

		// Debug logging.
		if ( $this->is_logging_enabled() ) {
			$this->log(
				'Rate limit check - Key: ' . substr( $client_ip, -7 ) . ', Requests: ' . $requests . ', Limit: ' . $rate_limit_per_hour . ', Expires in: ' . round( $time_until_expiration / 60, 1 ) . ' minutes',
				$this->log_file
			);
		}

		if ( $requests >= $rate_limit_per_hour ) {
			return new WP_Error(
				'wtai_rate_limit_exceeded',
				'Rate limit exceeded. Rate limit per hour is set to ' . $rate_limit_per_hour . ' requests.',
				array( 'status' => 429 )
			);
		}

		// Create a unique request identifier to prevent double counting.
		// Use URI + method + consumer key + current second (less precise but more compatible).
		$request_uri    = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$request_id     = md5( $client_ip . $request_uri . $request_method . $current_time );

		// Use static variable to track if we've already incremented for this request.
		static $incremented_requests = array();

		// Only increment once per unique request (within the same second).
		if ( ! isset( $incremented_requests[ $request_id ] ) ) {
			set_transient( $transient_key, $requests + 1, $time_until_expiration );
			$incremented_requests[ $request_id ] = true;

			// Clean up old entries to prevent memory buildup (keep last 1000).
			if ( count( $incremented_requests ) > 1000 ) {
				$incremented_requests = array_slice( $incremented_requests, -500, null, true );
			}
		}

		return true;
	}

	/**
	 * Update WooCommerce API key last access timestamp (and IP if column exists).
	 *
	 * @param int $key_id Key ID.
	 */
	private function update_wc_key_last_access( $key_id = 0 ) {
		if ( ! $key_id ) {
			return;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$key = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT key_id FROM {$wpdb->prefix}woocommerce_api_keys
				WHERE key_id = %d
				LIMIT 1",
				$key_id,
			)
		);

		if ( ! $key ) {
			return;
		}

		$data    = array( 'last_access' => current_time( 'mysql', true ) );
		$formats = array( '%s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix . 'woocommerce_api_keys',
			$data,
			array( 'key_id' => (int) $key->key_id ),
			$formats,
			array( '%d' )
		);
	}

	/**
	 * Get plugin status information
	 */
	private function get_plugin_status() {
		$wtai_version = wtai_get_version();
		$wtai_version = str_replace( '-dev', '', $wtai_version );

		$seo_data = wtai_get_active_seo_data();

		$output = array(
			'wtai_wp_version'     => wtai_get_wp_version(),
			'wtai_version'        => $wtai_version,
			'php_version'         => phpversion(),
			'woocommerce_version' => wtai_get_woocommerce_version(),
			'seo_source'          => $seo_data['source'],
			'seo_version'         => $seo_data['version'],
		);

		return $output;
	}

	/**
	 * Transfer data to our WordPress store.
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public function transfer( $request ) {
		$log_file   = 'writextai-rest-transfer.log';
		$do_logging = $this->is_logging_enabled();

		// Get request data.
		$data = $request->get_json_params();

		if ( $do_logging ) {
			$this->log( 'Transfer request data ' . print_r( $data, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		// Get transfer data.
		$type         = $data['type'];
		$record_type  = strtolower( $type );
		$store_id     = $data['storeId'];
		$language     = $data['language'];
		$user_email   = $data['userName'];
		$records      = $data['records'];
		$is_automatic = $data['isAutomatic'];

		$is_automatic = boolval( $is_automatic );

		$batch_per_item = 10;

		$accepted_types = $this->get_accepted_record_types();

		if ( ! in_array( $type, $accepted_types, true ) ) {
			if ( $do_logging ) {
				$this->log( 'Invalid record type ' . $type, $log_file );
			}

			return new WP_Error(
				'wtai_invalid_type',
				__( 'Invalid record type.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		// Check if valid user in WordPress email address.
		$user = get_user_by( 'email', $user_email );
		if ( ! $user ) {
			if ( $do_logging ) {
				$this->log( 'Invalid user email address ' . $user_email, $log_file );
			}

			return new WP_Error(
				'wtai_invalid_user',
				__( 'Invalid user email address.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		// Check if store id is the same as our store id.
		$current_store_id = wtai_get_store_id();
		if ( $store_id !== $current_store_id ) {
			if ( $do_logging ) {
				$this->log( 'Invalid store ID ' . $store_id . ' for user ' . $user_email, $log_file );
			}

			return new WP_Error(
				'wtai_invalid_store_id',
				__( 'Invalid store ID.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( ! $language ) {
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$language_code = $language;

		$do_switch_back = false;
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = wtai_get_language_code_from_locale( $language );

			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;

				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );
			}

			$do_switch_back = true;
		}

		$installation_source = get_option( 'wtai_installation_source', '' );

		$user_id = $user->ID;

		$this->define_rest_api_constants( $user_id );

		$admin_web_token = apply_filters( 'wtai_web_token', '' );

		$success = array();
		$failed  = array();
		$skipped = array();

		$batch_records_lists = array_chunk( $records, $batch_per_item );

		foreach ( $batch_records_lists as $batch_records ) {
			$has_data_to_transfer = false;

			// Get a list of all fields.
			$all_fields = array();
			foreach ( $batch_records as $record ) {
				$fields = $record['fields'];
				foreach ( $fields as $field ) {
					$all_fields[] = $field;
				}
			}

			$all_fields = array_unique( $all_fields );
			$all_fields = array_values( $all_fields );

			$wtai_fields_converted = array();
			foreach ( $all_fields as $field ) {
				$wtai_fields_converted[] = apply_filters( 'wtai_field_conversion', $field, $record_type );
			}

			$all_record_ids = array();
			foreach ( $batch_records as $record ) {
				$record_id        = $record['id'];
				$all_record_ids[] = $record_id;
			}

			if ( 'product' === $record_type ) {
				// Get a list of all image alt text data.
				$api_alt_results       = array();
				$all_image_ids         = array();
				$transferred_image_ids = array();
				$image_product_ids     = array();

				foreach ( $batch_records as $record ) {
					$record_id = $record['id'];
					$image_ids = $record['imageIds'];

					if ( $image_ids ) {
						if ( isset( $image_ids[0] ) && 'all' === $image_ids[0] ) {
							$image_ids = wtai_get_product_image( $record_id );
						}

						if ( $image_ids ) {
							foreach ( $image_ids as $image_id ) {
								$image_product_ids[ $image_id ] = $record_id;
							}
						}

						$all_image_ids = array_merge( $all_image_ids, $image_ids );
					}
				}

				$batch_image_data = array();
				if ( $all_image_ids ) {
					$all_image_ids = array_unique( $all_image_ids );
					$all_image_ids = array_values( $all_image_ids );

					$api_alt_result_values = apply_filters( 'wtai_get_alt_text_for_images', array(), $record_id, $all_image_ids, false );

					foreach ( $api_alt_result_values as $api_alt_data ) {
						$alt_text_data = $api_alt_data['altText'];
						if ( $alt_text_data && isset( $alt_text_data['id'] ) ) {
							$image_id       = $api_alt_data['imageId'];
							$alt_text_value = $alt_text_data['value'];
							$alt_text_id    = $alt_text_data['id'];

							$api_alt_results[] = array(
								'attachment_id' => $image_id,
								'alt_text'      => $alt_text_value,
							);

							$image_record_id = isset( $image_product_ids[ $image_id ] ) ? $image_product_ids[ $image_id ] : '';

							if ( $image_record_id ) {
								$transferred_image_ids[ $image_record_id ][] = $image_id;
							}

							$batch_image_data[] = array(
								'storeId'  => $store_id,
								'language' => $language,
								'imageId'  => $image_id,
								'value'    => $alt_text_value,
								'textId'   => $alt_text_id,
								'publish'  => true,
								'reviewed' => true,
							);
						}
					}
				}

				// Transfer alt text.
				if ( $api_alt_results ) {
					do_action( 'wtai_transfer_save_alt_texts', $api_alt_results, 0 );

					// Process this chunk.
					$api_alt_transfer_results = apply_filters( 'wtai_save_alt_text_for_image_batch_api', array(), $batch_image_data );
				}

				// Do transfer process for each record.
				$api_result_values = apply_filters( 'wtai_generate_product_text', array(), implode( ',', $all_record_ids ), array( 'fields' => $wtai_fields_converted ) );

				$api_results = array();

				foreach ( $api_result_values as $record_id => $api_result_value ) {
					foreach ( $api_result_value as $field_key => $field_data_value ) {
						$text_id = isset( $field_data_value[0]['id'] ) ? $field_data_value[0]['id'] : '';

						if ( $text_id ) {
							$field_value = isset( $field_data_value[0]['value'] ) ? $field_data_value[0]['value'] : '';

							if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
								/* Add alt attribute and srcset if it is available in the content */
								$field_value = wtai_normalize_paragraph_spacing( $field_value );
								$field_value = wtai_attach_image_data_to_content( $field_value, 'product', $record_id );
								$field_value = wtai_ensure_centered_images_display_block( $field_value );
								$field_value = wtai_restore_literal_enclosure( $field_value );
							} else {
								$field_value = $field_value;
							}

							$api_results[ $record_id ][ $field_key ] = array(
								'textId' => $text_id,
								'output' => $field_value,
							);
						}
					}
				}

				// Transfer text fields.
				foreach ( $batch_records as $record ) {
					$record_id = $record['id'];
					$fields    = $record['fields'];

					$record_status = get_post_status( $record_id );

					if ( 'trash' !== $record_status && '' !== $record_status ) {
						// Convert fields to wtai fields.
						$wtai_fields_converted_for_saving = array();
						foreach ( $fields as $field ) {
							$wtai_fields_converted_for_saving[] = apply_filters( 'wtai_field_conversion', $field, $record_type );
						}

						// Saving of text fields.
						$combined_fields_for_saving  = array();
						$broadcast_product_data      = array();
						$has_transferred_text_fields = false;
						foreach ( $wtai_fields_converted_for_saving as $field_key ) {
							$field_value = $api_results[ $record_id ][ $field_key ]['output'];

							if ( $field_value ) {
								if ( 'product_description' === $field_key || 'product_excerpt' === $field_key ) {
									$combined_fields_for_saving[ $field_key ] = array(
										'field_value'   => $field_value,
										'last_activity' => 'transfer',
									);
								} else {
									wtai_save_on_the_field( $record_id, $field_key, $field_value );
								}

								$has_transferred_text_fields = true;
							}
						}

						// Save product description and excerpt together to prevent issue with table locking.
						if ( $combined_fields_for_saving ) {
							wtai_save_product_description_and_excerpt( $record_id, $combined_fields_for_saving );
						}

						if ( $has_transferred_text_fields ) {
							// Lets save the template meta data.
							do_action( 'wtai_transfer_save_product_template_meta_data', $record_id, $wtai_fields_converted_for_saving, $api_results[ $record_id ] );
						}

						if ( isset( $transferred_image_ids[ $record_id ] ) || $has_transferred_text_fields ) {
							// Lets update the API status.
							if ( $has_transferred_text_fields ) {
								// Start transferring data to API.
								$api_transfer_settings = array(
									'browsertime'  => 0,
									'publish'      => true,
									'is_automatic' => $is_automatic,
								);

								$api_transfer_record_data = array(
									$record_id => $api_results[ $record_id ],
								);

								$api_transfer_results = apply_filters( 'wtai_stored_generate_text', $api_transfer_record_data, $api_transfer_settings );
							}

							// Record last date activity.
							wtai_record_product_last_activity( $record_id, 'transfer' );

							// Add record to success array.
							$success[] = $record_id;
						} else {
							$skipped[] = $record_id;
						}
					} else {
						$failed[] = $record_id;
					}
				}
			} elseif ( 'category' === $record_type ) {
				// Do transfer process for each record.

				// Check status current post per field.
				$api_status_fields = array(
					'fields'               => $wtai_fields_converted,
					'includeUpdateHistory' => false,
					'historyCount'         => 1,
				);

				$api_result_values = apply_filters( 'wtai_generate_category_text', array(), implode( ',', $all_record_ids ), $api_status_fields );

				$api_results = array();

				foreach ( $api_result_values as $record_id => $api_result_value ) {
					foreach ( $api_result_value as $field_key => $field_data_value ) {
						$text_id = isset( $field_data_value[0]['id'] ) ? $field_data_value[0]['id'] : '';

						if ( $text_id ) {
							$field_value = isset( $field_data_value[0]['value'] ) ? $field_data_value[0]['value'] : '';

							if ( 'category_description' === $field_key ) {
								/* Add alt attribute and srcset if it is available in the content */
								$field_value = wtai_normalize_paragraph_spacing( $field_value );
								$field_value = wtai_attach_image_data_to_content( $field_value, 'category', $record_id );
								$field_value = wtai_ensure_centered_images_display_block( $field_value );
								$field_value = wtai_restore_literal_enclosure( $field_value );
							} else {
								$field_value = $field_value;
							}

							$api_results[ $record_id ][ $field_key ] = array(
								'textId' => $text_id,
								'output' => $field_value,
							);
						}
					}
				}

				// Transfer text fields.
				foreach ( $batch_records as $record ) {
					$record_id = $record['id'];
					$fields    = $record['fields'];

					$term_record        = get_term( intval( $record_id ), 'product_cat' );
					$term_record_status = '';
					if ( ! is_wp_error( $term_record ) && $term_record ) {
						$term_record_status = 'published';
					} else {
						$term_record_status = 'trash';
					}

					if ( 'trash' !== $term_record_status ) {
						// Convert fields to wtai fields.
						$wtai_fields_converted_for_saving = array();
						foreach ( $fields as $field ) {
							$wtai_fields_converted_for_saving[] = apply_filters( 'wtai_field_conversion', $field, $record_type );
						}

						// Saving of text fields.
						$combined_fields_for_saving  = array();
						$broadcast_product_data      = array();
						$has_transferred_text_fields = false;
						foreach ( $wtai_fields_converted_for_saving as $field_key ) {
							$field_value = $api_results[ $record_id ][ $field_key ]['output'];

							if ( $field_value ) {
								wtai_save_category_field_value( $record_id, $field_key, $field_value );

								$has_transferred_text_fields = true;
							}
						}

						if ( $has_transferred_text_fields ) {
							// Lets save the template meta data.
							do_action( 'wtai_transfer_save_category_template_meta_data', $record_id, $wtai_fields_converted_for_saving, $api_results[ $record_id ] );

							// Cleanup Yoast term indexable.
							if ( 'wordpress-seo-premium' === $installation_source || 'wordpress-seo' === $installation_source ) {
								wtai_clean_up_yoast_term_indexable( $record_id );
							}
						}

						if ( $has_transferred_text_fields ) {
							// Record last date activity.
							wtai_record_category_last_activity( $record_id, 'transfer' );

							// Start transferring data to API.
							$api_transfer_settings = array(
								'browsertime'  => 0,
								'publish'      => true,
								'is_automatic' => $is_automatic,
							);

							$api_transfer_record_data = array(
								$record_id => $api_results[ $record_id ],
							);

							$api_transfer_results = apply_filters( 'wtai_stored_generate_category_text', $api_transfer_record_data, $api_transfer_settings );

							$success[] = $record_id;
						} else {
							$skipped[] = $record_id;
						}
					} else {
						$failed[] = $record_id;
					}
				}
			}
		}
		if ( is_multisite() ) {
			$output = array(
				'storeIds' => array(
					$current_store_id => array(
						'success' => $success,
						'failed'  => $failed,
						'skipped' => $skipped,
					),
				),
				'language' => $language_code,
			);
		} elseif ( wtai_is_multilingual_plugin_active() ) {
				$output = array(
					'languages' => array(
						$language => array(
							'success' => $success,
							'failed'  => $failed,
							'skipped' => $skipped,
						),
					),
				);
		} else {
			$output = array(
				'success' => $success,
				'failed'  => $failed,
				'skipped' => $skipped,
			);
		}

		if ( $do_switch_back ) {
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$switch_lang->restore_lang();
			}
		}

		if ( $do_logging ) {
			$this->log( 'Transfer results ' . print_r( $output, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		return new WP_REST_Response( $output, 200 );
	}

	/**
	 * Create REST API token using WooCommerce's built-in functions
	 *
	 * @param array $args Arguments.
	 */
	public function create_rest_token( $args = array() ) {
		// Validate nonce.
		if ( ! isset( $args['nonce'] ) || ! wp_verify_nonce( $args['nonce'], 'wtai-create-rest-token-nonce' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return new WP_Error( 'wtai_invalid_nonce', __( 'Invalid nonce.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		if ( ! wtai_current_user_can( 'writeai_settings_page' ) ) {
			return new WP_Error( 'wtai_insufficient_permissions', __( 'You do not have permission to create REST API tokens.', 'writetext-ai' ), array( 'status' => 403 ) );
		}

		if ( ! $this->is_valid_page_to_allow_api_key_access() ) {
			return new WP_Error( 'wtai_invalid_page', __( 'Invalid page to allow API key access.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

		// Default parameters.
		$defaults = array(
			'user_id'      => $auto_transfer_user,
			'description'  => $this->api_key_description,
			'permissions'  => 'read_write',
			'expires'      => null,
			'force_create' => false,
		);

		$args = wp_parse_args( $args, $defaults );

		// Validate user.
		if ( ! $args['user_id'] ) {
			return new WP_Error(
				'wtai_invalid_user',
				__( 'Invalid user ID.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		// Check if WooCommerce is active.
		if ( ! class_exists( 'WooCommerce' ) ) {
			return new WP_Error(
				'wtai_woocommerce_not_active',
				__( 'WooCommerce is not active', 'writetext-ai' ),
				array( 'status' => 500 )
			);
		}

		$existing_key = $this->get_existing_api_key( $args['user_id'], $args['description'] );

		$force_create = boolval( $args['force_create'] );

		if ( $existing_key && ! $force_create ) {
			return array(
				'success'        => true,
				'key_id'         => $existing_key->key_id,
				'description'    => $existing_key->description,
				'permissions'    => $existing_key->permissions,
				'user_id'        => $existing_key->user_id,
				'created_at'     => $existing_key->created_at,
				'already_exists' => true,
			);
		}

		// Remove all existing tokens with the same description before creating a new one.
		wtai_remove_rest_api_keys();

		// Use WooCommerce's built-in functions.
		$consumer_key    = 'ck_' . wc_rand_hash();
		$consumer_secret = 'cs_' . wc_rand_hash();

		// Insert into WooCommerce API keys table using WooCommerce's database functions.
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert(
			$wpdb->prefix . 'woocommerce_api_keys',
			array(
				'user_id'         => $args['user_id'],
				'description'     => sanitize_text_field( $args['description'] ),
				'permissions'     => sanitize_text_field( $args['permissions'] ),
				'consumer_key'    => wc_api_hash( $consumer_key ), // WooCommerce's hash function.
				'consumer_secret' => $consumer_secret,
				'truncated_key'   => substr( $consumer_key, -7 ),
				'last_access'     => null,
			),
			array(
				'%d', // user_id.
				'%s', // description.
				'%s', // permissions.
				'%s', // consumer_key (hashed).
				'%s', // consumer_secret.
				'%s', // truncated_key.
				'%s', // last_access.
			)
		);

		if ( false === $result ) {
			return new WP_Error(
				'wtai_database_error',
				__( 'Failed to create API key.', 'writetext-ai' ),
				array( 'status' => 500 )
			);
		}

		$key_id = $wpdb->insert_id;

		update_option( 'wtai_rest_api_key_id', $key_id );

		if ( wtai_is_development_environment() ) {
			update_option( 'wtai_rest_api_key', $consumer_key );
			update_option( 'wtai_rest_api_secret', $consumer_secret );
		}

		// Send token details to the API.
		$site_url = trailingslashit( site_url() );

		$rest_base_url = $site_url . 'wp-json/' . $this->namespace;
		$rest_base_url = trailingslashit( $rest_base_url );

		$api_payload = array(
			'restBaseUrl'              => $rest_base_url,
			'authenticationType'       => 'Basic',
			'authenticationParameters' => array(
				'username' => $consumer_key,
				'password' => $consumer_secret,
			),
		);

		$api_results = apply_filters( 'wtai_send_rest_api_auth_data_to_api', array(), $api_payload );

		if ( 200 !== $api_results['http_header'] ) {
			// Delete the API key.
			$this->delete_rest_token( $key_id );

			return array(
				'success'     => false,
				'key_id'      => '',
				'description' => '',
				'permissions' => '',
				'user_id'     => '',
				'created_at'  => '',
			);
		}

		return array(
			'success'     => true,
			'key_id'      => $key_id,
			'description' => $args['description'],
			'permissions' => $args['permissions'],
			'user_id'     => $args['user_id'],
			'created_at'  => current_time( 'mysql' ),
		);
	}

	/**
	 * Get existing API key with consumer key
	 *
	 * @param int    $user_id User ID.
	 * @param string $description Description.
	 */
	private function get_existing_api_key( $user_id, $description ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing_key = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT key_id, `description`, permissions, user_id, created_at FROM {$wpdb->prefix}woocommerce_api_keys 
			WHERE user_id = %d AND description = %s",
				$user_id,
				$description
			)
		);

		if ( ! $existing_key ) {
			return false;
		}

		return $existing_key;
	}

	/**
	 * Revoke REST API token
	 */
	public function revoke_rest_token() {
		if ( ! isset( $_GET['revoke-key'], $_GET['_wpnonce'] ) ) {
			return;
		}

		// Verify nonce.
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'revoke' ) ) {
			return;
		}

		if ( isset( $_GET['revoke-key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$revoke_key = absint( $_GET['revoke-key'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			$rest_api_key_id = get_option( 'wtai_rest_api_key_id' );
			$rest_api_key_id = absint( $rest_api_key_id );

			if ( $rest_api_key_id && $rest_api_key_id === $revoke_key ) {
				update_option( 'wtai_rest_api_key_id', '' );
			}
		}
	}

	/**
	 * Delete REST API token
	 *
	 * @param int $key_id Key ID.
	 */
	public function delete_rest_token( $key_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete(
			$wpdb->prefix . 'woocommerce_api_keys',
			array( 'key_id' => $key_id ),
		);

		update_option( 'wtai_rest_api_key_id', '' );
	}

	/**
	 * Log message
	 *
	 * @param string $message Message to log.
	 * @param string $log_file Log file name.
	 * @param bool   $seperate_log_by_date Whether to separate by date.
	 */
	public function log( $message, $log_file = 'writextai-rest.log', $seperate_log_by_date = true ) {
		if ( $this->is_logging_enabled() ) {
			if ( ! defined( 'WTAI_API_LOGGING' ) ) {
				define( 'WTAI_API_LOGGING', true );
			}

			do_action( 'wtai_record_logging', $message, $log_file, $seperate_log_by_date );
		}
	}

	/**
	 * Check if logging is enabled.
	 *
	 * @return bool Whether logging is enabled.
	 */
	public function is_logging_enabled() {
		$is_enabled = ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) || wtai_is_development_environment();
		return $is_enabled;
	}

	/**
	 * Get image
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function get_image( $request ) {
		$log_file   = 'writextai-rest-image.log';
		$do_logging = $this->is_logging_enabled();

		$record_id     = intval( $request->get_param( 'recordId' ) );
		$type          = sanitize_text_field( $request->get_param( 'type' ) );
		$store_id      = sanitize_text_field( $request->get_param( 'storeId' ) );
		$language      = sanitize_text_field( $request->get_param( 'language' ) );
		$with_alt_text = sanitize_text_field( $request->get_param( 'withAltText' ) );
		$with_template = sanitize_text_field( $request->get_param( 'withTemplate' ) );

		// Make boolean values.
		$with_alt_text = boolval( $with_alt_text );
		$with_template = boolval( $with_template );

		$accepted_types = $this->get_accepted_record_types();

		if ( $do_logging ) {
			$this->log( 'Record ID: ' . $record_id . ' Type: ' . $type . ' Language: ' . $language . ' Store ID: ' . $store_id . ' With Alt Text: ' . $with_alt_text . ' With Template: ' . $with_template, $log_file );
		}

		if ( ! $record_id ) {
			return new WP_Error( 'wtai_invalid_record_id', __( 'Invalid record ID.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		if ( ! in_array( $type, $accepted_types, true ) ) {
			return new WP_Error( 'wtai_invalid_type', __( 'Invalid record type.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		if ( ! $language ) {
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		// Check if store id is the same as our store id.
		$current_store_id = wtai_get_store_id();
		if ( $store_id !== $current_store_id ) {
			if ( $do_logging ) {
				$this->log( 'Invalid store ID ' . $store_id . ' for user ' . $user_email, $log_file );
			}

			return new WP_Error(
				'wtai_invalid_store_id',
				__( 'Invalid store ID.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$user_id = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

		$this->define_rest_api_constants( $user_id );

		$do_switch_back = false;
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = wtai_get_language_code_from_locale( $language );

			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;

				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );
			}

			$do_switch_back = true;
		}

		$results = array();

		if ( 'Product' === $type ) {
			$template_image_size = apply_filters( 'wtai_template_image_size', 'woocommerce_single' );

			// Get record featured image.
			$featured_image_id                 = get_post_thumbnail_id( $record_id );
			$featured_image_last_modified_date = '';
			if ( $featured_image_id ) {
				$featured_image_data = wp_get_attachment_image_src( $featured_image_id, $template_image_size );
				$featured_image_url  = $featured_image_data[0];

				$attachment_file                   = get_attached_file( $featured_image_id );
				$featured_image_last_modified_date = filemtime( $attachment_file );
				$featured_image_last_modified_date = $this->convert_datetime_to_gmt( $featured_image_last_modified_date );

				$results['images'][] = array(
					'imageId'      => strval( $featured_image_id ),
					'url'          => $featured_image_url,
					'lastModified' => $featured_image_last_modified_date,
				);
			}

			// Get alt text for product images.
			if ( $with_alt_text ) {
				// Get all product image ids.
				$product_image_ids = wtai_get_product_image( $record_id, true, true );

				foreach ( $product_image_ids as $record_image_id ) {
					$image_data = wp_get_attachment_image_src( $record_image_id, $template_image_size );
					$image_url  = $image_data[0];

					$attachment_file          = get_attached_file( $record_image_id );
					$last_image_modified_date = filemtime( $attachment_file );
					$last_image_modified_date = $this->convert_datetime_to_gmt( $last_image_modified_date );

					$results['imageAltTexts'][] = array(
						'imageId'      => strval( $record_image_id ),
						'url'          => $image_url,
						'lastModified' => $last_image_modified_date,
					);
				}
			}

			// Get template for product images.
			if ( $with_template ) {
				// Send images to the api used for templates.
				$template_image_urls = wtai_get_template_image_urls( $record_id, 'product', true, false );

				if ( $template_image_urls ) {
					if ( isset( $template_image_urls['featured_image'] ) && isset( $template_image_urls['featured_image']['imageId'] ) ) {
						$template_image_urls['featured_image']['lastModified'] = $featured_image_last_modified_date;

						$results['featuredImage'] = $template_image_urls['featured_image'];
					}

					if ( isset( $template_image_urls['gallery_images'] ) && is_array( $template_image_urls['gallery_images'] ) && ! empty( $template_image_urls['gallery_images'] ) && count( $template_image_urls['gallery_images'] ) > 0 ) {
						$parsed_gallery_images = array();
						foreach ( $template_image_urls['gallery_images'] as $gallery_image ) {
							$gallery_image_id                 = $gallery_image['imageId'];
							$gallery_image_last_modified_date = filemtime( get_attached_file( $gallery_image_id ) );
							$gallery_image_last_modified_date = $this->convert_datetime_to_gmt( $gallery_image_last_modified_date );

							$gallery_image['lastModified'] = $gallery_image_last_modified_date;

							$gallery_image['imageId'] = strval( $gallery_image_id );
							$parsed_gallery_images[]  = $gallery_image;
						}

						if ( $parsed_gallery_images && count( $parsed_gallery_images ) > 0 ) {
							$results['galleryImages'] = $parsed_gallery_images;
						}
					}
				}
			}
		} elseif ( 'Category' === $type ) {
			$template_image_size = apply_filters( 'wtai_template_image_size', 'large' );

			// Get main featured image attachment id.
			$featured_image_id = get_term_meta( $record_id, 'thumbnail_id', true );

			if ( $featured_image_id ) {
				$featured_image_data = wp_get_attachment_image_src( $featured_image_id, $template_image_size );
				$featured_image_url  = $featured_image_data[0];

				$attachment_file                   = get_attached_file( $featured_image_id );
				$featured_image_last_modified_date = filemtime( $attachment_file );
				$featured_image_last_modified_date = $this->convert_datetime_to_gmt( $featured_image_last_modified_date );

				$results['images'][] = array(
					'imageId'      => strval( $featured_image_id ),
					'url'          => $featured_image_url,
					'lastModified' => $featured_image_last_modified_date,
				);
			}

			// Get template for product images.
			if ( $with_template ) {
				// Send images to the api used for templates.
				$template_image_urls = wtai_get_template_image_urls( $record_id, 'category', true, false );

				if ( $template_image_urls ) {
					if ( isset( $template_image_urls['featured_image'] ) && isset( $template_image_urls['featured_image']['imageId'] ) ) {
						$template_image_urls['featured_image']['lastModified'] = $featured_image_last_modified_date;

						$results['featuredImage'] = $template_image_urls['featured_image'];
					}
				}
			}
		}

		if ( $do_switch_back ) {
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $locale_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$switch_lang->restore_lang();
			}
		}

		if ( ! $results ) {
			$results = array(
				'images' => array(),
			);
		}

		if ( $do_logging ) {
			$this->log( 'Results: > Record ID: ' . $record_id . ' Type: ' . $type . ' Language: ' . $language . ' Store ID: ' . $store_id . ' With Alt Text: ' . $with_alt_text . ' With Template: ' . $with_template . ' > Final Results: ' . print_r( $results, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		return new WP_REST_Response( $results, 200 );
	}

	/**
	 * Get image base64
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function get_image_base64( $request ) {
		$log_file   = 'writextai-rest-image-base64.log';
		$do_logging = $this->is_logging_enabled();

		$image_id = intval( $request->get_param( 'imageId' ) );

		if ( ! $image_id ) {
			return new WP_Error( 'wtai_invalid_image_id', __( 'Invalid image ID.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$attachment_file = get_attached_file( $image_id );

		if ( ! $attachment_file ) {
			return new WP_Error( 'wtai_invalid_image', __( 'Image not found.', 'writetext-ai' ), array( 'status' => 400 ) );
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

		$results = array(
			'id'   => $image_id,
			'data' => $image_data_formatted,
		);

		return new WP_REST_Response( $results, 200 );
	}

	/**
	 * Get accepted record types
	 *
	 * @return array Accepted record types.
	 */
	private function get_accepted_record_types() {
		return array( 'Product', 'Category' );
	}

	/**
	 * Convert datetime to GMT datetime format
	 *
	 * @param string $datetime Datetime to convert.
	 * @return string GMT datetime format.
	 */
	private function convert_datetime_to_gmt( $datetime ) {
		// Convert to mysql datetime format.
		$datetime = gmdate( 'Y-m-d H:i:s', $datetime );

		// Convert to GMT datetime format.
		$datetime = get_gmt_from_date( $datetime, 'Y-m-d\TH:i:s.v\Z' );
		return $datetime;
	}

	/**
	 * Get product data
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function record( $request ) {
		$log_file   = 'writextai-rest-record-data.log';
		$do_logging = $this->is_logging_enabled();

		// Get request data.
		$data = $request->get_json_params();

		$store_id   = $data['storeId'];
		$language   = $data['language'];
		$record_id  = $data['recordId'];
		$parameters = $data['parameters'];
		$type       = $data['type'];

		$accepted_types = $this->get_accepted_record_types();

		if ( $do_logging ) {
			$this->log( 'Store ID: ' . $store_id . ' Language: ' . $language . ' Record ID: ' . $record_id . ' Parameters: ' . print_r( $parameters, true ) . ' Type: ' . $type, $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		if ( ! in_array( $type, $accepted_types, true ) ) {
			if ( $do_logging ) {
				$this->log( 'Invalid record type ' . $type, $log_file );
			}

			return new WP_Error(
				'wtai_invalid_type',
				__( 'Invalid record type.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( ! $record_id ) {
			return new WP_Error( 'wtai_invalid_record_id', __( 'Invalid record ID.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		// Check if store id is the same as our store id.
		$current_store_id = wtai_get_store_id();
		if ( $store_id !== $current_store_id ) {
			if ( $do_logging ) {
				$this->log( 'Invalid store ID ' . $store_id . ' for record ID ' . $record_id, $log_file );
			}

			return new WP_Error(
				'wtai_invalid_store_id',
				__( 'Invalid store ID.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( ! $language ) {
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$user_id = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

		$this->define_rest_api_constants( $user_id );

		$do_switch_back = false;
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = wtai_get_language_code_from_locale( $language );

			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;

				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );
			}

			$do_switch_back = true;
		}

		$product_attributes           = array();
		$additional_product_data      = array();
		$representative_products_data = array();
		$category_product_names       = array();

		if ( 'Product' === $type ) {
			$product = wc_get_product( $record_id );

			if ( ! $product ) {
				return new WP_Error( 'wtai_invalid_product', __( 'Invalid product.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			$input_attrs     = isset( $parameters['attributes'] ) ? $parameters['attributes'] : array();
			$raw_input_attrs = $input_attrs;

			// Sanitize input attrs.
			foreach ( $input_attrs as $input_attr_index => $input_attr ) {
				$input_attrs[ $input_attr_index ] = sanitize_title( $input_attr );
			}

			$product_attrs = wtai_get_product_attr();

			$product_info = $product_attrs;
			unset( $product_info['attributes'] );
			$product_attrs = array_merge( $product_info, $product_attrs['attributes'] );
			foreach ( $product_attrs as $id => $attr ) {
				if ( false === strpos( 'attr-', $id ) ) {
					$old_value = $product_attrs[ $id ];
					unset( $product_attrs[ $id ] );
					$id                   = strtolower( str_replace( ' ', '-', $id ) );
					$product_attrs[ $id ] = $old_value;
				}

				if ( ! in_array( $id, $input_attrs, true ) ) {
					unset( $product_attrs[ $id ] );
				}
			}

			// Lets get attribuites per product.
			foreach ( $product_ids as $pid ) {
				$product_attr_info  = wtai_get_product_attr( $pid );
				$product_attributes = $product_attr_info['attributes'];

				foreach ( $product_attributes as $id => $attr ) {
					if ( false === strpos( 'attr-', $id ) ) {
						$id                   = 'attr-' . $id;
						$product_attrs[ $id ] = is_array( $attr ) ? $attr['name'] : $attr;
					}

					if ( ! in_array( $id, $input_attrs, true ) ) {
						unset( $product_attrs[ $id ] );
					}
				}
			}

			$attributes = wtai_get_product_attr( $record_id );

			foreach ( $attributes as $attribute_key => $attribute_value ) {
				if ( 'attributes' === $attribute_key ) {
					foreach ( $attribute_value as $attribute_child_key => $attribute_child_value ) {
						if ( false !== strpos( $attribute_child_key, 'pa_' ) ) {
							$attribute_child_key = str_replace( 'pa_', 'attr-', $attribute_child_key );
						} else {
							$attribute_child_key = 'attr-' . $attribute_child_key;
						}

						// Changed in_array to array_key_exists.
						if ( ( ! empty( $product_attrs ) && array_key_exists( $attribute_child_key, $product_attrs ) ) ) {
							if ( ( is_array( $attribute_child_value['options'] ) && ! empty( $attribute_child_value['options'] ) ) ||
							( ! is_array( $attribute_child_value['options'] ) && $attribute_child_value['options'] )
							) {
								$array_values = array(
									'Name'     => $attribute_child_value['name'],
									'IsCustom' => 'true',
								);
								if ( is_array( $attribute_child_value['options'] ) ) {
									$array_values['Values'] = $attribute_child_value['options'];
								} else {
									$array_values['Value'] = $attribute_child_value['options'];
								}
								if ( 'Price' !== $attribute_child_value['name'] ) {
									if ( isset( $array_values['Values'] ) ) {
										$array_values['Values'] = array_map(
											function ( $values ) {
												return $values;
											},
											$array_values['Values']
										);
									} else {
										$array_values['Value'] = esc_html( $array_values['Value'] );
									}
								}
								$product_attributes[] = $array_values;
							}
						}
					}
				} else {
					// Check case insensitive attribute key.
					$is_attr_found = false;
					foreach ( $product_attrs as $attr_key_c => $attr_value_c ) {
						if ( strtolower( $attr_value_c ) === strtolower( $attribute_key ) ) {
							$is_attr_found = true;
						}
					}

					if ( ( ! empty( $product_attrs ) && in_array( $attribute_key, $product_attrs, true ) ) || $is_attr_found ) {
						if ( ( is_array( $attribute_value ) && ! empty( $attribute_value ) ) ||
							( ! is_array( $attribute_value ) && $attribute_value )
						) {
							$product_attributes[] = array(
								'Name'     => $attribute_key,
								'Value'    => esc_html( $attribute_value ),
								'IsCustom' => 'false',
							);
						}
					}
				}
			}

			// Sort product attributes by "Name" key.
			usort(
				$product_attributes,
				function ( $a, $b ) {
					return strcasecmp( $a['Name'], $b['Name'] );
				}
			);

			$product_custom_fields = wtai_get_product_custom_field_and_values_by_product_id( $record_id );
			if ( ! empty( $product_custom_fields ) ) {
				// Loop through custom fields.
				foreach ( $product_custom_fields as $custom_field => $custom_field_value ) {
					if ( $raw_input_attrs ) {
						if ( in_array( $custom_field, $raw_input_attrs, true ) ) {
							// Lets pass the custom field to the API.
							$product_attributes[] = array(
								'Name'     => $custom_field,
								'Value'    => esc_html( $custom_field_value ),
								'IsCustom' => 'true',
							);
						}
					}
				}
			}

			if ( isset( $raw_input_attrs ) && in_array( 'product_tag', $raw_input_attrs, true ) ) {
				$product_tags = wtai_get_product_tags_by_product_id( $record_id );
				if ( ! empty( $product_tags ) ) {
					$product_attributes[] = array(
						'Name'     => 'Tags',
						'Value'    => implode( ', ', $product_tags ),
						'IsCustom' => 'true',
					);
				}
			}

			$product_type_api_mapping      = '';
			$product_type                  = '';
			$product_children_products_api = array();
			if ( ! $is_doing_bulk_generate ) {
				$product_data      = wtai_get_product_data( $record_id );
				$product_type      = $product_data && isset( $product_data['type'] ) ? $product_data['type'] : '';
				$is_virtual        = $product_data && isset( $product_data['is_virtual'] ) ? $product_data['is_virtual'] : false;
				$is_downloadable   = $product_data && isset( $product_data['is_downloadable'] ) ? $product_data['is_downloadable'] : false;
				$children_products = $product_data && isset( $product_data['children_products'] ) ? $product_data['children_products'] : array();
				$is_simple_bundle  = $product_data && isset( $product_data['is_simple_bundle'] ) ? $product_data['is_simple_bundle'] : false;

				$product_type_api_mapping = ( $product_type ) ? wtai_get_product_type_api_mapping( $product_type, $is_simple_bundle ) : '';

				$product_children_products_api = array();
				if ( ! empty( $children_products ) ) {
					foreach ( $children_products as $child_product ) {
						$product_children_products_api[] = array(
							'id'   => strval( $child_product['ID'] ),
							'name' => $child_product['name'],
						);
					}
				}
			}

			if ( '' !== $product_type_api_mapping ) {
				$additional_product_data['productType'] = $product_type_api_mapping;
			}

			if ( $is_downloadable ) {
				$additional_product_data['isDownloadable'] = true;
				$additional_product_data['isVirtual']      = true;
			} elseif ( $is_virtual ) {
				$additional_product_data['isVirtual']      = true;
				$additional_product_data['isDownloadable'] = false;
			} else {
				$additional_product_data['isDownloadable'] = false;
				$additional_product_data['isVirtual']      = false;
			}

			if ( $product_children_products_api && ! empty( $product_children_products_api ) ) {
				$additional_product_data['childProducts'] = $product_children_products_api;
			} else {
				$additional_product_data['childProducts'] = array();
			}

			// Categories.
			$product_categories = wtai_get_categories_for_product( $record_id );
			if ( ! empty( $product_categories ) ) {
				$additional_product_data['categories'] = $product_categories;
			}
		} elseif ( 'Category' === $type ) {
			$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

			$has_product_names = isset( $parameters['hasProductNames'] ) ? boolval( $parameters['hasProductNames'] ) : false;

			$template_image_size = apply_filters( 'wtai_template_image_size', 'large' );

			// Get current representative product ids.
			$representative_product_ids = wtai_get_representative_products( $record_id );

			if ( ! $representative_product_ids ) {
				$representative_product_ids = wtai_get_random_category_product_ids( $record_id, 5 );
			}

			if ( $representative_product_ids ) {
				foreach ( $representative_product_ids as $rep_prod_id ) {
					if ( $rep_prod_id ) {
						$use_rep_product = false;
						if ( wtai_is_multilingual_plugin_active() ) {
							$product_language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $rep_prod_id ) );
							$product_language = str_replace( '_', '-', $product_language );

							if ( $product_language === $language ) {
								$use_rep_product = true;
							}
						} else {
							$use_rep_product = true;
						}

						if ( $use_rep_product ) {
							$rep_prod_featured_image_id  = get_post_thumbnail_id( $rep_prod_id );
							$rep_prod_featured_image_url = wp_get_attachment_url( $rep_prod_featured_image_id );

							$rep_product_title      = ( isset( $global_rule_fields['maxNameLength'] ) ) ? substr( get_the_title( $rep_prod_id ), 0, $global_rule_fields['maxNameLength'] ) : get_the_title( $rep_prod_id );
							$rep_product_meta_value = wtai_get_meta_values( $rep_prod_id, array( 'product_description' ) );
							$rep_product_desc       = $rep_product_meta_value['product_description'];

							$rep_product_data = array(
								'id'          => (string) $rep_prod_id,
								'name'        => $rep_product_title,
								'description' => $rep_product_desc,
							);

							if ( $rep_prod_featured_image_id ) {
								$rep_product_image_data   = wp_get_attachment_image_src( $rep_prod_featured_image_id, $template_image_size );
								$rep_product_image_url    = $rep_product_image_data[0];
								$rep_product_image_width  = $rep_product_image_data[1];
								$rep_product_image_height = $rep_product_image_data[2];

								$rep_product_data['image']       = (string) $rep_prod_featured_image_id;
								$rep_product_data['imageUrl']    = $rep_product_image_url;
								$rep_product_data['imageSize']   = $template_image_size;
								$rep_product_data['imageWidth']  = $rep_product_image_width;
								$rep_product_data['imageHeight'] = $rep_product_image_height;
							}

							$representative_products_data[] = $rep_product_data;
						}
					}
				}
			}

			// Get product names for keyword optimization.
			if ( $has_product_names ) {
				$max_name_length = isset( $global_rule_fields['maxNameLength'] ) ? $global_rule_fields['maxNameLength'] : 0;

				$category_product_names = wtai_get_random_category_product_names( $record_id, 100, $max_name_length );
			}
		}

		if ( $do_switch_back ) {
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $locale_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$switch_lang->restore_lang();
			}
		}

		$results = array();
		if ( 'Product' === $type ) {
			$results = array(
				'attributes' => $product_attributes,
			);

			if ( ! empty( $additional_product_data ) ) {
				// Merge additional product data with results.
				$results = array_merge( $results, $additional_product_data );
			}
		} elseif ( 'Category' === $type ) {
			$results = array(
				'products'     => $representative_products_data,
				'productNames' => $category_product_names,
			);
		}

		if ( $do_logging ) {
			$this->log( 'Results: > Record ID: ' . $record_id . ' > Type: ' . $type . ' > Final Results: ' . print_r( $results, true ), $log_file ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		}

		return new WP_REST_Response( $results, 200 );
	}

	/**
	 * Check valid pages to allow API key access.
	 */
	private function is_valid_page_to_allow_api_key_access() {
		$is_valid_page = false;

		if ( ! is_admin() ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		$writetext_pages = array(
			'write-text-ai',
			'write-text-ai-settings',
		);

		if ( in_array( $page, $writetext_pages, true ) ) {
			$is_valid_page = true;
		}

		$is_doing_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ? true : false;

		// Check if valid ajax page request.
		if ( $is_doing_ajax && defined( 'WTAI_DOING_AJAX' ) && WTAI_DOING_AJAX ) {
			// phpcs:ignore WordPress.Security.NonceVerification
			$ajax_action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';
			if ( 'wtai_get_async_modals' === $ajax_action || 'wtai_generate_text' === $ajax_action || 'wtai_transfer_grid_text_v2' === $ajax_action ) {
				$is_valid_page = true;
			}
		}

		return $is_valid_page;
	}

	/**
	 * Get client IP address.
	 */
	private function get_client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = isset( $_SERVER['HTTP_CLIENT_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) ) : '';
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ip = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) : '';
		}
		$ips = explode( ',', $ip );

		return $ips[0];
	}

	/**
	 * Get stores and languages list
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function get_stores_languages( $request ) {
		if ( ! $request ) {
			$request = null;
		}

		$log_file   = 'writextai-rest-stores-languages.log';
		$do_logging = $this->is_logging_enabled();

		$stores_languages = array();

		// Check if using wpml, if yes get all available languages.
		$languages = wtai_get_available_languages( false );

		$current_store_id = wtai_get_store_id();

		$output = array(
			'storeIds'  => array( $current_store_id ),
			'languages' => $languages,
		);

		return new WP_REST_Response( $output, 200 );
	}

	/**
	 * Get products
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function get_products( $request ) {
		// Sorted by created date asc.

		$log_file   = 'writextai-rest-product.log';
		$do_logging = $this->is_logging_enabled();

		$page      = intval( $request->get_param( 'page' ) );
		$page_size = intval( $request->get_param( 'pageSize' ) );
		$from_date = sanitize_text_field( $request->get_param( 'fromDate' ) );
		$store_id  = sanitize_text_field( $request->get_param( 'storeId' ) );
		$language  = sanitize_text_field( $request->get_param( 'language' ) );

		$current_store_id = wtai_get_store_id();

		if ( $page <= 0 ) {
			$page = 1;
		}

		if ( $page_size <= 0 ) {
			$page_size = 20;
		}

		if ( $do_logging ) {
			$this->log( 'Page: ' . $page . ' Page Size: ' . $page_size . ' From Date: ' . $from_date . ' Store ID: ' . $store_id . ' Language: ' . $language, $log_file );
		}

		if ( $store_id !== $current_store_id ) {
			if ( $do_logging ) {
				$this->log( 'Invalid store ID ' . $store_id, $log_file );
			}

			return new WP_Error(
				'wtai_invalid_store_id',
				__( 'Invalid store ID.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( ! $language ) {
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		// Check if using wpml, if yes get all available languages.
		$languages = wtai_get_available_languages( false );

		if ( ! in_array( $language, $languages, true ) ) {
			return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$do_switch_back = false;
		$language_code  = '';
		$is_wpml        = false;
		$is_polylang    = false;
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = wtai_get_language_code_from_locale( $language );

			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $language_code );

				$is_polylang = true;
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;

				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );

				$is_wpml = true;
			}

			$do_switch_back = true;
		}

		$post_statuses = array( 'publish', 'draft', 'private', 'future', 'pending' );

		$results = array();
		$error   = array();

		if ( $is_wpml ) {
			global $wpdb;

			// Build complete query with pagination.
			$offset = ( $page - 1 ) * $page_size;

			$query = "
				SELECT p.ID
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->prefix}icl_translations icl ON p.ID = icl.element_id
				WHERE p.post_type = 'product' 
				AND p.post_status IN ('" . implode( "','", array_map( 'esc_sql', $post_statuses ) ) . "')
				AND icl.language_code = %s
				AND icl.element_type = 'post_product'
			";

			if ( $from_date ) {
				$from_date_converted = $this->convert_from_date_to_mysql_datetime( $from_date );

				$query .= $wpdb->prepare( ' AND p.post_modified > %s', $from_date_converted );
			}

			// Assign the query to the count query without the LIMIT and OFFSET.
			$count_query = $query;

			$query .= ' ORDER BY p.post_modified ASC LIMIT %d OFFSET %d';

			//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$product_ids = $wpdb->get_col( $wpdb->prepare( $query, $language_code, $page_size, $offset ) );

			// Get total count for pagination.
			$count_query = str_replace( 'SELECT p.ID', 'SELECT COUNT(p.ID)', $count_query );

			//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total       = $wpdb->get_var( $wpdb->prepare( $count_query, $language_code ) );
			$total_pages = ceil( $total / $page_size );
		} else {
			$query_args = array(
				'post_type'      => 'product',
				'post_status'    => $post_statuses,
				'posts_per_page' => $page_size,
				'paged'          => $page,
				'orderby'        => 'modified',
				'order'          => 'ASC',
				'fields'         => 'ids',
			);

			if ( $from_date ) {
				$from_date_converted = $this->convert_from_date_to_mysql_datetime( $from_date );

				$query_args['date_query'] = array(
					'after'     => $from_date_converted,
					'column'    => 'post_modified',
					'inclusive' => false,
				);
			}

			if ( $is_polylang ) {
				$query_args['lang'] = $language_code;
			}

			$products = new WP_Query( $query_args );

			$product_ids = $products->get_posts();

			$total_pages = $products->max_num_pages;
		}

		$fields = apply_filters( 'wtai_fields', array() );
		$fields = array_keys( $fields );

		if ( $product_ids ) {
			foreach ( $product_ids as $product_id ) {
				$product = wc_get_product( $product_id );

				$product_name       = $product->get_name();
				$sku                = $product->get_sku();
				$last_modified_date = $product->get_date_modified();
				$date_created       = $product->get_date_created();

				$date = $last_modified_date ? $last_modified_date : $date_created;

				$date_gmt = get_gmt_from_date( $date, 'Y-m-d\TH:i:s.v\Z' );

				$product_url  = $product->get_permalink();
				$category_ids = $product->get_category_ids();

				// Make the category ids as an array of strings.
				$category_ids_strings = array_map( 'strval', $category_ids );

				$product_language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ), false );
				$product_language = str_replace( '_', '-', str_replace( '_formal', '', $product_language ) );
				$product_language = str_replace( '_', '-', str_replace( '_informal', '', $product_language ) );

				$product_values = wtai_get_meta_values( $product_id, $fields );

				$page_title          = isset( $product_values['page_title'] ) ? $product_values['page_title'] : '';
				$page_description    = isset( $product_values['page_description'] ) ? $product_values['page_description'] : '';
				$product_excerpt     = isset( $product_values['product_excerpt'] ) ? $product_values['product_excerpt'] : '';
				$product_description = isset( $product_values['product_description'] ) ? $product_values['product_description'] : '';
				$open_graph_text     = isset( $product_values['open_graph'] ) ? $product_values['open_graph'] : '';

				$results[] = array(
					'recordId'           => strval( $product_id ),
					'language'           => $product_language,
					'storeId'            => $current_store_id,
					'name'               => $product_name,
					'pageTitle'          => $page_title,
					'pageDescription'    => $page_description,
					'excerpt'            => $product_excerpt,
					'openGraphText'      => $open_graph_text,
					'productDescription' => $product_description,
					'sku'                => $sku,
					'url'                => $product_url,
					'categoryRecordIds'  => $category_ids_strings,
					'date'               => $date_gmt,
				);
			}
		}

		if ( $do_switch_back ) {
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $locale_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$switch_lang->restore_lang();
			}
		}

		$output = array(
			'data'      => $results,
			'pageCount' => $total_pages,
		);

		if ( $error ) {
			$output['error'] = $error;
		}

		return new WP_REST_Response( $output, 200 );
	}

	/**
	 * Get categories
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function get_categories( $request ) {
		// Sorted by created date asc.

		$log_file   = 'writextai-rest-category.log';
		$do_logging = $this->is_logging_enabled();

		$page      = intval( $request->get_param( 'page' ) );
		$page_size = intval( $request->get_param( 'pageSize' ) );
		$store_id  = sanitize_text_field( $request->get_param( 'storeId' ) );
		$language  = sanitize_text_field( $request->get_param( 'language' ) );

		$current_store_id = wtai_get_store_id();

		if ( $page <= 0 ) {
			$page = 1;
		}

		if ( $page_size <= 0 ) {
			$page_size = 20;
		}

		if ( $do_logging ) {
			$this->log( 'Page: ' . $page . ' Page Size: ' . $page_size . ' Store ID: ' . $store_id . ' Language: ' . $language, $log_file );
		}

		if ( $store_id !== $current_store_id ) {
			if ( $do_logging ) {
				$this->log( 'Invalid store ID ' . $store_id, $log_file );
			}

			return new WP_Error(
				'wtai_invalid_store_id',
				__( 'Invalid store ID.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( ! $language ) {
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		// Check if using wpml, if yes get all available languages.
		$languages = wtai_get_available_languages( false );

		if ( ! in_array( $language, $languages, true ) ) {
			return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$do_switch_back = false;
		$language_code  = '';
		$is_wpml        = false;
		$is_polylang    = false;
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = wtai_get_language_code_from_locale( $language );

			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $language_code );

				$is_polylang = true;
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				global $sitepress;

				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );

				$is_wpml = true;
			}

			$do_switch_back = true;
		}

		$results = array();
		$error   = array();

		if ( $is_wpml ) {
			global $wpdb;

			// Build complete query with pagination.
			$offset = ( $page - 1 ) * $page_size;

			$query = "
				SELECT t.term_id
				FROM {$wpdb->terms} t
				INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
				INNER JOIN {$wpdb->prefix}icl_translations icl ON t.term_id = icl.element_id
				WHERE tt.taxonomy = 'product_cat'
				AND icl.language_code = %s
				AND icl.element_type = 'tax_product_cat'
			";

			// Assign the query to the count query without the LIMIT and OFFSET.
			$count_query = $query;

			$query .= ' ORDER BY t.term_id ASC LIMIT %d OFFSET %d';

			// Prepare parameters - adjust if you add date filtering.
			//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$term_ids = $wpdb->get_col( $wpdb->prepare( $query, $language_code, $page_size, $offset ) );

			// Get total count for pagination.
			$count_query = str_replace( 'SELECT t.term_id', 'SELECT COUNT(DISTINCT t.term_id)', $count_query );

			$count_params = array( $language_code );

			//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total       = $wpdb->get_var( $wpdb->prepare( $count_query, $language_code ) );
			$total_pages = ceil( $total / $page_size );
		} else {
			$query_args = array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => $page_size,
				'offset'     => ( $page - 1 ) * $page_size,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'fields'     => 'ids',
			);

			if ( $is_polylang ) {
				$query_args['lang'] = $language_code;
			}

			$term_query = new WP_Term_Query( $query_args );
			$term_ids   = $term_query->get_terms();

			// Calculate total pages.
			$count_args = $query_args;
			unset( $count_args['number'], $count_args['offset'] );
			$count_args['fields'] = 'count';
			$count_query          = new WP_Term_Query( $count_args );
			$total                = $count_query->get_terms();
			$total                = is_array( $total ) ? count( $total ) : 0;
			$total_pages          = ceil( $total / $page_size );
		}

		$fields = apply_filters( 'wtai_category_fields', array() );
		$fields = array_keys( $fields );

		if ( $term_ids ) {
			foreach ( $term_ids as $term_id ) {
				$term = get_term( $term_id, 'product_cat' );

				$category_name = $term->name;
				$term_url      = get_term_link( intval( $term_id ), 'product_cat' );

				if ( is_wp_error( $term_url ) ) {
					$term_url = '';
				}

				$category_language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $term_id, false );
				$category_language = str_replace( '_', '-', str_replace( '_formal', '', $category_language ) );
				$category_language = str_replace( '_', '-', str_replace( '_informal', '', $category_language ) );

				$category_values = wtai_get_category_values( $term_id );

				$page_title           = isset( $category_values['page_title'] ) ? $category_values['page_title'] : '';
				$page_description     = isset( $category_values['page_description'] ) ? $category_values['page_description'] : '';
				$category_description = isset( $product_values['category_description'] ) ? $product_values['category_description'] : '';
				$open_graph_text      = isset( $product_values['open_graph'] ) ? $product_values['open_graph'] : '';

				$results[] = array(
					'recordId'            => strval( $term_id ),
					'language'            => $category_language,
					'storeId'             => $current_store_id,
					'name'                => $category_name,
					'pageTitle'           => $page_title,
					'pageDescription'     => $page_description,
					'openGraphText'       => $open_graph_text,
					'categoryDescription' => $category_description,
					'url'                 => $term_url,
					'date'                => null,
				);
			}
		}

		if ( $do_switch_back ) {
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $locale_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$switch_lang->restore_lang();
			}
		}

		$output = array(
			'data'      => $results,
			'pageCount' => $total_pages,
		);

		if ( $error ) {
			$output['error'] = $error;
		}

		return new WP_REST_Response( $output, 200 );
	}

	/**
	 * Convert from date to MySQL datetime.
	 *
	 * @param string $from_date From date.
	 * @return string MySQL datetime.
	 */
	private function convert_from_date_to_mysql_datetime( $from_date ) {
		$from_date_timestamp = strtotime( get_date_from_gmt( $from_date, 'Y-m-d H:i:s' ) );
		$from_date_converted = gmdate( 'Y-m-d H:i:s', $from_date_timestamp );

		return $from_date_converted;
	}

	/**
	 * Format REST error responses as { error: { code, message } }.
	 *
	 * @param WP_REST_Response $response Result to send to the client.
	 * @param WP_REST_Server   $server   Server instance.
	 * @param WP_REST_Request  $request  Request used to generate the response.
	 * @return WP_REST_Response
	 */
	public function format_rest_error_response( $response, $server, $request ) {
		$route = ltrim( $request->get_route(), '/' );
		if ( strpos( $route, $this->namespace ) !== 0 ) {
			return $response;
		}

		$status = $response->get_status();
		if ( $status < 400 ) {
			return $response;
		}

		$data = $response->get_data();
		if ( ! is_array( $data ) || ! isset( $data['code'], $data['message'] ) ) {
			return $response;
		}

		$response->set_data(
			array(
				'error' => array(
					'code'    => $data['code'],
					'message' => $data['message'],
				),
			)
		);

		return $response;
	}
}

global $wtai_rest;
$wtai_rest = new WTAI_Rest();
