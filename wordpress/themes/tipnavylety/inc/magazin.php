<?php
/**
 * Magazín: tematické články a placené (PR) články.
 * PR článek se označí v boxu „Komerční sdělení“ při úpravě článku: dostane štítek a odkazy ven rel="sponsored".
 */
defined( 'ABSPATH' ) || exit;

function tnv_is_pr( $post ) {
	return (bool) get_post_meta( is_object( $post ) ? $post->ID : $post, 'tnv_pr', true );
}

function tnv_magazin_live() {
	static $n = null;
	if ( null === $n ) {
		$n = (int) wp_count_posts( 'clanek' )->publish;
	}
	return $n > 0;
}

/** Štítek „Komerční sdělení“ (s partnerem). */
function tnv_pr_badge( $post ) {
	if ( ! tnv_is_pr( $post ) ) {
		return '';
	}
	$partner = trim( (string) get_post_meta( $post->ID, 'tnv_partner', true ) );
	return '<span class="prbadge">Komerční sdělení' . ( $partner ? ' · ' . esc_html( $partner ) : '' ) . '</span>';
}

/** Karta článku pro výpis. */
function tnv_article_card( $post ) {
	$img = get_the_post_thumbnail_url( $post, 'tnv-card' );
	return '<a class="item acard" href="' . esc_url( get_permalink( $post ) ) . '"><span class="img">' . tnv_img_tag( $img, get_the_title( $post ) ) . '</span>'
		. '<span class="small muted">' . esc_html( get_the_date( 'j. n. Y', $post ) ) . '</span>' . tnv_pr_badge( $post )
		. '<b>' . esc_html( get_the_title( $post ) ) . '</b><span class="muted small">' . esc_html( wp_trim_words( get_the_excerpt( $post ), 24, '…' ) ) . '</span></a>';
}

// U PR článků mají odkazy na jiné weby rel="sponsored" (požadavek Googlu na placené odkazy).
add_filter( 'the_content', function ( $html ) {
	if ( ! is_singular( 'clanek' ) || ! tnv_is_pr( get_the_ID() ) ) {
		return $html;
	}
	$home = wp_parse_url( home_url(), PHP_URL_HOST );
	return preg_replace_callback( '~<a\s[^>]*href=["\'](https?://[^"\']+)["\'][^>]*>~i', function ( $m ) use ( $home ) {
		$host = wp_parse_url( $m[1], PHP_URL_HOST );
		if ( ! $host || preg_replace( '~^www\.~', '', $host ) === preg_replace( '~^www\.~', '', (string) $home ) ) {
			return $m[0];
		}
		$tag = preg_replace( '~\srel=["\'][^"\']*["\']~i', '', $m[0] );
		return preg_replace( '~^<a~i', '<a rel="sponsored noopener"', $tag );
	}, $html );
}, 20 );

// Box v editoru článku
add_action( 'add_meta_boxes_clanek', function () {
	add_meta_box( 'tnv_pr', 'Komerční sdělení', function ( $post ) {
		wp_nonce_field( 'tnv_pr', 'tnv_pr_nonce' );
		echo '<p><label><input type="checkbox" name="tnv_pr" value="1"' . checked( tnv_is_pr( $post ), true, false ) . '> Placený (PR) článek</label></p>';
		echo '<p><label>Partner (nepovinné)<br><input type="text" name="tnv_partner" class="widefat" value="' . esc_attr( get_post_meta( $post->ID, 'tnv_partner', true ) ) . '"></label></p>';
		echo '<p class="description">Článek dostane štítek „Komerční sdělení“ a odkazy na jiné weby se označí jako placené.</p>';
	}, null, 'side', 'high' );
} );
add_action( 'save_post_clanek', function ( $id ) {
	if ( ! isset( $_POST['tnv_pr_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tnv_pr_nonce'] ), 'tnv_pr' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	update_post_meta( $id, 'tnv_pr', ! empty( $_POST['tnv_pr'] ) );
	update_post_meta( $id, 'tnv_partner', sanitize_text_field( wp_unslash( $_POST['tnv_partner'] ?? '' ) ) );
} );

// Nový typ obsahu potřebuje jednou obnovit adresy (/magazin/).
add_action( 'init', function () {
	if ( get_option( 'tnv_magazin_rw' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'tnv_magazin_rw', '1', false );
	}
}, 99 );
