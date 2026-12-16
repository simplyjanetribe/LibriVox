<?php
defined('BASEPATH') OR exit;
$link = static function($value){
    $url=str_replace(' ','%20',trim((string)$value));
    return filter_var($url,FILTER_VALIDATE_URL) && preg_match('~^https?://~i',$url) ? $url : '';
};
$zip=$media(str_replace(' ','%20',(string)$b['zip_url']));
$archive=$media($b['url_iarchive']);
$torrent=preg_match('~/details/([A-Za-z0-9_.-]+)/?$~D',$archive,$match)
    ? 'https://archive.org/download/'.$match[1].'/'.$match[1].'_archive.torrent':'';
$links=[['Internet Archive Page',$archive],['Online text',$b['url_text_source']]];
foreach($authors as $a) $links[]=['Wikipedia - '.trim($a['first_name'].' '.$a['last_name']),$a['author_url']];
$links[]=['Wikipedia - '.$title($b),$b['url_project']];
foreach($extras as $extra) $links[]=[$extra['label'],$extra['url']];
?>
<div class="book-layout">
<section id="listen">
<div class="trackhead"><h2>Chapters <small><?= count($tracks) ?></small></h2>
<label><?= $icon('search') ?><input type="search" id="filter" placeholder="Find a chapter" aria-label="Find a chapter or narrator"></label></div>

<div class="playlist">
<?php foreach($tracks as $t):
    $hi=$media($t['mp3_128_url']); $lo=$media($t['mp3_64_url']); $url=$hi?:$lo;
    $seconds=max(0,(int)$t['playtime']);
    $duration=$seconds?($seconds>=3600?floor($seconds/3600).':':'').gmdate('i:s',$seconds):'—';
    $name=$t['title']?:'Chapter '.$t['section_number'];
?>
<div class="row">
<span class="number"><?= sprintf('%02d',$t['section_number']) ?></span>
<button class="rowplay" <?= $url?'':'disabled' ?> data-number="<?= (int)$t['section_number'] ?>" data-url="<?= $e($url) ?>" data-name="<?= $e($name) ?>" aria-label="Play <?= $e($name) ?>"><?= $icon('play') ?></button>
<div class="tracktext"><strong><?= $e($name) ?></strong>
<?php if($t['narrators']): ?><div class="voices">Read by
<?php foreach(explode('||',$t['narrators']) as $voice): $parts=explode(':',$voice,2); if(count($parts)!==2)continue; ?>
<a href="?reader=<?= (int)$parts[0] ?>"><?= $e($parts[1]) ?></a>
<?php endforeach ?></div><?php endif ?></div>
<span class="time"><?= $duration ?></span>
<?php if($url): ?><details class="files"><summary aria-label="Audio files for <?= $e($name) ?>"><?= $icon('download') ?><span>MP3</span></summary>
<div class="drop"><button class="downloadLocal" type="button" data-file="<?= $e($lo?:$hi) ?>" data-title="<?= $e($name) ?>" data-number="<?= (int)$t['section_number'] ?>">Save offline <?= ($mb=(float)($lo?$t['mp3_64_size']:$t['mp3_128_size']))?'· '.$mb.' MB':'' ?></button><?php foreach([128=>$hi,64=>$lo] as $quality=>$file): if(!$file)continue; $size=(float)$t['mp3_'.$quality.'_size']; ?>
<a href="<?= $e($file) ?>" target="_blank" rel="noopener"><?= $quality ?> kbps <?= $size?' · '.$size.' MB':'' ?></a>
<?php endforeach ?></div></details><?php else: ?><small>Unavailable</small><?php endif ?>
</div>
<?php endforeach ?>
<p id="empty" hidden>No chapters match your search.</p></div>
</section>
<aside>
<div class="support"><a href="?info=donate-to-librivox">Donate to LibriVox</a><a href="?info=thank-a-reader">Thank a reader</a></div>
<div class="info"><h3>Listen/Download <a href="?info=help">(help?)</a></h3>
<p class="notice">LibriVox recordings are Public Domain in the USA. If you are not in the USA, please verify the copyright status of these works in your own country before downloading, otherwise you may be violating copyright laws.</p>
<dl>
<?php foreach([['Whole book (zip file)','Download',$zip],['Subscribe by iTunes','iTunes','itpc://librivox.org/rss/'.$id],['RSS Feed','RSS','https://librivox.org/rss/'.$id],['Download torrent','Torrent',$torrent]] as [$label,$action,$href]): if(!$href)continue;?>
<dt><?= $label ?></dt><dd><a class="pill" href="<?= $e($href) ?>" target="_blank" rel="noopener"><?= $action ?></a></dd>
<?php endforeach ?></dl></div>
<div class="info"><h3>Production details</h3>
<dl><?php foreach(['Running Time'=>'totaltime','Zip file size'=>'zip_size','Catalog date'=>'date_catalog'] as $label=>$key): ?>
<dt><?= $label ?></dt><dd><?= $e($b[$key]?:'—') ?></dd><?php endforeach ?>
<dt>Read by</dt><dd><?php if($b['project_type']==='solo' && !empty($tracks[0]['narrators'])): $solo=explode(':',explode('||',$tracks[0]['narrators'])[0],2); ?><a href="?reader=<?= (int)$solo[0] ?>"><?= $e($solo[1]??'LibriVox volunteer') ?></a><?php else: ?>LibriVox Volunteers<?php endif ?></dd>
<?php foreach(['bc'=>'Book Coordinator','mc'=>'Meta Coordinator','pl'=>'Proof Listener'] as $role=>$label): ?>
<dt><?= $label ?></dt><dd><?php if($b[$role]): ?><a href="?reader=<?= (int)$b['person_'.$role.'_id'] ?>"><?= $e($b[$role]) ?></a><?php else: ?>—<?php endif ?></dd>
<?php endforeach ?></dl></div>
<div class="info resources"><h3>Links</h3>
<?php foreach($links as [$label,$href]): if(!$link($href))continue; ?><a href="<?= $e($link($href)) ?>" target="_blank" rel="noopener"><?= $e($label) ?> ↗</a><?php endforeach ?>
</div></aside></div>
