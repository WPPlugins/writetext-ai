<?php
/**
 * Shared API access card.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! isset( $wtai_settings_form_action ) ) {
	$wtai_settings_form_action = admin_url( 'admin.php?page=write-text-ai-settings' );
}

if ( ! isset( $wtai_settings_redirect_page ) ) {
	$wtai_settings_redirect_page = 'write-text-ai-settings';
}

if ( ! isset( $wtai_api_access_card_class ) ) {
	$wtai_api_access_card_class = '';
}
?>
<form method="post" action="<?php echo esc_url( $wtai_settings_form_action ); ?>" class="wtai-api-access-card <?php echo esc_attr( $wtai_api_access_card_class ); ?>" novalidate="novalidate">
	<?php wp_nonce_field( 'wtai_settings', 'wtai_settings_wpnonce' ); ?>
	<input type="hidden" name="action" value="wtai_save_minimal_settings">
	<input type="hidden" name="wtai_settings_context" value="minimal_api_access">
	<input type="hidden" name="wtai_redirect_page" value="<?php echo esc_attr( $wtai_settings_redirect_page ); ?>">

	<div class="wtai-api-access-card__body">
		<div class="notice wtai-notice inline" data-wtai-notice style="display:none;">
			<p data-wtai-notice-text></p>
		</div>
		<h2 class="wtai-api-access-card__title"><?php echo esc_html__( 'Authorized user for API access', 'writetext-ai' ); ?></h2>
		<p class="wtai-api-access-card__text">
			<?php echo esc_html__( 'WriteText.ai automatically creates a WooCommerce REST API key under the selected user account to maintain continuous communication with your webshop.', 'writetext-ai' ); ?>
		</p>
		<p class="wtai-api-access-card__text">
			<?php echo esc_html__( 'If the key is revoked, WriteText.ai will regenerate it automatically to ensure uninterrupted connection. The admin account is assigned by default during setup, but you can change it anytime. Saving your selection will generate a new API key for the newly assigned user.', 'writetext-ai' ); ?>
		</p>

		<div class="wtai-api-access-card__field-row">
			<label class="wtai-api-access-card__label" for="wtai-auto-transfer-user"><?php echo esc_html__( 'Select user account for API access', 'writetext-ai' ); ?></label>
			<select name="wtai_auto_transfer_user" id="wtai-auto-transfer-user" class="wtai-api-access-card__select">
				<?php foreach ( $product_managers as $user_data ) : ?>
					<?php $user_display = $user_data->display_name . ' (' . $user_data->user_email . ')'; ?>
					<option value="<?php echo esc_attr( $user_data->ID ); ?>" <?php selected( $auto_transfer_user, $user_data->ID ); ?>>
						<?php echo esc_html( $user_display ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="wtai-api-access-card__footer">
			<div class="wtai-api-access-card__status" aria-live="polite">
				<span class="wtai-api-access-card__status-label"><?php echo esc_html__( 'REST API key status:', 'writetext-ai' ); ?></span>
				<span class="wtai-api-access-card__status-value" data-wtai-status-value>
					<?php
					if ( $rest_key_id > 0 ) {
						echo esc_html__( 'Active', 'writetext-ai' );
					} else {
						echo esc_html__( 'Pending regeneration', 'writetext-ai' );
					}
					?>
				</span>
			</div>
			<button type="submit" class="button button-primary wtai-api-access-card__button"><?php echo esc_html__( 'Save', 'writetext-ai' ); ?></button>
		</div>
	</div>
</form>
