<?php
/**
 * Footer template
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$is_hidden_guideline_checked = '';
if ( wtai_get_hide_guidelines_user_preference() ) {
	$is_hidden_guideline_checked = ' checked="checked" ';
}

$hide_other_settings  = '';
$hide_credit_settings = '';
// phpcs:ignore WordPress.Security.NonceVerification
if ( isset( $_GET['page'] ) && 'write-text-ai-settings' === $_GET['page'] ) {
	$hide_other_settings = ' display: none; ';
}

$hide_mobile_class = 'wtai-footer-hidden-mobile';
if ( defined( 'WTAI_DOING_INSTALLATION' ) && WTAI_DOING_INSTALLATION ) {
	$hide_other_settings  = ' display: none; ';
	$hide_credit_settings = ' display: none; ';
	$hide_mobile_class    = '';
}

$credit_count_label = '';
if ( defined( 'WTAI_CREDIT_ACCOUNT_DETAILS' ) && WTAI_CREDIT_ACCOUNT_DETAILS ) {
	$credit_account_details = WTAI_CREDIT_ACCOUNT_DETAILS;
	$available_credit_count = $credit_account_details['available_credits'];
	$credit_count_label     = wtai_get_available_credit_label( $available_credit_count );
}
?>
<!-- Start: Sticky footer -->
<div class="wta-footer-wrap" >
	<div class="wta-footer-content-wrap" >
		<div class="wta-footer-left-wrap" >
			<div class="wta-footer-link-wrap" >
				<div class="wta-restore-global-settings-wrap <?php echo esc_attr( $hide_mobile_class ); ?>" style="<?php echo esc_attr( $hide_other_settings ); ?>" >
					<a href="#" id="wta-restore-global-settings" name="wta-restore-global-settings" class="wta-restore-global-settings" ><?php echo wp_kses_post( __( 'Restore global settings', 'writetext-ai' ) ); ?></a>
				</div>
				<div class="wta-footer-separator wta-credit-info-separator" style="<?php echo esc_attr( $hide_other_settings ); ?>" ></div>
				<div class="wta-credit-info-wrap" style="<?php echo esc_attr( $hide_credit_settings ); ?>" >
					<div class="wta-credit-available-wrap" >
						<span class="wta-credit-available" ><?php echo wp_kses_post( $credit_count_label ); ?></span>
					</div>
					<div class="wta-footer-separator wta-footer-credit-available-separator"></div>
					<div class="wta-credit-info-links-wrap" >
						<a href="https://platform.writetext.ai/home#buy-credits" target="_blank" ><?php echo wp_kses_post( __( 'Top-up', 'writetext-ai' ) ); ?></a>
						<div class="wta-footer-separator light <?php echo esc_attr( $hide_mobile_class ); ?>"></div>
						<a class="<?php echo esc_attr( $hide_mobile_class ); ?>" href="https://writetext.ai/frequently-asked-questions#credit-cost" target="_blank" ><?php echo wp_kses_post( __( 'How credit cost is calculated', 'writetext-ai' ) ); ?></a>
					</div>
				</div>
				
				<div class="wta-footer-separator wta-hide-step-separator" style="<?php echo esc_attr( $hide_other_settings ); ?>" ></div>
				<div class="wta-hide-step-cb-wrap" style="<?php echo esc_attr( $hide_other_settings ); ?>" >
					<input type="checkbox" id="wta-hide-step-cb" name="wta-hide-step-cb" value="1" <?php echo esc_attr( $is_hidden_guideline_checked ); ?> /> <label for="wta-hide-step-cb" ><?php echo wp_kses_post( __( 'Hide step guides', 'writetext-ai' ) ); ?></label>
				</div>
			</div>
		</div>
		<div class="wta-footer-right-wrap <?php echo esc_attr( $hide_mobile_class ); ?>" >
			<div class="wta-site-credits-wrap" >
				<div class="wta-site-credits wta-site-credits-1" >
					<?php
					/* translators: %1$s: wta ai site link, %2$s: 1902 WP site link */
					echo wp_kses_post( sprintf( __( '<a href="%1$s" target="_blank" >WriteText.ai</a> is developed by <a href="%2$s" target="_blank" >1902 Software</a>', 'writetext-ai' ), 'https://writetext.ai/', 'https://1902software.com/wordpress/' ) );
					?>
				</div>
				<div class="wta-footer-separator wta-hide-mobile"></div>
				<div class="wta-site-credits" >
					<?php
					/* translators: %s: copy right year */
					echo wp_kses_post( sprintf( __( '&copy; %s', 'writetext-ai' ), current_time( 'Y' ) ) );
					?>
				</div>
				<div class="wta-footer-separator"></div>
				<div class="wta-site-credits" >
					<?php
					/* translators: %s: wta version */
					echo wp_kses_post( sprintf( __( 'version %s', 'writetext-ai' ), wtai_get_version( false ) ) );
					?>
				</div>
			</div>
		</div>
	</div>
</div>
<!-- END: Sticky footer -->
