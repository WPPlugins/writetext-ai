<?php
/**
 * SEO plugin options and opt-out confirmation.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$seo_options       = $seo_lists['results'];
$default_seo       = isset( $seo_options['not-supported'] ) ? 'not-supported' : array_key_first( $seo_options );
$seo_button_label  = __( 'Finish setup', 'writetext-ai' );
$seo_action_labels = array(
	'not_installed' => __( 'Install and activate', 'writetext-ai' ),
	'inactive'      => __( 'Activate', 'writetext-ai' ),
	'active'        => __( 'Finish setup', 'writetext-ai' ),
);
?>
<form id="wtai-seo-form" class="wtai-seo-form" method="post" data-new-installation="<?php echo $is_new_setup ? 'yes' : 'no'; ?>">
	<?php wp_nonce_field( 'wtai-install-nonce', 'wtai_nonce', false ); ?>
	<fieldset class="wtai-seo-options">
		<legend class="screen-reader-text"><?php esc_html_e( 'Select an SEO plugin or continue without one', 'writetext-ai' ); ?></legend>
		<?php foreach ( $seo_options as $seo_key => $seo_option ) : ?>
			<?php
			$is_opt_out   = wtai_is_seo_plugin_missing_or_not_supported( $seo_key );
			$option_state = $is_opt_out ? array(
				'label'  => '',
				'status' => 'none',
			) : apply_filters( 'wtai_seo_plugin_status', array(), $seo_option['plugin_uri'] );
			$action_label = $seo_action_labels[ $option_state['status'] ] ?? __( 'Finish setup', 'writetext-ai' );
			if ( $default_seo === $seo_key ) {
				$seo_button_label = $action_label;
			}
			?>
			<label class="wtai-seo-option<?php echo $is_opt_out ? ' wtai-seo-option--none' : ''; ?>">
				<input type="radio" name="seo_choice" value="<?php echo esc_attr( $seo_key ); ?>" data-status="<?php echo esc_attr( $option_state['status'] ); ?>" data-button-label="<?php echo esc_attr( $action_label ); ?>" <?php checked( $seo_key, $default_seo ); ?> <?php echo $is_opt_out ? 'aria-describedby="wtai-seo-none-description"' : ''; ?>>
				<span><?php echo esc_html( $seo_option['name'] ); ?></span>
				<?php if ( ! $is_opt_out ) : ?>
					<span class="wtai-seo-option__status"><?php echo esc_html( $option_state['label'] ); ?></span>
				<?php endif; ?>
			</label>
		<?php endforeach; ?>
		<?php if ( isset( $seo_options['not-supported'] ) ) : ?>
			<p id="wtai-seo-none-description"><?php esc_html_e( "Generated meta titles and descriptions won't be saved to your webshop without an SEO plugin. Other text will not be affected. If you install and activate a supported SEO plugin later, WriteText.ai will switch to it automatically.", 'writetext-ai' ); ?></p>
		<?php endif; ?>
	</fieldset>
	<p class="wtai-admin-feedback" data-wtai-seo-error role="alert" hidden></p>
</form>
<dialog class="wtai-seo-dialog" aria-labelledby="wtai-seo-dialog-title" aria-describedby="wtai-seo-dialog-description">
	<div class="wtai-seo-dialog__body">
		<h2 id="wtai-seo-dialog-title"><?php esc_html_e( 'Continue without an SEO plugin?', 'writetext-ai' ); ?></h2>
		<p id="wtai-seo-dialog-description"><?php esc_html_e( 'Without a supported SEO plugin, generated meta titles and descriptions will not be saved to your webshop. If you install and activate a supported SEO plugin later, WriteText.ai will switch to it automatically.', 'writetext-ai' ); ?></p>
	</div>
	<div class="wtai-seo-dialog__actions">
		<button type="button" class="wtai-admin-button wtai-admin-button--secondary" data-wtai-seo-back autofocus><?php esc_html_e( 'Go back', 'writetext-ai' ); ?></button>
		<button type="button" class="wtai-admin-button" data-wtai-seo-continue><?php esc_html_e( 'Continue without SEO plugin', 'writetext-ai' ); ?></button>
	</div>
</dialog>
