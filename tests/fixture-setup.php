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

$image_post = seo_fixture_post('fixture-content-image', ['post_content' => '<p>Image fixture.</p>']);
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jG1sAAAAASUVORK5CYII=');
$upload = wp_upload_bits('fixture-native-image.png', null, $png);
seo_assert(empty($upload['error']), 'Created local Media Library image fixture');
$attachment = wp_insert_attachment(['post_title' => 'Native image fixture', 'post_mime_type' => 'image/png', 'post_status' => 'inherit'], $upload['file'], $image_post, true);
seo_assert(!is_wp_error($attachment), 'Native image attachment registered');
wp_update_attachment_metadata($attachment, ['width' => 1, 'height' => 1, 'file' => _wp_relative_upload_path($upload['file']), 'sizes' => []]);
$attachment_url = wp_get_attachment_url($attachment);
wp_update_post(['ID' => $image_post, 'post_content' => '<p>Image fixture.</p><img class="wp-image-' . $attachment . '" src="' . esc_url($attachment_url) . '" alt="Actual content image">']);
$bad_image_post = seo_fixture_post('fixture-mismatched-image', ['post_content' => '<img class="wp-image-' . $attachment . '" src="https://example.com/unrelated.png">']);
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
$restricted = seo_fixture_post('fixture-provider-noindex');
$header_restricted = seo_fixture_post('fixture-header-noindex');
$inherited_robots = seo_fixture_post('fixture-inherited-robots');
$fr = seo_fixture_post('fixture-language-fr', ['post_title' => 'Article français', 'post_content' => '<p>Contenu français.</p>']);
$en = seo_fixture_post('fixture-language-en', ['post_title' => 'English article']);
update_post_meta($fr, 'fixture_translation_id', $en);
update_post_meta($en, 'fixture_translation_id', $fr);
$multi = seo_fixture_post('fixture-multipage', ['post_content' => '<p>First part.</p><!--nextpage--><p>Second part.</p>']);
update_post_meta($multi, '_uibms_seo_canonical', get_permalink($post));
$internal = seo_fixture_post('fixture-internal', ['post_type' => 'seo_internal']);
$term = wp_insert_term('Fixture genre', 'seo_genre', ['slug' => 'fixture-genre']);
seo_assert(!is_wp_error($term), 'Created public taxonomy fixture');
$tid = (int) $term['term_id'];
wp_set_object_terms($cpt, [$tid], 'seo_genre');
for ($i = 1; $i <= 3; $i++) {
    $id = seo_fixture_post('fixture-portfolio-' . $i, ['post_type' => 'seo_portfolio']);
    wp_set_object_terms($id, [$tid], 'seo_genre');
}
update_term_meta($tid, '_uibms_seo_canonical', get_term_link($tid));
update_user_meta(get_current_user_id(), 'description', 'Public fixture author biography.');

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

// Verify query-level anti-lookup and cache invalidation independently of XML.
$options['output_enabled'] = true;
update_option(UIBMS\SEO\SETTINGS_KEY, $options);
$args = UIBMS\SEO\sitemap_post_args(['post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1], 'post');
$q = new WP_Query($args);
seo_assert(in_array($post, $q->posts, true) && !in_array($noindex, $q->posts, true), 'Scoped anti-lookup filters sitemap query');
seo_assert(str_contains($q->request, 'NOT EXISTS') && !str_contains($q->request, 'JOIN ' . $GLOBALS['wpdb']->postmeta), 'Sitemap exclusion avoids metadata JOIN');
update_post_meta($post, '_uibms_seo_sitemap_exclude', '1');
$q2 = new WP_Query($args);
seo_assert(!in_array($post, $q2->posts, true), 'Direct metadata exclusion invalidates sitemap query cache');
delete_post_meta($post, '_uibms_seo_sitemap_exclude');
$q3 = new WP_Query($args);
seo_assert(in_array($post, $q3->posts, true), 'Removing exclusion restores membership immediately');
$term_args = UIBMS\SEO\sitemap_term_args(['taxonomy' => 'seo_genre', 'hide_empty' => false, 'fields' => 'ids'], 'seo_genre');
seo_assert(in_array($tid, get_terms($term_args), true), 'Scoped term query includes public taxonomy');
update_term_meta($tid, '_uibms_seo_index', 'noindex');
seo_assert(!in_array($tid, get_terms($term_args), true), 'Direct term noindex invalidates sitemap query cache');
delete_term_meta($tid, '_uibms_seo_index');
seo_assert(in_array($tid, get_terms($term_args), true), 'Term membership restored immediately');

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
    'post' => get_permalink($post), 'post_id' => $post,
    'content_image' => get_permalink($image_post), 'mismatched_image' => get_permalink($bad_image_post), 'image_url' => $attachment_url, 'noindex' => get_permalink($noindex),
    'excluded' => get_permalink($excluded), 'protected' => get_permalink($protected),
    'private' => get_permalink($private), 'draft' => get_permalink($draft),
    'redirect' => get_permalink($redirect), 'canonical' => get_permalink($canonical),
    'cpt' => get_permalink($cpt), 'internal' => get_permalink($internal), 'term' => $term_url,
    'front' => home_url('/'), 'blog' => get_permalink($blog), 'migration' => get_permalink($migration),
    'sitemap' => home_url('/wp-sitemap.xml'), 'base' => home_url('/'),
    'restricted' => get_permalink($restricted), 'header_restricted' => get_permalink($header_restricted),
    'inherited_robots' => get_permalink($inherited_robots), 'fr' => get_permalink($fr), 'en' => get_permalink($en),
    'multi' => get_permalink($multi),
    'author' => get_author_posts_url($author), 'year' => get_year_link((int) get_the_date('Y', $post)),
    'cpt_archive' => get_post_type_archive_link('seo_portfolio'),
    'post_id' => $post, 'term_id' => $tid, 'blog_id' => $blog, 'author_id' => $author,
];
file_put_contents(getenv('FIXTURE_FILE'), wp_json_encode($fixture));
