<?php
/**
 * Patička webu s provozovatelem a lištou souhlasu s cookies.
 */
defined( 'ABSPATH' ) || exit;
$fb    = tnv_op( 'facebook' );
?>
</main>
<footer class="foot"><div class="wrap fcols">
 <div class="fabout"><a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:#fff"><svg class="logo-mark" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#1F5C3F"/><rect x="29.5" y="12" width="5" height="42" rx="1.5" fill="#fff"/><path d="M14 16h26l6 6-6 6H14z" fill="#fff"/><path d="M50 31H24l-6 6 6 6h26z" fill="#fff"/><rect x="19" y="20.5" width="16" height="3" fill="#C8431F"/><rect x="29" y="35.5" width="16" height="3" fill="#C8431F"/></svg>tipnavylety.cz</a>
  <p>Tipy na výlety po České republice: hrady a zámky, zoo, aquaparky, města, cyklotrasy a ubytování.</p>
  <?php $tnv_mail = tnv_op( 'email' ); if ( is_email( $tnv_mail ) ) : ?><p>Kontakt: <a href="mailto:<?php echo esc_attr( antispambot( $tnv_mail ) ); ?>"><?php echo esc_html( antispambot( $tnv_mail ) ); ?></a></p><?php endif; ?>
  <?php if ( $fb ) : ?><p><a href="<?php echo esc_url( $fb ); ?>" rel="noopener">Facebook</a></p><?php endif; ?></div>
 <nav aria-label="Výlety"><h2>Výlety</h2>
  <a href="<?php echo esc_url( get_post_type_archive_link( 'vylet' ) ); ?>">Kam na výlet</a>
  <a href="<?php echo esc_url( tnv_page_url( 'co-delat' ) ); ?>">Co chcete dělat?</a>
  <a href="<?php echo esc_url( tnv_page_url( 'mapa' ) ); ?>">Mapa výletů</a>
  <a href="<?php echo esc_url( get_post_type_archive_link( 'ubytovani' ) ); ?>">Ubytování po ČR</a>
  <?php if ( tnv_magazin_live() ) : ?><a href="<?php echo esc_url( get_post_type_archive_link( 'clanek' ) ); ?>">Magazín</a><?php endif; ?>
  <?php if ( tnv_page_live( 'dovolena' ) ) : ?><a href="<?php echo esc_url( tnv_page_url( 'dovolena' ) ); ?>">Dovolená</a><?php endif; ?></nav>
 <nav aria-label="O webu"><h2>O webu</h2>
  <a href="<?php echo esc_url( tnv_page_url( 'kontakt' ) ); ?>">Kontakt a reklama</a>
  <a href="<?php echo esc_url( tnv_page_url( 'kontakt' ) . '#provozovatel' ); ?>">Provozovatel webu</a>
  <a href="<?php echo esc_url( tnv_page_url( 'podminky-uziti' ) ); ?>">Podmínky užití</a>
  <a href="<?php echo esc_url( tnv_page_url( 'ochrana-osobnich-udaju' ) ); ?>">Ochrana osobních údajů</a>
  <a href="<?php echo esc_url( tnv_page_url( 'cookies' ) ); ?>">Zásady cookies</a>
  <button type="button" class="linkbtn" data-cookie-settings>Nastavení cookies</button></nav>
</div>
<div class="wrap fbottom"><span>© 2014–<?php echo esc_html( wp_date( 'Y' ) ); ?> Tipnavylety.cz. Všechna práva vyhrazena.</span><span>Ceny a otevírací doby vždy ověřte u provozovatele místa.</span></div>
<?php if ( ! tnv_google_cmp() ) : // lištu souhlasu jinak zobrazuje Google (AdSense → Ochrana soukromí a zprávy) ?>
<div class="cookiebar" role="dialog" aria-label="Souhlas s cookies" hidden>
 <div class="cb-text"><b>Cookies na tomto webu</b><p>Nezbytné cookies potřebujeme, aby web fungoval. Marketingové cookies a obsah třetích stran použijeme jen s vaším souhlasem. <a href="<?php echo esc_url( tnv_page_url( 'cookies' ) ); ?>">Více o cookies</a></p>
  <div class="cb-opts" hidden><label><input type="checkbox" checked disabled> Nezbytné (vždy aktivní)</label><label><input type="checkbox" data-cat="marketing"> Marketingové a obsah třetích stran (videa YouTube)</label></div></div>
 <div class="cb-btns"><button type="button" class="btn" data-cb="settings">Nastavení</button><button type="button" class="btn" data-cb="necessary">Jen nezbytné</button><button type="button" class="btn primary" data-cb="all">Přijmout vše</button><button type="button" class="btn primary" data-cb="save" hidden>Uložit volbu</button></div>
</div>
<?php endif; ?>
</footer>
<?php wp_footer(); ?>
</body></html>
