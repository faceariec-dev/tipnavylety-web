<?php
/**
 * /magazin/ – výpis článků.
 */
get_header();
?>
<div class="wrap"><?php echo tnv_crumbs( array( 'Magazín' => '' ) ); ?>
<div class="sec-head" style="margin-top:16px"><h1 style="font-size:44px">Magazín</h1></div>
<p class="muted" style="max-width:720px;margin-top:0">Tipy podle sezóny, souhrny nejlepších míst a novinky na výletech po Česku.</p>
<?php if ( have_posts() ) : ?>
<div class="grid" style="margin:32px 0 64px"><?php while ( have_posts() ) { the_post(); echo tnv_article_card( get_post() ); } ?></div>
<?php the_posts_pagination( array( 'prev_text' => '← Novější', 'next_text' => 'Starší →' ) ); ?>
<?php else : ?><p style="margin:32px 0 64px">Zatím tu nejsou žádné články.</p><?php endif; ?>
</div>
<?php
get_footer();
