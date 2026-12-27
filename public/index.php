<?php
$wkRoot = dirname(__DIR__);
$wkLock = $wkRoot . '/install/install.lock';

// 未安装时给健康检查返回 200，避免 orkestr 探活失败
if (!is_file($wkLock) || @file_get_contents($wkLock) !== '安装锁') {
    header('Content-Type: text/plain; charset=utf-8');
    echo 'ok';
    exit;
}

require $wkRoot . '/app/bootstrap.php';
require APP_ROOT . '/index.php';
