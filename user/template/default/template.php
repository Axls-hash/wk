<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
$index = 8;

$title = "模板配置 - ";

include 'header.php';
global $conf, $UserData;

if (!isset($conf['is_sub']) || $conf['is_sub'] != '1') {
    show_msg('error', '分站功能未开启！');
    die;
}

if (!login_data::isFz()) {
    show_msg('error', '权限不足！只有分站长才能使用模板配置功能。');
    die;
}
?>

<body>
    <div id="app">
        <div class="card-body tpl-page">
            <div class="tpl-filters">
                <div class="cs-track" :class="{ 'cs-fill': isNarrow }" ref="scopeTrack">
                    <div class="cs-slider" :style="scopeSlider"></div>
                    <button type="button" class="cs-item" :class="{ active: scope === 'home' }"
                        @click="setScope('home')">
                        <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                        前台
                    </button>
                    <button type="button" class="cs-item" :class="{ active: scope === 'user' }"
                        @click="setScope('user')">
                        <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        后台
                    </button>
                </div>
                <div class="cs-track" :class="{ 'cs-fill': isNarrow }" ref="deviceTrack">
                    <div class="cs-slider" :style="deviceSlider"></div>
                    <button type="button" class="cs-item" :class="{ active: device === 'mobile' }"
                        @click="setDevice('mobile')">
                        <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></svg>
                        手机端
                    </button>
                    <button type="button" class="cs-item" :class="{ active: device === 'pc' }"
                        @click="setDevice('pc')">
                        <svg class="up-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        电脑端
                    </button>
                </div>
            </div>

            <div class="tpl-grid" v-if="list.length">
                <article class="tpl-card" v-for="item in list" :key="item.key" :class="{ 'is-on': isOn(item) }">
                    <div class="tpl-cover">
                        <img v-if="item.image && !item._noimg" :src="item.image" :alt="item.name"
                            @error="item._noimg = true">
                        <div v-else class="tpl-cover-empty">无预览</div>
                    </div>
                    <div class="tpl-body">
                        <div class="tpl-name">{{ item.name }}</div>
                        <div class="tpl-sub">{{ item.author || '未知作者' }} · {{ item.version || '-' }}</div>
                        <div class="tpl-actions">
                            <i-button v-if="isOn(item)" size="small" disabled>已选用</i-button>
                            <i-button v-else type="primary" size="small" :loading="savingKey === item.key"
                                @click="pick(item)">选用</i-button>
                            <i-button size="small" @click="showDoc(item)">说明</i-button>
                        </div>
                    </div>
                </article>
            </div>
            <div class="tpl-empty" v-else-if="!loading">暂无可用模板</div>
        </div>

        <Modal v-model="docVisible" :title="docItem.name || '模板说明'" footer-hide>
            <p class="tpl-doc-row">作者：{{ docItem.author || '-' }}</p>
            <p class="tpl-doc-row">版本：{{ docItem.version || '-' }}</p>
            <p class="tpl-doc-row">标识：{{ docItem.key || '-' }}</p>
            <p class="tpl-doc-body">{{ docItem.docs || '暂无说明' }}</p>
            <img v-if="docItem.image" class="tpl-doc-img" :src="docItem.image" :alt="docItem.name">
        </Modal>
    </div>
</body>
<script>
    new Vue({
        el: '#app',
        data() {
            return {
                home: [],
                user: [],
                conf: {},
                scope: 'home',
                device: 'mobile',
                loading: false,
                savingKey: '',
                docVisible: false,
                docItem: {},
                isNarrow: false,
                scopeSlider: { width: '0px', transform: 'translateX(0px)' },
                deviceSlider: { width: '0px', transform: 'translateX(0px)' }
            }
        },
        computed: {
            list() {
                return this.scope === 'home' ? this.home : this.user;
            },
            confKey() {
                if (this.scope === 'home') {
                    return this.device === 'mobile' ? 'view' : 'pc_view';
                }
                return this.device === 'mobile' ? 'us_view' : 'us_pc_view';
            }
        },
        mounted() {
            this.checkNarrow();
            this.get();
            window.addEventListener('resize', this.onResize);
        },
        beforeDestroy() {
            window.removeEventListener('resize', this.onResize);
        },
        methods: {
            onResize() {
                this.checkNarrow();
                this.updateSliders();
            },
            checkNarrow() {
                this.isNarrow = window.innerWidth <= 768;
            },
            updateSliders() {
                this.$nextTick(() => {
                    this.syncSlider('scopeTrack', 'scopeSlider');
                    this.syncSlider('deviceTrack', 'deviceSlider');
                });
            },
            syncSlider(refName, styleKey) {
                const track = this.$refs[refName];
                if (!track) return;
                const active = track.querySelector('.cs-item.active');
                if (!active) return;
                this[styleKey] = {
                    width: active.offsetWidth + 'px',
                    transform: 'translateX(' + active.offsetLeft + 'px)'
                };
            },
            setScope(v) {
                this.scope = v;
                this.updateSliders();
            },
            setDevice(v) {
                this.device = v;
                this.updateSliders();
            },
            isOn(item) {
                return this.conf[this.confKey] == item.key;
            },
            pick(item) {
                this.savingKey = item.key;
                window.req('api.php?act=set_template', {
                    view: item.key,
                    type: this.confKey
                }, this).then(res => {
                    this.savingKey = '';
                    if (res.code == 1) {
                        this.$set(this.conf, this.confKey, item.key);
                        this.$Message.success(res.msg || '已选用');
                    } else {
                        this.$Message.info(res.msg);
                    }
                }).catch(() => {
                    this.savingKey = '';
                });
            },
            showDoc(item) {
                this.docItem = item || {};
                this.docVisible = true;
            },
            get() {
                this.loading = true;
                window.req('api.php?act=get_template', {}, this).then(res => {
                    this.loading = false;
                    if (res.code == 1) {
                        this.home = res.home || [];
                        this.user = res.user || [];
                        this.conf = res.conf || {};
                        this.updateSliders();
                    } else {
                        this.$Message.info(res.msg);
                    }
                }).catch(() => {
                    this.loading = false;
                });
            }
        }
    });
</script>
<style>
.tpl-page { min-height: 0; }
.tpl-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}
.tpl-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
}
.tpl-card {
    border: 1px solid var(--up-border);
    border-radius: 8px;
    background: var(--up-container);
    overflow: hidden;
}
.tpl-card.is-on {
    border-color: var(--up-border-strong);
}
.tpl-cover {
    height: 128px;
    background: var(--up-elevated);
}
.tpl-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.tpl-cover-empty,
.tpl-empty {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: var(--up-fg-muted);
    font-size: 13px;
}
.tpl-empty { height: 160px; }
.tpl-body { padding: 12px; }
.tpl-name {
    font-size: 14px;
    font-weight: 600;
    line-height: 22px;
    color: var(--up-fg);
}
.tpl-sub {
    margin-top: 2px;
    font-size: 12px;
    line-height: 20px;
    color: var(--up-fg-muted);
}
.tpl-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
}
.tpl-doc-row {
    margin: 0 0 8px;
    font-size: 13px;
    color: var(--up-fg-secondary);
}
.tpl-doc-body {
    margin: 12px 0;
    font-size: 14px;
    line-height: 1.6;
    color: var(--up-fg);
    white-space: pre-wrap;
}
.tpl-doc-img {
    display: block;
    width: 100%;
    max-height: 240px;
    object-fit: contain;
    background: var(--up-elevated);
    border-radius: 6px;
}
@media (max-width: 768px) {
    .tpl-filters .cs-track {
        width: 100%;
    }
    .tpl-filters .cs-track .cs-item {
        flex: 1;
        justify-content: center;
    }
}
</style>
</html>
