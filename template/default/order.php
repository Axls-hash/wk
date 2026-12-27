<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
global $UserData, $conf;
?>

<!DOCTYPE html>
<html>

<head>
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta charset="utf-8">
    <title><?= $conf['title'] ?> - 订单查询</title>

    <!-- 添加初始化样式，防止闪烁 -->
    <style>
        [v-cloak] {
            display: none !important;
        }

        /* 添加页面预加载样式 */
        .page-loading {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #f5f7fa;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* 确保所有元素平滑过渡 */
        * {
            transition: none !important;
        }
    </style>
    <!-- 然后再加载其他样式 -->
    <link href="/admin/assets/css/element.index.min.css?t=<?= version() ?>" rel="stylesheet">
    <link href="/admin/assets/css/layui.css?t=<?= version() ?>" rel="stylesheet">
    <link href="/admin/assets/css/iview.css?t=<?= version() ?>" rel="stylesheet">
    <link href="/admin/assets/css/vant.css?t=<?= version() ?>" rel="stylesheet">
    <style>
        #loading {
            background: linear-gradient(to bottom, #8f75da, #727cf5);
            height: 100%;
            width: 100%;
            position: fixed;
            z-index: 100001111;
            margin-top: 0px;
            top: 0px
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
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            transition: opacity 0.2s ease;
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
            <?php if (empty($BackGround)) { ?>background: #f5f7fa;
            <?php } ?>
        }

        .page-container {
            max-width: 500px;
            margin: 20px auto;
            padding: 0 15px;
            padding-bottom: 120px;
            position: relative;
            z-index: 1;
            /* 确保内容在背景之上 */
        }

        .search-box {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(64, 158, 255, 0.1);
        }

        .search-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #409EFF, #67C23A, #E6A23C, #F56C6C);
            background-size: 200% 100%;
            animation: gradientShift 3s ease-in-out infinite;
        }

        @keyframes gradientShift {

            0%,
            100% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }
        }

        .search-box:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(64, 158, 255, 0.15);
        }

        /* 搜索框标题优化 */
        .search-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .search-title-text {
            font-size: 20px;
            font-weight: 700;
            color: #303133;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-title-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #409EFF, #66b1ff);
            border-radius: 8px;
            color: white;
            font-size: 16px;
        }

        /* 输入框容器 */
        .search-input-container {
            position: relative;
            margin-bottom: 16px;
        }

        .search-input-container .ivu-input-wrapper {
            position: relative;
        }

        .search-input-container .ivu-input {
            padding: 12px 16px 12px 44px !important;
            border: 2px solid #e8f4ff !important;
            border-radius: 12px !important;
            font-size: 15px !important;
            transition: all 0.3s ease !important;
            background: #fafbfc !important;
        }

        .search-input-container .ivu-input:focus {
            border-color: #409EFF !important;
            background: white !important;
            box-shadow: 0 0 0 3px rgba(64, 158, 255, 0.1) !important;
        }

        .search-input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #909399;
            font-size: 18px;
            z-index: 2;
            pointer-events: none;
            transition: color 0.3s ease;
        }

        .search-input-container:hover .search-input-icon,
        .search-input-container .ivu-input:focus+.search-input-icon {
            color: #409EFF;
        }

        /* 查询按钮优化 */
        .search-button-container {
            position: relative;
        }

        .search-button-container .ivu-btn {
            height: 44px !important;
            border-radius: 12px !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            letter-spacing: 0.5px !important;
            background: linear-gradient(135deg, #409EFF, #66b1ff) !important;
            border: none !important;
            box-shadow: 0 4px 12px rgba(64, 158, 255, 0.3) !important;
            transition: all 0.3s ease !important;
            position: relative;
            overflow: hidden;
        }

        .search-button-container .ivu-btn:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 20px rgba(64, 158, 255, 0.4) !important;
            background: linear-gradient(135deg, #66b1ff, #409EFF) !important;
        }

        .search-button-container .ivu-btn:active {
            transform: translateY(-1px) !important;
        }

        .search-button-container .ivu-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .search-button-container .ivu-btn:hover::before {
            left: 100%;
        }

        /* 对齐按钮优化 - 加强优先级覆盖Element UI默认样式 */
        .el-button.align-toggle-btn {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            width: 36px !important;
            height: 36px !important;
            border-radius: 8px !important;
            background: #f8f9fa !important;
            border: 1px solid #e9ecef !important;
            transition: all 0.3s ease !important;
            padding: 0 !important;
            color: #606266 !important;
            min-height: 36px !important;
        }

        .el-button.align-toggle-btn span {
            color: #606266 !important;
        }

        .el-button.align-toggle-btn i {
            font-size: 18px !important;
            color: #606266 !important;
            margin: 0 !important;
        }

        .el-button.align-toggle-btn:hover {
            background: #e8f4ff !important;
            border-color: #409EFF !important;
            color: #409EFF !important;
            transform: scale(1.05);
        }

        .el-button.align-toggle-btn:hover span {
            color: #409EFF !important;
        }

        .el-button.align-toggle-btn:hover i {
            color: #409EFF !important;
        }

        .el-button.align-toggle-btn:focus,
        .el-button.align-toggle-btn:active {
            background: #e8f4ff !important;
            border-color: #409EFF !important;
            color: #409EFF !important;
        }

        /* 加载状态优化 */
        .search-button-container .ivu-btn.ivu-btn-loading {
            pointer-events: none;
        }

        .search-button-container .ivu-btn-loading .ivu-load-loop {
            animation-duration: 1s;
            color: rgba(255, 255, 255, 0.9);
        }

        /* 输入框验证状态 */
        .search-input-container.error .ivu-input {
            border-color: #F56C6C !important;
            background: #fef0f0 !important;
        }

        .search-input-container.error .search-input-icon {
            color: #F56C6C !important;
        }

        /* 成功状态动画 */
        .search-success {
            animation: searchSuccess 0.6s ease;
        }

        @keyframes searchSuccess {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.02);
            }

            100% {
                transform: scale(1);
            }
        }

        /* 输入框占位符优化 */
        .search-input-container .ivu-input::placeholder {
            color: #C0C4CC;
            font-style: italic;
        }

        /* 标题图标动画 */
        .search-title-icon {
            animation: iconPulse 2s ease-in-out infinite;
        }

        @keyframes iconPulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        /* 响应式优化 */
        @media (max-width: 768px) {
            .search-box {
                padding: 20px 16px;
                border-radius: 12px;
                margin-bottom: 16px;
            }

            .search-title-text {
                font-size: 18px;
            }

            .search-title-icon {
                width: 28px;
                height: 28px;
                font-size: 14px;
                animation: none;
                /* 移动端关闭动画 */
            }

            .search-input-container .ivu-input {
                padding: 10px 14px 10px 40px !important;
                font-size: 14px !important;
            }

            .search-button-container .ivu-btn {
                height: 40px !important;
                font-size: 14px !important;
            }

            .search-box::before {
                animation-duration: 4s;
                /* 移动端减慢动画 */
            }
        }

        /* 高分辨率屏幕优化 */
        @media (-webkit-min-device-pixel-ratio: 2) {
            .search-box {
                border-width: 0.5px;
            }
        }

        .order-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .order-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #303133;
            position: relative;
        }

        .order-title .el-button {
            padding: 0;
            margin-left: 8px;
        }

        .order-title .el-button i {
            font-size: 16px;
        }

        .order-item {
            line-height: 30px;
            height: 30px;
            justify-content: space-between;
            align-items: center;
        }

        .order-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .item-label {
            width: 30%;
            line-height: 30px;
            height: 30px;
            text-align: left;
        }

        .item-value {
            width: 69%;
            float: right;
            line-height: 30px;
            height: 30px;
            text-align: left;

            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            vertical-align: middle;
            padding-right: 2px;
        }

        .item-value2 {
            width: 69%;
            float: right;
            line-height: 30px;
            height: 30px;
            text-align: left;
        }

        .btn-budan {
            background: #409EFF;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-budan:hover {
            background: #66b1ff;
        }

        .btn-tongbu {
            background: #E6A23C;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            margin-left: 8px;
        }

        .btn-tongbu:hover {
            background: #ebb563;
        }

        .status-tag {
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 500;
        }

        .status-processing {
            background: #fdf6ec;
            color: #E6A23C;
        }

        .status-completed {
            background: #f0f9eb;
            color: #67C23A;
        }

        @media (max-width: 768px) {
            .page-container {
                margin: 10px auto;
            }

            .search-box {
                padding: 15px;
            }

            .order-card {
                padding: 15px;
            }
        }

        /* 进度条容器 */
        .progress-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* 进度条样式 */
        .progress-bar {
            flex: 1;
            height: 8px;
            background: #f0f2f5;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-inner {
            height: 100%;
            background: linear-gradient(90deg, #409EFF, #67C23A);
            border-radius: 4px;
            transition: width 1s ease, background-color 0.3s ease;
        }

        /* 进度数字样式 */
        .progress-number {
            min-width: 48px;
            font-size: 15px;
            font-weight: 600;
            color: #409EFF;
            transition: color 0.3s ease;
        }

        /* 修改订单进度项样式 */
        .order-item.progress-item {
            padding: 16px 0;
            /* 稍微加大进度条区域的上下间距 */
        }

        /* 异常订单卡片样式 */
        .error-status-card {
            margin: 15px 0;
            padding: 16px;
            background: #FFF2F0;
            border-left: 4px solid #FF4D4F;
            border-radius: 4px;
            display: flex;
            align-items: flex-start;
            gap: 16px;
            animation: errorCardShake 0.5s ease;
        }

        @keyframes errorCardShake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            75% {
                transform: translateX(5px);
            }
        }

        .error-icon {
            font-size: 24px;
            color: #FF4D4F;
        }

        .error-content {
            flex: 1;
        }

        .error-title {
            font-size: 16px;
            font-weight: 600;
            color: #FF4D4F;
            margin-bottom: 8px;
        }

        .error-message {
            color: #666;
            margin-bottom: 4px;
        }

        .error-time {
            font-size: 12px;
            color: #999;
        }

        .error-actions {
            display: flex;
            gap: 8px;
        }

        /* 添加搜索提示的动画样式 */
        @keyframes searchTipPulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(1.05);
                opacity: 0.8;
            }

            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .search-tip {
            text-align: center;
            color: #409EFF;
            padding: 40px 0;
            font-size: 16px;
            animation: searchTipPulse 2s ease-in-out infinite;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .search-tip i {
            font-size: 20px;
        }

        /* 修改返回首页按钮样式 */
        .top_explain {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 99;
        }

        .back-to-home {
            display: inline-block;
            padding: 10px 20px;
            background: #409EFF;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            font-size: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 6px rgba(64, 158, 255, 0.2);
            opacity: 0.9;
            /* 略微透明 */
        }

        .back-to-home:hover {
            background: #66b1ff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(64, 158, 255, 0.3);
            opacity: 1;
            /* 悬浮时完全不透明 */
        }

        .back-to-home:active {
            transform: translateY(0);
        }

        /* 在移动端调整位置和大小 */
        @media (max-width: 768px) {
            .top_explain {
                bottom: 15px;
                right: 15px;
            }

            .back-to-home {
                padding: 8px 15px;
                font-size: 14px;
            }
        }

        .text-ellipsis {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            display: inline-block;
            vertical-align: middle;
            padding-right: 2px;
            /* 防止截断符号被遮挡 */
        }

        .text-ellipsis2 {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 3;
            line-clamp: 3;
            /* 显示两行后省略 */
            overflow: hidden;
            word-break: break-all;
        }

        /* 同步成功弹窗样式 */
        .sync-success-content {
            padding: 20px;
        }

        .sync-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 12px;
            line-height: 1.5;
        }

        .sync-item:last-child {
            margin-bottom: 0;
        }

        .sync-label {
            font-weight: 500;
            color: #333;
            min-width: 80px;
            flex-shrink: 0;
        }

        .sync-value {
            color: #666;
            flex: 1;
            word-break: break-all;
        }

        /* 状态颜色 */
        .sync-value.status-completed {
            background-color: #52c41a;
            color: white;
            font-weight: 500;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
            flex: none;
            width: auto;
        }

        .sync-value.status-processing {
            background-color: #1890ff;
            color: white;
            font-weight: 500;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
            flex: none;
            width: auto;
        }

        .sync-value.status-error {
            background-color: #ff4d4f;
            color: white;
            font-weight: 500;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
            flex: none;
            width: auto;
        }

        .sync-value.status-pending {
            background-color: #faad14;
            color: white;
            font-weight: 500;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
            flex: none;
            width: auto;
        }

        /* 自定义tabs样式 */
        .custom-tabs-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            padding: 8px;
        }

        .custom-tabs-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .custom-tab-item {
            flex: 1;
            min-width: 0;
            padding: 10px 12px;
            text-align: center;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            background: #f8f9fa;
            color: #666;
            border: 1px solid transparent;
            user-select: none;
            position: relative;
        }

        .custom-tab-item:hover {
            background: #e8f4ff;
            color: #409EFF;
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(64, 158, 255, 0.15);
        }

        .custom-tab-item.active {
            background: linear-gradient(135deg, #409EFF, #66b1ff);
            color: white;
            border-color: #409EFF;
            box-shadow: 0 3px 8px rgba(64, 158, 255, 0.3);
            transform: translateY(-1px);
        }

        .custom-tab-item.active:hover {
            background: linear-gradient(135deg, #66b1ff, #409EFF);
            box-shadow: 0 4px 12px rgba(64, 158, 255, 0.4);
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            .custom-tab-item {
                font-size: 12px;
                padding: 8px 10px;
                min-width: 60px;
            }

            .custom-tabs-wrapper {
                gap: 4px;
            }

            .custom-tabs-container {
                padding: 6px;
            }
        }

        /* 当tabs数量较多时的处理 */
        @media (max-width: 480px) {
            .custom-tab-item {
                font-size: 11px;
                padding: 6px 8px;
            }
        }

        /* ==================== 右侧悬浮导航菜单样式（完整首页版本）==================== */
        .floating-nav-wrapper {
            position: fixed;
            z-index: 1000;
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
        .nav-menu-slide-enter-active {
            transition: all 0.35s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .nav-menu-slide-leave-active {
            transition: all 0.25s cubic-bezier(0.4, 0, 0.6, 1);
        }

        /* 进入前：完全缩小在按钮底层 */
        .nav-menu-slide-enter {
            opacity: 0;
            transform: translateY(-50%) scale(0.3);
        }

        /* 离开后：完全缩小回按钮底层 */
        .nav-menu-slide-leave-to {
            opacity: 0;
            transform: translateY(-50%) scale(0.3);
        }

        /* 进入后/离开前：正常完整显示 */
        .nav-menu-slide-enter-to,
        .nav-menu-slide-leave {
            opacity: 1;
            transform: translateY(-50%) scale(1);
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

        /* 不同菜单项的动画延迟 */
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


        <?php
        if (!empty($BackGround)) {
            echo "/* 调试信息: 背景图片URL: $BackGround */\n        ";
        ?>

        /* 固定背景样式 - 所有设备都固定背景 */
        body {
            height: 100vh !important;
            overflow-y: auto;
            background: url('<?= $BackGround ?>') center/cover no-repeat fixed !important;
            background-color: #f5f7fa !important;
            /* 备用颜色 */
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
            echo "/* 调试信息: 背景变量为空，使用默认背景 */\n        ";
        }
        ?>
    </style>
</head>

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
    <!-- 添加预加载层 -->
    <div class="page-loading" id="pageLoading">
        <div class="el-loading-spinner">
            <svg viewBox="25 25 50 50" class="circular">
                <circle cx="50" cy="50" r="20" fill="none" class="path"></circle>
            </svg>
        </div>
    </div>

    <!-- 给 Vue 根元素添加 v-cloak -->
    <div id="app" v-cloak>
        <div class="page-container">
            <!-- 搜索区域 -->
            <div class="search-box">
                <div class="search-title">
                    <div class="search-title-text">
                        <div class="search-title-icon">
                            <i class="el-icon-search"></i>
                        </div>
                        订单查询
                    </div>
                    <el-tooltip content="切换文本对齐方式" placement="top">
                        <el-button type="text" size="small" @click="toggleTextAlign" class="align-toggle-btn">
                            <i style="color:#303133" :class="textAlign == 'left' ? 'el-icon-back' : 'el-icon-right'"></i>
                        </el-button>
                    </el-tooltip>
                </div>

                <div class="search-input-container">
                    <i-input v-model="user" placeholder="请输入账号/手机号搜索" @on-enter="query">
                    </i-input>
                    <i class="search-input-icon el-icon-user"></i>
                </div>

                <div class="search-button-container">
                    <i-button type="primary" long icon="search" :loading="loading" @click="query">
                        <i class="el-icon-search" style="margin-right: 6px;"></i>
                        立即查询
                    </i-button>
                </div>
            </div>

            <!-- 订单状态筛选tabs -->
            <div v-if="statusTabs.length > 0" class="custom-tabs-container">
                <div class="custom-tabs-wrapper">
                    <div v-for="tab in statusTabs" :key="tab.name"
                        :class="['custom-tab-item', { 'active': activeTab === tab.name }]"
                        @click="onTabChange(tab.name)">
                        {{ tab.title }}
                    </div>
                </div>
            </div>

            <!-- 订单列表 -->
            <div v-for="item in filteredOrders" :key="item.id" class="order-card">
                <div class="order-title">{{item.kcname}}</div>

                <div class="order-item">
                    <span class="item-label">
                        <Icon type="ios-book" color="#57a3f3" style="margin-right: 5px;"></Icon>订单类型
                    </span>
                    <span class="item-value">
                        {{item.ptname}}
                    </span>
                </div>

                <div class="order-item">
                    <span class="item-label">
                        <Icon type="arrow-graph-up-right" color="#57a3f3" style="margin-right: 5px;"></Icon>订单进度
                    </span>
                    <span class="item-value">
                        <div class="progress-wrapper">
                            <div class="progress-bar">
                                <div class="progress-inner" :style="{
                                        width: item.process + '%',
                                        transition: 'width 1s ease'
                                    }">
                                </div>
                            </div>
                            <span class="progress-number" :style="{color: getProgressColor(item.process)}">
                                {{item.process}}%
                            </span>
                        </div>
                    </span>
                </div>

                <div class="order-item">
                    <span class="item-label">
                        <Icon type="alert-circled" color="#57a3f3" style="margin-right: 6px; "></Icon>订单备注
                    </span>
                    <span class="item-value">
                        <span v-if="item.remarks">
                            <Icon style="margin-right: 5px;" @click="openAlert(item.remarks)" size="18" color="#57a3f3"
                                type="ios-eye"></Icon>
                            {{item.remarks}}
                        </span>
                        <span class="text-ellipsis" v-else>
                            <Icon size="15" type="android-sad"></Icon>
                            没有哦
                        </span>
                    </span>
                </div>

                <div class="order-item">
                    <span class="item-label">
                        <Icon type="toggle-filled" color="#57a3f3" style="margin-right: 5px;"></Icon>订单状态
                    </span>
                    <span class="item-value">
                        <Tag type="border" :color="code(item.status).type">
                            <Icon :type="code(item.status).icon"></Icon><span style="margin-left: 3px;">
                                {{code(item.status).text}}</span>
                        </Tag>
                    </span>
                </div>

                <div class="order-item">
                    <span class="item-label">
                        <Icon type="ios-time" color="#57a3f3" style="margin-right: 5px;"></Icon>提交时间
                    </span>
                    <span class="item-value">{{item.addtime}}</span>
                </div>

                <div class="order-item" v-if="!isErrorOrder(item)">
                    <span class="item-label">
                        <Icon type="gear-b" color="#57a3f3" style="margin-right: 5px;"></Icon>订单操作
                    </span>
                    <span class="item-value">
                        <i-button v-if="item.config.budan == 1" type="primary" size="small" @click="budan(item)">
                            补刷
                        </i-button>
                        <i-button type="success" size="small" v-if="item.config.tongbu == 1" @click="tongbu(item)"
                            :loading="syncingIds.includes(item.id)">
                            同步
                        </i-button>
                        <i-button type="warning" size="small" v-if="item.config.gaimi == 1" @click="gaimi(item)">
                            改密
                        </i-button>
                    </span>
                </div>
                <!-- 异常订单状态卡片 -->
                <div v-if="isErrorOrder(item)" class="error-status-card">
                    <div class="error-icon">
                        <i class="el-icon-warning"></i>
                    </div>
                    <div class="error-content">
                        <div class="error-title">{{getErrorTitle(item)}}</div>
                        <div class="error-message">{{item.remarks}}</div>
                        <div class="error-time">{{item.addtime}}</div>
                    </div>
                    <div class="error-actions">
                        <i-button type="primary" size="small" v-if="item.config.budan == 1" @click="budan(item)">
                            补刷
                        </i-button>
                        <i-button type="success" size="small" v-if="item.config.tongbu == 1" @click="tongbu(item)"
                            :loading="syncingIds.includes(item.id)">
                            同步
                        </i-button>
                        <i-button type="warning" size="small" v-if="item.config.gaimi == 1" @click="gaimi(item)">
                            改密
                        </i-button>
                    </div>
                </div>
            </div>

            <!-- 空状态 -->
            <div v-if="filteredOrders.length === 0 && wk.length === 0" class="search-tip">
                <i class="el-icon-search"></i>
                <span>输入账号或手机号开始搜索</span>
            </div>

            <!-- 筛选后无数据状态 -->
            <div v-else-if="filteredOrders.length === 0 && wk.length > 0" class="search-tip">
                <i class="el-icon-info"></i>
                <span>当前状态下暂无订单</span>
            </div>
        </div>

        <!-- 右侧悬浮导航菜单（完整首页版本） -->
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
                        @click="switchTab(index, tab.url)">
                        <i :class="tab.icon" class="floating-nav-item-icon"></i>
                        <span class="floating-nav-item-text">{{ tab.text }}</span>
                    </div>
                </div>
            </transition>
        </div>

        <!-- 同步成功弹窗 -->
        <van-dialog v-model="showSyncSuccessModal" title="同步成功" show-cancel-button cancel-button-text="关闭"
            confirm-button-text="知道了" @confirm="showSyncSuccessModal = false" @cancel="showSyncSuccessModal = false">
            <div v-if="syncSuccessData" class="sync-success-content">
                <div class="sync-item">
                    <span class="sync-label">订单号：</span>
                    <span class="sync-value">{{syncSuccessData.id}}</span>
                </div>
                <div class="sync-item">
                    <span class="sync-label">状态：</span>
                    <span class="sync-value"
                        :class="getStatusClass(syncSuccessData.status)">{{syncSuccessData.status}}</span>
                </div>
                <div class="sync-item">
                    <span class="sync-label">进度：</span>
                    <span class="sync-value">{{syncSuccessData.process}}</span>
                </div>
                <div class="sync-item" v-if="syncSuccessData.remarks">
                    <span class="sync-label">备注：</span>
                    <span class="sync-value">{{syncSuccessData.remarks}}</span>
                </div>
                <div class="sync-item" v-if="syncSuccessData.courseStartTime">
                    <span class="sync-label">开课时间：</span>
                    <span class="sync-value">{{syncSuccessData.courseStartTime}}</span>
                </div>
                <div class="sync-item" v-if="syncSuccessData.courseEndTime">
                    <span class="sync-label">结课时间：</span>
                    <span class="sync-value">{{syncSuccessData.courseEndTime}}</span>
                </div>
            </div>
        </van-dialog>

        <!-- 改密弹窗 -->
        <Modal v-model="showGaimiModal" title="修改密码" :closable="!gaimiLoading" :mask-closable="!gaimiLoading"
            @on-cancel="resetGaimiForm">
            <div>
                <p style="margin-bottom: 10px; color: #666;">订单ID: {{currentGaimiItem.id}}</p>
                <p style="margin-bottom: 10px; font-weight: 500;">请输入新密码:</p>
                <i-input v-model="newPassword" type="text" placeholder="请输入新密码" :maxlength="50" :disabled="gaimiLoading"
                    @on-enter="confirmGaimi" style="width: 100%;">
                </i-input>
            </div>
            <div slot="footer">
                <i-button @click="resetGaimiForm" :disabled="gaimiLoading">取消</i-button>
                <i-button type="primary" @click="confirmGaimi" :loading="gaimiLoading">确定</i-button>
            </div>
        </Modal>
    </div>

    <!-- 脚本部分 -->
    <script src="/admin/assets/js/vue.min.js?t=<?= version() ?>"></script>
    <script src="/admin/assets/js/element.index.min.js?t=<?= version() ?>"></script>
    <script src="/admin/assets/js/jquery.min.js?t=<?= version() ?>"></script>
    <script src="/admin/assets/js/layui.min.js?t=<?= version() ?>"></script>
    <script src="/admin/assets/js/iview.min.js?t=<?= version() ?>"></script>
    <script src="/admin/assets/js/vant.min.js?t=<?= version() ?>"></script>
    <script src="/admin/assets/js/ajax.js?t=<?= version() ?>"></script>

    <script>
        // 在 Vue 实例初始化完成后移除加载层
        new Vue({
            el: '#app',
            data() {
                return {
                    active: 1,
                    user: '',
                    wk: [],
                    loading: false,
                    id: [],
                    progressTimer: null,
                    textAlign: 'left', // 添加文本对齐设置，默认左对齐
                    queryCount: 0, // 查询计数器
                    maxQueryCount: 50, // 最大查询次数
                    syncingIds: [], // 正在同步的订单ID列表
                    showSyncSuccessModal: false, // 显示同步成功弹窗
                    syncSuccessData: null, // 同步成功的订单数据
                    showGaimiModal: false, // 显示改密弹窗
                    currentGaimiItem: {}, // 当前要改密的订单
                    newPassword: '', // 改密功能的新密码
                    gaimiLoading: false, // 改密按钮loading状态
                    // tabs相关数据
                    activeTab: '全部', // 当前激活的tab
                    statusTabs: [], // 状态tabs数据
                    allOrderData: [], // 所有订单数据的备份
                    // 侧边栏导航数据
                    activeNavTab: 1, // 订单页面激活"查单"（索引1）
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
                        }
                        <?php if ($conf['user_code'] == 1) { ?>, {
                                key: 'user',
                                text: '我的',
                                icon: 'el-icon-user-solid',
                                url: '/user'
                            }
                        <?php } ?>
                    ],
                    // 侧边栏悬浮导航相关数据（完整首页版本）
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
                    hoverTimer: null // 鼠标悬停计时器
                }
            },
            computed: {
                // 悬浮导航样式（动态位置）
                floatingNavStyle() {
                    return {
                        right: this.floatingNavPosition.right + 'px',
                        bottom: this.floatingNavPosition.bottom + 'px'
                    };
                },
                // 过滤后的订单列表
                filteredOrders() {
                    if (this.activeTab === '全部' || !this.activeTab) {
                        return this.wk;
                    }
                    return this.wk.filter(order => order.status === this.activeTab);
                }
            },
            mounted() {
                // 移除加载层
                document.getElementById('pageLoading').style.display = 'none';

                // 启用过渡动画
                document.body.style.opacity = '1';

                // 恢复过渡效果
                setTimeout(() => {
                    document.querySelector('style').textContent =
                        document.querySelector('style').textContent.replace('transition: none !important;', '');
                }, 300);

                // 从本地存储读取对齐设置
                const savedAlign = localStorage.getItem('orderTextAlign');
                if (savedAlign) {
                    this.textAlign = savedAlign;
                }

                // 设置当前页面的导航激活状态
                const presetNavTab = sessionStorage.getItem('presetNavTab');
                if (presetNavTab !== null) {
                    this.activeNavTab = parseInt(presetNavTab);
                    sessionStorage.removeItem('presetNavTab');
                } else {
                    this.activeNavTab = 1; // 订单页面激活"查单"
                }

                // 添加拖动相关事件监听（完整首页版本）
                document.addEventListener('mousemove', this.onDrag);
                document.addEventListener('mouseup', this.endDrag);
                document.addEventListener('touchmove', this.onDrag, {
                    passive: false
                });
                document.addEventListener('touchend', this.endDrag);

                <?php if (!empty($conf['orderAlert'])) { ?>
                    if (this.isMobile()) {
                        if (sessionStorage.getItem('orderAlert') != `<?= $conf['orderAlert'] ?>`) {
                            this.$dialog.alert({
                                title: '用户须知',
                                message: `<?= $conf['orderAlert'] ?>`,
                                theme: 'round-button'
                            }).then(() => {
                                sessionStorage.setItem('orderAlert', `<?= $conf['orderAlert'] ?>`);
                            });;
                        }

                    } else {
                        if (sessionStorage.getItem('orderAlert') != `<?= $conf['orderAlert'] ?>`) {
                            this.$Modal.warning({
                                title: '用户须知',
                                content: `<?= $conf['orderAlert'] ?>`,
                                onOk: () => {
                                    sessionStorage.setItem('orderAlert', `<?= $conf['orderAlert'] ?>`);
                                }
                            });
                        }

                    }
                <?php } ?>

                // 已移除自动同步逻辑，只允许手动点击同步按钮触发同步
            },
            methods: {
                // 切换导航tab（完整首页版本）
                switchTab(index, url) {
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

                openAlert(e) {
                    this.$Modal.info({
                        title: '备注',
                        content: e
                    });
                },

                // 获取状态对应的CSS类名
                getStatusClass(status) {
                    if (!status) return '';

                    const statusLower = status.toLowerCase();
                    if (statusLower.includes('完成') || statusLower.includes('成功') || status === '已完成') {
                        return 'status-completed';
                    } else if (statusLower.includes('进行') || statusLower.includes('处理') || status === '进行中') {
                        return 'status-processing';
                    } else if (statusLower.includes('异常') || statusLower.includes('失败') || statusLower.includes('错误')) {
                        return 'status-error';
                    } else if (statusLower.includes('待') || statusLower.includes('等待')) {
                        return 'status-pending';
                    }
                    return '';
                },
                code(e) {
                    console.log(e);
                    var code = {
                        "已完成": {
                            text: "已完成",
                            type: "green",
                            icon: "checkmark-circled"
                        },
                        "待处理": {
                            text: "待处理",
                            type: "",
                            icon: "flag"
                        },
                        "已暂停": {
                            text: "已暂停",
                            type: "red",
                            icon: "alert"
                        },
                        "进行中": {
                            text: "进行中",
                            type: "blue",
                            icon: "clock"
                        },
                        "补刷中": {
                            text: "补刷中",
                            type: "yellow",
                            icon: "clock"
                        },
                        "重刷中": {
                            text: "重刷中",
                            type: "yellow",
                            icon: "clock"
                        },
                        "队列中": {
                            text: "队列中",
                            type: "yellow",
                            icon: "clock"
                        },
                        "待考试": {
                            text: "待考试",
                            type: "",
                            icon: "clock"
                        },
                        "考试中": {
                            text: "考试中",
                            type: "blue",
                            icon: "edit"
                        },
                        "已停止": {
                            text: "已停止",
                            type: "red",
                            icon: "power"
                        }
                    };

                    if (!code[e]) {
                        return {
                            text: e,
                            type: "red",
                            icon: "alert-circled"
                        }
                    } else {
                        return code[e];
                    }
                },
                // 获取进度条颜色
                getProgressColor(progress) {
                    if (progress === 0) return '#FF4D4F';
                    if (progress < 30) return '#FAAD14';
                    if (progress < 70) return '#1890FF';
                    return '#52C41A';
                },

                // 获取状态标签类型
                getStatusType(status) {
                    if (status.includes('成功')) return 'success'
                    if (status.includes('失败')) return 'danger'
                    if (status.includes('处理')) return 'warning'
                    return 'info'
                },

                // 检查是否为移动端
                isMobile() {
                    return /Mobi|Android/i.test(navigator.userAgent)
                },

                // 查询订单
                query(id) {
                    this.wk = [];
                    this.id = [];
                    this.queryCount = 0; // 重置查询计数器
                    this.statusTabs = []; // 清空tabs
                    this.activeTab = '全部'; // 重置激活tab
                    if (!this.user) {
                        this.$Message.info("请输入手机号或学号！");
                        return;
                    }
                    this.query2(id);
                },

                // 递归查询订单
                query2(id) {
                    // 添加递归保护
                    this.queryCount++;
                    if (this.queryCount > this.maxQueryCount) {
                        this.loading = false;
                        this.$Message.error('查询次数过多，请重新搜索');
                        console.error('查询递归次数超限，停止查询');
                        return;
                    }

                    this.loading = true;
                    window.req("api.php?act=getOrder", {
                        id: this.id,
                        user: this.user
                    }, this).then(res => {
                        if (res.code == 1) {
                            // 验证 res.data 是否存在且为数组
                            if (!res.data || !Array.isArray(res.data)) {
                                console.warn('API返回的data无效:', res.data);
                                // 继续查询下一批，但有计数器保护
                                this.id.push(res.id || Date.now());
                                this.query2(this.id);
                                return;
                            }

                            // 如果data为空数组，也继续查询下一批
                            if (res.data.length === 0) {
                                console.log('当前批次无数据，继续查询下一批');
                                this.id.push(res.id || Date.now());
                                this.query2(this.id);
                                return;
                            }

                            // 有新数据，继续查询
                            this.id.push(res.id);
                            // 对新数据按时间排序，添加安全检查
                            const newData = [...res.data].sort((a, b) => {
                                // 添加安全检查，防止 addtime 为空
                                const timeA = a.addtime ? new Date(a.addtime.replace(/-/g, '/')).getTime() : 0;
                                const timeB = b.addtime ? new Date(b.addtime.replace(/-/g, '/')).getTime() : 0;
                                return timeB - timeA;
                            });
                            // 将排序后的新数据添加到数组开头
                            this.wk.unshift(...newData);

                            // 减少不必要的DOM操作
                            if (this.wk.length === res.data.length) { // 只在第一批数据时滚动
                                window.scrollTo({
                                    top: 0,
                                    behavior: 'smooth'
                                });
                            }

                            this.query2(this.id);
                        } else if (res.code == 2) {
                            this.loading = false;
                            // 查询完成，更新tabs
                            this.updateStatusTabs();
                            if (this.wk.length > 0) {
                                this.$Message.success('查询完成');
                            } else {
                                this.$Message.info('未查询到相关订单');
                            }
                        } else if (res.code == -1) {
                            this.loading = false;
                            this.$Message.info(res.msg);
                        } else if (res.code == -2) {
                            this.id.push(res.id || Date.now());
                            this.query2(this.id);
                        }
                    }).catch((error) => {
                        console.error('查询订单出错:', error);
                        // 网络错误时也要检查递归次数
                        if (this.queryCount < this.maxQueryCount) {
                            // 如果还没达到最大次数，可以重试一次
                            setTimeout(() => {
                                this.id.push(id || Date.now());
                                this.query2(this.id);
                            }, 2000); // 延迟2秒重试
                        } else {
                            this.loading = false;
                            this.$Message.error('网络错误，查询失败，请重新搜索');
                        }
                    });
                },

                // 补单操作
                budan(e) {
                    if (e.config.budan == 0) {
                        this.$Message.info('该货源不支持补单');
                        return;
                    }
                    if (this.isMobile()) {
                        this.$dialog.confirm({
                            title: '提示',
                            message: '每个订单补单有限，请勿频繁补单！',
                        }).then(() => {
                            this.$toast.loading({
                                message: '加载中...',
                                forbidClick: true,
                            });
                            this.processBudan(e);
                        });
                    } else {
                        this.$Modal.confirm({
                            title: '提示',
                            content: '每个订单补单有限，请勿频繁补单！',
                            onOk: () => {
                                this.processBudan(e);
                            }
                        });
                    }
                },

                // 处理补单请求
                processBudan(e) {
                    window.req("api.php?act=budan", e, this).then(res => {
                        if (this.isMobile()) {
                            this.$toast.clear();
                        }
                        if (res.code == 1) {
                            this.query();
                        }
                        this.$Message.info(res.msg);
                    });
                },

                // 同步进度
                tongbu(e, isAuto = false) {
                    if (e.config.tongbu == 0) {
                        this.$Message.info('该货源不支持同步');
                        return;
                    }
                    // 如果是自动同步且订单异常，直接返回不执行
                    if (isAuto && (e.status === '异常' || e.status === '异常订单' || e.remarks.includes('异常'))) {
                        return;
                    }

                    if (this.isMobile() && !isAuto) {
                        this.$dialog.confirm({
                            title: '提示',
                            message: '请勿频繁点击~',
                        }).then(() => {
                            this.$toast.loading({
                                message: '加载中...',
                                forbidClick: true,
                            });
                            this.processTongbu(e);
                        });
                    } else if (!isAuto) {
                        // 只有手动点击时才处理
                        this.processTongbu(e);
                    }
                },

                // 处理同步请求
                processTongbu(e) {
                    if (e.config.tongbu == 0) {
                        this.$Message.info('该货源不支持同步');
                        return;
                    }

                    // 添加到同步中的列表
                    if (!this.syncingIds.includes(e.id)) {
                        this.syncingIds.push(e.id);
                    }

                    window.req("api.php?act=tongbu", e, this).then(res => {
                        // 从同步中的列表移除
                        const syncIndex = this.syncingIds.indexOf(e.id);
                        if (syncIndex > -1) {
                            this.syncingIds.splice(syncIndex, 1);
                        }

                        if (this.isMobile()) {
                            this.$toast.clear();
                        }

                        if (res.code === 1) {
                            const index = this.wk.findIndex(item => item.id === e.id);
                            if (index !== -1) {
                                let updatedData;
                                // 如果返回了完整的订单数据，更新整个订单信息
                                if (res.data && res.data.id) {
                                    // 保留原有的config信息，因为API返回的data可能不包含config
                                    const originalConfig = this.wk[index].config;

                                    // 更新订单信息
                                    updatedData = {
                                        ...res.data,
                                        config: originalConfig // 保留原有配置
                                    };
                                    this.$set(this.wk, index, updatedData);
                                } else {
                                    // 如果没有返回完整数据，只更新进度
                                    this.$set(this.wk[index], 'process', res.process || this.wk[index].process);
                                    updatedData = this.wk[index];
                                }

                                // 显示同步成功弹窗
                                this.syncSuccessData = updatedData;
                                this.showSyncSuccessModal = true;
                            }
                            // 同步完成后更新tabs（因为订单状态可能发生变化）
                            this.updateStatusTabs();
                        }
                        this.$Message.info(res.msg);
                    }).catch(error => {
                        // 出错时也要从同步列表中移除
                        const syncIndex = this.syncingIds.indexOf(e.id);
                        if (syncIndex > -1) {
                            this.syncingIds.splice(syncIndex, 1);
                        }
                        console.error('同步请求失败:', error);
                    });
                },

                // 判断是否为异常订单
                isErrorOrder(item) {
                    // 只判断明确的异常状态
                    return item.status === '异常' ||
                        item.status === '异常订单' ||
                        (item.remarks && item.remarks.includes('异常通知:') &&
                            !item.remarks.includes('异常通知:无异常')); // 排除"无异常"的情况
                },

                // 获取错误标题
                getErrorTitle(item) {
                    // 直接返回API提供的状态或备注信息
                    if (item.status === '异常' || item.status === '异常订单') {
                        return item.status;
                    }
                    // 如果备注中包含异常信息，返回备注内容
                    if (item.remarks) {
                        return item.remarks;
                    }
                    return '订单异常';
                },

                // 切换文本对齐方式
                toggleTextAlign() {
                    this.textAlign = this.textAlign === 'left' ? 'right' : 'left';
                    localStorage.setItem('orderTextAlign', this.textAlign);
                },

                // 改密功能
                gaimi(item) {
                    this.currentGaimiItem = item;
                    this.newPassword = '';
                    this.gaimiLoading = false;
                    this.showGaimiModal = true;
                },

                // 重置改密表单
                resetGaimiForm() {
                    this.showGaimiModal = false;
                    this.currentGaimiItem = {};
                    this.newPassword = '';
                    this.gaimiLoading = false;
                },

                // 确认改密
                confirmGaimi() {
                    if (!this.newPassword || this.newPassword.trim() === '') {
                        this.$Message.error('请输入新密码');
                        return;
                    }

                    const params = {
                        id: this.currentGaimiItem.id,
                        pwd: this.newPassword.trim(),
                        aid: this.currentGaimiItem.aid
                    };

                    this.gaimiLoading = true;

                    window.req("api.php?act=personalizar&model=gaimi", params, this).then(res => {
                        this.gaimiLoading = false;

                        if (res.code == 1) {
                            this.$Message.success(res.msg || '密码修改成功');
                            this.resetGaimiForm(); // 成功时关闭弹窗
                        } else {
                            this.$Message.error(res.msg || '密码修改失败');
                            // 失败时不关闭弹窗，让用户重新输入
                        }
                    }).catch(error => {
                        this.gaimiLoading = false;
                        this.$Message.error('网络错误，请重试');
                        console.error('改密请求失败:', error);
                    });
                },

                // tabs切换事件
                onTabChange(tabName) {
                    this.activeTab = tabName;
                },

                // 更新状态tabs
                updateStatusTabs() {
                    if (this.wk.length === 0) {
                        this.statusTabs = [];
                        return;
                    }

                    // 统计各个状态的订单数量
                    const statusCount = {};
                    this.wk.forEach(order => {
                        const status = order.status || '未知状态';
                        statusCount[status] = (statusCount[status] || 0) + 1;
                    });

                    // 构建tabs数据
                    const tabs = [{
                        name: '全部',
                        title: `全部 (${this.wk.length})`
                    }];

                    // 按状态排序：完成状态排在最后，其他按数量排序
                    const sortedStatuses = Object.keys(statusCount).sort((a, b) => {
                        // 已完成状态排在最后
                        if (a === '已完成' && b !== '已完成') return 1;
                        if (b === '已完成' && a !== '已完成') return -1;

                        // 其他状态按数量排序
                        return statusCount[b] - statusCount[a];
                    });

                    sortedStatuses.forEach(status => {
                        tabs.push({
                            name: status,
                            title: `${status} (${statusCount[status]})`
                        });
                    });

                    this.statusTabs = tabs;

                    // 如果当前选中的tab不存在于新的tabs中，重置为全部
                    const existingTabNames = tabs.map(tab => tab.name);
                    if (!existingTabNames.includes(this.activeTab)) {
                        this.activeTab = '全部';
                    }
                },

                // ==================== 侧边栏悬浮导航方法（完整首页版本）====================
                // 开始拖动
                startDrag(e) {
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
                }
            },
            beforeDestroy() {
                // 清除定时器
                if (this.progressTimer) {
                    clearInterval(this.progressTimer);
                }

                // 移除拖动相关事件监听（完整首页版本）
                document.removeEventListener('mousemove', this.onDrag);
                document.removeEventListener('mouseup', this.endDrag);
                document.removeEventListener('touchmove', this.onDrag);
                document.removeEventListener('touchend', this.endDrag);

                // 清除悬停计时器
                if (this.hoverTimer) {
                    clearTimeout(this.hoverTimer);
                }
            }
        });
    </script>
</body>
<script>
    loading.style.display = 'none';

    // 背景调试信息
    console.log('🔍 背景调试信息:', {
        BackGround: '<?= (isset($BackGround) ? $BackGround : "未设置") ?>',
        isMobile: /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent),
        userAgent: navigator.userAgent,
        viewport: {
            width: window.innerWidth,
            height: window.innerHeight
        }
    });

    // 延迟检测背景样式，确保CSS已加载
    setTimeout(() => {
        const bodyStyles = window.getComputedStyle(document.body);
        console.log('📱 body元素计算后的样式:', {
            backgroundImage: bodyStyles.backgroundImage,
            backgroundColor: bodyStyles.backgroundColor,
            backgroundSize: bodyStyles.backgroundSize,
            backgroundAttachment: bodyStyles.backgroundAttachment,
            backgroundPosition: bodyStyles.backgroundPosition
        });
    }, 1000);
</script>

</html>