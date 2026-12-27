<?php
require_once __DIR__ . '/app/bootstrap.php';
include_once APP_ROOT . '/fun.ajax.php';
?>

<!doctype html>
<html>

<head>
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta charset="utf-8">
    <title>
        <?= $conf['title'] ?>
    </title>
    <link href="/admin\assets\css\element.index.min.css" type="text/css" rel="stylesheet" />
    <link href="/admin\assets\css\layui.css" type="text/css" rel="stylesheet" />
    <link href="/admin\assets\css\iview.css" type="text/css" rel="stylesheet" />
    <link href="/admin\assets\css\vant.css" type="text/css" rel="stylesheet" />
</head>

<body>
    <div id="app">
        <div class="layui-row" style="opacity:<?= $conf['opacity'] ?>;">
            <div style="position: absolute;transform: translate(-50%, 0%);left: 50%"
                class="layui-col-xs11 layui-col-sm8 layui-col-md6">
                <br>
                <el-card style="margin-bottom: 50px;" shadow="never">
                    <div slot="header" class="clearfix" style="font-size: 18px;text-align: center;">
                        <span>
                            <?= $conf['title'] ?>
                        </span>
                    </div>
                    <Alert show-icon closable>
                        支付回调验证中……
                    </Alert>

                    <div :element-loading-text="html" v-loading="loading" style="width: 100%;height: 300px;">
                    </div>
                </el-card>
            </div>
        </div>
    </div>
</body>
<script src="/admin/assets/js/vue.min.js"></script>
<script src="/admin\assets\js\element.index.min.js" type="application/javascript"></script>
<script src="/admin\assets\js\jquery.min.js" type="application/javascript"></script>
<script src="/admin\assets\js\layui.min.js" type="application/javascript"></script>
<script src="/admin\assets\js\iview.min.js" type="application/javascript"></script>
<script src="/admin/assets/js/ajax.js?v=<?= date('Y-m-d') ?>&t=4.9.3"></script>
<script src="/admin\assets\js\vant.min.js" type="application/javascript"></script>
<script>
    new Vue({
        el: '#app',
        data() {
            return {
                loading: false,
                html: "检测中……",
                load: false
            }
        },
        mounted() {
            this.getPay();
        },
        methods: {
            getOrder: async function() {
                try {
                    const response = await $.post("api.php?act=getPay", {
                        out_trade_no: "<?= $_GET['out_trade_no']  ?>",
                        type: "<?= $_GET['type']  ?>"
                    });

                    this.html = response.msg;

                    if (response.code === 1) {
                        clearInterval(this.load);
                        this.loading = false;
                        try {
                            if (window.opener) {
                                window.opener.postMessage({ type: 'epay_pay_return', status: 'paid' }, '*');
                            }
                        } catch (e) {}

                        <?php if ($_GET['type'] == 2): ?>
                            this.$Modal.success({
                                title: '充值成功',
                                okText: '我知道了',
                                content: '您的充值已经成功到账',
                                onOk: () => {
                                    window.location.href = '/?p=user';
                                }
                            });
                        <?php else: ?>
                            this.$Modal.success({
                                title: '支付成功',
                                okText: '查询订单',
                                content: '您的订单已经支付成功，可点击下方按钮查询订单详情',
                                onOk: () => {
                                    window.location.href = '/?p=order'
                                }
                            });
                        <?php endif; ?>
                        return;
                    }

                    if (response.code === 3) {
                        clearInterval(this.load);
                        this.loading = false;
                        this.$Modal.warning({
                            title: '检测结果',
                            okText: '好的',
                            content: response.msg,
                            onOk: () => {
                                window.location.href = "<?= $conf['successUrl'] ?>"
                            }
                        });
                        return;
                    }
                    await new Promise(resolve => setTimeout(resolve, 3000));
                    this.getOrder();

                } catch (error) {
                    console.error('请求失败:', error);
                    await new Promise(resolve => setTimeout(resolve, 3000));
                    this.getOrder();
                }
            },
            getPay() {
                this.loading = true;
                this.getOrder()
            }
        }
    })
</script>
<style>
    body {
        background-color: #e4e4e7;
    }
</style>

</html>