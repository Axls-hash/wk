<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$title = "用户注册 - ";
include_once 'header.php';
global $UserData, $conf, $judge, $Data;
if ($UserData) {
    header('Location: /user/?mod=index');
    exit;
} else {
    // 优先从 URL 参数获取邀请码，如果没有再从 Cookie 获取
    $code = !empty($Data['code']) ? $Data['code'] : (!empty($_COOKIE[md5('invite_' . href())]) ? $_COOKIE[md5('invite_' . href())] : '');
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
            backdrop-filter: blur(20px);
            padding: 2rem;
            border-radius: 10px;
            width: 320px;
            text-align: center;
            z-index: 1;
            <?php if ($BackGround != false) {
                echo 'background-color: rgba(255, 255, 255, 0.15);';
            } else {
                echo 'background-color: #70a4e9;';
            } ?>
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
                <div class="form-container" style="text-align: left;">
                    <h2 style="text-align: center;">
                        <?= $conf['title'] ?>
                    </h2>
                    <input class="username" v-model="username" type="text" placeholder="登录账号" required>
                    <input class="username" v-model="password" type="password" placeholder="登录密码" required>
                    <input class="username" style="width: 60%;" v-model="vscode" type="text" placeholder="验证码" required>
                    <img @click="getVsCode" style="width:38%;height:40px;border-radius: 5px;" :src="image" />
                    <?php if ($conf['is_reg'] == 1 && !$judge) {
                        // 如果 $code 不为空，隐藏输入框但保留数据提交
                        if (!empty($code)) {
                            echo '<input class="username" v-model="token" type="hidden">';
                        } else {
                            echo '<input class="username" v-model="token" type="text" placeholder="邀请码" required>';
                        }
                    } ?>
                    <i-button :loading="loading" @click="login" class="button-s" type="submit">注 册</i-button>
                    <a href="#" @click="RetrievePassword" class="forgot-password">登录账号</a>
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
                    image: "api.php?act=getVsCode",
                    vscode: "",
                    username: "",
                    password: "",
                    token: "<?= $code ?>",
                    loading: false
                }
            },
            mounted() {
                <?php
                if (!empty($conf['userInviteAlert'])) {
                    echo 'this.userInviteAlert()';
                }
                ?>
            },
            methods: {
                getVsCode() {
                    this.image = "api.php?act=getVsCode&t=" + new Date().getTime();
                },
                userInviteAlert() {
                    this.$Modal.warning({
                        title: '注册须知',
                        content: `<?= $conf['userInviteAlert'] ?>`
                    })
                },
                RetrievePassword() {
                    window.location.href = '/user/?mod=login';
                },
                login() {
                    this.loading = true;
                    window.req("api.php?act=userInvite", {
                        username: this.username,
                        password: this.password,
                        token: this.token,
                        code: this.vscode
                    }, {}, this).then(res => {
                        this.loading = false;
                        if (res.code == 1) {
                            window.location.href = '/user/?mod=login';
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