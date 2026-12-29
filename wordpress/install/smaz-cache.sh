#!/usr/bin/env bash
# Po nahrání šablony smaže stránky uložené pluginem WP Super Cache, aby návštěvníci hned viděli změny.
# Maže jen složku wp-content/cache/supercache/ (plugin si ji sám znovu vytvoří). Proměnné: FTP_SERVER, FTP_USER, FTP_PASSWORD
set -uo pipefail
DIR="${1%/}/"; HERE="$(cd "$(dirname "$0")" && pwd)"
L=$(mktemp); trap 'rm -f "$L"' EXIT; chmod 600 "$L"
{ echo "set ftp:ssl-force true"; echo "set ftp:ssl-protect-data true"; echo "set net:max-retries 3"
  echo "open ftp://$FTP_SERVER"; php "$HERE/ftp-config.php" lftp | grep '^user '
  echo "rm -r -f ${DIR}wp-content/cache/supercache/"; } > "$L"
lftp -f "$L" && echo "Cache WP Super Cache smazána." || echo "Cache nebyla smazána (možná zatím neexistuje)."
