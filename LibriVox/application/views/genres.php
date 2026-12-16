<?php
defined('BASEPATH') OR exit;
$genreUrl=static fn($key,$active=false)=>'?browse=genre&amp;entry='.(int)$key.($active?'&amp;status=progress':'');
$bookCount=static fn($n)=>number_format($n).((int)$n===1?' book':' books');
if (!$listing):
    $selected=$genreMap[$entry];
?>
<nav class="genre-tabs" aria-label="Genre results">
<a href="?browse=genre">← All genres</a>
<a class="tag <?= !$inProgress?'selected':'' ?>" href="<?= $genreUrl($entry) ?>">Completed · <?= $bookCount($selected['total']) ?></a>
<a class="tag <?= $inProgress?'selected':'' ?>" href="<?= $genreUrl($entry,true) ?>">In progress · <?= $bookCount($selected['ongoing']) ?></a>
</nav>
<?php if ($inProgress): ?>
<div class="g-projects">
<?php foreach ($books as $project): ?>
<article><small><?= $e(ucfirst(str_replace('_',' ',$project['status']))) ?> · <?= $e($project['language']) ?></small>
<h3><?= $e($title($project)) ?></h3><p><?= $e($project['authors']?:'Various') ?></p></article>
<?php endforeach ?>
</div>
<?php endif; return; endif;

$genreLine=static function($key,$count)use($genreMap,$genreUrl,$bookCount,$e,$icon){
    $row=$genreMap[$key];
    $label=ltrim($row['name'],'*');
    $symbol='g-book';
    if(preg_match('/child|fantas|myth|magic|fairy/i',$label))$symbol='g-star';
    elseif(preg_match('/nature|animal|science|garden/i',$label))$symbol='g-leaf';
    elseif(preg_match('/adventure|travel|nautical|western/i',$label))$symbol='g-compass';
    elseif(preg_match('/mystery|crime|suspense/i',$label))$symbol='search';
    elseif(preg_match('/poetry|literary|letters|stories/i',$label))$symbol='g-pen';
    elseif(preg_match('/romance|family/i',$label))$symbol='g-heart';
    elseif(preg_match('/play|drama|music/i',$label))$symbol='mic';
?>
<span class="g-label">
<?= $icon($symbol) ?>
<a class="g-title" href="<?= $genreUrl($key) ?>"><?= $e($label) ?></a>
<?php if($count): ?><span class="g-toggle"><?= $count ?> <?= $count===1?'subgenre':'subgenres' ?> <?= $icon('down') ?></span><?php endif ?>
</span>
<span class="g-counts">
<a href="<?= $genreUrl($key) ?>" aria-label="<?= $e($row['path']) ?> completed, <?= $bookCount($row['total']) ?>"><span>Completed </span><?= number_format($row['total']) ?></a>
<a href="<?= $genreUrl($key,true) ?>" aria-label="<?= $e($row['path']) ?> in progress, <?= $bookCount($row['ongoing']) ?>"><span>In progress </span><?= number_format($row['ongoing']) ?></a>
</span>
<?php };
// Sort each sibling list by the displayed label, ignoring legacy markers like *Non-fiction.
$labelFor=static fn($key)=>trim(ltrim($genreMap[$key]['name'],'*'));
foreach ($branches as $parent=>$keys) {
    usort($keys,static fn($a,$b)=>strnatcasecmp($labelFor($a),$labelFor($b)) ?: ($a <=> $b));
    $branches[$parent]=$keys;
}
$renderGenre=static function($key,$depth=0)use(&$renderGenre,$genreLine,$branches,$q){
    $children=$branches[$key]??[];
    $class=$depth===0?'g-parent':($depth===1?'g-child':'g-child g-deep');
    if ($children): ?>
<details <?= $q!==''?'open':'' ?>>
<summary class="g-line <?= $class ?>"><?php $genreLine($key,count($children)); ?></summary>
<?php foreach ($children as $child) $renderGenre($child,$depth+1); ?>
</details>
<?php else: ?>
<div class="g-line <?= $class ?>"><?php $genreLine($key,0); ?></div>
<?php endif;
};
?>
<svg class="symbols" aria-hidden="true"><defs>
<symbol id="g-book" viewBox="0 0 24 24"><path d="M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14"/></symbol>
<symbol id="g-star" viewBox="0 0 24 24"><path d="m12 2 3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/></symbol>
<symbol id="g-leaf" viewBox="0 0 24 24"><path d="M5 18C-2 3 14 8 21 2c0 14-5 22-16 16Zm-3 4 13-12"/></symbol>
<symbol id="g-compass" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m17 7-3 7-7 3 3-7z"/></symbol>
<symbol id="g-heart" viewBox="0 0 24 24"><path d="M12 21 4 13C-2 6 6 1 12 7c6-6 14-1 8 6z"/></symbol>
<symbol id="g-pen" viewBox="0 0 24 24"><path d="m3 21 1-5L17 3l4 4-13 13zM14 6l4 4"/></symbol>
</defs></svg>
<?php if(!empty($branches[0])): ?>
<section class="genres" aria-label="Browse genres">
<div class="g-header"><p>Counts include books tagged directly with each genre.</p><button type="button" id="expandGenres" hidden>Expand all</button></div>
<div class="g-grid"><?php foreach($branches[0] as $key) $renderGenre($key); ?></div>
</section>
<?php endif ?>
