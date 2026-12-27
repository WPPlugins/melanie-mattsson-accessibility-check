<?php
/**
 * Admin screens: overview, check a page, statement.
 *
 * @package Melanie_Mattsson_Accessibility_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Where to read about Pro. */
function mmacc_upgrade_url() {
	return (string) apply_filters( 'mmacc_upgrade_url', 'https://melaniemattsson.org/wordpress-plugins-for-authors/' );
}

/** Admin tabs: slug => label. Pro adds its own. */
function mmacc_tabs() {
	return (array) apply_filters(
		'mmacc_tabs',
		array(
			'overview'  => __( 'Overview', 'melanie-mattsson-accessibility-check' ),
			'page'      => __( 'Check a page', 'melanie-mattsson-accessibility-check' ),
			'statement' => __( 'Accessibility statement', 'melanie-mattsson-accessibility-check' ),
		)
	);
}

add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'Accessibility Check', 'melanie-mattsson-accessibility-check' ),
		__( 'Accessibility', 'melanie-mattsson-accessibility-check' ),
		'manage_options',
		'mmacc',
		'mmacc_render_admin',
		'dashicons-universal-access-alt',
		81
	);
} );

add_action( 'admin_init', function () {
	register_setting(
		'mmacc_statement',
		'mmacc_statement',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'mmacc_sanitize_statement',
			'default'           => array(),
		)
	);
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_mmacc' !== $hook && ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_enqueue_style( 'mmacc-admin', MMACC_URL . 'assets/admin.css', array(), MMACC_VERSION );
	if ( 'toplevel_page_mmacc' !== $hook ) {
		return;
	}
	$summary = mmacc_summary();
	$lines   = array();
	foreach ( array_keys( mmacc_statement_languages() ) as $lang ) {
		$lines[ $lang ] = mmacc_issue_lines_from_codes( $lang, $summary['codes'] );
	}
	wp_enqueue_script( 'mmacc-admin', MMACC_URL . 'assets/admin.js', array(), MMACC_VERSION, true );
	wp_localize_script(
		'mmacc-admin',
		'mmaccAdmin',
		array(
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'mmacc_scan' ),
			'lines'   => $lines,
			'i18n'    => array(
				/* translators: 1: posts checked so far, 2: total posts. */
				'progress' => __( 'Checked %1$d of %2$d…', 'melanie-mattsson-accessibility-check' ),
				'done'     => __( 'Done. Reloading…', 'melanie-mattsson-accessibility-check' ),
				'failed'   => __( 'The check stopped. Please try again.', 'melanie-mattsson-accessibility-check' ),
				'noLines'  => __( 'The latest check found no problems to add. Run a check on the Overview tab first.', 'melanie-mattsson-accessibility-check' ),
			),
		)
	);
} );

/** The admin page. */
function mmacc_render_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = mmacc_tabs();
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a tab.
	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = 'overview';
	}
	echo '<div class="wrap mmacc-wrap"><h1>' . esc_html__( 'Accessibility Check', 'melanie-mattsson-accessibility-check' ) . '</h1>';
	echo '<nav class="nav-tab-wrapper">';
	foreach ( $tabs as $slug => $label ) {
		printf(
			'<a href="%s" class="nav-tab%s"%s>%s</a>',
			esc_url( admin_url( 'admin.php?page=mmacc&tab=' . $slug ) ),
			$slug === $tab ? ' nav-tab-active' : '',
			$slug === $tab ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}
	echo '</nav>';
	switch ( $tab ) {
		case 'overview':
			mmacc_render_overview();
			break;
		case 'page':
			mmacc_render_page_check();
			break;
		case 'statement':
			mmacc_render_statement();
			break;
		default:
			do_action( 'mmacc_render_tab_' . $tab );
	}
	echo '</div>';
}

/** A small coloured label for a severity. */
function mmacc_severity_label( $severity ) {
	$labels = array(
		'error'   => __( 'Error', 'melanie-mattsson-accessibility-check' ),
		'warning' => __( 'Warning', 'melanie-mattsson-accessibility-check' ),
		'notice'  => __( 'Check', 'melanie-mattsson-accessibility-check' ),
	);
	return '<span class="mmacc-sev mmacc-sev-' . esc_attr( $severity ) . '">' . esc_html( isset( $labels[ $severity ] ) ? $labels[ $severity ] : $severity ) . '</span>';
}

/** A list of problems with explanations. */
function mmacc_render_issue_list( array $issues, $post_id = 0 ) {
	$types = mmacc_check_types();
	echo '<ul class="mmacc-issues">';
	foreach ( $issues as $issue ) {
		if ( ! isset( $types[ $issue['code'] ] ) ) {
			continue;
		}
		$type = $types[ $issue['code'] ];
		echo '<li>' . mmacc_severity_label( $issue['severity'] ) . ' <strong>' . esc_html( $type['title'] ) . '</strong>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in mmacc_severity_label().
		if ( '' !== $issue['snippet'] ) {
			echo ' <code>' . esc_html( $issue['snippet'] ) . '</code>';
		}
		echo '<br><span class="mmacc-fix">' . esc_html( $type['fix'] ) . '</span>';
		if ( $post_id && ! empty( $issue['key'] ) && current_user_can( 'edit_post', $post_id ) ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=mmacc_ignore&post=' . $post_id . '&key=' . $issue['key'] ), 'mmacc_ignore_' . $post_id . '_' . $issue['key'] );
			echo ' <a class="mmacc-ignore" href="' . esc_url( $url ) . '">' . esc_html__( 'Ignore (it is fine as it is)', 'melanie-mattsson-accessibility-check' ) . '</a>';
		}
		echo '</li>';
	}
	echo '</ul>';
}

/** Overview tab. */
function mmacc_render_overview() {
	$summary = mmacc_summary();
	$types   = mmacc_check_types();
	$percent = $summary['posts'] ? (int) round( 100 * $summary['clean'] / $summary['posts'] ) : 0;

	echo '<div class="mmacc-cols"><div class="mmacc-main">';
	echo '<p>' . esc_html__( 'The check reads the content of your published posts and pages the way visitors get it, and lists problems that can stop people with disabilities from using it. Posts are also checked each time you save them.', 'melanie-mattsson-accessibility-check' ) . '</p>';
	echo '<p><button type="button" class="button button-primary" id="mmacc-scan">' . esc_html__( 'Check all posts and pages', 'melanie-mattsson-accessibility-check' ) . '</button> <span id="mmacc-scan-status" role="status" aria-live="polite"></span></p>';

	if ( ! $summary['posts'] ) {
		echo '<p><em>' . esc_html__( 'Nothing has been checked yet. Click the button above to start.', 'melanie-mattsson-accessibility-check' ) . '</em></p>';
	} else {
		echo '<div class="mmacc-cards">';
		mmacc_card( $summary['posts'], __( 'posts and pages checked', 'melanie-mattsson-accessibility-check' ) );
		/* translators: %d: percent. */
		mmacc_card( sprintf( __( '%d%%', 'melanie-mattsson-accessibility-check' ), $percent ), __( 'have no errors', 'melanie-mattsson-accessibility-check' ), 'good' );
		mmacc_card( $summary['error'], __( 'errors', 'melanie-mattsson-accessibility-check' ), 'error' );
		mmacc_card( $summary['warning'], __( 'warnings', 'melanie-mattsson-accessibility-check' ), 'warning' );
		mmacc_card( $summary['notice'], __( 'things to check by hand', 'melanie-mattsson-accessibility-check' ), 'notice' );
		echo '</div>';
		if ( $summary['last'] ) {
			/* translators: %s: date and time. */
			echo '<p class="description">' . esc_html( sprintf( __( 'Last full check: %s', 'melanie-mattsson-accessibility-check' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $summary['last'] ) ) ) . '</p>';
		}

		if ( $summary['codes'] ) {
			echo '<h2>' . esc_html__( 'Most common problems', 'melanie-mattsson-accessibility-check' ) . '</h2><table class="widefat striped mmacc-common"><tbody>';
			foreach ( $summary['codes'] as $code => $count ) {
				if ( ! isset( $types[ $code ] ) ) {
					continue;
				}
				echo '<tr><td>' . mmacc_severity_label( $types[ $code ]['severity'] ) . '</td><td><details><summary><strong>' . esc_html( $types[ $code ]['title'] ) . '</strong></summary><p>' . esc_html( $types[ $code ]['fix'] ) . '</p></details></td><td class="num">' . (int) $count . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in mmacc_severity_label().
			}
			echo '</tbody></table>';
		}

		mmacc_render_post_table();
	}
	echo '</div><div class="mmacc-side">';
	if ( apply_filters( 'mmacc_show_pro_box', true ) ) {
		echo '<div class="mmacc-box"><h2>' . esc_html__( 'Accessibility Check Pro', 'melanie-mattsson-accessibility-check' ) . '</h2><p>' . esc_html__( 'A separate Pro plugin adds:', 'melanie-mattsson-accessibility-check' ) . '</p><ul>';
		echo '<li>' . esc_html__( 'Automatic weekly check with an email report', 'melanie-mattsson-accessibility-check' ) . '</li>';
		echo '<li>' . esc_html__( 'Whole-page checks of every page, including menus, header and footer from your theme', 'melanie-mattsson-accessibility-check' ) . '</li>';
		echo '<li>' . esc_html__( 'A statement that keeps its list of known problems up to date by itself', 'melanie-mattsson-accessibility-check' ) . '</li>';
		echo '<li>' . esc_html__( 'A reminder when the statement is due for its yearly review', 'melanie-mattsson-accessibility-check' ) . '</li>';
		echo '<li>' . esc_html__( 'CSV export of all problems', 'melanie-mattsson-accessibility-check' ) . '</li>';
		echo '</ul><p><a class="button" href="' . esc_url( mmacc_upgrade_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Read more (opens in a new window)', 'melanie-mattsson-accessibility-check' ) . '</a></p></div>';
	}
	echo '<div class="mmacc-box"><h2>' . esc_html__( 'Good to know', 'melanie-mattsson-accessibility-check' ) . '</h2><p>' . esc_html__( 'Automatic checks find many common problems, but not all of them. Also try using your site with only the keyboard, and with zoom at 200%.', 'melanie-mattsson-accessibility-check' ) . '</p></div>';
	do_action( 'mmacc_overview_side' );
	echo '</div></div>';
}

/** One number card. */
function mmacc_card( $number, $label, $class = '' ) {
	echo '<div class="mmacc-card ' . esc_attr( $class ) . '"><span class="mmacc-num">' . esc_html( (string) $number ) . '</span><span>' . esc_html( $label ) . '</span></div>';
}

/** Table of posts that have problems, worst first. */
function mmacc_render_post_table() {
	$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- pagination.
	$query = new WP_Query(
		array(
			'post_type'      => mmacc_post_types(),
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'paged'          => $paged,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin screen only.
			'meta_query'     => array(
				'relation' => 'OR',
				'e'        => array(
					'key'     => '_mmacc_errors',
					'value'   => 0,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
				'w'        => array(
					'key'     => '_mmacc_warnings',
					'value'   => 0,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
				'n'        => array(
					'key'     => '_mmacc_notices',
					'value'   => 0,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
			),
			'orderby'        => array(
				'e' => 'DESC',
				'w' => 'DESC',
			),
		)
	);
	echo '<h2>' . esc_html__( 'Posts and pages with problems', 'melanie-mattsson-accessibility-check' ) . '</h2>';
	if ( ! $query->have_posts() ) {
		echo '<p>' . esc_html__( 'No problems found. Well done!', 'melanie-mattsson-accessibility-check' ) . '</p>';
		return;
	}
	echo '<table class="widefat striped mmacc-posts"><thead><tr><th scope="col">' . esc_html__( 'Title', 'melanie-mattsson-accessibility-check' ) . '</th><th scope="col" class="num">' . esc_html__( 'Errors', 'melanie-mattsson-accessibility-check' ) . '</th><th scope="col" class="num">' . esc_html__( 'Warnings', 'melanie-mattsson-accessibility-check' ) . '</th><th scope="col" class="num">' . esc_html__( 'To check', 'melanie-mattsson-accessibility-check' ) . '</th></tr></thead><tbody>';
	foreach ( $query->posts as $post ) {
		$issues = (array) get_post_meta( $post->ID, '_mmacc_issues', true );
		$title  = get_the_title( $post ) ? get_the_title( $post ) : __( '(no title)', 'melanie-mattsson-accessibility-check' );
		echo '<tr><td><details><summary><strong>' . esc_html( $title ) . '</strong> <span class="description">(' . esc_html( get_post_type_object( $post->post_type )->labels->singular_name ) . ')</span></summary>';
		mmacc_render_issue_list( $issues, $post->ID );
		echo '<p><a href="' . esc_url( (string) get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'Edit', 'melanie-mattsson-accessibility-check' ) . '</a> · <a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html__( 'View', 'melanie-mattsson-accessibility-check' ) . '</a>';
		if ( get_post_meta( $post->ID, '_mmacc_ignored', true ) ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=mmacc_unignore&post=' . $post->ID ), 'mmacc_unignore_' . $post->ID );
			echo ' · <a href="' . esc_url( $url ) . '">' . esc_html__( 'Show ignored problems again', 'melanie-mattsson-accessibility-check' ) . '</a>';
		}
		echo '</p></details></td>';
		echo '<td class="num">' . (int) get_post_meta( $post->ID, '_mmacc_errors', true ) . '</td><td class="num">' . (int) get_post_meta( $post->ID, '_mmacc_warnings', true ) . '</td><td class="num">' . (int) get_post_meta( $post->ID, '_mmacc_notices', true ) . '</td></tr>';
	}
	echo '</tbody></table>';
	$links = paginate_links(
		array(
			'base'    => add_query_arg( 'paged', '%#%' ),
			'format'  => '',
			'current' => $paged,
			'total'   => $query->max_num_pages,
		)
	);
	if ( $links ) {
		echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
	}
}

/** "Check a page" tab. */
function mmacc_render_page_check() {
	$url    = home_url( '/' );
	$result = null;
	if ( isset( $_GET['mmacc_url'] ) ) {
		check_admin_referer( 'mmacc_page_check' );
		$url    = esc_url_raw( wp_unslash( $_GET['mmacc_url'] ) );
		$result = mmacc_check_url( $url );
	}
	echo '<p>' . esc_html__( 'Checks one page of your site as a visitor sees it, including the parts that come from your theme: menus, header, footer, page language and zoom.', 'melanie-mattsson-accessibility-check' ) . '</p>';
	echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="mmacc"><input type="hidden" name="tab" value="page">';
	wp_nonce_field( 'mmacc_page_check', '_wpnonce', false );
	echo '<p><label for="mmacc-url">' . esc_html__( 'Address of a page on this site', 'melanie-mattsson-accessibility-check' ) . '</label><br><input type="url" class="regular-text" id="mmacc-url" name="mmacc_url" value="' . esc_attr( $url ) . '" required> ';
	submit_button( __( 'Check page', 'melanie-mattsson-accessibility-check' ), 'primary', '', false );
	echo '</p></form>';
	if ( null === $result ) {
		return;
	}
	if ( is_wp_error( $result ) ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
		return;
	}
	if ( empty( $result ) ) {
		echo '<div class="notice notice-success inline"><p>' . esc_html__( 'No problems found on this page.', 'melanie-mattsson-accessibility-check' ) . '</p></div>';
		return;
	}
	/* translators: %d: number of problems. */
	echo '<h2>' . esc_html( sprintf( _n( '%d problem found', '%d problems found', count( $result ), 'melanie-mattsson-accessibility-check' ), count( $result ) ) ) . '</h2>';
	usort( $result, 'mmacc_sort_by_severity' );
	mmacc_render_issue_list( $result );
}

/** Sort errors first, then warnings, then notices. */
function mmacc_sort_by_severity( $a, $b ) {
	$order = array(
		'error'   => 0,
		'warning' => 1,
		'notice'  => 2,
	);
	return $order[ $a['severity'] ] <=> $order[ $b['severity'] ];
}

/* Create the statement page. */
add_action( 'admin_post_mmacc_statement_page', function () {
	check_admin_referer( 'mmacc_statement_page' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'melanie-mattsson-accessibility-check' ) );
	}
	$id = mmacc_statement_create_page();
	wp_safe_redirect( $id ? get_edit_post_link( $id, 'raw' ) : admin_url( 'admin.php?page=mmacc&tab=statement' ) );
	exit;
} );

/** Statement tab. */
function mmacc_render_statement() {
	$s     = mmacc_statement_settings();
	$langs = mmacc_statement_languages();
	echo '<p>' . esc_html__( 'Fill in the form and the plugin writes your accessibility statement. Put it on a page with the shortcode [mmacc_statement], or let the plugin make the page for you. The statement is shown in the language you choose here, whatever language your dashboard is in.', 'melanie-mattsson-accessibility-check' ) . '</p>';
	echo '<p class="description">' . esc_html__( 'The plugin helps you write the statement. It is not legal advice: you are responsible for what it says, so read it through before you publish it.', 'melanie-mattsson-accessibility-check' ) . '</p>';

	$page_id = (int) $s['page_id'];
	if ( $page_id && get_post( $page_id ) && 'trash' !== get_post_status( $page_id ) ) {
		/* translators: %s: post status such as Draft or Published. */
		echo '<p><strong>' . esc_html__( 'Statement page:', 'melanie-mattsson-accessibility-check' ) . '</strong> <a href="' . esc_url( (string) get_edit_post_link( $page_id ) ) . '">' . esc_html( get_the_title( $page_id ) ) . '</a> (' . esc_html( get_post_status_object( get_post_status( $page_id ) )->label ) . ') · <a href="' . esc_url( get_permalink( $page_id ) ) . '">' . esc_html__( 'View', 'melanie-mattsson-accessibility-check' ) . '</a></p>';
	} else {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="mmacc_statement_page">';
		wp_nonce_field( 'mmacc_statement_page' );
		submit_button( __( 'Create the statement page (as a draft)', 'melanie-mattsson-accessibility-check' ), 'secondary', '', false );
		echo '</form>';
	}

	echo '<form method="post" action="options.php" class="mmacc-statement-form">';
	settings_fields( 'mmacc_statement' );
	$name = function ( $key ) {
		return 'mmacc_statement[' . $key . ']';
	};
	echo '<table class="form-table" role="presentation"><tbody>';

	echo '<tr><th scope="row"><label for="mmacc-lang">' . esc_html__( 'Language of the statement', 'melanie-mattsson-accessibility-check' ) . '</label></th><td><select id="mmacc-lang" name="' . esc_attr( $name( 'lang' ) ) . '">';
	foreach ( $langs as $code => $label ) {
		echo '<option value="' . esc_attr( $code ) . '"' . selected( $s['lang'], $code, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></td></tr>';

	echo '<tr><th scope="row">' . esc_html__( 'Who runs the website?', 'melanie-mattsson-accessibility-check' ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__( 'Who runs the website?', 'melanie-mattsson-accessibility-check' ) . '</legend>';
	echo '<label><input type="radio" name="' . esc_attr( $name( 'sector' ) ) . '" value="business"' . checked( $s['sector'], 'business', false ) . '> ' . esc_html__( 'A company, shop or private person (European Accessibility Act)', 'melanie-mattsson-accessibility-check' ) . '</label><br>';
	echo '<label><input type="radio" name="' . esc_attr( $name( 'sector' ) ) . '" value="public"' . checked( $s['sector'], 'public', false ) . '> ' . esc_html__( 'A public body, such as a municipality, agency or school (Web Accessibility Directive)', 'melanie-mattsson-accessibility-check' ) . '</label>';
	echo '</fieldset></td></tr>';

	mmacc_text_row( 'org', __( 'Name of the organisation or person', 'melanie-mattsson-accessibility-check' ), $s );
	mmacc_text_row( 'site_name', __( 'Name or address of the website', 'melanie-mattsson-accessibility-check' ), $s );

	echo '<tr><th scope="row">' . esc_html__( 'How accessible is the site?', 'melanie-mattsson-accessibility-check' ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__( 'How accessible is the site?', 'melanie-mattsson-accessibility-check' ) . '</legend>';
	$statuses = array(
		'full'    => __( 'Fully meets WCAG 2.1 AA', 'melanie-mattsson-accessibility-check' ),
		'partial' => __( 'Partly meets WCAG 2.1 AA (most common)', 'melanie-mattsson-accessibility-check' ),
		'none'    => __( 'Does not yet meet WCAG 2.1 AA', 'melanie-mattsson-accessibility-check' ),
	);
	foreach ( $statuses as $value => $label ) {
		echo '<label><input type="radio" name="' . esc_attr( $name( 'status' ) ) . '" value="' . esc_attr( $value ) . '"' . checked( $s['status'], $value, false ) . '> ' . esc_html( $label ) . '</label><br>';
	}
	echo '</fieldset></td></tr>';

	echo '<tr><th scope="row"><label for="mmacc-issues">' . esc_html__( 'Known problems', 'melanie-mattsson-accessibility-check' ) . '</label></th><td><textarea id="mmacc-issues" class="large-text" rows="6" name="' . esc_attr( $name( 'issues' ) ) . '" aria-describedby="mmacc-issues-desc">' . esc_textarea( $s['issues'] ) . '</textarea>';
	echo '<p class="description" id="mmacc-issues-desc">' . esc_html__( 'One problem per line, in the language of the statement.', 'melanie-mattsson-accessibility-check' ) . '</p>';
	echo '<p><button type="button" class="button" id="mmacc-fill">' . esc_html__( 'Add the problems found by the latest check', 'melanie-mattsson-accessibility-check' ) . '</button> <span id="mmacc-fill-status" role="status" aria-live="polite"></span></p>';
	do_action( 'mmacc_statement_issues_field', $s );
	echo '</td></tr>';

	echo '<tr><th scope="row">' . esc_html__( 'Who checked the site?', 'melanie-mattsson-accessibility-check' ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__( 'Who checked the site?', 'melanie-mattsson-accessibility-check' ) . '</legend>';
	echo '<label><input type="radio" name="' . esc_attr( $name( 'method' ) ) . '" value="self"' . checked( $s['method'], 'self', false ) . '> ' . esc_html__( 'We checked it ourselves', 'melanie-mattsson-accessibility-check' ) . '</label><br>';
	echo '<label><input type="radio" name="' . esc_attr( $name( 'method' ) ) . '" value="external"' . checked( $s['method'], 'external', false ) . '> ' . esc_html__( 'Someone else checked it (write who below)', 'melanie-mattsson-accessibility-check' ) . '</label>';
	echo '</fieldset></td></tr>';
	mmacc_text_row( 'assessor', __( 'Checked by (if someone else)', 'melanie-mattsson-accessibility-check' ), $s );
	mmacc_text_row( 'assessed', __( 'Date of the check', 'melanie-mattsson-accessibility-check' ), $s, 'date' );
	mmacc_text_row( 'email', __( 'Contact email', 'melanie-mattsson-accessibility-check' ), $s, 'email' );
	mmacc_text_row( 'phone', __( 'Contact phone (optional)', 'melanie-mattsson-accessibility-check' ), $s, 'tel' );
	mmacc_text_row( 'days', __( 'Reply within (working days)', 'melanie-mattsson-accessibility-check' ), $s, 'number' );
	mmacc_text_row( 'body_name', __( 'Supervisory authority (optional)', 'melanie-mattsson-accessibility-check' ), $s, 'text', __( 'For example DIGG (Swedish public sector) or PTS (Swedish e-commerce). Check which authority applies to you in your country.', 'melanie-mattsson-accessibility-check' ) );
	mmacc_text_row( 'body_url', __( 'Web address of the authority', 'melanie-mattsson-accessibility-check' ), $s, 'url' );

	echo '<tr><th scope="row"><label for="mmacc-law">' . esc_html__( 'Law text (optional)', 'melanie-mattsson-accessibility-check' ) . '</label></th><td><textarea id="mmacc-law" class="large-text" rows="2" name="' . esc_attr( $name( 'law' ) ) . '" aria-describedby="mmacc-law-desc">' . esc_textarea( $s['law'] ) . '</textarea><p class="description" id="mmacc-law-desc">' . esc_html__( 'Leave empty to use the standard sentence about which law applies. Write your own if you want to name another law.', 'melanie-mattsson-accessibility-check' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="mmacc-extra">' . esc_html__( 'Extra text (optional)', 'melanie-mattsson-accessibility-check' ) . '</label></th><td><textarea id="mmacc-extra" class="large-text" rows="3" name="' . esc_attr( $name( 'extra' ) ) . '">' . esc_textarea( $s['extra'] ) . '</textarea></td></tr>';

	echo '</tbody></table>';
	submit_button( __( 'Save statement', 'melanie-mattsson-accessibility-check' ) );
	echo '</form>';

	echo '<h2>' . esc_html__( 'Preview', 'melanie-mattsson-accessibility-check' ) . '</h2><div class="mmacc-preview">' . wp_kses_post( mmacc_statement_html( $s ) ) . '</div>';
}

/** One text field row in the statement form. */
function mmacc_text_row( $key, $label, array $s, $type = 'text', $help = '' ) {
	$id = 'mmacc-' . str_replace( '_', '-', $key );
	echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td><input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" class="' . ( 'number' === $type ? 'small-text' : 'regular-text' ) . '" name="mmacc_statement[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $s[ $key ] ) . '"' . ( 'number' === $type ? ' min="1" max="90"' : '' ) . ( $help ? ' aria-describedby="' . esc_attr( $id ) . '-desc"' : '' ) . '>';
	if ( $help ) {
		echo '<p class="description" id="' . esc_attr( $id ) . '-desc">' . esc_html( $help ) . '</p>';
	}
	echo '</td></tr>';
}
