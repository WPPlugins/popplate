<?php
/**
 * Popup analytics: daily totals of opens and form sends per popup and per button.
 * No cookies, no IP addresses, nothing personal, nothing sent off the site.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check an incoming event. Returns array( popup, type, source ) or null when it must be ignored.
 *
 * @param array $params        Raw request parameters.
 * @param array $published_ids IDs of popups that are switched on.
 */
function popplate_validate_event( array $params, array $published_ids ) {
	if ( ! isset( $params['popup'], $params['type'] ) || ! is_scalar( $params['popup'] ) || ! is_scalar( $params['type'] ) ) {
		return null;
	}
	$popup = (int) $params['popup'];
	if ( ! in_array( $popup, array_map( 'intval', $published_ids ), true ) || ! in_array( $params['type'], array( 'open', 'sent' ), true ) ) {
		return null;
	}
	$source = ( isset( $params['source'] ) && is_scalar( $params['source'] ) ) ? sanitize_text_field( (string) $params['source'] ) : '';
	$source = function_exists( 'mb_substr' ) ? mb_substr( $source, 0, 100 ) : substr( $source, 0, 100 );
	return array(
		'popup'  => $popup,
		'type'   => $params['type'],
		'source' => $source,
	);
}

/* Most distinct button sources kept per popup per day; more fold into "" so the table cannot be flooded. */
define( 'POPPLATE_MAX_SOURCES', 50 );

function popplate_record_event( $popup_id, $type, $source ) {
	global $wpdb;
	$table = popplate_stats_table();
	$day   = current_time( 'Y-m-d' );
	if ( '' !== $source ) {
		$known = $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE day = %s AND popup_id = %d AND source = %s', $table, $day, (int) $popup_id, (string) $source ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $known ) {
			$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE day = %s AND popup_id = %d AND source <> ''", $table, $day, (int) $popup_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $count >= POPPLATE_MAX_SOURCES ) {
				$source = '';
			}
		}
	}
	$open = ( 'open' === $type ) ? 1 : 0;
	$sent = ( 'sent' === $type ) ? 1 : 0;
	$done = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			'INSERT INTO %i (day, popup_id, source, opens, sent) VALUES (%s, %d, %s, %d, %d) ON DUPLICATE KEY UPDATE opens = opens + %d, sent = sent + %d',
			$table,
			$day,
			(int) $popup_id,
			(string) $source,
			$open,
			$sent,
			$open,
			$sent
		)
	);
	return false !== $done;
}

/* Sum of one stats column per popup over the last $days days (today included). Missing popups get 0. */
function popplate_stats_totals( $column, array $popup_ids, $days ) {
	global $wpdb;
	$popup_ids = array_values( array_filter( array_map( 'intval', $popup_ids ) ) );
	$out       = array_fill_keys( $popup_ids, 0 );
	if ( ! $popup_ids || ! in_array( $column, array( 'opens', 'sent' ), true ) ) {
		return $out;
	}
	$since = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) ) - ( max( 1, (int) $days ) - 1 ) * DAY_IN_SECONDS );
	$in    = implode( ',', array_fill( 0, count( $popup_ids ), '%d' ) );
	$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- one %d per popup ID, built together with the values below.
			"SELECT popup_id, SUM(%i) AS total FROM %i WHERE day >= %s AND popup_id IN ({$in}) GROUP BY popup_id", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $in is only a list of %d placeholders.
			array_merge( array( $column, popplate_stats_table(), $since ), $popup_ids )
		)
	);
	foreach ( (array) $rows as $r ) {
		$out[ (int) $r->popup_id ] = (int) $r->total;
	}
	return $out;
}

function popplate_opens_totals( array $popup_ids, $days ) {
	return popplate_stats_totals( 'opens', $popup_ids, $days );
}

function popplate_sent_totals( array $popup_ids, $days ) {
	return popplate_stats_totals( 'sent', $popup_ids, $days );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'popplate/v1',
			'/event',
			array(
				'methods'             => 'POST',
				// Visitors are not logged in and cached pages carry stale nonces; the input is validated instead.
				'permission_callback' => '__return_true',
				'callback'            => function ( $request ) {
					// sendBeacon posts the JSON as text/plain, so read the raw body too.
					$params = $request->get_json_params();
					if ( ! is_array( $params ) ) {
						$params = json_decode( (string) $request->get_body(), true );
					}
					if ( ! is_array( $params ) ) {
						$params = $request->get_params();
					}
					$event = popplate_validate_event( $params, array_keys( popplate_get_popups() ) );
					if ( null === $event ) {
						return new WP_Error( 'popplate_bad_event', 'Invalid event.', array( 'status' => 400 ) );
					}
					popplate_record_event( $event['popup'], $event['type'], $event['source'] );
					return new WP_REST_Response( null, 204 );
				},
			)
		);
	}
);

/* Delete daily rows older than 13 months. */
function popplate_stats_cleanup() {
	global $wpdb;
	$cutoff = gmdate( 'Y-m-d', strtotime( '-13 months', strtotime( current_time( 'Y-m-d' ) ) ) );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE day < %s', popplate_stats_table(), $cutoff ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}
add_action( 'popplate_stats_cleanup', 'popplate_stats_cleanup' );
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'popplate_stats_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'popplate_stats_cleanup' );
		}
	},
	30
);
