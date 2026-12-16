<?php
defined('BASEPATH') OR exit;

function lvPages() {
    $file=APPPATH.'cache/public-pages-v1.json';
    $raw=@file_get_contents($file);
    if ((!$raw || filemtime($file)<time()-21600) && function_exists('curl_init')) {
        if (!is_dir(dirname($file))) @mkdir(dirname($file),0750,true);
        $lock=@fopen($file.'.lock','c');
        if (!$lock || flock($lock,LOCK_EX|LOCK_NB)) {
            $ch=curl_init('https://librivox.org/wp-json/wp/v2/pages?per_page=100&_fields=id,slug,link,title,content');
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>5,CURLOPT_MAXFILESIZE=>4194304,CURLOPT_USERAGENT=>'LibriVoxCatalog/1.0 (public pages)']);
            if (PHP_OS_FAMILY==='Windows' && defined('CURLSSLOPT_NATIVE_CA')) curl_setopt($ch,CURLOPT_SSL_OPTIONS,CURLSSLOPT_NATIVE_CA);
            $body=curl_exec($ch);
            if (curl_getinfo($ch,CURLINFO_HTTP_CODE)===200 && is_string($body) && strlen($body)<4194304 && isset(json_decode($body,true)[0]['slug'])) {
                $raw=$body;
                if ($lock && @file_put_contents($file.'.tmp',$raw)!==false) @rename($file.'.tmp',$file);
            }
        }
        if ($lock) fclose($lock);
    }
    $pages=[];
    foreach (json_decode($raw?:'[]',true)?:[] as $row) {
        if (!preg_match('/^[a-z0-9-]+$/D',$row['slug']??'') || !isset($row['content']['rendered'],$row['title']['rendered'])) continue;
        $pages[$row['slug']]=[html_entity_decode(strip_tags($row['title']['rendered']),ENT_QUOTES|ENT_HTML5,'UTF-8'),$row['content']['rendered']];
    }
    uasort($pages,static fn($a,$b)=>strcasecmp($a[0],$b[0]));
    return $pages;
}

function lvPageMarkup($html,$pages) {
    if (!class_exists('DOMDocument')) return '';
    $doc=new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
    $escape=static fn($s)=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $render=static function($node)use(&$render,$escape,$pages){
        if ($node->nodeType===XML_TEXT_NODE) return $escape($node->nodeValue);
        if ($node->nodeType!==XML_ELEMENT_NODE) return '';
        $tag=$node->nodeName;
        if(in_array($tag,['script','style','iframe','object','form','svg','template'],true))return '';
        if($tag==='br'||$tag==='hr')return "<$tag>";
        $body='';
        foreach($node->childNodes as $child)$body.=$render($child);
        $id=$node->getAttribute('id')?:$node->getAttribute('name');
        $attrs=$id!==''?' id="lv-'.$escape($id).'"':'';
        if ($tag==='img')return $escape($node->getAttribute('alt'));
        if ($tag==='a') {
            $url=trim($node->getAttribute('href'));
            if(preg_match('~^(?:https?://(?:www\.)?librivox\.org)?/api/info/?(?:#([a-zA-Z0-9_-]+))?$~iD',$url,$apiMatch)){
                $url='?info=api-info'.(isset($apiMatch[1])?'#'.$apiMatch[1]:'');
            } elseif(preg_match('~^(?:https?://(?:www\.)?librivox\.org)?/(?:pages/)?([a-z0-9-]+)/?(?:#(.*))?$~iD',$url,$m)&&isset($pages[$m[1]])){
                $url='?info='.$m[1].(isset($m[2])?'#lv-'.$m[2]:'');
            } elseif(str_starts_with($url,'#')) $url='#lv-'.substr($url,1);
            else {
                if(preg_match('~^/(?!/)~',$url))$url='https://librivox.org'.$url;
                if(!preg_match('~^(?:https?://|mailto:)~i',$url)||preg_match('/[\x00-\x20]/',$url))return "<span$attrs>$body</span>";
                $attrs.=' rel="noopener noreferrer" target="_blank"';
            }
            $attrs.=' href="'.$escape($url).'"';
        } elseif(!in_array($tag,['h2','h3','h4','p','blockquote','em','strong','b','i','ol','ul','li','table','tbody','thead','tr','th','td','small','code','pre','dl','dt','dd','div','span'],true))return $body;
        return "<$tag$attrs>$body</$tag>";
    };
    $body=$doc->getElementsByTagName('body')->item(0);
    return $body?$render($body):'';
}
