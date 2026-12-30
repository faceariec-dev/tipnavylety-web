<?php
/**
 * Pomocné funkce pro šablony: obrázky, karty, výpisy, mapa, video.
 */
defined( 'ABSPATH' ) || exit;

/** Pořadí a krátké názvy kategorií. */
function tnv_categories() {
	return array(
		'atrakce' => array( 'Atrakce pro děti, zoo a lázně', 'Atrakce a zoo', 'a' ),
		'hrady'   => array( 'Hrady, zámky a rozhledny', 'Hrady a zámky', 'h' ),
		'muzea'   => array( 'Jeskyně, muzea a výstavy', 'Jeskyně a muzea', 'm' ),
		'mesta'   => array( 'Města a obce', 'Města a obce', 'o' ),
		'cyklo'   => array( 'Cyklovýlety', 'Cyklovýlety', 'c' ),
	);
}

function tnv_term( $post, $tax ) {
	$t = get_the_terms( $post, $tax );
	return ( $t && ! is_wp_error( $t ) ) ? $t[0] : null;
}

function tnv_cat_slug( $post ) {
	$t = tnv_term( $post, 'kategorie' );
	return $t ? $t->slug : '';
}

function tnv_cat_short( $post ) {
	if ( 'ubytovani' === get_post_type( $post ) ) {
		return 'Ubytování';
	}
	$c = tnv_categories();
	$s = tnv_cat_slug( $post );
	return isset( $c[ $s ] ) ? $c[ $s ][1] : '';
}

function tnv_region_name( $post ) {
	$t = tnv_term( $post, 'kraj' );
	return $t ? $t->name : '';
}

/** Krátký název bez dovětku za pomlčkou („Hrad Kokořín – romantická…“ → „Hrad Kokořín“). */
function tnv_short( $post ) {
	$title = get_the_title( $post );
	$parts = preg_split( '/\s+[-–]\s+/u', $title, 2 );
	return ( mb_strlen( $parts[0] ) >= 8 ) ? $parts[0] : $title;
}

/** Videa, která autor na YouTube smazal nebo zakázal vložit (ověřeno 30. 12. 2026). Na webu se nezobrazí. */
function tnv_dead_videos() {
	return array( '8x5KVRICZ_s', 'CgOeIDcgp44', 'GpGBWe_EqUE', 'PxZSw5Cev6g', 'X7sG1BYhe94', 'fCgBBtfJ2pw', 'S5pMCBtl7M4', 'VAr3IusgTQ4', 'X3WcSyTnFwM', 'b9XblwZzDsw' );
}

function tnv_videos( $post ) {
	$v = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( is_object( $post ) ? $post->ID : $post, 'tnv_videa', true ) ) ) );
	return array_values( array_diff( $v, tnv_dead_videos() ) );
}

function tnv_gallery_ids( $post ) {
	$id  = is_object( $post ) ? $post->ID : $post;
	$ids = array_values( array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( $id, 'tnv_galerie', true ) ) ) ) );
	$th  = get_post_thumbnail_id( $id );
	if ( $th ) {
		$ids = array_values( array_unique( array_merge( array( (int) $th ), $ids ) ) );
	}
	return $ids;
}

/**
 * Nejostřejší fotka místa na šířku: ID přílohy s největší šířkou (poměr stran aspoň 4:3), nebo 0.
 */
function tnv_widest_pic( $post ) {
	$best = 0;
	$bw   = 0;
	foreach ( tnv_gallery_ids( $post ) as $id ) {
		$m = wp_get_attachment_metadata( $id );
		$w = (int) ( $m['width'] ?? 0 );
		$h = (int) ( $m['height'] ?? 0 );
		if ( $w > $bw && $h && $w / $h >= 1.3 ) {
			$best = $id;
			$bw   = $w;
		}
	}
	return array( $best, $bw );
}

/**
 * Úvodní fotka titulní stránky: z doporučených výletů vybere ten s největší fotkou na šířku,
 * aby úvod nebyl rozmazaný. Výsledek se pamatuje 12 hodin.
 */
function tnv_hero_pick( $candidates ) {
	$cache = get_transient( 'tnv_hero_pick' );
	if ( is_array( $cache ) && get_post( $cache[0] ) && 'publish' === get_post_status( $cache[0] ) ) {
		return $cache;
	}
	$pick = array( 0, 0, 0 );
	foreach ( $candidates as $p ) {
		list( $id, $w ) = tnv_widest_pic( $p );
		if ( $w > $pick[2] ) {
			$pick = array( $p->ID, $id, $w );
		}
		if ( $w >= 1600 ) {
			break;
		}
	}
	if ( $pick[0] ) {
		set_transient( 'tnv_hero_pick', $pick, 12 * HOUR_IN_SECONDS );
	}
	return $pick;
}

/**
 * Fotky místa: z knihovny médií, nebo (dokud nejsou staženy) původní adresy ze starého webu.
 * Vrací pole [ ['full' => url, 'card' => url, 'hero' => url], … ].
 */
function tnv_pics( $post ) {
	$out = array();
	foreach ( tnv_gallery_ids( $post ) as $id ) {
		$full = wp_get_attachment_image_url( $id, 'full' );
		if ( $full ) {
			$out[] = array( 'full' => $full, 'card' => wp_get_attachment_image_url( $id, 'tnv-card' ), 'hero' => wp_get_attachment_image_url( $id, 'tnv-hero' ) );
		}
	}
	if ( ! $out ) {
		$remote = json_decode( (string) get_post_meta( is_object( $post ) ? $post->ID : $post, 'tnv_remote_pics', true ), true );
		foreach ( (array) $remote as $u ) {
			$out[] = array( 'full' => $u, 'card' => $u, 'hero' => $u );
		}
	}
	return $out;
}

/** URL hlavního obrázku: první fotka, nebo náhled YouTube videa. */
function tnv_img( $post, $size = 'tnv-card' ) {
	$pics = tnv_pics( $post );
	if ( $pics ) {
		return 'tnv-hero' === $size ? $pics[0]['hero'] : ( 'full' === $size ? $pics[0]['full'] : $pics[0]['card'] );
	}
	$v = tnv_videos( $post );
	return $v ? 'https://i.ytimg.com/vi/' . rawurlencode( $v[0] ) . '/hqdefault.jpg' : '';
}

function tnv_img_tag( $src, $alt, $class = '' ) {
	if ( ! $src ) {
		return '';
	}
	return '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy"' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>';
}

function tnv_geo( $post ) {
	$lat = (float) get_post_meta( $post->ID, 'tnv_lat', true );
	$lng = (float) get_post_meta( $post->ID, 'tnv_lng', true );
	return ( $lat && $lng ) ? array( 'lat' => $lat, 'lng' => $lng ) : null;
}

/** Data bodů pro mapu (atribut data-map). */
function tnv_pins( $posts ) {
	$c   = tnv_categories();
	$out = array();
	foreach ( $posts as $p ) {
		$g = tnv_geo( $p );
		if ( ! $g ) {
			continue;
		}
		$cs    = tnv_cat_slug( $p );
		$out[] = array(
			'id'  => $p->post_name,
			'lat' => round( $g['lat'], 5 ),
			'lng' => round( $g['lng'], 5 ),
			't'   => tnv_short( $p ),
			'u'   => get_permalink( $p ),
			'r'   => 'ubytovani' === $p->post_type ? 'Ubytování' : tnv_region_name( $p ),
			'c'   => 'ubytovani' === $p->post_type ? 'u' : ( isset( $c[ $cs ] ) ? $c[ $cs ][2] : 'a' ),
		);
	}
	return esc_attr( wp_json_encode( $out ) );
}

/** Všechny publikované výlety (pro mapy), s mezipamětí. */
function tnv_all_trips() {
	static $all = null;
	if ( null === $all ) {
		$all = get_posts( array( 'post_type' => 'vylet', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
	}
	return $all;
}

function tnv_is_closed( $post ) {
	return (bool) get_post_meta( is_object( $post ) ? $post->ID : $post, 'tnv_zavreno', true );
}

/** Text štítku zavřeného místa: „Ukončeno 2020“, jinak „Ukončeno“. */
function tnv_closed_label( $post ) {
	$y = trim( (string) get_post_meta( is_object( $post ) ? $post->ID : $post, 'tnv_zavreno_od', true ) );
	return $y ? 'Ukončeno ' . $y : 'Ukončeno';
}

/** Jen otevřená místa. */
function tnv_open_only( $posts ) {
	return array_values( array_filter( $posts, fn( $p ) => ! tnv_is_closed( $p ) ) );
}

/** Karta místa (mřížka). */
function tnv_item( $post, $extra = '' ) {
	$closed = tnv_is_closed( $post ) ? ' <span class="closed">' . esc_html( tnv_closed_label( $post ) ) . '</span>' : '';
	return '<a class="item" href="' . esc_url( get_permalink( $post ) ) . '"><span class="img">' . tnv_img_tag( tnv_img( $post ), tnv_short( $post ) ) . '</span>'
		. '<span class="label">' . esc_html( tnv_cat_short( $post ) ) . '</span><b>' . esc_html( tnv_short( $post ) ) . '</b>'
		. '<span class="small muted">' . esc_html( tnv_region_name( $post ) ) . $closed . '</span>' . $extra . '</a>';
}

/** Výpis se záložkami kategorií, filtry a mapou. */
function tnv_listing( $posts, $tabs = true ) {
	$cats   = tnv_categories();
	$counts = array_fill_keys( array_keys( $cats ), 0 );
	foreach ( $posts as $p ) {
		$s = tnv_cat_slug( $p );
		if ( isset( $counts[ $s ] ) ) {
			$counts[ $s ]++;
		}
	}
	$html = '';
	if ( $tabs ) {
		$html .= '<div class="tabs" role="tablist" aria-label="Kategorie"><button role="tab" aria-selected="true" data-cat="all">Vše <span>' . count( $posts ) . '</span></button>';
		foreach ( $cats as $k => $c ) {
			if ( $counts[ $k ] ) {
				$html .= '<button role="tab" aria-selected="false" data-cat="' . esc_attr( $k ) . '">' . esc_html( $c[0] ) . ' <span>' . (int) $counts[ $k ] . '</span></button>';
			}
		}
		$html .= '</div>';
	}
	$html .= '<div class="filters"><span class="small muted">Oblíbené filtry:</span>';
	foreach ( tnv_flag_labels() as $k => $l ) {
		$html .= '<button class="chip" data-flag="' . esc_attr( $k ) . '" aria-pressed="false">' . esc_html( $l ) . '</button>';
	}
	$html .= '<button class="chip" data-flag="closed" aria-pressed="false">Zobrazit i místa, která už skončila</button>'
		. '<span class="small muted" style="margin-left:auto">Zobrazeno <b data-count>' . count( $posts ) . '</b> míst</span></div>';
	$html .= '<div class="split"><ul class="list" data-list>';
	$tnv_i = 0;
	foreach ( $posts as $p ) {
		$tnv_i++;
		if ( ( 6 === $tnv_i || 21 === $tnv_i ) && count( $posts ) > $tnv_i + 2 ) {
			$html .= tnv_feed_ad( 'vypis', 'li' );
		}
		$closed = tnv_is_closed( $p );
		$adr    = get_post_meta( $p->ID, 'tnv_adresa', true );
		$html  .= '<li data-id="' . esc_attr( $p->post_name ) . '" data-cat="' . esc_attr( tnv_cat_slug( $p ) ) . '" data-flags="' . esc_attr( get_post_meta( $p->ID, 'tnv_flags', true ) ) . '" data-closed="' . ( $closed ? 1 : 0 ) . '">'
			. '<a href="' . esc_url( get_permalink( $p ) ) . '"><span class="img">' . tnv_img_tag( tnv_img( $p ), tnv_short( $p ) ) . '</span>'
			. '<span class="t"><span class="label">' . esc_html( tnv_cat_short( $p ) ) . '</span><b>' . esc_html( tnv_short( $p ) ) . ( $closed ? ' <span class="closed">' . esc_html( tnv_closed_label( $p ) ) . '</span>' : '' ) . '</b>'
			. '<p>' . esc_html( get_the_excerpt( $p ) ) . '</p><span class="small muted">' . esc_html( tnv_region_name( $p ) ) . ( $adr ? ' · ' . esc_html( $adr ) : '' ) . '</span></span></a></li>';
	}
	$html .= '</ul><div class="sidemap" data-map="' . tnv_pins( $posts ) . '" data-filterable></div></div>';
	return $html;
}

function tnv_video_buttons( $ids, $max = 3 ) {
	$out = '';
	foreach ( array_slice( $ids, 0, $max ) as $v ) {
		$out .= '<div class="video"><button data-yt="' . esc_attr( $v ) . '" aria-label="Přehrát video" style="background-image:url(https://i.ytimg.com/vi/' . esc_attr( rawurlencode( $v ) ) . '/hqdefault.jpg)">▶ Přehrát video</button></div>';
	}
	return $out;
}

function tnv_crumbs( $items ) {
	$out = array( '<a href="' . esc_url( home_url( '/' ) ) . '">Úvod</a>' );
	foreach ( $items as $label => $url ) {
		$out[] = $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label );
	}
	return '<nav class="crumbs">' . implode( ' › ', $out ) . '</nav>';
}

/** Zkrácený název stránky podle slugu (pro odkazy v menu a patičce). */
/** Zveřejněná stránka podle adresy, jinak null (koncept nebo smazaná se nikde neodkazuje). */
function tnv_page_live( $slug ) {
	$p = get_page_by_path( $slug );
	return ( $p && 'publish' === $p->post_status ) ? $p : null;
}

function tnv_page_url( $slug ) {
	$p = get_page_by_path( $slug );
	return $p ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
}

function tnv_regions() {
	$terms = get_terms( array( 'taxonomy' => 'kraj', 'hide_empty' => false, 'orderby' => 'term_order' ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort( $terms, fn( $a, $b ) => (int) get_term_meta( $a->term_id, 'poradi', true ) <=> (int) get_term_meta( $b->term_id, 'poradi', true ) );
	return $terms;
}

function tnv_topics() {
	$terms = get_terms( array( 'taxonomy' => 'tema', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort( $terms, fn( $a, $b ) => (int) get_term_meta( $a->term_id, 'poradi', true ) <=> (int) get_term_meta( $b->term_id, 'poradi', true ) );
	return $terms;
}

function tnv_topic_icon( $term ) {
	$i = get_term_meta( $term->term_id, 'ikona', true );
	return $i ? $i : mb_substr( $term->name, 0, 1 );
}

/** Výlety v okolí (nejbližší podle vzdálenosti). */
function tnv_nearby( $post, $n = 4 ) {
	$g = tnv_geo( $post );
	if ( ! $g ) {
		return array();
	}
	$list = array();
	foreach ( tnv_all_trips() as $p ) {
		if ( $p->ID === $post->ID || tnv_is_closed( $p ) ) {
			continue;
		}
		$h = tnv_geo( $p );
		if ( $h ) {
			$list[] = array( hypot( ( $h['lat'] - $g['lat'] ) * 111, ( $h['lng'] - $g['lng'] ) * 71 ), $p );
		}
	}
	usort( $list, fn( $a, $b ) => $a[0] <=> $b[0] );
	return array_slice( $list, 0, $n );
}

/** Údaj provozovatele webu z Přizpůsobení, nebo žlutá značka „doplnit“. */
define( 'TNV_ADSENSE_DEFAULT', 'ca-pub-6296379779614885' );

/** ID vydavatele AdSense, nebo prázdné. */
function tnv_adsense_client() {
	// Reklamy jen na skutečné doméně. Testovací kopie (127.0.0.1, .test, náhledy) je nesmí načítat,
	// jinak AdSense počítá falešná zobrazení a hrozí omezení účtu.
	$h = strtolower( (string) ( isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	$h = preg_replace( '/:\d+$/', '', $h );
	if ( 'tipnavylety.cz' !== $h && 'www.tipnavylety.cz' !== $h ) {
		return '';
	}
	return (string) get_theme_mod( 'tnv_adsense_client', TNV_ADSENSE_DEFAULT );
}

/** Souhlas řeší certifikovaná lišta Googlu (jen když běží AdSense). */
function tnv_google_cmp() {
	return '' !== tnv_adsense_client() && (bool) get_theme_mod( 'tnv_google_cmp', true );
}

// Kód AdSense v hlavičce. Lišta souhlasu Googlu (TCF) se načítá s ním a podle volby návštěvníka
// Google zobrazí personalizované, nebo omezené reklamy.
add_action( 'wp_head', function () {
	$c = tnv_adsense_client();
	if ( '' === $c || is_admin() ) {
		return;
	}
	printf( '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=%s" crossorigin="anonymous"></script>' . "\n", esc_attr( $c ) );
}, 1 );

// Ikona webu (favicon). Když se nahraje vlastní ve Vzhled → Přizpůsobit → Identita webu, použije se ta.
add_action( 'wp_head', function () {
	if ( has_site_icon() ) {
		return;
	}
	$u = get_template_directory_uri() . '/assets/';
	echo '<link rel="icon" href="' . esc_url( $u . 'favicon.svg' ) . '" type="image/svg+xml">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $u . 'favicon-32.png' ) . '" sizes="32x32" type="image/png">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $u . 'apple-touch-icon.png' ) . '">' . "\n";
}, 2 );

/** Reklamní místa: v každém může být vlastní reklama (widget), jinak se použije AdSense. */
// Reklamní jednotky AdSense (TNV-1 obsahová, v článku). Lze přepsat ve Vzhled → Přizpůsobit → Reklama.
define( 'TNV_AD_SLOT_DEFAULT', '1821273421' );
define( 'TNV_AD_SLOT_CLANEK_DEFAULT', '9278816417' );

function tnv_ad_places() {
	return array(
		'uvod-1' => array( 'sirka', 'Reklama – úvod pod „Tipy na víkend“' ),
		'uvod-2' => array( 'sirka', 'Reklama – úvod pod „Nejoblíbenější místa“' ),
		'clanek-3' => array( 'clanek', 'Reklama – v textu za 3. odstavcem' ),
		'clanek-9' => array( 'clanek', 'Reklama – v textu za 9. odstavcem (jen delší články)' ),
		'clanek' => array( 'clanek', 'Reklama – pod textem výletu a ubytování (jen krátké články)' ),
		'panel'  => array( 'panel', 'Reklama – postranní panel u výletu a ubytování' ),
	);
}

add_action( 'widgets_init', function () {
	foreach ( tnv_ad_places() as $id => $p ) {
		register_sidebar( array(
			'id'            => 'tnv-ad-' . $id,
			'name'          => $p[1],
			'description'   => 'Vlastní reklama (obrázek s odkazem, text nebo kód). Když je prázdné, zobrazí se reklama AdSense, pokud je nastavená jednotka ve Vzhled → Přizpůsobit → Reklama.',
			'before_widget' => '<div class="ad-own">',
			'after_widget'  => '</div>',
			'before_title'  => '<span hidden>',
			'after_title'   => '</span>',
		) );
	}
} );

/**
 * Pevné reklamní místo s rezervovaným prostorem (stránka se při načtení reklamy neposouvá).
 * $id: uvod-1, uvod-2, clanek, panel. Vlastní reklama ve widgetu má přednost před AdSense.
 */
function tnv_ad( $id ) {
	$places = tnv_ad_places();
	if ( ! isset( $places[ $id ] ) ) {
		return '';
	}
	$misto = $places[ $id ][0];
	$open  = '<aside class="ad ad-' . esc_attr( $misto ) . '" aria-label="Reklama"><span class="ad-label">Reklama</span>';
	if ( is_active_sidebar( 'tnv-ad-' . $id ) ) {
		ob_start();
		dynamic_sidebar( 'tnv-ad-' . $id );
		return $open . ob_get_clean() . '</aside>';
	}
	$client = tnv_adsense_client();
	$slot   = (string) get_theme_mod( 'tnv_ad_slot', TNV_AD_SLOT_DEFAULT );
	$inart  = 'clanek' === $misto && get_theme_mod( 'tnv_ad_slot_clanek', TNV_AD_SLOT_CLANEK_DEFAULT );
	if ( $inart ) {
		$slot = (string) get_theme_mod( 'tnv_ad_slot_clanek', TNV_AD_SLOT_CLANEK_DEFAULT );
	}
	if ( ! $client || ! $slot ) {
		return '';
	}
	$fmt = $inart ? ' data-ad-layout="in-article" data-ad-format="fluid"' : ' data-ad-format="auto" data-full-width-responsive="true"';
	return $open . '<ins class="adsbygoogle" style="display:block" data-ad-client="' . esc_attr( $client ) . '" data-ad-slot="' . esc_attr( $slot ) . '"' . $fmt . '></ins>'
		. '<script>if(document.currentScript.parentNode.offsetWidth)(adsbygoogle=window.adsbygoogle||[]).push({});</script></aside>';
}

/**
 * Vloží reklamy do textu článku: za 3. odstavec (článek má aspoň 5 odstavců)
 * a za 9. odstavec (aspoň 12 odstavců). Vrací [html, kolik reklam vloženo].
 */
function tnv_ads_in_content( $html ) {
	$parts = preg_split( '~(</p>)~i', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$count = intdiv( count( $parts ) - 1, 2 );
	$at    = array();
	if ( $count >= 5 ) {
		$at[3] = 'clanek-3';
	}
	if ( $count >= 12 ) {
		$at[9] = 'clanek-9';
	}
	if ( ! $at ) {
		return array( $html, 0 );
	}
	$out = '';
	$n   = 0;
	$put = 0;
	foreach ( $parts as $i => $part ) {
		$out .= $part;
		if ( 1 === $i % 2 ) {
			$n++;
			if ( isset( $at[ $n ] ) ) {
				$ad = tnv_ad( $at[ $n ] );
				if ( $ad ) {
					$out .= $ad;
					$put++;
				}
			}
		}
	}
	return array( $out, $put );
}

/** Reklamy ve výpisu (In-feed AdSense): [slot, layout-key] pro úvod a výpisy rubrik, zvlášť desktop a mobil. */
function tnv_feed_units() {
	return array(
		'uvod-d'  => array( '8358139492', '-79+cz-1n+6+ga' ),
		'vypis-d' => array( '8145698149', '-ft-4m+ca-6a-bs' ),
		'uvod-m'  => array( '2157149496', '-7s+eu-z-1k+6t' ),
		'vypis-m' => array( '1409587764', '-e0-24+6-6f+hh' ),
	);
}

/** Reklama mezi kartami: $kde = 'uvod' (mřížka na úvodu) nebo 'vypis' (seznam v rubrice). $tag = obalový prvek. */
function tnv_feed_ad( $kde, $tag = 'div' ) {
	$client = tnv_adsense_client();
	$u      = tnv_feed_units();
	if ( ! $client || empty( $u[ $kde . '-d' ] ) ) {
		return '';
	}
	$out = '<' . $tag . ' class="feedad feedad-' . esc_attr( $kde ) . '" aria-label="Reklama"><span class="ad-label">Reklama</span>';
	foreach ( array( 'd', 'm' ) as $dev ) {
		list( $slot, $key ) = $u[ $kde . '-' . $dev ];
		$out .= '<div class="feedad-' . $dev . '"><ins class="adsbygoogle" style="display:block" data-ad-format="fluid" data-ad-layout-key="' . esc_attr( $key ) . '" data-ad-client="' . esc_attr( $client ) . '" data-ad-slot="' . esc_attr( $slot ) . '"></ins>'
			. '<script>if(document.currentScript.parentNode.offsetWidth)(adsbygoogle=window.adsbygoogle||[]).push({});</script></div>';
	}
	return $out . '</' . $tag . '>';
}

/** Výchozí údaje provozovatele (lze změnit ve Vzhled → Přizpůsobit → Provozovatel webu). */
function tnv_op_defaults() {
	return array(
		'name'     => 'Martin Kalous',
		'ico'      => '76528511',
		'address'  => 'Jablonecká 364/13, 190 00 Praha 9 – Střížkov',
		'email'    => 'info@tipnavylety.cz',
		'phone'    => '',
		'facebook' => 'https://www.facebook.com/vylety.zabava.atrakce/',
	);
}

/** Údaj provozovatele: hodnota z Přizpůsobit, jinak výchozí. */
function tnv_op( $key ) {
	return (string) get_theme_mod( 'tnv_op_' . $key, tnv_op_defaults()[ $key ] ?? '' );
}

function tnv_operator( $key, $label = '' ) {
	$v = tnv_op( $key );
	if ( '' !== $v ) {
		return esc_html( $v );
	}
	return '<mark class="fill">doplnit: ' . esc_html( $label ? $label : $key ) . '</mark>';
}

add_shortcode( 'tnv_provozovatel', function ( $atts ) {
	$a      = shortcode_atts( array( 'pole' => 'name' ), $atts );
	$labels = array( 'name' => 'jméno nebo firma', 'ico' => 'IČO', 'address' => 'sídlo', 'email' => 'e-mail', 'phone' => 'telefon' );
	$v      = tnv_op( $a['pole'] );
	return '' !== $v ? esc_html( $v ) : '<mark class="fill">doplnit: ' . esc_html( $labels[ $a['pole'] ] ?? $a['pole'] ) . '</mark>';
} );
