<?php
if (home_url('/') !== 'http://127.0.0.1:8080/' || !defined('UIBMS\SEO\VERSION')) {
    throw new RuntimeException('Disposable local site and active plugin required');
}
function upgrade_assert($value, string $message): void {
    if (!$value) throw new RuntimeException('FAILED: ' . $message);
    echo "PASS: $message\n";
}
$stage = getenv('UPGRADE_STAGE');
$expected = in_array($stage,['seed','rollback'],true) ? '0.1.0-rc.5' : '0.1.0-rc.7';
upgrade_assert(UIBMS\SEO\VERSION === $expected, $stage . ' actual installed package version ' . $expected);
if ($stage === 'seed') {
    $id = wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Upgrade fixture','post_content'=>'Public fixture.'],true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    $term = wp_insert_term('Upgrade fixture term','category');
    if (is_wp_error($term)) throw new RuntimeException($term->get_error_message());
    $tid = (int) $term['term_id'];
    update_post_meta($id,'_uibms_seo_title','Preserve exact title');
    update_post_meta($id,'_uibms_seo_index','noindex');
    update_post_meta($id,'rank_math_title','Preserve source title');
    update_term_meta($tid,'_uibms_seo_description','Preserve term description');
    $options = UIBMS\SEO\settings();
    $options['output_enabled'] = false;
    $options['identity_type'] = 'ServiceAreaBusiness';
    $options['identity_name'] = 'Upgrade fixture organization';
    $options['business'] = ['confirmed'=>true,'areas'=>['Cyprus'],'telephone'=>'','email'=>'','service_type'=>'Fixture service','same_as'=>[],'image'=>0];
    update_option(UIBMS\SEO\SETTINGS_KEY,$options);
    update_option('uibms_test_upgrade_snapshot',['post'=>$id,'term'=>$tid,'settings'=>$options],false);
    return;
}
$snapshot = get_option('uibms_test_upgrade_snapshot');
upgrade_assert(is_array($snapshot) && get_option(UIBMS\SEO\SETTINGS_KEY) === $snapshot['settings'], $stage . ' exact existing native settings preserved');
upgrade_assert(get_post_meta($snapshot['post'],'_uibms_seo_title',true) === 'Preserve exact title'
    && get_post_meta($snapshot['post'],'_uibms_seo_index',true) === 'noindex'
    && get_post_meta($snapshot['post'],'rank_math_title',true) === 'Preserve source title'
    && get_term_meta($snapshot['term'],'_uibms_seo_description',true) === 'Preserve term description', $stage . ' post, term, restrictions and Rank Math source intact');
upgrade_assert(!UIBMS\SEO\output_enabled() && !wp_next_scheduled(UIBMS\SEO\INDEXNOW_HOOK), $stage . ' paused ownership and disabled schedule preserved');
if ($stage === 'reupgrade') {
    wp_delete_post($snapshot['post'],true);
    wp_delete_term($snapshot['term'],'category');
    delete_option('uibms_test_upgrade_snapshot');
    $options = UIBMS\SEO\defaults();
    update_option(UIBMS\SEO\SETTINGS_KEY,$options);
}
