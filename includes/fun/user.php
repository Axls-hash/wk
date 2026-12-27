<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
function userBalanceOperation($uid, $money, $title = false, $content = false)
{
    global $DB, $date;

    // 参数验证
    if (empty($uid) || !is_numeric($uid)) {
        return [
            'success' => false,
            'message' => '用户ID无效',
            'before_money' => 0,
            'after_money' => 0
        ];
    }

    // 处理金额参数（支持 +1 或 -1 这种格式，PHP的floatval可以直接处理）
    $money = trim((string)$money);
    $money_value = floatval($money);

    // 检查金额是否有效
    if ($money_value == 0) {
        return [
            'success' => false,
            'message' => '操作金额不能为0',
            'before_money' => 0,
            'after_money' => 0
        ];
    }

    // 使用处理后的金额值（floatval会自动处理+1和-1格式）
    $money = $money_value;

    // 检查用户是否存在
    $user = $DB->get('user', ['id', 'money', 'username'], ['id' => $uid]);
    if (!$user) {
        return [
            'success' => false,
            'message' => '用户不存在',
            'before_money' => 0,
            'after_money' => 0
        ];
    }

    // 获取操作前余额
    $before_money = floatval((isset($user['money']) ? $user['money'] : 0));

    // 如果是扣款，检查余额是否充足
    if ($money < 0 && $before_money < abs($money)) {
        return [
            'success' => false,
            'message' => '余额不足，当前余额：' . number_format($before_money, 2) . '元，需要：' . number_format(abs($money), 2) . '元',
            'before_money' => $before_money,
            'after_money' => $before_money
        ];
    }

    // 退款类操作：前置钩子可拦截
    $isRefundTitle = $title && (mb_strpos($title, '退') !== false || stripos($title, 'refund') !== false);
    if ($isRefundTitle && function_exists('plugin_order_refund_before')) {
        $refundBeforeCtx = [
            'order_id' => 0,
            'amount' => abs($money),
            'user_id' => (int)$uid,
            'reason' => $title,
            'change' => $money,
        ];
        if (!plugin_order_refund_before($refundBeforeCtx)) {
            return [
                'success' => false,
                'message' => plugin_abort_msg($refundBeforeCtx, '退款被插件拦截'),
                'before_money' => $before_money,
                'after_money' => $before_money
            ];
        }
    }

    // 计算操作后余额
    $after_money = $before_money + $money;

    // 执行余额更新
    if ($money > 0) {
        // 加款
        $DB->update('user', ['money[+]' => $money], ['id' => $uid]);
    } else {
        // 扣款
        $DB->update('user', ['money[-]' => abs($money)], ['id' => $uid]);
    }

    // 重新获取余额，确保准确性
    $updated_user = $DB->get('user', 'money', ['id' => $uid]);
    if ($updated_user !== false) {
        $after_money = floatval($updated_user);
    }

    // 生成日志内容
    if (empty($content)) {
        $operation_type = $money > 0 ? '加款' : '扣款';
        $money_abs = abs($money);
        $content = "余额{$operation_type}操作，{$operation_type}金额：" . number_format($money_abs, 2) . "元，操作前余额：" . number_format($before_money, 2) . "元，操作后余额：" . number_format($after_money, 2) . "元";
    }

    if ($title) {
        userlog($title, $content, $money, $uid);
    }

    $balanceCtx = [
        'user_id' => (int)$uid,
        'change' => $money,
        'balance' => $after_money,
        'before' => $before_money,
        'reason' => $title ?: '',
        'content' => $content ?: '',
    ];
    if (function_exists('plugin_fire')) {
        plugin_fire('user.balance.change.after', $balanceCtx);
        // 标题含「退」时同步触发退款后置钩子（兼容无独立退款入口的路径）
        if ($title && (mb_strpos($title, '退') !== false || stripos($title, 'refund') !== false)) {
            $refundCtx = [
                'order_id' => 0,
                'amount' => abs($money),
                'user_id' => (int)$uid,
                'reason' => $title,
            ];
            plugin_fire('order.refund.after', $refundCtx);
        }
    }

    return [
        'success' => true,
        'message' => '操作成功',
        'before_money' => $before_money,
        'after_money' => $after_money
    ];
}

function uploadPictureUser()
{
    // 完全禁用错误报告，防止Notice警告污染JSON
    error_reporting(0);
    @ini_set('display_errors', '0');

    // 清理所有输出缓冲区
    while (ob_get_level() > 0) ob_end_clean();

    // 项目根temp目录的绝对路径
    $projectTempDir = ROOT . 'temp';
    // 确保temp目录存在，无则创建
    if (!is_dir($projectTempDir)) {
        mkdir($projectTempDir, 0777, true);
    }
    // 动态设置PHP上传临时目录
    ini_set('upload_tmp_dir', $projectTempDir);
    global $conf, $Data;

    $_QET = (isset($Data) ? $Data : []);
    // 兼容 query / body
    $md5Param = '';
    if (!empty($_GET['md5'])) {
        $md5Param = preg_replace('/[^a-f0-9]/i', '', (string) $_GET['md5']);
    } elseif (!empty($_QET['md5'])) {
        $md5Param = preg_replace('/[^a-f0-9]/i', '', (string) $_QET['md5']);
    }
    $use_relative = (isset($_QET['relative']) && (int) $_QET['relative'] === 1)
        || (isset($_GET['relative']) && (int) $_GET['relative'] === 1);

    $md5Dir = ROOT . 'admin/assets/img/md5';
    if (!is_dir($md5Dir)) {
        @mkdir($md5Dir, 0777, true);
    }

    // MD5 目录已有文件则复用 URL（预检或正式上传撞库）
    $findMd5File = function ($md5) use ($md5Dir, $use_relative) {
        if ($md5 === '' || strlen($md5) < 32) {
            return null;
        }
        $matches = glob($md5Dir . '/' . $md5 . '.*');
        if (!$matches || !is_file($matches[0])) {
            return null;
        }
        $base = basename($matches[0]);
        $relative_path = '/admin/assets/img/md5/' . $base;
        return $use_relative ? $relative_path : (href(2) . $relative_path);
    };

    $uploadedFile = (isset($_FILES['file']) ? $_FILES['file'] : null);
    $hasFile = $uploadedFile && is_uploaded_file((isset($uploadedFile['tmp_name']) ? $uploadedFile['tmp_name'] : ''));

    // 仅 MD5 预检（不带 file）
    if (!$hasFile && $md5Param !== '') {
        $existUrl = $findMd5File($md5Param);
        if ($existUrl) {
            return [
                'code' => 0,
                'msg' => '已存在相同文件',
                'exists' => true,
                'duplicate' => true,
                'url' => $existUrl,
                'SrcArr' => [$existUrl],
            ];
        }
        return [
            'code' => 0,
            'msg' => '文件不存在',
            'exists' => false,
            'duplicate' => false,
            'url' => '',
            'SrcArr' => [],
        ];
    }

    if (!$hasFile) {
        dies(-1, '未检测到上传的文件！');
    }

    // 检查上传错误
    if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
        // 如果有错误，尝试清理临时文件
        if (file_exists($uploadedFile['tmp_name'])) {
            @unlink($uploadedFile['tmp_name']);
        }
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => '文件大小超过 php.ini 限制！',
            UPLOAD_ERR_FORM_SIZE => '文件大小超过表单限制！',
            UPLOAD_ERR_PARTIAL => '文件只上传了部分！',
            UPLOAD_ERR_NO_FILE => '没有文件被上传！',
            UPLOAD_ERR_NO_TMP_DIR => '临时目录不存在！',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败！',
            UPLOAD_ERR_EXTENSION => '文件上传被扩展程序阻止！',
        ];
        $errorMsg = isset($errorMessages[$uploadedFile['error']]) ? $errorMessages[$uploadedFile['error']] : '文件上传失败！';
        dies(-1, $errorMsg);
    }

    // 内容 MD5（去重键=原始文件，压缩前）
    $fileMd5 = md5_file($uploadedFile['tmp_name']);
    if ($md5Param !== '' && strtolower($md5Param) !== strtolower($fileMd5)) {
        // 客户端传了 md5 但不一致时仍以服务端为准
        $fileMd5 = $fileMd5;
    }

    $existUrl = $findMd5File($fileMd5);
    if ($existUrl) {
        if (file_exists($uploadedFile['tmp_name'])) {
            @unlink($uploadedFile['tmp_name']);
        }
        return [
            'code' => 0,
            'msg' => '已存在相同文件',
            'exists' => true,
            'duplicate' => true,
            'url' => $existUrl,
            'SrcArr' => [$existUrl],
        ];
    }

    $allowedImage = ['image/png', 'image/gif', 'image/jpeg', 'image/webp', 'image/bmp'];
    $allowedVideo = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-msvideo'];
    $mime = (isset($uploadedFile['type']) ? $uploadedFile['type'] : '');
    // 魔数兜底
    $finfo = @finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo) {
        $detected = finfo_file($finfo, $uploadedFile['tmp_name']);
        finfo_close($finfo);
        if ($detected) {
            $mime = $detected;
        }
    }

    $isImage = in_array($mime, $allowedImage, true);
    $isVideo = in_array($mime, $allowedVideo, true);
    if (!$isImage && !$isVideo) {
        if (file_exists($uploadedFile['tmp_name'])) {
            @unlink($uploadedFile['tmp_name']);
        }
        dies(-1, '只允许上传图片(png/jpg/gif/webp)或视频(mp4/webm/ogg)！');
    }

    if ($isVideo && filesize($uploadedFile['tmp_name']) > 100 * 1024 * 1024) {
        if (file_exists($uploadedFile['tmp_name'])) {
            @unlink($uploadedFile['tmp_name']);
        }
        dies(-1, '视频请不超过 100MB！');
    }

    $extMap = [
        'image/gif' => '.gif',
        'image/jpeg' => '.jpeg',
        'image/png' => '.png',
        'image/webp' => '.webp',
        'image/bmp' => '.bmp',
        'video/mp4' => '.mp4',
        'video/webm' => '.webm',
        'video/ogg' => '.ogg',
        'video/quicktime' => '.mov',
        'video/x-msvideo' => '.avi',
    ];
    $ext = (isset($extMap[$mime]) ? $extMap[$mime] : ($isVideo ? '.mp4' : '.png'));
    $ImageName = $fileMd5 . $ext;

    // md5 目录落盘（去重路径）
    $targetDir = $md5Dir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0777, true)) {
        if (file_exists($uploadedFile['tmp_name'])) {
            @unlink($uploadedFile['tmp_name']);
        }
        dies(-1, '无法创建目标目录！');
    }

    $targetPath = $targetDir . '/' . $ImageName;
    if (!move_uploaded_file($uploadedFile['tmp_name'], $targetPath)) {
        if (file_exists($uploadedFile['tmp_name'])) {
            @unlink($uploadedFile['tmp_name']);
        }
        dies(-1, '文件移动失败！');
    }

    $relative_path = '/admin/assets/img/md5/' . $ImageName;
    $images_address = href(2) . $relative_path;
    $return_path = $use_relative ? $relative_path : $images_address;

    // 设置默认 type 值
    $_QET['type'] = (isset($_QET['type']) ? $_QET['type'] : 1);

    // 返回结果
    if (isset($_QET['type']) && (int) $_QET['type'] === 2) {
        dier([
            'location' => $return_path,
        ]);
    }

    return [
        'code' => 0,
        'msg' => $isVideo ? '视频上传成功' : '图片上传成功',
        'exists' => false,
        'duplicate' => false,
        'url' => $return_path,
        'SrcArr' => [$return_path],
    ];
}

function is_safe_user_avatar_path($url)
{
    $url = trim((string) $url);
    if ($url === '' || strpos($url, '..') !== false || strpos($url, "\0") !== false) {
        return false;
    }
    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        $path = $url;
    }
    if (!preg_match('#^/admin/assets/img/#', $path)) {
        return false;
    }
    return !preg_match('/\.(mp4|webm|ogg|mov|avi)$/i', $path);
}

function user_avatar_url($user)
{
    $avatar = is_array($user) ? ((isset($user['avatar']) ? $user['avatar'] : '')) : '';
    if (is_safe_user_avatar_path($avatar)) {
        $path = parse_url($avatar, PHP_URL_PATH);
        return (is_string($path) && $path !== '') ? $path : $avatar;
    }
    $qq = is_array($user) ? preg_replace('/\D/', '', (string) ((isset($user['qq']) ? $user['qq'] : ''))) : '';
    if ($qq !== '') {
        return 'https://q1.qlogo.cn/g?b=qq&nk=' . $qq . '&s=640';
    }
    return '';
}

function api_getUser()
{
    global $Data, $conf, $DB, $userip;
    $Res = $DB->get('user', '*', ['id' => $Data['uid'], 'keys' => $Data['key']]);
    if (!$Res) {
        dies(-1, '用户不存在');
    }
    if ($Res['code'] != 1) {
        dies(-1, '账号已被封禁');
    }
    if (!empty($Res['ip'])) {
        $IP = explode("\n", $Res['ip']);
        if (!in_array(userip(), $IP)) {
            dies(-1, "IP地址 [ " . userip() . " ] 未设置白名单，无法使用！");
        }
    }
    return $Res;
}

function userlog($title, $content, $money, $uid)
{
    global $DB, $date;
    $DB->insert('user_log', [
        'ext1' => $title,
        'content' => $content,
        'value' => $money,
        'uid' => $uid,
        'addtime' => $date
    ]);
}

function tokenlog($content, $money, $id)
{
    global $date, $DB;
    $DB->insert('token_log', ['content' => $content, 'money' => $money, 'tid' => $id, 'addtime' => date('Y-m-d H:i:s')]);
}

/**
 * 获取设备唯一标识（用于免费商品领取等场景）
 * 优先级：已登录用户ID > Session ID > IP+UserAgent组合
 * @return string 设备唯一标识
 */

function getDeviceIdentifier()
{
    return fileSession::getUserIdentifier();
}

/**
 * 检查设备是否已领取免费商品
 * @param int $goodsId 商品ID
 * @return bool true=已领取，false=未领取
 */

function hasClaimedFreeGoods($goodsId)
{
    global $DB;

    $deviceId = getDeviceIdentifier();

    // 查询该设备是否已领取过该商品
    $record = $DB->get('free_goods_claim', '*', [
        'device_id' => $deviceId,
        'goods_id' => $goodsId
    ]);

    return !empty($record);
}

/**
 * 记录免费商品领取
 * @param int $goodsId 商品ID
 * @param int $orderId 订单ID（可选）
 * @param string $goodsName 商品名称（可选）
 * @param string $orderNo 订单编号（可选）
 * @return bool 是否记录成功
 */

function recordFreeGoodsClaim($goodsId, $orderId = 0, $goodsName = '', $orderNo = '')
{
    global $DB, $UserData;

    $deviceId = getDeviceIdentifier();

    // 基于份数限制检查是否还能领取（支持多次领取上限）
    $limit = getFreeGoodsLimit($goodsId);
    if ($limit <= 0) $limit = 1;
    $claimed = getFreeGoodsClaimCount($goodsId);
    if ($claimed >= $limit) {
        return false;
    }

    // 计算本次领取的份数：优先取订单份数（sky_order.num），否则按1份
    $claimNum = 1;
    if (!empty($orderId)) {
        try {
            $num = $DB->get('order', 'num', ['id' => $orderId]);
            if (!empty($num)) {
                $claimNum = (int)$num;
                if ($claimNum <= 0) $claimNum = 1;
            }
        } catch (Exception $e) {
            $claimNum = 1;
        }
    }
    // 防止超限写入（并发下再次校验：本次份数+已领取 <= 限额）
    if (($claimed + $claimNum) > $limit) {
        return false;
    }

    // 记录领取信息
    $insertData = [
        'device_id' => $deviceId,
        'goods_id' => $goodsId,
        'goods_name' => $goodsName,
        'order_id' => $orderId,
        'order_no' => $orderNo,
        'user_id' => !empty($UserData) ? $UserData['id'] : 0,
        'username' => !empty($UserData) ? $UserData['user'] : '',
        'ip' => userip(),
        'user_agent' => (isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : ''),
        'claim_num' => $claimNum,
        'claim_time' => date('Y-m-d H:i:s')
    ];

    try {
        $result = $DB->insert('free_goods_claim', $insertData);
        return $result !== false;
    } catch (Exception $e) {
        // 若因缺少 claim_num 字段导致失败，则回退为不写入该字段再试一次，保证兼容旧库
        $msg = $e->getMessage();
        if (stripos($msg, 'claim_num') !== false && (stripos($msg, 'Unknown column') !== false || stripos($msg, 'no such column') !== false)) {
            try {
                unset($insertData['claim_num']);
                $result = $DB->insert('free_goods_claim', $insertData);
                return $result !== false;
            } catch (Exception $e2) {
                error_log("记录免费商品领取失败(回退后): " . $e2->getMessage());
                return false;
            }
        }
        error_log("记录免费商品领取失败: " . $msg);
        return false;
    }
}

/**
 * 获取设备已领取的免费商品列表
 * @return array 已领取的商品ID数组
 */

function getClaimedFreeGoodsList()
{
    global $DB;

    $deviceId = getDeviceIdentifier();

    $records = $DB->select('free_goods_claim', 'goods_id', [
        'device_id' => $deviceId
    ]);

    return $records ?: [];
}

/**
 * 检查商品是否为免费商品
 * @param int $goodsId 商品ID
 * @return bool true=免费商品，false=非免费商品
 */

function isFreeGoods($goodsId)
{
    global $conf;

    // 检查免费商品开关是否开启
    if (empty($conf['free_goods_switch']) || $conf['free_goods_switch'] != '1') {
        return false;
    }

    // 检查是否配置了免费商品ID/配置
    if (empty($conf['free_goods_ids'])) {
        return false;
    }

    // 兼容旧版本（逗号分隔ID字符串）与新版本（JSON：{"123":{"num":1},"456":{"num":2}}）
    $config = getFreeGoodsConfig();
    return isset($config[(string)$goodsId]) && (int)$config[(string)$goodsId] > 0;
}

/**
 * 解析免费商品配置，兼容旧格式与新格式
 * 旧格式： "1,2,3"
 * 新格式： {"123":{"num":1},"456":{"num":2}}
 * 返回：['商品ID字符串' => 允许份数(int)]
 */

function getFreeGoodsConfig()
{
    global $conf;

    $result = [];
    $raw = trim((string)$conf['free_goods_ids']);
    if ($raw === '') {
        return $result;
    }

    // 尝试解析为JSON对象
    if ($raw[0] === '{' || $raw[0] === '[') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            // 兼容两种可能结构：
            // 1) 对象：{"123":{"num":2}}
            // 2) 数组：[{"id":"123","num":2}, ...]
            if (array_values($decoded) !== $decoded) {
                // 对象结构
                foreach ($decoded as $gid => $cfg) {
                    $num = 0;
                    if (is_array($cfg) && isset($cfg['num'])) {
                        $num = (int)$cfg['num'];
                    } elseif (is_numeric($cfg)) {
                        $num = (int)$cfg; // 容错：直接给数字
                    }
                    if ($num > 0) {
                        $result[(string)$gid] = $num;
                    }
                }
            } else {
                // 数组结构
                foreach ($decoded as $item) {
                    if (is_array($item)) {
                        $gid = isset($item['id']) ? (string)$item['id'] : (isset($item['goods_id']) ? (string)$item['goods_id'] : null);
                        $num = isset($item['num']) ? (int)$item['num'] : 0;
                        if ($gid !== null && $num > 0) {
                            $result[$gid] = $num;
                        }
                    }
                }
            }
        }
    }

    // 如果JSON解析失败或为空，则按旧格式处理
    if (empty($result)) {
        $ids = array_filter(array_map('trim', explode(',', $raw)), function ($v) {
            return $v !== '';
        });
        foreach ($ids as $id) {
            $result[(string)$id] = 1; // 旧格式默认每个ID仅1份
        }
    }

    return $result;
}

/**
 * 获取免费商品允许的份数（默认1）
 */

function getFreeGoodsLimit($goodsId)
{
    $config = getFreeGoodsConfig();
    return isset($config[(string)$goodsId]) ? max(1, (int)$config[(string)$goodsId]) : 0;
}

/**
 * 获取当前设备对指定商品已领取的份数
 */

function getFreeGoodsClaimCount($goodsId)
{
    global $DB;
    $deviceId = getDeviceIdentifier();
    // 优先汇总 claim_num（份数），若字段不存在则回退为按条数统计
    try {
        $sum = $DB->sum('free_goods_claim', 'claim_num', [
            'device_id' => $deviceId,
            'goods_id' => $goodsId
        ]);
        if ($sum === null) {
            $sum = 0;
        }
        return (int)$sum;
    } catch (Exception $e) {
        return (int)$DB->count('free_goods_claim', [
            'device_id' => $deviceId,
            'goods_id' => $goodsId
        ]);
    }
}

/**
 * 获取免费商品领取限制提示信息
 * @return string 提示信息
 */

function getFreeGoodsLimitMsg($goodsId = null)
{
    global $conf;

    // 渲染占位符：支持 [剩余数量]/[remaining] 与 [已下单数量]/[ordered]
    $render = function ($msg) use ($goodsId) {
        if ($goodsId === null) return $msg;
        $limit = getFreeGoodsLimit($goodsId);
        if ($limit <= 0) $limit = 1;
        $ordered = getFreeGoodsClaimCount($goodsId);
        $remaining = max(0, $limit - $ordered);

        // 允许中文与英文占位符，统一替换为数值
        $search = [
            '[剩余数量]',
            '[已下单数量]',
            '[总数量]',
            '[remaining]',
            '[ordered]',
            '[total]',
            '[REMAINING]',
            '[ORDERED]',
            '[TOTAL]',
        ];
        $replace = [
            (string)$remaining,
            (string)$ordered,
            (string)$limit,
            (string)$remaining,
            (string)$ordered,
            (string)$limit,
            (string)$remaining,
            (string)$ordered,
            (string)$limit,
        ];
        return str_replace($search, $replace, $msg);
    };

    if (!empty($conf['free_goods_limit_msg'])) {
        return $render($conf['free_goods_limit_msg']);
    }

    // 动态提示（在提供$goodsId时尽量告知份数限制）
    if ($goodsId !== null) {
        $limit = getFreeGoodsLimit($goodsId);
        if ($limit > 0) {
            $base = '您的设备该免费商品总量[总数量]份，已下单[已下单数量]份，剩余[剩余数量]份；如已为0则已达上限！';
            return $render($base);
        }
    }

    return '您的设备已经领取过该免费商品，每个设备只能领取一次哦！';
}

/**
 * 检查并处理免费商品领取
 * @param int $goodsId 商品ID
 * @param int $orderNum 本次订单份数（可选，用于检查是否超限）
 * @return array ['status' => bool, 'msg' => string, 'is_free' => bool] status: true=可以领取, false=不能领取
 */

function checkFreeGoodsClaim($goodsId, $orderNum = 0)
{
    // 检查是否为免费商品
    if (!isFreeGoods($goodsId)) {
        return ['status' => true, 'msg' => '非免费商品', 'is_free' => false];
    }

    // 获取份数限制（兼容旧版：默认1份）
    $limit = getFreeGoodsLimit($goodsId);
    if ($limit <= 0) $limit = 1;

    // 统计当前设备已领取份数
    $claimed = getFreeGoodsClaimCount($goodsId);

    // 如果提供了本次订单份数，需要检查 已领取份数 + 本次份数 是否超过限制
    $orderNum = (int)$orderNum;
    if ($orderNum > 0) {
        if (($claimed + $orderNum) > $limit) {
            $remaining = max(0, $limit - $claimed);
            $msg = "免费商品份数不足！限制{$limit}份，已领取{$claimed}份，剩余{$remaining}份，本次需要{$orderNum}份！";
            return ['status' => false, 'msg' => $msg, 'is_free' => true];
        }
    } else {
        // 未提供份数时，按原逻辑检查
        if ($claimed >= $limit) {
            return ['status' => false, 'msg' => getFreeGoodsLimitMsg($goodsId), 'is_free' => true];
        }
    }

    return ['status' => true, 'msg' => '可以领取', 'is_free' => true];
}

/**
 * 获取可用的提现方式
 * @return array 返回可用的提现方式，格式：['alipay' => 1, 'wxpay' => 1] 或空数组
 */

function getAvailableWithdrawTypes()
{
    global $conf;
    if (empty($conf)) {
        $conf = &$GLOBALS['conf'];
    }

    $withdrawTypes = [];

    // 从全局配置中获取提现方式设置
    if (!empty($conf['withdraw_type'])) {
        $globalWithdrawType = $conf['withdraw_type'];
        if (is_string($globalWithdrawType)) {
            $globalWithdrawType = json_decode($globalWithdrawType, true);
        }
        if (is_array($globalWithdrawType)) {
            $withdrawTypes = $globalWithdrawType;
        }
    }

    // 如果还是没有，使用默认值
    if (empty($withdrawTypes)) {
        $withdrawTypes = ['alipay' => 1, 'wxpay' => 1, 'qqpay' => 1];
    }

    // 过滤出值为1的可用方式
    $availableTypes = [];
    foreach ($withdrawTypes as $type => $status) {
        if ($status == 1) {
            $availableTypes[$type] = 1;
        }
    }

    return $availableTypes;
}

/**
 * 将提现类型转换为标准格式（数字类型）
 * @param mixed $type 提现类型：可以是数字(1,2,3)或字符串('alipay','wxpay','qqpay')
 * @return int|null 返回标准数字类型：1=支付宝，2=微信，3=QQ支付，失败返回null
 */

function normalizeWithdrawType($type)
{
    // 如果是数字类型，直接返回
    if (is_numeric($type)) {
        $typeNum = intval($type);
        if (in_array($typeNum, [1, 2, 3])) {
            return $typeNum;
        }
    }

    // 如果是字符串类型，转换为数字
    if (is_string($type)) {
        $stringMap = [
            'alipay' => 1,
            'wxpay' => 2,
            'qqpay' => 3
        ];
        $typeLower = strtolower(trim($type));
        if (isset($stringMap[$typeLower])) {
            return $stringMap[$typeLower];
        }
    }

    return null;
}

/**
 * 获取提现类型的中文名称
 * @param mixed $type 提现类型：可以是数字(1,2,3)或字符串('alipay','wxpay','qqpay')
 * @return string 提现类型的中文名称
 */

function getWithdrawTypeName($type)
{
    $normalizedType = normalizeWithdrawType($type);
    if ($normalizedType === null) {
        return '未知';
    }

    $typeNames = [
        1 => '支付宝',
        2 => '微信',
        3 => 'QQ支付'
    ];

    return isset($typeNames[$normalizedType]) ? $typeNames[$normalizedType] : '未知';
}

/**
 * 检查提现方式是否可用
 * @param mixed $type 提现类型：可以是数字(1,2,3)或字符串('alipay','wxpay','qqpay')
 * @return bool 是否可用
 */

function isWithdrawTypeAvailable($type)
{
    $availableTypes = getAvailableWithdrawTypes();

    // 标准化类型
    $normalizedType = normalizeWithdrawType($type);
    if ($normalizedType === null) {
        return false;
    }

    // 类型映射：1=支付宝(alipay)，2=微信(wxpay)，3=QQ支付(qqpay)
    $typeMap = [
        1 => 'alipay',
        2 => 'wxpay',
        3 => 'qqpay'
    ];

    $typeKey = $typeMap[$normalizedType];
    return isset($availableTypes[$typeKey]) && $availableTypes[$typeKey] == 1;
}

/**
 * 获取分站隐藏的分类ID列表
 * @return array 隐藏的分类ID数组
 */

function getHiddenClassIds()
{
    $judge = login_data::judge();
    if (!$judge) {
        return [];
    }

    $subData = (isset($judge['sub_data']) ? $judge['sub_data'] : []);
    if (!is_array($subData)) {
        return [];
    }

    $hiddenClassIds = (isset($subData['hidden_class_ids']) ? $subData['hidden_class_ids'] : []);
    if (!is_array($hiddenClassIds)) {
        return [];
    }

    // 确保所有ID都是整数
    $hiddenClassIds = array_map('intval', $hiddenClassIds);
    $hiddenClassIds = array_filter($hiddenClassIds, function ($id) {
        return $id > 0;
    });

    return array_values($hiddenClassIds);
}

