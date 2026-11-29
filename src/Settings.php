<?php
/**
 * General settings.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * The option with the general settings.
 */
final class Settings {

	/** Option name. */
	const OPTION = 'subtle_titles_settings';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'load_styles'      => true,
			'compat_functions' => true,
			'delete_data'      => false,
		);
	}

	/**
	 * All settings, with the defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $saved ) ? array_merge( self::defaults(), $saved ) : self::defaults() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Settings cleaned: only the known keys, as booleans.
	 *
	 * @param array $settings Raw settings.
	 * @return array
	 */
	public static function sanitize( array $settings ) {
		$clean = array();
		foreach ( self::defaults() as $key => $default ) {
			$clean[ $key ] = isset( $settings[ $key ] ) ? (bool) $settings[ $key ] : false;
		}
		return $clean;
	}

	/**
	 * Saves the settings.
	 *
	 * @param array $settings Raw settings.
	 * @return void
	 */
	public static function save( array $settings ) {
		update_option( self::OPTION, self::sanitize( $settings ), true );
	}
}
