/**
 * Printing Company Core – progressive enhancements (the site works without JavaScript).
 * - portfolio category filter (buttons fall back to category links);
 * - attached files: list and early size/count check (the server checks again).
 */
( function () {
	'use strict';

	var i18n = window.pccFront || {};

	function format( text, value ) {
		return String( text || '' ).replace( /%[ds]/, value );
	}

	// Portfolio filter.
	document.querySelectorAll( '.pcc-portfolio' ).forEach( function ( portfolio ) {
		var buttons = portfolio.querySelectorAll( '.pcc-filter__button' );
		var cards = portfolio.querySelectorAll( '.pcc-card' );
		var status = portfolio.querySelector( '.pcc-filter__status' );

		buttons.forEach( function ( button ) {
			if ( 'A' === button.tagName ) {
				button.setAttribute( 'role', 'button' );
			}
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				var filter = button.getAttribute( 'data-filter' );
				var shown = 0;
				buttons.forEach( function ( other ) {
					other.setAttribute( 'aria-pressed', other === button ? 'true' : 'false' );
				} );
				cards.forEach( function ( card ) {
					var categories = ( card.getAttribute( 'data-categories' ) || '' ).split( ' ' );
					var visible = ! filter || -1 !== categories.indexOf( filter );
					card.hidden = ! visible;
					if ( visible ) {
						shown++;
					}
				} );
				if ( status ) {
					status.textContent = format( i18n.shown, shown );
				}
			} );
			button.addEventListener( 'keydown', function ( event ) {
				if ( ' ' === event.key && 'A' === button.tagName ) {
					event.preventDefault();
					button.click();
				}
			} );
		} );
	} );

	// File inputs.
	document.querySelectorAll( '.pcc-form input[type="file"]' ).forEach( function ( input ) {
		var list = input.parentNode.querySelector( '.pcc-file-list' );
		var maxFiles = parseInt( input.getAttribute( 'data-max-files' ), 10 ) || 0;
		var maxBytes = parseInt( input.getAttribute( 'data-max-bytes' ), 10 ) || 0;

		input.addEventListener( 'change', function () {
			var messages = [];
			var names = [];
			Array.prototype.forEach.call( input.files, function ( file ) {
				names.push( file.name );
				if ( maxBytes && file.size > maxBytes ) {
					messages.push( format( i18n.tooLarge, file.name ) );
				}
			} );
			if ( maxFiles && input.files.length > maxFiles ) {
				messages.push( format( i18n.tooMany, maxFiles ) );
			}
			input.setCustomValidity( messages.join( ' ' ) );
			if ( list ) {
				list.textContent = names.join( ', ' ) + ( messages.length ? ' — ' + messages.join( ' ' ) : '' );
				list.classList.toggle( 'pcc-error', messages.length > 0 );
			}
		} );
	} );

	// Move focus to the result message after submission.
	var notice = document.querySelector( '.pcc-notice[tabindex="-1"]' );
	if ( notice ) {
		notice.focus();
	}
} )();
