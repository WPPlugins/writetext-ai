<?php
/**
 * Standalone content-transfer diagnostic regressions using the existing boundary.
 *
 * @package WriteTextAI
 */

// Reuse the existing isolated WordPress boundary and its regression checks.
require __DIR__ . '/transfer-read-result-smoke.php';
require __DIR__ . '/fixtures/class-transfer-logging-test-rest.php';

/**
 * Normalize diagnostic fixture text.
 *
 * @param string $value Input text.
 * @return string
 */
function sanitize_text_field( $value ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Implements the isolated sanitizer without WordPress bootstrap.
	return trim( str_replace( array( "\r", "\n" ), ' ', strip_tags( $value ) ) );
}
/**
 * Encode diagnostic fixtures without WordPress.
 *
 * @param mixed $value Input data.
 * @return string
 */
function wp_json_encode( $value ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Implements the isolated WordPress JSON boundary.
	return json_encode( $value );
}

/**
 * Read the fixture category without a database.
 *
 * @param int    $id Category ID.
 * @param string $taxonomy Taxonomy.
 * @return object|false
 */
function get_term( $id, $taxonomy ) {
	return 'product_cat' === $taxonomy && empty( $GLOBALS['fixture_category_missing'] ) ? (object) array( 'term_id' => $id ) : false;
}
/**
 * Simulate the category write boundary.
 *
 * @return bool
 */
function wtai_save_category_field_value() {
	return ! empty( $GLOBALS['fixture_category_write_ok'] );
}
/** Record no fixture activities. */
function wtai_record_category_last_activity() {}
/** Perform no external SEO cleanup. */
function wtai_clean_up_yoast_term_indexable() {}

$logging_rest = new Transfer_Logging_Test_Rest();
$image_ids    = array( '1903' );
$image_result = array();
$read_result  = new WP_Error(
	'wtai_authorization_denied',
	array(
		'resource' => 'generated_text',
		'status'   => 403,
	)
);
$response     = $logging_rest->transfer( $request )->data;
$outcome      = $logging_rest->outcomes()[0];
if ( 'wtai_authorization_denied' !== $outcome['reason'] || 403 !== $outcome['status'] || '243936' !== $outcome['recordId'] || 'generated_text' !== $outcome['resource'] || 'writextai-rest-transfer.log' !== $outcome['file'] || array( '243936' ) !== $response['failed'] ) {
	throw new RuntimeException( 'Generated-text failure diagnostics or response changed.' );
}
$logging_rest->entries = array();
$image_result          = new WP_Error(
	'wtai_authorization_denied',
	array(
		'resource' => 'image_alt_text',
		'status'   => 401,
	)
);
$read_result           = array();
$logging_rest->transfer( $request );
$outcome = $logging_rest->outcomes()[0];
if ( 'image_alt_text' !== $outcome['resource'] || 401 !== $outcome['status'] ) {
	throw new RuntimeException( 'Image-alt failure diagnostics missing.' );
}
$logging_rest->entries = array();
$image_result          = array();
$logging_rest->transfer( $request );
if ( 'no_generated_content_for_requested_fields' !== $logging_rest->outcomes()[0]['reason'] ) {
	throw new RuntimeException( 'Empty generated content skip reason missing.' );
}
$logging_rest->entries = array();
$image_ids             = array();
$logging_rest->transfer( $request );
if ( 'no_fields_or_images_requested' !== $logging_rest->outcomes()[0]['reason'] ) {
	throw new RuntimeException( 'Empty selection skip reason missing.' );
}
$logging_rest->entries          = array();
$GLOBALS['fixture_post_status'] = 'trash';
$logging_rest->transfer( $request );
if ( 'record_missing_or_trashed' !== $logging_rest->outcomes()[0]['reason'] ) {
	throw new RuntimeException( 'Unavailable-record reason missing.' );
}
$logging_rest->entries         = array();
$logging_rest->logging_enabled = false;
$logging_rest->transfer( $request );
if ( array() !== $logging_rest->entries ) {
	throw new RuntimeException( 'Disabled logging wrote diagnostics.' );
}
echo "Content transfer outcome logging smoke tests passed.\n";

$logging_rest->logging_enabled       = true;
$category_request                    = new class() {
	/**
	 * Read a selected category-field transfer.
	 *
	 * @return array
	 */
	public function get_json_params() {
		return array(
			'type'        => 'Category',
			'storeId'     => 'example.test',
			'language'    => 'en-US',
			'isAutomatic' => false,
			'records'     => array(
				array(
					'id'     => '42',
					'fields' => array( 'page_title' ),
				),
			),
		);
	}
};
$GLOBALS['fixture_category_content'] = array(
	42 => array(
		'page_title' => array(
			array(
				'id'    => 'text-id',
				'value' => 'private-generated-content',
			),
		),
	),
);
$GLOBALS['fixture_filters']['wtai_generate_category_text']        = static function () {
	return $GLOBALS['fixture_category_content'];
};
$GLOBALS['fixture_filters']['wtai_stored_generate_category_text'] = static function () {
	return array( 'http_header' => 200 );
};
$logging_rest->entries = array();
$logging_rest->transfer( $category_request );
$outcome = $logging_rest->outcomes()[0];
if ( 'wtai_category_field_write_failed' !== $outcome['reason'] || 'category_meta_title' !== $outcome['resource'] || 409 !== $outcome['status'] || false !== strpos( wp_json_encode( $outcome ), 'private-generated-content' ) ) {
	throw new RuntimeException( 'Category persistence failure diagnostics incorrect or leaked content.' );
}
$GLOBALS['fixture_category_content'] = array();
$logging_rest->entries               = array();
$logging_rest->transfer( $category_request );
if ( 'no_generated_content_for_requested_fields' !== $logging_rest->outcomes()[0]['reason'] ) {
	throw new RuntimeException( 'Category empty-content skip reason missing.' );
}
$GLOBALS['fixture_category_missing'] = true;
$logging_rest->entries               = array();
$logging_rest->transfer( $category_request );
if ( 'record_missing_or_trashed' !== $logging_rest->outcomes()[0]['reason'] ) {
	throw new RuntimeException( 'Missing category failure reason missing.' );
}
echo "Category transfer outcome logging checks passed.\n";

/** Perform no fixture WordPress actions. */
function do_action() {}
/** Save no merchant content in the fixture. */
function wtai_save_on_the_field() {}

$logging_rest->entries          = array();
$GLOBALS['fixture_post_status'] = 'publish';
$image_ids                      = array();
$image_result                   = array();
$read_result                    = array(
	'243936' => array(
		'page_title' => array(
			array(
				'id'    => 'text-id',
				'value' => 'private-product-content',
			),
		),
	),
);
$GLOBALS['fixture_filters']['wtai_stored_generate_text'] = static function () {
	return array( 'http_header' => 503 );
};
$product_write_request                                   = new class() extends Transfer_Request {
	/**
	 * Select a generated product field for publishing.
	 *
	 * @return array
	 */
	public function get_json_params() {
		$data                         = parent::get_json_params();
		$data['records'][0]['fields'] = array( 'page_title' );
		return $data;
	}
};
$logging_rest->transfer( $product_write_request );
$outcome = $logging_rest->outcomes()[0];
if ( 'wtai_generated_text_write_failed' !== $outcome['reason'] || 503 !== $outcome['status'] || 'generated_text' !== $outcome['resource'] || false !== strpos( wp_json_encode( $outcome ), 'private-product-content' ) ) {
	throw new RuntimeException( 'Product publish failure must log HTTP status without generated content.' );
}
$logging_rest->entries = array();
$image_ids             = array( '1903' );
$read_result           = array();
$image_result          = array(
	array(
		'imageId' => '1903',
		'altText' => array(
			'id'    => 'alt-id',
			'value' => 'private-image-caption',
		),
	),
);
$GLOBALS['fixture_filters']['wtai_save_alt_text_for_image_batch_api'] = static function () {
	return array( 'http_header' => 502 );
};
$logging_rest->transfer( $request );
$outcome = $logging_rest->outcomes()[0];
if ( 'wtai_image_alt_text_write_failed' !== $outcome['reason'] || 502 !== $outcome['status'] || 'image_alt_text' !== $outcome['resource'] || false !== strpos( wp_json_encode( $outcome ), 'private-image-caption' ) ) {
	throw new RuntimeException( 'Alt-text publish failure must log HTTP status without captions.' );
}
echo "Transfer publish HTTP diagnostics checks passed.\n";
