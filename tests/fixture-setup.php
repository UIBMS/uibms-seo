<?php
// Executed inside a disposable WordPress site via WP-CLI.
use function UIBMS\SEO\settings;
use function UIBMS\SEO\migration_step;
use function UIBMS\SEO\migration_initial;
use function UIBMS\SEO\migration_plan;
use function UIBMS\SEO\output_enabled;

function seo_assert($condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
    fwrite(STDERR, "PASS: $message\n");
}
function seo_fixture_post(string $slug, array $extra = []): int {
    $id = wp_insert_post(array_merge([
        'post_title' => ucfirst(str_replace('-', ' ', $slug)),
        'post_name' => $slug, 'post_status' => 'publish', 'post_type' => 'post',
        'post_content' => '<p>Visible fixture content for search discovery.</p>',
        'post_author' => get_current_user_id(),
    ], $extra), true);
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    return (int) $id;
}
wp_set_current_user((int) get_user_by('login', 'seo_admin')->ID);
$GLOBALS['wp_rewrite']->set_permalink_structure('/%postname%/');
flush_rewrite_rules(false);
seo_assert(output_enabled(), 'Fresh site metadata output enabled');
seo_assert(!settings()['indexnow_enabled'] && !settings()['llms_enabled'], 'Optional discovery disabled by default');
seo_assert(!wp_next_scheduled(UIBMS\SEO\INDEXNOW_HOOK), 'No IndexNow schedule on fresh site');
seo_assert(isset(UIBMS\SEO\public_types()['seo_portfolio']) && !isset(UIBMS\SEO\public_types()['seo_internal']), 'Automatic public CPT detection');
seo_assert(isset(UIBMS\SEO\public_taxonomies()['seo_genre']), 'Automatic public taxonomy detection');

$post = seo_fixture_post('fixture-public', [
    'post_title' => 'Fixture headline',
    'post_excerpt' => 'Visible fixture excerpt.',
    'post_content' => '<p>Visible fixture content.</p><img src="https://example.com/image.jpg?a=1&amp;b=2" alt="Fixture image">',
]);
update_post_meta($post, '_uibms_seo_title', 'Fixture custom title');
update_post_meta($post, '_uibms_seo_description', 'Fixture custom description.');
update_post_meta($post, '_uibms_seo_social_title', 'Fixture social title');

$noindex = seo_fixture_post('fixture-noindex');
update_post_meta($noindex, '_uibms_seo_index', 'noindex');
update_post_meta($noindex, '_uibms_seo_follow', 'nofollow');
$excluded = seo_fixture_post('fixture-excluded');
update_post_meta($excluded, '_uibms_seo_sitemap_exclude', '1');
$protected = seo_fixture_post('fixture-protected', ['post_password' => 'fixture-only', 'post_content' => 'SECRET-FIXTURE-TEXT']);
$private = seo_fixture_post('fixture-private', ['post_status' => 'private', 'post_content' => 'SECRET-PRIVATE-TEXT']);
$draft = seo_fixture_post('fixture-draft', ['post_status' => 'draft']);
$redirect = seo_fixture_post('fixture-redirect');
$canonical = seo_fixture_post('fixture-canonical');
update_post_meta($canonical, '_uibms_seo_canonical', get_permalink($post));
$cpt = seo_fixture_post('fixture-portfolio', ['post_type' => 'seo_portfolio']);
$internal = seo_fixture_post('fixture-internal', ['post_type' => 'seo_internal']);
$term = wp_insert_term('Fixture genre', 'seo_genre', ['slug' => 'fixture-genre']);
seo_assert(!is_wp_error($term), 'Created public taxonomy fixture');
$tid = (int) $term['term_id'];
wp_set_object_terms($cpt, [$tid], 'seo_genre');

$migration = seo_fixture_post('fixture-migration');
update_post_meta($migration, 'rank_math_title', 'Preserve existing target');
update_post_meta($migration, 'rank_math_description', 'Imported literal description.');
update_post_meta($migration, 'rank_math_robots', ['noindex', 'nofollow', 'nosnippet']);
update_post_meta($migration, 'rank_math_facebook_title', 'Imported social title');
update_post_meta($migration, 'rank_math_twitter_title', 'Separate Twitter title');
update_post_meta($migration, 'rank_math_schema_Article', ['@type' => 'Article']);
update_post_meta($migration, '_uibms_seo_title', 'Existing UIBMS title');
update_term_meta($tid, 'rank_math_title', 'Imported genre title');
update_post_meta($draft, 'rank_math_title', '%title% %sep% %sitename%');
update_option('rank-math-options-titles', ['pt_post_title' => '%title%']);
$source = get_post_meta($migration, 'rank_math_robots', true);

$scan = migration_initial('scanning');
for ($i = 0; $i < 20 && $scan['phase'] === 'scanning'; $i++) {
    $scan = migration_step($scan, false);
}
seo_assert($scan['phase'] === 'scanned', 'Read-only migration scan completed');
seo_assert(!metadata_exists('post', $migration, '_uibms_seo_description'), 'Scan does not change target metadata');
seo_assert(!empty($scan['counts']['unsupported']['rank_math_twitter_title']), 'Unsupported independent social settings reported');
seo_assert(!empty($scan['counts']['unsupported']['rank_math_title']), 'Variable template reported instead of copied');
seo_assert(!empty($scan['warnings']['rank-math-options-titles']), 'Global settings reported');

$options = settings();
$options['output_enabled'] = false;
update_option(UIBMS\SEO\SETTINGS_KEY, $options);
$import = migration_initial('importing');
for ($i = 0; $i < 20 && $import['phase'] === 'importing'; $i++) {
    $import = migration_step($import, true);
}
seo_assert($import['phase'] === 'imported' && $import['counts']['failed'] === 0, 'Bounded migration completed');
seo_assert(get_post_meta($migration, '_uibms_seo_title', true) === 'Existing UIBMS title', 'Existing UIBMS data preserved');
seo_assert(get_post_meta($migration, '_uibms_seo_description', true) === 'Imported literal description.', 'Literal description imported');
seo_assert(get_post_meta($migration, '_uibms_seo_index', true) === 'noindex' && get_post_meta($migration, '_uibms_seo_follow', true) === 'nofollow', 'Restrictive robots imported');
seo_assert(get_post_meta($migration, 'rank_math_robots', true) === $source, 'Source metadata unchanged');
seo_assert(get_term_meta($tid, '_uibms_seo_title', true) === 'Imported genre title', 'Taxonomy metadata imported');
seo_assert(!metadata_exists('post', $draft, '_uibms_seo_title'), 'Unsupported template not imported');
$repeat = migration_initial('importing');
for ($i = 0; $i < 20 && $repeat['phase'] === 'importing'; $i++) {
    $repeat = migration_step($repeat, true);
}
seo_assert($repeat['phase'] === 'imported' && empty($repeat['counts']['imported']), 'Repeated import idempotent');

$options['output_enabled'] = true;
$options['identity_type'] = 'Organization';
$options['identity_name'] = 'Fixture organization';
$options['verification'] = ['google' => 'fixture-token'];
update_option(UIBMS\SEO\SETTINGS_KEY, $options);
$author = get_current_user_id();
$front = seo_fixture_post('fixture-front', ['post_type' => 'page']);
$blog = seo_fixture_post('fixture-blog', ['post_type' => 'page']);
update_option('show_on_front', 'page');
update_option('page_on_front', $front);
update_option('page_for_posts', $blog);
update_option('posts_per_page', 2);
$GLOBALS['wp_rewrite']->set_permalink_structure('/%postname%/');
flush_rewrite_rules(false);
$term_url = get_term_link($tid);
seo_assert(!is_wp_error($term_url), 'Taxonomy permalink available');
$fixture = [
    'post' => get_permalink($post), 'post_id' => $post, 'noindex' => get_permalink($noindex),
    'excluded' => get_permalink($excluded), 'protected' => get_permalink($protected),
    'private' => get_permalink($private), 'draft' => get_permalink($draft),
    'redirect' => get_permalink($redirect), 'canonical' => get_permalink($canonical),
    'cpt' => get_permalink($cpt), 'internal' => get_permalink($internal), 'term' => $term_url,
    'front' => home_url('/'), 'blog' => get_permalink($blog), 'migration' => get_permalink($migration),
    'sitemap' => home_url('/wp-sitemap.xml'), 'base' => home_url('/'),
];
file_put_contents(getenv('FIXTURE_FILE'), wp_json_encode($fixture));
