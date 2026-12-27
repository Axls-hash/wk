<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
global $BackGround, $UserData, $version, $conf, $fileName;
$Fz = login_data::isFz();
$showSubMenu = $Fz && is_sub_enabled();
if ($UserData && $fileName == 'login.php') {
    header('Location: /user/index.php');
    die;
}
?>
<!doctype html>
<html<?php if ($UserData && $fileName != 'login.php' && (empty($_GET['mod']) || $_GET['mod'] != 'invite')) echo ' class="up-page"'; ?>>

<head>
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta charset="utf-8">
    <title>
        <?= $title  . $conf['title'] ?>
    </title>
    <script src="/admin/assets/js/vue.min.js?vs=<?= $version ?>"></script>
    <script src="/admin/assets/js/element.index.min.js?vs=<?= $version ?>" type="application/javascript"></script>
    <link href="/admin/assets/css/element.index.min.css?vs=<?= $version ?>"
        type="text/css" rel="stylesheet" />
    <script src="/admin/assets/js/jquery.min.js?vs=<?= $version ?>" type="application/javascript"></script>
    <link href="/admin/assets/css/layui.min.css?vs=<?= $version ?>" type="text/css" rel="stylesheet" />
    <script src="/admin/assets/js/layui.min.js?vs=<?= $version ?>"
        type="application/javascript"></script>
    <script src="/admin/assets/js/iview.min.js" type="application/javascript"></script>
    <link href="https://assets.ithxs.com/cdn/iview/2.9.2/iview.css?vs=<?= $version ?>" type="text/css"
        rel="stylesheet" />
    <script src="/admin/assets/js/ajax.js?v=<?= date('Y-m-d') ?>&t=4.9.3"></script>
    <link href="/admin/assets/css/style.css?vs=<?= $version ?>" type="text/css" rel="stylesheet" />
    <link href="/admin/assets/css/vant.css?vs=<?= $version ?>" type="text/css"
        rel="stylesheet" />
    <script src="/admin/assets/js/vant.min.js?vs=<?= $version ?>"
        type="application/javascript"></script>
    <link href="/user/template/default/assets/app.css?vs=<?= $version ?>&t=subflat2" type="text/css" rel="stylesheet" />
    <script>
        (function () {
            var dark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        })();
    </script>
</head>
<?php
if (!function_exists('up_icon')) {
    function up_icon($name)
    {
        $p = [
            'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
            'cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
            'log' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
            'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
            'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>',
            'trophy' => '<path d="M8 21h8"/><path d="M12 17v4"/><path d="M7 4h10v4a5 5 0 0 1-10 0V4z"/><path d="M17 8h2a3 3 0 0 0 0-6h-2"/><path d="M7 8H5a3 3 0 0 1 0-6h2"/>',
            'transfer' => '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
            'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
            'folder' => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
            'package' => '<line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
            'orders' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
            'layout' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/>',
            'pay' => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
            'globe' => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
            'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
            'more' => '<circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>',
        ];
        $d = isset($p[$name]) ? $p[$name] : $p['home'];
        return '<svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    }
}
$pageHeading = isset($title) ? trim(preg_replace('/\s*-\s*$/', '', $title)) : '用户中心';
?>
<?php

if ($UserData && $fileName != 'login.php' && (empty($_GET['mod']) || $_GET['mod'] != 'invite')) {
?>
    <body class="up-app">
        <div class="page-loading-bar" id="pageLoadingBar">
            <div class="progress-line"></div>
        </div>

        <div id="app2">
            <div class="up-overlay" :class="{active: !isDesktop && sidebarActive}" @click="toggleSidebar"></div>

            <header class="up-topbar">
                <button type="button" class="up-topbar-btn" @click="toggleSidebar" aria-label="打开菜单">
                    <?= up_icon('menu') ?>
                </button>
                <div class="up-topbar-title"><?= htmlspecialchars($pageHeading, ENT_QUOTES, 'UTF-8') ?></div>
            </header>

            <aside class="up-sider" :class="{active: sidebarActive || isDesktop}">
                <div class="up-sider-head">
                    <h3 class="up-sider-title">用户中心</h3>
                    <p class="up-sider-sub">账户与站点管理</p>
                </div>
                <div class="up-account">
                    <img class="up-account-avatar" :src="userInfo.avatar" alt=""
                        v-show="userInfo.avatar"
                        src="<?= htmlspecialchars(user_avatar_url($UserData), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="up-account-meta">
                        <div class="up-account-name">{{ userInfo.name || '用户' }}</div>
                        <div class="up-account-type">{{ userInfo.isFz ? '分站用户' : '普通用户' }}</div>
                    </div>
                </div>
                <nav class="up-menu">
                    <div class="up-menu-group">工作台</div>
                    <div class="up-menu-item" :class="{active: activeIndex === '1'}" @click="navigateTo('1')" data-index="1">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('home') ?><span class="up-menu-text">后台首页</span></a>
                    </div>
                    <div class="up-menu-item" :class="{active: activeIndex === '2'}" @click="navigateTo('2')" data-index="2">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('cart') ?><span class="up-menu-text">前台下单</span></a>
                    </div>
                    <div class="up-menu-item" :class="{active: activeIndex === '3'}" @click="navigateTo('3')" data-index="3">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('log') ?><span class="up-menu-text">操作日志</span></a>
                    </div>
                    <div class="up-menu-item" :class="{active: activeIndex === '14'}" @click="navigateTo('14')" data-index="14">
                        <a href="javascript:void(0)" class="up-menu-link">
                            <?= up_icon('bell') ?>
                            <span class="up-menu-text">系统通知</span>
                            <span class="up-badge" v-if="unreadNoticeCount > 0">{{ unreadNoticeCount > 99 ? '99+' : unreadNoticeCount }}</span>
                        </a>
                    </div>

                    <div class="up-menu-group">推广与资金</div>
                    <div class="up-menu-item" :class="{active: activeIndex === '4'}" @click="navigateTo('4')" data-index="4">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('users') ?><span class="up-menu-text">下级用户</span></a>
                    </div>
                    <div class="up-menu-item" :class="{active: activeIndex === '5'}" @click="navigateTo('5')" data-index="5">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('share') ?><span class="up-menu-text">邀请下单</span></a>
                    </div>
                    <div class="up-menu-item" :class="{active: activeIndex === '6'}" @click="navigateTo('6')" data-index="6">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('trophy') ?><span class="up-menu-text">消费排行</span></a>
                    </div>
                    <div class="up-menu-item" :class="{active: activeIndex === '11'}" @click="navigateTo('11')" data-index="11">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('transfer') ?><span class="up-menu-text">余额转账</span></a>
                    </div>
                    <div class="up-menu-item" :class="{active: activeIndex === '12'}" @click="navigateTo('12')" data-index="12">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('star') ?><span class="up-menu-text">我的收藏</span></a>
                    </div>

                    <template v-if="userInfo.isFz">
                        <div class="up-menu-group">分站</div>
                        <div class="up-menu-item" :class="{active: activeIndex === '15'}" @click="navigateTo('15')" data-index="15">
                            <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('folder') ?><span class="up-menu-text">分类管理</span><span class="up-badge is-tag">分站</span></a>
                        </div>
                        <div class="up-menu-item" :class="{active: activeIndex === '13'}" @click="navigateTo('13')" data-index="13">
                            <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('package') ?><span class="up-menu-text">商品管理</span><span class="up-badge is-tag">分站</span></a>
                        </div>
                        <div class="up-menu-item" :class="{active: activeIndex === '7'}" @click="navigateTo('7')" data-index="7">
                            <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('orders') ?><span class="up-menu-text">分站订单</span><span class="up-badge is-tag">分站</span></a>
                        </div>
                        <div class="up-menu-item" :class="{active: activeIndex === '8'}" @click="navigateTo('8')" data-index="8">
                            <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('layout') ?><span class="up-menu-text">模板设置</span><span class="up-badge is-tag">分站</span></a>
                        </div>
                        <div class="up-menu-item" :class="{active: activeIndex === '9'}" @click="navigateTo('9')" data-index="9">
                            <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('pay') ?><span class="up-menu-text">支付接口</span><span class="up-badge is-tag">分站</span></a>
                        </div>
                        <div class="up-menu-item" :class="{active: activeIndex === '10'}" @click="navigateTo('10')" data-index="10">
                            <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('globe') ?><span class="up-menu-text">域名配置</span><span class="up-badge is-tag">分站</span></a>
                        </div>
                    </template>

                    <div class="up-menu-divider"></div>
                    <div class="up-menu-item" @click="logout">
                        <a href="javascript:void(0)" class="up-menu-link"><?= up_icon('logout') ?><span class="up-menu-text">退出登录</span></a>
                    </div>
                </nav>
            </aside>

            <nav class="up-tabbar" aria-label="底部导航">
                <button type="button" class="up-tabbar-item" :class="{active: activeIndex === '1'}" @click="navigateTo('1')">
                    <?= up_icon('home') ?><span>首页</span>
                </button>
                <button type="button" class="up-tabbar-item" :class="{active: activeIndex === '2'}" @click="navigateTo('2')">
                    <?= up_icon('cart') ?><span>下单</span>
                </button>
                <button type="button" class="up-tabbar-item" :class="{active: activeIndex === '3'}" @click="navigateTo('3')">
                    <?= up_icon('log') ?><span>日志</span>
                </button>
                <button type="button" class="up-tabbar-item" :class="{active: activeIndex === '14'}" @click="navigateTo('14')">
                    <?= up_icon('bell') ?><span>通知</span>
                    <span class="up-tabbar-dot" v-if="unreadNoticeCount > 0">{{ unreadNoticeCount > 99 ? '99+' : unreadNoticeCount }}</span>
                </button>
                <button type="button" class="up-tabbar-item" :class="{active: moreTabActive}" @click="toggleSidebar">
                    <?= up_icon('more') ?><span>更多</span>
                </button>
            </nav>
        </div>
    </body>

    <script>
        new Vue({
            el: '#app2',
            data() {
                return {
                    activeIndex: "<?= empty($index) ? "1" : $index ?>",
                    sidebarActive: false,
                    isDesktop: false,
                    userInfo: {
                        name: "<?= !empty($UserData['username']) ? htmlspecialchars($UserData['username'], ENT_QUOTES, 'UTF-8') : '用户' ?>",
                        isFz: <?= $showSubMenu ? 'true' : 'false' ?>,
                        avatar: <?= json_encode(user_avatar_url($UserData), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
                    },
                    pageLoading: false,
                    unreadNoticeCount: 0
                }
            },
            computed: {
                moreTabActive() {
                    return ['1', '2', '3', '14'].indexOf(this.activeIndex) === -1;
                }
            },
            mounted() {
                document.documentElement.classList.add('up-page');
                this.checkScreenSize();
                window.addEventListener('resize', this.checkScreenSize);
                this.initPageLoading();
                this.setupGlobalLoading();
                this.loadUnreadNoticeCount();
                // 每30秒刷新一次未读通知数量
                setInterval(() => {
                    this.loadUnreadNoticeCount();
                }, 30000);
            },
            methods: {
                // 初始化页面加载进度条
                initPageLoading() {
                    const progressBar = document.getElementById('pageLoadingBar');

                    // 页面加载完成后隐藏进度条
                    if (document.readyState === 'complete') {
                        this.hideProgressBar();
                    } else {
                        this.showProgressBar();
                        window.addEventListener('load', () => {
                            this.hideProgressBar();
                        });
                    }
                },

                // 显示进度条
                showProgressBar() {
                    const progressBar = document.getElementById('pageLoadingBar');
                    if (progressBar) {
                        progressBar.classList.remove('hidden', 'completed');
                        progressBar.classList.add('loading');
                        this.pageLoading = true;
                    }
                },

                // 隐藏进度条
                hideProgressBar() {
                    const progressBar = document.getElementById('pageLoadingBar');
                    if (progressBar) {
                        progressBar.classList.remove('loading');
                        progressBar.classList.add('completed');

                        // 完成动画后隐藏
                        setTimeout(() => {
                            progressBar.classList.add('hidden');
                            this.pageLoading = false;
                        }, 500);
                    }
                },

                // 手动控制进度条（用于AJAX请求等）
                startLoading() {
                    this.showProgressBar();
                },

                finishLoading() {
                    this.hideProgressBar();
                },

                // 设置全局加载拦截器
                setupGlobalLoading() {
                    const vm = this;

                    // 拦截window.req函数（如果存在）
                    if (window.req && typeof window.req === 'function') {
                        const originalReq = window.req;
                        window.req = function(...args) {
                            vm.startLoading();
                            const result = originalReq.apply(this, args);

                            if (result && typeof result.then === 'function') {
                                result.finally(() => {
                                    vm.finishLoading();
                                });
                            } else {
                                // 如果不是Promise，延迟一点隐藏
                                setTimeout(() => {
                                    vm.finishLoading();
                                }, 300);
                            }

                            return result;
                        };
                    }

                    // 拦截jQuery AJAX（如果存在）
                    if (window.$ && $.ajaxSetup) {
                        $(document).ajaxStart(function() {
                            vm.startLoading();
                        }).ajaxStop(function() {
                            vm.finishLoading();
                        });
                    }

                    // 为window对象添加全局进度条控制方法
                    window.showPageLoading = () => vm.startLoading();
                    window.hidePageLoading = () => vm.finishLoading();
                },

                toggleSidebar() {
                    if (this.isDesktop) {
                        return;
                    }
                    this.sidebarActive = !this.sidebarActive;
                },

                checkScreenSize() {
                    this.isDesktop = window.innerWidth >= 992;
                    document.body.classList.add('up-app');
                    if (this.isDesktop) {
                        this.sidebarActive = true;
                    } else {
                        this.sidebarActive = false;
                    }
                },

                navigateTo(index) {
                    this.activeIndex = index;

                    // 获取目标URL
                    let targetUrl = '';
                    switch (index) {
                        case "1":
                            targetUrl = 'index.php';
                            break;
                        case "2":
                            targetUrl = '/index.php';
                            break;
                        case "3":
                            targetUrl = '/user?mod=user_log';
                            break;
                        case "4":
                            targetUrl = '/user?mod=junior';
                            break;
                        case "5":
                            targetUrl = '/user?mod=invite_order';
                            break;
                        case "6":
                            targetUrl = '/user?mod=ranking';
                            break;
                        case "7":
                            targetUrl = '/user?mod=order';
                            break;
                        case "8":
                            targetUrl = '/user?mod=template';
                            break;
                        case "9":
                            targetUrl = '/user?mod=payment';
                            break;
                        case "10":
                            targetUrl = '/user?mod=domain';
                            break;
                        case "11":
                            targetUrl = '/user?mod=transfer';
                            break;
                        case "12":
                            targetUrl = '/user?mod=collect';
                            break;
                        case "13":
                            targetUrl = '/user?mod=price_adjust';
                            break;
                        case "14":
                            targetUrl = '/user?mod=notice';
                            break;
                        case "15":
                            targetUrl = '/user?mod=category_manage';
                            break;
                    }

                    // 显示页面加载进度条
                    this.showProgressBar();

                    // 在小屏幕下先关闭菜单，等动画完成后再跳转
                    if (!this.isDesktop && this.sidebarActive) {
                        this.sidebarActive = false;
                        setTimeout(() => {
                            window.location.href = targetUrl;
                        }, 200);
                    } else {
                        // 桌面端或菜单已关闭时直接跳转
                        window.location.href = targetUrl;
                    }
                },

                logout() {
                    if (confirm('确定要退出登录吗？')) {
                        // 显示加载进度条
                        this.showProgressBar();

                        // 在小屏幕下先关闭菜单
                        if (!this.isDesktop && this.sidebarActive) {
                            this.sidebarActive = false;
                            // 等待菜单关闭动画完成后再执行退出
                            setTimeout(() => {
                                this.performLogout();
                            }, 250);
                        } else {
                            this.performLogout();
                        }
                    }
                },

                performLogout() {
                                    window.req("api.php?act=tuichu", {}, this).then(res => {
                                        if (res.code == 1) {
                                            location.reload(true);
                        } else {
                            this.hideProgressBar();
                            alert(res.msg || '退出失败');
                        }
                    }).catch(err => {
                        this.hideProgressBar();
                        alert('退出失败，请重试');
                    });
                },

                loadUnreadNoticeCount() {
                    window.req("api.php?act=getNoticeUnreadCount", {}, this).then(res => {
                        if (res.code == 1) {
                            this.unreadNoticeCount = res.count || 0;
                        }
                    }).catch(err => {
                        // 静默失败，不影响主流程
                    });
                }
            }
        });
        (function () {
            var timer = null;
            function pagePad() {
                var v = getComputedStyle(document.documentElement).getPropertyValue('--up-page-pad');
                return parseFloat(v) || 8;
            }
            function bottomChrome() {
                var n = pagePad();
                var bar = document.querySelector('.up-tabbar');
                if (bar && getComputedStyle(bar).display !== 'none') {
                    n += bar.offsetHeight;
                }
                return n;
            }
            function fillTables() {
                var app = document.getElementById('app');
                if (!app) return;
                var tables = app.querySelectorAll('.el-table');
                if (!tables.length) {
                    document.documentElement.classList.remove('up-fill');
                    return;
                }
                document.documentElement.classList.add('up-fill');
                var bottom = bottomChrome();
                for (var i = 0; i < tables.length; i++) {
                    var el = tables[i];
                    var card = el.closest('.card-body, .card');
                    if (!card) continue;
                    var pagerWrap = null;
                    var pager = card.querySelector('.el-pagination');
                    if (pager) pagerWrap = pager.parentElement;
                    var pagerH = pagerWrap ? pagerWrap.offsetHeight : 0;
                    var top = el.getBoundingClientRect().top;
                    var h = Math.floor(window.innerHeight - top - pagerH - bottom);
                    if (h < 220) h = 220;
                    el.style.height = h + 'px';
                    var body = el.querySelector('.el-table__body-wrapper');
                    var header = el.querySelector('.el-table__header-wrapper');
                    var hh = header ? header.offsetHeight : 0;
                    if (body) body.style.height = Math.max(h - hh, 120) + 'px';
                    var vm = el.__vue__;
                    if (vm) {
                        if (vm.layout && typeof vm.layout.setHeight === 'function') {
                            vm.layout.setHeight(h);
                        }
                        if (typeof vm.doLayout === 'function') vm.doLayout();
                    }
                }
            }
            function schedule() {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    requestAnimationFrame(fillTables);
                }, 30);
            }
            function bind() {
                schedule();
                if (!window._upFillResize) {
                    window._upFillResize = true;
                    window.addEventListener('resize', schedule);
                }
            }
            document.addEventListener('DOMContentLoaded', bind);
            window.addEventListener('load', function () {
                bind();
                setTimeout(fillTables, 60);
                setTimeout(fillTables, 240);
            });
        })();
    </script>

<?php
} else {
    // 未登录页面的简单进度条
?>
    <style>
        /* 页面加载进度条 */
        .page-loading-bar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            z-index: 9999;
            background: transparent;
            pointer-events: none;
        }

        .page-loading-bar .progress-line {
            height: 100%;
            background: linear-gradient(90deg, #1890ff, #52c41a, #faad14);
            background-size: 200% 100%;
            border-radius: 0 2px 2px 0;
            box-shadow: 0 0 8px rgba(24, 144, 255, 0.4);
            animation: progressShimmer 1.5s ease-in-out infinite;
            transform-origin: left;
            transition: transform 0.3s cubic-bezier(0.23, 1, 0.32, 1);
        }

        .page-loading-bar.loading .progress-line {
            transform: scaleX(0);
            animation: progressLoading 2s ease-out forwards, progressShimmer 1.5s ease-in-out infinite;
        }

        .page-loading-bar.completed .progress-line {
            transform: scaleX(1);
            animation: progressComplete 0.5s ease-out forwards;
        }

        .page-loading-bar.hidden {
            opacity: 0;
            transition: opacity 0.3s ease-out;
        }

        @keyframes progressLoading {
            0% {
                transform: scaleX(0);
            }

            50% {
                transform: scaleX(0.7);
            }

            80% {
                transform: scaleX(0.9);
            }

            100% {
                transform: scaleX(0.95);
            }
        }

        @keyframes progressComplete {
            0% {
                transform: scaleX(0.95);
            }

            100% {
                transform: scaleX(1);
            }
        }

        @keyframes progressShimmer {
            0% {
                background-position: -200% 0;
            }

            100% {
                background-position: 200% 0;
            }
        }

        /* 进度条适配深色模式 */
        @media (prefers-color-scheme: dark) {
            .page-loading-bar .progress-line {
                background: linear-gradient(90deg, #177ddc, #49aa19, #d89614);
                box-shadow: 0 0 8px rgba(23, 125, 220, 0.4);
            }
        }
    </style>

    <script>
        // 简单的页面进度条控制
        document.addEventListener('DOMContentLoaded', function() {
            // 创建进度条元素
            const progressBar = document.createElement('div');
            progressBar.className = 'page-loading-bar loading';
            progressBar.id = 'pageLoadingBar';
            progressBar.innerHTML = '<div class="progress-line"></div>';
            document.body.insertBefore(progressBar, document.body.firstChild);

            // 页面加载完成后隐藏进度条
            function hideProgressBar() {
                progressBar.classList.remove('loading');
                progressBar.classList.add('completed');

                setTimeout(() => {
                    progressBar.classList.add('hidden');
                }, 500);
            }

            if (document.readyState === 'complete') {
                hideProgressBar();
            } else {
                window.addEventListener('load', hideProgressBar);
            }

            // 全局方法
            window.showPageLoading = function() {
                progressBar.classList.remove('hidden', 'completed');
                progressBar.classList.add('loading');
            };

            window.hidePageLoading = function() {
                progressBar.classList.remove('loading');
                progressBar.classList.add('completed');

                setTimeout(() => {
                    progressBar.classList.add('hidden');
                }, 500);
            };
        });
    </script>
<?php
}
?>