"""Small, read-only production SEO source inspection of the authorized site.
No credentials, browser tracking, external-link traversal, or writes."""
import collections
import html.parser
import json
import re
import time
import urllib.error
import urllib.request
import urllib.parse
import xml.etree.ElementTree as ET

BASE = "https://djroxy.com/"
HOSTS = {"djroxy.com", "www.djroxy.com"}
LIMIT = 2 * 1024 * 1024

def local(url):
    p = urllib.parse.urlsplit(url)
    return p.scheme in ("https", "http") and p.hostname in HOSTS and not p.username and not p.password and not p.query and not p.fragment

class Redirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        if not local(newurl):
            raise ValueError("Non-site redirect not followed")
        return super().redirect_request(req, fp, code, msg, headers, newurl)

opener = urllib.request.build_opener(Redirect())
responses = {}

def fetch(url):
    if url in responses:
        return responses[url]
    if not local(url):
        return None
    time.sleep(0.7)
    try:
        req = urllib.request.Request(url, headers={"User-Agent": "UIBMS-SEO-production-check/1.0", "Accept": "text/html, application/xml, text/xml, text/plain;q=0.9, */*;q=0.1"})
        try:
            resp = opener.open(req, timeout=15)
        except urllib.error.HTTPError as error:
            resp = error
        with resp:
            body = resp.read(LIMIT+1)
            if len(body)>LIMIT:
                raise ValueError("Response exceeds bounded audit size")
            result = {"url": url, "final_url":resp.geturl(), "status": resp.status, "content_type":resp.headers.get("Content-Type",""), "x_robots_tag":resp.headers.get_all("X-Robots-Tag",[]), "bytes":len(body), "body":body.decode("utf-8", errors="replace")}
        print("HTTP "+json.dumps({k:v for k,v in result.items() if k!="body"},ensure_ascii=False),flush=True)
        responses[url] = result
        return result
    except Exception as e:
        print("FETCH ERROR "+json.dumps({"url":url,"error":str(e)},ensure_ascii=False),flush=True)
        responses[url] = None
        return None

class Page(html.parser.HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.head = False
        self.title = None
        self.titles=[]
        self.meta=collections.defaultdict(list)
        self.canonicals=[]
        self.alternates=[]
        self.jsonld=[]
        self.ld=None
        self.h1_count=0
        self.links=[]
        self.plugin_assets=[]
        self.lang=""
    def handle_starttag(self, tag, attrs):
        d=dict(attrs)
        if tag=="html":
            self.lang=d.get("lang","")
        if tag=="head":
            self.head=True
        if tag=="title" and self.head:
            self.title=[]
        if tag=="meta" and self.head:
            key=(d.get("name") or d.get("property") or "").lower()
            if key:
                self.meta[key].append(d.get("content",""))
        if tag=="link" and self.head:
            rel=d.get("rel","").lower().split()
            if "canonical" in rel:
                self.canonicals.append(d.get("href",""))
            if "alternate" in rel and "hreflang" in d:
                self.alternates.append({"lang":d["hreflang"],"href":d.get("href","")})
        if tag=="script" and d.get("type","").lower()=="application/ld+json":
            self.ld=[]
        if tag=="h1":
            self.h1_count+=1
        if tag=="a" and d.get("href"):
            self.links.append(d["href"])
        if tag in ("script","link"):
            asset=d.get("src","") or d.get("href","")
            if "/uibms-seo/" in asset:
                self.plugin_assets.append(asset)
    def handle_endtag(self,tag):
        if tag=="head":
            self.head=False
        if tag=="title" and self.title is not None:
            self.titles.append("".join(self.title).strip())
            self.title=None
        if tag=="script" and self.ld is not None:
            self.jsonld.append("".join(self.ld))
            self.ld=None
    def handle_data(self,data):
        if self.title is not None:
            self.title.append(data)
        if self.ld is not None:
            self.ld.append(data)

def audit_page(url):
    r=fetch(url)
    if not r or r["status"] != 200 or "html" not in r["content_type"].lower():
        return []
    p=Page()
    p.feed(r["body"])
    nodes=[]
    errors=[]
    for raw in p.jsonld:
        try:
            obj=json.loads(raw)
            for entry in obj if isinstance(obj,list) else [obj]:
                if isinstance(entry,dict):
                    graph=entry.get("@graph")
                    nodes.extend(n for n in graph if isinstance(n,dict)) if isinstance(graph,list) else nodes.append(entry)
        except Exception as e:
            errors.append(str(e))
    types=collections.Counter()
    ids=collections.Counter()
    for n in nodes:
        typ=n.get("@type",[])
        types.update([typ] if isinstance(typ,str) else [x for x in typ if isinstance(x,str)] if isinstance(typ,list) else [])
        if isinstance(n.get("@id"),str):
            ids[n["@id"]]+=1
    selected={k:p.meta.get(k,[]) for k in ("description","robots","googlebot","bingbot","og:title","og:description","og:url","og:type","og:locale","og:site_name","twitter:card","twitter:title","twitter:description")}
    for k in ("og:image","twitter:image"):
        selected[k]=[bool(v) for v in p.meta.get(k,[])]
    print("PAGE "+json.dumps({"url":r["final_url"],"lang":p.lang,"titles":p.titles,"canonicals":p.canonicals,"meta":selected,"jsonld_scripts":len(p.jsonld),"jsonld_errors":errors,"schema_types":dict(types),"duplicate_schema_ids":[k for k,v in ids.items() if v>1],"graph_node_count":len(nodes),"hreflang":p.alternates,"h1_count":p.h1_count,"uibms_seo_assets":len(p.plugin_assets),"source_mentions_uibms_seo":bool(re.search(r"uibms[\s_-]+seo",r["body"],re.I))},ensure_ascii=False),flush=True)
    return [urllib.parse.urljoin(r["final_url"],v) for v in p.links]

def sitemap(url):
    r=fetch(url)
    if not r or r["status"]!=200:
        return []
    try:
        root=ET.fromstring(r["body"])
        typ=root.tag.split("}")[-1]
        if typ not in ("sitemapindex","urlset"):
            raise ValueError("Not a sitemap root")
        locs=[n.text.strip() for n in root.findall("./{*}*/{*}loc") if n.text]
        imgs=root.findall(".//{http://www.google.com/schemas/sitemap-image/1.1}loc")
        print("SITEMAP "+json.dumps({"url":r["final_url"],"root":typ,"entries":len(locs),"duplicate_urls":len(locs)-len(set(locs)),"non_site_urls":sum(not local(x) for x in locs),"image_urls":len(imgs),"sample":locs[:5]},ensure_ascii=False),flush=True)
        return [(typ,x) for x in locs if local(x)]
    except Exception as e:
        print("SITEMAP ERROR "+json.dumps({"url":url,"error":str(e)}),flush=True)
        return []

links=audit_page(BASE)
robots=fetch(urllib.parse.urljoin(BASE,"robots.txt"))
advertised=[]
if robots and robots["status"]==200:
    lines=[x.strip() for x in robots["body"].splitlines() if x.strip() and not x.strip().startswith("#")]
    advertised=[x.split(":",1)[1].strip() for x in lines if x.lower().startswith("sitemap:")]
    print("ROBOTS "+json.dumps({"lines":lines[:80],"line_count":len(lines)},ensure_ascii=False),flush=True)
index=urllib.parse.urljoin(BASE,"wp-sitemap.xml")
entries=sitemap(index)
legacy=fetch(urllib.parse.urljoin(BASE,"sitemap_index.xml"))
if legacy:
    print("LEGACY SITEMAP "+json.dumps({"status":legacy["status"],"final_url":legacy["final_url"]}),flush=True)
if not entries and advertised and local(advertised[0]):
    entries=sitemap(advertised[0])
pages=[]
for typ,url in entries[:2]:
    if typ=="sitemapindex":
        pages.extend(x for k,x in sitemap(url) if k=="urlset")
    elif typ=="urlset":
        pages.append(url)
seen={urllib.parse.urlsplit(BASE).path.rstrip("/")}
for url in pages+links:
    if not local(url):
        continue
    path=urllib.parse.urlsplit(url).path.rstrip("/")
    if path in seen or not path or re.search(r"/(?:wp-admin|wp-json|wp-content|wp-includes|feed|wp-login\.php|xmlrpc\.php|tag|category|author)(?:/|$)",path,re.I) or re.search(r"\.(?:jpg|jpeg|png|svg|pdf|zip|webp|mp3|mp4|css|js)$",path,re.I):
        continue
    seen.add(path)
    audit_page(url)
    if len(seen)>=4:
        break
print("AUDIT FINISHED: bounded public GET requests only; no website changes",flush=True)
