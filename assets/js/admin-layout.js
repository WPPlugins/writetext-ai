( function () {
	'use strict';

	const screen = document.querySelector( '.wtai-admin-screen' );
	const footer = screen?.querySelector( '.wtai-footer-wrap' );
	if ( ! footer ) {
		return;
	}

	function alignFooter() {
		screen.style.setProperty( '--wtai-footer-width', screen.getBoundingClientRect().width + 'px' );
		screen.classList.add( 'has-fixed-footer' );
		screen.style.setProperty( '--wtai-footer-height', footer.getBoundingClientRect().height + 'px' );
	}

	const layout = new ResizeObserver( alignFooter );
	alignFooter();
	layout.observe( screen, { box: 'border-box' } );
	layout.observe( footer, { box: 'border-box' } );
}() );
