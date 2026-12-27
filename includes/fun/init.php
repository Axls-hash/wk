<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
use Medoo\DB\SQL;

/**
 * 系统默认等级（安装写入 / 恢复默认共用）
 */
function getDefaultGradeList()
{
    $now = date('Y-m-d H:i:s');
    return [
        ['name' => '普通用户', 'type' => '1', 'value' => '0', 'price' => '0', 'addtime' => $now],
        ['name' => '银牌代理', 'type' => '1', 'value' => '10', 'price' => '30', 'addtime' => $now],
        ['name' => '金牌代理', 'type' => '1', 'value' => '20', 'price' => '88', 'addtime' => $now],
    ];
}

/**
 * 写入默认等级。$replace=false 仅在表为空时插入；$replace=true 清空后重建。
 */

function seedDefaultGrades($replace = false)
{
    global $DB, $dbconfig;
    static $seededEmpty = false;

    if (!$replace && $seededEmpty) {
        return 0;
    }

    try {
        if (!$replace) {
            $count = (int) $DB->count('grade', '*');
            if ($count > 0) {
                $seededEmpty = true;
                return 0;
            }
        } else {
            $DB->query('DELETE FROM `sky_grade`');
            $isSqlite = isset($dbconfig['db_type']) && intval($dbconfig['db_type']) == 2;
            if ($isSqlite) {
                $DB->query("DELETE FROM sqlite_sequence WHERE name = 'sky_grade'");
            } else {
                $DB->query('ALTER TABLE `sky_grade` AUTO_INCREMENT = 1');
            }
        }

        $n = 0;
        foreach (getDefaultGradeList() as $row) {
            $DB->insert('grade', $row);
            $n++;
        }
        if (!$replace) {
            $seededEmpty = true;
        }
        return $n;
    } catch (\Throwable $e) {
        return 0;
    }
}

function csh2($type = 1)
{
    global $DB;

    $result = [
        'success' => false,
        'message' => '',
        'tables_created' => [],
        'tables_failed' => [],
        'total_tables' => 0,
        'execution_time' => 0,
        'timestamp' => date('Y-m-d H:i:s')
    ];

    $start_time = microtime(true);

    // 定义所有要创建的表及其描述
    $tables = [
        'sky_free_goods_claim' => [
            'description' => '免费商品领取记录表',
            'sql' => "create table sky_free_goods_claim
            (
                id int auto_increment primary key,
                device_id varchar(255) not null,
                goods_id int not null,
                goods_name varchar(255) null,
                order_id int default 0 null,
                order_no varchar(100) null,
                user_id int default 0 null,
                username varchar(100) null,
                ip varchar(50) null,
                user_agent text null,
                claim_num int default 1 null,
                claim_time datetime not null
            ) charset = utf8mb4;"
        ],
        'sky_pay_money' => [
            'description' => '支付订单表',
            'sql' => "create table sky_pay_money
(
    id           int auto_increment
        primary key,
    out_trade_no varchar(255)  null,
    code         int default 0 null comment '0=未支付/待支付，1=已支付',
    money        varchar(255)  null comment '支付金额',
    uid          int           null comment '付款用户',
    type         varchar(255)  null comment '支付方式',
    addtime      varchar(255)  null comment '创建时间',
    pid          int           null comment '支付方式ID'
)
    charset = utf8mb4;"
        ],
        'sky_payment_interface' => [
            'description' => '支付接口配置表',
            'sql' => "create table sky_payment_interface
(
    id      int auto_increment
        primary key,
    payType varchar(255)  null comment '支付方式',
    code    int default 0 null COMMENT '启用状态。0=关闭，1=启动',
    partner varchar(255)  null comment '商户号',
    `keys`  text          null comment '商户密钥',
    apiurl  varchar(255)  null comment '支付接口地址',
    qqpay   int default 0 null comment 'QQ钱包。0=关闭，1=启动',
    wxpay   int default 0 null comment '微信支付。0=关闭，1=启动',
    alipay  int default 0 null comment '支付宝。0=关闭，1=启动',
    uid     int default 0 null comment '用户ID,0=管理员，其他指定用户',
    addtime varchar(255)  null comment '添加时间',
    ext1    text          null comment '扩展字段1',
    ext2    text          null comment '异步优先参数 qrcode/payurl',
    ext3    text          null comment '扩展字段3',
    ext4    text          null comment '扩展字段4',
    pay_mode varchar(16)  null comment '支付模式 sync/async'
)
    charset = utf8mb4;"
        ],
        'sky_payment_api_call_log' => [
            'description' => '支付统一下单调用日志',
            'sql' => "create table sky_payment_api_call_log
(
    id int auto_increment primary key,
    version varchar(8) null,
    pay_id int default 0 null,
    pay_type varchar(64) null,
    out_trade_no varchar(64) null,
    api_url varchar(512) null,
    request_body text null,
    response_body text null,
    ok tinyint default 0 null,
    error_msg varchar(500) null,
    elapsed_ms int default 0 null,
    client_ip varchar(64) null,
    created_at varchar(32) null,
    index idx_pay_id (pay_id),
    index idx_out_trade_no (out_trade_no)
) charset = utf8mb4;"
        ],
        'sky_payment_callback_log' => [
            'description' => '支付回调日志',
            'sql' => "create table sky_payment_callback_log
(
    id int auto_increment primary key,
    callback_type varchar(16) null,
    pay_id int default 0 null,
    pay_type varchar(64) null,
    pay_name varchar(64) null,
    out_trade_no varchar(64) null,
    request_body text null,
    verify_ok tinyint default 0 null,
    error_msg varchar(500) null,
    client_ip varchar(64) null,
    created_at varchar(32) null,
    index idx_pay_id (pay_id),
    index idx_out_trade_no (out_trade_no)
) charset = utf8mb4;"
        ],
        'sky_class' => [
            'description' => '商品分类表',
            'sql' => "CREATE TABLE sky_class (
    cid     INT AUTO_INCREMENT PRIMARY KEY,
    name    VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
    sort    INT DEFAULT 0 NULL,
    addtime VARCHAR(255) NULL,
    code    INT DEFAULT 1 NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_config' => [
            'description' => '系统配置表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_config` (
    `K` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL PRIMARY KEY,
    `V` MEDIUMTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
    `C` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_fz_price_adjust' => [
            'description' => '分站商品调价表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_fz_price_adjust` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `goods_id` INT NOT NULL,
    `adjust_value` DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `adjust_type` TINYINT(1) NOT NULL DEFAULT '1',
    `operation_type` TINYINT(1) NOT NULL DEFAULT '1',
    `create_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
        ],
        'sky_goods' => [
            'description' => '商品信息表',
            'sql' => "CREATE TABLE sky_goods (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    aid         INT,
    name        VARCHAR(255),
    kid         INT,
    deliver     INT,
    price       VARCHAR(255),
    docs        TEXT,
    discounts   VARCHAR(500),
    jj          INT DEFAULT 0,
    sort        INT DEFAULT 0,
    cid         INT,
    code        INT DEFAULT 1,
    sd          INT DEFAULT 0,
    state       INT DEFAULT 0,
    state_price VARCHAR(255),
    price_list  TEXT,
    image       VARCHAR(255),
    input       TEXT,
    extend      TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;"
        ],
        'sky_grade' => [
            'description' => '用户等级表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_grade` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `value` VARCHAR(255) NULL,
    `addtime` VARCHAR(255) NULL,
    `type` VARCHAR(255) NULL,
    `price` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_log' => [
            'description' => '系统日志表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `url` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `header` TEXT NULL,
    `post` TEXT NULL,
    `resp` TEXT NULL,
    `addtime` VARCHAR(255) NULL,
    `type` VARCHAR(255) NULL,
    `time` INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_money_token' => [
            'description' => '充值卡密表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_money_token` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `token` VARCHAR(255) NULL,
    `addtime` VARCHAR(255) NULL,
    `code` INT DEFAULT 0,
    `money` VARCHAR(255) NULL,
    `type` INT DEFAULT 1 NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_mail' => [
            'description' => '邮件配置表',
            'sql' => "CREATE TABLE sky_mail (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    token  VARCHAR(255) NULL,
    mail   VARCHAR(255) NULL,
    smtp   VARCHAR(255) NULL,
    `ssl`  VARCHAR(255) NULL,
    port   VARCHAR(255) NULL,
    `from` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;"
        ],
        'sky_order' => [
            'description' => '订单表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_order` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `endtime` VARCHAR(255) NULL,
    `addtime` VARCHAR(255) NULL,
    `uid` INT NULL,
    `mid` INT NULL,
    `out_trade_no` VARCHAR(255) NULL,
    `price` VARCHAR(255) NULL,
    `ip` VARCHAR(255) NULL,
    `pt` INT NULL,
    `msg` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `code` INT DEFAULT 0 NULL,
    `status` INT DEFAULT 0 NULL,
    `data` TEXT NULL,
    `state` INT DEFAULT 0 NULL,
    `gl` INT DEFAULT 0 NULL,
    `sh` INT DEFAULT 0 NULL,
    `num` INT DEFAULT 0 NULL,
    `value` TEXT NULL,
    `sh_code` INT DEFAULT 0 NULL,
    `fz_code` INT DEFAULT 0 NULL,
    `invite_code` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_pay' => [
            'description' => '支付状态表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_pay` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `out_trade_no` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `code` INT DEFAULT 0 NULL,
    `status` INT DEFAULT 0 NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_token_log' => [
            'description' => '卡密使用日志表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_token_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `content` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `addtime` VARCHAR(255) NULL,
    `money` VARCHAR(255) NULL,
    `tid` INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_url' => [
            'description' => 'API接口配置表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_url` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `uid` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `url` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `key` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `user` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `pwd` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `type` INT DEFAULT 1 NULL,
    `code` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `getwk` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `getclass` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `budan` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `chadan` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `add` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `getwk_post` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `getclass_post` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `budan_post` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `chadan_post` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `add_post` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `upass` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `upass_post` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `second` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `second_post` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `pause` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `class_name` VARCHAR(500) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `pause_post` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext1` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext2` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext3` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext4` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext5` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext6` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext7` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_query_log' => [
            'description' => '查询日志表',
            'sql' => "CREATE TABLE sky_query_log (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    `keys`  VARCHAR(255) COMMENT '保留字字段需要反引号',
    value   VARCHAR(255),
    addtime VARCHAR(255) COMMENT '建议改用DATETIME类型',
    uid     INT
) ENGINE=InnoDB 
DEFAULT CHARSET=utf8mb4 
COLLATE=utf8mb4_general_ci COMMENT='查询日志表';"
        ],
        'sky_primary_domain' => [
            'description' => '主域名配置表',
            'sql' => "create table sky_primary_domain
(
    id          int auto_increment
        primary key,
    domain      varchar(255) null comment '域名',
    force_https int          null comment '强制https',
    `key`       text         null comment '证书密钥',
    cert        text         null comment '证书',
    uid         int          null comment '用户id',
    `ssl`       int          null
)
    charset = utf8mb4;"
        ],
        'sky_user' => [
            'description' => '用户表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_user` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `password` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `money` VARCHAR(255) NULL,
    `addtime` VARCHAR(255) NULL,
    `wx` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `code` INT DEFAULT 1 NULL,
    `qq` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `keys` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ip` TEXT NULL,
    `grade` INT DEFAULT 1 NULL,
    `invite_code` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `up` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `prefix` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `domain` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `sub_data` TEXT NULL,
    `primary_domain` TEXT NULL,     
    `collection_diagram` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `avatar` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_user_log' => [
            'description' => '用户操作日志表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_user_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `content` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `uid` INT NULL,
    `value` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `addtime` VARCHAR(255) NULL,
    `ext1` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext2` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext3` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext4` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext5` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext6` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext7` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext8` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `ext9` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_admin_login_log' => [
            'description' => '管理员登录日志表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_admin_login_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ip` VARCHAR(50) NOT NULL,
    `status` TINYINT(1) NOT NULL COMMENT '1=成功 0=失败',
    `reason` VARCHAR(100) NULL COMMENT '失败原因',
    `user_agent` VARCHAR(255) NULL,
    `login_time` DATETIME NOT NULL,
    INDEX `idx_ip` (`ip`),
    INDEX `idx_status` (`status`),
    INDEX `idx_time` (`login_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
        ],
        'sky_tixian' => [
            'description' => '提现申请表',
            'sql' => "CREATE TABLE IF NOT EXISTS `sky_tixian` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `username` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `addtime` VARCHAR(255) NULL,
    `uid` INT NULL,
    `msg` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `type` INT NULL,
    `code` INT DEFAULT 0 NULL,
    `money` VARCHAR(255) NULL,
    `price` VARCHAR(255) NULL,
    `image` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL,
    `endtime` VARCHAR(255) NULL,
    `user` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=DYNAMIC;"
        ],
        'sky_collect' => [
            'description' => '收藏表',
            'sql' => "create table sky_collect
        (
            id      int auto_increment
                primary key,
            uid     varchar(255) null,
            pid     int          null,
            addtime varchar(255) null
        )
            charset = utf8mb4;"
        ],
        'sky_system_notice' => [
            'description' => '系统通知表',
            'sql' => "create table sky_system_notice
        (
            id          int auto_increment primary key,
            title       varchar(255) not null comment '标题',
            content     mediumtext not null comment '内容',
            type        tinyint(1) not null default 4 comment '类型：1=游客可见，2=用户可见，3=等级可见，4=全部可见',
            grade_id    int default 0 null comment '可见等级ID（type=3时有效）',
            read_count  int default 0 null comment '已读人数',
            addtime     varchar(255) not null comment '发布时间',
            status      tinyint(1) default 1 null comment '状态：0=禁用，1=启用'
        )
            charset = utf8mb4;"
        ],
        'sky_system_notice_read' => [
            'description' => '系统通知已读记录表',
            'sql' => "create table sky_system_notice_read
        (
            id          int auto_increment primary key,
            notice_id   int not null comment '通知ID',
            uid         int default 0 null comment '用户ID（0表示游客）',
            ip          varchar(50) null comment 'IP地址（游客时记录）',
            addtime     varchar(255) not null comment '阅读时间',
            INDEX idx_notice_id (notice_id),
            INDEX idx_uid (uid),
            INDEX idx_notice_uid (notice_id, uid)
        )
            charset = utf8mb4;"
        ],
        'sky_payment_api_call_log' => [
            'description' => '支付统一下单调用日志',
            'sql' => "create table if not exists sky_payment_api_call_log
(
    id int auto_increment primary key,
    version varchar(8) null,
    pay_id int default 0 null,
    pay_type varchar(64) null,
    out_trade_no varchar(64) null,
    api_url varchar(512) null,
    request_body text null,
    response_body text null,
    ok tinyint default 0 null,
    error_msg varchar(500) null,
    elapsed_ms int default 0 null,
    client_ip varchar(64) null,
    created_at varchar(32) null
) charset = utf8mb4;"
        ],
        'sky_payment_callback_log' => [
            'description' => '支付回调日志',
            'sql' => "create table if not exists sky_payment_callback_log
(
    id int auto_increment primary key,
    callback_type varchar(16) null,
    pay_id int default 0 null,
    pay_type varchar(64) null,
    pay_name varchar(64) null,
    out_trade_no varchar(64) null,
    request_body text null,
    verify_ok tinyint default 0 null,
    error_msg varchar(500) null,
    client_ip varchar(64) null,
    created_at varchar(32) null
) charset = utf8mb4;"
        ]
    ];

    $result['total_tables'] = count($tables);

    try {
        foreach ($tables as $table_name => $table_info) {
            try {
                // 检查表是否已存在 - 使用更简单的方法
                $table_exists = false;
                try {
                    // 尝试查询表的第一行，如果表不存在会抛出异常
                    $check_sql = "SELECT 1 FROM `{$table_name}` LIMIT 1";
                    $DB->query($check_sql)->fetchAll(PDO::FETCH_ASSOC);
                    $table_exists = true;
                } catch (\Throwable $check_error) {
                    // 如果查询失败，说明表不存在
                    $table_exists = false;
                }

                if ($table_exists) {
                    // 表已存在，跳过创建
                    $result['tables_created'][] = [
                        'name' => $table_name,
                        'description' => $table_info['description'],
                        'status' => 'exists',
                        'message' => '表已存在，跳过创建'
                    ];
                } else {
                    // 表不存在，执行创建
                    $DB->query($table_info['sql']);
                    $result['tables_created'][] = [
                        'name' => $table_name,
                        'description' => $table_info['description'],
                        'status' => 'created',
                        'message' => '表创建成功'
                    ];
                }
            } catch (\Throwable $e) {
                $result['tables_failed'][] = [
                    'name' => $table_name,
                    'description' => $table_info['description'],
                    'error' => $e->getMessage(),
                    'status' => 'failed'
                ];
            }
        }

        $end_time = microtime(true);
        $result['execution_time'] = round(($end_time - $start_time) * 1000, 2); // 毫秒

        $success_count = count($result['tables_created']);
        $failed_count = count($result['tables_failed']);

        // 统计新创建和已存在的表
        $created_count = 0;
        $exists_count = 0;
        foreach ($result['tables_created'] as $table) {
            if ($table['status'] === 'created') {
                $created_count++;
            } elseif ($table['status'] === 'exists') {
                $exists_count++;
            }
        }

        if ($success_count > 0) {
            $result['success'] = true;
            $message_parts = [];

            if ($created_count > 0) {
                $message_parts[] = "新创建 {$created_count} 个表";
            }
            if ($exists_count > 0) {
                $message_parts[] = "{$exists_count} 个表已存在";
            }

            $result['message'] = "数据库初始化完成！" . implode('，', $message_parts);

            if ($failed_count > 0) {
                $result['message'] .= "，{$failed_count} 个表创建失败";
            }
        } else {
            $result['success'] = false;
            $result['message'] = "数据库初始化失败！所有表都创建失败";
        }

        // 添加详细统计信息
        $result['statistics'] = [
            'total_count' => $result['total_tables'],
            'success_count' => $success_count,
            'created_count' => $created_count,
            'exists_count' => $exists_count,
            'failed_count' => $failed_count,
            'success_rate' => $result['total_tables'] > 0 ? round(($success_count / $result['total_tables']) * 100, 2) : 0,
            'created_rate' => $result['total_tables'] > 0 ? round(($created_count / $result['total_tables']) * 100, 2) : 0
        ];

        $seeded = seedDefaultGrades(false);
        if ($seeded > 0) {
            $result['message'] .= "，已写入 {$seeded} 条默认等级";
        }
    } catch (\Throwable $th) {
        $result['success'] = false;
        $result['message'] = "数据库初始化过程中发生严重错误：" . $th->getMessage();
        $result['execution_time'] = round((microtime(true) - $start_time) * 1000, 2);
    }

    return $result;
}

function csh($type = 1)
{
    global $DB, $dbconfig;
    $table = [
        'sky_pay_money' => [
            'id' => 'INTEGER',
            'out_trade_no' => 'varchar(255)',
            'code' => 'INTEGER|0',
            'money' => 'varchar(255)',
            'uid' => 'INTEGER',
            'type' => 'varchar(255)',
            'addtime' => 'varchar(255)',
            'pid' => 'INTEGER|0',
        ],
        'sky_primary_domain' => [
            'id' => 'INTEGER',
            'domain' => 'varchar(255)',
            'force_https' => 'INTEGER',
            'key' => 'TEXT',
            'cert' => 'TEXT',
            'uid' => 'INTEGER',
            'ssl' => 'INTEGER',
        ],
        'sky_user_log' => [
            'id' => 'INTEGER',
            'content' => 'TEXT',
            'uid' => 'INTEGER',
            'value' => 'TEXT',
            'addtime' => 'varchar(255)',
            'ext1' => 'TEXT',
            'ext2' => 'TEXT',
            'ext3' => 'TEXT',
            'ext4' => 'TEXT',
            'ext5' => 'TEXT',
            'ext6' => 'TEXT',
            'ext7' => 'TEXT',
            'ext8' => 'TEXT',
            'ext9' => 'TEXT',
        ],
        'sky_class' => [
            'cid' => 'INTEGER',
            'name' => 'varchar(255)',
            'sort' => 'INTEGER',
            'addtime' => 'varchar(255)',
            'code' => 'INTEGER|1',
        ],
        'sky_query_log' => [
            'id' => 'INTEGER',
            'keys' => 'varchar(255)',
            'value' => 'varchar(255)',
            'addtime' => 'varchar(255)',
            'uid' => 'INTEGER'
        ],
        'sky_token_log' => [
            'id' => 'INTEGER',
            'content' => 'varchar(255)',
            'addtime' => 'varchar(255)',
            'money' => 'varchar(255)',
            'tid' => 'INTEGER'
        ],
        'sky_mail' => [
            'id' => 'INTEGER',
            'token' => 'varchar(255)',
            'mail' => 'varchar(255)',
            'smtp' => 'varchar(255)',
            'ssl' => 'varchar(255)',
            'port' => 'varchar(255)',
            'from' => 'varchar(255)'
        ],
        'sky_log' => [
            'id' => 'INTEGER',
            'url' => 'TEXT',
            'header' => 'TEXT',
            'post' => 'TEXT',
            'resp' => 'TEXT',
            'addtime' => 'varchar(255)',
            'type' => 'varchar(255)',
            'time' => 'INTEGER' // 修正了这里的类型，INI应该是INT
        ],
        'sky_money_token' => [
            'id' => 'INTEGER',
            'name' => 'varchar(255)',
            'token' => 'varchar(255)',
            'addtime' => 'varchar(255)',
            'code' => 'INTEGER|0',
            'money' => 'varchar(255)',
            'type' => 'INTEGER|1',
            'limit_grade' => 'INTEGER|0'
        ],
        'sky_free_goods_claim' => [
            'id' => 'INTEGER',
            'device_id' => 'varchar(255)',
            'goods_id' => 'INTEGER',
            'goods_name' => 'varchar(255)',
            'order_id' => 'INTEGER',
            'order_no' => 'varchar(100)',
            'user_id' => 'INTEGER',
            'username' => 'varchar(100)',
            'ip' => 'varchar(50)',
            'user_agent' => 'text',
            'claim_num' => 'INTEGER|1',
            'claim_time' => 'varchar(255)'
        ],
        'sky_fz_price_adjust' => [
            'id' => 'INTEGER',
            'user_id' => 'INTEGER',
            'goods_id' => 'INTEGER',
            'adjust_value' => 'DECIMAL(10,2)',
            'adjust_type' => 'TINYINT(1)',
            'operation_type' => 'TINYINT(1)',
            'create_time' => 'DATETIME',
            'update_time' => 'DATETIME'
        ],
        'sky_config' => [
            'K' => 'varchar(255)',
            'V' => 'MEDIUMTEXT',
            'C' => 'TEXT'
        ],
        'sky_goods' => [
            'id' => 'INTEGER',
            'aid' => 'INTEGER', // 修正了这里的类型，INIEGER应该是INTEGER
            'name' => 'varchar(255)',
            'kid' => 'INTEGER', // 修正了这里的类型，INIEGER应该是INTEGER
            'price' => 'varchar(255)',
            'docs' => 'TEXT',
            'discounts' => 'varchar(500)',
            'jj' => 'INTEGER|0',
            'sort' => 'INTEGER|0',
            'cid' => 'INTEGER',
            'code' => 'INTEGER|1',
            'sd' => 'INTEGER|0',
            'state' => 'INTEGER|0',
            'state_price' => 'varchar(255)',
            'image' => 'varchar(255)',
            'price_list' => 'TEXT',
            'input' => 'TEXT',
            'extend' => 'TEXT',
            'deliver' => 'INTEGER|1' //商品类型
        ],
        'sky_order' => [
            'id' => 'INTEGER',
            'name' => 'varchar(255)',
            'user' => "varchar(255)",
            'endtime' => "varchar(255)",
            'addtime' => 'varchar(255)',
            'uid' => "INTEGER",
            'mid' => "INTEGER",
            'out_trade_no' => 'varchar(255)',
            'num' => 'INTEGER|0',
            'price' => "varchar(255)",
            'ip' => 'varchar(255)',
            'pt' => "INTEGER",
            'msg' => "TEXT",
            'code' => 'INTEGER|0',
            'status' => "INTEGER|0",
            'data' => 'TEXT',
            'state' => 'INTEGER|0',
            'gl' => 'INTEGER|0',
            'sh' => 'INTEGER|0',
            'sh_code' => 'INTEGER|0',
            'value' => 'TEXT',
            'fz_code' => 'INTEGER|0',
            'pid' => 'INTEGER|0',
            'invite_code' => 'varchar(255)'
        ],
        'sky_pay' => [
            'id' => 'INTEGER',
            'out_trade_no' => 'varchar(255)',
            'code' => 'INTEGER|0',
            'status' => 'INTEGER|0'
        ],
        'sky_url' => [
            'id' => 'INTEGER',
            'uid' => 'varchar(255)',
            'url' => 'varchar(255)',
            'key' => 'varchar(255)',
            'user' => 'varchar(255)',
            'pwd' => 'varchar(255)',
            'type' => 'INTEGER|1',
            'code' => 'varchar(500)',
            'getwk' => 'varchar(500)',
            'getclass' => 'varchar(500)',
            'budan' => 'varchar(500)',
            'chadan' => 'varchar(500)',
            'add' => 'varchar(500)',
            'getwk_post' => 'TEXT',
            'getclass_post' => 'TEXT',
            'budan_post' => 'TEXT',
            'chadan_post' => 'TEXT',
            'add_post' => 'TEXT',
            'upass' => 'varchar(500)',
            'upass_post' => 'TEXT',
            'second' => 'varchar(500)',
            'second_post' => 'TEXT',
            'pause' => 'varchar(500)',
            'pause_post' => 'TEXT',
            'class_name' => 'varchar(500)',
            'ext1' => 'TEXT',
            'ext2' => 'TEXT',
            'ext3' => 'TEXT',
            'ext4' => 'TEXT',
            'ext5' => 'TEXT',
            'ext6' => 'TEXT',
            'ext7' => 'TEXT',
        ],
        'sky_grade' => [
            'id' => 'INTEGER',
            'name' => 'varchar(255)',
            'value' => 'varchar(255)',
            'addtime' => 'varchar(255)',
            'type' => 'varchar(255)|1',
            'price' => 'varchar(255)'
        ],
        'sky_tixian' => [
            'id' => 'INTEGER',
            'user' => 'varchar(255)',
            'username' => 'varchar(255)',
            'money' => 'varchar(255)',
            'addtime' => 'varchar(255)',
            'uid' => 'INTEGER',
            'code' => 'INTEGER|0',
            'msg' => 'TEXT',
            'price' => 'varchar(255)',
            'type' => 'INTEGER|0',
            'endtime' => 'varchar(255)',
            'image' => 'varchar(255)',
        ],
        'sky_user' => [
            'id' => 'INTEGER',
            'username' => 'varchar(255)',
            'password' => 'varchar(255)',
            'money' => 'varchar(255)',
            'addtime' => 'varchar(255)',
            'wx' => 'varchar(255)',
            'code' => 'INTEGER|1',
            'qq' => 'varchar(255)',
            'keys' => 'varchar(255)',
            'ip' => 'TEXT',
            'prefix' => 'varchar(255)',
            'domain' => 'varchar(255)',
            'grade' => 'INTEGER|1',
            'invite_code' => 'varchar(255)',
            'up' => 'varchar(255)',
            'sub_data' => 'TEXT',
            'primary_domain' => 'TEXT',
            'collection_diagram' => 'varchar(255)',
            'avatar' => 'varchar(255)'
        ],
        'sky_payment_interface' => [
            'id' => 'INTEGER',
            'payType' => 'varchar(255)',
            'code' => 'INTEGER|0',
            'partner' => 'varchar(255)',
            'keys' => 'TEXT',
            'apiurl' => 'varchar(255)',
            'qqpay' => 'INTEGER|0',
            'wxpay' => 'INTEGER|0',
            'alipay' => 'INTEGER|0',
            'uid' => 'INTEGER|0',
            'addtime' => 'varchar(255)',
            'ext1' => 'TEXT',
            'ext2' => 'TEXT',
            'ext3' => 'TEXT',
            'ext4' => 'TEXT',
            'pay_mode' => 'varchar(16)',
        ],
        'sky_payment_api_call_log' => [
            'id' => 'INTEGER',
            'version' => 'varchar(8)',
            'pay_id' => 'INTEGER|0',
            'pay_type' => 'varchar(64)',
            'out_trade_no' => 'varchar(64)',
            'api_url' => 'varchar(512)',
            'request_body' => 'TEXT',
            'response_body' => 'TEXT',
            'ok' => 'INTEGER|0',
            'error_msg' => 'varchar(500)',
            'elapsed_ms' => 'INTEGER|0',
            'client_ip' => 'varchar(64)',
            'created_at' => 'varchar(32)',
        ],
        'sky_payment_callback_log' => [
            'id' => 'INTEGER',
            'callback_type' => 'varchar(16)',
            'pay_id' => 'INTEGER|0',
            'pay_type' => 'varchar(64)',
            'pay_name' => 'varchar(64)',
            'out_trade_no' => 'varchar(64)',
            'request_body' => 'TEXT',
            'verify_ok' => 'INTEGER|0',
            'error_msg' => 'varchar(500)',
            'client_ip' => 'varchar(64)',
            'created_at' => 'varchar(32)',
        ],
        'sky_system_notice' => [
            'id' => 'INTEGER',
            'title' => 'varchar(255)',
            'content' => 'MEDIUMTEXT',
            'type' => 'TINYINT(1)',
            'grade_id' => 'INTEGER|0',
            'read_count' => 'INTEGER|0',
            'addtime' => 'varchar(255)',
        ],
        'sky_system_notice_read' => [
            'id' => 'INTEGER',
            'notice_id' => 'INTEGER',
            'uid' => 'INTEGER|0',
            'ip' => 'varchar(50)',
            'addtime' => 'varchar(255)',
        ]
    ];
    $Suc = [];

    $DB = SQL::DB();

    // 检查表字段是否存在，不存在则添加
    try {
        foreach ($table as $k => $v) {


            if (empty($k)) {
                continue;
            }

            // 使用反引号包裹表名，并检查查询是否成功
            $result = $DB->query("SHOW COLUMNS FROM `{$k}`;");
            if ($result === false) {
                // 查询失败，可能是表不存在，跳过
                continue;
            }

            $ZD = $result->fetchAll(PDO::FETCH_ASSOC);
            $list = [];
            $fieldTypes = []; // 存储当前表中字段的类型

            foreach ($ZD as $d) {
                $list[] = $d['Field'];
                $fieldTypes[$d['Field']] = $d['Type']; // 保存字段类型
            }

            // 添加不存在的字段
            foreach ($v as $s => $i) {

                $Lx = explode("|", $i);
                $fieldType = $Lx[0];

                // 清理字段名中的反引号（防止重复包裹）
                $cleanFieldName = str_replace('`', '', $s);

                // 检查字段是否存在
                if (!in_array($cleanFieldName, $list)) {

                    if (count($Lx) > 1) {
                        $SQL = "ALTER TABLE `$k` ADD COLUMN `$cleanFieldName` " . $fieldType . " DEFAULT " . $DB->quote($Lx[1]);
                    } else {
                        $SQL = "ALTER TABLE `$k` ADD COLUMN `$cleanFieldName` " . $fieldType;
                    }
                    if ($DB->query($SQL)) {
                        $Suc[] = $k . " 表添加字段 " . $cleanFieldName;
                    } else {
                        error_log("添加字段失败: " . $SQL . " 错误信息: " . $DB->error()[2]);
                    }
                } else if (isset($fieldTypes[$cleanFieldName])) {
                    // 简化类型比较，移除长度等额外信息
                    $currentType = preg_replace('/\(\d+\)|\(\d+,\d+\)/', '', strtolower($fieldTypes[$cleanFieldName]));
                    $expectedType = preg_replace('/\(\d+\)|\(\d+,\d+\)/', '', strtolower($fieldType));

                    // 处理一些常见的类型映射
                    $typeMap = [
                        'int' => 'integer',
                        'varchar' => 'varchar',
                        'text' => 'text',
                        'decimal' => 'decimal'
                    ];

                    $currentType = isset($typeMap[$currentType]) ? $typeMap[$currentType] : $currentType;
                    $expectedType = isset($typeMap[$expectedType]) ? $typeMap[$expectedType] : $expectedType;

                    // 如果类型不一致，修改字段类型
                    if ($currentType !== $expectedType) {
                        $defaultValue = '';
                        if (count($Lx) > 1) {
                            $defaultValue = " DEFAULT " . $DB->quote($Lx[1]);
                        }

                        $SQL = "ALTER TABLE `$k` MODIFY COLUMN `$cleanFieldName` " . $fieldType . $defaultValue;
                        if ($DB->query($SQL)) {
                            $Suc[] = $k . " 表修改字段 " . $cleanFieldName . " 类型从 " . $fieldTypes[$cleanFieldName] . " 改为 " . $fieldType;
                        } else {
                            error_log("修改字段类型失败: " . $SQL . " 错误信息: " . $DB->error()[2]);
                        }
                    }
                }
            }
        }
    } catch (\Exception $e) {
        error_log("校准数据库字段失败: " . $e->getMessage());

        // 构建错误返回结果
        $result = [
            'success' => false,
            'code' => -1,
            'message' => '校准数据库字段失败: ' . $e->getMessage(),
            'data' => $Suc, // 返回已成功的操作
            'error' => $e->getMessage(),
            'statistics' => [
                'total_changes' => count($Suc),
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ];

        if ($type == 1) {
            return $result;
        } else if ($type == 2) {
            show_msg('数据库校准失败', '校准数据库字段失败: ' . $e->getMessage(), 1, '/');
            return $result;
        } else {
            return $result;
        }
    }

    // 构建返回结果
    $result = [
        'success' => true,
        'code' => 1,
        'message' => '数据库校准完成！',
        'data' => $Suc,
        'statistics' => [
            'total_changes' => count($Suc),
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ];

    // 根据类型决定返回方式
    if ($type == 1) {
        // API调用，返回JSON格式
        return $result;
    } else if ($type == 2) {
        // 页面调用，显示消息后返回结果
        if (count($Suc) > 0) {
            $Msg = implode("<br>", $Suc);
            show_msg('数据库校准成功', $Msg, 1, '/');
        }
        return $result;
    } else {
        // 默认直接返回结果
        return $result;
    }
}

function kaishi()
{
    global $startTime;

    $startTime = microtime(true);
}

function jieshu()
{
    global $startTime;
    $endTime = microtime(true);
    $executionTime = ($endTime - $startTime) * 1000;
    $startTimeStr = date('Y-m-d H:i:s', $startTime);
    $endTimeStr = date('Y-m:d H:i:s', $endTime);
    echo "开始时间: $startTimeStr\n";
    echo "结束时间: $endTimeStr\n";
    echo "耗时: " . number_format($executionTime, 2) . " 毫秒";
}

