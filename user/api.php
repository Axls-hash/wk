<?php

require_once dirname(__DIR__) . '/app/bootstrap.php';
// 立即关闭所有错误显示，防止系统级Notice警告污染JSON输出
error_reporting(0);
@ini_set('display_errors', '0');

use Medoo\DB\SQL;

include_once APP_ROOT . '/fun.ajax.php';
global $conf, $date, $Data, $DB;
if ($conf['user_code'] != 1) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type:text/html;charset=utf-8');
    die(file_get_contents(APP_ROOT . '/404.TP'));
}


if (!empty($Data['act'])) {
    UserMain::_init();
}

class UserMain
{

    private static $pid = 76;


    private static function isPhone()
    {
        global $conf;
        if (isMobile()) {
            $v = getFz('us_view');
            return ($v !== null) ? $v : $conf['fz_us_view'];
        }
        $v = getFz('us_pc_view');
        return ($v !== null) ? $v : $conf['fz_us_pc_view'];
    }


    public static function View2Login()
    {

        global $UserData, $DB, $Data;

        $USERKEY = $_COOKIE[md5('USERKEY' . href())];

        if (empty($USERKEY)) {
            $UserData = false;
        } else {
            $Pass = GlobalHelper::xiaochu_de($USERKEY);
            $Pass = explode("|", $Pass);
            $UserData = $DB->get('user', '*', ['username' => $Pass[0], 'password' => $Pass[1]]);
        }
        WeixQqV();
        $path = APP_ROOT . "/user/template" . "/" . self::isPhone() . "/login.php";
        if (!file_exists($path)) {
            show_msg("模板错误", "模板不存在，无法访问！");
        }
        if (!is_readable($path)) {
            show_msg("模板错误", "模板没有读取权限！");
        }
        @header("Content-Type: text/html; charset=UTF-8");
        include $path;
    }

    public static function _init()
    {
        global $conf, $UserData, $date, $DB, $Act, $Data, $userip, $judge;
        $Act = ['login', 'userInvite', 'getVsCode', 'getLoginImage'];
        $act = (isset($Data['act']) && is_string($Data['act'])) ? $Data['act'] : '';
        if (!in_array($act, $Act, true)) {
            if (!$UserData) {
                if ($_SERVER['REQUEST_METHOD'] == "POST") {
                    dies(-2, "请登录后操作！");
                } else {
                    show_msg("警告", "请先登录用户中心！", 4, "login.php");
                }
            }
        }

        switch ($act) {
            case 'getJunior':
                $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
                $SQL = ['up' => $UserData['id']];
                if (!empty($Data['name'])) {
                    $SQL['id'] = $Data['name'];
                }
                $Count = $DB->count('user', 'id', $SQL);

                $SQL['ORDER'] = ['id' => 'DESC'];
                $SQL['LIMIT'] = [$Data['page'], $Data['size']];

                $Res = $DB->select('user', ['id', 'username', 'addtime', 'grade'], $SQL);

                $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);

                foreach ($Res as $key => $value) {
                    if (isset($Grade[$value['grade'] - 1])) {
                        $Res[$key]['gradeName'] = $Grade[$value['grade'] - 1]['name'];
                    } else {
                        $Res[$key]['gradeName'] = '未知等级';
                    }
                    if ($value['grade'] >= $UserData['grade']) {
                        $Res[$key]['sy'] = false;
                    } else {
                        $Res[$key]['sy'] = true;
                    }
                }

                dier(['code' => 1, 'count' => $Count, 'data' => $Res]);
                break;
            case 'setAlert':
                unset($Data['act']);
                $DB->update('user', ['sub_data[JSON]' => $Data], ['id' => $UserData['id']]);
                dies(1, "操作成功");
                break;
            case 'saveRegisterDefaultGrade':
                // 仅允许已登录用户调用
                if (!$UserData) {
                    dies(-2, "请登录后操作！");
                }
                // 参数校验
                $default = intval((isset($Data['default_grade']) ? $Data['default_grade'] : 0));
                if ($default <= 0) {
                    dies(-1, '请选择注册默认等级');
                }
                // 权限校验：当前用户等级 > 全局配置 sub_custom_grade_level 才能设置
                if ($UserData['grade'] < intval((isset($conf['sub_custom_grade_level']) ? $conf['sub_custom_grade_level'] : 0))) {
                    dies(-1, '您的等级不足，无法设置注册默认等级');
                }

                $Res = $DB->select('grade', '*', ['LIMIT' => [($default - 1), 1]]);

                // 等级存在性校验
                if (!$Res) {
                    dies(-1, '所选等级不存在');
                }
                // 不能超过自身等级
                if ($default > intval($UserData['grade'])) {
                    dies(-1, '注册默认等级不能高于您的当前等级');
                }
                // 保存到 sub_data JSON
                $subData = (isset($UserData['sub_data']) ? $UserData['sub_data'] : []);
                if (!is_array($subData)) {
                    $subData = [];
                }
                $subData['register_default_grade'] = $default;
                $DB->update('user', ['sub_data[JSON]' => $subData], ['id' => $UserData['id']]);
                dies(1, '保存成功');
                break;
            case 'getCategoryList':
                // 获取所有正常的分类列表
                $isFz = login_data::isFz();
                if (!$isFz) {
                    dies(-1, '权限不足！只有分站长才能使用此功能');
                }

                // 查询所有正常的分类（code=1表示正常）
                $categories = $DB->select('class', '*', [
                    'code' => 1,
                    'ORDER' => ['sort' => 'ASC', 'cid' => 'ASC']
                ]);

                // 获取当前用户隐藏的分类ID
                $subData = (isset($UserData['sub_data']) ? $UserData['sub_data'] : []);
                if (!is_array($subData)) {
                    $subData = [];
                }
                $hiddenClassIds = (isset($subData['hidden_class_ids']) ? $subData['hidden_class_ids'] : []);
                if (!is_array($hiddenClassIds)) {
                    $hiddenClassIds = [];
                }

                // 为每个分类添加 visible 属性
                foreach ($categories as &$category) {
                    $category['visible'] = !in_array($category['cid'], $hiddenClassIds);
                }

                dier([
                    'code' => 1,
                    'data' => [
                        'categories' => $categories,
                        'hidden_ids' => $hiddenClassIds
                    ],
                    'msg' => '获取成功'
                ]);
                break;

            case 'saveCategorySettings':
                // 保存分站分类设置
                $isFz = login_data::isFz();
                if (!$isFz) {
                    dies(-1, '权限不足！只有分站长才能使用此功能');
                }

                // 获取要隐藏的分类ID数组
                $hiddenClassIds = (isset($Data['hidden_class_ids']) ? $Data['hidden_class_ids'] : []);
                if (!is_array($hiddenClassIds)) {
                    $hiddenClassIds = [];
                }

                // 转换为整数数组
                $hiddenClassIds = array_map('intval', $hiddenClassIds);
                $hiddenClassIds = array_filter($hiddenClassIds, function ($id) {
                    return $id > 0;
                });
                $hiddenClassIds = array_values($hiddenClassIds); // 重新索引

                // 获取当前用户的sub_data
                $subData = (isset($UserData['sub_data']) ? $UserData['sub_data'] : []);
                if (!is_array($subData)) {
                    $subData = [];
                }

                // 保存隐藏的分类ID
                $subData['hidden_class_ids'] = $hiddenClassIds;

                // 更新到数据库
                $DB->update('user', ['sub_data[JSON]' => $subData], ['id' => $UserData['id']]);

                dies(1, '保存成功');
                break;

            case 'toggleGoodsListed':
                // 检查是否是分站长
                $isFz = login_data::isFz();
                if (!$isFz) {
                    dies(-1, '权限不足！只有分站长才能使用此功能');
                }

                // 验证参数
                if (empty($Data['goods_id']) || !isset($Data['status'])) {
                    dies(-1, '参数错误');
                }

                $goodsId = intval($Data['goods_id']);
                $status = intval($Data['status']);  // 1=上架，0=下架

                // 检查商品是否存在
                $goods = $DB->get('goods', 'id', ['id' => $goodsId]);
                if (!$goods) {
                    dies(-1, '商品不存在');
                }

                // 获取当前用户的sub_data（已经是数组格式）
                $subData = (isset($UserData['sub_data']) ? $UserData['sub_data'] : []);
                if (!is_array($subData)) {
                    $subData = [];
                }

                // 初始化delisted_product字段
                if (!isset($subData['delisted_product'])) {
                    $subData['delisted_product'] = [];
                }

                // 更新商品状态
                $goodsKey = 'gid_' . $goodsId;
                $subData['delisted_product'][$goodsKey] = $status;

                // 保存到数据库
                $DB->update('user', ['sub_data[JSON]' => $subData], ['id' => $UserData['id']]);

                $action = $status == 1 ? '上架' : '下架';
                dies(1, "商品{$action}成功");
                break;
            case 'userInvite':
                if ($conf['register'] != 1) {
                    dies(-1, '无此功能！');
                }
                test(['username|e', 'password|e'], '', $Data);
                if (!isAlphanumeric($Data['username']) || !isAlphanumeric($Data['password'])) {
                    dies(-1, '用户名或密码包含特殊字符！');
                }
                if (empty($Data['code'])) {
                    dies(-1, "请输入验证码！");
                }
                if ($conf['is_reg'] == 1 && !$judge) {
                    // 如果前端没有提交邀请码，尝试从 Cookie 中获取
                    if (empty($Data['token'])) {
                        $cookieKey = md5('invite_' . href());
                        if (!empty($_COOKIE[$cookieKey])) {
                            $Data['token'] = $_COOKIE[$cookieKey];
                        } else {
                            dies(-1, '请提供邀请码！');
                        }
                    }
                    test(['token|e'], '', $Data);
                }

                if ($conf['ip_xz'] > 0) {
                    $Count = $DB->count('user', ['addtime[~]' => date('Y-m-d'), 'ip' => userip()]);
                    if ($Count >= $conf['ip_xz']) {
                        dies(-1, "今日IP注册已上限");
                    }
                }

                if ($DB->get('user', '*', ['username' => $Data['username']]))
                    dies(-1, '用户名已存在！');

                // 计算注册初始等级：优先使用分站长配置的注册默认等级（需满足权限和有效性），否则使用系统默认等级
                $initGrade = intval((isset($conf['default_grade']) ? $conf['default_grade'] : 1));
                if ($judge) {
                    $ShangJi = $DB->get('user', ['grade', 'sub_data[JSON]'], ['id' => $judge['id']]);
                    if ($ShangJi) {
                        $ShangJiSub = is_array($ShangJi['sub_data']) ? $ShangJi['sub_data'] : [];
                        $customGrade = intval((isset($ShangJiSub['register_default_grade']) ? $ShangJiSub['register_default_grade'] : 0));
                        $initGrade = $customGrade;
                    }
                }

                $SQL = [
                    'username' => $Data['username'],
                    'password' => md5($Data['password']),
                    'wx' => '',
                    'money' => 0,
                    'addtime' => $date,
                    'grade' => $initGrade,
                    'ip' => userip()
                ];
                if ($conf['is_reg'] == 1 && !$judge) {
                    //判断邀请码是否是管理员邀请码
                    if ($conf['invitationCode'] != $Data['token']) {
                        $uid = $DB->get('user', 'id', ['invite_code' => $Data['token']]);
                        if (!$uid) {
                            dies(-1, '邀请码错误！');
                        }
                        $SQL['up'] = $uid;
                    }
                }
                if ($judge) {
                    $SQL['up'] = $judge['id'];
                }
                if (login_data::getSignCode("zhuce", $Data['code'])) {
                    dies(-1, "验证码错误！");
                }
                $regCtx = [
                    'user' => $SQL,
                    'username' => (isset($Data['username']) ? $Data['username'] : ''),
                    'ip' => userip(),
                    'invite' => (isset($Data['token']) ? $Data['token'] : ''),
                ];
                if (function_exists('plugin_fire') && !plugin_fire('user.register.before', $regCtx)) {
                    dies(-1, plugin_abort_msg($regCtx, '注册被插件拦截'));
                }
                if (!empty($regCtx['user']) && is_array($regCtx['user'])) {
                    $SQL = $regCtx['user'];
                }
                $Res = $DB->insert('user', $SQL);
                $id = $DB->id();
                if (function_exists('plugin_fire')) {
                    $regAfterCtx = [
                        'user_id' => (int)$id,
                        'user' => array_merge($SQL, ['id' => $id]),
                    ];
                    plugin_fire('user.register.after', $regAfterCtx);
                }
                $User = $DB->get('user', '*', ['id' => $SQL['up']]);
                if ($conf['is_reg'] == 1 && !$judge) {
                    $Title = "邀请码注册";
                    $Msg = "用户【{$id}】使用邀请码【{$Data['token']}】注册成功";
                    if (!empty($User['wx'])) {
                        wxpush($User['wx'], $Title, $Msg);
                    }
                } else if ($judge) {
                    $Title = "下级注册";
                    $Msg = "用户【{$id}】注册成功";
                    if (!empty($User['wx'])) {
                        wxpush($User['wx'], $Title, $Msg);
                    }
                } else {
                    $Title = "用户注册";
                    $Msg = "用户【{$id}】注册成功";
                }
                userlog($Title, $Msg, 0, $uid);
                if ($Res) {
                    dies(1, "注册成功，请登录！");
                }
                dies(-1, "注册失败！");
                break;
            case 'saveCollectionDiagram':
                // 保存收款二维码到用户表
                if (empty($Data['image'])) {
                    dies(-1, "收款二维码不能为空！");
                }
                $DB->update('user', ['collection_diagram' => $Data['image']], ['id' => $UserData['id']]);
                dies(1, "收款二维码保存成功！");
                break;
            case 'tixian':
                test(['money|提现金额', 'name|收款人', 'username|收款账号', 'type|收款类型', 'image|收款二维码']);

                // 标准化提现类型（支持字符串和数字类型）
                $normalizedType = normalizeWithdrawType($Data['type']);
                if ($normalizedType === null) {
                    dies(-1, "无效的提现类型，请选择正确的提现方式！");
                }

                // 检查提现方式是否可用
                if (!isWithdrawTypeAvailable($normalizedType)) {
                    $typeName = getWithdrawTypeName($normalizedType);
                    dies(-1, "当前系统不支持{$typeName}提现方式，请选择其他提现方式！");
                }

                if ($UserData['money'] < $Data['money']) {
                    dies(-1, "余额不足！");
                }

                if ($Data['money'] < $conf['tx_money']) {
                    dies(-1, "提现金额不能低于" . $conf['tx_money']);
                }

                // 如果上传了二维码，保存到用户表
                if (!empty($Data['image'])) {
                    $DB->update('user', ['collection_diagram' => $Data['image']], ['id' => $UserData['id']]);
                }

                $Price = JianQu($Data['money'], $conf['tx_fee']);
                userBalanceOperation($UserData['id'], -$Data['money']);
                $DB->insert('tixian', [
                    'money' => $Data['money'],
                    'price' => $Price,
                    'username' => $Data['username'],
                    'addtime' => $date,
                    'name' => $Data['name'],
                    'code' => 0,
                    'type' => $normalizedType, // 使用标准化后的数字类型
                    'image' => $Data['image'],
                    'uid' => $UserData['id']
                ]);
                userlog("余额提现", "您提现了({$Data['money']})元，平台手续费({$conf['tx_fee']}%)，实际到账({$Price})元", -$Data['money'], $UserData['id']);
                dies(1, "申请成功");
                break;
            case 'getTx':
                $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
                $SQL = ['uid' => $UserData['id']];
                $Count = $DB->count('tixian', '*', $SQL);
                $SQL['LIMIT'] = [$Data['page'], $Data['size']];
                $SQL['ORDER'] = ['id' => 'DESC'];

                // 获取可用的提现方式（用于前端显示）
                $availableTypes = getAvailableWithdrawTypes();
                $availableTypeList = [];
                foreach ($availableTypes as $type => $status) {
                    if ($status == 1) {
                        // 类型映射：alipay=1, wxpay=2, qqpay=3
                        $typeId = ($type == 'alipay') ? 1 : (($type == 'wxpay') ? 2 : (($type == 'qqpay') ? 3 : 0));
                        if ($typeId > 0) {
                            $availableTypeList[] = $typeId;
                        }
                    }
                }
                $List = $DB->select('tixian', '*', $SQL);
                dier(['code' => 1, 'count' => $Count, 'data' => $List, 'available_types' => $availableTypeList]);
                break;
            case 'upGrade':
                test(['grade|要升级的等级']);
                if ($UserData['grade'] >= $Data['grade']) {
                    dies(-1, '请选择比当前等级高的等级！');
                }
                $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
                if (count($Grade) < $Data['grade']) {
                    dies(-1, '请选择正确的等级！');
                }
                $GradeData = $Grade[$Data['grade'] - 1];
                if ($UserData['money'] < $GradeData['price']) {
                    dies(-1, '余额不足，请进行充值！');
                }


                if ($UserData['up'] > 0) {
                    $User = $DB->get('user', ['id', 'grade', 'wx', 'sub_data[JSON]'], ['id' => $UserData['up']]);
                    if ($User) {
                        if ($conf['sub_user_percent'] > 0 && $Data['grade'] <= $User['grade']) {
                            $Price = JianQu($GradeData['price'], $conf['sub_user_percent']);
                            if (!empty($User['wx'])) {
                                wxpush($User['wx'], '分站用户升级收益', "您网站的用户{$UserData['id']}在线升级了用户等级，他的升级所花费{$GradeData['price']}元，平台抽成{$conf['sub_user_percent']}%，您获得{$Price}元！");
                            }
                            userBalanceOperation($User['id'], +$Price);
                            userlog('升级收益', "您网站的用户{$UserData['id']}在线升级了用户等级，他的升级所花费{$GradeData['price']}元，平台抽成{$conf['sub_user_percent']}%，您获得{$Price}元！", +$Price, $User['id']);
                        } else if ($conf['sub_user_percent'] > 0 && $Data['grade'] >= $User['grade']) {
                            if (!empty($User['wx'])) {
                                wxpush($User['wx'], '分站用户升级收益', '您的分站用户升级了等级，由于您等级≥他，所以您没有收益！');
                            }
                            userlog('升级收益', "您网站的用户{$UserData['id']}在线升级了用户等级，由于他要升级的等级≥您，所以您没有收益！", 0, $User['id']);
                        }
                    }
                }


                userBalanceOperation($UserData['id'], -$GradeData['price']);
                $DB->update('user', ['grade' => $Data['grade']], ['id' => $UserData['id']]);
                userlog('在线升级', "您成功花费({$GradeData['price']})元将等级升级到({$GradeData['name']})", -$GradeData['price'], $UserData['id']);
                dies(1, '升级成功！');
                break;
            case 'getGrade':
                $Res = $DB->select('grade', '*');
                dier(['code' => 1, 'data' => $Res]);
                break;
            case 'getlog':
                $page = max(1, intval((isset($Data['page']) ? $Data['page'] : 1)));
                $size = max(1, min(200, intval((isset($Data['size']) ? $Data['size'] : 10))));
                $offset = ($page - 1) * $size;
                $SQL = self::buildUserLogFilter($Data, $UserData['id']);

                $Count = $DB->count('user_log', $SQL);
                $SQL['ORDER'] = ['id' => 'DESC'];
                $SQL['LIMIT'] = [$offset, $size];
                $Res = $DB->select('user_log', '*', $SQL);

                $ret = ['code' => 1, 'data' => $Res, 'count' => $Count];
                if (!empty($Data['with_types'])) {
                    $ret['types'] = self::userLogTypes($UserData['id']);
                }
                dier($ret);
                break;
            case 'getlogTypes':
                dier(['code' => 1, 'data' => self::userLogTypes($UserData['id'])]);
                break;
            case 'add_token':
                if (!$UserData)
                    dies(-1, '请先完成登录！');
                $token = md5(uuid() . rand(10000, 9999999999) . time());
                $DB->update('user', ['keys' => $token], ['id' => $UserData['id']]);
                dies(1, "修改成功");
                break;
            case 'image_up':
                // 清理可能存在的输出缓冲区，避免Notice警告污染JSON响应
                while (ob_get_level() > 0) ob_end_clean();
                error_reporting(0);
                $ImageArr = uploadPictureUser();
                dier($ImageArr);
                break;
            case 'setAvatar':
                while (ob_get_level() > 0) ob_end_clean();
                error_reporting(0);
                $col = $DB->query("SHOW COLUMNS FROM `sky_user` LIKE 'avatar'");
                $hasCol = $col ? $col->fetchAll() : [];
                if (empty($hasCol)) {
                    $DB->query("ALTER TABLE `sky_user` ADD COLUMN `avatar` VARCHAR(255) NULL");
                }
                $_GET['relative'] = 1;
                $ImageArr = uploadPictureUser();
                $raw = (isset($ImageArr['SrcArr'][0]) ? $ImageArr['SrcArr'][0] : ((isset($ImageArr['url']) ? $ImageArr['url'] : '')));
                $path = parse_url($raw, PHP_URL_PATH);
                if (!is_string($path) || $path === '') {
                    $path = $raw;
                }
                if (!is_safe_user_avatar_path($path)) {
                    dies(-1, '头像仅支持本地图片');
                }
                $DB->update('user', ['avatar' => $path], ['id' => $UserData['id']]);
                userlog('修改头像', '用户更新了头像', 0, $UserData['id']);
                dier(['code' => 1, 'msg' => '头像已更新', 'url' => $path]);
                break;
            case 'save_goods_price':
                unset($Data['act']);
                if ($Data['price_type'] > 2 || $Data['price_type'] < 1) {
                    dies(-1, "请选择正确的涨价类型");
                }
                if (!is_numeric($Data['price'])) {
                    dies(-1, "请输入正确的涨价价格");
                }
                if ($Data['price'] < 0) {
                    dies(-1, "涨价价格不能小于0");
                }
                $DB->update('user', ['sub_data[JSON]' => $Data], ['id' => $UserData['id']]);
                dies(1, "保存成功");
                break;
            case 'UserData':
                dier([
                    'code' => 1,
                    'conf' => [
                        'dl_code' => $conf['dl_code'],
                        'dl_ba' => $conf['dl_ba'],
                        'dl_money' => $conf['dl_money'],
                        'dl_cname' => $conf['dl_cname'],
                        'userAlert' => $conf['userAlert']
                    ],
                    'data' => login_data::user_data()
                ]);
                break;
            case 'getChargeActivityConfig':
                // 获取充值活动配置
                $enabled = $conf['full_charge_activity_switch'] == '1';
                $rules = [];

                if ($enabled && !empty($conf['full_charge_activity_rules'])) {
                    try {
                        $rules = json_decode($conf['full_charge_activity_rules'], true);
                        if (!is_array($rules)) {
                            $rules = [];
                        }
                        // 按充值金额排序
                        usort($rules, function ($a, $b) {
                            return $a['charge_amount'] - $b['charge_amount'];
                        });
                    } catch (Exception $e) {
                        $rules = [];
                    }
                }
                $conf['recharge_type'] = json_decode($conf['recharge_type'], true);

                dier([
                    'code' => 1,
                    'conf' => $conf['recharge_type'],
                    'data' => [
                        'enabled' => $enabled,
                        'rules' => $rules
                    ]
                ]);
                break;
            case 'get_sub':
                $Res = $DB->get('user_log', '*', ['uid' => $UserData['id'], 'ext1' => '初次绑定域名']);
                dier(['code' => 1, 'data' => $Res ? 1 : 0]);
                break;
            //保存独立域名
            case 'savePrimaryDomain':

                if ($conf['dl_code'] != 1) {
                    dies(-1, "方法不存在");
                }

                //用户是否已经到可以开通分站的等级
                if ($UserData['grade'] < $conf['sub_grade']) {
                    dies(-1, "您还未达到可以开通分站的等级！");
                }




                $Data['keyInput'] = daddslashes($Data['keyInput']);
                $Data['pemInput'] = daddslashes($Data['pemInput']);

                //检测余额是否充足
                if ($UserData['money'] < $conf['dl_money']) {
                    dies(-1, "余额不足，请充值！");
                }

                //开始创建反代理网站
                $p_data = GlobalHelper::GetKeyData($conf);
                $p_data['remark'] = "代理{$UserData['id']}的独立域名！";
                $p_data['proxy_type'] = "http";
                $p_data['proxy_pass'] = $conf['dl_proxy'];
                $p_data['domains'] = $Data['domainInput'];
                $p_data['proxy_host'] = '$' . "host";
                $Ret = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/create', $p_data);
                $Res = json_decode($Ret, true);
                if ($Res['status']) {
                    //保存域名配置
                    $Res = $DB->insert('primary_domain', [
                        'domain' => $Data['domainInput'],
                        'force_https' => $Data['forceSslInput'],
                        'key' => $Data['keyInput'],
                        'cert' => $Data['pemInput'],
                        'uid' => $UserData['id'],
                        'ssl' => $Data['sslInput']
                    ])->rowCount();
                    //开启成功，扣费
                    userBalanceOperation($UserData['id'], -$conf['dl_money']);
                    userlog('添加独立域名', "您添加了独立域名！域名：{$Data['domainInput']}", -$conf['dl_money'], $UserData['id']);

                    //设置独立规则
                    $p_data = GlobalHelper::GetKeyData($conf);
                    $p_data['site_name'] = $Data['domainInput'];
                    $p_data['proxy_path'] = "/";


                    //获取dl_proxy的端口号
                    // 解析URL获取端口号，处理包含http://的情况
                    $parsed_url = parse_url($conf['dl_proxy']);
                    $port = isset($parsed_url['port']) ? $parsed_url['port'] : (($parsed_url['scheme'] === 'https') ? 443 : 80);

                    $custom_conf = file_get_contents($_SERVER['DOCUMENT_ROOT'] . '/admin/assets/nginx.conf');


                    $custom_conf = replaceKeywords($custom_conf, [
                        '[dl_proxy]' => $conf['dl_proxy'],
                        '[port]' => $port
                    ]);

                    $p_data['custom_conf'] = $custom_conf;

                    $Ret = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/set_url_custom_conf', $p_data);
                    $Res = json_decode($Ret, true);
                    if ($Res['status']) {
                        //添加反向代理网站成功
                        if ($Data['sslInput'] == 1) {
                            //开启SSL
                            $p_data = GlobalHelper::GetKeyData($conf);
                            $p_data['site_name'] = $Data['domainInput'];
                            $p_data['key'] = $Data['keyInput'];
                            $p_data['csr'] = $Data['pemInput'];
                            $Res = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/set_ssl', $p_data);
                            $Res = json_decode($Res, true);
                            if ($Res['status']) {
                                if ($Data['forceSslInput'] == 1) {
                                    //开启强制SSL
                                    $p_data = GlobalHelper::GetKeyData($conf);
                                    $p_data['site_name'] = $Data['domainInput'];
                                    $p_data['force_https'] = 1;
                                    $Res = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/set_force_https', $p_data);
                                    $Res = json_decode($Res, true);
                                    if ($Res['status']) {
                                        dies(1, "添加成功");
                                    } else {
                                        $DB->update('primary_domain', ['force_https' => 0], ['domain' => $Data['domainInput'], 'uid' => $UserData['id']]);
                                        dies(1, '域名添加成功，但是强制SSL开启失败，原因：' . $Res['msg']);
                                    }
                                } else {
                                    dies(1, "添加成功");
                                }
                            } else {
                                $DB->update('primary_domain', ['ssl' => 0], ['domain' => $Data['domainInput'], 'uid' => $UserData['id']]);
                                dies(1, "域名添加成功，但是证书添加失败！原因：" . $Res['msg']);
                            }
                        } else {
                            dies(1, "添加成功");
                        }
                    } else {
                        $DB->update('primary_domain', ['ssl' => 0, 'force_https' => 0], ['domain' => $Data['domainInput'], 'uid' => $UserData['id']]);

                        dies(1, "域名添加成功，但是设置独立规则失败！原因：" . $Res['msg']);
                    }
                } else {
                    dies(-1, $Res['msg']);
                }
                break;
            case 'kaiqi_ssl':
                if ($conf['dl_code'] != 1) {
                    dies(-1, "方法不存在");
                }
                //用户是否已经到可以开通分站的等级
                if ($UserData['grade'] < $conf['sub_grade']) {
                    dies(-1, "您还未达到可以开通分站的等级！");
                }
                //开启SSL
                $Res = $DB->get('primary_domain', '*', ['domain' => $Data['domain'], 'uid' => $UserData['id']]);
                if (!$Res) {
                    dies(-1, "域名不存在！");
                }
                $p_data = GlobalHelper::GetKeyData($conf);
                $p_data['site_name'] = $Data['domain'];
                $p_data['ssl'] = 1;
                $p_data['key'] = $Data['key'];
                $p_data['csr'] = $Data['cert'];
                $Res = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/set_ssl', $p_data);
                $Res = json_decode($Res, true);
                if ($Res['status']) {
                    $DB->update('primary_domain', [
                        'ssl' => 1,
                        'key' => $Data['key'],
                        'cert' => $Data['cert']
                    ], ['domain' => $Data['domain'], 'uid' => $UserData['id']]);
                    userlog('开启SSL', "您开启了SSL！域名：{$Data['domain']}", 0, $UserData['id']);
                    dies(1, "开启成功");
                }
                dies(-1, "开启失败！原因：" . $Res['msg']);
                break;
            case 'guanbi_ssl':
                if ($conf['dl_code'] != 1) {
                    dies(-1, "方法不存在");
                }
                //用户是否已经到可以开通分站的等级
                if ($UserData['grade'] < $conf['sub_grade']) {
                    dies(-1, "您还未达到可以开通分站的等级！");
                }
                //关闭SSL
                $Res = $DB->get('primary_domain', '*', ['domain' => $Data['domain'], 'uid' => $UserData['id']]);
                if (!$Res) {
                    dies(-1, "域名不存在！");
                }
                $p_data = GlobalHelper::GetKeyData($conf);
                $p_data['site_name'] = $Data['domain'];
                $Res = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/close_ssl', $p_data);
                $Res = json_decode($Res, true);
                if ($Res['status']) {
                    $DB->update('primary_domain', ['ssl' => 0], ['domain' => $Data['domain'], 'uid' => $UserData['id']]);
                    userlog('关闭SSL', "您关闭了SSL！域名：{$Data['domain']}", 0, $UserData['id']);
                    dies(1, "关闭成功");
                }
                dies(-1, "关闭失败！原因：" . $Res['msg']);
                break;
            case 'save_force_https':
                if ($conf['dl_code'] != 1) {
                    dies(-1, "方法不存在");
                }
                //用户是否已经到可以开通分站的等级
                if ($UserData['grade'] < $conf['sub_grade']) {
                    dies(-1, "您还未达到可以开通分站的等级！");
                }
                //关闭/开启强制SSL
                //验证是否存在
                $Res = $DB->get('primary_domain', '*', ['domain' => $Data['domain'], 'uid' => $UserData['id']]);
                if (!$Res) {
                    dies(-1, "域名不存在！");
                }
                $p_data = GlobalHelper::GetKeyData($conf);
                $p_data['site_name'] = $Data['domain'];
                $p_data['force_https'] = $Data['force_https'];
                $Res = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/set_force_https', $p_data);
                $Res = json_decode($Res, true);
                if ($Res['status']) {
                    $DB->update('primary_domain', ['force_https' => $Data['force_https']], ['domain' => $Data['domain'], 'uid' => $UserData['id']]);
                    userlog($Data['force_https'] == 1 ? '开启强制SSL' : '关闭强制SSL', "您" . ($Data['force_https'] == 1 ? '开启' : '关闭') . "了强制SSL！域名：{$Data['domain']}", 0, $UserData['id']);
                    dies(1, "操作成功");
                }
                dies(-1, "操作失败！原因：" . $Res['msg']);
                break;
            case 'deletePrimaryDomain':
                if ($conf['dl_code'] != 1) {
                    dies(-1, "方法不存在");
                }
                //用户是否已经到可以开通分站的等级
                if ($UserData['grade'] < $conf['sub_grade']) {
                    dies(-1, "您还未达到可以开通分站的等级！");
                }
                $Res = $DB->get('primary_domain', '*', ['domain' => $Data['domain'], 'uid' => $UserData['id']]);
                if (!$Res) {
                    dies(-1, "域名不存在！");
                }

                //获取域名绑定列表
                $p_data = GlobalHelper::GetKeyData($conf);
                $p_data['search'] = $Data['domain'];
                $p_data['p'] = 1;
                $p_data['limit'] = 99;
                $Res = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/get_list', $p_data);
                $Res = json_decode($Res, true);
                if ($Res['status'] && count($Res['data']['data']) > 0) {
                    $p_data = GlobalHelper::GetKeyData($conf);
                    $p_data['site_name'] = $Data['domain'];
                    $p_data['id'] = $Res['data']['data'][0]['id'];
                    $p_data['remove_path'] = '1';
                    $Res = GlobalHelper::HttpPostCookie($conf['dl_url'] . '/mod/proxy/com/delete', $p_data);
                    $Res = json_decode($Res, true);
                    if ($Res['status']) {
                        $Res = $DB->delete('primary_domain', ['domain' => $Data['domain'], 'uid' => $UserData['id']]);
                        if ($Res) {
                            userlog('删除域名', "您删除了域名！域名：{$Data['domain']}", 0, $UserData['id']);
                            dies(1, "删除成功");
                        }
                        dies(-1, "删除失败");
                    }
                    dies(-1, "删除失败！原因：" . $Res['msg']);
                }
                break;
            case 'save_sub':
                if (empty($Data['prefix'])) {
                    dies(-1, "请输入域名前缀后再试！");
                }
                if (empty($Data['domain'])) {
                    dies(-1, "请选择域名主体后再试！");
                }
                $sub_domain_prefix = explode(",", $conf['sub_domain_prefix']);
                if (in_array($Data['prefix'], $sub_domain_prefix)) {
                    dies(-1, "此前缀({$Data['prefix']})不能使用，请换一个！");
                }

                if (count(explode(".", $Data['prefix'])) > 1) {
                    dies(-1, "请勿使用 . 符号！");
                }

                //是否绑定过
                if ($Data['prefix'] == $UserData['prefix'] && $Data['domain'] == $UserData['domain']) {
                    dies(-1, "没有修改过！");
                }

                $Us = $DB->get('user', '*', ['prefix' => $Data['prefix']]);
                if ($Us && $Us['id'] != $UserData['id']) {
                    dies(-1, "前缀({$Data['prefix']})已有人使用，请更换！");
                }

                if (!$conf['sub_price_code'] > 0) {
                    if ($UserData['money'] < $conf['sub_price']) {
                        dies(-1, "余额不足，请充值！");
                    } else {
                        if ($DB->get('user_log', '*', ['uid' => $UserData['id'], 'ext1' => '初次绑定域名'])) {
                            userlog('修改域名', "您修改了分站域名！域名前缀：{$Data['prefix']}", $conf['sub_price'], $UserData['id']);
                        } else {
                            userlog('初次绑定域名', "您初次绑定了分站域名！域名前缀：{$Data['prefix']}", $conf['sub_price'], $UserData['id']);
                        }
                        //扣费
                        userBalanceOperation($UserData['id'], -$conf['sub_price']);
                        $DB->update('user', ['domain' => $Data['domain'], 'prefix' => $Data['prefix']], ['id' => $UserData['id']]);
                    }
                } else {
                    //免费开通
                    if ($DB->get('user_log', '*', ['uid' => $UserData['id'], 'ext1' => '初次绑定域名'])) {
                        //第一次免费用过
                        if ($UserData['money'] < $conf['sub_price']) {
                            dies(-1, "余额不足，请充值！");
                        } else {
                            userlog('修改域名', "您修改了分站域名！域名前缀：{$Data['prefix']}", $conf['sub_price'], $UserData['id']);
                            //扣费
                            userBalanceOperation($UserData['id'], -$conf['sub_price']);
                            $DB->update('user', ['domain' => $Data['domain'], 'prefix' => $Data['prefix']], ['id' => $UserData['id']]);
                        }
                    } else {
                        userlog('初次绑定域名', "您初次绑定了分站域名！域名前缀：{$Data['prefix']}", 0, $UserData['id']);
                        $DB->update('user', ['domain' => $Data['domain'], 'prefix' => $Data['prefix']], ['id' => $UserData['id']]);
                    }
                }
                dies(1, "操作成功");
                break;
            case 'ConsumerRanking':
                $Res = $DB->query("SELECT
    uid,
    ABS(SUM(ABS(CAST(value AS DECIMAL(10,2))))) AS value
FROM
    sky_user_log
WHERE
    ext1 = '账户下单' and uid > 0
GROUP BY
    uid
ORDER BY
    value DESC
LIMIT 10;")->fetchAll(PDO::FETCH_ASSOC);

                $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);

                foreach ($Res as $key => $value) {
                    $grade = $DB->get('user', 'grade', ['id' => $value['uid']]);
                    if (count($Grade) > 0 && $grade > 0 && isset($Grade[$grade - 1])) {
                        $Res[$key]['grade'] = $Grade[$grade - 1]['name'];
                    } else {
                        $Res[$key]['grade'] = '无等级';
                    }

                    // 确保显示金额为正数
                    $Res[$key]['value'] = abs(floatval($Res[$key]['value']));
                }

                dier(['code' => 1, 'data' => $Res]);
                break;
            case 'getNoticeList':
                // 获取系统通知列表（用户）
                global $UserData, $userip;
                $page = isset($Data['page']) ? intval($Data['page']) : 1;
                $limit = isset($Data['limit']) ? intval($Data['limit']) : 20;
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

                $DB = SQL::DB();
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
            case 'getNoticeDetail':
                // 获取系统通知详情（用户）
                global $UserData, $userip;
                test(['id|e'], '', $Data);

                $Notice = $DB->get('system_notice', '*', ['id' => $Data['id'], 'status' => 1]);
                if (empty($Notice)) {
                    dies(-1, "通知不存在或已禁用！");
                }

                // 检查可见性
                $isLogin = !empty($UserData);
                $userGrade = $isLogin ? intval($UserData['grade']) : 0;
                $canView = false;

                if ($Notice['type'] == 4) {
                    $canView = true; // 全部可见
                } elseif ($Notice['type'] == 1 && !$isLogin) {
                    $canView = true; // 游客可见
                } elseif ($Notice['type'] == 2 && $isLogin) {
                    $canView = true; // 用户可见
                } elseif ($Notice['type'] == 3 && $isLogin && $userGrade > 0 && $userGrade >= $Notice['grade_id']) {
                    $canView = true; // 等级可见
                }

                if (!$canView) {
                    dies(-1, "您无权查看此通知！");
                }

                // 标记为已读
                $uid = $isLogin ? $UserData['id'] : 0;
                $isRead = false;

                if ($isLogin) {
                    $readRecord = $DB->get('system_notice_read', '*', [
                        'notice_id' => $Data['id'],
                        'uid' => $uid
                    ]);
                    if (empty($readRecord)) {
                        $DB->insert('system_notice_read', [
                            'notice_id' => $Data['id'],
                            'uid' => $uid,
                            'ip' => $userip,
                            'addtime' => $date
                        ]);
                        // 更新已读人数
                        $DB->query("UPDATE sky_system_notice SET read_count = read_count + 1 WHERE id = " . intval($Data['id']));
                    }
                    $isRead = true;
                } else {
                    $readRecord = $DB->get('system_notice_read', '*', [
                        'notice_id' => $Data['id'],
                        'uid' => 0,
                        'ip' => $userip
                    ]);
                    if (empty($readRecord)) {
                        $DB->insert('system_notice_read', [
                            'notice_id' => $Data['id'],
                            'uid' => 0,
                            'ip' => $userip,
                            'addtime' => $date
                        ]);
                        // 更新已读人数
                        $DB->query("UPDATE sky_system_notice SET read_count = read_count + 1 WHERE id = " . intval($Data['id']));
                    }
                    $isRead = true;
                }

                $Notice['is_read'] = $isRead ? 1 : 0;

                dier(['code' => 1, 'data' => $Notice]);
                break;
            case 'markNoticeRead':
                // 标记通知为已读
                global $UserData, $userip;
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
                        'ip' => $userip
                    ]);
                }

                if (empty($readRecord)) {
                    $DB->insert('system_notice_read', [
                        'notice_id' => $Data['id'],
                        'uid' => $uid,
                        'ip' => $userip,
                        'addtime' => $date
                    ]);
                    // 更新已读人数
                    $DB->query("UPDATE sky_system_notice SET read_count = read_count + 1 WHERE id = " . intval($Data['id']));
                    dies(1, "标记成功！");
                } else {
                    dies(1, "已标记为已读！");
                }
                break;
            case 'getUnreadNoticeCount':
                // 获取未读通知数量
                global $UserData, $userip;

                $where = ['status' => 1];

                $isLogin = !empty($UserData);
                $userGrade = $isLogin ? intval($UserData['grade']) : 0;

                // 构建可见性条件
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

                // 使用正确的 Medoo select 语法
                $allNotices = $DB->select('system_notice', ['id'], $where);

                // 确保返回的是数组
                if (!is_array($allNotices)) {
                    $allNotices = [];
                }

                $totalCount = count($allNotices);

                $uid = $isLogin ? $UserData['id'] : 0;
                $readCount = 0;

                foreach ($allNotices as $notice) {
                    if ($uid > 0) {
                        $readRecord = $DB->get('system_notice_read', '*', [
                            'notice_id' => $notice['id'],
                            'uid' => $uid
                        ]);
                    } else {
                        $readRecord = $DB->get('system_notice_read', '*', [
                            'notice_id' => $notice['id'],
                            'uid' => 0,
                            'ip' => $userip
                        ]);
                    }
                    if (!empty($readRecord)) {
                        $readCount++;
                    }
                }

                $unreadCount = $totalCount - $readCount;

                dier(['code' => 1, 'count' => $unreadCount, 'data' => [
                    'total' => $totalCount,
                    'read' => $readCount,
                    'unread' => $unreadCount
                ]]);
                break;
            case 'getNoticeUnreadCount':
                // 获取未读通知数量（别名，兼容前端调用）
                global $UserData, $userip;
                $DB = SQL::DB();

                $where = ['status' => 1];

                $isLogin = !empty($UserData);
                $userGrade = $isLogin ? intval($UserData['grade']) : 0;

                // 构建可见性条件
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

                // 使用正确的 Medoo select 语法
                $allNotices = $DB->select('system_notice', ['id'], $where);
                // 确保返回的是数组
                if (!is_array($allNotices)) {
                    $allNotices = [];
                }

                $totalCount = count($allNotices);

                $uid = $isLogin ? $UserData['id'] : 0;
                $readCount = 0;

                foreach ($allNotices as $notice) {
                    if ($uid > 0) {
                        $readRecord = $DB->get('system_notice_read', '*', [
                            'notice_id' => $notice['id'],
                            'uid' => $uid
                        ]);
                    } else {
                        $readRecord = $DB->get('system_notice_read', '*', [
                            'notice_id' => $notice['id'],
                            'uid' => 0,
                            'ip' => $userip
                        ]);
                    }
                    if (!empty($readRecord)) {
                        $readCount++;
                    }
                }

                $unreadCount = $totalCount - $readCount;

                dier(['code' => 1, 'count' => $unreadCount]);
                break;
            case 'markAllNoticeRead':
                // 标记所有通知为已读
                global $UserData, $userip, $date;

                $where = ['status' => 1];

                $isLogin = !empty($UserData);
                $userGrade = $isLogin ? intval($UserData['grade']) : 0;

                // 构建可见性条件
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

                // 使用正确的 Medoo select 语法
                $allNotices = $DB->select('system_notice', ['id'], $where);

                // 确保返回的是数组
                if (!is_array($allNotices)) {
                    $allNotices = [];
                }

                $uid = $isLogin ? $UserData['id'] : 0;
                $markedCount = 0;

                foreach ($allNotices as $notice) {
                    // 检查是否已读
                    $readRecord = null;
                    if ($uid > 0) {
                        $readRecord = $DB->get('system_notice_read', '*', [
                            'notice_id' => $notice['id'],
                            'uid' => $uid
                        ]);
                    } else {
                        $readRecord = $DB->get('system_notice_read', '*', [
                            'notice_id' => $notice['id'],
                            'uid' => 0,
                            'ip' => $userip
                        ]);
                    }

                    if (empty($readRecord)) {
                        $DB->insert('system_notice_read', [
                            'notice_id' => $notice['id'],
                            'uid' => $uid,
                            'ip' => $userip,
                            'addtime' => $date
                        ]);
                        // 更新已读人数
                        $DB->query("UPDATE sky_system_notice SET read_count = read_count + 1 WHERE id = " . intval($notice['id']));
                        $markedCount++;
                    }
                }

                dies(1, "已成功标记 {$markedCount} 条通知为已读！");
                break;
            case 'getWkData':
                test(['id|e'], '', $Data);
                $Res = $DB->get('order', '*', ['id' => $Data['id']]);

                $Data = json_decode($Res['data'], true);
                $Goods = $DB->get('goods', '*', ['id' => $Data['pt']]);
                $Res['cname'] = empty($Goods['name']) ? '商品不存在' : $Goods['name'];

                $Res['kcname'] = $Data['kcname'];
                $Res['school'] = $Data['school'];
                $Res['kcid'] = $Data['kcid'];
                $Res['pass'] = $Data['pass'];
                $Res['data'] = json_decode($Res['data'], true);
                $Res['value'] = json_decode($Res['value'], true);
                $Res['input'] = getGoodsInput($Goods);
                dier(['code' => 1, 'data' => $Res]);
                break;
            case 'recharge':
                $Res = $DB->get('money_token', '*', ['type' => 2, 'code' => [0, 2], 'token' => $Data['token']]);
                if (!$Res) {
                    dies(-1, "卡密不存在或已被使用！");
                }
                if ($UserData['money'] != null) {
                    userBalanceOperation($UserData['id'], +$Res['money']);
                } else {
                    userBalanceOperation($UserData['id'], +$Res['money']);
                }
                $DB->update('money_token', ['code' => 1], ['id' => $Res['id']]);
                tokenlog("卡密已被用户【" . $UserData['id'] . "】使用！充值前【" . $UserData['money'] . "】，充值后【" . ($UserData['money'] + $Res['money']) . "】", -$Res['money'], $Res['id']);
                userlog('卡密充值', "成功充值【$Res[money]】元！充值前【" . $UserData['money'] . "】，充值后【" . ($UserData['money'] + $Res['money']) . "】", +$Res['money'], $UserData['id']);
                dies(1, "成功充值【$Res[money]】元！充值前【" . $UserData['money'] . "】，充值后【" . ($UserData['money'] + $Res['money']) . "】");
                break;
            case 'transfer':
                // 余额转账功能
                test(['target_user|收款用户', 'amount|转账金额', 'password|登录密码'], '', $Data);

                // 验证转账金额
                if (!is_numeric($Data['amount']) || $Data['amount'] <= 0) {
                    dies(-1, "转账金额必须大于0！");
                }

                // 检查最小转账金额
                $minTransfer = isset($conf['min_transfer']) ? $conf['min_transfer'] : 1;
                if ($Data['amount'] < $minTransfer) {
                    dies(-1, "转账金额不能低于{$minTransfer}元！");
                }

                // 验证密码
                if (md5($Data['password']) != $UserData['password']) {
                    dies(-1, "登录密码验证失败！");
                }

                // 计算手续费
                $transferFeeRate = isset($conf['transfer_fee']) ? floatval($conf['transfer_fee']) : 0; // 手续费率
                $feeAmount = 0;
                if ($transferFeeRate > 0) {
                    $feeAmount = round($Data['amount'] * $transferFeeRate / 100, 2);
                }
                $totalDeduction = $Data['amount']; // 总扣除金额就是转账金额（手续费从转账金额中扣除）
                $actualAmount = $Data['amount'] - $feeAmount; // 对方实际到账金额

                // 检查余额是否充足
                if ($UserData['money'] < $totalDeduction) {
                    dies(-1, "余额不足！当前余额：{$UserData['money']}元，需要：{$totalDeduction}元");
                }

                // 查找收款用户
                $targetUser = null;
                if (is_numeric($Data['target_user'])) {
                    // 如果是纯数字，按用户ID查找
                    $targetUser = $DB->get('user', '*', ['id' => $Data['target_user']]);
                } else {
                    // 否则按用户名查找
                    $targetUser = $DB->get('user', '*', ['username' => $Data['target_user']]);
                }

                if (!$targetUser) {
                    dies(-1, "收款用户不存在！");
                }

                // 不能给自己转账
                if ($targetUser['id'] == $UserData['id']) {
                    dies(-1, "不能给自己转账！");
                }

                // 开始转账操作
                $DB->pdo->beginTransaction();
                try {
                    // 扣除转出方余额
                    userBalanceOperation($UserData['id'], -$totalDeduction);

                    // 增加收款方余额
                    userBalanceOperation($targetUser['id'], +$actualAmount);

                    // 记录转出方日志
                    userlog('余额转出', "向用户【{$targetUser['username']}】转账{$Data['amount']}元" .
                        ($feeAmount > 0 ? "，手续费{$feeAmount}元" : ""), -$totalDeduction, $UserData['id']);

                    // 记录收款方日志
                    userlog('余额转入', "用户【{$UserData['username']}】向您转账{$actualAmount}元", +$actualAmount, $targetUser['id']);

                    // 如果有手续费，记录平台收益
                    if ($feeAmount > 0) {
                        // 这里可以记录平台手续费收益，如果需要的话
                        // platformlog('转账手续费', "用户转账手续费收入", $feeAmount);
                    }

                    $DB->pdo->commit();

                    $msg = "转账成功！已向【{$targetUser['username']}】转账{$Data['amount']}元";
                    if ($feeAmount > 0) {
                        $msg .= "，手续费{$feeAmount}元，对方实际到账{$actualAmount}元";
                    }
                    dies(1, $msg);
                } catch (Exception $e) {
                    $DB->pdo->rollBack();
                    dies(-1, "转账失败：" . $e->getMessage());
                }
                break;
            case 'checkUser':
                // 检查用户是否存在（用于转账验证）
                test(['username|用户编号'], '', $Data);

                $user = null;
                $user = $DB->get('user', ['id', 'username'], ['id' => $Data['username']]);


                if ($user) {
                    dier(['code' => 1, 'data' => $user, 'msg' => '用户验证成功']);
                } else {
                    dies(-1, '用户不存在');
                }
                break;
            case 'getTransferHistory':
                // 获取转账记录
                $page = isset($Data['page']) ? intval($Data['page']) : 1;
                $size = isset($Data['size']) ? intval($Data['size']) : 10;
                $offset = ($page - 1) * $size;

                // 获取总数
                $total = $DB->count('user_log', [
                    'uid' => $UserData['id'],
                    'ext1' => ['余额转出', '余额转入']
                ]);

                // 获取分页数据
                $transferLogs = $DB->select('user_log', '*', [
                    'uid' => $UserData['id'],
                    'ext1' => ['余额转出', '余额转入'],
                    'ORDER' => ['id' => 'DESC'],
                    'LIMIT' => [$offset, $size]
                ]);

                dier(['code' => 1, 'data' => $transferLogs, 'total' => $total, 'page' => $page, 'size' => $size, 'transfer_fee' => (isset($conf['transfer_fee']) ? $conf['transfer_fee'] : 0)]);
                break;
            case 'SignData':
                dier(self::SignData());
                break;
            case 'inviteFun':
                //生成邀请码
                $code = true;
                do {
                    $id = generateRandomString();
                    if ($DB->count('user', ['invite_code' => $id]) == 0) {
                        $code = false;
                    }
                } while ($code);
                $DB->update('user', ['invite_code' => $id], ['id' => $UserData['id']]);
                dies(1, "操作成功");
                break;
            case 'getInviteOrderCode':
                //获取邀请下单码
                $inviteCode = $DB->get('user', 'invite_code', ['id' => $UserData['id']]);

                // 获取配置状态
                $inviteCommissionEnabled = (isset($conf['invite_commission_switch']) ? $conf['invite_commission_switch'] : 0);
                $inviteRegisterEnabled = (isset($conf['is_reg']) ? $conf['is_reg'] : 0);

                // 根据配置生成提示信息
                $message = '';
                $scenario = '';

                if ($inviteCommissionEnabled && $inviteRegisterEnabled) {
                    // 场景1：双模式
                    $scenario = 'both';
                    $message = '分享链接可发展下级用户或直接下单，双倍赚取推广收益';
                } elseif ($inviteCommissionEnabled && !$inviteRegisterEnabled) {
                    // 场景3：仅开启返佣
                    $scenario = 'commission_only';
                    $message = '分享链接邀请用户直接下单，赚取推广收益';
                } elseif (!$inviteCommissionEnabled && $inviteRegisterEnabled) {
                    // 场景2：仅开启邀请注册
                    $scenario = 'register_only';
                    $message = '分享链接发展下级用户，获得推广收益';
                } else {
                    // 场景4：均未开启
                    $scenario = 'none';
                    $message = '邀请功能未开启';
                }

                dier([
                    'code' => 1,
                    'data' => [
                        'invite_order_code' => $inviteCode,
                        'invite_commission_enabled' => $inviteCommissionEnabled,
                        'invite_register_enabled' => $inviteRegisterEnabled,
                        'scenario' => $scenario,
                        'message' => $message
                    ]
                ]);
                break;
            case 'getInviteOrderList':
                //获取邀请提成日志列表
                $page = isset($Data['page']) ? intval($Data['page']) : 1;
                $size = isset($Data['size']) ? intval($Data['size']) : 10;
                $offset = ($page - 1) * $size;

                // 查询邀请提成日志
                $SQL = [
                    'uid' => $UserData['id'],
                    'ext1' => ['邀请提成', '下级提成'],
                    'ORDER' => ['id' => 'DESC'],
                    'LIMIT' => [$offset, $size]
                ];

                $logList = $DB->select('user_log', '*', $SQL);

                // 获取总数
                $total = $DB->count('user_log', [
                    'uid' => $UserData['id'],
                    'ext1' => ['邀请提成', '下级提成']
                ]);

                // 获取配置状态
                $inviteCommissionEnabled = (isset($conf['invite_commission_switch']) ? $conf['invite_commission_switch'] : 0);
                $inviteRegisterEnabled = (isset($conf['is_reg']) ? $conf['is_reg'] : 0);

                dier([
                    'code' => 1,
                    'data' => $logList,
                    'count' => $total,
                    'config' => [
                        'invite_commission_enabled' => $inviteCommissionEnabled,
                        'invite_register_enabled' => $inviteRegisterEnabled
                    ]
                ]);
                break;
            case 'getVsCode':
                login_data::getVsCode("zhuce");
                break;
            case 'qiandao2':
                login_data::getVsCode("qiandao");
                break;
            case 'qiandao':
                if ($conf['qd_code'] == 0) {
                    dies(-1, "签到功能已关闭！");
                }

                if ($DB->get('user_log', '*', ['ext1' => '用户签到', 'uid' => $UserData['id'], 'addtime[~]' => date('Y-m-d')])) {
                    dies(-1, "您今天已经签到过了！");
                }

                if (empty($Data['code'])) {
                    dies(-1, "请输入验证码！");
                }
                if (login_data::getSignCode("qiandao", $Data['code'])) {
                    dies(-1, "验证码错误");
                }

                //随机生成数字
                $qd_val = explode("-", $conf['qd_val']);
                $num = mt_rand($qd_val[0] * 100, $qd_val[1] * 100) / 100;
                $num = round($num, 2);
                userBalanceOperation($UserData['id'], +$num);
                userlog('用户签到', "签到成功，获得{$num}元！", +$num, $UserData['id']);
                dies(1, "签到成功，获得{$num}元！");
                break;
            case 'upass':
                if ($UserData['password'] != md5($Data['oldPassword'])) {
                    dies(-1, "原密码错误！");
                }
                $DB->update('user', ['password' => md5($Data['newPassword'])], ['id' => $UserData['id']]);
                setcookie(md5('USERKEY' . href()), '', time() + 3600 * 24 * 30, '/');
                dies(1, "修改成功，请重新登录！");
                break;
            case 'SetUserData':
                if (!empty($Data['pwd'])) {
                    $SQL['password'] = md5($Data['pwd']);
                }
                if ($UserData['qq'] != $Data['qq']) {
                    $Us = $DB->get('user', '*', ['qq' => $Data['qq']]);
                    if ($Us && $Us['id'] != $UserData['id']) {
                        dies(-1, "QQ号已被使用！");
                    }
                }
                $SQL['qq'] = $Data['qq'];
                $SQL['wx'] = $Data['wx'];
                $SQL['ip'] = $Data['ip'];
                $DB->update('user', $SQL, ['id' => $UserData['id']]);
                if (!empty(($SQL['password']))) {
                    setcookie(md5('USERKEY' . href()), '', time() + 3600 * 24 * 30, '/');
                }
                dies(1, "修改成功！");
                break;
            case 'OrderAll':
                $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
                $SQL = ['uid' => $UserData['id']];
                if (!empty($Data['name'])) {
                    $SQL['username[~]'] = $Data['name'];
                }
                $Count = $DB->count('order', $SQL);
                $SQL['ORDER'] = ['id' => 'DESC'];
                $SQL['LIMIT'] = [$Data['page'], $Data['size']];
                $Res = $DB->select('order', '*', $SQL);
                foreach ($Res as $key => $value) {
                    $Res[$key]['data'] = json_decode($value['data'], true);

                    // 获取商品信息以获取input字段
                    $Goods = $DB->get('goods', '*', ['id' => $value['pt']]);
                    if ($Goods) {
                        $Res[$key]['input'] = getGoodsInput($Goods);
                        $Res[$key]['value'] = json_decode($value['value'], true);
                    } else {
                        $Res[$key]['input'] = [];
                        $Res[$key]['value'] = [];
                    }
                }
                dier(['count' => $Count, 'data' => $Res, 'code' => 1]);
                break;
            case 'OrderAll_fz':
                if (!$UserData['sub_data']) {
                    dies(-1, "请先开通分站！");
                }
                $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
                if (!empty($Data['name'])) {
                    $SQL['username[~]'] = $Data['name'];
                }
                $SQL['status'] = 1;



                $Fz = login_data::isFz();
                if ($Fz) {
                    $SQL['mid'] = $UserData['id'];
                }



                $Count = $DB->count('order', $SQL);
                $SQL['ORDER'] = ['id' => 'DESC'];
                $SQL['LIMIT'] = [$Data['page'], $Data['size']];
                $Res = $DB->select('order', '*', $SQL);
                foreach ($Res as $key => $value) {
                    $Goods = $DB->get('goods', '*', ['id' => $value['pt']]);
                    $Res[$key]['name'] = $Goods['name'];
                    if (empty($value['uid'])) {
                        $Res[$key]['uid'] = '游客';
                    }
                    $Res[$key]['data'] = json_decode($value['data'], true);
                }
                dier(['count' => $Count, 'data' => $Res, 'code' => 1]);
                break;
            case 'tuichu':
                if (!$UserData) {
                    dies(-1, "请登录后操作！");
                }
                setcookie(md5('USERKEY' . href()), '', time() - 3600, '/');
                dies(1, "退出成功！");
                break;
            case 'getLoginImage':
                login_data::getVsCode("login");
                break;
            case 'login':
                if (empty($Data['code'])) {
                    dies(-1, "请输入验证码！");
                }
                if ($UserData) {
                    dies(-1, "您已经登录了！");
                }
                if (empty($Data['username']) || empty($Data['password'])) {
                    dies(-1, "请输入账号密码！");
                }

                if (login_data::getSignCode("login", $Data['code'])) {
                    dies(-1, "验证码错误");
                }

                $loginCtx = [
                    'username' => $Data['username'],
                    'ip' => userip(),
                ];
                if (function_exists('plugin_fire') && !plugin_fire('user.login.before', $loginCtx)) {
                    dies(-1, plugin_abort_msg($loginCtx, '登录被插件拦截'));
                }

                $UserData = $DB->get('user', '*', ['username' => $Data['username'], 'password' => md5($Data['password'])]);
                if (!$UserData) {
                    dies(-1, "账号或密码错误！");
                }
                setcookie(md5('USERKEY' . href()), GlobalHelper::xiaochu_en($UserData['username'] . '|' . $UserData['password']), time() + 3600 * 24 * 30, '/');
                $Msg = '您在IP [ ' . userip() . ' ] 成功登录了账号！如果非本人登录请及时修改密码！';
                if (!empty($UserData['wx'])) {
                    wxpush($UserData['wx'], '用户登陆通知', $Msg);
                }
                userlog('用户登陆', $Msg, 0, $UserData['id']);
                if (function_exists('plugin_fire')) {
                    $loginAfterCtx = [
                        'user_id' => (int)$UserData['id'],
                        'username' => $UserData['username'],
                        'ip' => userip(),
                    ];
                    plugin_fire('user.login.after', $loginAfterCtx);
                }
                dies(1, "登录成功！");
                break;
            case 'get_template':
                if (!$UserData['sub_data']) {
                    dies(-1, "请先开通分站！");
                }
                $directories = [];
                $files = [];
                $dir = $_SERVER['DOCUMENT_ROOT'] . "/template";
                if (is_dir($dir)) {
                    $items = scandir($dir);
                    foreach ($items as $item) {
                        if ($item !== '.' && $item !== '..') {
                            $path = $dir . DIRECTORY_SEPARATOR . $item;
                            if (is_dir($path)) {
                                //读取文件内容
                                $Res = file_get_contents($path . '/conf.json');
                                $Res = json_decode($Res, true);
                                $Res['path'] = "api.php?act=app&key=" . $Res['key'];
                                $directories[] = $Res;
                            }
                        }
                    }
                }

                $dir2 = $_SERVER['DOCUMENT_ROOT'] . "/user/template";
                if (is_dir($dir2)) {
                    $items2 = scandir($dir2);
                    foreach ($items2 as $item2) {
                        if ($item2 !== '.' && $item2 !== '..') {
                            $path2 = $dir2 . DIRECTORY_SEPARATOR . $item2;
                            if (is_dir($path2)) {
                                //读取文件内容
                                $Res2 = file_get_contents($path2 . '/conf.json');
                                $Res2 = json_decode($Res2, true);
                                $Res2['path'] = "api.php?act=app&key=" . $Res['key'];
                                $files[] = $Res2;
                            }
                        }
                    }
                }
                dier([
                    'code' => 1,
                    'home' => $directories,
                    'user' => $files,
                    'conf' => [
                        'pc_view' => (isset($UserData['sub_data']['pc_view']) ? $UserData['sub_data']['pc_view'] : 'default'),
                        'view' => (isset($UserData['sub_data']['view']) ? $UserData['sub_data']['view'] : 'default'),
                        'us_pc_view' => (isset($UserData['sub_data']['us_pc_view']) ? $UserData['sub_data']['us_pc_view'] : 'default'),
                        'us_view' => (isset($UserData['sub_data']['us_view']) ? $UserData['sub_data']['us_view'] : 'default')
                    ]
                ]);
                break;
            case 'set_template':
                if (!$UserData['sub_data']) {
                    dies(-1, "请先开通分站！");
                }
                $UserData['sub_data'][$Data['type']] = $Data['view'];
                $DB->update('user', ['sub_data[JSON]' => $UserData['sub_data']], ['id' => $UserData['id']]);
                dies(1, "设置成功");
                break;

            // 支付接口管理相关接口
            case 'getUserPayments':
                $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
                $SQL = ['uid' => $UserData['id']];
                if (class_exists('EpayPay')) {
                    EpayPay::purgeForeignChannels($UserData['id']);
                }
                if (!empty($Data['name'])) {
                    $SQL['payType[~]'] = $Data['name'];
                }
                $Count = $DB->count('payment_interface', $SQL);
                $SQL['ORDER'] = ['id' => 'DESC'];
                $SQL['LIMIT'] = [$Data['page'], $Data['size']];
                $Res = $DB->select('payment_interface', '*', $SQL);
                if (is_array($Res) && class_exists('EpayPay')) {
                    foreach ($Res as $i => $row) {
                        $Res[$i] = EpayPay::maskChannelRow($row);
                    }
                }
                dier(['code' => 1, 'count' => $Count, 'data' => $Res]);
                break;

            case 'savePayment':
                unset($Data['act']);
                if (empty($Data['payType'])) {
                    dies(-1, "请选择支付方式");
                }
                if (empty($Data['partner'])) {
                    dies(-1, "请填写商户号");
                }
                if (empty($Data['apiurl'])) {
                    dies(-1, "请填写支付接口地址");
                }

                $isEdit = !empty($Data['id']);
                $old = [];
                if ($isEdit) {
                    $old = $DB->get('payment_interface', '*', ['id' => $Data['id'], 'uid' => $UserData['id']]) ?: [];
                }
                if (class_exists('EpayPay')) {
                    $Data = EpayPay::sanitizeSave($Data, $isEdit, $old);
                }
                $Data['uid'] = $UserData['id'];

                if (empty($Data['id'])) {
                    $Data['addtime'] = date('Y-m-d H:i:s');
                    $DB->insert('payment_interface', $Data);
                    dies(1, "添加成功");
                } else {
                    $id = $Data['id'];
                    unset($Data['id']);
                    $DB->update('payment_interface', $Data, ['id' => $id, 'uid' => $UserData['id']]);
                    dies(1, "修改成功");
                }
                break;

            case 'deletePayment':
                $Res = $DB->delete('payment_interface', ['id' => $Data['id'], 'uid' => $UserData['id']]);
                if ($Res) {
                    dies(1, "删除成功");
                } else {
                    dies(-1, "删除失败");
                }
                break;

            case 'deletePayments':
                if (empty($Data['ids']) || !is_array($Data['ids'])) {
                    dies(-1, "请选择要删除的数据");
                }
                $count = 0;
                foreach ($Data['ids'] as $id) {
                    $res = $DB->delete('payment_interface', ['id' => $id, 'uid' => $UserData['id']]);
                    if ($res)
                        $count++;
                }
                dies(1, "成功删除{$count}条数据");
                break;

            case 'togglePaymentStatus':
                $Res = $DB->update('payment_interface', ['code' => $Data['code']], ['id' => $Data['id'], 'uid' => $UserData['id']]);
                if ($Res) {
                    dies(1, $Data['code'] == 1 ? "启用成功" : "禁用成功");
                } else {
                    dies(-1, "操作失败");
                }
                break;

            case 'getDomainCname':
                test(['domain|e'], '', $Data);

                // 验证域名格式
                if (!filter_var($Data['domain'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                    dies(-1, "域名格式不正确");
                }

                // 获取域名的CNAME解析记录
                $cnameRecord = self::getCnameRecord($Data['domain']);

                if ($cnameRecord === false) {
                    dies(-1, "无法获取域名CNAME解析记录，请检查域名是否正确");
                }

                dier([
                    'code' => 1,
                    'data' => [
                        'domain' => $Data['domain'],
                        'cname' => $cnameRecord,
                        'message' => $cnameRecord ? "域名已正确解析到：{$cnameRecord}" : "域名未设置CNAME解析"
                    ]
                ]);
                break;

            case 'checkDomainCname':
                test(['domain|e', 'target|e'], '', $Data);

                // 验证域名格式
                if (!filter_var($Data['domain'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                    dies(-1, "域名格式不正确");
                }

                // 获取域名的CNAME解析记录
                $cnameRecord = self::getCnameRecord($Data['domain']);

                if ($cnameRecord === false) {
                    dies(-1, "无法获取域名CNAME解析记录");
                }

                // 检查CNAME是否正确指向
                $isCorrect = ($cnameRecord && strpos($cnameRecord, $Data['target']) !== false);

                dier([
                    'code' => 1,
                    'data' => [
                        'domain' => $Data['domain'],
                        'current_cname' => $cnameRecord,
                        'target_cname' => $Data['target'],
                        'is_correct' => $isCorrect,
                        'message' => $isCorrect ? "域名CNAME解析正确" : "域名CNAME解析不正确，请检查DNS设置"
                    ]
                ]);
                break;
            case 'onlineRecharge':
                //检测支付方式是否开启

                if ($Data['type'] == 1) {
                    // 验证充值金额
                    $amount = floatval($Data['amount']);
                    $min_recharge = isset($conf['min_recharge']) ? floatval($conf['min_recharge']) : 0;
                    $max_recharge = isset($conf['max_recharge']) ? floatval($conf['max_recharge']) : 0;

                    if ($amount <= 0) {
                        dies(-1, "充值金额必须大于0");
                    }
                    if ($min_recharge > 0 && $amount < $min_recharge) {
                        dies(-1, "充值金额不能低于最低充值金额：" . $min_recharge . "元");
                    }
                    if ($max_recharge > 0 && $amount > $max_recharge) {
                        dies(-1, "充值金额不能超过最高充值金额：" . $max_recharge . "元");
                    }

                    $conf['recharge_type'] = json_decode($conf['recharge_type'], true);
                    if (!in_array($Data['pay_type'], $conf['recharge_type'])) {
                        dies(-1, "支付方式不存在");
                    }
                    $PayRes = getPayList($Data['pay_type']);
                    if (!$PayRes) {
                        dies(-1, "支付方式不存在");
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
                    $order_no = date('YmdHis') . time();

                    //创建订单
                    $DB->insert(
                        'pay_money',
                        [
                            'out_trade_no' => $order_no,
                            'code' => 0,
                            'pid' => $PayRes['id'],
                            'type' => $Data['pay_type'],
                            'money' => $Data['amount'],
                            'uid' => $UserData['id'],
                            'addtime' => date('Y-m-d H:i:s')
                        ]
                    );
                    dier(['code' => 1, 'data' => ['pay_url' => href(2) . '/user/api.php?act=onlineRecharge&type=2&out_trade_no=' . $order_no]]);
                } else {
                    $PayData = $DB->get('pay_money', '*', ['out_trade_no' => $Data['out_trade_no']]);
                    if (!$PayData) {
                        dies(-1, "订单不存在");
                    }

                    $PayRes = $DB->get('payment_interface', '*', ['id' => $PayData['pid']]);
                    if (!$PayRes) {
                        dies(-1, "支付方式不存在");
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
                    createPay(
                        [
                            'price' => $PayData['money'],
                            'data' => [
                                'pay' => $PayData['type']
                            ]
                        ], $Data['out_trade_no'],
                        "{$UserData['id']} 在线充值",
                        is_https(false) . $_SERVER['HTTP_HOST'] . '/api.php?act=onlineRecharge',
                        is_https(false) . $_SERVER['HTTP_HOST'] . '/api.php?act=onlineRechargeSync'
                    );
                }

                break;

            // 获取商品列表及调价信息
            case 'getPriceAdjustGoodsList':
                // 检查是否是分站长
                $isFz = login_data::isFz();
                if (!$isFz) {
                    dies(-1, '权限不足！只有分站长才能使用调价功能');
                }

                // 获取搜索关键词和分页参数
                $keyword = isset($Data['keyword']) ? trim($Data['keyword']) : '';
                $page = isset($Data['page']) ? max(1, intval($Data['page'])) : 1;
                $limit = isset($Data['limit']) ? max(1, min(100, intval($Data['limit']))) : 20;
                $offset = ($page - 1) * $limit;

                // 获取需要过滤的下架商品ID列表
                $delistedGoodsIds = [];

                // 1. 检查上级分站是否下架了商品
                if (!empty($UserData['up']) && $UserData['up'] > 0) {
                    $parentUser = $DB->get('user', '*', ['id' => $UserData['up']]);
                    if ($parentUser && !empty($parentUser['sub_data'])) {
                        $parentSubData = json_decode($parentUser['sub_data'], true);
                        if (isset($parentSubData['delisted_product'])) {
                            foreach ($parentSubData['delisted_product'] as $key => $value) {
                                // 键格式：gid_商品ID，值：1=上架，其他=下架
                                if (strpos($key, 'gid_') === 0 && $value != 1) {
                                    $goodsId = intval(str_replace('gid_', '', $key));
                                    if ($goodsId > 0) {
                                        $delistedGoodsIds[] = $goodsId;
                                    }
                                }
                            }
                        }
                    }
                }

                // 构建基础查询条件
                $baseWhere = [];
                if (!empty($keyword)) {
                    // 搜索商品名称或ID
                    $baseWhere['OR'] = [
                        'name[~]' => $keyword,
                        'id' => $keyword
                    ];
                }
                // 1. 过滤管理员下架的商品
                $baseWhere['code'] = 1;

                // 2. 过滤上级分站下架的商品
                if (!empty($delistedGoodsIds)) {
                    $baseWhere['id[!]'] = $delistedGoodsIds;
                }

                // 统计总数
                $totalCount = $DB->count('goods', '*', $baseWhere);

                // 构建分页查询条件
                $where = $baseWhere;
                $where['ORDER'] = ['id' => 'DESC'];
                $where['LIMIT'] = [$offset, $limit];

                // 获取商品列表（带搜索条件和分页）
                $goodsList = $DB->select('goods', '*', $where);

                // 获取当前分站长的所有调价记录
                $adjustRecords = $DB->select('fz_price_adjust', '*', [
                    'user_id' => $UserData['id']
                ]);


                // 将调价记录转换为以商品ID为键的数组，方便查找
                $adjustMap = [];
                foreach ($adjustRecords as $record) {
                    $adjustMap[$record['goods_id']] = $record;
                }

                // 获取上级的调价记录（如果有上级）
                $parentAdjustMap = [];
                if (!empty($UserData['up']) && $UserData['up'] > 0) {
                    $parentAdjustRecords = $DB->select('fz_price_adjust', '*', [
                        'user_id' => $UserData['up']
                    ]);
                    foreach ($parentAdjustRecords as $record) {
                        $parentAdjustMap[$record['goods_id']] = $record;
                    }
                }

                // 为每个商品计算游客价格、我的成本和最终售价
                $processedGoodsList = [];
                foreach ($goodsList as $goods) {
                    // 基础订单数据
                    $orderData = ['kcname' => '123'];

                    // 计算我的原价和成本（逻辑：如果有上级，成本=上级售价；如果没有上级，成本=主站游客价格）
                    if (!empty($UserData['up']) && $UserData['up'] > 0) {
                        // 有上级：成本 = 上级的售价（包含上级的所有调价）
                        $parentUser = $DB->get('user', '*', ['id' => $UserData['up']]);
                        if ($parentUser) {
                            $costPrice = getUserGoodsSalePrice($goods['id'], $orderData, $parentUser, false);
                        } else {
                            // 获取不到上级信息，使用主站游客价格
                            $costPrice = getUserGoodsCost($goods['id'], $orderData, false, false);
                        }
                    } else {
                        // 没有上级：成本 = 主站游客价格（基础价格 + 全局加价）
                        $costPrice = getUserGoodsCost($goods['id'], $orderData, false, false);
                    }

                    // 原价和成本应该是一样的（都是上级售价或主站游客价格）
                    $originalCostPrice = $costPrice;
                    $originalCost = $costPrice;

                    $adjustInfo = null;
                    if (isset($adjustMap[$goods['id']])) {
                        $adjustInfo = $adjustMap[$goods['id']];
                    }

                    // 计算最终售价（基于原价进行调价，原价可能是上级调价后的价格）
                    $finalPrice = $costPrice;
                    if ($adjustInfo) {
                        $adjustValue = floatval($adjustInfo['adjust_value']);
                        if ($adjustInfo['operation_type'] == 1) {
                            // 涨价
                            if ($adjustInfo['adjust_type'] == 1) {
                                // 百分比涨价
                                $finalPrice = $costPrice * (1 + $adjustValue / 100);
                            } else {
                                // 固定值涨价
                                $finalPrice = $costPrice + $adjustValue;
                            }
                        } else {
                            // 降价
                            if ($adjustInfo['adjust_type'] == 1) {
                                // 百分比降价
                                $finalPrice = $costPrice * (1 - $adjustValue / 100);
                            } else {
                                // 固定值降价
                                $finalPrice = $costPrice - $adjustValue;
                            }
                        }
                        if ($finalPrice < 0) $finalPrice = 0;
                    }

                    // 获取商品的下架状态（sub_data已经是数组格式）
                    $subData = (isset($UserData['sub_data']) ? $UserData['sub_data'] : []);
                    $delistedProduct = isset($subData['delisted_product']) ? $subData['delisted_product'] : [];
                    $goodsKey = 'gid_' . $goods['id'];
                    $isListed = isset($delistedProduct[$goodsKey]) ? ($delistedProduct[$goodsKey] == 1) : true;  // 默认上架

                    $processedGoodsList[] = [
                        'id' => $goods['id'],
                        'name' => $goods['name'],
                        'cost_price' => $costPrice,  // 原价：上级调价后的价格（如果有上级调价），否则为游客价格（如果新原价低于原有原价，则保持原有原价不变）
                        'my_cost' => $originalCost,  // 我的成本：上级改价后的价格 - 等级折扣（如果新成本低于原有成本，则保持原有成本不变）
                        'adjust_info' => $adjustInfo,
                        'final_price' => $finalPrice,  // 调价后价格 = 原价 + 当前用户的涨价/降价
                        'is_listed' => $isListed  // 上架状态：true=上架，false=下架
                    ];
                }

                // 统计信息（使用全局统计，不受分页影响）
                $totalGoods = $DB->count('goods', '*', []); // 所有商品总数
                $adjusted = count($adjustRecords);
                $increased = $DB->count('fz_price_adjust', '*', [
                    'user_id' => $UserData['id'],
                    'operation_type' => 1
                ]);
                $decreased = $DB->count('fz_price_adjust', '*', [
                    'user_id' => $UserData['id'],
                    'operation_type' => 2
                ]);

                dier(['code' => 1, 'data' => [
                    'goods_list' => $processedGoodsList,
                    'statistics' => [
                        'total' => $totalGoods,
                        'adjusted' => $adjusted,
                        'increased' => $increased,
                        'decreased' => $decreased
                    ],
                    'pagination' => [
                        'total' => $totalCount,      // 搜索结果总数
                        'page' => $page,              // 当前页
                        'limit' => $limit,            // 每页数量
                        'total_pages' => ceil($totalCount / $limit)  // 总页数
                    ]
                ]]);


                break;

            // 保存单个商品调价
            case 'savePriceAdjust':
                $isFz = login_data::isFz();
                if (!$isFz) {
                    dies(-1, '权限不足！只有分站长才能使用调价功能');
                }

                if (empty($Data['goods_id'])) {
                    dies(-1, '商品ID不能为空');
                }
                if (!isset($Data['operation_type']) || !in_array($Data['operation_type'], [1, 2])) {
                    dies(-1, '操作方式参数错误');
                }
                if (!isset($Data['adjust_type']) || !in_array($Data['adjust_type'], [1, 2])) {
                    dies(-1, '调价类型参数错误');
                }
                if (empty($Data['adjust_value']) || floatval($Data['adjust_value']) <= 0) {
                    dies(-1, '调价数值必须大于0');
                }

                // 检查商品是否存在
                $goods = $DB->get('goods', '*', ['id' => $Data['goods_id']]);
                if (!$goods) {
                    dies(-1, '商品不存在');
                }

                // 如果是降价，检查降价后价格是否会低于0
                if (intval($Data['operation_type']) == 2) {
                    // 计算游客价格（原价）
                    $visitorPrice = calculatePrice($goods, ['kcname' => '123'], $conf, false, true, false);
                    $adjustValue = floatval($Data['adjust_value']);
                    $finalPrice = $visitorPrice;

                    if (intval($Data['adjust_type']) == 1) {
                        // 百分比降价
                        $finalPrice = $visitorPrice * (1 - $adjustValue / 100);
                    } else {
                        // 固定值降价
                        $finalPrice = $visitorPrice - $adjustValue;
                    }

                    if ($finalPrice < 0) {
                        dies(-1, '降价后的价格不能低于 ¥0.00，请调整降价幅度！');
                    }
                }

                // 检查是否已有调价记录
                $existingRecord = $DB->get('fz_price_adjust', 'id', [
                    'user_id' => $UserData['id'],
                    'goods_id' => $Data['goods_id']
                ]);

                $adjustData = [
                    'user_id' => $UserData['id'],
                    'goods_id' => $Data['goods_id'],
                    'adjust_value' => floatval($Data['adjust_value']),
                    'adjust_type' => intval($Data['adjust_type']),
                    'operation_type' => intval($Data['operation_type'])
                ];

                if ($existingRecord) {
                    // 更新
                    $DB->update('fz_price_adjust', $adjustData, [
                        'user_id' => $UserData['id'],
                        'goods_id' => $Data['goods_id']
                    ]);
                } else {
                    // 插入
                    $DB->insert('fz_price_adjust', $adjustData);
                }

                dies(1, '调价成功');
                break;

            // 批量保存调价
            case 'batchSavePriceAdjust':
                $isFz = login_data::isFz();
                if (!$isFz) {
                    dies(-1, '权限不足！只有分站长才能使用调价功能');
                }

                if (empty($Data['goods_ids']) || !is_array($Data['goods_ids'])) {
                    dies(-1, '请选择要调价的商品');
                }
                if (!isset($Data['operation_type']) || !in_array($Data['operation_type'], [1, 2])) {
                    dies(-1, '操作方式参数错误');
                }
                if (!isset($Data['adjust_type']) || !in_array($Data['adjust_type'], [1, 2])) {
                    dies(-1, '调价类型参数错误');
                }
                if (empty($Data['adjust_value']) || floatval($Data['adjust_value']) <= 0) {
                    dies(-1, '调价数值必须大于0');
                }

                $successCount = 0;
                foreach ($Data['goods_ids'] as $goodsId) {
                    // 检查商品是否存在
                    $goods = $DB->get('goods', '*', ['id' => $goodsId]);
                    if (!$goods) {
                        continue;
                    }

                    // 如果是降价，检查降价后价格是否会低于0
                    if (intval($Data['operation_type']) == 2) {
                        // 计算游客价格（原价）
                        $visitorPrice = calculatePrice($goods, ['kcname' => '123'], $conf, false, true, false);
                        $adjustValue = floatval($Data['adjust_value']);
                        $finalPrice = $visitorPrice;

                        if (intval($Data['adjust_type']) == 1) {
                            // 百分比降价
                            $finalPrice = $visitorPrice * (1 - $adjustValue / 100);
                        } else {
                            // 固定值降价
                            $finalPrice = $visitorPrice - $adjustValue;
                        }

                        // 如果降价后价格低于0，跳过该商品
                        if ($finalPrice < 0) {
                            continue;
                        }
                    }

                    // 检查是否已有调价记录
                    $existingRecord = $DB->get('fz_price_adjust', 'id', [
                        'user_id' => $UserData['id'],
                        'goods_id' => $goodsId
                    ]);

                    $adjustData = [
                        'user_id' => $UserData['id'],
                        'goods_id' => $goodsId,
                        'adjust_value' => floatval($Data['adjust_value']),
                        'adjust_type' => intval($Data['adjust_type']),
                        'operation_type' => intval($Data['operation_type'])
                    ];

                    if ($existingRecord) {
                        $DB->update('fz_price_adjust', $adjustData, [
                            'user_id' => $UserData['id'],
                            'goods_id' => $goodsId
                        ]);
                    } else {
                        $DB->insert('fz_price_adjust', $adjustData);
                    }

                    $successCount++;
                }

                dies(1, "成功调价{$successCount}个商品");
                break;

            // 重置指定商品调价
            case 'resetPriceAdjust':
                $isFz = login_data::isFz();
                if (!$isFz) {
                    dies(-1, '权限不足！只有分站长才能使用调价功能');
                }

                if (empty($Data['goods_ids']) || !is_array($Data['goods_ids'])) {
                    dies(-1, '请选择要重置的商品');
                }

                $DB->delete('fz_price_adjust', [
                    'user_id' => $UserData['id'],
                    'goods_id' => $Data['goods_ids']
                ]);

                dies(1, '重置成功');
                break;

            // 重置所有调价
            case 'resetAllPriceAdjust':
                $isFz = login_data::isFz();
                if (!$isFz) {
                    dies(-1, '权限不足！只有分站长才能使用调价功能');
                }

                $count = $DB->delete('fz_price_adjust', [
                    'user_id' => $UserData['id']
                ]);

                dies(1, "已重置{$count}条调价记录");
                break;

            default:
                dies(-1, "接口不存在");
                break;
        }
    }
    private static function userLogTypes($uid)
    {
        global $DB;
        $uid = intval($uid);
        $rows = $DB->query("SELECT DISTINCT `ext1` FROM `sky_user_log` WHERE `uid` = {$uid} AND `ext1` IS NOT NULL AND `ext1` <> '' ORDER BY `ext1` ASC LIMIT 200");
        if (!$rows) {
            return [];
        }
        $list = $rows->fetchAll(\PDO::FETCH_COLUMN);
        return is_array($list) ? array_values(array_filter($list, function ($v) {
            return $v !== null && $v !== '';
        })) : [];
    }

    private static function buildUserLogFilter($Data, $uid)
    {
        $SQL = ['uid' => intval($uid)];

        $ext1 = trim((string) ((isset($Data['ext1']) ? $Data['ext1'] : '')));
        if ($ext1 !== '') {
            $SQL['ext1'] = mb_substr($ext1, 0, 80);
        }

        $keyword = trim((string) ((isset($Data['keyword']) ? $Data['keyword'] : '')));
        if ($keyword === '' && isset($Data['content'])) {
            $keyword = trim((string) $Data['content']);
        }
        if ($keyword !== '') {
            $SQL['content[~]'] = mb_substr($keyword, 0, 128);
        }

        $start = trim((string) ((isset($Data['addtime_start']) ? $Data['addtime_start'] : '')));
        $end = trim((string) ((isset($Data['addtime_end']) ? $Data['addtime_end'] : '')));
        if ($start !== '') {
            $SQL['addtime[>=]'] = mb_substr($start, 0, 32);
        }
        if ($end !== '') {
            $SQL['addtime[<=]'] = mb_substr($end, 0, 32);
        }

        $moneyType = (string) ((isset($Data['money_type']) ? $Data['money_type'] : ''));
        $minRaw = (isset($Data['value_min']) ? $Data['value_min'] : '');
        $maxRaw = (isset($Data['value_max']) ? $Data['value_max'] : '');
        $min = ($minRaw !== '' && is_numeric($minRaw)) ? (float) $minRaw : null;
        $max = ($maxRaw !== '' && is_numeric($maxRaw)) ? (float) $maxRaw : null;

        if ($moneyType === 'in') {
            $SQL['value[>]'] = 0;
            if ($min !== null) {
                $SQL['value[>=]'] = $min;
            }
            if ($max !== null) {
                $SQL['value[<=]'] = $max;
            }
        } elseif ($moneyType === 'out') {
            $SQL['value[<]'] = 0;
            if ($min !== null) {
                $SQL['value[>=]'] = $min;
            }
            if ($max !== null) {
                $SQL['value[<=]'] = $max;
            }
        } elseif ($moneyType === 'zero') {
            $SQL['value[>=]'] = 0;
            $SQL['value[<=]'] = 0;
        } else {
            if ($min !== null) {
                $SQL['value[>=]'] = $min;
            }
            if ($max !== null) {
                $SQL['value[<=]'] = $max;
            }
        }

        return $SQL;
    }

    public static function SignData()
    {
        global $DB, $Data, $UserData;
        $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
        $SQL = ['uid' => $UserData['id'], 'ext1' => '用户签到'];
        $Count = $DB->count('user_log', '*', $SQL);
        $SQL['LIMIT'] = [$Data['page'], $Data['size']];
        $SQL['ORDER'] = ['id' => 'DESC'];
        $Res = $DB->select('user_log', '*', $SQL);
        $Ret = [
            'code' => 1,
            'count' => $Count,
            'data' => $Res,
            'daySign' => $DB->count('user_log', '*', ['uid' => $UserData['id'], 'ext1' => '用户签到', 'addtime[~]' => date('Y-m-d')]) > 0
        ];
        return $Ret;
    }

    public static function UrlVerify($Url, $Type = 1)
    {
        if (empty($Url)) {
            return false;
        }
        if ($Type === 1) {
            if (strpos($Url, 'http://') !== false) {
                $Url = 'http://' . self::UrlVerify($Url, 2) . '/';
            } else if (strpos($Url, 'https://') !== false) {
                $Url = 'https://' . self::UrlVerify($Url, 2) . '/';
            } else {
                $Url = 'http://' . self::UrlVerify($Url, 2) . '/';
            }
        } else if ($Type === 2) {
            $Url = str_replace(['https://', 'http://'], '', $Url);
            if (substr($Url, -1) === '/') {
                $Url = substr($Url, 0, -1);
            }
        } else {
            $Url = substr_replace(self::UrlVerify($Url), '', -1);
        }
        return $Url;
    }

    /**
     * 获取域名的CNAME解析记录
     * @param string $domain 域名
     * @return string|false CNAME记录或false（如果获取失败）
     */
    private static function getCnameRecord($domain)
    {
        try {
            // 使用PHP的dns_get_record函数获取CNAME记录
            $records = dns_get_record($domain, DNS_CNAME);

            if (!empty($records) && isset($records[0]['target'])) {
                return rtrim($records[0]['target'], '.');
            }

            // 如果没有CNAME记录，尝试获取A记录（可能是直接解析）
            $aRecords = dns_get_record($domain, DNS_A);
            if (!empty($aRecords) && isset($aRecords[0]['ip'])) {
                return $aRecords[0]['ip'];
            }

            return null;
        } catch (Exception $e) {
            // 如果dns_get_record失败，尝试使用nslookup命令
            return self::getCnameRecordByCommand($domain);
        }
    }

    /**
     * 通过命令行工具获取CNAME记录（备用方法）
     * @param string $domain 域名
     * @return string|false CNAME记录或false
     */
    private static function getCnameRecordByCommand($domain)
    {
        try {
            // Windows环境使用nslookup
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $output = shell_exec("nslookup -type=CNAME " . escapeshellarg($domain) . " 2>&1");
                if ($output && preg_match('/canonical name = (.+)/', $output, $matches)) {
                    return rtrim(trim($matches[1]), '.');
                }

                // 如果没有CNAME，尝试获取A记录
                $output = shell_exec("nslookup " . escapeshellarg($domain) . " 2>&1");
                if ($output && preg_match('/Address: ([0-9.]+)/', $output, $matches)) {
                    return trim($matches[1]);
                }
            } else {
                // Linux/Unix环境使用dig命令
                $output = shell_exec("dig +short CNAME " . escapeshellarg($domain) . " 2>&1");
                if ($output && trim($output)) {
                    return rtrim(trim($output), '.');
                }

                // 如果没有CNAME，尝试获取A记录
                $output = shell_exec("dig +short A " . escapeshellarg($domain) . " 2>&1");
                if ($output && trim($output) && filter_var(trim($output), FILTER_VALIDATE_IP)) {
                    return trim($output);
                }
            }

            return false;
        } catch (Exception $e) {
            return false;
        }
    }
}
