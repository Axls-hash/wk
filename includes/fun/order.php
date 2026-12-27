<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
function JiaShang($price, $percentage)
{

    if ($percentage < 1) {
        $percentage * 100;
    }
    if ($percentage < 0) {
        dies(-1, "百分比数值不对！");
    }
    return round($price + ($price * ($percentage / 100)), 2);
}

function JianQu($value, $percentage)
{
    if ($percentage < 1) {
        $percentage * 100;
    }
    if ($percentage < 0) {
        dies(-1, "百分比数值不对！");
    }

    return round($value - ($value * ($percentage / 100)), 2);
}

/**
 *
 * 生成唯一订单号
 * @return string
 */
/**
 * 生成唯一订单号
 * 格式：年月日时分秒(14位) + 微秒(6位) + 随机数(4位) + 随机大写字母(2位)
 * @return string 24位订单号
 */

function generateOrderNo()
{
    // 生成随机大写字母
    $letters = '';
    for ($i = 0; $i < 2; $i++) {
        $letters .= chr(rand(65, 90)); // A-Z的ASCII码范围
    }

    return date('YmdHis') . substr(microtime(), 2, 6) . mt_rand(1000, 9999) . $letters;
}

function getPayList($payType, $uid = 0, $money = 0)
{
    if (in_array($payType, ['money'])) {
        return;
    }
    global $DB, $conf, $judge;
    if ($judge && $judge['money'] < $money && $judge['sub_data']['pay_code'] == 1) {
        if ($judge['money'] < $money) {
            userlog("分站支付失败", "您的分站有人支付，但是您的账户里没钱了，就使用了主站的支付信息，为了不影响你收钱请给账户充值余额哦！！", 0, $judge['id']);
        }
        return;
    }
    $SQL = [$payType => 1];
    $SQL['code'] = 1;
    if ($uid > 0) {
        $SQL['uid'] = $uid;
    } else {
        $SQL['uid'] = 0;
    }
    $PayList = $DB->select('payment_interface', '*', $SQL);
    $keepEpay = function ($list) {
        if (!is_array($list)) {
            return [];
        }
        return array_values(array_filter($list, function ($r) {
            return class_exists('EpayPay') && EpayPay::isEpay((isset($r['payType']) ? $r['payType'] : ''));
        }));
    };
    $PayList = $keepEpay($PayList);
    if (empty($PayList)) {
        if ($judge) {
            $SQL['uid'] = 0;
            $PayList = $keepEpay($DB->select('payment_interface', '*', $SQL));
            if (empty($PayList)) {
                dies(-1, '暂无支付方式');
            }
        } else {
            dies(-1, '暂无支付方式');
        }
    }
    $PayList = $PayList[array_rand($PayList)];
    if (class_exists('EpayPay')) {
        EpayPay::applyChannel($PayList);
    } else {
        $conf['apiurl'] = $PayList['apiurl'];
        $conf['partner'] = $PayList['partner'];
        $conf['key'] = $PayList['keys'];
        $conf['payType'] = $PayList['payType'];
        $conf['ext1'] = $PayList['ext1'];
    }
    return $PayList;
}



/**
 * 
 * 获取商品输入框名称
 * 支持新的JSON格式和旧的字符串格式
 * 只返回输入框名称的简单数组
 */

function getGoodsInput($Goods)
{
    if (empty($Goods['input'])) {
        return [];
    }

    // 如果input已经是数组，直接使用；否则作为字符串处理
    if (is_array($Goods['input'])) {
        $inputData = $Goods['input'];
    } else {
        $input = trim($Goods['input']);
        // 检查是否为JSON格式
        if ($input[0] === '[' || $input[0] === '{') {
            // 新的JSON格式
            $inputData = json_decode($input, true);
        } else {
            $inputData = null;
        }
    }

    $result = [];

    // 处理数组格式的数据
    if (is_array($inputData)) {
        foreach ($inputData as $field) {
            if (isset($field['label']) && !empty($field['label'])) {
                $result[] = $field['label'];
            }
        }
    } elseif (!is_array($Goods['input'])) {
        // 旧的字符串格式，保持兼容
        $inputFields = explode("|", $input);

        foreach ($inputFields as $field) {
            $field = trim($field);
            if (empty($field)) {
                continue;
            }

            // 检查是否包含冒号，判断是否为单选框
            if (strpos($field, ':') !== false) {
                // 单选框格式：名字:选项1#值1,选项2#值2
                list($name, $optionsString) = explode(':', $field, 2);
                $result[] = trim($name);
            } else {
                // 普通输入框
                $result[] = $field;
            }
        }
    }

    return $result;
}

/**
 * 获取商品输入框详细信息
 * 返回包含完整输入框配置的数组
 * 新格式：JSON数组，每个元素包含label、types、placeholder、readonly、hidden、data等字段
 * 旧格式：用|分割的字符串，支持单选框格式（名字:选项1#值1,选项2#值2）
 * 自动为旧格式数据添加readonly和hidden属性，默认值为false
 */

function getGoodsInputDetails($Goods)
{
    if (empty($Goods['input'])) {
        return [];
    }

    // 如果input已经是数组，直接使用；否则作为字符串处理
    if (is_array($Goods['input'])) {
        $inputData = $Goods['input'];
    } else {
        $input = trim($Goods['input']);
        // 检查是否为JSON格式
        if ($input[0] === '[' || $input[0] === '{') {
            // 新的JSON格式
            $inputData = json_decode($input, true);
        } else {
            $inputData = null;
        }
    }

    $result = [];

    // 处理数组格式的数据
    if (is_array($inputData)) {
        // 为没有指定types的字段自动判断类型，并设置只读属性
        foreach ($inputData as &$field) {
            if (!isset($field['types']) && isset($field['label'])) {
                $label = strtolower($field['label']);

                // 根据标签名称判断输入框类型
                if (in_array($label, ['课程内容'])) {
                    $field['types'] = 4; // 课程内容类型
                    $field['readonly'] = true; // 设置为只读
                } elseif (in_array($label, ['课程id', '课程ID', 'courseid', 'course_id', 'id', 'ID', '编号'])) {
                    $field['types'] = 3; // 课程ID类型
                    $field['readonly'] = true; // 设置为只读
                } else {
                    $field['types'] = 1; // 默认类型
                }
            }

            // 为已有types的字段也检查是否需要设置只读
            if (isset($field['types']) && !isset($field['readonly'])) {
                if ($field['types'] == 3 || $field['types'] == 4) {
                    $field['readonly'] = true; // 课程ID和课程内容设置为只读
                }
            }

            // 确保所有字段都有hidden属性，默认为false
            if (!isset($field['hidden'])) {
                $field['hidden'] = false;
            }
        }
        return $inputData;
    } elseif (!is_array($Goods['input'])) {
        // 旧的字符串格式，转换为新格式
        $inputFields = explode("|", $input);

        foreach ($inputFields as $field) {
            $field = trim($field);
            if (empty($field)) {
                continue;
            }

            // 检查是否包含冒号，判断是否为单选框
            if (strpos($field, ':') !== false) {
                // 单选框格式：名字:选项1#值1,选项2#值2
                list($name, $optionsString) = explode(':', $field, 2);
                $name = trim($name);

                // 解析选项
                $options = [];
                if (!empty($optionsString)) {
                    $optionPairs = explode(',', $optionsString);
                    foreach ($optionPairs as $pair) {
                        $pair = trim($pair);
                        if (strpos($pair, '#') !== false) {
                            list($label, $value) = explode('#', $pair, 2);
                            $options[] = [
                                'label' => trim($label),
                                'value' => trim($value)
                            ];
                        }
                    }
                }

                $result[] = [
                    'label' => $name,
                    'types' => 2,
                    'placeholder' => "请选择{$name}",
                    'data' => $options,
                    'readonly' => false,
                    'hidden' => false
                ];
            } else {
                // 普通输入框
                $types = 1; // 默认类型
                $readonly = false; // 默认不只读

                // 根据标签名称判断输入框类型
                if (in_array(strtolower($field), ['课程内容'])) {
                    $types = 4; // 课程内容类型
                    $readonly = true; // 课程内容默认只读
                } elseif (in_array(strtolower($field), ['课程id', '课程ID', 'courseid', 'course_id', 'id', 'ID', '编号'])) {
                    $types = 3; // 课程ID类型
                    $readonly = true; // 课程ID默认只读
                }

                $result[] = [
                    'label' => $field,
                    'types' => $types,
                    'placeholder' => "请输入{$field}",
                    'readonly' => $readonly,  // 课程ID和课程内容只读，其他不只读
                    'hidden' => false  // 默认不隐藏
                ];
            }
        }
    }

    return $result;
}


/**
 * 富文本/通用上传：支持图片+视频、内容 MD5 预检去重、md5/ 目录落盘
 * 预检：?md5=xxx 且无 file → exists/duplicate；正式上传：file + md5
 */

function createPay($Order, $order_no, $PayName, $notify_url, $return_url)
{
    global $DB, $conf;

    $payCtx = [
        'order_id' => (isset($Order['id']) ? $Order['id'] : 0),
        'out_trade_no' => $order_no,
        'channel' => (isset($Order['data']['pay']) ? $Order['data']['pay'] : ''),
        'amount' => (isset($Order['price']) ? $Order['price'] : 0),
        'order' => $Order,
        'extra' => [],
    ];
    if (function_exists('plugin_fire') && !plugin_fire('order.pay.before', $payCtx)) {
        dies(-1, plugin_abort_msg($payCtx, '支付被插件拦截'));
    }
    if (function_exists('plugin_fire') && !plugin_fire('payment.create.before', $payCtx)) {
        dies(-1, plugin_abort_msg($payCtx, '支付创建被插件拦截'));
    }

    header("Content-type:text/html;charset=utf-8");

    if (!class_exists('EpayPay') || !EpayPay::isEpay((isset($conf['payType']) ? $conf['payType'] : ''))) {
        dies(-1, '仅支持易支付V1 / 易支付V2');
    }
    EpayPay::launch($Order, $order_no, $PayName, $notify_url, $return_url);
}

/**
 * 上级分润计算（下级站点订单）
 * 
 * 分润逻辑：固定成本差模式
 * - 分润 = 下级成本 - 上级成本（固定差价）
 * - 不受下级涨价/降价影响
 * - 下级降价造成的损失由下级自己承担
 * 
 * @param mixed $User 下级用户
 * @param array $UserData 上级用户（要获得提成的人）
 * @param array $Goods 商品信息
 * @param array $Data 订单数据
 */
/**
 * 判断用户是否为分站长
 * @param mixed $user 用户数据或false
 * @return bool
 */

function isUserFenzhan($user)
{
    global $conf;
    if (!$user || $user === false) {
        return false;
    }
    // 判断条件：有sub_data且grade大于等于分站等级
    if ($user['grade'] >= $conf['sub_grade']) {
        return true;
    }
    return false;
}

function userPriceUp($User = false, $UserData, $Goods, $Data)
{
    global $conf, $DB, $isFz, $judge, $tc_title;
    if (empty($tc_title)) {
        $tc_title = '下级提成';
    }

    // 将订单数据标准化为数组
    $orderData = $Data;
    if (!is_array($orderData)) {
        $decoded = json_decode($Data, true);
        $orderData = is_array($decoded) ? $decoded : [];
    }

    // 保证必要字段存在
    $orderData += [
        'pt' => $Goods['id'],
        'pay' => '',
        'type' => '',
        'money_token' => '',
        'notificationType' => '',
        'notificationParam' => ''
    ];

    // 计算订单份数用于成本总计
    $orderSet = setOrder($orderData);
    $orderNum = calculateOrderNum($Goods, (isset($orderSet['input']) ? $orderSet['input'] : []));
    if ($orderNum <= 0) {
        $orderNum = 1;
    }

    $goodsId = (int) $Goods['id'];
    $isUserFz = isUserFenzhan($User);

    $downUserPrice = round((float) getUserGoodsSalePrice($goodsId, $orderData, $User), 2);
    $upUserUnitCost = $UserData ? getUserGoodsCost($goodsId, $orderData, $UserData) : 0;
    $upUserPrice = round($upUserUnitCost * $orderNum, 2);

    if ($User && $User['up'] > 0 && $UserData['grade'] > $User['grade']) {
        $Tc = $downUserPrice - $upUserPrice;
        if ($Tc > 0) {
            $DB->update('user', ['money[+]' => $Tc], ['id' => $UserData['id']]);
            $userType = $isUserFz ? '分站' : '普通用户';
            userlog($tc_title, "您的下级{$userType}产生订单，商品【" . $Goods['name'] . "】，下级成本【" . $downUserPrice . "】元，您的成本【" . $upUserPrice . "】元，固定提成【" . $Tc . "】元！操作前余额：【" . $UserData['money'] . "】元，操作后余额：【" . ($UserData['money'] + $Tc) . "】元", '+' . $Tc, $UserData['id']);
            if ($UserData['up'] > 0) {
                $User = $DB->get('user', '*', ['id' => $UserData['up']]);

                userPriceUp($UserData, $User, $Goods, $orderData);
            }
        }
    } else if ($User == false && $UserData) {
        // 游客下单
        $Tc = $downUserPrice - $upUserPrice;
        if ($Tc > 0) {
            $DB->update('user', ['money[+]' => $Tc], ['id' => $UserData['id']]);
            userlog($tc_title, "有游客产生订单，商品【" . $Goods['name'] . "】，订单成本【" . $downUserPrice . "】元，您的成本【" . $upUserPrice . "】元，固定提成【" . $Tc . "】元！操作前余额：【" . $UserData['money'] . "】元，操作后余额：【" . ($UserData['money'] + $Tc) . "】元", '+' . $Tc, $UserData['id']);
            if ($UserData['up'] > 0) {
                $User = $DB->get('user', '*', ['id' => $UserData['up']]);
                userPriceUp($UserData, $User, $Goods, $orderData);
            }
        }
    } else if ($UserData['up'] > 0) {
        $User = $DB->get('user', '*', ['id' => $UserData['up']]);
        userPriceUp($UserData, $User, $Goods, $orderData);
    } else if ($User && $User['up'] > 0 && $UserData['grade'] <= $User['grade']) {
        // 计算价格仅用于记录
        $userType = $isUserFz ? '分站' : '普通用户';
        userlog($tc_title, "您的下级{$userType}产生订单，商品【" . $Goods['name'] . "】，下级成本【" . $downUserPrice . "】元，您的成本【" . $upUserPrice . "】元，等级相同或更低，没有收益~", 0, $UserData['id']);
    }
}

/**
 * 分站提成计算（自己站点用户消费）
 * 
 * 分润逻辑：销售利润模式
 * - 分润 = 用户实际支付 - 分站成本
 * - 用户支付包含分站涨价/降价
 * - 分站的涨价利润和降价损失都由分站自己承担
 * 
 * @param mixed $User 购买用户（可能是false表示游客）
 * @param array $UserData 分站长
 * @param array $Goods 商品信息
 * @param array $Data 订单数据
 */

function fenzhan($User = false, $UserData, $Goods, $Data)
{
    global $conf, $DB, $judge;

    // 重新获取分站长最新余额和等级信息，确保准确性
    $UserDataLatest = $DB->get('user', ['id', 'money', 'grade'], ['id' => $UserData['id']]);
    $beforeMoney = $UserDataLatest ? (float)$UserDataLatest['money'] : 0;

    // 使用 calculatePrice 函数计算各种价格（参考余额支付逻辑）
    // 1. 基础成本价格（不含分站调价，不含等级折扣，含全局加价和多份折扣）
    //    传入 false 作为用户，这样不会应用等级折扣
    $BaseCostPrice = calculatePrice($Goods, $Data['data'], $conf, false, true, false);

    // 2. 分站长拿货成本（不含分站调价，含等级折扣，含全局加价和多份折扣）
    //    传入 $UserDataLatest 作为用户，这样会应用分站长的等级折扣
    $FzCostPrice = calculatePrice($Goods, $Data['data'], $conf, $UserDataLatest, true, false);

    // 3. 用户实际支付价格
    // 如果订单中有价格信息，优先使用订单价格（更准确，因为已经包含了所有折扣和调价）
    // 否则使用 calculatePrice 重新计算（可能因为分站调价等原因导致不一致）
    if (isset($Data['price']) && $Data['price'] > 0) {
        $UserPayPrice = (float)$Data['price'];
    } else {
        // 如果没有订单价格，则重新计算（含分站调价，含用户等级折扣，含全局加价和多份折扣）
        $UserPayPrice = calculatePrice($Goods, $Data['data'], $conf, $User);
    }

    // 4. 计算分站长权限优惠金额
    $FzDiscount = $BaseCostPrice - $FzCostPrice;

    // 5. 计算总差价（商品基础成本 - 用户实际支付）
    $TotalDiff = $BaseCostPrice - $UserPayPrice;

    // 6. 分站长实际应扣款 = 总差价 - 分站长权限优惠
    //    简化公式：FzMoney = (BaseCostPrice - UserPayPrice) - (BaseCostPrice - FzCostPrice) = FzCostPrice - UserPayPrice
    //    如果为正数，说明分站长拿货价 > 用户支付，分站长需要承担成本，应该扣除
    //    如果为负数或0，说明分站长拿货价 <= 用户支付，分站长有利润或持平
    $FzMoney = $TotalDiff - $FzDiscount;

    // 判断分站是否开启了独立收款
    $isSubPaymentEnabled = isset($UserData['sub_data']['pay_code']) && $UserData['sub_data']['pay_code'] == 1;

    // 判断订单实际使用的支付接口是分站长的还是主站的
    $isUsingSubPaymentInterface = false;
    if (!empty($Data['pid'])) {
        // 查询订单使用的支付接口信息
        $PaymentInterface = $DB->get('payment_interface', '*', ['id' => $Data['pid']]);
        if ($PaymentInterface) {
            // 如果支付接口的uid等于分站长的ID，说明使用了分站长的支付接口
            // 如果uid为0或其他值，说明使用了主站的支付接口
            $isUsingSubPaymentInterface = ($PaymentInterface['uid'] == $UserData['id']);
        }
    }

    // 获取等级信息（用于日志）
    $gradeInfo = '';
    if ($UserDataLatest && $UserDataLatest['grade'] > 0) {
        $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
        if (count($Grade) >= $UserDataLatest['grade']) {
            $gradeData = $Grade[$UserDataLatest['grade'] - 1];
            $typeText = $gradeData['type'] == 1 ? '百分比折扣' : '固定金额折扣';
            $valueText = $gradeData['type'] == 1 ? "{$gradeData['value']}%" : "{$gradeData['value']}元";
            $gradeInfo = "，等级：{$UserDataLatest['grade']}级，折扣类型：{$typeText}，折扣值：{$valueText}";
        }
    }

    if ($FzMoney > 0) {
        // 分站长需要承担成本，从分站长余额扣除
        // 只有当分站开启了独立收款 且 实际使用了分站长的支付接口时，才根据tx_type判断是否扣除
        // 其他情况（未开启独立收款 或 使用了主站支付接口）直接扣除
        $shouldDeduct = !($isSubPaymentEnabled && $isUsingSubPaymentInterface) || $conf['tx_type'] == 1;

        if ($shouldDeduct) {
            // 从分站长余额扣除成本差价
            $DB->update('user', ['money[-]' => $FzMoney], ['id' => $UserData['id']]);
            // 重新获取更新后的余额
            $UpdatedUser = $DB->get('user', 'money', ['id' => $UserData['id']]);
            $afterMoney = $UpdatedUser ? (float)$UpdatedUser : ($beforeMoney - $FzMoney);

            $Msg = "有人在您的平台花费了【" . $UserPayPrice . "】元下单了商品【" . $Goods['name'] . "】，系统销售价【" . $BaseCostPrice . "】元，您的拿货价【" . $FzCostPrice . "】元{$gradeInfo}，您的权限优惠【" . $FzDiscount . "】元，总差价【" . $TotalDiff . "】元，权限优惠抵扣【" . $FzDiscount . "】元，实际应扣款【" . $FzMoney . "】元！操作前余额：【" . $beforeMoney . "】元，操作后余额：【" . $afterMoney . "】元";
            $Tc = -$FzMoney; // 记录为负数，表示扣除
        } else {
            // 分站开启了独立收款 且 使用了分站长的支付接口，但tx_type != 1，不扣除
            $Tc = 0;
            $Msg = "有人在您的平台花费了【" . $UserPayPrice . "】元下单了商品【" . $Goods['name'] . "】，系统销售价【" . $BaseCostPrice . "】元，您的拿货价【" . $FzCostPrice . "】元{$gradeInfo}，应扣款【" . $FzMoney . "】元，但您开启了独立收款且提成方式设置为不扣除（用户支付给您，差额实时到账）";
        }
    } else {
        // 分站长有利润或持平（FzMoney <= 0），不扣款
        if ($FzMoney < 0) {
            // 分站长有利润，需要增加余额
            $profitMoney = abs($FzMoney);
            // 增加分站长余额
            $DB->update('user', ['money[+]' => $profitMoney], ['id' => $UserData['id']]);
            // 重新获取更新后的余额
            $UpdatedUser = $DB->get('user', 'money', ['id' => $UserData['id']]);
            $afterMoney = $UpdatedUser ? (float)$UpdatedUser : ($beforeMoney + $profitMoney);
            $Tc = $profitMoney; // 记录为正数，表示增加
            $Msg = "有人在您的平台花费了【" . $UserPayPrice . "】元下单了商品【" . $Goods['name'] . "】，系统销售价【" . $BaseCostPrice . "】元，您的拿货价【" . $FzCostPrice . "】元{$gradeInfo}，您的权限优惠【" . $FzDiscount . "】元，总差价【" . $TotalDiff . "】元，权限优惠抵扣【" . $FzDiscount . "】元，您赚取了【" . $profitMoney . "】元！操作前余额：【" . $beforeMoney . "】元，操作后余额：【" . $afterMoney . "】元";
        } else {
            // 分站长持平
            $Tc = 0;
            $Msg = "有人在您的平台花费了【" . $UserPayPrice . "】元下单了商品【" . $Goods['name'] . "】，系统销售价【" . $BaseCostPrice . "】元，您的拿货价【" . $FzCostPrice . "】元{$gradeInfo}，您的权限优惠【" . $FzDiscount . "】元，总差价【" . $TotalDiff . "】元，权限优惠抵扣【" . $FzDiscount . "】元，所以您没有收益也没有亏损哦~当前余额：【" . $beforeMoney . "】元";
        }
    }
    userlog('网站提成', $Msg, $Tc, $UserData['id']);
}

function getInputValue($Goods, $Order)
{
    $InputValue = json_decode($Order['value'], true);
    $DataPost = [];

    // 检查数据有效性
    if (!$InputValue) {
        return $DataPost;
    }

    // 获取商品输入框配置（JSON格式）
    $InputDetails = getGoodsInputDetails($Goods);

    // 如果没有输入框配置，返回空数组
    if (empty($InputDetails)) {
        return $DataPost;
    }

    // 从$Goods['extend']获取字段名列表（用英文逗号分隔）
    $GoodsData = json_decode($Goods['extend'], true);
    $fieldNames = [];
    if ($GoodsData && isset($GoodsData['input'])) {
        $fieldNames = explode(',', $GoodsData['input']);
    }

    // 根据输入框配置按下标处理订单信息
    foreach ($InputDetails as $index => $fieldConfig) {
        if (!isset($fieldConfig['label'])) {
            continue;
        }

        // 从$Goods['extend']中根据下标获取字段名
        $fieldName = isset($fieldNames[$index]) ? trim($fieldNames[$index]) : 'field_' . $index;

        // 获取对应下标的订单输入值
        $inputValue = isset($InputValue[$index]) ? $InputValue[$index] : '';

        // 检查是否为课程ID类型字段且值为空
        if (isset($fieldConfig['types']) && $fieldConfig['types'] == 3 && empty($inputValue)) {
            // 课程ID字段为空时生成随机数字
            $randomLength = rand(2, 6);
            $randomNumber = '';
            for ($i = 0; $i < $randomLength; $i++) {
                if ($i == 0) {
                    // 第一位不能为0
                    $randomNumber .= rand(1, 9);
                } else {
                    $randomNumber .= rand(0, 9);
                }
            }
            $DataPost[$fieldName] = $randomNumber;
        } else {
            // 其他情况直接使用输入值
            $DataPost[$fieldName] = $inputValue;
        }
    }

    return $DataPost;
}

function getPayName($type)
{
    $Type = [
        'qqpay' => 'QQ',
        'wxpay' => '微信',
        'alipay' => '支付宝',
        'money' => '余额',
        'type_money' => '余额支付'
    ];
    return $Type[$type];
}

function addOrder($Data, $type = 1)
{
    global $UserData, $DB, $userip;

    try {
        // 验证必要参数
        if (empty($Data) || !is_array($Data)) {
            return ['code' => -1, 'msg' => '订单数据无效'];
        }

        if (empty($Data['pt'])) {
            return ['code' => -1, 'msg' => '缺少商品ID'];
        }

        if (empty($Data['out_trade_no'])) {
            return ['code' => -1, 'msg' => '缺少订单号'];
        }

        // 获取商品信息
        $Goods = $DB->get('goods', '*', ['id' => $Data['pt']]);
        if (empty($Goods)) {
            return ['code' => -1, 'msg' => '商品不存在'];
        }

        //自营
        if ($Goods['deliver'] == 1 || empty($Goods['deliver'])) {
            // 验证货源ID
            if (empty($Goods['aid'])) {
                return ['code' => -1, 'msg' => '商品未关联货源'];
            }

            // 获取货源信息
            $Hy = $DB->get('url', '*', ['id' => $Goods['aid']]);
            if (empty($Hy)) {
                return ['code' => -1, 'msg' => '货源不存在'];
            }

            // 验证货源必要字段
            if (empty($Hy['class_name'])) {
                return ['code' => -1, 'msg' => '货源配置不完整'];
            }

            // 引入路由文件
            $routerFile = $_SERVER['DOCUMENT_ROOT'] . '/includes/router.php';
            if (!file_exists($routerFile)) {
                return ['code' => -1, 'msg' => '路由文件不存在'];
            }

            include_once $routerFile;

            // 检查Router类是否存在
            if (!class_exists('Router')) {
                return ['code' => -1, 'msg' => 'Router类不存在'];
            }

            $router = new Router();
            $Data['processor'] = $Hy['class_name'];
            $Data['controller'] = 'Submit';

            $submitCtx = [
                'order_id' => (isset($Data['id']) ? $Data['id'] : 0),
                'out_trade_no' => (isset($Data['out_trade_no']) ? $Data['out_trade_no'] : ''),
                'payload' => $Data,
                'goods' => $Goods,
            ];
            if (function_exists('plugin_fire') && !plugin_fire('order.submit.before', $submitCtx)) {
                return ['code' => -1, 'msg' => plugin_abort_msg($submitCtx, '交单被插件拦截')];
            }
            $Data = (isset($submitCtx['payload']) ? $submitCtx['payload'] : $Data);

            // 调用货源接口
            $Res = $router->callErjiuAdmin($Data, $Hy);

            $submitCtx['result'] = $Res;
            if (function_exists('plugin_fire')) {
                plugin_fire('order.submit.after', $submitCtx);
            }
        } else {
            $Res = ['code' => 1, 'msg' => '自营无需对接！'];
            if (function_exists('plugin_fire')) {
                $cardCtx = [
                    'order_id' => (isset($Data['id']) ? $Data['id'] : 0),
                    'out_trade_no' => (isset($Data['out_trade_no']) ? $Data['out_trade_no'] : ''),
                    'cards' => (isset($Res['cards']) ? $Res['cards'] : []),
                    'goods' => $Goods,
                ];
                plugin_fire('order.card.deliver.after', $cardCtx);
            }
        }


        // 验证接口返回
        if (empty($Res) || !is_array($Res)) {
            return ['code' => -1, 'msg' => '货源接口返回数据无效'];
        }

        if (!isset($Res['code'])) {
            return ['code' => -1, 'msg' => '货源接口返回格式错误'];
        }

        // 处理成功情况
        if (in_array($Res['code'], [0, 1])) {
            $Msg = isset($Res['msg']) ? $Res['msg'] : '订单提交成功';

            // 更新订单状态
            $orderUpdate = $DB->update('order', [
                'msg' => $Msg,
                'code' => 1,
                'status' => 1
            ], [
                'out_trade_no' => $Data['out_trade_no']
            ]);

            if ($orderUpdate) {
                SqlCode($orderUpdate);
            }

            // 更新支付状态
            $payUpdate = $DB->update('pay', [
                'code' => 1,
                'status' => 1
            ], [
                'out_trade_no' => $Data['out_trade_no']
            ]);

            if ($payUpdate) {
                SqlCode($payUpdate);
            }

            if (function_exists('plugin_order_status_changed')) {
                plugin_order_status_changed((isset($Data['out_trade_no']) ? $Data['out_trade_no'] : 0), 0, 1, [
                    'out_trade_no' => (isset($Data['out_trade_no']) ? $Data['out_trade_no'] : ''),
                    'source' => 'addOrder',
                ]);
            }

            // 发送成功通知
            try {
                push_([
                    '精简网课 - 订单完成通知',
                    "您的网站有一条新的订单已支付！",
                    "源台响应信息：" . $Msg
                ]);
            } catch (\Throwable $e) {
                error_log("订单通知发送失败：" . $e->getMessage());
            }

            return ['code' => 1, 'msg' => $Msg];
        } else {
            // 处理失败情况
            $Msg = isset($Res['msg']) ? $Res['msg'] : '订单提交失败';

            // 更新订单状态为失败
            $orderUpdate = $DB->update('order', [
                'msg' => $Msg,
                'code' => 2
            ], [
                'out_trade_no' => $Data['out_trade_no']
            ]);

            if ($orderUpdate) {
                $Resp = $orderUpdate->rowCount();
            }

            // 发送失败通知
            try {
                push_([
                    '精简网课 - 订单失败通知',
                    "您的网站有一条新的订单已支付！",
                    "源台响应信息：" . $Msg
                ]);
            } catch (\Throwable $e) {
                error_log("订单失败通知发送失败：" . $e->getMessage());
            }

            return ['code' => -1, 'msg' => $Msg];
        }
    } catch (\Throwable $e) {
        $errorMsg = '订单处理异常: ' . $e->getMessage() . ' 在 ' . $e->getFile() . ' 行 ' . $e->getLine();
        error_log($errorMsg);

        // 尝试更新订单状态为异常
        try {
            if (!empty($Data['out_trade_no'])) {
                $DB->update('order', [
                    'msg' => $errorMsg,
                    'code' => 2
                ], [
                    'out_trade_no' => $Data['out_trade_no']
                ]);
            }
        } catch (\Throwable $e2) {
            error_log("更新订单异常状态失败：" . $e2->getMessage());
        }

        return ['code' => -1, 'msg' => '订单处理异常，请联系管理员'];
    }
}

function setOrder($Data)
{
    global $DB;

    //获取数组最后一个值
    $pt = $Data['pt'];
    $pay = $Data['pay'];
    $type = $Data['type'];
    $money_token = $Data['money_token'];
    $notificationType = $Data['notificationType'];
    $notificationParam = $Data['notificationParam'];

    unset($Data['pt']);
    unset($Data['pay']);
    unset($Data['type']);
    unset($Data['money_token']);
    unset($Data['notificationType']);
    unset($Data['notificationParam']);

    // 重新索引数组，确保是从0开始的连续数字索引
    $inputValues = array_values($Data);

    // 获取商品的输入框配置
    if (!empty($pt)) {
        $goods = $DB->get('goods', '*', ['id' => $pt]);

        if ($goods && !empty($goods['input'])) {
            // 解析商品的输入框配置
            $inputConfig = getGoodsInputDetails($goods);

            if (!empty($inputConfig) && is_array($inputConfig)) {
                // 获取自定义拆分符，默认为英文逗号
                $splitChar = ',';
                if (!empty($goods['extend'])) {
                    $extendData = json_decode($goods['extend'], true);
                    if (isset($extendData['split_char']) && !empty($extendData['split_char'])) {
                        $splitChar = $extendData['split_char'];
                    }
                }

                // 课程ID与课程名比对后确定份数（不一致优先课程ID）
                $courseContentIndex = -1;
                $courseIdIndex = -1;

                // 遍历输入框配置，找到课程内容和课程ID的索引
                foreach ($inputConfig as $index => $field) {
                    if (isset($field['types'])) {
                        if ($field['types'] == 4) {
                            // 课程内容输入框
                            $courseContentIndex = $index;
                        } elseif ($field['types'] == 3) {
                            // 课程ID输入框
                            $courseIdIndex = $index;
                        }
                    }
                }

                $courseIdRaw = ($courseIdIndex >= 0 && isset($inputValues[$courseIdIndex])) ? $inputValues[$courseIdIndex] : '';
                $courseNameRaw = ($courseContentIndex >= 0 && isset($inputValues[$courseContentIndex])) ? $inputValues[$courseContentIndex] : '';
                $courseCount = resolveCourseOrderNum($courseIdRaw, $courseNameRaw, $splitChar);

                // 处理课程ID输入框
                if ($courseIdIndex >= 0) {
                    if (!isset($inputValues[$courseIdIndex]) || empty(trim($inputValues[$courseIdIndex]))) {
                        // 课程ID字段完全为空，生成对应数量的随机课程ID
                        $randomIds = [];
                        for ($i = 0; $i < $courseCount; $i++) {
                            $randomIds[] = generateRandomCourseId();
                        }
                        $inputValues[$courseIdIndex] = implode(',', $randomIds);
                    } else {
                        // 课程ID字段有值，检查是否包含空值（使用 | 分隔）
                        $courseIdValue = trim($inputValues[$courseIdIndex]);

                        // 检查是否使用 | 分隔多个课程ID
                        if (strpos($courseIdValue, ',') !== false) {
                            $idParts = explode(',', $courseIdValue);
                            $processedIds = [];

                            // 遍历每个课程ID，为空值生成随机ID
                            foreach ($idParts as $idPart) {
                                $idPart = trim($idPart);
                                if (empty($idPart)) {
                                    // 空值，生成随机课程ID
                                    $processedIds[] = generateRandomCourseId();
                                } else {
                                    // 保留原值
                                    $processedIds[] = $idPart;
                                }
                            }

                            // 如果课程ID数量少于课程内容数量，补充随机ID
                            while (count($processedIds) < $courseCount) {
                                $processedIds[] = generateRandomCourseId();
                            }

                            $inputValues[$courseIdIndex] = implode(',', $processedIds);
                        } else {
                            // 只有一个课程ID，但课程内容可能有多个
                            if ($courseCount > 1) {
                                // 需要补充课程ID
                                $ids = [$courseIdValue];
                                for ($i = 1; $i < $courseCount; $i++) {
                                    $ids[] = generateRandomCourseId();
                                }
                                $inputValues[$courseIdIndex] = implode(',', $ids);
                            }
                        }
                    }
                }
            }
        }
    }

    $input['pt'] = $pt;
    $input['pay'] = $pay;
    $input['type'] = $type;
    $input['money_token'] = $money_token;
    $input['notificationType'] = $notificationType;
    $input['notificationParam'] = $notificationParam;

    return [
        'data' => $input,
        'input' => $inputValues
    ];
}

/**
 * 生成随机课程ID
 * 生成2-8位的随机数字
 */

function generateRandomCourseId()
{
    $length = rand(2, 8); // 随机2-8位
    $randomId = '';

    for ($i = 0; $i < $length; $i++) {
        if ($i === 0) {
            // 第一位不能为0
            $randomId .= rand(1, 9);
        } else {
            $randomId .= rand(0, 9);
        }
    }

    return $randomId;
}

/**
 * 按分隔符拆分非空段数
 * @param string $value 原始字符串
 * @param string $splitChar 拆分符
 * @return int 份数，空串返回 0
 */

function countSplitParts($value, $splitChar)
{
    $value = trim((string) $value);
    if ($value === '') {
        return 0;
    }
    if ($splitChar === null || $splitChar === '') {
        $splitChar = ',';
    }
    if (strpos($value, $splitChar) === false) {
        return 1;
    }
    $parts = array_map('trim', explode($splitChar, $value));
    $parts = array_filter($parts, function ($v) {
        return $v !== '';
    });
    $count = count($parts);
    return $count > 0 ? $count : 0;
}

/**
 * 课程ID与课程名拆分份数比对后取最终份数
 * 两边都能算出且一致 → 用该份数；不一致 → 优先课程ID；仅一侧有值 → 用该侧；都无 → 1
 * 课程ID固定英文逗号拆分，课程名用商品自定义拆分符
 * @param string $courseIdValue 课程ID原始值
 * @param string $courseNameValue 课程名原始值
 * @param string $nameSplitChar 课程名拆分符
 * @return int
 */

function resolveCourseOrderNum($courseIdValue, $courseNameValue, $nameSplitChar = ',')
{
    $idNum = countSplitParts($courseIdValue, ',');
    $nameNum = countSplitParts($courseNameValue, $nameSplitChar);

    if ($idNum > 0 && $nameNum > 0) {
        return $idNum;
    }
    if ($idNum > 0) {
        return $idNum;
    }
    if ($nameNum > 0) {
        return $nameNum;
    }
    return 1;
}

/**
 * 计算订单份数
 * 同时取课程ID（固定逗号）与课程名（自定义拆分符）拆分份数，不一致时优先课程ID
 * @param array $Goods 商品信息
 * @param array $inputValues 订单输入值数组
 * @return int 份数
 */

function calculateOrderNum($Goods, $inputValues)
{
    // 判断商品类型：自营商品（deliver=2）统一按1份计算
    if (isset($Goods['deliver']) && $Goods['deliver'] == 2) {
        return 1;
    }

    // 网课商品（deliver=1）根据分隔符计算份数
    // 获取自定义拆分符，默认为英文逗号
    $splitChar = ',';
    if (!empty($Goods['extend'])) {
        $extendData = json_decode($Goods['extend'], true);
        if (isset($extendData['split_char']) && !empty($extendData['split_char'])) {
            $splitChar = $extendData['split_char'];
        }
    }

    // 获取商品的输入框配置
    $inputConfig = getGoodsInputDetails($Goods);
    if (empty($inputConfig) || !is_array($inputConfig)) {
        return 1;
    }

    $courseIdValue = '';
    $courseNameValue = '';
    foreach ($inputConfig as $index => $field) {
        if (!isset($field['types'])) {
            continue;
        }
        if ((int) $field['types'] === 3 && isset($inputValues[$index])) {
            $courseIdValue = $inputValues[$index];
        } elseif ((int) $field['types'] === 4 && isset($inputValues[$index])) {
            $courseNameValue = $inputValues[$index];
        }
    }

    return resolveCourseOrderNum($courseIdValue, $courseNameValue, $splitChar);
}

/**
 * 计算商品价格
 * @param array $Goods 商品信息
 * @param array $Data 订单数据
 * @param array $conf 系统配置
 * @param mixed $User 用户信息（false表示游客）
 * @param bool $skipValidation 是否跳过必填验证
 * @param bool $includeFzPrice 是否包含分站涨价/降价
 *                             true: 计算用户实际支付价格（含分站涨价）
 *                             false: 计算基础成本价格（不含分站涨价，用于计算固定分润）
 * @return float 计算后的价格
 */

function calculatePrice($Goods, $Data, $conf, $User = false, $skipValidation = false, $includeFzPrice = true)
{
    global $DB;

    $Input = getGoodsInput($Goods);
    $InputDetails = getGoodsInputDetails($Goods);

    if (empty($Data[0])) {
        $Data[0] = '自动识别';
    }

    // 课程ID与课程名比对后确定份数（不一致优先课程ID）
    $courseCopies = calculateOrderNum($Goods, $Data);


    // 为课程ID字段生成对应份数的随机数字
    foreach ($InputDetails as $index => $field) {
        if (isset($field['types']) && $field['types'] == 3) {
            // 课程ID字段，检查是否为空
            $fieldIndex = $index;
            if (empty($Data[$fieldIndex])) {
                $randomNumbers = [];
                for ($copy = 0; $copy < $courseCopies; $copy++) {
                    // 为每份生成2-6位数的随机数字
                    $randomLength = rand(2, 6);
                    $randomNumber = '';
                    for ($i = 0; $i < $randomLength; $i++) {
                        if ($i == 0) {
                            // 第一位不能为0
                            $randomNumber .= rand(1, 9);
                        } else {
                            $randomNumber .= rand(0, 9);
                        }
                    }
                    $randomNumbers[] = $randomNumber;
                }
                // 用逗号连接所有随机数字
                $Data[$fieldIndex] = implode(',', $randomNumbers);
            }
        }
    }

    // 只有在不跳过验证时才检查必填字段
    if (!$skipValidation) {
        foreach ($Input as $k => $v) {
            if (empty($Data[$k])) {
                dies(-1, "请填写" . $v . "后再试！");
            }
        }
    }

    //获取数组最后一个值
    $pt = $Data['pt'];
    $pay = $Data['pay'];
    $type = $Data['type'];
    $money_token = $Data['money_token'];
    $notificationType = $Data['notificationType'];

    $notificationParam = $Data['notificationParam'];
    if ($notificationParam && empty($notificationType)) {
        dies(-1, "通知类型不能为空，请选择后再试！");
    }

    unset($Data['pt']);
    unset($Data['pay']);
    unset($Data['type']);
    unset($Data['money_token']);
    unset($Data['notificationType']);
    unset($Data['notificationParam']);
    //份数（使用前面计算好的 courseCopies）
    $OrderNum = $courseCopies;



    $Data['pt'] = $pt;
    $Data['pay'] = $pay;
    $Data['type'] = $type;
    $Data['money_token'] = $money_token;


    //多份折扣信息
    $filterIds = explode('|', (isset($conf['filter_id']) ? $conf['filter_id'] : ''));
    //商品id
    $goodsId = $Goods['id'];
    //商品全局涨价
    $Price = 0.00;
    //商品成本
    $Price = (float) ((isset($Goods['price']) ? $Goods['price'] : 0));

    $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);

    $Goods['price_list'] = (isset($Goods['price_list']) ? $Goods['price_list'] : '[]');
    //固定价格
    if (!empty($Goods['price_list'])) {
        $Goods['price_list'] = json_decode($Goods['price_list'], true);
    }

    $grade_id = (isset($User['grade']) ? $User['grade'] : 1);

    //是否有等级专属价格
    $has_grade_price = false;

    // grade字段：1=一级(下标0)，2=二级(下标1)...
    // 所以数组索引应该是 grade - 1
    $gradeIndex = $grade_id - 1;

    if (isset($Goods['price_list'][$gradeIndex]) && !empty($Goods['price_list'][$gradeIndex])) {
        // 当前等级有专属价格
        $has_grade_price = true;
        $Price = round($Goods['price_list'][$gradeIndex], 2);
    } else if (count($Goods['price_list']) > 0) {
        // 当前等级没有专属价格，检查是否有任何等级的价格
        // 从当前等级往下找，直到找到有值的等级价格
        for ($i = $gradeIndex - 1; $i >= 0; $i--) {
            if (isset($Goods['price_list'][$i]) && !empty($Goods['price_list'][$i])) {
                $has_grade_price = true;
                $Price = round($Goods['price_list'][$i], 2);
                break;
            }
        }
    }


    //分站加价（可控制是否应用）
    if ($includeFzPrice) {
        $priceBeforeFz = $Price;
        // 重置全局标记
        global $fzjj_used_parent_price;
        $fzjj_used_parent_price = false;
        $Price = fzjj($Price, $User, $goodsId, $Data, $Goods);

        // 注意：fzjj 函数已经处理了余额检查，如果余额不足会返回原价
        // 所以这里不需要额外的保护逻辑来阻止降价
        // 分站降价是允许的，只要余额足够支付差价即可

        // 检查分站长降价后是否需要补偿，以及余额是否足够
        // 注意：这个检查只对登录用户有效，游客的余额检查已经在 fzjj 函数中完成
        global $judge;
        if ($judge && $User && $judge['id'] != $User['id']) {
            // 计算分站长自己的成本（不含分站调价，但含等级折扣、全局加价和多份折扣）
            // 使用 calculatePrice 函数，传入分站长信息作为用户，这样会包含等级折扣
            $judgeLatest = $DB->get('user', '*', ['id' => $judge['id']]);
            if ($judgeLatest) {
                // 计算分站长自己的成本价格（不含分站调价，但含等级折扣、全局加价和多份折扣）
                $ownCostTotal = calculatePrice($Goods, $Data, $conf, $judgeLatest, true, false);
                // calculatePrice 返回的是总价（已乘以份数），需要计算单价
                // 使用全局的 $OrderNum（已在前面计算好）
                if ($OrderNum > 0) {
                    $ownCost = $ownCostTotal / $OrderNum;
                } else {
                    $ownCost = $ownCostTotal;
                }
                $ownCost = round($ownCost, 2);

                // 获取上级用户ID，计算上级调价后的价格
                $parentUserId = 0;
                if ($judgeLatest && !empty($judgeLatest['up']) && $judgeLatest['up'] > 0) {
                    $parentUserId = intval($judgeLatest['up']);
                }

                // 计算上级调价后的价格（如果上级有调价规则）
                $parentPrice = $priceBeforeFz; // 默认使用调价前的价格
                if ($parentUserId > 0) {
                    $parentPriceAdjust = $DB->get('fz_price_adjust', '*', [
                        'user_id' => $parentUserId,
                        'goods_id' => $goodsId
                    ]);

                    if ($parentPriceAdjust) {
                        $parentAdjustValue = floatval($parentPriceAdjust['adjust_value']);
                        if ($parentPriceAdjust['operation_type'] == 1) {
                            // 涨价
                            if ($parentPriceAdjust['adjust_type'] == 1) {
                                // 百分比涨价
                                $parentPrice = JiaShang($priceBeforeFz, $parentAdjustValue);
                            } else {
                                // 固定值涨价
                                $parentPrice = $priceBeforeFz + $parentAdjustValue;
                            }
                        } else {
                            // 降价
                            if ($parentPriceAdjust['adjust_type'] == 1) {
                                // 百分比降价
                                $parentPrice = $priceBeforeFz - ($priceBeforeFz * $parentAdjustValue / 100);
                            } else {
                                // 固定值降价
                                $parentPrice = $priceBeforeFz - $parentAdjustValue;
                            }
                        }
                        // 确保价格不为负数
                        if ($parentPrice < 0) {
                            $parentPrice = 0;
                        }
                        $parentPrice = round($parentPrice, 2);
                    }
                }

                // 分站长的实际成本 = min(自己的成本, 上级调价后的价格)
                // 如果上级价格更低，使用上级价格；否则使用自己的成本
                $costPrice = ($ownCost <= $parentPrice) ? $ownCost : $parentPrice;
                $costPrice = round($costPrice, 2);
            } else {
                // 如果获取不到分站长信息，使用原价作为成本
                $costPrice = $priceBeforeFz;
                $costPrice = round($costPrice, 2);
                //全局加价
                if (in_array($goodsId, $filterIds)) {
                    //不参与涨价的ID
                    $costPrice = $costPrice;
                } else {
                    $addNum = (float) ((isset($conf['addNum']) ? $conf['addNum'] : 0));
                    $priceType = (int) ((isset($conf['priceType']) ? $conf['priceType'] : 1));
                    switch ($priceType) {
                        case 1:
                            $costPrice = JiaShang($costPrice, $conf['addNum']);
                            break;
                        case 2:
                            $costPrice = ($costPrice + $addNum);
                            break;
                    }
                }

                //多份折扣
                if (!empty($Goods['discounts'])) {
                    $discountsList = array();
                    foreach (explode(',', $Goods['discounts']) as $discount) {
                        $parts = explode('|', $discount);
                        if (count($parts) >= 2) {
                            $discountsList[] = array((int) $parts[0], (float) $parts[1]);
                        }
                    }
                    usort($discountsList, function ($a, $b) {
                        if ($a[0] == $b[0]) {
                            return 0;
                        }
                        return ($a[0] < $b[0]) ? 1 : -1;
                    });

                    foreach ($discountsList as $discount) {
                        $threshold = $discount[0];
                        $price = $discount[1];
                        if ($OrderNum >= $threshold) {
                            $costPrice = $price;
                            break;
                        }
                    }
                }
                $costPrice = round($costPrice, 2);
            }

            // 计算降价后的价格（应用全局加价和多份折扣）
            $priceAfterFz = round($Price, 2);
            //全局加价
            if (in_array($goodsId, $filterIds)) {
                //不参与涨价的ID
                $priceAfterFz = $priceAfterFz;
            } else {
                $addNum = (float) ((isset($conf['addNum']) ? $conf['addNum'] : 0));
                $priceType = (int) ((isset($conf['priceType']) ? $conf['priceType'] : 1));
                switch ($priceType) {
                    case 1:
                        $priceAfterFz = JiaShang($priceAfterFz, $conf['addNum']);
                        break;
                    case 2:
                        $priceAfterFz = ($priceAfterFz + $addNum);
                        break;
                }
            }

            //多份折扣
            if (!empty($Goods['discounts'])) {
                $discountsList = array();
                foreach (explode(',', $Goods['discounts']) as $discount) {
                    $parts = explode('|', $discount);
                    if (count($parts) >= 2) {
                        $discountsList[] = array((int) $parts[0], (float) $parts[1]);
                    }
                }
                usort($discountsList, function ($a, $b) {
                    if ($a[0] == $b[0]) {
                        return 0;
                    }
                    return ($a[0] < $b[0]) ? 1 : -1;
                });

                foreach ($discountsList as $discount) {
                    $threshold = $discount[0];
                    $price = $discount[1];
                    if ($OrderNum >= $threshold) {
                        $priceAfterFz = $price;
                        break;
                    }
                }
            }
            $priceAfterFz = round($priceAfterFz, 2);

            // 计算商品默认价格与上级成本的差值
            $defaultPriceMinusCost = $priceBeforeFz - $costPrice;

            // 判断：如果改价后的价格比上级成本还低，需要检查上级余额是否足以支付补偿
            if ($priceAfterFz < $costPrice) {
                // 计算需要补偿的金额（单价差额 × 份数）
                $compensationPerUnit = $costPrice - $priceAfterFz;
                $totalCompensation = round($compensationPerUnit * $OrderNum, 2);

                // 获取分站长最新余额（如果之前已经获取过，直接使用）
                if (!isset($judgeLatest) || !$judgeLatest) {
                    $judgeLatest = $DB->get('user', ['id', 'money'], ['id' => $judge['id']]);
                }
                $judgeBalance = $judgeLatest ? (float) $judgeLatest['money'] : 0;

                // 如果余额不足，不应用降价（恢复原价）
                if ($judgeBalance < $totalCompensation) {
                    $Price = $priceBeforeFz;
                    // 恢复原价时，重置上级价格标记，允许应用等级折扣
                    global $fzjj_used_parent_price;
                    $fzjj_used_parent_price = false;
                } else {
                    // 余额足够，使用降价后的价格（$priceAfterFz 已包含全局加价和多份折扣）
                    $Price = $priceAfterFz;
                    // 设置标记，跳过后续的全局加价和多份折扣计算（避免重复计算）
                    global $fzjj_price_already_final;
                    $fzjj_price_already_final = true;
                }
            }
        }
    }

    $Price = round($Price, 2);
    //全局加价
    // 如果价格已经包含全局加价和多份折扣（分站调价后余额足够的情况），则跳过
    global $fzjj_price_already_final;
    if (!empty($fzjj_price_already_final)) {
        // 价格已经是最终价格，跳过全局加价和多份折扣计算
        unset($fzjj_price_already_final);
    } else {
        if (in_array($goodsId, $filterIds)) {
            //不参与涨价的ID
            $Price = $Price;
        } else {
            $addNum = (float) ((isset($conf['addNum']) ? $conf['addNum'] : 0));
            $priceType = (int) ((isset($conf['priceType']) ? $conf['priceType'] : 1));
            switch ($priceType) {
                case 1:
                    $Price = JiaShang($Price, $conf['addNum']);
                    break;
                case 2:
                    $Price = ($Price + $addNum);
                    break;
            }
        }

        //多份折扣
        if (!empty($Goods['discounts'])) {
            $discountsList = array();
            foreach (explode(',', $Goods['discounts']) as $discount) {
                $parts = explode('|', $discount);
                if (count($parts) >= 2) {
                    $discountsList[] = array((int) $parts[0], (float) $parts[1]);
                }
            }
            usort($discountsList, function ($a, $b) {
                if ($a[0] == $b[0]) {
                    return 0;
                }
                return ($a[0] < $b[0]) ? 1 : -1;
            });

            foreach ($discountsList as $discount) {
                $threshold = $discount[0];
                $price = $discount[1];
                if ($OrderNum >= $threshold) {
                    $Price = $price;
                    break;
                }
            }
        }
    }

    //等级折扣
    // 如果使用了上级价格，则不再应用等级折扣（上级价格已经是最终价格）
    global $fzjj_used_parent_price;
    if (!$has_grade_price && !in_array($goodsId, explode(",", $conf['gids'])) && !$fzjj_used_parent_price) {
        $Price = round($Price, 2);
        if ($User) {
            $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
            if (count($Grade) >= $User['grade']) {
                switch ($Grade[$User['grade'] - 1]['type']) {
                    case 1:
                        $Price = JianQu($Price, $Grade[$User['grade'] - 1]['value']);
                        break;
                    case 2:
                        $Price = $Price - $Grade[$User['grade'] - 1]['value'];
                        break;
                }
            }
        }
    }


    $Price = round($Price * $OrderNum, 2);
    //通知加价
    if (((isset($Goods['state']) ? $Goods['state'] : 0)) == 1 && ((isset($Goods['state_price']) ? $Goods['state_price'] : 0)) > 0 && !empty($notificationParam)) {
        $Price += (float) $Goods['state_price'];
    }

    $Price = round($Price, 2);
    if (function_exists('plugin_filter')) {
        $Price = plugin_filter('goods.price.calc.filter', $Price, [
            'goods_id' => (isset($Goods['id']) ? $Goods['id'] : 0),
            'goods' => $Goods,
            'qty' => (isset($OrderNum) ? $OrderNum : 1),
            'uid' => (isset($User['id']) ? $User['id'] : 0),
            'data' => $Data,
        ]);
    }

    return $Price;
}

/**
 * 分站加价/降价计算
 * @param float $totalPrice 原始价格
 * @param array $User 用户信息
 * @param int $goodsId 商品ID
 * @return float 调价后的价格
 */
/**
 * 检查分站长余额是否足够支付调价后的差价
 * @param int $fzUserId 分站长用户ID
 * @param int $goodsId 商品ID
 * @param float $priceBeforeAdjust 调价前的价格（不含分站调价，但含其他所有因素）
 * @param float $priceAfterAdjust 调价后的价格（含分站调价）
 * @param array $Data 订单数据（可选，用于计算份数等）
 * @return bool 余额是否足够
 */

function checkFzBalanceForAdjust($fzUserId, $goodsId, $priceBeforeAdjust, $priceAfterAdjust, $Data = [])
{
    global $DB, $conf;

    // 获取分站长最新余额和等级信息
    $fzUser = $DB->get('user', ['id', 'money', 'grade'], ['id' => $fzUserId]);
    if (!$fzUser) {
        return false; // 分站长不存在，不允许调价
    }

    $fzBalance = (float)$fzUser['money'];

    // 如果余额为负数，不允许调价
    if ($fzBalance < 0) {
        return false;
    }

    // 获取商品信息
    $Goods = $DB->get('goods', '*', ['id' => $goodsId]);
    if (!$Goods) {
        return false; // 商品不存在
    }

    // 计算订单份数
    $orderNum = 1; // 默认1份
    if (!empty($Data)) {
        // 处理课程ID字段的自动填充
        $courseCopies = 1;
        $splitChar = ',';
        if (!empty($Goods['extend'])) {
            $extendData = json_decode($Goods['extend'], true);
            if (isset($extendData['split_char']) && !empty($extendData['split_char'])) {
                $splitChar = $extendData['split_char'];
            }
        }

        $InputDetails = getGoodsInputDetails($Goods);
        foreach ($InputDetails as $index => $field) {
            if (isset($field['types']) && $field['types'] == 4) {
                // 课程内容字段
                if (!empty($Data[$index])) {
                    $courseContent = trim($Data[$index]);
                    if (strpos($courseContent, $splitChar) !== false) {
                        $contentParts = explode($splitChar, $courseContent);
                        $courseCopies = count($contentParts);
                    }
                }
                break;
            }
        }
        $orderNum = $courseCopies;
    }

    // 计算分站长的成本价格（含等级折扣，含全局加价和多份折扣，但不含分站调价）
    // 注意：calculatePrice 返回的是总价（已乘以份数）
    $FzCostPrice = calculatePrice($Goods, $Data, $conf, $fzUser, true, false);

    // 计算用户实际支付价格（调价后的价格，需要考虑份数）
    // 注意：$priceAfterAdjust 是单价，需要乘以份数得到总价
    $UserPayPrice = $priceAfterAdjust * $orderNum;

    // 计算基础成本价格（不含分站调价，不含等级折扣，含全局加价和多份折扣）
    // 注意：calculatePrice 返回的是总价（已乘以份数）
    $BaseCostPrice = calculatePrice($Goods, $Data, $conf, false, true, false);

    // 计算分站长权限优惠金额
    $FzDiscount = $BaseCostPrice - $FzCostPrice;

    // 计算总差价（商品基础成本 - 用户实际支付）
    $TotalDiff = $BaseCostPrice - $UserPayPrice;

    // 分站长实际应扣款 = 总差价 - 分站长权限优惠
    // 简化逻辑：分站长应扣款 = (基础成本 - 用户支付) - (基础成本 - 分站长成本)
    //          = 基础成本 - 用户支付 - 基础成本 + 分站长成本
    //          = 分站长成本 - 用户支付
    // 这样更直观：如果用户支付低于分站长成本，分站长需要补差价
    $FzMoney = $FzCostPrice - $UserPayPrice;

    // 如果应扣款 <= 0，说明分站长有利润或持平，不需要检查余额
    if ($FzMoney <= 0) {
        return true;
    }

    // 检查余额是否足够支付应扣款
    return $fzBalance >= $FzMoney;
}

function fzjj($totalPrice, $User, $goodsId = 0, $Data = [], $Goods = [])
{
    global $judge, $DB, $conf;
    // 标记是否使用了上级价格（用于后续跳过等级折扣）
    global $fzjj_used_parent_price;
    $fzjj_used_parent_price = false;

    // 判断是否需要应用分站调价：
    // 1. 游客访问（$User 为 false）时，需要应用分站调价（游客默认等级为一级用户）
    // 2. 登录用户但不是分站长自己时，需要应用分站调价
    // 3. 分站长自己访问时，不应用调价
    $shouldApplyAdjust = false;
    if (!$User) {
        // 游客访问，需要应用分站调价
        $shouldApplyAdjust = true;
    } else {
        // 已登录用户
        if ($conf['zhuzhan'] == href(1)) {
            // 主站模式
            // 如果用户有上线，说明用户是下级，需要应用调价
            if (isset($User['up']) && $User['up'] > 0) {
                // 用户有上线，是下级，需要应用调价
                $shouldApplyAdjust = true;
            } else if ($judge && isset($judge['id'])) {
                // 如果用户没有上线（不是下级），但存在分站信息（通过分站链接访问），也需要应用调价
                // 这种情况适用于普通用户通过分站链接访问主站的情况
                $shouldApplyAdjust = true;
            }
            // 如果用户没有上线且没有分站信息，不应用调价（可能是分站长自己或普通用户直接访问主站）
        } else {
            // 分站模式
            // 无论用户是否是分站长自己，都需要进入后续逻辑
            // 因为分站长自己访问时，需要执行价格比较逻辑（自己的成本 vs 上级调价后的价格）
            // 后续会通过 $isOwnFz 来判断是否需要应用分站调价
            if ($judge && isset($judge['id'])) {
                // 存在分站信息，需要进入后续逻辑
                $shouldApplyAdjust = true;
            }
        }
    }

    if ($shouldApplyAdjust) {
        // 从分站商品调价表中查询
        if ($goodsId > 0) {
            $fzUserId = 0;

            // 判断分站长ID的来源：
            // 1. 主站模式下，如果用户已登录且有上线，则从用户的上线获取分站长ID
            // 2. 分站模式下，从 $judge['id'] 获取分站长ID
            // 3. 游客访问分站时，从 $judge['id'] 获取分站长ID
            if ($conf['zhuzhan'] == href(1)) {
                // 主站模式
                if ($User && isset($User['up']) && $User['up'] > 0) {
                    // 用户已登录且有上线，从上线获取分站长ID
                    $fzUserId = $User['up'];
                } else if ($judge && isset($judge['id'])) {
                    // 游客访问主站但通过分站链接访问，从 $judge 获取
                    $fzUserId = $judge['id'];
                }
            } else {
                // 分站模式，从 $judge['id'] 获取分站长ID
                if ($judge && isset($judge['id'])) {
                    $fzUserId = $judge['id'];
                }
            }

            // 判断当前分站长是否是自己
            $isOwnFz = false;
            if ($fzUserId > 0 && $User && isset($User['id']) && $fzUserId == $User['id']) {
                // 当前分站长是自己，跳过分站调价，直接使用上级调价规则
                $isOwnFz = true;
            }

            // 只有获取到有效的分站长ID且分站长不是自己，才查询分站调价记录
            if ($fzUserId > 0 && !$isOwnFz) {
                $priceAdjust = $DB->get('fz_price_adjust', '*', [
                    'user_id' => $fzUserId,
                    'goods_id' => $goodsId
                ]);
            } else {
                $priceAdjust = false;
            }

            // 保存调价前的价格，用于后续计算上级价格
            $priceBeforeAdjust = $totalPrice;
            // 当用户访问的分站是自己的分站时，获取自己的成本和上级调价后的价格，将这两个价格做个对比，哪个便宜就返回哪个
            if ($isOwnFz && $User && $fzUserId > 0) {
                // 获取自己的完整用户信息（包括等级等）
                $fzUser = $DB->get('user', '*', ['id' => $fzUserId]);
                if (!$fzUser) {
                    // 如果获取不到用户信息，使用默认价格
                    $ownCost = $priceBeforeAdjust;
                } else {
                    // 计算自己的成本（使用 calculatePrice，不包含分站调价，但包含等级折扣）
                    // 如果 $Goods 为空，从数据库获取商品信息
                    $goodsInfo = $Goods;
                    if (empty($goodsInfo) && $goodsId > 0) {
                        $goodsInfo = $DB->get('goods', '*', ['id' => $goodsId]);
                    }

                    // 如果 $Data 为空，使用默认值
                    $orderData = $Data;
                    if (empty($orderData)) {
                        $orderData = ['自动识别'];
                    }

                    if (!empty($goodsInfo)) {
                        // 注意：calculatePrice 返回的是总价（已乘以份数），但这里我们需要的是单价
                        // 所以需要先计算总价，然后除以份数
                        $ownCostTotal = calculatePrice($goodsInfo, $orderData, $conf, $fzUser, true, false);
                        // 计算订单份数
                        $orderNum = 1;
                        $InputDetails = getGoodsInputDetails($goodsInfo);
                        $splitChar = ',';
                        if (!empty($goodsInfo['extend'])) {
                            $extendData = json_decode($goodsInfo['extend'], true);
                            if (isset($extendData['split_char']) && !empty($extendData['split_char'])) {
                                $splitChar = $extendData['split_char'];
                            }
                        }
                        foreach ($InputDetails as $index => $field) {
                            if (isset($field['types']) && $field['types'] == 4) {
                                if (!empty($orderData[$index])) {
                                    $courseContent = trim($orderData[$index]);
                                    if (strpos($courseContent, $splitChar) !== false) {
                                        $contentParts = explode($splitChar, $courseContent);
                                        $orderNum = count($contentParts);
                                    }
                                }
                                break;
                            }
                        }
                        if ($orderNum > 0) {
                            $ownCost = $ownCostTotal / $orderNum;
                        } else {
                            $ownCost = $ownCostTotal;
                        }
                    } else {
                        // 如果无法获取商品信息，使用默认价格
                        $ownCost = $priceBeforeAdjust;
                    }
                }
                $ownCost = round($ownCost, 2);

                // 获取上级用户ID
                $parentUserId = 0;
                if ($fzUser && !empty($fzUser['up']) && $fzUser['up'] > 0) {
                    $parentUserId = intval($fzUser['up']);
                }

                // 计算上级调价后的价格
                $parentPrice = $priceBeforeAdjust;
                if ($parentUserId > 0) {
                    $parentPriceAdjust = $DB->get('fz_price_adjust', '*', [
                        'user_id' => $parentUserId,
                        'goods_id' => $goodsId
                    ]);

                    if ($parentPriceAdjust) {
                        $parentAdjustValue = floatval($parentPriceAdjust['adjust_value']);
                        if ($parentPriceAdjust['operation_type'] == 1) {
                            // 涨价
                            if ($parentPriceAdjust['adjust_type'] == 1) {
                                // 百分比涨价
                                $parentPrice = JiaShang($priceBeforeAdjust, $parentAdjustValue);
                            } else {
                                // 固定值涨价
                                $parentPrice = $priceBeforeAdjust + $parentAdjustValue;
                            }
                        } else {
                            // 降价
                            if ($parentPriceAdjust['adjust_type'] == 1) {
                                // 百分比降价
                                $parentPrice = $priceBeforeAdjust - ($priceBeforeAdjust * $parentAdjustValue / 100);
                            } else {
                                // 固定值降价
                                $parentPrice = $priceBeforeAdjust - $parentAdjustValue;
                            }
                        }
                        // 确保价格不为负数
                        if ($parentPrice < 0) {
                            $parentPrice = 0;
                        }
                    }
                }
                // 比较两个价格，返回更便宜的那个
                if ($ownCost <= $parentPrice) {
                    // 使用自己的成本价格，不设置标记，允许后续应用等级折扣
                    return $ownCost;
                } else {
                    // 使用上级价格，不再应用等级折扣
                    global $fzjj_used_parent_price;
                    $fzjj_used_parent_price = true;
                    return $parentPrice;
                }
            }

            // 游客访问分站时，如果没有调价规则，直接返回默认价格
            if (!$User && !$priceAdjust) {
                return $totalPrice;
            }

            // 登录其他分站长的分站时，先获取自己的成本和上级改价后的成本，谁的便宜用谁的
            $hasUserParent = false; // 标记用户是否有上级
            if ($User && isset($User['up']) && $User['up'] > 0 && !$isOwnFz) {
                $hasUserParent = true; // 用户有上级

                // 1. 计算用户自己的成本（使用 calculatePrice，不包含分站调价，但包含等级折扣）
                $userOwnCost = $priceBeforeAdjust;
                // 如果 $Goods 为空，从数据库获取商品信息
                $goodsInfo = $Goods;
                if (empty($goodsInfo) && $goodsId > 0) {
                    $goodsInfo = $DB->get('goods', '*', ['id' => $goodsId]);
                }

                // 如果 $Data 为空，使用默认值
                $orderData = $Data;
                if (empty($orderData)) {
                    $orderData = ['自动识别'];
                }

                if (!empty($goodsInfo)) {
                    // 注意：calculatePrice 返回的是总价（已乘以份数），但这里我们需要的是单价
                    // 所以需要先计算总价，然后除以份数
                    $userOwnCostTotal = calculatePrice($goodsInfo, $orderData, $conf, $User, true, false);
                    // 计算订单份数
                    $orderNum = 1;
                    $InputDetails = getGoodsInputDetails($goodsInfo);
                    $splitChar = ',';
                    if (!empty($goodsInfo['extend'])) {
                        $extendData = json_decode($goodsInfo['extend'], true);
                        if (isset($extendData['split_char']) && !empty($extendData['split_char'])) {
                            $splitChar = $extendData['split_char'];
                        }
                    }
                    foreach ($InputDetails as $index => $field) {
                        if (isset($field['types']) && $field['types'] == 4) {
                            if (!empty($orderData[$index])) {
                                $courseContent = trim($orderData[$index]);
                                if (strpos($courseContent, $splitChar) !== false) {
                                    $contentParts = explode($splitChar, $courseContent);
                                    $orderNum = count($contentParts);
                                }
                            }
                            break;
                        }
                    }
                    if ($orderNum > 0) {
                        $userOwnCost = $userOwnCostTotal / $orderNum;
                    } else {
                        $userOwnCost = $userOwnCostTotal;
                    }
                }
                $userOwnCost = round($userOwnCost, 2);

                // 2. 计算用户上级改价后的成本
                $userParentPrice = $priceBeforeAdjust;
                $userParentPriceAdjust = $DB->get('fz_price_adjust', '*', [
                    'user_id' => $User['up'],
                    'goods_id' => $goodsId
                ]);

                if ($userParentPriceAdjust) {
                    $userParentAdjustValue = floatval($userParentPriceAdjust['adjust_value']);
                    if ($userParentPriceAdjust['operation_type'] == 1) {
                        // 涨价
                        if ($userParentPriceAdjust['adjust_type'] == 1) {
                            // 百分比涨价
                            $userParentPrice = JiaShang($priceBeforeAdjust, $userParentAdjustValue);
                        } else {
                            // 固定值涨价
                            $userParentPrice = $priceBeforeAdjust + $userParentAdjustValue;
                        }
                    } else {
                        // 降价
                        if ($userParentPriceAdjust['adjust_type'] == 1) {
                            // 百分比降价
                            $userParentPrice = $priceBeforeAdjust - ($priceBeforeAdjust * $userParentAdjustValue / 100);
                        } else {
                            // 固定值降价
                            $userParentPrice = $priceBeforeAdjust - $userParentAdjustValue;
                        }
                    }
                    // 确保用户上级价格不为负数
                    if ($userParentPrice < 0) {
                        $userParentPrice = 0;
                    }
                }

                // 3. 比较两个价格，返回更便宜的那个
                if ($userOwnCost <= $userParentPrice) {
                    // 使用自己的成本价格，不设置标记，允许后续应用等级折扣
                    return $userOwnCost;
                } else {
                    // 使用上级价格，不再应用等级折扣
                    global $fzjj_used_parent_price;
                    $fzjj_used_parent_price = true;
                    return $userParentPrice;
                }
            }

            // 如果用户没有上级，或者用户上级有调价规则（但这种情况已经在上面处理并返回了），再检查当前分站长的调价规则
            // 如果用户有上级但没有调价规则，已经在上面返回了，不会执行到这里
            if (!$hasUserParent && $priceAdjust) {
                // 有针对该商品的调价记录
                $adjustValue = floatval($priceAdjust['adjust_value']);
                $priceAfterAdjust = $totalPrice; // 初始化调价后的价格

                if ($priceAdjust['operation_type'] == 1) {
                    // 涨价
                    if ($priceAdjust['adjust_type'] == 1) {
                        // 百分比涨价
                        $priceAfterAdjust = JiaShang($priceBeforeAdjust, $adjustValue);
                    } else {
                        // 固定值涨价
                        $priceAfterAdjust = $priceBeforeAdjust + $adjustValue;
                    }
                } else {
                    // 降价
                    if ($priceAdjust['adjust_type'] == 1) {
                        // 百分比降价
                        $priceAfterAdjust = $priceBeforeAdjust - ($priceBeforeAdjust * $adjustValue / 100);
                    } else {
                        // 固定值降价
                        $priceAfterAdjust = $priceBeforeAdjust - $adjustValue;
                    }
                }

                // 降价后可能为负数，允许低于成本
                if ($priceAfterAdjust < 0) {
                    $priceAfterAdjust = 0;
                }

                // 对于降价操作，需要检查分站长余额是否足够支付调价后的差价
                if ($priceAdjust['operation_type'] == 2) {
                    // 降价操作
                    // 检查分站长余额是否足够支付调价后的差价
                    if (!checkFzBalanceForAdjust($fzUserId, $goodsId, $priceBeforeAdjust, $priceAfterAdjust, $Data)) {
                        // 余额不足，不应用调价，返回原价
                        return $totalPrice;
                    }

                    // 游客访问分站时，直接使用调价后的价格
                    if (!$User) {
                        $totalPrice = $priceAfterAdjust;
                    } else {
                        // 对于降价操作，需要比较分站降价后的价格和调价前的价格
                        // 如果分站降价后的价格比调价前的价格低，就用分站价格（后续会应用等级折扣）
                        // 如果分站降价后的价格比调价前的价格高，就不使用分站价格，使用调价前的价格（后续会应用等级折扣）
                        // 注意：等级折扣会在 fzjj 函数调用之后统一处理，这里不需要重复计算
                        if ($priceAfterAdjust < $priceBeforeAdjust) {
                            // 分站降价后的价格更低，使用分站价格（后续会应用等级折扣）
                            $totalPrice = $priceAfterAdjust;
                            global $fzjj_used_parent_price;
                            $fzjj_used_parent_price = true;
                        } else {
                            // 分站降价后的价格更高或相等，不使用分站价格，使用调价前的价格（后续会应用等级折扣）
                            $totalPrice = $priceBeforeAdjust;
                            // 不设置 $fzjj_used_parent_price，让后续的等级折扣正常应用
                        }
                    }
                } else {
                    // 涨价操作不需要检查余额，直接应用
                    // 如果使用了分站涨价后的价格，不再应用等级折扣
                    $totalPrice = $priceAfterAdjust;
                    global $fzjj_used_parent_price;
                    $fzjj_used_parent_price = true;
                }

                // 游客访问分站时，如果有调价规则，应用调价后直接返回，不检查上级调价
                if (!$User) {
                    return $totalPrice;
                }
            }

            // 检查分站长的上级调价：如果当前价格高于分站长上级设置的价格，则使用分站长上级价格
            // 游客访问分站时，只使用分站的调价规则，不检查上级调价
            // 登录用户才需要检查上级调价
            // 如果用户访问的是自己的分站，已经在上面处理过了，这里跳过
            // 如果用户有上级，已经在上面处理了（有调价规则就使用，没有调价规则就返回原价），这里不再检查分站长的上级调价
            // 只有当用户没有上级时，才检查分站长的调价规则和分站长的上级调价规则
            if ($fzUserId > 0 && $User && !$isOwnFz && !$hasUserParent) {
                // 获取分站长的上级用户ID
                // 在主站模式下，如果用户有上线，$fzUserId 是用户的上线，需要检查 $fzUserId 的上级的调价设置
                // 在分站模式下，需要获取分站长的上级
                $parentUserId = 0;
                // 获取 $fzUserId 的上级（无论是主站模式还是分站模式，都需要查询 $fzUserId 的 up 字段）
                $fzUser = $DB->get('user', ['up'], ['id' => $fzUserId]);
                if ($fzUser && !empty($fzUser['up']) && $fzUser['up'] > 0) {
                    $parentUserId = intval($fzUser['up']);
                }

                if ($parentUserId > 0) {
                    // 有上级，检查上级是否有调价设置
                    $parentPriceAdjust = $DB->get('fz_price_adjust', '*', [
                        'user_id' => $parentUserId,
                        'goods_id' => $goodsId
                    ]);

                    if ($parentPriceAdjust) {
                        // 上级有调价设置，计算上级价格（基于调价前的价格）
                        $parentAdjustValue = floatval($parentPriceAdjust['adjust_value']);
                        $parentPrice = $priceBeforeAdjust; // 基于调价前的价格计算上级价格

                        if ($parentPriceAdjust['operation_type'] == 1) {
                            // 涨价
                            if ($parentPriceAdjust['adjust_type'] == 1) {
                                // 百分比涨价
                                $parentPrice = JiaShang($parentPrice, $parentAdjustValue);
                            } else {
                                // 固定值涨价
                                $parentPrice = $parentPrice + $parentAdjustValue;
                            }
                        } else {
                            // 降价
                            if ($parentPriceAdjust['adjust_type'] == 1) {
                                // 百分比降价
                                $parentPrice = $parentPrice - ($parentPrice * $parentAdjustValue / 100);
                            } else {
                                // 固定值降价
                                $parentPrice = $parentPrice - $parentAdjustValue;
                            }
                        }

                        // 确保上级价格不为负数
                        if ($parentPrice < 0) {
                            $parentPrice = 0;
                        }

                        // 如果上级是降价操作，需要比较上级降价后的价格和当前价格
                        if ($parentPriceAdjust['operation_type'] == 2) {
                            // 上级降价操作
                            // 如果上级降价后的价格比当前价格低，使用上级价格（后续不再应用等级折扣）
                            // 注意：等级折扣会在 fzjj 函数调用之后统一处理，这里不需要重复计算
                            if ($parentPrice < $totalPrice) {
                                // 上级降价后的价格更低，使用上级价格，不再应用等级折扣
                                $totalPrice = $parentPrice;
                                global $fzjj_used_parent_price;
                                $fzjj_used_parent_price = true;
                            }
                            // 如果上级降价后的价格更高或相等，不使用上级价格，保持当前价格（可能是分站调价后的价格或原价）
                        } else {
                            // 上级涨价操作，如果自己的价格高于上级价格，则使用上级价格
                            // 如果使用了上级涨价后的价格，不再应用等级折扣
                            if ($totalPrice > $parentPrice) {
                                $totalPrice = $parentPrice;
                                global $fzjj_used_parent_price;
                                $fzjj_used_parent_price = true;
                            }
                        }
                    }
                }
            }
        }
    }

    return $totalPrice;
}

function getPaySign($type = 0)
{
    global $DB, $Data;

    $id = intval((isset($Data['id']) ? $Data['id'] : 0));
    if ($id <= 0) {
        return ['code' => -1, 'msg' => '请选择支付通道'];
    }

    try {
        $PayRes = $DB->get('payment_interface', '*', ['id' => $id]);
        if (!$PayRes || !class_exists('EpayPay') || !EpayPay::isEpay((isset($PayRes['payType']) ? $PayRes['payType'] : ''))) {
            return ['code' => -1, 'msg' => '仅支持易支付V1 / 易支付V2'];
        }
        return EpayPay::testCreate($PayRes, is_array($Data) ? $Data : []);
    } catch (\Throwable $e) {
        return ['code' => -1, 'msg' => '测试下单失败：' . $e->getMessage()];
    }
}

function getGoodsArr($Data, $type = 1, $t = 1)
{
    global $conf, $userip, $DB;
    if (is_auth()) {
        dies(-1, "高级版专享功能！");
    }
    test(['id|e'], '', $Data);
    $Hy = $DB->get('url', '*', ['id' => $Data['id']]);
    if (empty($Hy)) {
        dies(-1, "接口不存在");
    }
    include_once APP_ROOT . '/includes/router.php';
    $router = new Router();
    $Data['type'] = $type;
    $Data['processor'] = $Hy['class_name'];
    $Data['controller'] = 'GoodsListArr';
    $Res = $router->callErjiuAdmin($Data, $Hy);
    if (function_exists('plugin_filter') && is_array($Res) && isset($Res['data']) && is_array($Res['data'])) {
        $Res['data'] = plugin_filter('goods.list.filter', $Res['data'], [
            'uid' => 0,
            'source' => 'getGoodsArr',
            'provider_id' => (isset($Data['id']) ? $Data['id'] : 0),
        ]);
    }
    return $Res;
}

