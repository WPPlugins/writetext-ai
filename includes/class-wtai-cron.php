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
		add_action( 'wp', array( $this, 'schedule_midnight_event' ) );
		add_action( 'wtai_daily_keyword_optimization_image_sync', array( $this, 'daily_keyword_optimization_image_sync' ) );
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

		return $schedules;
	}

	/**
	 * Schedule midnight event.
	 */
	public function schedule_midnight_event() {
		if ( ! wp_next_scheduled( 'wtai_daily_keyword_optimization_image_sync' ) ) {
			// Schedule the event at tomorrow midnight.
			$timestamp = strtotime( 'tomorrow midnight' );

			wp_schedule_event( $timestamp, 'wtai_daily_midnight', 'wtai_daily_keyword_optimization_image_sync' );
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
}

global $wtai_cron;
$wtai_cron = new WTAI_Cron();
