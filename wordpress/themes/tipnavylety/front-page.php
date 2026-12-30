<?php
/**
 * Úvodní stránka.
 * Výběr míst: Nástroje → Import Tipnavylety je nastaví; lze změnit v option „tnv_featured“.
 */
get_header();
$feat_opt = get_option( 'tnv_featured', array() );
$by_slug  = function ( $slugs ) {
	$out = array();
	foreach ( (array) $slugs as $s ) {
		$p = get_page_by_path( $s, OBJECT, 'vylet' );
		if ( $p && 'publish' === $p->post_status ) {
			$out[] = $p;
		}
	}
	return $out;
};
$all  = tnv_open_only( tnv_all_trips() );
$feat = tnv_open_only( $by_slug( $feat_opt['hero'] ?? array() ) );
if ( count( $feat ) < 5 ) {
	foreach ( $all as $p ) {
		if ( count( $feat ) >= 5 ) {
			break;
		}
		if ( tnv_pics( $p ) && ! in_array( $p, $feat, true ) ) {
			$feat[] = $p;
		}
	}
}
$pop = tnv_open_only( $by_slug( $feat_opt['popular'] ?? array() ) );
if ( ! $pop ) {
	$pop = array_slice( $all, 0, 8 );
}
$hero     = $feat ? $feat[0] : null;
$hero_img = $hero ? tnv_img( $hero, 'tnv-hero' ) : '';
$tnv_hp   = tnv_hero_pick( array_merge( $feat, array_slice( $all, 0, 60 ) ) );
if ( $tnv_hp[0] && $tnv_hp[2] >= 1000 ) {
	$hero     = get_post( $tnv_hp[0] );
	$hero_img = wp_get_attachment_image_url( $tnv_hp[1], $tnv_hp[2] >= 1600 ? 'tnv-hero' : 'full' );
}
// Úvodní fotka se načítá hned a přednostně, menší displeje dostanou menší soubor.
$hero_tag = '';
if ( $hero_img ) {
	$set = array();
	if ( ! empty( $tnv_hp[1] ) ) {
		foreach ( array( 'medium_large', 'large', 'tnv-hero' ) as $sz ) {
			$i = wp_get_attachment_image_src( $tnv_hp[1], $sz );
			if ( $i && ( $i[3] || 'tnv-hero' === $sz ) ) {
				$set[ (int) $i[1] ] = $i[0];
			}
		}
	}
	$srcset = '';
	if ( count( $set ) > 1 ) {
		ksort( $set );
		$srcset = ' srcset="' . esc_attr( implode( ', ', array_map( fn( $w, $u ) => esc_url( $u ) . ' ' . $w . 'w', array_keys( $set ), $set ) ) ) . '" sizes="(max-width: 1240px) 100vw, 1200px"';
	}
	$hero_tag = '<img src="' . esc_url( $hero_img ) . '"' . $srcset . ' alt="' . esc_attr( tnv_short( $hero ) ) . '" fetchpriority="high" decoding="async">';
}
$stays  = get_posts( array( 'post_type' => 'ubytovani', 'posts_per_page' => 5, 'orderby' => 'title', 'order' => 'ASC' ) );
$hol    = tnv_page_live( 'dovolena' );
$hol_img = $hol ? get_the_post_thumbnail_url( $hol, 'tnv-hero' ) : '';
$total  = count( $all );
?>
<?php if ( $hero ) : ?>
<div class="wrap">
 <a class="photo hero" href="<?php echo esc_url( get_permalink( $hero ) ); ?>"><?php echo $hero_tag; ?>
  <span class="cap"><span class="tag">Tip na výlet</span><h1>Kam na výlet s dětmi i bez nich</h1>
  <p><?php echo (int) $total; ?> tipů po celé republice: hrady a zámky, zoo, aquaparky, jeskyně, muzea i města.</p></span></a>
</div>
<?php endif; ?>
<section class="sec"><div class="wrap">
 <div class="sec-head"><h2>Co chcete dělat?</h2></div>
 <ul class="cats"><?php foreach ( tnv_topics() as $t ) : ?><li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><i><?php echo esc_html( tnv_topic_icon( $t ) ); ?></i><?php echo esc_html( $t->name ); ?></a></li><?php endforeach; ?></ul>
</div></section>
<?php if ( count( $feat ) > 1 ) : $big = $feat[0]; $big_pics = tnv_pics( $big ); ?>
<section class="sec" style="padding-top:0"><div class="wrap">
 <div class="sec-head"><h2>Tipy na víkend</h2><a class="more" href="<?php echo esc_url( get_post_type_archive_link( 'vylet' ) ); ?>">Všechny tipy →</a></div>
 <div class="mosaic">
  <a class="photo big" href="<?php echo esc_url( get_permalink( $big ) ); ?>"><?php echo tnv_img_tag( count( $big_pics ) > 1 ? $big_pics[1]['hero'] : tnv_img( $big, 'tnv-hero' ), tnv_short( $big ) ); ?><span class="cap"><small><?php echo esc_html( tnv_region_name( $big ) . ' · ' . tnv_cat_short( $big ) ); ?></small><h3><?php echo esc_html( tnv_short( $big ) ); ?></h3></span></a>
  <?php foreach ( array_slice( $feat, 1, 4 ) as $f ) : ?>
  <a class="photo" href="<?php echo esc_url( get_permalink( $f ) ); ?>"><?php echo tnv_img_tag( tnv_img( $f ), tnv_short( $f ) ); ?><span class="cap"><small><?php echo esc_html( tnv_region_name( $f ) ); ?></small><h3><?php echo esc_html( tnv_short( $f ) ); ?></h3></span></a>
  <?php endforeach; ?>
 </div>
</div></section>
<?php endif; ?>
<?php $tnv_ad = tnv_ad( 'uvod-1' ); if ( $tnv_ad ) : ?><div class="wrap"><?php echo $tnv_ad; ?></div><?php endif; ?>
<section class="sec band"><div class="wrap">
 <div class="sec-head"><h2>Kam pojedete?</h2><a class="more" href="<?php echo esc_url( tnv_page_url( 'mapa' ) ); ?>">Celá mapa →</a></div>
 <div class="regions"><div style="flex:1 1 520px;min-width:0;height:380px;border-radius:6px;overflow:hidden" data-map="<?php echo tnv_pins( $all ); ?>"></div>
 <ul class="reglist"><?php foreach ( tnv_regions() as $r ) : ?><li><a href="<?php echo esc_url( get_term_link( $r ) ); ?>"><?php echo esc_html( $r->name ); ?><span><?php echo (int) $r->count; ?></span></a></li><?php endforeach; ?></ul></div>
</div></section>
<section class="sec"><div class="wrap">
 <div class="sec-head"><h2>Nejoblíbenější místa</h2><a class="more" href="<?php echo esc_url( get_post_type_archive_link( 'vylet' ) ); ?>">Zobrazit další →</a></div>
 <div class="grid"><?php foreach ( $pop as $i => $p ) { echo tnv_item( $p ); if ( 3 === $i && count( $pop ) > 4 ) { echo tnv_feed_ad( 'uvod' ); } } ?></div>
</div></section>
<?php foreach ( tnv_ankety_uvod() as $tnv_ank ) { echo '<section class="sec" style="padding-top:0"><div class="wrap" style="max-width:760px">' . tnv_anketa_html( $tnv_ank ) . '</div></section>'; } ?>
<?php $tnv_ad = tnv_ad( 'uvod-2' ); if ( $tnv_ad ) : ?><div class="wrap"><?php echo $tnv_ad; ?></div><?php endif; ?>
<section class="sec" style="padding-top:0"><div class="wrap" style="display:flex;flex-wrap:wrap;gap:40px">
 <div style="flex:1 1 520px;min-width:0"><div class="sec-head"><h2>Ubytování po ČR</h2><a class="more" href="<?php echo esc_url( get_post_type_archive_link( 'ubytovani' ) ); ?>">Všechna ubytování →</a></div>
 <ul style="list-style:none;margin:0;padding:0"><?php foreach ( $stays as $s ) : ?><li style="border-top:1px solid var(--line)"><a href="<?php echo esc_url( get_permalink( $s ) ); ?>" style="display:flex;gap:16px;align-items:center;padding:12px 0"><span style="width:88px;height:64px;flex:none;border-radius:4px;overflow:hidden;background:#9AA894"><?php echo tnv_img_tag( tnv_img( $s, 'thumbnail' ), tnv_short( $s ) ); ?></span><span><b><?php echo esc_html( tnv_short( $s ) ); ?></b></span></a></li><?php endforeach; ?></ul></div>
 <?php if ( $hol ) : ?><a class="photo" href="<?php echo esc_url( get_permalink( $hol ) ); ?>" style="flex:1 1 380px;min-height:340px"><?php echo tnv_img_tag( $hol_img, 'Baška Voda' ); ?><span class="cap"><small style="color:#F6D9A8;font-weight:600">Dovolená · Chorvatsko</small><h3 style="font-size:30px;margin:6px 0">Baška Voda</h3><small>Pláže pod Biokovem a vodní sporty →</small></span></a><?php endif; ?>
</div></section>
<?php
get_footer();
