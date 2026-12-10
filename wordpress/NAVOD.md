# Nový web Tipnavylety na WordPressu – postup spuštění

Starý web na Webnode běží dál, dokud vše nezkontrolujete. Nový web vyzkoušíte na adrese **novy.tipnavylety.cz**.

## 1. Forpsi: hosting a testovací subdoména
1. V administraci Forpsi objednejte **webhosting pro doménu tipnavylety.cz**. Nastavení domény (DNS) neměňte, ta zůstane na Webnode.
2. V administraci hostingu založte **subdoménu `novy`** (vznikne novy.tipnavylety.cz).
3. Na subdoménu nainstalujte **WordPress** přes instalátor aplikací ve Forpsi, jazyk čeština. Zapamatujte si přihlášení do WordPressu.

## 2. GitHub: propojení s Forpsi (jednou)
V repozitáři **tipnavylety-web → Settings → Secrets and variables → Actions → New repository secret** přidejte:

| Název | Hodnota |
|---|---|
| `FORPSI_FTP_SERVER` | adresa FTP serveru (Forpsi, záložka FTP) |
| `FORPSI_FTP_USER` | FTP login |
| `FORPSI_FTP_PASSWORD` | FTP heslo |
| `FORPSI_WP_DIR` | složka WordPressu na FTP, pro subdoménu obvykle `/subdoms/novy/` (cesta, ve které vidíte `wp-content`) |

Pak **Actions → Nasazení šablony na Forpsi → Run workflow**. Od té chvíle GitHub nahraje šablonu na Forpsi sám po každé změně.

## 3. WordPress: aktivace a import
1. **Vzhled → Šablony** → aktivovat **Tipnavylety**.
2. **Pluginy** → aktivovat **Tipnavylety – import obsahu**.
3. **Nástroje → Import Tipnavylety → Spustit import.** Nahraje 468 výletů, 11 ubytování, kraje, kategorie, stránky a stáhne fotky ze starého webu. Trvá 1–2 hodiny, okno nechte otevřené. Když se přeruší, spusťte znovu, naváže. **Udělejte to dřív, než zrušíte Webnode**, jinak se fotky nestáhnou.
4. **Vzhled → Přizpůsobit → Provozovatel webu**: doplňte jméno, IČO, adresu, e-mail (zobrazí se v patičce a právních textech).

## 4. Přepnutí domény (až bude vše v pořádku)
Napište mi, připravím přesun z novy.tipnavylety.cz na tipnavylety.cz a přesměrování www na nový hosting. Staré adresy z Webnode se samy přesměrují na nové stránky (516 adres) a smazané Extra zprávy hlásí vyhledávačům, že už neexistují.
