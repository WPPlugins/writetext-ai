<?php
/**
 * Helper function for WTAI REST
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}


/**
 * Get REST ping status.
 *
 * @return string
 */
function wtai_rest_ping_status() {
	$ping_api_results = apply_filters( 'wtai_check_api_rest_ping', array() );

	$ping_success = false;
	$ip_whitelist = array();
	if ( 200 === intval( $ping_api_results['http_header'] ) ) {
		$ping_api_result_data = json_decode( $ping_api_results['result'], true );

		if ( false === boolval( $ping_api_result_data['success'] ) ) {
			$ip_whitelist = $ping_api_result_data['ipWhiteList'];

			$ping_success = false;
		} else {
			$ping_success = true;
		}
	} else {
		$ping_success = false;
	}

	$store_id = wtai_get_store_id();
	// Check if store id contains .test in it.
	if ( strpos( $store_id, '.test' ) !== false ) {
		$ping_success = true;
	}

	$ping_results = array(
		'success'      => $ping_success,
		'ip_whitelist' => $ip_whitelist,
	);

	return $ping_results;
}

/**
 * Get REST ping error message.
 *
 * @param array  $ip_whitelist IP whitelist.
 * @param string $record_type Record type.
 * @return string
 */
function wtai_get_rest_ping_error_message( $ip_whitelist = array(), $record_type = 'product' ) {
	if ( ! $ip_whitelist ) {
		$ip_whitelist = array();
	}

	$message_token  = '<div class="wtai-rest-ping-error-notice">';
	$message_token .= '<p><strong>' . __( "We couldn't start this bulk action.", 'writetext-ai' ) . '</strong></p>';
	$message_token .= '<p>' . __( 'FrontReady is currently unable to communicate with your site through the so-called REST API. Bulk actions depend on this connection, so they cannot continue until the connection is allowed.', 'writetext-ai' ) . '</p>';

	if ( 'product' === $record_type ) {
		$message_token .= '<p>' . __( 'You can still do single-product actions, which do not rely on the REST API and continue to work normally.', 'writetext-ai' ) . '</p>';
	} elseif ( 'category' === $record_type ) {
		$message_token .= '<p>' . __( 'You can still do single-category actions, which do not rely on the REST API and continue to work normally.', 'writetext-ai' ) . '</p>';
	}

	$message_token .= '<p>' . __( 'For steps on how to allow FrontReady to communicate with your site, please see our troubleshooting guide: <a href="https://writetext.ai/using-writetext-ai/how-do-i-fix-writetext-ai-rest-api-communication-issues-for-bulk-actions/" target="_blank">View REST API connection troubleshooting guide →</a>', 'writetext-ai' ) . '</p>';
	$message_token .= '<p>' . __( 'If you need help, your developer or hosting provider can assist, or you can <a href="https://writetext.ai/create-a-ticket/" target="_blank">create a support ticket</a>, and our team will be happy to help.', 'writetext-ai' ) . '</p>';
	$message_token .= '</div>';

	return $message_token;
}

/**
 * Read pending REST registration for the current webshop connection.
 *
 * @return array Connection state, or an empty array.
 */
function wtai_get_pending_rest_connection() {
	$connection = get_option( 'wtai_pending_rest_connection', array() );
	if ( empty( $connection['url_id'] ) || wtai_get_site_uid() !== $connection['url_id'] ) {
		return array();
	}

	return $connection;
}

/**
 * Get current REST token.
 *
 * @return int
 */
function wtai_get_rest_current_token_id() {
	$rest_api_key_id = get_option( 'wtai_rest_api_key_id', 0 );

	if ( 0 === intval( $rest_api_key_id ) ) {
		return 0;
	}

	if ( is_multisite() ) {
		// Lets check if the saved platform settings with the store id is valid.
		$platform_settings = apply_filters( 'wtai_get_platform_settings', array() );

		if ( 200 === intval( $platform_settings['http_header'] ) ) {
			$platform_settings_data = json_decode( $platform_settings['result'], true );

			if ( array_key_exists( 'restBaseUrl', $platform_settings_data ) && is_null( $platform_settings_data['restBaseUrl'] ) ) {
				return 0;
			}
		}
	}

	// Verify that the key exists and is assigned to the configured REST user.
	global $wpdb;
	$authorized_user_id = wtai_get_authorized_rest_user_id();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rest_api_key_found = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT key_id FROM {$wpdb->prefix}woocommerce_api_keys WHERE key_id = %d AND user_id = %d AND description = %s",
			$rest_api_key_id,
			$authorized_user_id,
			'WriteText AI Rest API'
		)
	);

	if ( 0 === intval( $rest_api_key_found ) ) {
		return 0;
	}

	return $rest_api_key_id;
}

/**
 * Get the authorized REST user ID used for transfer requests.
 *
 * @return int
 */
function wtai_get_authorized_rest_user_id() {
	return absint( apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' ) );
}

/**
 * Get the authorized REST user object used for transfer requests.
 *
 * @return WP_User|false
 */
function wtai_get_authorized_rest_user() {
	$user_id = wtai_get_authorized_rest_user_id();

	if ( ! $user_id ) {
		return false;
	}

	return get_user_by( 'ID', $user_id );
}

/**
 * Get the authorized REST user email used for transfer requests.
 *
 * @return string
 */
function wtai_get_authorized_rest_user_email() {
	$user = wtai_get_authorized_rest_user();

	if ( ! $user || empty( $user->user_email ) ) {
		return '';
	}

	return sanitize_email( $user->user_email );
}
