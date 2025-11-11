<?php
/**
 * Settings template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$product_values_tones = apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
$tones_orig_values    = is_array( $product_values_tones ) ? implode( ',', $product_values_tones ) : array();
$types_orig_values    = $tones_orig_values;

$product_values_styles = apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );

if ( ! empty( $product_values_styles ) ) {
	$types_orig_values .= ',' . $product_values_styles;
}

$product_values_audiences = apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );
$audiences_orig_values    = is_array( $product_values_audiences ) ? implode( ',', $product_values_audiences ) : array();

if ( ! empty( $audiences_orig_values ) ) {
	$types_orig_values .= ',' . $audiences_orig_values;
}

$product_values_attributes = apply_filters( 'wtai_global_settings', 'wtai_installation_product_attr' );
$attributes_orig_values    = is_array( $product_values_attributes ) ? implode( ',', $product_values_attributes ) : array();

if ( ! empty( $attributes_orig_values ) ) {
	$types_orig_values .= ',' . $attributes_orig_values;
}

$product_description_min = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' );
$product_description_max = apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' );
if ( ! empty( $product_description_min ) ) {
	$types_orig_values .= ',' . $product_description_min;
}
if ( ! empty( $product_description_max ) ) {
	$types_orig_values .= ',' . $product_description_max;
}
$product_excerp_min = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' );
$product_excerp_max = apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' );
if ( ! empty( $product_excerp_min ) ) {
	$types_orig_values .= ',' . $product_excerp_min;
}
if ( ! empty( $product_excerp_max ) ) {
	$types_orig_values .= ',' . $product_excerp_max;
}

$wtai_bulk_generate_ppopup = wtai_get_user_meta( get_current_user_id(), 'wtai_bulk_generate_popup', true );
if ( $wtai_bulk_generate_ppopup ) {
	$check              = 'checked="true"';
	$types_orig_values .= ',' . $wtai_bulk_generate_ppopup;
} else {
	$check = '';
}

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
$min_output_words   = $global_rule_fields['minOutputWords'];
$max_output_words   = $global_rule_fields['maxOutputWords'];

$table_of_contents = array(
	'tones'                => array(
		'title' => __( 'Set default tones', 'writetext-ai' ),
		'id'    => 'wtai-tbc-tones',
	),
	'style'                => array(
		'title' => __( 'Set default style', 'writetext-ai' ),
		'id'    => 'wtai-tbc-style',
	),
	'audiences'            => array(
		'title' => __( 'Set default audiences', 'writetext-ai' ),
		'id'    => 'wtai-tbc-audiences',
	),
	'product_attributes'   => array(
		'title' => __( 'Set default product data', 'writetext-ai' ),
		'id'    => 'wtai-tbc-product-attributes',
	),
	'desc_length'          => array(
		'title' => __( 'Set default target length', 'writetext-ai' ),
		'id'    => 'wtai-tbc-desc-length',
	),
	'keyword_optimization' => array(
		'title' => __( 'Keyword optimization', 'writetext-ai' ),
		'id'    => 'wtai-tbc-keyword-optimization',
	),
	'auto_transfer_time'   => array(
		'title' => __( 'Automation settings', 'writetext-ai' ),
		'id'    => 'wtai-tbc-auto-transfer-time',
	),
);

$wrapper_class      = '';
$has_notice_message = false;
if ( ( WTAI_TRANSLATION_ONGOING && ! wtai_is_current_locale_en() ) || ( '1' === get_option( 'wtai_latest_version_outdated' ) && '1' === get_option( 'wtai_force_version_update' ) ) ) {
	$has_notice_message = true;
}

$transfer_times = wtai_get_24_hour_time_options();

$auto_transfer_time = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_time' );

$user_id                        = get_current_user_id();
$submit_review_notice_dismissed = wtai_get_user_meta( $user_id, 'wtai_submit_review_notice_dismissed' );
if ( 1 !== intval( $submit_review_notice_dismissed ) ) {
	$wrapper_class     .= ' wtai-has-submit-review-notice-message';
	$has_notice_message = true;
}

if ( WTAI_TRANSLATION_ONGOING && ! wtai_is_current_locale_en() ) {
	$wrapper_class     .= ' wtai-has-translation-ongoing-notice-message';
	$has_notice_message = true;
}

// Check rest token if created or not.
$rest_key_id = wtai_get_rest_current_token_id();

if ( 0 === intval( $rest_key_id ) ) {
	$rest_nonce = wp_create_nonce( 'wtai-create-rest-token-nonce' );

	// Create WTAI rest token.
	$rest_token_response = apply_filters( 'wtai_create_rest_token', array( 'nonce' => $rest_nonce ) );
}

$ping_results = wtai_rest_ping_status();
$ping_status  = false === boolval( $ping_results['success'] ) ? false : true;
$ip_whitelist = $ping_results['ip_whitelist'] ? $ping_results['ip_whitelist'] : array();

if ( $has_notice_message ) {
	$wrapper_class .= ' wtai-has-notice-message';
}

$rest_ping_error_html           = '';
$display_rest_ping_error_notice = 'display: none;';
if ( ! $ping_status ) {
	$rest_ping_error_html = wtai_get_rest_ping_error_message( $ip_whitelist );

	$display_rest_ping_error_notice = 'display: block;';

	$wrapper_class .= ' wtai-has-notice-message wtai-has-rest-ping-error-notice-message ';
}

$styles_orig_values = '';
?>

<input type="hidden" value="<?php echo esc_attr( wp_unslash( $types_orig_values ) ); ?>" name="wtai_types_orig_values" id="wtai-types-orig-values" />
<form method="post" novalidate="novalidate" id="wtai-form-settings" >
	<?php wp_nonce_field( 'wtai_settings', 'wtai_settings_wpnonce' ); ?>

	<div id="wtai-product-edit-cancel" class="wtai-loader-generate">
		<div class="wtai-loading-edit-cancel-container wtai-d-flex">
			<div class="wtai-loading-details-container">
				<div class="wtai-loading-wtai-header-wrapper">
					<div class="wtai-loading-header-details"><span><?php echo wp_kses_post( __( 'You have unsaved changes. Are you sure you want to leave this page?', 'writetext-ai' ) ); ?></div>
				</div>
			</div>
			<div class="wtai-loading-actions-container wtai-d-flex">
				<span class="button exit-edit-cancel"><?php echo wp_kses_post( __( 'Cancel', 'writetext-ai' ) ); ?></span>&nbsp;
				<span class="wtai-exit-edit-leave button button-primary"><?php echo wp_kses_post( __( 'Leave', 'writetext-ai' ) ); ?></span>
			</div>
		</div>
	</div>
	<div class="wrap wtai-cart-install-wrapper wtai-settings-setup <?php echo esc_attr( $wrapper_class ); ?>" >
		<div class="wtai-global-settings-header-wrap" >
			<?php
			if ( '1' === get_option( 'wtai_latest_version_outdated' ) ) {
				do_action( 'wtai_validate_etag_token', '', true );

				if ( '1' === get_option( 'wtai_latest_version_outdated' ) ) {
					$latest_version_message = get_option( 'wtai_latest_version_message' );
					?>
					<?php do_action( 'wtai_check_api_status_nonce' ); ?>
					<div class="wtai-update-notice notice wtai-notice notice-error is-dismissible" style="margin-left: -5px" >
						<p><?php echo wp_kses( $latest_version_message, 'post' ); ?></p>
					</div>
					<?php

					if ( '1' === get_option( 'wtai_force_version_update' ) ) {
						return;
					}
				}
			}
			?>
			
			<?php require WTAI_ABSPATH . 'templates/admin/submit-review.php'; ?>
			
			<div class="notice error wtai-rest-ping-error-notice-wrapper wtai-notice" style="<?php echo esc_attr( $display_rest_ping_error_notice ); ?>" >
				<?php echo wp_kses_post( $rest_ping_error_html ); ?>
			</div>
			
			<?php require WTAI_ABSPATH . 'templates/admin/translation-ongoing.php'; ?>
			
			<div class="wtai-card-title-wrapper">
				<div class="wtai-site-title">
					<img class="wtai-logo" width="200" src="<?php echo esc_url( WTAI_DIR_URL . 'assets/images/logo_writetext.svg' ); ?>" alt="logo" />
				</div>
				<div class="wtai-plugin-setup-guide"><?php echo wp_kses_post( __( 'Global settings', 'writetext-ai' ) ); ?></div>
			</div>

			<div class="wtai-button-set">
				<div></div>
				<input type="submit" id="submit" class="button button-primary wtai-settings-btn-save" value="<?php echo wp_kses_post( __( 'Save changes', 'writetext-ai' ) ); ?>" >
			</div>
		</div>
		
		<div class="wtai-global-settings-content-wrap" >
			<!-- table of contents goes here -->
			<div class="wtai-global-settings-content-left-wrap" >
				<div class="wtai-table-of-contents-list-wrap" >
					<div class="wtai-table-of-contents-list" >
						<?php
						$tbc_index_ctr = 0;
						foreach ( $table_of_contents as $tbc_index => $tbc_data ) {
							$tbc_active_class = ( 0 === $tbc_index_ctr ) ? 'wtai-active' : '';
							?>
							<div class="wtai-table-of-contents-list-item wtai-table-of-contents-list-item-<?php echo esc_attr( $tbc_data['id'] ); ?> <?php echo esc_attr( $tbc_active_class ); ?>" 
								data-id="<?php echo esc_attr( $tbc_data['id'] ); ?>">
								<a href="#" ><?php echo wp_kses_post( $tbc_data['title'] ); ?></a>
							</div>
							<?php
							++$tbc_index_ctr;
						}
						?>
					</div>
				</div>
			</div>

			<!-- contents goes here -->
			<div class="wtai-global-settings-content-right-wrap" >
				
				<!-- Start: Default tones -->
				<div class="wtai-card-container-wrapper wtai-setting wtai-tbc-content wtai-tbc-tones-content" data-nav-link="wtai-tbc-tones" >
					<div class="wtai-card wtai-card-details-wrapper wtai-checkbox-list">
						<div class="wtai-step-title"><?php echo wp_kses_post( __( 'Set default tones', 'writetext-ai' ) ); ?></div>
						<div class="wtai-content" data-origvalue="<?php echo esc_attr( $tones_orig_values ); ?>">
							<p><?php echo wp_kses_post( __( 'Select one or more tones to set the overall mood and attitude of the text. What you choose here will apply to all your products unless you choose different options for a specific product page. We recommend setting defaults in order to ensure a consistent voice throughout your entire website.', 'writetext-ai' ) ); ?></p>
							<?php echo wp_kses( $tones, wtai_kses_allowed_html() ); ?>
						</div>
					</div>
				</div>
				<!-- End: Default tones -->

				<!-- Start: Default style -->
				<div class="wtai-card-container-wrapper wtai-setting wtai-tbc-content wtai-tbc-style-content" data-nav-link="wtai-tbc-style" >
					<div class="wtai-card wtai-card-details-wrapper wtai-checkbox-list">
						<div class="wtai-step-title"><?php echo wp_kses_post( __( 'Set default style', 'writetext-ai' ) ); ?></div>
						<div class="wtai-content" data-origvalue="<?php echo esc_attr( $styles_orig_values ); ?>">
							<p><?php echo wp_kses_post( __( 'Choose a style to set the voice and structure of the text. What you choose here will apply to all your products unless you choose different options for a specific product page. We recommend setting a default in order to ensure a consistent voice throughout your entire website.', 'writetext-ai' ) ); ?></p>
							
							<?php echo wp_kses( $styles, wtai_kses_allowed_html() ); ?>
						</div>
					</div>
				</div>
				<!-- End: Default style -->

				<!-- Start: Default audiences -->
				<div class="wtai-card-container-wrapper wtai-setting wtai-tbc-content wtai-tbc-audiences-content" data-nav-link="wtai-tbc-audiences" >
					<div class="wtai-card wtai-card-details-wrapper wtai-checkbox-list">
						<div class="wtai-step-title"><?php echo wp_kses_post( __( 'Set default audiences', 'writetext-ai' ) ); ?></div>
						<div class="wtai-content" data-origvalue="<?php echo esc_attr( $audiences_orig_values ); ?>">
							<p><?php echo wp_kses_post( __( 'Select one or more audiences for your product so WriteText.ai can generate text that will appeal to them. If you don’t select an audience, the generated text will default to a “neutral” audience. What you choose here will apply to all your products unless you choose different audiences for a specific product page.', 'writetext-ai' ) ); ?></p>
							<?php echo wp_kses( $audiences, wtai_kses_allowed_html() ); ?>
						</div>
					</div>
				</div>
				<!-- End: Default audiences -->

				<!-- Start: Default product attributes -->
				<div class="wtai-card-container-wrapper wtai-setting wtai-tbc-content  wtai-tbc-product-attributes-content" data-nav-link="wtai-tbc-product-attributes" >
					<div class="wtai-card wtai-card-details-wrapper wtai-checkbox-list">
						<div class="wtai-step-title"><?php echo wp_kses_post( __( 'Set default product data', 'writetext-ai' ) ); ?></div>
						<div class="wtai-content" data-origvalue="<?php echo esc_attr( $attributes_orig_values ); ?>">
							<p><?php echo wp_kses_post( __( 'Choose the default product data that will be considered in generating your product text. This includes Attributes, Custom Fields, your main Product Image, and optional Product Research. Make sure your selected image accurately represents the product (not a placeholder or generic shop image). While product data helps guide the AI, there is no guarantee that every detail will appear in the final text. Each product can use up to 50 product data fields at no extra cost, with 1 credit added per product for every 100 additional fields. Empty or unused fields are ignored.', 'writetext-ai' ) ); ?></p>
							<div class="wtai-attribute">
								<?php echo wp_kses( $attributes, wtai_kses_allowed_html() ); ?>
							</div>
						</div>
					</div>
				</div>
				<!-- End: Default product attributes -->

				<!-- Start: Default desc length -->
				<div class="wtai-card-container-wrapper wtai-setting wtai-tbc-content wtai-tbc-desc-length-content" data-nav-link="wtai-tbc-desc-length" >				
					<!-- Start: Default desc length -->
					<div class="wtai-card wtai-card-details-wrapper wtai-target-length">
						<div class="wtai-step-title"><?php echo wp_kses_post( __( 'Set default target length', 'writetext-ai' ) ); ?></div>
						<div class="wtai-content">
							<p>
								<?php echo wp_kses_post( __( 'Indicate your target length by setting a minimum and maximum word count for your product descriptions and category descriptions. WriteText.ai will aim to generate text within the number you have set, but it may give you more words than expected from time to time. Note that your credit cost will depend on the target length you set so make sure to set a reasonable target range.', 'writetext-ai' ) ); ?>
							</p>

							<div id="wtai-template-target-length-notice" class="wtai-template-target-length-notice notice notice-warning wtai-notice" style="margin-bottom: 20px;text-align: left;" >
								<p>
								<?php
								/* translators: %s: backend login link */
								echo wp_kses_post( sprintf( __( 'Target length is not considered when you use a template. To set up and assign templates to this webshop, go to your <a href="%s" target="_blank" >platform.writetext.ai</a> account.', 'writetext-ai' ), WTAI_BACKEND_LINK ) );
								?>
								</p>
							</div>
							
							<!-- Start: Default product desc length -->
							<div class="wtai-button-text-length wtai-prod-desc">
								<label>
									<div class="wtai-target-length-label">
										<?php echo wp_kses_post( __( 'Product description', 'writetext-ai' ) ); ?>
									</div>
									<div class="wtai-target-length-sublabel">
										<?php echo wp_kses_post( __( 'Target length (in words)', 'writetext-ai' ) ); ?>
									</div>
								</label>
								<div class="wtai-target-length-input-field-wrap" >
									<span class="wtai-min">
										<span><?php echo wp_kses_post( __( 'Min', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-installation-product-description-min" name="wtai_installation_product_description_min" class="wtai-specs-input wtai-min-text" value="<?php echo esc_attr( wp_unslash( apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' ) ) ); ?>" data-original-value="<?php echo esc_attr( apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' ) ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" >
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
									<span>
										<span class="wtai-text-input-label"><?php echo wp_kses_post( __( 'Max', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-installation-product-description-max" name="wtai_installation_product_description_max"  class="wtai-specs-input wtai-max-text" value="<?php echo esc_attr( wp_unslash( apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' ) ) ); ?>" data-original-value="<?php echo esc_attr( apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' ) ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>">
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
								</div>
							</div>
							<!-- End: Default product desc length -->

							<!-- Start: Default short product desc length -->
							<div class="wtai-button-text-length wtai-prod-short-desc">
								<label>
									<div class="wtai-target-length-label">
										<?php echo wp_kses_post( __( 'Product short description', 'writetext-ai' ) ); ?>
									</div>
									<div class="wtai-target-length-sublabel">
										<?php echo wp_kses_post( __( 'Target length (in words)', 'writetext-ai' ) ); ?>
									</div>
								</label>
								<div class="wtai-target-length-input-field-wrap" >
									<span class="wtai-min">
										<span><?php echo wp_kses_post( __( 'Min', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" min="1" id="wtai-installation-product-excerpt-min" class="wtai-specs-input wtai-min-text" name="wtai_installation_product_excerpt_min" value="<?php echo esc_attr( wp_unslash( apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' ) ) ); ?>" data-original-value="<?php echo esc_attr( apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' ) ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>">
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
									<span>
										<span class="wtai-text-input-label"><?php echo wp_kses_post( __( 'Max', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" min="1" class="wtai-specs-input wtai-max-text" id="wtai-installation-product-excerpt-max" name="wtai_installation_product_excerpt_max" value="<?php echo esc_attr( wp_unslash( apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' ) ) ); ?>" data-original-value="<?php echo esc_attr( apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' ) ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>">
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
								</div>
							</div>
							<!-- End: Default short product desc length -->

							<!-- Start: Default category desc length -->
							<div class="wtai-button-text-length wtai-category-desc">
								<label>
									<div class="wtai-target-length-label">
										<?php echo wp_kses_post( __( 'Category description', 'writetext-ai' ) ); ?>
									</div>
									<div class="wtai-target-length-sublabel">
										<?php echo wp_kses_post( __( 'Target length (in words)', 'writetext-ai' ) ); ?>
									</div>
								</label>
								<div class="wtai-target-length-input-field-wrap" >
									<span class="wtai-min">
										<span><?php echo wp_kses_post( __( 'Min', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-installation-category-description-min" name="wtai_installation_category_description_min" class="wtai-specs-input wtai-min-text" value="<?php echo esc_attr( wp_unslash( apply_filters( 'wtai_global_settings', 'wtai_installation_category_description_min' ) ) ); ?>" data-original-value="<?php echo esc_attr( apply_filters( 'wtai_global_settings', 'wtai_installation_category_description_min' ) ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" >
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
									<span>
										<span class="wtai-text-input-label"><?php echo wp_kses_post( __( 'Max', 'writetext-ai' ) ); ?></span>
										<span class="wtai-input-group">
											<input type="number" id="wtai-installation-category-description-max" name="wtai_installation_category_description_max"  class="wtai-specs-input wtai-max-text" value="<?php echo esc_attr( wp_unslash( apply_filters( 'wtai_global_settings', 'wtai_installation_category_description_max' ) ) ); ?>" data-original-value="<?php echo esc_attr( apply_filters( 'wtai_global_settings', 'wtai_installation_category_description_max' ) ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>">
											<span class="wtai-plus-minus-wrapper">
												<span class="dashicons dashicons-plus wtai-txt-plus"></span>
												<span class="dashicons dashicons-minus wtai-txt-minus"></span>
											</span>
										</span>
									</span>
								</div>
							</div>
							<!-- End: Default category desc length -->
						</div>
					</div>
					<!-- End: Default desc length -->
				</div>
				<!-- End: Default desc length -->

				<!-- Start: Keyword optimization -->
				<?php
				require WTAI_ABSPATH . 'templates/admin/metabox/keyword-optimization-settings.php';
				?>
				<!-- End: Keyword optimization -->		
				 
				<!-- Start: Time transfer -->
				<?php
				require WTAI_ABSPATH . 'templates/admin/metabox/time-transfer-settings.php';
				?>
				<!-- End: Time transfer -->
			</div>
		</div>
	</div>
   
	<?php
	do_action( 'wtai_country_selection_popup' );
	?>
		
</form>

<?php do_action( 'wtai_v2_popup_placeholder' ); ?>
<?php do_action( 'wtai_check_api_status_nonce' ); ?>

<div class="wtai-footer-mobile-settings-wrap" >
	<?php do_action( 'wtai_admin_mobile_footer' ); ?>
</div>


