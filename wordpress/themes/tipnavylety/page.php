<?php
/**
 * Obecná stránka (podmínky užití, ochrana osobních údajů, cookies…).
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
<div class="wrap legal"><?php echo tnv_crumbs( array( get_the_title() => '' ) ); ?>
<h1><?php the_title(); ?></h1>
<?php $upd = get_post_meta( get_the_ID(), 'tnv_ucinnost', true ); if ( $upd ) : ?><p class="muted">Účinné od <?php echo esc_html( $upd ); ?></p><?php endif; ?>
<div class="article"><?php the_content(); ?></div></div>
	<?php
endwhile;
get_footer();
