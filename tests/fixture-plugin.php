<?php
// Disposable CI fixture only. Never packaged with the plugin.
add_action('init', static function () {
    register_post_type('seo_portfolio', ['public' => true, 'show_in_rest' => true, 'has_archive' => true,
        'supports' => ['title', 'editor', 'excerpt', 'custom-fields', 'revisions'], 'label' => 'Portfolio', 'description' => 'Public portfolio archive description.']);
    register_post_type('seo_internal', ['public' => false, 'show_ui' => true, 'label' => 'Internal']);
    register_taxonomy('seo_genre', ['seo_portfolio'], ['public' => true, 'show_in_rest' => true, 'label' => 'Genres']);
}, 5);
add_filter('use_block_editor_for_post', static function ($enabled) {
    return isset($_GET['seo_classic']) ? false : $enabled;
});
add_filter('uibms_seo_known_redirect', static function ($redirect, $url) {
    return $redirect || str_contains($url, '/fixture-redirect/');
}, 10, 2);
// An authoritative restriction applies consistently to HTML and discovery.
add_filter('uibms_seo_indexable', static function ($allowed, $object, $url) {
    return $allowed && !str_contains($url, '/fixture-provider-noindex/')
        && !str_contains($url, '/fixture-header-noindex/')
        && !str_contains($url, '/fixture-inherited-robots/');
}, 10, 3);
add_filter('wp_robots', static function ($directives) {
    if (is_singular() && get_post_field('post_name', get_queried_object_id()) === 'fixture-inherited-robots') {
        $directives['index'] = true;
        $directives['noindex'] = true;
    }
    return $directives;
}, 99);
add_action('send_headers', static function () {
    if (is_singular() && get_post_field('post_name', get_queried_object_id()) === 'fixture-header-noindex') {
        header('X-Robots-Tag: noindex', true);
    }
});
// Simulate a translation owner using native locale and HTML alternate
// annotations. Real third-party plugin compatibility is a separate gate.
add_filter('locale', static function ($locale) {
    if (did_action('wp') && is_singular() && get_post_field('post_name', get_queried_object_id()) === 'fixture-language-fr') {
        return 'fr_FR';
    }
    return $locale;
});
add_action('wp_head', static function () {
    if (!is_singular()) {
        return;
    }
    $id = get_queried_object_id();
    $other = (int) get_post_meta($id, 'fixture_translation_id', true);
    if (!$other) {
        return;
    }
    foreach ([$id, $other] as $page) {
        $lang = get_post_field('post_name', $page) === 'fixture-language-fr' ? 'fr' : 'en';
        printf("<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\" />\n", esc_attr($lang), esc_url(get_permalink($page)));
    }
}, 2);
// Never permit real network traffic from the disposable WP fixtures.
// Individual mocked test transports can replace this result later.
add_filter('pre_http_request', static function ($pre, $args, $url) {
    if (str_contains($url, 'api.indexnow.org')) {
        return new WP_Error('fixture_no_live_network', 'Live IndexNow is forbidden in CI.');
    }
    return new WP_Error('fixture_no_live_network', 'External transport disabled in fixture.');
}, 1, 3);

// Disposable local benchmark only. No timing headers are added by the product.
if (($_SERVER['HTTP_X_UIBMS_BENCHMARK'] ?? '') === '1' && ($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1') {
    if (!defined('SAVEQUERIES')) {
        define('SAVEQUERIES', true);
    }
    ob_start();
    $uibms_fixture_remote = 0;
    add_filter('pre_http_request', static function ($pre) use (&$uibms_fixture_remote) {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 30) as $frame) {
            if (str_contains($frame['file'] ?? '', '/plugins/uibms-seo/')) {
                $uibms_fixture_remote++;
                break;
            }
        }
        return $pre;
    }, 99);
    add_action('shutdown', static function () use (&$uibms_fixture_remote) {
        global $wpdb;
        $elapsed = (microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000;
        $peak = memory_get_peak_usage(false);
        $files = [];
        $bytes = 0;
        $plugin = WP_PLUGIN_DIR . '/uibms-seo/';
        foreach (get_included_files() as $file) {
            if (str_starts_with($file, $plugin)) {
                $files[] = substr($file, strlen($plugin));
                $bytes += (int) filesize($file);
            }
        }
        $sql_ms = 0;
        foreach ((array) $wpdb->queries as $query) {
            $sql_ms += (float) ($query[1] ?? 0) * 1000;
        }
        $result = ['php_ms' => round($elapsed, 3), 'queries' => get_num_queries(), 'sql_ms' => round($sql_ms, 3),
            'peak_bytes' => $peak, 'included_files' => $files, 'source_bytes' => $bytes, 'plugin_http_requests' => $uibms_fixture_remote,
            'plugin_version' => defined('UIBMS\SEO\VERSION') ? constant('UIBMS\SEO\VERSION') : null,
            'opcache_active' => function_exists('opcache_get_status') && is_array(opcache_get_status(false))];
        header('X-UIBMS-Perf: ' . base64_encode(wp_json_encode($result)));
    }, -100);
}
