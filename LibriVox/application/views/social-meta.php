<?php
defined('BASEPATH') OR exit;
// Use the configured public origin. Never include login, profile or challenge tokens.
$base=rtrim((string)get_instance()->config->item('base_url'),'/').'/';
$metaTitle='LibriVox · Free public domain audiobooks';
$description='Listen to free public domain audiobooks read by volunteers from around the world. Browse authors, narrators, genres and languages.';
$kind='website';
$params=[];
$coverUrl='';
if ($id && $books) {
    $work=$books[0];
    $metaTitle=$title($work).' · LibriVox';
    $kind='book';
    $params=['book'=>$id];
    $text=html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i',"\n",(string)$work['description'])),ENT_QUOTES|ENT_HTML5,'UTF-8');
    $synopsis=preg_split('/\R\s*cast(?:\s+list)?\s*:/iu',$text,2)[0];
    $description=($work['authors']?:'Various').' · '.$work['language'].' · '.$work['totaltime'].' · '.$synopsis;
    $coverUrl=$media(str_replace(' ','%20',(string)$work['coverart_jpg']))?:$media($work['coverart_thumbnail']);
} elseif ($profile) {
    $params=['reader'=>$reader];
    $kind='profile';
    $metaTitle=$profile['display_name'].' · LibriVox';
    $description=$profile['intro']??('Explore recordings and credits for '.$profile['display_name'].'.');
} elseif ($blog!=='') {
    $params=['blog'=>$blog];
    $metaTitle=$infoTitle.' · LibriVox';
    $description=$article[3]??'News and updates from the LibriVox volunteer community.';
    if ($article) $kind='article';
} elseif ($infoSlug!=='') {
    $params=['info'=>$infoSlug];
    $metaTitle=$infoTitle.' · LibriVox';
    $description=$markup?html_entity_decode(strip_tags(str_replace('</p>',' ',$markup)),ENT_QUOTES|ENT_HTML5,'UTF-8'):'Explore '.$infoTitle.' at LibriVox.';
} elseif (!$home) {
    $label=$shelf?'New releases':($entryName?:($choices[$browse]??'Search audiobooks'));
    $metaTitle=$label.' · LibriVox';
    $params=array_filter(['shelf'=>$shelf,'browse'=>$browse,'entry'=>$entry,'status'=>$inProgress?'progress':'','q'=>$q,'page'=>$page>1?$page:0],static fn($v)=>$v!=='' && $v!==0);
    if (!$params) $params=['q'=>''];
}
$description=trim(preg_replace('/\s+/u',' ',$description));
if (preg_match('/^(.{1,195})\s.+/us',$description,$excerpt) && preg_match('/^.{201}/us',$description)) $description=$excerpt[1].'…';
$url=$base.($params?'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986):'');
$imageUrl=$coverUrl?:$base.'app-icons/share.png';
$alt=$coverUrl?'Cover of '.$title($books[0]):'LibriVox · Free public domain audiobooks';
?>
<title><?= $e($metaTitle) ?></title>
<meta name="description" content="<?= $e($description) ?>">
<meta property="og:site_name" content="LibriVox">
<meta property="og:type" content="<?= $kind ?>">
<meta property="og:title" content="<?= $e($metaTitle) ?>">
<meta property="og:description" content="<?= $e($description) ?>">
<meta property="og:url" content="<?= $e($url) ?>">
<meta property="og:image" content="<?= $e($imageUrl) ?>">
<meta property="og:image:alt" content="<?= $e($alt) ?>">
<?php if (!$coverUrl): ?>
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<?php endif ?>
<meta name="twitter:card" content="<?= $coverUrl?'summary':'summary_large_image' ?>">
<meta name="twitter:title" content="<?= $e($metaTitle) ?>">
<meta name="twitter:description" content="<?= $e($description) ?>">
<meta name="twitter:image" content="<?= $e($imageUrl) ?>">
<meta name="twitter:image:alt" content="<?= $e($alt) ?>">
