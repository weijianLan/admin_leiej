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

namespace app\common\dao\store\shipping;

use app\common\dao\BaseDao;
use app\common\model\store\shipping\Influencer as model;

class InfluencerDao  extends BaseDao
{
    /**
     * @return string
     * @author Blue
     * @day  2026/7/23
     */
    protected function getModel(): string
    {
        return model::class;
    }


    /**
     * @param array $where
     * @return mixed
     * @author Blue
     * @day  2026/7/23
     */
    public function search(array $where)
    {
        $query = ($this->getModel()::getDB())
            ->when(isset($where['keyword']) && $where['keyword'],function($query)use($where){
                $query->whereLike('name','%'.$where['keyword'].'%');
            })->when(isset($where['influencer_id']) && $where['influencer_id'],function($query)use($where){
                $where['influencer_id'] = str_replace("IN", "", $where['influencer_id']);
                $query->where('influencer_id',$where['influencer_id']);
            })->when(isset($where['status']) && $where['status'] !== '',function($query)use($where){
                $query->where('status',(int)$where['status']);
            });

        $sortableFields = [
            'total_promotion_money',
            'total_freight',
            'cumulative_refund',
            'total_commission_amount',
        ];
        $sortField = $where['sort_field'] ?? '';
        $sortOrder = strtolower($where['sort_order'] ?? '');
        if (in_array($sortField, $sortableFields, true) && in_array($sortOrder, ['ascending', 'descending'], true)) {
            $query->order($sortField . ($sortOrder === 'ascending' ? ' ASC' : ' DESC'));
        }
        return $query->order('influencer_id DESC');
    }
}
