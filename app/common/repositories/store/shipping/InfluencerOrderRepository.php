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

use app\common\model\store\shipping\InfluencerOrder;
use app\common\repositories\BaseRepository;
use app\common\dao\store\shipping\InfluencerOrderDao as dao;
use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use think\facade\Db;


/**
 * Class ExpressRepository
 * @package app\common\repositories\store\shipping
 * @day 2026/8/11
 * @mixin dao
 */
class InfluencerOrderRepository extends BaseRepository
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
     * @day  2026/8/11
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
        $query = $query->alias('o')->field('o.*,i.name,COALESCE(NULLIF(o.influencer_id, 0), l.influencer_id) AS attribution_influencer_id,l.link_type,l.type_id,l.utm_source,IFNULL(so.total_price - so.total_postage, o.pay_price) AS commission_base,so.status,so.paid AS order_paid,so.total_postage')
        ->leftJoin('influencer_link l', 'l.influencer_link_id = o.influencer_link_id')
        ->leftJoin('influencer i','i.influencer_id=COALESCE(NULLIF(o.influencer_id, 0), l.influencer_id)')
        ->leftJoin('StoreOrder so','so.order_id=o.order_id');
        $count = $query->count();
        $list = $query->page($page, $limit)->select()->toArray();
        foreach ($list as &$item) {
            $item['commission_status'] = $this->commissionStatus((int)$item['settle_status']);
            $item['order_payment_status'] = (int)($item['order_paid'] ?? 0) === 2 ? 'paid' : 'unpaid';
            $item['attribution_source'] = (int)($item['attribution_type'] ?? 0) === 2 ? 'coupon' : 'link';
        }
        unset($item);

        return compact('count', 'list');
    }

    public function detail(int $orderId, int $influencerId): ?array
    {
        $order = Db::name('influencer_order')
            ->alias('io')
            ->leftJoin('influencer_link l', 'l.influencer_link_id = io.influencer_link_id')
            ->leftJoin('store_order so', 'so.order_id = io.order_id')
            ->where('io.order_id', $orderId)
            ->whereRaw(
                '((io.attribution_type = ? AND io.influencer_id = ?) OR (io.attribution_type = ? AND l.influencer_id = ?))',
                [2, $influencerId, 1, $influencerId]
            )
            ->field('io.*,l.link_code,l.ref_url,l.utm_source,so.paid AS order_paid,so.status AS order_status,so.pay_time,so.total_postage,IFNULL(so.total_price - so.total_postage, io.pay_price) AS commission_base')
            ->find();
        if (!$order) {
            return null;
        }
        $data = is_array($order) ? $order : $order->toArray();
        $productIds = array_values(array_unique(array_filter(array_map(
            'intval',
            explode(',', (string)$data['product_id'])
        ))));
        $data['products'] = $productIds
            ? Db::name('store_product')->whereIn('product_id', $productIds)->field('product_id,store_name,image')->select()->toArray()
            : [];
        $data['commission_status'] = $this->commissionStatus((int)$data['settle_status']);
        $data['order_payment_status'] = (int)($data['order_paid'] ?? 0) === 2 ? 'paid' : 'unpaid';
        $data['attribution_source'] = (int)($data['attribution_type'] ?? 0) === 2 ? 'coupon' : 'link';
        return $data;
    }

    private function commissionStatus(int $status): string
    {
        return [
            0 => 'unpaid',
            1 => 'withdrawable',
            2 => 'pending_settlement',
            3 => 'offset'
        ][$status] ?? 'unknown';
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


    public function idFind($id){
        return InfluencerOrder::getDB()->where('order_id',$id)->find();
    }


    public function idGetLinkInfo($ids, int $influencerId = 0){
        return $this->dao->getUnpaidStats($ids, $influencerId);
    }
}
