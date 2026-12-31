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


namespace app\common\repositories\store\order;


use app\common\dao\store\order\StoreCartDao;
use app\common\repositories\BaseRepository;
use app\common\repositories\store\coupon\StoreCouponProductRepository;
use app\common\repositories\store\coupon\StoreCouponRepository;
use app\common\repositories\store\product\ProductRepository;
use app\common\repositories\system\sms\SystemExchangeRateRepository;
use app\common\repositories\user\UserVisitRepository;
use think\exception\ValidateException;

/**
 * Class StoreCartRepository
 * @package app\common\repositories\store\order
 * @author xaboy
 * @day 2020/5/30
 * @mixin StoreCartDao
 */
class StoreCartRepository extends BaseRepository
{
    /**
     * StoreCartRepository constructor.
     * @param StoreCartDao $dao
     */
    public function __construct(StoreCartDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @param $uid
     * @return array
     * @author Qinii
     */
    public function getList($uid)
    {
        $res = $this->dao
            ->getAll($uid)
            ->append(['checkCartProduct', 'UserPayCount', 'ActiveSku', 'attrValue', 'attr']);
        $make = app()->make(ProductRepository::class);
        $res->map(function ($item) use ($make) {
            $item['attr'] = $make->detailAttr($item['attr']);
        });
        return $this->checkCartList($res, $uid);
    }

    public function getDateList($page, $limit,$date,$times = [])
    {
        $list = $this->dao
            ->getDateAll($page, $limit,$date,$times);
        $arr = $list['list'];
        $visit = app()->make(UserVisitRepository::class);
        foreach ($arr as $k=>$v){
            $user_visit = $visit->getLast($v['uid']);
            if($user_visit && $user_visit['type'] == 'product'){
                $arr[$k]['last_content'] = '产品页ID：'.$user_visit['type_id'];
            }else{
                $arr[$k]['last_content'] = isset($user_visit['content']) ? $user_visit['content'] : '/';
            }
        }
        $list['list'] = $arr;
        return $list;
        return $this->checkCartList($res, 0);
    }


    public function checkCartList($res, $hasCoupon = 0)
    {
        $arr = $fail = [];
        $product_make = app()->make(ProductRepository::class);
        foreach ($res as $item) {
            $item['product']['price'] = get_exchange($item['product']['price']);
            if($item['ActiveSku']){
                $item['ActiveSku']['price'] = isset($item['ActiveSku']['price']) ? get_exchange($item['ActiveSku']['price']) : 0;
                $item['ActiveSku']['ot_price'] = isset($item['ActiveSku']['ot_price']) ? get_exchange($item['ActiveSku']['ot_price']) : 0;
            }
            if($item['productAttr']){
                $item['productAttr']['price'] = isset($item['productAttr']['price']) ? get_exchange($item['productAttr']['price']) : 0;
                $item['productAttr']['freight'] = isset($item['productAttr']['freight']) ? get_exchange($item['productAttr']['freight']) : 0;
                $item['productAttr']['clearance'] = isset($item['productAttr']['clearance']) ? get_exchange($item['productAttr']['clearance']) : 0;
            }

            $price = $item['productAttr']['price'];
            if($item['order_class'] == 2){
                foreach ($item['attrValue'] as $k=>$v){
                    if($item['productAttr']['unique'] == $v['unique'])
                        $price = $v['i_price'];
                }
                $item['productAttr']['price'] = get_exchange($price);
            }
            $item['productAttr']['ot_price'] = get_exchange($item['productAttr']['ot_price']);
            if($item['productAttr']['ot_price'] > $item['productAttr']['price']){
                $item['productAttr']['discount'] = round((((float)$item['productAttr']['ot_price'] - (float)$item['productAttr']['price']) / (float)$item['productAttr']['ot_price']) * 100 , 0);
            }else{
                $item['productAttr']['discount'] = 0;
            }
            if (!$item['checkCartProduct'] && $item['order_class'] != 2) {
                if($item['product_type'] == 0) $item['product'] = $product_make->getFailProduct($item['product_id']);
                $fail[] = $item;
            } else {
                $merchantData = $item['merchant']->append(['openReceipt'])->toArray();

                unset($item['merchant']);
                $coupon_make = app()->make(StoreCouponRepository::class);
                if (!isset($arr[$item['mer_id']])) {
                    if ($hasCoupon)
                        $merchantData['hasCoupon'] = $coupon_make->validMerCouponExists($item['mer_id'], $hasCoupon);
                    $arr[$item['mer_id']] = $merchantData;
                }
                if ($hasCoupon && !$arr[$item['mer_id']]['hasCoupon']) {
                    $couponIds = app()->make(StoreCouponProductRepository::class)->productByCouponId([$item['product']['product_id']]);
                    $arr[$item['mer_id']]['hasCoupon'] = count($couponIds) ? $coupon_make->validProductCouponExists([$item['product']['product_id']], $hasCoupon) : 0;
                }
                $arr[$item['mer_id']]['list'][] = $item;
            }
        }
        $list = array_values($arr);
        return compact('list', 'fail');
    }

    /**
     * 获取单条购物车信息
     * @Author:Qinii
     * @Date: 2020/5/30
     * @param int $id
     * @return mixed
     */
    public function getOne(int $id,int $uid)
    {
        $where = [$this->dao->getPk() => $id,'is_del'=>0,'is_fail'=>0,'is_pay'=>0,'uid' => $uid];
        return ($this->dao->getWhere($where));
    }

    /**
     *  查看相同商品的sku是存在
     * @param $sku
     * @param $uid
     * @author Qinii
     */
    public function getCartByProductSku($sku,$uid)
    {
        $where = ['is_del'=>0,'is_fail'=>0,'is_new'=>0,'is_pay'=>0,'uid' => $uid,'product_type' => 0,'product_attr_unique' => $sku];
        return ($this->dao->getWhere($where));
    }


    public function getProductById($productId)
    {
        $where = [
            'is_del' =>0,
            'is_new'=>0,
            'is_pay'=>0,
            'product_id'=>$productId
        ];
        return $this->dao->getWhereCount($where);
    }

    public function getUserById($uid)
    {
        $where = [
            'is_del' =>0,
            'uid'=>$uid
        ];
        return $this->dao->getWhereCount($where);
    }

    public function idsByKey($allCartIds){
        return $this->dao->idsByKey($allCartIds);
    }

    public function linkIdByKey($linkId){
        return $this->dao->linkIdByKey($linkId);
    }

    public function getProductIds($cartIds){
        return $this->dao->getProductIds($cartIds);
    }
}
