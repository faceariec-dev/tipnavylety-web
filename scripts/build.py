"""Vygeneruje statický web do složky site/ z data/content.json.
Odkazy jsou relativní, takže web jde otevřít i přímo z disku (site/index.html)."""
import json, os, re, shutil, html, unicodedata, csv
from collections import OrderedDict

C = json.load(open("data/content.json", encoding="utf-8"))
OUT = "site"
CDN = "https://5ac99d7762.clvaw-cdnwnd.com/705a1a1df90c4fa411183b028bf14b43/"
REGIONS = OrderedDict([("praha", "Praha"), ("stredni-cechy", "Střední Čechy"), ("jizni-cechy", "Jižní Čechy"),
    ("zapadni-cechy", "Západní Čechy"), ("severni-cechy", "Severní Čechy"), ("vychodni-cechy", "Východní Čechy"),
    ("jizni-morava", "Jižní Morava"), ("severni-morava", "Severní Morava")])
CATS = OrderedDict([("atrakce", "Atrakce pro děti, zoo a lázně"), ("hrady", "Hrady, zámky a rozhledny"),
    ("muzea", "Jeskyně, muzea a výstavy"), ("mesta", "Města a obce"), ("cyklo", "Cyklovýlety")])
CAT_SHORT = {"atrakce": "Atrakce a zoo", "hrady": "Hrady a zámky", "muzea": "Jeskyně a muzea",
             "mesta": "Města a obce", "cyklo": "Cyklovýlety"}
# Témata pro „Co chcete dělat?“ (podle slov v názvu a štítcích)
TOPICS = OrderedDict([
    ("hrady-a-zamky", ("Hrady a zámky", "H", r"\b(hrad|zámek|zámk|zřícenin|tvrz|letohrádek|klášter)")),
    ("rozhledny", ("Rozhledny", "R", r"rozhled|vyhlídk|věž")),
    ("zoo-a-parky", ("Zoo, farmy a zahrady", "Z", r"\bzoo|zoopark|farm|botanick|zahrad|skanzen|obora|safari|dinopark|minizoo|zvířat")),
    ("aquaparky-a-lazne", ("Aquaparky a lázně", "A", r"aquapark|akvapark|koupališt|bazén|lázn|wellness|aqua")),
    ("atrakce-pro-deti", ("Zábavní parky a atrakce", "D", r"zábavn|bobov|lanov|park|herna|trampol|minigolf|golf|motokár|bludiště|hřiště|vláč|pohádk|centrum")),
    ("jeskyne", ("Jeskyně a podzemí", "J", r"jeskyn|propast|podzem|důl|štol")),
    ("muzea-a-vystavy", ("Muzea a výstavy", "M", r"muze|výstav|expozic|galeri|planetári|hvězdárn|science|svět miniatur")),
    ("cyklo", ("Cyklovýlety a stezky", "C", r"cyklo|stezk|koloběž|kolo\b")),
    ("mesta-a-obce", ("Města a obce", "O", r"^(lázeňské )?(město|obec|obce)\b|českolipsko|borovansko")),
])
INDOOR = r"muze|výstav|jeskyn|aquapark|akvapark|bazén|lázn|herna|expozic|planetári|galeri|aqua|wellness|science"

def esc(s): return html.escape(s or "", quote=True)

# Údaje o provozovateli (doplní provozovatel; prázdné položky se na webu zvýrazní jako „doplnit“)
OPERATOR = {
    "name": "Martin Kalous",   # jméno a příjmení, nebo název firmy
    "ico": "76528511",         # IČO
    "address": "Jablonecká 364/13, 190 00 Praha 9 – Střížkov",  # sídlo (ARES)
    "email": "info@tipnavylety.cz",  # kontaktní e-mail
    "phone": "",       # telefon (nepovinné)
}
UPDATED = "10. 12. 2026"  # datum účinnosti právních textů

def op(key, label):
    v = OPERATOR.get(key)
    return esc(v) if v else f'<mark class="fill">doplnit: {label}</mark>'


def clean_title(t):
    t = re.sub(r"\s+", " ", t).strip()
    return t

def short_title(t):
    """Kratší název do výpisů: část před pomlčkou, pokud je dost dlouhá."""
    parts = re.split(r"\s+[-–]\s+", t, maxsplit=1)
    return parts[0] if len(parts[0]) >= 8 else t

def thumb(u):
    if not u: return ""
    m = re.match(re.escape(CDN) + r"(\d{9}-[0-9a-f]+)/(.+)$", u)
    return f"{CDN}system_preview_detail_{m.group(1)}/{m.group(2)}" if m else u

def topics_of(t):
    hay = (t["title"] + " " + " ".join(t.get("tags", []))).lower()
    out = [k for k, (_, _, pat) in TOPICS.items() if re.search(pat, hay)]
    if not out:
        out = {"hrady": ["hrady-a-zamky"], "muzea": ["muzea-a-vystavy"], "atrakce": ["atrakce-pro-deti"],
               "mesta": ["mesta-a-obce"], "cyklo": ["cyklo"]}[t["cat"]]
    return out

# ---------- příprava dat ----------
import sys; sys.path.insert(0, os.path.dirname(__file__))
from fixdata import strip_info, fix_links, load_sources
SRC = load_sources()
for _t in C["trips"] + C.get("stays", []):
    fix_links(_t, SRC.get(_t["slug"]))
    _t["html_orig"] = _t["html"]
    _t["html"], _t["season"] = strip_info(_t["html"])
# články s videi ze starého webu (města, cyklovýlety, cestopisy) – viz scripts/parse_videos.py
VIDEOS = json.load(open("data/videos.json", encoding="utf-8")) if os.path.exists("data/videos.json") else []
GEO = json.load(open("data/geo-cache.json", encoding="utf-8")) if os.path.exists("data/geo-cache.json") else {}
REGION_SLUG = {v: k for k, v in REGIONS.items()}
ABROAD = [v for v in VIDEOS if v.get("cat") == "abroad"]
_by_old = {t["old_url"]: t for t in C["trips"]}
for v in VIDEOS:
    if v.get("merge_into"):
        t = _by_old.get(v["merge_into"])
        if t: t["videos"] += [x for x in v["videos"] if x not in t["videos"]]
    elif v.get("cat") not in (None, "abroad") and v.get("region") in REGION_SLUG:
        g = GEO.get(v.get("geo_query") or "")
        C["trips"].append(dict(v, region_slug=REGION_SLUG[v["region"]], category=CATS[v["cat"]],
                               geo={"lat": g["lat"], "lng": g["lng"]} if g else None,
                               html_orig=v["html"], season="", video_tip=True))
trips = C["trips"]
seen = set()
for t in trips:
    t["title"] = clean_title(t["title"])
    t["short"] = short_title(t["title"])
    base = t["slug"]; s = base; n = 2
    while (t["region_slug"], s) in seen: s = f"{base}-{n}"; n += 1
    seen.add((t["region_slug"], s)); t["slug"] = s
    t["path"] = f"kam-na-vylet/{t['region_slug']}/{t['slug']}/"
    pics = ([t["lead"]] if t.get("lead") else []) + [g for g in t["gallery"] if g != t.get("lead")] + \
           [i for i in t["images"] if i not in t["gallery"] and i != t.get("lead")]
    t["pics"] = pics
    t["img"] = thumb(pics[0]) if pics else (f"https://i.ytimg.com/vi/{t['videos'][0]}/hqdefault.jpg" if t.get("videos") else "")
    t["topics"] = topics_of(t)
    low = (t["title"] + " " + t["html_orig"]).lower()
    flags = []
    if t["cat"] == "atrakce" or "dět" in low[:3000]: flags.append("deti")
    if re.search(INDOOR, t["title"].lower()): flags.append("pocasi")
    if re.search(r"vstup(né)? (je )?zdarma|volně přístupn|bez vstupného", low): flags.append("zdarma")
    t["flags"] = flags
    t["perex"] = t.get("perex") or ""

by_region = OrderedDict((r, [t for t in trips if t["region_slug"] == r]) for r in REGIONS)
for r in by_region: by_region[r].sort(key=lambda t: t["title"].lower())

stays = C.get("stays", [])
for s in stays:
    s["title"] = re.sub(r"^\d+\.\s*", "", clean_title(s["title"])); s["short"] = short_title(s["title"])
    s["path"] = f"ubytovani/{s['slug']}/"
    s["pics"] = ([s["lead"]] if s.get("lead") else []) + [g for g in s["gallery"] if g != s.get("lead")] + \
                [i for i in s["images"] if i not in s["gallery"] and i != s.get("lead")]
    s["img"] = thumb(s["pics"][0]) if s["pics"] else ""

def find(slug_part):
    for t in trips:
        if slug_part in t["slug"]: return t
    return None

# ---------- šablona ----------
def rel(depth, path):
    p = "../" * depth + path
    if p == "" or p.endswith("/"): p += "index.html"
    return p

def head(depth, title, desc="", map=False, active=""):
    R = lambda p: rel(depth, p)
    regs = "".join(f'<a href="{R("kam-na-vylet/"+k+"/")}">{v}</a>' for k, v in REGIONS.items())
    tops = "".join(f'<a href="{R("co-delat/"+k+"/")}">{v[0]}</a>' for k, v in TOPICS.items())
    leaflet = ('<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">'
               '<script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>') if map else ""
    on = lambda k: ' class="on"' if active == k else ""
    return f"""<!doctype html>
<html lang="cs">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{esc(title)}</title>
<meta name="description" content="{esc(desc)[:300]}">
<meta property="og:title" content="{esc(title)}">
<meta property="og:description" content="{esc(desc)[:300]}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&amp;family=Inter:wght@400;500;600&amp;display=swap">
<link rel="stylesheet" href="{R('assets/style.css')}">
{leaflet}
<script defer src="{R('assets/app.js')}"></script>
</head>
<body>
<header class="site-head">
 <div class="wrap">
  <a class="logo" href="{R('')}" aria-label="Tipnavylety.cz – úvod"><svg class="logo-mark" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#1F5C3F"/><rect x="29.5" y="12" width="5" height="42" rx="1.5" fill="#fff"/><path d="M14 16h26l6 6-6 6H14z" fill="#fff"/><path d="M50 31H24l-6 6 6 6h26z" fill="#fff"/><rect x="19" y="20.5" width="16" height="3" fill="#C8431F"/><rect x="29" y="35.5" width="16" height="3" fill="#C8431F"/></svg><span class="logo-text">tipnavylety<span>.cz</span></span></a>
  <ul class="nav">
   <li{on('kraje')}><a href="{R('kam-na-vylet/')}">Kam pojedete? ▾</a><div class="drop">{regs}</div></li>
   <li{on('co')}><a href="{R('co-delat/')}">Co chcete dělat? ▾</a><div class="drop">{tops}</div></li>
   <li{on('ubytovani')}><a href="{R('ubytovani/')}">Ubytování</a></li>
   <li{on('dovolena')}><a href="{R('dovolena/')}">Dovolená</a></li>
  </ul>
  <form class="search" action="{R('hledat/')}" method="get" role="search">
   <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4A524D" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
   <label class="sr" for="q">Hledat</label><input id="q" name="q" placeholder="Hledat místo, hrad, aquapark…">
  </form>
  <a class="maplink" href="{R('mapa/')}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/></svg>Na mapě</a>
  <button class="burger" aria-label="Menu" aria-expanded="false"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1A1F1C" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
 </div>
</header>
<main>
"""

def foot(depth):
    R = lambda p: rel(depth, p)
    phone = f"<br>Tel.: {esc(OPERATOR['phone'])}" if OPERATOR.get("phone") else ""
    return f"""</main>
<footer class="foot"><div class="wrap fcols">
 <div class="fabout"><a class="logo" href="{R('')}" style="color:#fff"><svg class="logo-mark" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#1F5C3F"/><rect x="29.5" y="12" width="5" height="42" rx="1.5" fill="#fff"/><path d="M14 16h26l6 6-6 6H14z" fill="#fff"/><path d="M50 31H24l-6 6 6 6h26z" fill="#fff"/><rect x="19" y="20.5" width="16" height="3" fill="#C8431F"/><rect x="29" y="35.5" width="16" height="3" fill="#C8431F"/></svg>tipnavylety.cz</a>
  <p>Tipy na výlety po České republice: hrady a zámky, zoo, aquaparky, města, cyklotrasy a ubytování.</p><p>Kontakt: <a href="mailto:{esc(OPERATOR['email'])}">{esc(OPERATOR['email'])}</a></p>
  <p><a href="https://www.facebook.com/vylety.zabava.atrakce/" rel="noopener">Facebook</a></p></div>
 <nav aria-label="Výlety"><h2>Výlety</h2><a href="{R('kam-na-vylet/')}">Kam na výlet</a><a href="{R('co-delat/')}">Co chcete dělat?</a><a href="{R('mapa/')}">Mapa výletů</a><a href="{R('ubytovani/')}">Ubytování po ČR</a><a href="{R('dovolena/')}">Dovolená</a></nav>
 <nav aria-label="O webu"><h2>O webu</h2><a href="{R('kontakt/')}">Kontakt a reklama</a><a href="{R('kontakt/')}#provozovatel">Provozovatel webu</a><a href="{R('podminky-uziti/')}">Podmínky užití</a><a href="{R('ochrana-osobnich-udaju/')}">Ochrana osobních údajů</a><a href="{R('cookies/')}">Zásady cookies</a><button type="button" class="linkbtn" data-cookie-settings>Nastavení cookies</button></nav>
</div>
<div class="wrap fbottom"><span>© 2014–2026 Tipnavylety.cz. Všechna práva vyhrazena.</span><span>Ceny a otevírací doby vždy ověřte u provozovatele místa.</span></div>
<div class="cookiebar" role="dialog" aria-label="Souhlas s cookies" hidden>
 <div class="cb-text"><b>Cookies na tomto webu</b><p>Nezbytné cookies potřebujeme, aby web fungoval. Marketingové cookies a obsah třetích stran použijeme jen s vaším souhlasem. <a href="{R('cookies/')}">Více o cookies</a></p>
  <div class="cb-opts" hidden><label><input type="checkbox" checked disabled> Nezbytné (vždy aktivní)</label><label><input type="checkbox" data-cat="marketing"> Marketingové a obsah třetích stran (videa YouTube)</label></div></div>
 <div class="cb-btns"><button type="button" class="btn" data-cb="settings">Nastavení</button><button type="button" class="btn" data-cb="necessary">Jen nezbytné</button><button type="button" class="btn primary" data-cb="all">Přijmout vše</button><button type="button" class="btn primary" data-cb="save" hidden>Uložit volbu</button></div>
</div>
</footer>
</body></html>
"""

def write(path, content):
    full = os.path.join(OUT, path, "index.html") if path.endswith("/") or path == "" else os.path.join(OUT, path)
    os.makedirs(os.path.dirname(full), exist_ok=True)
    open(full, "w", encoding="utf-8").write(content)

def img_tag(src, alt, cls=""):
    if not src: return ""
    return f'<img src="{esc(src)}" alt="{esc(alt)}" loading="lazy"{" class="+chr(34)+cls+chr(34) if cls else ""}>'

def item(t, depth):
    closed = ' <span class="closed">Zrušeno</span>' if t.get("closed") else ""
    return (f'<a class="item" href="{rel(depth, t["path"])}"><span class="img">{img_tag(t["img"], t["short"])}</span>'
            f'<span class="label">{CAT_SHORT.get(t.get("cat"), "")}</span><b>{esc(t["short"])}</b>'
            f'<span class="small muted">{esc(t.get("region", ""))}{closed}</span></a>')

def pins(ts, depth):
    return esc(json.dumps([{"id": t["slug"], "lat": round(t["geo"]["lat"], 5), "lng": round(t["geo"]["lng"], 5),
        "t": t["short"], "u": rel(depth, t["path"]), "r": t.get("region", ""),
        "c": {"atrakce": "a", "hrady": "h", "muzea": "m", "mesta": "o", "cyklo": "c"}.get(t.get("cat"), "u")} for t in ts if t.get("geo")], ensure_ascii=False))

def listing(ts, depth, tabs=True):
    counts = {k: sum(1 for t in ts if t["cat"] == k) for k in CATS}
    tab_html = ""
    if tabs:
        tab_html = ('<div class="tabs" role="tablist" aria-label="Kategorie">'
            f'<button role="tab" aria-selected="true" data-cat="all">Vše <span>{len(ts)}</span></button>'
            + "".join(f'<button role="tab" aria-selected="false" data-cat="{k}">{v} <span>{counts[k]}</span></button>' for k, v in CATS.items() if counts[k])
            + "</div>")
    chips = ('<div class="filters"><span class="small muted">Oblíbené filtry:</span>'
        '<button class="chip" data-flag="deti" aria-pressed="false">S dětmi</button>'
        '<button class="chip" data-flag="pocasi" aria-pressed="false">Za každého počasí</button>'
        '<button class="chip" data-flag="zdarma" aria-pressed="false">Vstup zdarma</button>'
        '<button class="chip" data-flag="closed" aria-pressed="false">Zobrazit i zrušená místa</button>'
        f'<span class="small muted" style="margin-left:auto">Zobrazeno <b data-count>{len(ts)}</b> míst</span></div>')
    lis = []
    for t in ts:
        closed = ' <span class="closed">Zrušeno</span>' if t.get("closed") else ""
        lis.append(f'<li data-id="{t["slug"]}" data-cat="{t["cat"]}" data-flags="{" ".join(t["flags"])}" data-closed="{1 if t.get("closed") else 0}">'
            f'<a href="{rel(depth, t["path"])}"><span class="img">{img_tag(t["img"], t["short"])}</span>'
            f'<span class="t"><span class="label">{CAT_SHORT[t["cat"]]}</span><b>{esc(t["short"])}{closed}</b>'
            f'<p>{esc(t["perex"])}</p><span class="small muted">{esc(t["region"])}{" · " + esc(t["contacts"].get("address","")) if t["contacts"].get("address") else ""}</span></span></a></li>')
    return (tab_html + chips + '<div class="split"><ul class="list" data-list>' + "".join(lis) + "</ul>"
            f'<div class="sidemap" data-map="{pins(ts, depth)}" data-filterable></div></div>')

# ---------- stránky ----------
def page_home():
    d = 0
    feat = [find(s) for s in ["hrad-karlstejn", "petrinska-rozhledna", "chynovska-jeskyne", "aquapark-tabor", "cd-muzeum-luzna"]]
    feat = [f for f in feat if f]
    big = feat[0]
    hero = feat[0]
    mosaic = f'<a class="photo big" href="{rel(d, big["path"])}">{img_tag(big["pics"][1] if len(big["pics"])>1 else big["pics"][0], big["short"])}<span class="cap"><small>{big["region"]} · {CAT_SHORT[big["cat"]]}</small><h3>{esc(big["short"])}</h3></span></a>'
    for f in feat[1:5]:
        mosaic += f'<a class="photo" href="{rel(d, f["path"])}">{img_tag(f["img"], f["short"])}<span class="cap"><small>{f["region"]}</small><h3>{esc(f["short"])}</h3></span></a>'
    cats = "".join(f'<li><a href="{rel(d, "co-delat/"+k+"/")}"><i>{v[1]}</i>{v[0]}</a></li>' for k, v in TOPICS.items())
    regs = "".join(f'<li><a href="{rel(d, "kam-na-vylet/"+k+"/")}">{v}<span>{len(by_region[k])}</span></a></li>' for k, v in REGIONS.items())
    pop = [find(s) for s in ["hrad-krivoklat", "bobova-draha-lipno", "jeskyne-konepruske", "botanicka-zahrada-hl-m-prahy", "zoo-", "hrad-kokorin", "dinopark", "aquapalace"]]
    pop = [p for p in pop if p][:8]
    stays_html = "".join(f'<li style="border-top:1px solid var(--line)"><a href="{rel(d, s["path"])}" style="display:flex;gap:16px;align-items:center;padding:12px 0"><span style="width:88px;height:64px;flex:none;border-radius:4px;overflow:hidden;background:#9AA894">{img_tag(s["img"], s["short"])}</span><span><b>{esc(s["short"])}</b></span></a></li>' for s in stays[:5])
    hol = C["holiday"]
    hol_img = hol["images"][0] if hol["images"] else ""
    body = f"""
<div class="wrap">
 <a class="photo hero" href="{rel(d, hero['path'])}">{img_tag(hero['pics'][0], hero['short'])}
  <span class="cap"><span class="tag">Tip na výlet</span><h1>Kam na výlet s dětmi i bez nich</h1>
  <p>402 tipů po celé republice: {esc(hero['short'])} a další hrady, zoo, aquaparky, jeskyně a muzea.</p></span></a>
</div>
<section class="sec"><div class="wrap">
 <div class="sec-head"><h2>Co chcete dělat?</h2></div>
 <ul class="cats">{cats}</ul>
</div></section>
<section class="sec" style="padding-top:0"><div class="wrap">
 <div class="sec-head"><h2>Tipy na víkend</h2><a class="more" href="{rel(d,'kam-na-vylet/')}">Všechny tipy →</a></div>
 <div class="mosaic">{mosaic}</div>
</div></section>
<section class="sec band"><div class="wrap">
 <div class="sec-head"><h2>Kam pojedete?</h2><a class="more" href="{rel(d,'mapa/')}">Celá mapa →</a></div>
 <div class="regions"><div style="flex:1 1 520px;min-width:0;height:380px;border-radius:6px;overflow:hidden" data-map="{pins(trips, d)}"></div>
 <ul class="reglist">{regs}</ul></div>
</div></section>
<section class="sec"><div class="wrap">
 <div class="sec-head"><h2>Nejoblíbenější místa</h2><a class="more" href="{rel(d,'kam-na-vylet/')}">Zobrazit další →</a></div>
 <div class="grid">{"".join(item(p, d) for p in pop)}</div>
</div></section>
<section class="sec" style="padding-top:0"><div class="wrap" style="display:flex;flex-wrap:wrap;gap:40px">
 <div style="flex:1 1 520px;min-width:0"><div class="sec-head"><h2>Ubytování po ČR</h2><a class="more" href="{rel(d,'ubytovani/')}">Všechna ubytování →</a></div><ul style="list-style:none;margin:0;padding:0">{stays_html}</ul></div>
 <a class="photo" href="{rel(d,'dovolena/')}" style="flex:1 1 380px;min-height:340px">{img_tag(hol_img, 'Baška Voda')}<span class="cap"><small style="color:#F6D9A8;font-weight:600">Dovolená · Chorvatsko</small><h3 style="font-size:30px;margin:6px 0">Baška Voda</h3><small>Pláže pod Biokovem a vodní sporty →</small></span></a>
</div></section>
"""
    write("", head(d, "Kam na výlet v ČR: tipy na výlety s dětmi | Tipnavylety.cz",
          "Přes 400 tipů na výlety po České republice: hrady, zámky, rozhledny, zoo, aquaparky, jeskyně a muzea. S mapou, otevírací dobou a vstupným.", map=True) + body + foot(d))

def page_regions():
    d = 1
    rows = "".join(f'<li><a href="{rel(d, "kam-na-vylet/"+k+"/")}">{v}<span>{len(by_region[k])}</span></a></li>' for k, v in REGIONS.items())
    body = f"""<div class="wrap"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › Kam pojedete?</nav>
<div class="sec-head" style="margin-top:16px"><h1 style="font-size:44px">Kam pojedete?</h1></div>
<div class="regions"><div style="flex:1 1 520px;min-width:0;height:520px;border-radius:6px;overflow:hidden" data-map="{pins(trips, d)}"></div><ul class="reglist">{rows}</ul></div>
</div><div class="wrap" style="margin-top:40px">{listing(sorted(trips, key=lambda t: t['title'].lower()), d)}</div>"""
    write("kam-na-vylet/", head(d, "Kam na výlet: všechny kraje | Tipnavylety.cz", "Tipy na výlety podle krajů České republiky.", map=True, active="kraje") + body + foot(d))

REGION_INTRO = {
 "praha": "Aquaparky, zoo, rozhledny, hrady i desítky muzeí. Výlety v Praze zvládnete MHD a často i za deštivého počasí.",
 "stredni-cechy": "Karlštejn, Křivoklát, Kokořín, Koněpruské jeskyně a farmy pro děti. Většina míst je do hodiny jízdy z Prahy.",
 "jizni-cechy": "Lipno, Český Krumlov, Třeboňsko a Tábor. Hrady, bobové dráhy, aquaparky i muzea čokolády.",
 "zapadni-cechy": "Lázeňský trojúhelník, hrady a zámky Plzeňska a Šumava s atrakcemi pro celou rodinu.",
 "severni-cechy": "Hrady a zříceniny, skalní města a zábavní parky Libereckého a Ústeckého kraje.",
 "vychodni-cechy": "Krkonoše, Orlické hory a Pardubicko. Aquaparky, bobové dráhy, hrady a zámky.",
 "jizni-morava": "Brno, Lednicko-valtický areál, Moravský kras a vinařské oblasti.",
 "severni-morava": "Ostravsko, Beskydy a Jeseníky. Technické památky, zoo, lanovky a hrady.",
}

def page_region(k):
    d = 2
    ts = by_region[k]; name = REGIONS[k]
    hero = next((t for t in ts if t["cat"] == "hrady" and t["pics"]), ts[0])
    counts = {c: sum(1 for t in ts if t["cat"] == c) for c in CATS}
    body = f"""<div class="wrap"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › <a href="{rel(d,'kam-na-vylet/')}">Kam pojedete?</a> › {name}</nav>
<div class="intro"><a class="photo" href="{rel(d, hero['path'])}">{img_tag(hero['pics'][0], hero['short'])}<span class="cap"><small>{esc(hero['short'])}</small></span></a>
<div class="txt"><h1>{name}</h1><p style="margin:0;font-size:17px;color:#3B423E">{REGION_INTRO[k]}</p>
<div class="stats"><span><b>{len(ts)}</b> míst</span><span><b>{counts['hrady']}</b> hradů a rozhleden</span><span><b>{counts['atrakce']}</b> atrakcí</span><span><b>{counts['muzea']}</b> muzeí a jeskyní</span></div></div></div>
{listing(ts, d)}</div>"""
    write(f"kam-na-vylet/{k}/", head(d, f"Kam na výlet – {name}: {len(ts)} tipů | Tipnavylety.cz",
          f"Tipy na výlety – {name}: {REGION_INTRO[k]}", map=True, active="kraje") + body + foot(d))

def page_topics():
    d = 1
    rows = "".join(f'<li><a href="{rel(d, "co-delat/"+k+"/")}"><i>{v[1]}</i>{v[0]} ({sum(1 for t in trips if k in t["topics"])})</a></li>' for k, v in TOPICS.items())
    body = f"""<div class="wrap"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › Co chcete dělat?</nav>
<h1 style="font-size:44px;margin:16px 0 24px">Co chcete dělat?</h1><ul class="cats">{rows}</ul></div>"""
    write("co-delat/", head(d, "Co chcete dělat? | Tipnavylety.cz", "Tipy na výlety podle toho, co chcete dělat.", active="co") + body + foot(d))
    for k, (name, _, _) in TOPICS.items():
        d = 2
        ts = sorted([t for t in trips if k in t["topics"]], key=lambda t: (list(REGIONS).index(t["region_slug"]), t["title"].lower()))
        body = f"""<div class="wrap"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › <a href="{rel(d,'co-delat/')}">Co chcete dělat?</a> › {name}</nav>
<h1 style="font-size:44px;margin:16px 0 0">{name}</h1><p class="muted">{len(ts)} míst po celé ČR</p>{listing(ts, d, tabs=False)}</div>"""
        write(f"co-delat/{k}/", head(d, f"{name} – tipy na výlet | Tipnavylety.cz", f"{name}: {len(ts)} tipů na výlet po ČR.", map=True, active="co") + body + foot(d))

def detail(t, d, crumbs, kind="trip"):
    pics = t["pics"]
    gal = ""
    if pics:
        cells = []
        for i, p in enumerate(pics[:5]):
            extra = f'<span class="all">Všech {len(pics)} fotek</span>' if i == 4 and len(pics) > 5 else ""
            cells.append(f'<a href="{esc(p)}" data-lb data-alt="{esc(t["short"])}">{img_tag(thumb(p) if i else p, t["short"])}{extra}</a>')
        hidden = "".join(f'<a href="{esc(p)}" data-lb hidden></a>' for p in pics[5:])
        gal = f'<div class="gallery">{"".join(cells)}</div>{hidden}'
    c = t.get("contacts", {})
    web = c.get("web", "")
    webtxt = re.sub(r"^https?://(www\.)?", "", web).rstrip("/")
    nav = f"https://www.google.com/maps/dir/?api=1&destination={t['geo']['lat']},{t['geo']['lng']}" if t.get("geo") else ""
    facts = f"""<dl class="facts">
<div><dt>Kraj</dt><dd>{esc(t.get('region','Česká republika'))}</dd></div>
<div><dt>Kategorie</dt><dd>{esc(CAT_SHORT.get(t.get('cat'),'Ubytování'))}</dd></div>
{'<div><dt>Video</dt><dd><a href="#video" style="color:var(--green)">Přehrát ↓</a></dd></div>' if t.get("video_tip") else f'<div><dt>Otevírací doba a vstupné</dt><dd><a href="#cenik" style="color:var(--green)">{(esc(t["season"].capitalize()) + ", ceny u provozovatele") if t.get("season") else "Aktuálně u provozovatele"} ↓</a></dd></div>'}
<div><dt>Vhodné pro</dt><dd>{'děti, rodiny' if 'deti' in t.get('flags',[]) else 'všechny'}{' · za každého počasí' if 'pocasi' in t.get('flags',[]) else ''}</dd></div></dl>""" if kind == "trip" else ""
    vids = "".join(f'<div class="video"><button data-yt="{v}" aria-label="Přehrát video" style="background-image:url(https://i.ytimg.com/vi/{v}/hqdefault.jpg)">▶ Přehrát video</button></div>' for v in t.get("videos", [])[:3])
    dl = ""
    for lab, key in (("Adresa", "address"), ("Telefon", "phone"), ("E-mail", "email")):
        if c.get(key): dl += f"<div><dt>{lab}</dt><dd>{esc(c[key])}</dd></div>"
    if web: dl += f'<div><dt>Web</dt><dd><a href="{esc(web)}" rel="noopener" target="_blank">{esc(webtxt)}</a></dd></div>'
    if kind == "trip":
        ib_h, ib_btn = "Vstupné a otevírací doba", "Aktuální ceník a otevírací doba"
        ib_p = (f"Podle starších údajů bývá otevřeno v období {esc(t['season'])}. " if t.get("season") else "") + \
               "Ceny a otevírací doba se každý rok mění, aktuální údaje proto najdete přímo u provozovatele."
    else:
        ib_h, ib_btn = "Ceny ubytování", "Aktuální ceník a volné termíny"
        ib_p = "Ceny se liší podle sezóny a délky pobytu. Aktuální ceník a volné termíny najdete u ubytovatele."
    if web:
        ib_act = f'<a class="btn primary" href="{esc(web)}" rel="noopener" target="_blank">{ib_btn} ↗</a>'
    elif c.get("phone"):
        ib_act = f'<p><b>Telefon:</b> {esc(c["phone"])}</p>'
    else:
        ib_act = ""
    infobox = f'<div class="infobox" id="cenik"><h2>{ib_h}</h2><p>{ib_p}</p>{ib_act}</div>'
    if t.get("cat") in ("mesta", "cyklo"): infobox = ""
    closed = '<p style="background:#FBE3DF;color:#8A2A1B;padding:12px 16px;border-radius:6px;font-weight:600">Toto místo je podle našich informací trvale uzavřené.</p>' if t.get("closed") else ""
    near = ""
    if kind == "trip" and t.get("geo"):
        import math
        def dist(a):
            return math.hypot((a["geo"]["lat"] - t["geo"]["lat"]) * 111, (a["geo"]["lng"] - t["geo"]["lng"]) * 71)
        cand = sorted([a for a in trips if a is not t and a.get("geo") and not a.get("closed")], key=dist)[:4]
        near = f"""<section class="sec band"><div class="wrap"><div class="sec-head"><h2>V okolí</h2></div>
<div class="grid">{"".join(item(a, d).replace('</a>', f'<span class="small muted">{dist(a):.0f} km</span></a>') for a in cand)}</div></div></section>"""
    aside_map = f'<div class="minimap" data-map="{pins([t], d)}"></div>' if t.get("geo") else ""
    body = f"""<div class="wrap"><nav class="crumbs">{crumbs}</nav>{gal}
<div class="dhead"><div><span class="label">{esc(CAT_SHORT.get(t.get('cat'),'Ubytování'))}</span><h1>{esc(t['title'])}</h1>
<span class="muted">{esc(c.get('address') or t.get('region',''))}</span></div>
<div style="display:flex;gap:10px">{f'<a class="btn" href="{esc(web)}" rel="noopener" target="_blank">Oficiální web</a>' if web else ''}{f'<a class="btn primary" href="{nav}" rel="noopener" target="_blank">Navigovat</a>' if nav else ''}</div></div>
{facts}
<div class="dbody"><article class="article" id="info">{closed}{(f'<div id="video">{vids}</div>' + t['html'] + infobox) if t.get("video_tip") else (t['html'] + infobox + vids)}</article>
<aside class="aside">{aside_map}<dl class="dl">{dl}</dl>
</aside></div></div>{near}"""
    return body

def page_trips():
    for t in trips:
        d = 3
        crumbs = (f'<a href="{rel(d,"")}">Úvod</a> › <a href="{rel(d,"kam-na-vylet/"+t["region_slug"]+"/")}">{t["region"]}</a> › '
                  f'{CAT_SHORT[t["cat"]]} › {esc(t["short"])}')
        write(t["path"], head(d, f'{t["title"]} | Tipnavylety.cz', t["perex"], map=True, active="kraje") + detail(t, d, crumbs) + foot(d))

def page_stays():
    d = 1
    lis = "".join(f'<li><a href="{rel(d, s["path"])}"><span class="img">{img_tag(s["img"], s["short"])}</span><span class="t"><span class="label">Ubytování</span><b>{esc(s["short"])}</b><p>{esc(s.get("perex",""))}</p><span class="small muted">{esc(s["contacts"].get("address",""))}</span></span></a></li>' for s in stays)
    body = f"""<div class="wrap"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › Ubytování po ČR</nav>
<div class="sec-head" style="margin-top:16px;flex-wrap:wrap"><h1 style="font-size:44px">Ubytování po ČR</h1><a class="btn primary" href="{rel(d,'kontakt/')}">Přidat ubytování za 800 Kč</a></div>
<p class="muted" style="margin-top:0">Penziony, hotely a apartmány. {len(stays)} ubytování.</p>
<div class="split"><ul class="list">{lis}</ul><div class="sidemap" data-map="{pins([dict(s, cat='u') for s in stays], d)}"></div></div></div>"""
    write("ubytovani/", head(d, "Ubytování po ČR: penziony a apartmány | Tipnavylety.cz", "Penziony, hotely a apartmány po České republice.", map=True, active="ubytovani") + body + foot(d))
    for s in stays:
        d = 2
        crumbs = f'<a href="{rel(d,"")}">Úvod</a> › <a href="{rel(d,"ubytovani/")}">Ubytování</a> › {esc(s["short"])}'
        write(s["path"], head(d, f'{s["title"]} | Tipnavylety.cz', s.get("perex", ""), map=True, active="ubytovani") + detail(s, d, crumbs, kind="stay") + foot(d))

def perex_p(a):
    return f'<p class="muted">{esc(a["perex"])}</p>' if a.get("perex") else ""

def page_holiday():
    h = C["holiday"]; d = 1
    img = h["images"][0] if h["images"] else ""
    vids = "".join(f'<div class="video"><button data-yt="{v}" aria-label="Přehrát video" style="background-image:url(https://i.ytimg.com/vi/{v}/hqdefault.jpg)">▶ Přehrát video</button></div>' for v in h["videos"])
    av = [a for a in ABROAD if a["videos"] and a["videos"][0] not in h["videos"]]
    abroad = ("""<section class="sec"><div class="sec-head"><h2>Videa z cest</h2></div><div class="grid vgrid">""" + "".join(
        f'<div class="vcard"><div class="video"><button data-yt="{a["videos"][0]}" aria-label="Přehrát video: {esc(a["title"])}" '
        f'style="background-image:url(https://i.ytimg.com/vi/{a["videos"][0]}/hqdefault.jpg)">▶ Přehrát video</button></div>'
        f'<h3>{esc(a["title"])}</h3>{perex_p(a)}</div>'
        for a in av) + "</div></section>") if av else ""
    body = f"""<div class="wrap"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › Dovolená › Chorvatsko</nav>
<div class="photo hero">{img_tag(img, 'Baška Voda')}<span class="cap"><span class="tag">Chorvatsko</span><h1>Baška Voda</h1><p>{esc(h['perex'])}</p></span></div>
<div class="dbody"><article class="article">{h['html']}{vids}</article>
<aside class="aside"><h2 style="font-size:20px">Další destinace</h2><p class="muted">Sekce je připravená na další země a letoviska.</p></aside></div>{abroad}</div>"""
    write("dovolena/", head(d, "Dovolená v Chorvatsku: Baška Voda | Tipnavylety.cz", h["perex"], active="dovolena") + body + foot(d))

def page_contact():
    d = 1
    body = f"""<div class="wrap" style="max-width:820px"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › Kontakt</nav>
<h1 style="font-size:44px;margin:16px 0">Kontakt a reklama</h1>
<p>Máte tip na výlet, akci nebo ubytování? Napište nám a rádi ho zveřejníme.</p>
<p>E-mail: <a href="mailto:{esc(OPERATOR['email'])}" style="text-decoration:underline">{esc(OPERATOR['email'])}</a></p>
<table class="article" style="width:100%;border-collapse:collapse;font-size:16px"><tbody>
<tr><td style="padding:12px 0;border-bottom:1px solid var(--line)">PR článek – výlet nebo akce</td><td style="text-align:right;border-bottom:1px solid var(--line);font-weight:600">1 200 Kč</td></tr>
<tr><td style="padding:12px 0;border-bottom:1px solid var(--line)">Zápis ubytování</td><td style="text-align:right;border-bottom:1px solid var(--line);font-weight:600">800 Kč</td></tr>
<tr><td style="padding:12px 0;border-bottom:1px solid var(--line)">Bannerová reklama</td><td style="text-align:right;border-bottom:1px solid var(--line);font-weight:600">dle dohody</td></tr></tbody></table>
<h2 id="provozovatel">Provozovatel webu</h2><p>{esc(OPERATOR['name'])}<br>IČO: {esc(OPERATOR['ico'])}<br>{esc(OPERATOR['address'])}</p>
<form style="display:grid;gap:14px;margin:32px 0 64px" onsubmit="alert('Formulář zatím neodesílá – v WordPressu ho napojíme.');return false">
<label>Jméno<br><input required style="width:100%;padding:12px;border:1px solid var(--line2);border-radius:6px;font:inherit"></label>
<label>E-mail<br><input type="email" required style="width:100%;padding:12px;border:1px solid var(--line2);border-radius:6px;font:inherit"></label>
<label>Zpráva<br><textarea rows="6" required style="width:100%;padding:12px;border:1px solid var(--line2);border-radius:6px;font:inherit"></textarea></label>
<label class="small"><input type="checkbox" required> Beru na vědomí <a href="{rel(d,'ochrana-osobnich-udaju/')}" style="text-decoration:underline">zpracování osobních údajů</a> pro vyřízení dotazu.</label>
<button class="btn primary" style="justify-self:start;cursor:pointer">Odeslat</button></form></div>"""
    write("kontakt/", head(d, "Kontakt a reklama | Tipnavylety.cz", "Kontakt a ceník reklamy na Tipnavylety.cz.") + body + foot(d))

def legal_page(path, title, desc, body_html):
    d = 1
    body = f"""<div class="wrap legal"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › {esc(title)}</nav>
<h1>{esc(title)}</h1><p class="muted">Účinné od {UPDATED}</p>{body_html}</div>"""
    write(path, head(d, f"{title} | Tipnavylety.cz", desc) + body + foot(d))

def legal_texts(opf, link):
    """Právní texty; opf(key,label) vrací údaj provozovatele, link(path) odkaz."""
    out = {}
    prov = f"{opf('name','jméno nebo firma')}, IČO {opf('ico','IČO')}, se sídlem {opf('address','sídlo')}, e-mail {opf('email','e-mail')}"
    out["podminky-uziti/"] = ( "Podmínky užití", "Podmínky užití webu Tipnavylety.cz.", f"""
<h2>1. Provozovatel</h2><p>Web Tipnavylety.cz (dále „web“) provozuje {prov} (dále „provozovatel“).</p>
<h2>2. Charakter obsahu</h2><p>Web přináší tipy na výlety, ubytování a dovolenou. Informace mají pouze informativní povahu. Otevírací doby, ceny vstupného, provoz atrakcí i dostupnost ubytování se mění a určuje je provozovatel daného místa. Před cestou si je proto vždy ověřte na jeho oficiálních stránkách. Provozovatel webu neodpovídá za škodu vzniklou použitím neaktuálních nebo nepřesných údajů.</p>
<h2>3. Odkazy na jiné weby</h2><p>Web obsahuje odkazy na stránky třetích stran a vložená videa z YouTube. Za jejich obsah a zpracování osobních údajů na nich odpovídají jejich provozovatelé.</p>
<h2>4. Autorská práva</h2><p>Texty, fotografie a další obsah webu jsou chráněny autorským zákonem. Bez písemného souhlasu provozovatele je nelze kopírovat ani dále šířit, s výjimkou užití pro osobní potřebu. Část fotografií a videí poskytli provozovatelé míst nebo jiní autoři, jejichž práva zůstávají zachována.</p>
<h2>5. Ochrana obsahu</h2><p>Pokud se domníváte, že některý obsah na webu porušuje vaše práva, napište nám na {opf('email','e-mail')}. Obsah prověříme a v oprávněných případech jej bez zbytečného odkladu upravíme nebo odstraníme.</p>
<h2>6. Placené zápisy a reklama</h2><p>Placené články (PR) a zápisy ubytování jsou označeny. Podmínky a ceny jsou uvedeny na stránce <a href="{link('kontakt/')}">Kontakt a reklama</a>.</p>
<h2>7. Závěrečná ustanovení</h2><p>Tyto podmínky se řídí právem České republiky. Provozovatel je může přiměřeně měnit; aktuální znění je vždy zveřejněno na této stránce.</p>""")

    out["ochrana-osobnich-udaju/"] = ( "Ochrana osobních údajů", "Jak Tipnavylety.cz zpracovává osobní údaje.", f"""
<h2>1. Správce osobních údajů</h2><p>Správcem osobních údajů je {prov} (dále „správce“). Se všemi dotazy k ochraně osobních údajů se můžete obrátit na uvedený e-mail.</p>
<h2>2. Jaké údaje zpracováváme a proč</h2>
<ul><li><b>Kontaktní formulář a e-mail:</b> jméno, e-mailová adresa a obsah zprávy. Účel: vyřízení dotazu, zveřejnění tipu nebo objednávky reklamy. Právní základ: oprávněný zájem správce, u objednávky plnění smlouvy. Doba uložení: po dobu vyřizování a nejdéle 3 roky, u objednávek po dobu stanovenou účetními předpisy.</li>
<li><b>Technické údaje:</b> IP adresa, typ prohlížeče a čas návštěvy, které zaznamenává server hostingu. Účel: bezpečnost a provoz webu. Právní základ: oprávněný zájem. Doba uložení: zpravidla nejvýše 90 dní.</li>
<li><b>Statistika návštěvnosti:</b> web si sám počítá návštěvy, bez cookies a bez cizích služeb. Z IP adresy a typu prohlížeče vytvoří zašifrovaný otisk, který platí jen jeden den a po jeho skončení se maže. IP adresu do statistiky neukládáme. Trvale zůstávají jen denní součty: počty návštěv, navštívené stránky, weby, ze kterých lidé přišli, a poměr mobilů a počítačů. Účel: zjistit, co čtenáře zajímá, a web zlepšovat. Právní základ: oprávněný zájem.</li>
<li><b>Cookies:</b> podrobnosti najdete v <a href="{link('cookies/')}">zásadách cookies</a>. Marketingové cookies používáme jen na základě souhlasu.</li></ul>
<h2>3. Příjemci údajů</h2><p>Údaje mohou zpracovávat poskytovatel webhostingu a e-mailu jako zpracovatelé správce. Při přehrání videa se data předávají společnosti Google (YouTube). Mapy načítají podklady ze služby OpenStreetMap. Údaje neprodáváme ani nepředáváme dalším osobám, pokud to nevyžaduje zákon.</p>
<h2>4. Vaše práva</h2><p>Máte právo na přístup ke svým údajům, jejich opravu nebo výmaz, omezení zpracování, přenositelnost a právo vznést námitku proti zpracování založenému na oprávněném zájmu. Souhlas s cookies můžete kdykoli odvolat v <a href="#" data-cookie-settings>nastavení cookies</a>. Máte také právo podat stížnost u Úřadu pro ochranu osobních údajů (<a href="https://uoou.gov.cz" rel="noopener">uoou.gov.cz</a>).</p>""")

    out["cookies/"] = ( "Zásady cookies", "Jaké cookies Tipnavylety.cz používá.", f"""
<p>Cookies jsou malé soubory, které web ukládá do vašeho prohlížeče. Podobně fungují i úložiště prohlížeče (localStorage). Volbu můžete kdykoli změnit v <a href="#" data-cookie-settings>nastavení cookies</a>.</p>
<h2>Nezbytné</h2><p>Bez nich web nefunguje správně. Patří sem uložení vaší volby souhlasu s cookies (položka <code>tnv-consent</code> v prohlížeči, uchovávaná 12 měsíců). Souhlas k nim nepotřebujeme.</p>
<h2>Marketingové a obsah třetích stran</h2><p>Videa vkládáme z YouTube v režimu se zvýšenou ochranou soukromí a načítají se až po kliknutí na tlačítko přehrát. YouTube (Google) pak může ukládat vlastní cookies podle svých <a href="https://policies.google.com/privacy?hl=cs" rel="noopener">zásad ochrany soukromí</a>.</p>
<h2>Další služby</h2><p>Mapy používají podklady OpenStreetMap a písma se načítají z Google Fonts. Tyto služby při načtení vidí vaši IP adresu, cookies však neukládají.</p>
<h2>Jak cookies spravovat</h2><p>Cookies můžete také smazat nebo zablokovat v nastavení svého prohlížeče. Zablokování nezbytných cookies může omezit funkce webu.</p>""")
    return out

def page_legal():
    for path, (title, desc, html_) in legal_texts(op, lambda x: rel(1, x)).items():
        legal_page(path, title, desc, html_)

def page_map():
    d = 1
    body = f"""<div class="wrap"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › Mapa výletů</nav>
<h1 style="font-size:40px;margin:12px 0 16px">Mapa výletů</h1>
<div style="height:72vh;min-height:480px;border-radius:6px;overflow:hidden;margin-bottom:48px" data-map="{pins(trips, d)}"></div></div>"""
    write("mapa/", head(d, "Mapa výletů | Tipnavylety.cz", "Všechny tipy na výlet na jedné mapě.", map=True) + body + foot(d))

def page_search():
    d = 1
    idx = [{"t": t["title"], "u": t["path"], "r": t["region"], "i": t["img"], "c": CAT_SHORT[t["cat"]]} for t in trips] + \
          [{"t": s["title"], "u": s["path"], "r": "Ubytování", "i": s["img"], "c": "Ubytování"} for s in stays]
    os.makedirs(f"{OUT}/assets", exist_ok=True)
    open(f"{OUT}/assets/search-index.js", "w", encoding="utf-8").write("window.TNV_INDEX=" + json.dumps(idx, ensure_ascii=False) + ";")
    body = f"""<div class="wrap"><nav class="crumbs"><a href="{rel(d,'')}">Úvod</a> › Hledat</nav>
<h1 style="font-size:40px;margin:12px 0">Výsledky hledání</h1><p class="muted" id="sinfo"></p><div class="grid" id="sres" style="margin-bottom:56px"></div></div>
<script src="{rel(d,'assets/search-index.js')}"></script>
<script>
(function(){{var q=(new URLSearchParams(location.search).get('q')||'').trim();document.getElementById('q').value=q;
function n(s){{return s.toLowerCase().normalize('NFD').replace(/[\\u0300-\\u036f]/g,'')}}
var w=n(q).split(/\\s+/).filter(Boolean),res=window.TNV_INDEX.filter(function(x){{var h=n(x.t+' '+x.r+' '+x.c);return w.length&&w.every(function(k){{return h.indexOf(k)>=0}})}});
document.getElementById('sinfo').textContent=q?('Hledáno „'+q+'“: '+res.length+' výsledků'):'Zadejte, co hledáte.';
document.getElementById('sres').innerHTML=res.map(function(x){{return '<a class="item" href="../'+x.u+'index.html"><span class="img">'+(x.i?'<img loading="lazy" alt="" src="'+x.i+'">':'')+'</span><span class="label">'+x.c+'</span><b>'+x.t.replace(/</g,'&lt;')+'</b><span class="small muted">'+x.r+'</span></a>'}}).join('');}})();
</script>"""
    write("hledat/", head(d, "Hledat | Tipnavylety.cz", "") + body + foot(d))

def redirects():
    rows = [(t["old_url"].replace("https://www.tipnavylety.cz", ""), "/" + t["path"]) for t in trips]
    rows += [(s["old_url"].replace("https://www.tipnavylety.cz", ""), "/" + s["path"]) for s in stays]
    for r_old, r_new in [("praha-vylety", "praha"), ("stredni-cechy-vylety", "stredni-cechy"), ("jizni-cechy-vylety", "jizni-cechy"),
                         ("zapadni-cechy-vylety", "zapadni-cechy"), ("severni-cechy-vylety", "severni-cechy"),
                         ("vychodni-cechy-vylety", "vychodni-cechy"), ("jizni-morava-vylety", "jizni-morava"), ("severni-morava-vylety", "severni-morava")]:
        rows.append((f"/kam-na-vylet/{r_old}/", f"/kam-na-vylet/{r_new}/"))
        for c in ("vylety-zabava-atrakce-pro-deti", "hrady-zamky-tvrze-rozhledny", "jeskyne-muzea-vystavy"):
            rows.append((f"/kam-na-vylet/{r_old}/{c}/", f"/kam-na-vylet/{r_new}/"))
    rows += [("/ubytovani-po-cr/", "/ubytovani/"), ("/ubytovani-po-cr-penziony-hotely-residence-a-apartmany/", "/ubytovani/"),
             ("/dovolena-chorvatsko/", "/dovolena/"), ("/napiste-nam/", "/kontakt/"), ("/home/", "/")]
    # Extra zprávy: na novém webu nebudou, adresy mají vracet 410 Gone (zmizí z vyhledávačů)
    if os.path.exists("data/smazat-extra-zpravy.csv"):
        with open("data/smazat-extra-zpravy.csv", encoding="utf-8") as f:
            rows += [(r["adresa"].replace("https://www.tipnavylety.cz", ""), "410") for r in csv.DictReader(f, delimiter=";")]
        rows.append(("/extra-zpravy/", "410"))
    with open("data/redirects.csv", "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f); w.writerow(["source", "target"]); w.writerows(rows)

def export_wp(path="wordpress/plugins/tipnavylety-import/data/content.json"):
    """Data pro import do WordPressu (plugin tipnavylety-import)."""
    def item_of(t, kind):
        return {"kind": kind, "title": t["title"], "slug": t["slug"], "old_url": t.get("old_url", ""),
                "kraj": t.get("region_slug", ""), "kategorie": t.get("cat", "") if kind == "vylet" else "",
                "temata": t.get("topics", []) if kind == "vylet" else [], "flags": t.get("flags", []),
                "perex": t.get("perex", ""), "html": t["html"], "contacts": t.get("contacts", {}),
                "geo": t.get("geo"), "videos": t.get("videos", []), "season": t.get("season", ""),
                "closed": bool(t.get("closed")), "pics": norm_pics(t.get("pics", [])), "video_tip": bool(t.get("video_tip"))}
    def norm_pics(pics):
        # Webnode má stejné fotky jako náhled (small_…) i v plné velikosti: ponechat jen plnou, bez duplicit
        from urllib.parse import unquote
        out, seen = [], set()
        for u in pics:
            u = u.replace("/small_", "/")
            k = unquote(u)
            if k not in seen:
                seen.add(k); out.append(u)
        return out
    sc = lambda key, label: f'[tnv_provozovatel pole="{key}"]'
    legal = [{"slug": k.strip("/"), "title": v[0], "desc": v[1], "html": v[2]}
             for k, v in legal_texts(sc, lambda x: "/" + x).items()]
    hol = C["holiday"]
    data = {
        "regions": [{"slug": k, "name": v, "intro": REGION_INTRO[k]} for k, v in REGIONS.items()],
        "categories": [{"slug": k, "name": v, "short": CAT_SHORT[k]} for k, v in CATS.items()],
        "topics": [{"slug": k, "name": v[0], "icon": v[1]} for k, v in TOPICS.items()],
        "trips": [item_of(t, "vylet") for t in trips],
        "stays": [item_of(x, "ubytovani") for x in stays],
        "holiday": {"title": "Baška Voda", "perex": hol["perex"], "html": hol["html"], "images": hol["images"],
                    "videos": hol["videos"],
                    "abroad": [{"title": a["title"], "perex": a.get("perex", ""), "video": a["videos"][0]}
                               for a in ABROAD if a["videos"] and a["videos"][0] not in hol["videos"]]},
        "legal": legal,
        "featured": {"hero": [x["slug"] for x in [find(s_) for s_ in ["hrad-karlstejn", "petrinska-rozhledna", "chynovska-jeskyne", "aquapark-tabor", "cd-muzeum-luzna"]] if x],
                     "popular": [x["slug"] for x in [find(s_) for s_ in ["hrad-krivoklat", "bobova-draha-lipno", "jeskyne-konepruske", "botanicka-zahrada-hl-m-prahy", "zoo-", "hrad-kokorin", "dinopark", "aquapalace"]] if x]},
    }
    # WordPress ořezává pomlčky na koncích slugů – sjednotit, ať sedí odkazy i přesměrování
    wps = lambda x: re.sub(r"-{2,}", "-", x).strip("-")
    for it in data["trips"] + data["stays"]:
        it["slug"] = wps(it["slug"])
    data["featured"] = {k: [wps(x) for x in v] for k, v in data["featured"].items()}
    os.makedirs(os.path.dirname(path), exist_ok=True)
    json.dump(data, open(path, "w", encoding="utf-8"), ensure_ascii=False)
    with open("data/redirects.csv", encoding="utf-8") as fi, open("wordpress/themes/tipnavylety/inc/redirects.csv", "w", encoding="utf-8") as fo:
        for line in fi:
            src, _, tgt = line.rstrip("\n").partition(",")
            if tgt.startswith("/") and tgt.strip("/"):
                tgt = "/" + "/".join(wps(x) for x in tgt.strip("/").split("/")) + "/"
            fo.write(f"{src},{tgt}\n")
    for f in ("style.css", "app.js"):
        shutil.copy(f"src/assets/{f}", f"wordpress/themes/tipnavylety/assets/{f}")
    print("export pro WordPress:", len(data["trips"]), "výletů,", len(data["stays"]), "ubytování")

if __name__ == "__main__":
    if os.path.exists(OUT): shutil.rmtree(OUT)
    shutil.copytree("src/assets", f"{OUT}/assets")
    page_home(); page_regions()
    for k in REGIONS: page_region(k)
    page_topics(); page_trips(); page_stays(); page_holiday(); page_contact(); page_legal(); page_map(); page_search(); redirects()
    if os.path.isdir("wordpress/themes/tipnavylety"): export_wp()
    n = sum(len(f) for _, _, f in os.walk(OUT))
    print("souborů:", n)
