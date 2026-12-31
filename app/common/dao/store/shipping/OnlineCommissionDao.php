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
use app\common\model\store\shipping\OnlineCommission as model;

class OnlineCommissionDao  extends BaseDao
{
    /**
     * @return string
     * @author Blue
     * @day  2023/8/10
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
     * @day  2023/8/10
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
     * @day  2023/8/10
     */
    public function search(array $where)
    {
        $query = ($this->getModel()::getDB())
            ->when(isset($where['link_id']) && $where['link_id'],function($query)use($where){
                $query->where('c.link_id',$where['link_id']);
            })->when(isset($where['date']) && $where['date'],function($query)use($where){
                getModelTime($query, $where['date'], 'c.create_time');
            });
        return $query->order('commission_id DESC');
    }

    public function orderIdUpdate($orderId,$data){
        return ($this->getModel()::getDB())->where('order_id',$orderId)->update($data);
    }

    public function linkIn($id,$where){
        return ($this->getModel()::getDB())->where('link_id',$id)
            ->when(isset($where['date']) && $where['date'],function($query)use($where){
            getModelTime($query, $where['date'], 'create_time');
        })->field('order_id')->select();
    }
}
