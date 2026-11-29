<?php
/**
 * Yoast SEO: a replacement variable per field.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Integrations;

use Ryadel\SubtleTitles\Fields;
use Ryadel\SubtleTitles\Render;

defined( 'ABSPATH' ) || exit;

/**
 * Registers %%<seo_var>%% for the fields that ask for it, with the value as plain text.
 */
final class Yoast {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'wpseo_register_extra_replacements', array( __CLASS__, 'register' ) );
	}

	/**
	 * Whether Yoast SEO is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return defined( 'WPSEO_VERSION' );
	}

	/**
	 * Registers the variables.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! function_exists( 'wpseo_register_var_replacement' ) ) {
			return;
		}
		foreach ( Fields::enabled() as $field ) {
			if ( '' === $field['seo_var'] ) {
				continue;
			}
			$name = $field['name'];
			wpseo_register_var_replacement(
				'%%' . $field['seo_var'] . '%%',
				static function ( $variable = '', $args = null ) use ( $name ) {
					return Yoast::value( $name, $args );
				},
				'advanced',
				/* translators: %s: label of the field. */
				sprintf( __( '%s of the post (Subtle Titles)', 'subtle-titles' ), $field['label'] )
			);
		}
	}

	/**
	 * Value of a variable: the field of the post Yoast is working on, as plain text.
	 *
	 * @param string $name Field name.
	 * @param mixed  $args Object or array of the post, as Yoast passes it.
	 * @return string
	 */
	public static function value( $name, $args = null ) {
		$id = 0;
		if ( is_object( $args ) && isset( $args->ID ) ) {
			$id = (int) $args->ID;
		} elseif ( is_array( $args ) && isset( $args['ID'] ) ) {
			$id = (int) $args['ID'];
		} elseif ( is_singular() ) {
			$id = (int) get_queried_object_id();
		}
		$field = Fields::get( $name );
		$post  = $id ? get_post( $id ) : null;
		if ( ! $field || ! $field['enabled'] || ! $post || ! in_array( $post->post_type, $field['post_types'], true ) ) {
			return '';
		}
		return Render::text( $field, $post );
	}
}
