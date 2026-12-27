<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 全局复用工具类：加密 / HTTP / 宝塔 / 加密文件 / 货源操作 / 支付回调锁 / 配置 / CORS
 */
class GlobalHelper
{
    const CRYPTO_KEY_DEFAULT = 'jingjian';
    const CRYPTO_KEY_ADMIN_FILE = 'ee248779e4dcb974';

    /** 转发到 AuthCrypto（算法 private，在已加密的 global.php） */
    private static function ensureAuthCrypto()
    {
        if (!class_exists('AuthCrypto', false)) {
            require_once dirname(__DIR__) . '/global.php';
        }
    }

    public static function xiaochu_en($string, $skey = 'jingjian')
    {
        self::ensureAuthCrypto();
        return AuthCrypto::xiaochu_en($string, $skey);
    }

    public static function xiaochu_de($string, $skey = 'jingjian')
    {
        self::ensureAuthCrypto();
        return AuthCrypto::xiaochu_de($string, $skey);
    }

    /**
     * 统一 HTTP 请求（原 Curl2）
     * @param bool $verifySsl 授权节点等场景可开启 SSL 校验
     */
    public static function Curl2($url, $post = null, $headers = [], $referer = '', $cookie = '', $returnHeaders = false, $userAgent = '', $noBody = false, $verifySsl = false)
    {
        global $code;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifySsl ? true : false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifySsl ? 2 : false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_DNS_CACHE_TIMEOUT, 300);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FORBID_REUSE, false);
        curl_setopt($ch, CURLOPT_FRESH_CONNECT, false);

        $httpHeaders = [
            'Accept: */*',
            'Accept-Language: zh-CN,zh;q=0.8',
            'Connection: keep-alive'
        ];
        foreach ($headers as $key => $value) {
            $httpHeaders[] = "$key: $value";
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $httpHeaders);

        if (!is_null($post)) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($post) ? http_build_query($post) : $post);
        }
        if ($returnHeaders) {
            curl_setopt($ch, CURLOPT_HEADER, true);
        }
        if ($cookie) {
            curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        }
        if ($referer) {
            curl_setopt($ch, CURLOPT_REFERER, $referer);
        }
        curl_setopt($ch, CURLOPT_USERAGENT, $userAgent ?: 'Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/55.0.2883.87 Safari/537.36');
        if ($noBody) {
            curl_setopt($ch, CURLOPT_NOBODY, true);
        }
        $ret = curl_exec($ch);
        if ($ret === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return "cURL Error: $error";
        }
        curl_close($ch);
        if (!$code && function_exists('convertUnicodeToUtf8')) {
            return convertUnicodeToUtf8($ret);
        }
        return $ret;
    }

    /** 授权/节点请求：强制 SSL 校验 */
    public static function Curl2Secure($url, $post = null, $headers = [], $referer = '', $cookie = '', $returnHeaders = false, $userAgent = '', $noBody = false)
    {
        return self::Curl2($url, $post, $headers, $referer, $cookie, $returnHeaders, $userAgent, $noBody, true);
    }

    /** 旧版 curl（货源登录等） */
    public static function curlLegacy($url, $post = 0, $referer = 0, $cookie = 0, $header = 0, $ua = 0, $nobaody = 0)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $httpheader = [
            'Accept: */*',
            'Accept-Encoding: gzip,deflate,sdch',
            'Accept-Language: zh-CN,zh;q=0.8',
            'Connection: close'
        ];
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        if ($post) {
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $httpheader);
        if ($header) {
            curl_setopt($ch, CURLOPT_HEADER, true);
        }
        if ($cookie) {
            curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        }
        if ($referer) {
            curl_setopt($ch, CURLOPT_REFERER, $referer == 1 ? 'http://m.qzone.com/infocenter?g_f=' : $referer);
        }
        curl_setopt($ch, CURLOPT_USERAGENT, $ua ?: 'Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/55.0.2883.87 Safari/537.36');
        if ($nobaody) {
            curl_setopt($ch, CURLOPT_NOBODY, 1);
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $ret = curl_exec($ch);
        curl_close($ch);
        return $ret;
    }

    /** 宝塔面板签名参数 */
    public static function GetKeyData($Con)
    {
        $now_time = time();
        return [
            'request_token' => md5($now_time . '' . md5($Con['dl_key'])),
            'request_time' => $now_time
        ];
    }

    /** 宝塔面板带 Cookie 的 POST */
    public static function HttpPostCookie($url, $data, $timeout = 60)
    {
        $cookie_file = $_SERVER['DOCUMENT_ROOT'] . '/logs/' . md5('baota') . '.cookie';
        if (!file_exists($cookie_file)) {
            $fp = fopen($cookie_file, 'w+');
            fclose($fp);
        }
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie_file);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie_file);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $output = curl_exec($ch);
        curl_close($ch);
        return $output;
    }

    /**
     * 加密读写本地文件（原各处 logs()）
     * @param mixed $data 写入内容（type!=1）
     * @param int $type 1=读 其它=写
     * @param string $url 相对站点根路径
     * @param string $skey 加密密钥
     * @param bool $chmodWrite 写后 chmod 0755
     */
    public static function encryptedFile($data = null, $type = 1, $url = '/config.php', $skey = 'jingjian', $chmodWrite = false)
    {
        $url = str_replace('\\', '/', (string) $url);
        if ($url === '' || strpos($url, "\0") !== false || preg_match('#(^|/)\.\.(/|$)#', $url)) {
            return $type == 1 ? [] : false;
        }
        $path = $_SERVER['DOCUMENT_ROOT'] . $url;
        if ($type == 1) {
            if (!is_file($path)) {
                return [];
            }
            $raw = file_get_contents($path);
            $decoded = json_decode(self::xiaochu_de($raw, $skey), true);
            return empty($decoded) ? [] : $decoded;
        }
        $payload = self::xiaochu_en($data, $skey);
        $fp = fopen($path, 'w+');
        flock($fp, LOCK_EX);
        fwrite($fp, $payload);
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        if ($chmodWrite) {
            @chmod($path, 0755);
        }
        return '1';
    }

    /**
     * 货源接口统一操作：upass / pause / second
     * @param array $Data 请求参数
     * @param string $action 动作名（对应 url 表字段）
     * @param string $logType 日志类型文案
     * @param array|null $testFields test() 校验字段，null 则不校验
     */
    public static function sourceApiAction($Data, $action, $logType, $testFields = null)
    {
        global $DB;
        if ($testFields !== null) {
            test($testFields, '', $Data);
        }
        $aid = (isset($Data['aid']) && is_scalar($Data['aid'])) ? intval($Data['aid']) : 0;
        $Hy = $aid > 0 ? $DB->get('url', '*', ['id' => $aid]) : false;
        if (!$Hy || empty($Hy['url'])) {
            dies(-1, '货源接口不存在或未配置');
        }
        $Hy['url'] = UrlVerify($Hy['url'], 3);
        $POST = [];
        $postField = $action . '_post';
        $replace = [
            '[key]' => $Hy['key'],
            '[uid]' => $Hy['uid'],
            '[id]' => $Data['id'],
            '[date]' => date('Y-m-d H:i:s'),
            '[href]' => href(),
            '[userip]' => userip()
        ];
        if (isset($Data['pass']) && is_scalar($Data['pass'])) {
            $replace['[pass]'] = (string) $Data['pass'];
        }
        $Hy[$postField] = replaceKeywords($Hy[$postField], $replace);
        foreach (explode("\n", $Hy[$postField]) as $k) {
            $da = explode('|', $k);
            if (isset($da[0], $da[1])) {
                $POST[$da[0]] = $da[1];
            }
        }
        $time_start = microtime(true);
        $Res2 = self::Curl2(UrlVerify($Hy['url']) . $Hy[$action], $POST);
        $time = (microtime(true) - $time_start) * 1000;
        $DB->insert('log', [
            'url' => ($Hy['url'] . $Hy[$action]),
            'post' => json_encode($POST),
            'resp' => $Res2,
            'addtime' => date('Y-m-d H:i:s'),
            'type' => $logType,
            'time' => round($time, 0)
        ]);
        $Res = json_decode($Res2, true);
        if (is_array($Res) && isset($Res['code']) && in_array((int) $Res['code'], [0, 1, 200], true)) {
            dies(1, isset($Res['msg']) ? (string) $Res['msg'] : '操作成功');
        }
        dies(-1, '操作失败：' . $Res2);
    }

    /**
     * 支付回调文件锁防重入
     * @param string $statusField order.status / pay_money.code
     * @param string $filePrefix OrderEpay_ / OrderEpay2_
     */
    public static function payCallbackLock($out_trade_no, $Type, $table, $statusField, $filePrefix)
    {
        global $DB;
        $Flie = $_SERVER['DOCUMENT_ROOT'] . '/admin/order/' . $filePrefix . $out_trade_no . '.log';
        if (!file_exists($Flie)) {
            @file_put_contents($Flie, time());
            return;
        }
        $Order = $DB->get($table, '*', ['out_trade_no' => $out_trade_no]);
        if (!$Order) {
            if ($Type == 1) {
                dies(-1, '订单不存在');
            }
            die('fail');
        }
        $status = $Order[$statusField];
        if ($Type == 1) {
            if ($status == 1) {
                dies(1, '订单支付成功');
            }
            if ($status == -1) {
                dies(-1, '订单支付失败');
            }
            dies(-1, '订单检测中');
        }
        die($status == 1 ? 'success' : 'fail'); // notify 已支付须 success
    }

    /** 从数据库加载全部配置 */
    public static function loadConfig()
    {
        global $DB;
        $conf = [];
        $rows = $DB->select('config', '*');
        if ($rows) {
            foreach ($rows as $v) {
                $conf[$v['K']] = $v['V'];
            }
        }
        return $conf;
    }

    /** CORS Origin 是否允许 */
    public static function corsOriginAllowed($origin, $extra = [])
    {
        if ($origin === '' || !preg_match('#^https?://#i', $origin)) {
            return false;
        }
        $p = parse_url($origin);
        if (empty($p['host'])) {
            return false;
        }
        $oh = strtolower($p['host']);
        $reqHost = strtolower(preg_replace('/:\d+$/', '', (string) ((isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''))));
        if ($reqHost !== '' && $oh === $reqHost) {
            return true;
        }
        if (in_array($oh, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }
        if (preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $oh)) {
            return true;
        }
        return !empty($extra) && in_array($origin, $extra, true);
    }
}
