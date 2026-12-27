<?php
/**
 * Plugin Name:       Melanie Mattsson Accessibility Check
 * Plugin URI:        https://melaniemattsson.org/wordpress-plugins-for-authors/
 * Description:       Finds common accessibility problems in your posts and pages, explains them in plain language, and writes an accessibility statement in English, Swedish, Norwegian, Danish or Finnish.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Melanie Mattsson
 * Author URI:        https://melaniemattsson.org/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       melanie-mattsson-accessibility-check
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MMACC_VERSION', '1.0.1' );
define( 'MMACC_FILE', __FILE__ );
define( 'MMACC_DIR', plugin_dir_path( __FILE__ ) );
define( 'MMACC_URL', plugin_dir_url( __FILE__ ) );

require_once MMACC_DIR . 'includes/checker.php';
require_once MMACC_DIR . 'includes/scanner.php';
require_once MMACC_DIR . 'includes/statement.php';
require_once MMACC_DIR . 'includes/admin.php';
require_once MMACC_DIR . 'includes/metabox.php';
require_once MMACC_DIR . 'includes/cleanup.php';

register_uninstall_hook( __FILE__, 'mmacc_uninstall_cleanup' );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=mmacc' ) ) . '">' . esc_html__( 'Open', 'melanie-mattsson-accessibility-check' ) . '</a>' );
	return $links;
} );
