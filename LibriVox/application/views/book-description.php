<?php
defined('BASEPATH') OR exit;
// Catalog descriptions mix plain text, manual line breaks and linked reader credits.
// Render plain text and rebuild only recognized local reader links.
$plainText=static fn($value)=>trim(html_entity_decode(strip_tags($value),ENT_QUOTES|ENT_HTML5,'UTF-8'));
$lines=preg_split('~<br\s*/?>|</(?:p|div|li)>|\R~i',(string)$b['description']);
$story=$castRows=$credits=[];
$castMode=false;
$attribution='';
foreach ($lines as $line) {
    $text=$plainText($line);
    if ($text==='') continue;
    if (preg_match('/^cast(?:\s+list)?\s*:?\s*$/iu',$text)) {
        $castMode=true;
        continue;
    }
    if (!$castMode) {
        if ($attribution==='' && preg_match('/^(.*?)(?:^|\s+[-–—]\s*|^[-–—]\s*)summary by\s+(.+)$/iu',$text,$parts)) {
            $text=trim($parts[1]);
            $attribution=trim($parts[2]);
        }
        if ($text!=='') $story[]=$text;
        continue;
    }
    $pair=array_map('trim',explode(':',$text,2));
    $role=$pair[0];
    $performer=$pair[1]??'';
    $readerId=0;
    if ($performer!=='' && preg_match('~<a\b[^>]*\bhref\s*=\s*["\'](?:https?://(?:www\.)?librivox\.org)?/reader/([1-9][0-9]*)/?["\'][^>]*>(.*?)</a>~i',$line,$link)
        && $plainText($link[2])===$performer) {
        $readerId=(int)$link[1];
    }
    $record=[$role,$performer,$readerId];
    if (preg_match('/^(?:editing|edited by|audio editing|stage directions|proof listening|book coordinator|meta coordinator)$/i',$role)) $credits[]=$record;
    else $castRows[]=$record;
}
?>
<div class="book-description">
<?php foreach($story as $paragraph): ?><p><?= $e($paragraph) ?></p><?php endforeach ?>
<?php if($attribution!==''): ?><p class="summary-credit">Summary by <?= $e($attribution) ?></p><?php endif ?>
<?php if($castRows || $credits): ?>
<details class="book-cast">
<summary><?= $icon('mic') ?> Cast and credits <?= $icon('down') ?></summary>
<?php foreach(['Cast'=>$castRows,'Production credits'=>$credits] as $heading=>$rows): if(!$rows)continue; ?>
<h3><?= $heading ?></h3>
<dl>
<?php foreach($rows as [$role,$person,$readerId]): ?>
<div><dt><?= $e($role) ?></dt><dd><?php if ($readerId): ?><a href="?reader=<?= $readerId ?>"><?= $e($person) ?></a><?php else: ?><?= $e($person) ?><?php endif ?></dd></div>
<?php endforeach ?>
</dl>
<?php endforeach ?>
</details>
<?php elseif ($castMode): ?><p>Cast list</p><?php endif ?>
</div>
