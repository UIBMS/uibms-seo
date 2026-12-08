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
    def nodes(self, kind):
        return [n for g in self.graphs for n in g.get("@graph", []) if n.get("@type") == kind]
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
doc = Document(fetch(fixture["quality"]))
check(doc.meta("og:image") == [fixture["large_image"]], "Representative native image preferred over smaller, hidden and private candidates")
check(doc.meta("og:image:alt") == ["Visible representative image"], "Actual visible image alt text used")
check(doc.meta("og:image:type") == ["image/png"], "Native social image MIME type")
primary = doc.nodes("ImageObject")
check(len(primary) == 1 and primary[0]["contentUrl"] == fixture["large_image"] and primary[0]["width"] == 600 and primary[0]["height"] == 400, "Primary image uses real file and dimensions")
check(doc.nodes("WebPage")[0]["primaryImageOfPage"]["@id"] == primary[0]["@id"], "Page connects its primary image node")
article = doc.nodes("BlogPosting")[0]
check(article["image"] == fixture["large_image"] and article["author"]["url"] == fixture["author"], "Article uses representative image and actual public author link")
for name in ["explicit_image", "featured_image"]:
    doc = Document(fetch(fixture[name]))
    check(doc.meta("og:image") == [fixture["image_url"]], name + " explicit/featured precedence preserved")
doc = Document(fetch(fixture["explicit_image"]))
check(doc.nodes("ImageObject")[0]["contentUrl"] == fixture["large_image"], "Explicit social image does not replace factual page image")
doc = Document(fetch(fixture["only_social"]))
check(doc.meta("og:image") == [fixture["large_image"]] and not doc.nodes("ImageObject"), "Social-only image is not misrepresented as page content")
doc = Document(fetch(fixture["decorative"]))
check(not doc.meta("og:image") and not doc.nodes("ImageObject"), "Direct hidden and private media omitted from metadata")
doc = Document(fetch(fixture["short_desc"]))
desc = doc.meta("description")[0]
check(120 <= len(desc) <= 181 and desc.endswith("…"), "Generated long description has bounded readable excerpt")
for name in ["manual_desc", "native_excerpt"]:
    doc = Document(fetch(fixture[name]))
    check(doc.meta("description") == [fixture["long_description"]], name + " supplied description or native excerpt not truncated")
doc = Document(fetch(fixture["no_schema"]))
check(not doc.nodes("BlogPosting") and not doc.nodes("ImageObject") and not doc.nodes("VideoObject"), "Explicit schema opt-out preserved")
doc = Document(fetch(fixture["video"]))
videos = doc.nodes("VideoObject")
check(len(videos) == 1, "One factual native VideoObject emitted")
video = videos[0]
check(video["contentUrl"] == fixture["video_file"] and video["thumbnailUrl"] == fixture["large_image"], "Native video source and verified poster match visible markup")
check(video["uploadDate"] == fixture["video_date"] and video["duration"] == "PT1S" and video["name"] == "Fixture playable video", "Native video title, publication and duration are factual")
check(doc.nodes("WebPage")[0]["video"]["@id"] == video["@id"], "Video connected to page graph")
for name in ["video_background", "video_unknown", "video_no_poster", "video_wrong_src", "video_hidden", "video_multiple"]:
    doc = Document(fetch(fixture[name]))
    check(not doc.nodes("VideoObject"), name + " uncertain or unsuitable video not marked up")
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
check(fixture["large_image"] in images and fixture["private_image"] not in images and fixture["hidden_image"] not in images, "Image sitemap includes representative public image but excludes known hidden/private references")
check("https://example.com/unrelated.png" not in images, "Mismatched native image source omitted from sitemap")
check(bool(lastmods) and all("T" in v for v in lastmods), "Actual post modification dates in native XML")
robots = fetch(base + "robots.txt")
check("User-agent: *" in robots and "Sitemap:" in robots, "Native robots and sitemap discovery")
check("GPTBot" not in robots and "OAI-SearchBot" not in robots, "Default crawler policy adds no restrictions")
fetch(base + "llms.txt", 404)
for kind, url in fixture["schema_catalogue"].items():
    doc = Document(fetch(url))
    # A configured site publisher can share an entity type (Organization)
    # with a separately authored page entity. The page node must be unique.
    matched = [n for n in doc.nodes(kind) if n.get("@id") in [url + "#webpage", url + "#article", url + "#entity"]]
    check(len(doc.graphs) == 1 and len(matched) == 1, kind + " actual server-rendered catalogue graph")
    nodes = doc.graphs[0]["@graph"]
    ids = {n["@id"] for n in nodes}
    check(len(ids) == len(nodes), kind + " graph has unique identifiers")
    def references(value):
        if isinstance(value, dict):
            if list(value) == ["@id"]:
                yield value["@id"]
            for child in value.values():
                yield from references(child)
        elif isinstance(value, list):
            for child in value:
                yield from references(child)
    check(all(ref in ids for n in nodes for ref in references(n)), kind + " graph references resolve")
    if kind in ["Product", "SoftwareApplication", "WebApplication", "MobileApplication"]:
        entity = doc.nodes(kind)[0]
        check(not any(k in entity for k in ("offers", "aggregateRating", "review")), kind + " no fabricated prices or ratings")
    if kind in ["Event", "MusicEvent"]:
        node = doc.nodes(kind)[0]
        check(node["location"]["@type"] == "Place" and node["startDate"] < node["endDate"], kind + " chronological public venue data")
check(not Document(fetch(fixture["invalid_event"])).nodes("Event"), "Invalid event chronology omitted")
source = fetch(fixture["unsafe"])
doc = Document(source)
check(doc.canonical() == [fixture["unsafe"]] and "javascript:alert(1)" not in doc.canonical(), "Unsafe canonical cannot replace native permalink")
check("<script>window.fixtureInjected=1</script>" not in source and len(doc.graphs) == 1, "JSON-LD payload cannot break out of script element")
