// 移动端分页组件优化 - 通用JavaScript函数

/**
 * 获取适合当前屏幕尺寸的分页布局
 * @returns {string} 分页布局字符串
 */
function getPaginationLayout() {
    const width = window.innerWidth || document.documentElement.clientWidth;
    if (width <= 480) {
        // 超小屏幕：只显示页码和跳转
        return "prev, pager, next";
    } else if (width <= 768) {
        // 小屏幕：显示页码、跳转和总数
        return "total, prev, pager, next";
    } else {
        // 大屏幕：显示完整功能
        return "total, sizes, prev, pager, next, jumper";
    }
}

/**
 * 获取适合当前屏幕尺寸的简化分页布局（用于drawer等特殊场景）
 * @returns {string} 简化分页布局字符串
 */
function getSimplePaginationLayout() {
    const width = window.innerWidth || document.documentElement.clientWidth;
    if (width <= 480) {
        return "prev, pager, next";
    } else if (width <= 768) {
        return "total, prev, pager, next";
    } else {
        return "total, prev, pager, next, jumper";
    }
}

/**
 * 为Vue组件添加分页优化功能的Mixin
 */
const MobilePaginationMixin = {
    data() {
        return {
            paginationLayout: getPaginationLayout(),
            paginationLayout2: getSimplePaginationLayout() // 用于第二个分页组件
        }
    },
    mounted() {
        this.updatePaginationLayout();
        window.addEventListener('resize', this.updatePaginationLayout);
    },
    beforeDestroy() {
        window.removeEventListener('resize', this.updatePaginationLayout);
    },
    methods: {
        getPaginationLayout: getPaginationLayout,
        getSimplePaginationLayout: getSimplePaginationLayout,
        updatePaginationLayout() {
            this.paginationLayout = this.getPaginationLayout();
            if (this.paginationLayout2 !== undefined) {
                this.paginationLayout2 = this.getSimplePaginationLayout();
            }
        }
    }
};

// 如果在浏览器环境中，将函数暴露到全局
if (typeof window !== 'undefined') {
    window.getPaginationLayout = getPaginationLayout;
    window.getSimplePaginationLayout = getSimplePaginationLayout;
    window.MobilePaginationMixin = MobilePaginationMixin;

    // 自动初始化分页布局
    document.addEventListener('DOMContentLoaded', function () {
        // 等待Vue实例初始化完成后再设置
        setTimeout(function () {
            // 查找所有使用分页组件的Vue实例并自动添加响应式功能
            if (window.Vue && window.Vue._installedPlugins) {
                // Vue已加载，可以进行初始化
                initializeGlobalPaginationSupport();
            }
        }, 1000);
    });
}

/**
 * 全局初始化分页支持
 */
function initializeGlobalPaginationSupport() {
    // 重写Vue原型方法，为所有Vue实例添加分页支持
    if (window.Vue && window.Vue.prototype) {
        // 添加全局方法
        window.Vue.prototype.$getPaginationLayout = getPaginationLayout;
        window.Vue.prototype.$getSimplePaginationLayout = getSimplePaginationLayout;
        window.Vue.prototype.$updatePaginationLayout = function () {
            if (this.paginationLayout !== undefined) {
                this.paginationLayout = this.$getPaginationLayout();
            }
            if (this.paginationLayout2 !== undefined) {
                this.paginationLayout2 = this.$getSimplePaginationLayout();
            }
        };

        // 监听窗口大小变化
        let resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                // 通知所有Vue实例更新分页布局
                if (window.vueInstances) {
                    window.vueInstances.forEach(function (instance) {
                        if (instance && instance.$updatePaginationLayout) {
                            instance.$updatePaginationLayout();
                        }
                    });
                }
            }, 100);
        });
    }
}
