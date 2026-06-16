( function( $, window ) {
	'use strict';

	function getThemeColor() {
		var color = '';

		if ( window.getComputedStyle ) {
			color = window.getComputedStyle( document.body ).getPropertyValue( '--wp-admin-theme-color' ).trim();
		}

		return color || '#6d28d9';
	}

	function hexToRgba( hex, alpha ) {
		var normalized = hex.replace( '#', '' );

		if ( 3 === normalized.length ) {
			normalized = normalized.replace( /(.)/g, '$1$1' );
		}

		if ( 6 !== normalized.length ) {
			return 'rgba(109, 40, 217, ' + alpha + ')';
		}

		return 'rgba(' +
			parseInt( normalized.substring( 0, 2 ), 16 ) + ', ' +
			parseInt( normalized.substring( 2, 4 ), 16 ) + ', ' +
			parseInt( normalized.substring( 4, 6 ), 16 ) + ', ' +
			alpha + ')';
	}

	function getHighlightStyleText() {
		var themeColor = getThemeColor();
		var softColor = hexToRgba( themeColor, 0.14 );
		var highlightColor = '#afbcf6';

		return '' +
			'.wtai-highlight{background-color:' + highlightColor + ';color:#1d2327;}' +
			'.wtai-highlight2{background-color:' + softColor + ';color:#1d2327;}' +
			'.wtai-highlight .wtai-highlight2{background-color:transparent;}';
	}

	function applyEditorHighlightStyles( editor ) {
		var doc, styleTag;

		if ( ! editor || ! editor.getDoc ) {
			return;
		}

		doc = editor.getDoc();
		if ( ! doc || ! doc.head ) {
			return;
		}

		styleTag = doc.getElementById( 'wtai-wp70-highlight-style' );

		if ( ! styleTag ) {
			styleTag = doc.createElement( 'style' );
			styleTag.id = 'wtai-wp70-highlight-style';
			doc.head.appendChild( styleTag );
		}

		styleTag.textContent = getHighlightStyleText();
	}

	function syncAllEditors() {
		if ( ! window.tinymce ) {
			return;
		}

		$( '.wtai-wp-editor-setup, .wtai-wp-editor-setup-others' ).each( function() {
			var editorId = $( this ).attr( 'id' );
			var editor = window.tinymce.get( editorId );

			if ( editor ) {
				applyEditorHighlightStyles( editor );
			}
		} );
	}

	$( function() {
		var attempts = 0;
		var interval = window.setInterval( function() {
			syncAllEditors();
			attempts++;

			if ( attempts >= 12 ) {
				window.clearInterval( interval );
			}
		}, 500 );

		syncAllEditors();
	} );

	$( document ).on( 'tinymce-editor-init', function( event, editor ) {
		applyEditorHighlightStyles( editor );
	} );
}( jQuery, window ) );
