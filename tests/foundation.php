<?php
// Lightweight bootstrap/helper smoke test only; WordPress integration remains pending.
define('ABSPATH', __DIR__ . '/');
function add_action(...$args) {}
function add_filter(...$args) {}
function __($value, $domain = '') { return $value; }
function register_activation_hook(...$args) {}
function register_deactivation_hook(...$args) {}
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
    UIBMS\SEO\VERSION === '0.0.4',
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
    UIBMS\SEO\sanitize_value('exclude', '1') === '1',
    UIBMS\SEO\sanitize_value('exclude', 'no') === '',
    UIBMS\SEO\schema_type_value('BlogPosting') === 'BlogPosting',
    UIBMS\SEO\schema_type_value('ProfessionalService') === '',
    UIBMS\SEO\schema_type_value('Unsupported') === '',
    UIBMS\SEO\schema_date('2026-02-29') === '',
    UIBMS\SEO\schema_date('2028-02-29') === '2028-02-29',
    UIBMS\SEO\schema_date('2026-12-08T11:30:00+02:00') === '2026-12-08T11:30:00+02:00',
    UIBMS\SEO\valid_isbn('978-0-306-40615-7'),
    !UIBMS\SEO\valid_isbn('978-0-306-40615-8'),
    UIBMS\SEO\sanitize_verification('valid-token_123') === 'valid-token_123',
    UIBMS\SEO\sanitize_verification('<script>') === '',
    count(UIBMS\SEO\schema_registry()) >= 20,
    UIBMS\SEO\crawler_effective_policies([])['OAI-SearchBot'] === 'allow',
    UIBMS\SEO\crawler_effective_policies([])['GPTBot'] === 'inherit',
    UIBMS\SEO\crawler_effective_policies(['crawler_categories' => ['training' => 'block'], 'crawler_overrides' => ['GPTBot' => 'allow']])['GPTBot'] === 'allow',
    UIBMS\SEO\robots_append_blocks("User-agent: *\nDisallow: /wp-admin/\n", []) === "User-agent: *\nDisallow: /wp-admin/\n",
    UIBMS\SEO\robots_plan("User-agent: GPTBot\nAllow: /public\n", ['GPTBot' => 'block'])['skipped'] === ['GPTBot'],
    UIBMS\SEO\robots_plan("User-agent: *\n", ['GPTBot' => 'block'])['reason'] === 'ambiguous',
    UIBMS\SEO\robots_plan("User-agent: *\nDisallow: /private/\n", ['GPTBot' => 'block'])['append'] === ['GPTBot'],
    UIBMS\SEO\robots_disallows_url("User-agent: *\nDisallow: /private/\n", 'https://example.com/private/file', ['bingbot']),
    !UIBMS\SEO\robots_disallows_url("User-agent: *\nDisallow: /private/\n", 'https://example.com/public/file', ['bingbot']),
    UIBMS\SEO\robots_path_matches('/files/*.pdf
];
if (in_array(false, $checks, true)) {
    fwrite(STDERR, "Foundation/helper contract failed\n");
    exit(1);
}
echo "Foundation/helper contract passed\n";
, '/files/test.pdf'),
    !UIBMS\SEO\robots_path_matches('/files/*.pdf
];
if (in_array(false, $checks, true)) {
    fwrite(STDERR, "Foundation/helper contract failed\n");
    exit(1);
}
echo "Foundation/helper contract passed\n";
, '/files/test.pdf?extra=1'),
    UIBMS\SEO\indexnow_key_value('valid-key-123') === 'valid-key-123',
    UIBMS\SEO\indexnow_key_value('bad/key') === '',
    UIBMS\SEO\defaults()['indexnow_enabled'] === false,
    UIBMS\SEO\defaults()['llms_enabled'] === false,
];
if (in_array(false, $checks, true)) {
    fwrite(STDERR, "Foundation/helper contract failed\n");
    exit(1);
}
echo "Foundation/helper contract passed\n";
