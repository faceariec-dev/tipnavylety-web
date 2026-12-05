"""Převede stažené recepty (recepty/raw) na čistá data: recepty/recepty.json.

Každý recept: název, kategorie, štítky, úvod, ingredience (případně ve
skupinách), postup po krocích, tipy, zdroj, fotky, videa a vyčištěné HTML.
"""
import gzip, json, os, re, sys
from bs4 import BeautifulSoup

sys.path.insert(0, os.path.dirname(__file__))
from parse import parse_detail, text  # noqa: E402

ING = re.compile(r"^(ingredience|suroviny|potřebujeme|potřebné suroviny|na \w+ potřebujeme|budeme potřebovat|"
                 r"seznam surovin|co potřebujeme)", re.I)
STEP = re.compile(r"^(příprava|postup|způsob přípravy|jak na to|pracovní postup|návod)", re.I)
TIP = re.compile(r"^(tip|rada|vendy tip|náš tip|poznámka)", re.I)
SRC = re.compile(r"^(zdroj|recept( poskytl| je z| převzat)|autor)", re.I)
QTY = re.compile(r"^\s*(\d|½|¼|¾|hrst|špetk|lžíc|lžič|kousek|trochu|sůl|pepř|dle chuti|podle chuti)", re.I)

CATEGORY_NAMES = {
    "polevky": "Polévky", "salaty": "Saláty", "drubezi-maso": "Drůbeží maso", "ryby": "Ryby",
    "bramborova-jidla": "Bramborová jídla", "lusteniny": "Luštěniny", "koktejly": "Koktejly",
    "na-grilu": "Na grilu", "vanocni-cukrovi": "Vánoční cukroví", "vegetarianske-jidla": "Vegetariánská jídla",
    "dezerty-a-dorty": "Dezerty a dorty", "grilovani-grily": "Grilování", "testoviny": "Těstoviny",
    "danky-mnamky-hlavni-jidla": "Hlavní jídla",
}


NONRECIPE = re.compile(r"fotogalerie|foto |photography|cestopis|restaurace|hrad|tvrz|zámk|skanzen|zoo,|"
                       r"amazing|vyhlídka|přehrada|knihovn|vápenka|panská skála|kamzíci|pražírna|dangerous", re.I)
GUESS = [
    ("Koktejly", r"koktejl|kokteil|drink|likér|punč|limonád|smoothie|lady|kava|káva|čaj\b|mojito|grog"),
    ("Vánoční cukroví", r"cukroví|vánoč|linecké|vanilkov|rohlíčky|perníčk|pracičk|kokosky|vosí hnízd|rumové kuličky|věneč"),
    ("Polévky", r"polévk|polevk|vývar|gulášovka|kulajd|zelňačk|česnečk|boršč|bramborač"),
    ("Saláty", r"salát"),
    ("Těstoviny", r"těstovin|špaget|lasagn|nudl|penne|gnocchi|rizot"),
    ("Ryby", r"ryb|losos|kapr|pstruh|amur|treska|tuňák|filé|krevet"),
    ("Luštěniny", r"čočk|fazol|hrách|hrachov|cizrn"),
    ("Na grilu", r"gril|pljeskavic|ćevap|čevap|špíz"),
    ("Drůbeží maso", r"kuř|krůt|kachn|husa|husí|drůbež"),
    ("Bramborová jídla", r"brambor|bramboráky|knedl|halušk|šišk"),
    ("Dezerty a dorty", r"dort|koláč|buchta|buchty|štrúdl|štrudl|řez|muffin|sušenk|perník|bábovk|cheesecake|tiramisu|"
                        r"dezert|krém|pudink|palačink|lívan|vdolk|záviny|roláda|cupcake|zmrzlin|napoleon|větrník|"
                        r"šlehačk|jablk|tvaroh"),
    ("Vegetariánská jídla", r"zeleninov|cuketa|cuket|lilek|houb|sýr|vegetar|špenát|dýně|dýňov"),
]


def heading_text(el):
    """Text, pokud prvek funguje jako nadpis (h2/h3, nebo krátký tučný odstavec)."""
    if el.name in ("h2", "h3"):
        return text(el)
    if el.name == "p":
        t = text(el)
        b = el.find(["strong", "b"])
        if b and len(t) < 70 and len(text(b)) >= 0.7 * len(t):
            return t
    return ""


def split_sentences(t):
    return [s.strip() for s in re.split(r"(?<=[.!?])\s+(?=[A-ZÁČĎÉĚÍŇÓŘŠŤÚŮÝŽ])", t) if s.strip()]


def structure(html):
    soup = BeautifulSoup(html, "html.parser")
    intro, groups, steps, tips, source = [], [], [], [], ""
    mode, cur = "intro", None
    for el in soup.find_all(["h2", "h3", "p", "ul", "ol", "table"], recursive=False) or soup.find_all(recursive=False):
        h = heading_text(el).rstrip(":").strip()
        t = text(el)
        if not t:
            continue
        if h and ING.search(h):
            mode = "ing"; cur = {"name": "", "items": []}; groups.append(cur)
            rest = re.sub(r"^[^:]*:\s*", "", t) if ":" in t and len(t) > len(h) + 2 else ""
            if rest: cur["items"].append(rest)
            continue
        if h and STEP.search(h):
            mode = "step"; continue
        if TIP.search(t):
            tips.append(t); continue
        if SRC.search(t) or re.search(r"facebook|instagram", str(el), re.I) and len(t) < 200:
            source = source or t; continue
        if mode == "ing":
            if el.name in ("ul", "ol"):
                cur["items"] += [text(li) for li in el.find_all("li") if text(li)]
            elif el.name == "table":
                cur["items"] += [text(tr) for tr in el.find_all("tr") if text(tr)]
            elif h and not QTY.search(h):
                # podnadpis skupiny („Na těsto“, „Na krém“)
                cur = {"name": h, "items": []}; groups.append(cur)
            elif len(t) < 160 or QTY.search(t):
                lines = [x.strip() for x in el.get_text("\n").split("\n") if x.strip()]
                cur["items"] += lines if len(lines) > 1 else [t]
            else:
                mode = "step"; steps += split_sentences(t) if len(t) > 600 else [t]
        elif mode == "step":
            if el.name in ("ul", "ol"):
                steps += [text(li) for li in el.find_all("li") if text(li)]
            elif not h:
                steps.append(t)
        else:
            if el.name in ("ul", "ol") and not intro:
                # recept bez nadpisu: první seznam bývají ingredience
                groups.append({"name": "", "items": [text(li) for li in el.find_all("li") if text(li)]})
                mode = "step"
            else:
                intro.append(t)
    groups = [g for g in groups if g["items"]]
    return intro, groups, steps, tips, source


def main():
    m = json.load(open("recepty/manifest.json", encoding="utf-8"))
    out, skipped, seen = [], [], set()
    for r in m["recipes"]:
        if r["url"] in seen: continue
        seen.add(r["url"])
        if not r.get("raw"): continue
        html = gzip.open(f"recepty/raw/{r['raw']}.html.gz").read().decode("utf-8", "replace")
        d = parse_detail(html, r["url"])
        intro, groups, steps, tips, source = structure(d["html"])
        pics = ([d["lead"]] if d.get("lead") else []) + [g for g in d["gallery"] if g != d.get("lead")] + \
               [i for i in d["images"] if i not in d["gallery"] and i != d.get("lead")]
        tags = [t for t in d["tags"] if t.strip().upper() != d["title"].strip().upper()]
        cats = [CATEGORY_NAMES.get(c.split("/")[0], c) for c in r["categories"]
                if not c.startswith(("productscbm", "recepty"))]
        for t in tags:
            base = re.split(r"\s+[-–]\s+", t)[0].strip()
            if base and base not in cats and (base in CATEGORY_NAMES.values() or " - " in t):
                cats.append(base)
        n_ing = sum(len(g["items"]) for g in groups)
        if (NONRECIPE.search(d["title"] + " " + " ".join(tags)) and n_ing < 3) or (n_ing < 2 and not steps):
            skipped.append(d["title"]); continue
        cats = [c for c in cats if c in CATEGORY_NAMES.values()]
        if not cats:
            low = d["title"].lower()
            for cat, pat in GUESS:
                if re.search(pat, low):
                    cats = [cat]; break
            else:
                cats = ["Hlavní jídla"]
        out.append({
            "title": d["title"], "slug": d["slug"], "old_url": r["url"],
            "categories": cats, "tags": tags, "intro": "\n\n".join(intro), "ingredients": groups, "steps": steps,
            "tips": tips, "source": source, "images": pics, "videos": d["videos"], "html": d["html"],
            "parsed_ok": bool(groups and steps),
        })
    json.dump(out, open("recepty/recepty.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    ok = sum(r["parsed_ok"] for r in out)
    json.dump(skipped, open("recepty/vynechane-stranky.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    print("vynecháno (nejsou recepty):", len(skipped))
    print(f"receptů: {len(out)}, s ingrediencemi i postupem: {ok}, fotek: {sum(len(r['images']) for r in out)}")


if __name__ == "__main__":
    main()
