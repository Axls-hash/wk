<?php


if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 100;

$title = "用户提现 - ";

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
                        <i-button icon="plus-round" @click="openWithdrawModal" size="small" type="success">
                            申请提现
                        </i-button>

                    </div>


                    <el-table @selection-change="handleSelectionChange" height="100%" size="mini" :data="data">

                        <el-table-column width="80px" prop="id" label="编号"></el-table-column>
                        <el-table-column min-width="80px" prop="name" label="收款人"></el-table-column>
                        <el-table-column min-width="80px" prop="username" label="收款账号"></el-table-column>
                        <el-table-column min-width="80px" label="收款类型">
                            <template slot-scope="scope">
                                <Tag :color="scope.row.type==1?'blue':'green'">{{scope.row.type==1?'支付宝':'微信'}}
                                </Tag>

                            </template>
                        </el-table-column>
                        <el-table-column min-width="100px" label="收款图">
                            <template slot-scope="e">
                                <el-image fit="contain" style="width: 80px; height: 90px" :src="e.row.image"
                                    :preview-src-list="[e.row.image]">
                                </el-image>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="80px" prop="money" label="提现金额">
                            <template slot-scope="e">
                                ￥{{window.price(e.row.money)}}
                            </template>
                        </el-table-column>
                        <el-table-column min-width="80px" prop="price" label="实际到账">
                            <template slot-scope="e">
                                ￥{{window.price(e.row.price)}}
                            </template>
                        </el-table-column>
                        <el-table-column min-width="110px" prop="price" label="审核状态">
                            <template slot-scope="e">
                                <Tag type="border" :color="code[e.row.code].type">
                                    <Icon :type="code[e.row.code].icon"></Icon> {{code[e.row.code].text}}
                                </Tag>
                                <Icon type="help-circled" v-if="e.row.code == 2" @click="yuanyin(e.row)">
                                </Icon>
                            </template>
                        </el-table-column>
                        <el-table-column min-width="150px" label="提交时间" prop="addtime"></el-table-column>
                        <el-table-column min-width="150px" label="处理时间" prop="endtime"></el-table-column>
                    </el-table>
                    <div style="padding: 20px;overflow-x: scroll;">
                        <el-pagination small background @size-change="handleSizeChange"
                            @current-change="handleCurrentChange" :page-sizes="[10, 50, 100, 500]" :current-page="page"
                            :page-size="size" layout="total,sizes, prev, pager, next, jumper" :total="total">
                        </el-pagination>
                    </div>
                </div>
            </div>


            <Modal @on-ok="tixianFun" v-model="show" title="申请提现" :mask-closable="false">
                <el-form label-width="100px" label-position="left">
                    <el-form-item label="收款人姓名">
                        <i-input v-model="tixian.name" placeholder="请输入收款人姓名"></i-input>
                    </el-form-item>
                    <el-form-item label="收款人账号">
                        <i-input v-model="tixian.username" placeholder="请输入收款人账号"></i-input>
                    </el-form-item>
                    <el-form-item label="收款方式">
                        <Radio-Group v-model="tixian.type">
                            <Radio :label="1" :value="1" :disabled="!availableTypes.includes(1)">支付宝<span v-if="!availableTypes.includes(1)" style="color: #f56c6c; margin-left: 5px;">(已禁用)</span></Radio>
                            <Radio :label="2" :value="2" :disabled="!availableTypes.includes(2)">微信<span v-if="!availableTypes.includes(2)" style="color: #f56c6c; margin-left: 5px;">(已禁用)</span></Radio>
                            <Radio :label="3" :value="3" :disabled="!availableTypes.includes(3)">QQ支付<span v-if="!availableTypes.includes(3)" style="color: #f56c6c; margin-left: 5px;">(已禁用)</span></Radio>
                        </Radio-Group>
                        <div style="margin-top: 5px; color: #909399; font-size: 12px;" v-if="availableTypes.length === 0">
                            提示：当前分站暂无可用提现方式
                        </div>
                    </el-form-item>
                    <el-form-item label="收款二维码">
                        <van-uploader
                            v-model="fileList"
                            :max-count="1"
                            :after-read="afterRead"
                            :before-delete="beforeDelete"
                            accept="image/*"
                            :max-size="5 * 1024 * 1024"
                            @oversize="onOversize"
                            @click-preview="previewImage"></van-uploader>
                        <div style="margin-top: 8px; color: #909399; font-size: 12px;">
                            支持 PNG/JPG/GIF 格式，大小不超过5MB
                        </div>
                    </el-form-item>
                    <el-form-item label="提现手续费">
                        <i-input disabled value="<?= $conf['tx_fee'] ?> %" placeholder="提现手续费"></i-input>
                    </el-form-item>
                    <el-form-item label="提现金额">
                        <i-input type="number" v-model="tixian.money" placeholder="请输入提现金额">
                            <span slot="prepend">
                                {{window.price(<?= $UserData['money'] ?>)}}
                            </span>
                        </i-input>
                    </el-form-item>
                </el-form>
            </Modal>
        </div>
</body>
<script>
    // 注册 Vant 组件
    Vue.use(vant);
    
    new Vue({
        el: '#app',
        data() {
            return {
                tixian: {
                    image: ''
                },
                fileList: [], // Vant Uploader 文件列表
                keyword: "",
                type: "",
                modal13: false,
                data: [],
                order: {},
                show: false,
                obj: {
                    kcname: ""
                },
                code: {
                    0: {
                        text: "待处理",
                        type: "default",
                        icon: "information-circled"
                    },
                    1: {
                        text: "已通过",
                        type: "green",
                        icon: "checkmark-circled"
                    },
                    2: {
                        text: "驳回",
                        type: "red",
                        icon: "close-circled"
                    }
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
                whereData: {},
                availableTypes: [1, 2, 3] // 可用的提现方式：[1=支付宝, 2=微信, 3=QQ支付]
            }
        },
        mounted() {
            this.getList();
        },
        methods: {
            // Vant Uploader 上传文件后回调
            afterRead(file) {
                // 显示加载提示
                const loading = this.$toast.loading({
                    message: '上传中...',
                    forbidClick: true,
                    duration: 0
                });

                // 创建表单数据
                const formData = new FormData();
                formData.append('file', file.file);
                formData.append('relative', '1');

                // 使用原生 fetch 上传
                fetch('/user/api.php?act=image_up', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(res => {
                    loading.clear();
                    if (res.code === 0 && res.SrcArr && res.SrcArr.length > 0) {
                        const imagePath = res.SrcArr[0];
                        this.$set(this.tixian, 'image', imagePath);
                        this.$toast.success('上传成功！');
                        
                        // 保存到用户表
                        window.req("api.php?act=saveCollectionDiagram", {
                            image: imagePath
                        }, this).then(res => {
                            if (res.code == 1) {
                                console.log('收款二维码已保存到用户表');
                            }
                        }).catch(err => {
                            console.error('保存收款二维码失败：', err);
                        });
                    } else {
                        this.$toast.fail(res.msg || '上传失败！');
                        this.fileList = [];
                    }
                })
                .catch(err => {
                    loading.clear();
                    this.$toast.fail('上传失败，请重试！');
                    this.fileList = [];
                    console.error('上传错误：', err);
                });
            },
            // 删除文件前回调
            beforeDelete(file) {
                return new Promise((resolve, reject) => {
                    this.$dialog.confirm({
                        title: '提示',
                        message: '确定要删除收款二维码吗？',
                    })
                    .then(() => {
                        // 用户点击确定，清空图片并允许删除
                        this.$set(this.tixian, 'image', '');
                        this.$toast.success('已删除');
                        resolve(true);
                    })
                    .catch(() => {
                        // 用户点击取消，拒绝删除
                        reject();
                    });
                });
            },
            // 文件大小超出限制
            onOversize(file) {
                this.$toast.fail('图片大小不能超过5MB！');
            },
            // 预览图片
            previewImage(file) {
                // 使用 Vant 的 ImagePreview 组件
                vant.ImagePreview({
                    images: [file.url || file.content],
                    closeable: true,
                    closeIconPosition: 'top-right'
                });
            },
            openWithdrawModal() {
                // 打开提现弹窗时，初始化表单
                this.tixian = {
                    name: '',
                    username: '',
                    type: 1,
                    money: '',
                    image: ''
                };
                this.fileList = [];
                this.show = true;
                
                // 获取用户信息，加载已保存的收款二维码
                window.req("api.php?act=UserData", {}, this).then(res => {
                    if (res.code == 1 && res.data && res.data.collection_diagram) {
                        this.$set(this.tixian, 'image', res.data.collection_diagram);
                        // 将已保存的图片加载到 Vant Uploader
                        this.fileList = [{
                            url: res.data.collection_diagram,
                            isImage: true
                        }];
                    }
                }).catch(err => {
                    console.error('加载用户信息失败：', err);
                });
            },
            yuanyin(e) {
                layer.open({
                    title: '驳回原因',
                    content: e.msg
                })
            },
            tixianFun() {
                if (!this.tixian.image) {
                    this.$toast.fail('请上传收款二维码！');
                    return;
                }
                var load = layer.load(2);
                window.req("api.php?act=tixian", this.tixian, this).then(res => {
                    layer.close(load);
                    this.getList();
                    this.show = false;
                    this.$Message.info(res.msg);
                    // 清空表单
                    this.tixian = {
                        name: '',
                        username: '',
                        type: 1,
                        money: '',
                        image: ''
                    };
                    this.fileList = [];
                })
            },
            handleSelectionChange(val) {
                this.multipleSelection = val;
            },
            deleteFun(e) {
                this.$Modal.confirm({
                    title: '提示',
                    content: '<p>确定要删除选中的数据吗？</p>',
                    onOk: () => {
                        let ids = [];
                        window.req(" api.php?act=pldelete_log", {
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
                window.req("api.php?act=getTx", {
                    page: this.page,
                    size: this.size
                }, this).then(res => {
                    layer.close(load)
                    if (res.code == 1) {
                        this.data = res.data;
                        this.total = res.count;
                        // 更新可用的提现方式
                        if (res.available_types && Array.isArray(res.available_types)) {
                            this.availableTypes = res.available_types;
                        } else {
                            // 如果没有返回，默认全部可用
                            this.availableTypes = [1, 2, 3];
                        }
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