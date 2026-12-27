<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$title = "用户登陆 - ";
include_once 'header.php';
global $UserData, $conf;
if ($UserData) {
    echo "<script>window.location.href = 'index.php';</script>";
    die;
} else {
?>
    <style>
        body,
        html {
            height: 100%;
            margin: 0;
            font-family: Arial, sans-serif;
            overflow: hidden;
        }

        .container {
            background-image: url("<?= $BackGround ?>");
            background-size: cover;
            background-position: center;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }

        .stars {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .star {
            position: absolute;
            width: 2px;
            height: 2px;
            background: white;
            border-radius: 50%;
            animation: twinkle 5s infinite;
        }

        @keyframes twinkle {
            0% {
                opacity: 0;
            }

            50% {
                opacity: 1;
            }

            100% {
                opacity: 0;
            }
        }

        .form-container {
            <?php if ($BackGround != false) {
                echo 'background-color: rgba(255, 255, 255, 0.15);';
            } else {
                echo 'background-color: #70a4e9;';
            }

            ?>backdrop-filter: blur(20px);
            padding: 2rem;
            border-radius: 10px;
            width: 320px;
            text-align: center;
            z-index: 1;
        }

        h2 {
            color: white;
            margin-bottom: 1.5rem;
        }

        input {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border: none;
            border-radius: 5px;
            box-sizing: border-box;
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
        }

        input::placeholder {
            color: #606266;
        }

        .button-s {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 5px;
            background-color: #0e7ded;
            color: white;
            cursor: pointer;
            font-weight: bold;
        }

        .forgot-password {
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            margin-top: 1rem;
            display: inline-block;
        }

        .top-right {
            position: absolute;
            top: 1rem;
            right: 1rem;
            z-index: 2;
        }

        .top-right a {
            color: white;
            text-decoration: none;
            margin-left: 1rem;
            font-size: 0.9rem;
        }

        .bottom-text {
            position: absolute;
            bottom: 1rem;
            left: 50%;
            transform: translateX(-50%);
            color: white;
            font-size: 0.8rem;
            z-index: 2;
        }

        .username {
            color: rgba(0, 0, 0, 0.8);
        }
    </style>

    <body>
        <div id="app">
            <div class="container">
                <div class="stars"></div>
                <div class="form-container">
                    <h2>
                        <?= $conf['title'] ?>
                    </h2>
                    <input class="username" v-model="username" type="text" placeholder="登录账号" required>
                    <input class="username" v-model="password" type="password" placeholder="登录密码" required>
                    <input class="username" v-model="code" type="text" placeholder="验证码" style="width:60%" required>
                    <img :src="codeUrl" @click="getVsCode" style="width: 38%;border-radius: 5px;" />
                    <i-button :loading="loading" @click="login" class="button-s" type="submit">登 录</i-button>
                    <a href="#" @click="window.location.href='/'" class="forgot-password">返回首页</a>
                    <a href="#" @click="RetrievePassword" class="forgot-password">忘记密码？</a>
                    <a href="#" @click="Retrieve" class="forgot-password">注册账号</a>
                </div>
            </div>
        </div>
    </body>
    <script>
        function createStars() {
            const starsContainer = document.querySelector('.stars');
            const starCount = 100;

            for (let i = 0; i < starCount; i++) {
                const star = document.createElement('div');
                star.classList.add('star');
                star.style.left = `${Math.random() * 100}%`;
                star.style.top = `${Math.random() * 100}%`;
                star.style.animationDelay = `${Math.random() * 5}s`;
                starsContainer.appendChild(star);
            }
        }

        createStars();
    </script>
    <script>
        new Vue({
            el: '#app',
            data() {
                return {
                    username: "",
                    password: "",
                    token: "",
                    loading: false,
                    code: "",
                    codeUrl: "api.php?act=getLoginImage"
                }
            },
            mounted() {
                <?php
                if (!empty($conf['userLoginAlert'])) {
                    echo 'this.userLoginAlert()';
                }
                ?>
            },
            methods: {
                getVsCode() {
                    this.codeUrl = "api.php?act=getLoginImage&t=" + Math.random();
                },
                Retrieve() {
                    window.location.href = '/user/?mod=invite';
                },
                userLoginAlert() {
                    this.$Modal.warning({
                        title: '用户须知',
                        content: `<?= $conf['userLoginAlert'] ?>`
                    })
                },
                RetrievePassword() {
                    this.$Modal.info({
                        title: '忘记密码？',
                        content: '请联系管理员重置密码。'
                    })
                },
                login() {
                    this.loading = true;
                    window.req("api.php?act=login", {
                        username: this.username,
                        password: this.password,
                        code: this.code
                    }, {}, this).then(res => {
                        this.loading = false;
                        if (res.code == 1) {
                            window.location.href = 'index.php';
                        } else {
                            this.getVsCode();
                        }
                        this.$Message.info(res.msg);
                    })
                }
            }
        })
    </script>

    </html>
<?php
}

?>