<?php
defined('BASEPATH') OR exit;
if (defined('LV_CATALOG_TEST')) {
    $route = ['default_controller' => 'preview', '404_override' => '',
              'translate_uri_dashes' => false, '(.+)' => 'preview/index'];
}
