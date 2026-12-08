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
$response_code = 200;
$retry_after = '';
$on_send = null;
$retired = [];
$robots = "User-agent: *\nDisallow: /wp-admin/\n";
add_filter('pre_http_request', static function ($pre, $args, $target) use (&$sent, &$requests, &$response_code, &$retry_after, &$on_send, &$retired, &$robots) {
    $requests[] = $target;
    $body = '';
    $code = 200;
    $headers = [];
    $key = UIBMS\SEO\indexnow_key();
    if ($target === home_url('/' . $key . '.txt')) {
        $body = $key;
    } elseif ($target === UIBMS\SEO\indexnow_robots_url()) {
        $body = $robots;
    } elseif ($target === UIBMS\SEO\INDEXNOW_ENDPOINT) {
        $sent[] = json_decode($args['body'], true);
        $code = $response_code;
        if ($retry_after !== '') {
            $headers['retry-after'] = $retry_after;
        }
        if ($on_send) {
            $callback = $on_send;
            $on_send = null;
            $callback();
        }
    } elseif (isset($retired[$target]) && ($args['method'] ?? '') === 'HEAD') {
        $code = $retired[$target];
    } else {
        return new WP_Error('fixture_unexpected', 'Unexpected fixture HTTP request.');
    }
    return ['headers' => $headers, 'body' => $body, 'response' => ['code' => $code, 'message' => 'Fixture'], 'cookies' => []];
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
// Advance the fixture's retry clock without real sleeps or transport.
$due = static function () {
    $state = indexnow_state();
    $state['not_before'] = 0;
    update_option(UIBMS\SEO\INDEXNOW_STATE, $state, false);
    wp_clear_scheduled_hook(UIBMS\SEO\INDEXNOW_HOOK);
};
$hash = hash('sha256', $url);
$response_code = 429;
$retry_after = '1200';
indexnow_enqueue($id, $url, 'changed', 'fixture-retry');
indexnow_dispatch();
$state = indexnow_state();
idx_assert($state['queue'][$hash]['attempts'] === 1 && $state['not_before'] >= time() + 1195, '429 respects Retry-After and retries once');
$sent_count = count($sent);
indexnow_dispatch();
idx_assert(count($sent) === $sent_count, 'Backoff prevents premature retry');
$due();
$response_code = 503;
$retry_after = '';
indexnow_dispatch();
idx_assert(indexnow_state()['queue'][$hash]['attempts'] === 2, 'Transient 503 consumes second attempt');
$due();
indexnow_dispatch();
idx_assert(empty(indexnow_state()['queue']), 'Three-attempt retry cap enforced');
$due();
$response_code = 400;
indexnow_enqueue($id, $url, 'changed', 'fixture-permanent');
indexnow_dispatch();
idx_assert(empty(indexnow_state()['queue']) && indexnow_state()['last']['status'] === '400', 'Permanent protocol error not retried');
$due();
$response_code = 200;
indexnow_enqueue($id, $url, 'changed', 'fixture-old-token');
$on_send = static fn() => indexnow_enqueue($id, $url, 'changed', 'fixture-new-token');
indexnow_dispatch();
idx_assert(indexnow_state()['queue'][$hash]['fingerprint'] === 'fixture-new-token', 'New edit during old acknowledgement survives snapshot reconciliation');
$due();
indexnow_dispatch();
idx_assert(empty(indexnow_state()['queue']), 'Replacement edit accepted separately');
$due();
$robots = "User-agent: bingbot\nDisallow: /fixture-public/\n";
indexnow_enqueue($id, $url, 'changed', 'fixture-blocked');
$sent_count = count($sent);
indexnow_dispatch();
idx_assert(count($sent) === $sent_count && empty(indexnow_state()['queue']), 'Robots-disallowed public URL never submitted');
$robots = "User-agent: *\nDisallow: /wp-admin/\n";
$due();
// Create and delete actual public post; the retired address must return 404.
$retired_id = wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Fixture retired','post_name'=>'fixture-retired']);
$retired_url = get_permalink($retired_id);
UIBMS\SEO\indexnow_before_delete($retired_id, get_post($retired_id));
wp_delete_post($retired_id, true);
UIBMS\SEO\indexnow_after_delete($retired_id);
$retired[$retired_url] = 404;
indexnow_dispatch();
idx_assert(end($sent)['urlList'] === [$retired_url], 'Verified former public 404 URL accepted as retirement');
$due();
$private_id = wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Fixture visibility downgrade','post_name'=>'fixture-downgrade']);
$private_url = get_permalink($private_id);
indexnow_enqueue($private_id, $private_url, 'changed', 'fixture-downgrade');
wp_update_post(['ID'=>$private_id,'post_status'=>'private']);
$sent_count = count($sent);
indexnow_dispatch();
idx_assert(count($sent) === $sent_count && empty(indexnow_state()['queue']), 'Queued public URL removed after private downgrade');
$due();
// Disable while transport is in progress: old acknowledgement must not
// recreate a deleted queue option or another scheduled event.
indexnow_enqueue($id, $url, 'changed', 'fixture-disable-in-flight');
$on_send = static fn() => update_option(UIBMS\SEO\SETTINGS_KEY, $before);
indexnow_dispatch();
idx_assert(get_option(UIBMS\SEO\INDEXNOW_STATE, false) === false && !wp_next_scheduled(UIBMS\SEO\INDEXNOW_HOOK), 'Disable during transport does not recreate queue or cron');
update_option(UIBMS\SEO\SETTINGS_KEY, $options);
indexnow_enqueue($id, $url, 'changed', 'fixture-old-key');
$on_send = static function () use ($options, $id, $url) {
    $options['indexnow_key'] = 'fixture-rotated-key-123';
    update_option(UIBMS\SEO\SETTINGS_KEY, $options);
    indexnow_enqueue($id, $url, 'changed', 'fixture-new-key');
};
indexnow_dispatch();
idx_assert(indexnow_state()['queue'][$hash]['fingerprint'] === 'fixture-new-key', 'Old worker cannot clear a new key generation queue');
update_option(UIBMS\SEO\SETTINGS_KEY, $before);
idx_assert(!wp_next_scheduled(UIBMS\SEO\INDEXNOW_HOOK), 'Disabling clears pending delivery');
