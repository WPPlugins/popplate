<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Keep everything if the other edition (Free or Pro) is still installed.
$popplate_installed = 0;
foreach ( array( '/popplate/popplate.php', '/popplate-pro/popplate.php' ) as $popplate_file ) {
	if ( file_exists( WP_PLUGIN_DIR . $popplate_file ) ) {
		++$popplate_installed;
	}
}
if ( $popplate_installed > 1 ) {
	return;
}

global $wpdb;

// Popups (posts of type popplate_popup) and their settings.
$popplate_ids = get_posts(
	array(
		'post_type'        => 'popplate_popup',
		'post_status'      => 'any',
		'numberposts'      => -1,
		'fields'           => 'ids',
	)
);
foreach ( $popplate_ids as $popplate_id ) {
	wp_delete_post( $popplate_id, true );
}

// Daily stats.
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'popplate_stats' ); // phpcs:ignore WordPress.DB

// Options, cached page lists and the cleanup job.
foreach ( array( 'popplate_settings', 'popplate_db_version', 'popplate_legacy_popups', 'popplate_need_ver', 'popplate_upgrade_notice' ) as $popplate_option ) {
	delete_option( $popplate_option );
}
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_popplate\_need\_%' OR option_name LIKE '\_transient\_timeout\_popplate\_need\_%'" ); // phpcs:ignore WordPress.DB
wp_clear_scheduled_hook( 'popplate_stats_cleanup' );
