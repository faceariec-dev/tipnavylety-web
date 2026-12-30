#!/usr/bin/env python3
"""Pro každý výlet s oficiálním webem najde na tom webu stránku s otevírací dobou / ceníkem.
Vypíše řádky „NALEZENO <slug> <url> <skóre> <co obsahuje>“ a souhrn."""
import concurrent.futures as cf, html, re, sys, urllib.parse, urllib.request, ssl

WEB = sys.argv[1] if len(sys.argv) > 1 else "https://www.tipnavylety.cz"
UA = {"User-Agent": "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/120 Safari/537.36", "Accept-Language": "cs,en;q=0.8"}
CTX = ssl.create_default_context()
KLIC = [  # (regex na text odkazu nebo adresu, váha)
    (r"oteví?rac[ií]\s*(doba|hodiny|doby)|oteviraci-?dob|otevreno|oteviraci", 6),
    (r"provozn[ií]\s*(doba|doby|hodiny)|provozni-?dob", 6),
    (r"vstupn[eé]|vstupenk|ceník|cenik|ceny\b|ceny-|price|tickets?|admission", 4),
    (r"opening|hours|navštivte|navstivte|pro\s*návštěvník|pro-navstevniky|visit|informace\s*pro|praktick", 3),
    (r"prohlídk|prohlidk|trasy|okruh", 1),
]
OBSAH_CAS = re.compile(r"\b([01]?\d|2[0-3])[:.][0-5]\d\s*[–\-—]\s*([01]?\d|2[0-3])[:.][0-5]\d|\b(po|út|ut|st|čt|ct|pá|pa|so|ne)\w*\s*[–\-—]\s*(po|út|st|čt|pá|so|ne)", re.I)
OBSAH_CENA = re.compile(r"\d[\d\s]*\s*(kč|,-)", re.I)
SPAT = re.compile(r"\.(pdf|jpe?g|png|zip|docx?)$|facebook|instagram|youtube|mailto:|tel:|javascript:|#$", re.I)

def get(url, timeout=20, limit=600000):
    req = urllib.request.Request(url, headers=UA)
    with urllib.request.urlopen(req, timeout=timeout, context=CTX) as r:
        return r.geturl(), r.read(limit).decode("utf-8", "replace")

def zkus(url):
    try:
        return get(url)
    except Exception:
        if url.startswith("http://"):
            try:
                return get("https://" + url[7:])
            except Exception:
                return None
        return None

def sitemap_urls():
    out = []
    _, idx = get(WEB + "/wp-sitemap.xml")
    for sm in re.findall(r"<loc>([^<]+)</loc>", idx):
        if re.search(r"posts-(vylet|ubytovani)-\d+\.xml", sm):
            _, x = get(sm)
            out += re.findall(r"<loc>([^<]+)</loc>", x)
    return out

def oficialni_web(url):
    r = zkus(url)
    if not r:
        return None
    w = re.search(r'<a class="btn" href="([^"]+)" rel="noopener" target="_blank">Oficiální web', r[1])
    return (url.rstrip("/").split("/")[-1], html.unescape(w.group(1))) if w else None

def text(h):
    h = re.sub(r"(?is)<(script|style|noscript)[^>]*>.*?</\1>", " ", h)
    return html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", h)))

def obsah(h):
    t = text(h)
    c, p = len(OBSAH_CAS.findall(t)), len(OBSAH_CENA.findall(t))
    return c, p

def najdi(slug, web):
    r = zkus(web)
    if not r:
        return (slug, web, None, 0, "web nedostupný")
    final, h = r
    host = urllib.parse.urlsplit(final).hostname or ""
    base_host = host.removeprefix("www.")
    # pokud odkaz už vede na podstránku (ne na úvod), a obsahuje časy, nech ho
    path = urllib.parse.urlsplit(final).path.strip("/")
    c0, p0 = obsah(h)
    kand = {}
    for m in re.finditer(r'<a\s[^>]*href=["\']([^"\'#]+)["\'][^>]*>(.*?)</a>', h, re.I | re.S):
        href, lab = m.group(1).strip(), text(m.group(2)).strip()[:80]
        if SPAT.search(href):
            continue
        u = urllib.parse.urljoin(final, href)
        uh = (urllib.parse.urlsplit(u).hostname or "").removeprefix("www.")
        if uh != base_host:
            continue
        s = 0
        for rx, w in KLIC:
            if re.search(rx, lab, re.I):
                s += w
            if re.search(rx, urllib.parse.unquote(u), re.I):
                s += w * 0.7
        if s > 0 and u.rstrip("/") != final.rstrip("/"):
            kand[u] = max(kand.get(u, 0), s)
    best = None
    for u, s in sorted(kand.items(), key=lambda x: -x[1])[:5]:
        rr = zkus(u)
        if not rr:
            continue
        c, p = obsah(rr[1])
        skore = s + min(c, 6) * 2 + min(p, 6)
        if c == 0 and p == 0:
            continue
        if not best or skore > best[1]:
            best = (rr[0], skore, f"časů {c}, cen {p}")
    if best and best[1] >= 8:
        return (slug, web, best[0], best[1], best[2])
    if path and (c0 >= 2 or p0 >= 2):
        return (slug, web, None, 0, f"odkaz už vede na podstránku (časů {c0}, cen {p0})")
    return (slug, web, None, 0, f"nenalezeno (úvod: časů {c0}, cen {p0})")

def main():
    urls = sitemap_urls()
    with cf.ThreadPoolExecutor(12) as ex:
        webs = [x for x in ex.map(oficialni_web, urls) if x]
    print("míst s webem:", len(webs), flush=True)
    with cf.ThreadPoolExecutor(12) as ex:
        res = list(ex.map(lambda a: najdi(*a), webs))
    n = 0
    for slug, web, u, s, pozn in sorted(res):
        if u:
            n += 1
            print(f"NALEZENO\t{slug}\t{u}\t{s:.0f}\t{pozn}\t{web}")
        else:
            print(f"NIC\t{slug}\t{web}\t{pozn}")
    print("nalezeno:", n, "z", len(res))

main()
