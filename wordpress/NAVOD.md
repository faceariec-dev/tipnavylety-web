# Nový web Tipnavylety na WordPressu – postup spuštění

Starý web na Webnode běží dál, dokud vše nezkontrolujete. Nový web vyzkoušíte na adrese **novy.tipnavylety.cz**.

## 1. Forpsi: hosting, subdoména a databáze
1. V administraci Forpsi objednejte **webhosting pro doménu tipnavylety.cz**. Nastavení domény (DNS) neměňte, ta zůstane na Webnode.
2. V administraci hostingu založte **subdoménu `novy`** (vznikne novy.tipnavylety.cz).
3. V administraci hostingu založte **databázi MySQL**. Poznamenejte si její název, uživatele, heslo a adresu databázového serveru. Zadáte je do GitHubu v kroku 2.

Instalátor aplikací ve Forpsi nepotřebujete, WordPress tam nahraje GitHub.

## 2. GitHub: propojení s Forpsi a nahrání WordPressu
V repozitáři **tipnavylety-web → Settings → Secrets and variables → Actions → New repository secret** přidejte:

| Název | Hodnota |
|---|---|
| `FORPSI_FTP_SERVER` | adresa FTP serveru (Forpsi, záložka FTP) |
| `FORPSI_FTP_USER` | FTP login |
| `FORPSI_FTP_PASSWORD` | FTP heslo |
| `FORPSI_WP_DIR` | složka subdomény na FTP, obvykle `/subdoms/novy/` (začíná i končí lomítkem) |
| `FORPSI_DB_SERVER` | adresa databázového serveru (Forpsi, záložka Databáze) |
| `FORPSI_DB_NAME` | název databáze |
| `FORPSI_DB_USER` | uživatel databáze |
| `FORPSI_DB_PASSWORD` | heslo k databázi |

Pak **Actions → První instalace WordPressu na Forpsi → Run workflow**, do políčka napište `ANO`. Za 10–20 minut je na FTP čistý český WordPress se šablonou a pluginy z repozitáře, napojený na databázi (soubor wp-config.php s novými bezpečnostními klíči vytvoří akce sama). Když nějaký údaj chybí, akce skončí ještě před nahráváním a napíše který. Když ve složce už nějaký WordPress je, akce nic nenahraje, aby nic nepřepsala.

Další změny šablony a pluginů nahrává GitHub sám (akce **Nasazení šablony na Forpsi**).

## 3. Dokončení instalace v prohlížeči
1. Otevřete **novy.tipnavylety.cz**. WordPress se zeptá jen na název webu, přihlašovací jméno a heslo správce.
2. Zaškrtněte **„Požádat vyhledávače, aby neindexovaly tento web“**. Testovací subdoména se tak nedostane do Googlu. Před přepnutím na hlavní doménu to vypnete v Nastavení → Čtení.

## 4. WordPress: aktivace a import
1. **Vzhled → Šablony** → aktivovat **Tipnavylety**.
2. **Pluginy** → aktivovat **Tipnavylety – import obsahu** a **Tipnavylety – návštěvnost**. Přehled návštěvnosti pak najdete v menu **Návštěvnost**.
3. **Nástroje → Import Tipnavylety → Spustit import.** Nahraje 468 výletů, 11 ubytování, kraje, kategorie, stránky a stáhne fotky ze starého webu. Trvá 1–2 hodiny, okno nechte otevřené. Když se přeruší, spusťte znovu, naváže. **Udělejte to dřív, než zrušíte Webnode**, jinak se fotky nestáhnou.
4. **Vzhled → Přizpůsobit → Provozovatel webu**: doplňte jméno, IČO, adresu, e-mail (zobrazí se v patičce a právních textech).

## 5. Přepnutí domény (až bude vše v pořádku)
Napište mi, připravím přesun z novy.tipnavylety.cz na tipnavylety.cz a přesměrování www na nový hosting. Staré adresy z Webnode se samy přesměrují na nové stránky (516 adres) a smazané Extra zprávy hlásí vyhledávačům, že už neexistují.
