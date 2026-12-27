<?php

namespace Medoo\DB;

if (!defined('IN_APP')) { http_response_code(403); exit; }
require_once __DIR__ . '/Medoo.php';

use DB;
use Medoo\Medoo;

class SQL
{
    /**
     * @var bool|array
     * 防止数据库重复打开
     */
    private static $NewData = false;


    public static function DB()
    {
        if (self::$NewData) {
            return self::$NewData;
        }
        global $dbconfig;
        include($_SERVER['DOCUMENT_ROOT'] . '/admin/config.inc.php');
        self::$NewData = new Medoo([
            'prefix' => 'sky_',
            'database_type' => 'mysql',
            'charset' => 'utf8mb4',
            'port' => (int)$dbconfig['port'],
            'database_name' => $dbconfig['dbname'],
            'server' => $dbconfig['host'],
            'username' => $dbconfig['user'],
            'password' => $dbconfig['pwd'],
            'command' => ["SET time_zone = '+08:00'"],
        ]);
        return self::$NewData;
    }
}
