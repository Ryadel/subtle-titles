<?php
/**
 * Plugin bootstrap.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the hooks of every part of the plugin.
 */
final class Plugin {

	/**
	 * Whether `boot()` already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Hooks everything. Called once, when the main file is loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ), 0 );
		Fields::register_hooks();
		Meta::register_hooks();
		Display::register_hooks();
		Compat::register_hooks();
		Blocks::register_hooks();
		Shortcode::register_hooks();
		Integrations\Rest::register_hooks();
		Integrations\Feed::register_hooks();
		Integrations\Yoast::register_hooks();
		Integrations\Polylang::register_hooks();
		Integrations\Wpml::register_hooks();
		Admin\Block_Editor::register_hooks();
		if ( is_admin() ) {
			Admin\Settings_Page::register_hooks();
			Admin\Classic_Editor::register_hooks();
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'subtle-titles', __NAMESPACE__ . '\\CLI' );
		}
	}

	/**
	 * Loads the translations shipped with the plugin when WordPress.org has none for the site language.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'subtle-titles', false, dirname( plugin_basename( SUBTLE_TITLES_FILE ) ) . '/languages' );
	}

	/**
	 * Public URL of a file of the plugin.
	 *
	 * @param string $path Path relative to the plugin folder.
	 * @return string
	 */
	public static function url( $path ) {
		return plugins_url( $path, SUBTLE_TITLES_FILE );
	}

	/**
	 * Version of a file of the plugin for the asset URLs: its modification time, else the plugin version.
	 *
	 * @param string $path Path relative to the plugin folder.
	 * @return string
	 */
	public static function asset_version( $path ) {
		$file = dirname( SUBTLE_TITLES_FILE ) . '/' . $path;
		return is_readable( $file ) ? SUBTLE_TITLES_VERSION . '.' . filemtime( $file ) : SUBTLE_TITLES_VERSION;
	}
}
