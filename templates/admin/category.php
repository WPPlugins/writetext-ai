<?php
/**
 * Product category metabox template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wtai_is_single = true;
$post_id_init   = 0;

$source = get_option( 'wtai_installation_source', '' );

$product_edit_nonce = wp_create_nonce( 'wtai-nonce' );

$global_rule_fields         = apply_filters( 'wtai_global_rule_fields', array() );
$max_other_product_length   = isset( $global_rule_fields['maxOtherDetailsLength'] ) ? $global_rule_fields['maxOtherDetailsLength'] : 0;
$max_representative_product = isset( $global_rule_fields['maxRepresentativeProducts'] ) ? $global_rule_fields['maxRepresentativeProducts'] : WTAI_MAX_REPRESENTATIVE_PRODUCT;

/* translators: %s: Max keyword length */
$rep_product_disabled_tooltip = '<span class="wtai-rep-prod-tooltip" >' . sprintf( __( 'You can only add up to %s products. Please remove an existing product to add a new one.', 'writetext-ai' ), $max_representative_product ) . '</span>';

$cannot_transfer_class = '';
if ( ! wtai_current_user_can( 'writeai_transfer_generated_text' ) ) {
	$cannot_transfer_class = 'wtai-disabled-transfer-for-user';
}

$field_types_with_templates = wtai_get_all_field_types_with_templates();
?>

<form method="post" id="wtai-edit-product-line-form" data-nonce="<?php echo esc_attr( $product_edit_nonce ); ?>" >
	
<div class="wrap wtai-edit-product-line <?php echo esc_attr( $cannot_transfer_class ); ?>">
	<?php require WTAI_ABSPATH . 'templates/admin/submit-review.php'; ?>
	<div class="wtai-header-wrapper">
		<div class="wtai-header-title">
			<h1 class="wp-heading-inline wtai-post-title wtai-post-data-json" data-postfield="post_title"></h1>
			<p class="wtai-permalink-wrapper"><a href="#" class="wtai-post-data-json" data-postfield="post_permalink" style="display:none;"></a></p>
			<input type="hidden" class="wtai-product-short-title wtai-post-data-json" data-postfield="product_short_title" />
		</div>
		<div class="wtai-header-configuration">
			<div class="wtai-review-wrapper">
				<?php if ( wtai_current_user_can( 'writeai_mark_reviewed' ) ) : ?>
					<input type="checkbox" disabled class="wtai-post-data wtai-review-check" data-postfield="wtai_review" name="wtai_review" value="1"  /> <label for="wtai_review"><?php echo wp_kses_post( __( 'Mark as reviewed', 'writetext-ai' ) ); ?></label>
					<div class="wtai-tooltip"><span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
						<div class="wtai-tooltiptext"><div class="wtai-tooltip-arrow wtai-noshadow"></div>
						<?php
						echo '<p>' . wp_kses_post( __( 'Check this box to keep track of the categories where you have reviewed the text. This is especially helpful if you have an internal workflow where text needs to go through a review process first before being published on the website. This checkbox does not affect the live content, it is only a classification.', 'writetext-ai' ) ) . '</p>
						<p>' . wp_kses_post( __( 'You can filter reviewed categories by selecting “Reviewed” under the “Filter by WriteText.ai status” dropdown in the category list.', 'writetext-ai' ) ) . '</p>';
						?>
						</div>
					</div>
				<?php endif; ?>
				
			</div>
			<span class="wtai-product-pager-wrapper">
				<a href="#" class="button wtai-button-prev disabled">
					<span class="dashicons dashicons-arrow-left-alt2"></span>
				</a>
				<a href="#" class="button wtai-button-next disabled">
					<span class="dashicons dashicons-arrow-right-alt2"></span>
				</a>
			</span>
		</div>
	</div>
	<hr class="wp-header-end">
		<?php wp_nonce_field( 'writext_ai_edit_product', '_wpnonce' ); ?>
		<div id="poststuff">
			<div id="post-body" class="metabox-holder columns-2">
				<div id="post-body-content" style="position: relative;"></div>
				
				<div id="postbox-container-1" class="postbox-container">
					<div id="side-sortables" class="meta-box-sortables wtai-ui-sortable">
						<div id="wtai-submitdiv" class="postbox wtai-metabox">
							<div class="postbox-header">
								<h2 class="hndle ui-sortable-handle wtai-post-data-json" data-postfield="post_status_ucfirst">
									<span class="wtai-mb-headline wtai-transfer-to-wc-headline-wrap" >
										<?php if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) { ?>	
											<span class="wtai-step-guideline wtai-step-guideline-7" ><?php echo wp_kses_post( __( 'Step 6', 'writetext-ai' ) ); ?></span>
										<?php } ?>
										<span class="wtai-transfer-to-wc-headline" ><?php echo wp_kses_post( __( 'Transfer to WooCommerce', 'writetext-ai' ) ); ?></span>
									</span>
								</h2>
								<div class="wtai-tooltip">
									<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
									<div class="wtai-tooltiptext">
										<div class="wtai-tooltip-arrow"></div>
										<?php
										echo '<p>' . wp_kses_post( __( "When you're done generating and/or editing text, you have the option to save the draft inside WriteText.ai or transfer the text to WooCommerce. Transferring your text to WooCommerce will publish it on the website.", 'writetext-ai' ) ) . '</p>
										<p>' . wp_kses_post( __( 'Note: Any media or shortcode you have inserted in your current WooCommerce text will be overwritten when you transfer from WriteText.ai.', 'writetext-ai' ) ) . '</p>';
										?>
									</div>
								</div>
								<div class="handle-actions hide-if-no-js">
									<a type="button" class="handlediv" aria-expanded="false"><span class="toggle-indicator" aria-hidden="true"></span></a>
								</div>
							</div>
							<div class="inside">
								<div class="submitbox" id="submitpost">
									<div id="minor-publishing">
										<div id="minor-publishing-actions">
											<div id="save-action">
												<?php if ( wtai_current_user_can( 'writeai_generate_text' ) ) : ?> 
													<a class="button wtai-button-interchange wtai-bulk-button-text wtai-bulk-button-save-text disabled" data-typesave="bulk_generated" value="<?php echo wp_kses_post( __( 'Save', 'writetext-ai' ) ); ?>"><?php echo wp_kses_post( __( 'Save', 'writetext-ai' ) ); ?></a>
												<?php endif; ?>
											</div>
											<div id="wtai-preview-action-setup">
												<a class="button wtai-button-preview" value="<?php echo wp_kses_post( __( 'Preview changes', 'writetext-ai' ) ); ?>"><?php echo wp_kses_post( __( 'Preview changes', 'writetext-ai' ) ); ?></a>
												<div class="wtai-tooltip">
													<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
													<div class="wtai-tooltiptext">
														<div class="wtai-tooltip-arrow"></div>
														<?php echo wp_kses_post( __( 'Save your changes to preview how they will look on your website.', 'writetext-ai' ) ); ?>
													</div>
												</div>	
											</div>
											<div class="clear"></div>
										</div>
									</div>
									<input name="wtai_edit_post_id" class="wtai-post-data-json" data-postfield="post_id" type="hidden" id="wtai-edit-post-id"  value="" />
									<?php if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) : ?>
										<div id="major-publishing-actions">
											<div id="publishing-action">
												<a class="button button-primary button-large  wtai-button-interchange wtai-bulk-button-text wtai-bulk-button-transfer-text disabled" data-typesave="bulk_transfer" >
													<?php echo wp_kses_post( __( 'Transfer selected to WooCommerce', 'writetext-ai' ) ); ?>
												</a>												
											</div>											

											<div class="clear"></div>
										</div>
									<?php endif; ?>	
								</div>
							</div>
						</div>

						<?php do_action( 'wtai_ads_placeholder' ); ?>

						<?php
						$post_attr_other_product_details_class = '';
						if ( ! wtai_current_user_can( 'writeai_orderproduct_details' ) ) {
							$post_attr_other_product_details_class = ' wtai-not-allowed-element ';
						}

						$post_attr_class = '';
						if ( ! wtai_current_user_can( 'writeai_generate_text' ) ) {
							$post_attr_class = ' wtai-not-allowed-element ';
						}
						?>

						<div id="wtai-woocommerce-category-image" class="postbox wtai-metabox">
							<div class="postbox-header">
								<h2 class="hndle ui-sortable-handle">
									<span class="wtai-mb-headline" >
										<span class="wtai-step-guideline wtai-step-guideline-3" ><?php echo wp_kses_post( __( 'Step 2', 'writetext-ai' ) ); ?></span>
										<?php echo wp_kses_post( __( 'Category image', 'writetext-ai' ) ); ?>
									</span>
								</h2>
								<div class="wtai-tooltip">
									<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
									<div class="wtai-tooltiptext">
										<div class="wtai-tooltip-arrow"></div>
										<?php
										echo '<p>' . wp_kses_post( __( 'If available, you can let AI analyze the category image in order to generate more accurate and relevant text. Please check that the image accurately represents the category (i.e., it is not some kind of placeholder or a generic image for your shop).', 'writetext-ai' ) ) . '</p>';
										?>
									</div>
								</div>
								<div class="handle-actions hide-if-no-js">
									<a type="button" class="handlediv" aria-expanded="false"><span class="toggle-indicator" aria-hidden="true"></span></a>
								</div>
							</div>
							<div class="postbox-content inside <?php echo esc_attr( $post_attr_class ); ?>" > 
								<div class="wtai-category-image-wrap" >
									<?php echo '<p class="wtai-cat-no-image-wrap" >' . wp_kses_post( __( 'No image found.', 'writetext-ai' ) ) . '</p>'; ?>
								</div>
							</div>
						</div>
						
						<div id="wtai-woocommerce-product-attributes" class="postbox wtai-metabox">
							<div class="postbox-header">
								<h2 class="hndle ui-sortable-handle">
									<span class="wtai-mb-headline" >
										<span class="wtai-step-guideline wtai-step-guideline-4" ><?php echo wp_kses_post( __( 'Step 3', 'writetext-ai' ) ); ?></span>
										<?php echo wp_kses_post( __( 'Representative products', 'writetext-ai' ) ); ?>
									</span>
								</h2>
								<div class="wtai-tooltip">
									<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
									<div class="wtai-tooltiptext">
										<div class="wtai-tooltip-arrow"></div>
										<?php
										/* translators: %s: Max representative product count. */
										echo '<p>' . wp_kses_post( sprintf( __( 'Select up to %s products that best represent this category. WriteText.ai will use available data from these products — such as product names, descriptions, and images — as reference when generating the category text. Only products with a published or private status are available for selection.', 'writetext-ai' ), $max_representative_product ) ) . '</p>';
										echo '<p>' . wp_kses_post( __( 'If enabled, Product Research will also analyze these representative products online to add missing context and improve the quality and relevance of the generated content.', 'writetext-ai' ) ) . '</p>';
										?>
									</div>
								</div>
								<div class="handle-actions hide-if-no-js">
									<a type="button" class="handlediv" aria-expanded="false"><span class="toggle-indicator" aria-hidden="true"></span></a>
								</div>
								
							</div>							
							
							<div class="postbox-content inside" > 
								<div class="wtai-category-product-research-wrap <?php echo esc_attr( $post_attr_class ); ?>" >
									<div class="wtai-category-product-research-container" >
										<div class="wtai-category-product-research-inner" >
											<input type="checkbox" id="wtai-product-research-enabled-single" class="wtai-product-research-enabled-single" />

											<input type="checkbox" id="wtai-product-research-enabled-single-mask" class="wtai-product-research-enabled-single-mask" style="display:none;" disabled />

											<?php
											$product_research_img = WTAI_DIR_URL . 'assets/images/product-research.png';
											if ( function_exists( 'wtai_is_wp_admin_modern' ) && wtai_is_wp_admin_modern() ) {
												$product_research_img = WTAI_DIR_URL . 'assets/images/wp_7_0/img_product research_7_0.svg';
											}
											?>
											<div class="wtai-info-icon-image" ><img src="<?php echo esc_attr( $product_research_img ); ?>" alt="" /></div>
											<div class="wtai-alt-text rel wtai-details"><?php echo wp_kses( __( 'Product research', 'writetext-ai' ) . ' <span class="wtai-product-attribute-sub-text" >' . __( '(AI-powered research to improve writing accuracy)', 'writetext-ai' ), wtai_kses_allowed_html() ); ?></span></div>
										</div>
									</div>
								</div>

								<div class="wtai-representative-product-wrap <?php echo esc_attr( $post_attr_class ); ?>" >
									<div class="wtai-representative-product-input-wrap" title="<?php echo esc_attr( $rep_product_disabled_tooltip ); ?>" >
										<div class="wtai-representative-product-input-container" >
											<input type="text" class="wtai-representative-product-input" placeholder="<?php echo wp_kses_post( __( 'Select or enter product name', 'writetext-ai' ) ); ?>" />
										</div>

										<div class="wtai-representative-product-input-items-wrap" >
											<?php echo wp_kses_post( __( 'No product/s found.', 'writetext-ai' ) ); ?>
										</div>
									</div>											

									<div class="wtai-representative-product-items-wrap" >
										<div class="wtai-representative-product-empty" >
											<span class="wtai-representative-product-empty-text" >
												<?php echo wp_kses_post( __( 'Your selected product/s will display here.', 'writetext-ai' ) ); ?>
											</span>
										</div>

										<div class="wtai-representative-product-counter-wrap" >
											(<span class="wtai-rpc-item-count" >0</span>/<span class="wtai-rpc-total" ><?php echo esc_attr( $max_representative_product ); ?></span>)
										</div>
										<div class="wtai-representative-product-items-list" >
										</div>
									</div>
								</div>									

								<ul class="wtai-post-data <?php echo esc_attr( $post_attr_other_product_details_class ); ?>" data-postfield="product_attr">
									<li class="text wtai-char-count-parent-wrap wtai-other-product-details-main-wrap">
										<input type="checkbox"  id="wtai-other-product-details" class="wtai-attr-checkboxes wtai-post-data" data-postfield="otherproductdetails_checked" data-apiname="otherproductdetails" value="1" />
										
										<label class="wtai-details" for="wtai-other-product-details" >
											<strong><?php echo wp_kses_post( __( 'Other details', 'writetext-ai' ) ); ?></strong>
											<div class="wtai-details"><?php echo wp_kses_post( __( 'Use a comma to separate details.', 'writetext-ai' ) ); ?></div>
										</label>

										<div class="wtai-otherproddetails-container" >
											<?php echo wp_kses( wtai_get_field_template( 0, 'otherproductdetails', '', '', '', isset( $global_rule_fields['maxOtherDetailsLength'] ) ? $global_rule_fields['maxOtherDetailsLength'] : 0 ), wtai_kses_allowed_html() ); ?>
										</div>
									</li>
								</ul>
							</div>
						</div>

						<!-- Start: Additional prompt field -->
						<div id="wtai-additional-prompt-metabox" class="postbox wtai-metabox">
							<div class="postbox-header">
								<h2 class="hndle ui-sortable-handle">
									<span class="wtai-mb-headline" >
										<?php echo wp_kses_post( __( 'Additional prompt', 'writetext-ai' ) ); ?>
									</span>
								</h2>
								<div class="wtai-tooltip">
									<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
									<div class="wtai-tooltiptext"><div class="wtai-tooltip-arrow"></div>
									<?php
									echo '<p>' . wp_kses_post( __( 'Enter any additional instructions for the AI to follow when generating text. These instructions will be added to the prompt that the AI uses to generate text.', 'writetext-ai' ) ) . '</p>';
									?>
									</div>
								</div>
								<div class="handle-actions hide-if-no-js"><a type="button" class="handlediv" aria-expanded="false"><span class="toggle-indicator" aria-hidden="true"></span></a></div>
							</div>
							<div class="postbox-content inside <?php echo esc_attr( $post_attr_other_product_details_class ); ?>" >
								<div class="wtai-additional-prompt-wrap" >
									<textarea id="wtai-additional-prompt-field" class="wtai-max-length-field wtai-additional-prompt-field" maxlength="<?php echo esc_attr( $max_other_product_length ); ?>" disabled></textarea>
							
									<div class="wtai-additional-prompt-bottom-wrap" >
										
										<p class="wtai-sub-desc" ><?php echo wp_kses_post( __( 'Use a comma to separate details.', 'writetext-ai' ) ); ?></p>
										
										<div class="wtai-char-count-wrap">
											<span class="wtai-additional-prompt-count">0</span>/<span class="wtai-max-count"><?php echo esc_attr( $max_other_product_length ); ?></span> <?php echo wp_kses_post( __( ' Char', 'writetext-ai' ) ); ?>
										</div>
									</div>
								</div>
							</div>
						</div>
						<!-- END: Additional prompt field -->
					</div>
				</div>
				<div id="postbox-container-2" class="postbox-container">

					<div id="normal-sortables" class="meta-box-sortables wtai-ui-sortable ">
						<?php do_action( 'wtai_product_category_main_metabox' ); ?>
						<?php
						// TODO: Update PO files.
						/* translators: %s: max meta title limit */
						$page_title_tooltip  = '<p>' . sprintf( __( 'WriteText.ai aims to generate a title with around %s characters, based on current SEO best practices. The current meta title saved for the category is displayed in the box on the right for your reference only.', 'writetext-ai' ), WTAI_PAGE_TITLE_TEXT_LIMIT ) . '</p>';
						$page_title_tooltip .= '<p>' . sprintf( __( 'To customize how titles are structured or written, you can set up a template for meta titles in the backend under Templates. If you have not set up or assigned any templates, WriteText.ai will generate a title based on its default approach using your category data.', 'writetext-ai' ), WTAI_PAGE_TITLE_TEXT_LIMIT ) . '</p>';

						// TODO: Update PO files.
						/* translators: %s: max meta description limit */
						$page_description_tooltip = '<p>' . sprintf( __( 'WriteText.ai aims to generate a description with around %s characters, based on current SEO best practices. The current meta description saved for the category is displayed in the box on the right for your reference only.', 'writetext-ai' ), WTAI_MAX_PAGE_DESCRIPTION_LIMIT ) . '</p>';

						// TODO: Update PO files.
						$product_description_tooltip  = '<p>' . __( 'The current category description saved for the category is displayed in the box on the right for your reference only.', 'writetext-ai' ) . '</p>';
						$product_description_tooltip .= '<p>' . __( 'Target length<br/>', 'writetext-ai' ); // TODO: Update PO files.
						$product_description_tooltip .= __( "Indicate your target length by setting a minimum and maximum word count. WriteText.ai will aim to generate text within the number you set, but it may give you more or less words than expected from time to time. Note that your credit cost will depend on the target length you set so make sure to set a reasonable target range. This target length is only considered when you don't have a template selected.", 'writetext-ai' );
						$product_description_tooltip .= '<p>' . __( 'Templates<br/>', 'writetext-ai' ); // TODO: Update PO files.
						$product_description_tooltip .= __( 'To better customize how descriptions are structured or written, you can set up a template for category descriptions in the backend under Templates. If you haven’t set or assigned a template, WriteText.ai will generate the text based on its default approach using your category data and the target length you define. When a template is used, the target length setting is ignored and content is generated based on the structure of the template. An estimated credit cost is shown in the preview panel based on the content sections included.', 'writetext-ai' );

						// TODO: Update PO files.
						/* translators: %s: max open graph limit */
						$open_graph_tooltip = '<p>' . sprintf( __( 'This is the text that appears in the preview when you share the category page on social media sites like Facebook, X (Twitter), or LinkedIn. WriteText.ai aims to generate text with more or less %s characters, based on current best practices. The current Open Graph text saved for the category is displayed in the box on the right for your reference only.', 'writetext-ai' ), WTAI_MAX_OPEN_GRAPH_LIMIT ) . '</p>';

						$tooltiptext_array = array(
							'page_title'           => $page_title_tooltip,
							'page_description'     => $page_description_tooltip,
							'category_description' => $product_description_tooltip,
							'open_graph'           => $open_graph_tooltip,
						);

						foreach ( $columns as $column_key => $column_label ) {
							$column_label    = $column_label;
							$text_length_min = apply_filters( 'wtai_global_settings', 'wtai_installation_' . $column_key . '_min' );
							$text_length_max = apply_filters( 'wtai_global_settings', 'wtai_installation_' . $column_key . '_max' );

							$column_cb_is_checked = '';
							if ( $wtai_preselected_types && in_array( $column_key, $wtai_preselected_types, true ) ) {
								$column_cb_is_checked = 'checked';
							}

							$force_disable        = false;
							$force_disable_class  = '';
							$force_disabled_label = '';
							$forced_disable_cb    = '';

							if ( ! wtai_is_category_text_field_supported_by_seo_plugin( $column_key, $source ) ) {
								$force_disable        = true;
								$force_disable_class  = 'wtai-disabled-seo-field closed';
								$forced_disable_cb    = 'disabled';
								$column_cb_is_checked = '';

								if ( wtai_no_seo_plugin_used() ) {
									$force_disabled_label .= ' <span class="wtai-seo-field-disabled-label">' . esc_html__( '(No supported SEO plugin found)', 'writetext-ai' ) . '</span>';
								} elseif ( wtai_seo_plugin_supports_only_category_description( $source ) ) {
									$force_disabled_label .= ' <span class="wtai-seo-field-disabled-label">' . esc_html__( '(field not supported by SEO plugin)', 'writetext-ai' ) . '</span>';
								}
							}
							?>
							<div id="wtai-product-details-<?php echo esc_attr( $column_key ); ?>" class="postbox wtai-metabox wtai-loading-metabox wtai-metabox-<?php echo esc_attr( $column_key ); ?> <?php echo esc_attr( $force_disable_class ); ?>"  data-type="<?php echo esc_attr( $column_key ); ?>">
								
								<div class="postbox-header">
									<input data-checked="<?php echo esc_attr( $column_cb_is_checked ); ?>" <?php echo esc_attr( $forced_disable_cb ); ?> class="wtai-checkboxes disabled wtai-init-fields" <?php echo esc_attr( $column_cb_is_checked ); ?> type="checkbox"  data-type="<?php echo esc_attr( $column_key ); ?>" disabled />

									<h2 class="hndle ui-sortable-handle"><span><?php echo wp_kses_post( $column_label ) . '' . wp_kses_post( $force_disabled_label ); ?></span></h2>
									
									<div class="wtai-status-postheader">
										<span class="wtai-rewrite-checking-label wtai-status-label wtai-status-label-rewrite hidden">
											<span class="wtai-extension-review-label" ></span>
											<span class="wtai-extension-review-comment-form" ></span>
										</span>
									</div>

									<div class="wtai-tooltip">
										<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
										<div class="wtai-tooltiptext">
											<div class="wtai-tooltip-arrow"></div>
											<?php echo wp_kses( $tooltiptext_array[ $column_key ], wtai_kses_allowed_html() ); ?>
										</div>
									</div>
									<div class="handle-actions hide-if-no-js">
										<a type="button" class="handlediv" aria-expanded="false"><span class="toggle-indicator" aria-hidden="true"></span></a>
									</div>
									<?php do_action( 'wtai_product_generate_cancel_popup' ); ?>
								</div>
								
								<div class="inside">		
									<?php
									$top_content_row_class = '';
									if ( ( $text_length_min && $text_length_max ) || in_array( $column_key, $field_types_with_templates, true ) ) {
										$top_content_row_class .= ' wtai-col-row-top-content-wrapper-has-data ';
									}
									?>
									<div class="wtai-col-row-top-content-wrapper <?php echo esc_attr( $top_content_row_class ); ?>" >
										<?php
										$template_key = $column_key;
										if ( 'page_title' === $column_key ) {
											$template_key = 'category_page_title';
										}

										// If template is enabled, display notice.
										if ( $text_length_min && $text_length_max && in_array( $template_key, $field_types_with_templates, true ) ) {
											?>
											<div id="wtai-template-target-length-notice" class="wtai-template-target-length-notice-single wtai-template-target-length-notice wtai-custom-notice notice-warning wtai-notice" style="" >
												<p>
												<?php
												/* translators: %s: backend login link */
												echo wp_kses_post( sprintf( __( 'Target length is not considered when you use a template. To set up and assign templates to this webshop, go to your <a href="%s" target="_blank" >platform.writetext.ai</a> account.', 'writetext-ai' ), WTAI_BACKEND_LINK ) );
												?>
												</p>
											</div>
											<?php
										}
										?>

										<?php
										$min_output_words = $global_rule_fields['minOutputWords'];
										$max_output_words = $global_rule_fields['maxOutputWords'];

										$custom_template_wrapper_class = '';
										if ( $text_length_min && $text_length_max ) {
											$custom_template_wrapper_class = 'wtai-with-text-length';
										}

										if ( ( $text_length_min && $text_length_max ) || in_array( $template_key, $field_types_with_templates, true ) ) {
											$custom_template_wrapper_class .= ' wtai-template-selection-wrapper-has-data ';
										}
										?>
										<div class="wtai-field-template-selection-main-wrapper <?php echo esc_attr( $custom_template_wrapper_class ); ?>" >
											<div class="wtai-field-template-selection-wrapper" >
												<?php
												if ( in_array( $template_key, $field_types_with_templates, true ) ) {
													?>
													<div class="wtai-field-template-selection-inner-wrapper" >
														<label for="wtai-field-template-selection-<?php echo esc_attr( $template_key ); ?>" ><?php echo wp_kses_post( __( 'Template', 'writetext-ai' ) ); ?></label>
														<select id="wtai-field-template-selection-<?php echo esc_attr( $template_key ); ?>" 
															class="wtai-field-template-selection wtai-field-template-selection-<?php echo esc_attr( $template_key ); ?>" 
															data-type="<?php echo esc_attr( $template_key ); ?>" >

															<option value="0" ><?php echo wp_kses_post( __( 'No template', 'writetext-ai' ) ); ?></option>																
														</select>
														<div class="wtai-tooltip wtai-field-template-selection-tooltip">
															<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
															<div class="wtai-tooltiptext"><div class="wtai-tooltip-arrow"></div>
															<?php echo wp_kses( __( "Don’t see any templates? You can create and assign them in <a href='https://platform.writetext.ai/webshops' target='_blank' >platform.writetext.ai.</a> Assigned templates will appear here.", 'writetext-ai' ), wtai_kses_allowed_html() ); ?>
															</div>
														</div>
													</div>
													<?php
												}
												?>
																											
											</div>

											<div class="wtai-field-template-selection-length-wrapper" >
												<div class="wtai-button-spin-wrapper wtai-field-length-wrapper <?php echo ( $text_length_min && $text_length_max ) ? 'with_text_length' : 'wtai-with-no-text-length'; ?>">
													
													<?php // Move the class and other required data in wtai-button-left-wrapper from the button. ?>
													<div class="wtai-button-left-wrapper wtai-generate-text wtai-generate-text-single-<?php echo esc_attr( $column_key ); ?>" data-type="<?php echo esc_attr( $column_key ); ?>">
														
														<?php if ( $text_length_min && $text_length_max ) { ?>													
															<div class="wtai-button-text-length wtai-tooltip-single-length-set" >
																<label><?php echo wp_kses_post( __( 'Target length (in words)', 'writetext-ai' ) ); ?></label>
																<span class="wtai-min">
																	<span><?php echo wp_kses_post( __( 'Min', 'writetext-ai' ) ); ?></span>
																	<span class="wtai-input-group">
																		<input type="number" id="<?php echo esc_attr( $column_key ) . '_length_min'; ?>" class="wtai-specs-input wtai-min-text" value="<?php echo esc_attr( wp_unslash( $text_length_min ) ); ?>" data-original-value="<?php echo esc_attr( $text_length_min ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" />
																		<span class="wtai-plus-minus-wrapper">
																			<span class="dashicons dashicons-plus wtai-txt-plus"></span>
																			<span class="dashicons dashicons-minus wtai-txt-minus"></span>
																		</span>
																	</span>
																</span>
																<span>
																	<span class="wtai-text-input-label"><?php echo wp_kses_post( __( 'Max', 'writetext-ai' ) ); ?></span>
																	<span class="wtai-input-group">
																		<input type="number" class="wtai-single-product-max-length wtai-specs-input wtai-max-text" data-type="<?php echo esc_attr( $column_key ); ?>" id="<?php echo esc_attr( $column_key ) . '_length_max'; ?>" value="<?php echo esc_attr( wp_unslash( $text_length_max ) ); ?>" data-original-value="<?php echo esc_attr( $text_length_max ); ?>" data-mintext="<?php echo esc_attr( $min_output_words ); ?>" data-maxtext="<?php echo esc_attr( $max_output_words ); ?>" />
																		<span class="wtai-plus-minus-wrapper">
																			<span class="dashicons dashicons-plus wtai-txt-plus"></span>
																			<span class="dashicons dashicons-minus wtai-txt-minus"></span>
																		</span>
																	</span>
																</span>
															</div>
														<?php } // End if. ?>
													</div>
												</div>
											</div>
										</div>
									</div>

									<div class="wtai-col-row-wrapper">									
										<div class="wtai-columns-3 wtai-col-row wtai-generate-value-wrapper">											
											<?php
											$column_label_formatted = strtolower( $column_label );
											if ( 'open_graph' === $column_key ) {
												$column_label_formatted = __( 'Open Graph text', 'writetext-ai' );
											}

											echo wp_kses( wtai_get_field_template( $post_id_init, $column_key, $column_label_formatted ), wtai_kses_allowed_html() );
											?>
										</div>

										<div class="columns-2 wtai-col-row wtai-single-transfer-btn-wrapper">
											<?php if ( wtai_current_user_can( 'writeai_transfer_generated_text' ) ) : ?>
											<button type="button" class="button wtai-single-transfer-btn wtai-disabled-button" 
												data-type="<?php echo esc_attr( $column_key ); ?>" 
											><span class="dashicons dashicons-arrow-right-alt2"></span></button>
											<?php endif; ?>
										</div>

										<div class="wtai-columns-1 wtai-col-row wtai-current-value-wrapper" >
											<?php echo wp_kses( wtai_get_field_template_current( $post_id_init, $column_key, $column_label_formatted ), wtai_kses_allowed_html() ); ?>
										</div>
									</div>									
								</div>
							</div>
						<?php } // End foreach. ?>

						<?php do_action( 'wtai_admin_mobile_footer' ); ?>
					</div>		
					
					<div class="wtai-category-single-spacer" ></div>
				</div>
			</div>
		</div>
	</div>

	<div class="wtai-image-popup">
		<div class="wtai-image-popup-content">
			<span class="wtai-btn-close-popup">&nbsp;</span>
			<div class="wtai-image-popup-inner"><img src="" /></div>
		</div>
	</div>

	<input type="hidden" class="wtai-keyword-analysis-view" id="wtai-keyword-analysis-view" value="0" />
	
	<input type="hidden" class="wtai-record-featured-image-id" id="wtai-record-featured-image-id" value="" />
	<input type="hidden" class="wtai-record-gallery-image-ids" id="wtai-record-gallery-image-ids" value="" />
	<input type="hidden" class="wtai-single-generate-request-id" id="wtai-single-generate-request-id" value="" />

	<input type="hidden" class="wtai-feedback-nonce" value="<?php echo esc_attr( wp_create_nonce( 'wtai_feedback_nonce' ) ); ?>" />
</form>
