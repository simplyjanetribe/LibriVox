<?php
define('LV_CATALOG_TEST', true);
if (extension_loaded('zlib') && !ini_get('zlib.output_compression') && !in_array('ob_gzhandler',ob_list_handlers(),true) && ($_SERVER['REQUEST_METHOD']??'')==='GET') {
    ob_start('ob_gzhandler');
}
$_SERVER['CI_ENV'] = 'production';
ini_set('display_errors','0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'sha256-u40qQlRktlK017DVp6bfaeJZUMD9JMcfgF0jJwiENZ0=' https://challenges.cloudflare.com; style-src 'self'; img-src 'self' data: https://archive.org https://*.archive.org; connect-src 'self' https://archive.org https://*.archive.org https://challenges.cloudflare.com; worker-src 'self'; manifest-src 'self'; media-src blob: https://archive.org https://*.archive.org; frame-src https://challenges.cloudflare.com; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");
require __DIR__.'/application/profile-editor.php';
define('LV_PROFILE_POST', ($_SERVER['REQUEST_METHOD']??'GET')==='POST' && isset($_GET['saveprofile']) && lvProfileDir());
require __DIR__.'/application/visitor.php';
$optionsFile=__DIR__.'/application/config/visitor-options.php';
lvGate(is_file($optionsFile) ? require $optionsFile : ['filter_crawlers'=>true,'turnstile'=>false,'stopforumspam'=>false]);
if(LV_PROFILE_POST) lvProfileSave();
chdir(__DIR__.'/public_html');
require __DIR__.'/public_html/index.php';
