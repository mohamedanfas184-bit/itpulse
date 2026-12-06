/**
 * "Generate alt text" button in the media library and media modal.
 */
( function ( $, apiFetch, l10n ) {
	'use strict';

	$( document ).on( 'click', '.itp-ai-alt', function () {
		var button = $( this );
		var id = parseInt( button.data( 'id' ), 10 );
		var status = button.siblings( '.itp-ai-alt__status' );
		button.prop( 'disabled', true );
		status.text( l10n.working );

		apiFetch( { path: '/itpulse/v1/ai/alt/' + id, method: 'POST' } ).then( function ( response ) {
			var alt = response.alt || '';
			// Update whichever alt field this screen shows, and the cached model.
			var scope = button.closest( '.attachment-details, .media-modal, form, .compat-item' ).parent();
			scope.find( '[data-setting="alt"] textarea, [data-setting="alt"] input, #attachment_alt' ).val( alt ).trigger( 'change' );
			if ( window.wp && wp.media && wp.media.attachment ) {
				wp.media.attachment( id ).set( 'alt', alt );
			}
			status.text( l10n.done );
		} ).catch( function ( error ) {
			status.text( ( error && error.message ) || 'Error' );
		} ).finally( function () {
			button.prop( 'disabled', false );
		} );
	} );
}( jQuery, wp.apiFetch, window.itpulseMediaAI || {} ) );
