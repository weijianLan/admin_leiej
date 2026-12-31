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
use app\common\model\store\shipping\OnlineLink as model;

class OnlineLinkDao  extends BaseDao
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
            ->when(isset($where['online_id']) && $where['online_id'],function($query)use($where){
                $query->where('o.online_id',$where['online_id']);
            })
            ->when(isset($where['product_id']) && $where['product_id'],function($query)use($where){
                $query->where('l.product_id',$where['product_id']);
            })->when(isset($where['keyword']) && $where['keyword'],function($query)use($where){
                $query->whereLike('o.online_name|partner','%'.$where['keyword'].'%');
            })->when(isset($where['refund_status']) && $where['refund_status'],function($query)use($where){
                $query->where('c.refund_status',1);
            });

        return $query->order('link_id DESC');
    }

    public function OnSearch(array $where)
    {
        $query = ($this->getModel()::getDB())
            ->when(isset($where['online_id']) && $where['online_id'],function($query)use($where){
                $query->where('online_id',$where['online_id']);
            })
            ->when(isset($where['product_id']) && $where['product_id'],function($query)use($where){
                $query->where('product_id',$where['product_id']);
            });

        return $query->order('link_id DESC');
    }

    public function linkGroup()
    {
        return ($this->getModel()::getDB())->field('online_id, ANY_VALUE(resource_platform) as resource_platform')
            ->group('online_id')
            ->buildSql();
    }
}
