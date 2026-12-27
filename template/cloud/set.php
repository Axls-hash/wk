<i?php

    global $conf;
    ?>
    <!doctype html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport"
            content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="ie=edge">
        <title>模板配置</title>
        <script src="https://assets.ithxs.com/cdn/vue/2.7.9/vue.js"></script>
        <script src="https://lib.baomitu.com/element-ui/2.15.9/index.js"></script>
        <link href="https://lib.baomitu.com/element-ui/2.15.9/theme-chalk/index.min.css" rel="stylesheet">
        <script src="https://assets.ithxs.com/cdn/jquery/3.6.0/jquery.js"></script>
        <link href="https://lib.baomitu.com/layui/2.8.18/css/layui.css" rel="stylesheet">
        <script src="https://lib.baomitu.com/layui/2.8.18/layui.js"></script>
        <link href="https://assets.ithxs.com/cdn/iview/2.9.2/iview.css" rel="stylesheet">
        <script src="https://assets.ithxs.com/cdn/iview/2.9.2/iview.js"></script>
    </head>

    <body>
        <div id="app" style="padding: 1em;">
            <div style="background-color: #ffffff;padding: 1em;">
                <el-form>
                    <el-form-item label="首页顶部黄色通知内容">
                        <i-input placeholder="仅支持文字" v-model="obj.alert"></i-input>
                    </el-form-item>
                    <el-form-item label="首页滚动图配置">
                        <i-input type="textarea" :rows="3" placeholder="图片链接||转跳地址，一行一个！" v-model="obj.image"></i-input>
                        <i-button type="primary" style="margin-top: 5px;" @click="uploadBannerImage">上传轮播图</i-button>
                    </el-form-item>
                    <el-form-item label="默认图片" error="图片加载失败时默认显示的图片">
                        <i-input type="textarea" :rows="3" placeholder="图片链接" v-model="obj.default_image"></i-input>
                        <i-button type="primary" style="margin-top: 5px;" @click="uploadImage">上传图片</i-button>
                        <div v-if="obj.default_image" style="margin-top: 10px;">
                            <img :src="obj.default_image" style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;" alt="默认图片预览">
                            <i-button type="error" size="small" style="margin-left: 10px;" @click="clearDefaultImage">清除</i-button>
                        </div>
                    </el-form-item>
                    <!-- 启用个人中心 -->
                    <el-form-item label="启用个人中心">
                        <div style="display: flex;align-items: center;width: 100%;">
                            <el-switch active-value="1" inactive-value="0" active-text="启用" inactive-text="关闭" v-model="obj.personal_center" active-color="#13ce66" inactive-color="#ff4949" size="large"></el-switch>
                        </div>
                    </el-form-item>
                    <el-form-item label="静态资源">
                        <i-select v-model="obj.cloud" placeholder="网站乱码请选择">
                            <i-option value="1">本地（需SSL）</i-option>
                            <i-option value="2">云端</i-option>
                        </i-select>
                        <span style="color: #999;font-size: 12px;">
                            <p>
                                本地需要SSL证书
                            </p>
                            <p>
                                云端使用官方节点遍布全球，速度快，不需要配置SSL证书
                            </p>
                        </span>
                    </el-form-item>
                    <!-- 默认首页 -->
                    <el-form-item label="默认首页">
                        <i-select v-model="obj.personal_home" placeholder="请选择默认首页">
                            <i-option value="1">默认首页</i-option>
                            <i-option value="2">分类页面</i-option>
                            <i-option value="3">查单进度</i-option>
                            <i-option value="4">个人中心</i-option>
                        </i-select>
                    </el-form-item>
                    <el-form-item label="授权密钥">
                        <div style="margin-bottom: 10px;">
                            <el-button type="primary" size="small" @click="addDomainKey">+ 新增域名</el-button>
                        </div>
                        <div v-for="(item, index) in domainKeyList" :key="index" style="margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                            <el-input v-model="item.domain" placeholder="请输入域名" style="flex: 1;"></el-input>
                            <span style="color: #999;">=></span>
                            <el-input v-model="item.key" placeholder="请输入授权密钥" style="flex: 2;"></el-input>
                            <el-button type="danger" size="small" @click="removeDomainKey(index)" v-if="domainKeyList.length > 1">删除</el-button>
                        </div>
                    </el-form-item>
                    <i-button long type="success" @click="save">保 存</i-button>
                </el-form>
            </div>
        </div>
        <script>
            let v = new Vue({
                el: "#app",
                data() {
                    return {
                        activeName: "1",
                        InfromData: [],
                        options: [],
                        AppApies: {},
                        obj: {
                            image: '',
                            default_image: '',
                            alert: '',
                            cloud: '2',
                            publicKey: '',
                            personal_center: '1',
                            personal_home: '1',
                        },
                        role: "user",
                        class2: [],
                        cid: [],
                        selectList: [],
                        name: "",
                        domainKeyList: [{
                            domain: '',
                            key: ''
                        }]
                    }
                },
                methods: {
                    /**
                     * 通用图片上传方法
                     * @param {Function} onSuccess - 成功回调函数，参数为图片路径
                     * @param {Function} onError - 失败回调函数，参数为错误信息
                     */
                    commonUploadImage(onSuccess, onError) {
                        // 创建文件选择器
                        const input = document.createElement('input');
                        input.type = 'file';
                        input.accept = 'image/png,image/jpeg,image/gif';
                        input.style.display = 'none';

                        input.onchange = (event) => {
                            const file = event.target.files[0];
                            if (!file) return;

                            // 验证文件类型
                            const allowedTypes = ['image/png', 'image/jpeg', 'image/gif'];
                            if (!allowedTypes.includes(file.type)) {
                                const errorMsg = '只允许上传 PNG、JPEG、GIF 格式的图片！';
                                this.$Message.error(errorMsg);
                                if (onError) onError(errorMsg);
                                return;
                            }

                            // 验证文件大小 (5MB)
                            if (file.size > 5 * 1024 * 1024) {
                                const errorMsg = '图片大小不能超过5MB！';
                                this.$Message.error(errorMsg);
                                if (onError) onError(errorMsg);
                                return;
                            }

                            // 显示加载提示
                            const loading = layer.load(2, {
                                shade: [0.3, '#000'],
                                content: '正在上传图片...'
                            });

                            // 创建 FormData 对象
                            const formData = new FormData();
                            formData.append('file', file);
                            formData.append('relative', '1'); // 返回相对路径

                            // 上传图片
                            $.ajax({
                                url: '/admin/api.php?act=image_up',
                                type: 'POST',
                                data: formData,
                                processData: false,
                                contentType: false,
                                success: (res) => {
                                    layer.close(loading);
                                    if (res.code === 0 && res.SrcArr && res.SrcArr.length > 0) {
                                        this.$Message.success('图片上传成功！');
                                        if (onSuccess) onSuccess(res.SrcArr[0]);
                                    } else {
                                        const errorMsg = res.msg || '图片上传失败！';
                                        this.$Message.error(errorMsg);
                                        if (onError) onError(errorMsg);
                                    }
                                },
                                error: (xhr, status, error) => {
                                    layer.close(loading);
                                    const errorMsg = '上传失败：' + error;
                                    this.$Message.error(errorMsg);
                                    if (onError) onError(errorMsg);
                                }
                            });
                        };

                        // 触发文件选择
                        document.body.appendChild(input);
                        input.click();
                        document.body.removeChild(input);
                    },
                    uploadImage() {
                        this.commonUploadImage(
                            (imagePath) => {
                                // 上传成功，将路径赋值给默认图片字段
                                this.obj.default_image = imagePath;
                            },
                            (error) => {
                                console.error('默认图片上传失败：', error);
                            }
                        );
                    },
                    uploadBannerImage() {
                        this.commonUploadImage(
                            (imagePath) => {
                                // 询问用户是否添加跳转链接
                                layer.prompt({
                                    title: '请输入跳转链接（可选）',
                                    formType: 2,
                                    value: '',
                                    area: ['300px', '200px']
                                }, (value, index, elem) => {
                                    layer.close(index);
                                    // 格式化轮播图配置
                                    const bannerConfig = value ? `${imagePath}||${value}` : `${imagePath}||#`;
                                    console.log('上传的轮播图配置:', bannerConfig);

                                    // 确保obj.image是字符串类型
                                    if (!this.obj.image) {
                                        this.obj.image = '';
                                    }

                                    // 添加到现有配置中
                                    let newImageValue;
                                    if (this.obj.image && this.obj.image.trim() !== '') {
                                        newImageValue = this.obj.image + '\n' + bannerConfig;
                                    } else {
                                        newImageValue = bannerConfig;
                                    }

                                    // 使用Vue.set确保响应式更新
                                    this.$set(this.obj, 'image', newImageValue);
                                    console.log('更新后的image值:', this.obj.image);
                                    this.$Message.success('轮播图添加成功！');
                                });
                            },
                            (error) => {
                                console.error('轮播图上传失败：', error);
                            }
                        );
                    },
                    clearDefaultImage() {
                        this.obj.default_image = '';
                        this.$Message.success('默认图片已清除');
                    },
                    customGetValue(e) {
                        console.log(e);
                        return e.cid;
                    },
                    handleChange(e, i) {
                        console.log(e, i);
                    },
                    modifyCollection(collection, keys, name) {
                        return collection.map(obj => {
                            return Object.keys(obj).reduce((acc, key) => {
                                let newKey = key === name ? keys : key;
                                acc[newKey] = obj[key];
                                return acc;
                            }, {});
                        });
                    },
                    handleSelectionChange(e) {
                        this.selectList = [];
                        console.log(e);
                        e.forEach(k => {
                            this.selectList.push(k.cid);
                        })
                    },
                    // 添加域名密钥对
                    addDomainKey() {
                        this.domainKeyList.push({
                            domain: '',
                            key: ''
                        });
                    },
                    // 删除域名密钥对
                    removeDomainKey(index) {
                        this.domainKeyList.splice(index, 1);
                    },
                    // 将域名密钥列表转换为对象格式
                    convertDomainKeyToObject() {
                        const publicKeyObj = {};
                        this.domainKeyList.forEach(item => {
                            if (item.domain && item.key) {
                                publicKeyObj[item.domain] = item.key;
                            }
                        });
                        return publicKeyObj;
                    },
                    // 将对象格式转换为域名密钥列表
                    convertObjectToDomainKeyList(publicKeyObj) {
                        if (publicKeyObj && typeof publicKeyObj === 'object') {
                            const domainKeyList = [];
                            Object.keys(publicKeyObj).forEach(domain => {
                                if (domain && publicKeyObj[domain]) {
                                    domainKeyList.push({
                                        domain: domain,
                                        key: publicKeyObj[domain]
                                    });
                                }
                            });
                            // 如果没有数据，至少保留一个空行
                            if (domainKeyList.length === 0) {
                                domainKeyList.push({
                                    domain: '',
                                    key: ''
                                });
                            }
                            this.$set(this, 'domainKeyList', domainKeyList);
                        } else {
                            // 如果publicKey不是对象格式，初始化为空列表
                            this.$set(this, 'domainKeyList', [{
                                domain: '',
                                key: ''
                            }]);
                        }
                    },
                    save() {
                        var load = layer.load(2);

                        // 将域名密钥列表转换为对象格式并保存到publicKey字段
                        const saveData = {
                            ...this.obj
                        };
                        saveData.publicKey = this.convertDomainKeyToObject();

                        $.post("/admin/api.php?act=ViewSet&key=cloud&ViewType=home", saveData).then(res => {
                            layer.close(load);
                            if (res.code == 1) {
                                layer.msg(res.msg);
                            } else {
                                layer.msg(res.msg);
                            }
                        })
                    },
                    get() {
                        var load = layer.load(2);
                        $.post("/api.php?act=GetView&key=cloud&ViewType=home").then(res => {
                            layer.close(load);
                            if (res.data != null) {
                                console.log('获取到的数据:', res.data);
                                // 使用Vue.set确保响应式更新
                                this.$set(this, 'obj', {
                                    image: res.data.image || '',
                                    default_image: res.data.default_image || '',
                                    alert: res.data.alert || '',
                                    cloud: res.data.cloud || '2',
                                    publicKey: res.data.publicKey || '',
                                    personal_center: res.data.personal_center || '1',
                                    personal_home: res.data.personal_home || '1'
                                });

                                // 将对象格式的publicKey转换为域名密钥列表
                                this.convertObjectToDomainKeyList(res.data.publicKey);
                                console.log('设置后的obj:', this.obj);
                            } else {
                                console.log('没有获取到数据，使用默认值');
                                this.$set(this, 'obj', {
                                    image: '',
                                    default_image: '',
                                    alert: '',
                                    cloud: '2',
                                    publicKey: '',
                                    personal_center: '1',
                                    personal_home: '1'
                                });
                                // 初始化空的域名密钥列表
                                this.convertObjectToDomainKeyList(null);
                            }
                        })
                    },
                },
                mounted() {
                    this.get()
                }
            })
        </script>
    </body>

    <style>
        body {
            background-color: #eeeeee;
        }

        #app {
            padding: 0em;
        }
    </style>

    </html>