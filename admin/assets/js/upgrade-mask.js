/**
 * 升级遮罩层工具
 * 支持通过CSS类名自动应用遮罩层
 */
(function () {
    'use strict';

    class UpgradeMask {
        /**
         * 为指定元素添加升级遮罩
         * @param {string|Element|Array} target - 目标元素选择器、DOM元素或元素数组
         * @param {Object} options - 配置选项
         */
        static add(target, options = {}) {
            // 如果是数组，则批量处理
            if (Array.isArray(target)) {
                const removeFunctions = [];
                target.forEach(item => {
                    const removeFunction = UpgradeMask.add(item, options);
                    if (removeFunction) {
                        removeFunctions.push(removeFunction);
                    }
                });
                // 返回批量移除函数
                return () => removeFunctions.forEach(fn => fn());
            }

            const element = typeof target === 'string' ? document.querySelector(target) : target;

            if (!element) {
                console.warn('UpgradeMask: 未找到目标元素');
                return;
            }

            // 如果已经有遮罩，先移除
            if (element.querySelector('.upgrade-mask')) {
                UpgradeMask.remove(element);
            }

            // 默认配置
            const config = {
                title: '🚀 解锁高级功能',
                description: '此功能为专业版独享，升级后可享受更强大的功能体验与优质服务支持',
                buttonText: '立即升级',
                icon: '💎',
                onClick: null,
                upgradeUrl: null,
                zIndex: 999,
                ...options
            };

            // 确保目标元素有相对定位
            if (getComputedStyle(element).position === 'static') {
                element.style.position = 'relative';
            }

            // 添加容器类
            element.classList.add('upgrade-mask-container');

            // 创建遮罩HTML
            const maskHtml = `
                <div class="upgrade-mask" style="z-index: ${config.zIndex};">
                    <div class="upgrade-mask-content">
                        <div class="upgrade-mask-icon">${config.icon}</div>
                        <div class="upgrade-mask-title">${config.title}</div>
                        <div class="upgrade-mask-description">${config.description}</div>
                        <button class="upgrade-mask-button" type="button">${config.buttonText}</button>
                    </div>
                </div>
            `;

            // 插入遮罩
            element.insertAdjacentHTML('beforeend', maskHtml);

            // 获取按钮元素并绑定事件
            const button = element.querySelector('.upgrade-mask-button');
            if (button) {
                button.addEventListener('click', (e) => {
                    e.stopPropagation();

                    if (config.onClick && typeof config.onClick === 'function') {
                        config.onClick(e);
                    } else if (config.upgradeUrl) {
                        window.open(config.upgradeUrl, '_blank');
                    } else {
                        // 默认行为：显示升级弹窗
                        UpgradeMask.showUpgradeDialog();
                    }
                });
            }

            // 返回移除函数
            return () => UpgradeMask.remove(element);
        }

        /**
         * 移除指定元素的升级遮罩
         * @param {string|Element} target - 目标元素选择器或DOM元素
         */
        static remove(target) {
            const element = typeof target === 'string' ? document.querySelector(target) : target;

            if (!element) {
                console.warn('UpgradeMask: 未找到目标元素');
                return;
            }

            const mask = element.querySelector('.upgrade-mask');
            if (mask) {
                mask.remove();
                element.classList.remove('upgrade-mask-container');
            }
        }

        /**
         * 切换升级遮罩显示/隐藏
         * @param {string|Element} target - 目标元素选择器或DOM元素
         * @param {Object} options - 配置选项
         */
        static toggle(target, options = {}) {
            const element = typeof target === 'string' ? document.querySelector(target) : target;

            if (!element) {
                console.warn('UpgradeMask: 未找到目标元素');
                return;
            }

            const existingMask = element.querySelector('.upgrade-mask');
            if (existingMask) {
                UpgradeMask.remove(element);
            } else {
                UpgradeMask.add(element, options);
            }
        }

        /**
         * 批量为多个元素添加升级遮罩
         * @param {string|NodeList} targets - 目标元素选择器或NodeList
         * @param {Object} options - 配置选项
         */
        static addMultiple(targets, options = {}) {
            const elements = typeof targets === 'string' ? document.querySelectorAll(targets) : targets;

            const removeFunctions = [];
            elements.forEach(element => {
                const removeFunction = UpgradeMask.add(element, options);
                if (removeFunction) {
                    removeFunctions.push(removeFunction);
                }
            });

            // 返回批量移除函数
            return () => removeFunctions.forEach(fn => fn());
        }

        /**
         * 检查元素是否已有升级遮罩
         * @param {string|Element} target - 目标元素选择器或DOM元素
         * @returns {boolean}
         */
        static hasUpgradeMask(target) {
            const element = typeof target === 'string' ? document.querySelector(target) : target;
            return element ? !!element.querySelector('.upgrade-mask') : false;
        }

        /**
         * 自动扫描并应用遮罩到指定类名的元素
         * @param {string} className - 要扫描的类名，默认为 'need-upgrade'
         * @param {Object} options - 配置选项
         */
        static autoApply(className = 'need-upgrade', options = {}) {
            const elements = document.querySelectorAll(`.${className}`);
            elements.forEach(element => {
                if (!UpgradeMask.hasUpgradeMask(element)) {
                    UpgradeMask.add(element, options);
                }
            });
        }

        /**
         * 显示升级弹窗
         */
        static showUpgradeDialog() {
            // 移除已存在的弹窗
            const existingDialog = document.getElementById('upgrade-dialog-overlay');
            if (existingDialog) {
                existingDialog.remove();
            }

            // 创建弹窗HTML
            const dialogHtml = `
                <div id="upgrade-dialog-overlay" style="
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0, 0, 0, 0.6);
                    backdrop-filter: blur(8px);
                    -webkit-backdrop-filter: blur(8px);
                    z-index: 10000;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    animation: fadeIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                    will-change: opacity, backdrop-filter;
                ">
                    <div id="upgrade-dialog" style="
                        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
                        border-radius: 20px;
                        padding: 40px;
                        max-width: 500px;
                        width: 90%;
                        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                        text-align: center;
                        position: relative;
                        animation: slideUp 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
                        will-change: transform, opacity, filter;
                        backface-visibility: hidden;
                        perspective: 1000px;
                    ">
                        <div style="font-size: 64px; margin-bottom: 20px;">💎</div>
                        <h2 style="
                            color: #1e293b;
                            margin-bottom: 10px;
                            font-size: 24px;
                            font-weight: 700;
                        ">升级到专业版</h2>
                        <p style="
                            color: #64748b;
                            margin-bottom: 30px;
                            line-height: 1.6;
                            font-size: 16px;
                        ">请输入升级卡密来解锁高级版！</p>
                        
                        <div style="margin-bottom: 30px; text-align: left;">
                            <label style="
                                display: block;
                                margin-bottom: 8px;
                                color: #374151;
                                font-weight: 600;
                                font-size: 14px;
                            ">🔑 升级卡密</label>
                            <input 
                                type="text" 
                                id="upgrade-key-input"
                                placeholder="请输入升级卡密"
                                maxlength="50"
                                style="
                                    width: 100%;
                                    padding: 12px 16px;
                                    border: 2px solid #e2e8f0;
                                    border-radius: 12px;
                                    font-size: 16px;
                                    transition: all 0.3s ease;
                                    box-sizing: border-box;
                                    background: #ffffff;
                                "
                            >
                            <div style="
                                margin-top: 8px;
                                font-size: 12px;
                                color: #9ca3af;
                            ">
                                <i>ℹ️</i> 请输出升级卡密！
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 12px; justify-content: center;">
                            <button 
                                id="upgrade-cancel-btn"
                                style="
                                    padding: 12px 24px;
                                    border: 2px solid #e2e8f0;
                                    background: #ffffff;
                                    color: #64748b;
                                    border-radius: 10px;
                                    font-size: 14px;
                                    font-weight: 600;
                                    cursor: pointer;
                                    transition: all 0.3s ease;
                                "
                            >取消</button>
                            <button 
                                id="upgrade-confirm-btn"
                                style="
                                    padding: 12px 24px;
                                    background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
                                    color: white;
                                    border: none;
                                    border-radius: 10px;
                                    font-size: 14px;
                                    font-weight: 600;
                                    cursor: pointer;
                                    transition: all 0.3s ease;
                                    min-width: 120px;
                                "
                            >
                                <span id="confirm-btn-text">🔑 确认升级</span>
                            </button>
                        </div>
                    </div>
                </div>
                
                <style>
                    @keyframes fadeIn {
                        0% { 
                            opacity: 0; 
                            backdrop-filter: blur(0px);
                            -webkit-backdrop-filter: blur(0px);
                        }
                        100% { 
                            opacity: 1; 
                            backdrop-filter: blur(8px);
                            -webkit-backdrop-filter: blur(8px);
                        }
                    }
                    
                    @keyframes slideUp {
                        from { 
                            opacity: 0; 
                            transform: translateY(50px) scale(0.9); 
                        }
                        to { 
                            opacity: 1; 
                            transform: translateY(0) scale(1); 
                        }
                    }
                    
                    @keyframes fadeOut {
                        0% { 
                            opacity: 1; 
                            backdrop-filter: blur(8px);
                            -webkit-backdrop-filter: blur(8px);
                        }
                        100% { 
                            opacity: 0; 
                            backdrop-filter: blur(0px);
                            -webkit-backdrop-filter: blur(0px);
                        }
                    }
                    
                    @keyframes slideDown {
                        0% { 
                            opacity: 1; 
                            transform: translateY(0) scale(1);
                            filter: blur(0px);
                        }
                        100% { 
                            opacity: 0; 
                            transform: translateY(15px) scale(0.96);
                            filter: blur(2px);
                        }
                    }
                    
                    #upgrade-key-input:focus {
                        outline: none;
                        border-color: #8b5cf6 !important;
                        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1) !important;
                    }
                    
                    #upgrade-cancel-btn:hover {
                        background: #f1f5f9 !important;
                        border-color: #cbd5e1 !important;
                    }
                    
                    #upgrade-confirm-btn:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 8px 25px rgba(139, 92, 246, 0.4);
                    }
                    
                    #upgrade-confirm-btn:disabled {
                        opacity: 0.6;
                        cursor: not-allowed;
                        transform: none !important;
                    }
                </style>
            `;

            // 插入弹窗到页面
            document.body.insertAdjacentHTML('beforeend', dialogHtml);

            // 绑定事件
            const overlay = document.getElementById('upgrade-dialog-overlay');
            const cancelBtn = document.getElementById('upgrade-cancel-btn');
            const confirmBtn = document.getElementById('upgrade-confirm-btn');
            const keyInput = document.getElementById('upgrade-key-input');

            // 关闭弹窗函数
            const closeDialog = () => {
                if (overlay && !overlay.classList.contains('closing')) {
                    overlay.classList.add('closing');
                    
                    // 禁用指针事件防止重复触发
                    overlay.style.pointerEvents = 'none';
                    
                    // 同时应用关闭动画
                    overlay.style.animation = 'fadeOut 0.3s cubic-bezier(0.4, 0, 0.2, 1) forwards';
                    const dialog = document.getElementById('upgrade-dialog');
                    if (dialog) {
                        dialog.style.animation = 'slideDown 0.3s cubic-bezier(0.4, 0, 0.2, 1) forwards';
                    }
                    
                    // 确保在动画完成后移除元素
                    overlay.addEventListener('animationend', () => {
                        if (overlay && overlay.parentNode) {
                            overlay.remove();
                        }
                    }, { once: true });
                    
                    // 备用移除机制（防止动画事件未触发）
                    setTimeout(() => {
                        if (overlay && overlay.parentNode) {
                            overlay.remove();
                        }
                    }, 350);
                }
            };

            // 点击遮罩关闭
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    closeDialog();
                }
            });

            // 取消按钮
            cancelBtn.addEventListener('click', closeDialog);

            // ESC键关闭
            const handleKeydown = (e) => {
                if (e.key === 'Escape') {
                    closeDialog();
                    document.removeEventListener('keydown', handleKeydown);
                }
            };
            document.addEventListener('keydown', handleKeydown);

            // 确认按钮
            confirmBtn.addEventListener('click', () => {
                const upgradeKey = keyInput.value.trim();

                if (!upgradeKey) {
                    UpgradeMask.showMessage('请输入升级卡密', 'error');
                    keyInput.focus();
                    return;
                }

                // 显示加载状态
                confirmBtn.disabled = true;
                document.getElementById('confirm-btn-text').innerHTML = '⏳ 升级中...';

                // 调用升级API
                UpgradeMask.submitUpgrade(upgradeKey).then(success => {
                    if (success) {
                        closeDialog();
                    } else {
                        // 恢复按钮状态
                        confirmBtn.disabled = false;
                        document.getElementById('confirm-btn-text').innerHTML = '🔑 确认升级';
                    }
                });
            });

            // 输入框回车提交
            keyInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    confirmBtn.click();
                }
            });

            // 自动聚焦输入框
            setTimeout(() => {
                keyInput.focus();
            }, 400);
        }

        /**
         * 提交升级请求
         * @param {string} upgradeKey - 升级卡密
         * @returns {Promise<boolean>} - 是否成功
         */
        static submitUpgrade(upgradeKey) {
            return new Promise((resolve) => {
                // 检查 window.req 是否存在
                if (typeof window.req !== 'function') {
                    console.error('window.req 接口不存在');
                    UpgradeMask.showMessage('系统接口异常，请稍后重试', 'error');
                    resolve(false);
                    return;
                }

                window.req('api.php?act=UpgradeLicense', { license_key: upgradeKey }).then(res => {
                    console.log(res);
                    if (res.code == 1) {
                        UpgradeMask.showMessage(res.msg || '升级成功！', 'success');
                        // 延迟刷新页面
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                        resolve(true);
                    } else {
                        UpgradeMask.showMessage(res.msg || '升级失败，请检查卡密是否正确', 'error');
                        resolve(false);
                    }
                })
            });
        }

        /**
         * 显示消息提示
         * @param {string} message - 消息内容
         * @param {string} type - 消息类型: success, error, warning, info
         */
        static showMessage(message, type = 'info') {
            // 移除已存在的消息
            const existingMsg = document.getElementById('upgrade-message');
            if (existingMsg) {
                existingMsg.remove();
            }

            const colors = {
                success: { bg: '#10b981', icon: '✅' },
                error: { bg: '#ef4444', icon: '❌' },
                warning: { bg: '#f59e0b', icon: '⚠️' },
                info: { bg: '#3b82f6', icon: 'ℹ️' }
            };

            const color = colors[type] || colors.info;

            const messageHtml = `
                <div id="upgrade-message" style="
                    position: fixed;
                    top: 20px;
                    left: 50%;
                    transform: translateX(-50%);
                    background: ${color.bg};
                    color: white;
                    padding: 12px 20px;
                    border-radius: 10px;
                    font-size: 14px;
                    font-weight: 600;
                    z-index: 10001;
                    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
                    animation: messageSlideIn 0.3s ease;
                ">
                    ${color.icon} ${message}
                </div>
                
                <style>
                    @keyframes messageSlideIn {
                        from { 
                            opacity: 0; 
                            transform: translateX(-50%) translateY(-20px); 
                        }
                        to { 
                            opacity: 1; 
                            transform: translateX(-50%) translateY(0); 
                        }
                    }
                    
                    @keyframes messageSlideOut {
                        from { 
                            opacity: 1; 
                            transform: translateX(-50%) translateY(0); 
                        }
                        to { 
                            opacity: 0; 
                            transform: translateX(-50%) translateY(-20px); 
                        }
                    }
                </style>
            `;

            document.body.insertAdjacentHTML('beforeend', messageHtml);

            // 3秒后自动消失
            setTimeout(() => {
                const msg = document.getElementById('upgrade-message');
                if (msg) {
                    msg.style.animation = 'messageSlideOut 0.3s ease';
                    setTimeout(() => {
                        msg.remove();
                    }, 300);
                }
            }, 3000);
        }

        /**
         * 初始化自动扫描功能
         * @param {Object} config - 配置选项
         */
        static init(config = {}) {
            const defaultConfig = {
                autoScan: true,
                className: 'need-upgrade',
                interval: 1000, // 每秒扫描一次
                options: {}
            };

            const finalConfig = { ...defaultConfig, ...config };

            if (finalConfig.autoScan) {
                // 首次扫描
                UpgradeMask.autoApply(finalConfig.className, finalConfig.options);

                // 定期扫描新添加的元素
                setInterval(() => {
                    UpgradeMask.autoApply(finalConfig.className, finalConfig.options);
                }, finalConfig.interval);

                // 监听DOM变化
                if (typeof MutationObserver !== 'undefined') {
                    const observer = new MutationObserver(() => {
                        UpgradeMask.autoApply(finalConfig.className, finalConfig.options);
                    });

                    observer.observe(document.body, {
                        childList: true,
                        subtree: true,
                        attributes: true,
                        attributeFilter: ['class', 'style']
                    });
                }
            }
        }
    }

    // 全局暴露
    window.UpgradeMask = UpgradeMask;

    // jQuery 插件形式（如果jQuery可用）
    if (typeof jQuery !== 'undefined') {
        jQuery.fn.upgradeMask = function (action = 'add', options = {}) {
            return this.each(function () {
                switch (action) {
                    case 'add':
                        UpgradeMask.add(this, options);
                        break;
                    case 'remove':
                        UpgradeMask.remove(this);
                        break;
                    case 'toggle':
                        UpgradeMask.toggle(this, options);
                        break;
                }
            });
        };
    }

    // 页面加载完成后自动初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            UpgradeMask.init();
        });
    } else {
        UpgradeMask.init();
    }

})();
