<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 3;

$title = "操作日志 - ";

include 'header.php';
global $conf, $UserData;

?>

<body>
    <div id="app">
        <div class="layui-row">
            <div class="layui-col-xs11 layui-col-sm10 layui-col-md11" style="position:absolute;transform:translate(-50%,0);left:50%">
                <div class="card-body user-log-page">
                    <div class="ulog-toolbar">
                        <div class="cs-track cs-fill" ref="moneyTrack">
                            <div class="cs-slider" :style="sliderStyle"></div>
                            <button type="button" class="cs-item" :class="{active: moneyType===''}" @click="setMoneyType('')">
                                <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="13" y2="16"/></svg>
                                全部
                            </button>
                            <button type="button" class="cs-item" :class="{active: moneyType==='in'}" @click="setMoneyType('in')">
                                <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                                收入
                            </button>
                            <button type="button" class="cs-item" :class="{active: moneyType==='out'}" @click="setMoneyType('out')">
                                <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                                支出
                            </button>
                            <button type="button" class="cs-item" :class="{active: moneyType==='zero'}" @click="setMoneyType('zero')">
                                <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/></svg>
                                无金额
                            </button>
                        </div>

                        <div class="ulog-fields">
                            <el-select v-model="ext1" size="small" filterable clearable placeholder="日志类型" class="ulog-type">
                                <el-option v-for="t in types" :key="t" :label="t" :value="t"></el-option>
                            </el-select>
                            <el-input v-model="keyword" size="small" clearable placeholder="搜索详细内容" class="ulog-kw" @keyup.enter.native="search"></el-input>
                            <el-input v-model="valueMin" size="small" clearable placeholder="金额≥" class="ulog-amt"></el-input>
                            <span class="ulog-dash">—</span>
                            <el-input v-model="valueMax" size="small" clearable placeholder="金额≤" class="ulog-amt"></el-input>
                            <el-date-picker
                                v-model="timeRange"
                                type="datetimerange"
                                size="small"
                                unlink-panels
                                range-separator="至"
                                start-placeholder="开始时间"
                                end-placeholder="结束时间"
                                value-format="yyyy-MM-dd HH:mm:ss"
                                :picker-options="pickerOptions"
                                class="ulog-time">
                            </el-date-picker>
                            <i-button type="primary" size="small" @click="search">查询</i-button>
                            <i-button size="small" @click="reset">重置</i-button>
                        </div>
                    </div>

                    <el-table height="100%" size="mini" :data="data" v-loading="loading">
                        <el-table-column width="80px" prop="id" label="编号"></el-table-column>
                        <el-table-column min-width="110px" prop="ext1" label="类型">
                            <template slot-scope="scope">
                                <el-tag size="mini">{{ scope.row.ext1 || '-' }}</el-tag>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="90px" prop="value" label="金额">
                            <template slot-scope="scope">
                                <span :class="moneyClass(scope.row.value)">{{ formatMoney(scope.row.value) }}</span>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="360px" show-overflow-tooltip prop="content" label="详细内容"></el-table-column>
                        <el-table-column min-width="160px" label="时间" prop="addtime"></el-table-column>
                    </el-table>
                    <div style="padding:16px 0 0;overflow-x:auto;">
                        <el-pagination small background
                            @size-change="handleSizeChange"
                            @current-change="handleCurrentChange"
                            :page-sizes="[10, 50, 100, 200]"
                            :current-page="page"
                            :page-size="size"
                            layout="total,sizes, prev, pager, next, jumper"
                            :total="total">
                        </el-pagination>
                    </div>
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
                moneyType: '',
                ext1: '',
                keyword: '',
                valueMin: '',
                valueMax: '',
                timeRange: [],
                types: [],
                data: [],
                page: 1,
                size: 10,
                total: 0,
                loading: false,
                sliderStyle: { width: '0px', transform: 'translateX(0px)' },
                pickerOptions: {
                    shortcuts: [
                        { text: '今天', onClick(picker) {
                            const e = new Date(); const s = new Date();
                            s.setHours(0, 0, 0, 0); e.setHours(23, 59, 59, 0);
                            picker.$emit('pick', [s, e]);
                        }},
                        { text: '近7天', onClick(picker) {
                            const e = new Date(); const s = new Date();
                            s.setTime(s.getTime() - 3600 * 1000 * 24 * 6);
                            s.setHours(0, 0, 0, 0); e.setHours(23, 59, 59, 0);
                            picker.$emit('pick', [s, e]);
                        }},
                        { text: '近30天', onClick(picker) {
                            const e = new Date(); const s = new Date();
                            s.setTime(s.getTime() - 3600 * 1000 * 24 * 29);
                            s.setHours(0, 0, 0, 0); e.setHours(23, 59, 59, 0);
                            picker.$emit('pick', [s, e]);
                        }}
                    ]
                }
            }
        },
        mounted() {
            this.getList(true);
            this.updateSlider();
            window.addEventListener('resize', this.updateSlider);
        },
        beforeDestroy() {
            window.removeEventListener('resize', this.updateSlider);
        },
        methods: {
            updateSlider() {
                this.$nextTick(() => {
                    const track = this.$refs.moneyTrack;
                    if (!track) return;
                    const active = track.querySelector('.cs-item.active');
                    if (!active) return;
                    this.sliderStyle = {
                        width: active.offsetWidth + 'px',
                        transform: 'translateX(' + active.offsetLeft + 'px)'
                    };
                });
            },
            setMoneyType(v) {
                this.moneyType = v;
                this.updateSlider();
                this.search();
            },
            moneyClass(v) {
                const n = parseFloat(v);
                if (!n) return 'ulog-zero';
                return n > 0 ? 'ulog-in' : 'ulog-out';
            },
            formatMoney(v) {
                if (v === null || v === undefined || v === '') return '0.00';
                const n = parseFloat(v);
                if (isNaN(n)) return v;
                const t = n.toFixed(2);
                return n > 0 ? '+' + t : t;
            },
            handleSizeChange(e) {
                this.size = e;
                this.page = 1;
                this.getList();
            },
            handleCurrentChange(e) {
                this.page = e;
                this.getList();
            },
            search() {
                this.page = 1;
                this.getList();
            },
            reset() {
                this.moneyType = '';
                this.ext1 = '';
                this.keyword = '';
                this.valueMin = '';
                this.valueMax = '';
                this.timeRange = [];
                this.updateSlider();
                this.search();
            },
            getList(withTypes) {
                this.loading = true;
                const payload = {
                    page: this.page,
                    size: this.size,
                    ext1: this.ext1,
                    keyword: this.keyword,
                    money_type: this.moneyType,
                    value_min: this.valueMin,
                    value_max: this.valueMax,
                    addtime_start: this.timeRange && this.timeRange[0] ? this.timeRange[0] : '',
                    addtime_end: this.timeRange && this.timeRange[1] ? this.timeRange[1] : '',
                    with_types: withTypes ? 1 : 0
                };
                window.req('api.php?act=getlog', payload, this).then(res => {
                    this.loading = false;
                    if (res.code == 1) {
                        this.data = res.data || [];
                        this.total = res.count || 0;
                        if (res.types) this.types = res.types;
                    } else {
                        this.data = [];
                        this.total = 0;
                        this.$Message.info(res.msg || '暂无数据');
                    }
                    this.updateSlider();
                }).catch(() => {
                    this.loading = false;
                });
            }
        }
    })
</script>
<style>
    .user-log-page .cs-slider { left: 0; }
    .ulog-toolbar { display: flex; flex-direction: column; gap: 12px; margin-bottom: 12px; }
    .ulog-fields { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .ulog-type { width: 160px; }
    .ulog-kw { width: 200px; }
    .ulog-amt { width: 100px; }
    .ulog-dash { color: var(--up-fg-muted); }
    .ulog-time { width: 340px; }
    .ulog-in { color: var(--up-success); font-weight: 600; }
    .ulog-out { color: var(--up-danger); font-weight: 600; }
    .ulog-zero { color: var(--up-fg-muted); }
    @media (max-width: 768px) {
        .ulog-type, .ulog-kw, .ulog-time { width: 100%; }
        .ulog-amt { width: calc(50% - 16px); }
    }
</style>
</html>
