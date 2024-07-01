<?php
/**
 * Ads metabox template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! WTAI_TRANSLATION_ONGOING ) {
	return;
}

if ( wtai_is_current_locale_en() ) {
	return;
}

echo '<div class="notice notice-error is-dismissible wta-lang-error-notice" style="text-align: left;" >
    <p>' . wp_kses( __( 'Notice: Translation of plugin help text and labels is ongoing. Please stay tuned.', 'writetext-ai' ), 'post' ) . '</p>
</div>';
