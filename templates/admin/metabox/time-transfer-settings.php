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

$max_bulk_limit = WTAI_MAX_BULK_PRODUCTS_PER_QUEUE;
$max_bulk_limit = number_format( $max_bulk_limit );
?>
<!-- Start: Time transfer -->
<div class="wtai-card-container-wrapper <?php echo esc_attr( $card_class_wrapper ); ?> wtai-tbc-content wtai-tbc-auto-transfer-time-content"
	data-nav-link="wtai-tbc-auto-transfer-time" >
	<div class="wtai-card wtai-card-details-wrapper wtai-tbc-auto-transfer-time-wrapper">
		<div class="wtai-step-title">
			<?php echo wp_kses_post( __( 'Automation settings', 'writetext-ai' ) ); ?>
		</div>
		<div class="wtai-content wtai-auto-transfer-time-content" >
			
			<div class="wtai-time-transfer-main-wrapper">
				<h3><?php echo wp_kses_post( __( 'Set cron time for daily product detection and sync', 'writetext-ai' ) ); ?></h3>

				<p><?php echo wp_kses_post( __( 'At the selected time, WriteText.ai may run two separate automated processes:', 'writetext-ai' ) ); ?></p>

				<p>
					<strong><?php echo wp_kses_post( __( 'Daily product detection (PRO)', 'writetext-ai' ) ); ?></strong><br/>
					<?php echo wp_kses_post( __( 'WriteText.ai checks your connected webshop(s) for newly added products and sends you an email notification when new products are found. You can then go to a filtered view where you can decide whether to generate content for these products individually, in bulk, or through a Full Automation run.', 'writetext-ai' ) ); ?>
				</p>

				<p>
					<strong><?php echo wp_kses_post( __( 'Daily product sync', 'writetext-ai' ) ); ?></strong><br/>
					<?php echo wp_kses_post( __( 'WriteText.ai checks for any product updates since the last sync and updates them in your backend. These synced products can then be selected as source content when building your brand voice.', 'writetext-ai' ) ); ?>
				</p>

				<p><?php echo wp_kses_post( __( 'Both processes run once per day using the same automation time to balance performance, reliability, and server load while keeping your data up to date.', 'writetext-ai' ) ); ?></p>
				<p><?php echo wp_kses_post( __( 'Make sure your server can handle scheduled tasks efficiently. We recommend verifying the following minimum PHP settings with your hosting provider:', 'writetext-ai' ) ); ?></p>

				<div class="wtai-time-transfer-ul-wrap">
					<ul>
						<li><?php echo wp_kses_post( __( 'PHP time limit: 1800 seconds', 'writetext-ai' ) ); ?></li>
						<li><?php echo wp_kses_post( __( 'PHP memory limit: 256M', 'writetext-ai' ) ); ?></li>
					</ul>
				</div>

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
				</div>

				<?php if ( ! $cron_status ) : ?>
					<div class="wtai-time-transfer-content-wrap wtai-time-transfer-notice-content-wrap">
						<div class="wtai-time-transfer-notice-label">
							<p><?php echo wp_kses_post( __( "No WordPress cron activity has been detected in the last 24 hours, so daily automatic product detection isn't running.", 'writetext-ai' ) ); ?></p>
							<p><?php echo wp_kses_post( __( "Make sure WordPress cron is enabled or being triggered correctly. If you're unsure, your developer or hosting provider can help verify the setup.", 'writetext-ai' ) ); ?></p>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<div class="wtai-time-transfer-main-wrapper">
				<h3><?php echo wp_kses_post( __( 'Authorized user for API access', 'writetext-ai' ) ); ?></h3>

				<div class="" >
					<p>
						<?php
						/* translators: %s: max bulk limit */
						echo wp_kses_post( sprintf( __( 'WriteText.ai automatically creates a WooCommerce REST API key under the selected user account to maintain continuous communication with your webshop. This key enables background processing for bulk actions, allowing you to close your browser while operations continue and handle up to %s products at once.', 'writetext-ai' ), $max_bulk_limit ) );
						?>
					</p>
					<p><?php echo wp_kses_post( __( 'If the key is revoked, WriteText.ai will regenerate it automatically to ensure uninterrupted connection. The admin account is assigned by default during setup, but you can change it anytime. Saving your selection will generate a new API key for the newly assigned user.', 'writetext-ai' ) ); ?></p>
				</div>

				<div class="wtai-time-transfer-wrapper">
					<div class="wtai-time-transfer-content-wrap">
						<div class="wtai-time-transfer-label">
							<?php echo wp_kses_post( __( 'Select user account for API access', 'writetext-ai' ) ); ?>
						</div>
						<div class="wtai-time-transfer-input-field-wrap">
							<select name="wtai_auto_transfer_user" id="wtai-auto-transfer-user" class="wtai-auto-transfer-user" >
								<?php
								foreach ( $product_managers as $user_data ) {
									$user_display = $user_data->display_name . ' (' . $user_data->user_email . ')';
									?>
									<option value="<?php echo esc_attr( $user_data->ID ); ?>" <?php echo ( $auto_transfer_user === $user_data->ID ) ? 'selected' : ''; ?> ><?php echo esc_html( $user_display ); ?></option>
								<?php } ?>
							</select>
						</div>									
					</div>				
				</div>
			</div>
		</div>
	</div>
</div>
<!-- End: Time transfer -->