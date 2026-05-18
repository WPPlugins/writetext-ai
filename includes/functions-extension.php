<?php
/**
 * Helper function for WTAI extension
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Get extension review popup html
 *
 * @param int    $product_id             Product ID.
 * @param string $current_field_type     Current field.
 * @param array  $extension_reviews_data Extension reviews data.
 *
 * @return string
 */
function wtai_get_extension_review_popup_html( $product_id = 0, $current_field_type = '', $extension_reviews_data = array() ) {
	if ( ! $product_id || ! $current_field_type || ! $extension_reviews_data ) {
		return;
	}

	$allowed_statuses = array( 1, 2, 3 );

	$current_field_to_api_key = apply_filters( 'wtai_field_conversion', trim( $current_field_type ), 'product' );

	// Lets check if the current field is in the extension reviews data.
	$popupinfo_html       = '';
	$popupinfo_items_html = '';

	$wtai_date_format = get_option( 'date_format' );
	$wtai_time_format = get_option( 'time_format' );

	$additional_content_class = '';
	if ( wtai_has_user_role_access( 'writetext_ai_viewer' ) ) {
		$additional_content_class = ' wtai-extension-review-has-submit-btn';
	}

	$statuses_found = array();
	foreach ( $extension_reviews_data as $extension_review_data ) {
		$created_by = $extension_review_data['createdByUserName'];
		if ( isset( $extension_review_data['createdByName'] ) && '' !== $extension_review_data['createdByName'] ) {
			$created_by = $extension_review_data['createdByName'];
		}

		$created_date = $extension_review_data['date'];
		$comment      = $extension_review_data['comment'];
		$id           = $extension_review_data['id'];

		$created_date_timestamp = strtotime( get_date_from_gmt( $created_date, 'Y-m-d H:i:s' ) );
		$created_date_formatted = sprintf(
		/* translators: %1$s: date, %2$s: time */
			__( '%1$s at %2$s', 'writetext-ai' ),
			date_i18n( $wtai_date_format, $created_date_timestamp ),
			date_i18n( $wtai_time_format, $created_date_timestamp )
		);

		$fields = $extension_review_data['fields'];
		$fields = $extension_review_data['fields'];
		foreach ( $fields as $field_data ) {
			$field_type = $field_data['field'];
			$status     = intval( $field_data['status'] );

			if ( $current_field_to_api_key === $field_type && in_array( $status, $allowed_statuses, true ) ) {
				$statuses_found[] = $status;

				$status_label = '';
				if ( 1 === $status ) {
					$status_label = __( 'For rewrite', 'writetext-ai' );
				}

				if ( 2 === $status ) {
					$status_label = __( 'For fact checking', 'writetext-ai' );
				}

				if ( 3 === $status ) {
					$status_label = __( 'For rewrite', 'writetext-ai' ) . ' / ' . __( 'For fact checking', 'writetext-ai' );
				}

				$form_html = '<div class="wtai-status-popup-info-content ' . esc_attr( $additional_content_class ) . '">
							<div class="wtai-d-flex flex-nowrap">
								<label>' . __( 'Reviewed by', 'writetext-ai' ) . '</label>
								<span class="reviewedby">' . $created_by . '</span>
							</div>
							<div class="wtai-d-flex flex-nowrap">
								<label>' . __( 'Date', 'writetext-ai' ) . '</label>
								<span class="date">' . $created_date_formatted . '</span>
							</div>
							<div class="wtai-d-flex flex-nowrap">
								<label>' . __( 'Status', 'writetext-ai' ) . '</label>
								<span class="date">' . $status_label . '</span>
							</div>
							<div class="wtai-d-flex flex-dir-col">
								<label>' . __( 'Comments', 'writetext-ai' ) . '</label>
								<span class="comments">' . wp_kses_post( nl2br( $comment ) ) . '</span>

								<input type="hidden" class="wtai-ext-review-id" value="' . esc_attr( $id ) . '" />
								<input type="hidden" class="wtai-ext-review-status" value="' . esc_attr( $status ) . '" />
							</div>
						</div>';

				$popupinfo_items_html .= $form_html;
			}
		}
	}

	if ( $popupinfo_items_html ) {
		$popupinfo_html  = '<div class="wtai-status-popup-info"><div class="wtai-status-popup-info-main" ><div class="wtai-status-popup-info-items-wrap" >';
		$popupinfo_html .= $popupinfo_items_html;
		$popupinfo_html .= '</div>';

		if ( ! wtai_has_user_role_access( 'writetext_ai_viewer' ) ) {
			$popupinfo_html .= '<div class="wtai-extension-review-btn-wrap wtai-btn-wrap">
								<button type="button" class="wtai-btn-done button button-primary wtai-submit-extension-review-btn" data-type="' . $current_field_type . '" data-product-id="' . $product_id . '" >' . __( 'Done', 'writetext-ai' ) . '</button>
							</div>';
		}

		$popupinfo_html .= '</div></div>';
	}

	$statuses_found = array_unique( $statuses_found );

	$status_label_global = '';
	if ( in_array( 3, $statuses_found, true ) || ( in_array( 1, $statuses_found, true ) && in_array( 2, $statuses_found, true ) ) ) {
		$status_label_global = __( 'For rewrite', 'writetext-ai' ) . ' / ' . __( 'For fact checking', 'writetext-ai' );
	} elseif ( in_array( 1, $statuses_found, true ) ) {
		$status_label_global = __( 'For rewrite', 'writetext-ai' );
	} elseif ( in_array( 2, $statuses_found, true ) ) {
		$status_label_global = __( 'For fact checking', 'writetext-ai' );
	}

	$output = array(
		'popupinfo_html'      => $popupinfo_html,
		'status_label_global' => $status_label_global,
		'statuses_found'      => $statuses_found,
	);

	return $output;
}

/**
 * Get review extension language.
 */
function wtai_get_review_extension_language() {
	$lang_attributes = get_language_attributes();

	$pattern = '/lang="([^"]*)"/'; // Regular expression pattern to match any string inside lang="".
	preg_match( $pattern, $lang_attributes, $matches ); // Perform the regex match.

	$language_code = '';
	if ( isset( $matches[1] ) ) {
		$language_code = $matches[1];
	}

	return $language_code;
}
