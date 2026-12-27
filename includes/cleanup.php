<?php
/**
 * Clean up when the plugin is deleted.
 *
 * @package Melanie_Mattsson_Accessibility_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Remove all options and post meta the plugin saved. The statement page itself is kept. */
function mmacc_uninstall_cleanup() {
	foreach ( array( 'mmacc_statement', 'mmacc_last_scan', 'mmacc_pro' ) as $option ) {
		delete_option( $option );
	}
	foreach ( array( '_mmacc_issues', '_mmacc_errors', '_mmacc_warnings', '_mmacc_notices', '_mmacc_scanned', '_mmacc_ignored', '_mmacc_page_issues' ) as $key ) {
		delete_post_meta_by_key( $key );
	}
	wp_clear_scheduled_hook( 'mmacc_weekly' );
	wp_clear_scheduled_hook( 'mmacc_review_reminder' );
}
