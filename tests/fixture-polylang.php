<?php
// Actual Polylang integration; no simulated translation or hreflang filters.
if (home_url('/') !== 'http://127.0.0.1:8080/' || !defined('POLYLANG_VERSION')
    || !function_exists('PLL') || !function_exists('pll_save_post_translations')) {
    throw new RuntimeException('Real Polylang on disposable site required');
}
function pll_assert_fixture($value, string $message): void {
    if (!$value) throw new RuntimeException('FAILED: ' . $message);
    echo "PASS: $message\n";
}
wp_set_current_user((int) get_user_by('login', 'seo_admin')->ID);
$model = PLL()->model;
if (getenv('PLL_FIXTURE_STAGE') === 'languages') {
$definitions = null;
foreach ([WP_PLUGIN_DIR . '/polylang/settings/languages.php', WP_PLUGIN_DIR . '/polylang/src/settings/languages.php'] as $path) {
    if (is_file($path)) {
        $definitions = require $path;
        break;
    }
}
pll_assert_fixture(is_array($definitions), 'Actual Polylang language definitions available');
foreach (['en_US', 'fr_FR'] as $locale) {
    if ($model->get_language($locale)) continue;
    $args = $definitions[$locale];
    $args['slug'] = $args['code'];
    $args['rtl'] = (int) ($args['dir'] === 'rtl');
    $args['term_group'] = 0;
    $result = $model->add_language($args);
    if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
}
$model->clean_languages_cache();
$model->update_default_lang('en');
pll_assert_fixture($model->get_language('en') && $model->get_language('fr'), 'Real English and French languages created');
    return;
}
pll_assert_fixture($model->get_language('en') && $model->get_language('fr'), 'Both languages available at fresh CLI bootstrap');
$GLOBALS['wp_rewrite']->set_permalink_structure('/%postname%/');
$posts = [];
foreach (['en'=>['English release article','fixture-polylang-en','A real English translation.'],
    'fr'=>['Article de validation français','fixture-polylang-fr','Une vraie traduction française.']] as $lang => [$title,$slug,$content]) {
    $id = wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>$title,'post_name'=>$slug,
        'post_content'=>'<p>' . $content . '</p>', 'post_excerpt'=>$content], true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    pll_set_post_language($id, $lang);
    $posts[$lang] = $id;
}
pll_save_post_translations($posts);
pll_assert_fixture(pll_get_post_translations($posts['en'])['fr'] === $posts['fr'], 'Native Polylang translation relationship saved');
flush_rewrite_rules(false);
$options = UIBMS\SEO\settings();
$options['output_enabled'] = true;
update_option(UIBMS\SEO\SETTINGS_KEY,$options);
$fixture = ['version'=>POLYLANG_VERSION,'base'=>home_url('/'),'posts'=>[]];
foreach ($posts as $lang=>$id) {
    $fixture['posts'][$lang] = ['id'=>$id,'url'=>get_permalink($id),'locale'=>pll_get_post_language($id,'locale')];
}
file_put_contents(getenv('COMPAT_FIXTURE'),wp_json_encode($fixture));
echo 'Translation fixture: ' . wp_json_encode($fixture) . "\n";
echo 'Polylang version: ' . POLYLANG_VERSION . "\n";
