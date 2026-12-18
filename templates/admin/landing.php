<?php
/**
 * First-time and returning connector welcome screens.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( 'yes' !== get_option( 'wtai_is_grid_visited_for_the_first_time', '' ) ) {
	do_action( 'wtai_record_installation_statistics', 'Visited welcome page', 0 );
	wtai_remove_old_cron_events();
	update_option( 'wtai_is_grid_visited_for_the_first_time', 'yes' );
}

// The live configuration points to the webshop list.
$platform_base = preg_replace( '#/webshops/?$#', '', WTAI_BACKEND_LINK );
$platform_url  = trailingslashit( $platform_base ) . 'webshop/' . rawurlencode( (string) wtai_get_site_uid() ) . '?startSync=1';

// This page suppresses WordPress admin_notices. Render only our own notices.
wtai_display_plugin_update_notice( true );
$service_alert = apply_filters( 'wtai_get_service_alert', array() );
?>
<main class="wtai-admin-screen wtai-admin-screen--connected">
	<?php if ( $show_api_access ) : ?>
		<?php require WTAI_ABSPATH . 'templates/admin/partials/api-access-card.php'; ?>
	<?php else : ?>
		<section class="wtai-admin-card" aria-labelledby="wtai-admin-title">
			<div class="wtai-admin-card__intro">
				<?php require WTAI_ABSPATH . 'templates/admin/partials/admin-header.php'; ?>
				<div class="wtai-admin-card__copy">
					<h1 id="wtai-admin-title"<?php echo $show_setup_complete ? '' : ' class="wtai-admin-copy-inter"'; ?>>
						<?php if ( $show_setup_complete ) : ?>
							<?php esc_html_e( 'Setup complete.', 'writetext-ai' ); ?><br>
						<?php endif; ?>
						<?php esc_html_e( 'Welcome to WriteText.ai', 'writetext-ai' ); ?>
					</h1>
					<?php if ( ! $rest_connection_ready ) : ?>
						<div class="wtai-admin-feedback" role="alert">
							<?php
							esc_html_e( 'WriteText.ai couldn’t connect to your webshop.', 'writetext-ai' );
							if ( $can_retry_rest_connection ) {
								/* translators: %s: Retry API connection button label. */
								echo ' ' . wp_kses_post( sprintf( __( 'Select %s to try again.', 'writetext-ai' ), '<strong>' . esc_html__( 'Retry API connection', 'writetext-ai' ) . '</strong>' ) );
							} elseif ( $site_uid && ! $can_manage_api_access ) {
								echo ' ' . esc_html__( 'A WordPress administrator can retry the connection.', 'writetext-ai' );
							}
							?>
						</div>
					<?php elseif ( $rest_connection_updated ) : ?>
						<div class="wtai-admin-feedback is-success" role="status">
							<?php esc_html_e( 'WriteText.ai updated your webshop’s connection settings.', 'writetext-ai' ); ?><br>
							<?php
							/* translators: %s: Start generating text button label. */
							echo wp_kses_post( sprintf( __( 'Select %s to return to the WriteText.ai platform.', 'writetext-ai' ), '<strong>' . esc_html__( 'Start generating text', 'writetext-ai' ) . '</strong>' ) );
							?>
						</div>
					<?php endif; ?>
					<p<?php echo $show_setup_complete ? ' class="wtai-admin-copy-inter"' : ''; ?>><?php esc_html_e( 'This plugin keeps your webshop connected to WriteText.ai, where you can generate text, enrich product attributes, optimize keywords, and publish to sales channels. To do all this, WriteText.ai first needs to fetch your products, categories, and attributes. After that, daily sync automatically fetches updates to your products, categories, and attributes, and detects any new products and categories added to your catalog. You can turn this on or off in your WriteText.ai platform settings.', 'writetext-ai' ); ?></p>
				</div>
			</div>

			<div class="wtai-welcome-actions">
				<?php if ( $rest_connection_ready ) : ?>
					<div class="wtai-welcome-actions__start">
						<a class="wtai-admin-button wtai-admin-button--start wtai-admin-button--icon-link" href="<?php echo esc_url( $platform_url ); ?>" target="_blank" rel="noopener noreferrer" data-wtai-start-generating-text>
							<span><?php esc_html_e( 'Start generating text', 'writetext-ai' ); ?></span>
							<span class="wtai-admin-button__icon" aria-hidden="true">
								<img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/admin-open-link-white.svg' ) ); ?>" alt="">
							</span>
						</a>
						<p><?php esc_html_e( 'Clicking this button takes you to the WriteText.ai platform.', 'writetext-ai' ); ?></p>
					</div>
				<?php elseif ( $can_retry_rest_connection ) : ?>
					<form method="post" action="<?php echo esc_url( $dashboard_url ); ?>" data-wtai-retry-connection>
						<?php wp_nonce_field( 'wtai-retry-rest-connection-' . $site_uid, 'wtai_retry_rest_connection' ); ?>
						<button type="submit" class="wtai-admin-button">
							<span class="wtai-admin-button__label"><?php esc_html_e( 'Retry API connection', 'writetext-ai' ); ?></span>
						</button>
					</form>
					<span class="screen-reader-text" role="status" data-wtai-retry-progress="<?php esc_attr_e( 'Retrying API connection…', 'writetext-ai' ); ?>"></span>
				<?php endif; ?>

				<?php if ( $authorized_user ) : ?>
					<p>
						<?php
						$api_user = '<strong>' . esc_html( $authorized_user->display_name . ' (' . $authorized_user->user_email . ')' ) . '</strong>';
						/* translators: %s: The name and email of the authorized WordPress user. */
						echo wp_kses_post( sprintf( __( 'WriteText.ai uses the WordPress user %s for API access.', 'writetext-ai' ), $api_user ) );
						if ( $can_manage_api_access && $show_setup_complete ) {
							/* translators: %s: Link to change the authorized WordPress user. */
							echo ' ' . wp_kses_post( sprintf( __( 'You can come back here anytime to %s.', 'writetext-ai' ), '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'change the user', 'writetext-ai' ) . '</a>' ) );
						} elseif ( $can_manage_api_access ) {
							/* translators: %s: Link to change the authorized WordPress user. */
							echo ' ' . wp_kses_post( sprintf( __( 'You can %s anytime.', 'writetext-ai' ), '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'change the assigned user', 'writetext-ai' ) . '</a>' ) );
						}
						?>
					</p>
				<?php elseif ( $can_manage_api_access ) : ?>
					<p><a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Select WordPress user for API access', 'writetext-ai' ); ?></a></p>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>
	<?php require WTAI_ABSPATH . 'templates/admin/footer.php'; ?>
	<?php if ( ! empty( $service_alert['text'] ) ) : ?>
		<div class="wtai-service-alert" data-expires="<?php echo esc_attr( $service_alert['expires'] ); ?>">
			<div class="wtai-outage-panel" id="wtai-outage-panel">
				<span class="wtai-outage-icon" aria-hidden="true">!</span>
				<div class="wtai-outage-content">
					<div class="wtai-outage-body" role="status">
						<?php
						$allowed_tags = array_fill_keys( array( 'p', 'hr', 'sub', 'span', 'br', 'strong', 'em', 'u' ), array() );
						echo wp_kses( wpautop( $service_alert['text'] ), $allowed_tags );
						?>
					</div>
					<button type="button" class="wtai-outage-hide" aria-controls="wtai-outage-panel">
						<?php esc_html_e( 'Hide', 'writetext-ai' ); ?>
						<span aria-hidden="true">&rsaquo;</span>
					</button>
				</div>
			</div>
			<button type="button" class="wtai-outage-expand" aria-controls="wtai-outage-panel" aria-label="<?php echo esc_attr( __( 'Show outage notice', 'writetext-ai' ) ); ?>" hidden>
				<span class="wtai-outage-icon" aria-hidden="true">!</span>
			</button>
		</div>
	<?php endif; ?>
</main>
