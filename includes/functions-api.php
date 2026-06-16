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
			( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) // phpcs:ignore WordPress.Security.NonceVerification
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
 * Check whether the temporary outage notice should be shown.
 *
 * This is intentionally hardcoded while waiting for the final status endpoint.
 *
 * @return bool
 */
function wtai_get_api_outage_notice_allowed_html() {
	$allowed_tags = wtai_kses_allowed_html();

	$allowed_tags['hr']  = array();
	$allowed_tags['sub'] = array();

	return $allowed_tags;
}

/**
 * Get outage notice payload for admin UI.
 *
 * @return array
 */
function wtai_get_api_outage_notice_data_legacy() {
	$is_active = wtai_is_api_outage_notice_active();

	return array(
		'active'         => $is_active,
		'provider'       => 'openai',
		'headline'       => __( 'OpenAI is currently experiencing an outage. This may affect text generation and related features. We’re monitoring the situation and apologize for any inconvenience.', 'writetext-ai' ),
		'supportingText' => __( 'Features powered by external AI services may be temporarily limited until normal operations resume.', 'writetext-ai' ),
		'hideLabel'      => __( 'Hide', 'writetext-ai' ),
		'expandLabel'    => __( 'Show outage notice', 'writetext-ai' ),
		'storageKey'     => 'wtaiApiOutageNoticeCollapsed',
	);
}

/**
 * Sanitize API outage notice HTML.
 *
 * @param string $message_html Outage notice HTML.
 * @return string
 */
function wtai_sanitize_api_outage_notice_html( $message_html = '' ) {
	if ( ! is_string( $message_html ) || '' === $message_html ) {
		return '';
	}

	return trim( wp_kses( $message_html, wtai_get_api_outage_notice_allowed_html() ) );
}

/**
 * Split outage notice HTML into main and subtext sections.
 *
 * @param string $message_html Outage notice HTML.
 * @return array
 */
function wtai_split_api_outage_notice_html( $message_html = '' ) {
	$message_html = wtai_sanitize_api_outage_notice_html( $message_html );
	$parts        = preg_split( '/<hr\s*\/?>/i', $message_html, 2 );
	$main_html    = isset( $parts[0] ) ? trim( $parts[0] ) : '';
	$subtext_html = isset( $parts[1] ) ? trim( $parts[1] ) : '';

	return array(
		'mainHtml'    => $main_html,
		'subtextHtml' => $subtext_html,
	);
}

/**
 * Check whether the API outage notice should be active.
 *
 * @param string $message_html Outage notice HTML.
 * @param string $date_end     Outage notice end date in UTC.
 * @return bool
 */
function wtai_is_api_outage_notice_active( $message_html = '', $date_end = '' ) {
	$message_html = wtai_sanitize_api_outage_notice_html( $message_html );

	if ( '' === trim( wp_strip_all_tags( $message_html, true ) ) ) {
		return false;
	}

	if ( empty( $date_end ) ) {
		return true;
	}

	$date_end_timestamp = strtotime( $date_end );

	if ( false === $date_end_timestamp ) {
		return false;
	}

	return $date_end_timestamp > time();
}

/**
 * Get outage notice payload for admin UI.
 *
 * @param array $alert_data Optional outage alert payload.
 * @return array
 */
function wtai_get_api_outage_notice_data( $alert_data = array() ) {
	if ( empty( $alert_data ) ) {
		$account_credit_details = wtai_get_account_credit_details( false, 'get_api_outage_notice_data' );

		if ( isset( $account_credit_details['alert'] ) && is_array( $account_credit_details['alert'] ) ) {
			$alert_data = $account_credit_details['alert'];
		} elseif ( isset( $account_credit_details['api_response']['alert'] ) && is_array( $account_credit_details['api_response']['alert'] ) ) {
			$alert_data = $account_credit_details['api_response']['alert'];
		}
	}

	$message_html  = isset( $alert_data['text'] ) ? wtai_sanitize_api_outage_notice_html( strval( $alert_data['text'] ) ) : '';
	$date_end      = isset( $alert_data['dateEnd'] ) ? sanitize_text_field( strval( $alert_data['dateEnd'] ) ) : '';
	$provider      = isset( $alert_data['provider'] ) ? sanitize_text_field( strval( $alert_data['provider'] ) ) : '';
	$message_parts = wtai_split_api_outage_notice_html( $message_html );

	return array(
		'active'      => wtai_is_api_outage_notice_active( $message_html, $date_end ),
		'provider'    => $provider,
		'messageHtml' => $message_html,
		'mainHtml'    => $message_parts['mainHtml'],
		'subtextHtml' => $message_parts['subtextHtml'],
		'dateEnd'     => $date_end,
		'hideLabel'   => __( 'Hide', 'writetext-ai' ),
		'expandLabel' => __( 'Show outage notice', 'writetext-ai' ),
		'storageKey'  => 'wtaiApiOutageNoticeCollapsed',
	);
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
 * Get generation API rules/varialbles.
 *
 * @param array $global_rule_fields Global rule fields.
 * @param array $credit_vars        Credit vars.
 */
function wtai_get_generation_limit_vars( $global_rule_fields = array(), $credit_vars = array() ) {
	if ( ! $global_rule_fields ) {
		$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
	}

	if ( ! $credit_vars ) {
		$credit_vars = apply_filters( 'wtai_get_credits_count', array() );
	}

	// set default values.
	$generation_limit_vars = array(
		'wordsPerCredit'                        => 200,
		'maxReferenceTextPageTitleLength'       => 250,
		'maxReferenceTextPageDescriptionLength' => 400, // applied to page desc and og desc.
		'maxReferenceTextLength'                => 1200, // for reference and rewrite generation.
		'additionalReferenceTextLength'         => 1600, // next tier of reference and rewrite generation.
		'maxSemanticKeywords'                   => 10,
		'maxCustomToneLength'                   => 50,
		'maxCustomStyleLength'                  => 50,
		'maxCustomAudienceLength'               => 150,
		'maxKeywordLength'                      => 35,
		'maxOtherDetailsLength'                 => 250,
		'minOutputWords'                        => 5,
		'maxOutputWords'                        => 2000,
		'altText'                               => 1,
		'maxImageAltTextPerRequest'             => 11,
		'freeTrialCredits'                      => 35,
		'freeTrialDays'                         => 14,
	);

	// fetch from api dynamic values.
	// TODO: ensure that values are populated from api.
	if ( isset( $credit_vars['wordsPerCredit'] ) ) {
		$generation_limit_vars['wordsPerCredit'] = $credit_vars['wordsPerCredit'];
	}
	if ( isset( $credit_vars['altText'] ) ) {
		$generation_limit_vars['altText'] = $credit_vars['altText'];
	}
	if ( isset( $credit_vars['freeTrialCredits'] ) ) {
		$generation_limit_vars['freeTrialCredits'] = $credit_vars['freeTrialCredits'];
	}
	if ( isset( $credit_vars['freeTrialDays'] ) ) {
		$generation_limit_vars['freeTrialDays'] = $credit_vars['freeTrialDays'];
	}

	foreach ( $generation_limit_vars as $key => $value ) {
		if ( 'wordsPerCredit' !== $key ) {
			if ( isset( $global_rule_fields[ $key ] ) ) {
				$generation_limit_vars[ $key ] = $global_rule_fields[ $key ];
			}
		}
	}

	// limit vars from settings.
	$generation_limit_vars['prodDescMaxWordLength']    = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' );
	$generation_limit_vars['prodExcerptMaxWordLength'] = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' );

	// get max input character length for product short description and product description.
	$max_loop                = ceil( $generation_limit_vars['maxOutputWords'] / $generation_limit_vars['wordsPerCredit'] );
	$reference_credit_matrix = array();
	$input_char_length       = 0;
	$word_length             = 0;
	for ( $c = 1; $c <= $max_loop; $c++ ) {
		if ( 1 === $c ) {
			$input_char_length = $input_char_length + $generation_limit_vars['maxReferenceTextLength'];
		} else {
			$input_char_length = $input_char_length + $generation_limit_vars['additionalReferenceTextLength'];
		}

		$word_length += $generation_limit_vars['wordsPerCredit'];

		$reference_credit_matrix[] = array(
			'creditCount'     => $c,
			'inputCharLength' => $input_char_length,
			'wordLength'      => $word_length,
		);
	}

	krsort( $reference_credit_matrix );

	$generation_limit_vars['referenceCreditMatrix']            = $reference_credit_matrix;
	$generation_limit_vars['maxReferenceInputCharacterLength'] = $reference_credit_matrix[ count( $reference_credit_matrix ) - 1 ]['inputCharLength'];

	return $generation_limit_vars;
}

/**
 * Check if formal/informal language is supported.
 */
function wtai_is_formal_informal_lang_supported() {
	$languages           = apply_filters( 'wtai_generate_text_filters', array(), 'FormalLanguageSupport', false );
	$current_lang_locale = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$current_lang_arr    = explode( '_', $current_lang_locale );
	$current_lang        = $current_lang_arr[0];

	$is_supported = false;
	if ( in_array( $current_lang, $languages, true ) ) {
		$is_supported = true;
	}

	return $is_supported;
}

/**
 * Get disallowed combination tooltip messahe.
 *
 * @param string $option_id   Option ID.
 * @param string $option_type Option Type.
 */
function wtai_get_disallowed_combination_tooltip_message( $option_id = '', $option_type = '' ) {
	if ( '' === $option_id || '' === $option_type ) {
		return '';
	}

	$parse_option_type = $option_type;
	if ( 'styles' === $option_type ) {
		$parse_option_type = 'style';
	} elseif ( 'tones' === $option_type ) {
		$parse_option_type = 'tone';
	} elseif ( 'audiences' === $option_type ) {
		$parse_option_type = 'audience';
	}

	$disallowed_combinations_api = apply_filters( 'wtai_get_disallowed_combinations', array(), false );

	$tooltip_messages        = array();
	$selected_combinations   = array();
	$disallowed_combinations = array();

	if ( $disallowed_combinations_api ) {
		$filter_types = array(
			'tones',
			'styles',
			'audiences',
		);

		$filter_type_values = array();
		foreach ( $filter_types as $filter_type ) {
			$lists = apply_filters( 'wtai_generate_text_filters', array(), ucfirst( $filter_type ), '' );
			foreach ( $lists as $list_key => $list_label ) {
				$filter_type_values[ $filter_type ][ $list_key ] = $list_label;
			}
		}

		foreach ( $disallowed_combinations_api as $combination_index => $combination_data ) {
			if ( isset( $combination_data['combination'] ) ) {
				$combination_array = $combination_data['combination'];

				foreach ( $combination_array as $combination ) {
					if ( strtolower( $combination['type'] ) === $parse_option_type && $combination['id'] === $option_id ) {
						$selected_combinations[] = $combination;
					}

					if ( strtolower( $combination['type'] ) !== $parse_option_type && $combination['id'] !== $option_id ) {
						$disallowed_combinations[] = $combination;
					}
				}

				if ( $selected_combinations && $disallowed_combinations ) {
					foreach ( $disallowed_combinations as $combination ) {
						$type_key = '-';
						if ( 'style' === strtolower( $combination['type'] ) ) {
							$type_key = 'styles';
						} elseif ( 'tone' === strtolower( $combination['type'] ) ) {
							$type_key = 'tones';
						} elseif ( 'audience' === strtolower( $combination['type'] ) ) {
							$type_key = 'audiences';
						}

						$combination_label = isset( $filter_type_values[ $type_key ][ $combination['id'] ] ) ? $filter_type_values[ $type_key ][ $combination['id'] ] : $combination['id'];

						if ( 'style' === strtolower( $combination['type'] ) ) {
									/* translators: %s: combination label */
									$tooltip_messages[] = sprintf( __( 'Unavailable when the "%s" style is selected.', 'writetext-ai' ), $combination_label );
						} elseif ( 'tone' === strtolower( $combination['type'] ) ) {
							/* translators: %s: combination label */
							$tooltip_messages[] = sprintf( __( 'Unavailable when the "%s" tone is selected.', 'writetext-ai' ), $combination_label );
						} elseif ( 'audience' === strtolower( $combination['type'] ) ) {
									/* translators: %s: combination label */
									$tooltip_messages[] = sprintf( __( 'Unavailable when the "%s" audience is selected.', 'writetext-ai' ), $combination_label );
						}
					}
				}
			}
		}
	}

	return $tooltip_messages;
}

/**
 * Get ad banner.
 */
function wtai_get_ad_banner() {
	$web_token = apply_filters( 'wtai_web_token', '' );

	if ( ! $web_token ) {
		return array();
	}

	$settings = array(
		'remote_url' => 'https://' . wtai_get_api_base_url() . '/web/ad/SquareWordPress',
	);
	$headers  = array(
		'Cache-Control' => 'no-cache',
		'Authorization' => 'Bearer ' . $web_token,
	);
	$content  = apply_filters( 'wtai_get_data_via_api', array(), array(), $settings, $headers, 'GET' );

	$banner_data = array();
	if ( 200 === intval( $content['http_header'] ) ) {
		$content = json_decode( $content['result'], true );

		if ( isset( $content['imageUrl'] ) ) {
			$banner_data = array(
				'imageUrl' => $content['imageUrl'],
				'link'     => $content['link'],
			);
		}
	}

	return $banner_data;
}

/**
 * Get ad banner.
 */
function wtai_get_ad_banner_html() {
	if ( ! wtai_is_free_trial() ) {
		return; // Do not display ad banner for non-free trial users.
	}

	$banner_data = wtai_get_ad_banner();

	if ( ! $banner_data ) {
		return;
	}

	ob_start();
	?>
	<div class="wtai-ad-banner-wrap" >
		<span class="wtai-ad-cta" ><?php echo wp_kses_post( __( 'Stop seeing ads', 'writetext-ai' ) ); ?></span>
		
		<div class="wtai-ad-banner-wrap-inner">
			<a href="<?php echo esc_url( $banner_data['link'] ); ?>" target="_blank" >
				<img src="<?php echo esc_url( $banner_data['imageUrl'] ); ?>" alt="ads-placeholder" />
			</a>
		</div>
	</div>
	<?php
	$html_ad = ob_get_clean();

	return $html_ad;
}

/**
 * Handle image API generation.
 *
 * @param int    $record_id       Record ID.
 * @param int    $attachment_id   Attachment ID.
 * @param int    $browser_time    Browser time.
 * @param bool   $include_history include history.
 * @param string $type            Type.
 */
function wtai_get_image_for_api_generation( $record_id = 0, $attachment_id = 0, $browser_time = 0, $include_history = false, $type = 'product' ) {
	if ( ! $record_id || ! $attachment_id ) {
		return array();
	}

	$last_modified = get_post_meta( $attachment_id, 'wtai_image_last_modified', true );

	$attachment_file          = get_attached_file( $attachment_id );
	$last_image_modified_date = filemtime( $attachment_file );

	$image_api_data = apply_filters( 'wtai_get_product_image_from_api', array(), $record_id, $attachment_id, $include_history );

	$save_fresh = true;
	if ( $image_api_data && isset( $image_api_data['url'] ) ) {
		if ( isset( $image_api_data['imageDataExpires'] ) && strtotime( $image_api_data['imageDataExpires'] ) < strtotime( current_time( 'mysql' ) ) ) {
			$save_fresh = true;
		} else {
			$save_fresh = false;
		}
	}

	// Save if image is modified.
	if ( intval( $last_modified ) < intval( $last_image_modified_date ) ) {
		$save_fresh = true;
	}

	if ( $save_fresh ) {
		$image_api_data = apply_filters( 'wtai_save_product_image_to_api', array(), $record_id, $attachment_id, $browser_time, true, $type );

		// Lets update the image last modified date.
		update_post_meta( $attachment_id, 'wtai_image_last_modified', $last_image_modified_date );
	}

	return $image_api_data;
}

/**
 * Get available credit count.
 */
function wtai_get_available_credit_count() {
	$available_credits = '--';
	$api_credits       = apply_filters( 'wtai_get_available_credits', array() );

	if ( $api_credits && isset( $api_credits['availableCredits'] ) ) {
		$available_credits = intval( $api_credits['availableCredits'] );
	}

	return $available_credits;
}

/**
 * Get available credit label.
 *
 * @param int $credit_count Credit count.
 */
function wtai_get_available_credit_label( $credit_count = '--' ) {
	if ( ! $credit_count || '--' === $credit_count ) {
		$account_credit_details = wtai_get_account_credit_details( false, 'get_available_credit_label' );
		$credit_count           = $account_credit_details['available_credits'];
	}

	if ( '--' === $credit_count ) {
		/* translators: %s: Credit count */
		$available_credits_label = sprintf( __( '%s credits available', 'writetext-ai' ), $credit_count );
	} elseif ( $credit_count <= 1 ) {
		/* translators: %s: Credit count */
		$available_credits_label = sprintf( __( '%s credit available', 'writetext-ai' ), $credit_count );
	} else {
		/* translators: %s: Credit count */
		$available_credits_label = sprintf( __( '%s credits available', 'writetext-ai' ), $credit_count );
	}

	return $available_credits_label;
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
 * Should the freemium setup badge be displayed.
 */
function wtai_display_freemium_setup_badge() {
	$display = false;

	$freemium_data = apply_filters( 'wtai_check_freemium_badge_display', false );
	if ( $freemium_data && $freemium_data['display_freemium_badge'] ) {
		$display = true;
	}

	return $display;
}

/**
 * Should the freemium setup badge be displayed.
 */
function wtai_get_freemium_credit_count() {
	$free_premium_credits = 0;

	$freemium_data = apply_filters( 'wtai_check_freemium_badge_display', false );
	if ( $freemium_data && $freemium_data['free_premium_credits'] ) {
		$free_premium_credits = $freemium_data['free_premium_credits'];
	}

	return $free_premium_credits;
}

/**
 * Get the freemium popup html.
 */
function wtai_get_fremium_popup_html() {
	$account_credit_details = wtai_get_account_credit_details( false, 'get_fremium_popup_html' );

	ob_start();
	do_action( 'wtai_freemium_popup', $account_credit_details );
	$free_premium_popup_html = ob_get_clean();

	return $free_premium_popup_html;
}

/**
 * Should wta text values be loaded in Grid.
 */
function wtai_should_load_api_values_in_grid() {
	return apply_filters( 'wtai_load_api_values_in_grid', false );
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
 * Get additional prompt.
 *
 * @param int    $record_id Record ID.
 * @param string $record_type Record type.
 */
function wtai_get_additional_prompt( $record_id = 0, $record_type = 'product' ) {
	if ( ! $record_id || ! $record_type ) {
		return '';
	}

	$additional_prompt = '';

	if ( 'product' === $record_type ) {
		$additional_prompt = get_post_meta( $record_id, 'wtai_additional_prompt', true );
	} elseif ( 'category' === $record_type ) {
		$additional_prompt = get_term_meta( $record_id, 'wtai_additional_prompt', true );
	}

	return $additional_prompt;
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
 * Check if user is on free trial.
 *
 * @return bool True if user is on free trial, false otherwise.
 */
function wtai_is_free_trial() {
	$is_free_trial = false;

	$account_details = wtai_get_account_credit_details( false, 'wtai_is_free_trial' );
	$membership_type = isset( $account_details['membership_type'] ) ? $account_details['membership_type'] : '';

	if ( 'FreeTrial' === $membership_type ) {
		$is_free_trial = true;
	}

	return $is_free_trial;
}

/**
 * Get tier banner html.
 *
 * @param string $account_credit_details Account credit details.
 */
function wtai_get_tier_banner_html( $account_credit_details = array() ) {
	if ( ! $account_credit_details ) {
		$account_credit_details = wtai_get_account_credit_details( false, 'wtai_get_tier_banner_html' );
	}

	$output = array();

	$membership_type = $account_credit_details['membership_type'];
	$banner_type     = '';
	if ( 'FreeTrial' === $membership_type ) {
		$has_pro_access        = $account_credit_details['has_pro_access'];
		$unlocked_free_trial   = $account_credit_details['unlocked_free_trial'];
		$no_credits_free_trial = $account_credit_details['no_credits_free_trial'];

		// Credit counts vars.
		$generation_limit_vars = wtai_get_generation_limit_vars( array(), array() );
		$complimentary_credits = $generation_limit_vars['freeTrialCredits'];
		$free_trial_days       = $generation_limit_vars['freeTrialDays'];

		if ( $no_credits_free_trial ) {
			$banner_type = 'free-trial-no-credits';
		} elseif ( $has_pro_access && $unlocked_free_trial ) {
			$banner_type = 'free-trial-pro-access';
		} elseif ( ! $has_pro_access ) {
			$banner_type = 'free-trial-no-pro-access';
		}
	} elseif ( 'Starter' === $membership_type ) {
		$unlocked_premium = $account_credit_details['unlocked_premium'];
		if ( $unlocked_premium ) {
			$banner_type = 'starter-unlocked';
		}
	} elseif ( 'Professional' === $membership_type ) {
		$unlocked_professional = $account_credit_details['unlocked_professional'];
		if ( $unlocked_professional ) {
			$banner_type = 'professional-unlocked';
		}
	} elseif ( 'Enterprise' === $membership_type ) {
		$unlocked_enterprise = $account_credit_details['unlocked_enterprise'];
		if ( $unlocked_enterprise ) {
			$banner_type = 'enterprise-unlocked';
		}
	}

	$banner_html = '';
	if ( '' !== $banner_type ) {
		ob_start();
		require WTAI_ABSPATH . 'templates/admin/v2-banners/' . $banner_type . '.php';
		$banner_html = ob_get_clean();
	}

	$output = array(
		'banner_type' => $banner_type,
		'banner_html' => $banner_html,
	);

	return $output;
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
 * Get training models.
 *
 * @param array $params Params.
 * @param bool  $is_bulk Is bulk.
 * @param bool  $include_default Include default training model.
 * @return array Training models.
 */
function wtai_get_training_model_options( $params = array(), $is_bulk = false, $include_default = false ) {
	$training_models_results = apply_filters( 'wtai_get_training_models', array(), $params );

	$max_length = 48;
	if ( $is_bulk ) {
		$max_length = 28;
	}

	$options_html = '';

	if ( $include_default ) {
		$options_html = '<option value="0">' . __( 'Select...', 'writetext-ai' ) . '</option>';
	}

	foreach ( $training_models_results as $training_model_result ) {
		$tm_name         = $training_model_result['name'];
		$tm_name_trimmed = wp_html_excerpt( $tm_name, $max_length, '...' );

		$options_html .= '<option value="' . $training_model_result['id'] . '" title="' . esc_attr( $tm_name ) . '">' . $tm_name_trimmed . '</option>';
	}

	$output = array(
		'options_html'    => $options_html,
		'training_models' => $training_models_results,
	);

	return $output;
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
