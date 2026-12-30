<?php
/**
 * Detail výletu nebo ubytování (společný pro single-vylet.php a single-ubytovani.php).
 */
defined( 'ABSPATH' ) || exit;
$post   = get_post();
$kind   = $post->post_type;
$short  = tnv_short( $post );
$cat    = tnv_cat_slug( $post );
$region = tnv_term( $post, 'kraj' );
$web    = get_post_meta( $post->ID, 'tnv_web', true );
$webtxt = rtrim( preg_replace( '~^https?://(www\.)?~', '', (string) $web ), '/' );
$geo    = tnv_geo( $post );
$nav    = $geo ? 'https://www.google.com/maps/dir/?api=1&destination=' . $geo['lat'] . ',' . $geo['lng'] : '';
$vids   = tnv_video_buttons( tnv_videos( $post ) );
$season = get_post_meta( $post->ID, 'tnv_sezona', true );
$flags  = array_filter( explode( ' ', (string) get_post_meta( $post->ID, 'tnv_flags', true ) ) );
$video_tip = in_array( $cat, array( 'mesta', 'cyklo' ), true ) || ( ! tnv_pics( $post ) && tnv_videos( $post ) );

// drobečková navigace
if ( 'vylet' === $kind ) {
	$items = array();
	if ( $region ) {
		$items[ $region->name ] = get_term_link( $region );
	}
	$items[ tnv_cat_short( $post ) ] = '';
	$items[ $short ] = '';
	$crumbs = tnv_crumbs( $items );
} else {
	$crumbs = tnv_crumbs( array( 'Ubytování' => get_post_type_archive_link( 'ubytovani' ), $short => '' ) );
}

// galerie
$pics = tnv_pics( $post );
$gal  = '';
if ( $pics ) {
	$cells = array();
	foreach ( array_slice( $pics, 0, 5 ) as $i => $pic ) {
		$extra   = ( 4 === $i && count( $pics ) > 5 ) ? '<span class="all">Všech ' . count( $pics ) . ' fotek</span>' : '';
		$cells[] = '<a href="' . esc_url( $pic['full'] ) . '" data-lb data-alt="' . esc_attr( $short ) . '">' . tnv_img_tag( 0 === $i ? $pic['hero'] : $pic['card'], $short ) . $extra . '</a>';
	}
	$hidden = '';
	foreach ( array_slice( $pics, 5 ) as $pic ) {
		$hidden .= '<a href="' . esc_url( $pic['full'] ) . '" data-lb hidden></a>';
	}
	$gal = '<div class="gallery">' . implode( '', $cells ) . '</div>' . $hidden;
}

// rámeček s cenami
$infobox = '';
if ( ! in_array( $cat, array( 'mesta', 'cyklo' ), true ) ) {
	if ( 'vylet' === $kind ) {
		$ib_h   = 'Vstupné a otevírací doba';
		$ib_btn = 'Aktuální ceník a otevírací doba';
		$ib_p   = ( $season ? 'Podle starších údajů bývá otevřeno v období ' . esc_html( $season ) . '. ' : '' ) . 'Ceny a otevírací doba se každý rok mění, aktuální údaje proto najdete přímo u provozovatele.';
	} else {
		$ib_h   = 'Ceny ubytování';
		$ib_btn = 'Aktuální ceník a volné termíny';
		$ib_p   = 'Ceny se liší podle sezóny a délky pobytu. Aktuální ceník a volné termíny najdete u ubytovatele.';
	}
	$phone = get_post_meta( $post->ID, 'tnv_telefon', true );
	$info  = get_post_meta( $post->ID, 'tnv_web_info', true );
	$info  = $info ? $info : $web;
	$act   = $info ? '<a class="btn primary" href="' . esc_url( $info ) . '" rel="noopener" target="_blank">' . esc_html( $ib_btn ) . ' ↗</a>' : ( $phone ? '<p><b>Telefon:</b> ' . esc_html( $phone ) . '</p>' : '' );
	$infobox = '<div class="infobox" id="cenik"><h2>' . esc_html( $ib_h ) . '</h2><p>' . $ib_p . '</p>' . $act . '</div>';
}
$is_closed = tnv_is_closed( $post );
$closed    = '';
if ( $is_closed ) {
	$y       = trim( (string) get_post_meta( $post->ID, 'tnv_zavreno_od', true ) );
	$closed  = '<div class="closedbox"><b>' . esc_html( tnv_closed_label( $post ) ) . '</b> Toto místo podle našich informací ' . ( $y ? 'v roce ' . esc_html( $y ) . ' ' : '' ) . 'ukončilo provoz. Stránku necháváme jako archiv, aktuální tipy najdete níže v sekci podobných míst nebo v <a href="' . esc_url( get_post_type_archive_link( 'vylet' ) ) . '">přehledu výletů</a>.</div>';
	$web     = '';
	$nav     = '';
	$infobox = '';
}

ob_start();
the_content();
$content = ob_get_clean();
list( $content, $tnv_ads_in ) = tnv_ads_in_content( $content );
?>
<div class="wrap"><?php echo $crumbs; ?><?php echo $gal; ?>
<div class="dhead"><div><span class="label"><?php echo esc_html( tnv_cat_short( $post ) ); ?></span><?php if ( $is_closed ) : ?> <span class="closed"><?php echo esc_html( tnv_closed_label( $post ) ); ?></span><?php endif; ?><h1><?php the_title(); ?></h1>
<span class="muted"><?php echo esc_html( get_post_meta( $post->ID, 'tnv_adresa', true ) ? get_post_meta( $post->ID, 'tnv_adresa', true ) : ( $region ? $region->name : '' ) ); ?></span></div>
<div style="display:flex;gap:10px"><?php if ( $web ) : ?><a class="btn" href="<?php echo esc_url( $web ); ?>" rel="noopener" target="_blank">Oficiální web</a><?php endif; ?><?php if ( $nav ) : ?><a class="btn primary" href="<?php echo esc_url( $nav ); ?>" rel="noopener" target="_blank">Navigovat</a><?php endif; ?></div></div>
<?php if ( 'vylet' === $kind ) : ?>
<dl class="facts">
<div><dt>Kraj</dt><dd><?php echo esc_html( $region ? $region->name : 'Česká republika' ); ?></dd></div>
<div><dt>Kategorie</dt><dd><?php echo esc_html( tnv_cat_short( $post ) ); ?></dd></div>
<?php if ( $video_tip && $vids ) : ?>
<div><dt>Video</dt><dd><a href="#video" style="color:var(--green)">Přehrát ↓</a></dd></div>
<?php else : ?>
<div><dt>Otevírací doba a vstupné</dt><dd><a href="#cenik" style="color:var(--green)"><?php echo esc_html( $season ? mb_strtoupper( mb_substr( $season, 0, 1 ) ) . mb_substr( $season, 1 ) . ', ceny u provozovatele' : 'Aktuálně u provozovatele' ); ?> ↓</a></dd></div>
<?php endif; ?>
<div><dt>Vhodné pro</dt><dd><?php echo in_array( 'deti', $flags, true ) ? 'děti, rodiny' : 'všechny'; ?><?php echo in_array( 'pocasi', $flags, true ) ? ' · za každého počasí' : ''; ?></dd></div></dl>
<?php endif; ?>
<div class="dbody"><article class="article" id="info"><?php echo $closed; ?>
<?php if ( $video_tip && $vids ) : ?><div id="video"><?php echo $vids; ?></div><?php echo $content . $infobox; ?>
<?php else : ?><?php echo $content . $infobox . $vids; ?><?php endif; ?>
<?php foreach ( tnv_ankety_pro( $post ) as $tnv_ank ) { echo tnv_anketa_html( $tnv_ank ); } ?>
<?php echo $tnv_ads_in ? '' : tnv_ad( 'clanek' ); ?>
</article>
<aside class="aside"><?php if ( $geo ) : ?><div class="minimap" data-map="<?php echo tnv_pins( array( $post ) ); ?>"></div><?php endif; ?>
<dl class="dl">
<?php
foreach ( ( $is_closed ? array( 'Adresa' => 'tnv_adresa' ) : array( 'Adresa' => 'tnv_adresa', 'Telefon' => 'tnv_telefon', 'E-mail' => 'tnv_email' ) ) as $lab => $key ) {
	$v = get_post_meta( $post->ID, $key, true );
	if ( $v ) {
		echo '<div><dt>' . esc_html( $lab ) . '</dt><dd>' . esc_html( $v ) . '</dd></div>';
	}
}
if ( $web ) {
	echo '<div><dt>Web</dt><dd><a href="' . esc_url( $web ) . '" rel="noopener" target="_blank">' . esc_html( $webtxt ) . '</a></dd></div>';
}
?>
</dl><?php echo tnv_ad( 'panel' ); ?></aside></div></div>
<?php
if ( 'vylet' === $kind ) {
	$near = tnv_nearby( $post );
	if ( $near ) {
		echo '<section class="sec band"><div class="wrap"><div class="sec-head"><h2>V okolí</h2></div><div class="grid">';
		foreach ( $near as $n ) {
			echo tnv_item( $n[1], '<span class="small muted">' . esc_html( number_format_i18n( $n[0], 0 ) ) . ' km</span>' );
		}
		echo '</div></div></section>';
	}
}
