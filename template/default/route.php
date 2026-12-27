<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 路由导航，解决每个模板之间的路径差异问题！
 * 这只是一个简单的例子，开发新模板时可以对照开发，系统内置的访问方式已经注释好
 */
switch ($_GET['p']) {
    case 'invite':
        header("Location: /?mod=invite&code=" . $_GET['code']);
        break;
    case 'order':
        header("Location: /?mod=order");
        break;
    case 'user': //用户中心 /?mod=route&p=Order
        if ($_GET['username']) {
            header("Location: /user/?username=" . $_GET['username']);
        } else {
            header("Location: /user/");
        }
        break;
    case 'goods':
        header("Location: /?pt=" . $_GET['pt']);
        break;
    default:
        header("Location: /");
        break;
}
