<?php
// Lightweight bootstrap/helper smoke tests, supplemented by real WP fixtures.
define('ABSPATH', __DIR__ . '/');
function add_action(...$args) {}
function add_filter(...$args) {}
function __($value, $domain = '') { return $value; }
function is_admin() { return false; }
function register_activation_hook(...$args) {}
function register_deactivation_hook(...$args) {}
function wp_strip_all_tags($value, $remove_breaks = false) { return trim(strip_tags($value)); }
function strip_shortcodes($value) { return $value; }
function esc_url_raw($value, $protocols = []) { return $value; }
function wp_parse_url($value, $component = -1) { return parse_url($value, $component); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function sanitize_textarea_field($value) { return trim(strip_tags($value)); }
ob_start();
require dirname(__DIR__) . '/uibms-seo.php';
$output = ob_get_clean();
$lazy = !function_exists('UIBMS\SEO\migration_plan') && !function_exists('UIBMS\SEO\indexnow_dispatch') && !function_exists('UIBMS\SEO\sanitize_settings') && !function_exists('UIBMS\SEO\business_identity_nodes');
UIBMS\SEO\load_discovery_modules();
require_once dirname(__DIR__) . '/includes/migration.php';
$checks = [
    'bootstrap output' => $output === '',
    'version' => UIBMS\SEO\VERSION === '0.1.0-rc.5',
    'optional modules absent on bootstrap' => $lazy,
    'template' => UIBMS\SEO\defaults()['title_template'] === '{title} – {site}',
    'plain' => UIBMS\SEO\plain('<p>Hello</p> &amp; goodbye') === 'Hello & goodbye',
    'absolute' => UIBMS\SEO\absolute_url('https://example.com/post') === 'https://example.com/post',
    'relative rejected' => UIBMS\SEO\absolute_url('/relative') === '',
    'scheme required' => UIBMS\SEO\absolute_url('example.com/post') === '',
    'space rejected' => UIBMS\SEO\absolute_url('https://example.com/with space') === '',
    'fragment rejected' => UIBMS\SEO\absolute_url('https://example.com/post#fragment') === '',
    'credentials rejected' => UIBMS\SEO\absolute_url('https://user:pass@example.com/') === '',
    'no force index' => UIBMS\SEO\sanitize_value('index', 'index') === '',
    'noindex' => UIBMS\SEO\sanitize_value('index', 'noindex') === 'noindex',
    'exclude' => UIBMS\SEO\sanitize_value('exclude', '1') === '1',
    'invalid exclude' => UIBMS\SEO\sanitize_value('exclude', 'no') === '',
    'known schema' => UIBMS\SEO\schema_type_value('BlogPosting') === 'BlogPosting',
    'deprecated schema' => UIBMS\SEO\schema_type_value('ProfessionalService') === '',
    'unknown schema' => UIBMS\SEO\schema_type_value('Unsupported') === '',
    'invalid leap day' => UIBMS\SEO\schema_date('2026-02-29') === '',
    'valid leap day' => UIBMS\SEO\schema_date('2028-02-29') === '2028-02-29',
    'valid timestamp' => UIBMS\SEO\schema_date('2026-12-08T11:30:00+02:00') === '2026-12-08T11:30:00+02:00',
    'valid ISBN' => UIBMS\SEO\valid_isbn('978-0-306-40615-7'),
    'invalid ISBN' => !UIBMS\SEO\valid_isbn('978-0-306-40615-8'),
    'verification' => UIBMS\SEO\sanitize_verification('valid-token_123') === 'valid-token_123',
    'invalid verification' => UIBMS\SEO\sanitize_verification('<script>') === '',
    'registry' => count(UIBMS\SEO\schema_registry()) >= 20,
    'AI default' => UIBMS\SEO\crawler_effective_policies([])['OAI-SearchBot'] === 'allow',
    'training default' => UIBMS\SEO\crawler_effective_policies([])['GPTBot'] === 'inherit',
    'individual override' => UIBMS\SEO\crawler_effective_policies(['crawler_categories' => ['training' => 'block'], 'crawler_overrides' => ['GPTBot' => 'allow']])['GPTBot'] === 'allow',
    'unchanged robots' => UIBMS\SEO\robots_append_blocks("User-agent: *\nDisallow: /wp-admin/\n", []) === "User-agent: *\nDisallow: /wp-admin/\n",
    'skip owned agent' => UIBMS\SEO\robots_plan("User-agent: GPTBot\nAllow: /public\n", ['GPTBot' => 'block'])['skipped'] === ['GPTBot'],
    'ambiguous robots' => UIBMS\SEO\robots_plan("User-agent: *\n", ['GPTBot' => 'block'])['reason'] === 'ambiguous',
    'append block' => UIBMS\SEO\robots_plan("User-agent: *\nDisallow: /private/\n", ['GPTBot' => 'block'])['append'] === ['GPTBot'],
    'blocked private' => UIBMS\SEO\robots_disallows_url("User-agent: *\nDisallow: /private/\n", 'https://example.com/private/file', ['bingbot']),
    'allowed public' => !UIBMS\SEO\robots_disallows_url("User-agent: *\nDisallow: /private/\n", 'https://example.com/public/file', ['bingbot']),
    'wildcard match' => UIBMS\SEO\robots_path_matches('/files/*.pdf$', '/files/test.pdf'),
    'wildcard end' => !UIBMS\SEO\robots_path_matches('/files/*.pdf$', '/files/test.pdf?extra=1'),
    'valid key' => UIBMS\SEO\indexnow_key_value('valid-key-123') === 'valid-key-123',
    'bad key' => UIBMS\SEO\indexnow_key_value('bad/key') === '',
    'IndexNow off' => UIBMS\SEO\defaults()['indexnow_enabled'] === false,
    'llms off' => UIBMS\SEO\defaults()['llms_enabled'] === false,
    'literal migration' => UIBMS\SEO\migration_literal('A useful title', 'text') === 'A useful title',
    'template not copied' => UIBMS\SEO\migration_literal('%title% %sep% %sitename%', 'text') === null,
    'robots partial' => UIBMS\SEO\migration_robot_values(['noindex', 'nofollow', 'nosnippet']) === ['values' => ['_uibms_seo_index' => 'noindex', '_uibms_seo_follow' => 'nofollow'], 'unsupported' => true],
];
foreach ($checks as $name => $passed) {
    if (!$passed) {
        fwrite(STDERR, "FAILED: $name\n");
        exit(1);
    }
}
echo count($checks) . " foundation/helper checks passed\n";
