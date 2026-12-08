<?php
// Destructive only on the disposable local CI fixture. Never package.
if (home_url('/') !== 'http://127.0.0.1:8080/') {
    throw new RuntimeException('Benchmark requires the disposable loopback site.');
}
global $wpdb;
$size = max(0, min(100000, (int) (getenv('BENCHMARK_POSTS') ?: 10000)));
$author = (int) get_user_by('login', 'seo_admin')->ID;
$wpdb->query('START TRANSACTION');
try {
    for ($i = 1; $i <= $size; $i += 250) {
        $values = [];
        for ($j = $i; $j <= min($i + 249, $size); $j++) {
            $slug = 'uibms-benchmark-' . $j;
            $values[] = $wpdb->prepare("(%d,'2026-01-01 12:00:00','2026-01-01 12:00:00',%s,%s,'','publish','closed','closed',%s,'','','2026-01-01 12:00:00','2026-01-01 12:00:00','','post')",
                $author, '<p>' . str_repeat('Public benchmark text with realistic article content. ', 12) . '</p>', 'Benchmark article ' . $j, $slug);
        }
        $sql = "INSERT INTO {$wpdb->posts} (post_author,post_date,post_date_gmt,post_content,post_title,post_excerpt,post_status,comment_status,ping_status,post_name,to_ping,pinged,post_modified,post_modified_gmt,post_content_filtered,post_type) VALUES " . implode(',', $values);
        if ($wpdb->query($sql) === false) {
            throw new RuntimeException('Failed to seed posts: ' . $wpdb->last_error);
        }
    }
    $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_name LIKE %s ORDER BY ID", $wpdb->esc_like('uibms-benchmark-') . '%'));
    foreach (array_chunk($ids, 250) as $chunk) {
        $values = [];
        foreach ($chunk as $id) {
            $id = (int) $id;
            $meta = ['_uibms_seo_title' => 'Benchmark title ' . $id, '_uibms_seo_description' => 'A literal description for benchmark content.', 'fixture_other_metadata' => 'unrelated data'];
            if ($id % 17 === 0) {
                $meta['_uibms_seo_index'] = 'noindex';
            }
            if ($id % 23 === 0) {
                $meta['_uibms_seo_sitemap_exclude'] = '1';
            }
            foreach ($meta as $key => $value) {
                $values[] = $wpdb->prepare('(%d,%s,%s)', $id, $key, $value);
            }
        }
        if ($values && $wpdb->query("INSERT INTO {$wpdb->postmeta} (post_id,meta_key,meta_value) VALUES " . implode(',', $values)) === false) {
            throw new RuntimeException('Failed to seed metadata: ' . $wpdb->last_error);
        }
    }
    $wpdb->query('COMMIT');
} catch (Throwable $e) {
    $wpdb->query('ROLLBACK');
    throw $e;
}
wp_cache_flush();
echo 'Seeded benchmark posts: ' . count($ids) . "\n";
