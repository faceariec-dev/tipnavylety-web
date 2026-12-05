# tipnavylety-web

Nový web Tipnavylety.cz. Zatím statický HTML/CSS prototyp s obsahem přeneseným ze starého webu na Webnode. Později z něj bude vlastní šablona pro WordPress.

## Jak si web prohlédnout

1. Na GitHubu klikněte na **Code → Download ZIP** a ZIP rozbalte.
2. Otevřete soubor `site/index.html` v prohlížeči.

Fotky se zatím načítají přímo ze starého webu (Webnode). Do WordPressu je při migraci stáhneme.

## Co je kde

| Cesta | Obsah |
| --- | --- |
| `site/` | hotový vygenerovaný web (needitovat ručně) |
| `src/assets/style.css`, `src/assets/app.js` | vzhled a interakce |
| `scripts/build.py` | šablony stránek, generuje `site/` z `data/content.json` |
| `scripts/parse.py` | převede stažené HTML na čistá data `data/content.json` |
| `scripts/crawl.py`, `scripts/crawl_extra.py` | stažení starého webu (GitHub Actions, workflow **Crawl**) |
| `data/crawl-report.md` | kontrola dostupnosti všech stránek starého webu |
| `data/redirects.csv` | přesměrování starých adres na nové (import do pluginu Redirection) |

## Přegenerování webu

```
pip install beautifulsoup4
python scripts/parse.py
python scripts/build.py
```
