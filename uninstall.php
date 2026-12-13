<?php
/**
 * Uninstall routine.
 *
 * Scheduled events are always removed. Trials, terms and settings are
 * removed only when the site owner opted in on the Display settings tab.
 *
 * @package KCTS
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'kcts_run' );
wp_clear_scheduled_hook( 'kcts_run_once' );

$kcts_settings = get_option( 'kcts_settings', array() );

if ( empty( $kcts_settings['remove_data'] ) ) {
	return;
}

$kcts_taxonomies = array( 'kcts_condition', 'kcts_phase', 'kcts_status', 'kcts_location' );

// The plugin is not loaded during uninstall, so register what is being removed.
register_post_type( 'kcts_trial' );
register_post_status( 'kcts_closed' );

foreach ( $kcts_taxonomies as $kcts_taxonomy ) {
	register_taxonomy( $kcts_taxonomy, 'kcts_trial', array( 'hierarchical' => 'kcts_location' === $kcts_taxonomy ) );
}

do {
	$kcts_posts = get_posts(
		array(
			'post_type'      => 'kcts_trial',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'kcts_closed' ),
			'posts_per_page' => 100,
			'fields'         => 'ids',
		)
	);

	foreach ( $kcts_posts as $kcts_post_id ) {
		wp_delete_post( $kcts_post_id, true );
	}
} while ( $kcts_posts );

foreach ( $kcts_taxonomies as $kcts_taxonomy ) {
	$kcts_terms = get_terms(
		array(
			'taxonomy'   => $kcts_taxonomy,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);

	if ( is_wp_error( $kcts_terms ) ) {
		continue;
	}

	foreach ( $kcts_terms as $kcts_term_id ) {
		wp_delete_term( $kcts_term_id, $kcts_taxonomy );
	}
}

delete_option( 'kcts_settings' );
delete_option( 'kcts_status' );
delete_option( 'kcts_log' );
delete_option( 'kcts_flush_rewrite' );
// WordPress caches the hierarchy of the location taxonomy in this option.
delete_option( 'kcts_location_children' );
delete_transient( 'kcts_lock_default' );
