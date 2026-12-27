<?php

require_once __DIR__ . '/app/bootstrap.php';
use Medoo\DB\SQL;

include_once APP_ROOT . '/fun.ajax.php';
include_once APP_ROOT . '/main.php';
include_once APP_ROOT . '/admin/order/GoodsQeury.php';
global $Data, $conf, $DB, $date, $UserData, $userip, $isFz, $judge;

$apiAct = (isset($Data['act']) && is_string($Data['act'])) ? $Data['act'] : '';
// 货源订单操作与测试通知必须登录后使用，避免匿名调用
if (in_array($apiAct, ['upass', 'pause', 'second', 'testMessage'], true) && empty($UserData)) {
    dies(-1, '请先登录');
}

switch ($apiAct) {
    /**
     * 批量下单
     */
    case 'batchOrderAdd':
        HomeApi::batchOrderAdd($Data);
        break;
    //自定义接口
    case 'personalizar':
        HomeApi::personalizar($Data);
        break;
    case 'ProductMonitoring':
        GoodsQeury::ProductMonitoring();
        break;
    case 'PaymentWay':
        $epayFlags = class_exists('EpayPay') ? EpayPay::enabledMethodFlags(0) : ['wxpay' => 0, 'alipay' => 0, 'qqpay' => 0];
        $channels = [
            [
                'key' => 'wxpay',
                'name' => '微信支付',
                'code' => ((int) ((isset($conf['wxpay']) ? $conf['wxpay'] : 0)) === 1 && (int) $epayFlags['wxpay'] === 1) ? 1 : 0
            ],
            [
                'key' => 'alipay',
                'name' => '支付宝支付',
                'code' => ((int) ((isset($conf['alipay']) ? $conf['alipay'] : 0)) === 1 && (int) $epayFlags['alipay'] === 1) ? 1 : 0
            ],
            [
                'key' => 'qqpay',
                'name' => 'QQ支付',
                'code' => ((int) ((isset($conf['qqpay']) ? $conf['qqpay'] : 0)) === 1 && (int) $epayFlags['qqpay'] === 1) ? 1 : 0
            ],
            [
                'key' => 'money',
                'name' => '余额卡密',
                'code' => $conf['money']
            ],
            [
                'key' => 'type_money',
                'name' => '余额支付' . ($UserData ? '[' . $UserData['money'] . ']' : '[未登录]'),
                'code' => $conf['type_money'],
            ]
        ];
        if (function_exists('plugin_filter')) {
            $channels = plugin_filter('payment.channel.filter', $channels, [
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
                'amount' => 0,
            ]);
            if (!is_array($channels)) {
                $channels = [];
            }
        }
        dier([
            'code' => 1,
            'data' => $channels
        ]);
        break;
    case 'BatchOrderPrice':
        $Goods = $DB->get('goods', '*', ['id' => $Data['pt']]);
        if (empty($Goods)) {
            dier(['code' => -1, 'msg' => '下单商品不存在！']);
        }
        test(['list|批量下单参数', '', $Data]);
        $Price = 0;
        foreach ($Data['list'] as $key => $value) {
            $Price += calculatePrice($Goods, $value, $conf);
        }
        dier(['code' => 1, 'data' => $Price]);
        break;
    case 'OrderPrice':
        $Goods = $DB->get('goods', '*', ['id' => $Data['pt']]);
        if (empty($Goods)) {
            dier(['code' => -1, 'msg' => '下单商品不存在！']);
        }
        test(['kcname|课程名称', 'user|下单账号', 'pass|下单密码', 'pt|下单商品'], '', $Data);
        $Price = calculatePrice($Goods, $Data, $conf);
        dier(['code' => 1, 'data' => $Price]);
        break;
    case 'getRecords':
        $SQL = ['OR' => ['keys' => md5(userip())]];
        if ($UserData) {
            $SQL['OR']['uid'] = $UserData['id'];
        }
        $SQL['ORDER'] = ['addtime' => 'DESC'];
        $Res = $DB->select('query_log', 'value', $SQL);
        dier(['code' => 1, 'data' => $Res]);
        break;
    case 'GetView':
        test(['key|选择模板'], '', $Data);
        $tplKey = (string) ((isset($Data['key']) ? $Data['key'] : ''));
        if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $tplKey)) {
            dies(-1, '参数错误');
        }
        $kind = (((isset($Data['ViewType']) ? $Data['ViewType'] : '')) == 'home') ? 'home' : 'user';
        $dir = function_exists('resolveTemplateFolder')
            ? resolveTemplateFolder($tplKey, $kind)
            : (($kind === 'home'
                ? $_SERVER['DOCUMENT_ROOT'] . '/template/' . $tplKey
                : $_SERVER['DOCUMENT_ROOT'] . '/user/template/' . $tplKey));
        $cfgPath = rtrim($dir, '/\\') . '/' . md5('config') . '.php';
        $Res = null;
        if (is_file($cfgPath)) {
            $Res = json_decode((string) @file_get_contents($cfgPath), true);
        }

        dier(['code' => 1, 'data' => $Res, 'msg' => '获取成功']);
        break;
    case 'getConfig':
        if (!function_exists('isAdminJwtLogin') || !isAdminJwtLogin()) {
            dies(-1, '无权访问');
        }
        $paths = "/admin/" . md5(GlobalHelper::xiaochu_en(href() . '_sqDate', md5(href()))) . '.php';
        $d = GlobalHelper::encryptedFile(1, 1, $paths);
        dier($d);
        break;
    //修改密码
    case 'upass':
        GlobalHelper::sourceApiAction($Data, 'upass', '订单改密', ['id', 'pass', 'aid']);
        break;
    //暂停订单
    case 'pause':
        GlobalHelper::sourceApiAction($Data, 'pause', '订单暂停', ['id|e', 'aid|e']);
        break;
    //秒刷
    case 'second':
        GlobalHelper::sourceApiAction($Data, 'second', '订单秒刷', ['id|e', 'aid|e']);
        break;
    case 'jitongDigest':
        jitong_handle_digest();
        break;
    case 'jitongWidget':
        dier(jitong_fetch_widget());
        break;
    case 'UserData':
        global $PayTypeList;
        dier(['code' => 1, 'pay_type' => $PayTypeList, 'data' => login_data::user_data()]);
        break;
    case 'inform':
        dier([
            'code' => 1,
            'user' => $UserData,
            'data' => [
                'qd_code' => $conf['qd_code'],
                'tx_fee' => $conf['tx_fee'],
                'sub_price' => $conf['sub_price'],
                'sub_price_code' => (int) $conf['sub_price_code'],
                'sub_domain' => $conf['sub_domain'],
                'sub_grade' => $conf['sub_grade'],
                'is_sub' => $conf['is_sub'],
                'userAlert' => $conf['userAlert'],
                'code' => $_COOKIE[md5('invite_' . href())],
                'title' => $conf['title'],
                'content' => $conf['content'],
                'orderAlert' => $conf['orderAlert'],
                'topDocs' => $conf['topDocs'],
                'pay_card_url' => $conf['pay_card_url'],
                'userLoginAlert' => $conf['userLoginAlert'],
                'is_reg' => $conf['is_reg'],
                'classCode' => $conf['classCode'],
                'priceType' => $conf['priceType'], //加价方式
                'addNum' => $conf['addNum'], //加价金额
                'filter_id' => $conf['filter_id'], //过滤ID
            ],
            'msg' => '查询成功'
        ]);
        break;
    case 'OrderAdd':
        test(['token|e'], '', $Data);
        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "token验证失败！");
        }
        if (is_auth()) {
            dies(-1, "高级版专享功能！");
        }

        // 使用缓存系统获取锁
        $lockKey = 'order_monitor_lock';
        $lockExpireTime = 600; // 锁过期时间：10分钟

        // 尝试获取锁信息
        $lockData = fileSession::getUserCache($lockKey, 2);

        if ($lockData !== false) {
            // 锁存在，检查是否过期
            $lockInfo = $lockData;
            $lockStartTime = (isset($lockInfo['start_time']) ? $lockInfo['start_time'] : 0);
            $lockPid = (isset($lockInfo['pid']) ? $lockInfo['pid'] : 'unknown');
            $remainingTime = $lockExpireTime - (time() - $lockStartTime);

            if ($remainingTime > 0) {
                error_log("订单监控任务已在运行中，进程ID: {$lockPid}，剩余锁定时间: {$remainingTime}秒");
                die("监控任务正在执行中（进程: {$lockPid}），请稍后再试！剩余时间: {$remainingTime}秒");
            } else {
                // 锁已过期，清除旧锁
                fileSession::deleteUserCache($lockKey, 2);
                error_log("清除过期的订单处理锁，进程ID: {$lockPid}，已过期: " . (time() - $lockStartTime) . "秒");
            }
        }

        // 创建新锁
        $lockInfo = [
            'start_time' => time(),
            'start_datetime' => date('Y-m-d H:i:s'),
            'pid' => getmypid(),
            'expire_time' => $lockExpireTime
        ];

        if (!fileSession::addUserCache($lockKey, $lockInfo, $lockExpireTime, 2)) {
            error_log("无法创建订单监控锁缓存，请检查缓存目录权限");
            die("无法创建监控锁文件，请检查目录权限！");
        }

        error_log("成功创建订单监控锁，进程ID: " . getmypid() . "，开始时间: " . date('Y-m-d H:i:s'));

        // 注册关闭函数，确保脚本结束时删除锁
        register_shutdown_function(function () use ($lockKey) {
            if (fileSession::deleteUserCache($lockKey, 2)) {
                error_log("脚本结束时自动清除订单监控锁");
            }
        });

        $success_count = 0;
        $fail_count = 0;
        $processed_ids = [];
        try {
            error_log("开始处理未完成订单，时间: " . date('Y-m-d H:i:s'));
            $OrderList = $DB->select('order', '*', [
                'sh' => 0,
                'gl' => 0,
                'code' => 0,
                'status' => 1,
                'LIMIT' => [0, 5],
                'ORDER' => ['id' => 'ASC']
            ]);

            if (empty($OrderList)) {
                fileSession::deleteUserCache($lockKey, 2);
                error_log("没有需要处理的订单，释放锁");
                die("没有需要处理的订单，执行SQL：" . $DB->log()[0]);
            }

            error_log("找到 " . count($OrderList) . " 条待处理订单");
            foreach ($OrderList as $Order) {
                $processed_ids[] = $Order['id'];
                try {
                    error_log("处理订单：ID={$Order['id']}，订单号={$Order['out_trade_no']}");

                    $PayData = json_decode($Order['data'], TRUE);
                    if (empty($PayData)) {
                        $DB->update('order', [
                            'gl' => 1,
                            'msg' => '订单数据解析失败：' . json_last_error_msg()
                        ], ['id' => $Order['id']]);

                        $fail_count++;
                        echo "订单({$Order['out_trade_no']})数据解析失败！已打上过滤标签！\n";
                        error_log("订单({$Order['out_trade_no']})数据解析失败：" . json_last_error_msg());
                        continue;
                    }

                    // 使用缓存文件锁保证同一订单不会被重复处理
                    $orderLockKey = 'order_processing_' . $Order['id'];
                    $orderLockExpire = 300; // 单个订单锁定5分钟

                    // 检查订单是否正在被处理
                    $orderLockData = fileSession::getUserCache($orderLockKey, 2);
                    if ($orderLockData !== false) {
                        $orderLockStartTime = (isset($orderLockData['start_time']) ? $orderLockData['start_time'] : 0);
                        $orderLockPid = (isset($orderLockData['pid']) ? $orderLockData['pid'] : 'unknown');
                        $orderRemainingTime = $orderLockExpire - (time() - $orderLockStartTime);

                        if ($orderRemainingTime > 0) {
                            echo "订单({$Order['out_trade_no']})正在被处理中（进程: {$orderLockPid}），跳过\n";
                            error_log("订单({$Order['out_trade_no']})正在被处理中，进程ID: {$orderLockPid}");
                            continue;
                        } else {
                            // 订单锁已过期，清除
                            fileSession::deleteUserCache($orderLockKey, 2);
                            error_log("清除过期的订单锁，订单ID: {$Order['id']}");
                        }
                    }

                    // 再次检查订单状态（双重检查）
                    $latestOrderStatus = $DB->get('order', ['code', 'gl', 'id'], [
                        'id' => $Order['id']
                    ]);

                    if (!$latestOrderStatus || $latestOrderStatus['code'] == 1 || $latestOrderStatus['gl'] != 0) {
                        echo "订单({$Order['out_trade_no']})状态已变更，跳过处理\n";
                        error_log("订单({$Order['out_trade_no']})状态已变更，跳过处理");
                        continue;
                    }

                    // 创建订单处理锁
                    $orderLockInfo = [
                        'start_time' => time(),
                        'start_datetime' => date('Y-m-d H:i:s'),
                        'pid' => getmypid(),
                        'order_id' => $Order['id'],
                        'order_no' => $Order['out_trade_no']
                    ];

                    if (!fileSession::addUserCache($orderLockKey, $orderLockInfo, $orderLockExpire, 2)) {
                        error_log("无法为订单 {$Order['id']} 创建处理锁");
                        echo "订单({$Order['out_trade_no']})无法创建处理锁，跳过\n";
                        continue;
                    }

                    // 标记订单为处理中状态
                    $updateResult = $DB->update('order', [
                        'gl' => 3,
                        'endtime' => date('Y-m-d H:i:s')
                    ], [
                        'id' => $Order['id'],
                        'gl' => 0 // 确保只更新状态为0的订单
                    ]);

                    // 检查是否成功更新了行
                    if ($updateResult->rowCount() == 0) {
                        // 释放订单锁
                        fileSession::deleteUserCache($orderLockKey, 2);
                        echo "订单({$Order['out_trade_no']})无法标记为处理中，可能已被其他进程处理\n";
                        error_log("订单({$Order['out_trade_no']})无法标记为处理中，可能已被其他进程处理");
                        continue;
                    }

                    error_log("成功锁定订单 {$Order['id']}，进程ID: " . getmypid());

                    // 调用订单处理函数
                    $Res = addOrder($Order, $Order['out_trade_no'], 2);

                    if ($Res['code'] != 1) {
                        $DB->update('order', [
                            'gl' => 1,
                            'msg' => $Res['msg']
                        ], ['id' => $Order['id']]);

                        $fail_count++;
                        echo "订单({$Order['out_trade_no']})提交失败！已打上过滤标签！订单ID：({$Order['id']})，响应内容：{$Res['msg']}\n";
                        error_log("订单({$Order['out_trade_no']})提交失败：{$Res['msg']}");
                    } else {
                        $success_count++;
                        $DB->update('order', [
                            'gl' => 2,
                            'msg' => $Res['msg']
                        ], ['id' => $Order['id']]);

                        echo "订单({$Order['out_trade_no']})提交成功！订单ID：({$Order['id']})\n";
                        error_log("订单({$Order['out_trade_no']})提交成功");
                    }

                    // 处理完成后释放订单锁
                    fileSession::deleteUserCache($orderLockKey, 2);
                    error_log("释放订单 {$Order['id']} 的处理锁");
                } catch (\Throwable $e) {
                    $errorMsg = '处理异常: ' . $e->getMessage() . ' 在 ' . $e->getFile() . ' 行 ' . $e->getLine();
                    $DB->update('order', ['gl' => 1, 'msg' => $errorMsg], ['id' => $Order['id']]);

                    $fail_count++;
                    echo "处理订单({$Order['out_trade_no']})时发生异常：{$e->getMessage()}\n";
                    error_log("处理订单异常：" . $errorMsg);

                    // 异常时也要释放订单锁
                    if (isset($orderLockKey)) {
                        fileSession::deleteUserCache($orderLockKey, 2);
                        error_log("异常情况下释放订单 {$Order['id']} 的处理锁");
                    }
                }
                sleep(2);
            }
        } catch (\Throwable $e) {
            $errorMsg = "\n监控过程发生错误: " . $e->getMessage() . ' 在 ' . $e->getFile() . ' 行 ' . $e->getLine();
            error_log($errorMsg);

            // 释放监控主锁
            fileSession::deleteUserCache($lockKey, 2);
            error_log("异常情况下释放订单监控主锁");

            // 重置处理中的订单状态
            if (!empty($processed_ids)) {
                try {
                    $DB->update(
                        'order',
                        ['gl' => 0, 'msg' => '监控过程中断，需重新处理'],
                        ['id' => $processed_ids, 'gl' => 3]
                    );
                    error_log("已重置处理中的订单状态，ID: " . implode(',', $processed_ids));

                    // 清除这些订单的处理锁
                    foreach ($processed_ids as $orderId) {
                        fileSession::deleteUserCache('order_processing_' . $orderId, 2);
                    }
                    error_log("已清除 " . count($processed_ids) . " 个订单的处理锁");
                } catch (\Throwable $e2) {
                    error_log("重置订单状态失败: " . $e2->getMessage());
                }
            }
            die($errorMsg);
        }

        $completionMsg = "\n监控完成，成功: {$success_count}，失败: {$fail_count}，时间: " . date('Y-m-d H:i:s');
        error_log($completionMsg);

        // 正常完成时释放监控主锁
        fileSession::deleteUserCache($lockKey, 2);
        error_log("订单监控正常完成，释放主锁");

        die($completionMsg);
        break;
    //订单状态监控
    case 'api_status':
        test(['token|e'], '', $Data);
        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "token验证失败！");
        }


        if (is_auth()) {
            dies(-1, "高级版专享功能！");
        }


        try {
            if (empty($conf['str_date'])) {
                dies(-1, "未设置过滤日期，请在设置里配置！");
            }
            $datePattern = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';
            if (!preg_match($datePattern, $conf['str_date'])) {
                dies(-1, "日期格式不正确，请重新设置！！");
            }
            $error = [];
            $success = [];
            $push = [];  // 初始化push数组

            // 读取已处理订单ID
            try {
                $ids = HomeApi::logs(1, 1, '/admin/ids.json');
                if (empty($ids) || !is_array($ids)) {
                    $ids = [];
                }
            } catch (Exception $e) {
                $ids = [];
                $error[] = "读取订单ID缓存失败：" . $e->getMessage();
            }

            // 查询待监控订单
            try {
                $SQL = ['code' => 1, 'addtime[>]' => $conf['str_date'], 'state' => 0, 'LIMIT' => (isset($Data['limit']) ? $Data['limit'] : 2)];
                if (count($ids) > 0) {
                    $SQL['id[!]'] = $ids;
                }
                $Res = $DB->select('order', '*', $SQL);

                if (count($Res) == 0) {
                    HomeApi::logs("[]", 0, '/admin/ids.json');
                    dies(1, "此轮监控完毕，即将开启下一轮！");
                }
            } catch (Exception $e) {
                dier(['code' => -1, 'msg' => '数据库查询失败：' . $e->getMessage()]);
            }
            foreach ($Res as $k) {
                try {
                    $ids[] = $k['id'];

                    // 验证订单数据完整性
                    if (empty($k['id']) || empty($k['pt'])) {
                        $error[] = "订单数据不完整，订单ID：" . ((isset($k['id']) ? $k['id'] : '未知'));
                        continue;
                    }

                    // 获取商品信息
                    $Goods = $DB->get('goods', '*', ['id' => $k['pt']]);
                    if (empty($Goods)) {
                        $error[] = "订单ID【{$k['id']}】商品ID【{$k['pt']}】不存在！";
                        continue;
                    }

                    // 解析订单数据JSON
                    $data = json_decode($k['data'], TRUE);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $error[] = "订单ID【{$k['id']}】数据解析失败：" . json_last_error_msg();
                        continue;
                    }
                    if (!is_array($data)) {
                        $data = [];
                    }
                    // 确保必要的数组键存在
                    if (!isset($data['kcname_status'])) {
                        $data['kcname_status'] = [];
                    }

                    // 获取货源信息
                    $aid = $DB->get('goods', 'aid', ['id' => $k['pt']]);
                    if (empty($aid)) {
                        $error[] = "订单ID【{$k['id']}】商品ID【{$k['pt']}】未关联货源（已标记）";
                        $DB->update('order', ['state' => 1], ['id' => $k['id']]);
                        continue;
                    }

                    $Hy = $DB->get('url', '*', ['id' => $aid]);
                    if (empty($Hy)) {
                        $error[] = "订单ID【{$k['id']}】商品ID【{$k['pt']}】货源不存在（已标记）";
                        $DB->update('order', ['state' => 1], ['id' => $k['id']]);
                        continue;
                    }

                    // 获取输入值
                    $InputValue = getInputValue($Goods, $k);
                    if (empty($InputValue) || !isset($InputValue['user']) || !isset($InputValue['kcname'])) {
                        $error[] = "订单ID【{$k['id']}】获取输入参数失败";
                        continue;
                    }

                    // 调用接口查询订单状态
                    include_once __DIR__ . '/includes/router.php';
                    $router = new Router();
                    $Data = [];
                    $Data['user'] = $InputValue['user'];
                    $Data['controller'] = 'Query';
                    $Data['processor'] = $Hy['class_name'];
                    $Data['logs'] = 'no';

                    $Ret = $router->callErjiuAdmin($Data, $Hy);

                    // 验证接口返回
                    if (empty($Ret)) {
                        $error[] = "订单ID【{$k['id']}】接口返回为空";
                        continue;
                    }
                    if (!is_array($Ret)) {
                        $error[] = "订单ID【{$k['id']}】接口返回格式错误";
                        continue;
                    }

                    if (isset($Ret['code']) && $Ret['code'] == 1) {
                        // 验证返回数据完整性
                        if (!isset($Ret['data']) || !is_array($Ret['data'])) {
                            $error[] = "订单ID【{$k['id']}】接口返回data字段无效";
                            continue;
                        }

                        $kcname = explode(",", $InputValue['kcname']);
                        $num = 0;
                        $push2 = [];

                        foreach ($Ret['data'] as $v) {
                            // 验证必要字段
                            if (!isset($v['kcname']) || !isset($v['status'])) {
                                continue;
                            }

                            if (in_array($v['kcname'], $kcname)) {
                                $isNotified = isset($data['kcname_status'][$v['kcname']]) && $data['kcname_status'][$v['kcname']] == 1;

                                if (in_array($v['status'], ['失败', '已完成', '异常', '已取消', '已退款']) && !$isNotified) {
                                    $remarks = isset($v['remarks']) ? $v['remarks'] : '无';
                                    $push2[] = "您的下单的课程：【{$v['kcname']}】【{$v['status']}】备注：【{$remarks}】";
                                    $num++;
                                    $data['kcname_status'][$v['kcname']] = 1;

                                    $vid = isset($v['id']) ? $v['id'] : '未知';
                                    $msg = "本地订单id：{$k['id']}，货源订单id：{$vid}，课程：{$v['kcname']}，状态：{$v['status']}";
                                    if (empty($data['qq'])) {
                                        $msg .= "，用户未填写通知链接，无法通知！";
                                    } else {
                                        $msg .= "，通知链接：" . $data['qq'];
                                    }
                                    $success[] = $msg;
                                } else if ($isNotified) {
                                    $num++;
                                    $vid = isset($v['id']) ? $v['id'] : '未知';
                                    $success[] = "本地订单id：{$k['id']}，货源订单id：{$vid}，课程：{$v['kcname']}，状态：{$v['status']}，已通知过，过滤数据！";
                                } else if (!in_array($v['status'], ['失败', '已完成', '异常', '已取消', '已退款'])) {
                                    $vid = isset($v['id']) ? $v['id'] : '未知';
                                    $error[] = "本地订单id：{$k['id']}，货源订单id：{$vid}，课程：{$v['kcname']}，状态：{$v['status']}，未达到通知条件，已被过滤！";
                                }
                            } else {
                                $num++;
                                $data['kcname_status'][$v['kcname']] = 1;
                                $vid = isset($v['id']) ? $v['id'] : '未知';
                                $error[] = "本地订单id：{$k['id']}，货源订单id：{$vid}，课程：{$v['kcname']}，状态：{$v['status']}，失败原因：该课程未在本地找到相关记录！";
                            }
                        }
                        if (count($push2) > 0) {
                            $push[] = [
                                'qq' => (isset($data['qq']) ? $data['qq'] : ''),
                                'content' => join("<br/>", $push2),
                                'notificationType' => (isset($data['notificationType']) ? $data['notificationType'] : ''),
                                'notificationParam' => (isset($data['notificationParam']) ? $data['notificationParam'] : ''),
                                'order_id' => $k['id']  // 保存订单ID供后续使用
                            ];
                        }
                        // 更新订单数据
                        if ($num > 0) {
                            try {
                                $DB->update("order", ['data' => json_encode($data, JSON_UNESCAPED_UNICODE)], ['id' => $k['id']]);
                            } catch (Exception $e) {
                                $error[] = "订单ID【{$k['id']}】更新数据失败：" . $e->getMessage();
                            }
                        }

                        // 标记订单完成
                        if ($num >= count($kcname)) {
                            try {
                                $DB->update('order', ['state' => 1], ['id' => $k['id']]);
                            } catch (Exception $e) {
                                $error[] = "订单ID【{$k['id']}】标记完成失败：" . $e->getMessage();
                            }
                        }
                    } else {
                        $retMsg = isset($Ret['msg']) ? $Ret['msg'] : json_encode($Ret);
                        $error[] = "订单ID【{$k['id']}】错误信息：{$retMsg}";
                    }
                } catch (Exception $e) {
                    // 捕获单个订单处理过程中的异常
                    $error[] = "订单ID【" . ((isset($k['id']) ? $k['id'] : '未知')) . "】处理异常：" . $e->getMessage();
                }
            }
            // 保存已处理订单ID
            try {
                HomeApi::logs(json_encode($ids), 0, '/admin/ids.json');
            } catch (Exception $e) {
                $error[] = "保存订单ID缓存失败：" . $e->getMessage();
            }

            // 发送通知
            foreach ($push as $k) {
                try {
                    if (!empty($k['content']) && !empty($k['notificationParam']) && !empty($k['notificationType'])) {
                        switch ($k['notificationType']) {
                            case 'email':
                                try {
                                    pushMail(['作业通知【重要】', $k['content']], 1, $k['notificationParam']);
                                } catch (Exception $e) {
                                    $error[] = "订单ID【" . ((isset($k['order_id']) ? $k['order_id'] : '未知')) . "】邮件发送失败：" . $e->getMessage();
                                }
                                break;
                            case 'wxpush':
                                try {
                                    wxpush($k['notificationParam'], '作业通知【重要】', $k['content']);
                                } catch (Exception $e) {
                                    $error[] = "订单ID【" . ((isset($k['order_id']) ? $k['order_id'] : '未知')) . "】微信推送失败：" . $e->getMessage();
                                }
                                break;
                            default:
                                $error[] = "订单ID【" . ((isset($k['order_id']) ? $k['order_id'] : '未知')) . "】通知类型不支持：" . $k['notificationType'];
                                break;
                        }
                    }
                } catch (Exception $e) {
                    $error[] = "订单ID【" . ((isset($k['order_id']) ? $k['order_id'] : '未知')) . "】发送通知异常：" . $e->getMessage();
                }
            }
            dier(['code' => 1, 'success' => $success, 'error' => $error, 'msg' => "监控成功"]);
        } catch (Exception $e) {
            // 捕获所有未处理的异常，确保返回有意义的错误信息
            dier(['code' => -1, 'msg' => '监控系统异常：' . $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
        }
        break;
    case 'getPay2':
        $Order = $DB->get('order', '*', ['out_trade_no' => $Data['out_trade_no']]);
        if (empty($Order)) {
            dies(-1, "订单不存在");
        }
        if ($Order['sh'] == 1) {
            dies(-1, "审核订单无需验证！");
        }
        $PayData = $DB->get('payment_interface', '*', ['id' => $Order['pid']]);
        if (!$PayData) {
            dies(-1, "支付方式不存在！");
        }
        dies(-1, "到账请等待支付通知或使用补单，轮询只查本站订单");
        break;
    case 'tongbu':
        HomeApi::jindu($Data);
        break;
    case 'getPay':
        if (empty($Data['out_trade_no'])) {
            dies(-1, "缺少订单号！");
        }
        if (empty($Data['type']) || $Data['type'] == 1) {
            $row = $DB->get('order', ['status'], ['out_trade_no' => $Data['out_trade_no']]);
            if (!$row) {
                dies(-1, '订单不存在');
            }
            if ((int) $row['status'] === 1) {
                dies(1, '订单支付成功');
            }
            dies(-1, '等待支付');
        }
        $row = $DB->get('pay_money', ['code'], ['out_trade_no' => $Data['out_trade_no']]);
        if (!$row) {
            dies(-1, '订单不存在');
        }
        if ((int) $row['code'] === 1) {
            dies(1, '订单支付成功');
        }
        dies(-1, '等待支付');
        break;
    case 'add2':
        HomeApi::add2($Data);
        break;
    case 'user_add':
        test(['uid|e', 'key|e', 'pt|e', 'kcname|e'], '', $Data);
        $UserData = api_getUser();

        if (is_auth()) {
            //获取当天所有订单数量（从当天00:00:00开始统计）
            $today_start = date('Y-m-d 00:00:00');
            $today_end = date('Y-m-d 23:59:59');
            $Count = $DB->count('order', [
                'addtime[>=]' => $today_start,
                'addtime[<=]' => $today_end
            ]);
            if ($Count >= 100) {
                dies(-1, "当天下单数量已达上限（{$Count}/100），无法下单！");
            }
        }
        //获取商品
        $Goods = $DB->get('goods', '*', ['code' => 1, 'id' => $Data['pt']]);
        if (!$Goods) {
            dies(-1, "商品不存在或已下架！");
        }

        // 提前获取订单输入值，用于计算份数和检查免费商品限制
        $DataRes = setOrder($Data);
        $orderNum = calculateOrderNum($Goods, $DataRes['input']);

        // 检查是否为免费商品（传入本次订单份数）
        $freeGoodsCheck = checkFreeGoodsClaim($Data['pt'], $orderNum);
        if ($freeGoodsCheck['is_free']) {
            // 是免费商品
            if (!$freeGoodsCheck['status']) {
                // 已经领取过或份数超限
                dies(-1, $freeGoodsCheck['msg']);
            }
            // 可以领取，价格设为0
            $Price = 0;
        } else {
            // 正常商品，计算价格
            $Price = calculatePrice($Goods, $Data, $conf);
        }

        if ($Price > $UserData['money']) {
            dies(-1, "需要金额：{$Price}，账户剩余金额：{$UserData['money']}，请先充值！");
        }
        $order_no = date('YmdHis') . time();
        $Data['pay_type'] = 'type_money';
        $orderData = [
            'name' => $Goods['name'],
            'pt' => $Data['pt'],
            'user' => $Data['user'],
            'out_trade_no' => $order_no,
            'addtime' => date('Y-m-d H:i:s'),
            'code' => 0,
            'status' => 0,
            'num' => $orderNum,
            'ip' => userip(),
            'uid' => '',
            'value' => json_encode($DataRes['input']),
            'data' => json_encode($Data),
            'price' => sprintf("%.2f", round($Price, 2))
        ];
        $orderData['uid'] = $UserData['id'];
        if ($judge) {
            $orderData['mid'] = $judge['id'];
        }
        $DB->insert('order', $orderData);
        $id = $DB->id();

        // 如果是免费商品，记录领取
        if ($freeGoodsCheck['is_free'] && $freeGoodsCheck['status']) {
            recordFreeGoodsClaim($Data['pt'], $id, $Goods['name'], $order_no);
        }

        $Msg = "订单创建成功！";

        // 只有非免费商品才扣钱
        if ($Price > 0) {
            $DB->update('user', ['money[-]' => $Price], ['id' => $UserData['id']]);
            userlog(
                '对接下单', $Msg . '。消费前余额：' . $UserData['money'] . '，消费后余额：' . ($UserData['money'] - $Price),
                -$Price, $UserData['id']
            );
        } else {
            userlog('免费商品领取', "成功领取免费商品【{$Goods['name']}】，订单编号：{$order_no}", 0, $UserData['id']);
        }

        $resultMsg = $Price > 0 ? "订单创建成功，订单编号：{$order_no}，消费金额：{$Price}" : "恭喜您！成功领取免费商品【{$Goods['name']}】，订单编号：{$order_no}";
        dier(['code' => 1, 'msg' => $resultMsg, 'money' => ($UserData['money'] - $Price), 'id' => $id]);
        break;
    case 'api_add':
        test(['token|e', 'pt|e'], '', $Data);
        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "token验证失败！");
        }
        unset($Data['act'], $Data['token']);

        if (is_auth()) {
            //获取当天所有订单数量（从当天00:00:00开始统计）
            $today_start = date('Y-m-d 00:00:00');
            $today_end = date('Y-m-d 23:59:59');
            $Count = $DB->count('order', [
                'addtime[>=]' => $today_start,
                'addtime[<=]' => $today_end
            ]);
            if ($Count >= 100) {
                dies(-1, "当天下单数量已达上限（{$Count}/100），无法下单！");
            }
        }
        $OrderData = setOrder($Data);
        $Order = $DB->get('order', '*', ['user' => $OrderData['input'][1]]);
        if ($Order['code'] != 1 && $Order) {
            dies(-1, "该账号已有订单还未处理，请勿重复提交！");
        }

        if (empty($Data[2])) {
            $Data[2] = "";
        }
        if (empty($Data[0])) {
            $Data[0] = "自动识别";
        }
        unset($Data['keys']);

        $Goods = $DB->get('goods', '*', ['id' => $Data['pt']]);
        if (!$Goods) {
            dies(-1, '商品不存在！');
        }
        $order_no = (date('YmdHis') . time());

        $Data['pay'] = 'api';

        $Da = [
            'name' => $Goods['name'],
            'user' => $Data['user'],
            'out_trade_no' => $order_no,
            'addtime' => date('Y-m-d H:i:s'),
            'code' => 0,
            'status' => 1,
            'data' => json_encode($Data),
            'price' => 0,
            'value' => json_encode($OrderData['input'])
        ];
        if ($judge) {
            $Da['mid'] = $judge['id'];
        }
        $Res = $DB->insert('order', $Da)->rowCount();
        dies(1, "订单创建成功！");
        break;
    case 'PriceMonitoring':
        GoodsQeury::PriceMonitoring();
        break;
    case 'shenhe':
        if ($conf['examine'] != 1) {
            dies(-1, "功能未开启");
        }
        $checkKeys = isset($conf['keys']) ? (string) $conf['keys'] : '';
        $inputKeys = (isset($Data['keys']) && is_scalar($Data['keys'])) ? (string) $Data['keys'] : '';
        if ($checkKeys === '' || $inputKeys === '' || !hash_equals($checkKeys, $inputKeys)) {
            dies(-1, "密钥错误");
        }

        unset($Data['act'], $Data['keys']);



        if (is_auth()) {
            //获取当天所有订单数量（从当天00:00:00开始统计）
            $today_start = date('Y-m-d 00:00:00');
            $today_end = date('Y-m-d 23:59:59');
            $Count = $DB->count('order', [
                'addtime[>=]' => $today_start,
                'addtime[<=]' => $today_end
            ]);
            if ($Count >= 100) {
                dies(-1, "当天下单数量已达上限（{$Count}/100），无法下单！");
            }
        }

        $OrderData = setOrder($Data);
        //根据第2个输入框获取同账户下是否有其他课程未处理
        $Order = $DB->get('order', '*', ['sh' => 1, 'sh_code' => 0, 'user' => $Data[1]]);
        if ($Order) {
            dies(-1, "该账号已有订单还未处理，请勿重复提交！");
        }
        if (empty($Data[3])) {
            $Data[3] = "";
        }
        if (empty($Data[0])) {
            $Data[0] = "自动识别";
        }
        unset($Data['keys']);
        $order_no = date('YmdHis') . time();
        $Data['pay'] = "shenhe";

        $Goods = $DB->get('goods', '*', ['id' => $Data['pt']]);
        if (!$Goods) {
            dies(-1, '商品不存在！');
        }
        $SQL = [
            'name' => $Goods['name'],
            'ip' => userip(),
            'status' => 1,
            'sh' => 1,
            'price' => 0,
            'out_trade_no' => $order_no,
            'pt' => $Data['pt'],
            'addtime' => date('Y-m-d H:i:s'),
            'user' => $Data[1],
            'data' => json_encode($Data),
            'value' => json_encode($OrderData['input'])
        ];
        if ($judge) {
            $SQL['mid'] = $judge['id'];
        }
        $Res = $DB->insert('order', $SQL);
        if ($Res) {
            if ($conf['mail_code'] == 1 || $conf['chanify_code'] == 1) {
                ob_end_clean();
                ob_start();
                set_time_limit(0);
                ignore_user_abort(true);
                echo json_encode(['code' => 1, 'msg' => "提交成功，请耐心等待处理！"]);
                ob_end_flush();
                flush();
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                } else {
                    session_write_close();
                    usleep(1000);
                }
                push_(['精简网课 - 网课审核通知', "您的网站有一条新的审核交单需要处理！"]);
                exit;
            }
            dies(1, "提交成功，请耐心等待处理！");
        } else {
            dies(-1, "文件创建失败！");
        }
        break;
    case 'getclass':
        // 检测是否是分站访问，获取下架商品ID列表
        $delistedGoodsIds = [];
        if ($judge && isset($judge['sub_data']['delisted_product'])) {
            $delistedProduct = $judge['sub_data']['delisted_product'];
            foreach ($delistedProduct as $key => $value) {
                // 键格式：gid_商品ID，值：1=上架，其他=下架
                if (strpos($key, 'gid_') === 0 && $value != 1) {
                    $goodsId = intval(str_replace('gid_', '', $key));
                    if ($goodsId > 0) {
                        $delistedGoodsIds[] = $goodsId;
                    }
                }
            }
        }

        // 构建查询条件，排除分站下架的商品
        $goodsWhere = ['code' => 1, 'ORDER' => ['sort' => obj_default('sort', 'DESC')]];
        if (!empty($delistedGoodsIds)) {
            $goodsWhere['id[!]'] = $delistedGoodsIds;
        }

        $Con = $DB->select('goods', '*', $goodsWhere);
        foreach ($Con as $k => $v) {
            $Con[$k]['cid'] = $v['id'];
            unset($Con[$k]['id']);
        }
        $list2 = add_price($Con);
        if (function_exists('plugin_filter')) {
            $list2 = plugin_filter('goods.list.filter', $list2, [
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
                'grade' => (isset($UserData['grade']) ? $UserData['grade'] : 0),
                'source' => 'api_goods_list',
            ]);
        }
        dier(['code' => 1, 'data' => $list2]);
        break;
    case 'get_online_user_count':
        dier(['code' => 1, 'data' => get_online_user_count()]);
        break;
    case 'plugin':
        // 公开插件调度：传 plugin + action（及业务参数），由插件 filter 认领
        if (!function_exists('plugin_api_dispatch')) {
            dier(['code' => -1, 'msg' => '插件系统未加载']);
        }
        $dispatchRet = plugin_api_dispatch($Data, [
            'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            'ip' => (isset($userip) ? $userip : ''),
        ]);
        dier(is_array($dispatchRet) ? $dispatchRet : ['code' => -1, 'msg' => '调度失败']);
        break;
    case 'budan':
        HomeApi::budan();
        break;
    case 'getOrder':
        HomeApi::getOrder();
        break;
    case 'getGoods':
        HomeApi::getGoods();
        break;
    case 'testMessage':
        $spt = (isset($Data['notificationParam']) && is_scalar($Data['notificationParam'])) ? trim((string) $Data['notificationParam']) : '';
        if ($spt === '') {
            dier(['code' => -1, 'msg' => '通知SPT不能为空！']);
        }
        $Res = wxpush($spt, '测试消息', '这是一条测试消息，当你看到这条消息时，说明通知功能正常！');
        if ($Res && $Res['code'] == 1000) {
            dier(['code' => 1, 'msg' => '测试消息发送成功！']);
        } else {
            dier(['code' => -1, 'msg' => '测试消息发送失败！']);
        }
        break;
    case 'add':
        HomeApi::add();
        break;
    case 'getWk':
        HomeApi::getWk();
        break;
    case 'goodsList':
        HomeApi::goodslist2();
        break;
    case 'goodsListByIds':
        // 根据商品ID列表批量获取商品信息
        if (empty($Data['ids'])) {
            dier(['code' => -1, 'msg' => '商品ID不能为空']);
        }

        // 将ID字符串转换为数组
        $ids = explode(',', $Data['ids']);
        $ids = array_filter(array_map('intval', $ids)); // 过滤并转换为整数

        if (empty($ids)) {
            dier(['code' => -1, 'msg' => '无效的商品ID']);
        }

        // 获取隐藏的分类ID
        $hiddenClassIds = getHiddenClassIds();

        // 检测是否是分站访问，获取下架商品ID列表
        $delistedGoodsIds = [];
        if ($judge && isset($judge['sub_data']['delisted_product'])) {
            $delistedProduct = $judge['sub_data']['delisted_product'];
            foreach ($delistedProduct as $key => $value) {
                // 键格式：gid_商品ID，值：1=上架，其他=下架
                if (strpos($key, 'gid_') === 0 && $value != 1) {
                    $goodsId = intval(str_replace('gid_', '', $key));
                    if ($goodsId > 0) {
                        $delistedGoodsIds[] = $goodsId;
                    }
                }
            }
        }

        // 如果有下架商品，从请求的ID列表中排除
        if (!empty($delistedGoodsIds)) {
            $ids = array_diff($ids, $delistedGoodsIds);
        }

        if (empty($ids)) {
            dier(['code' => -1, 'msg' => '未找到商品']);
        }

        // 从数据库查询商品信息
        $goods = $DB->select('goods', ['id', 'name', 'price', 'cid'], ['id' => $ids, 'code' => 1]);

        // 过滤掉隐藏分类的商品
        if (!empty($hiddenClassIds) && !empty($goods)) {
            $goods = array_filter($goods, function($item) use ($hiddenClassIds) {
                return !in_array($item['cid'], $hiddenClassIds);
            });
            $goods = array_values($goods); // 重新索引数组
            
            // 移除cid字段（因为原本的返回值没有这个字段）
            foreach ($goods as &$item) {
                unset($item['cid']);
            }
        }

        if ($goods) {
            dier(['code' => 1, 'data' => $goods, 'msg' => '获取成功']);
        } else {
            dier(['code' => -1, 'msg' => '未找到商品']);
        }
        break;
    case 'class':
        // 获取隐藏的分类ID
        $hiddenClassIds = getHiddenClassIds();
        
        $classWhere = ['code' => 1, 'ORDER' => ['sort' => $conf['sort']]];
        
        // 如果有隐藏的分类，排除它们
        if (!empty($hiddenClassIds)) {
            $classWhere['cid[!]'] = $hiddenClassIds;
        }
        
        $Res = $DB->select('class', '*', $classWhere);
        dier(['code' => 1, 'data' => $Res]);
        break;
    case 'OrderMonitoring':
        //订单漏单监控

        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "token验证失败！");
        }
        if ($conf['order_time'] == 0) {
            dies(-1, "监控周期不能为0！");
        }

        if (is_auth()) {
            dies(-1, "高级版专享功能！");
        }

        // 获取监控失败的订单缓存
        $failedOrderIds = fileSession::getUserCache('OrderMonitoring_Failed', 2) ?: [];
        $failedOrderIds = is_array($failedOrderIds) ? $failedOrderIds : [];

        // 构建排除已失败订单的SQL条件
        $excludeCondition = '';
        if (!empty($failedOrderIds)) {
            $excludeIds = implode(',', array_map('intval', $failedOrderIds));
            $excludeCondition = " AND id NOT IN ({$excludeIds})";
        }

        // 取出周期内的订单（排除已监控失败的订单）
        // 只监控创建3分钟后的订单，避免监控刚创建的订单
        $SQL = "SELECT *
FROM sky_order
WHERE STR_TO_DATE(addtime, '%Y-%m-%d %H:%i:%s') >= DATE_SUB(NOW(), INTERVAL {$conf['order_time']} MINUTE)
AND STR_TO_DATE(addtime, '%Y-%m-%d %H:%i:%s') <= DATE_SUB(NOW(), INTERVAL {$conf['jk_order_time']} MINUTE)
{$excludeCondition} AND status = 0 AND code = 0 ORDER BY id DESC LIMIT 0,2";

        $OrderList = $DB->query($SQL)->fetchAll(PDO::FETCH_ASSOC);

        if (empty($OrderList)) {
            $msg = empty($failedOrderIds)
                ? '没有需要处理的订单！（只监控创建' . $conf['jk_order_time'] . '分钟后的订单）'
                : '没有新的需要处理的订单！（已排除' . count($failedOrderIds) . '个监控失败的订单，只监控创建' . $conf['jk_order_time'] . '分钟后的订单）';
            dier(['code' => 1, 'msg' => $msg]);
        }

        $newFailedOrders = []; // 本次监控失败的订单ID

        foreach ($OrderList as $Order) {
            $Order['data'] = json_decode($Order['data'], true);

            $PayData = $DB->get('payment_interface', '*', ['id' => $Order['pid']]);
            if (!$PayData) {
                echo "订单：{$Order['id']} 跳过监控，因为支付方式不存在！\n";
                continue;
            }
            echo "订单：{$Order['id']} 跳过监控，支付到账仅依赖异步通知、回跳或补单\n";
            continue;

            echo "开始监控订单：{$Order['id']}\n";
            $Res = HomeApi::paySign($Order, 1, '漏检检测');
            if ($Res['code'] == 1) {
                echo "订单：{$Order['id']} 监控支付成功，开始提交订单！\n";
                $Goods = $DB->get('goods', '*', ['id' => $Order['pt']]);
                
                // 提交订单到上游
                HomeApi::autoSubmitOrderOnce($Order, $Goods, 2);
                echo "订单：{$Order['id']} 已发起提交，请查看接口日志！\n";
                
                // ===== 发放提成逻辑（和支付回调一致） =====
                try {
                    // 获取下单用户信息
                    $UserData = false;
                    if (!empty($Order['uid'])) {
                        $UserData = $DB->get('user', '*', ['id' => $Order['uid']]);
                    }
                    
                    // 获取分站信息
                    $judgeMonitor = false;
                    if (!empty($Order['mid'])) {
                        $judgeMonitor = $DB->get('user', '*', ['id' => $Order['mid']]);
                    }
                    
                    // 解析订单数据
                    $OrderData = is_array($Order['data']) ? $Order['data'] : json_decode($Order['data'], true);
                    if (!$OrderData) {
                        $OrderData = [];
                    }
                    
                    // 1. 发放上级提成
                    if ($UserData && $UserData['up'] > 0) {
                        $Sj = $DB->get('user', '*', ['id' => $UserData['up']]);
                        if ($Sj) {
                            userPriceUp($UserData, $Sj, $Goods, $OrderData);
                            echo "订单：{$Order['id']} 已发放上级提成！\n";
                        }
                    } else if (!$UserData && !empty($Order['invite_code']) && $conf['invite_commission_switch'] == 1) {
                        // 2. 游客订单发放邀请提成
                        $filterGoodsIds = [];
                        if (!empty($conf['invite_commission_filter_goods'])) {
                            $filterGoodsIds = array_map('intval', explode(',', $conf['invite_commission_filter_goods']));
                        }
                        
                        if (!in_array($Goods['id'], $filterGoodsIds)) {
                            $InviteUser = $DB->get('user', '*', ['invite_code' => $Order['invite_code']]);
                            if ($InviteUser) {
                                global $tc_title;
                                $tc_title = '邀请提成';
                                
                                if ($conf['invite_commission_mode'] == 2) {
                                    // 固定提成模式
                                    $commissionAmount = 0;
                                    if (!empty($Goods['extend'])) {
                                        $extendData = json_decode($Goods['extend'], true);
                                        if (isset($extendData['commission_amount']) && $extendData['commission_amount'] > 0) {
                                            $commissionAmount = floatval($extendData['commission_amount']);
                                        }
                                    }
                                    
                                    if ($commissionAmount > 0) {
                                        userBalanceOperation($InviteUser['id'], +$commissionAmount);
                                        userlog(
                                            $tc_title,
                                            "通过您的邀请码下单了商品【{$Goods['name']}】，为您提供了【{$commissionAmount}】元的固定提成！操作前余额：【{$InviteUser['money']}】元，操作后余额：【" . ($InviteUser['money'] + $commissionAmount) . "】元",
                                            '+' . $commissionAmount, $InviteUser['id']
                                        );
                                        echo "订单：{$Order['id']} 已发放邀请提成（固定金额）！\n";
                                    }
                                } else {
                                    // 等级差价提成模式
                                    userPriceUp($UserData, $InviteUser, $Goods, $OrderData);
                                    echo "订单：{$Order['id']} 已发放邀请提成（等级差价）！\n";
                                }
                            }
                        }
                    }
                    
                    // 3. 处理分站扣款
                    if ($judgeMonitor && !empty($Order['mid']) && $Order['mid'] == $judgeMonitor['id']) {
                        $isJudgeSelf = false;
                        if (!empty($Order['uid'])) {
                            $isJudgeSelf = ($Order['uid'] == $judgeMonitor['id']);
                        }
                        
                        if (!$isJudgeSelf) {
                            $orderPrice = (float)$Order['price'];
                            $isFreeGoods = ($orderPrice == 0);
                            
                            if (!$isFreeGoods) {
                                $OrderDataForFenzhan = [
                                    'price' => $Order['price'],
                                    'data' => $OrderData,
                                    'pid' => $Order['pid']
                                ];
                                fenzhan($UserData ? $UserData : false, $judgeMonitor, $Goods, $OrderDataForFenzhan);
                                echo "订单：{$Order['id']} 已处理分站扣款！\n";
                            }
                        }
                    }
                    
                    echo "订单：{$Order['id']} 提成发放完成！\n";
                } catch (\Exception $e) {
                    echo "订单：{$Order['id']} 提成发放异常：{$e->getMessage()}\n";
                    $DB->insert('log', [
                        'url' => '订单监控提成发放',
                        'resp' => $e->getMessage(),
                        'post' => json_encode($Order),
                        'addtime' => date('Y-m-d H:i:s'),
                        'type' => '监控提成发放异常',
                        'time' => time()
                    ]);
                }
                
                $key = array_search($Order['id'], $failedOrderIds);
                if ($key !== false) {
                    unset($failedOrderIds[$key]);
                    $failedOrderIds = array_values($failedOrderIds); // 重新索引数组
                }
            } else {
                echo "订单：{$Order['id']} 监控失败，原因：{$Res['msg']}\n";
                // 监控失败加入失败列表
                $newFailedOrders[] = $Order['id'];
            }
            echo "----------------------------------\n";
        }

        // 更新失败订单缓存
        if (!empty($newFailedOrders)) {
            $failedOrderIds = array_merge($failedOrderIds, $newFailedOrders);
            $failedOrderIds = array_unique($failedOrderIds); // 去重
            $failedOrderIds = array_values($failedOrderIds); // 重新索引

            // 缓存失败订单ID，设置24小时过期时间
            fileSession::addUserCache('OrderMonitoring_Failed', $failedOrderIds, 60 * 60 * 24, 2);
            echo "已将 " . count($newFailedOrders) . " 个订单加入监控失败列表\n";
        }

        // 清理过期的失败订单缓存（超过监控周期2倍 + 3分钟延迟的订单）
        $cleanupThreshold = time() - ($conf['order_time'] * 60 * 2 + 180); // 监控周期的2倍时间 + 3分钟延迟
        $cleanedCount = 0;
        foreach ($failedOrderIds as $key => $orderId) {
            // 获取订单创建时间
            $orderData = $DB->get('sky_order', 'addtime', ['id' => $orderId]);
            if ($orderData && strtotime($orderData['addtime']) < $cleanupThreshold) {
                unset($failedOrderIds[$key]);
                $cleanedCount++;
            }
        }

        if ($cleanedCount > 0) {
            $failedOrderIds = array_values($failedOrderIds);
            fileSession::addUserCache('OrderMonitoring_Failed', $failedOrderIds, 60 * 60 * 24, 2);
            echo "已清理 {$cleanedCount} 个过期的失败订单记录\n";
        }

        $totalFailed = count($failedOrderIds);
        die("监控完成！当前失败订单列表包含 {$totalFailed} 个订单（只监控创建{$conf['jk_order_time']}分钟后的订单）");
        break;
    case 'ClearFailedOrders':
        // 清理监控失败的订单缓存
        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "token验证失败！");
        }

        $cleared = fileSession::deleteUserCache('OrderMonitoring_Failed', 2);
        if ($cleared) {
            die("成功清理所有监控失败的订单缓存！");
        } else {
            die("清理失败或缓存不存在！");
        }
        break;
    case 'UserMoneyApi':
        test(['token|e', 'type|e', 'money|e', 'uid|e'], '', $Data);
        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "Token错误！");
        }
        $UserData = $DB->get('user', '*', ['id' => $Data['uid']]);
        if (!$UserData) {
            dies(-1, "用户({$Data['uid']})不存在！");
        }
        if ($Data['type'] == 1) {
            $Type = "加款";
            $UserData['money'] += $Data['money'];
            $Msg = "管理员给您余额加了({$Data['money']})元，操作后余额为:{$UserData['money']}元!";
            userBalanceOperation($Data['uid'], +$Data['money']);
        } else if ($Data['type'] == 2) {
            $Type = "扣款";
            $UserData['money'] -= $Data['money'];
            $Msg = "管理员给您余额扣了({$Data['money']})元，操作后余额为:{$UserData['money']}元!";
            userBalanceOperation($Data['uid'], -$Data['money']);
        }
        userlog('操作余额', $Msg, +$Data['money'], $Data['uid']);
        dies(1, "成功通过api为用户({$Data['uid']})" . $Type . "({$Data['money']})元,操作后余额为:{$UserData['money']}元!");
        break;
    case '4HsDepay':
        CookieCache::$Key = md5(userip() . "_" . $Data['out_trade_no']);
        CookieCache::add($Data, 60 * 10);
        HomeApi::tryEpayReturn('order', $Data);
        header('location: /pay.php?type=1&out_trade_no=' . $Data['out_trade_no']);
        break;
    //余额充值同步回调
    case 'onlineRechargeSync':
        CookieCache::$Key = md5(userip() . "_" . $Data['out_trade_no']);
        CookieCache::add($Data, 60 * 10);
        HomeApi::tryEpayReturn('recharge', $Data);
        header('location: /pay.php?type=2&out_trade_no=' . $Data['out_trade_no']);
        break;
    case '3HsDepay':
        HomeApi::asynchronization(2);
        break;
    //余额充值异步回调
    case 'onlineRecharge':
        HomeApi::onlineRecharge(2);
        break;
    // 根据商品ID查询商品信息（包含加价）
    case 'getGoodsById':
        test(['id|e'], '', $Data);
        $goods = $DB->get('goods', '*', ['id' => $Data['id'], 'code' => 1]);
        if (!$goods) {
            dies(-1, '商品不存在或已下架');
        }

        // 检查商品所属分类是否被隐藏
        $hiddenClassIds = getHiddenClassIds();
        if (!empty($hiddenClassIds) && in_array($goods['cid'], $hiddenClassIds)) {
            dies(-1, '商品不存在或已下架');
        }

        // 检测是否是分站访问，检查商品是否被分站下架
        if ($judge && isset($judge['sub_data']['delisted_product'])) {
            $delistedProduct = $judge['sub_data']['delisted_product'];
            $goodsKey = 'gid_' . $Data['id'];
            // 如果商品被下架（存在且值不等于1），则返回错误
            if (isset($delistedProduct[$goodsKey]) && $delistedProduct[$goodsKey] != 1) {
                dies(-1, '商品不存在或已下架');
            }
        }

        $goods['input'] = json_decode($goods['input'], true);

        // 应用加价逻辑（参考 goodslist2 中的加价代码）
        $goods = add_price([$goods])[0];

        if (function_exists('plugin_filter')) {
            $goods = plugin_filter('goods.detail.filter', $goods, [
                'goods_id' => (int)((isset($Data['id']) ? $Data['id'] : 0)),
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            ]);
        }

        dier(['code' => 1, 'data' => $goods]);
        break;
    // 添加收藏
    case 'addCollect':
        test(['pid|e'], '', $Data);
        if (!$UserData) {
            dies(-1, '请先登录');
        }

        // 检查商品是否存在
        $goods = $DB->get('goods', ['id', 'cid'], ['id' => $Data['pid'], 'code' => 1]);
        if (!$goods) {
            dies(-1, '商品不存在或已下架');
        }

        // 检查商品所属分类是否被隐藏
        $hiddenClassIds = getHiddenClassIds();
        if (!empty($hiddenClassIds) && in_array($goods['cid'], $hiddenClassIds)) {
            dies(-1, '商品不存在或已下架');
        }

        // 检测是否是分站访问，检查商品是否被分站下架
        if ($judge && isset($judge['sub_data']['delisted_product'])) {
            $delistedProduct = $judge['sub_data']['delisted_product'];
            $goodsKey = 'gid_' . $Data['pid'];
            // 如果商品被下架（存在且值不等于1），则返回错误
            if (isset($delistedProduct[$goodsKey]) && $delistedProduct[$goodsKey] != 1) {
                dies(-1, '商品不存在或已下架');
            }
        }

        // 检查是否已收藏
        $exist = $DB->get('collect', 'id', ['uid' => $UserData['id'], 'pid' => $Data['pid']]);
        if ($exist) {
            dies(-1, '已经收藏过了');
        }

        // 添加收藏
        $DB->insert('collect', [
            'uid' => $UserData['id'],
            'pid' => $Data['pid'],
            'addtime' => date('Y-m-d H:i:s')
        ]);

        dies(1, '收藏成功');
        break;
    // 取消收藏
    case 'removeCollect':
        test(['pid|e'], '', $Data);
        if (!$UserData) {
            dies(-1, '请先登录');
        }

        $collect = $DB->get('collect', 'id', ['uid' => $UserData['id'], 'pid' => $Data['pid']]);
        if (!$collect) {
            dies(-1, '收藏不存在');
        }

        $result = $DB->delete('collect', ['uid' => $UserData['id'], 'pid' => $Data['pid']]);
        if ($result->rowCount() > 0) {
            dies(1, '取消收藏成功');
        } else {
            dies(-1, '取消收藏失败');
        }
        break;
    // 获取收藏列表
    case 'getCollectList':
        if (!$UserData) {
            dies(-1, '请先登录');
        }

        $page = isset($Data['page']) ? intval($Data['page']) : 1;
        $size = isset($Data['size']) ? intval($Data['size']) : 20;
        $keyword = isset($Data['keyword']) ? trim($Data['keyword']) : '';

        // 确保页码和每页数量合法
        $page = max(1, $page);
        $size = min(max(1, $size), 100); // 最大100条

        // 如果有搜索关键词，需要先获取匹配的商品ID（包括已下架商品）
        $searchGoodsIds = [];
        if (!empty($keyword)) {
            // 搜索所有商品（包括已下架的），因为用户可能收藏了已下架的商品
            $searchGoods = $DB->select('goods', 'id', [
                'name[~]' => $keyword
            ]);
            $searchGoodsIds = array_column($searchGoods, 'id');

            // 如果没有匹配的商品，直接返回空结果
            if (empty($searchGoodsIds)) {
                dier(['code' => 1, 'data' => [], 'count' => 0, 'msg' => '没有找到相关商品']);
            }
        }

        // 构建查询条件
        $whereConditions = ['uid' => $UserData['id']];
        if (!empty($searchGoodsIds)) {
            $whereConditions['pid'] = $searchGoodsIds;
        }

        // 查询收藏总数
        $count = $DB->count('collect', $whereConditions);

        if ($count == 0) {
            $msg = !empty($keyword) ? '没有找到相关商品' : '暂无收藏';
            dier(['code' => 1, 'data' => [], 'count' => 0, 'msg' => $msg]);
        }

        // 添加排序和分页
        $whereConditions['ORDER'] = ['id' => 'DESC'];
        $whereConditions['LIMIT'] = [($page - 1) * $size, $size];

        // 查询收藏记录
        $collectList = $DB->select('collect', '*', $whereConditions);

        if (empty($collectList)) {
            dier(['code' => 1, 'data' => [], 'count' => $count, 'msg' => '暂无收藏']);
        }

        // 获取商品ID列表
        $goodsIds = array_column($collectList, 'pid');

        // 检测是否是分站访问，获取下架商品ID列表
        $delistedGoodsIds = [];
        if ($judge && isset($judge['sub_data']['delisted_product'])) {
            $delistedProduct = $judge['sub_data']['delisted_product'];
            foreach ($delistedProduct as $key => $value) {
                // 键格式：gid_商品ID，值：1=上架，其他=下架
                if (strpos($key, 'gid_') === 0 && $value != 1) {
                    $goodsId = intval(str_replace('gid_', '', $key));
                    if ($goodsId > 0) {
                        $delistedGoodsIds[] = $goodsId;
                    }
                }
            }
        }

        // 如果有分站下架的商品，从商品ID列表中排除
        if (!empty($delistedGoodsIds)) {
            $goodsIds = array_diff($goodsIds, $delistedGoodsIds);
        }

        // 查询商品信息（包括已下架的商品，以便显示已下架状态，但排除分站下架的商品）
        $goodsList = [];
        if (!empty($goodsIds)) {
            $goodsList = $DB->select('goods', '*', [
                'id' => $goodsIds
            ]);
        }

        // 格式化商品的input字段
        $goodsList = array_map(function ($goods) {
            if (isset($goods['input'])) {
                $goods['input'] = json_decode($goods['input'], true);
            }
            return $goods;
        }, $goodsList);

        // 应用加价逻辑
        $goodsList = add_price($goodsList);

        // 创建商品ID到商品信息的映射
        $goodsMap = [];
        foreach ($goodsList as $goods) {
            $goodsMap[$goods['id']] = $goods;
        }

        // 组合数据（过滤掉分站下架的商品）
        $result = [];
        foreach ($collectList as $collect) {
            // 如果是分站下架的商品，跳过
            if (!empty($delistedGoodsIds) && in_array($collect['pid'], $delistedGoodsIds)) {
                continue;
            }

            if (isset($goodsMap[$collect['pid']])) {
                // 商品存在（可能在售或已下架）
                $goods = $goodsMap[$collect['pid']];
                $item = [
                    'collect_id' => $collect['id'],
                    'collect_time' => $collect['addtime'],
                    'goods' => $goods
                ];
                $result[] = $item;
            } else {
                // 商品已删除，标记为已下架
                $item = [
                    'collect_id' => $collect['id'],
                    'collect_time' => $collect['addtime'],
                    'goods' => [
                        'id' => $collect['pid'],
                        'name' => '【商品已删除】',
                        'price' => '0.00',
                        'code' => 0,
                        'discounts' => null
                    ]
                ];
                $result[] = $item;
            }
        }

        // 更新总数（排除分站下架的商品）
        $actualCount = count($result);
        dier(['code' => 1, 'data' => $result, 'count' => $actualCount, 'msg' => '查询成功']);
        break;
    // 检查是否已收藏
    case 'checkCollect':
        test(['pid|e'], '', $Data);
        if (!$UserData) {
            dier(['code' => 1, 'collected' => false]);
        }

        $exist = $DB->get('collect', 'id', ['uid' => $UserData['id'], 'pid' => $Data['pid']]);
        dier(['code' => 1, 'collected' => $exist ? true : false]);
        break;
    // 获取系统通知列表（首页侧边栏，支持已登录和未登录）
    case 'getHomeNoticeList':
        $page = isset($Data['page']) ? intval($Data['page']) : 1;
        $limit = isset($Data['limit']) ? intval($Data['limit']) : 10;
        $offset = ($page - 1) * $limit;

        $where = ['status' => 1]; // 只显示启用的通知

        // 根据用户身份和通知类型过滤
        $isLogin = !empty($UserData);
        $userGrade = $isLogin ? intval($UserData['grade']) : 0;

        if ($isLogin) {
            // 已登录用户：可见类型2（用户可见）、4（全部可见）
            $typeValues = [2, 4];
            // 等级可见：需要检查用户等级是否精确匹配
            if ($userGrade > 0) {
                $where['OR'] = [
                    'type' => $typeValues,
                    'AND' => ['type' => 3, 'grade_id' => $userGrade]
                ];
            } else {
                $where['type'] = $typeValues;
            }
        } else {
            // 游客：可见类型1（游客可见）、4（全部可见）
            $where['type'] = [1, 4];
        }
        $total = $DB->count('system_notice', '*', $where);
        $list = $DB->select(
            'system_notice',
            '*',
            array_merge($where, [
                'ORDER' => ['id' => 'DESC'],
                'LIMIT' => [$offset, $limit]
            ])
        );

        // 标记已读状态
        $uid = $isLogin ? $UserData['id'] : 0;
        foreach ($list as $key => $notice) {
            $isRead = false;
            if ($isLogin) {
                $readRecord = $DB->get('system_notice_read', '*', [
                    'notice_id' => $notice['id'],
                    'uid' => $uid
                ]);
                $isRead = !empty($readRecord);
            } else {
                // 游客通过IP判断
                $readRecord = $DB->get('system_notice_read', '*', [
                    'notice_id' => $notice['id'],
                    'uid' => 0,
                    'ip' => userip()
                ]);
                $isRead = !empty($readRecord);
            }
            $list[$key]['is_read'] = $isRead ? 1 : 0;
        }

        dier(['code' => 1, 'data' => $list, 'total' => $total]);
        break;
    // 标记通知为已读（首页侧边栏，支持已登录和未登录）
    case 'markNoticeRead':
        // 兼容 notice_id 和 id 两种参数名
        if (empty($Data['id']) && !empty($Data['notice_id'])) {
            $Data['id'] = $Data['notice_id'];
        }
        test(['id|e'], '', $Data);

        $Notice = $DB->get('system_notice', '*', ['id' => $Data['id'], 'status' => 1]);
        if (empty($Notice)) {
            dies(-1, "通知不存在或已禁用！");
        }

        $uid = !empty($UserData) ? $UserData['id'] : 0;

        // 检查是否已读
        if ($uid > 0) {
            $readRecord = $DB->get('system_notice_read', '*', [
                'notice_id' => $Data['id'],
                'uid' => $uid
            ]);
        } else {
            $readRecord = $DB->get('system_notice_read', '*', [
                'notice_id' => $Data['id'],
                'uid' => 0,
                'ip' => userip()
            ]);
        }

        if (empty($readRecord)) {
            $DB->insert('system_notice_read', [
                'notice_id' => $Data['id'],
                'uid' => $uid,
                'ip' => userip(),
                'addtime' => $date
            ]);
            // 更新已读人数
            $DB->query("UPDATE sky_system_notice SET read_count = read_count + 1 WHERE id = " . intval($Data['id']));
            dies(1, "标记成功！");
        } else {
            dies(1, "已标记为已读！");
        }
        break;
    default:
        dies(-1, "Act [ {$Data['act']} ] 不存在");
        break;
}
