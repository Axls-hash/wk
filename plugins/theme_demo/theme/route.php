<?php
if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}
switch ((isset($_GET['p']) ? $_GET['p'] : '')) {
    case 'Goods':
        header('Location: /?mod=goods&gid=' . ((isset($_GET['gid']) ? $_GET['gid'] : '')));
        break;
    case 'Order':
        header('Location: /?mod=order');
        break;
    case 'User':
        header('Location: /user/');
        break;
    default:
        header('Location: /');
        break;
}
