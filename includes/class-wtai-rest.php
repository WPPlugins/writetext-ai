<?php
/**
 * WTAI REST API class.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

require_once __DIR__ . '/functions-system-meta.php';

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
		add_action( 'template_redirect', array( $this, 'serve_managed_llms' ), 0 );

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

		// Version status endpoint.
		register_rest_route(
			$namespace,
			'/versionstatus',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_plugin_status' ),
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

		// Storefront llms.txt read and conditional publication share the existing connection auth.
		register_rest_route(
			$namespace,
			'/llms',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'handle_llms' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'handle_llms' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
				),
			)
		);

		// Set language-country mapping endpoint.
		register_rest_route(
			$namespace,
			'/set-language-country',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'set_language_country' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Store info endpoint.
		register_rest_route(
			$namespace,
			'/storeinfo',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_store_info' ),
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

		// Related products endpoint.
		register_rest_route(
			$namespace,
			'/related-products',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_related_products' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(
						'page'     => array(
							'type'        => array( 'integer', 'string' ),
							'default'     => 1,
							'description' => __( 'Page number, starting at 1. Defaults to 1.', 'writetext-ai' ),
						),
						'pageSize' => array(
							'type'        => array( 'integer', 'string' ),
							'default'     => 5,
							'description' => __( 'Number of related products per page. Defaults to 5.', 'writetext-ai' ),
						),
						'recordId' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'required'    => true,
							'description' => __( 'WooCommerce product ID.', 'writetext-ai' ),
						),
						'language' => array(
							'type'        => 'string',
							'minLength'   => 1,
							'required'    => true,
							'description' => __( 'Product locale from stores-languages.', 'writetext-ai' ),
						),
						'storeId'  => array(
							'type'        => 'string',
							'minLength'   => 1,
							'required'    => true,
							'description' => __( 'Store ID from stores-languages.', 'writetext-ai' ),
						),
					),
				),
			)
		);

		// Standard WordPress content endpoint.
		register_rest_route(
			$namespace,
			'/content',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_content' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Aggregate record counts endpoint.
		register_rest_route(
			$namespace,
			'/totalCounts',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_total_counts' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Product attributes endpoint.
		register_rest_route(
			$namespace,
			'/product-attributes',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_product_attributes' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(
						'scope'    => array(
							'type' => 'string',
							'enum' => array( 'global' ),
						),
						'language' => array(
							'description' => __( 'Filter by a locale from stores-languages. Omit to include all languages.', 'writetext-ai' ),
							'type'        => 'string',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'upsert_product_attribute' ),
					'permission_callback' => array( $this, 'validate_api_access' ),
					'args'                => array(),
				),
			)
		);

		// Category representative products endpoint.
		register_rest_route(
			$namespace,
			'/representative-products',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_representative_products' ),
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

		$api_token          = get_option( 'wtai_api_token', '' );
		$is_token_expired   = wtai_token_is_flagged_as_expired() || ( '' !== $api_token && ! wtai_is_token_active() );
		$connection_renewed = false;
		if ( $is_token_expired ) {
			$connection_renewed = wtai_try_renew_connection_token();
		}

		if ( $is_token_expired && ! $connection_renewed ) {
			return new WP_Error(
				'wtai_token_expired',
				__( 'The FrontReady connection token has expired.', 'writetext-ai' ),
				array( 'status' => 401 )
			);
		}

		// Return simple success response.
		return new WP_REST_Response(
			array(
				'success' => true,
				'renewed' => $connection_renewed,
			),
			200
		);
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

		$auto_transfer_user = wtai_get_authorized_rest_user_id();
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
	 * Get the installed plugin and environment versions.
	 *
	 * @return array Version information for the connected store.
	 */
	public function get_plugin_status() {
		$seo_data = wtai_get_active_seo_data();

		return array(
			'wp_version'          => wtai_get_wp_version(),
			'wtai_version'        => wtai_get_version(),
			'php_version'         => phpversion(),
			'woocommerce_version' => wtai_get_woocommerce_version(),
			'seo_source'          => $seo_data['source'],
			'seo_version'         => $seo_data['version'],
		);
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
		$user_email   = wtai_get_authorized_rest_user_email();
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

		// Use the authorized REST user selected in the plugin settings.
		$user = wtai_get_authorized_rest_user();
		if ( ! $user ) {
			if ( $do_logging ) {
				$this->log( 'Invalid authorized REST user for transfer request.', $log_file );
			}

			return new WP_Error(
				'wtai_invalid_user',
				__( 'Invalid authorized REST user.', 'writetext-ai' ),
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
			$this->log_transfer_outcome( $log_file, $record_type, 0, 'failed', 'wtai_invalid_language' );
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$language_code = $language;

		$do_switch_back = false;
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = $this->get_rest_language_source_code( $language );

			if ( '' === $language_code ) {
				$this->log_transfer_outcome( $log_file, $record_type, 0, 'failed', 'wtai_language_not_found' );
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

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

		$success             = array();
		$failed              = array();
		$skipped             = array();
		$error_reasons       = array();
		$error_details       = array();
		$skip_reasons        = array();
		$failure_log_details = array();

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

					$api_alt_result_values = apply_filters( 'wtai_get_alt_text_for_images', array(), $record_id, $all_image_ids, false, true );
					if ( is_wp_error( $api_alt_result_values ) ) {
						$error_data = $api_alt_result_values->get_error_data();
						foreach ( $all_record_ids as $failed_id ) {
							$failed[]                    = $failed_id;
							$error_reasons[ $failed_id ] = $api_alt_result_values->get_error_code();
							if ( is_array( $error_data ) ) {
								$error_details[ $failed_id ] = array(
									'resource' => sanitize_key( $error_data['resource'] ?? 'unknown' ),
									'status'   => intval( $error_data['status'] ?? 0 ),
								);
							}
						}
						continue;
					}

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
							);
						}
					}
				}

				// Do transfer process for each record.
				$api_result_values = apply_filters(
					'wtai_generate_product_text',
					array(),
					implode( ',', $all_record_ids ),
					array(
						'fields'       => $wtai_fields_converted,
						'return_error' => true,
					)
				);
				if ( is_wp_error( $api_result_values ) ) {
					$error_data = $api_result_values->get_error_data();
					foreach ( $all_record_ids as $failed_id ) {
						$failed[]                    = $failed_id;
						$error_reasons[ $failed_id ] = $api_result_values->get_error_code();
						if ( is_array( $error_data ) ) {
							$error_details[ $failed_id ] = array(
								'resource' => sanitize_key( $error_data['resource'] ?? 'unknown' ),
								'status'   => intval( $error_data['status'] ?? 0 ),
							);
						}
					}
					continue;
				}

				// Do not write alt text locally until both requested content reads have succeeded.
				if ( $api_alt_results ) {
					$api_alt_transfer_results = apply_filters( 'wtai_save_alt_text_for_image_batch_api', array(), $batch_image_data );
					if ( 200 !== intval( $api_alt_transfer_results['http_header'] ?? 0 ) ) {
						foreach ( $all_record_ids as $failed_id ) {
							$failed[]                          = $failed_id;
							$error_reasons[ $failed_id ]       = 'wtai_image_alt_text_write_failed';
							$failure_log_details[ $failed_id ] = array(
								'resource' => 'image_alt_text',
								'status'   => intval( $api_alt_transfer_results['http_header'] ?? 0 ),
							);
						}
						continue;
					}
					do_action( 'wtai_transfer_save_alt_texts', $api_alt_results, 0 );
				}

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
							$field_value = $api_results[ $record_id ][ $field_key ]['output'] ?? '';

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
								if ( 200 !== intval( $api_transfer_results['http_header'] ?? 0 ) ) {
									$failed[]                          = $record_id;
									$error_reasons[ $record_id ]       = 'wtai_generated_text_write_failed';
									$failure_log_details[ $record_id ] = array(
										'resource' => 'generated_text',
										'status'   => intval( $api_transfer_results['http_header'] ?? 0 ),
									);
									continue;
								}
							}

							// Record last date activity.
							wtai_record_product_last_activity( $record_id, 'transfer' );

							// Add record to success array.
							$success[] = $record_id;
						} else {
							$skipped[]                  = $record_id;
							$skip_reasons[ $record_id ] = empty( $fields ) && empty( $record['imageIds'] ) ? 'no_fields_or_images_requested' : 'no_generated_content_for_requested_fields';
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
					'return_error'         => true,
				);

				$api_result_values = apply_filters( 'wtai_generate_category_text', array(), implode( ',', $all_record_ids ), $api_status_fields );
				if ( is_wp_error( $api_result_values ) ) {
					$error_data = $api_result_values->get_error_data();
					foreach ( $all_record_ids as $failed_id ) {
						$failed[]                    = $failed_id;
						$error_reasons[ $failed_id ] = $api_result_values->get_error_code();
						if ( is_array( $error_data ) ) {
							$error_details[ $failed_id ] = array(
								'resource' => sanitize_key( $error_data['resource'] ?? 'unknown' ),
								'status'   => intval( $error_data['status'] ?? 0 ),
							);
						}
					}
					continue;
				}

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
						$category_field_write_failed = false;
						foreach ( $wtai_fields_converted_for_saving as $field_key ) {
							$field_value = $api_results[ $record_id ][ $field_key ]['output'] ?? '';

							if ( $field_value ) {
								if ( ! wtai_save_category_field_value( $record_id, $field_key, $field_value ) ) {
									$category_field_write_failed = true;
									$error_details[ $record_id ] = array(
										'resource' => 'page_title' === $field_key ? 'category_meta_title' : ( 'page_description' === $field_key ? 'category_meta_description' : 'category_content' ),
										'status'   => 409,
									);
									break;
								}

								$has_transferred_text_fields = true;
							}
						}
						if ( $category_field_write_failed ) {
							$failed[]                    = $record_id;
							$error_reasons[ $record_id ] = 'wtai_category_field_write_failed';
							continue;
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
							if ( 200 !== intval( $api_transfer_results['http_header'] ?? 0 ) ) {
								$failed[]                              = $record_id;
								$error_reasons[ $record_id ]           = 'wtai_generated_text_write_failed';
									$failure_log_details[ $record_id ] = array(
										'resource' => 'generated_text',
										'status'   => intval( $api_transfer_results['http_header'] ?? 0 ),
									);
									continue;
							}

							$success[] = $record_id;
						} else {
							$skipped[]                  = $record_id;
							$skip_reasons[ $record_id ] = empty( $fields ) ? 'no_fields_requested' : 'no_generated_content_for_requested_fields';
						}
					} else {
						$failed[] = $record_id;
					}
				}
			}
		}
		foreach ( array_unique( $failed ) as $record_id ) {
			$this->log_transfer_outcome( $log_file, $record_type, $record_id, 'failed', $error_reasons[ $record_id ] ?? 'record_missing_or_trashed', array_merge( $failure_log_details[ $record_id ] ?? array(), $error_details[ $record_id ] ?? array() ) );
		}
		foreach ( array_unique( $skipped ) as $record_id ) {
			$this->log_transfer_outcome( $log_file, $record_type, $record_id, 'skipped', $skip_reasons[ $record_id ] ?? 'no_generated_content_for_requested_fields' );
		}
		if ( is_multisite() ) {
			$output = array(
				'storeIds' => array(
					$current_store_id => array(
						'success'      => $success,
						'failed'       => $failed,
						'errorReasons' => $error_reasons,
						'errorDetails' => $error_details,
						'skipped'      => $skipped,
					),
				),
				'language' => $language_code,
			);
		} elseif ( wtai_is_multilingual_plugin_active() ) {
			$output = array(
				'languages' => array(
					$language => array(
						'success'      => $success,
						'failed'       => $failed,
						'errorReasons' => $error_reasons,
						'errorDetails' => $error_details,
						'skipped'      => $skipped,
					),
				),
			);
		} else {
			$output = array(
				'success'      => $success,
				'failed'       => $failed,
				'errorReasons' => $error_reasons,
				'errorDetails' => $error_details,
				'skipped'      => $skipped,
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

		if ( ! wtai_current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'wtai_insufficient_permissions', __( 'You do not have permission to create REST API tokens.', 'writetext-ai' ), array( 'status' => 403 ) );
		}

		if ( ! $this->is_valid_page_to_allow_api_key_access() ) {
			return new WP_Error( 'wtai_invalid_page', __( 'Invalid page to allow API key access.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );

		// Default parameters.
		$defaults = array(
			'user_id'           => $auto_transfer_user,
			'description'       => $this->api_key_description,
			'permissions'       => 'read_write',
			'expires'           => null,
			'force_create'      => false,
			'connection_url_id' => '',
		);

		$args = wp_parse_args( $args, $defaults );
		if ( $args['connection_url_id'] && wtai_get_site_uid() !== $args['connection_url_id'] ) {
			return new WP_Error( 'wtai_connection_changed', __( 'The webshop connection changed. Please try again.', 'writetext-ai' ) );
		}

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
			// Repair a missing or stale stored key ID when a matching API key already exists.
			update_option( 'wtai_rest_api_key_id', $existing_key->key_id );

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

		$api_results = apply_filters( 'wtai_send_rest_api_auth_data_to_api', array(), $api_payload, $args['connection_url_id'] );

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
	 * Log a transfer failure or skip without request payloads or generated content.
	 *
	 * @param string $log_file Destination log file.
	 * @param string $record_type Record type.
	 * @param int    $record_id Record ID, or zero for request validation.
	 * @param string $operation Failed or skipped.
	 * @param string $reason Diagnostic code.
	 * @param array  $details Whitelisted diagnostic details.
	 */
	private function log_transfer_outcome( $log_file, $record_type, $record_id, $operation, $reason, $details = array() ) {
		if ( ! $this->is_logging_enabled() ) {
			return;
		}

		$entry = array(
			'recordType' => sanitize_key( $record_type ),
			'recordId'   => substr( sanitize_text_field( strval( $record_id ) ), 0, 64 ),
			'operation'  => sanitize_key( $operation ),
			'reason'     => substr( sanitize_key( strval( $reason ) ), 0, 100 ),
		);
		foreach ( array( 'attributeKey', 'resource' ) as $key ) {
			if ( isset( $details[ $key ] ) ) {
				$entry[ $key ] = substr( sanitize_key( $details[ $key ] ), 0, 100 );
			}
		}
		if ( isset( $details['status'] ) ) {
			$entry['status'] = intval( $details['status'] );
		}
		if ( isset( $details['message'] ) ) {
			$entry['message'] = substr( sanitize_text_field( $details['message'] ), 0, 512 );
		}

		$this->log( 'Transfer outcome ' . wp_json_encode( $entry ), $log_file );
	}

	/**
	 * Describe an attribute outcome while redacting transferred values from errors.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $result Internal attribute result.
	 * @param array $update Normalized attribute input.
	 */
	private function log_product_attribute_outcome( $product_id, $result, $update ) {
		$operation = $result['operation'] ?? '';
		if ( ! $this->is_logging_enabled() || ! in_array( $operation, array( 'error', 'skipped', 'unchanged' ), true ) ) {
			return;
		}

		$reason  = $result['error_code'] ?? ( 'error' === $operation ? 'attribute_write_failed' : ( 'unchanged' === $operation ? 'value_unchanged' : 'builtin_transfer_not_allowed' ) );
		$message = $result['message'] ?? ( 'skipped' === $operation ? 'Only ean can be transferred among built-in attributes.' : '' );
		foreach ( array_merge( (array) ( $result['value'] ?? array() ), $update['term_values'] ?? array() ) as $value ) {
			if ( is_scalar( $value ) && '' !== strval( $value ) ) {
				$message = str_replace( strval( $value ), '[redacted]', $message );
			}
		}

		$this->log_transfer_outcome(
			'writextai-rest-product-attributes.log',
			'product_attributes',
			$product_id,
			'error' === $operation ? 'failed' : 'skipped',
			$reason,
			array(
				'attributeKey' => $result['key'] ?? '',
				'message'      => $message,
			)
		);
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

		// Make boolean values. FILTER_VALIDATE_BOOLEAN handles string values such as "False" correctly.
		$with_alt_text = filter_var( $with_alt_text, FILTER_VALIDATE_BOOLEAN );
		$with_template = filter_var( $with_template, FILTER_VALIDATE_BOOLEAN );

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
			$language_code = $this->get_rest_language_source_code( $language );

			if ( '' === $language_code ) {
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			if ( function_exists( 'pll_the_languages' ) ) {
				$locale_language_code = pll_current_language();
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
			$featured_image_id = get_post_thumbnail_id( $record_id );
			if ( $featured_image_id ) {
				$featured_image_data = wp_get_attachment_image_src( $featured_image_id, $template_image_size );
				$featured_image_url  = $featured_image_data[0];

				$results['images'][] = array(
					'imageId'      => strval( $featured_image_id ),
					'thumbnailUrl' => $this->get_rest_attachment_image_url( $featured_image_id, 'thumbnail' ),
					'url'          => $featured_image_url,
					'value'        => $this->get_rest_attachment_alt_text( $featured_image_id ),
					'lastModified' => $this->get_rest_attachment_last_modified( $featured_image_id ),
				);
			}

			// Get alt text for product images.
			if ( $with_alt_text ) {
				// Get all product image ids.
				$product_image_ids = wtai_get_product_image( $record_id, true, true );

				foreach ( $product_image_ids as $record_image_id ) {
					$image_data = wp_get_attachment_image_src( $record_image_id, $template_image_size );
					$image_url  = $image_data[0];
					$image_alt  = get_post_meta( $record_image_id, '_wp_attachment_image_alt', true );

					$results['imageAltTexts'][] = array(
						'imageId'      => strval( $record_image_id ),
						'thumbnailUrl' => $this->get_rest_attachment_image_url( $record_image_id, 'thumbnail' ),
						'url'          => $image_url,
						'value'        => strval( $image_alt ),
						'lastModified' => $this->get_rest_attachment_last_modified( $record_image_id ),
					);
				}
			}

			// Get template for product images.
			if ( $with_template ) {
				$results = array_merge( $results, $this->get_rest_template_images_payload( $record_id, 'product' ) );
			}
		} elseif ( 'Category' === $type ) {
			$results = array_merge( $results, $this->get_rest_category_images_payload( $record_id ) );

			// Get template for product images.
			if ( $with_template ) {
				$results = array_merge( $results, $this->get_rest_template_images_payload( $record_id, 'category' ) );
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
			$language_code = $this->get_rest_language_source_code( $language );

			if ( '' === $language_code ) {
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			if ( function_exists( 'pll_the_languages' ) ) {
				$locale_language_code = pll_current_language();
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
		$category_parent_id           = null;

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

			$additional_product_data['catalogVisibility'] = $this->get_product_rest_catalog_visibility( $product );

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
			$category = get_term( $record_id, 'product_cat' );
			if ( $category && ! is_wp_error( $category ) && $category->parent ) {
				$category_parent_id = strval( $category->parent );
			}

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
							$product_language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $rep_prod_id ), false );
							$product_language = $this->get_rest_language_with_country_mapping( $product_language );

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
				'parentId'     => $category_parent_id,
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
			if ( in_array( $ajax_action, array( 'wtai_get_async_modals', 'wtai_generate_text', 'wtai_save_minimal_settings', 'wtai_transfer_grid_text_v2' ), true ) ) {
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
		unset( $request ); // This callback accepts a request but returns server-side store metadata.
		$store_ids = array( wtai_get_store_id() );
		$languages = $this->get_store_rest_languages();

		$output = array(
			'storeIds'                    => $store_ids,
			'languages'                   => $languages,
			'languageCountry'             => $languages,
			'wooCommerceGlobalAttributes' => $this->supports_global_product_attributes(),
		);

		return new WP_REST_Response( $output, 200 );
	}

	/**
	 * Set the country mapping for a language.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response object or error.
	 */
	public function set_language_country( $request ) {
		$store_id                 = sanitize_text_field( $request->get_param( 'storeId' ) );
		$language_country_mapping = $request->get_param( 'languageCountryMapping' );
		$url_id                   = sanitize_text_field( $request->get_param( 'urlId' ) );

		$store_id_validation = $this->validate_store_id( $store_id );
		if ( is_wp_error( $store_id_validation ) ) {
			return $store_id_validation;
		}

		if ( ! is_array( $language_country_mapping ) || ! $language_country_mapping ) {
			return new WP_Error( 'wtai_invalid_language_country_mapping', __( 'Language-country mapping is required.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$normalized_mapping = array();
		foreach ( $language_country_mapping as $mapping ) {
			if ( ! is_array( $mapping ) ) {
				return new WP_Error(
					'wtai_invalid_language_country_mapping',
					__( 'Each language-country mapping must be an object.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}

			$language_code = '';
			if ( isset( $mapping['languageCode'] ) && is_string( $mapping['languageCode'] ) ) {
				$language_code = sanitize_text_field( $mapping['languageCode'] );
			}

			$country_code = '';
			if ( isset( $mapping['countryCode'] ) && is_string( $mapping['countryCode'] ) ) {
				$country_code = strtoupper( sanitize_text_field( $mapping['countryCode'] ) );
			}

			if ( ! $language_code ) {
				return new WP_Error( 'wtai_invalid_language', __( 'Language code is required.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			if ( ! preg_match( '/^[A-Z]{2}$/', $country_code ) ) {
				return new WP_Error( 'wtai_invalid_country', __( 'Country code must be a two-letter ISO code.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			$normalized_mapping[] = array(
				'languageCode' => $language_code,
				'countryCode'  => $country_code,
			);
		}

		foreach ( $normalized_mapping as $mapping ) {
			wtai_set_country_per_language( $mapping['languageCode'], $mapping['countryCode'] );
		}

		if ( $this->is_subdirectory_multisite() && get_current_blog_id() === (int) get_main_site_id() ) {
			$this->set_language_country_for_connected_subsites( $normalized_mapping, $url_id );
		}

		return new WP_REST_Response(
			array(
				'success'                => true,
				'languageCountryMapping' => $normalized_mapping,
			),
			200
		);
	}

	/**
	 * Apply matching language-country mappings to connected multisite subsites.
	 *
	 * @param array  $language_country_mapping Validated language-country mappings.
	 * @param string $url_id Optional WriteText URL ID filter.
	 * @return void
	 */
	private function set_language_country_for_connected_subsites( $language_country_mapping, $url_id ) {
		$main_site_id = (int) get_main_site_id();
		$sites        = get_sites(
			array(
				'network_id' => get_current_network_id(),
			)
		);

		foreach ( $sites as $site ) {
			if ( $main_site_id === (int) $site->blog_id ) {
				continue;
			}

			switch_to_blog( $site->blog_id );

			try {
				if ( ! $this->is_writetext_connected_site() || ! $this->site_matches_url_id( $url_id ) ) {
					continue;
				}

				$site_languages = $this->normalize_rest_language_codes( $this->get_store_rest_languages() );
				foreach ( $language_country_mapping as $mapping ) {
					$language_code = $this->normalize_rest_language_code( $mapping['languageCode'] );

					if ( in_array( $language_code, $site_languages, true ) ) {
						wtai_set_country_per_language( $language_code, $mapping['countryCode'] );
					}
				}
			} finally {
				restore_current_blog();
			}
		}
	}

	/**
	 * Get store information.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Response object.
	 */
	public function get_store_info( $request ) {
		$store_id_param      = $request ? sanitize_text_field( $request->get_param( 'storeId' ) ) : '';
		$url_id_param        = $request ? sanitize_text_field( $request->get_param( 'urlId' ) ) : '';
		$store_id_validation = $this->validate_store_id( $store_id_param );
		if ( is_wp_error( $store_id_validation ) ) {
			return $store_id_validation;
		}

		$output = array();

		if ( is_multisite() && $this->is_writetext_connected_site() && $this->site_matches_url_id( $url_id_param ) ) {
			$connection = wtai_get_site_uid();
			$sites      = get_sites(
				array(
					'network_id' => get_current_network_id(),
					'archived'   => 0,
					'spam'       => 0,
					'deleted'    => 0,
					'number'     => 0,
				)
			);

			foreach ( $sites as $site ) {
				switch_to_blog( $site->blog_id );
				try {
					if ( $this->site_matches_url_id( $connection ) ) {
						$this->refresh_wpml_site_context();
						$output[] = $this->get_store_info_response_item( $this->is_subdirectory_multisite() );
					}
				} finally {
					restore_current_blog();
					$this->refresh_wpml_site_context();
				}
			}
		} elseif ( $this->site_matches_url_id( $url_id_param ) ) {
			$output[] = $this->get_store_info_response_item( false );
		}

		return new WP_REST_Response( $output, 200 );
	}

	/**
	 * Build one store information response item for the active site.
	 *
	 * @param bool $is_multistore Whether this response represents a subdirectory multisite store.
	 * @return array
	 */
	private function get_store_info_response_item( $is_multistore ) {
		$wc_countries       = WC()->countries;
		$logo_image_id      = absint( get_theme_mod( 'custom_logo' ) );
		$languages          = $this->get_store_rest_languages();
		$language_countries = $this->get_store_rest_language_countries( $languages );
		$default_language   = $this->get_rest_language_with_country_mapping( wtai_get_language_code( false ) );

		return array(
			'storeId'    => wtai_get_store_id(),
			'metadata'   => array_merge(
				wtai_get_seo_store_info(),
				array(
					'supported-seo-in-use' => wtai_has_supported_active_seo_plugin() ? 'true' : 'false',
					'is-multistore'        => $is_multistore ? 'true' : 'false',
					'storefront-url'       => home_url( '/' ),
				)
			),
			'properties' => array(
				'storeName'          => get_bloginfo( 'name' ),
				'logoImageUrl'       => $this->get_rest_attachment_image_url( $logo_image_id, 'full' ),
				'availableCountries' => $this->normalize_rest_country_codes( array_keys( $wc_countries->get_allowed_countries() ) ),
				'shippingCountries'  => $this->get_store_info_shipping_countries(),
				'languages'          => array_values( array_unique( wp_list_pluck( $language_countries, 'locale' ) ) ),
				'defaultLanguage'    => $default_language,
				'languageCountry'    => $language_countries,
				'currency'           => $this->get_store_info_currency_map(),
				'defaultCurrency'    => get_woocommerce_currency(),
			),
		);
	}

	/**
	 * Read or publish llms.txt for the registered store and an advertised locale.
	 *
	 * @param WP_REST_Request $request WordPress REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_llms( $request ) {
		require_once __DIR__ . '/class-wtai-llms.php';

		$writing = 'POST' === $request->get_method();
		if ( $writing && strlen( $request->get_body() ) > 350000 ) {
			return WTAI_Llms_Publication::error( 'file_too_large', 413 );
		}
		$input = $writing ? $request->get_json_params() : $request->get_query_params();
		if ( ! is_array( $input ) || ( $writing && array_diff( array_keys( $input ), array( 'storeId', 'language', 'operationId', 'expectedFileHash', 'content', 'expectedPublicUrl' ) ) ) ) {
			return WTAI_Llms_Publication::error( 'invalid_request', 400 );
		}
		$store_id     = $input['storeId'] ?? null;
		$raw_language = $input['language'] ?? null;
		if ( ! is_string( $store_id ) || strlen( $store_id ) > 512 || ( ( $writing || null !== $raw_language ) &&
			( ! is_string( $raw_language ) || ! preg_match( '/\A[A-Za-z0-9_-]{1,40}\z/', $raw_language ) ) ) ) {
			return WTAI_Llms_Publication::error( 'invalid_request', 400 );
		}

		if ( wtai_get_store_id() === $store_id ) {
			return $this->handle_llms_for_site( $request, $input, $store_id, $raw_language, $writing );
		}

		// The REST key belongs to the current connection. A foreign site ID alone grants no access.
		if ( ! is_multisite() || ! get_current_blog_id() || ! $this->is_writetext_connected_site() ) {
			return $this->validate_store_id( $store_id );
		}
		$connection = wtai_get_site_uid();
		$site_url   = wp_parse_url( 'https://' . $store_id );
		if ( empty( $site_url['host'] ) || array_diff( array_keys( $site_url ), array( 'scheme', 'host', 'path', 'port' ) ) ) {
			return WTAI_Llms_Publication::error( 'invalid_request', 400 );
		}
		$site = get_site_by_path( $site_url['host'], trailingslashit( $site_url['path'] ?? '/' ) );
		if ( ! $site || get_current_network_id() !== (int) $site->site_id || $site->archived || $site->spam || $site->deleted ) {
			return $this->validate_store_id( $store_id );
		}

		switch_to_blog( (int) $site->blog_id );
		try {
			if ( wtai_get_store_id() !== $store_id || ! $this->site_matches_url_id( $connection ) ) {
				return WTAI_Llms_Publication::error( 'unknown_store', 404 );
			}
			$active   = array_merge( (array) get_option( 'active_plugins', array() ), array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
			$polylang = (bool) array_intersect( $active, array( 'polylang/polylang.php', 'polylang-pro/polylang.php' ) );
			$wpml     = in_array( 'sitepress-multilingual-cms/sitepress.php', $active, true );
			if ( function_exists( 'pll_languages_list' ) !== $polylang || function_exists( 'icl_get_languages' ) !== $wpml ) {
				return WTAI_Llms_Publication::error( 'site_language_context_unavailable', 422 );
			}
			$this->refresh_wpml_site_context();
			return $this->handle_llms_for_site( $request, $input, $store_id, $raw_language, $writing );
		} finally {
			restore_current_blog();
			$this->refresh_wpml_site_context();
		}
	}

	/**
	 * Read or write in the resolved site's catalog and language context.
	 *
	 * @param WP_REST_Request $request Authorized connector request.
	 * @param array           $input Request fields.
	 * @param string          $store_id Resolved store ID.
	 * @param string|null     $raw_language Requested language, if supplied.
	 * @param bool            $writing Whether this is a publication request.
	 * @return WP_REST_Response|WP_Error
	 */
	private function handle_llms_for_site( $request, $input, $store_id, $raw_language, $writing ) {
		list( $default, $bindings ) = $this->llms_site_bindings();
		$language                   = null === $raw_language ? $default : $this->normalize_rest_language_code( $raw_language );
		if ( ! isset( $bindings[ $language ], $bindings[ $default ] ) ) {
			return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$binding = $bindings[ $language ];
		if ( $writing ) {
			if ( ! $binding['publishable'] ) {
				return WTAI_Llms_Publication::error( 'unsupported_locale', 400 );
			}
			$expected_url = $input['expectedPublicUrl'] ?? null;
			if ( ( $binding['routed'] || null !== $expected_url ) && $expected_url !== $binding['publicUrl'] ) {
				return WTAI_Llms_Publication::error( 'file_conflict', 409 );
			}
			$receipt = WTAI_Llms_Publication::write( $binding, $input );
			return is_wp_error( $receipt ) ? $receipt : new WP_REST_Response( $receipt, 200 );
		}

		return WTAI_Llms::read(
			$request,
			$store_id,
			$default,
			$binding,
			$bindings,
			function ( $catalog ) {
				return $catalog->markets( $this->get_store_info_shipping_countries(), $this->get_store_info_currency_map() );
			}
		);
	}

	/**
	 * Return the site's configured default locale and its available storefront bindings.
	 *
	 * @return array Default locale followed by the language bindings.
	 */
	private function llms_site_bindings() {
		$default_source = WTAI_Llms::default_source();
		$default_locale = wtai_get_language_code( false );
		if ( $default_source && function_exists( 'pll_default_language' ) ) {
			$default_locale = pll_default_language( 'locale' );
		} elseif ( $default_source && function_exists( 'icl_get_languages' ) ) {
			global $sitepress;
			if ( is_object( $sitepress ) && method_exists( $sitepress, 'get_locale' ) ) {
				$default_locale = $sitepress->get_locale( $default_source );
			}
		}

		$default = $this->get_rest_language_with_country_mapping( $default_locale );
		$sources = array();
		foreach ( $this->get_store_rest_languages() as $locale ) {
			$sources[ $locale ] = $this->get_rest_language_source_code( $locale );
		}
		return array( $default, WTAI_Llms::bindings( $sources, $default ) );
	}

	/**
	 * Serve only the saved content for an exact public route on the current site.
	 */
	public function serve_managed_llms() {
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The method, host and path are matched exactly against allowed values.
		$method = wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' );
		$path   = wp_unslash( $_SERVER['REQUEST_URI'] ?? '' );
		$host   = strtolower( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) );
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		// Match only the platform's freshness parameter. Keep the canonical host and path check below.
		if ( str_contains( $path, '?' ) && preg_match( '~\A([^?]*/llms\.txt)\?wtai_cb=[0-9]{13,20}\z~', $path, $matches ) ) {
			$path = $matches[1];
		}
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) || ! str_ends_with( $path, '/llms.txt' ) || ! $this->is_writetext_connected_site() ) {
			return;
		}
		$host = preg_replace( '/:443$/', '', $host );
		require_once __DIR__ . '/class-wtai-llms.php';

		list( , $bindings ) = $this->llms_site_bindings();
		foreach ( $bindings as $binding ) {
			if ( ! $binding['publishable'] || ! $binding['routed'] || 'https://' . $host . $path !== $binding['publicUrl'] ) {
				continue;
			}
			header( 'X-WriteText-Llms-Route: ' . WTAI_Llms_Publication::route_token( $binding ) );
			$record = WTAI_Llms_Publication::managed_record( $binding );
			if ( ! $record ) {
				return;
			}
			status_header( 200 );
			nocache_headers();
			header( 'Content-Type: text/plain; charset=UTF-8' );
			header( 'X-Content-Type-Options: nosniff' );
			if ( 'GET' === $method ) {
				echo $record['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Exact bytes in a text/plain response.
			}
			exit;
		}
	}


	/**
	 * Get related product record IDs for the requested product and locale.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_related_products( $request ) {
		$store_validation = $this->validate_store_id( sanitize_text_field( $request->get_param( 'storeId' ) ) );
		if ( is_wp_error( $store_validation ) ) {
			return $store_validation;
		}

		$language = $this->normalize_rest_language_code( $request->get_param( 'language' ) );
		if ( ! in_array( $language, $this->get_store_rest_languages(), true ) ) {
			return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$language_code = '';
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = $this->get_rest_language_source_code( $language );
			if ( '' === $language_code ) {
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}
		}

		$record_id = (int) $request->get_param( 'recordId' );
		if ( 'product' !== get_post_type( $record_id ) || 'trash' === get_post_status( $record_id ) || $language !== $this->get_product_rest_language( $record_id ) ) {
			return new WP_Error( 'wtai_product_not_found', __( 'Product not found.', 'writetext-ai' ), array( 'status' => 404 ) );
		}

		$page      = max( 1, (int) $request->get_param( 'page' ) );
		$page_size = (int) $request->get_param( 'pageSize' );
		$page_size = $page_size > 0 ? $page_size : 5;
		$result    = $this->query_related_product_page( $record_id, $language_code, $page, $page_size );

		return is_wp_error( $result ) ? $result : new WP_REST_Response( $result, 200 );
	}

	/**
	 * Query related products in the source product's language.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $language_code Source language code, or empty for single-language stores.
	 * @param int    $page Page number.
	 * @param int    $page_size Products per page.
	 * @return array|WP_Error
	 */
	private function query_related_product_page( $product_id, $language_code, $page, $page_size ) {
		if ( '' === $language_code ) {
			return $this->get_woocommerce_related_page( $product_id, $language_code, $page, $page_size );
		}

		$is_polylang       = function_exists( 'pll_the_languages' );
		$previous_language = null;
		$switch_language   = null;
		try {
			if ( $is_polylang ) {
				$previous_language = pll_current_language();
				wtai_switch_polylang_language( $language_code );
			} else {
				global $sitepress;
				$switch_language = new WPML_Temporary_Switch_Language( $sitepress, $language_code );
			}

			return $this->get_woocommerce_related_page( $product_id, $language_code, $page, $page_size );
		} finally {
			if ( $is_polylang && $previous_language ) {
				wtai_switch_polylang_language( $previous_language );
			} elseif ( $is_polylang && function_exists( 'PLL' ) ) {
				PLL()->curlang = null;
			} elseif ( $switch_language ) {
				$switch_language->restore_lang();
			}
		}
	}

	/**
	 * Count and page WooCommerce's related product matches in the database.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $language_code Source language code, or empty for single-language stores.
	 * @param int    $page Page number.
	 * @param int    $page_size Products per page.
	 * @return array|WP_Error
	 */
	private function get_woocommerce_related_page( $product_id, $language_code, $page, $page_size ) {
		global $wpdb;

		$categories = array();
		$tags       = array();
		if ( apply_filters( 'woocommerce_product_related_posts_relate_by_category', true, $product_id ) ) {
			$categories = apply_filters( 'woocommerce_get_related_product_cat_terms', wc_get_product_term_ids( $product_id, 'product_cat' ), $product_id );
		}
		if ( apply_filters( 'woocommerce_product_related_posts_relate_by_tag', true, $product_id ) ) {
			$tags = apply_filters( 'woocommerce_get_related_product_tag_terms', wc_get_product_term_ids( $product_id, 'product_tag' ), $product_id );
		}
		if ( empty( $categories ) && empty( $tags ) && ! apply_filters( 'woocommerce_product_related_posts_force_display', false, $product_id ) ) {
			return array(
				'data'       => array(),
				'pageCount'  => 0,
				'totalCount' => 0,
			);
		}

		$data_store   = WC_Data_Store::load( 'product' );
		$excluded_ids = array( 0, $product_id );
		$query        = $data_store->get_related_products_query( $categories, $tags, $excluded_ids, $page_size );
		if ( ! is_array( $query ) || ! isset( $query['where'] ) ) {
			return new WP_Error( 'wtai_related_products_unavailable', __( 'Related products are unavailable.', 'writetext-ai' ), array( 'status' => 500 ) );
		}

		$query = apply_filters(
			'woocommerce_product_related_posts_query',
			$query,
			$product_id,
			array(
				'categories'  => $categories,
				'tags'        => $tags,
				'exclude_ids' => $excluded_ids,
				'limit'       => $page_size,
			)
		);
		unset( $query['limits'] );

		// Enforce the exact locale independently of storefront language fallbacks.
		if ( '' !== $language_code && function_exists( 'pll_the_languages' ) ) {
			$language_term = get_term_by( 'slug', $language_code, 'language' );
			if ( ! $language_term ) {
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}
			$query['where'] .= $wpdb->prepare(
				" AND EXISTS (SELECT 1 FROM {$wpdb->term_relationships} WHERE object_id = p.ID AND term_taxonomy_id = %d)",
				$language_term->term_taxonomy_id
			);
		} elseif ( '' !== $language_code ) {
			$query['where'] .= $wpdb->prepare(
				" AND EXISTS (SELECT 1 FROM {$wpdb->prefix}icl_translations WHERE element_id = p.ID AND element_type = 'post_product' AND language_code = %s)",
				$language_code
			);
		}

		$matches = implode( ' ', $query );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WooCommerce builds the base query; language parameters are prepared above.
		$total_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM ( $matches ) AS wtai_related" );
		if ( $wpdb->last_error ) {
			return new WP_Error( 'wtai_related_products_unavailable', __( 'Related products are unavailable.', 'writetext-ai' ), array( 'status' => 500 ) );
		}

		$page_count = (int) ceil( $total_count / $page_size );
		$ids        = array();
		if ( $page <= $page_count ) {
			$limits = $wpdb->prepare( ' LIMIT %d OFFSET %d', $page_size, ( $page - 1 ) * $page_size );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WooCommerce builds the base query; language and pagination parameters are prepared.
			$ids = $wpdb->get_col( "SELECT ID FROM ( $matches ) AS wtai_related ORDER BY ID ASC $limits" );
			if ( $wpdb->last_error ) {
				return new WP_Error( 'wtai_related_products_unavailable', __( 'Related products are unavailable.', 'writetext-ai' ), array( 'status' => 500 ) );
			}
		}

		return array(
			'data'       => array_map( 'strval', $ids ),
			'pageCount'  => $page_count,
			'totalCount' => $total_count,
		);
	}

	/**
	 * Get the canonical REST locale used for a product record.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	private function get_product_rest_language( $product_id ) {
		$language = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ), false );
		return $this->get_rest_language_with_country_mapping( $language );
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

		$page          = intval( $request->get_param( 'page' ) );
		$page_size     = intval( $request->get_param( 'pageSize' ) );
		$from_date     = sanitize_text_field( $request->get_param( 'fromDate' ) );
		$store_id      = sanitize_text_field( $request->get_param( 'storeId' ) );
		$language      = sanitize_text_field( $request->get_param( 'language' ) );
		$record_id     = absint( $request->get_param( 'recordId' ) );
		$attribute_key = sanitize_key( $request->get_param( 'attributeKey' ) );
		$wtai_id       = sanitize_text_field( $request->get_param( 'wtai_id' ) );

		$current_store_id = wtai_get_store_id();

		if ( $page <= 0 ) {
			$page = 1;
		}

		if ( $page_size <= 0 ) {
			$page_size = 20;
		}

		if ( $do_logging ) {
			$this->log( 'Page: ' . $page . ' Page Size: ' . $page_size . ' From Date: ' . $from_date . ' Store ID: ' . $store_id . ' Language: ' . $language . ' Record ID: ' . $record_id . ' Attribute Key: ' . $attribute_key . ' WTAI ID: ' . $wtai_id, $log_file );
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
		$languages = $this->get_store_rest_languages();

		if ( ! in_array( $language, $languages, true ) ) {
			return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$from_date_converted = '';
		if ( '' !== $from_date ) {
			$from_date_converted = $this->convert_from_date_to_mysql_datetime( $from_date );

			if ( false === $from_date_converted ) {
				return new WP_Error(
					'wtai_invalid_from_date',
					__( 'fromDate must be a valid UTC ISO 8601 timestamp such as 2026-06-18T00:00:00Z.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}
		}

		$do_switch_back = false;
		$language_code  = '';
		$is_wpml        = false;
		$is_polylang    = false;
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = $this->get_rest_language_source_code( $language );

			if ( '' === $language_code ) {
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			if ( function_exists( 'pll_the_languages' ) ) {
				$locale_language_code = pll_current_language();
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

		$results     = array();
		$error       = array();
		$total_count = 0;
		$total_count = 0;

		if ( $record_id ) {
			if ( 'product' !== get_post_type( $record_id ) ) {
				return new WP_Error(
					'wtai_product_not_found',
					__( 'Product not found.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}

			$product_ids = array( $record_id );
			$total_pages = 1;
			$total_count = 1;
		} elseif ( $is_wpml ) {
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

			if ( '' !== $wtai_id ) {
				$query .= $wpdb->prepare(
					" AND EXISTS (
						SELECT 1
						FROM {$wpdb->postmeta} pm
						WHERE pm.post_id = p.ID
						AND pm.meta_key = %s
						AND pm.meta_value = %s
					)",
					'wtai_id',
					$wtai_id
				);
			}

			if ( '' !== $from_date_converted ) {
				$query .= $wpdb->prepare( ' AND p.post_modified > %s', $from_date_converted );
			}

			// Assign the query to the count query without the LIMIT and OFFSET.
			$count_query = $query;

			$query .= ' ORDER BY p.post_modified ASC, p.ID ASC LIMIT %d OFFSET %d';

			//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$product_ids = $wpdb->get_col( $wpdb->prepare( $query, $language_code, $page_size, $offset ) );

			// Get total count for pagination.
			$count_query = str_replace( 'SELECT p.ID', 'SELECT COUNT(p.ID)', $count_query );

			//phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total_count = absint( $wpdb->get_var( $wpdb->prepare( $count_query, $language_code ) ) );
			$total_pages = ceil( $total_count / $page_size );
		} else {
			$query_args = array(
				'post_type'      => 'product',
				'post_status'    => $post_statuses,
				'posts_per_page' => $page_size,
				'paged'          => $page,
				// Bulk imports can give many products the same modification timestamp.
				'orderby'        => array(
					'modified' => 'ASC',
					'ID'       => 'ASC',
				),
				'order'          => 'ASC',
				'fields'         => 'ids',
			);

			if ( '' !== $from_date_converted ) {
				$query_args['date_query'] = array(
					'after'     => $from_date_converted,
					'column'    => 'post_modified',
					'inclusive' => false,
				);
			}

			if ( $is_polylang ) {
				$query_args['lang'] = $language_code;
			}

			if ( '' !== $wtai_id ) {
				$query_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => 'wtai_id',
						'value' => $wtai_id,
					),
				);
			}

			$products = new WP_Query( $query_args );

			$product_ids = $products->get_posts();

			$total_pages = $products->max_num_pages;
			$total_count = absint( $products->found_posts );
		}

		$fields = apply_filters( 'wtai_fields', array() );
		$fields = array_keys( $fields );

		if ( $product_ids ) {
			foreach ( $product_ids as $product_id ) {
				$product = wc_get_product( $product_id );
				if ( ! $product ) {
					continue;
				}

				if ( '' !== $wtai_id && get_post_meta( $product_id, 'wtai_id', true ) !== $wtai_id ) {
					continue;
				}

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

				$product_language = $this->get_product_rest_language( $product_id );

				if ( $product_language !== $language ) {
					continue;
				}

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
				) + $this->get_product_rest_details( $product, $attribute_key );
			}
		}

		if ( $record_id ) {
			$total_pages = ! empty( $results ) ? 1 : 0;
			$total_count = count( $results );
		}

		if ( $do_switch_back ) {
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $locale_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$switch_lang->restore_lang();
			}
		}

		$output = array(
			'data'       => $results,
			'pageCount'  => $total_pages,
			'totalCount' => $total_count,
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
		$record_id = absint( $request->get_param( 'recordId' ) );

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
		$languages = $this->get_store_rest_languages();

		if ( ! in_array( $language, $languages, true ) ) {
			return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$do_switch_back = false;
		$language_code  = '';
		$is_wpml        = false;
		$is_polylang    = false;
		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = $this->get_rest_language_source_code( $language );

			if ( '' === $language_code ) {
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			if ( function_exists( 'pll_the_languages' ) ) {
				$locale_language_code = pll_current_language();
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

		if ( $record_id ) {
			$category = get_term( $record_id, 'product_cat' );
			if ( ! $category || is_wp_error( $category ) ) {
				return new WP_Error(
					'wtai_category_not_found',
					__( 'Category not found.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}

			$term_ids    = array( $record_id );
			$total_pages = 1;
			$total_count = 1;
		} elseif ( $is_wpml ) {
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
			$total_count = absint( $wpdb->get_var( $wpdb->prepare( $count_query, $language_code ) ) );
			$total_pages = ceil( $total_count / $page_size );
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
			$total_count          = absint( $count_query->get_terms() );
			$total_pages          = ceil( $total_count / $page_size );
		}

		$fields = apply_filters( 'wtai_category_fields', array() );
		$fields = array_keys( $fields );

		if ( $term_ids ) {
			require_once __DIR__ . '/class-wtai-llms.php';
			$llms_catalog = WTAI_Llms::category_catalog( $language_code );

			foreach ( $term_ids as $term_id ) {
				$term = get_term( $term_id, 'product_cat' );

				$category_name = $term->name;
				$term_url      = get_term_link( intval( $term_id ), 'product_cat' );

				if ( is_wp_error( $term_url ) ) {
					$term_url = '';
				}

				$category_language = apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $term_id, false );
				$category_language = $this->get_rest_language_with_country_mapping( $category_language );

				if ( $category_language !== $language ) {
					continue;
				}

				$category_values = wtai_get_category_values( $term_id );
				$category_images = $this->get_rest_category_images_payload( $term_id );
				$template_images = $this->get_rest_template_images_payload( $term_id, 'category' );

				$page_title           = isset( $category_values['page_title'] ) ? $category_values['page_title'] : '';
				$page_description     = isset( $category_values['page_description'] ) ? $category_values['page_description'] : '';
				$category_description = isset( $category_values['category_description'] ) ? $category_values['category_description'] : '';
				$open_graph_text      = isset( $category_values['open_graph'] ) ? $category_values['open_graph'] : '';

				$results[] = array(
					'recordId'            => strval( $term_id ),
					'parentId'            => $term->parent ? strval( $term->parent ) : null,
					'language'            => $category_language,
					'storeId'             => $current_store_id,
					'name'                => $category_name,
					'pageTitle'           => $page_title,
					'pageDescription'     => $page_description,
					'openGraphText'       => $open_graph_text,
					'categoryDescription' => $category_description,
					'url'                 => $term_url,
					// Keep the existing field name for clients that read synced llms.txt eligibility.
					'llmsIndexable'       => $llms_catalog->category_is_eligible( $term, $term_url ),
					'mainImageUrl'        => $this->get_rest_attachment_image_url( get_term_meta( $term_id, 'thumbnail_id', true ), 'woocommerce_product_image' ),
					'thumbnailImageUrl'   => $this->get_rest_attachment_image_url( get_term_meta( $term_id, 'thumbnail_id', true ), 'thumbnail' ),
					'date'                => null,
				) + $category_images + $template_images;
			}
		}

		if ( $do_switch_back ) {
			if ( function_exists( 'pll_the_languages' ) ) {
				wtai_switch_polylang_language( $locale_language_code );
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$switch_lang->restore_lang();
			}
		}

		if ( $record_id ) {
			$total_count = count( $results );
			$total_pages = $total_count ? 1 : 0;
		}

		$output = array(
			'data'       => $results,
			'pageCount'  => $total_pages,
			'totalCount' => $total_count,
		);

		if ( $error ) {
			$output['error'] = $error;
		}

		return new WP_REST_Response( $output, 200 );
	}

	/**
	 * Get standard WordPress posts or pages.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error Response object.
	 */
	public function get_content( $request ) {
		$log_file   = 'writextai-rest-content.log';
		$do_logging = $this->is_logging_enabled();

		$page      = intval( $request->get_param( 'page' ) );
		$page_size = intval( $request->get_param( 'pageSize' ) );
		$store_id  = sanitize_text_field( $request->get_param( 'storeId' ) );
		$language  = sanitize_text_field( $request->get_param( 'language' ) );
		$from_date = sanitize_text_field( $request->get_param( 'fromDate' ) );
		$type      = strtolower( sanitize_key( $request->get_param( 'type' ) ) );

		if ( $page <= 0 ) {
			$page = 1;
		}

		if ( $page_size <= 0 ) {
			$page_size = 20;
		}

		if ( $do_logging ) {
			$this->log( 'Page: ' . $page . ' Page Size: ' . $page_size . ' Store ID: ' . $store_id . ' Language: ' . $language . ' From Date: ' . $from_date . ' Type: ' . $type, $log_file );
		}

		$store_id_validation = $this->validate_store_id( $store_id );
		if ( is_wp_error( $store_id_validation ) ) {
			return $store_id_validation;
		}

		if ( ! $language ) {
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$languages = $this->get_store_rest_languages();
		if ( ! in_array( $language, $languages, true ) ) {
			return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$language = $this->normalize_rest_language_code( $language );

		if ( ! in_array( $type, $this->get_supported_content_types(), true ) ) {
			return new WP_Error(
				'wtai_invalid_type',
				__( 'type must be either post or page.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$from_date_converted = '';
		if ( '' !== $from_date ) {
			$from_date_converted = $this->convert_from_date_to_mysql_datetime( $from_date );

			if ( false === $from_date_converted ) {
				return new WP_Error(
					'wtai_invalid_from_date',
					__( 'fromDate must be a valid UTC ISO 8601 timestamp such as 2026-06-18T00:00:00Z.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}
		}

		$language_code          = '';
		$is_wpml                = false;
		$is_polylang            = false;
		$previous_language_code = '';
		$switch_lang            = null;

		if ( wtai_is_multilingual_plugin_active() ) {
			$language_code = $this->get_rest_language_source_code( $language );

			if ( '' === $language_code ) {
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			if ( function_exists( 'pll_the_languages' ) ) {
				$previous_language_code = pll_current_language();
				wtai_switch_polylang_language( $language_code );
				$is_polylang = true;
			} elseif ( function_exists( 'icl_get_languages' ) ) {
				$previous_language_code = apply_filters( 'wpml_current_language', null );
				global $sitepress;
				$switch_lang = new WPML_Temporary_Switch_Language( $sitepress, $language_code );
				$is_wpml     = true;
			}
		}

		$post_statuses     = $this->get_rest_content_post_statuses();
		$post_ids          = array();
		$total_pages       = 0;
		$total_count       = 0;
		$excluded_page_ids = 'page' === $type ? $this->get_rest_excluded_content_page_ids() : array();

		if ( $is_wpml ) {
			global $wpdb;

			$offset = ( $page - 1 ) * $page_size;
			$query  = "
				SELECT p.ID
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->prefix}icl_translations icl ON p.ID = icl.element_id
				WHERE p.post_type = %s
				AND p.post_status IN ('" . implode( "','", array_map( 'esc_sql', $post_statuses ) ) . "')
				AND icl.language_code = %s
				AND icl.element_type = %s
			";

			$query_params = array(
				$type,
				$language_code,
				'post_' . $type,
			);

			if ( '' !== $from_date_converted ) {
				$query         .= ' AND p.post_modified > %s';
				$query_params[] = $from_date_converted;
			}

			if ( ! empty( $excluded_page_ids ) ) {
				$query       .= ' AND p.ID NOT IN (' . implode( ', ', array_fill( 0, count( $excluded_page_ids ), '%d' ) ) . ')'; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$query_params = array_merge( $query_params, $excluded_page_ids );
			}

			$count_query = $query;

			$query         .= ' ORDER BY p.post_modified ASC LIMIT %d OFFSET %d';
			$query_params[] = $page_size;
			$query_params[] = $offset;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$post_ids = $wpdb->get_col( $wpdb->prepare( $query, $query_params ) );

			$count_query  = str_replace( 'SELECT p.ID', 'SELECT COUNT(p.ID)', $count_query );
			$count_params = $query_params;
			array_pop( $count_params );
			array_pop( $count_params );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$total_count = absint( $wpdb->get_var( $wpdb->prepare( $count_query, $count_params ) ) );

			$total_pages = $page_size > 0 ? (int) ceil( $total_count / $page_size ) : 0;
		} else {
			$query_args = array(
				'post_type'      => $type,
				'post_status'    => $post_statuses,
				'posts_per_page' => $page_size,
				'paged'          => $page,
				'orderby'        => 'modified',
				'order'          => 'ASC',
				'fields'         => 'ids',
			);

			if ( '' !== $from_date_converted ) {
				$query_args['date_query'] = array(
					'after'     => $from_date_converted,
					'column'    => 'post_modified',
					'inclusive' => false,
				);
			}

			if ( $is_polylang ) {
				$query_args['lang'] = $language_code;
			}

			if ( ! empty( $excluded_page_ids ) ) {
				$query_args['post__not_in'] = $excluded_page_ids;
			}

			$content_query = new WP_Query( $query_args );
			$post_ids      = $content_query->get_posts();
			$total_pages   = intval( $content_query->max_num_pages );
			$total_count   = absint( $content_query->found_posts );
		}

		$current_store_id = wtai_get_store_id();
		$results          = array();

		foreach ( $post_ids as $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post || $type !== $post->post_type ) {
				continue;
			}

			$post_language = $this->get_content_post_language( $post_id, $language );
			if ( ! $this->rest_languages_match( $language, $post_language ) ) {
				continue;
			}

			$date_value = $post->post_modified_gmt ? $post->post_modified_gmt : $post->post_date_gmt;
			if ( empty( $date_value ) || '0000-00-00 00:00:00' === $date_value ) {
				$date_value = $post->post_modified ? $post->post_modified : $post->post_date;
			}

			$results[] = array(
				'recordId'          => strval( $post_id ),
				'language'          => $post_language,
				'storeId'           => $current_store_id,
				'name'              => get_the_title( $post ),
				'description'       => $post->post_content,
				'excerpt'           => '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 55, '...' ),
				'type'              => $post->post_type,
				'slug'              => $post->post_name,
				'contentStatus'     => $post->post_status,
				'authorId'          => strval( $post->post_author ),
				'author'            => get_the_author_meta( 'display_name', $post->post_author ),
				'url'               => get_permalink( $post ),
				'date'              => $date_value ? get_gmt_from_date( $date_value, 'Y-m-d\TH:i:s.v\Z' ) : null,
				'mainImageUrl'      => $this->get_rest_attachment_image_url( get_post_thumbnail_id( $post_id ), 'full' ),
				'thumbnailImageUrl' => $this->get_rest_attachment_image_url( get_post_thumbnail_id( $post_id ), 'thumbnail' ),
				'attributes'        => $this->get_content_rest_attributes( $post_id ),
			);
		}

		if ( $is_polylang && $previous_language_code ) {
			wtai_switch_polylang_language( $previous_language_code );
		} elseif ( $is_wpml && $switch_lang ) {
			$switch_lang->restore_lang();
		}

		return new WP_REST_Response(
			array(
				'data'       => $results,
				'pageCount'  => $total_pages,
				'totalCount' => $total_count,
			),
			200
		);
	}

	/**
	 * Get aggregate record counts for the selected connected stores.
	 *
	 * Products, posts, and pages respect fromDate. Categories always include all
	 * product categories because the category endpoint has no modified-date filter.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_total_counts( $request ) {
		$url_id    = sanitize_text_field( $request->get_param( 'urlId' ) );
		$from_date = sanitize_text_field( $request->get_param( 'fromDate' ) );
		$from_date = '' !== $from_date ? $this->convert_from_date_to_mysql_datetime( $from_date ) : '';

		if ( false === $from_date ) {
			return new WP_Error(
				'wtai_invalid_from_date',
				__( 'fromDate must be a valid UTC ISO 8601 timestamp such as 2026-06-18T00:00:00Z.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$total_counts = array(
			'product'  => 0,
			'category' => 0,
			'post'     => 0,
			'page'     => 0,
		);

		if ( $this->is_subdirectory_multisite() ) {
			$sites = get_sites(
				array(
					'network_id' => get_current_network_id(),
				)
			);

			foreach ( $sites as $site ) {
				switch_to_blog( $site->blog_id );

				try {
					if ( ! $this->is_writetext_connected_site() || ! $this->site_matches_url_id( $url_id ) ) {
						continue;
					}

					$total_counts = $this->add_rest_total_counts( $total_counts, $this->get_current_store_total_counts( $from_date ) );
				} finally {
					restore_current_blog();
				}
			}
		} elseif ( $this->site_matches_url_id( $url_id ) ) {
			$total_counts = $this->get_current_store_total_counts( $from_date );
		}

		return new WP_REST_Response(
			array(
				'totalCounts' => $total_counts,
			),
			200
		);
	}

	/**
	 * Get additional WooCommerce product details for the REST product endpoint.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @param string     $attribute_key Attribute key.
	 * @return array
	 */
	private function get_product_rest_details( $product, $attribute_key = '' ) {
		if ( ! $product ) {
			return array();
		}

		$product_data             = wtai_get_product_data( $product->get_id() );
		$product_type             = isset( $product_data['type'] ) ? $product_data['type'] : '';
		$is_simple_bundle         = ! empty( $product_data['is_simple_bundle'] );
		$product_type_api_mapping = $product_type ? wtai_get_product_type_api_mapping( $product_type, $is_simple_bundle ) : '';
		$is_downloadable          = ! empty( $product_data['is_downloadable'] );
		$is_virtual               = $is_downloadable || ! empty( $product_data['is_virtual'] );
		$normalized_attributes    = $this->get_product_rest_consolidated_attributes( $product, $attribute_key );
		$variants                 = $this->get_product_rest_variants( $product, $attribute_key );
		$template_images          = $this->get_rest_template_images_payload( $product->get_id(), 'product' );

		return array(
			'productType'       => $product_type_api_mapping,
			'isDownloadable'    => $is_downloadable,
			'isVirtual'         => $is_virtual,
			'catalogVisibility' => $this->get_product_rest_catalog_visibility( $product ),
			'productStatus'     => $this->get_product_rest_status( $product->get_id() ),
			'childProducts'     => $this->get_product_rest_child_products( $product->get_id() ),
			'mainImageUrl'      => $this->get_rest_attachment_image_url( get_post_thumbnail_id( $product->get_id() ), 'woocommerce_product_image' ),
			'thumbnailImageUrl' => $this->get_rest_attachment_image_url( get_post_thumbnail_id( $product->get_id() ), 'thumbnail' ),
			'attributes'        => $normalized_attributes,
			'variants'          => $variants,
		) + $template_images;
	}

	/**
	 * Map WooCommerce catalog visibility to the public REST value.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @return string
	 */
	private function get_product_rest_catalog_visibility( $product ) {
		$visibility_map = array(
			'hidden'  => 'Hidden',
			'catalog' => 'Catalog',
			'search'  => 'Search',
			'visible' => 'Visible',
		);
		$visibility     = $product->get_catalog_visibility();

		return isset( $visibility_map[ $visibility ] ) ? $visibility_map[ $visibility ] : '';
	}

	/**
	 * Map the WordPress product status to the public REST status.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	private function get_product_rest_status( $product_id ) {
		$post_status = get_post_status( $product_id );
		$status_map  = array(
			'publish'    => 'published',
			'private'    => 'private',
			'future'     => 'scheduled',
			'pending'    => 'pending',
			'draft'      => 'draft',
			'auto-draft' => 'draft',
		);

		return isset( $status_map[ $post_status ] ) ? $status_map[ $post_status ] : '';
	}

	/**
	 * Build the record-style child product payload for the REST product endpoint.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	private function get_product_rest_child_products( $product_id ) {
		$product_data      = wtai_get_product_data( $product_id );
		$children_products = isset( $product_data['children_products'] ) ? $product_data['children_products'] : array();
		$child_products    = array();

		if ( empty( $children_products ) ) {
			return $child_products;
		}

		foreach ( $children_products as $child_product ) {
			if ( ! isset( $child_product['ID'], $child_product['name'] ) ) {
				continue;
			}

			$child_products[] = array(
				'id'   => strval( $child_product['ID'] ),
				'name' => $child_product['name'],
			);
		}

		return $child_products;
	}

	/**
	 * Get an attachment URL for a requested image size.
	 *
	 * @param int          $attachment_id Attachment ID.
	 * @param string|array $size Requested image size.
	 * @return string
	 */
	private function get_rest_attachment_image_url( $attachment_id, $size ) {
		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id ) {
			return '';
		}

		$image_data = wp_get_attachment_image_src( $attachment_id, $size );

		if ( is_array( $image_data ) && ! empty( $image_data[0] ) ) {
			return $image_data[0];
		}

		$image_url = wp_get_attachment_url( $attachment_id );

		return $image_url ? $image_url : '';
	}

	/**
	 * Build the category image payload used by REST endpoints.
	 *
	 * @param int $record_id Category term ID.
	 * @return array
	 */
	private function get_rest_category_images_payload( $record_id ) {
		$record_id         = absint( $record_id );
		$featured_image_id = absint( get_term_meta( $record_id, 'thumbnail_id', true ) );
		$results           = array( 'images' => array() );

		if ( ! $featured_image_id ) {
			return $results;
		}

		$template_image_size = apply_filters( 'wtai_template_image_size', 'large' );
		$featured_image_data = wp_get_attachment_image_src( $featured_image_id, $template_image_size );
		$featured_image_url  = is_array( $featured_image_data ) && ! empty( $featured_image_data[0] ) ? $featured_image_data[0] : $this->get_rest_attachment_image_url( $featured_image_id, $template_image_size );

		$results['images'][] = array(
			'imageId'      => strval( $featured_image_id ),
			'thumbnailUrl' => $this->get_rest_attachment_image_url( $featured_image_id, 'thumbnail' ),
			'url'          => $featured_image_url,
			'value'        => $this->get_rest_attachment_alt_text( $featured_image_id ),
			'lastModified' => $this->get_rest_attachment_last_modified( $featured_image_id ),
		);

		return $results;
	}

	/**
	 * Build the template image payload used by REST endpoints.
	 *
	 * Mirrors the /image endpoint structure so product and category payloads stay aligned.
	 *
	 * @param int    $record_id Record ID.
	 * @param string $record_type Record type.
	 * @return array
	 */
	private function get_rest_template_images_payload( $record_id, $record_type ) {
		$record_id     = absint( $record_id );
		$record_type   = sanitize_key( $record_type );
		$results       = array();
		$template_data = wtai_get_template_image_urls( $record_id, $record_type, true, false );

		if ( ! is_array( $template_data ) || empty( $template_data ) ) {
			return $results;
		}

		if ( isset( $template_data['featured_image'] ) && is_array( $template_data['featured_image'] ) && isset( $template_data['featured_image']['imageId'] ) ) {
			$featured_image_id = absint( $template_data['featured_image']['imageId'] );

			if ( $featured_image_id ) {
				$template_data['featured_image']['imageId']      = strval( $featured_image_id );
				$template_data['featured_image']['thumbnailUrl'] = $this->get_rest_attachment_image_url( $featured_image_id, 'thumbnail' );
				$template_data['featured_image']['value']        = $this->get_rest_attachment_alt_text( $featured_image_id );
				$template_data['featured_image']['lastModified'] = $this->get_rest_attachment_last_modified( $featured_image_id );
				$results['featuredImage']                        = $template_data['featured_image'];
			}
		}

		if ( 'product' !== $record_type || empty( $template_data['gallery_images'] ) || ! is_array( $template_data['gallery_images'] ) ) {
			return $results;
		}

		$gallery_images = array();

		foreach ( $template_data['gallery_images'] as $gallery_image ) {
			if ( ! is_array( $gallery_image ) || ! isset( $gallery_image['imageId'] ) ) {
				continue;
			}

			$gallery_image_id = absint( $gallery_image['imageId'] );
			if ( ! $gallery_image_id ) {
				continue;
			}

			$gallery_image['imageId']      = strval( $gallery_image_id );
			$gallery_image['thumbnailUrl'] = $this->get_rest_attachment_image_url( $gallery_image_id, 'thumbnail' );
			$gallery_image['value']        = $this->get_rest_attachment_alt_text( $gallery_image_id );
			$gallery_image['lastModified'] = $this->get_rest_attachment_last_modified( $gallery_image_id );
			$gallery_images[]              = $gallery_image;
		}

		if ( ! empty( $gallery_images ) ) {
			$results['galleryImages'] = $gallery_images;
		}

		return $results;
	}

	/**
	 * Get the current alt text for a media attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	private function get_rest_attachment_alt_text( $attachment_id ) {
		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id ) {
			return '';
		}

		return strval( get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
	}

	/**
	 * Get the last modified timestamp for a media attachment in REST response format.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string|null
	 */
	private function get_rest_attachment_last_modified( $attachment_id ) {
		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id ) {
			return null;
		}

		$attachment_file = get_attached_file( $attachment_id );
		if ( ! $attachment_file || ! file_exists( $attachment_file ) ) {
			return null;
		}

		$last_modified = filemtime( $attachment_file );
		if ( false === $last_modified ) {
			return null;
		}

		return $this->convert_datetime_to_gmt( $last_modified );
	}

	/**
	 * Get supported content types for the content endpoint.
	 *
	 * @return array
	 */
	private function get_supported_content_types() {
		return array( 'post', 'page' );
	}

	/**
	 * Get record counts for the active store using the same inclusion rules as the REST endpoints.
	 *
	 * @param string $from_date MySQL UTC datetime or an empty string.
	 * @return array
	 */
	private function get_current_store_total_counts( $from_date ) {
		return array(
			'product'  => $this->count_rest_posts( 'product', array( 'publish', 'draft', 'private', 'future', 'pending' ), $from_date ),
			'category' => $this->count_rest_product_categories(),
			'post'     => $this->count_rest_posts( 'post', $this->get_rest_content_post_statuses(), $from_date ),
			'page'     => $this->count_rest_posts( 'page', $this->get_rest_content_post_statuses(), $from_date ),
		);
	}

	/**
	 * Add two REST total-count arrays.
	 *
	 * @param array $current Current counts.
	 * @param array $additional Counts to add.
	 * @return array
	 */
	private function add_rest_total_counts( $current, $additional ) {
		foreach ( array( 'product', 'category', 'post', 'page' ) as $record_type ) {
			$current[ $record_type ] = absint( isset( $current[ $record_type ] ) ? $current[ $record_type ] : 0 ) + absint( isset( $additional[ $record_type ] ) ? $additional[ $record_type ] : 0 );
		}

		return $current;
	}

	/**
	 * Count posts for a REST record type without loading the records themselves.
	 *
	 * @param string $post_type Post type.
	 * @param array  $post_statuses Included post statuses.
	 * @param string $from_date MySQL UTC datetime or an empty string.
	 * @return int
	 */
	private function count_rest_posts( $post_type, $post_statuses, $from_date ) {
		if ( empty( $post_statuses ) ) {
			return 0;
		}

		global $wpdb;

		$status_placeholders = implode( ', ', array_fill( 0, count( $post_statuses ), '%s' ) );
		$query               = "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ({$status_placeholders})";
		$query_params        = array_merge( array( $post_type ), array_values( $post_statuses ) );

		if ( '' !== $from_date ) {
			$query         .= ' AND post_modified > %s';
			$query_params[] = $from_date;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		return absint( $wpdb->get_var( $wpdb->prepare( $query, $query_params ) ) );
	}

	/**
	 * Count all product categories for the active store.
	 *
	 * @return int
	 */
	private function count_rest_product_categories() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return absint( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(term_taxonomy_id) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", 'product_cat' ) ) );
	}

	/**
	 * Get the post statuses included by the content endpoint.
	 *
	 * @return array
	 */
	private function get_rest_content_post_statuses() {
		$post_statuses = get_post_stati( array(), 'names' );
		unset( $post_statuses['trash'] );
		$post_statuses = array_values( $post_statuses );

		return empty( $post_statuses ) ? array( 'publish', 'draft', 'private', 'future', 'pending' ) : $post_statuses;
	}

	/**
	 * Get WordPress pages that must not be exposed as standard content records.
	 *
	 * WooCommerce uses these pages to render transactional customer flows rather
	 * than editorial content. The checkout page also serves WooCommerce order-pay
	 * and order-received endpoints. A page with the conventional `404` slug is
	 * likewise an error page, not editorial content.
	 *
	 * @return array
	 */
	private function get_rest_excluded_content_page_ids() {
		$page_ids = array();

		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page_key ) {
				$page_ids[] = wc_get_page_id( $page_key );
			}
		}

		foreach (
			array(
				'woocommerce_cart_page_id',
				'woocommerce_checkout_page_id',
				'woocommerce_myaccount_page_id',
				'woocommerce_order_pay_page_id',
				'woocommerce_order_received_page_id',
				'woocommerce_view_order_page_id',
			) as $option_name
		) {
			$page_ids[] = get_option( $option_name, 0 );
		}

		$error_pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'name'           => '404',
				'fields'         => 'ids',
				'posts_per_page' => -1,
			)
		);

		return array_values(
			array_unique(
				array_filter(
					array_map( 'absint', array_merge( $page_ids, $error_pages ) )
				)
			)
		);
	}

	/**
	 * Get the normalized language for a standard post or page.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $default_language Default language fallback.
	 * @return string
	 */
	private function get_content_post_language( $post_id, $default_language ) {
		$language = $default_language;

		if ( function_exists( 'pll_get_post_language' ) ) {
			$language = pll_get_post_language( $post_id, 'locale' );

			if ( ! $language ) {
				$language = pll_current_language( 'locale' );
			}

			if ( ! $language ) {
				$language = pll_default_language( 'locale' );
			}
		} else {
			$wpml_language = apply_filters( 'wpml_post_language_details', null, $post_id );

			if ( is_array( $wpml_language ) && ! empty( $wpml_language['locale'] ) ) {
				$language = $wpml_language['locale'];
			}
		}

		return $this->get_rest_language_with_country_mapping( $language );
	}

	/**
	 * Check whether two REST language codes should be treated as the same language.
	 *
	 * Allows locale and language-only forms such as "en-US" and "en" to match while
	 * still treating different explicit regions such as "en-US" and "en-GB" as distinct.
	 *
	 * @param string $requested_language Requested language code.
	 * @param string $content_language Content language code.
	 * @return bool
	 */
	private function rest_languages_match( $requested_language, $content_language ) {
		$requested_language = $this->normalize_rest_language_code( $requested_language );
		$content_language   = $this->normalize_rest_language_code( $content_language );

		if ( '' === $requested_language || '' === $content_language ) {
			return false;
		}

		if ( $requested_language === $content_language ) {
			return true;
		}

		$requested_language_parts = explode( '-', $requested_language );
		$content_language_parts   = explode( '-', $content_language );

		if ( empty( $requested_language_parts[0] ) || empty( $content_language_parts[0] ) ) {
			return false;
		}

		if ( $requested_language_parts[0] !== $content_language_parts[0] ) {
			return false;
		}

		return 1 === count( $requested_language_parts ) || 1 === count( $content_language_parts );
	}

	/**
	 * Get public post meta values for the content endpoint.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private function get_content_rest_attributes( $post_id ) {
		$raw_meta   = get_post_meta( $post_id );
		$attributes = array();

		foreach ( $raw_meta as $meta_key => $meta_values ) {
			if ( is_protected_meta( $meta_key, 'post' ) ) {
				continue;
			}

			if ( $this->is_rest_excluded_system_meta_key( $meta_key ) ) {
				continue;
			}

			if ( ! is_array( $meta_values ) || empty( $meta_values ) ) {
				continue;
			}

			$meta_value = 1 === count( $meta_values ) ? maybe_unserialize( $meta_values[0] ) : array_map( 'maybe_unserialize', $meta_values );

			if ( is_array( $meta_value ) || is_object( $meta_value ) ) {
				$meta_value = wp_json_encode( $meta_value );
			}

			if ( null === $meta_value || false === $meta_value ) {
				continue;
			}

			$meta_value = trim( (string) $meta_value );
			if ( '' === $meta_value ) {
				continue;
			}

			$attributes[] = array(
				'key'   => $meta_key,
				'label' => $meta_key,
				'value' => $meta_value,
				'type'  => 'field',
			);
		}

		usort(
			$attributes,
			static function ( $left, $right ) {
				return strcasecmp( (string) $left['key'], (string) $right['key'] );
			}
		);

		return $attributes;
	}

	/**
	 * Check whether a REST attribute meta key should be excluded as system metadata.
	 *
	 * Supports exact keys and simple prefix wildcards ending in "*", such as "_yoast_wpseo_*".
	 *
	 * @param string $meta_key Meta key.
	 * @return bool
	 */
	private function is_rest_excluded_system_meta_key( $meta_key ) {
		return wtai_is_excluded_system_meta_key( $meta_key );
	}

	/**
	 * Build the final product attribute payload for the REST product endpoint.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @param string     $attribute_key Optional attribute key filter.
	 * @return array
	 */
	private function get_product_rest_consolidated_attributes( $product, $attribute_key = '' ) {
		$moved_builtin_attributes = $this->get_product_rest_moved_builtin_attributes( $product );
		$normalized_attributes    = $this->get_product_rest_attribute_payload( $product );
		$duplicate_builtin_keys   = array(
			'ean',
			'stock_status',
			'weight',
			'length',
			'width',
			'height',
			'price',
			'regular_price',
			'sale_price',
			'sale_price_date_from',
			'sale_price_date_to',
			'tags',
			'catalog_visibility',
			'stock_quantity',
		);

		$normalized_attributes = array_values(
			array_filter(
				$normalized_attributes,
				static function ( $attribute ) use ( $duplicate_builtin_keys ) {
					return ! isset( $attribute['key'] ) || ! in_array( $attribute['key'], $duplicate_builtin_keys, true );
				}
			)
		);

		$attributes = array_merge( $moved_builtin_attributes, $normalized_attributes );
		$attributes = array_map(
			static function ( $attribute ) {
				if ( is_array( $attribute ) ) {
					$attribute['valueType'] = 'Text';
				}

				return $attribute;
			},
			$attributes
		);

		if ( '' === $attribute_key ) {
			return $attributes;
		}

		return array_values(
			array_filter(
				$attributes,
				static function ( $attribute ) use ( $attribute_key ) {
					return isset( $attribute['key'] ) && $attribute_key === $attribute['key'];
				}
			)
		);
	}

	/**
	 * Build moved builtin product attributes for the REST product endpoint.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @return array
	 */
	private function get_product_rest_moved_builtin_attributes( $product ) {
		return array(
			array(
				'key'   => 'ean',
				'label' => 'GTIN, UPC, EAN, or ISBN / Barcode (ISBN, UPC, GTIN, etc.)',
				'value' => $product->get_global_unique_id(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'stock_status',
				'label' => 'Stock Status',
				'value' => $this->get_product_rest_stock_status( $product ),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'weight',
				'label' => 'Weight',
				'value' => $product->get_weight(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'length',
				'label' => 'Length',
				'value' => $product->get_length(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'width',
				'label' => 'Width',
				'value' => $product->get_width(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'height',
				'label' => 'Height',
				'value' => $product->get_height(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'price',
				'label' => 'Price',
				'value' => $product->get_price(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'regular_price',
				'label' => 'Regular Price',
				'value' => $product->get_regular_price(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'sale_price',
				'label' => 'Special Price / Sale Price / Compare at Price',
				'value' => $product->get_sale_price(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'sale_price_date_from',
				'label' => 'Sale Price Date From',
				'value' => $this->format_rest_product_date( $product->get_date_on_sale_from() ),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'sale_price_date_to',
				'label' => 'Sale Price Date To',
				'value' => $this->format_rest_product_date( $product->get_date_on_sale_to() ),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'currency',
				'label' => 'Currency',
				'value' => get_woocommerce_currency(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'tags',
				'label' => 'Tags',
				'value' => $this->get_product_rest_terms( $product, 'product_tag' ),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'catalog_visibility',
				'label' => 'Visibility (Catalog/Search visibility)',
				'value' => $product->get_catalog_visibility(),
				'type'  => 'builtin',
			),
			array(
				'key'   => 'stock_quantity',
				'label' => 'Stock quantity',
				'value' => $product->get_stock_quantity(),
				'type'  => 'builtin',
			),
		);
	}

	/**
	 * Build normalized product attributes for the REST product endpoint.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @param string     $attribute_key Optional attribute key filter.
	 * @return array
	 */
	private function get_product_rest_attribute_payload( $product, $attribute_key = '' ) {
		if ( ! $product ) {
			return array();
		}

		$attributes = array_merge(
			$this->get_product_rest_builtin_attributes( $product ),
			$this->get_product_rest_custom_attributes( $product ),
			$this->get_product_rest_custom_fields_attributes( $product )
		);

		if ( '' === $attribute_key ) {
			return $attributes;
		}

		return array_values(
			array_filter(
				$attributes,
				static function ( $attribute ) use ( $attribute_key ) {
					return isset( $attribute['key'] ) && $attribute_key === $attribute['key'];
				}
			)
		);
	}

	/**
	 * Build the normalized builtin product attributes.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @return array
	 */
	private function get_product_rest_builtin_attributes( $product ) {
		$product_data             = wtai_get_product_data( $product->get_id() );
		$product_type             = isset( $product_data['type'] ) ? $product_data['type'] : '';
		$is_simple_bundle         = ! empty( $product_data['is_simple_bundle'] );
		$product_type_api_mapping = $product_type ? wtai_get_product_type_api_mapping( $product_type, $is_simple_bundle ) : '';
		$is_virtual               = ! empty( $product_data['is_virtual'] );
		$is_downloadable          = ! empty( $product_data['is_downloadable'] );
		$tag_names                = wp_list_pluck( $this->get_product_rest_terms( $product, 'product_tag' ), 'name' );
		$builtin_attributes_map   = $this->get_product_rest_builtin_attribute_definitions();

		$builtin_attributes_map['sku']['value']                  = $product->get_sku();
		$builtin_attributes_map['ean']['value']                  = $product->get_global_unique_id();
		$builtin_attributes_map['stock_status']['value']         = $this->get_product_rest_stock_status( $product );
		$builtin_attributes_map['weight']['value']               = $product->get_weight();
		$builtin_attributes_map['length']['value']               = $product->get_length();
		$builtin_attributes_map['width']['value']                = $product->get_width();
		$builtin_attributes_map['height']['value']               = $product->get_height();
		$builtin_attributes_map['weight_unit']['value']          = get_option( 'woocommerce_weight_unit' );
		$builtin_attributes_map['dimension_unit']['value']       = get_option( 'woocommerce_dimension_unit' );
		$builtin_attributes_map['price']['value']                = $product->get_price();
		$builtin_attributes_map['regular_price']['value']        = $product->get_regular_price();
		$builtin_attributes_map['tags']['value']                 = implode( ', ', $tag_names );
		$builtin_attributes_map['product_type']['value']         = $product_type_api_mapping;
		$builtin_attributes_map['is_virtual']['value']           = $is_downloadable ? true : $is_virtual;
		$builtin_attributes_map['is_downloadable']['value']      = $is_downloadable;
		$builtin_attributes_map['sale_price']['value']           = $product->get_sale_price();
		$builtin_attributes_map['sale_price_date_from']['value'] = $this->format_rest_product_date( $product->get_date_on_sale_from() );
		$builtin_attributes_map['sale_price_date_to']['value']   = $this->format_rest_product_date( $product->get_date_on_sale_to() );
		$builtin_attributes_map['catalog_visibility']['value']   = $product->get_catalog_visibility();
		$builtin_attributes_map['product_visibility']['value']   = $this->get_product_rest_post_visibility( $product->get_id() );
		$builtin_attributes_map['stock_quantity']['value']       = $product->get_stock_quantity();

		return $this->normalize_product_rest_attribute_map( $builtin_attributes_map, 'builtin' );
	}

	/**
	 * Get a REST-compatible product stock status.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @return string
	 */
	private function get_product_rest_stock_status( $product ) {
		$stock_status = $product->get_stock_status();

		return 'onbackorder' === $stock_status ? 'backorder' : $stock_status;
	}

	/**
	 * Get builtin product attribute definitions shared by REST endpoints.
	 *
	 * @return array
	 */
	private function get_product_rest_builtin_attribute_definitions() {
		return array(
			'sku'                  => array(
				'label' => 'SKU',
			),
			'ean'                  => array(
				'label' => 'GTIN, UPC, EAN, or ISBN / Barcode (ISBN, UPC, GTIN, etc.)',
			),
			'stock_status'         => array(
				'label' => 'Stock Status',
			),
			'weight'               => array(
				'label' => 'Weight',
			),
			'length'               => array(
				'label' => 'Length',
			),
			'width'                => array(
				'label' => 'Width',
			),
			'height'               => array(
				'label' => 'Height',
			),
			'weight_unit'          => array(
				'label' => 'Weight Unit',
			),
			'dimension_unit'       => array(
				'label' => 'Dimension Unit',
			),
			'price'                => array(
				'label' => 'Price',
			),
			'regular_price'        => array(
				'label' => 'Regular Price',
			),
			'tags'                 => array(
				'label' => 'Tags',
			),
			'product_type'         => array(
				'label' => 'Product Type',
			),
			'is_virtual'           => array(
				'label' => 'Virtual',
			),
			'is_downloadable'      => array(
				'label' => 'Downloadable',
			),
			'sale_price'           => array(
				'label' => 'Special Price / Sale Price / Compare at Price',
			),
			'sale_price_date_from' => array(
				'label' => 'Sale Price Date From',
			),
			'sale_price_date_to'   => array(
				'label' => 'Sale Price Date To',
			),
			'catalog_visibility'   => array(
				'label' => 'Visibility (Catalog/Search visibility)',
			),
			'product_visibility'   => array(
				'label' => 'Product Visibility',
			),
			'stock_quantity'       => array(
				'label' => 'Stock quantity',
			),
		);
	}

	/**
	 * Build the normalized WooCommerce product attributes.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @return array
	 */
	private function get_product_rest_custom_attributes( $product ) {
		$product_attributes = array();

		foreach ( $product->get_attributes() as $key => $attribute ) {
			$attribute_name  = '';
			$attribute_value = '';
			$attribute_key   = sanitize_title( $key );
			$global_id       = 0;

			if ( $attribute instanceof WC_Product_Attribute ) {
				$attribute_name  = $attribute->get_name();
				$attribute_value = str_replace( ', ', '|', $product->get_attribute( $key ) );
				$attribute_key   = sanitize_title( $attribute_name );

				$global_id = $attribute->get_id();
				if ( 0 !== $global_id ) {
					$attribute_name  = wc_attribute_label( $key, $product );
					$attribute_value = str_replace( ', ', '|', $product->get_attribute( $key ) );
					$attribute_key   = sanitize_title( preg_replace( '/^pa_/', '', $key ) );
				}
			} else {
				$attribute_name  = wc_attribute_label( $key, $product );
				$attribute_value = is_scalar( $attribute ) ? (string) $attribute : '';

				if ( 0 === strpos( $key, 'pa_' ) ) {
					$attribute_key = sanitize_title( preg_replace( '/^pa_/', '', $key ) );
				}
			}

			if ( strpos( $attribute_value, '|' ) !== false ) {
				$attribute_value = explode( '|', $attribute_value );
			}

			if ( is_array( $attribute_value ) ) {
				$attribute_value = implode( ', ', array_map( 'trim', $attribute_value ) );
			}

			$item = array(
				'key'       => $attribute_key,
				'label'     => $attribute_name,
				'value'     => $attribute_value,
				'type'      => 'attribute',
				'valueType' => 'Text',
			);
			if ( $global_id > 0 ) {
				$item['id'] = (string) $global_id;
			}
			$product_attributes[] = $item;
		}

		return array_values(
			array_filter(
				$product_attributes,
				function ( $attribute ) {
					return isset( $attribute['id'] ) || $this->has_product_rest_attribute_value( $attribute );
				}
			)
		);
	}

	/**
	 * Build normalized custom field product attributes.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @return array
	 */
	private function get_product_rest_custom_fields_attributes( $product ) {
		$product_fields     = wtai_get_product_custom_field_and_values_by_product_id( $product->get_id() );
		$custom_field_items = array();

		foreach ( $product_fields as $custom_field_key => $custom_field_value ) {
			if ( $this->is_rest_excluded_system_meta_key( $custom_field_key ) ) {
				continue;
			}

			$custom_field_items[] = array(
				'key'       => $custom_field_key,
				'label'     => $custom_field_key,
				'value'     => $custom_field_value,
				'type'      => 'field',
				'valueType' => 'Text',
			);
		}

		return array_values(
			array_filter(
				$custom_field_items,
				array( $this, 'has_product_rest_attribute_value' )
			)
		);
	}

	/**
	 * Build normalized variants for variable products.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @param string     $attribute_key Optional attribute key filter.
	 * @return array
	 */
	private function get_product_rest_variants( $product, $attribute_key = '' ) {
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return array();
		}

		$variants = array();

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( ! $variation ) {
				continue;
			}

			$variants[] = array(
				'id'                => strval( $variation_id ),
				'name'              => $variation->get_name(),
				'sku'               => $variation->get_sku(),
				'description'       => $variation->get_description( 'edit' ),
				'url'               => $variation->get_permalink(),
				'mainImageUrl'      => $this->get_rest_attachment_image_url( $variation->get_image_id(), 'woocommerce_product_image' ),
				'thumbnailImageUrl' => $this->get_rest_attachment_image_url( $variation->get_image_id(), 'thumbnail' ),
				'attributes'        => $this->get_product_rest_attribute_payload( $variation, $attribute_key ),
			);
		}

		return $variants;
	}

	/**
	 * Normalize a keyed product attribute map into the public REST shape.
	 *
	 * @param array  $attribute_map Attribute definitions keyed by API key.
	 * @param string $type Attribute type.
	 * @return array
	 */
	private function normalize_product_rest_attribute_map( $attribute_map, $type ) {
		$normalized_attributes = array();

		foreach ( $attribute_map as $key => $attribute_data ) {
			$normalized_attributes[] = array(
				'key'       => $key,
				'label'     => isset( $attribute_data['label'] ) ? $attribute_data['label'] : '',
				'value'     => isset( $attribute_data['value'] ) ? $attribute_data['value'] : '',
				'type'      => $type,
				'valueType' => 'Text',
			);
		}

		return array_values(
			array_filter(
				$normalized_attributes,
				array( $this, 'has_product_rest_attribute_value' )
			)
		);
	}

	/**
	 * Check whether a normalized attribute has a value worth returning.
	 *
	 * @param array $attribute Normalized attribute data.
	 * @return bool
	 */
	private function has_product_rest_attribute_value( $attribute ) {
		if ( ! is_array( $attribute ) || ! array_key_exists( 'value', $attribute ) ) {
			return false;
		}

		if ( is_array( $attribute['value'] ) ) {
			return ! empty( $attribute['value'] );
		}

		if ( is_bool( $attribute['value'] ) || is_int( $attribute['value'] ) || is_float( $attribute['value'] ) ) {
			return true;
		}

		return null !== $attribute['value'] && '' !== trim( strval( $attribute['value'] ) );
	}

	/**
	 * Get the WordPress visibility label for a product post.
	 *
	 * @param int $product_id Product ID.
	 * @return string
	 */
	private function get_product_rest_post_visibility( $product_id ) {
		$post = get_post( $product_id );

		if ( ! $post ) {
			return '';
		}

		if ( 'private' === $post->post_status ) {
			return 'Private';
		}

		if ( ! empty( $post->post_password ) ) {
			return 'Password protected';
		}

		return 'Public';
	}

	/**
	 * Format a WooCommerce date for the REST product endpoint.
	 *
	 * @param WC_DateTime|DateTime|string|null $date Product date.
	 * @return string|null
	 */
	private function format_rest_product_date( $date ) {
		if ( empty( $date ) ) {
			return null;
		}

		if ( $date instanceof WC_DateTime || $date instanceof DateTime ) {
			$date_utc = clone $date;
			$date_utc->setTimezone( new DateTimeZone( 'UTC' ) );

			return $date_utc->format( 'Y-m-d\TH:i:s.v\Z' );
		}

		if ( is_string( $date ) && '' !== $date ) {
			return get_gmt_from_date( $date, 'Y-m-d\TH:i:s.v\Z' );
		}

		return null;
	}

	/**
	 * Get formatted product terms for the REST product endpoint.
	 *
	 * @param WC_Product $product  WooCommerce product object.
	 * @param string     $taxonomy Product taxonomy.
	 * @return array
	 */
	private function get_product_rest_terms( $product, $taxonomy ) {
		$term_ids = array();

		if ( 'product_cat' === $taxonomy ) {
			$term_ids = $product->get_category_ids();
		} elseif ( 'product_tag' === $taxonomy ) {
			$term_ids = $product->get_tag_ids();
		}

		if ( empty( $term_ids ) || ! is_array( $term_ids ) ) {
			return array();
		}

		$terms = array();

		foreach ( $term_ids as $term_id ) {
			$term = get_term( $term_id, $taxonomy );

			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}

			$terms[] = array(
				'ID'   => intval( $term->term_id ),
				'name' => $term->name,
			);
		}

		return $terms;
	}

	/**
	 * Get normalized product attributes for the REST product endpoint.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @return array
	 */
	private function get_product_rest_attributes( $product ) {
		$product_attributes = array();

		foreach ( $product->get_attributes() as $key => $attribute ) {
			$attribute_name  = $attribute->get_name();
			$attribute_value = str_replace( ', ', '|', $product->get_attribute( $key ) );

			if ( 0 !== $attribute->get_id() ) {
				$attribute_name  = wc_attribute_label( $key );
				$attribute_value = $product->get_attribute( $key );
				$attribute_value = str_replace( ', ', '|', $attribute_value );
			}

			if ( strpos( $attribute_value, '|' ) !== false ) {
				$attribute_value = explode( '|', $attribute_value );
				$attribute_value = array_map( 'trim', $attribute_value );
			}

			if ( is_array( $attribute_value ) ) {
				$attribute_value = implode( ', ', array_map( 'trim', $attribute_value ) );
			}

			$product_attributes[] = array(
				'id'      => $attribute->get_id(),
				'name'    => $attribute_name,
				'options' => $attribute_value,
			);
		}

		return $product_attributes;
	}

	/**
	 * Get the product attributes shown in the bulk modal.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_product_attributes( $request ) {
		$store_id            = sanitize_text_field( $request->get_param( 'storeId' ) );
		$store_id_validation = $this->validate_store_id( $store_id );
		if ( is_wp_error( $store_id_validation ) ) {
			return $store_id_validation;
		}

		$globals_only  = 'global' === $request->get_param( 'scope' );
		$language      = $request->get_param( 'language' );
		$language_code = null;
		if ( $globals_only && null === $language ) {
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}
		if ( null !== $language ) {
			$language = is_string( $language ) ? $this->normalize_rest_language_code( $language ) : '';
			if ( '' === $language ) {
				return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			if ( ! in_array( $language, $this->get_store_rest_languages(), true ) ) {
				return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
			}

			if ( wtai_is_multilingual_plugin_active() ) {
				$language_code = $this->get_rest_language_source_code( $language );
				if ( '' === $language_code ) {
					return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
				}
			}
		} elseif ( wtai_is_multilingual_plugin_active() ) {
			$language_code = '';
		}

		if ( $globals_only ) {
			return $this->get_global_product_attributes( $store_id, $language );
		}

		$product_attr  = wtai_get_product_attr( null, $language_code );
		$response_data = array();

		foreach ( $this->get_product_rest_builtin_attribute_definitions() as $key => $attribute_data ) {
			$response_data[] = array(
				'key'   => $key,
				'label' => isset( $attribute_data['label'] ) ? $attribute_data['label'] : '',
				'type'  => 'builtin',
			);
		}

		foreach ( $product_attr['attributes'] as $key => $label ) {
			$response_data[] = array(
				'key'   => $key,
				'label' => $label,
				'type'  => 'attribute',
			);
		}

		foreach ( wtai_get_product_custom_fields( false, $language_code ) as $custom_field ) {
			if ( $this->is_rest_excluded_system_meta_key( $custom_field ) ) {
				continue;
			}

			$response_data[] = array(
				'key'   => $custom_field,
				'label' => $custom_field,
				'type'  => 'field',
			);
		}

		usort(
			$response_data,
			static function ( $left, $right ) {
				return strcasecmp( (string) $left['label'], (string) $right['label'] );
			}
		);

		return new WP_REST_Response(
			array(
				'data' => $this->normalize_product_attribute_list_for_response( $response_data ),
			),
			200
		);
	}

	/**
	 * Confirm WooCommerce registry support on the connected site.
	 *
	 * @return bool
	 */
	private function supports_global_product_attributes() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_attribute_taxonomies' );
	}

	/**
	 * Return the definitions registered for the exact store and validated language.
	 *
	 * @param string $store_id Current store ID.
	 * @param string $language Advertised store language.
	 * @return WP_REST_Response|WP_Error
	 */
	private function get_global_product_attributes( $store_id, $language ) {
		if ( ! $this->supports_global_product_attributes() ) {
			return new WP_Error( 'wtai_global_attributes_unavailable', __( 'WooCommerce global attributes are unavailable.', 'writetext-ai' ), array( 'status' => 404 ) );
		}

		$definitions = array();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$definitions[] = array(
				'attributeId' => (int) $attribute->attribute_id,
				'key'         => $attribute->attribute_name,
				'label'       => '' !== trim( $attribute->attribute_label ) ? $attribute->attribute_label : $attribute->attribute_name,
			);
		}

		return new WP_REST_Response(
			array(
				'scope'    => 'global',
				'storeId'  => $store_id,
				'language' => $language,
				'data'     => $definitions,
			),
			200
		);
	}

	/**
	 * Create or update product attributes or custom fields in bulk.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 * @throws Throwable Re-throws unexpected failures after recording safe diagnostics.
	 */
	public function upsert_product_attribute( $request ) {
		$log_file                   = 'writextai-rest-product-attributes.log';
		$data                       = $request->get_json_params();
		$store_id                   = isset( $data['storeId'] ) ? sanitize_text_field( $data['storeId'] ) : '';
		$products                   = isset( $data['products'] ) ? $data['products'] : array();
		$no_update_on_modified_date = isset( $data['noUpdateOnModifiedDate'] ) ? $this->normalize_rest_boolean( $data['noUpdateOnModifiedDate'] ) : false;
		$create_variants            = isset( $data['createVariants'] ) ? $this->normalize_rest_boolean( $data['createVariants'] ) : false;

		if ( isset( $data['recordId'] ) ) {
			$this->log_transfer_outcome( $log_file, 'product_attributes', 0, 'failed', 'wtai_invalid_payload', array( 'message' => 'Use the products array instead of top-level recordId.' ) );
			return new WP_Error(
				'wtai_invalid_payload',
				__( 'Top-level recordId is no longer supported. Use the products array.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$store_blog_id = $this->get_store_blog_id( $store_id );
		if ( is_wp_error( $store_blog_id ) ) {
			$this->log_transfer_outcome( $log_file, 'product_attributes', 0, 'failed', $store_blog_id->get_error_code(), array( 'message' => $store_blog_id->get_error_message() ) );
			return $store_blog_id;
		}

		$switched_blog = get_current_blog_id() !== $store_blog_id;
		if ( $switched_blog ) {
			switch_to_blog( $store_blog_id );
		}

		try {
			$normalized_products = $this->normalize_bulk_product_attribute_payload( $products );
			if ( is_wp_error( $normalized_products ) ) {
				$this->log_transfer_outcome( $log_file, 'product_attributes', 0, 'failed', $normalized_products->get_error_code(), array( 'message' => $normalized_products->get_error_message() ) );
				return $normalized_products;
			}

			$success = array();
			$failed  = array();
			$skipped = array();

			foreach ( $normalized_products as $product_update ) {
				$attribute_results         = array();
				$has_non_skipped_attribute = false;

				foreach ( $product_update['attributes'] as $attribute_update ) {
					if ( 'skipped' === $attribute_update['type'] ) {
						$attribute_results[] = array(
							'key'       => $attribute_update['key'],
							'label'     => $attribute_update['label'],
							'value'     => $attribute_update['value'],
							'type'      => 'builtin',
							'operation' => 'skipped',
						);
						continue;
					}

					if ( 'builtin' === $attribute_update['type'] ) {
						$attribute_results[] = $this->apply_product_translated_builtin_attribute_update(
							$product_update['record_id'],
							$attribute_update,
							$no_update_on_modified_date
						);
						continue;
					}

					if ( 'field' === $attribute_update['type'] ) {
						$attribute_results[] = $this->apply_product_custom_field_update(
							$product_update['record_id'],
							$attribute_update,
							$no_update_on_modified_date
						);
						continue;
					}

					$attribute_results[] = $this->apply_product_custom_attribute_update(
						$product_update['record_id'],
						$attribute_update,
						$no_update_on_modified_date,
						$create_variants
					);
				}

				// Reserved slugs can be skipped by the write handler as well as by input routing.
				foreach ( $attribute_results as $attribute_result ) {
					if ( 'skipped' !== ( $attribute_result['operation'] ?? '' ) ) {
						$has_non_skipped_attribute = true;
						break;
					}
				}

				if ( $create_variants && $has_non_skipped_attribute && ! $this->has_product_attribute_update_error( $attribute_results ) ) {
					$variation_result = $this->create_missing_product_variants( $product_update['record_id'] );
					if ( is_wp_error( $variation_result ) ) {
						$attribute_results[] = array(
							'operation'  => 'error',
							'error_code' => $variation_result->get_error_code(),
							'message'    => $variation_result->get_error_message(),
						);
					}
				}

				foreach ( $attribute_results as $attribute_index => $attribute_result ) {
					$this->log_product_attribute_outcome( $product_update['record_id'], $attribute_result, $product_update['attributes'][ $attribute_index ] ?? array() );
				}

				$record_id       = strval( $product_update['record_id'] );
				$has_failed      = false;
				$all_are_skipped = true;

				foreach ( $attribute_results as $attribute_result ) {
					if ( isset( $attribute_result['operation'] ) && 'error' === $attribute_result['operation'] ) {
						$has_failed = true;
						break;
					}

					if ( ! isset( $attribute_result['operation'] ) || ! in_array( $attribute_result['operation'], array( 'unchanged', 'skipped' ), true ) ) {
						$all_are_skipped = false;
					}
				}

				if ( $has_failed ) {
					$failed[] = $record_id;
				} elseif ( $all_are_skipped ) {
					$skipped[] = $record_id;
				} else {
					$success[] = $record_id;
				}
			}

			return new WP_REST_Response(
				array(
					'success' => array_values( array_unique( $success ) ),
					'failed'  => array_values( array_unique( $failed ) ),
					'skipped' => array_values( array_unique( $skipped ) ),
				),
				200
			);
		} catch ( Throwable $exception ) {
			$this->log_transfer_outcome( $log_file, 'product_attributes', $product_update['record_id'] ?? 0, 'failed', 'uncaught_attribute_transfer_error', array( 'message' => 'Uncaught ' . get_class( $exception ) . '; see the PHP error log for details.' ) );
			throw $exception;
		} finally {
			if ( $switched_blog ) {
				restore_current_blog();
			}
		}
	}

	/**
	 * Save the representative products for a category.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_representative_products( $request ) {
		$data      = $request->get_json_params();
		$store_id  = isset( $data['storeId'] ) ? sanitize_text_field( $data['storeId'] ) : '';
		$language  = isset( $data['language'] ) ? sanitize_text_field( $data['language'] ) : '';
		$record_id = isset( $data['recordId'] ) ? absint( $data['recordId'] ) : 0;
		$products  = isset( $data['products'] ) ? $data['products'] : array();

		$store_id_validation = $this->validate_store_id( $store_id );
		if ( is_wp_error( $store_id_validation ) ) {
			return $store_id_validation;
		}

		if ( ! $language ) {
			return new WP_Error( 'wtai_invalid_language', __( 'Invalid language.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$languages = $this->get_store_rest_languages();
		if ( ! in_array( $language, $languages, true ) ) {
			return new WP_Error( 'wtai_language_not_found', __( 'Language not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		if ( ! $record_id ) {
			return new WP_Error( 'wtai_invalid_record_id', __( 'Invalid record ID.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$category = get_term( $record_id, 'product_cat' );
		if ( ! $category || is_wp_error( $category ) ) {
			return new WP_Error( 'wtai_category_not_found', __( 'Category not found.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$category_language = $this->get_rest_language_with_country_mapping(
			apply_filters( 'wtai_language_code_by_category', wtai_get_site_language(), $record_id, false )
		);
		if ( $category_language !== $language ) {
			return new WP_Error(
				'wtai_language_mismatch',
				__( 'Category language does not match the requested language.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( ! is_array( $products ) ) {
			return new WP_Error(
				'wtai_invalid_products_payload',
				__( 'Products must be an array.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$normalized_products = $this->normalize_representative_product_ids( $products );
		$max_products        = $this->get_max_representative_products_limit();

		if ( count( $normalized_products ) > $max_products ) {
			return new WP_Error(
				'wtai_too_many_representative_products',
				sprintf(
					/* translators: %d: maximum number of representative products */
					__( 'You can only save up to %d representative products.', 'writetext-ai' ),
					$max_products
				),
				array( 'status' => 400 )
			);
		}

		$valid_products = array();

		foreach ( $normalized_products as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				return new WP_Error(
					'wtai_product_not_found',
					__( 'One or more products were not found.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}

			if ( ! has_term( $record_id, 'product_cat', $product_id ) ) {
				return new WP_Error(
					'wtai_product_category_mismatch',
					__( 'One or more products do not belong to the requested category.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}

			$product_language = $this->get_rest_language_with_country_mapping(
				apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), array( $product_id ), false )
			);

			if ( $product_language !== $language ) {
				return new WP_Error(
					'wtai_product_language_mismatch',
					__( 'One or more products do not match the requested language.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}

			$valid_products[] = $product_id;
		}

		update_term_meta( $record_id, 'wtai_category_representative_products', $valid_products );

		return new WP_REST_Response(
			array(
				'success'  => true,
				'storeId'  => wtai_get_store_id(),
				'language' => $language,
				'recordId' => strval( $record_id ),
				'products' => array_map( 'strval', $valid_products ),
			),
			200
		);
	}

	/**
	 * Normalize the bulk product attribute payload before any writes occur.
	 *
	 * @param mixed $products Raw products payload.
	 * @return array|WP_Error
	 */
	private function normalize_bulk_product_attribute_payload( $products ) {
		if ( ! is_array( $products ) || empty( $products ) ) {
			return new WP_Error(
				'wtai_invalid_products_payload',
				__( 'Products must be a non-empty array.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$normalized_products = array();

		foreach ( $products as $product_index => $product_data ) {
			if ( ! is_array( $product_data ) ) {
				return new WP_Error(
					'wtai_invalid_product_payload',
					sprintf(
						/* translators: %d: product item index. */
						__( 'Product item %d is invalid.', 'writetext-ai' ),
						$product_index
					),
					array( 'status' => 400 )
				);
			}

			$product = $this->resolve_product_for_attribute_upsert( $product_data );
			if ( is_wp_error( $product ) ) {
				return $product;
			}

			$attributes = isset( $product_data['attributes'] ) ? $product_data['attributes'] : array();
			if ( ! is_array( $attributes ) || empty( $attributes ) ) {
				return new WP_Error(
					'wtai_invalid_attributes_payload',
					sprintf(
						/* translators: %s: product identifier. */
						__( 'Product %s must include a non-empty attributes array.', 'writetext-ai' ),
						$product->get_id()
					),
					array( 'status' => 400 )
				);
			}

			$normalized_attributes = array();
			foreach ( $attributes as $attribute_index => $attribute_data ) {
				$normalized_attribute = $this->normalize_product_attribute_upsert_item( $attribute_data, $product, $attribute_index );
				if ( is_wp_error( $normalized_attribute ) ) {
					return $normalized_attribute;
				}

				$normalized_attributes[] = $normalized_attribute;
			}

			$normalized_products[] = array(
				'record_id'  => $product->get_id(),
				'wtai_id'    => (string) get_post_meta( $product->get_id(), 'wtai_id', true ),
				'attributes' => $normalized_attributes,
			);
		}

		return $normalized_products;
	}

	/**
	 * Resolve a product for the bulk attribute upsert endpoint.
	 *
	 * @param array $product_data Raw product payload.
	 * @return WC_Product|WP_Error
	 */
	private function resolve_product_for_attribute_upsert( $product_data ) {
		$record_id = isset( $product_data['recordId'] ) ? absint( $product_data['recordId'] ) : 0;
		$wtai_id   = isset( $product_data['wtai_id'] ) ? sanitize_text_field( $product_data['wtai_id'] ) : '';

		if ( ! $record_id && '' === $wtai_id ) {
			return new WP_Error(
				'wtai_invalid_product_identifier',
				__( 'Each product must include either recordId or wtai_id.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( $record_id ) {
			if ( ! in_array( get_post_type( $record_id ), array( 'product', 'product_variation' ), true ) ) {
				return new WP_Error(
					'wtai_product_not_found',
					__( 'Product not found.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}

			$product = wc_get_product( $record_id );
			if ( $product ) {
				return $product;
			}

			return new WP_Error(
				'wtai_product_not_found',
				__( 'Product not found.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$product_ids = get_posts(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post_status'    => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				'meta_key'       => 'wtai_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $wtai_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'         => 'ids',
				'posts_per_page' => 2,
			)
		);

		if ( empty( $product_ids ) ) {
			return new WP_Error(
				'wtai_product_not_found',
				__( 'Product not found for the provided wtai_id.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( count( $product_ids ) > 1 ) {
			return new WP_Error(
				'wtai_duplicate_wtai_id',
				__( 'Multiple products share the provided wtai_id.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$product = wc_get_product( $product_ids[0] );
		if ( $product ) {
			return $product;
		}

		return new WP_Error(
			'wtai_product_not_found',
			__( 'Product not found for the provided wtai_id.', 'writetext-ai' ),
			array( 'status' => 400 )
		);
	}

	/**
	 * Normalize one attribute entry in the bulk upsert payload.
	 *
	 * @param mixed      $attribute_data Raw attribute payload.
	 * @param WC_Product $product Product being updated.
	 * @param int        $attribute_index Attribute index for error messages.
	 * @return array|WP_Error
	 */
	private function normalize_product_attribute_upsert_item( $attribute_data, $product, $attribute_index ) {
		$product_id = $product->get_id();
		if ( ! is_array( $attribute_data ) ) {
			return new WP_Error(
				'wtai_invalid_attribute_payload',
				sprintf(
					/* translators: 1: product ID, 2: attribute index. */
					__( 'Product %1$d attribute item %2$d is invalid.', 'writetext-ai' ),
					$product_id,
					$attribute_index
				),
				array( 'status' => 400 )
			);
		}

		$source_key = isset( $attribute_data['key'] ) && is_string( $attribute_data['key'] ) ? $attribute_data['key'] : '';
		$key        = sanitize_key( $source_key );
		$label      = isset( $attribute_data['label'] ) ? sanitize_text_field( $attribute_data['label'] ) : '';
		$type       = isset( $attribute_data['type'] ) ? sanitize_key( $attribute_data['type'] ) : '';

		// Existing WordPress fields can have case, spaces or punctuation in their exact meta keys.
		if ( 'field' === $type && $source_key !== $key ) {
			if ( '' === trim( $source_key ) || is_protected_meta( $source_key, 'post' ) || $this->is_rest_excluded_system_meta_key( $source_key )
				|| ! metadata_exists( 'post', $product_id, $source_key ) ) {
				return new WP_Error(
					'wtai_custom_field_key_unavailable',
					__( 'The requested custom field is unavailable for this product.', 'writetext-ai' ),
					array( 'status' => 400 )
				);
			}
			$key = $source_key;
		}

		if ( '' === $key ) {
			return new WP_Error(
				'wtai_invalid_attribute_key',
				sprintf(
					/* translators: 1: product ID, 2: attribute index. */
					__( 'Product %1$d attribute item %2$d must include a key.', 'writetext-ai' ),
					$product_id,
					$attribute_index
				),
				array( 'status' => 400 )
			);
		}

		if ( ! array_key_exists( 'value', $attribute_data ) ) {
			return new WP_Error(
				'wtai_invalid_attribute_value',
				sprintf(
					/* translators: 1: attribute key, 2: product ID. */
					__( 'Attribute %1$s on product %2$d must include a value.', 'writetext-ai' ),
					$key,
					$product_id
				),
				array( 'status' => 400 )
			);
		}

		$content_type = array_key_exists( 'contentType', $attribute_data ) ? $attribute_data['contentType'] : '';
		if ( array_key_exists( 'contentType', $attribute_data ) && ! in_array( $content_type, array( 'text', 'array' ), true ) ) {
			return new WP_Error(
				'wtai_invalid_attribute_content_type',
				__( 'Attribute contentType must be text or array.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		$value = $attribute_data['value'];
		if ( ( 'text' === $content_type && is_array( $value ) ) || ( ! is_array( $value ) && ! is_scalar( $value ) && null !== $value ) ) {
			return new WP_Error(
				'wtai_invalid_attribute_value',
				__( 'Attribute value must match its contentType.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				if ( ! is_scalar( $item ) ) {
					return new WP_Error(
						'wtai_invalid_attribute_value',
						__( 'Attribute array values must be scalar.', 'writetext-ai' ),
						array( 'status' => 400 )
					);
				}
			}

			$value = array_map(
				static function ( $item ) {
					return trim( wc_clean( wp_unslash( strval( $item ) ) ) );
				},
				$value
			);
		} else {
			$value = wc_clean( wp_unslash( strval( $value ) ) );
		}

		$term_values = $this->parse_product_attribute_term_values( $value, $content_type );
		if ( 'array' === $content_type ) {
			$value = implode( ' | ', $term_values );
		} elseif ( is_array( $value ) ) {
			$value = implode( ' | ', $value );
		}

		if ( '' === trim( $value ) ) {
			return new WP_Error(
				'wtai_invalid_attribute_value',
				sprintf(
					/* translators: 1: attribute key, 2: product ID. */
					__( 'Attribute %1$s on product %2$d must include a value.', 'writetext-ai' ),
					$key,
					$product_id
				),
				array( 'status' => 400 )
			);
		}

		$type = $this->determine_product_attribute_upsert_type( $key, $type );

		// A saved attribute can also have a literal attr- prefix in its slug.
		if ( 'attribute' === $type && str_starts_with( strtolower( $source_key ), 'attr-' ) && 'attr-' !== $key
			&& false === $this->find_custom_product_attribute_index( $product->get_attributes(), $source_key )
			&& ! wc_attribute_taxonomy_id_by_name( $key ) ) {
			$key        = substr( $key, strlen( 'attr-' ) );
			$source_key = substr( $source_key, strlen( 'attr-' ) );
			$type       = $this->determine_product_attribute_upsert_type( $key, $type );
		}

		if ( '' === $label ) {
			$label = $key;
		}

		return array(
			'key'         => $key,
			'source_key'  => $source_key,
			'label'       => $label,
			'value'       => $value,
			'type'        => $type,
			'contentType' => $content_type,
			'term_values' => $term_values,
		);
	}

	/**
	 * Determine how an incoming item should be saved.
	 *
	 * @param string $key Attribute key.
	 * @param string $type Requested type.
	 * @return string
	 */
	private function determine_product_attribute_upsert_type( $key, $type ) {
		$builtin_attribute_keys   = array_keys( $this->get_product_rest_builtin_attribute_definitions() );
		$builtin_attribute_keys[] = 'currency'; // Exported separately from the shared builtin definitions.
		if ( in_array( $key, $builtin_attribute_keys, true ) ) {
			if ( ! $this->is_writable_product_builtin_attribute_key( $key ) ) {
				return 'skipped';
			}

			return 'builtin';
		}

		if ( in_array( $type, array( 'field', 'attribute' ), true ) ) {
			return $type;
		}

		if ( 'builtin' === $type ) {
			return 'skipped';
		}

		if ( 'wtai_id' === $key || 0 === strpos( $key, 'wtai_' ) || 0 === strpos( $key, 'wta_' ) ) {
			return 'field';
		}

		$product_custom_fields = wtai_get_product_custom_fields();
		if ( isset( $product_custom_fields[ $key ] ) ) {
			return 'field';
		}

		return 'attribute';
	}

	/**
	 * Normalize incoming representative product IDs.
	 *
	 * @param mixed $products Incoming representative products payload.
	 * @return array
	 */
	private function normalize_representative_product_ids( $products ) {
		if ( ! is_array( $products ) ) {
			return array();
		}

		return array_values(
			array_unique(
				array_filter(
					array_map( 'absint', $products )
				)
			)
		);
	}

	/**
	 * Get the representative product limit for the REST sync-back endpoint.
	 *
	 * @return int
	 */
	private function get_max_representative_products_limit() {
		return 10;
	}

	/**
	 * Check whether an upsert result list contains an error.
	 *
	 * @param array $attribute_results Attribute update results.
	 * @return bool
	 */
	private function has_product_attribute_update_error( $attribute_results ) {
		foreach ( $attribute_results as $attribute_result ) {
			if ( isset( $attribute_result['operation'] ) && 'error' === $attribute_result['operation'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether a builtin key is a product-level writable property.
	 *
	 * @param string $key Builtin attribute key.
	 * @return bool
	 */
	private function is_writable_product_builtin_attribute_key( $key ) {
		// Native commerce settings remain managed in WooCommerce; only barcode sync is allowed.
		return 'ean' === $key;
	}

	/**
	 * Sync EAN across existing translations, retaining the ordinary builtin path.
	 *
	 * @param int   $product_id Requested product ID.
	 * @param array $attribute_update Normalized attribute update.
	 * @param bool  $no_update_on_modified_date Whether to preserve modified timestamps.
	 * @return array
	 */
	private function apply_product_translated_builtin_attribute_update( $product_id, $attribute_update, $no_update_on_modified_date ) {
		$product_ids = array( $product_id );
		$post_type   = get_post_type( $product_id );
		if ( 'ean' === $attribute_update['key'] ) {
			if ( function_exists( 'pll_get_post_translations' ) ) {
				$product_ids = array_merge( $product_ids, array_values( pll_get_post_translations( $product_id ) ) );
			} else {
				$element_type = 'post_' . $post_type;
				$trid         = apply_filters( 'wpml_element_trid', null, $product_id, $element_type );
				if ( $trid ) {
					$translations = apply_filters( 'wpml_get_element_translations', null, $trid, $element_type );
					foreach ( (array) $translations as $translation ) {
						$product_ids[] = $translation->element_id;
					}
				}
			}
		}
		$product_ids = array_values( array_unique( array_filter( array_map( 'absint', $product_ids ) ) ) );
		if ( count( $product_ids ) < 2 ) {
			return $this->apply_product_builtin_attribute_update( $product_id, $attribute_update, $no_update_on_modified_date );
		}

		$result = array_merge( $attribute_update, array( 'operation' => 'unchanged' ) );
		$value  = preg_replace( '/[^0-9\-]/', '', (string) $attribute_update['value'] );

		// Check the entire group before saving; an unrelated product must still block duplicates.
		global $wpdb;
		$placeholders = implode( ', ', array_fill( 0, count( $product_ids ), '%d' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Only integer placeholders and trusted table names are interpolated.
		$conflict = '' !== $value ? $wpdb->get_var(
			$wpdb->prepare(
				"SELECT lookup.product_id FROM {$wpdb->wc_product_meta_lookup} AS lookup
				INNER JOIN {$wpdb->posts} AS posts ON posts.ID = lookup.product_id
				WHERE lookup.global_unique_id = %s AND lookup.product_id NOT IN ($placeholders)
				AND posts.post_type IN ('product', 'product_variation') AND posts.post_status <> 'trash' LIMIT 1",
				array_merge( array( $value ), $product_ids )
			)
		) : null;
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $conflict || ( '' !== $value && $wpdb->last_error ) ) {
			$result['operation']  = 'error';
			$result['error_code'] = $conflict ? 'product_invalid_global_unique_id' : 'ean_uniqueness_check_failed';
			return $result;
		}

		$timestamps = array();
		foreach ( $product_ids as $translated_id ) {
			if ( get_post_type( $translated_id ) !== $post_type || ! wc_get_product( $translated_id ) ) {
				$result['operation']  = 'error';
				$result['error_code'] = 'translated_product_not_found';
				return $result;
			}
			if ( $no_update_on_modified_date ) {
				$timestamps[ $translated_id ] = $this->get_product_modified_timestamps( $translated_id );
			}
		}

		// WooCommerce normally rejects shared barcodes. Allow only this checked group/value.
		$allow_shared_ean = static function ( $allowed, $candidate_id, $candidate_value ) use ( $product_ids, $value ) {
			return in_array( (int) $candidate_id, $product_ids, true ) && $candidate_value === $value ? true : $allowed;
		};
		add_filter( 'wc_product_pre_has_global_unique_id', $allow_shared_ean, PHP_INT_MAX, 3 );
		try {
			foreach ( $product_ids as $translated_id ) {
				$translated_result = $this->apply_product_builtin_attribute_update( $translated_id, $attribute_update, false );
				if ( 'error' === $translated_result['operation'] ) {
					$translated_result['message'] = sprintf(
						/* translators: %d: product ID whose EAN update failed. */
						__( 'EAN update failed for product %d.', 'writetext-ai' ),
						$translated_id
					);
					return $translated_result;
				}
				if ( 'updated' === $translated_result['operation'] ) {
					$result['operation'] = 'updated';
				}
			}
		} catch ( Exception $exception ) {
			$result['operation']  = 'error';
			$result['error_code'] = 'ean_translation_update_failed';
			$result['message']    = $exception->getMessage();
		} finally {
			remove_filter( 'wc_product_pre_has_global_unique_id', $allow_shared_ean, PHP_INT_MAX );
			foreach ( $timestamps as $translated_id => $original_timestamps ) {
				$this->restore_product_modified_timestamps( $translated_id, $original_timestamps );
			}
		}
		return $result;
	}

	/**
	 * Apply a mapped WooCommerce builtin product property update.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $attribute_update Normalized attribute update.
	 * @param bool  $no_update_on_modified_date Whether to preserve modified timestamps.
	 * @return array
	 */
	private function apply_product_builtin_attribute_update( $product_id, $attribute_update, $no_update_on_modified_date ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array(
				'key'        => $attribute_update['key'],
				'label'      => $attribute_update['label'],
				'value'      => $attribute_update['value'],
				'type'       => 'builtin',
				'operation'  => 'error',
				'error_code' => 'product_not_found',
			);
		}

		$key                 = $attribute_update['key'];
		$value               = $attribute_update['value'];
		$original_timestamps = $this->get_product_modified_timestamps( $product_id );
		$operation           = 'updated';
		$save_product        = true;

		try {
			switch ( $key ) {
				case 'sku':
					$product->set_sku( $value );
					break;
				case 'ean':
					$product->set_global_unique_id( $value );
					break;
				case 'stock_status':
					$product->set_stock_status( $value );
					break;
				case 'weight':
					$product->set_weight( $value );
					break;
				case 'length':
					$product->set_length( $value );
					break;
				case 'width':
					$product->set_width( $value );
					break;
				case 'height':
					$product->set_height( $value );
					break;
				case 'price':
					$product->set_regular_price( $value );
					break;
				case 'sale_price':
					$product->set_sale_price( $value );
					break;
				case 'sale_price_date_from':
					$product->set_date_on_sale_from( wc_string_to_datetime( $value ) );
					break;
				case 'sale_price_date_to':
					$product->set_date_on_sale_to( wc_string_to_datetime( $value ) );
					break;
				case 'is_virtual':
					$product->set_virtual( $this->normalize_rest_boolean( $value ) );
					break;
				case 'is_downloadable':
					$product->set_downloadable( $this->normalize_rest_boolean( $value ) );
					break;
				case 'catalog_visibility':
					$product->set_catalog_visibility( $this->normalize_catalog_visibility_value( $value ) );
					break;
				case 'stock_quantity':
					$product->set_stock_quantity( wc_stock_amount( $value ) );
					break;
				case 'tags':
					$tag_names    = $attribute_update['term_values'];
					$current_tags = wp_list_pluck( $this->get_product_rest_terms( $product, 'product_tag' ), 'name' );
					sort( $tag_names );
					sort( $current_tags );
					if ( $tag_names === $current_tags ) {
						$operation = 'unchanged';
					} else {
						wp_set_object_terms( $product_id, $tag_names, 'product_tag', false );
					}
					$save_product = false;
					break;
				case 'product_visibility':
					$operation    = $this->apply_product_post_visibility( $product_id, $value );
					$save_product = false;
					break;
			}
		} catch ( Exception $exception ) {
			return array(
				'key'        => $key,
				'label'      => $attribute_update['label'],
				'value'      => $value,
				'type'       => 'builtin',
				'operation'  => 'error',
				'error_code' => is_callable( array( $exception, 'getErrorCode' ) ) ? $exception->getErrorCode() : 'builtin_attribute_update_failed',
				'message'    => $exception->getMessage(),
			);
		}

		if ( $save_product ) {
			$operation = empty( $product->get_changes() ) ? 'unchanged' : $operation;
			if ( 'unchanged' !== $operation ) {
				$product->save();
			}
		}

		if ( 'updated' === $operation && $no_update_on_modified_date ) {
			$this->restore_product_modified_timestamps( $product_id, $original_timestamps );
		}

		return array(
			'key'       => $key,
			'label'     => $attribute_update['label'],
			'value'     => $value,
			'type'      => 'builtin',
			'operation' => $operation,
		);
	}

	/**
	 * Normalize a catalog visibility value from the REST contract.
	 *
	 * @param string $value Incoming visibility value.
	 * @return string
	 */
	private function normalize_catalog_visibility_value( $value ) {
		$visibility = strtolower( str_replace( array( ' ', '_' ), '-', trim( $value ) ) );
		$map        = array(
			'hidden'                  => 'hidden',
			'catalog'                 => 'catalog',
			'shop-only'               => 'catalog',
			'search'                  => 'search',
			'search-results-only'     => 'search',
			'visible'                 => 'visible',
			'catalog-and-search'      => 'visible',
			'shop-and-search-results' => 'visible',
		);

		return isset( $map[ $visibility ] ) ? $map[ $visibility ] : $visibility;
	}

	/**
	 * Set the WordPress product post visibility.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $value Requested visibility.
	 * @return string Operation result.
	 * @throws Exception When the requested visibility is unsupported.
	 */
	private function apply_product_post_visibility( $product_id, $value ) {
		$visibility = strtolower( trim( $value ) );
		$post       = get_post( $product_id );
		if ( ! $post ) {
			throw new Exception( esc_html__( 'Product not found.', 'writetext-ai' ) );
		}

		if ( 'public' === $visibility ) {
			if ( 'private' !== $post->post_status && '' === $post->post_password ) {
				return 'unchanged';
			}

			wp_update_post(
				array(
					'ID'            => $product_id,
					'post_status'   => 'publish',
					'post_password' => '',
				)
			);
			return 'updated';
		}

		if ( 'private' === $visibility ) {
			if ( 'private' === $post->post_status ) {
				return 'unchanged';
			}

			wp_update_post(
				array(
					'ID'          => $product_id,
					'post_status' => 'private',
				)
			);
			return 'updated';
		}

		throw new Exception( esc_html__( 'Product visibility must be Public or Private.', 'writetext-ai' ) );
	}

	/**
	 * Create missing combinations for a variable product.
	 *
	 * @param int $product_id Product ID.
	 * @return int|WP_Error Number of created variations or an error.
	 */
	private function create_missing_product_variants( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return 0;
		}

		$data_store = $product->get_data_store();
		if ( ! is_callable( array( $data_store, 'create_all_product_variations' ) ) ) {
			return new WP_Error( 'wtai_variation_generation_unavailable', __( 'Variation generation is not available for this product.', 'writetext-ai' ), array( 'status' => 400 ) );
		}

		$limit = defined( 'WC_MAX_LINKED_VARIATIONS' ) ? (int) constant( 'WC_MAX_LINKED_VARIATIONS' ) : -1;
		$count = $data_store->create_all_product_variations( $product, $limit );

		if ( is_callable( array( $data_store, 'sort_all_product_variations' ) ) ) {
			$data_store->sort_all_product_variations( $product_id );
		}

		return $count;
	}

	/**
	 * Apply a custom field update for one product.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $attribute_update Normalized attribute update.
	 * @param bool  $no_update_on_modified_date Whether to preserve modified timestamps.
	 * @return array
	 */
	private function apply_product_custom_field_update( $product_id, $attribute_update, $no_update_on_modified_date ) {
		$current_value = get_post_meta( $product_id, $attribute_update['key'], true );
		$operation     = '' === (string) $current_value ? 'created' : 'updated';

		if ( (string) $current_value === (string) $attribute_update['value'] ) {
			$operation = 'unchanged';
		} else {
			update_post_meta( $product_id, wp_slash( $attribute_update['key'] ), $attribute_update['value'] );

			if ( ! $no_update_on_modified_date ) {
				$this->touch_product_modified_timestamps( $product_id );
			}

			$this->refresh_product_custom_field_cache( $product_id );
		}

		return array(
			'key'       => $attribute_update['key'],
			'label'     => $attribute_update['label'],
			'value'     => (string) get_post_meta( $product_id, $attribute_update['key'], true ),
			'type'      => 'field',
			'operation' => $operation,
		);
	}

	/**
	 * Apply a custom WooCommerce product attribute update for one product.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $attribute_update Normalized attribute update.
	 * @param bool  $no_update_on_modified_date Whether to preserve modified timestamps.
	 * @param bool  $create_variants Whether the incoming attribute is used for variations.
	 * @return array
	 */
	private function apply_product_custom_attribute_update( $product_id, $attribute_update, $no_update_on_modified_date, $create_variants = false ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array(
				'key'        => $attribute_update['key'],
				'label'      => $attribute_update['label'],
				'value'      => $this->normalize_product_attribute_value_for_response( $attribute_update['value'] ),
				'type'       => 'attribute',
				'operation'  => 'error',
				'error_code' => 'product_not_found',
			);
		}

		$attributes = $product->get_attributes();
		if ( ! $create_variants ) {
			// Match the catalog slug before sanitize_key() removes spaces from legacy name-form keys.
			$local_index = $this->find_custom_product_attribute_index( $attributes, $attribute_update['source_key'] ?? $attribute_update['key'] );
			if ( false !== $local_index ) {
				return $this->update_existing_local_product_attribute( $product, $attributes, $local_index, $attribute_update, $no_update_on_modified_date );
			}
		}

		$attribute_definition = $this->upsert_global_product_attribute_definition(
			$attribute_update['key'],
			$attribute_update['label']
		);
		if ( is_wp_error( $attribute_definition ) ) {
			return array(
				'key'        => $attribute_update['key'],
				'label'      => $attribute_update['label'],
				'value'      => $attribute_update['value'],
				'type'       => 'attribute',
				'operation'  => 'invalid_product_attribute_slug_reserved_name' === $attribute_definition->get_error_code() ? 'skipped' : 'error',
				'error_code' => $attribute_definition->get_error_code(),
				'message'    => $attribute_definition->get_error_message(),
			);
		}

		$taxonomy       = $attribute_definition['taxonomy'];
		$original_value = $product->get_attribute( $taxonomy );
		$term_names     = $attribute_update['term_values'];
		$term_ids       = $this->upsert_product_attribute_terms( $taxonomy, $term_names );
		if ( is_wp_error( $term_ids ) ) {
			return array(
				'key'        => $attribute_update['key'],
				'label'      => $attribute_update['label'],
				'value'      => $attribute_update['value'],
				'type'       => 'attribute',
				'operation'  => 'error',
				'error_code' => $term_ids->get_error_code(),
				'message'    => $term_ids->get_error_message(),
			);
		}

		if ( $create_variants ) {
			$legacy_attribute_index = $this->find_custom_product_attribute_index( $attributes, $attribute_update['key'] );
			if ( false === $legacy_attribute_index && $attribute_update['key'] !== $attribute_update['label'] ) {
				$legacy_attribute_index = $this->find_custom_product_attribute_index( $attributes, $attribute_update['label'] );
			}
			if ( false !== $legacy_attribute_index ) {
				unset( $attributes[ $legacy_attribute_index ] );
				$attributes = array_values( $attributes );
			}
		}

		$attribute_index     = $this->find_product_taxonomy_attribute_index( $attributes, $taxonomy );
		$operation           = false === $attribute_index ? 'created' : 'updated';
		$attribute_position  = false === $attribute_index ? count( $attributes ) : $attributes[ $attribute_index ]->get_position();
		$attribute_visible   = false === $attribute_index ? true : $attributes[ $attribute_index ]->get_visible();
		$attribute_variation = $create_variants && $product->is_type( 'variable' ) ? true : ( false === $attribute_index ? false : $attributes[ $attribute_index ]->get_variation() );
		$original_timestamps = $this->get_product_modified_timestamps( $product_id );

		$product_attribute = $this->build_taxonomy_product_attribute(
			$attribute_definition['attribute_id'],
			$taxonomy,
			$term_ids,
			$attribute_position,
			$attribute_visible,
			$attribute_variation
		);

		if ( false !== $attribute_index && $this->taxonomy_product_attribute_matches( $attributes[ $attribute_index ], $product_attribute ) ) {
			$operation = 'unchanged';
		} else {
			$attributes[ $taxonomy ] = $product_attribute;
		}

		if ( 'unchanged' !== $operation ) {
			wp_set_object_terms( $product_id, $term_ids, $taxonomy, false );
			$product->set_attributes( $attributes );
			$product->save();

			if ( $no_update_on_modified_date ) {
				$this->restore_product_modified_timestamps( $product_id, $original_timestamps );
			}

			$this->refresh_custom_product_attribute_cache( $product_id, $product );
		}

		// Read the stored names: existing terms and WordPress filters can differ from the input.
		$saved_value = $product->get_attribute( $taxonomy );
		if ( 'unchanged' === $operation && $saved_value !== $original_value ) {
			$operation = 'updated';
		}

		return array(
			'key'       => $attribute_update['key'],
			'label'     => $attribute_update['label'],
			'value'     => $saved_value,
			'type'      => 'attribute',
			'operation' => $operation,
		);
	}

	/**
	 * Update the options of an existing product-local attribute.
	 *
	 * @param WC_Product $product Product being updated.
	 * @param array      $attributes Current product attributes.
	 * @param string|int $index Local attribute index.
	 * @param array      $attribute_update Normalized attribute update.
	 * @param bool       $no_update_on_modified_date Whether to preserve modified timestamps.
	 * @return array
	 */
	private function update_existing_local_product_attribute( $product, $attributes, $index, $attribute_update, $no_update_on_modified_date ) {
		$current = $attributes[ $index ];
		$updated = clone $current;
		$updated->set_options( $attribute_update['term_values'] );
		$operation = 'unchanged';

		if ( ! $this->custom_product_attribute_matches( $current, $updated ) ) {
			$product_id           = $product->get_id();
			$original_timestamps  = $this->get_product_modified_timestamps( $product_id );
			$attributes[ $index ] = $updated;
			$product->set_attributes( $attributes );
			$product->save();
			if ( $no_update_on_modified_date ) {
				$this->restore_product_modified_timestamps( $product_id, $original_timestamps );
			}
			$this->refresh_custom_product_attribute_cache( $product_id, $product );
			$operation = 'updated';
		}

		return array(
			'key'       => $attribute_update['key'],
			'label'     => $attribute_update['label'],
			'value'     => $product->get_attribute( $current->get_name() ),
			'type'      => 'attribute',
			'operation' => $operation,
		);
	}

	/**
	 * Validate store ID against the current store.
	 *
	 * @param string $store_id Store ID.
	 * @return true|WP_Error
	 */
	private function validate_store_id( $store_id ) {
		$current_store_id = wtai_get_store_id();
		if ( ! $store_id || $store_id !== $current_store_id ) {
			return new WP_Error(
				'wtai_invalid_store_id',
				__( 'Invalid store ID.', 'writetext-ai' ),
				array( 'status' => 400 )
			);
		}

		return true;
	}

	/**
	 * Check whether the current site is a subdirectory WordPress multisite.
	 *
	 * @return bool
	 */
	private function is_subdirectory_multisite() {
		return is_multisite() && ( ! defined( 'SUBDOMAIN_INSTALL' ) || ! SUBDOMAIN_INSTALL );
	}

	/**
	 * Check whether the active site is linked to a WriteText webshop.
	 *
	 * The site UID is set after a successful WriteText connection and cleared
	 * when the plugin is disconnected.
	 *
	 * @return bool
	 */
	private function is_writetext_connected_site() {
		return '' !== (string) wtai_get_site_uid();
	}

	/**
	 * Reload WPML settings for the active multisite blog.
	 *
	 * @return void
	 */
	private function refresh_wpml_site_context() {
		if ( ! function_exists( 'icl_get_languages' ) ) {
			return;
		}

		global $sitepress;

		if ( is_object( $sitepress ) && method_exists( $sitepress, 'init_settings' ) ) {
			$sitepress->init_settings( get_current_blog_id() );
		}
	}

	/**
	 * Get the active languages for the current store REST response.
	 *
	 * Refresh the switched subsite's WPML context before using the shared
	 * WriteText.ai language helper.
	 *
	 * @return array
	 */
	private function get_store_rest_languages() {
		return $this->normalize_rest_language_codes(
			array_map( array( $this, 'get_rest_language_with_country_mapping' ), $this->get_store_rest_source_languages() )
		);
	}

	/**
	 * Resolve a canonical REST locale to its multilingual owner in the active blog.
	 *
	 * Compare complete canonical locales, so regional variants never match by base alone.
	 *
	 * @param string $language Canonical REST locale.
	 * @return string Source language code, or empty if absent or ambiguous.
	 */
	private function get_rest_language_source_code( $language ) {
		$sources = array();
		if ( function_exists( 'pll_languages_list' ) ) {
			foreach ( (array) pll_languages_list( array( 'fields' => array() ) ) as $source ) {
				if ( is_object( $source ) && ! empty( $source->slug ) && ! empty( $source->locale ) ) {
					$sources[ $source->slug ] = $source->locale;
				}
			}
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			foreach ( (array) icl_get_languages( 'skip_missing=0' ) as $code => $source ) {
				if ( ! empty( $source['default_locale'] ) ) {
					$sources[ $code ] = $source['default_locale'];
				}
			}

			global $sitepress;
			if ( is_object( $sitepress ) && method_exists( $sitepress, 'get_setting' ) ) {
				foreach ( (array) $sitepress->get_setting( 'hidden_languages', array() ) as $code ) {
					$sources[ $code ] = $sitepress->get_locale( $code );
				}
			}
		}

		$matches = array();
		foreach ( $sources as $code => $locale ) {
			if ( $this->get_rest_language_with_country_mapping( $locale ) === $language ) {
				$matches[] = (string) $code;
			}
		}

		return 1 === count( $matches ) ? $matches[0] : '';
	}

	/**
	 * Get source locales in the active blog before REST canonicalization.
	 *
	 * @return array
	 */
	private function get_store_rest_source_languages() {
		$this->refresh_wpml_site_context();

		$languages = wtai_get_available_languages( false );

		if ( ! function_exists( 'pll_the_languages' ) ) {
			$polylang_languages = $this->get_switched_site_polylang_languages();
			if ( ! empty( $polylang_languages ) ) {
				return $polylang_languages;
			}
		}

		if ( ! function_exists( 'icl_get_languages' ) ) {
			$wpml_languages = $this->get_switched_site_wpml_languages();
			if ( ! empty( $wpml_languages ) ) {
				return $wpml_languages;
			}
		}

		return $languages;
	}

	/**
	 * Get active Polylang languages when Polylang is active only on a switched subsite.
	 *
	 * Switching blogs with switch_to_blog() changes WordPress options and database table prefixes, but
	 * it does not load plugins that were inactive on the original site request.
	 * Polylang stores language properties, including the locale, in the language
	 * taxonomy term description.
	 *
	 * @return array
	 */
	private function get_switched_site_polylang_languages() {
		$polylang_plugin = 'polylang/polylang.php';
		$active_plugins  = (array) get_option( 'active_plugins', array() );
		$network_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );

		if ( ! in_array( $polylang_plugin, $active_plugins, true ) && ! isset( $network_plugins[ $polylang_plugin ] ) ) {
			return array();
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$language_terms = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT terms.slug, taxonomy.description FROM {$wpdb->terms} AS terms INNER JOIN {$wpdb->term_taxonomy} AS taxonomy ON terms.term_id = taxonomy.term_id WHERE taxonomy.taxonomy = %s",
				'language'
			)
		);

		$languages = array();
		foreach ( $language_terms as $language_term ) {
			$language_data = maybe_unserialize( $language_term->description );
			$locale        = is_array( $language_data ) && ! empty( $language_data['locale'] )
				? $language_data['locale']
				: $language_term->slug;
			$locale        = str_replace( '_', '-', sanitize_text_field( $locale ) );

			if ( '' !== $locale ) {
				$languages[] = $locale;
			}
		}

		return array_values( array_unique( $languages ) );
	}

	/**
	 * Get active WPML languages when WPML is active only on a switched subsite.
	 *
	 * Switching blogs with switch_to_blog() changes WordPress options and database table prefixes, but
	 * it does not load plugins that were inactive on the original site request.
	 *
	 * @return array
	 */
	private function get_switched_site_wpml_languages() {
		$wpml_plugin     = 'sitepress-multilingual-cms/sitepress.php';
		$active_plugins  = (array) get_option( 'active_plugins', array() );
		$network_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );

		if ( ! in_array( $wpml_plugin, $active_plugins, true ) && ! isset( $network_plugins[ $wpml_plugin ] ) ) {
			return array();
		}

		global $wpdb;

		$languages_table = $wpdb->prefix . 'icl_languages';
		$table_exists    = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $languages_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( $languages_table !== $table_exists ) {
			return array();
		}

		// The identifier comes solely from WordPress's trusted table prefix. WordPress 6.0 does not support %i.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Trusted table identifier; no request data is interpolated.
		$languages = $wpdb->get_col( "SELECT default_locale FROM {$languages_table} WHERE active = 1" );

		return array_values(
			array_unique(
				array_filter(
					array_map(
						static function ( $language ) {
							return str_replace( '_', '-', sanitize_text_field( $language ) );
						},
						$languages
					)
				)
			)
		);
	}

	/**
	 * Check whether the active site matches an optional WriteText URL ID filter.
	 *
	 * @param string $url_id URL ID filter.
	 * @return bool
	 */
	private function site_matches_url_id( $url_id ) {
		return '' === $url_id || (string) wtai_get_site_uid() === $url_id;
	}

	/**
	 * Resolve the blog ID for an attribute upsert store ID.
	 *
	 * @param string $store_id Store ID.
	 * @return int|WP_Error
	 */
	private function get_store_blog_id( $store_id ) {
		if ( ! $this->is_subdirectory_multisite() ) {
			$store_id_validation = $this->validate_store_id( $store_id );
			return is_wp_error( $store_id_validation ) ? $store_id_validation : get_current_blog_id();
		}

		$sites = get_sites(
			array(
				'network_id' => get_current_network_id(),
			)
		);

		foreach ( $sites as $site ) {
			switch_to_blog( $site->blog_id );
			$site_store_id = wtai_get_store_id();
			restore_current_blog();

			if ( $store_id === $site_store_id ) {
				return (int) $site->blog_id;
			}
		}

		return new WP_Error(
			'wtai_invalid_store_id',
			__( 'Invalid store ID.', 'writetext-ai' ),
			array( 'status' => 400 )
		);
	}

	/**
	 * Normalize country codes for REST responses.
	 *
	 * @param array $country_codes Country codes.
	 * @return array
	 */
	private function normalize_rest_country_codes( $country_codes ) {
		if ( ! is_array( $country_codes ) ) {
			return array();
		}

		$country_codes = array_filter(
			array_map(
				static function ( $country_code ) {
					return strtoupper( sanitize_text_field( $country_code ) );
				},
				$country_codes
			)
		);

		$country_codes = array_values( array_unique( $country_codes ) );
		sort( $country_codes );

		return $country_codes;
	}

	/**
	 * Normalize language codes for REST responses.
	 *
	 * @param array $languages Language codes.
	 * @return array
	 */
	private function normalize_rest_language_codes( $languages ) {
		if ( ! is_array( $languages ) ) {
			return array();
		}

		$languages = array_filter(
			array_map(
				array( $this, 'normalize_rest_language_code' ),
				$languages
			)
		);

		$languages = array_values( array_unique( $languages ) );
		sort( $languages );

		return $languages;
	}

	/**
	 * Build language-country objects for the store information response.
	 *
	 * @param array $languages Store languages.
	 * @return array
	 */
	private function get_store_rest_language_countries( $languages ) {
		$language_countries = array();
		foreach ( $this->normalize_rest_language_codes( $languages ) as $language ) {
			$parts   = explode( '-', $language );
			$country = end( $parts );

			$language_countries[] = array(
				'language' => $language,
				'locale'   => $language,
				'country'  => preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '',
			);
		}

		return $language_countries;
	}

	/**
	 * Normalize a REST language code and apply its configured country mapping.
	 *
	 * @param string $language Language locale or language code.
	 * @return string
	 */
	private function get_rest_language_with_country_mapping( $language ) {
		$language       = $this->normalize_rest_language_code( $language );
		$language_parts = explode( '-', $language );
		$language_base  = isset( $language_parts[0] ) ? $language_parts[0] : '';
		$country        = '';

		foreach ( wtai_get_country_per_language() as $mapping ) {
			if ( ! is_array( $mapping ) || empty( $mapping['lang'] ) || empty( $mapping['country'] ) ) {
				continue;
			}

			$mapped_language = $this->normalize_rest_language_code( $mapping['lang'] );
			$mapped_country  = strtoupper( sanitize_text_field( $mapping['country'] ) );

			if ( ! preg_match( '/^[A-Z]{2}$/', $mapped_country ) ) {
				continue;
			}

			if ( $mapped_language === $language ) {
				$country = $mapped_country;
				break;
			}

			if ( '' === $country && 1 === count( $language_parts ) && $mapped_language === $language_base ) {
				$country = $mapped_country;
			}
		}

		if ( '' === $country && isset( $language_parts[1] ) && preg_match( '/^[A-Z]{2}$/', $language_parts[1] ) ) {
			$country = $language_parts[1];
		}

		// Only neutral source locales need a fallback region. Never infer ownership from a request.
		if ( '' === $country && 1 === count( $language_parts ) ) {
			return $this->normalize_rest_language_code( wtai_match_language_locale( $language ) );
		}

		return $this->get_rest_language_locale_with_country( $language, $country );
	}

	/**
	 * Apply a country mapping to a normalized REST language locale.
	 *
	 * @param string $language Normalized language locale.
	 * @param string $country Country code.
	 * @return string
	 */
	private function get_rest_language_locale_with_country( $language, $country ) {
		if ( '' === $country ) {
			return $language;
		}

		$language_parts = explode( '-', $language );
		$last_index     = count( $language_parts ) - 1;

		if ( $last_index > 0 && preg_match( '/^[A-Z]{2}$/', $language_parts[ $last_index ] ) ) {
			$language_parts[ $last_index ] = $country;
		} else {
			$language_parts[] = $country;
		}

		return implode( '-', $language_parts );
	}

	/**
	 * Normalize a single language code for REST responses.
	 *
	 * @param string $language Language code.
	 * @return string
	 */
	private function normalize_rest_language_code( $language ) {
		$language = sanitize_text_field( $language );
		$language = str_replace( '_', '-', str_replace( '_formal', '', $language ) );
		$language = str_replace( '_', '-', str_replace( '_informal', '', $language ) );

		$parts = array_values(
			array_filter(
				explode( '-', $language ),
				'strlen'
			)
		);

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
	 * Return the configured shipping destinations for both store info and llms.txt.
	 *
	 * @return string[]
	 */
	private function get_store_info_shipping_countries() {
		return $this->normalize_rest_country_codes( array_keys( WC()->countries->get_shipping_countries() ) );
	}

	/**
	 * Build the store info currency map.
	 *
	 * @return array
	 */
	private function get_store_info_currency_map() {
		$default_currency = get_woocommerce_currency();
		$default_location = wc_get_base_location();
		$base_country     = isset( $default_location['country'] ) ? strtoupper( sanitize_text_field( $default_location['country'] ) ) : '';
		$currency_map     = array();

		if ( $base_country && $default_currency ) {
			$currency_map[ $base_country ] = $default_currency;
		}

		$currency_map = apply_filters( 'wtai_rest_storeinfo_currency_map', $currency_map, $base_country, $default_currency );

		if ( ! is_array( $currency_map ) ) {
			return array();
		}

		ksort( $currency_map );

		return $currency_map;
	}

	/**
	 * Normalize the bulk modal product attribute list for API responses.
	 *
	 * @param array $product_attr Product attributes keyed by identifier.
	 * @return array
	 */
	private function normalize_product_attribute_list_for_response( $product_attr ) {
		$results = array();

		foreach ( $product_attr as $key => $label ) {
			$type = 'attribute';

			if ( is_array( $label ) ) {
				$type  = isset( $label['type'] ) ? sanitize_key( $label['type'] ) : $type;
				$key   = isset( $label['key'] ) ? $label['key'] : $key;
				$label = isset( $label['label'] ) ? $label['label'] : '';
			}

			if ( '' === trim( $label ) ) {
				continue;
			}

			$normalized_key = is_string( $key ) ? $key : $label;
			if ( 'attribute' === $type && str_starts_with( $normalized_key, 'attr-' ) ) {
				$normalized_key = substr( $normalized_key, strlen( 'attr-' ) );
			}
			if ( 'field' !== $type ) {
				$normalized_key = sanitize_title( $normalized_key );
			}

			$results[] = array(
				'key'       => $normalized_key,
				'label'     => $label,
				'type'      => in_array( $type, array( 'field', 'attribute', 'builtin' ), true ) ? $type : 'attribute',
				'valueType' => 'Text',
			);
		}

		return $results;
	}

	/**
	 * Find a custom product attribute by name.
	 *
	 * @param array  $attributes Product attributes.
	 * @param string $attribute_name Attribute name.
	 * @return int|false
	 */
	private function find_custom_product_attribute_index( $attributes, $attribute_name ) {
		$normalized_attribute_name = sanitize_title( $attribute_name );

		foreach ( $attributes as $index => $attribute ) {
			if ( ! is_a( $attribute, 'WC_Product_Attribute' ) || $attribute->is_taxonomy() ) {
				continue;
			}

			if ( sanitize_title( $attribute->get_name() ) === $normalized_attribute_name ) {
				return $index;
			}
		}

		return false;
	}

	/**
	 * Find a taxonomy-backed product attribute by taxonomy name.
	 *
	 * @param array  $attributes Product attributes.
	 * @param string $taxonomy Taxonomy name.
	 * @return string|int|false
	 */
	private function find_product_taxonomy_attribute_index( $attributes, $taxonomy ) {
		foreach ( $attributes as $index => $attribute ) {
			if ( ! is_a( $attribute, 'WC_Product_Attribute' ) || ! $attribute->is_taxonomy() ) {
				continue;
			}

			if ( $attribute->get_name() === $taxonomy ) {
				return $index;
			}
		}

		return false;
	}

	/**
	 * Normalize REST boolean values.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private function normalize_rest_boolean( $value ) {
		if ( function_exists( 'rest_sanitize_boolean' ) ) {
			return rest_sanitize_boolean( $value );
		}

		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) ) {
			return in_array( strtolower( $value ), array( '1', 'true', 'yes', 'on' ), true );
		}

		return ! empty( $value );
	}

	/**
	 * Check whether two custom product attributes are equivalent.
	 *
	 * @param WC_Product_Attribute $current_attribute Existing attribute.
	 * @param WC_Product_Attribute $incoming_attribute Incoming attribute.
	 * @return bool
	 */
	private function custom_product_attribute_matches( $current_attribute, $incoming_attribute ) {
		if ( ! is_a( $current_attribute, 'WC_Product_Attribute' ) || ! is_a( $incoming_attribute, 'WC_Product_Attribute' ) ) {
			return false;
		}

		if ( $current_attribute->is_taxonomy() || $incoming_attribute->is_taxonomy() ) {
			return false;
		}

		return trim( (string) $current_attribute->get_name() ) === trim( (string) $incoming_attribute->get_name() )
			&& $this->normalize_product_attribute_options( $current_attribute->get_options() ) === $this->normalize_product_attribute_options( $incoming_attribute->get_options() )
			&& absint( $current_attribute->get_position() ) === absint( $incoming_attribute->get_position() )
			&& (bool) $current_attribute->get_visible() === (bool) $incoming_attribute->get_visible()
			&& (bool) $current_attribute->get_variation() === (bool) $incoming_attribute->get_variation();
	}

	/**
	 * Check whether two taxonomy product attributes are equivalent.
	 *
	 * @param WC_Product_Attribute $current_attribute Existing attribute.
	 * @param WC_Product_Attribute $incoming_attribute Incoming attribute.
	 * @return bool
	 */
	private function taxonomy_product_attribute_matches( $current_attribute, $incoming_attribute ) {
		if ( ! is_a( $current_attribute, 'WC_Product_Attribute' ) || ! is_a( $incoming_attribute, 'WC_Product_Attribute' ) ) {
			return false;
		}

		if ( ! $current_attribute->is_taxonomy() || ! $incoming_attribute->is_taxonomy() ) {
			return false;
		}

		return trim( (string) $current_attribute->get_name() ) === trim( (string) $incoming_attribute->get_name() )
			&& array_map( 'intval', (array) $current_attribute->get_options() ) === array_map( 'intval', (array) $incoming_attribute->get_options() )
			&& absint( $current_attribute->get_position() ) === absint( $incoming_attribute->get_position() )
			&& (bool) $current_attribute->get_visible() === (bool) $incoming_attribute->get_visible()
			&& (bool) $current_attribute->get_variation() === (bool) $incoming_attribute->get_variation();
	}

	/**
	 * Normalize attribute options for comparisons.
	 *
	 * @param array $options Attribute options.
	 * @return array
	 */
	private function normalize_product_attribute_options( $options ) {
		if ( ! is_array( $options ) ) {
			return array();
		}

		return array_values(
			array_map(
				'strval',
				array_map(
					'trim',
					$options
				)
			)
		);
	}

	/**
	 * Capture the current product modified timestamps.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	private function get_product_modified_timestamps( $product_id ) {
		$post = get_post( $product_id );

		if ( ! $post ) {
			return array();
		}

		return array(
			'post_modified'     => $post->post_modified,
			'post_modified_gmt' => $post->post_modified_gmt,
		);
	}

	/**
	 * Restore product modified timestamps after an attribute save.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $timestamps Original timestamps.
	 * @return void
	 */
	private function restore_product_modified_timestamps( $product_id, $timestamps ) {
		if ( ! $product_id || empty( $timestamps['post_modified'] ) || empty( $timestamps['post_modified_gmt'] ) ) {
			return;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => $timestamps['post_modified'],
				'post_modified_gmt' => $timestamps['post_modified_gmt'],
			),
			array( 'ID' => $product_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		clean_post_cache( $product_id );
		wp_cache_delete( $product_id, 'posts' );
		wp_cache_delete( $product_id, 'post_meta' );
		wc_delete_product_transients( $product_id );
	}

	/**
	 * Update product modified timestamps to the current time.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	private function touch_product_modified_timestamps( $product_id ) {
		if ( ! $product_id ) {
			return;
		}

		global $wpdb;

		$post_modified     = current_time( 'mysql' );
		$post_modified_gmt = current_time( 'mysql', true );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => $post_modified,
				'post_modified_gmt' => $post_modified_gmt,
			),
			array( 'ID' => $product_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		clean_post_cache( $product_id );
		wp_cache_delete( $product_id, 'posts' );
		wp_cache_delete( $product_id, 'post_meta' );
		wc_delete_product_transients( $product_id );
	}

	/**
	 * Build a custom text product attribute.
	 *
	 * @param string $attribute_name Attribute name.
	 * @param string $attribute_value Attribute value.
	 * @param int    $position Attribute position.
	 * @param bool   $visible Whether the attribute is visible.
	 * @param bool   $variation Whether the attribute is used for variations.
	 * @return WC_Product_Attribute
	 */
	private function build_custom_product_attribute( $attribute_name, $attribute_value, $position, $visible = true, $variation = false ) {
		$attribute = new WC_Product_Attribute();
		$options   = array_map(
			'trim',
			array_filter(
				explode( '|', trim( $attribute_value ) ),
				'strlen'
			)
		);

		if ( empty( $options ) ) {
			$options = array( trim( $attribute_value ) );
		}

		$attribute->set_id( 0 );
		$attribute->set_name( trim( $attribute_name ) );
		$attribute->set_options( $options );
		$attribute->set_position( absint( $position ) );
		$attribute->set_visible( (bool) $visible );
		$attribute->set_variation( (bool) $variation );

		return $attribute;
	}

	/**
	 * Build a taxonomy-backed product attribute.
	 *
	 * @param int    $attribute_id WooCommerce attribute ID.
	 * @param string $taxonomy Taxonomy name.
	 * @param array  $term_ids Term IDs.
	 * @param int    $position Attribute position.
	 * @param bool   $visible Whether the attribute is visible.
	 * @param bool   $variation Whether the attribute is used for variations.
	 * @return WC_Product_Attribute
	 */
	private function build_taxonomy_product_attribute( $attribute_id, $taxonomy, $term_ids, $position, $visible = true, $variation = false ) {
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( absint( $attribute_id ) );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( array_map( 'intval', $term_ids ) );
		$attribute->set_position( absint( $position ) );
		$attribute->set_visible( (bool) $visible );
		$attribute->set_variation( (bool) $variation );

		return $attribute;
	}

	/**
	 * Create or update a WooCommerce global product attribute definition.
	 *
	 * @param string $attribute_key Attribute slug/key.
	 * @param string $attribute_label Attribute label.
	 * @return array|WP_Error
	 */
	private function upsert_global_product_attribute_definition( $attribute_key, $attribute_label ) {
		$attribute_slug = wc_sanitize_taxonomy_name( $attribute_key );

		$attribute_id = wc_attribute_taxonomy_id_by_name( $attribute_slug );
		if ( $attribute_id ) {
			$updated = wc_update_attribute(
				$attribute_id,
				array(
					'name'         => $attribute_label,
					'slug'         => $attribute_slug,
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				)
			);

			if ( is_wp_error( $updated ) ) {
				return $updated;
			}
		} else {
			$attribute_id = wc_create_attribute(
				array(
					'name'         => $attribute_label,
					'slug'         => $attribute_slug,
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				)
			);

			if ( is_wp_error( $attribute_id ) ) {
				return $attribute_id;
			}
		}

		$taxonomy = wc_attribute_taxonomy_name( $attribute_slug );
		$this->ensure_product_attribute_taxonomy_registered( $taxonomy, $attribute_label );

		return array(
			'attribute_id'   => absint( $attribute_id ),
			'attribute_slug' => $attribute_slug,
			'taxonomy'       => $taxonomy,
		);
	}

	/**
	 * Register a WooCommerce attribute taxonomy in the current request when needed.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param string $label Attribute label.
	 * @return void
	 */
	private function ensure_product_attribute_taxonomy_registered( $taxonomy, $label ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			return;
		}

		register_taxonomy(
			$taxonomy,
			array( 'product' ),
			array(
				'hierarchical'          => false,
				'update_count_callback' => '_update_post_term_count',
				'labels'                => array(
					/* Translators: %s is the attribute label. */
					'name'          => sprintf( __( 'Product %s', 'writetext-ai' ), $label ),
					'singular_name' => $label,
				),
				'show_ui'               => false,
				'show_in_quick_edit'    => false,
				'show_in_menu'          => false,
				'meta_box_cb'           => false,
				'query_var'             => false,
				'rewrite'               => false,
				'sort'                  => false,
				'public'                => false,
				'show_in_nav_menus'     => false,
				'capabilities'          => array(
					'manage_terms' => 'manage_product_terms',
					'edit_terms'   => 'edit_product_terms',
					'delete_terms' => 'delete_product_terms',
					'assign_terms' => 'assign_product_terms',
				),
			)
		);
	}

	/**
	 * Normalize an attribute value into individual WooCommerce term names.
	 *
	 * @param string|array $attribute_value Raw attribute value.
	 * @param string       $content_type Text, array, or empty for legacy requests.
	 * @return array
	 */
	private function parse_product_attribute_term_values( $attribute_value, $content_type = '' ) {
		if ( 'text' === $content_type ) {
			$values = array( (string) $attribute_value );
		} elseif ( 'array' === $content_type && is_array( $attribute_value ) ) {
			// JSON array entries are complete values, even when they contain separators.
			$values = $attribute_value;
		} else {
			$attribute_value = is_array( $attribute_value ) ? implode( ' | ', $attribute_value ) : (string) $attribute_value;
			$values          = preg_split( '/[|,]/', $attribute_value );
		}

		if ( ! is_array( $values ) ) {
			return array();
		}

		$values = array_filter(
			array_map( 'trim', $values ),
			'strlen'
		);

		return array_values( array_unique( array_map( 'strval', $values ) ) );
	}

	/**
	 * Create or update WooCommerce attribute terms and return their term IDs.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param array  $term_names Desired term names.
	 * @return array|WP_Error
	 */
	private function upsert_product_attribute_terms( $taxonomy, $term_names ) {
		$term_ids = array();

		foreach ( $term_names as $term_name ) {
			$term = term_exists( $term_name, $taxonomy );

			if ( ! $term ) {
				$term = wp_insert_term( $term_name, $taxonomy );
			}

			if ( is_wp_error( $term ) ) {
				return $term;
			}

			$term_id      = is_array( $term ) ? absint( $term['term_id'] ) : absint( $term );
			$current_term = get_term( $term_id, $taxonomy );
			if ( is_wp_error( $current_term ) ) {
				return $current_term;
			}
			if ( ! $current_term ) {
				return new WP_Error( 'wtai_attribute_term_not_found', __( 'The saved attribute term could not be read.', 'writetext-ai' ) );
			}

			// A slug match can identify a different name. Rename only casing differences.
			$current_name = $current_term->name;
			$folded_name  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $current_name, 'UTF-8' ) : strtolower( $current_name );
			$folded_input = function_exists( 'mb_strtolower' ) ? mb_strtolower( $term_name, 'UTF-8' ) : strtolower( $term_name );
			if ( $current_name !== $term_name && $folded_name === $folded_input ) {
				$updated = wp_update_term( $term_id, $taxonomy, array( 'name' => $term_name ) );
				if ( is_wp_error( $updated ) ) {
					return $updated;
				}
			}

			$term_ids[] = $term_id;
		}

		return array_values( array_unique( $term_ids ) );
	}

	/**
	 * Refresh the cached custom product attribute list used by the plugin UI.
	 *
	 * @param int        $product_id Product ID.
	 * @param WC_Product $product Product object.
	 * @return void
	 */
	private function refresh_custom_product_attribute_cache( $product_id, $product ) {
		if ( ! $product_id || ! $product ) {
			return;
		}

		$product_attr = $product->get_attributes();
		$custom_pa    = get_option( 'wtai_transient_wc_custom_pa' );

		if ( ! is_array( $custom_pa ) ) {
			$custom_pa = array();
		}

		unset( $custom_pa[ $product_id ] );

		if ( $product_attr ) {
			foreach ( $product_attr as $attribute_id => $attr ) {
				if ( is_object( $attr ) && method_exists( $attr, 'get_name' ) ) {
					$name = $attr->get_name();
					$id   = sanitize_title( $name );
					if ( ! str_contains( $name, 'pa_' ) ) {
						$custom_pa[ $product_id ][ $id ] = $name;
					}
				}
			}
		}

		update_option( 'wtai_transient_wc_custom_pa', $custom_pa );
		$this->refresh_product_custom_field_cache( $product_id );
	}

	/**
	 * Clear the custom field inventories affected by a product write.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	private function refresh_product_custom_field_cache( $product_id ) {
		$current_language = apply_filters( 'wtai_language_code', wtai_get_site_language() );
		$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
		$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

		$current_language_code = wtai_get_language_code_from_locale( $current_language );
		$transient_key         = 'wtai_custom_product_fields_' . $current_language_code;

		delete_option( $transient_key );

		if ( wtai_is_multilingual_plugin_active() ) {
			delete_option( 'wtai_all_product_custom_fields' );
			$product_language_code = wtai_get_product_source_language( $product_id );
			if ( '' !== $product_language_code && $current_language_code !== $product_language_code ) {
				delete_option( 'wtai_custom_product_fields_' . $product_language_code );
			}
		}
	}

	/**
	 * Normalize an attribute value for the response payload.
	 *
	 * @param string $attribute_value Attribute value.
	 * @return string
	 */
	private function normalize_product_attribute_value_for_response( $attribute_value ) {
		$values = array_map(
			'trim',
			array_filter(
				explode( '|', trim( $attribute_value ) ),
				'strlen'
			)
		);

		if ( empty( $values ) ) {
			return trim( $attribute_value );
		}

		return implode( ' | ', $values );
	}

	/**
	 * Convert from date to MySQL datetime.
	 *
	 * @param string $from_date From date.
	 * @return string|false MySQL datetime.
	 */
	private function convert_from_date_to_mysql_datetime( $from_date ) {
		$from_date = trim( (string) $from_date );
		if ( '' === $from_date ) {
			return false;
		}

		if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2}:\d{2})(?:\.(\d+))?Z$/', $from_date, $matches ) ) {
			return false;
		}

		$fraction = isset( $matches[3] ) ? substr( str_pad( $matches[3], 6, '0' ), 0, 6 ) : '';
		$format   = 'Y-m-d\TH:i:s\Z';
		$input    = $matches[1] . 'T' . $matches[2] . 'Z';

		if ( '' !== $fraction ) {
			$format = 'Y-m-d\TH:i:s.u\Z';
			$input  = $matches[1] . 'T' . $matches[2] . '.' . $fraction . 'Z';
		}

		$datetime = DateTimeImmutable::createFromFormat( $format, $input, new DateTimeZone( 'UTC' ) );
		$errors   = DateTimeImmutable::getLastErrors();

		if ( false === $datetime || ( is_array( $errors ) && ( ! empty( $errors['warning_count'] ) || ! empty( $errors['error_count'] ) ) ) ) {
			return false;
		}

		return $datetime->format( 'Y-m-d H:i:s' );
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
