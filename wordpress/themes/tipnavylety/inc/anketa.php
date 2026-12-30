<?php
/**
 * Ankety: v administraci menu „Ankety“. Každá anketa má otázku (název), možnosti (jedna na řádek)
 * a seznam výletů, u kterých se zobrazí. Dá se vložit i kamkoli zkratkou [anketa id="123"].
 * Hlasuje se přes REST, takže funguje i se stránkami z cache. Jeden hlas na prohlížeč a den z jedné adresy.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'anketa', array(
		'labels'       => array( 'name' => 'Ankety', 'singular_name' => 'Anketa', 'add_new_item' => 'Nová anketa', 'edit_item' => 'Upravit anketu', 'all_items' => 'Všechny ankety' ),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-chart-bar',
		'menu_position' => 26,
		'supports'     => array( 'title' ),
	) );
	add_shortcode( 'anketa', fn( $a ) => tnv_anketa_html( (int) ( $a['id'] ?? 0 ) ) );
} );

function tnv_anketa_moznosti( $id ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) get_post_meta( $id, 'tnv_ank_moznosti', true ) ) ) ) );
}

function tnv_anketa_hlasy( $id ) {
	$h = get_post_meta( $id, 'tnv_ank_hlasy', true );
	$h = is_array( $h ) ? $h : array();
	$out = array();
	foreach ( tnv_anketa_moznosti( $id ) as $i => $m ) {
		$out[] = (int) ( $h[ $i ] ?? 0 );
	}
	return $out;
}

/** Ankety přiřazené k výletu (podle adresy výletu v poli „Zobrazit u výletů“). */
function tnv_ankety_pro( $post ) {
	$slug = get_post_field( 'post_name', $post );
	$out  = array();
	foreach ( get_posts( array( 'post_type' => 'anketa', 'post_status' => 'publish', 'numberposts' => 20, 'fields' => 'ids' ) ) as $id ) {
		$s = preg_split( '/[\s,]+/', (string) get_post_meta( $id, 'tnv_ank_vylety', true ) );
		$s = array_map( fn( $x ) => trim( basename( untrailingslashit( wp_parse_url( $x, PHP_URL_PATH ) ?: $x ) ) ), $s );
		if ( $slug && in_array( $slug, $s, true ) ) {
			$out[] = $id;
		}
	}
	return $out;
}

function tnv_ankety_uvod() {
	return get_posts( array( 'post_type' => 'anketa', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'tnv_ank_uvod', 'meta_value' => '1' ) );
}

function tnv_anketa_html( $id ) {
	$p = $id ? get_post( $id ) : null;
	if ( ! $p || 'anketa' !== $p->post_type || 'publish' !== $p->post_status ) {
		return '';
	}
	$m = tnv_anketa_moznosti( $id );
	if ( count( $m ) < 2 ) {
		return '';
	}
	$zav = (bool) get_post_meta( $id, 'tnv_ank_uzavrena', true );
	$o   = '<section class="anketa" data-anketa="' . (int) $id . '" data-api="' . esc_url( rest_url( 'tnv/v1/anketa/' . $id ) ) . '"' . ( $zav ? ' data-zavreno="1"' : '' ) . '>';
	$o  .= '<span class="label">Anketa</span><h2>' . esc_html( get_the_title( $p ) ) . '</h2>';
	$o  .= '<form class="ank-form"' . ( $zav ? ' hidden' : '' ) . '>';
	foreach ( $m as $i => $t ) {
		$o .= '<label><input type="radio" name="v" value="' . (int) $i . '" required> <span>' . esc_html( $t ) . '</span></label>';
	}
	if ( tnv_anketa_jine( $id ) ) {
		$o .= '<label class="ank-jine"><input type="radio" name="v" value="' . count( $m ) . '" data-jine required> <span>Jiné:</span> <input type="text" name="jine" maxlength="40" placeholder="napište jaké" aria-label="Jiná odpověď"></label>';
	}
	$o .= '<button class="btn primary" type="submit">Hlasovat</button> <button class="ank-jen" type="button">Zobrazit výsledky</button></form>';
	$o .= '<div class="ank-vysl" hidden aria-live="polite"></div></section>';
	static $js = false;
	if ( ! $js ) {
		$js = true;
		$o .= '<script>' . tnv_anketa_js() . '</script>';
	}
	return $o;
}

function tnv_anketa_js() {
	return <<<'JS'
(function(){function run(){document.querySelectorAll('.anketa[data-anketa]').forEach(function(s){
var id=s.dataset.anketa,api=s.dataset.api,f=s.querySelector('.ank-form'),r=s.querySelector('.ank-vysl'),k='tnv_ank_'+id;var jt=f.querySelector('input[name=jine]');if(jt)jt.addEventListener('focus',function(){f.querySelector('[data-jine]').checked=true;});
function show(d){var tot=d.celkem||0,h='';d.moznosti.forEach(function(m,i){var n=d.hlasy[i]||0,p=tot?Math.round(n*100/tot):0;
h+='<div class="ank-r'+(d.moje===i?' moje':'')+'"><div class="ank-t"><span>'+m.replace(/[<>&]/g,'')+'</span><b>'+p+' %</b></div><div class="ank-b"><i style="width:'+p+'%"></i></div></div>';});
h+='<p class="muted small">Hlasovalo '+tot+' '+(tot==1?'čtenář':(tot>1&&tot<5?'čtenáři':'čtenářů'))+(d.moje==null&&!s.dataset.zavreno?' · <button type="button" class="ank-zpet">Hlasovat</button>':'')+'</p>';
r.innerHTML=h;r.hidden=false;f.hidden=true;var z=r.querySelector('.ank-zpet');if(z)z.onclick=function(){r.hidden=true;f.hidden=false;};}
function load(moje){fetch(api).then(function(x){return x.json()}).then(function(d){d.moje=moje;show(d)}).catch(function(){});}
var ulozeno=null;try{ulozeno=localStorage.getItem(k)}catch(e){}
if(ulozeno!==null||s.dataset.zavreno)load(ulozeno!==null?+ulozeno:null);
s.querySelector('.ank-jen').onclick=function(){load(null)};
f.addEventListener('submit',function(e){e.preventDefault();var v=f.querySelector('input[name=v]:checked');if(!v)return;var t=f.querySelector('input[name=jine]'),body={volba:+v.value};
if(v.hasAttribute('data-jine')){var tx=(t.value||'').trim();if(!tx){t.focus();t.placeholder='napište, jaké pivo';return;}body.jine=tx;}
var b=f.querySelector('[type=submit]');b.disabled=true;
fetch(api,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)}).then(function(x){return x.json()}).then(function(d){
try{localStorage.setItem(k,v.value)}catch(e){}if(d&&d.moznosti){d.moje=+v.value;show(d)}else load(+v.value);}).catch(function(){b.disabled=false;});});
});}if(document.readyState!='loading')run();else document.addEventListener('DOMContentLoaded',run);})();
JS;
}

function tnv_anketa_jine( $id ) {
	return (bool) get_post_meta( $id, 'tnv_ank_jine_on', true );
}

function tnv_anketa_data( $id ) {
	$m = tnv_anketa_moznosti( $id );
	$h = tnv_anketa_hlasy( $id );
	if ( tnv_anketa_jine( $id ) ) {
		$m[] = 'Jiné';
		$h[] = (int) get_post_meta( $id, 'tnv_ank_jine_n', true );
	}
	return array( 'moznosti' => $m, 'hlasy' => $h, 'celkem' => array_sum( $h ) );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'tnv/v1', '/anketa/(?P<id>\d+)', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( $r ) {
				$id = (int) $r['id'];
				if ( 'anketa' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
					return new WP_Error( 'nenalezeno', 'Anketa neexistuje', array( 'status' => 404 ) );
				}
				$res = rest_ensure_response( tnv_anketa_data( $id ) );
				$res->header( 'Cache-Control', 'no-store' );
				return $res;
			},
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( $r ) {
				$id = (int) $r['id'];
				if ( 'anketa' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || get_post_meta( $id, 'tnv_ank_uzavrena', true ) ) {
					return new WP_Error( 'zavreno', 'Anketa není otevřená', array( 'status' => 403 ) );
				}
				$v    = (int) $r->get_param( 'volba' );
				$m    = tnv_anketa_moznosti( $id );
				$jine = tnv_anketa_jine( $id ) && count( $m ) === $v;
				$text = $jine ? trim( mb_substr( sanitize_text_field( (string) $r->get_param( 'jine' ) ), 0, 40 ) ) : '';
				if ( $jine && '' === $text ) {
					return new WP_Error( 'spatne', 'Napište odpověď', array( 'status' => 400 ) );
				}
				if ( ! $jine && ( $v < 0 || $v >= count( $m ) ) ) {
					return new WP_Error( 'spatne', 'Neplatná volba', array( 'status' => 400 ) );
				}
				// Jedna adresa může hlasovat v jedné anketě jednou za den (adresa se neukládá, jen otisk).
				$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
				$key = 'tnv_ank_' . substr( md5( $id . '|' . $ip . '|' . wp_salt( 'nonce' ) ), 0, 20 );
				if ( ! get_transient( $key ) ) {
					set_transient( $key, 1, DAY_IN_SECONDS );
					if ( $jine ) {
						update_post_meta( $id, 'tnv_ank_jine_n', (int) get_post_meta( $id, 'tnv_ank_jine_n', true ) + 1 );
						$j  = get_post_meta( $id, 'tnv_ank_jine_txt', true );
						$j  = is_array( $j ) ? $j : array();
						$kl = mb_strtolower( $text );
						if ( isset( $j[ $kl ] ) || count( $j ) < 500 ) {
							$j[ $kl ] = array( isset( $j[ $kl ] ) ? $j[ $kl ][0] : $text, ( isset( $j[ $kl ] ) ? $j[ $kl ][1] : 0 ) + 1 );
							update_post_meta( $id, 'tnv_ank_jine_txt', $j );
						}
						return rest_ensure_response( tnv_anketa_data( $id ) );
					}
					$h       = tnv_anketa_hlasy( $id );
					$h[ $v ] = ( $h[ $v ] ?? 0 ) + 1;
					update_post_meta( $id, 'tnv_ank_hlasy', $h );
				}
				return rest_ensure_response( tnv_anketa_data( $id ) );
			},
		),
	) );
} );

// Administrace: možnosti, kde se zobrazí, a průběžné výsledky.
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'tnv_anketa', 'Nastavení ankety', function ( $p ) {
		wp_nonce_field( 'tnv_anketa', 'tnv_anketa_n' );
		$m = (string) get_post_meta( $p->ID, 'tnv_ank_moznosti', true );
		$s = (string) get_post_meta( $p->ID, 'tnv_ank_vylety', true );
		echo '<p><label><b>Možnosti</b> (každá na nový řádek)<br><textarea name="tnv_ank_moznosti" rows="9" style="width:100%">' . esc_textarea( $m ) . '</textarea></label></p>';
		echo '<p><label><b>Zobrazit u výletů</b> (adresy výletů nebo jejich konec, každá na nový řádek)<br><textarea name="tnv_ank_vylety" rows="5" style="width:100%">' . esc_textarea( $s ) . '</textarea></label></p>';
		echo '<p><label><input type="checkbox" name="tnv_ank_uvod" value="1"' . checked( get_post_meta( $p->ID, 'tnv_ank_uvod', true ), '1', false ) . '> Zobrazit i na úvodní stránce</label></p>';
		echo '<p><label><input type="checkbox" name="tnv_ank_jine_on" value="1"' . checked( get_post_meta( $p->ID, 'tnv_ank_jine_on', true ), '1', false ) . '> Přidat možnost „Jiné“ s vlastní odpovědí (odpovědi vidíte jen vy, tady níže)</label></p>';
		echo '<p><label><input type="checkbox" name="tnv_ank_uzavrena" value="1"' . checked( get_post_meta( $p->ID, 'tnv_ank_uzavrena', true ), '1', false ) . '> Hlasování ukončeno (zobrazí se jen výsledky)</label></p>';
		echo '<p class="description">Do článku nebo Magazínu ji vložíte zkratkou <code>[anketa id="' . (int) $p->ID . '"]</code>.</p>';
		$h = tnv_anketa_hlasy( $p->ID );
		if ( array_sum( $h ) || get_post_meta( $p->ID, 'tnv_ank_jine_n', true ) ) {
			echo '<h4>Výsledky (' . (int) array_sum( $h ) . ' hlasů)</h4><table class="widefat striped">';
			foreach ( tnv_anketa_moznosti( $p->ID ) as $i => $t ) {
				echo '<tr><td>' . esc_html( $t ) . '</td><td style="text-align:right">' . (int) $h[ $i ] . '</td></tr>';
			}
			if ( tnv_anketa_jine( $p->ID ) ) {
				echo '<tr><td><b>Jiné</b></td><td style="text-align:right">' . (int) get_post_meta( $p->ID, 'tnv_ank_jine_n', true ) . '</td></tr>';
			}
			echo '</table>';
			$j = get_post_meta( $p->ID, 'tnv_ank_jine_txt', true );
			if ( is_array( $j ) && $j ) {
				uasort( $j, fn( $a, $b ) => $b[1] <=> $a[1] );
				echo '<h4>Odpovědi „Jiné“</h4><table class="widefat striped">';
				foreach ( array_slice( $j, 0, 100 ) as $x ) {
					echo '<tr><td>' . esc_html( $x[0] ) . '</td><td style="text-align:right">' . (int) $x[1] . '</td></tr>';
				}
				echo '</table>';
			}
			echo '<p class="description">Když změníte pořadí možností, hlasy zůstanou u původních pozic.</p>';
		}
	}, 'anketa', 'normal', 'high' );
} );

add_action( 'save_post_anketa', function ( $id ) {
	if ( ! isset( $_POST['tnv_anketa_n'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tnv_anketa_n'] ), 'tnv_anketa' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	update_post_meta( $id, 'tnv_ank_moznosti', sanitize_textarea_field( wp_unslash( $_POST['tnv_ank_moznosti'] ?? '' ) ) );
	update_post_meta( $id, 'tnv_ank_vylety', sanitize_textarea_field( wp_unslash( $_POST['tnv_ank_vylety'] ?? '' ) ) );
	update_post_meta( $id, 'tnv_ank_uvod', empty( $_POST['tnv_ank_uvod'] ) ? '' : '1' );
	update_post_meta( $id, 'tnv_ank_jine_on', empty( $_POST['tnv_ank_jine_on'] ) ? '' : '1' );
	update_post_meta( $id, 'tnv_ank_uzavrena', empty( $_POST['tnv_ank_uzavrena'] ) ? '' : '1' );
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
} );

add_filter( 'manage_anketa_posts_columns', fn( $c ) => array_merge( $c, array( 'hlasy' => 'Hlasů' ) ) );
add_action( 'manage_anketa_posts_custom_column', function ( $c, $id ) {
	if ( 'hlasy' === $c ) {
		echo (int) array_sum( tnv_anketa_hlasy( $id ) ) + (int) get_post_meta( $id, 'tnv_ank_jine_n', true );
	}
}, 10, 2 );

// První anketa o pivu, připojená k výletům, které s pivem souvisejí (vytvoří se jednou).
add_action( 'init', function () {
	if ( get_option( 'tnv_anketa_pivo' ) ) {
		return;
	}
	$id = wp_insert_post( array( 'post_type' => 'anketa', 'post_status' => 'publish', 'post_title' => 'Jaké pivo máte nejraději?' ) );
	if ( ! $id || is_wp_error( $id ) ) {
		return;
	}
	update_post_meta( $id, 'tnv_ank_moznosti', "Pilsner Urquell\nGambrinus\nKozel\nStaropramen\nBudweiser Budvar\nRadegast\nKrušovice\nBirell (nealko)" );
	update_post_meta( $id, 'tnv_ank_vylety', "muzeum-a-pivovar-broumov-olivetin\nmuzeum-motocyklu-s-expozici-ceske-hracky-a-pivovarnictvi\nzamek-detenice\nmesto-plzen-zapadni-cechy\nmesto-trebon-jizni-cechy" );
	update_option( 'tnv_anketa_pivo', $id, false );
}, 40 );

// Anketu o pivu zobrazit i na úvodní stránce (jednou; v administraci se dá zase vypnout).
add_action( 'init', function () {
	$id = (int) get_option( 'tnv_anketa_pivo' );
	if ( ! $id || get_option( 'tnv_anketa_pivo_uvod' ) ) {
		return;
	}
	update_post_meta( $id, 'tnv_ank_uvod', '1' );
	update_option( 'tnv_anketa_pivo_uvod', 1, false );
}, 41 );

// Anketa o pivu dostane možnost „Jiné“ (jednou).
add_action( 'init', function () {
	$id = (int) get_option( 'tnv_anketa_pivo' );
	if ( ! $id || get_option( 'tnv_anketa_pivo_jine' ) ) {
		return;
	}
	update_post_meta( $id, 'tnv_ank_jine_on', '1' );
	update_option( 'tnv_anketa_pivo_jine', 1, false );
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
}, 41 );
