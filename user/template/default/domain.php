<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 10;

$title = "域名配置 - ";

include 'header.php';
$SginData = login_data::SignData();

$viewData = login_data::getViewData();
global $conf, $UserData;

// 检查分站功能是否开启
if (!isset($conf['is_sub']) || $conf['is_sub'] != '1') {
    show_msg('error', '分站功能未开启！');
    die;
}

// 检查是否是分站长
$isFz = login_data::isFz();
if (!$isFz) {
    show_msg('error', '权限不足！只有分站长才能使用域名配置功能。');
    die;
}

?>


<body>
    <div id="app">
                <div v-if="'<?= $conf['is_sub'] ?>'==1 && GradeData.length >0" class="card-body">
                    <el-form label-position="top">
                        <div v-if="UserData.grade < `<?= $conf['sub_grade'] ?>`">
                            <!-- <el-alert title="等级不足" type="warning" :closable="false" show-icon
                                style="margin-bottom: 20px;">
                                可开通分站等级：{{GradeData[<?= $conf['sub_grade'] ?>-1].name}}，您当前等级：{{UserData.GradeData.name}}，请
                                <a @click="upGrade" href="javascript:void(0)">升级</a> 后开通分站！
                            </el-alert> -->
                        </div>
                        <div v-else>
                            <el-form-item label="绑定域名">
                                <i-input v-model="UserData.prefix" placeholder="请输入你的域名前缀">
                                    <i-select placeholder="域名主体" v-model="UserData.domain" slot="prepend"
                                        style="width: 150px;">
                                        <?php
                                        $domain = explode("\n", $conf['sub_domain']);
                                        foreach ($domain as $k) {
                                        ?>
                                            <i-option style="text-align: left;" value="<?= $k ?>"><?= $k ?></i-option>
                                        <?php
                                        }
                                        ?>
                                    </i-select>
                                </i-input>
                                <div style="margin-top: 10px;">
                                    <span
                                        style="color: #666;"><?= $conf['sub_price_code'] == 1 ? ($conf['sub_price'] . ' 元一次') : '免费' ?></span>
                                </div>
                                <i-button ref="sub_loading" long @click="save_sub(UserData)" type="success"
                                    style="margin-top: 10px;">保存域名配置</i-button>
                            </el-form-item>

                            <el-form-item label="推广域名">
                                <div v-if="UserData.domain != null">
                                    <i-input disabled value="<?= href2() ?>">
                                        <i-button @click="window.copyToClipboard('<?= href2() ?>')"
                                            slot="append">复制链接</i-button>
                                    </i-input>
                                    <div style="margin-top: 10px; color: #666; font-size: 14px;">
                                        <i class="el-icon-info"></i>
                                        通过该域名注册后会直接绑定下级
                                    </div>
                                </div>
                                <span v-else style="color: #f56c6c;">请先设置分站域名</span>
                            </el-form-item>
                            <div v-if="UserData.grade >= `<?= $conf['sub_grade'] ?>`">
                                <Alert v-if="'<?= $conf['dl_code'] ?>'==1" type="warning">
                                    <b>独立域名绑定（<?= $conf['dl_money'] ?>元/条）</b>
                                    <p>
                                        绑定域名<?= $conf['dl_ba'] == 1 ? '<span style="color:red"><b>需要</b></span>' : '无需' ?>备案！
                                    </p>
                                </Alert>
                                <i-button v-if="'<?= $conf['dl_code'] ?>'==1" type="success"
                                    @click="addPrimaryDomain">添加</i-button>
                                <i-button v-if="'<?= $conf['dl_code'] ?>'==1" type="primary"
                                    @click="refreshPrimaryDomain">刷新</i-button>
                                <div v-if="'<?= $conf['dl_code'] ?>'==1"
                                    style="margin-top: 15px; border: 1px solid #e8e8e8; border-radius: 6px; min-height: 200px; overflow-x: auto; background-color: #fff;">
                                    <el-table :data="UserData.primary_domain" style="width: 100%; min-height: 200px;"
                                        empty-text="暂无独立域名数据，点击添加按钮创建">
                                        <el-table-column min-width="80px" prop="id" label="编号"
                                            align="center"></el-table-column>
                                        <el-table-column min-width="180px" prop="domain" label="域名"></el-table-column>
                                        <el-table-column min-width="120px" prop="domain" label="强制SSL" align="center">
                                            <template slot-scope="scope">
                                                <el-switch @change="changeForceHttps($event,scope.row)"
                                                    v-model="scope.row.force_https" active-value="1"
                                                    inactive-value="0"></el-switch>
                                            </template>
                                        </el-table-column>
                                        <el-table-column min-width="120px" prop="domain" label="SSL状态" align="center">
                                            <template slot-scope="scope">
                                                <Tag @click.native="openSSL(scope.row)" type="border" color="blue"
                                                    v-if="scope.row.ssl == 1 && scope.row.key != null && scope.row.cert != null">
                                                    已部署</Tag>
                                                <Tag type="border" color="red"
                                                    v-else-if="scope.row.ssl == 1 && (scope.row.key == null || scope.row.cert == null)">
                                                    未部署</Tag>
                                                <Tag type="border" @click.native="openSSL(scope.row)" color="red"
                                                    v-else-if="scope.row.ssl == 0 && scope.row.key != null && scope.row.cert != null">
                                                    未开启</Tag>
                                                <Tag type="border" color="gray" v-else>
                                                    未配置</Tag>
                                            </template>
                                        </el-table-column>
                                        <el-table-column min-width="220px" label="操作" align="center">
                                            <template slot-scope="scope">
                                                <i-button v-if="scope.row.ssl == 0" type="success" size="small"
                                                    @click="openSSL(scope.row)"
                                                    style="margin-right: 5px;">开启SSL</i-button>
                                                <i-button v-if="scope.row.ssl == 1" type="warning" size="small"
                                                    @click="closeSSL(scope.row)"
                                                    style="margin-right: 5px;">关闭SSL</i-button>
                                                <i-button type="error" size="small"
                                                    @click="deleteDomain(scope.row)">删除</i-button>
                                            </template>
                                        </el-table-column>
                                    </el-table>
                                </div>
                            </div>
                        </div>
                    </el-form>
                </div>

                <!-- 如果没有分站功能的提示 -->
                <div v-if="'<?= $conf['is_sub'] ?>'!=1" class="card-body">
                    <el-alert title="功能未开放" type="info" :closable="false" show-icon>
                        系统管理员暂未开放分站功能，请联系管理员咨询。
                    </el-alert>
                </div>

                <!-- 如果没有等级的提示 -->
                <div v-if="'<?= $conf['is_sub'] ?>'==1 && GradeData.length == 0" class="card-body">
                    <el-alert title="等级未设置" type="warning" :closable="false" show-icon>
                        管理员暂未设置等级，无法使用域名配置功能。
                    </el-alert>
                </div>
        <!-- 升级等级弹窗 -->
        <Modal v-model="show2" title="升级等级" @on-ok="upGradeFun">
            <el-form label-width="100px">
                <el-form-item label="选择升级等级">
                    <el-select size="small" v-model="grade" placeholder="请选择要升级的等级！">
                        <el-option :disabled="(index+1) <= UserData.grade" :value="`${index+1}`"
                            v-for="(item,index) in GradeData" :key="index" :label="item.name">
                            {{item.name+'（￥'+window.price(item.price)+' 元）'}}</el-option>
                    </el-select>
                </el-form-item>
            </el-form>
        </Modal>

        <Modal v-model="showPrimaryDomainModal" title="添加独立域名">
            <Alert type="primary"><b>CNAME解析地址：<span style="color: #f56c6c;"><?= $conf['dl_cname'] ?></span></b></Alert>
            <el-form label-width="100px">
                <el-form-item label="域名地址">
                    <Tag type="border" color="blue">直接填写域名主体就行，如：baidu.com</Tag>
                    <br>
                    <i-input v-model="domian.domainInput" placeholder="请输入域名地址"></i-input>
                </el-form-item>
                <el-form-item label="SSL开关">
                    <el-switch v-model="domian.sslInput" active-value="1" inactive-value="0"></el-switch>
                </el-form-item>
                <el-form-item v-if="domian.sslInput == 1" label="私钥Key">
                    <i-input type="textarea" :rows="3" v-model="domian.keyInput" placeholder="请输入私钥Key"></i-input>
                </el-form-item>
                <el-form-item v-if="domian.sslInput == 1" label="证书PEM">
                    <i-input type="textarea" :rows="3" v-model="domian.pemInput" placeholder="请输入证书PEM"></i-input>
                </el-form-item>
                <el-form-item v-if="domian.sslInput == 1" label="强制SSL">
                    <Tag type="border" color="blue">开启后域名会强制从http跳转到https！</Tag>
                    <br>
                    <el-switch v-model="domian.forceSslInput" active-value="1" inactive-value="0"></el-switch>
                </el-form-item>
            </el-form>
            <div slot="footer">
                <i-button @click="showPrimaryDomainModal = false">关闭</i-button>
                <i-button ref="primaryDomainLoading" type="primary" @click="savePrimaryDomain">保存</i-button>
            </div>

        </Modal>

        <!-- SSL配置弹窗 -->
        <Modal v-model="showSSLModal" title="SSL证书配置" width="600">
            <el-form label-width="100px">
                <el-form-item label="域名">
                    <i-input v-model="sslConfig.domain" disabled></i-input>
                </el-form-item>
                <el-form-item label="私钥Key" required>
                    <i-input type="textarea" :rows="5" v-model="sslConfig.key" placeholder="请输入SSL私钥Key内容"></i-input>
                </el-form-item>
                <el-form-item label="证书PEM" required>
                    <i-input type="textarea" :rows="5" v-model="sslConfig.cert" placeholder="请输入SSL证书PEM内容"></i-input>
                </el-form-item>
            </el-form>
            <div slot="footer">
                <i-button @click="showSSLModal = false">取消</i-button>
                <i-button ref="sslConfigLoading" type="primary" @click="saveSSLConfig">确认开启</i-button>
            </div>
        </Modal>

    </div>
</body>

<script>
    new Vue({
        el: '#app',
        data() {
            return {
                showPrimaryDomainModal: false,
                showSSLModal: false,
                grade: "",
                UserData: {
                    sub_data: {}
                },
                domian: {},
                sslConfig: {
                    domain: '',
                    key: '',
                    cert: ''
                },
                GradeData: [],
                show2: false,
                showDomainModal: false,
                currentDomain: {},
                serverIP: "<?= (isset($_SERVER['SERVER_ADDR']) ? $_SERVER['SERVER_ADDR'] : '127.0.0.1') ?>",
                cnameTarget: "<?= (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'your-domain.com') ?>"
            }
        },
        mounted() {
            this.getUserData();
            this.getGradeData();
        },
        methods: {
            changeForceHttps(e, row) {
                var load = layer.load(2);
                window.req("api.php?act=save_force_https", {
                    domain: row.domain,
                    force_https: e
                }, this).then(res => {
                    layer.close(load);
                    if (res.code == 1) {
                        this.getUserData();
                        this.$Message.success(res.msg);
                    } else {
                        this.$Message.error(res.msg);
                    }
                })
            },
            refreshPrimaryDomain() {
                this.getUserData();
            },
            savePrimaryDomain() {
                this.$refs['primaryDomainLoading'].loading = true;
                window.req("api.php?act=savePrimaryDomain", this.domian, this).then(res => {
                    this.$refs['primaryDomainLoading'].loading = false;
                    if (res.code == 1) {
                        layer.open({
                            content: res.msg,
                            icon: 1,
                            title: '提示',
                            time: 2000,
                            yes: () => {
                                window.location.reload();
                            }
                        });
                    } else {
                        layer.open({
                            content: res.msg,
                            icon: 2,
                            title: '提示',
                            time: 2000
                        });
                    }
                })
            },
            setAlert() {
                window.req("api.php?act=setAlert", this.UserData.sub_data, this).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            save_goods_price() {
                this.$refs['price_loading'].loading = true;
                window.req("api.php?act=save_goods_price", this.UserData.sub_data, this).then(res => {
                    this.$refs['price_loading'].loading = false;
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            save_sub(e) {
                this.$refs['sub_loading'].loading = true;
                window.req("api.php?act=save_sub", e, this).then(res => {
                    this.$refs['sub_loading'].loading = false;
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            upGradeFun() {
                window.req("api.php?act=upGrade", {
                    grade: this.grade
                }, this).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            upGrade() {
                if (this.UserData.grade >= this.GradeData.length) {
                    this.$Message.info("已经是最高等级了");
                    return;
                }
                this.show2 = true;
            },
            getGradeData() {
                window.req("api.php?act=getGrade", {}, this).then(res => {
                    if (res.code == 1) {
                        this.GradeData = res.data;
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            getUserData() {
                window.req("api.php?act=UserData", {}, this).then(res => {
                    if (res.code == 1) {
                        this.UserData = res.data;
                    } else if (res.code == -2) {
                        window.location.href = "login.php";
                    } else {
                        this.$Message.error(res.msg);
                    }
                })
            },
            // 显示域名详情弹窗
            showDomainInfo(domain) {
                this.currentDomain = {
                    domain: domain.domain,
                    status: domain.status || 'pending',
                    icp_status: domain.icp_status || '未备案',
                    icp_number: domain.icp_number || ''
                };
                this.showDomainModal = true;
            },
            // 添加独立域名
            addPrimaryDomain() {
                this.showPrimaryDomainModal = true;
            },
            // 删除域名
            deleteDomain(domain) {
                this.$Modal.confirm({
                    title: '确认删除',
                    content: `确定要删除域名 "${domain.domain}" 吗？此操作不可恢复。`,
                    onOk: () => {
                        window.req("api.php?act=deletePrimaryDomain", {
                            domain: domain.domain
                        }, this).then(res => {
                            if (res.code == 1) {
                                this.$Message.success(res.msg);
                                this.getUserData();
                            } else {
                                this.$Message.error(res.msg);
                            }
                        });
                    }
                });
            },
            // 复制域名配置信息
            copyDomainInfo() {
                const configInfo = `
域名配置信息：
域名：${this.currentDomain.domain}
服务器IP：${this.serverIP}
CNAME目标：${this.cnameTarget}

DNS解析配置：
A记录：
- 主机记录：@ 或 www
- 记录值：${this.serverIP}
- TTL：600

CNAME记录：
- 主机记录：@ 或 www  
- 记录值：${this.cnameTarget}
- TTL：600

备案信息：
备案状态：${this.currentDomain.icp_status}
${this.currentDomain.icp_number ? '备案号：' + this.currentDomain.icp_number : ''}

注意事项：
1. 使用国内服务器必须完成ICP备案
2. DNS解析通常5-30分钟内生效
3. SSL证书会自动申请
                `.trim();

                if (navigator.clipboard) {
                    navigator.clipboard.writeText(configInfo).then(() => {
                        this.$Message.success('配置信息已复制到剪贴板');
                    }).catch(() => {
                        this.fallbackCopyTextToClipboard(configInfo);
                    });
                } else {
                    this.fallbackCopyTextToClipboard(configInfo);
                }
            },
            // 备用复制方法
            fallbackCopyTextToClipboard(text) {
                const textArea = document.createElement("textarea");
                textArea.value = text;
                textArea.style.position = "fixed";
                textArea.style.left = "-999999px";
                textArea.style.top = "-999999px";
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();

                try {
                    document.execCommand('copy');
                    this.$Message.success('配置信息已复制到剪贴板');
                } catch (err) {
                    this.$Message.error('复制失败，请手动复制');
                }

                document.body.removeChild(textArea);
            },
            // 开启SSL
            openSSL(domain) {
                // 重置SSL配置数据
                this.sslConfig = {
                    domain: domain.domain,
                    key: domain.key || '',
                    cert: domain.cert || ''
                };
                this.showSSLModal = true;
            },
            // 保存SSL配置
            saveSSLConfig() {
                if (!this.sslConfig.key || !this.sslConfig.cert) {
                    this.$Message.error('请填写完整的SSL私钥和证书');
                    return;
                }

                this.$refs['sslConfigLoading'].loading = true;
                const params = {
                    domain: this.sslConfig.domain,
                    key: this.sslConfig.key,
                    cert: this.sslConfig.cert
                };

                window.req("api.php?act=kaiqi_ssl", params, this).then(res => {
                    this.$refs['sslConfigLoading'].loading = false;
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.showSSLModal = false;
                        this.getUserData(); // 刷新数据
                    } else {
                        this.$Message.error(res.msg);
                    }
                }).catch(err => {
                    this.$refs['sslConfigLoading'].loading = false;
                    this.$Message.error('请求失败，请重试');
                });
            },
            // 关闭SSL
            closeSSL(domain) {
                this.$Modal.confirm({
                    title: '确认关闭SSL',
                    content: `确定要关闭域名 "${domain.domain}" 的SSL吗？关闭后将无法使用HTTPS访问。`,
                    onOk: () => {
                        const params = {
                            domain: domain.domain
                        };

                        window.req("api.php?act=guanbi_ssl", params, this).then(res => {
                            if (res.code == 1) {
                                this.$Message.success(res.msg);
                                this.getUserData(); // 刷新数据
                            } else {
                                this.$Message.error(res.msg);
                            }
                        }).catch(err => {
                            this.$Message.error('请求失败，请重试');
                        });
                    }
                });
            }
        }
    })
</script>