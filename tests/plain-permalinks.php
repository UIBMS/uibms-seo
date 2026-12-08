<?php
// CLI fixture: verify plain links and pretty rewrite variants in a disposable site.
use function UIBMS\SEO\listing_page_url;
if (home_url('/') !== 'http://127.0.0.1:8080/') {
    throw new RuntimeException('Disposable local site required.');
}
global $wp_rewrite;
$original = get_option('permalink_structure');
$cases = [
    ['', home_url('/?cat=7'), home_url('/?cat=7&paged=2')],
    ['', home_url('/'), home_url('/?paged=2')],
    ['/%postname%/', home_url('/category/fixture/'), home_url('/category/fixture/page/2/')],
    ['/%postname%', home_url('/author/fixture'), home_url('/author/fixture/page/2')],
    ['/index.php/%postname%/', home_url('/'), home_url('/index.php/page/2/')],
    ['/%postname%/', home_url('/fr/?lang=fr'), home_url('/fr/page/2/?lang=fr')],
];
try {
    foreach ($cases as [$structure, $base, $expected]) {
        $wp_rewrite->set_permalink_structure($structure);
        $actual = listing_page_url($base, 2);
        if ($actual !== $expected) {
            throw new RuntimeException("Pagination mismatch for $structure: $actual vs $expected");
        }
        echo "PASS: native permalink pagination $expected\n";
    }
} finally {
    $wp_rewrite->set_permalink_structure($original);
    flush_rewrite_rules(false);
}
