"""Stáhne články s videi ze sekcí starého webu (výpisy /news/ s YouTube):
města a hrady, cyklovýlety, cestopisy a anglická videa.
Ukládá surové HTML do data/raw a seznam do data/manifest-videos.json."""
import gzip, hashlib, json, re, sys, time
from urllib.parse import urljoin, urlparse, urldefrag
import requests
from bs4 import BeautifulSoup

BASE = "https://www.tipnavylety.cz"
DELAY = float(sys.argv[1]) if len(sys.argv) > 1 else 0.7
SECTIONS = {
    "mesta": "/kam-na-vylet/vylety-videa-mesta-hrady-a-zamky/",
    "cyklo": "/kam-na-vylet/cyklovylety-a-cyklostezky-videa/",
    "cestopisy": "/vylety-cestopisy-clanky-a-videa/",
    "english": "/english-castle-videos-from-czech-republic/",
}
s = requests.Session(); s.headers["User-Agent"] = "Mozilla/5.0 (compatible; tipnavylety-migrace/1.0)"
saved, report = {}, {}

def norm(u):
    u = urldefrag(urljoin(BASE + "/", u))[0]
    return re.sub(r"\?.*$", "", u)

def get(u, save=False):
    time.sleep(DELAY)
    try:
        r = s.get(u, timeout=30)
    except Exception:
        report[u] = "error"; return None
    report[u] = r.status_code
    if r.status_code != 200: return None
    if save:
        name = hashlib.sha1(u.encode()).hexdigest()[:16]
        with gzip.open(f"data/raw/{name}.html.gz", "wb") as f: f.write(r.content)
        saved[u] = name
    return r.text

def links(html, pat):
    soup = BeautifulSoup(html, "html.parser")
    main = soup.select_one("main") or soup
    out = []
    for a in main.find_all("a", href=True):
        u = norm(a["href"])
        if urlparse(u).netloc == "www.tipnavylety.cz" and re.search(pat, u) and u not in out: out.append(u)
    return out

items = {}
for key, path in SECTIONS.items():
    queue, seen = [BASE + path], []
    while queue:
        u = queue.pop(0)
        if u in seen: continue
        seen.append(u)
        html = get(u)
        if not html: continue
        for it in links(html, r"/(news|products)/[^/]+/$"):
            items.setdefault(it, {"url": it, "sections": []})
            if key not in items[it]["sections"]: items[it]["sections"].append(key)
        for p in links(html, re.escape(path) + r"newscbm_\d+/\d+/$"):
            if p not in seen and p not in queue: queue.append(p)
    print(key, "výpisů", len(seen), "článků celkem", len(items), flush=True)
for u, it in items.items():
    get(u, save=True); it["raw"] = saved.get(u)
json.dump({"items": list(items.values()), "report": report},
          open("data/manifest-videos.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("hotovo", len(items))
