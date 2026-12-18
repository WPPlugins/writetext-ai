<?php
/**
 * Authenticated WooCommerce llms.txt route and storefront bindings.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-wtai-llms-publication.php';
require_once __DIR__ . '/class-wtai-llms-catalog.php';
require_once __DIR__ . '/class-wtai-llms-rankings.php';

/**
 * Resolve and serve scoped WooCommerce llms.txt inputs.
 */
class WTAI_Llms {
	/**
	 * Get the actual default language source code from the active multilingual provider.
	 *
	 * @return string
	 */
	public static function default_source() {
		if ( function_exists( 'pll_default_language' ) ) {
			return (string) pll_default_language();
		}
		return function_exists( 'icl_get_languages' ) ? (string) apply_filters( 'wpml_default_language', null ) : '';
	}

	/**
	 * Resolve the storefront archive locale for the normal category export.
	 *
	 * @param string $source Provider language code already validated by category sync.
	 * @return WTAI_Llms_Catalog
	 */
	public static function category_catalog( $source ) {
		$provider = self::locale_provider();
		$home     = self::parse_home( get_option( 'home' ) );
		$locale   = null;
		if ( $home && ! in_array( $source, self::hidden_languages( $provider ), true ) ) {
			$languages  = 'polylang' === $provider ? self::polylang_languages() : array();
			$locale     = self::parse_home( self::localized_home( $home['url'], $provider, $source, $languages[ $source ] ?? null ) );
			$is_default = self::default_source() === $source;
			if ( ! $locale && $is_default ) {
				$locale = $home;
			} elseif ( ! $is_default && ( $locale['url'] ?? '' ) === $home['url'] ) {
				$locale = null;
			}
		}
		return new WTAI_Llms_Catalog(
			array(
				'localeUrl' => $locale['url'] ?? '',
				'provider'  => $provider,
				'source'    => $source,
			)
		);
	}

	/**
	 * Resolve the public locale bindings from WordPress configuration and supported providers.
	 *
	 * @param array  $sources Canonical REST locale to provider source language map.
	 * @param string $default_locale Canonical default REST locale.
	 * @return array
	 */
	public static function bindings( $sources, $default_locale ) {
		$home     = self::parse_home( get_option( 'home' ) );
		$provider = self::locale_provider();
		$root     = self::primary_document_root( $home );
		$results  = array();
		$hidden   = self::hidden_languages( $provider );
		$pll      = 'polylang' === $provider ? self::polylang_languages() : array();

		foreach ( $sources as $language => $source ) {
			$locale_url   = '';
			$locale       = null;
			$location     = null;
			$locale_root  = null;
			$name         = $language;
			$is_default   = $default_locale === $language;
			$is_ambiguous = '' === $source && $provider;

			if ( $home && ! $is_ambiguous && ! in_array( $source, $hidden, true ) ) {
				if ( 'polylang' === $provider && isset( $pll[ $source ] ) ) {
					$name = $pll[ $source ]->name ?? $language;
				} elseif ( 'wpml' === $provider ) {
					$wpml_name = apply_filters( 'wpml_translated_language_name', '', $source, $source );
					$name      = $wpml_name ? $wpml_name : $language;
				}
				$locale = self::parse_home( self::localized_home( $home['url'], $provider, $source, $pll[ $source ] ?? null ) );

				if ( $is_default ) {
					$location    = $home;
					$locale_root = $root;
					$locale_url  = $locale['url'] ?? $home['url'];
				} elseif ( $locale && $locale['origin'] === $home['origin'] && self::is_language_path( $home['relative'], $locale['relative'], $source ) ) {
					$location    = $locale;
					$locale_root = $root;
					$locale_url  = $locale['url'];
				} elseif ( $locale && $locale['origin'] !== $home['origin'] && '' === $locale['relative'] ) {
					$location    = $locale;
					$locale_root = self::independent_document_root( $locale['origin'], $root );
					$locale_url  = $locale['url'];
				}
			}

			if ( $location && ! $is_default && is_multisite() ) {
				$matched = get_sites(
					array(
						'network_id' => get_current_network_id(),
						'domain'     => (string) wp_parse_url( $location['origin'], PHP_URL_HOST ),
						'path'       => '/' . $location['relative'],
						'number'     => 1,
						'fields'     => 'ids',
					)
				);
				if ( $matched && get_current_blog_id() !== (int) $matched[0] ) {
					$locale_root = null;
				}
			}

			$route          = false;
			$can_generate   = null;
			$links_routable = true;
			if ( is_multisite() && $home && ! $is_ambiguous && ! in_array( $source, $hidden, true ) ) {
				$legacy_location = $location;
				$location        = self::multisite_location( $home, $locale, $is_default );
				$can_generate    = true;
				$links_routable  = $location || ! $locale || $locale['url'] === $home['url'];
				$locale_url      = $locale['url'] ?? $home['url'];
				// Keep established physical files at their existing destination.
				$route = (bool) $location;
				if ( $route && $locale_root && $legacy_location && $location['url'] === $legacy_location['url'] ) {
					$physical = $locale_root . '/' . $location['relative'] . WTAI_Llms_Publication::FILENAME;
					$route    = ! file_exists( $physical ) && ! is_link( $physical );
				}
			} elseif ( $location && ! $is_default && $locale_root && $location['origin'] === $home['origin'] ) {
				// Creating a real language directory can hide the virtual WPML or Polylang homepage.
				$route = WTAI_Llms_Publication::can_route( $locale_root, $location['relative'] );
			}

			$results[ $language ] = array(
				'language'      => $language,
				'name'          => $name,
				'publicUrl'     => $location ? trailingslashit( $location['url'] ) . WTAI_Llms_Publication::FILENAME : null,
				'publishable'   => (bool) ( $location && ( $route || $locale_root ) ),
				'canGenerate'   => $can_generate,
				'routed'        => $route,
				'linksRoutable' => $links_routable,
				'localeUrl'     => $locale_url,
				'provider'      => $provider,
				'source'        => $source,
				'root'          => $locale_root,
				'relative'      => $location['relative'] ?? '',
			);
		}

		// Two locale URLs can map to the same file (multiple domains on one document root, or
		// aliased paths). Only an unambiguous physical destination is safe for replacement.
		$seen = array();
		$urls = array();
		foreach ( $results as $language => $entry ) {
			if ( ! $entry['publishable'] ) {
				continue;
			}
			if ( is_multisite() && isset( $urls[ $entry['publicUrl'] ] ) ) {
				$results[ $urls[ $entry['publicUrl'] ] ]['publishable'] = false;
				$results[ $language ]['publishable']                    = false;
			}
			$urls[ $entry['publicUrl'] ] = $language;
			$key                         = $entry['routed'] ? $entry['publicUrl'] : $entry['root'] . '/' . $entry['relative'] . WTAI_Llms_Publication::FILENAME;
			if ( isset( $seen[ $key ] ) ) {
				$first = $seen[ $key ];
				if ( $entry['routed'] || $default_locale !== $first ) {
					$results[ $first ]['publishable'] = false;
				}
				if ( $entry['routed'] || $default_locale !== $language ) {
					$results[ $language ]['publishable'] = false;
				}
			}
			$seen[ $key ] = $language;
		}
		return $results;
	}

	/**
	 * Handle optional read groups without requesting any order data for the default read.
	 *
	 * @param WP_REST_Request $request WordPress REST request.
	 * @param string          $store_id Scoped connector store ID.
	 * @param string          $default_locale Default canonical locale.
	 * @param array           $binding Selected trusted locale binding.
	 * @param array           $bindings All trusted locale bindings.
	 * @param callable        $markets Build markets for the selected store and locale.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function read( $request, $store_id, $default_locale, $binding, $bindings, $markets ) {
		$include = $request->get_param( 'include' ) ?? '';
		$limit   = $request->get_param( 'topProductLimit' ) ?? 10;
		if ( ! is_string( $include ) || strlen( $include ) > 130 || ( ! is_int( $limit ) && ( ! is_string( $limit ) || ! ctype_digit( $limit ) ) ) ||
			(int) $limit < 1 || (int) $limit > 50 ) {
			return WTAI_Llms_Publication::error( 'invalid_request', 400 );
		}
		$limit  = (int) $limit;
		$groups = '' === $include ? array() : array_map( 'trim', explode( ',', $include ) );
		$known  = array( 'markets', 'catalog', 'brands', 'guides', 'policies', 'rankings', 'categoryRankings', 'productRankings', 'publication', 'publicationContent' );
		if ( array_diff( $groups, $known ) ) {
			return WTAI_Llms_Publication::error( 'invalid_request', 400 );
		}
		$groups = array_fill_keys( $groups, true );
		if ( ! $binding['linksRoutable'] ) {
			$groups = array_intersect_key( $groups, array_flip( array( 'markets', 'publication', 'publicationContent' ) ) );
		}
		if ( $groups && empty( $binding['localeUrl'] ) ) {
			return WTAI_Llms_Publication::error( 'unsupported_locale', 400 );
		}

		$publication = null;
		if ( isset( $groups['publication'] ) || isset( $groups['publicationContent'] ) ) {
			if ( ! $binding['publishable'] ) {
				return WTAI_Llms_Publication::error( 'unsupported_locale', 400 );
			}
			$publication = WTAI_Llms_Publication::inspect( $binding, isset( $groups['publicationContent'] ) );
			if ( is_wp_error( $publication ) ) {
				return $publication;
			}
		}

		$catalog = new WTAI_Llms_Catalog( $binding );
		$storage = WTAI_Llms_Rankings::storage();

		$switch   = null;
		$polylang = null;
		$old      = null;
		if ( ! empty( $binding['localeUrl'] ) && 'polylang' === $binding['provider'] && function_exists( 'PLL' ) ) {
			$polylang = PLL();
			$old      = $polylang->curlang ?? null;
			wtai_switch_polylang_language( $binding['source'] );
		} elseif ( ! empty( $binding['localeUrl'] ) && 'wpml' === $binding['provider'] && class_exists( 'WPML_Temporary_Switch_Language' ) ) {
			global $sitepress;
			$switch = new WPML_Temporary_Switch_Language( $sitepress, $binding['source'] );
		}
		try {
			$has_locale           = $binding['linksRoutable'] && ! empty( $binding['localeUrl'] );
			$brands               = $has_locale ? $catalog->brands( isset( $groups['brands'] ) ? 15 : 2 ) : array();
			$guides               = $has_locale ? $catalog->guides( isset( $groups['guides'] ) ? 30 : 1 ) : array();
			$ranking_availability = $storage ? null : false;
			$result               = array(
				'store'        => array(
					'id'              => $store_id,
					'name'            => get_bloginfo( 'name' ),
					'description'     => wp_html_excerpt( get_bloginfo( 'description' ), 600 ),
					'language'        => $binding['language'],
					'defaultLanguage' => $default_locale,
					'linksRoutable'   => $binding['linksRoutable'],
					'publicUrl'       => $binding['publicUrl'] ?? ( $binding['canGenerate'] ? trailingslashit( $binding['localeUrl'] ) . WTAI_Llms_Publication::FILENAME : null ),
					'languages'       => array_values(
						array_map(
							static function ( $entry ) {
								return array_intersect_key( $entry, array_flip( array( 'language', 'name', 'publicUrl', 'publishable', 'canGenerate' ) ) );
							},
							$bindings
						)
					),
				),
				'capabilities' => array(
					'publishMode'            => 'direct',
					'canPublish'             => $binding['publishable'],
					'storeScopedPublication' => is_multisite() || $binding['routed'],
					'revenueRanking'         => $storage ? 'available' : 'unavailable',
					'splitRankings'          => true,
				),
				'availability' => array(
					'brands'     => count( $brands ) >= 2,
					'guides'     => (bool) $guides,
					'last90Days' => $ranking_availability,
					'allTime'    => $ranking_availability,
				),
			);
			if ( isset( $groups['markets'] ) ) {
				$result['markets'] = $markets( $catalog );
			}
			if ( isset( $groups['brands'] ) ) {
				$result['brands'] = count( $brands ) >= 2 ? $brands : array();
			}
			if ( isset( $groups['guides'] ) ) {
				$result['guides'] = $guides;
			}
			if ( isset( $groups['policies'] ) ) {
				$result += $catalog->policies();
			}
			$category_rankings = isset( $groups['rankings'] ) || isset( $groups['categoryRankings'] );
			$product_rankings  = isset( $groups['rankings'] ) || isset( $groups['productRankings'] );
			$ranked_facts      = array();
			if ( $category_rankings || $product_rankings ) {
				list( $result['rankings'], $ranked_facts ) = WTAI_Llms_Rankings::get( $catalog, $storage, $limit, $category_rankings, $product_rankings );
				$result['availability']['last90Days']      = 'complete' === $result['rankings']['last90Days']['status'];
				if ( isset( $result['rankings']['allTime'] ) ) {
					$result['availability']['allTime'] = 'complete' === $result['rankings']['allTime']['status'];
				}
			}
			if ( isset( $groups['catalog'] ) ) {
				$result['catalog'] = array( 'products' => array_values( $ranked_facts + $catalog->products( $limit ) ) );
			}
			if ( $category_rankings && $result['availability']['last90Days'] ) {
				$categories = $catalog->categories( $result['rankings']['last90Days']['categories'] );
				if ( is_wp_error( $categories ) ) {
					return $categories;
				}
				$result['catalog']['categories'] = $categories;
			}
			if ( null !== $publication ) {
				$result['publication'] = $publication;
			}
			return new WP_REST_Response( $result, 200 );
		} finally {
			if ( $switch ) {
				$switch->restore_lang();
			}
			if ( $polylang ) {
				$polylang->curlang = $old;
			}
		}
	}

	/**
	 * Use the configured language base on this site and verify its Multisite owner.
	 *
	 * @param array      $home Site homepage.
	 * @param array|null $locale Configured language homepage.
	 * @param bool       $is_default Whether this is the default language.
	 * @return array|null
	 */
	private static function multisite_location( $home, $locale, $is_default ) {
		$location = $locale ?? ( $is_default ? $home : null );
		if ( ! $location || ( ! $is_default && $location['url'] === $home['url'] ) ) {
			return null;
		}
		$host = wp_parse_url( $location['origin'], PHP_URL_HOST );
		$site = get_site_by_path( $host, '/' . $location['relative'] . WTAI_Llms_Publication::FILENAME );
		return $site && get_current_blog_id() === (int) $site->blog_id ? $location : null;
	}

	/**
	 * Identify the active multilingual provider for storefront URLs.
	 *
	 * @return string
	 */
	private static function locale_provider() {
		return function_exists( 'pll_default_language' ) ? 'polylang' : ( function_exists( 'icl_get_languages' ) ? 'wpml' : '' );
	}

	/**
	 * Read the source language codes that WPML hides from the storefront.
	 *
	 * @param string $provider Selected multilingual provider.
	 * @return array
	 */
	private static function hidden_languages( $provider ) {
		global $sitepress;
		return 'wpml' === $provider && is_object( $sitepress ) && method_exists( $sitepress, 'get_setting' )
			? (array) $sitepress->get_setting( 'hidden_languages', array() ) : array();
	}

	/**
	 * Index Polylang storefront language settings by their stable source slug.
	 *
	 * @return array
	 */
	private static function polylang_languages() {
		$languages = array();
		foreach ( (array) pll_languages_list( array( 'fields' => array() ) ) as $language ) {
			if ( isset( $language->slug ) ) {
				$languages[ $language->slug ] = $language;
			}
		}
		return $languages;
	}

	/**
	 * Read a provider's trustworthy locale base without following links.
	 *
	 * @param string      $home Base WordPress storefront URL.
	 * @param string      $provider Multilingual provider, or empty.
	 * @param string      $source Provider language code.
	 * @param object|null $polylang_language Matching language configuration.
	 * @return string
	 */
	private static function localized_home( $home, $provider, $source, $polylang_language ) {
		if ( 'polylang' === $provider && $polylang_language ) {
			// The language object exposes its storefront base even when a front page has a custom slug.
			$url = method_exists( $polylang_language, 'get_home_url' ) ? $polylang_language->get_home_url() : '';
			return $url ? $url : pll_home_url( $source );
		}
		if ( 'wpml' === $provider ) {
			return apply_filters( 'wpml_permalink', trailingslashit( $home ), $source );
		}
		return $home;
	}

	/**
	 * Convert a trusted provider homepage into a canonical HTTPS origin and path.
	 *
	 * @param mixed $url Homepage from trusted configuration.
	 * @return array|null
	 */
	private static function parse_home( $url ) {
		$parts = is_string( $url ) ? wp_parse_url( $url ) : false;
		if ( ! $parts || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) ||
			empty( $parts['host'] ) || ! preg_match( '/\A[A-Za-z0-9][A-Za-z0-9.-]*\z/', $parts['host'] ) ||
			array_intersect( array( 'query', 'fragment', 'user', 'pass' ), array_keys( $parts ) ) ||
			( isset( $parts['port'] ) && 443 !== $parts['port'] ) ) {
			return null;
		}

		$path = trim( $parts['path'] ?? '', '/' );
		if ( '' !== $path && ! preg_match( '~\A[A-Za-z0-9][A-Za-z0-9_-]*(?:/[A-Za-z0-9][A-Za-z0-9_-]*)*\z~', $path ) ) {
			return null;
		}
		$origin   = 'https://' . strtolower( $parts['host'] );
		$relative = '' === $path ? '' : $path . '/';
		return array(
			'origin'   => $origin,
			'url'      => $origin . '/' . $relative,
			'relative' => $relative,
		);
	}

	/**
	 * Verify that the alternate locale has its own exact directory.
	 *
	 * @param string $base Trusted default homepage path relative to its host.
	 * @param string $locale Candidate locale path.
	 * @param string $source Provider language slug.
	 * @return bool
	 */
	private static function is_language_path( $base, $locale, $source ) {
		return '' !== $source && $locale === $base . $source . '/';
	}

	/**
	 * Establish where the configured WordPress site URL maps on the filesystem.
	 *
	 * @param array|null $home Trusted public homepage.
	 * @return string|null
	 */
	private static function primary_document_root( $home ) {
		if ( ! $home ) {
			return null;
		}
		$blog_main = is_multisite() ? get_main_site_id() : null;
		$site      = self::parse_home( $blog_main ? get_blog_option( $blog_main, 'siteurl' ) : get_option( 'siteurl' ) );
		$installed = realpath( ABSPATH );
		if ( ! $site || $site['origin'] !== $home['origin'] ||
			( is_multisite() && is_subdomain_install() && get_current_blog_id() !== (int) $blog_main ) ) {
			return self::independent_document_root( $home['origin'], $installed );
		}
		if ( ! $installed ) {
			return null;
		}
		$site_path = rtrim( $site['relative'], '/' );
		$suffix    = '' === $site_path ? '' : '/' . $site_path;
		if ( $suffix && substr( $installed, -strlen( $suffix ) ) !== $suffix ) {
			return null;
		}
		$root = $suffix ? substr( $installed, 0, -strlen( $suffix ) ) : $installed;
		// Check the real webserver document root if the SAPI supplies it.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Local server configuration, verified against the installation root.
		$server_root = isset( $_SERVER['DOCUMENT_ROOT'] ) && '' !== $_SERVER['DOCUMENT_ROOT'] ? realpath( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : $root;
		return $root && $root === $server_root ? $root : null;
	}

	/**
	 * Different hostnames need separately configured document roots. Multilingual URL settings
	 * alone do not tell WordPress how the webserver maps files for those hosts.
	 *
	 * @param string      $origin Trusted alternative origin.
	 * @param string|null $primary_root Primary installation document root.
	 * @return string|null
	 */
	private static function independent_document_root( $origin, $primary_root ) {
		$root = apply_filters( 'wtai_llms_independent_document_root', null, $origin );
		if ( ! $primary_root || ! is_string( $root ) || '' === $root || realpath( $root ) !== $root || ! is_dir( $root ) ||
			$root === $primary_root || 0 === strpos( $root . '/', $primary_root . '/' ) || 0 === strpos( $primary_root . '/', $root . '/' ) ) {
			return null;
		}
		return $root;
	}
}
