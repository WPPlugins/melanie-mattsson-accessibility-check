<?php
/**
 * "Accessibility" box on the post and page edit screen.
 *
 * @package Melanie_Mattsson_Accessibility_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', function () {
	foreach ( mmacc_post_types() as $type ) {
		add_meta_box( 'mmacc-box', __( 'Accessibility', 'melanie-mattsson-accessibility-check' ), 'mmacc_render_meta_box', $type, 'side', 'default' );
	}
} );

/** Show the problems in this post (as last saved). */
function mmacc_render_meta_box( WP_Post $post ) {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p>' . esc_html__( 'Save the post to check it for accessibility problems.', 'melanie-mattsson-accessibility-check' ) . '</p>';
		return;
	}
	$ignored = (array) get_post_meta( $post->ID, '_mmacc_ignored', true );
	$issues  = array();
	foreach ( mmacc_check_html( mmacc_render_content( $post ), 'content' ) as $issue ) {
		$issue['key'] = mmacc_issue_key( $issue );
		if ( ! in_array( $issue['key'], $ignored, true ) ) {
			$issues[] = $issue;
		}
	}
	if ( empty( $issues ) ) {
		echo '<p class="mmacc-ok">' . esc_html__( 'No problems found in the saved version.', 'melanie-mattsson-accessibility-check' ) . '</p>';
	} else {
		usort( $issues, 'mmacc_sort_by_severity' );
		/* translators: %d: number of problems. */
		echo '<p>' . esc_html( sprintf( _n( '%d problem in the saved version:', '%d problems in the saved version:', count( $issues ), 'melanie-mattsson-accessibility-check' ), count( $issues ) ) ) . '</p>';
		mmacc_render_issue_list( $issues, $post->ID );
	}
	echo '<p class="description">' . esc_html__( 'Updates when you save and reload the page.', 'melanie-mattsson-accessibility-check' ) . '</p>';
}
