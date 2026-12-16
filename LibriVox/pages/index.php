<?php
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if (!preg_match('~^/LibriVox/pages(?:/([a-z0-9-]+))?/?$~D',$path,$parts)) {http_response_code(404);exit;}
header('Location: /LibriVox/?info='.($parts[1]??'pages'),true,302);
