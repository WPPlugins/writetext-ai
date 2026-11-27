<?php
/**
 * Helper function for WTAI API
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Check if user token is active.
 */
function wtai_is_token_active() {
	$wtai_api_token = get_option( 'wtai_api_token', '' );
	if ( $wtai_api_token ) {
		$time = get_option( 'wtai_api_token_time', '' );
		if ( $time && $time > strtotime( 'now' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Check if user token is expired.
 *
 * @param bool $in_token_process Whether the function is called in token process.
 * @return bool True if token is expired, false otherwise.
 */
function wtai_is_token_expired( $in_token_process = false ) {
	if ( ! is_user_logged_in() ) {
		return;
	}

	$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );

	$check_is_expired = false;
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( $is_ajax && isset( $_REQUEST['action'] ) && 'wtai_check_api_status' === $_REQUEST['action'] ) {
		$check_is_expired = true;
	}

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_GET['page'] ) &&
			( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] ) // phpcs:ignore WordPress.Security.NonceVerification
		) {
		$check_is_expired = true;
	}

	// Only do checking if the conditions above is met.
	if ( $check_is_expired ) {
		$wtai_api_token = get_option( 'wtai_api_token', '' );

		$is_expired = false;
		if ( false === wtai_is_token_active() && $wtai_api_token ) {
			$is_expired = true;
		} elseif ( $wtai_api_token ) {
			$is_text_call_expired = apply_filters( 'wtai_validate_etag_token_expired', false );

			if ( ! $is_text_call_expired ) {
				$access_token = apply_filters( 'wtai_check_connect_token_api', '', $wtai_api_token );

				if ( ! $access_token ) {
					$is_expired = true;
				}
			} else {
				$max_retry_attempts = 3;
				$retry_attempted    = get_option( 'wtai_api_token_retry_attempted', '0' );
				if ( intval( $retry_attempted ) < $max_retry_attempts ) {
					$access_token = apply_filters( 'wtai_check_connect_token_api', '', $wtai_api_token );

					if ( ! $access_token ) {
						$is_expired = true;
					} else {
						// Force refresh user token.
						$access_token = apply_filters( 'wtai_force_refresh_user_token', $access_token );
					}

					$retry_attempted = intval( $retry_attempted ) + 1;

					update_option( 'wtai_api_token_retry_attempted', $retry_attempted );
				} else {
					$is_expired = true;
				}
			}
		} elseif ( ! $wtai_api_token && ! $in_token_process && wtai_token_is_flagged_as_expired() ) {
			$is_expired = true;
		}

		if ( $is_expired ) {
			// reset token time.
			update_option( 'wtai_api_token_last_checked', '' );
			update_option( 'wtai_api_token_time', '' );

			update_option( 'wtai_api_token_expired', '1' );

			// Clear caches related to the token.
			wp_cache_flush_group( 'wtai_api_token' );
			wp_cache_flush_group( 'wtai_api_etag' );
			wp_cache_flush_group( 'wtai_account_credit_details' );
		}

		return $is_expired;
	} else {
		return false;
	}
}

/**
 * Check if user token is flagged as expired.
 */
function wtai_token_is_flagged_as_expired() {
	$is_token_expired = get_option( 'wtai_api_token_expired', '0' );
	$is_token_expired = intval( $is_token_expired );

	if ( 1 === $is_token_expired ) {
		return true;
	}

	return false;
}

/**
 * Try to renew an expired connection token once.
 *
 * A successful refresh grant proves that the stored connection credential is
 * still valid. The token service persists a rotated refresh token when one is
 * returned; this helper restores the local connection state used by REST ping.
 *
 * @return bool True when the connection token was renewed, false otherwise.
 */
function wtai_try_renew_connection_token() {
	$wtai_api_token = get_option( 'wtai_api_token', '' );
	if ( ! $wtai_api_token ) {
		return false;
	}

	$access_token = apply_filters( 'wtai_check_connect_token_api', '', $wtai_api_token );
	if ( ! $access_token ) {
		return false;
	}

	update_option( 'wtai_api_token_time', strtotime( '+364 Days' ) );
	update_option( 'wtai_api_token_last_checked', strtotime( current_time( 'mysql' ) ) );
	update_option( 'wtai_api_token_expired', '0' );
	update_option( 'wtai_api_token_retry_attempted', '0' );

	wp_cache_flush_group( 'wtai_api_token' );
	wp_cache_flush_group( 'wtai_api_etag' );
	wp_cache_flush_group( 'wtai_account_credit_details' );

	return true;
}

/**
 * Get API base URL.
 *
 * @param bool $check_fallback Whether to check fallback.
 */
function wtai_get_api_base_url( $check_fallback = true ) {
	$api_base_url = get_option( 'wtai_api_base_url', '' );

	if ( ! $api_base_url && $check_fallback ) {
		$api_base_url = WTAI_API_HOST;
	}

	return $api_base_url;
}

/**
 * Check if base url is set.
 */
function wtai_has_api_base_url() {
	$api_base_url = wtai_get_api_base_url( false );
	if ( $api_base_url ) {
		return true;
	}

	return false;
}

/**
 * Get login callback url.
 */
function wtai_get_login_callback_url() {
	$region = apply_filters( 'wtai_get_api_region', '' );

	$login_callback_url  = 'https://' . WTAI_AUTH_HOST . '/?redirect=true&callback_url=' . rawurlencode( admin_url( 'admin.php?page=write-text-ai' ) );
	$login_callback_url .= '&region=' . rawurlencode( $region );
	$login_callback_url .= '&platform=WordPress';
	$login_callback_url .= '&verification_url=' . rawurlencode( site_url() );

	return $login_callback_url;
}

/**
 * Get account credit details.
 *
 * @param bool   $refresh Refresh the data.
 * @param string $called_in Called in.
 */
function wtai_get_account_credit_details( $refresh = false, $called_in = '' ) {
	$web_token = apply_filters( 'wtai_web_token', '' );

	if ( ! $web_token ) {
		return array();
	}

	$credit_transient = wp_cache_get( 'wtai_account_credit_details', 'wtai_account_credit_details' );

	if ( ! $credit_transient || $refresh ) {
		$settings = array(
			'remote_url' => 'https://' . wtai_get_api_base_url() . '/text/Credit',
		);
		$headers  = array(
			'Cache-Control' => 'no-cache',
			'Authorization' => 'Bearer ' . $web_token,
		);
		$content  = apply_filters( 'wtai_get_data_via_api', array(), array(), $settings, $headers, 'GET', $called_in );

		$result = array(
			'is_premium'                   => false,
			'available_credits'            => '--',
			'total_credits'                => '--',
			'free_premium_credits'         => false,
			'free_credits_already_premium' => false,
			'not_accepted_terms'           => false,
			'accepted_terms_notice'        => '',
			'error'                        => '',
			'membership_type'              => '',
			'has_pro_access'               => false,
			'unlocked_free_trial'          => false,
			'no_credits_free_trial'        => false,
			'unlocked_premium'             => false,
			'unlocked_professional'        => false,
			'unlocked_enterprise'          => false,
			'alert'                        => array(),
			'api_response'                 => array(),
		);
		if ( 200 === intval( $content['http_header'] ) ) {
			$content = json_decode( $content['result'], true );

			$result['api_response'] = $content;

			if ( isset( $content['isPremium'] ) && ( 'true' === $content['isPremium'] || 1 === intval( $content['isPremium'] ) ) ) {
				$result['is_premium'] = true;
			}

			if ( isset( $content['availableCredits'] ) ) {
				$result['available_credits'] = $content['availableCredits'];
			}

			if ( isset( $content['totalCredits'] ) ) {
				$result['total_credits'] = $content['totalCredits'];
			}

			if ( isset( $content['freePremiumCredits'] ) && ( 'true' === $content['freePremiumCredits'] || 1 === intval( $content['freePremiumCredits'] ) ) ) {
				$result['free_premium_credits'] = true;
			}

			if ( isset( $content['freeCreditsAlreadyPremium'] ) && ( 'true' === $content['freeCreditsAlreadyPremium'] || 1 === intval( $content['freeCreditsAlreadyPremium'] ) ) ) {
				$result['free_credits_already_premium'] = true;
			}

			/* New flags for pro access checking */
			if ( isset( $content['membershipType'] ) ) {
				$result['membership_type'] = $content['membershipType'];
			}

			if ( isset( $content['hasProAccess'] ) && ( 'true' === $content['hasProAccess'] || 1 === intval( $content['hasProAccess'] ) ) ) {
				$result['has_pro_access'] = true;
			}

			if ( isset( $content['unlockedFreeTrial'] ) && ( 'true' === $content['unlockedFreeTrial'] || 1 === intval( $content['unlockedFreeTrial'] ) ) ) {
				$result['unlocked_free_trial'] = true;
			}

			if ( isset( $content['noCreditsFreeTrial'] ) && ( 'true' === $content['noCreditsFreeTrial'] || 1 === intval( $content['noCreditsFreeTrial'] ) ) ) {
				$result['no_credits_free_trial'] = true;
			}

			if ( isset( $content['unlockedPremium'] ) && ( 'true' === $content['unlockedPremium'] || 1 === intval( $content['unlockedPremium'] ) ) ) {
				$result['unlocked_premium'] = true;
			}

			if ( isset( $content['unlockedProfessional'] ) && ( 'true' === $content['unlockedProfessional'] || 1 === intval( $content['unlockedProfessional'] ) ) ) {
				$result['unlocked_professional'] = true;
			}

			if ( isset( $content['unlockedEnterprise'] ) && ( 'true' === $content['unlockedEnterprise'] || 1 === intval( $content['unlockedEnterprise'] ) ) ) {
				$result['unlocked_enterprise'] = true;
			}

			if ( isset( $content['alert'] ) && is_array( $content['alert'] ) ) {
				$result['alert'] = array(
					'text'     => isset( $content['alert']['text'] ) ? strval( $content['alert']['text'] ) : '',
					'dateEnd'  => isset( $content['alert']['dateEnd'] ) ? strval( $content['alert']['dateEnd'] ) : '',
					'provider' => isset( $content['alert']['provider'] ) ? strval( $content['alert']['provider'] ) : '',
				);
			}
		} elseif ( 400 === intval( $content['http_header'] ) ) {
			$content = json_decode( $content['result'], true );

			if ( intval( $content['code'] ) === 21 ) {
				$result['not_accepted_terms']    = true;
				$result['accepted_terms_notice'] = $content['error'];
			}

			$result['error'] = $content['error'];
		}

		wp_cache_set( 'wtai_account_credit_details', $result, 'wtai_account_credit_details', MINUTE_IN_SECONDS * 15 ); // 15 minutes.
	} else {
		$result = $credit_transient;
	}

	// Set new condition for premium now called PRO users.
	$is_premium = false;
	if ( isset( $result['has_pro_access'] ) && $result['has_pro_access'] ) {
		$is_premium = true;
	}

	$result['is_premium'] = $is_premium;

	return $result;
}

/**
 * Get user token meta name.
 */
function wtai_get_user_token_meta_name() {
	$site_id = 1;
	if ( is_multisite() ) {
		$site_id = get_current_blog_id();

		$meta_key = 'wtai_api_web_token_' . $site_id;
	} else {
		$meta_key = 'wtai_api_web_token';
	}

	return $meta_key;
}

/**
 * Get field templates.
 *
 * @param string $field_key Field key.
 * @return array Templates.
 */
function wtai_get_field_api_templates( $field_key = '' ) {
	$templates = apply_filters( 'wtai_get_current_template_settings', array() );

	if ( $field_key ) {
		$templates = $templates[ $field_key ];
	}

	return $templates;
}

/**
 * Send cron ping time to API.
 *
 * @param bool $force_default_time Force default time.
 *
 * @return string
 */
function wtai_send_cron_ping_time_to_api( $force_default_time = false ) {
	if ( $force_default_time ) {
		$auto_transfer_time = '00:00';

		update_option( 'wtai_auto_transfer_time', $auto_transfer_time );
	} else {
		$auto_transfer_time = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_time' );
	}

	$auto_transfer_time .= ':00';

	// Convert the time string to a timestamp in the site's local timezone.
	$site_timestamp = strtotime( $auto_transfer_time );

	// Get the site's timezone offset in seconds.
	$timezone_offset = get_option( 'gmt_offset' ) * 3600;

	// Adjust the timestamp to UTC by subtracting the timezone offset.
	$utc_timestamp = $site_timestamp - $timezone_offset;

	// Format the UTC timestamp to a readable date/time (in UTC).
	$utc_time = gmdate( 'H:i', $utc_timestamp );

	$auto_transfer_time = apply_filters( 'wtai_set_cron_ping_time', $utc_time );

	return $auto_transfer_time;
}

/**
 * Get product type api mapping.
 *
 * @return array Product type api mapping.
 */
function wtai_get_product_type_api_mapping_array() {
	$product_type_api_mapping = array(
		'simple'   => 'Simple',
		'grouped'  => 'Grouped',
		'external' => 'External',
		'variable' => 'Variable',
		'bundle'   => 'Bundle',
	);

	return $product_type_api_mapping;
}

/**
 * Get product type api mapping.
 *
 * @param string $product_type Product type.
 * @param bool   $is_simple_bundle Is simple bundle.
 *
 * @return string Product type api mapping.
 */
function wtai_get_product_type_api_mapping( $product_type = '', $is_simple_bundle = false ) {
	if ( '' === $product_type ) {
		return '';
	}

	$product_type_api_mapping = wtai_get_product_type_api_mapping_array();

	$mapping = '';
	if ( $is_simple_bundle && 'simple' === $product_type ) {
		$mapping = 'Grouped';
	} elseif ( isset( $product_type_api_mapping[ $product_type ] ) ) {
		$mapping = $product_type_api_mapping[ $product_type ];
	}

	return $mapping;
}
