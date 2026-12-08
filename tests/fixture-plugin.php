<?php
// Disposable CI fixture only. Never packaged with the plugin.
add_action('init', static function () {
    register_post_type('seo_portfolio', ['public' => true, 'show_in_rest' => true, 'has_archive' => true,
        'supports' => ['title', 'editor', 'excerpt', 'custom-fields', 'revisions'], 'label' => 'Portfolio']);
    register_post_type('seo_internal', ['public' => false, 'show_ui' => true, 'label' => 'Internal']);
    register_taxonomy('seo_genre', ['seo_portfolio'], ['public' => true, 'show_in_rest' => true, 'label' => 'Genres']);
}, 5);
add_filter('use_block_editor_for_post', static function ($enabled) {
    return isset($_GET['seo_classic']) ? false : $enabled;
});
add_filter('uibms_seo_known_redirect', static function ($redirect, $url) {
    return $redirect || str_contains($url, '/fixture-redirect/');
}, 10, 2);
// Never permit real network traffic from the disposable WP fixtures.
// Individual mocked test transports can replace this result later.
add_filter('pre_http_request', static function ($pre, $args, $url) {
    if (str_contains($url, 'api.indexnow.org')) {
        return new WP_Error('fixture_no_live_network', 'Live IndexNow is forbidden in CI.');
    }
    return new WP_Error('fixture_no_live_network', 'External transport disabled in fixture.');
}, 1, 3);
