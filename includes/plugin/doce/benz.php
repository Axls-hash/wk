<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * Author：老韩
 * Filename：benz.php
 * benz 系统对接模块
 * 
 * return 标准，code状态1=成功，其他失败！
 */


class benz
{

    /**
     * @var array
     * 对接配置信息
     */
    public static $Config = [
        'name' => 'benz系统对接',
        'image' => '../assets/img/logo.png',
        'PriceMonitoring' => 1, //是否支持价格监控
        'BatchShelves' => 1, //批量上架
        'budan' => 1, //是否允许补单
        'tongbu' => 1, //是否允许同步
        'gaimi' => 1, //是否允许改密
        'zanting' => 0, //是否允许暂停
        'miaoshua' => 0, //是否允许秒刷
        'help' => -1, //说明
        'ip' => 1, //是否显示本机IP
        'field' => [ //添加货源的字段名称
            'url' => [
                'name' => '社区域名',
                'tips' => '请填写包含http(s):// 和 / 的域名地址!',
                'type' => 1,
            ],
            'uid' => [
                'name' => '对接ID',
                'tips' => '请填写好你在后台获取的ID!',
                'type' => 1,
            ],
            'key' => [
                'name' => '对接KEY',
                'tips' => '请填写好你在后台获取的key!',
                'type' => 1,
            ],
            'ext3' => [
                'name' => '查单字符替换',
                'tips' => '替换格式：旧字符|新字符，一行一个规则！',
                'type' => 3,
            ],
            'ext4' => [
                'name' => '监控商品ID',
                'tips' => '多个商品使用英文逗号分割！填写的是你源台的商品ID！监控商品时只监控这几个商品！',
                'type' => 3,
            ],
            'ext5' => [
                'name' => '商品输入框',
                'tips' => '请填写输入框JSON代码，后续批量/监控上架的商品均使用此配置输入框，不填写默认！',
                'type' => 3,
            ]
        ]
    ];

    /**
     * 获取请求头，使用 ext6 字段作为 Content-Type
     * @param $TypeSupply 货源信息
     * @return array 请求头数组
     */
    private static function getHeaders($TypeSupply)
    {
        $headers = [];
        if (!empty($TypeSupply['ext6'])) {
            $headers['Content-Type'] = trim($TypeSupply['ext6']);
        }
        return $headers;
    }

    /**
     * @param $Data //用户提交的数据
     * @param $Source //货源详情 
     */
    public static function AdminOrigin($Data, $Source = [])
    {
        $Source['url'] = UrlVerify($Source['url']);
        switch ($Data['controller']) {
            case 'GoodsListArr': //获取可对接的商品列表
                return self::GoodsListArr($Data, $Source);
            case 'Submit': //对接下单
                return self::Submit($Data, $Source);
            case 'Query': //查询订单 
                return self::Query($Data, $Source);
            case 'CommodityStatus': //商品状态详情，监控价格使用
                return self::CommodityStatus($Data, $Source);
            case 'budan':
                return self::budan($Data, $Source); //补单
                break;
            case 'GetWk':
                return self::GetWk($Data, $Source); //获取课程
                break;
            //自定义接口
            case 'personalizar':
                return self::personalizar($Data, $Source);
                break;
        }
        return [
            'code' => -1,
            'msg' => '请求错误',
        ];
    }
    /**
     * 获取网课
     */
    public static function GetWk($Data, $TypeSupply)
    {
        global $DB, $conf;
        $Goods = $Data['goods'];
        //获取字段信息
        $InputData = json_decode($Goods['extend'], true);

        $InputValue = explode(",", $InputData['input']);
        $i = 0;

        $Post = [];
        foreach ($InputValue as $k => $v) {
            $Post[$v] = $Data[$i];
            ++$i;
        }
        if (empty($Post['user']) || empty($Post['pass'])) {
            return [
                'code' => -1,
                'msg' => '用户名或密码不能为空',
            ];
        }

        $DataPost = [
            'uid' => $TypeSupply['uid'],
            'key' => $TypeSupply['key'],
            'school' => (isset($Post['school']) ? $Post['school'] : '自动识别'),
            'user' => $Post['user'],
            'pass' => $Post['pass'],
            'platform' => $InputData['platform'],
            'kcid' => $Goods['kid'],
        ];

        global $title;
        $title = '获取课程';
        $DataCurl = AddCurl2(UrlVerify($TypeSupply['url']) . 'api.php?act=get', $DataPost, self::getHeaders($TypeSupply));
        if (empty($DataCurl)) {
            return [
                'code' => -1,
                'msg' => '对接返回信息有误，请根据对接日志调试！'
            ];
        }

        $Res = json_decode($DataCurl, true);
        if (!is_array($Res)) {
            return [
                'code' => -1,
                'msg' => '查询失败！返回信息：' . $DataCurl
            ];
        }
        //验证是否有大聪明作者乱写code状态
        if (!isset($Res['data']) && $Res['code'] == 1) {
            return ['code' => -1, 'msg' => $Res['msg']];
        }

        if ($Res['code'] < 0) {
            return [
                'code' => -1,
                'msg' => $Res['msg'],
            ];
        }



        if (is_array($Res['data'])) {
            if (count($Res['data']) > 0) {
                $list = array();
                foreach ($Res['data'] as $k) {
                    if (isEmpty($k['name'])) {
                        $k['name'] = $k['courseName'];
                    }
                    if (isEmpty($k['id'])) {
                        $k['id'] = $k['courseId'];
                    }
                    $list[] = $k;
                }
                $Res['data'] = $list;
            } else {
                return [
                    'code' => -1,
                    'msg' => '查询失败！没有查出结果！：' . $DataCurl
                ];
            }
        }

        return ['code' => 1, 'data' => $Res['data']];
    }
    /**
     * 补单
     */
    public static function budan($Data, $TypeSupply)
    {
        $TypeSupply['url'] = UrlVerify($TypeSupply['url']);
        $DataPost = [
            'uid' => $TypeSupply['uid'],
            'key' => $TypeSupply['key'],
            'id' => $Data['id'],
        ];
        //调用下单专用函数，会记录日志！
        $DataCurl = AddCurl2(UrlVerify($TypeSupply['url']) . 'api.php?act=budan', $DataPost, self::getHeaders($TypeSupply));
        if (empty($DataCurl)) {
            return [
                'code' => -1,
                'msg' => '对接返回信息有误，请根据对接日志调试！'
            ];
        }
        $DataCurl = json_decode($DataCurl, true);
        if ($DataCurl['code'] == 1) {
            return [
                'code' => 1,
                'msg' => '补单成功',
            ];
        }
        return $DataCurl;
    }
    /**
     * 自定义接口
     */
    public static function personalizar($Data, $Source)
    {
        global $conf, $DB;
        switch ($Data['act']) {
            case 'gaimi':
                $Post = [
                    'uid' => $Source['uid'],
                    'key' => $Source['key'],
                    'yid' => $Data['id'],
                    'pwd' => $Data['pwd'],
                ];
                global $title;
                $title = '订单改密';
                $Res = AddCurl2(UrlVerify($Source['url']) . 'api.php?act=xgmm', $Post, self::getHeaders($Source));
                if (empty($Res)) {
                    return [
                        'code' => -1,
                        'msg' => '对接返回信息有误，请根据对接日志调试！'
                    ];
                }
                $Res = json_decode($Res, true);
                return $Res;
            case 'tongbu':
                $Post = [
                    'uid' => $Source['uid'],
                    'key' => $Source['key'],
                    'yid' => $Data['id'],
                ];
                global $title;
                $title = '同步订单';
                $Res = AddCurl2(UrlVerify($Source['url']) . 'api.php?act=chadanoid', $Post, self::getHeaders($Source));
                if (empty($Res)) {
                    return [
                        'code' => -1,
                        'msg' => '对接返回信息有误，请根据对接日志调试！'
                    ];
                }
                $Res = json_decode($Res, true);
                if ($Res['code'] == 1) {
                    if (empty($Res['data'])) {
                        return [
                            'code' => -1,
                            'msg' => '同步失败，没有查出结果！',
                        ];
                    }


                    $gname = $DB->get('goods', 'name', ['kid' => $Res['data'][0]['cid']]);
                    if ($gname !== null) {
                        $Res['data'][0]['ptname'] = $gname;
                    }

                    return [
                        'code' => 1,
                        'msg' => '同步成功',
                        'data' => $Res['data'][0],
                    ];
                }
                return $Res;
            default:
                return [
                    'code' => -1,
                    'msg' => '自定义接口不存在',
                ];
        }
    }
    /**
     * 获取商品列表
     */
    public static function GoodsListArr($Data, $TypeSupply)
    {
        global $DB, $conf, $code;
        if ($Data['type'] == 1 && !empty(fileSession::getUserCache('benzGoodsList_' . $Data['id'], 2))) {
            $GoodsList = fileSession::getUserCache('benzGoodsList_' . $Data['id'], 2);
            $LocalGoods = $DB->select('goods', 'kid', ['aid' => $Data['id']]);

            // 先标记所有商品的上架状态
            foreach ($GoodsList as $k => $v) {
                if (in_array($v['cid'], $LocalGoods)) {
                    $GoodsList[$k]['sc'] = 1;
                } else {
                    $GoodsList[$k]['sc'] = 0;
                }
                $GoodsList[$k]['deliver'] = 1;
            }

            // 根据scStatus过滤商品
            if (isset($Data['scStatus']) && $Data['scStatus'] !== '') {
                $filteredList = [];
                foreach ($GoodsList as $item) {
                    if ((string) $item['sc'] === (string) $Data['scStatus']) {
                        $filteredList[] = $item;
                    }
                }
                $GoodsList = $filteredList;
            }

            $R = paginateArray($GoodsList, $Data['name'], $Data['page'], $Data['size']);

            foreach ($R['data'] as $k => $v) {
                if ($TypeSupply['ext5']) {
                    $R['data'][$k]['input'] = $TypeSupply['ext5'];
                } else {
                    $R['data'][$k]['input'] = '[  {    "label": "学校",    "types": 1,    "placeholder": "请输入学校",    "readonly": false  },  {    "label": "账号",    "types": 1,    "placeholder": "请输入账号",    "readonly": false  },  {    "label": "密码",    "types": 1,    "placeholder": "请输入密码",    "readonly": false  },  {    "label": "课程ID",    "types": 3,    "placeholder": "请点击查询课程按钮",    "readonly": true  },  {    "label": "课程名字",    "types": 4,    "placeholder": "请点击查询课程按钮",    "readonly": true  }]';
                }
                $extend = [
                    'platform' => $v['cid'], //产品Id
                    'input' => 'school,user,pass,kcid,kcname'
                ];
                $R['data'][$k]['deliver'] = 1;
                $R['data'][$k]['extend'] = $extend;
            }
            return [
                'code' => 1,
                'msg' => '可对接商品列表获取成功！',
                'data' => $R['data'],
                'count' => $R['count']
            ];
        }
        if (!$TypeSupply) {
            return [
                'code' => -1,
                'msg' => '对接社区数据获取失败，请检查此对接社区是否存在！',
            ];
        }
        $DataPost = [
            'key' => $TypeSupply['key'],
            'uid' => $TypeSupply['uid'],
        ];

        $TypeSupply['url'] = UrlVerify($TypeSupply['url']);
        global $title;
        $title = "批量获取商品";
        $CurlData = AddCurl2(UrlVerify($TypeSupply['url']) . 'api.php?act=getclass', $DataPost, self::getHeaders($TypeSupply));
        $CurlDataJson = json_decode($CurlData, true);
        if (empty($CurlData)) {
            return [
                'code' => -1,
                'msg' => '对接网站：' . $TypeSupply['url'] . ' 打开失败，请检查域名是否有勿，或手动Ping测试连通率',
            ];
        }
        if ($CurlDataJson['code'] === 1) {
            fileSession::addUserCache('benzGoodsList_' . $Data['id'], $CurlDataJson['data'], (60 * $conf['xcsc']), 2);
            $GoodsList = $CurlDataJson['data'];

            //获取本地该货源所有的kid
            $LocalGoods = $DB->select('goods', 'kid', ['aid' => $Data['id']]);

            // 先标记所有商品的上架状态
            foreach ($GoodsList as $k => $v) {
                if (in_array($v['cid'], $LocalGoods)) {
                    $GoodsList[$k]['sc'] = 1;
                } else {
                    $GoodsList[$k]['sc'] = 0;
                }
                
                $GoodsList[$k]['deliver'] = 1;
            }

            // 根据scStatus过滤商品
            if (isset($Data['scStatus']) && $Data['scStatus'] !== '') {
                $filteredList = [];
                foreach ($GoodsList as $item) {
                    if ((string) $item['sc'] === (string) $Data['scStatus']) {
                        $filteredList[] = $item;
                    }
                }
                $GoodsList = $filteredList;
            }

            /**
             * 分页
             */
            $R = paginateArray($GoodsList, $Data['name'], $Data['page'], $Data['size']);

            foreach ($R['data'] as $k => $v) {
                if ($TypeSupply['ext5']) {
                    $R['data'][$k]['input'] = $TypeSupply['ext5'];
                } else {
                    $R['data'][$k]['input'] = '[  {    "label": "学校",    "types": 1,    "placeholder": "请输入学校",    "readonly": false  },  {    "label": "账号",    "types": 1,    "placeholder": "请输入账号",    "readonly": false  },  {    "label": "密码",    "types": 1,    "placeholder": "请输入密码",    "readonly": false  },  {    "label": "课程ID",    "types": 3,    "placeholder": "请点击查询课程按钮",    "readonly": true  },  {    "label": "课程名字",    "types": 4,    "placeholder": "请点击查询课程按钮",    "readonly": true  }]';
                }
                $extend = [
                    'platform' => $v['cid'], //产品Id
                    'input' => 'school,user,pass,kcid,kcname'
                ];
                $R['data'][$k]['deliver'] = 1;
                $R['data'][$k]['extend'] = $extend;
            }
            return [
                'code' => 1,
                'msg' => '可对接商品列表获取成功！',
                'data' => $R['data'],
                'count' => $R['count']
            ];
        }

        return [
            'code' => -1,
            'msg' => $CurlDataJson['msg'],
        ];
    }
    /**
     * @param $Goods
     * @param $SourceData
     * 商品详细状态
     */
    public static function CommodityStatus($Goods, $Supply)
    {
        //暂时用不到
    }




    /**
     * @param $OrderData //订单信息 
     * @param $TypeSupply //对接货源信息
     * 提交下单信息！
     */
    public static function Submit($OrderData, $TypeSupply)
    {
        global $date, $conf, $DB;

        $DataPost = [];
        $i = 0;
        //获取输入框数据
        $Goods = $DB->get('goods', '*', ['id' => $OrderData['pt']]);
        $GoodsData = json_decode($Goods['extend'], true);
        $DataPost = getInputValue($Goods, $OrderData);
        
        // 计算正确的份数（课程ID与课程名比对，不一致优先课程ID）
        $splitChar = !empty($GoodsData['split_char']) ? $GoodsData['split_char'] : ',';
        $orderNum = resolveCourseOrderNum(
            isset($DataPost['kcid']) ? $DataPost['kcid'] : '',
            isset($DataPost['kcname']) ? $DataPost['kcname'] : '', $splitChar
        );
        
        $DataPost = array_merge([
            'uid' => $TypeSupply['uid'],
            'num' => $orderNum,
            'key' => $TypeSupply['key']
        ], $DataPost);

        if (!empty($GoodsData['platform'])) {
            $DataPost['platform'] = $GoodsData['platform'];
        }

        $TypeSupply['url'] = UrlVerify($TypeSupply['url']);


        if (empty($DataPost['school'])) {
            $DataPost['school'] = '自动识别';
        }


        //调用下单专用函数，会记录日志！
        global $title;
        $title = '提交订单';
        $DataCurl = AddCurl2(UrlVerify($TypeSupply['url']) . 'api.php?act=add', $DataPost, self::getHeaders($TypeSupply));
        if (empty($DataCurl)) {
            return [
                'code' => -1,
                'msg' => '对接返回信息有误，请根据对接日志调试！'
            ];
        }
        $DataCurl = json_decode($DataCurl, TRUE);
        if (!in_array((int)$DataCurl['code'], [0, 1])) {
            return ['code' => -1, 'msg' => $DataCurl['msg']];
        }
        return $DataCurl;
    }

    /**
     * @param $order 订单信息
     * @param $TypeSupply 对接货源信息
     */
    public static function Query($Data, $TypeSupply)
    {
        global $date, $DB;
        $TypeSupply['url'] = UrlVerify($TypeSupply['url']);

        $PostData = [
            'uid' => $TypeSupply['uid'],
            'key' => $TypeSupply['key'],
            'username' => $Data['user'],
        ];
        $headers = self::getHeaders($TypeSupply);
        if ($Data['logs'] != 'no') {
            global $title;
            $title = '查询订单';
            $DataCurl = AddCurl2(UrlVerify($TypeSupply['url']) . 'api.php?act=chadan&username=' . $Data['user'] . "&uid=" . $TypeSupply['uid'] . "&key=" . $TypeSupply['key'], $PostData, $headers);
        } else {
            $DataCurl = Curl2(UrlVerify($TypeSupply['url']) . 'api.php?act=chadan&username=' . $Data['user'] . "&uid=" . $TypeSupply['uid'] . "&key=" . $TypeSupply['key'], $PostData, $headers);
        }

        if (empty($DataCurl)) {
            return ['code' => -1, 'msg' => '接口返回信息为空，此次查询失败！', 'data' => []];
        }
        if ($DataCurl == false) {
            dier(['code' => -2, 'id' => $TypeSupply['id'], 'msg' => "渠道ID [ $TypeSupply[id] ] 接口请求错误，请检查接口是否正常！"]);
        }
        $Res = json_decode($DataCurl, true);
        $list = [];
        if ($Res['code'] == 1) {
            foreach ($Res['data'] as $s) {
                $s['remarks'] = (isset($s['remarks']) ? $s['remarks'] : '');

                $s['config'] = [
                    'budan' => isset(self::$Config['budan']) ? self::$Config['budan'] : 0,
                    'gaimi' => isset(self::$Config['gaimi']) ? self::$Config['gaimi'] : 0,
                    'tongbu' => isset(self::$Config['tongbu']) ? self::$Config['tongbu'] : 0,
                    'zanting' => isset(self::$Config['zanting']) ? self::$Config['zanting'] : 0,
                    'miaoshua' => isset(self::$Config['miaoshua']) ? self::$Config['miaoshua'] : 0
                ];



                $s['aid'] = $TypeSupply['id'];

                $Name = $DB->get('goods', 'name', ['kid' => $s['cid']]);
                if ($Name) {
                    $s['ptname'] = $Name;
                }

                $s['process'] = empty($s['process']) ? 0 : $s['process'];
                $s['process'] = str_replace('%', '', $s['process']);
                if ($TypeSupply['type'] == 2) {
                    $s['addtime'] = $s['addtime'];
                }
                $list[] = $s;
            }
        } else {
            return $Res;
        }

        return ['code' => 1, 'data' => $list];
    }
}
