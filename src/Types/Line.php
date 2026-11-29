<?php
/**
 * Type "line": one line of text.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Types;

defined( 'ABSPATH' ) || exit;

/**
 * One line of plain text.
 */
class Line implements Field_Type {

	/**
	 * {@inheritDoc}
	 *
	 * @param mixed $value      Raw value.
	 * @param int   $max_length Maximum length.
	 * @return string
	 */
	public function sanitize( $value, $max_length ) {
		$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
		return mb_substr( $value, 0, $max_length );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $value Saved value.
	 * @return string
	 */
	public function format( $value ) {
		return esc_html( $this->text( $value ) );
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
		return 300;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return string
	 */
	public function control() {
		return 'text';
	}
}
