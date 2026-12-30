<?php
/**
 * Hlavička webu.
 */
defined( 'ABSPATH' ) || exit;
$active = '';
if ( is_post_type_archive( 'vylet' ) || is_tax( 'kraj' ) || is_singular( 'vylet' ) ) {
	$active = 'kraje';
} elseif ( is_tax( 'tema' ) || is_page( 'co-delat' ) ) {
	$active = 'co';
} elseif ( is_post_type_archive( 'ubytovani' ) || is_singular( 'ubytovani' ) ) {
	$active = 'ubytovani';
} elseif ( is_post_type_archive( 'clanek' ) || is_singular( 'clanek' ) ) {
	$active = 'magazin';
} elseif ( is_page( 'dovolena' ) ) {
	$active = 'dovolena';
}
$on = fn( $k ) => $active === $k ? ' class="on"' : '';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="site-head">
 <div class="wrap">
  <a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Tipnavylety.cz – úvod"><svg class="logo-mark" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#1F5C3F"/><rect x="29.5" y="12" width="5" height="42" rx="1.5" fill="#fff"/><path d="M14 16h26l6 6-6 6H14z" fill="#fff"/><path d="M50 31H24l-6 6 6 6h26z" fill="#fff"/><rect x="19" y="20.5" width="16" height="3" fill="#C8431F"/><rect x="29" y="35.5" width="16" height="3" fill="#C8431F"/></svg><span class="logo-text">tipnavylety<span>.cz</span></span></a>
  <ul class="nav">
   <li<?php echo $on( 'kraje' ); ?>><a href="<?php echo esc_url( get_post_type_archive_link( 'vylet' ) ); ?>">Kam pojedete? ▾</a><div class="drop">
	<?php foreach ( tnv_regions() as $r ) : ?><a href="<?php echo esc_url( get_term_link( $r ) ); ?>"><?php echo esc_html( $r->name ); ?></a><?php endforeach; ?>
   </div></li>
   <li<?php echo $on( 'co' ); ?>><a href="<?php echo esc_url( tnv_page_url( 'co-delat' ) ); ?>">Co chcete dělat? ▾</a><div class="drop">
	<?php foreach ( tnv_topics() as $t ) : ?><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a><?php endforeach; ?>
   </div></li>
   <li<?php echo $on( 'ubytovani' ); ?>><a href="<?php echo esc_url( get_post_type_archive_link( 'ubytovani' ) ); ?>">Ubytování</a></li>
   <?php if ( tnv_magazin_live() ) : ?><li<?php echo $on( 'magazin' ); ?>><a href="<?php echo esc_url( get_post_type_archive_link( 'clanek' ) ); ?>">Magazín</a></li><?php endif; ?>
   <?php if ( tnv_page_live( 'dovolena' ) ) : ?><li<?php echo $on( 'dovolena' ); ?>><a href="<?php echo esc_url( tnv_page_url( 'dovolena' ) ); ?>">Dovolená</a></li><?php endif; ?>
  </ul>
  <form class="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
   <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4A524D" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
   <label class="sr" for="q">Hledat</label><input id="q" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Hledat místo, hrad, aquapark…">
  </form>
  <a class="maplink" href="<?php echo esc_url( tnv_page_url( 'mapa' ) ); ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/></svg>Na mapě</a>
  <button class="burger" aria-label="Menu" aria-expanded="false"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1A1F1C" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
 </div>
</header>
<main>
