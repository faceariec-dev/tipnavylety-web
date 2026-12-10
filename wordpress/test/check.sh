#!/usr/bin/env bash
# Ověří stavové kódy stránek nové WordPress verze. Použití: check.sh http://adresa
B="$1"; FAIL=0; OUT=/tmp/check.txt; : > "$OUT"
chk() { # cesta, očekávaný kód, [očekávaný cíl přesměrování]
  read -r code loc < <(curl -s -o /tmp/body -w '%{http_code} %{redirect_url}' "$B$1")
  ok=1; [ "$code" = "$2" ] || ok=0
  if [ -n "$3" ] && [ "${loc#$B}" != "$3" ]; then ok=0; fi
  if [ "$2" = "200" ] && grep -q "Fatal error\|Warning:" /tmp/body; then ok=0; fi
  if [ $ok = 1 ]; then echo "OK   $code $1 ${loc#$B}" | tee -a "$OUT"; else echo "CHYBA $code (čekáno $2 $3) $1 ${loc#$B}" | tee -a "$OUT"; FAIL=1; fi
}
chk / 200
chk /kam-na-vylet/ 200
chk /kam-na-vylet/praha/ 200
chk /kam-na-vylet/praha/aquacentrum-sutka-aquapark/ 200
chk /kam-na-vylet/stredni-cechy/hrad-karlstejn-narodni-kulturni-pamatka-nkp/ 200
chk /kategorie/hrady/ 200
chk /co-delat/ 200
chk /co-delat/mesta-a-obce/ 200
chk /ubytovani/ 200
chk /dovolena/ 200
chk /mapa/ 200
chk /kontakt/ 200
chk /cookies/ 200
chk /ochrana-osobnich-udaju/ 200
chk /podminky-uziti/ 200
chk "/?s=hrad" 200
chk /wp-content/themes/tipnavylety/assets/style.css 200
chk /wp-content/themes/tipnavylety/assets/app.js 200
chk /products/aquacentrum-sutka-aquapark/ 301 /kam-na-vylet/praha/aquacentrum-sutka-aquapark/
chk /products/botanicka-zahrada-hl-m-prahy-troja-fata-morgana-/ 301 /kam-na-vylet/praha/botanicka-zahrada-hl-m-prahy-troja-fata-morgana/
chk /news/mesto-telc-jizni-morava/ 301 /kam-na-vylet/jizni-morava/mesto-telc-jizni-morava/
chk /news/prvni-mlade-vombata-v-cesku-seznamte-se-s-mersey/ 410
chk /extra-zpravy/ 410
chk /tahle-stranka-neexistuje/ 404
# všechny přesměrování z CSV: cíl musí existovat
T=0; BAD=0
while IFS=, read -r src tgt; do
  [ "$src" = source ] && continue; [ "$tgt" = 410 ] && continue
  T=$((T+1)); c=$(curl -s -o /dev/null -w '%{http_code}' "$B$tgt")
  [ "$c" = 200 ] || { BAD=$((BAD+1)); echo "CHYBA cíl $c $tgt (z $src)" | tee -a "$OUT"; }
done < "$(dirname "$0")/../themes/tipnavylety/inc/redirects.csv"
echo "Cíle přesměrování: $((T-BAD)) z $T funguje" | tee -a "$OUT"
[ $BAD = 0 ] || FAIL=1
exit $FAIL
