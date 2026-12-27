create table sky_class
(
    cid     INTEGER PRIMARY KEY AUTOINCREMENT,
    name    TEXT          null,
    sort    INTEGER           null,
    addtime TEXT  null,
    code    INTEGER default 1 null
);
==========
create table sky_config
(
    K TEXT not null
        primary key,
    V TEXT         null,
    C TEXT         null
);
==========
create table sky_goods
(
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    aid         INTEGER           null,
    name        TEXT  null,
    kid         INTEGER           null,
    price       TEXT  null,
    docs        TEXT          null,
    discounts   TEXT  null,
    jj          INTEGER default 0 null,
    sort        INTEGER default 0 null,
    cid         INTEGER           null,
    code        INTEGER default 1 null,
    sd          INTEGER default 0 null,
    state       INTEGER default 0 null,
    image       TEXT  null,
    state_price TEXT  null,
    price_list  TEXT          null,
    input       TEXT          null
);
==========
create table sky_grade
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    name    TEXT null,
    value   TEXT null,
    addtime TEXT null,
    type    TEXT null,
    price   TEXT null
);
==========
INSERT INTO sky_grade (name, value, addtime, type, price) VALUES
('普通用户', '0', datetime('now','localtime'), '1', '0'),
('银牌代理', '10', datetime('now','localtime'), '1', '30'),
('金牌代理', '20', datetime('now','localtime'), '1', '88');
==========
create table sky_log
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    url     TEXT         null,
    header  TEXT         null,
    post    TEXT         null,
    resp    TEXT         null,
    addtime TEXT null,
    type    TEXT null,
    time    INTEGER          null
);
==========
create table sky_mail
(
    id     INTEGER PRIMARY KEY AUTOINCREMENT,
    token  TEXT null,
    mail   TEXT null,
    smtp   TEXT null,
    ssl  TEXT null,
    port   TEXT null,
    "from" TEXT null
);
==========
create table sky_money_token
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    name    TEXT  null,
    token   TEXT  null,
    addtime TEXT  null,
    code    INTEGER default 0 null,
    money   TEXT  null,
    type    INTEGER default 1 null
);
==========
create table sky_order
(
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    user         TEXT  null,
    endtime      TEXT  null,
    addtime      TEXT  null,
    uid          INTEGER           null,
    mid          INTEGER           null,
    out_trade_no TEXT  null,
    num          INTEGER default 0 null,
    price        TEXT  null,
    ip           TEXT  null,
    pt           INTEGER           null,
    msg          TEXT          null,
    code         INTEGER default 0 null,
    status       INTEGER default 0 null,
    data         TEXT          null,
    state        INTEGER default 0 null,
    gl           INTEGER default 0 null,
    sh           INTEGER default 0 null,
    sh_code      INTEGER default 0 null,
    name         TEXT  null,
    value        TEXT          null,
    fz_code      INTEGER default 0 null
);
==========
create table sky_pay
(
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    out_trade_no TEXT  null,
    code         INTEGER default 0 null,
    status       INTEGER default 0 null
);
==========
create table sky_query_log
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    "keys"  TEXT null,
    value   TEXT null,
    addtime TEXT null,
    uid     INTEGER          null
);
==========
create table sky_tixian
(
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    name     TEXT  null,
    username TEXT  null,
    addtime  TEXT  null,
    uid      INTEGER           null,
    msg      TEXT          null,
    type     INTEGER           null,
    code     INTEGER default 0 null,
    money    TEXT  null,
    price    TEXT  null,
    image    TEXT  null,
    endtime  TEXT  null,
    user     TEXT  null
);
==========
create table sky_token_log
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    content TEXT null,
    addtime TEXT null,
    money   TEXT null,
    tid     INTEGER          null
);
==========
create table sky_url
(
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    uid           TEXT  null,
    url           TEXT  null,
    "key"         TEXT  null,
    user          TEXT  null,
    pwd           TEXT  null,
    type          INTEGER default 1 null,
    code          TEXT  null,
    getwk         TEXT  null,
    getclass      TEXT  null,
    budan         TEXT  null,
    chadan        TEXT  null,
    "add"         TEXT  null,
    getwk_post    TEXT          null,
    getclass_post TEXT          null,
    budan_post    TEXT          null,
    chadan_post   TEXT          null,
    add_post      TEXT          null,
    upass         TEXT  null,
    upass_post    TEXT          null,
    second        TEXT  null,
    second_post   TEXT          null,
    pause         TEXT  null,
    pause_post    TEXT          null,
    class_name    TEXT  null,
    ext1          TEXT          null,
    ext2          TEXT          null,
    ext3          TEXT          null,
    ext4          TEXT          null,
    ext5          TEXT          null,
    ext6          TEXT          null,
    ext7          TEXT          null
);
==========
create table sky_user
(
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    username    TEXT  null,
    password    TEXT  null,
    money       TEXT  null,
    addtime     TEXT  null,
    wx          TEXT  null,
    code        INTEGER default 1 null,
    qq          TEXT  null,
    "keys"      TEXT  null,
    ip          TEXT          null,
    grade       INTEGER default 1 null,
    invite_code TEXT  null,
    up          TEXT  null,
    prefix      TEXT  null,
    domain      TEXT  null,
    sub_data    TEXT          null,
    avatar      TEXT          null
);
==========
create table sky_user_log
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    content TEXT         null,
    uid     INTEGER          null,
    value   TEXT         null,
    addtime TEXT null,
    ext1    TEXT         null,
    ext2    TEXT         null,
    ext3    TEXT         null,
    ext4    TEXT         null,
    ext5    TEXT         null,
    ext6    TEXT         null,
    ext7    TEXT         null,
    ext8    TEXT         null,
    ext9    TEXT         null
);
==========
create table sky_collect
(
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    uid     TEXT  null,
    pid     INTEGER  null,
    addtime TEXT null
);


