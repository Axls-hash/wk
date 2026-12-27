var A=(T,D,n)=>new Promise((g,p)=>{var v=a=>{try{c(n.next(a))}catch(b){p(b)}},I=a=>{try{c(n.throw(a))}catch(b){p(b)}},c=a=>a.done?g(a.value):Promise.resolve(a.value).then(v,I);c((n=n.apply(T,D)).next())});import{Z as M,W as i,a1 as o,Y as l,k as f,X as _,G as h,F as q,a2 as $,$ as R,a0 as u,a3 as m,U as w,u as j,y as U,f as E,c as O}from"./vue-vendor-vfUKq6kj.js";import{c as z,b as V}from"./HookApiGuideModal-DsHz0wfj.js";import{_ as Q}from"./_plugin-vue_export-helper-DlAUqK2U.js";import{B as F,bn as Y,ak as K,bI as X,ay as W,aj as Z}from"./ant-design-vue-B42vPetF.js";const J=[{id:"overview",label:"快速了解"},{id:"create",label:"从零创建"},{id:"json",label:"plugin.json"},{id:"entry",label:"plugin.php"},{id:"hooks",label:"钩子用法"},{id:"hooklist",label:"钩子清单"},{id:"config",label:"配置读写"},{id:"sql",label:"SQL 生命周期"},{id:"pack",label:"打包安装"},{id:"debug",label:"调试清单"},{id:"security",label:"安全红线"},{id:"theme",label:"模板插件"}],G=[{id:"overview",title:"快速了解",lead:"纯 PHP 插件：放到 /plugins，用钩子扩展业务；后台安装启用即可。",bullets:["目录名 = plugin.json 的 id（小写+下划线）","必填：plugin.json + plugin.php","入口必须检测 PLUGIN_LOADED","管理：应用商店 → 本地商店 / 已安装 / 钩子列表 / 开发教程","运行时只能读写本插件目录"],code:`plugins/my_first/
├── plugin.json      # 清单（必填）
├── plugin.php       # 入口（必填）
├── install.sql      # 可选
├── uninstall.sql    # 可选
├── theme/           # 仅模板插件
└── README.md        # 可选`,codeLabel:"目录结构"},{id:"create",title:"从零创建（5 步）",lead:"复制下列步骤即可跑通第一个「启动写日志」插件。",steps:[{title:"1. 建目录",body:"在站点根下创建 plugins/my_first/（目录名必须等于 id）。"},{title:"2. 写 plugin.json",body:"填写 id / name / version；可选 config_schema 供后台配置。hooks 只是声明，不会自动注册。"},{title:"3. 写 plugin.php",body:"检测 PLUGIN_LOADED 后 add_action('system.boot', ...)。"},{title:"4. 后台安装启用",body:"应用商店 → 本地商店 → 安装；已安装中确认「已启用」。"},{title:"5. 验证",body:"改配置保存；刷新业务请求；查看 PHP error_log。"}]},{id:"json",title:"plugin.json 字段",lead:"清单决定商店展示、入口文件与配置表单。",table:[{field:"id",req:"必填",desc:"唯一 ID，与目录名一致"},{field:"name",req:"必填",desc:"后台显示名称"},{field:"version",req:"必填",desc:"语义化版本，如 1.0.0"},{field:"author",req:"可选",desc:"作者"},{field:"description",req:"可选",desc:"简介"},{field:"category",req:"可选",desc:"tool / notify / order / pay / template / other"},{field:"template",req:"模板插件必填",desc:"area/device/key/docs/image，见「模板插件」"},{field:"entry",req:"可选",desc:"入口文件，默认 plugin.php"},{field:"hooks",req:"可选",desc:"文档声明，不自动注册"},{field:"config_schema",req:"可选",desc:"后台配置项定义"},{field:"icon",req:"可选",desc:"相对插件目录的图标"}],code:`{
  "id": "my_first",
  "name": "我的第一个插件",
  "version": "1.0.0",
  "author": "你的名字",
  "description": "启动时写日志，可配置前缀",
  "category": "tool",
  "entry": "plugin.php",
  "hooks": ["system.boot"],
  "config_schema": {
    "log_prefix": {
      "type": "string",
      "label": "日志前缀",
      "default": "[my_first]"
    }
  }
}`,codeLabel:"完整示例"},{id:"entry",title:"plugin.php 入口约定",lead:"禁止浏览器直访；只在站点加载插件时执行。",bullets:["动作钩子：function (&$ctx) — 引用上下文","过滤钩子：function ($value, $ctx) — 必须 return","优先级：数字越小越先，默认 100","plugin_config($key, $default, $pluginId) 读配置","plugin_path('相对路径') 读本插件目录文件，禁止 ../"],code:`<?php
if (!defined('PLUGIN_LOADED')) {
    exit;
}

add_action('system.boot', function (&$ctx) {
    $prefix = plugin_config('log_prefix', '[my_first]', 'my_first');
    error_log($prefix . ' boot at ' . date('Y-m-d H:i:s'));
    $ctx['my_first'] = true;
}, 100);`,codeLabel:"最小可运行入口"},{id:"hooks",title:"钩子用法",lead:"命名：域.动作.时机。before 可中断；after 仅通知；filter 必须返回值。",table:[{field:"before",req:"add_action",desc:"return false 中断主流程，尽量写 $ctx['error']"},{field:"after",req:"add_action",desc:"忽略返回值"},{field:"filter",req:"add_filter",desc:"必须 return 处理后的值"}],bullets:["plugin.json 的 hooks 不会自动注册，必须在 plugin.php 里 add_action / add_filter","完整钩子见下一节，或本页「钩子列表」","公开入口：api.php?act=plugin&plugin={id}&action={自定义}，用 api.plugin.dispatch 认领"],code:`add_action('hook.name', function (&$ctx) { /* before 可 return false */ }, 100);

add_filter('hook.name', function ($value, $ctx) {
    return $value;
}, 100);

add_action('order.create.before', function (&$ctx) {
    if (empty($ctx['order']['goods_id'])) {
        $ctx['error'] = '缺少商品';
        return false;
    }
}, 10);

add_filter('api.plugin.dispatch', function ($result, $ctx) {
    if (($ctx['plugin'] ?? '') !== 'my_first') {
        return $result;
    }
    if (($ctx['action'] ?? '') === 'ping') {
        return ['code' => 1, 'msg' => 'pong', 'data' => ['time' => date('Y-m-d H:i:s')]];
    }
    return $result;
}, 100);`,codeLabel:"注册 + 拦截 + 公开调度"},{id:"hooklist",title:"钩子清单",lead:"共 46 个。类型：前置可中断 / 后置通知 / 过滤必须 return。",table:[{field:"system.boot",req:"after",desc:"插件加载完，每请求早期一次"},{field:"system.request",req:"before",desc:"业务前；return false 拦截；勿无条件拦截全站"},{field:"admin.menu.filter",req:"filter",desc:"后台菜单追加/隐藏"},{field:"admin.menu.badges",req:"filter",desc:"侧栏角标 菜单key=>数量"},{field:"admin.page.render",req:"after",desc:"后台页渲染扩展"},{field:"api.plugin.dispatch.before",req:"before",desc:"公开调度前拦截"},{field:"api.plugin.dispatch",req:"filter",desc:"按 plugin+action 认领，非本插件 return $result"},{field:"api.plugin.dispatch.after",req:"after",desc:"调度完成后记日志"},{field:"course.query.before / filter / after",req:"三件套",desc:"查课：拦截改参 / 改结果 / 输出前"},{field:"order.query.before / filter / after",req:"三件套",desc:"查单"},{field:"order.budan.before / filter / after",req:"三件套",desc:"补单"},{field:"user.register.before / after",req:"before+after",desc:"注册校验 / 入库后送礼通知"},{field:"user.login.before / after",req:"before+after",desc:"登录拦截 / 登录成功"},{field:"user.balance.change.after",req:"after",desc:"余额变动：change / balance / reason"},{field:"goods.list.filter",req:"filter",desc:"改商品列表"},{field:"goods.detail.filter",req:"filter",desc:"改商品详情"},{field:"goods.price.calc.filter",req:"filter",desc:"改价，注意精度"},{field:"goods.stock.check.before",req:"before",desc:"限购/禁售"},{field:"order.create.before / after",req:"before+after",desc:"下单校验 / 下单成功"},{field:"order.pay.before / after",req:"before+after",desc:"支付前 / 支付成功"},{field:"order.submit.before / after",req:"before+after",desc:"交单改 payload / 交单结果"},{field:"order.status.change.after",req:"after",desc:"状态 from→to"},{field:"order.refund.before / after",req:"before+after",desc:"退款拦截 / 退款完成"},{field:"order.card.deliver.after",req:"after",desc:"发卡完成，日志勿打卡密"},{field:"payment.channel.filter",req:"filter",desc:"增减支付通道"},{field:"payment.create.before",req:"before",desc:"创建支付单前"},{field:"payment.callback.after",req:"after",desc:"回调验签更新后，须幂等"},{field:"notify.send.before / after",req:"before+after",desc:"发消息前可取消 / 发送结束"},{field:"template.list.filter",req:"filter",desc:"模板配置列表；模板插件一般不必听"},{field:"plugin.install.after",req:"after",desc:"安装成功"},{field:"plugin.enable.after",req:"after",desc:"启用后，下次请求才加载入口"},{field:"plugin.disable.before",req:"before",desc:"return false 阻止禁用"},{field:"plugin.uninstall.before",req:"before",desc:"可阻止卸载"}]},{id:"config",title:"配置读写",lead:"config_schema 驱动后台表单；保存后下一请求生效。",steps:[{title:"声明",body:"在 plugin.json 写 config_schema（type: string / textarea）。"},{title:"后台保存",body:"已安装 → 配置 → 保存。"},{title:"运行时读取",body:"plugin_config('log_prefix', '[my_first]', 'my_first'); 第三参可省略。"}],code:`$prefix = plugin_config('log_prefix', '[my_first]', 'my_first');
$all    = plugin_config(null, [], 'my_first');`,codeLabel:"读取配置"},{id:"sql",title:"SQL 生命周期",lead:"install.sql 安装时执行；uninstall.sql 卸载时执行。仅允许插件目录内文件。",code:"-- install.sql\nCREATE TABLE IF NOT EXISTS `sky_my_first_log` (\n  `id` int(11) NOT NULL AUTO_INCREMENT,\n  `msg` varchar(255) NOT NULL,\n  `created_at` varchar(32) NOT NULL,\n  PRIMARY KEY (`id`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n-- uninstall.sql\nDROP TABLE IF EXISTS `sky_my_first_log`;",codeLabel:"示例 SQL",bullets:["表名建议带插件前缀，避免冲突","不要改主站公共表结构"]},{id:"pack",title:"打包与安装",lead:"可直接放目录，或 zip 上传。安装后可选立即启用。",bullets:["本地商店：扫描 /plugins 下有合法 json、尚未安装的目录","zip 禁止路径穿越 ../","启用后下次请求才加载入口、注册钩子"],code:`my_first.zip
└── my_first/
    ├── plugin.json
    └── plugin.php

# 或 zip 根目录直接是 json + php`,codeLabel:"zip 结构"},{id:"debug",title:"调试清单",lead:"按现象逐项排查。",table:[{field:"商店看不到",req:"—",desc:"json 是否合法；id 是否等于目录名"},{field:"已装不生效",req:"—",desc:"是否已启用；PLUGIN_LOADED 是否误 exit"},{field:"钩子不跑",req:"—",desc:"是否启用；是否写了 add_*；回调是否误拦截"},{field:"配置读空",req:"—",desc:"plugin_id / key 是否写对"},{field:"SQL 未跑",req:"—",desc:"文件是否在插件根；查 PHP/MySQL 日志"}]},{id:"security",title:"安全红线",lead:"插件与站点同进程，权限等同站点代码。",bullets:["入口必须检测 PLUGIN_LOADED","禁止 eval / 动态 include 用户路径","日志勿打印卡密、密码、支付密钥","SQL 仅用本目录 install/uninstall.sql","before 中断时写 $ctx['error']","act=plugin 自行鉴权","只能读写本插件目录；用 plugin_path，禁止 ../","system.request 不要默认拦截全站","支付回调与发货必须幂等"]},{id:"theme",title:"模板插件",lead:"category=template：安装后出现在系统设置 → 模板配置。支持 PHP、单页 HTML、SPA 产物。",bullets:["页面放 theme/；入口三选一：index.php、index.html、dist/index.html（也认 spa/、build/）","可选 set.php（配置页）、route.php（/?mod=route&p=...）、conf.json、index.png","/?mod=xxx 找 xxx.php 或 xxx.html；HTML/SPA 相对路径会指到本模板目录","SPA 用 hash 路由（/#/）","template.area = home | user | both；device = pc | mobile | both；key 勿用 default/cloud"],table:[{field:"area",req:"必填",desc:"home 前台 / user 用户后台 / both"},{field:"device",req:"可选",desc:"pc / mobile / both，默认 both"},{field:"key",req:"可选",desc:"模板标识，默认等于插件 id"},{field:"docs",req:"可选",desc:"「相关说明」"},{field:"image",req:"可选",desc:"预览图，相对 theme/ 或绝对路径"}],code:`{
  "id": "my_theme",
  "name": "我的前台模板",
  "version": "1.0.0",
  "category": "template",
  "template": {
    "area": "home",
    "device": "both",
    "key": "my_theme",
    "docs": "选择后作为前台模板",
    "image": "index.png"
  }
}`,codeLabel:"plugin.json 模板段"}],ee={class:"plugin-page"},te={class:"main-container"},le={class:"dev-guide"},ie={class:"dev-hero"},oe={class:"dev-hero-actions"},de={class:"dev-layout"},re={class:"dev-nav","aria-label":"教程目录"},se=["onClick"],ae=["id"],ne={class:"dev-section-title"},ce={key:0,class:"dev-section-lead"},fe={key:1,class:"dev-steps"},ue={key:2,class:"dev-bullets"},pe={class:"code-toolbar code-toolbar--label"},be={class:"code-label"},_e={class:"code-block"},me={__name:"PluginDevGuide",setup(T){const D=M(),n=E(!1),g=E(""),p=E("overview"),v=E(null),I=[{title:"字段 / 项",dataIndex:"field",width:160},{title:"必填",dataIndex:"req",width:80},{title:"说明",dataIndex:"desc"}],c=O(()=>{const d=(g.value||"").trim().toLowerCase();return d?G.filter(e=>[e.title,e.lead,e.code,...e.bullets||[],...(e.steps||[]).flatMap(s=>[s.title,s.body]),...(e.table||[]).flatMap(s=>[s.field,s.req,s.desc])].filter(Boolean).join(`
`).toLowerCase().includes(d)):G}),a=O(()=>{const d=new Set(c.value.map(e=>e.id));return J.filter(e=>d.has(e.id))}),b=d=>A(this,null,function*(){p.value=d,yield U(),yield U();const e=document.getElementById("dev-"+d),r=v.value;e&&r?r.scrollTo({top:Math.max(0,e.offsetTop-8),behavior:"smooth"}):e&&e.scrollIntoView({behavior:"smooth",block:"start"})}),B=()=>{var k;const d=v.value;if(!d)return;const e=c.value;let r=((k=e[0])==null?void 0:k.id)||"overview";const s=d.scrollTop+24;for(const x of e){const L=document.getElementById("dev-"+x.id);L&&L.offsetTop<=s&&(r=x.id)}p.value=r},H=()=>{D.push("/plugin-store/hooks")};return(d,e)=>{const r=F,s=Y,k=K,x=W,L=Z;return i(),o("div",ee,[l("div",te,[f(L,{bordered:!1},{default:_(()=>[l("div",le,[l("header",ie,[e[7]||(e[7]=l("div",{class:"dev-hero-text"},[l("p",{class:"dev-eyebrow"},"Plugin SDK · Local PHP"),l("h2",{class:"dev-title"},"本地插件开发教程"),l("p",{class:"dev-lead"},[h(" 从目录结构到钩子、配置、SQL、打包与排错。完整 Markdown 见站点 "),l("code",null,"docs/插件开发教程.md")])],-1)),l("div",oe,[f(r,{type:"primary",class:"dev-cta",onClick:e[0]||(e[0]=t=>b("create"))},{default:_(()=>[...e[4]||(e[4]=[h(" 从零创建 ",-1)])]),_:1}),f(r,{class:"dev-cta",onClick:H},{default:_(()=>[...e[5]||(e[5]=[h("钩子列表",-1)])]),_:1}),f(r,{class:"dev-cta",onClick:e[1]||(e[1]=t=>n.value=!0)},{default:_(()=>[...e[6]||(e[6]=[h("API 速查",-1)])]),_:1})]),f(s,{value:g.value,"onUpdate:value":e[2]||(e[2]=t=>g.value=t),class:"dev-search",placeholder:"搜索教程章节 / 关键词","allow-clear":"",size:"large"},null,8,["value"])]),l("div",de,[l("nav",re,[(i(!0),o(q,null,$(a.value,t=>(i(),o("button",{key:t.id,type:"button",class:R(["dev-nav-item",{active:p.value===t.id}]),onClick:S=>b(t.id)},u(t.label),11,se))),128))]),l("div",{class:"dev-content",ref_key:"devContentRef",ref:v,onScroll:B},[(i(!0),o(q,null,$(c.value,t=>{var S,N,C;return i(),o("section",{id:"dev-"+t.id,key:t.id,class:"dev-section"},[l("h3",ne,u(t.title),1),t.lead?(i(),o("p",ce,u(t.lead),1)):m("",!0),(S=t.steps)!=null&&S.length?(i(),o("ol",fe,[(i(!0),o(q,null,$(t.steps,(y,P)=>(i(),o("li",{key:P},[l("strong",null,u(y.title),1),l("span",null,u(y.body),1)]))),128))])):m("",!0),(N=t.bullets)!=null&&N.length?(i(),o("ul",ue,[(i(!0),o(q,null,$(t.bullets,(y,P)=>(i(),o("li",{key:P},u(y),1))),128))])):m("",!0),(C=t.table)!=null&&C.length?(i(),w(k,{key:3,size:"small",pagination:!1,"row-key":"field",columns:I,"data-source":t.table,class:"dev-table"},null,8,["data-source"])):m("",!0),t.code?(i(),o(q,{key:4},[l("div",pe,[l("span",be,u(t.codeLabel||"代码"),1),f(r,{size:"small",type:"primary",ghost:"",onClick:y=>j(z)(t.code)},{icon:_(()=>[f(j(X))]),default:_(()=>[e[8]||(e[8]=h(" 复制 ",-1))]),_:1},8,["onClick"])]),l("pre",_e,[l("code",null,u(t.code),1)])],64)):m("",!0)],8,ae)}),128)),c.value.length?m("",!0):(i(),w(x,{key:0,description:"无匹配章节，请清空搜索"}))],544)])])]),_:1})]),f(V,{open:n.value,"onUpdate:open":e[3]||(e[3]=t=>n.value=t)},null,8,["open"])])}}},ke=Q(me,[["__scopeId","data-v-6b0b7334"]]);export{ke as default};
