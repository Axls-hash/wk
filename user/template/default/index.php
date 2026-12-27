<?php


if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 1;

$title = "后台首页 - ";

include 'header.php';
$SginData = login_data::SignData();

$viewData = login_data::getViewData();
global $conf, $UserData;
$subEnabled = is_sub_enabled();



$conf['recharge_type'] = json_decode($conf['recharge_type'], true);

?>
<style>
    canvas {
        max-width: 100%;
        height: auto;
    }

    .card {
        width: 100%;
    }

    .card p {
        margin: 5px 0;
        color: var(--up-fg-secondary, #666);
    }

    .icon {
        margin-right: 5px;
    }

    .divider {
        margin: 10px 0;
        border-top: 1px solid #ddd;
    }

    .demo-carousel {
        padding: 1em;
        place-items: center;
        height: 100%;
        font-size: 15px;
        font-weight: 600;
        width: 100%;
    }

    .el-carousel__item h3 {
        color: #475669;
        font-size: 18px;
        opacity: 0.75;
        line-height: 300px;
        margin: 0;
    }

    .el-carousel__item {
        border-radius: 5px;
        background-color: #E4E7ED;
    }

    .user-profile {
        display: flex;
        align-items: flex-start;
        gap: 20px;
        padding: 10px 0;
    }

    .user-avatar-box {
        position: relative;
        width: 90px;
        height: 90px;
        flex-shrink: 0;
        border-radius: 8px;
        overflow: hidden;
        cursor: pointer;
        background: var(--up-elevated, #fafafa);
        border: 1px solid var(--up-border, #f0f0f0);
    }

    .user-avatar {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border-radius: 0;
        box-shadow: none;
    }

    .user-avatar-mask {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        background: rgba(28, 33, 40, 0.55);
        color: #cdd9e5;
        font-size: 12px;
        font-weight: 500;
        opacity: 0;
        transition: opacity 0.2s;
        pointer-events: none;
    }

    .user-avatar-box:hover .user-avatar-mask,
    .user-avatar-box:focus-visible .user-avatar-mask {
        opacity: 1;
    }

    .user-avatar-mask svg {
        width: 14px;
        height: 14px;
    }

    @media (max-width: 768px) {
        .user-avatar-mask {
            opacity: 1;
            align-items: flex-end;
            padding-bottom: 6px;
            background: linear-gradient(transparent, rgba(28, 33, 40, 0.62));
        }
    }

    .user-info {
        flex: 1;
    }

    .info-item {
        display: grid;
        grid-template-columns: 0.5fr 2fr;
        align-items: center;
        gap: 10px;
        margin: 10px 0;
    }

    .ivu-input-group-large .ivu-input,
    .ivu-input-group-large>.ivu-input-group-append,
    .ivu-input-group-large>.ivu-input-group-prepend {
        padding: 0px
    }

    .info-label {
        color: #666;
        text-align: left;
        white-space: nowrap;
        padding-right: 10px;
        position: relative;
    }

    /* 充值活动规则样式 - 与整体风格保持一致 */
    .charge-activity-container {
        margin-bottom: 15px;
        padding: 15px;
    }

    .charge-activity-title {
        color: #333;
        font-weight: 500;
        font-size: 14px;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e8eaec;
        display: flex;
        align-items: center;
    }

    .charge-activity-title .ivu-icon {
        color: #ff9900;
        margin-right: 5px;
    }

    .charge-activity-rules {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
        gap: 10px;
        margin-bottom: 15px;
    }

    .charge-activity-rule {
        border-radius: 6px;
        padding: 10px 8px;
        text-align: center;
        font-size: 12px;
        color: #666;
        cursor: pointer;
        transition: all 0.3s ease;
        background: #f8f9fa;
        border: 1px solid #e8eaec;
        position: relative;
    }

    .charge-activity-rule:hover {
        border-color: #2d8cf0;
        background: #f0f7ff;
        color: #2d8cf0;
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(45, 140, 240, 0.15);
    }

    .charge-activity-rule.active {
        background: #2d8cf0;
        border-color: #2d8cf0;
        color: white;
        box-shadow: 0 2px 8px rgba(45, 140, 240, 0.3);
    }

    .charge-activity-rule .charge-amount {
        font-weight: 500;
        font-size: 13px;
    }

    .charge-activity-rule .gift-amount {
        margin-top: 3px;
        font-size: 11px;
        color: #ff9900;
    }

    .charge-activity-rule.active .gift-amount {
        color: #ffd700;
    }

    .charge-activity-reward {
        padding: 10px;
        background: #f0f7ff;
        border: 1px solid #d6e9ff;
        border-radius: 6px;
        color: #2d8cf0;
        font-size: 13px;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .charge-activity-reward .ivu-icon {
        color: #19be6b;
        margin-right: 5px;
    }

    /* 快捷充值金额按钮样式 */
    .quick-amount-btn {
        border-radius: 6px;
        padding: 10px 8px;
        text-align: center;
        font-size: 13px;
        font-weight: 500;
        color: #666;
        cursor: pointer;
        transition: all 0.3s ease;
        background: #f8f9fa;
        border: 1px solid #e8eaec;
    }

    .quick-amount-btn:hover {
        border-color: #2d8cf0;
        background: #f0f7ff;
        color: #2d8cf0;
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(45, 140, 240, 0.15);
    }

    .quick-amount-btn.active {
        background: #2d8cf0;
        border-color: #2d8cf0;
        color: white;
        box-shadow: 0 2px 8px rgba(45, 140, 240, 0.3);
    }

    /* 移动端优化 */
    @media (max-width: 768px) {
        .charge-activity-container {
            padding: 12px;
        }

        .charge-activity-rules {
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
        }

        .charge-activity-rule {
            padding: 8px 6px;
            font-size: 11px;
        }

        .charge-activity-title {
            font-size: 13px;
            margin-bottom: 12px;
        }

        .quick-amount-btn {
            padding: 8px 6px;
            font-size: 12px;
        }
    }
</style>
<script src="/admin/assets/js/echarts.min.js" type="application/javascript"></script>

<body>
    <div id="app">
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

        <div class="layui-row up-home-grid">
            <div class="layui-col-md4 up-home-side">

                <div class="card">
                    <div>
                        <span style="font-size: 20px;font-weight: 500;">我的信息
                            <!-- <?php
                                    if (!empty($UserData['GradeData'])) {
                                    ?>
                            <el-tag
                                @click="layer.open({'title':'等级介绍','content':'结算时总价优惠：<?= $UserData['GradeData']['value'] ?>%'})"
                                type="success" size="mini" style="font-size: 11px;">
                                <?= $UserData['GradeData']['name'] ?>
                            </el-tag>
                            <?php
                                    } else {
                            ?>

                            <i-button size="small" type="error" @click="layer.msg('管理员暂未设置等级')">暂无等级</i-button>
                            <?php
                                    }
                            ?> -->
                        </span>
                        <Icon @click="show = true" style="float: right;margin-right: 20px;line-height: 30px;" size="22"
                            type="gear-a"></Icon>
                    </div>
                    <div class="divider"></div>
                    <div class="user-profile">
                        <div class="user-avatar-box" role="button" tabindex="0" title="点击更换头像"
                            @click="$refs.avatarInput.click()"
                            @keyup.enter="$refs.avatarInput.click()">
                            <img class="user-avatar" :src="avatarUrl"
                                src="<?= htmlspecialchars(user_avatar_url($UserData), ENT_QUOTES, 'UTF-8') ?>"
                                alt="用户头像" />
                            <span class="user-avatar-mask">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                    <circle cx="12" cy="13" r="4"/>
                                </svg>
                                更换
                            </span>
                            <input ref="avatarInput" type="file" accept="image/png,image/jpeg,image/gif,image/webp"
                                style="display:none" @change="onAvatarChange">
                        </div>
                        <div class="user-info">
                            <p class="info-item">
                                <span class="info-label">登录账户</span>
                                <?= htmlspecialchars($UserData['username'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="info-item">
                                <span class="info-label">联系 Q Q</span>
                                <?= htmlspecialchars($UserData['qq'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="info-item">
                                <span class="info-label">微信通知</span>
                                <?= empty($UserData['wx']) ? '<span class="status-unset">未设置</span>' : '<span class="status-set">已设置</span>' ?>
                            </p>
                            <p class="info-item">
                                <span class="info-label">账户余额</span>
                                <span>{{window.price(UserData.money)}} 元 [ <a href="javascript:void(0)"
                                        @click="modal2 = true">充值</a> <a href="javascript:void(0)"
                                        @click="window.location.href='/user/?mod=withdraw'">提现</a> ]</span>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <span style="font-size: 20px;font-weight: 500;">其他信息</span>
                    <div class="divider"></div>
                    <el-form label-position="left" label-width="70px">
                        <el-form-item label="我的等级">
                            <el-tag type="success" size="mini">{{UserData.GradeData?UserData.GradeData.name:'无等级'}}
                                <span v-if="UserData.GradeData">(消费-{{UserData.GradeData.value}}%)</span>
                            </el-tag>
                            <span style="margin-left: 10px;" v-if="UserData.grade < GradeData.length">
                                <Icon @click="upGrade" type="eject"></Icon>
                            </span>
                        </el-form-item>
                        <el-form-item label="上级编号">
                            <i-input :value="UserData.up?UserData.up:'顶级用户'" disabled placeholder="上级编号">
                                <i-button @click="window.copyToClipboard(UserData.up)" slot="prepend">复制</i-button>
                            </i-input>
                        </el-form-item>
                        <el-form-item label="用户编号">
                            <i-input v-model="UserData.id" disabled placeholder="用户编号">
                                <i-button @click="window.copyToClipboard(UserData.id)" slot="prepend">复制</i-button>
                            </i-input>
                        </el-form-item>
                        <el-form-item label="对接密钥">
                            <i-input v-model="UserData.keys" disabled placeholder="对接密钥">
                                <i-button @click="window.copyToClipboard(UserData.keys)" slot="prepend">复制</i-button>
                                <i-button @click="add_token" slot="append">重置</i-button>
                            </i-input>
                        </el-form-item>
                        <el-form-item error="修改后输入框失焦后自动保存！" label="白名单IP">
                            <i-input @on-blur="SetUserData" type="textarea" autosize v-model="UserData.ip"
                                placeholder="白名单IP，一行一个，不填不过滤！"></i-input>
                        </el-form-item>
                    </el-form>
                </div>
                <?php if ($subEnabled) { ?>
                <div class="card">
                    <el-form label-position="top">
                        <span style="font-size: 20px;font-weight: 500;">分站配置</span>
                        <div class="divider"></div>
                        <div v-if="UserData.grade < `<?= intval($conf['sub_grade']) ?>`">
                            可开通分站等级：{{GradeData[<?= intval($conf['sub_grade']) ?>-1] ? GradeData[<?= intval($conf['sub_grade']) ?>-1].name : ''}}，您当前等级：{{UserData.GradeData.name}}，请
                            <a @click="upGrade" href="javascript:void(0)">升级</a> 后开通分站！
                        </div>
                        <div v-else>
                            <el-form-item label="开通分站">
                                <div v-if="UserData.prefix && UserData.domain">
                                    已绑定 {{UserData.prefix}}.{{UserData.domain}}
                                    <el-button type="primary" size="small" style="margin-left:8px"
                                        @click="window.location.href='/user?mod=domain'">管理域名</el-button>
                                </div>
                                <div v-else>
                                    达到开通等级后，绑定域名即可开通分站
                                    <el-button type="primary" size="small" style="margin-left:8px"
                                        @click="window.location.href='/user?mod=domain'">去开通</el-button>
                                </div>
                            </el-form-item>

                            <el-form-item label="网站标题">
                                <i-input placeholder="请输入网站标题" v-model="UserData.sub_data.title">
                                    <i-button @click="setAlert" slot="append">保存</i-button>
                                </i-input>
                            </el-form-item>
                            <el-form-item label="注册默认等级" v-if="UserData.grade >= `<?= $conf['sub_custom_grade_level'] ?>`">
                                <el-select size="small" v-model="UserData.sub_data.register_default_grade" placeholder="请选择注册默认等级">
                                    <el-option :value="index+1" v-for="(item,index) in GradeData" :key="index" :label="item.name" :disabled="(index+1) > UserData.grade"></el-option>
                                </el-select>
                                <i-button style="margin-left:10px" @click="saveRegisterDefaultGrade" type="primary">保存</i-button>
                                <div style="color:#999;font-size:12px;margin-top:5px;">仅当您的等级大于 <?= $conf['sub_custom_grade_level'] ?> 时可设置，且不可超过自身等级</div>
                            </el-form-item>
                            <el-form-item label="商品管理">
                                <el-button type="primary" @click="window.location.href='/user?mod=price_adjust'">
                                    <i class="el-icon-price-tag"></i> 前往商品管理
                                </el-button>
                                <div style="margin-top: 8px; color: #8492a6; font-size: 12px;">
                                    支持单独对每个商品进行涨价或降价设置
                                </div>
                            </el-form-item>
                            <Collapse>
                                <Panel name="1">
                                    分站公告设置，支持HTML！
                                    <p slot="content">
                                        <el-form-item label="首页顶部公告">
                                            <i-input placeholder="首页顶部公告" type="textarea" :rows="4"
                                                v-model="UserData.sub_data.topDocs"></i-input>
                                        </el-form-item>
                                        <el-form-item label="查课公告">
                                            <i-input placeholder="查课公告" type="textarea" :rows="4"
                                                v-model="UserData.sub_data.content"></i-input>
                                        </el-form-item>
                                        <el-form-item label="查单公告">
                                            <i-input placeholder="查单公告" type="textarea" :rows="4"
                                                v-model="UserData.sub_data.orderAlert"></i-input>
                                        </el-form-item>
                                        <el-form-item label="首页JS" error="请带有<script>标签！">
                                            <i-input placeholder="首页JS" type="textarea" :rows="4"
                                                v-model="UserData.sub_data.script"></i-input>
                                        </el-form-item>
                                        <el-form-item label="登录公告">
                                            <i-input placeholder="登录公告" type="textarea" :rows="4"
                                                v-model="UserData.sub_data.userLoginAlert"></i-input>
                                        </el-form-item>
                                        <el-form-item label="注册公告">
                                            <i-input placeholder="注册公告" type="textarea" :rows="4"
                                                v-model="UserData.sub_data.userInviteAlert"></i-input>
                                        </el-form-item>
                                        <el-form-item>
                                            <i-button ref="setAlert" @click="setAlert" type="success" long>保
                                                存</i-button>
                                        </el-form-item>
                                    </p>
                                </Panel>
                                <Panel name="2">
                                    今日网站访问数据
                                    <p slot="content">
                                        <el-form-item label="访问量">
                                            <i-input disabled value="<?= $viewData['count'] ?>">
                                                <span slot="append">次</span>
                                            </i-input>
                                        </el-form-item>
                                        <el-form-item label="前十IP">
                                            <?php
                                            $i = 0;
                                            foreach ($viewData['ips'] as $k => $v) {
                                                $i++;
                                                echo $i . '、' . $k . ' => ' . $v . ' 次<br>';
                                            }

                                            ?>
                                        </el-form-item>
                                    </p>
                                </Panel>
                                <Panel name="3">
                                    分站支付设置
                                    <p slot="content">
                                        其他方式请前往 <a href="/user?mod=payment">支付接口管理</a> 进行配置！
                                        <el-form-item label="分站支付">
                                            <el-switch v-model="UserData.sub_data.pay_code" active-value="1"
                                                inactive-value="0"></el-switch>
                                        </el-form-item>
                                        <el-form-item label="支付开关">
                                            <el-checkbox-group v-model="UserData.sub_data.pay_type_code">
                                                <el-checkbox label="qqpay">QQ支付</el-checkbox>
                                                <el-checkbox label="wxpay">微信支付</el-checkbox>
                                                <el-checkbox label="alipay">支付宝</el-checkbox>
                                                <el-checkbox label="money">余额卡密</el-checkbox>
                                                <el-checkbox label="type_money">余额支付</el-checkbox>
                                            </el-checkbox-group>
                                        </el-form-item>
                                        <el-form-item>
                                            <i-button ref="setAlert" @click="setAlert" type="success" long>保
                                                存</i-button>
                                        </el-form-item>
                                    </p>
                                </Panel>
                            </Collapse>
                        </div>
                    </el-form>
                </div>
                <?php } ?>
                <?php
                if (!empty($conf['userAlert'])) {
                ?>
                    <div class="card">
                        <span style="font-size: 20px;font-weight: 500;">站长通知</span>
                        <div class="divider"></div>
                        <div class="notice-rich-body" style="word-break:break-word;line-height:1.7;">
                            <?= $conf['userAlert'] ?>
                        </div>
                        <style>.notice-rich-body img,.notice-rich-body video,.notice-rich-body iframe,.notice-rich-body table{max-width:100%;}</style>
                    </div>
                <?php
                }
                ?>
            </div>
            <div class="layui-col-md8 up-home-main">
                <div class="card">
                    <div class="up-home-table-bar">
                        <span class="up-home-table-title">最近订单</span>
                        <div>
                        <i-button @click="queryFun()" size="small" type="primary">
                            <Icon type="ios-search"></Icon>
                        </i-button>
                        <i-button @click="getWebData()" size="small" type="primary">
                            <Icon type="load-a"></Icon>
                        </i-button>
                        </div>
                    </div>
                    <el-table height="100%" size="mini" :data="data">
                        <el-table-column prop="id" label="编号">
                        </el-table-column>
                        <el-table-column show-overflow-tooltip min-width="250px" prop="user" label="下单账号">
                            <template slot-scope="e">
                                <p v-for="(item,index) in e.row.input" :key="index">
                                    {{item}}：{{e.row.value[index]}}
                                </p>
                            </template>
                        </el-table-column>
                        <el-table-column prop="price" label="金额">
                            <template slot-scope="e">
                                {{e.row.price}}
                            </template>
                        </el-table-column>
                        <el-table-column width="150px" show-overflow-tooltip prop="qq" label="微信通知链接">
                            <template slot-scope="e">
                                <span v-if="e.row.data.qq">{{e.row.data.qq}}</span>
                                <span v-else>未填写</span>
                            </template>
                        </el-table-column>
                        <el-table-column prop="user" label="状态">
                            <template slot-scope="e">
                                {{e.row.code == 1?'已完成':'异常'}}
                            </template>
                        </el-table-column>
                        <el-table-column width="150px" prop="qq" label="支付方式">
                            <template slot-scope="e">
                                <span v-if="e.row.data.pay">{{payType[e.row.data.pay]}}支付</span>
                                <span v-if="e.row.data.pay_type">+ {{payType[e.row.data.pay_type]}}支付</span>
                            </template>
                        </el-table-column>

                        <el-table-column min-width="150px" label="创建时间" prop="addtime"></el-table-column>

                    </el-table>
                    <div style="padding: 20px;overflow-x: scroll;">
                        <el-pagination small background @size-change="handleSizeChange"
                            @current-change="handleCurrentChange" :page-sizes="[10, 50, 100, 500]" :current-page="page"
                            :page-size="size" layout="total,sizes, prev, pager, next, jumper" :total="count">
                        </el-pagination>
                    </div>
                </div>
            </div>

        </div>
        <Modal v-model="modal3" title="条件检索" @on-ok="getWebData">
            <el-form label-width="70px">
                <el-form-item label="下单信息">
                    <i-input clearable v-model="name" placeholder="输入下单账号"></i-input>
                </el-form-item>
            </el-form>
        </Modal>
        <Modal v-model="modal2" title="余额充值" :footer-hide="true" width="500">
            <div class="cs-track cs-fill" :data-active="rechargeType" style="margin-bottom: 16px;">
                <div class="cs-slider" :style="csSliderStyle"></div>
                <button type="button" class="cs-item" :class="{active: rechargeType === 'online'}" @click="rechargeType = 'online'">
                    <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                    在线充值
                </button>
                <button type="button" class="cs-item" :class="{active: rechargeType === 'card'}" @click="rechargeType = 'card'">
                    <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="12" rx="2"/><path d="M7 8V6a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/></svg>
                    充值卡密
                </button>
            </div>
            <div v-show="rechargeType === 'online'">
                    <!-- 充值金额限制提示 -->
                    <div v-if="minRecharge > 0 || maxRecharge > 0" style="margin-bottom: 15px; padding: 10px; background: #fff3e0; border: 1px solid #ffe0b2; border-radius: 6px; color: #e65100; font-size: 13px; text-align: center;">
                        <Icon type="ios-information-circle" style="margin-right: 5px;"></Icon>
                        <span v-if="minRecharge > 0 && maxRecharge > 0">充值金额限制：{{minRecharge}}元 ~ {{maxRecharge}}元</span>
                        <span v-else-if="minRecharge > 0">最低充值金额：{{minRecharge}}元</span>
                        <span v-else-if="maxRecharge > 0">最高充值金额：{{maxRecharge}}元</span>
                    </div>

                    <!-- 快捷充值金额选择 -->
                    <div v-if="quickRechargeAmounts.length > 0" style="margin-bottom: 15px;">
                        <div style="color: #666; font-size: 13px; margin-bottom: 8px;">快捷金额：</div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(80px, 1fr)); gap: 8px;">
                            <div v-for="(amount, index) in quickRechargeAmounts" :key="index"
                                :class="['quick-amount-btn', {'active': rechargeAmount == amount}]"
                                @click="rechargeAmount = amount">
                                ¥{{amount}}
                            </div>
                        </div>
                    </div>

                    <!-- 充值活动规则展示 -->
                    <div v-if="chargeActivityEnabled && chargeActivityRules.length > 0" class="charge-activity-container">
                        <div class="charge-activity-title">
                            <Icon type="ios-gift-outline"></Icon>
                            充值活动进行中
                        </div>
                        <div class="charge-activity-rules">
                            <div v-for="(rule, index) in chargeActivityRules" :key="index"
                                :class="['charge-activity-rule', {
                                     'active': getMatchedActivityRule(rechargeAmount) && getMatchedActivityRule(rechargeAmount).charge_amount == rule.charge_amount
                                 }]"
                                @click="rechargeAmount = rule.charge_amount">
                                <div class="charge-amount">充值¥{{rule.charge_amount}}</div>
                                <div class="gift-amount">送¥{{rule.gift_amount}}</div>
                            </div>
                        </div>
                        <div v-if="getMatchedActivityRule(rechargeAmount)" class="charge-activity-reward">
                            <Icon type="ios-checkmark-circle"></Icon>
                            您将获得额外 ¥{{getMatchedActivityRule(rechargeAmount).gift_amount}} 奖励
                        </div>
                    </div>

                    <el-form label-width="80px">
                        <el-form-item label="充值金额">
                            <i-input v-model="rechargeAmount" placeholder="请输入充值金额" type="number">
                                <span slot="append">元</span>
                            </i-input>
                        </el-form-item>
                        <el-form-item label="支付方式">
                            <el-radio-group v-model="paymentMethod">
                                <el-radio v-if="availablePayMethods.includes('alipay')" label="alipay">支付宝</el-radio>
                                <el-radio v-if="availablePayMethods.includes('wxpay')" label="wxpay">微信支付</el-radio>
                                <el-radio v-if="availablePayMethods.includes('qqpay')" label="qqpay">QQ支付</el-radio>
                            </el-radio-group>
                            <div v-if="availablePayMethods.length === 0" style="color: #999; font-size: 14px;">
                                暂无可用的支付方式
                            </div>
                        </el-form-item>
                        <el-form-item>
                            <i-button @click="onlineRecharge" type="primary" long :loading="onlineRechargeLoading">
                                立即充值
                            </i-button>
                        </el-form-item>
                    </el-form>
            </div>
            <div v-show="rechargeType === 'card'">
                    <el-form label-width="80px">
                        <el-form-item label="充值卡密">
                            <i-input clearable v-model="token" placeholder="输入充值卡密">
                                <i-button v-if="'<?= $conf['pay_card_url'] ?>' != ''"
                                    @click="window.open('<?= $conf['pay_card_url'] ?>')" slot="append">购买卡密</i-button>
                            </i-input>
                        </el-form-item>
                        <el-form-item>
                            <i-button @click="recharge" type="primary" long :loading="cardRechargeLoading">
                                充值
                            </i-button>
                        </el-form-item>
                    </el-form>
            </div>
        </Modal>
        <Modal @on-ok="qiandao2" :mask-closable="false" v-model="show3" draggable sticky scrollable :mask="false"
            title="签到">
            <i-input v-model="code" size="large" placeholder="请输入验证码">
                <div slot="append" style="padding:0px">
                    <img @click="getVsCode" :src="codeUrl" style="width:100px;height:30px" />
                </div>
            </i-input>
        </Modal>

        <Modal v-model="show" title="信息修改" @on-ok="SetUserData">
            <el-form label-width="70px">
                <el-form-item label="登录账号">
                    <i-input disabled v-model="UserData.username" placeholder="输入登录账号"></i-input>
                </el-form-item>
                <el-form-item label="登录密码">
                    <i-input v-model="UserData.pwd" placeholder="不修改不用填"></i-input>
                </el-form-item>
                <el-form-item label="联系QQ">
                    <i-input v-model="UserData.qq" placeholder="输入联系QQ"></i-input>
                </el-form-item>
                <el-form-item error="忘记密码可以通过此方式重置密码！" label="微信通知">
                    <i-input v-model="UserData.wx" placeholder="输入通知SPT">
                        <i-button @click="showSptModal = true" slot="append">获取通知SPT</i-button>
                    </i-input>
                </el-form-item>
            </el-form>
        </Modal>

        <!-- 获取通知SPT弹窗 -->
        <Modal v-model="showSptModal" title="获取微信通知SPT" :footer-hide="true" width="500">
            <div style="text-align: center; padding: 20px;">
                <img src="https://wxpusher.zjiecode.com/api/qrcode/RwjGLMOPTYp35zSYQr0HxbCPrV9eU0wKVBXU1D5VVtya0cQXEJWPjqBdW3gKLifS.jpg"
                    style="width: 200px; height: 200px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);"
                    alt="微信二维码">
                <p style="color: #666; font-size: 14px; line-height: 1.6; margin: 0;">
                    微信扫码关注后会收到一个"SPT_xxx"，复制后保存到通知SPT输入框保存即可！
                </p>
            </div>
        </Modal>

        <Modal :mask-closable="false" v-model="modal13" draggable sticky scrollable :mask="false"
            title="订单详情(点击内容即可复制)">
            <el-form v-if="Object.keys(obj).length > 0" label-width="90px">
                <el-form-item label="下单账号：">
                    <span @click="window.cp(obj.user)">{{obj.user}}</span>
                </el-form-item>
                <el-form-item label="下单密码：">
                    <span @click="window.cp(obj.pass)">{{obj.pass}}</span>
                </el-form-item>
                <el-form-item label="下单学校：">
                    <span @click="window.cp(obj.school)">{{obj.school}}</span>
                </el-form-item>
                <el-form-item label="推送链接：">
                    <span v-if="obj.data" @click="window.cp(obj.data.qq)">{{obj.data.qq?obj.data.qq:'未填写'}}</span>
                </el-form-item>
                <el-form-item label="下单网课：">
                    <p v-for="(item,index) in obj.kcname.split(',')" :key="index">
                        {{item}}：
                        <span
                            v-if="obj.data && obj.data.kcname_status">{{obj.data.kcname_status[item]==1?'已推送':'未监控'}}</span>
                        <span v-else>未监控</span>
                    </p>
                </el-form-item>
                <el-form-item label="下单门数：">
                    <span @click="window.cp(obj.kcname.split(',').length)">{{obj.kcname.split(',').length}}</span>
                </el-form-item>
                <el-form-item label="网课ＩＤ：">
                    <span v-if="obj.kcid" @click="window.cp(obj.kcid)">{{obj.kcid}}</span>
                    <span v-else>无</span>
                </el-form-item>
                <el-form-item label="下单产品：">
                    <span @click="window.cp(obj.cname)">{{obj.cname}}</span>
                </el-form-item>
            </el-form>
        </Modal>
        <?php
        if ($conf['qd_code'] == 1 && !$SginData['daySign']) {
        ?>
            <div @click="qiandao" data-v-8a63af1c="" data-v-5d866718="" class="btn_qiandao" config="[object Object]"></div>
        <?php
        }
        ?>
    </div>
</body>
<script>
    new Vue({
        el: '#app',
        data() {
            return {
                sub: {},
                token: "",
                code: "",
                modal2: false,
                wenan: "",
                codeUrl: "",
                grade: "",
                // 充值相关数据
                rechargeType: "online", // 默认显示在线充值
                rechargeAmount: "",
                paymentMethod: "alipay",
                onlineRechargeLoading: false,
                cardRechargeLoading: false,
                payType: {
                    "wxpay": "微信",
                    "alipay": "支付宝",
                    "qqpay": "QQ",
                    "money": "余额",
                    "mix": "混合",
                    "api": "接口交单",
                    "type_money": "余额"
                },
                // 充值活动相关数据
                chargeActivityEnabled: false, // 充值活动是否开启
                chargeActivityRules: [], // 充值活动规则列表
                // 充值金额限制
                minRecharge: 0, // 最低充值金额
                maxRecharge: 0, // 最高充值金额
                quickRechargeAmounts: [], // 快捷充值金额列表
                data: [],
                show: false,
                modal13: false,
                obj: {},
                modal3: false,
                page: 1,
                size: 10,
                name: "",
                count: 0,
                UserData: {
                    sub_data: {},
                    avatar: <?= json_encode((isset($UserData['avatar']) ? $UserData['avatar'] : ''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
                    qq: <?= json_encode((isset($UserData['qq']) ? $UserData['qq'] : ''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
                },
                avatarUploading: false,
                GradeData: [],
                show2: false,
                show3: false,
                showSptModal: false,
                availablePayMethods: [], // 可用的支付方式
            }
        },
        computed: {
            avatarUrl() {
                if (this.UserData && this.UserData.avatar) {
                    return this.UserData.avatar;
                }
                if (this.UserData && this.UserData.qq) {
                    return 'https://q1.qlogo.cn/g?b=qq&nk=' + this.UserData.qq + '&s=640';
                }
                return '';
            },
            csSliderStyle() {
                var i = this.rechargeType === 'card' ? 1 : 0;
                return {
                    width: 'calc((100% - 6px) / 2)',
                    transform: 'translateX(' + (i * 100) + '%)'
                };
            }
        },
        mounted() {
            this.getWebData();
            this.getUserData();
            this.getGradeData();
            this.initAvailablePayMethods();
            this.getChargeActivityConfig();
            this.initRechargeLimit(); // 初始化充值金额限制
        },
        methods: {
            // 初始化可用的支付方式
            initAvailablePayMethods() {
                // 从后端配置中获取可用的支付方式
                const rechargeTypes = <?= json_encode((isset($conf['recharge_type']) ? $conf['recharge_type'] : [])) ?>;
                this.availablePayMethods = Array.isArray(rechargeTypes) ? rechargeTypes : [];

                // 如果当前选择的支付方式不在可用列表中，则选择第一个可用的
                if (this.availablePayMethods.length > 0 && !this.availablePayMethods.includes(this.paymentMethod)) {
                    this.paymentMethod = this.availablePayMethods[0];
                }
            },
            // 初始化充值金额限制
            initRechargeLimit() {
                // 从后端配置中获取充值金额限制
                this.minRecharge = parseFloat('<?= isset($conf['min_recharge']) ? $conf['min_recharge'] : 0 ?>') || 0;
                this.maxRecharge = parseFloat('<?= isset($conf['max_recharge']) ? $conf['max_recharge'] : 0 ?>') || 0;

                // 生成快捷充值金额列表
                this.quickRechargeAmounts = [];

                // 如果设置了最低充值金额，添加到快捷选项
                if (this.minRecharge > 0) {
                    this.quickRechargeAmounts.push(this.minRecharge);
                }

                // 添加一些常用金额（在最低和最高之间）
                const commonAmounts = [10, 50, 100, 200, 500, 1000];
                for (let amount of commonAmounts) {
                    // 跳过已添加的最低金额
                    if (this.minRecharge > 0 && amount <= this.minRecharge) {
                        continue;
                    }
                    // 如果设置了最高金额，跳过超过最高金额的选项
                    if (this.maxRecharge > 0 && amount >= this.maxRecharge) {
                        continue;
                    }
                    this.quickRechargeAmounts.push(amount);
                }

                // 如果设置了最高充值金额，添加到快捷选项
                if (this.maxRecharge > 0 && !this.quickRechargeAmounts.includes(this.maxRecharge)) {
                    this.quickRechargeAmounts.push(this.maxRecharge);
                }

                // 去重并排序
                this.quickRechargeAmounts = [...new Set(this.quickRechargeAmounts)].sort((a, b) => a - b);
            },
            getVsCode() {
                this.codeUrl = "api.php?act=qiandao2&t=" + Math.random();
            },
            setAlert() {
                this.$refs['setAlert'].loading = true;
                window.req("api.php?act=setAlert", this.UserData.sub_data, this).then(res => {
                    this.$refs['setAlert'].loading = false;
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                    } else {
                        this.$Message.error(res.msg);
                    }
                })
            },
            saveRegisterDefaultGrade() {
                const payload = {
                    default_grade: this.UserData.sub_data.register_default_grade
                };
                if (!payload.default_grade) {
                    this.$Message.error('请选择注册默认等级');
                    return;
                }
                window.req("api.php?act=saveRegisterDefaultGrade", payload, this).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            qiandao() {
                this.codeUrl = "api.php?act=qiandao2";
                this.show3 = true;
            },
            qiandao2() {
                var load = layer.load(2)
                window.req("api.php?act=qiandao", {
                    code: this.code
                }, this).then(res => {
                    layer.close(load)
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                    } else {
                        this.getVsCode();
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
                if (this.UserData.grade > this.GradeData.length) {
                    this.$Message.info("已经是最高等级了");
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
            inviteFun() {
                window.req("api.php?act=inviteFun", {}, this).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            add_token() {
                window.req("api.php?act=add_token", {}, this).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            recharge() {
                this.cardRechargeLoading = true;
                window.req("api.php?act=recharge", {
                    token: this.token
                }, this).then(res => {
                    this.cardRechargeLoading = false;
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.getUserData();
                        this.modal2 = false; // 关闭弹窗
                        this.token = ""; // 清空卡密
                    } else {
                        this.$Message.info(res.msg);
                    }
                }).catch(error => {
                    this.cardRechargeLoading = false;
                    this.$Message.error('网络请求失败');
                })
            },
            // 在线充值方法
            onlineRecharge() {
                // 验证充值金额
                if (!this.rechargeAmount || this.rechargeAmount <= 0) {
                    this.$Message.warning('请输入有效的充值金额');
                    return;
                }

                // 验证最低充值金额
                if (this.minRecharge > 0 && parseFloat(this.rechargeAmount) < this.minRecharge) {
                    this.$Message.warning('充值金额不能低于最低充值金额：' + this.minRecharge + '元');
                    return;
                }

                // 验证最高充值金额
                if (this.maxRecharge > 0 && parseFloat(this.rechargeAmount) > this.maxRecharge) {
                    this.$Message.warning('充值金额不能超过最高充值金额：' + this.maxRecharge + '元');
                    return;
                }

                if (!this.paymentMethod) {
                    this.$Message.warning('请选择支付方式');
                    return;
                }
                // 验证支付方式是否可用
                if (!this.availablePayMethods.includes(this.paymentMethod)) {
                    this.$Message.warning('所选支付方式暂不可用');
                    return;
                }

                this.onlineRechargeLoading = true;
                window.req("api.php?act=onlineRecharge", {
                    amount: this.rechargeAmount,
                    pay_type: this.paymentMethod,
                    type: 1
                }, this).then(res => {
                    this.onlineRechargeLoading = false;
                    if (res.code == 1) {
                        // 成功创建支付订单，询问用户是否前往支付
                        if (res.data && res.data.pay_url) {
                            this.$Modal.confirm({
                                title: '支付确认',
                                content: '支付订单已创建成功，是否立即前往支付页面完成支付？',
                                onOk: () => {
                                    window.open(res.data.pay_url);
                                    this.$Message.success('已为您打开支付页面，请完成支付');
                                    this.modal2 = false; // 关闭弹窗
                                    this.rechargeAmount = ""; // 清空金额
                                },
                                onCancel: () => {
                                    this.$Message.info('您可以稍后通过订单记录完成支付');
                                    this.modal2 = false; // 关闭弹窗
                                    this.rechargeAmount = ""; // 清空金额
                                }
                            });
                        } else {
                            this.$Message.success(res.msg);
                        }
                    } else {
                        this.$Message.info(res.msg);
                    }
                }).catch(error => {
                    this.onlineRechargeLoading = false;
                    this.$Message.error('网络请求失败');
                })
            },
            // 获取充值活动配置
            getChargeActivityConfig() {
                window.req("api.php?act=getChargeActivityConfig", {}, this).then(res => {
                    if (res.code == 1) {
                        this.chargeActivityEnabled = res.data.enabled;
                        this.chargeActivityRules = res.data.rules;
                    }
                }).catch(error => {
                    console.log('获取充值活动配置失败:', error);
                });
            },
            // 根据充值金额获取匹配的活动规则
            getMatchedActivityRule(amount) {
                if (!this.chargeActivityEnabled || !this.chargeActivityRules.length) {
                    return null;
                }

                // 找到符合条件的最大规则（用户可获得的最优惠规则）
                let matchedRule = null;
                for (let rule of this.chargeActivityRules) {
                    if (parseFloat(amount) >= parseFloat(rule.charge_amount)) {
                        if (!matchedRule || parseFloat(rule.charge_amount) > parseFloat(matchedRule.charge_amount)) {
                            matchedRule = rule;
                        }
                    }
                }
                return matchedRule;
            },
            // 标签页切换事件
            handleRechargeTabClick(tab, event) {
                // 可以在这里处理标签页切换的逻辑
                console.log('切换到标签页:', tab.name);
            },
            getUserData() {
                window.req("api.php?act=UserData", {}, this).then(res => {
                    if (res.code == 1) {
                        if (!res.data.sub_data.pay_type_code) {
                            res.data.sub_data.pay_type_code = [];
                        }
                        this.UserData = res.data;
                    } else if (res.code == -2) {
                        window.location.href = "login.php";
                    } else {
                        this.$Message.error(res.msg);
                    }
                })
            },
            onAvatarChange(e) {
                const input = e.target;
                const file = input.files && input.files[0];
                input.value = '';
                if (!file) {
                    return;
                }
                if (!/^image\/(png|jpe?g|gif|webp)$/i.test(file.type)) {
                    this.$Message.error('请选择图片文件');
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    this.$Message.error('头像请不超过 5MB');
                    return;
                }
                const formData = new FormData();
                formData.append('file', file);
                formData.append('relative', '1');
                this.avatarUploading = true;
                fetch('/user/api.php?act=setAvatar', {
                    method: 'POST',
                    body: formData
                }).then(r => r.json()).then(res => {
                    this.avatarUploading = false;
                    if (res.code == 1 && res.url) {
                        this.$set(this.UserData, 'avatar', res.url);
                        const side = document.querySelector('.up-account-avatar');
                        if (side) {
                            side.src = res.url;
                            side.style.display = '';
                        }
                        this.$Message.success(res.msg || '头像已更新');
                    } else {
                        this.$Message.error(res.msg || '上传失败');
                    }
                }).catch(() => {
                    this.avatarUploading = false;
                    this.$Message.error('上传失败');
                });
            },
            SetUserData() {
                window.req("api.php?act=SetUserData", this.UserData, this).then(res => {
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            openWk(e) {
                window.req("api.php?act=getWkData", e, this).then(res => {
                    if (res.code == 1) {
                        this.modal13 = true;
                        res.data.data = JSON.parse(res.data.data)
                        this.obj = res.data;
                    } else {
                        this.$Message.info(res.msg);
                    }
                })
            },
            handleCurrentChange(e) {
                this.page = e;
                this.getWebData();
            },
            handleSizeChange(e) {
                this.size = e;
                this.getWebData();
            },

            queryFun() {
                this.modal3 = true;
            },
            tuichu() {
                window.req("api.php?act=tuichu", {}, this).then(res => {
                    if (res.code == 1) {
                        location.reload(true);
                    }
                })
            },
            async getWebData() {
                try {
                    const load = layer.load();
                    const res = await window.req("api.php?act=OrderAll", {
                        name: this.name
                    });
                    layer.close(load);
                    if (res.code == 1) {
                        this.data = res.data;
                        this.count = res.count;
                    } else {
                        this.$Message.error(res.msg || '获取数据失败');
                    }
                } catch (error) {
                    layer.close(load);
                    console.error('获取数据失败:', error);
                    this.$Message.error('网络请求失败');
                }
            },
        }
    })
</script>

<style>
    .btn_qiandao[data-v-8a63af1c] {
        background-image: url(/admin/assets/img/btn_qiandao-e101a319.png);
        background-size: cover;
        width: 100px;
        height: 100px;
        position: fixed;
        right: .625rem;
        bottom: 20%;
        z-index: 100;
        animation: shake-8a63af1c 1s infinite ease-out alternate;
        transform-origin: bottom center;
        border-radius: var(--search-border-radius);
    }
</style>