<?php
/**
 * Polylang: which field values are copied to the translations.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Integrations;

use Ryadel\SubtleTitles\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Applies the translation mode of each field to the meta that Polylang copies or synchronizes.
 */
final class Polylang {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_filter( 'pll_copy_post_metas', array( __CLASS__, 'copy_metas' ), 20, 2 );
	}

	/**
	 * Meta keys copied when a translation is created ($sync false) or synchronized ($sync true).
	 *
	 * - translate: never copied, even when Polylang synchronizes the custom fields;
	 * - copy: copied only when the translation is created;
	 * - sync: always copied.
	 *
	 * @param string[] $keys Meta keys.
	 * @param bool     $sync Whether Polylang is synchronizing, not creating.
	 * @return string[]
	 */
	public static function copy_metas( $keys, $sync = false ) {
		$keys = (array) $keys;
		foreach ( Fields::enabled() as $field ) {
			$keys = array_values( array_diff( $keys, array( $field['meta_key'] ) ) );
			if ( 'sync' === $field['translation'] || ( 'copy' === $field['translation'] && ! $sync ) ) {
				$keys[] = $field['meta_key'];
			}
		}
		return $keys;
	}
}
