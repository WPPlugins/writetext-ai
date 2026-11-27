<?php
/**
 * Standalone regression fixture for Transfer_Request.
 *
 * @package WriteTextAI
 */

/**
 * Lightweight Transfer_Request regression fixture.
 */
class Transfer_Request {

	/**
	 * Provide the get json params regression fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_json_params() {
		global $image_ids;
		return array(
			'type'        => 'Product',
			'storeId'     => 'example.test',
			'language'    => 'en-US',
			'isAutomatic' => false,
			'records'     => array(
				array(
					'id'       => '243936',
					'fields'   => array(),
					'imageIds' => $image_ids,
				),
			),
		);
	}
}
