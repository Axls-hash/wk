<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 15;
$title = "分类管理 - ";
include 'header.php';

global $conf, $UserData;

// 检查分站功能是否开启
if (!isset($conf['is_sub']) || $conf['is_sub'] != '1') {
    show_msg('error', '分站功能未开启！');
    die;
}

// 检查是否是分站长
$isFz = login_data::isFz();
if (!$isFz) {
    show_msg("提示", "只有分站长才能访问此页面！", 4, "index.php");
    die;
}
?>

<style>
.category-container { width: 100%; }
.cat-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}
.cat-meta { font-size: 13px; color: var(--up-fg-secondary); }
.cat-meta b { color: var(--up-fg); font-weight: 600; }
.category-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 0;
  border-bottom: 1px solid var(--up-border);
  cursor: pointer;
}
.category-item:last-child { border-bottom: none; }
.category-name { font-size: 14px; color: var(--up-fg); }
.category-meta { font-size: 12px; color: var(--up-fg-muted); margin-top: 2px; }
.category-item.hidden .category-name { color: var(--up-fg-muted); }
.empty-state { text-align: center; padding: 32px; color: var(--up-fg-muted); }
</style>


<body>
    <div id="app" v-cloak>
        <div class="category-container card-body">
            <div class="cat-toolbar">
                <div class="cat-meta">共 <b>{{ totalCount }}</b> 个分类，显示 <b>{{ visibleCount }}</b>，隐藏 <b>{{ hiddenCount }}</b></div>
                <i-button type="primary" size="small" @click="saveSettings" :disabled="!hasChanges">保存</i-button>
            </div>
            <div v-loading="loading">
                <div v-if="categories.length > 0">
                    <div v-for="category in categories"
                         :key="category.cid"
                         :class="['category-item', { 'hidden': !category.visible }]"
                         @click="toggleCategory(category)">
                        <div>
                            <div class="category-name">{{ category.name }}</div>
                            <div class="category-meta">编号 {{ category.cid }} · 排序 {{ category.sort }}</div>
                        </div>
                        <i-switch v-model="category.visible"
                                 @click.native.stop
                                 @on-change="onCategoryChange(category)">
                            <span slot="open">显示</span>
                            <span slot="close">隐藏</span>
                        </i-switch>
                    </div>
                </div>
                <div class="empty-state" v-else-if="!loading">暂无分类</div>
            </div>
        </div>
    </div>

    <script>
        new Vue({
            el: '#app',
            data() {
                return {
                    loading: true,
                    categories: [],
                    originalHiddenIds: [],
                    hasChanges: false
                }
            },
            computed: {
                totalCount() {
                    return this.categories.length;
                },
                visibleCount() {
                    return this.categories.filter(c => c.visible).length;
                },
                hiddenCount() {
                    return this.categories.filter(c => !c.visible).length;
                },
                hiddenCategoryIds() {
                    return this.categories
                        .filter(c => !c.visible)
                        .map(c => c.cid);
                }
            },
            mounted() {
                this.loadCategories();
            },
            methods: {
                // 加载分类列表
                async loadCategories() {
                    this.loading = true;
                    try {
                        const response = await $.ajax({
                            url: '/user/api.php?act=getCategoryList',
                            type: 'GET',
                            dataType: 'json'
                        });

                        if (response.code === 1) {
                            this.categories = response.data.categories;
                            this.originalHiddenIds = [...response.data.hidden_ids];
                            this.hasChanges = false;
                        } else {
                            this.$message.error(response.msg || '获取分类列表失败');
                        }
                    } catch (error) {
                        console.error('加载分类失败:', error);
                        this.$message.error('网络错误，请稍后重试');
                    } finally {
                        this.loading = false;
                    }
                },

                // 切换分类状态
                toggleCategory(category) {
                    category.visible = !category.visible;
                    this.checkChanges();
                },

                // 分类状态改变
                onCategoryChange(category) {
                    this.checkChanges();
                },

                // 检查是否有改动
                checkChanges() {
                    const currentHiddenIds = this.hiddenCategoryIds.sort();
                    const originalIds = [...this.originalHiddenIds].sort();
                    
                    this.hasChanges = JSON.stringify(currentHiddenIds) !== JSON.stringify(originalIds);
                },

                // 保存设置
                async saveSettings() {
                    if (!this.hasChanges) {
                        this.$message.info('没有需要保存的更改');
                        return;
                    }

                    this.loading = true;
                    try {
                        const response = await $.ajax({
                            url: '/user/api.php?act=saveCategorySettings',
                            type: 'POST',
                            data: {
                                hidden_class_ids: this.hiddenCategoryIds
                            },
                            dataType: 'json'
                        });

                        if (response.code === 1) {
                            this.$message.success('保存成功');
                            this.originalHiddenIds = [...this.hiddenCategoryIds];
                            this.hasChanges = false;
                        } else {
                            this.$message.error(response.msg || '保存失败');
                        }
                    } catch (error) {
                        console.error('保存失败:', error);
                        this.$message.error('网络错误，请稍后重试');
                    } finally {
                        this.loading = false;
                    }
                }
            }
        });
    </script>
</body>

</html>
