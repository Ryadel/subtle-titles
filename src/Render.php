<?php
/**
 * Values and HTML of the fields of a post.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the saved value of a field into text, HTML and the markup of its template.
 */
final class Render {

	/**
	 * Saved value of a field.
	 *
	 * @param array    $field Field record.
	 * @param \WP_Post $post  Post.
	 * @return string
	 */
	public static function raw( array $field, \WP_Post $post ) {
		$value = get_post_meta( $post->ID, $field['meta_key'], true );
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Whether a post has a value for a field.
	 *
	 * @param array    $field Field record.
	 * @param \WP_Post $post  Post.
	 * @return bool
	 */
	public static function has( array $field, \WP_Post $post ) {
		return '' !== self::text( $field, $post );
	}

	/**
	 * The value as plain text, not escaped.
	 *
	 * @param array    $field Field record.
	 * @param \WP_Post $post  Post.
	 * @return string
	 */
	public static function text( array $field, \WP_Post $post ) {
		return Fields::type( $field )->text( self::raw( $field, $post ) );
	}

	/**
	 * The value as HTML, cleaned for its type, without template.
	 *
	 * @param array    $field Field record.
	 * @param \WP_Post $post  Post.
	 * @return string
	 */
	public static function value( array $field, \WP_Post $post ) {
		return Fields::type( $field )->format( self::raw( $field, $post ) );
	}

	/**
	 * CSS classes of a field in a position.
	 *
	 * @param array  $field    Field record.
	 * @param string $position Position, or '' for a manual use.
	 * @return string
	 */
	public static function classes( array $field, $position = '' ) {
		$classes = array( 'subtle-titles-field', 'subtle-titles-field--' . $field['name'], 'subtle-titles-role--' . $field['role'] );
		if ( '' !== $position ) {
			$classes[] = 'subtle-titles-pos--' . $position;
		}
		$classes[] = 'subtle-titles-style--' . $field['display']['style'];
		if ( '' !== $field['display']['classes'] ) {
			$classes[] = $field['display']['classes'];
		}
		return implode( ' ', array_map( 'sanitize_html_class', explode( ' ', implode( ' ', $classes ) ) ) );
	}

	/**
	 * Default template.
	 *
	 * @param bool $inline Whether the field goes inside an element that allows only inline content (the title of a
	 *                     classic theme, or inside a heading).
	 * @return string
	 */
	public static function default_template( $inline = false ) {
		return $inline ? '<span class="{class}">{value}</span>' : '<p class="{class}">{value}</p>';
	}

	/**
	 * The markup of a field for a post: its template, filled. '' when the post has no value.
	 *
	 * @param array    $field    Field record.
	 * @param \WP_Post $post     Post.
	 * @param string   $position Position, or '' for a manual use.
	 * @param array    $args     Optional: 'template' (overrides the one of the field), 'inline' (bool), 'before',
	 *                           'after'.
	 * @return string
	 */
	public static function html( array $field, \WP_Post $post, $position = '', array $args = array() ) {
		$text = self::text( $field, $post );
		if ( '' === $text ) {
			return '';
		}
		$template = isset( $args['template'] ) && is_string( $args['template'] ) && '' !== $args['template'] ? Template::sanitize( $args['template'] ) : $field['display']['template'];
		if ( '' === $template ) {
			$template = self::default_template( ! empty( $args['inline'] ) );
		}
		$html = Template::render(
			$template,
			array(
				'value'   => self::value( $field, $post ),
				'text'    => $text,
				'label'   => $field['label'],
				'name'    => $field['name'],
				'role'    => $field['role'],
				'class'   => self::classes( $field, $position ),
				'post_id' => $post->ID,
			)
		);
		if ( isset( $args['before'] ) || isset( $args['after'] ) ) {
			$allowed = wp_kses_allowed_html( 'post' );
			$html    = wp_kses( isset( $args['before'] ) ? (string) $args['before'] : '', $allowed ) . $html . wp_kses( isset( $args['after'] ) ? (string) $args['after'] : '', $allowed );
		}
		/**
		 * Markup of a field, before it is printed.
		 *
		 * @param string   $html     Markup.
		 * @param array    $field    Field record.
		 * @param \WP_Post $post     Post.
		 * @param string   $position Position ('' for a manual use).
		 */
		return (string) apply_filters( 'subtle_titles_field_html', $html, $field, $post, $position );
	}

	/**
	 * A field of a post, ready for a theme.
	 *
	 * @param array    $field    Field record.
	 * @param \WP_Post $post     Post.
	 * @param string   $position Position used for the classes, or ''.
	 * @return array Keys: name, role, label, type, meta_key, value, text, html, classes.
	 */
	public static function data( array $field, \WP_Post $post, $position = '' ) {
		return array(
			'name'     => $field['name'],
			'role'     => $field['role'],
			'label'    => $field['label'],
			'type'     => $field['type'],
			'meta_key' => $field['meta_key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a field property, not a query.
			'value'    => self::value( $field, $post ),
			'text'     => self::text( $field, $post ),
			'html'     => self::html( $field, $post, $position ),
			'classes'  => self::classes( $field, $position ),
		);
	}
}
