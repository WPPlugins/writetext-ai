<?php
/**
 * WriteText.ai webshop linking and SEO selection.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_token_expired = wtai_is_token_expired();
$needs_api_region = ! wtai_has_api_base_url() && wtai_is_token_active();

if ( $get_current_step > 4 && ! $is_token_expired && ! $needs_api_region ) {
	wp_safe_redirect( admin_url( 'admin.php?page=write-text-ai' ) );
	exit;
}

$seo_source_changed = ! $is_token_expired && 1 === intval( get_option( 'wtai_installation_source_updated' ) );
$is_new_setup       = ! $is_token_expired && ! $seo_source_changed;
if ( $is_new_setup ) {
	update_option( 'wtai_v2_new_install_flag', '1' );
	update_option( 'wtai_plugin_updated_flag', '0' );

	$version_parts = explode( '.', wtai_get_version( true ) );
	$version_slug  = $version_parts[0] . '_' . $version_parts[1];
	update_option( 'wtai_plugin_new_install_flag_' . $version_slug, '1' );
	update_option( 'wtai_plugin_updated_flag_' . $version_slug, '0' );
}

$is_linking        = 1 === $get_current_step || $is_token_expired || $needs_api_region || ! $domain_validate;
$can_configure_seo = is_super_admin() || current_user_can( 'activate_plugins' );
$seo_status        = $seo_lists['status'];
$has_seo_conflict  = $can_configure_seo && ! $is_linking && 'multi_active' === $seo_status;
?>
<main class="wtai-admin-screen wtai-admin-screen--setup<?php echo $has_seo_conflict ? ' wtai-admin-screen--seo-conflict' : ''; ?>">
	<section class="wtai-admin-card<?php echo $is_linking ? ' wtai-admin-card--link' : ''; ?>" aria-labelledby="wtai-admin-title">
		<div class="wtai-admin-card__intro">
			<?php require WTAI_ABSPATH . 'templates/admin/partials/admin-header.php'; ?>

			<div class="wtai-admin-card__copy">
				<?php if ( ! $can_configure_seo ) : ?>
					<h1 id="wtai-admin-title"><?php esc_html_e( 'WriteText.ai setup', 'writetext-ai' ); ?></h1>
					<p role="alert"><?php esc_html_e( 'An administrator needs to set up WriteText.ai before you can continue.', 'writetext-ai' ); ?></p>
				<?php elseif ( $is_linking ) : ?>
					<h1 id="wtai-admin-title"><?php esc_html_e( 'Log in or sign up to link your webshop', 'writetext-ai' ); ?></h1>
					<?php if ( $is_token_expired ) : ?>
						<p class="wtai-admin-feedback" role="alert"><?php esc_html_e( 'Your token is expired. Please log in again to extend your token.', 'writetext-ai' ); ?></p>
					<?php elseif ( $needs_api_region ) : ?>
						<p class="wtai-admin-feedback" role="alert"><?php esc_html_e( 'Please log in again to set up your API region correctly in order to fetch data faster.', 'writetext-ai' ); ?></p>
					<?php endif; ?>
					<p<?php echo 'one_active' === $seo_status ? ' class="wtai-admin-copy-inter"' : ''; ?>>
						<?php
						if ( 'one_active' === $seo_status ) {
							esc_html_e( "Link this webshop to your WriteText.ai account to start generating text, enriching product attributes, optimizing keywords, and publishing to sales channels. The button below takes you to the WriteText.ai platform, where you can log in to your account or create a new one. Once done, we'll bring you back here to get started.", 'writetext-ai' );
						} else {
							esc_html_e( "Link this webshop to your WriteText.ai account to start generating text, enriching product attributes, optimizing keywords, and publishing to sales channels. The button below takes you to the WriteText.ai platform, where you can log in to your account or create a new one. Once done, we'll bring you back here to choose an SEO plugin for your meta titles and descriptions.", 'writetext-ai' );
						}
						?>
					</p>
				<?php elseif ( $has_seo_conflict ) : ?>
					<?php do_action( 'wtai_record_installation_statistics', 'Visited multiple active SEO plugins page', 0 ); ?>
					<h1 id="wtai-admin-title"><?php esc_html_e( 'Keep only one SEO plugin active', 'writetext-ai' ); ?></h1>
					<p><?php esc_html_e( "WriteText.ai found more than one active SEO plugin on your webshop. It can only save meta titles and descriptions to one of them, so deactivate the ones you don't use.", 'writetext-ai' ); ?></p>
					<p>
						<?php
						/* translators: %s: The emphasized "Important:" label. */
						echo wp_kses_post( sprintf( __( "%s Running more than one SEO plugin can cause conflicts or duplicate SEO tags. Before you deactivate a plugin, check its settings so you don't lose any data.", 'writetext-ai' ), '<strong>' . esc_html__( 'Important:', 'writetext-ai' ) . '</strong>' ) );
						?>
					</p>
					<ul class="wtai-seo-conflict-list" role="list">
						<?php foreach ( $seo_lists['results'] as $seo_plugin ) : ?>
							<li>
								<span><?php echo esc_html( $seo_plugin['name'] ); ?></span>
								<span class="wtai-seo-conflict-list__status"><?php esc_html_e( 'Active', 'writetext-ai' ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<?php do_action( 'wtai_record_installation_statistics', 'Visited SEO selection page', 0 ); ?>
					<h1 id="wtai-admin-title"><?php esc_html_e( 'Select an SEO plugin or continue without one', 'writetext-ai' ); ?></h1>
					<p class="wtai-seo-intro"><?php esc_html_e( 'Choose the SEO plugin you use, so WriteText.ai can save your meta titles and descriptions to it.', 'writetext-ai' ); ?></p>
					<?php if ( $seo_source_changed ) : ?>
						<p class="wtai-admin-feedback" role="status"><?php esc_html_e( 'We detected a change in the SEO plugin you use. Update your selection to continue.', 'writetext-ai' ); ?></p>
					<?php endif; ?>
					<?php require WTAI_ABSPATH . 'templates/admin/partials/seo-selection.php'; ?>
				<?php endif; ?>
			</div>

			<?php if ( $can_configure_seo && $is_linking ) : ?>
				<a class="wtai-webshop-link" href="<?php echo esc_url( get_site_url() ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="wtai-webshop-link__label">
						<img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/admin-webshop-globe.svg' ) ); ?>" alt="">
						<span><?php echo esc_html( preg_replace( '#^https?://#i', '', get_site_url() ) ); ?></span>
					</span>
					<img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/admin-open-webshop.svg' ) ); ?>" alt="">
				</a>
			<?php endif; ?>
		</div>

		<?php if ( $can_configure_seo && $is_linking ) : ?>
			<a class="wtai-admin-button wtai-admin-button--login" href="<?php echo esc_url( wtai_get_login_callback_url() ); ?>"><?php esc_html_e( 'Log in or sign up', 'writetext-ai' ); ?></a>
		<?php elseif ( $has_seo_conflict ) : ?>
			<div class="wtai-seo-conflict-actions">
				<p>
					<?php
					/* translators: %s: The emphasized instruction to return to WriteText.ai. */
					echo wp_kses_post( sprintf( __( 'When only one SEO plugin is active, %s.', 'writetext-ai' ), '<strong>' . esc_html__( 'come back here to continue', 'writetext-ai' ) . '</strong>' ) );
					?>
				</p>
				<a class="wtai-admin-button wtai-admin-button--icon-link" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>">
					<span><?php esc_html_e( 'Manage plugins', 'writetext-ai' ); ?></span>
					<span class="wtai-admin-button__icon" aria-hidden="true">
						<img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/admin-open-link-white.svg' ) ); ?>" alt="">
					</span>
				</a>
			</div>
		<?php elseif ( $can_configure_seo ) : ?>
			<button type="submit" class="wtai-admin-button wtai-seo-submit" form="wtai-seo-form">
				<span class="wtai-admin-button__label"><?php echo esc_html( $seo_button_label ); ?></span>
			</button>
			<span class="screen-reader-text" role="status" data-wtai-seo-progress="<?php esc_attr_e( 'Finishing setup…', 'writetext-ai' ); ?>"></span>
		<?php endif; ?>
	</section>
	<?php require WTAI_ABSPATH . 'templates/admin/footer.php'; ?>
</main>
