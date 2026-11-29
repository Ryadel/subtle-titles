<?php
/**
 * Template tags: the public API for themes and templates.
 *
 * @package SubtleTitles
 */

defined( 'ABSPATH' ) || exit;

use Ryadel\SubtleTitles\Display;
use Ryadel\SubtleTitles\Fields;
use Ryadel\SubtleTitles\Render;

/**
 * Fields of a post that have a value, ready for a theme.
 *
 * @param array $args Optional: 'post' (post or ID, the current one by default), 'role', 'name', 'position' (only the
 *                    fields printed automatically in that position).
 * @return array[] Each: name, role, label, type, meta_key, value (HTML), text (plain, not escaped), html (template
 *                 applied), classes.
 */
function subtle_titles_get_fields( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'post'     => null,
			'role'     => '',
			'name'     => '',
			'position' => '',
		)
	);
	$post = get_post( $args['post'] );
	if ( ! $post ) {
		return array();
	}
	$result = array();
	foreach ( Fields::enabled( $post->post_type ) as $field ) {
		if ( ( '' !== $args['role'] && $field['role'] !== $args['role'] )
			|| ( '' !== $args['name'] && $field['name'] !== $args['name'] )
			|| ( '' !== $args['position'] && ! in_array( $args['position'], array( $field['display']['single'], $field['display']['list'] ), true ) )
			|| ! Render::has( $field, $post ) ) {
			continue;
		}
		$result[] = Render::data( $field, $post, (string) $args['position'] );
	}
	return $result;
}

/**
 * A field of a post.
 *
 * @param string           $name   Field name.
 * @param int|WP_Post|null $post   Post or ID; the current one by default.
 * @param string           $format 'html' (template applied), 'value' (HTML of the value), 'text' (plain, not
 *                                 escaped) or 'raw' (as saved).
 * @return string '' when the field does not exist, is disabled, does not apply to the post or has no value.
 */
function subtle_titles_get_field( $name, $post = null, $format = 'html' ) {
	$field = Fields::get( (string) $name );
	$post  = get_post( $post );
	if ( ! $field || ! $field['enabled'] || ! $post || ! in_array( $post->post_type, $field['post_types'], true ) ) {
		return '';
	}
	switch ( $format ) {
		case 'raw':
			return Render::raw( $field, $post );
		case 'text':
			return Render::text( $field, $post );
		case 'value':
			return Render::value( $field, $post );
		default:
			Display::need_style( $field );
			return Render::html( $field, $post );
	}
}

/**
 * Prints a field of the current post with its template.
 *
 * @param string $name Field name.
 * @param array  $args Optional: 'post', 'template' (instead of the one of the field), 'before', 'after'.
 * @return void
 */
function subtle_titles_the_field( $name, $args = array() ) {
	$field = Fields::get( (string) $name );
	$post  = get_post( isset( $args['post'] ) ? $args['post'] : null );
	if ( ! $field || ! $field['enabled'] || ! $post || ! in_array( $post->post_type, $field['post_types'], true ) ) {
		return;
	}
	Display::need_style( $field );
	echo Render::html( $field, $post, '', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template is cleaned on save and the values are escaped by their type.
}

/**
 * Whether a post has a value for a field.
 *
 * @param string           $name Field name.
 * @param int|WP_Post|null $post Post or ID; the current one by default.
 * @return bool
 */
function subtle_titles_has_field( $name, $post = null ) {
	return '' !== subtle_titles_get_field( $name, $post, 'text' );
}
