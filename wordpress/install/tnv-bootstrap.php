<?php
/**
 * Plugin Name: Tipnavylety – dokončení instalace
 * Description: Dočasný pomocník, přes který akce z GitHubu po přepnutí domény aktivuje šablonu a pluginy a spustí import. Funguje jen s tajným klíčem z wp-config.php. Po dokončení ho akce sama smaže.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( empty( $_GET['tnv_bootstrap'] ) || ! defined( 'TNV_SETUP_KEY' )
		|| ! hash_equals( TNV_SETUP_KEY, (string) ( $_SERVER['HTTP_X_TNV_KEY'] ?? '' ) ) ) {
		return;
	}
	nocache_headers();
	@set_time_limit( 120 ); // phpcs:ignore
	$step = sanitize_key( wp_unslash( $_GET['tnv_bootstrap'] ) );

	if ( 'activate' === $step ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		if ( 'tipnavylety' !== get_stylesheet() ) {
			if ( ! wp_get_theme( 'tipnavylety' )->exists() ) {
				wp_send_json_error( 'Šablona tipnavylety na serveru chybí.' );
			}
			switch_theme( 'tipnavylety' );
		}
		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( 0 === strpos( $file, 'tipnavylety-' ) && ! is_plugin_active( $file ) ) {
				$r = activate_plugin( $file );
				if ( is_wp_error( $r ) ) {
					wp_send_json_error( $file . ': ' . $r->get_error_message() );
				}
			}
		}
		update_option( 'blog_public', 1 ); // vyhledávače smí web indexovat
		update_option( 'permalink_structure', '/%postname%/' );
		// konečná adresa webu (instalace mohla proběhnout přes IP adresu ještě před přepnutím domény)
		$home = esc_url_raw( wp_unslash( $_POST['adresa'] ?? '' ) );
		if ( $home && preg_match( '~^https?://[^/]+$~', $home ) ) {
			update_option( 'home', $home );
			update_option( 'siteurl', $home );
		}
		// heslo správce: přichází jen jeho otisk (bcrypt), samotné heslo po síti nejde
		$login = sanitize_user( wp_unslash( $_POST['spravce'] ?? '' ) );
		$hash  = (string) wp_unslash( $_POST['otisk'] ?? '' );
		if ( $login && preg_match( '~^\$2y\$\d\d\$[./A-Za-z0-9]{53}$~', $hash ) ) {
			$u = get_user_by( 'login', $login );
			if ( ! $u ) {
				wp_send_json_error( 'Správce ' . $login . ' neexistuje.' );
			}
			global $wpdb;
			$wpdb->update( $wpdb->users, array( 'user_pass' => $hash, 'user_activation_key' => '' ), array( 'ID' => $u->ID ) );
			clean_user_cache( $u );
			WP_Session_Tokens::get_instance( $u->ID )->destroy_all();
		}
		wp_send_json_success( array( 'theme' => get_stylesheet(), 'plugins' => get_option( 'active_plugins' ) ) );
	}

	if ( ! function_exists( 'tnvi_setup' ) ) {
		wp_send_json_error( 'Importní plugin není aktivní.' );
	}
	$fotky = ! empty( $_GET['fotky'] );

	if ( 'prepare' === $step ) {
		tnvi_setup( $fotky );
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		flush_rewrite_rules( true ); // zapíše i .htaccess pro hezké adresy
		wp_send_json_success( array( 'blog_public' => get_option( 'blog_public' ), 'theme' => get_stylesheet() ) );
	}

	if ( 'import' === $step ) {
		$opt = 'tnvb_state_' . ( $fotky ? 'fotky' : 'data' );
		$r   = tnvi_run( get_option( $opt, array() ), $fotky, 20 );
		update_option( $opt, $r['state'], false );
		if ( $r['done'] ) {
			flush_rewrite_rules();
		}
		wp_send_json_success( $r );
	}

	wp_send_json_error( 'Neznámý krok.' );
}, 999 );
