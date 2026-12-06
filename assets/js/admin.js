/**
 * ITPulse settings page: tabs, colour pickers and image pickers.
 */
( function ( $ ) {
	'use strict';

	var wrap = document.querySelector( '.itp-wrap' );
	if ( ! wrap ) {
		return;
	}

	var tabs = Array.prototype.slice.call( wrap.querySelectorAll( '.itp-tab' ) );
	var panes = Array.prototype.slice.call( wrap.querySelectorAll( '.itp-pane' ) );
	var referer = wrap.querySelector( 'input[name="_wp_http_referer"]' );

	/* ---------- Tabs ---------- */

	function activate( slug, moveFocus ) {
		var tab = tabs.filter( function ( t ) { return t.dataset.tab === slug; } )[ 0 ];
		if ( ! tab ) {
			return;
		}
		tabs.forEach( function ( t ) {
			var on = t === tab;
			t.classList.toggle( 'is-active', on );
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.setAttribute( 'tabindex', on ? '0' : '-1' );
		} );
		panes.forEach( function ( p ) {
			p.hidden = p.dataset.tab !== slug;
		} );
		if ( moveFocus ) {
			tab.focus();
		}

		// Keep the tab in the address bar, and return to it after saving.
		var url = new URL( window.location.href );
		url.searchParams.set( 'tab', slug );
		url.searchParams.delete( 'settings-updated' );
		url.searchParams.delete( 'itpulse_checked' );
		window.history.replaceState( null, '', url.toString() );
		if ( referer ) {
			referer.value = url.pathname + url.search;
		}
	}

	tabs.forEach( function ( tab, index ) {
		tab.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			activate( tab.dataset.tab, false );
		} );
		tab.addEventListener( 'keydown', function ( event ) {
			var next = null;
			if ( 'ArrowRight' === event.key ) {
				next = tabs[ ( index + 1 ) % tabs.length ];
			} else if ( 'ArrowLeft' === event.key ) {
				next = tabs[ ( index - 1 + tabs.length ) % tabs.length ];
			} else if ( 'Home' === event.key ) {
				next = tabs[ 0 ];
			} else if ( 'End' === event.key ) {
				next = tabs[ tabs.length - 1 ];
			}
			if ( next ) {
				event.preventDefault();
				activate( next.dataset.tab, true );
			}
		} );
	} );

	var current = wrap.querySelector( '.itp-tab.is-active' );
	if ( current ) {
		activate( current.dataset.tab, false );
	}

	/* ---------- Colour pickers ---------- */

	if ( $.fn.wpColorPicker ) {
		$( '.itp-color' ).wpColorPicker();
	}

	/* ---------- Image pickers ---------- */

	$( wrap ).on( 'click', '.itp-media__choose', function () {
		var box = $( this ).closest( '.itp-media' );
		var frame = wp.media( {
			title: window.itpulseAdmin ? window.itpulseAdmin.mediaTitle : '',
			button: { text: window.itpulseAdmin ? window.itpulseAdmin.mediaButton : '' },
			library: { type: 'image' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			var size = image.sizes && image.sizes.medium ? image.sizes.medium : image;
			box.find( 'input[type="hidden"]' ).val( image.id );
			box.find( '.itp-media__preview' ).empty().append(
				$( '<img class="itp-media__img" alt="">' ).attr( 'src', size.url )
			);
			box.attr( 'data-has-image', '1' );
		} );
		frame.open();
	} );

	$( wrap ).on( 'click', '.itp-media__remove', function () {
		var box = $( this ).closest( '.itp-media' );
		box.find( 'input[type="hidden"]' ).val( '' );
		box.find( '.itp-media__preview' ).empty();
		box.attr( 'data-has-image', '0' );
	} );

	/* ---------- Repeaters ---------- */

	var counter = 0;

	$( wrap ).on( 'click', '.itp-repeater__add', function () {
		var repeater = $( this ).closest( '.itp-repeater' );
		var template = repeater.children( 'template' )[ 0 ];
		// A unique index; the server re-indexes items on save.
		var index = 'n' + Date.now().toString( 36 ) + ( counter++ );
		var html = template.innerHTML.split( '__i__' ).join( index );
		var item = $( html );
		repeater.children( '.itp-repeater__items' ).append( item );
		if ( $.fn.wpColorPicker ) {
			item.find( '.itp-color' ).wpColorPicker();
		}
		item.find( 'input, select, textarea' ).first().trigger( 'focus' );
	} );

	$( wrap ).on( 'click', '.itp-repeater__remove', function ( event ) {
		event.preventDefault();
		var item = $( this ).closest( '.itp-repeater__item' );
		var title = item.find( '.itp-repeater__title' ).first().text();
		// eslint-disable-next-line no-alert
		if ( window.confirm( 'Remove “' + title + '”?' ) ) {
			item.remove();
		}
	} );

	$( wrap ).on( 'click', '.itp-repeater__up, .itp-repeater__down', function ( event ) {
		event.preventDefault();
		var item = $( this ).closest( '.itp-repeater__item' );
		if ( $( this ).hasClass( 'itp-repeater__up' ) ) {
			item.prev( '.itp-repeater__item' ).before( item );
		} else {
			item.next( '.itp-repeater__item' ).after( item );
		}
	} );

	// Keep each card's title in step with its title field.
	$( wrap ).on( 'input', '.itp-repeater__body input', function () {
		var repeater = $( this ).closest( '.itp-repeater' );
		var key = repeater.data( 'titleField' );
		var name = this.name || '';
		if ( ! key || name.slice( -( key.length + 2 ) ) !== '[' + key + ']' ) {
			return;
		}
		$( this ).closest( '.itp-repeater__item' ).find( '.itp-repeater__title' ).first()
			.text( this.value || repeater.data( 'itemLabel' ) );
	} );

	// Dim a day's times when it is marked closed.
	$( wrap ).on( 'change', '.itp-hours__closed input', function () {
		$( this ).closest( 'tr' ).toggleClass( 'is-closed', this.checked );
	} );
}( jQuery ) );
