#!/usr/bin/env bash
# Ověří plugin Návštěvnost skutečným prohlížečem. Použití: statistiky.sh http://adresa /cesta/k/wp
# Pozor: na konci naplní statistiku ukázkovými čísly kvůli snímkům, jen pro zkušební web.
B="$1"; WP="$2"; cd "$(dirname "$0")" || exit 1
FAIL=0
q() { (cd "$WP" && wp db query "$1" --skip-column-names --batch 2>/dev/null | tr '\t' ' '); }
je() { # popis, očekávaná hodnota, skutečná hodnota
  if [ "$2" = "$3" ]; then echo "OK   statistika: $1"; else echo "CHYBA statistika: $1 (čekáno „$2“, je „$3“)"; FAIL=1; fi | tee -a /tmp/check.txt
  [ "$2" = "$3" ] || FAIL=1
}
D="$(cd "$WP" && wp db prefix)tvs_dny"; L="$(cd "$WP" && wp db prefix)tvs_lide"
CELKEM="SELECT uzivatele, navstevy, zobrazeni FROM $D WHERE druh='celkem'"
HESLO="$(openssl rand -hex 12)"; (cd "$WP" && wp user update test --user_pass="$HESLO" --skip-email >/dev/null)
export HESLO

node statistiky.js "$B" lide || FAIL=1
je "dva lidé, dvě návštěvy, čtyři zobrazení (bez robota a správce)" "2 2 4" "$(q "$CELKEM")"
je "zdroj Google" "1" "$(q "SELECT navstevy FROM $D WHERE druh='zdroj' AND nazev='Google' AND titulek='Vyhledávače'")"
je "zdroj Facebook" "1" "$(q "SELECT navstevy FROM $D WHERE druh='zdroj' AND nazev='Facebook'")"
je "mobil a počítač" "1 1" "$(q "SELECT navstevy FROM $D WHERE druh='zarizeni' ORDER BY nazev" | xargs)"
je "hledání se počítá zvlášť a bez hledaných slov" "/?s= Výsledky hledání" "$(q "SELECT nazev, titulek FROM $D WHERE druh='stranka' AND nazev LIKE '%s=%'")"
je "stránka 404 se nepočítá" "0" "$(q "SELECT COUNT(*) FROM $D WHERE nazev LIKE '%neexistuje%'")"
je "neplatný podpis se odmítne" "400" "$(curl -s -o /dev/null -w '%{http_code}' -d 'd=x&p=y' "$B/?rest_route=/tipnavylety/v1/z")"

q "UPDATE $L SET naposledy = naposledy - 1860"
node statistiky.js "$B" navrat || FAIL=1
je "návrat po 31 minutách je nová návštěva, ne nový člověk" "2 3 5" "$(q "$CELKEM")"

q "UPDATE $L SET den = den - INTERVAL 1 DAY"
(cd "$WP" && wp eval 'update_option( "tvs_sul", array( "2000-01-01", "x" ) );')
node statistiky.js "$B" navrat || FAIL=1
je "včerejší otisky se smazaly" "0" "$(q "SELECT COUNT(*) FROM $L WHERE den < (SELECT MAX(den) FROM $D)")"

(cd "$WP" && wp eval-file "$OLDPWD/statistiky-ukazka.php") || FAIL=1
node statistiky.js "$B" snimky || FAIL=1

(cd "$WP" && wp plugin uninstall tipnavylety-statistiky --deactivate >/dev/null)
je "smazání pluginu uklidí tabulky" "" "$(q "SHOW TABLES LIKE '%tvs%'")"
exit $FAIL
