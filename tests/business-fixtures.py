"""Verify rendered local-business identity on the disposable WordPress site."""
import base64
import json
import os
import pathlib
import re
import subprocess
import tempfile
import urllib.request

fixture = json.loads(pathlib.Path(os.environ["FIXTURE_FILE"]).read_text())
assert fixture["base"] == "http://127.0.0.1:8080/"
assert os.environ["WP_PATH"].startswith("/tmp/uibms-seo-")
base = fixture["base"]
identity_id = base + "#identity"

def check(condition, name):
    assert condition, name
    print("PASS:", name, flush=True)

def mode(value, backup):
    env = dict(os.environ, BUSINESS_FIXTURE_MODE=value, BUSINESS_FIXTURE_BACKUP=str(backup))
    subprocess.run(["wp", "eval-file", "tests/fixture-business.php", "--path=" + os.environ["WP_PATH"]], check=True, env=env)

def graph(url, expected=True):
    request = urllib.request.Request(url, headers={"X-UIBMS-Benchmark": "1"})
    with urllib.request.urlopen(request, timeout=30) as response:
        source = response.read().decode("utf-8")
        perf = json.loads(base64.b64decode(response.headers["X-UIBMS-Perf"]))
        assert response.status == 200 and perf["plugin_http_requests"] == 0
    data = [json.loads(value) for value in re.findall(r'<script type="application/ld\+json">(.*?)</script>', source, re.S)]
    assert len(data) == (1 if expected else 0), (url, len(data))
    return (data[0]["@graph"] if data else []), perf

def by_id(nodes, key):
    return [node for node in nodes if node.get("@id") == key]

def publisher(nodes):
    return next(node for node in nodes if node["@type"] == "WebSite").get("publisher")

def assert_service(nodes):
    identities = by_id(nodes, identity_id)
    check(len(identities) == 1 and identities[0]["@type"] == "Organization", "Service-area provider is a single Organization, not a fictional storefront")
    identity = identities[0]
    check(not any(k in identity for k in ("address", "geo", "openingHoursSpecification")), "No physical premises data on service-area identity")
    check(identity["name"] == "Fixture Mobile Services" and identity["areaServed"] == ["Paphos, Cyprus", "Limassol, Cyprus"], "Actual service areas and business name")
    service = by_id(nodes, base + "#service")[0]
    check(service["@type"] == "Service" and service["serviceType"] == "Mobile DJ services" and service["provider"] == {"@id": identity_id} and service["areaServed"] == identity["areaServed"], "Service graph linked to confirmed provider")
    check("PRIVATE ADDRESS SENTINEL" not in json.dumps(nodes) and "SECRET-TOKEN" not in json.dumps(nodes), "Private addresses and token URLs absent from public graph")

with tempfile.TemporaryDirectory() as temp:
    backup = pathlib.Path(temp) / "original.json"
    mode("backup", backup)
    try:
        # Original Organization remains unchanged and business runtime absent.
        nodes, perf = graph(fixture["post"])
        check(by_id(nodes, identity_id)[0]["name"] == "Fixture organization" and "includes/business.php" not in perf["included_files"], "Existing Organization unchanged; local module not loaded")
        mode("local", backup)
        for key in ("front", "about", "contact"):
            nodes, perf = graph(fixture[key])
            identity = by_id(nodes, identity_id)
            check(len(identity) == 1 and identity[0]["@type"] == "Restaurant", key + " uses exact confirmed local subtype once")
            node = identity[0]
            check(node["name"] == fixture["site_name"] and node["logo"] == fixture["large_image"], key + " native website name and logo fallback")
            check(node["image"] == fixture["image_url"], key + " business photo remains separate from logo")
            check(node["address"] == {"@type": "PostalAddress", "streetAddress": "1 Fixture Street", "addressLocality": "Paphos", "addressRegion": "Paphos District", "postalCode": "8000", "addressCountry": "CY"}, key + " actual structured postal address")
            check(node["telephone"] == "+357 99123456" and node["email"] == "public@example.com" and node["sameAs"] == ["https://example.com/fixture-official"], key + " only confirmed public contact and stable official links")
            check(node["geo"] == {"@type": "GeoCoordinates", "latitude": 34.77555, "longitude": 32.42111}, key + " verified coordinate pair")
            hours = [(h["dayOfWeek"].split("/")[-1], h["opens"], h["closes"]) for h in node["openingHoursSpecification"]]
            check(hours == [("Monday", "09:00", "13:00"), ("Monday", "17:00", "22:00"), ("Tuesday", "00:00", "00:00"), ("Wednesday", "00:00", "23:59"), ("Thursday", "18:00", "03:00")], key + " split, closed, all-day and overnight hours")
            check(publisher(nodes) == {"@id": identity_id} and any(n.get("about") == {"@id": identity_id} for n in nodes), key + " connected publisher and page")
            check("includes/business.php" in perf["included_files"] and "includes/settings-seo08.php" not in perf["included_files"], key + " business runtime only, no admin module")
        nodes, _ = graph(fixture["post"])
        node = by_id(nodes, identity_id)[0]
        article = next(n for n in nodes if n["@type"] == "BlogPosting")
        check(node["@type"] == "Organization" and "address" not in node and "openingHoursSpecification" not in node and article["publisher"] == {"@id": identity_id}, "Article links stable minimal publisher without repeated premises details")
        nodes, _ = graph(fixture["other_business"])
        local_nodes = [n for n in nodes if n["@type"] in ("Restaurant", "LocalBusiness")]
        check(len(local_nodes) == 1 and local_nodes[0]["name"] == "Independent public venue", "Explicit independent page business remains intact without duplicate auto business")
        graph(fixture["noindex"], expected=False)
        graph(fixture["protected"], expected=False)
        mode("invalid_optional", backup)
        nodes, _ = graph(fixture["front"])
        node = by_id(nodes, identity_id)[0]
        check(not any(k in node for k in ("geo", "telephone", "email", "sameAs", "openingHoursSpecification")), "Invalid optional details never reach public structured data")
        for value in ("incomplete", "unconfirmed"):
            mode(value, backup)
            nodes, _ = graph(fixture["front"])
            check(not by_id(nodes, identity_id) and not publisher(nodes), value + " no business identity without verified required facts")
            nodes, _ = graph(fixture["post"])
            article = next(n for n in nodes if n["@type"] == "BlogPosting")
            check("publisher" not in article, value + " no dangling publisher reference")
        mode("service", backup)
        for key in ("front", "about", "contact"):
            assert_service(graph(fixture[key])[0])
        mode("stale", backup)
        assert_service(graph(fixture["front"])[0])
        mode("private", backup)
        graph(fixture["front"], expected=False)
        print("PASS: site privacy suppresses all business schema", flush=True)
    finally:
        mode("restore", backup)
