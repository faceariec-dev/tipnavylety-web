# Nový web Tipnavylety na WordPressu – postup spuštění

Celý web se připraví na hostingu Forpsi, zatímco doména pořád vede na Webnode. Návštěvníci do poslední chvíle vidí starý web. Doménu přepnete až úplně nakonec.

## 1. GitHub Secrets (hotovo)
V repozitáři **tipnavylety-web → Settings → Secrets and variables → Actions**:

| Název | Hodnota |
|---|---|
| `FORPSI_FTP_SERVER` | adresa FTP serveru |
| `FORPSI_FTP_USER`, `FORPSI_FTP_PASSWORD` | FTP přihlášení webu tipnavylety.cz |
| `FORPSI_WP_DIR` | `/www/` (po přihlášení na FTP je vidět jen složka www) |
| `FORPSI_DB_SERVER`, `FORPSI_DB_NAME`, `FORPSI_DB_USER`, `FORPSI_DB_PASSWORD` | samostatná databáze jen pro tipnavylety |
| `FORPSI_WP_ADMIN_USER`, `FORPSI_WP_ADMIN_PASSWORD` | vaše přihlášení do WordPressu (heslo aspoň 12 znaků) |

## 2. Nahrání WordPressu (doména dál vede na Webnode)
**Actions → První instalace WordPressu na Forpsi → Run workflow**, do políčka napište `ANO`.
Za 10–20 minut je ve složce www český WordPress se šablonou a pluginy, napojený na databázi. Když ve složce už nějaký WordPress je, akce nic nenahraje.

## 3. Instalace a import (doména dál vede na Webnode)
**Actions → Dokončení instalace na Forpsi → Run workflow**, pole nechte, jak jsou.
Akce se připojí přímo na server Forpsi, nainstaluje WordPress, nastaví vaše přihlášení, zapne indexování a nahraje všech 468 výletů a 11 ubytování (pár minut). Potom stahuje fotky z Webnode do WordPressu, což trvá několik hodin. Když to nestihne za jeden běh, spustí se sama znovu. Hotovo je, když poslední běh skončí zeleně s hláškou „Hotovo“.

Kdyby akce napsala, že se nový web nenašel, zjistěte v administraci Forpsi IP adresu hostingu a spusťte akci znovu s touto adresou v poli **IP**.

## 4. Přepnutí domény (až je krok 3 zelený)
1. V administraci Forpsi nasměrujte doménu tipnavylety.cz (i www) z Webnode na hosting Forpsi.
2. Hned potom pro tipnavylety.cz a www.tipnavylety.cz zapněte bezplatný certifikát SSL (Let's Encrypt). Web běží na https://www.tipnavylety.cz.
3. Staré adresy z Webnode se samy přesměrují na nové stránky (516 adres). Smazané Extra zprávy hlásí vyhledávačům, že už neexistují.
4. V Google Search Console přidejte sitemapu `https://www.tipnavylety.cz/wp-sitemap.xml`.
5. Webnode zrušte až po přepnutí, kdy už všechny fotky jsou ve WordPressu.

## 5. Přihlášení a úpravy
Administrace: **https://www.tipnavylety.cz/wp-admin/** (přihlášení ze Secrets).
Údaje provozovatele: **Vzhled → Přizpůsobit → Provozovatel webu**. Návštěvnost: menu **Návštěvnost**.
Další změny šablony a pluginů nahrává GitHub na Forpsi sám.
