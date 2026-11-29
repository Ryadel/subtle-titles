<?php
/**
 * WPML: translation preference of the field meta.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Integrations;

use Ryadel\SubtleTitles\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * The meta keys of the fields are chosen by the user, so there is no static wpml-config.xml: they are added to the
 * WPML configuration at runtime.
 */
final class Wpml {

	/** Translation mode → WPML action. */
	const ACTIONS = array(
		'translate' => 'translate',
		'copy'      => 'copy-once',
		'sync'      => 'copy',
	);

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_filter( 'wpml_config_array', array( __CLASS__, 'config' ) );
	}

	/**
	 * Adds the custom fields to the WPML configuration.
	 *
	 * @param array $config Configuration, as parsed from the wpml-config.xml files.
	 * @return array
	 */
	public static function config( $config ) {
		if ( ! is_array( $config ) ) {
			$config = array();
		}
		$entries = array();
		foreach ( Fields::enabled() as $field ) {
			$entries[] = array(
				'value' => $field['meta_key'],
				'attr'  => array( 'action' => self::ACTIONS[ $field['translation'] ] ),
			);
		}
		if ( ! $entries ) {
			return $config;
		}
		$existing = isset( $config['wpml-config']['custom-fields']['custom-field'] ) ? $config['wpml-config']['custom-fields']['custom-field'] : array();
		if ( isset( $existing['value'] ) ) {
			$existing = array( $existing );
		}
		$config['wpml-config']['custom-fields']['custom-field'] = array_merge( (array) $existing, $entries );
		return $config;
	}
}
