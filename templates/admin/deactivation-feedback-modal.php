<?php
/**
 * Deactivation feedback modal template.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wtai_deactivation_icon_url = esc_url( WTAI_DIR_URL . 'assets/images/ic-wt-platform-menu.svg' );
?>
<div
	id="wtai-deactivation-feedback-modal"
	class="wtai-deactivation-feedback"
	hidden
	aria-hidden="true"
>
	<div class="wtai-deactivation-feedback__wrap">
		<div
			class="wtai-deactivation-feedback__dialog"
			role="dialog"
			aria-modal="true"
			aria-labelledby="wtai-deactivation-feedback-title"
			tabindex="-1"
		>
			<button
				type="button"
				class="wtai-deactivation-feedback__close"
				aria-label="<?php echo esc_attr__( 'Close dialog', 'writetext-ai' ); ?>"
				data-wtai-modal-close="1"
			>
				<span aria-hidden="true">&times;</span>
			</button>

			<form class="wtai-deactivation-feedback__form" novalidate>
				<span id="wtai-deactivation-feedback-title" class="wtai-deactivation-feedback__title">
					<img
						class="wtai-deactivation-feedback__title-icon"
						src="<?php echo $wtai_deactivation_icon_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url() above. ?>"
						alt=""
						width="22"
						height="22"
					/>
					<?php echo esc_html__( 'One quick question', 'writetext-ai' ); ?>
				</span>

				<fieldset class="wtai-deactivation-feedback__fieldset">
					<legend class="screen-reader-text">
						<?php echo esc_html__( 'Deactivation survey', 'writetext-ai' ); ?>
					</legend>

					<div class="wtai-deactivation-feedback__questions" data-wtai-deactivation-questions="1"></div>
				</fieldset>

				<p class="wtai-deactivation-feedback__error" hidden aria-live="assertive"></p>

				<div class="wtai-deactivation-feedback__footer">
					<button type="submit" class="button button-primary button-large wtai-deactivation-feedback__submit">
						<?php echo esc_html__( 'Submit & Deactivate', 'writetext-ai' ); ?>
					</button>
					<button type="button" class="wtai-deactivation-feedback__skip">
						<?php echo esc_html__( 'Skip & Deactivate', 'writetext-ai' ); ?>
					</button>
				</div>
			</form>

			<div class="wtai-deactivation-feedback__loader" aria-hidden="true">
				<div class="wtai-deactivation-feedback__loader-spinner" role="status">
					<span class="screen-reader-text"><?php echo esc_html__( 'Submitting feedback…', 'writetext-ai' ); ?></span>
				</div>
			</div>
		</div>
	</div>
</div>
