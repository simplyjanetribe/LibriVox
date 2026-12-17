<?php
defined('BASEPATH') OR exit;
require_once APPPATH.'helpers/cover_helper.php';
$e = static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title = static fn($b)=>trim($b['title_prefix'].' '.$b['title']);
$media = static function($s){
    $s=preg_replace('~^http://~i','https://',trim((string)$s));
    return preg_match('~^https://(?:[a-z0-9-]+\.)*archive\.org/[^\s]+$~iD',$s)?$s:'';
};
$asset='/LibriVox/public_html/studio/';
$cover=static function($b)use($media,$asset){
    return in_array((int)$b['id'],[56,133,200,253,271,314,332,449],true)?$asset.$b['id'].'.svg':($media($b['coverart_thumbnail']??'')?:$media($b['coverart_jpg']??'')?:$asset.'book.svg');
};
$icon=static fn($i)=>'<svg aria-hidden="true" class="icon"><use href="#'.$i.'"/></svg>';
$pager=static fn($p)=>'?'.$e(http_build_query(['status'=>$inProgress?'progress':null,'entry'=>$entry,'q'=>$q,'browse'=>$browse,'page'=>$p,'shelf'=>$shelf,'reader'=>$reader]));
if(isset($_GET['suggest'])){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_map(static fn($b)=>[(int)$b['id'],$title($b),$b['authors'],$cover($b),lvCoverSet($b)],array_slice($books,0,6)),JSON_INVALID_UTF8_SUBSTITUTE);
    return;
}
if(isset($_GET['playlist']) && $id){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_map(static fn($t)=>[
        'number'=>(int)$t['section_number'],'name'=>$t['section_number'].'. '.$t['title'],
        'url'=>$media($t['mp3_128_url'])?:$media($t['mp3_64_url'])
    ],$tracks),JSON_INVALID_UTF8_SUBSTITUTE);
    return;
}
$choices=['title'=>'Title','author'=>'Author','reader'=>'Narrator','genre'=>'Genre','language'=>'Language'];
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#153f46">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="LibriVox">
<link rel="apple-touch-icon" href="/LibriVox/app-icons/apple-touch.png">
<?php if($home): ?><link rel="preload" as="image" href="<?= $asset ?>london.svg"><?php endif ?>
<script>try{let m=localStorage.getItem('lv-color-mode');document.documentElement.dataset.mode=m==='night'||(m!=='day'&&matchMedia('(prefers-color-scheme: dark)').matches)?'night':'day'}catch{}</script>
<link rel="stylesheet" href="/LibriVox/public_html/studio/catalog-min.css?v=23">
<script defer src="/LibriVox/public_html/studio/catalog-min.js?v=23"></script>
<link rel="manifest" href="/LibriVox/manifest.webmanifest">

<?php require __DIR__.'/social-meta.php'; ?>
<link rel="icon" href="<?= $asset ?>logo.svg">

</head>
<body>
<svg class="symbols" xmlns="http://www.w3.org/2000/svg"><defs>
<symbol id="search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/></symbol>
<symbol id="arrow" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></symbol>
<symbol id="down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
<symbol id="play" viewBox="0 0 24 24"><path fill="currentColor" d="M7 4v16l13-8z"/></symbol>
<symbol id="clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/></symbol>
<symbol id="headset" viewBox="0 0 24 24"><path d="M3 15v-3a9 9 0 1 1 18 0v3M3 13h4v8H5q-2 0-2-2zM21 13h-4v8h2q2 0 2-2z"/></symbol>
<symbol id="download" viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M4 15v5h16v-5"/></symbol>
<symbol id="pause" viewBox="0 0 24 24"><path d="M8 5v14m8-14v14" stroke-width="4"/></symbol>
<symbol id="next" viewBox="0 0 24 24"><path fill="currentColor" d="M5 5v14l11-7z"/><path d="M19 5v14"/></symbol>
<symbol id="mic" viewBox="0 0 24 24"><rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v4m-4 0h8"/></symbol>
</defs></svg>
<header>
<div class="lv-community"><div class="wrap" role="navigation" aria-label="LibriVox external links">
<a href="https://forum.librivox.org/" target="_blank" rel="noopener noreferrer" aria-label="Forum (opens in a new tab)"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-6 4V6a2 2 0 0 1 2-2Z M8 9h8m-8 4h5"/></svg>Forum</a>
<a href="https://twitter.com/librivox" target="_blank" rel="noopener noreferrer" aria-label="Twitter (opens in a new tab)">Twitter</a>
<a href="https://librivox.org/pages/librivox-feeds/" target="_blank" rel="noopener noreferrer" aria-label="RSS feeds (opens in a new tab)"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="19" r="1.3" fill="currentColor"/><path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/></svg>RSS</a>
</div></div>
<div class="wrap top"><a class="logo" href="/LibriVox/"><img src="<?= $asset ?>logo.svg" width="44" height="44" alt="">Libri<span>Vox</span></a>
<nav aria-label="Main"><a class="<?= $home?'active':'' ?>" href="/LibriVox/">Discover</a>
<details><summary <?= $browse?'aria-current="page"':'' ?>>Browse <?= $icon('down') ?></summary><div class="drop"><?php foreach($choices as $key=>$label): ?><a href="?browse=<?= $key ?>"><?= $label ?></a><?php endforeach ?></div></details>
<a <?= $shelf?'aria-current="page"':'' ?> href="?shelf=recent">New releases</a><a <?= $infoSlug?'aria-current="page"':'' ?> href="?info=pages">Community</a><a href="?blog=all" <?= $blog?'aria-current="page"':'' ?>>Blog</a></nav>
<div class="app-tools"><button id="colorMode" type="button" hidden><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path class="moon" d="M21 13A9 9 0 0 1 11 3a9 9 0 1 0 10 10Z"/><g class="sun"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1 1m12 12 1 1M5 19l1-1M18 6l1-1"/></g></svg><span>Night</span></button><details class="app-menu"><summary>App <?= $icon('down') ?></summary><div class="drop"><a href="/LibriVox/shelf.html">My shelf &amp; downloads</a><button id="installApp" class="install" hidden><?= $icon('download') ?> Install</button></div></details></div></div></header>
<main class="wrap">
<form id="finder" role="search" action="/LibriVox/" autocomplete="off">
<?= $icon('search') ?><input name="q" type="search" id="query" aria-label="Search audiobooks" maxlength="120" value="<?= $e($q) ?>" placeholder="Search books, authors, narrators and more…" aria-controls="suggestions" aria-expanded="false" role="combobox" aria-autocomplete="list">
<select name="browse" aria-label="Search in"><option value="">All fields</option><?php foreach($choices as $key=>$label): ?><option value="<?= $key ?>" <?= $key===$browse?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select>
<button type="submit" aria-label="Search" class="primary"><?= $icon('search') ?><span>Search</span></button>
<div id="suggestions" role="listbox" aria-label="Matching books" hidden></div>
</form>
<?php if($message): ?><p role="alert"><?= $e($message) ?></p><?php endif ?>
<?php if($home): ?>
<section class="welcome">
<h1>Free public domain audiobooks</h1>
<p><strong>Read by volunteers from around the world.</strong></p>
</section>
<div class="paths">
<section><h3><?= $icon('mic') ?> Read</h3>
<p>LibriVox audiobooks are read by volunteers from all over the world. Perhaps you would like to join us?</p>
<a class="primary" href="?info=volunteer-for-librivox">Volunteer <?= $icon('arrow') ?></a></section>
<section><h3><?= $icon('headset') ?> Listen</h3>
<p>LibriVox audiobooks are free for everyone. Listen online or download recordings to enjoy on your computer, phone, tablet or other compatible device.</p>
<a class="primary" href="?browse=title">Catalog <?= $icon('arrow') ?></a></section>
</div>
<?php if($featured): ?><div class="spot"><a href="?book=314"><picture><?= lvCoverSource($featured,'48px') ?><img data-cover decoding="async" fetchpriority="high" src="<?= $e($cover($featured)) ?>" alt=""></picture><span><small>Featured audiobook</small><strong><?= $e($title($featured)) ?></strong></span></a>
<?php $item=$featured;require __DIR__.'/book-tools.php'; ?>
<button class="primary" data-book="314" data-name="<?= $e($title($featured)) ?>"><?= $icon('play') ?> Listen now</button></div><?php endif ?>
<?php endif ?>

<?php if($blog!==''): require __DIR__.'/blog.php'; elseif($infoSlug==='api-info'): require __DIR__.'/api-info.php'; elseif($infoSlug!==''): require __DIR__.'/site-page.php'; elseif($id && $books): $b=$books[0]; ?>
<article class="detail" data-current-book="<?= (int)$id ?>"><picture><?= lvCoverSource($b,'(max-width:720px) 135px, 184px') ?><img width="300" height="300" fetchpriority="high" src="<?= $e($cover($b)) ?>" data-cover alt=""></picture>
<div><div class="eyebrow"><?= $e($b['language']) ?> · <?= $e($b['totaltime']) ?></div><h1><?= $e($title($b)) ?></h1>
<p class="by"><?php foreach(explode(', ',$b['authors']?:'Various') as $author): ?><a href="?browse=author&amp;q=<?= rawurlencode($author) ?>"><?= $e($author) ?></a> <?php endforeach ?></p>
<?php require __DIR__.'/book-description.php'; ?>
<?php foreach(explode(', ',$b['genres']??'') as $genre): if($genre): ?><a class="tag" href="?browse=genre&amp;q=<?= rawurlencode($genre) ?>"><?= $e($genre) ?></a><?php endif; endforeach ?>
<button id="saveBook" class="tag" aria-pressed="false">+ Save book</button>
</div></article>
<?php require __DIR__.'/recording.php'; ?>
<?php elseif(!$id): ?>
<?php if($profile): require __DIR__.'/narrator.php'; endif ?>
<div class="heading"><h2><?= $listing?$e(['genre'=>'Genres','language'=>'Languages','author'=>'Authors','reader'=>'Narrators'][$browse]):($entryName?$e($entryName):($reader?'Narrated books':($home?'Timeless classics':($shelf?'New releases':($q!==''?'Results for “'.$e($q).'”':'Browse audiobooks'))))) ?></h2>
<?php if($home): ?><a href="?browse=title">Explore all <?= $icon('arrow') ?></a><?php endif ?></div>
<?php if(!$home && !$reader): ?><nav class="filters"><?php foreach([''=>'All fields']+$choices as $key=>$label): ?><a class="tag <?= $browse===$key?'selected':'' ?>" href="?browse=<?= $key ?>&amp;q=<?= rawurlencode($q) ?>"><?= $label ?></a><?php endforeach ?></nav><?php endif ?>
<?php if ($browse==='reader'): ?><p class="note">This test catalog uses anonymous narrator names, such as <a href="?browse=reader&amp;q=LibriVoxer+492">LibriVoxer 492</a>.</p><?php endif ?>
<?php if($browse==='genre' && ($listing || isset($genreMap[$entry]))): ?>
<?php require __DIR__.'/genres.php'; ?>
<?php elseif($listing): ?>
<div class="name-index"><?php foreach($names as $item): ?>
<a href="<?= $browse==='reader'?'?reader=':'?browse='.$e($browse).'&amp;entry=' ?><?= (int)$item['id'] ?>"><strong><?= $e($item['label']) ?></strong><span><?= number_format($item['total']).($item['total']==1?' book':' books') ?> ›</span></a>
<?php endforeach ?></div>
<?php endif ?>
<?php if(!$inProgress): ?><div class="grid">
<?php foreach($books as $b): ?>
<article class="card"><a href="?book=<?= (int)$b['id'] ?>"><div class="art"><picture><?= lvCoverSource($b,'(max-width:650px) 44vw, (max-width:1000px) 22vw, 200px') ?><img data-cover decoding="async" loading="<?= !$home && $b === $books[0] ? 'eager' : 'lazy' ?>" src="<?= $e($cover($b)) ?>" alt=""></picture></div><h3><?= $e($title($b)) ?></h3><p><?= $e($b['authors']?:'Various') ?></p><?php if ($browse==='reader' && !$q): ?><p><?= $e($b['narrator']) ?></p><?php endif ?><small><?= $icon('clock') ?> <?= $e($b['totaltime']) ?> · <?= $e($b['language']) ?></small></a>
<?php $item=$b;require __DIR__.'/book-tools.php'; ?>
<button class="quick" data-book="<?= (int)$b['id'] ?>" data-name="<?= $e($title($b)) ?>" aria-label="Listen to <?= $e($title($b)) ?>"><?= $icon('play') ?></button></article>
<?php endforeach ?></div>
<?php endif ?>
<?php if(!$home && ($more || $page>1)): ?><nav class="pages"><?php if($page>1): ?><a href="<?= $pager($page-1) ?>">← Previous</a><?php endif ?> Page <?= $page ?> <?php if($more): ?><a href="<?= $pager($page+1) ?>">Next →</a><?php endif ?></nav><?php endif ?>
<?php endif ?>
<?php if($home) require __DIR__.'/home-news.php'; ?>

<dialog id="installHelp"><form method="dialog"><h2>Install LibriVox</h2><p>On iPhone or iPad, open this page in Safari, tap Share and select Add to Home Screen. Turn on Open as Web App if offered.</p><p>In Chrome or Edge, open the browser menu and choose Install app or Add to Home screen when available.</p><p>After installation, open a book and download individual chapters to listen offline.</p><button class="primary">Close</button></form></dialog>
<?php if($home && $stats): ?>
<section class="lv-stats"><h2>LibriVox Statistics</h2>
<dl><?php foreach(['works'=>'Cataloged works','previous_month'=>'Works cataloged last month','nonenglish'=>'Non-English works','languages'=>'Number of languages','readers'=>'Number of readers'] as $field=>$label): ?>
<div><dt><?= $label ?></dt><dd><?= isset($stats[$field])?number_format($stats[$field]):'—' ?></dd></div>
<?php endforeach ?></dl><small>From the imported test catalog. Last month refers to the previous catalog month in this snapshot.</small></section>
<?php endif ?>
<footer class="lv-footer" id="footer">
<div class="lv-license"><a href="/LibriVox/?info=public-domain"><img src="/LibriVox/app-icons/public-domain-license.gif" width="88" height="31" alt="Public domain"></a>
<div><strong>LibriVox</strong> · Acoustical liberation of books in the public domain.
<p>In the European Union or Switzerland? <a href="/LibriVox/?info=translation-german-pages">Read the regional notice</a>.</p></div></div>
<div class="lv-links-bottom"><a href="/LibriVox/">Home</a><a href="/LibriVox/?info=about-librivox">About</a><a href="/LibriVox/?info=contact-librivox">Contact</a><a href="/LibriVox/?info=help">Help</a><a href="/LibriVox/?info=api-info">API documentation</a><span>Independent test catalog</span></div>
</footer>
</main><?php require __DIR__.'/deck.php'; ?></body></html>
