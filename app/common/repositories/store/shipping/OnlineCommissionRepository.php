<?php

// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2020 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------

namespace app\common\repositories\store\shipping;

use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\OnlineCommissionDao as dao;
use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\product\ProductRepository;


/**
 * Class ExpressRepository
 * @package app\common\repositories\store\shipping
 * @day 2020/6/13
 * @mixin dao
 */
class OnlineCommissionRepository extends BaseRepository
{

    /**
     * ExpressRepository constructor.
     * @param dao $dao
     */
    public function __construct(dao $dao)
    {
        $this->dao = $dao;
    }


    /**
     * @param int $value
     * @return bool
     * @author Blue
     * @day  2023/8/10
     */
    public function fieldExists(int $value)
    {
        return $this->dao->merFieldExists($this->dao->getPk(),$value);
    }

    /**
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Blue
     */
    public function search(array $where,int $page, int $limit)
    {
        $query = $this->dao->search($where);
        $query = $query->alias('c')->field('c.*,o.partner,l.online_id,so.real_name,so.order_sn')
        ->leftJoin('online_link l', 'l.link_id = c.link_id')
        ->leftJoin('online o','l.online_id=o.online_id')
        ->leftJoin('StoreOrder so','c.order_id=so.order_id');
        $count = $query->count();
        $list = $query->page($page, $limit)->select();
        $platform = [
            1 => 'TikTok',
            2 => 'Facebook',
            3 => 'Twitter',
            4 => 'Pinterest',
            5 => 'Youtube',
            6 => 'Instagram',
        ];
        foreach ($list as $k=>$v){
            if($v['source'] != 0){
                $list[$k]['source'] = $platform[$v['source']];
            }else{
                $list[$k]['source'] = '独立站';
            }
        }
        return compact('count', 'list');
    }

    public function editStatus($orderId,$data){
        return $this->dao->orderIdUpdate($orderId,$data);
    }

    public function idGetInfo($id,$where)
    {
        // 1. 获取佣金表中所有关联的订单ID（去重）
        $commissions = $this->dao->linkIn($id,$where);

        $orderIds = array_unique($commissions->column('order_id'));

        // 2. 获取所有相关订单信息（订单ID、购物车ID串、支付状态）
        $orderRepository = app()->make(StoreOrderRepository::class);
        $orders = $orderRepository->getCarIds($orderIds);


        $pay_total = 0;
        $unpay_total = 0;
        foreach ($orders as $order) {
            if($order['paid'] == 2){
                $pay_total += (float)$order['total_price'];
            }else{
                $unpay_total += (float)$order['total_price'];
            }
        }


        // 4. 初始化统计数据
        $stats = [
            'cart_count' => 0,      // 加购次数（购物车记录数）
            'cart_num_total' => 0,   // 加购数量（商品总数）
            'cart_amount_total' => 0, // 加购金额（商品总金额）
            'order_count' => 0,      // 订单总数
            'paid_count' => 0,       // 已支付订单数
            'unpaid_count' => 0,     // 未支付订单数
            'pay_total_price' => $pay_total,     // 已支付金额
            'unpay_total_price' => $unpay_total,     // 未支付金额
        ];

        foreach ($orders as $order) {
            $stats['order_count']++;
            if ($order['paid'] == 2) {
                $stats['paid_count']++;
            } else {
                $stats['unpaid_count']++; // 支付状态为0或其他均视为未支付
            }
        }

        $storeCart = app()->make(StoreCartRepository::class);
        $cartList = $storeCart->linkIdByKey($id);
        $stats['cart_count'] = count($cartList);
        foreach ($cartList as $k=>$v){
            $stats['cart_num_total'] += (int)$v['cart_num'];
            $stats['cart_amount_total'] += ((int)$v['cart_num'] * (float)$v['price']);
        }

        return $stats;
    }

}
