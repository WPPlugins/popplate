<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'popplate_group',
			POPPLATE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'popplate_sanitize',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=' . POPPLATE_CPT, __( 'Popplate Settings', 'popplate' ), __( 'Settings', 'popplate' ), 'manage_options', 'popplate-settings', 'popplate_settings_page' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( POPPLATE_CPT . '_page_popplate-settings' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'popplate-admin', POPPLATE_URL . 'assets/admin.css', array(), POPPLATE_VERSION );
		wp_enqueue_script( 'popplate-admin', POPPLATE_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), POPPLATE_VERSION, true );
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( POPPLATE_FILE ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( POPPLATE_HOME ) . '" target="_blank" rel="noopener">' . esc_html__( 'Go Pro', 'popplate' ) . '</a>' );
		array_unshift( $links, '<a href="' . esc_url( popplate_settings_url() ) . '">' . esc_html__( 'Settings', 'popplate' ) . '</a>' );
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . POPPLATE_CPT ) ) . '">' . esc_html__( 'Popups', 'popplate' ) . '</a>' );
		return $links;
	}
);


/* Field helpers */
function popplate_num_input( $s, $key, $min, $max, $unit = 'px' ) {
	printf(
		'<input type="number" class="small-text popplate-in" data-k="%1$s" name="%2$s[%1$s]" min="%3$d" max="%4$d" value="%5$d"> %6$s',
		esc_attr( $key ),
		esc_attr( POPPLATE_OPTION ),
		(int) $min,
		(int) $max,
		(int) $s[ $key ],
		esc_html( $unit )
	);
}

function popplate_color_input( $s, $key, $default = '' ) {
	printf(
		'<input type="text" class="popplate-color popplate-in" data-k="%1$s" name="%2$s[%1$s]" value="%3$s" data-default-color="%4$s">',
		esc_attr( $key ),
		esc_attr( POPPLATE_OPTION ),
		esc_attr( $s[ $key ] ),
		esc_attr( $default )
	);
}

function popplate_pad_inputs( $s, $key ) {
	$labels = array( __( 'Top', 'popplate' ), __( 'Right', 'popplate' ), __( 'Bottom', 'popplate' ), __( 'Left', 'popplate' ) );
	foreach ( $labels as $i => $label ) {
		printf(
			'<label class="popplate-pad-label">%1$s <input type="number" class="small-text popplate-in" data-k="%2$s_%3$d" name="%4$s[%2$s][%3$d]" min="0" max="200" value="%5$d"></label>',
			esc_html( $label ),
			esc_attr( $key ),
			(int) $i,
			esc_attr( POPPLATE_OPTION ),
			(int) $s[ $key ][ $i ]
		);
	}
	echo ' px';
}

function popplate_select( $s, $key, $options ) {
	printf( '<select class="popplate-in" data-k="%1$s" name="%2$s[%1$s]">', esc_attr( $key ), esc_attr( POPPLATE_OPTION ) );
	foreach ( $options as $v => $label ) {
		printf(
			'<option value="%1$s"%2$s>%3$s</option>',
			esc_attr( $v ),
			selected( $s[ $key ], $v, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $label )
		);
	}
	echo '</select>';
}

function popplate_checkbox( $s, $key, $label ) {
	printf(
		'<label><input type="checkbox" class="popplate-in" data-k="%1$s" name="%2$s[%1$s]" value="1"%3$s> %4$s</label>',
		esc_attr( $key ),
		esc_attr( POPPLATE_OPTION ),
		checked( ! empty( $s[ $key ] ), true, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html( $label )
	);
}

function popplate_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$s = popplate_get_settings();

	$anim_labels = array(
		'none'  => __( 'None', 'popplate' ),
		'fade'  => __( 'Fade', 'popplate' ),
		'zoom'  => __( 'Zoom in', 'popplate' ),
		'slide' => __( 'Slide up', 'popplate' ),
	);
	$anim_opts   = array();
	foreach ( popplate_anim_choices() as $a ) {
		$anim_opts[ $a ] = $anim_labels[ $a ];
	}

	$tabs = array(
		'box'      => __( 'Popup box', 'popplate' ),
		'close'    => __( 'Close button', 'popplate' ),
		'backdrop' => __( 'Backdrop & animation', 'popplate' ),
		'behavior' => __( 'Behavior', 'popplate' ),
		'help'     => __( 'How to use', 'popplate' ),
	);
	$tabs['pro'] = __( 'Go Pro', 'popplate' );
	?>
	<div class="wrap popplate-wrap">
		<h1><?php echo esc_html( POPPLATE_PRO ? 'Popplate Pro' : 'Popplate' ); ?></h1>
		<p>
			<?php esc_html_e( 'Template popups for Elementor, by', 'popplate' ); ?> <a href="https://abbaszaidii.com" target="_blank" rel="noopener">Abbaszaidi</a> &middot;
			<?php
			/* translators: %s: plugin version. */
			echo esc_html( sprintf( __( 'Version %s', 'popplate' ), POPPLATE_VERSION ) );
			?>
		</p>

		<?php if ( ! did_action( 'elementor/loaded' ) ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Elementor is not active. Please activate Elementor so Saved Templates can be displayed.', 'popplate' ); ?></p></div>
		<?php endif; ?>


		<?php settings_errors(); ?>

		<h2 class="nav-tab-wrapper popplate-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Popplate settings', 'popplate' ); ?>">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<a href="#tab-<?php echo esc_attr( $key ); ?>" class="nav-tab" role="tab" id="popplate-tabbtn-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>" aria-controls="popplate-tab-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</h2>

		<form method="post" action="options.php">
			<?php settings_fields( 'popplate_group' ); ?>

			<div id="popplate-prev-stage" data-show-on="box close backdrop">
				<div id="popplate-prev-wrap">
					<div id="popplate-prev-box">
						<button type="button" id="popplate-prev-close" aria-label="<?php esc_attr_e( 'Close', 'popplate' ); ?>"><?php echo wp_kses( popplate_close_svg(), popplate_svg_kses() ); ?></button>
						<div id="popplate-prev-content">
							<div class="popplate-prev-form">
								<div class="popplate-prev-field">FULL NAME</div>
								<div class="popplate-prev-field">EMAIL ADDRESS</div>
								<div class="popplate-prev-btn">SUBMIT</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="popplate-panel" id="popplate-tab-box" role="tabpanel" data-panel="box" aria-labelledby="popplate-tabbtn-box">
				<h2><?php esc_html_e( 'Popup box', 'popplate' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Default max width', 'popplate' ); ?></th><td><?php popplate_num_input( $s, 'width', 280, 1400 ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Border radius', 'popplate' ); ?></th><td><?php popplate_num_input( $s, 'radius', 0, 100 ); ?> <span class="description"><?php esc_html_e( '0 = square corners', 'popplate' ); ?></span></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Padding (desktop)', 'popplate' ); ?></th><td><?php popplate_pad_inputs( $s, 'pad_d' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Box background', 'popplate' ); ?></th><td><?php popplate_color_input( $s, 'bg' ); ?> <span class="description"><?php esc_html_e( 'Leave empty to use the background of the template itself.', 'popplate' ); ?></span></td></tr>
				</table>
			</div>

			<div class="popplate-panel" id="popplate-tab-close" role="tabpanel" data-panel="close" aria-labelledby="popplate-tabbtn-close">
				<h2><?php esc_html_e( 'Close button', 'popplate' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Button size', 'popplate' ); ?></th><td><?php popplate_num_input( $s, 'close_size', 20, 100 ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Icon size', 'popplate' ); ?></th><td><?php popplate_num_input( $s, 'close_icon', 8, 60 ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Background color', 'popplate' ); ?></th><td><?php popplate_color_input( $s, 'close_bg', '#ffffff' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Icon color', 'popplate' ); ?></th><td><?php popplate_color_input( $s, 'close_color', '#000000' ); ?></td></tr>
				</table>
			</div>

			<div class="popplate-panel" id="popplate-tab-backdrop" role="tabpanel" data-panel="backdrop" aria-labelledby="popplate-tabbtn-backdrop">
				<h2><?php esc_html_e( 'Backdrop and animation', 'popplate' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Backdrop color', 'popplate' ); ?></th><td><?php popplate_color_input( $s, 'overlay', '#000000' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Backdrop opacity', 'popplate' ); ?></th><td><?php popplate_num_input( $s, 'overlay_op', 0, 100, '%' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Animation', 'popplate' ); ?></th><td><?php popplate_select( $s, 'anim', $anim_opts ); ?>
					</td></tr>
				</table>
			</div>

			<div class="popplate-panel" id="popplate-tab-behavior" role="tabpanel" data-panel="behavior" aria-labelledby="popplate-tabbtn-behavior">
				<h2><?php esc_html_e( 'Behavior', 'popplate' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Closing', 'popplate' ); ?></th><td>
						<?php popplate_checkbox( $s, 'close_bd', __( 'Close when the backdrop is clicked', 'popplate' ) ); ?><br>
						<?php popplate_checkbox( $s, 'close_esc', __( 'Close when the Escape key is pressed', 'popplate' ) ); ?>
					</td></tr>
				</table>
			</div>

			<div class="popplate-panel" id="popplate-tab-help" role="tabpanel" data-panel="help" aria-labelledby="popplate-tabbtn-help">
				<h2><?php esc_html_e( 'How to use', 'popplate' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: link to the popups list. */
						esc_html__( 'Create and manage popups under %s. Ways to open a popup:', 'popplate' ),
						'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . POPPLATE_CPT ) ) . '">' . esc_html__( 'Popplate > Popups', 'popplate' ) . '</a>'
					);
					?>
				</p>
				<ul class="popplate-list">
					<li><?php esc_html_e( 'Link:', 'popplate' ); ?> <code>#popup-name</code></li>
					<li><?php esc_html_e( 'CSS class on any Elementor widget:', 'popplate' ); ?> <code>popplate-open-name</code></li>
					<li><?php esc_html_e( 'Page URL (opens when the page loads; the popup must be loaded on that page):', 'popplate' ); ?> <code>https://yoursite.com/contact/#popup-name</code></li>
					<li><?php esc_html_e( 'The Popplate Button widget in Elementor, which lists your popups', 'popplate' ); ?></li>
					<li><?php esc_html_e( 'Shortcode for any Saved Template:', 'popplate' ); ?> <code>[popplate_template id="123"]</code></li>
				</ul>
				<p class="description"><?php esc_html_e( 'Elementor is a trademark of Elementor Ltd. Popplate is an independent plugin and is not affiliated with Elementor Ltd.', 'popplate' ); ?></p>
			</div>

			<div class="popplate-panel" id="popplate-tab-pro" role="tabpanel" data-panel="pro" aria-labelledby="popplate-tabbtn-pro">
				<h2>Popplate Pro</h2>
				<p><?php esc_html_e( 'Everything in the free version, plus:', 'popplate' ); ?></p>
				<ul class="popplate-list">
					<li><?php esc_html_e( 'Per-popup max width and a Duplicate button for popups', 'popplate' ); ?></li>
					<li><?php esc_html_e( 'Mobile padding, separate from desktop', 'popplate' ); ?></li>
					<li><?php esc_html_e( 'Close button shape, position, offset and hover colors', 'popplate' ); ?></li>
					<li><?php esc_html_e( 'Backdrop blur, zoom and slide animations with adjustable speed', 'popplate' ); ?></li>
					<li><?php esc_html_e( 'Shadow control and top or center position', 'popplate' ); ?></li>
				</ul>
				<p><a class="button button-primary" href="<?php echo esc_url( POPPLATE_HOME ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Popplate Pro', 'popplate' ); ?></a></p>
			</div>

			<?php submit_button( __( 'Save settings', 'popplate' ) ); ?>
		</form>
	</div>
	<?php
}
