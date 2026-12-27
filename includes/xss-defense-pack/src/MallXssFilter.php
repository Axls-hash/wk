<?php
if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 从晴玖商城 includes/fun.core.php 抽出的原始 XSS / 注入过滤函数。
 * 行为与源站保持一致（含 htmlspecialchars 默认 ENT_COMPAT、数组层可能重复 addslashes）。
 */

if (!function_exists('xss_pack_saddslashes')) {
    function xss_pack_saddslashes($string)
    {
        if (is_array($string)) {
            foreach ($string as $key => $val) {
                $string[$key] = xss_pack_saddslashes($val);
            }
        } else {
            $string = addslashes((string) $string);
        }
        return $string;
    }
}

if (!function_exists('xss_pack_security_filtering')) {
    function xss_pack_security_filtering($str_string)
    {
        if (is_array($str_string)) {
            foreach ($str_string as $k => $v) {
                $str_string[$k] = xss_pack_security_filtering($v);
            }
            return $str_string;
        }
        if (!is_string($str_string)) {
            return $str_string;
        }

        $_arr_dangerRegs = [
            "/on(afterprint|beforeprint|beforeunload|error|haschange|load|message|offline|online|pagehide|pageshow|popstate|redo|resize|storage|undo|unload|blur|change|contextmenu|focus|formchange|forminput|input|invalid|reset|select|submit|keydown|keypress|keyup|click|dblclick|drag|dragend|dragenter|dragleave|dragover|dragstart|drop|mousedown|mousemove|mouseout|mouseover|mouseup|mousewheel|scroll|abort|canplay|canplaythrough|durationchange|emptied|ended|error|loadeddata|loadedmetadata|loadstart|pause|play|playing|progress|ratechange|readystatechange|seeked|seeking|stalled|suspend|timeupdate|volumechange|waiting)\s*=\s*(\"|')?\S*(\"|')?/i",
            "/\w+\s*=\s*(\"|')?(java|vb)script:\S*(\"|')?/i",
            '/(document|location)\s*\.\s*\S*/i',
            '/(eval|alert|prompt|msgbox)\s*\(.*\)/i',
            '/expression\s*:\s*\S*/i',
            '/show\s+(databases|tables|index|columns)/i',
            '/create\s+(database|table|(unique\s+)?index|view|procedure|proc)/i',
            '/alter\s+(database|table)/i',
            '/drop\s+(database|table|index|view|column)/i',
            '/backup\s+(database|log)/i',
            '/truncate\s+table/i',
            '/replace\s+view/i',
            '/(add|change)\s+column/i',
            '/(select|insert|update|delete)\s+\S*\s+from/i',
            '/insert\s+into/i',
            '/load_file\s*\(.*\)/i',
            "/(outfile|infile)\s+(\"|')?\S*(\"|')/i",
            "/<(\\/?)(script|i?frame|bgsound|applet|embed|blink|i?layer|style|base|html|body|title|link|meta|object|\\?|\\%)([^>]*?)>/isU",
            '/(<[^>]*)on[a-zA-Z]+\s*=([^>]*>)/isU',
            "/(select|insert|delete\'|\/\*|\.\.\/|\.\/|union|into|load_file|outfile|dump)/is"
        ];

        $_str_return = $str_string;
        foreach ($_arr_dangerRegs as $_value) {
            $_str_return = preg_replace($_value, '', $_str_return);
        }
        return $_str_return;
    }
}

if (!function_exists('xss_pack_daddslashes')) {
    function xss_pack_daddslashes($string)
    {
        if (is_array($string)) {
            foreach ($string as $key => $val) {
                $val = xss_pack_security_filtering($val);
                $string[$key] = xss_pack_daddslashes($val);
                $string[$key] = xss_pack_saddslashes($string[$key]);
                if (($key == 'file' || (is_string($key) && strstr($key, 'imageData')) || (is_string($key) && strstr($key, 'VideoData'))) && is_array($val) && !empty($val['tmp_name'])) {
                    $string[$key]['tmp_name'] = xss_pack_security_filtering($val['tmp_name']);
                }
            }
        } else {
            $string = htmlspecialchars((string) $string);
            $string = xss_pack_saddslashes($string);
        }
        return $string;
    }
}
