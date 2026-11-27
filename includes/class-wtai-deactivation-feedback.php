<?php
/**
 * Plugin deactivation feedback modal.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WTAI_Deactivation_Feedback' ) ) {
	/**
	 * Handles plugin deactivation feedback UI and AJAX.
	 */
	class WTAI_Deactivation_Feedback {
		/**
		 * AJAX action name for loading deactivation questions.
		 *
		 * @var string
		 */
		const FETCH_AJAX_ACTION = 'wtai_get_deactivation_questions';

		/**
		 * AJAX action name for submitting deactivation answers.
		 *
		 * @var string
		 */
		const SUBMIT_AJAX_ACTION = 'wtai_submit_deactivation_feedback';

		/**
		 * Nonce action name.
		 *
		 * @var string
		 */
		const NONCE_ACTION = 'wtai-deactivation-feedback';

		/**
		 * Plugin slug.
		 *
		 * @var string
		 */
		const PLUGIN_SLUG = 'writetext-ai';

		/**
		 * Constructor.
		 */
		public function __construct() {
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			// Must render before admin_print_footer_scripts (see admin-footer.php).
			add_action( 'admin_footer', array( $this, 'render_modal' ) );
			add_action( 'wp_ajax_' . self::FETCH_AJAX_ACTION, array( $this, 'handle_fetch_ajax' ) );
			add_action( 'wp_ajax_' . self::SUBMIT_AJAX_ACTION, array( $this, 'handle_submit_ajax' ) );
		}

		/**
		 * Enqueue modal assets on the plugins page only.
		 *
		 * @param string $hook_suffix Current admin page hook.
		 * @return void
		 */
		public function enqueue_assets( $hook_suffix ) {
			if ( 'plugins.php' !== $hook_suffix || ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			$asset_suffix    = wtai_serve_minified_asset_file() ? '.min' : '';
			$asset_version   = WTAI_VERSION;
			$plugin_basename = plugin_basename( WTAI_PLUGIN_FILE );
			$questions_data  = apply_filters( 'wtai_get_deactivation_questions', array() );

			wp_enqueue_style(
				'wtai-admin-deactivation-feedback',
				WTAI_DIR_URL . 'assets/css/admin-deactivation-feedback' . $asset_suffix . '.css',
				array(),
				$asset_version
			);

			wp_enqueue_script(
				'wtai-admin-deactivation-feedback',
				WTAI_DIR_URL . 'assets/js/admin-deactivation-feedback' . $asset_suffix . '.js',
				array( 'jquery' ),
				$asset_version,
				true
			);

			wp_localize_script(
				'wtai-admin-deactivation-feedback',
				'WTAI_DEACTIVATION_FEEDBACK',
				array(
					'ajaxUrl'                 => admin_url( 'admin-ajax.php' ),
					'submitAction'            => self::SUBMIT_AJAX_ACTION,
					'nonce'                   => wp_create_nonce( self::NONCE_ACTION ),
					'pluginSlug'              => self::PLUGIN_SLUG,
					'pluginBasename'          => $plugin_basename,
					'preloadedQuestions'      => isset( $questions_data['questions'] ) && is_array( $questions_data['questions'] ) ? $questions_data['questions'] : array(),
					'preloadedQuestionsError' => isset( $questions_data['success'] ) && $questions_data['success'] ? '' : $this->get_error_message( $questions_data, __( 'We could not load the deactivation survey. Please try again or click Skip & deactivate.', 'writetext-ai' ) ),
					'focusableSelector'       => 'a[href], area[href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), iframe, object, embed, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]',
					'fetchError'              => __( 'We could not load the deactivation survey. Please try again or click Skip & deactivate.', 'writetext-ai' ),
					'submitError'             => __( 'We could not submit your feedback. Please try again or use Skip & deactivate.', 'writetext-ai' ),
					'submitMissingRequired'   => __( 'Please choose a reason before submitting.', 'writetext-ai' ),
					'questionLoadUnavailable' => __( 'The deactivation survey is not available right now. Please try again or click Skip & deactivate.', 'writetext-ai' ),
				)
			);
		}

		/**
		 * Render the modal template.
		 *
		 * @return void
		 */
		public function render_modal() {
			if ( ! $this->is_plugins_admin_screen() || ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			require WTAI_ABSPATH . 'templates/admin/deactivation-feedback-modal.php';
		}

		/**
		 * Handle AJAX loading of survey questions.
		 *
		 * @return void
		 */
		public function handle_fetch_ajax() {
			$this->assert_ajax_permissions();

			$questions = apply_filters( 'wtai_get_deactivation_questions', array() );

			if ( isset( $questions['success'] ) && $questions['success'] ) {
				wp_send_json_success(
					array(
						'questions' => isset( $questions['questions'] ) && is_array( $questions['questions'] ) ? $questions['questions'] : array(),
					)
				);
			}

			wp_send_json_error(
				array(
					'message' => $this->get_error_message( $questions, __( 'We could not load the deactivation survey.', 'writetext-ai' ) ),
				),
				400
			);
		}

		/**
		 * Handle AJAX submission.
		 *
		 * @return void
		 */
		public function handle_submit_ajax() {
			$this->assert_ajax_permissions();

			$choices = array();
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- assert_ajax_permissions() verifies the nonce above.
			if ( isset( $_POST['choices'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing -- assert_ajax_permissions() verifies the nonce above.
				$choices_json = sanitize_textarea_field( wp_unslash( $_POST['choices'] ) );
				$choices      = json_decode( $choices_json, true );
				$choices      = $this->sanitize_choices_payload( $choices );
			}

			if ( ! is_array( $choices ) ) {
				wp_send_json_error(
					array(
						'message' => __( 'Please provide valid survey answers.', 'writetext-ai' ),
					),
					400
				);
			}

			$results = apply_filters( 'wtai_submit_deactivation_survey', array(), $choices );

			if ( isset( $results['success'] ) && $results['success'] ) {
				wp_send_json_success();
			}

			wp_send_json_error(
				array(
					'message' => $this->get_error_message( $results, __( 'We could not submit your feedback.', 'writetext-ai' ) ),
				),
				400
			);
		}

		/**
		 * Whether the current screen is the plugins list.
		 *
		 * @return bool
		 */
		private function is_plugins_admin_screen() {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

			if ( ! $screen || empty( $screen->id ) ) {
				return false;
			}

			return in_array( $screen->id, array( 'plugins', 'plugins-network' ), true );
		}

		/**
		 * Verify shared AJAX permissions and nonce.
		 *
		 * @return void
		 */
		private function assert_ajax_permissions() {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				wp_send_json_error(
					array(
						'message' => __( 'You are not allowed to deactivate plugins.', 'writetext-ai' ),
					),
					403
				);
			}

			check_ajax_referer( self::NONCE_ACTION, 'nonce' );
		}

		/**
		 * Resolve an error message from API-style results.
		 *
		 * @param mixed  $results Results payload.
		 * @param string $default_message Default message.
		 * @return string
		 */
		private function get_error_message( $results, $default_message ) {
			if ( is_array( $results ) && ! empty( $results['message'] ) ) {
				return sanitize_text_field( $results['message'] );
			}

			return $default_message;
		}

		/**
		 * Recursively sanitize decoded survey answers.
		 *
		 * @param mixed $payload Submitted survey answers.
		 * @return mixed
		 */
		private function sanitize_choices_payload( $payload ) {
			if ( is_array( $payload ) ) {
				foreach ( $payload as $key => $value ) {
					$sanitized_key             = is_string( $key ) ? sanitize_key( $key ) : $key;
					$payload[ $sanitized_key ] = $this->sanitize_choices_payload( $value );

					if ( $sanitized_key !== $key ) {
						unset( $payload[ $key ] );
					}
				}

				return $payload;
			}

			if ( is_string( $payload ) ) {
				return sanitize_text_field( $payload );
			}

			if ( is_bool( $payload ) || is_int( $payload ) || is_float( $payload ) || null === $payload ) {
				return $payload;
			}

			return sanitize_text_field( (string) $payload );
		}
	}

	new WTAI_Deactivation_Feedback();
}
