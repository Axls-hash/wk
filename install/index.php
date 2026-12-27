<?php

require_once dirname(__DIR__) . '/app/bootstrap.php';
// 定义版本号（用于缓存控制）
$version = time();

$lock = APP_ROOT . '/install/install.lock';
if (file_exists($lock) && file_get_contents($lock) === '安装锁') {
    die("<script>alert('已经安装过喽！');window.location.href='/admin'</script>");
}

// 检查目录权限
function checkDirectoryPermissions()
{
    $dirs = [
        $_SERVER['DOCUMENT_ROOT'] . '/install', $_SERVER['DOCUMENT_ROOT'] . '/admin', $_SERVER['DOCUMENT_ROOT'] . '/uploads'
    ];

    $results = [];
    foreach ($dirs as $dir) {
        if (!file_exists($dir)) {
            @mkdir($dir, 0755, true);
        }

        $testFile = $dir . '/test_' . time() . '.txt';
        $writeable = @file_put_contents($testFile, 'test');
        if ($writeable) {
            @unlink($testFile);
            $results[$dir] = true;
        } else {
            $results[$dir] = false;
        }
    }

    return $results;
}

$permissions = checkDirectoryPermissions();
$permissionsFailed = in_array(false, $permissions);

?>
<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系统安装向导</title>
    <link href="https://cdn.bootcdn.net/ajax/libs/bootstrap-icons/1.13.1/font/bootstrap-icons.css" type="text/css"
        rel="stylesheet" />
    <link href="/admin/assets/css/sweetalert2.css" type="text/css" rel="stylesheet" />
    <script src="/admin/assets/js/jquery.min.js?vs=<?= $version ?>" type="application/javascript"></script>
    <script src="/admin/assets/js/sweetalert2.js" type="application/javascript"></script>
    <script>
        function loadFallbackResource(resourceType, url) {
            if (resourceType === 'css') {
                var link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = url;
                document.head.appendChild(link);
            } else if (resourceType === 'js') {
                var script = document.createElement('script');
                script.src = url;
                document.head.appendChild(script);
            }
        }
        window.onload = function () {
            if (typeof jQuery === 'undefined') {
                loadFallbackResource('js', '/admin/assets/js/jquery.min.js');
            }
        };
        window.addEventListener('DOMContentLoaded', function () {
            setTimeout(function () {
                try {
                    var testIcon = document.querySelector('.brand-icon');
                    if (!testIcon || window.getComputedStyle(testIcon).fontFamily.indexOf('bootstrap-icons') === -1) {
                        loadFallbackResource('css', '/admin/assets/css/bootstrap-icons.css');
                    }
                } catch (e) {
                    loadFallbackResource('css', '/admin/assets/css/bootstrap-icons.css');
                }
            }, 1000);
        });
    </script>
    <style>
        :root {
            --ant-primary: #1677ff;
            --ant-primary-hover: #4096ff;
            --ant-primary-active: #0958d9;
            --ant-primary-bg: #e6f4ff;
            --ant-success: #52c41a;
            --ant-success-bg: #f6ffed;
            --ant-success-border: #b7eb8f;
            --ant-error: #ff4d4f;
            --ant-error-bg: #fff2f0;
            --ant-error-border: #ffccc7;
            --ant-warning: #faad14;
            --ant-warning-bg: #fffbe6;
            --ant-warning-border: #ffe58f;
            --ant-info-bg: #e6f4ff;
            --ant-info-border: #91caff;
            --ant-text: rgba(0, 0, 0, 0.88);
            --ant-text-secondary: rgba(0, 0, 0, 0.45);
            --ant-text-tertiary: rgba(0, 0, 0, 0.25);
            --ant-border: #d9d9d9;
            --ant-border-secondary: #f0f0f0;
            --ant-fill: #f5f5f5;
            --ant-bg: #f5f5f5;
            --ant-bg-elevated: #ffffff;
            --ant-radius: 6px;
            --ant-radius-sm: 4px;
            --ant-font: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial,
                'Noto Sans', sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji';
            --ant-transition: all 0.2s cubic-bezier(0.645, 0.045, 0.355, 1);
        }

        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body {
            font-family: var(--ant-font);
            font-size: 14px;
            line-height: 1.5714285714285714;
            color: var(--ant-text);
            background: var(--ant-bg);
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 48px 16px 32px;
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        .install-container {
            width: 100%;
            max-width: 560px;
            background: var(--ant-bg-elevated);
            border: 1px solid var(--ant-border-secondary);
            border-radius: 8px;
            overflow: hidden;
        }

        /* Header */
        .install-header {
            padding: 32px 32px 0;
            text-align: center;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: var(--ant-radius);
            background: var(--ant-primary-bg);
            color: var(--ant-primary);
            margin-bottom: 16px;
        }

        .brand-icon {
            font-size: 24px;
            line-height: 1;
        }

        .install-header h1 {
            font-size: 20px;
            font-weight: 600;
            color: var(--ant-text);
            margin-bottom: 4px;
            letter-spacing: -0.01em;
        }

        .install-header .subtitle {
            color: var(--ant-text-secondary);
            font-size: 14px;
            margin-bottom: 28px;
        }

        /* Ant Steps */
        .steps {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            padding: 0 8px 28px;
            border-bottom: 1px solid var(--ant-border-secondary);
            margin: 0 32px;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 0 0 auto;
            position: relative;
            z-index: 1;
        }

        .step-number {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 1px solid var(--ant-border);
            background: var(--ant-bg-elevated);
            color: var(--ant-text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 500;
            transition: var(--ant-transition);
            margin-bottom: 8px;
        }

        .step.active .step-number {
            background: var(--ant-primary);
            border-color: var(--ant-primary);
            color: #fff;
        }

        .step.done .step-number {
            background: var(--ant-bg-elevated);
            border-color: var(--ant-primary);
            color: var(--ant-primary);
        }

        .step-title {
            font-size: 12px;
            color: var(--ant-text-secondary);
            white-space: nowrap;
            transition: var(--ant-transition);
        }

        .step.active .step-title {
            color: var(--ant-text);
            font-weight: 500;
        }

        .step.done .step-title {
            color: var(--ant-text);
        }

        .step-line {
            flex: 1;
            height: 1px;
            background: var(--ant-border);
            margin: 14px 8px 0;
            min-width: 12px;
            transition: var(--ant-transition);
        }

        .step-line.active {
            background: var(--ant-primary);
        }

        /* Content areas */
        .permission-check,
        .install-form {
            padding: 24px 32px;
        }

        .permission-check .install-form {
            padding: 16px 0 0;
        }

        /* Alert */
        .alert {
            padding: 12px 16px;
            border-radius: var(--ant-radius);
            margin-bottom: 16px;
            display: flex;
            align-items: flex-start;
            border: 1px solid;
            gap: 8px;
        }

        .alert > i {
            font-size: 16px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .alert.error {
            background: var(--ant-error-bg);
            border-color: var(--ant-error-border);
        }

        .alert.error > i {
            color: var(--ant-error);
        }

        .alert.success {
            background: var(--ant-success-bg);
            border-color: var(--ant-success-border);
        }

        .alert.success > i {
            color: var(--ant-success);
        }

        .alert.info {
            background: var(--ant-info-bg);
            border-color: var(--ant-info-border);
        }

        .alert.info > i {
            color: var(--ant-primary);
        }

        .alert.warning {
            background: var(--ant-warning-bg);
            border-color: var(--ant-warning-border);
        }

        .alert.warning > i {
            color: var(--ant-warning);
        }

        .alert-content {
            flex: 1;
            min-width: 0;
        }

        .alert-content h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
            line-height: 1.4;
            color: var(--ant-text);
        }

        .alert-content p {
            font-size: 13px;
            line-height: 1.5;
            margin: 0;
            color: var(--ant-text-secondary);
        }

        .permission-list {
            margin-top: 8px;
            list-style: none;
            padding: 0;
        }

        .permission-list li {
            font-size: 13px;
            color: var(--ant-error);
            padding: 2px 0 2px 14px;
            position: relative;
            line-height: 1.5;
        }

        .permission-list li::before {
            content: '';
            position: absolute;
            left: 0;
            top: 9px;
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: var(--ant-error);
        }

        /* Environment details */
        .environment-details {
            margin: 0 0 8px;
            border: 1px solid var(--ant-border-secondary);
            border-radius: var(--ant-radius);
            overflow: hidden;
            background: var(--ant-bg-elevated);
        }

        .environment-header {
            background: var(--ant-fill);
            color: var(--ant-text);
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--ant-border-secondary);
        }

        .environment-header .env-title {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .environment-header i {
            color: var(--ant-primary);
            font-size: 15px;
        }

        .environment-summary {
            font-size: 12px;
            font-weight: 400;
            color: var(--ant-text-secondary);
            background: var(--ant-bg-elevated);
            border: 1px solid var(--ant-border);
            padding: 1px 8px;
            border-radius: 10px;
        }

        .check-item {
            border-bottom: 1px solid var(--ant-border-secondary);
            padding: 12px 16px;
            background: var(--ant-bg-elevated);
            transition: background 0.15s ease;
        }

        .check-item:last-child {
            border-bottom: none;
        }

        .check-item:hover {
            background: #fafafa;
        }

        .check-header {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .check-icon {
            flex-shrink: 0;
            font-size: 14px;
            margin-top: 2px;
        }

        .check-content {
            flex: 1;
            min-width: 0;
        }

        .check-name {
            font-weight: 500;
            color: var(--ant-text);
            font-size: 13px;
            line-height: 1.4;
        }

        .check-status-container {
            flex-shrink: 0;
        }

        .check-status {
            font-size: 12px;
            padding: 0 7px;
            border-radius: 4px;
            font-weight: 400;
            white-space: nowrap;
            line-height: 20px;
            border: 1px solid transparent;
        }

        .status-pass {
            background: var(--ant-success-bg);
            color: var(--ant-success);
            border-color: var(--ant-success-border);
        }

        .status-fail {
            background: var(--ant-error-bg);
            color: var(--ant-error);
            border-color: var(--ant-error-border);
        }

        .check-pass {
            color: var(--ant-success);
        }

        .check-fail {
            color: var(--ant-error);
        }

        .check-details {
            font-size: 12px;
            color: var(--ant-text-secondary);
            line-height: 1.4;
            margin-top: 4px;
        }

        /* Form */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 400;
            margin-bottom: 8px;
            color: var(--ant-text);
        }

        .form-hint {
            color: var(--ant-text-secondary);
            font-size: 12px;
            margin-top: 6px;
            display: flex;
            align-items: flex-start;
            gap: 4px;
            line-height: 1.5;
        }

        .form-hint i {
            margin-top: 2px;
            flex-shrink: 0;
        }

        .form-control {
            width: 100%;
            height: 32px;
            padding: 4px 11px;
            font-size: 14px;
            font-family: inherit;
            color: var(--ant-text);
            border: 1px solid var(--ant-border);
            border-radius: var(--ant-radius);
            background: var(--ant-bg-elevated);
            transition: var(--ant-transition);
            outline: none;
            appearance: none;
            -webkit-appearance: none;
        }

        select.form-control {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2300000080' d='M2.5 4.5L6 8l3.5-3.5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 11px center;
            padding-right: 28px;
            cursor: pointer;
        }

        .form-control:hover:not(:disabled):not(:focus) {
            border-color: var(--ant-primary-hover);
        }

        .form-control:focus {
            border-color: var(--ant-primary);
            box-shadow: 0 0 0 2px rgba(5, 145, 255, 0.1);
        }

        .form-control::placeholder {
            color: var(--ant-text-tertiary);
        }

        .form-control.form-error {
            border-color: var(--ant-error);
        }

        .form-control.form-error:focus {
            box-shadow: 0 0 0 2px rgba(255, 38, 5, 0.06);
        }

        .error-message {
            color: var(--ant-error);
            font-size: 12px;
            margin-top: 4px;
            display: block;
            line-height: 1.5;
        }

        .password-field {
            position: relative;
        }

        .password-field .form-control {
            padding-right: 36px;
        }

        .password-toggle {
            position: absolute;
            right: 11px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--ant-text-secondary);
            font-size: 14px;
            transition: color 0.2s;
            line-height: 1;
        }

        .password-toggle:hover {
            color: var(--ant-text);
        }

        /* Section title */
        .section-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--ant-text);
            margin-bottom: 8px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--ant-border-secondary);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .section-title i {
            color: var(--ant-primary);
            font-size: 15px;
        }

        .section-desc {
            color: var(--ant-text-secondary);
            margin-bottom: 16px;
            font-size: 13px;
            line-height: 1.5;
        }

        /* Buttons — Ant Design */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 32px;
            padding: 0 15px;
            font-size: 14px;
            font-family: inherit;
            font-weight: 400;
            text-align: center;
            border-radius: var(--ant-radius);
            border: 1px solid transparent;
            cursor: pointer;
            transition: var(--ant-transition);
            width: 100%;
            margin-bottom: 8px;
            text-decoration: none;
            line-height: 1;
            user-select: none;
        }

        .btn:last-child {
            margin-bottom: 0;
        }

        .btn-primary {
            background: var(--ant-primary);
            border-color: var(--ant-primary);
            color: #fff;
        }

        .btn-primary:hover:not(:disabled) {
            background: var(--ant-primary-hover);
            border-color: var(--ant-primary-hover);
        }

        .btn-primary:active:not(:disabled) {
            background: var(--ant-primary-active);
            border-color: var(--ant-primary-active);
        }

        .btn-primary:disabled {
            background: rgba(0, 0, 0, 0.04);
            border-color: var(--ant-border);
            color: var(--ant-text-tertiary);
            cursor: not-allowed;
        }

        .btn-secondary {
            background: var(--ant-bg-elevated);
            border-color: var(--ant-border);
            color: var(--ant-text);
        }

        .btn-secondary:hover:not(:disabled) {
            color: var(--ant-primary-hover);
            border-color: var(--ant-primary-hover);
        }

        .btn-secondary:active:not(:disabled) {
            color: var(--ant-primary-active);
            border-color: var(--ant-primary-active);
        }

        .btn-secondary:disabled {
            background: rgba(0, 0, 0, 0.04);
            border-color: var(--ant-border);
            color: var(--ant-text-tertiary);
            cursor: not-allowed;
        }

        .btn-group {
            display: flex;
            gap: 8px;
            margin-top: 8px;
        }

        .btn-group .btn {
            margin-bottom: 0;
            flex: 1;
        }

        .btn-sm {
            height: 24px;
            padding: 0 7px;
            font-size: 12px;
            width: auto;
            margin: 0;
            min-width: 52px;
        }

        .btn .loading-spinner {
            border-color: rgba(255, 255, 255, 0.3);
            border-top-color: #fff;
        }

        .btn-secondary .loading-spinner {
            border-color: rgba(0, 0, 0, 0.1);
            border-top-color: var(--ant-primary);
        }

        /* Node cards */
        .node-list {
            margin-bottom: 16px;
        }

        .node-card {
            border: 1px solid var(--ant-border);
            border-radius: var(--ant-radius);
            padding: 12px 14px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: var(--ant-transition);
            background: var(--ant-bg-elevated);
        }

        .node-card:last-child {
            margin-bottom: 0;
        }

        .node-card:hover {
            border-color: var(--ant-primary-hover);
        }

        .node-card.selected {
            border-color: var(--ant-primary);
            background: var(--ant-primary-bg);
        }

        .node-card-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .node-card-body {
            flex: 1;
            min-width: 0;
        }

        .node-card-name {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 4px;
            flex-wrap: wrap;
        }

        .node-card-name i {
            color: var(--ant-primary);
            font-size: 14px;
        }

        .node-card-name strong {
            font-size: 14px;
            font-weight: 500;
            color: var(--ant-text);
        }

        .selected-badge {
            background: var(--ant-primary);
            color: #fff;
            font-size: 11px;
            padding: 0 6px;
            border-radius: 4px;
            line-height: 18px;
            font-weight: 400;
        }

        .node-meta {
            font-size: 12px;
            color: var(--ant-text-secondary);
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .node-ping {
            font-size: 12px;
            color: var(--ant-text-secondary);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .node-loading {
            text-align: center;
            padding: 24px 0;
        }

        .node-loading .loading-spinner {
            margin: 0 auto 8px;
            width: 20px;
            height: 20px;
            border-color: rgba(0, 0, 0, 0.1);
            border-top-color: var(--ant-primary);
        }

        .node-loading p {
            color: var(--ant-text-secondary);
            font-size: 13px;
        }

        /* Confirm summary */
        .confirm-list p {
            margin-bottom: 6px;
            font-size: 13px;
            color: var(--ant-text-secondary);
        }

        .confirm-list p:last-child {
            margin-bottom: 0;
        }

        .confirm-list strong {
            color: var(--ant-text);
            font-weight: 500;
            margin-right: 4px;
        }

        /* Code block */
        .code-block {
            background: #fafafa;
            padding: 10px 12px;
            border-radius: var(--ant-radius-sm);
            font-size: 12px;
            white-space: pre-wrap;
            word-break: break-all;
            border: 1px solid var(--ant-border-secondary);
            color: var(--ant-text);
            margin: 8px 0;
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace;
            line-height: 1.5;
        }

        /* Install progress / success */
        .status-panel {
            text-align: center;
            padding: 16px 0 8px;
        }

        .status-panel .status-icon {
            font-size: 56px;
            line-height: 1;
            margin-bottom: 20px;
            display: block;
        }

        .status-panel .status-icon.spinning {
            color: var(--ant-primary);
            animation: spin 1.2s linear infinite;
        }

        .status-panel .status-icon.success {
            color: var(--ant-success);
        }

        .status-panel h2 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--ant-text);
        }

        .status-panel .status-desc {
            color: var(--ant-text-secondary);
            margin-bottom: 24px;
            font-size: 14px;
        }

        /* Footer */
        .install-footer {
            padding: 12px 32px 20px;
            text-align: center;
            border-top: 1px solid var(--ant-border-secondary);
        }

        .install-footer p {
            font-size: 12px;
            color: var(--ant-text-tertiary);
        }

        /* Spinner */
        .loading-spinner {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 0.8s linear infinite;
            flex-shrink: 0;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Progress (legacy keep) */
        .progress-container {
            margin: 24px 0;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--ant-fill);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .progress-fill {
            height: 100%;
            background: var(--ant-primary);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .progress-text {
            font-size: 13px;
            font-weight: 500;
            color: var(--ant-primary);
            text-align: center;
        }

        .progress-logs {
            margin-top: 16px;
            border: 1px solid var(--ant-border-secondary);
            border-radius: var(--ant-radius);
            overflow: hidden;
            background: #fafafa;
        }

        .logs-header {
            background: var(--ant-fill);
            color: var(--ant-text);
            padding: 8px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 500;
            font-size: 13px;
            border-bottom: 1px solid var(--ant-border-secondary);
        }

        .btn-close {
            background: none;
            border: none;
            color: var(--ant-text-secondary);
            font-size: 16px;
            cursor: pointer;
            padding: 0;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--ant-radius-sm);
            transition: var(--ant-transition);
        }

        .btn-close:hover {
            background: rgba(0, 0, 0, 0.06);
            color: var(--ant-text);
        }

        .logs-content {
            max-height: 200px;
            overflow-y: auto;
            padding: 10px 12px;
        }

        .log-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 6px;
            font-size: 12px;
            line-height: 1.4;
        }

        .log-time {
            color: var(--ant-text-secondary);
            margin-right: 8px;
            white-space: nowrap;
            font-family: monospace;
        }

        .log-message {
            color: var(--ant-text);
        }

        .stuck-notice {
            margin-top: 16px;
            padding: 12px 16px;
            background: var(--ant-warning-bg);
            border: 1px solid var(--ant-warning-border);
            border-radius: var(--ant-radius);
        }

        .stuck-notice .btn-group {
            margin-top: 10px;
        }

        /* Responsive */
        @media (max-width: 576px) {
            body {
                padding: 0;
                align-items: stretch;
            }

            .install-container {
                max-width: 100%;
                border-radius: 0;
                border: none;
                min-height: 100vh;
            }

            .install-header {
                padding: 28px 20px 0;
            }

            .steps {
                margin: 0 20px;
                padding: 0 0 24px;
            }

            .step-title {
                font-size: 11px;
            }

            .step-line {
                margin: 14px 4px 0;
            }

            .permission-check,
            .install-form {
                padding: 20px;
            }

            .install-footer {
                padding: 12px 20px 24px;
            }

            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div id="app" class="install-container">
        <div class="install-header">
            <div class="brand" aria-hidden="true">
                <i class="bi bi-mortarboard brand-icon"></i>
            </div>
            <h1>系统安装向导</h1>
            <p class="subtitle">完成以下步骤即可开始使用</p>
            <div class="steps" role="navigation" aria-label="安装步骤">
                <div class="step" :class="{active: currentStep === 1, done: currentStep > 1}">
                    <div class="step-number">
                        <i v-if="currentStep > 1" class="bi bi-check-lg"></i>
                        <template v-else>1</template>
                    </div>
                    <div class="step-title">环境检测</div>
                </div>
                <div class="step-line" :class="{active: currentStep >= 2}"></div>
                <div class="step" :class="{active: currentStep === 2, done: currentStep > 2}">
                    <div class="step-number">
                        <i v-if="currentStep > 2" class="bi bi-check-lg"></i>
                        <template v-else>2</template>
                    </div>
                    <div class="step-title">数据库</div>
                </div>
                <div class="step-line" :class="{active: currentStep >= 3}"></div>
                <div class="step" :class="{active: currentStep === 3, done: currentStep > 3}">
                    <div class="step-number">
                        <i v-if="currentStep > 3" class="bi bi-check-lg"></i>
                        <template v-else>3</template>
                    </div>
                    <div class="step-title">授权配置</div>
                </div>
                <div class="step-line" :class="{active: currentStep >= 4}"></div>
                <div class="step" :class="{active: currentStep >= 4, done: currentStep > 4 && installSuccess}">
                    <div class="step-number">
                        <i v-if="currentStep > 4 && installSuccess" class="bi bi-check-lg"></i>
                        <template v-else>4</template>
                    </div>
                    <div class="step-title">完成安装</div>
                </div>
            </div>
        </div>

        <!-- 环境检测 -->
        <div v-if="currentStep === 1" class="permission-check">
            <div v-if="environmentIssues.length > 0" class="alert error" role="alert">
                <i class="bi bi-exclamation-circle-fill"></i>
                <div class="alert-content">
                    <h4>环境检测发现问题</h4>
                    <p>以下环境要求未满足，请先解决后再继续安装：</p>
                    <ul class="permission-list">
                        <li v-for="issue in environmentIssues" :key="issue">{{ issue }}</li>
                    </ul>
                </div>
            </div>

            <div v-else-if="environmentChecked" class="alert success" role="status">
                <i class="bi bi-check-circle-fill"></i>
                <div class="alert-content">
                    <h4>环境检测通过</h4>
                    <p>所有系统环境要求均已满足，可以继续安装。</p>
                </div>
            </div>

            <div v-if="environmentData && environmentData.checks" class="environment-details">
                <div class="environment-header">
                    <div class="env-title">
                        <i class="bi bi-list-check"></i>
                        <span>详细检测结果</span>
                    </div>
                    <div class="environment-summary">
                        {{ environmentData.summary.passed }}/{{ environmentData.summary.total }} 通过
                    </div>
                </div>

                <div class="check-item" v-for="(check, key) in environmentData.checks" :key="key">
                    <div class="check-header">
                        <i class="bi check-icon"
                            :class="check.status ? 'bi-check-circle-fill check-pass' : 'bi-x-circle-fill check-fail'"></i>
                        <div class="check-content">
                            <div class="check-name">{{ check.name }}</div>
                            <div class="check-details" v-if="!check.status">
                                <span>要求: {{ check.required }}</span>
                            </div>
                        </div>
                        <div class="check-status-container">
                            <span class="check-status" :class="check.status ? 'status-pass' : 'status-fail'">
                                {{ check.current }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="install-form">
                <button @click="recheckEnvironment" class="btn btn-secondary" :disabled="checkingEnvironment">
                    <span v-if="checkingEnvironment" class="loading-spinner"></span>
                    {{ checkingEnvironment ? '检测中...' : '重新检测' }}
                </button>
                <button @click="nextStep" class="btn btn-primary" :disabled="environmentIssues.length > 0">
                    继续安装
                </button>
            </div>
        </div>

        <!-- 数据库配置 -->
        <div v-if="currentStep === 2" class="install-form">
            <div class="form-group">
                <label for="install_mode">安装模式</label>
                <select class="form-control" id="install_mode" v-model="db.install_mode">
                    <option value="fresh">重装数据库（清空所有表重新安装）</option>
                    <option value="detect">检测表结构（保持现有数据）</option>
                </select>
                <div class="form-hint">
                    <i class="bi bi-info-circle"></i>
                    <span>重装模式会删除所有现有表和数据，检测模式会保留现有数据</span>
                </div>
            </div>

            <div class="form-group">
                <label for="db_type">数据库类型</label>
                <select class="form-control" id="db_type" v-model="db.db_type" @change="resetConnectionStatus">
                    <option value="1">MySQL</option>
                </select>
            </div>

            <div v-if="db.db_type === '1'">
                <div class="form-group">
                    <label for="host">数据库地址</label>
                    <input type="text" class="form-control" :class="{'form-error': errors.host}" id="host"
                        v-model="db.host" placeholder="localhost" @input="clearError('host')">
                    <span v-if="errors.host" class="error-message" role="alert">{{ errors.host }}</span>
                </div>
                <div class="form-group">
                    <label for="dbname">数据库名</label>
                    <input type="text" class="form-control" :class="{'form-error': errors.dbname}" id="dbname"
                        v-model="db.dbname" placeholder="请输入数据库名" @input="clearError('dbname')">
                    <span v-if="errors.dbname" class="error-message" role="alert">{{ errors.dbname }}</span>
                </div>
                <div class="form-group">
                    <label for="user">数据库用户名</label>
                    <input type="text" class="form-control" :class="{'form-error': errors.user}" id="user"
                        v-model="db.user" placeholder="请输入用户名" @input="clearError('user')">
                    <span v-if="errors.user" class="error-message" role="alert">{{ errors.user }}</span>
                </div>
                <div class="form-group">
                    <label for="pwd">数据库密码</label>
                    <div class="password-field">
                        <input :type="showPassword ? 'text' : 'password'" class="form-control" id="pwd" v-model="db.pwd"
                            placeholder="请输入密码">
                        <i @click="togglePassword" class="password-toggle bi"
                            :class="showPassword ? 'bi-eye-slash' : 'bi-eye'"
                            :aria-label="showPassword ? '隐藏密码' : '显示密码'" role="button" tabindex="0"></i>
                    </div>
                </div>
                <div class="form-group">
                    <label for="port">数据库端口</label>
                    <input type="number" class="form-control" :class="{'form-error': errors.port}" id="port"
                        v-model="db.port" placeholder="3306" @input="clearError('port')">
                    <span v-if="errors.port" class="error-message" role="alert">{{ errors.port }}</span>
                </div>

                <div v-if="connectionStatus" class="alert" :class="connectionStatus.type" role="status">
                    <i class="bi" :class="connectionStatus.icon"></i>
                    <div class="alert-content">
                        <h4>{{ connectionStatus.title }}</h4>
                        <p>{{ connectionStatus.message }}</p>
                    </div>
                </div>

                <div class="form-group">
                    <button @click="testConnection" class="btn btn-secondary" :disabled="testingConnection">
                        <span v-if="testingConnection" class="loading-spinner"></span>
                        {{ testingConnection ? '测试中...' : '测试数据库连接' }}
                    </button>
                </div>
            </div>

            <div v-if="db.db_type === '2'" class="form-group">
                <div class="alert info">
                    <i class="bi bi-info-circle-fill"></i>
                    <div class="alert-content">
                        <h4>SQLite 数据库</h4>
                        <p style="margin-bottom: 8px;">系统将自动在网站根目录下创建 SQLite 数据库文件（例如：<code>database1.sqlite</code>）。</p>
                        <p style="margin-bottom: 4px;"><strong>重要：</strong>请配置 Web 服务器禁止直接访问 <code>.sqlite</code> 文件。</p>
                        <p style="margin-bottom: 4px;"><strong>Nginx 配置：</strong></p>
                        <pre class="code-block"><code>location ~* \.sqlite$ {
    deny all;
}</code></pre>
                    </div>
                </div>
            </div>

            <div class="btn-group">
                <button @click="prevStep" class="btn btn-secondary">上一步</button>
                <button @click="nextStep" class="btn btn-primary" :disabled="!canProceedToStep3">下一步</button>
            </div>
        </div>

        <!-- 节点授权 -->
        <div v-if="currentStep === 3" class="install-form">
            <div class="form-group">
                <h4 class="section-title">
                    <i class="bi bi-cloud"></i> 选择云节点
                </h4>
                <p class="section-desc">选择一个云节点作为系统的默认服务节点。</p>

                <div v-if="nodeList.length > 0" class="node-list">
                    <div v-for="node in nodeList" :key="node.id" class="node-card"
                        :class="{ 'selected': selectedNodeId === node.id }" @click="selectNode(node.id)"
                        role="button" :aria-pressed="selectedNodeId === node.id" tabindex="0">
                        <div class="node-card-row">
                            <div class="node-card-body">
                                <div class="node-card-name">
                                    <i class="bi bi-server"></i>
                                    <strong>{{ node.name }}</strong>
                                    <span v-if="selectedNodeId === node.id" class="selected-badge">已选择</span>
                                </div>
                                <div class="node-meta">
                                    <i class="bi bi-geo-alt"></i>
                                    {{ node.region || '默认' }}
                                </div>
                                <div v-if="node.ping !== undefined" class="node-ping">
                                    <i class="bi" :class="node.status ? 'bi-check-circle-fill check-pass' : 'bi-x-circle-fill check-fail'"></i>
                                    <span v-if="node.ping > 0">延迟: {{ node.ping }}ms</span>
                                    <span v-else style="color: var(--ant-error);">连接失败</span>
                                </div>
                            </div>
                            <button @click.stop="testNodeConnection(node.id)" class="btn btn-secondary btn-sm"
                                :disabled="node.testing">
                                <span v-if="node.testing" class="loading-spinner"
                                    style="width: 10px; height: 10px;"></span>
                                {{ node.testing ? '测试中' : '测试' }}
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="loadingNodes" class="node-loading">
                    <div class="loading-spinner"></div>
                    <p>正在加载节点列表...</p>
                </div>

                <div v-if="nodeTestResult" class="alert" :class="nodeTestResult.type" role="status">
                    <i class="bi" :class="nodeTestResult.icon"></i>
                    <div class="alert-content">
                        <h4>{{ nodeTestResult.title }}</h4>
                        <p>{{ nodeTestResult.message }}</p>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 8px;">
                <h4 class="section-title">
                    <i class="bi bi-key"></i> 授权密钥配置
                </h4>
                <label for="auth_key">授权密钥</label>
                <input type="text" class="form-control" :class="{'form-error': errors.auth_key}" id="auth_key"
                    v-model="db.auth_key" placeholder="请输入授权密钥" @input="clearError('auth_key')">
                <span v-if="errors.auth_key" class="error-message" role="alert">{{ errors.auth_key }}</span>
                <div class="form-hint">
                    <i class="bi bi-info-circle"></i>
                    <span>请输入授权密钥，该密钥将保存到配置文件中</span>
                </div>
            </div>

            <div v-if="authStatus" class="alert" :class="authStatus.type" role="status">
                <i class="bi" :class="authStatus.icon"></i>
                <div class="alert-content">
                    <h4>{{ authStatus.title }}</h4>
                    <p>{{ authStatus.message }}</p>
                </div>
            </div>

            <div class="form-group">
                <button @click="verifyAuth" class="btn btn-secondary"
                    :disabled="verifyingAuth || !db.auth_key || !selectedNodeId">
                    <span v-if="verifyingAuth" class="loading-spinner"></span>
                    {{ verifyingAuth ? '检查中...' : '检查授权密钥' }}
                </button>
            </div>

            <div class="btn-group">
                <button @click="prevStep" class="btn btn-secondary">上一步</button>
                <button @click="nextStep" class="btn btn-primary" :disabled="!canProceedToStep4">下一步</button>
            </div>
        </div>

        <!-- 管理密钥并安装 -->
        <div v-if="currentStep === 4" class="install-form">
            <div class="form-group">
                <h4 class="section-title">
                    <i class="bi bi-shield-lock"></i> 设置管理密钥
                </h4>
                <label for="token">管理密钥</label>
                <input type="text" class="form-control" :class="{'form-error': errors.token}" id="token"
                    v-model="db.token" placeholder="请设置管理密钥" @input="clearError('token')">
                <span v-if="errors.token" class="error-message" role="alert">{{ errors.token }}</span>
                <div class="form-hint">
                    <i class="bi bi-info-circle"></i>
                    <span>管理密钥用于访问系统管理后台，请妥善保管</span>
                </div>
            </div>

            <div class="alert info" style="margin-top: 8px;">
                <i class="bi bi-info-circle-fill"></i>
                <div class="alert-content confirm-list">
                    <h4>安装配置确认</h4>
                    <p><strong>数据库类型</strong>{{ db.db_type === '1' ? 'MySQL' : 'SQLite' }}</p>
                    <p v-if="db.db_type === '1'"><strong>数据库地址</strong>{{ db.host }}:{{ db.port }}</p>
                    <p v-if="db.db_type === '1'"><strong>数据库名</strong>{{ db.dbname }}</p>
                    <p><strong>安装模式</strong>{{ db.install_mode === 'fresh' ? '重装数据库' : '检测表结构' }}</p>
                    <p><strong>选择节点</strong>{{ getSelectedNodeName() }}</p>
                </div>
            </div>

            <div class="btn-group">
                <button @click="prevStep" class="btn btn-secondary">上一步</button>
                <button @click="submitInstall" class="btn btn-primary" :disabled="!canInstall">
                    <span v-if="loading" class="loading-spinner"></span>
                    开始安装
                </button>
            </div>
        </div>

        <!-- 安装进度 -->
        <div v-if="currentStep === 5 && !installSuccess" class="install-form">
            <div class="status-panel">
                <i class="bi bi-arrow-repeat status-icon spinning" aria-hidden="true"></i>
                <h2>正在安装中...</h2>
                <p class="status-desc">请稍候，请不要关闭页面</p>
            </div>
            <div v-if="installError" class="alert error" role="alert">
                <i class="bi bi-exclamation-circle-fill"></i>
                <div class="alert-content">
                    <h4>安装失败</h4>
                    <p>{{ installError }}</p>
                </div>
            </div>
        </div>

        <div v-if="currentStep === 5 && installSuccess" class="install-form">
            <div class="status-panel">
                <i class="bi bi-check-circle-fill status-icon success" aria-hidden="true"></i>
                <h2>安装成功</h2>
                <p class="status-desc">系统已安装完成，即将跳转到管理后台</p>
                <a href="/admin" class="btn btn-primary">进入管理后台</a>
            </div>
        </div>

        <div class="install-footer">
            <p>© 2025 精简在线学习系统</p>
        </div>
    </div>

    <script src="/admin/assets/js/vue.min.js?vs=<?= $version ?>"></script>
    <script>
        new Vue({
            el: '#app',
            data() {
                return {
                    environmentData: null,
                    environmentChecked: null,
                    checkingEnvironment: false,
                    currentStep: 1,
                    db: {
                        install_mode: 'fresh',
                        db_type: '1',
                        host: 'localhost',
                        dbname: '',
                        user: '',
                        pwd: '',
                        port: '3306',
                        token: "123456",
                        auth_key: ''
                    },
                    loading: false,
                    testingConnection: false,
                    permissionIssues: [],
                    showPassword: false,
                    errors: {},
                    connectionStatus: null,
                    installSuccess: false,
                    environmentIssues: [],
                    installError: null,
                    verifyingAuth: false,
                    authStatus: null,
                    nodeList: [],
                    selectedNodeId: null,
                    loadingNodes: false,
                    nodeTestResult: null
                }
            },
            computed: {
                canProceedToStep3() {
                    if (this.db.db_type === '1') {
                        return this.connectionStatus && this.connectionStatus.type === 'success';
                    } else {
                        return true;
                    }
                },
                canProceedToStep4() {
                    return this.selectedNodeId && this.authStatus && this.authStatus.type === 'success';
                },
                canInstall() {
                    return !!this.db.token;
                }
            },
            mounted() {
                this.checkEnvironment();
                this.loadNodeList();
            },
            methods: {
                checkEnvironment() {
                    this.checkingEnvironment = true;
                    this.environmentIssues = [];
                    this.environmentData = null;
                    this.environmentChecked = false;

                    fetch('api.php?act=check_environment')
                        .then(response => response.json())
                        .then(res => {
                            this.checkingEnvironment = false;
                            if (res.code === 1) {
                                this.environmentData = res.data;
                                this.environmentChecked = true;
                                this.environmentIssues = res.data.errors || [];
                            } else {
                                this.environmentData = res.data;
                                this.environmentIssues = res.data ? res.data.errors || [] : [res.msg || "环境检查失败"];
                            }
                        }).catch(err => {
                            this.checkingEnvironment = false;
                            this.environmentIssues = ["网络连接错误，无法进行环境检测"];
                            console.error("环境检查出错", err);
                        });
                },
                recheckEnvironment() {
                    this.checkEnvironment();
                },
                checkPermissions() {
                    fetch("api.php?act=check_permissions")
                        .then(response => response.json())
                        .then(res => {
                            if (res.code == 1) {
                                this.permissionIssues = res.data.failed_dirs || [];
                                if (this.permissionIssues.length > 0) {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: '权限检查',
                                        text: '检测到部分目录没有写入权限，请检查文件权限设置。'
                                    });
                                }
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: '检查失败',
                                    text: res.msg || "权限检查失败，请刷新页面重试。"
                                });
                            }
                        }).catch(err => {
                            console.error("权限检查出错", err);
                            Swal.fire({
                                icon: 'error',
                                title: '连接错误',
                                text: "权限检查出错，请检查网络连接后刷新页面重试。"
                            });
                        });
                },
                nextStep() {
                    if (this.currentStep < 4) {
                        this.currentStep++;
                    }
                },
                prevStep() {
                    if (this.currentStep > 1) {
                        this.currentStep--;
                    }
                },
                getSelectedNodeName() {
                    const node = this.nodeList.find(n => n.id === this.selectedNodeId);
                    return node ? node.name : '未选择';
                },
                togglePassword() {
                    this.showPassword = !this.showPassword;
                },
                clearError(field) {
                    if (this.errors[field]) {
                        this.$delete(this.errors, field);
                    }
                    if (['host', 'dbname', 'user', 'port'].includes(field)) {
                        this.resetConnectionStatus();
                    }
                    if (field === 'auth_key') {
                        this.resetAuthStatus();
                    }
                },
                resetConnectionStatus() {
                    this.connectionStatus = null;
                },
                resetAuthStatus() {
                    this.authStatus = null;
                },
                validateDatabaseForm() {
                    ['host', 'dbname', 'user', 'port'].forEach(field => {
                        if (this.errors[field]) {
                            this.$delete(this.errors, field);
                        }
                    });

                    if (this.db.db_type === '1') {
                        if (!this.db.host) {
                            this.errors.host = '请输入数据库地址';
                        }
                        if (!this.db.dbname) {
                            this.errors.dbname = '请输入数据库名';
                        }
                        if (!this.db.user) {
                            this.errors.user = '请输入数据库用户名';
                        }
                        if (!this.db.port) {
                            this.errors.port = '请输入数据库端口';
                        } else if (!/^\d+$/.test(this.db.port) || parseInt(this.db.port) < 1 || parseInt(this.db.port) > 65535) {
                            this.errors.port = '请输入有效的端口号(1-65535)';
                        }
                    }

                    return ['host', 'dbname', 'user', 'port'].every(field => !this.errors[field]);
                },
                validateForm() {
                    this.errors = {};

                    if (!this.db.auth_key) {
                        this.errors.auth_key = '请输入授权密钥';
                    }

                    if (!this.db.token) {
                        this.errors.token = '请设置管理密钥';
                    }

                    if (this.db.db_type === '1') {
                        if (!this.db.host) {
                            this.errors.host = '请输入数据库地址';
                        }
                        if (!this.db.dbname) {
                            this.errors.dbname = '请输入数据库名';
                        }
                        if (!this.db.user) {
                            this.errors.user = '请输入数据库用户名';
                        }
                        if (!this.db.port) {
                            this.errors.port = '请输入数据库端口';
                        } else if (!/^\d+$/.test(this.db.port) || parseInt(this.db.port) < 1 || parseInt(this.db.port) > 65535) {
                            this.errors.port = '请输入有效的端口号(1-65535)';
                        }
                    }

                    return Object.keys(this.errors).length === 0;
                },
                testConnection() {
                    if (!this.validateDatabaseForm()) {
                        return;
                    }

                    this.testingConnection = true;
                    this.connectionStatus = null;

                    fetch('api.php?act=test_connection', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams(this.db)
                    })
                        .then(response => response.json())
                        .then(res => {
                            this.testingConnection = false;
                            if (res.code === 1) {
                                this.connectionStatus = {
                                    type: 'success',
                                    icon: 'bi-check-circle-fill',
                                    title: '连接成功',
                                    message: res.msg
                                };
                            } else {
                                this.connectionStatus = {
                                    type: 'error',
                                    icon: 'bi-exclamation-triangle-fill',
                                    title: '连接失败',
                                    message: res.msg
                                };
                            }
                        })
                        .catch(err => {
                            this.testingConnection = false;
                            this.connectionStatus = {
                                type: 'error',
                                icon: 'bi-exclamation-triangle-fill',
                                title: '连接错误',
                                message: '网络错误，请检查网络连接后重试'
                            };
                            console.error('连接测试错误:', err);
                        });
                },
                verifyAuth() {
                    if (!this.db.auth_key) {
                        this.errors.auth_key = '请输入授权密钥';
                        return;
                    }

                    if (!this.selectedNodeId) {
                        Swal.fire({
                            icon: 'warning',
                            title: '请先选择节点',
                            text: '请先选择一个云节点再进行授权验证'
                        });
                        return;
                    }

                    this.verifyingAuth = true;
                    this.authStatus = null;

                    fetch('api.php?act=verify_auth', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            auth_key: this.db.auth_key,
                            domain: window.location.hostname,
                            node_id: this.selectedNodeId
                        })
                    })
                        .then(response => response.json())
                        .then(res => {
                            this.verifyingAuth = false;
                            if (res.code === 1) {
                                this.authStatus = {
                                    type: 'success',
                                    icon: 'bi-check-circle-fill',
                                    title: '授权密钥检查通过',
                                    message: res.msg || '授权密钥格式正确，可以继续安装'
                                };
                            } else {
                                this.authStatus = {
                                    type: 'error',
                                    icon: 'bi-exclamation-triangle-fill',
                                    title: '授权密钥检查失败',
                                    message: res.msg || '授权密钥不能为空，请填写后重试'
                                };
                            }
                        })
                        .catch(err => {
                            this.verifyingAuth = false;
                            this.authStatus = {
                                type: 'error',
                                icon: 'bi-exclamation-triangle-fill',
                                title: '验证错误',
                                message: '网络错误，请检查网络连接后重试'
                            };
                            console.error('授权验证错误:', err);
                        });
                },
                submitInstall() {
                    if (!this.validateForm()) {
                        return;
                    }

                    if (this.environmentIssues.length > 0) {
                        Swal.fire({
                            icon: 'error',
                            title: '环境问题',
                            text: '请先解决系统环境问题再继续安装'
                        });
                        return;
                    }

                    if (!this.authStatus || this.authStatus.type !== 'success') {
                        Swal.fire({
                            icon: 'warning',
                            title: '请先检查授权密钥',
                            text: '请先检查授权密钥成功后再进行安装'
                        });
                        return;
                    }

                    if (this.db.db_type === '1' && (!this.connectionStatus || this.connectionStatus.type !== 'success')) {
                        Swal.fire({
                            icon: 'warning',
                            title: '请先测试连接',
                            text: '请先测试数据库连接成功后再进行安装'
                        });
                        return;
                    }

                    if (this.db.install_mode === 'fresh') {
                        Swal.fire({
                            icon: 'warning',
                            title: '确认重装数据库',
                            text: '重装模式将删除所有现有表和数据，此操作不可恢复！',
                            showCancelButton: true,
                            confirmButtonColor: '#ff4d4f',
                            cancelButtonColor: '#d9d9d9',
                            confirmButtonText: '确认重装',
                            cancelButtonText: '取消'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                this.performInstall();
                            }
                        });
                    } else {
                        this.performInstall();
                    }
                },
                performInstall() {
                    this.loading = true;
                    this.currentStep = 5;
                    this.installSuccess = false;
                    this.installError = null;

                    const installData = Object.assign({}, this.db, {
                        selected_node_id: this.selectedNodeId
                    });

                    $.ajax({
                        url: 'api.php?act=install',
                        type: 'POST',
                        data: installData,
                        success: function (res) {
                            this.loading = false;
                            if (res.code == 1) {
                                setTimeout(() => {
                                    Swal.fire({
                                        icon: 'success',
                                        title: '安装成功',
                                        text: '恭喜您，系统安装成功！',
                                        confirmButtonText: '进入管理后台',
                                        allowOutsideClick: false,
                                        allowEscapeKey: false
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            window.location.href = '/admin';
                                        }
                                    });
                                }, 2000);
                            } else {
                                this.installSuccess = false;
                                this.installError = res.msg || "安装失败，请检查配置信息。";
                                Swal.fire({
                                    icon: 'error',
                                    title: '安装失败',
                                    text: this.installError
                                });
                            }
                        }.bind(this),
                        error: function (jqXHR, textStatus, errorThrown) {
                            this.loading = false;
                            this.installSuccess = false;
                            this.installError = "安装过程出错 (" + textStatus + "): " + errorThrown + ". 请检查网络连接和服务器配置。";
                            Swal.fire({
                                icon: 'error',
                                title: '安装错误',
                                text: this.installError
                            });
                            console.error("AJAX Error:", textStatus, errorThrown, jqXHR);
                        }.bind(this)
                    });
                },
                loadNodeList() {
                    this.loadingNodes = true;
                    this.nodeTestResult = null;

                    fetch('api.php?act=get_node_list')
                        .then(response => response.json())
                        .then(res => {
                            this.loadingNodes = false;
                            if (res.code === 1) {
                                this.nodeList = res.data || [];
                                if (this.nodeList.length > 0 && !this.selectedNodeId) {
                                    this.selectedNodeId = this.nodeList[0].id;
                                }
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: '加载失败',
                                    text: res.msg || '获取节点列表失败'
                                });
                            }
                        })
                        .catch(err => {
                            this.loadingNodes = false;
                            console.error('获取节点列表出错:', err);
                            Swal.fire({
                                icon: 'error',
                                title: '网络错误',
                                text: '获取节点列表失败，请检查网络连接'
                            });
                        });
                },
                selectNode(nodeId) {
                    this.selectedNodeId = nodeId;
                    this.nodeTestResult = null;
                },
                testNodeConnection(nodeId) {
                    const node = this.nodeList.find(n => n.id === nodeId);
                    if (!node) return;

                    this.$set(node, 'testing', true);
                    this.nodeTestResult = null;

                    fetch('api.php?act=test_node_connection', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            nodeId: nodeId
                        })
                    })
                        .then(response => response.json())
                        .then(res => {
                            this.$set(node, 'testing', false);
                            if (res.code === 1) {
                                this.$set(node, 'ping', res.data.ping);
                                this.$set(node, 'status', res.data.status);
                                this.nodeTestResult = {
                                    type: 'success',
                                    icon: 'bi-check-circle-fill',
                                    title: '连接测试成功',
                                    message: res.msg
                                };
                            } else {
                                this.$set(node, 'ping', -1);
                                this.$set(node, 'status', 0);
                                this.nodeTestResult = {
                                    type: 'error',
                                    icon: 'bi-exclamation-triangle-fill',
                                    title: '连接测试失败',
                                    message: res.msg
                                };
                            }
                        })
                        .catch(err => {
                            this.$set(node, 'testing', false);
                            this.$set(node, 'ping', -1);
                            this.$set(node, 'status', 0);
                            this.nodeTestResult = {
                                type: 'error',
                                icon: 'bi-exclamation-triangle-fill',
                                title: '连接测试错误',
                                message: '网络错误，请检查网络连接后重试'
                            };
                            console.error('节点连接测试出错:', err);
                        });
                }
            }
        })
    </script>
</body>

</html>
