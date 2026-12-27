<?php

if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}

function jitong_conf($key, $default = '')
{
    global $conf;
    if (!is_array($conf) || !array_key_exists($key, $conf)) {
        return $default;
    }
    $v = $conf[$key];
    return $v === null ? $default : $v;
}

function jitong_enabled()
{
    return (int) jitong_conf('jitong_enable', '0') === 1;
}

function jitong_trim_base($url)
{
    $url = trim((string) $url);
    $url = rtrim($url, "/ \t\n\r\0\x0B");
    return $url;
}

function jitong_base()
{
    $a = jitong_trim_base(jitong_conf('jitong_stats_base', ''));
    if ($a !== '') {
        return $a;
    }
    return jitong_trim_base(jitong_conf('jitong_collect_base', ''));
}

function jitong_tracking_id()
{
    return trim((string) jitong_conf('jitong_tracking_id', ''));
}

function jitong_api_key()
{
    return trim((string) jitong_conf('jitong_api_key', ''));
}

function jitong_http($method, $url, $headers = [], $body = null, $timeout = 12)
{
    $ch = curl_init($url);
    $httpHeaders = ['Accept: application/json'];
    foreach ($headers as $k => $v) {
        $httpHeaders[] = $k . ': ' . $v;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_HTTPHEADER => $httpHeaders,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_NOSIGNAL => 1,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($errno) {
        return ['ok' => false, 'http' => $http, 'error' => $err ?: ('curl ' . $errno), 'body' => $raw];
    }
    return ['ok' => true, 'http' => $http, 'error' => '', 'body' => $raw];
}

function jitong_script_html()
{
    if (!jitong_enabled()) {
        return '';
    }
    $tid = jitong_tracking_id();
    $base = jitong_base();
    if ($tid === '' || $base === '') {
        return '';
    }
    $visitor = trim((string) jitong_conf('jitong_visitor', ''));
    $rum = trim((string) jitong_conf('jitong_rum', '0.1'));
    $src = htmlspecialchars($base . '/tracker.js?v=2', ENT_QUOTES, 'UTF-8');
    $tidAttr = htmlspecialchars($tid, ENT_QUOTES, 'UTF-8');
    $extra = '';
    if ($visitor === 'persistent') {
        $extra .= ' data-visitor="persistent"';
    }
    if ($rum !== '' && $rum !== '0.1') {
        $extra .= ' data-rum="' . htmlspecialchars($rum, ENT_QUOTES, 'UTF-8') . '"';
    }
    $html = '<script defer src="' . $src . '" data-website-id="' . $tidAttr . '" data-jitong-tracker="1"' . $extra . '></script>';
    $html .= "\n<script>window.jitongTrack=function(n,d){try{window.dispatchEvent(new CustomEvent('jitong:track',{detail:{websiteId:" . json_encode($tid, JSON_UNESCAPED_UNICODE) . ",name:String(n||''),data:d&&typeof d==='object'?d:{}}}))}catch(e){}};</script>";
    return $html;
}

function jitong_preview_script_html()
{
    if (!jitong_preview_enabled()) {
        return '';
    }
    $base = jitong_base();
    $tid = jitong_tracking_id();
    $wsrc = htmlspecialchars($base . '/jitong-preview.js?tid=' . rawurlencode($tid), ENT_QUOTES, 'UTF-8');
    return '<script defer src="' . $wsrc . '" data-jitong-widget="1"></script>';
}

function jitong_preview_enabled()
{
    if (!jitong_enabled() || trim((string) jitong_conf('jitong_widget', 'none')) !== 'preview') {
        return false;
    }
    return jitong_tracking_id() !== '' && jitong_base() !== '';
}

function jitong_footer_enabled()
{
    if (!jitong_enabled() || trim((string) jitong_conf('jitong_widget', 'none')) !== 'footer') {
        return false;
    }
    return jitong_tracking_id() !== '' && jitong_base() !== '';
}

function jitong_fetch_widget()
{
    $base = jitong_base();
    $tid = jitong_tracking_id();
    if ($base === '' || $tid === '') {
        return ['code' => -1, 'msg' => '未配置极曈'];
    }
    $url = $base . '/api/v1/public/widget/stats?id=' . rawurlencode($tid);
    $res = jitong_http('GET', $url, ['X-Tracking-Id' => $tid], null, 6);
    if (!$res['ok']) {
        return ['code' => -1, 'msg' => '挂件接口失败：' . $res['error']];
    }
    $json = json_decode((string) $res['body'], true);
    if (!is_array($json) || (int) ((isset($json['code']) ? $json['code'] : 0)) !== 200) {
        $msg = is_array($json) ? trim((string) ((isset($json['msg']) ? $json['msg'] : ''))) : '';
        return ['code' => -1, 'msg' => $msg !== '' ? $msg : ('挂件接口 HTTP ' . $res['http'])];
    }
    $data = is_array((isset($json['data']) ? $json['data'] : null)) ? $json['data'] : [];
    $today = is_array((isset($data['today']) ? $data['today'] : null)) ? $data['today'] : [];
    $total = is_array((isset($data['total']) ? $data['total'] : null)) ? $data['total'] : [];
    $site = is_array((isset($data['website']) ? $data['website'] : null)) ? $data['website'] : [];
    return [
        'code' => 1,
        'msg' => 'ok',
        'data' => [
            'name' => (string) ((isset($site['name']) ? $site['name'] : jitong_conf('title', '极曈监控'))),
            'today_ip' => (int) (isset($today['ip']) ? $today['ip'] : (isset($today['ip_count']) ? $today['ip_count'] : 0)),
            'today_pv' => (int) ((isset($today['pv']) ? $today['pv'] : 0)),
            'total_pv' => (int) ((isset($total['pv']) ? $total['pv'] : 0)),
            'online' => jitong_num((isset($data['online']) ? $data['online'] : 0), ['count', 'online', 'visitors']),
        ],
    ];
}

function jitong_num($v, $keys = [])
{
    if (is_numeric($v)) {
        return (int) $v;
    }
    if (!is_array($v)) {
        return 0;
    }
    foreach ($keys as $k) {
        if (isset($v[$k]) && is_numeric($v[$k])) {
            return (int) $v[$k];
        }
    }
    return 0;
}

function jitong_bar_html($mode)
{
    global $conf;
    $mode = $mode === 'footer' ? 'footer' : 'preview';
    $name = htmlspecialchars((string) ((isset($conf['title']) ? $conf['title'] : '')) . '极曈监控', ENT_QUOTES, 'UTF-8');
    $cls = $mode === 'footer' ? 'jt-preview-bar jt-footer-bar' : 'jt-preview-bar';
    $posCss = $mode === 'footer'
        ? '.jt-footer-bar{position:fixed!important;left:0;right:0;bottom:0;z-index:10050;margin:0;border-radius:0;padding:8px 16px;background:rgba(255,255,255,.96);box-shadow:0 -1px 8px rgba(15,23,42,.08)}html.jt-has-footer,body.jt-has-footer{padding-bottom:48px}'
        : '.jt-preview-bar{margin:8px 0 100px;padding:10px 16px;background:rgba(255,255,255,.92);border-radius:0 0 10px 10px}';
    $boot = $mode === 'footer' ? 'try{document.documentElement.classList.add("jt-has-footer");if(document.body)document.body.classList.add("jt-has-footer");}catch(e){}' : '';
    return <<<HTML
<div class="{$cls}" id="jitongPreviewBar">
  <div class="jt-preview-inner">
    <span class="jt-preview-brand">
      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19V9M10 19V5M16 19v-7M22 19V8"/></svg>
      <span class="jt-preview-name">{$name}</span>
    </span>
    <span class="jt-preview-item">今日IP <b id="jtTodayIp">-</b></span>
    <span class="jt-preview-item">今日PV <b id="jtTodayPv">-</b></span>
    <span class="jt-preview-item">全部PV <b id="jtTotalPv">-</b></span>
    <span class="jt-preview-item">当前在线 <b id="jtOnline">-</b></span>
  </div>
</div>
<style>
{$posCss}
.jt-preview-bar{font-size:13px;color:#8b93a0;line-height:1.4}
.jt-preview-inner{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:8px 18px}
.jt-preview-brand{display:inline-flex;align-items:center;gap:6px;color:#7c8494;font-weight:500}
.jt-preview-brand svg{flex-shrink:0}
.jt-preview-item b{color:#5c6470;font-weight:600;margin-left:2px;font-variant-numeric:tabular-nums}
@media (max-width:768px){.jt-preview-inner{gap:6px 12px;font-size:12px}}
</style>
<script>
(function(){
  {$boot}
  function fill(d){
    if(!d) return;
    var set=function(id,v){var el=document.getElementById(id);if(el) el.textContent=v;}
    if(d.name){var n=document.querySelector('.jt-preview-name');if(n) n.textContent=/极曈/.test(d.name)?d.name:(d.name+'极曈监控');}
    set('jtTodayIp', d.today_ip); set('jtTodayPv', d.today_pv); set('jtTotalPv', d.total_pv); set('jtOnline', d.online);
  }
  function load(){
    var x=new XMLHttpRequest();
    x.open('GET','/api.php?act=jitongWidget',true);
    x.onload=function(){try{var r=JSON.parse(x.responseText);if(r&&r.code==1) fill(r.data);}catch(e){}};
    x.send();
  }
  load();
  setInterval(load,30000);
})();
</script>
HTML;
}

function jitong_echo_preview_bar()
{
    if (!jitong_preview_enabled()) {
        return;
    }
    echo jitong_bar_html('preview');
}

function jitong_echo_footer_bar()
{
    if (!jitong_footer_enabled()) {
        return;
    }
    echo jitong_bar_html('footer');
}

function jitong_should_inject_page()
{
    $script = '';
    if (isset($_SERVER['SCRIPT_NAME'])) {
        $script = (string)$_SERVER['SCRIPT_NAME'];
    } elseif (isset($_SERVER['PHP_SELF'])) {
        $script = (string)$_SERVER['PHP_SELF'];
    }
    $script = str_replace('\\', '/', $script);
    if (preg_match('#/(admin|install)(/|$)#i', $script)) {
        return false;
    }
    $base = strtolower(basename($script));
    if (in_array($base, ['api.php', 'fun.ajax.php'], true)) {
        return false;
    }
    return true;
}

function jitong_looks_html($html)
{
    $trim = ltrim((string) $html);
    if ($trim === '' || $trim[0] === '{' || $trim[0] === '[') {
        return false;
    }
    if (stripos($html, '</body>') !== false || stripos($html, '</html>') !== false) {
        return true;
    }
    if (stripos($html, '<html') !== false || stripos($html, '<!DOCTYPE') !== false || stripos($html, '<head') !== false) {
        return true;
    }
    return false;
}

function jitong_inject_html($html)
{
    if (!is_string($html) || $html === '' || !jitong_looks_html($html)) {
        return $html;
    }
    $tags = '';
    if (strpos($html, 'data-jitong-tracker') === false) {
        $tags .= jitong_script_html();
    }
    if (
        jitong_preview_enabled()
        && strpos($html, 'id="jitongPreviewBar"') === false
        && strpos($html, 'jitong-preview.js') === false
    ) {
        $tags .= "\n" . jitong_preview_script_html();
    }
    if (
        jitong_footer_enabled()
        && strpos($html, 'id="jitongPreviewBar"') === false
        && strpos($html, 'jt-footer-bar') === false
    ) {
        $tags .= "\n" . jitong_bar_html('footer');
    }
    $tags = trim($tags);
    if ($tags === '') {
        return $html;
    }
    if (stripos($html, '</body>') !== false) {
        return preg_replace('/<\/body>/i', $tags . '</body>', $html, 1);
    }
    if (stripos($html, '</html>') !== false) {
        return preg_replace('/<\/html>/i', $tags . '</html>', $html, 1);
    }
    return $html . $tags;
}

function jitong_ob_inject($html)
{
    return jitong_inject_html($html);
}

function jitong_boot()
{
    if (!jitong_should_inject_page() || !jitong_enabled()) {
        return;
    }
    if (!headers_sent()) {
        ob_start('jitong_ob_inject');
    }
}

function jitong_on_order_pay(&$ctx)
{
    if (!jitong_enabled() || (int) jitong_conf('jitong_track_purchase', '1') !== 1) {
        return;
    }
    $tid = jitong_tracking_id();
    $collect = jitong_base();
    if ($tid === '' || $collect === '') {
        return;
    }
    $order = (isset($ctx['order']) && is_array($ctx['order'])) ? $ctx['order'] : [];
    $oid = '';
    if (isset($ctx['out_trade_no'])) {
        $oid = (string)$ctx['out_trade_no'];
    } elseif (isset($ctx['order_id'])) {
        $oid = (string)$ctx['order_id'];
    } elseif (isset($order['out_trade_no'])) {
        $oid = (string)$order['out_trade_no'];
    } elseif (isset($order['id'])) {
        $oid = (string)$order['id'];
    }
    $amount = 0;
    if (isset($ctx['amount'])) {
        $amount = (float)$ctx['amount'];
    } elseif (isset($order['price'])) {
        $amount = (float)$order['price'];
    } elseif (isset($order['money'])) {
        $amount = (float)$order['money'];
    }
    $url = $collect . '/api/collect?id=' . rawurlencode($tid);
    $payload = json_encode([
        'type' => 'custom',
        'name' => 'purchase',
        'url' => (isset($_SERVER['HTTP_HOST']) ? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . ((isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/'))) : ''),
        'data' => [
            'order_id' => $oid,
            'amount' => $amount,
            'currency' => 'CNY',
        ],
    ], JSON_UNESCAPED_UNICODE);
    jitong_http('POST', $url, ['Content-Type' => 'application/json'], $payload, 2);
}

function jitong_public_config()
{
    $key = jitong_api_key();
    $mask = '';
    if ($key !== '') {
        $mask = strlen($key) <= 8 ? 'jt_****' : (substr($key, 0, 6) . '****' . substr($key, -4));
    }
    return [
        'jitong_enable' => (int) jitong_conf('jitong_enable', '0'),
        'jitong_stats_base' => jitong_base(),
        'jitong_tracking_id' => jitong_tracking_id(),
        'jitong_api_key_set' => $key !== '',
        'jitong_api_key_mask' => $mask,
        'jitong_visitor' => jitong_conf('jitong_visitor', '') === 'persistent' ? 'persistent' : '',
        'jitong_widget' => jitong_conf('jitong_widget', 'none') ?: 'none',
        'jitong_track_purchase' => (int) jitong_conf('jitong_track_purchase', '1'),
    ];
}

function jitong_save_config($data)
{
    $map = [
        'jitong_enable' => isset($data['jitong_enable']) ? ((int) $data['jitong_enable'] === 1 ? '1' : '0') : null,
        'jitong_stats_base' => isset($data['jitong_stats_base']) ? jitong_trim_base($data['jitong_stats_base']) : null,
        'jitong_tracking_id' => isset($data['jitong_tracking_id']) ? trim((string) $data['jitong_tracking_id']) : null,
        'jitong_visitor' => array_key_exists('jitong_visitor', $data) ? (trim((string) $data['jitong_visitor']) === 'persistent' ? 'persistent' : '') : null,
        'jitong_widget' => isset($data['jitong_widget']) ? jitong_normalize_widget($data['jitong_widget']) : null,
        'jitong_track_purchase' => isset($data['jitong_track_purchase']) ? ((int) $data['jitong_track_purchase'] === 1 ? '1' : '0') : null,
    ];
    if (isset($data['jitong_api_key']) && trim((string) $data['jitong_api_key']) !== '') {
        $map['jitong_api_key'] = trim((string) $data['jitong_api_key']);
    }
    if ($map['jitong_stats_base'] !== null) {
        $map['jitong_collect_base'] = $map['jitong_stats_base'];
    }
    foreach ($map as $k => $v) {
        if ($v === null) {
            continue;
        }
        setConf($k, $v);
    }
}

function jitong_normalize_widget($v)
{
    $v = trim((string) $v);
    return in_array($v, ['none', 'preview', 'footer'], true) ? $v : 'none';
}

function jitong_fetch_stats($from = '', $to = '')
{
    $base = jitong_base();
    $key = jitong_api_key();
    if ($base === '') {
        return ['code' => -1, 'msg' => '请先填写极曈服务地址'];
    }
    if ($key === '') {
        return ['code' => -1, 'msg' => '请先填写统计私钥'];
    }
    $from = trim((string) $from);
    $to = trim((string) $to);
    if (($from === '') !== ($to === '')) {
        return ['code' => -1, 'msg' => '开始与结束时间必须成对填写'];
    }
    $q = '';
    if ($from !== '' && $to !== '') {
        $q = '?from=' . rawurlencode($from) . '&to=' . rawurlencode($to);
    }
    $url = $base . '/api/v1/open/site-stats' . $q;
    $res = jitong_http('GET', $url, ['X-API-Key' => $key], null, 15);
    if (!$res['ok']) {
        return ['code' => -1, 'msg' => '极曈接口请求失败：' . $res['error']];
    }
    if ((int) $res['http'] === 401) {
        return ['code' => -1, 'msg' => '私钥无效或已轮换'];
    }
    if ((int) $res['http'] === 400) {
        return ['code' => -1, 'msg' => '时间格式无法解析'];
    }
    if ((int) $res['http'] === 429) {
        return ['code' => -1, 'msg' => '请求频繁请稍后再试'];
    }
    $json = json_decode((string) $res['body'], true);
    if (!is_array($json)) {
        return ['code' => -1, 'msg' => '极曈返回无法解析（HTTP ' . $res['http'] . '）'];
    }
    if ((int) ((isset($json['code']) ? $json['code'] : 0)) !== 200) {
        $msg = trim((string) ((isset($json['msg']) ? $json['msg'] : '')));
        return ['code' => -1, 'msg' => $msg !== '' ? $msg : ('极曈接口错误 HTTP ' . $res['http'])];
    }
    return ['code' => 1, 'msg' => 'ok', 'data' => (isset($json['data']) ? $json['data'] : new stdClass())];
}

function jitong_handle_digest()
{
    global $conf;
    $raw = file_get_contents('php://input');
    $secret = trim((string) jitong_conf('jitong_webhook_secret', ''));
    $got = '';
    foreach (['HTTP_X_JITONG_WEBHOOK_SECRET', 'HTTP_X_JITONG_WEBHOOK'] as $h) {
        if (!empty($_SERVER[$h])) {
            $got = (string) $_SERVER[$h];
            break;
        }
    }
    if ($secret !== '' && !hash_equals($secret, $got)) {
        dies(-1, '摘要密钥无效');
    }
    $json = json_decode((string) $raw, true);
    if (!is_array($json) || empty($json['type'])) {
        dies(-1, '摘要内容无效');
    }
    $json['_received_at'] = date('Y-m-d H:i:s');
    setConf('jitong_last_digest', json_encode($json, JSON_UNESCAPED_UNICODE));
    $conf['jitong_last_digest'] = json_encode($json, JSON_UNESCAPED_UNICODE);
    dier(['code' => 1, 'msg' => 'ok']);
}
