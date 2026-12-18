<?php
/**
 * Intent tooltip template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$record_type = wtai_get_current_page_type();

if ( 'category' === $record_type ) {
	echo '<p>' . wp_kses_post( __( "Search intent refers to the purpose behind a user's search query—what they're looking to achieve. By default, commercial intent is selected as recommended for category pages.", 'writetext-ai' ) ) . '</p>';
} else {
	echo '<p>' . wp_kses_post( __( "Search intent refers to the purpose behind a user's search query—what they're looking to achieve. By default, transactional intent is selected as recommended for product pages.", 'writetext-ai' ) ) . '</p>';
}
