<?php
// Disposable 100,000-post scenario. No test assets or data are packaged.
if (home_url('/') !== 'http://127.0.0.1:8080/' || getenv('BENCHMARK_POSTS') !== '100000') {
    throw new RuntimeException('Disposable 100K fixture required');
}
function scale_assert($value, string $message): void {
    if (!$value) throw new RuntimeException('FAILED: ' . $message);
    echo "PASS: $message\n";
}
global $wpdb;
$like = $wpdb->esc_like('uibms-benchmark-') . '%';
$ids = array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_name LIKE %s ORDER BY ID", $like)));
scale_assert(count($ids) === 100000, 'Actual 100,000 seeded posts');
$admin = (int) get_user_by('login', 'seo_admin')->ID;
wp_set_current_user($admin);
$before = UIBMS\SEO\settings();
$paused = $before;
$paused['output_enabled'] = false;
update_option(UIBMS\SEO\SETTINGS_KEY, $paused);
$source_ids = array_slice($ids, 0, 1200);
$start = microtime(true);
try {
    foreach ($source_ids as $n => $id) {
        add_post_meta($id, 'rank_math_facebook_title', 'Source title ' . $id, true);
        if ($n < 100) add_post_meta($id, '_uibms_seo_social_title', 'Existing title ' . $id, true);
    }
    $run = static function (bool $write) {
        $state = UIBMS\SEO\migration_initial($write ? 'importing' : 'scanning');
        $steps = 0;
        while ($state['phase'] === ($write ? 'importing' : 'scanning') && ++$steps <= 100) {
            $last = $state['counts']['objects'];
            $state = UIBMS\SEO\migration_step($state, $write);
            scale_assert($state['counts']['objects'] - $last <= UIBMS\SEO\MIGRATION_BATCH, 'Migration step bounded to 40 objects');
        }
        scale_assert($state['phase'] === ($write ? 'imported' : 'scanned'), 'Migration finished bounded cursor scan');
        return ['steps'=>$steps, 'counts'=>$state['counts']];
    };
    $scan = $run(false);
    scale_assert(!metadata_exists('post', $source_ids[100], '_uibms_seo_social_title'), 'Large scan is read-only');
    $import = $run(true);
    scale_assert(($import['counts']['imported']['_uibms_seo_social_title'] ?? 0) === 1100, 'Exactly 1,100 missing source titles imported');
    $repeat = $run(true);
    scale_assert(empty($repeat['counts']['imported']), 'Large repeated migration is idempotent');
    foreach ($source_ids as $n => $id) {
        if (get_post_meta($id, 'rank_math_facebook_title', true) !== 'Source title ' . $id
            || get_post_meta($id, '_uibms_seo_social_title', true) !== (($n < 100 ? 'Existing title ' : 'Source title ') . $id)) {
            throw new RuntimeException('Large import changed source or existing value');
        }
    }
    scale_assert(true, 'All 1,200 source titles and existing overrides verified');
} finally {
    update_option(UIBMS\SEO\SETTINGS_KEY, $before);
}
$migration_ms = round((microtime(true) - $start)*1000, 3);
// 500 unique native images on the first eligible sitemap page, not reused
// IDs. Real files and metadata exercise image privacy and DB lookup cost.
$eligible = array_values(array_filter($ids, static fn($id) => $id % 17 !== 0 && $id % 23 !== 0));
$fixture = json_decode(file_get_contents(getenv('FIXTURE_FILE')), true, 512, JSON_THROW_ON_ERROR);
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jG1sAAAAASUVORK5CYII=');
$sample = [];
foreach (array_slice($eligible, 0, 500) as $id) {
    $upload = wp_upload_bits('scale-image-' . $id . '.png', null, $png);
    if (!empty($upload['error'])) throw new RuntimeException($upload['error']);
    $attachment = wp_insert_attachment(['post_title'=>'Scale image ' . $id, 'post_mime_type'=>'image/png','post_status'=>'inherit'], $upload['file'], $id, true);
    if (is_wp_error($attachment)) throw new RuntimeException($attachment->get_error_message());
    wp_update_attachment_metadata($attachment, ['width'=>1,'height'=>1,'file'=>_wp_relative_upload_path($upload['file']),'sizes'=>[]]);
    $url = wp_get_attachment_url($attachment);
    update_post_meta($id, '_thumbnail_id', $attachment);
    $wpdb->update($wpdb->posts, ['post_content'=>'<p>Public scale media.</p><img class="wp-image-' . $attachment . '" src="' . esc_url($url) . '" alt="Actual scale image">'], ['ID'=>$id]);
    $sample[get_permalink($id)] = $url;
}
wp_cache_flush();
scale_assert(count($sample) === 500, '500 unique native images in large sitemap fixture');
$fixture['scale'] = ['seeded'=>count($ids), 'eligible'=>count($eligible), 'images'=>$sample, 'migration_ms'=>$migration_ms,
    'scan_steps'=>$scan['steps'],'import_steps'=>$import['steps'],'repeat_steps'=>$repeat['steps']];
file_put_contents(getenv('FIXTURE_FILE'), wp_json_encode($fixture));
