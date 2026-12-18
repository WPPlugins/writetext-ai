<?php
/**
 * Custom WP List class for category lists
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Extends WP List Table
 */
class WTAI_Product_Category_List_Table extends WP_List_Table {
	/**
	 * Level.
	 *
	 * @var int
	 */
	private $level;

	/**
	 * Callback arguments.
	 *
	 * @var array
	 */
	public $callback_args;

	/**
	 * API results.
	 *
	 * @var array
	 */
	public $api_results;

	/**
	 * Taxonomy name.
	 *
	 * @var string
	 */
	public $taxonomy = 'product_cat';

	/**
	 * WTA max number of pages.
	 *
	 * @var int
	 */
	public $wtai_max_num_pages = 0;

	/**
	 * Has Filter.
	 *
	 * @var bool
	 */
	private $has_filter;

	/**
	 * In Progress keyword optimization ids.
	 *
	 * @var array
	 */
	public $wtai_ko_processing_product_ids = array();

	/**
	 * WTA is KO fetched flag.
	 *
	 * @var bool
	 */
	public $wtai_ko_fetched = false;

	/**
	 * Load API values in grid.
	 *
	 * @var int
	 */
	public $load_api_values_in_grid = 0;

	/**
	 * Is load API values in grid set.
	 *
	 * @var bool
	 */
	public $is_load_api_values_in_grid_set = false;

	/**
	 * Date format.
	 *
	 * @var string
	 */
	public $wtai_date_format = '';

	/**
	 * Time format.
	 *
	 * @var string
	 */
	public $wtai_time_format = '';

	/**
	 * Bulk product ids filter result.
	 *
	 * @var array
	 */
	public $bulk_category_ids_filter_result = array();

	/**
	 * Check bulk request id found.
	 *
	 * @var int
	 */
	public $bulk_request_id_found = 0;

	/**
	 * WTA is fetched flag.
	 *
	 * @var bool
	 */
	public $wtai_fetched = false;

	/**
	 * Pending bulk ids.
	 *
	 * @var array
	 */
	public $wtai_pending_ids = array();

	/**
	 * Bulk jobs.
	 *
	 * @var array
	 */
	public $bulk_jobs = array();

	/**
	 * Get pending bulk ids.
	 */
	public function get_wtai_pending_ids() {
		if ( false === $this->wtai_fetched ) {
			$should_load_api_values_in_grid = $this->get_load_api_values_in_grid();

			$this->wtai_pending_ids = array();

			$this->bulk_jobs = array();

			$this->wtai_fetched = true;
		}

		return $this->wtai_pending_ids;
	}

	/**
	 * Get load API values in grid.
	 */
	public function get_load_api_values_in_grid() {
		if ( false === $this->is_load_api_values_in_grid_set ) {
			$this->load_api_values_in_grid = wtai_should_load_api_values_in_grid() ? 1 : 0;

			$this->is_load_api_values_in_grid_set = true;
		}

		return $this->load_api_values_in_grid;
	}

	/**
	 * Get pending bulk ids.
	 */
	public function get_wtai_ko_pending_ids() {
		if ( false === $this->wtai_ko_fetched ) {
			$should_load_api_values_in_grid = wtai_should_load_api_values_in_grid();

			if ( $should_load_api_values_in_grid ) {
				$this->wtai_ko_processing_product_ids = wtai_get_in_progress_keyword_optimization_ids( 'category' );
			}

			$this->load_api_values_in_grid = $should_load_api_values_in_grid ? 1 : 0;

			$this->wtai_ko_fetched = true;
		}

		return $this->wtai_ko_processing_product_ids;
	}

	/**
	 * Prepare the items to display
	 */
	public function prepare_items() {
		$load_api_values_in_grid = $this->get_load_api_values_in_grid();
		$taxonomy                = $this->taxonomy;

		$tags_per_page = wtai_get_category_list_per_page();

		$orderby      = ( ! empty( $_REQUEST['orderby'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$order        = ( ! empty( $_REQUEST['order'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$search_query = ( ! empty( $_REQUEST['s'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		$search = ! empty( $search_query ) ? trim( wp_unslash( $search_query ) ) : '';

		$args = array(
			'taxonomy'   => $taxonomy,
			'search'     => $search,
			'page'       => $this->get_pagenum(),
			'number'     => $tags_per_page,
			'hide_empty' => 0,
		);

		if ( ! empty( $orderby ) ) {
			if ( 'wtai_transfer_date' === $orderby ) {
				$parsed_orderby = trim( wp_unslash( $orderby ) );

				$sorted_term_ids = $this->get_sorted_term_ids( $parsed_orderby, $order );

				$args['orderby']               = 'name';
				$args['wtai_custom_term_sort'] = $sorted_term_ids;
			} elseif ( 'wtai_title' === $orderby ) {
					$args['orderby'] = 'name';
			} else {
				$args['orderby'] = trim( wp_unslash( $orderby ) );
			}
		}

		if ( ! empty( $order ) ) {
			$args['order'] = trim( wp_unslash( $order ) );
		}

		$args['offset'] = ( $args['page'] - 1 ) * $args['number'];

		// Save the values because 'number' and 'offset' can be subsequently overridden.
		$this->callback_args = $args;

		// Filter.
		$filter_results = $this->get_filtered_category_ids();

		$this->has_filter = false;
		if ( $filter_results ) {
			$filtered_category_ids      = $filter_results['category_ids'];
			$wtai_writetext_status      = $filter_results['wtai_writetext_status'];
			$wtai_writetext_keyword_opt = $filter_results['wtai_writetext_keyword_opt'];

			if ( ( 'not_generated' === $wtai_writetext_status || 'no_activity' === $wtai_writetext_status || 'no_keyword_opt' === $wtai_writetext_keyword_opt ) && $filtered_category_ids && -1 !== intval( $filtered_category_ids[0] ) ) {
				$args['exclude'] = $filtered_category_ids;

				$this->has_filter = true;
			} elseif ( $filtered_category_ids ) {
				$args['include'] = $filtered_category_ids;

				$this->has_filter = true;
			}
		}

		// Bypass the post__in filter if wtai_bulk_product_ids or wtai_request_id is set.
		$filter_params_record_ids = $this->get_record_id_filter_from_params();
		if ( $filter_params_record_ids ) {
			$args['include'] = $filter_params_record_ids;

			$this->bulk_category_ids_filter_result = $filter_params_record_ids;
			$this->has_filter                      = true;
		}

		$check_hierarchy = false;
		if ( is_taxonomy_hierarchical( $taxonomy ) && ! isset( $args['orderby'] ) && ! $this->has_filter ) {
			// We'll need the full set of terms then.
			$args['number'] = 0;
			$args['offset'] = $args['number'];
		}

		$check_hierarchy = false;
		if ( is_taxonomy_hierarchical( $taxonomy ) && ! isset( $args['orderby'] ) && ! $this->has_filter ) {
			// We'll need the full set of terms then.
			$args['number'] = 0;
			$args['offset'] = $args['number'];
		}

		$this->wtai_date_format = get_option( 'date_format' );
		$this->wtai_time_format = get_option( 'time_format' );

		$this->items = $this->wtai_list_table_data( $args );

		// Get all defined columns.
		$wtai_column = $this->get_columns();

		// Get all defined hidden columns.
		$wtai_hd_column = array();

		// Get all defined sortable columns.
		$wtai_sortable = $this->get_sortable_columns();

		// Pass the data to headers to apply.
		$this->_column_headers = array( $wtai_column, $wtai_hd_column, $wtai_sortable );

		$total_args = $args;

		unset( $total_args['page'] );
		unset( $total_args['number'] );
		unset( $total_args['offset'] );

		$total_items = wp_count_terms(
			$total_args
		);

		$this->wtai_max_num_pages = ceil( $total_items / $tags_per_page );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $tags_per_page,
			)
		);
	}

	/**
	 * Display the no items label.
	 */
	public function no_items() {
		echo wp_kses_post( get_taxonomy( $this->taxonomy )->labels->not_found );
	}

	/**
	 * Display the rows or placeholder.
	 */
	public function display_rows_or_placeholder() {
		$taxonomy = $this->taxonomy;

		$number = $this->callback_args['number'];
		$offset = $this->callback_args['offset'];

		// Convert it to table rows.
		$count = 0;

		if ( empty( $this->items ) || ! is_array( $this->items ) ) {
			echo '<tr class="no-items"><td class="colspanchange" colspan="' . esc_attr( $this->get_column_count() ) . '">';
			$this->no_items();
			echo '</td></tr>';
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( is_taxonomy_hierarchical( $taxonomy ) && ! isset( $this->callback_args['orderby'] ) && ! isset( $_GET['wtai_bulk_category_ids'] ) && ! $this->has_filter ) {
			if ( ! empty( $this->callback_args['search'] ) ) {// Ignore children on searches.
				$children = array();
			} else {
				$children = _get_term_hierarchy( $taxonomy );
			}

			/*
			 * Some funky recursion to get the job done (paging & parents mainly) is contained within.
			 * Skip it for non-hierarchical taxonomies for performance sake.
			 */
			$this->display_sub_rows( $taxonomy, $this->items, $children, $offset, $number, $count );
		} else {
			foreach ( $this->items as $term ) {
				$this->single_row( $term );
			}
		}
	}

	/**
	 * Get the columns item data
	 *
	 * @param array $args Arguments.
	 */
	public function wtai_list_table_data( $args = array() ) {
		$load_api_values_in_grid = $this->get_load_api_values_in_grid();

		$datas = array();

		// Custom sorting filter for the date columns.
		if ( isset( $args['wtai_custom_term_sort'] ) && is_array( $args['wtai_custom_term_sort'] ) ) {
			add_filter( 'terms_clauses', array( $this, 'add_custom_wtai_sorting' ), 10, 3 );
		}

		$terms = get_terms( $args );

		$term_ids = array();
		foreach ( $terms as $term ) {
			$term_ids[] = $term->term_id;
		}

		// Get API results.
		$meta_keys = apply_filters( 'wtai_category_fields', array() );
		$meta_keys = array_keys( $meta_keys );
		$fields    = array(
			'fields'       => $meta_keys,
			'single_value' => 1,
		);

		$api_results         = array();
		$api_record_per_page = 5;
		$api_total_records   = count( $term_ids );
		$api_max_page        = ceil( $api_total_records / $api_record_per_page );

		$api_results = array();

		if ( $load_api_values_in_grid ) {
			for ( $api_page_no = 1; $api_page_no <= $api_max_page; $api_page_no++ ) {
				$batch_ids = array_slice( $term_ids, ( ( $api_page_no - 1 ) * $api_record_per_page ), $api_record_per_page );

				$batch_api_results = apply_filters( 'wtai_generate_category_text', array(), implode( ',', $batch_ids ), $fields );

				if ( $batch_api_results ) {
					foreach ( $batch_api_results as $api_record_id => $api_record ) {
						$api_results[ $api_record_id ] = $api_record;
					}
				}
			}
		}

		$this->api_results = $api_results;

		foreach ( $terms as $term ) {
			$row = $this->parse_wtai_term_data( $term );

			$datas[] = $row;

			$term_ids[] = $term->term_id;
		}

		return $datas;
	}

	/**
	 * Parse term data
	 *
	 * @param object $term Term object.
	 */
	private function parse_wtai_term_data( $term = null ) {
		if ( ! $term ) {
			return;
		}

		global $wtai_product_category;

		$api_results = $this->api_results;

		$column_objs = $wtai_product_category->get_category_fields_list();

		$category_id          = $term->term_id;
		$category_name        = $term->name;
		$category_description = $term->description;
		$category_link        = get_term_link( $category_id );

		$thumbnail_id = get_term_meta( $category_id, 'thumbnail_id', true );

		if ( $thumbnail_id ) {
			$cat_image = wp_get_attachment_image_src( $thumbnail_id, 'thumbnail' );
			$image_url = $cat_image[0];
		} else {
			$image_url    = wc_placeholder_img_src();
			$thumbnail_id = 0;
		}

		$after_title_html = $this->get_after_title_html( $category_id );

		$traffic_potential = '-';
		$target_keywords   = '-';
		if ( ! $this->load_api_values_in_grid ) {
			$traffic_potential = '<span class="wtai-traffic-potential-wrap" >' . __( 'Loading...', 'writetext-ai' ) . '</span>';
			$target_keywords   = '<span class="wtai-target-keywords-wrap" >' . __( 'Loading...', 'writetext-ai' ) . '</span>';

			if ( defined( 'WTAI_PREMIUM' ) && ! WTAI_PREMIUM ) {
				$traffic_potential = __( 'Data available in Pro', 'writetext-ai' );
			}
		}

		$row = array(
			'cb'                     => '<input type="checkbox" class="wtai-cwe-selected" />',
			'wtai_id'                => $category_id,
			'wtai_thumb'             => '<img src="' . $image_url . '" class="wtai-thumb" data-image-id="' . $thumbnail_id . '" />',
			'wtai_category_link'     => $category_link,
			'wtai_title'             => '<a href="' . $category_link . '" target="_blank" class="wtai-cwe-action-title" >' . $category_name . '</a>' . $after_title_html,
			'wtai_traffic_potential' => $traffic_potential,
			'wtai_target_keywords'   => $target_keywords,
			'wtai_generate_date'     => '',
			'wtai_transfer_date'     => get_term_meta( $category_id, 'wtai_transfer_date', true ),
		);

		if ( wtai_has_user_role_access_viewer() ) {
			unset( $columns['cb'] );
		}

		$seo_values = wtai_get_category_values( $category_id );

		foreach ( $column_objs as $column_obj_key => $column_obj_value ) {
			$column_name = $column_obj_key;

			$api_content = ''; // To be fetched from the API.
			if ( isset( $api_results[ $category_id ] ) ) {
				$api_content = $api_results[ $category_id ][ $column_obj_key ][0]['value'];
			}

			$platform_value = $seo_values[ $column_name ]; // To be fetched from the database.

			$platform_value = wtai_render_template_text( $platform_value, $column_obj_key );
			$api_content    = wtai_render_template_text( $api_content, $column_obj_key, 0, true );

			if ( ! $this->get_load_api_values_in_grid() ) {
				$api_content = __( 'Loading', 'writetext-ai' ) . '...';
			}

			$row[ $column_obj_key . '_full' ]           = $platform_value;
			$row[ $column_obj_key ]                     = ( $platform_value ) ? wp_trim_words( $platform_value, 15, '...' ) : '';
			$row[ 'wtai_' . $column_obj_key . '_full' ] = $api_content;
			$row[ 'wtai_' . $column_obj_key ]           = ( $api_content ) ? wp_trim_words( $api_content, 15, '...' ) : '';
		}

		$row['term'] = $term;

		return $row;
	}

	/**
	 * Define displayed columns
	 */
	public function get_columns() {
		global $wtai_product_category;
		$column_objs = $wtai_product_category->get_category_fields_list();

		$traffic_potential_badge = '';
		ob_start();
		do_action( 'wtai_product_single_premium_badge', 'wtai-premium-traffic-potential-grid' );
		$traffic_potential_badge = ob_get_clean();

		$columns = array(
			'cb'                     => '<input type="checkbox" class="wtai-cwe-selected" />',
			'wtai_thumb'             => '<img src="' . WTAI_DIR_URL . 'assets/images/ic_thumb.png" class="wtai-thumb" />',
			'wtai_title'             => __( 'Category name', 'writetext-ai' ),
			'wtai_traffic_potential' => __( 'Traffic potential', 'writetext-ai' ) . $traffic_potential_badge,
			'wtai_target_keywords'   => __( 'Target keywords', 'writetext-ai' ),
		);

		if ( wtai_has_user_role_access_viewer() ) {
			unset( $columns['cb'] );
		}

		foreach ( $column_objs as $column_obj_key => $column_obj_value ) {
			$wp_header_label   = '';
			$wtai_header_label = '';
			if ( 'page_title' === $column_obj_key ) {
				$wp_header_label   = __( 'WooCommerce meta title', 'writetext-ai' );
				$wtai_header_label = __( 'WriteText.ai meta title', 'writetext-ai' );
			} elseif ( 'page_description' === $column_obj_key ) {
				$wp_header_label   = __( 'WooCommerce meta description', 'writetext-ai' );
				$wtai_header_label = __( 'WriteText.ai meta description', 'writetext-ai' );
			} elseif ( 'category_description' === $column_obj_key ) {
				$wp_header_label   = __( 'WooCommerce category description', 'writetext-ai' );
				$wtai_header_label = __( 'WriteText.ai category description', 'writetext-ai' );
			} elseif ( 'open_graph' === $column_obj_key ) {
				$wp_header_label   = __( 'WooCommerce Open Graph text', 'writetext-ai' );
				$wtai_header_label = __( 'WriteText.ai Open Graph text', 'writetext-ai' );
			}

			if ( $wtai_header_label ) {
				$columns[ 'wtai_' . $column_obj_key ] = $wtai_header_label;
			}
			if ( $wp_header_label ) {
				$columns[ $column_obj_key ] = $wp_header_label;
			}
		}
		$columns['wtai_generate_date'] = __( 'Last activity in WriteText.ai', 'writetext-ai' );
		$columns['wtai_transfer_date'] = __( 'Last transferred to WooCommerce', 'writetext-ai' );

		return $columns;
	}

	/**
	 * Define sortable columns
	 */
	public function get_sortable_columns() {
		return array(
			'wtai_title'         => array( 'wtai_title', true ),
			'wtai_transfer_date' => array( 'wtai_transfer_date', true ),
		);
	}

	/**
	 * Add default columns
	 *
	 * @param array  $item item.
	 * @param string $column_name column name.
	 */
	public function column_default( $item, $column_name ) {
		$post_id = $item['wtai_id'];

		$return_value = '';
		switch ( $column_name ) {
			case 'transfer_page_title':
			case 'transfer_page_description':
			case 'transfer_product_description':
			case 'transfer_product_excerpt':
			case 'transfer_open_graph':
				$field_ref = str_replace( 'transfer_', '', $column_name );
				$field_wta = str_replace( 'transfer_', 'wtai_', $column_name );
				$field_wta = isset( $item[ $field_wta ] ) ? $item[ $field_wta ] : '';
				if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
					$field_wta = ! $field_wta ? 'wtai-disabled-button' : 'enabled_button';
				} else {
					$field_wta = 'enabled_button';
				}

				if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
					$tooltip_transfer = 'tooltip-help-transfer';
				} else {
					$tooltip_transfer = '';
				}

				$transfer_text = __( 'Transfer', 'writetext-ai' );
				$title_attr    = $field_wta && wtai_current_user_can( 'writeai_transfer_generated_text' ) ? 'title="' . $transfer_text . '"' : '';

				$field_hidden = 'hidden';
				if ( 'enabled_button' === $field_wta ) {
					$field_hidden = '';
				}
				if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) === false ) {
					return '';
				}

				break;
			case 'category_page_description':
			case 'category_open_graph':
				return isset( $item[ $column_name ] ) ? '<span class="wtai-text-description" >' . $item[ $column_name ] . '</span>' : '';
				break; // phpcs:ignore Squiz.PHP.NonExecutableCode.Unreachable
			case 'wtai_generate_date':
				$item_value = '';
				if ( ! $this->load_api_values_in_grid ) {
					$item_value = __( 'Loading...', 'writetext-ai' );
				}
				return $item_value;
				break; // phpcs:ignore Squiz.PHP.NonExecutableCode.Unreachable
			case 'wtai_transfer_date':
				$item_value = '';
				if ( 'wtai_transfer_date' === $column_name ) {
					$item_value = isset( $item['wtai_transfer_date'] ) ? $item['wtai_transfer_date'] : '';

					// Check if the item value is not a timestamp, else convert it to a timestamp.
					if ( $item_value && ! is_numeric( $item_value ) ) {
						$item_value = strtotime( $item_value );
					}
				}

				if ( ! empty( $item_value ) ) {
					$t_time = sprintf(
						/* translators: %1$s: date  %2$s time */
						__( '%1$s at %2$s', 'writetext-ai' ),
						date_i18n( $this->wtai_date_format, $item_value ),
						date_i18n( $this->wtai_time_format, $item_value )
					);
					return $t_time;
				}
				return '&nbsp;';
				break; // phpcs:ignore Squiz.PHP.NonExecutableCode.Unreachable
			default:
				return isset( $item[ $column_name ] ) ? $item[ $column_name ] : '';
				break; // phpcs:ignore Squiz.PHP.NonExecutableCode.Unreachable
		}
	}

	/**
	 * Add bulk actions
	 */
	public function get_bulk_actions() {
		$actions = array();

		if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
			$bulk_full_automation_label = __( 'Full automation', 'writetext-ai' );
			if ( ! WTAI_PREMIUM ) {
				$bulk_full_automation_label = __( 'Full automation (PRO)', 'writetext-ai' );
			}

			$actions['wtai_bulk_full_automation'] = $bulk_full_automation_label;
		}

		if ( wtai_current_user_can( 'writeai_generate_text' ) ) {
			$bulk_ko_label = __( 'Bulk keyword analysis', 'writetext-ai' );
			if ( ! WTAI_PREMIUM ) {
				$bulk_ko_label = __( 'Bulk keyword analysis (PRO)', 'writetext-ai' );
			}

			$actions['wtai_bulk_keyword_analysis'] = $bulk_ko_label;
			$actions['wtai_bulk_generate']         = __( 'Bulk generate', 'writetext-ai' );
		}

		if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
			$actions['wtai_bulk_transfer'] = __( 'Bulk transfer', 'writetext-ai' );
		}

		return $actions;
	}

	/**
	 * Add row actions
	 *
	 * @param array  $item The current item.
	 * @param string $column_name The current column name.
	 * @param string $primary The primary column name.
	 */
	public function handle_row_actions( $item, $column_name, $primary ) {
		if ( $primary !== $column_name ) {
			return '';
		}

		$item_id       = $item['wtai_id'];
		$category_link = $item['wtai_category_link'];

		$disable_bulk_class = '';

		$action = array();

		$action['wtai-pid'] = '<span>ID: ' . $item_id . '</span>';

		$action['edit'] = '<a href="#" class="wtai-cwe-action-button wtai-cwe-action-button-edit" data-action="edit" >' . __( 'Edit', 'writetext-ai' ) . '</a>';

		$action['view'] = '<a href="' . $category_link . '" class="view" data-action="view" target="_blank">' . __( 'View', 'writetext-ai' ) . '</a>';

		if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
			$action['transfer'] = '<a href="#" class="wtai-cwe-action-button wtai-cwe-action-button-transfer disabled_on_edit_button ' . $disable_bulk_class . '" data-action="transfer">' . __( 'Transfer to WooCommerce', 'writetext-ai' ) . '</a>';
		}

		return $this->row_actions( $action );
	}

	/**
	 * Display count per post status
	 */
	protected function get_views() {
		$status_links = array(); // No status links for category.
		return $status_links;
	}


	/**
	 * Add fields for filtering functions
	 *
	 * @param string $which Top or bottom.
	 */
	public function extra_tablenav( $which ) {

		if ( 'top' === $which ) {
			$record_type = 'category';
			?>
				<form method="get" class="wtai-wp-table-list-filter">
					<input name="page" type="hidden" value="write-text-ai-category" />

				<?php if ( isset( $_GET['orderby'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
							<input name="orderby" type="hidden" value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>" />
					<?php endif; ?>
				<?php if ( isset( $_GET['order'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
							<input name="order" type="hidden" value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_GET['order'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>" />
					<?php endif; ?>
					
					<?php
					include_once WTAI_ABSPATH . 'templates/admin/grid-filter.php';
					?>

					<?php if ( isset( $_GET['s'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
						<input type="hidden" value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>" name="s" />
					<?php endif; ?>

					<div class="wtai-button-wrapper">
						<input type="submit" value="<?php echo wp_kses_post( __( 'Filter', 'writetext-ai' ) ); ?>" class="button" id="wtai-filter-submit">
					</div>

					<div class="wtai-tooltip wtai-two-cols wtai-tooltip-custom-grid-filter"><span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
						<div class="wtai-tooltiptext">
							<div class="wtai-tooltip-arrow wtai-noshadow"></div>
							<div class="wtai-col wtai-col-1">

								<div class="wtai-tooltip-header-wrap" >
									<div class="wtai-tooltip-header-wrap-inner">
										<div class="wtai-tooltip-header-wrap-inner-title">
											<?php echo wp_kses_post( __( 'Filter by text status', 'writetext-ai' ) ); ?>
										</div>
										<div class="wtai-tooltip-header-wrap-inner-description">
											<?php echo wp_kses_post( __( 'This filter lets you sort your categories based on the progress of their text generation and optimization.', 'writetext-ai' ) ); ?>
										</div>
									</div>
								</div>

								<div class="wtai-tooltip-content-wrap" >
									<div class="wtai-tooltip-content-wrap-inner wtai-tooltip-content-wrap-inner-flex">
										<div class="wtai-tooltip-content-wrap-inner-left">
											<div class="wtai-tooltip-content-wrap-inner-item">
												<div class="wtai-tooltip-content-wrap-inner-item-title">
													<?php echo wp_kses_post( __( 'Not generated', 'writetext-ai' ) ); ?>
												</div>
												<div class="wtai-tooltip-content-wrap-inner-item-description">
													<?php echo wp_kses_post( __( 'You have not yet generated any text for these categories. Basically, these are the categories that are "untouched" by WriteText.ai.', 'writetext-ai' ) ); ?>
												</div>
											</div>

											<div class="wtai-tooltip-content-wrap-inner-item">
												<div class="wtai-tooltip-content-wrap-inner-item-title">
													<?php echo wp_kses_post( __( 'Generated', 'writetext-ai' ) ); ?>
												</div>
												<div class="wtai-tooltip-content-wrap-inner-item-description">
													<?php echo wp_kses_post( __( 'You have generated at least one text type (meta title, meta description, category description, or Open Graph text) for these categories, but you have not yet done any editing to the text.', 'writetext-ai' ) ); ?>
												</div>
											</div>

											<div class="wtai-tooltip-content-wrap-inner-item">
												<div class="wtai-tooltip-content-wrap-inner-item-title">
													<?php echo wp_kses_post( __( 'Edited', 'writetext-ai' ) ); ?>
												</div>
												<div class="wtai-tooltip-content-wrap-inner-item-description">
													<?php echo wp_kses_post( __( 'You have generated and edited at least one text type for these categories, but you have not yet marked any of them as "Reviewed".', 'writetext-ai' ) ); ?>
												</div>
											</div>

											<div class="wtai-tooltip-content-wrap-inner-item">
												<div class="wtai-tooltip-content-wrap-inner-item-title">
													<?php echo wp_kses_post( __( 'Reviewed', 'writetext-ai' ) ); ?>
												</div>
												<div class="wtai-tooltip-content-wrap-inner-item-description">
													<?php echo wp_kses_post( __( 'You have marked these categories as "Reviewed" using the checkbox in the individual category editing page.', 'writetext-ai' ) ); ?>
												</div>
											</div>
										</div>
										<div class="wtai-tooltip-content-wrap-inner-right">											
											<div class="wtai-tooltip-content-wrap-inner-item">
												<div class="wtai-tooltip-content-wrap-inner-item-title">
													<?php echo wp_kses_post( __( 'Transferred', 'writetext-ai' ) ); ?>
												</div>
												<div class="wtai-tooltip-content-wrap-inner-item-description">
													<?php echo wp_kses_post( __( 'You have transferred the text from WriteText.ai (whether edited by you or not) to WooCommerce.', 'writetext-ai' ) ); ?>
												</div>
											</div>

											<div class="wtai-tooltip-content-wrap-inner-item">
												<div class="wtai-tooltip-content-wrap-inner-item-title">
													<?php echo wp_kses_post( __( 'Show categories without activity', 'writetext-ai' ) ); ?>
												</div>
												<div class="wtai-tooltip-content-wrap-inner-item-description">
													<?php echo wp_kses_post( __( 'Select this box to see categories without any activity (i.e., generating text, editing, reviewing, and transferring to WordPress) for the past number of days as defined in the field.', 'writetext-ai' ) ); ?>
												</div>
											</div>
										</div>
									</div>

									<div class="wtai-tooltip-note-wrap">
										<?php echo wp_kses_post( __( 'Note that WriteText.ai status is based on the last action done in the category.', 'writetext-ai' ) ); ?>
									</div>
								</div>
							
							</div>
							<div class="wtai-col wtai-col-2">
								<div class="wtai-tooltip-header-wrap" >
									<div class="wtai-tooltip-header-wrap-inner">
										<div class="wtai-tooltip-header-wrap-inner-title">
											<?php echo wp_kses_post( __( 'Filter by keyword status', 'writetext-ai' ) ); ?>
										</div>
										<div class="wtai-tooltip-header-wrap-inner-description">
											<?php echo wp_kses_post( __( 'This filter lets you sort your categories based on the progress of their keyword optimization pipeline.', 'writetext-ai' ) ); ?>
										</div>
									</div>
								</div>

								<div class="wtai-tooltip-content-wrap" >
									<div class="wtai-tooltip-content-wrap-inner">
										<div class="wtai-tooltip-content-wrap-inner-item">
											<div class="wtai-tooltip-content-wrap-inner-item-title">
												<?php echo wp_kses_post( __( 'With keyword analysis', 'writetext-ai' ) ); ?>
											</div>
											<div class="wtai-tooltip-content-wrap-inner-item-description">
												<?php echo wp_kses_post( __( 'All categories where you have done AI-powered keyword analysis and currently have a keyword optimization pipeline. Within this selection, you can further filter categories with:', 'writetext-ai' ) ); ?>
											</div>
										</div>

										<div class="wtai-tooltip-content-wrap-inner-item">
											<div class="wtai-tooltip-content-wrap-inner-item-title">
												<?php echo wp_kses_post( __( '- Keyword/s not applied in text', 'writetext-ai' ) ); ?>
											</div>
											<div class="wtai-tooltip-content-wrap-inner-item-description">
												<?php echo wp_kses_post( __( 'Categories with keyword/s that are not yet applied in text.', 'writetext-ai' ) ); ?>
											</div>
										</div>

										<div class="wtai-tooltip-content-wrap-inner-item">
											<div class="wtai-tooltip-content-wrap-inner-item-title">
												<?php echo wp_kses_post( __( '- Keyword/s applied in text', 'writetext-ai' ) ); ?>
											</div>
											<div class="wtai-tooltip-content-wrap-inner-item-description">
												<?php echo wp_kses_post( __( 'Categories with keyword/s that are applied in the generated text.', 'writetext-ai' ) ); ?>
											</div>
										</div>

										<div class="wtai-tooltip-content-wrap-inner-item">
											<div class="wtai-tooltip-content-wrap-inner-item-title">
												<?php echo wp_kses_post( __( '- Keyword/s applied in text and transferred to WooCommerce', 'writetext-ai' ) ); ?>
											</div>
											<div class="wtai-tooltip-content-wrap-inner-item-description">
												<?php echo wp_kses_post( __( 'Categories with keyword/s that are used in the text transferred to WooCommerce.', 'writetext-ai' ) ); ?>
											</div>
										</div>

										<div class="wtai-tooltip-content-wrap-inner-item">
											<div class="wtai-tooltip-content-wrap-inner-item-title">
												<?php echo wp_kses_post( __( 'No keyword analysis', 'writetext-ai' ) ); ?>
											</div>
											<div class="wtai-tooltip-content-wrap-inner-item-description">
												<?php echo wp_kses_post( __( 'All categories where you have not done AI-powered keyword analysis yet, and currently do not have a keyword optimization pipeline.', 'writetext-ai' ) ); ?>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
					
					<?php
					$paged = isset( $_REQUEST['paged'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
					?>
					<input type="hidden" id="wtai-filter-paged" name="paged" value="<?php echo esc_attr( $paged ); ?>" />
					<input type="hidden" id="wtai-filter-search" name="s" value="<?php echo esc_attr( wp_unslash( _admin_search_query() ) ); ?>" />
				</form>
			   
				<?php
		}
	}

	/**
	 * Displays the table.
	 *
	 * @since 3.1.0
	 */
	public function display() {
		global $category_ids;

		$singular    = $this->_args['singular'];
		$tbody_class = array();
		if ( ! wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
			$tbody_class[] = 'no_transfer';
		}
		$this->display_tablenav( 'top' );

		$this->screen->render_screen_reader_content( 'heading_list' );

		$product_edit_nonce = wp_create_nonce( 'wtai-nonce' );

		ob_start();
		$this->display_rows_or_placeholder();
		$data_rows_html = ob_get_clean();
		?>
		<div class="outer" id="wtai-start-sticky">
			<table class="wtai-list-table wp-list-table <?php echo esc_attr( implode( ' ', $this->get_table_classes() ) ); ?>" 
			data-nonce="<?php echo esc_attr( $product_edit_nonce ); ?>" 
				data-ids="<?php echo is_array( $category_ids ) ? implode( ',', map_deep( wp_unslash( $category_ids ), 'wp_kses_post' ) ) : ''; ?>">
				<thead>
					<tr>
						<?php $this->print_column_headers(); ?>
					</tr>
				</thead>
				<tbody id="the-list"
					<?php echo ( ! empty( $tbody_class ) && is_array( $tbody_class ) ) ? 'class="' . esc_attr( implode( ' ', $tbody_class ) ) . '"' : ''; ?>
					<?php
					if ( $singular ) {
						echo esc_attr( " data-wp-lists='list:$singular'" );
					}
					?>
					>
					<?php
					echo wp_kses( $data_rows_html, wtai_kses_allowed_html() );
					?>
				</tbody>
			</table>
		</div>
		<?php
		$this->display_tablenav( 'bottom wtai-tablenav-bottom' );
	}

	/**
	 * Generates the table navigation above or below the table
	 *
	 * @param string $which Position of the tablenav: 'top' or 'bottom'.
	 */
	protected function display_tablenav( $which ) {
		if ( 'top' === $which ) {
			wp_nonce_field( 'bulk-' . $this->_args['plural'] );
		}

		if ( $this->items ) {
			$total_items = count( $this->items );
		}

		?>
		<div class="tablenav <?php echo esc_attr( $which ); ?> <?php echo ( 'bottom' === $which && 0 === $total_items ) ? 'tablenavhidden' : ''; ?>">

			<?php
			/* Start of Bulk actions */
			if ( 'top' === $which ) :
				?>
				<div class="alignleft actions bulkactions wtai-bulkactions-wrap" data-disable-bulk-action="<?php echo esc_attr( $disable_bulk_generate ); ?>" >
					<div class="wtai-bulk-action-option-wrap wtai-modal-loading <?php echo WTAI_PREMIUM ? '' : 'wtai-disable-non-pro-options-wrap'; ?>">
						<?php $this->bulk_actions( $which ); ?>
					</div>
					
					<?php
					if ( wtai_current_user_can( 'writeai_generate_text' ) || wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
						?>
						<div class="wtai-tooltip wtai-two-cols wtai-tooltip-bulk-generate-rewrite-keyword-analysis">
							<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
							<div class="wtai-tooltiptext"><div class="wtai-tooltip-arrow wtai-noshadow"></div>
							<?php
							echo '
							<div class="wtai-col wtai-col-1">
								<p class="wtai-heading">' . wp_kses_post( __( 'Full automation', 'writetext-ai' ) ) . '</p>
								<p>' . wp_kses_post( __( 'With full automation, you can streamline your entire content creation workflow for your selected categories. Automatically run keyword analysis, generate your selected texts (meta title, meta description, category description and Open Graph text), and transfer the content to WooCommerce—all in one go. Just configure your settings once, and let WriteText.ai handle the rest. Perfect for saving time and scaling content across large product catalogs.', 'writetext-ai' ) ) . '</p>
								<p class="wtai-heading">' . wp_kses_post( __( 'Bulk keyword analysis', 'writetext-ai' ) ) . '</p>
								<p>' . wp_kses_post( __( 'Start AI-powered keyword analysis for multiple categories simultaneously. WriteText.ai will generate seed keywords based on category names, primary category images, product names within each category (up to 100 selected randomly), and online research, then analyze top competitors to extract keyword ideas. Results are shown in the keyword optimization pipeline.', 'writetext-ai' ) ) . '</p>
								<p>&nbsp;</p>
								<p>&nbsp;</p>
							</div>
							<div class="wtai-col wtai-col-2">
								<p class="wtai-heading">' . wp_kses_post( __( 'Bulk generate', 'writetext-ai' ) ) . '</p>
								<p>' . wp_kses_post( __( 'Generate multiple or all text types at once for the categories you have selected.', 'writetext-ai' ) ) . '</p>
								<p class="wtai-heading">' . wp_kses_post( __( 'Bulk transfer', 'writetext-ai' ) ) . '</p>
								<p>' . wp_kses_post( __( 'Transfer content to WooCommerce. Transferring your category text will publish it live on the website.', 'writetext-ai' ) ) . '</p>						
								<p>' . wp_kses_post( __( 'Note: Any media or shortcode you have inserted in your current WooCommerce text will be overwritten when you transfer from WriteText.ai.', 'writetext-ai' ) ) . '</p>
							</div>';
							?>
							</div>
						</div>
						<?php
					} else {
						?>
						<style type="text/css" >
							.wtai-table-list-wrapper .tablenav .wtai-wp-table-list-filter{
								margin-left: 0;
							}

							.wtai-bulkactions-wrap{
								display: none!important;
							}
						</style>
						<?php
					}
					?>
				<?php
				$filtered_category_ids_hidden = '';
				if ( $this->bulk_category_ids_filter_result ) {
					$filtered_category_ids_hidden = implode( ',', $this->bulk_category_ids_filter_result );
				}
				?>
				<input type="hidden" id="wtai-bulk-filtered-category-ids" value="<?php echo esc_attr( $filtered_category_ids_hidden ); ?>" />
				</div>
				<?php
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['wtai_request_id'] ) && $this->bulk_category_ids_filter_result && 0 === $this->bulk_category_ids_filter_result[0] && 2 === $this->bulk_request_id_found ) {
					?>
					<div style="display: none;" >
						<div class="wtai-notice notice notice-error wtai-request-id-filter-not-found-notice" id="wtai-request-id-filter-not-found-notice" >
							<p><?php echo wp_kses_post( __( "The list of products you're trying to view cannot be retrieved. This may happen if the link has expired or if there's a typo in the URL. Please recheck the link. If the issue continues, the list no longer exists.", 'writetext-ai' ) ); ?></p>
						</div>
					</div>
					<?php
				}
			endif;
			/* End of Bulk actions */

			$this->extra_tablenav( $which );
			?>
			<?php
			if ( 'top' === $which ) {
				echo '<div class="wtai-comparison-pager">';
				?>
					<div class="wtai-selection-counter-wrap">
						<div class="wtai-selection-counter-inner-wrap">
							<span id="wtai-selection-counter" class="wtai-selection-counter"></span>
							<span class="wtai-selection-counter-separator"></span>
							<a href="#" id="wtai-clear-product-selections" class="wtai-clear-product-selections" ><?php echo wp_kses_post( __( 'Clear selection', 'writetext-ai' ) ); ?></a>
							<span class="wtai-selection-counter-separator"></span>
						</div>
					</div>
					<?php
					$this->pagination( $which );
					echo '</div>';
			}

			$taxonomy = $this->taxonomy;

			$tags_per_page = wtai_get_category_list_per_page();
			?>

			<input type="hidden" id="wtai-prev-current-page-number" value="<?php echo esc_attr( $this->get_pagenum() ); ?>" />
			<input type="hidden" id="wtai-next-page-number" value="<?php echo esc_attr( $this->get_pagenum() ); ?>" />
			<input type="hidden" id="wtaItemsPerPage" value="<?php echo esc_attr( $tags_per_page ); ?>" />
			<input type="hidden" id="wtaCurrentPageNumber" value="<?php echo esc_attr( $this->get_pagenum() ); ?>" />
			<input type="hidden" id="wtaActualCurrentPageNumber" value="<?php echo esc_attr( $this->get_pagenum() ); ?>" />
			<input type="hidden" id="wtai-next-prev-max-page-number" value="<?php echo esc_attr( $this->wtai_max_num_pages ); ?>" />
			<input type="hidden" id="wtaNextCategoryId" value="0" />
			<input type="hidden" id="wtaPrevCategoryId" value="0" />
			<input type="hidden" id="wtai-grid-delay-load-api-values-txt" value="<?php echo esc_attr( $this->get_load_api_values_in_grid() ? '0' : '1' ); ?>" />
			<br class="clear" />
		</div>
		<?php
	}


	/**
	 * Generates the columns for a single row of the table.
	 *
	 * @since 3.1.0
	 *
	 * @param object|array $item The current item.
	 */
	protected function single_row_columns( $item ) {
		$api_delayed_fields = array( 'wtai_page_title', 'wtai_page_description', 'wtai_category_description', 'wtai_open_graph' );

		list( $columns, $hidden, $sortable, $primary ) = $this->get_column_info();

		$category_id = $item['wtai_id'];

		$primary = 'wtai_title';
		foreach ( $columns as $column_name => $column_display_name ) {
			$classes = "$column_name column-$column_name";
			if ( $primary === $column_name ) {
				$classes .= ' has-row-actions column-primary';
			}

			if ( in_array( $column_name, $hidden, true ) ) {
				$classes .= ' hidden';
			}

			// Comments column uses HTML in the display name with screen reader text.
			// Strip tags to get closer to a user-friendly string.

			$add_tooltip_hover_class = false;

			$data = 'data-colname="' . esc_attr( wp_strip_all_tags( $column_display_name ) ) . '"';
			if ( strpos( $column_name, 'wtai_' ) !== false ) {
				$wtai_value_full = isset( $item[ $column_name . '_full' ] ) ? $item[ $column_name . '_full' ] : '';
				$wtai_value      = isset( $item[ $column_name ] ) ? $item[ $column_name ] : '';

				$data .= ' data-text="' . htmlentities( $wtai_value_full, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8' ) . '"';

				if ( $this->ends_with_dots( $wtai_value ) && ! in_array( $column_name, $api_delayed_fields, true ) ) {
					$add_tooltip_hover_class = true;
				}
			}

			$column_class = str_replace( array( 'wtai_' ), '', $column_name );

			if ( 'page_title' === $column_class || 'page_description' === $column_class || 'category_description' === $column_class || 'open_graph' === $column_class ) {
				$wp_value_full = $item[ $column_name . '_full' ];
				$wp_value      = $item[ $column_name ];

				$data .= ' data-text="' . htmlentities( $wp_value_full, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8' ) . '"';

				if ( $this->ends_with_dots( $wp_value ) && strpos( $column_name, 'wtai_' ) === false ) {
					$add_tooltip_hover_class = true;
				}
			}

			if ( $add_tooltip_hover_class ) {
				$classes .= ' tooltip_hover';
			}

			// Check if the column name has string 'wtai_' in it.
			if ( in_array( $column_name, $api_delayed_fields, true ) && ! $this->get_load_api_values_in_grid() ) {
				$classes .= ' wtai-delayed-text-load-content ';
			}

			$data .= ' data-colgrp="' . $column_class . '" ';

			$attributes = "class='$classes' $data";

			if ( 'cb' === $column_name ) {
				echo '<th scope="row" class="check-column">';
				echo wp_kses( $this->column_cb( $item ), wtai_kses_allowed_html() );
				echo '</th>';
			} elseif ( method_exists( $this, '_column_' . $column_name ) ) {
				echo wp_kses_post( call_user_func( array( $this, '_column_' . $column_name ), $item, $classes, $data, $primary ) );
			} elseif ( method_exists( $this, 'column_' . $column_name ) ) {
				echo '<td ' . wp_kses_post( $attributes ) . '>';
				echo wp_kses_post( call_user_func( array( $this, 'column_' . $column_name ), $item ) );
				echo wp_kses_post( $this->handle_row_actions( $item, $column_name, $primary ) );
				echo '</td>';
			} else {
				echo '<td ' . wp_kses_post( $attributes ) . '>';
				echo wp_kses_post( $this->column_default( $item, $column_name ) );
				echo wp_kses_post( $this->handle_row_actions( $item, $column_name, $primary ) );
				echo '</td>';
			}
		}
	}

	/**
	 * Generates the columns for a single row of the table.
	 *
	 * @param array $item Item object.
	 */
	public function column_wtai_title( $item ) {
		$taxonomy = $this->taxonomy;

		$category_id = $item['wtai_id'];

		$category_link = $item['wtai_category_link'];

		$pad = str_repeat( '&#8212; ', max( 0, $this->level ) );

		$name = apply_filters( 'term_name', $pad . ' ' . $item['term']->name, $item['term'] );

		$after_title_html = $this->get_after_title_html( $category_id );

		$title_text = '<a href="' . $category_link . '" target="_blank" class="wtai-cwe-action-title" data-category-name="' . $item['term']->name . '" >' . $name . '</a>' . $after_title_html;

		return $title_text;
	}

	/**
	 * Generates content for a single row of the table.
	 *
	 * @param object|array $item The current item.
	 * @param int          $level The current level.
	 */
	public function single_row( $item, $level = 0 ) {
		$taxonomy = $this->taxonomy;

		$tag = $item['term'];

		$this->level = $level;

		if ( $tag->parent ) {
			$count = count( get_ancestors( $tag->term_id, $taxonomy, 'taxonomy' ) );
			$level = 'level-' . $count;
		} else {
			$level = 'level-0';
		}

		$class = $level;

		global $category_ids;

		if ( ! $category_ids ) {
			$category_ids = array();
		}

		$category_ids[] = $item['wtai_id'];

		$wtai_data = isset( $item['wtai_data'] ) ? $item['wtai_data'] : '';

		echo '<tr id="wtai-table-list-' . esc_attr( $item['wtai_id'] ) . '" data-id="' . esc_attr( $item['wtai_id'] ) . '" 
				data-values=\'' . esc_attr( $wtai_data ) . '\' class="' . esc_attr( $class ) . '">';
				$this->single_row_columns( $item );
		echo '</tr>';
	}

	/** Display sub rows.
	 *
	 * @param string $taxonomy The taxonomy slug.
	 * @param array  $terms The terms to display.
	 * @param array  $children The children of the current term.
	 * @param int    $start The starting index of the terms to display.
	 * @param int    $per_page The number of terms to display per page.
	 * @param int    $count The current count of terms.
	 * @param int    $parent_term The parent term ID.
	 * @param int    $level The level of the current term.
	 */
	private function display_sub_rows( $taxonomy, $terms, &$children, $start, $per_page, &$count, $parent_term = 0, $level = 0 ) {
		$search_query = ( ! empty( $_REQUEST['s'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		$end = $start + $per_page;

		foreach ( $terms as $key => $term_data ) {
			if ( $count >= $end ) {
				break;
			}

			$term = $term_data['term'];

			if ( $term->parent !== $parent_term && empty( $search_query ) ) {
				continue;
			}

			// If the page starts in a subtree, print the parents.
			if ( $count === $start && $term->parent > 0 && empty( $search_query ) ) {
				$my_parents = array();
				$parent_ids = array();
				$p          = $term->parent;

				while ( $p ) {
					$my_parent    = get_term( $p, $taxonomy );
					$my_parents[] = $my_parent;
					$p            = $my_parent->parent;

					if ( in_array( $p, $parent_ids, true ) ) { // Prevent parent loops.
						break;
					}

					$parent_ids[] = $p;
				}

				unset( $parent_ids );

				$num_parents = count( $my_parents );

				foreach ( array_reverse( $my_parents ) as $my_parent ) {
					echo "\t";

					$parsed_term_data = $this->parse_wtai_term_data( $my_parent );
					$this->single_row( $parsed_term_data, $level - $num_parents );
					--$num_parents;
				}
			}

			if ( $count >= $start ) {
				echo "\t";

				$parsed_term_data = $this->parse_wtai_term_data( $term );
				$this->single_row( $parsed_term_data, $level );
			}

			++$count;

			unset( $terms[ $key ] );

			if ( isset( $children[ $term->term_id ] ) && empty( $search_query ) ) {
				$this->display_sub_rows( $taxonomy, $terms, $children, $start, $per_page, $count, $term->term_id, $level + 1 );
			}
		}
	}

	/**
	 * Check if last characters of a string is '...'.
	 *
	 * @param string $text Text.
	 */
	private function ends_with_dots( $text ) {
		// Check if the last three characters are '...'.
		return wtai_ends_with_ellipsis( $text );
	}

	/**
	 * Get term ids for the filter.
	 */
	public function get_filtered_category_ids() {
		$wtai_writetext_status = '';
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_writetext_status'] ) && isset( $_GET['wtai_filter_type'] ) && 'text_status' === $_GET['wtai_filter_type'] ) {
			$wtai_writetext_status = sanitize_text_field( wp_unslash( $_GET['wtai_writetext_status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}

		$wtai_writetext_keyword_opt = '';
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_writetext_keyword_opt'] ) ) {
			$wtai_writetext_keyword_opt = sanitize_text_field( wp_unslash( $_GET['wtai_writetext_keyword_opt'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}

		$wtai_writetext_custom_status = array();
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_writetext_custom_status'] ) ) {
			$wtai_writetext_custom_status = isset( $_GET['wtai_writetext_custom_status'] ) ? map_deep( wp_unslash( $_GET['wtai_writetext_custom_status'] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		}

		$wtai_writetext_fields = array();
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_writetext_fields'] ) && is_array( $_GET['wtai_writetext_fields'] ) ) {
			$wtai_writetext_fields = isset( $_GET['wtai_writetext_fields'] ) ? map_deep( wp_unslash( $_GET['wtai_writetext_fields'] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		}

		$category_ids = array();
		switch ( $wtai_writetext_status ) {
			case 'not_generated':
				$wtai_fields = isset( $wtai_writetext_fields ) && is_array( $wtai_writetext_fields ) ? $wtai_writetext_fields : array();

				if ( count( $wtai_fields ) > 0 ) {

					foreach ( $wtai_fields as $key => $field ) {
						$wtai_field = apply_filters( 'wtai_field_conversion', $field, 'category' );

						$api_params = array(
							'fields' => array( $wtai_field ),
						);

						$category_api_ids = apply_filters( 'wtai_generate_category_status', array(), $api_params );

						$category_ids = array_merge( $category_ids, $category_api_ids );
					}

					$category_ids = array_unique( $category_ids );
				}
				break;
			case 'wtai_custom_status':
				$wtai_fields = isset( $wtai_writetext_fields ) && is_array( $wtai_writetext_fields ) ? $wtai_writetext_fields : array();

				$wtai_fields_converted = array();
				foreach ( $wtai_fields as $key => $field ) {
					$wtai_fields_converted[] = apply_filters( 'wtai_field_conversion', $field, 'category' );
				}

				$has_reviewed_not_transferred = false;
				if ( in_array( 'reviewed_not_transferred', $wtai_writetext_custom_status, true ) ) {
					$wtai_writetext_custom_status_updated = array();
					foreach ( $wtai_writetext_custom_status as $wtai_custom_status ) {
						if ( 'reviewed_not_transferred' !== $wtai_custom_status ) {
							$wtai_writetext_custom_status_updated[] = $wtai_custom_status;
						}
					}

					$wtai_writetext_custom_status = $wtai_writetext_custom_status_updated;
					$has_reviewed_not_transferred = true;
				}

				$category_api_ids = array();
				if ( $wtai_writetext_custom_status ) {
					foreach ( $wtai_writetext_custom_status as $wtai_status ) {
						foreach ( $wtai_fields_converted as $field ) {
							$api_params = array(
								'status' => $wtai_status,
								'fields' => array( $field ),
							);

							$category_api_ids_init = apply_filters( 'wtai_generate_category_status', array(), $api_params );
							$category_api_ids      = array_merge( $category_api_ids, $category_api_ids_init );
						}
					}
				}

				// Lets get all reviewed category but is not transferred.
				if ( $has_reviewed_not_transferred ) {
					sleep( 1 );

					$transferred_category_ids = array();

					$api_params = array(
						'status' => 'transferred',
						'fields' => $wtai_fields_converted,
					);

					if ( $filter_date_from ) {
						$api_params['startDate'] = $filter_date_from;
					}

					if ( isset( $filter_date_to ) ) {
						$api_params['endDate'] = $filter_date_to;
					}

					$transferred_category_ids = apply_filters( 'wtai_generate_category_status', array(), $api_params );

					// Get reviewed category.
					sleep( 1 );

					$reviewed_category_ids = array();

					$api_params = array(
						'status' => 'reviewed',
						'fields' => $wtai_fields_converted,
					);

					if ( $filter_date_from ) {
						$api_params['startDate'] = $filter_date_from;
					}

					if ( isset( $filter_date_to ) ) {
						$api_params['endDate'] = $filter_date_to;
					}

					$reviewed_category_ids = apply_filters( 'wtai_generate_category_status', array(), $api_params );

					if ( $transferred_category_ids ) {
						$final_reviewed_category_ids = array();
						foreach ( $reviewed_category_ids as $reviewed_category_id ) {
							if ( ! in_array( $reviewed_category_id, $transferred_category_ids, true ) ) {
								$final_reviewed_category_ids[] = $reviewed_category_id;
							}
						}

						$category_api_ids = array_merge( $category_api_ids, $final_reviewed_category_ids );
					} else {
						$category_api_ids = array_merge( $category_api_ids, $reviewed_category_ids );
					}
				}

				if ( $category_api_ids ) {
					$category_ids = array_unique( $category_api_ids );
				} else {
					$category_ids = array( -1 );
				}

				break;
			case 'no_activity':
				$last_no_activity = isset( $_GET['no_activity_days'] ) ? intval( $_GET['no_activity_days'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $last_no_activity ) ) {
					$filter_date_from = gmdate( 'Y-m-d', strtotime( "-{$last_no_activity} days" ) ) . ' 00:00:00';
					$current_date     = gmdate( 'Y-m-d' );
					$filter_date_to   = $current_date . ' 23:59:59';
				}

				if ( $filter_date_from || $filter_date_to ) {
					$no_activity_query_args = array(
						'taxonomy'   => $this->taxonomy, // Replace 'your_taxonomy' with your actual taxonomy.
						'hide_empty' => false, // Include terms even if they do not have any posts.
						'number'     => 0, // Fetch all terms.
						'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
							'relation' => 'AND',
							array(
								'key'     => 'wtai_last_activity_date',
								'value'   => $filter_date_from,
								'compare' => '>=',
								'type'    => 'DATE',
							),
							array(
								'key'     => 'wtai_last_activity_date',
								'value'   => $filter_date_to,
								'compare' => '<=',
								'type'    => 'DATE',
							),
						),
						'orderby'    => 'meta_value',            // Order by meta value.
						'meta_key'   => 'wtai_last_activity_date', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'order'      => 'ASC',
					);

					$no_activity_result = new WP_Term_Query( $no_activity_query_args );

					$no_activity_term_ids = array();
					if ( ! empty( $no_activity_result->terms ) ) {
						$no_activity_term_ids = wp_list_pluck( $no_activity_result->terms, 'term_id' );
					}

					$no_activity_missing_query_args = array(
						'taxonomy'         => $this->taxonomy, // Replace with your actual taxonomy.
						'hide_empty'       => false, // Include terms even if they do not have any posts.
						'number'           => 0, // Fetch all terms.
						'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
							'relation' => 'OR', // Use 'OR' to match either condition.
							array(
								'key'     => 'wtai_last_activity_date',
								'compare' => 'NOT EXISTS', // Condition for meta key not existing.
							),
							array(
								'key'     => 'wtai_last_activity_date',
								'value'   => '', // Condition for meta key existing but being blank.
								'compare' => '=', // '=' to match exactly blank values.
							),
						),
						'orderby'          => 'term_id', // Order by term_id.
						'order'            => 'ASC', // Ascending order.
						'suppress_filters' => true,
					);

					$no_activity_missing_result = new WP_Term_Query( $no_activity_missing_query_args );
					if ( ! empty( $no_activity_missing_result->terms ) ) {
						$no_activity_term_ids = array_merge( $no_activity_term_ids, wp_list_pluck( $no_activity_missing_result->terms, 'term_id' ) );
					}

					if ( $no_activity_term_ids ) {
						$category_ids = $no_activity_term_ids;
					} else {
						$category_ids = array( -1 );
					}
				}

				break;
		} // End of switch.

		// Filter by keyword state.
		$wtai_writetext_keyword_opt = '';
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_writetext_keyword_opt'] ) && isset( $_GET['wtai_filter_type'] ) && 'keyword_status' === $_GET['wtai_filter_type'] ) {
			$wtai_writetext_keyword_opt = sanitize_text_field( wp_unslash( $_GET['wtai_writetext_keyword_opt'] ) ); // phpcs:ignore WordPress.Security.NonceVerification

			if ( 'with_keyword_opt' === $wtai_writetext_keyword_opt ) {
				$ko_statuses = array();
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['wtai_writetext_keyword_opt_state'] ) && is_array( $_GET['wtai_writetext_keyword_opt_state'] ) ) {
					$ko_statuses = isset( $_GET['wtai_writetext_keyword_opt_state'] ) ? map_deep( wp_unslash( $_GET['wtai_writetext_keyword_opt_state'] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				}

				$ko_record_ids = apply_filters( 'wtai_get_record_keyword_optimization_states', array(), 'category', $ko_statuses, '' );

				if ( $ko_record_ids ) {
					// If post__in is set, then we need to intersect the product ids.
					if ( $category_ids ) {
						$category_ids = array_intersect( $category_ids, $ko_record_ids );
					} else {
						$category_ids = $ko_record_ids;
					}
				} else {
					$category_ids = array( -1 ); // Lets force to 0 results.
				}
			} elseif ( 'no_keyword_opt' === $wtai_writetext_keyword_opt ) {
				// Get product ids with keyword state flagged_for_rewrite and auto_rewrite and then exclude them from the post__in.
				$ko_record_ids = apply_filters( 'wtai_get_record_keyword_optimization_states', array(), 'category', array( 'for_generation', 'generated', 'published' ), '' );

				if ( $ko_record_ids ) {
					if ( $category_ids ) {
						$category_ids = array_diff( $category_ids, $ko_record_ids );
					} else {
						// Add in post__not_in or intersect if post__in is set.
						$category_ids = $ko_record_ids;
					}
				}
			}
		}

		// Keyword state.
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_filter_templates_select'] ) && isset( $_GET['wtai_filter_template'] ) && 'templates' === $_GET['wtai_filter_type'] ) {
			// phpcs:ignore WordPress.Security.NonceVerification
			$filter_template = isset( $_GET['wtai_filter_template'] ) ? sanitize_text_field( wp_unslash( $_GET['wtai_filter_template'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

			$field_converted   = array();
			$field_converted[] = apply_filters( 'wtai_field_conversion', $filter_template, 'category' );

			// phpcs:ignore WordPress.Security.NonceVerification
			$selected_template_id = isset( $_GET['wtai_filter_templates_select'] ) ? sanitize_text_field( wp_unslash( $_GET['wtai_filter_templates_select'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

			if ( 'no_template' === $selected_template_id ) {
				$selected_template_id = '00000000-0000-0000-0000-000000000000';
			}

			$api_params = array(
				'fields'     => $field_converted,
				'templateId' => $selected_template_id,
			);

			if ( $language_code ) {
				$api_params['language'] = $language_code;
			}

			$template_category_ids = apply_filters( 'wtai_generate_category_status', array(), $api_params );

			if ( $template_category_ids ) {
				if ( $category_ids ) {
					$category_ids = array_intersect( $category_ids, $template_category_ids );
				} else {
					$category_ids = $template_category_ids;
				}
			} else {
				$category_ids = array( -1 );
			}
		}

		$filter_results = array(
			'category_ids'                 => $category_ids,
			'wtai_writetext_status'        => $wtai_writetext_status,
			'wtai_writetext_keyword_opt'   => $wtai_writetext_keyword_opt,
			'wtai_writetext_custom_status' => $wtai_writetext_custom_status,
			'wtai_writetext_fields'        => $wtai_writetext_fields,
		);

		return $filter_results;
	}

	/**
	 * Get sorted term IDs.
	 *
	 * @param string $orderby Order by.
	 * @param string $order   Order.
	 *
	 * @return array
	 */
	public function get_sorted_term_ids( $orderby = 'name', $order = 'asc' ) {
		$orderby_args = array(
			'taxonomy'   => $this->taxonomy, // Replace with your actual taxonomy.
			'hide_empty' => false, // Include terms even if they do not have any posts.
			'number'     => 0, // Fetch all terms.
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'OR',
				array(
					'key'     => trim( wp_unslash( $orderby ) ),
					'value'   => '',
					'compare' => '!=',
				),
				array(
					'key'     => trim( wp_unslash( $orderby ) ),
					'compare' => 'NOT EXISTS',
				),
			),
			'orderby'    => 'name', // Order by name to fetch all terms, we'll sort manually.
			'order'      => 'asc',
		);

		$orderby_args_result = new WP_Term_Query( $orderby_args );

		$term_ids = array();
		if ( ! empty( $orderby_args_result->terms ) ) {
			$terms = $orderby_args_result->terms;

			// Get meta values for sorting.
			$terms_array = array();
			foreach ( $terms as $term ) {
				$custom_meta_value = get_term_meta( $term->term_id, trim( wp_unslash( $orderby ) ), true );
				$custom_meta_value = $custom_meta_value ? $custom_meta_value : 0;

				$terms_array[] = array(
					'term_id' => $term->term_id,
					'value'   => $custom_meta_value,
				);
			}

			// Custom sorting function.
			if ( 'desc' === $order ) {
				usort(
					$terms_array,
					function ( $a, $b ) {
						return $b['value'] <=> $a['value']; // Descending order.
					}
				);
			} else {
				usort(
					$terms_array,
					function ( $a, $b ) {
						return $a['value'] <=> $b['value']; // Ascending order.
					}
				);
			}

			$term_ids = wp_list_pluck( $terms_array, 'term_id' );
		}

		return $term_ids;
	}

	/**
	 * Add custom sorting for WooCommerce product categories
	 *
	 * @param array $clauses The query clauses.
	 * @param array $taxonomy The taxonomy.
	 * @param array $args The query arguments.
	 *
	 * @return array
	 */
	public function add_custom_wtai_sorting( $clauses, $taxonomy, $args ) {
		if ( in_array( 'product_cat', $taxonomy, true ) && isset( $args['wtai_custom_term_sort'] ) && is_array( $args['wtai_custom_term_sort'] ) ) {
			$clauses['orderby'] = 'ORDER BY FIELD( t.term_id, ' . implode( ',', $args['wtai_custom_term_sort'] ) . ')';
			$clauses['order']   = '';
		}

		return $clauses;
	}

	/**
	 * Get after title html.
	 *
	 * @param int $category_id Category ID.
	 */
	public function get_after_title_html( $category_id ) {
		// Set in progress ids.
		$ko_processing_product_ids = $this->get_wtai_ko_pending_ids();

		if ( is_array( $ko_processing_product_ids ) && in_array( $category_id, $ko_processing_product_ids, true ) ) {
			$ko_status_html = '<span class="wtai-ko-grid-status-text wtai-ko-grid-status-in-progress">' . __( 'Keyword analysis currently in progress', 'writetext-ai' ) . '</span>';
		} else {
			$ko_status_html = '<span class="wtai-ko-grid-status-text"></span>';
		}

		$after_title_html = '<div class="wtai-ko-grid-status-wrap" >' . $ko_status_html . '</div>';

		return $after_title_html;
	}

	/**
	 * Set the checkbox element
	 *
	 * @param array $items Items.
	 */
	public function column_cb( $items ) {
		$wp_pending_bulk_ids = $this->get_wtai_pending_ids();

		$user_bulk_product_ids     = array();
		$user_transfer_product_ids = array();
		$disabled                  = '';
		$checked                   = '';

		// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
		if ( is_array( $wp_pending_bulk_ids ) && in_array( $items['wtai_id'], $wp_pending_bulk_ids ) ) {
			$disabled = 'disabled';

			// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
			if ( $user_bulk_product_ids && in_array( $items['wtai_id'], $user_bulk_product_ids ) ) {
				$checked = 'checked';
			}

			// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
			if ( $user_transfer_product_ids && in_array( $items['wtai_id'], $user_transfer_product_ids ) ) {
				$checked = 'checked';
			}
		}

		$ko_processing_product_ids = $this->get_wtai_ko_pending_ids();

		// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict
		if ( is_array( $ko_processing_product_ids ) && in_array( $items['wtai_id'], $ko_processing_product_ids ) ) {
			$disabled = 'disabled';
			$checked  = '';
		}

		$checkox = '<input type="checkbox" class="wtai-cwe-selected" data-post-id="' . $items['wtai_id'] . '" ' . $disabled . ' ' . $checked . ' />';

		return $checkox;
	}

	/**
	 * Get record IDs filter from params
	 *
	 * @return array Array of product IDs.
	 */
	public function get_record_id_filter_from_params() {
		$has_filter_data   = false;
		$filter_record_ids = array();

		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['wtai_bulk_category_ids'] ) ) {
			// Sanitize and explode the parameter to get an array of product IDs.
			$filter_record_ids = explode( ',', sanitize_text_field( wp_unslash( $_GET['wtai_bulk_category_ids'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
			$filter_record_ids = wtai_filter_empty_values( $filter_record_ids );

			// Make filter_record_ids is array of integers.
			$filter_record_ids = array_map( 'intval', $filter_record_ids );

			$has_filter_data = true;
		} elseif ( isset( $_GET['wtai_request_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$request_id = sanitize_text_field( wp_unslash( $_GET['wtai_request_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification

			// Reuse product bulk endpoint to get the request data.
			$request_data = apply_filters( 'wtai_generate_product_bulk', array(), $request_id );

			if ( $request_data ) {
				$generate_status = isset( $_GET['wtai_generate_status'] ) ? sanitize_text_field( wp_unslash( $_GET['wtai_generate_status'] ) ) : 'success'; // phpcs:ignore WordPress.Security.NonceVerification

				$completed_ids       = $request_data['completedIds'] ? $request_data['completedIds'] : array();
				$failed_ids          = $request_data['failedIds'] ? $request_data['failedIds'] : array();
				$queued_ids          = $request_data['queuedIds'] ? $request_data['queuedIds'] : array();
				$running_ids         = $request_data['runningIds'] ? $request_data['runningIds'] : array();
				$failed_transfer_ids = $request_data['failedTransferIds'] ? $request_data['failedTransferIds'] : array();
				$skipped_ids         = $request_data['skippedIds'] ? $request_data['skippedIds'] : array();
				$bulk_status         = $request_data['status'] ? $request_data['status'] : '';

				if ( 'success' === $generate_status ) {
					$filter_record_ids = $completed_ids;

					// Remove failed ids from filter product ids.
					if ( $failed_ids ) {
						$filter_record_ids = array_diff( $filter_record_ids, $failed_ids );
					}

					// Remove failed transfer ids from filter product ids.
					if ( $failed_transfer_ids ) {
						$filter_record_ids = array_diff( $filter_record_ids, $failed_transfer_ids );
					}

					// Remove skipped ids from filter product ids.
					if ( $skipped_ids ) {
						$filter_record_ids = array_diff( $filter_record_ids, $skipped_ids );
					}
				} elseif ( 'failed' === $generate_status ) {
					if ( 'Pending' === $bulk_status || 'Running' === $bulk_status || 'Cancelling' === $bulk_status || 'Cancelled' === $bulk_status ) {
						$filter_record_ids = $failed_ids;
					} elseif ( 'Completed' === $bulk_status || 'Failed' === $bulk_status || 'TimedOut' === $bulk_status ) {
						if ( $failed_ids ) {
							$filter_record_ids = array_merge( $filter_record_ids, $failed_ids );
						}
						if ( $queued_ids ) {
							$filter_record_ids = array_merge( $filter_record_ids, $queued_ids );
						}
						if ( $running_ids ) {
							$filter_record_ids = array_merge( $filter_record_ids, $running_ids );
						}
					}
				} elseif ( 'failed-transfer' === $generate_status ) {
					$filter_record_ids = $failed_transfer_ids;
				} elseif ( 'skipped' === $generate_status ) {
					$filter_record_ids = $skipped_ids;
				}

				if ( 404 === intval( $request_data['http_header'] ) ) {
					$this->bulk_request_id_found = 2;
				} else {
					$this->bulk_request_id_found = 1;
				}
			} else {
				$this->bulk_request_id_found = 2;
			}

			$has_filter_data = true;
		}

		if ( $has_filter_data && ! $filter_record_ids ) {
			$filter_record_ids = array( 0 );
		}

		return $filter_record_ids;
	}
}
