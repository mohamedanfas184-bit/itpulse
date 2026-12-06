/**
 * ITPulse block editor additions.
 *
 * 1. "Visibility" panel on every block: hide on mobile / tablet / desktop.
 *    The choice is stored in the `itpHide` attribute; the classes are added
 *    when the page is rendered (inc/design.php), so saved markup never changes.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.hooks ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var c = wp.components;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var createHOC = wp.compose.createHigherOrderComponent;

	/* ---------- 1. Responsive visibility ---------- */

	wp.hooks.addFilter( 'blocks.registerBlockType', 'itpulse/visibility/attribute', function ( settings ) {
		settings.attributes = Object.assign( {}, settings.attributes, {
			itpHide: { type: 'object' }
		} );
		return settings;
	} );

	var devices = [
		[ 'mobile', __( 'Hide on phones', 'itpulse' ) ],
		[ 'tablet', __( 'Hide on tablets', 'itpulse' ) ],
		[ 'desktop', __( 'Hide on desktops', 'itpulse' ) ]
	];

	wp.hooks.addFilter( 'editor.BlockEdit', 'itpulse/visibility/panel', createHOC( function ( BlockEdit ) {
		return function ( props ) {
			if ( ! props.isSelected ) {
				return el( BlockEdit, props );
			}
			var hide = props.attributes.itpHide || {};
			var active = devices.filter( function ( d ) { return hide[ d[ 0 ] ]; } ).length;
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					null,
					el(
						c.PanelBody,
						{
							title: active ? __( 'Visibility', 'itpulse' ) + ' (' + active + ')' : __( 'Visibility', 'itpulse' ),
							initialOpen: active > 0
						},
						devices.map( function ( d ) {
							return el( c.ToggleControl, {
								key: d[ 0 ],
								label: d[ 1 ],
								checked: !! hide[ d[ 0 ] ],
								__nextHasNoMarginBottom: true,
								onChange: function ( on ) {
									var next = Object.assign( {}, hide );
									if ( on ) {
										next[ d[ 0 ] ] = true;
									} else {
										delete next[ d[ 0 ] ];
									}
									props.setAttributes( { itpHide: Object.keys( next ).length ? next : undefined } );
								}
							} );
						} ),
						el( 'p', { className: 'components-base-control__help' },
							__( 'Applies on the live site. Breakpoints are set in Appearance → ITPulse → Design.', 'itpulse' ) )
					)
				)
			);
		};
	}, 'withItpulseVisibility' ) );

	// Dim hidden blocks slightly in the editor so they are easy to spot.
	wp.hooks.addFilter( 'editor.BlockListBlock', 'itpulse/visibility/hint', createHOC( function ( BlockListBlock ) {
		return function ( props ) {
			var hide = props.attributes && props.attributes.itpHide;
			if ( ! hide || ! Object.keys( hide ).length ) {
				return el( BlockListBlock, props );
			}
			return el( BlockListBlock, Object.assign( {}, props, {
				className: ( props.className ? props.className + ' ' : '' ) + 'itp-has-visibility'
			} ) );
		};
	}, 'withItpulseVisibilityHint' ) );

	/* ---------- 2. ITPulse AI panel ---------- */

	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel || ! wp.plugins || ! wp.apiFetch ) {
		return;
	}
	var useState = wp.element.useState;
	var data = wp.data;

	function editorState() {
		var editor = data.select( 'core/editor' );
		return {
			postId: editor.getCurrentPostId(),
			title: editor.getEditedPostAttribute( 'title' ) || '',
			content: editor.getEditedPostContent()
		};
	}

	function ask( path, payload ) {
		return wp.apiFetch( { path: path, method: 'POST', data: Object.assign( editorState(), payload ) } );
	}

	// Link the first occurrence of `anchor` that is not already inside a link.
	function linkFirst( html, anchor, url ) {
		var parts = String( html ).split( /(<[^>]+>)/ );
		var inLink = false;
		for ( var i = 0; i < parts.length; i++ ) {
			var part = parts[ i ];
			if ( part.charAt( 0 ) === '<' ) {
				if ( /^<a[\s>]/i.test( part ) ) {
					inLink = true;
				} else if ( /^<\/a>/i.test( part ) ) {
					inLink = false;
				}
				continue;
			}
			var at = inLink ? -1 : part.toLowerCase().indexOf( anchor.toLowerCase() );
			if ( at >= 0 ) {
				parts[ i ] = part.slice( 0, at ) + '<a href="' + encodeURI( url ) + '">' + part.substr( at, anchor.length ) + '</a>' + part.slice( at + anchor.length );
				return parts.join( '' );
			}
		}
		return null;
	}

	function applyLink( suggestion ) {
		var be = data.select( 'core/block-editor' );
		var ids = be.getClientIdsWithDescendants();
		for ( var i = 0; i < ids.length; i++ ) {
			var block = be.getBlock( ids[ i ] );
			if ( ! block || [ 'core/paragraph', 'core/list-item', 'core/quote' ].indexOf( block.name ) < 0 || ! block.attributes.content ) {
				continue;
			}
			var next = linkFirst( block.attributes.content, suggestion.anchor, suggestion.url );
			if ( next ) {
				data.dispatch( 'core/block-editor' ).updateBlockAttributes( ids[ i ], { content: next } );
				return true;
			}
		}
		return false;
	}

	function AIPanel() {
		var s = useState( '' ), prompt = s[ 0 ], setPrompt = s[ 1 ];
		var b = useState( '' ), busy = b[ 0 ], setBusy = b[ 1 ];
		var m = useState( null ), message = m[ 0 ], setMessage = m[ 1 ];
		var l = useState( null ), links = l[ 0 ], setLinks = l[ 1 ];

		if ( ! window.itpulseAI || ! window.itpulseAI.enabled ) {
			return el( Panel, { name: 'itpulse-ai', title: __( 'ITPulse AI', 'itpulse' ) },
				el( 'p', null, __( 'Add a Claude API key in Appearance → ITPulse → AI to write and improve content here.', 'itpulse' ) ) );
		}

		function run( label, promise, onDone ) {
			setBusy( label );
			setMessage( null );
			promise.then( onDone ).catch( function ( error ) {
				setMessage( { status: 'error', text: ( error && error.message ) || __( 'Something went wrong.', 'itpulse' ) } );
			} ).finally( function () {
				setBusy( '' );
			} );
		}

		function write() {
			run( 'write', ask( '/itpulse/v1/ai/write', { mode: 'draft', prompt: prompt } ), function ( response ) {
				var be = data.select( 'core/block-editor' );
				var selected = be.getSelectedBlockClientId();
				var blocks = wp.blocks.rawHandler( { HTML: response.result } );
				data.dispatch( 'core/block-editor' ).insertBlocks(
					blocks,
					selected ? be.getBlockIndex( selected ) + 1 : undefined,
					selected ? be.getBlockRootClientId( selected ) : undefined
				);
				setMessage( { status: 'success', text: __( 'Inserted. Review it before publishing.', 'itpulse' ) } );
			} );
		}

		function improve() {
			var be = data.select( 'core/block-editor' );
			var id = be.getSelectedBlockClientId();
			var html = id ? wp.blocks.getBlockContent( be.getBlock( id ) ) : '';
			if ( ! html ) {
				setMessage( { status: 'warning', text: __( 'Select a paragraph, heading or list first.', 'itpulse' ) } );
				return;
			}
			run( 'improve', ask( '/itpulse/v1/ai/write', { mode: 'improve', prompt: html } ), function ( response ) {
				data.dispatch( 'core/block-editor' ).replaceBlocks( id, wp.blocks.rawHandler( { HTML: response.result } ) );
				setMessage( { status: 'success', text: __( 'Rewritten. Undo (Ctrl+Z) brings back the original.', 'itpulse' ) } );
			} );
		}

		function meta() {
			run( 'meta', ask( '/itpulse/v1/ai/write', { mode: 'meta', prompt: '' } ), function ( response ) {
				var field = document.getElementById( 'itpulse-description' );
				if ( field ) {
					field.value = response.result;
					setMessage( { status: 'success', text: __( 'Placed in the SEO box below the content. It is saved with the page.', 'itpulse' ) } );
				} else {
					setMessage( { status: 'info', text: response.result } );
				}
			} );
		}

		function suggest() {
			run( 'links', ask( '/itpulse/v1/ai/links', {} ), function ( response ) {
				setLinks( response.suggestions || [] );
			} );
		}

		return el(
			Panel,
			{ name: 'itpulse-ai', title: __( 'ITPulse AI', 'itpulse' ), className: 'itp-ai-panel' },
			message ? el( c.Notice, { status: message.status, isDismissible: true, onRemove: function () { setMessage( null ); } }, message.text ) : null,
			el( c.TextareaControl, {
				label: __( 'What should I write?', 'itpulse' ),
				help: __( 'Inserted after the selected block.', 'itpulse' ),
				value: prompt,
				rows: 3,
				onChange: setPrompt,
				__nextHasNoMarginBottom: true
			} ),
			el( c.Button, { variant: 'primary', isBusy: 'write' === busy, disabled: !! busy || ! prompt.trim(), onClick: write }, __( 'Write', 'itpulse' ) ),
			el( 'hr' ),
			el( c.Button, { variant: 'secondary', isBusy: 'improve' === busy, disabled: !! busy, onClick: improve }, __( 'Improve selected block', 'itpulse' ) ),
			el( 'div', { style: { height: '8px' } } ),
			el( c.Button, { variant: 'secondary', isBusy: 'meta' === busy, disabled: !! busy, onClick: meta }, __( 'Suggest meta description', 'itpulse' ) ),
			el( 'div', { style: { height: '8px' } } ),
			el( c.Button, { variant: 'secondary', isBusy: 'links' === busy, disabled: !! busy, onClick: suggest }, __( 'Suggest internal links', 'itpulse' ) ),
			links ? el(
				'ul',
				{ className: 'itp-ai-links' },
				links.length ? links.map( function ( item, index ) {
					return el( 'li', { key: index },
						el( 'strong', null, '“' + item.anchor + '”' ), ' → ', item.title,
						el( 'br' ),
						el( 'small', null, item.reason ),
						el( 'br' ),
						el( c.Button, {
							variant: 'link',
							onClick: function () {
								var done = applyLink( item );
								setLinks( links.filter( function ( other ) { return other !== item; } ) );
								setMessage( done
									? { status: 'success', text: __( 'Link added.', 'itpulse' ) }
									: { status: 'warning', text: __( 'That phrase was not found in an editable paragraph.', 'itpulse' ) } );
							}
						}, __( 'Add link', 'itpulse' ) )
					);
				} ) : el( 'li', null, __( 'No good matches found.', 'itpulse' ) )
			) : null
		);
	}

	wp.plugins.registerPlugin( 'itpulse-ai', { render: AIPanel, icon: 'superhero-alt' } );
}( window.wp ) );
