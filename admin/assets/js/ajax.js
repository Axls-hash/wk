async function copyToClipboard(text) {
    // 检查浏览器是否支持 Clipboard API
    if (navigator.clipboard && navigator.clipboard.writeText) {
        return navigator.clipboard.writeText(text).then(
            () => {
                this.window.iview.Notice.success({
                    title: "复制成功",
                    desc: false
                });
            },
            (err) => {
                this.window.iview.Notice.warning({
                    title: "复制失败",
                    desc: err
                });
            }
        );
    } else {
        // Fallback to the old method for unsupported browsers
        const textArea = document.createElement("textarea");
        textArea.value = text;
        // Avoid scrolling to bottom
        textArea.style.top = "0";
        textArea.style.left = "0";
        textArea.style.position = "fixed";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            const successful = document.execCommand('copy');
            const msg = successful ? '成功' : '失败';
            this.window.iview.Notice.success({
                title: "复制" + msg,
                desc: false
            });
            console.log('Fallback: 文本复制 ' + msg);
        } catch (err) {
            this.window.iview.Notice.warning({
                title: "复制失败",
                desc: err
            });
            console.error('Fallback: 无法复制文本: ', err);
        }
        document.body.removeChild(textArea);

    }

}
function request(url, options = {}, that) {
    return new Promise((resolve, reject) => {
        // 设置默认选项 - 使用JSON格式
        const settings = {
            url: url,
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json; charset=UTF-8',
            data: JSON.stringify(options),
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        // 发起 AJAX 请求
        $.ajax(settings)
            .done((response) => {
                console.log("响应内容：", response);
                if (response == null) {
                    that.$Notice.warning({
                        title: "请求错误",
                        desc: "响应内容为空"
                    });
                    return;
                }
                // 检查是否需要重定向（登录过期）
                if (response.code == -999) {
                    that.$Notice.warning({
                        title: "登录过期",
                        desc: response.msg || "请重新登录"
                    });
                    // 延迟跳转，让用户看到提示
                    setTimeout(() => {
                        window.location.href = response.redirect || '/admin/login.php';
                    }, 1500);
                    return;
                }
                
                // 请求成功时调用 resolve
                if (response.code == 500) {
                    var tempDiv = document.createElement('div');
                    tempDiv.textContent = response.msg;
                    var escapedMsg = tempDiv.innerHTML;

                    that.$Notice.warning({
                        title: "请求状态：" + response.code,
                        desc: escapedMsg
                    });
                }
                resolve(response);
            })
            .fail(function (jqXHR, textStatus, errorThrown) {
                if (jqXHR.status != 200) {
                    console.log("异常内容：", jqXHR)
                    that.$Notice.warning({
                        title: "请求状态：" + jqXHR.status,
                        desc: jqXHR.responseText
                    });
                }
                // 请求失败时调用 reject
                reject({ jqXHR: jqXHR, textStatus: textStatus, errorThrown: errorThrown });
            });
    });
}


window.cp = copyToClipboard;


// 将 request 函数暴露给全局
window.req = request;


window.price = function (num) {
    // 处理非数字类型输入
    if (isNaN(Number(num))) return '';

    // 转换为数字并保留两位小数
    const number = Math.round(Number(num) * 100) / 100;

    // 拆分整数和小数部分
    const [integer, decimal = '00'] = number.toFixed(2).split('.');

    // 添加千分位分隔符
    const formattedInteger = integer.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return `${formattedInteger}.${decimal}`;
}