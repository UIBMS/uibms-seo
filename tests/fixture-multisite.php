<?php
// Disposable actual subdirectory multisite installation.
if (!is_multisite() || !str_starts_with(home_url('/'), 'http://127.0.0.1:8080/')) {
    throw new RuntimeException('Disposable multisite required');
}
$sites = get_sites(['number'=>10]);
if (count($sites) !== 2) throw new RuntimeException('Expected exactly two fixture sites');
$out = ['sites'=>[]];
foreach ($sites as $site) {
    $site_id = (int) $site->blog_id;
    switch_to_blog($site_id);
    try {
        $name = 'Network fixture site ' . $site_id;
        update_option('blogname',$name);
        update_option('blog_public','1');
        update_option('permalink_structure','/%postname%/');
        $GLOBALS['wp_rewrite']->init();
        flush_rewrite_rules(false);
        $options = UIBMS\SEO\defaults();
        $options['output_enabled'] = true;
        update_option(UIBMS\SEO\SETTINGS_KEY,$options);
        $id = wp_insert_post(['post_title'=>$name,'post_name'=>'fixture-network-post','post_status'=>'publish',
            'post_type'=>'post','post_content'=>'<p>Site specific fixture.</p>'],true);
        if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
        $title='Network SEO title ' . $site_id;
        $description='Network SEO description ' . $site_id;
        update_post_meta($id,'_uibms_seo_title',$title);
        update_post_meta($id,'_uibms_seo_description',$description);
        if (UIBMS\SEO\frontend_context()) throw new RuntimeException('Switched query context must not render SEO');
        $out['sites'][]=['base'=>home_url('/'),'post'=>get_permalink($id),'id'=>$id,'title'=>$title,'description'=>$description];
        if (wp_next_scheduled(UIBMS\SEO\INDEXNOW_HOOK)) throw new RuntimeException('Unexpected network schedule');
    } finally {
        restore_current_blog();
    }
}
file_put_contents(getenv('COMPAT_FIXTURE'),wp_json_encode($out));
echo "PASS: actual subdirectory multisite isolated settings and switched contexts\n";
