/**
 * 应用初始化脚本
 * 从 PHP api.php 获取系统配置
 */

// 全局配置对象
window.AppConfig = {
    loaded: false,
    data: {},
    userData: null,
    version: Date.now() // 使用时间戳作为版本号
};

// 加载系统配置
async function loadSystemConfig() {
    try {
        const res = await fetch('/api.php?act=inform', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json; charset=UTF-8' },
            body: '{}'
        });
        const json = await res.json();
        
        if (json.code === 1) {
            window.AppConfig.data = json.data || {};
            window.AppConfig.userData = json.user || null;
            window.AppConfig.loaded = true;
            
            // 更新页面标题
            if (json.data.title) {
                document.getElementById('pageTitle').textContent = json.data.title;
            }
            
            return true;
        }
    } catch (error) {
        console.error('加载系统配置失败:', error);
    }
    return false;
}

// 加载IP统计（如果需要）
async function loadIpStats() {
    if (!window.AppConfig.data.is_visit || window.AppConfig.data.is_visit != 1) {
        return null;
    }
    
    try {
        const today = new Date().toISOString().split('T')[0];
        const res = await fetch(`/api.php?act=getIpStats&date=${today}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json; charset=UTF-8' },
            body: '{}'
        });
        const json = await res.json();
        
        if (json.code === 1) {
            return json.data;
        }
    } catch (error) {
        console.error('加载IP统计失败:', error);
    }
    return null;
}

// 页面初始化
window.addEventListener('DOMContentLoaded', async () => {
    console.log('正在加载系统配置...');
    
    // 加载系统配置
    const configLoaded = await loadSystemConfig();
    
    if (!configLoaded) {
        console.warn('系统配置加载失败，使用默认值');
    }
    
    // 加载IP统计
    const ipStats = await loadIpStats();
    if (ipStats) {
        window.AppConfig.ipStats = ipStats;
    }
    
    console.log('系统配置已加载:', window.AppConfig);
    
    // 触发配置加载完成事件
    window.dispatchEvent(new CustomEvent('app-config-loaded'));
});

// 辅助函数：获取配置值
window.getConfig = function(key, defaultValue = '') {
    return window.AppConfig.data[key] || defaultValue;
};

// 辅助函数：检查用户是否登录
window.isLoggedIn = function() {
    return window.AppConfig.userData !== null && window.AppConfig.userData.id > 0;
};

// 辅助函数：获取用户数据
window.getUserData = function() {
    return window.AppConfig.userData;
};

// 统一请求函数：强制使用JSON格式
window.req = function(url, data = {}, context = null) {
    return new Promise((resolve, reject) => {
        // 使用fetch发送JSON请求
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json; charset=UTF-8'
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            resolve(result);
        })
        .catch(error => {
            console.error('请求失败:', error);
            reject(error);
        });
    });
};
