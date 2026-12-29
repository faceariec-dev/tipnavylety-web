<?php
/** Smazání pluginu v administraci: pryč jdou i naměřená data. */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}tvs_dny" ); // phpcs:ignore WordPress.DB
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}tvs_lide" ); // phpcs:ignore WordPress.DB
delete_option( 'tvs_verze' );
delete_option( 'tvs_sul' );
delete_option( 'tvs_klic' );
