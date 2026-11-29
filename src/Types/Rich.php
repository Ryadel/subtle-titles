<?php
/**
 * Type "rich": text with a short list of inline formats.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Types;

defined( 'ABSPATH' ) || exit;

/**
 * Text with bold, italic, code, links and a few other inline tags.
 */
class Rich implements Field_Type {

	/**
	 * Tags and attributes allowed in the values.
	 *
	 * @return array For wp_kses().
	 */
	public static function allowed_html() {
		return array(
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'code'   => array(),
			'br'     => array(),
			'sub'    => array(),
			'sup'    => array(),
			'abbr'   => array( 'title' => true ),
			'a'      => array(
				'href'  => true,
				'title' => true,
				'rel'   => true,
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * When the text is longer than the maximum length, it is cut and the formats are dropped.
	 *
	 * @param mixed $value      Raw value.
	 * @param int   $max_length Maximum length.
	 * @return string
	 */
	public function sanitize( $value, $max_length ) {
		$value = is_scalar( $value ) ? trim( wp_kses( (string) $value, self::allowed_html() ) ) : '';
		$text  = $this->text( $value );
		if ( mb_strlen( $text ) > $max_length ) {
			return esc_html( mb_substr( $text, 0, $max_length ) );
		}
		return '' === $text ? '' : $value;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $value Saved value.
	 * @return string
	 */
	public function format( $value ) {
		return wp_kses( (string) $value, self::allowed_html() );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $value Saved value.
	 * @return string
	 */
	public function text( $value ) {
		return trim( html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return int
	 */
	public function default_max_length() {
		return 1000;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function control() {
		return 'rich';
	}
}
