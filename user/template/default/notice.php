<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 14;

$title = "系统通知 - ";

include 'header.php';
global $conf, $UserData;

?>

<body>
    <div id="app">
        <div class="layui-row">
            <div style="position: absolute;transform: translate(-50%, -0%);left: 50%"
                class="layui-col-xs11 layui-col-sm10 layui-col-md11">
                <br>
                <div class="card-body">
                    <div style="margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center;">
                        <h2 style="margin: 0; font-size: 18px; font-weight: bold;">系统通知</h2>
                        <div>
                            <i-button type="primary" size="small" @click="refresh" :loading="loading">
                                刷新
                            </i-button>
                            <i-button size="small" @click="markAllRead" :disabled="unreadCount === 0">
                                全部标记为已读
                            </i-button>
                        </div>
                    </div>

                    <el-table height="100%" size="mini" :data="data" v-loading="loading">
                        <el-table-column width="60px" label="状态">
                            <template slot-scope="scope">
                                <el-badge :value="scope.row.is_read === 0 ? '未读' : ''" :hidden="scope.row.is_read === 1">
                                    <span :style="{color: scope.row.is_read === 0 ? '#409EFF' : '#909399'}">
                                        <i :class="scope.row.is_read === 0 ? 'el-icon-message' : 'el-icon-message-solid'"></i>
                                    </span>
                                </el-badge>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="200px" prop="title" label="标题">
                            <template slot-scope="scope">
                                <span :style="{fontWeight: scope.row.is_read === 0 ? 'bold' : 'normal'}">
                                    {{ scope.row.title }}
                                </span>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="400px" show-overflow-tooltip prop="content" label="内容">
                            <template slot-scope="scope">
                                <div v-html="scope.row.content"></div>
                            </template>
                        </el-table-column>
                        <el-table-column width="150px" label="发布时间" prop="addtime"></el-table-column>
                        <el-table-column width="100px" label="已读人数" align="center">
                            <template slot-scope="scope">
                                <span style="color: #409EFF; font-weight: 500;">{{ scope.row.read_count || 0 }}</span>
                            </template>
                        </el-table-column>
                        <el-table-column width="200px" label="操作">
                            <template slot-scope="scope">
                                <i-button type="primary" size="small" @click="viewDetail(scope.row)">查看详情</i-button>
                                <i-button v-if="scope.row.is_read === 0" type="success" size="small"
                                    @click="markRead(scope.row.id)">标记已读</i-button>
                            </template>
                        </el-table-column>
                    </el-table>
                    <div style="padding: 20px;overflow-x: scroll;">
                        <el-pagination small background @size-change="handleSizeChange"
                            @current-change="handleCurrentChange" :page-sizes="[10, 20, 50, 100]" :current-page="page"
                            :page-size="size" layout="total,sizes, prev, pager, next, jumper" :total="total">
                        </el-pagination>
                    </div>
                </div>
            </div>
        </div>

        <!-- 详情对话框 -->
        <Modal v-model="detailVisible" title="通知详情" width="70%">
            <div v-if="currentNotice">
                <h3 style="margin-top: 0; color: #303133;">{{ currentNotice.title }}</h3>
                <div style="margin: 15px 0; color: #909399; font-size: 14px;">
                    <span>发布时间：{{ currentNotice.addtime }}</span>
                    <span style="margin-left: 20px;">状态：
                        <el-tag :type="currentNotice.is_read === 0 ? 'warning' : 'success'" size="small">
                            {{ currentNotice.is_read === 0 ? '未读' : '已读' }}
                        </el-tag>
                    </span>
                    <span style="margin-left: 20px;">已读人数：{{ currentNotice.read_count || 0 }}</span>
                </div>
                <div style="line-height: 1.8; color: #606266; padding: 20px; background: #f5f7fa; border-radius: 4px;"
                    v-html="currentNotice.content">
                </div>
            </div>
            <div slot="footer">
                <i-button @click="detailVisible = false">关 闭</i-button>
                <i-button v-if="currentNotice && currentNotice.is_read === 0" type="primary"
                    @click="markReadAndClose(currentNotice.id)">标记已读并关闭</i-button>
            </div>
        </Modal>
    </div>
</body>
<script>
    new Vue({
        el: '#app',
        data() {
            return {
                data: [],
                page: 1,
                size: 20,
                total: 0,
                loading: false,
                unreadCount: 0,
                detailVisible: false,
                currentNotice: null
            }
        },
        mounted() {
            this.getList();
            this.getUnreadCount();
            // 每30秒刷新一次未读数量
            setInterval(() => {
                this.getUnreadCount();
            }, 30000);
        },
        methods: {
            handleSizeChange(e) {
                this.size = e;
                this.page = 1;
                this.getList();
            },
            handleCurrentChange(e) {
                this.page = e;
                this.getList();
            },
            getList() {
                this.loading = true;
                window.req("api.php?act=getNoticeList", {
                    page: this.page,
                    limit: this.size
                }, this).then(res => {
                    this.loading = false;
                    if (res.code == 1) {
                        this.data = res.data || [];
                        this.total = res.total || 0;
                    } else {
                        this.data = [];
                        this.total = 0;
                        this.$Message.info(res.msg || '获取通知列表失败');
                    }
                }).catch(err => {
                    this.loading = false;
                    this.$Message.error('请求失败，请稍后重试');
                });
            },
            getUnreadCount() {
                window.req("api.php?act=getNoticeUnreadCount", {}, this).then(res => {
                    if (res.code == 1) {
                        this.unreadCount = res.count || 0;
                    }
                }).catch(err => {
                    // 静默失败，不影响主流程
                });
            },
            viewDetail(row) {
                this.currentNotice = Object.assign({}, row);
                this.detailVisible = true;
                // 如果未读，自动标记为已读
                if (row.is_read === 0) {
                    this.markRead(row.id, false);
                }
            },
            markRead(id, refreshList = true) {
                window.req("api.php?act=markNoticeRead", {
                    notice_id: id
                }, this).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg || '标记成功');
                        if (refreshList) {
                            this.getList();
                        }
                        this.getUnreadCount();
                        // 更新当前通知的已读状态
                        if (this.currentNotice && this.currentNotice.id == id) {
                            this.currentNotice.is_read = 1;
                        }
                    } else {
                        this.$Message.error(res.msg || '标记失败');
                    }
                }).catch(err => {
                    this.$Message.error('操作失败，请稍后重试');
                });
            },
            markReadAndClose(id) {
                this.markRead(id, false);
                this.detailVisible = false;
                this.getList();
            },
            markAllRead() {
                if (this.unreadCount === 0) {
                    this.$Message.info('没有未读通知');
                    return;
                }
                this.$Modal.confirm({
                    title: '提示',
                    content: '<p>确定要将所有通知标记为已读吗？</p>',
                    onOk: () => {
                        window.req("api.php?act=markAllNoticeRead", {}, this).then(res => {
                            if (res.code == 1) {
                                this.$Message.success(res.msg || '全部标记成功');
                                this.getList();
                                this.getUnreadCount();
                            } else {
                                this.$Message.error(res.msg || '操作失败');
                            }
                        }).catch(err => {
                            this.$Message.error('操作失败，请稍后重试');
                        });
                    }
                });
            },
            handleClose(done) {
                done();
            },
            refresh() {
                this.getList();
                this.getUnreadCount();
                this.$Message.success('刷新成功');
            }
        }
    })
</script>
<style>
    body {
        background-color: #f0f0f0;
    }

    .item {
        margin-top: 10px;
        margin-right: 40px;
    }
</style>

</html>