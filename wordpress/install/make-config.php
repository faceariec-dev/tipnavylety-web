<?php
/**
 * Vytvoří wp-config.php z wp-config-sample.php.
 * Údaje k databázi bere z proměnných prostředí DB_SERVER, DB_NAME, DB_USER, DB_PASSWORD
 * a vygeneruje nové bezpečnostní klíče. Nic nevypisuje, aby se hesla nedostala do logu.
 * Použití: php make-config.php <složka WordPressu>
 */
$dir = rtrim( $argv[1] ?? '', '/' );
if ( '' === $dir || ! is_file( "$dir/wp-config-sample.php" ) ) {
	fwrite( STDERR, "Chybí wp-config-sample.php\n" );
	exit( 1 );
}
if ( file_exists( "$dir/wp-config.php" ) ) {
	fwrite( STDERR, "wp-config.php už existuje, nepřepisuji ho.\n" );
	exit( 1 );
}
$values = array(
	'DB_NAME'     => getenv( 'DB_NAME' ),
	'DB_USER'     => getenv( 'DB_USER' ),
	'DB_PASSWORD' => getenv( 'DB_PASSWORD' ),
	'DB_HOST'     => getenv( 'DB_SERVER' ),
	'DB_CHARSET'  => 'utf8mb4',
);
foreach ( $values as $k => $v ) {
	if ( false === $v || '' === $v ) {
		fwrite( STDERR, "Chybí hodnota pro $k\n" );
		exit( 1 );
	}
}
foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ) as $k ) {
	$values[ $k ] = bin2hex( random_bytes( 32 ) );
}
$s = file_get_contents( "$dir/wp-config-sample.php" );
foreach ( $values as $k => $v ) {
	// var_export dá hodnotu do uvozovek a ošetří apostrofy i zpětná lomítka v hesle
	$s = preg_replace_callback(
		"/define\\(\\s*'" . $k . "'\\s*,\\s*'[^']*'\\s*\\);/",
		fn() => "define( '$k', " . var_export( (string) $v, true ) . ' );',
		$s,
		1,
		$n
	);
	if ( 1 !== $n ) {
		fwrite( STDERR, "V wp-config-sample.php chybí $k\n" );
		exit( 1 );
	}
}
// úpravy kódu šablony a pluginů v administraci vypnuté (bezpečnější, změny jdou přes GitHub)
$s = preg_replace_callback( "/define\\(\\s*'WP_DEBUG'\\s*,\\s*false\\s*\\);/", fn( $m ) => $m[0] . "\ndefine( 'DISALLOW_FILE_EDIT', true );", $s, 1 );
file_put_contents( "$dir/wp-config.php", $s );
chmod( "$dir/wp-config.php", 0600 );
echo "wp-config.php vytvořen.\n";
