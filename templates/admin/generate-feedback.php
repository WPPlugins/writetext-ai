<?php
/**
 * Geenrate feedback template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?>
<div class="wtai-generate-feedback-wrap">
	<div class="wtai-generate-feedback wtai-feedback-hidden <?php echo esc_attr( $generate_feedback_class ); ?>">
		<div value="positive" class="wtai-generate-feedback-btn wtai-generate-feedback-thumbs-up">
		</div>
		<div value="negative" class="wtai-generate-feedback-btn wtai-generate-feedback-thumbs-down">
		</div>

		<div class="wtai-generate-feedback-popup-form">					
			<input type="hidden" name="wtai_field_type" class="wtai-field-type" value="<?php echo wp_kses_post( $generate_feedback_data['field_type'] ); ?>" />
			<input type="hidden" name="wtai_type" class="wtai-type" value="<?php echo wp_kses_post( $generate_feedback_data['type'] ); ?>" />
			<input type="hidden" name="wtai_generated_value" class="wtai-generated-value" value="" />
			<input type="hidden" name="wtai_text_id" class="wtai-text-id" value="" />
			<input type="hidden" name="wtai_language" class="wtai-language" value="<?php echo wp_kses_post( $generate_feedback_data['language'] ); ?>" />
			<input type="hidden" name="wtai_rating" class="wtai-rating" value="" />
			<input type="hidden" name="wtai_record_id" class="wtai-record-id" value="" />
		</div>
	</div>
</div>