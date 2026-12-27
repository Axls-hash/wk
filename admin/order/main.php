<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }

class Order
{
    public static function tongbuFun()
    {
        //远程下载
        $SetPath = $_SERVER['DOCUMENT_ROOT'] . '/temp/tongbu.zip';
        $downloadResult = self::downloadFileWithValidation("https://assets.ithxs.com/jingjian/plugin/plugin.zip?v=" . time(), $SetPath);
        if ($downloadResult['code'] !== 1) {
            dies(-1, $downloadResult['msg']);
        }

        //获取压缩文件中多少文件
        $zip = new ZipArchive();
        $zip->open($SetPath);
        $count = $zip->numFiles;
        $zip->close();

        // 创建临时解压目录
        $tempExtractDir = $_SERVER['DOCUMENT_ROOT'] . '/temp/temp_extract_' . time() . '_' . mt_rand(1000, 9999);
        $targetDir = $_SERVER['DOCUMENT_ROOT'] . '/includes/plugin/doce';

        //解压到临时目录
        $result = self::extractArchive($SetPath, $tempExtractDir);
        if ($result['code'] !== 1) {
            dies(-1, $result['msg']);
        }

        // 移动文件到目标目录（会检测并删除已存在的文件）
        $moveResult = self::moveExtractedFiles($tempExtractDir, $targetDir);

        // 清理临时目录
        self::removeDirectory($tempExtractDir);

        if ($moveResult['code'] == 1) {
            dies(1, "同步成功，此次同步{$count}个文件！");
        } else {
            dies(-1, $moveResult['msg']);
        }
    }
    public static function downloadFileWithValidation($url, $savePath)
    {
        try {
            // 首先获取远程文件信息
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);

            $headers = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentLength = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
            curl_close($ch);

            if ($httpCode !== 200) {
                return ['code' => 0, 'msg' => "远程文件不可访问，HTTP状态码: {$httpCode}"];
            }

            if ($contentLength <= 0) {
                return ['code' => 0, 'msg' => "无法获取远程文件大小"];
            }

            // 下载文件
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 300); // 5分钟超时
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

            $data = curl_exec($ch);
            $downloadedSize = curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
            $error = curl_error($ch);
            curl_close($ch);

            if ($data === false) {
                return ['code' => 0, 'msg' => "下载失败: {$error}"];
            }

            // 验证下载的数据大小
            $actualSize = strlen($data);
            $downloadedSizeInt = (int) $downloadedSize;
            $contentLengthInt = (int) $contentLength;

            if ($actualSize !== $downloadedSizeInt) {
                return ['code' => 0, 'msg' => "下载数据大小不一致: 实际={$actualSize}, 报告={$downloadedSizeInt} (原始={$downloadedSize})"];
            }

            if ($contentLengthInt > 0 && abs($actualSize - $contentLengthInt) > 1024) { // 允许1KB的误差
                return ['code' => 0, 'msg' => "下载文件大小与预期不符: 实际={$actualSize}, 预期={$contentLengthInt}"];
            }

            // 验证ZIP文件头
            if (strlen($data) < 4 || substr($data, 0, 2) !== 'PK') {
                return ['code' => 0, 'msg' => "下载的文件不是有效的ZIP格式"];
            }

            // 写入文件
            if (file_put_contents($savePath, $data) === false) {
                return ['code' => 0, 'msg' => "无法写入文件: {$savePath}"];
            }

            // 验证写入的文件
            $writtenSize = filesize($savePath);
            if ($writtenSize !== $actualSize) {
                @unlink($savePath);
                return ['code' => 0, 'msg' => "文件写入不完整: 写入={$writtenSize}, 预期={$actualSize}"];
            }

            return [
                'code' => 1,
                'msg' => "下载成功，文件大小: {$writtenSize} 字节",
                'path' => $savePath
            ];
        } catch (\Exception $e) {
            return ['code' => 0, 'msg' => '下载异常: ' . $e->getMessage()];
        }
    }

    public static function moveExtractedFiles($sourceDir, $targetDir)
    {
        try {
            if (!is_dir($sourceDir)) {
                return ['code' => -1, 'msg' => '源目录不存在'];
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($sourceDir, 4096),
                1
            );

            $movedFiles = 0;
            $errors = [];

            foreach ($iterator as $item) {
                $sourcePath = $item->getPathname();
                $relativePath = substr($sourcePath, strlen($sourceDir) + 1);
                $targetPath = $targetDir . '/' . $relativePath;

                if ($item->isDir()) {
                    if (!is_dir($targetPath)) {
                        if (!mkdir($targetPath, 0755, true)) {
                            $errors[] = "无法创建目录：{$targetPath}";
                            continue;
                        }
                        // 设置目录权限和所有者
                        self::setFilePermissions($targetPath);
                    }
                } else {
                    $targetDirPath = dirname($targetPath);
                    if (!is_dir($targetDirPath)) {
                        if (!mkdir($targetDirPath, 0755, true)) {
                            $errors[] = "无法创建目录：{$targetDirPath}";
                            continue;
                        }
                        // 设置目录权限和所有者
                        self::setFilePermissions($targetDirPath);
                    }

                    // 如果目标文件已存在，先强制删除它
                    // 这样新文件会以当前进程用户创建，避免权限问题
                    if (file_exists($targetPath)) {
                        $isWindows = (strtoupper(substr(php_uname('s'), 0, 3)) === 'WIN');

                        // 尝试正常删除
                        if (!@unlink($targetPath)) {
                            // 如果删除失败（可能是权限问题），在Linux上使用sudo强制删除
                            if (!$isWindows && function_exists('shell_exec')) {
                                $escapedPath = escapeshellarg($targetPath);
                                @shell_exec("sudo rm -f {$escapedPath} 2>&1");
                            }
                        }
                    }

                    if (copy($sourcePath, $targetPath)) {
                        $movedFiles++;
                        // 设置文件权限和所有者
                        self::setFilePermissions($targetPath);
                    } else {
                        $errors[] = "无法复制文件：{$sourcePath} 到 {$targetPath}";
                    }
                }
            }

            if (count($errors) > 0) {
                return [
                    'code' => 0,
                    'msg' => "部分文件移动失败。成功移动：{$movedFiles} 个文件。错误：" . implode('; ', array_slice($errors, 0, 5))
                ];
            }

            return [
                'code' => 1,
                'msg' => "成功移动 {$movedFiles} 个文件"
            ];
        } catch (\Exception $e) {
            return [
                'code' => -1,
                'msg' => "移动文件时发生异常：" . $e->getMessage()
            ];
        }
    }

    /**
     * 设置文件或目录的权限和所有者
     * 
     * @param string $filePath 文件或目录路径
     */
    private static function setFilePermissions($filePath)
    {
        $isWindows = (strtoupper(substr(php_uname('s'), 0, 3)) === 'WIN');

        // 设置权限为0755
        @chmod($filePath, $isWindows ? 0777 : 0755);

        // 在Linux系统上设置所有者和组
        if (!$isWindows) {
            self::setFileOwnership($filePath);
        }
    }

    /**
     * 设置文件或目录的所有者和组为www用户
     * 
     * @param string $filePath 文件或目录路径
     */
    private static function setFileOwnership($filePath)
    {
        // 尝试使用常见的Web服务器用户名
        $webUsers = ['www-data', 'www', 'apache', 'nginx', 'nobody', 'http', 'httpd'];
        $webGroups = ['www-data', 'www', 'apache', 'nginx', 'nobody', 'http', 'httpd'];

        $currentUser = '';
        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $pw = posix_getpwuid(posix_geteuid());
            if (is_array($pw) && isset($pw['name'])) {
                $currentUser = $pw['name'];
            }
        }

        // 尝试设置用户所有者
        if (function_exists('chown') && function_exists('posix_getpwnam')) {
            foreach ($webUsers as $webUser) {
                if ($currentUser === $webUser) {
                    break; // 已经是Web服务器用户，无需更改
                }

                try {
                    // 检查用户是否存在
                    if (posix_getpwnam($webUser)) {
                        if (@chown($filePath, $webUser)) {
                            error_log("Successfully changed owner to {$webUser} for: {$filePath}");
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    error_log("Warning: Could not change file owner to {$webUser} for {$filePath}: " . $e->getMessage());
                    continue;
                }
            }
        }

        // 尝试设置组所有者
        if (function_exists('chgrp') && function_exists('posix_getgrnam')) {
            foreach ($webGroups as $webGroup) {
                try {
                    // 检查组是否存在
                    if (posix_getgrnam($webGroup)) {
                        if (@chgrp($filePath, $webGroup)) {
                            error_log("Successfully changed group to {$webGroup} for: {$filePath}");
                            break;
                        }
                    }
                } catch (\Exception $e) {
                    error_log("Warning: Could not change file group to {$webGroup} for {$filePath}: " . $e->getMessage());
                    continue;
                }
            }
        }
    }
    public static function removeDirectory($dir)
    {
        if (!is_dir($dir)) {
            return true;
        }

        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, 4096),
                2
            );

            foreach ($iterator as $file) {
                if ($file->isDir()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }

            return rmdir($dir);
        } catch (\Exception $e) {
            return false;
        }
    }
    public static function addUrl($Data)
    {
        test(['url|e'], '', $Data);
        global $DB;

        unset($Data['act']);
        if (empty($Data['id'])) {
            if (is_auth()) {
                $Count = $DB->count('url', '*');
                if ($Count >= 1) {
                    dies(-1, "普通版只能添加一条货源！超出的会自动删除！");
                }
            }
            $Res = $DB->insert('url', $Data);
            if ($Res) {
                dies(1, "保存成功");
            }
            dies(-1, "保存失败");
        } else {
            $id = $Data['id'];
            unset($Data['id'], $Data['cach']);
            $Res = $DB->update('url', $Data, ['id' => $id]);
            if ($Res) {
                dies(1, "修改成功");
            }
            dies(-1, "修改失败");
        }
    }
    public static function getUrl($Data)
    {
        global $time_start, $DB;

        if (is_auth()) {
            $Resp = $DB->select('url', '*');
            if (count($Resp) >= 1) {
                unset($Resp[0]);
                $ids = array_column($Resp, 'id');
                $DB->delete('url', ['id' => $ids]);
            }
        }

        //获取当前时间
        $Res = $DB->select('url', '*');
        $time_end = microtime(true);
        $time = ($time_end - $time_start) * 1000;

        //获取是否存在缓存
        foreach ($Res as $k => $v) {
            if (!empty(fileSession::getUserCache($v['class_name'] . 'GoodsList_' . $v['id'], 2))) {
                $Res[$k]['cach'] = 1;
            } else {
                $Res[$k]['cach'] = 0;
            }
        }
        dier(['code' => 1, 'data' => $Res, 'da' => $time]);
    }
    public static function delGoods($Data)
    {
        global $DB;
        test(['id|e'], '', $Data);
        $Res = $DB->delete('goods', ['id' => $Data['id']]);
        if ($Res) {
            dier(['code' => 1, 'msg' => '删除成功！']);
        } else {
            dier(['code' => -1, 'msg' => '删除失败！']);
        }
    }
    public static function addGoods($Data)
    {
        global $DB;
        test(['name|e', 'price|e', 'cid|e'], '', $Data);
        unset($Data['act']);
        if (empty($Data['id']) || !isset($Data['id'])) {


            if ($Data['deliver'] == 1) {
                $Rq = ['kid' => $Data['kid']];
                $Rq['aid'] = $Data['aid'];
                $count = $DB->select('goods', '*', $Rq);
                if (count($count) > 0) {
                    dies(-1, "商品 [ $Data[name] ] 已经存在！");
                }
            }


            if (!empty($Data['state'])) {
                unset($Data['state']);
            }

            $DB->insert('goods', [
                'price' => $Data['price'],
                'name' => $Data['name'],
                'docs' => (isset($Data['docs']) ? $Data['docs'] : ''),
                'kid' => $Data['kid'],
                'sort' => $Data['sort'],
                'aid' => $Data['aid'],
                'code' => 1,
                'cid' => $Data['cid'],
                'deliver' => $Data['deliver'],
                'discounts' => $Data['discounts'],
                'jj' => $Data['jj'] > 0 ? 1 : 0,
                'sd' => $Data['sd'] > 0 ? 1 : 0,
                'state' => $Data['state'],
                'state_price' => $Data['state_price'],
                'image' => $Data['image'],
                'price_list[JSON]' => (isset($Data['price_list']) ? $Data['price_list'] : []),
                'input' => $Data['input'],
                'extend[JSON]' => $Data['extend']
            ]);
            $id = $DB->id();
            if ($id) {
                dies(1, "新增成功");
            }
            dies(-1, "新增失败，原因：" . $DB->error()[2]);
        } else {
            $id = $Data['id'];
            unset($Data['id'], $Data['url']);
            $DB->update('goods', [
                'price' => $Data['price'],
                'name' => $Data['name'],
                'docs' => $Data['docs'],
                'kid' => $Data['kid'],
                'sort' => $Data['sort'],
                'deliver' => $Data['deliver'],
                'aid' => $Data['aid'],
                'cid' => $Data['cid'],
                'code' => $Data['code'],
                'discounts' => $Data['discounts'],
                'sd' => $Data['sd'] > 0 ? 1 : 0,
                'jj' => $Data['jj'] > 0 ? 1 : 0,
                'state' => $Data['state'],
                'state_price' => $Data['state_price'],
                'image' => $Data['image'],
                'price_list[JSON]' => (isset($Data['price_list']) ? $Data['price_list'] : []),
                'input' => $Data['input'],
                'extend[JSON]' => $Data['extend']
            ], ['id' => $id]);
            dies(1, "修改成功");
        }
    }
    public static function getGoods($Data)
    {
        global $conf, $DB;

        $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);

        $SQL2 = [];
        $SQL = [];
        if (!empty($Data['cid'])) {
            $SQL2['cid'] = $Data['cid'];
            $SQL['cid'] = $Data['cid'];
        }
        if (!empty($Data['type'])) {
            switch ($Data['type']) {
                case 1:
                    $SQL2['code'] = 1;
                    $SQL['code'] = 1;
                    break;
                case 2:
                    $SQL2['code[!]'] = 1;
                    $SQL['code[!]'] = 1;
                    break;
                case 3:
                    $SQL2['jj'] = 1;
                    $SQL['jj'] = 1;
                    break;
                case 4:
                    $SQL2['jj[!]'] = 1;
                    $SQL['jj[!]'] = 1;
                    break;
            }
        }

        if (!empty($Data['name'])) {
            $SQL2['name[~]'] = $Data['name'];
            $SQL['name[~]'] = $Data['name'];
        }
        $SQL['ORDER'] = ['sort' => $conf['sort']];
        $SQL['LIMIT'] = [$Data['page'], (int) $Data['size']];

        $Con = $DB->select('goods', '*', $SQL);

        $ConUrl = $DB->select('url', '*');
        $list = array();
        foreach ($Con as $k) {
            $Class = $DB->get('class', '*', ['cid' => $k['cid']]);
            if (!$Class) {
                $Class['name'] = "未绑定分类";
            }
            $Hy = [];
            foreach ($ConUrl as $k2) {
                if ($k['aid'] == $k2['id']) {
                    $Hy = $k2;
                }
            }

            $k['price_list'] = (isset($k['price_list']) ? $k['price_list'] : '[]');

            $k['price_list'] = json_decode($k['price_list'], true);


            $k['cname'] = $Class['name'];
            if ($k['aid'] == $Hy['id']) {
                $k['url'] = $Hy['url'];
                $list[] = $k;
            } else {
                $k['url'] = '未绑定';
                $list[] = $k;
            }
        }
        dier(['code' => 1, 'data' => $list, 'count' => $DB->count('goods', $SQL2)]);
    }
    public static function getWebData($Data)
    {
        global $DB;
        $type = isset($Data['type']) ? (int) $Data['type'] : 1; // 默认查询当天

        $today = date('Y-m-d');
        $firstDayOfWeek = date('Y-m-d', strtotime('this week'));
        $firstDayOfMonth = date('Y-m-d', strtotime('first day of this month'));

        // 修复季度日期计算逻辑
        $currentMonth = (int) date('n'); // 当前月份（1-12）
        $currentYear = (int) date('Y');

        // 计算当前季度的第一个月（1、4、7、10月）
        $quarterStartMonth = floor(($currentMonth - 1) / 3) * 3 + 1;
        $firstDayOfQuarter = date('Y-m-d', mktime(0, 0, 0, $quarterStartMonth, 1, $currentYear));

        // 使用mktime明确计算年度开始和结束日期，避免strtotime的不确定性
        $firstDayOfYear = date('Y-m-d', mktime(0, 0, 0, 1, 1, $currentYear));
        $lastDayOfYear = date('Y-m-d', mktime(0, 0, 0, 12, 31, $currentYear));

        $startDate = $today;
        $endDate = $today;

        switch ($type) {
            case 1: // 当天
                $startDate = $today;
                $endDate = $today;
                break;
            case 2: // 本周
                $startDate = $firstDayOfWeek;
                $endDate = date('Y-m-d', strtotime('next sunday'));
                break;
            case 3: // 本月
                $startDate = $firstDayOfMonth;
                $endDate = date('Y-m-d', strtotime('last day of this month'));
                break;
            case 4: // 本季
                $startDate = $firstDayOfQuarter;
                // 计算季度结束月份（每季度3个月）
                $quarterEndMonth = $quarterStartMonth + 2;
                // 计算季度最后一天：下个月的第0天就是当月最后一天
                $endDate = date('Y-m-d', mktime(0, 0, 0, $quarterEndMonth + 1, 0, $currentYear));
                break;
            case 5: // 本年
                $startDate = $firstDayOfYear;
                $endDate = $lastDayOfYear;
                break;
            default:
                dies(-1, "无效的时间类型");
                break;
        }
        $startDate = $startDate . ' 00:00:00';
        $endDate = $endDate . ' 23:59:59';

        // 查询指定时间段的销售额和订单条数（按日期分组）
        $query = "SELECT DATE(addtime) AS order_date, SUM(price) AS total_sales, COUNT(id) AS total_orders FROM sky_order WHERE status = 1 AND addtime BETWEEN '$startDate' AND '$endDate' GROUP BY DATE(addtime) ORDER BY order_date";

        try {
            $result = $DB->query($query)->fetchAll(2);
            if ($result === false) {
                throw new \Exception("订单查询失败: " . implode(', ', $DB->errorInfo()));
            }
        } catch (\PDOException $e) {
            dier(['code' => -1, 'msg' => '订单数据查询失败: ' . $e->getMessage()]);
        } catch (\Exception $e) {
            dier(['code' => -1, 'msg' => '订单查询异常: ' . $e->getMessage()]);
        }

        // 查询指定时间段的充值余额（按日期分组）
        $rechargeQuery = "SELECT DATE(addtime) AS order_date, SUM(money) AS total_recharge FROM sky_pay_money WHERE code = 1 AND addtime BETWEEN '$startDate' AND '$endDate' GROUP BY DATE(addtime) ORDER BY order_date";

        try {
            $rechargeResult = $DB->query($rechargeQuery)->fetchAll(2);
            if ($rechargeResult === false) {
                throw new \Exception("充值查询失败: " . implode(', ', $DB->errorInfo()));
            }
        } catch (\PDOException $e) {
            dier(['code' => -1, 'msg' => '充值数据查询失败: ' . $e->getMessage()]);
        } catch (\Exception $e) {
            dier(['code' => -1, 'msg' => '充值查询异常: ' . $e->getMessage()]);
        }
        // 创建充值数据索引
        $rechargeIndex = [];
        foreach ($rechargeResult as $row) {
            $rechargeIndex[$row['order_date']] = $row['total_recharge'];
        }

        // 填充缺失的日期
        $filledResult = [];
        $currentDate = new DateTime(substr($startDate, 0, 10));
        $endDateObj = new DateTime(substr($endDate, 0, 10));

        while ($currentDate <= $endDateObj) {
            $dateStr = $currentDate->format('Y-m-d');
            $found = false;
            foreach ($result as $row) {
                if ($row['order_date'] === $dateStr) {
                    $row['total_recharge'] = isset($rechargeIndex[$dateStr]) ? $rechargeIndex[$dateStr] : 0;
                    $filledResult[] = $row;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $filledResult[] = [
                    'order_date' => $dateStr,
                    'total_sales' => 0,
                    'total_orders' => 0,
                    'total_recharge' => isset($rechargeIndex[$dateStr]) ? $rechargeIndex[$dateStr] : 0
                ];
            }
            $currentDate->modify('+1 day');
        }

        // 查询指定时间段的总销售额和总订单数
        $query2 = "SELECT SUM(price) AS total_sales, COUNT(id) AS total_orders FROM sky_order WHERE status = 1 AND addtime BETWEEN '$startDate' AND '$endDate'";

        $Rest = $DB->query($query2)->fetch(2);

        // 查询指定时间段的总充值金额
        $rechargeQuery2 = "SELECT SUM(money) AS total_recharge FROM sky_pay_money WHERE code = 1 AND addtime BETWEEN '$startDate' AND '$endDate'";

        $rechargeRest = $DB->query($rechargeQuery2)->fetch(2);

        // 优化用户注册统计查询：使用日期范围查询替代模糊匹配，提高准确性和性能
        // 先批量查询所有用户注册记录，按日期分组
        $signQuery = "SELECT DATE(addtime) AS sign_date, COUNT(id) AS total_sign 
                      FROM sky_user_log 
                      WHERE ext1 IN ('下级注册', '邀请码注册', '用户注册') 
                      AND addtime BETWEEN '{$startDate}' AND '{$endDate}' 
                      GROUP BY DATE(addtime)";

        try {
            $signResult = $DB->query($signQuery)->fetchAll(2);
            if ($signResult === false) {
                throw new \Exception("用户注册统计查询失败: " . implode(', ', $DB->errorInfo()));
            }
        } catch (\PDOException $e) {
            // 如果查询失败，使用原有方式作为降级方案
            $signResult = [];
        } catch (\Exception $e) {
            $signResult = [];
        }

        // 创建用户注册数据索引
        $signIndex = [];
        foreach ($signResult as $row) {
            $signIndex[$row['sign_date']] = $row['total_sign'];
        }

        foreach ($filledResult as $k => $v) {
            $filledResult[$k]['total_sales'] = round($filledResult[$k]['total_sales'], 2);
            $filledResult[$k]['total_recharge'] = round($filledResult[$k]['total_recharge'], 2);
            // 从索引中获取用户注册统计，如果没有则默认为0
            $filledResult[$k]['total_sign'] = isset($signIndex[$v['order_date']]) ? (int)$signIndex[$v['order_date']] : 0;
        }


        // 返回结果数组
        return [
            'total_sales' => isset($Rest['total_sales']) ? round($Rest['total_sales'], 2) : 0,
            'total_orders' => (isset($Rest['total_orders']) ? $Rest['total_orders'] : 0),
            'total_recharge' => isset($rechargeRest['total_recharge']) ? round($rechargeRest['total_recharge'], 2) : 0,
            'data' => $filledResult,
            'web' => self::getWeb(),
            'date_range' => [
                'start' => $startDate,
                'end' => $endDate,
                'type' => $type,
            ]
        ];
    }
    //获取网站基本信息
    private static function getWeb()
    {
        global $DB;
        $server = $_SERVER['SERVER_SOFTWARE'];
        // 获取PHP版本
        $php_version = phpversion();
        // 获取操作系统信息
        $os = php_uname();
        // 获取服务器IP
        $ip = $_SERVER['SERVER_ADDR'];

        // 获取服务器端口
        $port = $_SERVER['SERVER_PORT'];
        return [
            'server' => $server,
            'php_version' => $php_version,
            'os' => $os,
            'port' => $port,
            'vs' => version(),
            'ip' => userip()
        ];
    }
    public static function getYh($Data)
    {
        test(['qq|e', 'type|e'], '', $Data);
        $Data['page'] = 1;
        $Data['size'] = 1000;
        $Res = Curl2("https://sq.api.ithxs.com/yh-user/get", ['type' => $Data['type'], 'qq' => $Data['qq']]);
        if (empty($Res))
            dies(-1, "云端链接失败");
        $Res = json_decode($Res, true);
        if ($Res['code'] == 1) {
            for ($i = 0; $i < count($Res['data']['data']); $i++) {
                unset($Res['data']['data'][$i]['lxr']);
                if (count($Res['data']['data'][$i]['image']) > 0) {
                    $Res['data']['data'][$i]['image'] = json_decode($Res['data']['data'][$i]['image'], true);
                }
            }
        }
        dier($Res);
    }

    public static function extractArchive($archivePath, $extractPath)
    {
        // 压缩包必须在 temp 目录内（升级包下载落点）
        $safeArchive = function_exists('adminSafeTempPath') ? adminSafeTempPath($archivePath) : false;
        if ($safeArchive === false) {
            // 允许已是绝对路径且在 temp 下的调用方传入
            return ['code' => -1, 'msg' => '压缩文件路径非法，仅允许 temp 目录'];
        }
        $archivePath = $safeArchive;

        // 检查文件是否存在
        if (!file_exists($archivePath)) {
            return ['code' => -1, 'msg' => '压缩文件不存在: ' . $archivePath];
        }

        // 检查文件大小
        $fileSize = filesize($archivePath);
        if ($fileSize === false || $fileSize === 0) {
            return ['code' => -1, 'msg' => '压缩文件为空或无法读取文件大小'];
        }

        // 检查ZipArchive扩展
        if (!class_exists('ZipArchive')) {
            return [
                'code' => -1,
                'msg' => 'PHP ZipArchive扩展未安装，请联系服务器管理员安装php-zip扩展'
            ];
        }

        // 检查文件是否为有效的ZIP格式
        if (!file_operations::isValidZip($archivePath)) {
            return [
                'code' => -1,
                'msg' => '文件不是有效的ZIP格式，请检查文件是否损坏'
            ];
        }

        // 检查目标目录权限
        $parentDir = dirname($extractPath);
        if (!is_writable($parentDir)) {
            return [
                'code' => -1,
                'msg' => '目标目录没有写入权限: ' . $parentDir
            ];
        }

        try {
            $result = file_operations::zipExtract($archivePath, $extractPath);

            if ($result !== true) {
                // 获取更详细的错误信息
                $errorMsg = '解压失败';

                // 尝试获取具体的错误原因
                if (!class_exists('ZipArchive')) {
                    $errorMsg = 'ZipArchive类不可用';
                } elseif (!is_readable($archivePath)) {
                    $errorMsg = '压缩文件不可读';
                } elseif (!is_writable($parentDir)) {
                    $errorMsg = '目标目录不可写';
                } else {
                    $errorMsg = '解压过程失败，可能是文件损坏或格式不正确';
                }

                return [
                    'code' => -1,
                    'msg' => $errorMsg . ' (文件: ' . basename($archivePath) . ')'
                ];
            }

            // 验证解压结果
            if (!is_dir($extractPath)) {
                return [
                    'code' => -1,
                    'msg' => '解压完成但目标目录不存在'
                ];
            }

            $extractedFiles = scandir($extractPath);
            if (count($extractedFiles) <= 2) {
                return [
                    'code' => -1,
                    'msg' => '解压完成但目标目录为空，可能是ZIP文件内容有问题'
                ];
            }
        } catch (\Throwable $th) {
            return [
                'code' => -1,
                'msg' => '解压过程中发生异常: ' . $th->getMessage()
            ];
        }
        //删除安装包
        @unlink($archivePath);

        return [
            'code' => 1,
            'msg' => '解压成功，共解压 ' . (count(scandir($extractPath)) - 2) . ' 个文件/目录'
        ];
    }

    public static function delUrl($Data)
    {
        global $DB;
        test(['id|e'], '', $Data);
        $Res = $DB->delete('url', ['id' => $Data['id']]);
        if ($Res) {
            $DB->delete('goods', ['aid' => $Data['id']]);
            dies(1, "删除成功");
        }
        dies(-1, "删除失败");
    }
    public static function delClass($Data)
    {
        global $DB;
        test(['cid|e'], '', $Data);
        $Res = $DB->delete('class', ['cid' => explode(",", $Data['cid'])])->rowCount();
        if ($Res) {
            dies(1, "成功删除 $Res 条分类！");
        }
        dies(-1, "删除失败");
    }
    public static function addClass($Data)
    {
        global $DB;
        test(['name|e'], '', $Data);
        unset($Data['act']);
        if (empty($Data['cid'])) {
            $Data['addtime'] = date('Y-m-d H:i:s');
            $Res = $DB->insert('class', $Data);
            if ($Res) {
                dies(1, "保存成功");
            }
            dies(-1, "保存失败");
        } else {
            $cid = $Data['cid'];
            unset($Data['cid'], $Data['addtime']);
            $Res = $DB->update('class', $Data, ['cid' => $cid]);
            if ($Res) {
                dies(1, "修改成功");
            }
            dies(-1, "修改失败");
        }
    }
    /**
     * 获取订单列表
     */
    public static function getOrder()
    {
        global $Data, $DB;

        $Data['page'] = ($Data['page'] == 1) ? 0 : (($Data['page'] - 1) * $Data['size']);

        $SQL2 = [];

        $SQL = [];

        if (!empty($Data['type'])) {
            switch ($Data['type']) {
                case 1:
                    $SQL2['status'] = 1;
                    $SQL['status'] = 1;
                    break;
                case 2:
                    $SQL2['status[!]'] = 1;
                    $SQL['status[!]'] = 1;
                    break;
                case 3:
                    $SQL2['code'] = 1;
                    $SQL['code'] = 1;
                    break;
                case 4:
                    $SQL2['code[!]'] = 1;
                    $SQL['code[!]'] = 1;
                    break;
            }
        }
        if (!empty($Data['name'])) {
            $SQL2['value[~]'] = $Data['name'];
            $SQL['value[~]'] = $Data['name'];
        }
        try {
            $SQL['sh'] = 0;
            $SQL2['sh'] = 0;
            $SQL['ORDER'] = ['id' => 'DESC'];
            $SQL['LIMIT'] = [$Data['page'], (int) $Data['size']];
            $Con = $DB->select('order', '*', $SQL);
            foreach ($Con as $k => $v) {
                $Goods = $DB->get('goods', '*', ['id' => $v['pt']]);
                $Con[$k]['input'] = getGoodsInput($Goods);
                $Con[$k]['value'] = json_decode($v['value'], true);
            }
            $ConUrl = $DB->count('order', $SQL2);
            dier(['code' => 1, 'data' => $Con, 'count' => $ConUrl]);
        } catch (\Throwable $th) {
            dies(-1, "获取失败，内容：" . $th->getMessage());
        }
    }
    /**
     * 交单（管理员手动交单）
     * 执行完整的回调流程：对接 → 提成发放 → 订单完成
     */
    public static function addOrder($Data, $type = 1)
    {
        global $conf, $DB, $judge;
        $Order = $DB->get('order', '*', ['id' => $Data['id']]);
        if (!$Order) {
            dies(-1, "订单不存在！");
        }
        if (empty($Order['out_trade_no'])) {
            $order_no = date('YmdHis') . time();
            SqlCode($DB->update('order', ['out_trade_no' => $order_no], ['id' => $Data['id']]));
            $Order['out_trade_no'] = $order_no;
        }
        if ($Order['code'] == 1) {
            SqlCode($DB->update('order', ['sh_code' => 1], ['id' => $Data['id']]));
            dies(-1, "订单已提交！请勿重复提交！");
        }

        try {
            // ===== 步骤1：执行对接交单 =====
            $Resp = addOrder($Order, 2);
            if ($Resp['code'] != 1) {
                // 对接失败，不继续后续流程
                dier($Resp);
            }

            // ===== 步骤2：对接成功，开始发放提成 =====
            // 获取商品信息
            $Goods = $DB->get('goods', '*', ['id' => $Order['pt']]);
            if (!$Goods) {
                dies(-1, "商品不存在");
            }

            // 解析订单数据
            $OrderData = json_decode($Order['data'], true);
            if (!$OrderData) {
                $OrderData = [];
            }

            // 获取下单用户信息（如果不是游客）
            $UserData = false;
            if (!empty($Order['uid'])) {
                $UserData = $DB->get('user', '*', ['id' => $Order['uid']]);
            }

            // 获取分站信息（如果订单来自分站）
            $judge = false;
            if (!empty($Order['mid'])) {
                $judge = $DB->get('user', '*', ['id' => $Order['mid']]);
            }

            // ===== 步骤2.1：发放上级提成 =====
            if ($UserData && $UserData['up'] > 0) {
                $Sj = $DB->get('user', '*', ['id' => $UserData['up']]);
                if ($Sj) {
                    userPriceUp($UserData, $Sj, $Goods, $OrderData);
                }
            } else if (!$UserData && !empty($Order['invite_code']) && $conf['invite_commission_switch'] == 1) {
                // ===== 步骤2.2：游客订单且有邀请码，发放邀请提成 =====
                // 检查商品是否在过滤列表中
                $filterGoodsIds = [];
                if (!empty($conf['invite_commission_filter_goods'])) {
                    $filterGoodsIds = array_map('intval', explode(',', $conf['invite_commission_filter_goods']));
                }

                // 如果当前商品不在过滤列表中，才发放邀请提成
                if (!in_array($Goods['id'], $filterGoodsIds)) {
                    $InviteUser = $DB->get('user', '*', ['invite_code' => $Order['invite_code']]);
                    if ($InviteUser) {
                        global $tc_title;
                        $tc_title = '邀请提成';

                        // 判断结算方式
                        if ($conf['invite_commission_mode'] == 2) {
                            // 固定设置提成模式
                            $commissionAmount = 0;
                            if (!empty($Goods['extend'])) {
                                $extendData = json_decode($Goods['extend'], true);
                                if (isset($extendData['commission_amount']) && $extendData['commission_amount'] > 0) {
                                    $commissionAmount = floatval($extendData['commission_amount']);
                                }
                            }

                            if ($commissionAmount > 0) {
                                userBalanceOperation($InviteUser['id'], +$commissionAmount);
                                userlog(
                                    $tc_title,
                                    "通过您的邀请码下单了商品【{$Goods['name']}】，为您提供了【{$commissionAmount}】元的固定提成！操作前余额：【{$InviteUser['money']}】元，操作后余额：【" . ($InviteUser['money'] + $commissionAmount) . "】元",
                                    '+' . $commissionAmount, $InviteUser['id']
                                );
                            }
                        } else {
                            // 等级差价提成模式
                            userPriceUp($UserData, $InviteUser, $Goods, $OrderData);
                        }
                    }
                }
            }

            // ===== 步骤2.3：处理分站长扣款逻辑 =====
            if ($judge && !empty($Order['mid']) && $Order['mid'] == $judge['id']) {
                // 判断下单用户是否为分站长自己
                $isJudgeSelf = false;
                if (!empty($Order['uid'])) {
                    $isJudgeSelf = ($Order['uid'] == $judge['id']);
                }

                // 只有不是分站长自己下单时才执行扣款逻辑
                if (!$isJudgeSelf) {
                    // 判断是否为免费商品
                    $orderPrice = (float)$Order['price'];
                    $isFreeGoods = ($orderPrice == 0);

                    // 只有非免费商品才执行分站长扣款逻辑
                    if (!$isFreeGoods) {
                        // 构造完整订单数据供 fenzhan 函数使用
                        $OrderDataForFenzhan = [
                            'price' => $Order['price'],
                            'data' => $OrderData,
                            'pid' => $Order['pid']
                        ];
                        fenzhan($UserData ? $UserData : false, $judge, $Goods, $OrderDataForFenzhan);
                    }
                }
            }

            // ===== 步骤3：记录用户消费日志 =====
            if ($Order['uid'] > 0) {
                userlog('在线下单', "您通过在线支付购买了商品({$Goods['name']})", -$Order['price'], $Order['uid']);
            }

            // ===== 步骤4：更新订单状态为已完成 =====
            SqlCode($DB->update('order', [
                'status' => 1,
                'sh' => 0,
                'gl' => 2,
                'code' => 1,
                'sh_code' => 1
            ], ['id' => $Data['id']]));

            // 发送成功通知
            try {
                push_([
                    '管理员手动交单成功',
                    "订单号：{$Order['out_trade_no']}",
                    "商品名称：{$Goods['name']}",
                    "订单金额：{$Order['price']} 元",
                    "操作时间：" . date('Y-m-d H:i:s')
                ]);
            } catch (\Throwable $e) {
                // 通知失败不影响主流程
            }

            dier(['code' => 1, 'msg' => '交单成功，提成已发放！']);
        } catch (\Exception $e) {
            // 记录异常日志
            $DB->insert('log', [
                'url' => '管理员交单',
                'resp' => $e->getMessage(),
                'post' => json_encode($Order),
                'addtime' => date('Y-m-d H:i:s'),
                'type' => '管理员交单异常',
                'time' => time()
            ]);
            dies(-1, "交单失败：" . $e->getMessage());
        }
    }
}
