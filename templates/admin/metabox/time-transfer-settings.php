<?php
/**
 * Time transfer settings template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$transfer_times = wtai_get_24_hour_time_options();

$auto_transfer_time = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_time' );
$auto_transfer_user = apply_filters( 'wtai_global_settings', 'wtai_auto_transfer_user' );
$auto_transfer_user = intval( $auto_transfer_user );

$card_class_wrapper = 'wtai-setting';
$is_setup_page      = false;
if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
	$card_class_wrapper = '';
	$is_setup_page      = true;
}

$product_managers = wtai_get_product_managers();

$cron_status = wtai_get_wp_cron_status();

$transfer_time_disabled_state_class = '';
$transfer_time_disabled             = '';
if ( ! $cron_status ) {
	$transfer_time_disabled_state_class = 'wtai-disabled';
	$transfer_time_disabled             = 'disabled';
}

$tooltip_ko_content_text = '';
if ( ! WTAI_PREMIUM ) {
	$tooltip_ko_content_text = esc_attr( __( 'These settings are enabled for Professional and Enterprise accounts only.', 'writetext-ai' ) );
}
?>
<!-- Start: Time transfer -->
<div class="wtai-card-container-wrapper <?php echo esc_attr( $card_class_wrapper ); ?> wtai-tbc-content wtai-tbc-auto-transfer-time-content"
	data-nav-link="wtai-tbc-auto-transfer-time" >
	<div class="wtai-card wtai-card-details-wrapper wtai-tbc-auto-transfer-time-wrapper">
		<div class="wtai-step-title">
			<?php echo wp_kses_post( __( 'Set time for auto text transfer and new product detection', 'writetext-ai' ) ); ?>

			<?php do_action( 'wtai_product_single_premium_badge', 'wtai-premium-auto-transfer-time-settings' ); ?>
		</div>
		<div class="wtai-content wtai-auto-transfer-time-content <?php echo WTAI_PREMIUM ? '' : 'wtai-disable-premium-feature'; ?>"
			title="<?php echo esc_attr( $tooltip_ko_content_text ); ?>" >

			<p><?php echo wp_kses_post( __( 'At the selected time, WriteText.ai will transfer any content that was queued through a Full Automation run (using the selected user profile) and check your webshop for newly added products, sending you a notification if any are found.', 'writetext-ai' ) ); ?></p>
			<p><?php echo wp_kses_post( __( 'For auto-transfer, make sure your server can process the workload. Check with your hosting provider about the maximum execution time and memory allocation of your PHP environment. The minimum requirements are:', 'writetext-ai' ) ); ?></p>
			
			<div class="wtai-time-transfer-ul-wrap">
				<ul>
					<li><?php echo wp_kses_post( __( 'PHP time limit: 1800 seconds', 'writetext-ai' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'PHP memory limit: 256M', 'writetext-ai' ) ); ?></li>
				</ul>
			</div>

			<p><?php echo wp_kses_post( __( 'This helps prevent timeouts and ensures smooth publishing.', 'writetext-ai' ) ); ?></p>
			
			<div class="wtai-time-transfer-wrapper">
				<div class="wtai-time-transfer-content-wrap">
					<div class="wtai-time-transfer-label">
						<?php echo wp_kses_post( __( 'Set daily automation time', 'writetext-ai' ) ); ?>
					</div>
					<div class="wtai-time-transfer-input-field-wrap <?php echo esc_attr( $transfer_time_disabled_state_class ); ?>">
						<select name="wtai_auto_transfer_time" id="wtai-auto-transfer-time" class="wtai-auto-transfer-time" <?php echo esc_attr( $transfer_time_disabled ); ?> >
							<?php foreach ( $transfer_times as $transfer_time ) : ?>
								<option value="<?php echo esc_attr( $transfer_time ); ?>" <?php echo ( $auto_transfer_time === $transfer_time ) ? 'selected' : ''; ?> ><?php echo esc_html( $transfer_time ); ?></option>
							<?php endforeach; ?>
						</select>

						<div class="wtai-time-transfer-tz-wrap">
							<div class="wtai-time-transfer-tz-label">
								<?php echo wp_kses_post( wtai_get_wordpress_timezone_offset() ); ?>
							</div>
						</div>
					</div>									
				</div>

				<div class="wtai-time-transfer-content-wrap">
					<div class="wtai-time-transfer-label">
						<?php echo wp_kses_post( __( 'Publish as', 'writetext-ai' ) ); ?>
					</div>
					<div class="wtai-time-transfer-input-field-wrap <?php echo esc_attr( $transfer_time_disabled_state_class ); ?>">
						<select name="wtai_auto_transfer_user" id="wtai-auto-transfer-user" class="wtai-auto-transfer-user" <?php echo esc_attr( $transfer_time_disabled ); ?> >
							<?php
							foreach ( $product_managers as $user_data ) {
								$user_display = $user_data->display_name . ' (' . $user_data->user_email . ')';
								?>
								<option value="<?php echo esc_attr( $user_data->ID ); ?>" <?php echo ( $auto_transfer_user === $user_data->ID ) ? 'selected' : ''; ?> ><?php echo esc_html( $user_display ); ?></option>
							<?php } ?>
						</select>
					</div>									
				</div>

				<?php if ( ! $cron_status ) : ?>
					<div class="wtai-time-transfer-content-wrap wtai-time-transfer-notice-content-wrap">
						<div class="wtai-time-transfer-notice-label">
							<?php echo wp_kses_post( __( 'Website cron jobs have been disabled. This setting requires a cron job to function properly. Please enable it to ensure proper operation. You may need to contact your hosting provider or developer regarding this.', 'writetext-ai' ) ); ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
<!-- End: Time transfer -->