<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 13;
$title = "商品管理 - ";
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
    show_msg('error', '权限不足！只有分站长才能使用调价功能。');
    die;
}
?>

<style>
.price-adjust-container { width: 100%; }
.glass-card {
  background: var(--up-container);
  border-radius: var(--up-radius);
  padding: 16px 20px;
  margin-bottom: 8px;
}
.card-header { display: none; }
.search-and-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  margin-bottom: 12px;
}
.input-wrapper { position: relative; flex: 1; min-width: 180px; }
.custom-input, .modal-number-input, .page-size-select {
  width: 100%;
  height: 32px;
  border: 1px solid var(--up-border-strong);
  border-radius: 6px;
  padding: 0 12px;
  background: var(--up-container);
  color: var(--up-fg);
}
.input-icon { display: none; }
.action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
.custom-btn {
  height: 32px;
  padding: 0 12px;
  border: none;
  border-radius: 6px;
  background: var(--up-elevated);
  color: var(--up-fg);
  cursor: pointer;
  font-size: 13px;
}
.custom-btn:disabled { opacity: .45; cursor: not-allowed; }
.custom-btn-primary { background: var(--up-primary); color: #fff; }
.custom-btn-success { background: var(--up-success); color: #fff; }
.custom-btn-error { background: var(--up-danger); color: #fff; }
.custom-btn-warning { background: var(--up-warning); color: #fff; }
.custom-btn-ghost, .custom-btn-small { height: 28px; padding: 0 10px; font-size: 12px; }
.stats-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 16px 24px;
  padding: 0 4px 12px;
  font-size: 13px;
  color: var(--up-fg-secondary);
}
.stat-card { background: none; box-shadow: none; padding: 0; }
.stat-card-content { display: flex; align-items: baseline; gap: 6px; }
.stat-icon { display: none; }
.stat-value { font-weight: 600; color: var(--up-fg); }
.stat-trend { font-size: 12px; color: var(--up-fg-muted); }
.price-status { font-size: 12px; color: var(--up-fg-muted); }
.price-status.increased, .adjust-value.increase { color: var(--up-danger); }
.price-status.decreased, .adjust-value.decrease { color: var(--up-success); }
.table-actions { display: flex; flex-wrap: wrap; gap: 6px; }
.empty-state { text-align: center; padding: 32px 12px; color: var(--up-fg-muted); }
.empty-state-icon { display: none; }
.pagination-wrapper { padding-top: 12px; }
.mobile-pagination { display: none; }
.modal-goods-info, .modal-form-group { margin-bottom: 12px; }
.modal-form-label { font-size: 13px; color: var(--up-fg-secondary); margin-bottom: 6px; }
.modal-radio-group { display: flex; gap: 8px; }
.modal-radio-option {
  flex: 1;
  text-align: center;
  padding: 8px;
  border: 1px solid var(--up-border);
  border-radius: 6px;
  cursor: pointer;
  color: var(--up-fg);
}
.modal-radio-option.active {
  border-color: var(--up-primary);
  background: var(--up-primary-soft);
  color: var(--up-primary);
}
.modal-preview-card {
  padding: 12px;
  background: var(--up-elevated);
  border-radius: 6px;
}
.modal-preview-label, .modal-hint { font-size: 12px; color: var(--up-fg-muted); }
.modal-preview-price { font-size: 18px; font-weight: 600; color: var(--up-fg); }
.modal-footer-buttons { display: flex; justify-content: flex-end; gap: 8px; }
.batch-warning-tip {
  background: var(--up-elevated) !important;
  border: 1px solid var(--up-border) !important;
  color: var(--up-fg-secondary);
  border-radius: 6px !important;
}
@media (max-width: 768px) {
  .desktop-pagination { display: none; }
  .mobile-pagination { display: block; }
  .hide-mobile { display: none; }
}
</style>


<body>
    <div id="app">
        <div class="price-adjust-container card-body">
            <div class="stats-grid">
                <span>商品 {{ statistics.total }}</span>
                <span>已调价 {{ statistics.adjusted }}</span>
                <span>涨价 {{ statistics.increased }}</span>
                <span>降价 {{ statistics.decreased }}</span>
            </div>
            <div>
                <div class="search-and-actions">
                    <div class="input-wrapper">
                        <input
                            type="text"
                            class="custom-input"
                            v-model="searchKeyword"
                            placeholder="搜索商品名称或编号"
                            @input="handleSearch">
                    </div>
                    <div class="action-buttons">
                        <i-button size="small" @click="refreshGoodsList">刷新</i-button>
                        <i-button type="primary" size="small" @click="batchAdjustPrice" :disabled="selectedGoods.length === 0">
                            批量调价 ({{ selectedGoods.length }})
                        </i-button>
                        <i-button type="error" size="small" @click="resetAllPrices">一键重置</i-button>
                    </div>
                </div>

                <!-- 商品表格 -->
                <el-table
                    :data="goodsList"
                    v-loading="loading"
                    stripe
                    style="width: 100%"
                    @selection-change="handleSelectionChange">
                    <el-table-column
                        type="selection"
                        width="50">
                    </el-table-column>
                    <el-table-column
                        prop="id"
                        label="商品ID"
                        width="80">
                    </el-table-column>
                    <el-table-column
                        prop="name"
                        label="商品名称"
                        min-width="200"
                        show-overflow-tooltip>
                    </el-table-column>
                    <el-table-column
                        label="原价"
                        width="100">
                        <template slot-scope="scope">
                            <span class="price">¥{{ price(scope.row.cost_price) }}</span>
                        </template>
                    </el-table-column>
                    <el-table-column
                        label="我的成本"
                        width="110">
                        <template slot-scope="scope">
                            <span style="color: #ff9800; font-weight: 600;">¥{{ price(scope.row.my_cost) }}</span>
                        </template>
                    </el-table-column>
                    <el-table-column
                        label="调价状态"
                        min-width="150"
                        class-name="hide-mobile">
                        <template slot-scope="scope">
                            <span v-if="!scope.row.adjust_info" class="price-status original">原价</span>
                            <span v-else-if="scope.row.adjust_info.operation_type == 1" class="price-status increased">已涨价</span>
                            <span v-else class="price-status decreased">已降价</span>
                        </template>
                    </el-table-column>
                    <el-table-column
                        label="调价方式"
                        width="120"
                        class-name="hide-mobile">
                        <template slot-scope="scope">
                            <span v-if="scope.row.adjust_info">{{ scope.row.adjust_info.adjust_type == 1 ? '百分比' : '固定值' }}</span>
                            <span v-else style="color: #8492a6;">-</span>
                        </template>
                    </el-table-column>
                    <el-table-column
                        label="调价幅度"
                        width="140">
                        <template slot-scope="scope">
                            <span v-if="scope.row.adjust_info" :class="['adjust-value', scope.row.adjust_info.operation_type == 1 ? 'increase' : 'decrease']">
                                {{ scope.row.adjust_info.operation_type == 1 ? '+' : '-' }}{{ scope.row.adjust_info.adjust_value }}{{ scope.row.adjust_info.adjust_type == 1 ? '%' : '元' }}
                            </span>
                            <span v-else style="color: #8492a6;">-</span>
                        </template>
                    </el-table-column>
                    <el-table-column
                        label="调价后售价"
                        width="120">
                        <template slot-scope="scope">
                            <span class="final-price">¥{{ price(scope.row.final_price) }}</span>
                        </template>
                    </el-table-column>
                    <el-table-column
                        label="操作"
                        min-width="280">
                        <template slot-scope="scope">
                            <div class="table-actions">
                                <button class="custom-btn custom-btn-primary custom-btn-small" @click="adjustSinglePrice(scope.row)">
                                    调价
                                </button>
                                <button class="custom-btn custom-btn-success custom-btn-small" @click="quickBuy(scope.row)">
                                    购买
                                </button>
                                <button v-if="scope.row.adjust_info" class="custom-btn custom-btn-warning custom-btn-small" @click="resetSinglePrice(scope.row)">
                                    重置
                                </button>
                                <button 
                                    :class="['custom-btn', 'custom-btn-small', scope.row.is_listed ? 'custom-btn-error' : 'custom-btn-success']" 
                                    @click="toggleGoodsListed(scope.row)">
                                    {{ scope.row.is_listed ? '下架' : '上架' }}
                                </button>
                            </div>
                        </template>
                    </el-table-column>
                </el-table>

                <div v-if="goodsList.length === 0 && !loading" class="empty-state">
                    {{ searchKeyword ? '未找到匹配的商品' : '暂无商品' }}
                </div>

                <!-- 分页组件 - 桌面端 -->
                <div v-if="goodsList.length > 0" class="pagination-wrapper desktop-pagination">
                    <el-pagination
                        @size-change="handleSizeChange"
                        @current-change="handlePageChange"
                        :current-page="pagination.page"
                        :page-sizes="[10, 20, 50, 100]"
                        :page-size="pagination.limit"
                        :total="pagination.total"
                        layout="total, sizes, prev, pager, next, jumper">
                    </el-pagination>
                </div>

                <!-- 分页组件 - 移动端 -->
                <div v-if="goodsList.length > 0" class="pagination-wrapper mobile-pagination">
                    <van-pagination
                        v-model="pagination.page"
                        :total-items="pagination.total"
                        :items-per-page="pagination.limit"
                        :show-page-size="5"
                        mode="simple"
                        @change="handlePageChange">
                        <template #prev-text>
                            <Icon type="ios-arrow-back" />
                        </template>
                        <template #next-text>
                            <Icon type="ios-arrow-forward" />
                        </template>
                    </van-pagination>

                    <!-- 每页数量选择 -->
                    <div class="mobile-page-size">
                        <span class="page-size-label">每页显示：</span>
                        <select v-model.number="pagination.limit" @change="handleSizeChange(pagination.limit)" class="page-size-select">
                            <option :value="10">10条</option>
                            <option :value="20">20条</option>
                            <option :value="50">50条</option>
                            <option :value="100">100条</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- 单个商品调价弹窗 -->
        <Modal
            v-model="adjustDialog.visible"
            title="商品价格调整"

            @on-cancel="resetAdjustForm">
            <div style="padding: 10px;max-height: 50vh;overflow-y: auto;">
                <!-- 商品信息卡片 -->
                <div class="modal-goods-info">
                    <div class="modal-goods-name">
                        <Icon type="ios-cube"></Icon>
                        {{ adjustDialog.goods ? adjustDialog.goods.name : '' }}
                    </div>
                    <div class="modal-original-price">
                        <span>原价：</span>
                        <span class="price-value">¥{{ adjustDialog.goods ? price(adjustDialog.goods.cost_price) : '0.00' }}</span>
                    </div>
                </div>

                <!-- 操作方式 -->
                <div class="modal-form-group">
                    <div class="modal-form-label">
                        <Icon type="ios-swap"></Icon>
                        操作方式
                    </div>
                    <div class="modal-radio-group">
                        <div
                            class="modal-radio-option"
                            :class="{ active: adjustForm.operation_type == 1 }"
                            @click="adjustForm.operation_type = 1">
                            <div class="modal-radio-label">
                                <Icon type="ios-arrow-up" color="#ff4444" size="18"></Icon>
                                涨价
                            </div>
                        </div>
                        <div
                            class="modal-radio-option"
                            :class="{ active: adjustForm.operation_type == 2 }"
                            @click="adjustForm.operation_type = 2">
                            <div class="modal-radio-label">
                                <Icon type="ios-arrow-down" color="#00c853" size="18"></Icon>
                                降价
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 调价类型 -->
                <div class="modal-form-group">
                    <div class="modal-form-label">
                        <Icon type="ios-options"></Icon>
                        调价类型
                    </div>
                    <div class="modal-radio-group">
                        <div
                            class="modal-radio-option"
                            :class="{ active: adjustForm.adjust_type == 1 }"
                            @click="adjustForm.adjust_type = 1">
                            <div class="modal-radio-label">
                                <Icon type="ios-percent"></Icon>
                                百分比
                            </div>
                        </div>
                        <div
                            class="modal-radio-option"
                            :class="{ active: adjustForm.adjust_type == 2 }"
                            @click="adjustForm.adjust_type = 2">
                            <div class="modal-radio-label">
                                <Icon type="ios-cash"></Icon>
                                固定值
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 调价数值 -->
                <div class="modal-form-group">
                    <div class="modal-form-label">
                        <Icon type="ios-create"></Icon>
                        调价数值
                    </div>
                    <div class="modal-number-input-wrapper">
                        <input
                            type="number"
                            class="modal-number-input"
                            v-model.number="adjustForm.adjust_value"
                            :min="0"
                            :max="adjustForm.adjust_type == 1 ? 1000 : 999999"
                            :step="adjustForm.adjust_type == 1 ? 1 : 0.1"
                            :placeholder="adjustForm.adjust_type == 1 ? '请输入百分比（如：10）' : '请输入金额（如：5.00）'">
                    </div>
                    <div class="modal-hint">
                        <Icon type="ios-information-circle"></Icon>
                        {{ adjustForm.adjust_type == 1 ? '百分比调价（如：输入10表示调价10%）' : '固定值调价（如：输入5表示调价5元）' }}
                    </div>
                </div>

                <!-- 预计售价卡片 -->
                <div class="modal-preview-card">
                    <div class="modal-preview-label">预计售价</div>
                    <div class="modal-preview-price">¥{{ price(calculatePreviewPrice()) }}</div>
                    <div class="modal-preview-change">
                        {{ getPreviewChangeText() }}
                    </div>
                </div>
            </div>
            <div slot="footer">
                <div class="modal-footer-buttons">
                    <button class="custom-btn" @click="adjustDialog.visible = false">取消</button>
                    <button class="custom-btn custom-btn-primary" @click="confirmAdjustPrice">
                        <Icon type="ios-checkmark-circle"></Icon>
                        确定调价
                    </button>
                </div>
            </div>
        </Modal>

        <!-- 批量调价弹窗 -->
        <Modal
            v-model="batchAdjustDialog.visible"
            title="批量调价"
            @on-cancel="resetBatchAdjustForm">
            <div style="padding: 10px;max-height: 50vh;overflow-y: auto;">
                <!-- 选择提示 -->
                <div class="modal-goods-info">
                    已选 {{ selectedGoods.length }} 个商品
                </div>

                <!-- 操作方式 -->
                <div class="modal-form-group">
                    <div class="modal-form-label">
                        <Icon type="ios-swap"></Icon>
                        操作方式
                    </div>
                    <div class="modal-radio-group">
                        <div
                            class="modal-radio-option"
                            :class="{ active: batchAdjustForm.operation_type == 1 }"
                            @click="batchAdjustForm.operation_type = 1">
                            <div class="modal-radio-label">
                                <Icon type="ios-arrow-up" color="#ff4444" size="18"></Icon>
                                涨价
                            </div>
                        </div>
                        <div
                            class="modal-radio-option"
                            :class="{ active: batchAdjustForm.operation_type == 2 }"
                            @click="batchAdjustForm.operation_type = 2">
                            <div class="modal-radio-label">
                                <Icon type="ios-arrow-down" color="#00c853" size="18"></Icon>
                                降价
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 调价类型 -->
                <div class="modal-form-group">
                    <div class="modal-form-label">
                        <Icon type="ios-options"></Icon>
                        调价类型
                    </div>
                    <div class="modal-radio-group">
                        <div
                            class="modal-radio-option"
                            :class="{ active: batchAdjustForm.adjust_type == 1 }"
                            @click="batchAdjustForm.adjust_type = 1">
                            <div class="modal-radio-label">
                                <Icon type="ios-percent"></Icon>
                                百分比
                            </div>
                        </div>
                        <div
                            class="modal-radio-option"
                            :class="{ active: batchAdjustForm.adjust_type == 2 }"
                            @click="batchAdjustForm.adjust_type = 2">
                            <div class="modal-radio-label">
                                <Icon type="ios-cash"></Icon>
                                固定值
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 调价数值 -->
                <div class="modal-form-group">
                    <div class="modal-form-label">
                        <Icon type="ios-create"></Icon>
                        调价数值
                    </div>
                    <div class="modal-number-input-wrapper">
                        <input
                            type="number"
                            class="modal-number-input"
                            v-model.number="batchAdjustForm.adjust_value"
                            :min="0"
                            :max="batchAdjustForm.adjust_type == 1 ? 1000 : 999999"
                            :step="batchAdjustForm.adjust_type == 1 ? 1 : 0.1"
                            :placeholder="batchAdjustForm.adjust_type == 1 ? '请输入百分比（如：10）' : '请输入金额（如：5.00）'">
                    </div>
                    <div class="modal-hint">
                        <Icon type="ios-information-circle"></Icon>
                        {{ batchAdjustForm.adjust_type == 1 ? '百分比调价（如：输入10表示调价10%）' : '固定值调价（如：输入5表示调价5元）' }}
                    </div>
                </div>

                <!-- 提示 -->
                <div class="batch-warning-tip">将对所选 {{ selectedGoods.length }} 个商品应用相同调价规则</div>
            </div>
            <div slot="footer">
                <div class="modal-footer-buttons">
                    <button class="custom-btn" @click="batchAdjustDialog.visible = false">取消</button>
                    <button class="custom-btn custom-btn-primary" @click="confirmBatchAdjustPrice">
                        <Icon type="ios-checkmark-circle"></Icon>
                        确定批量调价
                    </button>
                </div>
            </div>
        </Modal>
    </div>
</body>

<script>
    new Vue({
        el: '#app',
        data() {
            return {
                loading: false,
                searchKeyword: '',
                searchTimer: null, // 搜索防抖定时器
                goodsList: [],
                selectedGoods: [],
                statistics: {
                    total: 0,
                    adjusted: 0,
                    increased: 0,
                    decreased: 0
                },
                pagination: {
                    page: 1,
                    limit: 20,
                    total: 0
                },
                adjustDialog: {
                    visible: false,
                    goods: null
                },
                adjustForm: {
                    goods_id: 0,
                    operation_type: 1,
                    adjust_type: 1,
                    adjust_value: 0
                },
                batchAdjustDialog: {
                    visible: false
                },
                batchAdjustForm: {
                    operation_type: 1,
                    adjust_type: 1,
                    adjust_value: 0
                }
            }
        },
        computed: {
            // 统计百分比
            adjustedPercent() {
                return this.statistics.total > 0 ?
                    Math.round(this.statistics.adjusted / this.statistics.total * 100) : 0;
            },
            increasedPercent() {
                return this.statistics.adjusted > 0 ?
                    Math.round(this.statistics.increased / this.statistics.adjusted * 100) : 0;
            },
            decreasedPercent() {
                return this.statistics.adjusted > 0 ?
                    Math.round(this.statistics.decreased / this.statistics.adjusted * 100) : 0;
            }
        },
        mounted() {
            this.loadGoodsList();
        },
        methods: {
            // 价格格式化
            price(val) {
                return window.price ? window.price(val) : parseFloat(val || 0).toFixed(2);
            },

            // 加载商品列表
            async loadGoodsList(keyword = '') {
                this.loading = true;
                try {
                    const res = await window.req("api.php?act=getPriceAdjustGoodsList", {
                        keyword: keyword || this.searchKeyword,
                        page: this.pagination.page,
                        limit: this.pagination.limit
                    });
                    this.loading = false;

                    if (res.code == 1) {
                        this.goodsList = res.data.goods_list || [];
                        this.statistics = res.data.statistics || {
                            total: 0,
                            adjusted: 0,
                            increased: 0,
                            decreased: 0
                        };
                        // 更新分页信息
                        if (res.data.pagination) {
                            this.pagination.total = res.data.pagination.total;
                            this.pagination.page = res.data.pagination.page;
                        }
                    } else {
                        this.$Message.error(res.msg || '加载商品列表失败');
                    }
                } catch (error) {
                    this.loading = false;
                    this.$Message.error('网络请求失败');
                    console.error(error);
                }
            },

            // 刷新列表
            refreshGoodsList() {
                this.selectedGoods = [];
                this.searchKeyword = ''; // 清空搜索关键词
                this.pagination.page = 1; // 重置页码
                this.loadGoodsList(''); // 加载全部数据
                this.$Message.success('已刷新');
            },

            // 搜索处理（带防抖）
            handleSearch() {
                // 清除之前的定时器
                if (this.searchTimer) {
                    clearTimeout(this.searchTimer);
                }
                // 500ms后执行搜索
                this.searchTimer = setTimeout(() => {
                    this.pagination.page = 1; // 搜索时重置到第一页
                    this.loadGoodsList();
                }, 500);
            },

            // 分页改变
            handlePageChange(page) {
                // 确保页码是数字类型
                this.pagination.page = typeof page === 'number' ? page : parseInt(page);
                this.loadGoodsList();
                // 滚动到顶部
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            },

            // 每页数量改变
            handleSizeChange(size) {
                this.pagination.limit = size;
                this.pagination.page = 1; // 重置到第一页
                this.loadGoodsList();
            },

            // 表格选择变化
            handleSelectionChange(selection) {
                this.selectedGoods = selection;
            },

            // 单个商品价格调整
            adjustSinglePrice(goods) {
                this.adjustDialog.goods = goods;
                this.adjustDialog.visible = true;

                // 如果已有调价记录，则回填
                if (goods.adjust_info) {
                    this.adjustForm = {
                        goods_id: goods.id,
                        operation_type: goods.adjust_info.operation_type,
                        adjust_type: goods.adjust_info.adjust_type,
                        adjust_value: parseFloat(goods.adjust_info.adjust_value)
                    };
                } else {
                    this.adjustForm = {
                        goods_id: goods.id,
                        operation_type: 1,
                        adjust_type: 1,
                        adjust_value: 0
                    };
                }
            },

            // 计算预览价格
            calculatePreviewPrice() {
                if (!this.adjustDialog.goods) return 0;

                let basePrice = parseFloat(this.adjustDialog.goods.cost_price);
                let adjustValue = parseFloat(this.adjustForm.adjust_value) || 0;
                let finalPrice = 0;

                if (this.adjustForm.operation_type == 1) {
                    // 涨价
                    if (this.adjustForm.adjust_type == 1) {
                        // 百分比
                        finalPrice = basePrice * (1 + adjustValue / 100);
                    } else {
                        // 固定值
                        finalPrice = basePrice + adjustValue;
                    }
                } else {
                    // 降价
                    if (this.adjustForm.adjust_type == 1) {
                        // 百分比
                        finalPrice = basePrice * (1 - adjustValue / 100);
                    } else {
                        // 固定值
                        finalPrice = basePrice - adjustValue;
                    }
                }

                // 价格不能低于0
                return finalPrice < 0 ? 0 : finalPrice;
            },

            // 获取预览价格变化文本
            getPreviewChangeText() {
                if (!this.adjustDialog.goods) return '';

                const basePrice = parseFloat(this.adjustDialog.goods.cost_price);
                const previewPrice = this.calculatePreviewPrice();
                const change = previewPrice - basePrice;

                // 如果价格被限制为0
                if (previewPrice === 0 && change < 0) {
                    return '⚠️ 已降至最低价格（¥0.00）';
                }

                if (change > 0) {
                    return `📈 较原价上涨 ¥${this.price(Math.abs(change))}`;
                } else if (change < 0) {
                    return `📉 较原价下降 ¥${this.price(Math.abs(change))}`;
                } else {
                    return '➖ 价格无变化';
                }
            },

            // 确认调价
            async confirmAdjustPrice() {
                if (this.adjustForm.adjust_value <= 0) {
                    this.$Message.warning('调价数值必须大于0');
                    return;
                }

                // 检查调价后价格是否小于0
                const previewPrice = this.calculatePreviewPrice();
                if (previewPrice < 0) {
                    this.$Message.error('降价后的价格不能低于 ¥0.00，请调整降价幅度！');
                    return;
                }

                // 检查调价后价格是否为0
                if (previewPrice === 0) {
                    this.$Modal.confirm({
                        title: '价格警告',
                        content: '调价后的价格为 ¥0.00，确定要继续吗？',
                        onOk: async () => {
                            await this.doSavePriceAdjust();
                        }
                    });
                    return;
                }

                await this.doSavePriceAdjust();
            },

            // 执行保存调价
            async doSavePriceAdjust() {
                this.loading = true;
                try {
                    const res = await window.req("api.php?act=savePriceAdjust", this.adjustForm);
                    this.loading = false;

                    if (res.code == 1) {
                        this.$Message.success('调价成功');
                        this.adjustDialog.visible = false;
                        this.loadGoodsList();
                    } else {
                        this.$Message.error(res.msg || '调价失败');
                    }
                } catch (error) {
                    this.loading = false;
                    this.$Message.error('网络请求失败');
                }
            },

            // 重置单个商品价格
            async resetSinglePrice(goods) {
                this.$Modal.confirm({
                    title: '提示',
                    content: `确定要重置商品"${goods.name}"的价格吗？`,
                    onOk: async () => {
                        this.loading = true;
                        try {
                            const res = await window.req("api.php?act=resetPriceAdjust", {
                                goods_ids: [goods.id]
                            });
                            this.loading = false;

                            if (res.code == 1) {
                                this.$Message.success('重置成功');
                                this.loadGoodsList();
                            } else {
                                this.$Message.error(res.msg || '重置失败');
                            }
                        } catch (error) {
                            this.loading = false;
                            this.$Message.error('网络请求失败');
                        }
                    }
                });
            },

            // 批量调价
            batchAdjustPrice() {
                if (this.selectedGoods.length === 0) {
                    this.$Message.warning('请先选择要调价的商品');
                    return;
                }
                this.batchAdjustDialog.visible = true;
            },

            // 确认批量调价
            async confirmBatchAdjustPrice() {
                if (this.batchAdjustForm.adjust_value <= 0) {
                    this.$Message.warning('调价数值必须大于0');
                    return;
                }

                // 如果是降价，检查所有选中商品降价后是否会低于0
                if (this.batchAdjustForm.operation_type == 2) {
                    const adjustValue = parseFloat(this.batchAdjustForm.adjust_value) || 0;
                    let hasNegativePrice = false;

                    for (const goods of this.selectedGoods) {
                        const basePrice = parseFloat(goods.cost_price);
                        let finalPrice = basePrice;

                        if (this.batchAdjustForm.adjust_type == 1) {
                            // 百分比降价
                            finalPrice = basePrice * (1 - adjustValue / 100);
                        } else {
                            // 固定值降价
                            finalPrice = basePrice - adjustValue;
                        }

                        if (finalPrice < 0) {
                            hasNegativePrice = true;
                            this.$Message.error(`商品"${goods.name}"降价后价格将低于 ¥0.00，请调整降价幅度！`);
                            return;
                        }
                    }
                }

                const goods_ids = this.selectedGoods.map(g => g.id);

                this.loading = true;
                try {
                    const res = await window.req("api.php?act=batchSavePriceAdjust", {
                        goods_ids: goods_ids,
                        ...this.batchAdjustForm
                    });
                    this.loading = false;

                    if (res.code == 1) {
                        this.$Message.success(`成功调价${goods_ids.length}个商品`);
                        this.batchAdjustDialog.visible = false;
                        this.selectedGoods = [];
                        this.loadGoodsList();
                    } else {
                        this.$Message.error(res.msg || '批量调价失败');
                    }
                } catch (error) {
                    this.loading = false;
                    this.$Message.error('网络请求失败');
                }
            },

            // 一键重置所有调价
            resetAllPrices() {
                this.$Modal.confirm({
                    title: '警告',
                    content: '确定要重置所有商品的调价吗？此操作不可恢复！',
                    onOk: async () => {
                        this.loading = true;
                        try {
                            const res = await window.req("api.php?act=resetAllPriceAdjust", {});
                            this.loading = false;

                            if (res.code == 1) {
                                this.$Message.success('已重置所有调价');
                                this.selectedGoods = [];
                                this.loadGoodsList();
                            } else {
                                this.$Message.error(res.msg || '重置失败');
                            }
                        } catch (error) {
                            this.loading = false;
                            this.$Message.error('网络请求失败');
                        }
                    }
                });
            },

            // 快捷购买
            quickBuy(goods) {
                // 跳转到前台下单页面
                window.open(`/?pt=${goods.id}`, '_blank');
            },

            // 切换商品上架/下架状态
            async toggleGoodsListed(goods) {
                const action = goods.is_listed ? '下架' : '上架';
                this.$Modal.confirm({
                    title: '确认操作',
                    content: `确定要${action}商品"${goods.name}"吗？`,
                    onOk: async () => {
                        this.loading = true;
                        try {
                            const res = await window.req("api.php?act=toggleGoodsListed", {
                                goods_id: goods.id,
                                status: goods.is_listed ? 0 : 1  // 1=上架，0=下架
                            });
                            this.loading = false;

                            if (res.code == 1) {
                                this.$Message.success(`${action}成功`);
                                // 更新本地数据
                                goods.is_listed = !goods.is_listed;
                            } else {
                                this.$Message.error(res.msg || `${action}失败`);
                            }
                        } catch (error) {
                            this.loading = false;
                            this.$Message.error('网络请求失败');
                            console.error(error);
                        }
                    }
                });
            },

            // 重置调价表单
            resetAdjustForm() {
                this.adjustForm = {
                    goods_id: 0,
                    operation_type: 1,
                    adjust_type: 1,
                    adjust_value: 0
                };
            },

            // 重置批量调价表单
            resetBatchAdjustForm() {
                this.batchAdjustForm = {
                    operation_type: 1,
                    adjust_type: 1,
                    adjust_value: 0
                };
            }
        }
    });
</script>