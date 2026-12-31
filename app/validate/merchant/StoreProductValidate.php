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

namespace app\validate\merchant;

use think\Exception;
use think\File;
use think\Validate;

class StoreProductValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        "image|主图" => 'require|max:128',
        "store_name|商品名称" => 'require|max:128',
        "cate_id|平台分类" => 'require',
        "mer_cate_id|商户分类" => 'array',
        "unit_name|单位名" => 'require',
        "spec_type" => "in:0,1",
        "is_show｜是否商家" => "in:0,1",
        "extension_type" => "in:0,1",
        "attr|商品规格" => "requireIf:spec_type,1|Array|checkUnique",
        "attrValue|商品属性" => "require|Array|productAttrValue",
        'delivery_way|发货方式' => 'require'
    ];

    protected function productAttrValue($value,$rule,$data)
    {
        $arr = [];
        $extension_one_rate = systemConfig('extension_one_rate');
        $extension_two_rate = systemConfig('extension_two_rate');
        try{
            foreach ($value as $v){
                $sku = '';
                if(isset($v['detail']) && is_array($v['detail'])){
                    sort($v['detail'],SORT_STRING);
                    $sku = implode(',',$v['detail']);
                }

                if(in_array($sku,$arr)) return '商品SKU重复';
                $arr[] = $sku;
                if(isset($data['extension_type']) && $data['extension_type'] && systemConfig('extension_status')){
                    if(!isset($v['extension_one']) || !isset($v['extension_two'])) return '佣金比例必须填写';
                    if(($v['extension_one'] < 0) || ($v['extension_two'] < 0))
                        return '不可存在负数';
                    if($v['price'] < bcadd($v['extension_one'],$v['extension_two'],2))
                        return '自定义佣金金额不能大于商品价格';
                    if(isset($v['extension_one'])){
                        if((bccomp($v['extension_one'],bcmul($v['price'],$extension_one_rate,2),2)) == -1)
                            return '设置一级佣金不能低于系统比例';
                    }
                    if(isset($v['extension_two'])){
                        if((bccomp($v['extension_two'],bcmul($v['price'],$extension_two_rate,2),2)) == -1)
                            return '设置二级佣金不能低于系统比例';
                    }
                }
            }
        } catch (\Exception $exception) {
            return '商品属性格式错误';
        }
        return true;
    }

    protected function checkUnique($value)
    {
        $arr = [];
        $arrEn = [];
        $arrEs = [];
       foreach ($value as $item){
           if(in_array($item['value'],$arr)) return '规格重复';
           $arr[] = $item['value'];
           if (count($item['detail']) != count(array_unique($item['detail']))) return '属性重复';

           if(in_array($item['value_english'],$arrEn)) return '规格重复(英语)';
           $arrEn[] = $item['value_english'];
           if (count($item['detail_english']) != count(array_unique($item['detail_english']))) return '属性重复(英语)';

           if(in_array($item['value_spanish'],$arrEs)) return '规格重复(西班牙语)';
           $arrEs[] = $item['value_spanish'];
           if (count($item['detail_spanish']) != count(array_unique($item['detail_spanish']))) return '属性重复(西班牙语)';

       }
       return true;
    }
}
