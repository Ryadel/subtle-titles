<?php
/**
 * WP-CLI commands.
 *
 * @package SubtleTitles
 */

namespace Ryadel\SubtleTitles;

defined( 'ABSPATH' ) || exit;

/**
 * Manages the editorial fields of Subtle Titles.
 */
class CLI {

	/**
	 * Lists the fields.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : table, json, csv, yaml.
	 * ---
	 * default: table
	 * ---
	 *
	 * @subcommand list
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 * @return void
	 */
	public function list_( $args, $assoc_args ) {
		$rows   = array();
		$counts = Compat::count_values( wp_list_pluck( Fields::all(), 'meta_key' ) );
		foreach ( Fields::all() as $field ) {
			$rows[] = array(
				'name'       => $field['name'],
				'label'      => $field['label'],
				'meta_key'   => $field['meta_key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a column, not a query.
				'type'       => $field['type'],
				'post_types' => implode( ',', $field['post_types'] ),
				'values'     => $counts[ $field['meta_key'] ],
				'enabled'    => $field['enabled'] ? 'yes' : 'no',
				'source'     => $field['source'],
			);
		}
		\WP_CLI\Utils\format_items( isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table', $rows, array( 'name', 'label', 'meta_key', 'type', 'post_types', 'values', 'enabled', 'source' ) );
	}

	/**
	 * Copies (or moves) the values of a meta key into a field. Existing values of the field are never overwritten.
	 *
	 * ## OPTIONS
	 *
	 * --from=<meta_key>
	 * : Meta key to read, for example _subtitle.
	 *
	 * --to=<field>
	 * : Name of the destination field.
	 *
	 * [--move]
	 * : Delete the source value after a successful copy (and when the field already had the same value).
	 *
	 * [--dry-run]
	 * : Count what would happen, without writing.
	 *
	 * ## EXAMPLES
	 *
	 *     wp subtle-titles migrate --from=wps_subtitle --to=subtitle --dry-run
	 *     wp subtle-titles migrate --from=_subtitle --to=subtitle --move
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Options.
	 * @return void
	 */
	public function migrate( $args, $assoc_args ) {
		$result = self::run_migration(
			isset( $assoc_args['from'] ) ? (string) $assoc_args['from'] : '',
			isset( $assoc_args['to'] ) ? (string) $assoc_args['to'] : '',
			! empty( $assoc_args['move'] ),
			! empty( $assoc_args['dry-run'] )
		);
		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}
		\WP_CLI::success(
			sprintf(
				'%s copied: %d, skipped (empty after cleaning): %d, conflicts (the field already had another value): %d, already equal: %d, sources deleted: %d.',
				! empty( $assoc_args['dry-run'] ) ? 'Dry run.' : 'Done.',
				$result['copied'],
				$result['skipped'],
				$result['conflicts'],
				$result['equal'],
				$result['deleted']
			)
		);
	}

	/**
	 * The migration, without output (also used by the tests).
	 *
	 * @param string $from    Source meta key.
	 * @param string $to      Destination field name.
	 * @param bool   $move    Whether to delete the source values copied or already equal.
	 * @param bool   $dry_run Whether to only count.
	 * @return array|\WP_Error Counts: copied, skipped, conflicts, equal, deleted.
	 */
	public static function run_migration( $from, $to, $move, $dry_run ) {
		global $wpdb;
		$field = Fields::get( $to );
		$from  = Fields::clean_meta_key( $from );
		if ( ! $field ) {
			return new \WP_Error( 'subtle_titles_no_field', sprintf( 'There is no field named "%s".', $to ) );
		}
		if ( '' === $from || $from === $field['meta_key'] ) {
			return new \WP_Error( 'subtle_titles_bad_source', 'The source key must be different from the key of the field.' );
		}
		$counts = array(
			'copied'    => 0,
			'skipped'   => 0,
			'conflicts' => 0,
			'equal'     => 0,
			'deleted'   => 0,
		);
		$type   = Fields::type( $field );
		$max    = Fields::max_length( $field );
		$last   = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- batches of a one-off command.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND pm.post_id > %d AND p.post_type <> 'revision' ORDER BY pm.post_id ASC LIMIT 500", $from, $last ) );
			foreach ( $rows as $row ) {
				$post_id = (int) $row->post_id;
				$last    = $post_id;
				$value   = $type->sanitize( maybe_unserialize( $row->meta_value ), $max );
				$current = get_post_meta( $post_id, $field['meta_key'], true );
				$current = is_scalar( $current ) ? (string) $current : '';
				$remove  = false;
				if ( '' === $value ) {
					++$counts['skipped'];
				} elseif ( '' === $current ) {
					++$counts['copied'];
					$remove = true;
					if ( ! $dry_run ) {
						update_post_meta( $post_id, $field['meta_key'], wp_slash( $value ) );
					}
				} elseif ( $current === $value ) {
					++$counts['equal'];
					$remove = true;
				} else {
					++$counts['conflicts'];
				}
				if ( $move && $remove ) {
					++$counts['deleted'];
					if ( ! $dry_run ) {
						delete_post_meta( $post_id, $from );
					}
				}
			}
			$batch = count( $rows );
		} while ( 500 === $batch );
		return $counts;
	}
}
