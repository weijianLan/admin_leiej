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
use app\common\model\store\shipping\InfluencerFinancial as model;

class InfluencerFinancialDao  extends BaseDao
{
    /**
     * @return string
     * @author Blue
     * @day  2026/8/27
     */
    protected function getModel(): string
    {
        return model::class;
    }


    /**
     * @param array $where
     * @return mixed
     * @author Blue
     * @day  2026/8/27
     */
    public function search(array $where)
    {
        $query = ($this->getModel()::getDB())->when(isset($where['influencer_id']) && $where['influencer_id'],function($query)use($where){
            $query->where('f.influencer_id',$where['influencer_id']);
        })->when(isset($where['date']) && $where['date'],function($query)use($where){
            getModelTime($query, $where['date'], 'f.create_time');
        });
        return $query->order('f.influencer_financial_id DESC');
    }

    public function fieldExists($field, $value, ?int $except = null): bool
    {
        $query = ($this->getModel())::getDB()->where($field, $value);
        if (!is_null($except)) $query->where($this->getPk(), '<>', $except);
        return $query->count() > 0;
    }
}
