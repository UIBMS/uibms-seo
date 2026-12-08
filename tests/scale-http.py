import base64
import json
import os
import pathlib
import statistics
import urllib.request
import xml.etree.ElementTree as ET

fixture = json.loads(pathlib.Path(os.environ["FIXTURE_FILE"]).read_text())
assert fixture["base"] == "http://127.0.0.1:8080/"
ns = {"s":"http://www.sitemaps.org/schemas/sitemap/0.9","i":"http://www.google.com/schemas/sitemap-image/1.1"}

def get(url):
    request = urllib.request.Request(url, headers={"X-UIBMS-Benchmark":"1"})
    with urllib.request.urlopen(request, timeout=120) as response:
        body = response.read()
        perf = json.loads(base64.b64decode(response.headers["X-UIBMS-Perf"]))
        assert response.status == 200 and perf["plugin_version"] == "0.1.0-rc.7" and perf["plugin_http_requests"] == 0
        assert b"Fatal error" not in body
        return ET.fromstring(body), perf

index, index_perf = get(fixture["sitemap"])
urls = [e.text for e in index.findall("s:sitemap/s:loc", ns) if "wp-sitemap-posts-post-" in e.text]
assert len(urls) >= (fixture["scale"]["eligible"] + 499) // 500
print("PASS: native sitemap index covers 100K fixture, %d post pages" % len(urls), flush=True)
observed = {}
evidence = {"scale": {k:v for k,v in fixture["scale"].items() if k != "images"}, "index":index_perf, "pages": {}}
for index in [0,1,len(urls)//2,len(urls)-1]:
    url = urls[index]
    xml, _ = get(url)
    measurements = []
    for _ in range(3):
        xml, perf = get(url)
        measurements.append(perf)
    entries = xml.findall("s:url",ns)
    assert 0 < len(entries) <= 500
    locs = [e.find("s:loc",ns).text for e in entries]
    assert len(set(locs)) == len(locs) and not set(locs).intersection(observed)
    for entry in entries:
        loc = entry.find("s:loc",ns).text
        images = [e.text for e in entry.findall("i:image/i:loc",ns)]
        if loc in fixture["scale"]["images"]:
            assert fixture["scale"]["images"][loc] in images
        observed[loc] = images
    evidence["pages"][str(index+1)] = {"entries":len(entries), **{k:statistics.median(p[k] for p in measurements) for k in ["php_ms","queries","sql_ms","peak_bytes"]}, "opcache_active":all(p["opcache_active"] for p in measurements)}
    print("PASS: bounded distinct sitemap page %d; %d URL entries" % (index+1,len(entries)), flush=True)
assert len(set(observed).intersection(fixture["scale"]["images"])) >= 450
print("PASS: large image-heavy sitemap preserves native image URLs", flush=True)
pathlib.Path("scale-results.json").write_text(json.dumps(evidence, indent=2))
print("SCALE_RESULTS " + json.dumps(evidence), flush=True)
