<?php
/**
 * API services transport and logging helpers.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

trait WTAI_API_Services_Transport_Trait {
	/**
	 * Shared outbound deadline for bounded connection and store-info requests.
	 *
	 * @var float
	 */
	protected $api_request_deadline = 0;

	/**
	 * Maximum number of retries for retryable API responses.
	 *
	 * @return int
	 */
	protected function get_transport_retry_limit() {
		return $this->api_request_deadline > 0 ? 0 : 3;
	}

	/**
	 * Dispatch the outbound HTTP request.
	 *
	 * @param string $remote_url Request URL.
	 * @param array  $request_args Prepared request args.
	 * @param string $method HTTP method.
	 * @return array|WP_Error
	 */
	protected function dispatch_transport_request( $remote_url, $request_args, $method ) {
		if ( 'POST' === $method ) {
			return wp_remote_post( $remote_url, $request_args );
		}

		if ( 'GET' === $method ) {
			return wp_remote_get( $remote_url, $request_args );
		}

		return wp_remote_request( $remote_url, $request_args );
	}

	/**
	 * Sleep between retry attempts.
	 *
	 * @param int $delay_ms Delay in milliseconds.
	 * @return void
	 */
	protected function perform_transport_retry_delay( $delay_ms ) {
		if ( $delay_ms > 0 ) {
			usleep( $delay_ms * 1000 );
		}
	}

	/**
	 * Determine whether a response should be retried.
	 *
	 * @param int   $httpcode HTTP response code.
	 * @param array $headers Response headers.
	 * @param int   $retries_performed Number of retries already performed.
	 * @return bool
	 */
	protected function should_retry_transport_response( $httpcode, $headers, $retries_performed ) {
		if ( $retries_performed >= $this->get_transport_retry_limit() ) {
			return false;
		}

		if ( in_array( intval( $httpcode ), array( 429, 503 ), true ) ) {
			return true;
		}

		return false !== $this->get_transport_retry_after_seconds( $headers );
	}

	/**
	 * Get the retry-after value in seconds when present.
	 *
	 * @param array $headers Response headers.
	 * @return int|false
	 */
	protected function get_transport_retry_after_seconds( $headers ) {
		if ( ! isset( $headers['retry-after'] ) ) {
			return false;
		}

		$retry_after = $headers['retry-after'];
		if ( is_array( $retry_after ) ) {
			$retry_after = reset( $retry_after );
		}

		if ( is_numeric( $retry_after ) ) {
			return max( 0, intval( $retry_after ) );
		}

		$retry_timestamp = strtotime( $retry_after );
		if ( false === $retry_timestamp ) {
			return false;
		}

		return max( 0, $retry_timestamp - time() );
	}

	/**
	 * Calculate retry delay in milliseconds.
	 *
	 * @param int   $retries_performed Number of retries already performed.
	 * @param array $headers Response headers.
	 * @return int
	 */
	protected function get_transport_retry_delay_ms( $retries_performed, $headers ) {
		$retry_after = $this->get_transport_retry_after_seconds( $headers );
		if ( false !== $retry_after ) {
			return $retry_after * 1000;
		}

		$base_delay_ms = 250;
		$max_delay_ms  = 2000;
		$delay_ms      = min( $max_delay_ms, $base_delay_ms * ( 2 ** $retries_performed ) );
		$jitter_ms     = wp_rand( 0, 100 );

		return $delay_ms + $jitter_ms;
	}

	/**
	 * Get user agent.
	 */
	private function get_user_agent() {
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : 'NOT_AVAILABLE';

		return $user_agent;
	}

	/**
	 * Call API data.
	 *
	 * @param array  $curl_params Parameters to pass to the API.
	 * @param array  $settings Settings for the API.
	 * @param array  $headers Headers for the API.
	 * @param string $method Method for the API.
	 * @param string $notes Notes for the API.
	 */
	private function get_data_via_api( $curl_params = '', $settings = array(), $headers = array(), $method = 'POST', $notes = '' ) {
		$current_user_id = get_current_user_id();
		$start           = microtime( true );
		$remaining       = $this->api_request_deadline > 0 ? $this->api_request_deadline - $start : null;

		if ( ( null !== $remaining && $remaining <= 0 ) || ( ! $current_user_id && ! defined( 'WTAI_DOING_WP_CRON' ) && ! defined( 'WTAI_DOING_REST_API' ) ) ) {
			$time_elapsed_secs = microtime( true ) - $start;

			return array(
				'status'         => 0,
				'result'         => array(),
				'http_header'    => 404,
				'headers'        => $headers,
				'execution_time' => $time_elapsed_secs,
			);
		}

		$wtai_version = str_replace( '-dev', '', wtai_get_version() );
		$seo_data     = wtai_get_active_seo_data();

		$headers['WriteTextAI-PlatformVersion']           = wtai_get_wp_version();
		$headers['WriteTextAI-PluginVersion']             = $wtai_version;
		$headers['WriteTextAI-PHPVersion']                = phpversion();
		$headers['WriteTextAI-WCVersion']                 = wtai_get_woocommerce_version();
		$headers['WriteTextAI-SEO']                       = $seo_data['source'];
		$headers['WriteTextAI-SEOVersion']                = $seo_data['version'];
		$headers['WriteTextAI-WPInstallationType']        = is_multisite() ? ( defined( 'SUBDOMAIN_INSTALL' ) && SUBDOMAIN_INSTALL ? 'multisite-subdomain' : 'multisite-subdirectory' ) : 'standard';
		$headers['WriteTextAI-UserAgent']                 = $this->get_user_agent();
		$multilingual_plugin_data                         = wtai_get_multilingual_plugin_used();
		$headers['WriteTextAI-MultilingualPlugin']        = $multilingual_plugin_data['plugin'];
		$headers['WriteTextAI-MultilingualPluginVersion'] = $multilingual_plugin_data['version'];

		$request_args = array(
			'headers'     => $headers,
			'redirection' => null !== $remaining ? 0 : 10,
			'timeout'     => null !== $remaining ? $remaining : 300,
			'httpversion' => '1.0',
			'sslverify'   => true,
		);

		if ( 'POST' === $method ) {
			$request_args['body'] = $curl_params;
		} elseif ( 'GET' === $method ) {
			// No body for GET requests.
			$request_args['body'] = array();
		} else {
			if ( 'DELETE' !== $method || $curl_params ) {
				$request_args['body'] = $curl_params;
			}
			$request_args['method'] = $method;
		}

		$retries_performed = 0;
		$status            = 1;
		$return            = '';
		$httpcode          = '';
		$request_headers   = $headers;
		do {
			$response = $this->dispatch_transport_request( $settings['remote_url'], $request_args, $method );

			$status        = 1;
			$return        = '';
			$httpcode      = '';
			$response_meta = $request_headers;

			if ( is_array( $response ) && ! is_wp_error( $response ) ) {
				$response_headers = isset( $response['headers'] ) ? $response['headers'] : array();
				$return           = isset( $response['body'] ) ? $response['body'] : '';
				$httpcode         = isset( $response['response']['code'] ) ? $response['response']['code'] : '';

				foreach ( $response_headers as $hdr_id => $hdr_val ) {
					if ( is_array( $hdr_val ) ) {
						$response_meta[ $hdr_id ] = $hdr_val;
					} else {
						$response_meta[ $hdr_id ] = array( $hdr_val );
					}
				}
			} else {
				$status = 0;
				$return = $response->get_error_message();
			}

			if ( isset( $response_meta['www-authenticate'] ) && $response_meta['www-authenticate'] ) {
				if ( is_array( $response_meta['www-authenticate'] ) ) {
					$response_meta['www-authenticate'] = reset( $response_meta['www-authenticate'] );
				}
				if ( false !== strpos( $response_meta['www-authenticate'], 'invalid_token' ) ) {
					$httpcode = 401;
				}
			}

			if ( ! in_array( $httpcode, array( 200 ), true ) ) {
				$status = 0;
				if ( 413 === intval( $httpcode ) || 414 === intval( $httpcode ) ) {
					$return = wp_json_encode( array( 'error' => __( '<strong>Payload too large.</strong> You have exceeded the maximum allowed payload. This could be due to the number of product data you have selected or the limited capacity of your server. Please reduce the number of products for the bulk processing and try again.', 'writetext-ai' ) ) );
				}
			}

			$headers = $response_meta;

			if ( ! $this->should_retry_transport_response( $httpcode, $headers, $retries_performed ) ) {
				break;
			}

			$this->perform_transport_retry_delay( $this->get_transport_retry_delay_ms( $retries_performed, $headers ) );
			++$retries_performed;
		} while ( true );

		$time_elapsed_secs = microtime( true ) - $start;
		$user_agent        = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';

		if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
			$log_url_parts = wp_parse_url( $settings['remote_url'] );
			$log_url       = is_array( $log_url_parts )
				? ( isset( $log_url_parts['host'] ) ? $log_url_parts['host'] : '' ) . ( isset( $log_url_parts['path'] ) ? $log_url_parts['path'] : '' )
				: '[invalid URL]';
			$this->log( '--------' );
			$this->log( 'api call' );
			$this->log( 'url: ' . $log_url );
			$this->log( 'method: ' . $method );
			$this->log( 'response code: ' . print_r( $httpcode, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions

			$is_doing_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ? 'Yes' : 'No';
			$this->log( 'execution time: ' . $time_elapsed_secs . ' secs' );
			$this->log( 'user_agent: ' . $user_agent );
			$this->log( 'current_user_id: ' . $current_user_id );
			$this->log( 'NOTES: ' . $notes );
			$this->log( 'IS DOING AJAX: ' . $is_doing_ajax );
			$this->log( "--------\n" );
		}

		return array(
			'status'         => $status,
			'result'         => $return,
			'http_header'    => $httpcode,
			'headers'        => $headers,
			'execution_time' => $time_elapsed_secs,
		);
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
	 * Create custom log folder.
	 */
	public function create_logs_folder() {
		$upload     = wp_upload_dir();
		$upload_dir = $upload['basedir'] . '/writextai-logs';
		$upload_url = $upload['url'] . '/writextai-logs';

		if ( ! is_dir( $upload_dir ) ) {
			wp_mkdir_p( $upload_dir );
		}

		return array(
			'dir' => $upload_dir,
			'url' => $upload_url,
		);
	}

	/**
	 * Custom API logging.
	 *
	 * @param string $error_msg Error message.
	 * @param string $log_file Log file name.
	 * @param bool   $seperate_log_by_date Separate log by date.
	 */
	public function log( $error_msg = '', $log_file = 'writextai-api-logs.log', $seperate_log_by_date = true ) {
		if ( defined( 'WTAI_API_LOGGING' ) && WTAI_API_LOGGING ) {
			$upload_dir = $this->create_logs_folder();
			$file_dir   = $upload_dir['dir'] . '/';

			if ( $seperate_log_by_date ) {
				$base_filename       = basename( $log_file );
				$extension           = pathinfo( $base_filename, PATHINFO_EXTENSION );
				$bydate_log_filename = str_replace( '.' . $extension, '-' . gmdate( 'Y-m-d' ) . '.' . $extension, $base_filename );
				$log_file            = $bydate_log_filename;
			}

			// phpcs:ignore WordPress.PHP.DevelopmentFunctions
			error_log( current_time( 'Y-m-d H:i:s' ) . ' :: ' . $error_msg . "\n", 3, $file_dir . $log_file );
		}
	}
}
