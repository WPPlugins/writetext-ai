<?php
/**
 * Install setup template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$get_current_step = intval( $get_current_step );

$installation_nonce = wp_create_nonce( 'wtai-install-nonce' );
?>

<input type="hidden" id="wtai-install-nonce" value="<?php echo esc_attr( $installation_nonce ); ?>">

<div class="woocommerce-layout__header">
	<div class="woocommerce-layout__header-wrapper">
		<h1 data-wp-c16t="true" data-wp-component="Text" class="components-truncate components-text woocommerce-layout__header-heading css-wv5nn e19lxcc00"><?php echo wp_kses_post( __( 'WriteText.ai', 'writetextai' ) ); ?></h1>
	</div>
</div>
<div class="wrap cart-install-wrapper" >
	<div class="card-token-wrapper">
		<?php
		$is_allowed = false;
		if ( is_super_admin() || current_user_can( 'activate_plugins' ) ) {
			$is_allowed = true;
		}

		if ( 1 === intval( get_option( 'wtai_installation_source_updated' ) ) ) {
			$message_seo_updated = __( 'You have been redirected here because we detected a change in the SEO plugin that you use. You will need to set an SEO plugin so WriteText.ai can have a place to transfer your SEO text to. Don\'t worry, all your content are saved and you will be redirected back to your dashboard after setting this up.', 'writetextai' );
			if ( ! $is_allowed ) {
				$message_seo_updated = __( 'We have detected a change in the SEO plugin used in your site. An administrator needs to set this up before you can continue using WriteText.ai. Don\'t worry, all your content are saved and you will be redirected back to your dashboard after your administrator has set this up.', 'writetextai' );
			}
			?>
			<div id="message" class="updated error notice" style="margin-bottom: 20px;text-align: left;" >
				<p><?php echo wp_kses_post( $message_seo_updated ); ?></p>
			</div>
			<?php

			if ( ! $is_allowed ) {
				return;
			}
		}

		if ( ! $is_allowed ) {
			?>
			<div id="message" class="updated error notice is-dismissible">
				<p><?php echo wp_kses( __( "We have detected a change in the SEO plugin used in your site. An administrator needs to set this up before you can continue using WriteText.ai. Don't worry, all your content is saved and you will be redirected back to your dashboard after your administrator has set this up.", 'writetextai' ), 'post' ); ?></p>
			</div>
			<?php
			return;
		}

		if ( wta_is_token_expired() ) {
			$get_current_step = 1;
			?>
		<div class="token-expired-notice notice notice-error"><?php echo wp_kses_post( __( 'Your token is expired. Please log in again to extend your token.', 'writetextai' ) ); ?></div>
		<?php } ?>

		<?php
		// Check old installations if region is setup.
		if ( ! wtai_has_api_base_url() && wtai_is_token_active() ) {
			$get_current_step = 1;
			?>
		<div class="token-expired-notice notice notice-error">
			<?php echo wp_kses_post( __( 'Please log in again to set up your API region correctly in order to fetch data faster.', 'writetextai' ) ); ?>
		</div>
		<?php } ?>

		<?php
		require WTAI_ABSPATH . 'templates/admin/translation-ongoing.php';
		?>
	</div>
   
	<div class="card-title-wrapper">
		<div class="writetext-site-title"><img src="<?php echo esc_url( WTAI_DIR_URL . 'assets/images/writetext_logo.png' ); ?>"></h1>
		<div class="plugin-setup-guide"><?php echo wp_kses_post( __( 'Plugin setup guide', 'writetextai' ) ); ?></div>
	</div>
	
	<div class="card-container-wrapper">
			<div class="card-wrapper step-1-wrapper <?php echo 1 === $get_current_step ? 'active' : ''; ?> <?php echo $get_current_step > 1 ? 'completed' : ''; ?>">
				<div class="card-step-number-wrapper">
					<span class="step-number">1</span>
				</div>
				<div class="card card-details-wrapper">
					<div class="step"><?php echo wp_kses_post( __( 'Step 1', 'writetextai' ) ); ?> </div>
					<div class="step-title"><?php echo wp_kses_post( __( 'Connect to your WriteText.ai account', 'writetextai' ) ); ?> </div>
					<div class="step-completed"><?php echo wp_kses_post( __( 'Completed', 'writetextai' ) ); ?></div>
					<div class="content">
						<p><?php echo wp_kses_post( __( 'Log in or register on our backend in order to link this site to your WriteText.ai account. This is where you can manage billing, see reports, and check or purchase credits. If you have more than one ecommerce site, you can link it to the same WriteText.ai account.', 'writetextai' ) ); ?></p>
						<?php if ( ! $domain_validate || wta_is_token_expired() || ! wtai_has_api_base_url() ) : ?>
							<div class="validate-url-wrapper">
								<div class="validate-domain">
									<a href="<?php echo esc_url( get_site_url() ); ?>" target="_blank" ><?php echo wp_kses_post( str_replace( array( 'http://', 'https://' ), '', get_site_url() ) ); ?></a>
								</div>
								<div class="validate-domain-button">
									<?php
									$login_callback_url = wtai_get_login_callback_url();
									?>
									<a class="verify-button" href="<?php echo esc_url( $login_callback_url ); ?>"><?php echo wp_kses_post( __( 'Log in / Sign up', 'writetextai' ) ); ?></a>
								</div>
							</div>
						<?php endif; ?>
					 
					</div>
				</div>
			</div>
			<div class="card-wrapper step-2-wrapper  <?php echo 2 === $get_current_step ? 'active' : ''; ?> <?php echo $get_current_step > 2 ? 'completed' : ''; ?>">
				<div class="card-step-number-wrapper">
					<span class="step-number">2</span>
				</div>
				<div class="card card-details-wrapper">
					<div class="step"><?php echo wp_kses_post( __( 'Step 2', 'writetextai' ) ); ?> </div>
					<div class="step-title"><?php echo wp_kses_post( __( 'Check SEO plugin', 'writetextai' ) ); ?> </div>
					<div class="step-completed"><?php echo wp_kses_post( __( 'Completed', 'writetextai' ) ); ?></div>
					<div class="content">
						<?php
						if ( 'no_active_no_install' === $seo_lists['status'] ) {
							?>
							<p><?php echo wp_kses_post( __( 'You currently do not have an SEO plugin installed.', 'writetextai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( 'In addition to writing product descriptions, WriteText.ai also automatically generates meta titles, meta descriptions, and Open Graph texts for you. However, WordPress does not have built-in fields for updating these SEO tags, so you first need to install a compatible SEO plugin in order for WriteText.ai to have a place in WordPress to transfer these texts to.', 'writetextai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( 'Select your preferred SEO plugin:', 'writetextai' ) ); ?></p>
							<?php
						} elseif ( 'no_active_single_install' === $seo_lists['status'] ) {
							?>
							<p><?php echo wp_kses_post( __( 'We have detected that you currently have an SEO plugin installed but not activated in your WordPress site. You will need to activate this plugin first in order for Writetext.ai to have a place to transfer the SEO text that it will generate for you. If you don’t want to use this SEO plugin, you can also select other SEO plugins that WriteText.ai is compatible with in the list below and we will install and activate it for you.', 'writetextai' ) ); ?></p>
							<p style="font-weight:600;"><?php echo wp_kses_post( __( 'SEO plugin(s) detected', 'writetextai' ) ); ?>:</p>
							<?php
						} elseif ( 'no_active_multi_install' === $seo_lists['status'] ) {
							?>
							<p><?php echo wp_kses_post( __( 'We have detected that you currently have SEO plugins installed but not activated in your WordPress site. You will need to activate one plugin in order for WriteText.ai to have a place to transfer the SEO text that it will generate for you. <strong>Note</strong>: Activate only ONE of these plugins to avoid conflict and duplicates in your SEO tags.', 'writetextai' ) ); ?></p>
							<p style="font-weight:600;"><?php echo wp_kses_post( __( 'Choose a different SEO plugin', 'writetextai' ) ); ?>:</p>
							<?php
						} elseif ( 'multi_active' === $seo_lists['status'] ) {
							?>
							<p><?php echo wp_kses_post( __( 'We have detected multiple SEO plugins installed and activated in your WordPress site. You will need to manually deactivate any SEO plugin(s) you are not using and leave your preferred plugin activated. This will be where WriteText.ai will transfer the SEO text that it will generate for you.<br /><br /><strong>Note:</strong> This is to avoid conflict and duplicates in your SEO tags. Make sure to double-check before deactivating in order to avoid losing your data.<br><br>Once you\'re done, please refresh this page.', 'writetextai' ) ); ?></p>
							<p style="font-weight:600;"><?php echo wp_kses_post( __( 'SEO plugin(s) detected', 'writetextai' ) ); ?>:</p>
							<?php
						} else {
							?>
							<p><?php echo wp_kses_post( __( 'Great! You already have a compatible SEO plugin installed and activated. This is where WriteText.ai will transfer the SEO texts (meta title, meta description, Open Graph text) that it generates.', 'writetextai' ) ); ?></p>
							<?php
						}
						?>
						   
							<ul class="seo-lists">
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
											<input class="seo-button-hidden-list" type="hidden" value="<?php echo esc_attr( wp_unslash( $seo_list_key ) ); ?>" />
										<?php endif; ?>
										<?php
										if ( in_array( $seo_lists['status'], array( 'no_active_no_install', 'no_active_single_install', 'no_active_multi_install' ), true ) ) :
											?>
											<input class="seo-button-radio-list" type="radio" name="seo-list" id="<?php echo esc_attr( $seo_list_key ); ?>" value="<?php echo esc_attr( wp_unslash( $seo_list_key ) ); ?>" <?php echo ( 1 === $ctr ) ? 'checked' : ''; ?> data-buttonlabel="<?php echo esc_attr( $label['label_suffix'] ); ?>"/><?php endif; ?><?php echo wp_kses_post( $seo_list_label['name'] ); ?></label><span class="button-status <?php echo esc_attr( $label['class'] ); ?>"><?php echo wp_kses_post( $label['label'] ); ?></span></li>
									<?php
									++$ctr;
									endforeach;
								?>
							</ul>
						<?php if ( 'multi_active' !== $seo_lists['status'] ) : ?> 
							<a href="#" class="next" data-step="2"><span><?php echo wp_kses_post( $button_label ); ?></span></a>
						<?php endif; ?> 
						<?php if ( 'multi_active' === $seo_lists['status'] ) : ?>  
							<div class="validate-domain-button multi_active">  
								<?php
								$plugin_url = site_url() . '/wp-admin/plugins.php';
								?>
								<a class="verify-button" href="<?php echo esc_url( $plugin_url ); ?>" target="_blank"><?php echo wp_kses_post( __( 'Manage plugins', 'writetextai' ) ); ?> <span class="dashicons dashicons-external"></span></a>
							</div>
						<?php endif; ?> 
					</div>
				</div>
			</div>
			<div class="card-wrapper step-3-wrapper  <?php echo 3 === $get_current_step ? 'active' : ''; ?> <?php echo $get_current_step > 3 ? 'completed' : ''; ?>">
				<div class="card-step-number-wrapper">
					<span class="step-number">3</span>
				</div>
				<div class="card card-details-wrapper">
					<div class="step"><?php echo wp_kses_post( __( 'Step 3', 'writetextai' ) ); ?> </div>
					<div class="step-title"><?php echo wp_kses_post( __( 'Configure global settings', 'writetextai' ) ); ?> </div>
					<div class="step-completed"><?php echo wp_kses_post( __( 'Completed', 'writetextai' ) ); ?></div>
					<div class="content">
					<p><?php echo wp_kses_post( __( 'Almost done! Before you begin generating text, choose the default global settings for the plugin. You can always change these settings later in WriteText.ai > Settings.', 'writetextai' ) ); ?></p>
					
					<div class="field-form-wrap">
						<?php echo wp_kses( $tone_and_styles, wtai_kses_allowed_html() ); ?>
					</div>

					<div class="field-form-wrap" style="display:none;">
						<label for="product_description"><?php echo wp_kses_post( __( 'Product description', 'writetextai' ) ); ?></label>
						<select name="select_product_description" id="select_product_description" class="postform">
							<option value="long" selected><?php echo wp_kses_post( __( 'Long', 'writetextai' ) ); ?></option>
							<option value="short"><?php echo wp_kses_post( __( 'Short', 'writetextai' ) ); ?> </option>
						</select>
					</div>
					
					<div class="field-form-wrap product-attribute-wrapper">
						<label for="select_text_tone"><?php echo wp_kses_post( __( 'Product attributes', 'writetextai' ) ); ?></label>
						<?php echo wp_kses( $product_attributes, wtai_kses_allowed_html() ); ?>
					</div>
					<?php
							$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
							$min_output_words   = $global_rule_fields['minOutputWords'];
							$max_output_words   = $global_rule_fields['maxOutputWords'];
					?>
					<div class="field-form-wrap text-length product-description-text-length">
						<div class="button-text-length">
							<label><?php echo wp_kses_post( __( 'Target length - Product description', 'writetextai' ) ); ?></label>
							<span>
								<span><?php echo wp_kses_post( __( 'Min', 'writetextai' ) ); ?></span>
								<span class="input-group">
									<input type="number" id="wtai_installation_product_description_min" name="wtai_installation_product_description_min" class="specs-input min-text" value="<?php echo esc_attr( wp_unslash( $field_text_fields['product_description_min'] ) ); ?>" min="<?php echo esc_attr( $global_rule_fields['minOutputWords'] ); ?>"  data-original-value="<?php echo esc_attr( $field_text_fields['product_description_min'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>"/>
									<span class="plus-minus-wrapper">
										<span class="dashicons dashicons-plus txt-plus"></span>
										<span class="dashicons dashicons-minus txt-minus"></span>
									</span>
								</span>
							</span>
							<span>
								<span class="text-input-label"><?php echo wp_kses_post( __( 'Max', 'writetextai' ) ); ?></span>
								<span class="input-group">
									<input type="number" class="specs-input max-text" id="wtai_installation_product_description_max" name="wtai_installation_product_description_max"   value="<?php echo esc_attr( wp_unslash( $field_text_fields['product_description_max'] ) ); ?>" min="<?php echo esc_attr( $global_rule_fields['minOutputWords'] ); ?>"  data-original-value="<?php echo esc_attr( $field_text_fields['product_description_max'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>">
									<span class="plus-minus-wrapper">
										<span class="dashicons dashicons-plus txt-plus"></span>
										<span class="dashicons dashicons-minus txt-minus"></span>
									</span>
								</span>
							</span>
						</div>
					</div>
					<div class="field-form-wrap text-length product-excerpt-text-length">
						<div class="button-text-length">
							<label><?php echo wp_kses_post( __( 'Target length - Product short description', 'writetextai' ) ); ?></label>
							<span>
								<span><?php echo wp_kses_post( __( 'Min', 'writetextai' ) ); ?></span>
								<span class="input-group">
									<input type="number"  id="wtai_installation_product_excerpt_min" class="specs-input min-text" name="wtai_installation_product_excerpt_min" value="<?php echo esc_attr( wp_unslash( $field_text_fields['product_excerpt_min'] ) ); ?>" min="<?php echo esc_attr( $global_rule_fields['minOutputWords'] ); ?>" data-original-value="<?php echo esc_attr( $field_text_fields['product_excerpt_min'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" />
									<span class="plus-minus-wrapper">
										<span class="dashicons dashicons-plus txt-plus"></span>
										<span class="dashicons dashicons-minus txt-minus"></span>
									</span>
								</span>
							</span>
							<span>
								<span class="text-input-label"><?php echo wp_kses_post( __( 'Max', 'writetextai' ) ); ?></span>
								<span class="input-group">
									<input type="number" class="specs-input max-text" id="wtai_installation_product_excerpt_max" name="wtai_installation_product_excerpt_max" value="<?php echo esc_attr( wp_unslash( $field_text_fields['product_excerpt_max'] ) ); ?>" min="<?php echo esc_attr( $global_rule_fields['minOutputWords'] ); ?>"  data-original-value="<?php echo esc_attr( $field_text_fields['product_excerpt_max'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" />
									<span class="plus-minus-wrapper">
										<span class="dashicons dashicons-plus txt-plus"></span>
										<span class="dashicons dashicons-minus txt-minus"></span>
									</span>
								</span>
							</span>
						</div>
					</div>
					<a href="#" class="next" data-step="3"><span><?php echo wp_kses_post( __( 'Finalize setup', 'writetextai' ) ); ?></span></a>

					</div>
				</div>
			</div>
			<div class="card-wrapper step-4-wrapper <?php echo 4 === $get_current_step ? 'active' : ''; ?> <?php echo $get_current_step > 4 ? 'completed' : ''; ?>">
				<div class="card-step-number-wrapper">
					<span class="step-number">4</span>
				</div>
				<div class="card card-details-wrapper">
				<div class="step"><?php echo wp_kses_post( __( 'Step 4', 'writetextai' ) ); ?> </div>
					<div class="step-title"><?php echo wp_kses_post( __( 'All done!', 'writetextai' ) ); ?> </div>
					<div class="step-completed"><?php echo wp_kses_post( __( 'Completed', 'writetextai' ) ); ?></div>
					<div class="content">
						<p><?php echo wp_kses_post( __( 'You can now start generating text with WriteText.ai.', 'writetextai' ) ); ?></p>
						<a href="#" class="next finish" data-step="4"><span><?php echo wp_kses_post( __( 'Let\'s start', 'writetextai' ) ); ?></span></a>
					</div>
				</div>
			</div>
	</div>
</div>


