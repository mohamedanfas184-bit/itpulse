/**
 * ITPulse front end. Small, dependency-free, loaded deferred.
 *
 * - Highlights today in opening-hours tables
 * - Click-to-load maps and lightweight YouTube/Vimeo players
 * - Slider and reveal-on-scroll block styles
 * - Back-to-top button
 * - Cookie consent (Google Consent Mode v2)
 * - Runs scripts delayed until the first interaction
 * - Click tracking for phone, email and directions links
 */
( function () {
	'use strict';

	var config = window.itpulseFront || {};
	var doc = document;
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function each( selector, fn, root ) {
		Array.prototype.forEach.call( ( root || doc ).querySelectorAll( selector ), fn );
	}

	/* ---------- Opening hours: today ---------- */

	var today = [ 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ][ new Date().getDay() ];
	each( '.itp-hours-table tr[data-days]', function ( row ) {
		if ( ( ' ' + row.getAttribute( 'data-days' ) + ' ' ).indexOf( ' ' + today + ' ' ) >= 0 ) {
			row.classList.add( 'is-today' );
		}
	} );

	/* ---------- Click-to-load maps and videos ---------- */

	doc.addEventListener( 'click', function ( event ) {
		var mapButton = event.target.closest( '.itp-map__load' );
		if ( mapButton ) {
			var template = mapButton.parentNode.querySelector( '.itp-map__template' );
			if ( template ) {
				mapButton.replaceWith( template.content.cloneNode( true ) );
			}
			return;
		}

		var play = event.target.closest( '.itp-lite-embed__play' );
		if ( play ) {
			var frame = doc.createElement( 'iframe' );
			frame.src = play.getAttribute( 'data-src' );
			frame.title = play.getAttribute( 'data-title' ) || '';
			frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
			frame.allowFullscreen = true;
			frame.className = 'itp-lite-embed__frame';
			play.replaceWith( frame );
			frame.focus();
		}
	} );

	/* ---------- Slider style ---------- */

	each( '.is-style-itp-slider', function ( slider ) {
		// Galleries put figures directly inside; groups may wrap them in a layout div.
		var track = slider;
		if ( slider.children.length === 1 && slider.children[ 0 ].children.length > 1 ) {
			track = slider.children[ 0 ];
		}
		track.classList.add( 'itp-slider__track' );
		track.setAttribute( 'tabindex', '0' );

		var nav = doc.createElement( 'div' );
		nav.className = 'itp-slider__nav';
		[ [ 'prev', '‹', config.i18n ? config.i18n.prev : 'Previous' ], [ 'next', '›', config.i18n ? config.i18n.next : 'Next' ] ].forEach( function ( spec ) {
			var button = doc.createElement( 'button' );
			button.type = 'button';
			button.className = 'itp-slider__btn itp-slider__btn--' + spec[ 0 ];
			button.setAttribute( 'aria-label', spec[ 2 ] );
			button.textContent = spec[ 1 ];
			button.addEventListener( 'click', function () {
				var step = track.clientWidth * 0.9 * ( 'next' === spec[ 0 ] ? 1 : -1 );
				track.scrollBy( { left: step, behavior: reduceMotion ? 'auto' : 'smooth' } );
			} );
			nav.appendChild( button );
		} );
		// After the slider, so the buttons never scroll away with the slides.
		slider.parentNode.insertBefore( nav, slider.nextSibling );
	} );

	/* ---------- Reveal on scroll ---------- */

	var reveal = doc.querySelectorAll( '.is-style-itp-reveal' );
	if ( reveal.length && 'IntersectionObserver' in window && ! reduceMotion ) {
		doc.documentElement.classList.add( 'itp-reveal-ready' );
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-revealed' );
					observer.unobserve( entry.target );
				}
			} );
		}, { rootMargin: '0px 0px -10% 0px' } );
		Array.prototype.forEach.call( reveal, function ( node ) {
			observer.observe( node );
		} );
	}

	/* ---------- Back to top ---------- */

	var toTop = doc.querySelector( '.itp-to-top' );
	if ( toTop ) {
		var ticking = false;
		window.addEventListener( 'scroll', function () {
			if ( ticking ) {
				return;
			}
			ticking = true;
			window.requestAnimationFrame( function () {
				toTop.hidden = window.scrollY < 600;
				ticking = false;
			} );
		}, { passive: true } );
		toTop.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			window.scrollTo( { top: 0, behavior: reduceMotion ? 'auto' : 'smooth' } );
			var target = doc.querySelector( 'main, .wp-site-blocks' );
			if ( target ) {
				target.setAttribute( 'tabindex', '-1' );
				target.focus( { preventScroll: true } );
			}
		} );
	}

	/* ---------- Cookie consent ---------- */

	var banner = doc.getElementById( 'itp-consent' );
	function readConsent() {
		var match = doc.cookie.match( /(?:^|; )itp_consent=(granted|denied)/ );
		return match ? match[ 1 ] : '';
	}
	function applyConsent( value ) {
		doc.cookie = 'itp_consent=' + value + '; max-age=' + ( 180 * 86400 ) + '; path=/; SameSite=Lax' + ( 'https:' === location.protocol ? '; Secure' : '' );
		if ( 'function' === typeof window.gtag ) {
			var state = 'granted' === value ? 'granted' : 'denied';
			window.gtag( 'consent', 'update', {
				ad_storage: state,
				ad_user_data: state,
				ad_personalization: state,
				analytics_storage: state
			} );
		}
		if ( banner ) {
			banner.hidden = true;
		}
	}
	if ( banner ) {
		if ( ! readConsent() ) {
			banner.hidden = false;
		}
		banner.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '[data-consent]' );
			if ( button ) {
				applyConsent( button.getAttribute( 'data-consent' ) );
			}
		} );
		doc.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '.itp-consent-open' ) ) {
				event.preventDefault();
				banner.hidden = false;
				var first = banner.querySelector( 'button' );
				if ( first ) {
					first.focus();
				}
			}
		} );
	}

	/* ---------- Delayed scripts ---------- */

	function runDelayed() {
		var queue = Array.prototype.slice.call( doc.querySelectorAll( 'script[type="itp/delay"]' ) );
		( function next() {
			var old = queue.shift();
			if ( ! old ) {
				return;
			}
			var script = doc.createElement( 'script' );
			Array.prototype.forEach.call( old.attributes, function ( attr ) {
				if ( [ 'type', 'data-itp-src', 'data-itp-module' ].indexOf( attr.name ) < 0 ) {
					script.setAttribute( attr.name, attr.value );
				}
			} );
			if ( old.hasAttribute( 'data-itp-module' ) ) {
				script.type = 'module';
			}
			var src = old.getAttribute( 'data-itp-src' );
			if ( src ) {
				// Keep order: wait for each external script before the next.
				script.async = false;
				script.onload = script.onerror = next;
				script.src = src;
				old.replaceWith( script );
			} else {
				script.text = old.text;
				old.replaceWith( script );
				next();
			}
		}() );
	}
	if ( doc.querySelector( 'script[type="itp/delay"]' ) ) {
		var events = [ 'pointerdown', 'keydown', 'scroll', 'touchstart', 'mousemove', 'wheel' ];
		var start = function () {
			events.forEach( function ( name ) {
				window.removeEventListener( name, start, { passive: true } );
			} );
			runDelayed();
		};
		events.forEach( function ( name ) {
			window.addEventListener( name, start, { passive: true, once: true } );
		} );
	}

	/* ---------- Click tracking ---------- */

	if ( config.trackClicks ) {
		doc.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( 'a[href]' );
			if ( ! link || 'function' !== typeof window.gtag ) {
				return;
			}
			var href = link.getAttribute( 'href' );
			var name = '';
			if ( /^tel:/i.test( href ) ) {
				name = 'phone_click';
			} else if ( /^mailto:/i.test( href ) ) {
				name = 'email_click';
			} else if ( /google\.[a-z.]+\/maps|maps\.google\.|maps\.app\.goo\.gl/i.test( href ) ) {
				name = 'directions_click';
			}
			if ( name ) {
				window.gtag( 'event', name, { link_url: href, link_text: ( link.textContent || '' ).trim().slice( 0, 100 ) } );
			}
		} );
	}
}() );
