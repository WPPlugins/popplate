<?php
/**
 * Admin screens for popups: the list, row actions and the edit screen's settings box.
 * This is the only file that reads form data, always after a nonce and permission check.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function popplate_settings_url() {
	return admin_url( 'edit.php?post_type=' . POPPLATE_CPT . '&page=popplate-settings' );
}

/* 1.0.x bookmarks: Settings > Popplate now lives under the Popplate menu. */
add_action(
	'admin_init',
	function () {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only redirect.
		if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && 'popplate' === $_GET['page'] ) {
			wp_safe_redirect( popplate_settings_url() );
			exit;
		}
	}
);

/* ---------- Turning popups on and off ---------- */

function popplate_set_popup_enabled( $post_id, $on ) {
	if ( POPPLATE_CPT !== get_post_type( $post_id ) ) {
		return false;
	}
	return ! is_wp_error(
		wp_update_post(
			array(
				'ID'          => (int) $post_id,
				'post_status' => $on ? 'publish' : 'draft',
			),
			true
		)
	);
}

function popplate_row_action_url( $action, $post_id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=' . $action . '&post=' . (int) $post_id ), $action );
}

add_action(
	'admin_post_popplate_toggle',
	function () {
		check_admin_referer( 'popplate_toggle' );
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'popplate' ) );
		}
		popplate_set_popup_enabled( $id, 'publish' !== get_post_status( $id ) );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . POPPLATE_CPT ) );
		exit;
	}
);


add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		if ( POPPLATE_CPT !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] );
		$on     = 'publish' === $post->post_status;
		$extra  = array(
			'popplate_toggle' => '<a href="' . esc_url( popplate_row_action_url( 'popplate_toggle', $post->ID ) ) . '">' . ( $on ? esc_html__( 'Turn off', 'popplate' ) : esc_html__( 'Turn on', 'popplate' ) ) . '</a>',
		);
		$trash = isset( $actions['trash'] ) ? array( 'trash' => $actions['trash'] ) : array();
		unset( $actions['trash'] );
		return array_merge( $actions, $extra, $trash );
	},
	10,
	2
);

/* ---------- List columns ---------- */

add_filter(
	'manage_' . POPPLATE_CPT . '_posts_columns',
	function () {
		return array(
			'cb'                => '<input type="checkbox" />',
			'title'             => __( 'Popup', 'popplate' ),
			'popplate_link'     => __( 'Link', 'popplate' ),
			'popplate_template' => __( 'Template', 'popplate' ),
			'popplate_trigger'  => __( 'Opens', 'popplate' ),
			'popplate_where'    => __( 'Where', 'popplate' ),
			'popplate_opens'    => __( 'Views (30 days)', 'popplate' ),
		);
	}
);

/* Is a template still a published Saved Template? */
function popplate_template_ok( $template_id ) {
	return $template_id && 'elementor_library' === get_post_type( $template_id ) && 'publish' === get_post_status( $template_id );
}

function popplate_trigger_label( array $trigger ) {
	if ( 'load' === $trigger['type'] ) {
		/* translators: %d: seconds. */
		return sprintf( _n( 'By itself after %d second', 'By itself after %d seconds', $trigger['delay'], 'popplate' ), $trigger['delay'] );
	}
	return __( 'Button or link', 'popplate' );
}

function popplate_popup_column( $column, $post_id ) {
	static $views = null;
	$all = popplate_get_popups( false );
	if ( ! isset( $all[ $post_id ] ) ) {
		echo '&mdash;';
		return;
	}
	$p = $all[ $post_id ];
	switch ( $column ) {
		case 'popplate_link':
			echo '<code>#popup-' . esc_html( $p['name'] ) . '</code>';
			break;
		case 'popplate_template':
			if ( popplate_template_ok( $p['template'] ) ) {
				echo esc_html( get_the_title( $p['template'] ) );
			} else {
				echo '<span class="popplate-missing">' . esc_html__( 'Template missing', 'popplate' ) . '</span>';
			}
			break;
		case 'popplate_trigger':
			echo esc_html( popplate_trigger_label( $p['trigger'] ) );
			break;
		case 'popplate_where':
			if ( 'click' === $p['trigger']['type'] ) {
				echo esc_html__( 'Pages with its link', 'popplate' );
			} elseif ( 'site' === $p['where']['mode'] ) {
				echo esc_html__( 'Whole site', 'popplate' );
			} else {
				/* translators: %d: number of pages. */
				echo esc_html( sprintf( _n( '%d page', '%d pages', count( $p['where']['pages'] ), 'popplate' ), count( $p['where']['pages'] ) ) );
			}
			if ( $p['where']['always'] ) {
				echo '<br><small>' . esc_html__( 'Loaded on every page', 'popplate' ) . '</small>';
			}
			break;
		case 'popplate_opens':
			if ( null === $views ) {
				$views = popplate_opens_totals( array_keys( $all ), 30 );
			}
			echo esc_html( number_format_i18n( isset( $views[ $post_id ] ) ? $views[ $post_id ] : 0 ) );
			break;
	}
}
add_action( 'manage_' . POPPLATE_CPT . '_posts_custom_column', 'popplate_popup_column', 10, 2 );

/* ---------- Edit screen ---------- */

add_action(
	'add_meta_boxes_' . POPPLATE_CPT,
	function () {
		remove_meta_box( 'slugdiv', POPPLATE_CPT, 'normal' );
		add_meta_box( 'popplate_popup_box', __( 'Popup settings', 'popplate' ), 'popplate_render_popup_box', POPPLATE_CPT, 'normal', 'high' );
	}
);

function popplate_render_popup_box( $post ) {
	$all = popplate_get_popups( false );
	$p   = isset( $all[ $post->ID ] ) ? $all[ $post->ID ] : array(
		'name'             => '',
		'template'         => 0,
		'width'            => 0,
		'trigger'          => popplate_trigger_defaults(),
		'where'            => popplate_where_defaults(),
		'freq'             => popplate_freq_defaults(),
		'close_after_send' => false,
	);
	$f   = 'popplate';
	wp_nonce_field( 'popplate_save_popup', 'popplate_box_nonce' );

	$tabs = array(
		'template' => __( 'Template', 'popplate' ),
		'trigger'  => __( 'Opens', 'popplate' ),
		'where'    => __( 'Where', 'popplate' ),
		'freq'     => __( 'How often', 'popplate' ),
		'stats'    => __( 'Views', 'popplate' ),
	);
	echo '<div class="popplate-box-tabs" role="tablist">';
	foreach ( $tabs as $key => $label ) {
		printf( '<button type="button" class="popplate-box-tab%3$s" role="tab" data-tab="%1$s">%2$s</button>', esc_attr( $key ), esc_html( $label ), 'template' === $key ? ' is-active' : '' );
	}
	echo '</div>';

	// Template.
	echo '<div class="popplate-box-panel is-active" data-panel="template"><table class="form-table" role="presentation">';
	echo '<tr><th scope="row"><label for="popplate-template">' . esc_html__( 'Saved Template', 'popplate' ) . '</label></th><td>';
	echo '<select id="popplate-template" name="' . esc_attr( $f ) . '[template]"><option value="0">&mdash; ' . esc_html__( 'Select template', 'popplate' ) . ' &mdash;</option>';
	foreach ( popplate_get_templates() as $t ) {
		printf( '<option value="%1$d"%2$s>%3$s (ID %1$d)</option>', (int) $t->ID, selected( (int) $p['template'], (int) $t->ID, false ), esc_html( $t->post_title ? $t->post_title : __( '(no title)', 'popplate' ) ) );
	}
	if ( $p['template'] && ! popplate_template_ok( $p['template'] ) ) {
		// Keep the reference so saving does not lose it; restoring the template from Trash fixes the popup.
		/* translators: %d: template ID. */
		printf( '<option value="%1$d" selected>%2$s</option>', (int) $p['template'], esc_html( sprintf( __( 'Missing template (ID %d)', 'popplate' ), (int) $p['template'] ) ) );
	}
	echo '</select>';
	if ( $p['template'] && ! popplate_template_ok( $p['template'] ) ) {
		echo '<span class="popplate-missing">' . esc_html__( 'Template missing: it was deleted or unpublished, so this popup is not shown. Pick another template.', 'popplate' ) . '</span>';
	} elseif ( $p['template'] ) {
		echo ' <a href="' . esc_url( admin_url( 'post.php?post=' . (int) $p['template'] . '&action=elementor' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Edit with Elementor', 'popplate' ) . '</a>';
	}
	echo '<p class="description">' . esc_html__( 'Design the popup content in Templates > Saved Templates.', 'popplate' ) . '</p></td></tr>';

	echo '<tr><th scope="row"><label for="popplate-name">' . esc_html__( 'Link name', 'popplate' ) . '</label></th><td>';
	echo '<code>#popup-</code><input type="text" id="popplate-name" class="regular-text" maxlength="40" name="' . esc_attr( $f ) . '[name]" value="' . esc_attr( $p['name'] ) . '" placeholder="' . esc_attr__( 'e.g. donate', 'popplate' ) . '">';
	echo '<p class="description">' . esc_html__( 'Set any button link to #popup-NAME to open this popup. Leave empty to use the title. Changing it breaks links that use the old name.', 'popplate' ) . '</p></td></tr>';
	echo '</table></div>';

	// Opens.
	echo '<div class="popplate-box-panel" data-panel="trigger"><table class="form-table" role="presentation">';
	echo '<tr><th scope="row">' . esc_html__( 'Opens', 'popplate' ) . '</th><td><fieldset>';
	printf( '<label><input type="radio" name="%1$s[trigger][type]" value="click"%2$s> %3$s</label><br>', esc_attr( $f ), checked( $p['trigger']['type'], 'click', false ), esc_html__( 'When a button or link is clicked', 'popplate' ) );
	printf( '<label><input type="radio" name="%1$s[trigger][type]" value="load"%2$s> %3$s</label> ', esc_attr( $f ), checked( $p['trigger']['type'], 'load', false ), esc_html__( 'By itself, after', 'popplate' ) );
	printf( '<input type="number" class="small-text" min="0" max="60" name="%1$s[trigger][delay]" value="%2$d"> %3$s', esc_attr( $f ), (int) $p['trigger']['delay'], esc_html__( 'seconds on the page', 'popplate' ) );
	echo '</fieldset>';
	echo '<p class="description">' . esc_html__( 'Coming soon in Popplate Pro: exit intent, scroll depth, inactivity and page-count triggers.', 'popplate' ) . '</p>';
	echo '</td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'After the form is sent', 'popplate' ) . '</th><td>';
	printf( '<label><input type="checkbox" name="%1$s[close_after_send]" value="1"%2$s> %3$s</label>', esc_attr( $f ), checked( $p['close_after_send'], true, false ), esc_html__( 'Close the popup 3 seconds after a successful send (MetForm, Contact Form 7, WPForms)', 'popplate' ) );
	echo '</td></tr></table></div>';

	// Where.
	echo '<div class="popplate-box-panel" data-panel="where"><table class="form-table" role="presentation">';
	echo '<tr><th scope="row">' . esc_html__( 'Opens by itself on', 'popplate' ) . '</th><td><fieldset>';
	printf( '<label><input type="radio" name="%1$s[where][mode]" value="site"%2$s> %3$s</label><br>', esc_attr( $f ), checked( $p['where']['mode'], 'site', false ), esc_html__( 'The whole site', 'popplate' ) );
	printf( '<label><input type="radio" name="%1$s[where][mode]" value="pages"%2$s> %3$s</label>', esc_attr( $f ), checked( $p['where']['mode'], 'pages', false ), esc_html__( 'Only these pages:', 'popplate' ) );
	echo '</fieldset><input type="search" class="popplate-page-search" placeholder="' . esc_attr__( 'Search pages', 'popplate' ) . '"><div class="popplate-page-list">';
	$pages = get_posts(
		array(
			'post_type'   => array( 'page', 'post' ),
			'post_status' => 'publish',
			'numberposts' => 300,
			'orderby'     => array(
				'post_type' => 'ASC',
				'title'     => 'ASC',
			),
		)
	);
	foreach ( $pages as $pg ) {
		printf(
			'<label data-title="%1$s"><input type="checkbox" name="%2$s[where][pages][]" value="%3$d"%4$s> %5$s <small>%6$s</small></label>',
			esc_attr( strtolower( $pg->post_title ) ),
			esc_attr( $f ),
			(int) $pg->ID,
			checked( in_array( (int) $pg->ID, $p['where']['pages'], true ), true, false ),
			esc_html( $pg->post_title ? $pg->post_title : __( '(no title)', 'popplate' ) ),
			esc_html( 'page' === $pg->post_type ? __( 'Page', 'popplate' ) : __( 'Post', 'popplate' ) )
		);
	}
	echo '</div><p class="description">' . esc_html__( 'Used only when the popup opens by itself. Popups opened by a button load on the pages that link to them.', 'popplate' ) . '</p></td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'Loading', 'popplate' ) . '</th><td>';
	printf( '<label><input type="checkbox" name="%1$s[where][always]" value="1"%2$s> %3$s</label>', esc_attr( $f ), checked( $p['where']['always'], true, false ), esc_html__( 'Load on every page', 'popplate' ) );
	echo '<p class="description">' . esc_html__( 'Popplate loads a popup only on pages that link to it. Turn this on if a link is added somewhere Popplate cannot see (a widget, theme or another plugin), or to open it from a link in an email (yoursite.com/any-page/#popup-NAME).', 'popplate' ) . '</p></td></tr>';
	echo '</table></div>';

	// How often.
	echo '<div class="popplate-box-panel" data-panel="freq"><table class="form-table" role="presentation">';
	echo '<tr><th scope="row">' . esc_html__( 'When it opens by itself, show it', 'popplate' ) . '</th><td><fieldset>';
	printf( '<label><input type="radio" name="%1$s[freq][mode]" value="every"%2$s> %3$s</label><br>', esc_attr( $f ), checked( $p['freq']['mode'], 'every', false ), esc_html__( 'On every page view', 'popplate' ) );
	printf( '<label><input type="radio" name="%1$s[freq][mode]" value="session"%2$s> %3$s</label><br>', esc_attr( $f ), checked( $p['freq']['mode'], 'session', false ), esc_html__( 'Once per visit', 'popplate' ) );
	printf( '<label><input type="radio" name="%1$s[freq][mode]" value="days"%2$s> %3$s</label> ', esc_attr( $f ), checked( $p['freq']['mode'], 'days', false ), esc_html__( 'Once every', 'popplate' ) );
	printf( '<input type="number" class="small-text" min="1" max="365" name="%1$s[freq][days]" value="%2$d"> %3$s', esc_attr( $f ), (int) $p['freq']['days'], esc_html__( 'days', 'popplate' ) );
	echo '</fieldset><p class="description">' . esc_html__( 'Remembered in the visitor\'s browser. No cookies are set. Buttons always open the popup.', 'popplate' ) . '</p></td></tr></table></div>';

	// Views.
	echo '<div class="popplate-box-panel" data-panel="stats">';
	if ( isset( $all[ $post->ID ] ) ) {
		$w = popplate_opens_totals( array( $post->ID ), 7 );
		$m = popplate_opens_totals( array( $post->ID ), 30 );
		echo '<table class="widefat striped popplate-stats"><thead><tr><th></th><th>' . esc_html__( 'Last 7 days', 'popplate' ) . '</th><th>' . esc_html__( 'Last 30 days', 'popplate' ) . '</th></tr></thead><tbody>';
		echo '<tr><th scope="row">' . esc_html__( 'Times opened', 'popplate' ) . '</th><td>' . esc_html( number_format_i18n( $w[ $post->ID ] ) ) . '</td><td>' . esc_html( number_format_i18n( $m[ $post->ID ] ) ) . '</td></tr>';
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'Coming soon in Popplate Pro: form sends, conversion rate and which button people click.', 'popplate' ) . '</p>';
	} else {
		echo '<p>' . esc_html__( 'Views appear here once the popup is published.', 'popplate' ) . '</p>';
	}
	echo '</div>';
}

/* Save the settings box. Reads $_POST only after the nonce and permission checks. */
function popplate_save_popup_box( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! isset( $_POST['popplate_box_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['popplate_box_nonce'] ) ), 'popplate_save_popup' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || POPPLATE_CPT !== get_post_type( $post_id ) ) {
		return;
	}
	// Each field is cleaned by popplate_save_popup_meta() and the popplate_sanitize_* functions.
	$data = isset( $_POST['popplate'] ) && is_array( $_POST['popplate'] ) ? wp_unslash( $_POST['popplate'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$want = isset( $data['name'] ) ? popplate_clean_name( $data['name'] ) : '';
	if ( '' === $want ) {
		$want         = popplate_clean_name( get_the_title( $post_id ) );
		$data['name'] = $want;
	}
	$data['trigger'] = isset( $data['trigger'] ) ? $data['trigger'] : array();
	$data['where']   = isset( $data['where'] ) ? $data['where'] : array();
	$data['freq']    = isset( $data['freq'] ) ? $data['freq'] : array();
	$saved           = popplate_save_popup_meta( $post_id, $data );
	if ( '' !== $want && $saved !== $want ) {
		set_transient( 'popplate_name_notice_' . get_current_user_id(), array( $want, $saved ), 60 );
	}
}
add_action( 'save_post_' . POPPLATE_CPT, 'popplate_save_popup_box' );

add_action(
	'admin_notices',
	function () {
		$key    = 'popplate_name_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html(
			sprintf(
				/* translators: 1: requested link name, 2: saved link name. */
				__( 'Another popup already uses the link name "%1$s", so this one was saved as "%2$s".', 'popplate' ),
				$notice[0],
				$notice[1]
			)
		) . '</p></div>';
	}
);

/* Shown once after upgrading from 1.0.x. */
add_action(
	'admin_notices',
	function () {
		$names = get_option( 'popplate_upgrade_notice', null );
		if ( ! is_array( $names ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_option( 'popplate_upgrade_notice' );
		echo '<div class="notice notice-info is-dismissible"><p>';
		printf(
			/* translators: %s: link to the popups list. */
			esc_html__( 'Popplate 1.1: your popups are now under %s, with the same link names. Each page now loads only the popups it links to, which makes pages lighter.', 'popplate' ),
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . POPPLATE_CPT ) ) . '">' . esc_html__( 'Popplate > Popups', 'popplate' ) . '</a>'
		);
		if ( $names ) {
			echo ' ' . esc_html(
				sprintf(
					/* translators: %s: comma-separated popup names. */
					__( 'No link was found for these popups, so they still load on every page: %s. If they are not used, switch off "Load on every page" in each one.', 'popplate' ),
					implode( ', ', array_map( 'sanitize_text_field', $names ) )
				)
			);
		}
		echo '</p></div>';
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || POPPLATE_CPT !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'popplate-admin', POPPLATE_URL . 'assets/admin.css', array(), POPPLATE_VERSION );
		wp_enqueue_script( 'popplate-admin-popup', POPPLATE_URL . 'assets/admin-popup.js', array(), POPPLATE_VERSION, true );
	}
);
