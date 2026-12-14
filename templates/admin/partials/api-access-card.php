<?php
/**
 * Connector settings for the authorized API user.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" class="wtai-admin-card wtai-api-access-card" aria-labelledby="wtai-admin-title">
	<?php wp_nonce_field( 'wtai_settings', 'wtai_settings_wpnonce', false ); ?>
	<input type="hidden" name="action" value="wtai_save_minimal_settings">

	<a class="wtai-api-access-card__back" href="<?php echo esc_url( $back_url ); ?>">
		<span><img src="<?php echo esc_url( wtai_versioned_plugin_asset_url( 'assets/images/admin-api-back.svg' ) ); ?>" alt=""></span>
		<?php esc_html_e( 'Back', 'writetext-ai' ); ?>
	</a>
	<div class="wtai-admin-card__copy">
		<h1 id="wtai-admin-title"><?php esc_html_e( 'Authorized user for API access', 'writetext-ai' ); ?></h1>
		<div class="wtai-admin-feedback" data-wtai-notice role="status" hidden></div>
		<p><?php esc_html_e( 'When you log in or sign up to WriteText.ai during setup, the plugin automatically creates a WooCommerce REST API key for the WordPress user you’re logged in as. WriteText.ai uses this key to connect to your webshop.', 'writetext-ai' ); ?></p>
		<p><?php esc_html_e( 'If the key is deleted, an administrator can open the WriteText.ai plugin to automatically trigger the creation of a new key. If you need to, you can change the authorized WordPress user below. Saving this change replaces the API key.', 'writetext-ai' ); ?></p>
	</div>
	<div class="wtai-api-access-card__field">
		<label for="wtai-auto-transfer-user"><?php esc_html_e( 'Select WordPress user for API access', 'writetext-ai' ); ?></label>
		<select name="wtai_auto_transfer_user" id="wtai-auto-transfer-user" required>
			<?php foreach ( $product_managers as $user_data ) : ?>
				<option value="<?php echo esc_attr( $user_data->ID ); ?>" <?php selected( $auto_transfer_user, $user_data->ID ); ?>>
					<?php echo esc_html( $user_data->display_name . ' (' . $user_data->user_email . ')' ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>
	<div class="wtai-api-access-card__actions">
		<button type="submit" class="wtai-admin-button">
			<span class="wtai-admin-button__label"><?php esc_html_e( 'Save', 'writetext-ai' ); ?></span>
		</button>
	</div>
</form>
<span class="screen-reader-text" role="status" data-wtai-save-progress></span>
