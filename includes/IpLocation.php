<?php
if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/ip2region/Searcher.class.php';

/**
 * 本地 ip2region 归属地（ipdata/ip2region_v4.xdb、ip2region_v6.xdb）
 */
class IpLocation
{
    /** @var \ip2region\xdb\Searcher[] */
    private static $searchers = [];
    /** @var string[] */
    private static $vectorIndex = [];

    public static function lookup($ip)
    {
        $ip = self::normalize($ip);
        if ($ip === '') {
            return false;
        }

        $ver = strpos($ip, ':') !== false ? 6 : 4;
        $searcher = self::searcher($ver);
        if (!$searcher) {
            return false;
        }

        try {
            $raw = $searcher->search($ip);
        } catch (Exception $e) {
            return false;
        }

        $text = self::format($raw);
        return $text === '' ? false : $text;
    }

    private static function normalize($ip)
    {
        $ip = trim((string) $ip);
        if ($ip === '') {
            return '';
        }
        if (stripos($ip, '::ffff:') === 0) {
            $mapped = substr($ip, 7);
            if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $mapped;
            }
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return '';
        }
        return $ip;
    }

    private static function searcher($ver)
    {
        if (isset(self::$searchers[$ver])) {
            return self::$searchers[$ver];
        }

        $file = dirname(__DIR__) . '/ipdata/ip2region_v' . $ver . '.xdb';
        if (!is_file($file) || !is_readable($file)) {
            return null;
        }

        $version = $ver === 6
            ? \ip2region\xdb\IPv6::default()
            : \ip2region\xdb\IPv4::default();

        try {
            if (!isset(self::$vectorIndex[$ver])) {
                $vIndex = \ip2region\xdb\Util::loadVectorIndexFromFile($file);
                self::$vectorIndex[$ver] = $vIndex !== null ? $vIndex : '';
            }
            $vIndex = self::$vectorIndex[$ver];
            if ($vIndex !== '') {
                $searcher = \ip2region\xdb\Searcher::newWithVectorIndex($version, $file, $vIndex);
            } else {
                $searcher = \ip2region\xdb\Searcher::newWithFileOnly($version, $file);
            }
        } catch (Exception $e) {
            return null;
        }

        self::$searchers[$ver] = $searcher;
        return $searcher;
    }

    private static function format($raw)
    {
        if (!is_string($raw) || $raw === '') {
            return '';
        }
        $parts = explode('|', $raw);
        $out = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '' || $part === '0') {
                continue;
            }
            if (!in_array($part, $out, true)) {
                $out[] = $part;
            }
        }
        return implode(' ', $out);
    }
}
