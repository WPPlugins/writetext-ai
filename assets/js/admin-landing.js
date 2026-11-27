/* global WTAI_LANDING */
( function () {
	'use strict';

	var config = window.WTAI_LANDING || {};

	console.log( '%c' + ( config.consoleBrand || '' ), 'color: #006fdd; font-size: 28px; font-weight: bold;' );
	console.log( '%c' + ( config.consoleTagline || '' ), 'color: #059669; font-size: 12px;' );
	console.log( config.consoleVersion || '' );

	document.addEventListener( 'DOMContentLoaded', function () {
		var modal = document.querySelector( '.wtai-sync-products-modal' );
		if ( modal && ! modal.hidden && 'true' !== modal.getAttribute( 'aria-hidden' ) ) {
			var returnLink = modal.querySelector( '[data-wtai-auto-return]' );
			var returnDeadline = Date.now() + 15000;
			var returnTimer = null;
			var hasSavedSyncInitiated = false;
			var isRedirecting = false;

			var saveSyncInitiated = function () {
				if ( hasSavedSyncInitiated ) {
					return;
				}

				hasSavedSyncInitiated = true;
				var requestData = new URLSearchParams();
				requestData.append( 'action', config.syncInitiatedAction || 'wtai_mark_sync_initiated' );
				requestData.append( 'nonce', config.syncInitiatedNonce || '' );

				window.fetch( config.ajaxUrl || '', {
					method: 'POST',
					body: requestData,
					credentials: 'same-origin',
					keepalive: true
				} ).catch( function () {} );
			};

			var cancelAutoReturn = function () {
				if ( returnTimer ) {
					window.clearTimeout( returnTimer );
					returnTimer = null;
				}
			};

			var redirectToWriteText = function () {
				if ( isRedirecting || ! returnLink ) {
					return;
				}

				isRedirecting = true;
				cancelAutoReturn();
				saveSyncInitiated();
				window.location.assign( returnLink.href );
			};

			var updateReturnCountdown = function () {
				var remainingSeconds;
				var countdownFormat;

				if ( isRedirecting || ! returnLink ) {
					return;
				}

				remainingSeconds = Math.max( 0, Math.ceil( ( returnDeadline - Date.now() ) / 1000 ) );
				countdownFormat = config.returnCountdownFormat || 'Return to WriteText.ai (%ds)';
				returnLink.textContent = countdownFormat.replace( '%d', remainingSeconds );

				if ( 0 === remainingSeconds ) {
					redirectToWriteText();
					return;
				}

				returnTimer = window.setTimeout( updateReturnCountdown, 250 );
			};

			var closeModal = function () {
				cancelAutoReturn();
				saveSyncInitiated();
				modal.hidden = true;
				modal.setAttribute( 'aria-hidden', 'true' );
				modal.classList.add( 'is-hidden' );
			};
			modal.querySelector( '.wtai-sync-products-modal__close' ).addEventListener( 'click', function ( event ) {
				event.preventDefault();
				closeModal();
			} );
			modal.querySelector( '.wtai-sync-products-modal__later' ).addEventListener( 'click', closeModal );
			if ( returnLink ) {
				returnLink.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					redirectToWriteText();
				} );
				updateReturnCountdown();
			}
		}

		var forms = document.querySelectorAll( '.wtai-api-access-card' );

		forms.forEach( function ( form ) {
			if ( form.dataset.wtaiAjaxReady === '1' ) {
				return;
			}

			form.dataset.wtaiAjaxReady = '1';

			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();

				var button = form.querySelector( '.wtai-api-access-card__button' );
				var buttonDefaultText = button ? button.textContent : '';
				var notice = form.querySelector( '[data-wtai-notice]' );
				var noticeText = form.querySelector( '[data-wtai-notice-text]' );
				var statusValue = form.querySelector( '[data-wtai-status-value]' );
				var formData = new FormData( form );

				if ( button ) {
					button.disabled = true;
					button.textContent = config.savingText || 'Saving...';
				}

				if ( notice ) {
					notice.style.display = 'none';
					notice.className = 'notice wtai-notice inline';
				}

				if ( noticeText ) {
					noticeText.textContent = '';
				}

				window.fetch( config.ajaxUrl || '', {
					method: 'POST',
					body: formData,
					credentials: 'same-origin'
				} )
					.then( function ( response ) {
						return response.json().catch( function () {
							return {
								success: false,
								data: {
									message: config.unexpectedResponseText || 'Unexpected server response.'
								}
							};
						} );
					} )
					.then( function ( result ) {
						if ( ! notice || ! noticeText ) {
							return;
						}

						notice.style.display = 'block';

						if ( result.success ) {
							notice.className = 'notice wtai-notice notice-success inline';
							noticeText.textContent = result.data && result.data.message
								? result.data.message
								: ( config.settingsSavedText || 'Settings saved.' );

							if ( statusValue && result.data && result.data.rest_key_status ) {
								statusValue.textContent = result.data.rest_key_status;
							}

							return;
						}

						notice.className = 'notice wtai-notice notice-error inline';
						noticeText.textContent = result.data && result.data.message
							? result.data.message
							: ( config.unableToSaveText || 'Unable to save settings.' );
					} )
					.catch( function () {
						if ( notice && noticeText ) {
							notice.style.display = 'block';
							notice.className = 'notice wtai-notice notice-error inline';
							noticeText.textContent = config.unableToSaveText || 'Unable to save settings.';
						}
					} )
					.finally( function () {
						if ( button ) {
							button.disabled = false;
							button.textContent = buttonDefaultText;
						}
					} );
			} );
		} );
	} );
}() );
