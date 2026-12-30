#!/usr/bin/env python3
"""Projde všechny výlety a ubytování na živém webu a zkontroluje jejich oficiální weby.
Výstup: kontrola-odkazu.csv (název, stránka, web, stav, cílová adresa, poznámka)."""
import concurrent.futures as cf, csv, re, socket, sys, urllib.parse, urllib.request, ssl, html

WEB = sys.argv[1] if len(sys.argv) > 1 else "https://www.tipnavylety.cz"
UA = {"User-Agent": "Mozilla/5.0 (kontrola odkazu tipnavylety.cz)", "Accept-Language": "cs,en;q=0.8"}
CTX = ssl.create_default_context()
ZNAKY = [
    (r"dom[eé]na .{0,40}(na prodej|je volná|k prodeji)|domain (is )?for sale|buy this domain|this domain (may be|is) for sale|parked|parkovan", "doména na prodej / parkovaná"),
    (r"ukon[čc]il[ia]? (svou )?[čc]innost|ukon[čc]en[ií] [čc]innosti|trvale (uzav[řr]en|zav[řr]en)|definitivn[ěe] (uzav[řr]|zav[řr])|permanently closed|nav[žz]dy zav[řr]", "text o ukončení činnosti"),
    (r"account suspended|website (is )?(expired|suspended)|tato str[aá]nka neexistuje|webhosting .{0,30}(vypr|zru[šs])", "web zrušený / vypršel"),
]

def get(url, timeout=20, limit=300000):
    req = urllib.request.Request(url, headers=UA)
    with urllib.request.urlopen(req, timeout=timeout, context=CTX) as r:
        return r.status, r.geturl(), r.read(limit).decode("utf-8", "replace")

def sitemap_urls():
    out = []
    _, _, idx = get(WEB + "/wp-sitemap.xml")
    for sm in re.findall(r"<loc>([^<]+)</loc>", idx):
        if re.search(r"posts-(vylet|ubytovani)-\d+\.xml", sm):
            _, _, x = get(sm)
            out += re.findall(r"<loc>([^<]+)</loc>", x)
    return out

def detail(url):
    try:
        _, _, h = get(url)
    except Exception as e:
        return {"stranka": url, "nazev": "", "web": "", "chyba_stranky": str(e)[:80]}
    t = re.search(r"<h1[^>]*>(.*?)</h1>", h, re.S)
    w = re.search(r'<a class="btn" href="([^"]+)" rel="noopener" target="_blank">Oficiální web', h)
    zav = "ano" if "trvale uzavřené" in h or "trvale u" in h.lower() and "zavřen" in h.lower() else ""
    return {"stranka": url, "nazev": html.unescape(re.sub("<[^>]+>", "", t.group(1)).strip()) if t else "",
            "web": html.unescape(w.group(1)) if w else "", "uz_oznaceno_zavrene": zav}

def check(web):
    if not web:
        return {"stav": "bez webu"}
    host = urllib.parse.urlsplit(web).hostname or ""
    try:
        socket.getaddrinfo(host, 443)
    except Exception:
        return {"stav": "NEEXISTUJE (doména nemá DNS)"}
    try:
        st, final, body = get(web)
    except urllib.error.HTTPError as e:
        return {"stav": f"CHYBA HTTP {e.code}", "cil": web}
    except Exception as e:
        # zkusit http, pokud https selhalo kvůli certifikátu
        if web.startswith("https://"):
            try:
                st, final, body = get("http://" + web[8:])
            except Exception as e2:
                return {"stav": "NEDOSTUPNÝ", "pozn": str(e2)[:90]}
        else:
            try:
                st, final, body = get("https://" + web[7:])
            except Exception:
                return {"stav": "NEDOSTUPNÝ", "pozn": str(e)[:90]}
    pozn = []
    fh = (urllib.parse.urlsplit(final).hostname or "").removeprefix("www.")
    if fh and fh != host.removeprefix("www."):
        pozn.append("přesměrováno na jinou doménu")
    low = body.lower()
    for rx, txt in ZNAKY:
        if re.search(rx, low):
            pozn.append(txt)
    if len(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body))) < 300:
        pozn.append("skoro prázdná stránka")
    return {"stav": "OK" if not pozn else "ZKONTROLOVAT", "cil": final, "pozn": "; ".join(pozn)}

def main():
    urls = sitemap_urls()
    print("stránek:", len(urls), flush=True)
    with cf.ThreadPoolExecutor(12) as ex:
        rows = list(ex.map(detail, urls))
    with cf.ThreadPoolExecutor(16) as ex:
        for r, c in zip(rows, ex.map(lambda r: check(r.get("web", "")), rows)):
            r.update(c)
    rows.sort(key=lambda r: ({"NEEXISTUJE (doména nemá DNS)": 0, "NEDOSTUPNÝ": 1}.get(r.get("stav", ""), 2 if r.get("stav", "").startswith("CHYBA") else 3 if r.get("stav") == "ZKONTROLOVAT" else 5), r.get("nazev", "")))
    keys = ["stav", "nazev", "stranka", "web", "cil", "pozn", "uz_oznaceno_zavrene", "chyba_stranky"]
    with open("kontrola-odkazu.csv", "w", newline="", encoding="utf-8-sig") as f:
        w = csv.DictWriter(f, keys, extrasaction="ignore", delimiter=";"); w.writeheader(); w.writerows(rows)
    from collections import Counter
    for k, v in Counter(r.get("stav", "") for r in rows).most_common():
        print(f"{v:5}  {k}")
    print("=== PROBLÉMY ===")
    for r in rows:
        if r.get("stav") not in ("OK", "bez webu"):
            print(" | ".join(str(r.get(k, "")) for k in ("stav", "nazev", "stranka", "web", "cil", "pozn")))

main()
