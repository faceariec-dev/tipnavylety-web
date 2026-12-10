<?php
/**
 * Nenalezeno (404) nebo trvale smazáno (410, staré Extra zprávy).
 */
get_header();
$gone = get_query_var( 'tnv_gone' );
?>
<div class="wrap legal" style="padding-bottom:64px">
<h1 style="margin-top:32px"><?php echo $gone ? 'Tato stránka byla odstraněna' : 'Stránka nenalezena'; ?></h1>
<p><?php echo $gone ? 'Obsah už na webu není. Podívejte se na naše tipy na výlety.' : 'Stránka, kterou hledáte, neexistuje nebo se přesunula. Zkuste vyhledávání nebo některý z tipů na výlet.'; ?></p>
<form class="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search" style="max-width:480px;margin:20px 0"><input name="s" placeholder="Hledat místo, hrad, aquapark…" aria-label="Hledat"></form>
<p><a class="btn primary" href="<?php echo esc_url( get_post_type_archive_link( 'vylet' ) ); ?>">Kam na výlet</a></p>
</div>
<?php
get_footer();
