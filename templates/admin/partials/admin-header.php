<?php
/**
 * Shared WriteText.ai admin header.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<header class="wtai-admin-header">
	<img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/logo_writetext.svg' ) ); ?>" alt="<?php echo esc_attr__( 'WriteText.ai', 'writetext-ai' ); ?>" width="203" height="38">
</header>
