# Recepty ze starého webu Tipnavylety.cz

Recepty **nejsou součástí nového webu Tipnavylety**. Jsou tu uložené jen proto,
aby nezmizely se zrušením Webnode, a později se přesunou na atlaschuti.cz.

- `index.html` – prohlížeč všech receptů s hledáním a filtrem kategorií
  (online: https://faceariec-dev.github.io/tipnavylety-web/recepty/)
- `recepty.json` – data všech receptů pro import na atlaschuti.cz
- `foto/` – fotky receptů stažené z Webnode (`<slug>-<pořadí>.jpg`)
- `raw/` – původní HTML stránek, kdyby bylo potřeba data převést znovu
- `vynechane-stranky.json` – stránky, které byly mezi recepty, ale recepty nejsou

## Formát `recepty.json`

| Pole | Obsah |
|---|---|
| `title`, `slug`, `old_url` | název, adresa a původní odkaz |
| `categories` | kategorie (Polévky, Dezerty a dorty, Hlavní jídla…) |
| `tags` | štítky ze starého webu |
| `intro` | úvodní text |
| `ingredients` | skupiny ingrediencí: `[{"name": "Na těsto", "items": ["250 g mouky", …]}]` |
| `steps` | postup po krocích |
| `tips` | tipy (např. „VENDY TIP!“) |
| `source` | uvedený autor receptu |
| `photos` | cesty k fotkám ve složce `foto/` |
| `images` | původní adresy fotek na Webnode |
| `html` | celý vyčištěný text receptu |

Znovu vygenerovat: `python scripts/parse_recipes.py` a `python scripts/build_recipes_preview.py`.
