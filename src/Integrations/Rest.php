<?php
/**
 * REST API: public reads of the fields.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Integrations;

use Ryadel\SubtleTitles\Fields;
use Ryadel\SubtleTitles\Render;

defined( 'ABSPATH' ) || exit;

/**
 * The meta of every field is in the REST API, because the block editor saves it there. Public reads (context view)
 * show only the fields marked public, which also appear in the computed `extra_fields`.
 */
final class Rest {

	/** Name of the computed REST field. */
	const FIELD = 'extra_fields';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Adds the filters and the computed field for the post types that have fields.
	 *
	 * @return void
	 */
	public static function register() {
		$public = array();
		foreach ( Fields::enabled() as $field ) {
			foreach ( $field['post_types'] as $post_type ) {
				if ( ! isset( $public[ $post_type ] ) ) {
					$public[ $post_type ] = false;
					add_filter( 'rest_prepare_' . $post_type, array( __CLASS__, 'hide_private' ), 10, 3 );
				}
				$public[ $post_type ] = $public[ $post_type ] || $field['rest_public'];
			}
		}
		foreach ( array_keys( array_filter( $public ) ) as $post_type ) {
			register_rest_field(
				$post_type,
				self::FIELD,
				array(
					'get_callback' => array( __CLASS__, 'extra_fields' ),
					'schema'       => array(
						'description' => __( 'Public editorial fields of the post: value (plain text) and rendered (HTML).', 'subtle-titles' ),
						'type'        => 'object',
						'context'     => array( 'view', 'edit' ),
						'readonly'    => true,
					),
				)
			);
		}
	}

	/**
	 * Removes the meta of the fields that are not public from the responses outside the edit context.
	 *
	 * @param \WP_REST_Response $response Response.
	 * @param \WP_Post          $post     Post.
	 * @param \WP_REST_Request  $request  Request.
	 * @return \WP_REST_Response
	 */
	public static function hide_private( $response, $post, $request ) {
		if ( 'edit' === $request['context'] || ! $response instanceof \WP_REST_Response ) {
			return $response;
		}
		$data = $response->get_data();
		if ( ! isset( $data['meta'] ) || ! is_array( $data['meta'] ) ) {
			return $response;
		}
		foreach ( Fields::enabled( $post->post_type ) as $field ) {
			if ( ! $field['rest_public'] ) {
				unset( $data['meta'][ $field['meta_key'] ] );
			}
		}
		$response->set_data( $data );
		return $response;
	}

	/**
	 * Value of the computed field: the public fields with a value.
	 *
	 * @param array $data Response data, with 'id'.
	 * @return array Name => { value, rendered }.
	 */
	public static function extra_fields( $data ) {
		$post   = get_post( isset( $data['id'] ) ? (int) $data['id'] : 0 );
		$result = array();
		if ( ! $post ) {
			return $result;
		}
		foreach ( Fields::enabled( $post->post_type ) as $field ) {
			if ( $field['rest_public'] && Render::has( $field, $post ) ) {
				$result[ $field['name'] ] = array(
					'value'    => Render::text( $field, $post ),
					'rendered' => Render::value( $field, $post ),
				);
			}
		}
		return $result;
	}
}
