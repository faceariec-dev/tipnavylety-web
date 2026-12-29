<?php
// Vypíše konfiguraci pro curl (-K) s FTP přihlášením z proměnných prostředí.
// Hodnota je v uvozovkách s ošetřenými znaky, takže heslo může obsahovat cokoli.
$q = fn( $v ) => '"' . strtr( (string) $v, array( '\\' => '\\\\', '"' => '\\"', "\n" => '\\n', "\r" => '\\r', "\t" => '\\t' ) ) . '"';
echo 'user = ', $q( getenv( 'FTP_USER' ) . ':' . getenv( 'FTP_PASSWORD' ) ), "\n";
