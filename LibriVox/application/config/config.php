<?php
defined('BASEPATH') OR exit;
$config = [
    'base_url' => getenv('LV_BASE_URL') ?: 'https://bulkworksuite.com/LibriVox/',
    'index_page' => 'index.php', 'uri_protocol' => 'REQUEST_URI',
    'url_suffix' => '', 'language' => 'english', 'charset' => 'UTF-8',
    'enable_hooks' => false, 'subclass_prefix' => 'MY_', 'composer_autoload' => false,
    'permitted_uri_chars' => 'a-z 0-9~%.:_\-', 'allow_get_array' => true,
    'enable_query_strings' => false, 'controller_trigger' => 'c',
    'function_trigger' => 'm', 'directory_trigger' => 'd',
    'log_threshold' => 0, 'log_path' => '', 'log_date_format' => 'Y-m-d H:i:s',
    'cache_path' => '', 'cache_query_string' => true, 'error_views_path' => '',
    'encryption_key' => getenv('LV_KEY') ?: '',
    'sess_driver' => 'files', 'sess_cookie_name' => 'lv_test_session',
    'sess_save_path' => sys_get_temp_dir(), 'sess_expiration' => 7200,
    'cookie_prefix' => 'lv_', 'cookie_path' => '/LibriVox/', 'cookie_domain' => '',
    'cookie_secure' => true, 'cookie_httponly' => true,
    'global_xss_filtering' => false, 'csrf_protection' => true,
    'csrf_token_name' => 'lv_token', 'csrf_cookie_name' => 'lv_csrf',
    'csrf_expire' => 7200, 'csrf_regenerate' => true, 'csrf_exclude_uris' => [],
    'compress_output' => false, 'time_reference' => 'local',
    'rewrite_short_tags' => false, 'proxy_ips' => ''
];
spl_autoload_register(static function ($name) {
    if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name)) {
        foreach (['core','libraries'] as $dir) {
            $file = APPPATH.$dir.'/'.$name.'.php';
            if (is_file($file)) { require_once $file; return; }
        }
    }
});
