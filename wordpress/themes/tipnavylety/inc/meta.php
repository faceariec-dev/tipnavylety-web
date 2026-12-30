<?php
/**
 * Údaje o místě (adresa, kontakty, mapa, videa, galerie) – pole u výletů a ubytování.
 */
defined( 'ABSPATH' ) || exit;

/** Pole: klíč => [popisek, typ, nápověda] */
function tnv_fields() {
	return array(
		'tnv_adresa'  => array( 'Adresa', 'text', '' ),
		'tnv_telefon' => array( 'Telefon', 'text', '' ),
		'tnv_email'   => array( 'E-mail', 'text', '' ),
		'tnv_web'     => array( 'Oficiální web', 'url', 'Hlavní stránka místa.' ),
		'tnv_web_info' => array( 'Stránka s otevírací dobou a ceníkem', 'url', 'Kam vede tlačítko „Aktuální ceník a otevírací doba“. Prázdné = hlavní web.' ),
		'tnv_lat'     => array( 'Zeměpisná šířka (lat)', 'text', 'Např. 49.9672. Najdete v Mapy.cz → Sdílet → souřadnice.' ),
		'tnv_lng'     => array( 'Zeměpisná délka (lng)', 'text', 'Např. 14.1883.' ),
		'tnv_sezona'  => array( 'Sezóna', 'text', 'Např. „duben až říjen“. Nechte prázdné, pokud nevíte.' ),
		'tnv_videa'   => array( 'Videa z YouTube', 'text', 'Kódy videí oddělené čárkou (část adresy za watch?v=).' ),
		'tnv_flags'   => array( 'Vhodné pro', 'flags', '' ),
		'tnv_zavreno' => array( 'Místo je trvale zavřené', 'checkbox', 'Zmizí z výpisů, mapy, úvodu i z Googlu; stránka zůstane jako archiv se štítkem.' ),
		'tnv_zavreno_od' => array( 'Zavřeno od roku', 'text', 'Např. 2020. Zobrazí se ve štítku „Ukončeno 2020“.' ),
		'tnv_galerie' => array( 'Galerie fotek', 'gallery', 'Fotky v pořadí, ve kterém se zobrazí. První je hlavní, pokud není nastaven Náhledový obrázek.' ),
	);
}

function tnv_flag_labels() {
	return array( 'deti' => 'S dětmi', 'pocasi' => 'Za každého počasí', 'zdarma' => 'Vstup zdarma' );
}

add_action( 'init', function () {
	foreach ( array( 'vylet', 'ubytovani' ) as $pt ) {
		foreach ( tnv_fields() as $key => $f ) {
			register_post_meta( $pt, $key, array(
				'type'          => 'checkbox' === $f[1] ? 'boolean' : 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => fn() => current_user_can( 'edit_posts' ),
			) );
		}
		register_post_meta( $pt, 'tnv_old_url', array( 'type' => 'string', 'single' => true ) );
	}
} );

add_action( 'add_meta_boxes', function () {
	foreach ( array( 'vylet', 'ubytovani' ) as $pt ) {
		add_meta_box( 'tnv_misto', 'Údaje o místě', 'tnv_metabox', $pt, 'normal', 'high' );
	}
} );

function tnv_metabox( $post ) {
	wp_nonce_field( 'tnv_save_meta', 'tnv_meta_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( tnv_fields() as $key => $f ) {
		list( $label, $type, $help ) = $f;
		$val = get_post_meta( $post->ID, $key, true );
		if ( 'vylet' !== $post->post_type && in_array( $key, array( 'tnv_sezona', 'tnv_flags' ), true ) ) {
			continue;
		}
		echo '<tr><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'checkbox' === $type ) {
			echo '<input type="checkbox" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="1"' . checked( (bool) $val, true, false ) . '>';
		} elseif ( 'flags' === $type ) {
			$on = array_filter( explode( ' ', (string) $val ) );
			foreach ( tnv_flag_labels() as $k => $l ) {
				echo '<label style="margin-right:16px"><input type="checkbox" name="tnv_flags[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $on, true ), true, false ) . '> ' . esc_html( $l ) . '</label>';
			}
		} elseif ( 'gallery' === $type ) {
			echo '<input type="hidden" id="tnv_galerie" name="tnv_galerie" value="' . esc_attr( $val ) . '">';
			echo '<div id="tnv_galerie_nahled" style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px">';
			foreach ( array_filter( array_map( 'intval', explode( ',', (string) $val ) ) ) as $id ) {
				echo wp_get_attachment_image( $id, array( 80, 80 ), false, array( 'style' => 'width:80px;height:80px;object-fit:cover' ) );
			}
			echo '</div><button type="button" class="button" id="tnv_galerie_btn">Vybrat fotky</button> <button type="button" class="button-link" id="tnv_galerie_clear">Vyprázdnit</button>';
		} else {
			echo '<input class="regular-text" type="' . ( 'url' === $type ? 'url' : 'text' ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '">';
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}
	$old = get_post_meta( $post->ID, 'tnv_old_url', true );
	if ( $old ) {
		echo '<tr><th scope="row">Původní adresa</th><td><a href="' . esc_url( $old ) . '" target="_blank" rel="noopener">' . esc_html( $old ) . '</a></td></tr>';
	}
	echo '</tbody></table>';
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_add_inline_script( 'media-editor', <<<'JS'
jQuery(function($){
  var frame;
  $('#tnv_galerie_btn').on('click',function(e){
    e.preventDefault();
    var ids=($('#tnv_galerie').val()||'').split(',').filter(Boolean);
    frame=wp.media({title:'Galerie fotek',multiple:'add',library:{type:'image'},button:{text:'Použít fotky'}});
    frame.on('open',function(){var sel=frame.state().get('selection');ids.forEach(function(id){var a=wp.media.attachment(id);a.fetch();sel.add(a);});});
    frame.on('select',function(){
      var sel=frame.state().get('selection').map(function(a){return a.toJSON();});
      $('#tnv_galerie').val(sel.map(function(a){return a.id;}).join(','));
      $('#tnv_galerie_nahled').html(sel.map(function(a){var u=(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url);return '<img src="'+u+'" style="width:80px;height:80px;object-fit:cover">';}).join(''));
    });
    frame.open();
  });
  $('#tnv_galerie_clear').on('click',function(){$('#tnv_galerie').val('');$('#tnv_galerie_nahled').empty();});
});
JS
	);
} );

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! in_array( $post->post_type, array( 'vylet', 'ubytovani' ), true ) ) {
		return;
	}
	if ( ! isset( $_POST['tnv_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tnv_meta_nonce'] ) ), 'tnv_save_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( tnv_fields() as $key => $f ) {
		$type = $f[1];
		if ( 'checkbox' === $type ) {
			update_post_meta( $post_id, $key, ! empty( $_POST[ $key ] ) );
		} elseif ( 'flags' === $type ) {
			if ( 'vylet' !== $post->post_type ) {
				continue;
			}
			$flags = isset( $_POST['tnv_flags'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['tnv_flags'] ) ) : array();
			update_post_meta( $post_id, $key, implode( ' ', array_intersect( $flags, array_keys( tnv_flag_labels() ) ) ) );
		} elseif ( isset( $_POST[ $key ] ) ) {
			$v = wp_unslash( $_POST[ $key ] );
			if ( 'url' === $type ) {
				$v = esc_url_raw( $v );
			} elseif ( 'gallery' === $type ) {
				$v = implode( ',', array_filter( array_map( 'absint', explode( ',', $v ) ) ) );
			} elseif ( in_array( $key, array( 'tnv_lat', 'tnv_lng' ), true ) ) {
				$v = preg_replace( '/[^0-9.\-]/', '', str_replace( ',', '.', $v ) );
			} elseif ( 'tnv_videa' === $key ) {
				$v = implode( ',', array_filter( array_map( 'tnv_youtube_id', explode( ',', $v ) ) ) );
			} else {
				$v = sanitize_text_field( $v );
			}
			update_post_meta( $post_id, $key, $v );
		}
	}
}, 10, 2 );

/** Z adresy nebo kódu videa vrátí kód YouTube videa. */
function tnv_youtube_id( $s ) {
	$s = trim( (string) $s );
	if ( preg_match( '~(?:v=|youtu\.be/|embed/)([\w-]{6,})~', $s, $m ) ) {
		return $m[1];
	}
	return preg_match( '~^[\w-]{6,}$~', $s ) ? $s : '';
}
