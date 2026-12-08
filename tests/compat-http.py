import json
import os
import pathlib
import sys
import urllib.request
import xml.etree.ElementTree as ET
from html.parser import HTMLParser

fixture = json.loads(pathlib.Path(os.environ["COMPAT_FIXTURE"]).read_text())
ns = {"s":"http://www.sitemaps.org/schemas/sitemap/0.9"}
class Head(HTMLParser):
    def __init__(self, source):
        super().__init__(convert_charrefs=True)
        self.canonical = []
        self.alternates = []
        self.meta = {}
        self.graphs = []
        self.title = ""
        self.in_title = False
        self.in_graph = False
        self.buffer = ""
        self.feed(source)
    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "link" and a.get("rel") == "canonical":
            self.canonical.append(a.get("href"))
        if tag == "link" and a.get("rel") == "alternate" and a.get("hreflang"):
            self.alternates.append((a["hreflang"],a.get("href")))
        if tag == "meta":
            self.meta.setdefault(a.get("property",a.get("name")),[]).append(a.get("content"))
        if tag == "title": self.in_title = True
        if tag == "script" and a.get("type") == "application/ld+json":
            self.in_graph = True
            self.buffer = ""
    def handle_data(self,data):
        if self.in_title: self.title += data
        if self.in_graph: self.buffer += data
    def handle_endtag(self,tag):
        if tag == "title": self.in_title = False
        if tag == "script" and self.in_graph:
            self.graphs.append(json.loads(self.buffer))
            self.in_graph = False
def fetch(url):
    with urllib.request.urlopen(url,timeout=60) as response:
        assert response.status == 200 and response.url == url,(url,response.url,response.status)
        return response.read().decode("utf-8")
def check(value,name):
    assert value,name
    print("PASS:",name,flush=True)
def sitemap_urls(base):
    index=ET.fromstring(fetch(base.rstrip("/")+"/wp-sitemap.xml"))
    out=[]
    for url in index.findall("s:sitemap/s:loc",ns):
        if "wp-sitemap-posts-" in url.text:
            page=ET.fromstring(fetch(url.text))
            out.extend(node.text for node in page.findall("s:url/s:loc",ns))
    return out
if sys.argv[1] in ("polylang", "polylang-baseline"):
    baseline = sys.argv[1] == "polylang-baseline"
    expected = sorted((code,row["url"]) for code,row in fixture["posts"].items())
    seen = {}
    for lang,post in fixture["posts"].items():
        doc=Head(fetch(post["url"]))
        check(doc.canonical==[post["url"]],lang+" real translation canonical")
        pairs=[(code.lower().split("-")[0],url) for code,url in doc.alternates if code != "x-default"]
        check(sorted(pairs)==expected,lang+" exactly one reciprocal alternate per language; observed="+repr(pairs)+" expected="+repr(expected))
        seen[lang]=sorted([list(pair) for pair in doc.alternates])
        if not baseline:
            check(doc.meta.get("og:locale")==[post["locale"]],lang+" real active locale")
            check(len(doc.graphs)==1 and any(n.get("inLanguage")==post["locale"].replace("_","-") for n in doc.graphs[0]["@graph"]),lang+" translated graph language")
    baseline_path=pathlib.Path(os.environ["COMPAT_FIXTURE"]+".baseline")
    if baseline:
        baseline_path.write_text(json.dumps(seen))
        sys.exit(0)
    check(seen==json.loads(baseline_path.read_text()),"SEO engine preserves actual Polylang alternate annotations unchanged")
    # Polylang retains sitemap ownership. Check native index and public URLs.
    for row in fixture["posts"].values():
        check(row["url"] in sitemap_urls(fixture["base"]), "Real translated URL in native sitemap: "+row["locale"])
else:
    for site in fixture["sites"]:
        doc=Head(fetch(site["post"]))
        check(doc.canonical==[site["post"]] and doc.title==site["title"],"Multisite site-specific canonical and title")
        check(doc.meta.get("description")==[site["description"]],"Multisite site-specific description")
        nodes=doc.graphs[0]["@graph"]
        check(any(n.get("@id")==site["base"]+"#website" for n in nodes),"Multisite graph identity remains site-local")
        urls=sitemap_urls(site["base"])
        check(site["post"] in urls and all(other["post"] not in urls for other in fixture["sites"] if other!=site),"Multisite sitemap contains only its own posts")
