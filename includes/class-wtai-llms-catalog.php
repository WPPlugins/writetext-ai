<?php
/**
 * Storefront facts for llms.txt generation.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read store facts and eligible storefront links for one locale.
 */
class WTAI_Llms_Catalog {
	/**
	 * Trusted locale binding.
	 *
	 * @var array
	 */
	private $binding;

	/**
	 * Memoized IDs for pages excluded from the guide section.
	 *
	 * @var array|null
	 */
	private $excluded_page_ids;

	/**
	 * Store the trusted binding used for each candidate.
	 *
	 * @param array $binding Trusted store language binding.
	 */
	public function __construct( $binding ) {
		$this->binding = $binding;
	}

	/**
	 * Combine store info shipping destinations with the enabled currencies.
	 *
	 * @param string[] $shipping_countries Normalized shipping country codes from store info.
	 * @param array    $currency_map       Existing provider-supplied country/currency map.
	 * @return array
	 */
	public function markets( $shipping_countries, $currency_map ) {
		global $woocommerce_wpml;
		$currencies = array_merge( array( (string) get_option( 'woocommerce_currency' ) ), array_values( $currency_map ) );
		if ( isset( $woocommerce_wpml->multi_currency ) && method_exists( $woocommerce_wpml->multi_currency, 'get_currency_codes' ) ) {
			$currencies = array_merge( $currencies, $woocommerce_wpml->multi_currency->get_currency_codes() );
		}
		return array(
			'shippingCountries' => $shipping_countries,
			'currencies'        => $this->iso_codes( $currencies, 3 ),
		);
	}

	/**
	 * Read recent editorial content independently of synced product data.
	 *
	 * @param int $limit Candidate count.
	 * @return array
	 */
	public function guides( $limit ) {
		$guide_page_ids = array_filter( array_map( 'absint', (array) apply_filters( 'wtai_llms_guide_page_ids', array() ) ) );
		$items          = $this->posts(
			array(
				'post_type'    => 'post',
				'post__not_in' => $this->excluded_pages(),
			),
			$limit,
			false
		);
		foreach ( $guide_page_ids as $source_id ) {
			$id   = $this->localized_id( $source_id, 'page' );
			$item = $id ? $this->article( $id ) : null;
			if ( $item && ! in_array( $id, $this->excluded_pages(), true ) ) {
				$items[ $id ] = $item;
			}
		}
		usort(
			$items,
			static function ( $left, $right ) {
				$by_date = strcmp( $right['publishedAt'], $left['publishedAt'] );
				return 0 !== $by_date ? $by_date : ( (int) $right['id'] <=> (int) $left['id'] );
			}
		);
		return array_slice( $items, 0, $limit );
	}

	/**
	 * Verify indexability for the canonical URL already exported by category sync.
	 *
	 * @param WP_Term $term WooCommerce category.
	 * @param string  $url Existing category permalink.
	 * @return bool
	 */
	public function category_is_eligible( $term, $url ) {
		$taxonomy = get_taxonomy( 'product_cat' );
		return $term instanceof WP_Term && 'product_cat' === $term->taxonomy &&
			$taxonomy && $taxonomy->publicly_queryable && get_option( 'blog_public' ) &&
			'yes' !== get_option( 'woocommerce_coming_soon' ) && '' !== $this->canonical_url( $url ) &&
			$this->term_is_localized( $term ) && ! $this->is_excluded_by_seo( $term, 'product_cat', $url );
	}

	/**
	 * Read ranked public category archives from the active storefront.
	 *
	 * @param array $ranking Category IDs and recent net revenue in minor units.
	 * @return array|WP_Error
	 */
	public function categories( $ranking ) {
		if ( ! get_option( 'blog_public' ) || 'yes' === get_option( 'woocommerce_coming_soon' ) ) {
			return array();
		}
		$args = array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'number'     => WTAI_Llms_Rankings::MAX_CATEGORY_ROWS + 1,
		);
		if ( 'polylang' === $this->binding['provider'] ) {
			$args['lang'] = $this->binding['source'];
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || count( $terms ) > WTAI_Llms_Rankings::MAX_CATEGORY_ROWS ) {
			return WTAI_Llms_Publication::error( 'category_catalog_unavailable', 503 );
		}

		$revenue = array_column( $ranking, 'netRevenueMinor', 'id' );
		usort(
			$terms,
			static function ( $left, $right ) use ( $revenue ) {
				$amount = ( $revenue[ $right->term_id ] ?? 0 ) <=> ( $revenue[ $left->term_id ] ?? 0 );
				return $amount ? $amount : strcmp( (string) $left->term_id, (string) $right->term_id );
			}
		);

		$categories = array();
		$urls       = array();
		foreach ( $terms as $term ) {
			if ( 'uncategorized' === $term->slug || 0 === strcasecmp( $term->name, 'Uncategorized' ) ) {
				continue;
			}
			$url   = $this->canonical_url( get_term_link( $term ) );
			$title = $this->plain_text( $term->name, 200 );
			if ( ! $title || ! $this->category_is_eligible( $term, $url ) || isset( $urls[ $url ] ) ) {
				continue;
			}

			$members = $this->posts(
				array(
					'post_type' => 'product',
					'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Check current category membership, including descendants.
						array(
							'taxonomy'         => 'product_cat',
							'field'            => 'term_id',
							'terms'            => array( $term->term_id ),
							'include_children' => true,
						),
					),
				),
				1,
				true,
				10,
				fn( $id ) => $this->catalog_product( get_post( $id ) )
			);
			if ( ! $members ) {
				continue;
			}

			$urls[ $url ] = true;
			$categories[] = array(
				'id'          => (string) $term->term_id,
				'title'       => $title,
				'url'         => $url,
				'description' => $this->plain_text( $term->description, 600 ),
			);
			if ( count( $categories ) >= 10 ) {
				break;
			}
		}
		return $categories;
	}

	/**
	 * Read indexable, canonical brand archives provided by WooCommerce Brands.
	 *
	 * @param int $limit Candidate count.
	 * @return array
	 */
	public function brands( $limit ) {
		$taxonomy = get_taxonomy( 'product_brand' );
		if ( ! $taxonomy || ! $taxonomy->publicly_queryable || ! get_option( 'blog_public' ) || 'yes' === get_option( 'woocommerce_coming_soon' ) ) {
			return array();
		}
		// Shared WPML brands have no per-term language. Their URLs must still match the selected locale.
		$shared = 'wpml' === $this->binding['provider'] && false === apply_filters( 'wpml_is_translated_taxonomy', null, 'product_brand' );
		$brands = array();
		$args   = array(
			'taxonomy'   => 'product_brand',
			'hide_empty' => true,
			'orderby'    => 'term_id',
			'number'     => 50,
		);
		if ( 'polylang' === $this->binding['provider'] ) {
			$args['lang'] = $this->binding['source'];
		}
		for ( $offset = 0; $offset < 500; $offset += 50 ) {
			$args['offset'] = $offset;
			$terms          = get_terms( $args );
			if ( is_wp_error( $terms ) || ! $terms ) {
				break;
			}
			foreach ( $terms as $term ) {
				$link = get_term_link( $term );
				$url  = $this->canonical_url( $link );
				// REST requests can return the default-language archive for a shared term.
				if ( $shared && ! $url && $this->canonical_url( $link, false ) ) {
					$url = $this->canonical_url( apply_filters( 'wpml_permalink', $link, $this->binding['source'] ) );
				}
				if ( ! $url || ( $shared && trailingslashit( $url ) === $this->binding['localeUrl'] ) ||
					( ! $shared && ! $this->term_is_localized( $term ) ) || $this->is_excluded_by_seo( $term, 'product_brand', $url ) ) {
					continue;
				}
				$brands[] = array(
					'id'          => (string) $term->term_id,
					'title'       => $this->plain_text( $term->name, 200 ),
					'url'         => $url,
					'description' => $this->plain_text( $term->description, 600 ),
				);
				if ( count( $brands ) >= $limit ) {
					break;
				}
			}
			if ( count( $terms ) < 50 ) {
				break;
			}
		}
		return $brands;
	}

	/**
	 * Read eligible assignments and candidates for the missing help topics.
	 *
	 * @return array
	 */
	public function policies() {
		$policies          = array();
		$assigned_urls     = array();
		$transactional_ids = $this->transactional_page_ids();
		foreach ( $this->policy_page_ids() as $type => $source_id ) {
			$source_id = (int) $source_id;
			if ( $source_id <= 0 || in_array( $source_id, $transactional_ids, true ) ) {
				continue;
			}

			$id   = $this->localized_id( $source_id, 'page' );
			$page = $id > 0 && ! in_array( $id, $transactional_ids, true ) ? get_post( $id ) : null;
			if ( ! $page || 'page' !== $page->post_type ) {
				continue;
			}

			$url = $this->canonical_url( get_permalink( $page ) );
			if ( $url ) {
				$assigned_urls[] = rtrim( $url, '/' );
			}

			$item = $this->article( $id );
			if ( $item ) {
				unset( $item['publishedAt'] );
				$item['type']      = $type;
				$policies[ $type ] = $item;
			}
		}

		$result     = array( 'policies' => array_values( $policies ) );
		$signals    = array_diff_key( $this->policy_candidate_signals(), $policies );
		$candidates = $this->policy_candidates( $signals, $assigned_urls );
		if ( $candidates ) {
			$result['policyCandidates'] = $candidates;
		}
		return $result;
	}

	/**
	 * Find bounded public pages by familiar slugs first and recent titles second.
	 *
	 * @param array $signals Normalized search phrases by missing help type.
	 * @param array $assigned_urls Canonical URLs already covered by configured IDs.
	 * @return array
	 */
	private function policy_candidates( $signals, $assigned_urls ) {
		if ( ! $signals ) {
			return array();
		}

		$excluded_ids = $this->excluded_pages();
		$query        = array(
			'post_type'    => 'page',
			'post__not_in' => $excluded_ids,
		);
		$slugs        = array_values( array_unique( array_merge( ...array_values( $signals ) ) ) );
		$pages        = $this->posts( $query + array( 'post_name__in' => $slugs ), 30, false, 1 )
			+ $this->posts( $query, 60, false, 2 );
		$by_type      = array_fill_keys( array_keys( $signals ), array() );

		foreach ( $pages as $page ) {
			$url = rtrim( $page['url'], '/' );
			if ( '' === $page['title'] || in_array( (int) $page['id'], $excluded_ids, true ) || in_array( $url, $assigned_urls, true ) ) {
				continue;
			}

			$slug  = basename( (string) wp_parse_url( $url, PHP_URL_PATH ) );
			$title = sanitize_title( $page['title'] );
			// Match complete slug words, so "contact" does not match "contactless".
			foreach ( $signals as $type => $phrases ) {
				if ( count( $by_type[ $type ] ) >= 5 || isset( $by_type[ $type ][ $url ] ) ) {
					continue;
				}
				foreach ( $phrases as $phrase ) {
					if ( false === strpos( '-' . $slug . '-', '-' . $phrase . '-' ) &&
						false === strpos( '-' . $title . '-', '-' . $phrase . '-' ) ) {
						continue;
					}

					$item                = $page;
					$item['type']        = $type;
					$item['description'] = wp_html_excerpt( $item['description'], 300 );
					unset( $item['publishedAt'] );
					$by_type[ $type ][ $url ] = $item;
					break;
				}
			}
		}

		return array_merge( ...array_map( 'array_values', array_values( $by_type ) ) );
	}

	/**
	 * Collect title and slug signals for common help pages in the selected language.
	 *
	 * @return array
	 */
	private function policy_candidate_signals() {
		$language  = strtolower( explode( '-', $this->binding['language'], 2 )[0] );
		$common    = array(
			'shipping' => array( 'shipping', 'delivery', 'shipping policy', 'shipping information', 'shipping and delivery', 'shipping and returns', 'delivery policy', 'delivery information' ),
			'faq'      => array( 'faq', 'faqs', 'frequently asked questions' ),
			'contact'  => array( 'contact', 'contact us', 'get in touch' ),
		);
		$localized = array(
			'da' => array( array( 'forsendelse' ), 'ofte stillede spørgsmål', 'kontakt' ),
			'de' => array( array( 'Versand', 'Lieferung' ), 'Häufig gestellte Fragen', 'Kontakt' ),
			'es' => array( array( 'envíos', 'entrega' ), 'preguntas frecuentes', 'contacto' ),
			'fr' => array( array( 'livraison', 'expédition' ), 'questions fréquentes', 'nous contacter' ),
			'it' => array( array( 'spedizione', 'consegna' ), 'domande frequenti', 'contatti' ),
			'ja' => array( array( '配送' ), 'よくある質問', 'お問い合わせ' ),
			'nl' => array( array( 'verzending', 'levering' ), 'veelgestelde vragen', 'contact opnemen' ),
			'pt' => array( array( 'envio', 'entrega' ), 'perguntas frequentes', 'fale conosco' ),
			'sv' => array( array( 'frakt', 'leverans' ), 'vanliga frågor', 'kontakta oss' ),
		);
		if ( isset( $localized[ $language ] ) ) {
			list( $shipping, $faq, $contact ) = $localized[ $language ];
			$common['shipping']               = array_merge( $common['shipping'], $shipping );
			$common['faq'][]                  = $faq;
			$common['contact'][]              = $contact;
		}
		return array_map(
			static function ( $phrases ) {
				return array_values( array_unique( array_filter( array_map( 'sanitize_title', $phrases ) ) ) );
			},
			$common
		);
	}

	/**
	 * Fetch one candidate with all public storefront checks applied.
	 *
	 * @param int $id WooCommerce product ID.
	 * @return array|null
	 */
	public function product( $id ) {
		$post    = get_post( $id );
		$product = $this->catalog_product( $post );
		if ( ! $product ) {
			return null;
		}
		$url = $this->canonical_url( get_permalink( $post ) );
		if ( ! $url || $this->is_excluded_by_seo( $post, $post->post_type, $url ) ) {
			return null;
		}
		$description = $product->get_short_description();
		return array(
			'id'                 => (string) $id,
			'title'              => $this->plain_text( $product->get_name(), 200 ),
			'url'                => $url,
			'description'        => $this->plain_text( $description ? $description : $product->get_description(), 600 ),
			'published'          => true,
			'visible'            => true,
			'inStock'            => true,
			'publiclyAccessible' => true,
		);
	}

	/**
	 * Return a published, visible and in-stock product in the selected language.
	 *
	 * @param WP_Post|null $post Candidate product post.
	 * @return WC_Product|null
	 */
	private function catalog_product( $post ) {
		if ( ! $post || 'product' !== $post->post_type || ! $this->post_is_public( $post ) || 'yes' === get_option( 'woocommerce_coming_soon' ) ) {
			return null;
		}
		$product = wc_get_product( $post->ID );
		return $product && 'instock' === $product->get_stock_status() &&
			in_array( $product->get_catalog_visibility(), array( 'visible', 'catalog' ), true ) ? $product : null;
	}

	/**
	 * Read bounded product candidates from the active catalog.
	 *
	 * @param int $limit Candidate count.
	 * @return array
	 */
	public function products( $limit ) {
		return $this->posts( array( 'post_type' => 'product' ), $limit, true );
	}

	/**
	 * Translate an ID using the provider's exact locale. Never use fallback content.
	 *
	 * @param int    $id Source post ID.
	 * @param string $type Post type.
	 * @return int
	 */
	public function localized_id( $id, $type ) {
		if ( ! $id ) {
			return 0;
		}
		if ( 'polylang' === $this->binding['provider'] ) {
			return (int) pll_get_post( $id, $this->binding['source'] );
		}
		if ( 'wpml' === $this->binding['provider'] ) {
			return (int) apply_filters( 'wpml_object_id', $id, $type, false, $this->binding['source'] );
		}
		return $id;
	}

	/**
	 * Collect public results in small, bounded query pages.
	 *
	 * @param array         $args WP_Query arguments.
	 * @param int           $limit Candidate count.
	 * @param bool          $products Whether querying products.
	 * @param int           $max_pages Upper limit on query pages.
	 * @param callable|null $read_item Optional candidate reader.
	 * @return array
	 */
	private function posts( $args, $limit, $products, $max_pages = 10, $read_item = null ) {
		if ( ! get_option( 'blog_public' ) ) {
			return array();
		}
		$args += array(
			'post_status'         => 'publish',
			'has_password'        => false,
			'fields'              => 'ids',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'orderby'             => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'posts_per_page'      => min( 50, max( 10, $limit ) ),
		);
		if ( 'polylang' === $this->binding['provider'] ) {
			$args['lang'] = $this->binding['source'];
		}
		if ( $products ) {
			$visibility_terms = wc_get_product_visibility_term_ids();
			$excluded         = array_filter( array( $visibility_terms['outofstock'] ?? 0, $visibility_terms['exclude-from-catalog'] ?? 0 ) );
			if ( $excluded ) {
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- WooCommerce indexes these catalog visibility terms.
				$args['tax_query'][] = array(
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => $excluded,
					'operator' => 'NOT IN',
				);
			}
		}
		$items = array();
		for ( $page = 1; $page <= $max_pages; ++$page ) {
			$args['paged'] = $page;
			$query         = new WP_Query( $args );
			foreach ( $query->posts as $id ) {
				$item = $read_item ? $read_item( $id ) : ( $products ? $this->product( $id ) : $this->article( $id ) );
				if ( $item ) {
					$items[ $id ] = $item;
				}
				if ( count( $items ) >= $limit ) {
					return $items;
				}
			}
			if ( count( $query->posts ) < $args['posts_per_page'] ) {
				break;
			}
		}
		return $items;
	}

	/**
	 * Build link facts for an eligible public article or page.
	 *
	 * @param int $id WordPress post or page ID.
	 * @return array|null
	 */
	private function article( $id ) {
		$post = get_post( $id );
		if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ||
			in_array( $post->post_name, array( '404', 'search' ), true ) || ! $this->post_is_public( $post ) ) {
			return null;
		}
		$url = $this->canonical_url( get_permalink( $post ) );
		if ( ! $url || $this->is_excluded_by_seo( $post, $post->post_type, $url ) ) {
			return null;
		}
		return array(
			'id'          => (string) $id,
			'title'       => $this->plain_text( $post->post_title, 200 ),
			'url'         => $url,
			'description' => $this->plain_text( $post->post_excerpt ? $post->post_excerpt : $post->post_content, 600 ),
			'publishedAt' => get_post_time( 'Y-m-d\TH:i:s\Z', true, $post ),
		);
	}

	/**
	 * Verify post visibility and ownership of the selected locale.
	 *
	 * @param WP_Post $post WordPress post.
	 * @return bool
	 */
	private function post_is_public( $post ) {
		if ( ! get_option( 'blog_public' ) || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			return false;
		}
		if ( 'yes' === get_option( 'woocommerce_coming_soon' ) && 'yes' !== get_option( 'woocommerce_store_pages_only' ) ) {
			return false;
		}
		if ( 'polylang' === $this->binding['provider'] && pll_get_post_language( $post->ID ) !== $this->binding['source'] ) {
			return false;
		}
		if ( 'wpml' === $this->binding['provider'] ) {
			$details = apply_filters( 'wpml_post_language_details', null, $post->ID );
			if ( ( $details['language_code'] ?? null ) !== $this->binding['source'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Verify that the term belongs to the selected locale.
	 *
	 * @param WP_Term $term Product brand term.
	 * @return bool
	 */
	private function term_is_localized( $term ) {
		if ( 'polylang' === $this->binding['provider'] ) {
			return pll_get_term_language( $term->term_id ) === $this->binding['source'];
		}
		if ( 'wpml' === $this->binding['provider'] ) {
			$code = apply_filters(
				'wpml_element_language_code',
				null,
				array(
					'element_id'   => $term->term_taxonomy_id,
					'element_type' => 'tax_' . $term->taxonomy,
				)
			);
			return $code === $this->binding['source'];
		}
		return true;
	}

	/**
	 * Honor indexing and canonical metadata from the supported SEO providers.
	 *
	 * @param WP_Post|WP_Term $entity Public entity.
	 * @param string          $type Post type or taxonomy.
	 * @param string          $url Candidate canonical URL.
	 * @return bool
	 */
	private function is_excluded_by_seo( $entity, $type, $url ) {
		$is_term  = $entity instanceof WP_Term;
		$id       = $is_term ? $entity->term_id : $entity->ID;
		$metadata = $is_term ? 'get_term_meta' : 'get_post_meta';

		if ( class_exists( 'WPSEO_Options' ) ) {
			$meta      = $is_term && class_exists( 'WPSEO_Taxonomy_Meta' ) ? WPSEO_Taxonomy_Meta::get_term_meta( $id, $type ) : array();
			$robots    = $is_term ? ( $meta['wpseo_noindex'] ?? '' ) : $metadata( $id, '_yoast_wpseo_meta-robots-noindex', true );
			$setting   = ( $is_term ? 'noindex-tax-' : 'noindex-' ) . $type;
			$canonical = $is_term ? ( $meta['wpseo_canonical'] ?? '' ) : $metadata( $id, '_yoast_wpseo_canonical', true );
			if ( in_array( (string) $robots, array( '1', 'noindex' ), true ) ||
				( ! in_array( (string) $robots, array( '2', 'index' ), true ) && WPSEO_Options::get( $setting, false ) ) ||
				$this->canonical_is_different( $canonical, $url ) ) {
				return true;
			}
		}
		if ( class_exists( '\RankMath\Helper' ) ) {
			$robots = $metadata( $id, 'rank_math_robots', true );
			if ( ! $robots ) {
				$key    = 'titles.' . ( $is_term ? 'tax_' : 'pt_' ) . $type;
				$robots = \RankMath\Helper::get_settings( $key . '_custom_robots' )
					? \RankMath\Helper::get_settings( $key . '_robots' ) : \RankMath\Helper::get_settings( 'titles.robots_global' );
			}
			if ( in_array( 'noindex', (array) $robots, true ) || $this->canonical_is_different( $metadata( $id, 'rank_math_canonical_url', true ), $url ) ) {
				return true;
			}
		}
		if ( function_exists( 'aioseo' ) ) {
			$seo = aioseo();
			if ( isset( $seo->meta->metaData ) ) {
				$meta = $seo->meta->metaData->getMetaData( $entity );
				if ( ! empty( $meta->robots_noindex ) || $this->canonical_is_different( $meta->canonical_url ?? '', $url ) ) {
					return true;
				}
			}
			$options = $seo->options->searchAppearance->{ $is_term ? 'taxonomies' : 'postTypes' };
			if ( isset( $options->$type->show ) && ! $options->$type->show ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Exclude links that a supported SEO provider canonicalizes to another URL.
	 *
	 * @param mixed  $override SEO provider's explicit canonical URL, if present.
	 * @param string $url Candidate public URL.
	 * @return bool
	 */
	private function canonical_is_different( $override, $url ) {
		return is_string( $override ) && '' !== $override && rtrim( $override, '/' ) !== rtrim( $url, '/' );
	}

	/**
	 * Keep only absolute HTTPS permalinks on the trusted storefront and locale prefix.
	 *
	 * @param mixed $url            Candidate URL.
	 * @param bool  $require_locale Check the locale prefix. Only skip before asking WPML to localize a link.
	 * @return string
	 */
	private function canonical_url( $url, $require_locale = true ) {
		if ( ! is_string( $url ) || ! $this->binding['localeUrl'] ) {
			return '';
		}
		$parts = wp_parse_url( $url );
		$base  = wp_parse_url( $this->binding['localeUrl'] );
		if ( ! $parts || 'https' !== ( $parts['scheme'] ?? '' ) ||
			strtolower( $parts['host'] ?? '' ) !== strtolower( $base['host'] ?? '' ) ||
			( $parts['port'] ?? 443 ) !== ( $base['port'] ?? 443 ) ||
			array_intersect( array( 'query', 'fragment', 'user', 'pass' ), array_keys( $parts ) ) ) {
			return '';
		}
		$path   = $parts['path'] ?? '/';
		$prefix = trailingslashit( $base['path'] ?? '/' );
		if ( ( $require_locale && 0 !== strpos( trailingslashit( $path ), $prefix ) ) ||
			preg_match( '~(?:^|/)(?:\.{1,2}|cart|checkout|order-pay|order-received|my-account|search)(?:/|$)~i', $path ) ||
			preg_match( '~(?:%2f|%5c|%2e|%00|\\\\)~i', $path ) ) {
			return '';
		}
		return $url;
	}

	/**
	 * Resolve merchant-assigned policy pages.
	 *
	 * @return array
	 */
	private function policy_page_ids() {
		$ids = apply_filters(
			'wtai_llms_policy_page_ids',
			array(
				'shipping' => 0,
				'returns'  => (int) get_option( 'woocommerce_refund_returns_page_id' ),
				'privacy'  => (int) get_option( 'wp_page_for_privacy_policy' ),
				'terms'    => wc_get_page_id( 'terms' ),
				'faq'      => 0,
				'contact'  => 0,
			)
		);
		return array_filter( array_intersect_key( (array) $ids, array_flip( array( 'shipping', 'returns', 'privacy', 'terms', 'faq', 'contact' ) ) ) );
	}

	/**
	 * Resolve original, effective, and localized cart, checkout, and account page IDs.
	 *
	 * @return array
	 */
	private function transactional_page_ids() {
		$source_ids = array();
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
			$source_ids[] = (int) get_option( 'woocommerce_' . $page . '_page_id' );
			$source_ids[] = wc_get_page_id( $page );
		}
		return $this->page_ids_with_translations( $source_ids );
	}

	/**
	 * Resolve configured IDs and their exact-locale translations for exclusion.
	 *
	 * @param array $source_ids Configured WordPress page IDs.
	 * @return array
	 */
	private function page_ids_with_translations( $source_ids ) {
		$ids = array();
		foreach ( array_unique( array_map( 'intval', $source_ids ) ) as $id ) {
			if ( $id > 0 ) {
				$ids[]     = $id;
				$localized = $this->localized_id( $id, 'page' );
				if ( $localized > 0 && $localized !== $id ) {
					$ids[] = $localized;
				}
			}
		}
		return $ids;
	}

	/**
	 * Exclude transactional and configured policy pages from editorial and candidate discovery.
	 *
	 * @return array
	 */
	private function excluded_pages() {
		if ( null === $this->excluded_page_ids ) {
			$this->excluded_page_ids = array_merge(
				$this->transactional_page_ids(),
				$this->page_ids_with_translations( $this->policy_page_ids() )
			);
		}
		return $this->excluded_page_ids;
	}

	/**
	 * Bound plain source text sent for description generation.
	 *
	 * @param mixed $value Source text.
	 * @param int   $limit Unicode character limit.
	 * @return string
	 */
	private function plain_text( $value, $limit ) {
		$plain = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $value ), true ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$plain = preg_replace( '/\s+/u', ' ', trim( $plain ) ) ?? '';
		return wp_html_excerpt( $plain, $limit );
	}

	/**
	 * Normalize the country and currency code lists returned by providers.
	 *
	 * @param array $values Source country or currency codes.
	 * @param int   $length Required code length.
	 * @return array
	 */
	private function iso_codes( $values, $length ) {
		$pattern = '/\A[A-Z]{' . $length . '}\z/';
		$values  = array_values( array_unique( preg_grep( $pattern, array_filter( $values, 'is_string' ) ) ) );
		sort( $values );
		return $values;
	}
}
