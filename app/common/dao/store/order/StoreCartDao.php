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


namespace app\common\dao\store\order;


use app\common\dao\BaseDao;
use app\common\model\BaseModel;
use app\common\model\store\order\StoreCart;
use app\common\model\user\UserAddress;
use app\common\repositories\system\sms\SystemExchangeRateRepository;
use think\Collection;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\model\Relation;

class StoreCartDao extends BaseDao
{

    protected function getModel(): string
    {
        return StoreCart::class;
    }

    public function test()
    {
        return StoreCart::getDB()->with(['product' => function (Relation $query) {
            $query->where('store_name', '儿童节礼物');
        }])->select();
    }

    /**
     * @param array $ids
     * @param $uid
     * @param int|null $merId
     * @return array
     * @author xaboy
     * @day 2020/6/5
     */
    public function validIntersection(array $ids, $uid, int $merId = null): array
    {
        return StoreCart::getDB()->whereIn('cart_id', $ids)
            ->when($merId, function ($query, $merId) {
                $query->where('mer_id', $merId);
            })
            ->where('is_del', 0)
            ->where('is_fail', 0)
            ->where('is_pay', 0)
            ->where('uid', $uid)
            ->column('cart_id');
    }

    /**
     * @Author:Qinii
     * @Date: 2020/6/1
     * @param int $uid
     * @return mixed
     */
    public function getAll(int $uid)
    {
        $lang = get_multi_lang();

        $query = ($this->getModel())::where(['uid' => $uid, 'is_del' => 0, 'is_new' => 0, 'is_pay' => 0])
            ->with([
                'product' => function ($query) use($lang){
                    if (strcmp($lang, 'chinese') != 0)
                        $query->field("product_id,image,store_name_$lang as store_name,is_show,status,is_del,unit_name_$lang as unit_name,price,mer_status,is_used,product_type,cate_id");
                    else
                        $query->field("product_id,image,store_name,is_show,status,is_del,unit_name,price,mer_status,is_used,product_type,cate_id");
                },
                'productAttr' => function ($query) use($lang){
                    if (strcmp($lang, 'chinese') != 0)
                        $query->field("product_id,stock,price,unique,sku_$lang as sku,image,ot_price");
                    else
                        $query->field('product_id,stock,price,unique,sku,image,ot_price');
                },
                'merchant' => function ($query) use($lang){
                    if (strcmp($lang, 'chinese') != 0)
                        $query->field("mer_id,mer_name_$lang as mer_name,mer_state,mer_avatar,is_trader,type_id")->with(['type_name']);
                    else
                        $query->field("mer_id,mer_name as mer_name,mer_state,mer_avatar,is_trader,type_id")->with(['type_name']);
                }
            ])->select();
        $list = $query->filter(function ($item){
            return $item->productAttr && !empty($item->productAttr->toArray());
        });
        $list = $list->values();
        return $list;
    }

    public function getDateAll($page, $limit,$date,$times)
    {
        //where(['is_del' => 0])->
        $query = ($this->getModel())::when($date, function ($query, $date) use($times){
                getModelTime($query, $date, 'create_time','-',$times);
            })
            ->with([
                'product' => function ($query){
                    $query->field("product_id,image,store_name as store_name,is_show,status,is_del,unit_name as unit_name,price,mer_status,is_used,product_type");
               },
                'productAttr' => function ($query) {
                    $query->field('product_id,stock,price,unique,sku,image');
                },
                'merchant' => function ($query) {
                    $query->field("mer_id,mer_name as mer_name,mer_state,mer_avatar,is_trader,type_id")->with(['type_name']);
                },
                'user' => function ($query) {
                    $query->field("uid,facebook_pixel");
                }
            ]);
        $count = $query->count();
        $list = $query->page($page, $limit)->order('cart_id DESC')->select()
            ->append(['checkCartProduct', 'UserPayCount', 'ActiveSku', 'attrValue', 'attr']);
        return compact('count', 'list');
    }

    public function cartIbByData(array $ids, int $uid, ?UserAddress $address)
    {
        return StoreCart::getDb()->where('uid', $uid)->with(['product' => function (Relation $query) use ($address) {
            $lang = get_multi_lang();
            if (strcmp($lang,'chinese') != 0){
                $str = "unit_name_$lang as unit_name";

            }else{
                $str = 'unit_name';
            }
            $query->field("product_id,image,store_name,store_name_english,store_name_spanish,is_show,status,is_del,$str,price,mer_status,temp_id,give_coupon_ids,is_gift_bag,is_used,product_type,old_product_id,integral_rate,delivery_way,delivery_free,to_days,to_days_int");
            if ($address) {
                /*
                $cityIds = array_filter([$address->province_id, $address->city_id, $address->district_id, $address->street_id]);
                $query->with(['temp' => ['region' => function (Relation $query) use ($cityIds) {
                    $query->where(function ($query) use ($cityIds) {
                        foreach ($cityIds as $v) {
                            $query->whereOr('city_id', 'like', "%/{$v}/%");
                        }
                        $query->whereOr('city_id', '0');
                    })->order('shipping_template_region_id DESC')->withLimit(1);
                }, 'undelives' => function ($query) use ($cityIds) {
                    foreach ($cityIds as $v) {
                        $query->whereOr('city_id', 'like', "%/{$v}/%");
                    }
                }, 'free' => function (Relation $query) use ($cityIds) {
                    foreach ($cityIds as $v) {
                        $query->whereOr('city_id', 'like', "%/{$v}/%");
                    }
                    $query->order('shipping_template_free_id DESC')->withLimit(1);
                }]]);
                */
            }
        }, 'productAttr' => function (Relation $query) {
            $lang = get_multi_lang();
            if (strcmp($lang,'chinese') != 0){
                $str = "sku_$lang as sku";

            }else{
                $str = 'sku';
            }
            $str = 'sku_spanish as sku';
            $query->field("image,extension_one,extension_two,product_id,bar_code,stock,price,unique,$str,volume,weight,ot_price,cost,freight,clearance,moq,i_price,product_long,product_wide,product_high,box_long,box_wide,box_high,num_cases,gross_weight,other_param,other_param_or")
                ->append(['bc_extension_one', 'bc_extension_two']);
        }, 'merchant' => function (Relation $query) use ($uid) {
            $query->field('mer_id,mer_name,mer_name_english,mer_name_spanish,mer_state,mer_avatar,delivery_way')->with(['coupon' => function ($query) use ($uid) {
                $query->where('uid', $uid);
            }]);
        }])->whereIn('cart_id', $ids)->order('product_type DESC,cart_id DESC')->select();
    }

    /**
     * @param array $cartIds
     * @param int $uid
     * @author Qinii
     */
    public function batchDelete(array $cartIds, int $uid)
    {
        return ($this->getModel()::getDB())->where('uid', $uid)->whereIn('cart_id', $cartIds)->delete();
    }

    /**
     * @param int $uid
     * @return mixed
     * @author Qinii
     */
    public function getCartCount(int $uid)
    {
        $data = ($this->getModel()::getDB())->where(['uid' => $uid, 'is_del' => 0, 'is_new' => 0, 'is_pay' => 0])->field('SUM(cart_num) as count')->select();
        $data[0]['count'] = $data[0]['count'] ? $data[0]['count'] : 0;
        return $data;
    }

    /**
     * @param $source
     * @param array|null $ids
     * @author xaboy
     * @day 2020/8/31
     */
    public function getSourcePayInfo($source, ?array $ids = null)
    {
        return StoreCart::getDB()->alias('A')->where('A.source', $source)->where('A.is_pay', 1)->when($ids, function ($query, $ids) {
            $query->whereIn('A.source_id', $ids);
        })->leftJoin('StoreOrderProduct B', 'A.cart_id = B.cart_id')
            ->field('sum(B.product_num) as pay_num,sum(B.product_price) as pay_price,A.source_id')->group('A.source_id')->select();
    }

    public function caridsGetProduct(array $ids, $uid)
    {
        return StoreCart::getDB()->whereIn('cart_id', $ids)
            ->where('is_del', 0)
            ->where('is_fail', 0)
            ->where('uid', $uid)
            ->select();
    }

    public function idsByKey($allCartIds){
        return ($this->getModel()::getDB())->whereIn('cart_id', $allCartIds)
            ->field('cart_id, product_id, cart_num')
            ->select();
    }

    public function linkIdByKey($linkId){
        return ($this->getModel()::getDB())->alias('c')
            ->leftJoin('store_product p', 'c.product_id = p.product_id')
            ->where('c.influencer', $linkId)
            ->field('c.cart_id, c.product_id, c.cart_num,p.price')
            ->select();
    }

    public function getProductIds($cartIds){
        return ($this->getModel()::getDB())->alias('c')
            ->leftJoin('store_product p', 'c.product_id = p.product_id')
            ->whereIn('c.cart_id', $cartIds)
            ->field('c.cart_id, c.product_id, c.cart_num,p.price')
            ->select();
    }
}
