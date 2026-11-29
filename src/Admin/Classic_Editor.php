<?php
/**
 * Fields in the classic editor.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Admin;

use Ryadel\SubtleTitles\Fields;
use Ryadel\SubtleTitles\Render;

defined( 'ABSPATH' ) || exit;

/**
 * A box under the title with the fields of the post type, saved with the post.
 */
final class Classic_Editor {

	/** Nonce action and field. */
	const NONCE = 'subtle_titles_classic_editor';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'edit_form_after_title', array( __CLASS__, 'render' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_head-post.php', array( __CLASS__, 'styles' ) );
		add_action( 'admin_head-post-new.php', array( __CLASS__, 'styles' ) );
	}

	/**
	 * A few rules for the box.
	 *
	 * @return void
	 */
	public static function styles() {
		echo '<style>.subtle-titles-box{margin:16px 0 0}.subtle-titles-box .subtle-titles-row{margin:0 0 14px}.subtle-titles-box label{display:block;font-weight:600;margin:0 0 4px}.subtle-titles-box input.large-text,.subtle-titles-box textarea{width:100%}.subtle-titles-box .description{margin:4px 0 0}</style>';
	}

	/**
	 * Prints the box.
	 *
	 * @param \WP_Post $post Post being edited.
	 * @return void
	 */
	public static function render( $post ) {
		$fields = Fields::enabled( $post->post_type );
		if ( ! $fields ) {
			return;
		}
		echo '<div class="subtle-titles-box postbox"><div class="inside">';
		wp_nonce_field( self::NONCE, self::NONCE );
		foreach ( $fields as $field ) {
			$id    = 'subtle_titles_' . preg_replace( '/[^a-z_]/', '_', $field['name'] );
			$name  = 'subtle_titles[' . $field['name'] . ']';
			$value = Render::raw( $field, $post );
			$max   = Fields::max_length( $field );
			echo '<div class="subtle-titles-row">';
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
			switch ( Fields::type( $field )->control() ) {
				case 'textarea':
					printf(
						'<textarea id="%1$s" name="%2$s" rows="3" maxlength="%3$d" placeholder="%4$s">%5$s</textarea>',
						esc_attr( $id ),
						esc_attr( $name ),
						(int) $max,
						esc_attr( $field['placeholder'] ),
						esc_textarea( $value )
					);
					break;
				case 'rich':
					wp_editor(
						$value,
						$id,
						array(
							'textarea_name' => $name,
							'textarea_rows' => 4,
							'media_buttons' => false,
							'teeny'         => true,
							'tinymce'       => array(
								'toolbar1' => 'bold,italic,link,unlink,undo,redo',
								'toolbar2' => '',
							),
							'quicktags'     => array( 'buttons' => 'strong,em,link,code' ),
						)
					);
					break;
				default:
					printf(
						'<input type="text" class="large-text" id="%1$s" name="%2$s" value="%3$s" maxlength="%4$d" placeholder="%5$s">',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $value ),
						(int) $max,
						esc_attr( $field['placeholder'] )
					);
			}
			if ( '' !== $field['description'] ) {
				echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
			}
			echo '</div>';
		}
		echo '</div></div>';
	}

	/**
	 * Saves the fields of the box. An empty value deletes the meta.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitized below by the type of its field.
		$values = isset( $_POST['subtle_titles'] ) && is_array( $_POST['subtle_titles'] ) ? wp_unslash( $_POST['subtle_titles'] ) : array();
		foreach ( Fields::enabled( $post->post_type ) as $field ) {
			if ( ! array_key_exists( $field['name'], $values ) ) {
				continue;
			}
			$value = Fields::type( $field )->sanitize( $values[ $field['name'] ], Fields::max_length( $field ) );
			if ( '' === $value ) {
				delete_post_meta( $post_id, $field['meta_key'] );
			} else {
				update_post_meta( $post_id, $field['meta_key'], wp_slash( $value ) );
			}
		}
	}
}
