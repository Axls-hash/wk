<?php


if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 7;

$title = "分站订单 - ";

include 'header.php';
global $conf, $UserData;

// 检查分站功能是否开启
if (!isset($conf['is_sub']) || $conf['is_sub'] != '1') {
    show_msg('error', '分站功能未开启！');
    die;
}

// 检查是否是分站长
if (!login_data::isFz()) {
    show_msg('error', '权限不足！只有分站长才能查看分站订单。');
    die;
}
?>

<body>
    <div id="app">
                <div class="card-body">

                    <div>
                        <i-button @click="sousuo()" size="small" type="primary">
                            <Icon type="load-a"></Icon>
                        </i-button>
                    </div>
                    <el-table @selection-change="handleSelectionChange" height="100%" size="mini" :data="data">
                        <el-table-column width="80px" prop="id" label="编号"></el-table-column>
                        <el-table-column min-width="80px" prop="uid" label="下单用户"></el-table-column>
                        <el-table-column min-width="100px" prop="name" label="下单产品"></el-table-column>
                        <el-table-column min-width="100px" prop="price" label="支付金额"></el-table-column>
                        <el-table-column min-width="150px" label="下单时间" prop="addtime"></el-table-column>
                    </el-table>
                    <div style="padding: 20px;overflow-x: scroll;">
                        <el-pagination small background @size-change="handleSizeChange"
                            @current-change="handleCurrentChange" :page-sizes="[10, 50, 100, 500]" :current-page="page"
                            :page-size="size" layout="total,sizes, prev, pager, next, jumper" :total="total">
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
                keyword: "",
                type: "",
                modal13: false,
                data: [],
                order: {},
                show: false,
                obj: {
                    kcname: ""
                },
                page: 1,
                size: 10,
                name: "",
                total: 0,
                aid: "",
                urlData: [],
                list: [],
                multipleSelection: [],
                queryData: [],
                modal3: false,
                whereData: {}
            }
        },
        mounted() {
            this.getList();
        },
        methods: {
            handleSelectionChange(val) {
                this.multipleSelection = val;
            },

            convertToYMDHMS(dateString) {
                const date = new Date(dateString);
                const parts = [
                    date.getFullYear(),
                    String(date.getMonth() + 1).padStart(2, '0'),
                    String(date.getDate()).padStart(2, '0'),
                    String(date.getHours()).padStart(2, '0'),
                    String(date.getMinutes()).padStart(2, '0'),
                    String(date.getSeconds()).padStart(2, '0')
                ];
                return `${parts[0]}-${parts[1]}-${parts[2]} ${parts[3]}:${parts[4]}:${parts[5]}`;
            },
            datetimerangeFun() {
                this.name[0] = this.convertToYMDHMS(this.name[0]);
                this.name[1] = this.convertToYMDHMS(this.name[1]);
            },
            selectFun(e) {
                if (e) {
                    this.whereData = e;
                    this.type = e.value;
                    this.name = "";
                }
            },
            queryFun() {
                this.modal3 = true;
            },
            handleSelectionChange(val) {
                this.multipleSelection = val;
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
            sousuo(name) {
                this.page = 1;
                this.getList();
            },
            delFun(e) {
                var load = layer.load(2);
                window.req("api.php?act=delWk", {
                    id: e
                }, this).then(res => {
                    layer.close(load);
                    this.getList();
                    this.$Message.info(res.msg);
                })
            },
            fanhui() {
                window.location.href = 'index.php'
            },
            paginateData(dataSet, itemsPerPage, currentPage) {
                const startIndex = (currentPage - 1) * itemsPerPage;
                const endIndex = startIndex + itemsPerPage;
                return dataSet.slice(startIndex, endIndex);
            },
            getList() {
                var load = layer.load(2);
                window.req("api.php?act=OrderAll_fz", {
                    page: this.page,
                    size: this.size,
                    name: this.name
                }, this).then(res => {
                    layer.close(load)
                    if (res.code == 1 || (res.data && res.data.length > 0)) {
                        this.data = res.data;
                        this.total = res.count
                    } else {
                        this.data = [];
                        this.$Message.info(res.msg);
                    }
                })
            }
        }
    })
</script>
<style>
    body {
        background-color: #f0f0f0;
    }
</style>

</html>