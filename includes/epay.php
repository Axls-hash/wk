<?php
if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}

/**
 * 易支付 V1/V2：签名、异步统一下单、扫码页、回调验签、履约抢占、调用/回调日志
 */
class EpayPay
{
    public static function allowedTypes()
    {
        return ['yzf', 'yzf2'];
    }

    public static function isV1($payType)
    {
        $t = strtolower(trim((string) $payType));
        return in_array($t, ['yzf', 'default', 'epay_v1'], true);
    }

    public static function isV2($payType)
    {
        $t = strtolower(trim((string) $payType));
        return in_array($t, ['yzf2', 'epay_v2'], true);
    }

    public static function isEpay($payType)
    {
        return self::isV1($payType) || self::isV2($payType);
    }

    public static function purgeForeignChannels($uid = null)
    {
        global $DB;
        if (!$DB) {
            return;
        }
        $where = ['payType[!]' => ['yzf', 'yzf2', 'default']];
        if ($uid !== null) {
            $where['uid'] = (int) $uid;
        }
        try {
            $DB->delete('payment_interface', $where);
        } catch (\Throwable $e) {
        }
    }

    public static function enabledMethodFlags($uid = 0)
    {
        global $DB;
        $out = ['alipay' => 0, 'wxpay' => 0, 'qqpay' => 0];
        if (!$DB) {
            return $out;
        }
        $rows = $DB->select('payment_interface', ['alipay', 'wxpay', 'qqpay', 'payType', 'code'], [
            'uid' => (int) $uid,
            'code' => 1,
        ]);
        if (!is_array($rows)) {
            return $out;
        }
        foreach ($rows as $r) {
            if (!self::isEpay((isset($r['payType']) ? $r['payType'] : ''))) {
                continue;
            }
            foreach (['alipay', 'wxpay', 'qqpay'] as $k) {
                if ((int) ((isset($r[$k]) ? $r[$k] : 0)) === 1) {
                    $out[$k] = 1;
                }
            }
        }
        return $out;
    }

    public static function methodEnabled($channel, $type)
    {
        if (!in_array($type, ['alipay', 'wxpay', 'qqpay'], true)) {
            return false;
        }
        return (int) ((isset($channel[$type]) ? $channel[$type] : 0)) === 1;
    }

    public static function normalizePayMode($payType, $payMode)
    {
        if (self::isV1($payType)) {
            return 'async';
        }
        $m = strtolower(trim((string) $payMode));
        if ($m === 'async') {
            return 'async';
        }
        return 'sync';
    }

    public static function normalizePriority($ext2)
    {
        return strtolower(trim((string) $ext2)) === 'payurl' ? 'payurl' : 'qrcode';
    }

    public static function publicBase()
    {
        global $conf;
        foreach (['base_url', 'site_url'] as $k) {
            $v = trim((string) ((isset($conf[$k]) ? $conf[$k] : '')));
            if ($v !== '') {
                return rtrim($v, '/');
            }
        }
        $z = trim((string) ((isset($conf['zhuzhan']) ? $conf['zhuzhan'] : '')));
        if ($z !== '') {
            if (preg_match('#^https?://#i', $z)) {
                return rtrim($z, '/');
            }
            $proto = function_exists('is_https') ? is_https(false) : 'http://';
            return rtrim($proto . $z, '/');
        }
        return rtrim(function_exists('href') ? href(2) : '', '/');
    }

    public static function rewritePublicUrl($url)
    {
        $url = (string) $url;
        $p = parse_url($url);
        $path = (isset($p['path']) ? $p['path'] : '/');
        if (!empty($p['query'])) {
            $path .= '?' . $p['query'];
        }
        return self::publicBase() . $path;
    }

    public static function successUrl($kind)
    {
        global $conf;
        if ($kind === 'recharge') {
            return self::publicBase() . '/?p=user';
        }
        $u = trim((string) ((isset($conf['successUrl']) ? $conf['successUrl'] : '')));
        if ($u !== '' && preg_match('#^https?://#i', $u)) {
            return $u;
        }
        if ($u !== '' && strpos($u, '/') === 0) {
            return self::publicBase() . $u;
        }
        return self::publicBase() . '/?p=order';
    }

    public static function cryptoKey()
    {
        global $conf, $DB;
        $k = trim((string) ((isset($conf['pay_crypto_key']) ? $conf['pay_crypto_key'] : '')));
        if ($k !== '') {
            return $k;
        }
        $k = bin2hex(random_bytes(16));
        if (function_exists('setConf')) {
            setConf('pay_crypto_key', $k);
        } elseif ($DB) {
            try {
                $DB->insert('config', ['K' => 'pay_crypto_key', 'V' => $k, 'C' => '支付密钥加密']);
            } catch (\Throwable $e) {
            }
            $conf['pay_crypto_key'] = $k;
        }
        return $k;
    }

    public static function encryptSecret($plain)
    {
        $plain = (string) $plain;
        if ($plain === '' || strpos($plain, 'egcm:') === 0) {
            return $plain;
        }
        $key = jj_sha256_bin(self::cryptoKey());
        $iv = random_bytes(12);
        $tag = '';
        $enc = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($enc === false) {
            return $plain;
        }
        return 'egcm:' . base64_encode($iv . $tag . $enc);
    }

    public static function decryptSecret($val)
    {
        $val = (string) $val;
        if ($val === '' || strpos($val, 'egcm:') !== 0) {
            return $val;
        }
        $raw = base64_decode(substr($val, 5), true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ct = substr($raw, 28);
        $key = jj_sha256_bin(self::cryptoKey());
        $dec = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $dec === false ? '' : $dec;
    }

    public static function maskChannelRow($row)
    {
        if (!is_array($row)) {
            return $row;
        }
        $hasKeys = !empty($row['keys']);
        $hasExt1 = !empty($row['ext1']);
        $row['has_keys'] = $hasKeys ? 1 : 0;
        $row['has_ext1'] = $hasExt1 ? 1 : 0;
        $row['keys'] = $hasKeys ? '******' : '';
        $row['ext1'] = $hasExt1 ? '******' : '';
        $row['pay_mode'] = self::normalizePayMode((isset($row['payType']) ? $row['payType'] : ''), (isset($row['pay_mode']) ? $row['pay_mode'] : ''));
        $row['ext2'] = self::normalizePriority((isset($row['ext2']) ? $row['ext2'] : ''));
        return $row;
    }

    public static function applyChannel($PayRes)
    {
        global $conf;
        if (!$PayRes) {
            return;
        }
        $conf['apiurl'] = $PayRes['apiurl'];
        $conf['partner'] = $PayRes['partner'];
        $conf['key'] = self::decryptSecret((isset($PayRes['keys']) ? $PayRes['keys'] : ''));
        $conf['payType'] = $PayRes['payType'];
        $conf['ext1'] = self::decryptSecret((isset($PayRes['ext1']) ? $PayRes['ext1'] : ''));
        $conf['pay_mode'] = self::normalizePayMode((isset($PayRes['payType']) ? $PayRes['payType'] : ''), (isset($PayRes['pay_mode']) ? $PayRes['pay_mode'] : ''));
        $conf['ext2'] = self::normalizePriority((isset($PayRes['ext2']) ? $PayRes['ext2'] : ''));
        $conf['pay_id'] = (int) ((isset($PayRes['id']) ? $PayRes['id'] : 0));
        $conf['pay_name'] = (string) ((isset($PayRes['payType']) ? $PayRes['payType'] : ''));
    }

    public static function sanitizeSave($Data, $isEdit, $old = [])
    {
        $payType = strtolower(trim((string) ((isset($Data['payType']) ? $Data['payType'] : ''))));
        if ($payType === 'default' || $payType === 'epay_v1') {
            $payType = 'yzf';
        }
        if ($payType === 'epay_v2') {
            $payType = 'yzf2';
        }
        $Data['payType'] = $payType;
        if (!in_array($payType, self::allowedTypes(), true)) {
            dies(-1, '仅支持易支付V1 / 易支付V2');
        }
        $Data['pay_mode'] = self::normalizePayMode($payType, (isset($Data['pay_mode']) ? $Data['pay_mode'] : ''));
        $Data['ext2'] = self::normalizePriority((isset($Data['ext2']) ? $Data['ext2'] : ''));
        $Data['qqpay'] = isset($Data['qqpay']) ? (int) $Data['qqpay'] : 0;
        $Data['wxpay'] = isset($Data['wxpay']) ? (int) $Data['wxpay'] : 0;
        $Data['alipay'] = isset($Data['alipay']) ? (int) $Data['alipay'] : 0;
        $Data['code'] = isset($Data['code']) ? (int) $Data['code'] : 0;
        if ($Data['qqpay'] + $Data['wxpay'] + $Data['alipay'] < 1) {
            dies(-1, '请至少开启一种支付方式（支付宝 / 微信 / QQ）');
        }
        $keys = (string) ((isset($Data['keys']) ? $Data['keys'] : ''));
        $ext1 = (string) ((isset($Data['ext1']) ? $Data['ext1'] : ''));
        if ($keys === '' || $keys === '******') {
            if ($isEdit) {
                unset($Data['keys']);
            } else {
                dies(-1, self::isV2($payType) ? '请填写平台公钥' : '请填写商户密钥');
            }
        } else {
            $Data['keys'] = self::encryptSecret($keys);
        }
        if (self::isV2($payType)) {
            if ($ext1 === '' || $ext1 === '******') {
                if ($isEdit) {
                    unset($Data['ext1']);
                } else {
                    dies(-1, '请填写商户私钥');
                }
            } else {
                $Data['ext1'] = self::encryptSecret($ext1);
            }
        } else {
            if (!$isEdit) {
                $Data['ext1'] = '';
            } else {
                unset($Data['ext1']);
            }
        }
        unset($Data['has_keys'], $Data['has_ext1'], $Data['handles'], $Data['act']);
        return $Data;
    }

    public static function signContent($params)
    {
        ksort($params, SORT_STRING);
        $signstr = '';
        foreach ($params as $k => $v) {
            if ($k === 'sign' || $k === 'sign_type' || is_array($v) || $v === null || trim((string) $v) === '') {
                continue;
            }
            $signstr .= '&' . $k . '=' . $v;
        }
        return $signstr === '' ? '' : substr($signstr, 1);
    }

    public static function signMd5($params, $key)
    {
        return md5(self::signContent($params) . $key);
    }

    public static function signRsa($params, $privateKey)
    {
        $res = self::loadPrivateKey($privateKey);
        if (!$res) {
            throw new \Exception('商户私钥错误');
        }
        $ok = openssl_sign(self::signContent($params), $sign, $res, OPENSSL_ALGO_SHA256);
        if (!$ok) {
            throw new \Exception('RSA签名失败');
        }
        return base64_encode($sign);
    }

    public static function verifyRsa($params, $publicKey)
    {
        $sign = preg_replace('/\s+/', '', (string) ((isset($params['sign']) ? $params['sign'] : '')));
        if ($sign === '') {
            return false;
        }
        $ts = (string) ((isset($params['timestamp']) ? $params['timestamp'] : ''));
        if ($ts === '' || abs(time() - (int) $ts) > 300) {
            return false;
        }
        $res = self::loadPublicKey($publicKey);
        if (!$res) {
            throw new \Exception('平台公钥错误');
        }
        $raw = base64_decode(strtr($sign, '-_', '+/'), true);
        if ($raw === false) {
            return false;
        }
        return openssl_verify(self::signContent($params), $raw, $res, OPENSSL_ALGO_SHA256) === 1;
    }

    public static function verifyMd5($params, $key)
    {
        $sign = strtolower((string) ((isset($params['sign']) ? $params['sign'] : '')));
        if ($sign === '') {
            return false;
        }
        return hash_equals($sign, self::signMd5($params, $key));
    }

    private static function pemBody($key)
    {
        $key = trim((string) $key);
        $key = preg_replace('/^\xEF\xBB\xBF/', '', $key);
        if (preg_match('/-----BEGIN [A-Z ]*KEY-----([^-]+)-----END [A-Z ]*KEY-----/s', $key, $m)) {
            $key = $m[1];
        }
        return preg_replace('/\s+/', '', $key);
    }

    private static function wrapPem($body, $header)
    {
        $body = trim(chunk_split($body, 64, "\n"));
        return "-----BEGIN {$header}-----\n{$body}\n-----END {$header}-----";
    }

    private static function loadPrivateKey($key)
    {
        $raw = trim((string) $key);
        $body = self::pemBody($raw);
        $candidates = [];
        if (strpos($raw, 'BEGIN') !== false) {
            $candidates[] = $raw;
        }
        if ($body !== '') {
            $candidates[] = self::wrapPem($body, 'PRIVATE KEY');
            $candidates[] = self::wrapPem($body, 'RSA PRIVATE KEY');
        }
        foreach ($candidates as $pem) {
            $res = @openssl_pkey_get_private($pem);
            if ($res) {
                return $res;
            }
        }
        return false;
    }

    private static function loadPublicKey($key)
    {
        $raw = trim((string) $key);
        $body = self::pemBody($raw);
        $candidates = [];
        if (strpos($raw, 'BEGIN') !== false) {
            $candidates[] = $raw;
        }
        if ($body !== '') {
            $candidates[] = self::wrapPem($body, 'PUBLIC KEY');
            $candidates[] = self::wrapPem($body, 'RSA PUBLIC KEY');
        }
        foreach ($candidates as $pem) {
            $res = @openssl_pkey_get_public($pem);
            if ($res) {
                return $res;
            }
        }
        return false;
    }

    public static function maskFormForLog($form)
    {
        foreach ($form as $k => $v) {
            $lk = strtolower((string) $k);
            if (in_array($lk, ['key', 'api_key', 'keys', 'merchant_private_key', 'private_key', 'platform_public_key'], true)
                || strpos($lk, 'private') !== false) {
                $form[$k] = '****';
            }
        }
        return $form;
    }

    public static function clientIp()
    {
        $ip = function_exists('userip') ? userip() : '';
        $ip = trim((string) $ip);
        if ($ip === '' || $ip === '0.0.0.0' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return '127.0.0.1';
        }
        return $ip;
    }

    public static function apiRoot($apiurl)
    {
        return rtrim(function_exists('UrlVerify') ? UrlVerify($apiurl, 3) : rtrim($apiurl, '/'), '/');
    }

    public static function resolvePayOutcome($ext2, $result)
    {
        $prefer = self::normalizePriority($ext2);
        $qr = trim((string) ((isset($result['qrcode']) ? $result['qrcode'] : '')));
        $url = trim((string) ((isset($result['payurl']) ? $result['payurl'] : '')));
        if ($qr === '' && $url === '') {
            return [null, null, false];
        }
        if ($prefer === 'payurl' && $url !== '') {
            return [$qr, $url, true];
        }
        if ($qr === '') {
            return [$qr, $url, true];
        }
        return [$qr, $url, false];
    }

    public static function parseMapiResponse($raw)
    {
        $arr = json_decode((string) $raw, true);
        if (!is_array($arr)) {
            return [null, '网关返回非JSON'];
        }
        $data = $arr;
        if (isset($arr['data']) && is_array($arr['data'])) {
            $data = array_merge($arr, $arr['data']);
        }
        $qr = (string) ((isset($data['qrcode']) ? $data['qrcode'] : ''));
        $payurl = (string) ((isset($data['payurl']) ? $data['payurl'] : ''));
        $payType = strtolower((string) ((isset($data['pay_type']) ? $data['pay_type'] : '')));
        $payInfo = (string) ((isset($data['pay_info']) ? $data['pay_info'] : ''));
        if ($qr === '' && in_array($payType, ['qrcode', 'scan'], true) && $payInfo !== '') {
            $qr = $payInfo;
        }
        if ($payurl === '' && $payInfo !== '' && in_array($payType, ['payurl', 'jump', 'web', 'urlscheme', 'html', 'url'], true)) {
            $payurl = $payInfo;
        }
        if ($qr === '' && $payurl === '' && $payInfo !== '') {
            if (preg_match('#^(https?://|weixin://|alipays://)#i', $payInfo)) {
                $payurl = $payInfo;
            } else {
                $qr = $payInfo;
            }
        }
        $code = (isset($data['code']) ? $data['code'] : null);
        $okCode = in_array((string) $code, ['0', '1', '200'], true);
        if (!$okCode) {
            return [null, (string) ((isset($data['msg']) ? $data['msg'] : '统一下单失败'))];
        }
        if ($qr === '' && $payurl === '') {
            return [null, (string) ((isset($data['msg']) ? $data['msg'] : '未返回付款码或链接'))];
        }
        return [[
            'code' => $code,
            'msg' => (string) ((isset($data['msg']) ? $data['msg'] : '')),
            'trade_no' => (string) ((isset($data['trade_no']) ? $data['trade_no'] : '')),
            'money' => (string) ((isset($data['money']) ? $data['money'] : '')),
            'qrcode' => $qr,
            'payurl' => $payurl,
            'content' => (string) ((isset($data['content']) ? $data['content'] : '')),
        ], null];
    }

    public static function createMapiPayment($payType, $apiurl, $params, $md5Key, $rsaPrivate)
    {
        $root = self::apiRoot($apiurl);
        if (self::isV2($payType)) {
            $endpoint = $root . '/api/pay/create';
            unset($params['sitename']);
            $params['timestamp'] = time() . '';
            $params['sign'] = self::signRsa($params, $rsaPrivate);
            $params['sign_type'] = 'RSA';
        } else {
            $endpoint = $root . '/mapi.php';
            $params['sign'] = self::signMd5($params, $md5Key);
            $params['sign_type'] = 'MD5';
        }
        $t0 = microtime(true);
        $resp = self::httpPost($endpoint, $params);
        $elapsed = (int) round((microtime(true) - $t0) * 1000);
        $trace = [
            'api_url' => $endpoint,
            'request_body' => json_encode(self::maskFormForLog($params), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'response_body' => mb_substr((string) $resp, 0, 65000),
            'elapsed_ms' => $elapsed,
        ];
        list($parsed, $err) = self::parseMapiResponse($resp);
        $trace['ok'] = $parsed ? 1 : 0;
        $trace['error_msg'] = $err ?: '';
        return [$parsed, $trace, $err];
    }

    /**
     * 管理端通道探测：真实统一下单（V1 mapi / V2 create），同步 V2 返回跳转表单。
     */
    public static function testCreate($channel, $input)
    {
        self::applyChannel($channel);
        global $conf;

        $type = strtolower(trim((string) ((isset($input['type']) ? $input['type'] : ''))));
        if (!in_array($type, ['alipay', 'wxpay', 'qqpay'], true)) {
            foreach (['alipay', 'wxpay', 'qqpay'] as $k) {
                if ((int) ((isset($channel[$k]) ? $channel[$k] : 0)) === 1) {
                    $type = $k;
                    break;
                }
            }
        }
        if (!in_array($type, ['alipay', 'wxpay', 'qqpay'], true) || !self::methodEnabled($channel, $type)) {
            return ['code' => -1, 'msg' => '请选择本通道已开启的支付方式'];
        }

        $money = round((float) ((isset($input['money']) ? $input['money'] : 0.01)), 2);
        if ($money < 0.01 || $money > 100) {
            return ['code' => -1, 'msg' => '测试金额需在 0.01～100 元'];
        }
        $moneyStr = sprintf('%.2f', $money);

        $out = trim((string) ((isset($input['out_trade_no']) ? $input['out_trade_no'] : '')));
        if ($out === '') {
            $out = 'TEST' . date('YmdHis') . mt_rand(100, 999);
        }
        if (strlen($out) > 64) {
            return ['code' => -1, 'msg' => '订单编号过长'];
        }

        $base = self::publicBase();
        $notify = self::rewritePublicUrl($base . '/api.php?act=onlineRecharge');
        $return = self::rewritePublicUrl($base . '/api.php?act=onlineRechargeSync');
        $pid = trim((string) ((isset($conf['partner']) ? $conf['partner'] : '')));
        $params = [
            'pid' => $pid,
            'type' => $type,
            'notify_url' => $notify,
            'return_url' => $return,
            'out_trade_no' => $out,
            'name' => '通道测试',
            'money' => $moneyStr,
        ];
        $mode = self::normalizePayMode((isset($conf['payType']) ? $conf['payType'] : ''), (isset($conf['pay_mode']) ? $conf['pay_mode'] : ''));
        $version = self::isV2((isset($conf['payType']) ? $conf['payType'] : '')) ? 'v2' : 'v1';

        if ($mode === 'sync' && self::isV2((isset($conf['payType']) ? $conf['payType'] : ''))) {
            $action = self::apiRoot($conf['apiurl']) . '/api/pay/submit';
            $t0 = microtime(true);
            try {
                list($html, $signed) = self::buildPayHtml($params, $action, (isset($conf['ext1']) ? $conf['ext1'] : ''));
            } catch (\Throwable $e) {
                self::writeCallLog($conf, $out, self::syncFormTrace($action, $params, '', $t0, 0, $e->getMessage()), $e->getMessage());
                return ['code' => -1, 'msg' => $e->getMessage()];
            }
            self::writeCallLog($conf, $out, self::syncFormTrace($action, $signed, $html, $t0, 1, ''), '');
            return [
                'code' => 1,
                'msg' => '已生成同步跳转表单，可打开支付页验证',
                'data' => [
                    'version' => $version,
                    'mode' => 'sync',
                    'type' => $type,
                    'money' => $moneyStr,
                    'out_trade_no' => $out,
                    'api_url' => $action,
                    'pay_html' => $html,
                ],
            ];
        }

        if (!self::isV2((isset($conf['payType']) ? $conf['payType'] : ''))) {
            $site = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ((isset($conf['title']) ? $conf['title'] : '')))));
            $params['sitename'] = $site !== '' ? $site : '商城';
        }
        $params['clientip'] = self::clientIp();
        $params['device'] = 'pc';
        try {
            list($result, $trace, $err) = self::createMapiPayment(
                (isset($conf['payType']) ? $conf['payType'] : ''),
                (isset($conf['apiurl']) ? $conf['apiurl'] : ''), $params,
                (isset($conf['key']) ? $conf['key'] : ''),
                (isset($conf['ext1']) ? $conf['ext1'] : '')
            );
        } catch (\Throwable $e) {
            $trace = [
                'api_url' => self::apiRoot((isset($conf['apiurl']) ? $conf['apiurl'] : '')) . (self::isV2((isset($conf['payType']) ? $conf['payType'] : '')) ? '/api/pay/create' : '/mapi.php'),
                'request_body' => json_encode(self::maskFormForLog($params), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'response_body' => '',
                'elapsed_ms' => 0,
                'ok' => 0,
                'error_msg' => $e->getMessage(),
            ];
            self::writeCallLog($conf, $out, $trace, $e->getMessage());
            return ['code' => -1, 'msg' => $e->getMessage()];
        }
        self::writeCallLog($conf, $out, $trace, $err);
        if ($err || !$result) {
            return [
                'code' => -1,
                'msg' => $err ?: '统一下单失败',
                'data' => [
                    'version' => $version,
                    'mode' => 'async',
                    'type' => $type,
                    'money' => $moneyStr,
                    'out_trade_no' => $out,
                    'api_url' => (isset($trace['api_url']) ? $trace['api_url'] : ''),
                    'elapsed_ms' => (isset($trace['elapsed_ms']) ? $trace['elapsed_ms'] : 0),
                    'response' => (isset($trace['response_body']) ? $trace['response_body'] : ''),
                ],
            ];
        }
        list($qr, $payUrl, $useUrl) = self::resolvePayOutcome((isset($conf['ext2']) ? $conf['ext2'] : ''), $result);
        return [
            'code' => 1,
            'msg' => '下单成功',
            'data' => [
                'version' => $version,
                'mode' => 'async',
                'type' => $type,
                'money' => trim((string) ((isset($result['money']) ? $result['money'] : ''))) !== '' ? $result['money'] : $moneyStr,
                'out_trade_no' => $out,
                'trade_no' => (isset($result['trade_no']) ? $result['trade_no'] : ''),
                'qrcode' => $qr,
                'payurl' => $payUrl,
                'prefer_payurl' => $useUrl ? 1 : 0,
                'content' => (isset($result['content']) ? $result['content'] : ''),
                'api_url' => (isset($trace['api_url']) ? $trace['api_url'] : ''),
                'elapsed_ms' => (isset($trace['elapsed_ms']) ? $trace['elapsed_ms'] : 0),
            ],
        ];
    }

    public static function queryV1OrderPaid($apiurl, $pid, $key, $outTradeNo, $expectMoney)
    {
        $url = self::apiRoot($apiurl) . '/api.php?act=order';
        $post = [
            'pid' => $pid,
            'key' => $key,
            'out_trade_no' => $outTradeNo,
        ];
        $raw = self::httpPost($url, $post);
        $arr = json_decode((string) $raw, true);
        if (!is_array($arr)) {
            return [false, $raw === '' ? '回源查单失败（无响应）' : '回源查单失败', ['raw' => mb_substr((string) $raw, 0, 2000)]];
        }
        $data = $arr;
        if (isset($arr['data']) && is_array($arr['data'])) {
            $data = array_merge($arr, $arr['data']);
        }
        unset($data['key'], $data['keys']);
        if ((string) ((isset($data['code']) ? $data['code'] : '')) !== '1' || (string) ((isset($data['status']) ? $data['status'] : '')) !== '1') {
            return [false, '回源查单未支付', $data];
        }
        $got = isset($data['money']) ? (float) $data['money'] : null;
        if ((float) $expectMoney > 0 && $got !== null && abs($got - (float) $expectMoney) > 0.01) {
            return [false, '回源查单金额不符', $data];
        }
        return [true, '', $data];
    }

    public static function launch($Order, $order_no, $PayName, $notify_url, $return_url)
    {
        global $conf, $DB;
        $notify_url = self::rewritePublicUrl($notify_url);
        $return_url = self::rewritePublicUrl($return_url);
        $type = (string) ((isset($Order['data']['pay']) ? $Order['data']['pay'] : ''));
        if (!in_array($type, ['alipay', 'wxpay', 'qqpay'], true)) {
            dies(-1, '支付方式不可用');
        }
        $ch = null;
        if (!empty($conf['pay_id'])) {
            $ch = $DB->get('payment_interface', '*', ['id' => (int) $conf['pay_id']]);
        }
        if ($ch && !self::methodEnabled($ch, $type)) {
            dies(-1, '支付方式不可用');
        }
        if ($ch && !self::isEpay((isset($ch['payType']) ? $ch['payType'] : ''))) {
            dies(-1, '仅支持易支付V1 / 易支付V2');
        }
        $money = sprintf('%.2f', round((float) ((isset($Order['price']) ? $Order['price'] : 0)), 2));
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $PayName)));
        if ($name === '') {
            $name = '订单';
        }
        if (function_exists('mb_substr')) {
            $name = mb_substr($name, 0, 127, 'UTF-8');
        } else {
            $name = substr($name, 0, 127);
        }
        $pid = trim((string) ((isset($conf['partner']) ? $conf['partner'] : '')));
        $params = [
            'pid' => $pid,
            'type' => $type,
            'notify_url' => $notify_url,
            'return_url' => $return_url,
            'out_trade_no' => (string) $order_no,
            'name' => $name,
            'money' => $money,
        ];
        if (!self::isV2((isset($conf['payType']) ? $conf['payType'] : ''))) {
            $site = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ((isset($conf['title']) ? $conf['title'] : '')))));
            $params['sitename'] = $site !== '' ? $site : '商城';
        }
        $mode = self::normalizePayMode((isset($conf['payType']) ? $conf['payType'] : ''), (isset($conf['pay_mode']) ? $conf['pay_mode'] : ''));
        $kind = (strpos($notify_url, 'onlineRecharge') !== false) ? 'recharge' : 'order';
        $success = self::successUrl($kind);

        if ($mode === 'sync' && self::isV2($conf['payType'])) {
            $action = self::apiRoot($conf['apiurl']) . '/api/pay/submit';
            $t0 = microtime(true);
            try {
                list($html, $signed) = self::buildPayHtml($params, $action, $conf['ext1']);
            } catch (\Throwable $e) {
                self::writeCallLog($conf, $order_no, self::syncFormTrace($action, $params, '', $t0, 0, $e->getMessage()), $e->getMessage());
                dies(-1, $e->getMessage());
            }
            self::writeCallLog($conf, $order_no, self::syncFormTrace($action, $signed, $html, $t0, 1, ''), '');
            echo $html;
            exit;
        }

        $params['clientip'] = self::clientIp();
        $params['device'] = 'pc';
        try {
            list($result, $trace, $err) = self::createMapiPayment(
                $conf['payType'], $conf['apiurl'], $params,
                (isset($conf['key']) ? $conf['key'] : ''),
                (isset($conf['ext1']) ? $conf['ext1'] : '')
            );
        } catch (\Throwable $e) {
            $trace = [
                'api_url' => self::apiRoot((isset($conf['apiurl']) ? $conf['apiurl'] : '')) . (self::isV2((isset($conf['payType']) ? $conf['payType'] : '')) ? '/api/pay/create' : '/mapi.php'),
                'request_body' => json_encode(self::maskFormForLog($params), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'response_body' => '',
                'elapsed_ms' => 0,
                'ok' => 0,
                'error_msg' => $e->getMessage(),
            ];
            self::writeCallLog($conf, $order_no, $trace, $e->getMessage());
            dies(-1, $e->getMessage());
        }
        self::writeCallLog($conf, $order_no, $trace, $err);
        if ($err || !$result) {
            dies(-1, $err ?: '统一下单失败');
        }
        list($qr, $payUrl, $useUrl) = self::resolvePayOutcome((isset($conf['ext2']) ? $conf['ext2'] : ''), $result);
        if ($qr === null && $payUrl === null) {
            dies(-1, '未返回付款码或链接');
        }
        if ($useUrl) {
            header('Location: ' . $payUrl);
            exit;
        }
        $displayMoney = trim((string) ((isset($result['money']) ? $result['money'] : ''))) !== '' ? $result['money'] : $money;
        echo self::buildScanPayHtml($qr, $displayMoney, (isset($result['content']) ? $result['content'] : ''), $type, $order_no, $kind, $success);
        exit;
    }

    public static function buildPayHtml($params, $action, $privateKey)
    {
        unset($params['sitename']);
        $params['timestamp'] = time() . '';
        $params['sign'] = self::signRsa($params, $privateKey);
        $params['sign_type'] = 'RSA';
        $actionH = htmlspecialchars($action, ENT_QUOTES, 'UTF-8');
        $html = '<!doctype html><html><head><meta charset="utf-8"><title>正在跳转</title></head><body>';
        $html .= '<form id="dopay" action="' . $actionH . '" method="post" accept-charset="UTF-8">';
        foreach ($params as $k => $v) {
            $html .= '<input type="hidden" name="' . htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '"/>';
        }
        $html .= '<input type="submit" value="正在跳转"></form><script>document.getElementById("dopay").submit();</script></body></html>';
        return [$html, $params];
    }

    public static function buildScanPayHtml($qr, $money, $content, $type, $outTradeNo, $kind, $successUrl)
    {
        $theme = [
            'alipay' => ['#1677ff', '请使用支付宝扫一扫'],
            'wxpay' => ['#07c160', '请使用微信扫一扫'],
            'qqpay' => ['#12b7f5', '请使用QQ扫一扫'],
        ];
        $color = (isset($theme[$type][0]) ? $theme[$type][0] : '#1677ff');
        $tip = (isset($theme[$type][1]) ? $theme[$type][1] : '请扫码支付');
        $qrEnc = rawurlencode($qr);
        $qrImg = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . $qrEnc;
        $pollType = $kind === 'recharge' ? '2' : '1';
        $msgType = 'epay_pay_return';
        $moneyH = htmlspecialchars((string) $money, ENT_QUOTES);
        $contentH = htmlspecialchars((string) $content, ENT_QUOTES);
        $successH = htmlspecialchars($successUrl, ENT_QUOTES);
        $noH = htmlspecialchars($outTradeNo, ENT_QUOTES);
        $qrH = htmlspecialchars($qr, ENT_QUOTES);
        $contentBlock = $contentH !== '' ? '<p class="hint">' . $contentH . '</p>' : '';
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>扫码支付</title>
<style>body{margin:0;font-family:sans-serif;background:#f4f5f7;color:#111827} .box{max-width:420px;margin:40px auto;background:#fff;border-radius:12px;padding:24px;text-align:center}
h1{font-size:18px;margin:0 0 8px} .amt{font-size:28px;font-weight:700;color:' . $color . ';margin:8px 0 16px} img{width:220px;height:220px} .hint{color:#6b7280;font-size:13px} a{color:' . $color . '}</style></head>
<body><div class="box"><h1>' . htmlspecialchars($tip, ENT_QUOTES) . '</h1>
<div class="amt">￥' . $moneyH . '</div>
<img src="' . htmlspecialchars($qrImg, ENT_QUOTES) . '" alt="qr">
' . $contentBlock . '
<p class="hint">订单号 ' . $noH . '</p>
<p class="hint" id="st">等待支付…</p>
<p><a href="' . $successH . '">前往页面</a></p>
<p class="hint" style="word-break:break-all">' . $qrH . '</p></div>
<script>
var n=0,max=60;
function ping(){
  n++;
  if(n>max){document.getElementById("st").innerText="仍未到账，请稍后刷新查询";return;}
  var fd=new FormData(); fd.append("out_trade_no","' . $noH . '"); fd.append("type","' . $pollType . '");
  fetch("/api.php?act=getPay",{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){
    if(j && j.code==1){
      try{ if(window.opener) window.opener.postMessage({type:"' . $msgType . '",status:"paid"},"*"); }catch(e){}
      location.href="' . $successH . '";
      return;
    }
    setTimeout(ping,3000);
  }).catch(function(){ setTimeout(ping,3000); });
}
setTimeout(ping,3000);
</script></body></html>';
    }

    private static function jsonLog($data)
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function syncFormTrace($action, $params, $responseBody, $t0, $ok, $err)
    {
        return [
            'api_url' => (string) $action,
            'request_body' => self::jsonLog(self::maskFormForLog($params)),
            'response_body' => (string) $responseBody,
            'elapsed_ms' => (int) round((microtime(true) - $t0) * 1000),
            'ok' => (int) $ok,
            'error_msg' => (string) $err,
        ];
    }

    public static function writeCallLog($conf, $outTradeNo, $trace, $err)
    {
        global $DB;
        if (!$DB) {
            return;
        }
        try {
            $DB->insert('payment_api_call_log', [
                'version' => self::isV2((isset($conf['payType']) ? $conf['payType'] : '')) ? 'v2' : 'v1',
                'pay_id' => (int) ((isset($conf['pay_id']) ? $conf['pay_id'] : 0)),
                'pay_type' => (string) ((isset($conf['payType']) ? $conf['payType'] : '')),
                'out_trade_no' => (string) $outTradeNo,
                'api_url' => (string) ((isset($trace['api_url']) ? $trace['api_url'] : '')),
                'request_body' => mb_substr((string) ((isset($trace['request_body']) ? $trace['request_body'] : '')), 0, 65000),
                'response_body' => mb_substr((string) ((isset($trace['response_body']) ? $trace['response_body'] : '')), 0, 65000),
                'ok' => (int) ((isset($trace['ok']) ? $trace['ok'] : 0)),
                'error_msg' => mb_substr((string) (isset($trace['error_msg']) ? $trace['error_msg'] : (isset($err) ? $err : '')), 0, 500),
                'elapsed_ms' => (int) ((isset($trace['elapsed_ms']) ? $trace['elapsed_ms'] : 0)),
                'client_ip' => self::clientIp(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('payment_api_call_log insert: ' . $e->getMessage());
        }
    }

    public static function writeCallbackLog($fields)
    {
        global $DB;
        if (!$DB) {
            return;
        }
        try {
            $DB->insert('payment_callback_log', [
                'callback_type' => (string) ((isset($fields['callback_type']) ? $fields['callback_type'] : 'async')),
                'pay_id' => (int) ((isset($fields['pay_id']) ? $fields['pay_id'] : 0)),
                'pay_type' => (string) ((isset($fields['pay_type']) ? $fields['pay_type'] : '')),
                'pay_name' => (string) ((isset($fields['pay_name']) ? $fields['pay_name'] : '')),
                'out_trade_no' => (string) ((isset($fields['out_trade_no']) ? $fields['out_trade_no'] : '')),
                'request_body' => mb_substr((string) ((isset($fields['request_body']) ? $fields['request_body'] : '')), 0, 65000),
                'verify_ok' => (int) ((isset($fields['verify_ok']) ? $fields['verify_ok'] : 0)),
                'error_msg' => mb_substr((string) ((isset($fields['error_msg']) ? $fields['error_msg'] : '')), 0, 500),
                'client_ip' => (string) ((isset($fields['client_ip']) ? $fields['client_ip'] : self)::clientIp()),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
        }
    }

    public static function mergeCallbackParams($Data)
    {
        $all = array_merge((isset($_GET) ? $_GET : []), (isset($_POST) ? $_POST : []));
        if (is_array($Data)) {
            $all = array_merge($all, $Data);
        }
        unset($all['act']);
        return $all;
    }

    public static function tradeOk($Data)
    {
        $s = '';
        if (isset($Data['trade_status'])) {
            $s = (string)$Data['trade_status'];
        } elseif (isset($Data['tradeStatus'])) {
            $s = (string)$Data['tradeStatus'];
        }
        $s = strtoupper($s);
        if ($s === '') {
            return true;
        }
        return in_array($s, ['TRADE_SUCCESS', 'TRADE_FINISHED', 'SUCCESS', 'PAY_SUCCESS'], true);
    }

    public static function amountOk($expect, $got)
    {
        if ($got === null || $got === '') {
            return true;
        }
        return abs((float) $expect - (float) $got) <= 0.01;
    }

    public static function verifyIncoming($PayRes, $Data)
    {
        self::applyChannel($PayRes);
        global $conf;
        if (self::isV2((isset($PayRes['payType']) ? $PayRes['payType'] : ''))) {
            try {
                if (!self::verifyRsa($Data, $conf['key'])) {
                    return [false, 'RSA验签失败'];
                }
            } catch (\Throwable $e) {
                return [false, $e->getMessage()];
            }
            return [true, ''];
        }
        if (!self::verifyMd5($Data, $conf['key'])) {
            return [false, 'MD5验签失败'];
        }
        list($ok, $msg) = self::queryV1OrderPaid($conf['apiurl'], $conf['partner'], $conf['key'], (isset($Data['out_trade_no']) ? $Data['out_trade_no'] : ''), (isset($Data['money']) ? $Data['money'] : 0));
        if (!$ok) {
            return [false, $msg];
        }
        return [true, ''];
    }

    public static function finalizeOrder($outTradeNo, $extra = [])
    {
        global $DB;
        $r = $DB->update('order', ['status' => 1, 'code' => 0], ['out_trade_no' => $outTradeNo, 'status' => 0]);
        return $r && $r->rowCount() === 1;
    }

    public static function finalizeRecharge($outTradeNo)
    {
        global $DB;
        $r = $DB->update('pay_money', ['code' => 1], ['out_trade_no' => $outTradeNo, 'code' => 0]);
        return $r && $r->rowCount() === 1;
    }

    /**
     * @param string $biz order|recharge
     * @param string $callbackType async|sync
     * @return array{ok:bool,won:bool,already:bool,msg:string,data:array,channel:array|null}
     */
    public static function processCallback($biz, $callbackType, $Data)
    {
        global $DB;
        $Data = self::mergeCallbackParams($Data);
        $out = (string) ((isset($Data['out_trade_no']) ? $Data['out_trade_no'] : ''));
        $log = [
            'callback_type' => $callbackType,
            'out_trade_no' => $out,
            'request_body' => json_encode($Data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'client_ip' => self::clientIp(),
            'verify_ok' => 0,
            'error_msg' => '',
            'pay_id' => 0,
            'pay_type' => '',
            'pay_name' => '',
        ];
        $finish = function ($ok, $msg, $won, $already, $channel, $row) use (&$log) {
            $log['verify_ok'] = $ok ? 1 : 0;
            $log['error_msg'] = $msg;
            if ($channel) {
                $log['pay_id'] = (int) ((isset($channel['id']) ? $channel['id'] : 0));
                $log['pay_type'] = (string) ((isset($channel['payType']) ? $channel['payType'] : ''));
                $log['pay_name'] = (string) ((isset($channel['payType']) ? $channel['payType'] : ''));
            }
            self::writeCallbackLog($log);
            return ['ok' => $ok, 'won' => $won, 'already' => $already, 'msg' => $msg, 'data' => $Data, 'channel' => $channel, 'row' => $row];
        };
        if ($out === '') {
            return $finish(false, '缺少订单号', false, false, null, null);
        }
        if ($biz === 'recharge') {
            $row = $DB->get('pay_money', '*', ['out_trade_no' => $out]);
            $statusPaid = $row && (int) $row['code'] === 1;
        } else {
            $row = $DB->get('order', '*', ['out_trade_no' => $out]);
            $statusPaid = $row && (int) $row['status'] === 1;
        }
        if (!$row) {
            return $finish(false, '订单不存在', false, false, null, null);
        }
        $channel = $DB->get('payment_interface', '*', ['id' => $row['pid']]);
        if (!$channel) {
            return $finish(false, '支付方式不存在', false, false, null, $row);
        }
        if ($statusPaid) {
            return $finish(true, '订单已支付', false, true, $channel, $row);
        }
        if (!self::isEpay((isset($channel['payType']) ? $channel['payType'] : ''))) {
            return $finish(false, '仅支持易支付V1 / 易支付V2', false, false, $channel, $row);
        }
        list($vok, $verr) = self::verifyIncoming($channel, $Data);
        if (!$vok) {
            return $finish(false, $verr, false, false, $channel, $row);
        }
        if (!self::tradeOk($Data)) {
            return $finish(false, '支付状态未成功', false, false, $channel, $row);
        }
        $expect = $biz === 'recharge' ? $row['money'] : $row['price'];
        if (!self::amountOk($expect, (isset($Data['money']) ? $Data['money'] : null))) {
            return $finish(false, '金额不符', false, false, $channel, $row);
        }
        $won = $biz === 'recharge' ? self::finalizeRecharge($out) : self::finalizeOrder($out);
        if (!$won) {
            return $finish(true, '订单已支付', false, true, $channel, $row);
        }
        return $finish(true, '入账成功', true, false, $channel, $row);
    }

    public static function httpPost($url, $fields)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: */*',
            'Accept-Language: zh-CN,zh;q=0.8',
            'Connection: close',
            'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        $resp = curl_exec($ch);
        curl_close($ch);
        return $resp === false ? '' : $resp;
    }
}
