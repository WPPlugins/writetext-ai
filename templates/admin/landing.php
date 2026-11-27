<?php
/**
 * Minimal landing page template.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$is_grid_visited_for_the_first_time = get_option( 'wtai_is_grid_visited_for_the_first_time', '' );
$wtai_backend_link                  = trailingslashit( WTAI_BACKEND_LINK ) . 'webshop/' . rawurlencode( (string) wtai_get_site_uid() );

if ( 'yes' !== $is_grid_visited_for_the_first_time ) {
	// Send statistics to API.
	do_action( 'wtai_record_installation_statistics', 'Visited grid after setup', 0 );

	// Remove old CRON events.
	wtai_remove_old_cron_events();

	// Set grid visited for the first time.
	update_option( 'wtai_is_grid_visited_for_the_first_time', 'yes' );
}
?>
<?php require WTAI_ABSPATH . 'templates/admin/partials/admin-header.php'; ?>
<div class="wrap wtai-landing-page-wrap">
	<div class="wtai-landing-page">
		<section class="wtai-landing-page__intro" aria-labelledby="wtai-landing-page-title">
			<img class="wtai-landing-page__icon" src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/wtai-landing-icon.svg' ) ); ?>" alt="" width="62" height="61">
			<h1 id="wtai-landing-page-title" class="wtai-landing-page__headline"><?php echo esc_html__( 'Welcome to WriteText.ai 5.0', 'writetext-ai' ); ?></h1>
			<p class="wtai-landing-page__description"><?php echo esc_html__( 'WriteText.ai has fully moved into one centralized platform. This plugin now works as a connector between your store and the platform, where all enrichment, generation, and publishing happen.', 'writetext-ai' ); ?></p>
			<?php if ( $rest_connection_ready ) : ?>
				<p class="wtai-landing-page__actions">
					<a class="button button-primary wtai-landing-page__button" href="<?php echo esc_url( $wtai_backend_link ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Return to WriteText.ai', 'writetext-ai' ); ?></a>
				</p>
			<?php else : ?>
				<div class="notice notice-error inline" role="alert">
					<p><?php echo esc_html__( 'WriteText.ai couldn’t verify the WooCommerce API connection. A WordPress administrator can retry it before syncing.', 'writetext-ai' ); ?></p>
				</div>
				<?php if ( $pending_rest_connection && wtai_current_user_can( 'manage_options' ) ) : ?>
					<form class="wtai-landing-page__actions" method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=write-text-ai' ) ); ?>">
						<?php wp_nonce_field( 'wtai-retry-rest-connection-' . $pending_rest_connection['url_id'], 'wtai_retry_rest_connection' ); ?>
						<button type="submit" class="button button-primary wtai-landing-page__button"><?php echo esc_html__( 'Retry API connection', 'writetext-ai' ); ?></button>
					</form>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<section class="wtai-landing-page__settings" aria-label="<?php echo esc_attr__( 'API access settings', 'writetext-ai' ); ?>">
			<?php
			$wtai_settings_form_action   = admin_url( 'admin.php?page=write-text-ai-settings' );
			$wtai_settings_redirect_page = 'write-text-ai';
			$wtai_api_access_card_class  = 'wtai-api-access-card--landing';
			require WTAI_ABSPATH . 'templates/admin/partials/api-access-card.php';
			?>
		</section>
	</div>
</div>
<?php if ( ! empty( $show_sync_products_popup ) ) : ?>
	<div class="wtai-sync-products-modal" role="dialog" aria-modal="true" aria-labelledby="wtai-sync-products-modal-title">
		<div class="wtai-sync-products-modal__dialog">
			<button type="button" class="wtai-sync-products-modal__close" aria-label="<?php echo esc_attr__( 'Close', 'writetext-ai' ); ?>">
				<img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/ic_outline-close.svg' ) ); ?>" alt="" width="16" height="16">
			</button>
			<div class="wtai-sync-products-modal__image">
				<img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/sync-products.svg' ) ); ?>" alt="" width="210" height="210">
			</div>
			<div class="wtai-sync-products-modal__content">
				<h2 id="wtai-sync-products-modal-title"><?php echo esc_html__( 'Your webshop is connected', 'writetext-ai' ); ?></h2>
				<p><?php echo esc_html__( "Your webshop is now connected to WriteText.ai. You'll be redirected back to the platform, where you can sync your products and start enriching, generating, and publishing your product content.", 'writetext-ai' ); ?></p>
				<div class="wtai-sync-products-modal__actions">
					<button type="button" class="button wtai-sync-products-modal__later"><?php echo esc_html__( 'Stay here', 'writetext-ai' ); ?></button>
					<a class="button button-primary" data-wtai-auto-return href="<?php echo esc_url( $wtai_backend_link ); ?>">
						<?php
						/* translators: %d: seconds remaining before returning to WriteText.ai. */
						echo esc_html( sprintf( __( 'Return to WriteText.ai (%ds)', 'writetext-ai' ), 15 ) );
						?>
					</a>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>
<?php require WTAI_ABSPATH . 'templates/admin/footer.php'; ?>
