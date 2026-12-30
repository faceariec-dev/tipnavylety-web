<?php
/**
 * Tipnavylety – funkce šablony.
 */
defined( 'ABSPATH' ) || exit;

// Verze souborů podle času nahrání, aby prohlížeč po každé úpravě šablony stáhl nové styly a skripty.
define( 'TNV_VER', '1.0.0.' . max( (int) @filemtime( __DIR__ . '/assets/style.css' ), (int) @filemtime( __DIR__ . '/assets/wp.css' ), (int) @filemtime( __DIR__ . '/assets/app.js' ) ) );
define( 'TNV_DIR', __DIR__ );

require TNV_DIR . '/inc/setup.php';
require TNV_DIR . '/inc/meta.php';
require TNV_DIR . '/inc/helpers.php';
require TNV_DIR . '/inc/customizer.php';
require TNV_DIR . '/inc/redirects.php';
require TNV_DIR . '/inc/contact.php';
require TNV_DIR . '/inc/magazin.php';
require TNV_DIR . '/inc/anketa.php';

// Jednorázově: stránka Dovolená (zatím jen Baška Voda) se přepne do konceptu, dokud nebude naplněná.
// Znovu ji zobrazíte ve Stránky → Dovolená → Publikovat; odkazy v menu a na úvodu se pak vrátí samy.
add_action( 'init', function () {
	if ( get_option( 'tnv_dovolena_skryta' ) ) {
		return;
	}
	$p = get_page_by_path( 'dovolena' );
	if ( $p && 'publish' === $p->post_status ) {
		wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'draft' ) );
	}
	update_option( 'tnv_dovolena_skryta', 1, false );
}, 20 );

// Dokud je Dovolená v konceptu, její adresa dočasně (302) vede na úvod místo chyby 404.
add_action( 'template_redirect', function () {
	if ( is_404() && ! tnv_page_live( 'dovolena' ) && preg_match( '#^/dovolena(-chorvatsko)?/?$#', (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ) ) {
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
}, 1 );
