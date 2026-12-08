import json
import os
import sys
import urllib.request
import urllib.error
import xml.etree.ElementTree as ET
from html.parser import HTMLParser

fixture = json.load(open(os.environ["FIXTURE_FILE"], encoding="utf-8"))
base = fixture["base"]

class Document(HTMLParser):
    def __init__(self, source):
        super().__init__(convert_charrefs=True)
        self.tags = []
        self.graphs = []
        self.title = ""
        self.in_title = False
        self.in_json = False
        self.buffer = ""
        self.feed(source)
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        self.tags.append((tag, attrs))
        if tag == "title":
            self.in_title = True
        if tag == "script" and attrs.get("type") == "application/ld+json":
            self.in_json = True
            self.buffer = ""
    def handle_endtag(self, tag):
        if tag == "title":
            self.in_title = False
        if tag == "script" and self.in_json:
            self.graphs.append(json.loads(self.buffer))
            self.in_json = False
    def handle_data(self, data):
        if self.in_title:
            self.title += data
        if self.in_json:
            self.buffer += data
    def meta(self, key):
        return [a.get("content", "") for t, a in self.tags if t == "meta" and (a.get("name") == key or a.get("property") == key)]
    def canonical(self):
        return [a.get("href") for t, a in self.tags if t == "link" and a.get("rel") == "canonical"]
    def languages(self):
        return [(a.get("hreflang"), a.get("href")) for t, a in self.tags if t == "link" and a.get("rel") == "alternate" and a.get("hreflang")]

def fetch(url, expected=200):
    try:
        r = urllib.request.urlopen(url, timeout=30)
    except urllib.error.HTTPError as error:
        r = error
    source = r.read().decode("utf-8", errors="replace")
    assert r.code == expected, (url, r.code, expected, source[:500])
    assert "Fatal error" not in source, url
    return source

def check(condition, name):
    assert condition, name
    print("PASS:", name, flush=True)

if len(sys.argv) > 1 and sys.argv[1] == "private":
    doc = Document(fetch(fixture["post"]))
    check(any("noindex" in value for value in doc.meta("robots")), "Private site noindex preserved")
    check(not doc.meta("description") and not doc.meta("og:title") and not doc.graphs, "Private site plugin metadata suppressed")
    fetch(fixture["sitemap"], 404)
    sys.exit(0)

doc = Document(fetch(fixture["post"]))
check(doc.title == "Fixture custom title", "Server-rendered custom title")
check(doc.meta("description") == ["Fixture custom description."], "Exactly one meta description")
check(doc.canonical() == [fixture["post"]], "Exactly one native canonical: expected %r, found %r" % ([fixture["post"]], doc.canonical()))
check(doc.meta("og:title") == ["Fixture social title"], "Social title override")
check(len(doc.graphs) == 1 and any(x["@type"] == "BlogPosting" for x in doc.graphs[0]["@graph"]), "Valid single JSON-LD article graph")
check(not any("uibms-seo/assets/" in a.get("src", "") or "uibms-seo/assets/" in a.get("href", "") for t, a in doc.tags), "Zero plugin frontend JS/CSS")
doc = Document(fetch(fixture["content_image"]))
check(doc.meta("og:image") == [fixture["image_url"]], "Native content image automatically selected")
check(any(x.get("image") == fixture["image_url"] for g in doc.graphs for x in g.get("@graph", [])), "Article schema reuses actual content image")
doc = Document(fetch(fixture["mismatched_image"]))
check(not doc.meta("og:image"), "Mismatched attachment class does not invent an image")
doc = Document(fetch(fixture["noindex"]))
check(any("noindex" in v and "nofollow" in v for v in doc.meta("robots")), "Restrictive robots directives")
doc = Document(fetch(fixture["excluded"]))
check(not any("noindex" in v for v in doc.meta("robots")), "Sitemap exclusion independent of indexing")
doc = Document(fetch(fixture["protected"]))
check(not doc.meta("description") and not doc.meta("og:title") and not doc.graphs, "Protected content has no plugin metadata")
check(any("noindex" in v for v in doc.meta("robots")), "Password-protected page noindex")
fetch(fixture["private"], 404)
fetch(fixture["draft"], 404)
fetch(base + "definitely-not-a-real-fixture/", 404)
doc = Document(fetch(base + "?s=fixture"))
check(any("noindex" in v for v in doc.meta("robots")), "Internal search noindex")
doc = Document(fetch(fixture["canonical"]))
check(doc.canonical() == [fixture["post"]], "Validated custom canonical: expected %r, found %r" % ([fixture["post"]], doc.canonical()))
doc = Document(fetch(fixture["term"]))
check(doc.title == "Imported genre title" and doc.canonical() == [fixture["term"]], "Taxonomy title and canonical")
doc = Document(fetch(fixture["front"]))
check(doc.meta("google-site-verification") == ["fixture-token"], "Homepage webmaster verification")
doc = Document(fetch(fixture["blog"]))
check(len(doc.canonical()) == 1 and doc.graphs, "Static posts page metadata")
for name in ["blog", "term", "author", "year", "cpt_archive"]:
    url = fixture[name]
    doc = Document(fetch(url))
    check(doc.canonical() == [url], name + " archive has exactly one canonical")
    check(bool(doc.meta("og:title")), name + " archive has automatic social title")
    if name == "author":
        check(doc.meta("description") == ["Public fixture author biography."], "Native public author biography used")
    if name == "cpt_archive":
        check(doc.meta("description") == ["Public portfolio archive description."], "Native CPT archive description used")
    page2 = url.rstrip("/") + "/page/2/"
    doc = Document(fetch(page2 + "?utm_source=fixture&token=not-a-canonical"))
    check(doc.canonical() == [page2], name + " pagination has exact self canonical without tracking parameters")
    check(not doc.graphs and not doc.meta("og:title"), name + " paginated content does not repeat first-page graph")
doc = Document(fetch(fixture["multi"].rstrip("/") + "/2/"))
check(doc.canonical() == [fixture["multi"].rstrip("/") + "/2/"], "Core singular page-two canonical preserved despite first-page override")
for name in ["restricted", "header_restricted", "inherited_robots"]:
    doc = Document(fetch(fixture[name]))
    directives = [token.strip() for value in doc.meta("robots") for token in value.split(",")]
    check("noindex" in directives and "index" not in directives, name + " restrictive indexing wins")
    check(not doc.graphs, name + " no structured data on restricted response")
for name, lang in [("en", "en_US"), ("fr", "fr_FR")]:
    doc = Document(fetch(fixture[name]))
    check(doc.canonical() == [fixture[name]], "Translated content has its own canonical")
    check(doc.meta("og:locale") == [lang], "Actual content locale used: " + name)
    check(sorted(doc.languages()) == sorted([("en", fixture["en"]), ("fr", fixture["fr"])]), "Translation provider retains sole hreflang ownership")
    check(any(node.get("inLanguage") == lang.replace("_", "-") for graph in doc.graphs for node in graph["@graph"]), "Schema language follows translation locale")

ns = {"s": "http://www.sitemaps.org/schemas/sitemap/0.9", "i": "http://www.google.com/schemas/sitemap-image/1.1"}
index = ET.fromstring(fetch(fixture["sitemap"]))
urls = [e.text for e in index.findall("s:sitemap/s:loc", ns)]
check(any("seo_portfolio" in u for u in urls) and not any("seo_internal" in u for u in urls), "Native sitemap CPT discovery")
check(any("seo_genre" in u for u in urls) and not any("users" in u for u in urls), "Taxonomy discovery and author exclusion")
locations = []
images = []
lastmods = []
for url in urls:
    root = ET.fromstring(fetch(url))
    locations += [e.text for e in root.findall("s:url/s:loc", ns)]
    images += [e.text for e in root.findall("s:url/i:image/i:loc", ns)]
    lastmods += [e.text for e in root.findall("s:url/s:lastmod", ns)]
check(fixture["post"] in locations and fixture["cpt"] in locations, "Public post and CPT in valid sitemap XML")
for name in ["noindex", "excluded", "protected", "private", "draft", "redirect", "canonical", "internal", "restricted", "header_restricted", "inherited_robots"]:
    check(fixture[name] not in locations, "Sitemap excludes " + name)
check("https://example.com/image.jpg?a=1&b=2" in images, "Valid image namespace and escaped image URL")
check(bool(lastmods) and all("T" in v for v in lastmods), "Actual post modification dates in native XML")
robots = fetch(base + "robots.txt")
check("User-agent: *" in robots and "Sitemap:" in robots, "Native robots and sitemap discovery")
check("GPTBot" not in robots and "OAI-SearchBot" not in robots, "Default crawler policy adds no restrictions")
fetch(base + "llms.txt", 404)
