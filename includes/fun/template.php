<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
function isMobile()
{
    $userAgent = $_SERVER['HTTP_USER_AGENT'];

    // 定义常见的移动设备关键字
    $mobileDevices = [
        'Android',
        'webOS',
        'iPhone',
        'iPad',
        'iPod',
        'BlackBerry',
        'IEMobile',
        'Opera Mini'
    ];

    foreach ($mobileDevices as $device) {
        if (stripos($userAgent, $device) !== false) {
            return true;
        }
    }

    return false;
}

function isPhone()
{
    global $conf;
    if (isMobile()) {
        return getFz('view');
    } else {
        return getFz('pc_view');
    }
}

function isPhone2()
{
    global $conf;
    if (isMobile()) {
        $v = getFz('us_view');
        return ($v !== null) ? $v : $conf['us_view'];
    }
    $v = getFz('us_pc_view');
    return ($v !== null) ? $v : $conf['us_pc_view'];
}

function getFz($key)
{
    global $conf, $judge;
    $val = null;
    if ($judge) {
        if (isset($judge['sub_data'][$key])) {
            $val = $judge['sub_data'][$key];
        } else {
            $fk = 'fz_' . $key;
            $val = isset($conf[$fk]) ? $conf[$fk] : null;
        }
    } else {
        $val = isset($conf[$key]) ? $conf[$key] : 'default';
    }
    if ($val !== null && preg_match('/(?:^|_)view$/', (string) $key)) {
        return sanitizeTemplateName($val);
    }
    return $val;
}

function templateBasePath($kind = 'home')
{
    $root = defined('APP_ROOT') ? APP_ROOT : rtrim((string) ((isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : '')), '/\\');
    if ($root === '' || !is_dir($root . '/template')) {
        $root = dirname(__FILE__, 3);
    }
    return $root . ($kind === 'user' ? '/user/template' : '/template');
}

function sanitizeTemplateName($name)
{
    $name = trim((string) $name);
    if ($name === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $name)) {
        return 'default';
    }
    return $name;
}

function resolveTemplateFolder($name, $kind = 'home')
{
    $base = templateBasePath($kind);
    $name = sanitizeTemplateName($name);
    $direct = $base . '/' . $name;
    if (is_dir($direct)) {
        return $direct;
    }
    if (class_exists('TemplatePlugin')) {
        $pluginFolder = TemplatePlugin::resolveFolder($name, $kind);
        if ($pluginFolder !== '' && is_dir($pluginFolder)) {
            return $pluginFolder;
        }
    }
    if (is_dir($base)) {
        $items = @scandir($base);
        if (is_array($items)) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $path = $base . '/' . $item;
                if (is_dir($path) && strcasecmp($item, $name) === 0) {
                    return $path;
                }
            }
        }
    }
    return $direct;
}

function resolveTemplateFile($folder, $file)
{
    $file = str_replace(['\\', '..'], '', (string) $file);
    $file = ltrim($file, '/');
    $path = rtrim($folder, '/\\') . '/' . $file;
    if (is_file($path)) {
        return $path;
    }
    if (!is_dir($folder)) {
        return $path;
    }
    $items = @scandir($folder);
    if (!is_array($items)) {
        return $path;
    }
    foreach ($items as $item) {
        if (strcasecmp($item, $file) === 0 && is_file(rtrim($folder, '/\\') . '/' . $item)) {
            return rtrim($folder, '/\\') . '/' . $item;
        }
    }
    return $path;
}

function templateHomeEntryCandidates()
{
    return [
        'index.php',
        'index1.php',
        'index.html',
        'index.htm',
        'dist/index.html',
        'dist/index.php',
        'spa/index.html',
        'build/index.html',
    ];
}

function resolveTemplateHomeEntry($folder)
{
    foreach (templateHomeEntryCandidates() as $rel) {
        $path = resolveTemplateFile($folder, $rel);
        if (is_file($path)) {
            return $path;
        }
    }
    return rtrim($folder, '/\\') . '/index.php';
}

function resolveTemplatePage($folder, $mod)
{
    $mod = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $mod);
    if ($mod === '') {
        return rtrim($folder, '/\\') . '/index.php';
    }
    foreach ([$mod . '.php', $mod . '.html', $mod . '.htm'] as $rel) {
        $path = resolveTemplateFile($folder, $rel);
        if (is_file($path)) {
            return $path;
        }
    }
    return resolveTemplateFile($folder, $mod . '.php');
}

function templatePublicUrl($folder)
{
    $real = realpath($folder);
    $root = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($real === false || $root === false) {
        return '';
    }
    $real = str_replace('\\', '/', $real);
    $root = str_replace('\\', '/', rtrim($root, '/'));
    if (strpos($real, $root) !== 0) {
        return '';
    }
    $rel = substr($real, strlen($root));
    if ($rel === '' || $rel === false) {
        return '';
    }
    return '/' . ltrim(str_replace('\\', '/', $rel), '/');
}

function templateRewriteAssetUrl($url, $base, $assetRoot)
{
    $url = trim((string) $url);
    if ($url === '' || $url[0] === '#' || $url[0] === '?') {
        return $url;
    }
    $lower = strtolower($url);
    foreach (['http://', 'https://', 'data:', 'javascript:', 'mailto:', 'tel:', 'blob:'] as $p) {
        if (strpos($lower, $p) === 0) {
            return $url;
        }
    }
    if (strpos($url, '//') === 0) {
        return $url;
    }
    if ($base !== '' && strpos($url, $base . '/') === 0) {
        return $url;
    }
    if ($url[0] === '/') {
        $rel = ltrim($url, '/');
        if ($assetRoot !== '' && is_file(rtrim($assetRoot, '/\\') . '/' . $rel)) {
            return rtrim($base, '/') . '/' . $rel;
        }
        return $url;
    }
    $url = preg_replace('#^\./#', '', $url);
    return rtrim($base, '/') . '/' . ltrim($url, '/');
}

function rewriteTemplateHtmlAssets($html, $base, $assetRoot)
{
    if ($base === '' || $html === '') {
        return $html;
    }
    $html = preg_replace_callback(
        '/\s(src|href|poster|data-src)=(["\'])([^"\']+)\2/i',
        function ($m) use ($base, $assetRoot) {
            return ' ' . $m[1] . '=' . $m[2] . templateRewriteAssetUrl($m[3], $base, $assetRoot) . $m[2];
        }, $html
    );
    $html = preg_replace_callback(
        '/\ssrcset=(["\'])([^"\']+)\1/i',
        function ($m) use ($base, $assetRoot) {
            $parts = preg_split('/\s*,\s*/', $m[2]);
            foreach ($parts as $i => $part) {
                $bit = preg_split('/\s+/', trim($part), 2);
                $bit[0] = templateRewriteAssetUrl($bit[0], $base, $assetRoot);
                $parts[$i] = implode(' ', $bit);
            }
            return ' srcset=' . $m[1] . implode(', ', $parts) . $m[1];
        }, $html
    );
    $html = preg_replace_callback(
        '/url\((["\']?)([^"\')]+)\1\)/i',
        function ($m) use ($base, $assetRoot) {
            return 'url(' . $m[1] . templateRewriteAssetUrl(trim($m[2]), $base, $assetRoot) . $m[1] . ')';
        }, $html
    );
    return $html;
}

function renderTemplateEntry($path, $folder)
{
    $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
    if ($ext === 'php' || $ext === 'tp') {
        ob_start();
        include $path;
        $out = ob_get_clean();
        echo function_exists('jitong_inject_html') ? jitong_inject_html($out) : $out;
        return;
    }
    $html = (string) @file_get_contents($path);
    $entryDir = dirname($path);
    $base = templatePublicUrl($entryDir);
    if ($base === '') {
        $base = templatePublicUrl($folder);
    }
    $html = rewriteTemplateHtmlAssets($html, $base, $entryDir);
    echo function_exists('jitong_inject_html') ? jitong_inject_html($html) : $html;
}

function WeixQq()
{
    $bro_msg = $_SERVER['HTTP_USER_AGENT'];
    if (strpos($bro_msg, 'iPhone') || strpos($bro_msg, 'iPad')) {
        if (strpos($_SERVER['HTTP_USER_AGENT'], ' QQ') !== false) {
            return 'qq';
        }
    }
    if (strpos($bro_msg, 'Android') && (strpos($bro_msg, 'MQQBrowser') !== false) && strpos($bro_msg, ' QQ') !== false) {
        return 'qq';
    }
    if (strpos($bro_msg, 'MicroMessenger') !== false) {
        return 'wx';
    }
    return false;
}

function isMobileDevice()
{
    $mobileUserAgents = [
        'Android',
        'iPhone',
        'iPod',
        'BlackBerry',
        'Windows Phone',
        'Opera Mini',
        'UCBrowser'

    ];


    if (isset($_SERVER['HTTP_USER_AGENT'])) {

        foreach ($mobileUserAgents as $agent) {

            if (stripos($_SERVER['HTTP_USER_AGENT'], $agent) !== false) {

                return true;
            }
        }
    }
    return false;
}
