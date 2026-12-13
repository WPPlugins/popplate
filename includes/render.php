<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* True when an older plugin that prints the same popups is still active. */
function popplate_legacy_active() {
	return false;
}

function popplate_is_elementor_preview() {
	return class_exists( '\Elementor\Plugin' )
		&& isset( \Elementor\Plugin::$instance->preview )
		&& \Elementor\Plugin::$instance->preview->is_preview_mode();
}

function popplate_hex_to_rgba( $hex, $opacity ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$r = hexdec( substr( $hex, 0, 2 ) );
	$g = hexdec( substr( $hex, 2, 2 ) );
	$b = hexdec( substr( $hex, 4, 2 ) );
	return sprintf( 'rgba(%d,%d,%d,%s)', $r, $g, $b, round( ( (int) $opacity ) / 100, 2 ) );
}

function popplate_close_svg() {
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5L5 19"/></svg>';
}

/* Allowed tags for printing the close icon through wp_kses(). */
function popplate_svg_kses() {
	return array(
		'svg'  => array(
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'aria-hidden'     => true,
			'focusable'       => true,
		),
		'path' => array( 'd' => true ),
	);
}

/* Render an Elementor Saved Template (works in Elementor Free). */
function popplate_render_template( $id ) {
	$id = absint( $id );
	if ( ! $id || ! did_action( 'elementor/loaded' ) ) {
		return '';
	}
	if ( 'elementor_library' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	if ( post_password_required( $id ) ) {
		return '';
	}
	if ( get_the_ID() === $id ) {
		return '';
	}
	// A template that contains its own shortcode (directly or through another
	// template) would otherwise render forever and crash the page.
	static $rendering = array();
	if ( isset( $rendering[ $id ] ) ) {
		return '';
	}
	$rendering[ $id ] = true;
	$html             = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
	unset( $rendering[ $id ] );
	return $html;
}

/* Shortcode: [popplate_template id="123"]. */
function popplate_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'popplate_template' );
	return popplate_render_template( $atts['id'] );
}
add_shortcode( 'popplate_template', 'popplate_shortcode' );

function popplate_css_vars( $s ) {
	$vars = array(
		'--popplate-overlay'     => popplate_hex_to_rgba( $s['overlay'], $s['overlay_op'] ),
		'--popplate-width'       => (int) $s['width'] . 'px',
		'--popplate-radius'      => (int) $s['radius'] . 'px',
		'--popplate-overflow'    => $s['radius'] > 0 ? 'hidden' : 'visible',
		'--popplate-pad'         => implode( 'px ', array_map( 'intval', $s['pad_d'] ) ) . 'px',
		'--popplate-bg'          => $s['bg'] ? $s['bg'] : 'transparent',
		'--popplate-close-size'  => (int) $s['close_size'] . 'px',
		'--popplate-close-icon'  => (int) $s['close_icon'] . 'px',
		'--popplate-close-bg'    => $s['close_bg'],
		'--popplate-close-color' => $s['close_color'],
	);


	$css = '';
	foreach ( $vars as $k => $v ) {
		$css .= $k . ':' . $v . ';';
	}
	return ':root{' . $css . '}';
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( popplate_legacy_active() ) {
			return;
		}
		// Smart loading: nothing is added to pages that cannot open a popup.
		if ( ! popplate_needed_popups() ) {
			return;
		}
		$s = popplate_get_settings();
		wp_enqueue_style( 'popplate', POPPLATE_URL . 'assets/popplate.css', array(), POPPLATE_VERSION );
		wp_add_inline_style( 'popplate', popplate_css_vars( $s ) );
		wp_enqueue_script( 'popplate', POPPLATE_URL . 'assets/popplate.js', array(), POPPLATE_VERSION, true );
		$config = array(
			'rest'  => esc_url_raw( rest_url( 'popplate/v1/event' ) ),
			'page'  => is_singular() ? wp_strip_all_tags( get_the_title( get_queried_object_id() ) ) : wp_strip_all_tags( get_bloginfo( 'name' ) ),
			'stats' => true,
		);
		wp_add_inline_script( 'popplate', 'window.popplateConfig = ' . wp_json_encode( $config ) . ';', 'before' );
	}
);

add_action(
	'wp_footer',
	function () {
		if ( is_admin() || popplate_legacy_active() || popplate_is_elementor_preview() ) {
			return;
		}
		$needed = popplate_needed_popups();
		if ( ! $needed ) {
			return;
		}
		$s      = popplate_get_settings();
		$popups = popplate_get_popups();
		foreach ( $needed as $id ) {
			if ( ! isset( $popups[ $id ] ) ) {
				continue;
			}
			$p     = $popups[ $id ];
			$name  = $p['name'];
			$attrs = '';
			foreach ( popplate_popup_attrs( $p, is_singular() ? (int) get_queried_object_id() : 0 ) as $attr => $val ) {
				$attrs .= ' ' . $attr . '="' . esc_attr( $val ) . '"';
			}
			$content = popplate_render_template( $p['template'] );
			if ( ! $content ) {
				continue;
			}
			$style = '';
			printf(
				'<div class="popplate-popup" id="popup-%1$s" role="dialog" aria-modal="true" aria-label="%2$s" tabindex="-1" data-anim="%3$s" data-backdrop="%4$d" data-esc="%5$d"%6$s%7$s>',
				esc_attr( $name ),
				esc_attr( ucwords( str_replace( array( '-', '_' ), ' ', $name ) ) ),
				esc_attr( $s['anim'] ),
				(int) $s['close_bd'],
				(int) $s['close_esc'],
				$style ? ' style="' . esc_attr( $style ) . '"' : '',
				$attrs // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each value escaped with esc_attr() above.
			);
			echo '<div class="popplate-box">';
			echo '<button type="button" class="popplate-close" aria-label="' . esc_attr__( 'Close', 'popplate' ) . '">' . wp_kses( popplate_close_svg(), popplate_svg_kses() ) . '</button>';
			echo '<div class="popplate-content">';
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builder output, already escaped by Elementor; filtering it would break forms.
			echo '</div></div></div>';
		}
	},
	5
);
