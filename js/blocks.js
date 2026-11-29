/**
 * Subtle Titles: the Editorial Field block and the "subtle-titles/field" block bindings source (no build step,
 * wp.* globals). The fields come from window.subtleTitlesData. The pure logic is in `logic`, exported on
 * window.subtleTitlesBlocksLogic for the tests.
 */
( function ( window ) {
	'use strict';

	var logic = {
		/** A field by name. */
		field: function ( fields, name ) {
			return ( fields || [] ).filter( function ( f ) {
				return f.name === name;
			} )[ 0 ] || null;
		},

		/** Values of bound attributes, from the meta of the post: { attribute: value }. */
		values: function ( fields, meta, bindings ) {
			var result = {};
			Object.keys( bindings || {} ).forEach( function ( attribute ) {
				var args = bindings[ attribute ].args || {};
				var field = logic.field( fields, args.key );
				result[ attribute ] = field ? ( meta && meta[ field.metaKey ] ) || '' : '';
			} );
			return result;
		},

		/** Meta changes for new values of bound attributes: { metaKey: value }. */
		metaChanges: function ( fields, bindings ) {
			var changes = {};
			Object.keys( bindings || {} ).forEach( function ( attribute ) {
				var binding = bindings[ attribute ];
				var field = logic.field( fields, ( binding.args || {} ).key );
				if ( field ) {
					changes[ field.metaKey ] = undefined === binding.newValue ? '' : String( binding.newValue );
				}
			} );
			return changes;
		},

		/** Options of the field selector. */
		options: function ( fields, placeholder ) {
			return [ { label: placeholder, value: '' } ].concat( ( fields || [] ).map( function ( f ) {
				return { label: f.label + ' (' + f.name + ')', value: f.name };
			} ) );
		},
	};

	window.subtleTitlesBlocksLogic = logic;

	var wp = window.wp;
	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var data = window.subtleTitlesData || { fields: [] };

	// ---- Block.
	var blockEditor = wp.blockEditor;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'subtle-titles/field', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var blockProps = blockEditor.useBlockProps();
			var inspector = el( blockEditor.InspectorControls, {},
				el( components.PanelBody, { title: __( 'Field', 'subtle-titles' ) },
					el( components.SelectControl, {
						label: __( 'Field', 'subtle-titles' ),
						value: attributes.field,
						options: logic.options( data.fields, __( 'Choose a field', 'subtle-titles' ) ),
						onChange: function ( value ) {
							props.setAttributes( { field: value } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el( components.SelectControl, {
						label: __( 'Format', 'subtle-titles' ),
						value: attributes.format,
						options: [
							{ label: __( 'With the template of the field', 'subtle-titles' ), value: 'html' },
							{ label: __( 'Value only', 'subtle-titles' ), value: 'value' },
							{ label: __( 'Plain text', 'subtle-titles' ), value: 'text' },
						],
						onChange: function ( value ) {
							props.setAttributes( { format: value } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} )
				)
			);
			var field = logic.field( data.fields, attributes.field );
			var preview = ! field
				? el( 'p', {}, __( 'Choose the field to show in the block settings.', 'subtle-titles' ) )
				: el( ServerSideRender, {
					block: 'subtle-titles/field',
					attributes: attributes,
					urlQueryArgs: props.context && props.context.postId ? { post_id: props.context.postId } : {},
					EmptyResponsePlaceholder: function () {
						return el( 'p', { className: 'subtle-titles-empty' }, field.label + ' — ' + __( 'no value in this post', 'subtle-titles' ) );
					},
				} );
			return el( 'div', blockProps, inspector, preview );
		},
		save: function () {
			return null;
		},
	} );

	// ---- Block bindings source, editable from the bound block.
	if ( ! wp.blocks.registerBlockBindingsSource ) {
		return;
	}
	function metaOf( select, context ) {
		var editor = select( 'core/editor' );
		if ( editor && context.postId && editor.getCurrentPostId && editor.getCurrentPostId() === context.postId ) {
			return editor.getEditedPostAttribute( 'meta' ) || {};
		}
		var record = context.postType && context.postId ? select( 'core' ).getEditedEntityRecord( 'postType', context.postType, context.postId ) : null;
		return ( record && record.meta ) || {};
	}
	wp.blocks.registerBlockBindingsSource( {
		name: 'subtle-titles/field',
		label: __( 'Editorial field', 'subtle-titles' ),
		usesContext: [ 'postId', 'postType' ],
		getValues: function ( args ) {
			return logic.values( data.fields, metaOf( args.select, args.context || {} ), args.bindings );
		},
		setValues: function ( args ) {
			var context = args.context || {};
			if ( ! context.postId || ! context.postType ) {
				return;
			}
			var meta = metaOf( args.select, context );
			var changes = logic.metaChanges( data.fields, args.bindings );
			args.dispatch( 'core' ).editEntityRecord( 'postType', context.postType, context.postId, { meta: Object.assign( {}, meta, changes ) } );
		},
		canUserEditValue: function ( args ) {
			var context = args.context || {};
			var field = logic.field( data.fields, ( args.args || {} ).key );
			if ( ! field || ! context.postId || ! context.postType || -1 === field.postTypes.indexOf( context.postType ) ) {
				return false;
			}
			return !! args.select( 'core' ).canUser( 'update', { kind: 'postType', name: context.postType, id: context.postId } );
		},
		getFieldsList: function ( args ) {
			var context = ( args && args.context ) || {};
			return ( data.fields || [] ).filter( function ( f ) {
				return ! context.postType || -1 !== f.postTypes.indexOf( context.postType );
			} ).map( function ( f ) {
				return { label: f.label, type: 'string', args: { key: f.name } };
			} );
		},
	} );
}( window ) );
