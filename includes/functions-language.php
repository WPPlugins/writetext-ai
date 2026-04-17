<?php
/**
 * Helper function for WTAI language
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Get the localized countries for the current site
 *
 * @param string $custom_language Custom language code.
 */
function wtai_get_site_localized_countries( $custom_language = '' ) {
	$default_locale       = apply_filters( 'wtai_language_code', get_locale() );
	$default_locale_array = explode( '_', $default_locale );
	$lang                 = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.

	if ( $custom_language ) {
		$lang = $custom_language;
	}

	$country_init = wtai_get_country_per_language( $lang );

	$countries = array();
	if ( $country_init ) {
		foreach ( $country_init as $country_lang ) {
			$countries[] = $country_lang['country'];
		}
	}

	return $countries;
}

/**
 * Check if the localized country has been set before in the DB
 *
 * @param string $lang Language code.
 */
function wtai_is_site_localized_countries_set( $lang = '' ) {
	if ( ! $lang ) {
		$default_locale       = apply_filters( 'wtai_language_code', get_locale() );
		$default_locale_array = explode( '_', $default_locale );
		$lang                 = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.
	}

	$is_set = get_option( 'wtai_localized_countries_enabled', array() );

	if ( $is_set && is_array( $is_set ) && in_array( $lang, $is_set, true ) ) {
		$is_set = true;
	} else {
		$is_set = false;
	}

	return $is_set;
}

/**
 * Get country mapping per language
 *
 * @param string $lang Language code.
 */
function wtai_get_country_per_language( $lang = '' ) {
	$wtai_localized_countries = get_option( 'wtai_localized_countries', array() );

	$language_country_mapping = array();
	if ( $wtai_localized_countries ) {
		foreach ( $wtai_localized_countries as $data ) {
			if ( is_array( $data ) && isset( $data['lang'] ) && isset( $data['country'] ) ) {
				if ( $lang ) {
					if ( $data['lang'] === $lang ) {
						$language_country_mapping[] = $data;
					}
				} else {
					$language_country_mapping[] = $data;
				}
			}
		}
	}

	return $language_country_mapping;
}

/**
 * Set languages were country has been set
 */
function wtai_set_localized_country_enabled() {
	$default_locale       = apply_filters( 'wtai_language_code', get_locale() );
	$default_locale_array = explode( '_', $default_locale );
	$lang                 = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.

	$set_countries_per_language = get_option( 'wtai_localized_countries_enabled', array() );

	// Lets force this option to be an array.
	if ( ! is_array( $set_countries_per_language ) ) {
		$set_countries_per_language = array();
	}

	$set_countries_per_language[] = $lang;
	$set_countries_per_language   = array_unique( $set_countries_per_language );
	$set_countries_per_language   = array_values( $set_countries_per_language );

	update_option( 'wtai_localized_countries_enabled', $set_countries_per_language );
}

/**
 * Set country mapping per language
 *
 * @param string $lang    Language code.
 * @param string $country Country code.
 */
function wtai_set_country_per_language( $lang = '', $country = '' ) {
	if ( ! $lang || ! $country ) {
		return;
	}

	$language_country_mapping_current = wtai_get_country_per_language();

	$language_country_mapping = array();
	if ( $language_country_mapping_current ) {
		if ( ! is_array( $language_country_mapping_current ) ) {
			$language_country_mapping_current = array();
		}

		$data_updated = false;
		foreach ( $language_country_mapping_current as $data ) {
			if ( is_array( $data ) && isset( $data['lang'] ) ) {
				if ( $lang && $data['lang'] === $lang ) {
					$language_country_mapping[ $lang ] = array(
						'lang'    => $lang,
						'country' => $country,
					);

					$data_updated = true;
				} else {
					$language_country_mapping[ $data['lang'] ] = $data;
				}
			}
		}

		if ( ! $data_updated ) {
			$language_country_mapping[ $lang ] = array(
				'lang'    => $lang,
				'country' => $country,
			);
		}
	} else {
		$language_country_mapping          = array();
		$language_country_mapping[ $lang ] = array(
			'lang'    => $lang,
			'country' => $country,
		);
	}

	$language_country_mapping = array_values( $language_country_mapping );

	update_option( 'wtai_localized_countries', $language_country_mapping );

	return $language_country_mapping;
}

/**
 * Get the localized country code for the current site
 *
 * @param string $language_code Language Code.
 */
function wtai_match_language_locale( $language_code ) {
	$parsed_language_locale = $language_code;

	$country_init = wtai_get_country_per_language( $language_code );

	if ( $country_init ) {
		$found_country = false;
		foreach ( $country_init as $country_lang ) {
			if ( $country_lang['lang'] === $language_code ) {
				$parsed_language_locale = $country_lang['lang'] . '_' . $country_lang['country'];
				$found_country          = true;
			}
		}

		if ( $found_country ) {
			return $parsed_language_locale;
		}
	}

	$parsed_language_locale = $language_code;
	switch ( $language_code ) {
		case 'ca':
			$parsed_language_locale = 'ca_ES';
			break;
		case 'af':
			$parsed_language_locale = 'af_ZA';
			break;
		case 'sq':
			$parsed_language_locale = 'sq_AL';
			break;
		case 'arq':
			$parsed_language_locale = 'arq_DZ';
			break;
		case 'ak':
			$parsed_language_locale = 'ak_GH';
			break;
		case 'am':
			$parsed_language_locale = 'am_ET';
			break;
		case 'ar':
			$parsed_language_locale = 'ar_SA';
			break;
		case 'hy':
			$parsed_language_locale = 'hy_AM';
			break;
		case 'frp':
			$parsed_language_locale = 'frp_FR';
			break;
		case 'as':
			$parsed_language_locale = 'as_IN';
			break;
		case 'ast':
			$parsed_language_locale = 'ast_ES';
			break;
		case 'az':
			$parsed_language_locale = 'az_AZ';
			break;
		case 'bcc':
			$parsed_language_locale = 'bcc_PK';
			break;
		case 'ba':
			$parsed_language_locale = 'ba_RU';
			break;
		case 'eu':
			$parsed_language_locale = 'eu_ES';
			break;
		case 'bel':
			$parsed_language_locale = 'bel_BY';
			break;
		case 'bho':
			$parsed_language_locale = 'bho_IN';
			break;
		case 'brx':
			$parsed_language_locale = 'brx_IN';
			break;
		case 'gax':
			$parsed_language_locale = 'gax_ET';
			break;
		case 'br':
			$parsed_language_locale = 'br_FR';
			break;
		case 'bal':
			$parsed_language_locale = 'bal_ES';
			break;
		case 'ceb':
			$parsed_language_locale = 'ceb_PH';
			break;
		case 'cor':
			$parsed_language_locale = 'cor_GB';
			break;
		case 'co':
			$parsed_language_locale = 'co_FR';
			break;
		case 'hr':
			$parsed_language_locale = 'hr_HR';
			break;
		case 'dv':
			$parsed_language_locale = 'dv_MV';
			break;
		case 'dzo':
			$parsed_language_locale = 'dzo_BT';
			break;
		case 'en-sa':
			$parsed_language_locale = 'en-sa_ZA';
			break;
		case 'et':
			$parsed_language_locale = 'et_EE';
			break;
		case 'ewe':
			$parsed_language_locale = 'ewe_GH';
			break;
		case 'fo':
			$parsed_language_locale = 'fo_FO';
			break;
		case 'fi':
			$parsed_language_locale = 'fi_FI';
			break;
		case 'fon':
			$parsed_language_locale = 'fon_BJ';
			break;
		case 'fy':
			$parsed_language_locale = 'fy_NL';
			break;
		case 'fur':
			$parsed_language_locale = 'fur_IT';
			break;
		case 'fuc':
			$parsed_language_locale = 'fuc_NG';
			break;
		case 'el':
			$parsed_language_locale = 'el_GR';
			break;
		case 'kal':
			$parsed_language_locale = 'kal_GL';
			break;
		case 'gn':
			$parsed_language_locale = 'gn_PY';
			break;
		case 'hat':
			$parsed_language_locale = 'hat_HT';
			break;
		case 'hau':
			$parsed_language_locale = 'hau_NG';
			break;
		case 'haz':
			$parsed_language_locale = 'haz_AF';
			break;
		case 'ibo':
			$parsed_language_locale = 'ibo_NG';
			break;
		case 'ga':
			$parsed_language_locale = 'ga_IE';
			break;
		case 'ja':
			$parsed_language_locale = 'ja_JP';
			break;
		case 'kab':
			$parsed_language_locale = 'kab_DZ';
			break;
		case 'kn':
			$parsed_language_locale = 'kn_IN';
			break;
		case 'kaa':
			$parsed_language_locale = 'kaa_UZ';
			break;
		case 'kk':
			$parsed_language_locale = 'kk_KZ';
			break;
		case 'km':
			$parsed_language_locale = 'km_KH';
			break;
		case 'kin':
			$parsed_language_locale = 'kin_RW';
			break;
		case 'ckb':
			$parsed_language_locale = 'ckb_IQ';
			break;
		case 'kmr':
			$parsed_language_locale = 'kmr_TR';
			break;
		case 'kir':
			$parsed_language_locale = 'kir_KG';
			break;
		case 'lo':
			$parsed_language_locale = 'lo_LA';
			break;
		case 'lv':
			$parsed_language_locale = 'lv_LV';
			break;
		case 'lij':
			$parsed_language_locale = 'lij_IT';
			break;
		case 'li':
			$parsed_language_locale = 'li_NL';
			break;
		case 'lin':
			$parsed_language_locale = 'lin_CG';
			break;
		case 'lmo':
			$parsed_language_locale = 'lmo_IT';
			break;
		case 'dsb':
			$parsed_language_locale = 'dsb_DE';
			break;
		case 'lug':
			$parsed_language_locale = 'lug_UG';
			break;
		case 'mai':
			$parsed_language_locale = 'mai_IN';
			break;
		case 'mlt':
			$parsed_language_locale = 'mlt_MT';
			break;
		case 'mri':
			$parsed_language_locale = 'mri_NZ';
			break;
		case 'mfe':
			$parsed_language_locale = 'mfe_MU';
			break;
		case 'mr':
			$parsed_language_locale = 'mr_IN';
			break;
		case 'xmf':
			$parsed_language_locale = 'xmf_GE';
			break;
		case 'mn':
			$parsed_language_locale = 'mn_MN';
			break;
		case 'ary':
			$parsed_language_locale = 'ary_MA';
			break;
		case 'pcm':
			$parsed_language_locale = 'pcm_NG';
			break;
		case 'oci':
			$parsed_language_locale = 'oci_FR';
			break;
		case 'ory':
			$parsed_language_locale = 'ory_IN';
			break;
		case 'os':
			$parsed_language_locale = 'os_RU';
			break;
		case 'ps':
			$parsed_language_locale = 'ps_AF';
			break;
		case 'rhg':
			$parsed_language_locale = 'rhg_MM';
			break;
		case 'roh':
			$parsed_language_locale = 'roh_CH';
			break;
		case 'rue':
			$parsed_language_locale = 'rue_UA';
			break;
		case 'sah':
			$parsed_language_locale = 'sah_RU';
			break;
		case 'skr':
			$parsed_language_locale = 'skr_PK';
			break;
		case 'srd':
			$parsed_language_locale = 'srd_IT';
			break;
		case 'gd':
			$parsed_language_locale = 'gd_GB';
			break;
		case 'sna':
			$parsed_language_locale = 'sna_ZW';
			break;
		case 'scn':
			$parsed_language_locale = 'scn_IT';
			break;
		case 'szl':
			$parsed_language_locale = 'szl_PL';
			break;
		case 'azb':
			$parsed_language_locale = 'azb_IR';
			break;
		case 'ssw':
			$parsed_language_locale = 'ssw_SZ';
			break;
		case 'sw':
			$parsed_language_locale = 'sw_TZ';
			break;
		case 'gsw':
			$parsed_language_locale = 'gsw_CH';
			break;
		case 'syr':
			$parsed_language_locale = 'syr_SY';
			break;
		case 'tl':
			$parsed_language_locale = 'tl_PH';
			break;
		case 'fil':
			$parsed_language_locale = 'fil_PH';
			break;
		case 'tah':
			$parsed_language_locale = 'tah_PF';
			break;
		case 'tg':
			$parsed_language_locale = 'tg_TJ';
			break;
		case 'tzm':
			$parsed_language_locale = 'tzm_MA';
			break;
		case 'zgh':
			$parsed_language_locale = 'zgh_MA';
			break;
		case 'te':
			$parsed_language_locale = 'te_IN';
			break;
		case 'th':
			$parsed_language_locale = 'th_TH';
			break;
		case 'bo':
			$parsed_language_locale = 'bo_CN';
			break;
		case 'tir':
			$parsed_language_locale = 'tir_ET';
			break;
		case 'tuk':
			$parsed_language_locale = 'tuk_TM';
			break;
		case 'twd':
			$parsed_language_locale = 'twd_NL';
			break;
		case 'uk':
			$parsed_language_locale = 'uk_UA';
			break;
		case 'hsb':
			$parsed_language_locale = 'hsb_DE';
			break;
		case 'ur':
			$parsed_language_locale = 'ur_PK';
			break;
		case 'vec':
			$parsed_language_locale = 'vec_IT';
			break;
		case 'vi':
			$parsed_language_locale = 'vi_VN';
			break;
		case 'wa':
			$parsed_language_locale = 'wa_BE';
			break;
		case 'cy':
			$parsed_language_locale = 'cy_GB';
			break;
		case 'wol':
			$parsed_language_locale = 'wol_SN';
			break;
		case 'xho':
			$parsed_language_locale = 'xho_ZA';
			break;
		case 'yor':
			$parsed_language_locale = 'yor_NG';
			break;
		case 'zul':
			$parsed_language_locale = 'zul_ZA';
			break;
		case 'en':
			$parsed_language_locale = 'en_US';
			break;
	}

	return $parsed_language_locale;
}

/**
 * Check if the current site language is EN.
 */
function wtai_is_current_locale_en() {
	$current_language = apply_filters( 'wtai_language_code', get_locale() );

	$is_en = false;
	if ( $current_language ) {
		$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
		$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

		$locale_array = explode( '-', $current_language );
		$locale_lang  = $locale_array[0];

		if ( 'en' === $locale_lang ) {
			$is_en = true;
		}
	}

	return $is_en;
}

/**
 * Check if the country CTA popup should be hidden or not.
 */
function wtai_is_country_selection_hidden() {
	$default_locale = apply_filters( 'wtai_language_code', get_locale() );

	$default_locale_array     = explode( '_', $default_locale );
	$default_lang             = isset( $default_locale_array[0] ) ? $default_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.
	$default_country          = isset( $default_locale_array[1] ) ? $default_locale_array[1] : '';
	$is_localized_country_set = wtai_is_site_localized_countries_set( $default_lang );

	$is_hidden = false;
	if ( ! $default_country ) {
		$is_hidden = true;

		if ( $is_localized_country_set ) {
			$is_hidden = false;
		}
	}

	$is_hidden = false;

	return $is_hidden;
}

/**
 * Get the site language code (without the country code).
 *
 * @param bool $do_language_mapping Do language mapping.
 * @return string
 */
function wtai_get_language_code( $do_language_mapping = true ) {
	$language_code = apply_filters( 'wtai_language_code', wtai_get_site_language(), $do_language_mapping );
	$language_code = str_replace( '_', '-', $language_code );

	$language_code_array = explode( '-', $language_code );

	// Get the country code if it is not available in locale.
	if ( ! isset( $language_code_array[1] ) && $do_language_mapping ) {
		$language_code = wtai_match_language_locale( $language_code );
		$language_code = str_replace( '_', '-', $language_code );
	}

	$language_code = wtai_handling_for_special_language_code( $language_code );

	return $language_code;
}

/**
 * Get all available languages.
 *
 * @param bool $match_language Match language.
 *
 * @return array Array of language codes.
 */
function wtai_get_available_languages( $match_language = true ) {
	$languages = array();

	$languages = array();
	if ( function_exists( 'pll_the_languages' ) ) {
		// Check if using polylang, if yes get all available languages.
		$language_list = pll_the_languages(
			array(
				'raw'           => 1,
				'hide_if_empty' => 0,
			)
		);

		foreach ( $language_list as $lang_code => $lang_data ) {
			$locale = $lang_data['locale'];

			// Check if locale has no country code.
			if ( false === strpos( $locale, '-' ) ) {
				$countries = wtai_get_country_per_language( $locale );
				if ( $countries ) {
					foreach ( $countries as $country ) {
						$languages[] = $locale . '-' . $country['country'];
					}
				} elseif ( $match_language ) {
						$language_code = wtai_match_language_locale( $locale );
						$language_code = str_replace( '_', '-', $language_code );
						$languages[]   = $language_code;
				} else {
					$languages[] = $locale;
				}
			} else {
				$languages[] = $locale;
			}
		}
	} elseif ( function_exists( 'icl_get_languages' ) ) {
		$language_list = icl_get_languages( 'skip_missing=0' );

		foreach ( $language_list as $language_code => $language_data ) {
			if ( $language_data['default_locale'] ) {
				$locale = $language_data['default_locale'];
				$locale = str_replace( '_', '-', $locale );

				if ( false === strpos( $locale, '-' ) ) {
					$countries = wtai_get_country_per_language( $locale );
					if ( $countries ) {
						foreach ( $countries as $country ) {
							$languages[] = $locale . '-' . $country['country'];
						}
					} elseif ( $match_language ) {
							$language_code = wtai_match_language_locale( $locale );
							$language_code = str_replace( '_', '-', $language_code );
							$languages[]   = $language_code;
					} else {
						$languages[] = $locale;
					}
				} else {
					$languages[] = $locale;
				}
			}
		}

		// Check for hidden languages.
		global $sitepress;

		// Get hidden language codes from WPML settings.
		$hidden_lang_codes = $sitepress->get_setting( 'hidden_languages', array() );

		if ( $hidden_lang_codes ) {
			foreach ( $hidden_lang_codes as $hidden_lang_code ) {
				// Get locale for the language code.
				$locale = $sitepress->get_locale( $hidden_lang_code );
				$locale = str_replace( '_', '-', $locale );

				if ( false === strpos( $locale, '-' ) ) {
					$countries = wtai_get_country_per_language( $locale );
					if ( $countries ) {
						foreach ( $countries as $country ) {
							$country_locale = $locale . '-' . $country['country'];
							if ( ! in_array( $country_locale, $languages, true ) ) {
								$languages[] = $country_locale;
							}
						}
					} else {
						$language_code = wtai_match_language_locale( $locale );
						$language_code = str_replace( '_', '-', $language_code );

						if ( ! in_array( $language_code, $languages, true ) ) {
							$languages[] = $language_code;
						}
					}
				} elseif ( ! in_array( $locale, $languages, true ) ) {
						$languages[] = $locale;
				}
			}
		}
	} else {
		$language_code = wtai_get_language_code();
		if ( $language_code ) {
			$languages[] = $language_code;
		}
	}

	return $languages;
}

/**
 * Get all available languages.
 *
 * @param bool $map_lang_info Map language info.
 * @return array Array of language codes.
 */
function wtai_get_available_language_data( $map_lang_info = true ) {
	$languages = array();

	$languages = array();
	if ( function_exists( 'pll_the_languages' ) ) {
		// Check if using polylang, if yes get all available languages.
		$language_list = pll_the_languages(
			array(
				'raw'           => 1,
				'hide_if_empty' => 0,
			)
		);

		foreach ( $language_list as $lang_code => $lang_data ) {
			$locale = $lang_data['locale'];
			$url    = $lang_data['url'];
			$url    = trailingslashit( $url );

			// Check if locale has no country code.
			if ( false === strpos( $locale, '-' ) ) {
				$countries = wtai_get_country_per_language( $locale );
				if ( $countries ) {
					foreach ( $countries as $country ) {
						$language_code = $locale . '-' . $country['country'];
						$languages[]   = array(
							'language_code'        => $language_code,
							'language_code_source' => $language_code,
							'url'                  => $url,
							'type'                 => 'polylang',
						);
					}
				} elseif ( $map_lang_info ) {
					$language_code = wtai_match_language_locale( $locale );
					$language_code = str_replace( '_', '-', $language_code );

					$languages[] = array(
						'language_code'        => $language_code,
						'language_code_source' => $language_code,
						'url'                  => $url,
						'type'                 => 'polylang',
					);
				}
			} else {
				$languages[] = array(
					'language_code'        => $locale,
					'language_code_source' => $locale,
					'url'                  => $url,
					'type'                 => 'polylang',
				);
			}
		}
	} elseif ( function_exists( 'icl_get_languages' ) ) {
		$language_list = icl_get_languages();

		foreach ( $language_list as $language_code => $language_data ) {
			$language_url = $language_data['url'];
			$language_url = trailingslashit( $language_url );

			if ( $language_data['default_locale'] ) {
				$locale = $language_data['default_locale'];
				$locale = str_replace( '_', '-', $locale );

				$language_code_wpml = $language_data['language_code'];

				if ( false === strpos( $locale, '-' ) ) {
					$countries = wtai_get_country_per_language( $locale );
					if ( $countries ) {
						foreach ( $countries as $country ) {
							$language_code = $locale . '-' . $country['country'];

							$languages[] = array(
								'language_code'        => $language_code,
								'language_code_source' => $language_code_wpml,
								'url'                  => $language_url,
								'type'                 => 'wpml',
							);
						}
					} elseif ( $map_lang_info ) {
						$language_code = wtai_match_language_locale( $locale );
						$language_code = str_replace( '_', '-', $language_code );

						$languages[] = array(
							'language_code'        => $language_code,
							'language_code_source' => $language_code_wpml,
							'url'                  => $language_url,
							'type'                 => 'wpml',
						);
					}
				} else {
					$languages[] = array(
						'language_code'        => $locale,
						'language_code_source' => $language_code_wpml,
						'url'                  => $language_url,
						'type'                 => 'wpml',
					);
				}
			}
		}
	} else {
		$url = site_url();
		// Always add ending slash.
		$url = trailingslashit( $url );

		$language_code = wtai_get_language_code( $map_lang_info );
		if ( $language_code ) {
			$languages[] = array(
				'language_code'        => $language_code,
				'language_code_source' => $language_code,
				'url'                  => $url,
				'type'                 => 'default',
			);
		}
	}

	// Set language and country.
	foreach ( $languages as $language_index => $language ) {
		$language_code = $language['language_code'];

		$language_code = explode( '-', $language_code );

		$lang_init = $language_code[0];
		$country   = $language_code[1];

		if ( function_exists( 'pll_the_languages' ) ) {
			$lang = $lang_init;
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$lang = $language['language_code_source'];
		} else {
			$lang = $lang_init;
		}

		$languages[ $language_index ]['country'] = $country;
		$languages[ $language_index ]['lang']    = $lang;
	}

	return $languages;
}


/**
 * Switch Polylang language.
 *
 * @param string $language Language code.
 * @return bool True if language switched, false otherwise.
 */
function wtai_switch_polylang_language( $language ) {
	// First check if Polylang is active.
	if ( ! defined( 'POLYLANG_VERSION' ) ) {
		return false;
	}

	// Remove the country code from the language code.
	$language       = str_replace( '_', '-', $language );
	$language_array = explode( '-', $language );
	$language       = $language_array[0];

	try {
		// Method 1: Using PLL() function.
		if ( function_exists( 'PLL' ) ) {
			$pll      = PLL();
			$new_lang = $pll->model->get_language( $language );
			if ( $new_lang ) {
				$pll->curlang = $new_lang;
				// Consider additional steps here for user session handling.
				return true;
			}
		}

		// Method 2: Using global instance.
		global $polylang;
		if ( isset( $polylang ) && method_exists( $polylang->model, 'get_language' ) ) {
			$new_lang = $polylang->model->get_language( $language );
			if ( $new_lang ) {
				$polylang->curlang = $new_lang;
				// Similarly here, ensure proper session handling.
				return true;
			}
		}

		// Method 3: Using filter (however, likely not the correct way to switch dynamically).
		if ( function_exists( 'pll_current_language' ) ) {
			add_filter(
				'pll_current_language',
				function () use ( $language ) {
					return $language;
				}
			);
			// This may not have the intended effect of switching language immediately.
			return true;
		}

		return false;
	} catch ( Exception $e ) {
		// Consider logging the exception for better debugging.
		return false;
	}
}

/**
 * Handling for special language code.
 *
 * @param string $language_code Language code.
 */
function wtai_handling_for_special_language_code( $language_code ) {
	$language_code = str_replace( '_', '-', $language_code );

	$language_code = apply_filters( 'wtai_special_handling_for_language_code', $language_code );

	return $language_code;
}

/**
 * Maybe map country code.
 *
 * @param string $language_code Language code.
 */
function wtai_maybe_map_country_code( $language_code ) {

	$language_code       = str_replace( '_', '-', $language_code );
	$language_code_array = explode( '-', $language_code );

	$lang = $language_code_array[0];

	if ( ! isset( $language_code_array[1] ) ) {
		$countries = wtai_get_country_per_language( $lang );
		if ( $countries ) {
			foreach ( $countries as $country ) {
				$language_code = $lang . '-' . $country['country'];
				break;
			}
		}
	}

	$language_code = str_replace( '-', '_', $language_code );

	return $language_code;
}

/**
 * Check if a multilingual plugin is active.
 *
 * @return bool
 */
function wtai_is_multilingual_plugin_active() {
	$is_multilingual_plugin_active = false;
	if ( function_exists( 'pll_the_languages' ) || function_exists( 'icl_get_languages' ) ) {
		$is_multilingual_plugin_active = true;
	}

	return $is_multilingual_plugin_active;
}


/**
 * Get language code from locale in WPML.
 *
 * @param string $locale The locale (e.g., 'en_US', 'fr_FR', 'de_DE').
 * @return string|false Language code (e.g., 'en', 'fr', 'de') or false if not found.
 */
function wtai_get_wpml_language_code_from_locale( $locale ) {
	if ( ! function_exists( 'icl_get_languages' ) ) {
		return false;
	}

	$locale          = str_replace( '-', '_', $locale );
	$original_locale = $locale;

	// Get all active languages.
	$languages = apply_filters( 'wpml_active_languages', null );

	if ( ! is_array( $languages ) ) {
		return false;
	}

	$language_code = '';

	// Search through languages to find matching locale.
	foreach ( $languages as $lang_code => $language_data ) {
		if ( isset( $language_data['default_locale'] ) && $language_data['default_locale'] === $locale ) {
			$language_code = $language_data['language_code'];
			break;
		}
	}

	if ( ! $language_code ) {
		// Lets try to check locale without country code.
		$locale       = str_replace( '-', '_', $locale );
		$locale_array = explode( '_', $locale );
		$locale       = $locale_array[0];
		foreach ( $languages as $lang_code => $language_data ) {
			if ( isset( $language_data['default_locale'] ) && $language_data['default_locale'] === $locale ) {
				$language_code = $language_data['language_code'];
				break;
			}
		}
	}

	// Check in hidden languages.
	if ( ! $language_code && function_exists( 'icl_get_languages' ) && ! function_exists( 'pll_the_languages' ) ) {
		// Check for hidden languages.
		global $sitepress;

		if ( $sitepress ) {
			// Get hidden language codes from WPML settings.
			$hidden_lang_codes = $sitepress->get_setting( 'hidden_languages', array() );

			if ( $hidden_lang_codes ) {
				foreach ( $hidden_lang_codes as $hidden_lang_code ) {
					// Get locale for the language code.
					$hidden_language_locale = $sitepress->get_locale( $hidden_lang_code );

					if ( $hidden_language_locale === $original_locale ) {
						$language_code = $hidden_lang_code;
						break;
					}
				}
			}
		}
	}

	return $language_code;
}

/**
 * Get Polylang language code from locale.
 *
 * @param string $locale The locale (e.g., 'nb_NO', 'en_US', 'fr_FR').
 * @return string|false Language code (e.g., 'nb', 'en', 'fr') or false if not found.
 */
function wtai_get_polylang_language_code_from_locale( $locale ) {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return false;
	}

	$locale = str_replace( '-', '_', $locale );

	// Get all languages with full details.
	$languages = pll_languages_list( array( 'fields' => array() ) );

	if ( ! is_array( $languages ) ) {
		return false;
	}

	$language_code = '';

	// Search through languages to find matching locale.
	foreach ( $languages as $language ) {
		if ( isset( $language->locale ) && $language->locale === $locale ) {
			$language_code = $language->slug;
			break;
		}
	}

	if ( ! $language_code ) {
		// Lets try to check locale without country code.
		$locale       = str_replace( '-', '_', $locale );
		$locale_array = explode( '_', $locale );
		$locale       = $locale_array[0];
		foreach ( $languages as $language ) {
			if ( isset( $language->locale ) && $language->locale === $locale ) {
				$language_code = $language->slug;
				break;
			}
		}
	}

	return $language_code;
}


/**
 * Get language code from locale.
 *
 * @param string $locale The locale (e.g., 'nb_NO', 'en_US', 'fr_FR').
 * @return string|false Language code (e.g., 'nb', 'en', 'fr') or false if not found.
 */
function wtai_get_language_code_from_locale( $locale = '' ) {
	if ( ! $locale ) {
		return '';
	}

	$lang_code = '';
	if ( wtai_is_multilingual_plugin_active() ) {
		if ( function_exists( 'pll_the_languages' ) ) {
			$lang_code = wtai_get_polylang_language_code_from_locale( $locale );
		} elseif ( function_exists( 'icl_get_languages' ) ) {
			$lang_code = wtai_get_wpml_language_code_from_locale( $locale );
		}
	} else {
		$locale = str_replace( '_', '-', $locale );

		$locale_array = explode( '-', $locale );

		$lang_code = $locale_array[0];
	}

	return $lang_code;
}


/**
 * Get current language locale.
 *
 * @return string
 */
function wtai_get_current_language_locale() {
	$locale = '';

	// Check Polylang first.
	if ( function_exists( 'pll_current_language' ) ) {
		$locale = pll_current_language( 'locale' );
		if ( ! $locale ) {
			$locale = pll_default_language( 'locale' );
		}
	} elseif ( function_exists( 'icl_get_languages' ) ) {
		$current_lang = apply_filters( 'wpml_current_language', null );
		if ( $current_lang ) {
			$active_languages = apply_filters( 'wpml_active_languages', null );
			if ( isset( $active_languages[ $current_lang ]['default_locale'] ) ) {
				$locale = $active_languages[ $current_lang ]['default_locale'];
			}
		}
	}

	// Fallback to WordPress default locale.
	if ( ! $locale ) {
		$locale = get_locale();
	}

	return $locale;
}

/**
 * Display country popup.
 *
 * @return bool
 */
function wtai_display_country_popup() {
	$display_country_popup = false;

	$current_locale = wtai_get_current_language_locale();

	$current_locale_array = explode( '_', $current_locale );

	$current_lang    = isset( $current_locale_array[0] ) ? $current_locale_array[0] : 'en'; // Lets get the default language to English if no locale is found.
	$current_country = isset( $current_locale_array[1] ) ? $current_locale_array[1] : '';

	$is_multilingual_plugin_active = wtai_is_multilingual_plugin_active();

	if ( $is_multilingual_plugin_active && '' === $current_country ) {
		$display_country_popup = true;
	}

	return $display_country_popup;
}

/**
 * Get current language code.
 *
 * @return string
 */
function wtai_get_current_language_code() {
	$current_language       = apply_filters( 'wtai_language_code', wtai_get_site_language() );
	$current_language       = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
	$current_language       = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );
	$original_language_code = wtai_get_language_code_from_locale( $current_language );

	return $original_language_code;
}

/**
 * Get current language locale cleaned.
 *
 * @return string
 */
function wtai_get_current_language_locale_cleaned() {
	$current_language = wtai_get_current_language_locale();
	$current_language = str_replace( '_', '-', str_replace( '_formal', '', $current_language ) );
	$current_language = str_replace( '_', '-', str_replace( '_informal', '', $current_language ) );

	return $current_language;
}

/**
 * Get available languages sorted.
 *
 * @return array
 */
function wtai_get_available_languages_sorted() {
	$available_languages = wtai_get_available_languages();
	$current_language    = wtai_get_current_language_locale_cleaned();

	// All languages except the current one.
	$rest = array_values( array_diff( $available_languages, array( $current_language ) ) );

	// Sort the rest alphabetically.
	sort( $rest );

	// Put current language first if it exists in the list.
	if ( in_array( $current_language, $available_languages, true ) ) {
		array_unshift( $rest, $current_language );
	}

	return $rest;
}
