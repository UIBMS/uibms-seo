<?php
if (home_url('/') !== 'http://127.0.0.1:8080/' || getenv('BENCHMARK_POSTS') !== '100000') {
    throw new RuntimeException('Disposable 100K fixture required');
}
global $wpdb;
$like = $wpdb->esc_like('uibms-benchmark-') . '%';
$wpdb->query($wpdb->prepare("DELETE m FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_name LIKE %s", $like));
$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->posts} WHERE post_name LIKE %s", $like));
wp_cache_flush();
