<?php
/**
 * Výsledky hledání.
 */
get_header();
global $wp_query;
$q = get_search_query();
?>
<div class="wrap"><?php echo tnv_crumbs( array( 'Hledat' => '' ) ); ?>
<h1 style="font-size:40px;margin:12px 0">Výsledky hledání</h1>
<p class="muted"><?php echo $q ? esc_html( 'Hledáno „' . $q . '“: ' . $wp_query->found_posts . ' výsledků' ) : 'Zadejte, co hledáte.'; ?></p>
<div class="grid" style="margin-bottom:56px">
<?php
while ( have_posts() ) {
	the_post();
	if ( 'page' === get_post_type() ) {
		echo '<a class="item" href="' . esc_url( get_permalink() ) . '"><span class="label">Stránka</span><b>' . esc_html( get_the_title() ) . '</b></a>';
	} else {
		echo tnv_item( get_post() );
	}
}
?>
</div></div>
<?php
get_footer();
