"""Measure an identical disposable WordPress site: disabled, rc.1, rc.2."""
import base64
import json
import os
import pathlib
import shutil
import statistics
import subprocess
import time
import urllib.request

root = pathlib.Path(os.environ["WP_PATH"])
workspace = pathlib.Path(os.environ["GITHUB_WORKSPACE"])
plugin = root / "wp-content/plugins/uibms-seo"
fixture = json.loads(pathlib.Path(os.environ["FIXTURE_FILE"]).read_text())
assert fixture["base"] == "http://127.0.0.1:8080/"
assert str(root).startswith("/tmp/uibms-seo-")
samples = 9
endpoints = {
    "post": fixture["post"],
    "homepage": fixture["front"],
    "sitemap_index": fixture["sitemap"],
    "sitemap_posts": fixture["base"] + "wp-sitemap-posts-post-1.xml",
}

def wp(*args):
    subprocess.run(["wp", *args, "--path=" + str(root)], check=True)

def install(source):
    if plugin.exists():
        shutil.rmtree(plugin)
    plugin.mkdir()
    shutil.copy2(source / "uibms-seo.php", plugin / "uibms-seo.php")
    for folder in ("includes", "assets"):
        shutil.copytree(source / folder, plugin / folder)

def fetch(url):
    request = urllib.request.Request(url, headers={"X-UIBMS-Benchmark": "1"})
    start = time.perf_counter()
    with urllib.request.urlopen(request, timeout=90) as response:
        header = response.headers.get("X-UIBMS-Perf")
        body = response.read()
        assert response.status == 200 and header and b"Fatal error" not in body, url
    result = json.loads(base64.b64decode(header))
    result["http_ms"] = round((time.perf_counter() - start) * 1000, 3)
    result["body_bytes"] = len(body)
    return result

def measure(variant):
    results = {}
    for name, url in endpoints.items():
        # Disabled sitemap has a different native page size; report only
        # public HTML baselines for a meaningful disabled comparison.
        if variant == "disabled" and name.startswith("sitemap"):
            continue
        for _ in range(2):
            fetch(url)
        runs = [fetch(url) for _ in range(samples)]
        metrics = {
            k: round(statistics.median(r[k] for r in runs), 3)
            for k in ("php_ms", "http_ms", "queries", "sql_ms", "peak_bytes", "source_bytes", "plugin_http_requests", "body_bytes")
        }
        metrics["http_max_ms"] = max(r["http_ms"] for r in runs)
        metrics["included_files"] = runs[0]["included_files"]
        assert all(r["plugin_http_requests"] == 0 for r in runs), "Unexpected plugin outbound requests"
        results[name] = metrics
    print("BENCHMARK " + variant + " " + json.dumps(results), flush=True)
    return results

results = {}
try:
    wp("plugin", "deactivate", "uibms-seo")
    results["disabled"] = measure("disabled")
    install(workspace / "benchmark-baseline")
    wp("plugin", "activate", "uibms-seo")
    results["rc.1"] = measure("rc.1")
    wp("plugin", "deactivate", "uibms-seo")
    install(workspace)
    wp("plugin", "activate", "uibms-seo")
    results["rc.2"] = measure("rc.2")
    old, new = results["rc.1"]["post"], results["rc.2"]["post"]
    assert new["source_bytes"] < old["source_bytes"], "Frontend PHP loading did not decrease"
    forbidden = {"includes/admin.php", "includes/migration.php", "includes/settings-seo02.php",
                 "includes/settings-seo03.php", "includes/indexnow.php", "includes/discovery.php", "includes/crawlers.php"}
    assert not forbidden.intersection(new["included_files"]), "Optional module loaded on ordinary public post"
    print("PASS: optional modules absent and public PHP source footprint reduced", flush=True)
    print("BENCHMARK_SOURCE_REDUCTION_PERCENT", round((1 - new["source_bytes"] / old["source_bytes"]) * 100, 2), flush=True)
finally:
    # Ensure only the current candidate remains installed, even after a failure.
    subprocess.run(["wp", "plugin", "deactivate", "uibms-seo", "--path=" + str(root)], check=False)
    install(workspace)
    wp("plugin", "activate", "uibms-seo")
    pathlib.Path("benchmark-results.json").write_text(json.dumps(results, indent=2))
