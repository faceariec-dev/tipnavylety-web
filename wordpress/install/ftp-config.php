<?php
// Vypíše přihlášení k FTP z proměnných prostředí FTP_USER a FTP_PASSWORD:
//   bez parametru: konfigurace pro curl (-K), s parametrem „lftp“: příkaz „user“ pro lftp.
// Hodnoty jsou v uvozovkách s ošetřenými znaky, takže heslo může obsahovat cokoli.
$u = (string) getenv( 'FTP_USER' );
$p = (string) getenv( 'FTP_PASSWORD' );
if ( 'lftp' === ( $argv[1] ?? '' ) ) {
	$q = fn( $v ) => '"' . strtr( $v, array( '\\' => '\\\\', '"' => '\\"' ) ) . '"';
	echo 'set ftp:ssl-allow true', "\n", 'user ', $q( $u ), ' ', $q( $p ), "\n";
	exit;
}
$q = fn( $v ) => '"' . strtr( $v, array( '\\' => '\\\\', '"' => '\\"', "\n" => '\\n', "\r" => '\\r', "\t" => '\\t' ) ) . '"';
echo 'user = ', $q( $u . ':' . $p ), "\n";
