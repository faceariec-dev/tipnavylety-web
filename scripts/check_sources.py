"""Ověří oficiální weby míst z přeneseného obsahu (data/content.json).

Pro každý výlet s webem zjistí, zda web funguje, kam přesměrovává, zda
nehlásí uzavření nebo prodej domény. Stáhne i podstránky s ceníkem
a otevírací dobou a uloží jejich text do data/sources/<slug>.txt.gz,
aby šlo údaje porovnat s článkem. Výstup: data/sources.json.
Běží v GitHub Actions (workflow "Crawl", script=check_sources.py).
"""
import gzip, json, os, re, sys, time
from concurrent.futures import ThreadPoolExecutor
from urllib.parse import urljoin, urlparse

import requests
from bs4 import BeautifulSoup

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0 Safari/537.36")
OUT = "data/sources"
os.makedirs(OUT, exist_ok=True)

INFO = re.compile(r"cen[ií]k|vstupn|otev[ií]rac|n[aá]v[sš]t[eě]vn[ií] doba|"
                  r"pro n[aá]v[sš]t[eě]vn|prohl[ií]dk|info", re.I)
CLOSED = re.compile(r"trvale (uzav[rř]|zav[rř])|ukon[cč]il[aoiy]? (provoz|[cč]innost)|"
                    r"provoz (byl )?ukon[cč]en|definitivn[eě] (uzav|zav)", re.I)
PARKED = re.compile(r"dom[eé]na (je )?na prodej|domain (is )?for sale|"
                    r"this domain|parkovan[aá] dom[eé]na|dom[eé]na .{0,30}registrov[aá]na|"
                    r"str[aá]nka nenalezena|webhosting", re.I)


def get(s, url):
    r = s.get(url, timeout=20, allow_redirects=True)
    enc = r.encoding if r.encoding and r.encoding.lower() != "iso-8859-1" else r.apparent_encoding
    r.encoding = enc
    return r


def text_of(html):
    soup = BeautifulSoup(html, "html.parser")
    for t in soup(["script", "style", "noscript", "svg"]):
        t.decompose()
    return soup, re.sub(r"\s+", " ", soup.get_text(" ")).strip()


def check(trip):
    url = trip["contacts"].get("web", "").strip()
    rec = {"slug": trip["slug"], "title": trip["title"], "web": url}
    if not url:
        rec["status"] = "no_web"
        return rec
    if not url.startswith("http"):
        url = "http://" + url
    s = requests.Session()
    s.headers.update({"User-Agent": UA, "Accept-Language": "cs,en;q=0.5"})
    try:
        r = get(s, url)
    except Exception as e:
        rec.update(status="error", error=type(e).__name__)
        return rec
    rec.update(status=r.status_code, final=r.url,
               moved=urlparse(r.url).netloc.replace("www.", "") != urlparse(url).netloc.replace("www.", ""))
    soup, txt = text_of(r.text)
    rec["closed_hint"] = (CLOSED.search(txt) or [None])[0]
    rec["parked_hint"] = (PARKED.search(txt[:3000]) or [None])[0] if len(txt) < 3000 else None
    parts = ["## " + r.url + "\n" + txt[:15000]]
    host = urlparse(r.url).netloc
    seen = {r.url}
    links = []
    for a in soup.find_all("a", href=True):
        lab = (a.get_text(" ") + " " + a["href"]).strip()
        u = urljoin(r.url, a["href"]).split("#")[0]
        if urlparse(u).netloc == host and u not in seen and INFO.search(lab):
            seen.add(u)
            links.append(u)
    rec["info_pages"] = links[:3]
    for u in links[:3]:
        try:
            rr = get(s, u)
            if rr.ok and "html" in rr.headers.get("content-type", ""):
                parts.append("## " + u + "\n" + text_of(rr.text)[1][:15000])
        except Exception:
            pass
        time.sleep(0.5)
    with gzip.open(f"{OUT}/{trip['slug']}.txt.gz", "wt", encoding="utf-8") as f:
        f.write("\n\n".join(parts))
    return rec


def main():
    c = json.load(open("data/content.json", encoding="utf-8"))
    items = c["trips"] + c.get("stays", [])
    items = [t for t in items if t.get("slug")]
    for t in items:
        t.setdefault("contacts", {})
    with ThreadPoolExecutor(8) as ex:
        res = list(ex.map(check, items))
    json.dump(res, open("data/sources.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    from collections import Counter
    print(Counter(str(r["status"]) for r in res))


if __name__ == "__main__":
    main()
