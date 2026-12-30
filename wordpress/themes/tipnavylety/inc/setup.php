<?php
/**
 * Typy obsahu, taxonomie, adresy a načítání skriptů.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'tnv-card', 640, 420, true );
	add_image_size( 'tnv-hero', 1600, 900, true );
} );

add_action( 'init', function () {
	register_post_type( 'vylet', array(
		'labels'       => array(
			'name' => 'Výlety', 'singular_name' => 'Výlet', 'add_new' => 'Přidat výlet', 'add_new_item' => 'Přidat výlet',
			'edit_item' => 'Upravit výlet', 'new_item' => 'Nový výlet', 'view_item' => 'Zobrazit výlet',
			'search_items' => 'Hledat výlety', 'not_found' => 'Žádné výlety', 'all_items' => 'Všechny výlety', 'menu_name' => 'Výlety',
		),
		'public'       => true,
		'has_archive'  => 'kam-na-vylet',
		'rewrite'      => array( 'slug' => 'kam-na-vylet/%kraj%', 'with_front' => false ),
		'menu_icon'    => 'dashicons-location-alt',
		'menu_position'=> 5,
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		'show_in_rest' => true,
	) );
	register_post_type( 'ubytovani', array(
		'labels'       => array(
			'name' => 'Ubytování', 'singular_name' => 'Ubytování', 'add_new' => 'Přidat ubytování', 'add_new_item' => 'Přidat ubytování',
			'edit_item' => 'Upravit ubytování', 'view_item' => 'Zobrazit ubytování', 'all_items' => 'Všechna ubytování', 'menu_name' => 'Ubytování',
		),
		'public'       => true,
		'has_archive'  => 'ubytovani',
		'rewrite'      => array( 'slug' => 'ubytovani', 'with_front' => false ),
		'menu_icon'    => 'dashicons-building',
		'menu_position'=> 6,
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		'show_in_rest' => true,
	) );
	register_post_type( 'clanek', array(
		'labels'       => array(
			'name' => 'Magazín', 'singular_name' => 'Článek', 'add_new' => 'Přidat článek', 'add_new_item' => 'Přidat článek',
			'edit_item' => 'Upravit článek', 'view_item' => 'Zobrazit článek', 'all_items' => 'Všechny články', 'menu_name' => 'Magazín',
			'not_found' => 'Zatím žádné články',
		),
		'public'       => true,
		'has_archive'  => 'magazin',
		'rewrite'      => array( 'slug' => 'magazin', 'with_front' => false ),
		'menu_icon'    => 'dashicons-format-aside',
		'menu_position'=> 7,
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author' ),
		'show_in_rest' => true,
	) );
	register_post_meta( 'clanek', 'tnv_pr', array( 'type' => 'boolean', 'single' => true, 'show_in_rest' => true, 'default' => false, 'auth_callback' => fn() => current_user_can( 'edit_posts' ) ) );
	register_post_meta( 'clanek', 'tnv_partner', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'default' => '', 'auth_callback' => fn() => current_user_can( 'edit_posts' ) ) );
	register_taxonomy( 'kraj', array( 'vylet' ), array(
		'labels'            => array( 'name' => 'Kraje', 'singular_name' => 'Kraj', 'menu_name' => 'Kraje', 'all_items' => 'Všechny kraje', 'edit_item' => 'Upravit kraj', 'add_new_item' => 'Přidat kraj' ),
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'kam-na-vylet', 'with_front' => false ),
	) );
	register_taxonomy( 'kategorie', array( 'vylet' ), array(
		'labels'            => array( 'name' => 'Kategorie', 'singular_name' => 'Kategorie', 'menu_name' => 'Kategorie' ),
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'kategorie', 'with_front' => false ),
	) );
	register_taxonomy( 'tema', array( 'vylet' ), array(
		'labels'            => array( 'name' => 'Témata', 'singular_name' => 'Téma', 'menu_name' => 'Témata (Co chcete dělat?)' ),
		'hierarchical'      => true,
		'show_admin_column' => false,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'co-delat', 'with_front' => false ),
	) );
	// Detail výletu: /kam-na-vylet/{kraj}/{výlet}/ (před pravidlem taxonomie kraje)
	add_rewrite_rule( '^kam-na-vylet/([^/]+)/([^/]+)/?$', 'index.php?vylet=$matches[2]', 'top' );
	add_rewrite_rule( '^kam-na-vylet/?$', 'index.php?post_type=vylet', 'top' );
} );

// %kraj% v adrese výletu
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( 'vylet' !== $post->post_type || false === strpos( $link, '%kraj%' ) ) {
		return $link;
	}
	$terms = get_the_terms( $post, 'kraj' );
	$slug  = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->slug : 'cr';
	return str_replace( '%kraj%', $slug, $link );
}, 10, 2 );

add_action( 'after_switch_theme', function () {
	if ( '' === get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	flush_rewrite_rules();
} );

// Výpisy zobrazují všechna místa najednou (filtruje se na stránce), řazení podle názvu.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_post_type_archive( array( 'vylet', 'ubytovani' ) ) || $q->is_tax( array( 'kraj', 'kategorie', 'tema' ) ) ) {
		$q->set( 'posts_per_page', -1 );
		$q->set( 'orderby', 'title' );
		$q->set( 'order', 'ASC' );
		$q->set( 'no_found_rows', true );
	}
	if ( $q->is_search() ) {
		$q->set( 'post_type', array( 'vylet', 'ubytovani', 'page' ) );
		$q->set( 'posts_per_page', 60 );
	}
} );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'tnv-fonts', 'https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&family=Inter:wght@400;500;600&display=swap', array(), null );
	wp_enqueue_style( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4' );
	// Vlastní styly (asi 15 kB) se vkládají přímo do stránky, aby se nemuselo čekat na další soubor.
	$css = '';
	foreach ( array( 'style.css', 'wp.css' ) as $f ) {
		$c = @file_get_contents( get_template_directory() . '/assets/' . $f );
		if ( false === $c ) {
			$css = false;
			break;
		}
		$css .= $c . "\n";
	}
	if ( false === $css ) {
		wp_enqueue_style( 'tnv', $uri . '/assets/style.css', array(), TNV_VER );
		wp_enqueue_style( 'tnv-wp', $uri . '/assets/wp.css', array( 'tnv' ), TNV_VER );
	} else {
		wp_register_style( 'tnv', false, array(), TNV_VER );
		wp_enqueue_style( 'tnv' );
		wp_add_inline_style( 'tnv', str_replace( array( "url(../", 'url("../', "url('../" ), array( 'url(' . $uri . '/', 'url("' . $uri . '/', "url('" . $uri . '/' ), $css ) );
	}
	wp_enqueue_script( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_enqueue_script( 'tnv', $uri . '/assets/app.js', array( 'leaflet' ), TNV_VER, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

// Písma a styly mapy se načítají bez blokování vykreslení stránky.
add_filter( 'style_loader_tag', function ( $tag, $handle ) {
	if ( in_array( $handle, array( 'tnv-fonts', 'leaflet' ), true ) && false === strpos( $tag, 'onload=' ) ) {
		$async = str_replace( " media='all'", " media='print' onload=\"this.media='all'\"", $tag );
		return $async . '<noscript>' . $tag . '</noscript>';
	}
	return $tag;
}, 10, 2 );

add_action( 'wp_head', function () {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	echo '<link rel="preconnect" href="https://unpkg.com" crossorigin>' . "\n";
	echo '<link rel="preconnect" href="https://pagead2.googlesyndication.com" crossorigin>' . "\n";
	if ( is_front_page() ) {
		$d = 'Tipy na výlety po celé České republice: hrady a zámky, zoo, aquaparky, jeskyně, rozhledny, muzea, města a cyklotrasy. Výlety s dětmi i bez nich, s mapou a ubytováním.';
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $d ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $d ) );
	}
	if ( is_singular( array( 'vylet', 'ubytovani' ) ) ) {
		$desc = get_the_excerpt();
		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_trim_words( $desc, 40, '…' ) ) );
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( wp_trim_words( $desc, 40, '…' ) ) );
		}
		$img = tnv_img( get_post(), 'tnv-hero' );
		if ( $img ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $img ) );
		}
	} elseif ( is_tax( 'kraj' ) ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( 'Tipy na výlety – ' . single_term_title( '', false ) . ': ' . term_description() ) );
	}
}, 1 );

// Titulky stránek ve stylu „… | Tipnavylety.cz“
add_filter( 'document_title_separator', fn() => '|' );
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_post_type_archive( 'vylet' ) ) {
		$parts['title'] = 'Kam na výlet: všechny kraje';
	} elseif ( is_tax( 'kraj' ) ) {
		$parts['title'] = 'Kam na výlet – ' . single_term_title( '', false );
	} elseif ( is_tax( 'tema' ) ) {
		$parts['title'] = single_term_title( '', false ) . ' – tipy na výlet';
	} elseif ( is_post_type_archive( 'ubytovani' ) ) {
		$parts['title'] = 'Ubytování po ČR: penziony a apartmány';
	}
	unset( $parts['tagline'] );
	return $parts;
} );

// Jednodušší administrace: výlety bez komentářů
add_action( 'init', function () {
	remove_post_type_support( 'vylet', 'comments' );
	remove_post_type_support( 'ubytovani', 'comments' );
}, 20 );

// Zavřená místa: stránka zůstává jako archiv, ale Google ji nemá zobrazovat (noindex) a není v mapě webu ani ve vyhledávání.
add_filter( 'wp_robots', function ( $r ) {
	if ( is_singular( array( 'vylet', 'ubytovani' ) ) && tnv_is_closed( get_queried_object_id() ) ) {
		$r['noindex'] = true;
		$r['follow']  = true;
	}
	return $r;
} );
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $type ) {
	if ( in_array( $type, array( 'vylet', 'ubytovani' ), true ) ) {
		$args['meta_query'] = array( 'relation' => 'OR', array( 'key' => 'tnv_zavreno', 'compare' => 'NOT EXISTS' ), array( 'key' => 'tnv_zavreno', 'value' => array( '', '0' ), 'compare' => 'IN' ) );
	}
	return $args;
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
		$q->set( 'meta_query', array( 'relation' => 'OR', array( 'key' => 'tnv_zavreno', 'compare' => 'NOT EXISTS' ), array( 'key' => 'tnv_zavreno', 'value' => array( '', '0' ), 'compare' => 'IN' ) ) );
	}
}, 20 );

// Seznam ověřeně ukončených míst (adresa výletu => rok). Při změně seznamu se jednou zapíše do databáze;
// v administraci lze místo kdykoli znovu otevřít odškrtnutím „Místo je trvale zavřené“.
function tnv_known_closed() {
	return array(
		'apple-museum-unikatni-soukroma-sbirka' => '2020',
	);
}
add_action( 'init', function () {
	$list = tnv_known_closed();
	$ver  = md5( wp_json_encode( $list ) );
	if ( get_option( 'tnv_known_closed_ver' ) === $ver ) {
		return;
	}
	foreach ( $list as $slug => $year ) {
		foreach ( array( 'vylet', 'ubytovani' ) as $pt ) {
			$p = get_page_by_path( $slug, OBJECT, $pt );
			if ( $p ) {
				update_post_meta( $p->ID, 'tnv_zavreno', 1 );
				if ( $year && ! get_post_meta( $p->ID, 'tnv_zavreno_od', true ) ) {
					update_post_meta( $p->ID, 'tnv_zavreno_od', $year );
				}
			}
		}
	}
	update_option( 'tnv_known_closed_ver', $ver, false );
	delete_transient( 'tnv_hero_pick' );
}, 30 );

// Jednorázově: nový text a ceník na stránce Kontakt a reklama, jen pokud stránka má ještě původní text z převodu.
add_action( 'init', function () {
	if ( get_option( 'tnv_kontakt_cenik' ) === '2' || ! function_exists( 'tnvi_contact_html' ) ) {
		return;
	}
	$p = get_page_by_path( 'kontakt' );
	if ( $p && false !== strpos( $p->post_content, 'PR článek – výlet nebo akce</td><td>1 200 Kč' ) ) {
		wp_update_post( array( 'ID' => $p->ID, 'post_content' => tnvi_contact_html() ) );
	}
	update_option( 'tnv_kontakt_cenik', '2', false );
}, 40 );

// Opravy odkazů na oficiální weby podle kontroly odkazů (adresa výletu => nový web, prázdné = odkaz odstranit,
// protože doména už neexistuje). Zapíše se jednou při změně seznamu; v administraci lze web kdykoli upravit.
function tnv_known_webs() {
	return array(
		'zoo-dvur-kralove-nad-labem'                      => 'https://safaripark.cz/',
		'lokal-blok-lezecke-steny-smichov'                => 'https://www.lokalblok.cz/',
		'muzeum-papirovych-betlemu-v-zabrdi-u-husince'    => 'http://www.papirove-betlemy.cz/',
		'strasidelny-zamek-draxmoor'                      => 'https://www.sikland.cz/',
		'adventure-golf-ricky-v-orlickych-horach'         => 'https://skiricky.cz/',
		'haidl-a-syn-repliky-historickeho-skla-lesni-sklo' => 'https://www.sklarnasvojkov.cz/',
		'expozice-centrum-textilniho-tisku-ceska-lipa'    => 'https://www.cl-kultura.cz/',
		'areal-malesicky-park'                            => '',
		'expozice-zeleznicniho-modelarstvi-zamek-trmice'  => '',
		'junior-park-nabidne-v-praze-novy-rozmer-rodinne-zabavy' => '',
		'jump-jump-jump-retail-park-sterboholy'           => '',
		'pohadkova-zeme-brcalnik-hojsova-straz'           => '',
		'zamek-bezdruzice-muzeum-sklarske-umelecke-tvorby' => '',
		'ekovlackem-z-benesova-do-konopiste'              => '',
		'flyprague-prohlidka-historickeho-centra-prahy-z-vysky' => '',
	);
}
add_action( 'init', function () {
	$list = tnv_known_webs();
	$ver  = md5( wp_json_encode( $list ) );
	if ( get_option( 'tnv_known_webs_ver' ) === $ver ) {
		return;
	}
	foreach ( $list as $slug => $url ) {
		foreach ( array( 'vylet', 'ubytovani' ) as $pt ) {
			$p = get_page_by_path( $slug, OBJECT, $pt );
			if ( $p ) {
				update_post_meta( $p->ID, 'tnv_web', esc_url_raw( $url ) );
			}
		}
	}
	update_option( 'tnv_known_webs_ver', $ver, false );
}, 31 );

// Odkazy na stránky s otevírací dobou a ceníkem nalezené na webech míst (inc/oteviraci-doba.json: adresa výletu => URL).
// Zapíše se jednou při změně souboru, a jen tam, kde pole v administraci ještě není vyplněné.
add_action( 'init', function () {
	$file = TNV_DIR . '/inc/oteviraci-doba.json';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$raw = (string) file_get_contents( $file );
	$ver = md5( $raw );
	if ( get_option( 'tnv_web_info_ver' ) === $ver ) {
		return;
	}
	foreach ( (array) json_decode( $raw, true ) as $slug => $url ) {
		foreach ( array( 'vylet', 'ubytovani' ) as $pt ) {
			$p = get_page_by_path( $slug, OBJECT, $pt );
			if ( $p && ! get_post_meta( $p->ID, 'tnv_web_info', true ) ) {
				update_post_meta( $p->ID, 'tnv_web_info', esc_url_raw( $url ) );
			}
		}
	}
	update_option( 'tnv_web_info_ver', $ver, false );
}, 32 );
