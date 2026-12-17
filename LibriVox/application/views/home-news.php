<?php defined('BASEPATH') OR exit; ?>
<div class="fresh">
<section><div class="heading"><h2>Latest Audiobook Releases</h2><a href="?shelf=recent">View all <?= $icon('arrow') ?></a></div>
<?php foreach($releases as $release): ?>
<article class="release"><a href="?book=<?= (int)$release['id'] ?>"><picture><?= lvCoverSource($release,'62px') ?><img data-cover decoding="async" loading="lazy" width="62" height="62" alt="" src="<?= $e($cover($release)) ?>"></picture><div><strong><?= $e($title($release)) ?></strong><small><?= $e($release['authors']?:'Various') ?> · <?= $e($release['language']) ?></small></div></a>
<?php $item=$release;require __DIR__.'/book-tools.php'; ?>
<button data-book="<?= (int)$release['id'] ?>" data-name="<?= $e($title($release)) ?>" aria-label="Play <?= $e($title($release)) ?>"><?= $icon('play') ?></button></article>
<?php endforeach ?>
</section>
<section class="news"><div class="heading"><h2>Latest News</h2><a href="?blog=all">more news »</a></div>
<?php foreach (array_slice($news,0,4) as [$headline,$date,$url,$excerpt]):
    $month = 'https://librivox.org/'.str_replace('-', '/', substr($date,0,7)).'/';
?>
<article class="post">
<h3><a href="?blog=<?= rawurlencode(basename($url)) ?>"><?= $e($headline) ?></a></h3>
<p class="posted"><strong>Posted on <a href="<?= $e($month) ?>" target="_blank" rel="noopener"><time datetime="<?= $e($date) ?>"><?= $e(date('F j, Y',strtotime($date))) ?></time></a></strong></p>
<p class="excerpt"><?= $e($excerpt) ?></p>
</article>
<?php endforeach ?></section></div>
