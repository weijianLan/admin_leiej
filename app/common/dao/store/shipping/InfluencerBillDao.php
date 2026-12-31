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
use app\common\model\store\shipping\InfluencerBill as model;

class InfluencerBillDao  extends BaseDao
{
    /**
     * @return string
     * @author Blue
     * @day  2026/8/19
     */
    protected function getModel(): string
    {
        return model::class;
    }

    /**
     * @param $field
     * @param $value
     * @param null $except
     * @param null $id
     * @param null $isUser
     * @return bool
     * @author Blue
     * @day  2026/8/19
     */
    public function merFieldExists($field, $value, $except = null, $id = null, $isUser = null)
    {
        return ($this->getModel())::getDB()->when($except, function ($query, $except) use ($field) {
                $query->where($field, '<>', $except);
            })->when($id, function ($query) use ($id) {
                $query->where($this->getPk(), '<>', $id);
            })->where($field, $value)->count() > 0;
    }

    /**
     * @param array $where
     * @return mixed
     * @author Blue
     * @day  2026/8/19
     */
    public function search(array $where)
    {
        $query = ($this->getModel()::getDB())
            ->when(isset($where['influencer_id']) && $where['influencer_id'],function($query)use($where){
                $query->where('i.influencer_id',$where['influencer_id']);
            })->when(isset($where['date']) && $where['date'],function($query)use($where){
                getModelTime($query, $where['date'], 'b.create_time');
            });
        return $query->order('influencer_bill_id DESC');
    }

}
