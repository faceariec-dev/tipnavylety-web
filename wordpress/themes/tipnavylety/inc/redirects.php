<?php
/**
 * Staré adresy z Webnode: 301 na nové stránky, 410 pro smazané (Extra zprávy).
 * Seznam je v inc/redirects.csv (source,target; target „410“ = trvale smazáno).
 */
defined( 'ABSPATH' ) || exit;

function tnv_redirect_map() {
	$map = get_transient( 'tnv_redirects_v' . TNV_VER );
	if ( is_array( $map ) ) {
		return $map;
	}
	$map  = array();
	$file = TNV_DIR . '/inc/redirects.csv';
	if ( is_readable( $file ) && ( $fh = fopen( $file, 'r' ) ) ) {
		fgetcsv( $fh );
		while ( ( $row = fgetcsv( $fh ) ) !== false ) {
			if ( count( $row ) >= 2 ) {
				$map[ tnv_norm_path( $row[0] ) ] = $row[1];
			}
		}
		fclose( $fh );
	}
	set_transient( 'tnv_redirects_v' . TNV_VER, $map, DAY_IN_SECONDS );
	return $map;
}

function tnv_norm_path( $p ) {
	$p = strtolower( rawurldecode( (string) wp_parse_url( $p, PHP_URL_PATH ) ) );
	return '/' . trim( $p, '/' ) . '/';
}

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = tnv_norm_path( $_SERVER['REQUEST_URI'] ?? '/' );
	// odečíst případnou podsložku instalace (např. testovací subdoména ve složce)
	$base = tnv_norm_path( home_url( '/' ) );
	if ( '/' !== $base && 0 === strpos( $path, $base ) ) {
		$path = '/' . substr( $path, strlen( $base ) );
	}
	$map = tnv_redirect_map();
	if ( ! isset( $map[ $path ] ) ) {
		// stránkování starých výpisů (…/newscbm_123/10/, …/productscbm_123/10/) → bez něj
		$base_path = preg_replace( '~(news|products)cbm_\d+/\d+/$~', '', $path );
		if ( $base_path === $path || ! isset( $map[ $base_path ] ) ) {
			return;
		}
		$path = $base_path;
	}
	$target = $map[ $path ];
	if ( '410' === $target ) {
		status_header( 410 );
		nocache_headers();
		set_query_var( 'tnv_gone', true );
		return; // vykreslí se 404.php s textem pro smazanou stránku
	}
	wp_safe_redirect( home_url( $target ), 301, 'Tipnavylety' );
	exit;
}, 1 );
