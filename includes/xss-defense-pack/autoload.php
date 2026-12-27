<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 晴玖商城 XSS 防御包独立自动加载（无需全量 Composer）。
 * 其他系统：require 本文件后即可使用 XssDefense 与 voku\helper\AntiXSS。
 */
if (defined('XSS_DEFENSE_PACK_LOADED')) {
    return;
}
define('XSS_DEFENSE_PACK_LOADED', true);

$xssPackRoot = __DIR__;
$vendor = $xssPackRoot . '/vendor';

spl_autoload_register(static function ($class) use ($vendor) {
    $psr4 = [
        'voku\\helper\\' => [
            $vendor . '/voku/anti-xss/src/voku/helper/', $vendor . '/voku/portable-utf8/src/voku/helper/', $vendor . '/voku/portable-ascii/src/voku/helper/',
        ],
        'voku\\' => [
            $vendor . '/voku/portable-utf8/src/voku/', $vendor . '/voku/portable-ascii/src/voku/',
        ],
        'Symfony\\Polyfill\\Mbstring\\' => [$vendor . '/symfony/polyfill-mbstring/'],
        'Symfony\\Polyfill\\Iconv\\' => [$vendor . '/symfony/polyfill-iconv/'],
        'Symfony\\Polyfill\\Intl\\Grapheme\\' => [$vendor . '/symfony/polyfill-intl-grapheme/'],
        'Symfony\\Polyfill\\Intl\\Normalizer\\' => [$vendor . '/symfony/polyfill-intl-normalizer/'],
        'Symfony\\Polyfill\\Php72\\' => [$vendor . '/symfony/polyfill-php72/'],
    ];
    foreach ($psr4 as $prefix => $dirs) {
        if (strpos($class, $prefix) !== 0) {
            continue;
        }
        $rel = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        foreach ($dirs as $dir) {
            $path = $dir . $rel;
            if (is_file($path)) {
                require_once $path;
                return;
            }
        }
    }
});

foreach ([
    '/symfony/polyfill-iconv/bootstrap.php',
    '/symfony/polyfill-intl-grapheme/bootstrap.php',
    '/symfony/polyfill-intl-normalizer/bootstrap.php',
    '/symfony/polyfill-mbstring/bootstrap.php',
    '/symfony/polyfill-php72/bootstrap.php',
    '/voku/portable-utf8/bootstrap.php',
] as $boot) {
    $file = $vendor . $boot;
    if (is_file($file)) {
        require_once $file;
    }
}

require_once $xssPackRoot . '/src/MallXssFilter.php';
require_once $xssPackRoot . '/src/XssDefense.php';
