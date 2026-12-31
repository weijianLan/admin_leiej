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


namespace app\common\model\store\order;


use app\common\model\BaseModel;
use app\common\model\store\product\Product;
use app\common\model\store\product\ProductAttrValue;
use app\common\model\store\product\Spu;
use app\common\model\user\User;

class StoreOrderProduct extends BaseModel
{

    public static function tablePk(): ?string
    {
        return 'order_product_id';
    }

    public static function tableName(): string
    {
        return 'store_order_product';
    }

    public function getCartInfoAttr($value)
    {
        $lang = get_multi_lang();
        $res = json_decode($value, true);
        if (strcmp($lang,'chinese') != 0){
            $str = "store_name_$lang";
            $skuStr = "sku_$lang";
        }else{
            $str = "store_name";
            $skuStr = "sku";
        }
        $store_name = Product::where('product_id',$res['product']['product_id'])->value($str);
        $res['product']['store_name'] = $store_name;
        $sku =  ProductAttrValue::where('unique',$res['productAttr']['unique'])->value($skuStr);
        $res['productAttr']['sku'] = $sku;
        return $res;
    }

    public function orderInfo()
    {
        return $this->hasOne(StoreOrder::class, 'order_id', 'order_id');
    }

    public function user()
    {
        return $this->hasOne(User::class,'uid','uid');
    }

    public function product()
    {
        return $this->hasOne(Product::class,'product_id','product_id');
    }

    public function spu()
    {
        return $this->hasOne(Spu::class,'product_id','product_id');
    }

    public function searchUidAttr($query ,$value)
    {
        $query->where('uid',$value);
    }
    public function searchActivitIidAttr($query,$value)
    {
        $query->where('activity_id',$value);
    }
    public function searchProductTypeAttr($query,$value)
    {
        $query->where('product_type',$value);
    }
    public function searchOrderIdAttr($query,$value)
    {
        $query->where('order_id',$value);
    }
}
