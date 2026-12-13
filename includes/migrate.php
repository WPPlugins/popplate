<?php
/**
 * One-time upgrades: the stats table and moving 1.0.x popups (one settings option) into popup posts.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'POPPLATE_DB_VERSION', 2 );

function popplate_stats_table() {
	global $wpdb;
	return $wpdb->prefix . 'popplate_stats';
}

function popplate_install_stats_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = popplate_stats_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$table} (
  day DATE NOT NULL,
  popup_id BIGINT UNSIGNED NOT NULL,
  source VARCHAR(100) NOT NULL DEFAULT '',
  opens INT UNSIGNED NOT NULL DEFAULT 0,
  sent INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,popup_id,source)
) {$charset};"
	);
}

/**
 * Turn the 1.0.x popups array (name => array( template, width ) or name => template ID)
 * into rows to create. Names already in $existing_names are skipped, so a re-run adds nothing.
 */
function popplate_legacy_to_popups( $legacy, array $existing_names ) {
	$rows = array();
	if ( ! is_array( $legacy ) ) {
		return $rows;
	}
	foreach ( $legacy as $name => $v ) {
		$name = popplate_clean_name( $name );
		if ( is_array( $v ) ) {
			$tpl   = absint( isset( $v['template'] ) ? $v['template'] : 0 );
			$width = absint( isset( $v['width'] ) ? $v['width'] : 0 );
		} else {
			$tpl   = absint( $v );
			$width = 0;
		}
		if ( '' === $name || ! $tpl || in_array( $name, $existing_names, true ) ) {
			continue;
		}
		$existing_names[] = $name;
		$rows[]           = array(
			'name'     => $name,
			'title'    => ucwords( str_replace( array( '-', '_' ), ' ', $name ) ),
			'template' => $tpl,
			'width'    => $width,
		);
	}
	return $rows;
}

/**
 * 1.0.x printed every popup on every page. After the upgrade a popup loads only where Popplate sees
 * a link to it, so popups whose link it cannot see anywhere keep loading on every page.
 *
 * @return array name => bool (true = load on every page)
 */
function popplate_migration_always( array $names, array $visible_names ) {
	$out = array();
	foreach ( $names as $name ) {
		$out[ $name ] = ! in_array( $name, $visible_names, true );
	}
	return $out;
}

/* The popups array exactly as 1.0.x stored it. */
function popplate_legacy_popups_source() {
	$saved = get_option( POPPLATE_OPTION, null );
	return ( is_array( $saved ) && isset( $saved['popups'] ) && is_array( $saved['popups'] ) ) ? $saved['popups'] : array();
}

function popplate_maybe_upgrade() {
	if ( (int) get_option( 'popplate_db_version', 0 ) >= POPPLATE_DB_VERSION ) {
		return;
	}
	// Two requests at once must not both migrate.
	if ( get_transient( 'popplate_upgrading' ) ) {
		return;
	}
	set_transient( 'popplate_upgrading', 1, 60 );

	popplate_install_stats_table();

	$legacy = popplate_legacy_popups_source();
	$rows   = popplate_legacy_to_popups( $legacy, popplate_taken_names() );
	$always = popplate_migration_always( wp_list_pluck( $rows, 'name' ), $rows ? popplate_site_link_names() : array() );
	foreach ( $rows as $i => $row ) {
		$id = wp_insert_post(
			array(
				'post_type'   => POPPLATE_CPT,
				'post_status' => 'publish',
				'post_title'  => $row['title'],
				'menu_order'  => $i,
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			// Leave the version alone so the next request tries again.
			delete_transient( 'popplate_upgrading' );
			return;
		}
		popplate_save_popup_meta(
			$id,
			array(
				'name'     => $row['name'],
				'template' => $row['template'],
				'width'    => $row['width'],
				'where'    => array(
					'mode'   => 'site',
					'pages'  => array(),
					'always' => $always[ $row['name'] ],
				),
			)
		);
	}
	// Names are written after wp_insert_post(), so refresh the cached page lists now.
	popplate_bump_need_version();
	if ( $rows ) {
		update_option( 'popplate_upgrade_notice', array_keys( array_filter( $always ) ), false );
	}

	if ( $legacy ) {
		add_option( 'popplate_legacy_popups', $legacy, '', 'no' );
	}
	$settings = get_option( POPPLATE_OPTION, null );
	if ( is_array( $settings ) && array_key_exists( 'popups', $settings ) ) {
		unset( $settings['popups'] );
		update_option( POPPLATE_OPTION, $settings );
	}

	update_option( 'popplate_db_version', POPPLATE_DB_VERSION );
	delete_transient( 'popplate_upgrading' );
}
add_action( 'init', 'popplate_maybe_upgrade', 20 );
