#!/usr/bin/env bash
# Dokončí instalaci WordPressu na nové adrese a spustí import. Použití: finish.sh https://www.tipnavylety.cz
# Proměnné: DB_PASSWORD (z něj se odvodí klíč), ADMIN_USER, ADMIN_PASSWORD, ADMIN_EMAIL,
#           WAIT_MINUTES (jak dlouho čekat na přepnutí domény), FOTKY (1 = stáhnout i fotky),
#           MAX_ITEMS (jen pro test: zastavit stahování fotek po tolika místech), DEADLINE (unix čas, kdy skončit)
set -euo pipefail
B="${1%/}"
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT; umask 077
php -r 'echo "X-TNV-Key: ", hash_hmac("sha256", "tnv-setup", (string) getenv("DB_PASSWORD")), "\n";' > "$T/h"
printf %s "$ADMIN_PASSWORD" > "$T/p"
C=(curl -sS --max-time 180 -H "@$T/h" -A "Tipnavylety-instalace")

echo "1) Čekám, až $B povede na nový hosting (nejdéle ${WAIT_MINUTES:-120} min)…"
end=$(( $(date +%s) + ${WAIT_MINUTES:-120} * 60 ))
until [ "$(curl -s --max-time 20 "$B/tnv-ready.txt?$(date +%s)" | head -c 14)" = "tipnavylety-wp" ]; do
  [ "$(date +%s)" -lt "$end" ] || { echo "::error::$B pořád nevede na nový hosting (nebo nefunguje HTTPS). Zkontrolujte přepnutí domény a spusťte akci znovu."; exit 1; }
  sleep 60
done
echo "   Doména vede na nový hosting."

echo "2) Instalace WordPressu"
page=$("${C[@]}" "$B/wp-admin/install.php?step=1&language=cs_CZ" || true)
if grep -q 'name="weblog_title"' <<<"$page"; then
  out=$("${C[@]}" -o "$T/install.html" -w '%{http_code}' "$B/wp-admin/install.php?step=2" \
    --data-urlencode "weblog_title=Tipnavylety.cz" --data-urlencode "user_name=$ADMIN_USER" \
    --data-urlencode "admin_password@$T/p" --data-urlencode "admin_password2@$T/p" --data-urlencode "pw_weak=on" \
    --data-urlencode "admin_email=$ADMIN_EMAIL" --data-urlencode "blog_public=1" --data-urlencode "language=cs_CZ" --data-urlencode "Submit=Instalovat")
  grep -q 'wp-login.php' "$T/install.html" || { echo "::error::Instalace se nepovedla (HTTP $out)."; sed -e 's/<[^>]*>//g' "$T/install.html" | grep -v '^\s*$' | head -20; exit 1; }
  echo "   Nainstalováno, správce: $ADMIN_USER"
else
  echo "   WordPress už nainstalovaný je, pokračuji."
fi

call() { # krok [fotky] → JSON v $T/r.json; zkusí to několikrát
  local n=0
  until "${C[@]}" -o "$T/r.json" -X POST "$B/?tnv_bootstrap=$1${2:+&fotky=1}" && python3 -c 'import json,sys; d=json.load(open(sys.argv[1])); sys.exit(0 if d.get("success") else 1)' "$T/r.json" 2>/dev/null; do
    n=$((n+1)); [ $n -lt 6 ] || { echo "::error::Krok $1 selhal:"; head -c 600 "$T/r.json"; echo; exit 1; }
    sleep 15
  done
}
j() { python3 -c 'import json,sys; d=json.load(open(sys.argv[1]))["data"]; print(eval(sys.argv[2]))' "$T/r.json" "$1"; }

echo "3) Aktivace šablony a pluginů, zapnutí indexování"
call activate; echo "   $(j 'd["theme"]'), pluginy: $(j '", ".join(d["plugins"])')"
call prepare; echo "   Kraje, kategorie a stránky připravené."

echo "4) Import výletů a ubytování (fotky zatím z úložiště Webnode)"
while :; do call import; [ "$(j 'd["done"]')" = True ] && break; echo "   $(j 'd["next"]') z $(j 'd["total"]')"; done
echo "   Hotovo: web je naplněný."

if [ "${FOTKY:-1}" = 1 ]; then
  echo "5) Stahování fotek do WordPressu (může trvat několik hodin)"
  call prepare 1
  while :; do
    call import 1; [ "$(j 'd["done"]')" = True ] && break
    i=$(j 'd["next"]'); echo "   $i z $(j 'd["total"]')"
    if [ -n "${MAX_ITEMS:-}" ] && [ "$i" -ge "$MAX_ITEMS" ]; then echo "   (test: zastaveno po $MAX_ITEMS místech)"; exit 0; fi
    if [ -n "${DEADLINE:-}" ] && [ "$(date +%s)" -ge "$DEADLINE" ]; then echo "::warning::Časový limit akce: fotky jsou stažené u $i míst. Spusťte akci znovu, naváže."; exit 3; fi
  done
  echo "   Všechny fotky stažené."
fi
echo "DOKONČENO"
