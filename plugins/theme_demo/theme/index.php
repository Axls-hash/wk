<?php
if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}
global $ViewData, $conf;
$vd = is_array($ViewData) ? $ViewData : [];
$subtitle = (string) ((isset($vd['subtitle']) ? $vd['subtitle'] : '模板插件示例'));
$notice = (string) ((isset($vd['notice']) ? $vd['notice'] : '在系统设置 → 模板配置中选择并配置本模板。'));
$site = '站点';
if (isset($conf['sitename'])) {
    $site = (string)$conf['sitename'];
} elseif (isset($conf['title'])) {
    $site = (string)$conf['title'];
}
$footer = function_exists('plugin_config') ? (string) plugin_config('footer_note', 'theme_demo', 'theme_demo') : 'theme_demo';
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($site, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { margin: 0; font-family: sans-serif; background: #f4f5f7; color: #111827; }
        .wrap { max-width: 720px; margin: 48px auto; padding: 24px; background: #fff; border-radius: 8px; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        .sub { color: #6b7280; margin-bottom: 16px; }
        .notice { padding: 12px; background: #f4f5f7; border-radius: 6px; }
        footer { margin-top: 24px; font-size: 12px; color: #9ca3af; }
        a { color: #2563eb; }
    </style>
</head>
<body>
    <div class="wrap">
        <h1><?= htmlspecialchars($site, ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="sub"><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></div>
        <div class="notice"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
        <p><a href="/user/">用户中心</a></p>
        <footer><?= htmlspecialchars($footer, ENT_QUOTES, 'UTF-8') ?></footer>
    </div>
</body>
</html>
