create table sky_class
(
    cid     int auto_increment
        primary key,
    name    varchar(255)  null,
    sort    int           null,
    addtime varchar(255)  null,
    code    int default 1 null
);

create table sky_collect
(
    id      int auto_increment
        primary key,
    uid     varchar(255) null,
    pid     int          null,
    addtime varchar(255) null
);

create table sky_config
(
    K varchar(255) not null
        primary key,
    V mediumtext   null,
    C text         null
);

create table sky_free_goods_claim
(
    id         int auto_increment
        primary key,
    device_id  varchar(255)  not null,
    goods_id   int           not null,
    goods_name varchar(255)  null,
    order_id   int default 0 null,
    order_no   varchar(100)  null,
    user_id    int default 0 null,
    username   varchar(100)  null,
    ip         varchar(50)   null,
    user_agent text          null,
    claim_time varchar(255)  null,
    claim_num  int default 1 null
);

create table sky_fz_price_adjust
(
    id             int auto_increment comment '主键'
        primary key,
    user_id        int                                      not null comment '分站长用户ID',
    goods_id       int                                      not null comment '商品ID',
    adjust_value   decimal(10, 2) default 0.00              not null comment '调价数值',
    adjust_type    tinyint(1)     default 1                 not null comment '调价类型：1=百分比 2=固定值',
    operation_type tinyint(1)     default 1                 not null comment '操作方式：1=涨价 2=降价',
    create_time    datetime       default CURRENT_TIMESTAMP not null comment '创建时间',
    update_time    datetime       default CURRENT_TIMESTAMP not null on update CURRENT_TIMESTAMP comment '更新时间',
    constraint unique_user_goods
        unique (user_id, goods_id) comment '同一分站长对同一商品只能有一条调价记录'
)
    comment '分站商品调价表';

create index idx_goods_id
    on sky_fz_price_adjust (goods_id);

create index idx_user_id
    on sky_fz_price_adjust (user_id);

create table sky_goods
(
    id          int auto_increment
        primary key,
    aid         int           null,
    name        varchar(255)  null,
    kid         int           null,
    price       varchar(255)  null,
    docs        text          null,
    discounts   varchar(500)  null,
    jj          int default 0 null,
    sort        int default 0 null,
    cid         int           null,
    code        int default 1 null,
    sd          int default 0 null,
    state       int default 0 null,
    image       varchar(255)  null,
    state_price varchar(255)  null,
    price_list  text          null,
    input       text          null,
    extend      text          null,
    deliver     int default 1 null
);

create table sky_grade
(
    id      int auto_increment
        primary key,
    name    varchar(255) null,
    value   varchar(255) null,
    addtime varchar(255) null,
    type    varchar(255) null,
    price   varchar(255) null
);

INSERT INTO sky_grade (name, value, addtime, type, price) VALUES
('普通用户', '0', NOW(), '1', '0'),
('银牌代理', '10', NOW(), '1', '30'),
('金牌代理', '20', NOW(), '1', '88');

create table sky_log
(
    id      int auto_increment
        primary key,
    url     text         null,
    header  text         null,
    post    text         null,
    resp    text         null,
    addtime varchar(255) null,
    type    varchar(255) null,
    time    int          null
);

create table sky_mail
(
    id     int auto_increment
        primary key,
    token  varchar(255) null,
    mail   varchar(255) null,
    smtp   varchar(255) null,
    `ssl`  varchar(255) null,
    port   varchar(255) null,
    `from` varchar(255) null
);

create table sky_money_token
(
    id          int auto_increment
        primary key,
    name        varchar(255)  null,
    token       varchar(255)  null,
    addtime     varchar(255)  null,
    code        int default 0 null,
    money       varchar(255)  null,
    type        int default 1 null,
    limit_grade int default 0 null
);

create table sky_order
(
    id           int auto_increment
        primary key,
    user         varchar(255)  null,
    endtime      varchar(255)  null,
    addtime      varchar(255)  null,
    uid          int           null,
    mid          int           null,
    out_trade_no varchar(255)  null,
    num          int default 0 null,
    price        varchar(255)  null,
    ip           varchar(255)  null,
    pt           int           null,
    msg          text          null,
    code         int default 0 null comment '交单状态',
    status       int default 0 null comment '支付状态',
    data         text          null,
    state        int default 0 null,
    gl           int default 0 null,
    sh           int default 0 null,
    sh_code      int default 0 null,
    name         varchar(255)  null,
    value        text          null,
    fz_code      int default 0 null,
    pid          int default 0 null comment '支付接口ID',
    invite_code  varchar(255)  null
);

create table sky_pay
(
    id           int auto_increment
        primary key,
    out_trade_no varchar(255)  null,
    code         int default 0 null,
    status       int default 0 null
);

create table sky_pay_money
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
);

create table sky_payment_interface
(
    id      int auto_increment
        primary key,
    payType varchar(255)  null comment '支付方式',
    code    int default 0 null comment '启用状态。0=关闭，1=启动',
    partner varchar(255)  null comment '商户号',
    `keys`  text          null comment '商户密钥',
    apiurl  varchar(255)  null comment '支付接口地址',
    qqpay   int default 0 null comment 'QQ钱包。0=关闭，1=启动',
    wxpay   int default 0 null comment '微信支付。0=关闭，1=启动',
    alipay  int default 0 null comment '支付宝。0=关闭，1=启动',
    uid     int default 0 null comment '用户ID,0=管理员，其他指定用户',
    addtime varchar(255)  null comment '添加时间',
    ext1    text          null,
    ext2    text          null,
    ext3    text          null,
    ext4    text          null,
    pay_mode varchar(16)  null
);

create table sky_payment_api_call_log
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
);

create table sky_payment_callback_log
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
);

create table sky_primary_domain
(
    id          int auto_increment
        primary key,
    domain      varchar(255) null comment '域名',
    force_https int          null comment '强制https',
    `key`       text         null comment '证书密钥',
    cert        text         null comment '证书',
    uid         int          null comment '用户id',
    `ssl`       int          null
);

create table sky_query_log
(
    id      int auto_increment
        primary key,
    `keys`  varchar(255) null,
    value   varchar(255) null,
    addtime varchar(255) null,
    uid     int          null
);

create table sky_system_notice
(
    id         int auto_increment
        primary key,
    title      varchar(255)         not null comment '标题',
    content    mediumtext           not null comment '内容',
    type       tinyint(1) default 4 not null comment '类型：1=游客可见，2=用户可见，3=等级可见，4=全部可见',
    grade_id   int        default 0 null comment '可见等级ID（type=3时有效）',
    read_count int        default 0 null comment '已读人数',
    addtime    varchar(255)         not null comment '发布时间',
    status     tinyint(1) default 1 null comment '状态：0=禁用，1=启用'
);

create table sky_system_notice_read
(
    id        int auto_increment
        primary key,
    notice_id int           not null comment '通知ID',
    uid       int default 0 null comment '用户ID（0表示游客）',
    ip        varchar(50)   null comment 'IP地址（游客时记录）',
    addtime   varchar(255)  not null comment '阅读时间'
);

create index idx_notice_id
    on sky_system_notice_read (notice_id);

create index idx_notice_uid
    on sky_system_notice_read (notice_id, uid);

create index idx_uid
    on sky_system_notice_read (uid);

create table sky_tixian
(
    id       int auto_increment
        primary key,
    name     varchar(255)  null,
    username varchar(255)  null,
    addtime  varchar(255)  null,
    uid      int           null,
    msg      text          null,
    type     int           null,
    code     int default 0 null,
    money    varchar(255)  null,
    price    varchar(255)  null,
    image    varchar(255)  null,
    endtime  varchar(255)  null,
    user     varchar(255)  null
);

create table sky_token_log
(
    id      int auto_increment
        primary key,
    content varchar(255) null,
    addtime varchar(255) null,
    money   varchar(255) null,
    tid     int          null
);

create table sky_url
(
    id            int auto_increment
        primary key,
    uid           varchar(255)  null,
    url           varchar(255)  null,
    `key`         varchar(255)  null,
    user          varchar(255)  null,
    pwd           varchar(255)  null,
    type          int default 1 null,
    code          varchar(500)  null,
    getwk         varchar(500)  null,
    getclass      varchar(500)  null,
    budan         varchar(500)  null,
    chadan        varchar(500)  null,
    `add`         varchar(500)  null,
    getwk_post    text          null,
    getclass_post text          null,
    budan_post    text          null,
    chadan_post   text          null,
    add_post      text          null,
    upass         varchar(500)  null,
    upass_post    text          null,
    second        varchar(500)  null,
    second_post   text          null,
    pause         varchar(500)  null,
    pause_post    text          null,
    class_name    varchar(500)  null,
    ext1          text          null,
    ext2          text          null,
    ext3          text          null,
    ext4          text          null,
    ext5          text          null,
    ext6          text          null,
    ext7          text          null
);

create table sky_user
(
    id                 int auto_increment
        primary key,
    username           varchar(255)  null,
    password           varchar(255)  null,
    money              varchar(255)  null,
    addtime            varchar(255)  null,
    wx                 varchar(255)  null,
    code               int default 1 null,
    qq                 varchar(255)  null,
    `keys`             varchar(255)  null,
    ip                 text          null,
    grade              int default 1 null,
    invite_code        varchar(255)  null,
    up                 varchar(255)  null,
    prefix             varchar(255)  null,
    domain             varchar(255)  null,
    sub_data           text          null,
    primary_domain     text          null,
    collection_diagram varchar(255)  null,
    avatar             varchar(255)  null
);

create table sky_user_log
(
    id      int auto_increment
        primary key,
    content text         null,
    uid     int          null,
    value   text         null,
    addtime varchar(255) null,
    ext1    text         null,
    ext2    text         null,
    ext3    text         null,
    ext4    text         null,
    ext5    text         null,
    ext6    text         null,
    ext7    text         null,
    ext8    text         null,
    ext9    text         null
);



CREATE TABLE IF NOT EXISTS `sky_plugin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plugin_id` varchar(64) NOT NULL COMMENT '插件唯一ID',
  `name` varchar(128) NOT NULL COMMENT '名称',
  `version` varchar(32) NOT NULL COMMENT '版本',
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0禁用 1启用',
  `config` text NULL COMMENT '配置JSON',
  `author` varchar(64) NULL,
  `description` varchar(500) NULL,
  `category` varchar(32) NULL,
  `installed_at` varchar(32) NOT NULL,
  `updated_at` varchar(32) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_plugin_id` (`plugin_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='本地插件表';
