<?php
/**
 * Product filter metabox template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$current_user_id = get_current_user_id();

$style_default   = apply_filters( 'wtai_global_settings', 'wtai_installation_styles' );
$tones_array     = apply_filters( 'wtai_global_settings', 'wtai_installation_tones' );
$audiences_array = apply_filters( 'wtai_global_settings', 'wtai_installation_audiences' );

$tones = '';
if ( ! empty( $tones_array ) ) {
	$tones = implode( ',', $tones_array );
}

$audiences = '';
if ( ! empty( $audiences_array ) ) {
	$audiences = implode( ',', $audiences_array );
}

// Default settings values.
echo '<input type="hidden" id="wtai-settting-style" value="' . esc_attr( wp_unslash( $style_default ) ) . '" />';
echo '<input type="hidden" id="wtai-settting-tones" value="' . esc_attr( wp_unslash( $tones ) ) . '" />';
echo '<input type="hidden" id="wtai-settting-audiences" value="' . esc_attr( wp_unslash( $audiences ) ) . '" />';

$filter_step_number_label     = __( 'Step 4', 'writetext-ai' );
$filter_cta_step_number_label = __( 'Step 5', 'writetext-ai' );
if ( 'product' === wtai_get_current_page_type() ) {
	$filter_step_number_label     = __( 'Step 3', 'writetext-ai' );
	$filter_cta_step_number_label = __( 'Step 4', 'writetext-ai' );
}

$filter_wrap_additional_class = '';
if ( wtai_has_user_role_access_viewer() ) {
	$filter_wrap_additional_class = ' wtai-filter-main-wrap-role-viewer ';
}
?>
<div class="wtai-wp-filter wtai-filter-main-wrap wtai-filter-main-wrap-single <?php echo esc_attr( $filter_wrap_additional_class ); ?>">
		<!-- Start: Trained AI model -->
		<div class="wtai-postbox-process-trained-ai-model">
			<div class="wtai-step-4-container-wrap" >
				<span class="wtai-step-guideline wtai-step-guideline-4" ><?php echo wp_kses_post( $filter_step_number_label ); ?></span>
			</div>

			<div class="wtai-single-voice-style-trained-ai-model-wrap wtai-single-voice-style-wrap">
				<!-- Start: Trained model -->
				<div class="wtai-single-trained-ai-model-wrap" >
					<label class="wtai-single-trained-ai-model-cb-label wtai-trained-model-tooltip-event-wrap" for="wtai-single-voice-style-radio-product-trained-ai-model">
						<input type="radio" name="wtai_single_voice_style_radio_product" id="wtai-single-voice-style-radio-product-trained-ai-model" class="wtai-single-voice-style-radio wtai-single-voice-style-radio-trained-ai-model" value="trained-ai-model" />
						<span class="wtai-single-trained-ai-model-cb-text">
							<?php echo wp_kses_post( __( 'Brand voice', 'writetext-ai' ) ); ?>
						</span>
					</label>
					<div class="wtai-single-trained-ai-model-select-wrap" >
						<div class="wtai-single-trained-ai-model-select-inner-wrap wtai-trained-model-tooltip-event-wrap" >
							<select name="wtai_single_trained_ai_model_select_product" id="wtai-single-trained-ai-model-select-product" class="wtai-single-trained-ai-model-select" >
								<option value="0" ><?php echo wp_kses_post( __( 'Select...', 'writetext-ai' ) ); ?></option>
							</select>
						</div>

						<div class="wtai-trained-ai-model-tooltip wtai-tooltip">
							<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
							<div class="wtai-tooltiptext">
								<div class="wtai-tooltip-arrow"></div>
								<?php
								echo wp_kses_post( wtai_get_brand_voice_tooltip_text() );
								?>
							</div>	
						</div>
					</div>										
				</div>
				<!-- End: Trained model -->
			</div>
		</div>
		<!-- End: Trained AI model -->

		<!-- Start: OR -->
		<div class="wtai-postbox-process-mid">
			<div class="wtai-or-label"><?php echo wp_kses_post( __( 'OR', 'writetext-ai' ) ); ?></div>
		</div>
		<!-- End: OR -->

		<div class="wtai-postbox-process wtai-flex-item wtai-postbox-process-style-tone-audience">		
			<!-- Start: Tone & Style -->
			<div class="wtai-postbox-process-left">
				<div class="wtai-postbox-process-content-left" >				
					<div class="wtai-postbox-process-style-tone-wrapper wtai-single-voice-style-wrap wtai-single-voice-style-active-wrap" >
						<div class="wtai-tone-and-styles-wrapper wtai-postbox-process-wrapper wtai-tone-and-style-form-wrapper">
							<div class="wtai-tone-and-styles-label wtai-tone-and-styles-label-1">
								<label for="wtai-single-voice-style-radio-product-general" class="wtai-single-voice-style-cb-label" >
									<input type="radio" name="wtai_single_voice_style_radio_product" id="wtai-single-voice-style-radio-product-general" class="wtai-single-voice-style-radio" value="general" checked />
									<?php echo wp_kses_post( __( 'Tones & Style', 'writetext-ai' ) ); ?>
								</label>
							</div>
							<div class="wtai-tone-and-styles-select wtai-tone-and-style-form-select">
								<span class="wtai-button-label wtai-tone-style-filter-label" data-type="tone_and_style" >
									<span class="wtai-button-num"><?php echo wp_kses_post( $style_and_tones_count ); ?></span>&nbsp;<?php echo wp_kses_post( __( 'Selected', 'writetext-ai' ) ); ?>
								</span>
								<?php echo wp_kses( $style_and_tones_list, wtai_kses_allowed_html() ); ?>
							</div>
						</div>

						<div class="wtai-tone-and-styles-wrapper wtai-postbox-process-wrapper wtai-audiences-form-wrapper">
							<div class="wtai-tone-and-styles-label wtai-tone-and-styles-label-2">
								<label for="wtai-single-voice-style-radio-product-general" class="wtai-single-voice-style-cb-label" >
									<?php echo wp_kses_post( __( 'Audience', 'writetext-ai' ) ); ?>
								</label>
							</div>
							<div class="wtai-tone-and-styles-select wtai-audiences-form-select">
								<span class="wtai-button-label wtai-audience-filter-label"  data-type="audiences" class="wtai-audiences-dropdown" >
									<span class="wtai-button-num"><?php echo wp_kses_post( $audience_cont ); ?></span>&nbsp;<?php echo wp_kses_post( __( 'Selected', 'writetext-ai' ) ); ?>
								</span>
								<?php echo wp_kses( $audience_list, wtai_kses_allowed_html() ); ?>
								<div class="wtai-tooltip">
									<span class="wtai-icon-tooltip dashicons dashicons-editor-help"></span>
									<div class="wtai-tooltiptext">
										<div class="wtai-tooltip-arrow"></div>
										<?php
										echo '<p>' . wp_kses_post( __( 'Select one or more tones to set the overall mood and attitude of the text, and then choose a style to set the voice and structure of the text.', 'writetext-ai' ) ) . '</p>';

										if ( wtai_is_formal_informal_lang_supported() ) {
											echo '<p>' . wp_kses_post( __( 'If you\'re aiming to write formally, you can check the "Highlight potentially incorrect pronouns" box to see informal pronouns in the text.', 'writetext-ai' ) ) . '</p>';
										}

										echo '<p>' . wp_kses_post( __( "Select the applicable audience for your product so WriteText.ai can generate text that will appeal to them.  If you don't select an audience, the generated text will default to a “neutral” audience. WriteText.ai also suggests more specific target markets based on your keywords. Click on the audience to select it or type in your own custom audience in the box.", 'writetext-ai' ) ) . '</p>';

										echo '<p>' . wp_kses_post( __( 'If you want more precise control based on your own brand guidelines or existing content, you can build a brand voice instead.', 'writetext-ai' ) ) . '</p>';
										?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<!-- End: Tone & Style -->
		</div>		
	</div>
</div>

<div class="wtai-filter-main-actions" >
	<div class="wtai-collapse-expand-wrapper" >
		<ul class="subsubsub wtai-flex-item">
			<li class="wtai-filter-cb-publish">
				<label for="wtai-checkboxes-all">
					<input type="checkbox" id="wtai-checkboxes-all" class="wtai-checkboxes-all disabled wtai-init-fields" disabled /> 
					<a href="#" class="wtai-select-all-checkbox  disabled wtai-init-fields"><?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?> </a> |
				</label>
			</li>
			<li class="wtai-filter-cb-byorder">
				<a href="#"  class="wtai-select-all-checkbox-expand"><?php echo wp_kses_post( __( 'Collapse', 'writetext-ai' ) ); ?>/<?php echo wp_kses_post( __( 'Expand all', 'writetext-ai' ) ); ?></a>
			</li>
		</ul>
	</div>

	<?php if ( wtai_current_user_can( 'writeai_generate_text' ) ) { ?>
		<div class="wtai-generate-wrapper wtai-postbox-process-wrapper wtai-flex-item">
			<?php
			$generate_type_selected = 'generate';
			?>
			<div class="wtai-generate-cta-radio-wrap" >
				<div class="wtai-step-5-container-wrap wtai-step-generate-container-wrap" >
					<span class="wtai-step-guideline wtai-step-guideline-5" ><?php echo wp_kses_post( $filter_cta_step_number_label ); ?></span>
				</div>
				<div class="wtai-cta-radio-container-wrap" >
					<div class="wtai-cta-radio-option-wrap" >
						<label class="wtai-cta-radio-label" >
							<input type="radio" <?php echo checked( $generate_type_selected, 'generate' ); ?> id="wtai-cta-generate-type-generate" name="wtai_cta_generate_type" value="generate" class="wtai-cta-radio wtai-cta-generate-type" /> <?php echo wp_kses_post( __( 'Generate new text', 'writetext-ai' ) ); ?>
						</label>

						<div class="wtai-generating-cta-overlay wtai-generating-cta-overlay-generate" title="<?php echo wp_kses_post( __( 'Generation ongoing', 'writetext-ai' ) ); ?>" ></div>
					</div>
					<div class="wtai-cta-radio-option-wrap" >
						<label class="wtai-cta-radio-label-rewrite wtai-cta-radio-label wtai-cta-radio-option-label <?php echo WTAI_PREMIUM ? '' : 'wtai-disable-premium-feature wtai-disable-premium-feature-beige'; ?>" >
							<input type="radio" <?php echo checked( $generate_type_selected, 'rewrite' ); ?> id="wtai-cta-generate-type-rewrite" name="wtai_cta_generate_type" value="rewrite" class="wtai-cta-radio wtai-cta-generate-type" /> <?php echo wp_kses_post( __( 'Rewrite existing', 'writetext-ai' ) ); ?>

							<?php do_action( 'wtai_product_single_premium_badge', 'wtai-premium-rewrite' ); ?>
						</label>

						<div class="wtai-generating-cta-overlay wtai-generating-cta-overlay-rewrite" title="<?php echo wp_kses_post( __( 'Generation ongoing', 'writetext-ai' ) ); ?>" ></div>
					</div>				
				</div>
			</div>
			
			<div class="wtai-generate-cta-wrap" >
				<div class="wtai-toggle-wrapper">
					<a type="button" class="button button-primary wtai-page-generate-all disabled" data-rewrite="0" ><?php echo '<span class="wtai-cta-type-label" >' . wp_kses_post( __( 'Generate selected', 'writetext-ai' ) ) . '</span><span class="wtai-credit-cost-wrap" style="display: none;" > (<span class="wtai-credvalue">0</span> <span class="wtai-cred-label" >' . wp_kses_post( __( 'credits', 'writetext-ai' ) ) . '</span>)'; ?></span></a>
				</div>
			</div>
		</div>
	<?php } ?>
</div>

<input type="hidden" class="wtai-single-current-voice-style" id="wtai-single-current-voice-style" value="" />
<input type="hidden" class="wtai-single-current-voice-tone" id="wtai-single-current-voice-tone" value="" />
<input type="hidden" class="wtai-single-current-voice-audience" id="wtai-single-current-voice-audience" value="" />
<input type="hidden" class="wtai-single-current-custom-style-text" id="wtai-single-current-custom-style-text" value="" />
<input type="hidden" class="wtai-single-current-custom-tone-text" id="wtai-single-current-custom-tone-text" value="" />
<input type="hidden" class="wtai-single-current-custom-audience-text" id="wtai-single-current-custom-audience-text" value="" />