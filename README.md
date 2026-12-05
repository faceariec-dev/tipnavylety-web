# tipnavylety-web

Nový web Tipnavylety.cz. Zatím statický HTML/CSS prototyp s obsahem přeneseným ze starého webu na Webnode; později z něj bude vlastní WordPress šablona.

## Struktura

- `scripts/crawl.py` – stáhne obsah starého webu (spouští se v GitHub Actions, workflow **Crawl**)
- `data/` – stažená data a přehled dostupnosti stránek (`crawl-report.md`)
