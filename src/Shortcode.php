<?php
/**
 * The [subtle_titles_field] shortcode.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Prints a field of the current post, or of a readable post.
 */
final class Shortcode {

	/** Shortcode tag. */
	const TAG = 'subtle_titles_field';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers the shortcode.
	 *
	 * @return void
	 */
	public static function register() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Renders the shortcode.
	 *
	 * @param array|string $atts Attributes: name, format (html, value, text), post.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'name'   => '',
				'format' => 'html',
				'post'   => 0,
			),
			$atts,
			self::TAG
		);
		$post = self::readable_post( (int) $atts['post'] );
		if ( ! $post ) {
			return '';
		}
		return self::output( (string) $atts['name'], $post, (string) $atts['format'] );
	}

	/**
	 * A field of a post in a format, escaped.
	 *
	 * @param string   $name   Field name.
	 * @param \WP_Post $post   Post.
	 * @param string   $format 'html', 'value' or 'text'.
	 * @return string
	 */
	public static function output( $name, \WP_Post $post, $format ) {
		$format = in_array( $format, array( 'html', 'value', 'text' ), true ) ? $format : 'html';
		$value  = subtle_titles_get_field( $name, $post, $format );
		return 'text' === $format ? esc_html( $value ) : $value;
	}

	/**
	 * The post to read: the current one when $post_id is 0, else that post if the visitor can read it.
	 *
	 * @param int $post_id Post ID, or 0.
	 * @return \WP_Post|null
	 */
	public static function readable_post( $post_id ) {
		if ( ! $post_id ) {
			$post = get_post();
			return $post ? $post : null;
		}
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}
		if ( 'publish' === get_post_status( $post ) && ! post_password_required( $post ) && is_post_type_viewable( $post->post_type ) ) {
			return $post;
		}
		return current_user_can( 'read_post', $post->ID ) ? $post : null;
	}
}
