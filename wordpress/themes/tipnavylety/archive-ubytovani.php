<?php
/**
 * /ubytovani/ – seznam ubytování s mapou.
 */
get_header();
$posts = $GLOBALS['wp_query']->posts;
?>
<div class="wrap"><?php echo tnv_crumbs( array( 'Ubytování po ČR' => '' ) ); ?>
<div class="sec-head" style="margin-top:16px;flex-wrap:wrap"><h1 style="font-size:44px">Ubytování po ČR</h1><a class="btn primary" href="<?php echo esc_url( tnv_page_url( 'kontakt' ) ); ?>">Přidat ubytování za 800 Kč</a></div>
<p class="muted" style="margin-top:0">Penziony, hotely a apartmány. <?php echo count( $posts ); ?> ubytování.</p>
<div class="split"><ul class="list">
<?php foreach ( $posts as $p ) : ?>
<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><span class="img"><?php echo tnv_img_tag( tnv_img( $p ), tnv_short( $p ) ); ?></span><span class="t"><span class="label">Ubytování</span><b><?php echo esc_html( tnv_short( $p ) ); ?></b><p><?php echo esc_html( get_the_excerpt( $p ) ); ?></p><span class="small muted"><?php echo esc_html( get_post_meta( $p->ID, 'tnv_adresa', true ) ); ?></span></span></a></li>
<?php endforeach; ?>
</ul><div class="sidemap" data-map="<?php echo tnv_pins( $posts ); ?>"></div></div></div>
<?php
get_footer();
