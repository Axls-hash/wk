<?php
if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}
if (!defined('PLUGIN_LOADED')) {
    exit;
}

/**
 * 模板插件入口：页面在 theme/，此处只挂可选钩子。
 */
add_filter('template.list.filter', function ($list, $ctx) {
    return is_array($list) ? $list : [];
}, 100);
