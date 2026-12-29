<?php
/**
 * Tipnavylety – funkce šablony.
 */
defined( 'ABSPATH' ) || exit;

// Verze souborů podle času nahrání, aby prohlížeč po každé úpravě šablony stáhl nové styly a skripty.
define( 'TNV_VER', '1.0.0.' . max( (int) @filemtime( __DIR__ . '/assets/style.css' ), (int) @filemtime( __DIR__ . '/assets/wp.css' ), (int) @filemtime( __DIR__ . '/assets/app.js' ) ) );
define( 'TNV_DIR', __DIR__ );

require TNV_DIR . '/inc/setup.php';
require TNV_DIR . '/inc/meta.php';
require TNV_DIR . '/inc/helpers.php';
require TNV_DIR . '/inc/customizer.php';
require TNV_DIR . '/inc/redirects.php';
require TNV_DIR . '/inc/contact.php';
