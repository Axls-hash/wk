<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 5;

$title = ((isset($conf['invite_commission_switch']) ? $conf['invite_commission_switch'] : 0)) ? "邀请下单 - " : "邀请注册 - ";

include 'header.php';
global $conf, $UserData;

if ($conf['is_reg'] != 1 && $conf['invite_commission_switch'] != 1) {
    show_msg("温馨提示", "未开启邀请码注册功能");
}


?>

<body>
    <div id="app">
        <div class="container">
            <!-- 邀请下单信息卡片 -->
            <div class="glass-card invite-card">
                <div class="card-header">
                    <Icon type="ios-link" size="24" color="#4e7cff"></Icon>
                    <div class="header-text">
                        <h2>我的邀请链接</h2>
                        <p v-if="inviteCommissionEnabled && inviteRegisterEnabled">分享链接发展下级用户或直接下单，双倍赚取推广收益</p>
                        <p v-else-if="inviteCommissionEnabled && !inviteRegisterEnabled">分享链接邀请用户直接下单，赚取推广收益</p>
                        <p v-else>分享链接发展下级用户，获得推广收益</p>
                    </div>
                </div>

                <div class="invite-code-section">
                    <div class="code-display" v-if="inviteCode">
                        <div class="code-label">邀请码</div>
                        <div class="code-value">{{ inviteCode }}</div>
                        <div class="code-actions">
                            <i-button type="primary" size="large" @click="copyInviteCode">
                                <Icon type="ios-copy" size="18"></Icon> 复制邀请码
                            </i-button>
                            <i-button type="warning" size="default" @click="regenerateInviteCode">
                                <Icon type="ios-refresh"></Icon> 重新生成
                            </i-button>
                        </div>
                    </div>

                    <div class="code-empty" v-else>
                        <Icon type="ios-qr-scanner" size="60" color="#d3d3d3"></Icon>
                        <p>还没有邀请码</p>
                        <i-button type="primary" size="large" @click="generateInviteCode">
                            <Icon type="ios-add-circle"></Icon> 生成邀请码
                        </i-button>
                    </div>

                    <div class="link-display" v-if="inviteCode">
                        <div class="link-label">
                            <Icon type="ios-globe" size="16"></Icon> 邀请链接
                        </div>
                        <div class="link-value">{{ inviteLink }}</div>
                        <div class="link-actions">
                            <i-button type="success" long @click="copyInviteLink">
                                <Icon type="ios-copy"></Icon> 复制链接
                            </i-button>
                        </div>
                    </div>
                </div>

                <!-- 开启邀请返佣 + 开启邀请注册：双模式 -->
                <div class="tips-section" v-if="inviteCode && inviteCommissionEnabled && inviteRegisterEnabled">
                    <div class="earning-method">
                        <div class="method-card">
                            <div class="method-icon">👥</div>
                            <div class="method-title">发展下级用户</div>
                            <div class="method-desc">用户通过链接注册成为您的下级，TA每次下单您都能获得提成</div>
                        </div>
                        <div class="method-divider">或</div>
                        <div class="method-card">
                            <div class="method-icon">🛒</div>
                            <div class="method-title">直接下单提成</div>
                            <div class="method-desc">用户通过链接直接下单，您立即获得该订单的推广提成</div>
                        </div>
                    </div>
                    <div class="tips-flow">
                        <div class="tip-item">
                            <div class="tip-icon">1</div>
                            <div class="tip-text">分享链接</div>
                        </div>
                        <div class="tip-divider">→</div>
                        <div class="tip-item">
                            <div class="tip-icon">2</div>
                            <div class="tip-text">注册或下单</div>
                        </div>
                        <div class="tip-divider">→</div>
                        <div class="tip-item">
                            <div class="tip-icon">3</div>
                            <div class="tip-text">赚取收益</div>
                        </div>
                    </div>
                </div>

                <!-- 开启邀请返佣 + 未开启邀请注册：仅直接下单提成 -->
                <div class="tips-section simple-tips" v-if="inviteCode && inviteCommissionEnabled && !inviteRegisterEnabled">
                    <div class="simple-tip-card">
                        <div class="simple-tip-icon">🛒</div>
                        <div class="simple-tip-content">
                            <div class="simple-tip-title">直接下单提成</div>
                            <div class="simple-tip-desc">分享链接邀请用户直接下单，您立即获得该订单的推广提成</div>
                        </div>
                    </div>
                </div>

                <!-- 未开启邀请返佣 + 开启邀请注册：仅邀请注册 -->
                <div class="tips-section simple-tips" v-if="inviteCode && !inviteCommissionEnabled && inviteRegisterEnabled">
                    <div class="simple-tip-card">
                        <div class="simple-tip-icon">👥</div>
                        <div class="simple-tip-content">
                            <div class="simple-tip-title">邀请注册</div>
                            <div class="simple-tip-desc">分享链接邀请用户注册，发展下级用户获得推广收益</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 邀请提成记录列表 -->
            <div class="glass-card records-card" v-if="inviteCommissionEnabled">
                <div class="card-header">
                    <Icon type="ios-stats" size="24" color="#4e7cff"></Icon>
                    <div class="header-text">
                        <h2>提成记录</h2>
                        <p>查看您的推广收益明细</p>
                    </div>
                    <i-button class="refresh-btn" type="primary" ghost size="small" @click="refreshList()">
                        <Icon type="ios-refresh"></Icon> 刷新
                    </i-button>
                </div>

                <div class="table-wrapper" v-loading="loading">
                    <div class="record-item" v-for="item in orderList" :key="item.id">
                        <div class="record-left">
                            <div class="record-header">
                                <div class="record-id">#{{ item.id }}</div>
                                <div class="record-type">{{ item.ext1 || '提成收益' }}</div>
                            </div>
                            <div class="record-detail" v-html="formatContent(item.content)"></div>
                            <div class="record-time">
                                <Icon type="ios-time-outline" size="14"></Icon> {{ item.addtime }}
                            </div>
                        </div>
                        <div class="record-right">
                            <div class="record-amount" :class="parseFloat(item.value) > 0 ? 'positive' : 'negative'">
                                {{ item.value }}
                            </div>
                            <div class="record-label">元</div>
                        </div>
                    </div>

                    <div class="empty-state" v-if="orderList.length === 0 && !loading">
                        <Icon type="ios-folder-open" size="80" color="#d3d3d3"></Icon>
                        <p>暂无提成记录</p>
                    </div>
                </div>

                <div class="pagination-wrapper" v-if="inviteCommissionEnabled && total > 0">
                    <el-pagination
                        small
                        background
                        @size-change="handleSizeChange"
                        @current-change="handleCurrentChange"
                        :page-sizes="[10, 20, 50]"
                        :current-page="page"
                        :page-size="size"
                        layout="total, prev, pager, next"
                        :total="total">
                    </el-pagination>
                </div>
            </div>
            <!-- 提成关闭 + 开启邀请注册：邀请注册说明 -->
            <div class="glass-card records-card" v-else-if="!inviteCommissionEnabled && inviteRegisterEnabled">
                <div class="card-header">
                    <Icon type="ios-people" size="24" color="#4e7cff"></Icon>
                    <div class="header-text">
                        <h2>邀请注册</h2>
                        <p>当前仅开启邀请注册功能，通过发展下级用户获得推广收益</p>
                    </div>
                </div>
                <div class="empty-state">
                    <Icon type="ios-people-outline" size="80" color="#d3d3d3"></Icon>
                    <p>邀请用户注册成为您的下级，获得长期推广收益</p>
                </div>
            </div>
        </div>
    </div>
</body>

<script>
    new Vue({
        el: '#app',
        data() {
            return {
                inviteCode: "",
                inviteLink: "",
                orderList: [],
                loading: false,
                page: 1,
                size: 10,
                total: 0,
                inviteCommissionEnabled: <?= (isset($conf['invite_commission_switch']) ? $conf['invite_commission_switch'] : 0) ?>,
                inviteRegisterEnabled: <?= (isset($conf['is_reg']) ? $conf['is_reg'] : 0) ?>
            }
        },
        mounted() {
            this.getInviteCode();
            if (this.inviteCommissionEnabled) {
                this.getOrderList();
            }
        },
        methods: {
            // 获取邀请下单码
            getInviteCode() {
                window.req("api.php?act=getInviteOrderCode", {}, this).then(res => {
                    if (res.code == 1 && res.data && res.data.invite_order_code) {
                        this.inviteCode = res.data.invite_order_code;
                        this.inviteLink = window.location.origin + "/?invite=" + this.inviteCode;
                    }
                });
            },

            // 生成邀请下单码
            generateInviteCode() {
                const loading = this.$Message.loading({
                    content: '正在生成邀请码...',
                    duration: 0
                });

                window.req("api.php?act=inviteFun", {}, this).then(res => {
                    loading();
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getInviteCode();
                    } else {
                        this.$Message.error(res.msg);
                    }
                });
            },

            // 重新生成邀请下单码
            regenerateInviteCode() {
                this.$Modal.confirm({
                    title: '确认重新生成',
                    content: '重新生成后，旧的邀请链接将失效，确定要继续吗？',
                    onOk: () => {
                        this.generateInviteCode();
                    }
                });
            },

            // 复制邀请码
            copyInviteCode() {
                if (!this.inviteCode) {
                    this.$Message.warning('请先生成邀请码');
                    return;
                }
                window.copyToClipboard(this.inviteCode);
                this.$Message.success('邀请码已复制到剪贴板');
            },

            // 复制邀请链接
            copyInviteLink() {
                if (!this.inviteLink) {
                    this.$Message.warning('请先生成邀请码');
                    return;
                }
                window.copyToClipboard(this.inviteLink);
                this.$Message.success('邀请链接已复制到剪贴板');
            },

            // 分享邀请链接
            shareInviteLink() {
                if (!this.inviteLink) {
                    this.$Message.warning('请先生成邀请码');
                    return;
                }

                this.$Modal.info({
                    title: '分享邀请链接',
                    render: (h) => {
                        return h('div', [
                            h('p', {
                                style: {
                                    marginBottom: '10px',
                                    color: '#666'
                                }
                            }, '请将以下链接分享给需要下单的用户：'),
                            h('Input', {
                                props: {
                                    value: this.inviteLink,
                                    readonly: true
                                },
                                style: {
                                    marginBottom: '10px'
                                }
                            }),
                            h('Button', {
                                props: {
                                    type: 'primary',
                                    long: true
                                },
                                on: {
                                    click: () => {
                                        this.copyInviteLink();
                                    }
                                }
                            }, '复制链接')
                        ]);
                    }
                });
            },

            // 获取邀请下单订单列表
            getOrderList() {
                if (!this.inviteCommissionEnabled) {
                    return;
                }
                this.loading = true;
                window.req("api.php?act=getInviteOrderList", {
                    page: this.page,
                    size: this.size
                }, this).then(res => {
                    this.loading = false;
                    if (res.code == 1) {
                        this.orderList = res.data || [];
                        this.total = res.count || 0;
                    } else {
                        this.$Message.error(res.msg);
                    }
                }).catch(() => {
                    this.loading = false;
                });
            },

            // 刷新列表
            refreshList() {
                this.page = 1;
                this.getOrderList();
            },

            // 页码改变
            handleCurrentChange(page) {
                if (!this.inviteCommissionEnabled) return;
                this.page = page;
                this.getOrderList();
            },

            // 每页数量改变
            handleSizeChange(size) {
                if (!this.inviteCommissionEnabled) return;
                this.size = size;
                this.page = 1;
                this.getOrderList();
            },

            // 格式化收益详情内容
            formatContent(content) {
                if (!content) return '';

                // 替换【】为更简洁的显示
                let formatted = content
                    .replace(/【/g, '<span class="highlight-text">')
                    .replace(/】/g, '</span>');

                return formatted;
            }
        }
    });
</script>

<style>
    body {
        margin: 0;
        padding: 0;
        min-height: 100vh;
        background: linear-gradient(135deg, #f0f5ff 0%, #e8f0ff 100%);
        background-attachment: fixed;
        font-family: 'OPPO Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', sans-serif;
    }

    #app {
        padding: 30px 10px;
        min-height: 100vh;
    }

    .container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 0 15px;
    }

    /* 标准卡片 */
    .glass-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 20px;
        box-shadow: 0 2px 12px rgba(100, 120, 255, 0.08);
        transition: all 0.3s ease;
    }

    .glass-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(78, 124, 255, 0.35);
    }

    /* 卡片头部 */
    .card-header {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 16px;
        border-bottom: 1px solid #e8f0ff;
        position: relative;
    }

    .card-header .ivu-icon {
        margin-right: 12px;
        flex-shrink: 0;
    }

    .header-text {
        flex: 1;
    }

    .header-text h2 {
        margin: 0;
        font-size: 20px;
        color: #2c3e50;
        font-weight: 500;
    }

    .header-text p {
        margin: 4px 0 0 0;
        font-size: 13px;
        color: #8492a6;
        line-height: 1.8;
    }

    .refresh-btn {
        margin-left: auto;
    }

    .refresh-btn.ivu-btn-primary.ivu-btn-ghost:hover {
        background: linear-gradient(135deg, #4e7cff 0%, #6b94ff 100%);
        border-color: transparent;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(78, 124, 255, 0.3);
    }

    /* 邀请码显示区域 */
    .invite-code-section {
        margin: 16px 0;
    }

    .code-display {
        background: linear-gradient(135deg, #4e7cff 0%, #6b94ff 100%);
        border-radius: 12px;
        padding: 30px 24px;
        text-align: center;
        color: white;
        box-shadow: 0 4px 15px rgba(78, 124, 255, 0.35);
    }

    .code-label {
        font-size: 13px;
        opacity: 0.95;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 2px;
        font-weight: 500;
    }

    .code-value {
        font-size: 32px;
        font-weight: 700;
        margin: 16px 0;
        letter-spacing: 4px;
        word-break: break-all;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .code-actions {
        margin-top: 20px;
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .code-actions .ivu-btn {
        border-radius: 10px;
        padding: 10px 28px;
        font-size: 15px;
        font-weight: 600;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 2px solid white;
        background: white;
        color: #4e7cff;
    }

    .code-actions .ivu-btn:hover {
        transform: translateY(-3px) scale(1.05);
        box-shadow: 0 6px 20px rgba(255, 255, 255, 0.5);
        background: rgba(255, 255, 255, 0.95);
    }

    .code-actions .ivu-btn-primary {
        background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
        border-color: #ffd700;
        color: #2c3e50;
    }

    .code-actions .ivu-btn-primary:hover {
        background: linear-gradient(135deg, #ffed4e 0%, #fff59d 100%);
        border-color: #ffed4e;
        color: #1a252f;
        box-shadow: 0 6px 20px rgba(255, 215, 0, 0.6);
    }

    .code-actions .ivu-btn-warning {
        background: rgba(255, 255, 255, 0.25);
        border-color: rgba(255, 255, 255, 0.8);
        color: white;
    }

    .code-actions .ivu-btn-warning:hover {
        background: rgba(255, 255, 255, 0.35);
        border-color: white;
    }

    .code-empty {
        text-align: center;
        padding: 60px 20px;
        background: linear-gradient(135deg, #f0f5ff 0%, #e8f0ff 100%);
        border-radius: 12px;
    }

    .code-empty p {
        color: #5a6c7d;
        font-size: 15px;
        margin: 16px 0 24px 0;
        font-weight: 500;
    }

    .code-empty .ivu-btn {
        background: linear-gradient(135deg, #4e7cff 0%, #6b94ff 100%);
        border: none;
        border-radius: 10px;
        padding: 12px 32px;
        font-size: 16px;
        font-weight: 500;
        color: white;
        box-shadow: 0 4px 12px rgba(78, 124, 255, 0.3);
        transition: all 0.3s ease;
    }

    .code-empty .ivu-btn:hover {
        background: linear-gradient(135deg, #3d6bef 0%, #5a83ef 100%);
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(78, 124, 255, 0.4);
    }

    /* 链接显示区域 */
    .link-display {
        margin-top: 16px;
        background: linear-gradient(135deg, #f0f5ff 0%, #e8f0ff 100%);
        border-radius: 12px;
        padding: 20px;
        border: 1px solid #d1dbff;
    }

    .link-label {
        color: #4e7cff;
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .link-value {
        background: white;
        border: 1px solid #d1dbff;
        border-radius: 8px;
        padding: 12px 16px;
        color: #5a6c7d;
        font-size: 13px;
        word-break: break-all;
        margin-bottom: 12px;
        font-family: 'Courier New', 'Consolas', monospace;
        line-height: 1.6;
    }

    .link-actions {
        display: flex;
        gap: 12px;
    }

    .link-actions .ivu-btn {
        border-radius: 10px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .link-actions .ivu-btn-success {
        background: linear-gradient(135deg, #4e7cff 0%, #6b94ff 100%);
        border: none;
        box-shadow: 0 2px 8px rgba(78, 124, 255, 0.25);
    }

    .link-actions .ivu-btn-success:hover {
        background: linear-gradient(135deg, #3d6bef 0%, #5a83ef 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(78, 124, 255, 0.35);
    }

    /* 提示步骤 */
    .tips-section {
        margin-top: 20px;
    }

    /* 简单提示卡片（邀请分润关闭时） */
    .simple-tips {
        margin-top: 20px;
    }

    .simple-tip-card {
        display: flex;
        align-items: center;
        background: linear-gradient(135deg, #f0f5ff 0%, #e8f0ff 100%);
        border-radius: 12px;
        padding: 20px 24px;
        border: 2px solid #d1dbff;
        transition: all 0.3s ease;
    }

    .simple-tip-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(78, 124, 255, 0.15);
        border-color: #4e7cff;
    }

    .simple-tip-icon {
        font-size: 32px;
        margin-right: 16px;
        flex-shrink: 0;
    }

    .simple-tip-content {
        flex: 1;
    }

    .simple-tip-title {
        font-size: 16px;
        font-weight: 700;
        color: #4e7cff;
        margin-bottom: 6px;
    }

    .simple-tip-desc {
        font-size: 13px;
        color: #5a6c7d;
        line-height: 1.8;
        margin: 0;
    }

    /* 赚钱方式卡片 */
    .earning-method {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .method-card {
        flex: 1;
        min-width: 240px;
        background: linear-gradient(135deg, #f0f5ff 0%, #e8f0ff 100%);
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        border: 2px solid #d1dbff;
        transition: all 0.3s ease;
    }

    .method-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(78, 124, 255, 0.2);
        border-color: #4e7cff;
    }

    .method-icon {
        font-size: 36px;
        margin-bottom: 12px;
    }

    .method-title {
        font-size: 16px;
        font-weight: 700;
        color: #4e7cff;
        margin-bottom: 8px;
    }

    .method-desc {
        font-size: 13px;
        color: #5a6c7d;
        line-height: 1.8;
    }

    .method-divider {
        font-size: 18px;
        font-weight: 700;
        color: #4e7cff;
        opacity: 0.5;
    }

    /* 流程步骤 */
    .tips-flow {
        display: flex;
        align-items: center;
        justify-content: space-around;
        padding: 20px;
        background: white;
        border-radius: 12px;
        border: 1px solid #e8f0ff;
        flex-wrap: wrap;
        gap: 12px;
    }

    .tip-item {
        text-align: center;
        flex: 1;
        min-width: 100px;
    }

    .tip-icon {
        width: 44px;
        height: 44px;
        line-height: 44px;
        background: linear-gradient(135deg, #4e7cff 0%, #6b94ff 100%);
        color: white;
        border-radius: 50%;
        margin: 0 auto 12px;
        font-weight: 700;
        font-size: 18px;
        box-shadow: 0 4px 12px rgba(78, 124, 255, 0.25);
    }

    .tip-text {
        font-size: 13px;
        color: #5a6c7d;
        line-height: 1.6;
        font-weight: 500;
    }

    .tip-divider {
        color: #4e7cff;
        font-size: 24px;
        font-weight: 700;
        opacity: 0.4;
    }

    /* 记录列表 */
    .table-wrapper {
        min-height: 200px;
    }

    .record-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        border-bottom: 1px solid #e8f0ff;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 8px;
        margin-bottom: 4px;
    }

    .record-item:hover {
        background: linear-gradient(135deg, #f0f5ff 0%, #e8f0ff 100%);
        transform: translateX(4px);
        box-shadow: 0 2px 8px rgba(78, 124, 255, 0.08);
    }

    .record-item:last-child {
        border-bottom: none;
    }

    .record-left {
        flex: 1;
        padding-right: 16px;
    }

    .record-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 10px;
    }

    .record-id {
        color: #4e7cff;
        font-size: 12px;
        font-weight: 600;
        background: linear-gradient(135deg, #e8f0ff 0%, #f0f5ff 100%);
        padding: 4px 12px;
        border-radius: 12px;
        border: 1px solid #d1dbff;
    }

    .record-type {
        color: #4caf50;
        font-size: 11px;
        font-weight: 600;
        background: linear-gradient(135deg, #e8f5e9 0%, #f1f8e9 100%);
        padding: 4px 10px;
        border-radius: 10px;
        border: 1px solid #c8e6c9;
    }

    .record-detail {
        margin-bottom: 10px;
        color: #5a6c7d;
        font-size: 14px;
        line-height: 1.8;
    }

    .highlight-text {
        color: #4e7cff;
        font-weight: 600;
        padding: 0 2px;
    }

    .record-time {
        color: #8492a6;
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .record-right {
        flex-shrink: 0;
        text-align: right;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        justify-content: center;
    }

    .record-amount {
        font-size: 28px;
        font-weight: 700;
        font-family: 'Courier New', 'Consolas', monospace;
        line-height: 1.2;
    }

    .record-amount.positive {
        color: #4caf50;
        text-shadow: 0 2px 4px rgba(76, 175, 80, 0.2);
    }

    .record-amount.negative {
        color: #f44336;
        text-shadow: 0 2px 4px rgba(244, 67, 54, 0.2);
    }

    .record-label {
        font-size: 12px;
        color: #8492a6;
        margin-top: 2px;
        font-weight: 500;
    }

    /* 空状态 */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: linear-gradient(135deg, #f0f5ff 0%, #e8f0ff 100%);
        border-radius: 12px;
    }

    .empty-state p {
        margin-top: 16px;
        font-size: 15px;
        color: #5a6c7d;
        font-weight: 500;
    }

    /* 分页 */
    .pagination-wrapper {
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #e8f0ff;
        display: flex;
        justify-content: center;
    }

    /* Element UI 分页样式覆盖 */
    .pagination-wrapper .el-pagination.is-background .el-pager li:not(.disabled).active {
        background: linear-gradient(135deg, #4e7cff 0%, #6b94ff 100%);
    }

    .pagination-wrapper .el-pagination.is-background .el-pager li:hover {
        color: #4e7cff;
    }

    /* 响应式设计 */
    @media (max-width: 768px) {
        #app {
            padding: 10px 5px;
        }

        .glass-card {
            padding: 16px 14px;
            border-radius: 12px;
        }

        .header-text h2 {
            font-size: 18px;
        }

        .header-text p {
            font-size: 12px;
        }

        .code-display {
            padding: 24px 16px;
        }

        .code-value {
            font-size: 24px;
            letter-spacing: 3px;
        }

        .code-actions {
            flex-direction: column;
        }

        .code-actions .ivu-btn {
            width: 100%;
        }

        .code-empty {
            padding: 40px 16px;
        }

        .link-value {
            font-size: 11px;
            padding: 10px 12px;
        }

        .earning-method {
            gap: 8px;
        }

        .method-card {
            min-width: 0;
            padding: 16px 12px;
        }

        .simple-tip-card {
            padding: 16px;
            flex-direction: column;
            text-align: center;
        }

        .simple-tip-icon {
            margin-right: 0;
            margin-bottom: 12px;
            font-size: 28px;
        }

        .simple-tip-title {
            font-size: 15px;
        }

        .simple-tip-desc {
            font-size: 12px;
        }

        .method-icon {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .method-title {
            font-size: 14px;
            margin-bottom: 6px;
        }

        .method-desc {
            font-size: 11px;
            line-height: 1.6;
        }

        .method-divider {
            display: none;
        }

        .tips-flow {
            padding: 16px 12px;
        }

        .tip-divider {
            display: none;
        }

        .tip-item {
            min-width: 85px;
        }

        .tip-icon {
            width: 38px;
            height: 38px;
            line-height: 38px;
            font-size: 16px;
        }

        .tip-text {
            font-size: 12px;
        }

        .record-item {
            flex-direction: column;
            align-items: flex-start;
            padding: 14px 16px;
        }

        .record-item:hover {
            transform: translateX(0);
            padding-left: 16px;
        }

        .record-left {
            width: 100%;
            padding-right: 0;
            margin-bottom: 12px;
        }

        .record-right {
            width: 100%;
            text-align: left;
            align-items: flex-start;
        }

        .record-amount {
            font-size: 24px;
        }

        .record-detail {
            font-size: 13px;
        }

        .record-header {
            gap: 8px;
        }

        .record-id,
        .record-type {
            font-size: 11px;
            padding: 3px 10px;
        }

        .refresh-btn {
            position: absolute;
            right: 0;
            top: 0;
        }

        .empty-state {
            padding: 40px 16px;
        }
    }

    @media (max-width: 480px) {
        .card-header {
            flex-wrap: wrap;
        }

        .code-value {
            font-size: 20px;
            letter-spacing: 2px;
        }

        .tip-icon {
            width: 36px;
            height: 36px;
            line-height: 36px;
            font-size: 14px;
        }

        .pagination-wrapper {
            overflow-x: auto;
        }
    }
</style>

</html>