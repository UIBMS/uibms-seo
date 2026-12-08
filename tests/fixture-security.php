<?php
// Disposable WordPress only: role/capability, nonce and safe migration tests.
if (home_url('/') !== 'http://127.0.0.1:8080/') {
    throw new RuntimeException('Disposable local site required');
}
function release_assert($value, string $message): void {
    if (!$value) {
        throw new RuntimeException('FAILED: ' . $message);
    }
    echo "PASS: $message\n";
}
$fixture = json_decode(file_get_contents(getenv('FIXTURE_FILE')), true, 512, JSON_THROW_ON_ERROR);
$id = (int) $fixture['post_id'];
$original = get_post_meta($id, '_uibms_seo_title', true);
$term_id = (int) $fixture['term_id'];
$term_original = get_term_meta($term_id, '_uibms_seo_title', true);
$admin = (int) get_user_by('login', 'seo_admin')->ID;
$subscriber = wp_insert_user(['user_login' => 'seo_fixture_subscriber', 'user_pass' => 'fixture-only-subscriber-123',
    'user_email' => 'subscriber@example.invalid', 'role' => 'subscriber']);
release_assert(!is_wp_error($subscriber), 'Created least-privilege fixture user');
try {
    foreach ([0, $subscriber, $admin] as $user) {
        wp_set_current_user($user);
        $req = new WP_REST_Request('POST', '/uibms-seo/v1/preview/' . $id);
        $req->set_header('content-type', 'application/json');
        $req->set_body(wp_json_encode(['text_only' => true, 'meta' => ['_uibms_seo_title' => 'Preview only']]));
        $res = rest_do_request($req);
        release_assert($user === $admin ? $res->get_status() === 200 : in_array($res->get_status(), [401,403], true),
            'REST preview authorization for user ' . $user);
        if ($user === $admin) {
            release_assert($res->get_data()['title'] === 'Preview only' && $res->get_headers()['Cache-Control'] === 'private, no-store', 'Authorized preview is read-only and not publicly cacheable');
        }
        $_POST = ['uibms_seo_nonce' => $user === $admin ? 'bad-nonce' : wp_create_nonce('uibms_seo_save'),
            'uibms_meta' => ['_uibms_seo_title' => 'Unauthorised value']];
        UIBMS\SEO\save_classic_metadata($id, get_post($id));
        release_assert(get_post_meta($id, '_uibms_seo_title', true) === $original, 'Classic metadata rejects missing capability or bad nonce');
        $_POST = ['uibms_seo_term_nonce' => $user === $admin ? 'bad-nonce' : wp_create_nonce('uibms_seo_term_' . $term_id),
            'uibms_term_meta' => ['_uibms_seo_title' => 'Unauthorised term value']];
        UIBMS\SEO\save_term_editor($term_id);
        release_assert(get_term_meta($term_id, '_uibms_seo_title', true) === $term_original, 'Term metadata rejects missing capability or bad nonce');
    }
    wp_set_current_user($admin);
    $_POST = ['uibms_seo_nonce' => wp_create_nonce('uibms_seo_save'), 'uibms_meta' => ['_uibms_seo_title' => 'Authorized temporary title']];
    UIBMS\SEO\save_classic_metadata($id, get_post($id));
    release_assert(get_post_meta($id, '_uibms_seo_title', true) === 'Authorized temporary title', 'Authorized Classic metadata save works');
    update_post_meta($id, '_uibms_seo_title', wp_slash($original));
    $_POST = ['uibms_seo_term_nonce' => wp_create_nonce('uibms_seo_term_' . $term_id), 'uibms_term_meta' => ['_uibms_seo_title' => 'Authorized temporary term title']];
    UIBMS\SEO\save_term_editor($term_id);
    release_assert(get_term_meta($term_id, '_uibms_seo_title', true) === 'Authorized temporary term title', 'Authorized term save works');
    update_term_meta($term_id, '_uibms_seo_title', wp_slash($term_original));
    $defaults = UIBMS\SEO\defaults();
    release_assert(!$defaults['indexnow_enabled'] && !$defaults['llms_enabled'] && !wp_next_scheduled(UIBMS\SEO\INDEXNOW_HOOK), 'Optional external discovery and schedule disabled by default');
    require_once dirname(UIBMS\SEO\FILE) . '/includes/business.php';
    $hours = UIBMS\SEO\business_hours(['Sunday'=>['mode'=>'open','opens'=>'22:00','closes'=>'04:00'],
        'Monday'=>['mode'=>'closed'], 'Tuesday'=>['mode'=>'open','opens'=>'21:00','closes'=>'03:00'],
        'Wednesday'=>['mode'=>'open','opens'=>'02:00','closes'=>'10:00']]);
    release_assert(!$hours, 'Contradictory overnight and closed/overlapping next-day hours omitted');
} finally {
    $_POST = [];
    wp_set_current_user($admin);
    update_post_meta($id, '_uibms_seo_title', wp_slash($original));
    update_term_meta($term_id, '_uibms_seo_title', wp_slash($term_original));
}
