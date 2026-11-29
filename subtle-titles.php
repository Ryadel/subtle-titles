<?php
/**
 * Plugin Name:       Subtle Titles
 * Plugin URI:        https://github.com/Ryadel/subtle-titles
 * Description:       Editorial fields for your posts: kicker, subtitle, summary, epilogue or your own, shown without writing code. Reads the data of Subtitles, WP Subtitle, Secondary Title and KIA Subtitle.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            Ryadel
 * Author URI:        https://www.ryadel.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       subtle-titles
 * Domain Path:       /languages
 *
 * @package SubtleTitles
 */

/*
This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.
*/

defined( 'ABSPATH' ) || exit;

const SUBTLE_TITLES_VERSION = '0.1.0';
const SUBTLE_TITLES_FILE    = __FILE__;

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Ryadel\\SubtleTitles\\';
		if ( 0 === strpos( $class_name, $prefix ) ) {
			$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	}
);

require __DIR__ . '/includes/functions.php';

Ryadel\SubtleTitles\Plugin::boot();
