<?php


if (!defined('IN_APP')) { http_response_code(403); exit; }
/**
 * 文件操作工具类
 * 提供文件压缩、解压等操作
 */
class file_operations
{
    /**
     * 解压ZIP文件到指定目录
     * 
     * @param string $zipFile ZIP文件路径
     * @param string $extractTo 解压目标目录
     * @param bool $cleanTarget 是否在解压前清空目标目录（默认true，以确保权限正确）
     * @return bool|array 成功返回true，失败返回false或错误信息数组
     */
    public static function zipExtract($zipFile, $extractTo, $cleanTarget = true)
    {
        // 检查ZIP文件是否存在
        if (!file_exists($zipFile)) {
            error_log("ZIP解压失败: 文件不存在 - {$zipFile}");
            return false;
        }

        // 检查文件是否可读
        if (!is_readable($zipFile)) {
            error_log("ZIP解压失败: 文件不可读 - {$zipFile}");
            return false;
        }

        // 检查ZipArchive类是否可用
        if (!class_exists('ZipArchive')) {
            error_log("ZIP解压失败: ZipArchive类不可用");
            return false;
        }

        // 验证ZIP文件格式
        if (!self::isValidZip($zipFile)) {
            error_log("ZIP解压失败: 不是有效的ZIP文件 - {$zipFile}");
            return false;
        }

        // 如果目标目录存在且需要清空
        if ($cleanTarget && is_dir($extractTo)) {
            error_log("ZIP解压: 清空目标目录以确保权限正确 - {$extractTo}");
            
            // 先删除目录内容（保留目录本身）
            if (!self::cleanDirectory($extractTo)) {
                error_log("ZIP解压警告: 无法完全清空目标目录 - {$extractTo}");
                // 继续执行，尝试覆盖
            }
        }

        // 确保目标目录存在
        if (!is_dir($extractTo)) {
            if (!mkdir($extractTo, 0755, true)) {
                error_log("ZIP解压失败: 无法创建目标目录 - {$extractTo}");
                return false;
            }
        }

        // 检查目标目录是否可写
        if (!is_writable($extractTo)) {
            error_log("ZIP解压失败: 目标目录不可写 - {$extractTo}");
            return false;
        }

        $zip = new ZipArchive();
        $result = $zip->open($zipFile);

        if ($result !== TRUE) {
            $errorMsg = self::getZipErrorMessage($result);
            error_log("ZIP解压失败: 无法打开ZIP文件 - {$zipFile}, 错误: {$errorMsg}");
            return false;
        }

        // 检查ZIP文件是否为空
        if ($zip->numFiles === 0) {
            $zip->close();
            error_log("ZIP解压失败: ZIP文件为空 - {$zipFile}");
            return false;
        }

        // ZIP Slip 防护：逐条校验条目路径后再解压
        $extractToReal = realpath($extractTo);
        if ($extractToReal === false) {
            $zip->close();
            error_log("ZIP解压失败: 无法解析目标目录 - {$extractTo}");
            return false;
        }
        $extractToReal = rtrim(str_replace('\\', '/', $extractToReal), '/');

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if ($entryName === false) {
                continue;
            }
            if (strpos($entryName, "\0") !== false) {
                $zip->close();
                error_log("ZIP解压失败: 条目含非法空字节 - {$entryName}");
                return false;
            }
            $normalized = str_replace('\\', '/', $entryName);
            if ($normalized === '' || $normalized[0] === '/' || preg_match('#(^|/)\.\.(/|$)#', $normalized)) {
                $zip->close();
                error_log("ZIP解压失败: ZIP Slip 拦截 - {$entryName}");
                return false;
            }
            // 目录条目以 / 结尾，跳过目标校验
            if (substr($normalized, -1) === '/') {
                continue;
            }
            $targetPath = $extractToReal . '/' . $normalized;
            $targetDir = dirname($targetPath);
            if (!is_dir($targetDir)) {
                if (!@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                    $zip->close();
                    error_log("ZIP解压失败: 无法创建条目目录 - {$targetDir}");
                    return false;
                }
            }
            $targetDirReal = realpath($targetDir);
            if ($targetDirReal === false) {
                $zip->close();
                error_log("ZIP解压失败: 无法解析条目目录 - {$targetDir}");
                return false;
            }
            $targetDirReal = str_replace('\\', '/', $targetDirReal);
            if ($targetDirReal !== $extractToReal && strpos($targetDirReal, $extractToReal . '/') !== 0) {
                $zip->close();
                error_log("ZIP解压失败: ZIP Slip 目录逃逸 - {$entryName}");
                return false;
            }
        }

        // 解压文件
        $success = $zip->extractTo($extractTo);
        $zip->close();

        if (!$success) {
            error_log("ZIP解压失败: extractTo方法返回false - {$zipFile} -> {$extractTo}");
            return false;
        }

        // 设置解压后文件的权限
        try {
            self::setExtractedPermissions($extractTo);
        } catch (Exception $e) {
            error_log("ZIP解压警告: 设置权限失败 - {$e->getMessage()}");
            // 权限设置失败不影响解压成功
        }

        return true;
    }

    /**
     * 创建ZIP压缩文件
     * 
     * @param string $sourceDir 源目录
     * @param string $zipFile 目标ZIP文件路径
     * @return bool 成功返回true，失败返回false
     */
    public static function zipCreate($sourceDir, $zipFile)
    {
        if (!class_exists('ZipArchive')) {
            return false;
        }

        if (!is_dir($sourceDir)) {
            return false;
        }

        $zip = new ZipArchive();
        $result = $zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($result !== TRUE) {
            return false;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isDir()) {
                $zip->addEmptyDir(str_replace($sourceDir . DIRECTORY_SEPARATOR, '', $file->getPathname()));
            } else {
                $zip->addFile($file->getPathname(), str_replace($sourceDir . DIRECTORY_SEPARATOR, '', $file->getPathname()));
            }
        }

        $result = $zip->close();
        return $result;
    }

    /**
     * 为解压后的文件设置适当的权限
     * 同时兼容Windows和Linux系统
     * 
     * @param string $path 目录路径
     */
    private static function setExtractedPermissions($path)
    {
        $isWindows = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');

        if (is_dir($path)) {
            // 为目录设置权限 - 所有文件和目录都使用0755权限
            @chmod($path, 0755);

            // 处理子目录和文件
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ($iterator as $item) {
                $itemPath = $item->getPathname();
                // 所有文件和目录都设置为0755权限
                @chmod($itemPath, 0755);
                
                // 在Linux系统上设置所有者和组
                if (!$isWindows) {
                    self::setFileOwnership($itemPath);
                }
            }
        }

        // 为根目录也设置所有者
        if (!$isWindows) {
            self::setFileOwnership($path);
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
        $webUsers = ['www', 'www-data', 'apache', 'nginx', 'nobody', 'http', 'httpd'];
        $webGroups = ['www', 'www-data', 'apache', 'nginx', 'nobody', 'http', 'httpd'];
        
        $currentUser = '';
        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $pw = posix_getpwuid(posix_geteuid());
            if (is_array($pw) && isset($pw['name'])) {
                $currentUser = $pw['name'];
            }
        }

        $ownerChanged = false;
        $groupChanged = false;

        // 尝试设置用户所有者
        if (function_exists('chown') && function_exists('posix_getpwnam')) {
            // 如果当前不是root用户，检查是否已经是Web服务器用户
            if ($currentUser !== 'root') {
                foreach ($webUsers as $webUser) {
                    if ($currentUser === $webUser) {
                        $ownerChanged = true; // 已经是Web服务器用户，无需更改
                        break;
                    }
                }
            }

            // 如果还没成功设置所有者，尝试更改
            if (!$ownerChanged) {
                foreach ($webUsers as $webUser) {
                    try {
                        // 检查用户是否存在
                        $userInfo = posix_getpwnam($webUser);
                        if ($userInfo !== false) {
                            // 不使用@抑制错误，这样可以看到真实的错误信息
                            if (chown($filePath, $webUser)) {
                                error_log("成功将所有者更改为 {$webUser}: {$filePath}");
                                $ownerChanged = true;
                                break;
                            } else {
                                error_log("无法将所有者更改为 {$webUser}: {$filePath} (可能需要root权限)");
                            }
                        }
                    } catch (\Exception $e) {
                        error_log("尝试更改所有者到 {$webUser} 失败: {$filePath}, 错误: " . $e->getMessage());
                        continue;
                    }
                }
            }
        }

        // 尝试设置组所有者
        if (function_exists('chgrp') && function_exists('posix_getgrnam')) {
            foreach ($webGroups as $webGroup) {
                try {
                    // 检查组是否存在
                    $groupInfo = posix_getgrnam($webGroup);
                    if ($groupInfo !== false) {
                        // 不使用@抑制错误
                        if (chgrp($filePath, $webGroup)) {
                            error_log("成功将组更改为 {$webGroup}: {$filePath}");
                            $groupChanged = true;
                            break;
                        } else {
                            error_log("无法将组更改为 {$webGroup}: {$filePath} (可能需要root权限)");
                        }
                    }
                } catch (\Exception $e) {
                    error_log("尝试更改组到 {$webGroup} 失败: {$filePath}, 错误: " . $e->getMessage());
                    continue;
                }
            }
        }

        // 如果都没有成功，记录警告
        if (!$ownerChanged && !$groupChanged && $currentUser === 'root') {
            error_log("警告: 文件 {$filePath} 的所有者和组都未能成功更改为Web服务器用户，当前为root用户运行");
        }
    }

    /**
     * 获取ZIP文件信息
     * 
     * @param string $zipFile ZIP文件路径
     * @return array|false 成功返回文件信息数组，失败返回false
     */
    public static function zipInfo($zipFile)
    {
        if (!file_exists($zipFile) || !class_exists('ZipArchive')) {
            return false;
        }

        $zip = new ZipArchive();
        $result = $zip->open($zipFile);

        if ($result !== TRUE) {
            return false;
        }

        $info = [
            'numFiles' => $zip->numFiles,
            'comment' => $zip->comment,
            'files' => []
        ];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $info['files'][] = [
                'name' => $stat['name'],
                'size' => $stat['size'],
                'compressed_size' => $stat['comp_size'],
                'mtime' => $stat['mtime']
            ];
        }

        $zip->close();
        return $info;
    }

    /**
     * 检查文件是否为有效的ZIP文件
     * 
     * @param string $zipFile ZIP文件路径
     * @return bool 是有效ZIP文件返回true，否则返回false
     */
    public static function isValidZip($zipFile)
    {
        if (!file_exists($zipFile)) {
            return false;
        }

        // 检查文件大小
        if (filesize($zipFile) < 22) { // ZIP文件最小大小
            return false;
        }

        // 检查文件头
        $handle = fopen($zipFile, 'rb');
        if (!$handle) {
            return false;
        }

        $header = fread($handle, 4);
        fclose($handle);

        // ZIP文件的魔数是 'PK\x03\x04' 或 'PK\x05\x06' 或 'PK\x07\x08'
        if (substr($header, 0, 2) !== 'PK') {
            return false;
        }

        // 尝试用ZipArchive验证
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            $result = $zip->open($zipFile, ZipArchive::CHECKCONS);
            if ($result === TRUE) {
                $zip->close();
                return true;
            }
        }

        return true; // 如果头部检查通过，认为是有效的
    }

    /**
     * 获取ZipArchive错误信息
     * 
     * @param int $errorCode 错误代码
     * @return string 错误信息
     */
    private static function getZipErrorMessage($errorCode)
    {
        $errors = [
            ZipArchive::ER_OK => '没有错误',
            ZipArchive::ER_MULTIDISK => '多磁盘zip档案不支持',
            ZipArchive::ER_RENAME => '重命名临时文件失败',
            ZipArchive::ER_CLOSE => '关闭zip档案失败',
            ZipArchive::ER_SEEK => '查找错误',
            ZipArchive::ER_READ => '读取错误',
            ZipArchive::ER_WRITE => '写入错误',
            ZipArchive::ER_CRC => 'CRC错误',
            ZipArchive::ER_ZIPCLOSED => 'zip档案已关闭',
            ZipArchive::ER_NOENT => '没有这样的文件',
            ZipArchive::ER_EXISTS => '文件已存在',
            ZipArchive::ER_OPEN => '无法打开文件',
            ZipArchive::ER_TMPOPEN => '创建临时文件失败',
            ZipArchive::ER_ZLIB => 'Zlib错误',
            ZipArchive::ER_MEMORY => '内存分配失败',
            ZipArchive::ER_CHANGED => '条目已更改',
            ZipArchive::ER_COMPNOTSUPP => '不支持的压缩方法',
            ZipArchive::ER_EOF => '过早的EOF',
            ZipArchive::ER_INVAL => '无效参数',
            ZipArchive::ER_NOZIP => '不是zip档案',
            ZipArchive::ER_INTERNAL => '内部错误',
            ZipArchive::ER_INCONS => '不一致的zip档案',
            ZipArchive::ER_REMOVE => '无法删除文件',
            ZipArchive::ER_DELETED => '条目已删除'
        ];

        return isset($errors[$errorCode]) ? $errors[$errorCode] : ("未知错误 (代码: {$errorCode})");
    }

    /**
     * 清空目录内容但保留目录本身
     * 这对于需要重新设置文件权限的场景非常重要
     * 
     * @param string $dir 目录路径
     * @return bool 成功返回true，失败返回false
     */
    public static function cleanDirectory($dir)
    {
        if (!is_dir($dir)) {
            return false;
        }

        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($iterator as $file) {
                $filePath = $file->getPathname();
                
                if ($file->isDir()) {
                    if (!@rmdir($filePath)) {
                        error_log("清空目录失败: 无法删除子目录 - {$filePath}");
                        // 继续尝试删除其他文件
                    }
                } else {
                    if (!@unlink($filePath)) {
                        error_log("清空目录失败: 无法删除文件 - {$filePath}");
                        // 继续尝试删除其他文件
                    }
                }
            }

            return true;
        } catch (Exception $e) {
            error_log("清空目录异常: {$dir}, 错误: " . $e->getMessage());
            return false;
        }
    }

    /**
     * 删除目录及其所有内容（包括目录本身）
     * 
     * @param string $dir 目录路径
     * @return bool 成功返回true，失败返回false
     */
    public static function removeDirectory($dir)
    {
        if (!is_dir($dir)) {
            return false;
        }

        // 先清空目录内容
        if (!self::cleanDirectory($dir)) {
            return false;
        }

        // 删除目录本身
        return @rmdir($dir);
    }

    /**
     * 复制目录及其所有内容
     * 
     * @param string $source 源目录
     * @param string $destination 目标目录
     * @return bool 成功返回true，失败返回false
     */
    public static function copyDirectory($source, $destination)
    {
        if (!is_dir($source)) {
            return false;
        }

        if (!is_dir($destination)) {
            if (!mkdir($destination, 0755, true)) {
                return false;
            }
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            $relativePath = str_replace($source . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $destPath = $destination . DIRECTORY_SEPARATOR . $relativePath;

            if ($file->isDir()) {
                if (!is_dir($destPath) && !mkdir($destPath, 0755, true)) {
                    return false;
                }
            } else {
                if (!copy($file->getPathname(), $destPath)) {
                    return false;
                }
            }
        }

        return true;
    }
}
