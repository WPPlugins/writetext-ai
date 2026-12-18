<?php
/**
 * Keyword single step 1 metabox template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
$max_keyword_length = isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD;

$single_search_intents         = wtai_get_search_intents();
$single_search_intent_selected = array( WTAI_DEFAULT_SEARCH_INTENT );

$page_record_type = wtai_get_current_page_type();

$keyword_postbox_class = '';
if ( ! wtai_current_user_can( 'writeai_keywords' ) ) {
	$keyword_postbox_class = ' wtai-not-allowed-element ';
}
?>
<div id="wtai-keywords-list" class="postbox">	
	<div class="postbox-header">
		<h2 class="hndle ui-sortable-handle">
			<div class="wtai-mb-headline-flex-wrap">
				<span class="wtai-mb-headline wtai-mb-headline-has-featured-badge" >
					<span class="wtai-step-guideline wtai-step-guideline-1" ><?php echo wp_kses_post( __( 'Step 1', 'writetext-ai' ) ); ?></span>
					<span class="wtai-mb-headline-span-title" ><?php echo wp_kses_post( __( 'Keyword optimization pipeline', 'writetext-ai' ) ); ?></span>					
				</span>
				
				<?php
				require WTAI_ABSPATH . 'templates/admin/metabox/keyword-locale.php';
				?>
			</div>
		</h2>

		<div class="wtai-tooltip">
			<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
			<div class="wtai-tooltiptext wtai-single-edit-tooltip-text">
				<div class="wtai-tooltip-arrow"></div>
				<?php
				echo '<p><strong>' . wp_kses_post( __( 'Target keywords', 'writetext-ai' ) ) . '</strong></p>';
				echo '<p>' . wp_kses_post( __( 'Target keywords allow you to guide the AI toward optimizing your content for specific search terms. How you can use them depends on your plan.', 'writetext-ai' ) ) . '</p>';
				echo '<p><strong>' . wp_kses_post( __( 'Starter Plan', 'writetext-ai' ) ) . '</strong></p>';
				echo '<p>' . wp_kses_post( __( 'In the Starter plan, you can manually add target keywords before generating content. This is ideal if you already know which keywords you want to focus on. However, the full keyword optimization pipeline—including keyword analysis, ranking insights, clustering, and automation—is only available in the Pro plan.', 'writetext-ai' ) ) . '</p>';
				echo '<p><strong>' . wp_kses_post( __( 'Pro Plan', 'writetext-ai' ) ) . '</strong></p>';
				echo '<p>' . wp_kses_post( __( 'Pro unlocks the full keyword optimization pipeline (<a href="https://writetext.ai/guide-keyword-optimization" target="_blank" >read the complete guide here</a>): an AI-powered keyword analysis tool that uses the keyword ladder strategy to help you gradually improve your category page rankings.', 'writetext-ai' ) ) . '</p>';

				if ( 'category' === $page_record_type ) {
					echo '<p>' . wp_kses_post( __( "Before starting, you can optionally add seed keywords—these help guide the AI during analysis, but aren’t guaranteed to be used if they don't match the category context.", 'writetext-ai' ) ) . '</p>';
				} else {
					echo '<p>' . wp_kses_post( __( "Before starting, you can optionally add seed keywords—these help guide the AI during analysis, but aren't guaranteed to be used if they don't match the product context.", 'writetext-ai' ) ) . '</p>';
				}

				echo '<p>' . wp_kses_post( __( 'Once you click "Start AI-powered keyword analysis", the system will:', 'writetext-ai' ) ) . '</p>';

				echo '<ul>';
				if ( 'category' === $page_record_type ) {
					echo '<li>' . wp_kses_post( __( 'Discover keywords your category pages already rank for', 'writetext-ai' ) ) . '</li>';
					echo '<li>' . wp_kses_post( __( 'Suggest new keyword ideas using category data, image analysis, and online research', 'writetext-ai' ) ) . '</li>';
				} else {
					echo '<li>' . wp_kses_post( __( 'Discover keywords your product pages already rank for', 'writetext-ai' ) ) . '</li>';
					echo '<li>' . wp_kses_post( __( 'Suggest new keyword ideas using product data, image analysis, and online research', 'writetext-ai' ) ) . '</li>';
				}

					echo '<li>' . wp_kses_post( __( 'Automatically organize keyword suggestions into cluster-based pipelines, starting with low-difficulty terms and progressing to higher-volume, more competitive ones', 'writetext-ai' ) ) . '</li>';
					echo '<li>' . wp_kses_post( __( 'Allow you to create your own custom pipelines to set specific keywords and stages for targeting', 'writetext-ai' ) ) . '</li>';
					echo '<li>' . wp_kses_post( __( 'Provide keyword insights such as search volume, competition level, and search intent', 'writetext-ai' ) ) . '</li>';
				echo '</ul>';
				echo '<p>' . wp_kses_post( __( "You can continue to manually add target keywords as needed to further refine the AI's output.", 'writetext-ai' ) ) . '</p>';

				if ( 'category' === $page_record_type ) {
					echo '<p>' . wp_kses_post( __( 'Due to the complex nature of this process, starting AI-powered keyword analysis may take some time. You can click on "Automatically generate text when keyword analysis is done" to streamline the process. Make sure to select the text types you want to generate before starting AI-powered keyword analysis.', 'writetext-ai' ) ) . '</p>';
				} else {
					echo '<p>' . wp_kses_post( __( 'Due to the complex nature of this process, starting AI-powered keyword analysis may take some time. You can click on "Automatically generate text when keyword analysis is done" or enable Full Automation in bulk to streamline the process. Make sure to select the text types you want to generate before starting AI-powered keyword analysis.', 'writetext-ai' ) ) . '</p>';
				}

				echo '<p><strong>' . wp_kses_post( __( 'How the keyword optimization pipeline works', 'writetext-ai' ) ) . '</strong></p>';
				echo '<p><i>' . wp_kses_post( __( 'Starting with low-difficulty keywords:', 'writetext-ai' ) ) . '</i><br>';
				echo wp_kses_post( __( 'The pipeline identifies keywords with lower competition but good search potential.', 'writetext-ai' ) ) . '</p>';
				echo '<p><i>' . wp_kses_post( __( 'Progressive optimization:', 'writetext-ai' ) ) . '</i><br>';

				if ( 'category' === $page_record_type ) {
					echo wp_kses_post( __( 'As your category page starts to rank for low-difficulty keywords, the pipeline gradually recommends optimizing for higher-difficulty keywords.', 'writetext-ai' ) ) . '</p>';
				} else {
					echo wp_kses_post( __( 'As your product page starts to rank for low-difficulty keywords, the pipeline gradually recommends optimizing for higher-difficulty keywords.', 'writetext-ai' ) ) . '</p>';
				}

				echo '<p><i>' . wp_kses_post( __( 'Automation and notifications:', 'writetext-ai' ) ) . '</i><br>';
				echo wp_kses_post( __( 'WriteText.ai automates much of this process, analyzing keyword trends and notifying you when pages are ready for the next optimization step. Depending on your preferences, it can fully automate regenerating text with updated keywords and transferring to WooCommerce, just regenerate and notify you for review, or prompt you to check and initiate regenerating text yourself.', 'writetext-ai' ) ) . '</p>';
				echo '<p><i>' . wp_kses_post( __( 'Iterative content refinement:', 'writetext-ai' ) ) . '</i><br>';
				echo wp_kses_post( __( 'At every stage, the pipeline ensures your content is updated and optimized for current keyword trends, helping you maintain relevance and visibility.', 'writetext-ai' ) ) . '</p>';
				?>
			</div>	
		</div>
		<div class="handle-actions hide-if-no-js">
			<a type="button" class="handlediv" aria-expanded="false"><span class="toggle-indicator" aria-hidden="true"></span></a>
		</div>
	</div>
	<div class="inside wtai-keyword-analysis-options-wrap <?php echo esc_attr( $keyword_postbox_class ); ?>" >
		<div class="wtai-keyword-optimization-main-wrap" >
			<div class="wtai-keyword-optimization-wrap" >
				<div class="wtai-keyword-optimization-image-wrap" >
					<div class="wtai-keyword-optimization-image" >
						<img data-id="0" data-placeholder="<?php echo esc_url( wc_placeholder_img_src() ); ?>" src="<?php echo esc_url( wc_placeholder_img_src() ); ?>" />
					</div>					
				</div>				
				
				<div class="wtai-keyword-optimization-keyword-content-wrap" >
					<!-- Start: Input form -->
					<div class="wtai-keyword-optimization-keyword-input-form-wrap wtai-ko-step1 wtai-ko-input-form-field-wrap" >
						<div class="wtai-keyword-optimization-keyword-input-label-wrap" >
							<div class="wtai-keyword-optimization-keyword-input-label" >
								<div class="wtai-keyword-optimization-keyword-input-label-text" >
									<span class="wtai-ko-label" ><?php echo wp_kses_post( __( 'Add keywords', 'writetext-ai' ) ); ?></span>
									<span class="wtai-ko-counter-wrap">(<span class="wtai-ko-counter-current">0</span>/<span class="wtai-ko-counter-max"><?php echo wp_kses_post( $max_keyword_length ); ?></span>)</span>
									<span class="wtai-ko-optional"> <?php echo wp_kses_post( __( '(optional)', 'writetext-ai' ) ); ?></span>

									<div class="wtai-keyword-optimization-keyword-input-label-tooltip wtai-tooltip">
										<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
										<div class="wtai-tooltiptext">
											<div class="wtai-tooltip-arrow"></div>
											<?php
											echo '<p>' . wp_kses_post( __( '<strong>(Optional)</strong> In the Starter plan, you can manually add target keywords to guide content generation.', 'writetext-ai' ) ) . '</p>';

											if ( 'category' === $page_record_type ) {
												echo '<p>' . wp_kses_post( __( 'In the Pro plan, this field is used to enter optional seed keywords that help kickstart AI-powered keyword analysis. These keywords serve as starting points for identifying high-potential terms, but may not always be included in the final pipeline. If you don’t enter any, WriteText.ai will automatically generate seed keywords based on your category name, product names within the category (up to 100, randomly selected), and image analysis. Pro users can also create custom pipelines after analysis to directly target specific keywords they want to optimize for.', 'writetext-ai' ) ) . '</p>';
											} else {
												echo '<p>' . wp_kses_post( __( 'In the Pro plan, this field is used to enter optional seed keywords that help kickstart AI-powered keyword analysis. These keywords serve as starting points for identifying high-potential terms, but may not always be included in the final pipeline. If you don’t enter any, WriteText.ai will automatically generate seed keywords based on your product name, online research, and image analysis. Pro users can also create custom pipelines after analysis to directly target specific keywords they want to optimize for.', 'writetext-ai' ) ) . '</p>';
											}
											?>
										</div>	
									</div>
								</div>								
							</div>
						</div>

						<div class="wtai-keyword-optimization-keyword-input-wrap wtai-loading-data" >
							<div class="wtai-keyword-optimization-keyword-selected-wrap" >
								<div class="wtai-keyword-optimization-keyword-input-field-wrap" >
									<input type="text" class="wtai-keyword-optimization-keyword-input-field" title="<?php /* translators: %s: Max keyword allowed. */ echo wp_kses_post( sprintf( __( 'You can only add up to %s. Remove a keyword to add a new one.', 'writetext-ai' ), $max_keyword_length ) ); ?>" 
										placeholder="<?php echo esc_attr( __( 'Type a keyword...', 'writetext-ai' ) ); ?>" maxlength="<?php echo esc_attr( $global_rule_fields['maxKeywordLength'] ); ?>" />
									<div class="wtai-error-input-notice-msg" ></div>
								</div>
							</div>
						</div>

						<div class="wtai-keyword-optimization-keyword-input-note" >
							<div class="wtai-keyword-optimization-keyword-input-note-left wtai-keyword-input-label-subtext" >
								<?php
								/* translators: %s: max keyword length */
								echo wp_kses_post( sprintf( __( 'Enter up to %s keywords. Press [ENTER] or use a comma to separate each keyword.', 'writetext-ai' ), $max_keyword_length ) );
								?>
							</div>
							<div class="wtai-keyword-optimization-keyword-input-note-right" >
								<div class="wtai-char-count-wrap wtai-ko-char-count-wrap">
									<span class="wtai-char-count">0</span>/<span class="wtai-max-count"><?php echo wp_kses_post( $global_rule_fields['maxKeywordLength'] ); ?></span><?php echo wp_kses_post( __( ' Char', 'writetext-ai' ) ); ?>
								</div>
							</div>
						</div>
					</div>
					<!-- End: Input form -->

					<!-- Start: keyword items -->
					<div class="wtai-keyword-optimization-keyword-items-wrap wtai-ko-step2" >
						<div class="wtai-keyword-optimization-keyword-input-label" >
							<div class="wtai-keyword-optimization-keyword-input-label-text" >
								<span class="wtai-ko-label" ><?php echo wp_kses_post( __( 'Currently optimized for:', 'writetext-ai' ) ); ?></span>

								<div class="wtai-keyword-optimization-keyword-input-label-tooltip wtai-tooltip">
									<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
									<div class="wtai-tooltiptext">
										<div class="wtai-tooltip-arrow"></div>
										<?php echo wp_kses_post( __( 'These are the keywords currently applied in the text, either used exactly as is or integrated in a semantically relevant way.', 'writetext-ai' ) ); ?>
									</div>	
								</div>
							</div>
						</div>

						<div class="wtai-keyword-optimization-keyword-items-list-wrap" >
						</div>
					</div>
					<!-- End: keyword items -->

					<!-- Start: Keyword optimization bottom content -->
					<div class="wtai-keyword-optimization-bottom-content-wrap" >
						<!-- Start: Keyword optimization CTA -->
						<div class="wtai-keyword-optimization-cta-wrap" >
							<div class="wtai-keyword-optimization-cta-left-wrap" >
								<div class="wtai-keyword-optimization-bottom-header-wrap" >
									<div class="wtai-keyword-optimization-bottom-text-wrap" >
										<span class="wtai-keyword-optimization-bottom-text-title"><?php echo wp_kses_post( __( 'Advanced keyword optimization', 'writetext-ai' ) ); ?></span>

										<?php do_action( 'wtai_product_single_premium_badge', 'wtai-premium-keywords-bottom-content' ); ?>
									</div>
								</div>
								
								<div class="wtai-single-keyword-item-search-intent-wrap" >
									<label class="wtai-single-keyword-search-intent-label <?php echo WTAI_PREMIUM ? '' : 'wtai-disabled-premium-feature'; ?>" >
										<span><?php echo wp_kses_post( __( 'Search intent', 'writetext-ai' ) ); ?></span>	
										
										<div class="wtai-single-search-intent-tooltip wtai-tooltip wtai-small-screen-tooltip">
											<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
											<div class="wtai-tooltiptext">
												<div class="wtai-tooltip-arrow"></div>
												<?php
												require WTAI_ABSPATH . 'templates/admin/intent-tooltip.php';
												?>
											</div>	
										</div>
									</label>

									<div class="wtai-single-keyword-search-intent-option-list wtai-keyword-search-intent-option-list wtai-loading-data" >
										<?php
										foreach ( $single_search_intents as $single_search_intent_key => $single_search_intent_value ) {
											$single_selected_search_intent       = '';
											$single_selected_search_intent_class = '';
											if ( $single_search_intent_selected && in_array( $single_search_intent_key, $single_search_intent_selected, true ) ) {
												$single_selected_search_intent       = 'checked';
												$single_selected_search_intent_class = 'wtai-active';
											}

											$intent_tooltip_title = '';
											$intent_tooltip_class = '';
											if ( 'navigational' === $single_search_intent_key ) {
												$intent_tooltip_title = __( 'Users have a specific website or web page in mind and are using search engines to navigate there directly.', 'writetext-ai' );
												$intent_tooltip_class = 'wtai-intent-has-message-tooltip';
											} elseif ( 'informational' === $single_search_intent_key ) {
												$intent_tooltip_title = __( 'Users seek information on a specific topic, intending to learn something.', 'writetext-ai' );
												$intent_tooltip_class = 'wtai-intent-has-message-tooltip';
											}
											?>
											<div class="wtai-single-keyword-search-intent-option-item <?php echo esc_attr( $intent_tooltip_class ); ?> wtai-keyword-search-intent-option-item wtai-keyword-search-intent-option-item-<?php echo esc_attr( $single_search_intent_key ); ?> <?php echo esc_attr( $single_selected_search_intent_class ); ?> <?php echo WTAI_PREMIUM ? '' : 'wtai-disabled-premium-button'; ?>" 
												data-id="<?php echo esc_attr( $single_search_intent_key ); ?>" 
												title="<?php echo esc_attr( $intent_tooltip_title ); ?>" 
												>
												<input type="checkbox" id="wtai-keyword-search-intent-<?php echo esc_attr( $single_search_intent_key ); ?>" 
													class="wtai-single-keyword-search-intent-cb wtai-keyword-search-intent-cb" 
													value="<?php echo esc_attr( $single_search_intent_key ); ?>" 
													<?php echo esc_attr( $single_selected_search_intent ); ?> />
												<span class="wtai-keyword-search-intent-item-label" ><?php echo esc_html( $single_search_intent_value ); ?></span>
											</div>
											<?php
										}
										?>
									</div>

									<div class="wtai-single-search-intent-tooltip wtai-tooltip wtai-wide-screen-tooltip">
										<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
										<div class="wtai-tooltiptext">
											<div class="wtai-tooltip-arrow"></div>
											<?php
											require WTAI_ABSPATH . 'templates/admin/intent-tooltip.php';
											?>
										</div>	
									</div>
								</div>

								<div class="wtai-negative-keywod-link-wrap" >
									<a class="<?php echo WTAI_PREMIUM ? '' : 'wtai-disabled'; ?>" href="<?php echo esc_url( 'https://platform.writetext.ai/keyword/negative-keywords' ); ?>" target="_blank" ><?php echo wp_kses_post( __( 'Review negative keywords', 'writetext-ai' ) ); ?></a>
								</div>
							</div>
							<div class="wtai-keyword-optimization-cta-right-wrap" >
								<div class="wtai-keyword-optimization-cta-item wtai-ko-step1" >
									<?php if ( wtai_current_user_can( 'writeai_keywords' ) ) { ?>
										<input type="button" disabled class="button button-primary wtai-keyword-optimization-start-analysis-btn <?php echo WTAI_PREMIUM ? '' : 'wtai-disabled-premium-button'; ?>" data-action="start" 
											value="<?php echo wp_kses_post( __( 'Start AI-powered keyword analysis', 'writetext-ai' ) ); ?>" />	
									<?php } ?>	
								</div>

								<div class="wtai-keyword-optimization-cta-item wtai-ko-step2" >
									<div class="wtai-keyword-optimization-cta-restart-analysis-wrap" >
										<?php if ( wtai_current_user_can( 'writeai_keywords' ) ) { ?>
											<a href="#" class="wtai-restart-keyword-analysis-btn" data-action="restart" 
												data-label1="<?php echo wp_kses_post( __( 'Restart AI-powered keyword analysis', 'writetext-ai' ) ); ?>"
												data-label2="<?php echo wp_kses_post( __( 'Manually enter keywords', 'writetext-ai' ) ); ?>" >
												<span class="wtai-refresh-ico"></span>
												<span class="wtai-restart-keyword-analysis-btn-label" >
													<?php
													echo WTAI_PREMIUM ?
														wp_kses_post( __( 'Restart AI-powered keyword analysis', 'writetext-ai' ) ) :
														wp_kses_post( __( 'Manually enter keywords', 'writetext-ai' ) );
													?>
												</span>
											</a>
										<?php } ?>

										<?php if ( wtai_current_user_can( 'writeai_keywords' ) ) { ?>
											<button type="button" class="button button-primary wtai-view-current-pipeline-btn <?php echo WTAI_PREMIUM ? '' : 'wtai-disabled-premium-button'; ?>"
												data-action="view" value="1" >
												<span class="wtai-loading-txt"><?php echo wp_kses_post( __( 'See current pipeline', 'writetext-ai' ) ); ?></span><span class="wtai-loading-ico"></span></button>
										<?php } ?>
									</div>
								</div>

								<div  class="wtai-keyword-optimization-footer-wrap">
									<div class="wtai-ko-step2" >
										<div class="wtai-keyword-optimization-status-wrap wtai-notice-status-inprogress" >
											<div class="wtai-keyword-optimization-status-inprogress" ><span class="wtai-inprogress-ico" ></span> <span class="wtai-keyword-optimization-status-inprogress-txt" ><?php echo wp_kses_post( __( 'Keyword optimization currently in progress', 'writetext-ai' ) ); ?></span></div>
										</div>

										<div class="wtai-keyword-optimization-status-wrap wtai-notice-status-refresh-inprogress" >
											<div class="wtai-keyword-optimization-status-refresh-inprogress" ><span class="wtai-inprogress-ico" ></span> <?php echo wp_kses_post( __( 'Keyword optimization currently refreshing', 'writetext-ai' ) ); ?></div>
										</div>
									</div>

									<!-- END: Keyword optimization CTA -->
									<div class="wtai-ko-auto-generate-wrap wtai-ko-step1" >
										<?php if ( wtai_current_user_can( 'writeai_keywords' ) ) { ?>
											<label for="wtai-keyword-auto-generate-cb" class="wtai-keyword-auto-generate-label wtai-loading-data <?php echo WTAI_PREMIUM ? '' : 'wtai-disable-premium-feature'; ?>"
												data-label1="<?php echo esc_attr( __( 'Automatically generate text when keyword analysis is done', 'writetext-ai' ) ); ?>"
												data-label2="<?php echo esc_attr( __( 'Automatically rewrite text when keyword analysis is done', 'writetext-ai' ) ); ?>"
											>
												<input type="checkbox" disabled id="wtai-keyword-auto-generate-cb" class="wtai-keyword-auto-generate-cb" <?php echo WTAI_PREMIUM ? '' : 'disabled'; ?> />

												<span class="wtai-keyword-auto-generate-cb-txt" ><?php echo wp_kses_post( __( 'Automatically generate text when keyword analysis is done', 'writetext-ai' ) ); ?></span>
											</label>
										<?php } ?>
									</div>

									<!-- Start: Failed Keyword optimization Notice -->
									<div class="wtai-keyword-optimization-status-wrap wtai-notice-status-failed" >
										<div class="wtai-keyword-optimization-status-failed" ><span class="wtai-failed-notice-ico" ></span> <?php echo wp_kses_post( __( 'The previous keyword analysis processing failed, you can restart to try again.', 'writetext-ai' ) ); ?></div>									
									</div>
									<!-- END: Failed Keyword optimization Notice -->
								</div>
							</div>
						</div>		
					</div>
					<!-- End: Keyword optimization bottom content -->
				</div>
			</div>
		</div>
	</div>
</div>

<input type="hidden" class="wtai-post-data wtai-keyword-location-code" data-postfield="keyword_country" value="" />
<input type="hidden" class="wtai-last-keyword-optimization-status-txt" value='' />
