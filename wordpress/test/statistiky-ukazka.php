<?php
/** Ukázková čísla za 60 dní pro snímky přehledu. Jen pro zkušební web. */
global $wpdb;
$t = $wpdb->prefix . 'tvs_dny';
$wpdb->query( "DELETE FROM $t" );
$add = function ( $day, $kind, $name, $title, $u, $n, $z ) use ( $wpdb, $t ) {
	$wpdb->insert( $t, array( 'den' => $day, 'druh' => $kind, 'klic' => md5( $name ), 'nazev' => $name, 'titulek' => $title, 'uzivatele' => $u, 'navstevy' => $n, 'zobrazeni' => $z ) );
};
$pages = get_posts( array( 'post_type' => 'vylet', 'numberposts' => 9, 'orderby' => 'ID', 'order' => 'ASC' ) );
mt_srand( 7 );
for ( $i = 59; $i >= 0; $i-- ) {
	$day = ( new DateTimeImmutable( 'today', wp_timezone() ) )->modify( "-$i days" );
	$d   = $day->format( 'Y-m-d' );
	$u   = mt_rand( 60, 110 ) + ( $day->format( 'N' ) > 5 ? 60 : 0 );
	$n   = (int) round( $u * 1.2 );
	$add( $d, 'celkem', '', '', $u, $n, $n * 3 );
	foreach ( array( array( 'Google', 'Vyhledávače', .5 ), array( 'Seznam', 'Vyhledávače', .2 ), array( 'Facebook', 'Sociální sítě', .12 ), array( 'kudyznudy.cz', 'Odkazující weby', .05 ), array( 'Přímo nebo neznámo', 'Přímo', .13 ) ) as $s ) {
		$add( $d, 'zdroj', $s[0], $s[1], (int) ( $u * $s[2] ), (int) ( $n * $s[2] ), (int) ( $n * $s[2] ) );
	}
	$add( $d, 'zarizeni', 'Mobil a tablet', '', (int) ( $u * .7 ), (int) ( $n * .7 ), $n );
	$add( $d, 'zarizeni', 'Počítač', '', (int) ( $u * .3 ), (int) ( $n * .3 ), $n );
	foreach ( $pages as $k => $p ) {
		$z = (int) ( $n / ( $k + 2 ) );
		$add( $d, 'stranka', wp_parse_url( get_permalink( $p ), PHP_URL_PATH ), get_the_title( $p ) . ' | ' . get_bloginfo( 'name' ), $z, $z, $z );
	}
}
