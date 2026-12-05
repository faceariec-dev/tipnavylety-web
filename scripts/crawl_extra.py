"""Doplňkové stažení: ubytování (detaily + stránkování) a dovolená.
Ukládá do data/raw a zapisuje data/manifest-extra.json."""
import gzip, hashlib, json, re, time
from urllib.parse import urljoin, urlparse, urldefrag
import requests
from bs4 import BeautifulSoup

BASE = "https://www.tipnavylety.cz"
s = requests.Session(); s.headers["User-Agent"] = "Mozilla/5.0 (compatible; tipnavylety-migrace/1.0)"
saved, report = {}, {}

def norm(u):
    u = urldefrag(urljoin(BASE + "/", u))[0]
    return re.sub(r"\?mobileVersion=\d", "", u)

def get(u):
    if u in saved: return saved[u][1]
    time.sleep(0.7)
    r = s.get(u, timeout=30)
    report[u] = r.status_code
    if r.status_code != 200: return None
    name = hashlib.sha1(u.encode()).hexdigest()[:16]
    with gzip.open(f"data/raw/{name}.html.gz", "wb") as f: f.write(r.content)
    saved[u] = (name, r.text)
    return r.text

def main_links(html, pat):
    soup = BeautifulSoup(html, "html.parser")
    main = soup.select_one("main") or soup
    out = []
    for a in main.find_all("a", href=True):
        u = norm(a["href"])
        if urlparse(u).netloc == "www.tipnavylety.cz" and re.search(pat, u) and u not in out: out.append(u)
    return out

stays, listing_pages, queue = [], [], [BASE + "/ubytovani-po-cr/", BASE + "/ubytovani-po-cr-penziony-hotely-residence-a-apartmany/"]
while queue:
    u = queue.pop(0)
    if u in listing_pages: continue
    listing_pages.append(u)
    html = get(u)
    if not html: continue
    for it in main_links(html, r"/products/[^/]+/$"):
        if it not in stays: stays.append(it)
    for p in main_links(html, r"/ubytovani[^/]*/(productscbm|newscbm)_\d+/\d+/$"):
        if p not in listing_pages: queue.append(p)
for u in stays: get(u)
json.dump({"listing_pages": listing_pages, "stays": [{"url": u, "raw": saved.get(u, (None,))[0]} for u in stays],
           "saved": {u: v[0] for u, v in saved.items()}, "report": report},
          open("data/manifest-extra.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("ubytování:", len(stays), "stránek výpisu:", len(listing_pages))
