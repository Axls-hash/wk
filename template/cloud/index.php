<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
global $conf, $ViewData;

class CloudRSAAuthClient
{
    private $serverUrl;
    private $publicKey;

    /**
     * 格式化授权密钥为PEM格式
     */
    private function formatPublicKey($publicKeyBase64)
    {
        if (strpos($publicKeyBase64, '-----BEGIN PUBLIC KEY-----') !== false) {
            return $publicKeyBase64;
        }

        $publicKeyFormatted = chunk_split($publicKeyBase64, 64, "\n");
        return "-----BEGIN PUBLIC KEY-----\n" . $publicKeyFormatted . "-----END PUBLIC KEY-----";
    }

    /**
     * 构造函数
     * @param string $publicKey 服务端提供的授权密钥
     */
    public function __construct($publicKey)
    {
        $this->serverUrl = rtrim(getModel(), '/');
        $this->publicKey = $publicKey;
    }

    /**
     * 使用授权密钥加密数据（智能填充模式）
     * 优先使用OAEP填充模式，失败后自动尝试PKCS1填充模式以确保兼容性
     */
    private function encryptWithPublicKey($data)
    {
        $formattedPublicKey = $this->formatPublicKey($this->publicKey);

        $publicKey = openssl_pkey_get_public($formattedPublicKey);
        if (!$publicKey) {
            throw new Exception('无效的授权密钥格式: ' . openssl_error_string());
        }

        $encrypted = '';
        $lastError = '';

        // 使用PKCS1填充模式（与Java服务端兼容）
        // 注意：PHP的OAEP实现使用SHA-1，而Java服务端使用SHA-256，不兼容
        $pkcs1Result = openssl_public_encrypt($data, $encrypted, $publicKey, OPENSSL_PKCS1_PADDING);
        if ($pkcs1Result) {
            error_log("[RSA客户端] PKCS1模式加密成功，数据长度: " . strlen($data));
            return base64_encode($encrypted);
        }

        $lastError = 'PKCS1模式失败: ' . openssl_error_string();
        error_log("[RSA客户端] PKCS1模式加密失败: " . openssl_error_string());

        // 加密失败，抛出异常
        throw new Exception('加密失败: ' . $lastError);
    }

    /**
     * 使用授权密钥验证签名
     */
    private function verifySignature($data, $signature)
    {
        $formattedPublicKey = $this->formatPublicKey($this->publicKey);

        $publicKey = openssl_pkey_get_public($formattedPublicKey);
        if (!$publicKey) {
            return false;
        }

        $decodedSignature = base64_decode($signature);
        return openssl_verify($data, $decodedSignature, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * 生成当前时间戳（毫秒）
     * @return int 当前时间戳（毫秒）
     */
    private function getCurrentTimestamp()
    {
        return intval(microtime(true) * 1000);
    }

    /**
     * 验证服务端签名
     * @param string $data 原始数据（JSON字符串）
     * @param string $signature Base64编码的签名
     * @param string $publicKey 服务端授权密钥
     * @return bool 验证结果
     */
    private function verifyServerSignature($data, $signature, $publicKey)
    {
        $formattedKey = $this->formatPublicKey($publicKey);
        $publicKeyResource = openssl_pkey_get_public($formattedKey);
        if (!$publicKeyResource) {
            return false;
        }

        $decodedSignature = base64_decode($signature);
        return openssl_verify($data, $decodedSignature, $publicKeyResource, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * 模拟Java Gson的JSON序列化方式
     * @param array $data 数据数组
     * @return string JSON字符串
     */
    private function toJsonLikeGson($data)
    {
        // 使用与Java Gson相同的序列化选项
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * 执行授权验证
     */
    public function verifyAuth($domain, $pid)
    {
        try {
            $timestamp = $this->getCurrentTimestamp();
            $requestData = json_encode([
                'domain' => $domain,
                'pid' => $pid,
                'timestamp' => $timestamp
            ]);

            $encryptedData = $this->encryptWithPublicKey($requestData);

            $postData = [
                'encryptedData' => $encryptedData,
                'timestamp' => $timestamp,
                'domain' => $domain,
                'pid' => $pid,
                'publicKey' => $this->publicKey
            ];

            $response = $this->sendHttpRequest('/users/shouquan/rsa-auth-encrypted', $postData);
            $result = json_decode($response, true);
            if (!$result) {
                throw new Exception('响应解析失败');
            }

            if ($result['code'] != 1) {
                throw new Exception($result['msg']);
            }

            // 检查响应结构
            if (!isset($result['data']) || !isset($result['data']['data']) || !isset($result['data']['signature'])) {
                throw new Exception('响应格式错误：缺少必要字段');
            }

            $authResponseData = $result['data']['data'];
            $signature = $result['data']['signature'];
            $responseJson = $this->toJsonLikeGson($authResponseData);
            $isValid = $this->verifyServerSignature($responseJson, $signature, $this->publicKey);
            if (!$isValid) {
                throw new Exception('服务端签名验证失败');
            }

            return $result;
        } catch (Exception $e) {
            return [
                'code' => -1,
                'msg' => '授权验证失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 发送HTTP请求
     * @param string $endpoint API端点
     * @param array $data 请求数据
     * @param array $headers 额外的请求头
     * @return string 响应内容
     * @throws Exception
     */
    private function sendHttpRequest($endpoint, $data = [], $headers = [])
    {
        $url = $this->serverUrl . $endpoint;
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER => array_merge([
                'Content-Type: application/x-www-form-urlencoded',
                'User-Agent: RSA-Auth-Client/1.0'
            ], $headers)
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception('HTTP请求失败: ' . $error);
        }

        if ($httpCode !== 200) {
            throw new Exception('HTTP请求失败，状态码: ' . $httpCode);
        }

        return $response;
    }
}


function aesEncrypt($data, $key, $iv)
{
    $encrypted = base64_encode(openssl_encrypt($data, "AES-128-CBC", $key, OPENSSL_RAW_DATA, $iv));

    return ($encrypted);
}
function getApp($type = 1, $req = 1)
{
    return sq($type);
}

function Curl3($url, $post = 0, $Header = [], $referer = 0, $cookie = 0, $header = 0, $ua = 0, $nobaody = 0)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    // 性能优化：设置合理的超时时间
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);  // 连接超时10秒
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);          // 总超时30秒（从60秒优化到30秒）

    // DNS缓存优化（减少DNS查询时间）
    curl_setopt($ch, CURLOPT_DNS_CACHE_TIMEOUT, 300);  // DNS缓存5分钟

    // 启用TCP快速重用（提升性能）
    curl_setopt($ch, CURLOPT_FORBID_REUSE, false);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, false);

    $httpheader[] = 'Accept: */*';
    $httpheader[] = 'Accept-Encoding: gzip,deflate,sdch';
    $httpheader[] = 'Accept-Language: zh-CN,zh;q=0.8';
    $httpheader[] = 'Connection: keep-alive';  // 改为keep-alive，复用连接
    if ($post) {
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, (is_array($post) ? http_build_query($post) : $post));
    }
    if (count($Header) >= 1) {
        foreach ($Header as $key => $val) {
            $httpheader[] = $key . ': ' . $val;
        }
    }
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $httpheader);
    if ($header) {
        curl_setopt($ch, CURLOPT_HEADER, TRUE);
    }
    if ($cookie) {
        curl_setopt($ch, CURLOPT_COOKIE, $cookie);
    }
    if ($referer) {
        curl_setopt($ch, CURLOPT_REFERER, $referer);
    }
    if ($ua) {
        curl_setopt($ch, CURLOPT_USERAGENT, $ua);
    } else {
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/55.0.2883.87 Safari/537.36');
    }
    global $conf;
    if ($conf['PMIPState'] == 1) {
        curl_setopt($ch, CURLOPT_PROXY, $conf['PMIP']);
        curl_setopt($ch, CURLOPT_PROXYPORT, $conf['PMIPPort']);
    }
    if ($nobaody) {
        curl_setopt($ch, CURLOPT_NOBODY, 1);
    }
    // 移除 CURLOPT_ENCODING 避免触发 Transfer-Encoding chunked 导致防火墙拦截
    // curl_setopt($ch, CURLOPT_ENCODING, 'gzip');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $ret = curl_exec($ch);
    curl_close($ch);
    return $ret;
}
function xiaochu_de($string, $skey = 'xiaochuyun')
{
    $strArr = str_split(str_replace(array('O0O0O', 'o000o', 'oo00o'), array('=', '+', '/'), $string), 2);
    $strCount = count($strArr);
    foreach (str_split($skey) as $key => $value) {
        $key <= $strCount && isset($strArr[$key]) && @$strArr[$key][1] === $value && $strArr[$key] = $strArr[$key][0];
    }
    return base64_decode(join('', $strArr));
}
function xiaochu_en($string, $skey = 'xiaochuyun')
{
    $strArr = str_split(base64_encode($string));
    $strCount = count($strArr);
    foreach (str_split($skey) as $key => $value) {
        $key < $strCount && $strArr[$key] .= $value;
    }
    return str_replace(array('=', '+', '/'), array('O0O0O', 'o000o', 'oo00o'), join('', $strArr));
}

function logs($Data = null, $type = 1, $Url = "/config.php", $s = 1, $pass)
{
    if ($s == 1) {
        $path = dirname(__FILE__);
        $path = $path . $Url;
    } else {
        $path = $Url;
    }
    $json_string = "";
    //读取文件
    if ($type == 1) {
        $json_string = file_get_contents($path);
        $json_string = json_decode(xiaochu_de($json_string, $pass), true); //获得解码后的字符串

    } else {
        $Data = xiaochu_en($Data, $pass); //获得加密后的字符串
        $myfile = fopen($path, "w");
        fwrite($myfile, $Data);
        fclose($myfile);
        $json_string = "1";
    }
    return $json_string;
}

function sq($type = 1)
{
    $paths = "/" . md5(xiaochu_en(getDomain() . '_sqDate', md5(getDomain()))) . '.php';
    $d = logs(1, 1, $paths, 1, md5("Aa20020828"));
    $currentDate = date('Y-m-d h:i:s');
    $anotherDate = $d['date'];
    $currentTimestamp = strtotime($currentDate);
    $anotherTimestamp = strtotime($anotherDate);
    $diff = ($anotherTimestamp - $currentTimestamp);
    if ($diff > 0) {
        return ['code' => 1, 'data' => ['endtime' => date('Y-m-d H:i:s', strtotime('+1 day', strtotime($currentDate)))]];
    }

    $File = file_get_contents($_SERVER['DOCUMENT_ROOT'] . "/template/cloud/" . md5("config") . ".php");
    $File = json_decode($File, true);

    $publicKey = $File['publicKey'][getDomain()];
    if (empty($publicKey)) {
        show_msg("错误", "域名【" . getDomain() . "】未配置授权密钥，请联系管理员！");
        die;
    }


    $Client = new CloudRSAAuthClient($publicKey);
    $Res = $Client->verifyAuth(getDomain(), 85);
    if ($Res['code'] != 1) {
        if ($type == 1) {
            dies(-1, $Res['msg']);
        } else {
            return ['code' => -1, 'msg' => $Res['msg']];
        }
    }
    $d['date'] = date('Y-m-d H:i:s', strtotime('+7 day', strtotime(date('Y-m-d H:i:s'))));
    logs(json_encode($d), 0, $paths, 1, md5("Aa20020828"));
    return ['code' => 1, 'data' => ['endtime' => $d['date']]];
}

function generateRandomThreeDigitNumber()
{
    $randomNumber = mt_rand(100, 999);
    return $randomNumber;
}

/**
 * 获取一级域名或完整IP地址
 * @param string $host 要处理的域名或IP地址，不传则获取当前域名
 * @return string 返回一级域名或完整IP地址
 */
function getDomain($host = '')
{
    // 如果未传入域名，则获取当前域名
    if (empty($host)) {
        $host = $_SERVER['HTTP_HOST'];
    }

    // 去除可能存在的端口号
    $host = preg_replace('/:\d+$/', '', $host);

    // 检查是否是IP地址
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return $host; // 如果是IP地址，直接返回
    }

    // 获取域名的各个部分
    $parts = explode('.', $host);
    $count = count($parts);

    // 处理不同情况的域名
    if ($count >= 2) {
        // 特殊处理特定的二级域名，如 .co.uk, .com.cn 等
        $special_domains = [
            'com.cn',
            'net.cn',
            'org.cn',
            'gov.cn',
            'edu.cn',
            'co.uk',
            'org.uk',
            'ac.uk',
            'gov.uk',
            'co.jp',
            'or.jp',
            'ne.jp'
        ];

        $last_two = $parts[$count - 2] . '.' . $parts[$count - 1];

        if (in_array($last_two, $special_domains) && $count >= 3) {
            return $parts[$count - 3] . '.' . $last_two;
        } else {
            return $parts[$count - 2] . '.' . $parts[$count - 1];
        }
    }

    // 如果域名格式不符合预期，返回原始值
    return $host;
}

function setAuto()
{
    $Res = getApp(2);
    if ($Res['code'] == -1) {
        setcookie("a1234b3161b4fbfdfb96dd576b65bbea", "", time() + 3600 * 12 * 1, '/');
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            dies(-1, $Res['msg']);
        } else {
            show_msg("温馨提示", $Res['msg']);
            die;
        }
    } else {
        $string = aesEncrypt($Res['data']['endtime'] . '_' . md5(generateRandomThreeDigitNumber()), '7a3qxc2ud6dpm5lz', 'h6zsnzbw08y73k36');
        setcookie("a1234b3161b4fbfdfb96dd576b65bbea", $string, time() + 3600 * 12 * 1, '/');
    }
}

setAuto();

if ($ViewData['cloud'] == 1) {
    $url = "/template/cloud/static/1.8.6.css";
} else {
    $url = "https://assets.ithxs.com/jingjian/1.8.6.css";
}
unset($ViewData['publicKey']);
if (!isset($ViewData['personal_center'])) {
    $ViewData['personal_center'] = '1';
}

if ($ViewData['image']) {
    $ViewData['image'] = explode("\n", $ViewData['image']);
    $ViewData['image'] = array_map(function ($item) {
        return explode("||", $item);
    }, $ViewData['image']);
} else {
    $ViewData['image'] = [];
}

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <script>
        var coverSupport = 'CSS' in window && typeof CSS.supports === 'function' && (CSS.supports('top: env(a)') ||
            CSS.supports('top: constant(a)'))
        document.write(
            '<meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0' +
            (coverSupport ? ', viewport-fit=cover' : '') + '" />')
        sessionStorage.setItem('jingjian_cloud', '<?= json_encode($ViewData, JSON_UNESCAPED_UNICODE) ?>')
    </script>
    <link rel=stylesheet href="<?= $url ?>">
</head>

<body>
    <div id="app">

    </div>
    <script src="/template/cloud/static/js/chunk-vendors.d735dd2a.js"></script>
    <script src="/template/cloud/static/js/index.b5fd6fa7.js"></script>
    <?= $conf['script'] ?>

</body>

</html>