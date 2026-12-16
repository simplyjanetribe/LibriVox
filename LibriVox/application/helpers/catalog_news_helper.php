<?php
defined('BASEPATH') OR exit;

function lvNewsExcerpt($description)
{
    $text = html_entity_decode(strip_tags((string)$description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/[[:space:]]+/u', ' ', $text));
    // Keep the introduction, leaving the podcast chapter list on the article page.
    $text = preg_replace('/ 0:00 [–-] .*/u', ' […]', $text);
    if (mb_strlen($text,'UTF-8') > 420) {
        $text = rtrim(preg_replace('/ [^ ]*$/u', '', mb_substr($text,0,418,'UTF-8'))).' […]';
    }
    return $text;
}

function lvBlogPosts()
{
    $fallback = [
        ['LibriVox API Update','2026-09-16','https://librivox.org/2026/09/16/librivox-api-update/', 'Thanks to many, many volunteers, the LibriVox catalog has grown to include more than 21,000 completed projects. Our only official outlet is the LibriVox.org web site, but because all LibriVox recordings are in the Public Domain, third parties – app developers, archivists, streaming channels and curators – are more than welcome to share and re-share […]'],
        ['LibriVox Community Podcast #162','2025-12-03','https://librivox.org/2025/12/03/librivox-community-podcast-162/', 'In this episode, volunteers discuss careers and LibriVox, share language updates and explore the audio archives.'],
        ['LibriVox Community Podcast #161','2025-10-15','https://librivox.org/2025/10/15/librivox-community-podcast-161/', 'This episode continues the conversation about social connections among volunteers and includes a reading from the 20th anniversary collection.'],
        ['Happy 20th Anniversary, LibriVox!','2025-08-01','https://librivox.org/2025/08/01/happy-20th-anniversary-librivox/', 'LibriVox looks back on two decades of volunteer recording and the growth of its free audiobook collection.']
    ];
    if (!function_exists('curl_init') || !function_exists('simplexml_load_string')) return $fallback;
    $path = APPPATH.'cache/lv-blog-excerpts-v3.json';
    if (!is_dir(dirname($path))) @mkdir(dirname($path),0750,true);
    $file = @fopen($path, 'c+');
    if (!$file || !flock($file, LOCK_EX | LOCK_NB)) return $fallback;
    try {
        $cache = json_decode(stream_get_contents($file), true);
        $posts = $cache['posts'] ?? $fallback;
        if (($cache['retry'] ?? 0) > time()) return $posts;
        $ch = curl_init('https://librivox.org/feed/');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT_MS=>1200, CURLOPT_TIMEOUT_MS=>3000,
            CURLOPT_MAXFILESIZE=>1048576, CURLOPT_USERAGENT=>'LibriVoxCatalog/1.0 (public news feed)'
        ]);
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && !ini_get('curl.cainfo')) {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        $raw = curl_exec($ch);
        $fresh = [];
        if (curl_getinfo($ch,CURLINFO_HTTP_CODE)===200 && is_string($raw) && strlen($raw)<1048576
            && stripos($raw,'<!DOCTYPE')===false && ($xml=@simplexml_load_string($raw,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOCDATA))) {
            foreach($xml->channel->item ?? [] as $item){
                $link=trim((string)$item->link);
                $name=trim((string)$item->title);
                $date=strtotime((string)$item->pubDate);
                if (!$date || !$name || !preg_match('~^https://librivox[.]org/[0-9]{4}/[0-9]{2}/[0-9]{2}/[a-zA-Z0-9%_-]+/?$~D',$link))continue;
                $excerpt=lvNewsExcerpt($item->description);
                if ($excerpt==='') continue;
                $fresh[]=[$name,str_replace('/','-',substr(parse_url($link,PHP_URL_PATH),1,10)),$link,$excerpt,
                    (string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded];
                if(count($fresh)===10)break;
            }
        }
        if ($fresh) $posts=$fresh;
        rewind($file);
        ftruncate($file,0);
        fwrite($file,json_encode(['retry'=>time()+($fresh?3600:300),'posts'=>$posts]));
        return $posts;
    } finally {
        fclose($file);
    }
}

