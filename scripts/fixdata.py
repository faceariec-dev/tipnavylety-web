"""Úpravy přeneseného obsahu před generováním webu.

1. Z článků odstraní ceníky a otevírací doby (zastarávají, viz audit),
   z odstraněného textu si zapamatuje sezónu („duben – říjen“).
2. Opraví odkazy na weby míst podle kontroly v data/sources.json:
   přestěhované weby nahradí novou adresou, podvodné odkazy odstraní.
"""
import json, os, re
from urllib.parse import urlparse

from bs4 import BeautifulSoup, NavigableString

MON = r"(?:led|úno|ún|bře|dub|kvě|čer|srp|zář|říj|lis|pro)\w*"
SEASON = re.compile(rf"(?:od\s+)?({MON})\s*(?:[-–]|až|do)\s*(?:do\s+)?({MON})", re.I)
MONTHS = ["leden", "únor", "březen", "duben", "květen", "červen", "červenec", "srpen", "září", "říjen", "listopad", "prosinec"]
PRICE = re.compile(r"\d\s*(?:Kč|KČ|kč|,-|,–|korun)|\bzdarma\b|\bvstupné\b|\bceník|\bjízdné", re.I)
HOURS = re.compile(r"\d{1,2}[:.]\d{2}\s*(?:hod\.?)?\s*(?:[-–]|do)\s*\d{1,2}[:.]\d{2}|"
                   r"\b(?:od\s+)?\d{1,2}\s*(?:[-–]|do)\s*\d{1,2}\s*hod|otevírací dob|provozní dob|otevřeno|zavřeno|"
                   r"zavírací den|\b(?:po|út|st|čt|pá|so|ne)\s*[-–]\s*(?:po|út|st|čt|pá|so|ne)\b|"
                   r"\b(?:pondělí|úterý|středa|čtvrtek|pátek|sobota|neděle)\b", re.I)
HEAD = re.compile(r"otevírací|provozní doba|vstupné|ceník|cena|ceny|jízdné|vstup\b|"
                  r"aktuální a podrobnější|akuální a podrobnější", re.I)
STALE = re.compile(r"\bnově otevřen\w*|\bletošní\w*|\bletos\b", re.I)
BAD_HOSTS = ("coinmate.io", "turistickamapa.cz")


def month_idx(word):
    w = word.lower()
    if w.startswith(("červenc", "července")): return 6
    if w.startswith("čer"): return 5
    for i, name in enumerate(MONTHS):
        if name[:3] == w[:3] or (i == 1 and w.startswith("ún")): return i
    return None


def season_of(text):
    """Sezóna z odstraněného textu: od nejdřívějšího do nejpozdějšího zmíněného měsíce."""
    if not SEASON.search(text): return ""
    idx = [month_idx(m.group(0)) for m in re.finditer(rf"\b{MON}", text, re.I)]
    idx = [i for i in idx if i is not None]
    if len(idx) < 2: return ""
    lo, hi = min(idx), max(idx)
    if hi - lo >= 10 or hi == lo: return ""
    return f"{MONTHS[lo]} až {MONTHS[hi]}"


def is_heading(el):
    if el.name in ("h2", "h3", "h4"): return True
    if el.name == "p":
        t = el.get_text(" ", strip=True)
        strong = el.find(["strong", "b"])
        return bool(strong) and len(t) < 60 and strong.get_text(strip=True) and \
            len(strong.get_text(strip=True)) >= len(t) * 0.6
    return False


def info_like(el):
    t = el.get_text(" ", strip=True)
    return bool(PRICE.search(t) or HOURS.search(t))


def strip_info(html_text):
    soup = BeautifulSoup(html_text, "html.parser")
    removed = []
    def drop(el):
        removed.append(el.get_text(" ", strip=True)); el.decompose()
    # 1) souhrnná tabulka „NÁZEV MÍSTA“ na konci (duplikuje kontakty vpravo)
    for tb in soup.find_all("table"):
        if re.search(r"NÁZEV MÍSTA|WEB MÍSTA|ADRESA:", tb.get_text(" "), re.I):
            drop(tb)
    # 2) sekce pod nadpisem „Otevírací doba / Vstupné / Ceník“
    for h in list(soup.find_all(["h2", "h3", "h4", "p"])):
        if getattr(h, "decomposed", False): continue
        if not h.parent or not is_heading(h) or not HEAD.search(h.get_text(" ", strip=True)): continue
        nxt = h.find_next_sibling()
        drop(h)
        while nxt is not None:
            if nxt.find("img") or nxt.name == "img" or nxt.find("iframe"): break
            if is_heading(nxt) and not HEAD.search(nxt.get_text(" ", strip=True)): break
            t = nxt.get_text(" ", strip=True)
            if nxt.name in ("table", "ul", "ol") or not t or info_like(nxt) or len(t) < 80:
                n2 = nxt.find_next_sibling(); drop(nxt); nxt = n2
            else:
                break
    # 3) zbylé tabulky s cenami nebo časy
    for tb in soup.find_all("table"):
        if info_like(tb): drop(tb)
    # 4) krátké odstavce a položky s cenou nebo hodinami; v dlouhých jen věty
    for el in soup.find_all(["p", "li"]):
        if el.find("img") or el.find("iframe"): continue
        t = el.get_text(" ", strip=True)
        if not info_like(el) and not STALE.search(t): continue
        if len(t) < 220 and (PRICE.search(t) or HOURS.search(t)):
            drop(el); continue
        for node in el.find_all(string=True):
            s = str(node)
            parts = re.split(r"(?<=[.!?])\s+", s)
            keep = [p for p in parts if not (PRICE.search(p) and re.search(r"\d", p)) and not HOURS.search(p)
                    and not STALE.search(p)]
            if len(keep) != len(parts):
                removed.append(" ".join(p for p in parts if p not in keep))
                node.replace_with(NavigableString(" ".join(keep)))
    # 4b) cokoli dalšího s konkrétním časem nebo cenou (i mimo odstavce)
    STRICT = re.compile(r"\d{1,2}[:.]\d{2}\s*(?:hod\.?)?\s*(?:[-–]|do)\s*\d{1,2}[:.]\d{2}|\d\s*(?:Kč|KČ|kč|,-|,–)")
    for node in list(soup.find_all(string=STRICT)):
        parts = re.split(r"(?<=[.!?])\s+", str(node))
        keep = [p for p in parts if not STRICT.search(p)]
        removed.append(str(node))
        node.replace_with(NavigableString(" ".join(keep)))
    # 5) prázdné zbytky
    for el in soup.find_all(["p", "li", "ul", "ol", "h2", "h3", "strong", "em"]):
        if not el.get_text(strip=True) and not el.find(["img", "iframe"]):
            el.decompose()
    return str(soup), season_of(" ".join(removed))


def root(url):
    u = urlparse(url)
    return f"{u.scheme}://{u.netloc}/"


def load_sources(path="data/sources.json"):
    if not os.path.exists(path): return {}
    return {s["slug"]: s for s in json.load(open(path, encoding="utf-8"))}


def fix_links(t, src):
    """Vrátí (nový web nebo '', poznámka). Upraví i odkazy v textu."""
    c = t.setdefault("contacts", {})
    old = c.get("web", "").strip()
    if not old or not src:
        return
    st, fin = src.get("status"), src.get("final") or ""
    new = old
    if any(b in fin for b in BAD_HOSTS):
        new = ""
    elif src.get("moved") and fin:
        new = re.sub(r"/(de|en)/?$", "/", fin)
    elif st == 404 or (src.get("parked_hint") and "nenalezena" in str(src.get("parked_hint")).lower()):
        new = root(fin or old)
    elif src.get("parked_hint"):
        new = ""
    if new == old: return
    c["web"] = new
    t["web_fixed"] = "removed" if not new else "changed"
    oh = urlparse(old if old.startswith("http") else "http://" + old).netloc.replace("www.", "")
    soup = BeautifulSoup(t["html"], "html.parser")
    for a in soup.find_all("a", href=True):
        if oh and oh in a["href"]:
            if new:
                a["href"] = new
                if oh in a.get_text(): a.string = re.sub(r"^https?://(www\.)?", "", new).rstrip("/")
            else:
                a.unwrap()
    t["html"] = str(soup)
