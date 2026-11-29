<?php
/**
 * The Editorial Field block and the block bindings source.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the dynamic block `subtle-titles/field` and the bindings source `subtle-titles/field`.
 */
final class Blocks {

	/** Name of the block and of the bindings source. */
	const NAME = 'subtle-titles/field';

	/** Handle of the editor script of the block and of the bindings source. */
	const SCRIPT = 'subtle-titles-blocks';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers the script, the block and the bindings source.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_script(
			self::SCRIPT,
			Plugin::url( 'js/blocks.js' ),
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-core-data', 'wp-data', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
			Plugin::asset_version( 'js/blocks.js' ),
			true
		);
		wp_set_script_translations( self::SCRIPT, 'subtle-titles', dirname( SUBTLE_TITLES_FILE ) . '/languages' );
		register_block_type(
			dirname( SUBTLE_TITLES_FILE ) . '/blocks/field',
			array( 'render_callback' => array( __CLASS__, 'render' ) )
		);
		if ( function_exists( 'register_block_bindings_source' ) ) {
			register_block_bindings_source(
				self::NAME,
				array(
					'label'              => __( 'Editorial field', 'subtle-titles' ),
					'get_value_callback' => array( __CLASS__, 'binding_value' ),
					'uses_context'       => array( 'postId', 'postType' ),
				)
			);
		}
	}

	/**
	 * Renders the block.
	 *
	 * @param array     $attributes Attributes: field, format.
	 * @param string    $content    Inner content (none).
	 * @param \WP_Block $block      Block instance.
	 * @return string
	 */
	public static function render( $attributes, $content = '', $block = null ) {
		$post_id = $block instanceof \WP_Block && ! empty( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;
		$post    = Shortcode::readable_post( $post_id );
		$name    = isset( $attributes['field'] ) ? (string) $attributes['field'] : '';
		if ( ! $post || '' === $name ) {
			return '';
		}
		$output = Shortcode::output( $name, $post, isset( $attributes['format'] ) ? (string) $attributes['format'] : 'html' );
		if ( '' === $output ) {
			return '';
		}
		return sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $output );
	}

	/**
	 * Value of a block attribute bound to a field: HTML of the value for text attributes, plain text for URLs and
	 * other attributes. Null when there is nothing to show.
	 *
	 * @param array     $source_args    Arguments of the binding: 'key' (field name).
	 * @param \WP_Block $block_instance Block instance.
	 * @param string    $attribute_name Bound attribute.
	 * @return string|null
	 */
	public static function binding_value( array $source_args, $block_instance, $attribute_name ) {
		$name    = isset( $source_args['key'] ) ? (string) $source_args['key'] : '';
		$post_id = $block_instance instanceof \WP_Block && ! empty( $block_instance->context['postId'] ) ? (int) $block_instance->context['postId'] : 0;
		$post    = $post_id ? Shortcode::readable_post( $post_id ) : null;
		if ( ! $post || '' === $name ) {
			return null;
		}
		$format = in_array( $attribute_name, array( 'content', 'text', 'caption', 'citation', 'value' ), true ) ? 'value' : 'text';
		$value  = subtle_titles_get_field( $name, $post, $format );
		if ( '' === $value ) {
			return null;
		}
		return 'text' === $format ? esc_attr( $value ) : $value;
	}
}
