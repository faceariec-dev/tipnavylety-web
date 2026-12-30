<?php
/**
 * Plugin Name: Tipnavylety – import obsahu
 * Description: Jednorázový import výletů, ubytování, fotek a stránek ze starého webu Tipnavylety (Webnode). Spustíte ho v Nástroje → Import Tipnavylety. Po dokončení importu ho můžete deaktivovat a smazat.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.1
 * Author: Tipnavylety
 * Text Domain: tipnavylety-import
 */

defined( 'ABSPATH' ) || exit;

define( 'TNVI_FILE', __DIR__ . '/data/content.json' );

/** Data k importu. */
function tnvi_data() {
	static $d = null;
	if ( null === $d ) {
		$d = json_decode( (string) file_get_contents( TNVI_FILE ), true );
	}
	return $d;
}

/** Všechny položky k importu v pevném pořadí (výlety, pak ubytování). */
function tnvi_items() {
	$d = tnvi_data();
	return array_merge( $d['trips'], $d['stays'] );
}

/* ---------- 1. krok: kraje, kategorie, témata, stránky, nastavení ---------- */

function tnvi_setup( $with_images = true ) {
	$d = tnvi_data();
	update_option( 'blogname', 'Tipnavylety.cz' );
	update_option( 'blogdescription', 'Tipy na výlety po České republice' );
	update_option( 'timezone_string', 'Europe/Prague' );
	update_option( 'date_format', 'j. n. Y' );
	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'default_comment_status', 'closed' );
	update_option( 'uploads_use_yearmonth_folders', 1 );

	foreach ( $d['regions'] as $i => $r ) {
		$t = tnvi_term( $r['slug'], $r['name'], 'kraj', $r['intro'] );
		update_term_meta( $t, 'poradi', $i + 1 );
	}
	foreach ( $d['categories'] as $i => $c ) {
		$t = tnvi_term( $c['slug'], $c['name'], 'kategorie' );
		update_term_meta( $t, 'poradi', $i + 1 );
		update_term_meta( $t, 'kratce', $c['short'] );
	}
	foreach ( $d['topics'] as $i => $c ) {
		$t = tnvi_term( $c['slug'], $c['name'], 'tema' );
		update_term_meta( $t, 'poradi', $i + 1 );
		update_term_meta( $t, 'ikona', $c['icon'] );
	}

	// Stránky
	tnvi_page( 'co-delat', 'Co chcete dělat?', '' );
	tnvi_page( 'mapa', 'Mapa výletů', '' );
	tnvi_page( 'kontakt', 'Kontakt a reklama', tnvi_contact_html() );
	foreach ( $d['legal'] as $l ) {
		$id = tnvi_page( $l['slug'], $l['title'], $l['html'] );
		if ( 'ochrana-osobnich-udaju' === $l['slug'] ) {
			update_option( 'wp_page_for_privacy_policy', $id );
		}
		update_post_meta( $id, 'tnv_ucinnost', wp_date( 'j. n. Y' ) );
	}
	$h  = $d['holiday'];
	$id = tnvi_page( 'dovolena', $h['title'], tnvi_rewrite_images( $h['html'], 0, $with_images ), $h['perex'] );
	update_post_meta( $id, 'tnv_videa', implode( ',', $h['videos'] ) );
	update_post_meta( $id, 'tnv_videa_z_cest', wp_json_encode( $h['abroad'], JSON_UNESCAPED_UNICODE ) );
	if ( $with_images && $h['images'] && ! has_post_thumbnail( $id ) ) {
		$img = tnvi_sideload( $h['images'][0], $id, $h['title'] );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
	}

	// ukázkový obsah čisté instalace (Ahoj světe!, Ukázková stránka) pryč – do koše
	foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'any', 'posts_per_page' => 5, 'post_name__in' => array( 'ahoj-svete', 'hello-world', 'ukazkova-stranka', 'sample-page' ) ) ) as $demo ) {
		wp_trash_post( $demo->ID );
	}
	update_option( 'tnv_featured', $d['featured'] );
	flush_rewrite_rules();
}

function tnvi_contact_html() {
	return '<p>Máte tip na výlet, akci nebo ubytování? Napište nám a rádi ho zveřejníme. Provozovatelům atrakcí, ubytování a pořadatelům akcí nabízíme i placenou prezentaci.</p>'
		. '<h2>Možnosti prezentace</h2>'
		. '<table class="cenik"><tbody>'
		. '<tr><td>Zápis výletu, atrakce nebo akce do katalogu</td><td>od 800 Kč</td></tr>'
		. '<tr><td>Zápis ubytování</td><td>od 800 Kč</td></tr>'
		. '<tr><td>PR článek v Magazínu – s fotkami a odkazem na váš web, označený jako komerční sdělení</td><td>od 1 500 Kč</td></tr>'
		. '<tr><td>Zařazení do tematického článku (např. „Tipy na jarní prázdniny“)</td><td>od 500 Kč</td></tr>'
		. '<tr><td>Banner nebo zvýraznění na úvodní stránce</td><td>dle dohody</td></tr>'
		. '</tbody></table>'
		. '<p>Ceny jsou orientační. Přesnou nabídku a statistiky návštěvnosti vám rádi pošleme.</p>';
}

function tnvi_term( $slug, $name, $tax, $desc = '' ) {
	$t = get_term_by( 'slug', $slug, $tax );
	if ( $t ) {
		wp_update_term( $t->term_id, $tax, array( 'name' => $name, 'description' => $desc ) );
		return $t->term_id;
	}
	$r = wp_insert_term( $name, $tax, array( 'slug' => $slug, 'description' => $desc ) );
	return is_wp_error( $r ) ? 0 : $r['term_id'];
}

function tnvi_page( $slug, $title, $content, $excerpt = '' ) {
	$p    = get_page_by_path( $slug );
	$data = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => $content,
		'post_excerpt' => $excerpt,
	);
	if ( $p ) {
		// obsah, který už někdo upravil v administraci, nepřepisujeme
		$hash = get_post_meta( $p->ID, '_tnvi_hash', true );
		if ( 'publish' === $p->post_status && $hash && md5( $p->post_content ) !== $hash ) {
			return $p->ID;
		}
		$data['ID'] = $p->ID;
		$id         = wp_update_post( $data );
	} else {
		$id = wp_insert_post( $data );
	}
	update_post_meta( $id, '_tnvi_hash', md5( get_post_field( 'post_content', $id ) ) );
	return $id;
}

/* ---------- 2. krok: výlety a ubytování ---------- */

function tnvi_import_item( $it, $with_images = true ) {
	$type     = $it['kind'];
	$existing = get_posts( array(
		'post_type'      => $type,
		'post_status'    => 'any',
		'meta_key'       => 'tnv_old_url',
		'meta_value'     => $it['old_url'] ? $it['old_url'] : '__none__',
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );
	if ( ! $existing ) {
		$byslug   = get_page_by_path( $it['slug'], OBJECT, $type );
		$existing = $byslug ? array( $byslug->ID ) : array();
	}
	$data = array(
		'post_type'    => $type,
		'post_status'  => 'publish',
		'post_title'   => $it['title'],
		'post_name'    => $it['slug'],
		'post_excerpt' => $it['perex'],
		'post_content' => $it['html'],
	);
	if ( $existing ) {
		$data['ID'] = $existing[0];
		$id         = wp_update_post( $data, true );
	} else {
		$id = wp_insert_post( $data, true );
	}
	if ( is_wp_error( $id ) ) {
		return $id;
	}

	if ( 'vylet' === $type ) {
		if ( $it['kraj'] ) {
			wp_set_object_terms( $id, $it['kraj'], 'kraj' );
		}
		if ( $it['kategorie'] ) {
			wp_set_object_terms( $id, $it['kategorie'], 'kategorie' );
		}
		wp_set_object_terms( $id, $it['temata'], 'tema' );
		update_post_meta( $id, 'tnv_flags', implode( ' ', $it['flags'] ) );
		update_post_meta( $id, 'tnv_sezona', $it['season'] );
	}
	$c = $it['contacts'];
	update_post_meta( $id, 'tnv_old_url', $it['old_url'] );
	update_post_meta( $id, 'tnv_adresa', $c['address'] ?? '' );
	update_post_meta( $id, 'tnv_telefon', $c['phone'] ?? '' );
	update_post_meta( $id, 'tnv_email', $c['email'] ?? '' );
	update_post_meta( $id, 'tnv_web', $c['web'] ?? '' );
	update_post_meta( $id, 'tnv_lat', $it['geo'] ? (string) $it['geo']['lat'] : '' );
	update_post_meta( $id, 'tnv_lng', $it['geo'] ? (string) $it['geo']['lng'] : '' );
	update_post_meta( $id, 'tnv_videa', implode( ',', $it['videos'] ) );
	update_post_meta( $id, 'tnv_zavreno', (bool) $it['closed'] );
	update_post_meta( $id, 'tnv_remote_pics', wp_json_encode( $it['pics'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );

	return $id;
}

/** Obrázky v textu: stáhnout do knihovny médií a přepsat adresy. */
function tnvi_rewrite_images( $html, $post_id, $with_images ) {
	if ( ! $with_images || ! preg_match_all( '~<img[^>]+src="([^"]+)"~', $html, $m ) ) {
		return $html;
	}
	foreach ( array_unique( $m[1] ) as $src ) {
		$aid = tnvi_sideload( html_entity_decode( $src ), $post_id, '' );
		if ( $aid ) {
			$new  = wp_get_attachment_image_url( $aid, 'large' );
			$html = str_replace( 'src="' . $src . '"', 'src="' . esc_url( $new ) . '"', $html );
		}
	}
	return $html;
}

/** Adresa s mezerami a diakritikou → bezpečně zakódovaná. */
function tnvi_encode_url( $url ) {
	$p = wp_parse_url( $url );
	if ( empty( $p['host'] ) ) {
		return $url;
	}
	$path = implode( '/', array_map( fn( $s ) => rawurlencode( rawurldecode( $s ) ), explode( '/', $p['path'] ?? '' ) ) );
	return ( $p['scheme'] ?? 'https' ) . '://' . $p['host'] . $path . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
}

/** Stáhne obrázek do knihovny médií (každý jen jednou). Vrací ID přílohy, nebo 0. */
function tnvi_sideload( $url, $post_id, $desc, $only_existing = false ) {
	$key   = md5( rawurldecode( $url ) );
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => '_tnv_src', 'meta_value' => $key, 'fields' => 'ids', 'posts_per_page' => 1 ) );
	if ( $found ) {
		return (int) $found[0];
	}
	if ( $only_existing ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tries = array( tnvi_encode_url( $url ) );
	// Webnode: když plná velikost chybí, zkusit náhled (small_…)
	if ( preg_match( '~/(\d{9}-[0-9a-f]+/)~', $url ) ) {
		$tries[] = tnvi_encode_url( preg_replace( '~/(\d{9}-[0-9a-f]+/)~', '/small_$1', $url, 1 ) );
	}
	$tmp = null;
	foreach ( $tries as $u ) {
		$tmp = download_url( $u, 20 );
		if ( ! is_wp_error( $tmp ) ) {
			break;
		}
	}
	if ( is_wp_error( $tmp ) || ! $tmp ) {
		return 0;
	}
	$name = sanitize_file_name( remove_accents( rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) ) );
	if ( ! preg_match( '/\.(jpe?g|png|gif|webp)$/i', $name ) ) {
		$name .= '.jpg';
	}
	$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), $post_id, $desc );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $id, '_tnv_src', $key );
	return (int) $id;
}

// Během importu nevytvářet zbytečné velikosti obrázků (šetří místo na hostingu).
function tnvi_limit_sizes( $sizes ) {
	return array_intersect_key( $sizes, array_flip( array( 'thumbnail', 'medium', 'large', 'tnv-card', 'tnv-hero' ) ) );
}

/** Všechny adresy fotek jednoho místa: galerie a obrázky v textu. */
function tnvi_item_images( $it ) {
	$list = $it['pics'];
	if ( preg_match_all( '~<img[^>]+src="([^"]+)"~', $it['html'], $m ) ) {
		foreach ( $m[1] as $src ) {
			$list[] = html_entity_decode( $src );
		}
	}
	return array_values( array_unique( $list ) );
}

/** Po stažení fotek: galerie, náhledový obrázek a adresy obrázků v textu. */
function tnvi_finish_item_images( $it, $id ) {
	$ids = array();
	foreach ( $it['pics'] as $u ) {
		$a = tnvi_sideload( $u, $id, $it['title'], true );
		if ( $a ) {
			$ids[] = $a;
		}
	}
	if ( $ids ) {
		set_post_thumbnail( $id, $ids[0] );
		update_post_meta( $id, 'tnv_galerie', implode( ',', $ids ) );
	}
	$html = $it['html'];
	if ( preg_match_all( '~<img[^>]+src="([^"]+)"~', $html, $m ) ) {
		foreach ( array_unique( $m[1] ) as $src ) {
			$aid = tnvi_sideload( html_entity_decode( $src ), $id, '', true );
			if ( $aid ) {
				$html = str_replace( 'src="' . $src . '"', 'src="' . esc_url( wp_get_attachment_image_url( $aid, 'large' ) ) . '"', $html );
			}
		}
	}
	if ( $html !== $it['html'] ) {
		wp_update_post( array( 'ID' => $id, 'post_content' => $html ) );
	}
}

/**
 * Import po malých krocích s časovým limitem, aby žádný požadavek nenarazil na limit hostingu.
 * $state = array( 'i' => místo, 'j' => fotka, 'phase' => 'data'|'photos' ). Stav se ukládá,
 * takže přerušený import pokračuje tam, kde skončil.
 */
function tnvi_run( $state, $with_images, $seconds = 20 ) {
	add_filter( 'intermediate_image_sizes_advanced', 'tnvi_limit_sizes' );
	add_filter( 'big_image_size_threshold', fn() => 2000 );
	wp_defer_term_counting( true );
	$items = tnvi_items();
	$total = count( $items );
	$st    = wp_parse_args( (array) $state, array( 'i' => 0, 'j' => 0, 'phase' => 'data' ) );
	$st    = array( 'i' => (int) $st['i'], 'j' => (int) $st['j'], 'phase' => 'photos' === $st['phase'] ? 'photos' : 'data' );
	$end   = microtime( true ) + $seconds;
	$log   = array();
	while ( $st['i'] < $total && microtime( true ) < $end ) {
		$it = $items[ $st['i'] ];
		if ( 'data' === $st['phase'] ) {
			$r = tnvi_import_item( $it, false );
			if ( is_wp_error( $r ) ) {
				$log[] = 'Chyba: ' . $it['title'] . ' – ' . $r->get_error_message();
				$st    = array( 'i' => $st['i'] + 1, 'j' => 0, 'phase' => 'data' );
				continue;
			}
			$log[] = $it['title'];
			$st    = $with_images ? array( 'i' => $st['i'], 'j' => 0, 'phase' => 'photos' ) : array( 'i' => $st['i'] + 1, 'j' => 0, 'phase' => 'data' );
			continue;
		}
		$id   = (int) get_page_by_path( $it['slug'], OBJECT, $it['kind'] )?->ID;
		$imgs = tnvi_item_images( $it );
		while ( $st['j'] < count( $imgs ) && microtime( true ) < $end ) {
			tnvi_sideload( $imgs[ $st['j'] ], $id, $it['title'] );
			++$st['j'];
		}
		if ( $st['j'] >= count( $imgs ) ) {
			if ( $id ) {
				tnvi_finish_item_images( $it, $id );
			}
			$log[] = '  fotky: ' . count( $imgs ) . ' – ' . $it['title'];
			$st    = array( 'i' => $st['i'] + 1, 'j' => 0, 'phase' => 'data' );
		}
	}
	wp_defer_term_counting( false );
	update_option( 'tnvi_state', $st, false );
	update_option( 'tnvi_progress', $st['i'], false );
	return array( 'state' => $st, 'next' => $st['i'], 'total' => $total, 'log' => $log, 'done' => $st['i'] >= $total );
}

/* ---------- administrace: Nástroje → Import Tipnavylety ---------- */

add_action( 'admin_menu', function () {
	add_management_page( 'Import Tipnavylety', 'Import Tipnavylety', 'manage_options', 'tnv-import', 'tnvi_admin_page' );
} );

function tnvi_admin_page() {
	$items = tnvi_items();
	$prog  = (int) get_option( 'tnvi_progress', 0 );
	$theme = wp_get_theme()->get_stylesheet();
	?>
	<div class="wrap">
	<h1>Import Tipnavylety</h1>
	<?php if ( 'tipnavylety' !== $theme ) : ?>
		<div class="notice notice-error"><p>Nejdřív aktivujte šablonu <b>Tipnavylety</b> (Vzhled → Šablony).</p></div>
	<?php endif; ?>
	<p>Nahraje do WordPressu <b><?php echo count( tnvi_data()['trips'] ); ?> výletů</b>, <b><?php echo count( tnvi_data()['stays'] ); ?> ubytování</b>, kraje, kategorie, témata a stránky (Dovolená, Kontakt, Mapa, právní texty). Fotky se stáhnou ze starého webu do knihovny médií, proto import spusťte <b>dřív, než zrušíte Webnode</b>.</p>
	<p>Import běží po malých krocích; bez fotek trvá pár minut, s fotkami několik hodin. Okno nechte otevřené. Když se přeruší, stačí ho spustit znovu a naváže tam, kde skončil. Opakovaný import nic nezdvojí.</p>
	<p><label><input type="checkbox" id="tnvi-noimg"> Bez stahování fotek (rychlé; fotky se zatím zobrazují z úložiště Webnode a stáhnout se dají později dalším během)</label></p>
	<p>Hotovo: <b id="tnvi-done"><?php echo (int) $prog; ?></b> z <?php echo count( $items ); ?></p>
	<progress id="tnvi-bar" max="<?php echo count( $items ); ?>" value="<?php echo (int) $prog; ?>" style="width:100%;max-width:600px;height:20px"></progress>
	<p><button class="button button-primary" id="tnvi-start"><?php echo $prog ? 'Pokračovat v importu' : 'Spustit import'; ?></button>
	<?php if ( $prog ) : ?> <button class="button" id="tnvi-restart">Začít znovu od začátku</button><?php endif; ?></p>
	<pre id="tnvi-log" style="max-height:320px;overflow:auto;background:#fff;border:1px solid #ccd0d4;padding:10px"></pre>
	</div>
	<script>
	(function(){
	  var nonce=<?php echo wp_json_encode( wp_create_nonce( 'tnvi' ) ); ?>, log=document.getElementById('tnvi-log'), bar=document.getElementById('tnvi-bar'), done=document.getElementById('tnvi-done');
	  var state=<?php echo wp_json_encode( get_option( 'tnvi_state', array( 'i' => 0, 'j' => 0, 'phase' => 'data' ) ) ); ?>, running=false;
	  function say(t){ log.textContent+=t+'\n'; log.scrollTop=log.scrollHeight; }
	  function post(data){ data.append('_ajax_nonce',nonce); return fetch(ajaxurl,{method:'POST',body:data,credentials:'same-origin'}).then(function(r){return r.json();}); }
	  function step(){
	    var noimg=document.getElementById('tnvi-noimg').checked, fd=new FormData();
	    fd.append('action','tnvi_batch'); fd.append('state',JSON.stringify(state)); fd.append('noimg',noimg?1:0);
	    post(fd).then(function(r){
	      if(!r.success){ say('Chyba: '+(r.data||'neznámá')+' – zkouším znovu za 10 s'); setTimeout(step,10000); return; }
	      r.data.log.forEach(say); state=r.data.state; bar.value=r.data.next; done.textContent=r.data.next;
	      if(r.data.done){ say('Hotovo. Import je dokončený.'); running=false; return; }
	      step();
	    }).catch(function(e){ say('Spojení přerušeno ('+e+') – zkouším znovu za 10 s'); setTimeout(step,10000); });
	  }
	  document.getElementById('tnvi-start').onclick=function(){
	    if(running) return; running=true;
	    var fd=new FormData(); fd.append('action','tnvi_setup'); fd.append('noimg',document.getElementById('tnvi-noimg').checked?1:0);
	    say('Připravuji kraje, kategorie a stránky…');
	    post(fd).then(function(r){ if(!r.success){ say('Chyba přípravy: '+r.data); running=false; return; } say('Hotovo, importuji místa…'); step(); });
	  };
	  var rs=document.getElementById('tnvi-restart'); if(rs) rs.onclick=function(){ state={i:0,j:0,phase:'data'}; bar.value=0; done.textContent=0; document.getElementById('tnvi-start').click(); };
	})();
	</script>
	<?php
}

add_action( 'wp_ajax_tnvi_setup', function () {
	check_ajax_referer( 'tnvi' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Nedostatečná oprávnění.' );
	}
	@set_time_limit( 300 ); // phpcs:ignore
	tnvi_setup( empty( $_POST['noimg'] ) );
	wp_send_json_success();
} );

add_action( 'wp_ajax_tnvi_batch', function () {
	check_ajax_referer( 'tnvi' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Nedostatečná oprávnění.' );
	}
	@set_time_limit( 120 ); // phpcs:ignore
	$state = json_decode( wp_unslash( $_POST['state'] ?? '{}' ), true );
	wp_send_json_success( tnvi_run( $state, empty( $_POST['noimg'] ) ) );
} );

/* ---------- WP-CLI: wp tipnavylety import [--bez-fotek] [--od=<n>] [--limit=<n>] ---------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'tipnavylety import', function ( $args, $assoc ) {
		$with  = empty( $assoc['bez-fotek'] );
		$total = count( tnvi_items() );
		$limit = isset( $assoc['limit'] ) ? (int) $assoc['limit'] : $total;
		WP_CLI::log( 'Příprava (kraje, kategorie, stránky)…' );
		tnvi_setup( $with );
		$st = array( 'i' => (int) ( $assoc['od'] ?? 0 ), 'j' => 0, 'phase' => 'data' );
		do {
			$r = tnvi_run( $st, $with, 30 );
			foreach ( $r['log'] as $l ) {
				WP_CLI::log( $l );
			}
			$st = $r['state'];
		} while ( ! $r['done'] && $st['i'] < $limit );
		flush_rewrite_rules();
		WP_CLI::success( 'Importováno ' . min( $st['i'], $total ) . " z {$total}." );
	} );
}
