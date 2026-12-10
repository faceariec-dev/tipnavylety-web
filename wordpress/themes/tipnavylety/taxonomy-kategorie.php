<?php
/**
 * /kategorie/{kategorie}/ – výlety podle kategorie.
 */
get_header();
$term  = get_queried_object();
$posts = $GLOBALS['wp_query']->posts;
?>
<div class="wrap"><?php echo tnv_crumbs( array( $term->name => '' ) ); ?>
<h1 style="font-size:44px;margin:16px 0 8px"><?php echo esc_html( $term->name ); ?></h1>
<p class="muted" style="margin:0 0 20px"><?php echo count( $posts ); ?> tipů po celé republice</p>
<?php echo tnv_listing( $posts, false ); ?></div>
<?php
get_footer();
