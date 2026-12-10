"""Převede články s videi (data/manifest-videos.json) na tipy: data/videos.json.

Sekce „Města, hrady a zámky“, „Cyklovýlety“ a „Cestopisy“. Anglická videa
a zábavná videa se nepřevádějí. Zahraniční cestopisy jdou na stránku Dovolená.
Kraj a místo pro mapu určuje tabulka níže (pro města z názvu článku),
souřadnice doplní scripts/geocode.py do data/geo-cache.json.
"""
import gzip, json, os, re, sys
from bs4 import BeautifulSoup

sys.path.insert(0, os.path.dirname(__file__))
from parse import parse_detail, clean_content, text, slug_from_url  # noqa: E402

REG = {"jizni cechy": "Jižní Čechy", "jižní čechy": "Jižní Čechy", "západní čechy": "Západní Čechy",
       "zapadocesky kraj": "Západní Čechy", "západočeský kraj": "Západní Čechy",
       "severní čechy": "Severní Čechy", "východní čechy": "Východní Čechy", "střední čechy": "Střední Čechy",
       "jižní morava": "Jižní Morava", "severní morava": "Severní Morava", "praha": "Praha"}

# slug: (kategorie, kraj, dotaz pro mapu, nový název) ; kategorie "abroad" = Dovolená, "skip" = vynechat
MANUAL = {
    "cyklotrasa-hostka-polepy-kresice": ("cyklo", "Severní Čechy", "Hoštka", None),
    "cyklotrasa-ceskokamenicko": ("cyklo", "Severní Čechy", "Česká Kamenice", "Cyklotrasa Českokamenicko"),
    "cyklostezka-lipno-frymburk": ("cyklo", "Jižní Čechy", "Frymburk, okres Český Krumlov", None),
    "cyklostezka-varhany": ("cyklo", "Severní Čechy", "Kadaň", None),
    "cyklostezka-becva": ("cyklo", "Severní Morava", "Valašské Meziříčí", None),
    "ustecky-kraj-cyklostezky": ("cyklo", "Severní Čechy", "Ústí nad Labem", "Cyklostezky Ústeckého kraje"),
    "cyklotoulky-spindleruv-mlyn": ("cyklo", "Východní Čechy", "Špindlerův Mlýn", None),
    "cyklotoulky-z-vrchlabi": ("cyklo", "Východní Čechy", "Vrchlabí", None),
    "kam-jedes-na-dobroty-do-mikulova": ("cyklo", "Jižní Morava", "Mikulov", "Na kole za dobrotami do Mikulova"),
    "cyklotrasa-ceskosaske-svycarsko": ("cyklo", "Severní Čechy", "Hřensko", "Cyklotrasa Českosaské Švýcarsko"),
    "cyklovylet-s-detmi-sasko": ("cyklo", "Severní Čechy", "Bad Schandau", "Cyklovýlet s dětmi do Saska"),
    "cyklotrasa-klasterec-nad-ohri-kadan-rokle": ("cyklo", "Severní Čechy", "Klášterec nad Ohří", None),
    "na-kole-za-vinem-cyklotrasa-modre-hory-a-podluzi": ("cyklo", "Jižní Morava", "Velké Bílovice", None),
    "cyklotrasa-horni-podluzi-jiretin-pod-jedlovou-dolni-podluzi": ("cyklo", "Severní Čechy", "Jiřetín pod Jedlovou", None),
    "cyklotrasa-chribska-stara-hospoda-jetrichovice": ("cyklo", "Severní Čechy", "Jetřichovice", None),
    "cyklotrasa-decinsky-sneznik-konigstein": ("cyklo", "Severní Čechy", "Děčínský Sněžník", None),
    "labska-stezka-ceske-stredohori": ("cyklo", "Severní Čechy", "Litoměřice", "Labská stezka – České středohoří"),
    "kam-jedes-z-hodonina-do-mikulcic": ("cyklo", "Jižní Morava", "Mikulčice", "Na kole z Hodonína do Mikulčic"),
    "kam-jedes-najit-soutok-moravy-a-dyje": ("cyklo", "Jižní Morava", "Lanžhot", "Na kole k soutoku Moravy a Dyje"),
    "kam-jedes-kolem-novych-mlynu-na-kole": ("cyklo", "Jižní Morava", "Pasohlávky", "Na kole kolem Nových mlýnů"),
    "cyklovylet-ledec-nad-sazavou-stvoridla-svetla-nad-sazavou": ("cyklo", "Východní Čechy", "Ledeč nad Sázavou", "Cyklovýlet Ledeč nad Sázavou – Stvořidla – Světlá nad Sázavou"),
    "cyklovylet-z-prahy-do-celakovic": ("cyklo", "Střední Čechy", "Čelákovice", "Cyklovýlet z Prahy do Čelákovic (32 km)"),
    # cestopisy
    "na-spaciru-muzeum-historickych-americkych-automobilu": ("skip", None, None,  "Muzeum historických amerických automobilů"),
    "cyklotoulky-z-vrchlabi-2015": ("skip", None, None, None),
    "tip-na-vylet-adrspach": ("atrakce", "Východní Čechy", "Adršpach", "Adršpašské skály"),
    "cyklotrasy-018-javorniky-2": ("cyklo", "Severní Morava", "Velký Javorník", "Cyklotrasa Javorníky – vzhůru na Velký Javorník"),
    "baska-voda-croatia-chorvatsko-tip-na-dovolenou": ("abroad", None, None, "Baška Voda, Chorvatsko"),
    "dva-v-jednom-meste-ceskolipsko": ("mesta", "Severní Čechy", "Česká Lípa", "Českolipsko – dva v jednom městě"),
    "old-istanbul-the-bosphorus-in-4k-ultra-hd": ("abroad", None, None, "Istanbul a Bospor"),
    "zoo-zlin": ("atrakce", "Jižní Morava", "Zoo Zlín Lešná", "ZOO Zlín – Lešná"),
    "na-spaciru-medvedarium-beroun": ("atrakce", "Střední Čechy", "Medvědárium Beroun", "Medvědárium Beroun"),
    "obce-kokorinska": ("mesta", "Střední Čechy", "Kokořín", "Obce Kokořínska"),
    "muzeum-mestske-hromadne-dopravy-v-praze": ("skip", None, None, None),
    "tip-na-vylet-prirodni-labyrint-v-brandyse-nad-orlici": ("atrakce", "Východní Čechy", "Brandýs nad Orlicí", "Přírodní labyrint v Brandýse nad Orlicí"),
    "tip-na-vylet-krizova-cesta": ("skip", None, None, None),
    "tip-na-vylet-tercino-udoli": ("atrakce", "Jižní Čechy", "Terčino údolí", "Terčino údolí"),
    "tip-na-vylet-zumberk": ("hrady", "Jižní Čechy", "Žumberk, Trhové Sviny", "Tvrz Žumberk"),
    "tip-na-vylet-borovansko": ("mesta", "Jižní Čechy", "Borovany", "Borovansko"),
    "hrad-loket": ("hrady", "Západní Čechy", "Hrad Loket", "Hrad Loket"),
    "hrad-castle-pernstejn-1080p-cz": ("hrady", "Jižní Morava", "Hrad Pernštejn", "Hrad Pernštejn"),
    "lednicko-valticky-areal-zajimavy-tip-na-vylet-": ("hrady", "Jižní Morava", "Lednice", "Lednicko-valtický areál"),
    "na-spaciru-zamek-bruntal": ("hrady", "Severní Morava", "Zámek Bruntál", "Zámek Bruntál"),
    "na-spaciru-vyroba-cokolady": ("skip", None, None, None),
    "na-spaciru-zeleznicni-muzeum-luzna": ("skip", None, None, None),
    "cyklotrasa-libochovice-budyne-nad-ohri-steakgrill": ("cyklo", "Severní Čechy", "Libochovice", "Cyklotrasa Libochovice – Budyně nad Ohří"),
    "5-nejrychlejsich-vlaku-sveta": ("skip", None, None, None),
    "nejkrasnejsi-mista-sveta-recke-ostrovy": ("abroad", None, None, "Řecké ostrovy"),
    "na-spaciru-tachovsky-zamek": ("hrady", "Západní Čechy", "Tachov", "Zámek Tachov"),
    "kam-jedes-z-olesnice-do-kunstatu": ("cyklo", "Jižní Morava", "Kunštát", "Na kole z Olešnice do Kunštátu"),
    "na-spaciru-eiffelova-vez": ("abroad", None, None, "Eiffelova věž, Paříž"),
    "na-spaciru-benatky-venice": ("abroad", None, None, "Benátky"),
    "kam-jedes-za-tajemstvim-lichtenstejnu": ("hrady", "Jižní Morava", "Valtice", "Za tajemstvím Lichtenštejnů"),
}
ALIAS = {"labska-stezka-ceske-stredohori1": "cyklotoulky-z-vrchlabi-2015",  # duplicita Českokamenicka
         "a34-kam-jedes-kolem-novych-mlynu-na-kole": "kam-jedes-kolem-novych-mlynu-na-kole",
         "cyklovylet-ledec-nad-sazavou-stvoridla-svetla-nad-sazavou-vylet-cca-35-km": "cyklovylet-ledec-nad-sazavou-stvoridla-svetla-nad-sazavou",
         "cyklovylet-z-prahy-do-celakovic-trasa-meri-32-km": "cyklovylet-z-prahy-do-celakovic",
         "cyklotrasy-018-javorniky-2-vzhuru-na-velky-javornik": "cyklotrasy-018-javorniky-2",
         "lednicko-valticky-areal-zajimavy-tip-na-vylet": "lednicko-valticky-areal-zajimavy-tip-na-vylet-",
         "a5-nejrychlejsich-vlaku-sveta": "5-nejrychlejsich-vlaku-sveta"}
# stejná místa, která už na webu jsou: jen přidat video k existujícímu výletu
MERGE = {"zamek-veltrusy-stredni-cechy": "Zámek Veltrusy", "hrad-trosky": "Státní Hrad Trosky",
         "na-spaciru-medvedarium-beroun": "Medvědárium Beroun", "hrad-loket": "Hrad Loket - královský",
         "hrad-castle-pernstejn-1080p-cz": "Státní hrad Pernštejn", "na-spaciru-zamek-bruntal": "Zámek Bruntál",
         "lednicko-valticky-areal-zajimavy-tip-na-vylet": "Zámek Lednice"}
MESTA_CAT = {"hrad-zubstejn-vychodni-cechy-vysocina": "hrady", "chram-v-panenskem-tynci-stredni-cechy": "hrady",
             "zamek-veltrusy-stredni-cechy": "hrady", "zamek-nelahozeves-stredni-cechy": "hrady"}


def article_parts(html, url):
    soup = BeautifulSoup(html, "html.parser")
    art = soup.select_one("article.widget-article-detail")
    title = text(art.find("h1")) if art.find("h1") else text(soup.title)
    body = art.select_one(".article-content, .widget-content, .text") or art
    for x in body.select("h1, .rbcTags, .tags, .back, .date, time, .article-date, .rbcBookmarks"):
        x.decompose()
    out = {"title": title, "old_url": url, "slug": slug_from_url(url), "images": [], "videos": [], "vimeo": [],
           "geo": None, "gallery": []}
    out["html"] = clean_content(body, out)
    tags = [text(a) for a in soup.select(".rbcTags a[rel=tag]")]
    return out, tags


def clean_html(h):
    soup = BeautifulSoup(h, "html.parser")
    for el in soup.find_all(["p", "h2", "h3"]):
        t = text(el)
        if re.match(r"^(štítky|zpět|\d{2}\.\d{2}\.\d{4})", t, re.I) or t in ("Zpět",):
            el.decompose()
    return str(soup).strip()


def perex(h):
    for p in BeautifulSoup(h, "html.parser").find_all("p"):
        t = text(p)
        if len(t) > 60: return t if len(t) < 230 else t[:230].rsplit(" ", 1)[0] + "…"
    return ""


def main():
    m = json.load(open("data/manifest-videos.json", encoding="utf-8"))
    trips = json.load(open("data/content.json", encoding="utf-8"))["trips"]
    old = {t["old_url"] for t in trips}
    out, seen_vid = [], set()
    for it in m["items"]:
        if it["sections"] == ["english"] or not it.get("raw") or it["url"] in old: continue
        html = gzip.open(f"data/raw/{it['raw']}.html.gz").read().decode("utf-8", "replace")
        slug = slug_from_url(it["url"])
        if "/products/" in it["url"]:
            d = parse_detail(html, it["url"]); tags = d.get("tags", [])
        else:
            d, tags = article_parts(html, it["url"])
        d["html"] = clean_html(d["html"])
        if d["videos"] and d["videos"][0] in seen_vid: continue
        seen_vid.update(d["videos"])
        sec = it["sections"][0]
        key = ALIAS.get(slug, slug)
        if key in MANUAL:
            cat, region, query, title = MANUAL[key]
        elif slug.startswith("hrad-trosky"):
            cat, region, query, title = "hrady", "Východní Čechy", "Hrad Trosky", "Hrad Trosky – osmý div světa"
        elif sec == "mesta":
            parts = re.split(r"\s+[-–]\s+", d["title"])
            name = re.sub(r"^(lázeňské\s+)?(město|obec)\s+", "", parts[0], flags=re.I).strip()
            region = next((REG[p.lower()] for p in parts[1:] if p.lower() in REG), None)
            cat = MESTA_CAT.get(slug, "mesta")
            title = parts[0][:1].upper() + parts[0][1:].lower() if parts[0].isupper() else parts[0]
            query = re.sub(r"\s+u\s+\w+$", "", name) if cat == "mesta" else parts[0]
        else:
            print("bez pravidla:", slug, d["title"]); continue
        if cat == "skip": continue
        mk = next((k for k in MERGE if slug.startswith(k)), None)
        if mk:
            tgt = next(t for t in trips if t["title"].startswith(MERGE[mk]))
            out.append({"merge_into": tgt["old_url"], "videos": d["videos"], "title": d["title"]}); continue
        if cat != "abroad" and not region:
            region = "Praha" if "praze" in d["title"].lower() or "praha" in d["title"].lower() else None
        out.append({**d, "title": title or d["title"], "orig_title": d["title"], "tags": tags, "cat": cat,
                    "region": region, "geo_query": query, "section": sec, "perex": perex(d["html"]),
                    "lead": d.get("lead"), "contacts": d.get("contacts", {}), "closed": False,
                    "words": len(BeautifulSoup(d["html"], "html.parser").get_text(" ").split())})
    json.dump(out, open("data/videos.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    from collections import Counter
    print(len(out), Counter(o.get("cat", "merge") for o in out), "bez kraje:", [o["slug"] for o in out if o.get("cat") not in ("abroad", None) and not o["region"]])


if __name__ == "__main__":
    main()
