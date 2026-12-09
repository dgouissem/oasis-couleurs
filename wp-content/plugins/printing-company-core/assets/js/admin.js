/**
 * Printing Company Core – gallery picker in the content edit screens.
 */
( function ( $ ) {
	'use strict';

	$( document ).on( 'click', '.pcc-gallery-select', function ( event ) {
		event.preventDefault();
		var $input = $( '#' + $( this ).data( 'target' ) );
		var $preview = $input.siblings( '.pcc-gallery-preview' );
		var frame = wp.media( {
			title: window.pccAdmin.galleryTitle,
			button: { text: window.pccAdmin.galleryButton },
			library: { type: 'image' },
			multiple: 'add'
		} );

		frame.on( 'open', function () {
			var selection = frame.state().get( 'selection' );
			String( $input.val() || '' ).split( ',' ).filter( Boolean ).forEach( function ( id ) {
				var attachment = wp.media.attachment( id );
				attachment.fetch();
				selection.add( attachment );
			} );
		} );

		frame.on( 'select', function () {
			var ids = [];
			$preview.empty();
			frame.state().get( 'selection' ).each( function ( attachment ) {
				var data = attachment.toJSON();
				var url = data.sizes && data.sizes.thumbnail ? data.sizes.thumbnail.url : data.url;
				ids.push( data.id );
				$( '<li/>' ).append( $( '<img/>', { src: url, alt: '' } ) ).appendTo( $preview );
			} );
			$input.val( ids.join( ',' ) );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.pcc-gallery-clear', function ( event ) {
		event.preventDefault();
		var $input = $( '#' + $( this ).data( 'target' ) );
		$input.val( '' );
		$input.siblings( '.pcc-gallery-preview' ).empty();
	} );
} )( jQuery );
