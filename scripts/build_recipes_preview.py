"""Jednoduchý prohlížeč receptů: recepty/index.html (není součástí webu Tipnavylety).
Slouží jen ke kontrole převedených receptů před přesunem na atlaschuti.cz."""
import json, html

R = json.load(open("recepty/recepty.json", encoding="utf-8"))
e = lambda s: html.escape(s or "")
cats = sorted({c for r in R for c in r["categories"]})
cards = []
for i, r in enumerate(sorted(R, key=lambda r: r["title"].lower())):
    imgs = [p.replace("recepty/", "", 1) for p in r.get("photos", [])] or r["images"]
    ing = "".join((f"<h4>{e(g['name'])}</h4>" if g["name"] else "") + "<ul>" + "".join(f"<li>{e(x)}</li>" for x in g["items"]) + "</ul>" for g in r["ingredients"])
    steps = "<ol>" + "".join(f"<li>{e(s)}</li>" for s in r["steps"]) + "</ol>" if r["steps"] else ""
    tips = "".join(f"<p class=tip>{e(t)}</p>" for t in r["tips"])
    src = f"<p class=src>{e(r['source'])}</p>" if r["source"] else ""
    pics = "".join(f'<img loading=lazy src="{e(p)}" alt="">' for p in imgs[:4])
    cards.append(f'''<details data-c="{e('|'.join(r['categories']))}" data-t="{e(r['title'].lower())}"><summary><b>{e(r['title'])}</b> <span>{e(', '.join(r['categories']))}</span></summary>
<div class=pics>{pics}</div>{f"<p>{e(r['intro'])}</p>" if r['intro'] else ""}<div class=cols><div><h3>Ingredience</h3>{ing}</div><div><h3>Postup</h3>{steps}{tips}</div></div>{src}<p class=old><a href="{e(r['old_url'])}">Původní stránka</a></p></details>''')
page = f"""<!doctype html><html lang=cs><head><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1">
<title>Recepty ze starého webu Tipnavylety ({len(R)})</title><style>
body{{font:16px/1.5 system-ui,sans-serif;max-width:1000px;margin:0 auto;padding:20px;color:#1A1F1C}}
h1{{font-size:28px;margin:0 0 4px}}.bar{{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0;position:sticky;top:0;background:#fff;padding:8px 0}}
input,select{{font:inherit;padding:8px 10px;border:1px solid #ccc;border-radius:6px}}input{{flex:1 1 220px}}
details{{border-bottom:1px solid #e3e3e3;padding:10px 0}}summary{{cursor:pointer}}summary span{{color:#777;font-size:14px}}
.pics{{display:flex;gap:8px;overflow-x:auto;margin:10px 0}}.pics img{{height:180px;border-radius:6px}}
.cols{{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.6fr);gap:24px}}@media(max-width:700px){{.cols{{grid-template-columns:1fr}}}}
h3{{margin:8px 0}}h4{{margin:8px 0 0}}.tip{{background:#EEF4F0;padding:8px 12px;border-radius:6px}}.src,.old{{color:#777;font-size:14px}}
</style></head><body><h1>Recepty ze starého webu Tipnavylety</h1><p>{len(R)} receptů připravených k přesunu na atlaschuti.cz. Kliknutím recept rozbalíte.</p>
<div class=bar><input id=q placeholder="Hledat recept…"><select id=c><option value="">Všechny kategorie</option>{"".join(f"<option>{e(c)}</option>" for c in cats)}</select><span id=n></span></div>
{"".join(cards)}
<script>{{const q=document.getElementById('q'),c=document.getElementById('c'),n=document.getElementById('n'),d=[...document.querySelectorAll('details')];
const f=()=>{{const t=q.value.toLowerCase().trim(),k=c.value;let m=0;d.forEach(x=>{{const ok=(!t||x.dataset.t.includes(t))&&(!k||x.dataset.c.split('|').includes(k));x.hidden=!ok;if(ok)m++}});n.textContent=m+' receptů'}};
q.oninput=f;c.onchange=f;f();}}</script></body></html>"""
open("recepty/index.html", "w", encoding="utf-8").write(page)
print("recepty/index.html", len(page) // 1024, "KB")
