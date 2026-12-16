<?php
defined('LV_CATALOG_TEST') or exit;

function lvProfileDir(){
    $setting=getenv('LV_PROFILE_DIR');
    if (!$setting) return null;
    $dir=realpath($setting);
    $doc=realpath($_SERVER['DOCUMENT_ROOT']??'');
    if (!$dir || !$doc || !is_dir($dir) || !is_writable($dir)
        || str_starts_with(strtolower($dir.DIRECTORY_SEPARATOR),strtolower($doc.DIRECTORY_SEPARATOR))) return null;
    return $dir;
}

function lvProfileData($id){
    $dir=lvProfileDir();
    if(!$dir || $id<1 || !is_file("$dir/$id.json")) return [];
    $data=json_decode(file_get_contents("$dir/$id.json"),true);
    return is_array($data)?array_intersect_key($data,array_flip(['intro','about','photo64','avatar64'])):[];
}

function lvEditable($id){
    $dir=lvProfileDir();
    return $id>0 && $dir && is_file("$dir/$id.access");
}

function lvProfileImage($file,$size){
    if (!extension_loaded('gd') || $file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])
        || $file['size']>2097152) throw new RuntimeException();
    $meta=@getimagesize($file['tmp_name']);
    if(!$meta || !in_array($meta[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true)
        || $meta[0]*$meta[1]>8000000 || max($meta[0],$meta[1])>6000) throw new RuntimeException();
    $src=@imagecreatefromstring(file_get_contents($file['tmp_name']));
    if(!$src) throw new RuntimeException();
    $scale=min(1,$size/max($meta[0],$meta[1]));
    $img=imagescale($src,max(1,(int)($meta[0]*$scale)),max(1,(int)($meta[1]*$scale)));
    if(!$img) throw new RuntimeException();
    ob_start();
    imagejpeg($img,null,86);
    $jpeg=ob_get_clean();
    if(!$jpeg) throw new RuntimeException();
    return base64_encode($jpeg);
}

function lvProfileSave(){
    $id=filter_input(INPUT_GET,'reader',FILTER_VALIDATE_INT);
    if (!$id || !lvEditable($id) || ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin'){
        http_response_code(403);exit('Profile editing unavailable.');
    }
    $dir=lvProfileDir();
    $code=$_POST['editcode']??'';
    $hash=trim(file_get_contents("$dir/$id.access"));
    if (!is_string($code) || !preg_match('/^[a-f0-9]{64}$/D',$code)
        || !hash_equals($hash,hash('sha256',$code))){
        http_response_code(403);exit('The private code was not accepted. Go back to try again.');
    }
    try{
        $data=lvProfileData($id);
        foreach(['intro'=>180,'about'=>2000] as $key=>$max){
            $text=$_POST[$key]??null;
            if(!is_string($text) || mb_strlen($text)>$max) throw new RuntimeException();
            $data[$key]=trim($text);
        }
        foreach(['avatar'=>220,'photo'=>660] as $key=>$size){
            if(isset($_POST['remove_'.$key]))unset($data[$key.'64']);
            if(($_FILES[$key]['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
                $data[$key.'64']=lvProfileImage($_FILES[$key],$size);
            }
        }
        $json=json_encode($data,JSON_THROW_ON_ERROR);
        $tmp="$dir/$id.".bin2hex(random_bytes(10)).'.tmp';
        if(file_put_contents($tmp,$json,LOCK_EX)!==strlen($json) || !rename($tmp,"$dir/$id.json"))throw new RuntimeException();
    }catch(Throwable $e){
        http_response_code(422);
        exit('Unable to save. Check the text lengths and use JPEG or PNG files below 2 MB and 8 megapixels.');
    }
    header('Location: /LibriVox/?reader='.$id, true,303);
    exit;
}
