<?php
/**
 * Smart loading: work out which popups the current page can open, so only those are printed.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Popup names linked in a piece of text: "#popup-NAME" or the class "popplate-open-NAME" (any case). */
function popplate_scan_names( $text ) {
	$prefix = '#popup-|popplate-open-';
	$names = array();
	if ( '' === (string) $text ) {
		return $names;
	}
	preg_match_all( '/(?:' . $prefix . ')([a-z0-9_-]{1,40})/i', (string) $text, $m );
	$found = $m[1];
	// The Popplate Button widget stores its popup as a setting in Elementor's JSON. Each scanned
	// source is one line (JSON keeps newlines escaped), so decode the lines that mention the widget.
	if ( false !== strpos( (string) $text, 'popplate_button' ) ) {
		foreach ( explode( "\n", (string) $text ) as $line ) {
			if ( false !== strpos( $line, 'popplate_button' ) ) {
				$found = array_merge( $found, popplate_widget_popups( json_decode( $line, true ) ) );
			}
		}
	}
	foreach ( $found as $n ) {
		$n = trim( strtolower( $n ), '-' );
		if ( '' !== $n && ! in_array( $n, $names, true ) ) {
			$names[] = $n;
		}
	}
	return $names;
}

/* Popup names chosen in Popplate Button widgets anywhere inside decoded Elementor data. */
function popplate_widget_popups( $node ) {
	$names = array();
	if ( ! is_array( $node ) ) {
		return $names;
	}
	if ( isset( $node['widgetType'], $node['settings']['popup'] ) && 'popplate_button' === $node['widgetType'] && is_string( $node['settings']['popup'] ) ) {
		$names[] = $node['settings']['popup'];
	}
	foreach ( $node as $child ) {
		if ( is_array( $child ) ) {
			$names = array_merge( $names, popplate_widget_popups( $child ) );
		}
	}
	return $names;
}

/* Is an auto-open popup allowed on this request? $post_id is 0 for archives, search and other lists. */
function popplate_where_matches( array $where, $post_id ) {
	if ( 'site' === $where['mode'] ) {
		return true;
	}
	return $post_id > 0 && in_array( (int) $post_id, $where['pages'], true );
}

/**
 * The popup IDs a page needs, in $popups order:
 * popups linked on the page, popups linked from those popups' templates (one level),
 * auto-open popups allowed here, and popups set to load on every page.
 *
 * @param array $popups         popplate_get_popups() result.
 * @param array $linked_names   Names found on the page.
 * @param int   $post_id        Current post ID, 0 when not a single post or page.
 * @param array $template_links template ID => names linked inside that template.
 */
function popplate_compute_needed( array $popups, array $linked_names, $post_id, array $template_links ) {
	$linked = array_map( 'strtolower', $linked_names );
	$need   = array();

	foreach ( $popups as $id => $p ) {
		if ( empty( $p['template'] ) ) {
			continue;
		}
		$auto = ( 'click' !== $p['trigger']['type'] ) && popplate_where_matches( $p['where'], $post_id );
		if ( in_array( $p['name'], $linked, true ) || $auto || ! empty( $p['where']['always'] ) ) {
			$need[ $id ] = true;
		}
	}

	// One level of popups opened from inside another popup (e.g. a button in one popup's template).
	$nested = array();
	foreach ( array_keys( $need ) as $id ) {
		$tpl = $popups[ $id ]['template'];
		if ( isset( $template_links[ $tpl ] ) ) {
			$nested = array_merge( $nested, array_map( 'strtolower', $template_links[ $tpl ] ) );
		}
	}
	foreach ( $popups as $id => $p ) {
		if ( ! empty( $p['template'] ) && in_array( $p['name'], $nested, true ) ) {
			$need[ $id ] = true;
		}
	}

	$out = array();
	foreach ( $popups as $id => $p ) {
		if ( isset( $need[ $id ] ) ) {
			$out[] = (int) $id;
		}
	}
	return $out;
}

/* Data attributes the front-end script reads from each popup wrapper. */
function popplate_popup_attrs( array $p, $post_id = 0 ) {
	$freq = isset( $p['freq'] ) ? $p['freq'] : popplate_freq_defaults();
	// A popup printed because a page links to it (or "load on every page") opens by itself only where its Where allows.
	$auto = 'click' !== $p['trigger']['type'] && popplate_where_matches( $p['where'], $post_id );
	return array(
		'data-popup-id'   => (string) (int) $p['id'],
		'data-trigger'    => $auto ? (string) $p['trigger']['type'] : 'click',
		'data-delay'      => (string) (int) $p['trigger']['delay'],
		'data-freq'       => (string) $freq['mode'],
		'data-days'       => (string) (int) $freq['days'],
		'data-close-send' => empty( $p['close_after_send'] ) ? '0' : '1',
	);
}

/* Text of the current request that can contain popup links. */
function popplate_page_link_text( $post_id ) {
	global $wpdb;
	$parts = array();
	if ( $post_id ) {
		$post = get_post( $post_id );
		if ( $post ) {
			$parts[] = $post->post_content;
		}
		$parts[] = (string) get_post_meta( $post_id, '_elementor_data', true );
	}
	// Site-wide parts: Elementor Header & Footer Builder templates, Elementor Pro Theme Builder
	// headers and footers, and menu links and menu item CSS classes.
	$parts = array_merge( $parts, popplate_global_link_text() );
	return implode( "\n", $parts );
}

/* LIKE patterns for text able to open a popup (always four, so every query has a fixed shape). */
function popplate_link_likes() {
	global $wpdb;
	$extra = 'popup-';
	$likes = array();
	foreach ( array( 'popup-', 'popplate-open-', 'popplate_button', $extra ) as $needle ) {
		$likes[] = '%' . $wpdb->esc_like( $needle ) . '%';
	}
	return $likes;
}

/* Popup links in parts shown on every page: header/footer templates and menus. */
function popplate_global_link_text() {
	global $wpdb;
	$likes = popplate_link_likes();
	$hf    = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT m.meta_value FROM {$wpdb->postmeta} m
			JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key = '_elementor_data' AND p.post_status = 'publish'
			AND ( p.post_type = 'elementor-hf' OR ( p.post_type = 'elementor_library' AND p.ID IN (
				SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_template_type' AND meta_value IN ('header','footer')
			) ) )
			AND ( m.meta_value LIKE %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s )",
			$likes[0],
			$likes[1],
			$likes[2],
			$likes[3]
		)
	);
	$menus = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('_menu_item_url','_menu_item_classes')
			AND ( meta_value LIKE %s OR meta_value LIKE %s OR meta_value LIKE %s OR meta_value LIKE %s )",
			$likes[0],
			$likes[1],
			$likes[2],
			$likes[3]
		)
	);
	return array_merge( (array) $hf, (array) $menus );
}

/* Popup names linked anywhere on the site (used once, when upgrading from 1.0.x). */
function popplate_site_link_names() {
	global $wpdb;
	$likes   = popplate_link_likes();
	$content = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT post_content FROM {$wpdb->posts} WHERE post_status = 'publish'
			AND ( post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s )",
			$likes[0],
			$likes[1],
			$likes[2],
			$likes[3]
		)
	);
	$data    = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key = '_elementor_data' AND p.post_status = 'publish'
			AND ( m.meta_value LIKE %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s )",
			$likes[0],
			$likes[1],
			$likes[2],
			$likes[3]
		)
	);
	return popplate_scan_names( implode( "\n", array_merge( (array) $content, (array) $data, popplate_global_link_text() ) ) );
}

/* Popup IDs needed by the current front-end request (cached per post). */
function popplate_needed_popups() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$ids = array();
	if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || popplate_is_elementor_preview() ) {
		return $ids;
	}

	$post_id = is_singular() ? (int) get_queried_object_id() : 0;
	$ver     = (int) get_option( 'popplate_need_ver', 1 );
	$key     = 'popplate_need_' . $post_id;
	$cached  = get_transient( $key );
	if ( is_array( $cached ) && isset( $cached['ver'], $cached['ids'] ) && $ver === (int) $cached['ver'] ) {
		$ids = array_map( 'intval', (array) $cached['ids'] );
		return $ids;
	}

	$popups         = popplate_get_popups();
	$template_links = array();
	foreach ( $popups as $p ) {
		if ( $p['template'] && ! isset( $template_links[ $p['template'] ] ) ) {
			$template_links[ $p['template'] ] = popplate_scan_names( (string) get_post_meta( $p['template'], '_elementor_data', true ) );
		}
	}
	$ids = popplate_compute_needed( $popups, popplate_scan_names( popplate_page_link_text( $post_id ) ), $post_id, $template_links );

	set_transient(
		$key,
		array(
			'ver' => $ver,
			'ids' => $ids,
		),
		12 * HOUR_IN_SECONDS
	);
	return $ids;
}

/* Any content, menu or popup change can change which popups a page needs. */
function popplate_bump_need_version() {
	update_option( 'popplate_need_ver', (int) get_option( 'popplate_need_ver', 1 ) + 1 );
}
foreach ( array( 'save_post', 'deleted_post', 'trashed_post', 'untrashed_post', 'wp_update_nav_menu', 'elementor/document/after_save' ) as $popplate_hook ) {
	add_action( $popplate_hook, 'popplate_bump_need_version' );
}
unset( $popplate_hook );
