<?php
/**
 * /mapa/ – všechny výlety na mapě.
 */
get_header();
?>
<div class="wrap"><?php echo tnv_crumbs( array( 'Mapa výletů' => '' ) ); ?>
<h1 style="font-size:40px;margin:12px 0 16px">Mapa výletů</h1>
<div style="height:72vh;min-height:480px;border-radius:6px;overflow:hidden;margin-bottom:48px" data-map="<?php echo tnv_pins( tnv_all_trips() ); ?>"></div></div>
<?php
get_footer();
