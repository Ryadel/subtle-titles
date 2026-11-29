<?php
/**
 * Template tags of the Subtitles plugin (3.0.0), for themes made for it. Loaded only when the option is on, a field
 * uses the Subtitles preset, and no other plugin defined them (see Compat::load_functions()).
 *
 * @package SubtleTitles
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, Universal.NamingConventions.NoReservedKeywordParameterNames -- the names, hooks and signatures of Subtitles, kept for compatibility.

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'get_the_subtitle' ) ) {
	/**
	 * The subtitle of a post, as Subtitles returns it.
	 *
	 * @param int|WP_Post $post Post or ID; the current post by default.
	 * @return string
	 */
	function get_the_subtitle( $post = 0 ) {
		$post  = get_post( $post );
		$field = Ryadel\SubtleTitles\Compat::subtitles_field();
		if ( ! $post || ! $field ) {
			return '';
		}
		$subtitle = Ryadel\SubtleTitles\Render::text( $field, $post );
		return (string) apply_filters( 'the_subtitle', $subtitle, $post->ID );
	}
}

if ( ! function_exists( 'the_subtitle' ) ) {
	/**
	 * Prints or returns the subtitle of the current post, as Subtitles does.
	 *
	 * @param string $before Markup before.
	 * @param string $after  Markup after.
	 * @param bool   $echo   Whether to print it.
	 * @return string|void
	 */
	function the_subtitle( $before = '', $after = '', $echo = true ) {
		$subtitle = get_the_subtitle( get_the_ID() );
		if ( '' === $subtitle ) {
			return '';
		}
		$subtitle = wp_kses_post( $before ) . esc_html( $subtitle ) . wp_kses_post( $after );
		if ( ! $echo ) {
			return $subtitle;
		}
		echo $subtitle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
}
