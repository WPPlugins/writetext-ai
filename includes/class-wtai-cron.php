<?php
/**
 * WTA CRON functions.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * WTAI Product dashboard class.
 */
class WTAI_Cron extends WTAI_Init {
	/**
	 * Constructor.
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
	 * Initialize hooks.
	 */
	public function init_hooks() {
		add_filter( 'cron_schedules', array( $this, 'custom_cron_schedules' ) );
		add_action( 'init', array( $this, 'schedule_custom_events' ) );
		add_action( 'wtai_daily_keyword_optimization_image_sync', array( $this, 'daily_keyword_optimization_image_sync' ) );
		add_action( 'wtai_daily_auto_transfer_process_sync', array( $this, 'daily_auto_transfer_process_sync' ) );
		add_action( 'wtai_daily_new_products_tagging_process_sync', array( $this, 'daily_new_products_tagging_process_sync' ) );
		add_action( 'wtai_daily_auto_transfer_process_retry_sync', array( $this, 'daily_auto_transfer_process_retry_sync' ) );
		add_action( 'wtai_daily_auto_transfer_process_schedule', array( $this, 'daily_auto_transfer_process_schedule' ) );
		add_action( 'wtai_daily_new_products_tagging_process_schedule', array( $this, 'daily_new_products_tagging_process_schedule' ) );
	}

	/**
	 * Custom cron schedules.
	 *
	 * @param array $schedules Schedules.
	 */
	public function custom_cron_schedules( $schedules ) {
		if ( ! isset( $schedules['wtai_daily_midnight'] ) ) {
			$schedules['wtai_daily_midnight'] = array(
				'interval' => 86400, // 24 hours in seconds.
				'display'  => __( 'Every Day at Midnight', 'writetext-ai' ),
			);
		}

		// Add thirty minute schedule for retry process.
		if ( ! isset( $schedules['wtai_thirty_minutes'] ) ) {
			$schedules['wtai_thirty_minutes'] = array(
				'interval' => 1800, // 30 minutes in seconds.
				'display'  => __( 'Every 30 Minutes', 'writetext-ai' ),
			);
		}

		return $schedules;
	}

	/**
	 * Daily auto transfer process schedule.
	 */
	public function daily_auto_transfer_process_schedule() {
		if ( ! wp_next_scheduled( 'wtai_daily_auto_transfer_process_sync' ) ) {
			$auto_transfer_time  = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_time' );
			$auto_transfer_time .= ':00';

			// Convert the time string to a timestamp in the site's local timezone.
			$site_timestamp = strtotime( $auto_transfer_time );

			// Get the site's timezone offset in seconds.
			$timezone_offset = get_option( 'gmt_offset' ) * 3600;

			// Adjust the timestamp to UTC by subtracting the timezone offset.
			$utc_timestamp = $site_timestamp - $timezone_offset;

			// Format the UTC timestamp to a readable date/time (in UTC).
			$utc_time = gmdate( 'H:i:s', $utc_timestamp );

			$gmt_date     = get_gmt_from_date( current_time( 'mysql' ) ); // Converts local time to GMT date.
			$current_time = strtotime( $gmt_date ); // Converts GMT date to timestamp.

			$time_schedule = strtotime( 'today ' . $utc_time, $current_time );

			if ( $current_time > $time_schedule ) {
				$time_schedule = strtotime( 'tomorrow ' . $utc_time, $current_time );
			}

			wp_schedule_event( $time_schedule, 'daily', 'wtai_daily_auto_transfer_process_sync' );
		}

		// Schedule a retry event if the auto transfer process is not completed every thirty minutes.
		if ( ! wp_next_scheduled( 'wtai_daily_auto_transfer_process_retry_sync' ) ) {
			wp_schedule_event( time(), 'wtai_thirty_minutes', 'wtai_daily_auto_transfer_process_retry_sync' );
		}
	}

	/**
	 * Daily new products tagging process schedule.
	 */
	public function daily_new_products_tagging_process_schedule() {
		if ( ! wp_next_scheduled( 'wtai_daily_new_products_tagging_process_sync' ) ) {
			$new_products_tagging_time  = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_time' );
			$new_products_tagging_time .= ':00';

			// Convert the time string to a timestamp in the site's local timezone.
			$site_timestamp = strtotime( $new_products_tagging_time );

			// Get the site's timezone offset in seconds.
			$timezone_offset = get_option( 'gmt_offset' ) * 3600;

			// Adjust the timestamp to UTC by subtracting the timezone offset.
			$utc_timestamp = $site_timestamp - $timezone_offset;

			// Format the UTC timestamp to a readable date/time (in UTC).
			$utc_time = gmdate( 'H:i:s', $utc_timestamp );

			$gmt_date     = get_gmt_from_date( current_time( 'mysql' ) ); // Converts local time to GMT date.
			$current_time = strtotime( $gmt_date ); // Converts GMT date to timestamp.

			$time_schedule = strtotime( 'today ' . $utc_time, $current_time );

			if ( $current_time > $time_schedule ) {
				$time_schedule = strtotime( 'tomorrow ' . $utc_time, $current_time );
			}

			wp_schedule_event( $time_schedule, 'daily', 'wtai_daily_new_products_tagging_process_sync' );
		}
	}

	/**
	 * Schedule custom events.
	 */
	public function schedule_custom_events() {
		if ( 5 === intval( get_option( 'wtai_installation_step', 1 ) ) ) {
			if ( ! wp_next_scheduled( 'wtai_daily_keyword_optimization_image_sync' ) ) {
				$midnight_time = '00:00:00';

				// Convert the time string to a timestamp in the site's local timezone.
				$site_timestamp = strtotime( $midnight_time );

				// Get the site's timezone offset in seconds.
				$timezone_offset = get_option( 'gmt_offset' ) * 3600;

				// Adjust the timestamp to UTC by subtracting the timezone offset.
				$utc_timestamp = $site_timestamp - $timezone_offset;

				// Format the UTC timestamp to a readable date/time (in UTC).
				$utc_time = gmdate( 'H:i:s', $utc_timestamp );

				$gmt_date     = get_gmt_from_date( current_time( 'mysql' ) ); // Converts local time to GMT date.
				$current_time = strtotime( $gmt_date ); // Converts GMT date to timestamp.

				$time_schedule = strtotime( 'today ' . $utc_time, $current_time );

				if ( $current_time > $time_schedule ) {
					$time_schedule = strtotime( 'tomorrow ' . $utc_time, $current_time );
				}

				wp_schedule_event( $time_schedule, 'wtai_daily_midnight', 'wtai_daily_keyword_optimization_image_sync' );
			}

			// Schedule the auto transfer process.
			$this->daily_auto_transfer_process_schedule();

			// Schedule the new products tagging process.
			$this->daily_new_products_tagging_process_schedule();
		}
	}

	/**
	 * Daily keyword optimization image sync.
	 */
	public function daily_keyword_optimization_image_sync() {
		// Set DOING CRON flag.
		define( 'WTAI_DOING_WP_CRON', true );

		do_action( 'wtai_process_keyword_analysis_image_sync' );
	}

	/**
	 * Daily auto transfer process sync.
	 */
	public function daily_auto_transfer_process_sync() {
		// Set DOING CRON flag.
		define( 'WTAI_DOING_WP_CRON', true );
		define( 'WTAI_DOING_WP_CRON_AUTO_TRANSFER', true );

		do_action( 'wtai_daily_auto_transfer_process', 'daily' );
	}

	/**
	 * Daily auto transfer process retry.
	 */
	public function daily_auto_transfer_process_retry_sync() {
		// Set DOING CRON flag.
		define( 'WTAI_DOING_WP_CRON', true );
		define( 'WTAI_DOING_WP_CRON_AUTO_TRANSFER', true );

		do_action( 'wtai_daily_auto_transfer_process_retry', 'retry' );
	}

	/**
	 * Daily new products tagging process sync.
	 */
	public function daily_new_products_tagging_process_sync() {
		// Set DOING CRON flag.
		define( 'WTAI_DOING_WP_CRON', true );

		do_action( 'wtai_daily_new_products_tagging_process' );
	}
}

global $wtai_cron;
$wtai_cron = new WTAI_Cron();
