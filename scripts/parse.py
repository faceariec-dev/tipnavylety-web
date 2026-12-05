"""Převede stažené HTML ze starého webu na čistá data: data/content.json."""
import gzip, json, re, unicodedata, html as htmlmod
from urllib.parse import unquote
from bs4 import BeautifulSoup, NavigableString, Comment

CDN = "https://5ac99d7762.clvaw-cdnwnd.com/705a1a1df90c4fa411183b028bf14b43/"
REGION_SLUG = {"Praha": "praha", "Střední Čechy": "stredni-cechy", "Jižní Čechy": "jizni-cechy",
               "Západní Čechy": "zapadni-cechy", "Severní Čechy": "severni-cechy",
               "Východní Čechy": "vychodni-cechy", "Jižní Morava": "jizni-morava", "Severní Morava": "severni-morava"}
CAT_KEY = {"Atrakce pro děti, cyklo, lázně, zoo": "atrakce",
           "Hrady, zámky, tvrze a rozhledny": "hrady",
           "Jeskyně, muzea a výstavy": "muzea"}
DECOR = re.compile(r"(vstupne|oteviraci|otev%C3%ADrac|kontakt|adresa|mapa|number_|historie|cenik|ceník|"
                   r"provozni|doba|okruh|prohlidk|trasa|info|banner|nadpis|line|logo)", re.I)
KEEP_TAGS = {"p", "h2", "h3", "strong", "b", "em", "i", "ul", "ol", "li", "table", "thead", "tbody", "tr",
             "td", "th", "blockquote", "img", "a", "br"}
WEB_SKIP = ("tipnavylety.cz", "google.", "youtube.", "youtu.be", "facebook.", "twitter.", "vimeo.",
            "addthis", "mapy.cz", "seznam.cz/mapy", "instagram.")


def raw(name):
    return gzip.open(f"data/raw/{name}.html.gz").read().decode("utf-8", "replace")


def slug_from_url(u):
    return u.rstrip("/").split("/")[-1]


def full_img(src):
    src = src.replace("system_preview_detail_", "").replace("system_preview_", "")
    if src.startswith("/"):
        src = "https://www.tipnavylety.cz" + src
    return src


def text(el):
    return re.sub(r"\s+", " ", el.get_text(" ", strip=True)).strip()


def parse_map(src):
    m = re.search(r"!2d(-?\d+\.\d+)!3d(-?\d+\.\d+)", src)
    if m: return {"lat": float(m.group(2)), "lng": float(m.group(1))}
    m = re.search(r"[?&](?:ll|q|center)=(-?\d+\.\d+),\s*(-?\d+\.\d+)", src)
    if m: return {"lat": float(m.group(1)), "lng": float(m.group(2))}
    m = re.search(r"!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)", src)
    if m: return {"lat": float(m.group(1)), "lng": float(m.group(2))}
    return None


def is_decor(img):
    src = img.get("src", "")
    st = img.get("style", "") + " h=" + str(img.get("height", ""))
    h = re.search(r"height:\s*(\d+)px", st) or re.search(r"h=(\d+)", st)
    if h and int(h.group(1)) <= 60: return True
    w = re.search(r"width:\s*(\d+)px", st)
    if w and int(w.group(1)) <= 60: return True
    fname = unquote(src.rsplit("/", 1)[-1]).lower()
    return bool(DECOR.search(fname)) and not re.search(r"\d{3,}", fname.split(".")[0][-6:] or "")


def clean_content(div, out):
    for bad in div.select("script, style, #cke_pastebin, [id^=cke_]"):
        bad.decompose()
    for c in div.find_all(string=lambda s: isinstance(s, Comment)):
        c.extract()
    for fr in div.find_all("iframe"):
        src = fr.get("src", "")
        ym = re.search(r"youtube(?:-nocookie)?\.com/embed/([\w-]{6,})", src)
        vm = re.search(r"player\.vimeo\.com/video/(\d+)", src)
        if ym and ym.group(1) not in out["videos"]: out["videos"].append(ym.group(1))
        elif vm: out["vimeo"].append(vm.group(1))
        elif "google" in src and "map" in src and not out["geo"]:
            out["geo"] = parse_map(src); out["map_src"] = src
        fr.decompose()
    for img in div.find_all("img"):
        if is_decor(img):
            img.decompose(); continue
        src = full_img(img.get("src", ""))
        if src and src not in out["images"]:
            out["images"].append(src)
        img.attrs = {"src": src, "alt": img.get("alt", "") or out["title"], "loading": "lazy"}
    # nadpisy uvnitř obsahu
    for h in div.find_all(["h1"]): h.name = "h2"
    for h in div.find_all(["h4", "h5", "h6"]): h.name = "h3"
    # rozbalit nepotřebné obaly a vyčistit atributy
    for el in list(div.find_all(True)):
        if el.name not in KEEP_TAGS:
            el.unwrap(); continue
        if el.name == "a":
            href = el.get("href", "")
            el.attrs = {"href": href} if href else {}
            if href.startswith("http") and "tipnavylety.cz" not in href:
                el.attrs.update({"rel": "noopener", "target": "_blank"})
        elif el.name in ("td", "th"):
            el.attrs = {k: v for k, v in el.attrs.items() if k in ("colspan", "rowspan")}
        elif el.name != "img":
            el.attrs = {}
    # nadpisy "Mapa – …" bez mapy pryč, prázdné odstavce pryč
    for h in div.find_all(["h2", "h3"]):
        if re.match(r"^\s*mapa\b", text(h), re.I) or not text(h): h.decompose()
    changed = True
    while changed:
        changed = False
        for el in div.find_all(["p", "strong", "em", "b", "i", "blockquote", "li", "ul", "ol"]):
            if not text(el) and not el.find("img"):
                el.decompose(); changed = True
    for br in div.find_all("br"):
        nxt = br.next_sibling
        if nxt is None or (isinstance(nxt, NavigableString) and not nxt.strip() and nxt.next_sibling is None):
            br.decompose()
    html = div.decode_contents()
    html = html.replace("\xa0", " ")
    html = re.sub(r"\n\s*\n+", "\n", html).strip()
    return html


def find_contacts(div):
    info = {}
    for tr in div.find_all("tr"):
        cells = tr.find_all(["td", "th"])
        if len(cells) < 2: continue
        k = text(cells[0]).upper().rstrip(":")
        v = text(cells[1])
        if not v: continue
        if "ADRESA" in k and "address" not in info: info["address"] = v
        elif ("TELEFON" in k or k.startswith("TEL")) and "phone" not in info: info["phone"] = v
        elif ("E-MAIL" in k or "EMAIL" in k) and "email" not in info: info["email"] = v
        elif k in ("WEB", "WWW", "WEBOVÉ STRÁNKY", "INTERNET") and "web" not in info:
            a = cells[1].find("a", href=True); info["web"] = a["href"] if a else v
    if "address" not in info:
        m = re.search(r"ADRESA:?\s*([^\n]{5,120}?\d{3}\s?\d{2}[^\n,]{0,40})", text(div))
        if m: info["address"] = m.group(1).strip(" :")
    if "web" not in info:
        for a in div.find_all("a", href=True):
            h = a["href"]
            if h.startswith("http") and not any(x in h for x in WEB_SKIP):
                info["web"] = h; break
    return info


def perex_of(div):
    for p in div.find_all("p"):
        t = text(p)
        if len(t) > 60:
            t = t if len(t) < 230 else t[:230].rsplit(" ", 1)[0] + "…"
            return t
    return ""


def parse_detail(html, url):
    soup = BeautifulSoup(html, "html.parser")
    art = soup.select_one("article.widget-product-detail") or soup.select_one("main article")
    title = text(art.find("h1")) if art and art.find("h1") else text(soup.title).split("::")[0].strip()
    out = {"title": title, "old_url": url, "slug": slug_from_url(url), "images": [], "videos": [], "vimeo": [],
           "geo": None, "gallery": []}
    lead = art.select_one(".product-image img") if art else None
    if lead:
        out["lead"] = full_img(lead.get("src", ""))
    content = art.select_one(".product-content") if art else None
    if content is None:
        content = art.select_one(".widget-content") if art else soup.select_one("main")
    raw_text = text(content)
    out["contacts"] = find_contacts(content)
    out["perex"] = perex_of(content)
    out["html"] = clean_content(content, out)
    if not out["geo"]:
        for fr in soup.select("main iframe"):
            src = fr.get("src", "")
            if "google" in src and "map" in src:
                out["geo"] = parse_map(src)
                if out["geo"]: break
    for ph in soup.select(".widget-gallery .photo img"):
        src = full_img(ph.get("src", ""))
        if src not in out["gallery"]: out["gallery"].append(src)
    tags = [text(a) for a in soup.select(".rbcTags a[rel=tag]")]
    out["tags"] = tags
    low = (title + " " + raw_text[:400]).lower()
    out["closed"] = bool(re.search(r"trvale (uzav|zru)|byl[ao]? (uzav|zru)|ukončen[ao]? provoz|zrušen[oa]?\b|^zrušeno", low))
    out["words"] = len(raw_text.split())
    return out


def main():
    m = json.load(open("data/manifest.json"))
    trips = []
    for t in m["trips"]:
        d = parse_detail(raw(t["raw"]), t["url"])
        d["region"] = t["region"]; d["region_slug"] = REGION_SLUG[t["region"]]
        d["category"] = t["category"]; d["cat"] = CAT_KEY[t["category"]]
        trips.append(d)
    stays = []
    try:
        mx = json.load(open("data/manifest-extra.json"))
        for st in mx["stays"]:
            if st.get("raw") and re.search(r"pension|penzion|apartm|hotel|ubytov|chata|chalup|residence", st["url"]):
                d = parse_detail(raw(st["raw"]), st["url"]); stays.append(d)
    except FileNotFoundError:
        pass
    # Dovolená
    dov = BeautifulSoup(raw(m["saved"]["https://www.tipnavylety.cz/dovolena-chorvatsko/"]), "html.parser")
    col = dov.select_one("main .column") or dov.select_one("main")
    holiday = {"images": [], "videos": [], "vimeo": [], "geo": None, "title": "Baška Voda"}
    arts = col.select("article") or [col]
    body = arts[0].select_one(".widget-content") or arts[0]
    holiday["perex"] = perex_of(body)
    holiday["html"] = clean_content(body, holiday)
    json.dump({"trips": trips, "stays": stays, "holiday": holiday}, open("data/content.json", "w", encoding="utf-8"),
              ensure_ascii=False, indent=1)
    print("výlety", len(trips), "ubytování", len(stays))
    print("s GPS", sum(1 for t in trips if t["geo"]), "zavřené", sum(1 for t in trips if t["closed"]),
          "s videem", sum(1 for t in trips if t["videos"]), "bez fotky", sum(1 for t in trips if not (t.get("lead") or t["images"])))
    print("adresa", sum(1 for t in trips if t["contacts"].get("address")), "web", sum(1 for t in trips if t["contacts"].get("web")))


if __name__ == "__main__":
    main()
