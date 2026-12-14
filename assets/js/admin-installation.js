( function () {
	'use strict';

	const config = window.WTAI_OBJ || {};
	console.log( '%c' + ( config.consoleBrand || '' ), 'color: #006fdd; font-size: 28px; font-weight: bold;' );
	console.log( '%c' + ( config.consoleTagline || '' ), 'color: #059669; font-size: 12px;' );
	console.log( config.consoleVersion || '' );

	const form = document.getElementById( 'wtai-seo-form' );
	if ( ! form ) {
		return;
	}

	const submit = document.querySelector( '.wtai-seo-submit' );
	const submitLabel = submit.querySelector( '.wtai-admin-button__label' );
	const progress = document.querySelector( '[data-wtai-seo-progress]' );
	const dialog = document.querySelector( '.wtai-seo-dialog' );
	const error = form.querySelector( '[data-wtai-seo-error]' );
	const confirm = dialog.querySelector( '[data-wtai-seo-continue]' );
	const radios = form.querySelectorAll( 'input[name="seo_choice"]' );
	const card = form.closest( '.wtai-admin-card' );
	const screen = card.closest( '.wtai-admin-screen' );
	const dialogLayout = new ResizeObserver( alignDialog );

	function alignDialog() {
		const cardBounds = card.getBoundingClientRect();
		dialog.style.setProperty( '--wtai-seo-dialog-center', ( cardBounds.left + cardBounds.width / 2 ) + 'px' );
		dialog.style.setProperty( '--wtai-seo-card-width', cardBounds.width + 'px' );
	}

	function syncButtonLabel() {
		submitLabel.textContent = form.querySelector( 'input:checked' ).dataset.buttonLabel;
	}

	function setSubmitting( busy ) {
		submit.disabled = busy;
		submit.setAttribute( 'aria-busy', String( busy ) );
		confirm.disabled = busy;
		radios.forEach( ( radio ) => {
			radio.disabled = busy;
		} );
		form.setAttribute( 'aria-busy', String( busy ) );

		if ( progress ) {
			progress.textContent = busy ? progress.dataset.wtaiSeoProgress : '';
		}
	}

	async function finishSetup( choice ) {
		setSubmitting( true );
		error.hidden = true;

		const request = new URLSearchParams( {
			action: 'wtai_get_process_seo_step',
			step: '2',
			seo_choice: choice.value,
			seo_status: choice.dataset.status,
			is_new_installation: form.dataset.newInstallation,
			wtai_nonce: form.elements.wtai_nonce.value
		} );

		try {
			const response = await window.fetch( config.ajaxUrl, {
				method: 'POST',
				body: request,
				credentials: 'same-origin'
			} );
			const result = await response.json();
			if ( response.ok && result.status && result.step === 5 ) {
				window.location.assign( config.adminPageSettings );
				return;
			}

			if ( result.message ) {
				const message = new DOMParser().parseFromString( result.message, 'text/html' );
				error.textContent = message.body.textContent;
			} else {
				error.textContent = config.seoSetupError;
			}
		} catch ( requestError ) {
			error.textContent = config.seoSetupError;
		}

		setSubmitting( false );
		error.hidden = false;
		submit.focus();
	}

	form.addEventListener( 'change', function () {
		syncButtonLabel();
		error.hidden = true;
	} );
	window.addEventListener( 'pageshow', function ( event ) {
		if ( event.persisted ) {
			setSubmitting( false );
			syncButtonLabel();
		}
	} );
	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		const choice = form.querySelector( 'input:checked' );
		if ( submit.disabled || ! choice ) {
			return;
		}

		if ( choice.value === 'not-supported' ) {
			alignDialog();
			dialog.showModal();
			dialogLayout.observe( screen );
			return;
		}

		finishSetup( choice );
	} );
	dialog.addEventListener( 'close', function () {
		dialogLayout.disconnect();
	} );
	dialog.querySelector( '[data-wtai-seo-back]' ).addEventListener( 'click', function () {
		dialog.close();
	} );
	confirm.addEventListener( 'click', function () {
		dialog.close();
		finishSetup( form.querySelector( 'input:checked' ) );
	} );
	syncButtonLabel();
}() );
