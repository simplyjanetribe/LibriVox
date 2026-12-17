<?php
// Scheduled CLI job only. Page requests never download or transcode remote files.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
define('BASEPATH',dirname(__DIR__).'/system/');
define('APPPATH',dirname(__DIR__).'/application/');
require_once APPPATH.'helpers/cover_helper.php';

function lvFetchArt(string $url): string
{
    $url=str_replace(' ','%20',preg_replace('~^http://~i','https://',trim($url)));
    for ($hop=0;$hop<4;$hop++) {
        // Revalidate each archive redirect. No userinfo, ports or other protocols.
        if (!preg_match('~^https://(?:[a-z0-9-]+\.)*archive\.org/[^\s\\\\#]+$~iD',$url)) return '';
        $body='';
        $c=curl_init($url);
        if (PHP_OS_FAMILY==='Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($c,CURLOPT_SSL_OPTIONS,CURLSSLOPT_NATIVE_CA);
        }
        curl_setopt_array($c,[
            CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>12,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_USERAGENT=>'LibriVoxPreviewCoverBuilder/1.0',
            CURLOPT_WRITEFUNCTION=>static function($c,$part) use (&$body) {
                if (strlen($body)+strlen($part)>4194304) return 0;
                $body.=$part;
                return strlen($part);
            }
        ]);
        if (!curl_exec($c)) { fwrite(STDERR,'Cover transfer failed, cURL code '.curl_errno($c).PHP_EOL); return ''; }
        $code=curl_getinfo($c,CURLINFO_HTTP_CODE);
        if ($code===200) return $body;
        if (!in_array($code,[301,302,303,307,308],true)) return '';
        $url=(string)curl_getinfo($c,CURLINFO_REDIRECT_URL);
    }
    return '';
}

function lvBuildArt(string $bytes,string $dir): bool
{
    $info=@getimagesizefromstring($bytes);
    if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)) return false;
    [$w,$h]=$info;
    if (!$w || !$h || $w*$h>8000000 || $w>5000 || $h>5000) return false;
    $src=@imagecreatefromstring($bytes);
    if (!$src) return false;
    if (!is_dir($dir) && !@mkdir($dir,0755,true)) return false;
    $max=min($w,600,max(1,(int)floor(900*$w/$h)));
    $sizes=array_unique(array_map(static fn($s)=>min($s,$max),[96,160,320,600]));
    foreach ($sizes as $width) {
        $height=max(1,(int)round($width*$h/$w));
        $dst=imagecreatetruecolor($width,$height);
        imagealphablending($dst,false);
        imagesavealpha($dst,true);
        imagecopyresampled($dst,$src,0,0,0,0,$width,$height,$w,$h);
        $path="$dir/$width.webp";
        if (!imagewebp($dst,$path.'.tmp',80) || !@filesize($path.'.tmp') ||
            !@getimagesize($path.'.tmp') || !rename($path.'.tmp',$path)) return false;
    }
    // Publish only after every size is ready.
    return file_put_contents("$dir/sizes.tmp",json_encode(array_values($sizes)))!==false &&
        rename("$dir/sizes.tmp","$dir/sizes.json");
}

function lvCoverJob(int $limit,bool $retry=false): void
{
    foreach (['curl_init','imagewebp','imagecreatefromstring','mysqli_init'] as $fn) {
        if (!function_exists($fn)) throw new RuntimeException("Missing PHP function $fn");
    }
    $base=dirname(__DIR__).'/public_html/studio/covers';
    if (!is_dir($base) && !@mkdir($base,0755,true)) throw new RuntimeException('Cannot create cover cache');
    $lock=fopen($base.'/build.lock','c');
    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Cover cache busy or not writable');
    require APPPATH.'config/database.php';
    $cfg=$db['default'];
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $sql=new mysqli($cfg['hostname'],$cfg['username'],$cfg['password'],$cfg['database'],(int)($cfg['port']??3306));
    $sql->set_charset('utf8mb4');
    $rows=$sql->query("SELECT id,coverart_jpg,coverart_thumbnail FROM projects WHERE status='complete'
        AND (coverart_jpg <> '' OR coverart_thumbnail <> '') ORDER BY date_catalog DESC,id DESC",MYSQLI_USE_RESULT);
    $done=$failed=$used=0;
    $cap=max(1,(int)(getenv('LV_COVER_CACHE_MB')?:2048))*1048576;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS)) as $f) $used+=$f->getSize();
    foreach ($rows as $row) {
        if ($done+$failed >= $limit) break;
        if ($used >= $cap || disk_free_space($base)<67108864) { echo "Cover storage limit reached\n"; break; }
        $dir=$base.'/'.lvCoverKey($row);
        if (is_file("$dir/sizes.json") || (!$retry && is_file("$dir/retry") && filemtime("$dir/retry")>time()-86400)) continue;
        $ok=false;
        foreach (array_unique(array_filter([$row['coverart_jpg'],$row['coverart_thumbnail']])) as $url) {
            $data=lvFetchArt($url);
            if ($data!=='' && lvBuildArt($data,$dir)) { $ok=true; break; }
        }
        if ($ok) {
            $done++;
            foreach (glob("$dir/*.webp") as $file) $used+=filesize($file);
        } else {
            if (!is_dir($dir)) @mkdir($dir,0755,true);
            touch("$dir/retry");
            $failed++;
            echo 'Skipped book '.(int)$row['id']."\n";
        }
        usleep(300000);
    }
    echo "Generated $done, failed $failed\n";
    if ($failed) exit(1);
}

if (realpath($_SERVER['SCRIPT_FILENAME'])===__FILE__) {
    try { lvCoverJob(max(1,min(100,(int)($argv[1]??10))),in_array('--retry',$argv,true)); }
    catch (Throwable $e) {
        fwrite(STDERR,($e instanceof mysqli_sql_exception?'Check catalog database settings':$e->getMessage())."\n");
        exit(1);
    }
}
