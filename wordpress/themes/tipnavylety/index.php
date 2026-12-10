<?php
/**
 * Záložní šablona.
 */
get_header();
?>
<div class="wrap" style="padding-bottom:56px"><div class="grid" style="margin-top:24px">
<?php
while ( have_posts() ) {
	the_post();
	echo in_array( get_post_type(), array( 'vylet', 'ubytovani' ), true ) ? tnv_item( get_post() ) : '<a class="item" href="' . esc_url( get_permalink() ) . '"><b>' . esc_html( get_the_title() ) . '</b></a>';
}
?>
</div></div>
<?php
get_footer();
