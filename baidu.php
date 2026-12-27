<?php
require_once __DIR__ . '/app/bootstrap.php';
include_once APP_ROOT . '/fun.ajax.php';
global $conf, $version;
?>
<!doctype html>
<html>

<head>
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta charset="utf-8">
    <title>

    </title>
    <script src="/admin/assets/js/vue.min.js?vs=<?= $version ?>"></script>
    <script src="/admin/assets/js/element.index.min.js?vs=<?= $version ?>" type="application/javascript"></script>
    <link href="/admin/assets/css/element.index.min.css?vs=<?= $version ?>"
        type="text/css" rel="stylesheet" />

    <script src="/admin/assets/js/jquery.min.js?vs=<?= $version ?>" type="application/javascript"></script>
    <link href="/admin/assets/css/layui.min.css?vs=<?= $version ?>" type="text/css" rel="stylesheet" />
    <script src="/admin/assets/js/layui.min.js?vs=<?= $version ?>"
        type="application/javascript"></script>
    <script src="/admin/assets/js/iview.min.js?vs=<?= $version ?>" type="application/javascript"></script>
    <link href="/admin/assets/css/iview.css?t=<?= $version ?>" type="text/css"
        rel="stylesheet" />

    <link href="/admin/assets/css/vant.css?vs=<?= $version ?>" type="text/css"
        rel="stylesheet" />
    <script src="/admin/assets/js/vant.min.js?vs=<?= $version ?>"
        type="application/javascript"></script>
    <script src="/admin/assets/js/ajax.js?v=<?= date('Y-m-d') ?>"></script>
</head>

<body>
    <iframe allow="fullscreen" style="width: 100vw;height: 100vh;border: none;" src="<?= empty($conf['home_url']) ? 'https://baidu.com/' : $conf['home_url'] ?>"></iframe>
</body>

</html>