<?php
/**
 * Cleanup when the plugin is deleted.
 *
 * The options of the plugin are always removed. The values of the fields are content: they are deleted only when the
 * administrator turned on "Also delete the values of the fields" in the settings, and only for the fields of the
 * settings page whose key no other field of that page still uses.
 *
 * @package SubtleTitles
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Cleans the current site.
 *
 * @return void
 */
function subtle_titles_uninstall_site() {
	$settings = get_option( 'subtle_titles_settings' );
	$fields   = get_option( 'subtle_titles_fields' );
	if ( is_array( $settings ) && ! empty( $settings['delete_data'] ) && is_array( $fields ) ) {
		$keys = array();
		foreach ( $fields as $field ) {
			if ( is_array( $field ) && isset( $field['meta_key'] ) && is_string( $field['meta_key'] ) && '' !== $field['meta_key'] ) {
				$keys[] = $field['meta_key'];
			}
		}
		foreach ( array_unique( $keys ) as $key ) {
			delete_post_meta_by_key( $key );
		}
	}
	delete_option( 'subtle_titles_fields' );
	delete_option( 'subtle_titles_settings' );
}

if ( is_multisite() ) {
	$subtle_titles_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $subtle_titles_sites as $subtle_titles_site_id ) {
		switch_to_blog( $subtle_titles_site_id );
		subtle_titles_uninstall_site();
		restore_current_blog();
	}
} else {
	subtle_titles_uninstall_site();
}
