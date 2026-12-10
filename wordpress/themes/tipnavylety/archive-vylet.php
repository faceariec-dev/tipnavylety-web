<?php
/**
 * /kam-na-vylet/ – přehled krajů s mapou a výpis všech výletů.
 */
get_header();
$all = tnv_all_trips();
?>
<div class="wrap"><?php echo tnv_crumbs( array( 'Kam pojedete?' => '' ) ); ?>
<div class="sec-head" style="margin-top:16px"><h1 style="font-size:44px">Kam pojedete?</h1></div>
<div class="regions"><div style="flex:1 1 520px;min-width:0;height:520px;border-radius:6px;overflow:hidden" data-map="<?php echo tnv_pins( $all ); ?>"></div>
<ul class="reglist"><?php foreach ( tnv_regions() as $r ) : ?><li><a href="<?php echo esc_url( get_term_link( $r ) ); ?>"><?php echo esc_html( $r->name ); ?><span><?php echo (int) $r->count; ?></span></a></li><?php endforeach; ?></ul></div>
</div>
<div class="wrap" style="margin-top:40px"><?php echo tnv_listing( $all ); ?></div>
<?php
get_footer();
