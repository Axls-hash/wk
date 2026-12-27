<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
include_once $_SERVER['DOCUMENT_ROOT'] . '/fun.ajax.php';
global $UserData, $conf, $BackGround, $Data;

// 如果已经登录，跳转到首页
if ($UserData) {
    header('Location: /');
    die;
}

// 获取邀请码（从 URL 参数或 Cookie）
$inviteCode = !empty($Data['code']) ? $Data['code'] : (!empty($_COOKIE[md5('invite_' . href())]) ? $_COOKIE[md5('invite_' . href())] : '');
?>
<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta charset="utf-8">
    <title>用户登录 - <?= $conf['title'] ?></title>

    <!-- Vue和UI库 -->
    <script src="/admin/assets/js/vue.min.js?vs=<?= version() ?>"></script>
    <script src="/admin/assets/js/element.index.min.js?vs=<?= version() ?>" type="application/javascript"></script>
    <link href="/admin/assets/css/element.index.min.css?vs=<?= version() ?>" type="text/css" rel="stylesheet" />
    <script src="/admin/assets/js/jquery.min.js?vs=<?= version() ?>" type="application/javascript"></script>
    <script src="/admin/assets/js/iview.min.js" type="application/javascript"></script>
    <link href="/admin/assets/css/iview.css?vs=<?= version() ?>" type="text/css" rel="stylesheet" />
    <script src="/admin/assets/js/ajax.js?v=<?= date('Y-m-d') ?>&t=4.9.3"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body,
        html {
            height: 100%;
            font-family: 'OPPO Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', sans-serif;
            overflow: hidden;
        }

        /* 动态渐变背景 */
        .login-container {
            <?php if ($BackGround != false) { ?>background-image: url("<?= $BackGround ?>");
            background-size: cover;
            background-position: center;
            <?php } else { ?>background: linear-gradient(-45deg, #667eea, #764ba2, #f093fb, #4facfe);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            <?php } ?>height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }

        /* 背景渐变动画 */
        @keyframes gradientShift {
            0% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }

            100% {
                background-position: 0% 50%;
            }
        }

        /* 浮动粒子背景效果 */
        .stars {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
        }

        .star {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: float 20s infinite ease-in-out;
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
        }

        /* 粒子浮动动画 */
        @keyframes float {

            0%,
            100% {
                transform: translateY(0) translateX(0) scale(1);
                opacity: 0.3;
            }

            25% {
                transform: translateY(-30px) translateX(20px) scale(1.2);
                opacity: 0.6;
            }

            50% {
                transform: translateY(-60px) translateX(-20px) scale(0.8);
                opacity: 0.4;
            }

            75% {
                transform: translateY(-30px) translateX(20px) scale(1.1);
                opacity: 0.5;
            }
        }

        /* 几何装饰元素 */
        .geometric-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            pointer-events: none;
        }

        .shape {
            position: absolute;
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(5px);
            animation: morphing 20s infinite ease-in-out;
        }

        .shape:nth-child(1) {
            width: 400px;
            height: 400px;
            top: -100px;
            left: -100px;
            animation-delay: 0s;
        }

        .shape:nth-child(2) {
            width: 300px;
            height: 300px;
            bottom: -80px;
            right: -80px;
            animation-delay: 5s;
        }

        .shape:nth-child(3) {
            width: 200px;
            height: 200px;
            top: 50%;
            right: 10%;
            animation-delay: 10s;
        }

        /* 形状变换动画 */
        @keyframes morphing {

            0%,
            100% {
                border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
                transform: rotate(0deg) scale(1);
            }

            25% {
                border-radius: 58% 42% 75% 25% / 76% 46% 54% 24%;
                transform: rotate(90deg) scale(1.1);
            }

            50% {
                border-radius: 50% 50% 33% 67% / 55% 27% 73% 45%;
                transform: rotate(180deg) scale(0.9);
            }

            75% {
                border-radius: 33% 67% 58% 42% / 63% 68% 32% 37%;
                transform: rotate(270deg) scale(1.05);
            }
        }

        /* 登录表单容器 - 增强磨砂玻璃效果 */
        .login-box {
            background: rgba(0, 0, 0, 0.65);
            backdrop-filter: blur(30px) saturate(200%);
            -webkit-backdrop-filter: blur(30px) saturate(200%);
            padding: 3rem 2.5rem;
            border-radius: 24px;
            width: 100%;
            max-width: 440px;
            margin: 0 1rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5),
                0 0 0 1px rgba(255, 255, 255, 0.15) inset,
                0 8px 32px rgba(31, 38, 135, 0.37);
            border: 2px solid rgba(255, 255, 255, 0.18);
            z-index: 10;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.8s ease-out;
        }

        /* 登录框出现动画 */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* 登录框内部光效 */
        .login-box::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        .login-box>* {
            position: relative;
            z-index: 1;
        }

        .login-title {
            color: #ffffff;
            font-size: 32px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.8),
                0 0 20px rgba(102, 126, 234, 0.5);
            letter-spacing: 1px;
        }

        .login-subtitle {
            color: #e0e0e0;
            font-size: 15px;
            text-align: center;
            margin-bottom: 2rem;
            font-weight: 400;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.6);
        }

        /* 输入框样式 - 增强视觉效果 */
        .input-group {
            margin-bottom: 1.5rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper::before {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 2;
            border-radius: 2px;
        }

        .input-wrapper:focus-within::before {
            width: 100%;
        }

        .login-input {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid rgba(255, 255, 255, 0.25);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(10px);
            color: #ffffff;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            outline: none;
        }

        .login-input:focus {
            border-color: #667eea;
            background: rgba(255, 255, 255, 0.18);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3),
                0 0 0 4px rgba(102, 126, 234, 0.3);
            transform: translateY(-2px);
        }

        .login-input::placeholder {
            color: rgba(255, 255, 255, 0.5);
            font-weight: 400;
        }

        .login-input::-webkit-input-placeholder {
            color: rgba(255, 255, 255, 0.5);
            font-weight: 400;
        }

        .login-input:-ms-input-placeholder {
            color: rgba(255, 255, 255, 0.5);
            font-weight: 400;
        }

        /* 验证码区域 */
        .captcha-group {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .captcha-input {
            flex: 1;
        }

        .captcha-image {
            width: 130px;
            height: 52px;
            border-radius: 14px;
            cursor: pointer;
            border: 3px solid rgba(255, 255, 255, 0.4);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            object-fit: cover;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .captcha-image:hover {
            border-color: #667eea;
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4),
                0 0 20px rgba(102, 126, 234, 0.4);
        }

        .captcha-image:active {
            transform: translateY(-1px) scale(1.02);
        }

        /* 登录按钮 - 增强渐变和动画效果 */
        .login-button {
            width: 100%;
            padding: 1.125rem;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 1.25rem;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.5),
                0 0 20px rgba(102, 126, 234, 0.3);
            position: relative;
            overflow: hidden;
            letter-spacing: 2px;
            text-transform: uppercase;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        /* 按钮光泽效果 */
        .login-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }

        .login-button:hover::before {
            left: 100%;
        }

        .login-button:hover:not(:disabled) {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.7),
                0 0 30px rgba(102, 126, 234, 0.5);
        }

        .login-button:active:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.5);
        }

        .login-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: linear-gradient(135deg, #999 0%, #666 100%);
        }

        /* 底部链接 */
        .login-links {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .login-link {
            color: #e0e0e0;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .login-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.8),
                0 0 15px rgba(102, 126, 234, 0.6);
        }

        /* 顶部导航 - 增强磨砂玻璃效果 */
        .top-nav {
            position: absolute;
            top: 2rem;
            right: 2rem;
            z-index: 20;
        }

        .top-nav a {
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 2px solid rgba(255, 255, 255, 0.25);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 600;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        .top-nav a:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.3);
        }

        .top-nav a:active {
            transform: translateY(-1px);
        }

        /* 底部版权信息 */
        .footer-text {
            position: absolute;
            bottom: 1.5rem;
            left: 50%;
            transform: translateX(-50%);
            color: #ffffff;
            font-size: 12px;
            font-weight: 500;
            text-align: center;
            z-index: 20;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.8);
            background: rgba(0, 0, 0, 0.3);
            padding: 0.5rem 1.5rem;
            border-radius: 20px;
            backdrop-filter: blur(10px);
        }

        /* 切换按钮样式 - 带滑动动画 */
        .tab-buttons {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 2rem;
            background: rgba(0, 0, 0, 0.3);
            padding: 0.5rem;
            border-radius: 14px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
        }

        /* 滑动指示器背景 */
        .tab-buttons::before {
            content: '';
            position: absolute;
            top: 0.5rem;
            bottom: 0.5rem;
            left: 0.5rem;
            width: calc(50% - 0.875rem);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            transition: transform 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5),
                0 0 30px rgba(102, 126, 234, 0.3);
            z-index: 0;
        }

        /* 注册状态时，指示器滑动到右侧 */
        .tab-buttons.register-mode::before {
            transform: translateX(calc(100% + 0.75rem));
        }

        .tab-button {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 600;
            font-size: 15px;
            background: transparent;
            color: #d0d0d0;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
            position: relative;
            z-index: 1;
        }

        .tab-button.active {
            color: #ffffff;
            transform: scale(1.02);
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .tab-button:not(.active):hover {
            color: #ffffff;
            transform: scale(1.01);
        }

        /* 点击时的反馈效果 */
        .tab-button:active {
            transform: scale(0.98);
        }

        /* 响应式设计 - 移动端适配 */
        @media (max-width: 768px) {
            .login-box {
                padding: 2rem 1.5rem;
                max-width: 90%;
            }

            .login-title {
                font-size: 26px;
            }

            .login-subtitle {
                font-size: 13px;
            }

            .top-nav {
                top: 1rem;
                right: 1rem;
            }

            .top-nav a {
                font-size: 12px;
                padding: 0.6rem 1.2rem;
            }

            .captcha-group {
                flex-direction: column;
            }

            .captcha-image {
                width: 100%;
                height: 52px;
            }

            .footer-text {
                font-size: 11px;
                max-width: 90%;
            }

            .shape {
                display: none;
            }

            .login-button {
                letter-spacing: 1px;
                font-size: 15px;
            }
        }

        /* Loading动画 - 增强效果 */
        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .loading-spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 3px solid rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            border-top-color: white;
            border-right-color: white;
            animation: spin 0.6s linear infinite;
            margin-right: 10px;
            vertical-align: middle;
        }

        /* 按钮点击涟漪效果 */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            transform: scale(0);
            animation: ripple-effect 0.6s ease-out;
            pointer-events: none;
        }

        @keyframes ripple-effect {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* 输入框聚焦光晕效果 */
        @keyframes glow {

            0%,
            100% {
                box-shadow: 0 0 5px rgba(255, 255, 255, 0.2);
            }

            50% {
                box-shadow: 0 0 20px rgba(255, 255, 255, 0.4);
            }
        }
    </style>
</head>

<body>
    <div id="app">
        <div class="login-container">
            <!-- 浮动粒子背景 -->
            <div class="stars"></div>

            <!-- 几何装饰元素 -->
            <div class="geometric-shapes">
                <div class="shape"></div>
                <div class="shape"></div>
                <div class="shape"></div>
            </div>

            <!-- 顶部导航 -->
            <div class="top-nav">
                <a href="/">返回首页</a>
            </div>

            <!-- 登录/注册表单 -->
            <div class="login-box">
                <h2 class="login-title"><?= $conf['title'] ?></h2>
                <p class="login-subtitle">{{ isLogin ? '欢迎登录' : '欢迎注册' }}</p>

                <!-- 登录/注册切换按钮 -->
                <?php if ($conf['register'] == 1) { ?>
                    <div class="tab-buttons" :class="{ 'register-mode': !isLogin }">
                        <button
                            class="tab-button"
                            :class="{ active: isLogin }"
                            @click="isLogin = true">
                            登录
                        </button>
                        <button
                            class="tab-button"
                            :class="{ active: !isLogin }"
                            @click="isLogin = false">
                            注册
                        </button>
                    </div>
                <?php } ?>

                <!-- 用户名 -->
                <div class="input-group">
                    <div class="input-wrapper">
                        <input
                            class="login-input"
                            v-model="username"
                            type="text"
                            :placeholder="isLogin ? '请输入账号' : '请设置账号'"
                            @keyup.enter="handleSubmit"
                            autocomplete="username">
                    </div>
                </div>

                <!-- 密码 -->
                <div class="input-group">
                    <div class="input-wrapper">
                        <input
                            class="login-input"
                            v-model="password"
                            type="password"
                            :placeholder="isLogin ? '请输入密码' : '请设置密码'"
                            @keyup.enter="handleSubmit"
                            :autocomplete="isLogin ? 'current-password' : 'new-password'">
                    </div>
                </div>

                <!-- 邀请码（仅注册时显示，且需要邀请码时） -->
                <?php if ($conf['is_reg'] == 1 && $conf['register'] == 1) { ?>
                    <!-- 如果有邀请码，隐藏输入框但保留数据提交 -->
                    <?php if (!empty($inviteCode)) { ?>
                        <input v-model="inviteToken" type="hidden" v-if="!isLogin">
                    <?php } else { ?>
                        <!-- 无邀请码时显示输入框 -->
                        <div class="input-group" v-if="!isLogin">
                            <div class="input-wrapper">
                                <input
                                    class="login-input"
                                    v-model="inviteToken"
                                    type="text"
                                    placeholder="请输入邀请码"
                                    @keyup.enter="handleSubmit"
                                    autocomplete="off">
                            </div>
                        </div>
                    <?php } ?>
                <?php } ?>

                <!-- 验证码 -->
                <div class="captcha-group">
                    <div class="input-wrapper captcha-input">
                        <input
                            class="login-input"
                            v-model="code"
                            type="text"
                            placeholder="验证码"
                            @keyup.enter="handleSubmit"
                            autocomplete="off">
                    </div>
                    <img
                        :src="codeUrl"
                        @click="refreshCode"
                        class="captcha-image"
                        alt="验证码"
                        title="点击刷新验证码">
                </div>

                <!-- 提交按钮 -->
                <button
                    class="login-button"
                    @click="handleSubmit"
                    :disabled="loading">
                    <span v-if="loading" class="loading-spinner"></span>
                    {{ loading ? (isLogin ? '登录中...' : '注册中...') : (isLogin ? '登 录' : '注 册') }}
                </button>

                <!-- 底部链接 -->
                <div class="login-links">
                    <a href="javascript:void(0)" @click="forgotPassword" class="login-link">忘记密码？</a>
                </div>
            </div>

            <!-- 底部版权 -->
            <?php if (!empty($conf['footer'])) { ?>
                <div class="footer-text"><?= $conf['footer'] ?></div>
            <?php } ?>
        </div>
    </div>

    <script>
        // 创建浮动粒子效果
        function createStars() {
            const starsContainer = document.querySelector('.stars');
            if (!starsContainer) return;

            const starCount = 50;
            for (let i = 0; i < starCount; i++) {
                const star = document.createElement('div');
                star.classList.add('star');

                // 随机大小
                const size = Math.random() * 4 + 2;
                star.style.width = `${size}px`;
                star.style.height = `${size}px`;

                // 随机位置
                star.style.left = `${Math.random() * 100}%`;
                star.style.top = `${Math.random() * 100}%`;

                // 随机动画延迟
                star.style.animationDelay = `${Math.random() * 20}s`;
                star.style.animationDuration = `${15 + Math.random() * 10}s`;

                starsContainer.appendChild(star);
            }
        }

        // 页面加载完成后创建粒子
        createStars();

        // 鼠标移动视差效果
        document.addEventListener('mousemove', (e) => {
            const shapes = document.querySelectorAll('.shape');
            const loginBox = document.querySelector('.login-box');

            const mouseX = e.clientX / window.innerWidth;
            const mouseY = e.clientY / window.innerHeight;

            // 几何形状视差
            shapes.forEach((shape, index) => {
                const speed = (index + 1) * 10;
                const x = (mouseX - 0.5) * speed;
                const y = (mouseY - 0.5) * speed;
                shape.style.transform = `translate(${x}px, ${y}px)`;
            });

            // 登录框微妙倾斜效果
            if (loginBox) {
                const rotateX = (mouseY - 0.5) * 5;
                const rotateY = (mouseX - 0.5) * -5;
                loginBox.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg)`;
            }
        });

        // 添加涟漪效果函数
        function createRipple(event) {
            const button = event.currentTarget;
            const ripple = document.createElement('span');
            const rect = button.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = event.clientX - rect.left - size / 2;
            const y = event.clientY - rect.top - size / 2;

            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');

            button.appendChild(ripple);

            ripple.addEventListener('animationend', () => {
                ripple.remove();
            });
        }

        // 为登录按钮添加涟漪效果
        document.addEventListener('DOMContentLoaded', () => {
            const loginButton = document.querySelector('.login-button');
            if (loginButton) {
                loginButton.addEventListener('click', createRipple);
            }
        });

        // Vue实例
        new Vue({
            el: '#app',
            data() {
                return {
                    // 如果有邀请码，直接显示注册表单；否则显示登录表单
                    isLogin: <?php echo (!empty($inviteCode) && $conf['register'] == 1) ? 'false' : 'true'; ?>,
                    username: "",
                    password: "",
                    code: "",
                    inviteToken: "<?= $inviteCode ?>", // 从 PHP 获取邀请码
                    loading: false,
                    codeUrl: "/user/api.php?act=getLoginImage&t=" + Math.random()
                }
            },
            mounted() {
                // 如果有登录提示，显示
                <?php if (!empty($conf['userLoginAlert'])) { ?>
                    this.showLoginAlert();
                <?php } ?>
            },
            watch: {
                // 切换登录/注册时刷新验证码
                isLogin(newVal) {
                    this.refreshCode();
                    // 切换到注册时，如果有注册须知则显示
                    if (!newVal) {
                        <?php if (!empty($conf['userInviteAlert'])) { ?>
                            this.showRegisterAlert();
                        <?php } ?>
                    }
                }
            },
            methods: {
                // 刷新验证码
                refreshCode() {
                    if (this.isLogin) {
                        this.codeUrl = "/user/api.php?act=getLoginImage&t=" + Math.random();
                    } else {
                        this.codeUrl = "/user/api.php?act=getVsCode&t=" + Math.random();
                    }
                },

                // 统一提交处理
                handleSubmit() {
                    if (this.isLogin) {
                        this.login();
                    } else {
                        this.register();
                    }
                },

                // 登录
                login() {
                    // 验证输入
                    if (!this.username) {
                        this.$Message.warning('请输入账号');
                        return;
                    }
                    if (!this.password) {
                        this.$Message.warning('请输入密码');
                        return;
                    }
                    if (!this.code) {
                        this.$Message.warning('请输入验证码');
                        return;
                    }

                    this.loading = true;

                    window.req("/user/api.php?act=login", {
                        username: this.username,
                        password: this.password,
                        code: this.code
                    }, {}, this).then(res => {
                        this.loading = false;
                        if (res.code == 1) {
                            this.$Message.success(res.msg);
                            // 延迟跳转，让用户看到成功提示
                            setTimeout(() => {
                                window.location.href = '/';
                            }, 500);
                        } else {
                            this.$Message.error(res.msg);
                            // 登录失败，刷新验证码
                            this.refreshCode();
                            this.code = '';
                        }
                    }).catch(err => {
                        this.loading = false;
                        this.$Message.error('登录失败，请重试');
                        this.refreshCode();
                        this.code = '';
                    });
                },

                // 注册
                register() {
                    // 验证输入
                    if (!this.username) {
                        this.$Message.warning('请设置账号');
                        return;
                    }
                    if (!this.password) {
                        this.$Message.warning('请设置密码');
                        return;
                    }
                    <?php if ($conf['is_reg'] == 1) { ?>
                        if (!this.inviteToken) {
                            this.$Message.warning('请输入邀请码');
                            return;
                        }
                    <?php } ?>
                    if (!this.code) {
                        this.$Message.warning('请输入验证码');
                        return;
                    }

                    this.loading = true;

                    window.req("/user/api.php?act=userInvite", {
                        username: this.username,
                        password: this.password,
                        token: this.inviteToken,
                        code: this.code
                    }, {}, this).then(res => {
                        this.loading = false;
                        if (res.code == 1) {
                            this.$Message.success(res.msg);
                            // 注册成功后自动切换到登录
                            setTimeout(() => {
                                this.isLogin = true;
                                this.code = '';
                                this.refreshCode();
                            }, 1000);
                        } else {
                            this.$Message.error(res.msg);
                            // 注册失败，刷新验证码
                            this.refreshCode();
                            this.code = '';
                        }
                    }).catch(err => {
                        this.loading = false;
                        this.$Message.error('注册失败，请重试');
                        this.refreshCode();
                        this.code = '';
                    });
                },

                // 忘记密码
                forgotPassword() {
                    this.$Modal.info({
                        title: '忘记密码？',
                        content: '请联系管理员重置密码。'
                    });
                },

                // 显示登录提示
                showLoginAlert() {
                    this.$Modal.warning({
                        title: '用户须知',
                        content: `<?= $conf['userLoginAlert'] ?>`
                    });
                },

                // 显示注册提示
                showRegisterAlert() {
                    this.$Modal.warning({
                        title: '注册须知',
                        content: `<?= $conf['userInviteAlert'] ?>`
                    });
                }
            }
        });
    </script>
</body>

</html>