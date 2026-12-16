<?php
defined('LV_CATALOG_TEST') or exit;

function lvFetch($url, $post = null)
{
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_USERAGENT => 'LibriVoxCatalogTest/1.0',
    ]);
    if ($post !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    $raw = curl_exec($ch);
    $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
    curl_close($ch);
    return $ok && is_string($raw) ? json_decode($raw, true) : null;
}

function lvGate($options, $fetch = 'lvFetch')
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $challenge = $options['turnstile'];
    $editing = defined('LV_PROFILE_POST') && LV_PROFILE_POST;
    if (!in_array($method, ['GET','HEAD'], true) && !$editing && !($method === 'POST' && $challenge)) {
        http_response_code(405);
        exit;
    }
    if ($options['filter_crawlers'] && preg_match('/AhrefsBot|SemrushBot|MJ12bot|DotBot|PetalBot|BLEXBot|Bytespider|CCBot|GPTBot|ClaudeBot|Amazonbot|DataForSeoBot|Baiduspider|YandexBot/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) {
        http_response_code(403);
        exit('Automated crawling is disabled for this test catalog.');
    }
    if (!$challenge && !$options['stopforumspam']) return;
    if ($challenge && (!$options['site_key'] || !$options['secret_key'] || !function_exists('curl_init'))) {
        http_response_code(503);
        exit('Visitor verification is not configured. Check the catalog settings.');
    }
    session_name('lv_visit');
    session_set_cookie_params(['path'=>'/LibriVox/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    if (!session_start(['use_strict_mode'=>1,'use_only_cookies'=>1])) {
        http_response_code(503);
        exit('Visitor session unavailable.');
    }
    $now = time();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($options['stopforumspam'] && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        $hash = hash('sha256', $ip);
        if (($_SESSION['lv_ip'] ?? '') !== $hash || ($_SESSION['lv_recheck'] ?? 0) < $now) {
            $data = $fetch('https://api.stopforumspam.org/api?json&ip='.rawurlencode($ip));
            $valid = !empty($data['success']) && isset($data['ip']['appears']);
            $_SESSION['lv_ip'] = $hash;
            $_SESSION['lv_recheck'] = $now + ($valid ? 1800 : 60);
            $_SESSION['lv_listed'] = $valid && (int)$data['ip']['appears'] === 1;
            if (!$valid) error_log('Catalog IP reputation check unavailable');
        }
        if ($_SESSION['lv_listed'] && !$challenge) {
            http_response_code(403);
            exit('This network is listed by Stop Forum Spam. Please contact the site owner for review.');
        }
    }
    if (!$challenge || (($method !== 'POST' || $editing) && ($_SESSION['lv_pass'] ?? 0) > $now)) {
        session_write_close();
        return;
    }
    if ($editing) {http_response_code(403); exit('Visit your profile again to renew the visitor check.');}
    $error = '';
    if ($method === 'POST') {
        $token = $_POST['cf-turnstile-response'] ?? '';
        $res = is_string($token) && strlen($token)>0 && strlen($token)<=2048
            ? $fetch('https://challenges.cloudflare.com/turnstile/v0/siteverify',
              ['secret'=>$options['secret_key'],'response'=>$token]) : null;
        if (($res['success'] ?? false) === true && ($res['hostname'] ?? '') === $options['hostname']
            && ($res['action'] ?? '') === 'catalog_visit') {
            session_regenerate_id(true);
            $_SESSION['lv_pass'] = $now + (!empty($_SESSION['lv_listed']) ? 600 : 3600);
            session_write_close();
            $qs = http_build_query(array_intersect_key($_GET, array_flip(['q','browse','page','advanced','book','shelf','reader','info','find','entry','status','blog'])));
            header('Location: /LibriVox/'.($qs ? '?'.$qs : ''), true, 303);
            exit;
        }
        http_response_code(403);
        $error = 'Verification failed. Please try again.';
    }
    session_write_close();
    $key = htmlspecialchars($options['site_key'], ENT_QUOTES, 'UTF-8');
    ?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Visitor check · LibriVox</title><link rel="stylesheet" href="/LibriVox/public_html/studio/library.css">
    <main class="check"><h1>Welcome to LibriVox</h1><p>Complete a quick visitor check to open the audiobook catalog.</p>
    <p role="alert"><?= $error ?></p><form method="post"><div class="cf-turnstile" data-sitekey="<?= $key ?>" data-action="catalog_visit" data-size="flexible"></div>
    <noscript>Enable JavaScript to verify this visit.</noscript><button class="primary">Continue to catalog</button></form></main>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script></html><?php
    exit;
}
