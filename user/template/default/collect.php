<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 12;
$title = "我的收藏 - ";
include 'header.php';

global $conf, $UserData;
?>


<body>
    <div id="app">
        <div class="card-body">
            <el-table height="100%" size="mini" :data="collectList" v-loading="loading">
                <el-table-column min-width="220px" show-overflow-tooltip prop="goods.name" label="商品">
                    <template slot-scope="scope">
                        {{ scope.row.goods.name }}
                    </template>
                </el-table-column>
                <el-table-column width="90px" label="编号">
                    <template slot-scope="scope">{{ scope.row.goods.id }}</template>
                </el-table-column>
                <el-table-column width="110px" label="价格">
                    <template slot-scope="scope">¥{{ Number(scope.row.goods.price).toFixed(2) }}</template>
                </el-table-column>
                <el-table-column width="90px" label="状态">
                    <template slot-scope="scope">
                        <el-tag size="mini" :type="scope.row.goods.code == 1 ? 'success' : 'info'">
                            {{ scope.row.goods.code == 1 ? '在售' : '已下架' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column min-width="160px" label="收藏时间" prop="collect_time"></el-table-column>
                <el-table-column width="180px" label="操作">
                    <template slot-scope="scope">
                        <i-button v-if="scope.row.goods.code == 1" type="primary" size="small" @click="goToOrder(scope.row.goods.id)">下单</i-button>
                        <i-button v-else type="default" size="small" disabled>已下架</i-button>
                        <i-button type="error" size="small" @click="removeCollect(scope.row.goods.id, scope.row.collect_id)">移除</i-button>
                    </template>
                </el-table-column>
            </el-table>
            <div style="padding: 16px 0 0; overflow-x: auto;">
                <el-pagination small background @current-change="handlePageChange"
                    :current-page="currentPage" :page-size="pageSize"
                    layout="total, prev, pager, next" :total="totalCount">
                </el-pagination>
            </div>
        </div>
    </div>
</body>

<script>
    new Vue({
        el: '#app',
        data() {
            return {
                collectList: [],
                totalCount: 0,
                currentPage: 1,
                pageSize: 20,
                loading: false
            }
        },
        mounted() {
            this.loadCollectList();
        },
        methods: {
            // 加载收藏列表
            loadCollectList() {
                this.loading = true;
                const params = {
                    page: this.currentPage,
                    size: this.pageSize
                };

                window.req('/api.php?act=getCollectList', params, this).then(res => {
                    this.loading = false;
                    if (res.code == 1) {
                        this.collectList = res.data || [];
                        this.totalCount = res.count || 0;
                    } else {
                        this.$Message.warning({
                            content: res.msg || '加载失败',
                            duration: 2
                        });
                    }
                }).catch(err => {
                    this.loading = false;
                    console.error('加载收藏列表失败:', err);
                    this.$Message.error({
                        content: '加载失败，请重试',
                        duration: 2
                    });
                });
            },
            // 移除收藏
            removeCollect(goodsId, collectId) {
                this.$Modal.confirm({
                    title: '提示',
                    content: '确定要移除该收藏吗？',
                    onOk: () => {
                        this.loading = true;

                        window.req('/api.php?act=removeCollect', {
                            pid: goodsId
                        }, this).then(res => {
                            this.loading = false;
                            if (res.code == 1) {
                                this.$Message.success({
                                    content: res.msg || '移除成功',
                                    duration: 2
                                });

                                // 从列表中移除该项（带动画效果）
                                this.collectList = this.collectList.filter(item => item.collect_id !== collectId);
                                this.totalCount--;

                                // 如果当前页没有数据了，且不是第一页，则跳转到上一页
                                if (this.collectList.length === 0 && this.currentPage > 1) {
                                    this.currentPage--;
                                    this.loadCollectList();
                                }
                            } else {
                                this.$Message.warning({
                                    content: res.msg || '移除失败',
                                    duration: 2
                                });
                            }
                        }).catch(err => {
                            this.loading = false;
                            console.error('移除收藏失败:', err);
                            this.$Message.error({
                                content: '操作失败，请重试',
                                duration: 2
                            });
                        });
                    }
                });
            },
            // 跳转到下单页面
            goToOrder(goodsId) {
                this.loading = true;
                setTimeout(() => {
                    window.open('/?pt=' + goodsId, '_blank');
                }, 300);
            },
            // 跳转到首页
            goToHome() {
                this.loading = true;
                setTimeout(() => {
                    window.location.href = '/';
                }, 300);
            },
            // 分页切换
            handlePageChange(page) {
                this.currentPage = page;
                this.loadCollectList();

                // 滚动到顶部
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            }
        }
    });
</script>

</body>

</html>