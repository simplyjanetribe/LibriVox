<?php
if (PHP_SAPI!=='cli') exit;
require dirname(__DIR__).'/LibriVox/tools/build-covers.php';
$dir=sys_get_temp_dir().'/lv-test-'.bin2hex(random_bytes(12));
if (!mkdir($dir,0700)) throw new RuntimeException('Cannot create test folder');
try {
    if (lvBuildArt('invalid',$dir)) throw new RuntimeException('Invalid image accepted');
    $im=imagecreatetruecolor(240,180);
    ob_start();
    imagepng($im);
    if (!lvBuildArt(ob_get_clean(),$dir)) throw new RuntimeException('Conversion failed');
    $sizes=json_decode(file_get_contents($dir.'/sizes.json'),true);
    if ($sizes!==[96,160,240]) throw new RuntimeException('Unexpected upscaling');
    foreach ($sizes as $w) {
        [$width,$height,$format]=getimagesize("$dir/$w.webp");
        if ($format!==IMAGETYPE_WEBP || $width!==$w || $height*4!==$width*3) throw new RuntimeException('Incorrect output');
    }
    echo "WebP sizes and aspect ratio passed\n";
} finally {
    foreach (glob($dir.'/*') as $file) unlink($file);
    rmdir($dir);
}
