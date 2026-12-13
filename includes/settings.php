<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function popplate_anim_choices() {
	return array( 'none', 'fade' );
}

function popplate_pad_keys() {
	$keys = array( 'pad_d' );
	return $keys;
}

function popplate_color_keys() {
	$keys = array( 'overlay', 'close_bg', 'close_color' );
	return $keys;
}

/* Popup names become HTML ids and link hashes, so only a-z, 0-9, _ and - are kept. */
function popplate_clean_name( $name ) {
	$name = sanitize_title( (string) $name );
	$name = preg_replace( '/%[0-9a-f]{2}/i', '', $name );
	$name = preg_replace( '/[^a-z0-9_-]/', '', $name );
	return trim( substr( $name, 0, 40 ), '-' );
}

/* Allowed number ranges: key => array( min, max ). */
function popplate_ranges() {
	$ranges = array(
		'width'      => array( 280, 1400 ),
		'radius'     => array( 0, 100 ),
		'overlay_op' => array( 0, 100 ),
		'close_size' => array( 20, 100 ),
		'close_icon' => array( 8, 60 ),
	);
	return $ranges;
}

/* Allowed choices for select fields: key => allowed values. */
function popplate_choices() {
	$choices = array( 'anim' => popplate_anim_choices() );
	return $choices;
}

/* On/off fields. */
function popplate_flag_keys() {
	$keys = array( 'close_bd', 'close_esc' );
	return $keys;
}

function popplate_defaults() {
	return array(
		'width'       => 600,
		'radius'      => 12,
		'pad_d'       => array( 0, 0, 0, 0 ),
		'bg'          => '',
		'overlay'     => '#000000',
		'overlay_op'  => 60,
		'anim'        => 'fade',
		'close_bd'    => 1,
		'close_esc'   => 1,
		'close_size'  => 40,
		'close_icon'  => 18,
		'close_bg'    => '#ffffff',
		'close_color' => '#000000',
	);
}

function popplate_get_settings() {
	$d     = popplate_defaults();
	$saved = get_option( POPPLATE_OPTION, null );
	$s = wp_parse_args( is_array( $saved ) ? $saved : array(), $d );

	// Popups are their own items since 1.1 (includes/popups.php); drop any 1.0.x leftovers.
	unset( $s['popups'] );

	// Stored values end up in inline CSS and HTML attributes, so check every one again.
	foreach ( popplate_ranges() as $k => $r ) {
		$s[ $k ] = is_numeric( $s[ $k ] ) ? max( $r[0], min( $r[1], (int) $s[ $k ] ) ) : $d[ $k ];
	}
	foreach ( popplate_color_keys() as $k ) {
		$c       = is_string( $s[ $k ] ) ? sanitize_hex_color( $s[ $k ] ) : '';
		$s[ $k ] = $c ? $c : $d[ $k ];
	}
	$bg      = is_string( $s['bg'] ) ? sanitize_hex_color( $s['bg'] ) : '';
	$s['bg'] = $bg ? $bg : '';
	foreach ( popplate_pad_keys() as $k ) {
		if ( ! is_array( $s[ $k ] ) || 4 !== count( $s[ $k ] ) ) {
			$s[ $k ] = $d[ $k ];
		}
		$s[ $k ] = array_map(
			function ( $v ) {
				return max( 0, min( 200, (int) $v ) );
			},
			array_values( $s[ $k ] )
		);
	}
	foreach ( popplate_choices() as $k => $allowed ) {
		if ( ! in_array( $s[ $k ], $allowed, true ) ) {
			$s[ $k ] = $d[ $k ];
		}
	}
	foreach ( popplate_flag_keys() as $k ) {
		$s[ $k ] = empty( $s[ $k ] ) ? 0 : 1;
	}

	return $s;
}

function popplate_sanitize( $in ) {
	$d   = popplate_defaults();
	$out = $d;
	$in  = is_array( $in ) ? $in : array();

	foreach ( popplate_ranges() as $k => $r ) {
		$v         = ( isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ) ? (int) $in[ $k ] : $d[ $k ];
		$out[ $k ] = max( $r[0], min( $r[1], $v ) );
	}

	foreach ( popplate_pad_keys() as $k ) {
		$vals = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$v      = ( isset( $in[ $k ] ) && is_array( $in[ $k ] ) && isset( $in[ $k ][ $i ] ) ) ? (int) $in[ $k ][ $i ] : 0;
			$vals[] = max( 0, min( 200, $v ) );
		}
		$out[ $k ] = $vals;
	}

	foreach ( popplate_color_keys() as $k ) {
		$c         = ( isset( $in[ $k ] ) && is_string( $in[ $k ] ) ) ? sanitize_hex_color( $in[ $k ] ) : '';
		$out[ $k ] = $c ? $c : $d[ $k ];
	}
	$bg        = ( isset( $in['bg'] ) && is_string( $in['bg'] ) ) ? sanitize_hex_color( $in['bg'] ) : '';
	$out['bg'] = $bg ? $bg : '';

	foreach ( popplate_flag_keys() as $k ) {
		$out[ $k ] = ! empty( $in[ $k ] ) ? 1 : 0;
	}

	foreach ( popplate_choices() as $k => $allowed ) {
		$out[ $k ] = ( isset( $in[ $k ] ) && in_array( $in[ $k ], $allowed, true ) ) ? $in[ $k ] : $d[ $k ];
	}

	return $out;
}

function popplate_get_templates() {
	$posts = get_posts(
		array(
			'post_type'   => 'elementor_library',
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
		)
	);
	// Leave out the Site Kit (Elementor's global styles), which is not content.
	return array_values(
		array_filter(
			$posts,
			function ( $p ) {
				return 'kit' !== get_post_meta( $p->ID, '_elementor_template_type', true );
			}
		)
	);
}
