<?php
/**
 * Registration of the meta of the fields.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the meta key of every enabled field for its post types, and deletes empty values.
 */
final class Meta {

	/**
	 * Meta keys registered, by post type.
	 *
	 * @var array
	 */
	private static $registered = array();

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		// Late, after the post types of themes and plugins.
		add_action( 'init', array( __CLASS__, 'register' ), 99 );
		add_action( 'added_post_meta', array( __CLASS__, 'delete_if_empty' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'delete_if_empty' ), 10, 4 );
	}

	/**
	 * Registers the meta of the enabled fields.
	 *
	 * @return void
	 */
	public static function register() {
		foreach ( Fields::enabled() as $field ) {
			foreach ( $field['post_types'] as $post_type ) {
				if ( ! post_type_exists( $post_type ) || isset( self::$registered[ $post_type ][ $field['meta_key'] ] ) ) {
					continue;
				}
				self::$registered[ $post_type ][ $field['meta_key'] ] = $field['name'];
				register_post_meta( $post_type, $field['meta_key'], self::args( $field, $post_type ) );
			}
		}
	}

	/**
	 * Arguments of register_post_meta() for a field.
	 *
	 * @param array  $field     Field record.
	 * @param string $post_type Post type.
	 * @return array
	 */
	public static function args( array $field, $post_type ) {
		$max = Fields::max_length( $field );
		return array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'description'       => $field['label'],
			'sanitize_callback' => static function ( $value ) use ( $field, $max ) {
				return Fields::type( $field )->sanitize( $value, $max );
			},
			// Needed for the keys that start with an underscore, which WordPress protects.
			'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', (int) $post_id );
			},
			// Always in the REST API: the block editor reads and writes it there. Public reads are filtered by Rest.
			'show_in_rest'      => array(
				'schema' => array(
					'type'      => 'string',
					'maxLength' => $max * 8,
				),
			),
			'revisions_enabled' => post_type_supports( $post_type, 'revisions' ),
		);
	}

	/**
	 * Meta keys registered, by post type (for the tests and the editor script).
	 *
	 * @return array
	 */
	public static function registered() {
		return self::$registered;
	}

	/**
	 * Deletes a value of a field that was saved empty, so that EXISTS queries stay reliable.
	 *
	 * @param int    $meta_id    Meta ID.
	 * @param int    $post_id    Post ID.
	 * @param string $meta_key   Meta key.
	 * @param mixed  $meta_value Value.
	 * @return void
	 */
	public static function delete_if_empty( $meta_id, $post_id, $meta_key, $meta_value ) {
		if ( '' !== $meta_value || null === Fields::by_meta_key( $meta_key ) ) {
			return;
		}
		$post = get_post( $post_id );
		if ( $post && 'revision' !== $post->post_type ) {
			delete_post_meta( $post_id, $meta_key, '' );
		}
	}
}
