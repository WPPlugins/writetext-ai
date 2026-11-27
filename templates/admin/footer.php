<?php
/**
 * Sticky footer template.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<!-- Start: Sticky footer -->
<footer class="wtai-footer-wrap">
	<div class="wtai-footer-content-wrap">
		<div class="wtai-site-credits-wrap">
			<div class="wtai-site-credits wtai-site-credits-1">
				<?php
				/* translators: %s: copyright year */
				echo wp_kses_post( sprintf( __( '&copy; %s', 'writetext-ai' ), current_time( 'Y' ) ) ) . ' &nbsp;';
				/* translators: %1$s: WriteText.ai site link, %2$s: 1902 Software site link */
				echo wp_kses_post( sprintf( __( '<a href="%1$s" target="_blank" rel="noopener noreferrer">WriteText.ai</a> by <a href="%2$s" target="_blank" rel="noopener noreferrer">1902 Software</a>', 'writetext-ai' ), 'https://writetext.ai/', 'https://1902software.com/wordpress/' ) );
				?>
			</div>

			<div class="wtai-footer-separator wtai-footer-separator-first"></div>

			<div class="wtai-site-credits">
				<a href="https://writetext.ai/create-a-ticket" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html__( 'Send feedback', 'writetext-ai' ); ?>
				</a>
			</div>

			<div class="wtai-footer-separator wtai-footer-separator-last"></div>

			<div class="wtai-site-credits">
				<?php
				/* translators: %s: WriteText.ai version */
				echo esc_html( sprintf( __( 'version %s', 'writetext-ai' ), wtai_get_version( false ) ) );
				?>
			</div>
		</div>
	</div>
</footer>
<!-- END: Sticky footer -->
