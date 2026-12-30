#!/usr/bin/env python3
"""Projde všechny výlety a ubytování na živém webu a zkontroluje fotky v galerii i v textu.
Vypíše stránky, kde se fotka nenačte, vede mimo web (Webnode), nebo galerie chybí."""
import concurrent.futures as cf, re, ssl, sys, urllib.request, html, collections, urllib.parse
WEB = sys.argv[1] if len(sys.argv) > 1 else "https://www.tipnavylety.cz"
UA = {"User-Agent": "Mozilla/5.0 (kontrola galerii tipnavylety.cz)"}
CTX = ssl.create_default_context()
def get(u, t=25, lim=600000, pokus=0):
    try:
        return _get(u, t, lim)
    except urllib.error.HTTPError as e:
        if e.code in (429, 503) and pokus < 6:
            import time; time.sleep(5 * (pokus + 1)); return get(u, t, lim, pokus + 1)
        raise
def _get(u, t, lim):
    with urllib.request.urlopen(urllib.request.Request(u, headers=UA), timeout=t, context=CTX) as r:
        return r.status, r.read(lim).decode("utf-8", "replace")
import time
def stav(u, pokus=0):
    u = urllib.parse.quote(u, safe=":/?&=%#~+")
    try:
        req = urllib.request.Request(u, headers=UA, method="HEAD")
        with urllib.request.urlopen(req, timeout=20, context=CTX) as r:
            ct = r.headers.get("Content-Type", "")
            return r.status if ct.startswith("image") else "neni-obrazek:" + ct[:20]
    except urllib.error.HTTPError as e:
        if e.code in (429, 503) and pokus < 6:
            time.sleep(4 * (pokus + 1)); return stav(u, pokus + 1)
        return e.code
    except Exception as e: return "chyba:" + type(e).__name__
def sitemap():
    out = []; _, idx = get(WEB + "/wp-sitemap.xml")
    for sm in re.findall(r"<loc>([^<]+)</loc>", idx):
        if re.search(r"posts-(vylet|ubytovani|clanek)-\d+\.xml", sm):
            out += re.findall(r"<loc>([^<]+)</loc>", get(sm)[1])
    return out
def page(u):
    try: _, h = get(u)
    except Exception as e: return u, None, str(e)[:60]
    g = re.search(r'<div class="gallery">(.*?)</div>', h, re.S)
    lb = [html.unescape(x) for x in re.findall(r'<a href="([^"]+)" data-lb', h)]
    art = re.search(r'<div class="article[^"]*">(.*?)<aside', h, re.S)
    body = art.group(1) if art else ""
    imgs = [html.unescape(x) for x in re.findall(r'<img[^>]+src="([^"]+)"', body)]
    gimgs = [html.unescape(x) for x in re.findall(r'<img[^>]+src="([^"]+)"', g.group(1))] if g else []
    odkazy = re.findall(r'href="([^"]*(?:fotogaleri|album|photogallery|galerie)[^"]*)"', body, re.I)
    return u, {"lb": lb, "gimgs": gimgs, "imgs": imgs, "odkazy": odkazy, "lbjs": "app.js" in h}, ""
urls = sitemap(); print("stránek:", len(urls), flush=True)
res = list(cf.ThreadPoolExecutor(2).map(page, urls))
vsechny = collections.defaultdict(set)
for u, d, e in res:
    if not d: continue
    for k in ("lb", "gimgs", "imgs"):
        for x in d[k]: vsechny[urllib.parse.urljoin(u, x)].add(u)
bez0 = [u for u, d, e in res if d is not None and not d["lb"]]
print("=== BEZ GALERIE ===")
for u in bez0:
    d = dict((x[0], x[1]) for x in res)[u]
    print("BEZ\t" + u.replace(WEB, "") + "\tfotek_v_textu=%d" % len(d["imgs"]))
import os
if os.environ.get("JEN_BEZ"): sys.exit(0)
print("obrázků k ověření:", len(vsechny), flush=True)
st = dict(zip(vsechny, cf.ThreadPoolExecutor(4).map(stav, list(vsechny))))
hosts = collections.Counter(urllib.parse.urlsplit(x).netloc for x in vsechny)
print("hostitelé obrázků:", hosts.most_common(8))
print("stavy:", collections.Counter(str(v) for v in st.values()).most_common(10))
bez = [u for u, d, e in res if d is not None and not d["lb"]]
print("stránek bez galerie:", len(bez))
print("=== PROBLÉMY ===")
for u, d, e in res:
    if e: print("STRANKA\t" + u + "\t" + e); continue
    spatne = [x for x in set(d["lb"] + d["gimgs"] + d["imgs"]) if st.get(urllib.parse.urljoin(u, x)) != 200]
    cizi = [x for x in set(d["lb"] + d["gimgs"] + d["imgs"]) if "tipnavylety.cz" not in urllib.parse.urljoin(u, x)]
    if spatne or cizi or d["odkazy"]:
        print("\t".join([u.replace(WEB, ""), "nefunkcni=%d/%d" % (len(spatne), len(set(d["lb"] + d["gimgs"] + d["imgs"]))),
              "cizi=%d" % len(cizi), "odkazy=" + " ".join(d["odkazy"][:3])[:150],
              (spatne[:1] or [""])[0][:100] + " " + str(st.get(urllib.parse.urljoin(u, (spatne[:1] or [""])[0]), ""))]))
