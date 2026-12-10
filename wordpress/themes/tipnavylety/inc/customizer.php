<?php
/**
 * Vzhled → Přizpůsobit → Provozovatel webu: údaje do patičky a právních textů.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'tnv_operator', array(
		'title'       => 'Provozovatel webu',
		'description' => 'Údaje se zobrazí v patičce a v podmínkách užití a ochraně osobních údajů.',
		'priority'    => 30,
	) );
	$fields = array(
		'name'     => 'Jméno a příjmení nebo název firmy',
		'ico'      => 'IČO',
		'address'  => 'Sídlo (adresa)',
		'email'    => 'Kontaktní e-mail (sem chodí i zprávy z formuláře)',
		'phone'    => 'Telefon (nepovinné)',
		'facebook' => 'Odkaz na Facebook',
	);
	foreach ( $fields as $k => $label ) {
		$wp->add_setting( 'tnv_op_' . $k, array(
			'default'           => 'facebook' === $k ? 'https://www.facebook.com/vylety.zabava.atrakce/' : '',
			'sanitize_callback' => 'facebook' === $k ? 'esc_url_raw' : ( 'email' === $k ? 'sanitize_email' : 'sanitize_text_field' ),
		) );
		$wp->add_control( 'tnv_op_' . $k, array( 'label' => $label, 'section' => 'tnv_operator', 'type' => 'email' === $k ? 'email' : ( 'facebook' === $k ? 'url' : 'text' ) ) );
	}
} );
