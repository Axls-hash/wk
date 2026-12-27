<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 站点 XSS 接入层（xss-defense-pack）。
 * 请求默认 AntiXSS（对齐安装脚本）；SQL 仍走原有 daddslashes。
 * 不用 MODE_FULL：其中 htmlspecialchars 会打废管理员富文本。
 */
if (!defined('XSS_GUARD_LOADED')) {
    define('XSS_GUARD_LOADED', true);
}

$xssPackAutoload = __DIR__ . '/xss-defense-pack/autoload.php';
if (is_file($xssPackAutoload)) {
    require_once $xssPackAutoload;
}

class XssGuard
{
    /**
     * 管理员/分站可信 HTML、全局脚本：跳过 AntiXSS（rich-html-unfiltered）。
     * @return string[]
     */
    public static function skipKeys()
    {
        return [
            'topDocs',
            'content',
            'orderAlert',
            'userLoginAlert',
            'userInviteAlert',
            'userAlert',
            'docs',
            'script',
        ];
    }

    /**
     * @param mixed  $data
     * @param string $mode
     * @return mixed
     */
    public static function cleanInput($data, $mode = null)
    {
        if (!class_exists('XssDefense', false)) {
            return $data;
        }
        if ($mode === null) {
            $mode = XssDefense::MODE_ANTI_XSS;
        }
        return self::cleanExcept($data, self::skipKeys(), $mode);
    }

    /**
     * @param mixed    $data
     * @param string[] $skipKeys
     * @param string   $mode
     * @return mixed
     */
    public static function cleanExcept($data, $skipKeys, $mode)
    {
        if (!is_array($data)) {
            return XssDefense::clean($data, $mode);
        }
        $out = [];
        foreach ($data as $key => $val) {
            if (is_string($key) && in_array($key, $skipKeys, true)) {
                $out[$key] = $val;
                continue;
            }
            $out[$key] = self::cleanExcept($val, $skipKeys, $mode);
        }
        return $out;
    }

    /**
     * 目录保护：清洗 URI 末段后再比对（源站 DirectoryProtection）。
     */
    public static function protectAdminDirectory()
    {
        global $conf;
        if (empty($conf['Protect']) || !class_exists('XssDefense', false)) {
            return;
        }
        if (!empty($_SESSION['ADMIN_TOKEN']) || (!empty($conf['Protect']) && !empty($_COOKIE[$conf['Protect']]))) {
            return;
        }
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        $parts = explode('/', $uri);
        $pref = XssDefense::antiXss()->xss_clean((string) end($parts));
        $pwd = (string) $conf['Protect'];
        if ($pref === 'login.php?' . $pwd || $pref === 'login.php?Protect=' . $pwd) {
            setcookie($pwd, '1', time() + 86400 * 30, '/');
            return;
        }
        if ($pref === '?' . $pwd || $pref === '?Protect=' . $pwd) {
            setcookie($pwd, '1', time() + 86400 * 30, '/');
            return;
        }
    }

    /**
     * @param string $string
     * @return string
     */
    public static function e($string)
    {
        if (class_exists('XssDefense', false)) {
            return XssDefense::e($string);
        }
        return htmlspecialchars((string) $string, ENT_QUOTES, 'UTF-8');
    }
}
