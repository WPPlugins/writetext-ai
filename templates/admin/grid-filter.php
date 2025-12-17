<?php
/**
 * Grid filter template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wtai_status        = isset( $_GET['wtai_writetext_status'] ) ? sanitize_text_field( wp_unslash( $_GET['wtai_writetext_status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
$keyword_opt        = isset( $_GET['wtai_writetext_keyword_opt'] ) ? sanitize_text_field( wp_unslash( $_GET['wtai_writetext_keyword_opt'] ) ) : 'show_all'; // phpcs:ignore WordPress.Security.NonceVerification
$keyword_opt_states = isset( $_GET['wtai_writetext_keyword_opt_state'] ) && is_array( $_GET['wtai_writetext_keyword_opt_state'] ) ? map_deep( wp_unslash( $_GET['wtai_writetext_keyword_opt_state'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
$wtai_fields        = isset( $_GET['wtai_writetext_fields'] ) && is_array( $_GET['wtai_writetext_fields'] ) ? map_deep( wp_unslash( $_GET['wtai_writetext_fields'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

$wtai_filter_type = isset( $_GET['wtai_filter_type'] ) ? sanitize_text_field( wp_unslash( $_GET['wtai_filter_type'] ) ) : 'text_status'; // phpcs:ignore WordPress.Security.NonceVerification

$text_status_wrap_class    = '';
$keyword_status_wrap_class = '';
$templates_wrap_class      = '';
if ( 'text_status' === $wtai_filter_type ) {
	$text_status_wrap_class = 'wtai-active';
} elseif ( 'keyword_status' === $wtai_filter_type ) {
	$keyword_status_wrap_class = 'wtai-active';
} elseif ( 'templates' === $wtai_filter_type ) {
	$templates_wrap_class = 'wtai-active';
}

$reset_filter_url = '';
if ( 'product' === $record_type ) {
	$meta_keys        = apply_filters( 'wtai_fields', array() );
	$reset_filter_url = admin_url( 'admin.php?page=write-text-ai' );
	// Lets add alt text in the field list.
	$meta_keys['alt_text'] = __( 'Image alt text', 'writetext-ai' );
} else {
	$meta_keys        = apply_filters( 'wtai_category_fields', array() );
	$reset_filter_url = admin_url( 'admin.php?page=write-text-ai-category' );
}
?>
<div class="wtai-checkbox-dropdown" id="wtai-sel-writetext-status">
	<div class="wtai-filter-select wtai-filter-option-label">
		<span><?php echo wp_kses_post( __( 'Filter by WriteText.ai status', 'writetext-ai' ) ); ?></span>
	</div>

	<div class="wtai-status-checkbox-options">
		<div class="wtai-status-type-radio-wrap" >
			<div class="wtai-status-type-radio-wrap-inner" >
				<div class="wtai-status-type-radio-item">
					<label>
						<input type="radio" class="wtai-status-type-rd" name="wtai_filter_type" <?php echo $wtai_filter_type ? checked( $wtai_filter_type, 'text_status', false ) : 'checked'; ?> value="text_status" />
						<?php echo wp_kses_post( __( 'Text status', 'writetext-ai' ) ); ?>
					</label>
				</div>
				<div class="wtai-status-type-radio-item">
					<label>
						<input type="radio" class="wtai-status-type-rd" name="wtai_filter_type" <?php echo $wtai_filter_type ? checked( $wtai_filter_type, 'keyword_status', false ) : 'checked'; ?> value="keyword_status" />
						<?php echo wp_kses_post( __( 'Keyword status', 'writetext-ai' ) ); ?>
					</label>
				</div>
				<div class="wtai-status-type-radio-item">
					<label>
						<input type="radio" class="wtai-status-type-rd" name="wtai_filter_type" <?php echo $wtai_filter_type ? checked( $wtai_filter_type, 'templates', false ) : 'checked'; ?> value="templates" />
						<?php echo wp_kses_post( __( 'Templates', 'writetext-ai' ) ); ?>
					</label>
				</div>
			</div>
		</div>

		<div class="wtai-d-flex">
			<div class="wtai-col wtai-col-1 wtai-text-status-options-wrap <?php echo esc_attr( $text_status_wrap_class ); ?>">
				<?php
				$wtai_writetext_custom_status_selected = isset( $_GET['writetext_custom_review_status'] ) ? map_deep( wp_unslash( $_GET['writetext_custom_review_status'] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification

				foreach ( $meta_keys  as $meta_key => $meta_label ) :
					$checked = '';
					// phpcs:ignore WordPress.Security.NonceVerification
					if ( ! isset( $_GET['wtai_writetext_fields'] ) ) {
						$checked = 'checked';
					} elseif ( ! empty( $wtai_fields ) && in_array( $meta_key, $wtai_fields, true ) ) {
						$checked = 'checked';
					}

					$disabled_field_state       = '';
					$disabled_field_state_class = '';
					if ( 'alt_text' === $meta_key && $wtai_writetext_custom_status_selected ) {
						$disabled_field_state       = 'disabled';
						$disabled_field_state_class = 'wtai-disabled';
					}
					?>
						<label class="<?php echo esc_attr( $disabled_field_state_class ); ?>">
							<input type="checkbox" <?php echo esc_attr( $disabled_field_state ); ?> class="wtai-text-fields-filter-cb wtai-text-fields-filter-cb-<?php echo esc_attr( $meta_key ); ?>" name="wtai_writetext_fields[]" value="<?php echo esc_attr( wp_unslash( $meta_key ) ); ?>" <?php echo esc_attr( $checked ); ?> />
						<?php echo wp_kses_post( $meta_label ); ?>
						</label>
				<?php endforeach; ?>
			</div>

			<div class="wtai-col wtai-col-2 wtai-text-status-options-wrap <?php echo esc_attr( $text_status_wrap_class ); ?>">
				<label>
					<input type="radio" class="wtai-status-rd wtai-all-status-rd" name="wtai_writetext_status" value="all" <?php echo $wtai_status ? checked( $wtai_status, 'all', false ) : 'checked'; ?> />
					<?php echo wp_kses_post( __( 'All', 'writetext-ai' ) ); ?>
					</label>
				<label>
					<input type="radio" class="wtai-status-rd" name="wtai_writetext_status" value="not_generated" <?php echo $wtai_status ? checked( $wtai_status, 'not_generated', false ) : 'checked'; ?> />
					<?php echo wp_kses_post( __( 'Not generated', 'writetext-ai' ) ); ?>
				</label>
				<label>
					<input type="radio" class="wtai-status-rd wtai-custom-status-rd" name="wtai_writetext_status" value="wtai_custom_status" <?php $wtai_status ? checked( $wtai_status, 'wtai_custom_status' ) : ''; ?> />
					<?php echo wp_kses_post( __( 'WriteText.ai status', 'writetext-ai' ) ); ?>
				</label>
				<?php
				$wtai_status_disabled                  = '';
				$wtai_label_status_disabled            = '';
				$wtai_writetext_custom_status_selected = isset( $_GET['wtai_writetext_custom_status'] ) ? map_deep( wp_unslash( $_GET['wtai_writetext_custom_status'] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
				?>
				<div class="wtai-custom-grid-status-wrap" >
					<label class="wtai-custom-status-label <?php echo esc_attr( $wtai_label_status_disabled ); ?>">
						<input type="checkbox" class="wtai-custom-status-cb" <?php echo esc_attr( $wtai_status_disabled ); ?> name="wtai_writetext_custom_status[]" value="generated" <?php echo in_array( 'generated', $wtai_writetext_custom_status_selected, true ) ? 'checked' : ''; ?> />
						<span><?php echo wp_kses_post( __( 'Generated', 'writetext-ai' ) ); ?></span>
					</label>
					<label class="wtai-custom-status-label <?php echo esc_attr( $wtai_label_status_disabled ); ?>">
						<input type="checkbox" class="wtai-custom-status-cb" <?php echo esc_attr( $wtai_status_disabled ); ?> name="wtai_writetext_custom_status[]" value="edited" <?php echo in_array( 'edited', $wtai_writetext_custom_status_selected, true ) ? 'checked' : ''; ?> />
						<span><?php echo wp_kses_post( __( 'Edited', 'writetext-ai' ) ); ?></span>
					</label>
					<label class="wtai-custom-status-label wtai-custom-status-reviewed-label <?php echo esc_attr( $wtai_label_status_disabled ); ?>" >
						<input type="checkbox" class="wtai-custom-status-cb" <?php echo esc_attr( $wtai_status_disabled ); ?> name="wtai_writetext_custom_status[]" value="reviewed_not_transferred" <?php echo in_array( 'reviewed_not_transferred', $wtai_writetext_custom_status_selected, true ) ? 'checked' : ''; ?> />
						<span><?php echo wp_kses_post( __( 'Reviewed', 'writetext-ai' ) ); ?></span>
					</label>
					<label class="wtai-custom-status-label <?php echo esc_attr( $wtai_label_status_disabled ); ?>">
						<input type="checkbox" class="wtai-custom-status-cb" <?php echo esc_attr( $wtai_status_disabled ); ?> name="wtai_writetext_custom_status[]" value="transferred" <?php echo ( in_array( 'transferred', $wtai_writetext_custom_status_selected, true ) || in_array( 'transfered', $wtai_writetext_custom_status_selected, true ) ) ? 'checked' : ''; ?> />
						<span><?php echo wp_kses_post( __( 'Transferred', 'writetext-ai' ) ); ?></span>
					</label>
				</div>

				<?php if ( 'product' === $record_type ) { ?>
					<label>
						<input type="radio" class="wtai-status-rd wtai-custom-status-rv" name="wtai_writetext_status" value="wtai_review_status" <?php $wtai_status ? checked( $wtai_status, 'wtai_review_status' ) : ''; ?> />
						<?php echo wp_kses_post( __( 'Review status', 'writetext-ai' ) ); ?>&nbsp;<em><?php echo wp_kses_post( __( '(from browser ext.)', 'writetext-ai' ) ); ?></em>
					</label>
					<?php
					$wtai_review_status_disabled           = '';
					$wtai_label_review_status_disabled     = '';
					$wtai_writetext_custom_status_selected = isset( $_GET['writetext_custom_review_status'] ) ? map_deep( wp_unslash( $_GET['writetext_custom_review_status'] ), 'wp_kses_post' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
					$class_show                            = '';

                    // phpcs:ignore WordPress.Security.NonceVerification
					if ( isset( $_GET['wtai_writetext_status'] ) && 'wtai_review_status' === $_GET['wtai_writetext_status'] ) {
						$class_show = 'show';
					}
					?>
					<div class="wtai-custom-grid-review-status-wrap <?php echo esc_attr( $class_show ); ?>">
						<label class="wtai-custom-status-label <?php echo esc_attr( $wtai_label_status_disabled ); ?>">
							<input type="checkbox" class="wtai-custom-reviewer-status-cb" <?php echo esc_attr( $wtai_status_disabled ); ?> name="writetext_custom_review_status[]" value="for_rewrite" <?php echo in_array( 'for_rewrite', $wtai_writetext_custom_status_selected, true ) ? 'checked' : ''; ?> />
							<span><?php echo wp_kses_post( __( 'For rewrite', 'writetext-ai' ) ); ?></span>
						</label>
						<label class="wtai-custom-status-label <?php echo esc_attr( $wtai_label_status_disabled ); ?>">
							<input type="checkbox" class="wtai-custom-reviewer-status-cb" <?php echo esc_attr( $wtai_status_disabled ); ?> name="writetext_custom_review_status[]" value="for_fact_checking" <?php echo in_array( 'for_fact_checking', $wtai_writetext_custom_status_selected, true ) ? 'checked' : ''; ?> />
							<span><?php echo wp_kses_post( __( 'For fact checking', 'writetext-ai' ) ); ?></span>
						</label>
					</div>
				<?php } ?>

				<div class="wtai-activity-wrapper wtai-button-text-length">
					<?php
					$last_no_activity = isset( $_GET['no_activity_days'] ) ? sanitize_text_field( wp_unslash( $_GET['no_activity_days'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
					if ( isset( $last_no_activity ) ) {
						$filter_date_from                = gmdate( 'Y-m-d', strtotime( "-{$last_no_activity} days" ) );
						$data_search['filter_date_from'] = $filter_date_from;

						$current_date                  = gmdate( 'Y-m-d' );
						$data_search['filter_date_to'] = $current_date;
						$filter_date_to                = $current_date;
					}

					if ( $last_no_activity ) {
						$last_no_activity = $last_no_activity;
					} else {
						$last_no_activity = 7;
					}

					?>
					<label class="wtai-lbl">
						<input type="radio" class="wtai-status-rd" name="wtai_writetext_status" value="no_activity" <?php $wtai_status ? checked( $wtai_status, 'no_activity' ) : ''; ?> />
						
						<div class="wtai-no-activity-label-wrap">
							<?php echo wp_kses_post( __( 'Without activity for the last ', 'writetext-ai' ) ); ?>
						</div>
						
						<div class="wtai-no-activity-days-wrap" >
							<span class="wtai-input-group">
								<input type="number" class="wtai-no-activity-days" id="wtai-no-activity-days" 
									name="no_activity_days" 
									data-date_from="<?php echo esc_attr( $filter_date_from ); ?>" 
									data-date_to="<?php echo esc_attr( $filter_date_to ); ?>" 
									class="wtai-specs-input noactivity" value="<?php echo esc_attr( wp_unslash( $last_no_activity ) ); ?>" 
									data-mintext="1" 
									data-maxtext="365" 
									data-original-value="7" title="<?php echo wp_kses_post( __( 'Please enter a value less than or equal to 365 days.', 'writetext-ai' ) ); ?>" >

								<span class="wtai-plus-minus-wrapper">
									<span class="dashicons dashicons-plus wtai-txt-plus noactivity noactivity-btn"></span>
									<span class="dashicons dashicons-minus wtai-txt-minus noactivity noactivity-btn"></span>
								</span>
							</span>

							<span>
								<?php echo wp_kses_post( __( 'day/s', 'writetext-ai' ) ); ?>
							</span>
						</div>
					</label>
				</div>
			</div>

			<div class="wtai-col wtai-col-3 wtai-keyword-status-options-wrap <?php echo esc_attr( $keyword_status_wrap_class ); ?>">
				
				<label>
					<input type="radio" class="wtai-status-rd wtai-keyword-opt-rd wtai-keyword-opt-rd-all" name="wtai_writetext_keyword_opt" value="show_all" <?php echo $keyword_opt ? checked( $keyword_opt, 'show_all', false ) : 'checked'; ?> />
					<?php echo wp_kses_post( __( 'All', 'writetext-ai' ) ); ?>
				</label>

				<label>
					<input type="radio" class="wtai-status-rd wtai-keyword-opt-rd wtai-keyword-opt-rd-with-ko" name="wtai_writetext_keyword_opt" value="with_keyword_opt" <?php echo $keyword_opt ? checked( $keyword_opt, 'with_keyword_opt', false ) : 'checked'; ?> />
					<?php echo wp_kses_post( __( 'With keyword analysis', 'writetext-ai' ) ); ?>
				</label>

				<div class="wtai-custom-keyword-opt-status-wrap" >
					<label class="wtai-keyword-opt-state-rd-label">
						<input type="checkbox" class="wtai-keyword-opt-state-rd" name="wtai_writetext_keyword_opt_state[]" <?php echo in_array( 'for_generation', $keyword_opt_states, true ) ? 'checked' : ''; ?> value="for_generation"  />
						<span><?php echo wp_kses_post( __( 'Keyword/s not applied in text', 'writetext-ai' ) ); ?></span>
					</label>
					<label class="wtai-keyword-opt-state-rd-label">
						<input type="checkbox" class="wtai-keyword-opt-state-rd" name="wtai_writetext_keyword_opt_state[]" <?php echo in_array( 'generated', $keyword_opt_states, true ) ? 'checked' : ''; ?> value="generated"  />
						<span><?php echo wp_kses_post( __( 'Keyword/s applied in text', 'writetext-ai' ) ); ?></span>
					</label>
					<label class="wtai-keyword-opt-state-rd-label">
						<input type="checkbox" class="wtai-keyword-opt-state-rd" name="wtai_writetext_keyword_opt_state[]" <?php echo in_array( 'published', $keyword_opt_states, true ) ? 'checked' : ''; ?> value="published"  />
						<span><?php echo wp_kses_post( __( 'Keyword/s applied in text and transferred to WooCommerce', 'writetext-ai' ) ); ?></span>
					</label>
				</div>

				<label>
					<input type="radio" class="wtai-status-rd wtai-keyword-opt-rd" name="wtai_writetext_keyword_opt" value="no_keyword_opt" <?php echo $keyword_opt ? checked( $keyword_opt, 'no_keyword_opt', false ) : 'checked'; ?> />
					<?php echo wp_kses_post( __( 'No keyword analysis', 'writetext-ai' ) ); ?>
				</label>
			</div>

			<div class="wtai-col wtai-col-4 wtai-templates-options-wrap <?php echo esc_attr( $templates_wrap_class ); ?>">
				<!-- Templates filter -->
				<?php
				$wtai_selected_template          = isset( $_GET['wtai_filter_template'] ) ? sanitize_text_field( wp_unslash( $_GET['wtai_filter_template'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
				$wtai_selected_template_dropdown = isset( $_GET['wtai_filter_templates_select'] ) ? sanitize_text_field( wp_unslash( $_GET['wtai_filter_templates_select'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$wtai_filter_options             = wtai_get_template_option_list( $record_type, false, $wtai_selected_template_dropdown, $wtai_selected_template, 'no_template' );
				$templates_list_by_record_type   = wtai_get_field_types_with_templates_by_record_type( $record_type );
				?>
				<div class="wtai-templates-options-wrap-inner">
					<div class="wtai-templates-filter-options-wrap">
						<div class="wtai-templates-filter-option-wrap">
							<label for="wtai_filter_template_all" >
								<input type="radio" class="wtai-templates-filter-rd" id="wtai_filter_template_all" name="wtai_filter_template" value="all" <?php echo 'all' === $wtai_selected_template ? 'checked' : ''; ?> />
								<?php echo wp_kses_post( __( 'All', 'writetext-ai' ) ); ?>
							</label>
							<div class="wtai-templates-filter-option-dropdown-wrap">
								&nbsp;
							</div>
						</div>

						<?php
						foreach ( $templates_list_by_record_type as $template_field_id => $template_field_label ) {
							$template_filter_field_options = isset( $wtai_filter_options[ $template_field_id ] ) ? $wtai_filter_options[ $template_field_id ] : '';

							$template_is_selected = $template_field_id === $wtai_selected_template;
							$template_disabled    = '';
							if ( ! $template_is_selected ) {
								$template_disabled = 'disabled';
							}
							?>
							<div class="wtai-templates-filter-option-wrap">
								<label for="wtai_filter_template_<?php echo esc_attr( $template_field_id ); ?>" >
									<input type="radio" class="wtai-templates-filter-rd" id="wtai_filter_template_<?php echo esc_attr( $template_field_id ); ?>" name="wtai_filter_template" value="<?php echo esc_attr( $template_field_id ); ?>" <?php echo $template_is_selected ? 'checked' : ''; ?> />
									<?php echo wp_kses_post( $template_field_label ); ?>
								</label>
								<div class="wtai-templates-filter-option-dropdown-wrap">
									<select class="wtai-templates-filter-option-dropdown wtai-templates-filter-option-dropdown-<?php echo esc_attr( $template_field_id ); ?>" name="wtai_filter_templates_select" <?php echo esc_attr( $template_disabled ); ?> >
										<option value="" disabled selected ><?php echo wp_kses_post( __( 'Select template', 'writetext-ai' ) ); ?></option>

										<?php echo wp_kses( $template_filter_field_options, wtai_kses_allowed_html() ); ?>
									</select>
								</div>
							</div>
						<?php } // End foreach. ?>
					</div>
				</div>
			</div>
		</div>

		<div class="wtai-reset wtai-btn-reset-status-wrapper">
			<a href="<?php echo esc_url( $reset_filter_url ); ?>" class="wtai-btn-reset-status"><?php echo wp_kses_post( __( 'Reset', 'writetext-ai' ) ); ?></a>
		</div>
	</div>
</div>