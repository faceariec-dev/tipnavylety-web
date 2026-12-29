#!/usr/bin/env bash
# Vloží blok „TNV cache“ (wordpress/htaccess-cache.conf) na začátek .htaccess na serveru.
# Zbytek souboru nechá být (pravidla WordPressu a cache pluginů). Předchozí verzi uloží jako .htaccess.tnv-zaloha.
# Použití: htaccess-cache.sh <složka WordPressu na FTP>   Proměnné: FTP_SERVER, FTP_USER, FTP_PASSWORD
set -euo pipefail
DIR="${1%/}/"; HERE="$(cd "$(dirname "$0")" && pwd)"; BLOK="$HERE/../htaccess-cache.conf"
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT; chmod 700 "$T"
login() {
  echo "set ftp:ssl-force true"; echo "set ftp:ssl-protect-data true"; echo "set net:max-retries 3"; echo "set cmd:fail-exit true"
  echo "open ftp://$FTP_SERVER"; php "$HERE/ftp-config.php" lftp | grep '^user '
}
{ login; echo "get ${DIR}.htaccess -o $T/stary"; } > "$T/l1"
lftp -f "$T/l1"
python3 - "$T/stary" "$BLOK" "$T/novy" <<'PY'
import re, sys
s = open(sys.argv[1], encoding='utf-8', errors='surrogateescape').read()
b = open(sys.argv[2], encoding='utf-8').read().strip() + "\n\n"
s = re.sub(r'# BEGIN TNV cache.*?# END TNV cache\n*', '', s, flags=re.S)
assert '# BEGIN WordPress' in s, 'Na serveru chybí pravidla WordPressu, nic neměním.'
open(sys.argv[3], 'w', encoding='utf-8', errors='surrogateescape').write(b + s)
PY
if cmp -s "$T/stary" "$T/novy"; then echo "Blok cache už v .htaccess je, beze změny."; exit 0; fi
{ login; echo "put $T/stary -o ${DIR}.htaccess.tnv-zaloha"; echo "put $T/novy -o ${DIR}.htaccess"; } > "$T/l2"
lftp -f "$T/l2"
echo "Blok cache vložen do .htaccess."
