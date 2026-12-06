/**
 * Smart post/page link picker: dropdown selector for pages, posts, custom types.
 * Stores post ID, renders current permalink.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.hooks ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var c = wp.components;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var createHOC = wp.compose.createHigherOrderComponent;
	var apiFetch = wp.apiFetch;

	// Add link picker to blocks with href.
	wp.hooks.addFilter( 'editor.BlockEdit', 'itpulse/post-links/picker', createHOC( function ( BlockEdit ) {
		return function ( props ) {
			var attrs = props.attributes || {};
			var hasHref = attrs.url !== undefined || attrs.href !== undefined;

			if ( ! hasHref || ! props.isSelected ) {
				return el( BlockEdit, props );
			}

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Link to post or page', 'itpulse' ) },
						el( PostLinkPicker, {
							postId: attrs.itpLinkPostId,
							postType: attrs.itpLinkPostType,
							onChange: function ( postId, postType ) {
								props.setAttributes( {
									itpLinkPostId: postId,
									itpLinkPostType: postType
								} );
								// Also update the href so it displays in the editor.
								if ( postId ) {
									apiFetch( {
										path: '/itpulse/v1/posts?types=' + postType
									} ).then( function ( posts ) {
										var post = posts.find( function ( p ) { return p.id === postId; } );
										if ( post ) {
											var hrefKey = attrs.url !== undefined ? 'url' : 'href';
											var update = {};
											update[ hrefKey ] = post.url;
											props.setAttributes( update );
										}
									} );
								}
							}
						} )
					)
				)
			);
		};
	}, 'withITPulsePostLinks' ) );

	function PostLinkPicker( props ) {
		var postId = props.postId || '';
		var postType = props.postType || 'page';
		var s = useState( [] ), options = s[ 0 ], setOptions = s[ 1 ];
		var searchState = useState( '' ), searchTerm = searchState[ 0 ], setSearchTerm = searchState[ 1 ];

		useEffect( function () {
			apiFetch( {
				path: '/itpulse/v1/posts?types=' + postType + '&search=' + encodeURIComponent( searchTerm )
			} ).then( function ( data ) {
				setOptions( data || [] );
			} ).catch( function () {
				setOptions( [] );
			} );
		}, [ postType, searchTerm ] );

		var currentPost = options.find( function ( p ) { return p.id === parseInt( postId ); } );

		return el(
			Fragment,
			null,
			el( c.SelectControl, {
				label: __( 'Post type', 'itpulse' ),
				value: postType,
				options: [
					{ label: __( 'Pages', 'itpulse' ), value: 'page' },
					{ label: __( 'Posts', 'itpulse' ), value: 'post' }
				].concat(
					( window.itpulsePostLinksData && window.itpulsePostLinksData.postTypes
						? window.itpulsePostLinksData.postTypes.split( ',' ).map( function ( t ) {
							return { label: t.charAt( 0 ).toUpperCase() + t.slice( 1 ), value: t };
						} )
						: []
					)
				),
				onChange: function ( val ) {
					props.onChange( '', val );
				},
				__nextHasNoMarginBottom: true
			} ),
			el( c.TextControl, {
				type: 'text',
				placeholder: __( 'Search...', 'itpulse' ),
				value: searchTerm,
				onChange: setSearchTerm,
				__nextHasNoMarginBottom: true
			} ),
			el( 'div', { style: { maxHeight: '200px', overflowY: 'auto', border: '1px solid #ddd', borderRadius: '4px' } },
				options.length
					? options.map( function ( post ) {
						return el(
							'button',
							{
								key: post.id,
								type: 'button',
								onClick: function () { props.onChange( post.id, post.type ); },
								style: {
									display: 'block',
									width: '100%',
									padding: '8px 12px',
									border: 'none',
									backgroundColor: postId === post.id ? '#0073aa' : '#f5f5f5',
									color: postId === post.id ? '#fff' : '#000',
									textAlign: 'left',
									cursor: 'pointer',
									fontSize: '13px'
								}
							},
							post.title + ' (' + post.type + ')'
						);
					} )
					: el( 'p', { style: { padding: '12px', margin: 0 } }, __( 'No results.', 'itpulse' ) )
			),
			postId && currentPost
				? el( 'p', { style: { fontSize: '12px', color: '#666', marginTop: '8px' } },
					__( 'Links to: ', 'itpulse' ) + currentPost.title
				)
				: postId
					? el( 'p', { style: { fontSize: '12px', color: '#d63638', marginTop: '8px' } },
						__( '(Post was deleted)', 'itpulse' )
					)
					: null,
			postId
				? el( c.Button, {
					isSmall: true,
					isDestructive: true,
					onClick: function () { props.onChange( '', '' ); }
				}, __( 'Clear', 'itpulse' ) )
				: null
		);
	}
}( window.wp ) );
