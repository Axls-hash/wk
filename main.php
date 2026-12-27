<?php


if (!defined('IN_APP')) { http_response_code(403); exit; }



class HomeApi
{
    private static function obstruct($out_trade_no, $Type = 1)
    {
        global $DB;
        $file = $_SERVER['DOCUMENT_ROOT'] . '/admin/order/OrderEpay_' . $out_trade_no . '.log';
        if (!file_exists($file)) {
            @file_put_contents($file, time());
            return;
        }
        $order = $DB->get('order', ['status', 'code'], ['out_trade_no' => $out_trade_no]);
        if ($order && (int) $order['status'] === 1 && (int) $order['code'] !== 1) {
            return;
        }
        GlobalHelper::payCallbackLock($out_trade_no, $Type, 'order', 'status', 'OrderEpay_');
    }


    private static function obstruct2($out_trade_no, $Type = 1)
    {
        GlobalHelper::payCallbackLock($out_trade_no, $Type, 'pay_money', 'code', 'OrderEpay2_');
    }


    public static function add2()
    {
        global $conf, $DB, $Data;
        $Order = $DB->get('order', '*', ['out_trade_no' => $Data['out_trade_no']]);
        if (!$Order) {
            dies(-1, '订单不存在！');
        }
        $Order['data'] = json_decode($Order['data'], true);
        if ($Data['type'] != 2) {
            $Order['data']['pay_type'] = $Data['type'];
            $DB->update('order', ['data' => json_encode($Order['data'])], ['out_trade_no' => $Data['out_trade_no']]);
            dier(['code' => 1, 'url' => is_https(false) . $_SERVER['HTTP_HOST'] . '/api.php?act=add2&type=2&out_trade_no=' . $Data['out_trade_no'] . '&token=' . $Data['token'] . '&pay=' . $Data['type']]);
        }

        $Token = $DB->get('money_token', '*', ['token' => $Order['data']['money_token']]);
        if (!$Token || $Token['code'] == 1) {
            dies(-1, "卡密不存在或已被使用！");
        }

        $Price = 0;
        if ($Token['money'] <= $Order['price']) {
            $Price = $Order['price'] - $Token['money'];
        }

        $Order['price'] = $Price;

        $Goods = $DB->get('goods', '*', ['id' => $Order['data']['pt']]);
        if (empty($Goods)) {
            dier(['code' => -1, 'msg' => '商品不存在！']);
        }

        $Order['data']['pay'] = $Order['data']['pay_type'];

        $judge = login_data::judge();
        if ($judge && $judge['sub_data']['pay_code'] == 1) {
            if ($Order['price'] < $judge['money']) {
                $conf['partner'] = $judge['sub_data']['partner'];
                $conf['key'] = $judge['sub_data']['key'];
                $conf['apiurl'] = $judge['sub_data']['apiurl'];
            } else {
                userlog("分站支付", "分站支付失败，余额不足，此次消费【" . $Order['price'] . "】元！分站内剩余余额为：" . ($judge['money']) . " 元！", 0, $judge['id']);
            }
        }
        if ($Order['pid'] > 0) {
            $PayRes = $DB->get('payment_interface', '*', ['id' => $Order['pid']]);
        } else {
            $PayRes = getPayList($Order['data']['pay_type'], $judge['id'], $Order['money']);
        }
        $DB->update('order', ['pid' => $PayRes['id']], ['out_trade_no' => $Order['out_trade_no']]);
        if (!$PayRes) {
            dier(['code' => -1, 'msg' => '支付方式不存在！']);
        }
        if (class_exists('EpayPay')) {
            EpayPay::applyChannel($PayRes);
        } else {
            $conf['apiurl'] = $PayRes['apiurl'];
            $conf['partner'] = $PayRes['partner'];
            $conf['key'] = $PayRes['keys'];
            $conf['payType'] = $PayRes['payType'];
            $conf['ext1'] = $PayRes['ext1'];
        }


        //发起支付
        createPay($Order, $Data['out_trade_no'], $Goods['name'], is_https(false) . $_SERVER['HTTP_HOST'] . '/api.php?act=3HsDepay', is_https(false) . $_SERVER['HTTP_HOST'] . '/api.php?act=4HsDepay');
    }

    //检测用户是否支付成功
    public static function onlineRecharge($Type = 1)
    {
        global $Data, $DB, $date, $conf, $UserData, $judge;
        self::obstruct2($Data['out_trade_no'], $Type);
        $Pay = $DB->get('pay_money', '*', ['out_trade_no' => $Data['out_trade_no']]);
        if (!$Pay) {
            if ($Type == 1) {
                dies(-1, "订单不存在");
            } else {
                die('fail');
            }
        }
        $PayRes = $DB->get('payment_interface', '*', ['id' => $Pay['pid']]);
        if (!$PayRes) {
            if ($Type == 1) {
                dies(-1, "支付方式不存在");
            } else {
                die('fail');
            }
        }
        if (!class_exists('EpayPay')) {
            if ($Type == 1) {
                dies(-1, '支付未配置');
            }
            die('fail');
        }
        EpayPay::applyChannel($PayRes);
        $cbType = ($Type == 1) ? 'sync' : 'async';
        $r = EpayPay::processCallback('recharge', $cbType, $Data);
        if (!$r['ok']) {
            if ($Type == 1) {
                dies(-1, $r['msg']);
            }
            die('fail');
        }
        if (!empty($r['won'])) {
            try {
                $Pay = $r['row'];
                $UserData = $DB->get('user', '*', ['id' => $Pay['uid']]);
                userBalanceOperation($Pay['uid'], +$Pay['money']);
                userlog('在线充值', ("您成功充值了(" . $Pay['money'] . ")元，操作后余额为:" . (((isset($UserData['money']) ? $UserData['money'] : 0)) + $Pay['money']) . "元!"), +$Pay['money'], $Pay['uid']);
                full_charge_activity($Pay['money'], $Pay['uid']);
            } catch (\Throwable $th) {
                if ($Type == 1) {
                    dies(-1, '充值入账失败');
                }
                die('fail');
            }
        }
        if ($Type == 1) {
            dies(1, $r['already'] ? '订单已支付' : '充值成功');
        }
        die('success');
    }



    public static function asynchronization($Type = 1)
    {
        global $Data, $DB, $date, $conf, $UserData, $judge;
        self::obstruct($Data['out_trade_no'], $Type);
        $OrderData = $DB->get('order', '*', ['out_trade_no' => $Data['out_trade_no']]);
        if ($OrderData == false) {
            if ($Type == 1) {
                dies(-1, "订单不存在");
            } else {
                die('fail');
            }
        }
        $PayRes = $DB->get('payment_interface', '*', ['id' => $OrderData['pid']]);
        if (!$PayRes) {
            die('fail');
        }

        if (!class_exists('EpayPay')) {
            if ($Type == 1) {
                dies(-1, '支付未配置');
            }
            die('fail');
        }
        EpayPay::applyChannel($PayRes);
        $cbType = ($Type == 1) ? 'sync' : 'async';
        $r = EpayPay::processCallback('order', $cbType, $Data);
        if (!$r['ok']) {
            if ($Type == 1) {
                dies(-1, $r['msg']);
            }
            die('fail');
        }
        if (!empty($r['won']) || !empty($r['already'])) {
            $Data = $r['data'];
            $PayType = $Type == 1 ? '同步订单验证' : '异步订单验证';
            self::fulfillPaidOrder($OrderData, $Data, $PayType, $Type);
        }
        if ($Type == 1) {
            dies(1, $r['already'] ? '订单已支付' : '订单支付成功');
        }
        die('success');
    }

    private static function get_curls($url, $post = 0, $referer = 0, $cookie = 0, $header = 0, $ua = 0, $nobaody = 0)
    {
        return GlobalHelper::curlLegacy($url, $post, $referer, $cookie, $header, $ua, $nobaody);
    }
    private static function login($url)
    {
        global $DB;
        //调用登录获取ck
        $post = ["user" => $url['user'], 'pass' => $url['pwd']];
        $headers[] = ["Content-Type" => "application/x-www-form-urlencoded; charset=UTF-8"];
        $login = self::get_curls($url['url'] . "/apisub.php?act=login", $post, ($url['url']), "", $headers);
        // 解析HTTP响应头
        $headers = [];
        $lines = explode("\r\n", $login);
        if (strpos($login, "用户名密码不正确") !== false) {
            dies(-1, "用户名或密码不正确，请联系站长处理！");
        }
        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(': ', $line, 2);
                $headers[$key] = $value;
            }
        }
        if (isset($headers['Set-Cookie']) || isset($headers['set-cookie'])) {
            $cookie = $headers['set-cookie'];
            if (empty($cookie)) {
                $cookie = $headers['Set-Cookie'];
            }
            $DB->update("config", ['V' => $cookie], ['K' => 'cookie']);
            return $cookie;
        }
        return false;
    }
    public static function jindu($Data)
    {
        global $DB, $conf;
        $Hy = $DB->get('url', '*', ['id' => $Data['aid']]);
        $Hy['url'] = UrlVerify($Hy['url'], 3);

        include_once __DIR__ . '/includes/router.php';
        $router = new Router();

        $Data['controller'] = 'personalizar';
        $Data['processor'] = $Hy['class_name'];
        $Data['act'] = "tongbu";
        $Res = $router->callErjiuAdmin($Data, $Hy);
        dier($Res);
    }
    /**
     * 
     * 自定义插件接口
     * @param mixed $Data
     * @return never
     */
    public static function personalizar($Data)
    {
        global $DB;
        if (empty($Data['aid'])) {
            dies(-1, "缺少 货源ID 参数！");
        }
        if (empty($Data['model'])) {
            dies(-1, "缺少 模型 参数！");
        }
        $Res = $DB->get('url', '*', ['id' => $Data['aid']]);
        $Res['url'] = UrlVerify($Res['url']);
        include_once __DIR__ . '/includes/router.php';
        $router = new Router();
        $Data['controller'] = 'personalizar';
        $Data['processor'] = $Res['class_name'];
        $Data['act'] = $Data['model'];
        $Res = $router->callErjiuAdmin($Data, $Res);
        dier($Res);
    }


    public static function onlineRechargeSign($Data, $Type = 1, $title)
    {
        return ['code' => 1, 'msg' => '订单支付成功'];
    }


    /**
     * 
     * 验证支付方式回调
     * @param mixed $Data
     * @param mixed $Type
     * @param mixed $title
     * @return array|array{code: int, msg: string}
     */
    public static function paySign($Data, $Type = 1, $title)
    {
        global $conf, $DB;
        if (!empty($Data['TelegramBot']) && isset($Data['TelegramBot'])) {
            return ['code' => -1, 'msg' => "非法请求"];
        }
        $Order = $DB->get('order', '*', ['out_trade_no' => $Data['out_trade_no']]);

        $Res2 = "";
        $header = [];
        $conf['apiurl'] = UrlVerify($conf['apiurl'], 3);
        $time_start = microtime(true);
        $judge = login_data::judge();
        $JudgeType = false;

        $PayRes = $DB->get('payment_interface', '*', ['id' => $Order['pid']]);
        if (!$PayRes) {
            $DB->update('order', ['msg' => '支付验证失败，内容：' . '支付方式不存在！'], ['out_trade_no' => $Data['out_trade_no']]);
            dier(['code' => -1, 'msg' => '支付方式不存在！']);
        } else if ($PayRes['uid'] > 0 && $PayRes['uid'] == $judge['id']) {
            $JudgeType = true;
        } else {
            $JudgeType = false;
        }
        if (class_exists('EpayPay')) {
            EpayPay::applyChannel($PayRes);
        } else {
            $conf['apiurl'] = $PayRes['apiurl'];
            $conf['partner'] = $PayRes['partner'];
            $conf['key'] = $PayRes['keys'];
            $conf['payType'] = $PayRes['payType'];
        }
        if (!class_exists('EpayPay') || !EpayPay::isEpay((isset($PayRes['payType']) ? $PayRes['payType'] : ''))) {
            return ['code' => -1, 'msg' => '仅支持易支付V1 / 易支付V2'];
        }

        $Order = $DB->get('order', '*', ['out_trade_no' => $Data['out_trade_no']]);
        if ($JudgeType && $Order['fz_code'] == 0) {
            $DB->update('order', ['fz_code' => 1], ['out_trade_no' => $Data['out_trade_no']]);
            $Goods = $DB->get('goods', '*', ['id' => $Order['pt']]);
            $Order['data'] = json_decode($Order['data'], true);
            if ($conf['tx_type'] == 2) {
                //不发提成，扣成本
                $Money = calculatePrice($Goods, $Order['data'], $conf, $judge);
                $Msg = "分站支付成功，订单编号：{$Data['out_trade_no']}，订单金额 {$Order['price']}元，你的成本是{$Money}元，此次消费【" . $Money . "】元！分站内剩余余额为：" . ($judge['money'] - $Money) . " 元！";
            } else {
                //发提成，扣售价
                $Money = $Order['price'];
                $Msg = "分站支付成功，订单编号：{$Data['out_trade_no']}，订单金额 {$Order['price']}元，此次消费【" . $Order['price'] . "】元！分站内剩余余额为：" . ($judge['money'] - $Order['price']) . " 元！";
            }
            userBalanceOperation($judge['id'], -$Money);
            userlog("分站支付验证", $Msg, -$Money, $judge['id']);
        } else if ($JudgeType && $Order['fz_code'] == 1) {
            userlog("分站支付验证", "验证订单：{$Data['out_trade_no']}，该笔订单已经扣除过分站支付成本，此次不做扣除！", 0, $judge['id']);
        }

            if (function_exists('plugin_order_pay_after')) {
                $paid = $DB->get('order', '*', ['out_trade_no' => $Data['out_trade_no']]);
                plugin_order_pay_after($paid ?: $Order, [
                    'trade_no' => (isset($Data['trade_no']) ? $Data['trade_no'] : ''),
                    'source' => $title,
                ]);
            }
            if (function_exists('plugin_order_status_changed')) {
                plugin_order_status_changed($Data['out_trade_no'], 0, 1, [
                    'out_trade_no' => $Data['out_trade_no'],
                    'source' => $title,
                ]);
            }
        return ['code' => 1, 'msg' => '订单支付成功'];
    }
    private static function validateToken($token)
    {
        global $DB, $UserData;

        $Token = $DB->get('money_token', '*', ['token' => $token]);
        if (empty($Token)) {
            return false;
        }

        $tokenType = (int) ((isset($Token['type']) ? $Token['type'] : 1));
        $tokenCode = (int) ((isset($Token['code']) ? $Token['code'] : 0));

        // 仅允许未被标记为已用尽的消费卡密(type=1)或额度卡密(type=3)
        if ($tokenCode === 1 || !in_array($tokenType, [1, 3], true)) {
            return false;
        }

        // 如果是消费卡，需要验证用户等级
        if ($tokenType === 1) {
            // 获取当前用户等级，未登录默认为1级
            $userGrade = 1;
            if ($UserData) {
                $userGrade = $UserData['grade'];
            }

            // 检查等级限制
            if (!empty($Token['limit_grade']) && (int) $Token['limit_grade'] > 0) {
                if ($userGrade > (int) $Token['limit_grade']) {
                    dies(-1, "您的等级已超出限制，无法使用此卡密！");
                }
            }
        }

        return $Token;
    }
    private static function handleTokenPayment($DB, $tokenInfo, $Price, $order_no)
    {
        global $UserData, $DB, $Data, $Goods, $judge, $orderData, $userip, $conf;
        $tokenType = (int) ((isset($tokenInfo['type']) ? $tokenInfo['type'] : 1));

        if ($tokenType === 3) {
            // 额度卡密：按下单份数扣减额度
            $orderNum = isset($orderData['num']) ? (int) $orderData['num'] : 0;
            if ($orderNum <= 0) {
                $orderNum = isset($Data['num']) ? (int) $Data['num'] : 1;
                if ($orderNum <= 0) {
                    $orderNum = 1;
                }
            }

            $remainingQuota = (int) $tokenInfo['money'];
            if ($orderNum > $remainingQuota) {
                $short = $orderNum - $remainingQuota;
                $msg = '额度卡密剩余份数不足，还差 ' . $short . ' 份！请调整份数！';
                $DB->update('order', ['msg' => $msg], ['out_trade_no' => $order_no]);
                dier(['code' => 2, 'token' => $tokenInfo['token'], 'msg' => $msg, 'out_trade_no' => $order_no]);
            }

            $newQuota = $remainingQuota - $orderNum;
            $updateData = ['money' => $newQuota];
            if ($newQuota <= 0) {
                $updateData['code'] = 1;
            }
            $DB->update('money_token', $updateData, ['id' => $tokenInfo['id']]);
            $DB->update('order', ['status' => 1], ['out_trade_no' => $order_no]);
            tokenlog("使用额度卡密下单 {$orderNum} 份，剩余 {$newQuota} 份，下单订单：" . $order_no, -$orderNum, $tokenInfo['id']);

            if ($UserData['up'] > 0) {
                $Sj = $DB->get('user', '*', ['id' => $UserData['up']]);
                userPriceUp($UserData, $Sj, $Goods, $Data);
            }
            if ($judge) {
                userPriceUp(false, $judge, $Goods, $Data);
            }

            $Order = $DB->get('order', '*', ['out_trade_no' => $order_no]);
            $InputValue = getInputValue($Goods, $Order);

            push_([
                '新增订单',
                '您网站有新的订单啦！',
                "下单账号：{$InputValue['user']}",
                "下单密码：" . $InputValue['pass'],
                "下单课程：" . $InputValue['kcname'],
                "下单产品：{$Goods['name']}",
                "下单IP：" . userip(),
                "下单卡密：" . $tokenInfo['token'],
                "下单用户：" . (empty($orderData['uid']) ? '游客' : $orderData['uid']),
                "来源站点：" . (empty($orderData['mid']) ? '主站' : $orderData['mid']),
                "支付方式：额度卡密",
                "支付金额：{$Price} 元",
                "使用份数：{$orderNum} 份",
                "剩余份数：{$newQuota} 份",
                "订单编号：{$order_no}"
            ]);
            if ($conf['add_order_pay'] == 1) {
                addOrder($orderData);
            }
            dies(3, "订单提交成功，本次使用额度卡密消耗 {$orderNum} 份，卡内剩余 {$newQuota} 份！");
        }

        if ($tokenInfo['money'] < $Price) {
            $OrderData = $DB->get('order', 'data[JSON]', ['out_trade_no' => $order_no]);
            $remainingPrice = $Price - $tokenInfo['money'];
            $msg = '卡密内余额不足，剩余 ' . $tokenInfo['money'] . ' 元，还差 ' . $remainingPrice . ' 元！请补齐差价！';
            $OrderData['token_money'] = $tokenInfo['money'];
            $OrderData['cj_code'] = 1;
            $DB->update('order', ['msg' => $msg, 'data' => json_encode($OrderData)], ['out_trade_no' => $order_no]);
            dier(['code' => 2, 'token' => $tokenInfo['token'], 'msg' => $msg, 'out_trade_no' => $order_no]);
        }

        $remainingBalance = $tokenInfo['money'] - $Price;
        $updateData = [
            'money[-]' => $Price,
        ];
        if ($remainingBalance == 0) {
            $updateData['code'] = 1;
        }
        $DB->update('money_token', $updateData, ['id' => $tokenInfo['id']]);
        $DB->update('order', ['status' => 1], ['out_trade_no' => $order_no]);
        $Order = $DB->get('order', 'data[JSON]', ['out_trade_no' => $order_no]);
        tokenlog("此次消费 " . $Price . " 元，剩余 " . $remainingBalance . " 元，下单订单：" . $order_no, -$Price, $tokenInfo['id']);
        if ($UserData['up'] > 0) {
            $Sj = $DB->get('user', '*', ['id' => $UserData['up']]);
            userPriceUp($UserData, $Sj, $Goods, $Data);
        }
        if ($judge) {
            userPriceUp(false, $judge, $Goods, $Data);
        }
        $Order = $DB->get('order', '*', ['out_trade_no' => $order_no]);


        $InputValue = getInputValue($Goods, $Order);


        push_([
            '新增订单',
            '您网站有新的订单啦！',
            "下单账号：{$InputValue['user']}",
            "下单密码：" . $InputValue['pass'],
            "下单课程：" . $InputValue['kcname'],
            "下单产品：{$Goods['name']}",
            "下单IP：" . userip(),
            "下单卡密：" . $tokenInfo['token'],
            "下单用户：" . (empty($orderData['uid']) ? '游客' : $orderData['uid']),
            "来源站点：" . (empty($orderData['mid']) ? '主站' : $orderData['mid']),
            "支付方式：消费卡密",
            "支付金额：{$Price} 元",
            "剩余金额：{$remainingBalance} 元",
            "订单编号：{$order_no}"
        ]);
        if ($conf['add_order_pay'] == 1) {
            addOrder($orderData);
        }
        dies(3, "订单提交成功，此次消费【" . $Price . "】元！卡内剩余余额为：" . $remainingBalance . " 元！");
    }
    public static function add()
    {
        global $conf, $UserData, $DB, $Data, $userip, $judge, $Goods, $orderData;
        if ((int) $Data['type'] == 1) {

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

            //获取这个商品有几个输入框，并检测是否有空的输入框
            $Goods = $DB->get('goods', '*', ['id' => $Data['pt']]);
            $Input = getGoodsInput($Goods);
            if (empty($Data[0])) {
                $Data[0] = '自动识别';
            }
            $order_no = generateOrderNo();
            unset($Data['act']);
            if (!empty($Data['money_token']) && $Data['pay'] !== 'type_money') {
                if (is_auth()) {
                    dies(-1, "高级版专享功能！");
                }
                $tokenInfo = self::validateToken($Data['money_token']);
                if (!$tokenInfo) {
                    dies(-1, "卡密不存在或已被使用！");
                }
            }

            if (empty($Goods)) {
                dier(['code' => -1, 'msg' => '下单商品不存在！']);
            }
            if ($Data['pay'] == 'type_money' && !$UserData) {
                dies(-1, "请先登录！");
            }

            // 提前获取订单输入值，用于计算份数和检查免费商品限制
            $DataRes = setOrder($Data);
            $orderNum = calculateOrderNum($Goods, $DataRes['input']);

            // 检查是否为免费商品（传入本次订单份数）
            $freeGoodsCheck = checkFreeGoodsClaim($Data['pt'], $orderNum);
            $isFreeGoods = false;  // 标记是否为免费商品

            if ($freeGoodsCheck['is_free']) {
                // 是免费商品
                if (!$freeGoodsCheck['status']) {
                    // 已经领取过或份数超限
                    dies(-1, $freeGoodsCheck['msg']);
                }
                // 可以领取，价格设为0，标记为免费商品
                $Price = 0;
                $isFreeGoods = true;
            } else {
                // 正常商品，计算价格
                $Price = getUserGoodsSalePrice($Goods['id'], $Data, $UserData);
            }

            $stockCtx = [
                'goods_id' => (int)$Goods['id'],
                'qty' => (int)$orderNum,
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
                'goods' => $Goods,
            ];
            if (function_exists('plugin_fire') && !plugin_fire('goods.stock.check.before', $stockCtx)) {
                dies(-1, plugin_abort_msg($stockCtx, '库存校验未通过'));
            }

            if ($Data['pay'] == 'type_money') {
                if ($UserData['code'] != 1) {
                    dies(-1, "您当前账号状态异常，请联系管理员！");
                }
                // 免费商品不检查余额
                if (!$isFreeGoods && $UserData['money'] < $Price) {
                    dies(-1, "余额不足，请先充值！");
                }
            }

            if ($UserData['up'] > 0) {
                //获取上级成本
                $Res = getPriceAdjustRecord($UserData['up'], $Goods['id']);
                //上级在亏本卖
                if ($Res['price_after_adjust'] < $Res['cost_price']) {
                    if ($Res['User']['money'] < ($Res['cost_price'] - $Res['price_after_adjust'])) {
                        dies(-1, "上级余额不足，无法下单！");
                    }
                }
            }
            $orderData = [
                'name' => $Goods['name'],
                'pt' => $Data['pt'],
                'user' => $Data['user'],
                'out_trade_no' => $order_no,
                'addtime' => date('Y-m-d H:i:s'),
                'code' => 0,
                'status' => 0,
                'num' => calculateOrderNum($Goods, $DataRes['input']),
                'ip' => userip(),
                'value' => json_encode($DataRes['input']),
                'uid' => '',
                'data' => json_encode($Data),
                'price' => sprintf("%.2f", round($Price, 2))
            ];

            $inviteCode = $_COOKIE[md5('invite_' . href())];
            if (!empty($inviteCode)) {
                $orderData['invite_code'] = $inviteCode;
            }

            //获取支付信息
            if ($Data['pay'] != 'type_money' && !$isFreeGoods) {
                if ($judge && $judge['sub_data']['pay_code'] == 1) {
                    $PayRes = getPayList($Data['pay'], $judge['id'], $Price);
                } else {
                    $PayRes = getPayList($Data['pay']);
                }
                if ($PayRes) {
                    $orderData['pid'] = $PayRes['id'];
                } else {
                    // 如果没有获取到支付通道，提示用户切换支付方式
                    dies(-1, "暂无支付通道，请切换其他方式！");
                }
            }
            if ($Data['pay'] == 'type_money' || $UserData) {
                $orderData['uid'] = $UserData['id'];
            }
            if ($judge) {
                $orderData['mid'] = $judge['id'];
            }

            $createCtx = [
                'order' => $orderData,
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
                'goods' => $Goods,
                'price' => $Price,
            ];
            if (function_exists('plugin_fire') && !plugin_fire('order.create.before', $createCtx)) {
                dies(-1, plugin_abort_msg($createCtx, '下单被插件拦截'));
            }
            if (!empty($createCtx['order']) && is_array($createCtx['order'])) {
                $orderData = $createCtx['order'];
            }

            $DB->insert('order', $orderData);
            $createdOid = $DB->id();
            if (function_exists('plugin_fire')) {
                $afterCreateCtx = [
                    'order_id' => $createdOid,
                    'out_trade_no' => $order_no,
                    'order' => $orderData,
                    'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
                ];
                plugin_fire('order.create.after', $afterCreateCtx);
            }
            if ($Data['pay'] == 'type_money' || $isFreeGoods) {
                $oid = $createdOid;

                $payBeforeCtx = [
                    'order_id' => $oid,
                    'out_trade_no' => $order_no,
                    'amount' => $Price,
                    'pay_type' => (isset($Data['pay']) ? $Data['pay'] : 'type_money'),
                    'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
                ];
                if (function_exists('plugin_fire') && !plugin_fire('order.pay.before', $payBeforeCtx)) {
                    dies(-1, plugin_abort_msg($payBeforeCtx, '支付被插件拦截'));
                }

                // 如果是免费商品，记录领取
                if ($isFreeGoods) {
                    recordFreeGoodsClaim($Data['pt'], $oid, $Goods['name'], $order_no);
                }

                // 只有非免费商品才扣钱
                if ($Price > 0) {
                    userBalanceOperation($UserData['id'], -$Price);
                }

                // ⭐ 分站余额支付：从分站长账户扣除差价（成本 - 售价）
                // 判断条件：1. 不是免费商品 2. 存在分站($judge) 3. 订单来自分站($orderData['mid']) 4. 下单用户不是分站长自己
                if (!$isFreeGoods && $judge && !empty($orderData['mid']) && $orderData['mid'] == $judge['id'] && $orderData['uid'] != $judge['id']) {
                    // 重新获取分站长最新余额，确保准确性
                    $judgeLatest = $DB->get('user', ['id', 'money', 'grade'], ['id' => $judge['id']]);
                    $beforeMoney = $judgeLatest ? $judgeLatest['money'] : 0;

                    // 调试：获取等级信息和折扣说明
                    $gradeInfo = '';
                    $discountDesc = '';
                    if ($judgeLatest && $judgeLatest['grade'] > 0) {
                        $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
                        if (count($Grade) >= $judgeLatest['grade']) {
                            $gradeData = $Grade[$judgeLatest['grade'] - 1];
                            $typeText = $gradeData['type'] == 1 ? '百分比折扣' : '固定金额折扣';
                            $valueText = $gradeData['type'] == 1 ? "{$gradeData['value']}%" : "{$gradeData['value']}元";
                            $gradeInfo = "，等级：{$judgeLatest['grade']}级，折扣类型：{$typeText}，折扣值：{$valueText}";
                        }
                    }

                    // 获取订单份数
                    $orderNum = $orderData['num'];

                    // 使用 calculatePrice 函数计算各种价格
                    // 1. 基础成本价格（不含分站调价，不含等级折扣，含全局加价和多份折扣）
                    //    传入 false 作为用户，这样不会应用等级折扣
                    $BaseCostPrice = calculatePrice($Goods, $Data, $conf, false, true, false);

                    // 2. 分站长拿货成本（不含分站调价，含等级折扣，含全局加价和多份折扣）
                    //    传入 $judgeLatest 作为用户，这样会应用分站长的等级折扣
                    $FzCostPrice = calculatePrice($Goods, $Data, $conf, $judgeLatest, true, false);

                    // 3. 用户实际支付价格（已在前面计算过，直接使用）
                    $UserPayPrice = $Price;

                    // 获取多份折扣描述信息（用于日志）
                    $discountDesc = '';
                    if (!empty($Goods['discounts'])) {
                        $discountsList = array();
                        foreach (explode(',', $Goods['discounts']) as $discount) {
                            $parts = explode('|', $discount);
                            if (count($parts) >= 2) {
                                $discountsList[] = array((int) $parts[0], (float) $parts[1]);
                            }
                        }
                        usort($discountsList, function ($a, $b) {
                            return ($a[0] == $b[0]) ? 0 : (($a[0] < $b[0]) ? 1 : -1);
                        });

                        foreach ($discountsList as $discount) {
                            if ($orderNum >= $discount[0]) {
                                $discountDesc = "（已应用多份折扣：{$discount[0]}份={$discount[1]}元）";
                                break;
                            }
                        }
                    }

                    // 4. 计算分站长权限优惠金额
                    $FzDiscount = $BaseCostPrice - $FzCostPrice;

                    // 5. 计算总差价（商品基础成本 - 用户实际支付）
                    $TotalDiff = $BaseCostPrice - $UserPayPrice;

                    // 6. 分站长实际应扣款 = 总差价 - 分站长权限优惠
                    $FzMoney = $TotalDiff - $FzDiscount;

                    // 计算单价信息（用于日志）
                    $originalPrice = (float) ((isset($Goods['price']) ? $Goods['price'] : 0));
                    $baseSinglePrice = round($BaseCostPrice / $orderNum, 2);
                    $fzSinglePrice = round($FzCostPrice / $orderNum, 2);

                    // 根据tx_type决定扣除金额
                    if ($conf['tx_type'] == 2) {
                        // tx_type=2：不发提成，扣差价
                        if ($FzMoney > 0) {
                            $afterMoney = $beforeMoney - $FzMoney;
                            $FzMsg = "分站余额支付，订单编号：{$order_no}，商品原价：{$originalPrice}元/份，份数：{$orderNum}{$discountDesc}，系统销售价 {$BaseCostPrice}元（{$baseSinglePrice}元/份），您的拿货价 {$FzCostPrice}元（{$fzSinglePrice}元/份）{$gradeInfo}，您的权限优惠 {$FzDiscount}元，用户实际支付 {$UserPayPrice}元，总差价 {$TotalDiff}元，权限优惠抵扣 {$FzDiscount}元，实际应扣款【{$FzMoney}】元！扣款前余额：{$beforeMoney}元，扣款后余额：{$afterMoney}元";
                        } else {
                            // 如果实际应扣款 <= 0，说明分站长赚了
                            $FzMoney = 0;
                            $profitMoney = abs($FzCostPrice - $UserPayPrice);
                            $FzMsg = "分站余额支付，订单编号：{$order_no}，商品原价：{$originalPrice}元/份，份数：{$orderNum}{$discountDesc}，系统销售价 {$BaseCostPrice}元（{$baseSinglePrice}元/份），您的拿货价 {$FzCostPrice}元（{$fzSinglePrice}元/份）{$gradeInfo}，您的权限优惠 {$FzDiscount}元，用户实际支付 {$UserPayPrice}元，您赚取了 {$profitMoney}元！当前余额：{$beforeMoney}元";
                        }
                    } else {
                        // tx_type=1：发提成，扣差价
                        if ($FzMoney > 0) {
                            $afterMoney = $beforeMoney - $FzMoney;
                            $FzMsg = "分站余额支付，订单编号：{$order_no}，商品原价：{$originalPrice}元/份，份数：{$orderNum}{$discountDesc}，系统销售价 {$BaseCostPrice}元（{$baseSinglePrice}元/份），您的拿货价 {$FzCostPrice}元（{$fzSinglePrice}元/份）{$gradeInfo}，您的权限优惠 {$FzDiscount}元，用户实际支付 {$UserPayPrice}元，总差价 {$TotalDiff}元，权限优惠抵扣 {$FzDiscount}元，实际应扣款【{$FzMoney}】元！扣款前余额：{$beforeMoney}元，扣款后余额：{$afterMoney}元";
                        } else {
                            // 如果实际应扣款 <= 0，说明分站长赚了
                            $FzMoney = 0;
                            $profitMoney = abs($FzCostPrice - $UserPayPrice);
                            $FzMsg = "分站余额支付，订单编号：{$order_no}，商品原价：{$originalPrice}元/份，份数：{$orderNum}{$discountDesc}，系统销售价 {$BaseCostPrice}元（{$baseSinglePrice}元/份），您的拿货价 {$FzCostPrice}元（{$fzSinglePrice}元/份）{$gradeInfo}，您的权限优惠 {$FzDiscount}元，用户实际支付 {$UserPayPrice}元，您赚取了 {$profitMoney}元！当前余额：{$beforeMoney}元";
                        }
                    }

                    // 只有差价大于0时才从分站长账户扣款
                    if ($FzMoney > 0) {
                        userBalanceOperation($judge['id'], -$FzMoney);
                        userlog("分站余额支付", $FzMsg, -$FzMoney, $judge['id']);
                    } else {
                        // 分站长赚取差价，记录日志但不扣款
                        userlog("分站余额支付", $FzMsg, 0, $judge['id']);
                    }
                }

                if ($UserData['up'] > 0) {
                    $Sj = $DB->get('user', '*', ['id' => $UserData['up']]);
                    userPriceUp($UserData, $Sj, $Goods, $Data);
                }
                $DB->update('order', ['status' => 1], ['id' => $oid]);

                if (function_exists('plugin_order_status_changed')) {
                    plugin_order_status_changed($oid, 0, 1, [
                        'out_trade_no' => $order_no,
                        'source' => 'balance_pay',
                    ]);
                }
                if (function_exists('plugin_order_pay_after')) {
                    $paidOrder = $DB->get('order', '*', ['id' => $oid]);
                    plugin_order_pay_after($paidOrder ?: $orderData, [
                        'pay_type' => (isset($Data['pay']) ? $Data['pay'] : 'type_money'),
                        'source' => 'balance_pay',
                    ]);
                }

                // 日志记录
                if ($Price > 0) {
                    userlog('账户下单', "订单提交成功，此次消费【" . $Price . "】元！账户内剩余余额为：" . ($UserData['money'] - $Price) . " 元！", -$Price, $UserData['id']);
                } else {
                    userlog('免费商品领取', "成功领取免费商品【{$Goods['name']}】，订单编号：{$order_no}", 0, $UserData['id']);
                }


                $Order = $DB->get('order', '*', ['id' => $oid]);

                $InputValue = getInputValue($Goods, $Order);
                push_([
                    '新增订单',
                    '您网站有新的订单啦！',
                    "下单账号：" . $InputValue['user'],
                    "下单密码：" . $InputValue['pass'],
                    "下单课程：" . $InputValue['kcname'],
                    "下单产品：{$Goods['name']}",
                    "下单IP：" . userip(),
                    "下单用户：" . (empty($orderData['uid']) ? '游客' : $orderData['uid']),
                    "来源站点：" . (empty($orderData['mid']) ? '主站' : $orderData['mid']),
                    "支付方式：" . getPayName($Data['pay']),
                    "支付金额：{$orderData['price']} 元",
                    "订单编号：{$order_no}"
                ]);
                if ($conf['add_order_pay'] == 1) {
                    addOrder($orderData);
                }

                // 提示信息
                if ($Price > 0) {
                    dies(4, "订单提交成功，此次消费【" . $Price . "】元！账户内剩余余额为：" . ($UserData['money'] - $Price) . " 元！");
                } else {
                    dies(4, "恭喜您！成功领取免费商品【{$Goods['name']}】！订单编号：{$order_no}");
                }
            }
            $DB->insert('pay', ['out_trade_no' => $order_no, 'code' => 0, 'status' => 0]);
            if (!empty($Data['money_token'])) {
                self::handleTokenPayment($DB, $tokenInfo, $Price, $order_no);
            }
            dier(['code' => 1, 'url' => is_https(false) . $_SERVER['HTTP_HOST'] . '/api.php?act=add&type=2&order_no=' . $order_no]);
        } else {
            $order_no = $Data['order_no'];
            $Order = $DB->get('order', '*', ['out_trade_no' => $order_no]);
            if (empty($Order)) {
                dier(['code' => -1, 'msg' => '订单不存在！']);
            }
            $Order['data'] = json_decode($Order['data'], true);
            $Goods = $DB->get('goods', '*', ['id' => $Order['data']['pt']]);
            if (empty($Goods)) {
                dier(['code' => -1, 'msg' => '商品不存在！']);
            }

            $judge = login_data::judge();
            if ($judge && $judge['sub_data']['pay_code'] == 1) {
                if ($Order['price'] < $judge['money']) {
                    $conf['partner'] = $judge['sub_data']['partner'];
                    $conf['key'] = $judge['sub_data']['key'];
                    $conf['apiurl'] = $judge['sub_data']['apiurl'];
                } else {
                    userlog("分站支付", "分站支付失败，余额不足，此次消费【" . $Order['price'] . "】元！分站内剩余余额为：" . ($judge['money']) . " 元！", 0, $judge['id']);
                }
            }

            if (empty($Order['pid'])) {
                $PayRes = $DB->get('payment_interface', '*', ['code' => 1, $Order['data']['pay'] => 1, 'uid' => 0]);
                if (!$PayRes) {
                    show_msg("提示", "支付方式：{$Order['data']['pay']} 不存在！", 2);
                }
            } else {
                $PayRes = $DB->get('payment_interface', '*', ['id' => $Order['pid']]);
                if (!$PayRes) {
                    show_msg("提示", "支付ID：{$Order['pid']} 不存在！", 2);
                }
            }

            if (class_exists('EpayPay')) {
                EpayPay::applyChannel($PayRes);
            } else {
                $conf['apiurl'] = $PayRes['apiurl'];
                $conf['partner'] = $PayRes['partner'];
                $conf['key'] = $PayRes['keys'];
                $conf['payType'] = $PayRes['payType'];
                $conf['ext1'] = $PayRes['ext1'];
            }

            //发起支付
            createPay($Order, $order_no, $Goods['name'], is_https(false) . $_SERVER['HTTP_HOST'] . '/api.php?act=3HsDepay', is_https(false) . $_SERVER['HTTP_HOST'] . '/api.php?act=4HsDepay');
        }
    }
    private static function checkAndIncrementLimit($IndName, $limitation)
    {
        CookieCache::$Key = $IndName;
        $currentCount = CookieCache::Return();
        if ($currentCount !== false && (int) $currentCount >= (int) $limitation) {
            dies(-1, "每分钟只能查询[" . $limitation . "]次！");
        }
        if ($currentCount == false) {
            CookieCache::add(0, 60);
            $currentCount = 0;
        }
    }
    public static function getSession($key, $type = 1)
    {
        CookieCache::$Key = $key;
        $Res = CookieCache::Return();
        if (empty($Res)) {
            return [];
        }
        if ($type == 1) {
            return json_decode($Res, true);
        }
        return $Res;
    }
    public static function addSession($key, $value, $num = false)
    {
        global $conf;
        if ($num) {
            $conf['session'] = 10;
        }
        session_start();
        CookieCache::$Key = $key;
        CookieCache::add($value, (60 * (int) $conf['session']));
    }

    public static function delSession($key)
    {
        session_start();
        CookieCache::del($key);
    }

    private static function RetWk()
    {
        dier([
            'code' => 1,
            'data' => [
                ['id' => '72648186471|12312323|35162435123', 'name' => 'Unit 6:Go green! > 新标准大学英语（第三版）视听说教程1 20000281788'],
                ['id' => '', 'name' => "测试2\n测试！"],
                ['id' => '', 'name' => '测试3'],
            ]
        ]);
    }
    /**
     * 批量下单
     */

    public static function batchOrderAdd($Data)
    {

        global $DB, $conf, $Data, $UserData, $judge;
        if ($Data['pay'] != 'type_money') {
            dies(-1, "批量下单只支持余额支付！");
        }

        if ($UserData['code'] != 1) {
            dies(-1, "批量下单只支持余额下单，请登录用户中心后再试！");
        }

        $orderDataList = json_decode($Data['orderData'], true);
        $Goods = $DB->get('goods', '*', ['id' => $orderDataList[0]['pt']]);
        if (empty($Goods)) {
            dies(-1, "商品不存在！");
        }
        $orderData = [];
        $Price = 0;
        foreach ($orderDataList as $order) {
            $price2 = calculatePrice($Goods, $order, $conf, $UserData);
            $order_no = generateOrderNo();
            $DataRes = setOrder($order);
            $OrderObj = [
                'name' => $Goods['name'],
                'pt' => $order['pt'],
                'user' => $order[1],
                'out_trade_no' => $order_no,
                'addtime' => date('Y-m-d H:i:s'),
                'code' => 0,
                'status' => 0,
                'num' => calculateOrderNum($Goods, $DataRes['input']),
                'ip' => userip(),
                'value' => json_encode($DataRes['input']),
                'uid' => $UserData['id'],
                'data' => json_encode($order),
                'price' => sprintf("%.2f", round($price2, 2))
            ];

            $Price += $price2;

            $inviteCode = $_COOKIE[md5('invite_' . href())];
            if (!empty($inviteCode)) {
                $OrderObj['invite_code'] = $inviteCode;
            }

            if ($judge) {
                $OrderObj['mid'] = $judge['id'];
            }
            $orderData[] = $OrderObj;
        }
        if ($UserData['money'] < $Price) {
            dies(-1, "余额不足，请先充值！");
        }

        foreach ($orderData as $order) {
            $DB->insert('order', $order);
            $oid = $DB->id();
            $order['data'] = json_decode($order['data'], true);
            $orderPrice = (float)$order['price'];
            $isFreeGoods = ($orderPrice == 0);

            $Res = self::autoSubmitOrderOnce($order, $Goods, 2);

            // ⭐ 分站余额支付：从分站长账户扣除差价（成本 - 售价）
            // 判断条件：1. 不是免费商品 2. 存在分站($judge) 3. 订单来自分站($order['mid']) 4. 下单用户不是分站长自己
            if (!$isFreeGoods && $judge && !empty($order['mid']) && $order['mid'] == $judge['id'] && $order['uid'] != $judge['id']) {
                // 重新获取分站长最新余额，确保准确性
                $judgeLatest = $DB->get('user', ['id', 'money', 'grade'], ['id' => $judge['id']]);
                $beforeMoney = $judgeLatest ? (float)$judgeLatest['money'] : 0;

                // 获取等级信息和折扣说明
                $gradeInfo = '';
                $discountDesc = '';
                if ($judgeLatest && $judgeLatest['grade'] > 0) {
                    $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
                    if (count($Grade) >= $judgeLatest['grade']) {
                        $gradeData = $Grade[$judgeLatest['grade'] - 1];
                        $typeText = $gradeData['type'] == 1 ? '百分比折扣' : '固定金额折扣';
                        $valueText = $gradeData['type'] == 1 ? "{$gradeData['value']}%" : "{$gradeData['value']}元";
                        $gradeInfo = "，等级：{$judgeLatest['grade']}级，折扣类型：{$typeText}，折扣值：{$valueText}";
                    }
                }

                // 获取订单份数
                $orderNum = $order['num'];

                // 使用 calculatePrice 函数计算各种价格
                // 1. 基础成本价格（不含分站调价，不含等级折扣，含全局加价和多份折扣）
                //    传入 false 作为用户，这样不会应用等级折扣
                $BaseCostPrice = calculatePrice($Goods, $order['data'], $conf, false, true, false);

                // 2. 分站长拿货成本（不含分站调价，含等级折扣，含全局加价和多份折扣）
                //    传入 $judgeLatest 作为用户，这样会应用分站长的等级折扣
                $FzCostPrice = calculatePrice($Goods, $order['data'], $conf, $judgeLatest, true, false);

                // 3. 用户实际支付价格（已在前面计算过，直接使用）
                $UserPayPrice = $orderPrice;

                // 获取多份折扣描述信息（用于日志）
                if (!empty($Goods['discounts'])) {
                    $discountsList = array();
                    foreach (explode(',', $Goods['discounts']) as $discount) {
                        $parts = explode('|', $discount);
                        if (count($parts) >= 2) {
                            $discountsList[] = array((int) $parts[0], (float) $parts[1]);
                        }
                    }
                    usort($discountsList, function ($a, $b) {
                        return ($a[0] == $b[0]) ? 0 : (($a[0] < $b[0]) ? 1 : -1);
                    });

                    foreach ($discountsList as $discount) {
                        if ($orderNum >= $discount[0]) {
                            $discountDesc = "（已应用多份折扣：{$discount[0]}份={$discount[1]}元）";
                            break;
                        }
                    }
                }

                // 4. 计算分站长权限优惠金额
                $FzDiscount = $BaseCostPrice - $FzCostPrice;

                // 5. 计算总差价（商品基础成本 - 用户实际支付）
                $TotalDiff = $BaseCostPrice - $UserPayPrice;

                // 6. 分站长实际应扣款 = 总差价 - 分站长权限优惠
                $FzMoney = $TotalDiff - $FzDiscount;

                // 计算单价信息（用于日志）
                $originalPrice = (float) ((isset($Goods['price']) ? $Goods['price'] : 0));
                $baseSinglePrice = round($BaseCostPrice / $orderNum, 2);
                $fzSinglePrice = round($FzCostPrice / $orderNum, 2);

                // 根据tx_type决定扣除金额
                if ($conf['tx_type'] == 2) {
                    // tx_type=2：不发提成，扣差价
                    if ($FzMoney > 0) {
                        $afterMoney = $beforeMoney - $FzMoney;
                        $FzMsg = "分站余额支付，订单编号：{$order['out_trade_no']}，商品原价：{$originalPrice}元/份，份数：{$orderNum}{$discountDesc}，系统销售价 {$BaseCostPrice}元（{$baseSinglePrice}元/份），您的拿货价 {$FzCostPrice}元（{$fzSinglePrice}元/份）{$gradeInfo}，您的权限优惠 {$FzDiscount}元，用户实际支付 {$UserPayPrice}元，总差价 {$TotalDiff}元，权限优惠抵扣 {$FzDiscount}元，实际应扣款【{$FzMoney}】元！扣款前余额：{$beforeMoney}元，扣款后余额：{$afterMoney}元";
                    } else {
                        // 如果实际应扣款 <= 0，说明分站长赚了
                        $FzMoney = 0;
                        $profitMoney = abs($FzCostPrice - $UserPayPrice);
                        $FzMsg = "分站余额支付，订单编号：{$order['out_trade_no']}，商品原价：{$originalPrice}元/份，份数：{$orderNum}{$discountDesc}，系统销售价 {$BaseCostPrice}元（{$baseSinglePrice}元/份），您的拿货价 {$FzCostPrice}元（{$fzSinglePrice}元/份）{$gradeInfo}，您的权限优惠 {$FzDiscount}元，用户实际支付 {$UserPayPrice}元，您赚取了 {$profitMoney}元！当前余额：{$beforeMoney}元";
                    }
                } else {
                    // tx_type=1：发提成，扣差价
                    if ($FzMoney > 0) {
                        $afterMoney = $beforeMoney - $FzMoney;
                        $FzMsg = "分站余额支付，订单编号：{$order['out_trade_no']}，商品原价：{$originalPrice}元/份，份数：{$orderNum}{$discountDesc}，系统销售价 {$BaseCostPrice}元（{$baseSinglePrice}元/份），您的拿货价 {$FzCostPrice}元（{$fzSinglePrice}元/份）{$gradeInfo}，您的权限优惠 {$FzDiscount}元，用户实际支付 {$UserPayPrice}元，总差价 {$TotalDiff}元，权限优惠抵扣 {$FzDiscount}元，实际应扣款【{$FzMoney}】元！扣款前余额：{$beforeMoney}元，扣款后余额：{$afterMoney}元";
                    } else {
                        // 如果实际应扣款 <= 0，说明分站长赚了
                        $FzMoney = 0;
                        $profitMoney = abs($FzCostPrice - $UserPayPrice);
                        $FzMsg = "分站余额支付，订单编号：{$order['out_trade_no']}，商品原价：{$originalPrice}元/份，份数：{$orderNum}{$discountDesc}，系统销售价 {$BaseCostPrice}元（{$baseSinglePrice}元/份），您的拿货价 {$FzCostPrice}元（{$fzSinglePrice}元/份）{$gradeInfo}，您的权限优惠 {$FzDiscount}元，用户实际支付 {$UserPayPrice}元，您赚取了 {$profitMoney}元！当前余额：{$beforeMoney}元";
                    }
                }

                // 只有差价大于0时才从分站长账户扣款
                if ($FzMoney > 0) {
                    userBalanceOperation($judge['id'], -$FzMoney);
                    userlog("分站余额支付", $FzMsg, -$FzMoney, $judge['id']);
                } else {
                    // 分站长赚取差价，记录日志但不扣款
                    userlog("分站余额支付", $FzMsg, 0, $judge['id']);
                }
            }

            if ($UserData['up'] > 0) {
                $Sj = $DB->get('user', '*', ['id' => $UserData['up']]);
                $Da = json_decode($order['data'], true);
                $Da['notificationType'] = 'wxpush';
                $Da['pay'] = 'type_money';
                $Da['type'] = 1;
                userPriceUp($UserData, $Sj, $Goods, $Da);
            }
            $DB->update('order', ['status' => 1], ['id' => $oid]);
        }
        userBalanceOperation($UserData['id'], -$Price);
        userlog('账户下单', "订单提交成功，此次消费【" . $Price . "】元！账户内剩余余额为：" . ($UserData['money'] - $Price) . " 元！", -$Price, $UserData['id']);
        dies(4, "批量下单成功！扣除余额：" . $Price . " 元！账户内剩余余额为：" . ($UserData['money'] - $Price) . " 元！");
    }


    public static function getWk()
    {
        global $conf, $DB, $Data, $UserData;
        $Ret = [];

        if ($conf['getwk_code'] == 1) {
            self::RetWk();
        }

        $IndName = md5(href() . $Data['user']);

        if (!empty($conf['limitation'])) {
            self::checkAndIncrementLimit($IndName, $conf['limitation']);
        }
        // 获取商品信息
        $Goods = $DB->get('goods', '*', ['id' => $Data['pt']]);
        if (empty($Goods)) {
            dies(-1, "查询失败，商品查找失败！");
        }
        // 获取平台信息
        $Hy = $DB->get('url', '*', ['id' => $Goods['aid']]);
        if (empty($Hy)) {
            dies(-1, "查询失败，平台查找失败！");
        }
        $Data['goods'] = $Goods;

        if (empty($Data[0])) {
            $Data[0] = '自动识别';
        }

        // 查课前置钩子：可拦截 / 改参 / response 短路
        $wkBeforeCtx = [
            'params' => $Data,
            'goods' => $Goods,
            'hy' => $Hy,
            'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
        ];
        if (function_exists('plugin_fire') && !plugin_fire('course.query.before', $wkBeforeCtx)) {
            dies(-1, plugin_abort_msg($wkBeforeCtx, '查课被插件拦截'));
        }
        if (!empty($wkBeforeCtx['response']) && is_array($wkBeforeCtx['response'])) {
            dier($wkBeforeCtx['response']);
        }
        if (!empty($wkBeforeCtx['params']) && is_array($wkBeforeCtx['params'])) {
            $Data = $wkBeforeCtx['params'];
        }

        include_once __DIR__ . '/includes/router.php';
        $router = new Router();
        $Data['controller'] = 'GetWk';
        $Data['processor'] = $Hy['class_name'];
        $Res = $router->callErjiuAdmin($Data, $Hy);
        if (!empty($conf['limitation'])) {
            CookieCache::$Key = $IndName;
            CookieCache::indecry(1);
        }
        if ($Res['code'] == -1) {
            dies(-1, "源台返回信息：" . $Res['msg']);
        }

        if (function_exists('plugin_filter')) {
            $Res = plugin_filter('course.query.filter', $Res, [
                'params' => $Data,
                'goods' => $Goods,
                'hy' => $Hy,
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            ]);
            if (!is_array($Res)) {
                dies(-1, '查课结果被插件改写为非法格式');
            }
        }
        if (function_exists('plugin_fire')) {
            $wkAfterCtx = [
                'result' => $Res,
                'params' => $Data,
                'goods' => $Goods,
                'hy' => $Hy,
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            ];
            plugin_fire('course.query.after', $wkAfterCtx);
            if (!empty($wkAfterCtx['result']) && is_array($wkAfterCtx['result'])) {
                $Res = $wkAfterCtx['result'];
            }
        }
        dier($Res);
    }
    public static function xiaochu_en($string, $skey = 'jingjian')
    {
        return GlobalHelper::xiaochu_en($string, $skey);
    }
    public static function xiaochu_de($string, $skey = 'jingjian')
    {
        return GlobalHelper::xiaochu_de($string, $skey);
    }
    public static function logs($data = null, $type = 1, $url = "/config.php")
    {
        return GlobalHelper::encryptedFile($data, $type, $url, GlobalHelper::CRYPTO_KEY_DEFAULT);
    }
    public static function getOrder()
    {
        global $UserData, $DB, $userip, $Data, $conf, $date;
        if (empty($Data['user'])) {
            dies(-1, "请输入手机号或学号查询！");
        }

        // 查单前置钩子
        $oqBeforeCtx = [
            'params' => $Data,
            'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            'ip' => (isset($userip) ? $userip : ''),
        ];
        if (function_exists('plugin_fire') && !plugin_fire('order.query.before', $oqBeforeCtx)) {
            dies(-1, plugin_abort_msg($oqBeforeCtx, '查单被插件拦截'));
        }
        if (!empty($oqBeforeCtx['response']) && is_array($oqBeforeCtx['response'])) {
            dier($oqBeforeCtx['response']);
        }
        if (!empty($oqBeforeCtx['params']) && is_array($oqBeforeCtx['params'])) {
            $Data = $oqBeforeCtx['params'];
        }

        if (!empty($Data['id'])) {
            $SQL['id[!]'] = $Data['id'];
        }
        $SQL['LIMIT'] = 1;
        $SQL['ext2'] = 1;
        $Hy = $DB->get('url', '*', $SQL);
        if (empty($Hy)) {
            dies(2, "所有货源均已查询！");
        }
        include_once __DIR__ . '/includes/router.php';
        $router = new Router();
        $Data['controller'] = 'Query';
        $Data['processor'] = $Hy['class_name'];
        $Res = $router->callErjiuAdmin($Data, $Hy);
        if (empty($Res)) {
            dier(['code' => 1, 'id' => $Hy['id'], 'msg' => '查询失败，返回接口为空！请稍后再试！', 'data' => []]);
        }
        $Res = json_encode($Res, JSON_UNESCAPED_UNICODE);

        $ext3 = $Hy['ext3'];

        //关键词替换 - 从ext3解析替换规则
        $replaceRules = [];
        if (!empty($ext3)) {
            $lines = explode("\n", $ext3);
            foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line) && strpos($line, '|') !== false) {
                    $parts = explode('|', $line, 2);
                    if (count($parts) == 2) {
                        $replaceRules[trim($parts[0])] = trim($parts[1]);
                    }
                }
            }
        }

        if (!empty($replaceRules)) {
            $Res = replaceKeywords($Res, $replaceRules);
        }

        $Res = json_decode($Res, true);

        $KeyName = md5(userip());
        $SQL = ['keys' => $KeyName, 'value' => $Data['user'], 'addtime' => $date];
        $SQL2 = ['OR' => ['keys' => $KeyName], 'ORDER' => ['addtime' => 'DESC'], 'LIMIT' => [0, 10]];
        if ($UserData) {
            $SQL['uid'] = $UserData['id'];
            $SQL['OR']['uid'] = $UserData['id'];
        }
        $DB->insert('query_log', $SQL);
        $id = $DB->select('query_log', 'id', $SQL2);
        $DB->delete('query_log', ['id[!]' => $id]);
        if (!empty($conf['debug']) && (int)$conf['debug'] === 1) {
            dier(['code' => -1, 'data' => [], 'msg' => '查询成功，请查看浏览器请求日志！']);
        }
        if ($Res['code'] != 1) {
            $failRet = ['code' => 1, 'id' => $Hy['id'], 'data' => [], 'msg' => $Res['msg']];
        } else {
            $failRet = ['code' => 1, 'id' => $Hy['id'], 'data' => $Res['data'], 'msg' => '查询成功'];
        }

        if (function_exists('plugin_filter')) {
            $failRet = plugin_filter('order.query.filter', $failRet, [
                'params' => $Data,
                'hy' => $Hy,
                'raw' => $Res,
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            ]);
            if (!is_array($failRet)) {
                dies(-1, '查单结果被插件改写为非法格式');
            }
        }
        if (function_exists('plugin_fire')) {
            $oqAfterCtx = [
                'result' => $failRet,
                'params' => $Data,
                'hy' => $Hy,
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            ];
            plugin_fire('order.query.after', $oqAfterCtx);
            if (!empty($oqAfterCtx['result']) && is_array($oqAfterCtx['result'])) {
                $failRet = $oqAfterCtx['result'];
            }
        }
        dier($failRet);
    }
    public static function budan()
    {
        global $DB, $conf, $Data, $userip, $UserData;
        test(['id|e'], '', $Data);

        $bdBeforeCtx = [
            'params' => $Data,
            'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            'ip' => (isset($userip) ? $userip : ''),
        ];
        if (function_exists('plugin_fire') && !plugin_fire('order.budan.before', $bdBeforeCtx)) {
            dies(-1, plugin_abort_msg($bdBeforeCtx, '补单被插件拦截'));
        }
        if (!empty($bdBeforeCtx['response']) && is_array($bdBeforeCtx['response'])) {
            dier($bdBeforeCtx['response']);
        }
        if (!empty($bdBeforeCtx['params']) && is_array($bdBeforeCtx['params'])) {
            $Data = $bdBeforeCtx['params'];
        }

        include_once __DIR__ . '/includes/router.php';
        $router = new Router();
        $Hy = $DB->get('url', '*', ['id' => $Data['aid']]);
        if (empty($Hy)) {
            dies(-1, "查询失败，平台查找失败！");
        }
        $Data['processor'] = $Hy['class_name'];
        $Data['controller'] = 'budan';
        $Res = $router->callErjiuAdmin($Data, $Hy);

        if (function_exists('plugin_filter')) {
            $Res = plugin_filter('order.budan.filter', $Res, [
                'params' => $Data,
                'hy' => $Hy,
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            ]);
            if (!is_array($Res)) {
                dies(-1, '补单结果被插件改写为非法格式');
            }
        }
        if (function_exists('plugin_fire')) {
            $bdAfterCtx = [
                'result' => $Res,
                'params' => $Data,
                'hy' => $Hy,
                'uid' => (isset($UserData['id']) ? $UserData['id'] : 0),
            ];
            plugin_fire('order.budan.after', $bdAfterCtx);
            if (!empty($bdAfterCtx['result']) && is_array($bdAfterCtx['result'])) {
                $Res = $bdAfterCtx['result'];
            }
        }
        dier($Res);
    }
    public static function getGoods()
    {
        global $conf, $DB, $Data;
        $UserData = login_data::user_data();
        if ($UserData) {
            $UID = $UserData['id'];
        } else {
            $UID = userip();
        }

        // 获取隐藏的分类ID
        $hiddenClassIds = getHiddenClassIds();

        // 检测是否是分站访问
        $judge = login_data::judge();
        $delistedGoodsIds = [];
        if ($judge && isset($judge['sub_data']['delisted_product'])) {
            // 获取下架商品ID列表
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

        // 构建商品查询条件
        $goodsWhere = ['code' => 1];
        if (!empty($delistedGoodsIds)) {
            // 排除下架商品
            $goodsWhere['id[!]'] = $delistedGoodsIds;
        }

        if ((int) $conf['classCode'] != 1) {
            // 如果有隐藏的分类，过滤该分类下的商品
            if (!empty($hiddenClassIds)) {
                $goodsWhere['cid[!]'] = $hiddenClassIds;
            }
            $goodsWhere['ORDER'] = ['sort' => obj_default('sort', 'DESC')];
            $Con = $DB->select('goods', '*', $goodsWhere);
            $list2 = add_price($Con);
            foreach ($list2 as $k => $v) {
                $list2[$k]['is_collect'] = $DB->get('collect', '*', ['uid' => $UID, 'pid' => $v['id']]) ? true : false;
            }
            if (function_exists('plugin_filter')) {
                $list2 = plugin_filter('goods.list.filter', $list2, [
                    'uid' => is_numeric($UID) ? $UID : 0,
                    'grade' => (isset($UserData['grade']) ? $UserData['grade'] : 0),
                    'source' => 'getGoods',
                ]);
            }
            dier(['code' => 1, 'data' => $list2]);
        } else if ((int) $conf['classCode'] == 1) {
            // 查询分类，排除隐藏的分类
            $classWhere = ['code' => 1, 'ORDER' => ['sort' => $conf['sort']]];
            if (!empty($hiddenClassIds)) {
                $classWhere['cid[!]'] = $hiddenClassIds;
            }
            $Class = $DB->select('class', '*', $classWhere);
            $Cids = array_column($Class, 'cid');
            $classGoodsWhere = $goodsWhere;
            $classGoodsWhere['cid'] = $Cids;
            $classGoodsWhere['ORDER'] = ['sort' => $conf['sort']];
            $Con = $DB->select('goods', '*', $classGoodsWhere);
            $li = [];
            $allList = add_price($Con);
            if (function_exists('plugin_filter')) {
                $allList = plugin_filter('goods.list.filter', $allList, [
                    'uid' => is_numeric($UID) ? $UID : 0,
                    'grade' => (isset($UserData['grade']) ? $UserData['grade'] : 0),
                    'source' => 'getGoods_all',
                ]);
            }
            $li[] = ['cid' => -1, 'name' => '全部商品', 'data' => $allList];
            foreach ($Class as $k) {
                $classWhere = $goodsWhere;
                $classWhere['cid'] = $k['cid'];
                $classWhere['ORDER'] = ['sort' => $conf['sort']];
                $Res = $DB->select('goods', '*', $classWhere);
                $k['data'] = add_price($Res);
                // 为每个商品添加收藏状态
                foreach ($k['data'] as $dataKey => $dataGoods) {
                    $k['data'][$dataKey]['is_collect'] = $DB->get('collect', '*', ['uid' => $UID, 'pid' => $dataGoods['id']]) ? true : false;
                }
                if (function_exists('plugin_filter')) {
                    $k['data'] = plugin_filter('goods.list.filter', $k['data'], [
                        'uid' => is_numeric($UID) ? $UID : 0,
                        'grade' => (isset($UserData['grade']) ? $UserData['grade'] : 0),
                        'source' => 'getGoods_class',
                        'cid' => $k['cid'],
                    ]);
                }
                $li[] = $k;
            }
            dier(['code' => 1, 'data' => $li]);
        }
    }
    public static function goodslist2()
    {
        global $conf, $DB, $Data;
        $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);

        // 获取隐藏的分类ID
        $hiddenClassIds = getHiddenClassIds();

        // 检测是否是分站访问
        $judge = login_data::judge();
        $delistedGoodsIds = [];
        if ($judge && isset($judge['sub_data']['delisted_product'])) {
            // 获取下架商品ID列表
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

        $SQL = [];
        if ($Data['size'] > 999) {
            $Data['page'] = 0;
        }
        if (!empty($Data['name'])) {
            $SQL['name[~]'] = $Data['name'];
            $Data['size'] = 999999;
            $Data['page'] = 0;
        }

        $SQL['code'] = 1;
        if (!empty($Data['cid'])) {
            // 检查指定的分类是否被隐藏
            if (!empty($hiddenClassIds) && in_array($Data['cid'], $hiddenClassIds)) {
                // 如果指定的分类被隐藏，返回空数据
                dier(['code' => 1, 'data' => [], 'msg' => "共查询到(0)条数据！", 'count' => 0]);
            }
            $SQL['cid'] = $Data['cid'];
        } else {
            // 如果没有指定分类，排除所有隐藏分类下的商品
            if (!empty($hiddenClassIds)) {
                $SQL['cid[!]'] = $hiddenClassIds;
            }
        }
        // 如果是分站且有下架商品，排除下架商品
        if (!empty($delistedGoodsIds)) {
            $SQL['id[!]'] = $delistedGoodsIds;
        }
        $Count = $DB->count('goods', $SQL);
        $SQL['ORDER'] = ['sort' => $conf['sort']];
        $SQL['LIMIT'] = [$Data['page'], $Data['size']];
        $Res = $DB->select('goods', '*', $SQL);
        foreach ($Res as $k => $v) {
            $Res[$k]['input'] = getGoodsInputDetails($v);
            $ex = json_decode($v['extend'], true);
            $Res[$k]['batch_order'] = (is_array($ex) && isset($ex['batch_order'])) ? (int)$ex['batch_order'] : 0;
            $Res[$k]['split_char'] = (is_array($ex) && isset($ex['split_char'])) ? $ex['split_char'] : ',';
            unset($Res[$k]['extend']);
        }
        $Res = add_price($Res);

        // discounts 字段保持原始配置，不进行转换
        // 实际支付价格在下单时根据上级调价、分站调价等因素动态计算

        dier(['code' => 1, 'data' => $Res, 'msg' => "共查询到({$Count})条数据！", 'count' => $Count]);
    }

    public static function goodslist()
    {
        global $conf, $DB, $Data;
        $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);

        // 获取隐藏的分类ID
        $hiddenClassIds = getHiddenClassIds();

        // 检测是否是分站访问
        $judge = login_data::judge();
        $delistedGoodsIds = [];
        if ($judge && isset($judge['sub_data']['delisted_product'])) {
            // 获取下架商品ID列表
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

        $SQL = [];

        if (!empty($Data['name'])) {
            $SQL['name[~]'] = $Data['name'];
        }
        $SQL['code'] = 1;
        if (!empty($Data['cid'])) {
            // 检查指定的分类是否被隐藏
            if (!empty($hiddenClassIds) && in_array($Data['cid'], $hiddenClassIds)) {
                // 如果指定的分类被隐藏，返回空数据
                dier(['code' => 1, 'data' => [], 'msg' => "共查询到(0)条数据！", 'count' => 0]);
            }
            $SQL['cid'] = $Data['cid'];
        } else {
            // 如果没有指定分类，排除所有隐藏分类下的商品
            if (!empty($hiddenClassIds)) {
                $SQL['cid[!]'] = $hiddenClassIds;
            }
        }
        // 如果是分站且有下架商品，排除下架商品
        if (!empty($delistedGoodsIds)) {
            $SQL['id[!]'] = $delistedGoodsIds;
        }
        $Count = $DB->count('goods', $SQL);
        $SQL['ORDER'] = ['sort' => $conf['sort']];
        $SQL['LIMIT'] = [$Data['page'], $Data['size']];
        $Res = $DB->select('goods', '*', $SQL);
        $Res = add_price($Res);
        dier(['code' => 1, 'data' => $Res, 'msg' => "共查询到({$Count})条数据！", 'count' => $Count]);
    }
    /**
     * 写入日志文件
     * @param string $message 日志消息
     * @param string $level 日志级别 (INFO, ERROR, WARNING)
     * @param array $context 上下文数据
     */
    private static function writeLogFile($message, $level = 'INFO', $context = [])
    {
        $logDir = __DIR__ . '/logs';

        // 确保日志目录存在
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/auto_submit_' . date('Y-m-d') . '.log';

        // 构造日志内容
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}";

        // 如果有上下文数据，添加到日志中
        if (!empty($context)) {
            $logEntry .= " | Context: " . json_encode($context, JSON_UNESCAPED_UNICODE);
        }

        $logEntry .= PHP_EOL;

        // 写入日志文件
        @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }

    public static function tryEpayReturn($biz, $Data)
    {
        global $DB;
        if (!class_exists('EpayPay')) {
            return;
        }
        $r = EpayPay::processCallback($biz, 'sync', $Data);
        if (empty($r['ok'])) {
            return;
        }
        if ($biz === 'recharge') {
            if (empty($r['won'])) {
                return;
            }
            $Pay = $r['row'];
            $UserData = $DB->get('user', '*', ['id' => $Pay['uid']]);
            userBalanceOperation($Pay['uid'], +$Pay['money']);
            userlog('在线充值', ("您成功充值了(" . $Pay['money'] . ")元"), +$Pay['money'], $Pay['uid']);
            full_charge_activity($Pay['money'], $Pay['uid']);
            return;
        }
        if (empty($r['won']) && empty($r['already'])) {
            return;
        }
        self::fulfillPaidOrder($r['row'] ?: [], $r['data'], '同步订单验证', 1);
    }

    private static function fulfillPaidOrder($OrderData, $Data, $title, $Type)
    {
        global $DB;
        $out = '';
        if (!empty($OrderData['out_trade_no'])) {
            $out = $OrderData['out_trade_no'];
        } elseif (!empty($Data['out_trade_no'])) {
            $out = $Data['out_trade_no'];
        }
        try {
            $order = $out ? $DB->get('order', '*', ['out_trade_no' => $out]) : $OrderData;
            if ($order) {
                $Goods = $DB->get('goods', '*', ['id' => $order['pt']]);
                self::autoSubmitOrderOnce($order, is_array($Goods) ? $Goods : [], $Type);
            }
        } catch (\Throwable $th) {
            if ($out) {
                $DB->update('order', ['msg' => '自动交单异常：' . $th->getMessage()], ['out_trade_no' => $out]);
            }
            self::writeLogFile('自动交单异常：' . $th->getMessage(), 'ERROR', ['order_no' => $out]);
        }
        try {
            self::paySign($Data, 1, $title);
        } catch (\Throwable $th) {
            self::writeLogFile('支付履约异常：' . $th->getMessage(), 'ERROR', ['order_no' => $out]);
        }
    }

    /**
     * 支付成功后自动提交订单到上游平台（防重复提交）
     * @param array $PayCode 订单信息
     * @param array $Goods 商品信息  
     * @param int $Type 调用类型：1=同步，2=异步
     */
    public static function autoSubmitOrderOnce($PayData, $Goods, $Type)
    {
        global $DB, $conf;
        $out_trade_no = isset($PayData['out_trade_no']) ? $PayData['out_trade_no'] : '';
        if ($out_trade_no === '') {
            return;
        }
        if ((int) (isset($conf['add_order_pay']) ? $conf['add_order_pay'] : 0) !== 1) {
            self::writeLogFile('未开启支付后自动交单', 'INFO', ['order_no' => $out_trade_no]);
            return;
        }
        if (!is_array($Goods) || empty($Goods['id'])) {
            $DB->update('order', ['msg' => '自动交单失败：商品不存在'], ['out_trade_no' => $out_trade_no]);
            self::writeLogFile('商品不存在，跳过自动交单', 'ERROR', ['order_no' => $out_trade_no]);
            return;
        }
        $logDir = __DIR__ . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $lockFile = $logDir . '/submit_lock_' . preg_replace('/[^A-Za-z0-9_\-]/', '', $out_trade_no) . '.lock';
        self::writeLogFile("开始处理自动提交订单", 'INFO', [
            'order_no' => $out_trade_no,
            'type' => $Type == 1 ? '同步通知' : '异步通知',
            'goods_id' => $Goods['id'],
            'goods_name' => isset($Goods['name']) ? $Goods['name'] : ''
        ]);
        try {
            $lockHandle = fopen($lockFile, 'c+');
            if (!$lockHandle) {
                throw new Exception('无法创建锁文件');
            }
            if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
                fclose($lockHandle);
                self::writeLogFile("获取文件锁失败，跳过处理", 'WARNING', [
                    'order_no' => $out_trade_no,
                    'type' => $Type == 1 ? '同步通知' : '异步通知',
                    'reason' => '可能有其他进程正在处理此订单'
                ]);
                return;
            }
            self::writeLogFile("成功获取文件锁", 'INFO', ['order_no' => $out_trade_no]);
            $order = $DB->get('order', '*', ['out_trade_no' => $out_trade_no]);
            if (!$order) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
                @unlink($lockFile);
                return;
            }
            if ((int) $order['code'] === 1) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
                @unlink($lockFile);
                self::writeLogFile("订单已经提交过，跳过重复提交", 'INFO', [
                    'order_no' => $out_trade_no,
                    'type' => $Type == 1 ? '同步通知' : '异步通知',
                    'order_code' => $order['code']
                ]);
                return;
            }
            $submitResult = addOrder($order, 1);
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
            @unlink($lockFile);
            $ok = is_array($submitResult) && isset($submitResult['code']) && in_array((int) $submitResult['code'], [0, 1], true);
            self::writeLogFile($ok ? '自动交单成功' : '自动交单失败', $ok ? 'INFO' : 'ERROR', [
                'order_no' => $out_trade_no,
                'result' => $submitResult
            ]);
        } catch (\Throwable $e) {
            if (isset($lockHandle) && $lockHandle) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
                @unlink($lockFile);
            }
            $error_msg = "自动提交订单异常：" . $e->getMessage();
            $DB->update('order', ['msg' => $error_msg], ['out_trade_no' => $out_trade_no]);
            self::writeLogFile($error_msg, 'ERROR', ['order_no' => $out_trade_no]);
        }
    }
}
