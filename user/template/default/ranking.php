<?php


if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 6;

$title = "消费排行 - ";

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
                    <div>
                        <i-button @click="sousuo()" size="small" type="primary">
                            <Icon type="load-a"></Icon>
                        </i-button>
                    </div>
                    <el-table @selection-change="handleSelectionChange" height="100%" size="mini" :data="data">
                        <el-table-column type="index" min-width="50px"> </el-table-column>
                        <el-table-column min-width="80px" prop="uid" label="用户编号"></el-table-column>
                        <el-table-column min-width="80px" prop="grade" label="用户等级"></el-table-column>
                        <el-table-column min-width="80px" prop="value" label="消费金额">
                            <template slot-scope="scope">
                                ￥{{window.price(scope.row.value)}}
                            </template>
                        </el-table-column>
                    </el-table>
                    <div style="padding: 20px;overflow-x: scroll;">
                        <el-pagination small background @size-change="handleSizeChange"
                            @current-change="handleCurrentChange" :page-sizes="[10, 50, 100, 500]" :current-page="page"
                            :page-size="size" layout="total,sizes, prev, pager, next, jumper" :total="total">
                        </el-pagination>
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
                keyword: "",
                where: [{
                    type: "select",
                    label: "类型",
                    value: "type",
                    where: [{
                        value: "异步订单验证",
                        label: "异步订单验证"
                    }, {
                        value: "同步订单验证",
                        label: "同步订单验证"
                    }, {
                        value: "订单交单",
                        label: "订单交单"
                    }, {
                        value: "用户补单",
                        label: "用户补单"
                    }]
                }, {
                    type: "input",
                    label: "请求链接",
                    value: "url[~]"
                }, {
                    type: "input",
                    label: "请求头部",
                    value: "header[~]"
                }, {
                    type: "input",
                    label: "请求内容",
                    value: "post[~]"
                }, {
                    type: "input",
                    label: "响应内容",
                    value: "resp[~]"
                }, {
                    type: "datetimerange",
                    label: "记录时间",
                    value: "addtime"
                }],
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
            deleteFun(e) {
                this.$Modal.confirm({
                    title: '提示',
                    content: '<p>确定要删除选中的数据吗？</p>',
                    onOk: () => {
                        let ids = [];
                        window.req("api.php?act=pldelete_log", {
                            id: e.id
                        }, this).then(res => {
                            if (res.code == 1) {
                                this.$Message.success(res.msg);
                                this.getList();
                            } else {
                                this.$Message.error(res.msg);
                            }
                        });
                    }
                });
            },
            pldeleteFun() {
                if (this.multipleSelection.length == 0) {
                    this.$Message.error("请选择要删除的数据");
                    return;
                }
                this.$Modal.confirm({
                    title: '提示',
                    content: '<p>确定要删除选中的数据吗？</p>',
                    onOk: () => {
                        let ids = [];
                        this.multipleSelection.forEach(item => {
                            ids.push(item.id);
                        });
                        window.req("api.php?act=pldelete_log", {
                            id: ids
                        }, this).then(res => {
                            if (res.code == 1) {
                                this.$Message.success(res.msg);
                                this.getList();
                            } else {
                                this.$Message.error(res.msg);
                            }
                        });
                    }
                });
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
            jiaodan(e) {
                this.order = JSON.parse(JSON.stringify(e));
                if (e.post != null && e.post != "") {
                    this.order.post = JSON.stringify(JSON.parse(e.post), null, "\t");
                } else {
                    this.order.post = "空";
                }
                if (e.header != null && e.header1 != "") {
                    this.order.header = JSON.stringify(JSON.parse(e.header), null, "\t");
                } else {
                    this.order.header = "空";
                }

                var resp = "";
                try {
                    resp = JSON.stringify(JSON.parse(e.resp), null, "\t");
                } catch (error) {
                    resp = e.resp;
                }
                this.order.resp = resp;



                this.modal13 = true;
            },
            openWk(e) {
                window.req("api.php?act=getWkData", e, this).then(res => {
                    if (res.code == 1) {
                        this.modal13 = true;
                        this.obj = res.data;
                    }
                    this.$Message.info(res.msg);
                })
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
                window.req("api.php?act=ConsumerRanking", {
                    page: this.page,
                    size: this.size,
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