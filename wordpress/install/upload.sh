#!/usr/bin/env bash
# Nahraje složku na FTP přes FTPS (lftp mirror, 6 souborů najednou). Při přerušení to zkusí znovu
# a nahraje jen to, co na serveru chybí nebo má jinou velikost.
# Použití: upload.sh <místní složka> <složka na serveru>   Proměnné: FTP_SERVER, FTP_USER, FTP_PASSWORD, [FTP_VERIFY=no jen pro test]
set -uo pipefail
SRC="${1%/}/"; DST="$2"
L=$(mktemp); trap 'rm -f "$L"' EXIT; chmod 600 "$L"
{
  echo "set ftp:ssl-force true"
  echo "set ftp:ssl-protect-data true"
  echo "set ssl:verify-certificate ${FTP_VERIFY:-yes}"
  echo "set net:max-retries 3"
  echo "set net:reconnect-interval-base 10"
  echo "set net:timeout 60"
  echo "set cmd:fail-exit true"
  echo "open ftp://$FTP_SERVER"
  php "$(dirname "$0")/ftp-config.php" lftp | grep '^user '
  echo "mirror --reverse --ignore-time --parallel=6 --no-perms --verbose=1 $SRC $DST"
} > "$L"
for pokus in 1 2 3 4 5 6; do
  echo "Nahrávání, pokus $pokus"
  if lftp -f "$L"; then echo "Nahráno."; exit 0; fi
  sleep 20
done
echo "::error::Nahrávání se ani po 6 pokusech nedokončilo. Spusťte akci znovu, naváže."; exit 1
