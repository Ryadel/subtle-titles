<?php
/**
 * Compatibility with the subtitle plugins whose data the plugin can read.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Detects the other plugins and their data, and loads the functions of Subtitles when asked.
 */
final class Compat {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		// After every plugin is loaded: the functions are defined only if nobody else did.
		add_action( 'plugins_loaded', array( __CLASS__, 'load_functions' ), 20 );
		add_filter( 'subtle_titles_field_html', array( __CLASS__, 'subtitles_markup' ), 5, 3 );
	}

	/**
	 * Whether the Subtitles plugin is active.
	 *
	 * @return bool
	 */
	public static function subtitles_active() {
		return class_exists( 'Subtitles' );
	}

	/**
	 * Post types of Subtitles: posts, pages, the Jetpack portfolio and testimonials, and those that support
	 * 'subtitles'. Only the existing ones, when called after init.
	 *
	 * @return string[]
	 */
	public static function subtitles_post_types() {
		$types = array( 'post', 'page', 'jetpack-portfolio', 'jetpack-testimonial' );
		if ( did_action( 'init' ) ) {
			foreach ( get_post_types() as $type ) {
				if ( post_type_supports( $type, 'subtitles' ) ) {
					$types[] = $type;
				}
			}
			$types = array_values( array_filter( array_unique( $types ), 'post_type_exists' ) );
		}
		return $types;
	}

	/**
	 * The other plugins: whether each is active.
	 *
	 * @return array Preset id => bool.
	 */
	public static function active_plugins() {
		return array(
			'subtitles'       => self::subtitles_active(),
			'wp_subtitle'     => class_exists( 'WPSubtitle' ),
			'secondary_title' => function_exists( 'get_secondary_title' ),
			'kia_subtitle'    => class_exists( 'KIA_Subtitle' ),
		);
	}

	/**
	 * Number of posts with a non-empty value for each meta key.
	 *
	 * @param string[] $keys Meta keys.
	 * @return array Key => count.
	 */
	public static function count_values( array $keys ) {
		global $wpdb;
		$counts = array_fill_keys( $keys, 0 );
		if ( ! $keys ) {
			return $counts;
		}
		$cache_key = 'counts_' . md5( implode( '|', $keys ) );
		$cached    = wp_cache_get( $cache_key, 'subtle_titles' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$placeholders = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- a count by key, cached; the placeholders are built above.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT pm.meta_key AS k, COUNT(DISTINCT pm.post_id) AS n FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key IN ($placeholders) AND pm.meta_value <> '' AND p.post_type <> 'revision' GROUP BY pm.meta_key", $keys ) );
		foreach ( (array) $rows as $row ) {
			$counts[ $row->k ] = (int) $row->n;
		}
		wp_cache_set( $cache_key, $counts, 'subtle_titles', 60 );
		return $counts;
	}

	/**
	 * Posts whose value for a meta key is longer than a length, and the longest value, in characters. A save from the
	 * editor cuts these values to the maximum length of the field.
	 *
	 * @param string $key    Meta key.
	 * @param int    $length Length in characters; 0 for every non-empty value.
	 * @return int[] Array with the keys 'count' and 'longest'.
	 */
	public static function longer_values( $key, $length = 0 ) {
		global $wpdb;
		$cache_key = 'longer_' . md5( $key . '|' . $length );
		$cached    = wp_cache_get( $cache_key, 'subtle_titles' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a count by key and length, cached.
		$row    = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(DISTINCT pm.post_id) AS n, MAX(CHAR_LENGTH(pm.meta_value)) AS longest FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND CHAR_LENGTH(pm.meta_value) > %d AND p.post_type <> 'revision'", $key, max( 0, (int) $length ) ) );
		$result = array(
			'count'   => $row ? (int) $row->n : 0,
			'longest' => $row ? (int) $row->longest : 0,
		);
		wp_cache_set( $cache_key, $result, 'subtle_titles', 60 );
		return $result;
	}

	/**
	 * Defines the_subtitle() and get_the_subtitle() of Subtitles, when the option is on, a field uses the
	 * Subtitles preset and no other plugin defined them.
	 *
	 * @return void
	 */
	public static function load_functions() {
		if ( ! Settings::get( 'compat_functions' ) || self::subtitles_active() || null === self::subtitles_field() ) {
			return;
		}
		require_once dirname( SUBTLE_TITLES_FILE ) . '/compat/subtitles.php';
	}

	/**
	 * The first enabled field with the Subtitles preset.
	 *
	 * @return array|null
	 */
	public static function subtitles_field() {
		foreach ( Fields::enabled() as $field ) {
			if ( 'subtitles' === $field['preset'] ) {
				return $field;
			}
		}
		return null;
	}

	/**
	 * Applies the `subtitle_markup` filter of Subtitles to the fields of its preset that keep its template, when
	 * Subtitles is not active and a theme or plugin uses that filter.
	 *
	 * @param string   $html     Markup.
	 * @param array    $field    Field record.
	 * @param \WP_Post $post     Post.
	 * @return string
	 */
	public static function subtitles_markup( $html, $field, $post ) {
		if ( 'subtitles' !== $field['preset'] || self::subtitles_active() || ! has_filter( 'subtitle_markup' ) || '' === $html ) {
			return $html;
		}
		$preset = Fields::compat_presets()['subtitles'];
		if ( $field['display']['template'] !== $preset['display']['template'] ) {
			return $html;
		}
		$default = array(
			'before' => '<span class="entry-subtitle">',
			'after'  => '</span>',
		);
		$markup  = apply_filters( 'subtitle_markup', $default ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the filter of Subtitles, applied for compatibility.
		$markup  = is_array( $markup ) ? array_merge( $default, $markup ) : $default;
		return wp_kses_post( $markup['before'] ) . Render::value( $field, $post ) . wp_kses_post( $markup['after'] );
	}
}
