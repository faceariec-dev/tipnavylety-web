<?php
/**
 * /kontakt/ – kontakt, ceník reklamy a formulář.
 * Text nad formulářem (ceník) se upravuje v obsahu stránky Kontakt.
 */
get_header();
while ( have_posts() ) :
	the_post();
	?>
<div class="wrap" style="max-width:820px"><?php echo tnv_crumbs( array( 'Kontakt' => '' ) ); ?>
<h1 style="font-size:44px;margin:16px 0"><?php the_title(); ?></h1>
<div class="article"><?php the_content(); ?>
<?php $tnv_mail = tnv_op( 'email' ); if ( is_email( $tnv_mail ) ) : ?><p>E-mail: <a href="mailto:<?php echo esc_attr( antispambot( $tnv_mail ) ); ?>" style="text-decoration:underline"><?php echo esc_html( antispambot( $tnv_mail ) ); ?></a></p><?php endif; ?>
<h2 id="provozovatel">Provozovatel webu</h2>
<p><?php echo tnv_operator( 'name', 'jméno nebo firma' ); ?><br>IČO: <?php echo tnv_operator( 'ico', 'IČO' ); ?><br><?php echo tnv_operator( 'address', 'sídlo' ); ?><?php $tnv_tel = tnv_op( 'phone' ); echo $tnv_tel ? '<br>Tel.: ' . esc_html( $tnv_tel ) : ''; ?></p></div>
<div id="formular"></div>
<?php if ( isset( $_GET['odeslano'] ) ) : ?><p class="infobox">Děkujeme, zprávu jsme přijali a brzy se ozveme.</p><?php endif; ?>
<?php if ( isset( $_GET['chyba'] ) ) : ?><p class="infobox" style="background:#FBE3DF;border-color:#C8431F">Zprávu se nepodařilo odeslat. Zkontrolujte prosím vyplněné údaje, nebo nám napište e-mail.</p><?php endif; ?>
<form class="cform" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
<input type="hidden" name="action" value="tnv_kontakt"><?php wp_nonce_field( 'tnv_kontakt', 'tnv_nonce' ); ?>
<label class="hp" aria-hidden="true">Nevyplňujte<input name="web_adresa" tabindex="-1" autocomplete="off"></label>
<label>Jméno<br><input name="jmeno" required></label>
<label>E-mail<br><input type="email" name="email" required></label>
<label>Zpráva<br><textarea name="zprava" rows="6" required></textarea></label>
<label class="small"><input type="checkbox" name="souhlas" value="1" required> Beru na vědomí <a href="<?php echo esc_url( tnv_page_url( 'ochrana-osobnich-udaju' ) ); ?>" style="text-decoration:underline">zpracování osobních údajů</a> pro vyřízení dotazu.</label>
<button class="btn primary" style="justify-self:start;cursor:pointer">Odeslat</button></form></div>
	<?php
endwhile;
get_footer();
