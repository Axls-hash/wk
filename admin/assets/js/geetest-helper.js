/**
 * 极验 v4 友好封装（bind 模式）
 * 点击业务按钮后再弹出滑动验证，减少填写表单时的打扰
 */
(function (global) {
    'use strict';

    var GT4_SRC = 'https://static.geetest.com/v4/gt4.js';
    var scriptLoading = null;
    var defaultConfigUrl = '/user/api.php?act=getCaptchaConfig';

    function loadScript(src) {
        if (typeof global.initGeetest4 === 'function') {
            return Promise.resolve();
        }
        if (scriptLoading) {
            return scriptLoading;
        }
        scriptLoading = new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = function () { resolve(); };
            s.onerror = function () {
                scriptLoading = null;
                reject(new Error('极验脚本加载失败，请检查网络后重试'));
            };
            document.head.appendChild(s);
        });
        return scriptLoading;
    }

    function fetchJson(url) {
        return fetch(url, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || res.code != 1) {
                    throw new Error((res && res.msg) || '获取验证配置失败');
                }
                return res.data || {};
            });
    }

    function createHelper(options) {
        options = options || {};
        var state = {
            ready: false,
            mode: 'image',
            captchaId: '',
            captchaObj: null,
            lastValidate: null,
            statusText: '待验证',
            statusOk: false,
            waitTicket: 0,
            listeners: []
        };

        function emit() {
            state.listeners.forEach(function (fn) {
                try { fn(getPublicState()); } catch (e) { /* ignore */ }
            });
        }

        function getPublicState() {
            return {
                mode: state.mode,
                enabled: state.mode === 'geetest',
                ready: state.ready,
                statusText: state.statusText,
                statusOk: state.statusOk,
                captchaId: state.captchaId
            };
        }

        function setStatus(text, ok) {
            state.statusText = text;
            state.statusOk = !!ok;
            emit();
        }

        function initCaptcha() {
            return loadScript(GT4_SRC).then(function () {
                return new Promise(function (resolve, reject) {
                    global.initGeetest4({
                        captchaId: state.captchaId,
                        product: 'bind',
                        language: 'zho',
                        timeout: 10000,
                        protocol: 'https://',
                        hideSuccess: false,
                        mask: {
                            outside: true,
                            bgColor: '#00000066'
                        }
                    }, function (captcha) {
                        state.captchaObj = captcha;
                        captcha
                            .onReady(function () {
                                state.ready = true;
                                setStatus('点击按钮后轻滑一下即可', false);
                                resolve(captcha);
                            })
                            .onSuccess(function () {
                                state.lastValidate = captcha.getValidate() || null;
                                setStatus('验证通过，正在提交…', true);
                            })
                            .onFail(function () {
                                state.lastValidate = null;
                                setStatus('没对准也没关系，再试一次吧', false);
                            })
                            .onError(function () {
                                state.lastValidate = null;
                                setStatus('验证加载异常，请刷新后重试', false);
                            })
                            .onClose(function () {
                                if (!state.lastValidate) {
                                    setStatus('关闭了验证窗口，需要时再点一次按钮', false);
                                }
                            });
                    });
                });
            });
        }

        function init() {
            var configPromise = options.config
                ? Promise.resolve(options.config)
                : fetchJson(options.configUrl || defaultConfigUrl);

            return configPromise.then(function (cfg) {
                if (cfg && (cfg.enable == 1 || cfg.mode === 'geetest') && cfg.captcha_id) {
                    state.mode = 'geetest';
                    state.captchaId = cfg.captcha_id;
                    setStatus('正在准备滑动验证…', false);
                    return initCaptcha().then(function () { return getPublicState(); });
                }
                state.mode = 'image';
                setStatus('请输入图中验证码', false);
                return getPublicState();
            });
        }

        function ensureValidate() {
            if (state.mode !== 'geetest') {
                return Promise.resolve(null);
            }
            if (!state.captchaObj || !state.ready) {
                return Promise.reject(new Error('滑动验证还没准备好，请稍候再试'));
            }
            if (state.lastValidate) {
                return Promise.resolve(state.lastValidate);
            }
            return new Promise(function (resolve, reject) {
                var ticket = ++state.waitTicket;
                var settled = false;
                function finish(ok, value, errMsg) {
                    if (settled || ticket !== state.waitTicket) return;
                    settled = true;
                    if (ok) {
                        resolve(value);
                    } else {
                        reject(new Error(errMsg || '验证未完成'));
                    }
                }
                state.captchaObj.onSuccess(function () {
                    if (ticket !== state.waitTicket) return;
                    var result = state.captchaObj.getValidate();
                    if (!result) {
                        setStatus('验证未完成，请再试一次', false);
                        finish(false, null, '验证未完成');
                        return;
                    }
                    state.lastValidate = result;
                    setStatus('验证通过', true);
                    finish(true, result);
                });
                state.captchaObj.onClose(function () {
                    if (ticket !== state.waitTicket) return;
                    if (state.lastValidate) return;
                    setStatus('已取消验证，需要时再点一次', false);
                    finish(false, null, '已取消验证');
                });
                state.captchaObj.onError(function () {
                    if (ticket !== state.waitTicket) return;
                    setStatus('验证出错，请重试', false);
                    finish(false, null, '验证出错');
                });
                setStatus('请完成滑动验证', false);
                state.captchaObj.showCaptcha();
            });
        }

        function reset() {
            state.lastValidate = null;
            if (state.captchaObj && typeof state.captchaObj.reset === 'function') {
                try { state.captchaObj.reset(); } catch (e) { /* ignore */ }
            }
            if (state.mode === 'geetest') {
                setStatus('点击按钮后轻滑一下即可', false);
            }
        }

        function mergePayload(payload) {
            payload = payload || {};
            if (state.mode === 'geetest' && state.lastValidate) {
                payload.lot_number = state.lastValidate.lot_number;
                payload.captcha_output = state.lastValidate.captcha_output;
                payload.pass_token = state.lastValidate.pass_token;
                payload.gen_time = state.lastValidate.gen_time;
            }
            return payload;
        }

        function onChange(fn) {
            if (typeof fn === 'function') {
                state.listeners.push(fn);
                fn(getPublicState());
            }
            return function () {
                state.listeners = state.listeners.filter(function (x) { return x !== fn; });
            };
        }

        return {
            init: init,
            ensureValidate: ensureValidate,
            reset: reset,
            mergePayload: mergePayload,
            onChange: onChange,
            getState: getPublicState
        };
    }

    /**
     * 渲染友好的验证提示条
     */
    function renderHint(el, helper) {
        if (!el) return;
        el.className = (el.className ? el.className + ' ' : '') + 'gt-friendly-hint';
        el.innerHTML =
            '<div class="gt-friendly-hint__icon" aria-hidden="true"></div>' +
            '<div class="gt-friendly-hint__body">' +
            '<div class="gt-friendly-hint__title">安全验证</div>' +
            '<div class="gt-friendly-hint__desc" data-gt-desc></div>' +
            '</div>' +
            '<div class="gt-friendly-hint__badge" data-gt-badge>待验证</div>';

        helper.onChange(function (st) {
            var desc = el.querySelector('[data-gt-desc]');
            var badge = el.querySelector('[data-gt-badge]');
            if (desc) desc.textContent = st.statusText || '';
            if (badge) {
                badge.textContent = st.statusOk ? '已通过' : (st.enabled ? '待验证' : '图形码');
                badge.className = 'gt-friendly-hint__badge' + (st.statusOk ? ' is-ok' : '');
            }
            el.style.display = st.enabled ? '' : 'none';
        });
    }

    global.GeeTestHelper = {
        create: createHelper,
        renderHint: renderHint,
        loadScript: loadScript
    };
})(window);
