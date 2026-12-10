<?php
/**
 * /dovolena/ – článek o dovolené a videa z cest (pole „tnv_videa_z_cest“: JSON se seznamem videí).
 */
get_header();
while ( have_posts() ) :
	the_post();
	$img    = get_the_post_thumbnail_url( null, 'tnv-hero' );
	$abroad = json_decode( (string) get_post_meta( get_the_ID(), 'tnv_videa_z_cest', true ), true );
	?>
<div class="wrap"><?php echo tnv_crumbs( array( 'Dovolená' => '', 'Chorvatsko' => '' ) ); ?>
<div class="photo hero"><?php echo tnv_img_tag( $img, 'Baška Voda' ); ?><span class="cap"><span class="tag">Chorvatsko</span><h1><?php the_title(); ?></h1><p><?php echo esc_html( get_the_excerpt() ); ?></p></span></div>
<div class="dbody"><article class="article"><?php the_content(); ?><?php echo tnv_video_buttons( tnv_videos( get_the_ID() ), 5 ); ?></article>
<aside class="aside"><h2 style="font-size:20px">Další destinace</h2><p class="muted">Sekce je připravená na další země a letoviska.</p></aside></div>
<?php if ( $abroad ) : ?>
<section class="sec"><div class="sec-head"><h2>Videa z cest</h2></div><div class="grid vgrid">
<?php foreach ( $abroad as $a ) : ?>
<div class="vcard"><?php echo tnv_video_buttons( array( $a['video'] ), 1 ); ?><h3><?php echo esc_html( $a['title'] ); ?></h3><?php if ( ! empty( $a['perex'] ) ) : ?><p class="muted"><?php echo esc_html( $a['perex'] ); ?></p><?php endif; ?></div>
<?php endforeach; ?>
</div></section>
<?php endif; ?>
</div>
	<?php
endwhile;
get_footer();
