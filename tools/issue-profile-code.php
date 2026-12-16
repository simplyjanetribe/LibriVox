<?php
if(PHP_SAPI!=='cli')exit;
$id=filter_var($argv[1]??'',FILTER_VALIDATE_INT);
$dir=realpath(getenv('LV_PROFILE_DIR')?:'/__missing_profile_directory__');
if(!$id || $id<1 || !$dir || !is_dir($dir))exit("Set LV_PROFILE_DIR to the private profile directory and supply a numeric narrator ID.\n");
umask(0077);
$file=@fopen("$dir/$id.access",'x');
if(!$file)exit("Could not create an access file. Check permissions or revoke the existing code first.\n");
$code=bin2hex(random_bytes(32));
if(fwrite($file,hash('sha256',$code))!==64)exit("Write failed.\n");
fclose($file);
echo "Private code for reader $id (shown once)\n".$code."\n";
