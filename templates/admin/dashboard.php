<?php
/**
 * Main dashboard template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>

<div class="writetext-table-list-wrapper wrap writetext-main">
	<div class="top-header dashboard">
		<div class="inner-flex">
				<span class="global-loader" style="display:none;"></span>

				<div class="product-list-dashboard-wrap" >     
					<?php if ( wtai_is_country_selection_hidden() ) { ?> 
						<span class="wta-country-global"  >
							<span class="dashicons dashicons-country"></span><span class="hist-text-log"><?php echo wp_kses_post( __( 'Country', 'writetext-ai' ) ); ?></span>
						</span>          
					<?php } ?>     
					<span class="historyglobal" onclick="gethistoryglobalpopin(this)"  >
						<span class="dashicons dashicons-backup"></span><span class="hist-text-log"><?php echo wp_kses_post( __( 'History log', 'writetext-ai' ) ); ?></span>
					</span>
				</div>
				<button class="btn-close-historyglobal"><span class="dashicons dashicons-no-alt"></span></button>
		</div>
	</div>
	<div id="imaginaryDivTopheader"></div>
	<div class="title-header">
		<img class="logo" width="200" src="<?php echo esc_url( WTAI_DIR_URL . 'assets/images/logo_writetext.svg' ); ?>" alt="logo">
	</div>
	<?php

	$status_views_list = $wtai_product_list_table->get_views();
	$status_views      = array();
	foreach ( $status_views_list as $status_key => $status_value ) {
		$status_views[] = '<li class="' . $status_key . '">' . $status_value . '</li>';
	}
	?>
	<ul class="subsubsub status-view">
		<?php echo wp_kses_post( implode( ' | ', $status_views ) ); ?>
	</ul>

	<?php
	$request_uri_action = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	?>
	<div id="frm-search-products" class="wta-frm-search-products" >
		<p class="search-box">
			<label class="screen-reader-text" for="post-search-input"><?php echo wp_kses_post( __( 'Search products:', 'writetext-ai' ) ); ?></label>
			<input type="search" id="post-search-input" name="s" value="<?php echo esc_attr( wp_unslash( _admin_search_query() ) ); ?>">
			<input type="button" id="search-product-submit" class="button" value="<?php echo wp_kses_post( __( 'Search products', 'writetext-ai' ) ); ?>">
		</p>
	</div>
	<div class="show-comparison wta-show-comparison">
		<?php
		$wta_comparison_status = wtai_get_user_comparison_cb();
		if ( $wta_comparison_status && $wta_comparison_status > 0 ) {
			$checked = 'checked';
		} else {
			$checked = '';
		}

		?>
		<input type="checkbox" name="wta_comparison" id="comparison" value="1" <?php echo esc_attr( $checked ); ?> />
		<label for="comparison"><?php echo wp_kses_post( __( 'Show text preview on hover', 'writetext-ai' ) ); ?></label>

	</div>
	<?php $wtai_product_list_table->display(); ?>
	<div class="content">
		<div class="wta-history global">
			<div class="d-inner-wrapper">
				<div class="wta-history-header"><?php echo wp_kses_post( __( 'History log', 'writetext-ai' ) ); ?></div>
				<div class="wta-history-filter">
					<div class="wta-history-filter-form">
					<span class="wta-history-date-from calendarfield"><input type="text" class="history-date history-date-from" data-field="from" placeholder="<?php echo wp_kses_post( __( 'Start date', 'writetext-ai' ) ); ?>" /></span>
					<span class="wta-history-date-to calendarfield"><input type="text" class="history-date history-date-to" data-field="to" placeholder="<?php echo wp_kses_post( __( 'End date', 'writetext-ai' ) ); ?>"  /></span>
					<span class="wta-history-date-author"><select class="history-author"><option value="" class="author-default"><?php echo wp_kses_post( __( 'Filter by user', 'writetext-ai' ) ); ?></option></select></span>
					<span class="wta-history-date-action"><a href="#" class="button history-filter"><?php echo wp_kses_post( __( 'Filter', 'writetext-ai' ) ); ?></a></span>
					</div>
				</div>
				<div class="wta-history-content"></div>
			</div>
		</div>
	</div>

</div>
<?php
global $wtai_product_dashboard;
add_thickbox();
$product_attribute   = $wtai_product_dashboard->get_product_attribute();
$product_fields      = $wtai_product_dashboard->get_product_fields( true, 'transfer' );
$style_and_tones     = $wtai_product_dashboard->get_product_text_style_tone_audiences( '', '', array(), true );
$product_text_fields = $wtai_product_dashboard->get_product_fields( true, 'generate' );

$product_description_length = array(
	'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_min' ),
	'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_description_max' ),
);

$product_excerpt_length = array(
	'min' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_min' ),
	'max' => apply_filters( 'wtai_global_settings', 'wtai_installation_product_excerpt_max' ),
);

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );

$max_other_details_length = isset( $global_rule_fields['maxOtherDetailsLength'] ) ? $global_rule_fields['maxOtherDetailsLength'] : 0;
?>

<div id="bulk-generate-modal"  style="display:none;">
	<div class="header-modal"></div>
	<div class="product-fields-wrapper">
		<div class="product-container product-textfields-container">
			<div class="product-wrap product_all_trigger product-textfield-wrap">
				<span class="product-label-text"><?php echo wp_kses_post( __( 'Generate', 'writetext-ai' ) ); ?></span>
				<div class="label-select-all-wrap"><label for="select_all_generate"><input type="checkbox" name="select_all_generate" id="select_all_generate" class="product-cb-all"/><?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?></label></div>
				<?php echo wp_kses( $product_text_fields, wtai_kses_allowed_html() ); ?>
			</div>
		</div>

		<?php echo wp_kses( $style_and_tones, wtai_kses_allowed_html() ); ?>
	
		<div class="product-container product-attributes-container product_all_trigger bulk-prod-attribute-wrapper">
			<span class="product-attr-title"><?php echo wp_kses_post( __( 'Product attributes', 'writetext-ai' ) ); ?></span>
			<div class="label-select-all-wrap"><label for="select_all_attr"><input type="checkbox" name="select_all_attr" id="select_all_attr" class="product-cb-all"/><?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?></label></div>
		   
			<?php echo wp_kses( $product_attribute, wtai_kses_allowed_html() ); ?>

			<div class="wtai-bulk-other-details-wrap wta-char-count-bulk-parent-wrap" >
				<label for="wtai-bulk-other-details" >
					<span><?php echo wp_kses_post( __( 'Special instructions', 'writetext-ai' ) ); ?></span>
					<div class="wta-special-sintruction-tooltip tooltip">
						<span class="icon-tooltip dashicons dashicons-editor-help"></span>
						<div class="tooltiptext"><div class="tooltip__arrow"></div>
							<?php
							echo wp_kses_post( __( 'Enter other details or instructions that you would like WriteText.ai to consider in generating text for the products you selected (e.g., add information on discounts, special sales, etc). This will not replace any details you may have added in the “Other product details” section in the individual product pages. Special instructions will be cleared at the end of a user session.', 'writetext-ai' ) );
							?>
						</div>	
					</div>
				</label>
				<p class="wtai-sub-desc" ><?php echo wp_kses_post( __( 'Use comma to separate details.', 'writetext-ai' ) ); ?></p>
				<textarea id="wtai-bulk-other-details" class="wta-max-length-field wtai-bulk-other-details" maxlength="<?php echo esc_attr( $max_other_details_length ); ?>" ></textarea>
				<div class="wta-char-count-wrap"><span class="char-count-bulk">0</span>/<span class="max-count"><?php echo esc_attr( $max_other_details_length ); ?></span> <?php echo wp_kses_post( __( ' Char', 'writetext-ai' ) ); ?></div>
			</div>
		</div>
		<?php

		$min_output_words = $global_rule_fields['minOutputWords'];
		$max_output_words = $global_rule_fields['maxOutputWords'];
		?>
		<div class="product-container product-textlength-container">
			<span class="product-textlength-title"><?php echo wp_kses_post( __( 'Product description', 'writetext-ai' ) ); ?></span>
			
			<div class="product-textlength-field-container desc button-text-length tooltip-bulk-length-set" >
				<label class="bulk-length-label"><?php echo wp_kses_post( __( 'Target length (in words)', 'writetext-ai' ) ); ?></label>
				<span class="product-textlength-field-wrapper min">
					<span class="text-label"><?php echo wp_kses_post( __( 'Min', 'writetext-ai' ) ); ?></span>
					<span class="input-group">
						<input type="number" id="product_description_length_min" class="specs-input min-text" value="<?php echo esc_attr( wp_unslash( $product_description_length['min'] ) ); ?>" data-original-value="<?php echo esc_attr( $product_description_length['min'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>"/>
						<span class="plus-minus-wrapper">
							<span class="dashicons dashicons-plus txt-plus"></span>
							<span class="dashicons dashicons-minus txt-minus"></span>
						</span>
					</span>
				</span>
				<span class="product-textlength-field-wrapper">
					<span class="text-label"><?php echo wp_kses_post( __( 'Max', 'writetext-ai' ) ); ?></span>
					<span class="input-group">
						<input type="number" id="product_description_length_max" class="bulk-product-max-length specs-input max-text" value="<?php echo esc_attr( wp_unslash( $product_description_length['max'] ) ); ?>" data-original-value="<?php echo esc_attr( $product_description_length['max'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>"/>
						<span class="plus-minus-wrapper">
							<span class="dashicons dashicons-plus txt-plus"></span>
							<span class="dashicons dashicons-minus txt-minus"></span>
						</span>
					</span>
				</span>
			</div>
			<span class="product-textlength-title"><?php echo wp_kses_post( __( 'Product short description', 'writetext-ai' ) ); ?></span>
			
			<div class="product-textlength-field-container button-text-length tooltip-bulk-length-set" >
				<label class="bulk-length-label" ><?php echo wp_kses_post( __( 'Target length (in words)', 'writetext-ai' ) ); ?></label>
				<span class="product-textlength-field-wrapper min">
					<span class="text-label"><?php echo wp_kses_post( __( 'Min', 'writetext-ai' ) ); ?></span>
					<span class="input-group">
						<input type="number" id="product_excerpt_length_min" class="specs-input min-text" value="<?php echo esc_attr( wp_unslash( $product_excerpt_length['min'] ) ); ?>" data-original-value="<?php echo esc_attr( $product_excerpt_length['min'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" />
						<span class="plus-minus-wrapper">
							<span class="dashicons dashicons-plus txt-plus"></span>
							<span class="dashicons dashicons-minus txt-minus"></span>
						</span>
					</span>
				</span>
				<span class="product-textlength-field-wrapper">
					<span class="text-label"><?php echo wp_kses_post( __( 'Max', 'writetext-ai' ) ); ?></span>
					<span class="input-group">
						<input type="number" id="product_excerpt_length_max" class="bulk-product-max-length specs-input max-text" value="<?php echo esc_attr( wp_unslash( $product_excerpt_length['max'] ) ); ?>" data-original-value="<?php echo esc_attr( $product_excerpt_length['max'] ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" />
						<span class="plus-minus-wrapper">
							<span class="dashicons dashicons-plus txt-plus"></span>
							<span class="dashicons dashicons-minus txt-minus"></span>
						</span>
					</span>
				</span>
			</div>
			
		</div>

	</div>
	<?php
	$wta_bulk_generate_ppopup = get_user_meta( get_current_user_id(), 'wtai_bulk_generate_popup', true );
	if ( $wta_bulk_generate_ppopup ) {
		$check = 'checked="true"';
	} else {
		$check = '';
	}

	$wta_refproduct_byuser    = get_user_meta( get_current_user_id(), 'wtai_refproduct_byuser', true );
	$wta_refproduct_byuser_cb = get_user_meta( get_current_user_id(), 'wtai_refproduct_byuser_cb', true );

	$check    = '';
	$classref = 'disabled';
	?>
	<?php
			$html      = '<div class="reference-product-wrapper">
						<label for="bulkcustomStyleRefprod">
                        <input type="checkbox" name="bulkcustomStyleRefprod" class="bulkcustomStyleRefprod" data-type="custom-style-refprod" id="bulkcustomStyleRefprod" value="1" ' . $check . '/><span class="wta-ref-product-span-wrap" ><span>' . __( 'Reference product', 'writetext-ai' ) . '</span></span></label>
						<select data-prodid="' . $wta_refproduct_byuser . '" class="bulkcustomStyleRefprodsel ' . $classref . '" name="customStyleRefprodsel" data-type="style" placeholder="' . __( 'Select or enter product name', 'writetext-ai' ) . '">';
				$html .= '</select>
							<div class="tooltip"><span class="icon-tooltip dashicons dashicons-editor-help"></span>
								<div class="tooltiptext"><div class="tooltip__arrow"></div>'
								. '<p>' . __( 'If you have already edited a certain product’s texts to fit the specific style and structure that you want, you can set it as a “Reference product” which WriteText.ai will use as the basis for generating text. When using a reference product, the individual settings for tone, style, and audience will be ignored. Note that image alt text generation will not be affected by the reference product.', 'writetext-ai' ) . '</p>
								<p>' . __( 'Note: The texts that will be used as reference are the ones currently in WordPress. Only products with all text types saved in WordPress will be available for selection in this list.', 'writetext-ai' ) . '</p>
								<p>' . __( 'The credit cost for generating text using a reference product will depend on the length of the reference text and any formatting (e.g., bold, italics, numbered or bulleted lists) applied to it. For a more detailed explanation, you may read our FAQ section on <a href="https://writetext.ai/frequently-asked-questions#credit-cost" target="_blank" >how your credit cost is calculated</a>.', 'writetext-ai' ) . '</p>
								</div>
							</div>
					</div>';
					echo wp_kses( $html, wtai_kses_allowed_html() );
	?>
	<div class="footer-modal d-flex" >
	
		<label class="dont_show_bulk_generate_popup_label" for="wtai-use-ranking-keywords">
			<input type="checkbox" name="wtai-use-ranking-keywords" id="wtai-use-ranking-keywords" value="1"  />
			<?php
				echo wp_kses_post( __( "Use keywords you're currently ranking for", 'writetext-ai' ) );
			?>
		</label>

		<a class="button button-primary" id="generate-bulk-btn" onclick="bulkGenerate(this, event)" > <?php echo wp_kses_post( __( 'Generate', 'writetext-ai' ) ) . ' '; ?><span class="wta-credit-cost-wrap" style="display: none;" > (<?php echo wp_kses_post( __( '<span class="credvalue">0</span> <span class="credLabel" >credits</span>', 'writetext-ai' ) ); ?>)</span></a>
	</div>
</div>

<div id="bulk-transfer-modal" style="display:none;">
	<div class="header-modal"></div>
	<?php echo wp_kses( $product_fields, wtai_kses_allowed_html() ); ?>
	<div class="footer-modal">
		<button class="button button-primary" id="transfer-bulk-btn"  onclick="bulkTransfer(this, event)"> <?php echo wp_kses_post( __( 'Transfer', 'writetext-ai' ) ); ?></button>
	</div>
</div>

<div id="attention-modal" style="display:none;">

	<div class="attention-modal-container">
		<p>  <?php echo wp_kses_post( __( 'Please select some products first.', 'writetext-ai' ) ); ?> </p>
	</div>
	<div class="footer-modal end">
		<button class="button button-primary"  id="attention-ok-btn"><?php echo wp_kses_post( __( 'Ok', 'writetext-ai' ) ); ?></button>
	</div>
	
</div>

<?php do_action( 'wtai_bulk_generate_loader' ); ?>
<?php do_action( 'wtai_bulk_edit_generate_cancel' ); ?>
<?php do_action( 'wtai_bulk_edit_cancel_and_exit' ); ?>
<?php do_action( 'wtai_edit_product_form' ); ?>
<?php do_action( 'wtai_country_selection_popup' ); ?>
<?php do_action( 'wtai_restore_global_setting_completed' ); ?>
<?php do_action( 'wtai_premium_modal' ); ?>
<?php do_action( 'wtai_preprocess_image_loader' ); ?>
<?php do_action( 'wtai_image_confirmation_proceed_loader' ); ?>
<?php do_action( 'wtai_image_confirmation_proceed_bulk_loader' ); ?>
<?php do_action( 'wtai_admin_mobile_footer' ); ?>
