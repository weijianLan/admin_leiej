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


namespace app\common\repositories\store\product;

use app\common\dao\store\product\SpuDao;
use app\common\model\user\User;
use app\common\repositories\store\coupon\StoreCouponRepository;
use app\common\repositories\store\GuaranteeRepository;
use app\common\repositories\store\GuaranteeTemplateRepository;
use app\common\repositories\store\GuaranteeValueRepository;
use app\common\repositories\store\order\StoreCartRepository;
use app\common\repositories\store\order\StoreOrderRepository;
use app\common\repositories\store\StoreSeckillActiveRepository;
use app\common\repositories\store\StoreSeckillTimeRepository;
use app\common\repositories\system\merchant\MerchantRepository;
use app\common\repositories\system\sms\SystemExchangeRateRepository;
use app\common\repositories\user\UserRelationRepository;
use app\common\repositories\user\UserVisitRepository;
use crmeb\jobs\SendSmsJob;
use crmeb\jobs\SendTemplateMessageJob;
use crmeb\services\QrcodeService;
use crmeb\services\SwooleTaskService;
use FormBuilder\Factory\Elm;
use think\Exception;
use think\exception\ValidateException;
use think\facade\Cache;
use think\facade\Db;
use app\common\repositories\BaseRepository;
use app\common\dao\store\product\ProductDao as dao;
use app\common\repositories\store\StoreCategoryRepository;
use app\common\repositories\store\shipping\ShippingTemplateRepository;
use app\common\repositories\store\StoreBrandRepository;
use think\facade\Route;
use crmeb\jobs\ChangeSpuStatusJob;

/**
 * Class ProductRepository
 * @package app\common\repositories\store\product
 * @author xaboy
 * @mixin dao
 */
class ProductRepository extends BaseRepository
{

    protected $dao;
    protected $admin_filed = 'Product.product_id,Product.mer_id,brand_id,spec_type,unit_name,mer_status,rate,reply_count,store_info,cate_id,Product.image,slider_image,Product.store_name,Product.keyword,Product.sort,Product.rank,Product.is_show,Product.sales,Product.price,extension_type,refusal,cost,ot_price,stock,is_gift_bag,Product.care_count,Product.status,is_used,Product.create_time,Product.product_type,old_product_id,star,ficti,integral_total,integral_price_total,sys_labels';
    protected $filed = 'Product.product_id,Product.mer_id,brand_id,unit_name,spec_type,mer_status,rate,reply_count,store_info,cate_id,Product.image,slider_image,Product.store_name,Product.store_name_spanish,Product.keyword,Product.sort,Product.is_show,Product.sales,Product.price,extension_type,refusal,cost,ot_price,stock,is_gift_bag,Product.care_count,Product.status,is_used,Product.create_time,Product.product_type,old_product_id,integral_total,integral_price_total,mer_labels,Product.is_good,Product.is_del';

    /**
     * ProductRepository constructor.
     * @param dao $dao
     */
    public function __construct(dao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param int $id
     * @param int $merId
     * @return mixed
     */
    public function CatExists(int $id)
    {
        return (app()->make(StoreCategoryRepository::class))->merExists(0, $id);
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/20
     * @param $ids
     * @param int $merId
     * @return bool
     */
    public function merCatExists($ids, int $merId)
    {
        if (!is_array($ids ?? '')) return true;
        foreach ($ids as $id) {
            if (!(app()->make(StoreCategoryRepository::class))->merExists($merId, $id))
                return false;
        }
        return true;
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param int $merId
     * @param int $id
     * @return mixed
     */
    public function merShippingExists(int $merId, int $id)
    {
        $make = app()->make(ShippingTemplateRepository::class);
        return $make->merExists($merId, $id);
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param int $id
     * @return mixed
     */
    public function merBrandExists(int $id)
    {
        $make = app()->make(StoreBrandRepository::class);
        return $make->meExists($id);
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param int $merId
     * @param int $id
     * @return bool
     */
    public function merExists(?int $merId, int $id)
    {
        return $this->dao->merFieldExists($merId, $this->getPk(), $id);
    }

    public function merDeleteExists(int $merId, int $id)
    {
        return $this->dao->getDeleteExists($merId, $id);
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/30
     * @param int $merId
     * @param int $id
     * @return bool
     */
    public function apiExists(?int $merId, int $id)
    {
        return $this->dao->apiFieldExists($merId, $this->getPk(), $id);
    }

    /**
     * @param int $merId
     * @param int $tempId
     * @return bool
     * @author Qinii
     */
    public function merTempExists(int $merId, int $tempId)
    {
        return $this->dao->merFieldExists($merId, 'temp_id', $tempId);
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param array $data
     */
    public function create(array $data, int $productType = 0, $conType = 0)
    {
        if (!$data['spec_type']) {
            $data['attr'] = [];
            if (count($data['attrValue']) > 1) throw new ValidateException('单规格商品属性错误');
        }
        return Db::transaction(function () use ($data, $productType, $conType) {
            $activity_id = 0;
            $product = $this->setProduct($data);
            $result = $this->dao->create($product);
            $settleParams = $this->setAttrValue($data['attrValue'], $result->product_id, $productType, 0); //格式化attrValue
            $settleParams['cate'] = $this->setMerCate($data['mer_cate_id'], $result->product_id, $data['mer_id']);
            $settleParams['attr'] = $this->setAttr($data['attr'], $result->product_id); // 格式化attr
            $content = [
                'content' => $conType ? json_encode($data['content']) : $data['content'],
                'content_english' => $conType ? json_encode($data['content_english']) : $data['content_english'],
                'content_spanish' => $conType ? json_encode($data['content_spanish']) : $data['content_spanish'],
                'type' => $conType
            ];
            $this->save($result->product_id, $settleParams, $content, $product, $productType);
            if ($productType == 1) { //秒杀商品
                $dat = $this->setSeckillProduct($data);
                $dat['product_id'] = $result->product_id;
                $seckill = app()->make(StoreSeckillActiveRepository::class)->create($dat);
                $activity_id = $seckill->seckill_active_id;
            }
            if (in_array($productType, [0, 1])) { //普通商品或者秒杀商品
                $product['price'] = $settleParams['data']['price'];
                $product['mer_labels'] = $data['mer_labels'];
                app()->make(SpuRepository::class)->create($product, $result->product_id, $activity_id, $productType);
            }
            return $result->product_id;
        });
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param int $id
     * @param array $data
     */
    public function edit(int $id, array $data, int $merId, int $productType, $conType = 0)
    {
        if (!$data['spec_type']) {
            $data['attr'] = [];
            if (count($data['attrValue']) > 1) throw new ValidateException('单规格商品属性错误');
        }
        Db::transaction(function () use ($id, $data, $merId, $productType, $conType) {
            $product = $this->setProduct($data);
            $settleParams = $this->setAttrValue($data['attrValue'], $id, $productType, 1);
            $settleParams['cate'] = $this->setMerCate($data['mer_cate_id'], $id, $merId);
            $settleParams['attr'] = $this->setAttr($data['attr'], $id);
            $content = [
                'content' => $conType ? json_encode($data['content']) : $data['content'],
                'content_english' => $conType ? json_encode($data['content_english']) : $data['content_english'],
                'content_spanish' => $conType ? json_encode($data['content_spanish']) : $data['content_spanish'],
                'type' => $conType
            ];
            $this->save($id, $settleParams, $content, $product, $productType);
            if ($productType == 1) { //秒杀商品
                $dat = $this->setSeckillProduct($data);
                app()->make(StoreSeckillActiveRepository::class)->updateByProduct($id, $dat);
            }
            $product['price'] = $settleParams['data']['price'];
            $product['mer_id'] = $merId;
            $product['mer_labels'] = $data['mer_labels'];
            app()->make(SpuRepository::class)->update($product, $id, 0, $productType);
            //queue(ChangeSpuStatusJob::class, ['id' => $id, 'product_type' => $productType]);
        });
    }


    /**
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param $id
     */
    public function destory($id)
    {
        (app()->make(ProductAttrRepository::class))->clearAttr($id);
        (app()->make(ProductAttrValueRepository::class))->clearAttr($id);
        (app()->make(ProductContentRepository::class))->clearAttr($id, null);
        (app()->make(ProductCateRepository::class))->clearAttr($id);
        $this->dao->delete($id, true);
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/20
     * @param $id
     * @param $spec_type
     * @param $settleParams
     * @param $content
     * @return int
     */
    public function save($id, $settleParams, $content, $data = [], $productType = 0)
    {
        (app()->make(ProductAttrRepository::class))->clearAttr($id);
        (app()->make(ProductAttrValueRepository::class))->clearAttr($id);
        (app()->make(ProductContentRepository::class))->clearAttr($id, $content['type']);
        (app()->make(ProductCateRepository::class))->clearAttr($id);
        if (isset($settleParams['cate'])) (app()->make(ProductCateRepository::class)->insert($settleParams['cate']));
        if (isset($settleParams['attr'])) (app()->make(ProductAttrRepository::class))->insert($settleParams['attr']);

        if (isset($settleParams['attrValue'])) {
            $arr = array_chunk($settleParams['attrValue'], 30);
            foreach ($arr as $item) {
                (app()->make(ProductAttrValueRepository::class))->insert($item);
            }
        }
        $content['content'] = str_replace("<video ","<video style='width:100%'",$content['content']);
        $content['content_english'] = str_replace("<video ","<video style='width:100%'",$content['content_english']);
        $content['content_spanish'] = str_replace("<video ","<video style='width:100%'",$content['content_spanish']);

        $this->dao->createContent($id, $content);

        if (isset($settleParams['data'])) {
            $data['price'] = $settleParams['data']['price'];
            $data['ot_price'] = $settleParams['data']['ot_price'];
            $data['cost'] = $settleParams['data']['cost'];
            $data['stock'] = $settleParams['data']['stock'];
        }

        if ($data['status'] !== 1) {
            $message = $productType ? '您有一个新的秒杀商品待审核' : ($data['is_gift_bag'] ? '您有一个新的礼包商品待审核' : '您有一个新的商品待审核');
            SwooleTaskService::admin('notice', [
                'type' => $productType ? 'new_seckill' : ($data['is_gift_bag'] ? 'new_bag' : 'new_product'),
                'data' => [
                    'title' => '商品审核',
                    'message' => $message,
                    'id' => $id
                ]
            ]);
        }

        if ($productType == 0) queue(ChangeSpuStatusJob::class, ['id' => $id, 'product_type' => 0]);
        //app()->make(SpuRepository::class)->changeStatus($id,0);
        return $this->dao->update($id, $data);
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @param int $id
     * @param array $data
     * @return int
     */
    public function adminUpdate(int $id, array $data)
    {
        Db::transaction(function () use ($id, $data) {
            app()->make(ProductContentRepository::class)->clearAttr($id, 0);
            $this->dao->createContent($id, ['content' => $data['content'],'content_english' => $data['content_english'],'content_spanish' => $data['content_spanish']]);
            unset($data['content']);
            unset($data['content_english']);
            unset($data['content_spanish']);
            $res = $this->dao->getWhere(['product_id' => $id], '*', ['seckillActive']);
            $activity_id = $res['seckillActive']['seckill_active_id'] ?? 0;
            app()->make(SpuRepository::class)->changRank($activity_id, $id, $res['product_type'], $data);
            unset($data['star']);
            return $this->dao->update($id, $data);
        });
    }

    /**
     *  格式化秒杀商品活动时间
     * @Author:Qinii
     * @Date: 2020/9/15
     * @param array $data
     * @return array
     */
    public function setSeckillProduct(array $data)
    {
        $dat = [
            'start_day' => $data['start_day'],
            'end_day' => $data['end_day'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'status' => 1,
            'once_pay_count' => $data['once_pay_count'],
            'all_pay_count' => $data['all_pay_count'],
        ];
        if (isset($data['mer_id'])) $dat['mer_id'] = $data['mer_id'];
        return $dat;
    }

    /**
     *  格式商品主体信息
     * @Author:Qinii
     * @Date: 2020/9/15
     * @param array $data
     * @return array
     */
    public function setProduct(array $data)
    {
        $give_coupon_ids = '';
        if (isset($data['give_coupon_ids']) && !empty($data['give_coupon_ids'])) {
            $gcoupon_ids = array_unique($data['give_coupon_ids']);
            $give_coupon_ids = implode(',', $gcoupon_ids);
        }

        if (isset($data['integral_rate'])) {
            $integral_rate = $data['integral_rate'];
            if ($data['integral_rate'] < 0) $integral_rate = -1;
            if ($data['integral_rate'] > 100) $integral_rate = 100;

        }

        $result = [
            'store_name' => $data['store_name'],
            'image' => $data['image'],
            'slider_image' => is_array($data['slider_image']) ? implode(',', $data['slider_image']) : '',
            'store_info' => $data['store_info'],
            'keyword' => $data['keyword'] ?? '',
            'brand_id' => $data['brand_id'],
            'cate_id' => $data['cate_id'],
            'unit_name' => $data['unit_name'] ?? '',
            'sort' => $data['sort'],
            'is_show' => $data['is_show'] ?? 0,
            'is_used' => (isset($data['status']) && $data['status'] == 1) ? 1 : 0,
            'is_good' => $data['is_good'],
            'video_link' => $data['video_link'] ?? '',
            'temp_id' => $data['temp_id'] ?? 0,
            'extension_type' => $data['extension_type'] ?? 0,
            'spec_type' => $data['spec_type'],
            'status' => $data['status'] ?? 0,
            'give_coupon_ids' => $give_coupon_ids,
            'mer_status' => $data['mer_status'],
            'guarantee_template_id' => $data['guarantee_template_id'] ?? 0,
            'once_count' => $data['once_count'] ?? 0,
            'is_gift_bag' => $data['is_gift_bag'],
            'integral_rate' => $integral_rate ?? 0,
            'delivery_way' => implode(',', $data['delivery_way']),
            'delivery_free' => $data['delivery_free'] ?? 0,
            'demo_num' => $data['demo_num'],
            'demo_address' =>  $data['demo_address'],
            // 兼容多语言
            "store_name_english" => $data["store_name_english"] ?? "",
            "store_name_spanish" => $data["store_name_spanish"] ?? "",
            "store_info_english" => $data["store_info_english"] ?? "",
            "store_info_spanish" => $data["store_info_spanish"] ?? "",
            "keyword_english" => $data["keyword_english"] ?? "",
            "keyword_spanish" => $data["keyword_spanish"] ?? "",
            "unit_name_english" => $data["unit_name_english"] ?? "",
            "unit_name_spanish" => $data["unit_name_spanish"] ?? "unidades",
        ];
        if(isset($data['to_days']) && $data['to_days']) $result['to_days'] = $data['to_days'];
        if(isset($data['to_days_int']) && $data['to_days_int']) $result['to_days_int'] = $data['to_days_int'];
        if (isset($data['mer_id'])) $result['mer_id'] = $data['mer_id'];
        if (isset($data['old_product_id'])) $result['old_product_id'] = $data['old_product_id'];
        if (isset($data['product_type'])) $result['product_type'] = $data['product_type'];
        return $result;
    }

    /**
     *  格式商品商户分类
     * @Author:Qinii
     * @Date: 2020/9/15
     * @param array $data
     * @param int $productId
     * @param int $merId
     * @return array
     */
    public function setMerCate(array $data, int $productId, int $merId)
    {
        $result = [];
        foreach ($data as $value) {
            $result[] = [
                'product_id' => $productId,
                'mer_cate_id' => $value,
                'mer_id' => $merId,
            ];
        }
        return $result;
    }

    /**
     *  格式商品规格
     * @Author:Qinii
     * @Date: 2020/9/15
     * @param array $data
     * @param int $productId
     * @return array
     */
    public function setAttr(array $data, int $productId)
    {
        $result = [];
        foreach ($data as $value) {
            $result[] = [
                'type' => 0,
                'product_id' => $productId,
                "attr_name" => $value['value'] ?? $value['attr_name'],
                "attr_name_english" => $value['value_english'] ?? $value['attr_name_english'],
                "attr_name_spanish" => $value['value_spanish'] ?? $value['attr_name_spanish'],
                'attr_values' => implode('-!-', $value['detail']),
                'attr_values_english' => implode('-!-', $value['detail_english']),
                'attr_values_spanish' => implode('-!-', $value['detail_spanish']),
            ];
        }

        return $result;
    }

    /**
     *  格式商品SKU
     * @Author:Qinii
     * @Date: 2020/9/15
     * @param array $data
     * @param int $productId
     * @return mixed
     */
    public function setAttrValue(array $data, int $productId, int $productType, int $isUpdate = 0)
    {
        $extension_status = systemConfig('extension_status');
        if ($isUpdate) {
            $product = app()->make(ProductAttrValueRepository::class)->search(['product_id' => $productId])->select()->toArray();
            $oldSku = $this->detailAttrValue($product, null);
        }
        $price = $stock = $ot_price = $cost = 0;

        try {
            foreach ($data as $value) {
                $sku = '';
                if (isset($value['detail']) && !empty($value['detail'])) { // @todo 1
                    if (!is_array($value['detail'])) {
                        foreach ($value['detail'] as $k => $v) {
                            $detail[$k] = $v;
                        }
                    } else {
                        $detail = $value['detail'];
                    }
                    $sku = implode(',', $detail); // @todo 2
                }

                $sku_english = '';
                if (isset($value['detail_english']) && !empty($value['detail_english'])) { // @todo 1
                    if (!is_array($value['detail_english'])) {
                        foreach ($value['detail_english'] as $k => $v) {
                            $detail_english[$k] = $v;
                        }
                    } else {
                        $detail_english = $value['detail_english'];
                    }
                    $sku_english = implode(',', $detail_english); // @todo 2
                }

                $sku_spanish = '';
                if (isset($value['detail_spanish']) && !empty($value['detail_spanish'])) { // @todo 1
                    if (!is_array($value['detail_spanish'])) {
                        foreach ($value['detail_spanish'] as $k => $v) {
                            $detail_spanish[$k] = $v;
                        }
                    } else {
                        $detail_spanish = $value['detail_spanish'];
                    }
                    $sku_spanish = implode(',', $detail_spanish); // @todo 2
                }

                $sprice = $ot_price_ = 0;
                $ot_price_ = $value['price'];
                if (isset($value['active_price'])) {
                    $sprice = $value['active_price'] < 0 ? 0 : $value['active_price'];
                } elseif (isset($value['presell_price'])) {
                    $sprice = $value['presell_price'] < 0 ? 0 : $value['presell_price'];
                } elseif (isset($value['assist_price'])) {
                    $sprice = $value['assist_price'] < 0 ? 0 : $value['assist_price'];
                } else {
                    $ot_price_ = $value['ot_price'];
                    $sprice = ($value['price'] < 0) ? 0 : $value['price'];
                }
                $value['other_param'] = isset($value['other_param']) ? $value['other_param'] : '';
                $value['other_param_english'] = isset($value['other_param_english']) ? $value['other_param_english'] : '';
                $value['other_param_spanish'] = isset($value['other_param_spanish']) ? $value['other_param_spanish'] : '';
                $value['other_param_value'] = isset($value['other_param_value']) ? $value['other_param_value'] : '';
                $param_cn = explode("\n",$value['other_param']);
                $param_en = explode("\n",$value['other_param_english']);
                $param_sn = explode("\n",$value['other_param_spanish']);
                $param_value = explode("\n",$value['other_param_value']);
                $other_param = [];
                foreach ($param_value as $k=>$v){
                    $other_param[] = [
                        'title' => isset($param_cn[$k]) ? trim($param_cn[$k]) : '',
                        'title_english' => isset($param_en[$k]) ? trim($param_en[$k]) : '',
                        'title_spanish' => isset($param_sn[$k]) ? trim($param_sn[$k]) : '',
                        'value' => trim($v)
                    ];
                }
                $other_param = $other_param ? json_encode($other_param) : '';
                $value['other_param_or'] = isset($value['other_param_or']) ? $value['other_param_or'] : '';
                $value['other_param_or_english'] = isset($value['other_param_or_english']) ? $value['other_param_or_english'] : '';
                $value['other_param_or_spanish'] = isset($value['other_param_or_spanish']) ? $value['other_param_or_spanish'] : '';
                $value['other_param_or_value'] = isset($value['other_param_or_value']) ? $value['other_param_or_value'] : '';
                $param_or_cn = explode("\n",$value['other_param_or']);
                $param_or_en = explode("\n",$value['other_param_or_english']);
                $param_or_sn = explode("\n",$value['other_param_or_spanish']);
                $param_or_value = explode("\n",$value['other_param_or_value']);
                $other_param_or = [];
                foreach ($param_or_value as $k=>$v){
                    $other_param_or[] = [
                        'title' => isset($param_or_cn[$k]) ? trim($param_or_cn[$k]) : '',
                        'title_english' => isset($param_or_en[$k]) ? trim($param_or_en[$k]) : '',
                        'title_spanish' => isset($param_or_sn[$k]) ? trim($param_or_sn[$k]) : '',
                        'value' => trim($v)
                    ];
                }
                $other_param_or = $other_param_or ? json_encode($other_param_or) : '';

                $unique = $this->setUnique($productId, $sku, $productType);
                $result['attrValue'][] = [
                    'detail' => json_encode($value['detail'] ?? ''), // @todo 3
                    'detail_english' => json_encode($value['detail_english'] ?? ''), // @todo 3
                    'detail_spanish' => json_encode($value['detail_spanish'] ?? ''), // @todo 3
                    "bar_code" => $value["bar_code"] ?? '',
                    "image" => $value["image"],
                    "cost" => $value['cost'] ? (($value['cost'] < 0) ? 0 : $value['cost']) : 0,
                    "price" => $value['price'] ? (($value['price'] < 0) ? 0 : $value['price']) : 0,
                    "volume" => isset($value['volume']) ? (($value['volume'] < 0) ? 0 : $value['volume']) : 0,
                    "weight" => isset($value['weight']) ? (($value['weight'] < 0) ? 0 : $value['weight']) : 0,
                    "stock" => isset($value['stock']) ? (($value['stock'] < 0) ? 0 : $value['stock']) : 0,
                    "ot_price" => isset($value['ot_price']) ? (($value['ot_price'] < 0) ? 0 : $value['ot_price']) : 0,
                    "extension_one" => isset($extension_status) ? ($value['extension_one'] ?? 0) : 0,
                    "extension_two" => isset($extension_status) ? ($value['extension_two'] ?? 0) : 0,
                    "product_id" => $productId,
                    "type" => 0,
                    "sku" => $sku,
                    "sku_english" => $sku_english,
                    "sku_spanish" => $sku_spanish,
                    "unique" => $unique,
                    'sales' => isset($isUpdate) ? ($oldSku[$sku]['sales'] ?? 0) : 0,
                    'freight' => isset($value['freight']) ? $value['freight'] : 0,
                    'clearance' => isset($value['clearance']) ? (($value['clearance'] < 0) ? 0 : $value['clearance']) : 0,
                    'moq' => (int)$value['moq'] ?? 0,
                    'i_price' => $value['i_price'] ? (($value['i_price'] < 0) ? 0 : $value['i_price']) : 0,
                    'product_long' => isset($value['product_long']) ? (($value['product_long'] < 0) ? 0 : $value['product_long']) : 0,
                    'product_wide' => isset($value['product_wide']) ? (($value['product_wide'] < 0) ? 0 : $value['product_wide']) : 0,
                    'product_high' => isset($value['product_high']) ? (($value['product_high'] < 0) ? 0 : $value['product_high']) : 0,
                    'box_long' => isset($value['box_long']) ? (($value['box_long'] < 0) ? 0 : $value['box_long']) : 0,
                    'box_wide' => isset($value['box_wide']) ? (($value['box_wide'] < 0) ? 0 : $value['box_wide']) : 0,
                    'box_high' => isset($value['box_high']) ? (($value['box_high'] < 0) ? 0 : $value['box_high']) : 0,
                    'num_cases' => isset($value['num_cases']) ? (($value['num_cases'] < 0) ? 0 : $value['num_cases']) : 0,
                    'gross_weight' => isset($value['gross_weight']) ? (($value['gross_weight'] < 0) ? 0 : $value['gross_weight']) : 0,
                    'other_param' => $other_param,
                    'other_param_or' => $other_param_or,
                ];

                if (!$price) $price = $sprice;
                if (!$ot_price) $ot_price = $ot_price_;
                if (!$cost) $cost = $value['cost'];
                $ot_price = ($ot_price > $ot_price_) ? $ot_price_ : $ot_price;
                $price = ($price > $sprice) ? $sprice : $price;
                $cost = ($cost > $value['cost']) ? $value['cost'] : $cost;

                $stock = $stock + intval($value['stock']);
            }
            $result['data'] = ['price' => $price, 'stock' => $stock, 'ot_price' => $ot_price, 'cost' => $cost];
        } catch (\Exception $exception) {
            throw new ValidateException('商品属性格式错误');
        }
        return $result;
    }


    /**
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param int $id
     * @param string $sku
     * @param int $type
     * @return string
     */
    public function setUnique(int $id, $sku, int $type)
    {
        return $unique = substr(md5($sku . $id), 12, 11) . $type;
        //        $has = (app()->make(ProductAttrValueRepository::class))->merUniqueExists(null, $unique);
        //        return $has ? false : $unique;
    }


    /**
     * TODO 后台管理需要的商品详情
     * @param int $id
     * @param int|null $activeId
     * @return array|\think\Model|null
     * @author Qinii
     * @day 2020-11-24
     */
    public function getAdminOneProduct(int $id, ?int $activeId, $conType = 0)
    {

        $with = [
            'attr',
            'attrValue',
            'oldAttrValue',
            'merCateId.category',
            'storeCategory',
            'brand',
            'temp',
            'seckillActive',
            'content' => function ($query) use ($conType) {
                $query->where('type', $conType);
            },
            'merchant' => function ($query) {
                $query->field('mer_id,mer_avatar,mer_name,is_trader');
            },
            'guarantee.templateValue.value',
            'attr' => function ($query) {
                $query->field("product_id,attr_name,attr_values,attr_name_spanish,attr_values_spanish,attr_name_english,attr_values_english,type");
            },
            'attrValue' => function ($query){
                $query->field("product_id,detail,detail_spanish,detail_english,sku,sku_spanish,sku_english, 
                stock, sales, image, bar_code, cost, ot_price, price, volume, weight, type, extension_one, 
                extension_two, unique,freight,clearance,moq,i_price,product_long,product_wide,product_high,box_long,box_wide,box_high,num_cases,gross_weight,other_param,other_param_or");

            },
        ];

        $data = $this->dao->geTrashedtProduct($id)->with($with)->find();

        $data['delivery_way'] = empty($data['delivery_way']) ? [2] : explode(',', $data['delivery_way']);
        $make_order = app()->make(StoreCouponRepository::class);
        $where = [['coupon_id', 'in', $data['give_coupon_ids']]];
        $data['coupon'] = $make_order->selectWhere($where, 'coupon_id,title')->toArray();
        $spu_make = app()->make(SpuRepository::class);

        $append = [];
        if ($data['product_type'] == 0) {
            $append = ['us_status'];
            $activeId = 0;
        }
        if ($data['product_type'] == 1) {
            $activeId = $data->seckillActive->seckill_active_id;
            $make = app()->make(StoreOrderRepository::class);
            $append = ['us_status', 'seckill_status'];
        }
        if ($data['product_type'] == 2) $make = app()->make(ProductPresellSkuRepository::class);
        if ($data['product_type'] == 3) $make = app()->make(ProductAssistSkuRepository::class);
        if ($data['product_type'] == 4) $make = app()->make(ProductGroupSkuRepository::class);

        $spu_where = ['activity_id' => $activeId, 'product_type' => $data['product_type'], 'product_id' => $id];
        $spu = $spu_make->getSearch($spu_where)->find();
        $data['star'] = $spu['star'] ?? '';
        $data['mer_labels'] = $spu['mer_labels'] ?? '';
        $data['sys_labels'] = $spu['sys_labels'] ?? '';

        $data->append($append);
        $mer_cat = [];
        if (isset($data['merCateId'])) {
            foreach ($data['merCateId'] as $i) {
                $mer_cat[] = $i['mer_cate_id'];
            }
        }
        $data['mer_cate_id'] = $mer_cat;
        foreach ($data['attr'] as $k => $v) {
            $data['attr'][$k] = [
                'value' => $v['attr_name'],
                'detail' => $v['attr_values'],
                'value_english' => $v['attr_name_english'],
                'detail_english' => $v['attr_values_english'],
                'value_spanish' => $v['attr_name_spanish'],
                'detail_spanish' => $v['attr_values_spanish']
            ];
        }
        $attrValue = (in_array($data['product_type'], [3, 4])) ? $data['oldAttrValue'] : $data['attrValue'];
        unset($data['oldAttrValue'], $data['attrValue']);
        $arr = [];
        if (in_array($data['product_type'], [1, 3])) $value_make = app()->make(ProductAttrValueRepository::class);
        foreach ($attrValue as $key => $item) {
            if ($data['product_type'] == 1) {
                $value = $value_make->getSearch(['sku' => $item['sku'], 'product_id' => $data['old_product_id']])->find();
                $old_stock = $value['stock'];
                $item['sales'] = $make->skuSalesCount($item['unique']);
            }
            if ($data['product_type'] == 2) {
                $item['presellSku'] = $make->getSearch(['product_presell_id' => $activeId, 'unique' => $item['unique']])->find();
                if (is_null($item['presellSku'])) continue;
            }
            if ($data['product_type'] == 3) {
                $item['assistSku'] = $make->getSearch(['product_assist_id' => $activeId, 'unique' => $item['unique']])->find();
                if (is_null($item['assistSku']))
                    continue;
            }
            if ($data['product_type'] == 4) {
                $item['_sku'] = $make->getSearch(['product_group_id' => $activeId, 'unique' => $item['unique']])->find();
                if (is_null($item['_sku']))
                    continue;
            }
            $sku = explode(',', $item['sku']);
            $item['old_stock'] = $old_stock ?? $item['stock'];
            foreach ($sku as $k => $v) {
                $item['value' . $k] = $v;
            }
            $other_param = json_decode($item['other_param'],true);
            if(is_array($other_param)){
                $other_param_cn = [];
                $other_param_en = [];
                $other_param_sn = [];
                $other_param_value = [];
                foreach($other_param as $ke=>$vv){
                    $other_param_cn[] = $vv['title'];
                    $other_param_en[] = $vv['title_english'];
                    $other_param_sn[] = $vv['title_spanish'];
                    $other_param_value[] = $vv['value'];
                }
                $item['other_param'] = implode("\n",$other_param_cn);
                $item['other_param_english'] = implode("\n",$other_param_en);
                $item['other_param_spanish'] = implode("\n",$other_param_sn);
                $item['other_param_value'] = implode("\n",$other_param_value);

            }else{
                $item['other_param'] = '';
                $item['other_param_english'] = '';
                $item['other_param_spanish'] = '';
                $item['other_param_value'] = '';
            }

            $other_param_or = json_decode($item['other_param_or'],true);
            if(is_array($other_param_or)){
                $other_param_or_cn = [];
                $other_param_or_en = [];
                $other_param_or_sn = [];
                $other_param_or_value = [];
                foreach($other_param_or as $ke=>$vv){
                    $other_param_or_cn[] = $vv['title'];
                    $other_param_or_en[] = $vv['title_english'];
                    $other_param_or_sn[] = $vv['title_spanish'];
                    $other_param_or_value[] = $vv['value'];
                }
                $item['other_param_or'] = implode("\n",$other_param_or_cn);
                $item['other_param_or_english'] = implode("\n",$other_param_or_en);
                $item['other_param_or_spanish'] = implode("\n",$other_param_or_sn);
                $item['other_param_or_value'] = implode("\n",$other_param_or_value);

            }else{
                $item['other_param_or'] = '';
                $item['other_param_or_english'] = '';
                $item['other_param_or_spanish'] = '';
                $item['other_param_or_value'] = '';
            }

            $arr[] = $item;
        }

        $data['attrValue'] = $arr;

        $content = $data['content']['content'] ?? '';
        $content_english = $data['content']['content_english'] ?? '';
        $content_spanish = $data['content']['content_spanish'] ?? '';
        if ($conType){
            $content = json_decode($content);
            $content_english = json_decode($content_english);
            $content_spanish = json_decode($content_spanish);
        }
        unset($data['content']);
        $data['content'] = $content;
        $data['content_english'] = $content_english;
        $data['content_spanish'] = $content_spanish;
        return $data;
    }

    /**
     * TODO 后台管理需要的商品详情 备份
     * @param int $id
     * @param int|null $activeId
     * @return array|\think\Model|null
     * @author Qinii
     * @day 2020-11-24
     */
//    public function getAdminOneProduct(int $id, ?int $activeId, $conType = 0)
//    {
//        $lang = get_multi_lang();
//
//        $with = ['attr', 'attrValue', 'oldAttrValue',  'merCateId.category', 'storeCategory', 'brand', 'temp', 'seckillActive',
//            'content' => function($query) use($conType){
//                $query->where('type',$conType);
//            },
//            'merchant'=> function($query){
//                $query->field('mer_id,mer_avatar,mer_name,is_trader');
//            },
//            'guarantee.templateValue.value',
//            'attr' => function ($query) use ($lang) {
//                if (strcmp($lang, 'chinese') != 0) {
//                    $query->field("product_id, attr_name_$lang as attr_name, attr_values_$lang as attr_values, type");
//                } else {
//                    $query->field("product_id, attr_name, attr_values, type");
//                }
//            },
//            'attrValue' => function ($query) use ($lang) {
//                if (strcmp($lang, 'chinese') != 0) {
//                    $query->field("product_id, detail_$lang as detail, sku_$lang as sku, stock, sales, image, bar_code, cost, ot_price, price, volume, weight, type, extension_one, extension_two, unique");
//                }else{
//                    $query->field("product_id, detail, sku, stock, sales, image, bar_code, cost, ot_price, price, volume, weight, type, extension_one, extension_two, unique");
//                }
//            },
//        ];
//
//        $data = $this->dao->geTrashedtProduct($id)->with($with)->find();
//
//        $data['delivery_way']  = empty($data['delivery_way']) ? [2] : explode(',',$data['delivery_way']);
//        $make_order = app()->make(StoreCouponRepository::class);
//        $where = [['coupon_id', 'in', $data['give_coupon_ids']]];
//        $data['coupon'] = $make_order->selectWhere($where, 'coupon_id,title')->toArray();
//        $spu_make = app()->make(SpuRepository::class);
//
//        $append = [];
//        if ($data['product_type'] == 0) {
//            $append = ['us_status'];
//            $activeId = 0;
//        }
//        if ($data['product_type'] == 1){
//            $activeId = $data->seckillActive->seckill_active_id;
//            $make = app()->make(StoreOrderRepository::class);
//            $append = ['us_status','seckill_status'];
//        }
//        if ($data['product_type'] == 2) $make = app()->make(ProductPresellSkuRepository::class);
//        if ($data['product_type'] == 3) $make = app()->make(ProductAssistSkuRepository::class);
//        if ($data['product_type'] == 4) $make = app()->make(ProductGroupSkuRepository::class);
//
//        $spu_where = ['activity_id' => $activeId, 'product_type' => $data['product_type'], 'product_id' => $id];
//        $spu = $spu_make->getSearch($spu_where)->find();
//        $data['star'] = $spu['star'] ?? '';
//        $data['mer_labels'] = $spu['mer_labels'] ?? '';
//        $data['sys_labels'] = $spu['sys_labels'] ?? '';
//
//        $data->append($append);
//        $mer_cat = [];
//        if (isset($data['merCateId'])) {
//            foreach ($data['merCateId'] as $i) {
//                $mer_cat[] = $i['mer_cate_id'];
//            }
//        }
//        $data['mer_cate_id'] = $mer_cat;
//
//        foreach ($data['attr'] as $k => $v) {
//            $data['attr'][$k] = [
//                'value' => $v['attr_name'],
//                'detail' => $v['attr_values']
//            ];
//        }
//        $attrValue = (in_array($data['product_type'], [3, 4])) ?  $data['oldAttrValue'] : $data['attrValue'];
//        unset($data['oldAttrValue'], $data['attrValue']);
//        $arr = [];
//        if (in_array($data['product_type'], [1, 3])) $value_make = app()->make(ProductAttrValueRepository::class);
//        foreach ($attrValue as $key => $item) {
//            if ($data['product_type'] == 1) {
//                $value = $value_make->getSearch(['sku' => $item['sku'], 'product_id' => $data['old_product_id']])->find();
//                $old_stock = $value['stock'];
//                $item['sales'] = $make->skuSalesCount($item['unique']);
//            }
//            if ($data['product_type'] == 2) {
//                $item['presellSku'] = $make->getSearch(['product_presell_id' => $activeId, 'unique' => $item['unique']])->find();
//                if (is_null($item['presellSku'])) continue;
//            }
//            if ($data['product_type'] == 3) {
//                $item['assistSku'] = $make->getSearch(['product_assist_id' => $activeId, 'unique' => $item['unique']])->find();
//                if (is_null($item['assistSku']))
//                    continue;
//            }
//            if ($data['product_type'] == 4) {
//                $item['_sku'] = $make->getSearch(['product_group_id' => $activeId, 'unique' => $item['unique']])->find();
//                if (is_null($item['_sku']))
//                    continue;
//            }
//            $sku = explode(',', $item['sku']);
//            $item['old_stock'] = $old_stock ?? $item['stock'];
//            foreach ($sku as $k => $v) {
//                $item['value' . $k] = $v;
//            }
//            $arr[] = $item;
//        }
//
//        $data['attrValue'] = $arr;
//
//        $content = $data['content']['content'] ?? '';
//        if ($conType) $content = json_decode($content);
//        unset($data['content']);
//        $data['content'] = $content;
//        return $data;
//    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @param $type
     * @param int|null $merId
     * @return array
     */
    public function switchType($type, ?int $merId = 0, $productType = 0)
    {
        $stock = 0;
        if ($merId) $stock = merchantConfig($merId, 'mer_store_stock');
        switch ($type) {
            case 1:
                $where = ['is_show' => 1, 'status' => 1,];
                break;
            case 2:
                $where = ['is_show' => 0, 'status' => 1];
                break;
            case 3:
                $where = ['is_show' => 1, 'stock' => 0, 'status' => 1];
                break;
            case 4:
                $where = ['stock' => $stock ? $stock : 0, 'status' => 1];
                break;
            case 5:
                $where = ['soft' => true];
                break;
            case 6:
                $where = ['status' => 0];
                break;
            case 7:
                $where = ['status' => -1];
                break;
            case 20:
                $where = ['status' => 1];
                break;
            default:
                //                $where = ['is_show' => 1, 'status' => 1];
                break;
        }
        if ($productType == 0) {
            $where['product_type'] = $productType;
            if (!$merId) $where['is_gift_bag'] = 0;
        }
        if ($productType == 1) {
            $where['product_type'] = $productType;
        }
        if ($productType == 10) {
            $where['is_gift_bag'] = 1;
        }
        if (!$merId) $where['star'] = '';
        return $where;
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/18
     * @param int|null $merId
     * @return array
     */
    public function getFilter(?int $merId, $name = '', $productType = 0)
    {
        $result = [];
        $result[] = [
            'type' => 1,
            'name' => lang('on_offer') . $name,
            'count' => $this->dao->search($merId, $this->switchType(1, $merId, $productType))->count()
        ];
        $result[] = [
            'type' => 2,
            'name' => lang('In_the_warehouse') . $name,
            'count' => $this->dao->search($merId, $this->switchType(2, $merId, $productType))->count()
        ];
        if ($merId) {
            $result[] = [
                'type' => 3,
                'name' => lang('sell_out') . $name,
                'count' => $this->dao->search($merId, $this->switchType(3, $merId, $productType))->count()
            ];
            $result[] = [
                'type' => 4,
                'name' => lang('Alert_stock'),
                'count' => $this->dao->search($merId, $this->switchType(4, $merId, $productType))->count()
            ];
        }
        $result[] = [
            'type' => 6,
            'name' => lang('Pending review') . $name,
            'count' => $this->dao->search($merId, $this->switchType(6, $merId, $productType))->count()
        ];
        $result[] = [
            'type' => 7,
            'name' => lang('Fail_the_audit') . $name,
            'count' => $this->dao->search($merId, $this->switchType(7, $merId, $productType))->count()
        ];
        if ($merId) {
            $result[] = [
                'type' => 5,
                'name' => lang('recycle_bin') . $name,
                'count' => $this->dao->search($merId, $this->switchType(5, $merId, $productType))->count()
            ];
        }
        return $result;
    }

    /**
     * TODO 商户商品列表
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param int $merId
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     */
    public function getList(?int $merId, array $where, int $page, int $limit)
    {
        if (empty($where['order'])) {
            unset($where['order']);
        }
        $query = $this->dao->search($merId, $where)->with(['merCateId.category', 'storeCategory', 'brand']);
        if (!isset($where['order'])) {
            $query->order('Product.create_time DESC');
        }
        $count = $query->count();
        $list = $query->page($page, $limit)->setOption('field', [])->field($this->filed)->select();
        $list->each(function ($item) {
            $item['mer_labels'] = app()->make(ProductLabelRepository::class)
                ->getSearch(['status' => 1])->whereIn('product_label_id', $item->mer_labels)
                ->field('product_label_id id,label_name name')
                ->select();
            return $item;
        });
        $list->append(['max_extension', 'min_extension', 'us_status']);

        return compact('count', 'list');
    }

    /**
     * TODO 商户秒杀商品列表
     * @param int|null $merId
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Qinii
     * @day 2020-08-04
     */
    public function getSeckillList(?int $merId, array $where, int $page, int $limit)
    {
        $make = app()->make(StoreOrderRepository::class);
        $query = $this->dao->search($merId, $where)->with(['merCateId.category', 'storeCategory', 'brand', 'attrValue ', 'seckillActive']);
        $count = $query->count();
        $list = $query->page($page, $limit)->setOption('field', [])->field($this->filed)->order('sort DESC')->select()
            ->each(function ($item) use ($make, $where) {
                $item['mer_labels'] = app()->make(ProductLabelRepository::class)
                    ->getSearch(['status' => 1])->whereIn('product_label_id', $item->mer_labels)
                    ->field('product_label_id id,label_name name')
                    ->select();
                $result = $this->getSeckillAttrValue($item['attrValue'], $item['old_product_id']);
                $item['stock'] = $result['stock'];
                return $item;
            });
        $list->append(['seckill_status', 'us_status']);
        return compact('count', 'list');
    }

    /**
     * TODO 平台商品列表
     * @Author:Qinii
     * @Date: 2020/5/11
     * @param int $merId
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     */
    public function getAdminList(?int $merId, array $where, int $page, int $limit)
    {
        $query = $this->dao->search($merId, $where)->with([
            'merCateId.category',
            'storeCategory',
            'brand',
            'merchant',
        ]);
        $count = $query->count();
        $list = $query->page($page, $limit)->setOption('field', [])->field($this->admin_filed)->select()
            ->each(function ($item) {
                $item['sys_labels'] = app()->make(ProductLabelRepository::class)
                    ->getSearch(['status' => 1])->whereIn('product_label_id', $item->sys_labels)
                    ->field('product_label_id id,label_name name')
                    ->select();
                return $item;
            });;
        $list->append(['max_extension', 'min_extension', 'us_status']);
        return compact('count', 'list');
    }

    /**
     * TODO 平台秒杀商品列表
     * @param int|null $merId
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Qinii
     * @day 2020-08-04
     */
    public function getAdminSeckillList(?int $merId, array $where, int $page, int $limit)
    {
        $make = app()->make(StoreOrderRepository::class);
        $query = $this->dao->search($merId, $where)->with([
            'merCateId.category',
            'storeCategory',
            'brand',
            'merchant',
            'seckillActive',
            'attrValue',
        ]);
        $count = $query->count();
        $list = $query->page($page, $limit)
            ->field('Product.*,U.star,U.rank')
            ->select()
            ->each(function ($item) use ($make, $where) {
                $item['sys_labels'] = app()->make(ProductLabelRepository::class)
                    ->getSearch(['status' => 1])->whereIn('product_label_id', $item->sys_labels)
                    ->field('product_label_id id,label_name name')
                    ->select();
                $result = $this->getSeckillAttrValue($item['attrValue'], $item['old_product_id']);
                $item['stock'] = $result['stock'];
                $item['sales'] = app()->make(StoreOrderRepository::class)->seckillOrderCounut($item['product_id']);
                return $item;
            });
        $list->append(['seckill_status', 'us_status']);
        return compact('count', 'list');
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/28
     * @param array $where
     * @param int $page
     * @param int $limit
     * @param $userInfo
     * @return array
     */
    public function getApiSearch($merId, array $where, int $page, int $limit, $userInfo)
    {
        $where = array_merge($where, $this->dao->productShow());
        //搜索记录
        if (isset($where['keyword']) && !empty($where['keyword']))
            app()->make(UserVisitRepository::class)->searchProduct($userInfo ? $userInfo['uid'] : 0, $where['keyword'], (int)($where['mer_id'] ?? 0));
        $query = $this->dao->search($merId, $where)->with(['merchant', 'issetCoupon']);
        $count = $query->count();
        $list = $query->page($page, $limit)->setOption('field', [])->field($this->admin_filed)->select();
        $append[] = 'max_extension';
        if ($this->getUserIsPromoter($userInfo)) $list->append($append);
        return compact('count', 'list');
    }

    /**
     * TODO 秒杀列表
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Qinii
     * @day 2020-08-04
     */
    public function getApiSeckill(array $where, int $page, int $limit)
    {
        $field = 'Product.product_id,Product.mer_id,is_new,U.keyword,brand_id,U.image,U.product_type,U.store_name,U.sort,U.rank,star,rate,reply_count,sales,U.price,cost,ot_price,stock,extension_type,care_count,unit_name,U.create_time';
        $make = app()->make(StoreOrderRepository::class);
        $res = app()->make(StoreSeckillTimeRepository::class)->getBginTime($where);
        $count = 0;
        $list = [];

        if ($res) {
            $where = [
                'start_time' => $res['start_time'],
                'end_time' => $res['end_time'],
                'day' => date('Y-m-d', time()),
                'star' => ''
            ];
            $query = $this->dao->seckillSearch($where)->with(['seckillActive']);
            $count = $query->count();
            $list = $query->page($page, $limit)->setOption('field', [])->field($field)->select()
                ->each(function ($item) use ($make) {
                    $item['sales'] = $make->seckillOrderCounut($item['product_id']);
                    $item['stop'] = $item->end_time;
                    return $item;
                });
        }
        return compact('count', 'list');
    }

    /**
     * TODO 平台礼包列表
     * @param array $where
     * @param int $page
     * @param int $limit
     * @return array
     * @author Qinii
     * @day 2020-06-01
     */
    public function getBagList(array $where, int $page, int $limit)
    {
        $query = $this->dao->search(null, $where)->with(['merCateId.category', 'storeCategory', 'brand', 'merchant' => function ($query) {
            $query->field('mer_id,mer_avatar,mer_name,product_score,service_score,postage_score,status,care_count,is_trader');
        }]);
        $count = $query->count($this->dao->getPk());
        $list = $query->page($page, $limit)->setOption('field', [])->field($this->filed)->select();

        return compact('count', 'list');
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/28
     * @param array $where
     * @return mixed
     */
    public function getBrandByCategory(array $where)
    {
        $mer_id = $where['mer_id'] ? $where['mer_id'] : null;
        unset($where['mer_id']);
        $query = $this->dao->search($mer_id, $where);
        return $query->group('brand_id')->column('brand_id');
    }

    /**
     * api 获取商品详情
     * @Author:Qinii
     * @Date: 2020/5/30
     * @param $id
     * @param $userInfo
     */
    public function detail(int $id, $userInfo)
    {
        $where = [
            'is_show' => 1,
            'status' => 1,
            'is_used' => 1,
            'mer_status' => 1,
            'product_id' => $id
        ];
        return $this->apiProductDetail($where, 0, null, $userInfo);
    }

    public function productRecommend($id, $page, $limit){

        return $this->getProductRecommend($id, $page, $limit);
    }


    /**
     * TODO api秒杀商品详情
     * @param int $id
     * @author Qinii
     * @day 2020-08-05
     */
    public function seckillDetail(int $id, $userInfo)
    {
        $where = $this->seckillShow();
        $where['product_id'] = $id;
        return $this->apiProductDetail($where, 1, null, $userInfo);
    }


    public function apiProductDetail(array $where, int $productType, ?int $activityId, $userInfo = null)
    {
        $lang = get_multi_lang();

        if (strcmp($lang, 'chinese') != 0)
            $field = "cate_id,is_show,product_id,mer_id,image,slider_image,store_name_$lang as store_name,store_info_$lang as store_info,unit_name_$lang as unit_name,price,cost,ot_price,stock,sales,video_link,product_type,extension_type,old_product_id,rate,guarantee_template_id,temp_id,once_count,integral_rate,delivery_way,delivery_free,demo_address,demo_num,to_days,to_days_int";
        else
            $field = 'cate_id,is_show,product_id,mer_id,image,slider_image,store_name,store_info,unit_name,price,cost,ot_price,stock,sales,video_link,product_type,extension_type,old_product_id,rate,guarantee_template_id,temp_id,once_count,integral_rate,delivery_way,delivery_free,demo_address,demo_num,to_days,to_days_int';

        $with = [
            'attr',
            'content' => function ($query) {
                $query->order('type ASC');
            },
            'attrValue',
            'oldAttrValue',
            'merchant' => function ($query) use($lang){
                if (strcmp($lang, 'chinese') != 0)
                    $field = "is_trader,type_id,mer_id,mer_name_$lang as mer_name,mer_avatar,product_score,service_score,postage_score,service_phone,care_count";
                else
                    $field = 'is_trader,type_id,mer_id,mer_name,mer_avatar,product_score,service_score,postage_score,service_phone,care_count';
                $query->field($field)->with(['recommend', 'type_name'])->append(['isset_certificate', 'services_type']);
            },
            'seckillActive' => function ($query) {
                $query->field('start_day,end_day,start_time,end_time,product_id');
            },
            'temp',
            'attr' => function ($query) use ($lang) {
                if (strcmp($lang, 'chinese') != 0)
                    $query->field("product_id, attr_name_$lang as attr_name, attr_values_$lang as attr_values, type");
                else
                    $query->field("product_id, attr_name, attr_values, type");
            },
            'attrValue' => function ($query) use ($lang) {
                if (strcmp($lang, 'chinese') != 0)
                    $query->field("product_id, detail_$lang as detail, sku_$lang as sku, stock, sales, image, bar_code, cost, ot_price, price, volume, weight, type, extension_one, extension_two, unique,freight,clearance,moq,i_price,product_long,product_wide,product_high,box_long,box_wide,box_high,num_cases,gross_weight,other_param,other_param_or");
                else
                    $query->field("product_id, detail, sku, stock, sales, image, bar_code, cost, ot_price, price, volume, weight, type, extension_one, extension_two, unique,freight,clearance,moq,i_price,product_long,product_wide,product_high,box_long,box_wide,box_high,num_cases,gross_weight,other_param,other_param_or");
            }
        ];

        $append = ['guaranteeTemplate'];
        $res = $this->dao->getWhere($where, $field, $with);

        if ($res) {
            switch ($res['product_type']) {
                case 0:
                    $append[] = 'max_integral';
                    break;
                case 1:
                    $_where = $this->dao->productShow();
                    $_where['product_id'] = $res['old_product_id'];
                    $oldProduct = $this->dao->getWhere($_where);
                    $result = $this->getSeckillAttrValue($res['attrValue'], $res['old_product_id']);
                    $res['attrValue'] = $result['item'];

                    $res['stock'] = $result['stock'];
                    $res['stop'] = strtotime(date('Y-m-d', time()) . $res['seckillActive']['end_time'] . ':00:00');
                    $res['sales'] = app()->make(StoreOrderRepository::class)->seckillOrderCounut($where['product_id']);
                    $res['quota'] = $this->seckillStock($where['product_id']);
                    $res['old_status'] = $oldProduct ? 1 : 0;
                    $append[] = 'seckill_status';
                    break;
                default:
                    break;
            }
            if ($userInfo) {
                $relation_make = app()->make(UserRelationRepository::class);
                $type_id = $activityId ?? $where['product_id'];
                try {
                    $isRelation = $relation_make->getUserRelation(['type_id' => $type_id, 'type' => $res['product_type']], $userInfo['uid']);
                } catch (\Exception $e) {
                    $isRelation = false;
                }
                if ($this->getUserIsPromoter($userInfo) && $productType == 0) {
                    $append[] = 'max_extension';
                    $append[] = 'min_extension';
                }
            }

            $attr = $this->detailAttr($res['attr']);
            $attrValue = (in_array($res['product_type'], [3, 4])) ? $res['oldAttrValue'] : $res['attrValue'];
            $sku = $this->detailAttrValue($attrValue, $userInfo, $productType, $activityId);

            $res['isRelation'] = $isRelation ?? false;
            $care = false;
            if ($userInfo) {
                $care = app()->make(MerchantRepository::class)->getCareByUser($res['mer_id'], $userInfo->uid);
            }
            $res['merchant']['top_banner'] = merchantConfig($res['mer_id'], 'mer_pc_top');
            $res['merchant']['care'] = $care;
            if (systemConfig('sys_reply_status')) {
                $res['replayData'] = app()->make(ProductReplyRepository::class)->getReplyRate($res['product_id']);
                $append[] = 'topReply';
            } else {
                $res['replayData'] = null;
            }

            unset($res['attr'], $res['attrValue'], $res['oldAttrValue'], $res['seckillActive']);

            $res['attr'] = $attr;
            if($where['product_id'] == 536){
                foreach ($sku as $k=>$v){
                    $sku[$k]['local_freight'] = 0;
                }
            }
            foreach ($sku as $k=>$v){
                $other_param = str_replace("\n",'',$sku[$k]['other_param']);
                $sku[$k]['other_param'] = json_decode($other_param,true);

                $other_param_or = str_replace("\n",'',$sku[$k]['other_param_or']);
                $sku[$k]['other_param_or'] = json_decode($other_param_or,true);

                $sku[$k]['product_long'] = 0;
                $sku[$k]['product_wide'] = 0;
                $sku[$k]['product_high'] = 0;
                $sku[$k]['box_long'] = 0;
                $sku[$k]['box_wide'] = 0;
                $sku[$k]['box_high'] = 0;
                $sku[$k]['num_cases'] = 0;
                $sku[$k]['gross_weight'] = 0;
                $sku[$k]['volume'] = 0;
                $sku[$k]['weight'] = 0;
                $sku[$k]['freight'] = 0;
            }
            $res['sku'] = $sku;
            $res->append($append);
            if ($res['content'] && $res['content']['type'] == 1){
                if (strcmp($lang, 'chinese') != 0){
                    $res['content']['content'] = json_decode($res['content']["content_$lang"]) ? json_decode($res['content']["content_$lang"]) : '';
                }else{
                    $res['content']['content'] = json_decode($res['content']['content']) ? json_decode($res['content']['content']) : '';
                }
            }else{
                if (strcmp($lang, 'chinese') != 0){
                    $res['content']['content'] = $res['content']["content_$lang"] ? $res['content']["content_$lang"] : '';
                }
            }
        }
//        $res['categorylist'] = app()->make(StoreCategoryRepository::class)->getPathName($res['cate_id']);
        $res['categorylist'] = app()->make(StoreCategoryRepository::class)->getIdPathName($res['cate_id']);
        $res['once_count'] = get_exchange($res['once_count']);
        $res['ot_price'] = get_exchange($res['ot_price']);
        $res['price'] = get_exchange($res['price']);
        $res['i_price'] = get_exchange($res['i_price']);
        $res['freight'] = get_exchange($res['freight']);
        $res['clearance'] = get_exchange($res['clearance']);
        if($res['ot_price'] > $res['price']){
            $res['discount'] = round((((float)$res['ot_price'] - (float)$res['price']) / (float)$res['ot_price']) * 100 , 0);
        }else{
            $res['discount'] = 0;
        }

        $recommend = [];
        foreach ($res['merchant']['recommend'] as $k=>$v){
            if($v['product_id'] == $res['product_id']){
                unset($res['merchant']['recommend'][$k]);
                continue;
            }
            $v['price'] = get_exchange($v['price']);
            $recommend[] = $v;
        }
        $res['merchant']['recommend'] = $recommend;
        return $res;
    }

    public function getToDay($where){
        return $this->dao->getWhere($where);
    }

    /**
     * TODO 单商品属性
     * @param $data
     * @return array
     * @author Qinii
     * @day 2020-08-05
     */
    public function detailAttr($data, $preview = 0)
    {
        $attr = [];
        foreach ($data as $key => $item) {
            $attr[$key] = $item;
            $arr = [];
            if ($preview) {
                $item['attr_values'] = explode('-!-', $item['attr_values']);
                $attr[$key]['attr_values'] = $item['attr_values'];
            }

            foreach ($item['attr_values'] as $i => $value) {
                $arr[] = [
                    'attr' => $value,
                    'check' => false
                ];
            }
            $attr[$key]['attr_value'] = $arr;
        }
        return $attr;
    }

    /**
     * TODO 获取秒杀商品的库存数
     * @param array $data
     * @param int $oldProductId
     * @return array
     * @author Qinii
     * @day 2020-11-12
     */
    public function getSeckillAttrValue($data, $oldProductId)
    {
        /**
         *  秒杀商品限购数量
         *  原商品库存 > 限购数
         *      销量 = 订单总数 - 退款退货 - （未发货且仅退款）
         *      限购数 = 限购数 - 销量
         *  原商品库存 < 限购数
         *      限购数 = 原商品库存
         */
        $make = app()->make(ProductAttrValueRepository::class);
        $order_make = app()->make(StoreOrderRepository::class);
        $stock = 0;
        $item = [];
        foreach ($data as $k => $value) {
            $where = [
                'sku' => $value['sku'],
                'product_id' => $oldProductId
            ];
            //愿商品库存信息
            $attr = $make->getWhere($where);
            $value['stock'] = ($attr['stock'] < $value['stock']) ? $attr['stock'] : $value['stock'] - $order_make->seckillSkuOrderCounut($value['unique']);
            $stock = $stock + $value['stock'];
            $item[] = $value;
        }
        return compact('item', 'stock');
    }

    /**
     * TODO 单商品sku
     * @param $data
     * @param $userInfo
     * @return array
     * @author Qinii
     * @day 2020-08-05
     */
    public function detailAttrValue($data, $userInfo, $productType = 0, $artiveId = null)
    {
        $sku = [];
        $make_presll = app()->make(ProductPresellSkuRepository::class);
        $make_assist = app()->make(ProductAssistSkuRepository::class);
        $make_group = app()->make(ProductGroupSkuRepository::class);
        foreach ($data as $k => $value) {
            /*$other_param = json_decode($value['other_param'],true);
            $value['other_param_english'] = '';
            $value['other_param_spanish'] = '';
            $value['other_param_value'] = '';
            if(is_array($other_param)){
                $other_param_cn = [];
                $other_param_en = [];
                $other_param_sn = [];
                $other_param_value = [];
                foreach($other_param as $ke=>$vv){
                    $other_param_cn[] = $vv['title'];
                    $other_param_en[] = $vv['title_english'];
                    $other_param_sn[] = $vv['title_spanish'];
                    $other_param_value[] = $vv['value'];
                }
                $value['other_param'] = implode("\n",$other_param_cn);
                $value['other_param_english'] = implode("\n",$other_param_en);
                $value['other_param_spanish'] = implode("\n",$other_param_sn);
                $value['other_param_value'] = implode("\n",$other_param_value);
            }*/

            $_value = [
                'sku' => $value['sku'],
                'price' => $value['price'],
                'cost' => $value['cost'],
                'ot_price' => $value['ot_price'],
                'stock' => $value['stock'],
                'image' => $value['image'],
                'weight' => $value['weight'],
                'volume' => $value['volume'],
                'sales' => $value['sales'],
                'unique' => $value['unique'],
                'bar_code' => $value['bar_code'],
                'freight' => $value['freight'],
                'clearance' => $value['clearance'],
                'moq' => $value['moq'],
                'i_price' => $value['i_price'],
                'product_long' => $value['product_long'],
                'product_wide' => $value['product_wide'],
                'product_high' => $value['product_high'],
                'box_long' => $value['box_long'],
                'box_wide' => $value['box_wide'],
                'box_high' => $value['box_high'],
                'num_cases' => $value['num_cases'],
                'gross_weight' => $value['gross_weight'],
                'other_param' => $value['other_param'],
                'other_param_or' => $value['other_param_or'],
            ];
            if ($productType == 0) {
                $_value['ot_price'] = $value['ot_price'];
            }
            //            //秒杀
            //            if ($productType == 1 && $flag) {
            //                $_value['stock'] = $value['stock'] - $make->seckillSkuOrderCounut($value['unique']); //获取sku的销量
            //            }
            //预售
            if ($productType == 2) {
                $_sku = $make_presll->getSearch(['product_presell_id' => $artiveId, 'unique' => $value['unique']])->find();
                if (!$_sku) continue;
                $_value['price'] = $_sku['presell_price'];
                $_value['stock'] = $_sku['stock'];
                $_value['down_price'] = $_sku['down_price'];
            }
            //助力
            if ($productType == 3) {
                $_sku = $make_assist->getSearch(['product_assist_id' => $artiveId, 'unique' => $value['unique']])->find();
                if (!$_sku) continue;
                $_value['price'] = $_sku['assist_price'];
                $_value['stock'] = $_sku['stock'];
            }
            //拼团
            if ($productType == 4) {
                $_sku = $make_group->getSearch(['product_group_id' => $artiveId, 'unique' => $value['unique']])->find();
                if (!$_sku) continue;
                $_value['price'] = $_sku['active_price'];
                $_value['stock'] = $_sku['stock'];
            }
            //推广员
            if ($this->getUserIsPromoter($userInfo)) {
                $_value['extension_one'] = $value->bc_extension_one;
                $_value['extension_two'] = $value->bc_extension_two;
            }
            $_value['price'] = get_exchange($_value['price']);
            $_value['cost'] = get_exchange($_value['cost']);
            $_value['ot_price'] = get_exchange($_value['ot_price']);
            $_value['i_price'] = get_exchange($_value['i_price']);
            $_value['freight'] = get_exchange($_value['freight']);
            $_value['clearance'] = get_exchange($_value['clearance']);
            $lang = get_multi_lang();
            $mxn = app()->make(SystemExchangeRateRepository::class)->getMex('spanish');
            if($lang == 'chinese'){
                $_value['local_freight'] = round(50 / $mxn,2);
            }elseif($lang == 'english'){
                $cn = round(50 / $mxn,2);
                $_value['local_freight'] = get_exchange($cn);
            }else{
                $_value['local_freight'] = 50;
            }
            $_value['local_freight'] = 0;
            $_value['product_volume'] = round($_value['product_long']*$_value['product_wide']*$_value['product_high'],2);
            $_value['box_volume'] = round($_value['box_long']*$_value['box_wide']*$_value['box_high'],2);

            $sku[$value['sku']] = $_value;
        }
        return $sku;
    }


    /**
     * TODO 秒杀商品库存检测
     * @param int $productId
     * @return bool|int
     * @author Qinii
     * @day 2020-08-05
     */
    public function seckillStock(int $productId)
    {
        $product = $this->dao->getWhere(['product_id' => $productId], '*', ['attrValue']);
        $count = app()->make(StoreOrderRepository::class)->seckillOrderCounut($productId);
        if ($product['stock'] > $count) {
            $make = app()->make(ProductAttrValueRepository::class);
            foreach ($product['attrValue'] as $item) {
                $attr = [
                    ['sku', '=', $item['sku']],
                    ['product_id', '=', $product['old_product_id']],
                    ['stock', '>', 0],
                ];
                if ($make->getWhereCount($attr)) return true;
            }
        }
        return false;
    }


    /**
     * @Author:Qinii
     * @Date: 2020/5/30
     * @param $userInfo
     * @return bool
     */
    public function getUserIsPromoter($userInfo)
    {
        return (isset($userInfo['is_promoter']) && $userInfo['is_promoter'] && systemConfig('extension_status')) ? true : false;
    }

    /**
     * @Author:Qinii
     * @Date: 2020/5/30
     * @param $userInfo
     * @param int|null $merId
     * @param $page
     * @param $limit
     * @return array
     */
    public function recommend($userInfo, ?int $merId, $page, $limit)
    {
        $where = ['order' => 'sales'];
        if (!is_null($userInfo)) {
            $cate_ids = app()->make(UserVisitRepository::class)->getRecommend($userInfo['uid']);
            if ($cate_ids) $where = ['cate_ids' => $cate_ids];
        }
        $where = array_merge($where, $this->switchType(1, $merId, 0), $this->dao->productShow());
        $query = $this->dao->search($merId, $where);
        $count = $query->count();
        $list = $query->page($page, $limit)->setOption('field', [])->with(['issetCoupon', 'merchant'])->select();

        return compact('count', 'list');
    }

    public function getProductRecommend($id, $page, $limit){
        $product = $this->getOne($id);
        $merId = $product->mer_id;
        $where = [];
        $where['not_id'] = $id;
        $where['is_good'] = 1;
        $query = $this->dao->search($merId, $where);
        $count = $query->count();
        $list = $query->page($page, $limit)->setOption('field', [])->field('*')->with(['issetCoupon', 'merchant'])->select();
        return compact('count', 'list');
    }

    /**
     * 检测是否有效
     * @Author:Qinii
     * @Date: 2020/6/1
     * @param $id
     * @return mixed
     */
    public function getOne($id)
    {
        $data = ($this->dao->getWhere([$this->dao->getPk() => $id]));
        if (!is_null($data) && $data->check()) return $data;
        return false;
    }

    public function switchStatus(array $id, $data, $product_type = 0)
    {
        $data['is_show'] = isset($data['is_show']) ? $data['is_show'] : 1;
        $status = $data['is_show'] ?? 0;

        if (isset($data['status'])) {
            $status = $data['status'];

        }
        $data['is_used'] = $data['is_show'];
        $is_show = $data['is_show'] ?? 0;
        $extension_status = systemConfig('extension_status');
        $make = app()->make(ProductAttrValueRepository::class);
        foreach ($id as $i) {
            $product = $this->getwhere(['product_id' => $i]);
            if ($is_show == 1) {
                $data['status'] = $is_show;
                if ($product['product_type'] == 2) throw new ValidateException('ID:' . $i . ' 商品正在参与预售活动');
                if ($product['product_type'] == 3) throw new ValidateException('ID:' . $i . ' 商品正在参与助力活动');
            }
            if ($extension_status && ($status == 1 || $is_show == 1) && $product->extension_type == 1) {
                if (!$make->checkExtensionById($i)) throw new ValidateException('设置佣金不能低于系统比例');
            }
            //queue(ChangeSpuStatusJob::class, ['id' => $i, 'product_type' => $product['product_type']]);
            app()->make(SpuRepository::class)->changeStatus($i,$product['product_type']);
            if (isset($data['status'])) {
                $title = ($data['status'] == -2) ? '下架提醒' : '审核结果';
                if ($product_type) {
                    if ($data['status'] == 1) {
                        $message = '您有1个秒杀商品审核通过';
                        $type = 'product_seckill_success';
                    }
                    if ($data['status'] == -1) {
                        $message = '您有1个秒杀商品审核失败';
                        $type = 'product_seckill_fail';
                    }
                    if ($data['status'] == -2) {
                        $message = '您有1个秒杀商品被下架';
                        $type = 'product_seckill_fail';
                    }
                } else {
                    if ($data['status'] == 1) {
                        $message = '您有1个商品审核通过';
                        $type = 'product_success';
                    }
                    if ($data['status'] == -1) {
                        $message = '您有1个商品审核失败';
                        $type = 'product_fail';
                    }
                    if ($data['status'] == -2) {
                        $message = '您有1个商品被下架';
                        $type = 'product_fail';
                    }
                }
                SwooleTaskService::merchant('notice', [
                    'type' => $type,
                    'data' => [
                        'title' => $title,
                        'message' => $message,
                        'id' => $i
                    ]
                ], $product['mer_id']);
            }
        }

        $this->dao->updates($id, $data);
    }

    /**
     * TODO 执行检测所有线上商品
     * @author Qinii
     * @day 2020-06-24
     */
    public function checkProductByExtension()
    {
        if (systemConfig('extension_status')) {
            $where = ['status' => 1, 'is_show' => 1, 'product_type' => 0];
            $make = app()->make(ProductAttrValueRepository::class);
            $query = $this->dao->search(null, $where)->where('extension_type', 1);
            $query->chunk(100, function ($prduct) use ($make) {
                foreach ($prduct as $item) {
                    if (!$make->checkExtensionById($item['product_id'])) {
                        $item->status = -2;
                        $item->refusal = '因佣金比例调整，商品佣金低于系统比例';
                        $item->save();
                        queue(ChangeSpuStatusJob::class, ['id' => $item['product_id'], 'product_type' => $item['product_type']]);
                        //app()->make(SpuRepository::class)->changeStatus($item['product_id'],$item['product_type']);
                    }
                }
            });
        }
    }

    public function wxQrCode(int $productId, int $productType, User $user)
    {
        $name = md5('pwx' . $productId . $productType . $user->uid . $user['is_promoter'] . date('Ymd')) . '.jpg';
        $make = app()->make(QrcodeService::class);
        $link = '';
        switch ($productType) {
            case 0: //普通商品
                $link = '/pages/goods_details/index';
                break;
            case 1: //秒杀商品
                $link = '/pages/activity/goods_seckill_details/index';
                break;
            case 2: //预售商品
                $link = '/pages/activity/presell_details/index';
                break;
            case 3: //助力商品
                $link = 'pages/activity/assist_detail/index';
                break;
            case 4: //拼团商品
                $link = '/pages/activity/combination_details/index';
                break;
            case 40: //拼团商品2
                $link = '/pages/activity/combination_status/index';
                break;
            default:
                return false;
        }
        $link = $link . '?id=' . $productId . '&spid=' . $user['uid'];
        $key = 'p' . $productType . '_' . $productId . '_' . $user['uid'];
        return $make->getWechatQrcodePath($name, $link, false, $key);
    }

    public function routineQrCode(int $productId, int $productType, User $user)
    {
        //小程序
        $name = md5('sprt' . $productId . $productType . $user->uid . $user['is_promoter'] . date('Ymd')) . '.jpg';
        $make = app()->make(QrcodeService::class);
        $params = 'id=' . $productId . '&spid=' . $user['uid'];
        $link = '';
        switch ($productType) {
            case 0: //普通商品
                $link = 'pages/goods_details/index';
                break;
            case 1: //秒杀商品
                $link = 'pages/activity/goods_seckill_details/index';
                break;
            case 2: //预售商品
                $link = 'pages/activity/presell_details/index';
                break;
            case 4: //拼团商品
                $link = 'pages/activity/combination_details/index';
                break;
            case 40: //拼团商品2
                $link = 'pages/activity/combination_status/index';
                break;
        }

        return $make->getRoutineQrcodePath($name, $link, $params);
    }

    /**
     * TODO 礼包是否超过数量限制
     * @param $merId
     * @return bool
     * @author Qinii
     * @day 2020-06-25
     */
    public function checkMerchantBagNumber($merId)
    {
        $where = ['is_gift_bag' => 1];
        $promoter_bag_number = systemConfig('max_bag_number');
        $count = $this->dao->search($merId, $where)->count();
        if (is_null($promoter_bag_number) || ($promoter_bag_number > $count)) return true;
        return false;
    }

    public function orderProductIncStock($order, $cart, $productNum = null)
    {
        $productNum = $productNum ?? $cart['product_num'];
        Db::transaction(function () use ($order, $cart, $productNum) {
            $productAttrValueRepository = app()->make(ProductAttrValueRepository::class);
            if ($cart['product_type'] == '1') {
                $oldId = $cart['cart_info']['product']['old_product_id'];
                $productAttrValueRepository->incSkuStock($oldId, $cart['cart_info']['productAttr']['sku'], $productNum);
                $this->dao->incStock($oldId, $productNum);
            } else if ($cart['product_type'] == '2') {
                $presellSku = app()->make(ProductPresellSkuRepository::class);
                $presellSku->incStock($cart['cart_info']['productPresellAttr']['product_presell_id'], $cart['cart_info']['productPresellAttr']['unique'], $productNum);
                $productAttrValueRepository->incStock($cart['product_id'], $cart['cart_info']['productAttr']['unique'], $productNum);
                $this->dao->incStock($cart['product_id'], $productNum);
            } else if ($cart['product_type'] == '3') {
                app()->make(ProductAssistSkuRepository::class)->incStock($cart['cart_info']['productAssistAttr']['product_assist_id'], $cart['cart_info']['productAssistAttr']['unique'], $productNum);
                $productAttrValueRepository->incStock($cart['cart_info']['product']['old_product_id'], $cart['cart_info']['productAttr']['unique'], $productNum);
                $this->dao->incStock($cart['cart_info']['product']['old_product_id'], $productNum);
            } else if ($cart['product_type'] == '4') {
                app()->make(ProductGroupSkuRepository::class)->incStock($cart['cart_info']['activeSku']['product_group_id'], $cart['cart_info']['activeSku']['unique'], $productNum);
                $this->dao->incStock($cart['cart_info']['product']['old_product_id'], $productNum);
                $productAttrValueRepository->incStock($cart['cart_info']['product']['old_product_id'], $cart['cart_info']['productAttr']['unique'], $productNum);
            } else {
                if (isset($cart['cart_info']['product']['old_product_id']) && $cart['cart_info']['product']['old_product_id'] > 0) {
                    $oldId = $cart['cart_info']['product']['old_product_id'];
                    $productAttrValueRepository->incSkuStock($oldId, $cart['cart_info']['productAttr']['sku'], $productNum);
                    $this->dao->incStock($oldId, $productNum);
                } else {
                    $productAttrValueRepository->incStock($cart['product_id'], $cart['cart_info']['productAttr']['unique'], $productNum);
                    $this->dao->incStock($cart['product_id'], $productNum);
                }
                if ($cart->integral > 0) {
                    $totalIntegral = bcmul($productNum, $cart->integral, 0);
                    $this->dao->descIntegral($cart->product_id, $totalIntegral, bcmul(bcdiv($totalIntegral, $order->integral, 2), $order->integral_price, 2));
                }
            }
        });
    }

    /**
     * TODO 商品验证
     * @param $data
     * @author Qinii
     * @day 2020-08-01
     */
    public function check($data, $merId)
    {
        if ($data['brand_id'] > 0 && !$this->merBrandExists($data['brand_id']))
            throw new ValidateException('品牌不存在');
        if (!$this->CatExists($data['cate_id']))
            throw new ValidateException('平台分类不存在');
        if (isset($data['mer_cate_id']) && !$this->merCatExists($data['mer_cate_id'], $merId))
            throw new ValidateException('不存在的商户分类');
        if ($data['delivery_way'] == 2 && !$this->merShippingExists($merId, $data['temp_id']))
            throw new ValidateException('运费模板不存在');
    }

    public function fictiForm(int $id)
    {
        $form = Elm::createForm(Route::buildUrl('systemStoreProductAddFicti', ['id' => $id])->build());
        $res = $this->dao->getWhere(['product_id' => $id], 'ficti,sales');
        $form->setRule([
            Elm::input('number', '现有虚拟销量', $res['ficti'])->readonly(true),
            Elm::radio('type', '修改类型', 1)
                ->setOptions([
                    ['value' => 1, 'label' => '增加'],
                    ['value' => 2, 'label' => '减少'],
                ]),
            Elm::number('ficti', '修改虚拟销量数', 0),
        ]);
        return $form->setTitle('修改虚拟销量数');
    }

    /**
     * TODO 普通商品加入购物车检测
     * @param int $prodcutId
     * @param string $unique
     * @param int $cartNum
     * @author Qinii
     * @day 2020-10-20
     */
    public function cartCheck(array $data, $userInfo)
    {
        $where = $this->dao->productShow();
        $where['product_id'] = $data['product_id'];
        unset($where['is_gift_bag']);
        $product = $this->dao->search(null, $where)->find();
        if (!$product) throw new ValidateException('商品已下架');
        if($data['order_class'] == 1){
            if ($product['once_count'] > 0) {
                if ($data['is_new']) {
                    $cart_num = $data['cart_num'];
                } else {
                    $cart_num = $this->productOnceCountCart($where['product_id'], $userInfo->uid);
                    $cart_num = $cart_num + $data['cart_num'];
                }
                if ($cart_num > $product['once_count']) throw new ValidateException('单次购买限制 ' . $product['once_count'] . ' 件');
            }
        }
        $value_make = app()->make(ProductAttrValueRepository::class);
        $sku = $value_make->getOptionByUnique($data['product_attr_unique']);

        if (!$sku) throw new ValidateException('SKU不存在');
        if($data['order_class'] == 1){
            if ($sku['stock'] < $data['cart_num']) throw new ValidateException('库存不足');
        }

        $cart = null;
        //分销礼包
        if ($product['is_gift_bag']) {
            if (!systemConfig('extension_status')) throw new ValidateException('分销功能未开启');
            if (!$data['is_new']) throw new ValidateException('礼包商品不可加入购物车');
            if ($data['cart_num'] !== 1) throw new ValidateException('礼包商品只能购买一个');
            if ($userInfo->is_promoter) throw new ValidateException('您已经是分销员了');
            $count = app()->make(StoreOrderRepository::class)->getTattendCount(['product_id' => $data['product_id'], 'product_type' => 0], $userInfo->uid)->count();
            if ($count) throw new ValidateException('礼包商品只能购买一个');
            $cart = null;
        } else {
            if (!$data['is_new']) {
                $cart_make = app()->make(StoreCartRepository::class);

                $_cart = $cart_make->getCartByProductSku($data['product_attr_unique'], $userInfo->uid);
                if($data['order_class'] == 1) {
                    if ($product['once_count'] > 0 && $product['once_count'] < (($_cart['cart_num'] ?? 0) + $data['cart_num']))
                        $_cart['cart_num'] = $product['once_count'] - $data['cart_num'];

                    if ($sku['stock'] < (($_cart['cart_num'] ?? 0) + $data['cart_num'])) throw new ValidateException('库存不足');
                }
                if ($_cart) {
                    $cart = [
                        'cart_id' => $_cart['cart_id'],
                        'cart_num' => $_cart['cart_num'],
                        'order_class' => $_cart['order_class'],
                    ];
                }
            }
        }
        return compact('product', 'sku', 'cart');
    }

    /**
     * TODO 购物车单商品数量
     * @param $productId
     * @param $uid
     * @param $num
     * @author Qinii
     * @day 5/26/21
     */
    public function productOnceCountCart($productId, $uid)
    {
        $make = app()->make(StoreCartRepository::class);
        $where = [
            'is_pay' => 0,
            'is_del' => 0,
            'is_new' => 0,
            'is_fail' => 0,
            'product_type' => 0,
            'product_id' => $productId,
            'uid' => $uid
        ];
        $cart_num = $make->getSearch($where)->sum('cart_num');
        return $cart_num;
    }

    /**
     * TODO 秒杀商品加入购物车检测
     * @param array $data
     * @param int $userInfo
     * @return array
     * @author Qinii
     * @day 2020-10-21
     */
    public function cartSeckillCheck(array $data, $userInfo)
    {
        if ($data['is_new'] !== 1) throw new ValidateException('秒杀商品不能加入购物车');
        if ($data['cart_num'] !== 1) throw new ValidateException('秒杀商品只能购买一个');

        $where = $this->dao->seckillShow();
        $where['product_id'] = $data['product_id'];
        $product = $this->dao->search(null, $where)->find();
        if (!$product) throw new ValidateException('商品已下架');
        if ($product->seckill_status !== 1) throw new ValidateException('该商品不在秒杀时间段内');
        $order_make = app()->make(StoreOrderRepository::class);
        $count = $order_make->seckillOrderCounut($data['product_id']);

        $value_make = app()->make(ProductAttrValueRepository::class);
        $sku = $value_make->getOptionByUnique($data['product_attr_unique']);

        if ($sku['stock'] <= $count) throw new ValidateException('限购数量不足');
        $_sku = $value_make->getWhere(['sku' => $sku['sku'], 'product_id' => $product['old_product_id']]);
        if (!$_sku) throw new ValidateException('原商品SKU不存在');
        if ($_sku['stock'] <= 0) throw new ValidateException('原库存不足');

        if (!$order_make->getDayPayCount($userInfo->uid, $data['product_id']))
            throw new ValidateException('本次活动您购买数量已达到上限');
        if (!$order_make->getPayCount($userInfo->uid, $data['product_id']))
            throw new ValidateException('本次活动您该商品购买数量已达到上限');
        $cart = null;
        return compact('product', 'sku', 'cart');
    }

    /**
     * TODO 复制一条商品
     * @param int $productId
     * @param array $data
     * @return mixed
     * @author Qinii
     * @day 2020-11-19
     */
    public function productCopy(int $productId, array $data, $productType = 0)
    {
        $product = $this->getAdminOneProduct($productId, null);
        $product = $product->toArray();
        if (isset($product['give_coupon_ids']) && !is_array($product['give_coupon_ids'])) {
            $couponIds = $product['give_coupon_ids'] ?? '';
            $product['give_coupon_ids'] = $couponIds === ''
                ? []
                : array_values(array_filter(explode(',', $couponIds), 'strlen'));
        }
        if ($data) {
            foreach ($data as $k => $v) {
                $product[$k] = $v;
            }
        }
        return $this->create($product, $productType);
    }

    public function existsProduct(int $id, $productType)
    {
        switch ($productType) {
            case 2:
                $make = app()->make(ProductPresellRepository::class);
                break;
            case 3:
                $make = app()->make(ProductAssistSetRepository::class);
                break;
            case 4:
                $make = app()->make(ProductGroupRepository::class);
                break;
            case 40:
                $make = app()->make(ProductGroupBuyingRepository::class);
                break;
            default:
                $make = $this->dao;
                break;
        }
        $where = [
            $make->getPk() => $id,
            'is_del' => 0
        ];
        return $make->getWhereCount($where);
    }

    public function updateSort(int $id, ?int $merId, array $data)
    {
        $where[$this->dao->getPk()] = $id;
        if ($merId) $where['mer_id'] = $merId;
        $ret = $this->dao->getWhere($where);
        if (!$ret) throw new  ValidateException('数据不存在');
        app()->make(ProductRepository::class)->update($ret['product_id'], $data);
        $make = app()->make(SpuRepository::class);
        $activityId = $ret['product_type'] ? $ret->seckillActive->seckill_active_id : 0;
        return $make->updateSort($ret['product_id'], $activityId, $ret['product_type'], $data);
    }

    /**
     * TODO 删除商户所有的
     * @param int $merId
     * @author Qinii
     * @day 5/15/21
     */
    public function clearMerchantProduct(int $merId)
    {
        /**
         *  删除商户所有的
         *  商品，
         *  分类，
         *  品牌
         */
        //普通 秒杀
        $this->dao->clearProduct($merId);
        //助理
        app()->make(ProductAssistRepository::class)->clearProduct($merId);
        //拼团
        app()->make(ProductGroupRepository::class)->clearProduct($merId);
        //预售
        app()->make(ProductPresellRepository::class)->clearProduct($merId);
        //spu
        app()->make(SpuRepository::class)->clearProduct($merId);
    }

    /**
     * TODO 保障服务
     * @param $where
     * @return mixed
     * @author Qinii
     * @day 5/20/21
     */
    public function GuaranteeTemplate($where)
    {
        $data = app()->make(GuaranteeTemplateRepository::class)->getSearch($where)->with(
            [
                'templateValue' => [
                    'value' => function ($query) {
                        $query->field('guarantee_id,guarantee_name,guarantee_info');
                    }
                ],
            ])->find();
        return $data ?? [];
    }

    /**
     * TODO 添加到货通知
     * @param int $uid
     * @param string $unique
     * @param int $type
     * @author Qinii
     * @day 5/24/21
     */
    public function increaseTake(int $uid, string $unique, int $type, int $product_id)
    {
        $status = systemConfig('procudt_increase_status');
        if (!$status) throw new ValidateException('未开启到货通知');
        $make = app()->make(ProductTakeRepository::class);
        $where['product_id'] = $product_id;
        if ($unique) $where['unique'] = $unique;
        $sku = app()->make(ProductAttrValueRepository::class)->getWhere($where);
        if (!$sku) throw new ValidateException('商品不存在');
        $data = [
            'product_id' => $sku['product_id'],
            'unique' => $unique ?: 1,
            'uid' => $uid,
            'status' => 0,
            'type' => $type
        ];
        $make->findOrCreate($data);
    }

    /**
     * TODO 添加 编辑 预览商品
     * @param array $data
     * @param int $productType
     * @return array
     * @author Qinii
     * @day 6/15/21
     */
    public function preview(array $data)
    {
        $productType = 0;
        $product = $this->setProduct($data);
        if (isset($data['start_day'])) { //秒杀
            $product['stop'] = time() + 3600;
            $productType = 1;
        }
        if (isset($data['presell_type'])) { //预售
            $product['start_time'] = $data['start_time'];
            $product['end_time'] = $data['end_time'];
            $product['presell_type'] = $data['presell_type'];
            $product['delivery_type'] = $data['delivery_type'];
            $product['delivery_day'] = $data['delivery_day'];
            $product['p_end_time'] = $data['end_time'];
            $product['final_start_time'] = $data['final_start_time'];
            $product['final_end_time'] = $data['final_end_time'];
            $productType = 2;
        }

        if (isset($data['assist_count'])) {
            //助力
            $product['assist_count'] = $data['assist_count'];
            $product['assist_user_count'] = $data['assist_user_count'];
            $product['price'] = $data['attrValue'][0]['assist_price'];
            $productType = 3;
        }

        if (isset($data['buying_count_num'])) {
            //
            $product['buying_count_num'] = $data['buying_count_num'];
            $product['pay_count'] = $data['pay_count'];
            $productType = 4;
        }

        $product['slider_image'] = explode(',', $product['slider_image']);
        $product['merchant'] = $data['merchant'];
        $product['content'] = ['content' => $data['content'],'content_english' => $data['content_english'],'content_spanish' => $data['content_spanish']];
        $settleParams = $this->setAttrValue($data['attrValue'], 0, $productType, 0);
        $settleParams['attr'] = $this->setAttr($data['attr'], 0);

        $product['price'] = $settleParams['data']['price'];
        $product['stock'] = $settleParams['data']['stock'];
        $product['cost'] = $settleParams['data']['cost'];
        $product['ot_price'] = $settleParams['data']['ot_price'];
        $product['product_type'] = $productType;
        foreach ($settleParams['attrValue'] as $k => $value) {
            $_value = [
                'sku' => $value['sku'],
                'price' => $value['price'],
                'stock' => $value['stock'],
                'image' => $value['image'],
                'weight' => $value['weight'],
                'volume' => $value['volume'],
                'sales' => $value['sales'],
                'unique' => $value['unique'],
                'bar_code' => $value['bar_code'],
            ];
            $sku[$value['sku']] = $_value;
        }
        $preview_key = 'preview' . $data['mer_id'] . $productType . '_' . time();
        unset($settleParams['data'], $settleParams['attrValue']);
        $settleParams['sku'] = $sku;
        $settleParams['attr'] = $this->detailAttr($settleParams['attr'], 1);

        if (isset($data['guarantee_template_id'])) {
            $guarantee_id = app()->make(GuaranteeValueRepository::class)->getSearch(['guarantee_template_id' => $data['guarantee_template_id']])->column('guarantee_id');
            $product['guaranteeTemplate'] = app()->make(GuaranteeRepository::class)->getSearch(['status' => 1, 'is_del' => 0])->where('guarantee_id', 'in', $guarantee_id)->select();
        }
        if (isset($data['temp_id'])) {
            $product['temp'] = app()->make(ShippingTemplateRepository::class)->getSearch(['shipping_template_id' => $data['temp_id']])->find();
        }

        $ret = array_merge($product, $settleParams);

        Cache::set($preview_key, $ret);

        return compact('preview_key', 'ret');
    }


    /**
     * TODO 列表查看预览
     * @param array $data
     * @return array|\think\Model|null
     * @author Qinii
     * @day 7/9/21
     */
    public function getPreview(array $data)
    {
        switch ($data['product_type']) {
            case 0:
                return $this->apiProductDetail(['product_id' => $data['id']], 0, 0);
                break;
            case 1:
                $ret = $this->apiProductDetail(['product_id' => $data['id']], 1, 0);
                $ret['stop'] = time() + 3600;
                break;
            case 2:
                $make = app()->make(ProductPresellRepository::class);
                $res = $make->getWhere([$make->getPk() => $data['id']])->toArray();
                $ret = $this->apiProductDetail(['product_id' => $res['product_id']], 2, $data['id'])->toArray();
                $ret['ot_price'] = $ret['price'];
                $ret['start_time'] = $res['start_time'];
                $ret['p_end_time'] = $res['end_time'];
                $ret = array_merge($ret, $res);
                break;
            case 3:
                $make = app()->make(ProductAssistRepository::class);
                $res = $make->getWhere([$make->getPk() => $data['id']])->toArray();
                $ret = $this->apiProductDetail(['product_id' => $res['product_id']], 3, $data['id'])->toArray();

                $ret = array_merge($ret, $res);
                foreach ($ret['sku'] as $value) {
                    $ret['price'] = $value['price'];
                    $ret['stock'] = $value['stock'];
                }
                break;
            case 4:
                $make = app()->make(ProductGroupRepository::class);
                $res = $make->get($data['id'])->toArray();
                $ret = $this->apiProductDetail(['product_id' => $res['product_id']], 4, $data['id'])->toArray();
                $ret['ot_price'] = $ret['price'];
                $ret = array_merge($ret, $res);
                break;
            default:
                break;
        }
        return $ret;
    }

    public function setLabels($id, $data, $merId = 0)
    {
        $where['product_id'] = $id;
        $field = isset($data['sys_labels']) ? 'sys_labels' : 'mer_labels';
        if ($merId) $where['mer_id'] = $merId;
        app()->make(ProductLabelRepository::class)->checkHas($merId, $data[$field]);
        $ret = $this->dao->getWhere($where);

        $activeId = $ret->seckillActive->seckill_active_id ?? 0;

        $spu = ['activity_id' => $activeId, 'product_type' => $ret['product_type'], 'product_id' => $id];
        $ret = app()->make(SpuRepository::class)->getWhere($spu);
        if (!$ret) throw new ValidateException('数据不存在');
        $ret->$field = $data[$field];
        $ret->save();
    }

    public function getCatePid($product_id){
        $cate_id = $this->dao->pidGetCateId($product_id);
        return app()->make(StoreCategoryRepository::class)->getCatePid($cate_id);

    }

    public function idsByKey($productIds){
        return $this->dao->idsByKey($productIds);
    }

    public function getProductList()
    {
        $query = $this->dao->getWhere(['is_show'=>1,'is_del'=>0]);
        return $query->field("product_id,price,cost,ot_price")->select()->toArray();
    }

    public function getProductAllList()
    {
        $where = [
            'is_show'=>1,
            'is_del'=>0,
            'status'=>1,
            'mer_status'=>1,
            'is_used'=>1
        ];
        $spu = app()->make(SpuDao::class);
        $query = $spu->search($where);
        $productFiled  = "S.product_id,P.store_name_spanish as store_name,S.image,P.store_info_spanish as description,S.price,S.mer_id,spu_id,cate_id,sales,P.stock,P.cost,P.create_time,P.update_time";
        return $query->field($productFiled)->select()->toArray();
    }

    public function getUpdateTime(){
        return $this->dao->getWhere(['is_show'=>1,'is_del'=>0,'status'=>1])->order('update_time','DESC')->value('update_time');
    }

    public function getAllCount(){
        return $this->dao->getWhere(['is_show'=>1,'is_del'=>0,'status'=>1])->count();
    }


    public function fqCartSeckillCheck(array $data, $userInfo)
    {
        if ($data['is_new'] !== 1) throw new ValidateException('秒杀商品不能加入购物车');
        if ($data['cart_num'] !== 1) throw new ValidateException('秒杀商品只能购买一个');

        $where = $this->dao->seckillShow();
        $where['product_id'] = $data['product_id'];
        $product = $this->dao->search(null, $where)->find();
        if (!$product) throw new ValidateException('商品已下架');
        if ($product->seckill_status !== 1) throw new ValidateException('该商品不在秒杀时间段内');
        $order_make = app()->make(StoreOrderRepository::class);
        $count = $order_make->seckillOrderCounut($data['product_id']);

        $value_make = app()->make(ProductAttrValueRepository::class);
        $sku = $value_make->getOptionByUnique($data['product_attr_unique']);

        if ($sku['stock'] <= $count) throw new ValidateException('限购数量不足');
        $_sku = $value_make->getWhere(['sku' => $sku['sku'], 'product_id' => $product['old_product_id']]);
        if (!$_sku) throw new ValidateException('原商品SKU不存在');
        if ($_sku['stock'] <= 0) throw new ValidateException('原库存不足');

        if (!$order_make->getDayPayCount($userInfo->uid, $data['product_id']))
            throw new ValidateException('本次活动您购买数量已达到上限');
        if (!$order_make->getPayCount($userInfo->uid, $data['product_id']))
            throw new ValidateException('本次活动您该商品购买数量已达到上限');
    }
}
