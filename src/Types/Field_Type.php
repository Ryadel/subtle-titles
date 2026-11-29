<?php
/**
 * Interface of the field types.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Types;

defined( 'ABSPATH' ) || exit;

/**
 * A field type: how its values are cleaned, shown and edited.
 */
interface Field_Type {

	/**
	 * The value to save: cleaned and cut to the maximum length.
	 *
	 * @param mixed $value      Raw value.
	 * @param int   $max_length Maximum length, in characters of text.
	 * @return string
	 */
	public function sanitize( $value, $max_length );

	/**
	 * The value as HTML, safe to print.
	 *
	 * @param string $value Saved value.
	 * @return string
	 */
	public function format( $value );

	/**
	 * The value as plain text, not escaped.
	 *
	 * @param string $value Saved value.
	 * @return string
	 */
	public function text( $value );

	/**
	 * Default maximum length.
	 *
	 * @return int
	 */
	public function default_max_length();

	/**
	 * Control in the editors: 'text', 'textarea' or 'rich'.
	 *
	 * @return string
	 */
	public function control();
}
