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

		/** The selection from start to end wrapped in two tags; returns the value and the new selection (the text). */
		wrap: function ( value, start, end, open, close ) {
			value = String( value || '' );
			start = Math.max( 0, Math.min( start, value.length ) );
			end = Math.max( start, Math.min( end, value.length ) );
			return {
				value: value.slice( 0, start ) + open + value.slice( start, end ) + close + value.slice( end ),
				start: start + open.length,
				end: end + open.length,
			};
		},

		/** Opening tag of a link; '' for an empty or unsafe address. */
		linkTag: function ( url ) {
			url = String( url || '' ).trim();
			if ( ! url || /^\s*(javascript|data|vbscript):/i.test( url ) ) {
				return '';
			}
			return '<a href="' + url.replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ) + '">';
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
		if ( 'rich' === field.control ) {
			return el( RichControl, props );
		}
		return el( components.TextControl, Object.assign( {}, common, {
			__next40pxDefaultSize: true,
			onChange: function ( v ) {
				onChange( logic.limit( v, field.maxLength ) );
			},
		} ) );
	}

	/**
	 * Formatted text. The RichText of the block editor enables its formats only inside a selected block, so here the
	 * HTML is edited in a textarea, with buttons and shortcuts that wrap the selection in the allowed tags. The server
	 * filters the value again when it is saved.
	 */
	function RichControl( props ) {
		var field = props.field;
		var ref = wp.element.useRef( null );
		var id = 'subtle-titles-field-' + field.name;
		var apply = function ( open, close ) {
			var node = ref.current;
			var start = node ? node.selectionStart : props.value.length;
			var end = node ? node.selectionEnd : props.value.length;
			var next = logic.wrap( props.value, start, end, open, close );
			props.onChange( next.value );
			window.requestAnimationFrame( function () {
				if ( node ) {
					node.focus();
					node.setSelectionRange( next.start, next.end );
				}
			} );
		};
		var link = function () {
			var tag = logic.linkTag( window.prompt( __( 'Link address', 'subtle-titles' ), 'https://' ) );
			if ( tag ) {
				apply( tag, '</a>' );
			}
		};
		var button = function ( label, text, onClick, style ) {
			return el( components.Button, { key: text, size: 'small', variant: 'secondary', label: label, showTooltip: true, onClick: onClick, style: style }, text );
		};
		return el( components.BaseControl, { id: id, label: field.label, help: field.description || undefined, __nextHasNoMarginBottom: true },
			el( 'div', { className: 'subtle-titles-rich-toolbar', style: { display: 'flex', gap: '4px', marginBottom: '4px' } },
				button( __( 'Bold', 'subtle-titles' ), 'B', function () {
					apply( '<strong>', '</strong>' );
				}, { fontWeight: 700 } ),
				button( __( 'Italic', 'subtle-titles' ), 'I', function () {
					apply( '<em>', '</em>' );
				}, { fontStyle: 'italic' } ),
				button( __( 'Code', 'subtle-titles' ), '</>', function () {
					apply( '<code>', '</code>' );
				} ),
				button( __( 'Link', 'subtle-titles' ), __( 'Link', 'subtle-titles' ), link )
			),
			el( 'textarea', {
				id: id,
				ref: ref,
				className: 'components-textarea-control__input subtle-titles-rich',
				rows: 3,
				value: props.value,
				placeholder: field.placeholder || undefined,
				style: { width: '100%', fontFamily: 'inherit' },
				onChange: function ( event ) {
					props.onChange( event.target.value );
				},
				onKeyDown: function ( event ) {
					var key = ( event.ctrlKey || event.metaKey ) && ! event.altKey && event.key ? event.key.toLowerCase() : '';
					if ( 'b' === key || 'i' === key ) {
						event.preventDefault();
						event.stopPropagation();
						apply( 'b' === key ? '<strong>' : '<em>', 'b' === key ? '</strong>' : '</em>' );
					}
				},
			} )
		);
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
