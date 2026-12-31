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
namespace app\common\dao\store\product;

use app\common\dao\BaseDao;
use app\common\model\store\product\Spu;
use app\common\model\store\StoreCategory;
use app\common\repositories\store\StoreCategoryRepository;
use crmeb\services\VicWordService;

class SpuDao extends  BaseDao
{
    public function getModel(): string
    {
        return Spu::class;
    }

    public function search($where)
    {
        //$order = 'P.is_best DESC, P.is_benefit DESC, P.is_new DESC, P.is_hot DESC, P.is_good DESC, P.sort DESC';
        $order = '';
        if(isset($where['order'])){
            if(in_array($where['order'], ['is_new', 'price_asc', 'price_desc', 'rate', 'sales'])){
                if ($where['order'] == 'price_asc') {
                    $order .= 'S.price ASC';
                } else if ($where['order'] == 'price_desc') {
                    $order .= 'S.price DESC';
                } else {
                    $order .= 'P.'.$where['order'] . ' DESC';
                }
            }elseif($where['order'] == 'star'){
                $order .= 'S.star DESC,S.rank DESC';
            }elseif($where['order'] == 'rank'){
                $order .= 'P.rank DESC';
            }else{
                $order .= 'S.'.$where['order'].' DESC';
            }
        }
        //$order .= ',P.sort DESC';
        $query = Spu::getDB()->alias('S')->join('StoreProduct P','S.product_id = P.product_id', 'left');
        $query->when(isset($where['is_del']) && $where['is_del'] !== '',function($query)use($where){
                $query->where('P.is_del',$where['is_del']);
            })
            ->when(isset($where['mer_id']) && $where['mer_id'] !== '',function($query)use($where){
                $query->where('P.mer_id',$where['mer_id']);
            })
            /**
            ->when(isset($where['keyword']) && $where['keyword'] !== '',function($query)use($where){
                if (is_numeric($where['keyword'])) {
                    $query->whereLike("S.store_name|S.keyword|S.product_id|S.store_name_english|S.store_name_spanish|S.keyword_english|S.keyword_spanish", "%{$where['keyword']}%");
                } else {
                    $word = app()->make(VicWordService::class)->getWord($where['keyword']);
                    $query->where(function ($query) use ($word) {
                        foreach ($word as $item) {
                            $query->whereOr('S.store_name|S.keyword|S.store_name_english|S.store_name_spanish|S.keyword_english|S.keyword_spanish', 'LIKE', "%$item%");
                        }
                    });

                    $keyword = explode(' ',$where['keyword']);
                    if(count($keyword) > 1){
                        foreach ($keyword as $val){
                            $query->whereOr('S.store_name|S.keyword|S.store_name_english|S.store_name_spanish|S.keyword_english|S.keyword_spanish', 'LIKE', "%$val%");
                        }
                    }

                }
            })
            */

            ->when(isset($where['keyword']) && $where['keyword'] !== '', function($query) use ($where){
                if (is_numeric($where['keyword'])) {
                    $keyword = $where['keyword'];
                    $query->where(function ($query) use ($keyword) {
                        $query->whereLike("S.store_name|S.store_name_english|S.store_name_spanish|S.keyword|S.product_id|S.keyword_english|S.keyword_spanish|P.store_info|P.store_info_english|P.store_info_spanish", "%{$keyword}%")
                            ->whereExists(function ($subQuery) use ($keyword) {
                                $subQuery->name('store_product_attr_value')
                                    ->alias('barcode')
                                    ->whereColumn('barcode.product_id', '=', 'P.product_id')
                                    ->whereLike('barcode.bar_code', "%{$keyword}%");
                            }, 'OR');
                    });
                } else {
                    $keyword = trim($where['keyword']);
                    $keywords = array_filter(preg_split('/\s+/', $keyword));

                    if (empty($keywords)) {
                        return;
                    }

                    // 基础查询条件 - 包含S表和P表的字段
                    $query->where(function ($searchQuery) use ($keywords, $keyword) {
                        $searchQuery->where(function ($q) use ($keywords) {
                            // S表的字段
                            $sFields = ['store_name', 'keyword', 'store_name_english', 'store_name_spanish', 'keyword_english', 'keyword_spanish'];
                            // P表的字段
                            $pFields = ['store_info', 'store_info_english', 'store_info_spanish'];

                            foreach ($keywords as $word) {
                                $q->whereOr(function ($sub) use ($word, $sFields, $pFields) {
                                    // S表的模糊查询
                                    foreach ($sFields as $field) {
                                        $sub->whereOr("S.{$field}", 'like', "%{$word}%");
                                    }
                                    // P表的模糊查询
                                    foreach ($pFields as $field) {
                                        $sub->whereOr("P.{$field}", 'like', "%{$word}%");
                                    }
                                });
                            }
                        });
                        $searchQuery->whereExists(function ($subQuery) use ($keyword) {
                            $subQuery->name('store_product_attr_value')
                                ->alias('barcode')
                                ->whereColumn('barcode.product_id', '=', 'P.product_id')
                                ->whereLike('barcode.bar_code', "%{$keyword}%");
                        }, 'OR');
                    });

                    // 计算匹配度的排序逻辑
                    // 定义字段和权重（可以根据实际需求调整权重）
                    $fieldWeights = [
                        'S.store_name' => 10,           // 最重要的字段，权重最高
                        'S.store_name_english' => 8,
                        'S.store_name_spanish' => 8,
                        'S.keyword' => 7,
                        'S.keyword_english' => 6,
                        'S.keyword_spanish' => 6,
                        'P.store_info' => 5,
                        'P.store_info_english' => 4,
                        'P.store_info_spanish' => 4,
                    ];

                    // 构建匹配度计算表达式
                    $matchExpressions = [];
                    $bindParams = [];

                    foreach ($keywords as $kw) {
                        foreach ($fieldWeights as $field => $weight) {
                            // 计算每个关键词在每个字段的匹配情况
                            // 完全匹配得最高分，开头匹配次之，包含匹配得分最低
                            $matchExpressions[] = "(
                    CASE 
                        WHEN {$field} = ? THEN {$weight} * 3
                        WHEN {$field} LIKE ? THEN {$weight} * 2
                        WHEN {$field} LIKE ? THEN {$weight}
                        ELSE 0
                    END
                )";

                            // 添加绑定参数
                            $bindParams[] = $kw;        // 完全匹配
                            $bindParams[] = $kw . '%';  // 开头匹配
                            $bindParams[] = '%' . $kw . '%'; // 包含匹配
                        }
                    }

                    if (!empty($matchExpressions)) {
                        // 计算总匹配度：所有关键词在所有字段上的匹配度总和
                        $totalMatchExpression = implode(' + ', $matchExpressions);

                        // 添加额外的排序逻辑：匹配到的关键词数量
                        $keywordCountExpression = [];
                        foreach ($keywords as $kw) {
                            $keywordCountExpression[] = "(
                    CASE 
                        WHEN S.store_name LIKE '%{$kw}%' OR 
                             S.keyword LIKE '%{$kw}%' OR 
                             S.store_name_english LIKE '%{$kw}%' OR 
                             S.store_name_spanish LIKE '%{$kw}%' OR 
                             S.keyword_english LIKE '%{$kw}%' OR 
                             S.keyword_spanish LIKE '%{$kw}%' OR
                             P.store_info LIKE '%{$kw}%' OR 
                             P.store_info_english LIKE '%{$kw}%' OR 
                             P.store_info_spanish LIKE '%{$kw}%'
                        THEN 1 
                        ELSE 0 
                    END
                )";
                        }

                        $keywordCountTotal = '(' . implode(' + ', $keywordCountExpression) . ')';

                        // 最终排序：优先按匹配到的关键词数量降序，然后按匹配度总分降序
                        $orderExpression = "{$keywordCountTotal} DESC, ({$totalMatchExpression}) DESC";

                        // 使用orderRaw进行排序
                        $query->orderRaw($orderExpression, $bindParams);

                        // 打印SQL用于调试（生产环境请注释掉）
                        // \think\facade\Log::info('排序表达式: ' . $orderExpression);
                    }
                }
            })

            ->when(isset($where['cate_pid']) && $where['cate_pid'], function ($query) use ($where) {
                $storeCategoryRepository = app()->make(StoreCategoryRepository::class);
                $cate = array_merge($storeCategoryRepository->findChildrenId((int)$where['cate_pid']), [(int)$where['cate_pid']]);
                $query->whereIn('P.cate_id', $cate);
            })
            ->when(isset($where['cate_id']) && $where['cate_id'], function ($query) use ($where) {
                is_array($where['cate_id']) ? $query->whereIn('P.cate_id', $where['cate_id']) : $query->where('P.cate_id', $where['cate_id']);
            })
            ->when(isset($where['product_ids']) && $where['product_ids'], function ($query) use ($where) {
               $query->whereNotIn('P.product_id', $where['product_ids']);
            })
            ->when(isset($where['spu_id']) && $where['spu_id'] !== '', function ($query) use ($where) {
                $query->where('S.spu_id',$where['spu_id']);
            })
            ->when(isset($where['common']) && $where['common'] !== '', function ($query) use ($where) {
                $query->whereIn('P.product_type', [0, 1]);
            })
            ->when(isset($where['price_on']) && $where['price_on'] !== '',function($query)use($where){
                $query->where('S.price','>=',$where['price_on']);
            })
            ->when(isset($where['price_off']) && $where['price_off'] !== '',function($query)use($where){
                $query->where('S.price','<=',$where['price_off']);
            })
            ->when(isset($where['brand_id']) && $where['brand_id'] !== '', function ($query) use ($where) {
                $query->whereIn('P.brand_id', array_map('intval', explode(',', $where['brand_id'])));
            })
            ->when(isset($where['is_gift_bag']) && $where['is_gift_bag'] !== '',function($query)use($where){
                $query->where('P.is_gift_bag',$where['is_gift_bag']);
            })
            ->when(isset($where['product_type']) && $where['product_type'] !== '',function($query)use($where){
                $query->where('S.product_type',$where['product_type']);
            })
            ->when(isset($where['action']) && $where['action'] !== '',function($query)use($where){
                $query->where('S.product_type','>',0);
            })
            ->when(isset($where['mer_cate_id']) && $where['mer_cate_id'] !== '',function($query)use($where){
                $ids = (StoreCategory::where('path','like','%/'.$where['mer_cate_id'].'/%'))->column('store_category_id');
                $ids[] = intval($where['mer_cate_id']);
                $query->join('StoreProductCate C','S.product_id = C.product_id', 'left')->group('C.product_id')->where('mer_cate_id','in',$ids);
            })
            ->when(isset($where['mer_status']) && $where['mer_status'] !== '',function($query)use($where){
                $query->where('mer_status',$where['mer_status']);
            })
            ->when(isset($where['spu_status']) && $where['spu_status'] !== '',function($query)use($where){
                $query->where('S.status',$where['spu_status']);
            })
            ->when(isset($where['sys_labels']) && $where['sys_labels'] !== '',function($query)use($where){
                $query->whereLike('S.sys_labels',"%,{$where['sys_labels']},%");
            })
            ->when(isset($where['mer_labels']) && $where['mer_labels'] !== '',function($query)use($where){
                $query->whereLike('S.mer_labels',"%,{$where['mer_labels']},%");
            })
            ->when(isset($where['pid']) && $where['pid'] !== '', function ($query) use ($where) {
                $query->join('StoreCategory CT','P.cate_id = CT.store_category_id')->where('CT.pid',$where['pid']);
            })
            ->when(isset($where['delivery_way']) && $where['delivery_way'] !== '', function ($query) use ($where) {
                $query->whereLike('P.delivery_way',"%{$where['delivery_way']}%");
            })
            ->when(isset($where['is_used']) && $where['is_used'] !== '', function ($query) use ($where) {
                $query->where('P.is_used',$where['is_used']);
            })
            ->when(isset($where['is_show']) && $where['is_show'] !== '', function ($query) use ($where) {
                $query->where('P.is_show',$where['is_show']);
            })
            ->when(isset($where['hot_type']) && $where['hot_type'] !== '', function ($query) use ($where) {
                if ($where['hot_type'] == 'new') $query->where('P.is_new', 1);
                else if ($where['hot_type'] == 'hot') $query->where('P.is_hot', 1);
                else if ($where['hot_type'] == 'best') $query->where('P.is_best', 1);
                else if ($where['hot_type'] == 'good') $query->where('P.is_benefit', 1);
                else if ($where['hot_type'] == 'recommend') $query->where('P.is_recommend', 1);
                else if ($where['hot_type'] == 'fashion') $query->where('P.is_fashion', 1);
            })
            ->where('P.status',1);

        return $query->order($order);
    }

    private function escapeString($str)
    {
        // 简单的转义处理，防止SQL注入
        // 实际项目中应该使用参数绑定，这里为了演示
        return addslashes($str);
        // 或者使用：return Db::raw("?")->getValue() 方式
    }

    public function findOrCreateAll(array $where)
    {
        foreach ($where as $item) {
            $item['activity_id'] = $item['activity_id'] ?? 0;
            $data = $this->getModel()::getDB()->where('product_id', $item['product_id'])
                ->where('product_type', $item['product_type'])
                ->where('activity_id', $item['activity_id'])
                ->find();
            if (!$data) $this->create($item);
        }
    }

    public function delProduct($id, $isDel = 1)
    {
        $this->getModel()::getDb()->where('product_id', $id)->update(['is_del' => $isDel]);
    }


    public function getActivecategory($type)
    {
        $query = Spu::getDB()->alias('S')->join('StoreProduct P','S.product_id = P.product_id')
            ->join('StoreCategory C','C.store_category_id = P.cate_id');

        $query->where('S.status',1)->where('S.product_type',$type)->where('C.is_show',1);
        return $query->group('S.product_id')->column('C.path');
    }

    /**
     * TODO 软删除商户的所有商品
     * @param $merId
     * @author Qinii
     * @day 5/15/21
     */
    public function clearProduct($merId)
    {
        $this->getModel()::getDb()->where('mer_id',$merId)->update(['is_del' => 1]);
    }
}
