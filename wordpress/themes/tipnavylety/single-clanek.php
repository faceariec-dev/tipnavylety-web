<?php
/**
 * Článek magazínu.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$post = get_post();
	ob_start();
	the_content();
	list( $content, $tnv_ads_in ) = tnv_ads_in_content( ob_get_clean() );
	$img = get_the_post_thumbnail_url( $post, 'tnv-hero' );
	?>
<div class="wrap" style="max-width:820px"><?php echo tnv_crumbs( array( 'Magazín' => get_post_type_archive_link( 'clanek' ), get_the_title() => '' ) ); ?>
<?php echo tnv_pr_badge( $post ); ?>
<h1 style="font-size:42px;line-height:1.15;margin:12px 0 8px"><?php the_title(); ?></h1>
<p class="muted small" style="margin:0 0 24px"><?php echo esc_html( get_the_date( 'j. n. Y' ) ); ?></p>
<?php if ( $img ) : ?><div class="photo" style="aspect-ratio:16/9;margin-bottom:28px"><img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" fetchpriority="high"></div><?php endif; ?>
<article class="article"><?php echo $content; ?><?php echo $tnv_ads_in ? '' : tnv_ad( 'clanek' ); ?></article>
<?php if ( tnv_is_pr( $post ) ) : ?><p class="small muted" style="margin:24px 0 0">Tento článek je komerční sdělení. Vznikl ve spolupráci s partnerem.</p><?php endif; ?>
<?php
$more = get_posts( array( 'post_type' => 'clanek', 'posts_per_page' => 3, 'post__not_in' => array( $post->ID ), 'no_found_rows' => true ) );
if ( $more ) :
	?>
<section class="sec" style="padding-bottom:64px"><div class="sec-head"><h2>Další články</h2><a class="more" href="<?php echo esc_url( get_post_type_archive_link( 'clanek' ) ); ?>">Celý magazín →</a></div>
<div class="grid"><?php foreach ( $more as $m ) { echo tnv_article_card( $m ); } ?></div></section>
<?php endif; ?>
</div>
	<?php
endwhile;
get_footer();
