<?php
/**
 * Data and scripts of the block editor.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Admin;

use Ryadel\SubtleTitles\Blocks;
use Ryadel\SubtleTitles\Fields;
use Ryadel\SubtleTitles\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the "Editorial fields" panel in the post editor, and passes the fields to the scripts of the block and of the
 * bindings source.
 */
final class Block_Editor {

	/** Handle of the panel script. */
	const SCRIPT = 'subtle-titles-editor';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Fields as the scripts need them.
	 *
	 * @return array[]
	 */
	public static function fields_data() {
		$data = array();
		foreach ( Fields::enabled() as $field ) {
			$data[] = array(
				'name'        => $field['name'],
				'label'       => $field['label'],
				'metaKey'     => $field['meta_key'],
				'type'        => $field['type'],
				'control'     => Fields::type( $field )->control(),
				'postTypes'   => $field['post_types'],
				'placeholder' => $field['placeholder'],
				'description' => $field['description'],
				'maxLength'   => Fields::max_length( $field ),
			);
		}
		return $data;
	}

	/**
	 * Enqueues the panel (post editor, post types with fields) and the data of the scripts.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$data = 'window.subtleTitlesData = ' . wp_json_encode( array( 'fields' => self::fields_data() ) ) . ';';
		wp_add_inline_script( Blocks::SCRIPT, $data, 'before' );

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base || ! Fields::enabled( (string) $screen->post_type ) ) {
			return;
		}
		wp_enqueue_script(
			self::SCRIPT,
			Plugin::url( 'js/editor.js' ),
			array( Blocks::SCRIPT, 'wp-block-editor', 'wp-components', 'wp-core-data', 'wp-data', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-plugins' ),
			Plugin::asset_version( 'js/editor.js' ),
			true
		);
		wp_set_script_translations( self::SCRIPT, 'subtle-titles', dirname( SUBTLE_TITLES_FILE ) . '/languages' );
	}
}
