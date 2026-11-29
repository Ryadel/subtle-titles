<?php
/**
 * HTML templates of the fields.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Cleans, checks and fills the templates. Placeholders: {value}, {text}, {label}, {name}, {role}, {class}, {post_id}.
 */
final class Template {

	/** Placeholders that hold text and may go only in the content of elements. */
	const CONTENT_ONLY = array( 'value', 'label', 'text' );

	/**
	 * Tags and attributes allowed in a template.
	 *
	 * @return array For wp_kses().
	 */
	public static function allowed_html() {
		$attributes = array(
			'class'            => true,
			'id'               => true,
			'lang'             => true,
			'dir'              => true,
			'role'             => true,
			'aria-label'       => true,
			'aria-labelledby'  => true,
			'aria-describedby' => true,
			'aria-hidden'      => true,
			'data-*'           => true,
		);
		$tags       = array( 'div', 'p', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'small', 'strong', 'em', 'b', 'i', 'mark', 'aside', 'section', 'header', 'footer', 'figure', 'figcaption', 'blockquote', 'cite', 'ul', 'ol', 'li', 'br', 'hr', 'abbr', 'time' );
		return array_fill_keys( $tags, $attributes );
	}

	/**
	 * A template cleaned for saving.
	 *
	 * @param string $template Raw template.
	 * @return string
	 */
	public static function sanitize( $template ) {
		return trim( wp_kses( (string) $template, self::allowed_html() ) );
	}

	/**
	 * Why a template cannot be saved, or ''.
	 *
	 * @param string $template Raw template.
	 * @return string
	 */
	public static function problem( $template ) {
		if ( preg_match( '/<[^>]*\{(?:' . implode( '|', self::CONTENT_ONLY ) . ')\}[^>]*>/', $template ) ) {
			return __( 'The placeholders {value}, {text} and {label} can go only between tags, not inside an attribute.', 'subtle-titles' );
		}
		if ( false === strpos( $template, '{value}' ) && false === strpos( $template, '{text}' ) ) {
			return __( 'The template must contain {value} or {text}.', 'subtle-titles' );
		}
		return '';
	}

	/**
	 * Whether cleaning a template removes something from it.
	 *
	 * @param string $template Raw template.
	 * @return bool
	 */
	public static function loses_markup( $template ) {
		$squash = static function ( $html ) {
			return preg_replace( '/\s+/', ' ', trim( str_replace( array( '"', "'" ), '', $html ) ) );
		};
		return $squash( self::sanitize( $template ) ) !== $squash( $template );
	}

	/**
	 * Fills a template.
	 *
	 * @param string $template Clean template.
	 * @param array  $vars     Keys: value (HTML), text (plain), label (plain), name, role, class, post_id.
	 * @return string
	 */
	public static function render( $template, array $vars ) {
		$text  = isset( $vars['text'] ) ? (string) $vars['text'] : '';
		$label = isset( $vars['label'] ) ? (string) $vars['label'] : '';
		// Inside tags, the text placeholders become escaped attribute text: a template written by code is not
		// checked by problem(). Braces are encoded, so the second pass cannot see placeholders in the values.
		$attr     = static function ( $value ) {
			return str_replace( array( '{', '}' ), array( '&#123;', '&#125;' ), esc_attr( $value ) );
		};
		$template = preg_replace_callback(
			'/<[^>]*>/',
			static function ( $tag ) use ( $text, $label, $attr ) {
				return strtr(
					$tag[0],
					array(
						'{value}' => $attr( $text ),
						'{text}'  => $attr( $text ),
						'{label}' => $attr( $label ),
					)
				);
			},
			$template
		);
		return strtr(
			$template,
			array(
				'{value}'   => isset( $vars['value'] ) ? (string) $vars['value'] : '',
				'{text}'    => esc_html( $text ),
				'{label}'   => esc_html( $label ),
				'{name}'    => esc_attr( isset( $vars['name'] ) ? $vars['name'] : '' ),
				'{role}'    => esc_attr( isset( $vars['role'] ) ? $vars['role'] : '' ),
				'{class}'   => esc_attr( isset( $vars['class'] ) ? $vars['class'] : '' ),
				'{post_id}' => (string) ( isset( $vars['post_id'] ) ? (int) $vars['post_id'] : 0 ),
			)
		);
	}
}
