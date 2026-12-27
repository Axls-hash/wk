<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
use Medoo\DB\SQL;

const KEYS_DATA = [
    'is_visit|0',
    'gids|',
    'redis_code|0',
    'redis_port|',
    'redis_pass|',
    'redis_host|',
    'redis_db|0',
    'tx_type|1',
    'blacklist_ip|',
    'withdraw_type|{"wxpay":1,"qqpay":1,"alipay":1}', //提现可用方式
    'user_code|1',
    'free_goods_switch|0',
    'free_goods_ids|',
    'free_goods_limit_msg|',
    'invite_commission_filter_goods|',
    'debug_error_reporting|0',
    'SERVER_ADDR|',
    'is_track|1',
    'unique_login|0',
    'dl_proxy|',
    'login_ip|',
    'transfer_fee|0',
    'current_node_id|2',
    'title|精简网课系统',
    'content|这里是首页公告，请登录后台修改！<a href="/admin">点我登录后台</a>',
    'orderAlert|这里是查单公告，请登录后台修改！<a href="/admin">点我登录后台</a>',
    'name|默认店铺名称',
    'userLoginAlert|这里是用户登录公告',
    'userAlert|这里是用户后台公告',
    'sort|DESC',
    'priceType|1',
    'mark_up|',
    'weihu|0',
    'publicKey|',
    'weihu_msg|',
    'visit|1',
    'addNum|1',
    'apiurl|https://baidu.com/',
    'partner|10086',
    'key|123456',
    'order_time|10',
    'examine|0',
    'class|学习通',
    'qqpay|1',
    'wxpay|1',
    'alipay|1',
    'addSuccessCode|1',
    'opacity|0.85',
    'pcurl|https://lh.ithxs.com/apis.php?act=def',
    'peurl|https://lh.ithxs.com/apis.php?act=def',
    'debug|0',
    'metodo_pagamento|0',
    'keys|123456',
    'classCode|0',
    'wk_add|add',
    'wk_chadan|chadan',
    'wk_budan|budan',
    'wk_get|get',
    'wk_getclass|getclass',
    'wxqq|1',
    'session|6',
    'successUrl|/?mod=order',
    'mail_code|0',
    'limitation|10',
    'home_pwd|',
    'del_order|0',
    'payCode|0',
    'home_url|',
    'payType|peak',
    'pay_crypto_key|',
    'token|',
    'filter_id|',
    'topDocs|',
    'script|',
    'mail_pass|',
    'mail_qq|',
    'mail_user|',
    'platform_public_key|',
    'merchant_private_key|',
    'activeName|1',
    'chanify_code|0',
    'chanify_token|',
    'openPay|1',
    'cookie|',
    'wx_push|',
    'wx_push_url|',
    'view|default',
    'pc_view|default',
    'us_view|default',
    'us_pc_view|default',
    'str_date|',
    'email_format|[content]',
    'money|0',
    'type_money|0',
    'is_reg|0',
    'register|1',
    'userInviteAlert|',
    'is_login|0',
    'qd_code|1',
    'qd_val|1-10',
    'getwk_code|0',
    'is_sub|0',
    'sub_price_code|1',
    'sub_price|5',
    'sub_grade|2',
    'sub_domain|',
    'sub_domain_prefix|',
    'zhuzhan|',
    'sub_user_percent|0',
    'tx_fee|5',
    'tx_money|10',
    'ip_xz|-1',
    'fz_view|default',
    'fz_pc_view|default',
    'fz_us_view|default',
    'fz_us_pc_view|default',
    'admin_token|',
    'cron_token|', // 计划任务独立密钥；为空时兼容登录密钥
    'cors_origins|', // 额外允许的 CORS Origin，逗号分隔
    'admin_jwt_secret|', // 后台 JWT 独立密钥；为空时由登录密钥派生
    'admin_session_epoch|1', // 后台会话版本；递增后历史 JWT 立即失效
    'trusted_proxies|127.0.0.1,::1', // 可信反向代理 IP/CIDR，逗号或换行分隔
    'online_user|1',
    'add_order_pay|1',
    'add_time|', //建站时间
    'campo_escondido|课程ID,课程内容',
    'xcsc|60',
    'dl_url|',
    'dl_key|',
    'dl_code|0',
    'dl_ba|0',
    'dl_money|0',
    'dl_cname|',
    'pay_card_url|',
    'recharge_type|',
    'min_recharge|1',
    'max_recharge|999',
    'full_charge_activity_switch|0',
    'full_charge_activity_rules|',
    'jk_order_time|3',
    'login_fail_time_window|10',
    'login_fail_max_count|3',
    'login_fail_block_time|60',
    'admin_captcha_mode|image',
    'geetest_id|',
    'geetest_key|',
    'real_ip_header|REMOTE_ADDR',
    'invite_commission_switch|0',
    'invite_commission_mode|1',
    //默认注册等级
    'default_grade|1',
    'sub_custom_grade_level|1',
    //等级折扣生效模式
    'grade_discount_mode|1',
    //管理员邀请码
    'invitationCode|',
    'jitong_enable|0',
    'jitong_stats_base|',
    'jitong_collect_base|',
    'jitong_tracking_id|',
    'jitong_api_key|',
    'jitong_visitor|',
    'jitong_rum|0.1',
    'jitong_widget|none',
    'jitong_track_purchase|1',
    'jitong_webhook_secret|',
    'jitong_last_digest|',
    'ai_api_url|',
    'ai_api_key|',
    'ai_api_model|gpt-4o-mini',
    'ai_api_provider|openai',
    'ai_api_vision|0',
    'ai_api_ctx_rounds|20',
    'ai_api_max_tokens|4096',
    'ai_api_thinking|0',
    'ai_api_models|'
];

function WeixQqV()
{
    global $conf;
    if ($conf['wxqq'] == 1 && WeixQq()) {
        include_once $_SERVER['DOCUMENT_ROOT'] . '/admin/intercept.php';
        die;
    }
}

function syncConfigKeys($force = false)
{
    global $DB, $conf;

    try {
        // 获取当前config表中的所有配置项
        $existing_configs = [];
        if ($DB) {
            $configs = $DB->select('config', ['K', 'V']);
            if ($configs) {
                foreach ($configs as $config) {
                    $existing_configs[$config['K']] = $config['V'];
                }
            }
        }

        // 统计变量
        $added_count = 0;
        $updated_count = 0;
        $error_count = 0;
        $errors = [];

        // 遍历KEYS_DATA检查每个配置项
        foreach (KEYS_DATA as $config_item) {
            $parts = explode("|", $config_item, 2);
            $key = $parts[0];
            $default_value = (isset($parts[1]) ? $parts[1] : '');

            // 检查配置项是否存在
            if (!isset($existing_configs[$key])) {
                // 配置项不存在，需要新增
                try {
                    if (
                        $DB && $DB->insert('config', [
                            'K' => $key,
                            'V' => (string) $default_value
                        ])
                    ) {
                        $added_count++;
                        $existing_configs[$key] = $default_value; // 更新本地缓存
                        $conf[$key] = (string) $default_value; // 同步当前请求内存配置
                    } else {
                        $error_count++;
                        $errors[] = "新增配置项失败: {$key}";
                    }
                } catch (Exception $e) {
                    $error_count++;
                    $errors[] = "新增配置项异常: {$key} - " . $e->getMessage();
                }
            } elseif ($force && $existing_configs[$key] !== (string) $default_value) {
                // 强制模式且值不同，更新配置项
                try {
                    if (
                        $DB && $DB->update('config', [
                            'V' => (string) $default_value
                        ], [
                            'K' => $key
                        ])
                    ) {

                        $updated_count++;
                        $existing_configs[$key] = $default_value; // 更新本地缓存
                    } else {
                        $error_count++;
                        $errors[] = "更新配置项失败: {$key}";
                    }
                } catch (Exception $e) {
                    $error_count++;
                    $errors[] = "更新配置项异常: {$key} - " . $e->getMessage();
                }
            }
        }

        // 清除Redis缓存（如果启用）
        if ($conf && isset($conf['redis_code']) && $conf['redis_code'] == 1) {
            try {
                $redis = Redis();
                if ($redis && is_object($redis)) {
                    global $dbconfig;
                    if (isset($dbconfig['zhuzhan'])) {
                        $redis_key = md5($dbconfig['zhuzhan']);
                        $redis->del($redis_key);
                    }
                }
            } catch (Exception $e) {
                // Redis操作失败不影响主流程
                if (function_exists('error_log')) {
                    error_log("syncConfigKeys Redis操作失败: " . $e->getMessage());
                }
            }
        }

        // 返回操作结果
        $result = [
            'success' => true,
            'added' => $added_count,
            'updated' => $updated_count,
            'errors' => $error_count,
            'error_details' => $errors,
            'total_checked' => count(KEYS_DATA)
        ];

        // 记录日志
        if (function_exists('error_log')) {
            error_log("syncConfigKeys 执行完成: 新增 {$added_count} 项，更新 {$updated_count} 项，错误 {$error_count} 项");
        }

        return $result;
    } catch (Exception $e) {
        // 记录错误日志
        if (function_exists('error_log')) {
            error_log("syncConfigKeys 执行异常: " . $e->getMessage());
        }

        return [
            'success' => false,
            'error' => $e->getMessage(),
            'added' => 0,
            'updated' => 0,
            'errors' => 1
        ];
    }
}

function getConfig2($type = 1)
{
    global $DB, $conf, $judge;
    syncConfigKeys();

    // 性能优化：使用静态变量缓存检查结果，避免重复检查
    static $config_checked = false;
    static $cached_config = null;

    // 如果已经检查过且配置完整，直接返回缓存结果
    if ($config_checked && $cached_config !== null && $type === 1) {
        return $cached_config;
    }

    try {
        // 1. 域名访问权限验证
        _validateDomainAccess($conf, $judge);

        // 2. 系统安装状态检查
        _checkInstallationStatus();

        // 3. 配置完整性检查与修复
        $final_config = _validateConfigIntegrity($conf, $type);

        // 安全检查：确保配置不为空
        if (empty($final_config) || !is_array($final_config)) {
            if (function_exists('error_log')) {
                error_log("警告: _validateConfigIntegrity 返回了无效配置，使用原始配置作为备用");
            }
            $final_config = $conf; // 使用原始配置作为备用
        }
        // 将补齐后的配置同步到全局，确保当前请求内新增配置项立即可用
        $GLOBALS['conf'] = $final_config;

        // 缓存检查结果（仅缓存普通检查的结果）
        if ($type === 1) {
            $config_checked = true;
            $cached_config = $final_config;
        }

        return $final_config;
    } catch (\Throwable $e) {
        // 错误日志记录
        if (function_exists('error_log')) {
            error_log("getConfig2 执行异常: " . $e->getMessage() . " 在文件 " . $e->getFile() . " 第 " . $e->getLine() . " 行");
        }

        // 异常情况下返回原配置
        return $conf;
    }
}

/**
 * 验证域名访问权限
 * @param array $conf 配置数组
 * @param mixed $judge 判断标识
 */
/**
 * 验证域名访问权限
 * @param array $conf 配置数组
 * @param mixed $judge 判断标识
 */

function _validateDomainAccess($conf, $judge)
{
    // 如果是分站用户或管理后台，跳过域名验证
    if ($judge !== false || GetCurUrl() === 'admin') {
        return;
    }

    global $DB;
    $current_domain = href(1);
    $main_domain = (isset($conf['zhuzhan']) ? $conf['zhuzhan'] : '');

    // 检查当前域名是否是用户自定义的主域名
    $is_user_primary_domain = false;
    if ($DB) {
        $primary_domain = $DB->get('primary_domain', '*', ['domain' => $current_domain]);
        if ($primary_domain) {
            $is_user_primary_domain = true;
        }
    }

    // 如果当前域名是系统主站域名或用户自定义的主域名，则允许访问
    if ($main_domain === $current_domain || $is_user_primary_domain) {
        return;
    }

    // 未开通分站的域名访问检查
    if (empty($conf['visit'])) {
        show_msg(
            "温馨提示",
            "您访问的网站域名 [ {$current_domain} ] 未开通分站，如果您访问的是主站请在后台网站设置中把主站域名填写一下哦！",
            2
        );
    }

    // 启用域名重定向检查
    if (!empty($conf['visit']) && !empty($main_domain)) {
        header("Location: http://{$main_domain}");
        exit;
    }
}

/**
 * 检查系统安装状态
 */

function _checkInstallationStatus()
{
    static $install_checked = false;

    // 避免重复检查
    if ($install_checked) {
        return;
    }

    $lockFile = (defined('APP_ROOT') ? APP_ROOT : $_SERVER['DOCUMENT_ROOT']) . '/install/install.lock';
    $lock_exists = is_file($lockFile);
    $lock_content = $lock_exists ? (string) @file_get_contents($lockFile) : '';

    if (!$lock_exists || $lock_content !== '安装锁') {
        if (!headers_sent()) {
            header('Location: /install/');
        }
        exit;
    }

    csh2();

    $install_checked = true;
}

/**
 * 验证配置完整性，检查是否有缺失的配置项
 * @param array $conf 当前配置数组
 * @param int $type 检查类型
 * @return array 完整的配置数组
 */

function _validateConfigIntegrity($conf, $type = 1)
{
    // 获取当前配置的键数量和预定义配置键数量
    $current_config_count = count(array_keys($conf));
    $required_config_count = count(KEYS_DATA);

    // 如果配置完整，直接返回原配置
    if ($current_config_count >= $required_config_count) {
        return $conf;
    }

    // 性能优化：计算缺失的配置项
    $missing_configs = _getMissingConfigs($conf);

    if (empty($missing_configs)) {
        return $conf;
    }

    // 记录缺失的配置项（调试用）
    if (function_exists('error_log') && !empty($missing_configs)) {
        error_log("检测到缺失的配置项: " . implode(', ', array_keys($missing_configs)));
    }

    // 修复配置并返回完整配置
    $updated_conf = _fixMissingConfigs($conf, $missing_configs, $type);
    return $updated_conf;
}

/**
 * 获取缺失的配置项
 * @param array $conf 当前配置数组
 * @return array 缺失的配置项数组 [key => default_value]
 */

function _getMissingConfigs($conf)
{
    $missing = [];

    foreach (KEYS_DATA as $config_item) {
        $parts = explode("|", $config_item, 2);
        $key = $parts[0];
        $default_value = (isset($parts[1]) ? $parts[1] : '');

        if (!isset($conf[$key])) {
            $missing[$key] = $default_value;
        }
    }

    return $missing;
}

/**
 * 修复缺失的配置项
 * @param array $conf 当前配置数组
 * @param array $missing_configs 缺失的配置项
 * @param int $type 修复类型
 * @return array 完整的配置数组
 */

function _fixMissingConfigs($conf, $missing_configs, $type = 1)
{
    global $DB;

    // 如果没有缺失的配置，直接返回原配置
    if (empty($missing_configs)) {
        return $conf;
    }

    // 尝试修复配置
    try {
        $success_count = 0;
        $error_count = 0;

        // 获取数据库连接
        if (!$DB) {
            $DB = SQL::DB();
        }

        // 插入缺失的配置项到数据库
        foreach ($missing_configs as $key => $default_value) {
            try {
                if ($DB && $DB->insert('config', ['K' => $key, 'V' => (string) $default_value])) {
                    $success_count++;
                    // 同时更新内存中的配置
                    $conf[$key] = $default_value;
                } else {
                    $error_count++;
                    // 即使数据库插入失败，也在内存中设置默认值
                    $conf[$key] = $default_value;
                }
            } catch (Exception $e) {
                $error_count++;
                // 记录错误但不中断流程
                if (function_exists('error_log')) {
                    error_log("_fixMissingConfigs 插入配置失败: K={$key}, V={$default_value}, Error: " . $e->getMessage());
                }
                // 在内存中设置默认值
                $conf[$key] = $default_value;
            }
        }

        // 清除 Redis 缓存（如果启用）
        _clearConfigCache();

        // 记录修复结果
        if (function_exists('error_log')) {
            error_log("配置修复完成: 成功 {$success_count} 条，失败 {$error_count} 条");
        }

        return $conf;
    } catch (Exception $e) {
        // 修复过程出错，记录日志并返回带默认值的配置
        if (function_exists('error_log')) {
            error_log("_fixMissingConfigs 执行异常: " . $e->getMessage());
        }

        // 至少在内存中补充默认值
        foreach ($missing_configs as $key => $default_value) {
            $conf[$key] = $default_value;
        }

        return $conf;
    }
}

/**
 * 清除配置缓存
 */

function _clearConfigCache()
{
    global $conf, $dbconfig;

    // 清除 Redis 缓存
    if (!empty($conf['redis_code']) && $conf['redis_code'] == 1) {
        try {
            if (function_exists('Redis')) {
                $redis = Redis();
                if ($redis && is_object($redis) && isset($dbconfig['zhuzhan'])) {
                    $redis_key = md5($dbconfig['zhuzhan']);
                    $cof = $redis->get($redis_key);
                    if ($cof) {
                        $redis->del($redis_key);
                    }
                }
            }
        } catch (Exception $e) {
            // Redis 操作失败不影响主流程
            if (function_exists('error_log')) {
                error_log("_clearConfigCache Redis 操作失败: " . $e->getMessage());
            }
        }
    }
}

//封装一个方法用来校准KEYS_DATA变量中的键是否存在于sky_config表中，不存在的话就新增记录

function checkAndAddKeysDataFields($type = 1)
{
    global $DB;

    $result = [
        'success' => true,
        'code' => 1,
        'message' => 'KEYS_DATA配置键校准完成！',
        'data' => [],
        'statistics' => [
            'total_changes' => 0,
            'missing_keys' => 0,
            'existing_keys' => 0,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ];

    try {
        // 检查sky_config表是否存在
        $tableExists = false;
        try {
            $checkTableSql = "SELECT 1 FROM `sky_config` LIMIT 1";
            $DB->query($checkTableSql);
            $tableExists = true;
        } catch (\Throwable $e) {
            $tableExists = false;
        }

        if (!$tableExists) {
            $result['success'] = false;
            $result['message'] = 'sky_config表不存在，无法进行配置键校准';
            $result['data'][] = '请先创建sky_config表';
            return $result;
        }

        // 获取sky_config表中现有的所有键
        $existingKeysSql = "SELECT K FROM `sky_config`";
        $existingKeysResult = $DB->query($existingKeysSql);
        $existingKeys = [];

        if ($existingKeysResult) {
            while ($row = $existingKeysResult->fetch(PDO::FETCH_ASSOC)) {
                $existingKeys[] = $row['K'];
            }
        }

        // 解析KEYS_DATA常量中的所有键和默认值
        $keysDataItems = [];
        foreach (KEYS_DATA as $keyData) {
            $parts = explode('|', $keyData, 2); // 限制分割为2部分，防止值中包含|符号
            if (count($parts) >= 1) {
                $keyName = trim($parts[0]);
                $defaultValue = isset($parts[1]) ? $parts[1] : ''; // 如果没有默认值就为空

                if (!empty($keyName)) {
                    $keysDataItems[$keyName] = $defaultValue;
                }
            }
        }

        $result['data'][] = "KEYS_DATA中共定义了 " . count($keysDataItems) . " 个配置键";
        $result['data'][] = "sky_config表中现有 " . count($existingKeys) . " 个配置键";
        $result['data'][] = "开始校准配置键...";

        // 检查并添加缺失的配置键
        foreach ($keysDataItems as $keyName => $defaultValue) {
            if (!in_array($keyName, $existingKeys)) {
                // 配置键不存在，插入新记录
                $insertSql = "INSERT INTO `sky_config` (K, V, C) VALUES (?, ?, ?)";

                try {
                    $stmt = $DB->prepare($insertSql);
                    $stmt->execute([$keyName, $defaultValue, '']);

                    $displayValue = empty($defaultValue) ? '(空值)' : $defaultValue;
                    $result['data'][] = "✓ 成功添加配置键: {$keyName} = {$displayValue}";
                    $result['statistics']['total_changes']++;
                    $result['statistics']['missing_keys']++;
                } catch (\Throwable $e) {
                    $result['data'][] = "✗ 添加配置键 {$keyName} 失败: " . $e->getMessage();
                    error_log("添加配置键失败: {$insertSql} - " . $e->getMessage());
                }
            } else {
                $result['statistics']['existing_keys']++;
                // 可选：显示已存在的配置键（注释掉以减少输出）
                // $result['data'][] = "- 配置键 {$keyName} 已存在";
            }
        }

        // 更新统计信息和消息
        $result['data'][] = "校准完成统计:";
        $result['data'][] = "- 新增配置键: {$result['statistics']['missing_keys']} 个";
        $result['data'][] = "- 已存在配置键: {$result['statistics']['existing_keys']} 个";
        $result['data'][] = "- 总变更数: {$result['statistics']['total_changes']} 个";

        if ($result['statistics']['total_changes'] > 0) {
            $result['message'] = "KEYS_DATA配置键校准完成！共添加了 {$result['statistics']['total_changes']} 个配置键";
        } else {
            $result['message'] = "KEYS_DATA配置键校准完成！所有配置键都已存在，无需添加";
        }
    } catch (\Exception $e) {
        error_log("校准KEYS_DATA配置键失败: " . $e->getMessage());

        $result = [
            'success' => false,
            'code' => -1,
            'message' => '校准KEYS_DATA配置键失败: ' . $e->getMessage(),
            'data' => $result['data'],
            'error' => $e->getMessage(),
            'statistics' => $result['statistics']
        ];
    }

    // 根据类型决定返回方式
    if ($type == 1) {
        // API调用，返回数组
        return $result;
    } else if ($type == 2) {
        // 页面调用，显示消息
        if ($result['success']) {
            $msg = implode("<br>", $result['data']);
            show_msg('KEYS_DATA配置键校准成功', $msg, 1, '/');
        } else {
            show_msg('KEYS_DATA配置键校准失败', $result['message'], 1, '/');
        }
        return $result;
    } else {
        // 默认返回数组
        return $result;
    }
}

function setConfig($type = 2, $Con = [])
{
    global $conf, $dbconfig;
    $DB = SQL::DB();
    if (GetCurUrl() == 'home' || GetCurUrl() == 'install' || $type == 3) {
        global $DB;

        // 如果传入的配置数量等于默认配置数量，说明没有缺失的配置项
        if (count(array_keys($Con)) == count(KEYS_DATA)) {
            if ($type == 1) {
                dies(1, '未发现其他问题');
            } else if ($type == 2) {
                show_msg('温馨提示', '未发现其他问题', 1, '/');
            }
            // 对于 type == 3（安装过程），即使没有缺失配置也要继续执行
        }

        // 找出缺失的配置项
        $list = array();
        foreach (KEYS_DATA as $k) {
            $val = explode("|", $k);
            if (!isset($Con[$val[0]])) {
                $list[$val[0]] = $val[1];
            }
        }

        $success = 0;
        $error = 0;

        // 插入缺失的配置项
        foreach (array_keys($list) as $k) {
            try {
                if ($DB->insert('config', ['K' => $k, 'V' => (string) $list[$k]])) {
                    $success++;
                } else {
                    $error++;
                }
            } catch (Exception $e) {
                $error++;
                // 记录错误日志（如果有日志函数的话）
                if (function_exists('error_log')) {
                    error_log("setConfig 插入配置失败: K={$k}, V={$list[$k]}, Error: " . $e->getMessage());
                }
            }
        }

        // 清除 Redis 缓存
        if ($conf && $conf['redis_code'] == 1) {
            try {
                /** @var mixed $redis */
                $redis = Redis();
                if ($redis && is_object($redis) && isset($dbconfig['zhuzhan'])) {
                    $redis_key = md5($dbconfig['zhuzhan']);
                    $cof = $redis->get($redis_key);
                    if ($cof) {
                        $redis->del($redis_key);
                    }
                }
            } catch (Exception $e) {
                // Redis 操作失败不影响主流程
                if (function_exists('error_log')) {
                    error_log("setConfig Redis 操作失败: " . $e->getMessage());
                }
            }
        }

        // 根据类型返回不同的响应
        if ($type == 2) {
            show_msg('温馨提示', '检测到全局参数变动，成功校准[' . $success . ']条数据，失败：[ ' . $error . ' ]！', 1, '/');
        } else if ($type == 1) {
            dies(1, '检测到全局参数变动，已校准[' . count($list) . ']条数据！');
        } else if ($type == 3) {
            // 安装过程，记录日志但不中断
            if (function_exists('error_log')) {
                error_log("setConfig(3) 执行完成: 成功 {$success} 条，失败 {$error} 条");
            }
        }
    }
}

function getConfig()
{
    return GlobalHelper::loadConfig();
}

function setConf($key, $value)
{
    global $conf, $DB, $dbconfig;
    $conf[$key] = $value;
    $DB->update('config', ['V' => $value], ['K' => $key]);
    if ((int) $dbconfig['redis_code'] == 1) {
        $redis = Redis();
        if ($redis) {
            $redis->set(md5($dbconfig['zhuzhan']), xuliehua($conf));
        }
    }
    return $conf;
}
