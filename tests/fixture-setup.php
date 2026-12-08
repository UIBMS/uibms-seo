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

// Real PNG files of known dimensions, without an image-library dependency.
function seo_fixture_png(int $width, int $height): string {
    $chunk = static fn($type, $bytes) => pack('N', strlen($bytes)) . $type . $bytes . pack('N', crc32($type . $bytes));
    $row = "\0" . str_repeat("\x80", $width);
    return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0))
        . $chunk('IDAT', gzcompress(str_repeat($row, $height))) . $chunk('IEND', '');
}
function seo_fixture_image(int $parent, string $filename, int $width, int $height): array {
    $upload = wp_upload_bits($filename, null, seo_fixture_png($width, $height));
    seo_assert(empty($upload['error']), 'Created genuine PNG ' . $filename);
    $id = wp_insert_attachment(['post_title' => $filename, 'post_mime_type' => 'image/png', 'post_status' => 'inherit'], $upload['file'], $parent, true);
    seo_assert(!is_wp_error($id), 'Registered image ' . $filename);
    wp_update_attachment_metadata($id, ['width' => $width, 'height' => $height, 'file' => _wp_relative_upload_path($upload['file']), 'sizes' => []]);
    return [(int) $id, wp_get_attachment_url($id)];
}
$quality = seo_fixture_post('fixture-image-quality');
[$large_id, $large_url] = seo_fixture_image($quality, 'fixture-representative.png', 600, 400);
[$hidden_id, $hidden_url] = seo_fixture_image($quality, 'fixture-hidden.png', 800, 600);
$private_parent = seo_fixture_post('fixture-private-image-parent', ['post_status' => 'private']);
[$private_image_id, $private_image_url] = seo_fixture_image($private_parent, 'fixture-private-image.png', 800, 600);
update_post_meta($large_id, '_wp_attachment_image_alt', 'Stored Media Library alt');
$small_markup = '<img class="wp-image-' . $attachment . '" src="' . esc_url($attachment_url) . '" alt="Small image">';
$large_markup = '<img class="wp-image-' . $large_id . '" src="' . esc_url($large_url) . '" alt="Visible representative image">';
$hidden_markup = '<img hidden class="wp-image-' . $hidden_id . '" src="' . esc_url($hidden_url) . '">';
$private_markup = '<img class="wp-image-' . $private_image_id . '" src="' . esc_url($private_image_url) . '">';
wp_update_post(['ID' => $quality, 'post_content' => $small_markup . $hidden_markup . $private_markup . $large_markup]);
$explicit = seo_fixture_post('fixture-social-image-override', ['post_content' => $large_markup]);
update_post_meta($explicit, '_uibms_seo_social_image', $attachment);
$featured = seo_fixture_post('fixture-featured-image-priority', ['post_content' => $large_markup]);
update_post_meta($featured, '_thumbnail_id', $attachment);
$only_social = seo_fixture_post('fixture-only-social-image', ['post_type' => 'page']);
update_post_meta($only_social, '_uibms_seo_social_image', $large_id);
$decorative = seo_fixture_post('fixture-decorative-image', ['post_content' => $hidden_markup . $private_markup]);
$short_desc = seo_fixture_post('fixture-generated-description', ['post_content' => '<p>' . str_repeat('Meaningful descriptive article content provides useful information. ', 15) . '</p>']);
$long_description = str_repeat('Manual description must remain intact. ', 12);
$manual_desc = seo_fixture_post('fixture-manual-description');
update_post_meta($manual_desc, '_uibms_seo_description', trim($long_description));
$native_excerpt = seo_fixture_post('fixture-native-excerpt', ['post_excerpt' => trim($long_description)]);
$no_schema = seo_fixture_post('fixture-schema-disabled', ['post_content' => $large_markup]);
update_post_meta($no_schema, '_uibms_seo_schema_type', 'none');

$video_post = seo_fixture_post('fixture-native-video');
$video_upload = wp_upload_bits('fixture-native-video.mp4', null, base64_decode('AAAAIGZ0eXBpc29tAAACAGlzb21pc28yYXZjMW1wNDEAAAN1bW9vdgAAAGxtdmhkAAAAAAAAAAAAAAAAAAAD6AAAA+gAAQAAAQAAAAAAAAAAAAAAAAEAAAAAAAAAAAAAAAAAAAABAAAAAAAAAAAAAAAAAABAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAgAAAqB0cmFrAAAAXHRraGQAAAADAAAAAAAAAAAAAAABAAAAAAAAA+gAAAAAAAAAAAAAAAAAAAAAAAEAAAAAAAAAAAAAAAAAAAABAAAAAAAAAAAAAAAAAABAAAAAAEAAAABAAAAAAAAkZWR0cwAAABxlbHN0AAAAAAAAAAEAAAPoAAAQAAABAAAAAAIYbWRpYQAAACBtZGhkAAAAAAAAAAAAAAAAAAAoAAAAKABVxAAAAAAALWhkbHIAAAAAAAAAAHZpZGUAAAAAAAAAAAAAAABWaWRlb0hhbmRsZXIAAAABw21pbmYAAAAUdm1oZAAAAAEAAAAAAAAAAAAAACRkaW5mAAAAHGRyZWYAAAAAAAAAAQAAAAx1cmwgAAAAAQAAAYNzdGJsAAAAv3N0c2QAAAAAAAAAAQAAAK9hdmMxAAAAAAAAAAEAAAAAAAAAAAAAAAAAAAAAAEAAQABIAAAASAAAAAAAAAABFUxhdmM2MS4xOS4xMDEgbGlieDI2NAAAAAAAAAAAAAAAGP//AAAANWF2Y0MBZAAK/+EAGGdkAAqs2UQmwEQAAAMABAAAAwAoPEiWWAEABmjr48siwP34+AAAAAAQcGFzcAAAAAEAAAABAAAAFGJ0cnQAAAAAAAAYQAAAAAAAAAAYc3R0cwAAAAAAAAABAAAABQAACAAAAAAUc3RzcwAAAAAAAAABAAAAAQAAADhjdHRzAAAAAAAAAAUAAAABAAAQAAAAAAEAACgAAAAAAQAAEAAAAAABAAAAAAAAAAEAAAgAAAAAHHN0c2MAAAAAAAAAAQAAAAEAAAAFAAAAAQAAAChzdHN6AAAAAAAAAAAAAAAFAAAC1gAAAA4AAAAMAAAADAAAAAwAAAAUc3RjbwAAAAAAAAABAAADpQAAAGF1ZHRhAAAAWW1ldGEAAAAAAAAAIWhkbHIAAAAAAAAAAG1kaXJhcHBsAAAAAAAAAAAAAAAALGlsc3QAAAAkqXRvbwAAABxkYXRhAAAAAQAAAABMYXZmNjEuNy4xMDMAAAAIZnJlZQAAAxBtZGF0AAACrQYF//+p3EXpvebZSLeWLNgg2SPu73gyNjQgLSBjb3JlIDE2NCByMzEwOCAzMWUxOWY5IC0gSC4yNjQvTVBFRy00IEFWQyBjb2RlYyAtIENvcHlsZWZ0IDIwMDMtMjAyMyAtIGh0dHA6Ly93d3cudmlkZW9sYW4ub3JnL3gyNjQuaHRtbCAtIG9wdGlvbnM6IGNhYmFjPTEgcmVmPTMgZGVibG9jaz0xOjA6MCBhbmFseXNlPTB4MzoweDExMyBtZT1oZXggc3VibWU9NyBwc3k9MSBwc3lfcmQ9MS4wMDowLjAwIG1peGVkX3JlZj0xIG1lX3JhbmdlPTE2IGNocm9tYV9tZT0xIHRyZWxsaXM9MSA4eDhkY3Q9MSBjcW09MCBkZWFkem9uZT0yMSwxMSBmYXN0X3Bza2lwPTEgY2hyb21hX3FwX29mZnNldD0tMiB0aHJlYWRzPTIgbG9va2FoZWFkX3RocmVhZHM9MSBzbGljZWRfdGhyZWFkcz0wIG5yPTAgZGVjaW1hdGU9MSBpbnRlcmxhY2VkPTAgYmx1cmF5X2NvbXBhdD0wIGNvbnN0cmFpbmVkX2ludHJhPTAgYmZyYW1lcz0zIGJfcHlyYW1pZD0yIGJfYWRhcHQ9MSBiX2JpYXM9MCBkaXJlY3Q9MSB3ZWlnaHRiPTEgb3Blbl9nb3A9MCB3ZWlnaHRwPTIga2V5aW50PTI1MCBrZXlpbnRfbWluPTUgc2NlbmVjdXQ9NDAgaW50cmFfcmVmcmVzaD0wIHJjX2xvb2thaGVhZD00MCByYz1jcmYgbWJ0cmVlPTEgY3JmPTIzLjAgcWNvbXA9MC42MCBxcG1pbj0wIHFwbWF4PTY5IHFwc3RlcD00IGlwX3JhdGlvPTEuNDAgYXE9MToxLjAwAIAAAAAhZYiEABL//vet34FNwys1a7pXOLSVreQDky2wRNRWni73AAAACkGaJGxD//6pnTQAAAAIQZ5CeIIfAscAAAAIAZ5hdEP/BMQAAAAIAZ5jakP/BMU='));
seo_assert(empty($video_upload['error']), 'Created genuine native MP4 fixture');
$video_id = wp_insert_attachment(['post_title' => 'Fixture playable video', 'post_mime_type' => 'video/mp4', 'post_status' => 'inherit'], $video_upload['file'], $video_post, true);
seo_assert(!is_wp_error($video_id), 'Registered native video attachment');
wp_update_attachment_metadata($video_id, ['width' => 64, 'height' => 64, 'length' => 1, 'file' => _wp_relative_upload_path($video_upload['file'])]);
$video_file = wp_get_attachment_url($video_id);
update_post_meta($video_id, '_thumbnail_id', $large_id);
$make_video = static fn($attributes, $poster = '', $src = '') => '<!-- wp:video {"id":' . $video_id . '} --><figure class="wp-block-video"><video ' . $attributes . ($poster !== '' ? ' poster="' . esc_url($poster) . '"' : '') . ' src="' . esc_url($src ?: $video_file) . '"></video></figure><!-- /wp:video -->';
wp_update_post(['ID' => $video_post, 'post_content' => $make_video('controls', $large_url)]);
// Establish known native first-publication evidence on this disposable
// fixture (the actual video is directly attached and precedes publication).
global $wpdb;
$published = '2026-01-02 12:00:00';
$uploaded = '2026-01-02 11:00:00';
$wpdb->update($wpdb->posts, ['post_date' => $published, 'post_date_gmt' => $published, 'post_modified' => $published, 'post_modified_gmt' => $published], ['ID' => $video_post]);
$wpdb->update($wpdb->posts, ['post_date' => $uploaded, 'post_date_gmt' => $uploaded], ['ID' => $video_id]);
clean_post_cache($video_post);
clean_post_cache($video_id);
$video_background = seo_fixture_post('fixture-background-video', ['post_content' => $make_video('controls autoplay muted loop', $large_url)]);
$video_unknown = seo_fixture_post('fixture-video-unknown-date', ['post_content' => $make_video('controls', $large_url)]);
$video_no_poster = seo_fixture_post('fixture-video-missing-poster', ['post_content' => $make_video('controls')]);
$video_wrong_src = seo_fixture_post('fixture-video-wrong-source', ['post_content' => $make_video('controls', $large_url, 'https://example.com/unrelated.mp4')]);
$video_hidden = seo_fixture_post('fixture-hidden-video', ['post_content' => $make_video('controls hidden', $large_url)]);
$video_multiple = seo_fixture_post('fixture-multiple-videos', ['post_content' => $make_video('controls', $large_url) . $make_video('controls', $large_url)]);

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
$about = seo_fixture_post('fixture-about-business', ['post_type' => 'page']);
$contact = seo_fixture_post('fixture-contact-business', ['post_type' => 'page']);
$other_business = seo_fixture_post('fixture-other-business', ['post_type' => 'page', 'post_content' => '<p>Independent public venue at 9 Other Street.</p>']);
update_post_meta($about, '_uibms_seo_schema_type', 'AboutPage');
update_post_meta($contact, '_uibms_seo_schema_type', 'ContactPage');
update_post_meta($other_business, '_uibms_seo_schema_type', 'LocalBusiness');
update_post_meta($other_business, '_uibms_seo_schema_name', 'Independent public venue');
update_post_meta($other_business, '_uibms_seo_schema_address', '9 Other Street');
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
    'front_id' => $front, 'about_id' => $about, 'contact_id' => $contact,
    'about' => get_permalink($about), 'contact' => get_permalink($contact), 'other_business' => get_permalink($other_business),
    'site_name' => get_bloginfo('name', 'raw'), 'logo_id' => $large_id, 'business_photo_id' => (int) $attachment,
    'sitemap' => home_url('/wp-sitemap.xml'), 'base' => home_url('/'),
    'restricted' => get_permalink($restricted), 'header_restricted' => get_permalink($header_restricted),
    'inherited_robots' => get_permalink($inherited_robots), 'fr' => get_permalink($fr), 'en' => get_permalink($en),
    'multi' => get_permalink($multi),
    'author' => get_author_posts_url($author), 'year' => get_year_link((int) get_the_date('Y', $post)),
    'cpt_archive' => get_post_type_archive_link('seo_portfolio'),
    'post_id' => $post, 'term_id' => $tid, 'blog_id' => $blog, 'author_id' => $author,
    'quality' => get_permalink($quality), 'large_image' => $large_url, 'hidden_image' => $hidden_url,
    'private_image' => $private_image_url, 'explicit_image' => get_permalink($explicit), 'featured_image' => get_permalink($featured),
    'only_social' => get_permalink($only_social), 'decorative' => get_permalink($decorative),
    'short_desc' => get_permalink($short_desc), 'manual_desc' => get_permalink($manual_desc), 'native_excerpt' => get_permalink($native_excerpt),
    'long_description' => trim($long_description), 'no_schema' => get_permalink($no_schema),
    'video' => get_permalink($video_post), 'video_file' => $video_file, 'video_date' => '2026-01-02T12:00:00+00:00',
    'video_background' => get_permalink($video_background), 'video_unknown' => get_permalink($video_unknown),
    'video_no_poster' => get_permalink($video_no_poster), 'video_wrong_src' => get_permalink($video_wrong_src),
    'video_hidden' => get_permalink($video_hidden), 'video_multiple' => get_permalink($video_multiple),
];
// Cover every selectable schema type through actual public responses.
$fixture['schema_catalogue'] = [];
foreach (UIBMS\SEO\schema_registry(false) as $type => $entry) {
    $id = seo_fixture_post('fixture-schema-' . strtolower($type), ['post_type' => 'page', 'post_title' => 'Fixture ' . $type]);
    update_post_meta($id, '_uibms_seo_schema_type', $type);
    $values = ['name' => 'Fixture ' . $type, 'url' => get_permalink($id),
        'job_title' => 'Engineer', 'telephone' => '+357 99123456', 'address' => '1 Public Fixture Street',
        'service_type' => 'Repair', 'area_served' => 'Paphos', 'brand' => 'Fixture brand', 'sku' => 'SKU1',
        'operating_system' => 'Linux', 'application_category' => 'BusinessApplication',
        'creator' => 'Fixture author', 'start_date' => '2027-01-02T18:00:00+02:00',
        'end_date' => '2027-01-02T21:00:00+02:00', 'venue' => 'Fixture venue', 'isbn' => '9780306406157'];
    foreach ($entry['fields'] as $field) {
        update_post_meta($id, '_uibms_seo_schema_' . $field, $values[$field]);
    }
    $fixture['schema_catalogue'][$type] = get_permalink($id);
}
$invalid_event = seo_fixture_post('fixture-invalid-event', ['post_type' => 'page']);
update_post_meta($invalid_event, '_uibms_seo_schema_type', 'Event');
update_post_meta($invalid_event, '_uibms_seo_schema_start_date', '2027-01-03T18:00:00+02:00');
update_post_meta($invalid_event, '_uibms_seo_schema_end_date', '2027-01-02T18:00:00+02:00');
update_post_meta($invalid_event, '_uibms_seo_schema_venue', 'Fixture venue');
update_post_meta($invalid_event, '_uibms_seo_schema_address', '1 Public Street');
$fixture['invalid_event'] = get_permalink($invalid_event);
$unsafe = seo_fixture_post('fixture-schema-escaping', ['post_type' => 'page']);
update_post_meta($unsafe, '_uibms_seo_schema_type', 'Service');
update_post_meta($unsafe, '_uibms_seo_schema_name', '&lt;/script&gt;&lt;script&gt;window.fixtureInjected=1&lt;/script&gt;');
update_post_meta($unsafe, '_uibms_seo_canonical', 'javascript:alert(1)');
$fixture['unsafe'] = get_permalink($unsafe);
$fixture['unsafe_id'] = $unsafe;
file_put_contents(getenv('FIXTURE_FILE'), wp_json_encode($fixture));
