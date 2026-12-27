<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
// 引入file_operations类
require_once $_SERVER['DOCUMENT_ROOT'] . '/admin/file_operations.php';
use GuzzleHttp\Client;
use extend\DownLoad;
use Medoo\DB\SQL;
use MessagePack\MessagePack;

class AdminMain
{
    public static function href($type = 1)
    {
        return href($type);
    }

    private static function testDl()
    {
        global $dbconfig, $conf;

        //拼接URL地址
        $url = $conf['dl_url'] . '/data?action=getData&table=sites';

        $p_data = GlobalHelper::GetKeyData($conf);
        $p_data['limit'] = '999';
        $p_data['type'] = '-1';
        $p_data['order'] = 'id';
        $Res = GlobalHelper::HttpPostCookie($url, $p_data);
        $Res = json_decode($Res, true);
        if (isset($Res['status']) && $Res['status'] == false) {
            dier(['code' => -1, 'msg' => $Res['msg']]);
        }
        dier(['code' => 1, 'msg' => '宝塔面板连通成功！']);
    }

    private static function pldel($Data)
    {
        global $DB;
        $ids = [];
        foreach ($Data['id'] as $k) {
            $ids[] = (int) $k;
        }
        $count = $DB->delete('goods', ['id' => $ids])->rowCount();
        dies(1, '此次成功删除了 ' . $count . ' 条数据！');
    }
    public static function isMobileDevice()
    {
        return isMobileDevice();
    }


    public static function WeixQq()
    {
        return WeixQq();
    }

    public static function WeixQqV()
    {
        WeixQqV();
    }

    private static function setObj($Con)
    {
        $conf = [];
        foreach ($Con as $k => $v) {
            $conf[$v['K']] = $v['V'];
        }
        return $conf;
    }

    public static function userip($type = 0)
    {
        return userip($type);
    }

    private static function signSet()
    {
        global $conf, $DB, $dbconfig;
        $keys = [
            "sort" => [
                'type' => 'in_array',
                'value' => ['DESC', 'ASC'],
                'msg' => '检测到您的排序未配置正确，请您尽快修改！'
            ]
        ];


        $msg = [];
        foreach (array_keys($keys) as $k) {
            switch ($keys[$k]['type']) {
                case 'explode':
                    if (count(explode("|", $conf[$k])) < (int) $keys[$k]['value']) {
                        $msg[] = $keys[$k]['msg'];
                    }
                    break;
                case 'empty':
                    if (empty($conf[$k])) {
                        $msg[] = $keys[$k]['msg'];
                    }
                    break;
                case 'in_array':
                    if (!in_array($conf[$k], $keys[$k]['value'])) {
                        $msg[] = $keys[$k]['msg'];
                    }
                    break;
                case 'msg':
                    $msg[] = $keys[$k]['msg'];

                    break;
            }
        }
        if (!empty($conf['activeName'])) {
            switch ($conf['activeName']) {
                case 1:
                    if ($conf['mail_code'] != 1) {
                        $msg[] = '检测到您未开启邮箱验通知，建议开启，防止无法找回密码！';
                    }
                    break;
                case 2:
                    if ($conf['chanify_code'] != 1) {
                        $msg[] = '检测到您未开启chanify（IOS）通知，建议开启，防止无法找回密码！';
                    }
                    break;
                case 3:
                    if ($conf['wx_push'] != 1) {
                        $msg[] = '检测到您未开启微信通知，建议开启，防止无法找回密码！';
                    }
                    break;
            }
        }

        $Count = $DB->count('tixian', ['code' => 0]);
        if ($Count > 0) {
            $msg[] = "检测到您有({$Count})条未审核的提现记录，请及时审核！[ <a href='withdraw.php'>前往</a> ]";
        }

        $msg[] = "<span style='color:red'>如果要重装系统请删除根目录下的install.lock文件即可！</span>";


        $msg[] = '通知：如果你是高级版，安装后仍然提示需要升级，可以点击清理授权缓存再刷新！';
        $msg[] = "如果你的服务器是香港服务器可以在后台节点中尝试切换节点，香港服务器最近的延迟很大！";



        if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/admin/db/database1.sqlite') && $dbconfig['db_type'] == 1) {
            $msg[] = "检测到您现在使用的是MySQL数据库，你的网站还存在旧的Sqlite数据库，可以【<a href='qianyi.php'>点我</a>】将旧数据库的数据迁移到新mysql数据库里，或者删除【/admin/db/database1.sqlite】文件（数据库）！";
        }

        $msg[] = "注意，如果您的网站使用了宝塔的网站加速插件，请将GET（请求方式）加入不缓存中！类似的CDN缓存也不要将GET加进去！！POST也不行！！！！";

        dier(['code' => 1, 'data' => $msg]);
    }

    public static function init()
    {
        global $_QET, $conf, $date, $Data, $DB, $userip;
        $_QET = $Data;
        kaishi();
        switch ($Data['act']) {
            /**
             * 清理授权缓存
             */
            case 'clearAuthCache':
                MainAjax::clearAuthCache();
                dier(['code' => 1, 'msg' => '已清理授权缓存！']);
                break;
            case 'testWxPush':
                push_(['测试消息', '这是一条测试消息，当你看到这条消息时，说明通知功能正常！']);
                dier(['code' => 1, 'msg' => '已执行消息发送，可以查看接口日志！']);
                break;
            case 'jitongConfig':
                dier(['code' => 1, 'msg' => 'ok', 'data' => jitong_public_config()]);
                break;
            case 'jitongConfigSave':
                jitong_save_config($Data);
                dier(['code' => 1, 'msg' => '保存成功', 'data' => jitong_public_config()]);
                break;
            case 'jitongStats':
                dier(jitong_fetch_stats((isset($Data['from']) ? $Data['from'] : ''), (isset($Data['to']) ? $Data['to'] : '')));
                break;

            //获取可对接货源列表
            case 'getDoceProviders':
                // 使用Router类获取可对接货源列表
                include_once __DIR__ . '/../includes/router.php';
                $result = Router::getDoceProviders();
                dier($result);
                break;
            case 'pushMail':
                $Mail = $DB->get('mail', '*', ['id' => $Data['id']]);

                mailPush($Mail, $Data['mail'], "测试邮件", "这是一封测试邮件！", 1);
                break;
            case 'getUserLog':
                $page = max(1, intval((isset($Data['page']) ? $Data['page'] : 1)));
                $size = max(1, min(500, intval((isset($Data['size']) ? $Data['size'] : 10))));
                $offset = ($page === 1) ? 0 : (($page - 1) * $size);

                $SQL = [];
                if (isset($Data['uid']) && $Data['uid'] !== '' && $Data['uid'] !== null) {
                    $SQL['uid'] = intval($Data['uid']);
                }
                if (!empty($Data['ext1'])) {
                    $SQL['ext1'] = trim((string) $Data['ext1']);
                }
                if (!empty($Data['content'])) {
                    $SQL['content[~]'] = trim((string) $Data['content']);
                }
                if (!empty($Data['addtime_start'])) {
                    $SQL['addtime[>=]'] = (string) $Data['addtime_start'];
                }
                if (!empty($Data['addtime_end'])) {
                    $SQL['addtime[<=]'] = (string) $Data['addtime_end'];
                }

                $Count = $DB->count('user_log', $SQL);
                $SQL['ORDER'] = ['id' => 'DESC'];
                $SQL['LIMIT'] = [$offset, $size];
                $Res = $DB->select('user_log', '*', $SQL);
                dier(['code' => 1, 'data' => $Res, 'count' => $Count]);
                break;

            // 免费商品领取记录相关API
            case 'getFreeGoodsStats':
                // 获取免费商品统计数据
                $stats = [
                    'total_claims' => $DB->count('free_goods_claim'),
                    'today_claims' => $DB->count('free_goods_claim', [
                        'claim_time[>=]' => date('Y-m-d 00:00:00'),
                        'claim_time[<=]' => date('Y-m-d 23:59:59')
                    ]),
                    'unique_users' => 0,
                    'unique_devices' => 0
                ];
                $rowU = $DB->query("SELECT COUNT(DISTINCT user_id) as count FROM sky_free_goods_claim WHERE user_id > 0")->fetch(PDO::FETCH_ASSOC);
                $rowD = $DB->query("SELECT COUNT(DISTINCT device_id) as count FROM sky_free_goods_claim")->fetch(PDO::FETCH_ASSOC);
                $stats['unique_users'] = (is_array($rowU) && isset($rowU['count'])) ? (int)$rowU['count'] : 0;
                $stats['unique_devices'] = (is_array($rowD) && isset($rowD['count'])) ? (int)$rowD['count'] : 0;
                dier(['code' => 1, 'data' => $stats]);
                break;

            case 'getFreeGoodsClaims':
                // 获取免费商品领取记录列表
                $page = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);

                $where = [];
                if (!empty($Data['goods_id'])) {
                    $where['goods_id'] = intval($Data['goods_id']);
                }
                if (!empty($Data['user_id'])) {
                    $where['user_id'] = intval($Data['user_id']);
                }
                if (!empty($Data['username'])) {
                    $where['username[~]'] = $Data['username'];
                }
                if (!empty($Data['device_id'])) {
                    $where['device_id[~]'] = $Data['device_id'];
                }
                if (!empty($Data['order_no'])) {
                    $where['order_no[~]'] = $Data['order_no'];
                }
                if (!empty($Data['start_time']) && !empty($Data['end_time'])) {
                    $where['AND'] = [
                        'claim_time[>=]' => $Data['start_time'],
                        'claim_time[<=]' => $Data['end_time']
                    ];
                }

                $count = $DB->count('free_goods_claim', $where);

                $where['ORDER'] = ['claim_time' => 'DESC'];
                $where['LIMIT'] = [$page, $Data['size']];

                $list = $DB->select('free_goods_claim', '*', $where);
                dier(['code' => 1, 'data' => $list, 'count' => $count]);
                break;

            case 'getPopularFreeGoods':
                // 获取热门免费商品排行
                $popularGoods = $DB->query(
                    "SELECT goods_id, goods_name, COUNT(*) as claim_count 
                     FROM sky_free_goods_claim 
                     GROUP BY goods_id 
                     ORDER BY claim_count DESC 
                     LIMIT 10"
                )->fetchAll(PDO::FETCH_ASSOC);
                dier(['code' => 1, 'data' => $popularGoods]);
                break;

            case 'deleteFreeGoodsClaim':
                // 删除单条免费商品领取记录
                $id = intval((isset($Data['id']) ? $Data['id'] : 0));
                if ($id > 0) {
                    $DB->delete('free_goods_claim', ['id' => $id]);
                    dies(1, '删除成功！');
                } else {
                    dies(-1, '参数错误！');
                }
                break;

            case 'batchDeleteFreeGoodsClaim':
                // 批量删除免费商品领取记录
                if (!empty($Data['ids']) && is_array($Data['ids'])) {
                    $ids = array_map('intval', $Data['ids']);
                    $DB->delete('free_goods_claim', ['id' => $ids]);
                    dies(1, '批量删除成功！');
                } else {
                    dies(-1, '请选择要删除的记录！');
                }
                break;

            case 'getOrderById':
                // 获取订单详情
                $id = intval((isset($Data['id']) ? $Data['id'] : 0));
                if ($id > 0) {
                    $order = $DB->get('order', '*', ['id' => $id]);
                    if ($order) {
                        // 解析data字段
                        if (!empty($order['data'])) {
                            $order['data'] = json_decode($order['data'], true);
                        }
                        dier(['code' => 1, 'data' => $order]);
                    } else {
                        dies(-1, '订单不存在！');
                    }
                } else {
                    dies(-1, '参数错误！');
                }
                break;

            case 'getgg':
                MainAjax::getgg();
                break;
            case 'up_user_code':
                $DB->update('user', ['code' => $Data['code']], ['id' => $Data['id']]);
                dies(1, "修改成功");
                break;
            case 'getVersion':
                MainAjax::getVersion();
                break;
            case 'up_invite_code':
                $Res = $DB->get('user', '*', ['invite_code' => $Data['invite_code']]);
                if ($Res) {
                    dies(-1, "邀请码已存在");
                }
                $DB->update('user', ['invite_code' => $Data['invite_code']], ['id' => $Data['uid']]);
                dies(1, "修改成功");
                break;
            case 'add_token':
                $token = md5(uuid() . rand(10000, 9999999999) . time());
                $DB->update('user', ['keys' => $token], ['id' => $Data['uid']]);
                dies(1, "修改成功");
                break;
            case 'inviteFun':
                $code = true;
                do {
                    $id = generateRandomString();
                    if ($DB->count('user', ['invite_code' => $id]) == 0) {
                        $code = false;
                    }
                } while ($code);
                $DB->update('user', ['invite_code' => $id], ['id' => $Data['uid']]);
                dies(1, "操作成功");
                break;
            case 'ConsumerRanking':
                $Res = $DB->query("SELECT 
        uid,  
        SUM(CAST(value AS DECIMAL(10,2))) AS value
    FROM 
        sky_user_log
    WHERE 
        ext1 = '账户下单' AND uid > 0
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
                }


                dier(['code' => 1, 'data' => $Res]);
                break;
            case 'NoticeAdd':
                // 发布系统通知
                test(['title|e', 'content|e', 'type|e'], '', $Data);
                if (!in_array($Data['type'], [1, 2, 3, 4])) {
                    dies(-1, "通知类型错误！");
                }
                if ($Data['type'] == 3 && empty($Data['grade_id'])) {
                    dies(-1, "等级可见类型必须选择可见等级！");
                }
                // 原样 HTML，仅长度校验（rich-html-unfiltered）
                if (strlen((string) $Data['content']) > 256 * 1024) {
                    dies(-1, "通知内容过大");
                }
                $insertData = [
                    'title' => $Data['title'],
                    'content' => $Data['content'], // 禁止 sanitize

                    'type' => $Data['type'],
                    'grade_id' => ($Data['type'] == 3) ? intval($Data['grade_id']) : 0,
                    'read_count' => 0,
                    'addtime' => date('Y-m-d H:i:s'),
                    'status' => isset($Data['status']) ? intval($Data['status']) : 1
                ];
                $Res = $DB->insert('system_notice', $insertData);
                if ($Res) {
                    dies(1, "发布成功！");
                } else {
                    dier(['code' => -1, 'msg' => '发布失败', 'data' => $DB->error()]);
                }
                break;
            case 'NoticeUpdate':
                // 编辑系统通知
                test(['id|e', 'title|e', 'content|e', 'type|e'], '', $Data);
                $Notice = $DB->get('system_notice', '*', ['id' => $Data['id']]);
                if (empty($Notice)) {
                    dies(-1, "通知不存在！");
                }
                if (!in_array($Data['type'], [1, 2, 3, 4])) {
                    dies(-1, "通知类型错误！");
                }
                if ($Data['type'] == 3 && empty($Data['grade_id'])) {
                    dies(-1, "等级可见类型必须选择可见等级！");
                }
                if (strlen((string) $Data['content']) > 256 * 1024) {
                    dies(-1, "通知内容过大");
                }
                $updateData = [
                    'title' => $Data['title'],
                    'content' => $Data['content'], // 原样 HTML，禁止 sanitize

                    'type' => $Data['type'],
                    'grade_id' => ($Data['type'] == 3) ? intval($Data['grade_id']) : 0,
                    'status' => isset($Data['status']) ? intval($Data['status']) : 1
                ];
                $Res = $DB->update('system_notice', $updateData, ['id' => $Data['id']]);
                if ($Res !== false) {
                    dies(1, "修改成功！");
                } else {
                    dier(['code' => -1, 'msg' => '修改失败', 'data' => $DB->error()]);
                }
                break;
            case 'NoticeDelete':
                // 删除系统通知
                test(['id|e'], '', $Data);
                $Notice = $DB->get('system_notice', '*', ['id' => $Data['id']]);
                if (empty($Notice)) {
                    dies(-1, "通知不存在！");
                }
                // 删除通知及已读记录
                $DB->delete('system_notice_read', ['notice_id' => $Data['id']]);
                $Res = $DB->delete('system_notice', ['id' => $Data['id']]);
                if ($Res) {
                    dies(1, "删除成功！");
                } else {
                    dier(['code' => -1, 'msg' => '删除失败', 'data' => $DB->error()]);
                }
                break;
            case 'NoticeList':
                // 获取系统通知列表（管理员）
                $page = isset($Data['page']) ? intval($Data['page']) : 1;
                $limit = isset($Data['limit']) ? intval($Data['limit']) : 20;
                $offset = ($page - 1) * $limit;

                $where = [];
                if (!empty($Data['type'])) {
                    $where['type'] = intval($Data['type']);
                }
                if (isset($Data['status']) && $Data['status'] !== '') {
                    $where['status'] = intval($Data['status']);
                }

                $total = $DB->count('system_notice', '*', $where);
                $list = $DB->select('system_notice', '*', array_merge($where, [
                    'ORDER' => ['id' => 'DESC'],
                    'LIMIT' => [$offset, $limit]
                ]));

                $GradeList = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);

                for ($i = 0; $i < count($list); $i++) {
                    $gi = $list[$i]['grade_id'] - 1;
                    $list[$i]['grade_name'] = (isset($GradeList[$gi]['name']) ? $GradeList[$gi]['name'] : '无等级');
                }

                dier(['code' => 1, 'data' => [
                    'list' => $list,
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit
                ]]);
                break;
            case 'NoticeDetail':
                // 获取系统通知详情（管理员）
                test(['id|e'], '', $Data);
                $Notice = $DB->get('system_notice', '*', ['id' => $Data['id']]);
                if (empty($Notice)) {
                    dies(-1, "通知不存在！");
                }
                dier(['code' => 1, 'data' => $Notice]);
                break;
            case 'UserUpdate':
                if (empty($Data['id'])) {
                    if ($DB->count('user', '*', ['username' => $Data['username']]) > 0) {
                        dies(-1, "用户名重复，请更换！");
                    }
                    $Res = $DB->insert('user', [
                        'username' => $Data['username'],
                        'password' => md5($Data['password']),
                        'wx' => $Data['wx'],
                        'money' => empty($Data['money']) ? 0 : $Data['money'],
                        'addtime' => $date,
                        'grade' => empty($Data['grade']) ? ((isset($conf['default_grade']) ? $conf['default_grade'] : 1)) : $Data['grade'],
                    ]);
                    if ($Res) {
                        dies(1, "添加成功！");
                    } else {
                        dier(['code' => 1, 'data' => $DB->error(), 'msg' => '添加失败']);
                    }
                } else {
                    $User = $DB->get('user', '*', ['id' => $Data['id']]);
                    if (empty($User)) {
                        dies(-1, "用户不存在！");
                    }
                    if ($DB->count('user', '*', ['username' => $Data['username'], 'id' => ['<>', $Data['id']]]) > 0) {
                        dies(-1, "用户名重复，请更换！");
                    }
                    $Res = $DB->update('user', [
                        'username' => $Data['username'],
                        'password' => md5($Data['password']),
                        'wx' => $Data['wx'],
                        'money' => $Data['money'],
                        'grade' => empty($Data['grade']) ? 1 : $Data['grade'],
                    ], ['id' => $Data['id']]);
                    if ($Res) {
                        dies(1, "修改成功！");
                    } else {
                        dier(['code' => 1, 'data' => $DB->error(), 'msg' => '修改失败']);
                    }
                }
                break;
            case 'ping':
                test(['id|e'], '', $Data);
                $Hy = $DB->get('url', '*', ['id' => $Data['id']]);
                $Res = Ping(UrlVerify($Hy['url']));
                dier(['code' => 1, 'msg' => $Hy['url'] . ' 测速结果：' . $Res]);
                break;
            case 'up_user_password':
                $DB->update('user', ['password' => md5($Data['password'])], ['id' => $Data['id']]);
                dies(1, "修改成功！");
                break;
            case 'up_user_money':
                test(['type|e', 'money|e', 'uid|e'], '', $Data);
                if ($Data['type'] == 1) {
                    userBalanceOperation($Data['uid'], +$Data['money'], "管理员操作");
                } else {
                    userBalanceOperation($Data['uid'], -$Data['money'], "管理员操作");
                }
                dies(1, "修改成功！");
                break;
            case 'UserAll':

                $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);

                // 判断搜索类型：模糊搜索(fuzzy)或精准搜索(exact)
                $searchOperator = (isset($Data['searchType']) && $Data['searchType'] == 'exact') ? '' : '[~]';

                if ($Data['type'] == 1) {

                    $Count = $DB->count('user', 'id', ['AND' => ['domain[!]' => null, 'grade[>=]' => $conf['sub_grade']]]);
                    $SQL = [];
                    if (!empty($Data['name'])) {
                        if ($searchOperator == '') {
                            // 精准搜索
                            $SQL['OR']['username'] = $Data['name'];
                            $SQL['OR']['id'] = $Data['name'];
                        } else {
                            // 模糊搜索
                            $SQL['OR']['username[~]'] = $Data['name'];
                            $SQL['OR']['id[~]'] = $Data['name'];
                        }
                    }
                    $SQL['AND']['grade[>=]'] = $conf['sub_grade'];
                    $SQL['AND']['domain[!]'] = null;
                    $SQL['ORDER'] = ['id' => 'DESC'];
                    $SQL['LIMIT'] = [$Data['page'], $Data['size']];


                    $User = $DB->select('user', '*', $SQL);
                    foreach ($User as $i => $v) {
                        if (empty($v['sub_data'])) {
                            $User[$i]['sub_data'] = ['pay_code' => 0];
                        } else {
                            $User[$i]['sub_data'] = json_decode($v['sub_data'], true);
                        }
                    }
                    dier(['code' => 1, 'data' => $User, 'count' => $Count]);
                } else {
                    $SQL = [];
                    if (!empty($Data['name'])) {
                        if ($searchOperator == '') {
                            // 精准搜索
                            $SQL['OR']['username'] = $Data['name'];
                            $SQL['OR']['id'] = $Data['name'];
                        } else {
                            // 模糊搜索
                            $SQL['OR']['username[~]'] = $Data['name'];
                            $SQL['OR']['id[~]'] = $Data['name'];
                        }
                    }
                    if ($Data['type'] == 1) {
                        $SQL['sub_data[!]'] = null;
                    }
                    $Count = $DB->count('user', '*', $SQL);
                    $SQL['ORDER'] = ['id' => 'DESC'];
                    $SQL['LIMIT'] = [$Data['page'], $Data['size']];
                    $User = $DB->select('user', '*', $SQL);
                    dier(['code' => 1, 'data' => $User, 'count' => $Count]);
                }
                break;
            case 'delGrade':
                $DB->delete('grade', ['id' => $Data['id']]);
                dies(1, '删除成功！');
                break;
            case 'RestoreDefaultGrade':
                $n = seedDefaultGrades(true);
                if ($n <= 0) {
                    dies(-1, '恢复默认等级失败');
                }
                dies(1, '已恢复默认等级');
                break;
            case 'UserDel':
                $DB->delete('user', ['id' => $Data['id']]);
                dies(1, '删除成功！');
                break;
            case 'UserDetail':
                test(['id|e'], '', $Data);
                $User = $DB->get('user', '*', ['id' => $Data['id']]);
                if (empty($User)) {
                    dies(-1, "用户不存在！");
                }
                unset($User['password']);
                $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
                $gradeOrder = intval($User['grade']);
                $User['gradeName'] = (isset($Grade[$gradeOrder - 1]) ? $Grade[$gradeOrder - 1]['name'] : ('等级' . $gradeOrder));
                $User['up_username'] = '';
                if (!empty($User['up']) && intval($User['up']) > 0) {
                    $Parent = $DB->get('user', ['id', 'username'], ['id' => intval($User['up'])]);
                    $User['up_username'] = (isset($Parent['username']) ? $Parent['username'] : '');
                }
                $User['junior_count'] = intval($DB->count('user', 'id', ['up' => $User['id']]));
                $User['has_subsite'] = (!empty($User['prefix']) && !empty($User['domain'])) ? 1 : 0;
                $User['full_domain'] = $User['has_subsite'] ? ($User['prefix'] . '.' . $User['domain']) : '';
                if (!empty($User['sub_data']) && is_string($User['sub_data'])) {
                    $decoded = json_decode($User['sub_data'], true);
                    $User['sub_data'] = is_array($decoded) ? $decoded : [];
                } else if (!is_array($User['sub_data'])) {
                    $User['sub_data'] = [];
                }
                $domains = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ((isset($conf['sub_domain']) ? $conf['sub_domain'] : ''))))));
                $reserved = array_values(array_filter(array_map('trim', explode(',', (string) ((isset($conf['sub_domain_prefix']) ? $conf['sub_domain_prefix'] : ''))))));
                $subGrade = intval((isset($conf['sub_grade']) ? $conf['sub_grade'] : 1));
                $subGradeName = isset($Grade[$subGrade - 1]) ? $Grade[$subGrade - 1]['name'] : ('等级' . $subGrade);
                dier([
                    'code' => 1,
                    'data' => $User,
                    'config' => [
                        'sub_domains' => $domains,
                        'reserved_prefixes' => $reserved,
                        'sub_grade' => $subGrade,
                        'sub_grade_name' => $subGradeName,
                        'is_sub' => (isset($conf['is_sub']) ? $conf['is_sub'] : '0'),
                    ]
                ]);
                break;
            case 'UserJunior':
                test(['uid|e'], '', $Data);
                $uid = intval($Data['uid']);
                $Parent = $DB->get('user', ['id', 'username', 'grade'], ['id' => $uid]);
                if (empty($Parent)) {
                    dies(-1, "用户不存在！");
                }
                $page = max(1, intval((isset($Data['page']) ? $Data['page'] : 1)));
                $size = max(1, min(200, intval((isset($Data['size']) ? $Data['size'] : 10))));
                $offset = ($page - 1) * $size;
                $SQL = ['AND' => ['up' => $uid]];
                if (!empty($Data['name'])) {
                    $SQL['AND']['OR'] = [
                        'username[~]' => $Data['name'],
                        'id[~]' => $Data['name'],
                    ];
                }
                $Count = $DB->count('user', 'id', $SQL);
                $SQL['ORDER'] = ['id' => 'DESC'];
                $SQL['LIMIT'] = [$offset, $size];
                $Res = $DB->select('user', ['id', 'username', 'addtime', 'grade', 'money', 'prefix', 'domain', 'code'], $SQL);
                $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
                $parentGrade = intval($Parent['grade']);
                $parentGradeName = isset($Grade[$parentGrade - 1]) ? $Grade[$parentGrade - 1]['name'] : ('等级' . $parentGrade);
                foreach ($Res as $key => $value) {
                    $g = intval($value['grade']);
                    $Res[$key]['gradeName'] = isset($Grade[$g - 1]) ? $Grade[$g - 1]['name'] : ('等级' . $g);
                    $Res[$key]['sy'] = ($g < $parentGrade);
                    $Res[$key]['has_subsite'] = (!empty($value['prefix']) && !empty($value['domain'])) ? 1 : 0;
                }
                dier([
                    'code' => 1,
                    'data' => $Res ?: [],
                    'count' => $Count,
                    'parent' => [
                        'id' => $Parent['id'],
                        'username' => $Parent['username'],
                        'grade' => $parentGrade,
                        'gradeName' => $parentGradeName,
                    ]
                ]);
                break;
            case 'openSubsite':
                test(['id|e', 'prefix|e', 'domain|e'], '', $Data);
                $id = intval($Data['id']);
                $prefix = trim((string) $Data['prefix']);
                $domain = trim((string) $Data['domain']);
                $User = $DB->get('user', '*', ['id' => $id]);
                if (empty($User)) {
                    dies(-1, "用户不存在！");
                }
                if (strpos($prefix, '.') !== false) {
                    dies(-1, "前缀请勿使用 . 符号！");
                }
                $reserved = array_map('trim', explode(',', (string) ((isset($conf['sub_domain_prefix']) ? $conf['sub_domain_prefix'] : ''))));
                if (in_array($prefix, $reserved, true)) {
                    dies(-1, "此前缀({$prefix})不能使用，请换一个！");
                }
                $domains = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ((isset($conf['sub_domain']) ? $conf['sub_domain'] : ''))))));
                if (!empty($domains) && !in_array($domain, $domains, true)) {
                    dies(-1, "域名主体不在可绑定列表中！");
                }
                $Exist = $DB->get('user', '*', ['prefix' => $prefix]);
                if ($Exist && intval($Exist['id']) !== $id) {
                    dies(-1, "前缀({$prefix})已有人使用，请更换！");
                }
                $needUpgrade = !empty($Data['upgrade_grade']) && intval($User['grade']) < intval((isset($conf['sub_grade']) ? $conf['sub_grade'] : 1));
                if ($prefix === (string) $User['prefix'] && $domain === (string) $User['domain'] && !$needUpgrade) {
                    dies(-1, "没有修改过！");
                }
                $update = ['prefix' => $prefix, 'domain' => $domain];
                $gradeNote = '';
                if ($needUpgrade) {
                    $update['grade'] = intval((isset($conf['sub_grade']) ? $conf['sub_grade'] : 1));
                    $gradeNote = "，并将等级调整为可开通分站等级";
                }
                $DB->update('user', $update, ['id' => $id]);
                $isFirst = empty($User['prefix']) || empty($User['domain']);
                $title = $isFirst ? '开通分站' : '修改域名';
                userlog($title, "管理员为您" . ($isFirst ? '开通了分站' : '修改了分站域名') . "！域名前缀：{$prefix}，主体：{$domain}{$gradeNote}", 0, $id);
                dies(1, ($isFirst ? '开通成功' : '修改成功') . $gradeNote);
                break;
            case 'download':
                $filePath = __DIR__ . '/db/database1.sqlite';
                // 检查文件是否存在
                if (!file_exists($filePath)) {
                    die(json_encode(['code' => -1, 'message' => '文件不存在']));
                }
                // 设置头信息
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($filePath));

                // 读取文件并输出
                readfile($filePath);
                break;
            case 'upload':
                global $dbconfig;
                if ((int) $dbconfig['db_type'] !== 2) {
                    dies(-1, "当前数据库类型不是 SQLite，无需上传数据库文件！");
                }
                if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
                    dies(-1, "请选择文件！");
                }
                $uploadDir = __DIR__ . '/db/';

                $fileTmpPath = $_FILES['file']['tmp_name'];
                $fileName = 'database1.sqlite';
                $fileSize = isset($_FILES['file']['size']) ? (int) $_FILES['file']['size'] : 0;
                if ($fileSize <= 0 || $fileSize > 200 * 1024 * 1024) {
                    die(json_encode(['code' => -1, 'msg' => '数据库文件大小不合法']));
                }
                // 不信任客户端 MIME，检查 SQLite 文件头
                $fp = @fopen($fileTmpPath, 'rb');
                $magic = $fp ? fread($fp, 16) : '';
                if ($fp) {
                    fclose($fp);
                }
                if ($magic !== "SQLite format 3\x00") {
                    die(json_encode(['code' => -1, 'msg' => '只能上传有效的 SQLite 数据库文件']));
                }

                $destPath = $uploadDir . basename($fileName);
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    dies(1, "上传成功");
                } else {
                    die(json_encode(['code' => -1, 'msg' => '文件移动失败']));
                }
                break;
            case 'updateCode':
                $Count = $DB->update('goods', ['code' => $Data['code']], ['id' => explode(",", $Data['id'])])->rowCount();
                dies(1, "成功操作了 " . $Count . " 个商品");
                break;
            case 'getTokenLog':
                $page = max(1, intval((isset($Data['page']) ? $Data['page'] : 1)));
                $size = max(1, min(200, intval((isset($Data['size']) ? $Data['size'] : 10))));
                $offset = ($page === 1) ? 0 : (($page - 1) * $size);
                $SQL = ['tid' => intval((isset($Data['id']) ? $Data['id'] : 0))];
                if (!empty($Data['name'])) {
                    $field = adminSafeSearchField((isset($Data['type']) ? $Data['type'] : ''), ['uid', 'token', 'money', 'ip', 'addtime']);
                    if ($field === null) {
                        dies(-1, '非法搜索字段');
                    }
                    $SQL[$field] = $Data['name'];
                }
                $Count = $DB->count('token_log', $SQL);
                $SQL['LIMIT'] = [$offset, $size];
                $SQL['ORDER'] = ['id' => 'DESC'];
                $Res = $DB->select('token_log', '*', $SQL);

                dier(['code' => 1, 'data' => $Res, 'count' => $Count]);
                break;
            case 'statePriceFun':
                $Count = $DB->update('goods', ['state_price' => $Data['price']], ['id' => explode(",", $Data['id'])])->rowCount();
                dies(1, "成功修改了 " . $Count . " 条数据！");
                break;
            case 'set_template':
                if ($Data['i'] == 4) {
                    $DB->update('config', ['V' => $Data['view']], ['K' => 'fz_' . $Data['type']]);
                    setConf('fz_' . $Data['type'], $Data['view']);
                } else {
                    $DB->update('config', ['V' => $Data['view']], ['K' => $Data['type']]);
                    setConf($Data['type'], $Data['view']);
                }
                global $dbconfig;

                $conf = [];
                $Res = $DB->select('config', '*');
                foreach ($Res as $k) {
                    $conf[$k['K']] = $k['V'];
                }
                if ((int) $dbconfig['redis_code'] == 1) {
                    $redis = Redis();
                    $redis->set(md5($dbconfig['zhuzhan']), xuliehua($conf));
                }
                dies(1, "保存成功");
                break;
            case 'testPayment':
                dier(getPaySign());
                break;
            case 'template_config_ticket':
                $jwt = getAdminToken();
                if ($jwt === '' || !class_exists('AdminJwt') || !AdminJwt::isJwt($jwt) || AdminJwt::verify($jwt) === false) {
                    dies(401, '登录已过期，请重新登录');
                }
                dier(['code' => 1, 'ticket' => issueAdminTemplateTicket($jwt)]);
                break;
            case 'app':
                $tplKey = (string) ((isset($Data['key']) ? $Data['key'] : ''));
                if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $tplKey)) {
                    dies(-1, '参数错误');
                }
                $viewType = 'home';
                if (isset($Data['viewType'])) {
                    $viewType = (string)$Data['viewType'];
                } elseif (isset($Data['ViewType'])) {
                    $viewType = (string)$Data['ViewType'];
                }
                $viewType = strtolower($viewType);
                $kind = $viewType === 'user' ? 'user' : 'home';
                $dir = function_exists('resolveTemplateFolder')
                    ? resolveTemplateFolder($tplKey, $kind)
                    : (($kind === 'user'
                        ? $_SERVER['DOCUMENT_ROOT'] . '/user/template/' . $tplKey
                        : $_SERVER['DOCUMENT_ROOT'] . '/template/' . $tplKey));
                $path = rtrim($dir, '/\\') . '/set.php';
                if (!is_file($path)) {
                    dies(-1, '该模板暂无配置页面');
                }
                header('Content-Type: text/html; charset=UTF-8');
                header('Referrer-Policy: no-referrer');
                include $path;
                exit;
            case 'UpgradeLicense':
                MainAjax::UpgradeLicense($Data);
                break;
            case 'ViewSet':
                if (empty($Data['key'])) {
                    dies(-1, "参数错误");
                }
                $tplKey = (string) $Data['key'];
                if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $tplKey)) {
                    dies(-1, '参数错误');
                }
                $kind = (((isset($Data['ViewType']) ? $Data['ViewType'] : '')) == 'home') ? 'home' : 'user';
                $dir = function_exists('resolveTemplateFolder')
                    ? resolveTemplateFolder($tplKey, $kind)
                    : (($kind === 'home'
                        ? $_SERVER['DOCUMENT_ROOT'] . '/template/' . $tplKey
                        : $_SERVER['DOCUMENT_ROOT'] . '/user/template/' . $tplKey));
                if (is_dir($dir)) {
                    global $dbconfig;
                    if ((int) $dbconfig['redis_code'] == 1) {
                        $redis = Redis();
                        $redis->set(md5($dbconfig['zhuzhan'] . $tplKey . $Data['ViewType']), xuliehua($Data));
                    }
                    $cfgFile = rtrim($dir, '/\\') . '/' . md5('config') . '.php';
                    file_put_contents($cfgFile, json_encode($Data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                    dies(1, "保存成功");
                }
                dies(-1, "文件夹不存在！");
                break;
            case 'get_template':
                if (!class_exists('TemplatePlugin')) {
                    include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/ThemePlugin.php';
                }
                $directories = TemplatePlugin::listForAdmin('home', 'home');
                $files = TemplatePlugin::listForAdmin('user', 'user');
                dier([
                    'code' => 1,
                    'home' => $directories,
                    'user' => $files,
                    'conf' => [
                        'pc_view' => $conf['pc_view'],
                        'view' => $conf['view'],
                        'us_pc_view' => $conf['us_pc_view'],
                        'us_view' => $conf['us_view'],
                        'fz_pc_view' => $conf['fz_pc_view'],
                        'fz_view' => $conf['fz_view'],
                        'fz_us_pc_view' => $conf['fz_us_pc_view'],
                        'fz_us_view' => $conf['fz_us_view']
                    ]
                ]);
                break;
            case 'redis_test':
                if (extension_loaded('redis')) {
                    try {
                        // 获取前端传递的Redis配置参数
                        $redis_host = (isset($Data['redis_host']) ? $Data['redis_host'] : '');
                        $redis_port = (isset($Data['redis_port']) ? $Data['redis_port'] : '');
                        $redis_pass = (isset($Data['redis_pass']) ? $Data['redis_pass'] : '');
                        $redis_db = (isset($Data['redis_db']) ? $Data['redis_db'] : '0');

                        // 验证必填参数
                        if (empty($redis_host)) {
                            dies(-1, 'Redis地址不能为空！');
                        }
                        if (empty($redis_port)) {
                            dies(-1, 'Redis端口不能为空！');
                        }

                        $result = [];
                        $redis = new \Redis();

                        // 使用传递的参数进行连接
                        $connected = $redis->connect(
                            $redis_host,
                            intval($redis_port),
                            3 // 连接超时时间3秒
                        );

                        if ($connected) {
                            // 选择数据库
                            if ($redis_db && $redis_db != '0') {
                                $selectResult = $redis->select(intval($redis_db));
                                if (!$selectResult) {
                                    $result['code'] = -1;
                                    $result['msg'] = 'Redis数据库选择失败，请检查数据库编号！';
                                    dier($result);
                                    return;
                                }
                            }

                            // 密码认证
                            if (!empty($redis_pass)) {
                                $auth = $redis->auth($redis_pass);
                                if (!$auth) {
                                    $result['code'] = -1;
                                    $result['msg'] = 'Redis认证失败，密码错误！';
                                    dier($result);
                                    return;
                                }
                            }

                            // 进行读写测试
                            $testKey = 'redis_test_' . time() . '_' . rand(1000, 9999);
                            $testValue = 'test_value_' . time();

                            $setResult = $redis->set($testKey, $testValue);
                            if (!$setResult) {
                                $result['code'] = -1;
                                $result['msg'] = 'Redis写入测试失败！';
                                dier($result);
                                return;
                            }

                            $getValue = $redis->get($testKey);
                            if ($getValue !== $testValue) {
                                $result['code'] = -1;
                                $result['msg'] = 'Redis读取测试失败！';
                                dier($result);
                                return;
                            }

                            // 清理测试数据
                            $redis->del($testKey);

                            // 获取Redis信息
                            try {
                                $info = $redis->info();
                                $version = isset($info['redis_version']) ? $info['redis_version'] : '未知';
                                $result['code'] = 1;
                                $result['msg'] = "Redis连接成功！版本：{$version}，数据库：{$redis_db}，读写测试通过";
                            } catch (Exception $e) {
                                $result['code'] = 1;
                                $result['msg'] = "Redis连接成功！数据库：{$redis_db}，读写测试通过";
                            }
                        } else {
                            $result['code'] = -1;
                            $result['msg'] = 'Redis连接失败，请检查地址和端口！';
                        }
                        dier($result);
                    } catch (Exception $e) {
                        $result = ['code' => -1, 'msg' => 'Redis连接异常: ' . $e->getMessage()];
                        dier($result);
                    }
                } else {
                    dies(-1, "未安装Redis扩展！请先安装PHP Redis扩展");
                }
                break;
            //开关分站支付
            case 'switch_sub_pay':
                $User = $DB->get('user', ['sub_data[JSON]'], ['id' => $Data['uid']]);
                if ($User) {
                    $User['sub_data']['pay_code'] = $Data['code'];
                    $DB->update('user', ['sub_data' => json_encode($User['sub_data'])], ['id' => $Data['uid']])->rowCount();
                    dies(1, "设置成功");
                } else {
                    dies(-1, "用户不存在");
                }
                break;
            case 'synchronizing_goods':
                // 如果只是简单的文本流，也可以用 text/plain
                header('Content-Type: text/plain');
                header('X-Accel-Buffering: no'); // Nginx: 禁用代理缓冲

                // 开启输出缓冲
                ob_start();

                // 可选：允许脚本在用户断开后继续运行
                ignore_user_abort(true);
                // 可选：移除最大执行时间限制
                set_time_limit(0);

                // 模拟一些初始处理
                echo "开始同步商品...\n";
                echo str_repeat("=", 40) . "\n";

                // 必须先冲刷一次，确保头部和初始内容发送出去
                ob_flush();
                flush();
                include_once __DIR__ . '/../includes/router.php';
                $router = new Router();

                //取出aid
                $aid = array_column($Data['goods'], 'aid');
                //去重
                $aid = array_unique($aid);
                $GoodsListData = [];
                //获取这个货源
                $HyList = $DB->select('url', '*', ['id' => $aid]);
                foreach ($HyList as $k) {
                    $GoodsList = $_SESSION[$k['class_name'] . 'GoodsList_' . $k['id']];
                    if ($GoodsList) {
                        $GoodsListData[$k['id']] = $GoodsList;
                        echo "货源ID：" . $k['id'] . " 缓存中存在数据，获取到" . count($GoodsList) . "条数据！\n";
                        ob_flush();
                        flush();
                    } else {
                        echo "货源ID：" . $k['id'] . " 未缓存数据，正在获取最新数据！\n";
                        ob_flush();
                        flush();
                        $Datas['controller'] = 'GoodsListArr';
                        $Datas['processor'] = $k['class_name'];
                        $Res = $router->callErjiuAdmin($Datas, $k);
                        if ($Res['code'] == 1) {
                            $GoodsListData[$k['id']] = $Res['data'];
                            echo "货源ID：" . $k['id'] . " 获取数据成功！获取到" . count($Res['data']) . "条数据！\n";
                            ob_flush();
                            flush();
                        } else {
                            echo "货源ID：" . $k['id'] . " 获取数据失败，错误信息：" . $Res['msg'] . "\n";
                            ob_flush();
                            flush();
                        }
                    }
                }

                // 将商品根据aid进行分类，方便后续匹配
                $groupedGoods = array_group_by($Data['goods'], 'aid');

                echo "商品已按货源分组，开始同步处理...\n";
                ob_flush();
                flush();

                // 统计变量
                $totalProcessed = 0;
                $totalSuccess = 0;

                // 遍历每个货源的商品列表
                foreach ($GoodsListData as $aid => $sourceGoodsList) {
                    echo "\n开始处理货源ID：$aid 的商品同步...\n";
                    ob_flush();
                    flush();

                    // 检查该货源是否有对应的本地商品
                    if (!isset($groupedGoods[$aid])) {
                        echo "货源ID：$aid 没有对应的本地商品，跳过处理\n";
                        ob_flush();
                        flush();
                        continue;
                    }

                    $localGoods = $groupedGoods[$aid]; // 该货源对应的本地商品

                    // 为提高效率，将本地商品按kid建立索引
                    $localGoodsIndex = array();
                    foreach ($localGoods as $localGood) {
                        $localGoodsIndex[$localGood['kid']][] = $localGood;
                    }

                    $sourceProcessed = 0;
                    $sourceSuccess = 0;

                    // 遍历货源的商品列表
                    foreach ($sourceGoodsList as $sourceGood) {
                        $cid = $sourceGood['cid'];



                        // 检查是否有匹配的本地商品
                        if (isset($localGoodsIndex[$cid])) {
                            $localGood = $localGoodsIndex[$cid][0];

                            $totalProcessed++;
                            $sourceProcessed++;

                            // 更新商品的input字段
                            $inputData = '[  {    "label": "学校",    "types": 1,    "placeholder": "请输入学校",    "readonly": false  },  {    "label": "账号",    "types": 1,    "placeholder": "请输入账号",    "readonly": false  },  {    "label": "密码",    "types": 1,    "placeholder": "请输入密码",    "readonly": false  },  {    "label": "课程ID",    "types": 3,    "placeholder": "请点击查询课程按钮",    "readonly": true  },  {    "label": "课程名字",    "types": 4,    "placeholder": "请点击查询课程按钮",    "readonly": true  }]';

                            $updateResult = $DB->update(
                                'goods',
                                [
                                    'input' => $inputData,
                                    'extend' => json_encode([
                                        'platform' => $cid,
                                        'input' => 'school,user,pass,kcid,kcname'
                                    ])
                                ],
                                [
                                    'id' => $localGood['gid']
                                ]
                            )->rowCount();

                            if ($updateResult > 0) {
                                $totalSuccess++;
                                $sourceSuccess++;
                                echo "  ✓ 商品ID：{$localGood['gid']} (课程ID：$cid) 同步成功\n";
                            } else {
                                echo "  - 商品ID：{$localGood['gid']} (课程ID：$cid) 无需更改\n";
                            }

                            ob_flush();
                            flush();
                        }
                    }

                    echo "货源ID：$aid 处理完成 - 处理：$sourceProcessed 个，成功：$sourceSuccess 个\n";
                    ob_flush();
                    flush();
                }

                // 任务完成，显示统计信息
                echo str_repeat("-", 40) . "\n";
                echo "同步任务完成！\n";
                echo "总计处理：$totalProcessed 个商品\n";
                echo "成功更新：$totalSuccess 个商品\n";
                echo "完成时间：" . date('Y-m-d H:i:s') . "\n";

                // 最后一次冲刷
                ob_flush();
                flush();

                // 结束输出缓冲
                ob_end_flush();
                break;
            case 'saveMail':
                unset($Data['act']);
                if ($Data['id'] > 0) {
                    SqlCode($DB->update('mail', $Data, ['id' => $Data['id']]));
                } else {
                    unset($Data['id']);
                    SqlCode($DB->insert('mail', $Data));
                }
                dies(1, "操作成功");
                break;
            case 'delMail':
                $DB->delete('mail', ['id' => $Data['id']])->rowCount();
                dies(1, "操作成功");
                break;
            case 'getMail':
                // $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
                $Res = $DB->select('mail', '*');
                dier(['code' => 1, 'data' => $Res, 'count' => $DB->count('mail', 'id')]);
                break;
            case 'pldelete_log':
                $Res = $DB->delete('log', ['id' => $Data['id']])->rowCount();
                dies(1, "本次成功删除了[ $Res ]条数据！");
                break;
            case 'feedback_add':
                MainAjax::feedback_add($Data);
                break;
            case 'feedback_get':
                MainAjax::feedback_get($Data);
                break;
            case 'jjFun':
                $Count = $DB->update('goods', ['jj' => $Data['code']], ['id' => explode(",", $Data['id'])])->rowCount();
                if ($Count) {
                    dies(1, "此次成功操作了 $Count 条数据!");
                }
                dies(-1, "操作失败!");
                break;
            case 'upCid':
                test(['cid|e'], '', $Data);
                $C = $DB->update('goods', ['cid' => $Data['cid']], ['id' => $Data['ids']])->rowCount();
                dier(['code' => 1, 'msg' => "此次成功修改了[ $C ]条数据！"]);
                break;
            case 'signSet':
                self::signSet();
                break;
            case 'getOrder':
                Order::getOrder();
                break;
            case 'database':
                MainAjax::database($Data);
                break;
            case 'ClassList':
                $Res = $DB->select('class', '*');
                dier(['code' => 1, 'data' => $Res]);
                break;
            case 'delClass':
                Order::delClass($Data);
                break;
            case 'addClass':
                Order::addClass($Data);
                break;
            case 'getClass':
                $page = max(1, intval((isset($Data['page']) ? $Data['page'] : 1)));
                $size = max(1, min(200, intval((isset($Data['size']) ? $Data['size'] : 10))));
                $offset = ($page === 1) ? 0 : (($page - 1) * $size);
                $sortDir = adminSqlSortDir((isset($conf['sort']) ? $conf['sort'] : 'DESC'));

                $where = [];
                if (!empty($Data['name'])) {
                    $where['name[~]'] = (string) $Data['name'];
                }
                $count = (int) $DB->count('class', $where);
                $where['ORDER'] = ['sort' => $sortDir];
                $where['LIMIT'] = [$offset, $size];
                $Con = $DB->select('class', '*', $where);
                dier(['code' => 1, 'data' => $Con ?: [], 'count' => $count]);
                break;
            case 'updateClassSort':
                // 更新单个分类排序
                global $conf;
                test(['id|e'], '', $Data);

                // 如果传了 action 参数（'top' 或 'bottom'），自动计算 sort 值
                if (isset($Data['action']) && in_array($Data['action'], ['top', 'bottom'])) {
                    $sortDirection = isset($conf['sort']) ? $conf['sort'] : 'DESC';

                    if ($Data['action'] === 'top') {
                        // 置顶：根据排序方向设置最大值或最小值
                        if ($sortDirection === 'DESC') {
                            // DESC：数字越大越靠前，置顶需要设置为最大值+1
                            $maxSort = $DB->max('class', 'sort', []);
                            $newSort = ($maxSort !== null) ? $maxSort + 1 : 1;
                        } else {
                            // ASC：数字越小越靠前，置顶需要设置为最小值-1
                            $minSort = $DB->min('class', 'sort', []);
                            $newSort = ($minSort !== null && $minSort > 0) ? $minSort - 1 : 0;
                        }
                    } else {
                        // 置底：根据排序方向设置最小值或最大值
                        if ($sortDirection === 'DESC') {
                            // DESC：数字越大越靠前，置底需要设置为最小值-1
                            $minSort = $DB->min('class', 'sort', []);
                            $newSort = ($minSort !== null && $minSort > 0) ? $minSort - 1 : 0;
                        } else {
                            // ASC：数字越小越靠前，置底需要设置为最大值+1
                            $maxSort = $DB->max('class', 'sort', []);
                            $newSort = ($maxSort !== null) ? $maxSort + 1 : 1;
                        }
                    }

                    $Data['sort'] = $newSort;
                } else {
                    // 兼容旧版本：直接传 sort 值
                    test(['sort|e'], '', $Data);
                }

                $Count = $DB->update('class', ['sort' => $Data['sort']], ['cid' => $Data['id']])->rowCount();
                if ($Count > 0) {
                    dies(1, "排序更新成功");
                } else {
                    dies(-1, "排序更新失败");
                }
                break;
            case 'updateClassSortBatch':
                $DB = SQL::DB();
                // 批量更新分类排序
                test(['sortData|e'], '', $Data);
                if (!is_array($Data['sortData']) || empty($Data['sortData'])) {
                    dies(-1, "排序数据格式错误");
                }

                $successCount = 0;
                $failedCount = 0;
                $errorMessages = [];
                $totalCount = count($Data['sortData']);

                try {
                    // 预先获取所有分类ID，减少数据库查询
                    $classIds = array_column($Data['sortData'], 'id');
                    $classIds = array_filter($classIds, function ($id) {
                        return is_numeric($id) && $id > 0;
                    });

                    $existingClasses = [];
                    if (!empty($classIds)) {
                        $result = $DB->select('class', ['cid', 'name', 'sort'], ['cid' => $classIds]);
                        foreach ($result as $class) {
                            $existingClasses[$class['cid']] = $class;
                        }
                    }

                    foreach ($Data['sortData'] as $index => $item) {
                        // 验证必填字段
                        if (!isset($item['id']) || !isset($item['sort'])) {
                            $failedCount++;
                            $errorMessages[] = "第" . ($index + 1) . "条数据缺少必要字段（id或sort）";
                            continue;
                        }

                        $cid = intval($item['id']);
                        $sort = $item['sort'];

                        // 验证分类ID是否有效
                        if ($cid <= 0) {
                            $failedCount++;
                            $errorMessages[] = "第" . ($index + 1) . "条数据的分类ID无效";
                            continue;
                        }

                        // 验证分类是否存在
                        if (!isset($existingClasses[$cid])) {
                            $failedCount++;
                            $errorMessages[] = "分类ID {$cid} 不存在";
                            continue;
                        }

                        // 验证排序值是否合法
                        if (!is_numeric($sort)) {
                            $failedCount++;
                            $errorMessages[] = "分类「{$existingClasses[$cid]['name']}」的排序值必须是数字";
                            continue;
                        }

                        $newSort = intval($sort);

                        // 检查排序值是否有变化
                        if ($existingClasses[$cid]['sort'] == $newSort) {
                            $failedCount++;
                            $errorMessages[] = "分类「{$existingClasses[$cid]['name']}」的排序值未变化（当前已是{$newSort}）";
                            continue;
                        }

                        // 执行更新
                        $count = $DB->update('class', ['sort' => $newSort], ['cid' => $cid])->rowCount();
                        if ($count > 0) {
                            $successCount++;
                        } else {
                            $failedCount++;
                            $errorMessages[] = "分类「{$existingClasses[$cid]['name']}」更新失败";
                        }
                    }
                } catch (Exception $e) {
                    dies(-1, "排序更新异常：" . $e->getMessage());
                }

                // 根据结果返回不同的消息
                if ($successCount > 0 && $failedCount === 0) {
                    dies(1, "成功更新{$successCount}个分类排序");
                } elseif ($successCount > 0 && $failedCount > 0) {
                    $errorMsg = "成功更新{$successCount}个，失败{$failedCount}个";
                    if (!empty($errorMessages)) {
                        $errorMsg .= "。失败原因：" . implode("；", array_slice($errorMessages, 0, 3));
                        if (count($errorMessages) > 3) {
                            $errorMsg .= "等";
                        }
                    }
                    dies(1, $errorMsg);
                } else {
                    $errorMsg = "排序更新失败";
                    if (!empty($errorMessages)) {
                        $errorMsg .= "：" . implode("；", array_slice($errorMessages, 0, 3));
                        if (count($errorMessages) > 3) {
                            $errorMsg .= "等";
                        }
                    } else {
                        $errorMsg .= "，未能更新任何分类";
                    }
                    dies(-1, $errorMsg);
                }
                break;
            case 'qianyi':
                dies(-1, "功能已移除！");
            case 'getjsjData':
                MainAjax::getjsjData($Data);
                break;
            case 'hc':
                dies(-1, "功能已移除");
                break;
            case 'tuichu':
                MainAjax::tuichu($Data);
                break;
            case 'getTable':
                dies(-1, "功能已移除！");
                break;
            case 'qianyi_data':
                dies(-1, "功能已移除！");
            case 'jieya':
                dies(-1, '在线解压升级已关闭');
                $archivePath = adminSafeTempPath((isset($Data['filePath']) ? $Data['filePath'] : ''));
                if ($archivePath === false) {
                    dies(-1, '压缩包路径非法，仅允许 temp 目录下的 zip 文件');
                }
                if (strtolower(pathinfo($archivePath, PATHINFO_EXTENSION)) !== 'zip') {
                    dies(-1, '仅支持 zip 格式安装包');
                }

                // 设置实时输出
                header('Content-Type: text/plain; charset=utf-8');
                header('X-Accel-Buffering: no'); // Nginx: 禁用代理缓冲

                // 开启输出缓冲
                ob_start();

                // 允许脚本在用户断开后继续运行
                ignore_user_abort(true);
                // 移除最大执行时间限制
                set_time_limit(0);

                echo "开始升级流程...\n";
                echo str_repeat("=", 50) . "\n";
                ob_flush();
                flush();

                // 使用uploads目录作为临时解压目录
                $tempExtractPath = $_SERVER['DOCUMENT_ROOT'] . '/temp/temp_extract_' . time() . '_' . mt_rand(1000, 9999);

                echo "正在解压安装包...\n";
                ob_flush();
                flush();

                $result = Order::extractArchive($archivePath, $tempExtractPath);

                if ($result['code'] == 1) {
                    echo "✓ 解压成功！\n";
                    echo str_repeat("-", 50) . "\n";
                    ob_flush();
                    flush();

                    // 解压成功后，先收集需要覆盖的文件列表
                    $finalPath = $_SERVER['DOCUMENT_ROOT'];
                    $isWindows = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');

                    // 在Linux系统上，如果存在root权限文件，先尝试批量删除
                    if (!$isWindows && function_exists('shell_exec')) {
                        echo "正在扫描需要覆盖的文件...\n";
                        ob_flush();
                        flush();

                        $filesToDelete = [];
                        $iterator = new RecursiveIteratorIterator(
                            new RecursiveDirectoryIterator($tempExtractPath, RecursiveDirectoryIterator::SKIP_DOTS),
                            RecursiveIteratorIterator::SELF_FIRST
                        );

                        foreach ($iterator as $item) {
                            if (!$item->isDir()) {
                                $relativePath = substr($item->getPathname(), strlen($tempExtractPath) + 1);
                                $targetPath = $finalPath . DIRECTORY_SEPARATOR . $relativePath;
                                if (file_exists($targetPath)) {
                                    $filesToDelete[] = ['relative' => $relativePath, 'full' => $targetPath];
                                }
                            }
                        }

                        echo "发现 " . count($filesToDelete) . " 个文件需要覆盖\n";
                        echo str_repeat("-", 50) . "\n";
                        ob_flush();
                        flush();

                        // 如果有文件需要删除，批量执行（使用sudo）
                        if (count($filesToDelete) > 0) {
                            echo "开始删除旧文件...\n";
                            ob_flush();
                            flush();

                            $successCount = 0;
                            $failCount = 0;

                            foreach ($filesToDelete as $fileInfo) {
                                $fileToDelete = $fileInfo['full'];
                                $relativePath = $fileInfo['relative'];
                                $escapedPath = escapeshellarg($fileToDelete);

                                // 首先尝试普通删除
                                if (@unlink($fileToDelete)) {
                                    $successCount++;
                                } else {
                                    // 如果失败，尝试使用sudo（需要配置免密码sudo）
                                    $output = @shell_exec("sudo rm -f {$escapedPath} 2>&1");
                                    if (!file_exists($fileToDelete)) {
                                        $successCount++;
                                    } else {
                                        $failCount++;
                                    }
                                }
                            }

                            echo "删除完成\n";
                            echo str_repeat("-", 50) . "\n";
                            ob_flush();
                            flush();
                        }
                    }

                    // 移动文件到最终目录
                    echo "正在复制新文件...\n";
                    ob_flush();
                    flush();

                    $moveResult = Order::moveExtractedFiles($tempExtractPath, $finalPath);

                    if ($moveResult['code'] == 1) {
                        echo "✓ 文件复制成功！\n";
                        echo str_repeat("-", 50) . "\n";
                        ob_flush();
                        flush();

                        // 清理临时目录
                        echo "正在清理临时文件...\n";
                        ob_flush();
                        flush();

                        Order::removeDirectory($tempExtractPath);
                        echo "✓ 临时文件清理完成\n";
                        echo str_repeat("-", 50) . "\n";
                        ob_flush();
                        flush();

                        // Linux系统自动修复权限
                        if (!$isWindows) {
                            try {
                                echo "正在修复文件权限...\n";
                                ob_flush();
                                flush();

                                // 自动尝试修复权限
                                $webUser = self::detectWebServerUser();
                                if (function_exists('shell_exec')) {
                                    // 使用escapeshellarg防止命令注入
                                    $escapedWebUser = escapeshellarg($webUser);
                                    $escapedPath = escapeshellarg($finalPath);
                                    @shell_exec("sudo chown -R {$escapedWebUser}:{$escapedWebUser} {$escapedPath} 2>&1");
                                    @shell_exec("sudo find {$escapedPath} -type d -exec chmod 755 {} \\; 2>&1");
                                    @shell_exec("sudo find {$escapedPath} -type f -exec chmod 755 {} \\; 2>&1");
                                    echo "✓ 权限修复成功: {$webUser}:{$webUser} (755)\n";
                                }
                            } catch (Exception $e) {
                                echo "⚠ 权限修复失败，建议手动执行权限修复命令\n";
                            }
                            ob_flush();
                            flush();
                        }

                        echo str_repeat("=", 50) . "\n";
                        echo "✓ 升级完成！\n";
                        echo "\n提示: 请稍后进行数据校准以确保系统正常运行\n";

                        ob_flush();
                        flush();
                        ob_end_flush();
                    } else {
                        echo "✗ 文件复制失败: " . $moveResult['msg'] . "\n";
                        echo "文件已解压到: " . $tempExtractPath . "\n";
                        ob_flush();
                        flush();
                        ob_end_flush();
                    }
                } else {
                    echo "✗ 解压失败: " . $result['msg'] . "\n";
                    ob_flush();
                    flush();
                    ob_end_flush();
                }
                break;
            case 'fixPermissions':
                self::fixPermissions($Data);
                break;
            case 'UP':
                MainAjax::UP($Data);
                break;
            case 'setLogin':
                MainAjax::setLogin($Data);
                break;
            case 'getTx':
                $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
                $SQL = [];
                if (!empty($Data['username'])) {
                    $SQL['username'] = $Data['username'];
                }
                if (!empty($Data['type'])) {
                    $SQL['type'] = $Data['type'];
                }
                $Count = $DB->count('tixian', '*', $SQL);

                $SQL['ORDER'] = ['id' => 'DESC'];
                $SQL['LIMIT'] = [$Data['page'], $Data['size']];

                $List = $DB->select('tixian', '*', $SQL);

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

                dier(['code' => 1, 'count' => $Count, 'data' => $List, 'available_types' => $availableTypeList]);
                break;
            case 'bohui':
                if (empty($Data['id'])) {
                    dies(-1, "条件错误，操作失败！");
                }

                $Tixian = $DB->get('tixian', '*', ['id' => $Data['id']]);
                if (!$Tixian) {
                    dies(-1, "条件错误，操作失败！");
                }

                // 检查提现申请状态，只有待审核（code=0）的才能驳回
                if ($Tixian['code'] != 0) {
                    dies(-1, "该提现申请已处理，无法驳回！");
                }

                $User = $DB->get('user', '*', ['id' => $Tixian['uid']]);
                if (!$User) {
                    dies(-1, "用户不存在，操作失败！");
                }

                // 更新提现申请状态为驳回
                $Re = $DB->update('tixian', ['code' => 2, 'msg' => $Data['msg'], 'endtime' => $date], ['id' => $Data['id']]);
                if ($Re) {
                    // 返还余额给用户（无论是否有微信都要返还）
                    userBalanceOperation($Tixian['uid'], +$Tixian['money']);

                    // 记录用户日志（无论是否有微信都要记录）
                    userlog('提现驳回', "您的提现申请被驳回，驳回编号为 {$Tixian['id']}，提现金额：{$Tixian['money']}元，驳回原因：{$Data['msg']}，金额已返还到账户", +$Tixian['money'], $Tixian['uid']);

                    // 如果有微信，发送微信推送通知
                    if (!empty($User['wx'])) {
                        wxpush(
                            $User['wx'],
                            '提现审核驳回',
                            "驳回金额：{$Tixian['money']}<br/>驳回原因：" . $Data['msg'] . "<br/>驳回编号：" . $Tixian['id']
                        );
                    }
                    dies(1, "成功驳回");
                }
                dies(-1, "驳回失败");
                break;
            case 'testDl':
                self::testDl();
                break;
            case 'tongguo':
                if (empty($Data['id'])) {
                    dies(-1, "条件错误，操作失败！");
                }
                $Tixian = $DB->get('tixian', '*', ['id' => $Data['id']]);
                if (!$Tixian) {
                    dies(-1, "条件错误，操作失败！");
                }

                // 检查提现方式是否可用
                if (!isWithdrawTypeAvailable($Tixian['type'])) {
                    $typeName = getWithdrawTypeName($Tixian['type']);
                    dies(-1, "当前系统不支持{$typeName}提现方式，无法通过此提现申请！");
                }

                $User = $DB->get('user', '*', ['id' => $Tixian['uid']]);
                $Re = $DB->update('tixian', ['code' => 1, 'endtime' => $date], ['id' => $Data['id']]);
                userlog('提现通过', "您的提现申请已通过，提现编号为 {$Tixian['id']}，提现金额：{$Tixian['money']}，打款金额：{$Tixian['price']}", 0, $Tixian['uid']);
                if (!empty($User['wx'])) {
                    wxpush($User['wx'], '提现通过', "提现金额：{$Tixian['money']}<br/>打款金额：{$Tixian['price']}<br/>审批编号：" . $Tixian['id']);
                }
                dies(1, "操作成功");
                break;
            case 'delWk':
                OrderAjax::delWk($Data);
                break;
            case 'clearAllOrders':
                OrderAjax::clearAllOrders();
                break;
            case 'upGradeUser':
                $DB->update('user', ['grade' => $Data['grade']], ['id' => $Data['id']]);
                dies(1, "修改成功");
                break;
            case 'updateName':
                $ids = is_array((isset($Data['id']) ? $Data['id'] : null)) ? $Data['id'] : explode(',', (string) ((isset($Data['id']) ? $Data['id'] : '')));
                $ids = array_values(array_filter(array_map('intval', $ids)));
                if (empty($ids)) {
                    dies(-1, '参数错误');
                }
                if (empty($Data['field'])) {
                    $Res = $DB->update('goods', ['name' => (string) ((isset($Data['value']) ? $Data['value'] : ''))], ['id' => $ids])->rowCount();
                } else {
                    $field = (string) $Data['field'];
                    $value = (string) ((isset($Data['value']) ? $Data['value'] : ''));
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $sql = "UPDATE sky_goods SET name = REPLACE(name, ?, ?) WHERE id IN ({$placeholders}) AND name LIKE ?";
                    $params = array_merge([$field, $value], $ids, ['%' . $field . '%']);
                    $stmt = $DB->pdo->prepare($sql);
                    $stmt->execute($params);
                    $Res = $stmt->rowCount();
                }
                dies(1, "成功修改了{$Res}条数据！");
                break;
            case 'jiaodan':
                if (empty($Data['id'])) {
                    dies(-1, "交单信息错误");
                }
                Order::addOrder($Data, 2);
                break;
            case 'upUserData2':
                switch ($Data['type']) {
                    case 1:
                        $User = $DB->get('user', '*', ['prefix' => $Data['value']]);
                        if ($User && $User['id'] != $Data['id']) {
                            dies(-1, "前缀已被使用！");
                        }
                        if ($User && $User['id'] == $Data['id']) {
                            dies(-1, "什么都没有修改");
                        }
                        $DB->update('user', ['prefix' => $Data['value']], ['id' => $Data['id']]);
                        userlog('修改域名', "管理员将您的域名前缀修改为({$Data['value']})", 0, $Data["id"]);
                        break;
                    case 2:
                        $DB->update('user', ['domain' => $Data['value']], ['id' => $Data['id']]);
                        userlog('修改域名', "管理员将您的域名主体修改为({$Data['value']})", 0, $Data["id"]);
                        break;
                    default:
                        dies(-1, "不存在的type");
                        break;
                }
                dies(1, "操作成功");
                break;
            case 'updateImage':
                $Count = $DB->update('goods', ['image' => $Data['value']], ['id' => $Data['id']])->rowCount();
                dies(1, "成功修改了{$Count}条数据！");
                break;
            case 'tongbuFun':
                Order::tongbuFun();
                break;
            case 'addToken':
                if ($Data['num'] <= 0) {
                    dies(-1, "数量错误");
                }
                if ($Data['money'] <= 0) {
                    dies(-1, "金额错误");
                }
                // 验证卡密类型，默认为余额卡密
                $tokenType = isset($Data['type']) && in_array($Data['type'], [1, 2, 3]) ? $Data['type'] : 2;

                if ($Data['type'] == 1 && is_auth()) {
                    dies(-1, "消费卡密为高级版专享功能！");
                }

                // 处理限制等级，只有消费卡密才有限制等级
                $limitGrade = null;
                if ($tokenType == 1 && isset($Data['limit_grade']) && !empty($Data['limit_grade'])) {
                    $limitGrade = intval($Data['limit_grade']);
                }

                $SQL = [];
                for ($i = 0; $i < $Data['num']; $i++) {
                    $tokenData = [
                        'name' => $Data['name'],
                        'token' => uuid(),
                        'money' => $Data['money'],
                        'type' => $tokenType,
                        'addtime' => $date
                    ];

                    // 只有消费卡密才添加限制等级字段
                    if ($tokenType == 1) {
                        $tokenData['limit_grade'] = (isset($limitGrade) ? $limitGrade : 0);
                    }

                    $SQL[] = $tokenData;
                }
                $Count = $DB->insert('money_token', $SQL)->rowCount();
                dies(1, "成功添加了 $Count 条卡密！");
                break;
            case 'plget':
                $Count = $DB->update('money_token', ['code' => 2], ['id' => $Data['id']])->rowCount();
                dies(1, "成功修改了 $Count 条卡密！");
                break;
            case 'delete_token':
                $Count = $DB->delete('money_token', ['id' => explode(",", $Data['id'])])->rowCount();
                dies(1, "成功删除了 $Count 条卡密！");
                break;
            case 'getMoneyList':
                $page = max(1, intval((isset($Data['page']) ? $Data['page'] : 1)));
                $size = max(1, min(200, intval((isset($Data['size']) ? $Data['size'] : 10))));
                $offset = ($page === 1) ? 0 : (($page - 1) * $size);
                $SQL = [];
                if (!empty($Data['name']) || (isset($Data['name']) && $Data['name'] === '0')) {
                    $field = adminSafeSearchField((isset($Data['type']) ? $Data['type'] : ''), ['name[~]', 'token[~]', 'type', 'code', 'money']);
                    if ($field === null) {
                        dies(-1, '非法搜索字段');
                    }
                    $SQL[$field] = $Data['name'];
                }
                $Count = $DB->count('money_token', $SQL);

                $SQL['LIMIT'] = [$offset, $size];
                $SQL['ORDER'] = ['id' => 'DESC', 'code' => 'DESC'];
                $Res = $DB->select('money_token', '*', $SQL);

                // 确保每个卡密都有type字段，如果没有则设为默认值2（余额卡密）
                // 同时处理限制等级信息
                $gradeMap = [];
                if (!empty($Res)) {
                    // 获取所有等级信息用于映射
                    $grades = $DB->select('grade', ['id', 'name'], []);
                    foreach ($grades as $grade) {
                        $gradeMap[$grade['id']] = $grade['name'];
                    }
                }

                foreach ($Res as &$item) {
                    if (!isset($item['type']) || empty($item['type'])) {
                        $item['type'] = 2;
                    }

                    // 处理限制等级显示
                    if ($item['type'] == 1 && isset($item['limit_grade']) && !empty($item['limit_grade'])) {
                        $item['limit_grade_name'] = isset($gradeMap[$item['limit_grade']]) ? $gradeMap[$item['limit_grade']] : '未知等级';
                    } else {
                        $item['limit_grade_name'] = $item['type'] == 1 ? '无限制' : '不适用';
                    }
                }

                dier(['code' => 1, 'data' => $Res, 'count' => $Count]);
                break;
            case 'getlog':
                $page = max(1, intval((isset($Data['page']) ? $Data['page'] : 1)));
                $size = max(1, min(200, intval((isset($Data['size']) ? $Data['size'] : 10))));
                $offset = ($page === 1) ? 0 : (($page - 1) * $size);

                $SQL = [];
                $type = (string) ((isset($Data['type']) ? $Data['type'] : ''));
                $allowTypes = ['type', 'url[~]', 'header[~]', 'post[~]', 'resp[~]', 'addtime'];
                if ($type !== '' && !in_array($type, $allowTypes, true)) {
                    dies(-1, '非法搜索字段');
                }

                switch ($type) {
                    case 'addtime':
                        if (!empty($Data['name'])) {
                            $SQL['addtime[>=]'] = $Data['name'][0];
                            $SQL['addtime[<=]'] = $Data['name'][1];
                        }
                        break;
                    case '':
                        break;
                    default:
                        if (!empty($Data['name'])) {
                            $SQL[$type] = $Data['name'];
                        }
                        break;
                }
                try {
                    $Count = $DB->count('log', $SQL);

                    $SQL['LIMIT'] = [$offset, $size];
                    $SQL['ORDER'] = ['id' => 'DESC'];
                    $Res = $DB->select('log', '*', $SQL);
                    dier(['code' => 1, 'data' => $Res, 'count' => $Count]);
                } catch (\Throwable $th) {
                    dies(-1, "获取失败！内容：" . $th->getMessage());
                }

                break;
            case 'getWkData':
                OrderAjax::getWkData($Data);
                break;
            case 'getCourses':
                OrderAjax::getCourses($Data);
                break;
            case 'set':
                unset($Data['act']);
                global $dbconfig;

                // 服务端托管的安全配置不允许通过通用配置保存被覆盖
                foreach (['admin_jwt_secret', 'admin_session_epoch', 'admin_token', 'login_ip'] as $managedKey) {
                    unset($Data[$managedKey]);
                }
                if (array_key_exists('token', $Data)) {
                    $newToken = is_scalar($Data['token']) ? trim((string) $Data['token']) : '';
                    $oldToken = isset($conf['token']) ? (string) $conf['token'] : '';
                    if ($newToken === '' || ($newToken !== $oldToken && strlen($newToken) < 8)) {
                        dies(-1, "后台登录密钥不能为空，修改后长度不能少于8位！");
                    }
                    $Data['token'] = $newToken;
                }

                //验证邀请码是否重复
                if ($Data['is_reg'] == 1) {
                    if (empty($Data['invitationCode'])) {
                        dies(-1, "你开启了邀请码注册，但您未设置管理员邀请码，请设置后再试！");
                    }
                    if ($DB->count('user', '*', ['invite_code' => $Data['invitationCode']]) > 0) {
                        dies(-1, "管理员邀请码已重复！");
                    }
                }

                // 富文本公告字段：原样入库，仅长度上限（rich-html-unfiltered，禁止 sanitize）
                $MaxRichHTMLBytes = 256 * 1024;
                $richNoticeKeys = ['topDocs', 'content', 'orderAlert', 'userLoginAlert', 'userInviteAlert', 'userAlert'];
                foreach ($richNoticeKeys as $richKey) {
                    if (isset($Data[$richKey]) && strlen((string) $Data[$richKey]) > $MaxRichHTMLBytes) {
                        dies(-1, "公告内容过大（{$richKey}）");
                    }
                }

                // 性能优化：使用Medoo事务批量更新数据库
                $transactionResult = $DB->action(function ($database) use ($Data) {
                    foreach ($Data as $k => $v) {
                        // 原样写 V，不做 strip_tags / htmlspecialchars
                        $result = $database->update('config', ['V' => $v], ['K' => $k]);
                        if ($result === false) {
                            return false; // 触发回滚
                        }
                    }
                    return true; // 提交事务
                });

                if ($transactionResult === false) {
                    dies(-1, "数据库保存失败");
                }

                // 性能优化：一次性获取所有配置
                $Res = $DB->select('config', '*');
                $conf = [];
                foreach ($Res as $k) {
                    $conf[$k['K']] = $k['V'];
                }

                // 性能优化：合并配置更新，只调用一次ModifyFileContents
                $dbconfig = array_merge($dbconfig, [
                    'db_type' => $Data['db_type'],
                    'redis_code' => $conf['redis_code'],
                    'redis_host' => $conf['redis_host'],
                    'redis_pass' => $conf['redis_pass'],
                    'redis_port' => $conf['redis_port'],
                    'redis_db' => $conf['redis_db'],
                    'zhuzhan' => $conf['zhuzhan'],
                    'debug_error_reporting' => (isset($conf['debug_error_reporting']) ? $conf['debug_error_reporting'] : 0),
                ]);

                $fileResult = ModifyFileContents($dbconfig);
                if ($fileResult['code'] !== 1) {
                    dies(-1, "配置文件保存失败: " . $fileResult['msg']);
                }

                // 性能优化：处理Redis缓存更新和清理
                try {
                    if ($dbconfig['redis_code'] == 1 && $Data['redis_code'] == 1) {
                        $redis = Redis();
                        if ($redis) {
                            // 先清除旧的缓存（使用旧的zhuzhan值）
                            $oldRedisKey = md5($dbconfig['zhuzhan']);
                            $redis->del($oldRedisKey);

                            // 如果新配置启用了Redis，设置新的缓存
                            if ($Data['redis_code'] == 1) {
                                $newRedisKey = md5($conf['zhuzhan']);
                                $packed = xuliehua($conf);
                                $redis->set($newRedisKey, $packed, 3600);
                            }
                        } else {
                            // Redis连接失败不影响主流程
                            error_log("Redis连接失败，跳过Redis缓存更新");
                        }
                    }
                } catch (\Throwable $th) {
                    // Redis操作失败不影响主流程，只记录日志
                    error_log("Redis操作失败: " . $th->getMessage());
                }

                dies(1, "保存成功");
                break;
            case 'get':
                global $dbconfig;
                $Con = $DB->select('config', '*');
                $Con = self::setObj($Con);
                unset($Con['admin_jwt_secret'], $Con['admin_session_epoch'], $Con['admin_token']);
                $Con['db_type'] = $dbconfig['db_type'];
                dier(['code' => 1, 'data' => $Con]);
                break;
            case 'pldel':
                self::pldel($Data);
                break;
            case 'getUp':
                MainAjax::getUp($Data);
                break;
            case 'login':
                MainAjax::login($Data);
                break;
            case 'getGoodsArr':
                dier(getGoodsArr($Data, $Data['type'], $Data['type']));
                break;
            case 'addUrl':
                Order::addUrl($Data);
                break;
            case 'getUrl':
                Order::getUrl($Data);
                break;
            case 'delUrl':
                Order::delUrl($Data);
                break;
            case 'clearCache':
                $Res = $DB->get('url', '*', ['id' => $Data['id']]);
                if (empty($Res)) {
                    dies(-1, "货源不存在");
                }
                fileSession::deleteUserCache($Res['class_name'] . 'GoodsList_' . $Data['id'], 2);
                dies(1, "缓存清理成功");
                break;
            case 'toggleMonitor':
                // 切换监控状态
                test(['id|e']);
                $id = intval($Data['id']);
                $status = intval($Data['status']);

                if ($id <= 0) {
                    dies(-1, "参数错误");
                }

                if ($status !== 0 && $status !== 1) {
                    dies(-1, "状态参数错误");
                }

                // 检查货源是否存在
                $Res = $DB->get('url', '*', ['id' => $id]);
                if (empty($Res)) {
                    dies(-1, "货源不存在");
                }

                // 更新监控状态
                $updateResult = $DB->update('url', ['ext1' => $status], ['id' => $id]);
                if ($updateResult->rowCount() > 0) {
                    $statusText = $status == 1 ? '开启' : '关闭';
                    dies(1, "监控状态已{$statusText}");
                } else {
                    dies(-1, "状态更新失败");
                }
                break;
            case 'toggleStatus':
                // 切换接口状态
                test(['id|e']);
                $id = intval($Data['id']);
                $status = intval($Data['status']);

                if ($id <= 0) {
                    dies(-1, "参数错误");
                }

                if ($status !== 0 && $status !== 1) {
                    dies(-1, "状态参数错误");
                }

                // 检查货源是否存在
                $Res = $DB->get('url', '*', ['id' => $id]);
                if (empty($Res)) {
                    dies(-1, "货源不存在");
                }

                // 更新接口状态
                $updateResult = $DB->update('url', ['ext2' => $status], ['id' => $id]);
                if ($updateResult->rowCount() > 0) {
                    $statusText = $status == 1 ? '启用' : '关闭';
                    dies(1, "接口状态已{$statusText}");
                } else {
                    dies(-1, "状态更新失败");
                }
                break;
            case 'plGradeUser':
                test(['uid|e']);
                $Count = $DB->update('user', ['grade' => $Data['grade']], ['id' => $Data['uid']])->rowCount();
                dies(1, "成功修改了" . $Count . "条数据");
                break;
            case 'GradeUpdate':
                if (is_auth()) {
                    $Count = $DB->count('grade', '*');
                    if ($Count >= 3) {
                        dies(-1, "普通版最多添加3个等级！");
                    }
                }
                if (!is_numeric($Data['value'])) {
                    dies(-1, "折扣须为数字");
                }

                if ($Data['value'] > 100) {
                    dies(-1, "折扣必须小于100");
                }

                if (!empty($Data['id'])) {
                    $DB->update('grade', ['type' => $Data['type'], 'price' => $Data['price'], 'name' => $Data['name'], 'value' => (isset($Data['value']) ? $Data['value'] : 0)], ['id' => $Data['id']]);
                } else {
                    $DB->insert('grade', ['type' => $Data['type'], 'price' => $Data['price'], 'value' => (isset($Data['value']) ? $Data['value'] : 0), 'addtime' => $date, 'name' => $Data['name']]);
                }
                dies(1, "操作成功");
                break;
            case 'getGrade':
                if (is_auth()) {
                    $Resp = $DB->select('grade', '*');
                    if (count($Resp) >= 3) {
                        unset($Resp[0]);
                        unset($Resp[1]);
                        unset($Resp[2]);
                        $ids = array_column($Resp, 'id');
                        $DB->delete('grade', ['id' => $ids]);
                    }
                }
                $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
                $SQL = [];
                if (!empty($Data['name'])) {
                    $SQL['name[~]'] = $Data['name'];
                }
                $Count = $DB->count('grade', $SQL);
                $SQL['ORDER'] = ['id' => 'ASC'];
                $SQL['LIMIT'] = [$Data['page'], $Data['size']];
                $Res = $DB->select('grade', '*', $SQL);

                dier(['code' => 1, 'data' => $Res, 'count' => $Count]);
                break;
            case 'addGoods':
                Order::addGoods($Data);
                break;
            case 'getGoods':
                Order::getGoods($Data);
                break;
            case 'updateGoodsSort':
                // 更新单个商品排序
                global $conf;
                test(['id|e'], '', $Data);

                // 如果传了 action 参数（'top' 或 'bottom'），自动计算 sort 值
                if (isset($Data['action']) && in_array($Data['action'], ['top', 'bottom'])) {
                    $sortDirection = isset($conf['sort']) ? $conf['sort'] : 'DESC';

                    if ($Data['action'] === 'top') {
                        // 置顶：根据排序方向设置最大值或最小值
                        if ($sortDirection === 'DESC') {
                            // DESC：数字越大越靠前，置顶需要设置为最大值+1
                            $maxSort = $DB->max('goods', 'sort', ['code' => 1]);
                            $newSort = ($maxSort !== null) ? $maxSort + 1 : 1;
                        } else {
                            // ASC：数字越小越靠前，置顶需要设置为最小值-1
                            $minSort = $DB->min('goods', 'sort', ['code' => 1]);
                            $newSort = ($minSort !== null && $minSort > 0) ? $minSort - 1 : 0;
                        }
                    } else {
                        // 置底：根据排序方向设置最小值或最大值
                        if ($sortDirection === 'DESC') {
                            // DESC：数字越大越靠前，置底需要设置为最小值-1
                            $minSort = $DB->min('goods', 'sort', ['code' => 1]);
                            $newSort = ($minSort !== null && $minSort > 0) ? $minSort - 1 : 0;
                        } else {
                            // ASC：数字越小越靠前，置底需要设置为最大值+1
                            $maxSort = $DB->max('goods', 'sort', ['code' => 1]);
                            $newSort = ($maxSort !== null) ? $maxSort + 1 : 1;
                        }
                    }

                    $Data['sort'] = $newSort;
                } else {
                    // 兼容旧版本：直接传 sort 值
                    test(['sort|e'], '', $Data);
                }

                $Count = $DB->update('goods', ['sort' => $Data['sort']], ['id' => $Data['id']])->rowCount();
                if ($Count > 0) {
                    dies(1, "排序更新成功");
                } else {
                    dies(-1, "排序更新失败");
                }
                break;
            case 'updateSort':
                // 批量更新商品排序
                test(['sortData|e'], '', $Data);
                if (!is_array($Data['sortData']) || empty($Data['sortData'])) {
                    dies(-1, "排序数据格式错误");
                }
                $successCount = 0;
                foreach ($Data['sortData'] as $item) {
                    if (isset($item['id']) && isset($item['sort'])) {
                        $count = $DB->update('goods', ['sort' => $item['sort']], ['id' => $item['id']])->rowCount();
                        if ($count > 0) {
                            $successCount++;
                        }
                    }
                }
                if ($successCount > 0) {
                    dies(1, "成功更新{$successCount}个商品排序");
                } else {
                    dies(-1, "排序更新失败");
                }
                break;
            case 'goodsPriceFun':
                test(['type|e', 'value|e', 'id|e'], '', $Data);
                $SQL = [];
                switch ($Data['type']) {
                    case 1:
                        $SQL['price[+]'] = $Data['value'];
                        break;
                    case 2:
                        $SQL['price[-]'] = $Data['value'];
                        break;
                    case 3:
                        $SQL['price'] = $Data['value'];
                        break;
                    default:
                        dies(-1, "类型错误");
                        break;
                }
                $Count = $DB->update('goods', $SQL, ['id' => $Data['id']])->rowCount();
                dies(1, "成功修改了 $Count 条数据！");
                break;
            case 'getWebData':
                $Res = Order::getWebData($Data);
                dier(['code' => 1, 'data' => $Res]);
                break;
            //获取访问统计
            case 'getVisitStats':
                $Res = getIpStats(date('Y-m-d'));
                if (empty($Res)) {
                    $Res['count'] = 0;
                    $Res['zh_num'] = 0;
                    $Res['zh_sum'] = 0;
                    $Res['ips'] = [];
                }
                dier(['code' => 1, 'data' => $Res]);
                break;
            case 'delGoods':
                Order::delGoods($Data);
                break;
            case 'getYh':
                Order::getYh($Data);
                break;
            case 'addYunHei':
                MainAjax::addYunHei($Data);
                break;
            case 'stateFun':
                $count = $DB->update('goods', ['state' => $Data['code']], ['id' => explode(",", $Data['id'])])->rowCount();
                dies(1, "成功操作 " . $count . " 条数据！");
                break;
            case 'updiscountsFun':
                $count = $DB->update('goods', ['discounts' => $Data['discounts']], ['id' => explode(",", $Data['id'])])->rowCount();
                dies(1, "成功操作 " . $count . " 条数据！");
                break;
            case 'image_up':
                error_reporting(0);

                $ImageArr = uploadPictureUser();

                dier($ImageArr);
                break;
            case 'getTxData':
                $Count1 = $DB->count('tixian', ['code' => 0]);
                $Count2 = $DB->count('tixian', ['code' => 1]);
                $Count3 = $DB->count('tixian', ['code' => 2]);
                dier(['code' => 1, 'data' => [$Count1, $Count2, $Count3]]);
                break;
            case 'batchUpdateInput':
                // 批量编辑输入框接口
                self::batchUpdateInput($Data);
                break;
            case 'updateBatchOrder':
                // 批量设置批量下单开关
                self::updateBatchOrder($Data);
                break;
            case 'updateSplitChar':
                // 批量修改拆分符
                self::updateSplitChar($Data);
                break;
            case 'batchUpdatePriceMonitor':
                // 批量编辑价格监控和加价配置
                self::batchUpdatePriceMonitor($Data);
                break;
            case 'updateDocs':
                // 批量修改商品说明
                self::updateDocs($Data);
                break;
            case 'updateSort':
                // 批量设置商品排序
                self::updateSort($Data);
                break;
            case 'getPayments':
                // 获取支付接口列表
                self::getPayments($Data);
                break;
            case 'savePayment':
                // 保存支付接口（添加/编辑）
                self::savePayment($Data);
                break;
            case 'deletePayment':
                // 删除单个支付接口
                self::deletePayment($Data);
                break;
            case 'deletePayments':
                // 批量删除支付接口
                self::deletePayments($Data);
                break;
            case 'togglePaymentStatus':
                // 切换支付接口状态
                self::togglePaymentStatus($Data);
                break;
            case 'getPaymentApiCallLogs':
                self::getPaymentApiCallLogs($Data);
                break;
            case 'getPaymentCallbackLogs':
                self::getPaymentCallbackLogs($Data);
                break;
            // 云节点管理相关接口
            case 'getNodeList':
                MainAjax::getNodeList($Data);
                break;
            case 'getCurrentNode':
                self::getCurrentNode();
                break;
            case 'selectNode':
                MainAjax::selectNode($Data);
                break;
            case 'testNodeConnection':
                MainAjax::testNodeConnection($Data);
                break;
            case 'updateServerIp':
                MainAjax::updateServerIp($Data);
                break;
            case 'getIp':
                dier(['code' => 1, 'data' => userip()]);
                break;
            // 充值订单管理相关接口
            case 'getRechargeOrders':
                self::getRechargeOrders($Data);
                break;
            case 'completeRechargeOrder':
                self::completeRechargeOrder($Data);
                break;
            case 'deleteRechargeOrder':
                self::deleteRechargeOrder($Data);
                break;
            // 商品列表查询接口（用于商品搜索）
            case 'goodsList': {
                    global $conf, $DB, $Data;

                    // 计算分页偏移量
                    $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);

                    // 组装查询条件
                    $SQL = [];

                    // 名称模糊查询时拉满数量并从第一页开始
                    if (!empty($Data['name'])) {
                        $SQL['name[~]'] = $Data['name'];
                        $Data['size'] = 999999;
                        $Data['page'] = 0;
                    }

                    // 限制最大 size 时取消分页偏移
                    if ($Data['size'] > 999) {
                        $Data['page'] = 0;
                    }

                    // 上架中的商品
                    $SQL['code'] = 1;

                    // 指定分类
                    if (!empty($Data['cid'])) {
                        $SQL['cid'] = $Data['cid'];
                    }

                    // 统计总数
                    $Count = $DB->count('goods', $SQL);

                    // 排序与分页
                    $SQL['ORDER'] = ['sort' => $conf['sort']];
                    $SQL['LIMIT'] = [$Data['page'], $Data['size']];

                    // 查询数据
                    $Res = $DB->select('goods', '*', $SQL);

                    // 补充前端所需字段并隐藏 extend
                    foreach ($Res as $k => $v) {
                        $Res[$k]['input'] = getGoodsInputDetails($v);
                        $extendData = json_decode($v['extend'], true);
                        $Res[$k]['batch_order'] = (int)((isset($extendData['batch_order']) ? $extendData['batch_order'] : 0));
                        $Res[$k]['split_char'] = (is_array($extendData) && isset($extendData['split_char'])) ? $extendData['split_char'] : ',';
                        unset($Res[$k]['extend']);
                    }

                    // 计算展示价格
                    $Res = add_price($Res);

                    dier(['code' => 1, 'data' => $Res, 'msg' => "共查询到({$Count})条数据！", 'count' => $Count]);
                }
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

                // 查询商品信息
                $goods = $DB->select('goods', '*', [
                    'id' => $ids,
                    'code' => 1
                ]);

                if (empty($goods)) {
                    dier(['code' => -1, 'msg' => '未找到商品信息']);
                }

                // 处理商品数据（添加input详情和batch_order字段）
                foreach ($goods as $k => $v) {
                    $goods[$k]['input'] = getGoodsInputDetails($v);
                    $ex = json_decode($v['extend'], true);
                    $goods[$k]['batch_order'] = (is_array($ex) && isset($ex['batch_order'])) ? (int)$ex['batch_order'] : 0;
                    unset($goods[$k]['extend']);
                }

                dier(['code' => 1, 'data' => $goods, 'msg' => '查询成功']);
                break;

            // ========== 本地插件系统 ==========
            case 'pluginStoreList':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                dier(['code' => 1, 'data' => PluginManager::storeList()]);
                break;
            case 'pluginInstalledList':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                $rows = PluginManager::getInstalled();
                $list = [];
                foreach ($rows as $row) {
                    $detail = PluginManager::detail($row['plugin_id']);
                    if ($detail) {
                        $list[] = $detail;
                    } else {
                        $list[] = [
                            'id' => $row['plugin_id'],
                            'name' => $row['name'],
                            'version' => $row['version'],
                            'installed' => true,
                            'status' => (int)$row['status'],
                            'missing_files' => true,
                            'description' => $row['description'],
                            'author' => $row['author'],
                            'category' => $row['category'],
                            'config' => json_decode($row['config'] ?: '{}', true) ?: [],
                        ];
                    }
                }
                dier(['code' => 1, 'data' => $list]);
                break;
            case 'pluginDetail':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                if (empty($Data['plugin_id'])) {
                    dies(-1, '缺少 plugin_id');
                }
                $detail = PluginManager::detail($Data['plugin_id']);
                if (!$detail) {
                    dies(-1, '插件不存在');
                }
                dier(['code' => 1, 'data' => $detail]);
                break;
            case 'pluginInstall':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                if (empty($Data['plugin_id'])) {
                    dies(-1, '缺少 plugin_id');
                }
                $enable = !isset($Data['enable']) || (int)$Data['enable'] === 1;
                dier(PluginManager::install($Data['plugin_id'], $enable));
                break;
            case 'pluginUpload':
                dies(-1, '插件上传安装已关闭');
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                    dies(-1, '请上传 zip 插件包');
                }
                $enable = !isset($Data['enable']) || (int)$Data['enable'] === 1;
                dier(PluginManager::installFromZip($_FILES['file']['tmp_name'], $enable));
                break;
            case 'pluginEnable':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                if (empty($Data['plugin_id'])) {
                    dies(-1, '缺少 plugin_id');
                }
                dier(PluginManager::enable($Data['plugin_id']));
                break;
            case 'pluginDisable':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                if (empty($Data['plugin_id'])) {
                    dies(-1, '缺少 plugin_id');
                }
                dier(PluginManager::disable($Data['plugin_id']));
                break;
            case 'pluginUninstall':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                if (empty($Data['plugin_id'])) {
                    dies(-1, '缺少 plugin_id');
                }
                $deleteFiles = !empty($Data['delete_files']);
                dier(PluginManager::uninstall($Data['plugin_id'], $deleteFiles));
                break;
            case 'pluginGetConfig':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                if (empty($Data['plugin_id'])) {
                    dies(-1, '缺少 plugin_id');
                }
                $detail = PluginManager::detail($Data['plugin_id']);
                if (!$detail || empty($detail['installed'])) {
                    dies(-1, '插件未安装');
                }
                dier([
                    'code' => 1,
                    'data' => [
                        'config' => $detail['config'],
                        'config_schema' => (isset($detail['config_schema']) ? $detail['config_schema'] : new \stdClass()),
                    ],
                ]);
                break;
            case 'pluginSaveConfig':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/PluginManager.php';
                if (empty($Data['plugin_id'])) {
                    dies(-1, '缺少 plugin_id');
                }
                $config = (isset($Data['config']) ? $Data['config'] : []);
                if (is_string($config)) {
                    $config = json_decode($config, true);
                }
                dier(PluginManager::saveConfig($Data['plugin_id'], $config));
                break;
            case 'getMenuBadges':
                // 侧栏待办角标：已支付未交单、待审核提现；插件可追加 key
                $badges = [
                    'OrderManagement' => (int) $DB->count('order', [
                        'status' => 1,
                        'code[!]' => 1,
                    ]),
                    'WithdrawalManagement' => (int) $DB->count('tixian', ['code' => 0]),
                ];
                if (function_exists('plugin_filter')) {
                    $filtered = plugin_filter('admin.menu.badges', $badges, [
                        'admin' => true,
                        'ip' => userip(),
                    ]);
                    if (is_array($filtered)) {
                        $badges = $filtered;
                    }
                }
                foreach ($badges as $k => $v) {
                    $badges[$k] = max(0, (int) $v);
                }
                dier(['code' => 1, 'data' => $badges]);
                break;
            case 'pluginMenuFilter':
                // 后台菜单过滤：Vue 传入可序列化菜单树，插件可增删改
                $menus = (isset($Data['menus']) ? $Data['menus'] : []);
                if (is_string($menus)) {
                    $menus = json_decode($menus, true);
                }
                if (!is_array($menus)) {
                    $menus = [];
                }
                if (function_exists('plugin_filter')) {
                    $menus = plugin_filter('admin.menu.filter', $menus, [
                        'admin' => true,
                        'ip' => userip(),
                    ]);
                }
                if (!is_array($menus)) {
                    $menus = [];
                }
                dier(['code' => 1, 'data' => $menus]);
                break;
            case 'aiDevGetConfig':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/AiDevAgent.php';
                dier(['code' => 1, 'data' => AiDevAgent::getPublicConfig()]);
                break;
            case 'aiDevSaveConfig':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/AiDevAgent.php';
                dier(AiDevAgent::saveConfig($Data));
                break;
            case 'aiDevSkills':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/AiDevAgent.php';
                dier(['code' => 1, 'data' => AiDevAgent::listSkills()]);
                break;
            case 'aiDevListModels':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/AiDevAgent.php';
                dier(AiDevAgent::listModels($Data));
                break;
            case 'aiDevChat':
                include_once $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/AiDevAgent.php';
                $msgs = (isset($Data['messages']) ? $Data['messages'] : []);
                if (is_string($msgs)) {
                    $msgs = json_decode($msgs, true);
                }
                $mode = (isset($Data['mode']) ? $Data['mode'] : 'plugin');
                $opts = [];
                if (!empty($Data['model'])) {
                    $opts['model'] = $Data['model'];
                }
                if (array_key_exists('thinking', $Data)) {
                    $opts['thinking'] = $Data['thinking'];
                }
                $wantStream = !empty($Data['stream']) && (string) $Data['stream'] !== '0';
                if ($wantStream) {
                    AiDevAgent::chatStream($msgs, $mode, $opts);
                    exit;
                }
                dier(AiDevAgent::chat($msgs, $mode, $opts));
                break;

            default:
                dies(-1, "接口[$Data[act]]不存在");
                break;
        }
    }

    public static function obj_default($k, $v)
    {
        global $conf;
        if (empty($conf[$k]) || !isset($conf[$k])) {
            return $v;
        }
        return $conf[$k];
    }

    /**
     * 获取充值订单列表
     * @param array $Data 请求数据
     */
    private static function getRechargeOrders($Data)
    {
        global $DB;

        $page = isset($Data['page']) ? intval($Data['page']) : 1;
        $size = isset($Data['size']) ? intval($Data['size']) : 15;
        $offset = ($page - 1) * $size;

        $where = [];

        // 状态筛选
        if (isset($Data['code']) && $Data['code'] !== '') {
            $where['code'] = intval($Data['code']);
        }

        // 订单号搜索
        if (!empty($Data['out_trade_no'])) {
            $where['out_trade_no[~]'] = $Data['out_trade_no'];
        }

        // 用户ID搜索
        if (!empty($Data['uid'])) {
            $where['uid'] = intval($Data['uid']);
        }

        // 时间范围筛选
        if (!empty($Data['start_time']) && !empty($Data['end_time'])) {
            $where['AND'] = [
                'addtime[>=]' => $Data['start_time'] . ' 00:00:00',
                'addtime[<=]' => $Data['end_time'] . ' 23:59:59'
            ];
        }

        // 获取总数
        $count = $DB->count('pay_money', $where);

        // 获取列表数据
        $where['ORDER'] = ['id' => 'DESC'];
        $where['LIMIT'] = [$offset, $size];

        $orders = $DB->select('pay_money', [
            '[>]user' => ['uid' => 'id']
        ], [
            'pay_money.id',
            'pay_money.uid',
            'pay_money.out_trade_no',
            'pay_money.money',
            'pay_money.code',
            'pay_money.type',
            'pay_money.pid',
            'pay_money.addtime',
            'user.username'
        ], $where);

        // 格式化状态文本
        foreach ($orders as &$order) {
            switch ($order['code']) {
                case 0:
                    $order['status_text'] = '待支付';
                    break;
                case 1:
                    $order['status_text'] = '已支付';
                    break;
                case -1:
                    $order['status_text'] = '支付失败';
                    break;
                default:
                    $order['status_text'] = '未知';
            }
        }

        dier(['code' => 1, 'data' => $orders, 'count' => $count]);
    }

    /**
     * 完成充值订单（手动确认）
     * @param array $Data 请求数据
     */
    private static function completeRechargeOrder($Data)
    {
        global $DB;

        if (empty($Data['id'])) {
            dies(-1, "订单ID不能为空");
        }

        $orderId = intval($Data['id']);

        // 获取订单信息
        $order = $DB->get('pay_money', '*', ['id' => $orderId]);
        if (!$order) {
            dies(-1, "订单不存在");
        }
        if ((int) $order['code'] === 1) {
            dies(-1, "已到账，勿重复补单");
        }

        // 开始事务
        $DB->pdo->beginTransaction();

        try {
            $hit = class_exists('EpayPay')
                ? (EpayPay::finalizeRecharge($order['out_trade_no']) ? 1 : 0)
                : $DB->update('pay_money', ['code' => 1], ['id' => $orderId, 'code' => 0]);
            if (is_object($hit)) {
                $hit = $hit->rowCount();
            }
            if ((int) $hit !== 1) {
                $DB->pdo->rollback();
                dies(-1, "已到账，勿重复补单");
            }

            // 增加用户余额
            userBalanceOperation($order['uid'], $order['money']);

            full_charge_activity($order['money'], $order['uid']);


            // 获取用户当前余额信息
            $userData = $DB->get('user', ['money'], ['id' => $order['uid']]);
            $beforeAmount = (isset($userData['money']) ? $userData['money'] : 0);
            $afterAmount = $beforeAmount + $order['money'];

            userlog(
                '充值到账',
                "您的充值订单已到账！订单号：" . $order['out_trade_no'] .
                    "，充值金额：" . number_format($order['money'], 2) . "元" .
                    "，充值前余额：" . number_format($beforeAmount, 2) . "元" .
                    "，充值后余额：" . number_format($afterAmount, 2) . "元", $order['money'], $order['uid']
            );


            $DB->pdo->commit();
            dies(1, "订单完成成功");
        } catch (Exception $e) {
            $DB->pdo->rollback();
            dies(-1, "操作失败：" . $e->getMessage());
        }
    }

    /**
     * 删除充值订单
     * @param array $Data 请求数据
     */
    private static function deleteRechargeOrder($Data)
    {
        global $DB;

        if (empty($Data['id'])) {
            dies(-1, "订单ID不能为空");
        }

        $orderId = intval($Data['id']);

        // 检查订单是否存在
        $order = $DB->get('pay_money', '*', ['id' => $orderId]);
        if (!$order) {
            dies(-1, "订单不存在");
        }

        // 只能删除未支付或支付失败的订单
        if ($order['code'] == 1) {
            dies(-1, "已支付的订单不能删除");
        }

        $result = $DB->delete('pay_money', ['id' => $orderId]);

        if ($result->rowCount() > 0) {
            dies(1, "删除成功");
        } else {
            dies(-1, "删除失败");
        }
    }

    /**
     * 批量编辑输入框接口
     * @param array $Data 请求数据
     */
    private static function batchUpdateInput($Data)
    {
        global $DB;

        // 验证必要参数
        if (empty($Data['ids']) || empty($Data['input'])) {
            dies(-1, "参数不完整");
        }

        // 解析商品ID列表
        $goodsIds = $Data['ids'];
        if (!is_array($goodsIds) || empty($goodsIds)) {
            dies(-1, "未选择商品");
        }

        // 解析输入框配置
        $inputFields = $Data['input'];

        // 支持简单格式和JSON格式
        if (is_string($inputFields) && (strpos($inputFields, '[') === 0 || strpos($inputFields, '{') === 0)) {
            // JSON格式 - 前端发送的是JSON字符串
            $inputConfig = json_decode($inputFields, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                dies(-1, "JSON格式错误: " . json_last_error_msg());
            }
        } else if (is_string($inputFields)) {
            // 简单格式：字段1|字段2|字段3
            $fields = explode('|', $inputFields);
            $inputConfig = [];
            foreach ($fields as $index => $field) {
                $field = trim($field);
                if (!empty($field)) {
                    $inputConfig[] = [
                        'label' => $field,
                        'types' => 1,
                        'placeholder' => '请输入' . $field,
                        'readonly' => false,
                        'hidden' => false
                    ];
                }
            }
        } else {
            dies(-1, "输入框配置格式错误");
        }

        if (empty($inputConfig)) {
            dies(-1, "输入框配置为空");
        }

        // 批量更新商品的输入框配置
        $updateCount = 0;
        foreach ($goodsIds as $goodsId) {
            $goodsId = intval($goodsId);
            if ($goodsId > 0) {
                $result = $DB->update('goods', [
                    'input' => is_string($inputFields) && (strpos($inputFields, '[') === 0 || strpos($inputFields, '{') === 0) ? $inputFields : json_encode($inputConfig, JSON_UNESCAPED_UNICODE)
                ], ['id' => $goodsId]);

                if ($result->rowCount() > 0) {
                    $updateCount++;
                }
            }
        }

        dies(1, "成功更新了 {$updateCount} 个商品的输入框配置");
    }

    /**
     * 批量设置批量下单开关
     * @param array $Data 请求数据
     */
    private static function updateBatchOrder($Data)
    {
        global $DB;

        // 验证必要参数
        if (empty($Data['ids']) || !isset($Data['batch_order'])) {
            dies(-1, "参数不完整");
        }

        // 解析商品ID列表
        $goodsIds = $Data['ids'];
        if (!is_array($goodsIds) || empty($goodsIds)) {
            dies(-1, "未选择商品");
        }

        // 验证批量下单状态值
        $batchOrderStatus = $Data['batch_order'];
        if (!in_array($batchOrderStatus, ['0', '1'])) {
            dies(-1, "批量下单状态值无效");
        }

        $updateCount = 0;
        $errors = [];

        // 遍历更新每个商品
        foreach ($goodsIds as $goodsId) {
            try {
                // 获取商品信息
                $goods = $DB->get('goods', '*', ['id' => $goodsId]);
                if (!$goods) {
                    $errors[] = "商品ID {$goodsId} 不存在";
                    continue;
                }

                // 解析现有的extend配置
                $extendData = [];
                if (!empty($goods['extend'])) {
                    $extendData = json_decode($goods['extend'], true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $extendData = [];
                    }
                }

                // 更新批量下单状态
                $extendData['batch_order'] = $batchOrderStatus;

                // 更新商品表
                $updateResult = $DB->update('goods', [
                    'extend' => json_encode($extendData, JSON_UNESCAPED_UNICODE)
                ], ['id' => $goodsId]);

                if ($updateResult) {
                    $updateCount++;
                } else {
                    $errors[] = "更新商品ID {$goodsId} 失败";
                }
            } catch (Exception $e) {
                $errors[] = "更新商品ID {$goodsId} 时出错: " . $e->getMessage();
            }
        }

        // 返回结果
        if ($updateCount > 0) {
            $message = "成功更新了 {$updateCount} 个商品的批量下单设置";
            if (!empty($errors)) {
                $message .= "，但有 " . count($errors) . " 个商品更新失败";
            }
            dies(1, $message);
        } else {
            dies(-1, "更新失败：" . implode('; ', $errors));
        }
    }

    /**
     * 批量修改拆分符
     * @param array $Data 请求数据
     */
    private static function updateSplitChar($Data)
    {
        global $DB;

        // 验证必要参数
        if (empty($Data['ids']) || !isset($Data['split_char'])) {
            dies(-1, "参数不完整");
        }

        // 解析商品ID列表
        $goodsIds = $Data['ids'];
        if (!is_array($goodsIds) || empty($goodsIds)) {
            dies(-1, "未选择商品");
        }

        // 获取拆分符，默认为逗号
        $splitChar = $Data['split_char'];
        if (empty($splitChar)) {
            $splitChar = ',';
        }

        $updateCount = 0;
        $errors = [];

        // 遍历更新每个商品
        foreach ($goodsIds as $goodsId) {
            try {
                // 获取商品信息
                $goods = $DB->get('goods', '*', ['id' => $goodsId]);
                if (!$goods) {
                    $errors[] = "商品ID {$goodsId} 不存在";
                    continue;
                }

                // 解析现有的extend配置
                $extendData = [];
                if (!empty($goods['extend'])) {
                    $extendData = json_decode($goods['extend'], true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $extendData = [];
                    }
                }

                // 更新拆分符
                $extendData['split_char'] = $splitChar;

                // 更新商品表
                $updateResult = $DB->update('goods', [
                    'extend' => json_encode($extendData, JSON_UNESCAPED_UNICODE)
                ], ['id' => $goodsId]);

                if ($updateResult) {
                    $updateCount++;
                } else {
                    $errors[] = "更新商品ID {$goodsId} 失败";
                }
            } catch (Exception $e) {
                $errors[] = "更新商品ID {$goodsId} 时出错: " . $e->getMessage();
            }
        }

        // 返回结果
        if ($updateCount > 0) {
            $message = "成功更新了 {$updateCount} 个商品的拆分符";
            if (!empty($errors)) {
                $message .= "，但有 " . count($errors) . " 个商品更新失败";
            }
            dies(1, $message);
        } else {
            dies(-1, "更新失败：" . implode('; ', $errors));
        }
    }

    /**
     * 批量编辑加价规则配置
     * @param array $Data 请求数据
     * 参数说明：
     *   - ids: 商品ID数组（必填）
     *   - price_monitor_type: 加价类型（可选，1=百分比加价，2=固定值加价）
     *   - price_monitor_value: 加价数值（可选，数字，不能为负数）
     */
    private static function batchUpdatePriceMonitor($Data)
    {
        global $DB;

        // 验证必要参数
        if (empty($Data['ids'])) {
            dies(-1, "参数不完整：未选择商品");
        }

        // 解析商品ID列表
        $goodsIds = $Data['ids'];
        if (!is_array($goodsIds) || empty($goodsIds)) {
            dies(-1, "未选择商品");
        }

        // 获取加价类型（可选，1=百分比，2=固定值）
        $priceMonitorType = isset($Data['price_monitor_type']) ? intval($Data['price_monitor_type']) : null;

        // 如果提供了类型，验证其有效性（只允许1或2）
        if ($priceMonitorType !== null && !in_array($priceMonitorType, [1, 2])) {
            dies(-1, "加价类型无效，必须是 1（百分比）或 2（固定值）");
        }

        // 获取加价数值（可选）
        $priceMonitorValue = isset($Data['price_monitor_value']) ? $Data['price_monitor_value'] : null;

        // 如果提供了加价数值，验证其有效性
        if ($priceMonitorValue !== null) {
            $priceMonitorValue = floatval($priceMonitorValue);
            if ($priceMonitorValue < 0) {
                dies(-1, "加价数值不能为负数");
            }
        }

        // 如果既没有提供类型也没有提供数值，则报错
        if ($priceMonitorType === null && $priceMonitorValue === null) {
            dies(-1, "请至少提供加价类型或加价数值中的一个参数");
        }

        $updateCount = 0;
        $errors = [];

        // 遍历更新每个商品
        foreach ($goodsIds as $goodsId) {
            try {
                // 获取商品信息
                $goods = $DB->get('goods', '*', ['id' => $goodsId]);
                if (!$goods) {
                    $errors[] = "商品ID {$goodsId} 不存在";
                    continue;
                }

                // 解析现有的extend配置
                $extendData = [];
                if (!empty($goods['extend'])) {
                    $extendData = json_decode($goods['extend'], true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $extendData = [];
                    }
                }

                // 更新加价类型（如果提供了）
                if ($priceMonitorType !== null) {
                    $extendData['price_monitor_type'] = $priceMonitorType;
                }

                // 更新加价数值（如果提供了）
                if ($priceMonitorValue !== null) {
                    $extendData['price_monitor_value'] = $priceMonitorValue;
                }

                // 如果类型已设置但数值无效，清除配置
                if (isset($extendData['price_monitor_type']) && $extendData['price_monitor_type'] > 0) {
                    if (!isset($extendData['price_monitor_value']) || $extendData['price_monitor_value'] <= 0) {
                        // 如果类型已设置但数值无效，清除类型和数值
                        unset($extendData['price_monitor_type']);
                        unset($extendData['price_monitor_value']);
                    }
                }

                // 更新商品表
                $updateResult = $DB->update('goods', [
                    'extend' => json_encode($extendData, JSON_UNESCAPED_UNICODE)
                ], ['id' => $goodsId]);

                if ($updateResult) {
                    $updateCount++;
                } else {
                    $errors[] = "更新商品ID {$goodsId} 失败";
                }
            } catch (Exception $e) {
                $errors[] = "更新商品ID {$goodsId} 时出错: " . $e->getMessage();
            }
        }

        // 返回结果
        if ($updateCount > 0) {
            $message = "成功更新了 {$updateCount} 个商品的加价规则";
            if (!empty($errors)) {
                $message .= "，但有 " . count($errors) . " 个商品更新失败";
            }
            dies(1, $message);
        } else {
            dies(-1, "更新失败：" . implode('; ', $errors));
        }
    }

    /**
     * 批量修改商品说明
     * @param array $Data 请求数据
     */
    private static function updateDocs($Data)
    {
        global $DB;

        // 验证必要参数
        if (empty($Data['ids']) || !isset($Data['docs'])) {
            dies(-1, "参数不完整");
        }

        // 解析商品ID列表
        $goodsIds = $Data['ids'];
        if (!is_array($goodsIds) || empty($goodsIds)) {
            dies(-1, "未选择商品");
        }

        // 批量更新商品说明
        $updateResult = $DB->update('goods', [
            'docs' => $Data['docs']
        ], ['id' => $goodsIds]);

        if ($updateResult) {
            dies(1, "成功更新了 " . count($goodsIds) . " 个商品的说明");
        } else {
            dies(-1, "更新失败");
        }
    }

    /**
     * 批量设置商品排序
     * @param array $Data 请求数据
     */
    private static function updateSort($Data)
    {
        global $DB;

        // 验证必要参数
        if (empty($Data['sortData']) || !is_array($Data['sortData'])) {
            dies(-1, "排序数据不能为空");
        }

        $updateCount = 0;
        $errors = [];

        // 遍历更新每个商品的排序值
        foreach ($Data['sortData'] as $item) {
            if (!isset($item['id']) || !isset($item['sort'])) {
                $errors[] = "数据格式错误";
                continue;
            }

            try {
                $updateResult = $DB->update('goods', [
                    'sort' => intval($item['sort'])
                ], ['id' => $item['id']]);

                if ($updateResult) {
                    $updateCount++;
                } else {
                    $errors[] = "更新商品ID {$item['id']} 失败";
                }
            } catch (Exception $e) {
                $errors[] = "更新商品ID {$item['id']} 时出错: " . $e->getMessage();
            }
        }

        // 返回结果
        if ($updateCount > 0) {
            $message = "成功更新了 {$updateCount} 个商品的排序";
            if (!empty($errors)) {
                $message .= "，但有 " . count($errors) . " 个商品更新失败";
            }
            dies(1, $message);
        } else {
            dies(-1, "更新失败：" . implode('; ', $errors));
        }
    }

    /**
     * 获取支付接口列表
     * @param array $Data 请求数据
     */
    private static function getPayments($Data)
    {
        global $DB;


        if (is_auth()) {
            $Resp = $DB->select('payment_interface', '*', ['uid' => 0]);
            if (count($Resp) > 1) {
                //删除多余的接口
                unset($Resp[0]);
                $ids = array_column($Resp, 'id');
                $DB->delete('payment_interface', ['id' => $ids]);
            }
        }


        $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);

        $SQL = [];
        if (!empty($Data['name'])) {
            $SQL['payType[~]'] = $Data['name'];
        }

        $SQL['uid'] = 0;
        if (class_exists('EpayPay')) {
            EpayPay::purgeForeignChannels(0);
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
        dier(['code' => 1, 'data' => $Res, 'count' => $Count]);
    }

    /**
     * 保存支付接口（添加/编辑）
     * @param array $Data 请求数据
     */
    private static function savePayment($Data)
    {
        global $DB, $date;

        // 移除act参数
        unset($Data['act']);

        if (empty($Data['payType'])) {
            dies(-1, "支付方式不能为空");
        }

        if (empty($Data['partner'])) {
            dies(-1, "商户号不能为空");
        }

        if (empty($Data['apiurl'])) {
            dies(-1, "支付接口地址不能为空");
        }

        $Data['uid'] = 0;
        $isEdit = !empty($Data['id']);
        $old = [];
        if ($isEdit) {
            $old = $DB->get('payment_interface', '*', ['id' => $Data['id']]) ?: [];
        }
        if (class_exists('EpayPay')) {
            $Data = EpayPay::sanitizeSave($Data, $isEdit, $old);
        } else {
            $Data['qqpay'] = isset($Data['qqpay']) ? intval($Data['qqpay']) : 0;
            $Data['wxpay'] = isset($Data['wxpay']) ? intval($Data['wxpay']) : 0;
            $Data['alipay'] = isset($Data['alipay']) ? intval($Data['alipay']) : 0;
        }

        if ($isEdit) {
            // 编辑模式
            $id = $Data['id'];
            unset($Data['id']);

            $result = $DB->update('payment_interface', $Data, ['id' => $id]);
            if ($result->rowCount() > 0) {
                dies(1, "修改成功");
            } else {
                if ($DB->error()[0] == '00000') {
                    dies(-1, "未做出修改");
                }
                dies(-1, "修改失败：" . $DB->error()[2]);
            }
        } else {


            if (is_auth()) {
                $Count = $DB->count('payment_interface', ['uid' => 0]);
                if ($Count >= 1) {
                    dies(-1, "普通版只能添加一条支付接口！超出的会自动删除！");
                }
            }


            // 添加模式
            $Data['addtime'] = $date;

            $result = $DB->insert('payment_interface', $Data);
            if ($result) {
                dies(1, "添加成功");
            } else {
                dies(-1, "添加失败：" . $DB->error()[2]);
            }
        }
    }

    /**
     * 删除单个支付接口
     * @param array $Data 请求数据
     */
    private static function deletePayment($Data)
    {
        global $DB;

        if (empty($Data['id'])) {
            dies(-1, "参数错误");
        }

        $count = $DB->delete('payment_interface', ['id' => $Data['id']])->rowCount();
        if ($count > 0) {
            dies(1, "删除成功");
        } else {
            dies(-1, "删除失败");
        }
    }

    /**
     * 批量删除支付接口
     * @param array $Data 请求数据
     */
    private static function deletePayments($Data)
    {
        global $DB;

        if (empty($Data['ids']) || !is_array($Data['ids'])) {
            dies(-1, "参数错误");
        }

        $count = $DB->delete('payment_interface', ['id' => $Data['ids']])->rowCount();
        dies(1, "成功删除了 {$count} 条记录");
    }

    /**
     * 切换支付接口状态
     * @param array $Data 请求数据
     */
    private static function togglePaymentStatus($Data)
    {
        global $DB;

        if (empty($Data['id'])) {
            dies(-1, "参数错误");
        }

        $status = isset($Data['code']) ? intval($Data['code']) : 0;

        $result = $DB->update('payment_interface', ['code' => $status], ['id' => $Data['id']]);
        if ($result->rowCount() > 0) {
            $statusText = $status == 1 ? '启用' : '禁用';
            dies(1, "已{$statusText}支付接口");
        } else {
            dies(-1, "状态修改失败");
        }
    }

    private static function getPaymentApiCallLogs($Data)
    {
        global $DB;
        $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
        $SQL = [];
        if (!empty($Data['pay_id'])) {
            $SQL['pay_id'] = (int) $Data['pay_id'];
        }
        if (!empty($Data['out_trade_no'])) {
            $SQL['out_trade_no[~]'] = $Data['out_trade_no'];
        }
        if (!empty($Data['version'])) {
            $SQL['version'] = $Data['version'];
        }
        if (isset($Data['ok']) && $Data['ok'] !== '' && $Data['ok'] !== null) {
            $SQL['ok'] = (int) $Data['ok'];
        }
        $Count = $DB->count('payment_api_call_log', $SQL);
        $SQL['ORDER'] = ['id' => 'DESC'];
        $SQL['LIMIT'] = [$Data['page'], $Data['size']];
        $Res = $DB->select('payment_api_call_log', '*', $SQL);
        dier(['code' => 1, 'data' => $Res ?: [], 'count' => $Count]);
    }

    private static function getPaymentCallbackLogs($Data)
    {
        global $DB;
        $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);
        $SQL = [];
        if (!empty($Data['pay_id'])) {
            $SQL['pay_id'] = (int) $Data['pay_id'];
        }
        if (!empty($Data['out_trade_no'])) {
            $SQL['out_trade_no[~]'] = $Data['out_trade_no'];
        }
        if (!empty($Data['callback_type'])) {
            $SQL['callback_type'] = $Data['callback_type'];
        }
        if (isset($Data['verify_ok']) && $Data['verify_ok'] !== '' && $Data['verify_ok'] !== null) {
            $SQL['verify_ok'] = (int) $Data['verify_ok'];
        }
        $Count = $DB->count('payment_callback_log', $SQL);
        $SQL['ORDER'] = ['id' => 'DESC'];
        $SQL['LIMIT'] = [$Data['page'], $Data['size']];
        $Res = $DB->select('payment_callback_log', '*', $SQL);
        dier(['code' => 1, 'data' => $Res ?: [], 'count' => $Count]);
    }
    /**
     * 获取当前选中的节点
     */
    private static function getCurrentNode()
    {
        global $DB, $conf;

        $nodeId = (isset($conf['current_node_id']) ? $conf['current_node_id'] : 0);

        $Res = getIpAddress();

        dier(['code' => 1, 'res' => $Res, 'data' => $nodeId]);
    }
    /**
     * 静态方法：记录智能节点切换相关的日志到logs目录
     * @param string $message 日志消息
     * @param string $level 日志级别 (INFO, ERROR, WARNING)
     */
    public static function writeLog($message, $level = 'INFO')
    {
        try {
            // 构建日志目录路径
            $logDir = $_SERVER['DOCUMENT_ROOT'] . '/logs/';

            // 确保logs目录存在
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }

            // 构建日志文件路径 (按日期分文件)
            $logFile = $logDir . 'node_switch_' . date('Y-m-d') . '.log';

            // 构建日志内容
            $timestamp = date('Y-m-d H:i:s');
            $logContent = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;

            // 写入日志文件
            file_put_contents($logFile, $logContent, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            // 如果日志写入失败，降级到系统错误日志
            error_log('[智能节点切换日志写入失败] ' . $e->getMessage() . ' | 原始消息: ' . $message);
        }
    }

    /**
     * 批量修复文件权限
     */
    public static function fixPermissions($Data)
    {
        $rootPath = $_SERVER['DOCUMENT_ROOT'];
        $results = [];
        $successCount = 0;
        $failCount = 0;

        // 检测当前系统
        $isWindows = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');

        if ($isWindows) {
            dies(-1, "Windows系统无需修复权限");
        }

        // 获取当前PHP运行用户
        $currentUser = 'unknown';
        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $pw = posix_getpwuid(posix_geteuid());
            if (is_array($pw) && isset($pw['name'])) {
                $currentUser = $pw['name'];
            }
        }

        // 检测Web服务器用户
        $webUser = self::detectWebServerUser();

        try {
            // 尝试使用 shell 命令批量修改（需要www用户有sudo权限或PHP以root运行）
            $commands = [];

            // 方案1: 尝试使用 shell_exec (如果有权限)
            if (function_exists('shell_exec')) {
                // 使用escapeshellarg转义路径，防止命令注入
                $escapedPath = escapeshellarg($rootPath);
                $escapedWebUser = escapeshellarg($webUser);

                // 先检测是否有root文件
                $rootFilesCmd = "find {$escapedPath} -user root 2>/dev/null | head -20";
                $rootFiles = @shell_exec($rootFilesCmd);

                // 修改所有者为Web用户
                $chownCmd = "chown -R {$escapedWebUser}:{$escapedWebUser} {$escapedPath} 2>&1";
                $chownResult = @shell_exec($chownCmd);

                // 修改权限：目录755，文件755
                $findDirCmd = "find {$escapedPath} -type d -exec chmod 755 {} \\; 2>&1";
                $findFileCmd = "find {$escapedPath} -type f -exec chmod 755 {} \\; 2>&1";

                $dirResult = @shell_exec($findDirCmd);
                $fileResult = @shell_exec($findFileCmd);

                // 再次检测是否还有root文件（验证是否修改成功）
                $remainingRootFiles = @shell_exec($rootFilesCmd);

                // 检查是否有权限问题
                $hasPermError = (strpos($chownResult, 'Permission denied') !== false ||
                    strpos($chownResult, 'Operation not permitted') !== false ||
                    strpos($dirResult, 'Permission denied') !== false);

                // 如果发现有root文件或权限错误
                if (!empty($remainingRootFiles) || $hasPermError) {
                    $rootFilesList = !empty($remainingRootFiles) ? "<br/>检测到以下文件仍为root所有：<br/>" . implode("<br/>", array_slice(explode("\n", trim($remainingRootFiles)), 0, 5)) : "";

                    dier([
                        'code' => 0,
                        'msg' => "⚠️ 权限修复失败！<br/><br/>当前用户: {$currentUser}（权限不足）<br/>Web用户: {$webUser}<br/><br/>原因: www-data用户无法修改root所有的文件{$rootFilesList}<br/><br/>🔧 <strong>解决方案：</strong><br/>1. <strong>推荐方式：</strong>登录您的服务器管理面板（如宝塔面板、cPanel等），在文件管理中选择网站根目录，设置文件权限为755，所有者为www-data<br/><br/>2. <strong>SSH方式：</strong>如果您有SSH权限，请以root用户执行：<br/>sudo chown -R {$webUser}:{$webUser} {$rootPath}<br/>sudo find {$rootPath} -type d -exec chmod 755 {{}} \\;<br/>sudo find {$rootPath} -type f -exec chmod 755 {{}} \\;<br/><br/>3. <strong>联系技术支持：</strong>如果您不熟悉操作，请联系您的主机服务商技术支持协助处理",
                        'data' => [
                            'current_user' => $currentUser,
                            'web_user' => $webUser,
                            'has_root_files' => !empty($remainingRootFiles),
                            'root_files' => $remainingRootFiles,
                            'chown_result' => $chownResult
                        ]
                    ]);
                }

                // 如果没有root文件且没有权限错误，则成功
                if (
                    strpos($chownResult, 'Permission denied') === false &&
                    strpos($dirResult, 'Permission denied') === false
                ) {
                    dier([
                        'code' => 1,
                        'msg' => "✅ 权限修复成功！<br/>当前用户: {$currentUser}<br/>Web用户: {$webUser}<br/>所有者已改为: {$webUser}:{$webUser}<br/>目录权限: 755<br/>文件权限: 755",
                        'data' => [
                            'current_user' => $currentUser,
                            'web_user' => $webUser,
                            'chown_result' => $chownResult,
                            'dir_result' => $dirResult,
                            'file_result' => $fileResult
                        ]
                    ]);
                }
            }

            // 方案2: 使用PHP递归修改（权限可能不足）
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($rootPath, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($iterator as $item) {
                $itemPath = $item->getPathname();

                // 跳过某些目录
                if (
                    strpos($itemPath, '/vendor/') !== false ||
                    strpos($itemPath, '/.git/') !== false ||
                    strpos($itemPath, '/node_modules/') !== false
                ) {
                    continue;
                }

                try {
                    // 目录和文件都设置为755权限
                    @chmod($itemPath, 0755);

                    // 尝试改变所有者
                    @chown($itemPath, $webUser);
                    @chgrp($itemPath, $webUser);

                    $successCount++;
                } catch (Exception $e) {
                    $failCount++;
                    $results[] = "失败: {$itemPath} - {$e->getMessage()}";
                }
            }

            // 根据失败数量判断是否需要提供额外的解决方案
            $failureRate = $successCount > 0 ? ($failCount / ($successCount + $failCount)) : 1;
            $needsManualFix = $failCount > 10 || $failureRate > 0.3; // 失败超过10个或失败率超过30%

            $statusMsg = $needsManualFix ? "⚠️ 权限修复部分完成" : "✅ 权限修复完成";
            $baseMsg = "{$statusMsg}！<br/>成功: {$successCount} 个<br/>失败: {$failCount} 个<br/>当前用户: {$currentUser}<br/>Web用户: {$webUser}";

            if ($needsManualFix) {
                $baseMsg .= "<br/><br/>🔧 <strong>由于失败较多，建议通过以下方式完成权限修复：</strong><br/>" .
                    "1. <strong>服务器面板方式（推荐）：</strong><br/>" .
                    "   - 登录您的服务器管理面板（宝塔面板、cPanel、Plesk等）<br/>" .
                    "   - 进入文件管理器<br/>" .
                    "   - 选择网站根目录：{$rootPath}<br/>" .
                    "   - 右键选择「权限设置」或「属性」<br/>" .
                    "   - 设置文件权限为755，所有者为{$webUser}<br/>" .
                    "   - 勾选「应用到子目录和文件」<br/><br/>" .
                    "2. <strong>SSH命令方式：</strong><br/>" .
                    "   sudo chown -R {$webUser}:{$webUser} {$rootPath}<br/>" .
                    "   sudo find {$rootPath} -type d -exec chmod 755 {{}} \\;<br/>" .
                    "   sudo find {$rootPath} -type f -exec chmod 755 {{}} \\;<br/><br/>" .
                    "3. <strong>联系技术支持：</strong><br/>" .
                    "   如果您不熟悉操作，请联系主机服务商技术支持协助处理";
            } else {
                $baseMsg .= "<br/><br/>✨ 权限修复已成功完成！如有其他问题，请联系技术支持。";
            }

            dier([
                'code' => $needsManualFix ? 0 : 1,
                'msg' => $baseMsg,
                'data' => [
                    'success' => $successCount,
                    'fail' => $failCount,
                    'current_user' => $currentUser,
                    'web_user' => $webUser,
                    'failure_rate' => round($failureRate * 100, 2),
                    'needs_manual_fix' => $needsManualFix,
                    'errors' => array_slice($results, 0, 10) // 只返回前10个错误
                ]
            ]);
        } catch (Exception $th) {
            // 获取Web服务器用户信息
            $webUser = self::detectWebServerUser();
            $currentUser = 'unknown';
            if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
                $pw = posix_getpwuid(posix_geteuid());
                if (is_array($pw) && isset($pw['name'])) {
                    $currentUser = $pw['name'];
                }
            }

            $errorMsg = "❌ 权限修复失败！<br/><br/>" .
                "错误信息: " . $th->getMessage() . "<br/><br/>" .
                "当前用户: {$currentUser}<br/>" .
                "Web用户: {$webUser}<br/><br/>" .
                "🔧 <strong>请通过以下方式解决：</strong><br/>" .
                "1. <strong>服务器面板方式（推荐）：</strong><br/>" .
                "   - 登录您的服务器管理面板（宝塔面板、cPanel、Plesk等）<br/>" .
                "   - 进入文件管理器<br/>" .
                "   - 选择网站根目录：{$rootPath}<br/>" .
                "   - 右键选择「权限设置」或「属性」<br/>" .
                "   - 设置文件权限为755，所有者为{$webUser}<br/>" .
                "   - 勾选「应用到子目录和文件」<br/><br/>" .
                "2. <strong>SSH命令方式：</strong><br/>" .
                "   sudo chown -R {$webUser}:{$webUser} {$rootPath}<br/>" .
                "   sudo find {$rootPath} -type d -exec chmod 755 {{}} \\;<br/>" .
                "   sudo find {$rootPath} -type f -exec chmod 755 {{}} \\;<br/><br/>" .
                "3. <strong>联系技术支持：</strong><br/>" .
                "   如果您不熟悉操作，请联系主机服务商技术支持协助处理文件权限问题";

            dies(-1, $errorMsg);
        }
    }

    /**
     * 检测Web服务器用户
     */
    public static function detectWebServerUser()
    {
        // 常见的Web服务器用户，www优先
        $webUsers = ['www', 'www-data', 'apache', 'nginx', 'nobody', 'http', 'httpd'];

        // 检查当前用户是否是Web服务器用户
        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $currentUser = '';
            $pw = posix_getpwuid(posix_geteuid());
            if (is_array($pw) && isset($pw['name'])) {
                $currentUser = $pw['name'];
            }
            // 如果当前用户不是root，且在Web用户列表中，直接返回
            if ($currentUser !== 'root') {
                foreach ($webUsers as $user) {
                    if ($currentUser === $user) {
                        return $user;
                    }
                }
            }
        }

        // 检查哪个用户在系统中存在
        if (function_exists('posix_getpwnam')) {
            foreach ($webUsers as $user) {
                if (posix_getpwnam($user)) {
                    return $user;
                }
            }
        }

        // 默认返回 www（优先）
        return 'www';
    }
}
