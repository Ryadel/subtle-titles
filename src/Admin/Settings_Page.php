<?php
/**
 * Settings > Editorial fields.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Admin;

use Ryadel\SubtleTitles\Compat;
use Ryadel\SubtleTitles\Display;
use Ryadel\SubtleTitles\Fields;
use Ryadel\SubtleTitles\Integrations\Yoast;
use Ryadel\SubtleTitles\Plugin;
use Ryadel\SubtleTitles\Render;
use Ryadel\SubtleTitles\Settings;
use Ryadel\SubtleTitles\Template;
use Ryadel\SubtleTitles\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * The page with the list of the fields, the editing form, the general settings and the state of the theme. The forms
 * post to admin-post.php, with a nonce and the manage_options capability.
 */
final class Settings_Page {

	/** Page slug. */
	const SLUG = 'subtle-titles';

	/** Capability. */
	const CAP = 'manage_options';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_subtle_titles_save_field', array( __CLASS__, 'save_field' ) );
		add_action( 'admin_post_subtle_titles_field_action', array( __CLASS__, 'field_action' ) );
		add_action( 'admin_post_subtle_titles_save_settings', array( __CLASS__, 'save_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SUBTLE_TITLES_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Adds the page.
	 *
	 * @return void
	 */
	public static function menu() {
		add_options_page( __( 'Editorial fields', 'subtle-titles' ), __( 'Editorial fields', 'subtle-titles' ), self::CAP, self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * URL of the page.
	 *
	 * @param array $args Query arguments.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'options-general.php' ) );
	}

	/**
	 * URL of the form of a field.
	 *
	 * @param string $name Field name.
	 * @return string
	 */
	public static function edit_url( $name ) {
		return add_query_arg(
			array(
				'page'   => self::SLUG,
				'action' => 'edit',
				'field'  => $name,
			),
			admin_url( 'options-general.php' )
		);
	}

	/**
	 * URL of the form of a new field.
	 *
	 * @param string $preset Preset id, or '' for an empty field.
	 * @return string
	 */
	public static function new_url( $preset = '' ) {
		$args = array(
			'page'   => self::SLUG,
			'action' => 'new',
		);
		if ( '' !== $preset ) {
			$args['preset'] = $preset;
		}
		return add_query_arg( $args, admin_url( 'options-general.php' ) );
	}

	/**
	 * "Settings" link in the list of plugins.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'subtle-titles' ) . '</a>' );
		return $links;
	}

	/**
	 * Styles and tabs script of the page; the plugin stylesheet for the preview.
	 *
	 * @param string $hook Page hook.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( Display::STYLE );
		wp_enqueue_script( 'subtle-titles-settings', Plugin::url( 'js/settings.js' ), array(), Plugin::asset_version( 'js/settings.js' ), true );
		wp_add_inline_style(
			Display::STYLE,
			'.subtle-titles-admin .card{max-width:none}.subtle-titles-admin .st-tabs{margin:16px 0 0}.subtle-titles-admin .st-tab[hidden]{display:none}'
			. '.subtle-titles-admin .st-preview{background:#fff;border:1px solid #c3c4c7;padding:12px 16px}.subtle-titles-admin .st-code{font-family:monospace}.subtle-titles-admin .st-warning{color:#b32d2e}'
			. '.subtle-titles-admin td .row-actions{position:static}.subtle-titles-admin .st-presets .button{margin:0 6px 6px 0}'
		);
	}

	// ---- Labels.

	/**
	 * Labels of the positions.
	 *
	 * @return array Position => label.
	 */
	public static function position_labels() {
		return array(
			'none'                => __( 'None (manual use only)', 'subtle-titles' ),
			'title_before'        => __( 'Above the title', 'subtle-titles' ),
			'title_inside'        => __( 'Inside the title, after the text', 'subtle-titles' ),
			'title_after'         => __( 'Below the title', 'subtle-titles' ),
			'content_before'      => __( 'Before the content', 'subtle-titles' ),
			'content_after'       => __( 'After the content', 'subtle-titles' ),
			'list_title_before'   => __( 'Above the title', 'subtle-titles' ),
			'list_title_inside'   => __( 'Inside the title, after the text', 'subtle-titles' ),
			'list_title_after'    => __( 'Below the title', 'subtle-titles' ),
			'list_excerpt_before' => __( 'Before the excerpt', 'subtle-titles' ),
			'list_excerpt_after'  => __( 'After the excerpt', 'subtle-titles' ),
		);
	}

	/**
	 * Labels of the roles.
	 *
	 * @return array
	 */
	public static function role_labels() {
		return array(
			'kicker'   => __( 'Kicker', 'subtle-titles' ),
			'subtitle' => __( 'Subtitle', 'subtle-titles' ),
			'summary'  => __( 'Summary', 'subtle-titles' ),
			'epilogue' => __( 'Epilogue', 'subtle-titles' ),
			'none'     => __( 'None', 'subtle-titles' ),
		);
	}

	/**
	 * Labels of the types.
	 *
	 * @return array
	 */
	public static function type_labels() {
		return array(
			'line'      => __( 'Line of text', 'subtle-titles' ),
			'paragraph' => __( 'Paragraph (plain text, line breaks kept)', 'subtle-titles' ),
			'rich'      => __( 'Formatted text (bold, italic, links, code)', 'subtle-titles' ),
		);
	}

	/**
	 * Labels of the styles.
	 *
	 * @return array
	 */
	public static function style_labels() {
		return array(
			'none'     => __( 'None (classes only)', 'subtle-titles' ),
			'kicker'   => __( 'Kicker', 'subtle-titles' ),
			'subtitle' => __( 'Subtitle', 'subtle-titles' ),
			'epilogue' => __( 'Epilogue', 'subtle-titles' ),
		);
	}

	/**
	 * Labels of the feed positions.
	 *
	 * @return array
	 */
	public static function feed_labels() {
		return array(
			'none'           => __( 'Not in the feed', 'subtle-titles' ),
			'content_before' => __( 'Before the content', 'subtle-titles' ),
			'content_after'  => __( 'After the content', 'subtle-titles' ),
			'title'          => __( 'Appended to the title', 'subtle-titles' ),
		);
	}

	/**
	 * Labels of the translation modes.
	 *
	 * @return array
	 */
	public static function translation_labels() {
		return array(
			'translate' => __( 'Translate: each translation has its own value', 'subtle-titles' ),
			'copy'      => __( 'Copy when the translation is created, then independent', 'subtle-titles' ),
			'sync'      => __( 'Synchronize: the same value in every translation', 'subtle-titles' ),
		);
	}

	/**
	 * Post types that can have fields: public ones with an admin UI.
	 *
	 * @return \WP_Post_Type[]
	 */
	public static function post_types() {
		$types = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			),
			'objects'
		);
		unset( $types['attachment'] );
		return $types;
	}

	// ---- Rendering.

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- navigation parameters only; every change goes through a form or link with a nonce.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		$name   = isset( $_GET['field'] ) ? Fields::clean_name( sanitize_text_field( wp_unslash( $_GET['field'] ) ) ) : '';
		$preset = isset( $_GET['preset'] ) ? sanitize_key( wp_unslash( $_GET['preset'] ) ) : '';
		// phpcs:enable
		echo '<div class="wrap subtle-titles-admin">';
		self::notices();
		if ( 'edit' === $action || 'new' === $action ) {
			self::render_form( 'edit' === $action ? $name : '', $preset );
		} else {
			self::render_list();
		}
		echo '</div>';
	}

	/**
	 * Notices after an action.
	 *
	 * @return void
	 */
	private static function notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a message code after a redirect.
		$code     = isset( $_GET['st_notice'] ) ? sanitize_key( wp_unslash( $_GET['st_notice'] ) ) : '';
		$messages = array(
			'saved'    => __( 'Field saved.', 'subtle-titles' ),
			'deleted'  => __( 'Field deleted. The values saved in the posts were not touched.', 'subtle-titles' ),
			'enabled'  => __( 'Field enabled.', 'subtle-titles' ),
			'disabled' => __( 'Field disabled. Its values stay in the posts.', 'subtle-titles' ),
			'moved'    => __( 'Order saved.', 'subtle-titles' ),
			'settings' => __( 'Settings saved.', 'subtle-titles' ),
			'stripped' => __( 'Field saved. Some tags or attributes of the template are not allowed and were removed.', 'subtle-titles' ),
		);
		if ( isset( $messages[ $code ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $messages[ $code ] ) . '</p></div>';
		}
	}

	/**
	 * The list of the fields and the general settings.
	 *
	 * @return void
	 */
	private static function render_list() {
		$fields = Fields::all();
		$counts = Compat::count_values( array_values( array_unique( array_merge( wp_list_pluck( $fields, 'meta_key' ), wp_list_pluck( Fields::compat_presets(), 'meta_key' ) ) ) ) );
		$labels = self::position_labels();

		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Editorial fields', 'subtle-titles' ) . '</h1>';
		echo ' <a class="page-title-action" href="' . esc_url( self::new_url() ) . '">' . esc_html__( 'Add an empty field', 'subtle-titles' ) . '</a>';
		echo '<hr class="wp-header-end">';

		self::render_detection( $fields, $counts );
		self::render_conflicts( $fields );

		if ( ! $fields ) {
			echo '<p>' . esc_html__( 'There are no fields yet. Start from a preset below: each one creates a field already configured, which you can then change.', 'subtle-titles' ) . '</p>';
		} else {
			echo '<table class="widefat striped"><thead><tr>';
			foreach ( array( __( 'Field', 'subtle-titles' ), __( 'Meta key', 'subtle-titles' ), __( 'Posts with a value', 'subtle-titles' ), __( 'Post types', 'subtle-titles' ), __( 'Single post', 'subtle-titles' ), __( 'Cards and lists', 'subtle-titles' ), __( 'Status', 'subtle-titles' ) ) as $heading ) {
				echo '<th scope="col">' . esc_html( $heading ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			$stored = wp_list_pluck( Fields::stored(), 'name' );
			foreach ( $fields as $field ) {
				$position = array_search( $field['name'], $stored, true );
				echo '<tr><td><strong>' . esc_html( $field['label'] ) . '</strong> <span class="st-code">' . esc_html( $field['name'] ) . '</span>';
				echo '<div class="row-actions">';
				if ( 'code' === $field['source'] ) {
					echo '<em>' . esc_html__( 'Defined by code', 'subtle-titles' ) . '</em> | <a href="' . esc_url( self::edit_url( $field['name'] ) ) . '">' . esc_html__( 'View', 'subtle-titles' ) . '</a>';
				} else {
					$links = array(
						'<a href="' . esc_url( self::edit_url( $field['name'] ) ) . '">' . esc_html__( 'Edit', 'subtle-titles' ) . '</a>',
						'<a href="' . esc_url( self::action_url( 'toggle', $field['name'] ) ) . '">' . ( $field['enabled'] ? esc_html__( 'Disable', 'subtle-titles' ) : esc_html__( 'Enable', 'subtle-titles' ) ) . '</a>',
					);
					if ( $position > 0 ) {
						$links[] = '<a href="' . esc_url( self::action_url( 'up', $field['name'] ) ) . '">' . esc_html__( 'Move up', 'subtle-titles' ) . '</a>';
					}
					if ( false !== $position && $position < count( $stored ) - 1 ) {
						$links[] = '<a href="' . esc_url( self::action_url( 'down', $field['name'] ) ) . '">' . esc_html__( 'Move down', 'subtle-titles' ) . '</a>';
					}
					$confirm = esc_js( __( 'Delete this field? The values saved in the posts stay in the database.', 'subtle-titles' ) );
					$links[] = '<a class="submitdelete" href="' . esc_url( self::action_url( 'delete', $field['name'] ) ) . '" onclick="return confirm(\'' . $confirm . '\');">' . esc_html__( 'Delete', 'subtle-titles' ) . '</a>';
					echo implode( ' | ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
				}
				echo '</div></td>';
				echo '<td class="st-code">' . esc_html( $field['meta_key'] ) . '</td>';
				echo '<td>' . esc_html( number_format_i18n( isset( $counts[ $field['meta_key'] ] ) ? $counts[ $field['meta_key'] ] : 0 ) ) . '</td>';
				echo '<td>' . esc_html( implode( ', ', $field['post_types'] ) ) . '</td>';
				echo '<td>' . esc_html( self::position_cell( $field, 'single', $labels ) ) . '</td>';
				echo '<td>' . esc_html( self::position_cell( $field, 'list', $labels ) ) . '</td>';
				echo '<td>' . ( $field['enabled'] ? esc_html__( 'Enabled', 'subtle-titles' ) : esc_html__( 'Disabled', 'subtle-titles' ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}

		self::render_presets();
		self::render_settings( $fields, $counts );
		self::render_theme();
	}

	/**
	 * Text of a position cell: the position, or "Drawn by the theme".
	 *
	 * @param array  $field  Field.
	 * @param string $key    'single' or 'list'.
	 * @param array  $labels Position labels.
	 * @return string
	 */
	private static function position_cell( array $field, $key, array $labels ) {
		$position = $field['display'][ $key ];
		if ( 'none' !== $position && Theme::renders( $field, $position ) ) {
			return __( 'Drawn by the theme', 'subtle-titles' );
		}
		return $labels[ $position ];
	}

	/**
	 * Proposes the compatibility preset for the keys of other plugins that have values and no field.
	 *
	 * @param array[] $fields Fields.
	 * @param array   $counts Values by meta key.
	 * @return void
	 */
	private static function render_detection( array $fields, array $counts ) {
		$used = wp_list_pluck( $fields, 'meta_key' );
		foreach ( Fields::compat_presets() as $id => $preset ) {
			$count = isset( $counts[ $preset['meta_key'] ] ) ? $counts[ $preset['meta_key'] ] : 0;
			if ( ! $count || in_array( $preset['meta_key'], $used, true ) ) {
				continue;
			}
			echo '<div class="notice notice-info"><p>';
			printf(
				/* translators: 1: number of posts, 2: meta key, 3: plugin name. */
				esc_html( _n( '%1$s post has a subtitle in %2$s (%3$s).', '%1$s posts have a subtitle in %2$s (%3$s).', $count, 'subtle-titles' ) ),
				esc_html( number_format_i18n( $count ) ),
				'<code>' . esc_html( $preset['meta_key'] ) . '</code>',
				esc_html( $preset['plugin'] )
			);
			echo ' <a class="button button-primary" href="' . esc_url( self::new_url( $id ) ) . '">' . esc_html__( 'Use these subtitles', 'subtle-titles' ) . '</a>';
			echo '</p><p>' . esc_html__( 'Nothing is moved or copied: the field reads and writes the same key, so you can go back to the other plugin at any time.', 'subtle-titles' ) . '</p></div>';
		}
	}

	/**
	 * Warns when a plugin whose key a field uses is still active.
	 *
	 * @param array[] $fields Fields.
	 * @return void
	 */
	private static function render_conflicts( array $fields ) {
		$active  = Compat::active_plugins();
		$presets = Fields::compat_presets();
		$used    = wp_list_pluck( $fields, 'meta_key' );
		foreach ( $presets as $id => $preset ) {
			if ( empty( $active[ $id ] ) || ! in_array( $preset['meta_key'], $used, true ) ) {
				continue;
			}
			echo '<div class="notice notice-warning"><p>';
			printf(
				/* translators: %s: plugin name. */
				esc_html__( '%s is still active and uses the same key: the field shows twice in the editor and the subtitle may be printed twice. Deactivate it.', 'subtle-titles' ),
				esc_html( $preset['plugin'] )
			);
			echo '</p></div>';
		}
	}

	/**
	 * The presets.
	 *
	 * @return void
	 */
	private static function render_presets() {
		echo '<h2>' . esc_html__( 'Add a field', 'subtle-titles' ) . '</h2><p class="st-presets">';
		foreach ( Fields::presets() as $id => $preset ) {
			echo '<a class="button" href="' . esc_url( self::new_url( $id ) ) . '">' . esc_html( $preset['label'] ) . '</a>';
		}
		echo '<a class="button" href="' . esc_url( self::new_url() ) . '">' . esc_html__( 'Empty field', 'subtle-titles' ) . '</a></p>';
		echo '<p>' . esc_html__( 'Subtitle that reads the data of another plugin:', 'subtle-titles' ) . '</p><p class="st-presets">';
		foreach ( Fields::compat_presets() as $id => $preset ) {
			echo '<a class="button" href="' . esc_url( self::new_url( $id ) ) . '">' . esc_html( $preset['plugin'] ) . ' <span class="st-code">(' . esc_html( $preset['meta_key'] ) . ')</span></a>';
		}
		echo '</p>';
	}

	/**
	 * The general settings.
	 *
	 * @param array[] $fields Fields.
	 * @param array   $counts Values by meta key.
	 * @return void
	 */
	private static function render_settings( array $fields, array $counts ) {
		$settings = Settings::all();
		echo '<h2>' . esc_html__( 'General settings', 'subtle-titles' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="subtle_titles_save_settings">';
		wp_nonce_field( 'subtle_titles_save_settings' );
		echo '<table class="form-table" role="presentation">';
		self::checkbox_row( 'load_styles', $settings['load_styles'], __( 'Styles', 'subtle-titles' ), __( 'Load the styles of the plugin. When off, the plugin prints only the classes.', 'subtle-titles' ) );
		self::checkbox_row( 'compat_functions', $settings['compat_functions'], __( 'Subtitles functions', 'subtle-titles' ), __( 'Define the_subtitle() and get_the_subtitle() for themes made for Subtitles, when a field uses its preset and no other plugin defines them.', 'subtle-titles' ) );
		echo '<tr><th scope="row">' . esc_html__( 'Uninstall', 'subtle-titles' ) . '</th><td><label><input type="checkbox" name="settings[delete_data]" value="1" ' . checked( $settings['delete_data'], true, false ) . '> ' . esc_html__( 'Also delete the values of the fields when the plugin is deleted', 'subtle-titles' ) . '</label>';
		$items       = array();
		$compat_keys = wp_list_pluck( Fields::compat_presets(), 'meta_key' );
		foreach ( Fields::stored() as $field ) {
			$count = isset( $counts[ $field['meta_key'] ] ) ? $counts[ $field['meta_key'] ] : 0;
			$item  = sprintf(
				/* translators: 1: meta key, 2: number of posts. */
				esc_html__( '%1$s: %2$s posts', 'subtle-titles' ),
				'<code>' . esc_html( $field['meta_key'] ) . '</code>',
				esc_html( number_format_i18n( $count ) )
			);
			if ( in_array( $field['meta_key'], $compat_keys, true ) ) {
				$item .= ' <strong>' . esc_html__( '(this key belongs to another plugin too: its data would be lost for that plugin as well)', 'subtle-titles' ) . '</strong>';
			}
			$items[] = $item;
		}
		echo '<p class="description">' . esc_html__( 'Off by default: the values are your content. Only the fields of this page are concerned, never those defined by code.', 'subtle-titles' ) . '</p>';
		if ( $items ) {
			echo '<ul><li>' . implode( '</li><li>', $items ) . '</li></ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		}
		echo '</td></tr></table>';
		submit_button( __( 'Save settings', 'subtle-titles' ) );
		echo '</form>';
	}

	/**
	 * A checkbox row of the general settings.
	 *
	 * @param string $key         Setting.
	 * @param bool   $value       Current value.
	 * @param string $label       Row label.
	 * @param string $description Text next to the checkbox.
	 * @return void
	 */
	private static function checkbox_row( $key, $value, $label, $description ) {
		printf(
			'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="settings[%2$s]" value="1" %3$s> %4$s</label></td></tr>',
			esc_html( $label ),
			esc_attr( $key ),
			checked( $value, true, false ),
			esc_html( $description )
		);
	}

	/**
	 * State of the active theme.
	 *
	 * @return void
	 */
	private static function render_theme() {
		$theme       = wp_get_theme();
		$declaration = Theme::declaration();
		echo '<h2>' . esc_html__( 'Theme', 'subtle-titles' ) . '</h2><div class="card">';
		printf(
			/* translators: 1: theme name, 2: "block theme" or "classic theme". */
			'<p>' . esc_html__( 'Active theme: %1$s (%2$s).', 'subtle-titles' ) . '</p>',
			'<strong>' . esc_html( $theme->get( 'Name' ) ) . '</strong>',
			wp_is_block_theme() ? esc_html__( 'block theme', 'subtle-titles' ) : esc_html__( 'classic theme', 'subtle-titles' )
		);
		if ( $declaration['supported'] ) {
			$parts = array();
			foreach ( array( 'roles', 'fields' ) as $key ) {
				foreach ( $declaration[ $key ] as $name => $positions ) {
					$parts[] = $name . ' (' . ( true === $positions ? __( 'every position', 'subtle-titles' ) : implode( ', ', $positions ) ) . ')';
				}
			}
			foreach ( $declaration['positions'] as $position ) {
				$parts[] = $position;
			}
			echo '<p>' . esc_html__( 'The theme declares that it draws by itself:', 'subtle-titles' ) . ' <span class="st-code">' . esc_html( $parts ? implode( '; ', $parts ) : '—' ) . '</span></p>';
			if ( ! $declaration['styles'] ) {
				echo '<p>' . esc_html__( 'The theme has its own styles: the stylesheet of the plugin is not loaded.', 'subtle-titles' ) . '</p>';
			}
		} else {
			echo '<p>' . esc_html__( 'The theme does not declare support for Subtle Titles: the plugin prints the fields in the positions you choose.', 'subtle-titles' ) . '</p>';
		}
		if ( has_filter( 'subtitle_view_supported' ) && ! apply_filters( 'subtitle_view_supported', true ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the filter of Subtitles, read for compatibility.
			echo '<p>' . esc_html__( 'The theme draws the subtitle of Subtitles by itself (subtitle_view_supported): a field with the Subtitles preset is not printed in the title positions.', 'subtle-titles' ) . '</p>';
		}
		if ( ! wp_is_block_theme() && ! $declaration['supported'] ) {
			echo '<p>' . esc_html__( 'In a classic theme the positions of the title put the field inside the title element, as an inline element. Some themes also use the title in attributes, where the field would appear as text: in cards and lists the default is "None".', 'subtle-titles' ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * The form of a field.
	 *
	 * @param string $name   Name of the field to edit, or '' for a new one.
	 * @param string $preset Preset of a new field.
	 * @return void
	 */
	private static function render_form( $name, $preset ) {
		$errors = array();
		$posted = get_transient( self::transient_key() );
		if ( is_array( $posted ) ) {
			delete_transient( self::transient_key() );
			$field  = $posted['field'];
			$errors = $posted['errors'];
			$raw    = $posted['template'];
		} elseif ( '' !== $name ) {
			$field = Fields::get( $name );
			if ( ! $field ) {
				echo '<p>' . esc_html__( 'This field does not exist.', 'subtle-titles' ) . '</p>';
				return;
			}
			$raw = $field['display']['template'];
		} else {
			$field = self::new_field( $preset );
			$raw   = $field['display']['template'];
		}
		$readonly = 'code' === $field['source'];
		$original = '' !== $name ? $name : '';

		echo '<h1>' . esc_html( '' === $name ? __( 'New field', 'subtle-titles' ) : $field['label'] ) . '</h1>';
		echo '<p><a href="' . esc_url( self::url() ) . '">&larr; ' . esc_html__( 'All fields', 'subtle-titles' ) . '</a></p>';
		if ( $readonly ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'This field is defined by code (a theme or a plugin): it can be changed only there.', 'subtle-titles' ) . '</p></div>';
		}
		if ( $errors ) {
			echo '<div class="notice notice-error"><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $errors ) ) . '</li></ul></div>';
		}
		self::render_preview( $field );

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="subtle_titles_save_field">';
		echo '<input type="hidden" name="original" value="' . esc_attr( $original ) . '">';
		wp_nonce_field( 'subtle_titles_save_field' );
		echo '<fieldset ' . disabled( $readonly, true, false ) . '>';

		$tabs = array(
			'general'      => __( 'General', 'subtle-titles' ),
			'editor'       => __( 'Editor', 'subtle-titles' ),
			'display'      => __( 'Display', 'subtle-titles' ),
			'integrations' => __( 'Integrations', 'subtle-titles' ),
		);
		echo '<nav class="nav-tab-wrapper st-tabs" hidden>';
		foreach ( $tabs as $id => $label ) {
			echo '<a href="#st-tab-' . esc_attr( $id ) . '" class="nav-tab" data-st-tab="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';

		// General.
		self::tab_open( 'general', $tabs['general'] );
		self::text_row( 'name', __( 'Name', 'subtle-titles' ), $field['name'], __( 'Lowercase letters, digits and underscores. Used by the template tags, the shortcode, the block and the REST API: changing it breaks the code that uses it.', 'subtle-titles' ), 'st-code' );
		self::text_row( 'label', __( 'Label', 'subtle-titles' ), $field['label'], __( 'Shown in the editor and in the settings.', 'subtle-titles' ) );
		self::select_row( 'role', __( 'Role', 'subtle-titles' ), $field['role'], self::role_labels(), __( 'The editorial role tells the themes what the field is, whatever its name.', 'subtle-titles' ) );
		$count = Compat::count_values( array( $field['meta_key'] ) );
		self::text_row(
			'meta_key',
			__( 'Meta key', 'subtle-titles' ),
			$field['meta_key'],
			'' === $field['meta_key'] ? __( 'Any key, also one that already has values (for example _subtitle of Subtitles).', 'subtle-titles' ) : sprintf(
				/* translators: %s: number of posts. */
				__( 'Posts with a value for this key now: %s.', 'subtle-titles' ),
				number_format_i18n( $count[ $field['meta_key'] ] )
			),
			'st-code'
		);
		self::select_row( 'type', __( 'Type', 'subtle-titles' ), $field['type'], self::type_labels() );
		echo '<tr><th scope="row">' . esc_html__( 'Post types', 'subtle-titles' ) . '</th><td>';
		foreach ( self::post_types() as $type ) {
			printf(
				'<label style="margin-right:12px"><input type="checkbox" name="field[post_types][]" value="%1$s" %2$s> %3$s</label>',
				esc_attr( $type->name ),
				checked( in_array( $type->name, $field['post_types'], true ), true, false ),
				esc_html( $type->labels->singular_name )
			);
		}
		echo '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Status', 'subtle-titles' ) . '</th><td><label><input type="checkbox" name="field[enabled]" value="1" ' . checked( $field['enabled'], true, false ) . '> ' . esc_html__( 'Enabled', 'subtle-titles' ) . '</label><p class="description">' . esc_html__( 'A disabled field is neither shown nor editable, but its values stay in the posts.', 'subtle-titles' ) . '</p></td></tr>';
		self::tab_close();

		// Editor.
		self::tab_open( 'editor', $tabs['editor'] );
		self::text_row( 'placeholder', __( 'Placeholder', 'subtle-titles' ), $field['placeholder'] );
		self::text_row( 'description', __( 'Help text', 'subtle-titles' ), $field['description'], __( 'Shown under the field in the editor.', 'subtle-titles' ) );
		$longer  = '' !== $field['meta_key'] ? Compat::longer_values( $field['meta_key'], Fields::max_length( $field ) ) : array( 'count' => 0 );
		$warning = '';
		if ( $longer['count'] ) {
			$warning = sprintf(
				/* translators: 1: number of posts, 2: length in characters. */
				_n( '%1$s post has a longer value (up to %2$s characters): it is cut when the post is saved.', '%1$s posts have a longer value (up to %2$s characters): they are cut when the posts are saved.', $longer['count'], 'subtle-titles' ),
				number_format_i18n( $longer['count'] ),
				number_format_i18n( $longer['longest'] )
			);
		}
		printf(
			'<tr><th scope="row"><label for="st-max">%1$s</label></th><td><input type="number" min="0" max="100000" id="st-max" name="field[type_options][max_length]" value="%2$d" class="small-text"><p class="description">%3$s</p>%4$s</td></tr>',
			esc_html__( 'Maximum length', 'subtle-titles' ),
			(int) $field['type_options']['max_length'],
			esc_html__( 'In characters of text. 0 = the default of the type (300 for a line, 1000 for the others).', 'subtle-titles' ),
			'' === $warning ? '' : '<p class="description st-warning">' . esc_html( $warning ) . '</p>'
		);
		self::tab_close();

		// Display.
		self::tab_open( 'display', $tabs['display'] );
		$labels = self::position_labels();
		$single = array_intersect_key( $labels, array_flip( Fields::SINGLE_POSITIONS ) );
		$list   = array_intersect_key( $labels, array_flip( Fields::LIST_POSITIONS ) );
		self::select_row( 'display][single', __( 'Single post', 'subtle-titles' ), $field['display']['single'], $single, self::theme_note( $field, $field['display']['single'] ) );
		self::select_row( 'display][list', __( 'Cards and lists', 'subtle-titles' ), $field['display']['list'], $list, self::theme_note( $field, $field['display']['list'] ) . ' ' . __( 'Home, archives, search results and Query Loop blocks.', 'subtle-titles' ) );
		printf(
			'<tr><th scope="row"><label for="st-template">%1$s</label></th><td><textarea id="st-template" name="field[display][template]" rows="3" class="large-text st-code" placeholder="%2$s">%3$s</textarea><p class="description">%4$s</p></td></tr>',
			esc_html__( 'Template', 'subtle-titles' ),
			esc_attr( Render::default_template() ),
			esc_textarea( $raw ),
			esc_html__( 'Empty = the default: a paragraph, or a span inside the title of a classic theme. Placeholders: {value}, {text}, {label}, {name}, {role}, {class}, {post_id}. {value}, {text} and {label} go only between tags.', 'subtle-titles' )
		);
		self::text_row( 'display][classes', __( 'Extra classes', 'subtle-titles' ), $field['display']['classes'], __( 'Added to {class}, separated by spaces.', 'subtle-titles' ), 'st-code' );
		self::select_row( 'display][style', __( 'Style', 'subtle-titles' ), $field['display']['style'], self::style_labels() );
		self::tab_close();

		// Integrations.
		self::tab_open( 'integrations', $tabs['integrations'] );
		echo '<tr><th scope="row">' . esc_html__( 'REST API', 'subtle-titles' ) . '</th><td><label><input type="checkbox" name="field[rest_public]" value="1" ' . checked( $field['rest_public'], true, false ) . '> ' . esc_html__( 'Public: also in the public reads, and in the extra_fields property', 'subtle-titles' ) . '</label><p class="description">' . esc_html__( 'The block editor always reads and writes the field, for the users who can edit the post.', 'subtle-titles' ) . '</p></td></tr>';
		self::select_row( 'feed', __( 'Feed', 'subtle-titles' ), $field['feed'], self::feed_labels() );
		if ( Yoast::active() ) {
			self::text_row( 'seo_var', __( 'Yoast SEO variable', 'subtle-titles' ), $field['seo_var'], __( 'For example "subtitle" registers %%subtitle%% for titles and descriptions. Empty = none.', 'subtle-titles' ), 'st-code' );
		} else {
			echo '<input type="hidden" name="field[seo_var]" value="' . esc_attr( $field['seo_var'] ) . '">';
		}
		self::select_row( 'translation', __( 'Translations (Polylang, WPML)', 'subtle-titles' ), $field['translation'], self::translation_labels() );
		self::tab_close();

		echo '</fieldset>';
		if ( ! $readonly ) {
			submit_button( __( 'Save field', 'subtle-titles' ) );
		}
		echo '</form>';
	}

	/**
	 * Note next to a position drawn by the theme.
	 *
	 * @param array  $field    Field.
	 * @param string $position Position.
	 * @return string
	 */
	private static function theme_note( array $field, $position ) {
		return 'none' !== $position && Theme::renders( $field, $position ) ? __( 'Drawn by the theme: the plugin does not print it here.', 'subtle-titles' ) : '';
	}

	/**
	 * Preview on the last post with a value.
	 *
	 * @param array $field Field.
	 * @return void
	 */
	private static function render_preview( array $field ) {
		if ( '' === $field['meta_key'] || ! $field['post_types'] ) {
			return;
		}
		$posts = get_posts(
			array(
				'post_type'        => $field['post_types'],
				'post_status'      => 'publish',
				'numberposts'      => 1,
				'meta_key'         => $field['meta_key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one post, on the settings page.
				'meta_compare'     => '!=',
				'meta_value'       => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one post, on the settings page.
				'suppress_filters' => false,
			)
		);
		if ( ! $posts ) {
			return;
		}
		$position = 'none' !== $field['display']['single'] ? $field['display']['single'] : '';
		$inline   = ! wp_is_block_theme() && 0 === strpos( $position, 'title_' );
		echo '<h2>' . esc_html__( 'Preview', 'subtle-titles' ) . '</h2>';
		printf(
			/* translators: %s: post title. */
			'<p class="description">' . esc_html__( 'Saved settings, on "%s".', 'subtle-titles' ) . '</p>',
			esc_html( get_the_title( $posts[0] ) )
		);
		echo '<div class="st-preview">' . Render::html( $field, $posts[0], $position, array( 'inline' => $inline ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template is cleaned on save and the values are escaped by their type.
	}

	/**
	 * Opens a tab.
	 *
	 * @param string $id    Tab id.
	 * @param string $title Tab title.
	 * @return void
	 */
	private static function tab_open( $id, $title ) {
		echo '<section class="st-tab" id="st-tab-' . esc_attr( $id ) . '"><h2 class="st-tab-title">' . esc_html( $title ) . '</h2><table class="form-table" role="presentation">';
	}

	/**
	 * Closes a tab.
	 *
	 * @return void
	 */
	private static function tab_close() {
		echo '</table></section>';
	}

	/**
	 * A text row of the form.
	 *
	 * @param string $key         Key in field[...].
	 * @param string $label       Label.
	 * @param string $value       Value.
	 * @param string $description Help.
	 * @param string $css_class   Extra class of the input.
	 * @return void
	 */
	private static function text_row( $key, $label, $value, $description = '', $css_class = '' ) {
		$id = 'st-' . sanitize_html_class( str_replace( '][', '-', $key ) );
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" id="%1$s" name="field[%3$s]" value="%4$s" class="regular-text %5$s">%6$s</td></tr>',
			esc_attr( $id ),
			esc_html( $label ),
			esc_attr( $key ),
			esc_attr( $value ),
			esc_attr( $css_class ),
			'' !== $description ? '<p class="description">' . esc_html( $description ) . '</p>' : ''
		);
	}

	/**
	 * A select row of the form.
	 *
	 * @param string $key         Key in field[...].
	 * @param string $label       Label.
	 * @param string $value       Value.
	 * @param array  $options     Value => label.
	 * @param string $description Help.
	 * @return void
	 */
	private static function select_row( $key, $label, $value, array $options, $description = '' ) {
		$id = 'st-' . sanitize_html_class( str_replace( '][', '-', $key ) );
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td><select id="' . esc_attr( $id ) . '" name="field[' . esc_attr( $key ) . ']">';
		foreach ( $options as $option => $text ) {
			echo '<option value="' . esc_attr( $option ) . '" ' . selected( $value, $option, false ) . '>' . esc_html( $text ) . '</option>';
		}
		echo '</select>';
		if ( '' !== trim( $description ) ) {
			echo '<p class="description">' . esc_html( trim( $description ) ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * The record proposed by the form of a new field: a preset, or an empty field. For a key that already has values,
	 * the maximum length is raised to the longest of them, so that a save from the editor cuts nothing.
	 *
	 * @param string $preset Preset id, or '' for an empty field.
	 * @return array
	 */
	public static function new_field( $preset ) {
		$presets = array_merge( Fields::presets(), Fields::compat_presets() );
		$field   = isset( $presets[ $preset ] ) ? $presets[ $preset ] : Fields::normalize( array( 'post_types' => array( 'post' ) ) );
		unset( $field['plugin'] );
		$field['name'] = self::free_name( $field['name'] );
		if ( '' !== $field['meta_key'] ) {
			$longest = Compat::longer_values( $field['meta_key'] )['longest'];
			if ( $longest > Fields::max_length( $field ) ) {
				$field['type_options']['max_length'] = $longest;
			}
		}
		return $field;
	}

	/**
	 * A name not used by another field: the given one, or with a numeric suffix.
	 *
	 * @param string $name Wanted name.
	 * @return string
	 */
	private static function free_name( $name ) {
		if ( '' === $name ) {
			return '';
		}
		$taken = array_keys( Fields::all() );
		$try   = $name;
		$i     = 2;
		while ( in_array( $try, $taken, true ) ) {
			$try = $name . '_' . $i;
			++$i;
		}
		return $try;
	}

	// ---- Actions.

	/**
	 * Key of the transient that brings a rejected form back.
	 *
	 * @return string
	 */
	private static function transient_key() {
		return 'subtle_titles_form_' . get_current_user_id();
	}

	/**
	 * URL of an action on a field, with its nonce.
	 *
	 * @param string $op   toggle, up, down, delete.
	 * @param string $name Field name.
	 * @return string
	 */
	public static function action_url( $op, $name ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'subtle_titles_field_action',
					'op'     => $op,
					'field'  => $name,
				),
				admin_url( 'admin-post.php' )
			),
			'subtle_titles_' . $op . '_' . $name
		);
	}

	/**
	 * Saves a field from the form.
	 *
	 * @return void
	 */
	public static function save_field() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'subtle-titles' ), 403 );
		}
		check_admin_referer( 'subtle_titles_save_field' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- normalized by Fields::normalize().
		$raw      = isset( $_POST['field'] ) && is_array( $_POST['field'] ) ? wp_unslash( $_POST['field'] ) : array();
		$original = isset( $_POST['original'] ) ? Fields::clean_name( sanitize_text_field( wp_unslash( $_POST['original'] ) ) ) : '';
		$stored   = Fields::stored();
		$index    = null;
		foreach ( $stored as $i => $field ) {
			if ( $field['name'] === $original ) {
				$index = $i;
			}
		}
		$raw['enabled']     = ! empty( $raw['enabled'] );
		$raw['rest_public'] = ! empty( $raw['rest_public'] );
		if ( ! isset( $raw['post_types'] ) ) {
			$raw['post_types'] = array();
		}
		$template        = isset( $raw['display']['template'] ) ? (string) $raw['display']['template'] : '';
		$field           = Fields::normalize( $raw );
		$field['preset'] = self::preset_of( $field );
		$others          = array_filter(
			Fields::all(),
			static function ( $other ) use ( $original ) {
				return $other['name'] !== $original;
			}
		);
		$valid           = Fields::validate( $field, $others, $template );
		if ( is_wp_error( $valid ) ) {
			set_transient(
				self::transient_key(),
				array(
					'field'    => $field,
					'errors'   => $valid->get_error_messages(),
					'template' => $template,
				),
				300
			);
			wp_safe_redirect( '' !== $original ? self::edit_url( $original ) : self::new_url() );
			exit;
		}
		if ( null === $index ) {
			$stored[] = $field;
		} else {
			$stored[ $index ] = $field;
		}
		Fields::save_stored( $stored );
		wp_safe_redirect( self::url( array( 'st_notice' => Template::loses_markup( $template ) ? 'stripped' : 'saved' ) ) );
		exit;
	}

	/**
	 * The compatibility preset whose key a new field uses, or ''.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	private static function preset_of( array $field ) {
		foreach ( array_merge( Fields::presets(), Fields::compat_presets() ) as $id => $preset ) {
			if ( $preset['meta_key'] === $field['meta_key'] ) {
				return $id;
			}
		}
		return '';
	}

	/**
	 * Enables, disables, moves or deletes a field.
	 *
	 * @return void
	 */
	public static function field_action() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'subtle-titles' ), 403 );
		}
		$op   = isset( $_GET['op'] ) ? sanitize_key( wp_unslash( $_GET['op'] ) ) : '';
		$name = isset( $_GET['field'] ) ? Fields::clean_name( sanitize_text_field( wp_unslash( $_GET['field'] ) ) ) : '';
		check_admin_referer( 'subtle_titles_' . $op . '_' . $name );
		$stored = Fields::stored();
		$index  = array_search( $name, wp_list_pluck( $stored, 'name' ), true );
		$notice = '';
		if ( false !== $index ) {
			switch ( $op ) {
				case 'toggle':
					$stored[ $index ]['enabled'] = ! $stored[ $index ]['enabled'];
					$notice                      = $stored[ $index ]['enabled'] ? 'enabled' : 'disabled';
					break;
				case 'up':
				case 'down':
					$other = 'up' === $op ? $index - 1 : $index + 1;
					if ( isset( $stored[ $other ] ) ) {
						$swap             = $stored[ $other ];
						$stored[ $other ] = $stored[ $index ];
						$stored[ $index ] = $swap;
					}
					$notice = 'moved';
					break;
				case 'delete':
					array_splice( $stored, $index, 1 );
					$notice = 'deleted';
					break;
			}
			if ( '' !== $notice ) {
				Fields::save_stored( $stored );
			}
		}
		wp_safe_redirect( self::url( '' !== $notice ? array( 'st_notice' => $notice ) : array() ) );
		exit;
	}

	/**
	 * Saves the general settings.
	 *
	 * @return void
	 */
	public static function save_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'subtle-titles' ), 403 );
		}
		check_admin_referer( 'subtle_titles_save_settings' );
		$raw = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['settings'] ) ) : array();
		Settings::save( $raw );
		wp_safe_redirect( self::url( array( 'st_notice' => 'settings' ) ) );
		exit;
	}
}
