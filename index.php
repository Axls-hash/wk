<?php

require_once __DIR__ . '/app/bootstrap.php';

include_once APP_ROOT . '/fun.ajax.php';
global $UserData, $DB, $Data, $conf, $judge, $ViewData;

if ($conf['weihu'] > 0 && GetCurUrl() != 'admin') {
    @header("Content-Type: text/html; charset=UTF-8");
    $Data = file_get_contents(APP_ROOT . '/weihu.TP');
    echo str_replace('[content]', $conf['weihu_msg'], $Data);
    die;
}


if ($conf['is_login'] == 1 && $UserData == false) {
    @header("Content-Type: text/html; charset=UTF-8");

    if (!empty($_GET['invite'])) {
        $invite = XssGuard::cleanInput((string) $_GET['invite']);
        setcookie(md5('invite_' . href()), daddslashes($invite), time() + 3600 * 24 * 30, '/');
    }

    include APP_ROOT . "/template/login.php";
    die;
}

WeixQqV();

if (!empty($_GET['invite'])) {
    $invite = XssGuard::cleanInput((string) $_GET['invite']);
    setcookie(md5('invite_' . href()), daddslashes($invite), time() + 3600 * 24 * 30, '/');
    header('Location: /');
    die;
}

if ($conf['is_track'] == 1 && !is_auth()) {
    trackVisit();
}

$tplName = isPhone();
$tplDir = resolveTemplateFolder($tplName, 'home');

if (!empty($Data['mod'])) {
    if ($Data['mod'] == 'route' && !empty($_GET['p'])) {
        $routePath = resolveTemplateFile($tplDir, 'route.php');
        if (is_file($routePath) && is_readable($routePath)) {
            require $routePath;
            die;
        }
    }
    $name = (string) $Data['mod'];
    $path = resolveTemplatePage($tplDir, $name);
} else {
    $name = $tplName;
    $cfgPath = resolveTemplateFile($tplDir, md5('config') . '.php');
    if (is_file($cfgPath)) {
        $ViewData = file_get_contents($cfgPath);
        if (empty($ViewData)) {
            $ViewData = [];
        } else {
            $ViewData = json_decode($ViewData, true);
        }
    } else {
        $ViewData = [];
    }
    $path = resolveTemplateHomeEntry($tplDir);
}

if (!file_exists($path)) {
    show_msg("模板错误", "模板 [ {$name} ] 不存在，无法访问！", 4);
}
if (!is_readable($path)) {
    show_msg("模板错误", "模板 [ {$name} ] 没有读取权限！", 4);
}
@header("Content-Type: text/html; charset=UTF-8");
renderTemplateEntry($path, $tplDir);
