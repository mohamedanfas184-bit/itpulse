/**
 * Editor side of the ITPulse blocks. Each block is previewed with
 * ServerSideRender (render.php does the real work) and gets a sidebar built
 * from the "itpulse.controls" list in its block.json.
 */
( function ( wp, config ) {
	'use strict';

	if ( ! wp || ! config ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var __ = wp.i18n.__;

	function control( spec, props ) {
		var value = props.attributes[ spec.attr ];
		var common = {
			key: spec.attr,
			label: spec.label || spec.attr,
			help: spec.help,
			__nextHasNoMarginBottom: true
		};
		function set( next ) {
			var change = {};
			change[ spec.attr ] = next;
			props.setAttributes( change );
		}

		switch ( spec.type ) {
			case 'toggle':
				return el( c.ToggleControl, Object.assign( {}, common, {
					checked: !! value,
					onChange: set
				} ) );

			case 'range':
				return el( c.RangeControl, Object.assign( {}, common, {
					value: value,
					min: spec.min,
					max: spec.max,
					step: spec.step || 1,
					onChange: set,
					__next40pxDefaultSize: true
				} ) );

			case 'select':
				var options = 'locations' === spec.options ? config.locations : ( spec.options || [] );
				var numeric = options.length && 'number' === typeof options[ 0 ].value;
				return el( c.SelectControl, Object.assign( {}, common, {
					value: value,
					options: options,
					onChange: function ( next ) {
						set( numeric ? Number( next ) : next );
					},
					__next40pxDefaultSize: true
				} ) );

			default:
				return el( c.TextControl, Object.assign( {}, common, {
					value: value || '',
					onChange: set,
					__next40pxDefaultSize: true
				} ) );
		}
	}

	config.blocks.forEach( function ( block ) {
		wp.blocks.registerBlockType( block.name, {
			edit: function ( props ) {
				var controls = block.controls.map( function ( spec ) {
					return control( spec, props );
				} );
				return el(
					Fragment,
					null,
					controls.length ? el(
						be.InspectorControls,
						null,
						el( c.PanelBody, { title: __( 'Settings', 'itpulse' ) }, controls )
					) : null,
					el(
						'div',
						be.useBlockProps(),
						el( ServerSideRender, {
							block: block.name,
							attributes: props.attributes,
							skipBlockSupportAttributes: true,
							EmptyResponsePlaceholder: function () {
								return el( c.Placeholder, {
									label: wp.blocks.getBlockType( block.name ).title,
									instructions: __( 'Nothing to show yet. Fill in the details in Appearance → ITPulse, or add content to this page.', 'itpulse' )
								} );
							}
						} )
					)
				);
			},
			save: function () {
				return null;
			}
		} );
	} );
}( window.wp, window.itpulseBlocks ) );
