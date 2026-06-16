<?php
/**
 * First visit notice template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! wtai_is_grid_visited_for_the_first_time() ) {
	return;
}

$is_grid_visited_for_the_first_time = get_option( 'wtai_is_grid_visited_for_the_first_time', '' );

if ( 'yes' !== $is_grid_visited_for_the_first_time ) {
	// Send statistics to API.
	do_action( 'wtai_record_installation_statistics', 'Visited grid after setup', 0 );

	// Remove old CRON events.
	wtai_remove_old_cron_events();
}

$seo_from_setup = get_option( 'wtai_seo_activated_from_wtai_setup', '' );

// Set grid visited for the first time.
update_option( 'wtai_is_grid_visited_for_the_first_time', 'yes' );

// Lets display the welcome notice.
if ( 1 === intval( $seo_from_setup ) ) {
	$seo_from_setup_status = get_option( 'wtai_seo_activated_from_wtai_setup_status', '' );
	$installation_source   = get_option( 'wtai_installation_source', '' );
	$seo_list              = wtai_get_list_of_seoplugin();
	$seo_plugin_name       = isset( $seo_list[ $installation_source ]['short_name'] ) ? $seo_list[ $installation_source ]['short_name'] : '';

	if ( wtai_is_seo_plugin_missing_or_not_supported( $installation_source ) || '' === $seo_plugin_name ) {
		return;
	}

	$wtai_nonce = wp_create_nonce( 'wtai-first-visit-notice-nonce' );
	?>
	<div class="wtai-first-visit-notice wtai-notice notice-success is-dismissible" 
		data-nonce="<?php echo esc_attr( $wtai_nonce ); ?>" >
		<p>
			<?php
			if ( 'not_installed' === $seo_from_setup_status ) {
				/* translators: %s is the name of the SEO plugin. */
				echo wp_kses( sprintf( __( '%s has been successfully installed and activated. Click on any product to get started.', 'writetext-ai' ), $seo_plugin_name ), 'post' );
			} else {
				/* translators: %s is the name of the SEO plugin. */
				echo wp_kses( sprintf( __( '%s has been successfully activated. Click on any product to get started.', 'writetext-ai' ), $seo_plugin_name ), 'post' );
			}
			?>
		</p>
		
		<button type="button" class="notice-dismiss">
			<span class="screen-reader-text"><?php echo esc_html__( 'Dismiss this notice.', 'writetext-ai' ); ?></span>
		</button>
	</div>
<?php } ?>
