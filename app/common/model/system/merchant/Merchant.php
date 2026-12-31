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


namespace app\common\model\system\merchant;


use app\common\dao\store\product\ProductDao;
use app\common\model\BaseModel;
use app\common\model\store\coupon\StoreCouponProduct;
use app\common\model\store\coupon\StoreCouponUser;
use app\common\model\store\product\Product;

class Merchant extends BaseModel
{

    /**
     * @return string
     * @author xaboy
     * @day 2020-03-30
     */
    public static function tablePk(): string
    {
        return 'mer_id';
    }

    /**
     * @return string
     * @author xaboy
     * @day 2020-03-30
     */
    public static function tableName(): string
    {
        return 'merchant';
    }

    public function getDeliveryWayAttr($value)
    {
        if (!$value) return [];
        return explode(',', $value);
    }

    public function product()
    {
        return $this->hasMany(Product::class, 'mer_id', 'mer_id');
    }

    public function showProduct()
    {
        $lang = get_multi_lang();
        if (strcmp($lang, 'chinese') != 0) {
            $field = "mer_id,product_id,store_name_$lang as store_name,image,price,is_show,status,is_gift_bag,is_good";
        } else {
            $field = "mer_id,product_id,store_name,store_name_english,store_name_spanish,image,price,is_show,status,is_gift_bag,is_good";
        }
        return $this->hasMany(Product::class, 'mer_id', 'mer_id')
            ->where((new ProductDao())->productShow())
            ->field($field)
            ->order('is_good DESC,sort DESC');
    }

    public function localProduct()
    {
        $lang = get_multi_lang();
        if (strcmp($lang,'chinese') != 0){
            $field = "mer_id,product_id,store_name_$lang as store_name,image,price,is_show,status,is_gift_bag,is_good";
        }else{
        $field = "mer_id,product_id,store_name,store_name_english,store_name_spanish,image,price,is_show,status,is_gift_bag,is_good";
        }
        return $this->hasMany(Product::class, 'mer_id', 'mer_id')
            ->where((new ProductDao())->productShow())
            ->whereLike('delivery_way', "%1%")
            ->field($field)
            ->order('sort desc');
    }

    public function recommend()
    {
        $lang = get_multi_lang();
        if (strcmp($lang,'chinese') != 0){
            $field = "mer_id,product_id,store_name_$lang as store_name,image,price,is_show,status,is_gift_bag,is_good";
        }else{
            $field = "mer_id,product_id,store_name,store_name_english,store_name_spanish,image,price,is_show,status,is_gift_bag,is_good";
        }
        return $this->hasMany(Product::class, 'mer_id', 'mer_id')
            ->where((new ProductDao())->productShow())
            ->where('is_good', 1)
            ->field($field)
            ->order('is_good DESC,sort DESC,create_time DESC')
            ->limit(9);
    }

    public function coupon()
    {
        $time = date('Y-m-d H:i:s');
        return $this->hasMany(StoreCouponUser::class, 'mer_id', 'mer_id')->where('start_time', '<', $time)->where('end_time', '>', $time)
            ->where('is_fail', 0)->where('status', 0)->order('coupon_price DESC')
            ->with(['product' => function ($query) {
                $query->field('coupon_id,product_id');
            }, 'coupon' => function ($query) {
                $query->field('coupon_id,type');
            }]);
    }

    public function getServicesTypeAttr()
    {
        return merchantConfig($this->mer_id, 'services_type');
    }

    public function merchantCategory()
    {
        return $this->hasOne(MerchantCategory::class, 'merchant_category_id', 'category_id');
    }

    public function merchantType()
    {
        return $this->hasOne(MerchantType::class, 'mer_type_id', 'type_id');
    }

    public function typeName()
    {
        return $this->merchantType()->bind(['type_name']);
    }

    public function getMerCommissionRateAttr()
    {
        return $this->commission_rate > 0 ? $this->commission_rate : bcmul($this->merchantCategory->commission_rate, 100, 4);
    }

    public function getOpenReceiptAttr()
    {
        return merchantConfig($this->mer_id, 'mer_open_receipt');
    }

    public function admin()
    {
        return $this->hasOne(MerchantAdmin::class, 'mer_id', 'mer_id')->where('level', 0);
    }


    public function searchKeywordAttr($query, $value)
    {
        $query->whereLike('mer_name|mer_keyword', "%{$value}%");
    }

    public function getFinancialAlipayAttr($value)
    {
        return $value ? json_decode($value) : $value;
    }

    public function getFinancialWechatAttr($value)
    {
        return $value ? json_decode($value) : $value;
    }

    public function getFinancialBankAttr($value)
    {
        return $value ? json_decode($value) : $value;
    }

    public function getMerCertificateAttr()
    {
        return merchantConfig($this->mer_id, 'mer_certificate');
    }

    public function getIssetCertificateAttr()
    {
        return count(merchantConfig($this->mer_id, 'mer_certificate') ?: []) > 0;
    }
}
