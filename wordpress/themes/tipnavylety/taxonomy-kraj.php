<?php
/**
 * /kam-na-vylet/{kraj}/ – výlety v kraji.
 */
get_header();
$term  = get_queried_object();
$posts = $GLOBALS['wp_query']->posts;
$hero  = null;
foreach ( $posts as $p ) {
	if ( 'hrady' === tnv_cat_slug( $p ) && tnv_pics( $p ) ) {
		$hero = $p;
		break;
	}
}
if ( ! $hero && $posts ) {
	$hero = $posts[0];
}
$count = array_fill_keys( array_keys( tnv_categories() ), 0 );
foreach ( $posts as $p ) {
	$s = tnv_cat_slug( $p );
	if ( isset( $count[ $s ] ) ) {
		$count[ $s ]++;
	}
}
?>
<div class="wrap"><?php echo tnv_crumbs( array( 'Kam pojedete?' => get_post_type_archive_link( 'vylet' ), $term->name => '' ) ); ?>
<div class="intro">
<?php if ( $hero ) : ?><a class="photo" href="<?php echo esc_url( get_permalink( $hero ) ); ?>"><?php echo tnv_img_tag( tnv_img( $hero, 'tnv-hero' ), tnv_short( $hero ) ); ?><span class="cap"><small><?php echo esc_html( tnv_short( $hero ) ); ?></small></span></a><?php endif; ?>
<div class="txt"><h1><?php echo esc_html( $term->name ); ?></h1><p style="margin:0;font-size:17px;color:#3B423E"><?php echo esc_html( wp_strip_all_tags( term_description( $term ) ) ); ?></p>
<div class="stats"><span><b><?php echo count( $posts ); ?></b> míst</span><span><b><?php echo (int) $count['hrady']; ?></b> hradů a rozhleden</span><span><b><?php echo (int) $count['atrakce']; ?></b> atrakcí</span><span><b><?php echo (int) $count['muzea']; ?></b> muzeí a jeskyní</span></div></div></div>
<?php echo tnv_listing( $posts ); ?></div>
<?php
get_footer();
