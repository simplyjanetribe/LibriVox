<?php
defined('LV_CATALOG_TEST') OR exit;
return [
    'filter_crawlers'=>true,
    'stopforumspam'=>getenv('LV_STOPFORUMSPAM')==='1',
    'turnstile'=>getenv('LV_TURNSTILE')==='1',
    'site_key'=>getenv('LV_TURNSTILE_SITE') ?: '',
    'secret_key'=>getenv('LV_TURNSTILE_SECRET') ?: '',
    'hostname'=>parse_url(getenv('LV_BASE_URL') ?: 'https://bulkworksuite.com/LibriVox/', PHP_URL_HOST)
];
