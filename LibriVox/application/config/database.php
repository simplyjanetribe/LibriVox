<?php
defined('BASEPATH') OR exit;
$active_group = 'default';
$query_builder = true;
$db['default'] = [
    'hostname'=>getenv('LV_DB_HOST') ?: '127.0.0.1',
    'port'=>(int)(getenv('LV_DB_PORT') ?: 3306),
    'database'=>getenv('LV_DB_NAME') ?: '',
    'username'=>getenv('LV_DB_USER') ?: '',
    'password'=>getenv('LV_DB_PASSWORD') ?: '',
    'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>false,
    'cache_on'=>false,'cachedir'=>'','char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci',
    'swap_pre'=>'','encrypt'=>false,'compress'=>false,'stricton'=>false,'failover'=>[],'save_queries'=>false
];
$db['catalog']=$db['default'];
