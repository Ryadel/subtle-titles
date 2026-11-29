<?php
/**
 * Type "paragraph": plain text on more lines.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Types;

defined( 'ABSPATH' ) || exit;

/**
 * Plain text that keeps its line breaks.
 */
class Paragraph implements Field_Type {

	/**
	 * {@inheritDoc}
	 *
	 * @param mixed $value      Raw value.
	 * @param int   $max_length Maximum length.
	 * @return string
	 */
	public function sanitize( $value, $max_length ) {
		$value = is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
		return trim( mb_substr( str_replace( array( "\r\n", "\r" ), "\n", $value ), 0, $max_length ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $value Saved value.
	 * @return string
	 */
	public function format( $value ) {
		// <br> without a newline: the value may go inside a title.
		return str_replace( "\n", '<br>', esc_html( $this->text( $value ) ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $value Saved value.
	 * @return string
	 */
	public function text( $value ) {
		return trim( wp_strip_all_tags( (string) $value ) );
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
		return 'textarea';
	}
}
