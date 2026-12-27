<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 示例插件：hello_demo
 */
if (!defined('PLUGIN_LOADED')) {
    exit;
}

add_action('system.boot', function (&$ctx) {
    $msg = plugin_config('welcome_msg', 'Hello Plugin', 'hello_demo');
    $enableLog = plugin_config('enable_log', '1', 'hello_demo');
    if ((string)$enableLog === '1') {
        error_log('[hello_demo] boot: ' . $msg);
    }
    $ctx['hello_demo'] = $msg;
}, 100);

add_action('system.request', function (&$ctx) {
    // 全局网关：return false 可拦截本次请求（勿无条件拦截，以免锁死站点）
    // if (($ctx['act'] ?? '') === 'demo_block') {
    //     $ctx['error'] = '已被示例插件拦截';
    //     return false;
    // }
}, 100);

/**
 * 公开调度示例：
 * GET/POST api.php?act=plugin&plugin=hello_demo&action=ping
 */
add_filter('api.plugin.dispatch', function ($result, $ctx) {
    if (((isset($ctx['plugin']) ? $ctx['plugin'] : '')) !== 'hello_demo') {
        return $result;
    }
    $action = (string)((isset($ctx['action']) ? $ctx['action'] : ''));
    if ($action === 'ping') {
        return [
            'code' => 1,
            'msg' => 'pong',
            'data' => [
                'plugin' => 'hello_demo',
                'welcome' => plugin_config('welcome_msg', 'Hello Plugin', 'hello_demo'),
                'time' => date('Y-m-d H:i:s'),
                'uid' => (isset($ctx['uid']) ? $ctx['uid'] : 0),
            ],
        ];
    }
    // 未认领的 action 交还给链：保持 null → 接口提示无处理
    return $result;
}, 100);
