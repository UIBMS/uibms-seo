<?php
// Bootstrap contract only, not a WordPress integration test.
define('ABSPATH', __DIR__ . '/');
ob_start();
require dirname(__DIR__) . '/uibms-seo.php';
$output = ob_get_clean();
if ($output !== '' || !defined('UIBMS\\SEO\\VERSION') || UIBMS\SEO\VERSION !== '0.0.1') {
    fwrite(STDERR, "Foundation contract failed\n");
    exit(1);
}
echo "Foundation contract passed\n";
