( function () {
	'use strict';

	const config = window.WTAI_LANDING || {};
	console.log( '%c' + ( config.consoleBrand || '' ), 'color: #006fdd; font-size: 28px; font-weight: bold;' );
	console.log( '%c' + ( config.consoleTagline || '' ), 'color: #059669; font-size: 12px;' );
	console.log( config.consoleVersion || '' );

	const outage = document.querySelector( '.wtai-service-alert' );
	const storageKey = 'wtaiApiOutageNoticeCollapsed';

	function rememberCollapsed( collapsed ) {
		try {
			if ( collapsed ) {
				window.localStorage.setItem( storageKey, '1' );
			} else {
				window.localStorage.removeItem( storageKey );
			}
		} catch ( error ) {
			// The controls still work when the browser blocks storage.
		}
	}

	if ( outage ) {
		const panel = outage.querySelector( '.wtai-outage-panel' );
		const hide = outage.querySelector( '.wtai-outage-hide' );
		const expand = outage.querySelector( '.wtai-outage-expand' );
		const expires = Number( outage.dataset.expires ) * 1000;

		function setCollapsed( collapsed ) {
			panel.hidden = collapsed;
			expand.hidden = ! collapsed;
		}

		function toggleOutage() {
			const collapsed = ! panel.hidden;
			setCollapsed( collapsed );
			rememberCollapsed( collapsed );
			( collapsed ? expand : hide ).focus( { preventScroll: true } );
		}

		function checkExpiry() {
			const remaining = expires - Date.now();
			if ( remaining <= 0 ) {
				outage.remove();
				rememberCollapsed( false );
			} else {
				window.setTimeout( checkExpiry, Math.min( remaining, 2147483647 ) );
			}
		}

		try {
			setCollapsed( window.localStorage.getItem( storageKey ) === '1' );
		} catch ( error ) {
			// Keep the server-rendered panel expanded.
		}
		hide.addEventListener( 'click', toggleOutage );
		expand.addEventListener( 'click', toggleOutage );
		window.addEventListener( 'storage', function ( event ) {
			if ( event.key === storageKey ) {
				setCollapsed( event.newValue === '1' );
			}
		} );
		if ( expires ) {
			checkExpiry();
		}
	} else {
		rememberCollapsed( false );
	}

	const startGeneratingText = document.querySelector( '[data-wtai-start-generating-text]' );
	if ( startGeneratingText ) {
		function recordStartGeneratingTextClick() {
			const data = new URLSearchParams( {
				action: 'wtai_record_start_generating_text_click',
				nonce: config.startGeneratingTextNonce
			} );
			window.fetch( config.ajaxUrl, {
				method: 'POST',
				body: data,
				credentials: 'same-origin',
				keepalive: true
			} ).catch( function () {
				// Statistics are best effort.
			} );
		}

		startGeneratingText.addEventListener( 'click', recordStartGeneratingTextClick );
		startGeneratingText.addEventListener( 'auxclick', function ( event ) {
			if ( 1 === event.button ) {
				recordStartGeneratingTextClick();
			}
		} );
	}

	const retryForm = document.querySelector( '[data-wtai-retry-connection]' );
	if ( retryForm ) {
		const retryButton = retryForm.querySelector( 'button[type="submit"]' );
		const retryProgress = document.querySelector( '[data-wtai-retry-progress]' );

		function setRetrying( busy ) {
			retryButton.disabled = busy;
			retryButton.setAttribute( 'aria-busy', String( busy ) );
			retryProgress.textContent = busy ? retryProgress.dataset.wtaiRetryProgress : '';
		}

		retryForm.addEventListener( 'submit', function ( event ) {
			if ( retryButton.disabled ) {
				event.preventDefault();
				return;
			}

			setRetrying( true );
		} );
		window.addEventListener( 'pageshow', function ( event ) {
			if ( event.persisted ) {
				setRetrying( false );
			}
		} );
	}

	const form = document.querySelector( '.wtai-api-access-card' );
	if ( ! form ) {
		return;
	}

	const button = form.querySelector( 'button[type="submit"]' );
	const select = form.elements.wtai_auto_transfer_user;
	const notice = form.querySelector( '[data-wtai-notice]' );
	const progress = document.querySelector( '[data-wtai-save-progress]' );
	let savedUser = select.value;

	function setSaving( busy ) {
		button.disabled = busy;
		button.setAttribute( 'aria-busy', String( busy ) );
		select.disabled = busy;
		form.setAttribute( 'aria-busy', String( busy ) );
		progress.textContent = busy ? config.savingText : '';
	}

	select.addEventListener( 'change', function () {
		notice.hidden = true;
	} );
	form.addEventListener( 'submit', async function ( event ) {
		event.preventDefault();
		if ( button.disabled ) {
			return;
		}

		const data = new FormData( form );
		const submittedUser = select.value;
		setSaving( true );
		notice.hidden = true;

		let success = false;
		let message = config.unableToSaveText;
		try {
			const response = await window.fetch( form.getAttribute( 'action' ), {
				method: 'POST',
				body: data,
				credentials: 'same-origin'
			} );
			const result = await response.json();
			success = response.ok && result.success;
			message = result.data?.message || ( success ? config.settingsSavedText : message );
		} catch ( requestError ) {
			message = config.unableToSaveText;
		}

		if ( success ) {
			savedUser = submittedUser;
		}

		setSaving( false );
		notice.classList.toggle( 'is-success', Boolean( success ) );
		notice.textContent = message;
		notice.hidden = false;
	} );

	window.addEventListener( 'pageshow', function ( event ) {
		if ( event.persisted ) {
			setSaving( false );
			select.value = savedUser;
		}
	} );
}() );
