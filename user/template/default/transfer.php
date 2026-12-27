<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = '11';
$title = "余额转账 - ";
include 'header.php';
?>

<body>
    <div id="app">
        <div class="layui-row">
            <div style="position: absolute;transform: translate(-50%, -0%);left: 50%"
                class="layui-col-xs11 layui-col-sm10 layui-col-md11">
                <br>
                <div class="card-body">

                    <div>
                        <i-button @click="refreshData" size="small" type="primary">
                            <Icon type="load-a"></Icon>
                        </i-button>
                        <i-button icon="plus-round" @click="show = true" size="small" type="success">
                            申请转账
                        </i-button>
                    </div>

                    <el-table @selection-change="handleSelectionChange" height="100%" size="mini" :data="transferHistory" v-loading="loadingHistory">
                        <el-table-column width="60px" prop="id" label="编号"></el-table-column>
                        <el-table-column min-width="80px" prop="target_user" label="对方用户"></el-table-column>
                        <el-table-column min-width="80px" prop="amount" label="转账金额">
                            <template slot-scope="e">
                                ￥{{window.price(e.row.amount)}}
                            </template>
                        </el-table-column>
                        <el-table-column min-width="60px" prop="fee" label="手续费">
                            <template slot-scope="e">
                                <span v-if="e.row.fee > 0">￥{{window.price(e.row.fee)}}</span>
                                <span v-else style="color: #999;">免费</span>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="60px" prop="type" label="类型">
                            <template slot-scope="e">
                                <Tag :color="e.row.type === '转出' ? 'red' : 'green'">{{e.row.type}}</Tag>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="80px" label="状态">
                            <template slot-scope="e">
                                <Tag type="border" color="green">
                                    <Icon type="checkmark-circled"></Icon>
                                    成功
                                </Tag>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="200px" prop="content" label="详情"></el-table-column>
                        <el-table-column min-width="140px" label="时间" prop="time"></el-table-column>
                    </el-table>
                    <div style="padding: 20px;overflow-x: scroll;">
                        <el-pagination small background @size-change="handleSizeChange"
                            @current-change="handleCurrentChange" :page-sizes="[10, 50, 100, 500]" :current-page="historyPage"
                            :page-size="historySize" layout="total,sizes, prev, pager, next, jumper" :total="historyTotal">
                        </el-pagination>
                    </div>
                </div>
            </div>
        </div>

        <!-- 转账Modal -->
        <Modal v-model="show" title="申请转账" :mask-closable="false" :closable="!transferring">
            <el-form label-width="100px" label-position="left">
                <el-form-item label="当前余额">
                    <i-input disabled value="¥<?= number_format($UserData['money'], 2) ?>"></i-input>
                </el-form-item>
                <el-form-item label="收款用户">
                    <i-input v-model="transferData.target_user" placeholder="请输入对方的用户ID（纯数字）" @on-blur="checkUser" :disabled="transferring">
                        <i-button @click="checkUser" :loading="checkingUser" :disabled="transferring" slot="append">验证</i-button>
                    </i-input>
                    <div v-if="targetUserInfo" style="margin-top: 8px; color: #52c41a;">
                        <Icon type="checkmark-circled"></Icon> 收款用户：{{ targetUserInfo.username }} (ID: {{ targetUserInfo.id }})
                    </div>
                </el-form-item>
                <el-form-item label="转账金额">
                    <i-input v-model="transferData.amount" placeholder="请输入转账金额" @on-change="calculateFee" :disabled="transferring">
                        <span slot="append">元</span>
                    </i-input>
                    <div v-if="transferFee > 0" style="margin-top: 8px; color: #fa8c16;">
                        <Icon type="information-circled"></Icon> 手续费：¥{{ transferFee.toFixed(2) }} ({{ transferFeeRate }}%) | 总扣除金额：¥{{ parseFloat(transferData.amount || 0).toFixed(2) }} | 对方实际到账：¥{{ (parseFloat(transferData.amount || 0) - transferFee).toFixed(2) }}
                    </div>
                    <div v-else-if="transferData.amount" style="margin-top: 8px; color: #52c41a;">
                        <Icon type="checkmark-circled"></Icon> 免手续费转账，对方将收到：¥{{ parseFloat(transferData.amount || 0).toFixed(2) }}
                    </div>
                </el-form-item>
                <el-form-item label="支付密码">
                    <i-input v-model="transferData.password" type="password" placeholder="请输入支付密码" :disabled="transferring"></i-input>
                </el-form-item>
                <Alert type="warning" show-icon>
                    转账前请确认收款用户信息，转账完成后不可撤销！当前余额：¥<?= number_format($UserData['money'], 2) ?>
                </Alert>
                <div v-if="transferring" style="margin-top: 16px; text-align: center; color: #1890ff;">
                    <Spin size="small"></Spin>
                    <span style="margin-left: 8px;">转账处理中，请稍候...</span>
                </div>
            </el-form>
            
            <div slot="footer">
                <i-button @click="cancelTransfer" :disabled="transferring">取消</i-button>
                <i-button 
                    type="primary" 
                    @click="submitTransfer" 
                    :loading="transferring"
                    :disabled="!canTransfer || transferring">
                    {{ transferring ? '转账中...' : '确认转账' }}
                </i-button>
            </div>
        </Modal>
    </div>

    <script>
        new Vue({
            el: '#app',
            data() {
                return {
                    transferData: {
                        target_user: '',
                        amount: '',
                        password: ''
                    },
                    rules: {
                        target_user: [
                            { required: true, message: '请输入收款用户ID', trigger: 'blur' },
                            {
                                pattern: /^\d+$/,
                                message: '用户ID必须为纯数字',
                                trigger: 'blur'
                            }
                        ],
                        amount: [
                            { required: true, message: '请输入转账金额', trigger: 'blur' },
                            {
                                validator: (rule, value, callback) => {
                                    if (!value || isNaN(value) || parseFloat(value) <= 0) {
                                        callback(new Error('请输入有效的转账金额'));
                                    } else if (parseFloat(value) > <?= $UserData['money'] ?>) {
                                        callback(new Error('转账金额不能超过可用余额'));
                                    } else {
                                        callback();
                                    }
                                },
                                trigger: 'blur'
                            }
                        ],
                        password: [
                            { required: true, message: '请输入登录密码', trigger: 'blur' }
                        ]
                    },
                    targetUserInfo: null,
                    checkingUser: false,
                    transferring: false,
                    loadingHistory: false,
                    show: false,
                    transferFee: 0,
                    transferFeeRate: 0, // 手续费率（百分比）
                    transferHistory: [],
                    historyTotal: 0,
                    historyPage: 1,
                    historySize: 10
                }
            },
            computed: {
                canTransfer() {
                    return this.transferData.target_user &&
                        this.transferData.amount &&
                        this.transferData.password &&
                        this.targetUserInfo &&
                        parseFloat(this.transferData.amount) > 0 &&
                        parseFloat(this.transferData.amount) <= <?= $UserData['money'] ?>;
                }
            },
            mounted() {
                this.refreshData();
            },
            methods: {
                // 刷新数据
                refreshData() {
                    this.loadTransferHistory();
                    this.$Message.success('数据已刷新');
                },

                // 加载转账历史
                loadTransferHistory() {
                    this.loadingHistory = true;
                    window.req("api.php?act=getTransferHistory", {
                        page: this.historyPage,
                        size: this.historySize
                    }, this).then(res => {
                        this.loadingHistory = false;
                        if (res.code == 1) {
                            // 转换数据格式以适配表格显示
                            this.transferHistory = (res.data || []).map(item => {
                                // 从content字段解析转账信息
                                const isTransferOut = item.ext1 === '余额转出';
                                const isTransferIn = item.ext1 === '余额转入';
                                
                                // 解析转账金额和用户信息
                                let targetUser = '';
                                let amount = Math.abs(parseFloat(item.value) || 0);
                                let fee = 0;
                                
                                if (isTransferOut) {
                                    // 解析: "向用户【1234】转账10元" 或 "向用户【1234】转账10元，手续费1元"
                                    const userMatch = item.content.match(/向用户【(.+?)】转账(.+?)元/);
                                    if (userMatch) {
                                        targetUser = userMatch[1];
                                        amount = parseFloat(userMatch[2]);
                                    }
                                    
                                    // 解析手续费
                                    const feeMatch = item.content.match(/手续费(.+?)元/);
                                    if (feeMatch) {
                                        fee = parseFloat(feeMatch[1]);
                                    }
                                } else if (isTransferIn) {
                                    // 解析: "用户【xxx】向您转账10元"
                                    const userMatch = item.content.match(/用户【(.+?)】向您转账(.+?)元/);
                                    if (userMatch) {
                                        targetUser = userMatch[1];
                                        amount = parseFloat(userMatch[2]);
                                    }
                                }
                                
                                return {
                                    id: item.id,
                                    target_user: targetUser,
                                    amount: amount,
                                    fee: fee,
                                    status: 'success', // 记录在日志中的都是成功的
                                    type: isTransferOut ? '转出' : '转入',
                                    time: item.addtime,
                                    content: item.content
                                };
                            });
                            this.historyTotal = res.total || 0;
                            // 获取手续费配置
                            this.transferFeeRate = parseFloat(res.transfer_fee || 0);
                        } else {
                            this.transferHistory = [];
                            this.$Message.error(res.msg || '加载转账记录失败');
                        }
                    }).catch(error => {
                        this.loadingHistory = false;
                        this.transferHistory = [];
                        this.$Message.error('加载转账记录失败');
                    });
                },

                // 分页处理
                handleSizeChange(size) {
                    this.historySize = size;
                    this.historyPage = 1;
                    this.loadTransferHistory();
                },

                handleCurrentChange(page) {
                    this.historyPage = page;
                    this.loadTransferHistory();
                },

                handleSelectionChange() {
                    // 保留方法兼容性
                },

                checkUser() {
                    if (!this.transferData.target_user.trim()) {
                        this.$Message.error('请输入有效的用户ID（纯数字）');
                        this.targetUserInfo = null;
                        return;
                    };

                    // 验证是否为数字ID
                    if (!/^\d+$/.test(this.transferData.target_user.trim())) {
                        this.$Message.error('请输入有效的用户ID（纯数字）');
                        this.targetUserInfo = null;
                        return;
                    }

                    this.checkingUser = true;
                    window.req("api.php?act=checkUser", {
                        username: this.transferData.target_user
                    }, this).then(res => {
                        this.checkingUser = false;
                        if (res.code == 1) {
                            this.targetUserInfo = res.data;
                        } else {
                            this.targetUserInfo = null;
                            this.$Message.error(res.msg || '用户ID不存在');
                        }
                    }).catch(error => {
                        this.checkingUser = false;
                        this.targetUserInfo = null;
                        this.$Message.error('验证用户ID失败');
                    });
                },

                calculateFee() {
                    const amount = parseFloat(this.transferData.amount) || 0;
                    // 根据配置的手续费率计算手续费
                    if (this.transferFeeRate > 0 && amount > 0) {
                        this.transferFee = Math.round(amount * this.transferFeeRate / 100 * 100) / 100; // 保留两位小数
                    } else {
                        this.transferFee = 0;
                    }
                },

                // 取消转账
                cancelTransfer() {
                    if (this.transferring) {
                        this.$Message.warning('转账正在处理中，请稍候...');
                        return;
                    }
                    this.show = false;
                    // 重置表单
                    this.transferData = {
                        target_user: '',
                        amount: '',
                        password: ''
                    };
                    this.targetUserInfo = null;
                    this.transferFee = 0;
                },

                submitTransfer() {
                    // 防止重复提交
                    if (this.transferring) {
                        return;
                    }

                    if (!this.targetUserInfo) {
                        this.$Message.error('请先验证收款用户ID');
                        return;
                    }

                    if (!this.transferData.amount || parseFloat(this.transferData.amount) <= 0) {
                        this.$Message.error('请输入有效的转账金额');
                        return;
                    }

                    if (!this.transferData.password) {
                        this.$Message.error('请输入支付密码');
                        return;
                    }

                    // 二次确认
                    const confirmMsg = `确认向用户【${this.targetUserInfo.username}】转账¥${this.transferData.amount}元吗？${this.transferFee > 0 ? `（手续费¥${this.transferFee.toFixed(2)}元，对方实际到账¥${(parseFloat(this.transferData.amount) - this.transferFee).toFixed(2)}元）` : ''}`;
                    
                    this.$Modal.confirm({
                        title: '确认转账',
                        content: confirmMsg,
                        onOk: () => {
                            this.doTransfer();
                        }
                    });
                },

                // 执行转账
                doTransfer() {
                    this.transferring = true;
                    window.req("api.php?act=transfer", {
                        target_user: this.transferData.target_user,
                        amount: this.transferData.amount,
                        password: this.transferData.password
                    }, this).then(res => {
                        this.transferring = false;
                        if (res.code == 1) {
                            this.$Message.success(res.msg);
                            this.show = false;
                            // 重置表单
                            this.transferData = {
                                target_user: '',
                                amount: '',
                                password: ''
                            };
                            this.targetUserInfo = null;
                            this.transferFee = 0;
                            // 重新加载数据
                            this.refreshData();
                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        } else {
                            this.$Message.error(res.msg);
                        }
                    }).catch(error => {
                        this.transferring = false;
                        this.$Message.error('转账请求失败，请重试');
                    });
                },

                // 处理历史记录分页
                handleHistoryPageChange(page) {
                    this.historyPage = page;
                    this.loadTransferHistory();
                }
            }
        });
    </script>
</body>

</html>