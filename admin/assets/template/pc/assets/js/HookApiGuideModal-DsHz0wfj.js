var $=(t,i,e)=>new Promise((a,s)=>{var p=r=>{try{o(e.next(r))}catch(d){s(d)}},m=r=>{try{o(e.throw(r))}catch(d){s(d)}},o=r=>r.done?a(r.value):Promise.resolve(r.value).then(p,m);o((e=e.apply(t,i)).next())});import{g as f,ax as h,B as D,by as I,ac as O}from"./ant-design-vue-B42vPetF.js";import{_ as E}from"./_plugin-vue_export-helper-DlAUqK2U.js";import{W as y,U as P,X as l,k as u,a1 as x,F as q,a2 as v,u as c,Y as n,a0 as g,G as _}from"./vue-vendor-vfUKq6kj.js";const R=[{key:"all",label:"全部"},{key:"system",label:"系统"},{key:"api",label:"公开API"},{key:"course",label:"查课查单"},{key:"user",label:"用户"},{key:"goods",label:"商品"},{key:"order",label:"订单"},{key:"payment",label:"支付"},{key:"notify",label:"通知"},{key:"plugin",label:"插件生命周期"},{key:"template",label:"模板"}],S={action_before:{label:"前置",color:"orange",api:"add_action / do_action",tip:"前置钩子：回调返回 false 可中断主流程"},action_after:{label:"后置",color:"blue",api:"add_action / do_action",tip:"后置钩子：仅通知，忽略返回值"},filter:{label:"过滤",color:"green",api:"add_filter / apply_filters",tip:"过滤钩子：必须 return 处理后的值"}},B=[{name:"system.boot",category:"system",type:"action_after",status:"builtin",summary:"系统启动完成，已加载全部启用插件之后触发一次",description:"在 fun.ajax.php 引入插件 bootstrap 并完成 PluginManager::loadEnabled() 后触发。适合做全局初始化、定时任务注册、第三方 SDK 初始化、写启动日志等。同一请求生命周期内通常只触发一次。",timing:"请求早期 / 插件加载完成后",context:[{key:"（引用数组）",desc:"可向 $ctx 写入自定义键供后续使用"}],params:"do_action('system.boot', $bootCtx); // &$bootCtx",notes:["核心已内置触发","示例插件 hello_demo 已监听此钩子","优先级数字越小越先执行，默认 100"],demo:`<?php
if (!defined('PLUGIN_LOADED')) { exit; }

add_action('system.boot', function (&$ctx) {
    $msg = plugin_config('welcome_msg', 'Hello', 'hello_demo');
    error_log('[my_plugin] boot: ' . $msg);
    $ctx['my_plugin_ready'] = true;
}, 100);`},{name:"system.request",category:"system",type:"action_before",status:"builtin",summary:"全站请求网关：业务前触发，return false 可拦截",description:"fun.ajax.php 加载插件后、业务执行前触发。覆盖前台/用户/后台接口与页面（走该引导的请求）。return false 中断；可写 $ctx['error'] 提示，或 $ctx['response'] 自定义 JSON。高频，回调内避免重 IO。",timing:"每次 HTTP 请求进入业务前",context:[{key:"uri / method / script",desc:"请求路径、方法、入口脚本"},{key:"act / params",desc:"接口 act 与完整请求参数"},{key:"scope",desc:"home / user / admin"},{key:"uid / ip",desc:"当前用户与 IP"}],params:"if (!plugin_fire('system.request', $ctx)) { /* 中断 */ }",notes:["核心已内置触发","return false 即拦截；可写 $ctx['response'] 短路 JSON","勿在此做耗时操作，影响全站 RT","勿默认拦截全站，以免锁死后台"],demo:`<?php
add_action('system.request', function (&$ctx) {
    // 示例：拦截指定接口（不要无条件 return false）
    if (($ctx['act'] ?? '') === 'OrderAdd' && ($ctx['scope'] ?? '') === 'home') {
        $ctx['error'] = '该接口已被插件拦截';
        return false;
    }
}, 50);`},{name:"admin.menu.filter",category:"system",type:"filter",status:"builtin",summary:"过滤 / 注入后台菜单项",description:"后台侧栏菜单渲染前调用。插件可追加自己的菜单、隐藏某项或调整排序。必须返回完整菜单数组。",timing:"后台菜单组装时",context:[{key:"admin",desc:"当前管理员信息（规划）"}],params:"$menus = apply_filters('admin.menu.filter', $menus, $ctx);",notes:["核心已内置触发（Vue BasicLayout + pluginMenuFilter）","返回值必须是数组"],demo:`<?php
add_filter('admin.menu.filter', function ($menus, $ctx) {
    $menus[] = [
        'key'   => 'MyPluginPage',
        'label' => '我的插件',
        'path'  => '/my-plugin',
    ];
    return $menus;
}, 100);`},{name:"admin.menu.badges",category:"system",type:"filter",status:"builtin",summary:"后台侧栏菜单待办角标数量",description:"后台拉取菜单角标时调用。返回以菜单 key 为键、待办数量为值的数组。核心已提供订单未交单、提现待审核；插件可追加或改写。",timing:"后台侧栏角标轮询",context:[{key:"admin",desc:"当前为后台请求"}],params:"$badges = apply_filters('admin.menu.badges', $badges, $ctx);",notes:["核心已内置触发（getMenuBadges）","返回值必须是关联数组","数量会与菜单 key 对齐展示"],demo:`<?php
add_filter('admin.menu.badges', function ($badges, $ctx) {
    $badges['MyPluginPage'] = 3;
    return $badges;
}, 100);`},{name:"admin.page.render",category:"system",type:"action_after",status:"builtin",summary:"后台页面渲染扩展点",description:"后台某页输出前后扩展 HTML/脚本注入（规划）。可用于挂载插件自定义面板、统计脚本等。",timing:"后台页渲染阶段",context:[{key:"page",desc:"页面标识"}],params:"do_action('admin.page.render', $ctx);",notes:["核心已内置触发"],demo:`<?php
add_action('admin.page.render', function (&$ctx) {
    if (($ctx['page'] ?? '') === 'order') {
        // 注入订单页扩展逻辑
    }
}, 100);`},{name:"api.plugin.dispatch.before",category:"api",type:"action_before",status:"builtin",summary:"公开插件调度前拦截",description:"api.php?act=plugin 入口。校验 plugin/action 后、分发前触发。返回 false 中断；可写 $ctx['response'] 短路返回。",timing:"公开调度校验通过后、filter 前",context:[{key:"plugin",desc:"目标插件 ID"},{key:"action",desc:"插件自定义 action"},{key:"params",desc:"完整请求参数"},{key:"uid / ip",desc:"用户与 IP"}],params:"if (do_action('api.plugin.dispatch.before', $ctx) === false) { /* 中断 */ }",notes:["核心已内置：plugin_api_dispatch()","公开调用无需登录（按业务自行鉴权）"],demo:`<?php
add_action('api.plugin.dispatch.before', function (&$ctx) {
    if (($ctx['plugin'] ?? '') === 'secret_tool' && empty($ctx['params']['token'])) {
        $ctx['error'] = '缺少 token';
        return false;
    }
}, 10);`},{name:"api.plugin.dispatch",category:"api",type:"filter",status:"builtin",summary:"公开调度：按 plugin+action 认领处理",description:"初始值为 null。匹配本插件的监听者返回响应数组（建议含 code/msg/data）；不匹配则原样返回 $result。全部返回 null 时接口报「无插件处理」。",timing:"before 通过后",context:[{key:"plugin",desc:"插件 ID"},{key:"action",desc:"自定义 action"},{key:"params",desc:"请求体"}],params:"$result = apply_filters('api.plugin.dispatch', null, $ctx);",notes:["调用：POST/GET api.php?act=plugin&plugin=xxx&action=yyy","必须 return；非本插件务必 return $result","hello_demo 已示例 action=ping"],demo:`<?php
add_filter('api.plugin.dispatch', function ($result, $ctx) {
    if (($ctx['plugin'] ?? '') !== 'hello_demo') {
        return $result;
    }
    if (($ctx['action'] ?? '') === 'ping') {
        return ['code' => 1, 'msg' => 'pong', 'data' => [
            'time' => date('Y-m-d H:i:s'),
            'params' => $ctx['params'] ?? [],
        ]];
    }
    return $result;
}, 100);`},{name:"api.plugin.dispatch.after",category:"api",type:"action_after",status:"builtin",summary:"公开调度完成后通知",description:"插件已返回结果、即将 dier 前触发。适合写审计日志。",timing:"调度成功拿到结果后",context:[{key:"plugin / action",desc:"调度目标"},{key:"result",desc:"响应数组"}],params:"do_action('api.plugin.dispatch.after', $ctx);",notes:["核心已内置"],demo:`<?php
add_action('api.plugin.dispatch.after', function (&$ctx) {
    error_log('[dispatch] ' . ($ctx['plugin'] ?? '') . '/' . ($ctx['action'] ?? ''));
}, 100);`},{name:"course.query.before",category:"course",type:"action_before",status:"builtin",summary:"查课前拦截 / 改参 / 短路",description:"HomeApi::getWk 在请求货源前触发。返回 false 中断；可改 $ctx['params']；写 $ctx['response'] 可跳过上游直接返回。",timing:"商品/货源校验通过后、callErjiuAdmin 前",context:[{key:"params",desc:"请求参数（可改）"},{key:"goods / hy",desc:"商品与货源"},{key:"uid",desc:"用户 ID"}],params:"if (do_action('course.query.before', $ctx) === false) { /* 中断 */ }",notes:["核心已埋点 getWk"],demo:`<?php
add_action('course.query.before', function (&$ctx) {
    // 示例：强制改学校字段
    // $ctx['params'][0] = '某某大学';
}, 100);`},{name:"course.query.filter",category:"course",type:"filter",status:"builtin",summary:"过滤查课返回结果",description:"货源查课成功后、输出前过滤。可增删课程、改文案。必须 return 数组。",timing:"上游返回成功后",context:[{key:"params / goods / hy",desc:"请求与商品上下文"}],params:"$Res = apply_filters('course.query.filter', $Res, $ctx);",notes:["核心已埋点"],demo:`<?php
add_filter('course.query.filter', function ($res, $ctx) {
    return $res;
}, 100);`},{name:"course.query.after",category:"course",type:"action_after",status:"builtin",summary:"查课完成后",description:"过滤后、dier 前触发。可再改 $ctx['result']。",timing:"查课结果即将输出前",context:[{key:"result",desc:"最终响应"}],params:"do_action('course.query.after', $ctx);",notes:["核心已埋点"],demo:`<?php
add_action('course.query.after', function (&$ctx) {
    error_log('[course.query] ok');
}, 100);`},{name:"order.query.before",category:"course",type:"action_before",status:"builtin",summary:"查单前拦截 / 改参 / 短路",description:"HomeApi::getOrder 入口。可限流、黑名单、自定义 response。",timing:"校验 user 非空后、选货源前",context:[{key:"params",desc:"请求参数"},{key:"uid / ip",desc:"用户与 IP"}],params:"if (do_action('order.query.before', $ctx) === false) { /* 中断 */ }",notes:["核心已埋点 getOrder"],demo:`<?php
add_action('order.query.before', function (&$ctx) {
    // return false;
}, 10);`},{name:"order.query.filter",category:"course",type:"filter",status:"builtin",summary:"过滤查单返回结果",description:"组装好对外响应后过滤。必须 return 数组。",timing:"关键词替换与日志写入后、输出前",context:[{key:"params / hy / raw",desc:"请求、货源、原始上游结果"}],params:"$ret = apply_filters('order.query.filter', $ret, $ctx);",notes:["核心已埋点"],demo:`<?php
add_filter('order.query.filter', function ($ret, $ctx) {
    return $ret;
}, 100);`},{name:"order.query.after",category:"course",type:"action_after",status:"builtin",summary:"查单完成后",description:"过滤后、dier 前。可改 $ctx['result']。",timing:"查单结果输出前",context:[{key:"result",desc:"最终响应"}],params:"do_action('order.query.after', $ctx);",notes:["核心已埋点"],demo:`<?php
add_action('order.query.after', function (&$ctx) {}, 100);`},{name:"order.budan.before",category:"order",type:"action_before",status:"builtin",summary:"补单前拦截 / 改参 / 短路",description:"HomeApi::budan。返回 false 中断；写 response 可自定义返回。",timing:"参数校验后、请求货源前",context:[{key:"params",desc:"请求参数含 id/aid 等"}],params:"if (do_action('order.budan.before', $ctx) === false) { /* 中断 */ }",notes:["核心已埋点 budan"],demo:`<?php
add_action('order.budan.before', function (&$ctx) {
    // $ctx['error'] = '禁止补单'; return false;
}, 10);`},{name:"order.budan.filter",category:"order",type:"filter",status:"builtin",summary:"过滤补单返回结果",description:"上游补单返回后过滤。必须 return 数组。",timing:"callErjiuAdmin 返回后",context:[{key:"params / hy",desc:"请求与货源"}],params:"$Res = apply_filters('order.budan.filter', $Res, $ctx);",notes:["核心已埋点"],demo:`<?php
add_filter('order.budan.filter', function ($res, $ctx) {
    return $res;
}, 100);`},{name:"order.budan.after",category:"order",type:"action_after",status:"builtin",summary:"补单完成后",description:"过滤后、dier 前。可改 $ctx['result']。",timing:"补单结果输出前",context:[{key:"result",desc:"最终响应"}],params:"do_action('order.budan.after', $ctx);",notes:["核心已埋点"],demo:`<?php
add_action('order.budan.after', function (&$ctx) {}, 100);`},{name:"user.register.before",category:"user",type:"action_before",status:"builtin",summary:"用户注册前校验，可拦截",description:"写入用户前触发。可做邀请码、黑名单、手机号段限制。返回 false 中断注册。",timing:"注册入库前",context:[{key:"user",desc:"待注册字段：user / phone / invite 等"}],params:"if (do_action('user.register.before', $ctx) === false) { /* 中断 */ }",notes:["before：返回 false 即中断"],demo:`<?php
add_action('user.register.before', function (&$ctx) {
    $phone = $ctx['user']['phone'] ?? '';
    if ($phone === '' || !preg_match('/^1\\d{10}$/', $phone)) {
        $ctx['error'] = '手机号不合法';
        return false; // 中断注册
    }
}, 10);`},{name:"user.register.after",category:"user",type:"action_after",status:"builtin",summary:"注册成功后赠送 / 通知",description:"用户已入库后触发。适合送余额、发站内信、同步 CRM。",timing:"注册成功后",context:[{key:"user_id",desc:"新用户 ID"},{key:"user",desc:"用户数据"}],params:"do_action('user.register.after', $ctx);",notes:[],demo:`<?php
add_action('user.register.after', function (&$ctx) {
    $uid = (int)($ctx['user_id'] ?? 0);
    // 示例：赠送积分 / 写日志
    error_log('[plugin] new user ' . $uid);
}, 100);`},{name:"user.login.before",category:"user",type:"action_before",status:"builtin",summary:"登录前拦截（风控 / 二次验证）",description:"校验账号密码通过前或通过后、写 session 前（以业务埋点为准）。可做异地登录限制、维护模式只读。",timing:"登录流程前置",context:[{key:"username",desc:"登录名"},{key:"ip",desc:"客户端 IP"}],params:"if (do_action('user.login.before', $ctx) === false) { /* 拒绝登录 */ }",notes:[],demo:`<?php
add_action('user.login.before', function (&$ctx) {
    $ip = $ctx['ip'] ?? ($_SERVER['REMOTE_ADDR'] ?? '');
    // 示例：黑名单 IP
    if ($ip === '1.2.3.4') {
        $ctx['error'] = '禁止登录';
        return false;
    }
}, 10);`},{name:"user.login.after",category:"user",type:"action_after",status:"builtin",summary:"登录成功后处理",description:"登录成功写会话后触发。适合登录日志、欢迎推送、刷新缓存。",timing:"登录成功后",context:[{key:"user_id",desc:"用户 ID"}],params:"do_action('user.login.after', $ctx);",notes:[],demo:`<?php
add_action('user.login.after', function (&$ctx) {
    error_log('[plugin] login uid=' . ($ctx['user_id'] ?? 0));
}, 100);`},{name:"user.balance.change.after",category:"user",type:"action_after",status:"builtin",summary:"余额变动后通知",description:"用户余额增减落库后触发。适合流水同步、低余额预警、分润计算。",timing:"余额变更成功后",context:[{key:"user_id",desc:"用户 ID"},{key:"change",desc:"变动金额（正负）"},{key:"balance",desc:"变更后余额"},{key:"reason",desc:"原因备注"}],params:"do_action('user.balance.change.after', $ctx);",notes:[],demo:`<?php
add_action('user.balance.change.after', function (&$ctx) {
    $uid = $ctx['user_id'] ?? 0;
    $change = $ctx['change'] ?? 0;
    // 推送 / 记扩展流水
}, 100);`},{name:"goods.list.filter",category:"goods",type:"filter",status:"builtin",summary:"改写商品列表数据",description:"商品列表返回前过滤。可隐藏下架项、追加角标字段、按等级改价展示。必须 return 列表。",timing:"列表接口组装后、响应前",context:[{key:"uid / grade",desc:"当前用户与等级（规划）"}],params:"$list = apply_filters('goods.list.filter', $list, $ctx);",notes:["必须返回数组"],demo:`<?php
add_filter('goods.list.filter', function ($list, $ctx) {
    foreach ($list as &$row) {
        $row['badge'] = '插件角标';
    }
    unset($row);
    return $list;
}, 100);`},{name:"goods.detail.filter",category:"goods",type:"filter",status:"builtin",summary:"改写商品详情",description:"详情接口返回前修改字段：说明文案、附加购买须知、动态库存展示等。",timing:"详情组装后",context:[{key:"goods_id",desc:"商品 ID"}],params:"$detail = apply_filters('goods.detail.filter', $detail, $ctx);",notes:[],demo:`<?php
add_filter('goods.detail.filter', function ($detail, $ctx) {
    $detail['docs'] = ($detail['docs'] ?? '') . "\\n【插件附加说明】";
    return $detail;
}, 100);`},{name:"goods.price.calc.filter",category:"goods",type:"filter",status:"builtin",summary:"改写价格计算结果",description:"单价/总价计算完成后过滤。可做活动价、会员折扣、渠道加价。注意幂等与精度。",timing:"价格计算后",context:[{key:"goods_id",desc:"商品 ID"},{key:"qty",desc:"数量"},{key:"uid",desc:"用户"}],params:"$price = apply_filters('goods.price.calc.filter', $price, $ctx);",notes:["返回数值或价格结构，需与埋点约定一致"],demo:`<?php
add_filter('goods.price.calc.filter', function ($price, $ctx) {
    // 示例：满 10 件 9 折
    $qty = (int)($ctx['qty'] ?? 1);
    if ($qty >= 10) {
        $price = round($price * 0.9, 2);
    }
    return $price;
}, 100);`},{name:"goods.stock.check.before",category:"goods",type:"action_before",status:"builtin",summary:"库存校验额外规则",description:"系统库存检查之外的业务规则：限购、地区禁售。返回 false 阻止下单。",timing:"下单库存校验阶段",context:[{key:"goods_id",desc:"商品"},{key:"qty",desc:"购买数"}],params:"if (do_action('goods.stock.check.before', $ctx) === false) { /* 无货/限购 */ }",notes:[],demo:`<?php
add_action('goods.stock.check.before', function (&$ctx) {
    if ((int)($ctx['qty'] ?? 0) > 50) {
        $ctx['error'] = '单次最多 50 件';
        return false;
    }
}, 10);`},{name:"order.create.before",category:"order",type:"action_before",status:"builtin",summary:"下单前校验",description:"创建订单前最后一道扩展校验：风控、优惠券、实名。返回 false 取消下单。",timing:"写订单前",context:[{key:"order",desc:"待创建订单字段"},{key:"uid",desc:"用户"}],params:"if (do_action('order.create.before', $ctx) === false) { /* 失败 */ }",notes:[],demo:`<?php
add_action('order.create.before', function (&$ctx) {
    if (empty($ctx['order']['goods_id'])) {
        $ctx['error'] = '缺少商品';
        return false;
    }
}, 10);`},{name:"order.create.after",category:"order",type:"action_after",status:"builtin",summary:"下单成功通知",description:"订单创建成功后触发。适合推送、同步 ERP、写扩展表。",timing:"订单入库后",context:[{key:"order_id",desc:"订单号/ID"},{key:"order",desc:"订单数据"}],params:"do_action('order.create.after', $ctx);",notes:[],demo:`<?php
add_action('order.create.after', function (&$ctx) {
    error_log('[plugin] order created ' . ($ctx['order_id'] ?? ''));
}, 100);`},{name:"order.pay.before",category:"order",type:"action_before",status:"builtin",summary:"支付前校验",description:"发起支付或余额扣款前。可拦截异常金额、冻结用户。",timing:"支付发起前",context:[{key:"order_id",desc:"订单"},{key:"amount",desc:"应付金额"}],params:"if (do_action('order.pay.before', $ctx) === false) { /* 中断支付 */ }",notes:[],demo:`<?php
add_action('order.pay.before', function (&$ctx) {
    if ((float)($ctx['amount'] ?? 0) <= 0) {
        return false;
    }
}, 10);`},{name:"order.pay.after",category:"order",type:"action_after",status:"builtin",summary:"支付成功后",description:"订单支付成功（余额或三方回调确认）后触发。发卡、交单、通知的核心扩展点。",timing:"支付成功落库后",context:[{key:"order_id",desc:"订单"},{key:"pay_type",desc:"支付方式"},{key:"amount",desc:"实付"}],params:"do_action('order.pay.after', $ctx);",notes:["核心已内置触发"],demo:`<?php
add_action('order.pay.after', function (&$ctx) {
    // 示例：支付成功推送微信
    $oid = $ctx['order_id'] ?? '';
    // notify_wechat('订单已支付: ' . $oid);
}, 100);`},{name:"order.submit.before",category:"order",type:"action_before",status:"builtin",summary:"交单前",description:"提交上游/货源交单前。可改对接参数或拦截。",timing:"交单请求发出前",context:[{key:"order_id",desc:"订单"},{key:"payload",desc:"交单载荷"}],params:"if (do_action('order.submit.before', $ctx) === false) { /* 取消交单 */ }",notes:[],demo:`<?php
add_action('order.submit.before', function (&$ctx) {
    // 修改交单附加字段
    $ctx['payload']['ext'] = 'from_plugin';
}, 100);`},{name:"order.submit.after",category:"order",type:"action_after",status:"builtin",summary:"交单后",description:"交单结果返回后触发。可记日志、失败重试策略。",timing:"交单完成（成功或失败均可能触发，以埋点为准）",context:[{key:"order_id",desc:"订单"},{key:"result",desc:"交单结果"}],params:"do_action('order.submit.after', $ctx);",notes:[],demo:`<?php
add_action('order.submit.after', function (&$ctx) {
    error_log(json_encode($ctx['result'] ?? [], JSON_UNESCAPED_UNICODE));
}, 100);`},{name:"order.status.change.after",category:"order",type:"action_after",status:"builtin",summary:"订单状态变更后",description:"订单状态从 A→B 后触发。适合状态机扩展、客户通知。",timing:"状态字段更新后",context:[{key:"order_id",desc:"订单"},{key:"from",desc:"原状态"},{key:"to",desc:"新状态"}],params:"do_action('order.status.change.after', $ctx);",notes:[],demo:`<?php
add_action('order.status.change.after', function (&$ctx) {
    if (($ctx['to'] ?? '') === 'success') {
        // 完成通知
    }
}, 100);`},{name:"order.refund.before",category:"order",type:"action_before",status:"builtin",summary:"退款前拦截",description:"发起退款前。可禁止已发货订单退款、要求人工审核。",timing:"退款执行前",context:[{key:"order_id",desc:"订单"},{key:"amount",desc:"退款金额"}],params:"if (do_action('order.refund.before', $ctx) === false) { /* 拒绝 */ }",notes:[],demo:`<?php
add_action('order.refund.before', function (&$ctx) {
    // return false; // 拒绝退款
}, 10);`},{name:"order.refund.after",category:"order",type:"action_after",status:"builtin",summary:"退款完成后",description:"退款成功后同步库存、通知、撤销分润。",timing:"退款成功后",context:[{key:"order_id",desc:"订单"},{key:"amount",desc:"退款额"}],params:"do_action('order.refund.after', $ctx);",notes:[],demo:`<?php
add_action('order.refund.after', function (&$ctx) {
    error_log('[plugin] refund ' . ($ctx['order_id'] ?? ''));
}, 100);`},{name:"order.card.deliver.after",category:"order",type:"action_after",status:"builtin",summary:"发卡完成后",description:"卡密/自动发货完成后触发。可二次加密存储、邮件抄送。",timing:"发卡成功后",context:[{key:"order_id",desc:"订单"},{key:"cards",desc:"卡密列表"}],params:"do_action('order.card.deliver.after', $ctx);",notes:["注意卡密脱敏与日志安全"],demo:`<?php
add_action('order.card.deliver.after', function (&$ctx) {
    $count = is_array($ctx['cards'] ?? null) ? count($ctx['cards']) : 0;
    error_log('[plugin] delivered cards=' . $count);
}, 100);`},{name:"payment.channel.filter",category:"payment",type:"filter",status:"builtin",summary:"增减支付通道列表",description:"收银台展示通道前过滤。可按用户等级隐藏某通道、插入插件自有通道。",timing:"通道列表返回前",context:[{key:"uid",desc:"用户"},{key:"amount",desc:"金额"}],params:"$channels = apply_filters('payment.channel.filter', $channels, $ctx);",notes:[],demo:`<?php
add_filter('payment.channel.filter', function ($channels, $ctx) {
    // 移除某通道
    return array_values(array_filter($channels, function ($c) {
        return ($c['id'] ?? '') !== 'disabled_pay';
    }));
}, 100);`},{name:"payment.create.before",category:"payment",type:"action_before",status:"builtin",summary:"创建支付单前",description:"调用支付网关下单前。可改附加参数或拦截。",timing:"创建支付单前",context:[{key:"order_id",desc:"订单"},{key:"channel",desc:"通道"}],params:"if (do_action('payment.create.before', $ctx) === false) { /* 中断 */ }",notes:[],demo:`<?php
add_action('payment.create.before', function (&$ctx) {
    $ctx['extra']['plugin'] = '1';
}, 100);`},{name:"payment.callback.after",category:"payment",type:"action_after",status:"builtin",summary:"支付回调处理完成后",description:"三方异步回调验签并更新订单后触发。适合对账、二次通知。",timing:"回调业务处理成功后",context:[{key:"order_id",desc:"订单"},{key:"trade_no",desc:"渠道单号"}],params:"do_action('payment.callback.after', $ctx);",notes:[],demo:`<?php
add_action('payment.callback.after', function (&$ctx) {
    error_log('[plugin] pay cb ' . ($ctx['trade_no'] ?? ''));
}, 100);`},{name:"notify.send.before",category:"notify",type:"action_before",status:"builtin",summary:"消息发送前拦截 / 换通道",description:"邮件/短信/微信推送发出前。可换模板、静默某类通知。返回 false 取消发送。",timing:"发送前",context:[{key:"channel",desc:"mail / sms / wechat"},{key:"to",desc:"接收方"},{key:"content",desc:"内容"}],params:"if (do_action('notify.send.before', $ctx) === false) { /* 不发 */ }",notes:[],demo:`<?php
add_action('notify.send.before', function (&$ctx) {
    if (($ctx['channel'] ?? '') === 'sms') {
        // 夜间免打扰示例
        $h = (int)date('G');
        if ($h >= 23 || $h < 7) {
            return false;
        }
    }
}, 10);`},{name:"notify.send.after",category:"notify",type:"action_after",status:"builtin",summary:"消息发送后记日志",description:"发送结束后触发（成功/失败以 ctx 为准）。写扩展发送日志。",timing:"发送结束后",context:[{key:"channel",desc:"通道"},{key:"ok",desc:"是否成功"}],params:"do_action('notify.send.after', $ctx);",notes:[],demo:`<?php
add_action('notify.send.after', function (&$ctx) {
    error_log('[notify] ' . json_encode($ctx, JSON_UNESCAPED_UNICODE));
}, 100);`},{name:"template.list.filter",category:"template",type:"filter",status:"builtin",summary:"后台模板配置页列表过滤",description:"系统设置 → 模板配置拉取列表时触发。$value 为卡片数组（name/version/docs/author/image/key/has_config）。必须 return 数组。模板插件安装后会自动出现在列表中，一般无需监听此钩子。",timing:"get_template 组装 home/user 列表后",context:[{key:"kind",desc:"home=前台模板，user=用户后台模板"}],params:"apply_filters('template.list.filter', $list, ['kind' => 'home']);",notes:["核心已内置触发","category=template 的插件安装后自动挂载 theme/ 到模板目录"],demo:`<?php
if (!defined('PLUGIN_LOADED')) { exit; }

add_filter('template.list.filter', function ($list, $ctx) {
    return is_array($list) ? $list : [];
}, 100);`},{name:"plugin.install.after",category:"plugin",type:"action_after",status:"builtin",summary:"插件安装完成后",description:"PluginManager 安装（含 zip）写入 DB 并执行 install.sql 后触发。可做安装欢迎、依赖检查。",timing:"安装成功后",context:[{key:"plugin_id",desc:"插件 ID"}],params:"Hook::doAction('plugin.install.after', $ctx);",notes:["核心已触发"],demo:`<?php
add_action('plugin.install.after', function (&$ctx) {
    if (($ctx['plugin_id'] ?? '') === 'hello_demo') {
        error_log('hello_demo installed');
    }
}, 100);`},{name:"plugin.enable.after",category:"plugin",type:"action_after",status:"builtin",summary:"插件启用后",description:"status 置为启用后触发。下次请求才会加载入口；此处可清缓存。",timing:"启用成功后",context:[{key:"plugin_id",desc:"插件 ID"}],params:"Hook::doAction('plugin.enable.after', $ctx);",notes:["核心已触发"],demo:`<?php
add_action('plugin.enable.after', function (&$ctx) {
    // 清 opcode / 业务缓存
}, 100);`},{name:"plugin.disable.before",category:"plugin",type:"action_before",status:"builtin",summary:"插件禁用前，可阻止",description:"禁用前触发。返回 false 可阻止禁用（例如存在未完成任务）。",timing:"禁用操作前",context:[{key:"plugin_id",desc:"插件 ID"}],params:"if (Hook::doAction('plugin.disable.before', $ctx) === false) { /* 拒绝禁用 */ }",notes:["核心已触发"],demo:`<?php
add_action('plugin.disable.before', function (&$ctx) {
    // return false; // 阻止禁用
}, 10);`},{name:"plugin.uninstall.before",category:"plugin",type:"action_before",status:"builtin",summary:"卸载前，可阻止",description:"卸载（删记录/可选删文件）前触发。返回 false 阻止卸载。",timing:"卸载前",context:[{key:"plugin_id",desc:"插件 ID"},{key:"delete_files",desc:"是否删目录"}],params:"if (Hook::doAction('plugin.uninstall.before', $ctx) === false) { /* 拒绝 */ }",notes:["核心已触发"],demo:`<?php
add_action('plugin.uninstall.before', function (&$ctx) {
    // 清理插件私有数据后再允许卸载
}, 10);`}],A={title:"钩子 API 速查",items:[{title:"注册动作",code:`add_action('hook.name', function (&$ctx) {
    // ...
    // before 钩子可 return false 中断
}, 100);`},{title:"触发动作",code:`$ctx = ['order_id' => 1];
$ok = do_action('hook.name', $ctx); // false=被 before 中断`},{title:"注册过滤",code:`add_filter('hook.name', function ($value, $ctx) {
    // 修改 $value
    return $value; // 必须返回
}, 100);`},{title:"触发过滤",code:"$value = apply_filters('hook.name', $value, $ctx);"},{title:"读插件配置",code:"$v = plugin_config('field_key', '默认值', 'plugin_id');"},{title:"最小插件骨架",code:`<?php
if (!defined('PLUGIN_LOADED')) { exit; }

add_action('system.boot', function (&$ctx) {
    error_log('my plugin boot');
}, 100);`}]},b=`<?php
/**
 * 示例插件：hello_demo
 */
if (!defined('PLUGIN_LOADED')) {
    exit;
}

add_action('system.boot', function (&$ctx) {
    $msg = plugin_config('welcome_msg', 'Hello Plugin', 'hello_demo');
    $enableLog = plugin_config('enable_log', '1', 'hello_demo');
    if ((string)$enableLog === '1') {
        error_log('[hello_demo] boot: ' . $msg);
    }
    $ctx['hello_demo'] = $msg;
}, 100);

add_action('system.request', function (&$ctx) {
    // 每次请求可扩展
}, 100);`;function k(t){return $(this,null,function*(){const i=t||"";try{yield navigator.clipboard.writeText(i),f.success("已复制")}catch(e){const a=document.createElement("textarea");a.value=i,document.body.appendChild(a),a.select();try{document.execCommand("copy"),f.success("已复制")}catch(s){f.error("复制失败")}document.body.removeChild(a)}})}function j(t){if(!t)return"";const e=t.type==="filter"?`add_filter('${t.name}', function ($value, $ctx) {
    // TODO: 处理 $value
    return $value;
}, 100);`:`add_action('${t.name}', function (&$ctx) {
    // TODO: ${t.summary}
}, 100);`;return`<?php
/**
 * 插件入口示例 — 监听 ${t.name}
 * 目录：plugins/my_plugin/plugin.php
 */
if (!defined('PLUGIN_LOADED')) {
    exit;
}

${e}
`}const H={class:"guide-title"},L={class:"code-block"},N={class:"code-toolbar"},C={class:"code-block"},T={__name:"HookApiGuideModal",props:{open:{type:Boolean,default:!1}},emits:["update:open"],setup(t){return(i,e)=>{const a=h,s=D,p=I,m=O;return y(),P(m,{open:t.open,title:"钩子 API 速查 + hello_demo",width:"720px",footer:null,"destroy-on-close":"","onUpdate:open":e[1]||(e[1]=o=>i.$emit("update:open",o))},{default:l(()=>[u(a,{type:"info","show-icon":"",style:{"margin-bottom":"12px"},message:"入口文件 plugins/{id}/plugin.php 必须检测 PLUGIN_LOADED；优先级越小越先执行（默认 100）。"}),(y(!0),x(q,null,v(c(A).items,(o,r)=>(y(),x("div",{key:r,class:"guide-block"},[n("div",H,[n("span",null,g(o.title),1),u(s,{type:"link",size:"small",onClick:d=>c(k)(o.code)},{default:l(()=>[...e[2]||(e[2]=[_("复制",-1)])]),_:1},8,["onClick"])]),n("pre",L,[n("code",null,g(o.code),1)])]))),128)),u(p,null,{default:l(()=>[...e[3]||(e[3]=[_("hello_demo 实装参考",-1)])]),_:1}),n("div",N,[u(s,{size:"small",type:"primary",ghost:"",onClick:e[0]||(e[0]=o=>c(k)(c(b)))},{default:l(()=>[...e[4]||(e[4]=[_("复制 hello_demo",-1)])]),_:1})]),n("pre",C,[n("code",null,g(c(b)),1)])]),_:1},8,["open"])}}},F=E(T,[["__scopeId","data-v-3b546c70"]]);export{S as H,B as P,R as a,F as b,k as c,j as f};
