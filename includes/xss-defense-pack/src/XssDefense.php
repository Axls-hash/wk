<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
use voku\helper\AntiXSS;

/**
 * 晴玖商城 XSS 防御链路接入入口。
 *
 * 模式说明：
 * - mall     仅源站 fun.core.php：正则剥离 + htmlspecialchars + addslashes（与 $_QET 清洗一致）
 * - antixss  仅 voku AntiXSS（与 install/main.php 一致）
 * - full     先 AntiXSS，再走 mall（其他系统建议默认此项）
 */
class XssDefense
{
    const MODE_MALL = 'mall';
    const MODE_ANTI_XSS = 'antixss';
    const MODE_FULL = 'full';

    /** @var AntiXSS|null */
    private static $antiXss;

    public static function antiXss()
    {
        if (self::$antiXss === null) {
            self::$antiXss = new AntiXSS();
        }
        return self::$antiXss;
    }

    /**
     * @param mixed  $data  字符串、数组（如 $_GET / $_POST / $_REQUEST / $_COOKIE）
     * @param string $mode  mall|antixss|full
     * @return mixed
     */
    public static function clean($data, $mode = self::MODE_FULL)
    {
        switch ($mode) {
            case self::MODE_ANTI_XSS:
                return self::antiXss()->xss_clean($data);
            case self::MODE_MALL:
                return xss_pack_daddslashes($data);
            case self::MODE_FULL:
            default:
                $data = self::antiXss()->xss_clean($data);
                return xss_pack_daddslashes($data);
        }
    }

    /**
     * 对齐源站：把请求参数洗进 $_QET。
     * 安装脚本走 antixss；业务入口建议 full。
     *
     * @param string $mode
     * @return array
     */
    public static function captureRequest($mode = self::MODE_FULL)
    {
        return self::clean($_REQUEST, $mode);
    }

    /**
     * 清洗 Cookie 中的指定键（源站 Simulation 对 auto_uid / auto_token 的用法）。
     *
     * @param string[] $keys
     * @return array
     */
    public static function cleanCookies($keys)
    {
        $out = [];
        foreach ($keys as $key) {
            $raw = isset($_COOKIE[$key]) ? trim((string) $_COOKIE[$key]) : '';
            $out[$key] = self::antiXss()->xss_clean($raw);
        }
        return $out;
    }

    /**
     * HTML 输出转义（源站支付页等处的用法）。
     * 其他系统输出到 HTML 时请用这个，不要依赖输入过滤。
     */
    public static function e($string)
    {
        return htmlspecialchars((string) $string, ENT_QUOTES, 'UTF-8');
    }
}
