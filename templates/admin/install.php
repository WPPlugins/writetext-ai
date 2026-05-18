<?php
/**
 * Install setup template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$is_token_expired = wtai_is_token_expired();

$get_current_step = intval( $get_current_step );

$current_user_id = get_current_user_id();

$installation_nonce = wp_create_nonce( 'wtai-install-nonce' );

if ( $get_current_step > 4 && ! $is_token_expired ) {
	wp_safe_redirect( admin_url( 'admin.php?page=write-text-ai' ) );
	exit;
}

$installation_source_updated = get_option( 'wtai_installation_source_updated' );

$is_new_installation = 'yes';
if ( ! $is_token_expired && 1 !== intval( $installation_source_updated ) ) {
	// Update v2 new install flag.
	update_option( 'wtai_v2_new_install_flag', '1' );

	// Reset plugin updated flag since this is a new install.
	update_option( 'wtai_plugin_updated_flag', '0' );

	$current_version = wtai_get_version( true );

	$current_version_array = explode( '.', $current_version );
	$current_version       = $current_version_array[0] . '.' . $current_version_array[1];

	$current_version_slug = str_replace( '.', '_', $current_version );

	// Update succeeding versions new install flag.
	update_option( 'wtai_plugin_new_install_flag_' . $current_version_slug, '1' );

	// Reset plugin updated flag since this is a new install.
	update_option( 'wtai_plugin_updated_flag_' . $current_version_slug, '0' );
} else {
	$is_new_installation = 'no';
}

$seo_list_status = $seo_lists['status'];

$wizard_class = '';
if ( 'one_active' === $seo_list_status ) {
	$wizard_class = ' wtai-ready-for-final-steps ';
} else {
	$wizard_class = ' wtai-not-ready-for-final-steps ';
}
?>

<input type="hidden" id="wtai-install-nonce" value="<?php echo esc_attr( $installation_nonce ); ?>">

<div class="wtai-woocommerce-layout-header">
	<div class="wtai-woocommerce-layout-wtai-header-wrapper">
		<h1 data-wp-c16t="true" data-wp-component="Text" class="wtai-woocommerce-layout-header-heading"><?php echo wp_kses_post( __( 'WriteText.ai', 'writetext-ai' ) ); ?></h1>
	</div>
</div>
<div class="wrap wtai-installation-main-wrap wtai-cart-install-wrapper wtai-install-setup <?php echo esc_attr( $wizard_class ); ?>" 
	data-current-step="<?php echo esc_attr( $get_current_step ); ?>" 
	data-seo-list-status="<?php echo esc_attr( $seo_list_status ); ?>" 
	data-is-new-installation="<?php echo esc_attr( $is_new_installation ); ?>" >
	<div class="wtai-card-token-wrapper">
		
		<?php
		$is_allowed = false;
		if ( is_super_admin() || current_user_can( 'activate_plugins' ) ) {
			$is_allowed = true;
		}

		if ( 1 === intval( $installation_source_updated ) && ! $is_token_expired ) {
			$message_seo_updated = __( 'You have been redirected here because we detected a change in the SEO plugin that you use. You will need to set an SEO plugin so WriteText.ai can have a place to transfer your SEO text to. You will be redirected back to your dashboard after setting this up.', 'writetext-ai' );
			if ( ! $is_allowed ) {
				$message_seo_updated = __( 'We have detected a change in the SEO plugin used in your site. An administrator needs to set this up before you can continue using WriteText.ai. You will be redirected back to your dashboard after your administrator has set this up.', 'writetext-ai' );
			}
			?>
			<div id="wtai-seo-need-update-message" class="updated error notice wtai-notice" style="margin-bottom: 20px;text-align: left;" >
				<p><?php echo wp_kses_post( $message_seo_updated ); ?></p>
			</div>
			<?php

			if ( ! $is_allowed ) {
				return;
			}
		}

		if ( ! $is_allowed ) {
			?>
			<div id="wtai-seo-change-message" class="updated error notice wtai-notice is-dismissible">
				<p><?php echo wp_kses( __( 'We have detected a change in the SEO plugin used in your site. An administrator needs to set this up before you can continue using WriteText.ai. You will be redirected back to your dashboard after your administrator has set this up.', 'writetext-ai' ), 'post' ); ?></p>
			</div>
			<?php
			return;
		}

		if ( $is_token_expired ) {
			$get_current_step = 1;
			?>
			<div class="wtai-token-expired-notice notice wtai-notice notice-error"><?php echo wp_kses_post( __( 'Your token is expired. Please log in again to extend your token.', 'writetext-ai' ) ); ?></div>
		<?php } ?>

		<?php
		// Check old installations if region is setup.
		if ( ! wtai_has_api_base_url() && wtai_is_token_active() ) {
			$get_current_step = 1;
			?>
		<div class="wtai-token-expired-notice notice wtai-notice notice-error">
			<?php echo wp_kses_post( __( 'Please log in again to set up your API region correctly in order to fetch data faster.', 'writetext-ai' ) ); ?>
		</div>
		<?php } ?>

		<?php
		require WTAI_ABSPATH . 'templates/admin/translation-ongoing.php';
		?>
	</div>
   
	<div class="wtai-card-title-wrapper">
		<div class="wtai-site-title"><img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/logo_writetext.svg' ) ); ?>"></h1>
		<div class="wtai-plugin-setup-guide"><?php echo wp_kses_post( __( 'Plugin setup guide', 'writetext-ai' ) ); ?></div>
	</div>
	
	<div class="wtai-card-container-wrapper">
			<!-- Step 1 -->
			<div class="wtai-card-wrapper wtai-step-1-wrapper <?php echo 1 === $get_current_step ? 'wtai-active' : ''; ?> <?php echo $get_current_step > 1 ? 'wtai-completed' : ''; ?>" data-step="1" >
				<div class="wtai-card-step-number-wrapper">
					<span class="wtai-step-number">1</span>
				</div>
				<div class="wtai-card wtai-card-details-wrapper">
					<div class="wtai-step"><?php echo wp_kses_post( __( 'Step 1', 'writetext-ai' ) ); ?> </div>
					<div class="wtai-step-title"><?php echo wp_kses_post( __( 'Connect your WriteText.ai account', 'writetext-ai' ) ); ?> </div>
					<div class="wtai-step-completed"><?php echo wp_kses_post( __( 'Completed', 'writetext-ai' ) ); ?></div>
					<div class="wtai-content">

						<p><?php echo wp_kses_post( __( 'Link this site to your WriteText.ai account to start generating and publishing texts. <strong>We only access your product and category details—never customer data.</strong> Upon successful signup/login, you will be redirected back to the WriteText.ai dashboard and you can start generating text.', 'writetext-ai' ) ); ?></p>
						
						<?php if ( ! $domain_validate || $is_token_expired || ! wtai_has_api_base_url() ) : ?>
							<div class="wtai-validate-url-wrapper">
								<div class="wtai-validate-domain">
									<a href="<?php echo esc_url( get_site_url() ); ?>" target="_blank" ><?php echo wp_kses_post( str_replace( array( 'http://', 'https://' ), '', get_site_url() ) ); ?></a>
								</div>
								<div class="wtai-validate-domain-button">
									<?php
									$login_callback_url = wtai_get_login_callback_url();
									?>
									<a class="wtai-verify-button" href="<?php echo esc_url( $login_callback_url ); ?>"><?php echo wp_kses_post( __( 'Log in / Register', 'writetext-ai' ) ); ?></a>
								</div>
							</div>
						<?php endif; ?>
					 
					</div>
				</div>
			</div>
			<!-- End Step 1 -->
			
			<!-- Freemium badge -->
			<div class="wtai-freemium-badge-placeholder-wrapper"></div>
			<!-- End freemium badge -->

			<!-- Step 2 -->
			<div class="wtai-card-wrapper wtai-step-2-wrapper  <?php echo 2 === $get_current_step ? 'wtai-active' : ''; ?> <?php echo $get_current_step > 2 ? 'wtai-completed' : ''; ?>" data-step="2" >
				<div class="wtai-card-step-number-wrapper">
					<span class="wtai-step-number">2</span>
				</div>
				<div class="wtai-card wtai-card-details-wrapper">
					<div class="wtai-step"><?php echo wp_kses_post( __( 'Step 2', 'writetext-ai' ) ); ?> </div>
					<div class="wtai-step-title"><?php echo wp_kses_post( __( 'Check SEO plugin', 'writetext-ai' ) ); ?> </div>
					<div class="wtai-step-completed"><?php echo wp_kses_post( __( 'Completed', 'writetext-ai' ) ); ?></div>
					<div class="wtai-content">
						<?php
						if ( 'no_active_no_install' === $seo_lists['status'] ) {
							?>
							<p><?php echo wp_kses_post( __( "WriteText.ai doesn't just create product descriptions—it also generates meta titles, meta descriptions, and Open Graph texts to boost your store's visibility.", 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( "Since WordPress doesn't provide built-in fields for these SEO tags, you'll need to install a compatible SEO plugin before WriteText.ai can transfer them into your site.", 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( "Simply choose your preferred SEO plugin below, and we'll take care of the installation for you.", 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( "<strong>Note:</strong> After installing and activating your chosen SEO plugin, you might be redirected to its setup wizard. If you do, follow the on-screen steps to complete the configuration, then manually return to WriteText.ai—you can start generating text right away once you're back.", 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( 'Select your preferred SEO plugin:', 'writetext-ai' ) ); ?></p>
							<?php
						} elseif ( 'no_active_single_install' === $seo_lists['status'] ) {
							?>
							<p><?php echo wp_kses_post( __( "We have found that you already have an SEO plugin installed on your WordPress site, but it's currently not activated. For WriteText.ai to transfer and save the SEO text it generates, an active SEO plugin is required.", 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( 'To continue, please activate the detected plugin.', 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( "<strong>Note:</strong> After activating your chosen SEO plugin, you might be redirected to its setup wizard. If you do, follow the on-screen steps to complete the configuration, then manually return to WriteText.ai—you can start generating text right away once you're back.", 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( "If you'd prefer a different option, you can also choose from the compatible SEO plugins listed below—we'll handle the installation and activation for you.", 'writetext-ai' ) ); ?></p>
							<p style="font-weight:600;"><?php echo wp_kses_post( __( 'SEO plugin(s) detected', 'writetext-ai' ) ); ?>:</p>
							<?php
						} elseif ( 'no_active_multi_install' === $seo_lists['status'] ) {
							?>
							<p><?php echo wp_kses_post( __( 'We have detected that you currently have SEO plugins installed but not activated in your WordPress site. You will need to activate one plugin in order for WriteText.ai to have a place to transfer the SEO text that it will generate for you. Note: Activate only ONE of these plugins to avoid conflict and duplicates in your SEO tags.', 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( "<strong>Note:</strong> After activating your chosen SEO plugin, you might be redirected to its setup wizard. If you do, follow the on-screen steps to complete the configuration, then manually return to WriteText.ai—you can start generating text right away once you're back.", 'writetext-ai' ) ); ?></p>
							<p style="font-weight:600;"><?php echo wp_kses_post( __( 'Choose a different SEO plugin', 'writetext-ai' ) ); ?>:</p>
							<?php
						} elseif ( 'multi_active' === $seo_lists['status'] ) {
							?>
							<p><?php echo wp_kses_post( __( "We've found that you have more than one SEO plugin installed and activated on your WordPress site. WriteText.ai can only work with one active SEO plugin at a time, so you'll need to manually deactivate any others and keep only your preferred plugin activated. This ensures that WriteText.ai knows exactly where to transfer the SEO text it generates.", 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( '<strong>Important:</strong> Having more than one active SEO plugin can cause conflicts or duplicate SEO tags. Be sure to double-check before deactivating to avoid losing any data.', 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( "Once you've finished, please go back to the WriteText.ai dashboard to start generating text. (Click WriteText.ai from the left sidebar menu.)", 'writetext-ai' ) ); ?></p>
							<p style="font-weight:600;"><?php echo wp_kses_post( __( 'SEO plugin(s) detected', 'writetext-ai' ) ); ?>:</p>
							<?php
						} else {
							?>
							<p><?php echo wp_kses_post( __( 'Great! You already have a compatible SEO plugin installed and activated. This is where WriteText.ai will transfer the SEO texts (meta title, meta description, Open Graph text) that it generates.', 'writetext-ai' ) ); ?></p>
							<?php
						}
						?>
						   
							<ul class="wtai-seo-lists">
								<?php
								$ctr          = 1;
								$button_label = '';

								foreach ( $seo_lists['results'] as $seo_list_key => $seo_list_label ) :
									if ( 'multi_active_rankmath' === $seo_lists['status'] && ! in_array( $seo_list_key, array( 'seo-by-rank-math-pro', 'seo-by-rank-math' ), true ) ) {
										continue;
									}
									if ( 'multi_active_yoast' === $seo_lists['status'] && ! in_array( $seo_list_key, array( 'wordpress-seo-premium', 'wordpress-seo' ), true ) ) {
										continue;
									}
									$label = apply_filters( 'wtai_seo_plugin_status', array(), $seo_list_label['plugin_uri'] );
									if ( 1 === $ctr ) {
										$button_label = $label['label_suffix'];
									}
									?>
										<li>
										<label for="<?php echo esc_attr( $seo_list_key ); ?>">
										<?php
										if ( 'no_active_single_install' === $seo_lists['status'] ||
											( 'multi_active_rankmath' === $seo_lists['status'] && 'seo-by-rank-math-pro' === $seo_list_key ) ||
											( 'multi_active_yoast' === $seo_lists['status'] && 'wordpress-seo-premium' === $seo_list_key )
										) :
											?>
											<input class="wtai-seo-button-hidden-list" data-status="<?php echo esc_attr( $label['status'] ); ?>" type="hidden" value="<?php echo esc_attr( wp_unslash( $seo_list_key ) ); ?>" />
										<?php endif; ?>
										<?php
										if ( in_array( $seo_lists['status'], array( 'no_active_no_install', 'no_active_single_install', 'no_active_multi_install' ), true ) ) :
											?>
											<input class="wtai-seo-button-radio-list" data-status="<?php echo esc_attr( $label['status'] ); ?>" type="radio" name="wtai-seo-list" id="<?php echo esc_attr( $seo_list_key ); ?>" value="<?php echo esc_attr( wp_unslash( $seo_list_key ) ); ?>" <?php echo ( 1 === $ctr ) ? 'checked' : ''; ?> data-buttonlabel="<?php echo esc_attr( $label['label_suffix'] ); ?>"/><?php endif; ?><?php echo wp_kses_post( $seo_list_label['name'] ); ?></label><span class="button-status <?php echo esc_attr( $label['class'] ); ?>"><?php echo wp_kses_post( $label['label'] ); ?></span></li>
									<?php
									++$ctr;
									endforeach;
								?>
							</ul>
						<?php if ( 'multi_active' !== $seo_lists['status'] ) : ?> 
							<div class="wtai-seo-button-wrapper" >
								<div class="wtai-setup-button-loader"></div>
								<a href="#" class="wtai-next" data-step="2"><span><?php echo wp_kses_post( $button_label ); ?></span></a>
							</div>
						<?php endif; ?> 
						<?php if ( 'multi_active' === $seo_lists['status'] ) : ?>  
							<div class="wtai-validate-domain-button wtai-multi-active">  
								<?php
								$plugin_url = site_url() . '/wp-admin/plugins.php';
								?>
								<a class="wtai-verify-button" href="<?php echo esc_url( $plugin_url ); ?>" target="_blank"><?php echo wp_kses_post( __( 'Manage plugins', 'writetext-ai' ) ); ?> <span class="dashicons dashicons-external"></span></a>
							</div>
						<?php endif; ?> 
					</div>
				</div>
			</div>
			<!-- End Step 2 -->
	</div>
</div>