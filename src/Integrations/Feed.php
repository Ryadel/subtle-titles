<?php
/**
 * Fields in the feeds.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles\Integrations;

use Ryadel\SubtleTitles\Fields;
use Ryadel\SubtleTitles\Render;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the fields to the content, the excerpt or the title of the feed items, as each field asks.
 */
final class Feed {

	/** Separator between the title and a field appended to it. */
	const SEPARATOR = ' — ';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_filter( 'the_content_feed', array( __CLASS__, 'content' ) );
		add_filter( 'the_excerpt_rss', array( __CLASS__, 'excerpt' ) );
		// Before the default filters strip and escape the title.
		add_filter( 'the_title_rss', array( __CLASS__, 'title' ), 5 );
	}

	/**
	 * Fields before and after the content of a feed item.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function content( $content ) {
		$post = get_post();
		if ( ! $post ) {
			return $content;
		}
		$before = '';
		$after  = '';
		foreach ( self::fields( $post, array( 'content_before', 'content_after' ) ) as $field ) {
			$html = '<p>' . Render::value( $field, $post ) . '</p>';
			if ( 'content_before' === $field['feed'] ) {
				$before .= $html;
			} else {
				$after .= $html;
			}
		}
		return $before . $content . $after;
	}

	/**
	 * Fields before and after the excerpt of a feed item, as plain text.
	 *
	 * @param string $excerpt Excerpt.
	 * @return string
	 */
	public static function excerpt( $excerpt ) {
		$post = get_post();
		if ( ! $post ) {
			return $excerpt;
		}
		foreach ( self::fields( $post, array( 'content_before', 'content_after' ) ) as $field ) {
			$text    = esc_html( Render::text( $field, $post ) );
			$excerpt = 'content_before' === $field['feed'] ? $text . ' ' . $excerpt : $excerpt . ' ' . $text;
		}
		return $excerpt;
	}

	/**
	 * Fields appended to the title of a feed item, as plain text.
	 *
	 * @param string $title Title.
	 * @return string
	 */
	public static function title( $title ) {
		$post = get_post();
		if ( ! $post ) {
			return $title;
		}
		foreach ( self::fields( $post, array( 'title' ) ) as $field ) {
			$title .= self::SEPARATOR . Render::text( $field, $post );
		}
		return $title;
	}

	/**
	 * Enabled fields of a post with a value and a feed position among the given ones.
	 *
	 * @param \WP_Post $post      Post.
	 * @param string[] $positions Feed positions.
	 * @return array[]
	 */
	private static function fields( \WP_Post $post, array $positions ) {
		return array_filter(
			Fields::enabled( $post->post_type ),
			static function ( $field ) use ( $post, $positions ) {
				return in_array( $field['feed'], $positions, true ) && Render::has( $field, $post );
			}
		);
	}
}
