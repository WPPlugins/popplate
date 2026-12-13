<?php
/**
 * Plugin Name:       Popplate
 * Plugin URI:        https://abbaszaidii.com/popplate
 * Description:       Open any Elementor Saved Template, such as a MetForm contact form, in a click-to-open popup. Works with Elementor Free.
 * Version:           1.1.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Abbaszaidi
 * Author URI:        https://abbaszaidii.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       popplate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/*
 * Popplate Pro takes over when it is active. WordPress loads plugins in
 * alphabetical order, so without this check the free edition (popplate/)
 * would load first and switch Pro off.
 */
if ( ! function_exists( 'popplate_pro_is_active' ) ) {
	function popplate_pro_is_active() {
		$pro = 'popplate-pro/popplate.php';
		if ( in_array( $pro, (array) get_option( 'active_plugins', array() ), true ) ) {
			return true;
		}
		if ( is_multisite() ) {
			$network = (array) get_site_option( 'active_sitewide_plugins', array() );
			return isset( $network[ $pro ] );
		}
		return false;
	}
}
if ( popplate_pro_is_active() ) {
	return;
}

// Only one edition (Free or Pro) may run at a time.
if ( defined( 'POPPLATE_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'Popplate: another edition of Popplate is already active. Please deactivate one of them.', 'popplate' ) . '</p></div>';
			}
		}
	);
	return;
}

define( 'POPPLATE_VERSION', '1.1.2' );
define( 'POPPLATE_FILE', __FILE__ );
define( 'POPPLATE_DIR', plugin_dir_path( __FILE__ ) );
define( 'POPPLATE_URL', plugin_dir_url( __FILE__ ) );
define( 'POPPLATE_OPTION', 'popplate_settings' );
define( 'POPPLATE_HOME', 'https://abbaszaidii.com/popplate' );
define( 'POPPLATE_PRO', false );

require_once POPPLATE_DIR . 'includes/settings.php';
require_once POPPLATE_DIR . 'includes/popups.php';
require_once POPPLATE_DIR . 'includes/migrate.php';
require_once POPPLATE_DIR . 'includes/loading.php';
require_once POPPLATE_DIR . 'includes/stats.php';
require_once POPPLATE_DIR . 'includes/render.php';
require_once POPPLATE_DIR . 'includes/admin.php';
require_once POPPLATE_DIR . 'includes/admin-popups.php';
add_action(
	'elementor/widgets/register',
	function ( $widgets_manager ) {
		require_once POPPLATE_DIR . 'includes/widget-button.php';
		$widgets_manager->register( new Popplate_Button_Widget() );
	}
);
