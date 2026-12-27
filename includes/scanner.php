<?php
/**
 * Scans posts and pages and stores what was found.
 *
 * @package Melanie_Mattsson_Accessibility_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Post types that are scanned: all public types that have an editor, except attachments. */
function mmacc_post_types() {
	$types = array();
	foreach ( get_post_types( array( 'public' => true ), 'names' ) as $type ) {
		if ( 'attachment' !== $type && post_type_supports( $type, 'editor' ) ) {
			$types[] = $type;
		}
	}
	return (array) apply_filters( 'mmacc_post_types', $types );
}

/** The HTML a visitor sees for a post's content (blocks and shortcodes rendered). */
function mmacc_render_content( WP_Post $post ) {
	$saved_post = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
	setup_postdata( $post );
	ob_start();
	$html = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
	ob_end_clean();
	$GLOBALS['post'] = $saved_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	if ( $saved_post instanceof WP_Post ) {
		setup_postdata( $saved_post );
	}
	return (string) apply_filters( 'mmacc_rendered_content', $html, $post );
}

/** A stable key for one problem, used to ignore it. */
function mmacc_issue_key( array $issue ) {
	return substr( md5( $issue['code'] . '|' . $issue['snippet'] ), 0, 12 );
}

/**
 * Scan one post and save the result in post meta.
 *
 * @param int|WP_Post $post The post.
 * @return array Problems found (ignored ones removed).
 */
function mmacc_scan_post( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$issues  = mmacc_check_html( mmacc_render_content( $post ), 'content' );
	$ignored = (array) get_post_meta( $post->ID, '_mmacc_ignored', true );
	$counts  = array(
		'error'   => 0,
		'warning' => 0,
		'notice'  => 0,
	);
	$kept    = array();
	foreach ( $issues as $issue ) {
		$issue['key'] = mmacc_issue_key( $issue );
		if ( in_array( $issue['key'], $ignored, true ) ) {
			continue;
		}
		$kept[] = $issue;
		++$counts[ $issue['severity'] ];
	}
	update_post_meta( $post->ID, '_mmacc_issues', $kept );
	update_post_meta( $post->ID, '_mmacc_errors', $counts['error'] );
	update_post_meta( $post->ID, '_mmacc_warnings', $counts['warning'] );
	update_post_meta( $post->ID, '_mmacc_notices', $counts['notice'] );
	update_post_meta( $post->ID, '_mmacc_scanned', time() );
	return $kept;
}

/** Query args for all posts that should be scanned. */
function mmacc_scan_query_args( $offset = 0, $per_page = 10 ) {
	return array(
		'post_type'              => mmacc_post_types(),
		'post_status'            => 'publish',
		'posts_per_page'         => $per_page,
		'offset'                 => $offset,
		'orderby'                => 'ID',
		'order'                  => 'ASC',
		'fields'                 => 'ids',
		'no_found_rows'          => false,
		'update_post_term_cache' => false,
	);
}

/**
 * Scan one batch of posts.
 *
 * @return array{done:int, total:int}
 */
function mmacc_scan_batch( $offset, $per_page = 10 ) {
	$query = new WP_Query( mmacc_scan_query_args( $offset, $per_page ) );
	foreach ( $query->posts as $id ) {
		mmacc_scan_post( $id );
	}
	$done = $offset + count( $query->posts );
	if ( $done >= (int) $query->found_posts ) {
		update_option( 'mmacc_last_scan', time(), false );
	}
	return array(
		'done'  => $done,
		'total' => (int) $query->found_posts,
	);
}

/** Scan every published post in one go (used by scheduled scans). */
function mmacc_scan_all() {
	$offset = 0;
	do {
		$result = mmacc_scan_batch( $offset, 25 );
		$offset = $result['done'];
	} while ( $offset < $result['total'] );
	return $result['total'];
}

/* Re-check a post each time it is saved, so the report stays fresh. */
add_action( 'save_post', function ( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( 'publish' !== $post->post_status || ! in_array( $post->post_type, mmacc_post_types(), true ) ) {
		return;
	}
	mmacc_scan_post( $post );
}, 20, 2 );

/* Remove the result when a post is unpublished, so it does not count in the report. */
add_action( 'transition_post_status', function ( $new_status, $old_status, $post ) {
	if ( 'publish' === $old_status && 'publish' !== $new_status ) {
		foreach ( array( '_mmacc_issues', '_mmacc_errors', '_mmacc_warnings', '_mmacc_notices', '_mmacc_scanned' ) as $key ) {
			delete_post_meta( $post->ID, $key );
		}
	}
}, 10, 3 );

add_action( 'wp_ajax_mmacc_scan', function () {
	check_ajax_referer( 'mmacc_scan', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
	wp_send_json_success( mmacc_scan_batch( $offset, 10 ) );
} );

/**
 * Summary of the latest results for the whole site.
 *
 * @return array{posts:int, clean:int, error:int, warning:int, notice:int, codes:array<string,int>, last:int}
 */
function mmacc_summary() {
	global $wpdb;
	$summary = array(
		'posts'   => 0,
		'clean'   => 0,
		'error'   => 0,
		'warning' => 0,
		'notice'  => 0,
		'codes'   => array(),
		'last'    => (int) get_option( 'mmacc_last_scan', 0 ),
	);
	$types = mmacc_post_types();
	if ( empty( $types ) ) {
		return $summary;
	}
	$in   = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$rows = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_mmacc_issues' AND p.post_status = 'publish' AND p.post_type IN ($in)", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$types
		)
	);
	foreach ( $rows as $raw ) {
		$issues = maybe_unserialize( $raw );
		++$summary['posts'];
		$has_error = false;
		foreach ( (array) $issues as $issue ) {
			if ( ! isset( $issue['code'], $issue['severity'] ) ) {
				continue;
			}
			++$summary[ $issue['severity'] ];
			$summary['codes'][ $issue['code'] ] = isset( $summary['codes'][ $issue['code'] ] ) ? $summary['codes'][ $issue['code'] ] + 1 : 1;
			$has_error                          = $has_error || 'error' === $issue['severity'];
		}
		if ( ! $has_error ) {
			++$summary['clean'];
		}
	}
	arsort( $summary['codes'] );
	return $summary;
}

/* Ignore one problem on one post (for example a decorative image that is fine as it is). */
add_action( 'admin_post_mmacc_ignore', function () {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the nonce names the post and key, and is checked right below.
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	$key     = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
	// phpcs:enable
	check_admin_referer( 'mmacc_ignore_' . $post_id . '_' . $key );
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'melanie-mattsson-accessibility-check' ) );
	}
	$ignored   = (array) get_post_meta( $post_id, '_mmacc_ignored', true );
	$ignored[] = $key;
	update_post_meta( $post_id, '_mmacc_ignored', array_values( array_unique( array_filter( $ignored ) ) ) );
	mmacc_scan_post( $post_id );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=mmacc' ) );
	exit;
} );

/* Bring back all ignored problems on one post. */
add_action( 'admin_post_mmacc_unignore', function () {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce names the post and is checked right below.
	check_admin_referer( 'mmacc_unignore_' . $post_id );
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'melanie-mattsson-accessibility-check' ) );
	}
	delete_post_meta( $post_id, '_mmacc_ignored' );
	mmacc_scan_post( $post_id );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=mmacc' ) );
	exit;
} );

/**
 * Fetch a page of this site the way a visitor sees it and check the whole page.
 *
 * @param string $url A URL on this site.
 * @return array|WP_Error Problems found.
 */
function mmacc_check_url( $url ) {
	$url  = esc_url_raw( $url );
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! $url || wp_parse_url( $url, PHP_URL_HOST ) !== $home ) {
		return new WP_Error( 'mmacc_url', __( 'You can only check pages on this website.', 'melanie-mattsson-accessibility-check' ) );
	}
	$response = wp_remote_get(
		$url,
		array(
			'timeout'     => 20,
			'redirection' => 3,
			'headers'     => array( 'Cache-Control' => 'no-cache' ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code >= 400 ) {
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'mmacc_http', sprintf( __( 'The page answered with error %d. Is it published and public?', 'melanie-mattsson-accessibility-check' ), $code ) );
	}
	return mmacc_check_html( wp_remote_retrieve_body( $response ), 'page' );
}
