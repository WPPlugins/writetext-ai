<?php
/**
 * Product keywords class for WTAI
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product keyword class.
 */
class WTAI_Product_Keyword extends WTAI_Init {

	/**
	 * Construct.
	 */
	public function __construct() {
		$this->define_vars();
		$this->init_hooks();
	}

	/**
	 * Define vars.
	 */
	public function define_vars() {
	}

	/**
	 * Init hooks.
	 */
	public function init_hooks() {
		add_filter( 'wtai_keyword_density', array( $this, 'get_keyword_density' ), 10, 5 );

		// Keyword metas.
		add_filter( 'wtai_keyword_values', array( $this, 'get_keyword_values' ), 10, 4 );
		add_filter( 'wtai_page_title_semantic_keyword', array( $this, 'get_page_title_sematic_keyword_value' ), 10, 2 );
		add_filter( 'wtai_keywordanalysis_location', array( $this, 'get_keywordanalysis_location' ), 10 );

		add_action( 'wp_ajax_wtai_keyword_text', array( $this, 'process_keyword_text_callback' ) );
		add_action( 'wp_ajax_wtai_keyword_ideas', array( $this, 'get_keyword_ideas_callback' ) );

		add_action( 'wp_ajax_wtai_generate_product_title_semantic_keyword', array( $this, 'get_product_title_semantic_keyword_callback' ) );
		add_action( 'wp_ajax_wtai_select_semantic_keyword', array( $this, 'set_semantic_keyword_callback' ) );

		add_filter( 'wtai_keyword_match_found', array( $this, 'get_keyword_match_found' ), 10, 5 );
		add_filter( 'wtai_keyword_total_word', array( $this, 'get_keyword_total_word' ), 10, 5 );
	}

	/**
	 * Get keyword density.
	 *
	 * @param int    $density     Keyword density.
	 * @param int    $product_id  Product ID.
	 * @param string $type        Type.
	 * @param array  $data_fields Data fields.
	 * @param array  $fields      Fields.
	 * @return int
	 */
	public function get_keyword_density( $density, $product_id, $type = '', $data_fields = array(), $fields = array() ) {
		$keyword_matches = array();
		$match_found     = 0;
		$total_word      = 0;
		foreach ( array( 'input', 'ideas' ) as $list ) {
			$keywords = apply_filters( 'wtai_keyword_values', array(), $product_id, $list );
			if ( ! empty( $keywords ) ) {
				foreach ( $keywords as $keyword ) {
					if ( 'keyword' === $type ) {
						$keyword_matches[] = $keyword['name'];
					} elseif ( isset( $keyword['semantic'] ) && ! empty( $keyword['semantic'] ) ) {
						foreach ( $keyword['semantic'] as $keyword_sematic ) {
							if ( $keyword_sematic['active'] ) {
								$keyword_matches[] = $keyword_sematic['name'];
							}
						}
					}
				}
			}
		}

		if ( ! empty( $keyword_matches ) ) {
			if ( empty( $data_fields ) ) {
				if ( empty( $fields ) ) {
					$fields = apply_filters( 'wtai_fields', array() );
					$fields = array_keys( $fields );
				}
				$results = apply_filters( 'wtai_generate_product_text', array(), $product_id, array( 'fields' => $fields ) );
				foreach ( $results[ $product_id ] as $field_key => $field_value ) {
					$field_value = reset( $field_value );
					if ( $field_value['value'] ) {
						$data_fields[ $field_key ] = $field_value['value'];
					}
				}
			}

			if ( ! empty( $data_fields ) ) {
				foreach ( $data_fields as $data_field => $data_value ) {
					$total_word += count( explode( ' ', $data_value ) );
					foreach ( $keyword_matches as $keyword_match ) {
						$match_found += preg_match( '/' . $keyword_match . '/i', $data_value );
					}
				}
			}
		}

		$density = ( ! $match_found && ! $total_word ) ? 0 : ( $match_found / $total_word ) * 100;
		if ( strpos( $density, '.' ) !== false ) {
			$density = number_format( $density, 2, '.', '' );
		}

		return $density;
	}

	/**
	 * Process keyword text callback.
	 */
	public function process_keyword_text_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access               = 0;
			$keyword_input_values = array();
			$keyword_ideas_values = array();
			if ( wtai_current_user_can( 'writeai_keywords' ) ) {
				$product_id = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$type       = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$value      = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				switch ( $type ) {
					case 'add':
					case 'remove':
						$meta_type = 'wtai_keyword';
						break;
					case 'add_ideas':
					case 'remove_ideas':
							$meta_type = 'wtai_keyword_ideas';
						break;
				}

				if ( 'wtai_keyword_ideas' === $meta_type ) {
					$attributes = get_post_meta( $product_id, $meta_type, true );

					if ( ! is_array( $attributes ) ) {
						$attributes = array();
					}

					switch ( $type ) {
						case 'add':
						case 'add_ideas':
							$attributes[] = $value;
							break;
						case 'remove':
						case 'remove_ideas':
							foreach ( $attributes as $attr_key => $attribute ) {
								if ( $attribute === $value ) {
									unset( $attributes[ $attr_key ] );
								}
							}
							break;
					}

					update_post_meta( $product_id, $meta_type, $attributes );
				} elseif ( 'wtai_keyword' === $meta_type ) {
					$existing_keywords = isset( $_POST['existing_keywords'] ) ? explode( '|', sanitize_text_field( wp_unslash( $_POST['existing_keywords'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

					$keywords = array();

					if ( $existing_keywords ) {
						foreach ( $existing_keywords as $keyword ) {
							if ( $keyword ) {
								$keywords[] = $keyword;
							}
						}
					}

					$clearalltext = 0;

					if ( 'add' === $type ) {
						// Newly added keyword.
						if ( $value ) {
							$keywords[] = $value;
						}
					} elseif ( 'remove' === $type ) {
						foreach ( $keywords as $keyword_id => $keyword ) {
							if ( $keyword === $value ) {
								unset( $keywords[ $keyword_id ] );
							}
						}
					}

					if ( count( $keywords ) <= 0 ) {
						$clearalltext = 1;
					}

					// Call api to save keywords.
					$results = $this->get_keyword_semantics( $product_id, $keywords, $clearalltext );
				}

				$keyword_input_values = apply_filters( 'wtai_keyword_values', array(), $product_id, 'input' );
				$keyword_ideas_values = apply_filters( 'wtai_keyword_values', array(), $product_id, 'ideas' );

				$access = 1;
			}

			echo wp_json_encode(
				array(
					'access' => $access,
					'result' => array(
						'keyword_input' => $keyword_input_values,
						'keyword_ideas' => $keyword_ideas_values,
					),

				)
			);

			exit;
		}
	}

	/**
	 * Get keyword ideas callback.
	 */
	public function get_keyword_ideas_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		if ( $is_ajax ) {
			$access                   = 0;
			$result_location          = 0;
			$error                    = '';
			$refresh                  = false;
			$keyword_ideas_values     = array();
			$keyword_statistic_values = array();
			if ( wtai_current_user_can( 'writeai_keywords' ) ) {
				$product_id = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

				$keyword    = isset( $_POST['keywords'] ) ? explode( '|', sanitize_text_field( wp_unslash( $_POST['keywords'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$refresh    = ( isset( $_POST['refresh'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['refresh'] ) ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification
				$nogenerate = ( isset( $_POST['nogenerate'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['nogenerate'] ) ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification

				$volume_filter     = isset( $_POST['volumeFilter'] ) ? sanitize_text_field( wp_unslash( $_POST['volumeFilter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$volume_sort       = isset( $_POST['volumeSort'] ) ? sanitize_text_field( wp_unslash( $_POST['volumeSort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$difficulty_filter = isset( $_POST['difficultyFilter'] ) ? explode( '|', sanitize_text_field( wp_unslash( $_POST['difficultyFilter'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$difficulty_sort   = isset( $_POST['difficultySort'] ) ? sanitize_text_field( wp_unslash( $_POST['difficultySort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$keywords_sort     = isset( $_POST['keywordsSort'] ) ? sanitize_text_field( wp_unslash( $_POST['keywordsSort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$sorting_filter    = isset( $_POST['sorting'] ) ? explode( ':', sanitize_text_field( wp_unslash( $_POST['sorting'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				$page_no           = isset( $_POST['pageNo'] ) ? sanitize_text_field( wp_unslash( $_POST['pageNo'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
				$language_code     = isset( $_POST['language_code'] ) ? sanitize_text_field( wp_unslash( $_POST['language_code'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

				// Update filter and sorting selection global.
				update_post_meta( $product_id, 'wtai_keyword_ideas_volume_filter', $volume_filter );
				update_post_meta( $product_id, 'wtai_keyword_ideas_difficulty_filter', $difficulty_filter );
				update_post_meta( $product_id, 'wtai_keyword_ideas_sorting', $sorting_filter );

				if ( is_array( $keyword ) && ! empty( $keyword ) ) {
					$fields = array(
						'keyword'       => $keyword,
						'location_code' => $language_code,
						'refresh'       => $refresh,
						'nogenerate'    => $nogenerate,
					);

					if ( $volume_filter ) {
						if ( '0-10000' === $volume_filter ) {
							$fields['filterBySearchVolumeMinimum'] = 0;
							$fields['filterBySearchVolumeMaximum'] = 10000;
						} elseif ( '10001-50000' === $volume_filter ) {
							$fields['filterBySearchVolumeMinimum'] = 10001;
							$fields['filterBySearchVolumeMaximum'] = 50000;
						} elseif ( '50001' === $volume_filter ) {
							$fields['filterBySearchVolumeMinimum'] = 50001;
						}
					}

					if ( $difficulty_filter ) {
						$difficulty_filter_parsed = array();
						foreach ( $difficulty_filter as $difficulty ) {
							if ( 'all' !== $difficulty ) {
								$difficulty_filter_parsed[] = $difficulty;
							}
						}

						if ( $difficulty_filter_parsed ) {
							$fields['filterByCompetition'] = $difficulty_filter_parsed;
						}
					}

					$sorting_array = array();
					$has_sorting   = false;
					if ( $sorting_filter ) {
						if ( isset( $sorting_filter[0] ) && '' !== $sorting_filter[0] && 'keyword' !== $sorting_filter[0] ) {
							$sorting_bool = ( 'asc' === $sorting_filter[1] ) ? true : false;

							$sorting_array[] = array(
								'field'     => $sorting_filter[0],
								'ascending' => $sorting_bool,
							);

							$has_sorting = true;
						}
					}

					if ( $sorting_array ) {
						$fields['sorting'] = $sorting_array;
					}

					$fields['page'] = $page_no;

					$api_result = apply_filters( 'wtai_generate_keywordanalysis_ideas', array(), $product_id, $fields );

					$result_count   = 0;
					$posts_per_page = 25;
					$total_pages    = 0;
					$stale          = 0;

					if ( isset( $api_result['error'] ) ) {
						$error = $api_result['error'];
					} elseif ( isset( $api_result['result'] ) ) {
						if ( is_array( $api_result['result'] ) && ! empty( $api_result['result'] ) ) {
							$keyword = array_map( 'strtolower', $keyword );
							foreach ( $api_result['result'] as $result ) {
								$keyword_ideas_values[] = array(
									'active'     => 0,
									'name'       => $result['keyword'],
									'search_vol' => $result['search_volume'],
									'diffuculty' => $result['competition'],
									'type'       => 'ideas',
								);
							}
						}

						if ( is_array( $api_result['keywords'] ) && ! empty( $api_result['keywords'] ) ) {
							foreach ( $api_result['keywords'] as $result ) {
								$keyword_statistic_values[] = array(
									'active'     => 0,
									'name'       => $result['keyword'],
									'search_vol' => $result['search_volume'],
									'diffuculty' => $result['competition'],
									'type'       => 'ideas',
								);
							}
						}

						$result_count    = $api_result['result_count'];
						$stale           = true === $api_result['stale'] ? 1 : 0;
						$total_pages     = ceil( $result_count / $posts_per_page );
						$result_location = $api_result['raw_result']['api_result']['location_code'];

						if ( $result_location && $result_location !== $language_code ) {
							update_post_meta( $product_id, 'wtai_keyword_location_code', $result_location );
						}
					}
				} else {
					$error = __( 'Estimated time remaining', 'writetextai' );
				}

				$access = 1;
			}

			$referrer = wp_get_referer();

			$account_credit_details = wtai_get_account_credit_details( true );
			$is_premium             = $account_credit_details['is_premium'];
			$available_credit_count = $credit_account_details['available_credits'];

			$is_premium             = $is_premium ? '1' : '0';
			$available_credit_label = wtai_get_available_credit_label( $available_credit_count );

			$output = array(
				'access'                 => $access,
				'error'                  => $error,
				'available_credit_label' => $available_credit_label,
				'result'                 => array(
					'keyword_ideas'            => $keyword_ideas_values,
					'keyword_statistic_values' => $keyword_statistic_values,
					'result_count'             => $result_count,
					'total_pages'              => $total_pages,
					'stale'                    => $stale,
					'result_location'          => $result_location,
					'is_premium'               => $is_premium,
				),
			);

			$debug = true;
			if ( false !== strpos( $referrer, '1902debug=1' ) || true === $debug ) {
				$output['raw_result'] = $api_result['raw_result'];
			}

			echo wp_json_encode( $output );
			exit;
		}
	}

	/**
	 * Get keyword values
	 *
	 * @param array  $values Array of values.
	 * @param int    $product_id Product ID.
	 * @param string $type Type of keyword.
	 * @param bool   $skip_first_record Skip first record.
	 *
	 * @return array
	 */
	public function get_keyword_values( $values = array(), $product_id = 0, $type = '', $skip_first_record = true ) {
		$metas        = array(
			'wtai_keyword',
			'wtai_keyword_ideas',
		);
		$meta_key_ref = '';
		if ( 'input' === $type ) {
			$meta_key_ref = 'wtai_keyword';
		} elseif ( 'ideas' === $type ) {
			$meta_key_ref = 'wtai_keyword_ideas';
		}

		foreach ( $metas as $meta_key ) {
			if ( $meta_key_ref && $meta_key !== $meta_key_ref ) {
				continue;
			}

			if ( 'wtai_keyword' === $meta_key_ref ) {
				$disallowed_keywords = wtai_get_not_allowed_keywords();

				// Get semantic.
				$keyword_semantics = $this->get_keyword_semantics( $product_id, array() );

				$values = array();
				if ( $keyword_semantics ) {
					$keyword_semantics_texts    = $keyword_semantics['texts'];
					$keyword_semantics_selected = $keyword_semantics['selected'];

					$i        = 0;
					$keywords = array();
					foreach ( $keyword_semantics_texts as $semantic ) {
						$semantic_text   = stripslashes( $semantic['text'] );
						$semantic_values = $semantic['values'];

						if ( in_array( $semantic_text, $disallowed_keywords, true ) ) {
							continue;
						}

						// phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedIf
						if ( 0 === $i && $skip_first_record ) {
							// Do nothing, this is the product name.
						} else {
							$values[ $i ] = array(
								'active'     => '_writetextai_keyword' === $meta_key_ref ? 0 : rand( 0, 1 ), // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_rand
								'name'       => $semantic_text,
								'search_vol' => '-',
								'diffuculty' => '-',
								'type'       => 'input',
							);

							foreach ( $semantic_values as $semantic_keyword ) {
								$semantic_is_active         = ( $keyword_semantics_selected && in_array( $semantic_keyword, $keyword_semantics_selected, true ) ) ? 1 : 0;
								$values[ $i ]['semantic'][] = array(
									'name'   => $semantic_keyword,
									'active' => $semantic_is_active,
								);
							}
						}

						if ( $i > 0 ) {
							$keywords[] = $semantic_text;
						}

						++$i;
					}

					if ( $keywords ) {
						$idea_location_code = $this->get_idea_location_code( $product_id );
						$fields             = array(
							'keyword'       => $keywords,
							'location_code' => $idea_location_code,
							'refresh'       => false,
							'nogenerate'    => true,
						);
						$keyword_ideas      = apply_filters( 'wtai_generate_keywordanalysis_ideas', array(), $product_id, $fields );

						if ( $keyword_ideas['result'] ) {
							foreach ( $keyword_ideas['result'] as $idea_data ) {

								foreach ( $values as $value_index => $value_data ) {
									if ( $value_data['name'] === $idea_data['keyword'] ) {
										$values[ $value_index ]['search_vol'] = number_format_i18n( $idea_data['search_volume'] );
										$values[ $value_index ]['diffuculty'] = $idea_data['competition'];
									}
								}
							}
						}
					}
				}
			} else {
				$meta_values = get_post_meta( $product_id, $meta_key, true );
				if ( is_array( $meta_values ) ) {
					foreach ( $meta_values as $meta_value ) {
						// Dummy structure.
						$dump_keyword = array(
							'active'     => 'wtai_keyword' === $meta_key_ref ? 0 : rand( 0, 1 ), // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_rand
							'name'       => $meta_value,
							'search_vol' => rand( 1, 100 ), // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_rand
							'diffuculty' => rand( 1, 100 ), // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_rand
							'type'       => 'wtai_keyword' === $meta_key_ref ? 'input' : 'ideas',

						);

						for ( $ctr = 1;$ctr <= 5;$ctr++ ) {
							$dump_keyword['semantic'][] = array(
								'name'   => $meta_value . ' semantic ' . rand( 111111, 999999 ), // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_rand
								'active' => rand( 0, 1 ), // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_rand
							);
						}

						$values[] = $dump_keyword;
					}
				}
			}
		}
		return $values;
	}

	/**
	 * Get product title semantics
	 */
	public function get_product_title_semantic_keyword_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$result        = array();
		$message_token = '';
		$access        = 1;
		$error         = 0;
		if ( $is_ajax ) {
			if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
				$web_token = apply_filters( 'wtai_web_token', '' );
				if ( $web_token ) {
					$product_id    = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
					$product_title = isset( $_POST['productTitle'] ) ? sanitize_text_field( wp_unslash( $_POST['productTitle'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

					$fetch_keywords   = array();
					$fetch_keywords[] = get_the_title( $product_id );

					$values = array(
						'keywords' => $fetch_keywords,
					);

					$clearalltext = 0;

					$results              = apply_filters( 'wtai_get_keyword_semantics_text', array(), $product_id, $values, $clearalltext );
					$results['semantics'] = $results['texts'][0]['values'];
				} else {
					$message_token = 'expire_token';
				}
			} else {
				$access = 0;
			}

			echo wp_json_encode(
				array(
					'results' => $results,
					'access'  => $access,
					'message' => $message_token,
				)
			);
			exit;
		}
	}

	/**
	 * Get page title semantic keywords
	 *
	 * @param array $results Results.
	 * @param int   $product_id Product ID.
	 * @return array
	 */
	public function get_page_title_sematic_keyword_value( $results, $product_id ) {
		$fetch_keywords      = array();
		$fetch_keywords[]    = get_the_title( $product_id );
		$values              = array(
			'keywords' => $fetch_keywords,
		);
		$clearalltext        = 0;
		$api_results         = apply_filters( 'wtai_get_keyword_semantics_text', array(), $product_id, $values, $clearalltext );
		$results['values']   = $api_results['texts'][0]['values'];
		$results['selected'] = $api_results['selected'];
		return $results;
	}

	/**
	 * Get semantic keywords
	 *
	 * @param int   $product_id Product id.
	 * @param array $keywords Keywords.
	 * @param int   $clearalltext Clear all text.
	 * @return array
	 */
	public function get_keyword_semantics( $product_id, $keywords = array(), $clearalltext = 0 ) {
		$web_token = apply_filters( 'wtai_web_token', '' );
		$results   = array();
		if ( $web_token ) {
			$product_title = get_the_title( $product_id );

			$fetch_keywords   = array();
			$fetch_keywords[] = $product_title;

			if ( ! empty( $keywords ) ) {
				foreach ( $keywords as $keyword ) {
					$fetch_keywords[] = $keyword;
				}
			}

			if ( $keywords ) {
				foreach ( $keywords as $keyword ) {
					$fetch_keywords[] = $keyword;
				}
			}

			$browsertime = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

			$values = array(
				'browsertime' => $browsertime,
				'token'       => $web_token,
				'keywords'    => $fetch_keywords,
			);

			$results = apply_filters( 'wtai_get_keyword_semantics_text', array(), $product_id, $values, $clearalltext );
		}

		return $results;
	}

	/**
	 * Get semantic keywords
	 */
	public function set_semantic_keyword_callback() {
		define( 'WTAI_DOING_AJAX', true );

		$is_ajax       = ( defined( 'DOING_AJAX' ) && DOING_AJAX );
		$result        = array();
		$message_token = '';
		$access        = 1;
		$error         = 0;
		if ( $is_ajax ) {
			if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
				$web_token = apply_filters( 'wtai_web_token', '' );
				if ( $web_token ) {
					$product_id        = isset( $_POST['product_id'] ) ? sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
					$semantic_keywords = isset( $_POST['semantic_keywords'] ) ? explode( '|', sanitize_text_field( wp_unslash( $_POST['semantic_keywords'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
					$keyword           = get_the_title( $product_id ); // phpcs:ignore WordPress.Security.NonceVerification
					$browsertime       = isset( $_POST['browsertime'] ) ? sanitize_text_field( wp_unslash( $_POST['browsertime'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

					$values = array(
						'browsertime'       => $browsertime,
						'token'             => $web_token,
						'semantic_keywords' => $semantic_keywords,
						'keyword'           => $keyword,
					);

					$results = apply_filters( 'wtai_set_selected_keyword_semantics_text', array(), $product_id, $values );
				} else {
					$message_token = 'expire_token';
				}
			} else {
				$access = 0;
			}

			echo wp_json_encode(
				array(
					'results' => $results,
					'access'  => $access,
					'message' => $message_token,
				)
			);
			exit;
		}
	}

	/**
	 * Get keyword match found
	 *
	 * @param int    $match_total Total match.
	 * @param int    $product_id Product ID.
	 * @param string $type Type.
	 * @param array  $data_fields Data fields.
	 * @param array  $fields Fields.
	 *
	 * @return array
	 */
	public function get_keyword_match_found( $match_total, $product_id, $type = '', $data_fields = array(), $fields = array() ) {
		$keyword_matches = array();
		$match_found     = 0;
		$total_word      = 0;
		foreach ( array( 'input', 'ideas' ) as $list ) {
			$keywords = apply_filters( 'wtai_keyword_values', array(), $product_id, $list );
			if ( ! empty( $keywords ) ) {
				foreach ( $keywords as $keyword ) {
					if ( 'keyword' === $type ) {
						$keyword_matches[] = $keyword['name'];
					} elseif ( isset( $keyword['semantic'] ) && ! empty( $keyword['semantic'] ) ) {
						foreach ( $keyword['semantic'] as $keyword_sematic ) {
							if ( $keyword_sematic['active'] ) {
								$keyword_matches[] = $keyword_sematic['name'];
							}
						}
					}
				}
			}
		}

		if ( ! empty( $keyword_matches ) ) {
			if ( empty( $data_fields ) ) {
				if ( empty( $fields ) ) {
					$fields = apply_filters( 'wtai_fields', array() );
					$fields = array_keys( $fields );
				}
				$results = apply_filters( 'wtai_generate_product_text', array(), $product_id, array( 'fields' => $fields ) );
				foreach ( $results[ $product_id ] as $field_key => $field_value ) {
					$field_value = reset( $field_value );
					if ( $field_value['value'] ) {
						$data_fields[ $field_key ] = $field_value['value'];
					}
				}
			}

			if ( ! empty( $data_fields ) ) {
				foreach ( $data_fields as $data_field => $data_value ) {
					$total_word += count( explode( ' ', $data_value ) );
					foreach ( $keyword_matches as $keyword_match ) {
						$match_found += preg_match( '/' . $keyword_match . '/i', $data_value );
					}
				}
			}
		}

		$match_total = ( ! $match_found && ! $total_word ) ? 0 : $match_found;
		return $match_total;
	}

	/**
	 * Get keyword total word
	 *
	 * @param int    $total_word Total word.
	 * @param int    $product_id Product id.
	 * @param string $type Type.
	 * @param array  $data_fields Data fields.
	 * @param array  $fields Fields.
	 *
	 * @return int
	 */
	public function get_keyword_total_word( $total_word, $product_id, $type = '', $data_fields = array(), $fields = array() ) {
		$keyword_matches = array();
		$match_found     = 0;
		$total_word      = 0;
		foreach ( array( 'input', 'ideas' ) as $list ) {
			$keywords = apply_filters( 'wtai_keyword_values', array(), $product_id, $list );
			if ( ! empty( $keywords ) ) {
				foreach ( $keywords as $keyword ) {
					if ( 'keyword' === $type ) {
						$keyword_matches[] = $keyword['name'];
					} elseif ( isset( $keyword['semantic'] ) && ! empty( $keyword['semantic'] ) ) {
						foreach ( $keyword['semantic'] as $keyword_sematic ) {
							if ( $keyword_sematic['active'] ) {
								$keyword_matches[] = $keyword_sematic['name'];
							}
						}
					}
				}
			}
		}

		if ( ! empty( $keyword_matches ) ) {
			if ( empty( $data_fields ) ) {
				if ( empty( $fields ) ) {
					$fields = apply_filters( 'wtai_fields', array() );
					$fields = array_keys( $fields );
				}
				$results = apply_filters( 'wtai_generate_product_text', array(), $product_id, array( 'fields' => $fields ) );
				foreach ( $results[ $product_id ] as $field_key => $field_value ) {
					$field_value = reset( $field_value );
					if ( $field_value['value'] ) {
						$data_fields[ $field_key ] = $field_value['value'];
					}
				}
			}

			if ( ! empty( $data_fields ) ) {
				foreach ( $data_fields as $data_field => $data_value ) {
					$total_word += count( explode( ' ', $data_value ) );
					foreach ( $keyword_matches as $keyword_match ) {
						$match_found += preg_match( '/' . $keyword_match . '/i', $data_value );
					}
				}
			}
		}

		return $total_word;
	}

	/**
	 * Get keyword analysis location
	 *
	 * @param array $locations locations.
	 *
	 * @return array
	 */
	public function get_keywordanalysis_location( $locations ) {
		$locations            = get_option( 'wtai_keywordanalysis_location', array() );
		$locations_last_saved = get_option( 'wtai_keywordanalysis_location_time', '' );

		$current_time = strtotime( current_time( 'mysql' ) );

		$refresh_location = false;
		if ( empty( $locations ) ) {
			$refresh_location = true;
		}

		if ( $locations_last_saved ) {
			$locations_last_saved = intval( $locations_last_saved );
			$diff                 = abs( $current_time - $locations_last_saved );
			$hours                = floor( $diff / ( 60 * 60 ) );
			if ( $hours > 24 ) {
				$refresh_location = true;
			}
		} else {
			$refresh_location = true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wta_refresh_locations'] ) && '1' === $_GET['wta_refresh_locations'] ) {
			$refresh_location = true;
		}

		if ( $refresh_location ) {
			$api_locations = apply_filters( 'wtai_generate_keywordanalysis_location', array() );

			if ( ! isset( $api_locations['error'] ) ) {
				$locations = array();
				foreach ( $api_locations as $api_location ) {
					$locations[ $api_location['location_code'] ] = array(
						'name' => $api_location['location_name'],
						'code' => $api_location['country_iso_code'],
					);
				}

				update_option( 'wtai_keywordanalysis_location', $locations );
				update_option( 'wtai_keywordanalysis_location_time', strtotime( current_time( 'mysql' ) ) );
			}
		}

		return $locations;
	}

	/**
	 * Get the idea location code
	 *
	 * @param int $product_id Product ID.
	 */
	public function get_idea_location_code( $product_id ) {
		$locale = apply_filters( 'wtai_language_code_by_product', wtai_get_site_language(), $product_id );

		$product_countries        = apply_filters( 'wtai_keywordanalysis_location', array() );
		$product_country_selected = str_replace( '_', '-', str_replace( '_formal', '', $locale ) );
		$product_country_selected = explode( '-', $product_country_selected );
		$product_country_selected = end( $product_country_selected );

		$idea_location_code = 0;
		foreach ( $product_countries as $country_id => $country_data ) {
			if ( $country_data['code'] === $product_country_selected ) {
				$idea_location_code = $country_id;
			}
		}

		return $idea_location_code;
	}
}

new WTAI_Product_Keyword();
