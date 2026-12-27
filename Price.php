<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
include_once 'fun.ajax.php';

/**
 * 获取用户购买商品的成本价格
 * 
 * 价格计算顺序（与 getUserGoodsSalePrice 保持一致）：
 * 1. 商品默认售价价格（price字段）
 * 2. 等级折扣（先应用等级折扣）
 * 3. 管理员全局调价（全局加价）
 * 4. 多份折扣（如果有）
 * 5. 商品等级专属价格（一旦设置用户的价格就是这个定死）
 * 6. 状态通知加价（用户可选）
 * 
 * 注意：成本价格不包含上级调价和分站调价
 * 
 * @param int $goodsId 商品ID
 * @param array $orderData 下单信息（订单数据数组，格式与 calculatePrice 函数中的 $Data 参数相同）
 * @param array|false $User 当前用户信息（false 表示游客）
 * @param array|false $judge 当前分站信息（false 表示主站或无分站）
 * @return float 返回商品的成本单价（已考虑等级折扣、全局加价、多份折扣、状态监控价格，不含上级调价和分站调价）
 */
function getUserGoodsCost($goodsId, $orderData, $User = false, $judge = false)
{
    global $DB, $conf;

    // 参数验证
    if (empty($goodsId) || $goodsId <= 0) {
        return 0;
    }

    // 获取商品信息
    $Goods = $DB->get('goods', '*', ['id' => $goodsId, 'code' => 1]);
    if (!$Goods) {
        return 0;
    }

    // 如果没有传入用户信息，尝试从全局获取
    if ($User === false) {
        global $UserData;
        $User = $UserData ? $UserData : false;
    }

    // 确保 $orderData 包含必要的字段
    if (!isset($orderData['pt'])) {
        $orderData['pt'] = '';
    }
    if (!isset($orderData['pay'])) {
        $orderData['pay'] = '';
    }
    if (!isset($orderData['type'])) {
        $orderData['type'] = '';
    }
    if (!isset($orderData['money_token'])) {
        $orderData['money_token'] = '';
    }
    if (!isset($orderData['notificationType'])) {
        $orderData['notificationType'] = '';
    }
    if (!isset($orderData['notificationParam'])) {
        $orderData['notificationParam'] = '';
    }

    // 计算订单份数
    // 判断商品类型：自营商品（deliver=2）统一按1份计算，网课商品（deliver=1）根据分隔符计算份数
    if (isset($Goods['deliver']) && $Goods['deliver'] == 2) {
        // 自营商品，统一1份
        $orderNum = 1;
    } else {
        // 网课商品，根据分隔符计算份数
        $orderNum = 1;
        $InputDetails = getGoodsInputDetails($Goods);
        $splitChar = ',';
        if (!empty($Goods['extend'])) {
            $extendData = json_decode($Goods['extend'], true);
            if (isset($extendData['split_char']) && !empty($extendData['split_char'])) {
                $splitChar = $extendData['split_char'];
            }
        }

        foreach ($InputDetails as $index => $field) {
            if (isset($field['types']) && $field['types'] == 4) {
                // 课程内容字段，检查是否有拆分符分隔
                if (!empty($orderData[$index])) {
                    $courseContent = trim($orderData[$index]);
                    if (strpos($courseContent, $splitChar) !== false) {
                        $contentParts = explode($splitChar, $courseContent);
                        $orderNum = count($contentParts);
                    }
                }
                break;
            }
        }
    }

    // 1. 商品默认售价价格（price字段）
    $Price = (float) ((isset($Goods['price']) ? $Goods['price'] : 0));
    if ($Price <= 0) {
        return 0;
    }

    // 2. 检查是否有等级专属价格
    $has_grade_price = false;
    $Goods['price_list'] = (isset($Goods['price_list']) ? $Goods['price_list'] : '[]');
    if (!empty($Goods['price_list'])) {
        $Goods['price_list'] = json_decode($Goods['price_list'], true);
    }

    // 检查是否有等级专属价格（但先不应用，等后面再判断）
    $grade_id = $User ? ((isset($User['grade']) ? $User['grade'] : 1)) : 1;
    $gradeIndex = $grade_id - 1;

    if (isset($Goods['price_list'][$gradeIndex]) && !empty($Goods['price_list'][$gradeIndex])) {
        $has_grade_price = true;
    } else if (count($Goods['price_list']) > 0) {
        // 从当前等级往下找，直到找到有值的等级价格
        for ($i = $gradeIndex - 1; $i >= 0; $i--) {
            if (isset($Goods['price_list'][$i]) && !empty($Goods['price_list'][$i])) {
                $has_grade_price = true;
                break;
            }
        }
    }

    // 获取等级折扣模式配置（默认为1）
    // mode==1: (默认售价 - 等级折扣) + 全局加价
    // mode==2: (默认售价 + 全局加价) - 等级折扣
    $gradeDiscountMode = isset($conf['grade_discount_mode']) ? (int)$conf['grade_discount_mode'] : 1;

    // 根据模式决定等级折扣和全局加价的应用顺序
    if ($gradeDiscountMode == 2) {
        // 模式2：先全局加价，再等级折扣
        
        // 2-1. 先应用管理员全局调价
        $filterIds = explode('|', (isset($conf['filter_id']) ? $conf['filter_id'] : ''));
        if (!in_array($goodsId, $filterIds)) {
            $addNum = (float) ((isset($conf['addNum']) ? $conf['addNum'] : 0));
            $priceType = (int) ((isset($conf['priceType']) ? $conf['priceType'] : 1));
            switch ($priceType) {
                case 1:
                    // 百分比加价
                    $Price = JiaShang($Price, $addNum);
                    break;
                case 2:
                    // 固定值加价
                    $Price = $Price + $addNum;
                    break;
            }
        }
        $Price = round($Price, 2);

        // 2-2. 再应用等级折扣
        if (!$has_grade_price && !in_array($goodsId, explode(",", (isset($conf['gids']) ? $conf['gids'] : '')))) {
            $Price = round($Price, 2);
            // 获取用户等级：游客默认为1级
            $userGrade = 1;
            if ($User && !empty($User['grade'])) {
                $userGrade = (int)$User['grade'];
            }

            $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
            if (count($Grade) >= $userGrade) {
                $gradeData = $Grade[$userGrade - 1];
                switch ($gradeData['type']) {
                    case 1:
                        // 百分比折扣
                        $Price = JianQu($Price, $gradeData['value']);
                        break;
                    case 2:
                        // 固定金额折扣
                        $Price = $Price - $gradeData['value'];
                        break;
                }
            }
        }

        $Price = round($Price, 2);
        if ($Price < 0) $Price = 0;
        
    } else {
        // 模式1（默认）：先等级折扣，再全局加价
        
        // 2-1. 先应用等级折扣
        if (!$has_grade_price && !in_array($goodsId, explode(",", (isset($conf['gids']) ? $conf['gids'] : '')))) {
            $Price = round($Price, 2);
            // 获取用户等级：游客默认为1级
            $userGrade = 1;
            if ($User && !empty($User['grade'])) {
                $userGrade = (int)$User['grade'];
            }

            $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
            if (count($Grade) >= $userGrade) {
                $gradeData = $Grade[$userGrade - 1];
                switch ($gradeData['type']) {
                    case 1:
                        // 百分比折扣
                        $Price = JianQu($Price, $gradeData['value']);
                        break;
                    case 2:
                        // 固定金额折扣
                        $Price = $Price - $gradeData['value'];
                        break;
                }
            }
        }

        $Price = round($Price, 2);
        if ($Price < 0) $Price = 0;

        // 2-2. 再应用管理员全局调价
        $filterIds = explode('|', (isset($conf['filter_id']) ? $conf['filter_id'] : ''));
        if (!in_array($goodsId, $filterIds)) {
            $addNum = (float) ((isset($conf['addNum']) ? $conf['addNum'] : 0));
            $priceType = (int) ((isset($conf['priceType']) ? $conf['priceType'] : 1));
            switch ($priceType) {
                case 1:
                    // 百分比加价
                    $Price = JiaShang($Price, $addNum);
                    break;
                case 2:
                    // 固定值加价
                    $Price = $Price + $addNum;
                    break;
            }
        }
        $Price = round($Price, 2);
    }

    // 4. 先检查多份折扣（多份折扣优先级最高）
    $hasMultiDiscount = false;
    if (!empty($Goods['discounts'])) {
        $discountsList = array();
        foreach (explode(',', $Goods['discounts']) as $discount) {
            $parts = explode('|', $discount);
            if (count($parts) >= 2) {
                $discountsList[] = array((int) $parts[0], (float) $parts[1]);
            }
        }
        usort($discountsList, function ($a, $b) {
            if ($a[0] == $b[0]) {
                return 0;
            }
            return ($a[0] < $b[0]) ? 1 : -1;
        });

        foreach ($discountsList as $discount) {
            $threshold = $discount[0];
            $price = $discount[1];
            if ($orderNum >= $threshold) {
                $Price = $price;
                $hasMultiDiscount = true;
                break;
            }
        }
    }
    $Price = round($Price, 2);

    // 5. 商品等级专属价格（仅在没有多份折扣时应用）
    if (!$hasMultiDiscount && $has_grade_price) {
        $gradeIndex = $grade_id - 1;
        if (isset($Goods['price_list'][$gradeIndex]) && !empty($Goods['price_list'][$gradeIndex])) {
            // 当前等级有专属价格
            $Price = round($Goods['price_list'][$gradeIndex], 2);
        } else if (count($Goods['price_list']) > 0) {
            // 从当前等级往下找，直到找到有值的等级价格
            for ($i = $gradeIndex - 1; $i >= 0; $i--) {
                if (isset($Goods['price_list'][$i]) && !empty($Goods['price_list'][$i])) {
                    $Price = round($Goods['price_list'][$i], 2);
                    break;
                }
            }
        }
    }

    // 6. 状态通知加价（用户可选）
    $notificationParam = (isset($orderData['notificationParam']) ? $orderData['notificationParam'] : '');
    if (((isset($Goods['state']) ? $Goods['state'] : 0)) == 1 && ((isset($Goods['state_price']) ? $Goods['state_price'] : 0)) > 0 && !empty($notificationParam)) {
        $Price += (float) $Goods['state_price'];
    }

    // 返回单价（不乘以份数）
    return round($Price, 2);
}

/**
 * 获取用户购买商品的成本价格（含分站调价和上级调价）
 * 
 * @param int $goodsId 商品ID
 * @param array $orderData 下单信息（订单数据数组，格式与 calculatePrice 函数中的 $Data 参数相同）
 * @param array|false $User 当前用户信息（false 表示游客）
 * @param array|false $judge 当前分站信息（false 表示主站或无分站）
 * @return float 返回商品的成本单价（已考虑等级折扣、全局加价、多份折扣、状态监控价格、分站调价和上级调价）
 */
function getUserGoodsCostWithAdjust($goodsId, $orderData, $User = false, $judge = false)
{
    global $DB;

    // 参数验证
    if (empty($goodsId) || $goodsId <= 0) {
        return 0;
    }

    // 获取商品信息（fzjj 函数需要）
    $Goods = $DB->get('goods', '*', ['id' => $goodsId, 'code' => 1]);
    if (!$Goods) {
        return 0;
    }

    // 如果没有传入分站信息，尝试从全局获取
    if ($judge === false) {
        global $judge;
    }

    // 如果没有传入用户信息，尝试从全局获取
    if ($User === false) {
        global $UserData;
        $User = $UserData ? $UserData : false;
    }

    // 先调用原有函数获取基础成本（不含分站调价和上级调价）
    $baseCost = getUserGoodsCost($goodsId, $orderData, $User, $judge);

    if ($baseCost <= 0) {
        return 0;
    }

    // 应用分站调价和上级调价（fzjj 函数会自动处理所有调价逻辑）
    $costWithAdjust = fzjj($baseCost, $User, $goodsId, $orderData, $Goods);

    return round($costWithAdjust, 2);
}

/**
 * 应用上级调价（简化版，只实现涨价和降价）
 * 
 * @param float $price 当前价格
 * @param int $goodsId 商品ID
 * @param array|false $User 当前用户信息（false 表示游客）
 * @return float 返回调价后的价格
 */
/**
 * 根据调价规则计算价格
 *
 * @param float $basePrice 计算调价的基础价格
 * @param array $priceAdjust 调价规则
 * @return float
 */
function calculatePriceByAdjustRule($basePrice, $priceAdjust)
{
    if ($basePrice <= 0 || empty($priceAdjust)) {
        return round(max($basePrice, 0), 2);
    }

    $adjustType = isset($priceAdjust['adjust_type']) ? (int)$priceAdjust['adjust_type'] : 2;
    $operationType = isset($priceAdjust['operation_type']) ? (int)$priceAdjust['operation_type'] : 1;
    $adjustValue = floatval((isset($priceAdjust['adjust_value']) ? $priceAdjust['adjust_value'] : 0));

    if ($adjustType == 1 && $adjustValue < 1) {
        $adjustValue = $adjustValue * 100;
    }

    if ($operationType == 1) {
        // 涨价
        if ($adjustType == 1) {
            $basePrice = $basePrice + ($basePrice * ($adjustValue / 100));
        } else {
            $basePrice = $basePrice + $adjustValue;
        }
    } else {
        // 降价
        if ($adjustType == 1) {
            $basePrice = $basePrice - ($basePrice * ($adjustValue / 100));
        } else {
            $basePrice = $basePrice - $adjustValue;
        }
    }

    if ($basePrice < 0) {
        $basePrice = 0;
    }

    return round($basePrice, 2);
}

/**
 * 应用上级调价（基础价格为上级成本价）
 *
 * @param float $price 当前基础价格（上级成本）
 * @param int $goodsId 商品ID
 * @param array|false $User 当前用户信息（false 表示游客）
 * @return float 返回调价后的价格
 */
function applyParentPriceAdjust($price, $goodsId, $User = false)
{
    global $DB, $conf;

    // 参数验证
    if ($price <= 0 || empty($goodsId) || $goodsId <= 0) {
        return $price;
    }

    // 检查分站功能是否开启：只有开启is_sub才允许使用上级加价规则
    if (!isset($conf['is_sub']) || $conf['is_sub'] != '1') {
        // is_sub关闭，跳过上级加价规则，直接返回原价
        return $price;
    }

    // 如果没有传入用户信息，尝试从全局获取
    if ($User == false) {
        global $UserData;
        $User = $UserData ? $UserData : false;
    }

    if ($User) {
        // 获取上级用户ID
        $parentUserId = intval($User['up']);
    } else {
        global $judge;
        $parentUserId = $judge['id'];
    }

    // 查询上级的调价规则
    $parentPriceAdjust = $DB->get('fz_price_adjust', '*', [
        'user_id' => $parentUserId,
        'goods_id' => $goodsId
    ]);

    // 如果没有调价规则，返回原价
    if (!$parentPriceAdjust) {
        return $price;
    }

    return calculatePriceByAdjustRule($price, $parentPriceAdjust);
}

/**
 * 应用分站调价（简化版，只实现涨价和降价）
 * 
 * @param float $price 当前价格
 * @param int $goodsId 商品ID
 * @param array|false $User 当前用户信息（false 表示游客）
 * @param array|false $judge 当前分站信息（false 表示主站或无分站）
 * @return float 返回调价后的价格
 */
function applyFzPriceAdjust($price, $goodsId, $User = false, $judge = false)
{
    global $DB, $conf;

    // 参数验证
    if ($price <= 0 || empty($goodsId) || $goodsId <= 0) {
        return $price;
    }

    // 检查分站功能是否开启：只有开启is_sub才允许使用分站长调价功能
    if (!isset($conf['is_sub']) || $conf['is_sub'] != '1') {
        // is_sub关闭，跳过分站长调价，直接返回原价
        return $price;
    }

    // 如果没有传入分站信息，尝试从全局获取
    if ($judge === false) {
        global $judge;
    }

    // 如果没有传入用户信息，尝试从全局获取
    if ($User === false) {
        global $UserData;
        $User = $UserData ? $UserData : false;
    }

    // 获取分站长ID
    $fzUserId = 0;

    if ($conf['zhuzhan'] == href(1)) {
        // 主站模式
        if ($User && isset($User['up']) && $User['up'] > 0) {
            // 用户已登录且有上线，从上线获取分站长ID
            $fzUserId = $User['up'];
        } else if ($judge && isset($judge['id'])) {
            // 游客访问主站但通过分站链接访问，从 $judge 获取
            $fzUserId = $judge['id'];
        }
    } else {
        // 分站模式，从 $judge['id'] 获取分站长ID
        if ($judge && isset($judge['id'])) {
            $fzUserId = $judge['id'];
        }
    }

    // 如果没有分站长ID，返回原价
    if ($fzUserId <= 0) {
        return $price;
    }

    // 判断当前分站长是否是自己（分站长自己访问时，不应用调价）
    if ($User && isset($User['id']) && $fzUserId == $User['id']) {
        return $price;
    }

    // 查询分站调价规则
    $priceAdjust = $DB->get('fz_price_adjust', '*', [
        'user_id' => $fzUserId,
        'goods_id' => $goodsId
    ]);

    // 如果没有调价规则，返回原价
    if (!$priceAdjust) {
        return $price;
    }

    // 计算调价后的价格
    $adjustValue = floatval($priceAdjust['adjust_value']);
    $priceAfterAdjust = $price;

    if ($priceAdjust['operation_type'] == 1) {
        // 涨价
        if ($priceAdjust['adjust_type'] == 1) {
            // 百分比涨价
            if ($adjustValue < 1) {
                $adjustValue = $adjustValue * 100;
            }
            $priceAfterAdjust = round($price + ($price * ($adjustValue / 100)), 2);
        } else {
            // 固定值涨价
            $priceAfterAdjust = round($price + $adjustValue, 2);
        }
    } else {
        // 降价
        if ($priceAdjust['adjust_type'] == 1) {
            // 百分比降价
            $priceAfterAdjust = round($price - ($price * ($adjustValue / 100)), 2);
        } else {
            // 固定值降价
            $priceAfterAdjust = round($price - $adjustValue, 2);
        }
    }

    // 确保价格不为负数
    if ($priceAfterAdjust < 0) {
        $priceAfterAdjust = 0;
    }

    // 根据涨价/降价逻辑决定是否使用调价后的价格
    if ($priceAdjust['operation_type'] == 1) {
        // 涨价：直接使用调价后的价格
        return $priceAfterAdjust;
    } else {
        // 降价：如果调价后的价格低于当前价格，使用调价后的价格
        if ($priceAfterAdjust < $price) {
            return $priceAfterAdjust;
        }
        // 如果调价后的价格高于或等于当前价格，返回原价
        return $price;
    }
}

/**
 * 获取商品售价（销售价格）
 * 
 * 价格计算顺序：
 * 有上级的用户：
 *   1. 上级成本价
 *   2. 上级调价规则
 *   3. 状态通知加价
 * 
 * 无上级的用户（顶级用户/游客）：
 *   1. 基础价格：优先使用商品等级专属价格，如无则使用商品默认售价+等级折扣
 *   2. 管理员全局调价
 *   3. 分站长调价
 *   4. 状态通知加价
 * 
 * @param int $goodsId 商品ID
 * @param array $orderData 下单信息（订单数据数组，格式与 calculatePrice 函数中的 $Data 参数相同）
 * @param array|false $User 当前用户信息（false 表示游客）
 * @param array|false $judge 当前分站信息（false 表示主站或无分站）
 * @return float 返回商品的售价单价（已考虑所有价格因素）
 */
function getUserGoodsSalePrice($goodsId, $orderData, $User = false, $judge = false)
{
    global $DB, $conf;

    // 参数验证
    if (empty($goodsId) || $goodsId <= 0) {
        return 0;
    }

    // 获取商品信息
    $Goods = $DB->get('goods', '*', ['id' => $goodsId, 'code' => 1]);
    if (!$Goods) {
        return 0;
    }

    // 如果没有传入分站信息，尝试从全局获取，如果还没有则从用户的上级获取
    if ($judge == false) {
        // 如果全局也没有分站信息，且用户有上级，则从用户的上级获取分站信息
        if ($User && isset($User['up']) && $User['up'] > 0) {
            $judge = $DB->get('user', '*', ['id' => $User['up']]);
        } else if (!$User) {
            global $judge;
        }
    }
    // 确保 $orderData 包含必要的字段
    if (!isset($orderData['pt'])) {
        $orderData['pt'] = '';
    }
    if (!isset($orderData['pay'])) {
        $orderData['pay'] = '';
    }
    if (!isset($orderData['type'])) {
        $orderData['type'] = '';
    }
    if (!isset($orderData['money_token'])) {
        $orderData['money_token'] = '';
    }
    if (!isset($orderData['notificationType'])) {
        $orderData['notificationType'] = '';
    }
    if (!isset($orderData['notificationParam'])) {
        $orderData['notificationParam'] = '';
    }

    $DataRes = setOrder($orderData);
    
    // 判断商品类型：自营商品（deliver=2）统一按1份计算，网课商品（deliver=1）根据分隔符计算份数
    if (isset($Goods['deliver']) && $Goods['deliver'] == 2) {
        // 自营商品，统一1份
        $orderNum = 1;
    } else {
        // 网课商品，根据分隔符计算份数
        $orderNum = calculateOrderNum($Goods, $DataRes['input']);
    }

    // 判断是否有上级（包括登录用户的上级 或 游客访问分站时的分站长）
    // 注意：只有开启is_sub分站功能时，才使用上级定价逻辑
    $hasParent = false;
    $parentUser = null;
    $parentUserId = 0;

    // 检查分站功能是否开启
    $isSubEnabled = (isset($conf['is_sub']) && $conf['is_sub'] == '1');

    if ($isSubEnabled) {
        // 分站功能已开启，检查用户上级关系
        if ($User && isset($User['up']) && $User['up'] > 0) {
            // 已登录用户且有上级
            $hasParent = true;
            $parentUserId = $User['up'];
            $parentUser = $DB->get('user', '*', ['id' => $parentUserId]);
        } else if (!$User && $judge && isset($judge['id'])) {
            // 游客访问分站，分站长作为上级
            $hasParent = true;
            $parentUserId = $judge['id'];
            $parentUser = $judge;
        }
    } else {
        // 分站功能已关闭，忽略上级关系，使用普通定价
        // $hasParent 保持为 false
    }

    // 分支处理：有上级 vs 无上级
    if ($hasParent) {
        // ===== 有上级的用户（包括游客访问分站）：忽略等级专属价格，直接基于上级成本价计算 =====
        $parentCostPrice = 0;

        if ($parentUser) {
            $parentCostPrice = getUserGoodsCost($goodsId, $orderData, $parentUser, $judge);
        }

        // 如果上级成本价为0，则使用商品默认售价作为基础
        if ($parentCostPrice <= 0) {
            $parentCostPrice = (float) ((isset($Goods['price']) ? $Goods['price'] : 0));
            if ($parentCostPrice <= 0) {
                return 0;
            }
        }

        // 应用上级调价规则
        $Price = applyParentPriceAdjust($parentCostPrice, $goodsId, $User);

        // 检查上级余额是否足够支付补贴
        $Res = getPriceAdjustRecord($parentUserId, $goodsId, $orderData, $judge);
        if ($Res && $Res['price_after_adjust'] < $Res['cost_price']) {
            if ($Res['User']['money'] < ($Res['cost_price'] - $Res['price_after_adjust'])) {
                $Price = $parentCostPrice;
            }
        }

        $Price = round($Price, 2);
    } else {
        // ===== 无上级的用户：优先检查多份折扣，如无则应用等级专属价格或默认售价+等级折扣 =====
        
        // 1. 先检查是否有多份折扣（多份折扣优先级最高）
        $hasMultiDiscount = false;
        $multiDiscountPrice = 0;
        if (!empty($Goods['discounts'])) {
            $discountsList = array();
            foreach (explode(',', $Goods['discounts']) as $discount) {
                $parts = explode('|', $discount);
                if (count($parts) >= 2) {
                    $discountsList[] = array((int) $parts[0], (float) $parts[1]);
                }
            }
            // 按份数从大到小排序
            usort($discountsList, function ($a, $b) {
                if ($a[0] == $b[0]) {
                    return 0;
                }
                return ($a[0] < $b[0]) ? 1 : -1;
            });

            // 检查是否满足多份折扣条件
            foreach ($discountsList as $discount) {
                $threshold = $discount[0];
                $discountPrice = $discount[1];
                if ($orderNum >= $threshold) {
                    // 满足多份折扣条件，使用折扣单价
                    $hasMultiDiscount = true;
                    $multiDiscountPrice = $discountPrice;
                    break;
                }
            }
        }

        if ($hasMultiDiscount) {
            // 使用多份折扣单价
            $Price = $multiDiscountPrice;
        } else {
            // 没有多份折扣，使用等级专属价格或默认售价
            
            // 获取用户等级信息
            $grade_id = $User ? ((isset($User['grade']) ? $User['grade'] : 1)) : 1;
            $gradeIndex = $grade_id - 1;

            // 检查是否有等级专属价格
            $has_grade_price = false;
            $grade_price = 0;
            $Goods['price_list'] = (isset($Goods['price_list']) ? $Goods['price_list'] : '[]');
            if (!empty($Goods['price_list'])) {
                $Goods['price_list'] = json_decode($Goods['price_list'], true);
            }

            if (isset($Goods['price_list'][$gradeIndex]) && !empty($Goods['price_list'][$gradeIndex])) {
                $has_grade_price = true;
                $grade_price = round($Goods['price_list'][$gradeIndex], 2);
            } else if (count($Goods['price_list']) > 0) {
                // 从当前等级往下找，直到找到有值的等级价格
                for ($i = $gradeIndex - 1; $i >= 0; $i--) {
                    if (isset($Goods['price_list'][$i]) && !empty($Goods['price_list'][$i])) {
                        $has_grade_price = true;
                        $grade_price = round($Goods['price_list'][$i], 2);
                        break;
                    }
                }
            }

            // 2. 基础价格：等级专属价格 OR 商品默认售价+等级折扣/全局加价
            if ($has_grade_price) {
                // 使用等级专属价格作为基础价格
                $Price = $grade_price;
            } else {
                // 使用商品默认售价
                $Price = (float) ((isset($Goods['price']) ? $Goods['price'] : 0));
                if ($Price <= 0) {
                    return 0;
                }

                // 获取等级折扣模式配置（默认为1）
                // mode==1: (默认售价 - 等级折扣) + 全局加价
                // mode==2: (默认售价 + 全局加价) - 等级折扣
                $gradeDiscountMode = isset($conf['grade_discount_mode']) ? (int)$conf['grade_discount_mode'] : 1;

                if ($gradeDiscountMode == 2) {
                    // 模式2：先全局加价，再等级折扣
                    
                    // 2-1. 先应用管理员全局调价
                    $filterIds = explode('|', (isset($conf['filter_id']) ? $conf['filter_id'] : ''));
                    if (!in_array($goodsId, $filterIds)) {
                        $addNum = (float) ((isset($conf['addNum']) ? $conf['addNum'] : 0));
                        $priceType = (int) ((isset($conf['priceType']) ? $conf['priceType'] : 1));
                        switch ($priceType) {
                            case 1:
                                // 百分比加价
                                $Price = JiaShang($Price, $addNum);
                                break;
                            case 2:
                                // 固定值加价
                                $Price = $Price + $addNum;
                                break;
                        }
                    }
                    $Price = round($Price, 2);

                    // 2-2. 再应用等级折扣
                    if (!in_array($goodsId, explode(",", (isset($conf['gids']) ? $conf['gids'] : '')))) {
                        $Price = round($Price, 2);
                        // 获取用户等级：游客默认为1级
                        $userGrade = 1;
                        if ($User && !empty($User['grade'])) {
                            $userGrade = (int)$User['grade'];
                        }

                        $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
                        if (count($Grade) >= $userGrade) {
                            $gradeData = $Grade[$userGrade - 1];
                            switch ($gradeData['type']) {
                                case 1:
                                    // 百分比折扣
                                    $Price = JianQu($Price, $gradeData['value']);
                                    break;
                                case 2:
                                    // 固定金额折扣
                                    $Price = $Price - $gradeData['value'];
                                    break;
                            }
                        }
                    }

                    $Price = round($Price, 2);
                    if ($Price < 0) $Price = 0;
                    
                } else {
                    // 模式1（默认）：先等级折扣，再全局加价
                    
                    // 2-1. 先应用等级折扣
                    if (!in_array($goodsId, explode(",", (isset($conf['gids']) ? $conf['gids'] : '')))) {
                        $Price = round($Price, 2);
                        // 获取用户等级：游客默认为1级
                        $userGrade = 1;
                        if ($User && !empty($User['grade'])) {
                            $userGrade = (int)$User['grade'];
                        }

                        $Grade = $DB->select('grade', '*', ['ORDER' => ['id' => 'ASC']]);
                        if (count($Grade) >= $userGrade) {
                            $gradeData = $Grade[$userGrade - 1];
                            switch ($gradeData['type']) {
                                case 1:
                                    // 百分比折扣
                                    $Price = JianQu($Price, $gradeData['value']);
                                    break;
                                case 2:
                                    // 固定金额折扣
                                    $Price = $Price - $gradeData['value'];
                                    break;
                            }
                        }
                    }

                    $Price = round($Price, 2);
                    if ($Price < 0) $Price = 0;

                    // 2-2. 再应用管理员全局调价
                    $filterIds = explode('|', (isset($conf['filter_id']) ? $conf['filter_id'] : ''));
                    if (!in_array($goodsId, $filterIds)) {
                        $addNum = (float) ((isset($conf['addNum']) ? $conf['addNum'] : 0));
                        $priceType = (int) ((isset($conf['priceType']) ? $conf['priceType'] : 1));
                        switch ($priceType) {
                            case 1:
                                // 百分比加价
                                $Price = JiaShang($Price, $addNum);
                                break;
                            case 2:
                                // 固定值加价
                                $Price = $Price + $addNum;
                                break;
                        }
                    }

                    $Price = round($Price, 2);
                    if ($Price < 0) $Price = 0;
                }
            }
        }

        // 4. 分站长调价（在多份折扣或常规价格基础上应用）
        $Price = applyFzPriceAdjust($Price, $goodsId, $User, $judge);
        $Price = round($Price, 2);
    }

    // 4. 状态通知加价（用户可选）- 所有用户都适用
    $notificationParam = (isset($orderData['notificationParam']) ? $orderData['notificationParam'] : '');
    if (((isset($Goods['state']) ? $Goods['state'] : 0)) == 1 && ((isset($Goods['state_price']) ? $Goods['state_price'] : 0)) > 0 && !empty($notificationParam)) {
        $Price += (float) $Goods['state_price'];
    }

    // 返回单价（不乘以份数）
    return round($Price, 2) * $orderNum;
}

/**
 * 获取调价记录
 * 
 * @param int $userId 用户ID
 * @param int $goodsId 商品ID
 * @param array $orderData 可选，下单信息（用于计算成本价格和默认售价，如果不传则使用默认值）
 * @param array|false $judge 可选，分站信息（如果不传则自动获取）
 * @return array|false 返回调价记录数组，包含：
 *   - adjust_type: 调价方式（1=百分比，2=固定值）
 *   - operation_type: 调价类型（1=涨价，2=降价）
 *   - adjust_value: 调价数值
 *   - cost_price: 该用户的成本价格（不含调价）
 *   - default_sale_price: 商品默认售价（price字段）
 *   - price_after_adjust: 调价后的价格（以上级成本为基础 ± 调价）
 *   如果没有调价记录，返回 false
 */
function getPriceAdjustRecord($userId, $goodsId, $orderData = [], $judge = false)
{
    global $DB;

    // 参数验证
    if (empty($userId) || $userId <= 0 || empty($goodsId) || $goodsId <= 0) {
        return false;
    }

    $Goods = $DB->get('goods', '*', ['id' => $goodsId]);

    // 查询调价记录
    $priceAdjust = $DB->get('fz_price_adjust', '*', [
        'user_id' => $userId,
        'goods_id' => $goodsId
    ]);

    // 如果没有调价记录，返回 false
    if (!$priceAdjust) {
        return false;
    }

    // 获取用户信息
    $User = $DB->get('user', '*', ['id' => $userId]);
    if (!$User) {
        return false;
    }

    // 如果没有传入分站信息，尝试从全局获取，如果还没有则从用户的上级获取
    if ($judge === false) {
        // 如果全局也没有分站信息，且用户有上级，则从用户的上级获取分站信息
        if ($User && isset($User['up']) && $User['up'] > 0) {
            $judge = $DB->get('user', '*', ['id' => $User['up']]);
        } else {
            global $judge;
        }
    }

    // 确保 $orderData 包含必要的字段
    if (!isset($orderData['pt'])) {
        $orderData['pt'] = '';
    }
    if (!isset($orderData['pay'])) {
        $orderData['pay'] = '';
    }
    if (!isset($orderData['type'])) {
        $orderData['type'] = '';
    }
    if (!isset($orderData['money_token'])) {
        $orderData['money_token'] = '';
    }
    if (!isset($orderData['notificationType'])) {
        $orderData['notificationType'] = '';
    }
    if (!isset($orderData['notificationParam'])) {
        $orderData['notificationParam'] = '';
    }

    if ($User['up'] > 0) {
        $U = $DB->get('user', '*', ['id' => $User['up']]);
    } else {
        $U = $User;
    }

    // 获取该用户的成本价格（不含调价）
    $costPrice = getUserGoodsCost($goodsId, $orderData, $U);
    if ($costPrice <= 0) {
        return false;
    }

    // 获取商品默认售价（用于返回前端展示）
    $defaultSalePrice = $Goods['price'];
    if ($defaultSalePrice <= 0) {
        return false;
    }

    // 计算调价后的价格（以上级成本为基准）
    $adjustValue = floatval($priceAdjust['adjust_value']);
    if ($priceAdjust['adjust_type'] == 1 && $adjustValue < 1) {
        $adjustValue = $adjustValue * 100;
    }
    $priceAfterAdjust = calculatePriceByAdjustRule($costPrice, $priceAdjust);

    // 返回调价记录信息
    return [
        'User' => $U,
        'adjust_type' => (int)$priceAdjust['adjust_type'],        // 调价方式：1=百分比，2=固定值
        'operation_type' => (int)$priceAdjust['operation_type'],    // 调价类型：1=涨价，2=降价
        'adjust_value' => round($adjustValue, 2),                 // 调价数值
        'cost_price' => round($costPrice, 2),                      // 该用户的成本价格（不含调价）
        'default_sale_price' => round($defaultSalePrice, 2),       // 默认售价（调用getUserGoodsSalePrice获取）
        'price_after_adjust' => round($priceAfterAdjust, 2)        // 调价后的价格（上级成本 ± 调价）
    ];
}
