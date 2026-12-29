<?php
/**
 * Kontaktní formulář (šablona stránky Kontakt): odeslání e-mailem provozovateli.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_nopriv_tnv_kontakt', 'tnv_handle_contact' );
add_action( 'admin_post_tnv_kontakt', 'tnv_handle_contact' );

function tnv_handle_contact() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/kontakt/' );
	$back = remove_query_arg( array( 'odeslano', 'chyba' ), $back );
	if ( ! isset( $_POST['tnv_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tnv_nonce'] ) ), 'tnv_kontakt' ) ) {
		wp_safe_redirect( add_query_arg( 'chyba', 1, $back ) . '#formular' );
		exit;
	}
	// past na roboty: skryté pole musí zůstat prázdné
	if ( ! empty( $_POST['web_adresa'] ) ) {
		wp_safe_redirect( add_query_arg( 'odeslano', 1, $back ) . '#formular' );
		exit;
	}
	$name  = sanitize_text_field( wp_unslash( $_POST['jmeno'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$msg   = sanitize_textarea_field( wp_unslash( $_POST['zprava'] ?? '' ) );
	if ( ! $name || ! is_email( $email ) || ! $msg || empty( $_POST['souhlas'] ) ) {
		wp_safe_redirect( add_query_arg( 'chyba', 1, $back ) . '#formular' );
		exit;
	}
	// zprávy jdou na e-mail provozovatele (Přizpůsobit → Provozovatel webu, výchozí info@tipnavylety.cz)
	$to = is_email( tnv_op( 'email' ) ) ? tnv_op( 'email' ) : get_option( 'admin_email' );
	$ok = wp_mail(
		$to,
		'Zpráva z webu Tipnavylety.cz od ' . $name,
		"Jméno: {$name}\nE-mail: {$email}\n\n{$msg}\n",
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);
	wp_safe_redirect( add_query_arg( $ok ? 'odeslano' : 'chyba', 1, $back ) . '#formular' );
	exit;
}
