<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 路由导航，解决每个模板之间的路径差异问题！
 * 这只是一个简单的例子，开发新模板时可以对照开发，系统内置的访问方式已经注释好
 */
switch ($_GET['p']) {
    case 'login':
        header("Location: /#/pages/index/login");
        break;
    case 'invite':
        $href = "Location: /#/pages/index/invite";
        if (!empty($_GET['code'])) {
            $href = "Location: /#/pages/index/invite?code=" . $_GET['code'];
        }
        header($href);
        break;
    case 'order':
        if ($_GET['username']) {
            $href = "Location: /#/pages/index/order?username=" . $_GET['username'];
        } else {
            $href = "Location: /#/pages/index/order";
        }
        header($href);
        break;
    case 'user':
        header("Location: /#/pages/index/user");
        break;
    case 'goods':
        header("Location: /#/pages/index/goods?id=" . $_GET['id']);
        break;
    default:
        header("Location: /");
        break;
}
