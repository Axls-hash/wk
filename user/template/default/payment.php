<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = '9';
$title = "支付接口管理 - ";

include 'header.php';
global $conf, $UserData;

// 检查分站功能是否开启
if (!isset($conf['is_sub']) || $conf['is_sub'] != '1') {
    show_msg('error', '分站功能未开启！');
    die;
}

// 检查是否是分站长
$isFz = login_data::isFz();
if (!$isFz) {
    show_msg('error', '权限不足！只有分站长才能使用支付接口管理功能。');
    die;
}
?>

<body>
    <div id="app">
                <div class="card-body">
                    <div>
                        <Alert type="warning" show-icon>
                            <p>
                                未配置支付接口将默认使用主站支付信息！
                            </p>
                            <p>
                                账户余额小于订单支付金额时将会使用主站支付信息
                            </p>
                        </Alert>
                        <i-button icon="refresh" size="small" type="primary" @click="getPaymentData">刷新</i-button>
                        <i-button icon="plus-round" size="small" type="success" @click="add">添加支付接口</i-button>
                        <i-button icon="ios-trash" size="small" type="error" @click="plDeleteFun">批量删除</i-button>
                    </div>
                        <el-table @selection-change="handleSelectionChange" height="100%" size="mini" v-loading="loading" :data="PaymentData">
                            <el-table-column type="selection" width="55"></el-table-column>
                            <el-table-column width="80px" label="ID" prop="id"></el-table-column>
                            <el-table-column label="支付方式" prop="payType" min-width="120px">
                                <template slot-scope="e">
                                    <span>{{getPayTypeName(e.row.payType)}}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="模式" width="80px">
                                <template slot-scope="e">
                                    <span>{{modeLabel(e.row)}}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="优先" width="80px">
                                <template slot-scope="e">
                                    <span>{{priorityLabel(e.row)}}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="状态" prop="code" width="80px">
                                <template slot-scope="e">
                                    <el-tag @click="toggleStatus(e.row)" size="mini" :type="e.row.code == 1?'success':'danger'">
                                        {{e.row.code == 1?'启用':'禁用'}}
                                    </el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="商户号" prop="partner" min-width="150px"></el-table-column>
                            <el-table-column label="支付接口地址" prop="apiurl" min-width="200px">
                                <template slot-scope="e">
                                    <span style="word-break: break-all;">{{e.row.apiurl}}</span>
                                </template>
                            </el-table-column>
                            <el-table-column label="QQ钱包" prop="qqpay" width="80px">
                                <template slot-scope="e">
                                    <el-tag size="mini" :type="e.row.qqpay == 1?'success':'info'">
                                        {{e.row.qqpay == 1?'启用':'禁用'}}
                                    </el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="微信支付" prop="wxpay" width="80px">
                                <template slot-scope="e">
                                    <el-tag size="mini" :type="e.row.wxpay == 1?'success':'info'">
                                        {{e.row.wxpay == 1?'启用':'禁用'}}
                                    </el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="支付宝" prop="alipay" width="80px">
                                <template slot-scope="e">
                                    <el-tag size="mini" :type="e.row.alipay == 1?'success':'info'">
                                        {{e.row.alipay == 1?'启用':'禁用'}}
                                    </el-tag>
                                </template>
                            </el-table-column>
                            <el-table-column label="添加时间" prop="addtime" min-width="150px"></el-table-column>
                            <el-table-column label="操作" width="150px">
                                <template slot-scope="e">
                                    <i-button icon="edit" @click="edit(e.row)" type="primary" size="small">编辑</i-button>
                                    <i-button icon="ios-trash" @click="deletePayment(e.row)" type="error" size="small">删除</i-button>
                                </template>
                            </el-table-column>
                        </el-table>
                        <div class="mobile-pagination-wrapper">
                            <el-pagination
                                small
                                background
                                @current-change="handleCurrentChange"
                                @size-change="handleSizeChange"
                                :current-page="page"
                                :page-sizes="[10, 50, 100, 500]"
                                :page-size="size"
                                :layout="paginationLayout"
                                :total="count">
                            </el-pagination>
                        </div>
                </div>

        <el-drawer
            :title="data.id ? '编辑支付接口' : '添加支付接口'"
            :visible.sync="show"
            direction="rtl"
            size="520px"
            :wrapper-closable="false"
            append-to-body
            custom-class="up-pay-drawer"
            @opened="onDrawerOpened">
            <el-form class="pay-form" label-width="100px" label-position="left">
                <Alert v-if="data.payType=='yzf'" type="info" show-icon style="margin-bottom:12px">
                    易支付V1仅异步统一下单；本站展示付款码或链接；入账靠通知+回源查单。
                </Alert>
                <Alert v-else-if="data.payType=='yzf2'" type="info" show-icon style="margin-bottom:12px">
                    易支付V2：RSA。同步跳转收银台，异步统一下单展示付款码/链接。回调不再查单。
                </Alert>
                <el-form-item label="支付方式" required>
                    <div class="cs-track cs-fill" ref="payTypeTrack">
                        <div class="cs-slider" :style="payTypeSlider"></div>
                        <button type="button" class="cs-item" :class="{active: data.payType=='yzf'}" @click="setPayType('yzf')">
                            <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            易支付V1
                        </button>
                        <button type="button" class="cs-item" :class="{active: data.payType=='yzf2'}" @click="setPayType('yzf2')">
                            <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            易支付V2
                        </button>
                    </div>
                    <div v-if="currentRecommendations && currentRecommendations.length > 0" class="pay-rec">
                        <div class="pay-rec-title">推荐平台</div>
                        <div class="pay-rec-list">
                            <button type="button" class="pay-rec-btn" v-for="(rec, index) in currentRecommendations" :key="index" @click="openRecommendationUrl(rec.url)">
                                {{ rec.name }}<span v-if="rec.features">（{{ rec.features }}）</span>
                            </button>
                        </div>
                    </div>
                </el-form-item>
                <el-form-item v-if="data.payType=='yzf'" label="支付模式">
                    <div class="pay-hint">异步（本站扫码或链接），V1 不可同步跳转</div>
                </el-form-item>
                <el-form-item v-else-if="data.payType=='yzf2'" label="支付模式">
                    <div class="cs-track cs-fill" ref="modeTrack">
                        <div class="cs-slider" :style="modeSlider"></div>
                        <button type="button" class="cs-item" :class="{active: data.pay_mode=='async'}" @click="setPayMode('async')">
                            <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 7h.01M17 7h.01M7 17h.01M17 17h.01M12 12h.01"/></svg>
                            异步
                        </button>
                        <button type="button" class="cs-item" :class="{active: data.pay_mode=='sync'}" @click="setPayMode('sync')">
                            <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            同步
                        </button>
                    </div>
                </el-form-item>
                <el-form-item v-if="(data.payType=='yzf' || data.payType=='yzf2') && data.pay_mode=='async'" label="优先参数">
                    <div class="cs-track cs-fill" ref="prioTrack">
                        <div class="cs-slider" :style="prioSlider"></div>
                        <button type="button" class="cs-item" :class="{active: data.ext2!='payurl'}" @click="setPriority('qrcode')">
                            <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                            付款码
                        </button>
                        <button type="button" class="cs-item" :class="{active: data.ext2=='payurl'}" @click="setPriority('payurl')">
                            <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                            付款链接
                        </button>
                    </div>
                </el-form-item>
                <el-form-item label="商户号">
                    <i-input placeholder="请填写商户号" v-model="data.partner"></i-input>
                </el-form-item>
                <el-form-item :label="data.payType == 'yzf2' ? '平台公钥' : '商户密钥'">
                    <i-input type="textarea" :rows="3" :placeholder="data.id ? '留空不修改' : (data.payType == 'yzf2' ? '请填写平台公钥' : '请填写商户密钥')" v-model="data.keys"></i-input>
                </el-form-item>
                <el-form-item v-if="data.payType == 'yzf2'" label="商户私钥">
                    <i-input type="textarea" :rows="3" :placeholder="data.id ? '留空不修改' : '请填写商户私钥'" v-model="data.ext1"></i-input>
                </el-form-item>
                <el-form-item label="支付接口地址">
                    <i-input placeholder="请填写支付接口地址" v-model="data.apiurl"></i-input>
                </el-form-item>
                <el-form-item label="启用状态">
                    <el-switch v-model="data.code" active-value="1" inactive-value="0"></el-switch>
                </el-form-item>
                <el-form-item label="支付宝">
                    <el-switch v-model="data.alipay" active-value="1" inactive-value="0"></el-switch>
                </el-form-item>
                <el-form-item label="微信支付">
                    <el-switch v-model="data.wxpay" active-value="1" inactive-value="0"></el-switch>
                </el-form-item>
                <el-form-item label="QQ钱包">
                    <el-switch v-model="data.qqpay" active-value="1" inactive-value="0"></el-switch>
                </el-form-item>
            </el-form>
            <div class="pay-drawer-footer">
                <i-button @click="show=false">取消</i-button>
                <i-button type="primary" @click="saveFun">保存</i-button>
            </div>
        </el-drawer>


    </div>
</body>

<script>
    let v = new Vue({
        el: "#app",
        data() {
            return {
                loading: false,
                page: 1,
                size: 10,
                PaymentData: [],
                count: 0,
                show: false,
                data: {
                    code: 1,
                    qqpay: 0,
                    wxpay: 0,
                    alipay: 0,
                    uid: 0
                },
                multipleSelection: [],
                paginationLayout: "total, sizes, prev, pager, next, jumper",
                payTypeList: <?= json_encode($PayTypeList, JSON_UNESCAPED_UNICODE) ?>,
                payTypeSlider: { width: '0px', transform: 'translateX(0px)' },
                modeSlider: { width: '0px', transform: 'translateX(0px)' },
                prioSlider: { width: '0px', transform: 'translateX(0px)' },
                currentRecommendations: [],
                paymentRecommendations: {
                    'yzf2': [{
                        name: '易优支付',
                        url: 'https://eupay.paohui2.cn/user/?invite=UwFsSQ',
                        features: '三方进件|资金安全|不怕跑路'
                    }]
                }
            }
        },

        mounted() {
            this.getPaymentData();
            this.updatePaginationLayout();
            window.addEventListener('resize', this.updatePaginationLayout);
        },
        beforeDestroy() {
            window.removeEventListener('resize', this.updatePaginationLayout);
        },
        methods: {
            getPaginationLayout() {
                const width = window.innerWidth || document.documentElement.clientWidth;
                if (width <= 480) {
                    return "prev, pager, next";
                } else if (width <= 768) {
                    return "total, prev, pager, next";
                } else {
                    return "total, sizes, prev, pager, next, jumper";
                }
            },
            updatePaginationLayout() {
                this.paginationLayout = this.getPaginationLayout();
            },

            // 获取支付方式中文名称
            getPayTypeName(payType) {
                return this.payTypeList[payType] || payType;
            },
            modeLabel(row) {
                if (row.payType == 'yzf' || row.payType == 'default') return '异步';
                return row.pay_mode == 'async' ? '异步' : '同步';
            },
            priorityLabel(row) {
                if (row.payType == 'yzf2' && row.pay_mode != 'async') return '-';
                return row.ext2 == 'payurl' ? '链接' : '付款码';
            },

            onDrawerOpened() {
                this.$nextTick(() => {
                    this.updateCapsules();
                    requestAnimationFrame(this.updateCapsules);
                });
            },
            capsuleStyle(refName) {
                const track = this.$refs[refName];
                if (!track) return { width: '0px', transform: 'translateX(0px)' };
                const active = track.querySelector('.cs-item.active');
                if (!active) return { width: '0px', transform: 'translateX(0px)' };
                return {
                    width: active.offsetWidth + 'px',
                    transform: 'translateX(' + active.offsetLeft + 'px)'
                };
            },
            updateCapsules() {
                this.payTypeSlider = this.capsuleStyle('payTypeTrack');
                this.modeSlider = this.capsuleStyle('modeTrack');
                this.prioSlider = this.capsuleStyle('prioTrack');
            },
            setPayType(payType) {
                this.data.payType = payType;
                this.onPayTypeChange(payType);
                this.$nextTick(this.updateCapsules);
            },
            setPayMode(mode) {
                this.data.pay_mode = mode;
                this.$nextTick(this.updateCapsules);
            },
            setPriority(v) {
                this.data.ext2 = v;
                this.$nextTick(this.updateCapsules);
            },
            onPayTypeChange(payType) {
                if (payType == 'yzf2') {
                    this.data.pay_mode = this.data.pay_mode == 'async' ? 'async' : 'sync';
                } else {
                    this.data.pay_mode = 'async';
                    this.data.ext1 = '';
                }
                this.updateRecommendations(payType);
            },

            // 更新推荐内容
            updateRecommendations(payType) {
                if (payType && this.paymentRecommendations[payType]) {
                    this.currentRecommendations = this.paymentRecommendations[payType];
                } else {
                    // 如果没有特定推荐，不显示推荐区域
                    this.currentRecommendations = [];
                }
            },

            // 打开推荐链接
            openRecommendationUrl(url) {
                if (url) {
                    window.open(url, '_blank');
                } else {
                    this.$Message.warning('链接地址无效');
                }
            },

            // 批量删除
            plDeleteFun() {
                if (this.multipleSelection.length == 0) {
                    this.$Message.error("请选择要删除的数据");
                    return;
                }
                this.$Modal.confirm({
                    title: '提示',
                    content: '<p>确定要删除选中的支付接口吗？</p>',
                    onOk: () => {
                        let ids = [];
                        this.multipleSelection.forEach(item => {
                            ids.push(item.id);
                        });
                        this.post("api.php?act=deletePayments", {
                            ids: ids
                        }).then(res => {
                            this.$Modal.remove();
                            if (res.code == 1) {
                                this.$Message.success(res.msg);
                                this.getPaymentData();
                            } else {
                                this.$Message.error(res.msg);
                            }
                        });
                    }
                });
            },

            // 处理选择变化
            handleSelectionChange(e) {
                this.multipleSelection = e;
            },

            // 切换状态
            toggleStatus(row) {
                this.post("api.php?act=togglePaymentStatus", {
                    id: row.id,
                    code: row.code == 1 ? 0 : 1
                }).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getPaymentData();
                    } else {
                        this.$Message.error(res.msg);
                    }
                });
            },

            // 删除支付接口
            deletePayment(row) {
                this.$Modal.confirm({
                    title: '提示',
                    content: `确定要删除支付接口【${row.payType}】吗？`,
                    onOk: () => {
                        this.post("api.php?act=deletePayment", {
                            id: row.id
                        }).then(res => {
                            if (res.code == 1) {
                                this.$Message.success(res.msg);
                                this.$Modal.remove();
                                this.getPaymentData();
                            } else {
                                this.$Message.error(res.msg);
                                this.$Modal.remove();
                            }
                        });
                    }
                });
            },

            // 编辑
            edit(row) {
                this.data = JSON.parse(JSON.stringify(row));
                this.data.keys = '';
                this.data.ext1 = '';
                if (!this.data.payType || this.data.payType == 'default') this.data.payType = 'yzf';
                this.data.pay_mode = this.data.payType == 'yzf2' ? (row.pay_mode == 'async' ? 'async' : 'sync') : 'async';
                this.data.ext2 = row.ext2 == 'payurl' ? 'payurl' : 'qrcode';
                this.data.code = row.code == 1 || row.code == '1' ? '1' : '0';
                this.data.qqpay = row.qqpay == 1 || row.qqpay == '1' ? '1' : '0';
                this.data.wxpay = row.wxpay == 1 || row.wxpay == '1' ? '1' : '0';
                this.data.alipay = row.alipay == 1 || row.alipay == '1' ? '1' : '0';
                this.updateRecommendations(this.data.payType);
                this.show = true;
            },

            // 添加
            add() {
                this.data = {
                    code: '1',
                    qqpay: '0',
                    wxpay: '0',
                    alipay: '0',
                    uid: 0,
                    payType: 'yzf',
                    pay_mode: 'async',
                    ext2: 'qrcode'
                };
                this.updateRecommendations('yzf');
                this.show = true;
            },

            // 保存
            saveFun() {
                this.post("api.php?act=savePayment", this.data).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.show = false;
                        this.getPaymentData();
                    } else {
                        this.$Message.error(res.msg);
                    }
                });
            },

            // 分页相关
            handleSizeChange(e) {
                this.size = e;
                this.getPaymentData();
            },
            handleCurrentChange(e) {
                this.page = e;
                this.getPaymentData();
            },

            // HTTP请求
            post(url, data = {}, method = "POST") {
                return new Promise((resolve, reject) => {
                    $.ajax({
                        url: url,
                        method: method,
                        data: data,
                        success: (response) => {
                            resolve(response);
                        },
                        error: (jqXHR, textStatus, errorThrown) => {
                            this.$Notice.error({
                                title: '请求失败：' + textStatus,
                                desc: errorThrown
                            });
                            reject('请求失败，请稍后再试。');
                        }
                    });
                });
            },

            // 获取支付接口数据
            getPaymentData() {
                this.loading = true;
                this.post("api.php?act=getUserPayments", {
                    page: this.page,
                    size: this.size
                }).then(res => {
                    this.loading = false;
                    if (res.code == 1) {
                        this.PaymentData = res.data;
                        this.count = res.count;
                    } else {
                        this.$Message.error(res.msg);
                    }
                }).catch(() => {
                    this.loading = false;
                });
            }
        }
    });
</script>

<style>
    body {
        background-color: #eeeeee;
    }

    #app {
        padding: 0em;
    }

    /* 移动端分页组件优化 */
    .mobile-pagination-wrapper {
        padding: 10px 0;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .mobile-pagination-wrapper .el-pagination {
        white-space: nowrap;
        text-align: center;
        min-width: fit-content;
    }

    /* 移动端分页按钮优化 */
    @media (max-width: 768px) {
        .mobile-pagination-wrapper .el-pagination {
            font-size: 12px;
        }

        .mobile-pagination-wrapper .el-pagination .el-pager li,
        .mobile-pagination-wrapper .el-pagination .btn-prev,
        .mobile-pagination-wrapper .el-pagination .btn-next {
            min-width: 28px !important;
            height: 28px !important;
            line-height: 28px !important;
            font-size: 12px !important;
            margin: 0 2px !important;
        }

        .mobile-pagination-wrapper .el-pagination .el-pagination__total,
        .mobile-pagination-wrapper .el-pagination .el-pagination__jump {
            font-size: 12px !important;
            margin: 0 5px !important;
        }

        .mobile-pagination-wrapper .el-pagination .el-select .el-input {
            width: 80px !important;
        }

        .mobile-pagination-wrapper .el-pagination .el-select .el-input__inner {
            height: 28px !important;
            line-height: 28px !important;
            font-size: 12px !important;
            padding: 0 8px !important;
        }

        .mobile-pagination-wrapper .el-pagination .el-pagination__jump .el-input__inner {
            width: 40px !important;
            height: 28px !important;
            line-height: 28px !important;
            font-size: 12px !important;
        }
    }

    /* 超小屏幕进一步优化 */
    @media (max-width: 480px) {
        .mobile-pagination-wrapper {
            padding: 8px 0;
        }

        .mobile-pagination-wrapper .el-pagination .el-pager li,
        .mobile-pagination-wrapper .el-pagination .btn-prev,
        .mobile-pagination-wrapper .el-pagination .btn-next {
            min-width: 24px !important;
            height: 24px !important;
            line-height: 24px !important;
            font-size: 11px !important;
            margin: 0 1px !important;
        }

        .mobile-pagination-wrapper .el-pagination .el-pagination__total {
            font-size: 11px !important;
            margin: 0 3px !important;
        }

        .mobile-pagination-wrapper .el-pagination .el-pager li.more {
            display: none;
        }
    }

    .mobile-pagination-wrapper::-webkit-scrollbar {
        height: 4px;
    }

    .mobile-pagination-wrapper::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 2px;
    }

    .mobile-pagination-wrapper::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 2px;
    }

    .mobile-pagination-wrapper::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    .up-pay-drawer {
        background: var(--up-container, #fff);
        box-shadow: none;
        border-left: 1px solid var(--up-border, #f0f0f0);
    }
    .up-pay-drawer .el-drawer__header {
        margin-bottom: 0;
        padding: 16px 20px;
        color: var(--up-fg, rgba(0,0,0,.88));
        border-bottom: 1px solid var(--up-border, #f0f0f0);
    }
    .up-pay-drawer .el-drawer__body {
        display: flex;
        flex-direction: column;
        padding: 16px 20px 0;
        overflow: hidden;
    }
    .up-pay-drawer .pay-form {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        padding-bottom: 12px;
    }
    .pay-drawer-footer {
        flex: 0 0 auto;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        padding: 12px 0 16px;
        border-top: 1px solid var(--up-border, #f0f0f0);
        background: var(--up-container, #fff);
    }
    @media (max-width: 768px) {
        .up-pay-drawer {
            width: 100% !important;
        }
    }
    .pay-form .el-form-item {
        margin-bottom: 16px;
    }
    .pay-form .cs-track {
        width: 100%;
        max-width: 100%;
    }
    .pay-form .cs-track .cs-item {
        flex: 1;
        justify-content: center;
    }
    .pay-hint {
        font-size: 13px;
        color: var(--up-muted, #6b7280);
        line-height: 1.5;
    }
    .pay-rec {
        margin-top: 8px;
        padding: 8px 10px;
        background: var(--up-elevated, #f4f5f7);
        border-radius: 8px;
    }
    .pay-rec-title {
        margin-bottom: 6px;
        font-weight: 500;
        font-size: 13px;
        color: var(--up-fg, #111827);
    }
    .pay-rec-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .pay-rec-btn {
        border: none;
        background: transparent;
        color: var(--up-link, #2563eb);
        cursor: pointer;
        padding: 0;
        font-size: 12px;
        font-family: inherit;
    }

    /* 原生select样式优化 */
    select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 8px center;
        background-repeat: no-repeat;
        background-size: 16px;
        padding-right: 30px !important;
        cursor: pointer;
        outline: none;
        transition: border-color 0.3s;
        box-sizing: border-box;
        vertical-align: middle;
    }

    select:focus {
        border-color: #409eff !important;
        box-shadow: 0 0 0 2px rgba(64, 158, 255, 0.2);
    }

    select:hover {
        border-color: #c0c4cc;
    }

    /* 移动端select优化 */
    @media (max-width: 768px) {
        select {
            height: 40px !important;
            font-size: 16px !important;
            line-height: 38px !important;
            background-size: 20px;
            background-position: right 10px center;
        }
    }
</style>

</html>