<?php
defined('BASEPATH') OR exit;
$zipLink=$media(str_replace(' ','%20',(string)($item['zip_url']??'')));
$descriptionText=preg_replace('~<br\s*/?>|</(?:p|div|li)>~i',"\n",(string)($item['description']??''));
$summary=trim(html_entity_decode(strip_tags($descriptionText),ENT_QUOTES|ENT_HTML5,'UTF-8'));
$summary=preg_split('/\R\s*cast(?:\s+list)?\s*:(?:\s|$)/iu',$summary,2)[0];
$summary=preg_replace('/\s+/u',' ',$summary);
if(preg_match('/^(.{1,330})\s.+/us',$summary,$cut) && strlen($summary)>strlen($cut[1])+3)$summary=$cut[1].'…';
?>
<div class="book-tools">
<?php if($zipLink): ?><a class="zip" href="<?= $e($zipLink) ?>" aria-label="Download <?= $e($title($item)) ?> as ZIP" title="Download ZIP <?= $e($item['zip_size']) ?>" download><?= $icon('download') ?><span>Download</span></a><?php endif ?>
<details class="peek"><summary aria-label="About <?= $e($title($item)) ?>">Info</summary>
<div class="bubble" tabindex="0" role="region" aria-label="Book information"><strong><?= $e($title($item)) ?></strong><small><?= $e($item['authors']?:'Various') ?> · <?= $e($item['language']) ?> · <?= $e($item['totaltime']) ?></small><?= $e($summary) ?><small><?= $e($item['genres']) ?></small></div></details>
</div>
