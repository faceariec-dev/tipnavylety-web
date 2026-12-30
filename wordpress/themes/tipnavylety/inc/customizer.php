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
	$wp->add_section( 'tnv_ads', array(
		'title'       => 'Reklama (AdSense)',
		'description' => 'Kód AdSense se vkládá do hlavičky všech stránek. Souhlas s reklamními cookies v EU řeší Google (v AdSense: Ochrana soukromí a zprávy → Předpisy EU).',
		'priority'    => 31,
	) );
	$wp->add_setting( 'tnv_adsense_client', array( 'default' => TNV_ADSENSE_DEFAULT, 'sanitize_callback' => fn( $v ) => preg_match( '/^ca-pub-\d{10,20}$/', trim( $v ) ) ? trim( $v ) : '' ) );
	$wp->add_control( 'tnv_adsense_client', array( 'label' => 'ID vydavatele (ca-pub-…), prázdné = bez reklam', 'section' => 'tnv_ads', 'type' => 'text' ) );
	$wp->add_setting( 'tnv_google_cmp', array( 'default' => true, 'sanitize_callback' => fn( $v ) => (bool) $v ) );
	$wp->add_control( 'tnv_google_cmp', array( 'label' => 'Souhlas s cookies řeší lišta Googlu (vlastní lišta webu se nezobrazí)', 'section' => 'tnv_ads', 'type' => 'checkbox' ) );
	$slot = fn( $v ) => preg_match( '/^\d{6,20}$/', trim( $v ) ) ? trim( $v ) : '';
	$wp->add_setting( 'tnv_ad_slot', array( 'default' => TNV_AD_SLOT_DEFAULT, 'sanitize_callback' => $slot ) );
	$wp->add_control( 'tnv_ad_slot', array( 'label' => 'Reklamní jednotka – obsahová (data-ad-slot, jen číslo)', 'description' => 'Úvodní stránka a postranní panel u výletů. Prázdné = místo se nezobrazí.', 'section' => 'tnv_ads', 'type' => 'text' ) );
	$wp->add_setting( 'tnv_ad_slot_clanek', array( 'default' => TNV_AD_SLOT_CLANEK_DEFAULT, 'sanitize_callback' => $slot ) );
	$wp->add_control( 'tnv_ad_slot_clanek', array( 'label' => 'Reklamní jednotka – v článku (nepovinné)', 'description' => 'Pod textem výletu a ubytování. Prázdné = použije se obsahová jednotka.', 'section' => 'tnv_ads', 'type' => 'text' ) );
	foreach ( $fields as $k => $label ) {
		$wp->add_setting( 'tnv_op_' . $k, array(
			'default'           => tnv_op_defaults()[ $k ],
			'sanitize_callback' => 'facebook' === $k ? 'esc_url_raw' : ( 'email' === $k ? 'sanitize_email' : 'sanitize_text_field' ),
		) );
		$wp->add_control( 'tnv_op_' . $k, array( 'label' => $label, 'section' => 'tnv_operator', 'type' => 'email' === $k ? 'email' : ( 'facebook' === $k ? 'url' : 'text' ) ) );
	}
} );
