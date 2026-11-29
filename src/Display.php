<?php
/**
 * Automatic positions on the front end.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the fields around the title, the content and the excerpt, in classic and block themes.
 *
 * Classic themes have no hook above or below the title: the fields go inside the title text (the_title), as inline
 * elements. Block themes get real elements around the Post Title and Post Excerpt blocks.
 */
final class Display {

	/** Style handle. */
	const STYLE = 'subtle-titles';

	/**
	 * Content positions already printed, by post ID, so a field is not printed twice when the content is filtered
	 * again.
	 *
	 * @var array
	 */
	private static $printed = array();

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register_style' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_style' ) );
		add_filter( 'the_title', array( __CLASS__, 'filter_title' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 20 );
		add_filter( 'the_excerpt', array( __CLASS__, 'filter_excerpt' ), 20 );
		add_filter( 'render_block_core/post-title', array( __CLASS__, 'filter_title_block' ), 10, 3 );
		add_filter( 'render_block_core/post-excerpt', array( __CLASS__, 'filter_excerpt_block' ), 10, 3 );
	}

	/**
	 * Registers the stylesheet.
	 *
	 * @return void
	 */
	public static function register_style() {
		wp_register_style( self::STYLE, Plugin::url( 'css/subtle-titles.css' ), array(), Plugin::asset_version( 'css/subtle-titles.css' ) );
	}

	/**
	 * Whether the stylesheet may be loaded.
	 *
	 * @return bool
	 */
	public static function styles_enabled() {
		return (bool) Settings::get( 'load_styles' ) && Theme::styles_allowed();
	}

	/**
	 * Loads the stylesheet in the head when an enabled field has a style and an automatic position that the theme
	 * does not draw by itself.
	 *
	 * @return void
	 */
	public static function enqueue_style() {
		if ( ! self::styles_enabled() ) {
			return;
		}
		foreach ( Fields::enabled() as $field ) {
			if ( 'none' === $field['display']['style'] ) {
				continue;
			}
			foreach ( array( $field['display']['single'], $field['display']['list'] ) as $position ) {
				if ( 'none' !== $position && ! Theme::renders( $field, $position ) ) {
					wp_enqueue_style( self::STYLE );
					return;
				}
			}
		}
	}

	/**
	 * Loads the stylesheet when a field with a style is printed (blocks, shortcodes, template tags).
	 *
	 * @param array $field Field record.
	 * @return void
	 */
	public static function need_style( array $field ) {
		if ( 'none' !== $field['display']['style'] && self::styles_enabled() && ! wp_style_is( self::STYLE ) ) {
			wp_enqueue_style( self::STYLE );
		}
	}

	/**
	 * Whether the current request prints fields automatically.
	 *
	 * @return bool
	 */
	public static function front_context() {
		return ! is_admin() && ! is_feed() && ! wp_is_json_request() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! is_embed();
	}

	/**
	 * Whether a post is the one of the current single page.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_single_post( $post_id ) {
		return is_singular() && (int) get_queried_object_id() === (int) $post_id;
	}

	/**
	 * Markup of the fields of a post for a position, in their order.
	 *
	 * @param \WP_Post $post     Post.
	 * @param string   $position Position.
	 * @param bool     $inline   Whether the default template must be inline.
	 * @return string
	 */
	public static function fields_html( \WP_Post $post, $position, $inline = false ) {
		$key  = 0 === strpos( $position, 'list_' ) ? 'list' : 'single';
		$html = '';
		foreach ( Fields::enabled( $post->post_type ) as $field ) {
			if ( $field['display'][ $key ] !== $position || Theme::renders( $field, $position, $post ) ) {
				continue;
			}
			$markup = Render::html( $field, $post, $position, array( 'inline' => $inline ) );
			if ( '' !== $markup ) {
				self::need_style( $field );
				$html .= $markup;
			}
		}
		return $html;
	}

	/**
	 * Classic themes: fields before, inside or after the text of the title of the current post of the loop.
	 *
	 * @param string $title   Title.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public static function filter_title( $title, $post_id = 0 ) {
		if ( wp_is_block_theme() || ! self::front_context() || ! in_the_loop() || ! $post_id || (int) get_the_ID() !== (int) $post_id ) {
			return $title;
		}
		$post = get_post( $post_id );
		if ( ! $post ) {
			return $title;
		}
		$prefix = self::is_single_post( $post_id ) && is_main_query() ? '' : 'list_';
		return self::fields_html( $post, $prefix . 'title_before', true )
			. $title
			. self::fields_html( $post, $prefix . 'title_inside', true )
			. self::fields_html( $post, $prefix . 'title_after', true );
	}

	/**
	 * Fields before and after the content of the current single post.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function filter_content( $content ) {
		$post = get_post();
		if ( ! $post || ! self::front_context() || ! in_the_loop() || ! self::is_single_post( $post->ID ) || ! is_main_query() || isset( self::$printed[ $post->ID ] ) ) {
			return $content;
		}
		$before = self::fields_html( $post, 'content_before' );
		$after  = self::fields_html( $post, 'content_after' );
		if ( '' !== $before || '' !== $after ) {
			self::$printed[ $post->ID ] = true;
		}
		return $before . $content . $after;
	}

	/**
	 * Classic themes: fields before and after the excerpt of the current post of a list.
	 *
	 * @param string $excerpt Excerpt.
	 * @return string
	 */
	public static function filter_excerpt( $excerpt ) {
		$post = get_post();
		if ( wp_is_block_theme() || ! $post || ! self::front_context() || ! in_the_loop() || self::is_single_post( $post->ID ) ) {
			return $excerpt;
		}
		return self::fields_html( $post, 'list_excerpt_before' ) . $excerpt . self::fields_html( $post, 'list_excerpt_after' );
	}

	/**
	 * Block themes: fields around the Post Title block, or inside its heading.
	 *
	 * @param string    $content  Rendered block.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 * @return string
	 */
	public static function filter_title_block( $content, $block, $instance = null ) {
		$post = self::block_post( $instance );
		if ( ! $post || '' === trim( (string) $content ) || ! self::front_context() ) {
			return $content;
		}
		$prefix = self::is_single_post( $post->ID ) && ! isset( $instance->context['queryId'] ) ? '' : 'list_';
		$inside = self::fields_html( $post, $prefix . 'title_inside', true );
		if ( '' !== $inside ) {
			$content = preg_replace( '#(</(?:h[1-6]|p|div)>)\s*$#', $inside . '$1', $content, 1 );
		}
		return self::fields_html( $post, $prefix . 'title_before' ) . $content . self::fields_html( $post, $prefix . 'title_after' );
	}

	/**
	 * Block themes: fields around the Post Excerpt block of a list.
	 *
	 * @param string    $content  Rendered block.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 * @return string
	 */
	public static function filter_excerpt_block( $content, $block, $instance = null ) {
		$post = self::block_post( $instance );
		if ( ! $post || ! self::front_context() || ( self::is_single_post( $post->ID ) && ! isset( $instance->context['queryId'] ) ) ) {
			return $content;
		}
		return self::fields_html( $post, 'list_excerpt_before' ) . $content . self::fields_html( $post, 'list_excerpt_after' );
	}

	/**
	 * The post of a block, from its context.
	 *
	 * @param \WP_Block|null $instance Block instance.
	 * @return \WP_Post|null
	 */
	private static function block_post( $instance ) {
		if ( ! $instance instanceof \WP_Block || empty( $instance->context['postId'] ) ) {
			return null;
		}
		return get_post( (int) $instance->context['postId'] );
	}

	/**
	 * Forgets the content already printed (for the tests and long-running processes).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$printed = array();
	}
}
