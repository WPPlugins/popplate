<?php
/**
 * Popups as their own items: the popplate_popup post type, its meta and the sanitizers.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'POPPLATE_CPT', 'popplate_popup' );

/* Ways a popup can open. Pro adds more in a later release. */
function popplate_trigger_types() {
	return array( 'click', 'load' );
}

function popplate_trigger_defaults() {
	return array(
		'type'  => 'click',
		'delay' => 5,
	);
}

function popplate_where_defaults() {
	return array(
		'mode'   => 'site',
		'pages'  => array(),
		'always' => false,
	);
}

function popplate_freq_defaults() {
	return array(
		'mode' => 'session',
		'days' => 7,
	);
}

function popplate_sanitize_trigger( $in ) {
	$d  = popplate_trigger_defaults();
	$in = is_array( $in ) ? $in : array();

	$type  = ( isset( $in['type'] ) && in_array( $in['type'], popplate_trigger_types(), true ) ) ? $in['type'] : $d['type'];
	$delay = ( isset( $in['delay'] ) && is_numeric( $in['delay'] ) ) ? (int) $in['delay'] : $d['delay'];

	return array(
		'type'  => $type,
		'delay' => max( 0, min( 60, $delay ) ),
	);
}

function popplate_sanitize_where( $in ) {
	$d  = popplate_where_defaults();
	$in = is_array( $in ) ? $in : array();

	$pages = array();
	if ( isset( $in['pages'] ) && is_array( $in['pages'] ) ) {
		foreach ( $in['pages'] as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$pages[] = (int) $id;
			}
		}
	}

	return array(
		'mode'   => ( isset( $in['mode'] ) && in_array( $in['mode'], array( 'site', 'pages' ), true ) ) ? $in['mode'] : $d['mode'],
		'pages'  => array_values( array_unique( $pages ) ),
		'always' => ! empty( $in['always'] ),
	);
}

function popplate_sanitize_freq( $in ) {
	$d  = popplate_freq_defaults();
	$in = is_array( $in ) ? $in : array();

	$days = ( isset( $in['days'] ) && is_numeric( $in['days'] ) ) ? (int) $in['days'] : $d['days'];

	return array(
		'mode' => ( isset( $in['mode'] ) && in_array( $in['mode'], array( 'every', 'session', 'days' ), true ) ) ? $in['mode'] : $d['mode'],
		'days' => max( 1, min( 365, $days ) ),
	);
}

function popplate_sanitize_width( $v ) {
	$w = absint( $v );
	return $w ? max( 280, min( 1400, $w ) ) : 0;
}

function popplate_sanitize_flag( $v ) {
	return empty( $v ) ? 0 : 1;
}

/* A clean link name that no other popup uses: "donate", then "donate-2", "donate-3"... */
function popplate_unique_name( $wanted, array $taken ) {
	$base = popplate_clean_name( $wanted );
	if ( '' === $base ) {
		$base = 'popup';
	}
	$name = $base;
	$n    = 2;
	while ( in_array( $name, $taken, true ) ) {
		$suffix = '-' . $n;
		$name   = rtrim( substr( $base, 0, 40 - strlen( $suffix ) ), '-' ) . $suffix;
		$n++;
	}
	return $name;
}

add_action(
	'init',
	function () {
		$cap = 'manage_options';
		register_post_type(
			POPPLATE_CPT,
			array(
				'labels'              => array(
					'name'          => __( 'Popups', 'popplate' ),
					'singular_name' => __( 'Popup', 'popplate' ),
					'menu_name'     => __( 'Popplate', 'popplate' ),
					'all_items'     => __( 'Popups', 'popplate' ),
					'add_new'       => __( 'Add New', 'popplate' ),
					'add_new_item'  => __( 'Add New Popup', 'popplate' ),
					'edit_item'     => __( 'Edit Popup', 'popplate' ),
					'new_item'      => __( 'New Popup', 'popplate' ),
					'search_items'  => __( 'Search Popups', 'popplate' ),
					'not_found'     => __( 'No popups yet.', 'popplate' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'menu_position'       => 59,
				'menu_icon'           => 'dashicons-feedback',
				'supports'            => array( 'title', 'page-attributes' ),
				'rewrite'             => false,
				'query_var'           => false,
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'edit_published_posts'   => $cap,
					'edit_private_posts'     => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'delete_private_posts'   => $cap,
					'create_posts'           => $cap,
				),
			)
		);

		$auth = function () {
			return current_user_can( 'manage_options' );
		};
		$meta = array(
			'_popplate_name'       => array( 'string', 'popplate_clean_name' ),
			'_popplate_template'   => array( 'integer', 'absint' ),
			'_popplate_width'      => array( 'integer', 'popplate_sanitize_width' ),
			'_popplate_trigger'    => array( 'object', 'popplate_sanitize_trigger' ),
			'_popplate_where'      => array( 'object', 'popplate_sanitize_where' ),
			'_popplate_freq'       => array( 'object', 'popplate_sanitize_freq' ),
			'_popplate_close_send' => array( 'integer', 'popplate_sanitize_flag' ),
		);
		foreach ( $meta as $key => $m ) {
			register_post_meta(
				POPPLATE_CPT,
				$key,
				array(
					'type'              => $m[0],
					'single'            => true,
					'sanitize_callback' => $m[1],
					'auth_callback'     => $auth,
					'show_in_rest'      => false,
				)
			);
		}
	},
	5
);

/**
 * All popups, keyed by post ID, ordered by menu order then title.
 * Values always pass through the sanitizers, so stored junk never reaches output.
 */
function popplate_get_popups( $only_enabled = true ) {
	$posts = get_posts(
		array(
			'post_type'        => POPPLATE_CPT,
			'post_status'      => $only_enabled ? array( 'publish' ) : array( 'publish', 'draft' ),
			'numberposts'      => -1,
			'orderby'          => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);

	$out = array();
	foreach ( $posts as $p ) {
		$name = popplate_clean_name( get_post_meta( $p->ID, '_popplate_name', true ) );
		if ( '' === $name ) {
			continue;
		}
		$width = 0;
		$out[ $p->ID ] = array(
			'id'               => (int) $p->ID,
			'name'             => $name,
			'title'            => $p->post_title,
			'template'         => absint( get_post_meta( $p->ID, '_popplate_template', true ) ),
			'width'            => $width,
			'trigger'          => popplate_sanitize_trigger( get_post_meta( $p->ID, '_popplate_trigger', true ) ),
			'where'            => popplate_sanitize_where( get_post_meta( $p->ID, '_popplate_where', true ) ),
			'freq'             => popplate_sanitize_freq( get_post_meta( $p->ID, '_popplate_freq', true ) ),
			'close_after_send' => (bool) get_post_meta( $p->ID, '_popplate_close_send', true ),
			'enabled'          => 'publish' === $p->post_status,
		);
	}
	return $out;
}

/* Link names used by every popup except $exclude_id (including drafts). */
function popplate_taken_names( $exclude_id = 0 ) {
	$taken = array();
	foreach ( popplate_get_popups( false ) as $id => $p ) {
		if ( (int) $id !== (int) $exclude_id ) {
			$taken[] = $p['name'];
		}
	}
	return $taken;
}

/**
 * Save a popup's settings. $data keys: name, template, width, trigger, where, freq, close_after_send.
 * Returns the link name actually saved (it can differ from the one asked for, to stay unique).
 */
function popplate_save_popup_meta( $post_id, array $data ) {
	$post_id = (int) $post_id;
	$name    = popplate_unique_name( isset( $data['name'] ) ? $data['name'] : '', popplate_taken_names( $post_id ) );

	update_post_meta( $post_id, '_popplate_name', $name );
	update_post_meta( $post_id, '_popplate_template', absint( isset( $data['template'] ) ? $data['template'] : 0 ) );
	update_post_meta( $post_id, '_popplate_trigger', popplate_sanitize_trigger( isset( $data['trigger'] ) ? $data['trigger'] : array() ) );
	update_post_meta( $post_id, '_popplate_where', popplate_sanitize_where( isset( $data['where'] ) ? $data['where'] : array() ) );
	update_post_meta( $post_id, '_popplate_freq', popplate_sanitize_freq( isset( $data['freq'] ) ? $data['freq'] : array() ) );
	update_post_meta( $post_id, '_popplate_close_send', popplate_sanitize_flag( isset( $data['close_after_send'] ) ? $data['close_after_send'] : 0 ) );
	return $name;
}
