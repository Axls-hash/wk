<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
global $UserData, $conf;
?>

<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no">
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
            background: #f5f7fa;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }

        .page-container {
            max-width: 500px;
            margin: 20px auto;
            padding: 0 15px;
            padding-bottom: 120px;
        }

        .search-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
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
            display: inline-block;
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

        /* 确保底部导航栏固定在底部 */
        .van-tabbar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 100;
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
            /* 显示两行后省略 */
            overflow: hidden;
            word-break: break-all;
        }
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
                <div class="order-title">
                    订单查询
                    <el-tooltip content="切换文本对齐方式" placement="top">
                        <el-button
                            type="text"
                            size="small"
                            @click="toggleTextAlign"
                            style="float: right;">
                            <i :class="textAlign === 'left' ? 'el-icon-align-left' : 'el-icon-align-right'"></i>
                        </el-button>
                    </el-tooltip>
                </div>
                <i-input
                    v-model="user"

                    placeholder="请输入账号/手机号搜索"
                    @on-enter="query">
                </i-input>

                <i-button
                    type="primary"
                    long
                    style="margin-top: 10px;"
                    icon="search"
                    :loading="loading"
                    @click="query">
                    查询
                </i-button>
            </div>

            <!-- 订单列表 -->
            <div v-for="item in wk" :key="item.id" class="order-card">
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
                                <div class="progress-inner"
                                    :style="{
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
                            <Icon @click="openAlert(item.remarks)" size="15" color="#57a3f3" type="ios-eye"></Icon>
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
                            <Icon :type="code(item.status).icon"></Icon><span style="margin-left: 3px;"> {{code(item.status).text}}</span>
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
                        <i-button type="primary" size="small" @click="budan(item)">
                            <Icon type="clock"></Icon> 补刷订单
                        </i-button>
                        <i-button type="warning" v-if="item.hy_type == 2"
                            @click="tongbu(item)">
                            <Icon type="shuffle"></Icon>
                            同步进度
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
                        <i-button type="primary" size="small" @click="budan(item)">
                            <Icon type="clock"></Icon> 补刷订单
                        </i-button>
                        <i-button type="warning" size="small" v-if="item.hy_type == 2"
                            @click="tongbu(item)">
                            <Icon type="shuffle"></Icon>
                            同步进度
                        </i-button>
                    </div>
                </div>
            </div>

            <!-- 空状态 -->
            <div v-if="wk.length === 0" class="search-tip">
                <i class="el-icon-search"></i>
                <span>输入账号或手机号开始搜索</span>
            </div>
        </div>

        <!-- 恢复底部导航栏 -->
        <van-tabbar v-model="active">
            <van-tabbar-item @click="location.href='/'" icon="home-o">首页</van-tabbar-item>
            <van-tabbar-item @click="location.href='/?mod=order'" icon="completed">查单</van-tabbar-item>
            <van-tabbar-item v-if="<?= $conf['user_code'] ?> == 1" @click="location.href='/user'" icon="manager-o">我的</van-tabbar-item>
        </van-tabbar>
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
                    queryCount: 0, // 添加查询计数器，防止无限递归
                    maxQueryCount: 50 // 最大查询次数限制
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

                <?php if (!empty($conf['orderAlert'])) {  ?>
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

                // 修改自动同步逻辑，只同步正常订单
                this.progressTimer = setInterval(() => {
                    this.wk.forEach(item => {
                        // 只在完全正常的状态下自动同步
                        if (item.status !== '异常' &&
                            item.status !== '异常订单' &&
                            item.status !== '已完成' &&
                            !item.remarks.includes('异常') &&
                            item.process < 100) {
                            this.tongbu(item, true);
                        }
                    });
                }, 30000);
            },
            methods: {
                openAlert(e) {
                    this.$Modal.info({
                        title: '备注',
                        content: e
                    });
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
                                // 如果data无效，但code为1，说明可能还有更多数据，继续查询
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

                            // 对新数据按时间排序
                            const newData = [...res.data].sort((a, b) => {
                                // 添加安全检查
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
                    window.req("api.php?act=tongbu", e, this).then(res => {
                        if (this.isMobile()) {
                            this.$toast.clear();
                        }
                        if (res.code === 1) {
                            // 更新进度时添加动画效果
                            const index = this.wk.findIndex(item => item.id === e.id);
                            if (index !== -1) {
                                this.$set(this.wk[index], 'process', res.process || this.wk[index].process);
                            }
                        }
                        this.$Message.info(res.msg);
                    });
                },

                // 判断是否为异常订单
                isErrorOrder(item) {
                    // 只判断明确的异常状态
                    return item.status === '异常' ||
                        item.status === '异常订单' ||
                        (item.remarks.includes('异常通知:') &&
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
                }
            },
            beforeDestroy() {
                // 清除定时器
                if (this.progressTimer) {
                    clearInterval(this.progressTimer);
                }
            }
        });
    </script>
</body>
<script>
    loading.style.display = 'none';
</script>

</html>