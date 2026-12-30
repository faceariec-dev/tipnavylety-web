#!/usr/bin/env python3
"""Ověří, že videa z YouTube u výletů a ubytování pořád existují a jdou vložit do stránky."""
import json, urllib.request, urllib.error, concurrent.futures as cf, collections
w = json.load(open("wordpress/plugins/tipnavylety-import/data/content.json"))
kde = collections.defaultdict(list)
for t in w["trips"] + w["stays"]:
    for v in t.get("videos") or []:
        kde[v].append(t["slug"])
def st(v):
    u = "https://www.youtube.com/oembed?format=json&url=https://www.youtube.com/watch?v=" + v
    try:
        with urllib.request.urlopen(urllib.request.Request(u, headers={"User-Agent": "Mozilla/5.0"}), timeout=20) as r:
            return v, r.status
    except urllib.error.HTTPError as e:
        return v, e.code
    except Exception as e:
        return v, "chyba"
res = dict(cf.ThreadPoolExecutor(8).map(st, kde))
print("videí:", len(res), collections.Counter(res.values()))
print("=== NEFUNKČNÍ ===")
for v, s in sorted(res.items(), key=lambda x: kde[x[0]][0]):
    if s != 200:
        print("VIDEO\t%s\t%s\t%s" % (v, s, " ".join(kde[v])))
