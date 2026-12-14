<?php
/**
 * WriteText.ai mark for the admin cards.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wtai_mark_width  = ! empty( $is_linking ) ? 54 : 65;
$wtai_mark_height = ! empty( $is_linking ) ? 40 : 48;
$wtai_mark_asset  = ! empty( $is_linking ) ? 'admin-writetext-mark-small.svg' : 'admin-writetext-mark.svg';
?>
<img class="wtai-admin-mark" src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/' . $wtai_mark_asset ) ); ?>" alt="" width="<?php echo esc_attr( $wtai_mark_width ); ?>" height="<?php echo esc_attr( $wtai_mark_height ); ?>">
