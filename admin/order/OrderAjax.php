<?php


if (!defined('IN_APP')) { http_response_code(403); exit; }
class OrderAjax
{
    /**
     * 删除订单
     * @param array $Data 请求数据
     */
    public static function delWk($Data)
    {
        global $DB;
        
        if (empty($Data['id'])) {
            dies(-1, "条件错误，删除失败！");
        }
        
        $Re = $DB->delete('order', ['id' => $Data['id']])->rowCount();
        if ($Re) {
            dies(1, "成功删除了 $Re 条记录！");
        }
        dies(1, "删除失败");
    }

    /**
     * 清理全部订单
     */
    public static function clearAllOrders()
    {
        global $DB;
        
        // 清理全部订单
        $count = $DB->count('order');
        if ($count == 0) {
            dies(-1, "暂无订单数据需要清理！");
        }
        $Re = $DB->delete('order', [])->rowCount();
        if ($Re) {
            dies(1, "成功清理了 $Re 条订单记录！");
        }
        dies(-1, "清理失败！");
    }

    /**
     * 获取订单数据
     * @param array $Data 请求数据
     */
    public static function getWkData($Data)
    {
        global $DB;
        
        test(['id|e'], '', $Data);

        $Res = $DB->get('order', '*', ['id' => $Data['id']]);

        $OrderData = json_decode($Res['data'], true);
        $Goods = $DB->get('goods', '*', ['id' => $OrderData['pt']]);
        $Res['cname'] = empty($Goods['name']) ? '商品不存在' : $Goods['name'];

        $Hy = $DB->get('url', '*', ['id' => $Goods['aid']]);
        $Hy['url'] = UrlVerify($Hy['url'], 3);
        $Res['urls'] = empty($Hy) ? '商品不存在' : $Hy['url'];

        $Res['input'] = getGoodsInput($Goods);
        $Res['value'] = json_decode($Res['value'], true);

        // 获取商品的拆分符配置
        $splitChar = ','; // 默认使用英文逗号
        if (!empty($Goods['extend'])) {
            $extendData = json_decode($Goods['extend'], true);
            if (isset($extendData['split_char'])) {
                $splitChar = $extendData['split_char'];
            }
        }
        $Res['split_char'] = $splitChar;

        dier(['code' => 1, 'data' => $Res]);
    }

    /**
     * 获取课程数据
     * @param array $Data 请求数据
     */
    public static function getCourses($Data)
    {
        global $DB;
        
        test(['page|e', 'size|e'], '', $Data);
        $page = max(1, intval($Data['page']));
        $size = max(1, min(200, intval($Data['size'])));
        $offset = ($page === 1) ? 0 : (($page - 1) * $size);
        $sortDir = adminSqlSortDir(AdminMain::obj_default('sort', 'DESC'));

        $where = [
            'sh' => 1,
            'sh_code' => 0,
        ];
        if (!empty($Data['name'])) {
            $where['user[~]'] = (string) $Data['name'];
        }
        $count = (int) $DB->count('order', $where);
        $where['ORDER'] = ['id' => $sortDir];
        $where['LIMIT'] = [$offset, $size];
        $Con = $DB->select('order', '*', $where) ?: [];
        foreach ($Con as $k => $v) {
            $Goods = $DB->get('goods', '*', ['id' => $v['pt']]);
            $Con[$k]['input'] = getGoodsInput($Goods);
            $Con[$k]['value'] = explode("|", $v['value']);
        }
        dier(['code' => 1, 'data' => $Con, 'count' => $count]);
    }

}