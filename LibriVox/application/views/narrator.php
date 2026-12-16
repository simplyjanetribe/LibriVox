<?php
defined('BASEPATH') OR exit;
$portrait=static function($key) use($profile,$reader,$asset){
    if(!empty($profile[$key.'64']) && preg_match('~^[A-Za-z0-9+/]+=*$~D',$profile[$key.'64']))return 'data:image/jpeg;base64,'.$profile[$key.'64'];
    $file=$profile[$key]??'';
    return preg_match('/^'.$reader.'(?:-avatar|-photo)?\.(?:webp|jpe?g|png)$/iD',$file) ? $asset.'portraits/'.$file : '';
};
$photo=$portrait('photo');
$avatar=$portrait('avatar')?:$photo;
$name=$profile['display_name'];
$initials=preg_match('/^LibriVoxer (\d+)$/',$name)?'LV':implode('',array_map(static fn($s)=>mb_substr($s,0,1),array_slice(explode(' ',$name),0,2)));
?>
<section class="profile">
<div class="identity">
<?php if($avatar): ?><img class="avatar" src="<?= $e($avatar) ?>" alt=""><?php else: ?><span class="avatar"><?= $e($initials) ?></span><?php endif ?>
<div><div class="eyebrow"><?= $profile['total']?'Narrator':'Contributor' ?> · <?= number_format($profile['total']) ?> <?= (int)$profile['total']===1?'book':'books' ?></div>
<h1><?= $e($name) ?></h1>
<p><?= $e($profile['intro']??'LibriVox volunteer') ?></p>
<a class="primary" href="?info=thank-a-reader">Thank <?= $profile['total']?'the narrator':'a reader' ?> ↗</a></div></div>
<div class="bio">
<?php if($photo && $photo!==$avatar): ?><img src="<?= $e($photo) ?>" alt="<?= $e($name) ?>"><?php endif ?>
<h2>About the <?= $profile['total']?'narrator':'contributor' ?></h2>
<p><?= nl2br($e($profile['about']??'No biography is available in this catalog.')) ?></p>
</div></section>
<?php if(lvEditable($reader)): ?>
<details class="profile-edit"><summary>Edit your profile <?= $icon('down') ?></summary>
<form enctype="multipart/form-data" method="post" action="?reader=<?= $reader ?>&amp;saveprofile=1">
<p>Use the private code issued for this profile. Your introduction, biography and images will be public.</p>
<label>Private edit code<input type="password" name="editcode" required autocomplete="off" maxlength="64"></label>
<label>Introduction<input type="text" name="intro" maxlength="180" value="<?= $e($profile['intro']??'') ?>"></label>
<label>About you<textarea rows="5" maxlength="2000" name="about"><?= $e($profile['about']??'') ?></textarea></label>
<p>Optional JPEG or PNG images, up to 2 MB and 8 megapixels each.</p>
<?php foreach(['avatar'=>'Avatar','photo'=>'Profile photo'] as $k=>$label): ?>
<label><?= $label ?><input type="file" name="<?= $k ?>" accept="image/jpeg,image/png"></label>
<?php if(isset($profile[$k.'64'])): ?><label><input type="checkbox" name="remove_<?= $k ?>"> Remove <?= $label ?></label><?php endif ?>
<?php endforeach ?>
<button class="primary">Publish profile</button></form></details>
<?php endif ?>

