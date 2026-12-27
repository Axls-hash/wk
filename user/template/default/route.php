<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 路由导航，解决每个模板之间的路径差异问题！
 * 这只是一个简单的例子，开发新模板时可以对照开发，系统内置的访问方式已经注释好
 */
switch ($_GET['p']) {
    case 'Order':
        header("Location: /?#/pages/index/product/order?tab=1");
        break;
    case 'User': //用户中心 /?mod=route&p=Order
        header("Location: /user/");
        break;
    case 'Goods':
        header("Location: /?#/pages/index/product/product?gid=" . $_GET['gid']);
        break;
    case 'invite':
        // 先设置 Cookie，再跳转
        if (isset($_GET['code'])) {
            setcookie(md5('invite_' . href()), $_GET['code'], time() + 3600 * 24 * 30, '/');
        }
        header("Location: /user?mod=invite&code=" . $_GET['code']);
        break;
    default:
        header("Location: /user");
        break;
}
