<?php
/**
 * /co-delat/ – rozcestník témat.
 */
get_header();
?>
<div class="wrap"><?php echo tnv_crumbs( array( 'Co chcete dělat?' => '' ) ); ?>
<h1 style="font-size:44px;margin:16px 0 24px">Co chcete dělat?</h1>
<ul class="cats"><?php foreach ( tnv_topics() as $t ) : ?><li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><i><?php echo esc_html( tnv_topic_icon( $t ) ); ?></i><?php echo esc_html( $t->name ); ?> (<?php echo (int) $t->count; ?>)</a></li><?php endforeach; ?></ul>
<div style="height:56px"></div></div>
<?php
get_footer();
