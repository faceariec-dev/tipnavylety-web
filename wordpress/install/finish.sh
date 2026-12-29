#!/usr/bin/env bash
# Dokončí instalaci WordPressu a spustí import. Použití: finish.sh https://www.tipnavylety.cz
# Když je zadaná IP (proměnná IP, nebo se zjistí z FTP serveru), připojí se rovnou na hosting
# ještě před přepnutím domény (curl --resolve). Heslo správce po síti nikdy nejde: WordPress se
# nainstaluje s jednorázovým náhodným heslem a pak se mu nastaví jen otisk (bcrypt) hesla ze Secrets.
# Proměnné: DB_PASSWORD (z něj se odvodí klíč), ADMIN_USER, ADMIN_PASSWORD, ADMIN_EMAIL, IP, FTP_SERVER,
#           WAIT_MINUTES, FOTKY (1 = stáhnout i fotky), MAX_ITEMS (jen test), DEADLINE (unix čas)
set -euo pipefail
ADRESA="${1%/}"
HOST=$(sed -E 's~^https?://([^/:]+).*~\1~' <<<"$ADRESA")
PORT=$(sed -nE 's~^https?://[^/:]+:([0-9]+).*~\1~p' <<<"$ADRESA")
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT; umask 077
php -r 'echo "X-TNV-Key: ", hash_hmac("sha256", "tnv-setup", (string) getenv("DB_PASSWORD")), "\n";' > "$T/h"
# WordPress porovnává heslo z přihlašovacího formuláře s přidanými zpětnými lomítky (addslashes), proto stejně i otisk
php -r 'echo password_hash(addslashes((string) getenv("ADMIN_PASSWORD")), PASSWORD_BCRYPT, ["cost" => 11]);' > "$T/otisk"
openssl rand -base64 24 | tr -d '\n' > "$T/p"   # jednorázové heslo jen pro instalaci, hned se přepíše
C=(curl -sS --max-time 180 -H "@$T/h" -A "Tipnavylety-instalace")

# Kam se připojit: přes IP hostingu (před přepnutím domény), nebo normálně přes doménu
if [ -z "${IP:-}" ] && [ -n "${FTP_SERVER:-}" ]; then
  IP=$(getent ahostsv4 "$FTP_SERVER" | awk 'NR==1{print $1}') || true
  [ -n "$IP" ] && echo "IP hostingu zjištěná z FTP serveru: $IP"
fi
marker() { [ "$(curl -s --max-time 20 "$@" | head -c 14)" = "tipnavylety-wp" ]; }
B=""
if [ -n "${IP:-}" ]; then
  for sch in http https; do
    p=${PORT:-$([ $sch = http ] && echo 80 || echo 443)}
    if marker -k --resolve "$HOST:$p:$IP" "$sch://$HOST${PORT:+:$PORT}/tnv-ready.txt?$(date +%s)"; then
      B="$sch://$HOST${PORT:+:$PORT}"; C+=(--resolve "$HOST:$p:$IP"); [ $sch = https ] && C+=(-k)
      echo "Připojeno přímo na hosting ($IP) přes $sch, doména se zatím přepínat nemusí."; break
    fi
  done
  [ -n "$B" ] || echo "::warning::Na IP $IP se nový web nenašel, zkouším adresu $ADRESA."
fi
if [ -z "$B" ]; then
  echo "Čekám, až $ADRESA povede na nový hosting (nejdéle ${WAIT_MINUTES:-120} min)…"
  end=$(( $(date +%s) + ${WAIT_MINUTES:-120} * 60 ))
  until marker "$ADRESA/tnv-ready.txt?$(date +%s)"; do
    [ "$(date +%s)" -lt "$end" ] || { echo "::error::Nový web se nepodařilo najít ani přes IP hostingu, ani přes $ADRESA. Zadejte IP adresu hostingu z administrace Forpsi do pole „IP“ a spusťte akci znovu."; exit 1; }
    sleep 60
  done
  B="$ADRESA"
fi

echo "1) Instalace WordPressu"
page=$("${C[@]}" "$B/wp-admin/install.php?step=1&language=cs_CZ" || true)
if grep -q 'name="weblog_title"' <<<"$page"; then
  code=$("${C[@]}" -o "$T/install.html" -w '%{http_code}' "$B/wp-admin/install.php?step=2" \
    --data-urlencode "weblog_title=Tipnavylety.cz" --data-urlencode "user_name=$ADMIN_USER" \
    --data-urlencode "admin_password@$T/p" --data-urlencode "admin_password2@$T/p" --data-urlencode "pw_weak=on" \
    --data-urlencode "admin_email=$ADMIN_EMAIL" --data-urlencode "blog_public=1" --data-urlencode "language=cs_CZ" --data-urlencode "Submit=Instalovat")
  grep -q 'wp-login.php' "$T/install.html" || { echo "::error::Instalace se nepovedla (HTTP $code)."; sed -e 's/<[^>]*>//g' "$T/install.html" | grep -v '^\s*$' | head -20; exit 1; }
  echo "   Nainstalováno."
else
  echo "   WordPress už nainstalovaný je, pokračuji."
fi

call() { # krok [fotky] [další data pro POST…] → JSON v $T/r.json; zkusí to několikrát
  local step=$1 f=${2:-}; shift; [ $# -gt 0 ] && shift; local n=0
  until "${C[@]}" -o "$T/r.json" -X POST "$B/?tnv_bootstrap=$step${f:+&fotky=1}" --data "x=1" "$@" && python3 -c 'import json,sys; d=json.load(open(sys.argv[1])); sys.exit(0 if d.get("success") else 1)' "$T/r.json" 2>/dev/null; do
    n=$((n+1)); [ $n -lt 6 ] || { echo "::error::Krok $step selhal:"; head -c 600 "$T/r.json"; echo; exit 1; }
    sleep 15
  done
}
j() { python3 -c 'import json,sys; d=json.load(open(sys.argv[1]))["data"]; print(eval(sys.argv[2]))' "$T/r.json" "$1"; }

echo "2) Šablona, pluginy, heslo správce, adresa $ADRESA, zapnuté indexování"
call activate "" --data-urlencode "adresa=$ADRESA" --data-urlencode "spravce=$ADMIN_USER" --data-urlencode "otisk@$T/otisk"
echo "   $(j 'd["theme"]'), pluginy: $(j '", ".join(d["plugins"])')"
call prepare; echo "   Kraje, kategorie a stránky připravené."

echo "3) Import výletů a ubytování (fotky zatím z úložiště Webnode)"
while :; do call import; [ "$(j 'd["done"]')" = True ] && break; echo "   $(j 'd["next"]') z $(j 'd["total"]')"; done
echo "   Hotovo: web je naplněný."

if [ "${FOTKY:-1}" = 1 ]; then
  echo "4) Stahování fotek do WordPressu (může trvat několik hodin)"
  call prepare 1
  while :; do
    call import 1; [ "$(j 'd["done"]')" = True ] && break
    i=$(j 'd["next"]'); echo "   $i z $(j 'd["total"]')"
    if [ -n "${MAX_ITEMS:-}" ] && [ "$i" -ge "$MAX_ITEMS" ]; then echo "   (test: zastaveno po $MAX_ITEMS místech)"; exit 0; fi
    if [ -n "${DEADLINE:-}" ] && [ "$(date +%s)" -ge "$DEADLINE" ]; then echo "::warning::Časový limit akce: fotky jsou stažené u $i míst. Pokračuje se v dalším běhu."; exit 3; fi
  done
  echo "   Všechny fotky stažené."
fi
echo "DOKONČENO"
