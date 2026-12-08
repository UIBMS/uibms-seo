<?php
// Lightweight bootstrap/helper smoke test only; WordPress integration remains pending.
define('ABSPATH', __DIR__ . '/');
function add_action(...$args) {}
function register_activation_hook(...$args) {}
function wp_strip_all_tags($value, $remove_breaks = false) { return trim(strip_tags($value)); }
function strip_shortcodes($value) { return $value; }
function esc_url_raw($value, $protocols = []) { return $value; }
function wp_parse_url($value) { return parse_url($value); }
ob_start();
require dirname(__DIR__) . '/uibms-seo.php';
$output = ob_get_clean();
$checks = [
    $output === '',
    defined('UIBMS\SEO\VERSION'),
    UIBMS\SEO\VERSION === '0.0.2',
    UIBMS\SEO\defaults()['title_template'] === '{title} – {site}',
    UIBMS\SEO\plain('<p>Hello</p> &amp; goodbye') === 'Hello & goodbye',
    UIBMS\SEO\absolute_url('https://example.com/post') === 'https://example.com/post',
    UIBMS\SEO\absolute_url('/relative') === '',
    UIBMS\SEO\absolute_url('example.com/post') === '',
    UIBMS\SEO\absolute_url('https://example.com/with space') === '',
    UIBMS\SEO\absolute_url('https://example.com/post#fragment') === '',
    UIBMS\SEO\absolute_url('https://user:pass@example.com/') === '',
    UIBMS\SEO\sanitize_value('index', 'index') === '',
    UIBMS\SEO\sanitize_value('index', 'noindex') === 'noindex',
];
if (in_array(false, $checks, true)) {
    fwrite(STDERR, "Foundation/helper contract failed\n");
    exit(1);
}
echo "Foundation/helper contract passed\n";
