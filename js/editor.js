/**
 * Subtle Titles: "Editorial fields" panel of the block editor (no build step, wp.* globals).
 *
 * Each field edits its registered meta through the editor store, so it is saved with the post by the REST API.
 * The pure logic is in `logic`, exported on window.subtleTitlesEditorLogic for the tests.
 */
( function ( window ) {
	'use strict';

	var logic = {
		/** Fields that apply to a post type. */
		fieldsFor: function ( fields, postType ) {
			return ( fields || [] ).filter( function ( field ) {
				return -1 !== ( field.postTypes || [] ).indexOf( postType );
			} );
		},

		/** Meta object with one value changed; the other keys are kept. */
		withValue: function ( meta, key, value ) {
			var next = {};
			Object.keys( meta || {} ).forEach( function ( k ) {
				next[ k ] = meta[ k ];
			} );
			next[ key ] = value;
			return next;
		},

		/** A value cut to the maximum length of its field (plain text controls only). */
		limit: function ( value, max ) {
			value = String( value === undefined || value === null ? '' : value );
			return max > 0 && value.length > max ? value.slice( 0, max ) : value;
		},
	};

	window.subtleTitlesEditorLogic = logic;

	var wp = window.wp;
	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data ) {
		return;
	}

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var components = wp.components;
	var useSelect = wp.data.useSelect;
	var useEntityProp = wp.coreData.useEntityProp;
	var RichText = wp.blockEditor && wp.blockEditor.RichText;
	var DocumentPanel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	var data = window.subtleTitlesData || { fields: [] };

	function Control( props ) {
		var field = props.field;
		var value = props.value;
		var onChange = props.onChange;
		var common = {
			label: field.label,
			help: field.description || undefined,
			placeholder: field.placeholder || undefined,
			value: value,
			__nextHasNoMarginBottom: true,
		};
		if ( 'textarea' === field.control ) {
			return el( components.TextareaControl, Object.assign( {}, common, {
				rows: 3,
				onChange: function ( v ) {
					onChange( logic.limit( v, field.maxLength ) );
				},
			} ) );
		}
		if ( 'rich' === field.control && RichText ) {
			return el( components.BaseControl, { label: field.label, help: field.description || undefined, __nextHasNoMarginBottom: true },
				el( RichText, {
					tagName: 'div',
					className: 'components-textarea-control__input subtle-titles-rich',
					value: value,
					placeholder: field.placeholder || undefined,
					allowedFormats: [ 'core/bold', 'core/italic', 'core/link', 'core/code', 'core/subscript', 'core/superscript' ],
					onChange: onChange,
				} )
			);
		}
		return el( components.TextControl, Object.assign( {}, common, {
			__next40pxDefaultSize: true,
			onChange: function ( v ) {
				onChange( logic.limit( v, field.maxLength ) );
			},
		} ) );
	}

	function FieldsPanel() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );
		var entity = useEntityProp( 'postType', postType, 'meta' );
		var meta = entity[ 0 ] || {};
		var setMeta = entity[ 1 ];
		var fields = logic.fieldsFor( data.fields, postType );
		if ( ! fields.length || ! DocumentPanel ) {
			return null;
		}
		return el( DocumentPanel, { name: 'subtle-titles', title: __( 'Editorial fields', 'subtle-titles' ), className: 'subtle-titles-panel' },
			el( 'div', { style: { display: 'flex', flexDirection: 'column', gap: '16px' } },
				fields.map( function ( field ) {
					return el( Control, {
						key: field.name,
						field: field,
						value: meta[ field.metaKey ] || '',
						onChange: function ( value ) {
							setMeta( logic.withValue( meta, field.metaKey, value ) );
						},
					} );
				} )
			)
		);
	}

	wp.plugins.registerPlugin( 'subtle-titles', { render: FieldsPanel } );
}( window ) );
