<?php
/**
 * Standalone SEO refresh fixture.
 *
 * @package WriteText
 */

/** Request-isolated fixture service using production token selection. */
class WTAI_Seo_Store_Info_Service extends WTAI_API_Services {
	/**
	 * Start another fixture request without bypassing token selection.
	 *
	 * @return void
	 */
	public function next_request() {
		$this->seo_store_info_attempted = false;
	}

	/**
	 * Set an outbound budget for transport regression checks.
	 *
	 * @param float $deadline Outbound deadline.
	 */
	public function set_refresh_deadline( $deadline ) {
		$this->api_request_deadline = $deadline;
	}
}
