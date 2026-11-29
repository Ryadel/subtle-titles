<?php
/**
 * The fields: records saved in an option, plus the fields defined by code.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, normalizes and validates the field records.
 */
final class Fields {

	/** Option with the fields created in the settings (ordered list). */
	const OPTION = 'subtle_titles_fields';

	/** Version of the record format. */
	const SCHEMA = 1;

	/** Editorial roles. */
	const ROLES = array( 'kicker', 'subtitle', 'summary', 'epilogue', 'none' );

	/** Field types and their classes. */
	const TYPES = array(
		'line'      => Types\Line::class,
		'paragraph' => Types\Paragraph::class,
		'rich'      => Types\Rich::class,
	);

	/** Positions on the page of a single post. */
	const SINGLE_POSITIONS = array( 'none', 'title_before', 'title_inside', 'title_after', 'content_before', 'content_after' );

	/** Positions in cards and lists. */
	const LIST_POSITIONS = array( 'none', 'list_title_before', 'list_title_inside', 'list_title_after', 'list_excerpt_before', 'list_excerpt_after' );

	/** Preset styles. */
	const STYLES = array( 'none', 'kicker', 'subtitle', 'epilogue' );

	/** Positions in the feed. */
	const FEED_POSITIONS = array( 'none', 'content_before', 'content_after', 'title' );

	/** Translation modes. */
	const TRANSLATION = array( 'translate', 'copy', 'sync' );

	/**
	 * Normalized fields by name, or null when they must be read again.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Type objects by type name.
	 *
	 * @var Types\Field_Type[]
	 */
	private static $types = array();

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
		add_action( 'delete_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
		add_action( 'switch_blog', array( __CLASS__, 'flush' ) );
	}

	/**
	 * Forgets the fields read so far.
	 *
	 * @return void
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Every field, enabled or not, by name: first those of the settings, in their order, then those defined by code.
	 *
	 * @return array[]
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$fields = array();
		foreach ( self::stored() as $field ) {
			$fields[ $field['name'] ] = $field;
		}
		/**
		 * Fields defined by code (a theme or a plugin). Each entry is a field record (see the documentation of the
		 * plugin); they are shown read-only in the settings. A name already used by the settings is ignored.
		 *
		 * @param array[] $fields Field records.
		 */
		$code = apply_filters( 'subtle_titles_fields', array() );
		foreach ( (array) $code as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$field = self::normalize( $field, 'code' );
			if ( '' === $field['name'] || '' === $field['meta_key'] || isset( $fields[ $field['name'] ] ) || self::key_taken( $field['meta_key'], $fields ) ) {
				continue;
			}
			$fields[ $field['name'] ] = $field;
		}
		// Themes add their fields after the plugins are loaded: keep the result only from then on.
		if ( did_action( 'after_setup_theme' ) ) {
			self::$cache = $fields;
		}
		return $fields;
	}

	/**
	 * Enabled fields, optionally only those of a post type.
	 *
	 * @param string $post_type Post type, or '' for all.
	 * @return array[]
	 */
	public static function enabled( $post_type = '' ) {
		return array_filter(
			self::all(),
			static function ( $field ) use ( $post_type ) {
				return $field['enabled'] && ( '' === $post_type || in_array( $post_type, $field['post_types'], true ) );
			}
		);
	}

	/**
	 * A field by name.
	 *
	 * @param string $name Field name.
	 * @return array|null
	 */
	public static function get( $name ) {
		$all = self::all();
		return isset( $all[ $name ] ) ? $all[ $name ] : null;
	}

	/**
	 * The field that uses a meta key.
	 *
	 * @param string $meta_key Meta key.
	 * @return array|null
	 */
	public static function by_meta_key( $meta_key ) {
		foreach ( self::all() as $field ) {
			if ( $field['meta_key'] === $meta_key ) {
				return $field;
			}
		}
		return null;
	}

	/**
	 * Fields of the settings, normalized, in their order.
	 *
	 * @return array[]
	 */
	public static function stored() {
		$list   = get_option( self::OPTION, array() );
		$fields = array();
		foreach ( is_array( $list ) ? $list : array() as $field ) {
			if ( is_array( $field ) ) {
				$field = self::normalize( $field );
				if ( '' !== $field['name'] && ! isset( $fields[ $field['name'] ] ) ) {
					$fields[ $field['name'] ] = $field;
				}
			}
		}
		return array_values( $fields );
	}

	/**
	 * Saves the fields of the settings.
	 *
	 * @param array[] $fields Normalized fields, in their order.
	 * @return void
	 */
	public static function save_stored( array $fields ) {
		$list = array();
		foreach ( $fields as $field ) {
			$field = self::normalize( $field );
			unset( $field['source'] );
			$list[] = $field;
		}
		update_option( self::OPTION, $list, true );
		self::flush();
	}

	/**
	 * Default record.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'schema'       => self::SCHEMA,
			'name'         => '',
			'label'        => '',
			'role'         => 'none',
			'meta_key'     => '', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a field property, not a query.
			'type'         => 'line',
			'type_options' => array( 'max_length' => 0 ),
			'post_types'   => array( 'post' ),
			'placeholder'  => '',
			'description'  => '',
			'display'      => array(
				'single'   => 'none',
				'list'     => 'none',
				'template' => '',
				'classes'  => '',
				'style'    => 'none',
			),
			'rest_public'  => false,
			'feed'         => 'none',
			'seo_var'      => '',
			'translation'  => 'translate',
			'enabled'      => true,
			'preset'       => '',
			'source'       => 'option',
		);
	}

	/**
	 * A record with every property, in its type. Unknown values fall back to the defaults; nothing is rejected here
	 * (see validate()).
	 *
	 * @param array  $field  Raw record.
	 * @param string $source 'option' (settings) or 'code'.
	 * @return array
	 */
	public static function normalize( array $field, $source = 'option' ) {
		$defaults = self::defaults();
		$display  = isset( $field['display'] ) && is_array( $field['display'] ) ? $field['display'] : array();
		$options  = isset( $field['type_options'] ) && is_array( $field['type_options'] ) ? $field['type_options'] : array();
		$pick     = static function ( $value, array $allowed, $fallback ) {
			return in_array( $value, $allowed, true ) ? $value : $fallback;
		};
		$string   = static function ( $key ) use ( $field ) {
			return isset( $field[ $key ] ) && is_scalar( $field[ $key ] ) ? trim( (string) $field[ $key ] ) : '';
		};

		$post_types = isset( $field['post_types'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) $field['post_types'] ) ) ) ) : $defaults['post_types'];

		return array(
			'schema'       => self::SCHEMA,
			'name'         => self::clean_name( $string( 'name' ) ),
			'label'        => sanitize_text_field( $string( 'label' ) ),
			'role'         => $pick( $string( 'role' ), self::ROLES, 'none' ),
			'meta_key'     => self::clean_meta_key( $string( 'meta_key' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a field property, not a query.
			'type'         => $pick( $string( 'type' ), array_keys( self::TYPES ), 'line' ),
			'type_options' => array( 'max_length' => isset( $options['max_length'] ) ? max( 0, min( 100000, (int) $options['max_length'] ) ) : 0 ),
			'post_types'   => $post_types,
			'placeholder'  => sanitize_text_field( $string( 'placeholder' ) ),
			'description'  => sanitize_text_field( $string( 'description' ) ),
			'display'      => array(
				'single'   => $pick( isset( $display['single'] ) ? $display['single'] : '', self::SINGLE_POSITIONS, 'none' ),
				'list'     => $pick( isset( $display['list'] ) ? $display['list'] : '', self::LIST_POSITIONS, 'none' ),
				'template' => isset( $display['template'] ) && is_string( $display['template'] ) ? Template::sanitize( $display['template'] ) : '',
				'classes'  => isset( $display['classes'] ) && is_string( $display['classes'] ) ? self::clean_classes( $display['classes'] ) : '',
				'style'    => $pick( isset( $display['style'] ) ? $display['style'] : '', self::STYLES, 'none' ),
			),
			'rest_public'  => ! empty( $field['rest_public'] ),
			'feed'         => $pick( $string( 'feed' ), self::FEED_POSITIONS, 'none' ),
			'seo_var'      => self::clean_name( $string( 'seo_var' ) ),
			'translation'  => $pick( $string( 'translation' ), self::TRANSLATION, 'translate' ),
			'enabled'      => ! isset( $field['enabled'] ) || (bool) $field['enabled'],
			'preset'       => sanitize_key( $string( 'preset' ) ),
			'source'       => 'code' === $source ? 'code' : 'option',
		);
	}

	/**
	 * Checks a normalized record against the other fields.
	 *
	 * @param array   $field    Normalized record.
	 * @param array[] $others   The other fields (the one being edited excluded).
	 * @param string  $raw_template Template as typed, before sanitizing, to report what was removed.
	 * @return \WP_Error|true
	 */
	public static function validate( array $field, array $others, $raw_template = null ) {
		$errors = new \WP_Error();
		if ( '' === $field['name'] ) {
			$errors->add( 'name', __( 'The name is required: lowercase letters, digits and underscores.', 'subtle-titles' ) );
		} else {
			foreach ( $others as $other ) {
				if ( $other['name'] === $field['name'] ) {
					$errors->add( 'name', __( 'Another field already has this name.', 'subtle-titles' ) );
					break;
				}
			}
		}
		if ( '' === $field['label'] ) {
			$errors->add( 'label', __( 'The label is required.', 'subtle-titles' ) );
		}
		if ( '' === $field['meta_key'] ) {
			$errors->add( 'meta_key', __( 'The meta key is required.', 'subtle-titles' ) );
		} elseif ( self::is_reserved_key( $field['meta_key'] ) ) {
			$errors->add( 'meta_key', __( 'This meta key belongs to WordPress or to another plugin and cannot be used.', 'subtle-titles' ) );
		} elseif ( self::key_taken( $field['meta_key'], $others ) ) {
			$errors->add( 'meta_key', __( 'Another field already uses this meta key.', 'subtle-titles' ) );
		}
		if ( ! $field['post_types'] ) {
			$errors->add( 'post_types', __( 'Choose at least one post type.', 'subtle-titles' ) );
		}
		if ( null !== $raw_template && '' !== trim( $raw_template ) ) {
			$problem = Template::problem( $raw_template );
			if ( '' !== $problem ) {
				$errors->add( 'template', $problem );
			}
		}
		return $errors->has_errors() ? $errors : true;
	}

	/**
	 * The type object of a field or of a type name.
	 *
	 * @param array|string $field Field record or type name.
	 * @return Types\Field_Type
	 */
	public static function type( $field ) {
		$name = is_array( $field ) ? $field['type'] : (string) $field;
		if ( ! isset( self::TYPES[ $name ] ) ) {
			$name = 'line';
		}
		if ( ! isset( self::$types[ $name ] ) ) {
			$class                = self::TYPES[ $name ];
			self::$types[ $name ] = new $class();
		}
		return self::$types[ $name ];
	}

	/**
	 * Maximum length of the values of a field.
	 *
	 * @param array $field Field record.
	 * @return int
	 */
	public static function max_length( array $field ) {
		$max = (int) $field['type_options']['max_length'];
		return $max > 0 ? $max : self::type( $field )->default_max_length();
	}

	/**
	 * Presets: fields ready to create, then editable.
	 *
	 * @return array[] Records by preset id.
	 */
	public static function presets() {
		$presets = array(
			'kicker'   => array(
				'name'     => 'kicker',
				'label'    => __( 'Kicker', 'subtle-titles' ),
				'role'     => 'kicker',
				'meta_key' => '_subtle_titles_kicker', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a field property, not a query.
				'type'     => 'line',
				'display'  => array(
					'single' => 'title_before',
					'style'  => 'kicker',
				),
			),
			'subtitle' => array(
				'name'     => 'subtitle',
				'label'    => __( 'Subtitle', 'subtle-titles' ),
				'role'     => 'subtitle',
				'meta_key' => '_subtle_titles_subtitle', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a field property, not a query.
				'type'     => 'line',
				'display'  => array(
					'single' => 'title_after',
					'style'  => 'subtitle',
				),
			),
			'summary'  => array(
				'name'     => 'summary',
				'label'    => __( 'Summary', 'subtle-titles' ),
				'role'     => 'summary',
				'meta_key' => '_subtle_titles_summary', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a field property, not a query.
				'type'     => 'paragraph',
				'display'  => array(
					'single' => 'title_after',
					'style'  => 'subtitle',
				),
			),
			'epilogue' => array(
				'name'     => 'epilogue',
				'label'    => __( 'Epilogue', 'subtle-titles' ),
				'role'     => 'epilogue',
				'meta_key' => '_subtle_titles_epilogue', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a field property, not a query.
				'type'     => 'rich',
				'display'  => array(
					'single' => 'content_after',
					'style'  => 'epilogue',
				),
			),
		);
		foreach ( $presets as $id => $preset ) {
			$preset['preset'] = $id;
			$presets[ $id ]   = self::normalize( $preset );
		}
		return $presets;
	}

	/**
	 * Compatibility presets: a Subtitle that reads and writes the key of another plugin.
	 *
	 * @return array[] Records by preset id, each with the extra keys 'plugin' (name) and 'detect' (callable: whether
	 *                 that plugin is active).
	 */
	public static function compat_presets() {
		$plugins = array(
			'subtitles'       => array( 'Subtitles', '_subtitle' ),
			'wp_subtitle'     => array( 'WP Subtitle', 'wps_subtitle' ),
			'secondary_title' => array( 'Secondary Title', '_secondary_title' ),
			'kia_subtitle'    => array( 'KIA Subtitle', 'kia_subtitle' ),
		);
		$presets = array();
		foreach ( $plugins as $id => $plugin ) {
			$preset = array(
				'name'     => 'subtitle',
				'label'    => __( 'Subtitle', 'subtle-titles' ),
				'role'     => 'subtitle',
				'meta_key' => $plugin[1], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a field property, not a query.
				'type'     => 'line',
				'preset'   => $id,
				'display'  => array(
					'single' => 'title_after',
					'style'  => 'subtitle',
				),
			);
			if ( 'subtitles' === $id ) {
				// The post types of Subtitles, and markup that keeps the CSS of themes made for it working.
				$preset['post_types']          = Compat::subtitles_post_types();
				$preset['display']['template'] = '<span class="entry-subtitle {class}">{value}</span>';
			}
			$presets[ $id ]           = self::normalize( $preset );
			$presets[ $id ]['plugin'] = $plugin[0];
		}
		return $presets;
	}

	/**
	 * Meta keys that no field may use.
	 *
	 * @return string[] Exact keys, or prefixes ending with '*'.
	 */
	public static function reserved_keys() {
		$keys = array( '_wp_*', '_edit_*', '_thumbnail_id', '_menu_item_*', '_pingme', '_encloseme', '_oembed_*' );
		/**
		 * Meta keys that no field may use, exact or as prefixes ending with '*'.
		 *
		 * @param string[] $keys Reserved keys.
		 */
		return (array) apply_filters( 'subtle_titles_reserved_meta_keys', $keys );
	}

	/**
	 * Whether a meta key is reserved.
	 *
	 * @param string $meta_key Meta key.
	 * @return bool
	 */
	public static function is_reserved_key( $meta_key ) {
		foreach ( self::reserved_keys() as $reserved ) {
			$reserved = (string) $reserved;
			if ( '*' === substr( $reserved, -1 ) ? 0 === strpos( $meta_key, substr( $reserved, 0, -1 ) ) : $meta_key === $reserved ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether one of the fields uses a meta key.
	 *
	 * @param string  $meta_key Meta key.
	 * @param array[] $fields   Fields.
	 * @return bool
	 */
	private static function key_taken( $meta_key, array $fields ) {
		foreach ( $fields as $field ) {
			if ( $field['meta_key'] === $meta_key ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Name of a field: lowercase letters, digits, underscores.
	 *
	 * @param string $name Raw name.
	 * @return string
	 */
	public static function clean_name( $name ) {
		return substr( (string) preg_replace( '/[^a-z0-9_]/', '', strtolower( $name ) ), 0, 64 );
	}

	/**
	 * Meta key: printable ASCII without spaces, at most 255 characters.
	 *
	 * @param string $key Raw key.
	 * @return string
	 */
	public static function clean_meta_key( $key ) {
		return substr( (string) preg_replace( '/[^A-Za-z0-9_\-\.:]/', '', $key ), 0, 255 );
	}

	/**
	 * Extra CSS classes, separated by spaces.
	 *
	 * @param string $classes Raw classes.
	 * @return string
	 */
	public static function clean_classes( $classes ) {
		return implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', $classes ) ) ) );
	}
}
