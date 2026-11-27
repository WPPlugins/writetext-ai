<?php
/**
 * Standalone regression fixture for Category_Transfer_Request.
 *
 * @package WriteTextAI
 */

/**
 * Lightweight Category_Transfer_Request regression fixture.
 */
class Category_Transfer_Request {

	/**
	 * Provide the get json params regression fixture.
	 *
	 * @return mixed Fixture result.
	 */
	public function get_json_params() {
		return array(
			'type'        => 'Category',
			'storeId'     => 'example.test',
			'language'    => 'en-US',
			'isAutomatic' => false,
			'records'     => array(
				array(
					'id'       => '42',
					'fields'   => array( 'category page title', 'category page description' ),
					'imageIds' => array(),
				),
			),
		);
	}
}
