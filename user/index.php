<?php

require_once dirname(__DIR__) . '/app/bootstrap.php';

include_once APP_ROOT . '/fun.ajax.php';

include_once APP_ROOT . '/main.php';
global $conf, $Data, $date, $UserData, $ViewData;
FangWen();
if ($conf['user_code'] != 1) {
    header('HTTP/1.1 404 Not Found');
    header('content-type:text/html;charset=utf-8');
    die(file_get_contents(APP_ROOT . '/404.TP'));
}


$UserData = login_data::user_data();
WeixQqV();
$tplName = isPhone2();
$tplDir = resolveTemplateFolder($tplName, 'user');
if (!empty($Data['mod'])) {
    if ($Data['mod'] == 'invite' && $conf['register'] != 1) {
        show_msg("警告", "注册功能已关闭", 4);
    }
    if ($Data['mod'] == 'invite' && isset($Data['code'])) {
        setcookie(md5('invite_' . href()), $Data['code'], time() + 3600 * 24 * 30, '/');
    }

    if ($Data['mod'] == 'route' && !empty($_GET['p'])) {
        $routePath = resolveTemplateFile($tplDir, 'route.php');
        if (is_file($routePath) && is_readable($routePath)) {
            require $routePath;
            die;
        }
    }
    $path = resolveTemplatePage($tplDir, (string) $Data['mod']);
} else {
    $cfgPath = resolveTemplateFile($tplDir, md5('config') . '.php');
    $ViewData = [];
    if (is_file($cfgPath)) {
        $decoded = json_decode((string) @file_get_contents($cfgPath), true);
        if (is_array($decoded)) {
            $ViewData = $decoded;
        }
    }
    $path = resolveTemplateHomeEntry($tplDir);
}
if (!file_exists($path)) {
    show_msg("模板错误", "模板不存在，无法访问！");
}
if (!is_readable($path)) {
    show_msg("模板错误", "模板没有读取权限！");
}
header("Content-Type: text/html; charset=UTF-8");
renderTemplateEntry($path, $tplDir);
