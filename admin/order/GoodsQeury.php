<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
class GoodsQeury
{

    public static function ProductMonitoring()
    {
        global $DB, $conf, $Data;
        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "token验证失败！");
        }

        // 设置PHP执行时间和内存限制，避免超时
        set_time_limit(0); // 不限制执行时间
        ini_set('memory_limit', '512M'); // 设置内存限制为512M

        // 记录开始时间
        $startTime = microtime(true);

        $num = isset($Data['num']) ? intval($Data['num']) : 1;
        if ($num < 1) $num = 1;

        // 检查是否强制重新监控
        $forceReset = isset($Data['force']) && $Data['force'] == 1;
        echo "=== 开始批量商品监控同步 ===</br>";
        echo "本次将监控 {$num} 个对接站的商品</br>";
        if ($forceReset) {
            echo "<strong>强制重新监控模式</strong> - 将清除缓存并重新处理所有商品</br>";
        }
        echo "开始时间：" . date('Y-m-d H:i:s') . "</br>";

        //获取缓存
        $UrlRes = [];
        if (!$forceReset) {
            $UrlRes = fileSession::getUserCache('ProductMonitoring', 2);
        } else {
            // 强制重新监控，清除相关缓存
            fileSession::deleteUserCache('ProductMonitoring', 2);
            echo "已清除总体监控进度缓存</br>";
        }

        if (empty($UrlRes)) {
            $SQL = [];
        } else {
            $SQL['id[!]'] = $UrlRes;
        }
        $SQL['ext1'] = 1;
        $SQL['LIMIT'] = [0, $num]; // 获取指定数量的货源
        //获取多个货源进行监控
        if (!is_object($DB) || !method_exists($DB, 'select')) {
            die("数据库连接错误！</br>");
        }
        $UrlList = $DB->select('url', '*', $SQL);
        if (empty($UrlList)) {
            fileSession::deleteUserCache('ProductMonitoring', 2);
            die("此次监控完毕，已清空本地缓存，下次监控将重新开始！</br>");
        }

        echo "获取到 " . count($UrlList) . " 个货源，开始逐个监控</br>";

        // 总统计变量
        $totalNewGoodsCount = 0;
        $totalOfflineCount = 0;
        $totalReOnlineCount = 0;
        $totalExistingCount = 0;
        $totalDuplicateCount = 0;

        // 遍历每个货源进行监控
        foreach ($UrlList as $Res) {
            // 记录货源处理开始时间
            $sourceStartTime = microtime(true);
            echo "</br>--- 开始监控货源ID：{$Res['id']} ---</br>";

            if (!is_object($DB) || !method_exists($DB, 'select')) {
                echo "数据库连接错误，跳过货源ID：{$Res['id']}</br>";
                continue;
            }
            $GoodsArr = $DB->select('goods', '*', ['aid' => $Res['id']]);
            if (empty($GoodsArr)) {
                echo "本地商品列表为空，将直接上架新商品！</br>";
            } else {
                echo "获取到本地商品" . count($GoodsArr) . "条</br>";
            }

            echo "开始获取对接商品缓存数据……</br>";
            //获取本地是否存在缓存
            $GoodsList = fileSession::getUserCache($Res['class_name'] . 'GoodsList_' . $Res['id'], 2);
            if (empty($GoodsList)) {
                echo "本地缓存不存在，开始获取对接商品数据……</br>";
                $GoodsList = getGoodsArr(['id' => $Res['id'], 'name' => '', 'page' => 1, 'size' => 100000000], 2, 2);
                if (empty($GoodsList) || !isset($GoodsList['data'])) {
                    echo "对接商品数据获取失败，响应数据：" . json_encode($GoodsList) . "</br>";
                    continue;
                } else {
                    echo "已成功获取到远程对接商品数据，共 " . count($GoodsList['data']) . " 条</br>";
                    $AllRemoteGoods = $GoodsList['data'];

                    // 缓存完整商品列表
                    fileSession::addUserCache($Res['class_name'] . 'GoodsList_' . $Res['id'], $AllRemoteGoods, (60 * $conf['xcsc']), 2);
                    $GoodsList = $AllRemoteGoods;
                }
            } else {
                echo "缓存中存在对接站商品列表，共 " . count($GoodsList) . " 条</br>";
            }

            // 根据ext4字段过滤允许监控的商品ID
            if (!empty($Res['ext4'])) {
                echo "检测到商品ID白名单配置...</br>";
                $allowedKids = array_map('trim', explode(',', $Res['ext4']));
                $allowedKids = array_filter($allowedKids); // 移除空值

                if (!empty($allowedKids)) {
                    echo "白名单商品ID数量：" . count($allowedKids) . " 个</br>";

                    // 过滤出白名单中的商品
                    $filteredGoodsList = [];
                    foreach ($GoodsList as $good) {
                        if (in_array($good['cid'], $allowedKids)) {
                            $filteredGoodsList[] = $good;
                        }
                    }

                    $originalCount = count($GoodsList);
                    $GoodsList = $filteredGoodsList;
                    $filteredCount = count($GoodsList);

                    echo "过滤前商品数量：{$originalCount} 条</br>";
                    echo "过滤后商品数量：{$filteredCount} 条</br>";
                    echo "已过滤掉 " . ($originalCount - $filteredCount) . " 个不在白名单中的商品</br>";

                    if (empty($GoodsList)) {
                        echo "<span style='color:orange'>警告：白名单过滤后没有匹配的商品，跳过此货源！</span></br>";
                        // 将此货源ID加入已完成监控的缓存
                        $UrlRes[] = $Res['id'];
                        continue;
                    }
                }
            }

            // 获取已处理的商品ID缓存
            $processedGoodsIds = [];
            if (!$forceReset) {
                $processedGoodsIds = fileSession::getUserCache('ProcessedGoods_' . $Res['id'], 2);
            } else {
                // 强制重新监控，清除货源的商品处理缓存
                fileSession::deleteUserCache('ProcessedGoods_' . $Res['id'], 2);
                echo "已清除货源ID {$Res['id']} 的商品处理缓存</br>";
            }

            if (empty($processedGoodsIds)) {
                $processedGoodsIds = [];
                echo "首次监控此货源，将处理所有商品</br>";
            } else {
                echo "已处理商品ID数量：" . count($processedGoodsIds) . "</br>";
            }

            // 过滤掉已处理的商品
            $unprocessedGoods = [];
            foreach ($GoodsList as $good) {
                if (!in_array($good['cid'], $processedGoodsIds)) {
                    $unprocessedGoods[] = $good;
                }
            }

            if (empty($unprocessedGoods)) {
                echo "所有商品都已处理完毕，但仍将检查上下架状态！</br>";

                // 即使是增量模式，也要检查商品状态
                echo "正在检查已处理商品的状态变化...</br>";
                $pageStats = self::processGoodsPage($DB, $Res, $GoodsArr, $GoodsList, 1, true, $Res['ext4']); // 传入true表示增量检查模式
                $totalNewGoodsCount += $pageStats['newGoods'];
                $totalOfflineCount += $pageStats['offline'];
                $totalReOnlineCount += $pageStats['reOnline'];
                $totalExistingCount += $pageStats['existing'];

                echo "重新上架：{$pageStats['reOnline']} 个，下架：{$pageStats['offline']} 个</br>";

                // 将此货源ID加入已完成监控的缓存
                $UrlRes[] = $Res['id'];
                continue;
            }

            echo "本次处理商品数量：" . count($unprocessedGoods) . " 条</br>";

            // 检测重复的kid
            echo "开始检测商品重复性...</br>";
            $duplicateStats = self::detectDuplicateKids($unprocessedGoods);
            if (!empty($duplicateStats['duplicates'])) {
                echo "<span style='color:red'>发现重复商品！</span></br>";
                echo "重复商品数量：" . $duplicateStats['duplicateCount'] . " 个</br>";
                echo "重复组数：" . count($duplicateStats['duplicates']) . " 组</br>";
                echo "去重后商品数量：" . $duplicateStats['uniqueCount'] . " 个</br>";

                // 显示重复商品详情
                foreach ($duplicateStats['duplicates'] as $kid => $duplicateItems) {
                    echo "重复kid: {$kid} (出现 " . count($duplicateItems) . " 次)</br>";
                    foreach ($duplicateItems as $index => $item) {
                        echo "&nbsp;&nbsp;- 第" . ($index + 1) . "次：{$item['name']} (价格: {$item['price']})</br>";
                    }
                }

                // 使用去重后的商品列表
                $unprocessedGoods = $duplicateStats['uniqueGoods'];
                $totalDuplicateCount += $duplicateStats['duplicateCount'];
                echo "已自动去重，将处理 " . count($unprocessedGoods) . " 个唯一商品</br>";
            } else {
                echo "未发现重复商品</br>";
            }

            // 显示详细的数量统计
            echo "</br><strong>数量统计详情：</strong></br>";
            echo "对接站原始商品数量：" . count($GoodsList) . " 条</br>";
            echo "已处理商品数量：" . count($processedGoodsIds) . " 条</br>";
            echo "本次待处理商品数量：" . count($unprocessedGoods) . " 条</br>";
            if (!empty($duplicateStats['duplicates'])) {
                echo "重复商品数量：" . $duplicateStats['duplicateCount'] . " 条</br>";
                echo "去重后实际处理数量：" . count($unprocessedGoods) . " 条</br>";
            }
            echo "本地已有商品数量：" . count($GoodsArr) . " 条</br>";

            // 处理所有未处理的商品
            $pageStats = self::processGoodsPage($DB, $Res, $GoodsArr, $unprocessedGoods, 1, false, $Res['ext4']);
            $totalNewGoodsCount += $pageStats['newGoods'];
            $totalOfflineCount += $pageStats['offline'];
            $totalReOnlineCount += $pageStats['reOnline'];
            $totalExistingCount += $pageStats['existing'];

            // 将处理过的商品ID添加到缓存
            foreach ($unprocessedGoods as $good) {
                $processedGoodsIds[] = $good['cid'];
            }
            fileSession::addUserCache('ProcessedGoods_' . $Res['id'], $processedGoodsIds, 60 * 60 * 24, 2); // 缓存24小时

            echo "已将 " . count($unprocessedGoods) . " 个商品ID加入已处理缓存</br>";
            echo "此货源所有商品已处理完毕！</br>";

            // 所有商品都处理完毕，将货源ID加入已完成缓存
            $UrlRes[] = $Res['id'];

            // 计算货源处理时长
            $sourceEndTime = microtime(true);
            $sourceProcessTime = round($sourceEndTime - $sourceStartTime, 2);
            echo "--- 货源ID：{$Res['id']} 本次监控完成，耗时：{$sourceProcessTime}秒 ---</br>";
        }

        // 计算总处理时长
        $endTime = microtime(true);
        $totalProcessTime = round($endTime - $startTime, 2);

        echo "</br>=== 批量商品监控同步完成 ===</br>";
        echo "监控货源：" . count($UrlList) . " 个</br>";
        echo "此次上架：{$totalNewGoodsCount} 个</br>";
        echo "已存在商品：{$totalExistingCount} 个</br>";
        echo "重复商品：{$totalDuplicateCount} 个</br>";
        echo "下架商品：{$totalOfflineCount} 个</br>";
        echo "重新上架：{$totalReOnlineCount} 个</br>";
        echo "</br><strong>数量关系说明：</strong></br>";
        echo "对接站商品总数 = 新上架 + 已存在 + 重复商品</br>";
        echo "实际新增到数据库 = 新上架数量</br>";
        echo "结束时间：" . date('Y-m-d H:i:s') . "</br>";
        echo "总处理时长：{$totalProcessTime}秒</br>";
        echo "===============================</br>";

        // 更新已处理缓存
        fileSession::addUserCache('ProductMonitoring', $UrlRes, 60 * 60, 2);
        die("批量商品监控同步完成！监控{$num}个货源，上架{$totalNewGoodsCount}个，已存在{$totalExistingCount}个，重复{$totalDuplicateCount}个，下架{$totalOfflineCount}个，重新上架{$totalReOnlineCount}个，总耗时{$totalProcessTime}秒");
    }

    /**
     * 价格监控函数 - 专门监控和更新商品价格
     */
    public static function PriceMonitoring()
    {
        global $DB, $conf, $Data;
        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "token验证失败！");
        }

        // 设置PHP执行时间和内存限制，避免超时
        set_time_limit(0); // 不限制执行时间
        ini_set('memory_limit', '512M'); // 设置内存限制为512M

        // 记录开始时间
        $startTime = microtime(true);

        $num = isset($Data['num']) ? intval($Data['num']) : 1;
        if ($num < 1) $num = 1;

        echo "=== 开始批量商品价格监控 ===</br>";
        echo "本次将监控 {$num} 个对接站的商品价格</br>";
        echo "开始时间：" . date('Y-m-d H:i:s') . "</br>";

        // 获取货源数据
        $sourceData = self::getSourcesData($num, 'PriceMonitoring');
        if (empty($sourceData['sources'])) {
            die("此次价格监控完毕，已清空本地缓存，下次监控将重新开始！</br>");
        }

        echo "获取到 " . count($sourceData['sources']) . " 个货源，开始逐个价格监控</br>";

        // 总统计变量
        $totalPriceUpdateCount = 0;
        $totalProcessedCount = 0;

        // 遍历每个货源进行价格监控
        foreach ($sourceData['sources'] as $source) {
            // 记录货源处理开始时间
            $sourceStartTime = microtime(true);
            echo "</br>--- 开始监控货源ID：{$source['source_info']['id']} 的价格 ---</br>";

            // 处理价格监控
            $priceStats = self::processPriceMonitoring($DB, $source['source_info'], $source['local_goods'], $source['remote_goods']);
            $totalPriceUpdateCount += $priceStats['priceUpdate'];
            $totalProcessedCount += $priceStats['processed'];

            echo "价格监控完成，更新：{$priceStats['priceUpdate']} 个，检查：{$priceStats['processed']} 个</br>";

            // 计算货源处理时长
            $sourceEndTime = microtime(true);
            $sourceProcessTime = round($sourceEndTime - $sourceStartTime, 2);
            echo "--- 货源ID：{$source['source_info']['id']} 价格监控完成，耗时：{$sourceProcessTime}秒 ---</br>";
        }

        // 计算总处理时长
        $endTime = microtime(true);
        $totalProcessTime = round($endTime - $startTime, 2);

        echo "</br>=== 批量商品价格监控完成 ===</br>";
        echo "监控货源：" . count($sourceData['sources']) . " 个</br>";
        echo "价格更新：{$totalPriceUpdateCount} 个</br>";
        echo "检查商品：{$totalProcessedCount} 个</br>";
        echo "结束时间：" . date('Y-m-d H:i:s') . "</br>";
        echo "总处理时长：{$totalProcessTime}秒</br>";
        echo "===============================</br>";

        // 更新已处理缓存
        fileSession::addUserCache('PriceMonitoring', $sourceData['processed_sources'], 60 * 60, 2);
        die("批量商品价格监控完成！监控{$num}个货源，价格更新{$totalPriceUpdateCount}个，检查{$totalProcessedCount}个商品，总耗时{$totalProcessTime}秒");
    }

    /**
     * 商品状态监控函数 - 专门监控商品上下架状态
     */
    public static function GoodsStatusMonitoring()
    {
        global $DB, $conf, $Data;
        if (!verifyTaskToken((isset($Data['token']) ? $Data['token'] : ''))) {
            dies(-1, "token验证失败！");
        }

        // 设置PHP执行时间和内存限制，避免超时
        set_time_limit(0); // 不限制执行时间
        ini_set('memory_limit', '512M'); // 设置内存限制为512M

        // 记录开始时间
        $startTime = microtime(true);

        $num = isset($Data['num']) ? intval($Data['num']) : 1;
        if ($num < 1) $num = 1;

        echo "=== 开始批量商品状态监控 ===</br>";
        echo "本次将监控 {$num} 个对接站的商品上下架状态</br>";
        echo "开始时间：" . date('Y-m-d H:i:s') . "</br>";

        // 获取货源数据
        $sourceData = self::getSourcesData($num, 'GoodsStatusMonitoring');
        if (empty($sourceData['sources'])) {
            die("此次状态监控完毕，已清空本地缓存，下次监控将重新开始！</br>");
        }

        echo "获取到 " . count($sourceData['sources']) . " 个货源，开始逐个状态监控</br>";

        // 总统计变量
        $totalNewGoodsCount = 0;
        $totalOfflineCount = 0;
        $totalReOnlineCount = 0;
        $totalDuplicateCount = 0;

        // 遍历每个货源进行状态监控
        foreach ($sourceData['sources'] as $source) {
            // 记录货源处理开始时间
            $sourceStartTime = microtime(true);
            echo "</br>--- 开始监控货源ID：{$source['source_info']['id']} 的商品状态 ---</br>";

            // 检测重复商品
            $duplicateStats = self::detectDuplicateKids($source['remote_goods']);
            if (!empty($duplicateStats['duplicates'])) {
                echo "<span style='color:red'>发现重复商品！</span></br>";
                echo "重复商品数量：" . $duplicateStats['duplicateCount'] . " 个</br>";
                echo "去重后商品数量：" . $duplicateStats['uniqueCount'] . " 个</br>";
                $source['remote_goods'] = $duplicateStats['uniqueGoods'];
                $totalDuplicateCount += $duplicateStats['duplicateCount'];
            }

            // 处理商品状态监控
            $statusStats = self::processGoodsStatusMonitoring($DB, $source['source_info'], $source['local_goods'], $source['remote_goods']);
            $totalNewGoodsCount += $statusStats['newGoods'];
            $totalOfflineCount += $statusStats['offline'];
            $totalReOnlineCount += $statusStats['reOnline'];

            echo "状态监控完成，新上架：{$statusStats['newGoods']} 个，重新上架：{$statusStats['reOnline']} 个，下架：{$statusStats['offline']} 个</br>";

            // 计算货源处理时长
            $sourceEndTime = microtime(true);
            $sourceProcessTime = round($sourceEndTime - $sourceStartTime, 2);
            echo "--- 货源ID：{$source['source_info']['id']} 状态监控完成，耗时：{$sourceProcessTime}秒 ---</br>";
        }

        // 计算总处理时长
        $endTime = microtime(true);
        $totalProcessTime = round($endTime - $startTime, 2);

        echo "</br>=== 批量商品状态监控完成 ===</br>";
        echo "监控货源：" . count($sourceData['sources']) . " 个</br>";
        echo "新上架：{$totalNewGoodsCount} 个</br>";
        echo "重复商品：{$totalDuplicateCount} 个</br>";
        echo "下架商品：{$totalOfflineCount} 个</br>";
        echo "重新上架：{$totalReOnlineCount} 个</br>";
        echo "结束时间：" . date('Y-m-d H:i:s') . "</br>";
        echo "总处理时长：{$totalProcessTime}秒</br>";
        echo "===============================</br>";

        // 更新已处理缓存
        fileSession::addUserCache('GoodsStatusMonitoring', $sourceData['processed_sources'], 60 * 60, 2);
        die("批量商品状态监控完成！监控{$num}个货源，新上架{$totalNewGoodsCount}个，重复{$totalDuplicateCount}个，下架{$totalOfflineCount}个，重新上架{$totalReOnlineCount}个，总耗时{$totalProcessTime}秒");
    }

    /**
     * 获取货源数据的通用函数
     * @param int $num 货源数量
     * @param string $cacheKey 缓存键名
     * @return array 包含货源列表和处理状态
     */
    private static function getSourcesData($num, $cacheKey)
    {
        global $DB, $conf;

        // 检查是否强制重新监控
        $forceReset = isset($GLOBALS['Data']['force']) && $GLOBALS['Data']['force'] == 1;

        // 获取缓存
        $processedSources = [];
        if (!$forceReset) {
            $processedSources = fileSession::getUserCache($cacheKey, 2);
        } else {
            // 强制重新监控，清除相关缓存
            fileSession::deleteUserCache($cacheKey, 2);
            echo "已清除{$cacheKey}监控进度缓存</br>";
        }

        // 构建查询条件
        $SQL = [];
        if (!empty($processedSources)) {
            $SQL['id[!]'] = $processedSources;
        }
        $SQL['ext1'] = 1;
        $SQL['LIMIT'] = [0, $num]; // 获取指定数量的货源

        // 获取货源列表
        if (!is_object($DB) || !method_exists($DB, 'select')) {
            echo "数据库连接错误！</br>";
            return ['sources' => [], 'processed_sources' => []];
        }
        $sourceList = $DB->select('url', '*', $SQL);
        if (empty($sourceList)) {
            fileSession::deleteUserCache($cacheKey, 2);
            return ['sources' => [], 'processed_sources' => []];
        }

        $sourcesData = [];
        foreach ($sourceList as $source) {
            // 获取本地商品
            if (!is_object($DB) || !method_exists($DB, 'select')) {
                echo "数据库连接错误，跳过货源ID：{$source['id']}</br>";
                continue;
            }
            $localGoods = $DB->select('goods', '*', ['jj' => 1, 'aid' => $source['id']]);

            // 获取对接商品缓存数据
            $remoteGoods = fileSession::getUserCache($source['class_name'] . 'GoodsList_' . $source['id'], 2);
            if (empty($remoteGoods)) {
                echo "获取货源ID {$source['id']} 的对接商品数据……</br>";
                $goodsListResponse = getGoodsArr(['id' => $source['id'], 'name' => '', 'page' => 1, 'size' => 100000000], 2, 2);
                if (empty($goodsListResponse) || !isset($goodsListResponse['data'])) {
                    echo "对接商品数据获取失败，跳过此货源</br>";
                    continue;
                } else {
                    $remoteGoods = $goodsListResponse['data'];
                    // 缓存完整商品列表
                    fileSession::addUserCache($source['class_name'] . 'GoodsList_' . $source['id'], $remoteGoods, (60 * $conf['xcsc']), 2);
                }
            }

            $sourcesData[] = [
                'source_info' => $source,
                'local_goods' => $localGoods ? $localGoods : [],
                'remote_goods' => $remoteGoods
            ];

            // 将处理过的货源加入缓存
            $processedSources[] = $source['id'];
        }

        return [
            'sources' => $sourcesData,
            'processed_sources' => $processedSources
        ];
    }

    /**
     * 处理价格监控
     * @param mixed $DB 数据库连接
     * @param array $sourceInfo 货源信息
     * @param array $localGoods 本地商品列表
     * @param array $remoteGoods 对接站商品列表
     * @return array 处理结果统计
     */
    private static function processPriceMonitoring($DB, $sourceInfo, $localGoods, $remoteGoods)
    {
        $priceUpdateCount = 0;
        $processedCount = 0;

        // 为本地商品建立索引 (以kid为键)
        $localGoodsIndex = [];
        if (!empty($localGoods)) {
            foreach ($localGoods as $localGood) {
                $localGoodsIndex[$localGood['kid']] = $localGood;
            }
        }

        echo "开始价格监控，本地商品：" . count($localGoods) . " 个，对接站商品：" . count($remoteGoods) . " 个</br>";

        // 批量更新数据收集
        $batchUpdateData = [];

        // 遍历对接站商品，检查价格变化
        foreach ($remoteGoods as $remoteGood) {
            $remoteCid = $remoteGood['cid'];
            $remoteName = $remoteGood['name'];
            $remotePrice = floatval($remoteGood['price']);
            $processedCount++;

            // 检查本地是否存在此商品
            if (isset($localGoodsIndex[$remoteCid])) {
                $localGood = $localGoodsIndex[$remoteCid];
                $localPrice = floatval($localGood['price']);

                // 解析商品的拓展参数，获取加价规则
                $extendData = [];
                if (!empty($localGood['extend'])) {
                    $extendJson = is_string($localGood['extend']) ? $localGood['extend'] : json_encode($localGood['extend']);
                    $extendData = json_decode($extendJson, true);
                    if (!is_array($extendData)) {
                        $extendData = [];
                    }
                }

                // 获取加价规则参数
                $priceMonitorType = isset($extendData['price_monitor_type']) ? intval($extendData['price_monitor_type']) : 0;
                $priceMonitorValue = isset($extendData['price_monitor_value']) ? floatval($extendData['price_monitor_value']) : 0;

                // 计算加价后的价格
                $finalPrice = $remotePrice; // 默认不加价
                if ($priceMonitorType > 0 && $priceMonitorValue > 0) {
                    if ($priceMonitorType == 1) {
                        // 百分比加价：云端价格 × (1 + value / 100)
                        $finalPrice = $remotePrice * (1 + $priceMonitorValue / 100);
                    } else if ($priceMonitorType == 2) {
                        // 固定值加价：云端价格 + value
                        $finalPrice = $remotePrice + $priceMonitorValue;
                    }
                    // 保留两位小数
                    $finalPrice = round($finalPrice, 2);
                }

                // 价格调整逻辑
                $needUpdate = false;
                $newPrice = $localPrice;

                if ($localPrice < $remotePrice) {
                    // 情况1：本地价格低于云端价格，直接设置为加价后的价格
                    $needUpdate = true;
                    $newPrice = $finalPrice;
                } else if ($localPrice >= $remotePrice) {
                    // 情况2：本地价格高于或等于云端价格
                    if ($localPrice < $finalPrice) {
                        // 本地价格低于加价后的价格，设置为加价后的价格
                        $needUpdate = true;
                        $newPrice = $finalPrice;
                    }
                    // 如果本地价格已经高于或等于加价后的价格，则保持不变
                }

                // 如果需要更新价格
                if ($needUpdate && $newPrice != $localPrice) {
                    $batchUpdateData[] = [
                        'id' => $localGood['id'],
                        'price' => $newPrice,
                        'name' => $remoteName,
                        'cid' => $remoteCid,
                        'old_price' => $localPrice,
                        'remote_price' => $remotePrice,
                        'final_price' => $finalPrice,
                        'price_monitor_type' => $priceMonitorType,
                        'price_monitor_value' => $priceMonitorValue
                    ];
                }
            }
        }

        // 执行批量价格更新
        if (!empty($batchUpdateData)) {
            echo "准备更新 " . count($batchUpdateData) . " 个商品价格...</br>";
            foreach ($batchUpdateData as $updateItem) {
                $updateResult = $DB->update(
                    'goods',
                    ['price' => $updateItem['price']],
                    ['id' => $updateItem['id']]
                );

                if ($updateResult->rowCount() > 0) {
                    $priceInfo = "";
                    if ($updateItem['price_monitor_type'] > 0) {
                        $typeText = $updateItem['price_monitor_type'] == 1 ? "百分比" : "固定值";
                        $priceInfo = " [云端:{$updateItem['remote_price']}, 加价规则:{$typeText}({$updateItem['price_monitor_value']}), 加价后:{$updateItem['final_price']}]";
                    }
                    echo "✓ 商品调价：{$updateItem['name']} (ID:{$updateItem['cid']}) {$updateItem['old_price']} -> {$updateItem['price']}{$priceInfo}</br>";
                    $priceUpdateCount++;
                }
            }
        } else {
            echo "没有需要更新价格的商品</br>";
        }

        return [
            'priceUpdate' => $priceUpdateCount,
            'processed' => $processedCount
        ];
    }

    /**
     * 处理商品状态监控（上下架）
     * @param mixed $DB 数据库连接
     * @param array $sourceInfo 货源信息
     * @param array $localGoods 本地商品列表
     * @param array $remoteGoods 对接站商品列表
     * @return array 处理结果统计
     */
    private static function processGoodsStatusMonitoring($DB, $sourceInfo, $localGoods, $remoteGoods)
    {
        $newGoodsCount = 0;
        $offlineCount = 0;
        $reOnlineCount = 0;

        // 为本地商品建立索引 (以kid为键)
        $localGoodsIndex = [];
        if (!empty($localGoods)) {
            foreach ($localGoods as $localGood) {
                $localGoodsIndex[$localGood['kid']] = $localGood;
            }
        }

        // 为对接站商品建立索引 (以cid为键)
        $remoteGoodsIndex = [];
        foreach ($remoteGoods as $remoteGood) {
            $remoteGoodsIndex[$remoteGood['cid']] = $remoteGood;
        }

        echo "开始状态监控，本地商品：" . count($localGoods) . " 个，对接站商品：" . count($remoteGoods) . " 个</br>";

        // 批量操作数据收集
        $batchInsertData = [];
        $batchReOnlineData = [];

        // 1. 处理新商品上架和重新上架
        foreach ($remoteGoods as $remoteGood) {
            $remoteCid = $remoteGood['cid'];
            $remoteName = $remoteGood['name'];
            $remotePrice = floatval($remoteGood['price']);

            if (isset($localGoodsIndex[$remoteCid])) {
                // 商品存在，检查是否需要重新上架
                $localGood = $localGoodsIndex[$remoteCid];
                if ($localGood['code'] == 0) {
                    $batchReOnlineData[] = [
                        'id' => $localGood['id'],
                        'name' => $remoteName,
                        'cid' => $remoteCid
                    ];
                }
            } else {
                // 商品不存在，需要添加
                $batchInsertData[] = [
                    'aid' => $sourceInfo['id'],
                    'name' => $remoteName,
                    'kid' => $remoteCid,
                    'price' => $remotePrice,
                    'cid' => 1, // 默认分类
                    'code' => 1, // 上架状态
                    'sort' => 0,
                    'jj' => 0,
                    'sd' => 0,
                    'state' => 0,
                    'input' => '[  {    "label": "学校",    "types": 1,    "placeholder": "请输入学校",    "readonly": false  },  {    "label": "账号",    "types": 1,    "placeholder": "请输入账号",    "readonly": false  },  {    "label": "密码",    "types": 1,    "placeholder": "请输入密码",    "readonly": false  },  {    "label": "课程ID",    "types": 3,    "placeholder": "请点击查询课程按钮",    "readonly": true  },  {    "label": "课程名字",    "types": 4,    "placeholder": "请点击查询课程按钮",    "readonly": true  }]',
                    'extend' => json_encode([
                        'platform' => $remoteCid,
                        'input' => 'school,user,pass,kcid,kcname'
                    ])
                ];
            }
        }

        // 2. 批量插入新商品
        if (!empty($batchInsertData)) {
            echo "准备上架 " . count($batchInsertData) . " 个新商品...</br>";

            // 分批插入，每批100条
            $batchSize = 100;
            $batches = array_chunk($batchInsertData, $batchSize);

            foreach ($batches as $batchIndex => $batch) {
                try {
                    $insertResult = $DB->insert('goods', $batch);
                    $insertedCount = $insertResult->rowCount();
                    $newGoodsCount += $insertedCount;
                    echo "✓ 第" . ($batchIndex + 1) . "批：成功上架 {$insertedCount} 个商品</br>";
                } catch (Exception $e) {
                    echo "✗ 第" . ($batchIndex + 1) . "批上架失败：" . $e->getMessage() . "</br>";
                }
            }
        }

        // 3. 批量重新上架
        if (!empty($batchReOnlineData)) {
            echo "准备重新上架 " . count($batchReOnlineData) . " 个商品...</br>";
            $reOnlineIds = array_column($batchReOnlineData, 'id');

            $updateResult = $DB->update(
                'goods',
                ['code' => 1],
                ['id' => $reOnlineIds]
            );

            $reOnlineCount = $updateResult->rowCount();
            foreach ($batchReOnlineData as $item) {
                echo "✓ 商品重新上架：{$item['name']} (ID:{$item['cid']})</br>";
            }
        }

        // 4. 处理下架逻辑
        $batchOfflineIds = [];
        foreach ($localGoods as $localGood) {
            $localKid = $localGood['kid'];
            $localName = $localGood['name'];

            // 如果本地商品在对接站不存在且当前是上架状态，则下架
            if (!isset($remoteGoodsIndex[$localKid]) && $localGood['code'] == 1) {
                $batchOfflineIds[] = $localGood['id'];
            }
        }

        // 批量下架商品
        if (!empty($batchOfflineIds)) {
            echo "准备下架 " . count($batchOfflineIds) . " 个商品...</br>";
            $updateResult = $DB->update(
                'goods',
                ['code' => 0],
                ['id' => $batchOfflineIds]
            );

            $offlineCount = $updateResult->rowCount();
            echo "✓ 成功下架 {$offlineCount} 个商品</br>";
        }

        return [
            'newGoods' => $newGoodsCount,
            'offline' => $offlineCount,
            'reOnline' => $reOnlineCount
        ];
    }

    /**
     * 处理单页商品数据
     * @param bool $incrementalCheck 是否为增量检查模式（只检查状态，不添加新商品）
     * @param string $ext4Whitelist 允许监控的商品ID白名单（逗号分隔）
     */
    private static function processGoodsPage($DB, $Res, $GoodsArr, $GoodsList, $page = 1, $incrementalCheck = false, $ext4Whitelist = '')
    {
        // 统计变量
        $newGoodsCount = 0;
        $offlineCount = 0;
        $reOnlineCount = 0;
        $existingGoodsCount = 0; // 已存在商品数量

        // 解析白名单
        $allowedKids = [];
        $hasWhitelist = false;
        if (!empty($ext4Whitelist)) {
            $allowedKids = array_map('trim', explode(',', $ext4Whitelist));
            $allowedKids = array_filter($allowedKids);
            $hasWhitelist = !empty($allowedKids);
        }

        // 1. 为本地商品建立索引 (以kid为键)
        $localGoodsIndex = [];
        if (!empty($GoodsArr)) {
            foreach ($GoodsArr as $localGood) {
                $localGoodsIndex[$localGood['kid']] = $localGood;
            }
        }

        // 2. 为对接站商品建立索引 (以cid为键)
        $remoteGoodsIndex = [];
        foreach ($GoodsList as $remoteGood) {
            $remoteGoodsIndex[$remoteGood['cid']] = $remoteGood;
        }

        // 批量插入数据收集
        $batchInsertData = [];
        $batchReOnlineData = [];

        // 3. 遍历对接站商品，处理新商品上架和重新上架
        foreach ($GoodsList as $remoteGood) {
            $remoteCid = $remoteGood['cid'];
            $remoteName = $remoteGood['name'];
            $remotePrice = floatval($remoteGood['price']);

            // 如果本地商品列表为空且不是增量检查模式，直接上架所有商品
            if (empty($GoodsArr) && !$incrementalCheck) {
                // 收集新商品数据，准备批量插入
                $batchInsertData[] = [
                    'aid' => $Res['id'],
                    'name' => $remoteName,
                    'kid' => $remoteCid,
                    'price' => $remotePrice,
                    'cid' => 1, // 默认分类
                    'code' => 1, // 上架状态
                    'sort' => 0,
                    'jj' => 0,
                    'sd' => 0,
                    'state' => 0,
                    'input' => '[  {    "label": "学校",    "types": 1,    "placeholder": "请输入学校",    "readonly": false  },  {    "label": "账号",    "types": 1,    "placeholder": "请输入账号",    "readonly": false  },  {    "label": "密码",    "types": 1,    "placeholder": "请输入密码",    "readonly": false  },  {    "label": "课程ID",    "types": 3,    "placeholder": "请点击查询课程按钮",    "readonly": true  },  {    "label": "课程名字",    "types": 4,    "placeholder": "请点击查询课程按钮",    "readonly": true  }]',
                    'extend' => json_encode([
                        'platform' => $remoteCid,
                        'input' => 'school,user,pass,kcid,kcname'
                    ])
                ];
            } else {
                // 本地有商品时，检查是否已存在
                if (isset($localGoodsIndex[$remoteCid])) {
                    // 商品存在，统计已存在商品
                    $existingGoodsCount++;
                    $localGood = $localGoodsIndex[$remoteCid];

                    // 如果本地商品已下架但对接站存在，重新上架
                    if ($localGood['code'] == 0) {
                        $batchReOnlineData[] = [
                            'id' => $localGood['id'],
                            'name' => $remoteName,
                            'cid' => $remoteCid
                        ];
                    }
                } else {
                    // 商品在对接站存在但本地不存在，需要添加
                    if (true) { // 总是添加缺失的商品，无论是否增量检查模式
                        $batchInsertData[] = [
                            'aid' => $Res['id'],
                            'name' => $remoteName,
                            'kid' => $remoteCid,
                            'price' => $remotePrice,
                            'cid' => 1, // 默认分类
                            'code' => 1, // 上架状态
                            'sort' => 0,
                            'jj' => 0,
                            'sd' => 0,
                            'state' => 0,
                            'input' => '[  {    "label": "学校",    "types": 1,    "placeholder": "请输入学校",    "readonly": false  },  {    "label": "账号",    "types": 1,    "placeholder": "请输入账号",    "readonly": false  },  {    "label": "密码",    "types": 1,    "placeholder": "请输入密码",    "readonly": false  },  {    "label": "课程ID",    "types": 3,    "placeholder": "请点击查询课程按钮",    "readonly": true  },  {    "label": "课程名字",    "types": 4,    "placeholder": "请点击查询课程按钮",    "readonly": true  }]',
                            'extend' => json_encode([
                                'platform' => $remoteCid,
                                'input' => 'school,user,pass,kcid,kcname'
                            ])
                        ];
                    }
                }
            }
        }

        // 执行批量操作
        echo "开始执行批量操作...</br>";

        // 显示处理统计
        echo "<strong>处理统计：</strong></br>";
        echo "新商品待插入：" . count($batchInsertData) . " 个</br>";
        echo "商品待重新上架：" . count($batchReOnlineData) . " 个</br>";
        echo "已存在商品：" . $existingGoodsCount . " 个</br>";

        // 批量插入新商品（现在增量检查模式下也会插入缺失的商品）
        if (!empty($batchInsertData)) {
            if ($incrementalCheck) {
                echo "增量检查模式：发现 " . count($batchInsertData) . " 个缺失商品，准备补充...</br>";
            } else {
                echo "准备批量插入 " . count($batchInsertData) . " 个新商品...</br>";
            }

            // 分批插入，每批100条
            $batchSize = 100;
            $batches = array_chunk($batchInsertData, $batchSize);

            foreach ($batches as $batchIndex => $batch) {
                try {
                    $insertResult = $DB->insert('goods', $batch);
                    $insertedCount = $insertResult->rowCount();
                    $newGoodsCount += $insertedCount;
                    echo "✓ 第" . ($batchIndex + 1) . "批：成功插入 {$insertedCount} 个商品</br>";
                } catch (Exception $e) {
                    echo "✗ 第" . ($batchIndex + 1) . "批插入失败：" . $e->getMessage() . "</br>";
                }
            }
        }

        // 显示实际插入结果
        if (!empty($batchInsertData)) {
            echo "</br><strong>插入结果：</strong></br>";
            echo "计划插入：" . count($batchInsertData) . " 个</br>";
            echo "实际插入成功：" . $newGoodsCount . " 个</br>";
            if ($newGoodsCount != count($batchInsertData)) {
                echo "插入失败：" . (count($batchInsertData) - $newGoodsCount) . " 个</br>";
            }
        }


        // 批量重新上架
        if (!empty($batchReOnlineData)) {
            echo "准备批量重新上架 " . count($batchReOnlineData) . " 个商品...</br>";
            $reOnlineIds = array_column($batchReOnlineData, 'id');

            $updateResult = $DB->update(
                'goods',
                ['code' => 1],
                ['id' => $reOnlineIds]
            );

            $reOnlineCount = $updateResult->rowCount();
            foreach ($batchReOnlineData as $item) {
                echo "✓ 商品重新上架：{$item['name']} (ID:{$item['cid']})</br>";
            }
        }

        // 4. 遍历本地商品，处理下架逻辑（只在第一页处理，避免重复）
        if ($page == 1) {
            $batchOfflineIds = [];
            foreach ($GoodsArr as $localGood) {
                $localKid = $localGood['kid'];
                $localName = $localGood['name'];

                // 如果设置了白名单，只下架白名单内的商品；否则下架所有不存在的商品
                $shouldCheckOffline = true;
                if ($hasWhitelist) {
                    // 有白名单时，只检查白名单内的商品
                    $shouldCheckOffline = in_array($localKid, $allowedKids);
                }

                // 如果本地商品在对接站不存在且当前是上架状态，则下架
                if ($shouldCheckOffline && !isset($remoteGoodsIndex[$localKid]) && $localGood['code'] == 1) {
                    $batchOfflineIds[] = $localGood['id'];
                }
            }

            // 批量下架商品
            if (!empty($batchOfflineIds)) {
                echo "准备批量下架 " . count($batchOfflineIds) . " 个商品...</br>";
                if ($hasWhitelist) {
                    echo "（仅检查白名单内的商品）</br>";
                }
                $updateResult = $DB->update(
                    'goods',
                    ['code' => 0],
                    ['id' => $batchOfflineIds]
                );

                $offlineCount = $updateResult->rowCount();
                echo "✓ 成功下架 {$offlineCount} 个商品</br>";
            }
        }

        return [
            'newGoods' => $newGoodsCount,
            'offline' => $offlineCount,
            'reOnline' => $reOnlineCount,
            'existing' => $existingGoodsCount
        ];
    }

    /**
     * 检测商品列表中重复的kid
     * @param array $goodsList 商品列表
     * @return array 包含重复统计信息的数组
     */
    private static function detectDuplicateKids($goodsList)
    {
        $kidCounts = [];
        $duplicates = [];
        $uniqueGoods = [];
        $seenKids = [];

        // 统计每个kid出现的次数
        foreach ($goodsList as $good) {
            $kid = $good['cid']; // 使用cid作为kid

            if (!isset($kidCounts[$kid])) {
                $kidCounts[$kid] = [];
            }
            $kidCounts[$kid][] = $good;
        }

        // 找出重复的kid和唯一商品
        foreach ($kidCounts as $kid => $items) {
            if (count($items) > 1) {
                // 发现重复
                $duplicates[$kid] = $items;
                // 只保留第一个商品（可以根据价格或其他条件选择）
                $uniqueGoods[] = $items[0];
            } else {
                // 唯一商品
                $uniqueGoods[] = $items[0];
            }
        }

        $totalItems = count($goodsList);
        $duplicateCount = $totalItems - count($uniqueGoods);

        return [
            'duplicates' => $duplicates,
            'uniqueGoods' => $uniqueGoods,
            'duplicateCount' => $duplicateCount,
            'uniqueCount' => count($uniqueGoods),
            'totalCount' => $totalItems
        ];
    }
}
