<?php
/**
 * WTA Frontend class.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Frontend class.
 */
class WTAI_Frontend extends WTAI_Init {
	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'aioseo_title', array( $this, 'wtai_preview_product_title' ), PHP_INT_MAX ); // all in one seo.
		add_filter( 'the_content', array( $this, 'wtai_preview_product_description' ), PHP_INT_MAX );
		add_filter( 'woocommerce_product_tabs', array( $this, 'wtai_display_empty_description_tab' ) );
		add_filter( 'woocommerce_short_description', array( $this, 'wtai_preview_product_excerpt' ) );
		add_filter( 'woocommerce_product_get_short_description', array( $this, 'wtai_preview_product_short_description' ), 10, 2 );

		add_filter( 'woocommerce_taxonomy_archive_description_raw', array( $this, 'wtai_preview_product_category_desc' ), 10, 2 );
		add_filter( 'wpseo_title', array( $this, 'wtai_preview_wpseo_metatitle' ) );
		add_filter( 'wpseo_opengraph_title', array( $this, 'wtai_preview_wpseo_metatitle' ) );
		add_filter( 'wpseo_twitter_title', array( $this, 'wtai_preview_wpseo_metatitle' ) );
		add_filter( 'wpseo_metadesc', array( $this, 'wtai_preview_wpseo_metadesc' ) );
		add_filter( 'rank_math/frontend/description', array( $this, 'wtai_preview_wpseo_metadesc' ), PHP_INT_MAX, 2 );
		add_filter( 'wpseo_opengraph_desc', array( $this, 'wtai_preview_wpseo_og_description' ) );
		add_filter( 'wpseo_twitter_description', array( $this, 'wtai_preview_wpseo_og_description' ) );
		add_filter( 'aioseo_title', array( $this, 'wtai_aioseo_filter_title' ) );
		add_filter( 'aioseo_description', array( $this, 'wtai_aioseo_filter_description' ) );
		add_filter( 'aioseo_facebook_tags', array( $this, 'wtai_aioseo_filter_facebook_meta' ) );
		add_filter( 'aioseo_twitter_tags', array( $this, 'wtai_aioseo_filter_twitter_tags' ) );

		/* RANK MATH PLUGIN */
		add_filter( 'rank_math/frontend/title', array( $this, 'wtai_preview_rankmath_og_title' ), 10, 2 );
		add_filter( 'rank_math/frontend/description', array( $this, 'wtai_preview_rankmath_og_desc' ), 10, 2 );
		add_action( 'rank_math/head', array( $this, 'wtai_preview_rank_math_head' ) );
		add_action( 'wp', array( $this, 'wtai_aioseo_filters' ), 9999 );
		add_filter( 'rank_math/frontend/title', array( $this, 'wtai_rankmath_filter_title' ) );
		add_filter( 'rank_math/frontend/description', array( $this, 'wtai_rankmath_filter_description' ) );
		add_filter( 'rank_math/opengraph/facebook/og:description', array( $this, 'wtai_rankmath_filter_facebook_desc' ) );

		add_action( 'admin_head', array( $this, 'wtai_hide_update_messages' ) );

		add_action( 'template_redirect', array( $this, 'wtai_prevent_preview_url_redirects' ) );
		add_action( 'template_redirect', array( $this, 'wtai_redirect_previewlink_if_not_logged_in' ) );

		add_filter( 'the_excerpt', array( $this, 'wtai_preview_product_short_description_excerpt' ), 10, 1 );
		add_filter( 'render_block', array( $this, 'wtai_filter_product_excerpt_block' ), 10, 2 );
		add_filter( 'render_block', array( $this, 'wtai_filter_term_description_block' ), 10, 2 );
	}

	/**
	 * Preview product title.
	 *
	 * @param string $title Product title.
	 */
	public function wtai_preview_product_title( $title ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			if ( is_product() ) {
				$fields = wtai_preview_changes();
			} elseif ( is_product_category() ) {
				$fields = wtai_preview_category_changes();
			}

			if ( isset( $fields['page_title'] ) ) {
				$title = nl2br( $fields['page_title'] );
			}
		}
		return $title;
	}

	/**
	 * Preview product content.
	 *
	 * @param string $content Product content.
	 */
	public function wtai_preview_product_description( $content ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			$fields = wtai_preview_changes();

			if ( isset( $fields['product_description'] ) ) {
				$content = nl2br( $fields['product_description'] );
			}
		}
		return $content;
	}

	/**
	 * Preview product description.
	 *
	 * @param string $content Product description.
	 */
	public function wtai_preview_product_description_tab( $content ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			$fields = wtai_preview_changes();

			if ( isset( $fields['product_description'] ) ) {
				$content = wpautop( $fields['product_description'] );
			}
		}
		echo do_shortcode( $content );
	}

	/**
	 * Filter woocommerce_product_tabs for preview display.
	 *
	 * @param array $tabs Product tabs.
	 */
	public function wtai_display_empty_description_tab( $tabs ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] && isset( $fields['product_description'] ) ) {
			$fields = wtai_preview_changes();

			$tabs['description'] = array(
				'title'    => __( 'Description', 'writetext-ai' ),
				'priority' => 10,
				'callback' => array( $this, 'wtai_preview_product_description_tab' ),
			);
		}
		return $tabs;
	}

	/**
	 * Preview Product short description.
	 *
	 * @param string $excerpt Product short description.
	 */
	public function wtai_preview_product_excerpt( $excerpt ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			$fields = wtai_preview_changes();
			if ( isset( $fields['product_excerpt'] ) ) {
				$excerpt = $fields['product_excerpt'];
			}
		}
		return $excerpt;
	}

	/**
	 * Preview product short description from $product->get_short_description().
	 *
	 * @param string $short_description Product short description.
	 * @param object $product Product object.
	 */
	public function wtai_preview_product_short_description( $short_description, $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			if ( is_wp_error( $product ) || ! $product ) {
				return $short_description;
			}

			$fields = wtai_preview_changes();

			if ( isset( $fields['product_excerpt'] ) ) {
				$short_description = $fields['product_excerpt'];
			}
		}
		return $short_description;
	}

	/**
	 * Preview Category description.
	 *
	 * @param string $description Category description.
	 * @param object $term        Category term.
	 */
	public function wtai_preview_product_category_desc( $description, $term ) {
		if ( ! $term ) {
			$term = get_queried_object();
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			$fields = wtai_preview_category_changes();
			if ( isset( $fields['category_description'] ) ) {
				$description = wpautop( $fields['category_description'] );
			}
		}
		return $description;
	}

	/**
	 * Preview wpseo meta title.
	 *
	 * @param string $title Product title.
	 */
	public function wtai_preview_wpseo_metatitle( $title ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			if ( is_product() ) {
				$fields = wtai_preview_changes();
			} elseif ( is_product_category() ) {
				$fields = wtai_preview_category_changes();
			}

			if ( isset( $fields['page_title'] ) ) {
				$title = wp_strip_all_tags( $fields['page_title'] );
			}
		}
		return $title;
	}

	/**
	 * Preview wpseo meta desc.
	 *
	 * @param string $description Product description.
	 */
	public function wtai_preview_wpseo_metadesc( $description ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			if ( is_product() ) {
				$fields = wtai_preview_changes();
			} elseif ( is_product_category() ) {
				$fields = wtai_preview_category_changes();
			}

			if ( isset( $fields['page_description'] ) ) {
				$description = wp_strip_all_tags( $fields['page_description'] );
			}
		}
		return $description;
	}

	/**
	 * Preview wpseo og desc.
	 *
	 * @param string $description Product description.
	 */
	public function wtai_preview_wpseo_og_description( $description ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			if ( is_product() ) {
				$fields = wtai_preview_changes();
			} elseif ( is_product_category() ) {
				$fields = wtai_preview_category_changes();
			}

			if ( isset( $fields['open_graph'] ) ) {
				$description = wp_strip_all_tags( $fields['open_graph'] );
			}
		}
		return $description;
	}

	/**
	 * Preview rank math OG title.
	 *
	 * @param string $title Product title.
	 */
	public function wtai_preview_rankmath_og_title( $title ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			if ( is_product() ) {
				$fields = wtai_preview_changes();
			} elseif ( is_product_category() ) {
				$fields = wtai_preview_category_changes();
			}

			if ( isset( $fields['page_title'] ) ) {
				$title = wp_strip_all_tags( $fields['page_title'] );
			}
		}
		return $title;
	}

	/**
	 * Preview rank math OG desc.
	 *
	 * @param string $description Product description.
	 */
	public function wtai_preview_rankmath_og_desc( $description ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			if ( is_product() ) {
				$fields = wtai_preview_changes();
			} elseif ( is_product_category() ) {
				$fields = wtai_preview_category_changes();
			}

			if ( isset( $fields['page_description'] ) ) {
				$description = wp_strip_all_tags( $fields['page_description'] );
			}
		}
		return $description;
	}

	/**
	 * Preview rank math header data.
	 */
	public function wtai_preview_rank_math_head() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			remove_all_actions( 'rank_math/opengraph/facebook' );
			remove_all_actions( 'rank_math/opengraph/twitter' );

			if ( is_product() ) {
				$fields = wtai_preview_changes();
			} elseif ( is_product_category() ) {
				$fields = wtai_preview_category_changes();
			}

			$new_meta = '';
			if ( isset( $fields['page_title'] ) ) {
				$title     = wp_strip_all_tags( $fields['page_title'] );
				$new_meta  = '<meta property="og:title" content="' . $title . '">';
				$new_meta .= '<meta property="twitter:title" content="' . $title . '">';
			}
			if ( isset( $fields['page_description'] ) ) {
				$description = wp_strip_all_tags( $fields['page_description'] );
			}
			if ( isset( $fields['open_graph'] ) ) {
				$opengraph_desc = wp_strip_all_tags( $fields['open_graph'] );
				$new_meta      .= '<meta property="og:description" content="' . $opengraph_desc . '">';
				$new_meta      .= '<meta property="twitter:description" content="' . $opengraph_desc . '">';
			}

			echo wp_kses( $new_meta, wtai_kses_allowed_html() ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Preview AIOSEO filters.
	 */
	public function wtai_aioseo_filters() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			add_filter( 'aioseo_description', array( $this, 'wtai_preview_aioseo_meta_description' ) );
			add_filter( 'aioseo_facebook_tags', array( $this, 'wtai_preview_aioseo_facebook_tags' ) );
			add_filter( 'aioseo_twitter_tags', array( $this, 'wtai_preview_aioseo_twitter_tags' ) );
		}
	}

	/**
	 * Preview AIOSEO meta desc.
	 *
	 * @param string $description Product description.
	 */
	public function wtai_preview_aioseo_meta_description( $description ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['page_description'] ) ) {
			$description = wp_strip_all_tags( $fields['page_description'] );
		}
		return $description;
	}

	/**
	 * Preview AIOSEO facebook desc.
	 *
	 * @param string $facebook_meta Product description.
	 */
	public function wtai_preview_aioseo_facebook_tags( $facebook_meta ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['page_title'] ) ) {
			$title                     = wp_strip_all_tags( $fields['page_title'] );
			$facebook_meta['og:title'] = $title;
		}
		if ( isset( $fields['open_graph'] ) ) {
			$opengraph_desc                  = wp_strip_all_tags( $fields['open_graph'] );
			$facebook_meta['og:description'] = $opengraph_desc;
		}
		return $facebook_meta;
	}

	/**
	 * Preview AIOSEO twitter desc.
	 *
	 * @param string $twitter_meta Product description.
	 */
	public function wtai_preview_aioseo_twitter_tags( $twitter_meta ) {
		if ( is_product() ) {
			$fields = wtai_preview_changes();
		} elseif ( is_product_category() ) {
			$fields = wtai_preview_category_changes();
		}

		if ( isset( $fields['page_title'] ) ) {
			$title                         = wp_strip_all_tags( $fields['page_title'] );
			$twitter_meta['twitter:title'] = $title;
		}

		if ( isset( $fields['page_description'] ) ) {
			$description = wp_strip_all_tags( $fields['page_description'] );
		}

		if ( isset( $fields['open_graph'] ) ) {
			$opengraph_desc = wp_strip_all_tags( $fields['open_graph'] );
			if ( $opengraph_desc ) {
				$description = $opengraph_desc;
			}

			$twitter_meta['twitter:description'] = $description;
		}

		return $twitter_meta;
	}

	/**
	 * Hide update notice in writextai page.
	 */
	public function wtai_hide_update_messages() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['page'] ) && ( 'write-text-ai' === $_GET['page'] || 'write-text-ai-settings' === $_GET['page'] || 'write-text-ai-category' === $_GET['page'] ) ) {
			if ( wtai_is_allowed_beta_language() ) {
				remove_all_actions( 'admin_notices' );
			}
		}
	}

	/**
	 * Set seo title for all in one seo.
	 *
	 * @param string $title Title.
	 */
	public function wtai_aioseo_filter_title( $title ) {
		global $post;

		if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
			$post_id     = $post->ID;
			$title_check = get_post_meta( $post_id, '_aioseo_title', true );
			if ( $title_check ) {
				$title = wp_strip_all_tags( $title_check );
			}
		}

		return $title;
	}

	/**
	 * Set seo description and og description for all in one seo.
	 *
	 * @param string $description Description.
	 */
	public function wtai_aioseo_filter_description( $description ) {
		global $post;

		if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
			$post_id           = $post->ID;
			$description_check = get_post_meta( $post_id, '_aioseo_description', true );

			if ( $description_check ) {
				$description = wp_strip_all_tags( $description_check );
			}
		}

		return $description;
	}

	/**
	 * Set seo fb meta for all in one seo.
	 *
	 * @param string $facebook_meta Facebook meta.
	 */
	public function wtai_aioseo_filter_facebook_meta( $facebook_meta ) {
		global $post;

		if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
			$post_id           = $post->ID;
			$description_check = get_post_meta( $post_id, '_aioseo_og_description', true );
			if ( $description_check ) {
				$facebook_meta['og:description'] = wp_strip_all_tags( $description_check );
			}
		}

		return $facebook_meta;
	}

	/**
	 * Set seo twitter meta for all in one seo.
	 *
	 * @param string $twitter_meta Twitter meta.
	 */
	public function wtai_aioseo_filter_twitter_tags( $twitter_meta ) {
		global $post;

		if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
			$post_id           = $post->ID;
			$description_check = get_post_meta( $post_id, '_aioseo_og_description', true );
			if ( $description_check ) {
				$twitter_meta['twitter:description'] = wp_strip_all_tags( $description_check );
			}
		}

		return $twitter_meta;
	}

	/**
	 * Set rank math seo title.
	 *
	 * @param string $title Title.
	 */
	public function wtai_rankmath_filter_title( $title ) {
		global $post;

		if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
			$post_id     = $post->ID;
			$title_check = get_post_meta( $post_id, 'rank_math_title', true );
			if ( $title_check ) {
				$title = wp_strip_all_tags( $title_check );
			}
		}

		return $title;
	}

	/**
	 * Set rank math seo description.
	 *
	 * @param string $description Description.
	 */
	public function wtai_rankmath_filter_description( $description ) {
		global $post;

		if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
			$post_id           = $post->ID;
			$description_check = get_post_meta( $post_id, 'rank_math_description', true );
			if ( $description_check ) {
				$description = wp_strip_all_tags( $description_check );
			}
		}

		return $description;
	}

	/**
	 * Set rank math OG description.
	 *
	 * @param string $description Description.
	 */
	public function wtai_rankmath_filter_facebook_desc( $description ) {
		global $post;

		if ( 'product' === get_post_type( $post ) && ! is_tax( 'product_cat' ) ) {
			$post_id           = $post->ID;
			$description_check = get_post_meta( $post_id, 'rank_math_facebook_description', true );
			if ( $description_check ) {
				$description = wp_strip_all_tags( $description_check );
			}
		}

		return $description;
	}

	/**
	 * Prevent preview URL redirect.
	 */
	public function wtai_prevent_preview_url_redirects() {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( is_preview() && isset( $_GET['wtai-preview'] ) ) {
			add_filter( 'redirect_canonical', '__return_false' );
		}
	}

	/**
	 * Redirect preview if not logged in.
	 */
	public function wtai_redirect_previewlink_if_not_logged_in() {
		// Check if user is not logged in.
		if ( ! is_user_logged_in() ) {
			// Get the current URL.
			$host = '';
			if ( isset( $_SERVER['HTTP_HOST'] ) ) {
				$host = sanitize_url( wp_unslash( $_SERVER['HTTP_HOST'] ) );
			}

			$request_uri = '';
			if ( isset( $_SERVER['REQUEST_URI'] ) ) {
				$request_uri = sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			}

			$current_url = $host . $request_uri;

			// Check if the current URL contains the directory and the parameter.
		// phpcs:ignore WordPress.Security.NonceVerification
			if ( false !== strpos( $current_url, '?wtai-preview' ) && isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
				// Remove the 'wtai-preview' parameter from the URL.
				$redirect_url = remove_query_arg( 'wtai-preview', $current_url );

				// Redirect to the modified URL.
				wp_safe_redirect( $redirect_url );
				exit();
			}
		}
	}

	/**
	 * Preview product short description excerpt.
	 *
	 * @param string $excerpt Excerpt.
	 */
	public function wtai_preview_product_short_description_excerpt( $excerpt ) {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			if ( is_product() ) {
				$fields = wtai_preview_changes();

				if ( isset( $fields['product_excerpt'] ) ) {
					$excerpt = $fields['product_excerpt'];
				}
			}
		}

		return $excerpt;
	}

	/**
	 * Adjust Post Excerpt / product short-description block output on the frontend.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Block array (includes blockName, attrs, innerBlocks, etc.).
	 * @return string
	 */
	public function wtai_filter_product_excerpt_block( $block_content, $block ) {
		if ( empty( $block['blockName'] ) ) {
			return $block_content;
		}

		$allowed = array(
			'core/post-excerpt',
			'woocommerce/product-short-description',
		);

		if ( ! in_array( $block['blockName'], $allowed, true ) ) {
			return $block_content;
		}

		if ( ! is_product() ) {
			return $block_content;
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			$fields = wtai_preview_changes();

			if ( isset( $fields['product_excerpt'] ) ) {
				$block_content = $fields['product_excerpt'];
			}
		}

		return $block_content;
	}

	/**
	 * Adjust core Term Description block output on product category archives (block themes).
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Block array (includes blockName, attrs, innerBlocks, etc.).
	 * @param object $instance      Block instance.
	 * @return string
	 */
	public function wtai_filter_term_description_block( $block_content, $block, $instance = null ) {
		if ( empty( $block['blockName'] ) || 'core/term-description' !== $block['blockName'] ) {
			return $block_content;
		}

		if ( ! is_product_category() ) {
			return $block_content;
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai-preview'] ) && 'true' === $_GET['wtai-preview'] ) {
			$fields = wtai_preview_category_changes();

			if ( isset( $fields['category_description'] ) ) {
				$attrs   = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
				$classes = array();

				if ( ! empty( $attrs['textAlign'] ) ) {
					$classes[] = 'has-text-align-' . $attrs['textAlign'];
				}

				if ( isset( $attrs['style']['elements']['link']['color']['text'] ) ) {
					$classes[] = 'has-link-color';
				}

				$previous                           = WP_Block_Supports::$block_to_render;
				WP_Block_Supports::$block_to_render = $block;
				$wrapper_attributes                 = get_block_wrapper_attributes(
					array( 'class' => trim( implode( ' ', $classes ) ) )
				);

				WP_Block_Supports::$block_to_render = $previous;

				$description   = $fields['category_description'];
				$block_content = sprintf( '<div %s>%s</div>', $wrapper_attributes, $description );
			}
		}

		return $block_content;
	}
}

new WTAI_Frontend();
