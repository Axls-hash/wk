<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$lock = APP_ROOT . '/install/install.lock';
if (!is_file($lock) || @file_get_contents($lock) !== '安装锁') {
    header('Location: /install/');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>精简网课后台模板</title>
    <script>
      (function () {
        try {
          var pref = localStorage.getItem('admin-theme-mode')
          var m = pref === 'dark' || pref === 'light'
            ? pref
            : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
          document.documentElement.setAttribute('data-theme', m)
          document.documentElement.style.colorScheme = m
        } catch (e) {}
      })()
    </script>
    <link rel="stylesheet" href="/admin/assets/css/admin-entry-fonts.css">
    <script type="module" crossorigin src="/admin/assets/template/pc/assets/js/index-DcxN8Bos.js"></script>
    <link rel="modulepreload" crossorigin href="/admin/assets/template/pc/assets/js/vue-vendor-vfUKq6kj.js">
    <link rel="modulepreload" crossorigin href="/admin/assets/template/pc/assets/js/editor-DiTG4sJk.js">
    <link rel="modulepreload" crossorigin href="/admin/assets/template/pc/assets/js/ant-design-vue-B42vPetF.js">
    <link rel="stylesheet" crossorigin href="/admin/assets/template/pc/assets/css/index-Dqn-NYsH.css">
  </head>
  <body>
    <div id="app"></div>
  </body>
</html>

