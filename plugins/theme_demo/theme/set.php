<?php
if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>模板配置</title>
    <style>
        body { font-family: sans-serif; margin: 0; padding: 20px; background: #fff; color: #111827; }
        label { display: block; font-weight: 600; margin: 12px 0 6px; }
        input, textarea { width: 100%; box-sizing: border-box; padding: 8px 10px; border: 1px solid #e5e7eb; border-radius: 6px; }
        button { margin-top: 16px; padding: 8px 16px; background: #1677ff; color: #fff; border: 0; border-radius: 6px; cursor: pointer; }
        .ok { color: #16a34a; margin-top: 12px; }
        .err { color: #dc2626; margin-top: 12px; }
    </style>
</head>
<body>
    <form id="f">
        <label>副标题</label>
        <input name="subtitle" id="subtitle" placeholder="显示在首页标题下方">
        <label>首页提示语</label>
        <textarea name="notice" id="notice" rows="4" placeholder="首页提示文字"></textarea>
        <button type="submit">保存</button>
        <div id="msg"></div>
    </form>
    <script>
        (function () {
            var msg = document.getElementById('msg');
            function tip(t, ok) {
                msg.className = ok ? 'ok' : 'err';
                msg.textContent = t;
            }
            fetch('/api.php?act=GetView&key=theme_demo&ViewType=home', { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    var d = res && res.data ? res.data : {};
                    document.getElementById('subtitle').value = d.subtitle || '';
                    document.getElementById('notice').value = d.notice || '';
                });
            document.getElementById('f').addEventListener('submit', function (e) {
                e.preventDefault();
                var body = new URLSearchParams({
                    act: 'ViewSet',
                    key: 'theme_demo',
                    ViewType: 'home',
                    subtitle: document.getElementById('subtitle').value,
                    notice: document.getElementById('notice').value
                });
                fetch('/admin/api.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                }).then(function (r) { return r.json(); }).then(function (res) {
                    tip(res.msg || (res.code == 1 ? '保存成功' : '保存失败'), res.code == 1);
                }).catch(function () { tip('保存失败', false); });
            });
        })();
    </script>
</body>
</html>
