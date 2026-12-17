<?php
defined('BASEPATH') OR exit;

// Only generated paths are exposed. Remote addresses come from the catalog.
function lvCoverKey(array $row): string
{
    return (int)$row['id'].'-'.substr(hash('sha256',($row['coverart_jpg']??'').'|'.($row['coverart_thumbnail']??'')),0,16);
}

function lvCoverSet(array $row): string
{
    if (getenv('LV_WEBP')==='0' || empty($row['id']) ||
        (empty($row['coverart_thumbnail']) && empty($row['coverart_jpg']))) return '';
    $key=lvCoverKey($row);
    $meta=dirname(__DIR__,2).'/public_html/studio/covers/'.$key.'/sizes.json';
    if (!is_file($meta)) return '';
    $sizes=json_decode((string)@file_get_contents($meta),true);
    if (!is_array($sizes)) return '';
    $set=[];
    foreach ($sizes as $w) {
        if (is_int($w) && $w>0 && $w<=600) $set[]="/LibriVox/public_html/studio/covers/$key/$w.webp {$w}w";
    }
    return implode(', ',$set);
}

function lvCoverSource(array $row,string $sizes): string
{
    $set=lvCoverSet($row);
    return $set ? '<source type="image/webp" srcset="'.$set.'" sizes="'.htmlspecialchars($sizes,ENT_QUOTES,'UTF-8').'">' : '';
}
