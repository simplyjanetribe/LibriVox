<?php defined('BASEPATH') OR exit; ?>
<section class="lv-information">
<article class="primary-content">
<a href="?info=pages">LibriVox / Community</a>
<h1><?= $e($infoTitle) ?></h1>
<div class="post-content"><?= $markup ?></div>
<?php if($infoSlug==='pages' && $directory): ?>
<div class="lv-links"><?php foreach($directory as $slug=>$entry): if($slug==='pages')continue; ?>
<a href="?info=<?= $e($slug) ?>"><?= $e($entry[0]) ?> →</a>
<?php endforeach ?></div>
<?php else: ?>
<p class="lv-source"><a href="https://librivox.org/<?= $infoSlug==='samples'?'':'pages/' ?><?= $infoSlug==='pages'?'':$e($infoSlug).'/' ?>" target="_blank" rel="noopener">Open the original page at LibriVox ↗</a></p>
<?php endif ?>
</article>
<aside class="secondary-content"><h2>Explore LibriVox</h2>
<?php foreach(['about-librivox','volunteer-for-librivox','about-recording','about-listening-to-librivox','help','faq','thank-a-reader','donate-to-librivox','contact-librivox'] as $slug): if(!isset($directory[$slug]))continue; ?>
<a <?= $infoSlug===$slug?'aria-current="page"':'' ?> href="?info=<?= $slug ?>"><?= $e($directory[$slug][0]) ?></a>
<?php endforeach ?><a href="?info=pages">All pages →</a></aside></section>
