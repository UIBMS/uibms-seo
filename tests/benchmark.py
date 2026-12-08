"""Measure an identical disposable WordPress site: disabled, rc.1, rc.6."""
import base64
import json
import os
import pathlib
import shutil
import signal
import socket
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

server = None
server_log = None
runner = pathlib.Path(os.environ["RUNNER_TEMP"])

def stop_server():
    global server, server_log
    if server is not None:
        server.terminate()
        try:
            server.wait(timeout=10)
        except subprocess.TimeoutExpired:
            server.kill()
            server.wait()
        server = None
    if server_log is not None:
        server_log.close()
        server_log = None

def stop_original_server():
    pidfile = runner / "seo-http.pid"
    if pidfile.exists():
        try:
            os.kill(int(pidfile.read_text()), signal.SIGTERM)
        except ProcessLookupError:
            pass
    for _ in range(100):
        with socket.socket() as sock:
            if sock.connect_ex(("127.0.0.1", 8080)) != 0:
                return
        time.sleep(0.1)
    raise RuntimeError("Original benchmark port still in use")

def start_server():
    global server, server_log
    stop_server()
    server_log = open(runner / "seo-http.log", "a")
    server = subprocess.Popen(
        ["php", "-d", "opcache.enable_cli=0", "-d", "opcache.enable=0",
         "-S", "127.0.0.1:8080", "-t", str(root), str(workspace / "tests/router.php")],
        stdout=server_log, stderr=server_log)
    for _ in range(100):
        if server.poll() is not None:
            raise RuntimeError("Benchmark PHP server exited")
        with socket.socket() as sock:
            if sock.connect_ex(("127.0.0.1", 8080)) == 0:
                return
        time.sleep(0.1)
    raise RuntimeError("Benchmark PHP server failed to start")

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
    start_server()
    expected_version = None if variant == "disabled" else "0.1.0-" + variant
    results = {}
    for name, url in endpoints.items():
        # Disabled sitemap has a different native page size; report only
        # public HTML baselines for a meaningful disabled comparison.
        if variant == "disabled" and name.startswith("sitemap"):
            continue
        for _ in range(2):
            fetch(url)
        runs = [fetch(url) for _ in range(samples)]
        assert all(r["plugin_version"] == expected_version for r in runs), (variant, name, [r["plugin_version"] for r in runs])
        assert all(r["included_files"] == runs[0]["included_files"] for r in runs), "Inconsistent PHP file loading across samples"
        assert all(not r["opcache_active"] for r in runs), "Benchmark requires identical uncached PHP compilation"
        metrics = {
            k: round(statistics.median(r[k] for r in runs), 3)
            for k in ("php_ms", "http_ms", "queries", "sql_ms", "peak_bytes", "source_bytes", "plugin_http_requests", "body_bytes")
        }
        metrics["http_max_ms"] = max(r["http_ms"] for r in runs)
        metrics["included_files"] = runs[0]["included_files"]
        metrics["plugin_version"] = runs[0]["plugin_version"]
        metrics["opcache_active"] = runs[0]["opcache_active"]
        assert all(r["plugin_http_requests"] == 0 for r in runs), "Unexpected plugin outbound requests"
        results[name] = metrics
    stop_server()
    print("BENCHMARK " + variant + " " + json.dumps(results), flush=True)
    return results

results = {}
try:
    stop_original_server()
    wp("plugin", "deactivate", "uibms-seo")
    results["disabled"] = measure("disabled")
    install(workspace / "benchmark-baseline")
    wp("plugin", "activate", "uibms-seo")
    results["rc.1"] = measure("rc.1")
    wp("plugin", "deactivate", "uibms-seo")
    install(workspace)
    wp("plugin", "activate", "uibms-seo")
    results["rc.6"] = measure("rc.6")
    old, new = results["rc.1"]["post"], results["rc.6"]["post"]
    assert new["source_bytes"] < old["source_bytes"], "Frontend PHP loading did not decrease"
    forbidden = {"includes/admin.php", "includes/migration.php", "includes/settings-seo02.php",
                 "includes/settings-seo03.php", "includes/indexnow.php", "includes/discovery.php", "includes/crawlers.php", "includes/business.php", "includes/settings-seo08.php"}
    assert not forbidden.intersection(new["included_files"]), "Optional module loaded on ordinary public post"
    print("PASS: optional modules absent and public PHP source footprint reduced", flush=True)
    print("BENCHMARK_SOURCE_REDUCTION_PERCENT", round((1 - new["source_bytes"] / old["source_bytes"]) * 100, 2), flush=True)
finally:
    stop_server()
    # Ensure only the current candidate remains installed, even after a failure.
    subprocess.run(["wp", "plugin", "deactivate", "uibms-seo", "--path=" + str(root)], check=False)
    install(workspace)
    wp("plugin", "activate", "uibms-seo")
    pathlib.Path("benchmark-results.json").write_text(json.dumps(results, indent=2))
