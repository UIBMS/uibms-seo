<?php
// Test-only, intercepted HTTP. No notification leaves this process.
use function UIBMS\SEO\settings;
use function UIBMS\SEO\indexnow_enqueue;
use function UIBMS\SEO\indexnow_dispatch;
use function UIBMS\SEO\indexnow_state;
function idx_assert($condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
    fwrite(STDERR, "PASS: $message\n");
}
$fixture = json_decode(file_get_contents(getenv('FIXTURE_FILE')), true);
$id = (int) $fixture['post_id'];
$post = get_post($id);
$url = get_permalink($post);
$before = settings();
$options = $before;
$options['indexnow_enabled'] = true;
$options['indexnow_key'] = 'fixture-key-123456';
update_option(UIBMS\SEO\SETTINGS_KEY, $options);
$sent = [];
$requests = [];
add_filter('pre_http_request', static function ($pre, $args, $target) use (&$sent, &$requests, $options) {
    $requests[] = $target;
    $body = '';
    if ($target === home_url('/' . $options['indexnow_key'] . '.txt')) {
        $body = $options['indexnow_key'];
    } elseif ($target === UIBMS\SEO\indexnow_robots_url()) {
        $body = "User-agent: *\nDisallow: /wp-admin/\n";
    } elseif ($target === UIBMS\SEO\INDEXNOW_ENDPOINT) {
        $sent[] = json_decode($args['body'], true);
    } else {
        return new WP_Error('fixture_unexpected', 'Unexpected fixture HTTP request.');
    }
    return ['headers' => [], 'body' => $body, 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
}, 99, 3);
// WP safe HTTP normally rejects loopback; explicitly permit only the
// disposable fixture's local host, while pre_http_request mocks all traffic.
add_filter('http_request_host_is_external', static fn($allowed, $host) => $host === '127.0.0.1' ? true : $allowed, 10, 2);
$fingerprint = UIBMS\SEO\indexnow_fingerprint($post, $url);
indexnow_enqueue($id, $url, 'changed', $fingerprint);
indexnow_enqueue($id, $url, 'changed', $fingerprint);
idx_assert(count(indexnow_state()['queue']) === 1, 'IndexNow duplicate queued event coalesced');
indexnow_dispatch();
idx_assert(count($sent) === 0 && count($requests) === 0, 'No transport outside cron');
define('DOING_CRON', true);
indexnow_dispatch();
idx_assert(count($sent) === 1 && $sent[0]['urlList'] === [$url], 'Mocked IndexNow payload contains only eligible public URL');
idx_assert(empty(indexnow_state()['queue']), 'Successful response clears accepted queue item');
indexnow_enqueue($id, $url, 'changed', $fingerprint);
idx_assert(empty(indexnow_state()['queue']), 'Accepted identical fingerprint deduplicated');
update_option(UIBMS\SEO\SETTINGS_KEY, $before);
idx_assert(!wp_next_scheduled(UIBMS\SEO\INDEXNOW_HOOK), 'Disabling clears pending delivery');
