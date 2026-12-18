<?php
/**
 * Aggregate WooCommerce product sales without exporting order or customer records.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Aggregate native WooCommerce order line amounts into public catalog rankings.
 */
class WTAI_Llms_Rankings {
	const MAX_PRODUCT_ROWS  = 20000;
	const MAX_CATEGORY_ROWS = 20000;

	/**
	 * Identify the authoritative native WooCommerce order store without scanning it.
	 *
	 * @return string
	 */
	public static function storage() {
		if ( ! class_exists( 'WC_Data_Store' ) ) {
			return '';
		}
		$class = WC_Data_Store::load( 'order' )->get_current_class_name();
		if ( 'WC_Order_Data_Store_CPT' === $class ) {
			return 'posts';
		}
		if ( 'Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStore' === $class ) {
			return 'hpos';
		}
		return '';
	}

	/**
	 * Return requested revenue windows and public facts for ranked product candidates.
	 *
	 * @param WTAI_Llms_Catalog $catalog Resolved catalog scope.
	 * @param string            $storage WooCommerce storage mode.
	 * @param int               $limit Requested top product count.
	 * @param bool              $want_categories Include 90-day category totals.
	 * @param bool              $want_products Include product candidates for both windows.
	 * @return array
	 */
	public static function get( $catalog, $storage, $limit, $want_categories, $want_products ) {
		$now      = time();
		$start    = $now - 90 * DAY_IN_SECONDS;
		$currency = (string) get_option( 'woocommerce_currency' );
		$factor   = self::minor_unit_factor( $currency );
		$rankings = array(
			'currency'   => '' !== $currency ? $currency : null,
			'asOf'       => gmdate( 'Y-m-d\TH:i:s\Z', $now ),
			'last90Days' => array(
				'status'      => 'unavailable',
				'windowStart' => gmdate( 'Y-m-d\TH:i:s\Z', $start ),
			),
			'allTime'    => array( 'status' => 'unavailable' ),
		);
		$facts    = array();
		if ( ! $storage || ! $factor ) {
			return array( $rankings, $facts );
		}

		$events = self::revenue_events( $storage );
		$recent = self::get_window( $catalog, $events, $currency, $factor, $start, $now );
		if ( null !== $recent ) {
			$rankings['last90Days']['status'] = 'complete';
			if ( $want_categories ) {
				$categories = self::category_totals( $recent['totals'], $factor );
				if ( null === $categories ) {
					$rankings['last90Days']['status'] = 'unavailable';
				} else {
					$rankings['last90Days']['categories'] = $categories;
				}
			}
			if ( $want_products && 'complete' === $rankings['last90Days']['status'] ) {
				$rankings['last90Days']['products'] = self::rank_products( $catalog, $recent['totals'], $factor, $limit, $facts );
			}
		}

		if ( $want_products ) {
			$all = self::get_window( $catalog, $events, $currency, $factor, null, $now );
			if ( null !== $all ) {
				$rankings['allTime'] = array(
					'status'      => 'complete',
					'windowStart' => $all['earliest'] ? gmdate( 'Y-m-d\TH:i:s\Z', strtotime( $all['earliest'] . ' UTC' ) ) : null,
					'products'    => self::rank_products( $catalog, $all['totals'], $factor, 2 * $limit, $facts ),
				);
			}
		} else {
			unset( $rankings['allTime'] );
		}

		return array( $rankings, array_filter( $facts ) );
	}

	/**
	 * Read sales and refund events from the configured source of truth, with no customer columns.
	 *
	 * @param string $storage WooCommerce storage mode.
	 * @return string Prepared SQL.
	 */
	private static function revenue_events( $storage ) {
		global $wpdb;
		$statuses     = array_unique( array_merge( wc_get_is_paid_statuses(), array( 'refunded' ) ) );
		$statuses     = array_map(
			static function ( $status ) {
				return 'wc-' . $status;
			},
			$statuses
		);
		$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

		if ( 'hpos' === $storage ) {
			$table = $wpdb->prefix . 'wc_orders';
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Native table and generated status placeholders.
			return $wpdb->prepare(
				"SELECT sold.id, sold.date_created_gmt AS event_date, sold.currency, NULL AS refund_amount, 0 AS is_refund
				 FROM {$table} sold WHERE sold.type = 'shop_order' AND sold.status IN ({$placeholders})
				 UNION ALL
				 SELECT refund.id, refund.date_created_gmt, sold.currency, -refund.total_amount, 1
				 FROM {$table} refund INNER JOIN {$table} sold ON sold.id = refund.parent_order_id
				 WHERE refund.type = 'shop_order_refund' AND refund.status IN ('wc-completed', 'publish')
				 AND sold.type = 'shop_order' AND sold.status IN ({$placeholders})",
				array_merge( $statuses, $statuses )
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- WordPress table identifiers and generated status placeholders.
		return $wpdb->prepare(
			"SELECT sold.ID AS id, sold.post_date_gmt AS event_date,
				(SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = sold.ID AND meta_key = '_order_currency' ORDER BY meta_id LIMIT 1) AS currency,
				NULL AS refund_amount, 0 AS is_refund
			 FROM {$wpdb->posts} sold WHERE sold.post_type = 'shop_order' AND sold.post_status IN ({$placeholders})
			 UNION ALL
			 SELECT refund.ID, refund.post_date_gmt,
				(SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = sold.ID AND meta_key = '_order_currency' ORDER BY meta_id LIMIT 1),
				(SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = refund.ID AND meta_key = '_refund_amount' ORDER BY meta_id LIMIT 1), 1
			 FROM {$wpdb->posts} refund INNER JOIN {$wpdb->posts} sold ON sold.ID = refund.post_parent
			 WHERE refund.post_type = 'shop_order_refund' AND refund.post_status IN ('wc-completed', 'publish')
			 AND sold.post_type = 'shop_order' AND sold.post_status IN ({$placeholders})",
			array_merge( $statuses, $statuses )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	}

	/**
	 * Confirm data coverage and calculate the net line sales in one requested window.
	 *
	 * @param WTAI_Llms_Catalog $catalog Store catalog scope.
	 * @param string            $events Prepared event SQL.
	 * @param string            $currency Store base currency.
	 * @param int               $factor Currency minor units per major unit.
	 * @param int|null          $start Window start in UTC seconds, or null for all time.
	 * @param int               $end Window end in UTC seconds.
	 * @return array|null
	 */
	private static function get_window( $catalog, $events, $currency, $factor, $start, $end ) {
		global $wpdb;
		$items   = $wpdb->prefix . 'woocommerce_order_items';
		$meta    = $wpdb->prefix . 'woocommerce_order_itemmeta';
		$after   = $start ? $wpdb->prepare( 'AND events.event_date >= %s', gmdate( 'Y-m-d H:i:s', $start ) ) : '';
		$before  = $wpdb->prepare( 'events.event_date <= %s', gmdate( 'Y-m-d H:i:s', $end ) );
		$valid   = "{$before} {$after}";
		$invalid = $wpdb->prepare( '(events.event_date IS NULL OR events.event_date < %s)', '1000-01-01 00:00:00' );

		// Reconcile the full refund (including tax, shipping and fees) so a manually entered
		// amount with no attributable product lines cannot silently look like complete data.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Native identifiers and prepared date/subquery fragments.
		$coverage = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT MIN(events.event_date) AS earliest,
				 MAX(CASE WHEN {$invalid} OR events.currency IS NULL OR events.currency <> %s
					OR (events.is_refund = 1 AND (
						events.refund_amount IS NULL OR events.refund_amount < 0
						OR ABS(events.refund_amount + COALESCE((
							SELECT SUM(CAST(amount.meta_value AS DECIMAL(30,8))) FROM {$items} item
							INNER JOIN {$meta} amount ON amount.order_item_id = item.order_item_id
							WHERE item.order_id = events.id AND
								((item.order_item_type IN ('line_item', 'fee') AND amount.meta_key IN ('_line_total', '_line_tax'))
								OR (item.order_item_type = 'shipping' AND amount.meta_key IN ('cost', 'total_tax')))
						), 0)) >= %f
					)) THEN 1 ELSE 0 END) AS incomplete
				 FROM ({$events}) events WHERE ({$valid}) OR {$invalid}",
				$currency,
				0.5 / $factor
			)
		);
		if ( ! $coverage || ! empty( $wpdb->last_error ) || ! empty( $coverage->incomplete ) ) {
			return null;
		}
		if ( empty( $coverage->earliest ) ) {
			return array(
				'earliest' => null,
				'totals'   => array(),
			);
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT CAST(COALESCE(product.meta_value, '0') AS UNSIGNED) AS id,
					SUM(CAST(total.meta_value AS DECIMAL(30,8))) AS net,
					MAX(CASE WHEN total.meta_value IS NULL OR total.meta_value NOT REGEXP '^-?[0-9]+([.][0-9]+)?$'
						OR (events.is_refund = 1 AND CAST(total.meta_value AS DECIMAL(30,8)) > 0) THEN 1 ELSE 0 END) AS incomplete
				 FROM ({$events}) events
				 INNER JOIN {$items} item ON item.order_id = events.id AND item.order_item_type = 'line_item'
				 LEFT JOIN {$meta} product ON product.order_item_id = item.order_item_id AND product.meta_key = '_product_id'
				 LEFT JOIN {$meta} total ON total.order_item_id = item.order_item_id AND total.meta_key = '_line_total'
				 WHERE {$valid} GROUP BY id LIMIT %d",
				self::MAX_PRODUCT_ROWS + 1
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! is_array( $rows ) || ! empty( $wpdb->last_error ) || count( $rows ) > self::MAX_PRODUCT_ROWS ) {
			return null;
		}

		$totals = array();
		foreach ( $rows as $row ) {
			if ( ! empty( $row->incomplete ) || ( ! $row->id && 0.0 !== (float) $row->net ) ) {
				return null;
			}
			$id = $catalog->localized_id( (int) $row->id, 'product' );
			if ( $id ) {
				$totals[ $id ] = ( $totals[ $id ] ?? 0 ) + (float) $row->net;
			}
		}

		return array(
			'earliest' => $coverage->earliest,
			'totals'   => $totals,
		);
	}

	/**
	 * Aggregate revenue into current localized category IDs including category ancestors.
	 *
	 * @param array $product_totals Product amounts.
	 * @param int   $factor Minor unit factor.
	 * @return array|null
	 */
	private static function category_totals( $product_totals, $factor ) {
		$totals    = array();
		$ancestors = array();
		foreach ( array_chunk( array_keys( $product_totals ), 250 ) as $ids ) {
			$terms = wp_get_object_terms( $ids, 'product_cat', array( 'fields' => 'all_with_object_id' ) );
			if ( is_wp_error( $terms ) ) {
				return null;
			}
			$memberships = array();
			foreach ( $terms as $term ) {
				$id = (int) $term->term_id;
				if ( ! isset( $ancestors[ $id ] ) ) {
					$ancestors[ $id ] = array_merge( array( $id ), get_ancestors( $id, 'product_cat', 'taxonomy' ) );
				}
				foreach ( $ancestors[ $id ] as $category_id ) {
					$memberships[ $term->object_id ][ $category_id ] = true;
				}
			}
			foreach ( $memberships as $product_id => $category_ids ) {
				foreach ( $category_ids as $category_id => $unused ) {
					$totals[ $category_id ] = ( $totals[ $category_id ] ?? 0 ) + $product_totals[ $product_id ];
				}
			}
			if ( count( $totals ) > self::MAX_CATEGORY_ROWS ) {
				return null;
			}
		}

		return self::rows( $totals, $factor );
	}

	/**
	 * Validate ranked candidates before applying the limit.
	 *
	 * @param WTAI_Llms_Catalog $catalog Store catalog scope.
	 * @param array             $totals Product amounts.
	 * @param int               $factor Minor unit factor.
	 * @param int               $limit Candidate limit.
	 * @param array             $facts Reusable product facts, keyed by ID.
	 * @return array
	 */
	private static function rank_products( $catalog, $totals, $factor, $limit, &$facts ) {
		$ranked = array();
		foreach ( array_chunk( self::rows( $totals, $factor ), 100 ) as $batch ) {
			_prime_post_caches( array_map( 'intval', array_column( $batch, 'id' ) ), true, true );
			foreach ( $batch as $row ) {
				if ( $row['netRevenueMinor'] <= 0 ) {
					return $ranked;
				}
				$id = (int) $row['id'];
				if ( ! array_key_exists( $id, $facts ) ) {
					$facts[ $id ] = $catalog->product( $id );
				}
				if ( $facts[ $id ] ) {
					$ranked[] = $row;
					if ( count( $ranked ) >= $limit ) {
						return $ranked;
					}
				}
			}
		}
		return $ranked;
	}

	/**
	 * Convert and sort amounts by revenue, then by stable numeric ID.
	 *
	 * @param array $totals Amounts by provider ID, in major units.
	 * @param int   $factor Currency factor.
	 * @return array
	 */
	private static function rows( $totals, $factor ) {
		$rows = array();
		foreach ( $totals as $id => $net ) {
			$rows[] = array(
				'id'              => (string) $id,
				'netRevenueMinor' => (int) round( $net * $factor ),
			);
		}
		usort(
			$rows,
			static function ( $left, $right ) {
				$by_revenue = $right['netRevenueMinor'] <=> $left['netRevenueMinor'];
				return 0 !== $by_revenue ? $by_revenue : ( (int) $left['id'] <=> (int) $right['id'] );
			}
		);
		return $rows;
	}

	/**
	 * Use the ISO currency scale independently of the shop's display precision.
	 *
	 * @param string $currency Base currency.
	 * @return int
	 */
	private static function minor_unit_factor( $currency ) {
		if ( ! isset( get_woocommerce_currencies()[ $currency ] ) || ! preg_match( '/\A[A-Z]{3}\z/', $currency ) ) {
			return 0;
		}
		if ( in_array( $currency, explode( ' ', 'BIF CLP DJF GNF ISK JPY KMF KRW PYG RWF UGX UYI VND VUV XAF XOF XPF' ), true ) ) {
			return 1;
		}
		if ( in_array( $currency, array( 'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND' ), true ) ) {
			return 1000;
		}
		return in_array( $currency, array( 'CLF', 'UYW' ), true ) ? 10000 : 100;
	}
}
