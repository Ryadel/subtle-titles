<?php
/**
 * Contract with the themes: what the active theme draws by itself.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Reads `add_theme_support( 'subtle-titles', ... )` and decides whether the plugin prints a field in a position.
 */
final class Theme {

	/** Positions of the title, where the theme of Subtitles may draw the subtitle by itself. */
	const TITLE_POSITIONS = array( 'title_before', 'title_inside', 'title_after', 'list_title_before', 'list_title_inside', 'list_title_after' );

	/**
	 * The declaration of the theme, normalized.
	 *
	 * @return array Keys: supported (bool), roles (role => true|positions), positions (list), fields (name =>
	 *               true|positions), styles (bool).
	 */
	public static function declaration() {
		$declaration = array(
			'supported' => false,
			'roles'     => array(),
			'positions' => array(),
			'fields'    => array(),
			'styles'    => true,
		);
		$support     = get_theme_support( 'subtle-titles' );
		if ( false === $support ) {
			return $declaration;
		}
		$declaration['supported'] = true;
		$args                     = is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ? $support[0] : array();
		foreach ( array( 'roles', 'fields' ) as $key ) {
			if ( isset( $args[ $key ] ) && is_array( $args[ $key ] ) ) {
				foreach ( $args[ $key ] as $name => $positions ) {
					$name = sanitize_key( (string) $name );
					if ( true === $positions ) {
						$declaration[ $key ][ $name ] = true;
					} elseif ( is_array( $positions ) ) {
						$declaration[ $key ][ $name ] = array_values( array_map( 'strval', $positions ) );
					}
				}
			}
		}
		if ( isset( $args['positions'] ) && is_array( $args['positions'] ) ) {
			$declaration['positions'] = array_values( array_map( 'strval', $args['positions'] ) );
		}
		if ( isset( $args['styles'] ) && false === $args['styles'] ) {
			$declaration['styles'] = false;
		}
		return $declaration;
	}

	/**
	 * Whether the theme draws a field in a position, so that the plugin must not print it there.
	 *
	 * @param array         $field    Field record.
	 * @param string        $position Position.
	 * @param \WP_Post|null $post     Post, if known.
	 * @return bool
	 */
	public static function renders( array $field, $position, $post = null ) {
		$declaration = self::declaration();
		$renders     = in_array( $position, $declaration['positions'], true )
			|| self::matches( $declaration['roles'], $field['role'], $position )
			|| self::matches( $declaration['fields'], $field['name'], $position );

		// Themes made for Subtitles draw the subtitle themselves when they return false from this filter.
		if ( ! $renders && 'subtitles' === $field['preset'] && in_array( $position, self::TITLE_POSITIONS, true ) && ! Compat::subtitles_active() ) {
			$renders = ! apply_filters( 'subtitle_view_supported', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the filter of Subtitles, read for compatibility.
		}

		/**
		 * Whether the theme draws a field in a position. When true, the plugin does not print it there.
		 *
		 * @param bool          $renders  Result of the theme declaration.
		 * @param array         $field    Field record.
		 * @param string        $position Position.
		 * @param \WP_Post|null $post     Post, when known.
		 */
		return (bool) apply_filters( 'subtle_titles_theme_renders', $renders, $field, $position, $post );
	}

	/**
	 * Whether the theme lets the plugin load its styles.
	 *
	 * @return bool
	 */
	public static function styles_allowed() {
		return self::declaration()['styles'];
	}

	/**
	 * Whether a role or name entry covers a position.
	 *
	 * @param array  $entries  Entries of the declaration.
	 * @param string $key      Role or name.
	 * @param string $position Position.
	 * @return bool
	 */
	private static function matches( array $entries, $key, $position ) {
		if ( ! isset( $entries[ $key ] ) ) {
			return false;
		}
		return true === $entries[ $key ] || in_array( $position, $entries[ $key ], true );
	}
}
