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
