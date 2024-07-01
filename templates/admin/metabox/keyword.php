<?php
/**
 * Product keyword metabox template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$global_rule_fields = apply_filters( 'wtai_global_rule_fields', array() );
$max_keyword_length = isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD;
?>
<div id="keywords-list" class="postbox">	
	<div class="postbox-header">
		<h2 class="hndle ui-sortable-handle">
			<span class="wta-mb-headline wta-mb-headline-has-featured-badge" >
				<span class="wta-step-guideline wta-step-guideline-1" ><?php echo wp_kses_post( __( 'Step 1', 'writetext-ai' ) ); ?></span>
				<span class="wta-mb-headline-span-title" ><?php echo wp_kses_post( __( 'Keyword analysis', 'writetext-ai' ) ); ?></span>
				
				<?php do_action( 'wtai_product_single_premium_badge', 'wta-premium-keyword' ); ?>
			</span>
		</h2>
		<div class="tooltip"><span class="icon-tooltip dashicons dashicons-editor-help"></span>
			<div class="tooltiptext"><div class="tooltip__arrow"></div>
			<?php
			echo '<p class="heading">' . wp_kses_post( __( 'Target keywords', 'writetext-ai' ) ) . '</p>';

			/* translators: %s: number of keywrods that can be added */
			echo '<p>' . wp_kses_post( sprintf( __( 'Click the "Do keyword analysis" button to add up to %s target keywords for your product page. This will also open the dashboard where you can get keyword ideas as well as data on search volume and difficulty from Google and other search sources. If there are no target keywords added, WriteText.ai will generate text based on the product name and selected product attributes.', 'writetext-ai' ), $max_keyword_length ) ) . '</p>
				<p class="heading">' . wp_kses_post( __( 'Semantic keywords', 'writetext-ai' ) ) . '</p>
				<p>' . wp_kses_post( __( 'Semantic keywords are words or phrases that are closely related to a primary keyword or topic, which helps search engines and users understand the context and meaning of a piece of content. Using semantic keywords in your content can improve its relevance and quality. WriteText.ai automatically suggests semantic keywords related to your product name and target keywords. Click on the semantic keyword if you want it to be considered in generating your product texts.', 'writetext-ai' ) ) . '</p>

				<p class="heading">' . wp_kses_post( __( 'Keyword density', 'writetext-ai' ) ) . '</p>
				<p>' . wp_kses_post( __( 'Keyword density refers to the percentage of times your target keyword or semantic keyword appears throughout the page, in comparison to the total number of words in it. In WriteText.ai, we only take into account the text visible on your page — which are the product description or the product short description. This means that the meta title, meta description, and Open Graph text are not counted. There may also be cases where you only use the product description in the page and not the product short description or vice versa. We advise you to leave the field empty for the text type you are not using so that you can get an accurate keyword density. You can see the keyword density percentage displayed next to every keyword in this section.', 'writetext-ai' ) ) . '</p>';
			?>
			</div>	
		</div>
		<div class="handle-actions hide-if-no-js"><a type="button" class="handlediv" aria-expanded="false"><span class="toggle-indicator" aria-hidden="true"></span></a></div>
	</div>
	
	<?php
	$global_rule_fields         = apply_filters( 'wtai_global_rule_fields', array() );
	$max_keyword_count          = isset( $global_rule_fields['maxKeywords'] ) ? $global_rule_fields['maxKeywords'] : WTAI_MAX_KEYWORD;
	$max_semantic_keyword_count = isset( $global_rule_fields['maxSemanticKeywords'] ) ? $global_rule_fields['maxSemanticKeywords'] : 0;
	?>
	<div class="inside wta-keyword-analysis-options-wrap <?php echo WTAI_PREMIUM ? '' : 'wta-disable-premium-feature'; ?>" >
		<div class="col-row-wrapper">
			<div class="col-left-wrapper ">
				<div class=" target-keywords-wrapper">
					<div class="target-keywords-header-wrapper">
						<span onclick="getKeywordPopin(this);" class="button button-primary keyword-analysis disabled"><?php echo wp_kses_post( __( 'Do keyword analysis', 'writetext-ai' ) ); ?></span>
					</div>

					<div class="target-keywords-main-list-wrapper" >
						<div class="target-keywords-main-list-left-wrapper" >
							<span class="hdg"><?php echo wp_kses_post( __( 'Target keywords', 'writetext-ai' ) ); ?> <span class="keyword-max-count-wrap keyword-max-count-wrap-left">(<span class="keyword-count">0</span>/<span class="keyword-max-count"><?php echo wp_kses_post( $max_keyword_count ); ?></span>)</span></span>
						</div>
						<div class="target-keywords-main-list-right-wrapper" >
							<div class="target-keywords-list-wrapper post-data" data-postfield="keywords"></div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-right-wrapper semantic-keywords-wrapper">
				<div class="semantic-keywords-wrapper-header-wrapper">
					<span class="header-title col-wide">
						<span class="wta-mb-headline" >
							<span class="wta-step-guideline wta-step-guideline-2" ><?php echo wp_kses_post( __( 'Step 2', 'writetext-ai' ) ); ?></span>
							
							<span><?php echo wp_kses_post( __( 'Select semantic keywords', 'writetext-ai' ) ); ?> </span>

							<?php if ( $max_semantic_keyword_count > 0 ) { ?>
								<span class="semantic-keyword-counter-wrap" title="<?php echo wp_kses_post( __( 'You have selected the maximum number of semantic keywords.', 'writetext-ai' ) ); ?>" >
									(<span class="active-count">0</span>/<span class="max-count"><?php echo wp_kses_post( $max_semantic_keyword_count ); ?></span>)
								</span>
							<?php } ?>
						</span>
					</span>
				</div>
				<div class="semantic-keywords-wrapper-list-wrapper" data-postfield="keyword_semantic">
					<div class="semantic-keywords-wrapper-list">
						<div class="header-label  post-data-json" data-postfield="post_title"></div>
						<div class="semantic-list post-data product-title-semantic-list" data-postfield="product_title_semantic"></div>
					</div>
					<div class="data-semantic-keywords-wrapper-list-wrapper post-data" data-postfield="keyword_semantic"></div>
				</div>
				<div class="target-keywords-density-wrapper">
					<div class="target-keywords-highlight-wrapper">
						<label class="wta-highlight-cb-wrap" for="highlight">
							<input type="checkbox" name="wta_highlight" id="highlight" data-postfield="wta_highlight" class="post-data wta-highlight-check keywords-highlight disabled" value="1"><?php echo wp_kses_post( __( 'Highlight keywords and semantic keywords', 'writetext-ai' ) ); ?>
						</label>

						<label class="wta-highlight-premium-dummy-cb-wrap" for="wta_highlight_dummy_cb" style="display: none" >
							<input type="checkbox" name="wta_highlight_dummy_cb" id="wta_highlight_dummy_cb" class="wta-highlight-premium-dummy-cb" value="1" ><?php echo wp_kses_post( __( 'Highlight keywords and semantic keywords', 'writetext-ai' ) ); ?>
						</label>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>