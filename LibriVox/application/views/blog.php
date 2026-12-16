<?php defined('BASEPATH') OR exit; ?>
<section class="lv-information blog">
<article class="primary-content">
<?php if ($article): ?>
<a href="?blog=all">← All recent posts</a>
<h1><?= $e($infoTitle) ?></h1>
<p class="posted">Posted on <?= $e(date('F j, Y',strtotime($article[1]))) ?></p>
<div class="post-content"><?= $markup?:$e($article[3]) ?></div>
<p class="lv-source"><a href="<?= $e($article[2]) ?>" target="_blank" rel="noopener">Original post and media at LibriVox ↗</a></p>
<?php else: ?>
<h1>LibriVox Blog</h1>
<?php foreach($news as [$headline,$date,$url,$excerpt]): ?>
<article class="post">
<h2><a href="?blog=<?= rawurlencode(basename($url)) ?>"><?= $e($headline) ?></a></h2>
<p class="posted">Posted on <time datetime="<?= $e($date) ?>"><?= $e(date('F j, Y',strtotime($date))) ?></time></p>
<p class="excerpt"><?= $e($excerpt) ?></p>
</article>
<?php endforeach; endif ?>
</article>
<aside class="secondary-content">
<h2>Recent posts</h2>
<a href="?info=api-info">API documentation →</a>
<?php foreach ($news as $post): ?>
<a href="?blog=<?= rawurlencode(basename($post[2])) ?>"><?= $e($post[0]) ?></a>
<?php endforeach ?>
<a href="https://librivox.org/category/blog/" target="_blank" rel="noopener">Full archive at LibriVox ↗</a>
</aside></section>
