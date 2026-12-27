<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 请求转发 工厂模式
 * 统一处理各种业务请求，并分发到对应的第三方处理器
 */
class Router
{
    function __construct()
    {
        //动态引入doce目录下所有插件
        $doceDir = $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/doce/';
        if (is_dir($doceDir)) {
            $files = scandir($doceDir);
            foreach ($files as $file) {
                if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
                    include_once $doceDir . $file;
                }
            }
        }
    }
    /**
     * 获取处理器配置信息
     * @param string $source 数据源标识
     * @return array|false 返回处理器配置信息或false
     */
    private static function getProcessorConfig($source)
    {
        global $DB;

        // 从数据库获取处理器配置
        $config = $DB->get('processors', '*', ['source' => $source, 'status' => 1]);

        if (!$config) {
            // 如果数据库中没有，尝试从配置文件获取
            $configFile = $_SERVER['DOCUMENT_ROOT'] . '/config/processors.php';
            if (file_exists($configFile)) {
                $processors = include $configFile;
                return isset($processors[$source]) ? $processors[$source] : false;
            }
            return false;
        }

        return $config;
    }

    /**
     * 请求分发主方法
     * @param array $data 请求数据
     * @return mixed 返回处理结果
     */
    public static function distribute($data)
    {
        // 验证必要参数
        if (empty($data['source'])) {
            return [
                'code' => -1,
                'msg' => '缺少数据源参数'
            ];
        }

        if (empty($data['action'])) {
            return [
                'code' => -1,
                'msg' => '缺少操作参数'
            ];
        }

        // 获取处理器配置
        $processorConfig = self::getProcessorConfig($data['source']);
        if (!$processorConfig) {
            return [
                'code' => -1,
                'msg' => '未找到对应的处理器配置：' . $data['source']
            ];
        }

        // 构建处理器文件路径
        $processorPath = $_SERVER['DOCUMENT_ROOT'] . '/processors/' . $processorConfig['class_name'] . '.php';

        // 检查处理器文件是否存在
        if (!file_exists($processorPath)) {
            return [
                'code' => -1,
                'msg' => '处理器文件不存在：' . $processorConfig['class_name'] . '.php'
            ];
        }

        // 引入处理器文件
        require_once $processorPath;

        // 构建类名（支持命名空间）
        $className = isset($processorConfig['namespace'])
            ? $processorConfig['namespace'] . '\\' . $processorConfig['class_name']
            : $processorConfig['class_name'];

        // 检查类是否存在
        if (!class_exists($className)) {
            return [
                'code' => -1,
                'msg' => '处理器类不存在：' . $className
            ];
        }

        // 检查是否实现了必要的接口方法
        if (!method_exists($className, 'process')) {
            return [
                'code' => -1,
                'msg' => '处理器类缺少 process 方法：' . $className
            ];
        }

        // 检查具体的操作方法是否存在
        if (!method_exists($className, $data['action'])) {
            return [
                'code' => -1,
                'msg' => '处理器类不支持该操作：' . $data['action']
            ];
        }

        try {
            // 实例化处理器并调用处理方法
            $processor = new $className($processorConfig);
            return $processor->process($data);
        } catch (Exception $e) {
            return [
                'code' => -1,
                'msg' => '处理器执行异常：' . $e->getMessage()
            ];
        }
    }

    /**
     * 通用接口调用方法 - 下单
     * @param array $data 下单数据
     * @return mixed
     */
    public static function placeOrder($data)
    {
        $data['action'] = 'placeOrder';
        return self::distribute($data);
    }

    /**
     * 通用接口调用方法 - 查单
     * @param array $data 查单数据
     * @return mixed
     */
    public static function queryOrder($data)
    {
        $data['action'] = 'queryOrder';
        return self::distribute($data);
    }

    /**
     * 通用接口调用方法 - 补单
     * @param array $data 补单数据
     * @return mixed
     */
    public static function supplementOrder($data)
    {
        $data['action'] = 'supplementOrder';
        return self::distribute($data);
    }

    /**
     * 通用接口调用方法 - 获取商品列表
     * @param array $data 请求数据
     * @return mixed
     */
    public static function getProductList($data)
    {
        $data['action'] = 'getProductList';
        return self::distribute($data);
    }

    /**
     * 通用接口调用方法 - 获取课程列表
     * @param array $data 请求数据
     * @return mixed
     */
    public static function getCourseList($data)
    {
        $data['action'] = 'getCourseList';
        return self::distribute($data);
    }

    /**
     * 记录日志
     * @param string $message 日志消息
     * @param array $data 相关数据
     * @param string $level 日志级别
     */
    private static function log($message, $data = [], $level = 'INFO')
    {
        global $DB;

        $logData = [
            'message' => $message,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'level' => $level,
            'addtime' => date('Y-m-d H:i:s'),
            'ip' => userip()
        ];

        $DB->insert('router_logs', $logData);
    }

    /**
     * 获取可用的处理器列表
     * @return array
     */
    public static function getAvailableProcessors()
    {
        global $DB;

        $processors = $DB->select('processors', '*', ['status' => 1]);
        return $processors ?: [];
    }

    /**
     * 验证处理器健康状态
     * @param string $source 数据源标识
     * @return array
     */
    public static function checkProcessorHealth($source)
    {
        $healthData = [
            'source' => $source,
            'action' => 'healthCheck'
        ];

        return self::distribute($healthData);
    }

    /**
     * 调用管理后台对接功能
     * @param array $data 请求数据，包含处理器类名和控制器参数
     * @param array $source 货源详情（可选）
     * @param array $dataSo 提交按钮详情（可选）
     * @return mixed 返回处理结果
     */
    public static function callAdminOrigin($data, $source = [], $dataSo = [])
    {
        // 验证必要参数
        if (empty($data['processor'])) {
            return [
                'code' => -1,
                'msg' => '缺少处理器类名参数'
            ];
        }

        if (empty($data['controller'])) {
            return [
                'code' => -1,
                'msg' => '缺少控制器参数'
            ];
        }

        // 获取处理器类名
        $processorClass = $data['processor'];

        // 检查类是否已经加载（构造函数中已经自动加载了所有插件）
        if (!class_exists($processorClass)) {
            return [
                'code' => -1,
                'msg' => '处理器类不存在：' . $processorClass
            ];
        }

        // 检查是否有AdminOrigin方法
        if (!method_exists($processorClass, 'AdminOrigin')) {
            return [
                'code' => -1,
                'msg' => '处理器类缺少 AdminOrigin 方法：' . $processorClass
            ];
        }

        try {
            // 调用静态方法AdminOrigin
            $result = call_user_func([$processorClass, 'AdminOrigin'], $data, $source, $dataSo);

            // 记录调用日志
            self::log('AdminOrigin调用成功', [
                'processor' => $processorClass,
                'controller' => $data['controller'],
                'result_code' => (isset($result['code']) ? $result['code'] : 'unknown')
            ]);

            return $result;
        } catch (Exception $e) {
            // 记录错误日志
            self::log('AdminOrigin调用失败', [
                'processor' => $processorClass,
                'controller' => $data['controller'],
                'error' => $e->getMessage()
            ], 'ERROR');

            return [
                'code' => -1,
                'msg' => '处理器执行异常：' . $e->getMessage()
            ];
        }
    }

    /**
     * 获取可对接货源列表
     * @return array
     */
    public static function getDoceProviders()
    {
        $doceDir = $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/doce/';
        $providers = [];

        if (!is_dir($doceDir)) {
            return [
                'code' => -1,
                'msg' => 'doce目录不存在',
                'data' => []
            ];
        }

        $files = scandir($doceDir);
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
                $fileName = pathinfo($file, PATHINFO_FILENAME);
                $filePath = $doceDir . $file;

                try {
                    // 包含文件
                    include_once $filePath;

                    // 构建类名
                    $className = $fileName;

                    // 检查类是否存在并且有Config静态属性
                    if (class_exists($className)) {
                        $reflection = new ReflectionClass($className);

                        if ($reflection->hasProperty('Config') && $reflection->getProperty('Config')->isStatic()) {
                            $config = $className::$Config;

                            // 将文件名添加到配置中
                            $config['filename'] = $fileName;
                            $config['file'] = $file;
                            $config['class'] = $className;

                            $providers[] = $config;
                        }
                    }
                } catch (Exception $e) {
                    // 记录错误但继续处理其他文件
                    self::log('加载对接文件失败: ' . $file . ' - ' . $e->getMessage());
                    continue;
                }
            }
        }

        return [
            'code' => 1,
            'msg' => '获取可对接货源列表成功',
            'data' => $providers,
            'count' => count($providers)
        ];
    }

    /**
     * 便捷方法：调用erjiu处理器的AdminOrigin
     * @param array $data 请求数据
     * @param array $source 货源详情（可选）
     * @param array $dataSo 提交按钮详情（可选）
     * @return mixed
     */
    public static function callErjiuAdmin($data, $source = [], $dataSo = [])
    {
        return self::callAdminOrigin($data, $source, $dataSo);
    }
}
