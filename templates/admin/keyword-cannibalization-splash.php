<?php
/**
 * Keyword Cannibalization Splash Screen Template
 *
 * @package WriteTextAI
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap writetext-ai-splash">
	<div class="writetext-ai-splash-container">
		<div class="writetext-ai-splash-header">
			<img src="<?php echo esc_url( WTAI_DIR_URL . 'assets/images/logo_writetext.svg' ); ?>" width="200" alt="WriteText AI" class="writetext-ai-logo" />
			<h1><?php esc_html_e( 'Preparing your keyword cannibalization report', 'writetext-ai' ); ?></h1>
		</div>
		
		<div class="writetext-ai-splash-content">
			<div class="writetext-ai-splash-content-inner">
				<div class="writetext-ai-splash-content-loader">
					<div class="writetext-ai-splash-content-loader-icon"></div>
				</div>
				<div class="writetext-ai-splash-content-text">
					<?php esc_html_e( "We're reviewing the URLs that are ranking for the same keyword to determine their page types (product, category, or CMS page) and apply the correct filters for display.", 'writetext-ai' ); ?><br><br>
					<?php esc_html_e( 'Hang tight—this will only take a moment. Please don’t close or refresh the page.', 'writetext-ai' ); ?>
				</div>
			</div>
		</div>
	</div>
</div>

<style type="text/css">
	#screen-meta-links .screen-meta-toggle {
		display: none!important;
	}
</style>

<script type="text/javascript">
	jQuery(document).ready(function($) {	
		// Create a wp-ajax function here to check if the keyword cannibalization is done.
		jQuery.ajax({
			url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
			type: 'POST',
			data: {
				action: 'wtai_check_keyword_cannibalization_urls',
				wtai_nonce: '<?php echo esc_attr( wp_create_nonce( 'wtai-check-keyword-cannibalization-urls' ) ); ?>',
				urls: '<?php echo esc_attr( implode( ',', $wtai_slugs ) ); ?>'
			},
			success: function(response) {
				location.href = response.redirect_url;
			},
			error: function(response) {
				console.log('KO Cannibalization Error: ' + response);
			}
		});
	});
</script>