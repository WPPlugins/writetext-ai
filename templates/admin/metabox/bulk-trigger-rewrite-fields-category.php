<?php
/**
 * Bulk trigger actions rewrite fields template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$category_text_fields          = wtai_get_category_text_fields( false );
$ko_category_text_fields_value = apply_filters( 'wtai_global_settings', 'wtai_ko_category_text_fields' );

$name_suffix = '_' . $bulk_popup_type;
$id_suffix   = '-' . $bulk_popup_type;

$trigger_disabled_class        = '';
$trigger_option_disabled_state = '';

$source                        = get_option( 'wtai_installation_source', '' );
$eligible_category_text_fields = array_keys( $category_text_fields );
$eligible_category_text_fields = wtai_filter_category_text_fields_supported_by_seo_plugin( $eligible_category_text_fields, $source );
?>
<!-- Start: Product Fields -->
<div class="wtai-bulk-keyword-sub-item-wrap wtai-bulk-keyword-rewrite-fields-wrap wtai-keyword-optimization-main-sub-content wtai-ko-product-fields-wrap">
	<div class="wtai-keyword-optimization-label">
		<?php echo wp_kses_post( __( 'Automatically generate with updated keywords', 'writetext-ai' ) ); ?>

		<div class="wtai-keyword-optimization-subtext-label">
			<?php echo wp_kses_post( __( 'Only text types previously generated in WriteText.ai will be updated; otherwise it will be skipped.', 'writetext-ai' ) ); ?>
		</div>
	</div>
	
	<?php
	$check_all_product_fields = ( $ko_category_text_fields_value && count( $eligible_category_text_fields ) === count( array_intersect( $eligible_category_text_fields, $ko_category_text_fields_value ) ) ) ? 'checked' : '';
	?>
	<div class="wtai-keyword-options-wrap wtai-product-text-field-options-wrap wtai-flex-column-options <?php echo esc_attr( $trigger_disabled_class ); ?>" >
		<div class="wtai-keyword-option-item-wrap wtai-select-all-wrap" >
			<label for="wtai-product-text-field-option-cb-all<?php echo esc_attr( $id_suffix ); ?>" >
				<input type="checkbox" id="wtai-product-text-field-option-cb-all<?php echo esc_attr( $id_suffix ); ?>" 
					class="wtai-product-cb wtai-product-text-field-option-cb-all" 
					<?php echo esc_attr( $check_all_product_fields ); ?> 
					<?php echo esc_attr( $trigger_option_disabled_state ); ?> 
					value="all" /> <?php echo wp_kses_post( __( 'Select all', 'writetext-ai' ) ); ?> 
			</label>
		</div>

		<?php
		foreach ( $category_text_fields as $option_key => $option_text ) {
			$disabled_by_all_in_one_free = wtai_seo_plugin_supports_only_category_description( $source ) && 'category_description' !== $option_key;
			$disabled_by_no_seo_plugin   = ! wtai_is_text_field_supported_by_seo_plugin( $option_key );
			$is_disabled_by_seo          = $disabled_by_all_in_one_free || $disabled_by_no_seo_plugin;
			$selected_product            = ( ! $is_disabled_by_seo && $ko_category_text_fields_value && in_array( $option_key, $ko_category_text_fields_value, true ) ) ? 'checked' : '';
			$field_disabled_class        = $is_disabled_by_seo ? 'wtai-disabled-seo-field' : '';
			$field_disabled_state        = $is_disabled_by_seo ? 'disabled' : $trigger_option_disabled_state;

			if ( $disabled_by_no_seo_plugin ) {
				$field_disabled_class .= ' wtai-no-supported-seo-field';
			}
			?>
			<div class="wtai-keyword-option-item-wrap <?php echo esc_attr( $field_disabled_class ); ?>" >
				<label for="wtai-product-text-field-option-cb-<?php echo esc_attr( $option_key ); ?><?php echo esc_attr( $id_suffix ); ?>" >
					<input type="checkbox" id="wtai-product-text-field-option-cb-<?php echo esc_attr( $option_key ); ?><?php echo esc_attr( $id_suffix ); ?>" 
						name="wtai_ko_product_text_fields<?php echo esc_attr( $name_suffix ); ?>[]" 
						<?php echo esc_attr( $selected_product ); ?> 
						<?php echo esc_attr( $field_disabled_state ); ?>
						class="wtai-product-cb wtai-product-text-field-option-cb" 
						value="<?php echo esc_attr( $option_key ); ?>" > <?php echo wp_kses_post( $option_text ); ?>
				</label>
			</div>
			<?php
		}
		?>
	</div>
</div>
<!-- End: Product Fields -->
