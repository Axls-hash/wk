<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
global $UserData, $conf, $BackGround, $version;
if ($conf['is_visit'] == 1) {
    $DoMain = getIpStats(date('Y-m-d'));
}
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
    <link href="/admin/assets/css/element.index.min.css?t=<?= $version ?>" type="text/css" rel="stylesheet" />
    <link href="/admin/assets/css/layui.css?t=<?= $version ?>" type="text/css" rel="stylesheet" />
    <link href="/admin/assets/css/iview.css?t=<?= $version ?>" type="text/css" rel="stylesheet" />
    <link href="/admin/assets/css/vant.css?t=<?= $version ?>" type="text/css" rel="stylesheet" />
    <style>
        body {
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f8f9fa;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
            position: relative;
            z-index: 1;
            /* 确保内容在背景之上 */
        }

        /* 优化切换组件样式 - 参考UI设计风格文档 */
        /* 批量/单个下单模式切换按钮组 - 磨砂玻璃风格 */
        .el-button-group {
            display: inline-flex !important;
            background: rgba(255, 255, 255, 0.75) !important;
            backdrop-filter: blur(20px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(20px) saturate(180%) !important;
            border-radius: 12px !important;
            padding: 6px !important;
            box-shadow: 0 2px 12px rgba(100, 120, 255, 0.08),
                inset 0 1px 0 rgba(255, 255, 255, 0.8) !important;
            border: 1px solid rgba(255, 255, 255, 0.6) !important;
        }

        .el-button-group .el-button {
            padding: 10px 24px !important;
            border-radius: 10px !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            color: #5a6c7d !important;
            background: transparent !important;
            border: none !important;
            cursor: pointer !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            min-width: 90px !important;
            text-align: center !important;
            margin: 0 !important;
            font-family: 'OPPO Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        }

        .el-button-group .el-button:hover {
            color: #2c3e50 !important;
            background: rgba(255, 255, 255, 0.5) !important;
            transform: translateY(-1px) !important;
        }

        /* 激活状态 - 科技蓝渐变 */
        .el-button-group .el-button--primary {
            color: #ffffff !important;
            background: linear-gradient(135deg, #4e7cff 0%, #6b94ff 100%) !important;
            box-shadow: 0 4px 12px rgba(78, 124, 255, 0.3) !important;
            font-weight: 600 !important;
        }

        .el-button-group .el-button--primary:hover {
            background: linear-gradient(135deg, #3d6bef 0%, #5a83ef 100%) !important;
            box-shadow: 0 6px 16px rgba(78, 124, 255, 0.4) !important;
            transform: translateY(-2px) !important;
        }

        /* 点击动画 - 弹性缓动 */
        @keyframes buttonPulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }
        }

        .el-button-group .el-button:active {
            animation: buttonPulse 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55) !important;
        }

        /* 移动端适配 */
        @media (max-width: 768px) {
            .el-button-group {
                padding: 4px !important;
            }

            .el-button-group .el-button {
                padding: 8px 18px !important;
                font-size: 13px !important;
                min-width: 75px !important;
            }
        }

        /* 切换按钮外层容器美化 */
        .el-form-item:has(.el-button-group) {
            text-align: center !important;
            margin-bottom: 16px !important;
        }

        .el-form-item:has(.el-button-group) .el-form-item__content {
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
        }
    </style>
</head>

<style>
    #loading {
        background: rgba(255, 255, 255, 0.95);
        height: 100%;
        width: 100%;
        position: fixed;
        z-index: 100001111;
        top: 0;
        left: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .loading-spinner {
        width: 40px;
        height: 40px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #3498db;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    #loading-center {
        width: 100%;
        height: 100%;
        position: relative
    }

    #loading-center-absolute {
        position: absolute;
        left: 50%;
        top: 50%;
        height: 100px;
        width: 100px;
        margin-top: -50px;
        margin-left: -50px
    }

    .object {
        position: absolute;
        border-left: 10px solid transparent;
        border-right: 10px solid transparent;
        border-bottom: 20px solid #FFF
    }

    .object:nth-child(25) {
        bottom: 0px;
        left: 80px;
        -webkit-animation: animate_25 3s infinite ease-in-out;
        animation: animate_25 3s infinite ease-in-out
    }

    .object:nth-child(24) {
        bottom: 0px;
        left: 60px;
        -webkit-animation: animate_24 3s infinite ease-in-out;
        animation: animate_24 3s infinite ease-in-out
    }

    .object:nth-child(23) {
        bottom: 0px;
        left: 40px;
        -webkit-animation: animate_23 3s infinite ease-in-out;
        animation: animate_23 3s infinite ease-in-out
    }

    .object:nth-child(22) {
        bottom: 0px;
        left: 20px;
        -webkit-animation: animate_22 3s infinite ease-in-out;
        animation: animate_22 3s infinite ease-in-out
    }

    .object:nth-child(21) {
        bottom: 0px;
        left: 0px;
        -webkit-animation: animate_21 3s infinite ease-in-out;
        animation: animate_21 3s infinite ease-in-out
    }

    .object:nth-child(20) {
        bottom: 0px;
        left: 70px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_20 3s infinite ease-in-out;
        animation: animate_20 3s infinite ease-in-out
    }

    .object:nth-child(19) {
        bottom: 0px;
        left: 50px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_19 3s infinite ease-in-out;
        animation: animate_19 3s infinite ease-in-out
    }

    .object:nth-child(18) {
        bottom: 0px;
        left: 30px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_18 3s infinite ease-in-out;
        animation: animate_18 3s infinite ease-in-out
    }

    .object:nth-child(17) {
        bottom: 0px;
        left: 10px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_17 3s infinite ease-in-out;
        animation: animate_17 3s infinite ease-in-out
    }

    .object:nth-child(16) {
        bottom: 20px;
        left: 70px;
        -webkit-animation: animate_16 3s infinite ease-in-out;
        animation: animate_16 3s infinite ease-in-out
    }

    .object:nth-child(15) {
        bottom: 20px;
        left: 50px;
        -webkit-animation: animate_15 3s infinite ease-in-out;
        animation: animate_15 3s infinite ease-in-out
    }

    .object:nth-child(14) {
        bottom: 20px;
        left: 30px;
        -webkit-animation: animate_14 3s infinite ease-in-out;
        animation: animate_14 3s infinite ease-in-out
    }

    .object:nth-child(13) {
        bottom: 20px;
        left: 10px;
        -webkit-animation: animate_13 3s infinite ease-in-out;
        animation: animate_13 3s infinite ease-in-out
    }

    .object:nth-child(12) {
        bottom: 20px;
        left: 60px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_12 3s infinite ease-in-out;
        animation: animate_12 3s infinite ease-in-out
    }

    .object:nth-child(11) {
        bottom: 20px;
        left: 40px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_11 3s infinite ease-in-out;
        animation: animate_11 3s infinite ease-in-out
    }

    .object:nth-child(10) {
        bottom: 20px;
        left: 20px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_10 3s infinite ease-in-out;
        animation: animate_10 3s infinite ease-in-out
    }

    .object:nth-child(9) {
        bottom: 40px;
        left: 60px;
        -webkit-animation: animate_9 3s infinite ease-in-out;
        animation: animate_9 3s infinite ease-in-out
    }

    .object:nth-child(8) {
        bottom: 40px;
        left: 40px;
        -webkit-animation: animate_8 3s infinite ease-in-out;
        animation: animate_8 3s infinite ease-in-out
    }

    .object:nth-child(7) {
        bottom: 40px;
        left: 20px;
        -webkit-animation: animate_7 3s infinite ease-in-out;
        animation: animate_7 3s infinite ease-in-out
    }

    .object:nth-child(6) {
        bottom: 40px;
        left: 50px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_6 3s infinite ease-in-out;
        animation: animate_6 3s infinite ease-in-out
    }

    .object:nth-child(5) {
        bottom: 40px;
        left: 30px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_5 3s infinite ease-in-out;
        animation: animate_5 3s infinite ease-in-out
    }

    .object:nth-child(4) {
        bottom: 60px;
        left: 50px;
        -webkit-animation: animate_4 3s infinite ease-in-out;
        animation: animate_4 3s infinite ease-in-out
    }

    .object:nth-child(3) {
        bottom: 60px;
        left: 30px;
        -webkit-animation: animate_3 3s infinite ease-in-out;
        animation: animate_3 3s infinite ease-in-out
    }

    .object:nth-child(2) {
        bottom: 60px;
        left: 40px;
        -ms-transform: rotate(180deg);
        -webkit-transform: rotate(180deg);
        transform: rotate(180deg);
        -webkit-animation: animate_2 3s infinite ease-in-out;
        animation: animate_2 3s infinite ease-in-out
    }

    .object:nth-child(1) {
        bottom: 80px;
        left: 40px;
        -webkit-animation: animate_1 3s infinite ease-in-out;
        animation: animate_1 3s infinite ease-in-out
    }

    @-webkit-keyframes animate_1 {
        50% {
            -ms-transform: translate(0, -100px) rotate(180deg);
            -webkit-transform: translate(0, -100px) rotate(180deg);
            transform: translate(0, -100px) rotate(180deg)
        }
    }

    @keyframes animate_1 {
        50% {
            -ms-transform: translate(0, -100px) rotate(180deg);
            -webkit-transform: translate(0, -100px) rotate(180deg);
            transform: translate(0, -100px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_2 {
        50% {
            -ms-transform: translate(0, -80px) rotate(180deg);
            -webkit-transform: translate(0, -80px) rotate(180deg);
            transform: translate(0, -80px) rotate(180deg)
        }
    }

    @keyframes animate_2 {
        50% {
            -ms-transform: translate(0, -80px) rotate(180deg);
            -webkit-transform: translate(0, -80px) rotate(180deg);
            transform: translate(0, -80px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_3 {
        50% {
            -ms-transform: translate(-100px, -100px) rotate(180deg);
            -webkit-transform: translate(-100px, -100px) rotate(180deg);
            transform: translate(-100px, -100px) rotate(180deg)
        }
    }

    @keyframes animate_3 {
        50% {
            -ms-transform: translate(-100px, -100px) rotate(180deg);
            -webkit-transform: translate(-100px, -100px) rotate(180deg);
            transform: translate(-100px, -100px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_4 {
        50% {
            -ms-transform: translate(100px, -100px) rotate(180deg);
            -webkit-transform: translate(100px, -100px) rotate(180deg);
            transform: translate(100px, -100px) rotate(180deg)
        }
    }

    @keyframes animate_4 {
        50% {
            -ms-transform: translate(100px, -100px) rotate(180deg);
            -webkit-transform: translate(100px, -100px) rotate(180deg);
            transform: translate(100px, -100px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_5 {
        50% {
            -ms-transform: translate(-40px, -100px) rotate(180deg);
            -webkit-transform: translate(-40px, -100px) rotate(180deg);
            transform: translate(-40px, -100px) rotate(180deg)
        }
    }

    @keyframes animate_5 {
        50% {
            -ms-transform: translate(-40px, -100px) rotate(180deg);
            -webkit-transform: translate(-40px, -100px) rotate(180deg);
            transform: translate(-40px, -100px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_6 {
        50% {
            -ms-transform: translate(40px, -100px) rotate(180deg);
            -webkit-transform: translate(40px, -100px) rotate(180deg);
            transform: translate(40px, -100px) rotate(180deg)
        }
    }

    @keyframes animate_6 {
        50% {
            -ms-transform: translate(40px, -100px) rotate(180deg);
            -webkit-transform: translate(40px, -100px) rotate(180deg);
            transform: translate(40px, -100px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_7 {
        50% {
            -ms-transform: translate(-80px, -60px) rotate(180deg);
            -webkit-transform: translate(-80px, -60px) rotate(180deg);
            transform: translate(-80px, -60px) rotate(180deg)
        }
    }

    @keyframes animate_7 {
        50% {
            -ms-transform: translate(-80px, -60px) rotate(180deg);
            -webkit-transform: translate(-80px, -60px) rotate(180deg);
            transform: translate(-80px, -60px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_8 {
        50% {
            -ms-transform: translate(0, -60px) rotate(180deg);
            -webkit-transform: translate(0, -60px) rotate(180deg);
            transform: translate(0, -60px) rotate(180deg)
        }
    }

    @keyframes animate_8 {
        50% {
            -ms-transform: translate(0, -60px) rotate(180deg);
            -webkit-transform: translate(0, -60px) rotate(180deg);
            transform: translate(0, -60px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_9 {
        50% {
            -ms-transform: translate(80px, -60px) rotate(180deg);
            -webkit-transform: translate(80px, -60px) rotate(180deg);
            transform: translate(80px, -60px) rotate(180deg)
        }
    }

    @keyframes animate_9 {
        50% {
            -ms-transform: translate(80px, -60px) rotate(180deg);
            -webkit-transform: translate(80px, -60px) rotate(180deg);
            transform: translate(80px, -60px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_10 {
        50% {
            -ms-transform: translate(-100px, -40px) rotate(180deg);
            -webkit-transform: translate(-100px, -40px) rotate(180deg);
            transform: translate(-100px, -40px) rotate(180deg)
        }
    }

    @keyframes animate_10 {
        50% {
            -ms-transform: translate(-100px, -40px) rotate(180deg);
            -webkit-transform: translate(-100px, -40px) rotate(180deg);
            transform: translate(-100px, -40px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_11 {
        50% {
            -ms-transform: translate(0, -40px) rotate(180deg);
            -webkit-transform: translate(0, -40px) rotate(180deg);
            transform: translate(0, -40px) rotate(180deg)
        }
    }

    @keyframes animate_11 {
        50% {
            -ms-transform: translate(0, -40px) rotate(180deg);
            -webkit-transform: translate(0, -40px) rotate(180deg);
            transform: translate(0, -40px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_12 {
        50% {
            -ms-transform: translate(100px, -40px) rotate(180deg);
            -webkit-transform: translate(100px, -40px) rotate(180deg);
            transform: translate(100px, -40px) rotate(180deg)
        }
    }

    @keyframes animate_12 {
        50% {
            -ms-transform: translate(100px, -40px) rotate(180deg);
            -webkit-transform: translate(100px, -40px) rotate(180deg);
            transform: translate(100px, -40px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_13 {
        50% {
            -ms-transform: translate(80px, -80px) rotate(180deg);
            -webkit-transform: translate(80px, -80px) rotate(180deg);
            transform: translate(80px, -80px) rotate(180deg)
        }
    }

    @keyframes animate_13 {
        50% {
            -ms-transform: translate(80px, -80px) rotate(180deg);
            -webkit-transform: translate(80px, -80px) rotate(180deg);
            transform: translate(80px, -80px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_14 {
        50% {
            -ms-transform: translate(80px, -40px) rotate(180deg);
            -webkit-transform: translate(80px, -40px) rotate(180deg);
            transform: translate(80px, -40px) rotate(180deg)
        }
    }

    @keyframes animate_14 {
        50% {
            -ms-transform: translate(80px, -40px) rotate(180deg);
            -webkit-transform: translate(80px, -40px) rotate(180deg);
            transform: translate(80px, -40px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_15 {
        50% {
            -ms-transform: translate(-60px, -80px) rotate(180deg);
            -webkit-transform: translate(-60px, -80px) rotate(180deg);
            transform: translate(-60px, -80px) rotate(180deg)
        }
    }

    @keyframes animate_15 {
        50% {
            -ms-transform: translate(-60px, -80px) rotate(180deg);
            -webkit-transform: translate(-60px, -80px) rotate(180deg);
            transform: translate(-60px, -80px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_16 {
        50% {
            -ms-transform: translate(-100px, -40px) rotate(180deg);
            -webkit-transform: translate(-100px, -40px) rotate(180deg);
            transform: translate(-100px, -40px) rotate(180deg)
        }
    }

    @keyframes animate_16 {
        50% {
            -ms-transform: translate(-100px, -40px) rotate(180deg);
            -webkit-transform: translate(-100px, -40px) rotate(180deg);
            transform: translate(-100px, -40px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_17 {
        50% {
            -ms-transform: translate(-100px, -20px) rotate(180deg);
            -webkit-transform: translate(-100px, -20px) rotate(180deg);
            transform: translate(-100px, -20px) rotate(180deg)
        }
    }

    @keyframes animate_17 {
        50% {
            -ms-transform: translate(-100px, -20px) rotate(180deg);
            -webkit-transform: translate(-100px, -20px) rotate(180deg);
            transform: translate(-100px, -20px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_18 {
        50% {
            -ms-transform: translate(-60px, -20px) rotate(180deg);
            -webkit-transform: translate(-60px, -20px) rotate(180deg);
            transform: translate(-60px, -20px) rotate(180deg)
        }
    }

    @keyframes animate_18 {
        50% {
            -ms-transform: translate(-60px, -20px) rotate(180deg);
            -webkit-transform: translate(-60px, -20px) rotate(180deg);
            transform: translate(-60px, -20px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_19 {
        50% {
            -ms-transform: translate(0, -20px) rotate(180deg);
            -webkit-transform: translate(0, -20px) rotate(180deg);
            transform: translate(0, -20px) rotate(180deg)
        }
    }

    @keyframes animate_19 {
        50% {
            -ms-transform: translate(0, -20px) rotate(180deg);
            -webkit-transform: translate(0, -20px) rotate(180deg);
            transform: translate(0, -20px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_20 {
        50% {
            -ms-transform: translate(60px, -20px) rotate(180deg);
            -webkit-transform: translate(60px, -20px) rotate(180deg);
            transform: translate(60px, -20px) rotate(180deg)
        }
    }

    @keyframes animate_20 {
        50% {
            -ms-transform: translate(60px, -20px) rotate(180deg);
            -webkit-transform: translate(60px, -20px) rotate(180deg);
            transform: translate(60px, -20px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_21 {
        50% {
            -ms-transform: translate(-80px, 30px) rotate(180deg);
            -webkit-transform: translate(-80px, 30px) rotate(180deg);
            transform: translate(-80px, 30px) rotate(180deg)
        }
    }

    @keyframes animate_21 {
        50% {
            -ms-transform: translate(-80px, 30px) rotate(180deg);
            -webkit-transform: translate(-80px, 30px) rotate(180deg);
            transform: translate(-80px, 30px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_22 {
        50% {
            -ms-transform: translate(-40px, 30px) rotate(180deg);
            -webkit-transform: translate(-40px, 30px) rotate(180deg);
            transform: translate(-40px, 30px) rotate(180deg)
        }
    }

    @keyframes animate_22 {
        50% {
            -ms-transform: translate(-40px, 30px) rotate(180deg);
            -webkit-transform: translate(-40px, 30px) rotate(180deg);
            transform: translate(-40px, 30px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_23 {
        50% {
            -ms-transform: translate(0, 30px) rotate(180deg);
            -webkit-transform: translate(0, 30px) rotate(180deg);
            transform: translate(0, 30px) rotate(180deg)
        }
    }

    @keyframes animate_23 {
        50% {
            -ms-transform: translate(0, 30px) rotate(180deg);
            -webkit-transform: translate(0, 30px) rotate(180deg);
            transform: translate(0, 30px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_24 {
        50% {
            -ms-transform: translate(40px, 30px) rotate(180deg);
            -webkit-transform: translate(40px, 30px) rotate(180deg);
            transform: translate(40px, 30px) rotate(180deg)
        }
    }

    @keyframes animate_24 {
        50% {
            -ms-transform: translate(40px, 30px) rotate(180deg);
            -webkit-transform: translate(40px, 30px) rotate(180deg);
            transform: translate(40px, 30px) rotate(180deg)
        }
    }

    @-webkit-keyframes animate_25 {
        50% {
            -ms-transform: translate(80px, 30px) rotate(180deg);
            -webkit-transform: translate(80px, 30px) rotate(180deg);
            transform: translate(80px, 30px) rotate(180deg)
        }
    }

    @keyframes animate_25 {
        50% {
            -ms-transform: translate(80px, 30px) rotate(180deg);
            -webkit-transform: translate(80px, 30px) rotate(180deg);
            transform: translate(80px, 30px) rotate(180deg)
        }
    }
</style>

<body>
    <div id="loading" style="opacity: 1;display:block;">
        <div id="loading-center">
            <div id="loading-center-absolute">
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
                <div class="object"></div>
            </div>
        </div>
    </div>
    <div id="app">
        <div class="layui-row" style="opacity:<?= $conf['opacity'] ?>;">
            <div style="position: absolute;transform: translate(-50%, 0%);left: 50%"
                class="layui-col-xs11 layui-col-sm8 layui-col-md6">
                <br>
                <el-card style="margin-bottom: <?= function_exists('jitong_preview_enabled') && jitong_preview_enabled() ? '0' : '120px' ?>;border-radius: 10px;" shadow="never">
                    <div slot="header" class="clearfix" style="font-size: 18px;text-align: center;">
                        <span>
                            <?= $conf['title'] ?>
                        </span>
                    </div>
                    <?php if ($conf['topDocs'] != '') { ?>
                        <Alert type="warning" closable>
                            <template slot="desc">
                                <?= $conf['topDocs'] ?>
                            </template>
                        </Alert>
                    <?php } ?>

                    <el-form :label-width="getLabelWidth()" style="margin-top: 20px;">
                        <el-form-item v-if="inform.classCode == 1" label="分类" size="mini">
                            <el-radio-group v-model="cid" @input="selectGoods">
                                <el-radio style="margin:0px;margin-bottom: 5px;margin-right:5px" border
                                    v-for="(item,index) in classList" :key="index" :value="item.cid"
                                    :label="item.cid">{{item.name}}</el-radio>
                            </el-radio-group>
                        </el-form-item>
                        <el-form-item label="平台">
                            <div style="display: flex; gap: 8px; align-items: center; width: 100%;">
                                <el-select ref="select"
                                :no-data-text="`<?= $conf['classCode'] == 1 ? '请先选择分类' : '请选择网课下单' ?>`" @focus="clear"
                                clearable @hook:mounted="clear" @visible-change="clear" @focus="clear" size="small"
                                    @change="changeFun" filterable style="flex: 1; overflow: hidden;" v-model="data.pt"
                                    placeholder="请选择下单商品">
                                <el-option :title="item.name" style="overflow-x:auto;overflow-y:hidden;"
                                    :value="item.id" :label="item.name" v-for="(item,index) in goodsList" :key="index">
                                    【{{Number(item.price).toFixed(2)}}元】{{item.name}}
                                </el-option>
                            </el-select>
                                <i-button type="primary" icon="search" @click="queryFun" style="flex-shrink: 0;"></i-button>
                            </div>
                        </el-form-item>
                        <el-form-item v-if="selGoods.docs">
                            <Alert type="warning" style="text-overflow: ellipsis;">
                                <template slot="desc">
                                    <div v-html="selGoods.docs">

                                    </div>
                                </template>

                            </Alert>
                            <Alert style="overflow: hidden;" v-if="selGoods.discounts" type="success">
                                <div v-html="getDiscounts(selGoods.discounts)">

                                </div>
                            </Alert>
                        </el-form-item>
                        
                        <!-- 批量下单模式切换按钮 -->
                        <el-form-item v-if="selGoods.id && isBatchOrderEnabled">
                            <div style="text-align: center; margin-bottom: 10px;">
                                <el-button-group>
                                    <el-button :type="!batchOrderMode ? 'primary' : ''" @click="switchOrderMode(false)" size="small">
                                        单个下单
                                    </el-button>
                                    <el-button :type="batchOrderMode ? 'primary' : ''" @click="switchOrderMode(true)" size="small">
                                        批量下单
                                    </el-button>
                                </el-button-group>
                            </div>
                        </el-form-item>
                        
                        <!-- 批量下单输入框 -->
                        <el-form-item v-if="selGoods.id && batchOrderMode" label="账号信息">
                            <i-input type="textarea" :rows="8" v-model="batchAccountsText" 
                                placeholder="请填写您的账号，格式为：学校 账号 密码 或 账号 密码，一行一个！（使用空格分隔）"></i-input>
                            
                        </el-form-item>
                        
                        <!-- 批量查询课程按钮 -->
                        <el-form-item v-if="selGoods.id && batchOrderMode">
                            <i-button long :loading="loading" type="primary" icon="ios-search" @click="batchGetWk()">
                                查询课程
                            </i-button>
                        </el-form-item>
                        
                        <!-- 动态输入框 - 支持多种输入框类型 -->
                        <template v-if="!batchOrderMode">
                        <el-form-item v-if="selGoods.id && shouldShowInput(index)"
                            v-for="(inputField, index) in getInputFieldsWithType()" :key="index"
                            :label="getInputLabel(inputField)">

                            <!-- 普通文本输入框 (types: 1) -->
                            <i-input v-if="inputField.types === 1"
                                @on-blur="inputFun(getInputKey(getInputLabel(inputField), index))" clearable
                                :readonly="inputField.readonly"
                                v-model="data[getInputKey(getInputLabel(inputField), index)]"
                                :placeholder="getPlaceholder(getInputLabel(inputField), index)">
                            </i-input>

                            <!-- 单选框 (types: 2) -->
                            <el-radio-group v-else-if="inputField.types === 2"
                                v-model="data[getInputKey(getInputLabel(inputField), index)]"
                                @change="inputFun(getInputKey(getInputLabel(inputField), index))">
                                <el-radio v-for="(option, optIndex) in inputField.data" :key="optIndex"
                                    :label="option.value" border size="small"
                                    style="margin-right: 8px; margin-bottom: 8px;">
                                    {{option.label}}
                                </el-radio>
                            </el-radio-group>

                            <!-- 课程ID输入框 (types: 3) -->
                            <i-input v-else-if="inputField.types === 3"
                                @on-blur="inputFun(getInputKey(getInputLabel(inputField), index))" clearable
                                :readonly="inputField.readonly"
                                v-model="data[getInputKey(getInputLabel(inputField), index)]"
                                :placeholder="getPlaceholder(getInputLabel(inputField), index)">

                            </i-input>

                            <!-- 查课输入框 (types: 4) -->
                            <i-input v-else-if="inputField.types === 4"
                                @on-blur="inputFun(getInputKey(getInputLabel(inputField), index))" clearable
                                :readonly="inputField.readonly"
                                v-model="data[getInputKey(getInputLabel(inputField), index)]"
                                :placeholder="getPlaceholder(getInputLabel(inputField), index)">
                                <i-button :loading="loading" slot="append" icon="ios-search"
                                    @click="getWk(data)">查课</i-button>
                            </i-input>

                            <!-- 默认文本输入框 (兜底) -->
                            <i-input v-else @on-blur="inputFun(getInputKey(getInputLabel(inputField), index))" clearable
                                v-model="data[getInputKey(getInputLabel(inputField), index)]"
                                :placeholder="getPlaceholder(getInputLabel(inputField), index)">
                            </i-input>

                        </el-form-item>

                            <!-- 查课按钮和收藏按钮宫格布局 -->
                            <div v-if="hasHiddenSearchInput() || (selGoods.id && UserData && !batchOrderMode)" class="action-buttons-grid">
                                <!-- 查课按钮 -->
                                <i-button v-if="hasHiddenSearchInput()"
                                    :loading="loading"
                                    type="primary"
                                    icon="ios-search"
                                    @click="getWk(data)"
                                    :long="!selGoods.id || !UserData || batchOrderMode"
                                    class="action-button">
                                    查课
                                </i-button>

                                <!-- 收藏按钮 -->
                                <i-button v-if="selGoods.id && UserData && !batchOrderMode"
                                    :type="isCollected ? 'error' : 'warning'"
                                    :icon="isCollected ? 'md-heart-dislike' : 'md-heart'"
                                    @click="toggleCollect"
                                    :long="!hasHiddenSearchInput()"
                                    class="action-button">
                                    {{ isCollected ? '取消收藏' : '收藏商品' }}
                                </i-button>
                            </div>
                        </template>

                        <!-- 通知功能 - 如果商品支持通知 -->
                        <div v-if="selGoods.state == 1 && !batchOrderMode">
                            <!-- 通知类型选择 -->
                            <el-form-item label="通知类型">
                                <el-select v-model="notificationType" placeholder="请选择通知类型" style="width: 100%;"
                                    size="small">
                                    <el-option label="邮件通知" value="email"></el-option>
                                    <el-option label="wxpush通知" value="wxpush"></el-option>
                                </el-select>
                            </el-form-item>

                            <!-- 通知参数输入框 - 根据通知类型动态变化 -->
                            <el-form-item :label="getNotificationParamLabel()">
                                <!-- 邮件通知时显示邮箱输入框 -->
                                <i-input key="email" v-if="notificationType == 'email'"
                                    @on-blur="inputFun('notificationParam')" clearable v-model="notificationParam"
                                    placeholder="请输入通知邮箱，如：QQ号@qq.com">
                                </i-input>

                                <!-- wxpush通知时显示UID输入框和获取UID按钮 -->
                                <i-input key="wxpush" v-if="notificationType == 'wxpush'"
                                    @on-blur="inputFun('notificationParam')" v-model="notificationParam"
                                    placeholder="（非必填）请输入SPT">
                                    <i-button @click="getWxpushUID" slot="append">获取SPT</i-button>
                                </i-input>
                                <div style="line-height: 20px;margin-top:5px;color:#80848f">
                                    使用微信扫码，将您的通知链接填写进去，当您的订单状态发生变化时会给您发送通知！额外费用：{{selGoods.state_price}}元</div>
                                <i-button type="primary" ref="testMessage" @click="testMessage"
                                    style="margin-top: 10px;" v-if="notificationType == 'wxpush'">测试消息接收</i-button>
                            </el-form-item>
                            <!--  -->

                            <!-- 原有的通知链接输入框 -->
                            <!-- <el-form-item label="通知链接">
                                <i-input @on-blur="inputFun('qq')" clearable v-model="data.qq" placeholder="微信通知链接">
                                    <span slot="prepend">非必填</span>
                                    <i-button @click="window.open('https://push.showdoc.com.cn/#/push')"
                                        slot="append">获取通知链接</i-button>
                                </i-input>
                                <div style="line-height: 20px;margin-top:5px;color:#80848f">
                                    使用微信扫码，将您的通知链接填写进去，当您的订单状态发生变化时会给您发送通知！额外费用：{{selGoods.state_price}}元</div>
                            </el-form-item> -->
                        </div>
                        <br>
                        <br>
                    </el-form>
                    <div v-if="<?= $conf['is_visit'] ?> == 1" style="text-align: center;">
                        今日人数：<?= count(array_keys($DoMain['ips'])) ?> 人 | 总人数：<?= $DoMain['zh_sum'] ?> 人 |
                        今日访问：<?= $DoMain['count'] ?> 次 | 总访问：<?= $DoMain['zh_num'] ?> 次
                        <br />
                        <br />
                    </div>
                    <?php if (!empty($conf['add_time'])) { ?>
                        <div style="text-align: center; color: #80848f; font-size: 13px;">
                            网站已运行：<span id="runtime"></span>
                            <br />
                            <br />
                        </div>
                    <?php } ?>
                    <i-button v-if="selGoods.sd == 1" style="width: 100%;" :loading="loading" type="warning"
                        @click="modal14 = true">
                        填 写 课 程
                    </i-button>

                    <div v-if="wk.length > 0">
                        <el-divider><span style="color:#909399">选 择 课 程</span></el-divider>
                        
                        <!-- 批量模式：使用折叠面板展示 -->
                        <div v-if="batchOrderMode">
                            <el-collapse v-model="activeCollapseNames" @change="handleCollapseChange">
                                <el-collapse-item v-for="(accountCourses, index) in groupedCoursesByAccount" :key="index" :name="index.toString()">
                                    <template slot="title">
                                        <div style="width: 100%; display: flex; justify-content: space-between; align-items: center; padding-right: 10px;">
                                            <span style="font-weight: bold; color: #409EFF;">
                                                <i class="el-icon-user"></i> {{ accountCourses.account }}
                                            </span>
                                            <el-tag size="mini" type="info">
                                                {{ accountCourses.school }}
                                            </el-tag>
                                            <el-tag size="mini" type="success">
                                                {{ accountCourses.courses.length }} 门课程
                                            </el-tag>
                                        </div>
                                    </template>
                                    <el-table 
                                        size="mini" 
                                        :data="accountCourses.courses" 
                                        @selection-change="(selection) => handleAccountSelectionChange(selection, accountCourses.account)"
                                        style="width: 100%">
                                        <el-table-column type="selection" width="55"></el-table-column>
                                        <el-table-column label="课程名字" prop="name" show-overflow-tooltip></el-table-column>
                                        <el-table-column label="课程ID" width="120">
                                            <template slot-scope="e">
                                                <span style="font-size: 12px;">{{e.row.id ? e.row.id : '无ID'}}</span>
                                            </template>
                                        </el-table-column>
                                    </el-table>
                                </el-collapse-item>
                            </el-collapse>
                        </div>
                        
                        <!-- 单个模式：使用原来的表格展示 -->
                        <el-table v-else size="mini" height="300px" @selection-change="handleSelectionChange" :data="wk">
                            <el-table-column type="selection" width="55">
                            </el-table-column>
                            <el-table-column label="课程名字" prop="name"></el-table-column>
                            <el-table-column label="课程ID" width="100">
                                <template slot-scope="e">
                                    {{e.row.id?e.row.id:'无ID'}}
                                </template>
                            </el-table-column>
                        </el-table>
                    </div>
                    
                    <!-- 支付按钮区域：独立于课程表格，网课需要查课结果，自营商品选中后直接显示 -->
                    <div v-if="wk.length > 0 || (selGoods.id && !needSearchCourse() && !batchOrderMode)">

                        <div
                            style="font-weight: bold;font-size: 13px;color:#ff0000be;text-align: center;margin-top:10px;margin-bottom:-10px;">
                            <template v-if="needSearchCourse()">
                                <span v-if="multipleSelection.length == 0">
                                    请选择课程
                                </span>
                                <span v-else>
                                    已选择 {{multipleSelection.length}} 门课程，
                                </span>
                            </template>
                            <template v-else>
                                <span>已选择商品：{{selGoods.name}}，</span>
                            </template>
                            订单金额：{{getPrice()}} 元
                        </div>

                        <el-divider>
                            <span style="color:#909399">
                                <i class="el-icon-wallet"></i>
                                在线支付
                            </span>
                        </el-divider>
                        <div style="text-align: center;">
                            <!-- 批量模式：只显示余额支付 -->
                            <template v-if="batchOrderMode">
                                <?php
                                if ($conf['type_money'] == 1 && $UserData) {
                                    ?>
                                    <i-button style="border-radius: 5px;" size="mini" @click="add('type_money',2)"
                                        type="error">余额支付</i-button>
                                    <?php
                                }
                                ?>
                            </template>
                            
                            <!-- 单个下单模式：显示所有支付方式 -->
                            <template v-else>
                                <i-button style="border-radius: 5px;" size="mini" v-if="<?= $conf['qqpay'] ?> == 1"
                                    @click="add('qqpay',2)" type="warning">QQ</i-button>
                                <i-button style="border-radius: 5px;" size="mini" v-if="<?= $conf['wxpay'] ?> == 1"
                                    @click="add('wxpay',2)" type="success">微信</i-button>
                                <i-button style="border-radius: 5px;" size="mini" v-if="<?= $conf['alipay'] ?> == 1"
                                    @click="add('alipay',2)" type="primary">支付宝</i-button>
                                <i-button style="border-radius: 5px;" size="mini" v-if="<?= $conf['money'] ?> == 1"
                                    @click="add('money',1)" type="info">余额卡密</i-button>
                                <?php
                                if ($conf['type_money'] == 1 && $UserData) {
                                    ?>
                                    <i-button style="border-radius: 5px;" size="mini" @click="add('type_money',2)"
                                        type="error">余额支付</i-button>
                                    <?php
                                }
                                ?>

                                <i-button style="border-radius: 5px;" size="mini" v-if="<?= $conf['examine'] ?> == 1"
                                    @click="modal13 = true" type="info">提交审核</i-button>
                            </template>
                        </div>
                    </div>
                </el-card>
                <?php if (function_exists('jitong_echo_preview_bar')) { jitong_echo_preview_bar(); } ?>
                <br>
            </div>
        </div>
        <Modal @on-ok="shenhe" v-model="modal13" title="请输入提交秘钥">
            <i-input v-model="data.keys"></i-input>
        </Modal>
        <Modal @on-ok="shenhe" v-model="moneyCode" title="余额不足，需要另外支付！">
            <Alert type="warning" show-icon>{{msg}}</Alert>
            <br>
            <p>请选择支付方式以补齐差价！</p>
            <p style="color:red">注意：选中下面支付后卡密会被直接使用，无论是否支付成功，请务必扫码支付！如有问题请联系平台客服！！！！！</p>
            <div slot="footer">
                <i-button type="text" @click="moneyCode = false">取消</i-button>
                <i-button style="border-radius: 5px;" size="mini" v-if="<?= $conf['qqpay'] ?> == 1"
                    @click="add2('qqpay',2)" type="warning">QQ</i-button>
                <i-button style="border-radius: 5px;" size="mini" v-if="<?= $conf['wxpay'] ?> == 1"
                    @click="add2('wxpay',2)" type="success">微信</i-button>
                <i-button style="border-radius: 5px;" size="mini" v-if="<?= $conf['alipay'] ?> == 1"
                    @click="add2('alipay',2)" type="primary">支付宝</i-button>
            </div>
        </Modal>
        <Modal @on-ok="addFun" v-model="modal14" title="请输入课程名字">
            <i-input v-model="kcname"></i-input>
        </Modal>



        <div style="height: 200px;width: 100%;">

        </div>

        <!-- 侧边栏悬浮导航按钮 -->
        <div class="floating-nav-wrapper"
            :class="{ 'dragging': isDragging }"
            :style="floatingNavStyle"
            @mouseenter="showNavMenu"
            @mouseleave="hideNavMenu">

            <!-- 主按钮 -->
            <div class="floating-nav-button"
                @click="toggleNavMenu"
                @mousedown="startDrag"
                @touchstart="startDrag"
                :class="{ 'expanded': isNavExpanded }">
                <i class="el-icon-menu floating-nav-icon"></i>
            </div>

            <!-- 展开的菜单 -->
            <transition name="nav-menu-slide">
                <div v-show="isNavExpanded" class="floating-nav-menu">
                    <div v-for="(tab, index) in navTabs"
                        :key="tab.key"
                        class="floating-nav-item"
                        :class="{ 'active': activeNavTab === index }"
                    @click="switchTab(index, tab.url, tab)">
                        <i :class="tab.icon" class="floating-nav-item-icon"></i>
                        <span class="floating-nav-item-text">{{ tab.text }}</span>
                </div>
            </div>
            </transition>
        </div>

        <Back-Top></Back-Top>

        <!-- 右上角未读通知提示弹窗 -->
        <transition name="unread-notice-alert">
            <div v-if="unreadNoticeAlertVisible && noticeUnreadCount > 0" 
                class="unread-notice-alert">
                <div class="unread-notice-content">
                    <div class="unread-notice-icon">
                        <i class="el-icon-bell"></i>
                    </div>
                    <div class="unread-notice-text">
                        <div class="unread-notice-title">您有 {{ noticeUnreadCount }} 条通知未读</div>
                    </div>
                    <div class="unread-notice-actions">
                        <i-button type="primary" size="small" @click="viewUnreadNotices">查看</i-button>
                        <i-button type="text" size="small" @click="unreadNoticeAlertVisible = false" 
                            style="color: #909399;">
                            <i class="el-icon-close"></i>
                        </i-button>
                    </div>
                </div>
            </div>
        </transition>

        <!-- 通知弹窗 -->
        <Modal
            v-model="noticeVisible"
            title="公告通知"
            width="600"
            :mask-closable="true"
            :closable="true"
            class-name="notice-modal">
            <div v-loading="noticeLoading" style="min-height: 300px; max-height: 600px; overflow-y: auto;">
                <div v-if="noticeList.length === 0 && !noticeLoading" 
                    style="text-align: center; padding: 50px 20px; color: #909399;">
                    <i class="el-icon-bell" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                    <p>暂无通知</p>
                </div>
                <div v-else style="padding: 10px;">
                    <div v-for="notice in noticeList" :key="notice.id" 
                        class="notice-item" 
                        :class="{ 'unread': notice.is_read === 0 }"
                        @click="viewNoticeDetail(notice)">
                        <div class="notice-header">
                            <span class="notice-title" :style="{fontWeight: notice.is_read === 0 ? 'bold' : 'normal'}">
                                {{ notice.title }}
                            </span>
                            <el-badge v-if="notice.is_read === 0" value="未读" class="notice-status-badge"></el-badge>
                        </div>
                        <div class="notice-footer">
                            <span class="notice-time">{{ notice.addtime }}</span>
                            <span class="notice-read-count">已读：{{ notice.read_count || 0 }}人</span>
                        </div>
                    </div>
                </div>
            </div>
            <div slot="footer">
                <i-button @click="noticeVisible = false">关闭</i-button>
            </div>
        </Modal>
    </div>
<?php if (function_exists('jitong_echo_footer_bar')) { jitong_echo_footer_bar(); } ?>
</body>
<script src="/admin/assets/js/vue.min.js?t=<?= $version ?>"></script>
<script src="/admin/assets/js/element.index.min.js?t=<?= $version ?>" type="application/javascript"></script>
<script src="/admin/assets/js/jquery.min.js?t=<?= $version ?>" type="application/javascript"></script>
<script src="/admin/assets/js/layui.min.js?t=<?= $version ?>" type="application/javascript"></script>
<script src="/admin/assets/js/iview.min.js?t=<?= $version ?>" type="application/javascript"></script>
<script src="/admin/assets/js/ajax.js?t=<?= $version ?>"></script>
<script src="/admin/assets/js/vant.min.js?t=<?= $version ?>" type="application/javascript"></script>
<?= $conf['script'] ?>
<script>
    // 添加页面资源加载完成时间统计
    window.onload = function() {
        // 获取页面加载完成时间
        const loadTime = performance.now();
        console.log('页面所有资源加载完成耗时：' + Math.round(loadTime) + ' ms');
        // 注册Service Worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js')
                .then(function(registration) {
                    console.log('Service Worker 注册成功，作用域为：', registration.scope);
                })
                .catch(function(error) {
                    console.log('Service Worker 注册失败：', error);
                });
        }
        // 获取静态资源（JS、CSS）加载信息
        if (window.performance && window.performance.getEntriesByType) {
            const resources = window.performance.getEntriesByType('resource');

            // 筛选JS和CSS资源
            const jsResources = resources.filter(res => res.initiatorType === 'script');
            const cssResources = resources.filter(res => res.initiatorType === 'link' && res.name.endsWith('.css'));

            // 计算JS资源加载耗时
            let totalJsTime = 0;
            let totalJsSize = 0;
            jsResources.forEach(res => {
                totalJsTime += res.responseEnd - res.startTime;
                totalJsSize += res.transferSize || 0;
            });

            // 计算CSS资源加载耗时
            let totalCssTime = 0;
            let totalCssSize = 0;
            cssResources.forEach(res => {
                totalCssTime += res.responseEnd - res.startTime;
                totalCssSize += res.transferSize || 0;
            });

            console.log('JS资源数量：' + jsResources.length);
            console.log('JS资源总大小：' + Math.round(totalJsSize / 1024) + ' KB');
            console.log('JS资源加载总耗时：' + Math.round(totalJsTime) + ' ms');

            console.log('CSS资源数量：' + cssResources.length);
            console.log('CSS资源总大小：' + Math.round(totalCssSize / 1024) + ' KB');
            console.log('CSS资源加载总耗时：' + Math.round(totalCssTime) + ' ms');

            // 输出加载时间最长的资源（前5个）
            const slowestResources = [...jsResources, ...cssResources]
                .sort((a, b) => (b.responseEnd - b.startTime) - (a.responseEnd - a.startTime))
                .slice(0, 5);

            console.log('加载最慢的静态资源：');
            slowestResources.forEach(res => {
                const fileName = res.name.split('/').pop();
                console.log(`${fileName}: ${Math.round(res.responseEnd - res.startTime)} ms`);
            });
        }
    };
    let vue = new Vue({
        el: '#app',
        data() {
            return {
                msg: "",
                kcname: "",
                modal14: false,
                goodsList: [],
                keys: "",
                moneyCode: false,
                modal13: false,
                active: 0,
                UserData: false,
                cid: -1,
                loading: false,
                classList: [],
                inform: {},
                data: {},
                out_trade_no: "",
                goods: [],
                wk: [],
                multipleSelection: [],
                selGoods: {},
                priceList: {},
                money_token: "",
                notificationType: "", // 默认选择wxpush通知
                notificationParam: "", // 通知参数
                isCollected: false, // 是否已收藏当前商品
                // 批量下单相关数据
                batchOrderMode: false, // 是否开启批量下单模式
                batchAccountsText: "", // 批量账号文本
                batchAccounts: [], // 解析后的批量账号数组
                activeCollapseNames: [], // 激活的折叠面板
                accountSelections: {}, // 存储每个账号的选中课程
                // 侧边栏悬浮导航相关数据
                activeNavTab: 0, // 首页激活"首页"（索引0）
                isNavExpanded: false, // 导航菜单是否展开
                isDragging: false, // 是否正在拖动
                dragStartX: 0, // 拖动起始X坐标
                dragStartY: 0, // 拖动起始Y坐标
                floatingNavPosition: {
                    right: 20, // 距离右侧的距离
                    bottom: 100 // 距离底部的距离
                },
                clickTimer: null, // 点击计时器，用于区分点击和拖动
                hasMoved: false, // 是否已经移动过
                hoverTimer: null, // 鼠标悬停计时器
                navTabs: [{
                        key: 'home',
                        text: '首页',
                        icon: 'el-icon-house',
                        url: '/'
                    },
                    {
                        key: 'order',
                        text: '查单',
                        icon: 'el-icon-tickets',
                        url: '/?mod=order'
                    },
                    {
                        key: 'notice',
                        text: '通知',
                        icon: 'el-icon-bell',
                        url: null // 通知不需要跳转，点击后打开弹窗
                    }
                    <?php if ($conf['user_code'] == 1) { ?>, {
                            key: 'user',
                            text: '我的',
                            icon: 'el-icon-user-solid',
                            url: '/user'
                        }
                    <?php } ?>
                ],
                // 通知相关数据
                noticeVisible: false, // 通知弹窗是否显示
                noticeList: [], // 通知列表
                noticeLoading: false, // 通知加载状态
                noticeUnreadCount: 0, // 未读通知数量
                unreadNoticeAlertVisible: false // 右上角未读通知提示弹窗是否显示
            }
        },
        mounted() {
            this.getInform();

            this.getUserData();

            // 检查URL参数是否有pt参数
            this.checkUrlParams();

            // 初始化获取未读通知数量
            this.getNoticeList();

            // 初始化运行时间计时器
            <?php if (!empty($conf['add_time'])) { ?>
                this.startRuntimeTimer();
            <?php } ?>

            // 检查是否有预设的导航状态
            const presetNavTab = sessionStorage.getItem('presetNavTab');
            if (presetNavTab !== null) {
                this.activeNavTab = parseInt(presetNavTab);
                sessionStorage.removeItem('presetNavTab'); // 使用后清除
            }

            // 初始化悬浮导航
            setTimeout(() => {
                console.log('🎯 首页悬浮导航初始化:', {
                    activeNavTab: this.activeNavTab,
                    navTabsLength: this.navTabs.length
                });

                // 恢复页面透明度
                document.body.style.opacity = '1';
            }, 200);

            // 添加全局事件监听
            document.addEventListener('mousemove', this.onDrag);
            document.addEventListener('mouseup', this.endDrag);
            document.addEventListener('touchmove', this.onDrag);
            document.addEventListener('touchend', this.endDrag);

            <?php

            if (!empty($conf['content'])) {
                ?>
                if (this.isMobile()) {

                    this.$dialog.alert({
                        title: '用户须知',
                        message: `<?= $conf['content'] ?>`,
                        theme: 'round-button'
                    }).then(() => {

                    });
                } else {
                    <?php

                    ?>
                    this.$Modal.warning({
                        title: '用户须知',
                        content: `<?= $conf['content'] ?>`
                    });
                }
                <?php
            }

            ?>
        },
        computed: {
            // 悬浮导航位置样式
            floatingNavStyle() {
                return {
                    right: this.floatingNavPosition.right + 'px',
                    bottom: this.floatingNavPosition.bottom + 'px'
                };
            },
            // 按账号分组课程
            groupedCoursesByAccount() {
                if (!this.batchOrderMode || !this.wk || this.wk.length === 0) {
                    return [];
                }
                
                // 使用 Map 来分组
                const groupMap = new Map();
                
                this.wk.forEach(course => {
                    const account = course._account || '未知账号';
                    const school = course._school || '未知学校';
                    
                    if (!groupMap.has(account)) {
                        groupMap.set(account, {
                            account: account,
                            school: school,
                            courses: []
                        });
                    }
                    
                    groupMap.get(account).courses.push(course);
                });
                
                // 转换为数组并返回
                return Array.from(groupMap.values());
        },
            // 判断是否启用批量下单功能（计算属性，自动缓存）
            isBatchOrderEnabled() {
                if (!this.selGoods || !this.selGoods.id) {
                    return false;
                }
                
                // 优先检查 batch_order 字段（goodslist2 接口会直接返回这个字段）
                if (this.selGoods.batch_order !== undefined) {
                    return this.selGoods.batch_order === 1 || this.selGoods.batch_order === '1';
                }
                
                // 如果没有 batch_order 字段，检查 extend 配置
                try {
                    if (this.selGoods.extend) {
                        const extendData = typeof this.selGoods.extend === 'string' ?
                            JSON.parse(this.selGoods.extend) :
                            this.selGoods.extend;
                        
                        return extendData.batch_order === '1' || extendData.batch_order === 1;
                    }
                } catch (e) {
                    // 解析失败时返回 false
                }
                return false;
            }
            },
        methods: {
            // 切换下单模式
            switchOrderMode(isBatch) {
                if (isBatch) {
                    // 切换到批量模式时，先检查用户登录状态和余额支付开关
                    <?php if (!$UserData) { ?>
                        this.$Message.warning('批量下单需要先登录账户！');
                        return;
                    <?php } ?>
                    
                    <?php if ($conf['type_money'] != 1) { ?>
                        this.$Message.warning('批量下单功能未开启，请联系管理员！');
                        return;
                    <?php } ?>
                    
                    // 通过检测后，切换到批量模式
                    this.batchOrderMode = true;
                    // 清空单个下单的数据
                    this.data = {
                        pt: this.selGoods.id
                    };
                    this.wk = [];
                    this.multipleSelection = [];
                    this.accountSelections = {};
                    this.activeCollapseNames = [];
                } else {
                    // 切换回单个模式时清空批量数据
                    this.batchOrderMode = false;
                    this.batchAccountsText = "";
                    this.batchAccounts = [];
                    this.wk = [];
                    this.multipleSelection = [];
                    this.accountSelections = {};
                    this.activeCollapseNames = [];
                }
            },
            // 解析批量账号文本
            parseBatchAccounts() {
                const lines = this.batchAccountsText.trim().split('\n');
                const accounts = [];
                const inputFields = this.getInputFieldsWithType();
                
                for (let i = 0; i < lines.length; i++) {
                    const line = lines[i].trim();
                    if (!line) continue;
                    
                    // 使用空格分隔（支持多个连续空格）
                    const parts = line.split(/\s+/);
                    
                    // 自动判断格式
                    let school, user, pass;
                    
                    if (parts.length === 2) {
                        // 格式：账号 密码（无学校）
                        school = '自动获取';
                        user = parts[0].trim();
                        pass = parts[1].trim();
                    } else if (parts.length >= 3) {
                        // 格式：学校 账号 密码
                        school = parts[0].trim();
                        user = parts[1].trim();
                        pass = parts[2].trim();
                    } else {
                        // 格式错误
                        this.$Message.warning(`第 ${i + 1} 行格式不正确，应为：学校 账号 密码 或 账号 密码（使用空格分隔）`);
                        return null;
                    }
                    
                    // 构建账号对象，使用固定的字段名
                    const account = {
                        school: school, // 学校（自动获取或用户输入）
                        user: user, // 账号
                        pass: pass, // 密码
                        pt: this.selGoods.id // 商品id
                    };
                    
                    // 如果有更多字段（索引从3开始），根据输入框配置动态添加
                    for (let j = 3; j < parts.length && j < inputFields.length; j++) {
                        // 使用输入框的label作为字段名，如果没有就用索引
                        const fieldName = inputFields[j].label || `field_${j}`;
                        account[fieldName] = parts[j].trim();
                    }
                    
                    accounts.push(account);
                }
                
                return accounts;
            },
            // 批量查询课程 - 循环调用getWk接口
            async batchGetWk() {
                // 解析批量账号
                const accounts = this.parseBatchAccounts();
                if (!accounts || accounts.length === 0) {
                    this.$Message.warning('请输入有效的账号信息');
                    return;
                }
                
                this.batchAccounts = accounts;
                this.loading = true;
                
                // 清空之前的课程和选择
                this.wk = [];
                this.multipleSelection = [];
                this.accountSelections = {};
                
                let successCount = 0;
                let totalCourses = 0;
                
                // 显示进度提示
                this.$Message.info(`开始查询 ${accounts.length} 个账号的课程...`);
                
                // 循环调用getWk接口
                for (let i = 0; i < accounts.length; i++) {
                    const account = accounts[i];
                    
                    try {
                        // 更新进度提示
                        console.log(`正在查询第 ${i + 1}/${accounts.length} 个账号: ${account.user}`);
                        
                        // 构建请求数据 - 使用索引作为key
                        const requestData = {
                            pt: this.selGoods.id,
                            0: account.school, // 学校
                            1: account.user, // 账号
                            2: account.pass // 密码
                        };
                        
                        // 如果有更多字段，添加到requestData
                        const inputFields = this.getInputFieldsWithType();
                        for (let j = 3; j < inputFields.length; j++) {
                            const fieldName = `field_${j}`;
                            if (account[fieldName]) {
                                requestData[j] = account[fieldName];
                            }
                        }
                        
                        // 调用getWk接口
                        const res = await window.req("api.php?act=getWk", requestData, this);
                        
                        if (res.code == 1 && res.data && res.data.length > 0) {
                            // 为每个课程添加账号信息标记
                            res.data.forEach(course => {
                                course._account = account.user;
                                course._school = account.school;
                            });
                            
                            // 将课程添加到wk数组
                            this.wk = this.wk.concat(res.data);
                            totalCourses += res.data.length;
                            successCount++;
                            
                            console.log(`账号 ${account.user} 查询成功，获取到 ${res.data.length} 门课程`);
                        } else {
                            console.log(`账号 ${account.user} 查询失败或无课程: ${res.msg || '未知错误'}`);
                        }
                        
                        // 等待2秒后再进行下一次查询（最后一个账号不需要等待）
                        if (i < accounts.length - 1) {
                            await new Promise(resolve => setTimeout(resolve, 2000));
                        }
                        
                    } catch (error) {
                        console.error(`账号 ${account.user} 查询出错:`, error);
                    }
                }
                
                this.loading = false;
                
                // 查询完成后的处理
                if (this.wk.length > 0) {
                    // 自动展开所有折叠面板
                    this.$nextTick(() => {
                        const groupedData = this.groupedCoursesByAccount;
                        this.activeCollapseNames = groupedData.map((_, index) => index.toString());
                    });
                    
                    // 显示统计信息
                    this.$Message.success(`查询完成！共查询 ${accounts.length} 个账号，成功 ${successCount} 个，获取到 ${totalCourses} 门课程`);
                    
                    // 滚动到课程选择区域
                    this.$nextTick(() => {
                        window.scrollBy(0, 300);
                    });
                } else {
                    this.$Message.warning('未查询到任何课程，请检查账号信息是否正确');
                }
            },
            // 处理账号面板内的课程选择变化
            handleAccountSelectionChange(selection, account) {
                // 保存该账号的选中课程
                this.$set(this.accountSelections, account, selection);
                
                // 合并所有账号的选中课程
                this.multipleSelection = [];
                Object.values(this.accountSelections).forEach(accountSelection => {
                    this.multipleSelection = this.multipleSelection.concat(accountSelection);
                });
            },
            // 处理折叠面板变化
            handleCollapseChange(activeNames) {
                console.log('当前展开的面板:', activeNames);
            },
            // 开始拖动
            startDrag(e) {
                // 只在实际拖动时才阻止默认行为，不要一开始就阻止
                this.isDragging = true;
                this.hasMoved = false;

                const clientX = e.type === 'touchstart' ? e.touches[0].clientX : e.clientX;
                const clientY = e.type === 'touchstart' ? e.touches[0].clientY : e.clientY;

                this.dragStartX = clientX;
                this.dragStartY = clientY;
            },
            // 拖动中
            onDrag(e) {
                if (!this.isDragging) return;

                const clientX = e.type === 'touchmove' ? e.touches[0].clientX : e.clientX;
                const clientY = e.type === 'touchmove' ? e.touches[0].clientY : e.clientY;

                const deltaX = this.dragStartX - clientX;
                const deltaY = this.dragStartY - clientY;

                // 如果移动超过5px，认为是拖动而不是点击
                if (Math.abs(deltaX) > 5 || Math.abs(deltaY) > 5) {
                    this.hasMoved = true;
                    // 只有在确认是拖动时才阻止默认行为
                    e.preventDefault();
                }

                // 只有在确认拖动后才更新位置
                if (this.hasMoved) {
                    // 更新位置
                    const newRight = this.floatingNavPosition.right + deltaX;
                    const newBottom = this.floatingNavPosition.bottom + deltaY;

                    // 限制边界
                    const maxRight = window.innerWidth - 60;
                    const maxBottom = window.innerHeight - 60;

                    this.floatingNavPosition.right = Math.max(10, Math.min(maxRight, newRight));
                    this.floatingNavPosition.bottom = Math.max(10, Math.min(maxBottom, newBottom));

                    this.dragStartX = clientX;
                    this.dragStartY = clientY;
                }
            },
            // 结束拖动
            endDrag() {
                if (this.isDragging) {
                    this.isDragging = false;
                }
            },
            // 切换导航菜单（点击）
            toggleNavMenu(e) {
                // 如果刚刚拖动过，不触发展开
                if (this.hasMoved) {
                    this.hasMoved = false;
                    return;
                }

                // 所有设备（包括PC和移动端）都支持点击展开/收起
                this.isNavExpanded = !this.isNavExpanded;
            },
            // 显示导航菜单（鼠标悬停 - PC端）
            showNavMenu() {
                if (!this.isMobile()) {
                    // 清除之前的计时器
                    if (this.hoverTimer) {
                        clearTimeout(this.hoverTimer);
                    }
                    // 延迟200ms展开，避免误触
                    this.hoverTimer = setTimeout(() => {
                        this.isNavExpanded = true;
                    }, 200);
                }
            },
            // 隐藏导航菜单（鼠标离开 - PC端）
            hideNavMenu() {
                if (!this.isMobile()) {
                    // 清除展开计时器
                    if (this.hoverTimer) {
                        clearTimeout(this.hoverTimer);
                    }
                    // 延迟300ms收起，给用户时间移动到菜单上
                    this.hoverTimer = setTimeout(() => {
                        this.isNavExpanded = false;
                    }, 300);
                }
            },
            // 切换导航tab
            switchTab(index, url, tab) {
                // 如果是通知菜单，打开通知弹窗
                if (tab && tab.key === 'notice') {
                    // 收起菜单
                    this.isNavExpanded = false;
                    // 打开通知弹窗
                    this.openNoticeDrawer();
                    return;
                }

                // 如果是当前页面，不需要跳转
                const currentUrl = window.location.pathname + window.location.search;
                if (url === currentUrl) {
                    // 收起菜单
                    this.isNavExpanded = false;
                    return;
                }

                // 立即更新激活状态
                this.activeNavTab = index;

                // 添加页面切换加载状态
                document.body.style.opacity = '0.95';
                document.body.style.transition = 'opacity 0.2s ease';

                // 预设目标页面的激活状态到sessionStorage
                if (url.includes('mod=order')) {
                    sessionStorage.setItem('presetNavTab', '1'); // 订单页面
                } else if (url.includes('/user')) {
                    sessionStorage.setItem('presetNavTab', '2'); // 用户页面
                } else {
                    sessionStorage.setItem('presetNavTab', '0'); // 首页
                }

                // 延迟跳转
                setTimeout(() => {
                    location.href = url;
                }, 150);
            },
            // 获取通知列表
            getNoticeList(showAlert = true) {
                this.noticeLoading = true;
                window.req("api.php?act=getHomeNoticeList", {
                    page: 1,
                    limit: 10
                }, this).then(res => {
                    this.noticeLoading = false;
                    if (res.code == 1) {
                        this.noticeList = res.data || [];
                        // 计算未读数量
                        const previousUnreadCount = this.noticeUnreadCount;
                        this.noticeUnreadCount = this.noticeList.filter(item => item.is_read === 0).length;
                        
                        // 如果有未读通知且之前没有未读（首次加载或新增未读），显示右上角提示弹窗
                        if (showAlert && this.noticeUnreadCount > 0 && previousUnreadCount === 0) {
                            this.showUnreadNoticeAlert();
                        }
                    } else {
                        this.noticeList = [];
                        this.noticeUnreadCount = 0;
                    }
                }).catch(err => {
                    this.noticeLoading = false;
                    this.$Message.error('获取通知列表失败');
                });
            },
            // 显示未读通知提示弹窗
            showUnreadNoticeAlert() {
                this.unreadNoticeAlertVisible = true;
                // 5秒后自动关闭
                setTimeout(() => {
                    this.unreadNoticeAlertVisible = false;
                }, 5000);
            },
            // 关闭未读通知提示弹窗并打开通知详情
            viewUnreadNotices() {
                this.unreadNoticeAlertVisible = false;
                this.openNoticeDrawer();
            },
            // 打开通知弹窗
            openNoticeDrawer() {
                this.noticeVisible = true;
                // 主动打开时不显示提示弹窗
                this.getNoticeList(false);
            },
            // 查看通知详情
            viewNoticeDetail(notice) {
                // 如果未读，标记为已读
                if (notice.is_read === 0) {
                    this.markNoticeRead(notice.id);
                }
                // 显示详情（可以使用Modal或跳转到详情页）
                this.$Modal.info({
                    title: notice.title,
                    width: 600,
                    content: `<div style="line-height: 1.8; padding: 20px;">${notice.content}</div>
                        <div style="margin-top: 15px; color: #909399; font-size: 12px;">
                            发布时间：${notice.addtime}
                        </div>`
                });
            },
            // 获取通知预览内容（去除HTML标签，只显示文本）
            getNoticePreview(content) {
                if (!content) return '';
                // 创建一个临时div来解析HTML
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = content;
                // 获取纯文本内容
                const text = tempDiv.textContent || tempDiv.innerText || '';
                // 限制长度
                return text.length > 100 ? text.substring(0, 100) + '...' : text;
            },
            // 标记通知为已读
            markNoticeRead(noticeId) {
                window.req("api.php?act=markNoticeRead", {
                    notice_id: noticeId
                }, this).then(res => {
                    if (res.code == 1) {
                        // 更新本地列表中的已读状态
                        const notice = this.noticeList.find(item => item.id == noticeId);
                        if (notice) {
                            notice.is_read = 1;
                            this.noticeUnreadCount = Math.max(0, this.noticeUnreadCount - 1);
                        }
                    }
                }).catch(err => {
                    // 静默失败
                });
            },
            testMessage() {
                this.$refs.testMessage.loading = true;
                if (!this.notificationParam) {
                    this.$refs.testMessage.loading = false;
                    this.$Message.warning('请输入通知SPT');
                    return;
                }
                window.req("api.php?act=testMessage", {
                    notificationParam: this.notificationParam
                }, this).then(res => {
                    this.$refs.testMessage.loading = false;
                    this.$Message.success(res.msg);
                });
            },
            // 获取动态输入框字段（兼容新旧格式）
            getInputFields() {
                // 只有选择了商品才返回输入框字段
                if (this.selGoods && this.selGoods.id) {
                    if (this.selGoods.input && Array.isArray(this.selGoods.input)) {
                        // 后端直接返回对象数组，提取name字段
                        return this.selGoods.input.map(item => item.name);
                    }
                    // 如果商品没有配置input字段，返回默认字段
                    return ['学校', '账号', '密码'];
                }
                // 没有选择商品时返回空数组
                return [];
            },
            // 获取带有type字段的完整输入框配置
            getInputFieldsWithType() {
                if (!this.selGoods || !this.selGoods.id || !this.selGoods.input) {
                    return [];
                }

                // 如果是数组格式（新格式），直接返回
                if (Array.isArray(this.selGoods.input)) {
                    return this.selGoods.input;
                }

                // 如果是字符串格式，尝试解析
                if (typeof this.selGoods.input === 'string') {
                    try {
                        // 尝试解析JSON格式
                        const parsed = JSON.parse(this.selGoods.input);
                        if (Array.isArray(parsed)) {
                            return parsed;
                        }
                    } catch (e) {
                        // JSON解析失败，按旧格式处理
                        const fields = this.selGoods.input.split('|').filter(field => field.trim());
                        return fields.map(field => {
                            field = field.trim();
                            // 检查是否为旧的单选框格式 (name:option1#value1,option2#value2)
                            if (field.includes(':')) {
                                const [label, optionsString] = field.split(':', 2);
                                const options = optionsString.split(',').map(opt => {
                                    const [optLabel, value] = opt.split('#', 2);
                                    return {
                                        label: optLabel.trim(),
                                        value: value.trim()
                                    };
                                }).filter(opt => opt.label && opt.value);

                                return {
                                    label: label.trim(),
                                    types: 2,
                                    placeholder: `请选择${label.trim()}`,
                                    data: options,
                                    readonly: false
                                };
                            } else {
                                return {
                                    label: field,
                                    types: 1,
                                    placeholder: `请输入${field}`,
                                    readonly: false
                                };
                            }
                        });
                    }
                }

                return [];
            },
            // 判断输入框是否应该显示
            shouldShowInput(index) {
                const inputFields = this.getInputFieldsWithType();
                if (!inputFields[index]) {
                    return false;
                }

                // 检查是否隐藏字段
                if (inputFields[index].hidden === true) {
                    return false;
                }

                // 显示所有类型的输入框（1: 文本, 2: 单选, 3: 课程ID, 4: 查课）
                return [1, 2, 3, 4].includes(inputFields[index].types);
            },
            // 检查是否有隐藏的查课输入框
            hasHiddenSearchInput() {
                if (!this.selGoods || !this.selGoods.id) {
                    return false;
                }

                const inputFields = this.getInputFieldsWithType();
                return inputFields.some(field => field.types === 4 && field.hidden === true);
            },
            // 检查商品是否需要查课（根据deliver字段：1=网课需要查课，2=自营不需要查课）
            needSearchCourse() {
                if (!this.selGoods || !this.selGoods.id) {
                    return false;
                }
                // deliver=1表示网课，需要查课；deliver=2表示自营商品，不需要查课
                return this.selGoods.deliver == 1;
            },
            // 根据输入框标签和索引获取对应的数据键名
            getInputKey(label, index) {
                // 直接使用索引作为键名
                return index.toString();
            },
            // 获取输入框的占位符文本
            getPlaceholder(label, index) {
                const inputFields = this.getInputFieldsWithType();
                if (inputFields[index] && inputFields[index].placeholder) {
                    return inputFields[index].placeholder;
                }

                // 如果后端没有提供占位符，使用默认文本
                return '请填写' + label;
            },
            // 获取输入框标签 - 兼容新旧格式
            getInputLabel(inputField) {
                // 如果是对象格式（新格式），返回 label 属性
                if (typeof inputField === 'object' && inputField !== null) {
                    return inputField.label || inputField.name || '';
                }
                // 如果是字符串格式（旧格式），直接返回
                return inputField || '';
            },
            // 计算标签宽度
            getLabelWidth() {
                // 收集所有可能的标签
                const allLabels = [];

                // 固定标签
                if (this.inform.classCode == 1) {
                    allLabels.push('分类');
                }
                allLabels.push('平台');

                // 动态输入框标签（只计算显示的输入框）
                const inputFieldsWithType = this.getInputFieldsWithType();
                inputFieldsWithType.forEach((field, index) => {
                    if ([1, 2, 3, 4].includes(field.types)) { // 所有显示的输入框都计入宽度计算
                        allLabels.push(field.label || field.name || '');
                    }
                });

                // 通知相关标签
                if (this.selGoods && this.selGoods.state == 1) {
                    allLabels.push('通知类型');
                    allLabels.push(this.getNotificationParamLabel());
                    allLabels.push('通知链接');
                }

                // 如果没有标签，返回默认宽度
                if (allLabels.length === 0) {
                    return '50px';
                }

                // 计算最长标签的字符数
                const maxLabelLength = Math.max(...allLabels.map(label => this.getStringWidth(label)));

                // 根据字符数计算宽度，每个中文字符大约14px，英文字符约8px，加上一些边距
                const calculatedWidth = Math.max(50, maxLabelLength + 20);

                return calculatedWidth + 'px';
            },
            // 计算字符串显示宽度（粗略估算）
            getStringWidth(str) {
                let width = 0;
                for (let i = 0; i < str.length; i++) {
                    // 简单判断中文字符（Unicode范围）
                    if (str.charCodeAt(i) > 127) {
                        width += 14; // 中文字符宽度
                    } else {
                        width += 8; // 英文字符宽度
                    }
                }
                return width;
            },
            // 查课功能
            searchCourse(inputKey) {
                const searchValue = this.data[inputKey];
                if (!searchValue || !searchValue.trim()) {
                    this.$Message.warning('请输入搜索关键词');
                    return;
                }

                // 调用查课API
                const load = layer.load();
                window.req("api.php?act=searchCourse", {
                    keyword: searchValue.trim(),
                    pt: this.selGoods.id
                }, this).then(res => {
                    layer.close(load);
                    if (res.code == 1 && res.data && res.data.length > 0) {
                        // 查课成功，更新课程列表
                        this.wk = res.data;
                        this.$Message.success(`找到 ${res.data.length} 门相关课程`);
                        // 滚动到课程选择区域
                        this.$nextTick(() => {
                            window.scrollBy(0, 300);
                        });
                    } else {
                        this.$Message.warning(res.msg || '未找到相关课程');
                    }
                }).catch(err => {
                    layer.close(load);
                    this.$Message.error('查课失败，请重试');
                });
            },
            startRuntimeTimer() {
                // 建站时间戳（毫秒）
                const addTime = new Date('<?= $conf['add_time'] ?>').getTime();

                // 更新运行时间的函数
                const updateRuntime = () => {
                    const now = new Date().getTime();
                    const diff = now - addTime;

                    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((diff % (1000 * 60)) / 1000);

                    const runtimeEl = document.getElementById('runtime');
                    if (runtimeEl) {
                        runtimeEl.textContent = `${days} 天 ${hours} 小时 ${minutes} 分钟 ${seconds} 秒`;
                    }
                };

                // 立即执行一次
                updateRuntime();

                // 每秒更新一次
                setInterval(updateRuntime, 1000);
            },
            queryFun() {
                layer.prompt({
                    title: '请输入产品名字搜索',
                    formType: 3
                }, (pass, index) => {
                    layer.close(index);
                    window.req("api.php?act=goodsList", {
                        name: pass
                    }, this).then(res => {
                        if (res.code == 1) {
                            if (res.data.length > 0) {
                                this.$Message.success(res.msg);
                                this.goodsList = res.data;
                            } else {
                                this.$Message.info('没有找到相关商品');
                            }
                        } else {
                            this.goodsList = [];
                            this.$Message.info('没有找到相关商品');
                        }
                    })
                });
            },
            getPrice() {
                this.selGoods.price = Number(this.selGoods.price).toFixed(2);
                var basePrice = 0;

                // 判断是否是自营商品（不需要查课）
                if (!this.needSearchCourse()) {
                    // 自营商品：按单个商品计价
                    basePrice = Number(this.selGoods.price);
                } else {
                    // 网课商品：按课程数量计价
                    if (this.priceList != "") {
                        Object.keys(this.priceList).forEach(k => {
                            if (this.multipleSelection.length >= k) {
                                basePrice = (this.multipleSelection.length * this.priceList[k]);
                            }
                        })
                        if (basePrice == 0) {
                            basePrice = (this.multipleSelection.length * this.selGoods.price);
                        }
                    } else {
                        basePrice = (this.multipleSelection.length * this.selGoods.price);
                    }
                }

                // 如果有通知参数（新的notificationParam或原有的data.qq）且商品支持通知，则加上通知费用
                var notificationFee = 0;
                if ((this.notificationParam || this.data.qq) && this.selGoods.state == 1) {
                    notificationFee = Number(this.selGoods.state_price) || 0;
                }

                return (basePrice + notificationFee).toFixed(2);
            },
            addFun() {
                if (!this.kcname) {
                    this.$Message.info('请填写课程名字')
                    return
                }
                this.wk.push({
                    id: "",
                    name: this.kcname
                })
                this.kcname = "";
                this.modal14 = false;
            },
            inputFun(e) {
                if (this.data[e]) {
                    this.data[e] = this.data[e].replace(/\s+/g, "");
                }
            },
            selectGoods(e) {
                var load = layer.load(2);
                window.req("api.php?act=goodsList", {
                    page: 1,
                    size: 9999999,
                    cid: e
                }, this).then(res => {
                    layer.close(load);
                    if (res.code == 1) {
                        this.$Message.success(res.msg);
                        this.goodsList = res.data;
                    } else {
                        this.goodsList = [];
                    }
                })
            },
            clear(async) {
                this.$nextTick(() => {
                    if (!async) {
                        setTimeout(() => {
                            const {
                                select
                            } = this.$refs
                            const input = select.$el.querySelector('.el-input__inner')
                            input.removeAttribute('readonly')
                        }, 200)
                    }
                })
            },
            getDiscounts(e) {
                var price = "";
                e.split(',').forEach(k => {
                    var s = k.split('|');
                    price += `<p>下单：${s[0]}份单价：${s[1]}元</p>`
                })
                return price;
            },
            shenhe() {
                var name = [];
                var ids = [];
                if (this.multipleSelection.length == 0) {
                    this.$Message.warning('请选择课程');
                    return;
                }
                this.multipleSelection.forEach(k => {
                    name.push(k.name);
                    if (k.id) {
                        ids.push(k.id);
                    }
                });

                // 确保所有输入框都有对应的参数，即使是空值
                const submitData = Object.assign({}, this.data);

                // 获取所有输入框配置
                const inputFields = this.getInputFieldsWithType();

                // 为每个输入框添加参数，确保即使是空值也会提交
                inputFields.forEach((field, index) => {
                    if ([1, 2, 3, 4].includes(field.types)) { // 处理所有显示的输入框类型
                        const key = index.toString();
                        if (!(key in submitData)) {
                            submitData[key] = ''; // 如果没有值就使用空字符串
                        }
                    }
                });

                // 添加通知相关字段
                submitData.notificationType = this.notificationType;
                submitData.notificationParam = this.notificationParam;

                window.req("api.php?act=shenhe", submitData, this).then(res => {
                    if (res.code == 1) {
                        this.data = {};
                        this.wk = [];
                        this.selGoods = {};
                        this.notificationType = "";
                        this.notificationParam = "";
                    }
                    this.$Message.warning(res.msg);
                })
            },
            isMobile() {
                return typeof window !== 'undefined' && /Mobi|Android/i.test(navigator.userAgent);
            },
            changeFun(e) {
                var goods = {};
                this.goodsList.forEach(k => {
                    if (k.id == e) {
                        goods = k;
                    }
                })

                // 清空之前的输入数据，保留平台选择
                this.data = {
                    pt: goods.id
                };

                // 清空通知相关字段
                this.notificationType = "";
                this.notificationParam = "";

                // 重置批量下单模式
                this.batchOrderMode = false;
                this.batchAccountsText = "";
                this.batchAccounts = [];

                goods.sd = goods.sd > 0 ? 1 : 0;
                
                // 获取自定义拆分符，默认使用英文逗号
                goods.splitChar = goods.split_char || ',';
                
                this.selGoods = goods;

                if (goods.discounts != null && goods.discounts != "") {
                    goods.discounts.split(',').forEach(k => {
                        console.log(k)
                        var s = k.split('|');
                        this.priceList[s[0] + ''] = s[1];
                    })
                }
                this.wk = [];
                this.multipleSelection = [];

                // 检查是否已收藏
                this.checkCollectStatus();
            },
            // 检查URL参数
            checkUrlParams() {
                const urlParams = new URLSearchParams(window.location.search);
                const ptParam = urlParams.get('pt');

                if (ptParam) {
                    const goodsId = parseInt(ptParam);
                    if (goodsId > 0) {
                        // 通过接口查询商品信息
                        window.req("api.php?act=getGoodsById", {
                            id: goodsId
                        }, this).then(res => {
                            if (res.code == 1 && res.data) {
                                // 检查商品是否已在列表中
                                const existIndex = this.goodsList.findIndex(g => g.id == goodsId);
                                if (existIndex === -1) {
                                    // 不在列表中，添加进去
                                    this.goodsList.push(res.data);
                                }

                                // 选中该商品
                                this.$nextTick(() => {
                                    this.data.pt = goodsId;
                                    this.changeFun(goodsId);
                                });
                            } else {
                                this.$Message.warning('商品不存在或已下架');
                            }
                        }).catch(err => {
                            console.error('加载商品失败:', err);
                        });
                    }
                }
            },
            // 检查收藏状态
            checkCollectStatus() {
                if (!this.selGoods.id || !this.UserData) {
                    this.isCollected = false;
                    return;
                }

                window.req("api.php?act=checkCollect", {
                    pid: this.selGoods.id
                }, this).then(res => {
                    if (res.code == 1) {
                        this.isCollected = res.collected;
                    }
                });
            },
            // 切换收藏状态
            toggleCollect() {
                if (!this.UserData) {
                    this.$Message.warning('请先登录');
                    return;
                }

                if (!this.selGoods.id) {
                    this.$Message.warning('请先选择商品');
                    return;
                }

                const act = this.isCollected ? 'removeCollect' : 'addCollect';

                window.req(`api.php?act=${act}`, {
                    pid: this.selGoods.id
                }, this).then(res => {
                    if (res.code == 1) {
                        this.isCollected = !this.isCollected;
                        this.$Message.success(res.msg);
                    } else {
                        this.$Message.warning(res.msg);
                    }
                });
            },
            getOrder() {
                window.location.href = '?mod=order';
            },
            handleSelectionChange(e) {
                this.multipleSelection = e;

                // 智能填充课程信息到对应类型的输入框
                const inputFields = this.getInputFieldsWithType();

                // 获取自定义拆分符，默认使用英文逗号
                const splitChar = this.selGoods.splitChar || ',';

                // 获取课程数据：课程ID用英文逗号，课程名称用自定义拆分符
                const courseIds = e.map(course => course.id).filter(id => id).join(',');
                const courseNames = e.map(course => course.name).join(splitChar);

                // 遍历所有输入框，根据 types 字段智能匹配
                inputFields.forEach((field, index) => {
                    const key = index.toString();

                    // 如果有选中的课程
                    if (e.length > 0) {
                        // 根据输入框类型智能填充
                        if (field.types === 3) {
                            // 课程ID类型的输入框 (types: 3)
                            this.$set(this.data, key, courseIds);
                        } else if (field.types === 4) {
                            // 查课输入框 (types: 4) - 填入课程名称用于查询
                            this.$set(this.data, key, courseNames);
                        }
                    } else {
                        // 没有选中课程时，清空相关输入框
                        if (field.types === 3 || field.types === 4) {
                            this.$set(this.data, key, '');
                        }
                    }
                });
            },

            // 批量下单方法
            batchOrderAdd(payType, load) {
                // 检查是否有选中的课程
                if (this.multipleSelection.length === 0) {
                    layer.close(load);
                    this.$Message.warning("请选择课程");
                    return;
                }
                
                // 获取自定义拆分符，默认使用英文逗号
                const splitChar = this.selGoods.splitChar || ',';
                
                // 按账号分组选中的课程
                const accountCoursesMap = {};
                
                this.multipleSelection.forEach(course => {
                    const account = course._account || '未知账号';
                    const school = course._school || '未知学校';
                    
                    if (!accountCoursesMap[account]) {
                        accountCoursesMap[account] = {
                            school: school,
                            account: account,
                            courses: []
                        };
                    }
                    
                    accountCoursesMap[account].courses.push({
                        kcname: course.name,
                        kcid: course.id || ''
                    });
                });
                
                // 获取所有输入框配置
                const inputFields = this.getInputFieldsWithType();
                
                // 构建批量下单数据 - 每个订单结构和单个下单完全一致
                const orderData = [];
                
                // 从原始账号数据中查找完整的账号信息
                Object.keys(accountCoursesMap).forEach(accountKey => {
                    const accountInfo = accountCoursesMap[accountKey];
                    
                    // 从batchAccounts中查找对应的账号完整信息
                    const originalAccount = this.batchAccounts.find(acc => acc.user === accountKey);
                    
                    if (originalAccount) {
                        // 为该账号创建一个订单，完全按照单个下单的格式
                        const orderItem = {};
                        
                        // 根据输入框配置动态添加字段（使用数字索引作为键名）
                        inputFields.forEach((field, index) => {
                            if ([1, 2, 3, 4].includes(field.types)) {
                                const key = index.toString();
                                let value = '';
                                
                                // 根据输入框类型判断应该填充什么值
                                if (field.types === 3) {
                                    // 类型3: 课程ID字段 - 填入所有课程ID（使用英文逗号）
                                    value = accountInfo.courses.map(c => c.kcid).filter(id => id).join(',');
                                } else if (field.types === 4) {
                                    // 类型4: 课程名称字段 - 填入所有课程名称（使用自定义拆分符）
                                    value = accountInfo.courses.map(c => c.kcname).filter(name => name).join(splitChar);
                                } else {
                                    // 类型1或2: 普通输入框 - 根据标签判断
                                    const label = this.getInputLabel(field);
                                    
                                    if (label === '学校' || label.includes('学校')) {
                                        value = originalAccount.school;
                                    } else if (label === '账号' || label.includes('账号')) {
                                        value = originalAccount.user;
                                    } else if (label === '密码' || label.includes('密码')) {
                                        value = originalAccount.pass;
                                    } else {
                                        // 其他字段使用用户输入的值
                                        value = this.data[key] || '';
                                    }
                                }
                                
                                // 添加字段（和单个下单一样，即使是空值也添加）
                                orderItem[key] = value;
                            }
                        });
                        
                        // 添加商品ID（必须）
                        orderItem.pt = this.selGoods.id;
                        
                        orderData.push(orderItem);
                    }
                });
                
                if (orderData.length === 0) {
                    layer.close(load);
                    this.$Message.warning("没有有效的订单数据");
                    return;
                }

                console.log('orderData:', orderData);
                
                // 构建提交数据
                const submitData = {
                    orderData: JSON.stringify(orderData),
                    pt: this.selGoods.id, // 添加商品ID参数
                    pay: payType,
                    type: 1,
                    money_token: this.money_token,
                    notificationType: this.notificationType,
                    notificationParam: this.notificationParam
                };
                
                console.log('批量下单数据:', orderData);
                console.log('JSON字符串:', JSON.stringify(orderData));
                console.log('提交数据:', submitData);
                
                // 验证 JSON 是否有效
                try {
                    const testParse = JSON.parse(JSON.stringify(orderData));
                    console.log('JSON 验证成功:', testParse);
                } catch (e) {
                    console.error('JSON 验证失败:', e);
                    layer.close(load);
                    this.$Message.error('订单数据格式错误: ' + e.message);
                    return;
                }
                
                // 调用批量下单接口
                window.req("api.php?act=batchOrderAdd", submitData, this).then(res => {
                    layer.close(load);
                    this.money_token = "";
                    switch (res.code) {
                        case 1:
                            this.data = {};
                            this.wk = [];
                            this.selGoods = {};
                            this.batchOrderMode = false;
                            this.batchAccountsText = "";
                            this.batchAccounts = [];
                            this.notificationType = "";
                            this.notificationParam = "";
                            <?php
                            if ($conf['openPay'] == 1) {
                                ?>
                                this.$Modal.confirm({
                                    title: '批量订单创建成功',
                                    okText: '前往支付',
                                    content: '您的批量订单已经创建成功,请点击下面按钮前往支付！',
                                    onOk: () => {
                                        window.open(res.url);
                                    },
                                    onCancel: () => {

                                    }
                                });
                                <?php
                            } else {
                                ?>
                                window.location.href = res.url
                                <?php
                            }
                            ?>
                            break;
                        case -1:
                            this.$Message.warning(res.msg);
                            break;
                        case 2:
                            this.out_trade_no = res.out_trade_no;
                            this.money_token = res.token;
                            this.msg = res.msg;
                            this.moneyCode = true;
                            break;
                        case 3:
                            this.$Modal.success({
                                title: '提示',
                                content: res.msg
                            });
                            break;
                        case 4:
                            this.$Modal.success({
                                title: '支付成功',
                                closable: true,
                                okText: '我知道了',
                                content: res.msg,
                                onOk: () => {

                                },
                                onCancel: () => {

                                }
                            });
                            break;
                    }
                }).catch(error => {
                    layer.close(load);
                    this.$Message.error('批量下单失败，请重试');
                    console.error('批量下单错误:', error);
                });
            },
            add2(e) {
                // 判断是否为批量下单模式
                if (this.batchOrderMode) {
                    // 批量模式 - 调用批量补差价接口
                    this.batchOrderAdd2(e);
                    return;
                }
                
                // 单个下单模式
                window.req("api.php?act=add2", {
                    out_trade_no: this.out_trade_no,
                    token: this.money_token,
                    type: e,
                    notificationType: this.notificationType,
                    notificationParam: this.notificationParam
                }, this).then(res => {
                    switch (res.code) {
                        case 1:
                            this.data = {};
                            this.wk = [];
                            this.selGoods = {};
                            this.notificationType = "";
                            this.notificationParam = "";
                            <?php
                            if ($conf['openPay'] == 1) {
                                ?>
                                this.$Modal.confirm({
                                    title: '订单创建成功',
                                    okText: '前往支付',
                                    content: '您的订单已经创建成功,请点击下面按钮前往支付！',
                                    onOk: () => {
                                        window.open(res.url);
                                    },
                                    onCancel: () => {

                                    }
                                });
                                <?php
                            } else {
                                ?>
                                window.location.href = res.url
                                <?php
                            }
                            ?>
                            break;
                        case -1:
                            this.$Message.warning(res.msg);
                            break;
                    }
                })
            },
            // 批量下单补差价方法
            batchOrderAdd2(payType) {
                window.req("api.php?act=add2", {
                    out_trade_no: this.out_trade_no,
                    token: this.money_token,
                    type: payType,
                    notificationType: this.notificationType,
                    notificationParam: this.notificationParam,
                    isBatch: true
                }, this).then(res => {
                    switch (res.code) {
                        case 1:
                            this.data = {};
                            this.wk = [];
                            this.selGoods = {};
                            this.batchOrderMode = false;
                            this.batchAccountsText = "";
                            this.batchAccounts = [];
                            this.notificationType = "";
                            this.notificationParam = "";
                            <?php
                            if ($conf['openPay'] == 1) {
                                ?>
                                this.$Modal.confirm({
                                    title: '批量订单创建成功',
                                    okText: '前往支付',
                                    content: '您的批量订单已经创建成功,请点击下面按钮前往支付！',
                                    onOk: () => {
                                        window.open(res.url);
                                    },
                                    onCancel: () => {

                                    }
                                });
                                <?php
                            } else {
                                ?>
                                window.location.href = res.url
                                <?php
                            }
                            ?>
                            break;
                        case -1:
                            this.$Message.warning(res.msg);
                            break;
                    }
                })
            },
            add(e, i = 1) {
                var load = layer.load(2);
                var name = [];
                var ids = [];
                this.multipleSelection.forEach(k => {
                    name.push(k.name);
                    if (k.id) {
                        ids.push(k.id);
                    }
                });
                
                // 对于网课商品(deliver=1)必须选择课程；对于自营商品(deliver=2)无需选择课程
                if (this.needSearchCourse() && name.length == 0) {
                    layer.close(load);
                    this.$Message.warning("请选择课程");
                    return;
                }
                if (i == 1) {
                    layer.close(load);
                    layer.prompt({
                        title: '请输入余额卡密',
                        formType: 3
                    }, (pass, index) => {
                        layer.close(index);
                        this.money_token = pass;
                        this.add('money', 2);
                    });
                    return;
                }
                
                // 判断是否为批量下单模式
                if (this.batchOrderMode) {
                    // 批量下单模式
                    this.batchOrderAdd(e, load);
                    return;
                }
                
                // 单个下单模式
                // 确保所有输入框都有对应的参数，即使是空值
                const submitData = Object.assign({}, this.data);

                // 获取所有输入框配置
                const inputFields = this.getInputFieldsWithType();

                // 为每个输入框添加参数，确保即使是空值也会提交
                inputFields.forEach((field, index) => {
                    if ([1, 2, 3, 4].includes(field.types)) { // 处理所有显示的输入框类型
                        const key = index.toString();
                        if (!(key in submitData)) {
                            submitData[key] = ''; // 如果没有值就使用空字符串
                        }
                    }
                });

                // 添加通知相关字段
                submitData.notificationType = this.notificationType;
                submitData.notificationParam = this.notificationParam;

                submitData.pay = e;
                submitData.type = 1;
                submitData.money_token = this.money_token;
                window.req("api.php?act=add", submitData, this).then(res => {
                    layer.close(load);
                    this.money_token = "";
                    switch (res.code) {
                        case 1:
                            this.data = {};
                            this.wk = [];
                            this.selGoods = {};
                            this.notificationType = "";
                            this.notificationParam = "";
                            <?php
                            if ($conf['openPay'] == 1) {
                                ?>
                                this.$Modal.confirm({
                                    title: '订单创建成功',
                                    okText: '前往支付',
                                    content: '您的订单已经创建成功,请点击下面按钮前往支付！',
                                    onOk: () => {
                                        window.open(res.url);
                                    },
                                    onCancel: () => {

                                    }
                                });
                                <?php
                            } else {
                                ?>
                                window.location.href = res.url
                                <?php
                            }
                            ?>
                            break;
                        case -1:
                            this.$Message.warning(res.msg);
                            break;
                        case 2:
                            this.out_trade_no = res.out_trade_no;
                            this.money_token = res.token;
                            this.msg = res.msg;
                            this.moneyCode = true;
                            break;
                        case 3:
                            this.$Modal.success({
                                title: '提示',
                                content: res.msg
                            });
                            break;
                        case 4:
                            this.$Modal.success({
                                title: '支付成功',
                                closable: true,
                                okText: '我知道了',
                                content: res.msg,
                                onOk: () => {

                                },
                                onCancel: () => {

                                }
                            });
                            break;
                    }
                })
            },
            test(url) {
                setTimeout(() => {
                    this.tryOpenNewWindow(url);
                }, 3000);
            },
            tryOpenNewWindow(url) {
                var newWindow = window.open(url, '_blank');
                if (!newWindow || newWindow.closed || typeof newWindow.closed == 'undefined') {

                    this.$Modal.confirm({
                        title: '打开新页面失败',
                        okText: '前往支付',
                        content: '您的浏览器阻止了打开新的页面，请点击下方支付按钮去支付！',
                        onOk: () => {
                            window.open(url);
                        },
                        onCancel: () => {

                        }
                    });
                } else {
                    // 新窗口成功打开
                    console.log('New window opened successfully.');
                }
            },
            getWk(e) {
                this.loading = true;
                // 确保所有输入框都有对应的参数，即使是空值
                const requestData = {
                    pt: this.selGoods.id
                };

                // 获取所有输入框配置
                const inputFields = this.getInputFieldsWithType();

                // 为每个输入框添加参数，确保即使是空值也会提交
                inputFields.forEach((field, index) => {
                    if ([1, 2, 3, 4].includes(field.types)) { // 处理所有显示的输入框类型
                        const key = index.toString();
                        requestData[key] = this.data[key] || ''; // 如果没有值就使用空字符串
                    }
                });

                window.req("api.php?act=getWk", requestData, this).then(res => {
                    this.loading = false;
                    if (res.code == 1 || (res.data != null && res.data.length > 0)) {
                        this.wk = res.data;
                        window.scrollBy(0, 500);
                        this.$Message.success(res.msg);
                    } else {
                        this.$Modal.warning({
                            title: '提醒',
                            content: res.msg
                        });
                    }

                    this.loading = false;
                })
            },
            getUserData() {
                window.req("api.php?act=UserData", {}, this).then(res => {
                    if (res.code == 1) {
                        this.UserData = res.data;
                    }

                })
            },
            getInform() {
                window.req("api.php?act=inform", {}, this).then(res => {
                    if (res.code == 1) {
                        this.inform = res.data;
                        if (this.inform.classCode == 1) {
                            this.getClass();
                        } else {
                            this.selectGoods();
                        }
                    } else {
                        this.$Message.warning(res.msg);
                    }

                })
            },
            getClass() {
                window.req("api.php?act=class", {}, this).then(res => {
                    if (res.code == 1) {
                        this.classList = res.data;
                    } else {
                        this.$Message.warning(res.msg);
                    }
                })
            },
            getGoods() {
                window.req("api.php?act=getGoods", {}, this).then(res => {
                    if (res.code == 1) {
                        <?php
                        if ($conf['classCode'] == 1) {
                            ?>
                            res.data.forEach((k, v) => {
                                if (k.name == "全部商品") {
                                    this.goodsList = k.data;
                                }
                            })
                            this.goods = res.data;
                            <?php
                        } else {
                            ?>
                            this.goodsList = res.data;
                            <?php
                        }
                        ?>
                    } else {
                        this.$Message.warning(res.msg);
                    }
                })


            },
            // 获取wxpush UID的方法
            getWxpushUID() {
                this.$Modal.info({
                    title: 'WxPusher SPT获取教程',
                    width: 500,
                    render: (h) => {
                        return h('div', [
                            // 二维码区域
                            h('div', {
                                style: {
                                    textAlign: 'center',
                                    marginBottom: '20px',
                                    padding: '15px',
                                    backgroundColor: '#f8f9fa',
                                    borderRadius: '8px',
                                    border: '1px solid #e9ecef'
                                }
                            }, [
                                h('h4', {
                                    style: {
                                        margin: '0 0 15px 0',
                                        color: '#495057'
                                    }
                                }, '📱 第一步：扫描二维码关注公众号'),
                                h('img', {
                                    attrs: {
                                        src: 'https://wxpusher.zjiecode.com/api/qrcode/RwjGLMOPTYp35zSYQr0HxbCPrV9eU0wKVBXU1D5VVtya0cQXEJWPjqBdW3gKLifS.jpg',
                                        alt: 'WxPusher公众号二维码'
                                    },
                                    style: {
                                        width: '200px',
                                        height: '200px',
                                        border: '2px solid #ddd',
                                        borderRadius: '8px',
                                        boxShadow: '0 2px 8px rgba(0,0,0,0.1)'
                                    }
                                }),
                                h('p', {
                                    style: {
                                        margin: '10px 0 0 0',
                                        fontSize: '14px',
                                        color: '#28a745',
                                        fontWeight: 'bold'
                                    }
                                }, '使用微信扫描上方二维码关注公众号')
                            ]),
                            h('div', {
                                style: {
                                    marginBottom: '15px',
                                    padding: '10px',
                                    backgroundColor: '#f8f9fa',
                                    borderRadius: '5px',
                                    border: '1px solid #e9ecef'
                                }
                            }, [
                                h('h4', {
                                    style: {
                                        margin: '0 0 10px 0',
                                        color: '#495057'
                                    }
                                }, '📱 第二步：下载APP'),
                                h('p', {
                                    style: {
                                        margin: '5px 0',
                                        fontSize: '14px'
                                    }
                                }, [
                                    '🤖 安卓版：',
                                    h('a', {
                                        attrs: {
                                            href: 'https://wxpusher.zjiecode.com/docs/download.html',
                                            target: '_blank'
                                        },
                                        style: {
                                            color: '#007bff',
                                            textDecoration: 'none'
                                        }
                                    }, '点击下载')
                                ]),
                                h('p', {
                                    style: {
                                        margin: '5px 0',
                                        fontSize: '14px'
                                    }
                                }, [
                                    '🍎 iOS版：',
                                    h('a', {
                                        attrs: {
                                            href: 'https://apps.apple.com/cn/app/wxpusher%E6%B6%88%E6%81%AF%E6%8E%A8%E9%80%81%E5%B9%B3%E5%8F%B0/id6444387603',
                                            target: '_blank'
                                        },
                                        style: {
                                            color: '#007bff',
                                            textDecoration: 'none'
                                        }
                                    }, 'App Store')
                                ])
                            ]),
                            h('div', {
                                style: {
                                    marginBottom: '15px'
                                }
                            }, [
                                h('h4', {
                                    style: {
                                        margin: '0 0 10px 0',
                                        color: '#495057'
                                    }
                                }, '📋 第三步：完整使用流程'),
                                h('ol', {
                                    style: {
                                        paddingLeft: '20px',
                                        margin: '0',
                                        lineHeight: '1.6'
                                    }
                                }, [
                                    h('li', '扫描二维码关注公众号'),
                                    h('li', '关注后会收到SPT信息，复制SPT填写到上方的"通知SPT"输入框中'),
                                    h('li', '下载WxPusher APP并登录'),
                                    h('li', '通过APP接收推送通知')
                                ])
                            ]),
                            h('div', {
                                style: {
                                    textAlign: 'center',
                                    padding: '15px',
                                    backgroundColor: '#d1ecf1',
                                    border: '1px solid #bee5eb',
                                    borderRadius: '8px',
                                    fontSize: '14px',
                                    color: '#0c5460',
                                    fontWeight: 'bold',
                                    lineHeight: '1.5'
                                }
                            }, [
                                h('div', {
                                    style: {
                                        fontSize: '16px',
                                        marginBottom: '8px'
                                    }
                                }, '🔔 重要提示'),
                                h('div', '关注公众号后，系统会自动发送SPT给您'),
                                h('div', '请复制收到的SPT并填写到上方的"通知SPT"输入框中')
                            ])
                        ]);
                    },
                    onOk: () => {
                        // 用户点击确定后可以执行的操作
                    }
                });
            },
            // 根据通知类型获取通知参数标签
            getNotificationParamLabel() {
                if (this.notificationType === 'email') {
                    return '通知邮箱';
                } else if (this.notificationType === 'wxpush') {
                    return '通知SPT';
                }
                return '通知参数';
            },
        }
    })
</script>
<script>
    loading.style.display = 'none';
</script>
<style>
    .el-form-item__content {
        line-height: 10px;
    }

    .el-form-item {
        margin-bottom: 10px;
    }

    .el-select-dropdown__item {
        text-overflow: unset;
        height: auto;

    }

    .el-popper {
        width: 200px;
    }

    body {
        background-color: #e4e4e7;
        transition: opacity 0.2s ease;
    }

    <?php
    if (!empty($BackGround)) {
        echo "/* 调试信息: 首页背景图片URL: $BackGround */\n    ";
        ?>

        /* 固定背景样式 - 所有设备都固定背景 */
        body {
            height: 100vh !important;
            overflow-y: auto;
            background: url('<?= $BackGround ?>') center/cover no-repeat fixed !important;
            background-color: #e4e4e7 !important;
            /* 备用颜色 */
            /* 优化滚动性能 */
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
        }

        /* 确保所有设备的背景都固定不动 */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: url('<?= $BackGround ?>') center/cover no-repeat;
            background-attachment: fixed;
            z-index: -1;
            pointer-events: none;
        }

        /* 移动端强制固定背景 */
        @media (max-width: 768px) {
            body {
                background-attachment: fixed !important;
                min-height: 100vh;
            }

            /* 移动端使用伪元素确保背景固定 */
            body::before {
                position: fixed;
                background-attachment: fixed;
                will-change: transform;
                /* 优化性能 */
            }
        }

        /* iOS Safari特殊处理 */
        @supports (-webkit-touch-callout: none) {
            body {
                background-attachment: fixed !important;
            }

            body::before {
                position: fixed;
                background-attachment: fixed;
                -webkit-transform: translateZ(0);
                /* 硬件加速 */
                transform: translateZ(0);
                /* 硬件加速 */
            }
        }

        <?php
    } else {
    ?>body {
            /* 优化滚动性能 */
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
        }

        <?php
    }
    ?>

    /* 确保主要内容在背景之上 */
    .layui-row,
    .layui-col-xs11,
    .el-card {
        position: relative;
        z-index: 1;
    }

    /* 侧边栏悬浮导航 */
    .floating-nav-wrapper {
        position: fixed;
        z-index: 500;
        user-select: none;
        cursor: move;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* 拖动时禁用过渡动画 */
    .floating-nav-wrapper.dragging {
        transition: none !important;
    }

    /* 主按钮 */
    .floating-nav-button {
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, #409EFF 0%, #66b1ff 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow:
            0 4px 20px rgba(64, 158, 255, 0.4),
            0 2px 8px rgba(64, 158, 255, 0.3);
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        z-index: 2;
        /* 确保在菜单上层，遮挡收起的菜单 */
    }

    .floating-nav-button:hover {
        transform: scale(1.1);
        box-shadow:
            0 6px 30px rgba(64, 158, 255, 0.5),
            0 3px 12px rgba(64, 158, 255, 0.4);
    }

    .floating-nav-button:active {
        transform: scale(0.95);
    }

    .floating-nav-button.expanded {
        background: linear-gradient(135deg, #5a8fff 0%, #7aa5ff 100%);
    }

    .floating-nav-icon {
        font-size: 24px;
        color: white;
        transition: all 0.3s ease;
    }

    .floating-nav-button.expanded .floating-nav-icon {
        transform: rotate(90deg);
    }

    /* 展开的菜单 */
    .floating-nav-menu {
        position: absolute;
        right: 70px;
        top: 50%;
        /* 垂直居中 */
        transform: translateY(-50%);
        /* 垂直居中偏移 */
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: 16px;
        padding: 8px;
        box-shadow:
            0 8px 32px rgba(0, 0, 0, 0.12),
            0 2px 8px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.3);
        min-width: 140px;
        /* 变换原点设置在菜单右侧中心，让菜单原地缩放 */
        transform-origin: right center;
        z-index: 1;
        /* 确保在按钮下层 */
    }

    /* 菜单展开动画 - 从按钮底层逐渐"膨胀"出来 */
    .nav-menu-slide-enter-active,
    .nav-menu-slide-enter-from-active {
        transition: all 0.35s cubic-bezier(0.25, 0.8, 0.25, 1);
        /* 平滑的膨胀效果 */
    }

    .nav-menu-slide-leave-active,
    .nav-menu-slide-leave-to-active {
        transition: all 0.25s cubic-bezier(0.4, 0, 0.6, 1);
        /* 平滑的收缩效果 */
    }

    /* 进入前：完全缩小在按钮底层 */
    .nav-menu-slide-enter,
    .nav-menu-slide-enter-from {
        opacity: 0;
        transform: translateY(-50%) scale(0.3);
        /* 从30%大小开始逐渐放大 */
    }

    /* 离开后：完全缩小回按钮底层 */
    .nav-menu-slide-leave-to {
        opacity: 0;
        transform: translateY(-50%) scale(0.3);
        /* 缩小到30%大小 */
    }

    /* 进入后/离开前：正常完整显示 */
    .nav-menu-slide-enter-to,
    .nav-menu-slide-leave {
        opacity: 1;
        transform: translateY(-50%) scale(1);
        /* 100%完整大小，保持垂直居中 */
    }

    /* 菜单项 */
    .floating-nav-item {
        display: flex;
        align-items: center;
        padding: 12px 16px;
        margin: 4px 0;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        color: #606266;
        font-size: 14px;
        white-space: nowrap;
        animation: navItemSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) backwards;
    }

    /* 菜单项阶梯式展开动画 */
    @keyframes navItemSlideIn {
        0% {
        opacity: 0;
            transform: translateX(30px) scale(0.5);
    }

        100% {
        opacity: 1;
            transform: translateX(0) scale(1);
        }
    }

    /* 为每个菜单项设置不同的延迟，实现阶梯效果 */
    .floating-nav-item:nth-child(1) {
        animation-delay: 0.05s;
    }

    .floating-nav-item:nth-child(2) {
        animation-delay: 0.10s;
    }

    .floating-nav-item:nth-child(3) {
        animation-delay: 0.15s;
    }

    .floating-nav-item:nth-child(4) {
        animation-delay: 0.20s;
    }

    .floating-nav-item:nth-child(5) {
        animation-delay: 0.25s;
    }

    .floating-nav-item:nth-child(6) {
        animation-delay: 0.30s;
    }

    .floating-nav-item:nth-child(7) {
        animation-delay: 0.35s;
    }

    .floating-nav-item:nth-child(8) {
        animation-delay: 0.40s;
    }

    .floating-nav-item:hover {
        background: rgba(64, 158, 255, 0.1);
        color: #409EFF;
        transform: translateX(-4px);
    }

    .floating-nav-item.active {
        background: linear-gradient(135deg, #409EFF 0%, #66b1ff 100%);
        color: white;
        box-shadow: 0 2px 8px rgba(64, 158, 255, 0.3);
    }

    .floating-nav-item-icon {
        font-size: 18px;
        margin-right: 10px;
        transition: all 0.3s ease;
    }

    .floating-nav-item.active .floating-nav-item-icon {
        animation: iconPulse 0.6s ease;
    }

    @keyframes iconPulse {

        0%,
        100% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.2);
        }
    }

    .floating-nav-item-text {
            font-weight: 500;
        letter-spacing: 0.3px;
        }

    .floating-nav-item.active .floating-nav-item-text {
            font-weight: 600;
    }

    /* 移动端优化 */
    @media (max-width: 768px) {
        .floating-nav-button {
            width: 50px;
            height: 50px;
        }

        .floating-nav-icon {
            font-size: 22px;
        }

        .floating-nav-menu {
            right: 64px;
            min-width: 130px;
            padding: 6px;
        }

        .floating-nav-item {
            padding: 10px 14px;
            font-size: 13px;
        }

        .floating-nav-item-icon {
            font-size: 16px;
            margin-right: 8px;
        }
    }

    /* 超小屏幕优化 */
    @media (max-width: 480px) {
        .floating-nav-button {
            width: 48px;
            height: 48px;
        }

        .floating-nav-icon {
            font-size: 20px;
        }

        .floating-nav-menu {
            right: 60px;
            min-width: 120px;
        }

        .floating-nav-item {
            padding: 9px 12px;
            font-size: 12px;
        }

        .floating-nav-item-icon {
            font-size: 15px;
            margin-right: 6px;
        }
    }

    /* 暗黑模式适配 */
    @media (prefers-color-scheme: dark) {
        .floating-nav-menu {
            background: rgba(30, 30, 30, 0.95);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .floating-nav-item:not(.active) {
            color: #ccc;
        }

        .floating-nav-item:hover:not(.active) {
            background: rgba(64, 158, 255, 0.15);
            color: #66b1ff;
        }
    }

    /* 批量查课折叠面板样式优化 */
    .el-collapse {
        border: none;
    }

    .el-collapse-item {
        margin-bottom: 10px;
        border: 1px solid #e4e7ed;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }

    .el-collapse-item:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .el-collapse-item__header {
        background-color: #f8f9fa;
        padding: 12px 20px;
        font-size: 14px;
        border-bottom: 1px solid #e4e7ed;
        transition: background-color 0.3s ease;
    }

    .el-collapse-item__header:hover {
        background-color: #e9ecef;
    }

    .el-collapse-item.is-active .el-collapse-item__header {
        background-color: #ecf5ff;
        border-bottom-color: #409EFF;
    }

    .el-collapse-item__wrap {
        border: none;
        background-color: #fff;
    }

    .el-collapse-item__content {
        padding: 15px;
    }

    /* 折叠面板内表格样式优化 */
    .el-collapse-item .el-table {
        border: none;
    }

    .el-collapse-item .el-table th {
        background-color: #fafafa;
        color: #606266;
        font-weight: 600;
    }

    .el-collapse-item .el-table td,
    .el-collapse-item .el-table th {
        padding: 10px 0;
    }

    /* 标签样式间距 */
    .el-collapse-item__header .el-tag {
        margin-left: 8px;
    }

    /* 移动端优化 */
    @media (max-width: 768px) {
        .el-collapse-item__header {
            padding: 10px 15px;
            font-size: 13px;
        }

        .el-collapse-item__content {
            padding: 10px;
        }

        .el-collapse-item__header>div {
            flex-wrap: wrap;
            gap: 5px;
        }

        .el-collapse-item__header .el-tag {
            margin-left: 5px;
            font-size: 11px;
        }
    }

    /* 查课和收藏按钮宫格布局 */
    .action-buttons-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 12px;
        margin-bottom: 12px;
    }

    /* 当只有一个按钮时，占满整行 */
    .action-buttons-grid:has(.action-button:only-child) {
        grid-template-columns: 1fr;
    }

    .action-buttons-grid .action-button {
        width: 100%;
        margin: 0 !important;
    }

    /* 移动端优化 */
    @media (max-width: 768px) {
        .action-buttons-grid {
            gap: 10px;
            margin-top: 10px;
            margin-bottom: 10px;
        }
    }

    /* 超小屏幕优化 */
    @media (max-width: 480px) {
        .action-buttons-grid {
            gap: 8px;
            margin-top: 8px;
            margin-bottom: 8px;
        }
    }

    /* 抽屉层级调整 - 确保低于 Modal */
    .el-drawer__wrapper {
        z-index: 1500 !important;
    }

    /* 遮罩层应该在抽屉内容之下 */
    .el-drawer__mask {
        z-index: 1499 !important;
    }

    /* 抽屉内容应该在遮罩层之上 */
    .el-drawer {
        z-index: 1501 !important;
    }

    /* 通知Modal样式优化 */
    .notice-modal .ivu-modal-body {
        padding: 0 !important;
    }

    /* 通知相关样式 */
    .notice-item {
        padding: 15px;
        margin-bottom: 15px;
        border: 1px solid #e4e7ed;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        background: #fff;
    }

    .notice-item:hover {
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .notice-item.unread {
        border-left: 4px solid #409EFF;
        background: #f0f9ff;
    }

    .notice-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .notice-title {
        font-size: 16px;
        color: #303133;
        flex: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .notice-status-badge {
        margin-left: 10px;
    }

    .notice-content {
        font-size: 14px;
        color: #606266;
        line-height: 1.6;
        margin-bottom: 10px;
        max-height: 60px;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .notice-content >>> p {
        margin: 0;
    }

    .notice-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
        color: #909399;
    }

    .notice-time {
        flex: 1;
    }

    .notice-read-count {
        margin-left: 10px;
    }

    /* 右上角未读通知提示弹窗 - 磨砂玻璃风格 */
    .unread-notice-alert {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 2000;
        min-width: 320px;
        max-width: 400px;
    }

    .unread-notice-content {
        background: rgba(255, 255, 255, 0.75);
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12),
                    0 2px 8px rgba(0, 0, 0, 0.08),
                    inset 0 1px 0 rgba(255, 255, 255, 0.8);
        border: 1px solid rgba(255, 255, 255, 0.6);
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .unread-notice-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, #4e7cff 0%, #6b94ff 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(78, 124, 255, 0.3);
    }

    .unread-notice-icon i {
        font-size: 24px;
        color: #ffffff;
    }

    .unread-notice-text {
        flex: 1;
        min-width: 0;
    }

    .unread-notice-title {
        font-size: 16px;
        font-weight: 600;
        color: #2c3e50;
        line-height: 1.5;
        font-family: 'OPPO Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .unread-notice-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    /* 弹窗进入/离开动画 */
    .unread-notice-alert-enter-active {
        transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    }

    .unread-notice-alert-leave-active {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.6, 1);
    }

    .unread-notice-alert-enter,
    .unread-notice-alert-leave-to {
        opacity: 0;
        transform: translateX(100px) scale(0.8);
    }

    .unread-notice-alert-enter-to,
    .unread-notice-alert-leave {
        opacity: 1;
        transform: translateX(0) scale(1);
    }

    /* 移动端优化 */
    @media (max-width: 768px) {
        .unread-notice-alert {
            top: 10px;
            right: 10px;
            left: 10px;
            min-width: auto;
            max-width: none;
        }

        .unread-notice-content {
            padding: 16px;
            gap: 12px;
        }

        .unread-notice-icon {
            width: 40px;
            height: 40px;
        }

        .unread-notice-icon i {
            font-size: 20px;
        }

        .unread-notice-title {
            font-size: 14px;
        }

        .unread-notice-actions {
            flex-direction: column;
            gap: 6px;
        }
    }

    /* 超小屏幕优化 */
    @media (max-width: 480px) {
        .unread-notice-alert {
            top: 8px;
            right: 8px;
            left: 8px;
        }

        .unread-notice-content {
            padding: 12px;
            flex-wrap: wrap;
        }

        .unread-notice-icon {
            width: 36px;
            height: 36px;
        }

        .unread-notice-icon i {
            font-size: 18px;
        }

        .unread-notice-title {
            font-size: 13px;
        }
    }

</style>

</html>